<section class="edu_admin_content">
	<div class="edu_admin_right sectionHolder edu_siteSetting_wrapper">
		<div class="pxn_admin_informationdiv edu_main_wrapper">
			<div class="edu_site_setting_wrap edu_from_wrapper">
				<p class="text-muted" style="margin-bottom:1rem;"><?php echo html_escape($this->common->languageTranslator('ltr_welcome_email_help_short')); ?> <?php echo html_escape($this->common->languageTranslator('ltr_auth_brand_login_note')); ?></p>
				<form class="pxn_amin form" enctype="multipart/form-data" method="post">
					<div class="row">
						<div class="col-lg-12 edu_bottom_20">
							<div class="form-group">
								<label><?php echo html_escape($this->common->languageTranslator('ltr_welcome_brand_name')); ?></label>
								<input type="text" name="welcome_email_brand_name" class="form-control" value="<?php echo htmlspecialchars((string) $welcome_email_brand_name, ENT_QUOTES, 'UTF-8'); ?>" placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_welcome_brand_name_ph')); ?>">
								<p class="text-muted small" style="margin-top:8px;margin-bottom:0;"><?php echo html_escape($this->common->languageTranslator('ltr_welcome_brand_effective')); ?>: <strong><?php echo html_escape(isset($welcome_email_brand_effective) ? $welcome_email_brand_effective : ''); ?></strong></p>
							</div>
						</div>
						<div class="col-lg-12 edu_bottom_20">
							<div class="form-group">
								<label><?php echo html_escape($this->common->languageTranslator('ltr_welcome_email_logo')); ?></label>
								<input type="file" name="welcome_email_logo" class="form-control" accept="image/*,.svg">
								<?php if (!empty($welcome_email_logo)) {
									$logo_src = $welcome_email_logo;
									if (strpos($logo_src, 'http://') !== 0 && strpos($logo_src, 'https://') !== 0) {
										$logo_src = base_url(ltrim($logo_src, '/'));
									}
								?>
								<p style="margin-top:8px;"><img src="<?php echo html_escape($logo_src); ?>" alt="" style="max-height:64px;max-width:240px;border:1px solid #eee;padding:4px;"></p>
								<label><input type="checkbox" name="clear_welcome_logo" value="1"> <?php echo html_escape($this->common->languageTranslator('ltr_welcome_remove_logo')); ?></label>
								<?php } ?>
							</div>
						</div>
						<div class="col-lg-12 edu_bottom_20">
							<p class="text-muted small"><?php echo html_escape($this->common->languageTranslator('ltr_welcome_email_preview_note')); ?></p>
						</div>
						<div class="edu_btn_wrapper">
							<div class="col-lg-12">
								<button type="button" class="btn btn-primary saveWelcomeEmailDetails"><?php echo html_escape($this->common->languageTranslator('ltr_save')); ?></button>
							</div>
						</div>
					</div>
				</form>
			</div>
		</div>
	</div>
</section>
