<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'core/Api_v1_Controller.php';

/**
 * GET /api/v1/me — basic profile + active batches for the signed-in student.
 */
class Me extends Api_v1_Controller
{
    public function index()
    {
        $ctx = $this->require_auth();
        $st  = $ctx['student'];

        $student_id = (int) $st['id'];
        $today = date('Y-m-d');

        $batches = $this->db->query("
            SELECT b.id, b.batch_name, b.start_date, b.end_date, b.batch_image,
                   b.batch_type, sb.access_modes, sb.valid_until
            FROM `sudent_batchs` sb
            JOIN `batches` b ON b.id = sb.batch_id
            WHERE sb.student_id = " . $student_id . "
              AND b.status = 1
              AND (b.end_date IS NULL OR CAST(b.end_date AS CHAR) = '' OR CAST(b.end_date AS CHAR) = '0000-00-00'
                   OR CAST(b.end_date AS CHAR) >= " . $this->db->escape($today) . "
                   OR (sb.valid_until IS NOT NULL AND CAST(sb.valid_until AS CHAR) >= " . $this->db->escape($today) . "))
            ORDER BY b.id DESC
        ")->result_array();

        $batches_out = array();
        foreach ($batches as $b) {
            $effective_end = student_batch_effective_end_date($this, $student_id, (int) $b['id']);
            $batches_out[] = array(
                'id'             => (int) $b['id'],
                'name'           => (string) $b['batch_name'],
                'start_date'     => (string) $b['start_date'],
                'end_date'       => (string) $b['end_date'],
                'effective_end'  => $effective_end,
                'image_url'      => !empty($b['batch_image']) ? base_url('uploads/batch_image/' . $b['batch_image']) : '',
                'is_paid_batch'  => (int) $b['batch_type'] === 2,
                'access_modes'   => storefront_v2_csv_to_array(isset($b['access_modes']) ? $b['access_modes'] : ''),
            );
        }

        $this->ok(array(
            'student' => array(
                'id'            => (int) $st['id'],
                'name'          => (string) $st['name'],
                'email'         => (string) $st['email'],
                'phone'         => (string) $st['contact_no'],
                'enrollment_id' => (string) $st['enrollment_id'],
                'avatar_url'    => function_exists('nexedu_profile_avatar_url')
                                   ? nexedu_profile_avatar_url($st['image'])
                                   : (!empty($st['image']) ? base_url('uploads/students/' . $st['image']) : base_url('assets/images/default-profile.svg')),
            ),
            'batches' => $batches_out,
        ));
    }
}
