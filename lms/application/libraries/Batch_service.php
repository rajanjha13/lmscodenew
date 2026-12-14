<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Central batch-membership queries used by legacy controllers.
 *
 * This is deliberately a small, read-only first extraction. Controllers retain
 * their current routes and response formats while sharing one definition of
 * active batch access. Mutating enrolment operations will move here only after
 * payment and duplicate-callback contract coverage is complete.
 */
class Batch_service
{
    /** @var CI_Controller */
    private $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
    }

    /**
     * Return the batches currently available to a student.
     * A student-level valid_until override preserves access after the batch end
     * date, matching the existing legacy Android behaviour exactly.
     *
     * @param int $student_id
     * @return array
     */
    public function get_active_enrolled_batches($student_id)
    {
        $student_id = (int) $student_id;
        if ($student_id <= 0) {
            return array();
        }

        $today = date('Y-m-d');
        $condition = "sudent_batchs.student_id = {$student_id} AND batches.status = '1' AND ("
            . "(batches.end_date IS NULL OR batches.end_date = '0000-00-00' OR batches.end_date >= '{$today}')"
            . " OR (sudent_batchs.valid_until IS NOT NULL AND sudent_batchs.valid_until <> '0000-00-00' AND sudent_batchs.valid_until >= '{$today}')"
            . ')';

        $rows = $this->CI->db_model->select_data(
            'batches.id, batches.batch_name',
            'sudent_batchs',
            $condition,
            '',
            array('batches.id', 'desc'),
            '',
            array('batches', 'batches.id=sudent_batchs.batch_id')
        );

        return !empty($rows) ? $rows : array();
    }

    /**
     * Verify that a student has active access to one requested batch.
     *
     * @param int $student_id
     * @param int $batch_id
     * @return bool
     */
    public function has_active_batch_access($student_id, $batch_id)
    {
        $student_id = (int) $student_id;
        $batch_id = (int) $batch_id;
        if ($student_id <= 0 || $batch_id <= 0) {
            return false;
        }

        $today = date('Y-m-d');
        $condition = "sudent_batchs.student_id = {$student_id} AND sudent_batchs.batch_id = {$batch_id} AND batches.status = '1' AND ("
            . "(batches.end_date IS NULL OR batches.end_date = '0000-00-00' OR batches.end_date >= '{$today}')"
            . " OR (sudent_batchs.valid_until IS NOT NULL AND sudent_batchs.valid_until <> '0000-00-00' AND sudent_batchs.valid_until >= '{$today}')"
            . ')';

        $row = $this->CI->db_model->select_data(
            'sudent_batchs.id',
            'sudent_batchs',
            $condition,
            1,
            '',
            '',
            array('batches', 'batches.id=sudent_batchs.batch_id')
        );

        return !empty($row);
    }
}
