<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<style>
	.lib-wrap { padding: 6px 0 40px; }
	.lib-hero {
		background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
		color: #fff; border-radius: 16px; padding: 22px 26px; margin-bottom: 22px;
		display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;
	}
	.lib-hero h2 { margin: 0; font-weight: 700; color: #ffffff !important; }
	.lib-hero h2 i { color: #ffffff; }
	.lib-hero .lead { opacity: 0.85; max-width: 620px; margin-top: 4px; font-size: 14px; color: #e2e8f0; }
	.lib-grid { display: grid; gap: 16px; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); }
	.lib-card {
		background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 18px;
		display: flex; flex-direction: column; gap: 10px; transition: all .2s;
	}
	.lib-card:hover { box-shadow: 0 6px 18px -4px rgba(15,23,42,0.1); transform: translateY(-2px); }
	.lib-card .top { display: flex; align-items: center; gap: 12px; }
	.lib-card .icon-tile {
		width: 46px; height: 46px; border-radius: 12px; display: flex; align-items: center; justify-content: center;
		font-size: 22px; color: #0f172a;
	}
	.lib-card h4 { margin: 0; font-size: 16px; font-weight: 700; color: #0f172a; }
	.lib-card .stats { display: flex; gap: 14px; font-size: 12px; color: #64748b; }
	.lib-card .stats span strong { color: #0f172a; font-size: 13px; }
	.lib-card .actions { display: flex; gap: 8px; margin-top: auto; }
	.lib-card .actions a, .lib-card .actions button {
		flex: 1; padding: 7px 10px; border-radius: 8px; font-size: 12px; font-weight: 600; text-align: center;
		text-decoration: none; border: 1px solid #e2e8f0; background: #f8fafc; color: #1e293b; cursor: pointer;
	}
	.lib-card .actions a:hover, .lib-card .actions button:hover { background: #0f172a; color: #fff; border-color: #0f172a; }
	.lib-card .actions .danger:hover { background: #b91c1c; color: #fff; border-color: #b91c1c; }
	.lib-status { display: inline-flex; align-items: center; gap: 6px; font-size: 11px; font-weight: 600;
		padding: 3px 10px; border-radius: 999px; }
	.lib-status.on  { background: #dcfce7; color: #15803d; }
	.lib-status.off { background: #fee2e2; color: #b91c1c; }
	.lib-empty { background: #fff; border: 2px dashed #cbd5e1; border-radius: 14px; padding: 50px 30px; text-align: center; color: #64748b; }
	.lib-empty h3 { margin: 0 0 8px; color: #1e293b; font-weight: 700; }
	.lib-toast { position: fixed; bottom: 24px; right: 24px; background: #0f172a; color: #fff; padding: 12px 18px;
		border-radius: 10px; opacity: 0; transform: translateY(8px); transition: all .25s ease; z-index: 9999; font-size: 14px; }
	.lib-toast.show { opacity: 1; transform: translateY(0); }
	.lib-toast.error { background: #b91c1c; }
</style>

<section class="edu_admin_content">
<div class="edu_admin_right sectionHolder edu_main_wrapper">
	<div class="edu_dashboard_wrapper lib-wrap">

		<div class="lib-hero">
			<div>
				<h2 style="display:flex;align-items:center;gap:10px;">
					<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
						<path d="M3 5.5A1.5 1.5 0 0 1 4.5 4H10a2 2 0 0 1 2 2v13"/>
						<path d="M21 5.5A1.5 1.5 0 0 0 19.5 4H14a2 2 0 0 0-2 2v13"/>
						<path d="M3 5.5V18a1 1 0 0 0 1 1h7"/>
						<path d="M21 5.5V18a1 1 0 0 1-1 1h-7"/>
					</svg>
					E - Library Manager
				</h2>
				<p class="lead">Add courses, organise them by semester / paper / module, and link out to PDFs or Drive files. The public storefront <code>/free-books</code> page picks these up automatically.</p>
			</div>
			<a href="<?php echo base_url('admin/free-library/edit'); ?>" class="btn btn-light">
				<i class="fas fa-plus"></i> New course
			</a>
		</div>

		<?php if (empty($rows)) : ?>
			<div class="lib-empty">
				<h3>No courses yet</h3>
				<p>Add your first free-library course to get started — it'll show up at <code>/free-books</code> on your storefront.</p>
				<a href="<?php echo base_url('admin/free-library/edit'); ?>" class="btn btn-primary mt-3">
					<i class="fas fa-plus"></i> Create first course
				</a>
			</div>
		<?php else : ?>
			<div class="lib-grid">
				<?php foreach ($rows as $r) : ?>
					<div class="lib-card" data-id="<?php echo (int) $r['id']; ?>">
						<div class="top">
							<div class="icon-tile" style="background: <?php echo html_escape($r['accent_color'] ?: '#facc15'); ?>;">
								<i class="fas <?php echo html_escape($r['icon'] ?: 'fa-graduation-cap'); ?>"></i>
							</div>
							<div style="flex:1;">
								<h4><?php echo html_escape($r['name']); ?></h4>
								<span class="lib-status <?php echo (int) $r['status'] === 1 ? 'on' : 'off'; ?>">
									<i class="fas fa-circle" style="font-size:6px;"></i>
									<?php echo (int) $r['status'] === 1 ? 'Visible' : 'Hidden'; ?>
								</span>
							</div>
						</div>
						<?php if (!empty($r['description'])) : ?>
							<div style="font-size: 13px; color: #475569; line-height: 1.4;">
								<?php echo html_escape(mb_substr((string) $r['description'], 0, 110)); ?><?php echo mb_strlen((string) $r['description']) > 110 ? '…' : ''; ?>
							</div>
						<?php endif; ?>
						<div class="stats">
							<span><strong><?php echo (int) $r['section_count']; ?></strong> sections</span>
							<span><strong><?php echo (int) $r['resource_count']; ?></strong> files</span>
							<span><code>/<?php echo html_escape($r['slug']); ?></code></span>
						</div>
						<div class="actions">
							<a href="<?php echo base_url('admin/free-library/edit/' . (int) $r['id']); ?>">
								<i class="fas fa-pen"></i> Manage
							</a>
							<button type="button" onclick="libToggleCourse(<?php echo (int) $r['id']; ?>, <?php echo (int) $r['status'] === 1 ? 0 : 1; ?>, this)">
								<i class="fas fa-eye<?php echo (int) $r['status'] === 1 ? '-slash' : ''; ?>"></i>
								<?php echo (int) $r['status'] === 1 ? 'Hide' : 'Show'; ?>
							</button>
							<button type="button" class="danger" onclick="libDeleteCourse(<?php echo (int) $r['id']; ?>, '<?php echo html_escape(addslashes($r['name'])); ?>')">
								<i class="fas fa-trash"></i>
							</button>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

	</div>
</div>
</section>

<div class="lib-toast" id="libToast"></div>

<script>
/* The E-Library AJAX endpoints are protected by CodeIgniter CSRF validation.
 * Use the server-rendered token because the matching cookie is HttpOnly. */
var libCsrfName = '<?php echo $this->security->get_csrf_token_name(); ?>';
var libCsrfValue = '<?php echo $this->security->get_csrf_hash(); ?>';
function libToast(msg, isErr) {
	var t = document.getElementById('libToast');
	t.textContent = msg; t.classList.toggle('error', !!isErr); t.classList.add('show');
	clearTimeout(t._h); t._h = setTimeout(function () { t.classList.remove('show'); }, 3000);
}
function libToggleCourse(id, newStatus, btn) {
	btn.disabled = true;
	var fd = new FormData(); fd.append('id', id); fd.append('status', newStatus);
	fd.append(libCsrfName, libCsrfValue);
	fetch('<?php echo base_url('ajaxcall/library_course_toggle'); ?>', { method: 'POST', body: fd, credentials: 'same-origin' })
		.then(function (r) { if (!r.ok) throw new Error('The server could not update this course.'); return r.json(); }).then(function (j) {
			if (j && j.status === '1') { libToast('Visibility updated.'); setTimeout(function(){ location.reload(); }, 600); }
			else libToast((j && j.msg) || 'Failed', true);
		}).catch(function () { libToast('Network error', true); }).finally(function () { btn.disabled = false; });
}
function libDeleteCourse(id, name) {
	if (!confirm('Delete "' + name + '" with all its sections & files?\nThis cannot be undone.')) return;
	var fd = new FormData(); fd.append('id', id);
	fd.append(libCsrfName, libCsrfValue);
	fetch('<?php echo base_url('ajaxcall/library_course_delete'); ?>', { method: 'POST', body: fd, credentials: 'same-origin' })
		.then(function (r) { if (!r.ok) throw new Error('The server could not delete this course.'); return r.json(); }).then(function (j) {
			if (j && j.status === '1') { libToast('Course deleted.'); setTimeout(function(){ location.reload(); }, 600); }
			else libToast((j && j.msg) || 'Failed', true);
		}).catch(function () { libToast('Network error', true); });
}
</script>
