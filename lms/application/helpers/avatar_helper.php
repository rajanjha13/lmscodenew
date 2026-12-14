<?php
defined('BASEPATH') OR exit('No direct script access allowed');

if (!function_exists('nexedu_profile_avatar_url')) {
	/** Full URL to the default profile icon (uploaded user photos are not displayed). */
	function nexedu_profile_avatar_url() {
		return base_url('assets/images/default-profile.svg');
	}
}

if (!function_exists('nexedu_profile_avatar_files_base')) {
	/** Base URL with trailing slash for APIs that join filesUrl + filename. */
	function nexedu_profile_avatar_files_base() {
		return base_url('assets/images/');
	}
}

if (!function_exists('nexedu_profile_avatar_filename')) {
	function nexedu_profile_avatar_filename() {
		return 'default-profile.svg';
	}
}
