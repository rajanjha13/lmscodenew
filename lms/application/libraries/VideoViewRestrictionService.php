<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Transactional, low-write video view restriction service.
 *
 * Storage profile:
 * - one policy row per configured batch;
 * - optional one override row per overridden student/batch;
 * - one mutable usage row per student/batch/video after first restricted play;
 * - audit rows only for admin changes/resets (never for progress pings).
 */
class VideoViewRestrictionService
{
    const DEFAULT_RESUME_MINUTES = 30;

    /** @var CI_Controller */
    private $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->load->database();
        $this->CI->load->helper('storefront_v2');
    }

    public function schema_ready()
    {
        return $this->CI->db->table_exists('video_view_policies')
            && $this->CI->db->table_exists('video_view_usage')
            && $this->CI->db->table_exists('video_view_audit')
            && $this->CI->db->table_exists('video_view_student_policies');
    }

    public function effective_policy($student_id, $batch_id)
    {
        $unlimited = array(
            'enabled' => 0,
            'mode' => 'unlimited',
            'max_views_per_video' => 0,
            'resume_minutes' => self::DEFAULT_RESUME_MINUTES,
            'source' => 'default',
        );
        if (!$this->schema_ready()) {
            return $unlimited;
        }

        $batch = $this->CI->db->get_where('video_view_policies', array(
            'batch_id' => (int) $batch_id,
        ), 1)->row_array();
        $override = $this->CI->db->get_where('video_view_student_policies', array(
            'student_id' => (int) $student_id,
            'batch_id' => (int) $batch_id,
        ), 1)->row_array();

        if ($override && $override['mode'] === 'unlimited') {
            $unlimited['source'] = 'student';
            return $unlimited;
        }
        if ($override && $override['mode'] === 'custom') {
            $max = max(1, (int) $override['max_views_per_video']);
            return array(
                'enabled' => 1,
                'mode' => 'limited',
                'max_views_per_video' => $max,
                'resume_minutes' => $batch ? max(1, (int) $batch['resume_minutes']) : self::DEFAULT_RESUME_MINUTES,
                'source' => 'student',
            );
        }
        if (!$batch || !(int) $batch['enabled'] || (int) $batch['max_views_per_video'] < 1) {
            return $unlimited;
        }
        return array(
            'enabled' => 1,
            'mode' => 'limited',
            'max_views_per_video' => (int) $batch['max_views_per_video'],
            'resume_minutes' => max(1, (int) $batch['resume_minutes']),
            'source' => 'batch',
        );
    }

    public function is_enrolled($student_id, $batch_id)
    {
        $student_id = (int) $student_id;
        $batch_id = (int) $batch_id;
        if (!$student_id || !$batch_id) return false;

        $student = $this->CI->db->select('id,batch_id,status')
            ->get_where('students', array('id' => $student_id), 1)->row_array();
        if (!$student || (int) $student['status'] !== 1) return false;

        $linked = ((int) $student['batch_id'] === $batch_id)
            || $this->CI->db->where(array('student_id' => $student_id, 'batch_id' => $batch_id))
                ->count_all_results('sudent_batchs') > 0;
        if (!$linked) return false;

        return !function_exists('student_batch_effective_active')
            || student_batch_effective_active($this->CI, $student_id, $batch_id);
    }

    public function video_in_batch($raw_batch, $batch_id)
    {
        $batch_id = (int) $batch_id;
        if (is_numeric($raw_batch) && (int) $raw_batch === $batch_id) return true;
        $decoded = json_decode((string) $raw_batch, true);
        if (is_array($decoded)) {
            foreach ($decoded as $id) if ((int) $id === $batch_id) return true;
        }
        preg_match_all('/\d+/', (string) $raw_batch, $matches);
        foreach ($matches[0] as $id) if ((int) $id === $batch_id) return true;
        return false;
    }

    private function is_preview(array $video)
    {
        // Web queries use preview_type while the Android compatibility payload
        // aliases the same column as previewType.
        $value = isset($video['preview_type'])
            ? $video['preview_type']
            : (isset($video['previewType']) ? $video['previewType'] : '');
        $value = strtolower(trim($value));
        return in_array($value, array('preview', 'free'), true);
    }

    private function resolvePlaybackUrl(array $video, $student_id, $batch_id)
    {
        $rawUrl = isset($video['url']) ? (string) $video['url'] : '';
        $videoType = isset($video['video_type'])
            ? strtolower(trim((string) $video['video_type']))
            : (isset($video['videoType']) ? strtolower(trim((string) $video['videoType'])) : '');
        if ($videoType === 'gdrive_enc') {
            return '';
        }
        if ($videoType !== 'gdrive') {
            return $rawUrl;
        }
        if ($rawUrl !== '' && strpos($rawUrl, 'gdrive_stream/play/') !== false) {
            return $rawUrl;
        }

        $adminId = !empty($video['admin_id']) ? (int) $video['admin_id'] : 0;
        if ($adminId <= 0 && isset($this->CI->session)) {
            $adminId = (int) $this->CI->session->userdata('admin_id');
        }
        if ($adminId <= 0 && (int) $student_id > 0) {
            $stu = $this->CI->db->select('admin_id')
                ->get_where('students', array('id' => (int) $student_id), 1)->row_array();
            if (!empty($stu['admin_id'])) {
                $adminId = (int) $stu['admin_id'];
            }
        }
        if ($adminId <= 0 && !empty($video['id'])) {
            $vRow = $this->CI->db->select('admin_id')
                ->get_where('video_lectures', array('id' => (int) $video['id']), 1)->row_array();
            if (!empty($vRow['admin_id'])) {
                $adminId = (int) $vRow['admin_id'];
            }
        }

        if (!isset($this->CI->gdrive_cred_mgr)) {
            $this->CI->load->library('GoogleDriveCredentialManager', null, 'gdrive_cred_mgr');
        }

        return $this->CI->gdrive_cred_mgr->buildSignedStreamUrl(
            max(1, $adminId),
            (int) $video['id'],
            (int) $student_id,
            (int) $batch_id,
            7200
        );
    }

    /** Decorate a list in two queries total; restricted rows never expose URL. */
    public function decorate_videos($student_id, $batch_id, array $videos)
    {
        $policy = $this->effective_policy($student_id, $batch_id);
        if (!$policy['enabled'] || !$videos) {
            foreach ($videos as &$video) {
                $video['view_restricted'] = 0;
                $video['view_limit_exempt'] = $this->is_preview($video) ? 1 : 0;
                if (!empty($video['url'])) {
                    $video['url'] = $this->resolvePlaybackUrl($video, $student_id, $batch_id);
                }
            }
            unset($video);
            return $videos;
        }

        $ids = array();
        foreach ($videos as $video) $ids[] = (int) $video['id'];
        $usage = array();
        $rows = $this->CI->db->select('video_id,views_used,session_expires_at')
            ->where('student_id', (int) $student_id)
            ->where('batch_id', (int) $batch_id)
            ->where_in('video_id', array_values(array_unique($ids)))
            ->get('video_view_usage')->result_array();
        foreach ($rows as $row) $usage[(int) $row['video_id']] = $row;

        $now = time();
        foreach ($videos as &$video) {
            if ($this->is_preview($video)) {
                $video['view_restricted'] = 0;
                $video['view_limit_exempt'] = 1;
                if (!empty($video['url'])) {
                    $video['url'] = $this->resolvePlaybackUrl($video, $student_id, $batch_id);
                }
                continue;
            }
            $row = isset($usage[(int) $video['id']]) ? $usage[(int) $video['id']] : array();
            $used = isset($row['views_used']) ? (int) $row['views_used'] : 0;
            $expires = !empty($row['session_expires_at']) ? strtotime($row['session_expires_at']) : 0;
            $video['view_restricted'] = 1;
            $video['view_limit_exempt'] = 0;
            $video['views_total'] = (int) $policy['max_views_per_video'];
            $video['views_used'] = $used;
            $video['views_remaining'] = max(0, (int) $policy['max_views_per_video'] - $used);
            $video['resume_active'] = $expires > $now ? 1 : 0;
            $video['resume_until'] = $expires > $now ? date(DATE_ATOM, $expires) : null;
            $video['url'] = null;
        }
        unset($video);
        return $videos;
    }

    public function grant($student_id, $batch_id, $video_id)
    {
        $student_id = (int) $student_id;
        $batch_id = (int) $batch_id;
        $video_id = (int) $video_id;
        if (!$this->is_enrolled($student_id, $batch_id)) {
            return array('success' => false, 'code' => 'NOT_ENROLLED', 'message' => 'Batch access is not active.');
        }
        $video = $this->CI->db->select('id,admin_id,url,video_type,batch,status,preview_type')
            ->get_where('video_lectures', array('id' => $video_id, 'status' => 1), 1)->row_array();
        if (!$video || !$this->video_in_batch($video['batch'], $batch_id)) {
            return array('success' => false, 'code' => 'VIDEO_NOT_FOUND', 'message' => 'Video is not available in this batch.');
        }

        $resolvedUrl = $this->resolvePlaybackUrl($video, $student_id, $batch_id);
        $videoType   = isset($video['video_type']) ? (string) $video['video_type'] : '';

        $policy = $this->effective_policy($student_id, $batch_id);
        if (!$policy['enabled'] || $this->is_preview($video)) {
            return array(
                'success' => true, 'restricted' => false, 'reused' => true,
                'url' => $resolvedUrl, 'video_type' => $videoType,
                'views_total' => null, 'views_remaining' => null,
            );
        }

        $now = date('Y-m-d H:i:s');
        $expires = date('Y-m-d H:i:s', time() + ((int) $policy['resume_minutes'] * 60));
        $this->CI->db->trans_begin();
        $this->CI->db->query(
            "INSERT IGNORE INTO video_view_usage
                (student_id,batch_id,video_id,views_used,reset_generation,created_at,updated_at)
             VALUES (?,?,?,?,0,?,?)",
            array($student_id, $batch_id, $video_id, 0, $now, $now)
        );
        $usage = $this->CI->db->query(
            'SELECT * FROM video_view_usage WHERE student_id=? AND batch_id=? AND video_id=? FOR UPDATE',
            array($student_id, $batch_id, $video_id)
        )->row_array();
        if (!$usage) {
            $this->CI->db->trans_rollback();
            return array('success' => false, 'code' => 'GRANT_FAILED', 'message' => 'Could not start playback.');
        }

        $active = !empty($usage['session_expires_at']) && strtotime($usage['session_expires_at']) > time();
        $used = (int) $usage['views_used'];
        if (!$active && $used >= (int) $policy['max_views_per_video']) {
            $this->CI->db->trans_rollback();
            return array(
                'success' => false, 'code' => 'VIEW_LIMIT_REACHED',
                'message' => 'The view limit for this lecture has been reached.',
                'views_total' => (int) $policy['max_views_per_video'], 'views_remaining' => 0,
            );
        }

        if (!$active) {
            $used++;
            $this->CI->db->where('id', (int) $usage['id'])->update('video_view_usage', array(
                'views_used' => $used,
                'session_started_at' => $now,
                'session_expires_at' => $expires,
                'session_key_hash' => null,
                'updated_at' => $now,
            ));
        } else {
            $expires = $usage['session_expires_at'];
        }

        if ($this->CI->db->trans_status() === false) {
            $this->CI->db->trans_rollback();
            return array('success' => false, 'code' => 'GRANT_FAILED', 'message' => 'Could not start playback.');
        }
        $this->CI->db->trans_commit();
        return array(
            'success' => true,
            'restricted' => true,
            'reused' => $active,
            'url' => $resolvedUrl,
            'video_type' => $videoType,
            'views_total' => (int) $policy['max_views_per_video'],
            'views_used' => $used,
            'views_remaining' => max(0, (int) $policy['max_views_per_video'] - $used),
            'resume_until' => date(DATE_ATOM, strtotime($expires)),
        );
    }

    /**
     * Record offline play grants deducted while Laptop/Mobile device was disconnected.
     */
    public function record_offline_views($student_id, array $events)
    {
        $student_id = (int) $student_id;
        if ($student_id <= 0 || !$this->schema_ready() || empty($events)) {
            return 0;
        }
        $recorded = 0;
        $now = date('Y-m-d H:i:s');
        foreach ($events as $ev) {
            if (!is_array($ev)) continue;
            $batch_id = isset($ev['batch_id']) ? (int) $ev['batch_id'] : 0;
            $video_id = isset($ev['video_id']) ? (int) $ev['video_id'] : 0;
            $count = isset($ev['count']) ? max(1, min(10, (int) $ev['count'])) : 1;
            if ($batch_id <= 0 || $video_id <= 0) continue;
            if (!$this->is_enrolled($student_id, $batch_id)) continue;

            $policy = $this->effective_policy($student_id, $batch_id);
            if (empty($policy['enabled'])) continue;

            $video = $this->CI->db->select('id,batch,preview_type')
                ->get_where('video_lectures', array('id' => $video_id, 'status' => 1), 1)->row_array();
            if (!$video || !$this->video_in_batch($video['batch'], $batch_id) || $this->is_preview($video)) {
                continue;
            }

            $this->CI->db->trans_begin();
            $this->CI->db->query(
                "INSERT IGNORE INTO video_view_usage
                    (student_id,batch_id,video_id,views_used,reset_generation,created_at,updated_at)
                 VALUES (?,?,?,?,0,?,?)",
                array($student_id, $batch_id, $video_id, 0, $now, $now)
            );
            $usage = $this->CI->db->query(
                'SELECT * FROM video_view_usage WHERE student_id=? AND batch_id=? AND video_id=? FOR UPDATE',
                array($student_id, $batch_id, $video_id)
            )->row_array();
            if ($usage) {
                $maxViews = (int) $policy['max_views_per_video'];
                $nextUsed = min($maxViews, ((int) $usage['views_used']) + $count);
                $this->CI->db->where('id', (int) $usage['id'])->update('video_view_usage', array(
                    'views_used' => $nextUsed,
                    'updated_at' => $now,
                ));
                $recorded++;
            }
            if ($this->CI->db->trans_status() === false) {
                $this->CI->db->trans_rollback();
            } else {
                $this->CI->db->trans_commit();
            }
        }
        return $recorded;
    }

    public function audit($action, $batch_id, $student_id, $video_id, $actor_id, array $details)
    {
        if (!$this->CI->db->table_exists('video_view_audit')) return;
        $this->CI->db->insert('video_view_audit', array(
            'action' => substr((string) $action, 0, 24),
            'student_id' => $student_id ? (int) $student_id : null,
            'batch_id' => (int) $batch_id,
            'video_id' => $video_id ? (int) $video_id : null,
            'actor_id' => $actor_id ? (int) $actor_id : null,
            'details' => json_encode($details, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'created_at' => date('Y-m-d H:i:s'),
        ));
    }
}
