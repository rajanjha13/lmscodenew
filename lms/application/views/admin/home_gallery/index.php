<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<?php $this->load->helper('home_gallery'); ?>
<style>
	.hg-wrap { padding: 6px 0 40px; }
	.hg-hero {
		background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
		color: #fff; border-radius: 16px; padding: 22px 26px; margin-bottom: 22px;
		display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;
	}
	.hg-hero h2 { margin: 0; font-weight: 700; color: #ffffff; }
	.hg-hero .lead { opacity: 0.85; max-width: 640px; margin-top: 4px; font-size: 14px; }

	.hg-tabs { display: flex; gap: 6px; flex-wrap: wrap; margin: 16px 0 0; }
	.hg-tabs .tab {
		padding: 9px 16px; border-radius: 999px; background: #fff; color: #1e293b;
		border: 1px solid #e2e8f0; font-weight: 600; font-size: 13px; cursor: pointer;
		transition: all .2s ease;
	}
	.hg-tabs .tab.active { background: #4d4a81; color: #fff; border-color: #4d4a81; }
	.hg-tabs .tab:hover:not(.active) { background: #f1f5f9; }

	.hg-section { display: none; margin-top: 18px; }
	.hg-section.active { display: block; }

	.hg-help { color:#475569; font-size: 13px; margin-bottom: 12px; }

	.hg-add {
		background:#fff; border: 1px dashed #cbd5e1; border-radius: 12px; padding: 14px 16px;
		display: flex; flex-wrap: wrap; gap: 12px; align-items: center; margin-bottom: 18px;
	}
	.hg-add input[type=file] { flex:1 1 240px; }
	.hg-add input[type=text] { flex:1 1 200px; padding: 8px 10px; border:1px solid #e2e8f0; border-radius: 8px; }
	.hg-add.hg-dragover { border-color:#4d4a81; background:#f5f3ff; }
	.hg-bulk-meta { flex:1 1 100%; display:none; align-items:center; gap:10px; font-size:12.5px; color:#334155; }
	.hg-bulk-meta.show { display:flex; flex-wrap:wrap; }
	.hg-prog-wrap { flex:1 1 180px; height:8px; background:#e2e8f0; border-radius:999px; overflow:hidden; min-width:120px; }
	.hg-prog-bar { height:100%; width:0%; background:#4d4a81; transition:width .2s ease; }
	.hg-file-badge { background:#eef2ff; color:#3730a3; border:1px solid #c7d2fe; border-radius:999px; padding:2px 9px; font-size:11.5px; font-weight:700; white-space:nowrap; }

	.hg-grid { display: grid; gap: 14px; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); }
	.hg-card {
		background:#fff; border:1px solid #e2e8f0; border-radius: 12px; overflow:hidden;
		display:flex; flex-direction:column; position:relative;
	}
	.hg-card .thumb { width:100%; background:#f1f5f9; overflow:hidden; }
	.hg-card[data-ratio="16:9"] .thumb { aspect-ratio: 16/9; }
	.hg-card[data-ratio="4:3"]  .thumb { aspect-ratio: 4/3; }
	.hg-card[data-ratio="4:5"]  .thumb { aspect-ratio: 4/5; }
	.hg-card .thumb img { width:100%; height:100%; object-fit:cover; display:block; }
	.hg-card .body { padding: 10px 12px; display:grid; gap:8px; }
	.hg-card input, .hg-card textarea {
		width:100%; padding:7px 9px; border:1px solid #e2e8f0; border-radius:8px;
		font-family:inherit; font-size:12.5px; background:#fafbfc;
	}
	.hg-card textarea { min-height:50px; resize:vertical; }
	.hg-card .row { display:flex; gap:6px; align-items:center; }
	.hg-card .row .order { width:56px; }
	.hg-card .row .save  { background:#4d4a81; color:#fff; border:0; padding:6px 12px; border-radius:8px; font-weight:600; font-size:12px; cursor:pointer; }
	.hg-card .row .del   { background:#fef2f2; color:#b91c1c; border:1px solid #fecaca; padding:6px 10px; border-radius:8px; font-size:12px; cursor:pointer; }
	.hg-card .row .save:disabled { opacity:.6; cursor:wait; }
	.hg-card .pos {
		position:absolute; top:8px; left:8px; background:rgba(15,23,42,.7); color:#fff;
		font-size:11px; padding:3px 8px; border-radius:999px; font-weight:600;
	}
	.hg-empty {
		grid-column: 1 / -1; text-align:center; padding: 40px 20px; color:#94a3b8;
		border:1px dashed #cbd5e1; border-radius: 12px; background:#fff;
	}
	.hg-toast {
		position: fixed; bottom: 24px; right: 24px; background: #0f172a; color: #fff; padding: 12px 18px;
		border-radius: 10px; opacity: 0; transform: translateY(8px); transition: all .25s ease; z-index: 9999; font-size: 14px;
	}
	.hg-toast.show { opacity: 1; transform: translateY(0); }
	.hg-toast.error { background: #b91c1c; }
</style>

<section class="edu_admin_content">
<div class="edu_admin_right sectionHolder edu_main_wrapper">
	<div class="edu_dashboard_wrapper hg-wrap">

		<div class="hg-hero">
			<div>
				<h2><i class="fas fa-images"></i> Home Banners &amp; Gallery</h2>
				<p class="lead">Manage promotional banners, the institute photo gallery, and a separate portrait carousel for student achievers.</p>
			</div>
		</div>

		<div class="hg-tabs" id="hgTabs">
			<?php $first = true; foreach ($galleries as $key => $meta): ?>
				<button type="button" class="tab <?php echo $first ? 'active' : ''; ?>" data-target="hg-pane-<?php echo $key; ?>"><?php echo html_escape($meta['label']); ?></button>
			<?php $first = false; endforeach; ?>
		</div>

		<?php $first = true; foreach ($galleries as $key => $meta): ?>
		<section id="hg-pane-<?php echo $key; ?>" class="hg-section <?php echo $first ? 'active' : ''; ?>" data-key="<?php echo $key; ?>" data-ratio="<?php echo $meta['ratio']; ?>">

			<div class="hg-help">
				Recommended image size for <strong><?php echo html_escape($meta['label']); ?></strong>:
				<?php
				if ($meta['ratio'] === '16:9') {
					echo '1280×720 px (any 16:9 image, ≤ 5 MB)';
				} elseif ($meta['ratio'] === '4:5') {
					echo '1080×1350 px (any 4:5 portrait image, ≤ 5 MB)';
				} else {
					echo '1080×810 px (any 4:3 image, ≤ 5 MB)';
				}
				?>.
			</div>

			<form class="hg-add" enctype="multipart/form-data" data-add="<?php echo $key; ?>">
				<input type="hidden" name="gallery_key" value="<?php echo $key; ?>">
				<input type="file" name="image" accept="image/*" multiple <?php echo $key === 'featured' ? '' : 'required'; ?> title="Select one or multiple images to bulk upload">
				<input type="text" name="title" placeholder="Optional title (single or prefix)">
				<input type="text" name="link_url" placeholder="<?php echo $key === 'featured' ? 'YouTube URL, or optional click URL' : 'Optional click URL (https://)'; ?>">
				<button type="submit" class="btn btn-primary" data-default-label="<?php echo $key === 'featured' ? 'Add / Upload banners' : ($key === 'achievers' ? 'Add / Upload achievers' : 'Add / Upload images'); ?>"><i class="fas fa-cloud-upload-alt"></i> <?php echo $key === 'featured' ? 'Add / Upload banners' : ($key === 'achievers' ? 'Add / Upload achievers' : 'Add / Upload images'); ?></button>
				<div class="hg-bulk-meta" data-bulk-meta>
					<span class="hg-file-badge" data-bulk-count></span>
					<div class="hg-prog-wrap" data-prog-wrap style="display:none;"><div class="hg-prog-bar" data-prog-bar></div></div>
					<span data-bulk-status style="color:#475569;overflow-wrap:break-word;word-break:break-word;"></span>
				</div>
			</form>
			<div class="hg-help" style="margin:-10px 0 16px;font-size:12px;color:#64748b;">
				<i class="fas fa-lightbulb" style="color:#f59e0b;"></i> Tip: Hold <strong>Ctrl</strong> / <strong>Shift</strong> in the file picker (or drag &amp; drop multiple images onto the dashed box) to bulk upload many images at once.
			</div>

			<div class="hg-grid" data-grid="<?php echo $key; ?>">
				<?php if (empty($items[$key])): ?>
					<div class="hg-empty">
						<i class="fas fa-image" style="font-size:28px;color:#cbd5e1;"></i>
						<p style="margin:10px 0 0;">No items yet — upload the first one above.</p>
					</div>
				<?php else: foreach ($items[$key] as $i => $it): ?>
					<div class="hg-card" data-id="<?php echo (int) $it['id']; ?>" data-ratio="<?php echo $meta['ratio']; ?>">
						<span class="pos">#<?php echo (int) $it['sort_order'] !== 0 ? (int) $it['sort_order'] : ($i + 1); ?></span>
						<div class="thumb"><img src="<?php echo html_escape($it['image_url']); ?>" alt="<?php echo html_escape($it['title']); ?>"></div>
						<div class="body">
							<input type="text" name="title"    value="<?php echo html_escape($it['title']); ?>"   placeholder="Title (shown on hover)">
							<input type="text" name="link_url" value="<?php echo html_escape($it['link_url']); ?>" placeholder="URL (optional, opens in new tab)">
							<textarea name="caption" placeholder="Optional caption"><?php echo html_escape($it['caption']); ?></textarea>
							<div class="row">
								<input type="number" name="sort_order" class="order" value="<?php echo (int) $it['sort_order']; ?>" min="0" title="Sort order (lower = earlier)">
								<button type="button" class="save">Save</button>
								<button type="button" class="del" style="margin-left:auto;">Remove</button>
							</div>
						</div>
					</div>
				<?php endforeach; endif; ?>
			</div>

		</section>
		<?php $first = false; endforeach; ?>

	</div>
</div>
</section>

<div class="hg-toast" id="hgToast"></div>

<script>
(function () {
	var CSRF_NAME = '<?php echo $this->security->get_csrf_token_name(); ?>', CSRF_HASH = '<?php echo $this->security->get_csrf_hash(); ?>';

	function $(s, r) { return (r || document).querySelector(s); }
	function $$(s, r) { return Array.from((r || document).querySelectorAll(s)); }
	function toast(msg, isErr) {
		var t = $('#hgToast'); t.textContent = msg;
		t.classList.toggle('error', !!isErr); t.classList.add('show');
		clearTimeout(t._h); t._h = setTimeout(function () { t.classList.remove('show'); }, 3500);
	}

	// Tabs (persisted across reload so bulk upload stays on the same section)
	function activateTab(targetId) {
		var btn = $('#hgTabs .tab[data-target="' + targetId + '"]');
		var sec = document.getElementById(targetId);
		if (!btn || !sec) return;
		$$('#hgTabs .tab').forEach(function (b) { b.classList.remove('active'); });
		$$('.hg-section').forEach(function (s) { s.classList.remove('active'); });
		btn.classList.add('active');
		sec.classList.add('active');
		try { sessionStorage.setItem('hg_active_tab', targetId); } catch (e) {}
	}
	$$('#hgTabs .tab').forEach(function (btn) {
		btn.addEventListener('click', function () {
			activateTab(btn.getAttribute('data-target'));
		});
	});
	try {
		var savedTab = sessionStorage.getItem('hg_active_tab');
		if (savedTab && document.getElementById(savedTab)) activateTab(savedTab);
	} catch (e) {}

	function getCsrfToken() {
		var m = document.cookie.match(/(?:^|; )csrf_cookie_name=([^;]*)/);
		return m ? decodeURIComponent(m[1]) : CSRF_HASH;
	}

	// Bulk / single upload + drag-and-drop
	$$('form[data-add]').forEach(function (f) {
		var fileInput = f.querySelector('input[type=file]');
		var meta = f.querySelector('[data-bulk-meta]');
		var countEl = f.querySelector('[data-bulk-count]');
		var progWrap = f.querySelector('[data-prog-wrap]');
		var progBar = f.querySelector('[data-prog-bar]');
		var statusEl = f.querySelector('[data-bulk-status]');
		var btn = f.querySelector('button[type=submit]');
		var defaultLabel = btn.getAttribute('data-default-label') || 'Upload';
		var droppedFiles = null;

		function updateSelectionUi(files) {
			var n = files ? files.length : 0;
			if (n > 0) {
				meta.classList.add('show');
				countEl.textContent = n === 1 ? '1 image selected' : (n + ' images selected');
				progWrap.style.display = 'none';
				progBar.style.width = '0%';
				statusEl.textContent = 'Ready to upload.';
				btn.innerHTML = '<i class="fas fa-cloud-upload-alt"></i> ' + (n === 1 ? 'Upload 1 image' : ('Upload ' + n + ' images'));
			} else {
				meta.classList.remove('show');
				btn.innerHTML = '<i class="fas fa-cloud-upload-alt"></i> ' + defaultLabel;
			}
		}

		fileInput.addEventListener('change', function () {
			droppedFiles = null;
			updateSelectionUi(fileInput.files);
		});

		['dragenter', 'dragover'].forEach(function (evName) {
			f.addEventListener(evName, function (ev) {
				ev.preventDefault();
				ev.stopPropagation();
				f.classList.add('hg-dragover');
			});
		});
		['dragleave', 'drop'].forEach(function (evName) {
			f.addEventListener(evName, function (ev) {
				ev.preventDefault();
				ev.stopPropagation();
				f.classList.remove('hg-dragover');
			});
		});
		f.addEventListener('drop', function (ev) {
			var imgs = Array.from((ev.dataTransfer && ev.dataTransfer.files) || []).filter(function (file) {
				return /^image\//i.test(file.type || '');
			});
			if (!imgs.length) {
				toast('Please drop image files only.', true);
				return;
			}
			droppedFiles = imgs;
			try {
				var dt = new DataTransfer();
				imgs.forEach(function (file) { dt.items.add(file); });
				fileInput.files = dt.files;
				droppedFiles = null;
			} catch (e) {}
			updateSelectionUi(droppedFiles || fileInput.files);
		});

		f.addEventListener('submit', async function (ev) {
			ev.preventDefault();
			var key = f.querySelector('input[name=gallery_key]').value;
			var titleVal = f.querySelector('input[name=title]').value;
			var linkVal = f.querySelector('input[name=link_url]').value;
			var files = droppedFiles ? droppedFiles : Array.from(fileInput.files || []);

			// Featured tab supports adding a YouTube URL banner without an image file
			if (!files.length) {
				if (key === 'featured' && linkVal.trim() !== '') {
					btn.disabled = true;
					btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Saving…';
					var fdYt = new FormData();
					fdYt.append('gallery_key', key);
					fdYt.append('title', titleVal);
					fdYt.append('link_url', linkVal);
					fdYt.append(CSRF_NAME, getCsrfToken());
					try {
						var rYt = await fetch('<?php echo base_url('ajaxcall/home_gallery_save'); ?>', { method: 'POST', body: fdYt, credentials: 'same-origin' });
						var jYt = await rYt.json();
						if (jYt && jYt.status === '1') {
							toast(jYt.msg || 'Banner added.');
							setTimeout(function () { window.location.reload(); }, 500);
						} else {
							toast((jYt && jYt.msg) || 'Upload failed.', true);
						}
					} catch (e) {
						toast('Network error: ' + e, true);
					} finally {
						btn.disabled = false;
						btn.innerHTML = '<i class="fas fa-cloud-upload-alt"></i> ' + defaultLabel;
					}
					return;
				}
				toast('Please select one or more images.', true);
				return;
			}

			btn.disabled = true;
			fileInput.disabled = true;
			meta.classList.add('show');
			progWrap.style.display = 'block';
			var uploaded = 0;
			var failed = [];

			for (var i = 0; i < files.length; i++) {
				var file = files[i];
				statusEl.textContent = 'Uploading ' + (i + 1) + ' / ' + files.length + ': ' + file.name;
				btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> ' + (i + 1) + ' / ' + files.length;
				var fd = new FormData();
				fd.append('gallery_key', key);
				fd.append('image', file);
				fd.append('title', titleVal);
				fd.append('link_url', files.length === 1 ? linkVal : linkVal);
				fd.append(CSRF_NAME, getCsrfToken());
				try {
					var resp = await fetch('<?php echo base_url('ajaxcall/home_gallery_save'); ?>', {
						method: 'POST', body: fd, credentials: 'same-origin'
					});
					var j = await resp.json();
					if (j && j.status === '1') {
						uploaded++;
					} else {
						failed.push(file.name + ': ' + ((j && j.msg) || 'failed'));
					}
				} catch (err) {
					failed.push(file.name + ': network error');
				}
				progBar.style.width = Math.round(((i + 1) / files.length) * 100) + '%';
			}

			fileInput.disabled = false;
			btn.disabled = false;
			if (uploaded > 0 && failed.length === 0) {
				statusEl.textContent = 'Uploaded ' + uploaded + ' image(s) successfully!';
				toast('Uploaded ' + uploaded + ' image(s)!');
				setTimeout(function () { window.location.reload(); }, 650);
			} else if (uploaded > 0) {
				statusEl.textContent = 'Uploaded ' + uploaded + ' of ' + files.length + '. Failed: ' + failed.join('; ');
				toast('Uploaded ' + uploaded + ' / ' + files.length + ' (' + failed.length + ' failed).', true);
				setTimeout(function () { window.location.reload(); }, 1800);
			} else {
				statusEl.textContent = 'Upload failed: ' + failed.join('; ');
				toast('All uploads failed.', true);
				btn.innerHTML = '<i class="fas fa-cloud-upload-alt"></i> ' + defaultLabel;
			}
		});
	});

	// Per-card save / delete
	function bindCard(card) {
		var id = card.getAttribute('data-id');
		var saveBtn = card.querySelector('.save');
		var delBtn  = card.querySelector('.del');

		saveBtn.addEventListener('click', function () {
			var fd = new FormData(); fd.append(CSRF_NAME, CSRF_HASH);
			fd.append('id', id);
			fd.append('title',     card.querySelector('input[name=title]').value);
			fd.append('link_url',  card.querySelector('input[name=link_url]').value);
			fd.append('caption',   card.querySelector('textarea[name=caption]').value);
			fd.append('sort_order',card.querySelector('input[name=sort_order]').value);
			saveBtn.disabled = true; saveBtn.textContent = 'Saving…';
			fetch('<?php echo base_url('ajaxcall/home_gallery_update'); ?>', {
				method: 'POST', body: fd, credentials: 'same-origin'
			}).then(function (r) { return r.json(); }).then(function (j) {
				toast((j && j.msg) || (j && j.status === '1' ? 'Saved.' : 'Save failed.'), !(j && j.status === '1'));
				if (j && j.status === '1') {
					var pos = card.querySelector('.pos');
					if (pos) pos.textContent = '#' + (card.querySelector('input[name=sort_order]').value || '0');
				}
			}).catch(function () { toast('Network error.', true); })
			.finally(function () { saveBtn.disabled = false; saveBtn.textContent = 'Save'; });
		});

		delBtn.addEventListener('click', function () {
			if (!confirm('Remove this image from the gallery?')) return;
			var fd = new FormData(); fd.append(CSRF_NAME, CSRF_HASH); fd.append('id', id);
			fetch('<?php echo base_url('ajaxcall/home_gallery_delete'); ?>', {
				method: 'POST', body: fd, credentials: 'same-origin'
			}).then(function (r) { return r.json(); }).then(function (j) {
				if (j && j.status === '1') { card.remove(); toast('Removed.'); }
				else { toast((j && j.msg) || 'Delete failed.', true); }
			}).catch(function () { toast('Network error.', true); });
		});
	}
	$$('.hg-card').forEach(bindCard);
})();
</script>