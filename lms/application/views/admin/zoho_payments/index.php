<?php
/**
 * Admin → Payments (Razorpay + Zoho Pay)
 *
 * Variables in scope:
 *   $values       array of current credentials (keyed by setting name)
 *   $webhook_url  absolute URL the merchant must paste into Zoho dashboard
 */
$gw = isset($values['storefront_payment_gateway']) ? $values['storefront_payment_gateway'] : 'razorpay';
$zoho_ready = $values['zoho_client_id'] !== '' && $values['zoho_client_secret'] !== '' && $values['zoho_refresh_token'] !== '' && $values['zoho_account_id'] !== '';
$rp_ready = isset($values['razorpay_key_id'], $values['razorpay_secret_key'])
    && $values['razorpay_key_id'] !== '' && $values['razorpay_secret_key'] !== '';
?>
<section class="edu_admin_content">
	<div class="edu_admin_right sectionHolder edu_main_wrapper">
		<style>
			.zp_wrap{max-width:1080px;margin:0 auto;}
			.zp_head{display:flex;align-items:center;gap:14px;margin-bottom:18px;}
			.zp_head .zp_logo{width:48px;height:48px;border-radius:12px;background:#0b3d91;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:20px;letter-spacing:.5px;}
			.zp_head h2{margin:0;font-size:22px;font-weight:600;color:#0f172a;}
			.zp_head p{margin:2px 0 0;color:#64748b;font-size:13px;}
			.zp_pill{display:inline-flex;align-items:center;gap:6px;padding:4px 10px;border-radius:999px;font-size:12px;font-weight:600;}
			.zp_pill.on{background:#dcfce7;color:#166534;}
			.zp_pill.off{background:#fee2e2;color:#991b1b;}
			.zp_pill.warn{background:#fef3c7;color:#92400e;}
			.zp_grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px;}
			.zp_card{background:#fff;border:1px solid #e5e7eb;border-radius:14px;padding:18px 20px;box-shadow:0 1px 2px rgba(15,23,42,.04);}
			.zp_card h3{margin:0 0 4px;font-size:16px;font-weight:600;color:#0f172a;}
			.zp_card p.help{margin:0 0 14px;font-size:12.5px;color:#64748b;line-height:1.5;}
			.zp_field{margin-bottom:14px;}
			.zp_field label{display:block;font-size:12.5px;font-weight:600;color:#334155;margin-bottom:6px;}
			.zp_field input[type=text],.zp_field input[type=password],.zp_field select{width:100%;border:1px solid #cbd5e1;border-radius:8px;padding:9px 12px;font-size:14px;background:#fff;}
			.zp_field input:focus,.zp_field select:focus{outline:none;border-color:#0b3d91;box-shadow:0 0 0 3px rgba(11,61,145,.12);}
			.zp_inline{display:flex;gap:8px;align-items:center;}
			.zp_inline input{flex:1;}
			.zp_btn{display:inline-flex;align-items:center;gap:6px;background:#0b3d91;color:#fff;border:none;border-radius:8px;padding:9px 16px;font-size:13px;font-weight:600;cursor:pointer;transition:background .15s;}
			.zp_btn:hover{background:#0a3578;color:#fff;}
			.zp_btn.ghost{background:#f1f5f9;color:#0f172a;}
			.zp_btn.ghost:hover{background:#e2e8f0;color:#0f172a;}
			.zp_btn.secondary{background:#10b981;}
			.zp_btn.secondary:hover{background:#0ea372;}
			.zp_btn[disabled]{opacity:.6;cursor:not-allowed;}
			.zp_savebar{position:sticky;bottom:0;background:rgba(255,255,255,.96);backdrop-filter:blur(6px);border-top:1px solid #e5e7eb;padding:14px 18px;margin:24px -18px -18px;border-radius:0 0 14px 14px;display:flex;align-items:center;justify-content:space-between;gap:12px;}
			.zp_savebar .status{font-size:12.5px;color:#64748b;}
			.zp_callout{background:#eef2ff;border:1px solid #c7d2fe;border-radius:10px;padding:12px 14px;color:#3730a3;font-size:13px;line-height:1.5;}
			.zp_callout code{background:#fff;border:1px solid #c7d2fe;padding:1px 6px;border-radius:4px;color:#1e1b4b;font-size:12.5px;word-break:break-all;}
			.zp_steps{margin:0;padding-left:18px;color:#475569;font-size:13px;line-height:1.7;}
			.zp_steps li b{color:#0f172a;}
			.zp_test_out{margin-top:10px;font-size:12.5px;border-radius:8px;padding:10px 12px;display:none;}
			.zp_test_out.ok{display:block;background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0;}
			.zp_test_out.bad{display:block;background:#fef2f2;color:#991b1b;border:1px solid #fecaca;}
			@media (max-width:900px){.zp_grid{grid-template-columns:1fr;}}
		</style>

		<div class="zp_wrap">
			<div class="zp_head">
				<div class="zp_logo">₹</div>
				<div style="flex:1;">
					<h2>Payments</h2>
					<p>Configure Razorpay and/or Zoho Pay for the public storefront and legacy shop checkout.</p>
				</div>
				<?php
					if ($gw === 'razorpay' && $rp_ready)      echo '<span class="zp_pill on">Active: Razorpay</span>';
					elseif ($gw === 'zoho' && $zoho_ready)   echo '<span class="zp_pill on">Active: Zoho Pay</span>';
					elseif ($gw === 'razorpay' && !$rp_ready) echo '<span class="zp_pill off">Razorpay not configured</span>';
					elseif ($gw === 'zoho' && !$zoho_ready)   echo '<span class="zp_pill off">Zoho not configured</span>';
					else echo '<span class="zp_pill warn">Choose a gateway below</span>';
				?>
			</div>

			<div class="zp_callout" style="margin-bottom:18px;">
				<b>Webhook URL</b> — paste this into Zoho Payments → <i>Webhooks</i> so successful payments enrol students automatically.<br>
				<code id="zp-webhook-url"><?php echo html_escape($webhook_url); ?></code>
				<button type="button" class="zp_btn ghost" style="margin-left:8px;padding:4px 10px;font-size:12px;" onclick="zpCopyWebhook(this)">Copy</button>
			</div>

			<form id="zp-form" autocomplete="off">
				<div class="zp_grid">
					<!-- Gateway switch -->
					<div class="zp_card" style="grid-column:1/-1;">
						<h3>Storefront checkout gateway</h3>
						<p class="help">Applies to the Next.js storefront API (<code>/api/v1/checkout/*</code>), legacy <code>/shop</code>, and course purchase flows.</p>
						<div class="zp_field" style="margin-bottom:0;">
							<label>Active gateway</label>
							<select name="storefront_payment_gateway">
								<option value="razorpay" <?php echo ($gw !== 'zoho') ? 'selected' : ''; ?>>Razorpay</option>
								<option value="zoho"     <?php echo ($gw === 'zoho') ? 'selected' : ''; ?>>Zoho Pay (hosted page)</option>
							</select>
						</div>
					</div>

					<div class="zp_card" style="grid-column:1/-1;">
						<h3>Razorpay</h3>
						<p class="help">From the <a href="https://dashboard.razorpay.com/" target="_blank" rel="noopener">Razorpay Dashboard</a> → API Keys. The <b>Key ID</b> is public; the <b>Key Secret</b> stays on the server only.</p>
						<div class="zp_grid" style="margin-top:8px;">
							<div class="zp_field" style="margin-bottom:0;">
								<label>Key ID</label>
								<input type="text" name="razorpay_key_id" value="<?php echo html_escape(isset($values['razorpay_key_id']) ? $values['razorpay_key_id'] : ''); ?>" placeholder="rzp_live_...">
							</div>
							<div class="zp_field" style="margin-bottom:0;">
								<label>Key secret</label>
								<input type="text" name="razorpay_secret_key" value="<?php echo html_escape(isset($values['razorpay_secret_key']) ? $values['razorpay_secret_key'] : ''); ?>" placeholder="••••••••••••••••">
							</div>
						</div>
					</div>

					<!-- OAuth credentials -->
					<div class="zp_card">
						<h3>OAuth client</h3>
						<p class="help">Generated at <a href="https://api-console.zoho.in/" target="_blank" rel="noopener">api-console.zoho.in</a> (use the <i>Self Client</i> type).</p>
						<div class="zp_field">
							<label>Client ID</label>
							<input type="text" name="zoho_client_id" value="<?php echo html_escape($values['zoho_client_id']); ?>" placeholder="1000.XXXXXXXXXXXXXXXXXX">
						</div>
						<div class="zp_field" style="margin-bottom:0;">
							<label>Client secret</label>
							<input type="text" name="zoho_client_secret" value="<?php echo html_escape($values['zoho_client_secret']); ?>" placeholder="••••••••••••••••">
						</div>
					</div>

					<div class="zp_card">
						<h3>Refresh token</h3>
						<p class="help">Long-lived offline token. Generate with scope <code>ZohoPay.payments.CREATE,ZohoPay.payments.READ</code>. Use the generator below if you don't have one yet.</p>
						<div class="zp_field">
							<label>Refresh token</label>
							<input type="text" name="zoho_refresh_token" value="<?php echo html_escape($values['zoho_refresh_token']); ?>" placeholder="1000.xxxx.yyyy">
						</div>
						<div class="zp_field" style="margin-bottom:0;">
							<label>Zoho Payments account ID</label>
							<input type="text" name="zoho_account_id" value="<?php echo html_escape($values['zoho_account_id']); ?>" placeholder="From Payments → Settings → API">
						</div>
					</div>

					<!-- One-click refresh-token generator (Step 2 of Zoho's OAuth doc) -->
					<div class="zp_card" style="grid-column:1/-1;background:#fffbeb;border-color:#fde68a;">
						<h3 style="color:#92400e;">⚡ Generate refresh token (one-time setup)</h3>
						<p class="help" style="color:#7c2d12;">
							Save your <b>Client ID</b> + <b>Client Secret</b> first (above), then follow these steps:
						</p>
						<ol class="zp_steps" style="color:#7c2d12;margin-bottom:14px;">
							<li>Open <a href="https://api-console.zoho.in/" target="_blank" rel="noopener"><b>api-console.zoho.in</b></a> (or <code>.com</code> / <code>.eu</code> for your region) and pick your Self Client.</li>
							<li>Go to the <b>Generate Code</b> tab.</li>
							<li>Scope: <code>ZohoPay.payments.CREATE,ZohoPay.payments.READ,ZohoPay.refunds.CREATE,ZohoPay.refunds.READ</code></li>
							<li>Time duration: <b>10 minutes</b>. Description: <code>nexedu storefront</code>.</li>
							<li>Click <b>CREATE</b>, copy the long code, paste it below within 3 minutes, and click <b>Exchange code</b>.</li>
						</ol>
						<div class="zp_field">
							<label>Authorization code (3-min validity)</label>
							<div class="zp_inline">
								<input type="text" id="zp-auth-code" placeholder="1000.xxxxxxxxxxxxxxxxx.yyyyyyyyyyyyyyyyy">
								<button type="button" class="zp_btn secondary" id="zp-exchange-btn">Exchange code</button>
							</div>
						</div>
						<div class="zp_test_out" id="zp-exchange-out"></div>
					</div>

					<div class="zp_card">
						<h3>Endpoints</h3>
						<p class="help">Region-specific. Use <code>.in</code> for India, <code>.com</code> for US, <code>.eu</code> for Europe.</p>
						<div class="zp_field">
							<label>Accounts domain</label>
							<input type="text" name="zoho_accounts_domain" value="<?php echo html_escape($values['zoho_accounts_domain']); ?>" placeholder="https://accounts.zoho.in">
						</div>
						<div class="zp_field" style="margin-bottom:0;">
							<label>Payments API host</label>
							<input type="text" name="zoho_payments_host" value="<?php echo html_escape($values['zoho_payments_host']); ?>" placeholder="https://payments.zoho.in">
						</div>
					</div>

					<div class="zp_card">
						<h3>Webhook signing secret</h3>
						<p class="help">Zoho Payments → Settings → Developer Space → <b>Webhooks</b>. Paste the <b>Webhook signing key</b> shown there (not the return-URL signing key). Our server verifies Zoho’s <code>t=…,v=…</code> signature format from the official docs.</p>
						<div class="zp_field" style="margin-bottom:0;">
							<label>Webhook secret</label>
							<input type="text" name="zoho_payments_webhook_secret" value="<?php echo html_escape($values['zoho_payments_webhook_secret']); ?>" placeholder="whsec_xxxxxxxxxx">
						</div>
					</div>

					<div class="zp_card">
						<h3>Return-URL signing key</h3>
						<p class="help">Zoho Payments → Settings → Developer Space → <b>Signing Key</b>. Used to verify the HMAC-SHA256 signature on the hosted-page success/failure callback.</p>
						<div class="zp_field" style="margin-bottom:0;">
							<label>Signing key</label>
							<input type="text" name="zoho_signing_key" value="<?php echo html_escape($values['zoho_signing_key']); ?>" placeholder="zskey_xxxxxxxxxxxx">
						</div>
					</div>

					<div class="zp_card">
						<h3>Embedded Checkout Widget API Key</h3>
						<p class="help">Zoho Payments → Settings → Developer Space → <b>API Keys</b>. Paste here to open a Razorpay-style in-page modal popup on <code>nexedu.org/checkout</code> without redirecting away (auto-falls back to Hosted Page if blank).</p>
						<div class="zp_field" style="margin-bottom:0;">
							<label>Public API Key</label>
							<input type="text" name="zoho_api_key" value="<?php echo html_escape($values['zoho_api_key'] ?? ''); ?>" placeholder="1003.xxxxxxxxxxxx">
						</div>
					</div>

					<!-- Setup help -->
					<div class="zp_card" style="grid-column:1/-1;">
						<h3>Setup checklist</h3>
						<ol class="zp_steps">
							<li>Sign in to <b>Zoho Payments</b> and finish merchant onboarding (KYC + bank account).</li>
							<li>In <b>API Console</b> (api-console.zoho.in / .com / .eu) create a <i>Self Client</i> → copy <b>Client ID</b> and <b>Client Secret</b> into the fields above and click <b>Save changes</b>.</li>
							<li>Use the yellow <b>Generate refresh token</b> card above — it implements Step 2 of Zoho's OAuth flow for you (POST to <code>/oauth/v2/token</code> with <code>grant_type=authorization_code</code>) and saves the <code>refresh_token</code> automatically.</li>
							<li>Copy the merchant <b>Account ID</b> from Payments → Settings → API.</li>
							<li>Pick the right region — endpoints differ:
								<ul style="margin:4px 0 0 16px;list-style:disc;">
									<li>India → <code>https://accounts.zoho.in</code> + <code>https://payments.zoho.in</code></li>
									<li>US → <code>https://accounts.zoho.com</code> + <code>https://payments.zoho.com</code></li>
									<li>EU → <code>https://accounts.zoho.eu</code> + <code>https://payments.zoho.eu</code></li>
								</ul>
							</li>
							<li>Under <b>Settings → Developer Space → Webhooks</b>, add the URL above and copy the <b>signing secret</b>.</li>
							<li>Under <b>Settings → Developer Space → Signing Key</b>, generate a key and paste it into <b>Return-URL signing key</b> (so we can verify the redirect back from Zoho).</li>
							<li>Switch the active gateway to <b>Zoho Pay</b> and click <b>Save changes</b>.</li>
							<li>Hit <b>Test connection</b> — it forces a fresh refresh-token call and tells you if Zoho accepts your credentials.</li>
						</ol>
						<p class="help" style="margin-top:10px;">
							<b>Token lifecycle:</b> access tokens are valid for 60 minutes. We cache them in <code>general_settings.zoho_access_token</code> and auto-refresh ~1 minute before expiry. A Zoho user can hold up to <b>20 refresh tokens</b> — exceeding that limit silently revokes the oldest one, so don't regenerate unless you have to.
						</p>
					</div>
				</div>

				<div class="zp_savebar">
					<div class="status" id="zp-status">Changes save to <code>general_settings</code> and apply to the next checkout instantly.</div>
					<div style="display:flex;gap:8px;">
						<button type="button" class="zp_btn ghost" id="zp-test-btn">Test connection</button>
						<button type="button" class="zp_btn" id="zp-save-btn">Save changes</button>
					</div>
				</div>
				<div class="zp_test_out" id="zp-test-out"></div>
			</form>
		</div>
	</div>
</section>

<script>
(function(){
	function postJSON(url, fd){
		return fetch(url, { method:'POST', credentials:'same-origin', body: fd, headers:{ 'X-Requested-With':'XMLHttpRequest' }})
			.then(function(r){ return r.json().catch(function(){ return { status:'0', msg:'Bad response' }; }); });
	}

	window.zpCopyWebhook = function(btn){
		var el = document.getElementById('zp-webhook-url');
		if (!el) return;
		var text = el.textContent || el.innerText || '';
		if (!text) return;
		(navigator.clipboard ? navigator.clipboard.writeText(text)
			: new Promise(function(res,rej){ try{ var t=document.createElement('textarea'); t.value=text; document.body.appendChild(t); t.select(); document.execCommand('copy'); document.body.removeChild(t); res(); } catch(e){ rej(e); } })
		).then(function(){
			var prev = btn.textContent; btn.textContent = 'Copied!';
			setTimeout(function(){ btn.textContent = prev; }, 1400);
		});
	};

	var status = document.getElementById('zp-status');
	var testOut = document.getElementById('zp-test-out');
	function setStatus(msg){ if (status) status.textContent = msg; }
	function showTest(ok, msg){
		if (!testOut) return;
		testOut.className = 'zp_test_out ' + (ok ? 'ok' : 'bad');
		testOut.textContent = msg;
	}

	document.getElementById('zp-save-btn').addEventListener('click', function(){
		var btn = this; btn.disabled = true; var old = btn.textContent; btn.textContent = 'Saving…';
		var fd = new FormData(document.getElementById('zp-form'));
		postJSON('<?php echo base_url('ajaxcall/zoho_payments_save'); ?>', fd).then(function(r){
			btn.disabled = false; btn.textContent = old;
			if (r && (r.status === '1' || r.status === 1 || r.status === true)) setStatus('Saved at ' + new Date().toLocaleTimeString());
			else setStatus('Save failed: ' + (r && r.msg ? r.msg : 'unknown error'));
		}).catch(function(){
			btn.disabled = false; btn.textContent = old; setStatus('Network error while saving.');
		});
	});

	var exBtn = document.getElementById('zp-exchange-btn');
	if (exBtn) exBtn.addEventListener('click', function(){
		var btn = this; var out = document.getElementById('zp-exchange-out');
		var code = (document.getElementById('zp-auth-code').value || '').trim();
		if (!code) { out.className='zp_test_out bad'; out.textContent='✕ Paste the authorization code first.'; return; }
		btn.disabled = true; var old = btn.textContent; btn.textContent = 'Exchanging…';
		out.className = 'zp_test_out';
		// Save current credentials so the exchange uses the latest values.
		var saveFd = new FormData(document.getElementById('zp-form'));
		postJSON('<?php echo base_url('ajaxcall/zoho_payments_save'); ?>', saveFd).then(function(){
			var fd = new FormData();
			fd.append('code', code);
			return postJSON('<?php echo base_url('ajaxcall/zoho_payments_exchange_code'); ?>', fd);
		}).then(function(r){
			btn.disabled = false; btn.textContent = old;
			if (r && (r.status === '1' || r.status === 1 || r.status === true)) {
				out.className = 'zp_test_out ok';
				out.textContent = '✓ ' + (r.msg || 'Refresh token saved.');
				if (r.refresh_token) {
					var inp = document.querySelector('input[name="zoho_refresh_token"]');
					if (inp) inp.value = r.refresh_token;
				}
				document.getElementById('zp-auth-code').value = '';
			} else {
				out.className = 'zp_test_out bad';
				out.textContent = '✕ ' + (r && r.msg ? r.msg : 'Exchange failed.');
			}
		}).catch(function(){
			btn.disabled = false; btn.textContent = old;
			out.className = 'zp_test_out bad'; out.textContent = '✕ Network error during exchange.';
		});
	});

	document.getElementById('zp-test-btn').addEventListener('click', function(){
		var btn = this; btn.disabled = true; var old = btn.textContent; btn.textContent = 'Testing…';
		testOut.className = 'zp_test_out';
		var fd = new FormData(document.getElementById('zp-form'));
		// First save so the test uses the values currently visible.
		postJSON('<?php echo base_url('ajaxcall/zoho_payments_save'); ?>', fd).then(function(){
			return postJSON('<?php echo base_url('ajaxcall/zoho_payments_test'); ?>', new FormData());
		}).then(function(r){
			btn.disabled = false; btn.textContent = old;
			if (r && (r.status === '1' || r.status === 1 || r.status === true)) showTest(true, '✓ ' + (r.msg || 'Connection OK — Zoho returned an access token.'));
			else showTest(false, '✕ ' + (r && r.msg ? r.msg : 'Test failed.'));
		}).catch(function(){
			btn.disabled = false; btn.textContent = old; showTest(false, '✕ Network error while testing.');
		});
	});
})();
</script>
