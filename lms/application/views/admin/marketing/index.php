<?php
/**
 * Admin → Marketing & Pixels
 *
 * Single page that holds every marketing / advertising / analytics tag the
 * public storefront should fire. Values are persisted in `general_settings`
 * under `marketing_*` keys and surfaced through `/api/v1/site/settings`.
 *
 * Variables in scope:
 *   $values            associative array of current setting values
 *   $product_feed_url  absolute URL to the product feed (Merchant Center / Meta Catalog)
 */
$tracking_on = (string) $values['marketing_tracking_enabled'] === '1';
?>
<section class="edu_admin_content">
	<div class="edu_admin_right sectionHolder edu_main_wrapper">
		<style>
			.mk_wrap{max-width:1180px;margin:0 auto;}
			.mk_head{display:flex;align-items:center;gap:14px;margin-bottom:18px;}
			.mk_head .mk_logo{width:48px;height:48px;border-radius:12px;background:#10b981;color:#fff;display:flex;align-items:center;justify-content:center;font-size:22px;}
			.mk_head h2{margin:0;font-size:22px;font-weight:600;color:#0f172a;}
			.mk_head p{margin:2px 0 0;color:#64748b;font-size:13px;}
			.mk_pill{display:inline-flex;align-items:center;gap:6px;padding:4px 10px;border-radius:999px;font-size:12px;font-weight:600;}
			.mk_pill.on{background:#dcfce7;color:#166534;}
			.mk_pill.off{background:#fee2e2;color:#991b1b;}
			.mk_tabs{display:flex;gap:6px;margin-bottom:14px;flex-wrap:wrap;border-bottom:1px solid #e2e8f0;padding-bottom:8px;}
			.mk_tab{padding:8px 14px;background:#f1f5f9;border:1px solid #e2e8f0;border-radius:8px;font-size:13px;font-weight:600;color:#475569;cursor:pointer;}
			.mk_tab.active{background:#0b3d91;color:#fff;border-color:#0b3d91;}
			.mk_pane{display:none;}
			.mk_pane.show{display:block;}
			.mk_grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px;}
			.mk_card{background:#fff;border:1px solid #e5e7eb;border-radius:14px;padding:18px 20px;box-shadow:0 1px 2px rgba(15,23,42,.04);}
			.mk_card h3{margin:0 0 4px;font-size:16px;font-weight:600;color:#0f172a;display:flex;align-items:center;gap:8px;}
			.mk_card h3 .ic{width:24px;height:24px;border-radius:6px;display:inline-flex;align-items:center;justify-content:center;color:#fff;font-size:12px;}
			.mk_card p.help{margin:0 0 14px;font-size:12.5px;color:#64748b;line-height:1.5;}
			.mk_field{margin-bottom:14px;}
			.mk_field label{display:block;font-size:12.5px;font-weight:600;color:#334155;margin-bottom:6px;}
			.mk_field input[type=text],.mk_field textarea,.mk_field select{width:100%;border:1px solid #cbd5e1;border-radius:8px;padding:9px 12px;font-size:14px;background:#fff;color:#0f172a;font-family:inherit;}
			.mk_field input:focus,.mk_field textarea:focus,.mk_field select:focus{outline:none;border-color:#0b3d91;box-shadow:0 0 0 3px rgba(11,61,145,.12);}
			.mk_field textarea{font-family:ui-monospace,Menlo,Consolas,monospace;font-size:12.5px;min-height:120px;}
			.mk_field .hint{margin-top:5px;font-size:11.5px;color:#64748b;}
			.mk_btn{display:inline-flex;align-items:center;gap:6px;background:#0b3d91;color:#fff;border:none;border-radius:8px;padding:9px 16px;font-size:13px;font-weight:600;cursor:pointer;}
			.mk_btn:hover{background:#0a3578;color:#fff;}
			.mk_btn.ghost{background:#f1f5f9;color:#0f172a;}
			.mk_btn.ghost:hover{background:#e2e8f0;color:#0f172a;}
			.mk_savebar{position:sticky;bottom:0;background:rgba(255,255,255,.96);backdrop-filter:blur(6px);border-top:1px solid #e5e7eb;padding:14px 18px;margin:24px -18px -18px;border-radius:0 0 14px 14px;display:flex;align-items:center;justify-content:space-between;gap:12px;}
			.mk_savebar .status{font-size:12.5px;color:#64748b;}
			.mk_callout{background:#eef2ff;border:1px solid #c7d2fe;border-radius:10px;padding:12px 14px;color:#3730a3;font-size:13px;line-height:1.6;margin-bottom:18px;}
			.mk_callout code{background:#fff;border:1px solid #c7d2fe;padding:1px 6px;border-radius:4px;color:#1e1b4b;font-size:12px;word-break:break-all;}
			.mk_switch{display:flex;align-items:center;gap:10px;background:#f8fafc;border:1px solid #e5e7eb;border-radius:10px;padding:12px 14px;}
			.mk_switch label{flex:1;font-size:13px;color:#0f172a;font-weight:600;margin:0;}
			.mk_switch .sub{display:block;font-weight:400;color:#64748b;font-size:11.5px;margin-top:2px;}
			.mk_toggle{position:relative;width:44px;height:24px;background:#cbd5e1;border-radius:999px;transition:background .15s;cursor:pointer;flex-shrink:0;}
			.mk_toggle::after{content:'';position:absolute;top:2px;left:2px;width:20px;height:20px;background:#fff;border-radius:50%;transition:left .15s;box-shadow:0 1px 3px rgba(0,0,0,.2);}
			.mk_toggle input{position:absolute;opacity:0;inset:0;cursor:pointer;}
			.mk_toggle.on{background:#10b981;}
			.mk_toggle.on::after{left:22px;}
			@media (max-width:900px){.mk_grid{grid-template-columns:1fr;}}
		</style>

		<div class="mk_wrap">
			<div class="mk_head">
				<div class="mk_logo"><i class="fas fa-bullhorn"></i></div>
				<div style="flex:1;">
					<h2>Marketing &amp; pixel integrations</h2>
					<p>One place for every analytics and ad-network tag your storefront fires. Pixels load on the public site only — never on the LMS.</p>
				</div>
				<span class="mk_pill <?php echo $tracking_on ? 'on' : 'off'; ?>" id="mk-tracking-pill">
					<i class="fas fa-circle" style="font-size:7px;"></i>
					Tracking <?php echo $tracking_on ? 'enabled' : 'paused'; ?>
				</span>
			</div>

			<div class="mk_switch" style="margin-bottom:16px;">
				<div style="flex:1;">
					<label for="mk-master">Master tracking switch</label>
					<span class="sub">Toggle off to instantly stop every pixel on the public storefront — useful for staging or compliance pauses. Your IDs stay saved.</span>
				</div>
				<div class="mk_toggle <?php echo $tracking_on ? 'on' : ''; ?>" id="mk-master-toggle">
					<input type="checkbox" id="mk-master" <?php echo $tracking_on ? 'checked' : ''; ?>>
				</div>
			</div>

			<div class="mk_tabs" id="mk-tabs">
				<div class="mk_tab active" data-tab="google">Google</div>
				<div class="mk_tab" data-tab="meta">Meta (Facebook / Instagram)</div>
				<div class="mk_tab" data-tab="other">TikTok · LinkedIn · Snap · Pinterest · X</div>
				<div class="mk_tab" data-tab="ux">Heatmaps &amp; UX</div>
				<div class="mk_tab" data-tab="custom">Custom HTML</div>
				<div class="mk_tab" data-tab="feed">Product feed</div>
			</div>

			<form id="mk-form" autocomplete="off">

			<!-- ============ GOOGLE ============ -->
			<div class="mk_pane show" data-pane="google">
				<div class="mk_grid">
					<div class="mk_card">
						<h3><span class="ic" style="background:#f59e0b;">G</span> Google Analytics 4</h3>
						<p class="help">Page views, scrolls and ecommerce events (view_item, add_to_cart, begin_checkout, purchase) auto-fire on the storefront.</p>
						<div class="mk_field">
							<label>GA4 Measurement ID</label>
							<input type="text" name="marketing_ga4_measurement_id" value="<?php echo html_escape($values['marketing_ga4_measurement_id']); ?>" placeholder="G-XXXXXXXXXX">
							<div class="hint">Find under Admin → Data Streams → your stream → Measurement ID.</div>
						</div>
					</div>

					<div class="mk_card">
						<h3><span class="ic" style="background:#1a73e8;">T</span> Google Tag Manager</h3>
						<p class="help">If set, GTM is loaded in addition to your other tags so you can manage future pixels without redeploying.</p>
						<div class="mk_field">
							<label>GTM Container ID</label>
							<input type="text" name="marketing_gtm_container_id" value="<?php echo html_escape($values['marketing_gtm_container_id']); ?>" placeholder="GTM-XXXXXXX">
							<div class="hint">Optional — leave blank if you only use GA4 or Google Ads directly.</div>
						</div>
					</div>

					<div class="mk_card">
						<h3><span class="ic" style="background:#34a853;">A</span> Google Ads</h3>
						<p class="help">Used for remarketing audiences and to attribute paid clicks to actual purchases.</p>
						<div class="mk_field">
							<label>Conversion ID</label>
							<input type="text" name="marketing_google_ads_id" value="<?php echo html_escape($values['marketing_google_ads_id']); ?>" placeholder="AW-1234567890">
							<div class="hint">From Google Ads → Tools → Conversions.</div>
						</div>
						<div class="mk_field">
							<label>Purchase conversion label</label>
							<input type="text" name="marketing_google_ads_purchase_label" value="<?php echo html_escape($values['marketing_google_ads_purchase_label']); ?>" placeholder="abcDEFghi-JK">
							<div class="hint">Optional — if filled, a purchase conversion fires on the order success page.</div>
						</div>
						<div class="mk_field" style="margin-bottom:0;">
							<label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
								<input type="checkbox" name="marketing_google_remarketing_enabled" value="1" <?php echo $values['marketing_google_remarketing_enabled'] === '1' ? 'checked' : ''; ?>>
								Build remarketing audiences automatically
							</label>
						</div>
					</div>

					<div class="mk_card">
						<h3><span class="ic" style="background:#ea4335;">M</span> Google Merchant Center</h3>
						<p class="help">For free product listings &amp; Performance Max Shopping. Uses the auto-generated feed below.</p>
						<div class="mk_field">
							<label>Merchant ID</label>
							<input type="text" name="marketing_google_merchant_id" value="<?php echo html_escape($values['marketing_google_merchant_id']); ?>" placeholder="123456789">
							<div class="hint">Find at merchants.google.com → top-right corner.</div>
						</div>
						<div class="mk_field" style="margin-bottom:0;">
							<label>Product feed URL</label>
							<div style="display:flex;gap:6px;">
								<input type="text" id="mk-feed-url" value="<?php echo html_escape($product_feed_url); ?>" readonly style="background:#f8fafc;">
								<button type="button" class="mk_btn ghost" onclick="mkCopy('mk-feed-url', this)">Copy</button>
							</div>
							<div class="hint">Paste this into Merchant Center → Products → Feeds → Scheduled fetch.</div>
						</div>
					</div>
				</div>
			</div>

			<!-- ============ META ============ -->
			<div class="mk_pane" data-pane="meta">
				<div class="mk_grid">
					<div class="mk_card">
						<h3><span class="ic" style="background:#1877f2;">f</span> Meta Pixel</h3>
						<p class="help">Fires PageView + ViewContent + AddToCart + InitiateCheckout + Purchase on the storefront. Required for Facebook &amp; Instagram retargeting.</p>
						<div class="mk_field" style="margin-bottom:0;">
							<label>Pixel ID</label>
							<input type="text" name="marketing_meta_pixel_id" value="<?php echo html_escape($values['marketing_meta_pixel_id']); ?>" placeholder="1234567890123456">
							<div class="hint">Events Manager → your pixel → Settings → Pixel ID.</div>
						</div>
					</div>

					<div class="mk_card">
						<h3><span class="ic" style="background:#0f172a;">S</span> Conversions API (server-side)</h3>
						<p class="help">Recommended once iOS / ad-blockers start filtering browser pixels. Sends Purchase events from the LMS server when payment completes.</p>
						<div class="mk_field">
							<label>CAPI access token</label>
							<input type="text" name="marketing_meta_capi_token" value="<?php echo html_escape($values['marketing_meta_capi_token']); ?>" placeholder="EAAB...">
							<div class="hint">Events Manager → Settings → Conversions API → Generate access token.</div>
						</div>
						<div class="mk_field" style="margin-bottom:0;">
							<label>Test event code (optional)</label>
							<input type="text" name="marketing_meta_test_event_code" value="<?php echo html_escape($values['marketing_meta_test_event_code']); ?>" placeholder="TEST12345">
							<div class="hint">Only set this while validating in Events Manager → Test Events. Remove before going live.</div>
						</div>
					</div>

					<div class="mk_card" style="grid-column:1/-1;">
						<h3><span class="ic" style="background:#7c3aed;">C</span> Meta Catalog</h3>
						<p class="help">Powers Advantage+ Shopping campaigns, Instagram Shopping tags and dynamic retargeting ads with your courses.</p>
						<div class="mk_field" style="margin-bottom:0;">
							<label>Catalog ID</label>
							<input type="text" name="marketing_meta_catalog_id" value="<?php echo html_escape($values['marketing_meta_catalog_id']); ?>" placeholder="9876543210">
							<div class="hint">Use the same Product feed URL above when uploading to Meta Catalog → Data sources → Scheduled feed.</div>
						</div>
					</div>
				</div>
			</div>

			<!-- ============ OTHER NETWORKS ============ -->
			<div class="mk_pane" data-pane="other">
				<div class="mk_grid">
					<div class="mk_card">
						<h3><span class="ic" style="background:#000;">T</span> TikTok Pixel</h3>
						<p class="help">Drives TikTok Ads retargeting and lookalike audiences.</p>
						<div class="mk_field" style="margin-bottom:0;">
							<label>Pixel ID</label>
							<input type="text" name="marketing_tiktok_pixel_id" value="<?php echo html_escape($values['marketing_tiktok_pixel_id']); ?>" placeholder="C4XXXXXXXXXXXXXXXXXX">
						</div>
					</div>
					<div class="mk_card">
						<h3><span class="ic" style="background:#0a66c2;">in</span> LinkedIn Insight Tag</h3>
						<p class="help">Useful for B2B coaching audiences (CMA, CA professionals).</p>
						<div class="mk_field" style="margin-bottom:0;">
							<label>Partner ID</label>
							<input type="text" name="marketing_linkedin_partner_id" value="<?php echo html_escape($values['marketing_linkedin_partner_id']); ?>" placeholder="1234567">
						</div>
					</div>
					<div class="mk_card">
						<h3><span class="ic" style="background:#fffc00;color:#000;">S</span> Snap Pixel</h3>
						<div class="mk_field" style="margin-bottom:0;">
							<label>Pixel ID</label>
							<input type="text" name="marketing_snap_pixel_id" value="<?php echo html_escape($values['marketing_snap_pixel_id']); ?>" placeholder="abc12345-…">
						</div>
					</div>
					<div class="mk_card">
						<h3><span class="ic" style="background:#e60023;">P</span> Pinterest Tag</h3>
						<div class="mk_field" style="margin-bottom:0;">
							<label>Tag ID</label>
							<input type="text" name="marketing_pinterest_tag_id" value="<?php echo html_escape($values['marketing_pinterest_tag_id']); ?>" placeholder="2612345678901">
						</div>
					</div>
					<div class="mk_card">
						<h3><span class="ic" style="background:#000;">X</span> X (Twitter) Pixel</h3>
						<div class="mk_field" style="margin-bottom:0;">
							<label>Pixel ID</label>
							<input type="text" name="marketing_twitter_pixel_id" value="<?php echo html_escape($values['marketing_twitter_pixel_id']); ?>" placeholder="o1abc">
						</div>
					</div>
				</div>
			</div>

			<!-- ============ HEATMAPS / UX ============ -->
			<div class="mk_pane" data-pane="ux">
				<div class="mk_grid">
					<div class="mk_card">
						<h3><span class="ic" style="background:#fd3a5c;">H</span> Hotjar</h3>
						<p class="help">Heatmaps, session recordings, on-site surveys.</p>
						<div class="mk_field" style="margin-bottom:0;">
							<label>Hotjar Site ID</label>
							<input type="text" name="marketing_hotjar_id" value="<?php echo html_escape($values['marketing_hotjar_id']); ?>" placeholder="3456789">
						</div>
					</div>
					<div class="mk_card">
						<h3><span class="ic" style="background:#7367f0;">C</span> Microsoft Clarity</h3>
						<p class="help">Free heatmaps + session replays from Microsoft.</p>
						<div class="mk_field" style="margin-bottom:0;">
							<label>Project ID</label>
							<input type="text" name="marketing_clarity_id" value="<?php echo html_escape($values['marketing_clarity_id']); ?>" placeholder="abcd123456">
						</div>
					</div>
				</div>
			</div>

			<!-- ============ CUSTOM HTML ============ -->
			<div class="mk_pane" data-pane="custom">
				<div class="mk_card">
					<h3><span class="ic" style="background:#0f172a;"><i class="fas fa-code"></i></span> Custom HTML snippets</h3>
					<p class="help">For one-off pixels or chat widgets that don't have a dedicated field above. Markup is injected verbatim — make sure you trust the source.</p>
					<div class="mk_field">
						<label>Custom &lt;head&gt; HTML</label>
						<textarea name="marketing_custom_head_html" placeholder="&lt;!-- e.g. an extra verification meta tag, a chat widget loader, etc. --&gt;"><?php echo html_escape($values['marketing_custom_head_html']); ?></textarea>
						<div class="hint">Loaded inside &lt;head&gt; on every storefront page.</div>
					</div>
					<div class="mk_field" style="margin-bottom:0;">
						<label>Custom end-of-&lt;body&gt; HTML</label>
						<textarea name="marketing_custom_body_html" placeholder="&lt;!-- chat widget snippets, late-load pixels… --&gt;"><?php echo html_escape($values['marketing_custom_body_html']); ?></textarea>
						<div class="hint">Loaded just before &lt;/body&gt;. Best place for chat widgets and lazy-loaded scripts.</div>
					</div>
				</div>
			</div>

			<!-- ============ PRODUCT FEED ============ -->
			<div class="mk_pane" data-pane="feed">
				<div class="mk_card">
					<h3><span class="ic" style="background:#10b981;"><i class="fas fa-rss"></i></span> Auto-generated product feed</h3>
					<p class="help">Includes every published course with title, price, image, availability and category. Updates automatically as you edit courses — no manual upload needed.</p>
					<div class="mk_callout" style="margin-bottom:14px;">
						<b>Feed URL:</b> <code><?php echo html_escape($product_feed_url); ?></code>
						<button type="button" class="mk_btn ghost" style="margin-left:10px;padding:4px 10px;font-size:12px;" onclick="mkCopy('mk-feed-url-2', this)">Copy</button>
						<input type="hidden" id="mk-feed-url-2" value="<?php echo html_escape($product_feed_url); ?>">
					</div>
					<ol style="margin:0 0 0 18px;padding:0;color:#1e293b;font-size:13.5px;line-height:1.8;">
						<li><b>Google Merchant Center:</b> Products → Feeds → +Add → Country/Language → Source = <i>Scheduled fetch</i> → paste URL.</li>
						<li><b>Meta Catalog Manager:</b> Catalog → Data sources → Add items → Use bulk upload → Scheduled feed → paste URL.</li>
						<li>Set the fetch frequency to once a day — the feed is rebuilt on every request and stays fresh.</li>
					</ol>
				</div>
			</div>

				<div class="mk_savebar">
					<div class="status" id="mk-status">Changes save to <code>general_settings</code> and apply to the public storefront on next page load.</div>
					<button type="button" class="mk_btn" id="mk-save-btn">Save marketing settings</button>
				</div>
			</form>
		</div>
	</div>
</section>

<script>
(function(){
	// Tabs
	var tabs  = document.querySelectorAll('#mk-tabs .mk_tab');
	var panes = document.querySelectorAll('.mk_pane');
	tabs.forEach(function(t){
		t.addEventListener('click', function(){
			tabs.forEach(function(x){ x.classList.remove('active'); });
			panes.forEach(function(p){ p.classList.remove('show'); });
			t.classList.add('active');
			var name = t.getAttribute('data-tab');
			var pane = document.querySelector('.mk_pane[data-pane="' + name + '"]');
			if (pane) pane.classList.add('show');
		});
	});

	// Master toggle
	var masterCb = document.getElementById('mk-master');
	var masterEl = document.getElementById('mk-master-toggle');
	var pill     = document.getElementById('mk-tracking-pill');
	masterEl.addEventListener('click', function(e){
		if (e.target.tagName === 'INPUT') return; // native click already handled
		masterCb.checked = !masterCb.checked;
		masterCb.dispatchEvent(new Event('change'));
	});
	masterCb.addEventListener('change', function(){
		masterEl.classList.toggle('on', masterCb.checked);
		pill.classList.toggle('on',  masterCb.checked);
		pill.classList.toggle('off', !masterCb.checked);
		pill.lastChild.textContent = ' Tracking ' + (masterCb.checked ? 'enabled' : 'paused');
	});

	// Copy helper
	window.mkCopy = function(id, btn){
		var el = document.getElementById(id);
		if (!el) return;
		var text = el.value || el.textContent || '';
		(navigator.clipboard ? navigator.clipboard.writeText(text)
			: new Promise(function(res,rej){ try{ var t=document.createElement('textarea'); t.value=text; document.body.appendChild(t); t.select(); document.execCommand('copy'); document.body.removeChild(t); res(); } catch(e){ rej(e); } })
		).then(function(){
			var prev = btn.textContent; btn.textContent = 'Copied!';
			setTimeout(function(){ btn.textContent = prev; }, 1400);
		});
	};

	// Save
	document.getElementById('mk-save-btn').addEventListener('click', function(){
		var btn = this; btn.disabled = true; var old = btn.textContent; btn.textContent = 'Saving…';
		var fd = new FormData(document.getElementById('mk-form'));
		fd.set('marketing_tracking_enabled', masterCb.checked ? '1' : '0');
		// Checkbox sends nothing when unchecked — normalise to 0/1.
		fd.set('marketing_google_remarketing_enabled', document.querySelector('input[name="marketing_google_remarketing_enabled"]').checked ? '1' : '0');

		fetch('<?php echo base_url('ajaxcall/marketing_save'); ?>', {
			method: 'POST', credentials: 'same-origin', body: fd,
			headers: { 'X-Requested-With': 'XMLHttpRequest' }
		}).then(function(r){ return r.json().catch(function(){ return { status:'0', msg:'Bad response' }; }); })
		  .then(function(r){
			btn.disabled = false; btn.textContent = old;
			var s = document.getElementById('mk-status');
			if (r && (r.status === '1' || r.status === 1 || r.status === true)) {
				s.textContent = 'Saved at ' + new Date().toLocaleTimeString() + ' · ' + (r.saved || 0) + ' fields written.';
				s.style.color = '#166534';
			} else {
				s.textContent = 'Save failed: ' + (r && r.msg ? r.msg : 'unknown error');
				s.style.color = '#991b1b';
			}
		  }).catch(function(){
			btn.disabled = false; btn.textContent = old;
			document.getElementById('mk-status').textContent = 'Network error while saving.';
		  });
	});
})();
</script>
