<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * HTTP headers so embedded meet.easyconect.in can use getDisplayMedia / local recording (tab capture).
 * Browsers require display-capture to be allowed for the iframe origin from the LMS parent.
 *
 * On the Jitsi server (nginx), ensure Content-Security-Policy frame-ancestors includes your LMS origin
 * so the iframe loads at all (separate from display-capture).
 */
if (! function_exists('nexedu_send_jitsi_embed_headers')) {
	function nexedu_send_jitsi_embed_headers()
	{
		if (headers_sent()) {
			return;
		}
		$meet = 'https://meet.easyconect.in';
		header(
			'Permissions-Policy: display-capture=(self "' . $meet . '"), microphone=(self "' . $meet . '"), camera=(self "' . $meet . '")'
		);
	}
}
