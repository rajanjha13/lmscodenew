<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Shared welcome email builder for web + API registration (admin-custom or default template).
 *
 * @param object $CI CI_Controller with db_model, common, load, lang
 */
function nex_registration_general_setting_value($CI, $key, $default = '')
{
	$row = $CI->db_model->select_data('*', 'general_settings', array('key_text' => $key), 1);
	if (empty($row)) {
		return $default;
	}
	return $row[0]['velue_text'];
}

/**
 * Fixed HTML body for the registration welcome email. Only {{site_name}} and logo are customizable from admin.
 * Placeholders: {{name}}, {{email}}, {{enrollment_id}}, {{login_url}}, {{site_name}}, {{support_email}}
 */
function nex_default_welcome_email_inner_html()
{
	return ''
		. '<p>Hi {{name}},</p>'
		. '<p>Thank you for registering with <strong>{{site_name}}</strong>. Your account has been created successfully.</p>'
		. '<p><strong>Email:</strong> {{email}}<br><strong>Enrollment ID:</strong> {{enrollment_id}}</p>'
		. '<p>You can log in using the password you chose when you registered.</p>'
		. '<p>If you have any questions, contact us at <a href="mailto:{{support_email}}">{{support_email}}</a>.</p>';
}

/**
 * @return array{subject: string, html: string}
 */
function nex_build_registration_welcome_email($CI, $name, $email, $enrolid, $login_url, $hide_password = true, $plain_password = '')
{
	$site_Name = $CI->common->siteTitle;
	$support = nex_registration_general_setting_value($CI, 'smtp_mail', '');
	if ($support === '') {
		$support = $CI->common->siteOwnerEmail;
	}

	$logo_setting = trim(nex_registration_general_setting_value($CI, 'welcome_email_logo', ''));
	$brand_override = trim(nex_registration_general_setting_value($CI, 'welcome_email_brand_name', ''));
	$brand_display = $brand_override !== '' ? $brand_override : $site_Name;

	$replacements = array(
		'{{name}}' => htmlspecialchars($name, ENT_QUOTES, 'UTF-8'),
		'{{email}}' => htmlspecialchars($email, ENT_QUOTES, 'UTF-8'),
		'{{enrollment_id}}' => htmlspecialchars($enrolid, ENT_QUOTES, 'UTF-8'),
		'{{login_url}}' => $login_url,
		'{{site_name}}' => htmlspecialchars($brand_display, ENT_QUOTES, 'UTF-8'),
		'{{support_email}}' => htmlspecialchars($support, ENT_QUOTES, 'UTF-8'),
	);

	$template_inner = nex_default_welcome_email_inner_html();
	if (!class_exists('HTMLPurifier', false)) {
		@require_once APPPATH.'libraries/htmlpurifier/HTMLPurifier.auto.php';
	}
	$inner = str_replace(array_keys($replacements), array_values($replacements), $template_inner);
	$CI->load->helper('htmlpurifier');
	$inner = html_purify($inner, 'email_rich');

	$logo_src = $logo_setting !== '' ? $logo_setting : $CI->common->siteLogo;
	if (strpos($logo_src, 'http://') !== 0 && strpos($logo_src, 'https://') !== 0) {
		$logo_src = base_url(ltrim($logo_src, '/'));
	}

	$wrap = array(
		'inner_html' => $inner,
		'logo_url' => $logo_src,
		'button_text' => $CI->lang->line('ltr_login'),
		'button_url' => $login_url,
		'site_name' => $brand_display,
		'login_url' => $login_url,
	);
	$html = $CI->load->view('frontend/welcome_email_layout', $wrap, true);
	$subj = $brand_display.' — Welcome';

	return array('subject' => $subj, 'html' => $html);
}
