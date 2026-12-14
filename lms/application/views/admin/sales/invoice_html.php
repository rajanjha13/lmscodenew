<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<!DOCTYPE html>
<html><head>
<meta charset="utf-8">
<title>Invoice <?php echo html_escape($order['order_no']); ?></title>
<style>
body { font-family: 'Helvetica', Arial, sans-serif; color:#222; font-size:12px; }
.container { width: 720px; margin: 16px auto; padding: 24px; border:1px solid #eee; }
.head { display:flex; justify-content:space-between; align-items:flex-start; }
.brand { font-size: 22px; font-weight: 700; color: #7A0F0F; }
.meta  { text-align:right; font-size: 11px; }
table.items { width: 100%; border-collapse: collapse; margin-top: 12px; }
table.items th, table.items td { border-bottom: 1px solid #eee; padding: 6px; text-align:left; }
table.items th { background: #faf3f3; }
.totals { width: 60%; margin-left: 40%; margin-top: 12px; font-size: 12px; }
.totals td { padding: 4px; }
.foot { margin-top: 32px; font-size: 10px; color: #666; }
.right { text-align: right; }
</style>
</head><body>
<div class="container">
	<div class="head">
		<div>
			<div class="brand"><?php echo html_escape($business['name']); ?></div>
			<div><?php echo html_escape($business['address']); ?></div>
			<?php if (!empty($business['gstin'])): ?>
				<div>GSTIN: <?php echo html_escape($business['gstin']); ?></div>
			<?php endif; ?>
		</div>
		<div class="meta">
			<div><strong>Invoice</strong> <?php echo html_escape($order['order_no']); ?></div>
			<div><?php echo html_escape(date('d M Y', strtotime($order['created_at']))); ?></div>
			<div>Status: <strong><?php echo html_escape(strtoupper((string) $order['status'])); ?></strong></div>
		</div>
	</div>

	<div style="margin-top:18px;">
		<strong>Bill to:</strong>
		<div><?php echo html_escape((string) $order['name']); ?></div>
		<div><?php echo html_escape((string) $order['email']); ?></div>
		<div><?php echo html_escape((string) $order['phone']); ?></div>
	</div>

	<table class="items">
		<thead>
			<tr><th>#</th><th>Item</th><th>Qty</th><th class="right">Unit</th><th class="right">Add-ons</th><th class="right">Line total</th></tr>
		</thead>
		<tbody>
			<?php foreach ($items as $i => $it): ?>
			<tr>
				<td><?php echo (int) ($i + 1); ?></td>
				<td>
					<?php echo html_escape((string) $it['course_name']); ?>
					<?php
					if (!empty($it['selections_json'])) {
						$sel = json_decode($it['selections_json'], true);
						if (!empty($sel['variant']['title'])) {
							echo '<br/><small style="color:#666;">Variant: ' . html_escape($sel['variant']['title']) . '</small>';
						}
					}
					?>
					<?php if (!empty($it['mode'])): ?><br/><small style="color:#666;">Mode: <?php echo html_escape((string) $it['mode']); ?></small><?php endif; ?>
				</td>
				<td><?php echo (int) $it['qty']; ?></td>
				<td class="right">₹ <?php echo number_format((float) $it['unit_price'], 2); ?></td>
				<td class="right">₹ <?php echo number_format((float) $it['addons_total'], 2); ?></td>
				<td class="right">₹ <?php echo number_format((float) $it['line_total'], 2); ?></td>
			</tr>
			<?php endforeach; ?>
		</tbody>
	</table>

	<table class="totals">
		<tr><td>Subtotal</td><td class="right">₹ <?php echo number_format((float) $order['subtotal'], 2); ?></td></tr>
		<?php if ((float) $order['discount'] > 0): ?><tr><td>Discount</td><td class="right">- ₹ <?php echo number_format((float) $order['discount'], 2); ?></td></tr><?php endif; ?>
		<?php if ((float) $order['tax']      > 0): ?><tr><td>Tax</td><td class="right">₹ <?php echo number_format((float) $order['tax'], 2); ?></td></tr><?php endif; ?>
		<tr><td><strong>Total</strong></td><td class="right"><strong>₹ <?php echo number_format((float) $order['total'], 2); ?></strong></td></tr>
	</table>

	<?php if (!empty($shipping)): ?>
	<div style="margin-top:16px;">
		<strong>Shipping (<?php echo html_escape((string) $shipping['mode']); ?>):</strong><br/>
		<?php if ($shipping['mode'] === 'self_pickup'): ?>
			Pickup at <?php echo html_escape((string) ($shipping['pickup_location'] ?? '')); ?>
		<?php else: ?>
			<?php echo html_escape((string) $shipping['recipient_name']); ?><br/>
			<?php echo html_escape((string) $shipping['address_line1']); ?><br/>
			<?php echo html_escape((string) $shipping['address_line2']); ?><br/>
			<?php echo html_escape((string) $shipping['city']); ?>, <?php echo html_escape((string) $shipping['state']); ?> — <?php echo html_escape((string) $shipping['pincode']); ?>
		<?php endif; ?>
	</div>
	<?php endif; ?>

	<div class="foot">
		Thank you for choosing <?php echo html_escape($business['name']); ?>. This is a computer-generated invoice.
	</div>
</div>
</body></html>
