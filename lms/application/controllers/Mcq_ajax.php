<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * MCQ V2 — all JSON AJAX endpoints.
 * Admin endpoints require role 1 or 2 (admin/subadmin).
 * Student endpoints require role 'student'.
 */
class Mcq_ajax extends CI_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->model('Mcq_model', 'mcq');
        // Suppress DB debug output during schema boot so any DDL error doesn't
        // corrupt the JSON response with HTML.
        $prev = $this->db->db_debug;
        $this->db->db_debug = false;
        try { $this->mcq->ensure_schema(); } catch (Exception $e) { /* schema already exists */ }
        $this->db->db_debug = $prev;
        if (!$this->input->is_ajax_request()) {
            show_error('Direct access not allowed', 403);
        }
    }

    /* ------------------------------------------------------------------
       Helpers
       ------------------------------------------------------------------ */
    private function json($data, $code = 200) {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }
    private function ok($data = [], $msg = 'OK') {
        $this->json(array_merge(['status' => 1, 'msg' => $msg], $data));
    }
    private function fail($msg = 'Error', $extra = []) {
        $this->json(array_merge(['status' => 0, 'msg' => $msg], $extra));
    }
    private function require_admin() {
        $role = $this->session->userdata('role');
        if ($role != 1 && $role != 2) { $this->fail('Unauthorised', []); }
        return (int)$this->session->userdata('uid');
    }
    private function require_student() {
        $role = $this->session->userdata('role');
        if ($role !== 'student' && $role !== 4) { $this->fail('Unauthorised', []); }
        return (int)$this->session->userdata('uid');
    }
    private function post($k, $xss = true) {
        return $this->input->post($k, $xss);
    }

    /* ==================================================================
       ADMIN — TOPICS
       ================================================================== */
    public function topics_list() {
        $admin_id   = $this->require_admin();
        $batch_id   = (int)$this->post('batch_id');
        $subject_id = (int)$this->post('subject_id');
        if (!$batch_id || !$subject_id) { $this->fail('batch_id and subject_id required'); }
        $topics = $this->mcq->get_topics($admin_id, $batch_id, $subject_id);
        $this->ok(['topics' => $topics]);
    }

    public function topic_save() {
        $admin_id   = $this->require_admin();
        $batch_id   = (int)$this->post('batch_id');
        $subject_id = (int)$this->post('subject_id');
        $name       = trim((string)$this->post('name'));
        if (!$batch_id || !$subject_id || $name === '') {
            $this->fail('batch_id, subject_id and name are required');
        }
        $id = $this->mcq->save_topic($admin_id, $batch_id, $subject_id, $name);
        if (!$id) { $this->fail('Could not save topic'); }
        $this->ok(['id' => $id], 'Topic saved');
    }

    /* ==================================================================
       ADMIN — TEST CRUD
       ================================================================== */
    public function test_save() {
        $admin_id   = $this->require_admin();
        $test_id    = (int)$this->post('test_id');

        $payload = [
            'admin_id'          => $admin_id,
            'batch_id'          => (int)$this->post('batch_id'),
            'subject_id'        => (int)$this->post('subject_id'),
            'topic_id'          => (int)$this->post('topic_id'),
            'title'             => trim((string)$this->post('title')),
            'instructions'      => trim((string)$this->post('instructions')),
            'type'              => (int)$this->post('type') === 1 ? 1 : 2,
            'duration_seconds'  => max(60, (int)$this->post('duration_seconds')),
            'negative_marks'    => max(0, (float)$this->post('negative_marks')),
            'pass_percentage'   => $this->post('pass_percentage') !== '' ? (float)$this->post('pass_percentage') : null,
            'shuffle_questions' => $this->post('shuffle_questions') ? 1 : 0,
            'shuffle_options'   => $this->post('shuffle_options')   ? 1 : 0,
            'proctoring_enabled' => $this->post('proctoring_enabled') ? 1 : 0,
            'status'            => $this->post('publish') ? 'PUBLISHED' : 'DRAFT',
            'created_by'        => $admin_id,
        ];
        if ($payload['type'] === 1) {
            $payload['scheduled_date'] = $this->post('scheduled_date') ?: null;
            $payload['start_time']     = $this->post('start_time') ? date('H:i:s', strtotime($this->post('start_time'))) : null;
        }

        if (!$payload['batch_id'] || !$payload['subject_id'] || !$payload['topic_id'] || $payload['title'] === '') {
            $this->fail('batch, subject, topic and title are required');
        }

        if ($test_id > 0) {
            $prevTest = $this->mcq->get_test($test_id, $admin_id);
            $wasDraft = $prevTest && strtoupper((string)($prevTest['status'] ?? '')) !== 'PUBLISHED';
            $this->mcq->update_test($test_id, $payload, $admin_id);
            if ($wasDraft && $payload['status'] === 'PUBLISHED') {
                $this->notify_batch_new_test($payload['batch_id'], $payload['title'], $payload['type'], $test_id, $payload['subject_id'], $payload['topic_id']);
            }
            $this->ok(['test_id' => $test_id], 'Test updated');
        } else {
            $new_id = $this->mcq->create_test($payload);
            if ($new_id > 0 && $payload['status'] === 'PUBLISHED') {
                $this->notify_batch_new_test($payload['batch_id'], $payload['title'], $payload['type'], $new_id, $payload['subject_id'], $payload['topic_id']);
            }
            $this->ok(['test_id' => $new_id], 'Test created');
        }
    }

    private function notify_batch_new_test($batch_id, $test_title, $test_type, $test_id, $subject_id = 0, $topic_id = 0) {
        $batch_id = (int)$batch_id;
        if ($batch_id <= 0) return;
        $isMock = ((int)$test_type === 1);
        $bRow = $this->db->select('batch_name')->get_where('batches', array('id' => $batch_id), 1)->row_array();
        $bName = !empty($bRow['batch_name']) ? trim((string)$bRow['batch_name']) : '';
        $sRow = ((int)$subject_id > 0) ? $this->db->select('subject_name')->get_where('subjects', array('id' => (int)$subject_id), 1)->row_array() : null;
        $sName = !empty($sRow['subject_name']) ? trim((string)$sRow['subject_name']) : '';
        $cRow = ((int)$topic_id > 0) ? $this->db->select('chapter_name')->get_where('chapters', array('id' => (int)$topic_id), 1)->row_array() : null;
        $cName = !empty($cRow['chapter_name']) ? trim((string)$cRow['chapter_name']) : '';
        $metaParts = array_values(array_filter(array($bName, $sName, $cName)));
        $metaStr = !empty($metaParts) ? (' (' . implode(' • ', $metaParts) . ')') : '';

        $pushTitle = $isMock ? 'New Mock Test Available' : 'New Practice Test Available';
        $msgText = trim((string)$test_title) . $metaStr;
        $notifType = $isMock ? 'Mock-Test' : 'Practice-Test';
        $whereType = $isMock ? 'mock_test' : 'practice_paper';
        $now = date('Y-m-d H:i:s');

        try {
            $rows = $this->db->query(
                "SELECT DISTINCT s.id
                   FROM students s
              LEFT JOIN sudent_batchs sb ON sb.student_id = s.id AND sb.batch_id = ?
                  WHERE s.status = 1 AND (s.batch_id = ? OR sb.batch_id = ?)",
                array($batch_id, $batch_id, $batch_id)
            )->result_array();
            foreach ($rows as $st) {
                $sid = (int)($st['id'] ?? 0);
                if ($sid <= 0) continue;
                $this->db->insert('notifications', array(
                    'student_id'        => $sid,
                    'batch_id'          => (string)$batch_id,
                    'notification_type' => $notifType,
                    'msg'               => ($isMock ? 'New Mock Test: ' : 'New Practice Test: ') . $msgText,
                    'url'               => $isMock ? 'student/mock-paper' : 'student/practice-paper',
                    'time'              => $now,
                    'seen_by'           => '',
                ));
            }
            $this->load->library('OneSignalHelper');
            $this->onesignalhelper->sendToBatch(
                (string)$batch_id,
                $pushTitle,
                $msgText,
                array(
                    'type'       => $whereType,
                    'batch_id'   => (string)$batch_id,
                    'batch_name' => $bName,
                    'subject'    => $sName,
                    'subject_id' => (string)$subject_id,
                    'chapter'    => $cName,
                    'chapter_id' => (string)$topic_id,
                    'test_id'    => (string)$test_id,
                    'title'      => (string)$test_title,
                )
            );
        } catch (Throwable $e) {
            log_message('error', 'Mcq_ajax notify_batch_new_test failed: ' . $e->getMessage());
        }
    }

    public function test_list() {
        $admin_id = $this->require_admin();
        $filters  = [
            'batch_id'   => (int)$this->post('batch_id'),
            'subject_id' => (int)$this->post('subject_id'),
            'topic_id'   => (int)$this->post('topic_id'),
            'status'     => $this->post('status'),
        ];
        $tests = $this->mcq->get_tests($admin_id, $filters);
        $this->ok(['tests' => $tests]);
    }

    public function test_delete() {
        $admin_id = $this->require_admin();
        $test_id  = (int)$this->post('test_id');
        $test     = $this->mcq->get_test($test_id, $admin_id);
        if (!$test) { $this->fail('Test not found'); }

        $prev = $this->db->db_debug;
        $this->db->db_debug = false;

        // Cascade: remove child rows first to avoid orphaned analytics data.
        // 1) Get all attempt IDs for this test so we can wipe answers + violations.
        $att_ids = $this->db->query(
            'SELECT id FROM mcq_attempts WHERE test_id = ?', [$test_id]
        )->result_array();

        if (!empty($att_ids)) {
            $ids = array_column($att_ids, 'id');
            $ph  = implode(',', array_fill(0, count($ids), '?'));
            $this->db->query("DELETE FROM mcq_answers    WHERE attempt_id IN ($ph)", $ids);
            $this->db->query("DELETE FROM mcq_violations WHERE attempt_id IN ($ph)", $ids);
        }

        $this->db->delete('mcq_attempts',  ['test_id'    => $test_id]);
        $this->db->delete('mcq_questions', ['test_id'    => $test_id]);
        $this->db->delete('mcq_sections',  ['test_id'    => $test_id]);
        $this->db->delete('mcq_tests',     ['id' => $test_id, 'admin_id' => $admin_id]);

        $this->db->db_debug = $prev;
        $this->ok([], 'Test deleted');
    }

    public function test_toggle_status() {
        $admin_id = $this->require_admin();
        $test_id  = (int)$this->post('test_id');
        $test     = $this->mcq->get_test($test_id, $admin_id);
        if (!$test) { $this->fail('Test not found'); }
        $new_status = ($test['status'] === 'PUBLISHED') ? 'DRAFT' : 'PUBLISHED';
        $this->mcq->update_test($test_id, ['status' => $new_status], $admin_id);
        if ($new_status === 'PUBLISHED') {
            $this->notify_batch_new_test((int)$test['batch_id'], (string)$test['title'], (int)$test['type'], $test_id, (int)($test['subject_id'] ?? 0), (int)($test['topic_id'] ?? 0));
        }
        // NOTE: key is 'new_status', NOT 'status' — 'status' is reserved for the success flag (1/0)
        $this->ok(['new_status' => $new_status], 'Status updated to ' . $new_status);
    }

    /* ==================================================================
       ADMIN — SECTIONS
       ================================================================== */
    public function sections_save() {
        $admin_id = $this->require_admin();
        $test_id  = (int)$this->post('test_id');
        $test     = $this->mcq->get_test($test_id, $admin_id);
        if (!$test) { $this->fail('Test not found'); }
        $raw = $this->input->post('sections', false);
        $sections = is_array($raw) ? $raw : (json_decode($raw, true) ?: []);
        $this->mcq->save_sections($test_id, $sections);
        $this->ok(['sections' => $this->mcq->get_sections($test_id)], 'Sections saved');
    }

    /* ==================================================================
       ADMIN — QUESTIONS
       ================================================================== */
    public function question_save() {
        $admin_id = $this->require_admin();
        $test_id  = (int)$this->post('test_id');
        $test     = $this->mcq->get_test($test_id, $admin_id);
        if (!$test) { $this->fail('Test not found'); }

        $correct = strtoupper(trim((string)$this->post('correct_key')));
        if (!in_array($correct, ['A','B','C','D'])) { $this->fail('correct_key must be A, B, C or D'); }

        $q_data = [
            'test_id'        => $test_id,
            'section_id'     => ($this->post('section_id') !== '' && $this->post('section_id') !== null) ? (int)$this->post('section_id') : null,
            'question_text'  => trim((string)$this->post('question_text')),
            'option_a'       => trim((string)$this->post('option_a')),
            'option_b'       => trim((string)$this->post('option_b')),
            'option_c'       => trim((string)$this->post('option_c')),
            'option_d'       => trim((string)$this->post('option_d')),
            'correct_key'    => $correct,
            'marks'          => max(0, (float)$this->post('marks')) ?: 1.00,
            'negative_marks' => max(0, (float)$this->post('negative_marks')),
            'image_url'      => null,
        ];
        if (empty($q_data['question_text']) || empty($q_data['option_a']) || empty($q_data['option_b'])
            || empty($q_data['option_c']) || empty($q_data['option_d'])) {
            $this->fail('question_text and all options are required');
        }

        // Handle image upload
        if (!empty($_FILES['image']['name'])) {
            $dir = FCPATH . 'uploads/mcq_images/';
            if (!is_dir($dir)) { @mkdir($dir, 0755, true); }
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg','jpeg','png','gif','webp'])) {
                $this->fail('Only jpg/png/gif/webp allowed for images');
            }
            $fname = 'q_' . time() . '_' . mt_rand(1000,9999) . '.' . $ext;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $dir . $fname)) {
                $webp_helper = APPPATH . 'helpers/webp_upload_helper.php';
                if (is_file($webp_helper)) {
                    require_once $webp_helper;
                    if (function_exists('webp_convert_file')) {
                        $conv = webp_convert_file($dir . $fname, 82, 1920);
                        if ($conv !== '' && is_file($conv)) $fname = basename($conv);
                    }
                }
                $q_data['image_url'] = 'uploads/mcq_images/' . $fname;
            }
        }

        $q_id_raw = $this->post('q_id');
        if ($q_id_raw) { $q_data['id'] = (int)$q_id_raw; }

        $q_id = $this->mcq->save_question($q_data);
        $this->mcq->update_test_marks($test_id);
        $this->ok(['q_id' => $q_id, 'total_marks' => $this->mcq->get_test($test_id)['total_marks']], 'Question saved');
    }

    public function question_delete() {
        $admin_id = $this->require_admin();
        $test_id  = (int)$this->post('test_id');
        $q_id     = (int)$this->post('q_id');
        $test     = $this->mcq->get_test($test_id, $admin_id);
        if (!$test) { $this->fail('Test not found'); }
        $this->mcq->delete_question($q_id, $test_id);
        $total = $this->mcq->update_test_marks($test_id);
        $count = count($this->mcq->get_questions($test_id));
        $this->ok(['total_marks' => $total, 'question_count' => $count], 'Question deleted');
    }

    public function questions_list() {
        $admin_id = $this->require_admin();
        $test_id  = (int)$this->post('test_id');
        $test     = $this->mcq->get_test($test_id, $admin_id);
        if (!$test) { $this->fail('Test not found'); }
        $this->ok([
            'questions' => $this->mcq->get_questions($test_id),
            'sections'  => $this->mcq->get_sections($test_id),
        ]);
    }

    /* Import questions from a CSV file (multipart form POST) */
    public function question_import() {
        $admin_id = $this->require_admin();
        $test_id  = (int)$this->post('test_id');
        $test     = $this->mcq->get_test($test_id, $admin_id);
        if (!$test) { $this->fail('Test not found'); }

        if (empty($_FILES['csvfile']['tmp_name'])) { $this->fail('No file uploaded'); }

        $tmp = $_FILES['csvfile']['tmp_name'];
        $ext = strtolower(pathinfo($_FILES['csvfile']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['csv', 'txt'])) { $this->fail('Please upload a CSV file (.csv)'); }

        $handle = @fopen($tmp, 'r');
        if (!$handle) { $this->fail('Could not read uploaded file'); }

        $imported = 0;
        $errors   = [];
        $row      = 0;
        $default_neg = (float)$test['negative_marks'];

        while (($cols = fgetcsv($handle, 4096, ',')) !== false) {
            $row++;
            if ($row === 1) { continue; } // skip header row
            // Trim BOM from first cell
            $cols[0] = ltrim($cols[0], "\xEF\xBB\xBF");
            if (count($cols) < 6) { $errors[] = "Row $row: need at least 6 columns"; continue; }

            $q_text     = trim($cols[0]);
            $opt_a      = trim($cols[1]);
            $opt_b      = trim($cols[2]);
            $opt_c      = trim($cols[3]);
            $opt_d      = trim($cols[4]);
            $correct    = strtoupper(trim($cols[5]));
            $marks      = isset($cols[6]) && $cols[6] !== '' ? max(0.01, (float)$cols[6]) : 1.0;
            $neg        = isset($cols[7]) && $cols[7] !== '' ? max(0, (float)$cols[7]) : $default_neg;

            if (!$q_text)                             { $errors[] = "Row $row: empty question text"; continue; }
            if (!in_array($correct, ['A','B','C','D'])) { $errors[] = "Row $row: correct_key must be A/B/C/D, got '$correct'"; continue; }
            if (!$opt_a || !$opt_b || !$opt_c || !$opt_d) { $errors[] = "Row $row: all four options are required"; continue; }

            $this->mcq->save_question([
                'test_id'        => $test_id,
                'question_text'  => $q_text,
                'option_a'       => $opt_a,
                'option_b'       => $opt_b,
                'option_c'       => $opt_c,
                'option_d'       => $opt_d,
                'correct_key'    => $correct,
                'marks'          => $marks,
                'negative_marks' => $neg,
            ]);
            $imported++;
        }
        fclose($handle);

        if ($imported > 0) {
            $this->mcq->update_test_marks($test_id);
            $this->ok(['imported' => $imported, 'errors' => $errors, 'error_count' => count($errors)],
                      "$imported question(s) imported" . (count($errors) ? ', ' . count($errors) . ' row(s) skipped' : ''));
        } else {
            $this->fail('No questions imported. ' . implode('; ', array_slice($errors, 0, 3)));
        }
    }

    /* ==================================================================
       ADMIN — ANALYTICS
       ================================================================== */
    public function analytics() {
        $admin_id = $this->require_admin();
        $test_id  = (int)$this->post('test_id');
        $data     = $this->mcq->get_test_analytics($test_id, $admin_id);
        if (!$data) { $this->fail('Test not found'); }
        $this->ok(['data' => $data]);
    }

    /* ==================================================================
       STUDENT — FETCH AVAILABLE TESTS
       ================================================================== */
    public function student_tests() {
        $student_id = $this->require_student();
        $batch_id   = (int)$this->session->userdata('batch_id');
        $type       = $this->post('type') ? (int)$this->post('type') : null;
        $tests      = $this->mcq->get_student_tests($batch_id, $type);

        if (empty($tests)) {
            $this->ok(['tests' => []]);
            return;
        }

        // Batch-load ALL attempts for this student+tests in ONE query (replaces N×2 queries).
        $test_ids = array_column($tests, 'id');
        $placeholders = implode(',', array_fill(0, count($test_ids), '?'));
        $binds = array_merge([$student_id], $test_ids);

        $rows = $this->db->query(
            "SELECT id, test_id, status, score, max_score, correct_count,
                    incorrect_count, unanswered_count, submitted_at, deadline_at
             FROM mcq_attempts
             WHERE student_id = ? AND test_id IN ($placeholders)
             ORDER BY id DESC",
            $binds
        )->result_array();

        // Build map: test_id → best row per status (prefer IN_PROGRESS > SUBMITTED)
        $attempt_map = [];
        foreach ($rows as $row) {
            $tid = $row['test_id'];
            if (!isset($attempt_map[$tid])) {
                $attempt_map[$tid] = $row;
            } elseif ($row['status'] === 'IN_PROGRESS') {
                // Active attempt takes priority over earlier submitted ones
                $attempt_map[$tid] = $row;
            }
        }

        foreach ($tests as &$t) {
            $att = $attempt_map[$t['id']] ?? null;
            if (!$att) {
                $t['attempt_status'] = 'NOT_STARTED';
                $t['attempt_id']     = null;
            } else {
                $t['attempt_status'] = $att['status']; // IN_PROGRESS or SUBMITTED
                $t['attempt_id']     = (int)$att['id'];
                if ($att['status'] === 'SUBMITTED') {
                    $max = (float)$att['max_score'];
                    $t['score_pct'] = $max > 0 ? round(((float)$att['score'] / $max) * 100, 2) : 0;
                    $t['answered_count'] = (int)$att['correct_count'] + (int)$att['incorrect_count'];
                    $t['submitted_at']   = $att['submitted_at'];
                }
            }
        }
        $this->ok(['tests' => $tests]);
    }

    /* ==================================================================
       STUDENT — START / RESUME ATTEMPT
       ================================================================== */
    public function start_test() {
        $student_id = $this->require_student();
        $test_id    = (int)$this->post('test_id');
        $test       = $this->mcq->get_test($test_id);
        if (!$test || $test['status'] !== 'PUBLISHED') { $this->fail('Test not available'); }

        // check already submitted
        $already = $this->db->get_where('mcq_attempts', [
            'test_id'    => $test_id,
            'student_id' => $student_id,
            'status'     => 'SUBMITTED',
        ])->row_array();
        if ($already) { $this->fail('You have already submitted this test'); }

        // resume existing
        $active = $this->mcq->get_active_attempt($test_id, $student_id);
        if ($active) {
            $secs_left = max(0, strtotime($active['deadline_at']) - time());
            $this->ok([
                'attempt_id' => (int)$active['id'],
                'secs_left'  => $secs_left,
                'deadline'   => $active['deadline_at'],
                'resumed'    => true,
            ], 'Resumed');
            return;
        }

        $deadline_at = date('Y-m-d H:i:s', time() + (int)$test['duration_seconds']);
        $att_id      = $this->mcq->start_attempt($test_id, $student_id, $deadline_at);
        $this->ok([
            'attempt_id' => $att_id,
            'secs_left'  => (int)$test['duration_seconds'],
            'deadline'   => $deadline_at,
            'resumed'    => false,
        ], 'Started');
    }

    /* ==================================================================
       STUDENT — LOAD EXAM (questions snapshot)
       ================================================================== */
    public function exam_data() {
        $student_id = $this->require_student();
        $attempt_id = (int)$this->post('attempt_id');
        $attempt    = $this->mcq->get_attempt($attempt_id, $student_id);
        if (!$attempt || $attempt['status'] !== 'IN_PROGRESS') {
            $this->fail('Attempt not found or already submitted');
        }
        // auto-submit if past deadline
        if (time() > strtotime($attempt['deadline_at'])) {
            $this->mcq->submit_attempt($attempt_id, $student_id, 'TIME_UP');
            $this->fail('Time is up. Test auto-submitted.');
        }

        $test      = $this->mcq->get_test($attempt['test_id']);
        $questions = $this->mcq->get_questions($attempt['test_id']);
        $sections  = $this->mcq->get_sections($attempt['test_id']);
        $answers   = [];
        foreach ($this->mcq->get_answers($attempt_id) as $a) {
            $answers[$a['question_id']] = [
                'selected_key'        => $a['selected_key'],
                'is_bookmarked'       => (bool)$a['is_bookmarked'],
                'is_marked_for_review'=> (bool)$a['is_marked_for_review'],
            ];
        }

        // strip correct_key from question payload for security
        $clean_q = array_map(function($q) {
            unset($q['correct_key']);
            return $q;
        }, $questions);

        $secs_left = max(0, strtotime($attempt['deadline_at']) - time());

        $this->ok([
            'test'      => [
                'id'           => $test['id'],
                'title'        => $test['title'],
                'instructions' => $test['instructions'],
                'duration'     => $test['duration_seconds'],
                'negative_marks'=> $test['negative_marks'],
            ],
            'sections'  => $sections,
            'questions' => $clean_q,
            'answers'   => $answers,
            'secs_left' => $secs_left,
        ]);
    }

    /* ==================================================================
       STUDENT — SAVE ANSWER
       ================================================================== */
    public function save_answer() {
        $student_id  = $this->require_student();
        $attempt_id  = (int)$this->post('attempt_id');
        $question_id = (int)$this->post('question_id');
        $attempt     = $this->mcq->get_attempt($attempt_id, $student_id);
        if (!$attempt || $attempt['status'] !== 'IN_PROGRESS') { $this->fail('Invalid attempt'); }
        if (time() > strtotime($attempt['deadline_at'])) {
            $this->mcq->submit_attempt($attempt_id, $student_id, 'TIME_UP');
            $this->fail('Time is up. Test auto-submitted.');
        }
        $key = $this->post('selected_key');
        $this->mcq->upsert_answer($attempt_id, $question_id, $key !== '' ? $key : null);
        $this->ok([], 'Answer saved');
    }

    /* ==================================================================
       STUDENT — TOGGLE BOOKMARK / REVIEW
       ================================================================== */
    public function toggle_flag() {
        $student_id  = $this->require_student();
        $attempt_id  = (int)$this->post('attempt_id');
        $question_id = (int)$this->post('question_id');
        $type        = $this->post('flag_type'); // 'bookmark' or 'review'
        $attempt     = $this->mcq->get_attempt($attempt_id, $student_id);
        if (!$attempt || $attempt['status'] !== 'IN_PROGRESS') { $this->fail('Invalid attempt'); }
        $ans = $this->db->get_where('mcq_answers', ['attempt_id'=>$attempt_id,'question_id'=>$question_id])->row_array();
        if ($type === 'bookmark') {
            $new = $ans ? !((bool)$ans['is_bookmarked']) : true;
            $this->mcq->upsert_answer($attempt_id, $question_id, null, $new, null);
            $this->ok(['bookmarked' => $new]);
        } else {
            $new = $ans ? !((bool)$ans['is_marked_for_review']) : true;
            $this->mcq->upsert_answer($attempt_id, $question_id, null, null, $new);
            $this->ok(['marked_review' => $new]);
        }
    }

    /* ==================================================================
       STUDENT — LOG VIOLATION
       ================================================================== */
    public function log_violation() {
        $student_id = $this->require_student();
        $attempt_id = (int)$this->post('attempt_id');
        $type       = strtoupper(trim((string)$this->post('type')));
        $attempt    = $this->mcq->get_attempt($attempt_id, $student_id);
        if (!$attempt || $attempt['status'] !== 'IN_PROGRESS') { $this->fail('Invalid attempt'); }

        // Save proctoring screenshot if provided in the POST payload
        $screenshot = $this->input->post('screenshot', false);
        $screenshot_path = null;
        if (!empty($screenshot) && strpos($screenshot, 'data:image/') === 0) {
            $parts = explode(',', $screenshot);
            if (count($parts) > 1) {
                $data = base64_decode($parts[1]);
                if ($data !== false) {
                    $dir = FCPATH . 'uploads/proctoring/';
                    if (!is_dir($dir)) {
                        @mkdir($dir, 0775, true);
                    }
                    $filename = 'violation_' . $attempt_id . '_' . time() . '_' . rand(1000, 9999) . '.jpg';
                    if (@file_put_contents($dir . $filename, $data)) {
                        $screenshot_path = 'uploads/proctoring/' . $filename;
                    }
                }
            }
        }

        $this->mcq->log_violation($attempt_id, $type, $screenshot_path);
        // auto-submit on 3rd+ violation
        if (((int)$attempt['violation_count'] + 1) >= 3) {
            $result = $this->mcq->submit_attempt($attempt_id, $student_id, $type);
            $this->ok(['auto_submitted' => true, 'result' => $result], 'Auto-submitted due to violations');
            return;
        }
        $this->ok(['violation_count' => (int)$attempt['violation_count'] + 1]);
    }

    /* ==================================================================
       STUDENT — SUBMIT
       ================================================================== */
    public function submit_test() {
        $student_id = $this->require_student();
        $attempt_id = (int)$this->post('attempt_id');
        $reason     = $this->post('reason') ?: 'MANUAL';
        $attempt    = $this->mcq->get_attempt($attempt_id, $student_id);
        if (!$attempt) { $this->fail('Attempt not found'); }
        if ($attempt['status'] === 'SUBMITTED') { $this->fail('Already submitted'); }
        $result = $this->mcq->submit_attempt($attempt_id, $student_id, $reason);
        if (!$result) { $this->fail('Could not submit'); }
        $this->ok(['result' => $result], 'Test submitted');
    }

    /* ==================================================================
       STUDENT — RESULT (after submit)
       ================================================================== */
    public function result() {
        $student_id = $this->require_student();
        $attempt_id = (int)$this->post('attempt_id');
        $attempt    = $this->mcq->get_attempt($attempt_id, $student_id);
        if (!$attempt || $attempt['status'] !== 'SUBMITTED') { $this->fail('Result not available'); }

        $test      = $this->mcq->get_test($attempt['test_id']);
        $questions = $this->mcq->get_questions($attempt['test_id']);
        $answers   = [];
        foreach ($this->mcq->get_answers($attempt_id) as $a) {
            $answers[$a['question_id']] = $a;
        }

        $q_review = array_map(function($q) use ($answers) {
            $a = $answers[$q['id']] ?? null;
            return [
                'id'           => $q['id'],
                'question'     => $q['question_text'],
                'image_url'    => $q['image_url'],
                'options'      => ['A'=>$q['option_a'],'B'=>$q['option_b'],'C'=>$q['option_c'],'D'=>$q['option_d']],
                'correct_key'  => $q['correct_key'],
                'selected_key' => $a ? $a['selected_key'] : null,
                'is_correct'   => $a && $a['selected_key'] === $q['correct_key'],
                'section_name' => $q['section_name'] ?? '',
                'marks'        => $q['marks'],
            ];
        }, $questions);

        $pct = $attempt['max_score'] > 0
            ? round(($attempt['score'] / $attempt['max_score']) * 100, 2)
            : 0;

        $this->ok([
            'attempt'    => $attempt,
            'test'       => $test,
            'percentage' => $pct,
            'q_review'   => $q_review,
        ]);
    }
}
