<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Extended CodeIgniter Upload library that automatically:
 *   1. Permits .webp whenever jpg/jpeg/png images are allowed.
 *   2. Converts uploaded JPG/JPEG/PNG images into high-quality compressed WebP
 *      (quality 82, max 1920px) transparently so every admin upload benefits.
 */
class MY_Upload extends CI_Upload
{
    public function initialize(array $config = array(), $reset = TRUE)
    {
        if (isset($config['allowed_types']) && is_string($config['allowed_types']) && $config['allowed_types'] !== '*') {
            $lower = strtolower($config['allowed_types']);
            if ((strpos($lower, 'jpg') !== false || strpos($lower, 'png') !== false || strpos($lower, 'jpeg') !== false)
                && strpos($lower, 'webp') === false) {
                $config['allowed_types'] .= '|webp|WEBP';
            }
        }
        return parent::initialize($config, $reset);
    }

    public function do_upload($field = 'userfile')
    {
        $ok = parent::do_upload($field);
        if (!$ok) {
            return FALSE;
        }

        $ext = strtolower(ltrim((string) $this->file_ext, '.'));
        if (!in_array($ext, array('jpg', 'jpeg', 'png'), true)) {
            return TRUE;
        }

        $helper_path = APPPATH . 'helpers/webp_upload_helper.php';
        if (is_file($helper_path)) {
            require_once $helper_path;
        }
        if (!function_exists('webp_convert_file')) {
            return TRUE;
        }

        $full_path = rtrim((string) $this->upload_path, '/\\') . DIRECTORY_SEPARATOR . $this->file_name;
        $new_path = webp_convert_file($full_path, 82, 1920);
        if ($new_path !== $full_path && is_file($new_path)) {
            $this->file_name = basename($new_path);
            $this->file_ext  = '.webp';
            $this->file_type = 'image/webp';
            $this->file_size = round(filesize($new_path) / 1024, 2);
            $info = @getimagesize($new_path);
            if (is_array($info)) {
                $this->image_width  = $info[0];
                $this->image_height = $info[1];
                $this->image_type   = 'webp';
                $this->image_size_str = isset($info[3]) ? $info[3] : '';
            }
        }

        return TRUE;
    }
}
