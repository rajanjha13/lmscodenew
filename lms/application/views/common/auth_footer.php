<!-- Student Login start-->
<div id="studentLogin" class="mfp-hide">
    <style>
        #studentLogin .edu_popup_wrapper { max-width: 760px; width: calc(100% - 24px); margin: 0 auto; }
        #studentLogin .edu_popup_inner {
            padding: 0;
            border-radius: 14px;
            overflow: hidden;
            border: 1px solid #e6edf5;
            box-shadow: 0 18px 44px rgba(15, 23, 42, 0.18);
            background: #fff;
        }
        #studentLogin .nex-auth-conflict {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 40%;
            min-height: 320px;
        }
        #studentLogin .nex-auth-conflict-left {
            padding: 26px 24px 20px;
            text-align: left;
        }
        #studentLogin .nex-auth-conflict-right {
            background: linear-gradient(180deg, #f7f9ff 0%, #f1f4fb 100%);
            border-left: 1px solid #edf1f8;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        #studentLogin .nex-auth-conflict-right img { width: 72%; max-width: 220px; }
        #studentLogin .nex-auth-title {
            margin: 0 0 8px;
            font-size: 28px;
            line-height: 1.1;
            font-weight: 800;
            color: #0f172a;
        }
        #studentLogin .nex-auth-subtitle {
            margin: 0 0 18px;
            color: #475569;
            font-size: 15px;
            line-height: 1.45;
        }
        #studentLogin .nex-auth-actions { display: flex; gap: 10px; flex-wrap: wrap; }
        #studentLogin .edu_btn {
            min-width: 120px;
            height: 42px;
            border-radius: 8px;
            font-weight: 700;
            border: 0;
        }
        #studentLogin .changeStudentLogin {
            background: linear-gradient(90deg, #85d7c8 0%, #7fdac8 100%);
            color: #fff;
        }
        #studentLogin .PopupCancelBtn {
            background: #eef2f7;
            color: #334155;
        }
        @media (max-width: 767px) {
            #studentLogin .nex-auth-conflict { grid-template-columns: minmax(0, 1fr); min-height: auto; }
            #studentLogin .nex-auth-conflict-right { display: none; }
            #studentLogin .nex-auth-title { font-size: 24px; }
            #studentLogin .edu_popup_wrapper { width: calc(100% - 12px); }
            #studentLogin .nex-auth-conflict-left { padding: 18px 14px 14px; }
        }
        @media (max-width: 360px) {
            #studentLogin .nex-auth-title { font-size: 20px; }
            #studentLogin .nex-auth-subtitle { font-size: 13px; margin-bottom: 12px; }
            #studentLogin .edu_btn { height: 40px; min-width: 100px; font-size: 13px; }
        }
    </style>
    <div class="edu_popup_wrapper">
        <div class="edu_popup_inner">
            <div class="nex-auth-conflict">
                <div class="nex-auth-conflict-left">
                    <h4 class="nex-auth-title"><?php echo html_escape($this->common->languageTranslator('ltr_login')); ?></h4>
                    <p class="nex-auth-subtitle"><?php echo html_escape($this->common->languageTranslator('ltr_already_logout'));?></p>
                    <input type="hidden" value="<?php echo base_url();?>" id="base_url">
                    <div class="nex-auth-actions">
                        <button type="button" class="edu_btn changeStudentLogin" data-id=""><?php echo html_escape($this->common->languageTranslator('ltr_yes'));?></button>
                        <button type="button" class="edu_btn PopupCancelBtn"><?php echo html_escape($this->common->languageTranslator('ltr_cancel'));?></button>
                    </div>
                </div>
                <div class="nex-auth-conflict-right">
                    <img src="<?php echo base_url('assets/images/auth-right.svg'); ?>" alt="Auth Illustration">
                </div>
            </div>
        </div>
    </div>
</div>
<!-- Login end-->
    <script src="<?php echo base_url();?>assets/js/jquery.min.js"></script>
<script>
window.NEX_CSRF = {name: <?php echo json_encode($this->security->get_csrf_token_name()); ?>, value: <?php echo json_encode($this->security->get_csrf_hash()); ?>};
if (window.jQuery) { jQuery.ajaxPrefilter(function(options) {
  if (!window.NEX_CSRF || !window.NEX_CSRF.value) return;
  var method=(options.type||options.method||'GET').toUpperCase();
  if (method==='GET' || /\/api\//.test(options.url||'')) return;
  if (options.data instanceof FormData) options.data.set(window.NEX_CSRF.name, window.NEX_CSRF.value);
  else if (typeof options.data==='string') options.data += (options.data?'&':'')+encodeURIComponent(window.NEX_CSRF.name)+'='+encodeURIComponent(window.NEX_CSRF.value);
  else options.data=jQuery.extend({},options.data||{}, {[window.NEX_CSRF.name]:window.NEX_CSRF.value});
}); }
</script>

    <script src="<?php echo base_url();?>assets/js/bootstrap.min.js"></script>
    <script src="<?php echo base_url();?>assets/js/toastr.min.js"></script>
	<script src="<?php echo base_url();?>assets/js/jquery.magnific-popup.min.js"></script>
    <script src="<?php echo base_url();?>assets/js/login.js?<?php echo filemtime(FCPATH . 'assets/js/login.js');?>"></script>
    <script src="<?php echo base_url();?>assets/js/valid.js?<?php echo filemtime(FCPATH . 'assets/js/valid.js');?>"></script>
</body>
</html>