<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$__fallback_name = (isset($this->common) && !empty($this->common->siteTitle)) ? (string)$this->common->siteTitle : '';
$__fallback_logo = (isset($this->common) && !empty($this->common->siteLogo)) ? (string)$this->common->siteLogo : base_url('assets/images/logo.png');
$__ab_name = isset($auth_brand_name) && trim((string)$auth_brand_name) !== '' ? (string)$auth_brand_name : $__fallback_name;
$__ab_logo = isset($auth_brand_logo_url) && trim((string)$auth_brand_logo_url) !== '' ? (string)$auth_brand_logo_url : $__fallback_logo;
?>
<div class="pxn_logo">
	<img src="<?php echo html_escape($__ab_logo); ?>" class="img-fluid pxn_auth_brand_img" alt="<?php echo html_escape($__ab_name); ?>">
	<?php if ($__ab_name !== '') { ?>
	<p class="pxn_auth_brand_name"><?php echo html_escape($__ab_name); ?></p>
	<?php } ?>
</div>
