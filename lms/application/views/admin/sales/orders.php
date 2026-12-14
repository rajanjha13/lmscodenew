<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<style>
.nex-feed-wrap { max-width: 100%; }
.nex-feed-pills { display:flex; flex-wrap:wrap; gap:8px; margin-top:10px; }
.nex-feed-pill {
	display:inline-flex; align-items:center; gap:6px; padding:6px 14px; border-radius:999px;
	font-size:12.5px; font-weight:600; border:1px solid transparent; cursor:pointer;
	transition: transform .12s ease, box-shadow .12s ease;
}
.nex-feed-pill:hover { transform: translateY(-1px); box-shadow:0 4px 12px rgba(15,23,42,.08); }
.nex-feed-pill.is-active { box-shadow:0 0 0 2px #1e3a5f; }
.nex-feed-toolbar { background:#fff; border-radius:12px; padding:16px; box-shadow:0 1px 3px rgba(15,23,42,.06); margin-bottom:16px; }
.nex-feed-card { background:#fff; border-radius:12px; box-shadow:0 1px 3px rgba(15,23,42,.06); overflow:hidden; }
.nex-feed-scroll { overflow-x:auto; -webkit-overflow-scrolling:touch; }
.nex-feed-table { width:100%; border-collapse:collapse; font-size:13px; }
.nex-feed-table th {
	text-align:left; padding:12px 14px; background:#f8fafc; color:#475569; font-weight:600; border-bottom:1px solid #e2e8f0; white-space:nowrap;
}
.nex-feed-table td { padding:12px 14px; border-bottom:1px solid #f1f5f9; vertical-align:top; }
.nex-feed-table tbody tr:hover { background:#fafbfc; }
.nex-feed-badge { display:inline-block; padding:3px 8px; border-radius:6px; font-size:11px; font-weight:700; letter-spacing:.02em; }
.nex-feed-foot { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px; padding:14px 16px; background:#f8fafc; border-top:1px solid #e2e8f0; font-size:13px; color:#64748b; }
.nex-feed-pager { display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
.nex-feed-pager button { min-width:36px; }
.nex-feed-muted { color:#94a3b8; font-size:12px; }
.nex-feed-loading { padding:40px; text-align:center; color:#64748b; }
.nex-feed-empty { padding:48px 24px; text-align:center; color:#64748b; }
.nex-feed-buyer strong { color:#0f172a; }
</style>
<section class="edu_admin_content">
<div class="edu_admin_right sectionHolder edu_main_wrapper nex-feed-wrap">
	<div class="edu_dashboard_wrapper">
		<div class="row align-items-center">
			<div class="col-md-8">
				<h2 class="edu_main_title">Storefront orders</h2>
				<?php $c = isset($counts) && is_array($counts) ? $counts : array('total'=>0,'pending'=>0,'paid'=>0,'failed'=>0,'cancelled'=>0,'refunded'=>0); ?>
				<div class="nex-feed-pills" id="ordersPills">
					<button type="button" class="nex-feed-pill nex-pill-all is-active" data-status="" style="background:#eef2ff;color:#3730a3;">All <span><?php echo (int) $c['total']; ?></span></button>
					<button type="button" class="nex-feed-pill" data-status="pending" style="background:#fef3c7;color:#92400e;">Pending <span><?php echo (int) $c['pending']; ?></span></button>
					<button type="button" class="nex-feed-pill" data-status="paid" style="background:#dcfce7;color:#166534;">Paid <span><?php echo (int) $c['paid']; ?></span></button>
					<button type="button" class="nex-feed-pill" data-status="failed" style="background:#fee2e2;color:#991b1b;">Failed <span><?php echo (int) $c['failed']; ?></span></button>
					<button type="button" class="nex-feed-pill" data-status="cancelled" style="background:#e5e7eb;color:#1f2937;">Cancelled <span><?php echo (int) $c['cancelled']; ?></span></button>
					<button type="button" class="nex-feed-pill" data-status="refunded" style="background:#cffafe;color:#155e75;">Refunded <span><?php echo (int) $c['refunded']; ?></span></button>
				</div>
			</div>
			<div class="col-md-4 text-md-right mt-3 mt-md-0">
				<a id="exportCsvBtn" href="#" class="btn btn-sm btn-outline-secondary"><i class="fa fa-file-csv"></i> Export CSV</a>
			</div>
		</div>
		<div id="ordersTableErr" style="display:none;margin-top:12px;padding:12px 16px;border-radius:10px;background:#fef2f2;color:#991b1b;border:1px solid #fecaca;font-size:13px;"></div>

		<form id="ordersFilterForm" class="nex-feed-toolbar row g-2 mt-3">
			<div class="col-md-2"><label class="small text-muted">Status</label>
				<select name="status" class="form-control form-control-sm">
					<option value="">All</option>
					<option value="pending">Pending</option>
					<option value="paid">Paid</option>
					<option value="failed">Failed</option>
					<option value="cancelled">Cancelled</option>
					<option value="refunded">Refunded</option>
				</select>
			</div>
			<div class="col-md-2"><label class="small text-muted">Delivery</label>
				<select name="delivery_mode" class="form-control form-control-sm">
					<option value="">All</option>
					<option value="none">None</option>
					<option value="self_pickup">Self-pickup</option>
					<option value="home_delivery">Home delivery</option>
				</select>
			</div>
			<div class="col-md-2"><label class="small text-muted">From</label>
				<input type="date" name="from_date" class="form-control form-control-sm">
			</div>
			<div class="col-md-2"><label class="small text-muted">To</label>
				<input type="date" name="to_date" class="form-control form-control-sm">
			</div>
			<div class="col-md-2"><label class="small text-muted">Search</label>
				<input type="text" name="q" class="form-control form-control-sm" placeholder="Order #, name, email">
			</div>
			<div class="col-md-2 d-flex align-items-end">
				<button type="submit" class="btn btn-sm btn-primary w-100">Apply</button>
			</div>
		</form>

		<div class="nex-feed-card">
			<div id="ordersLoading" class="nex-feed-loading" style="display:none;">Loading orders…</div>
			<div class="nex-feed-scroll">
				<table class="nex-feed-table" id="ordersTableEl">
					<thead>
						<tr>
							<th>Order #</th>
							<th>Date</th>
							<th>Buyer</th>
							<th>Items</th>
							<th>Delivery</th>
							<th>Status</th>
							<th class="text-right">Amount</th>
							<th></th>
						</tr>
					</thead>
					<tbody id="ordersFeedBody"></tbody>
				</table>
			</div>
			<div class="nex-feed-foot" id="ordersFeedFoot" style="display:none;">
				<div id="ordersRangeLabel"></div>
				<div class="nex-feed-pager">
					<label class="mb-0 small">Per page
						<select id="ordersPerPage" class="form-control form-control-sm d-inline-block" style="width:auto;display:inline-block;margin-left:6px;">
							<option value="10">10</option>
							<option value="25" selected>25</option>
							<option value="50">50</option>
							<option value="100">100</option>
						</select>
					</label>
					<button type="button" class="btn btn-sm btn-outline-secondary" id="ordersPrev">Prev</button>
					<span id="ordersPageLabel" class="small font-weight-bold text-dark"></span>
					<button type="button" class="btn btn-sm btn-outline-secondary" id="ordersNext">Next</button>
				</div>
			</div>
		</div>
	</div>
</div>
</section>

<script>
(function () {
	var baseUrl = '<?php echo rtrim(base_url(), '/'); ?>/';
	var feedUrl = '<?php echo base_url('ajaxcall/sales_orders_feed'); ?>';
	var exportUrl = '<?php echo base_url('ajaxcall/sales_orders_export'); ?>';
	var page = 1;
	var lastResp = null;

	function esc(s) {
		if (s == null || s === '') return '';
		return String(s)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;');
	}
	function deliveryLabel(m) {
		var x = String(m || '').toLowerCase();
		if (x === 'home_delivery') return 'Home delivery';
		if (x === 'self_pickup') return 'Self-pickup';
		if (x === 'none') return '—';
		return esc(m);
	}
	function statusBadge(st) {
		var s = String(st || '').toLowerCase();
		var map = {
			paid: 'background:#16a34a;color:#fff;',
			pending: 'background:#f59e0b;color:#1c1917;',
			failed: 'background:#dc2626;color:#fff;',
			cancelled: 'background:#334155;color:#fff;',
			refunded: 'background:#0891b2;color:#fff;'
		};
		var style = map[s] || 'background:#64748b;color:#fff;';
		return '<span class="nex-feed-badge" style="' + style + '">' + esc(s.toUpperCase()) + '</span>';
	}
	function filterParams() {
		var p = {};
		jQuery('#ordersFilterForm').serializeArray().forEach(function (kv) {
			if (kv.value) p[kv.name] = kv.value;
		});
		return p;
	}
	function showErr(msg) {
		var box = document.getElementById('ordersTableErr');
		if (!box) return;
		if (msg) { box.style.display = 'block'; box.textContent = msg; }
		else { box.style.display = 'none'; box.textContent = ''; }
	}
	function load() {
		var per = parseInt(jQuery('#ordersPerPage').val(), 10) || 25;
		var body = document.getElementById('ordersFeedBody');
		var loading = document.getElementById('ordersLoading');
		var foot = document.getElementById('ordersFeedFoot');
		showErr('');
		loading.style.display = 'block';
		body.innerHTML = '';
		jQuery.ajax({
			url: feedUrl,
			method: 'POST',
			dataType: 'json',
			data: jQuery.extend({ page: page, per_page: per }, filterParams())
		}).done(function (r) {
			loading.style.display = 'none';
			if (!r || !r.ok) {
				showErr((r && r.error) ? r.error : 'Invalid response from server.');
				foot.style.display = 'none';
				return;
			}
			lastResp = r;
			var rows = r.rows || [];
			if (rows.length === 0) {
				body.innerHTML = '<tr><td colspan="8"><div class="nex-feed-empty">No orders match these filters.</div></td></tr>';
			} else {
				var html = '';
				for (var i = 0; i < rows.length; i++) {
					var o = rows[i];
					var on = esc(o.order_no);
					var buyer = '';
					if (o.buyer_name) buyer += '<strong>' + esc(o.buyer_name) + '</strong>';
					else buyer += '<span class="nex-feed-muted">Guest</span>';
					if (o.buyer_email) buyer += '<br><span class="nex-feed-muted">' + esc(o.buyer_email) + '</span>';
					var detail = baseUrl + 'admin/sales-order/' + encodeURIComponent(o.order_no);
					var inv = baseUrl + 'admin/sales-invoice/' + encodeURIComponent(o.order_no);
					html += '<tr>' +
						'<td><a href="' + esc(detail) + '"><strong>' + on + '</strong></a></td>' +
						'<td>' + esc(o.created_label || '') + '</td>' +
						'<td class="nex-feed-buyer">' + buyer + '</td>' +
						'<td>' + (o.items_html || esc(String(o.items_count))) + '</td>' +
						'<td>' + deliveryLabel(o.delivery_mode) + '</td>' +
						'<td>' + statusBadge(o.status) + '</td>' +
						'<td class="text-right font-weight-bold">₹ ' + esc(Number(o.total).toFixed(2)) + '</td>' +
						'<td nowrap><a class="btn btn-xs btn-outline-primary" href="' + esc(detail) + '">View</a> ' +
						'<a class="btn btn-xs btn-outline-secondary" target="_blank" href="' + esc(inv) + '">Invoice</a></td>' +
						'</tr>';
				}
				body.innerHTML = html;
			}
			var pc = r.page_count || 1;
			var pcur = r.page || 1;
			var filt = r.filtered || 0;
			var startIdx = filt === 0 ? 0 : (pcur - 1) * (r.per_page || per) + 1;
			var endIdx = filt === 0 ? 0 : Math.min(filt, startIdx + rows.length - 1);
			document.getElementById('ordersRangeLabel').textContent =
				filt === 0 ? '0 orders' : ('Showing ' + startIdx + '–' + endIdx + ' of ' + filt + (filt !== r.total ? ' (filtered from ' + r.total + ' total)' : ''));
			document.getElementById('ordersPageLabel').textContent = 'Page ' + pcur + ' / ' + pc;
			document.getElementById('ordersPrev').disabled = pcur <= 1;
			document.getElementById('ordersNext').disabled = pcur >= pc;
			foot.style.display = 'flex';
		}).fail(function (xhr) {
			loading.style.display = 'none';
			showErr('Failed to load orders (HTTP ' + xhr.status + ').');
			foot.style.display = 'none';
		});
	}

	// jQuery is in admin_footer (after this markup). Use DOMContentLoaded so we run
	// right after footer scripts parse — window "load" would wait on Translate/MathJax/CDN and can stall forever.
	document.addEventListener('DOMContentLoaded', function () {
		if (typeof jQuery === 'undefined') {
			showErr('jQuery did not load; check admin_footer script paths.');
			return;
		}
		jQuery(function () {
			load();
			jQuery('#ordersFilterForm').on('submit', function (e) {
				e.preventDefault();
				page = 1;
				load();
			});
			jQuery('#ordersPills').on('click', '.nex-feed-pill', function () {
				var s = jQuery(this).data('status');
				if (s === undefined) s = '';
				jQuery('#ordersFilterForm select[name=status]').val(s);
				jQuery('#ordersPills .nex-feed-pill').removeClass('is-active');
				jQuery(this).addClass('is-active');
				page = 1;
				load();
			});
			jQuery('#exportCsvBtn').on('click', function (e) {
				e.preventDefault();
				var qs = jQuery.param(jQuery.extend({ scope: 'all' }, filterParams()));
				window.location = exportUrl + '?' + qs;
			});
			jQuery('#ordersPerPage').on('change', function () { page = 1; load(); });
			jQuery('#ordersPrev').on('click', function () { if (page > 1) { page--; load(); } });
			jQuery('#ordersNext').on('click', function () {
				if (lastResp && lastResp.page_count && page < lastResp.page_count) { page++; load(); }
			});
		});
	});
})();
</script>
