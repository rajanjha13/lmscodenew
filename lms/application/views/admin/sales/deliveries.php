<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<section class="edu_admin_content">
<div class="edu_admin_right sectionHolder edu_main_wrapper">
	<div class="edu_dashboard_wrapper">
		<div class="row align-items-center">
			<div class="col-md-8">
				<h2 class="edu_main_title">Home-delivery orders</h2>
				<p class="text-muted small">Only paid orders with <code>delivery_mode = home_delivery</code>. Use the export to print packing slips.</p>
			</div>
			<div class="col-md-4 text-md-right">
				<a id="exportCsvBtn" href="#" class="btn btn-sm btn-outline-secondary"><i class="fa fa-file-csv"></i> Export CSV</a>
			</div>
		</div>

		<div class="card border-0 shadow-sm mb-3">
			<div class="card-body">
				<form id="ordersFilterForm" class="row g-2">
					<div class="col-md-3"><label class="small">From</label><input type="date" name="from_date" class="form-control form-control-sm"></div>
					<div class="col-md-3"><label class="small">To</label><input type="date" name="to_date" class="form-control form-control-sm"></div>
					<div class="col-md-4"><label class="small">Search</label><input type="text" name="q" class="form-control form-control-sm" placeholder="Order #, name, email, pincode"></div>
					<div class="col-md-2 d-flex align-items-end"><button type="submit" class="btn btn-sm btn-primary w-100">Apply</button></div>
				</form>
			</div>
		</div>

		<div class="card border-0 shadow-sm">
			<div class="card-body">
				<table id="ordersTable" class="table table-striped table-bordered" style="width:100%">
					<thead>
						<tr><th>Order #</th><th>Date</th><th>Buyer</th><th>Items</th><th>Address</th><th>City / Pin</th><th class="text-right">Amount</th><th></th></tr>
					</thead>
				</table>
			</div>
		</div>
	</div>
</div>
</section>

<script>
(function () {
	var dt;
	function buildParams(extra) {
		var p = { delivery_mode: 'home_delivery', status: 'paid' };
		jQuery('#ordersFilterForm').serializeArray().forEach(function (kv) { if (kv.value) p[kv.name] = kv.value; });
		if (extra) Object.assign(p, extra);
		return p;
	}
	document.addEventListener('DOMContentLoaded', function () {
		if (typeof jQuery === 'undefined') {
			return;
		}
		jQuery(function () {
			dt = jQuery('#ordersTable').DataTable({
				processing: true, serverSide: true, searching: false,
				order: [[1, 'desc']],
				ajax: function (d, cb) {
					jQuery.post('<?php echo base_url('ajaxcall/sales_deliveries_table'); ?>',
						Object.assign({}, buildParams(), d),
						function (r) { cb(r); }, 'json');
				},
				columns: [
					{ data: 0 },
					{ data: 1 },
					{ data: 2 },
					{ data: 3 },
					{ data: 4 },
					{ data: 5 },
					{ data: 6, className: 'text-right' },
					{ data: 7, orderable: false, searchable: false }
				]
			});
			jQuery('#ordersFilterForm').on('submit', function (e) { e.preventDefault(); dt.ajax.reload(); });
			jQuery('#exportCsvBtn').on('click', function (e) {
				e.preventDefault();
				var qs = jQuery.param(buildParams({ scope: 'deliveries' }));
				window.location = '<?php echo base_url('ajaxcall/sales_orders_export'); ?>?' + qs;
			});
		});
	});
})();
</script>
