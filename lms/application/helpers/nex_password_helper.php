<?php
defined('BASEPATH') OR exit('No direct script access allowed');

function nex_hash_password($plain) {
    $hash = password_hash((string) $plain, PASSWORD_ARGON2ID);
    if ($hash === false) throw new RuntimeException('Password hashing failed.');
    return $hash;
}

function nex_password_is_legacy($stored) {
    return is_string($stored) && (bool) preg_match('/^[a-f0-9]{32}$/i', $stored);
}

function nex_password_matches($plain, $stored) {
    if (!is_string($plain) || !is_string($stored) || $stored === '') return false;
    if (nex_password_is_legacy($stored)) return hash_equals(strtolower($stored), md5($plain));
    return password_verify($plain, $stored);
}

function nex_upgrade_password_after_login($ci, $table, $row, $plain, $stored) {
    if (!nex_password_is_legacy($stored) || empty($row['id'])) return;
    $write_table = preg_replace('/\s+use\s+index\s*\([^)]*\)/i', '', $table);
    if (!in_array($write_table, array('students', 'users'), true)) return;
    $ci->db->where('id', (int) $row['id'])->update($write_table, array('password' => nex_hash_password($plain)));
}

// Retain the legacy row shape and device checks in the calling controller.
function nex_login_rows($ci, $fields, $table, $conditions, $limit = 1) {
    if (!is_array($conditions) || !isset($conditions['password'])) return array();
    $plain = $conditions['password'];
    unset($conditions['password']);
    if (empty($conditions)) return array();
    $select = $fields === '*' ? '*' : $fields . ',password';
    if ($fields !== '*') $select .= ',id';
    if (isset($conditions['email'])) {
        $emailNorm = strtolower(trim((string) $conditions['email']));
        unset($conditions['email']);
        $cleanTable = preg_replace('/\s+use\s+index\s*\([^)]*\)/i', '', $table);
        $ci->db->select($select)->from($cleanTable)->where('LOWER(TRIM(email))', $emailNorm);
        if (!empty($conditions)) {
            $ci->db->where($conditions);
        }
        $rows = $ci->db->limit((int) $limit)->get()->result_array();
    } else {
        $rows = $ci->db_model->select_data($select, $table, $conditions, $limit);
    }
    if (empty($rows) || !nex_password_matches($plain, $rows[0]['password'])) return array();
    nex_upgrade_password_after_login($ci, $table, $rows[0], $plain, $rows[0]['password']);
    unset($rows[0]['password']);
    return $rows;
}
