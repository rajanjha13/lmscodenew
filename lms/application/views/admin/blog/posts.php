<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<style>
.nex-blog-wrap { max-width: 100%; }
.nex-blog-pills { display:flex; flex-wrap:wrap; gap:8px; margin-top:10px; }
.nex-blog-pill {
	display:inline-flex; align-items:center; padding:6px 14px; border-radius:999px;
	font-size:12.5px; font-weight:600; border:1px solid transparent;
}
.nex-blog-toolbar { background:#fff; border-radius:12px; padding:16px; box-shadow:0 1px 3px rgba(15,23,42,.06); margin-bottom:16px; }
.nex-blog-card { background:#fff; border-radius:12px; box-shadow:0 1px 3px rgba(15,23,42,.06); overflow:hidden; }
.nex-blog-scroll { overflow-x:auto; -webkit-overflow-scrolling:touch; }
.nex-blog-table { width:100%; border-collapse:collapse; font-size:13px; }
.nex-blog-table th {
	text-align:left; padding:12px 14px; background:#f8fafc; color:#475569; font-weight:600; border-bottom:1px solid #e2e8f0; white-space:nowrap;
}
.nex-blog-table td { padding:12px 14px; border-bottom:1px solid #f1f5f9; vertical-align:top; }
.nex-blog-table tbody tr:hover { background:#fafbfc; }
.nex-blog-foot { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px; padding:14px 16px; background:#f8fafc; border-top:1px solid #e2e8f0; font-size:13px; color:#64748b; }
.nex-blog-pager { display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
.nex-blog-loading { padding:40px; text-align:center; color:#64748b; }
.nex-blog-empty { padding:48px 24px; text-align:center; color:#64748b; }
.nex-blog-title a { color:#0f172a; font-weight:600; }
.nex-blog-slug { font-size:11px; color:#94a3b8; margin-top:2px; }
</style>
<section class="edu_admin_content">
<div class="edu_admin_right sectionHolder edu_main_wrapper nex-blog-wrap">
	<div class="edu_dashboard_wrapper">
		<div class="row align-items-center">
			<div class="col-md-8">
				<h2 class="edu_main_title">Blog posts</h2>
				<?php
					$total = isset($total_posts) ? (int) $total_posts : 0;
					$pub   = isset($pub_posts)   ? (int) $pub_posts   : 0;
					$dft   = isset($draft_posts) ? (int) $draft_posts : 0;
				?>
				<div class="nex-blog-pills">
					<span class="nex-blog-pill" style="background:#eef2ff;color:#3730a3;">Total <?php echo $total; ?></span>
					<span class="nex-blog-pill" style="background:#dcfce7;color:#166534;">Published <?php echo $pub; ?></span>
					<span class="nex-blog-pill" style="background:#f3f4f6;color:#374151;">Drafts <?php echo $dft; ?></span>
				</div>
			</div>
			<div class="col-md-4 text-md-right mt-3 mt-md-0">
				<a href="<?php echo base_url('admin/blog-edit'); ?>" class="btn btn-sm btn-primary"><i class="fa fa-plus"></i> New post</a>
			</div>
		</div>
		<div id="blogTableErr" style="display:none;margin-top:12px;padding:12px 16px;border-radius:10px;background:#fef2f2;color:#991b1b;border:1px solid #fecaca;font-size:13px;"></div>

		<form id="blogFilterForm" class="nex-blog-toolbar row g-2 mt-3">
                <input type="hidden" id="blogCsrfToken" name="<?php echo $this->security->get_csrf_token_name(); ?>" value="<?php echo $this->security->get_csrf_hash(); ?>">
			<div class="col-md-3"><label class="small text-muted">Status</label>
				<select name="status" class="form-control form-control-sm">
					<option value="">All</option>
					<option value="published">Published</option>
					<option value="draft">Draft</option>
				</select>
			</div>
			<div class="col-md-3"><label class="small text-muted">Category</label>
				<select name="category_id" class="form-control form-control-sm">
					<option value="">All categories</option>
					<?php foreach ($categories as $c): ?>
						<option value="<?php echo (int) $c['id']; ?>"><?php echo html_escape($c['name']); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="col-md-4"><label class="small text-muted">Search</label>
				<input type="text" name="q" class="form-control form-control-sm" placeholder="Title, excerpt">
			</div>
			<div class="col-md-2 d-flex align-items-end">
				<button type="submit" class="btn btn-sm btn-primary w-100">Apply</button>
			</div>
		</form>

		<div class="nex-blog-card">
			<div id="blogLoading" class="nex-blog-loading" style="display:none;">Loading posts…</div>
			<div class="nex-blog-scroll">
				<table class="nex-blog-table">
					<thead>
						<tr>
							<th>Title</th>
							<th>Category</th>
							<th>Status</th>
							<th>Published</th>
							<th>Views</th>
							<th></th>
						</tr>
					</thead>
					<tbody id="blogFeedBody"></tbody>
				</table>
			</div>
			<div class="nex-blog-foot" id="blogFeedFoot" style="display:none;">
				<div id="blogRangeLabel"></div>
				<div class="nex-blog-pager">
					<label class="mb-0 small">Per page
						<select id="blogPerPage" class="form-control form-control-sm d-inline-block" style="width:auto;display:inline-block;margin-left:6px;">
							<option value="10">10</option>
							<option value="25" selected>25</option>
							<option value="50">50</option>
							<option value="100">100</option>
						</select>
					</label>
					<button type="button" class="btn btn-sm btn-outline-secondary" id="blogPrev">Prev</button>
					<span id="blogPageLabel" class="small font-weight-bold text-dark"></span>
					<button type="button" class="btn btn-sm btn-outline-secondary" id="blogNext">Next</button>
				</div>
			</div>
		</div>
	</div>
</div>
</section>

<script>
(function () {
	'use strict';
	var baseUrl    = '<?php echo rtrim(base_url(), '/'); ?>/';
	var feedUrl    = '<?php echo base_url('ajaxcall/blog_posts_feed'); ?>';
	var deleteUrl  = '<?php echo base_url('ajaxcall/blog_post_delete'); ?>';
	var page       = 1;
	var lastResp   = null;

	function esc(s) {
		if (s == null || s === '') return '';
		return String(s)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;');
	}

	function showErr(msg) {
		var box = document.getElementById('blogTableErr');
		if (!box) return;
		if (msg) { box.style.display = 'block'; box.textContent = msg; }
		else      { box.style.display = 'none';  box.textContent = ''; }
	}

	function getFilterParams() {
		var form = document.getElementById('blogFilterForm');
		if (!form) return {};
		var data = {};
		var elems = form.elements;
		for (var i = 0; i < elems.length; i++) {
			if (elems[i].name && elems[i].value) data[elems[i].name] = elems[i].value;
		}
		return data;
	}

	function load() {
		var perEl   = document.getElementById('blogPerPage');
		var per     = perEl ? (parseInt(perEl.value, 10) || 25) : 25;
		var body    = document.getElementById('blogFeedBody');
		var loading = document.getElementById('blogLoading');
		var foot    = document.getElementById('blogFeedFoot');

		showErr('');
		if (loading) loading.style.display = 'block';
		if (body)    body.innerHTML = '';

		var params  = Object.assign({ page: page, per_page: per }, getFilterParams());
		var fd      = new FormData();
		Object.keys(params).forEach(function (k) { fd.append(k, params[k]); });
                var csrfEl = document.getElementById("blogCsrfToken");
                if (csrfEl) fd.append(csrfEl.name, csrfEl.value);

		fetch(feedUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
			.then(function (res) { return res.json(); })
			.then(function (r) {
				if (loading) loading.style.display = 'none';
				if (!r || !r.ok) {
					showErr((r && r.error) ? r.error : 'Invalid response from server.');
					if (foot) foot.style.display = 'none';
					return;
				}
				lastResp = r;
				var rows = r.rows || [];
				if (rows.length === 0) {
					if (body) body.innerHTML = '<tr><td colspan="6"><div class="nex-blog-empty">No posts yet. <a href="' + baseUrl + 'admin/blog-edit">Create the first post →</a></div></td></tr>';
				} else {
					var html = '';
					for (var i = 0; i < rows.length; i++) {
						var p   = rows[i];
						var edit = baseUrl + 'admin/blog-edit/' + p.id;
						var st  = (p.status === 'published')
							? '<span class="badge badge-success">Published</span>'
							: '<span class="badge badge-secondary">Draft</span>';
						html += '<tr>' +
							'<td class="nex-blog-title"><a href="' + esc(edit) + '">' + esc(p.title) + '</a>' +
							'<div class="nex-blog-slug">/' + esc(p.slug) + '</div></td>' +
							'<td>' + (p.category_name ? esc(p.category_name) : '—') + '</td>' +
							'<td>' + st + '</td>' +
							'<td>' + esc(p.published_label || '') + '</td>' +
							'<td>' + esc(String(p.view_count)) + '</td>' +
							'<td nowrap>' +
							'<a class="btn btn-xs btn-outline-primary" href="' + esc(edit) + '">Edit</a> ' +
							'<a class="btn btn-xs btn-outline-danger blog-delete-btn" data-id="' + esc(String(p.id)) + '" href="javascript:void(0)">Delete</a>' +
							'</td></tr>';
					}
					if (body) body.innerHTML = html;
				}
				var pc  = r.page_count || 1;
				var pcur = r.page || 1;
				var filt = r.filtered || 0;
				var s   = filt === 0 ? 0 : (pcur - 1) * (r.per_page || per) + 1;
				var en  = filt === 0 ? 0 : Math.min(filt, s + rows.length - 1);
				var rl  = document.getElementById('blogRangeLabel');
				var pl  = document.getElementById('blogPageLabel');
				var bp  = document.getElementById('blogPrev');
				var bn  = document.getElementById('blogNext');
				if (rl) rl.textContent = filt === 0 ? '0 posts' : ('Showing ' + s + '–' + en + ' of ' + filt + (filt !== r.total ? ' (filtered from ' + r.total + ' total)' : ''));
				if (pl) pl.textContent = 'Page ' + pcur + ' / ' + pc;
				if (bp) bp.disabled = pcur <= 1;
				if (bn) bn.disabled = pcur >= pc;
				if (foot) foot.style.display = 'flex';
			})
			.catch(function (err) {
				if (loading) loading.style.display = 'none';
				showErr('Network error: ' + (err.message || String(err)));
				if (foot) foot.style.display = 'none';
			});
	}

	function deletePost(id) {
		if (!id || !confirm('Delete this post permanently?')) return;
		var fd = new FormData();
		fd.append('id', id);
                var csrfEl = document.getElementById("blogCsrfToken");
                if (csrfEl) fd.append(csrfEl.name, csrfEl.value);
		fetch(deleteUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
			.then(function () { load(); })
			.catch(function (err) { alert('Delete failed: ' + err.message); });
	}

	function init() {
		load();

		var filterForm = document.getElementById('blogFilterForm');
		if (filterForm) {
			filterForm.addEventListener('submit', function (e) {
				e.preventDefault(); page = 1; load();
			});
		}

		var perEl = document.getElementById('blogPerPage');
		if (perEl) perEl.addEventListener('change', function () { page = 1; load(); });

		var prevEl = document.getElementById('blogPrev');
		if (prevEl) prevEl.addEventListener('click', function () { if (page > 1) { page--; load(); } });

		var nextEl = document.getElementById('blogNext');
		if (nextEl) nextEl.addEventListener('click', function () {
			if (lastResp && lastResp.page_count && page < lastResp.page_count) { page++; load(); }
		});

		/* Delete button — delegated since rows are dynamic */
		var feedBody = document.getElementById('blogFeedBody');
		if (feedBody) {
			feedBody.addEventListener('click', function (e) {
				var btn = e.target.closest('.blog-delete-btn');
				if (btn) { e.preventDefault(); deletePost(btn.getAttribute('data-id')); }
			});
		}
	}

	/* Run after ALL scripts have loaded (including admin_footer.php jQuery/CKEditor) */
	if (document.readyState === 'complete') {
		init();
	} else {
		window.addEventListener('load', init);
	}
})();
</script>
