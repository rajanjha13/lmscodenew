<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<section class="edu_admin_content">
<div class="edu_admin_right sectionHolder edu_main_wrapper">
	<div class="edu_dashboard_wrapper">
		<?php if ($this->session->flashdata('success')): ?>
			<div class="alert alert-success" role="alert" style="font-size:13px; border-radius:8px; margin-bottom:15px; padding:10px 14px; background:#dcfce7; color:#166534; border:1px solid #bbf7d0;">
				<strong>Success!</strong> <?php echo $this->session->flashdata('success'); ?>
			</div>
		<?php endif; ?>
		<?php if ($this->session->flashdata('error')): ?>
			<div class="alert alert-danger" role="alert" style="font-size:13px; border-radius:8px; margin-bottom:15px; padding:10px 14px; background:#fee2e2; color:#991b1b; border:1px solid #fecaca;">
				<strong>Error!</strong> <?php echo $this->session->flashdata('error'); ?>
			</div>
		<?php endif; ?>
		<?php if ($this->session->flashdata('info')): ?>
			<div class="alert alert-info" role="alert" style="font-size:13px; border-radius:8px; margin-bottom:15px; padding:10px 14px; background:#e0f2fe; color:#0369a1; border:1px solid #bae6fd;">
				<?php echo $this->session->flashdata('info'); ?>
			</div>
		<?php endif; ?>

		<div class="row align-items-center mb-3">
			<div class="col-md-8">
				<h2 class="edu_main_title">Order <?php echo html_escape($order['order_no']); ?></h2>
				<p class="text-muted small mb-0">Placed <?php echo html_escape(date('d M Y, H:i', strtotime($order['created_at']))); ?></p>
			</div>
			<div class="col-md-4 text-md-right">
				<a href="<?php echo base_url('admin/sales-invoice/' . urlencode($order['order_no'])); ?>" target="_blank" class="btn btn-sm btn-outline-primary"><i class="fa fa-file-pdf"></i> Invoice</a>
				<a href="<?php echo base_url('admin/sales-orders'); ?>" class="btn btn-sm btn-outline-secondary">All orders</a>
			</div>
		</div>

		<div class="row">
			<div class="col-md-8">
				<div class="card border-0 shadow-sm mb-3">
					<div class="card-body">
						<h5>Items</h5>
						<table class="table table-sm">
							<thead><tr><th>#</th><th>Course</th><th>Mode</th><th class="text-right">Unit</th><th class="text-right">Add-ons</th><th class="text-right">Line</th></tr></thead>
							<tbody>
								<?php foreach ($items as $i => $it): ?>
								<tr>
									<td><?php echo (int) ($i + 1); ?></td>
									<td>
										<?php echo html_escape($it['course_name']); ?>
										<?php
										if (!empty($it['selections_json'])) {
											$sel = json_decode($it['selections_json'], true);
											if (!empty($sel['variant']['title'])) {
												echo ' <span class="badge badge-secondary" style="background:#e2e8f0;color:#334155;padding:3px 6px;font-size:11px;font-weight:600;border-radius:4px;margin-left:4px;">' . html_escape($sel['variant']['title']) . '</span>';
											}
										}
										?>
									</td>
									<td><?php echo html_escape($it['mode'] ?? '—'); ?></td>
									<td class="text-right">₹ <?php echo number_format((float) $it['unit_price'], 2); ?></td>
									<td class="text-right">₹ <?php echo number_format((float) $it['addons_total'], 2); ?></td>
									<td class="text-right">₹ <?php echo number_format((float) $it['line_total'], 2); ?></td>
								</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
						<div class="row mt-3">
							<div class="col-md-6 offset-md-6">
								<table class="table table-sm">
									<tr><td>Subtotal</td><td class="text-right">₹ <?php echo number_format((float) $order['subtotal'], 2); ?></td></tr>
									<?php if ((float) $order['discount'] > 0): ?>
									<tr><td>Discount</td><td class="text-right">- ₹ <?php echo number_format((float) $order['discount'], 2); ?></td></tr>
									<?php endif; ?>
									<?php if ((float) $order['tax'] > 0): ?>
									<tr><td>Tax</td><td class="text-right">₹ <?php echo number_format((float) $order['tax'], 2); ?></td></tr>
									<?php endif; ?>
									<tr><th>Total</th><th class="text-right">₹ <?php echo number_format((float) $order['total'], 2); ?></th></tr>
								</table>
							</div>
						</div>
					</div>
				</div>
				<?php if (!empty($addons)): ?>
				<div class="card border-0 shadow-sm">
					<div class="card-body">
						<h5>Add-ons</h5>
						<ul class="list-unstyled small mb-0">
							<?php foreach ($addons as $a): ?>
								<li>• <strong><?php echo html_escape($a['type']); ?></strong>: <?php echo html_escape($a['label']); ?> · qty <?php echo (int) $a['qty']; ?> · ₹ <?php echo number_format((float) $a['total'], 2); ?></li>
							<?php endforeach; ?>
						</ul>
					</div>
				</div>
				<?php endif; ?>
			</div>
			<div class="col-md-4">
				<div class="card border-0 shadow-sm mb-3">
					<div class="card-body">
						<h6 class="text-uppercase text-muted small" style="font-weight:700; letter-spacing:0.05em;">Status</h6>
						<p class="mb-1"><strong><?php echo html_escape(strtoupper($order['status'])); ?></strong></p>
						<p class="mb-1 small">Gateway: <?php echo html_escape((string) $order['gateway']); ?></p>
						<p class="mb-2 small">Payment id: <code><?php echo html_escape((string) ($order['gateway_payment_id'] ?? '—')); ?></code></p>
						
						<hr class="my-2" style="border-top:1px solid #f1f5f9;">
						
						<form action="<?php echo base_url('admin/sales-order-update'); ?>" method="post" class="mt-2">
							<input type="hidden" name="order_id" value="<?php echo (int) $order['id']; ?>">
							<div class="form-group mb-2">
								<label class="small text-muted mb-1" style="font-weight:600;">Update Status</label>
								<select name="status" class="form-control form-control-sm" style="font-size:12px; height:auto; padding:5px 8px; border-radius:4px;">
									<option value="pending" <?php echo $order['status'] === 'pending' ? 'selected' : ''; ?>>PENDING</option>
									<option value="paid" <?php echo $order['status'] === 'paid' ? 'selected' : ''; ?>>PAID</option>
									<option value="failed" <?php echo $order['status'] === 'failed' ? 'selected' : ''; ?>>FAILED</option>
									<option value="cancelled" <?php echo $order['status'] === 'cancelled' ? 'selected' : ''; ?>>CANCELLED</option>
									<option value="refunded" <?php echo $order['status'] === 'refunded' ? 'selected' : ''; ?>>REFUNDED</option>
								</select>
							</div>
							<button type="submit" class="btn btn-xs btn-primary w-100" style="font-size:11.5px; font-weight:600; padding:6px; background:#1e3a8a; border-color:#1e3a8a;">Save Changes</button>
						</form>
					</div>
				</div>
				<div class="card border-0 shadow-sm mb-3">
					<div class="card-body">
						<h6 class="text-uppercase text-muted small">Buyer</h6>
						<p class="mb-1"><?php echo html_escape((string) $order['name']); ?></p>
						<p class="mb-1 small"><?php echo html_escape((string) $order['email']); ?></p>
						<p class="mb-1 small"><?php echo html_escape((string) $order['phone']); ?></p>
					</div>
				</div>
				<?php if (!empty($shipping)): ?>
				<div class="card border-0 shadow-sm">
					<div class="card-body">
						<h6 class="text-uppercase text-muted small">Shipping (<?php echo html_escape((string) $shipping['mode']); ?>)</h6>
						<?php if ($shipping['mode'] === 'self_pickup'): ?>
							<p class="mb-1 small">Pickup at: <strong><?php echo html_escape((string) ($shipping['pickup_location'] ?? '')); ?></strong></p>
						<?php else: ?>
							<p class="mb-1"><?php echo html_escape((string) $shipping['recipient_name']); ?></p>
							<p class="mb-1 small"><?php echo html_escape(trim(implode(', ', array_filter(array($shipping['address_line1'], $shipping['address_line2']))))); ?></p>
							<p class="mb-1 small"><?php echo html_escape((string) $shipping['city']); ?>, <?php echo html_escape((string) $shipping['state']); ?> — <?php echo html_escape((string) $shipping['pincode']); ?></p>
							<p class="mb-1 small">Courier: <?php echo html_escape((string) ($shipping['courier'] ?? '—')); ?> · Tracking: <code><?php echo html_escape((string) ($shipping['tracking_no'] ?? '—')); ?></code></p>
						<?php endif; ?>
					</div>
				</div>
				<?php endif; ?>
			</div>
		</div>
	</div>
</div>
</section>
