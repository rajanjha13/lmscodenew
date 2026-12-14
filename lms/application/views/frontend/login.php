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
.nex-auth-title{margin:0 0 14px;font-size:42px;line-height:1.08;font-weight:800;color:#0f172a !important;position:relative;padding-bottom:10px}
.nex-auth-title::after{content:"";position:absolute;left:0;bottom:0;width:92px;height:3px;border-radius:6px;background:var(--Primary-Color)}
.auth-tabs-wrapper{display:inline-flex;padding:4px;background:#f3f6fb;border:1px solid #e3eaf4;border-radius:10px;margin-bottom:18px}
.auth-tab-btn{border:0;background:transparent;color:#64748b;padding:8px 14px;border-radius:8px;font-size:14px;font-weight:700;cursor:pointer}
.auth-tab-btn i{margin-right:6px}
.auth-tab-btn.active{color:#fff;background:var(--Primary-Color)}
.auth-form-content{display:none}.auth-form-content.active{display:block}
.edu_field_holder{margin-bottom:12px;position:relative}
.edu_form_field{width:100%;height:44px;border:1px solid #dbe3ef;border-radius:8px;padding:0 13px;font-size:15px;color:#0f172a;background:#fff}
.edu_form_field:focus{outline:none;border-color:var(--Primary-Color);box-shadow:0 0 0 3px rgba(15,23,42,.08)}
.password-field .edu_form_field{padding-right:40px}
.password-field .hide_show,.password-field .hide_show_reg1,.password-field .hide_show_reg2{position:absolute;right:12px;top:50%;transform:translateY(-50%);color:#94a3b8;cursor:pointer}
.login-options{margin:4px 0 12px}
.checkbox_holder{display:flex;align-items:center;gap:8px;position:relative}
.nex-auth-left .checkbox_holder input[type="checkbox"]{-webkit-appearance:none !important;appearance:none !important;opacity:1 !important;position:relative !important;width:18px;height:18px;margin:0;border:1px solid #94a3b8;border-radius:5px;background:#fff;cursor:pointer;display:inline-block;flex:0 0 18px}
.nex-auth-left .checkbox_holder input[type="checkbox"]:checked{background:var(--Primary-Color);border-color:var(--Primary-Color)}
.nex-auth-left .checkbox_holder input[type="checkbox"]:checked::after{content:"";position:absolute;left:5px;top:2px;width:5px;height:9px;border:solid #fff;border-width:0 2px 2px 0;transform:rotate(45deg)}
.nex-auth-left .checkbox_holder label{margin:0;font-size:13px;color:#475569;display:inline-block !important;position:static !important}
.nex-auth-left .checkbox_holder label:before,.nex-auth-left .checkbox_holder label:after{content:none !important;display:none !important}
.form_link{color:#0f172a;font-size:13px;font-weight:600;text-decoration:none}
.form_link:hover{color:var(--Primary-Color)}
.edu_btn{width:100%;height:44px;border:0;border-radius:8px;font-size:15px;font-weight:700;cursor:pointer}
.edu_btn_black{background:var(--Primary-Color);color:#fff}
.edu_btn_black:hover{filter:brightness(.97)}
.new-user-message{margin-top:12px;color:#64748b;font-size:13px}
.new-user-message p{margin:0}
.auth-terms{margin-top:14px;font-size:13px;color:#334155}
@media (max-width:991px){.nex-auth-card{grid-template-columns:minmax(0,1fr);max-width:560px}.nex-auth-right{display:none}}
@media (max-width:575px){.nex-auth-page{padding:8px;align-items:flex-start}.nex-auth-card{width:calc(100vw - 16px);max-width:calc(100vw - 16px);border-radius:12px;margin-top:10px}.nex-auth-left{padding:16px 12px 12px}.nex-auth-title{font-size:34px}.edu_btn{font-size:14px}.login-options .text-md-right{text-align:left!important;margin-top:6px}}
@media (max-width:360px){.nex-auth-title{font-size:28px}.auth-tabs-wrapper{width:100%;display:flex}.auth-tab-btn{flex:1 1 0;padding:7px 6px;font-size:12px}.edu_form_field{height:42px;font-size:14px}.edu_btn{height:42px;font-size:14px}.new-user-message,.auth-terms{font-size:12px}}
</style>

<div class="nex-auth-page">
    <div class="nex-auth-card">
        <div class="nex-auth-left">
            <?php $this->load->view('frontend/partials/auth_brand'); ?>
            <div class="pxn_login_data">
                <?php $nex_login_title = trim((string)$this->common->languageTranslator('ltr_p_login_continue')); ?>
                <h4 class="nex-auth-title"><?php echo html_escape($nex_login_title !== '' ? $nex_login_title : 'Please Login To Continue');?></h4>
                
                <!-- Auth Tabs -->
                <div class="auth-tabs-wrapper">
                    <button class="auth-tab-btn active" data-tab="login">
                        <i class="fas fa-sign-in-alt"></i> <?php echo html_escape($this->common->languageTranslator('ltr_login'));?>
                    </button>
                    <button class="auth-tab-btn" data-tab="register">
                        <i class="fas fa-user-plus"></i> <?php echo html_escape($this->common->languageTranslator('ltr_register'));?>
                    </button>
                </div>

                <!-- Login Form -->
                <div class="auth-form-content active" id="login-form">
                    <form class="form" method="post" action="<?php echo base_url().'front_ajax/login'; ?>" data-redirect="yes">
                        <?php if (!empty($login_next)) { ?>
                        <input type="hidden" name="login_next" value="<?php echo html_escape($login_next); ?>" />
                        <?php } ?>
                        <div class="edu_field_holder">
                            <?php 
                                // Check for both student and admin/teacher cookies
                                $saved_email = '';
                                if(isset($_COOKIE['email'])) {
                                    $saved_email = base64_decode($_COOKIE['email']);
                                } elseif(isset($_COOKIE['UML'])) {
                                    $saved_email = base64_decode(urldecode(base64_decode($_COOKIE['UML'])));
                                }
                            ?>
                            <input type="text" class="edu_form_field require" id="email" name="email" placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_p_email'));?>" autocomplete="off" value="<?php echo $saved_email; ?>">
                        </div>
                        <div class="edu_field_holder password-field">
                            <?php 
                                // Check for both student and admin/teacher cookies
                                $saved_password = '';
                                if(isset($_COOKIE['password'])) {
                                    $saved_password = base64_decode($_COOKIE['password']);
                                } elseif(isset($_COOKIE['SSD'])) {
                                    $saved_password = base64_decode(urldecode(base64_decode($_COOKIE['SSD'])));
                                }
                            ?>
                            <input type="password" id="password_show" name="password" class="require edu_form_field" placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_password'));?>" value="<?php echo $saved_password; ?>">
                            <i class="fas fa-eye-slash hide_show" onclick="togglePassword()"></i>
                        </div>
                        <div class="row align-items-center login-options">
                            <div class="col-lg-6 col-md-6 col-sm-12 col-12">
                                <div class="loginLinks checkbox_holder">
                                    <?php 
                                        // Check if any remember me cookies exist
                                        $is_remembered = (isset($_COOKIE['email']) || isset($_COOKIE['UML'])) ? 'checked' : '';
                                    ?>
                                    <input type="checkbox" id="auth_remember" name="remember_me" <?php echo $is_remembered; ?>> 
                                    <label for="auth_remember"><?php echo html_escape($this->common->languageTranslator('ltr_remember_me'));?></label>
                                </div>
                            </div>
                            <div class="col-lg-6 col-md-6 col-sm-12 col-12 text-md-right">
                                <div class="loginLinks">
                                    <a class="form_link" href="<?php echo base_url('forgot-password');?>">
                                        <i class="fas fa-key"></i> <?php echo html_escape($this->common->languageTranslator('ltr_forgot_p'));?>
                                    </a>
                                </div>
                            </div>
                        </div>
                        <div class="login_btn_wrapper">
                            <div class="row align-items-center">
                                <div class="col-lg-12 col-md-12 col-sm-12 col-12">
                                    <button class="edu_btn edu_btn_black w-100" id="auth_login" type="button" data-action="submitThisForm">
                                        <i class="fas fa-sign-in-alt"></i> <?php echo html_escape($this->common->languageTranslator('ltr_login'));?>
                                    </button>
                                </div>
                                <div class="edu_field_holder verification_otp"></div>
                            </div>
                        </div>
                    </form>
                    
                    <!-- New User Message -->
                    <div class="new-user-message">
                        <p><i class="fas fa-info-circle"></i> New users? Please register first to create your account.</p>
                    </div>
                </div>

                <!-- Register Form -->
                <div class="auth-form-content" id="register-form">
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
                        <div class="edu_field_holder password-field">
                            <input type="password" name="password" id="reg_password_login_tab" class="require edu_form_field" minlength="8" maxlength="128" autocomplete="new-password" placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_password'));?> (min 8 characters)">
                            <i class="fas fa-eye-slash hide_show_reg1" role="button" tabindex="0" aria-label="Toggle password" onclick="toggleRegisterPasswordField('reg_password_login_tab', this)"></i>
                        </div>
                        <div class="edu_field_holder password-field">
                            <input type="password" name="password_confirm" id="reg_password_confirm_login_tab" class="require edu_form_field" minlength="8" maxlength="128" autocomplete="new-password" placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_password'));?> — <?php echo html_escape($this->common->languageTranslator('ltr_confirm_new_password')); ?>">
                            <i class="fas fa-eye-slash hide_show_reg2" role="button" tabindex="0" aria-label="Toggle password" onclick="toggleRegisterPasswordField('reg_password_confirm_login_tab', this)"></i>
                        </div>
                        <div class="login_btn_wrapper">
                            <div class="row align-items-center">
                                <div class="col-lg-12 col-md-12 col-sm-12 col-12">
                                    <button class="edu_btn edu_btn_black w-100" id="auth_register" type="button" data-action="submitThisForm">
                                        <i class="fas fa-user-plus"></i> <?php echo html_escape($this->common->languageTranslator('ltr_register'));?>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                <p class="auth-terms">By continuing you agree to our Term &amp; Conditions</p>
            </div>
        </div>
        <div class="nex-auth-right" aria-hidden="true">
            <img src="<?php echo base_url('assets/images/auth-education-illustration.png'); ?>" alt="Education Illustration">
        </div>
    </div>
</div>

<script>
// Toggle Password Visibility (login tab)
function togglePassword() {
    const passwordField = document.getElementById('password_show');
    const eyeIcon = document.querySelector('#login-form .hide_show');
    if (!passwordField || !eyeIcon) return;
    if (passwordField.type === 'password') {
        passwordField.type = 'text';
        eyeIcon.classList.remove('fa-eye-slash');
        eyeIcon.classList.add('fa-eye');
    } else {
        passwordField.type = 'password';
        eyeIcon.classList.remove('fa-eye');
        eyeIcon.classList.add('fa-eye-slash');
    }
}

function toggleRegisterPasswordField(inputId, eyeIcon) {
    var passwordField = document.getElementById(inputId);
    if (!passwordField || !eyeIcon) return;
    if (passwordField.type === 'password') {
        passwordField.type = 'text';
        eyeIcon.classList.remove('fa-eye-slash');
        eyeIcon.classList.add('fa-eye');
    } else {
        passwordField.type = 'password';
        eyeIcon.classList.remove('fa-eye');
        eyeIcon.classList.add('fa-eye-slash');
    }
}

// Tab Switching Functionality
document.addEventListener('DOMContentLoaded', function() {
    const tabButtons = document.querySelectorAll('.auth-tab-btn');
    const formContents = document.querySelectorAll('.auth-form-content');
    
    tabButtons.forEach(button => {
        button.addEventListener('click', function() {
            const targetTab = this.getAttribute('data-tab');
            
            // Remove active class from all tabs and forms
            tabButtons.forEach(btn => btn.classList.remove('active'));
            formContents.forEach(form => form.classList.remove('active'));
            
            // Add active class to clicked tab
            this.classList.add('active');
            
            // Show corresponding form
            const targetForm = document.getElementById(targetTab + '-form');
            if (targetForm) {
                targetForm.classList.add('active');
            }
        });
    });
});
</script>