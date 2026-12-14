<style>
.nex-auth-page{min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px;background:#eef1f6;overflow-x:hidden}
.nex-auth-card{width:100%;max-width:980px;background:#fff;border:1px solid #e8edf4;border-radius:16px;box-shadow:0 20px 50px rgba(15,23,42,.14);display:grid;grid-template-columns:minmax(0,1fr) 38%;overflow:hidden}
.nex-auth-left{padding:30px 34px 18px}
.nex-auth-right{background:linear-gradient(180deg,#f7f9ff 0%,#f1f4fb 100%);border-left:1px solid #edf1f8;display:flex;align-items:center;justify-content:center;position:relative}
.nex-auth-right::before{content:"";position:absolute;width:260px;height:260px;border-radius:50%;background:radial-gradient(circle,rgba(18,76,149,.12),rgba(18,76,149,0));top:24px;right:12px}
.nex-auth-right img{width:78%;max-width:300px;position:relative;z-index:1;mix-blend-mode:multiply;filter:saturate(1.02) contrast(1.02)}
.nex-auth-left .pxn_logo{margin-bottom:10px}
.nex-auth-left .pxn_logo img.pxn_auth_brand_img{max-height:42px}
.nex-auth-left .pxn_auth_brand_name{display:none}
.nex-auth-title{margin:0 0 14px;font-size:42px;line-height:1.08;font-weight:800;color:#0f172a;position:relative;padding-bottom:10px}
.nex-auth-title::after{content:"";position:absolute;left:0;bottom:0;width:92px;height:3px;border-radius:6px;background:var(--Primary-Color)}
.edu_field_holder{margin-bottom:12px;position:relative}
.edu_form_field{width:100%;height:44px;border:1px solid #dbe3ef;border-radius:8px;padding:0 13px;font-size:15px;color:#0f172a;background:#fff}
.edu_form_field:focus{outline:none;border-color:var(--Primary-Color);box-shadow:0 0 0 3px rgba(15,23,42,.08)}
.edu_btn{width:100%;height:44px;border:0;border-radius:8px;font-size:15px;font-weight:700;cursor:pointer}
.edu_btn_black{background:var(--Primary-Color);color:#fff}
.edu-register-account{margin:10px 0 0;font-size:13px;color:#64748b}
.edu-register-account a{color:#0f172a;font-weight:700;text-decoration:none}
.auth-terms{margin-top:14px;font-size:13px;color:#334155}
@media (max-width:991px){.nex-auth-card{grid-template-columns:minmax(0,1fr);max-width:560px}.nex-auth-right{display:none}}
@media (max-width:575px){.nex-auth-page{padding:8px;align-items:flex-start}.nex-auth-card{width:calc(100vw - 16px);max-width:calc(100vw - 16px);border-radius:12px;margin-top:10px}.nex-auth-left{padding:16px 12px 12px}.nex-auth-title{font-size:34px}.edu_btn{font-size:14px}.login_btn_wrapper .text-md-right{text-align:left!important;margin-top:6px}}
@media (max-width:360px){.nex-auth-title{font-size:28px}.edu_form_field{height:42px;font-size:14px}.edu_btn{height:42px;font-size:14px}.edu-register-account,.auth-terms{font-size:12px}}
</style>
<div class="nex-auth-page">
    <div class="nex-auth-card">
        <div class="nex-auth-left">
            <?php $this->load->view('frontend/partials/auth_brand'); ?>
            <div class="pxn_login_data">
                <h4 class="nex-auth-title"><?php echo html_escape($this->common->languageTranslator('ltr_p_register_continue'));?></h4>
                <form class="form" method="post" action="<?php echo base_url().'front_ajax/register'; ?>" data-redirect="yes">
                    <div class="edu_field_holder">
                        <input type="text" name="name" class="require edu_form_field" placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_name'));?>">
                    </div>
                    <div class="edu_field_holder">
                        <input type="text" class="edu_form_field require" name="email" data-valid="email" data-error="Please enter a valid email address." placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_email'));?>" autocomplete="off">
                    </div>
                    <div class="edu_field_holder">
                        <input type="text" name="mobile" class="require edu_form_field" data-valid="mobile" data-error="Please enter a valid contact number." placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_mobile'));?>">
                    </div>
                    <div class="edu_field_holder">
                        <input type="password" name="password" id="reg_password" class="require edu_form_field" minlength="8" autocomplete="new-password" placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_password'));?> (min 8 characters)">
                    </div>
                    <div class="edu_field_holder">
                        <input type="password" name="password_confirm" class="require edu_form_field" minlength="8" autocomplete="new-password" placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_password'));?> — confirm">
                    </div>
                    <!--<div class="form-group">-->
                    <!--    <div class="g-recaptcha" data-sitekey="6LePAccfAAAAAHlT0kDWIaiUMp5xnyrGiwLkuC5y"></div>-->
                    <!--</div>-->
                    <div class="login_btn_wrapper">
                        <div class="row align-items-center">
                            <div class="col-lg-6 col-md-6 col-sm-12 col-12">
                               
                                <p class="edu-register-account"><?php echo html_escape($this->common->languageTranslator('ltr_already_account'));?><span><a href="<?php echo base_url().'home/login';?>"> <?php echo html_escape($this->common->languageTranslator('ltr_login_now'));?></a></span></p>
                            </div>
                            <div class="col-lg-6 col-md-6 col-sm-12 col-12 text-md-right">
                                <button class="edu_btn edu_btn_black" id="auth_login" type="button" data-action="submitThisForm"><?php echo html_escape($this->common->languageTranslator('ltr_register'));?></button>
                            </div>
                        </div>
                    </div>
                </form>
                <p class="auth-terms">By continuing you agree to our Term &amp; Conditions</p>
            </div>
        </div>
        <div class="nex-auth-right" aria-hidden="true">
            <img src="<?php echo base_url('assets/images/auth-education-illustration.png'); ?>" alt="Education Illustration">
        </div>
    </div>
</div>
    