<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * MCQ V2 Model — all database calls for the test platform.
 * Tables: mcq_tests, mcq_topics, mcq_sections, mcq_questions,
 *         mcq_attempts, mcq_answers, mcq_violations
 */
class Mcq_model extends CI_Model {

    public function __construct() {
        parent::__construct();
        $this->load->database();
    }

    /* =====================================================================
       SCHEMA BOOTSTRAP — runs DDL at most once per PHP worker lifetime.
       The static flag means subsequent calls in the same request cycle
       (or any future request on the same FPM worker) are instant no-ops.
       ===================================================================== */
    public function ensure_schema() {
        static $done = false;
        if ($done) return;
        $done = true;

        $prev = $this->db->db_debug;
        $this->db->db_debug = false;

        $this->db->query("CREATE TABLE IF NOT EXISTS `mcq_topics` (
            `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `admin_id`   INT UNSIGNED NOT NULL,
            `batch_id`   INT UNSIGNED NOT NULL DEFAULT 0,
            `subject_id` INT UNSIGNED NOT NULL DEFAULT 0,
            `name`       VARCHAR(150) NOT NULL,
            `status`     TINYINT(1)   NOT NULL DEFAULT 1,
            `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_topic` (`admin_id`,`batch_id`,`subject_id`,`name`),
            KEY `idx_topic_batch_sub` (`admin_id`,`batch_id`,`subject_id`,`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $this->db->query("CREATE TABLE IF NOT EXISTS `mcq_tests` (
            `id`                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `admin_id`          INT UNSIGNED    NOT NULL,
            `batch_id`          INT UNSIGNED    NOT NULL DEFAULT 0,
            `subject_id`        INT UNSIGNED    NOT NULL DEFAULT 0,
            `topic_id`          INT UNSIGNED    NOT NULL DEFAULT 0,
            `title`             VARCHAR(200)    NOT NULL,
            `instructions`      TEXT,
            `type`              TINYINT(1)      NOT NULL DEFAULT 2 COMMENT '1=Mock 2=Practice',
            `scheduled_date`    DATE            DEFAULT NULL,
            `start_time`        TIME            DEFAULT NULL,
            `duration_seconds`  INT UNSIGNED    NOT NULL DEFAULT 3600,
            `negative_marks`    DECIMAL(5,2)    NOT NULL DEFAULT 0.25,
            `pass_percentage`   DECIMAL(5,2)    DEFAULT NULL,
            `total_marks`       DECIMAL(8,2)    NOT NULL DEFAULT 0.00,
            `shuffle_questions` TINYINT(1)      NOT NULL DEFAULT 0,
            `shuffle_options`   TINYINT(1)      NOT NULL DEFAULT 0,
            `status`            VARCHAR(20)     NOT NULL DEFAULT 'DRAFT',
            `created_by`        INT UNSIGNED    NOT NULL DEFAULT 0,
            `created_at`        DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at`        DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_test_batch_sub_topic` (`batch_id`,`subject_id`,`topic_id`),
            KEY `idx_test_admin_status` (`admin_id`,`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $this->db->query("CREATE TABLE IF NOT EXISTS `mcq_sections` (
            `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `test_id`       BIGINT UNSIGNED NOT NULL,
            `name`          VARCHAR(120) NOT NULL,
            `display_order` TINYINT UNSIGNED NOT NULL DEFAULT 1,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_sec_order` (`test_id`,`display_order`),
            KEY `idx_sec_test` (`test_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $this->db->query("CREATE TABLE IF NOT EXISTS `mcq_questions` (
            `id`              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `test_id`         BIGINT UNSIGNED NOT NULL,
            `section_id`      INT UNSIGNED    DEFAULT NULL,
            `question_text`   TEXT            NOT NULL,
            `image_url`       VARCHAR(500)    DEFAULT NULL,
            `option_a`        TEXT            NOT NULL,
            `option_b`        TEXT            NOT NULL,
            `option_c`        TEXT            NOT NULL,
            `option_d`        TEXT            NOT NULL,
            `correct_key`     CHAR(1)         NOT NULL DEFAULT 'A',
            `marks`           DECIMAL(6,2)    NOT NULL DEFAULT 1.00,
            `negative_marks`  DECIMAL(6,2)    NOT NULL DEFAULT 0.25,
            `display_order`   SMALLINT UNSIGNED NOT NULL DEFAULT 1,
            PRIMARY KEY (`id`),
            KEY `idx_q_test` (`test_id`,`display_order`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $this->db->query("CREATE TABLE IF NOT EXISTS `mcq_attempts` (
            `id`               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `test_id`          BIGINT UNSIGNED NOT NULL,
            `student_id`       INT UNSIGNED    NOT NULL,
            `started_at`       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `deadline_at`      DATETIME        NOT NULL,
            `submitted_at`     DATETIME        DEFAULT NULL,
            `status`           VARCHAR(20)     NOT NULL DEFAULT 'IN_PROGRESS',
            `submit_reason`    VARCHAR(30)     DEFAULT NULL,
            `score`            DECIMAL(8,2)    DEFAULT 0.00,
            `max_score`        DECIMAL(8,2)    DEFAULT 0.00,
            `correct_count`    SMALLINT        NOT NULL DEFAULT 0,
            `incorrect_count`  SMALLINT        NOT NULL DEFAULT 0,
            `unanswered_count` SMALLINT        NOT NULL DEFAULT 0,
            `time_taken_secs`  INT             NOT NULL DEFAULT 0,
            `violation_count`  SMALLINT        NOT NULL DEFAULT 0,
            PRIMARY KEY (`id`),
            KEY `idx_att_student` (`student_id`,`test_id`),
            KEY `idx_att_test` (`test_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $this->db->query("CREATE TABLE IF NOT EXISTS `mcq_answers` (
            `id`                  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `attempt_id`          BIGINT UNSIGNED NOT NULL,
            `question_id`         BIGINT UNSIGNED NOT NULL,
            `selected_key`        CHAR(1)         DEFAULT NULL,
            `is_bookmarked`       TINYINT(1)      NOT NULL DEFAULT 0,
            `is_marked_for_review` TINYINT(1)     NOT NULL DEFAULT 0,
            `answered_at`         DATETIME        DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_ans` (`attempt_id`,`question_id`),
            KEY `idx_ans_attempt` (`attempt_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $this->db->query("CREATE TABLE IF NOT EXISTS `mcq_violations` (
            `id`             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `attempt_id`     BIGINT UNSIGNED NOT NULL,
            `violation_type` VARCHAR(40)     NOT NULL,
            `screenshot_path` VARCHAR(255)    DEFAULT NULL,
            `created_at`     DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_vio_attempt` (`attempt_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        // Run additive migrations only after their tables are guaranteed to
        // exist. Keeping DDL out of the model constructor also prevents every
        // MCQ request from attempting a schema change before bootstrap.
        if (!$this->db->field_exists('proctoring_enabled', 'mcq_tests')) {
            $this->db->query("ALTER TABLE `mcq_tests`
                ADD COLUMN `proctoring_enabled` TINYINT(1) NOT NULL DEFAULT 0
                AFTER `shuffle_options`");
        }
        if (!$this->db->field_exists('screenshot_path', 'mcq_violations')) {
            $this->db->query("ALTER TABLE `mcq_violations`
                ADD COLUMN `screenshot_path` VARCHAR(255) DEFAULT NULL");
        }

        // Composite index for leaderboard / analytics queries that filter by
        // test_id + status and order by score / time. MySQL does not support
        // `ADD INDEX IF NOT EXISTS`, so inspect INFORMATION_SCHEMA first.
        $leaderboard_index = $this->db->query(
            "SELECT 1
               FROM information_schema.statistics
              WHERE table_schema = DATABASE()
                AND table_name = 'mcq_attempts'
                AND index_name = 'idx_att_leaderboard'
              LIMIT 1"
        );
        if ($leaderboard_index && !$leaderboard_index->num_rows()) {
            $this->db->query("ALTER TABLE `mcq_attempts`
                ADD INDEX `idx_att_leaderboard`
                (`test_id`, `status`, `score` DESC, `time_taken_secs` ASC)");
        }

        $this->db->db_debug = $prev;
    }

    /* =====================================================================
       TOPICS
       ===================================================================== */
    public function get_topics($admin_id, $batch_id, $subject_id) {
        return $this->db->get_where('mcq_topics', [
            'admin_id'   => (int)$admin_id,
            'batch_id'   => (int)$batch_id,
            'subject_id' => (int)$subject_id,
            'status'     => 1,
        ])->result_array();
    }

    public function save_topic($admin_id, $batch_id, $subject_id, $name) {
        $admin_id   = (int)$admin_id;
        $batch_id   = (int)$batch_id;
        $subject_id = (int)$subject_id;
        $name       = trim($name);
        // check duplicate
        $ex = $this->db->get_where('mcq_topics', [
            'admin_id'   => $admin_id,
            'batch_id'   => $batch_id,
            'subject_id' => $subject_id,
            'name'       => $name,
        ])->row_array();
        if ($ex) { return (int)$ex['id']; }
        $this->db->insert('mcq_topics', [
            'admin_id'   => $admin_id,
            'batch_id'   => $batch_id,
            'subject_id' => $subject_id,
            'name'       => $name,
            'status'     => 1,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        return (int)$this->db->insert_id();
    }

    /* =====================================================================
       TESTS (CRUD)
       ===================================================================== */
    public function get_tests($admin_id, $filters = []) {
        // Use LEFT JOIN aggregates instead of two correlated subqueries per row.
        $sql = "SELECT t.*, tp.name AS topic_name, s.subject_name,
                    COALESCE(qc.question_count, 0) AS question_count,
                    COALESCE(ac.attempt_count,  0) AS attempt_count
                FROM mcq_tests t
                LEFT JOIN mcq_topics  tp ON tp.id = t.topic_id
                LEFT JOIN subjects    s  ON s.id  = t.subject_id
                LEFT JOIN (
                    SELECT test_id, COUNT(*) AS question_count
                    FROM mcq_questions GROUP BY test_id
                ) qc ON qc.test_id = t.id
                LEFT JOIN (
                    SELECT test_id, COUNT(DISTINCT student_id) AS attempt_count
                    FROM mcq_attempts WHERE status = 'SUBMITTED' GROUP BY test_id
                ) ac ON ac.test_id = t.id
                WHERE t.admin_id = ?";
        $binds = [(int)$admin_id];
        if (!empty($filters['batch_id']))   { $sql .= ' AND t.batch_id = ?';   $binds[] = (int)$filters['batch_id']; }
        if (!empty($filters['subject_id'])) { $sql .= ' AND t.subject_id = ?'; $binds[] = (int)$filters['subject_id']; }
        if (!empty($filters['topic_id']))   { $sql .= ' AND t.topic_id = ?';   $binds[] = (int)$filters['topic_id']; }
        if (!empty($filters['status']))     { $sql .= ' AND t.status = ?';     $binds[] = $filters['status']; }
        $sql .= ' ORDER BY t.created_at DESC';
        $q = $this->db->query($sql, $binds);
        return $q ? $q->result_array() : [];
    }

    public function get_test($test_id, $admin_id = null) {
        $this->db->where('id', (int)$test_id);
        if ($admin_id) { $this->db->where('admin_id', (int)$admin_id); }
        return $this->db->get('mcq_tests')->row_array();
    }

    public function create_test($data) {
        $data['created_at'] = date('Y-m-d H:i:s');
        $data['updated_at'] = date('Y-m-d H:i:s');
        $this->db->insert('mcq_tests', $data);
        return (int)$this->db->insert_id();
    }

    public function update_test($test_id, $data, $admin_id) {
        $data['updated_at'] = date('Y-m-d H:i:s');
        $this->db->where('id', (int)$test_id)->where('admin_id', (int)$admin_id);
        return $this->db->update('mcq_tests', $data);
    }

    public function update_test_marks($test_id) {
        $q = $this->db->query("SELECT COALESCE(SUM(marks),0) AS tot FROM mcq_questions WHERE test_id=?", [(int)$test_id]);
        $tot = $q ? (float)$q->row()->tot : 0;
        $this->db->where('id', (int)$test_id)->update('mcq_tests', ['total_marks' => $tot]);
        return $tot;
    }

    /* =====================================================================
       SECTIONS
       ===================================================================== */
    public function get_sections($test_id) {
        return $this->db->order_by('display_order','asc')
            ->get_where('mcq_sections', ['test_id' => (int)$test_id])
            ->result_array();
    }

    public function save_sections($test_id, $sections) {
        $test_id = (int)$test_id;
        $this->db->delete('mcq_sections', ['test_id' => $test_id]);
        foreach ($sections as $i => $sec) {
            $name = trim((string)($sec['name'] ?? ''));
            if ($name === '') { continue; }
            $this->db->insert('mcq_sections', [
                'test_id'       => $test_id,
                'name'          => $name,
                'display_order' => $i + 1,
            ]);
        }
    }

    /* =====================================================================
       QUESTIONS
       ===================================================================== */
    public function get_questions($test_id) {
        return $this->db->select('q.*, s.name AS section_name')
            ->from('mcq_questions q')
            ->join('mcq_sections s', 's.id = q.section_id', 'left')
            ->where('q.test_id', (int)$test_id)
            ->order_by('q.display_order', 'asc')
            ->get()->result_array();
    }

    public function get_question($q_id, $test_id = null) {
        $this->db->where('id', (int)$q_id);
        if ($test_id) { $this->db->where('test_id', (int)$test_id); }
        return $this->db->get('mcq_questions')->row_array();
    }

    public function save_question($data) {
        if (!empty($data['id'])) {
            $id = (int)$data['id'];
            unset($data['id']);
            $this->db->where('id', $id)->update('mcq_questions', $data);
            return $id;
        }
        // next display order
        $q = $this->db->query("SELECT COALESCE(MAX(display_order),0)+1 AS nxt FROM mcq_questions WHERE test_id=?", [(int)$data['test_id']]);
        $data['display_order'] = $q ? (int)$q->row()->nxt : 1;
        $this->db->insert('mcq_questions', $data);
        return (int)$this->db->insert_id();
    }

    public function delete_question($q_id, $test_id) {
        return $this->db->delete('mcq_questions', ['id' => (int)$q_id, 'test_id' => (int)$test_id]);
    }

    public function bulk_reorder_questions($ordered_ids, $test_id) {
        foreach ($ordered_ids as $i => $qid) {
            $this->db->where('id', (int)$qid)->where('test_id', (int)$test_id)
                ->update('mcq_questions', ['display_order' => $i + 1]);
        }
    }

    /* =====================================================================
       STUDENT — TEST VISIBILITY
       ===================================================================== */
    public function get_student_tests($batch_id, $type = null, $exclude_proctored = false) {
        // Single JOIN aggregate replaces per-row correlated subquery.
        $sql = "SELECT t.*, tp.name AS topic_name, s.subject_name,
                    COALESCE(qc.question_count, 0) AS question_count
                FROM mcq_tests t
                LEFT JOIN mcq_topics tp ON tp.id = t.topic_id
                LEFT JOIN subjects   s  ON s.id  = t.subject_id
                LEFT JOIN (
                    SELECT test_id, COUNT(*) AS question_count
                    FROM mcq_questions GROUP BY test_id
                ) qc ON qc.test_id = t.id
                WHERE t.batch_id = ? AND t.status = 'PUBLISHED'";
        $binds = [(int)$batch_id];
        if ($type) { $sql .= ' AND t.type = ?'; $binds[] = (int)$type; }
        if ($exclude_proctored) { $sql .= ' AND t.proctoring_enabled = 0'; }
        $sql .= ' ORDER BY t.created_at DESC';
        $q = $this->db->query($sql, $binds);
        return $q ? $q->result_array() : [];
    }

    /* =====================================================================
       ATTEMPTS
       ===================================================================== */
    public function get_active_attempt($test_id, $student_id) {
        return $this->db->get_where('mcq_attempts', [
            'test_id'    => (int)$test_id,
            'student_id' => (int)$student_id,
            'status'     => 'IN_PROGRESS',
        ])->row_array();
    }

    public function start_attempt($test_id, $student_id, $deadline_at) {
        $this->db->insert('mcq_attempts', [
            'test_id'     => (int)$test_id,
            'student_id'  => (int)$student_id,
            'started_at'  => date('Y-m-d H:i:s'),
            'deadline_at' => $deadline_at,
            'status'      => 'IN_PROGRESS',
        ]);
        return (int)$this->db->insert_id();
    }

    public function get_attempt($attempt_id, $student_id = null) {
        $this->db->where('id', (int)$attempt_id);
        if ($student_id) { $this->db->where('student_id', (int)$student_id); }
        return $this->db->get('mcq_attempts')->row_array();
    }

    /* =====================================================================
       ANSWERS (save per-question, upsert)
       ===================================================================== */
    public function upsert_answer($attempt_id, $question_id, $selected_key = null, $bookmark = null, $review = null) {
        $attempt_id  = (int)$attempt_id;
        $question_id = (int)$question_id;
        $ex = $this->db->get_where('mcq_answers', [
            'attempt_id'  => $attempt_id,
            'question_id' => $question_id,
        ])->row_array();

        $upd = [];
        if ($selected_key !== null) {
            $upd['selected_key']  = in_array(strtoupper($selected_key), ['A','B','C','D']) ? strtoupper($selected_key) : null;
            $upd['answered_at']   = date('Y-m-d H:i:s');
        }
        if ($bookmark !== null) { $upd['is_bookmarked']       = $bookmark ? 1 : 0; }
        if ($review  !== null) { $upd['is_marked_for_review'] = $review  ? 1 : 0; }

        if ($ex) {
            if (!empty($upd)) {
                $this->db->where('id', (int)$ex['id'])->update('mcq_answers', $upd);
            }
        } else {
            $upd['attempt_id']  = $attempt_id;
            $upd['question_id'] = $question_id;
            $this->db->insert('mcq_answers', $upd);
        }
    }

    public function get_answers($attempt_id) {
        return $this->db->get_where('mcq_answers', ['attempt_id' => (int)$attempt_id])->result_array();
    }

    /* =====================================================================
       SUBMIT + SCORE
       ===================================================================== */
    public function submit_attempt($attempt_id, $student_id, $reason = 'MANUAL') {
        $attempt = $this->get_attempt($attempt_id, $student_id);
        if (!$attempt || $attempt['status'] !== 'IN_PROGRESS') { return null; }

        $test = $this->get_test($attempt['test_id']);
        if (!$test) { return null; }

        $questions = $this->get_questions($attempt['test_id']);
        $answers   = [];
        foreach ($this->get_answers($attempt_id) as $a) {
            $answers[$a['question_id']] = $a['selected_key'];
        }

        $score = 0; $correct = 0; $incorrect = 0; $unanswered = 0;
        $max   = 0;
        foreach ($questions as $q) {
            $max += (float)$q['marks'];
            $sel = $answers[$q['id']] ?? null;
            if ($sel === null) {
                $unanswered++;
            } elseif ($sel === $q['correct_key']) {
                $score += (float)$q['marks'];
                $correct++;
            } else {
                $score -= (float)$q['negative_marks'];
                $incorrect++;
            }
        }
        $score      = max(0, round($score, 2));
        $started    = strtotime($attempt['started_at']);
        $time_taken = time() - $started;

        $upd = [
            'submitted_at'     => date('Y-m-d H:i:s'),
            'status'           => 'SUBMITTED',
            'submit_reason'    => $reason,
            'score'            => $score,
            'max_score'        => $max,
            'correct_count'    => $correct,
            'incorrect_count'  => $incorrect,
            'unanswered_count' => $unanswered,
            'time_taken_secs'  => $time_taken,
        ];
        $this->db->where('id', (int)$attempt_id)->update('mcq_attempts', $upd);

        return array_merge($attempt, $upd, [
            'percentage'  => $max > 0 ? round(($score / $max) * 100, 2) : 0,
            'total_q'     => count($questions),
        ]);
    }

    /* =====================================================================
       VIOLATIONS
       ===================================================================== */
    public function log_violation($attempt_id, $type, $screenshot_path = null) {
        $allowed = ['TAB_SWITCH','WINDOW_BLUR','BACK_PRESS','APP_BACKGROUND','FULLSCREEN_EXIT','NOISE_VIOLATION','FACE_NOT_DETECTED','MULTIPLE_FACES'];
        if (!in_array($type, $allowed)) { return; }
        $this->db->insert('mcq_violations', [
            'attempt_id'     => (int)$attempt_id,
            'violation_type' => $type,
            'screenshot_path'=> $screenshot_path,
            'created_at'     => date('Y-m-d H:i:s'),
        ]);
        $this->db->query("UPDATE mcq_attempts SET violation_count = violation_count + 1 WHERE id = ?", [(int)$attempt_id]);
    }

    /* =====================================================================
       ANALYTICS
       ===================================================================== */
    public function get_test_analytics($test_id, $admin_id) {
        $test = $this->get_test($test_id, $admin_id);
        if (!$test) { return null; }

        $q = $this->db->query("
            SELECT
                COUNT(*)                              AS total_attempts,
                COUNT(CASE WHEN status='SUBMITTED' THEN 1 END) AS submitted,
                ROUND(AVG(CASE WHEN status='SUBMITTED' THEN score END),2) AS avg_score,
                ROUND(AVG(CASE WHEN status='SUBMITTED' THEN (score/NULLIF(max_score,0))*100 END),2) AS avg_pct,
                MAX(CASE WHEN status='SUBMITTED' THEN score END) AS top_score,
                COUNT(CASE WHEN status='SUBMITTED' AND violation_count>0 THEN 1 END) AS flagged
            FROM mcq_attempts WHERE test_id=?", [(int)$test_id])->row_array();

        // per-question hit rate
        $q_stats = $this->db->query("
            SELECT qq.id, qq.question_text, qq.correct_key, qq.marks,
                   COUNT(a.id)                                          AS total_ans,
                   SUM(CASE WHEN a.selected_key=qq.correct_key THEN 1 ELSE 0 END) AS correct_ans
            FROM mcq_questions qq
            LEFT JOIN mcq_answers a ON a.question_id=qq.id
                LEFT JOIN mcq_attempts att ON att.id=a.attempt_id AND att.test_id=?
            WHERE qq.test_id=?
            GROUP BY qq.id ORDER BY qq.display_order", [(int)$test_id, (int)$test_id])->result_array();

        // top 10 students
        $leaders = $this->db->query("
            SELECT a.student_id, st.name AS student_name, a.score, a.max_score,
                   ROUND((a.score/NULLIF(a.max_score,0))*100,2) AS pct,
                   a.correct_count, a.time_taken_secs
            FROM mcq_attempts a
            JOIN students st ON st.id=a.student_id
            WHERE a.test_id=? AND a.status='SUBMITTED'
            ORDER BY a.score DESC, a.time_taken_secs ASC
            LIMIT 10", [(int)$test_id])->result_array();

        // in progress students
        $in_progress = $this->db->query("
            SELECT a.student_id, st.name AS student_name, a.started_at, a.deadline_at, a.violation_count
            FROM mcq_attempts a
            JOIN students st ON st.id=a.student_id
            WHERE a.test_id=? AND a.status='IN_PROGRESS'
            ORDER BY a.started_at DESC", [(int)$test_id])->result_array();

        // not attempted students
        $batch_id = (int)$test['batch_id'];
        $not_attempted = [];
        if($batch_id > 0){
            $not_attempted = $this->db->query("
                SELECT s.id AS student_id, s.name AS student_name, s.enrollment_id
                FROM students s
                WHERE s.status=1 AND (s.batch_id=? OR EXISTS(SELECT 1 FROM sudent_batchs sb WHERE sb.student_id=s.id AND sb.batch_id=?))
                AND NOT EXISTS (SELECT 1 FROM mcq_attempts a WHERE a.student_id=s.id AND a.test_id=?)
            ", [$batch_id, $batch_id, (int)$test_id])->result_array();
        }

        // all attempts for this test with student name
        $attempts = $this->db->query("
            SELECT a.id, a.student_id, st.name AS student_name, a.started_at, a.submitted_at, a.status, a.score, a.max_score, a.violation_count, a.submit_reason
            FROM mcq_attempts a
            JOIN students st ON st.id=a.student_id
            WHERE a.test_id=?
            ORDER BY a.started_at DESC", [(int)$test_id])->result_array();

        // all violations for these attempts
        $violations = $this->db->query("
            SELECT v.id, v.attempt_id, v.violation_type, v.screenshot_path, v.created_at
            FROM mcq_violations v
            JOIN mcq_attempts a ON a.id=v.attempt_id
            WHERE a.test_id=?
            ORDER BY v.created_at ASC", [(int)$test_id])->result_array();

        return [
            'test'          => $test,
            'summary'       => $q,
            'q_stats'       => $q_stats,
            'leaders'       => $leaders,
            'in_progress'   => $in_progress,
            'not_attempted' => $not_attempted,
            'attempts'      => $attempts,
            'violations'    => $violations,
        ];
    }

    public function admin_dashboard_stats($admin_id) {
        $q = $this->db->query("
            SELECT
                COUNT(*)                                                 AS total_tests,
                SUM(CASE WHEN status='PUBLISHED' THEN 1 ELSE 0 END)     AS published,
                SUM(CASE WHEN status='DRAFT'     THEN 1 ELSE 0 END)     AS drafts,
                (SELECT COUNT(*) FROM mcq_attempts att
                    JOIN mcq_tests t2 ON t2.id=att.test_id
                    WHERE t2.admin_id=? AND att.status='SUBMITTED')      AS total_attempts
            FROM mcq_tests WHERE admin_id=?", [(int)$admin_id, (int)$admin_id])->row_array();
        return $q ?: [];
    }
}
