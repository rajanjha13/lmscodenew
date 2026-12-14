<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Unified Homework Controller for Admin, Teacher, and Student Web workflows.
 * Follows the exact Video Lecture Manager hierarchy: Multi-Batch -> Subject -> Topic (Chapter).
 */
class Homework_controller extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->database();
    }

    private function current_role()
    {
        $raw = $this->session->userdata('role');
        if ($raw === 'student' || (int) $raw === 2) {
            return 'student';
        }
        if ((int) $raw === 1) {
            return 'admin';
        }
        if ((int) $raw === 3) {
            return 'teacher';
        }
        return '';
    }

    private function institute_admin_id()
    {
        $role = $this->current_role();
        if ($role === 'admin') {
            return (int) $this->session->userdata('uid');
        }
        return (int) $this->session->userdata('admin_id');
    }

    private function json(array $payload, $status = 200)
    {
        return $this->output
            ->set_status_header((int) $status)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    private function parse_batch_ids($raw)
    {
        $ids = array();
        if (is_array($raw)) {
            foreach ($raw as $v) {
                foreach ($this->parse_batch_ids($v) as $sid) {
                    $ids[] = $sid;
                }
            }
        } elseif (is_string($raw) || is_numeric($raw)) {
            $s = trim((string) $raw);
            if ($s !== '') {
                $decoded = json_decode($s, true);
                if (is_array($decoded)) {
                    foreach ($decoded as $d) {
                        $n = (int) trim((string) $d, " \t\n\r\0\x0B\"[]");
                        if ($n > 0) $ids[] = (string) $n;
                    }
                } else {
                    foreach (explode(',', $s) as $piece) {
                        $n = (int) trim($piece, " \t\n\r\0\x0B\"[]");
                        if ($n > 0) $ids[] = (string) $n;
                    }
                }
            }
        }
        return array_values(array_unique($ids));
    }

    private function batch_matches($storedBatchRaw, $targetBatchId)
    {
        $target = (string) ((int) $targetBatchId);
        if ($target === '0') return false;
        return in_array($target, $this->parse_batch_ids($storedBatchRaw), true);
    }

    /**
     * Admin & Teacher Homework Manager page (`admin/homework-manage` & `teacher/homework-manage`).
     */
    public function manage()
    {
        $role = $this->current_role();
        if ($role !== 'admin' && $role !== 'teacher') {
            redirect(base_url('login'));
            return;
        }

        $adminId = $this->institute_admin_id();
        $uid     = (int) $this->session->userdata('uid');

        if ($role === 'teacher') {
            $batches = $this->db->query(
                "SELECT DISTINCT b.id, b.batch_name
                   FROM batches b
                   JOIN batch_subjects bs ON bs.batch_id = b.id
                  WHERE b.admin_id = ? AND b.status = 1 AND bs.teacher_id = ?
               ORDER BY b.id DESC",
                array($adminId, $uid)
            )->result_array();
            if (empty($batches)) {
                $batches = $this->db->select('id, batch_name')
                    ->from('batches')
                    ->where(array('admin_id' => $adminId, 'status' => 1))
                    ->order_by('id', 'DESC')
                    ->get()->result_array();
            }
        } else {
            $batches = $this->db->select('id, batch_name')
                ->from('batches')
                ->where(array('admin_id' => $adminId, 'status' => 1))
                ->order_by('id', 'DESC')
                ->get()->result_array();
        }

        $subjects = $this->db->select('id, subject_name')
            ->from('subjects')
            ->where(array('admin_id' => $adminId, 'status' => 1))
            ->order_by('subject_name', 'ASC')
            ->get()->result_array();

        $header['title'] = 'Homework Manager';
        $data = array(
            'role_type' => $role,
            'batches'   => $batches,
            'subjects'  => $subjects,
        );

        if ($role === 'teacher') {
            $this->load->view('common/teacher_header', $header);
            $this->load->view('admin/homework_manage_modern', $data);
            $this->load->view('common/teacher_footer');
        } else {
            $this->load->view('common/admin_header', $header);
            $this->load->view('admin/homework_manage_modern', $data);
            $this->load->view('common/admin_footer');
        }
    }

    /**
     * AJAX list of homeworks grouped/filtered by Batch -> Subject -> Topic.
     */
    public function list_ajax()
    {
        if (!$this->input->is_ajax_request()) show_404();
        $role = $this->current_role();
        if ($role !== 'admin' && $role !== 'teacher') {
            return $this->json(array('success' => false, 'message' => 'Unauthorized'), 403);
        }

        $adminId   = $this->institute_admin_id();
        $uid       = (int) $this->session->userdata('uid');
        $batchId   = (int) $this->input->post('batch_id', true);
        $subjectId = (int) $this->input->post('subject_id', true);
        $topicId   = trim((string) $this->input->post('topic_id', true));
        $search    = trim((string) $this->input->post('q', true));

        $hasTitle  = $this->db->field_exists('title', 'homeworks');
        $hasTopic  = $this->db->field_exists('topic', 'homeworks');
        $hasFile   = $this->db->field_exists('file_name', 'homeworks');
        $hasStatus = $this->db->field_exists('status', 'homeworks');

        $selectCols = "h.id, h.admin_id, h.teacher_id, h.date, h.subject_id, h.batch_id, h.description, h.added_at, "
            . ($hasTitle ? "h.title, " : "'' AS title, ")
            . ($hasTopic ? "h.topic, " : "'' AS topic, ")
            . ($hasFile ? "h.file_name, " : "NULL AS file_name, ")
            . ($hasStatus ? "h.status, " : "1 AS status, ")
            . "s.subject_name, u.name AS teacher_name";
        if ($hasTopic) {
            $selectCols .= ", c.chapter_name";
        } else {
            $selectCols .= ", '' AS chapter_name";
        }

        $this->db->select($selectCols, false)
            ->from('homeworks h')
            ->join('subjects s', 's.id = h.subject_id', 'left')
            ->join('users u', 'u.id = h.teacher_id', 'left');
        if ($hasTopic) {
            $this->db->join('chapters c', 'c.id = h.topic', 'left');
        }

        $this->db->where('h.admin_id', $adminId);
        if ($subjectId > 0) {
            $this->db->where('h.subject_id', $subjectId);
        }
        if ($hasTopic && $topicId !== '') {
            $this->db->where('h.topic', $topicId);
        }
        if ($search !== '') {
            $this->db->group_start();
            if ($hasTitle) {
                $this->db->like('h.title', $search);
            }
            $this->db->or_like('h.description', $search);
            $this->db->or_like('s.subject_name', $search);
            if ($hasTopic) {
                $this->db->or_like('c.chapter_name', $search);
            }
            $this->db->group_end();
        }

        $rows = $this->db->order_by('h.id', 'DESC')->limit(250)->get()->result_array();

        // Map all institute batch names once
        $batchMap = array();
        foreach ($this->db->select('id,batch_name')->get_where('batches', array('admin_id' => $adminId))->result_array() as $b) {
            $batchMap[(string) $b['id']] = $b['batch_name'];
        }

        $items = array();
        foreach ($rows as $r) {
            if ($batchId > 0 && !$this->batch_matches($r['batch_id'], $batchId)) {
                continue;
            }
            $bids = $this->parse_batch_ids($r['batch_id']);
            $bnames = array();
            foreach ($bids as $bid) {
                if (isset($batchMap[$bid])) $bnames[] = $batchMap[$bid];
            }
            $title = trim((string) $r['title']);
            if ($title === '') {
                $title = (!empty($r['subject_name']) ? $r['subject_name'] : 'Homework') . ' — ' . date('d M Y', strtotime($r['date']));
            }
            $canEdit = ($role === 'admin') || ((int) $r['teacher_id'] === $uid);

            $items[] = array(
                'id'             => (int) $r['id'],
                'title'          => $title,
                'raw_title'      => (string) $r['title'],
                'description'    => (string) $r['description'],
                'date'           => (string) $r['date'],
                'date_formatted' => !empty($r['date']) ? date('d M Y', strtotime($r['date'])) : '',
                'batch_ids'      => $bids,
                'batch_names'    => $bnames,
                'subject_id'     => (int) $r['subject_id'],
                'subject_name'   => !empty($r['subject_name']) ? (string) $r['subject_name'] : 'General Subject',
                'topic_id'       => (string) $r['topic'],
                'chapter_name'   => !empty($r['chapter_name']) ? (string) $r['chapter_name'] : 'General Topic',
                'file_name'      => !empty($r['file_name']) ? (string) $r['file_name'] : '',
                'file_url'       => !empty($r['file_name']) ? base_url('homework/file/' . (int) $r['id']) : '',
                'status'         => (int) $r['status'],
                'teacher_name'   => !empty($r['teacher_name']) ? (string) $r['teacher_name'] : 'Staff',
                'can_edit'       => $canEdit,
            );
        }

        return $this->json(array('success' => true, 'items' => $items));
    }

    /**
     * Save (Create or Update) Homework following Multi-Batch -> Subject -> Topic sequence.
     */
    public function save_ajax()
    {
        if (!$this->input->is_ajax_request()) show_404();
        $role = $this->current_role();
        if ($role !== 'admin' && $role !== 'teacher') {
            return $this->json(array('success' => false, 'message' => 'Unauthorized'), 403);
        }

        $adminId     = $this->institute_admin_id();
        $uid         = (int) $this->session->userdata('uid');
        $id          = (int) $this->input->post('id', true);
        $title       = trim((string) $this->input->post('title', true));
        $batchIds    = $this->parse_batch_ids($this->input->post('batch'));
        $subjectId   = (int) $this->input->post('subject_id', true);
        $topicId     = trim((string) $this->input->post('topic', true));
        $rawDate     = trim((string) $this->input->post('date', true));
        $description = trim((string) $this->input->post('description', true));

        if ($title === '') {
            return $this->json(array('success' => false, 'message' => 'Enter a homework title.'), 422);
        }
        if (empty($batchIds)) {
            return $this->json(array('success' => false, 'message' => 'Select at least one batch.'), 422);
        }
        if ($subjectId <= 0) {
            return $this->json(array('success' => false, 'message' => 'Select a subject.'), 422);
        }
        if ($topicId === '') {
            return $this->json(array('success' => false, 'message' => 'Select a chapter / topic.'), 422);
        }
        if ($description === '') {
            return $this->json(array('success' => false, 'message' => 'Enter homework instructions or description.'), 422);
        }

        $parsedTs = $rawDate !== '' ? strtotime($rawDate) : time();
        $homeworkDate = $parsedTs ? date('Y-m-d', $parsedTs) : date('Y-m-d');
        $batchStored  = count($batchIds) === 1 ? (string) $batchIds[0] : json_encode(array_values($batchIds));

        $record = array(
            'admin_id'    => $adminId,
            'date'        => $homeworkDate,
            'subject_id'  => $subjectId,
            'batch_id'    => $batchStored,
            'description' => $description,
            'added_at'    => date('Y-m-d H:i:s'),
        );

        if ($this->db->field_exists('title', 'homeworks')) {
            $record['title'] = $title;
        }
        if ($this->db->field_exists('topic', 'homeworks')) {
            $record['topic'] = $topicId;
        }
        if ($this->db->field_exists('status', 'homeworks') && $id <= 0) {
            $record['status'] = 1;
        }

        $hwEncTicket = trim((string) $this->input->post('gdrive_enc_ticket', true));
        $hwEncMime   = trim((string) $this->input->post('gdrive_orig_mime', true)) ?: 'application/pdf';
        $hwEncSize   = (int) $this->input->post('gdrive_orig_size', true);
        $hwEncData   = null;
        $gdriveRaw = trim((string) $this->input->post('gdrive_file_id', true));
        if ($gdriveRaw !== '') {
            $this->load->library('GoogleDriveCredentialManager', null, 'gdrive');
            $gId = GoogleDriveCredentialManager::extractDriveFileId($gdriveRaw);
            if ($gId === '') {
                return $this->json(array('success' => false, 'message' => 'Invalid Google Drive link or file ID.'), 422);
            }
            if ($hwEncTicket !== '') {
                $hwEncData = $this->gdrive->verifyUploadEncryptionTicket($adminId, $hwEncTicket);
                if (!$hwEncData) {
                    return $this->json(array('success' => false, 'message' => 'Invalid or expired attachment encryption ticket.'), 422);
                }
                if ($this->db->field_exists('file_name', 'homeworks')) {
                    $record['file_name'] = 'gdrive_enc:' . $gId;
                }
            } else {
                if ($this->db->field_exists('file_name', 'homeworks')) {
                    $record['file_name'] = 'gdrive:' . $gId;
                }
            }
        } elseif (isset($_FILES['homework_file']) && !empty($_FILES['homework_file']['name'])) {
            $uploadDir = './uploads/homework/';
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0755, true);
            }
            $this->load->library('upload');
            $this->upload->initialize(array(
                'upload_path'   => $uploadDir,
                'allowed_types' => 'pdf|png|jpg|jpeg|webp|doc|docx',
                'max_size'      => 25600, // 25 MB
            ));
            if (!$this->upload->do_upload('homework_file')) {
                return $this->json(array(
                    'success' => false,
                    'message' => strip_tags($this->upload->display_errors()),
                ), 422);
            }
            $up = $this->upload->data();
            $safeBase = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $up['raw_name']);
            $ext      = strtolower((string) $up['file_ext']);
            $finalFile = 'hw_' . $safeBase . '_' . date('ymdHis') . $ext;
            @rename($uploadDir . $up['file_name'], $uploadDir . $finalFile);
            if ($this->db->field_exists('file_name', 'homeworks')) {
                $record['file_name'] = $finalFile;
            }
        }

        if ($id > 0) {
            $existing = $this->db->get_where('homeworks', array('id' => $id, 'admin_id' => $adminId), 1)->row_array();
            if (!$existing) {
                return $this->json(array('success' => false, 'message' => 'Homework record not found.'), 404);
            }
            if ($role === 'teacher' && (int) $existing['teacher_id'] !== $uid) {
                return $this->json(array('success' => false, 'message' => 'You can only edit homework you created.'), 403);
            }
            $this->db->where(array('id' => $id, 'admin_id' => $adminId))->update('homeworks', $record);
            if ($hwEncData) {
                $this->gdrive->saveMaterialEncryptionKey('homework', $id, $adminId, $hwEncData['key'], $hwEncData['iv'], $hwEncMime, $hwEncSize);
            }
            return $this->json(array('success' => true, 'message' => 'Homework updated successfully.'));
        }

        $record['teacher_id'] = $uid;
        $this->db->insert('homeworks', $record);
        $newId = (int) $this->db->insert_id();
        if ($newId > 0 && $hwEncData) {
            $this->gdrive->saveMaterialEncryptionKey('homework', $newId, $adminId, $hwEncData['key'], $hwEncData['iv'], $hwEncMime, $hwEncSize);
        }
        if ($newId <= 0) {
            return $this->json(array('success' => false, 'message' => 'Failed to save homework.'), 500);
        }

        // Send batch-targeted notifications & FCM push (deduplicated across multi-batches)
        $this->notify_homework_batches($batchIds, $title, $subjectId, $topicId);

        return $this->json(array('success' => true, 'message' => 'Homework published successfully.', 'id' => $newId));
    }

    public function status_ajax()
    {
        if (!$this->input->is_ajax_request()) show_404();
        $role = $this->current_role();
        if ($role !== 'admin' && $role !== 'teacher') {
            return $this->json(array('success' => false, 'message' => 'Unauthorized'), 403);
        }

        $id = (int) $this->input->post('id', true);
        $status = $this->input->post('status') ? 1 : 0;
        $adminId = $this->institute_admin_id();
        $uid = (int) $this->session->userdata('uid');

        $row = $this->db->get_where('homeworks', array('id' => $id, 'admin_id' => $adminId), 1)->row_array();
        if (!$row) {
            return $this->json(array('success' => false, 'message' => 'Homework not found.'), 404);
        }
        if ($role === 'teacher' && (int) $row['teacher_id'] !== $uid) {
            return $this->json(array('success' => false, 'message' => 'Permission denied.'), 403);
        }
        if ($this->db->field_exists('status', 'homeworks')) {
            $this->db->where('id', $id)->update('homeworks', array('status' => $status));
        }
        return $this->json(array('success' => true, 'message' => $status ? 'Homework activated.' : 'Homework hidden.'));
    }

    public function delete_ajax()
    {
        if (!$this->input->is_ajax_request()) show_404();
        $role = $this->current_role();
        if ($role !== 'admin' && $role !== 'teacher') {
            return $this->json(array('success' => false, 'message' => 'Unauthorized'), 403);
        }

        $id = (int) $this->input->post('id', true);
        $adminId = $this->institute_admin_id();
        $uid = (int) $this->session->userdata('uid');

        $row = $this->db->get_where('homeworks', array('id' => $id, 'admin_id' => $adminId), 1)->row_array();
        if (!$row) {
            return $this->json(array('success' => false, 'message' => 'Homework not found.'), 404);
        }
        if ($role === 'teacher' && (int) $row['teacher_id'] !== $uid) {
            return $this->json(array('success' => false, 'message' => 'Permission denied.'), 403);
        }

        $this->db->delete('homeworks', array('id' => $id, 'admin_id' => $adminId));
        return $this->json(array('success' => true, 'message' => 'Homework deleted.'));
    }

    /**
     * Student Web Homework View (`student/homework`) following Subject -> Topic -> Homework sequence.
     */
    public function student_view()
    {
        if ($this->current_role() !== 'student') {
            redirect(base_url('login'));
            return;
        }

        $batchId = (int) $this->session->userdata('batch_id');
        $adminId = (int) $this->session->userdata('admin_id');

        $subjects = array();
        if ($batchId > 0) {
            $subjects = $this->db->query(
                "SELECT DISTINCT s.id, s.subject_name
                   FROM subjects s
                   JOIN batch_subjects bs ON bs.subject_id = s.id
                  WHERE bs.batch_id = ? AND s.status = 1
               ORDER BY s.subject_name ASC",
                array($batchId)
            )->result_array();
        }

        $header['title'] = 'Homework';
        $data = array(
            'batch_id' => $batchId,
            'admin_id' => $adminId,
            'subjects' => $subjects,
        );

        $this->load->view('common/student_header', $header);
        $this->load->view('student/homework_student_modern', $data);
        $this->load->view('common/student_footer');
    }

    /**
     * Student AJAX feed (`homework_ajax/student_feed`) returning chapters or homework cards for active batch.
     */
    public function student_feed()
    {
        if (!$this->input->is_ajax_request()) show_404();
        if ($this->current_role() !== 'student') {
            return $this->json(array('success' => false, 'message' => 'Unauthorized'), 403);
        }

        $batchId   = (int) $this->session->userdata('batch_id');
        $adminId   = (int) $this->session->userdata('admin_id');
        $subjectId = (int) $this->input->post('subject_id', true);
        $topicId   = trim((string) $this->input->post('topic_id', true));

        if ($batchId <= 0 || $subjectId <= 0) {
            return $this->json(array('success' => false, 'message' => 'Select a subject first.'), 422);
        }

        $hasTitle  = $this->db->field_exists('title', 'homeworks');
        $hasTopic  = $this->db->field_exists('topic', 'homeworks');
        $hasFile   = $this->db->field_exists('file_name', 'homeworks');
        $hasStatus = $this->db->field_exists('status', 'homeworks');

        $selectCols = "h.id, h.date, h.subject_id, h.batch_id, h.description, h.added_at, "
            . ($hasTitle ? "h.title, " : "'' AS title, ")
            . ($hasTopic ? "h.topic, c.chapter_name, " : "'' AS topic, '' AS chapter_name, ")
            . ($hasFile ? "h.file_name, " : "NULL AS file_name, ")
            . "s.subject_name, u.name AS teacher_name";

        $this->db->select($selectCols, false)
            ->from('homeworks h')
            ->join('subjects s', 's.id = h.subject_id', 'left')
            ->join('users u', 'u.id = h.teacher_id', 'left');
        if ($hasTopic) {
            $this->db->join('chapters c', 'c.id = h.topic', 'left');
        }
        $this->db->where('h.admin_id', $adminId)
            ->where('h.subject_id', $subjectId);
        if ($hasStatus) {
            $this->db->where('h.status', 1);
        }
        $rows = $this->db->order_by('h.id', 'DESC')->get()->result_array();

        $matched = array();
        foreach ($rows as $r) {
            if ($this->batch_matches($r['batch_id'], $batchId)) {
                $matched[] = $r;
            }
        }

        // Mode A: Return Topic / Chapter folders for this subject
        if ($topicId === '') {
            $chapters = $this->db->select('id, chapter_name')
                ->from('chapters')
                ->where('subject_id', $subjectId)
                ->where('status', 1)
                ->order_by('chapter_name', 'ASC')
                ->get()->result_array();

            $counts = array();
            $unassignedCount = 0;
            foreach ($matched as $hw) {
                $tid = trim((string) $hw['topic']);
                if ($tid === '' || $tid === '0') {
                    $unassignedCount++;
                } else {
                    $counts[$tid] = isset($counts[$tid]) ? ($counts[$tid] + 1) : 1;
                }
            }

            $chapterList = array();
            foreach ($chapters as $ch) {
                $cid = (string) $ch['id'];
                $cnt = isset($counts[$cid]) ? $counts[$cid] : 0;
                $chapterList[] = array(
                    'id'             => $cid,
                    'chapter_name'   => (string) $ch['chapter_name'],
                    'homework_count' => $cnt,
                );
            }
            if ($unassignedCount > 0) {
                $chapterList[] = array(
                    'id'             => 'general',
                    'chapter_name'   => 'General Homework',
                    'homework_count' => $unassignedCount,
                );
            }

            return $this->json(array('success' => true, 'chapters' => $chapterList));
        }

        // Mode B: Return Homework items inside the chosen Topic / Chapter
        $items = array();
        foreach ($matched as $r) {
            $tid = trim((string) $r['topic']);
            if ($topicId === 'general') {
                if ($tid !== '' && $tid !== '0') continue;
            } else {
                if ($tid !== $topicId) continue;
            }

            $title = trim((string) $r['title']);
            if ($title === '') {
                $title = (!empty($r['subject_name']) ? $r['subject_name'] : 'Homework') . ' — ' . date('d M Y', strtotime($r['date']));
            }

            $items[] = array(
                'id'             => (int) $r['id'],
                'title'          => $title,
                'description'    => (string) $r['description'],
                'date'           => (string) $r['date'],
                'date_formatted' => !empty($r['date']) ? date('d M Y', strtotime($r['date'])) : '',
                'subject_name'   => !empty($r['subject_name']) ? (string) $r['subject_name'] : '',
                'chapter_name'   => !empty($r['chapter_name']) ? (string) $r['chapter_name'] : 'General',
                'teacher_name'   => !empty($r['teacher_name']) ? (string) $r['teacher_name'] : 'Faculty',
                'has_file'       => !empty($r['file_name']),
                'file_name'      => !empty($r['file_name']) ? (string) $r['file_name'] : '',
                'file_url'       => !empty($r['file_name']) ? base_url('homework/file/' . (int) $r['id']) : '',
            );
        }

        return $this->json(array('success' => true, 'homeworks' => $items));
    }

    /**
     * Authorized Homework Attachment Delivery (`homework/file/(:num)`).
     */
    public function attachment($id = 0)
    {
        $id = (int) $id;
        if ($id <= 0 || !$this->db->field_exists('file_name', 'homeworks')) {
            show_404();
            return;
        }

        $row = $this->db->get_where('homeworks', array('id' => $id), 1)->row_array();
        if (!$row || empty($row['file_name'])) {
            show_404();
            return;
        }

        $role = $this->current_role();
        if ($role === '') {
            // Allow token-authenticated mobile/in-app browser views via student_id + token query
            $studentId = (int) $this->input->get('student_id', true);
            $batchId   = (int) $this->input->get('batch_id', true);
            if ($studentId <= 0 || $batchId <= 0 || !$this->batch_matches($row['batch_id'], $batchId)) {
                redirect(base_url('login'));
                return;
            }
            $enrolled = $this->db->query(
                "SELECT s.id FROM students s
              LEFT JOIN sudent_batchs sb ON sb.student_id = s.id AND sb.batch_id = ?
                  WHERE s.id = ? AND s.status = 1 AND (s.batch_id = ? OR sb.batch_id = ?) LIMIT 1",
                array($batchId, $studentId, $batchId, $batchId)
            )->row_array();
            if (!$enrolled) {
                show_error('Access denied to homework attachment.', 403);
                return;
            }
        } elseif ($role === 'student') {
            $studentId = (int) $this->session->userdata('uid');
            $hwBatches = array_map('intval', $this->parse_batch_ids($row['batch_id']));
            if (empty($hwBatches)) {
                show_404();
                return;
            }
            $ph = implode(',', array_fill(0, count($hwBatches), '?'));
            $binds = array_merge(array($studentId), $hwBatches, $hwBatches);
            $enrolled = $this->db->query(
                "SELECT s.id FROM students s
              LEFT JOIN sudent_batchs sb ON sb.student_id = s.id
                  WHERE s.id = ? AND s.status = 1
                    AND (s.batch_id IN ($ph) OR sb.batch_id IN ($ph)) LIMIT 1",
                $binds
            )->row_array();
            if (!$enrolled) {
                show_error('Access denied to homework attachment.', 403);
                return;
            }
        } else {
            if ((int) $row['admin_id'] !== $this->institute_admin_id()) {
                show_error('Access denied.', 403);
                return;
            }
        }

        if (strpos((string) $row['file_name'], 'gdrive:') === 0 || strpos((string) $row['file_name'], 'gdrive_enc:') === 0) {
            $this->load->library('GoogleDriveCredentialManager', null, 'gdrive');
            $targetUrl = $this->gdrive->buildSignedMaterialUrl((int) $row['admin_id'], 'homework', (int) $row['id'], isset($studentId) ? (int) $studentId : 0, 7200);
            redirect($targetUrl);
            return;
        }

        $filePath = FCPATH . 'uploads/homework/' . basename((string) $row['file_name']);
        if (!is_file($filePath)) {
            show_404();
            return;
        }

        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $mimeMap = array(
            'pdf'  => 'application/pdf',
            'png'  => 'image/png',
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'doc'  => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        );
        $mime = isset($mimeMap[$ext]) ? $mimeMap[$ext] : 'application/octet-stream';
        $disposition = in_array($ext, array('pdf', 'png', 'jpg', 'jpeg', 'webp'), true) ? 'inline' : 'attachment';

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($filePath));
        header('Content-Disposition: ' . $disposition . '; filename="' . basename($filePath) . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($filePath);
        exit;
    }

    private function notify_homework_batches(array $batchIds, $title, $subjectId, $topicId)
    {
        $subRow = $this->db->select('subject_name')->get_where('subjects', array('id' => (int) $subjectId), 1)->row_array();
        $subName = !empty($subRow['subject_name']) ? $subRow['subject_name'] : '';
        $chapRow = $this->db->select('chapter_name')->get_where('chapters', array('id' => (int) $topicId), 1)->row_array();
        $chapName = !empty($chapRow['chapter_name']) ? $chapRow['chapter_name'] : '';

        $notified = array();
        $now = date('Y-m-d H:i:s');
        $this->load->library('FirebaseMessagingService');

        foreach ($batchIds as $bid) {
            $intBid = (int) $bid;
            if ($intBid <= 0) continue;

            $bRow = $this->db->select('batch_name')->get_where('batches', array('id' => $intBid), 1)->row_array();
            $bName = !empty($bRow['batch_name']) ? trim((string)$bRow['batch_name']) : '';
            $metaParts = array_values(array_filter(array($bName, $subName, $chapName)));
            $metaStr = !empty($metaParts) ? (' (' . implode(' • ', $metaParts) . ')') : '';
            $fullMsg = 'New Homework: ' . $title . $metaStr;

            $students = $this->db->query(
                "SELECT DISTINCT s.id FROM students s
              LEFT JOIN sudent_batchs sb ON sb.student_id = s.id AND sb.batch_id = ?
                  WHERE s.status = 1 AND (s.batch_id = ? OR sb.batch_id = ?)",
                array($intBid, $intBid, $intBid)
            )->result_array();

            foreach ($students as $st) {
                $sid = (int) $st['id'];
                if ($sid <= 0 || isset($notified[$sid])) continue;
                $notified[$sid] = true;
                $this->db->insert('notifications', array(
                    'student_id'        => $sid,
                    'batch_id'          => (string) $intBid,
                    'notification_type' => 'Assignment',
                    'msg'               => $fullMsg,
                    'url'               => 'student/homework',
                    'time'              => $now,
                    'seen_by'           => '',
                ));
            }

            try {
                $this->firebasemessagingservice->sendToBatch(
                    $intBid,
                    'New Homework Assigned',
                    $title . $metaStr,
                    array(
                        'type'       => 'homework',
                        'where'      => 'homework',
                        'batch_id'   => (string) $intBid,
                        'batch_name' => $bName,
                        'subject'    => $subName,
                        'subject_id' => (string) $subjectId,
                        'chapter'    => $chapName,
                        'chapter_id' => (string) $topicId,
                        'title'      => $title,
                    )
                );
            } catch (Throwable $e) {
                log_message('error', 'Homework FCM push failed: ' . $e->getMessage());
            }
        }
    }
}
