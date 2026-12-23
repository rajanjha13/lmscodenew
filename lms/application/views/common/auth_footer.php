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
(function(){
  function nexCsrfCookie(n){var m=document.cookie.match(new RegExp('(?:^|; )'+n.replace(/[.*+?^${}()|[\]\\]/g,'\\$&')+'=([^;]*)'));return m?decodeURIComponent(m[1]):'';}
  function nexCsrfVal(){return nexCsrfCookie(<?php echo json_encode($this->config->item('csrf_cookie_name') ?: 'csrf_cookie_name'); ?>)||(window.NEX_CSRF&&window.NEX_CSRF.value)||'';}
  function nexCsrfSameOrigin(u){try{var p=new URL(u||'',window.location.href);return p.origin===window.location.origin&&!/\/api\//.test(p.pathname);}catch(e){return false;}}
  window.nexGetCsrfToken=nexCsrfVal;
  if(window.jQuery){jQuery.ajaxPrefilter(function(options){
    var val=nexCsrfVal(); if(!window.NEX_CSRF||!val) return;
    var method=(options.type||options.method||'GET').toUpperCase();
    if(method==='GET'||method==='HEAD'||method==='OPTIONS'||!nexCsrfSameOrigin(options.url||'')) return;
    var n=window.NEX_CSRF.name;
    if(options.data instanceof FormData){if(!options.data.has(n)) options.data.set(n,val);}
    else if(typeof options.data==='string'){if(options.data.indexOf(encodeURIComponent(n)+'=')===-1) options.data+=(options.data?'&':'')+encodeURIComponent(n)+'='+encodeURIComponent(val);}
    else{options.data=jQuery.extend({},options.data||{}); if(options.data[n]==null) options.data[n]=val;}
  });}
  if(window.fetch&&!window.__nexFetchCsrfWrapped){
    window.__nexFetchCsrfWrapped=true;
    var origFetch=window.fetch.bind(window);
    window.fetch=function(input,init){
      try{
        var opts=init?Object.assign({},init):{};
        var url=(typeof input==='string')?input:(input&&input.url?input.url:'');
        var method=((opts.method)||(input&&input.method)||'GET').toUpperCase();
        var val=nexCsrfVal();
        if(val&&window.NEX_CSRF&&method!=='GET'&&method!=='HEAD'&&method!=='OPTIONS'&&nexCsrfSameOrigin(url)){
          var n=window.NEX_CSRF.name;
          var ct='';
          if(opts.headers){
            if(typeof opts.headers.get==='function') ct=opts.headers.get('content-type')||'';
            else{for(var hk in opts.headers){if(hk.toLowerCase()==='content-type') ct=String(opts.headers[hk]||'');}}
          }
          if(opts.body instanceof FormData){if(!opts.body.has(n)) opts.body.set(n,val);}
          else if(typeof URLSearchParams!=='undefined'&&opts.body instanceof URLSearchParams){if(!opts.body.has(n)) opts.body.set(n,val);}
          else if(typeof opts.body==='string'){if(ct.toLowerCase().indexOf('application/json')===-1&&opts.body.indexOf(encodeURIComponent(n)+'=')===-1) opts.body+=(opts.body?'&':'')+encodeURIComponent(n)+'='+encodeURIComponent(val);}
          else if(opts.body==null){var nfd=new FormData(); nfd.append(n,val); opts.body=nfd;}
        }
        return origFetch(input,opts);
      }catch(e){return origFetch(input,init);}
    };
  }
  document.addEventListener('submit',function(ev){
    var f=ev.target; if(!f||f.tagName!=='FORM') return;
    if((f.getAttribute('method')||'GET').toUpperCase()!=='POST') return;
    var act=f.getAttribute('action')||''; if(act&&/^javascript:/i.test(act)) return;
    if(!nexCsrfSameOrigin(act||window.location.href)) return;
    var val=nexCsrfVal(); if(!window.NEX_CSRF||!val) return;
    var n=window.NEX_CSRF.name;
    var inp=f.querySelector('input[name="'+n+'"]');
    if(!inp){inp=document.createElement('input');inp.type='hidden';inp.name=n;f.appendChild(inp);}
    inp.value=val;
  },true);
})();
</script>

    <script src="<?php echo base_url();?>assets/js/bootstrap.min.js"></script>
    <script src="<?php echo base_url();?>assets/js/toastr.min.js"></script>
	<script src="<?php echo base_url();?>assets/js/jquery.magnific-popup.min.js"></script>
    <script src="<?php echo base_url();?>assets/js/login.js?<?php echo filemtime(FCPATH . 'assets/js/login.js');?>"></script>
    <script src="<?php echo base_url();?>assets/js/valid.js?<?php echo filemtime(FCPATH . 'assets/js/valid.js');?>"></script>
</body>
</html>