<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Optional sections for MCQ mock/practice papers (question order follows exam.question_ids).
 */

function exam_sections_ensure_schema($db)
{
	if (!$db || !$db->table_exists('exams')) {
		return;
	}
	if (!$db->field_exists('sections_json', 'exams')) {
		@$db->query('ALTER TABLE `exams` ADD `sections_json` LONGTEXT NULL DEFAULT NULL AFTER `question_ids`');
	}
}

function exam_sections_decode_list($json_raw)
{
	if ($json_raw === null || $json_raw === '') {
		return array();
	}
	$decoded = json_decode($json_raw, true);
	if (!is_array($decoded)) {
		return array();
	}
	$out = array();
	foreach ($decoded as $row) {
		if (!is_array($row)) {
			continue;
		}
		$title = isset($row['title']) ? trim((string) $row['title']) : '';
		$instruction = isset($row['instruction']) ? trim((string) $row['instruction']) : '';
		$count = isset($row['count']) ? (int) $row['count'] : 0;
		if ($count < 1) {
			continue;
		}
		$out[] = array('title' => $title, 'instruction' => $instruction, 'count' => $count);
	}
	return $out;
}

function exam_sections_validate_against_total($sections, $total)
{
	if (empty($sections)) {
		return false;
	}
	$sum = 0;
	foreach ($sections as $s) {
		$sum += (int) $s['count'];
	}
	return $sum === (int) $total;
}

function exam_sections_chunk_ids($ordered_ids, $sections)
{
	if (empty($sections)) {
		return array(array('title' => '', 'instruction' => '', 'ids' => $ordered_ids));
	}
	$chunks = array();
	$offset = 0;
	foreach ($sections as $s) {
		$c = (int) $s['count'];
		$chunk_ids = array_slice($ordered_ids, $offset, $c);
		$offset += $c;
		$chunks[] = array(
			'title' => isset($s['title']) ? $s['title'] : '',
			'instruction' => isset($s['instruction']) ? $s['instruction'] : '',
			'ids' => $chunk_ids,
		);
	}
	if ($offset !== count($ordered_ids)) {
		return array(array('title' => '', 'instruction' => '', 'ids' => $ordered_ids));
	}
	return $chunks;
}

function exam_sections_fetch_questions_ordered($db_model, $ids)
{
	if (empty($ids)) {
		return array();
	}
	$ids = array_values(array_filter(array_map('intval', $ids)));
	if (empty($ids)) {
		return array();
	}
	$id_list = implode(',', $ids);
	$rows = $db_model->select_data('id,question,options,answer,question_mask', 'questions use index (id)', 'id in ('.$id_list.')');
	$map = array();
	if (!empty($rows)) {
		foreach ($rows as $r) {
			$map[(int) $r['id']] = $r;
		}
	}
	$ordered = array();
	foreach ($ids as $id) {
		if (isset($map[$id])) {
			$ordered[] = $map[$id];
		}
	}
	return $ordered;
}

/**
 * @param object $controller CI_Controller with shuffle_array($array) optional
 * @return array{questions: array, sectionMarkers: array}
 */
function exam_sections_flatten_questions($db_model, $ordered_question_ids, $sections_json_raw, $shuffle_format, $controller)
{
	$sections_meta = exam_sections_decode_list($sections_json_raw);
	$total = count($ordered_question_ids);
	if (!exam_sections_validate_against_total($sections_meta, $total)) {
		$chunks = array(array('title' => '', 'instruction' => '', 'ids' => $ordered_question_ids));
	} else {
		$chunks = exam_sections_chunk_ids($ordered_question_ids, $sections_meta);
	}

	$flat = array();
	$markers = array();
	$idx = 0;

	foreach ($chunks as $ch) {
		$rows = exam_sections_fetch_questions_ordered($db_model, $ch['ids']);
		if ((int) $shuffle_format === 1 && method_exists($controller, 'shuffle_array')) {
			$rows = $controller->shuffle_array($rows);
		}
		$n = count($rows);
		if ($n > 0 && ($ch['title'] !== '' || $ch['instruction'] !== '')) {
			$markers[] = array(
				'title' => $ch['title'],
				'instruction' => $ch['instruction'],
				'start' => $idx,
				'length' => $n,
			);
		}
		foreach ($rows as $r) {
			$flat[] = $r;
		}
		$idx += $n;
	}

	return array('questions' => $flat, 'sectionMarkers' => $markers);
}

/**
 * Validate POST JSON string and return normalized JSON for DB or null.
 */
function exam_sections_sanitize_post_json($json_string, $question_count)
{
	if ($json_string === null || $json_string === '') {
		return null;
	}
	$list = exam_sections_decode_list(trim((string) $json_string));
	if (!exam_sections_validate_against_total($list, $question_count)) {
		return null;
	}
	return json_encode($list);
}
