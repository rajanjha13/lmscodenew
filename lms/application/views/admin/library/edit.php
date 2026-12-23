<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<?php
$is_new = empty($course);
$c = $course ?: array(
	'id' => 0, 'name' => '', 'slug' => '', 'description' => '', 'icon' => 'fa-graduation-cap',
	'accent_color' => '#facc15', 'cover_image' => '', 'meta_title' => '', 'meta_description' => '',
	'dashboard_title' => '', 'dashboard_subtitle' => '', 'footer_note' => '',
	'sort_order' => 0, 'status' => 1, 'sections' => array(),
);
?>
<style>
	.libe-wrap { padding: 6px 0 60px; }
	.libe-bar {
		display: flex; align-items: center; justify-content: space-between; gap: 12px;
		background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 14px 18px; margin-bottom: 18px; flex-wrap: wrap;
	}
	.libe-bar h2 { margin: 0; font-size: 18px; font-weight: 700; color: #0f172a; display: flex; gap: 10px; align-items: center; }
	.libe-bar .crumbs { font-size: 12px; color: #64748b; }
	.libe-bar .crumbs a { color: #0f172a; }
	.libe-grid { display: grid; gap: 18px; grid-template-columns: minmax(0, 1fr); }
	@media (min-width: 1100px) { .libe-grid { grid-template-columns: 340px minmax(0, 1fr); } }
	.libe-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 18px; min-width: 0; overflow: hidden; }
	.libe-card h3 { font-size: 14px; font-weight: 700; color: #0f172a; margin: 0 0 14px; padding-bottom: 12px; border-bottom: 1px solid #e2e8f0;
		display: flex; gap: 8px; align-items: center; }
	.libe-card h3 .badge { background: #facc15; color: #0f172a; font-size: 10px; padding: 2px 8px; border-radius: 999px; font-weight: 800; letter-spacing: .5px; }
	.libe-row { margin-bottom: 16px; position: relative; }
	.libe-row label {
		display: block; font-weight: 600; color: #0f172a; font-size: 12px;
		margin-bottom: 6px; letter-spacing: .01em; text-transform: none;
	}
	.libe-row label .req { color: #dc2626; margin-left: 2px; }
	.libe-row input[type=text], .libe-row input[type=number], .libe-row input[type=url],
	.libe-row textarea, .libe-row select {
		width: 100%; border: 1.5px solid #e2e8f0; border-radius: 10px;
		padding: 11px 14px; font-family: inherit; font-size: 14px; line-height: 1.4;
		background: #ffffff; color: #0f172a;
		transition: border-color .15s ease, box-shadow .15s ease, background .15s ease;
		box-shadow: 0 1px 2px rgba(15,23,42,.03);
	}
	.libe-row input[type=text]:hover, .libe-row input[type=number]:hover, .libe-row input[type=url]:hover,
	.libe-row textarea:hover, .libe-row select:hover { border-color: #cbd5e1; }
	.libe-row input[type=text]:focus, .libe-row input[type=number]:focus, .libe-row input[type=url]:focus,
	.libe-row textarea:focus, .libe-row select:focus {
		outline: none; border-color: #0b3d91;
		box-shadow: 0 0 0 4px rgba(11,61,145,.12), 0 1px 2px rgba(15,23,42,.04);
		background: #ffffff;
	}
	.libe-row input[type=text]::placeholder, .libe-row input[type=number]::placeholder,
	.libe-row input[type=url]::placeholder, .libe-row textarea::placeholder {
		color: #94a3b8; font-weight: 400;
	}
	.libe-row textarea { min-height: 86px; resize: vertical; line-height: 1.5; }
	.libe-row select {
		appearance: none; -webkit-appearance: none; -moz-appearance: none;
		background-image: url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='%2364748b'><path d='M5.5 7.5L10 12l4.5-4.5'/></svg>");
		background-repeat: no-repeat; background-position: right 12px center; background-size: 16px;
		padding-right: 36px; cursor: pointer;
	}
	.libe-row input[type=file] {
		width: 100%; padding: 9px 12px; border: 1.5px dashed #cbd5e1; border-radius: 10px;
		background: #f8fafc; font-size: 13px; cursor: pointer; color: #475569;
		transition: border-color .15s, background .15s;
	}
	.libe-row input[type=file]:hover { border-color: #0b3d91; background: #f1f5f9; }
	.libe-row input[type=file]::file-selector-button {
		background: #0b3d91; color: #fff; border: none; border-radius: 8px;
		padding: 7px 14px; font-weight: 600; font-size: 12px; margin-right: 12px; cursor: pointer;
	}
	.libe-row input[type=file]::file-selector-button:hover { background: #0a3578; }
	.libe-row .hint { font-size: 11.5px; color: #64748b; margin-top: 6px; line-height: 1.45; }
	.libe-row .hint code { background: #f1f5f9; color: #0b3d91; padding: 1px 6px; border-radius: 4px; font-size: 11px; }

	.libe-color-row { display: flex; gap: 10px; align-items: stretch; }
	.libe-color-row input[type=color] {
		width: 50px; height: 44px; padding: 3px; border: 1.5px solid #e2e8f0;
		border-radius: 10px; cursor: pointer; background: #fff; flex-shrink: 0;
		box-shadow: 0 1px 2px rgba(15,23,42,.03);
	}
	.libe-color-row input[type=color]:hover { border-color: #0b3d91; }
	.libe-color-row input[type=text] {
		flex: 1; font-family: 'SFMono-Regular', Consolas, 'Liberation Mono', Menlo, monospace;
		font-size: 13px; text-transform: uppercase; letter-spacing: .04em;
	}
	.libe-grid2 { display: grid; gap: 14px; grid-template-columns: 1fr 1fr; }
	.libe-icon-row { display: flex; gap: 10px; align-items: stretch; }
	.libe-icon-row .libe-icon-preview {
		width: 44px; height: 44px; flex-shrink: 0; border-radius: 10px;
		display: flex; align-items: center; justify-content: center;
		background: linear-gradient(135deg, #f8fafc 0%, #eef2ff 100%);
		border: 1.5px solid #e2e8f0; color: #0b3d91; font-size: 18px;
	}
	.libe-icon-row input[type=text] { flex: 1; }

	.libe-section {
		background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 16px; margin-bottom: 12px;
	}
	.libe-section.dragging { opacity: .55; }
	.libe-section .head { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
	.libe-section .grip { cursor: grab; color: #94a3b8; }
	.libe-section .head .label-input { font-weight: 700; color: #0f172a; flex: 1; min-width: 200px; }
	.libe-section .head .short {
		width: 50px; text-align: center; font-weight: 800; font-size: 18px;
		background: #0f172a; color: #fff; border: none; border-radius: 10px; padding: 6px;
	}
	.libe-section .head .actions { display: flex; gap: 6px; margin-left: auto; }
	.libe-section .head .actions button {
		padding: 6px 10px; border-radius: 7px; font-size: 12px; font-weight: 600; border: 1px solid #e2e8f0; background: #fff; color: #1e293b; cursor: pointer;
	}
	.libe-section .head .actions .danger:hover { background: #b91c1c; color: #fff; border-color: #b91c1c; }
	.libe-section .body { margin-top: 12px; padding-top: 12px; border-top: 1px dashed #cbd5e1; }

	.libe-resources { display: flex; flex-direction: column; gap: 10px; }
	.libe-resource {
		display: grid; gap: 10px; grid-template-columns: minmax(0, 1fr) 128px auto;
		background: #fff; border: 1.5px solid #e2e8f0; border-radius: 10px;
		padding: 10px 12px; align-items: center; min-width: 0;
		transition: border-color .15s, box-shadow .15s, transform .12s;
	}
	.libe-resource:hover { border-color: #cbd5e1; box-shadow: 0 2px 6px rgba(15,23,42,.05); }
	.libe-resource:focus-within {
		border-color: #0b3d91;
		box-shadow: 0 0 0 4px rgba(11,61,145,.1), 0 1px 3px rgba(15,23,42,.04);
	}
	.libe-resource input {
		width: 100%; min-width: 0; border: 1px solid #e2e8f0; border-radius: 8px;
		padding: 8px 10px; font-size: 13px; background: #f8fafc; color: #0f172a;
		transition: border-color .15s, background .15s;
	}
	.libe-resource input:hover { border-color: #cbd5e1; background: #fff; }
	.libe-resource input:focus {
		outline: none; border-color: #0b3d91; background: #fff;
		box-shadow: 0 0 0 3px rgba(11,61,145,.12);
	}
	.libe-resource input::placeholder { color: #94a3b8; }
	.libe-resource .url-line { display: grid; gap: 8px; grid-template-columns: minmax(0, 1.2fr) minmax(0, 1fr); min-width: 0; }
	.libe-resource .del-btn {
		background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca;
		border-radius: 8px; cursor: pointer; padding: 8px 12px;
		font-size: 12px; font-weight: 700; white-space: nowrap; flex-shrink: 0;
		transition: background .15s, color .15s, transform .12s;
		display: inline-flex; align-items: center; justify-content: center; gap: 6px;
	}
	.libe-resource .del-btn:hover { background: #b91c1c; color: #fff; transform: scale(1.03); }
	@media (max-width: 900px) {
		.libe-resource { grid-template-columns: minmax(0, 1fr); }
		.libe-resource .url-line { grid-template-columns: minmax(0, 1fr); }
		.libe-resource .del-btn { width: 100%; }
	}
	.libe-add-resource {
		background: #ecfeff; border: 1px dashed #67e8f9; color: #0e7490; padding: 10px; border-radius: 8px; text-align: center; cursor: pointer;
		font-weight: 600; font-size: 13px;
	}
	.libe-add-resource:hover { background: #cffafe; }

	.libe-add-section {
		background: #f0fdf4; border: 1px dashed #86efac; color: #166534; padding: 14px; border-radius: 12px; text-align: center; cursor: pointer;
		font-weight: 700; font-size: 14px;
	}
	.libe-add-section:hover { background: #dcfce7; }

	.lib-toast { position: fixed; bottom: 24px; right: 24px; background: #0f172a; color: #fff; padding: 12px 18px;
		border-radius: 10px; opacity: 0; transform: translateY(8px); transition: all .25s ease; z-index: 9999; font-size: 14px; }
	.lib-toast.show { opacity: 1; transform: translateY(0); }
	.lib-toast.error { background: #b91c1c; }
</style>

<section class="edu_admin_content">
<div class="edu_admin_right sectionHolder edu_main_wrapper">
	<div class="edu_dashboard_wrapper libe-wrap">

		<div class="libe-bar">
			<div>
				<h2><i class="fas fa-book-open"></i> <?php echo $is_new ? 'New library course' : html_escape($c['name']); ?></h2>
				<div class="crumbs">
					<a href="<?php echo base_url('admin/free-library'); ?>"><i class="fas fa-arrow-left"></i> All courses</a>
					<?php if (!$is_new) : ?>
						&nbsp;·&nbsp; Public URL: <code>/free-books/<?php echo html_escape($c['slug']); ?></code>
					<?php endif; ?>
				</div>
			</div>
			<button type="button" class="btn btn-primary" id="libe-save-course"><i class="fas fa-save"></i> Save course</button>
		</div>

		<div class="libe-grid">
			<!-- LEFT: course form ------------------------------------------------- -->
			<div>
				<form id="libe-course-form" enctype="multipart/form-data">
					<input type="hidden" name="id" value="<?php echo (int) $c['id']; ?>">
					<div class="libe-card">
						<h3><i class="fas fa-bookmark"></i> Course <span class="badge">DETAILS</span></h3>
						<div class="libe-row">
							<label>Course name <span class="req">*</span></label>
							<input type="text" name="name" value="<?php echo html_escape($c['name']); ?>" placeholder="e.g. B.Com (Calcutta University)">
						</div>
						<div class="libe-grid2">
							<div class="libe-row">
								<label>URL slug</label>
								<input type="text" name="slug" value="<?php echo html_escape($c['slug']); ?>" placeholder="auto from name">
							</div>
							<div class="libe-row">
								<label>Sort order</label>
								<input type="number" name="sort_order" value="<?php echo (int) $c['sort_order']; ?>" placeholder="0">
							</div>
						</div>
						<div class="libe-row">
							<label>Short description</label>
							<textarea name="description" placeholder="One-line summary shown on the course-picker card"><?php echo html_escape($c['description']); ?></textarea>
						</div>
						<div class="libe-grid2">
							<div class="libe-row">
								<label>Icon (Font Awesome class)</label>
								<div class="libe-icon-row">
									<span class="libe-icon-preview" id="libe-icon-preview"><i class="fas <?php echo html_escape($c['icon'] ?: 'fa-graduation-cap'); ?>"></i></span>
									<input type="text" name="icon" id="libe-icon-input" value="<?php echo html_escape($c['icon'] ?: 'fa-graduation-cap'); ?>" placeholder="fa-graduation-cap">
								</div>
								<div class="hint">Free icons: <code>fa-chart-line</code>, <code>fa-flask</code>, <code>fa-laptop-code</code>, etc.</div>
							</div>
							<div class="libe-row">
								<label>Accent color</label>
								<div class="libe-color-row">
									<input type="color" id="libe-color-pick" value="<?php echo html_escape(preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $c['accent_color']) ? $c['accent_color'] : '#facc15'); ?>">
									<input type="text" name="accent_color" id="libe-color-text" value="<?php echo html_escape($c['accent_color'] ?: '#facc15'); ?>" placeholder="#facc15">
								</div>
							</div>
						</div>
						<div class="libe-row">
							<label>Cover image (optional)</label>
							<input type="file" name="cover_image" accept="image/*">
							<?php if (!empty($c['cover_image'])) : ?>
								<div class="hint"><i class="fas fa-image" style="color:#0b3d91;"></i> Current: <code><?php echo html_escape($c['cover_image']); ?></code></div>
							<?php endif; ?>
						</div>
						<div class="libe-row">
							<label>Visibility</label>
							<select name="status">
								<option value="1" <?php echo (int) $c['status'] === 1 ? 'selected' : ''; ?>>Visible on storefront</option>
								<option value="0" <?php echo (int) $c['status'] === 0 ? 'selected' : ''; ?>>Hidden (admin only)</option>
							</select>
						</div>
					</div>

					<div class="libe-card" style="margin-top: 14px;">
						<h3><i class="fas fa-image"></i> Dashboard <span class="badge">UI COPY</span></h3>
						<div class="libe-row">
							<label>Dashboard title</label>
							<input type="text" name="dashboard_title" value="<?php echo html_escape($c['dashboard_title']); ?>" placeholder="B.Com Notes & Syllabus | Calcutta University">
						</div>
						<div class="libe-row">
							<label>Dashboard subtitle</label>
							<input type="text" name="dashboard_subtitle" value="<?php echo html_escape($c['dashboard_subtitle']); ?>" placeholder="Download Free PDF Notes, Books & CCF Syllabus for Sem 1-6">
						</div>
						<div class="libe-row">
							<label>Footer note</label>
							<input type="text" name="footer_note" value="<?php echo html_escape($c['footer_note']); ?>" placeholder="You can download these notes from our NEX Edu Telegram Channel">
						</div>
					</div>

					<div class="libe-card" style="margin-top: 14px;">
						<h3><i class="fas fa-search"></i> SEO</h3>
						<div class="libe-row">
							<label>Meta title</label>
							<input type="text" name="meta_title" value="<?php echo html_escape($c['meta_title']); ?>">
						</div>
						<div class="libe-row">
							<label>Meta description</label>
							<textarea name="meta_description"><?php echo html_escape($c['meta_description']); ?></textarea>
						</div>
					</div>
				</form>
			</div>

			<!-- RIGHT: sections + resources ------------------------------------- -->
			<div>
				<div class="libe-card">
					<h3>
						<i class="fas fa-layer-group"></i> Sections (Semester / Paper / Module)
						<span class="badge">DRAG TO REORDER</span>
					</h3>
					<?php if ($is_new) : ?>
						<div style="background: #fff7ed; border: 1px dashed #fdba74; border-radius: 10px; padding: 16px; text-align: center; color: #9a3412;">
							<i class="fas fa-info-circle"></i> Save the course first, then add sections and resources here.
						</div>
					<?php else : ?>
						<div id="libe-sections" data-course-id="<?php echo (int) $c['id']; ?>">
							<?php foreach ($c['sections'] as $s) : ?>
								<div class="libe-section" data-section-id="<?php echo (int) $s['id']; ?>" draggable="true">
									<div class="head">
										<i class="fas fa-grip-vertical grip"></i>
										<input type="text" class="short" maxlength="6" value="<?php echo html_escape($s['short_label']); ?>" placeholder="#" title="Short label (button text)">
										<input type="text" class="label-input" value="<?php echo html_escape($s['label']); ?>" placeholder="Section label, e.g. Semester 1 Resources">
										<div class="actions">
											<button type="button" onclick="libeSaveSection(this)"><i class="fas fa-check"></i> Save</button>
											<button type="button" class="danger" onclick="libeDeleteSection(this)" title="Delete section"><i class="fas fa-trash" aria-hidden="true"></i> Delete</button>
										</div>
									</div>
									<div class="body">
										<div class="libe-resources">
											<?php foreach (($s['resources'] ?? array()) as $r) : ?>
												<?php $this->load->view('admin/library/_resource_row', array('r' => $r)); ?>
											<?php endforeach; ?>
										</div>
										<div class="libe-add-resource" onclick="libeAddResource(this)">
											<i class="fas fa-plus"></i> Add a resource link
										</div>
									</div>
								</div>
							<?php endforeach; ?>
						</div>
						<div class="libe-add-section" onclick="libeAddSection()">
							<i class="fas fa-plus-circle"></i> Add a section
						</div>
					<?php endif; ?>
				</div>
			</div>
		</div>

	</div>
</div>
</section>

<!-- Hidden template for new resource rows -->
<template id="libe-resource-tpl">
	<?php $this->load->view('admin/library/_resource_row', array('r' => array('id' => 0, 'title' => '', 'tag' => 'PDF Notes', 'url' => '', 'tooltip' => '', 'sort_order' => 0, 'status' => 1))); ?>
</template>

<div class="lib-toast" id="libToast"></div>

<script>
(function () {
	function $(s, root) { return (root || document).querySelector(s); }
	function $$(s, root) { return Array.from((root || document).querySelectorAll(s)); }
	function toast(msg, isErr) {
		var t = $('#libToast'); t.textContent = msg; t.classList.toggle('error', !!isErr); t.classList.add('show');
		clearTimeout(t._h); t._h = setTimeout(function () { t.classList.remove('show'); }, 3000);
	}
	window.libeToast = toast;

	// --- Color sync
	var cp = $('#libe-color-pick'), ct = $('#libe-color-text');
	if (cp && ct) {
		cp.addEventListener('input', function () { ct.value = cp.value.toUpperCase(); });
		ct.addEventListener('input', function () { if (/^#[0-9A-Fa-f]{6}$/.test(ct.value)) cp.value = ct.value; });
	}

	// --- Icon preview sync (Font Awesome class)
	var iconInput = $('#libe-icon-input'), iconPrev = $('#libe-icon-preview');
	if (iconInput && iconPrev) {
		iconInput.addEventListener('input', function () {
			var cls = (iconInput.value || '').trim() || 'fa-graduation-cap';
			// Strip any user-entered prefix; keep only the fa-* token.
			cls = cls.replace(/^(fas|far|fab|fal|fad)\s+/, '').replace(/^fa-/, 'fa-');
			if (cls.indexOf('fa-') !== 0) cls = 'fa-' + cls;
			iconPrev.innerHTML = '<i class="fas ' + cls.replace(/[^a-z0-9-]/gi,'') + '"></i>';
		});
	}

	// --- Save course ---------------------------------------------------------
	$('#libe-save-course').addEventListener('click', function () {
		var btn = this;
		btn.disabled = true; btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Saving…';
		var fd = new FormData(document.getElementById('libe-course-form'));
		fetch('<?php echo base_url('ajaxcall/library_course_save'); ?>', { method: 'POST', body: fd, credentials: 'same-origin' })
			.then(function (r) { return r.json(); }).then(function (j) {
				if (j && j.status === '1') {
					toast(j.msg || 'Saved.');
					if (<?php echo $is_new ? 'true' : 'false'; ?>) {
						setTimeout(function () { window.location.href = '<?php echo base_url('admin/free-library/edit/'); ?>' + j.id; }, 600);
					}
				} else toast((j && j.msg) || 'Save failed', true);
			}).catch(function () { toast('Network error', true); })
			.finally(function () { btn.disabled = false; btn.innerHTML = '<i class="fas fa-save"></i> Save course'; });
	});

	// --- Sections ------------------------------------------------------------
	window.libeAddSection = function () {
		var courseId = parseInt(document.getElementById('libe-sections').dataset.courseId, 10);
		var label = prompt('Section label (e.g. "Semester 1 Resources"):');
		if (!label) return;
		var shortLabel = prompt('Short label for the dashboard button (e.g. "1"):', '');
		var fd = new FormData();
		fd.append('course_id', courseId); fd.append('label', label); fd.append('short_label', shortLabel || '');
		fetch('<?php echo base_url('ajaxcall/library_section_save'); ?>', { method: 'POST', body: fd, credentials: 'same-origin' })
			.then(function (r) { return r.json(); }).then(function (j) {
				if (j && j.status === '1') { toast('Section added.'); setTimeout(function(){ location.reload(); }, 500); }
				else toast((j && j.msg) || 'Failed', true);
			});
	};

	window.libeSaveSection = function (btn) {
		var sec = btn.closest('.libe-section');
		var fd = new FormData();
		fd.append('id', sec.dataset.sectionId);
		fd.append('course_id', document.getElementById('libe-sections').dataset.courseId);
		fd.append('label', sec.querySelector('.label-input').value.trim());
		fd.append('short_label', sec.querySelector('.short').value.trim());
		btn.disabled = true; var orig = btn.innerHTML; btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i>';
		fetch('<?php echo base_url('ajaxcall/library_section_save'); ?>', { method: 'POST', body: fd, credentials: 'same-origin' })
			.then(function (r) { return r.json(); }).then(function (j) {
				toast((j && j.msg) || 'Updated.', !(j && j.status === '1'));
			}).finally(function () { btn.disabled = false; btn.innerHTML = orig; });
	};

	window.libeDeleteSection = function (btn) {
		if (!confirm('Delete this section and all its resources?')) return;
		var sec = btn.closest('.libe-section');
		var fd = new FormData(); fd.append('id', sec.dataset.sectionId);
		fetch('<?php echo base_url('ajaxcall/library_section_delete'); ?>', { method: 'POST', body: fd, credentials: 'same-origin' })
			.then(function (r) { return r.json(); }).then(function (j) {
				if (j && j.status === '1') { sec.remove(); toast('Deleted.'); }
				else toast((j && j.msg) || 'Failed', true);
			});
	};

	// --- Drag & drop reorder for sections
	(function () {
		var container = document.getElementById('libe-sections');
		if (!container) return;
		var dragEl = null;
		container.addEventListener('dragstart', function (e) {
			var t = e.target.closest('.libe-section'); if (!t) return;
			dragEl = t; t.classList.add('dragging');
		});
		container.addEventListener('dragend', function (e) {
			if (dragEl) dragEl.classList.remove('dragging'); dragEl = null;
			// Persist new order
			var ids = $$('.libe-section', container).map(function (n) { return n.dataset.sectionId; });
			var fd = new FormData(); fd.append('kind', 'sections'); ids.forEach(function (i) { fd.append('ids[]', i); });
			fetch('<?php echo base_url('ajaxcall/library_reorder'); ?>', { method: 'POST', body: fd, credentials: 'same-origin' })
				.then(function (r) { return r.json(); }).then(function () { toast('Order saved.'); });
		});
		container.addEventListener('dragover', function (e) {
			e.preventDefault();
			var after = getDragAfter(container, e.clientY);
			if (!dragEl) return;
			if (after == null) container.appendChild(dragEl); else container.insertBefore(dragEl, after);
		});
		function getDragAfter(c, y) {
			var els = $$('.libe-section:not(.dragging)', c);
			return els.reduce(function (closest, child) {
				var box = child.getBoundingClientRect();
				var off = y - box.top - box.height / 2;
				if (off < 0 && off > closest.offset) return { offset: off, el: child };
				return closest;
			}, { offset: -Infinity, el: null }).el;
		}
	})();

	// --- Resources -----------------------------------------------------------
	window.libeAddResource = function (addBtn) {
		var sec = addBtn.closest('.libe-section');
		var resourcesBox = sec.querySelector('.libe-resources');
		var tpl = document.getElementById('libe-resource-tpl');
		var clone = tpl.content.firstElementChild.cloneNode(true);
		clone.dataset.sectionId = sec.dataset.sectionId;
		resourcesBox.appendChild(clone);
		clone.querySelector('input[name="title"]').focus();
	};

	document.addEventListener('blur', function (e) {
		var t = e.target;
		if (!t || !t.classList.contains('libe-r-field')) return;
		var row = t.closest('.libe-resource'); if (!row) return;
		var sec = row.closest('.libe-section');
		// Auto-save row when blurring a field — only if title + url filled.
		var title = row.querySelector('input[name="title"]').value.trim();
		var url   = row.querySelector('input[name="url"]').value.trim();
		if (title === '' || url === '') return;
		var fd = new FormData();
		fd.append('id',         row.dataset.resourceId || '0');
		fd.append('section_id', sec.dataset.sectionId);
		fd.append('title',      title);
		fd.append('tag',        row.querySelector('input[name="tag"]').value.trim());
		fd.append('url',        url);
		fetch('<?php echo base_url('ajaxcall/library_resource_save'); ?>', { method: 'POST', body: fd, credentials: 'same-origin' })
			.then(function (r) { return r.json(); }).then(function (j) {
				if (j && j.status === '1') { row.dataset.resourceId = j.id; toast('Saved.'); }
				else toast((j && j.msg) || 'Failed', true);
			});
	}, true);

	window.libeDeleteResource = function (btn) {
		var row = btn.closest('.libe-resource');
		var id  = row ? (row.dataset.resourceId || '0') : '0';
		if (id === '0') { if (row) row.remove(); return; }
		if (!confirm('Delete this resource PDF / link?')) return;
		var fd = new FormData();
		fd.append('id', id);
		var cm = document.cookie.match(/(?:^|; )csrf_cookie_name=([^;]*)/);
		if (cm && cm[1]) fd.append('csrf_test_name', decodeURIComponent(cm[1]));
		btn.disabled = true;
		fetch('<?php echo base_url('ajaxcall/library_resource_delete'); ?>', { method: 'POST', body: fd, credentials: 'same-origin' })
			.then(function (r) { return r.json(); })
			.then(function (j) {
				if (j && j.status === '1') { row.remove(); toast('Deleted.'); }
				else { btn.disabled = false; toast((j && j.msg) || 'Delete failed.', true); }
			})
			.catch(function () { btn.disabled = false; toast('Network error while deleting resource.', true); });
	};
})();
</script>
