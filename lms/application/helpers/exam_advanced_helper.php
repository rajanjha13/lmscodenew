<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Optional exam behaviour inspired by Moodle / TCExam: attempt caps, shuffle options,
 * post-attempt review visibility, pass threshold for reporting.
 */
if (!function_exists('nexedu_exam_advanced_ensure_schema')) {
	function nexedu_exam_advanced_ensure_schema($db)
	{
		if (!$db || !$db->table_exists('exams')) {
			return;
		}
		if (!$db->field_exists('shuffle_options', 'exams')) {
			@$db->query('ALTER TABLE `exams` ADD `shuffle_options` TINYINT(1) NOT NULL DEFAULT 0 AFTER `format`');
		}
		if (!$db->field_exists('max_attempts', 'exams')) {
			@$db->query('ALTER TABLE `exams` ADD `max_attempts` INT UNSIGNED NULL DEFAULT NULL AFTER `time_duration`');
		}
		if (!$db->field_exists('show_exam_review', 'exams')) {
			@$db->query('ALTER TABLE `exams` ADD `show_exam_review` TINYINT(1) NOT NULL DEFAULT 1 AFTER `max_attempts`');
		}
		if (!$db->field_exists('passing_percent', 'exams')) {
			@$db->query('ALTER TABLE `exams` ADD `passing_percent` DECIMAL(6,2) NULL DEFAULT NULL AFTER `show_exam_review`');
		}
	}
}

if (!function_exists('nexedu_exam_advanced_row_defaults')) {
	/**
	 * Normalized defaults when reading a row that may predate schema migration.
	 */
	function nexedu_exam_advanced_row_defaults(array $exam)
	{
		$exam['shuffle_options'] = isset($exam['shuffle_options']) ? (int) $exam['shuffle_options'] : 0;
		if (!array_key_exists('max_attempts', $exam) || $exam['max_attempts'] === '' || $exam['max_attempts'] === false) {
			$exam['max_attempts'] = null;
		} else {
			$exam['max_attempts'] = (int) $exam['max_attempts'] > 0 ? (int) $exam['max_attempts'] : null;
		}
		$exam['show_exam_review'] = isset($exam['show_exam_review']) ? (int) $exam['show_exam_review'] : 1;
		if (!isset($exam['passing_percent']) || $exam['passing_percent'] === '' || $exam['passing_percent'] === null) {
			$exam['passing_percent'] = null;
		} else {
			$exam['passing_percent'] = (float) $exam['passing_percent'];
		}
		return $exam;
	}
}

if (!function_exists('nexedu_exam_advanced_from_post')) {
	/**
	 * @return array{shuffle_options:int,max_attempts:?int,show_exam_review:int,passing_percent:?float}
	 */
	function nexedu_exam_advanced_from_post($CI)
	{
		$shuffle = ((int) $CI->input->post('shuffle_options', true) === 1) ? 1 : 0;
		$ma_raw = $CI->input->post('max_attempts', true);
		$max_attempts = null;
		if ($ma_raw !== null && $ma_raw !== '') {
			$ma = (int) $ma_raw;
			if ($ma > 0) {
				$max_attempts = $ma;
			}
		}
		$ser = $CI->input->post('show_exam_review', true);
		$show_exam_review = ($ser === '0' || $ser === 0) ? 0 : 1;
		$pp_raw = $CI->input->post('passing_percent', true);
		$passing_percent = null;
		if ($pp_raw !== null && $pp_raw !== '') {
			$pp = (float) $pp_raw;
			if ($pp > 0 && $pp <= 100) {
				$passing_percent = $pp;
			}
		}
		return array(
			'shuffle_options' => $shuffle,
			'max_attempts' => $max_attempts,
			'show_exam_review' => $show_exam_review,
			'passing_percent' => $passing_percent,
		);
	}
}
