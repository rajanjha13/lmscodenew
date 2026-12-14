<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Video_view extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('VideoViewRestrictionService', null, 'video_views');
    }

    private function respond(array $payload, $status = 200)
    {
        return $this->output
            ->set_status_header($status)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    public function grant()
    {
        if (!$this->input->is_ajax_request()) {
            return $this->respond(array('success' => false, 'message' => 'Direct access is not allowed.'), 403);
        }
        $role = $this->session->userdata('role');
        $student_id = (int) $this->session->userdata('uid');
        $batch_id = (int) $this->session->userdata('batch_id');
        if (($role !== 'student' && (int) $role !== 4) || !$student_id || !$batch_id) {
            return $this->respond(array('success' => false, 'code' => 'AUTH_REQUIRED', 'message' => 'Please sign in again.'), 401);
        }

        $video_id = (int) $this->input->post('video_id', true);
        if (!$video_id) {
            return $this->respond(array('success' => false, 'message' => 'Video is required.'), 422);
        }
        $result = $this->video_views->grant($student_id, $batch_id, $video_id);
        return $this->respond($result, !empty($result['success']) ? 200 : 403);
    }
}
