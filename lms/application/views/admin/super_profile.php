<?php defined('BASEPATH') OR exit('No direct script access allowed');
/**
 * Admin → Super Profile — visual editor (same `wb_*` keys as Website Builder).
 *
 * @var bool   $enabled
 * @var bool   $show_in_nav
 * @var string $nav_label
 * @var string $page_title
 * @var string $hero_title
 * @var string $hero_subtitle
 * @var string $footer_note
 * @var string $hero_image_rel
 * @var string $hero_image_url
 * @var array  $links
 * @var string $layout
 * @var string $handle
 * @var string $bio_line
 * @var string $footer_badge
 * @var string $theme_default
 * @var bool   $allow_light_mode
 * @var array  $metrics
 * @var array  $feature
 */
$layout = isset($layout) ? (string) $layout : 'hub';
if ($layout !== 'hub' && $layout !== 'promo') { $layout = 'hub'; }
$handle = isset($handle) ? (string) $handle : '';
$bio_line = isset($bio_line) ? (string) $bio_line : '';
$footer_badge = isset($footer_badge) ? (string) $footer_badge : '';
$theme_default = isset($theme_default) ? strtolower((string) $theme_default) : 'dark';
if ($theme_default !== 'light') { $theme_default = 'dark'; }
$allow_light_mode = !empty($allow_light_mode);
$metrics = (!empty($metrics) && is_array($metrics)) ? $metrics : array();
$feature = (!empty($feature) && is_array($feature)) ? $feature : array();
$feat_value = isset($feature['value']) ? (string) $feature['value'] : '';
$feat_label = isset($feature['label']) ? (string) $feature['label'] : '';
$feat_icon = isset($feature['icon']) ? (string) $feature['icon'] : 'fa-solid fa-graduation-cap';
$feat_accent = isset($feature['accent']) ? (string) $feature['accent'] : '#3b82f6';
$m = function ($i) use ($metrics) {
	$d = array('value' => '', 'label' => '', 'icon' => '', 'accent' => '');
	if (isset($metrics[$i]) && is_array($metrics[$i])) {
		$d['value'] = isset($metrics[$i]['value']) ? (string) $metrics[$i]['value'] : '';
		$d['label'] = isset($metrics[$i]['label']) ? (string) $metrics[$i]['label'] : '';
		$d['icon'] = isset($metrics[$i]['icon']) ? (string) $metrics[$i]['icon'] : '';
		$d['accent'] = isset($metrics[$i]['accent']) ? (string) $metrics[$i]['accent'] : '';
	}
	return $d;
};
$m0 = $m(0);
$m1 = $m(1);
$save_url = base_url('ajaxcall/super_profile_save');
$wb_url   = base_url('admin/website-builder');
$links_js = !empty($links) && is_array($links) ? $links : array(
	array('label' => '', 'href' => '', 'icon' => 'fa-solid fa-link', 'description' => '', 'accent' => ''),
);
?>
<section class="edu_admin_content">
	<div class="edu_admin_right sectionHolder edu_main_wrapper">
		<style>
			.sp_wrap { max-width: 1100px; margin: 0 auto; padding-bottom: 48px; }
			.sp_hero {
				background: linear-gradient(135deg, #0f172a 0%, #312e81 55%, #4c1d95 100%);
				color: #fff; border-radius: 18px; padding: 22px 26px; margin-bottom: 22px;
				display: flex; flex-wrap: wrap; align-items: flex-start; gap: 18px;
				box-shadow: 0 18px 50px rgba(15, 23, 42, 0.25);
			}
			.sp_hero h2 { margin: 0; font-size: 22px; font-weight: 700; color: #fff !important; }
			.sp_hero p { margin: 6px 0 0; opacity: 0.9; font-size: 13px; max-width: 560px; line-height: 1.55; color: #e2e8f0 !important; }
			.sp_hero .sp_actions { margin-left: auto; display: flex; flex-wrap: wrap; gap: 10px; align-items: center; }
			.sp_hero .btn-light { background: rgba(255,255,255,.12); border: 1px solid rgba(255,255,255,.35); color: #fff !important; border-radius: 10px; padding: 8px 14px; font-weight: 600; font-size: 13px; }
			.sp_hero .btn-light:hover { background: rgba(255,255,255,.2); color: #fff !important; }
			.sp_grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
			@media (max-width: 900px) { .sp_grid { grid-template-columns: 1fr; } }
			.sp_card {
				background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 18px 20px;
				box-shadow: 0 1px 2px rgba(15,23,42,.04);
			}
			.sp_card h3 { margin: 0 0 12px; font-size: 15px; font-weight: 700; color: #0f172a; display: flex; align-items: center; gap: 8px; }
			.sp_card h3 i { color: #4f46e5; }
			.sp_field { margin-bottom: 14px; }
			.sp_field label { display: block; font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 5px; }
			.sp_field input[type=text], .sp_field textarea {
				width: 100%; border: 1px solid #cbd5e1; border-radius: 10px; padding: 9px 12px; font-size: 14px;
				background: #fafafa; color: #0f172a; font-family: inherit;
			}
			.sp_field textarea { min-height: 72px; resize: vertical; }
			.sp_field .hint { font-size: 11.5px; color: #64748b; margin-top: 5px; line-height: 1.45; }
			.sp_switch {
				display: flex; align-items: center; justify-content: space-between; gap: 12px;
				background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 12px 14px; margin-bottom: 12px;
			}
			.sp_switch span { font-size: 13px; font-weight: 600; color: #0f172a; }
			.sp_switch small { display: block; font-weight: 400; color: #64748b; font-size: 11.5px; margin-top: 2px; }
			.sp_toggle { position: relative; width: 46px; height: 26px; background: #cbd5e1; border-radius: 999px; flex-shrink: 0; transition: background .15s; }
			.sp_toggle.on { background: #10b981; }
			.sp_toggle input { position: absolute; opacity: 0; inset: 0; cursor: pointer; margin: 0; }
			.sp_toggle::after {
				content: ''; position: absolute; top: 3px; left: 3px; width: 20px; height: 20px; background: #fff;
				border-radius: 50%; transition: left .15s; box-shadow: 0 1px 3px rgba(0,0,0,.2);
			}
			.sp_toggle.on::after { left: 23px; }
			.sp_preview {
				width: 100%; max-width: 200px; aspect-ratio: 1; border-radius: 12px; border: 1px dashed #cbd5e1;
				background: #f8fafc; display: flex; align-items: center; justify-content: center; overflow: hidden; color: #94a3b8; font-size: 11px; text-align: center; padding: 8px;
			}
			.sp_preview img { width: 100%; height: 100%; object-fit: cover; }
			.sp_rows { display: flex; flex-direction: column; gap: 10px; margin-bottom: 12px; }
			.sp_row {
				background: linear-gradient(180deg, #fafafa 0%, #fff 100%);
				border: 1px solid #e2e8f0; border-radius: 12px; padding: 12px 14px;
				display: grid; grid-template-columns: 1fr 1fr; gap: 10px 12px;
			}
			@media (max-width: 700px) { .sp_row { grid-template-columns: 1fr; } }
			.sp_row .sp_row_head { grid-column: 1 / -1; display: flex; align-items: center; justify-content: space-between; gap: 8px; }
			.sp_row .sp_row_head span { font-size: 12px; font-weight: 700; color: #6366f1; }
			.sp_row .sp_del {
				background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; border-radius: 8px;
				font-size: 11px; padding: 4px 10px; cursor: pointer; font-weight: 600;
			}
			.sp_row .sp_del:hover { background: #fee2e2; }
			.sp_row input { font-size: 13px !important; }
			.sp_add {
				display: inline-flex; align-items: center; gap: 6px; background: #eef2ff; color: #3730a3;
				border: 1px solid #c7d2fe; border-radius: 10px; padding: 8px 14px; font-size: 13px; font-weight: 600; cursor: pointer;
			}
			.sp_add:hover { background: #e0e7ff; }
			@media (max-width: 640px) {
				.sp-metrics-grid { grid-template-columns: 1fr !important; }
			}
			.sp_savebar {
				position: sticky; bottom: 0; margin-top: 20px; padding: 14px 18px; background: rgba(255,255,255,.95);
				backdrop-filter: blur(8px); border: 1px solid #e2e8f0; border-radius: 14px;
				display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
				box-shadow: 0 -6px 24px rgba(15,23,42,.06);
			}
			.sp_savebar .sp_status { font-size: 13px; color: #64748b; }
			.sp_btn {
				display: inline-flex; align-items: center; gap: 8px; background: #4f46e5; color: #fff;
				border: none; border-radius: 10px; padding: 10px 18px; font-size: 14px; font-weight: 600; cursor: pointer;
			}
			.sp_btn:hover { background: #4338ca; color: #fff; }
			.sp_toast {
				position: fixed; bottom: 22px; right: 22px; background: #0f172a; color: #fff; padding: 12px 18px;
				border-radius: 10px; z-index: 99999; font-size: 14px; opacity: 0; transform: translateY(8px); transition: all .25s ease;
			}
			.sp_toast.show { opacity: 1; transform: translateY(0); }
			.sp_toast.err { background: #b91c1c; }
		</style>

		<div class="sp_wrap">
			<div class="sp_hero">
				<div>
					<h2><i class="fas fa-link" style="margin-right:8px;"></i> Super Profile</h2>
					<p>
						A modern, mobile-friendly link hub for your institute — YouTube, Telegram, WhatsApp, catalog, policies and more.
						Live URLs: <strong>/super-profile</strong> and <strong>/super-profile-nex-edu-classes</strong> on your public storefront.
						You can also edit these fields under <em>Website Builder → Super Profile</em>.
					</p>
				</div>
				<div class="sp_actions">
					<a class="btn btn-light" href="<?php echo html_escape($wb_url); ?>#wb-grp-<?php echo md5('Super Profile'); ?>">
						<i class="fas fa-paint-brush"></i> Open in Website Builder
					</a>
				</div>
			</div>

			<form id="spForm" enctype="multipart/form-data" onsubmit="return false;">
				<div class="sp_grid">
					<div class="sp_card">
						<h3><i class="fas fa-toggle-on"></i> Visibility</h3>
						<div class="sp_switch">
							<div>
								<span>Enable public page</span>
								<small>When off, storefront returns “not found” for Super Profile URLs.</small>
							</div>
							<div class="sp_toggle <?php echo $enabled ? 'on' : ''; ?>" data-sp-toggle>
								<input type="checkbox" name="super_profile_enabled" value="1" <?php echo $enabled ? 'checked' : ''; ?>>
							</div>
						</div>
						<div class="sp_switch">
							<div>
								<span>Show in header menu</span>
								<small>Inserts your label after “Courses” on desktop and mobile nav.</small>
							</div>
							<div class="sp_toggle <?php echo $show_in_nav ? 'on' : ''; ?>" data-sp-toggle>
								<input type="checkbox" name="super_profile_show_in_nav" value="1" <?php echo $show_in_nav ? 'checked' : ''; ?>>
							</div>
						</div>
						<div class="sp_field">
							<label>Menu label</label>
							<input type="text" name="super_profile_nav_label" value="<?php echo html_escape($nav_label); ?>" maxlength="120">
						</div>
						<div class="sp_field">
							<label>Browser title (optional)</label>
							<input type="text" name="super_profile_page_title" value="<?php echo html_escape($page_title); ?>" maxlength="200" placeholder="e.g. Super Profile | NEX Edu">
							<div class="hint">Leave blank to use “Menu label · brand name”.</div>
						</div>
					</div>

					<div class="sp_card">
						<h3><i class="fas fa-image"></i> Hero</h3>
						<div class="sp_field">
							<label>Title</label>
							<input type="text" name="super_profile_hero_title" value="<?php echo html_escape($hero_title); ?>" maxlength="240">
						</div>
						<div class="sp_field">
							<label>Subtitle</label>
							<textarea name="super_profile_hero_subtitle" maxlength="2000"><?php echo html_escape($hero_subtitle); ?></textarea>
						</div>
						<div class="sp_field">
							<label>Hero image (optional)</label>
							<div class="hint" style="margin-bottom:8px;">Classic layout: wide hero beside text. <strong>Hub layout:</strong> shown as a circular avatar with glow.</div>
							<div style="display:flex;align-items:flex-start;gap:14px;flex-wrap:wrap;">
								<div class="sp_preview" id="spHeroPreview">
									<?php if (!empty($hero_image_url)): ?>
										<img src="<?php echo html_escape($hero_image_url); ?>?v=<?php echo (int) (@filemtime(FCPATH . ltrim($hero_image_rel, '/')) ?: 0); ?>" alt="">
									<?php else: ?>
										No image
									<?php endif; ?>
								</div>
								<div style="flex:1;min-width:200px;">
									<input type="file" name="super_profile_hero_image" accept="image/*">
									<?php if (!empty($hero_image_rel)): ?>
										<div class="hint">Current file: <code><?php echo html_escape($hero_image_rel); ?></code></div>
									<?php endif; ?>
								</div>
							</div>
						</div>
					</div>
				</div>

				<div class="sp_card" style="margin-top:16px;">
					<h3><i class="fas fa-circle-notch"></i> Hub layout (link-in-bio)</h3>
					<p class="hint" style="margin:-4px 0 14px;">
						Centred dark (or light) page with metrics, featured stat, and stacked link rows — similar to Linktree.
						Choose <strong>Classic</strong> below if you prefer the older split hero + light grid.
					</p>
					<div class="sp_field">
						<label for="sp_layout">Public page layout</label>
						<select id="sp_layout" name="super_profile_layout" style="width:100%;max-width:420px;border:1px solid #cbd5e1;border-radius:10px;padding:9px 12px;font-size:14px;">
							<option value="hub" <?php echo $layout !== 'promo' ? 'selected' : ''; ?>>Hub — centred link-in-bio (recommended)</option>
							<option value="promo" <?php echo $layout === 'promo' ? 'selected' : ''; ?>>Classic — split hero + light link grid</option>
						</select>
					</div>
					<div class="sp_grid" style="margin-top:4px;">
						<div class="sp_field" style="margin-bottom:0;">
							<label>Handle</label>
							<input type="text" name="super_profile_handle" value="<?php echo html_escape($handle); ?>" maxlength="120" placeholder="@yourbrand">
						</div>
						<div class="sp_field" style="margin-bottom:0;">
							<label>Short tagline (small caps line)</label>
							<input type="text" name="super_profile_bio_line" value="<?php echo html_escape($bio_line); ?>" maxlength="280" placeholder="BSC & BCOM CALCUTTA UNIVERSITY">
						</div>
					</div>
					<p class="hint" style="margin:12px 0 8px;"><strong>Metric cards</strong> (up to two — e.g. WhatsApp / Telegram members)</p>
					<div id="spMetrics" class="sp-metrics-grid" style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;">
						<?php foreach (array($m0, $m1) as $ix => $mx): ?>
						<div class="sp_metric_slot" style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:12px;">
							<div style="font-size:11px;font-weight:700;color:#6366f1;margin-bottom:8px;">Metric <?php echo $ix + 1; ?></div>
							<div class="sp_field" style="margin-bottom:8px;"><label style="font-size:11px;">Big number</label><input type="text" class="sp_mv" maxlength="32" value="<?php echo html_escape($mx['value']); ?>" placeholder="8K+"></div>
							<div class="sp_field" style="margin-bottom:8px;"><label style="font-size:11px;">Label</label><input type="text" class="sp_ml" maxlength="80" value="<?php echo html_escape($mx['label']); ?>" placeholder="WA MEMBERS"></div>
							<div class="sp_field" style="margin-bottom:8px;"><label style="font-size:11px;">Icon class</label><input type="text" class="sp_mi" maxlength="120" value="<?php echo html_escape($mx['icon']); ?>" placeholder="fab fa-whatsapp"></div>
							<div class="sp_field" style="margin-bottom:0;"><label style="font-size:11px;">Accent hex</label><input type="text" class="sp_ma" maxlength="9" value="<?php echo html_escape($mx['accent']); ?>" placeholder="#22c55e"></div>
						</div>
						<?php endforeach; ?>
					</div>
					<p class="hint" style="margin:12px 0 8px;"><strong>Featured highlight</strong> (optional — one wide card)</p>
					<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:12px;display:grid;grid-template-columns:1fr 1fr;gap:10px;">
						<div class="sp_field" style="margin:0;"><label style="font-size:11px;">Value</label><input type="text" id="spFeatVal" maxlength="40" value="<?php echo html_escape($feat_value); ?>" placeholder="30,000+"></div>
						<div class="sp_field" style="margin:0;"><label style="font-size:11px;">Label</label><input type="text" id="spFeatLab" maxlength="120" value="<?php echo html_escape($feat_label); ?>" placeholder="STUDENTS HELPED TILL DATE"></div>
						<div class="sp_field" style="margin:0;"><label style="font-size:11px;">Icon</label><input type="text" id="spFeatIcon" maxlength="120" value="<?php echo html_escape($feat_icon); ?>"></div>
						<div class="sp_field" style="margin:0;"><label style="font-size:11px;">Glow colour</label><input type="text" id="spFeatAccent" maxlength="9" value="<?php echo html_escape($feat_accent); ?>" placeholder="#3b82f6"></div>
					</div>
					<div class="sp_field" style="margin-top:14px;">
						<label>Footer pill</label>
						<input type="text" name="super_profile_footer_badge" value="<?php echo html_escape($footer_badge); ?>" maxlength="120" placeholder="OFFICIAL STUDENT HUB">
						<div class="hint">Small label centred under the links. Leave blank to hide.</div>
					</div>
					<div class="sp_grid" style="margin-top:8px;">
						<div class="sp_field" style="margin-bottom:0;">
							<label>Default visitor theme</label>
							<select name="super_profile_theme_default" style="width:100%;border:1px solid #cbd5e1;border-radius:10px;padding:9px 12px;font-size:14px;">
								<option value="dark" <?php echo $theme_default !== 'light' ? 'selected' : ''; ?>>Dark (navy)</option>
								<option value="light" <?php echo $theme_default === 'light' ? 'selected' : ''; ?>>Light</option>
							</select>
						</div>
						<div class="sp_switch" style="margin:0;">
							<div>
								<span>Allow theme toggle</span>
								<small>Visitors can switch dark / light (sun icon).</small>
							</div>
							<div class="sp_toggle <?php echo $allow_light_mode ? 'on' : ''; ?>" data-sp-toggle>
								<input type="checkbox" name="super_profile_allow_light_mode" value="1" <?php echo $allow_light_mode ? 'checked' : ''; ?>>
							</div>
						</div>
					</div>
				</div>

				<div class="sp_card" style="margin-top:16px;">
					<h3><i class="fas fa-th-large"></i> Link cards</h3>
					<p class="hint" style="margin:-4px 0 14px;">
						Each card needs a <strong>label</strong> and <strong>URL</strong> (start with <code>/</code> for onsite links or <code>https://</code> for external).
						<strong>Icon</strong> uses Font Awesome classes (e.g. <code>fab fa-youtube</code>, <code>fa-solid fa-phone</code>).
						Optional <strong>accent</strong> is a hex colour for the card stripe (e.g. <code>#ef4444</code>).
					</p>
					<div class="sp_rows" id="spRows"></div>
					<button type="button" class="sp_add" id="spAddRow"><i class="fas fa-plus"></i> Add link</button>
					<input type="hidden" name="super_profile_links_json" id="spLinksJson" value="">
				</div>

				<div class="sp_field sp_card" style="margin-top:16px;">
					<h3><i class="fas fa-align-left"></i> Footer note</h3>
					<textarea name="super_profile_footer_note" maxlength="600" placeholder="Optional line below the grid — plain text only."><?php echo html_escape($footer_note); ?></textarea>
				</div>

				<div class="sp_savebar">
					<div class="sp_status" id="spStatus">Changes are saved to Website Builder settings.</div>
					<button type="button" class="sp_btn" id="spSave"><i class="fas fa-save"></i> Save Super Profile</button>
				</div>
			</form>
		</div>
	</div>
</section>

<div class="sp_toast" id="spToast"></div>

<script>
(function () {
	var SAVE_URL = <?php echo json_encode($save_url); ?>;
	var initial = <?php echo json_encode($links_js, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;

	function $(sel) { return document.querySelector(sel); }
	function toast(msg, err) {
		var t = $('#spToast');
		t.textContent = msg;
		t.className = 'sp_toast' + (err ? ' err' : '') + ' show';
		setTimeout(function () { t.classList.remove('show'); }, 3200);
	}

	function syncToggles() {
		document.querySelectorAll('[data-sp-toggle]').forEach(function (wrap) {
			var cb = wrap.querySelector('input[type=checkbox]');
			if (!cb) return;
			wrap.classList.toggle('on', cb.checked);
		});
	}

	document.querySelectorAll('[data-sp-toggle]').forEach(function (wrap) {
		var cb = wrap.querySelector('input[type=checkbox]');
		if (cb) {
			cb.addEventListener('change', syncToggles);
		}
		wrap.addEventListener('click', function (e) {
			if (!cb) return;
			if (e.target === cb) return;
			cb.checked = !cb.checked;
			syncToggles();
		});
	});
	syncToggles();

	var rowsEl = $('#spRows');

	function rowEl(data, idx) {
		var d = data || { label: '', href: '', icon: 'fa-solid fa-link', description: '', accent: '' };
		var wrap = document.createElement('div');
		wrap.className = 'sp_row';
		wrap.innerHTML =
			'<div class="sp_row_head"><span>Link #' + (idx + 1) + '</span><button type="button" class="sp_del">Remove</button></div>' +
			'<div class="sp_field" style="margin:0;"><label>Label</label><input type="text" class="sp_lbl" maxlength="200" /></div>' +
			'<div class="sp_field" style="margin:0;"><label>URL</label><input type="text" class="sp_href" maxlength="2000" placeholder="/courses or https://…" /></div>' +
			'<div class="sp_field" style="margin:0;"><label>Icon (Font Awesome class)</label><input type="text" class="sp_icon" maxlength="120" /></div>' +
			'<div class="sp_field" style="margin:0;"><label>Short description (optional)</label><input type="text" class="sp_desc" maxlength="280" /></div>' +
			'<div class="sp_field" style="margin:0;grid-column:1/-1;"><label>Accent colour (optional hex)</label><input type="text" class="sp_accent" maxlength="9" placeholder="#22c55e" /></div>';
		wrap.querySelector('.sp_lbl').value = d.label || '';
		wrap.querySelector('.sp_href').value = d.href || '';
		wrap.querySelector('.sp_icon').value = d.icon || 'fa-solid fa-link';
		wrap.querySelector('.sp_desc').value = d.description || '';
		wrap.querySelector('.sp_accent').value = d.accent || '';
		wrap.querySelector('.sp_del').addEventListener('click', function () {
			wrap.remove();
			renumber();
		});
		return wrap;
	}

	function renumber() {
		var rows = rowsEl.querySelectorAll('.sp_row');
		rows.forEach(function (r, i) {
			var s = r.querySelector('.sp_row_head span');
			if (s) s.textContent = 'Link #' + (i + 1);
		});
	}

	function collectLinks() {
		var out = [];
		rowsEl.querySelectorAll('.sp_row').forEach(function (r) {
			out.push({
				label: (r.querySelector('.sp_lbl') && r.querySelector('.sp_lbl').value) || '',
				href: (r.querySelector('.sp_href') && r.querySelector('.sp_href').value) || '',
				icon: (r.querySelector('.sp_icon') && r.querySelector('.sp_icon').value) || 'fa-solid fa-link',
				description: (r.querySelector('.sp_desc') && r.querySelector('.sp_desc').value) || '',
				accent: (r.querySelector('.sp_accent') && r.querySelector('.sp_accent').value) || ''
			});
		});
		return out;
	}

	(initial || []).forEach(function (row, i) {
		rowsEl.appendChild(rowEl(row, i));
	});
	if (!rowsEl.children.length) {
		rowsEl.appendChild(rowEl(null, 0));
	}

	$('#spAddRow').addEventListener('click', function () {
		rowsEl.appendChild(rowEl(null, rowsEl.children.length));
		renumber();
	});

	function collectMetrics() {
		var out = [];
		document.querySelectorAll('#spMetrics .sp_metric_slot').forEach(function (slot) {
			var v = (slot.querySelector('.sp_mv') && slot.querySelector('.sp_mv').value || '').trim();
			var lab = (slot.querySelector('.sp_ml') && slot.querySelector('.sp_ml').value || '').trim();
			var icon = (slot.querySelector('.sp_mi') && slot.querySelector('.sp_mi').value || '').trim();
			var ac = (slot.querySelector('.sp_ma') && slot.querySelector('.sp_ma').value || '').trim();
			if (v && lab) {
				out.push({
					value: v,
					label: lab,
					icon: icon || 'fa-solid fa-chart-simple',
					accent: ac || '#38bdf8'
				});
			}
		});
		return out.slice(0, 2);
	}

	function collectFeature() {
		var v = ($('#spFeatVal') && $('#spFeatVal').value || '').trim();
		var lab = ($('#spFeatLab') && $('#spFeatLab').value || '').trim();
		if (!v || !lab) return {};
		return {
			value: v,
			label: lab,
			icon: ($('#spFeatIcon') && $('#spFeatIcon').value || '').trim() || 'fa-solid fa-graduation-cap',
			accent: ($('#spFeatAccent') && $('#spFeatAccent').value || '').trim() || '#3b82f6'
		};
	}

	/* Checkbox + hidden field: only the first matching name may submit — use JS FormData and skip duplicate hiddens. */
	function buildFormData() {
		var fd = new FormData($('#spForm'));
		/* Remove duplicate keys from FormData (browser keeps last; we need explicit checkboxes). */
		var fresh = new FormData();
		var en = $('#spForm').querySelector('input[name="super_profile_enabled"][type="checkbox"]');
		fresh.append('super_profile_enabled', en && en.checked ? '1' : '0');
		var nav = $('#spForm').querySelector('input[name="super_profile_show_in_nav"][type="checkbox"]');
		fresh.append('super_profile_show_in_nav', nav && nav.checked ? '1' : '0');
		fresh.append('super_profile_nav_label', $('#spForm').querySelector('[name="super_profile_nav_label"]').value);
		fresh.append('super_profile_page_title', $('#spForm').querySelector('[name="super_profile_page_title"]').value);
		fresh.append('super_profile_hero_title', $('#spForm').querySelector('[name="super_profile_hero_title"]').value);
		fresh.append('super_profile_hero_subtitle', $('#spForm').querySelector('[name="super_profile_hero_subtitle"]').value);
		fresh.append('super_profile_footer_note', $('#spForm').querySelector('[name="super_profile_footer_note"]').value);
		fresh.append('super_profile_layout', $('#spForm').querySelector('[name="super_profile_layout"]').value);
		fresh.append('super_profile_handle', $('#spForm').querySelector('[name="super_profile_handle"]').value);
		fresh.append('super_profile_bio_line', $('#spForm').querySelector('[name="super_profile_bio_line"]').value);
		fresh.append('super_profile_footer_badge', $('#spForm').querySelector('[name="super_profile_footer_badge"]').value);
		fresh.append('super_profile_theme_default', $('#spForm').querySelector('[name="super_profile_theme_default"]').value);
		var al = $('#spForm').querySelector('input[name="super_profile_allow_light_mode"][type="checkbox"]');
		fresh.append('super_profile_allow_light_mode', al && al.checked ? '1' : '0');
		fresh.append('super_profile_metrics_json', JSON.stringify(collectMetrics()));
		fresh.append('super_profile_feature_json', JSON.stringify(collectFeature()));
		fresh.append('super_profile_links_json', JSON.stringify(collectLinks()));
		var fileInput = $('#spForm').querySelector('input[name="super_profile_hero_image"]');
		if (fileInput && fileInput.files && fileInput.files[0]) {
			fresh.append('super_profile_hero_image', fileInput.files[0]);
		}
		return fresh;
	}

	$('#spSave').addEventListener('click', function () {
		var st = $('#spStatus');
		st.textContent = 'Saving…';
		fetch(SAVE_URL, { method: 'POST', body: buildFormData(), credentials: 'same-origin' })
			.then(function (r) { return r.json(); })
			.then(function (j) {
				if (j && j.status === '1') {
					st.textContent = 'Saved · ' + (j.links_count != null ? j.links_count + ' link(s).' : 'OK');
					toast(j.msg || 'Saved');
				} else {
					st.textContent = j && j.msg ? j.msg : 'Save failed';
					toast(st.textContent, true);
				}
			})
			.catch(function () {
				st.textContent = 'Network error';
				toast('Network error', true);
			});
	});
})();
</script>
