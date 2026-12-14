<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<section class="edu_admin_content">
<div class="edu_admin_right sectionHolder edu_main_wrapper">
	<div class="edu_dashboard_wrapper">
		<div class="row">
			<div class="col-12">
				<div class="page_title_box">
					<h2 class="edu_main_title">Sales dashboard</h2>
					<p class="text-muted small mb-3">Storefront orders, payments and recent revenue at a glance.</p>
				</div>
			</div>
		</div>

		<div class="row">
			<?php
			$cards = array(
				array('label' => "Today's orders",   'val' => (int)   ($kpi['today_count']   ?? 0), 'fmt' => 'num',   'css' => 'bg-primary'),
				array('label' => "Today's revenue",  'val' => (float) ($kpi['today_revenue'] ?? 0), 'fmt' => 'money', 'css' => 'bg-success'),
				array('label' => 'Month-to-date',    'val' => (float) ($kpi['mtd_revenue']   ?? 0), 'fmt' => 'money', 'css' => 'bg-info'),
				array('label' => 'Pending orders',   'val' => (int)   ($kpi['pending_count'] ?? 0), 'fmt' => 'num',   'css' => 'bg-warning'),
				array('label' => 'Paid orders (all)','val' => (int)   ($kpi['paid_count']    ?? 0), 'fmt' => 'num',   'css' => 'bg-secondary'),
			);
			foreach ($cards as $c) :
			?>
			<div class="col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
				<div class="edu_card_kpi p-3 rounded text-white <?php echo html_escape($c['css']); ?>" style="min-height:96px;">
					<div class="small text-uppercase opacity-75"><?php echo html_escape($c['label']); ?></div>
					<div class="mt-1" style="font-size:1.6rem;font-weight:700;">
						<?php echo $c['fmt'] === 'money' ? '₹ ' . number_format((float) $c['val'], 2) : (string) (int) $c['val']; ?>
					</div>
				</div>
			</div>
			<?php endforeach; ?>
		</div>

		<div class="row">
			<div class="col-12">
				<div class="card border-0 shadow-sm">
					<div class="card-body">
						<h5 class="mb-3">Last 30 days</h5>
						<canvas id="salesChart" height="80"></canvas>
					</div>
				</div>
			</div>
		</div>

		<div class="row mt-4">
			<div class="col-12">
				<div class="card border-0 shadow-sm">
					<div class="card-body">
						<div class="d-flex flex-wrap align-items-center justify-content-between mb-3" style="gap:10px;">
							<div>
								<h5 class="mb-0">Revenue by product</h5>
								<small class="text-muted">Paid orders grouped by course / product</small>
							</div>
							<div class="btn-group btn-group-sm" role="group" aria-label="Product revenue period">
								<?php
								$curRange = isset($product_range) ? $product_range : 'all';
								$ranges = array('all' => 'All time', '30d' => 'Last 30 days', 'mtd' => 'This month', 'today' => 'Today');
								foreach ($ranges as $rk => $rl) :
									$activeCls = ($curRange === $rk) ? 'btn-primary' : 'btn-outline-secondary';
								?>
								<a href="<?php echo base_url('admin/sales-dashboard?range=' . $rk); ?>" class="btn <?php echo $activeCls; ?>"><?php echo html_escape($rl); ?></a>
								<?php endforeach; ?>
							</div>
						</div>
						<?php
						$prodRows = isset($product_revenue) && is_array($product_revenue) ? $product_revenue : array();
						$grandProdRev = 0.0;
						$grandUnits = 0;
						foreach ($prodRows as $pr) {
							$grandProdRev += (float) $pr['revenue'];
							$grandUnits   += (int) $pr['units_sold'];
						}
						?>
						<?php if (empty($prodRows)) : ?>
							<div class="text-muted py-4 text-center">No paid product orders found for this period.</div>
						<?php else : ?>
							<div class="table-responsive">
								<table class="table table-hover align-middle mb-0">
									<thead class="thead-light">
										<tr>
											<th>#</th>
											<th>Product / Course</th>
											<th class="text-right">Paid Orders</th>
											<th class="text-right">Units Sold</th>
											<th class="text-right">Revenue</th>
											<th class="text-right" style="min-width:120px;">Share</th>
										</tr>
									</thead>
									<tbody>
										<?php foreach ($prodRows as $idx => $pr) :
											$revVal = (float) $pr['revenue'];
											$pct = ($grandProdRev > 0) ? round(($revVal / $grandProdRev) * 100, 1) : 0;
										?>
										<tr>
											<td><?php echo (int) ($idx + 1); ?></td>
											<td class="font-weight-bold"><?php echo html_escape($pr['product_name']); ?></td>
											<td class="text-right"><?php echo (int) $pr['orders_count']; ?></td>
											<td class="text-right"><?php echo (int) $pr['units_sold']; ?></td>
											<td class="text-right font-weight-bold">₹ <?php echo number_format($revVal, 2); ?></td>
											<td class="text-right">
												<div class="d-flex align-items-center justify-content-end" style="gap:8px;">
													<div class="progress" style="width:60px;height:6px;">
														<div class="progress-bar bg-success" role="progressbar" style="width:<?php echo min(100, max(0, $pct)); ?>%"></div>
													</div>
													<span class="small text-muted"><?php echo number_format($pct, 1); ?>%</span>
												</div>
											</td>
										</tr>
										<?php endforeach; ?>
									</tbody>
									<tfoot>
										<tr class="font-weight-bold bg-light">
											<td colspan="3" class="text-right">Total</td>
											<td class="text-right"><?php echo (int) $grandUnits; ?></td>
											<td class="text-right">₹ <?php echo number_format($grandProdRev, 2); ?></td>
											<td class="text-right">100.0%</td>
										</tr>
									</tfoot>
								</table>
							</div>
						<?php endif; ?>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>
</section>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
(function () {
	var labels  = <?php echo json_encode($chart['labels']);  ?>;
	var revenue = <?php echo json_encode($chart['revenue']); ?>;
	var orders  = <?php echo json_encode($chart['orders']);  ?>;
	var ctx = document.getElementById('salesChart');
	if (!ctx) return;
	new Chart(ctx, {
		type: 'bar',
		data: {
			labels: labels,
			datasets: [
				{ type:'line', label: 'Revenue (₹)', data: revenue, borderColor: '#7A0F0F', backgroundColor: 'rgba(122,15,15,0.1)', tension: 0.3, yAxisID: 'y' },
				{ type:'bar',  label: 'Orders',      data: orders,  backgroundColor: 'rgba(244,180,0,0.7)', yAxisID: 'y1' }
			]
		},
		options: {
			responsive: true,
			interaction: { mode: 'index', intersect: false },
			scales: {
				y:  { beginAtZero: true, position: 'left',  ticks: { callback: function(v){ return '₹' + v; } } },
				y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false } }
			}
		}
	});
})();
</script>
