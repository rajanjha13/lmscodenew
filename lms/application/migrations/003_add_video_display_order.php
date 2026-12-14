<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Adds an explicit, reversible display order for video lessons.
 *
 * Existing rows intentionally start as NULL: legacy order remains stable until
 * a teacher or admin arranges a chapter in the folder-first Video Manager.
 */
class Migration_Add_video_display_order extends CI_Migration
{
    public function up()
    {
        if (!$this->db->field_exists('display_order', 'video_lectures')) {
            $this->load->dbforge();
            $this->dbforge->add_column('video_lectures', array(
                'display_order' => array(
                    'type'       => 'INT',
                    'constraint' => 10,
                    'unsigned'   => TRUE,
                    'null'       => TRUE,
                    'default'    => NULL,
                    'after'      => 'added_at',
                ),
            ));
        }
    }

    public function down()
    {
        if ($this->db->field_exists('display_order', 'video_lectures')) {
            $this->load->dbforge();
            $this->dbforge->drop_column('video_lectures', 'display_order');
        }
    }
}
