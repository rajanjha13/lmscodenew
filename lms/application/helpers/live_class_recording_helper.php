<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Optional columns on live_class_history for class recording metadata and file path (under FCPATH).
 */
if (!function_exists('live_class_recording_ensure_schema')) {
    function live_class_recording_ensure_schema($db)
    {
        if (!$db || !$db->table_exists('live_class_history')) {
            return;
        }
        if (!$db->field_exists('recording_enabled', 'live_class_history')) {
            @$db->query("ALTER TABLE `live_class_history` ADD `recording_enabled` TINYINT(1) NOT NULL DEFAULT 0");
        }
        if (!$db->field_exists('recording_file', 'live_class_history')) {
            @$db->query("ALTER TABLE `live_class_history` ADD `recording_file` VARCHAR(512) NULL DEFAULT NULL");
        }
    }
}
