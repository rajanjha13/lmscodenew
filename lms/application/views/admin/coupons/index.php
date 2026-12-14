<?php
/**
 * Admin → Coupons
 *
 * Manages promotional discount codes used on the public storefront checkout
 * (`/api/v1/checkout/quote` and `/api/v1/checkout/create`). Coupons are validated
 * server-side from the `coupons` table and per-student usage is tracked in
 * `coupon_redemptions`.
 *
 * Variables in scope:
 *   $rows         array of coupon rows (with `actual_uses` decoration)
 *   $currency     storefront currency code (e.g. INR)
 *   $schema_error optional string — non-empty if the schema heal blew up
 *   $rows_error   optional string — non-empty if the SELECT blew up
 */
$cur          = htmlspecialchars($currency);
$schema_error = isset($schema_error) ? $schema_error : '';
$rows_error   = isset($rows_error)   ? $rows_error   : '';
?>
<section class="edu_admin_content">
	<div class="edu_admin_right sectionHolder edu_main_wrapper">
		<style>
			.cp_wrap{max-width:1180px;margin:0 auto;}
			.cp_head{display:flex;align-items:center;gap:14px;margin-bottom:18px;}
			.cp_head .cp_logo{width:48px;height:48px;border-radius:12px;background:#7c3aed;color:#fff;display:flex;align-items:center;justify-content:center;font-size:22px;}
			.cp_head h2{margin:0;font-size:22px;font-weight:600;color:#0f172a;}
			.cp_head p{margin:2px 0 0;color:#64748b;font-size:13px;}
			.cp_btn{display:inline-flex;align-items:center;gap:6px;background:#0b3d91;color:#fff;border:none;border-radius:8px;padding:9px 16px;font-size:13px;font-weight:600;cursor:pointer;transition:background .15s;text-decoration:none;}
			.cp_btn:hover{background:#0a3578;color:#fff;}
			.cp_btn.ghost{background:#f1f5f9;color:#0f172a;}
			.cp_btn.ghost:hover{background:#e2e8f0;color:#0f172a;}
			.cp_btn.danger{background:#ef4444;}
			.cp_btn.danger:hover{background:#dc2626;}
			.cp_btn.warn{background:#f59e0b;}
			.cp_btn.warn:hover{background:#d97706;}
			.cp_btn[disabled]{opacity:.6;cursor:not-allowed;}
			.cp_btn.sm{padding:5px 10px;font-size:12px;border-radius:6px;}
			.cp_card{background:#fff;border:1px solid #e5e7eb;border-radius:14px;padding:18px 20px;box-shadow:0 1px 2px rgba(15,23,42,.04);margin-bottom:18px;}
			.cp_card h3{margin:0 0 10px;font-size:16px;font-weight:600;color:#0f172a;}
			.cp_table{width:100%;border-collapse:separate;border-spacing:0;}
			.cp_table th,.cp_table td{padding:10px 12px;font-size:13px;text-align:left;vertical-align:middle;border-bottom:1px solid #f1f5f9;color:#0f172a;}
			.cp_table thead th{background:#f8fafc;color:#475569;font-weight:600;font-size:12px;text-transform:uppercase;letter-spacing:.04em;border-bottom:1px solid #e2e8f0;}
			.cp_table tbody tr:hover{background:#fafbfc;}
			.cp_code{font-family:ui-monospace,Menlo,Consolas,monospace;background:#eef2ff;color:#3730a3;padding:3px 8px;border-radius:6px;font-weight:600;font-size:12.5px;}
			.cp_pill{display:inline-flex;align-items:center;gap:4px;padding:3px 8px;border-radius:999px;font-size:11px;font-weight:600;}
			.cp_pill.on{background:#dcfce7;color:#166534;}
			.cp_pill.off{background:#fee2e2;color:#991b1b;}
			.cp_pill.exp{background:#fef3c7;color:#92400e;}
			.cp_empty{text-align:center;padding:40px 20px;color:#64748b;}
			.cp_empty .ic{font-size:42px;color:#cbd5e1;margin-bottom:10px;}
			.cp_modal_bg{position:fixed;inset:0;background:rgba(15,23,42,.55);display:none;align-items:center;justify-content:center;z-index:9999;padding:20px;}
			.cp_modal_bg.show{display:flex;}
			.cp_modal{background:#fff;border-radius:14px;max-width:680px;width:100%;max-height:92vh;overflow:auto;box-shadow:0 20px 60px rgba(0,0,0,.3);}
			.cp_modal_h{padding:18px 22px;border-bottom:1px solid #e5e7eb;display:flex;align-items:center;justify-content:space-between;}
			.cp_modal_h h3{margin:0;font-size:18px;color:#0f172a;}
			.cp_modal_h .x{background:none;border:none;font-size:22px;color:#64748b;cursor:pointer;}
			.cp_modal_b{padding:18px 22px;}
			.cp_grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;}
			.cp_field label{display:block;font-size:12.5px;font-weight:600;color:#334155;margin-bottom:6px;}
			.cp_field input[type=text],.cp_field input[type=number],.cp_field input[type=date],.cp_field select,.cp_field textarea{width:100%;border:1px solid #cbd5e1;border-radius:8px;padding:9px 12px;font-size:14px;background:#fff;color:#0f172a;}
			.cp_field input:focus,.cp_field select:focus,.cp_field textarea:focus{outline:none;border-color:#0b3d91;box-shadow:0 0 0 3px rgba(11,61,145,.12);}
			.cp_field .hint{margin-top:4px;font-size:11.5px;color:#64748b;}
			.cp_field.full{grid-column:1/-1;}
			.cp_modal_f{padding:14px 22px;border-top:1px solid #e5e7eb;background:#f8fafc;display:flex;align-items:center;justify-content:space-between;border-radius:0 0 14px 14px;}
			.cp_status_msg{font-size:12.5px;color:#64748b;}
			.cp_actions{display:flex;gap:6px;flex-wrap:wrap;}
			@media (max-width:760px){.cp_grid{grid-template-columns:1fr;}}
		</style>

		<div class="cp_wrap">
			<div class="cp_head">
				<div class="cp_logo"><i class="fas fa-ticket-alt"></i></div>
				<div style="flex:1;">
					<h2>Storefront coupons</h2>
					<p>Promotional codes that students can apply at checkout — works for both signed-in and guest buyers.</p>
				</div>
				<button type="button" class="cp_btn" id="cp-new-btn"><i class="fas fa-plus"></i> New coupon</button>
			</div>

			<?php if ($schema_error !== '' || $rows_error !== ''): ?>
				<div class="cp_card" style="background:#fef2f2;border-color:#fecaca;">
					<h3 style="color:#991b1b;"><i class="fas fa-triangle-exclamation"></i> Coupons backend reported an error</h3>
					<?php if ($schema_error !== ''): ?>
						<p style="color:#7f1d1d;font-size:13.5px;margin:0 0 6px;"><b>Schema:</b> <?php echo htmlspecialchars($schema_error); ?></p>
					<?php endif; ?>
					<?php if ($rows_error !== ''): ?>
						<p style="color:#7f1d1d;font-size:13.5px;margin:0 0 6px;"><b>Rows:</b> <?php echo htmlspecialchars($rows_error); ?></p>
					<?php endif; ?>
					<p style="color:#7f1d1d;font-size:12.5px;margin:8px 0 0;">
						The page is still usable for the coupons that did load. If this keeps happening, share the message above with support.
					</p>
				</div>
			<?php endif; ?>

			<div class="cp_card">
				<h3>All coupons (<?php echo count($rows); ?>)</h3>
				<?php if (empty($rows)): ?>
					<div class="cp_empty">
						<div class="ic"><i class="fas fa-tags"></i></div>
						<div style="font-weight:600;color:#0f172a;margin-bottom:4px;">No coupons yet</div>
						<div style="margin-bottom:12px;">Create your first promotional code so students can save at checkout.</div>
						<button type="button" class="cp_btn" onclick="document.getElementById('cp-new-btn').click()"><i class="fas fa-plus"></i> Create coupon</button>
					</div>
				<?php else: ?>
					<table class="cp_table">
						<thead>
							<tr>
								<th>Code</th>
								<th>Discount</th>
								<th>Min order</th>
								<th>Used</th>
								<th>Validity</th>
								<th>Status</th>
								<th style="text-align:right;">Actions</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ($rows as $r):
								$type   = isset($r['type']) && $r['type'] !== '' ? $r['type'] : 'percent';
								if (!in_array($type, array('percent', 'fixed'), true)) {
									$type = ($type === 'flat') ? 'fixed' : 'percent';
								}
								$value  = isset($r['value']) ? (float) $r['value'] : 0.0;
								$disc   = $type === 'percent'
									? rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.') . '%'
									: $cur . ' ' . number_format($value, 2);
								$cap    = $type === 'percent' && (float) (isset($r['max_discount']) ? $r['max_discount'] : 0) > 0
									? ' (max ' . $cur . ' ' . number_format((float) $r['max_discount'], 0) . ')'
									: '';
								$min    = (float) (isset($r['min_subtotal']) ? $r['min_subtotal'] : 0) > 0
									? $cur . ' ' . number_format((float) $r['min_subtotal'], 0)
									: '—';
								$used   = (int) (isset($r['actual_uses']) ? $r['actual_uses'] : (isset($r['redeemed_count']) ? $r['redeemed_count'] : 0));
								$cap_t  = (int) (isset($r['max_redemptions']) ? $r['max_redemptions'] : 0) > 0 ? '/' . (int) $r['max_redemptions'] : '';
								$per    = (int) (isset($r['max_per_user']) ? $r['max_per_user'] : 0) > 0 ? ' · ' . (int) $r['max_per_user'] . '×/buyer' : '';
								$today  = date('Y-m-d');
								$expired = !empty($r['valid_to']) && $today > $r['valid_to'];
								$valid_lbl = '';
								if (!empty($r['valid_from']) || !empty($r['valid_to'])) {
									$valid_lbl = (!empty($r['valid_from']) ? date('d M Y', strtotime($r['valid_from'])) : '—') .
									             ' → ' . (!empty($r['valid_to']) ? date('d M Y', strtotime($r['valid_to'])) : '—');
								} else { $valid_lbl = 'Always'; }
								// Normalise so the JSON payload that powers the Edit modal always has every key.
								$r['type']            = $type;
								$r['description']     = isset($r['description'])     ? $r['description']     : '';
								$r['max_discount']    = isset($r['max_discount'])    ? $r['max_discount']    : 0;
								$r['min_subtotal']   = isset($r['min_subtotal'])    ? $r['min_subtotal']    : 0;
								$r['max_redemptions'] = isset($r['max_redemptions']) ? $r['max_redemptions'] : 0;
								$r['max_per_user']    = isset($r['max_per_user'])    ? $r['max_per_user']    : 0;
								$r['valid_from']      = isset($r['valid_from'])      ? $r['valid_from']      : '';
								$r['valid_to']        = isset($r['valid_to'])        ? $r['valid_to']        : '';
								$r['status']          = isset($r['status'])          ? (int) $r['status']    : 0;
							?>
							<tr data-id="<?php echo (int) $r['id']; ?>">
								<td>
									<span class="cp_code"><?php echo htmlspecialchars($r['code']); ?></span>
									<?php if (!empty($r['description'])): ?>
										<div style="color:#64748b;font-size:11.5px;margin-top:4px;"><?php echo htmlspecialchars($r['description']); ?></div>
									<?php endif; ?>
								</td>
								<td><?php echo $disc . $cap; ?></td>
								<td><?php echo $min; ?></td>
								<td><?php echo $used . $cap_t . $per; ?></td>
								<td><?php echo $valid_lbl; ?></td>
								<td>
									<?php if ($expired): ?>
										<span class="cp_pill exp">Expired</span>
									<?php elseif ((int) $r['status'] === 1): ?>
										<span class="cp_pill on">Active</span>
									<?php else: ?>
										<span class="cp_pill off">Paused</span>
									<?php endif; ?>
								</td>
								<td style="text-align:right;">
									<div class="cp_actions" style="justify-content:flex-end;">
										<button type="button" class="cp_btn ghost sm cp-edit-btn"
											data-row='<?php echo htmlspecialchars(json_encode($r), ENT_QUOTES, 'UTF-8'); ?>'>
											Edit
										</button>
										<button type="button" class="cp_btn warn sm cp-toggle-btn">
											<?php echo (int) $r['status'] === 1 ? 'Pause' : 'Activate'; ?>
										</button>
										<button type="button" class="cp_btn danger sm cp-del-btn">Delete</button>
									</div>
								</td>
							</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
			</div>

			<div class="cp_card" style="background:#eef2ff;border-color:#c7d2fe;">
				<h3 style="color:#3730a3;">How students use a coupon</h3>
				<ol style="margin:0 0 0 18px;padding:0;color:#1e293b;font-size:13.5px;line-height:1.8;">
					<li>They add courses to their cart on the public storefront.</li>
					<li>On the checkout page they paste the code into <b>“Have a coupon?”</b> and tap <b>Apply</b>.</li>
					<li>The discount appears in the totals; the order is created with the discounted amount and the coupon’s usage counter increases only after a successful payment.</li>
					<li>If you set a per-buyer limit, signed-in students cannot exceed it; guest checkouts share the global limit only.</li>
				</ol>
			</div>
		</div>

		<!-- Modal -->
		<div class="cp_modal_bg" id="cp-modal-bg">
			<div class="cp_modal" role="dialog" aria-modal="true">
				<div class="cp_modal_h">
					<h3 id="cp-modal-title">New coupon</h3>
					<button type="button" class="x" id="cp-modal-x">&times;</button>
				</div>
				<form id="cp-form" autocomplete="off">
					<input type="hidden" name="id" id="cp-id" value="">
					<div class="cp_modal_b">
						<div class="cp_grid">
							<div class="cp_field">
								<label>Coupon code *</label>
								<input type="text" name="code" id="cp-code" placeholder="WELCOME10" maxlength="40" required style="text-transform:uppercase;">
								<div class="hint">Letters, digits, “-” or “_” — auto-uppercased.</div>
							</div>
							<div class="cp_field">
								<label>Status</label>
								<select name="status" id="cp-status">
									<option value="1">Active — usable at checkout</option>
									<option value="0">Paused — saved but not usable</option>
								</select>
							</div>

							<div class="cp_field">
								<label>Discount type *</label>
								<select name="type" id="cp-type">
									<option value="percent">Percentage off subtotal</option>
									<option value="fixed">Flat amount off (<?php echo $cur; ?>)</option>
								</select>
							</div>
							<div class="cp_field">
								<label>Discount value *</label>
								<input type="number" name="value" id="cp-value" min="0" step="0.01" placeholder="10" required>
								<div class="hint" id="cp-value-hint">Percent: 10 means 10% off the cart subtotal.</div>
							</div>

							<div class="cp_field">
								<label>Maximum discount cap (<?php echo $cur; ?>)</label>
								<input type="number" name="max_discount" id="cp-max-discount" min="0" step="0.01" placeholder="0">
								<div class="hint">Only applies to percentage coupons. 0 = no cap.</div>
							</div>
							<div class="cp_field">
								<label>Minimum order amount (<?php echo $cur; ?>)</label>
								<input type="number" name="min_subtotal" id="cp-min" min="0" step="0.01" placeholder="0">
								<div class="hint">Cart subtotal must be at least this value. 0 = no minimum.</div>
							</div>

							<div class="cp_field">
								<label>Total redemptions allowed</label>
								<input type="number" name="max_redemptions" id="cp-max-uses" min="0" step="1" placeholder="0">
								<div class="hint">Across all buyers. 0 = unlimited.</div>
							</div>
							<div class="cp_field">
								<label>Times each buyer may use it</label>
								<input type="number" name="max_per_user" id="cp-max-per-user" min="0" step="1" placeholder="0">
								<div class="hint">Per signed-in student. 0 = unlimited per buyer.</div>
							</div>

							<div class="cp_field">
								<label>Valid from</label>
								<input type="date" name="valid_from" id="cp-vfrom">
							</div>
							<div class="cp_field">
								<label>Valid to</label>
								<input type="date" name="valid_to" id="cp-vto">
							</div>

							<div class="cp_field full">
								<label>Internal note (optional)</label>
								<textarea name="description" id="cp-desc" rows="2" maxlength="200" placeholder="e.g. Diwali launch offer for first-time buyers"></textarea>
							</div>
						</div>
					</div>
					<div class="cp_modal_f">
						<div class="cp_status_msg" id="cp-msg">All changes save instantly to the live site.</div>
						<div style="display:flex;gap:8px;">
							<button type="button" class="cp_btn ghost" id="cp-cancel">Cancel</button>
							<button type="submit" class="cp_btn" id="cp-save">Save coupon</button>
						</div>
					</div>
				</form>
			</div>
		</div>
	</div>
</section>

<script>
(function(){
	var SAVE_URL   = '<?php echo base_url('ajaxcall/coupon_save'); ?>';
	var DEL_URL    = '<?php echo base_url('ajaxcall/coupon_delete'); ?>';
	var TOGGLE_URL = '<?php echo base_url('ajaxcall/coupon_toggle'); ?>';

	var modal = document.getElementById('cp-modal-bg');
	var form  = document.getElementById('cp-form');
	var msgEl = document.getElementById('cp-msg');
	var titleEl = document.getElementById('cp-modal-title');

	function show(){ modal.classList.add('show'); }
	function hide(){ modal.classList.remove('show'); }

	function setMsg(text, ok){
		msgEl.textContent = text || '';
		msgEl.style.color = ok === false ? '#b91c1c' : (ok === true ? '#166534' : '#64748b');
	}

	function reset(){
		form.reset();
		document.getElementById('cp-id').value = '';
		document.getElementById('cp-status').value = '1';
		document.getElementById('cp-type').value = 'percent';
		updateValueHint();
		setMsg('');
	}

	function updateValueHint(){
		var t = document.getElementById('cp-type').value;
		document.getElementById('cp-value-hint').textContent = (t === 'percent')
			? 'Percent: 10 means 10% off the cart subtotal.'
			: 'Flat amount: e.g. 200 deducts <?php echo $cur; ?> 200 from the subtotal.';
	}

	function fill(row){
		document.getElementById('cp-id').value = row.id;
		document.getElementById('cp-code').value = row.code || '';
		document.getElementById('cp-status').value = String(row.status);
		document.getElementById('cp-type').value = row.type || 'percent';
		document.getElementById('cp-value').value = row.value || '';
		document.getElementById('cp-max-discount').value = row.max_discount || '';
		document.getElementById('cp-min').value = row.min_subtotal || '';
		document.getElementById('cp-max-uses').value = row.max_redemptions || '';
		document.getElementById('cp-max-per-user').value = row.max_per_user || '';
		document.getElementById('cp-vfrom').value = row.valid_from || '';
		document.getElementById('cp-vto').value   = row.valid_to   || '';
		document.getElementById('cp-desc').value  = row.description || '';
		updateValueHint();
	}

	document.getElementById('cp-new-btn').addEventListener('click', function(){
		reset();
		titleEl.textContent = 'New coupon';
		show();
		setTimeout(function(){ document.getElementById('cp-code').focus(); }, 50);
	});
	document.getElementById('cp-modal-x').addEventListener('click', hide);
	document.getElementById('cp-cancel').addEventListener('click', hide);
	modal.addEventListener('click', function(e){ if (e.target === modal) hide(); });
	document.getElementById('cp-type').addEventListener('change', updateValueHint);

	document.querySelectorAll('.cp-edit-btn').forEach(function(btn){
		btn.addEventListener('click', function(){
			try {
				var row = JSON.parse(btn.getAttribute('data-row'));
				reset();
				titleEl.textContent = 'Edit coupon — ' + (row.code || '');
				fill(row);
				show();
			} catch(e){ alert('Could not load coupon data.'); }
		});
	});

	document.querySelectorAll('.cp-del-btn').forEach(function(btn){
		btn.addEventListener('click', function(){
			var tr = btn.closest('tr');
			var id = tr ? tr.getAttribute('data-id') : '';
			if (!id) return;
			if (!confirm('Delete this coupon? Past redemptions stay in your reports.')) return;
			var fd = new FormData(); fd.append('id', id);
			fetch(DEL_URL, { method:'POST', credentials:'same-origin', body:fd })
				.then(function(r){ return r.json(); })
				.then(function(r){
					if (r && r.status == 1) { tr.remove(); }
					else alert((r && r.msg) || 'Delete failed.');
				}).catch(function(){ alert('Network error while deleting.'); });
		});
	});

	document.querySelectorAll('.cp-toggle-btn').forEach(function(btn){
		btn.addEventListener('click', function(){
			var tr = btn.closest('tr');
			var id = tr ? tr.getAttribute('data-id') : '';
			if (!id) return;
			var fd = new FormData(); fd.append('id', id);
			fetch(TOGGLE_URL, { method:'POST', credentials:'same-origin', body:fd })
				.then(function(r){ return r.json(); })
				.then(function(r){
					if (r && r.status == 1) { window.location.reload(); }
					else alert((r && r.msg) || 'Toggle failed.');
				}).catch(function(){ alert('Network error.'); });
		});
	});

	form.addEventListener('submit', function(ev){
		ev.preventDefault();
		setMsg('Saving…');
		var btn = document.getElementById('cp-save'); btn.disabled = true;
		var fd = new FormData(form);
		fetch(SAVE_URL, { method:'POST', credentials:'same-origin', body:fd })
			.then(function(r){ return r.json(); })
			.then(function(r){
				btn.disabled = false;
				if (r && r.status == 1) { setMsg(r.msg || 'Saved.', true); setTimeout(function(){ window.location.reload(); }, 600); }
				else setMsg((r && r.msg) || 'Save failed.', false);
			})
			.catch(function(){ btn.disabled = false; setMsg('Network error while saving.', false); });
	});
})();
</script>
