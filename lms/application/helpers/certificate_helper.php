<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Certificate generation helper.
 *
 * Single source of truth for "render a student's certificate PDF and write it
 * to /uploads/certificate/" used by:
 *   - Admin "Assign certificate" (Ajaxcall::generateCertificate)
 *   - Student web download button   (Ajaxcall::certificate_pdf_view)
 *   - Mobile API certificate fetch  (api/android/Home::certificate, api/ios/Home::certificate)
 *   - Mobile dashboard auto-regen   (api/android/Home::course_progress)
 *
 * The previous inline implementations had three classes of bugs:
 *   1) `file_get_contents(base_url() . 'assets/...')` for embedding images —
 *      the PDF is rendered server-side, so this hit the host over HTTP. On
 *      hosts where allow_url_fopen is off, where the public URL doesn't
 *      resolve back to the same machine, or where the SSL cert isn't trusted
 *      by libcurl/openssl in PHP, the call returned FALSE → the PDF rendered
 *      with broken/blank background and signature, and emitted warnings that
 *      corrupted JSON responses.
 *   2) The `uploads/certificate/` directory was assumed to exist and be
 *      writable; if missing, file_put_contents silently failed and the
 *      "Download" button pointed at a non-existent file.
 *   3) Several copies of the same logic drifted apart and had undefined
 *      variables (`$data[$i]`, `$getBatch[0]`, `$limit`, `$like`, `$or_like`).
 */

if (!function_exists('nexedu_certificate_dir')) {
    function nexedu_certificate_dir() {
        $dir = rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . 'uploads'
            . DIRECTORY_SEPARATOR . 'certificate' . DIRECTORY_SEPARATOR;
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        return $dir;
    }
}

if (!function_exists('nexedu_certificate_filename')) {
    function nexedu_certificate_filename($student_id, $batch_id) {
        return 'certificate_' . (int)$student_id . '_' . (int)$batch_id . '.pdf';
    }
}

if (!function_exists('nexedu_certificate_disk_path')) {
    function nexedu_certificate_disk_path($student_id, $batch_id) {
        return nexedu_certificate_dir()
            . nexedu_certificate_filename($student_id, $batch_id);
    }
}

if (!function_exists('nexedu_certificate_public_url')) {
    function nexedu_certificate_public_url($student_id, $batch_id) {
        return base_url('uploads/certificate/' . nexedu_certificate_filename($student_id, $batch_id));
    }
}

if (!function_exists('nexedu_local_image_data_uri')) {
    /**
     * Convert a path under FCPATH to a base64 data URI.
     * Returns '' (empty string) on failure so the view can render without
     * fatal warnings.
     */
    function nexedu_local_image_data_uri($relative_path) {
        if ($relative_path === '' || $relative_path === null) {
            return '';
        }
        $relative_path = ltrim((string)$relative_path, '/\\');
        $abs = rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR
             . str_replace(array('/', '\\'), DIRECTORY_SEPARATOR, $relative_path);
        if (!is_file($abs) || !is_readable($abs)) {
            return '';
        }
        $bytes = @file_get_contents($abs);
        if ($bytes === false) {
            return '';
        }
        $ext = strtolower(pathinfo($abs, PATHINFO_EXTENSION));
        $mime = ($ext === 'png') ? 'image/png'
              : (($ext === 'gif') ? 'image/gif'
              : (($ext === 'svg') ? 'image/svg+xml'
              : (($ext === 'webp') ? 'image/webp' : 'image/jpeg')));
        return 'data:' . $mime . ';base64,' . base64_encode($bytes);
    }
}

if (!function_exists('nexedu_render_certificate_pdf')) {
    /**
     * Render and write the certificate PDF for a student/batch. The
     * `certificate` table row must already exist (i.e. the admin has
     * "Assigned" the certificate); this helper does NOT issue certificates,
     * it only materializes the PDF on disk.
     *
     * @param  object $CI         CodeIgniter super-object (get_instance()).
     * @param  int    $student_id
     * @param  int    $batch_id
     * @param  bool   $force      If true, regenerate even when a cached PDF
     *                            already exists on disk.
     * @return array {
     *   bool   ok,
     *   string path,
     *   string url,
     *   string filename,
     *   string msg,
     * }
     */
    function nexedu_render_certificate_pdf($CI, $student_id, $batch_id, $force = false) {
        $student_id = (int)$student_id;
        $batch_id   = (int)$batch_id;
        $filename   = nexedu_certificate_filename($student_id, $batch_id);
        $disk       = nexedu_certificate_disk_path($student_id, $batch_id);
        $url        = nexedu_certificate_public_url($student_id, $batch_id);

        $base_result = array(
            'ok'       => false,
            'path'     => $disk,
            'url'      => '',
            'filename' => $filename,
            'msg'      => '',
        );
        if ($student_id <= 0 || $batch_id <= 0) {
            $base_result['msg'] = 'Invalid student or batch id';
            return $base_result;
        }

        $cert_row = $CI->db_model->select_data(
            '*', 'certificate',
            array('student_id' => $student_id, 'batch_id' => $batch_id),
            1, array('id', 'desc')
        );
        if (empty($cert_row)) {
            $base_result['msg'] = 'Certificate not assigned';
            return $base_result;
        }

        if (!$force && is_file($disk) && filesize($disk) > 0) {
            $base_result['ok']  = true;
            $base_result['url'] = $url;
            return $base_result;
        }

        $cert_setting = $CI->db_model->select_data(
            '*', 'certificate_setting', '', 1, array('id', 'desc')
        );
        if (empty($cert_setting)) {
            $base_result['msg'] = 'Certificate settings missing';
            return $base_result;
        }
        $student = $CI->db_model->select_data(
            'name,email', 'students',
            array('id' => $student_id), 1, array('id', 'desc')
        );
        $batch = $CI->db_model->select_data(
            'batch_name', 'batches',
            array('id' => $batch_id), 1, array('id', 'desc')
        );
        if (empty($student) || empty($batch)) {
            $base_result['msg'] = 'Student or batch not found';
            return $base_result;
        }
        $site_logo = $CI->db_model->select_data(
            'site_logo', 'site_details', '', 1, array('id', 'desc')
        );

        $data = array(
            'student_certificate'  => $cert_row,
            'certificate_details'  => $cert_setting,
            'student_details'      => $student,
            'batchdata'            => $batch,
            'site_details_logo'    => $site_logo,
            'baseurl'              => base_url(),
        );

        // Render the existing template into HTML.
        $html = $CI->load->view('student/certificate_pdf', $data, true);
        if ($html === '' || $html === false) {
            $base_result['msg'] = 'Failed to render certificate template';
            return $base_result;
        }

        $CI->load->library('pdf');
        try {
            $pdf_bytes = $CI->pdf->create($html);
        } catch (Exception $e) {
            $base_result['msg'] = 'PDF generation failed: ' . $e->getMessage();
            return $base_result;
        }
        if (empty($pdf_bytes)) {
            $base_result['msg'] = 'PDF generation produced empty output';
            return $base_result;
        }

        nexedu_certificate_dir();
        $written = @file_put_contents($disk, $pdf_bytes);
        if ($written === false || $written === 0) {
            $base_result['msg'] = 'Unable to write certificate to ' . $disk
                . ' (check uploads/certificate/ permissions)';
            return $base_result;
        }

        $base_result['ok']  = true;
        $base_result['url'] = $url;
        return $base_result;
    }
}

if (!function_exists('nexedu_issue_and_render_certificate')) {
    /**
     * Insert a certificate row (if missing) and immediately render the PDF
     * to disk. Used by the admin "Assign Certificate" button.
     *
     * @return array Same shape as nexedu_render_certificate_pdf, plus
     *               'issued_id' (int) and 'newly_issued' (bool).
     */
    function nexedu_issue_and_render_certificate($CI, $student_id, $batch_id) {
        $student_id = (int)$student_id;
        $batch_id   = (int)$batch_id;
        $existing = $CI->db_model->select_data(
            'id', 'certificate',
            array('student_id' => $student_id, 'batch_id' => $batch_id),
            1, array('id', 'desc')
        );
        $newly_issued = false;
        if (empty($existing)) {
            $issued_id = $CI->db_model->insert_data('certificate', array(
                'added_id'   => $CI->session->userdata('uid'),
                'student_id' => $student_id,
                'batch_id'   => $batch_id,
                'date'       => date('Y-m-d'),
            ));
            $newly_issued = true;
        } else {
            $issued_id = (int)$existing[0]['id'];
        }

        $result = nexedu_render_certificate_pdf($CI, $student_id, $batch_id, $newly_issued);
        $result['issued_id']    = (int)$issued_id;
        $result['newly_issued'] = $newly_issued;
        return $result;
    }
}
