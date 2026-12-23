<!-- Logout start-->
<div id="logoutPopup" class="edu_popup_container mfp-hide">
    <div class="edu_popup_wrapper">
        <div class="edu_popup_inner text-center">
            <h4 class="edu_title edu_logt_title padderBottom20"><?php echo html_escape($this->common->languageTranslator('ltr_are_you_logout'));?></h4>
            <button type="button" class="edu_btn edu_admin_btn edu_admin_btn_black edu_btn_black logoutBtnCncl mb-2"><?php echo html_escape($this->common->languageTranslator('ltr_cancel'));?></button>
            <button type="button" class="edu_btn edu_admin_btn logOutBtn ml-2 mb-2"><?php echo html_escape($this->common->languageTranslator('ltr_yes'));?></button>
        </div>
    </div>
</div>
<!-- Logout end-->
<footer class="edu_footer_wrapper">
		<div class="container-fluid">
			<div class="row">
				<div class="col-lg-3 col-md-6 col-sm-12 col-12 mb_30">
					<div class="edu_widgets edu_footer_about">
						<img class="footer_logo" src="<?php echo html_escape($this->common->siteLogo); ?>" alt=""/>
						<p><?php echo !empty($frontend_details[0]['abt_frst_desc'])?substr($frontend_details[0]['abt_frst_desc'],0,180):'Consectetur adipiscing elttid do eiuid tempor incididunt ut labereore maeet dolore magna aliqua. Qweeuis ium suspen edisse ultrices.Consectetur adipiscing elttid do eiuid tempor incididunt ut labereore maeet dolore magna aliqua. Qweeuis ium suspen edisse ultrices.';?></p>
						<a class="edu_readMoreBtn" href="<?php echo base_url('about-us');?>"><?php echo html_escape($this->common->languageTranslator('ltr_read_more')); ?></a>
					</div>
				</div>
				<div class="col-lg-2 col-md-3 col-sm-4 col-12">
					<div class="edu_widgets mb_30">
						<div class="edu_footer_title">
							<h4 class="edu_footer_heading"><?php echo html_escape($this->common->languageTranslator('ltr_our_courses')); ?></h4>
							<img src="<?php echo base_url()?>assets/images/half_border.png" alt="">
						</div>
						<ul>
						<?php 
						$batches = $this->db_model->select_data('*','batches use index (id)',array('status'=>'1','admin_id'=>'1'),6);
							if(!empty($batches)){
								// foreach($batches as $crs){ 
								    for($i=0;$i<6;$i++){
									echo '<li><a href="'.base_url('courses-details/'.$batches[$i]['id']).'"><span>'.$batches[$i]['batch_name'].'</span></a></li>';							
								}
							}
							?>
						</ul>
					</div>
				</div>
				<div class="col-lg-2 col-md-3 col-sm-4 col-12">
					<div class="edu_widgets mb_30">
						<div class="edu_footer_title">
							<h4 class="edu_footer_heading"><?php echo html_escape($this->common->languageTranslator('ltr_facilities')); ?></h4>
							<img src="<?php echo base_url()?>assets/images/half_border.png" alt="">
						</div>
						<ul>
						<?php 
						if(!empty($facilities)){
							foreach($facilities as $facility){ ?>
								<li><span><?php echo html_escape($facility['title'])?></span></li>
							<?php 
							}
						}
						?>
						
						</ul>
					</div>
				</div>
				
				<div class="col-lg-2 col-md-6 col-sm-4 col-12">
					<div class="edu_widgets mb_30">
						<div class="edu_footer_title">
							<h4 class="edu_footer_heading"><?php echo html_escape($this->common->languageTranslator('ltr_our_links')); ?></h4>
							<img src="<?php echo base_url();?>assets/images/half_border.png" alt="">
						</div>
						<ul>
							<li><a href="<?php echo base_url();?>"><span><?php echo html_escape($this->common->languageTranslator('ltr_home')); ?></span></a></li>
							<li><a href="<?php echo base_url();?>about-us"><span><?php echo html_escape($this->common->languageTranslator('ltr_about_us')); ?></span></a></li>
							<li><a href="<?php echo base_url();?>courses-offered"><span><?php echo html_escape($this->common->languageTranslator('ltr_courses_offered')); ?></span></a></li>
							<li><a href="<?php echo base_url();?>gallery"><span><?php echo html_escape($this->common->languageTranslator('ltr_gallery')); ?></span></a></li>
							<li><a href="<?php echo base_url();?>facilities"><span><?php echo html_escape($this->common->languageTranslator('ltr_facilities')); ?></span></a></li>
						    <li><a href="<?php echo base_url();?>contact-us"><span><?php echo html_escape($this->common->languageTranslator('ltr_contact_us')); ?></span></a></li>
						    <li><a href="<?php echo base_url();?>privacy-policy"><span><?php echo html_escape($this->common->languageTranslator('ltr_privacy_policy')); ?></span></a></li>
						    <li><a href="<?php echo base_url();?>term-condition"><span><?php echo html_escape($this->common->languageTranslator('ltr_terms_conditions')); ?></span></a></li>
						</ul>
					</div>
				</div>
				
				<div class="col-lg-3 col-md-6 col-sm-12 col-12 mb_30">
					<div class="edu_widgets edu_footer_address edu_footer_address_contact">
						<div class="edu_footer_title">
							<h4 class="edu_footer_heading"><?php echo html_escape($this->common->languageTranslator('ltr_contact_us')); ?></h4>
							<img src="<?php echo base_url()?>assets/images/half_border.png" alt="">
						</div>
						<ul>
							<li>
								<div class="edu_footer_info">
									<span>Office Address:</span>
										<?php
										if(!empty($frontend_details[0]['address']))
											echo '<a>'.$frontend_details[0]['address'].'</a>';
										else
											echo '<a>04 A, Agroha Nagar, Dewas, Madhya Pradesh 455001</a>';
										?>
								</div>
							</li>
							<li>
								<div class="edu_footer_info">
									<span>Contact Number:</span>
										<?php
										if(!empty($frontend_details[0]['mobile']))
											echo '<a href="tel:+'.$frontend_details[0]['mobile'].'">'.$frontend_details[0]['mobile'].'</a>';
										else
											echo '<a href="tel:+91 9999999999">+91 9999999999</a>';
										?>
								</div>
							</li>
							<li>
								<div class="edu_footer_info">
									<span>Email Address:</span>
										<?php
										if(!empty($frontend_details[0]['email']))
											echo '<a href="mailto:'.$frontend_details[0]['email'].'">'.$frontend_details[0]['email'].'</a>';
										else
											echo '<a href="mailto:example@email.com">example@email.com</a>';
										?>
								</div>
							</li>
						</ul>
					</div>
				</div>
			</div>
		</div>
		<div class="edu_copyright_wrapper">
			<div class="col-lg-12 col-md-12 col-sm-12 col-12 text-center">
				<p><?php echo html_escape($this->common->copyrightText); ?></p>
			</div>
		</div>
	</footer>	
	<!---------- GO To Top ------------>
	<a href="javascript:void(0);" id="scroll"><span class="icofont-swoosh-up"></span></a>
    <!----- Script Start ----->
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

	<script src="<?php echo base_url();?>assets/js/popper.min.js"></script>
	<script src="<?php echo base_url();?>assets/js/bootstrap.min.js"></script>
    <script src="<?php echo base_url();?>assets/js/swiper.min.js"></script>
	<script src="<?php echo base_url();?>assets/js/wow.min.js"></script>
	<script src="<?php echo base_url();?>assets/js/jquery.magnific-popup.min.js"></script>
	<script src="<?php echo base_url();?>assets/js/jquery.appear.js"></script>
	<script src="<?php echo base_url();?>assets/js/jquery.countTo.js"></script>
	<script src="<?php echo base_url();?>assets/js/toastr.min.js"></script>
	<script src="<?php echo base_url();?>assets/js/tilt.js"></script>
	<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
	<script src="<?php echo base_url();?>assets/js/front-custom.js?<?php echo filemtime(FCPATH . 'assets/js/front-custom.js');?>"></script>
    <?php
    if (!function_exists('wb_get')) {
        $this->load->helper('website_builder_helper');
    }
    if ((string) wb_get('marketing_tracking_enabled', '1') === '1') {
        $custom_body = (string) wb_get('marketing_custom_body_html', '');
        if ($custom_body !== '') {
            echo $custom_body;
        }
    }
    ?>
  </body>
</html>