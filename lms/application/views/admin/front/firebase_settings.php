<section class="edu_admin_content">
	<div class="edu_admin_right sectionHolder edu_siteSetting_wrapper">
	    <div class="pxn_admin_informationdiv edu_main_wrapper">
			<form class="pxn_amin form" enctype="multipart/form-data" method="post">
				<div class="edu_site_setting_wrap edu_from_wrapper">
					<div class="row">
						<div class="col-lg-6 col-md-6 col-sm-12 col-12 edu_bottom_20">
						    <div class="form-group">
								<label>Firebase Service Account JSON<sup>*</sup></label>
								<input type="file" class="form-control <?php echo empty($firebase_status['configured']) ? 'require' : ''; ?>" name="firebase_service_account" accept="application/json,.json">
								<small class="form-text text-muted">Upload the service-account JSON downloaded from Firebase Console. The private key is stored securely and is never displayed here.</small>
								<?php if (!empty($firebase_status['configured'])) { ?>
									<div class="mt-3">
										<strong>Status:</strong> Configured<br>
										<strong>Project:</strong> <?php echo html_escape($firebase_status['project_id']); ?><br>
										<strong>Account:</strong> <?php echo html_escape($firebase_status['client_email']); ?><br>
										<strong>Updated:</strong> <?php echo html_escape($firebase_status['updated_at']); ?>
									</div>
								<?php } elseif (!empty($firebase_status['invalid'])) { ?>
									<div class="mt-3 text-danger">The stored Firebase credential is invalid. Upload a new service-account JSON.</div>
								<?php } else { ?>
									<div class="mt-3 text-muted">Status: Not configured</div>
								<?php } ?>
							</div>
						</div>
						
						<div class="edu_btn_wrapper">
							<div class="col-lg-12 col-md-12 col-sm-12 col-12" > 
								<button type="button" class="btn btn-primary updateFirebaseDetails"><?php echo html_escape($this->common->languageTranslator('ltr_save'));?></button>
								
							</div>
						</div>
					</div>
				</div>
			</form>
		</div>		
	</div>
</section>
