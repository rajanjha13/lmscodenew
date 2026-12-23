<!-- Pop view characters Start  -->
<div id="charactersViewPopup" class="edu_popup_container mfp-hide">
    <div class="edu_popup_wrapper">
        <div class="edu_popup_inner">
           <h4 class="edu_sub_title" id="charaTitele"></h4>
            <div class="row">
                <div class="col-lg-12 col-md-12 col-sm-12 col-12">
					<div class="form-group">
                        <div class="charactersViewResult"></div>
                    </div>
				</div>
			</div>
        </div>
    </div>
</div>
<div class="edu_admin_footer hide">
    <div class="col-lg-12 col-md-12 col-sm-12 col-xs-12">
        <p><?php echo html_escape($this->common->copyrightText); ?></p>
    </div>
</div>

<!-- Logout start-->
<div id="logoutPopup" class="edu_popup_container mfp-hide">
    <div class="edu_popup_wrapper">
        <div class="edu_popup_inner text-center">
            <h4 class="edu_title edu_logt_title padderBottom20"><?php echo html_escape($this->common->languageTranslator('ltr_already_logout'));?></h4>
            <button type="button" class="edu_admin_btn edu_admin_btn_black edu_btn_black edu_btn logoutBtnCncl mb-2"><?php echo html_escape($this->common->languageTranslator('ltr_cancel'));?></button>
            <button type="button" class="edu_admin_btn logOutBtn ml-2 mb-2"><?php echo html_escape($this->common->languageTranslator('ltr_yes'));?></button>
        </div>
    </div>
</div>
<!-- Logout end-->
<!-- Old floating live class popup removed. Header modal button is now the only entry point. -->
   
</div> 
<?php
// Chart.js is only needed by the student dashboards and progress reports.
// Keeping this list explicit avoids changing the shared backend behaviours.
$student_route = (string) $this->uri->segment(2);
$student_needs_charts = in_array($student_route, array('dashboard', 'dashboard_student', 'view-progress', 'academic-record'), true);
?>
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
<script src="<?php echo base_url();?>assets/js/jquery-ui.js"></script>
<script src="<?php echo base_url();?>assets/js/toastr.min.js"></script>
<script src="<?php echo base_url();?>assets/js/timepicker/bootstrap-clockpicker.min.js"></script>
<script src="<?php echo base_url();?>assets/js/datatable/jquery.dataTables.min.js"></script>
<script src="<?php echo base_url();?>assets/js/jquery.magnific-popup.min.js"></script>
<?php if ($student_needs_charts) { ?>
<script src="<?php echo base_url();?>assets/js/Chart.min.js"></script>
<?php } ?>
<script src="https://unpkg.com/sweetalert/dist/sweetalert.min.js"></script>
<script src="<?php echo base_url();?>assets/js/select2.min.js"></script>
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script src="<?php echo base_url();?>assets/js/backend.js?<?php echo filemtime(FCPATH . 'assets/js/backend.js');?>"></script>
<script src="<?php echo base_url();?>assets/js/custom.js?<?php echo filemtime(FCPATH . 'assets/js/custom.js');?>"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/mathjax/2.7.4/MathJax.js?config=TeX-AMS_HTML"></script>
<script>document.addEventListener('contextmenu', event => event.preventDefault());</script>

<!-- Bottom Navigation Bar -->
<nav class="edu_bottom_navbar">
    <div class="edu_navbar_container">
        <a href="<?php echo base_url();?>student/my-course" class="edu_navbar_item">
            <img src="<?php echo base_url(); ?>assets/images/dashboard/book.png" alt="My Courses" class="edu_navbar_icon">
            <span class="edu_navbar_label"><?php echo html_escape($this->common->languageTranslator('ltr_my_course'));?></span>
        </a>
        <a href="<?php echo base_url();?>student/dashboard" class="edu_navbar_item">
            <img src="<?php echo base_url(); ?>assets/images/dashboard/video-presentation.png" alt="Dashboard" class="edu_navbar_icon">
            <span class="edu_navbar_label"><?php echo html_escape($this->common->languageTranslator('ltr_dashboard'));?></span>
        </a>
        <?php $_sf_courses_url = rtrim((function_exists('storefront_resolved_public_url') ? (string) storefront_resolved_public_url($this, rtrim(base_url(), '/')) : rtrim(base_url(), '/')), '/') . '/courses/'; ?><a href="<?php echo html_escape($_sf_courses_url); ?>" class="edu_navbar_item" target="_blank" rel="noopener noreferrer">
            <img src="<?php echo base_url(); ?>assets/images/shopping-cart.png" alt="Buy Courses" class="edu_navbar_icon">
            <span class="edu_navbar_label"><?php echo html_escape($this->common->languageTranslator('ltr_buy_course'));?></span>
        </a>
    </div>
</nav>

<style>
/* Bottom Navigation Bar - Mobile & Tablet Only */
.edu_bottom_navbar {
    display: none;
    position: fixed;
    bottom: 0;
    left: 0;
    right: 0;
    background-color: #ffffff;
    border-top: 1px solid #e0e0e0;
    box-shadow: 0 -2px 8px rgba(0, 0, 0, 0.1);
    z-index: 1000;
}

.edu_navbar_container {
    display: flex;
    justify-content: space-around;
    align-items: center;
    max-width: 100%;
    height: 70px;
}

.edu_navbar_item {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    flex: 1;
    text-decoration: none;
    color: #666;
    transition: all 0.3s ease;
    padding: 8px;
    height: 100%;
}

.edu_navbar_item:hover {
    background-color: #f5f5f5;
}

.edu_navbar_icon {
    width: 28px;
    height: 28px;
    object-fit: contain;
    margin-bottom: 4px;
}

.edu_navbar_label {
    font-size: 11px;
    font-weight: 500;
    text-align: center;
    color: #333;
}

.edu_navbar_item:active {
    background-color: #f0f0f0;
}

/* Show on tablets (768px and below) */
@media (max-width: 992px) {
    .edu_bottom_navbar {
        display: block;
    }
    body {
        padding-bottom: 70px;
    }
}

/* Responsive adjustments for smaller phones */
@media (max-width: 576px) {
    .edu_navbar_label {
        font-size: 10px;
    }
    .edu_navbar_icon {
        width: 26px;
        height: 26px;
    }
    .edu_navbar_container {
        height: 65px;
    }
}
</style>

</body>
</html>
