<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<?php $this->load->helper('website_builder'); ?>
<?php
	$cur_mode = wb_storefront_mode();
	$group_icons = array(
		'Brand & Setup'    => 'fa-palette',
		'Home & Sections'  => 'fa-home',
		'Team'             => 'fa-users',
		'Reviews & Popup'  => 'fa-star',
		'Contact & Footer' => 'fa-address-book',
		'Pages'            => 'fa-file-alt',
		'SEO & Tracking'   => 'fa-chart-line',
		'Selling & Orders' => 'fa-shopping-bag',
	);
	$commerce_only_groups = array('Team', 'Selling & Orders');
?>
<style>
	.wb-wrap { padding: 8px 0 60px; max-width: 1260px; margin: 0 auto; }
	.wb-hero {
		background: linear-gradient(135deg, #0b1b3a 0%, #1e3a8a 100%);
		color: #fff; border-radius: 16px; padding: 22px 26px; margin-bottom: 18px;
		display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;
		box-shadow: 0 12px 28px rgba(15, 23, 42, 0.12);
	}
	.wb-hero h2 { margin: 0; font-weight: 800; font-size: 21px; color: #ffffff !important; display:flex; align-items:center; gap:10px; }
	.wb-hero .lead { opacity: 0.88; max-width: 620px; margin: 5px 0 0; font-size: 13.5px; color: #dbeafe; line-height:1.5; }
	.wb-hero-actions { display:flex; align-items:center; gap:10px; flex-wrap:wrap; }
	.wb-mode-pill {
		display:inline-flex; align-items:center; gap:7px; padding:6px 12px; border-radius:999px;
		font-size:12px; font-weight:700; background:rgba(255,255,255,0.14); color:#fff; border:1px solid rgba(255,255,255,0.22);
	}
	.wb-mode-pill .dot { width:8px; height:8px; border-radius:999px; background:#34d399; }

	.wb-setup {
		background:#fff; border:1px solid #e2e8f0; border-radius:14px; padding:16px 18px;
		box-shadow:0 2px 10px rgba(15,23,42,.04); margin-bottom:14px;
	}
	.wb-setup-top { display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; }
	.wb-setup h3 { font-size:15px; font-weight:800; margin:0 0 2px; color:#0f172a; }
	.wb-setup p { margin:0; color:#64748b; font-size:12.5px; }
	.wb-mode-cards { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px; margin-top:12px; }
	.wb-mode-card {
		text-align:left; background:#f8fafc; border:1.5px solid #e2e8f0; border-radius:12px;
		padding:13px 15px; cursor:pointer; color:#334155; transition:all .18s ease;
	}
	.wb-mode-card:hover { border-color:#93c5fd; background:#fff; }
	.wb-mode-card.is-selected { border-color:#2563eb; background:#eff6ff; color:#1e3a8a; box-shadow:0 4px 12px rgba(37,99,235,.10); }
	.wb-mode-card strong { display:flex; align-items:center; gap:8px; margin-bottom:4px; font-size:14px; }
	.wb-mode-card span { display:block; font-size:12px; line-height:1.45; opacity:.9; }
	.wb-mode-unsaved { color:#b45309; font-size:12px; font-weight:600; margin-top:10px; display:none; }

	.wb-quick-links { display:grid; grid-template-columns:repeat(5,minmax(0,1fr)); gap:10px; margin-bottom:16px; }
	.wb-quick-link {
		display:flex; align-items:center; gap:9px; padding:11px 13px; background:#fff; border:1px solid #e2e8f0;
		border-radius:11px; color:#0f172a; text-decoration:none; font-weight:700; font-size:12.5px;
		transition:all .15s ease;
	}
	.wb-quick-link:hover { color:#1d4ed8; border-color:#93c5fd; background:#f8fafc; text-decoration:none; transform:translateY(-1px); }
	.wb-quick-link i { width:28px; height:28px; border-radius:8px; background:#eff6ff; color:#2563eb; display:grid; place-items:center; flex-shrink:0; font-size:13px; }

	.wb-tabs-bar {
		background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:6px;
		display:flex; gap:6px; flex-wrap:wrap; margin-bottom:16px;
	}
	.wb-tabs-bar .tab {
		padding:9px 15px; border-radius:9px; background:transparent; color:#475569;
		border:none; font-weight:700; font-size:13px; cursor:pointer;
		display:inline-flex; align-items:center; gap:7px; transition:all .16s ease;
	}
	.wb-tabs-bar .tab:hover:not(.active) { background:#f1f5f9; color:#0f172a; }
	.wb-tabs-bar .tab.active { background:#1e3a8a; color:#fff; box-shadow:0 3px 10px rgba(30,58,138,.20); }
	.wb-tab-count { font-size:11px; padding:1px 6px; border-radius:999px; background:rgba(15,23,42,.08); }
	.wb-tabs-bar .tab.active .wb-tab-count { background:rgba(255,255,255,.22); color:#fff; }

	.wb-section { display:none; }
	.wb-section.active { display:block; }
	.wb-panel {
		background:#fff; border:1px solid #e2e8f0; border-radius:14px; padding:18px 20px; margin-bottom:16px;
		box-shadow:0 2px 8px rgba(15,23,42,.03);
	}
	.wb-panel-head {
		display:flex; align-items:center; justify-content:space-between; gap:10px; margin-bottom:14px;
		padding-bottom:10px; border-bottom:1px solid #f1f5f9;
	}
	.wb-panel-title { font-size:15px; font-weight:800; color:#0f172a; margin:0; display:flex; align-items:center; gap:8px; }
	.wb-panel-sub { font-size:12px; color:#64748b; margin:2px 0 0; }
	.wb-grid { display:grid; gap:14px; grid-template-columns:repeat(2, minmax(0, 1fr)); }
	.wb-field { min-width:0; }
	.wb-field.wb-span-2 { grid-column:1 / -1; }
	.wb-field label.lbl { display:block; font-weight:700; color:#1e293b; font-size:12.5px; margin-bottom:5px; }
	.wb-field .hint { color:#64748b; font-size:11.5px; margin-top:4px; line-height:1.4; }
	.wb-field input[type=text],
	.wb-field input[type=url],
	.wb-field input[type=email],
	.wb-field input[type=number],
	.wb-field textarea,
	.wb-field select {
		width:100%; border:1px solid #cbd5e1; border-radius:9px; padding:8px 11px;
		font-family:inherit; font-size:13px; background:#f8fafc; color:#0f172a; box-sizing:border-box;
		transition:border-color .15s ease, background .15s ease;
	}
	.wb-field input:focus, .wb-field textarea:focus, .wb-field select:focus {
		outline:none; border-color:#2563eb; background:#fff;
	}
	.wb-field textarea { min-height:74px; resize:vertical; }
	.wb-color-row { display:flex; align-items:center; gap:10px; }
	.wb-color-row input[type=color] { width:44px; height:36px; border:1px solid #cbd5e1; border-radius:8px; padding:2px; background:#fff; cursor:pointer; }
	.wb-color-row input[type=text] { flex:1; font-family:monospace; }
	.wb-image-row { display:flex; align-items:center; gap:12px; }
	.wb-image-preview {
		width:62px; height:62px; border:1px dashed #cbd5e1; border-radius:10px; display:flex;
		align-items:center; justify-content:center; background:#f8fafc; overflow:hidden; color:#94a3b8; font-size:11px; text-align:center; flex-shrink:0;
	}
	.wb-image-preview img { width:100%; height:100%; object-fit:contain; }
	.wb-switch { display:inline-flex; align-items:center; gap:8px; cursor:pointer; font-size:13px; font-weight:600; color:#1e293b; }
	.wb-switch input { width:17px; height:17px; accent-color:#2563eb; cursor:pointer; }

	/* Compact review cards grid */
	.wb-reviews-grid { display:grid; gap:12px; grid-template-columns:repeat(3,minmax(0,1fr)); }
	.wb-review-card { background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:12px; display:grid; gap:8px; }
	.wb-review-card h5 { margin:0; font-size:13px; font-weight:800; color:#0f172a; }

	/* Compact Social row */
	.wb-social-row {
		display:grid; grid-template-columns:auto 1fr; align-items:center; gap:10px;
		background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:9px 11px;
	}

	/* FAQ & Team editors */
	.wb-faqs-list, .wb-team-list { display:grid; gap:10px; margin-bottom:10px; }
	.wb-faq-row, .wb-team-row { background:#f8fafc; border:1px solid #dbe4ee; border-radius:11px; padding:12px; display:grid; gap:8px; }
	.wb-faq-head, .wb-team-head { display:flex; align-items:center; gap:8px; }
	.wb-faq-handle, .wb-team-handle { color:#94a3b8; cursor:grab; user-select:none; }
	.wb-faq-del, .wb-team-del { background:#fef2f2; color:#b91c1c; border:1px solid #fecaca; border-radius:6px; font-size:11px; padding:4px 9px; cursor:pointer; }
	.wb-team-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:9px; }
	.wb-team-grid .wide { grid-column:1 / -1; }
	.wb-team-photo { display:flex; align-items:center; gap:12px; }
	.wb-team-preview { width:56px; height:56px; border-radius:12px; border:1px solid #dbe4ee; background:#fff; overflow:hidden; display:grid; place-items:center; font-size:11px; color:#94a3b8; flex-shrink:0; }
	.wb-team-preview img { width:100%; height:100%; object-fit:cover; }

	.wb-actions {
		position:sticky; bottom:10px; z-index:40; background:#0f172a; color:#fff; border-radius:12px;
		padding:12px 18px; margin-top:18px; display:flex; justify-content:space-between; align-items:center;
		gap:12px; box-shadow:0 12px 30px rgba(15,23,42,.22); flex-wrap:wrap;
	}
	.wb-actions .left { color:#cbd5e1; font-size:12.5px; }
	.wb-toast {
		position:fixed; bottom:24px; right:24px; background:#0f172a; color:#fff; padding:12px 18px;
		border-radius:10px; opacity:0; transform:translateY(8px); transition:all .25s ease; z-index:9999; font-size:13.5px; font-weight:600;
	}
	.wb-toast.show { opacity:1; transform:translateY(0); }
	.wb-toast.error { background:#b91c1c; }

	@media (max-width: 960px) {
		.wb-grid, .wb-reviews-grid { grid-template-columns:1fr; }
		.wb-quick-links { grid-template-columns:repeat(2,minmax(0,1fr)); }
	}
	@media (max-width: 640px) {
		.wb-mode-cards, .wb-quick-links, .wb-team-grid { grid-template-columns:1fr; }
	}
	.wb-color-row { display:flex; align-items:center; gap:8px; }
	.wb-theme-presets { display:grid; grid-template-columns:repeat(auto-fit,minmax(160px,1fr)); gap:10px; margin-bottom:16px; }
	.wb-theme-card { border:1.5px solid #e2e8f0; border-radius:12px; padding:10px 12px; background:#fff; cursor:pointer; text-align:left; transition:border-color .15s, box-shadow .15s, transform .15s; display:flex; align-items:center; gap:10px; }
	.wb-theme-card:hover { border-color:#94a3b8; transform:translateY(-1px); box-shadow:0 4px 12px rgba(15,23,42,.08); }
	.wb-theme-card.is-active { border-color:#1e3a8a; box-shadow:0 0 0 3px rgba(30,58,138,.12); }
	.wb-theme-swatch { width:34px; height:34px; border-radius:9px; flex-shrink:0; border:1px solid rgba(15,23,42,.12); }
	.wb-theme-meta { min-width:0; }
	.wb-theme-name { font-size:12.5px; font-weight:700; color:#0f172a; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
	.wb-theme-hex { font-size:11px; color:#64748b; font-family:monospace; }
</style>

<?php
	$render_field = function($f, $span2 = false) {
		$key = $f['key']; $val = $f['value'];
		$modesAttr = !empty($f['modes']) ? ' data-site-modes="' . html_escape(implode(',', $f['modes'])) . '"' : '';
		$modeCls = !empty($f['modes']) ? ' wb-mode-field' : '';
		$spanCls = $span2 ? ' wb-span-2' : '';
		?>
		<div class="wb-field<?php echo $modeCls . $spanCls; ?>"<?php echo $key === 'storefront_mode' ? ' style="display:none"' : ''; ?><?php echo $modesAttr; ?>>
			<label class="lbl" for="f_<?php echo $key; ?>"><?php echo html_escape($f['label']); ?></label>
			<?php if ($f['type'] === 'color'): ?>
				<div class="wb-color-row">
					<input type="color" value="<?php echo html_escape(preg_match('/^#[0-9A-Fa-f]{6,8}$/',$val) ? substr($val,0,7) : '#000000'); ?>" data-bind="<?php echo $key; ?>" class="wb-color-picker">
					<input type="text" id="f_<?php echo $key; ?>" name="<?php echo $key; ?>" value="<?php echo html_escape($val); ?>" placeholder="#FACC15">
				</div>
			<?php elseif ($f['type'] === 'image'): ?>
				<div class="wb-image-row">
					<div class="wb-image-preview">
						<?php if ($val !== ''): ?>
							<img src="<?php echo html_escape(wb_image_abs_url($val)); ?>?v=<?php echo (int) (@filemtime(FCPATH . ltrim($val, '/')) ?: 0); ?>" alt="">
						<?php else: ?>
							No image
						<?php endif; ?>
					</div>
					<div style="flex:1;min-width:0;">
						<input type="file" id="f_<?php echo $key; ?>" name="<?php echo $key; ?>" accept="<?php echo !empty($f['accept']) ? html_escape($f['accept']) : 'image/*'; ?>" class="wb-image-input">
						<?php if ($val !== ''): ?>
							<div class="hint" style="word-break:break-all;">Saved: <code><?php echo html_escape(basename($val)); ?></code></div>
						<?php endif; ?>
					</div>
				</div>
			<?php elseif ($f['type'] === 'textarea'): ?>
				<textarea id="f_<?php echo $key; ?>" name="<?php echo $key; ?>"><?php echo html_escape($val); ?></textarea>
			<?php elseif ($f['type'] === 'faqs'): ?>
				<input type="hidden" id="f_<?php echo $key; ?>" name="<?php echo $key; ?>" value="<?php echo html_escape($val); ?>">
				<div class="wb-faqs" data-bind="<?php echo $key; ?>">
					<div class="wb-faqs-list"></div>
					<button type="button" class="btn btn-sm btn-primary wb-faq-add"><i class="fas fa-plus"></i> Add FAQ</button>
				</div>
			<?php elseif ($f['type'] === 'team'): ?>
				<input type="hidden" id="f_<?php echo $key; ?>" name="<?php echo $key; ?>" value="<?php echo html_escape($val); ?>">
				<div class="wb-team" data-bind="<?php echo $key; ?>">
					<div class="wb-team-list"></div>
					<button type="button" class="btn btn-sm btn-primary wb-team-add"><i class="fas fa-user-plus"></i> Add Team Member</button>
				</div>
			<?php elseif ($f['type'] === 'switch'): ?>
				<label class="wb-switch"><input type="hidden" name="<?php echo $key; ?>" value="0">
					<input type="checkbox" name="<?php echo $key; ?>" value="1" <?php echo ((string)$val === '1' || $val === 1 || $val === true) ? 'checked' : ''; ?>> Enabled
				</label>
			<?php elseif ($f['type'] === 'select'): ?>
				<select id="f_<?php echo $key; ?>" name="<?php echo $key; ?>">
					<?php foreach ((isset($f['options']) && is_array($f['options'])) ? $f['options'] : array() as $ov => $ol): ?>
						<option value="<?php echo html_escape($ov); ?>" <?php echo ((string)$val === (string)$ov) ? 'selected' : ''; ?>><?php echo html_escape($ol); ?></option>
					<?php endforeach; ?>
				</select>
			<?php elseif ($f['type'] === 'number'): ?>
				<input type="number" step="any" id="f_<?php echo $key; ?>" name="<?php echo $key; ?>" value="<?php echo html_escape($val); ?>">
			<?php elseif ($f['type'] === 'url'): ?>
				<input type="url" id="f_<?php echo $key; ?>" name="<?php echo $key; ?>" value="<?php echo html_escape($val); ?>" placeholder="https://...">
			<?php elseif ($f['type'] === 'email'): ?>
				<input type="email" id="f_<?php echo $key; ?>" name="<?php echo $key; ?>" value="<?php echo html_escape($val); ?>">
			<?php else: ?>
				<input type="text" id="f_<?php echo $key; ?>" name="<?php echo $key; ?>" value="<?php echo html_escape($val); ?>">
			<?php endif; ?>
			<?php if (!empty($f['help'])): ?>
				<div class="hint"><?php echo html_escape($f['help']); ?></div>
			<?php endif; ?>
		</div>
		<?php
	};

	// Helper to index group fields by key for clean structured panel rendering
	$index_group = function($fields) {
		$m = array();
		foreach ($fields as $f) { $m[$f['key']] = $f; }
		return $m;
	};
?>

<section class="edu_admin_content">
<div class="edu_admin_right sectionHolder edu_main_wrapper">
	<div class="edu_dashboard_wrapper wb-wrap">

		<div class="wb-hero">
			<div>
				<h2><i class="fas fa-paint-brush"></i> Website Builder</h2>
				<p class="lead">Simplified editor tailored to your website mode. Switch between Basic Institute Site and E-Commerce Course Store without losing saved content.</p>
			</div>
			<div class="wb-hero-actions">
				<span class="wb-mode-pill" id="wbActiveModeBadge"><span class="dot"></span> <span><?php echo $cur_mode === 'commerce' ? 'E-Commerce Mode' : 'Basic Institute Site'; ?></span></span>
				<a class="btn btn-light btn-sm" href="<?php echo wb_get('storefront_public_url', '#'); ?>" target="_blank" rel="noopener">
					<i class="fas fa-external-link-alt mr-1"></i> Open Website
				</a>
			</div>
		</div>

		<div class="wb-setup" id="wbSetup">
			<div class="wb-setup-top">
				<div>
					<h3>Website Mode</h3>
					<p>Only fields supported by the selected website type are displayed below.</p>
				</div>
			</div>
			<div class="wb-mode-cards" role="group" aria-label="Website type">
				<button type="button" class="wb-mode-card" data-select-site-mode="standard">
					<strong><i class="fas fa-university"></i> Non-Ecommerce (Basic Institute Site)</strong>
					<span>Institute profile, banners &amp; achievers, stats bar, About, FAQs, Google &amp; manual reviews, popup, contact enquiries &amp; social links.</span>
				</button>
				<button type="button" class="wb-mode-card" data-select-site-mode="commerce">
					<strong><i class="fas fa-shopping-bag"></i> E-Commerce (Course-Selling Website)</strong>
					<span>Includes everything above plus course catalog, hero CTAs, offers, benefits strip, team showcase, checkout, delivery &amp; invoicing settings.</span>
				</button>
			</div>
			<div class="wb-mode-unsaved" id="wbModeUnsaved"><i class="fas fa-info-circle"></i> Click "Save changes" below to apply the website mode switch.</div>
		</div>

		<div class="wb-quick-links" aria-label="Quick shortcuts">
			<a class="wb-quick-link" href="<?php echo base_url('admin/home-gallery'); ?>"><i class="fas fa-images"></i><span>Banners &amp; Achievers</span></a>
			<a class="wb-quick-link" href="<?php echo base_url('admin/website-enquiries'); ?>"><i class="fas fa-inbox"></i><span>Website Enquiries</span></a>
			<a class="wb-quick-link" href="<?php echo base_url('admin/blog-posts'); ?>"><i class="fas fa-newspaper"></i><span>Blog Posts</span></a>
			<a class="wb-quick-link" data-site-modes="commerce" href="<?php echo base_url('admin/course-manage'); ?>"><i class="fas fa-graduation-cap"></i><span>Manage Courses</span></a>
			<a class="wb-quick-link" data-site-modes="commerce" href="<?php echo base_url('admin/super-profile'); ?>"><i class="fas fa-id-card"></i><span>Super Profile</span></a>
		</div>

		<div class="wb-tabs-bar" id="wbTabs">
			<?php $idx = 0; foreach ($groups as $g => $fields): $isFirst = ($idx++ === 0); ?>
				<?php $modeAttr = in_array($g, $commerce_only_groups, true) ? ' data-site-modes="commerce"' : ''; ?>
				<button type="button" class="tab<?php echo $isFirst ? ' active' : ''; ?>"<?php echo $modeAttr; ?> data-target="wb-grp-<?php echo md5($g); ?>">
					<i class="fas <?php echo isset($group_icons[$g]) ? $group_icons[$g] : 'fa-sliders-h'; ?>"></i>
					<span><?php echo html_escape($g); ?></span>
				</button>
			<?php endforeach; ?>
		</div>

		<form id="wbForm" enctype="multipart/form-data" onsubmit="return false;">
			<input type="hidden" name="<?php echo $this->security->get_csrf_token_name(); ?>" value="<?php echo $this->security->get_csrf_hash(); ?>">
			<input type="hidden" name="commerce_unlock_password" id="commerceUnlockPassword" value="">

			<?php $idx = 0; foreach ($groups as $g => $fields): $isFirst = ($idx++ === 0); $fm = $index_group($fields); ?>
				<?php $modeAttr = in_array($g, $commerce_only_groups, true) ? ' data-site-modes="commerce"' : ''; ?>
				<section id="wb-grp-<?php echo md5($g); ?>" class="wb-section<?php echo $isFirst ? ' active' : ''; ?>"<?php echo $modeAttr; ?>>

					<?php if ($g === 'Brand & Setup'): ?>
						<?php if (isset($fm['storefront_mode'])) $render_field($fm['storefront_mode']); ?>
						<div class="wb-panel">
							<div class="wb-panel-head">
								<div><h4 class="wb-panel-title"><i class="fas fa-globe text-primary"></i> Domain &amp; Portal Links</h4><p class="wb-panel-sub">Public domain and student learning portal links used across both site modes.</p></div>
							</div>
							<div class="wb-grid">
								<?php foreach (array('storefront_public_url','storefront_lms_portal_url') as $k) if (isset($fm[$k])) $render_field($fm[$k]); ?>
							</div>
						</div>
						<div class="wb-panel">
							<div class="wb-panel-head">
								<div><h4 class="wb-panel-title"><i class="fas fa-signature text-primary"></i> Institute Identity &amp; Logos</h4><p class="wb-panel-sub">Displayed in navbar, browser tab, social previews, and SEO meta tags.</p></div>
							</div>
							<div class="wb-grid">
								<?php foreach (array('brand_name','brand_tagline','brand_logo','brand_favicon','brand_og_image') as $k) if (isset($fm[$k])) $render_field($fm[$k], $k === 'brand_og_image'); ?>
							</div>
						</div>
						<div class="wb-panel">
							<div class="wb-panel-head">
								<div>
									<h4 class="wb-panel-title"><i class="fas fa-palette text-primary"></i> Storefront Color Theme (Live — No Rebuild)</h4>
									<p class="wb-panel-sub">Pick a one-click theme preset or customize individual colors below. Save Changes to update your public storefront immediately.</p>
								</div>
							</div>
							<div class="wb-theme-presets" id="wbThemePresets"></div>
							<div class="wb-grid">
								<?php foreach (array('color_brand','color_brand_hover','color_brand_grad_to','color_brand_glow','color_accent','color_dark_bg','color_light_bg','color_star') as $k) if (isset($fm[$k])) $render_field($fm[$k]); ?>
							</div>
						</div>
						<div class="wb-panel" style="background:#ecfeff;border-color:#a5f3fc;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
							<div>
								<h4 class="wb-panel-title" style="color:#0e7490;"><i class="fas fa-magic"></i> Quick Start Defaults</h4>
								<p class="wb-panel-sub" style="color:#155e75;">Fill blank fields with clean default brand colors, FAQs, and copy without overwriting existing content.</p>
							</div>
							<button type="button" class="btn btn-info btn-sm" id="wb-seed-btn"><i class="fas fa-magic mr-1"></i> Seed Blank Defaults</button>
						</div>

					<?php elseif ($g === 'Home & Sections'): ?>
						<div class="wb-panel wb-mode-field" data-site-modes="commerce">
							<div class="wb-panel-head">
								<div><h4 class="wb-panel-title"><i class="fas fa-bullhorn text-primary"></i> Hero CTAs &amp; Offers (E-Commerce)</h4></div>
							</div>
							<div class="wb-grid">
								<?php foreach (array('hero_cta_primary_enabled','hero_cta_secondary_enabled','hero_cta_primary_label','hero_cta_primary_href','hero_cta_secondary_label','hero_cta_secondary_href','home_offers_title','home_offers_subtitle') as $k) if (isset($fm[$k])) $render_field($fm[$k], $k === 'home_offers_subtitle'); ?>
							</div>
						</div>

						<div class="wb-panel">
							<div class="wb-panel-head">
								<div><h4 class="wb-panel-title"><i class="fas fa-trophy text-primary"></i> Achievements Counter &amp; Gallery Headings</h4><p class="wb-panel-sub">Set any counter value to 0 to hide it. Upload banner, achievers &amp; gallery photos from Quick Shortcuts above.</p></div>
							</div>
							<div class="wb-grid">
								<?php foreach (array('achievements_val_toppers','achievements_label_toppers','achievements_val_students','achievements_label_students','achievements_val_years','achievements_label_years','home_achievers_heading','home_achievers_subheading','home_gallery_heading','home_gallery_subheading') as $k) if (isset($fm[$k])) $render_field($fm[$k], in_array($k, array('home_achievers_subheading','home_gallery_subheading'), true)); ?>
							</div>
						</div>

						<div class="wb-panel wb-mode-field" data-site-modes="commerce">
							<div class="wb-panel-head">
								<div><h4 class="wb-panel-title"><i class="fas fa-check-double text-primary"></i> Benefits Strip (E-Commerce)</h4></div>
							</div>
							<div class="wb-grid">
								<?php foreach (array('home_features_enabled','home_features_heading','home_feature_1_title','home_feature_1_icon','home_feature_2_title','home_feature_2_icon','home_feature_3_title','home_feature_3_icon','home_feature_4_title','home_feature_4_icon','home_feature_5_title','home_feature_5_icon','home_feature_6_title','home_feature_6_icon') as $k) if (isset($fm[$k])) $render_field($fm[$k]); ?>
							</div>
						</div>

						<div class="wb-panel">
							<div class="wb-panel-head">
								<div><h4 class="wb-panel-title"><i class="fas fa-info-circle text-primary"></i> About Us Section</h4></div>
							</div>
							<div class="wb-grid">
								<?php foreach (array('home_about_enabled','home_about_heading','home_about_body','home_about_image') as $k) if (isset($fm[$k])) $render_field($fm[$k], $k === 'home_about_body'); ?>
							</div>
						</div>

						<div class="wb-panel wb-mode-field" data-site-modes="commerce">
							<div class="wb-panel-head">
								<div><h4 class="wb-panel-title"><i class="fas fa-envelope-open-text text-primary"></i> Home Enquiry Section (E-Commerce)</h4></div>
							</div>
							<div class="wb-grid">
								<?php foreach (array('home_contact_enabled','home_contact_heading','home_contact_subheading','home_contact_image') as $k) if (isset($fm[$k])) $render_field($fm[$k], $k === 'home_contact_subheading'); ?>
							</div>
						</div>

						<div class="wb-panel">
							<div class="wb-panel-head">
								<div><h4 class="wb-panel-title"><i class="fas fa-question-circle text-primary"></i> Frequently Asked Questions</h4></div>
							</div>
							<div class="wb-grid">
								<?php foreach (array('home_faq_heading','home_faq_subheading','home_faqs_json') as $k) if (isset($fm[$k])) $render_field($fm[$k], $k !== 'home_faq_heading'); ?>
							</div>
						</div>

					<?php elseif ($g === 'Reviews & Popup'): ?>
						<div class="wb-panel">
							<div class="wb-panel-head">
								<div><h4 class="wb-panel-title"><i class="fas fa-window-restore text-primary"></i> Announcement Popup Modal</h4></div>
							</div>
							<div class="wb-grid">
								<?php foreach (array('popup_enabled','popup_once_per_session','popup_title','popup_image','popup_body','popup_cta_label','popup_cta_href') as $k) if (isset($fm[$k])) $render_field($fm[$k], $k === 'popup_body'); ?>
							</div>
						</div>

						<div class="wb-panel">
							<div class="wb-panel-head">
								<div><h4 class="wb-panel-title"><i class="fab fa-google text-primary"></i> Google Reviews Integration</h4><p class="wb-panel-sub">Use either a free <strong>Featurable Widget ID</strong> OR your <strong>Google Places API Key + Place ID</strong>. Click <strong>Save Changes</strong> first, then <strong>Refresh Cache</strong> to pull new reviews.</p></div>
								<button type="button" class="btn btn-warning btn-sm" id="wb-refresh-google-btn"><i class="fas fa-sync-alt mr-1"></i> Refresh Cache</button>
							</div>
							<div class="wb-grid">
								<?php foreach (array('google_reviews_enabled','featurable_widget_id','google_places_api_key','google_place_id','google_reviews_min_stars','google_reviews_heading','contact_google_reviews_url','google_reviews_subheading') as $k) if (isset($fm[$k])) $render_field($fm[$k], $k === 'google_reviews_subheading'); ?>
							</div>
							<?php
								$this->load->helper('google_reviews');
								$gr_cached = function_exists('google_reviews_cache_read') ? google_reviews_cache_read() : null;
								$gr_count = (is_array($gr_cached) && isset($gr_cached['reviews']) && is_array($gr_cached['reviews'])) ? count($gr_cached['reviews']) : 0;
								$gr_at = (is_array($gr_cached) && !empty($gr_cached['cached_at'])) ? $gr_cached['cached_at'] : 'Never';
							?>
							<div class="hint" id="wb-google-cache-status" style="margin-top:10px;">
								Current cache: <strong><?php echo (int) $gr_count; ?> review(s)</strong> · Last refreshed: <strong><?php echo html_escape($gr_at); ?></strong>
							</div>
						</div>

						<div class="wb-panel">
							<div class="wb-panel-head">
								<div><h4 class="wb-panel-title"><i class="fas fa-quote-left text-primary"></i> Student Testimonials (Manual Fallback / Featured)</h4></div>
							</div>
							<div class="wb-reviews-grid">
								<?php for ($ri = 1; $ri <= 3; $ri++): ?>
									<div class="wb-review-card">
										<h5>Review #<?php echo $ri; ?></h5>
										<?php foreach (array("manual_review_{$ri}_name", "manual_review_{$ri}_role", "manual_review_{$ri}_rating", "manual_review_{$ri}_text") as $rk) if (isset($fm[$rk])) $render_field($fm[$rk]); ?>
									</div>
								<?php endfor; ?>
							</div>
						</div>

					<?php elseif ($g === 'Contact & Footer'): ?>
						<div class="wb-panel">
							<div class="wb-panel-head">
								<div><h4 class="wb-panel-title"><i class="fas fa-phone-alt text-primary"></i> Contact Information</h4></div>
							</div>
							<div class="wb-grid">
								<?php foreach (array('contact_phone','contact_email','contact_whatsapp','contact_map_url','contact_address') as $k) if (isset($fm[$k])) $render_field($fm[$k], $k === 'contact_address'); ?>
							</div>
						</div>

						<div class="wb-panel">
							<div class="wb-panel-head">
								<div><h4 class="wb-panel-title"><i class="fas fa-share-alt text-primary"></i> Social Channels</h4><p class="wb-panel-sub">Footer shows icons only for channels that are both enabled and have a URL.</p></div>
							</div>
							<div class="wb-grid">
								<?php
									$socials = array(
										array('social_youtube_enabled','social_youtube','YouTube'),
										array('social_instagram_enabled','social_instagram','Instagram'),
										array('social_facebook_enabled','social_facebook','Facebook'),
										array('social_linkedin_enabled','social_linkedin','LinkedIn'),
										array('social_telegram_enabled','social_telegram','Telegram'),
										array('social_whatsapp_chan_enabled','social_whatsapp_chan','WhatsApp Channel'),
									);
									foreach ($socials as $soc):
										$sw = isset($fm[$soc[0]]) ? $fm[$soc[0]] : null;
										$ur = isset($fm[$soc[1]]) ? $fm[$soc[1]] : null;
										if (!$sw || !$ur) continue;
								?>
									<div class="wb-social-row wb-field">
										<label class="wb-switch" title="Show <?php echo html_escape($soc[2]); ?>">
											<input type="hidden" name="<?php echo $sw['key']; ?>" value="0">
											<input type="checkbox" name="<?php echo $sw['key']; ?>" value="1" <?php echo ((string)$sw['value'] === '1') ? 'checked' : ''; ?>>
											<span><?php echo html_escape($soc[2]); ?></span>
										</label>
										<input type="url" id="f_<?php echo $ur['key']; ?>" name="<?php echo $ur['key']; ?>" value="<?php echo html_escape($ur['value']); ?>" placeholder="https://...">
									</div>
								<?php endforeach; ?>
							</div>
						</div>

						<div class="wb-panel wb-mode-field" data-site-modes="commerce">
							<div class="wb-panel-head">
								<div><h4 class="wb-panel-title"><i class="fas fa-mobile-alt text-primary"></i> Student App Download Links (E-Commerce)</h4></div>
							</div>
							<div class="wb-grid">
								<?php foreach (array('social_playstore','social_appstore','social_laptop_app') as $k) if (isset($fm[$k])) $render_field($fm[$k], $k === 'social_laptop_app'); ?>
							</div>
						</div>

						<div class="wb-panel">
							<div class="wb-panel-head">
								<div><h4 class="wb-panel-title"><i class="fas fa-align-left text-primary"></i> Footer Content</h4></div>
							</div>
							<div class="wb-grid">
								<?php foreach (array('footer_about','footer_copyright') as $k) if (isset($fm[$k])) $render_field($fm[$k]); ?>
							</div>
						</div>

					<?php elseif ($g === 'Pages'): ?>
						<div class="wb-panel">
							<div class="wb-panel-head">
								<div>
									<h4 class="wb-panel-title"><i class="fas fa-info-circle text-primary"></i> About Us Page</h4>
									<p class="wb-panel-sub">Content for the dedicated /about page — separate from the Home page About Us section.</p>
								</div>
							</div>
							<div class="wb-grid">
								<?php foreach (array('page_about_badge','page_about_heading','page_about_story_heading','page_about_subheading','page_about_content','page_about_image','page_about_mission_title','page_about_vision_title','page_about_mission_content','page_about_vision_content') as $k) if (isset($fm[$k])) $render_field($fm[$k], in_array($k, array('page_about_subheading','page_about_content','page_about_mission_content','page_about_vision_content'), true)); ?>
							</div>
						</div>

						<div class="wb-panel">
							<div class="wb-panel-head">
								<div>
									<h4 class="wb-panel-title"><i class="fas fa-headset text-primary"></i> Contact Us Page</h4>
									<p class="wb-panel-sub">Headings and office hours shown on the /contact page (phone, email, WhatsApp &amp; address are in Contact &amp; Footer).</p>
								</div>
							</div>
							<div class="wb-grid">
								<?php foreach (array('page_contact_badge','page_contact_heading','page_contact_hours','page_contact_visit_heading','page_contact_subheading') as $k) if (isset($fm[$k])) $render_field($fm[$k], $k === 'page_contact_subheading'); ?>
							</div>
						</div>

						<div class="wb-panel">
							<div class="wb-panel-head">
								<div><h4 class="wb-panel-title"><i class="fas fa-user-shield text-primary"></i> Privacy Policy Page</h4></div>
							</div>
							<div class="wb-grid">
								<?php foreach (array('page_privacy_title','page_privacy_updated','page_privacy_content') as $k) if (isset($fm[$k])) $render_field($fm[$k], $k === 'page_privacy_content'); ?>
							</div>
						</div>

						<div class="wb-panel">
							<div class="wb-panel-head">
								<div><h4 class="wb-panel-title"><i class="fas fa-file-contract text-primary"></i> Terms &amp; Conditions Page</h4></div>
							</div>
							<div class="wb-grid">
								<?php foreach (array('page_terms_title','page_terms_updated','page_terms_content') as $k) if (isset($fm[$k])) $render_field($fm[$k], $k === 'page_terms_content'); ?>
							</div>
						</div>

						<div class="wb-panel">
							<div class="wb-panel-head">
								<div><h4 class="wb-panel-title"><i class="fas fa-undo-alt text-primary"></i> Refund &amp; Cancellation Policy Page</h4></div>
							</div>
							<div class="wb-grid">
								<?php foreach (array('page_refund_title','page_refund_updated','page_refund_content') as $k) if (isset($fm[$k])) $render_field($fm[$k], $k === 'page_refund_content'); ?>
							</div>
						</div>

					<?php else: ?>
						<div class="wb-panel">
							<div class="wb-panel-head">
								<div><h4 class="wb-panel-title"><?php echo html_escape($g); ?></h4></div>
							</div>
							<div class="wb-grid">
								<?php foreach ($fields as $f) $render_field($f, in_array($f['type'], array('textarea','team','faqs'), true)); ?>
							</div>
						</div>
					<?php endif; ?>

					<?php if ($g === 'SEO & Tracking'): ?>
						<?php
							$this->load->helper('seo');
							$seo_root = seo_storefront_root();
							$lms_root = rtrim(base_url(), '/');
							$seo_links = array(
								array('label' => 'Sitemap Index',    'public' => $seo_root . '/sitemap.xml',     'lms' => $lms_root . '/sitemap.xml'),
								array('label' => 'Sitemap · Pages',  'public' => $seo_root . '/sitemap-pages.xml', 'lms' => $lms_root . '/sitemap-pages.xml'),
								array('label' => 'robots.txt',       'public' => $seo_root . '/robots.txt',      'lms' => $lms_root . '/robots.txt'),
							);
						?>
						<div class="wb-panel" style="background:#eef2ff;border-color:#c7d2fe;">
							<div class="wb-panel-head" style="border-bottom-color:#c7d2fe;">
								<div><h4 class="wb-panel-title" style="color:#3730a3;"><i class="fas fa-sitemap"></i> Generated Sitemaps &amp; Robots</h4></div>
							</div>
							<div class="wb-grid">
								<?php foreach ($seo_links as $lnk): ?>
									<div style="background:#fff;border:1px solid #c7d2fe;border-radius:10px;padding:10px 12px;display:flex;align-items:center;justify-content:space-between;gap:10px;">
										<div style="min-width:0;">
											<div style="font-weight:700;color:#1e1b4b;font-size:12.5px;"><?php echo html_escape($lnk['label']); ?></div>
											<div style="font-family:monospace;font-size:11px;color:#475569;word-break:break-all;"><?php echo html_escape($lnk['public']); ?></div>
										</div>
										<div style="display:flex;gap:6px;flex-shrink:0;">
											<a href="<?php echo html_escape($lnk['lms']); ?>" target="_blank" rel="noopener" class="btn btn-xs btn-outline-primary"><i class="fas fa-external-link-alt"></i></a>
											<button type="button" class="btn btn-xs btn-outline-secondary wb-seo-copy" data-copy="<?php echo html_escape($lnk['public']); ?>"><i class="far fa-copy"></i></button>
										</div>
									</div>
								<?php endforeach; ?>
							</div>
						</div>
					<?php endif; ?>

				</section>
			<?php endforeach; ?>

			<div class="wb-actions" id="wb-builder-actions">
				<div class="left"><i class="fas fa-check-circle text-success mr-1"></i> Saves immediately to your active website API.</div>
				<button type="button" class="btn btn-primary px-4 font-weight-bold" id="wb-save-btn">
					<i class="fas fa-save mr-1"></i> Save Changes
				</button>
			</div>
		</form>
	</div>
</div>
</section>

<div class="wb-toast" id="wbToast"></div>

<script>
(function () {
	function $(s, root) { return (root || document).querySelector(s); }
	function $$(s, root) { return Array.from((root || document).querySelectorAll(s)); }

	$$('#wbTabs .tab').forEach(function (btn) {
		btn.addEventListener('click', function () {
			$$('#wbTabs .tab').forEach(function (b) { b.classList.remove('active'); });
			$$('.wb-section').forEach(function (s) { s.classList.remove('active'); });
			btn.classList.add('active');
			var sec = document.getElementById(btn.getAttribute('data-target'));
			if (sec) sec.classList.add('active');
		});
	});

	function syncStorefrontModeFields() {
		var mode = document.getElementById('f_storefront_mode');
		if (!mode) return;
		$$('[data-site-modes]').forEach(function (item) {
			var allowed = (item.getAttribute('data-site-modes') || '').split(',');
			var visible = allowed.indexOf(mode.value) !== -1;
			item.hidden = !visible;
			item.style.display = visible ? '' : 'none';
			if (item.classList.contains('wb-mode-field')) {
				item.querySelectorAll('input, select, textarea').forEach(function (input) { input.disabled = !visible; });
			}
		});
		var pill = document.getElementById('wbActiveModeBadge');
		if (pill) {
			var sp = pill.querySelector('span:last-child');
			if (sp) sp.textContent = mode.value === 'commerce' ? 'E-Commerce Mode' : 'Basic Institute Site';
		}
		var active = $('#wbTabs .tab.active');
		if (active && active.hidden) {
			var firstTab = $('#wbTabs .tab:not([hidden])');
			if (firstTab) firstTab.click();
		}
		$$('[data-select-site-mode]').forEach(function (card) {
			card.classList.toggle('is-selected', card.getAttribute('data-select-site-mode') === mode.value);
		});
	}

	var storefrontMode = document.getElementById('f_storefront_mode');
	var savedStorefrontMode = storefrontMode ? storefrontMode.value : 'commerce';
	var unlockPassword = document.getElementById('commerceUnlockPassword');
	if (storefrontMode) storefrontMode.addEventListener('change', function () {
		if (storefrontMode.value === 'commerce' && savedStorefrontMode !== 'commerce' && unlockPassword && !unlockPassword.value) {
			var password = window.prompt('Enter the owner password to enable ecommerce features:');
			if (!password) {
				storefrontMode.value = 'standard';
				toast('Ecommerce was not enabled.', true);
			} else {
				unlockPassword.value = password;
			}
		}
		syncStorefrontModeFields();
	});
	$$('[data-select-site-mode]').forEach(function (card) {
		card.addEventListener('click', function () {
			if (!storefrontMode) return;
			storefrontMode.value = card.getAttribute('data-select-site-mode');
			storefrontMode.dispatchEvent(new Event('change'));
			var note = document.getElementById('wbModeUnsaved');
			if (note) note.style.display = 'block';
		});
	});
	syncStorefrontModeFields();

	$$('.wb-color-picker').forEach(function (cp) {
		var hex = $('#f_' + cp.getAttribute('data-bind'));
		if (!hex) return;
		cp.addEventListener('input', function () { hex.value = cp.value.toUpperCase(); });
		hex.addEventListener('input', function () {
			var v = (hex.value || '').trim();
			if (/^#[0-9A-Fa-f]{6}$/.test(v)) cp.value = v;
		});
	});

	// --- One-click Storefront Color Theme Presets (live via /api/v1/site/settings) ---
	var wbPresets = [
		{ name: 'Royal Blue',    brand: '#1d4ed8', hover: '#1e40af', grad: '#3b82f6', glow: 'rgba(29,78,216,0.35)',  accent: '#0ea5e9', dark: '#0b1b3a', light: '#f8fafc', star: '#f59e0b' },
		{ name: 'Crimson Red',   brand: '#991b1b', hover: '#7f1d1d', grad: '#dc2626', glow: 'rgba(153,27,27,0.35)',  accent: '#ef4444', dark: '#2b0404', light: '#fff7f7', star: '#f59e0b' },
		{ name: 'Deep Purple',   brand: '#390979', hover: '#2e0663', grad: '#7c3aed', glow: 'rgba(57,9,121,0.35)',   accent: '#a855f7', dark: '#1e0342', light: '#faf5ff', star: '#f59e0b' },
		{ name: 'Emerald Green', brand: '#047857', hover: '#065f46', grad: '#10b981', glow: 'rgba(4,120,87,0.35)',   accent: '#14b8a6', dark: '#022c22', light: '#f0fdf4', star: '#f59e0b' },
		{ name: 'Sunset Amber',  brand: '#d97706', hover: '#b45309', grad: '#f59e0b', glow: 'rgba(217,119,6,0.35)',  accent: '#facc15', dark: '#1c1204', light: '#fffbeb', star: '#f59e0b' },
		{ name: 'Midnight Slate',brand: '#0f172a', hover: '#1e293b', grad: '#334155', glow: 'rgba(15,23,42,0.35)',   accent: '#38bdf8', dark: '#020617', light: '#f8fafc', star: '#f59e0b' }
	];
	var presetWrap = document.getElementById('wbThemePresets');
	function setColorVal(key, val) {
		var txt = document.getElementById('f_' + key);
		if (txt) { txt.value = val; txt.dispatchEvent(new Event('input', { bubbles: true })); }
		var pk = document.querySelector('.wb-color-picker[data-bind="' + key + '"]');
		if (pk && /^#[0-9A-Fa-f]{6}/.test(val)) pk.value = val.slice(0, 7);
	}
	function refreshActivePreset() {
		if (!presetWrap) return;
		var cur = ((document.getElementById('f_color_brand') || {}).value || '').trim().toLowerCase();
		$$('.wb-theme-card', presetWrap).forEach(function (card) {
			card.classList.toggle('is-active', card.getAttribute('data-brand') === cur);
		});
	}
	if (presetWrap) {
		wbPresets.forEach(function (p) {
			var btn = document.createElement('button');
			btn.type = 'button';
			btn.className = 'wb-theme-card';
			btn.setAttribute('data-brand', p.brand.toLowerCase());
			btn.innerHTML =
				'<span class="wb-theme-swatch" style="background:linear-gradient(135deg,' + p.brand + ' 0%,' + p.grad + ' 100%)"></span>' +
				'<span class="wb-theme-meta"><div class="wb-theme-name">' + p.name + '</div><div class="wb-theme-hex">' + p.brand.toUpperCase() + '</div></span>';
			btn.addEventListener('click', function () {
				setColorVal('color_brand', p.brand);
				setColorVal('color_brand_hover', p.hover);
				setColorVal('color_brand_grad_to', p.grad);
				setColorVal('color_brand_glow', p.glow);
				setColorVal('color_accent', p.accent);
				setColorVal('color_dark_bg', p.dark);
				setColorVal('color_light_bg', p.light);
				setColorVal('color_star', p.star);
				refreshActivePreset();
				toast('Applied "' + p.name + '" preset — click Save Changes to publish live.');
			});
			presetWrap.appendChild(btn);
		});
		refreshActivePreset();
		var brandInput = document.getElementById('f_color_brand');
		if (brandInput) brandInput.addEventListener('input', refreshActivePreset);
	}

	$$('.wb-image-input').forEach(function (inp) {
		inp.addEventListener('change', function () {
			var f = inp.files && inp.files[0];
			var prev = inp.closest('.wb-image-row').querySelector('.wb-image-preview');
			if (!f || !prev) return;
			prev.innerHTML = '<img src="' + URL.createObjectURL(f) + '" alt="">';
		});
	});

	function escAttr(s) {
		return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
			return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[c];
		});
	}
	function faqRowHtml(item) {
		return '<div class="wb-faq-row" draggable="true">' +
			'<div class="wb-faq-head"><span class="wb-faq-handle" title="Drag">&#x2630;</span>' +
			'<input type="text" class="wb-faq-q form-control" placeholder="Question" value="' + escAttr(item.question) + '">' +
			'<button type="button" class="wb-faq-del">Remove</button></div>' +
			'<textarea class="wb-faq-a form-control" placeholder="Answer...">' + escAttr(item.answer) + '</textarea></div>';
	}
	function faqSerialize(widget) {
		var out = [];
		widget.querySelectorAll('.wb-faq-row').forEach(function (row) {
			var q = (row.querySelector('.wb-faq-q').value || '').trim();
			var a = (row.querySelector('.wb-faq-a').value || '').trim();
			if (q !== '' || a !== '') out.push({ question: q, answer: a });
		});
		var hidden = document.getElementById('f_' + widget.getAttribute('data-bind'));
		if (hidden) hidden.value = JSON.stringify(out);
	}
	function faqAttachRow(widget, row) {
		row.querySelector('.wb-faq-del').addEventListener('click', function () { row.remove(); faqSerialize(widget); });
		row.querySelector('.wb-faq-q').addEventListener('input', function () { faqSerialize(widget); });
		row.querySelector('.wb-faq-a').addEventListener('input', function () { faqSerialize(widget); });
		row.addEventListener('dragstart', function (e) { row.classList.add('wb-faq-dragging'); e.dataTransfer.effectAllowed = 'move'; });
		row.addEventListener('dragend', function () { row.classList.remove('wb-faq-dragging'); faqSerialize(widget); });
	}
	$$('.wb-faqs').forEach(function (widget) {
		var hidden = document.getElementById('f_' + widget.getAttribute('data-bind'));
		var list = widget.querySelector('.wb-faqs-list');
		var initial = [];
		try { var raw = (hidden && hidden.value) ? JSON.parse(hidden.value) : []; if (Array.isArray(raw)) initial = raw; } catch (e) {}
		if (!initial.length) initial = [{ question: '', answer: '' }];
		initial.forEach(function (it) {
			var tmp = document.createElement('div'); tmp.innerHTML = faqRowHtml({ question: it.question || '', answer: it.answer || '' });
			var row = tmp.firstChild; list.appendChild(row); faqAttachRow(widget, row);
		});
		widget.querySelector('.wb-faq-add').addEventListener('click', function () {
			var tmp = document.createElement('div'); tmp.innerHTML = faqRowHtml({ question: '', answer: '' });
			var row = tmp.firstChild; list.appendChild(row); faqAttachRow(widget, row);
			row.querySelector('.wb-faq-q').focus(); faqSerialize(widget);
		});
		list.addEventListener('dragover', function (e) {
			e.preventDefault(); var dragging = list.querySelector('.wb-faq-dragging'); if (!dragging) return;
			var siblings = Array.from(list.querySelectorAll('.wb-faq-row:not(.wb-faq-dragging)'));
			var after = siblings.find(function (s) { var b = s.getBoundingClientRect(); return e.clientY < b.top + b.height / 2; });
			if (after) list.insertBefore(dragging, after); else list.appendChild(dragging);
		});
		faqSerialize(widget);
	});

	function teamRowHtml(item) {
		var image = item.image_url || '';
		var preview = image ? '<img src="' + escAttr(image.indexOf('http') === 0 ? image : '<?php echo rtrim(base_url(), '/'); ?>/' + image.replace(/^\//, '')) + '" alt="">' : 'No photo';
		return '<div class="wb-team-row" draggable="true">' +
			'<div class="wb-team-head"><span class="wb-team-handle">&#x2630;</span><span class="wb-team-title" style="flex:1;font-weight:700;">' + escAttr(item.name || 'New profile') + '</span><button type="button" class="wb-team-del">Remove</button></div>' +
			'<div class="wb-team-photo"><div class="wb-team-preview">' + preview + '</div><div><input type="file" class="wb-team-file" accept="image/png,image/jpeg,image/webp,image/avif"></div></div>' +
			'<input type="hidden" class="wb-team-image" value="' + escAttr(image) + '">' +
			'<div class="wb-team-grid">' +
			'<input type="text" class="wb-team-name" placeholder="Name *" value="' + escAttr(item.name || '') + '">' +
			'<input type="text" class="wb-team-role" placeholder="Role — Founder, Teacher *" value="' + escAttr(item.role || '') + '">' +
			'<textarea class="wb-team-bio wide" placeholder="Short bio">' + escAttr(item.bio || '') + '</textarea>' +
			'<input type="url" class="wb-team-linkedin" placeholder="LinkedIn URL" value="' + escAttr(item.linkedin || '') + '">' +
			'<input type="url" class="wb-team-instagram" placeholder="Instagram URL" value="' + escAttr(item.instagram || '') + '">' +
			'<input type="url" class="wb-team-youtube wide" placeholder="YouTube URL" value="' + escAttr(item.youtube || '') + '">' +
			'</div></div>';
	}
	function teamSerialize(widget) {
		var out = [];
		widget.querySelectorAll('.wb-team-row').forEach(function (row, idx) {
			var file = row.querySelector('.wb-team-file');
			if (file) file.name = 'team_photo_' + idx;
			var m = {
				name: (row.querySelector('.wb-team-name').value || '').trim(),
				role: (row.querySelector('.wb-team-role').value || '').trim(),
				bio: (row.querySelector('.wb-team-bio').value || '').trim(),
				image_url: (row.querySelector('.wb-team-image').value || '').trim(),
				photo_field: 'team_photo_' + idx,
				linkedin: (row.querySelector('.wb-team-linkedin').value || '').trim(),
				instagram: (row.querySelector('.wb-team-instagram').value || '').trim(),
				youtube: (row.querySelector('.wb-team-youtube').value || '').trim()
			};
			if (m.name || m.role) out.push(m);
		});
		var hidden = document.getElementById('f_' + widget.getAttribute('data-bind'));
		if (hidden) hidden.value = JSON.stringify(out);
	}
	function teamAttachRow(widget, row) {
		row.querySelector('.wb-team-del').addEventListener('click', function () { row.remove(); teamSerialize(widget); });
		row.querySelectorAll('input:not([type=file]), textarea').forEach(function (inp) {
			inp.addEventListener('input', function () {
				row.querySelector('.wb-team-title').textContent = row.querySelector('.wb-team-name').value.trim() || 'New profile';
				teamSerialize(widget);
			});
		});
		var file = row.querySelector('.wb-team-file');
		file.addEventListener('change', function () {
			var f = file.files && file.files[0]; if (!f) return;
			if (f.size > 5 * 1024 * 1024) { file.value = ''; toast('Photo must be <= 5 MB.', true); return; }
			row.querySelector('.wb-team-preview').innerHTML = '<img src="' + URL.createObjectURL(f) + '" alt="">';
			teamSerialize(widget);
		});
		row.addEventListener('dragstart', function (e) { row.classList.add('wb-team-dragging'); e.dataTransfer.effectAllowed = 'move'; });
		row.addEventListener('dragend', function () { row.classList.remove('wb-team-dragging'); teamSerialize(widget); });
	}
	$$('.wb-team').forEach(function (widget) {
		var hidden = document.getElementById('f_' + widget.getAttribute('data-bind'));
		var list = widget.querySelector('.wb-team-list');
		var initial = [];
		try { var raw = hidden && hidden.value ? JSON.parse(hidden.value) : []; if (Array.isArray(raw)) initial = raw; } catch (e) {}
		initial.forEach(function (member) { var tmp = document.createElement('div'); tmp.innerHTML = teamRowHtml(member); var row = tmp.firstChild; list.appendChild(row); teamAttachRow(widget, row); });
		widget.querySelector('.wb-team-add').addEventListener('click', function () {
			var tmp = document.createElement('div'); tmp.innerHTML = teamRowHtml({ role: 'Teacher' });
			var row = tmp.firstChild; list.appendChild(row); teamAttachRow(widget, row); teamSerialize(widget);
			row.querySelector('.wb-team-name').focus();
		});
		teamSerialize(widget);
	});

	function toast(msg, isErr) {
		var t = $('#wbToast');
		t.textContent = msg;
		t.classList.toggle('error', !!isErr);
		t.classList.add('show');
		clearTimeout(t._h); t._h = setTimeout(function () { t.classList.remove('show'); }, 3500);
	}

	$('#wb-save-btn').addEventListener('click', function () {
		var btn = this;
		var invalidTeam = null;
		$$('.wb-team').forEach(function (widget) {
			teamSerialize(widget);
			widget.querySelectorAll('.wb-team-row').forEach(function (row) {
				if (invalidTeam) return;
				if (!(row.querySelector('.wb-team-name').value || '').trim()) invalidTeam = row.querySelector('.wb-team-name');
				else if (!(row.querySelector('.wb-team-role').value || '').trim()) invalidTeam = row.querySelector('.wb-team-role');
			});
		});
		if (invalidTeam) { toast('Every team profile needs both a name and role.', true); invalidTeam.focus(); return; }
		btn.disabled = true; btn.innerHTML = '<i class="fas fa-circle-notch fa-spin mr-1"></i> Saving...';
		var fd = new FormData(document.getElementById('wbForm'));
		fetch('<?php echo base_url('ajaxcall/website_builder_save'); ?>', {
			method: 'POST', body: fd, credentials: 'same-origin'
		}).then(function (r) {
			return r.text().then(function (text) {
				var j = null; try { j = JSON.parse(text); } catch (e) {}
				if (!r.ok) throw new Error((j && j.msg) || 'Save failed.');
				return j;
			});
		}).then(function (j) {
			if (j && j.status === '1') {
				toast(j.msg || 'Saved.');
				savedStorefrontMode = storefrontMode ? storefrontMode.value : savedStorefrontMode;
				if (unlockPassword) unlockPassword.value = '';
				var modeNote = document.getElementById('wbModeUnsaved');
				if (modeNote) modeNote.style.display = 'none';
			} else {
				toast((j && j.msg) || 'Save failed.', true);
			}
		}).catch(function (err) { toast((err && err.message) || 'Network error.', true); })
		.finally(function () { btn.disabled = false; btn.innerHTML = '<i class="fas fa-save mr-1"></i> Save Changes'; });
	});

	$$('.wb-seo-copy').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var url = btn.getAttribute('data-copy') || '';
			if (!url) return;
			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(url).then(function () { toast('Copied: ' + url); });
			}
		});
	});

	var seedBtn = $('#wb-seed-btn');
	if (seedBtn) {
		seedBtn.addEventListener('click', function () {
			seedBtn.disabled = true;
			fetch('<?php echo base_url('ajaxcall/website_builder_seed_defaults'); ?>', { method: 'POST', credentials: 'same-origin' })
			.then(function (r) { return r.json(); }).then(function (j) {
				toast((j && j.msg) || 'Done.', !(j && j.status === '1'));
				if (j && j.status === '1') setTimeout(function () { window.location.reload(); }, 1000);
			}).finally(function () { seedBtn.disabled = false; });
		});
	}

	var grBtn = document.getElementById('wb-refresh-google-btn');
	if (grBtn) {
		grBtn.addEventListener('click', function () {
			grBtn.disabled = true;
			var origHtml = grBtn.innerHTML;
			grBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Refreshing...';
			var fd = new FormData();
			fd.append('<?php echo $this->security->get_csrf_token_name(); ?>', '<?php echo $this->security->get_csrf_hash(); ?>');
			fetch('<?php echo base_url('ajaxcall/website_builder_refresh_google_reviews'); ?>', { method: 'POST', body: fd, credentials: 'same-origin' })
			.then(function (r) {
				return r.text().then(function (text) {
					var j = null; try { j = JSON.parse(text); } catch (e) {}
					if (!r.ok && !j) throw new Error('Server error (' + r.status + '). Save changes first or check session.');
					return j;
				});
			}).then(function (j) {
				toast((j && j.msg) || 'Refreshed.', !(j && j.status === '1'));
				if (j && j.status === '1') {
					var st = document.getElementById('wb-google-cache-status');
					if (st) st.innerHTML = 'Current cache: <strong>' + (j.count || 0) + ' review(s)</strong> · Last refreshed: <strong>' + (j.cached_at || 'Just now') + '</strong>';
				}
			}).catch(function (err) {
				toast((err && err.message) || 'Could not refresh Google reviews.', true);
			}).finally(function () {
				grBtn.disabled = false;
				grBtn.innerHTML = origHtml;
			});
		});
	}
})();
</script>
