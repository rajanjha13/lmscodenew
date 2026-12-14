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
	.hg-add input[type=file] { flex:1 1 220px; }
	.hg-add input[type=text] { flex:1 1 220px; padding: 8px 10px; border:1px solid #e2e8f0; border-radius: 8px; }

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
				<input type="file" name="image" accept="image/*" <?php echo $key === 'featured' ? '' : 'required'; ?>>
				<input type="text" name="title" placeholder="Optional title (shown on hover)">
				<input type="text" name="link_url" placeholder="<?php echo $key === 'featured' ? 'YouTube URL, or optional click URL' : 'Optional click URL (https://)'; ?>">
				<button type="submit" class="btn btn-primary"><i class="fas fa-plus"></i> <?php echo $key === 'featured' ? 'Add banner' : ($key === 'achievers' ? 'Add achiever' : 'Add gallery image'); ?></button>
			</form>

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

	// Tabs
	$$('#hgTabs .tab').forEach(function (btn) {
		btn.addEventListener('click', function () {
			$$('#hgTabs .tab').forEach(function (b) { b.classList.remove('active'); });
			$$('.hg-section').forEach(function (s) { s.classList.remove('active'); });
			btn.classList.add('active');
			var sec = document.getElementById(btn.getAttribute('data-target'));
			if (sec) sec.classList.add('active');
		});
	});

	function csrf() { return ''; /* CodeIgniter session-cookie auth, no CSRF token needed for same-origin */ }

	// Add new item
	$$('form[data-add]').forEach(function (f) {
		f.addEventListener('submit', function (ev) {
			ev.preventDefault();
			var btn = f.querySelector('button[type=submit]');
			btn.disabled = true; btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Uploading…';
			var fd = new FormData(f); fd.append(CSRF_NAME, CSRF_HASH);
			fetch('<?php echo base_url('ajaxcall/home_gallery_save'); ?>', {
				method: 'POST', body: fd, credentials: 'same-origin'
			}).then(function (r) { return r.json(); }).then(function (j) {
				if (j && j.status === '1') {
					toast('Added.');
					setTimeout(function () { window.location.reload(); }, 600);
				} else {
					toast((j && j.msg) || 'Upload failed.', true);
				}
			}).catch(function (e) { toast('Network error: ' + e, true); })
			.finally(function () {
			btn.disabled = false; btn.innerHTML = '<i class="fas fa-plus"></i> Add item';
			});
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