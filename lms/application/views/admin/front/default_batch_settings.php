<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<section class="edu_admin_content">
	<div class="edu_admin_right sectionHolder">
		<div class="pxn_admin_informationdiv edu_main_wrapper" style="max-width:860px;">
			<div class="edu_main_wrapper" style="background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:24px;">
				<h3 style="margin:0 0 6px;font-size:20px;font-weight:800;color:#0f172a;">
					<i class="fas fa-user-plus text-primary mr-2"></i>Auto-Enroll Batch on Registration
				</h3>
				<p style="margin:0 0 20px;color:#64748b;font-size:13.5px;line-height:1.5;">
					Select a free or demo batch that every new student will automatically be added to when they register on the website, Android app, iOS app, or Laptop app.
				</p>

				<?php if ($this->session->flashdata('db_msg')): ?>
					<div style="background:#ecfdf5;border:1px solid #a7f3d0;color:#047857;border-radius:10px;padding:11px 14px;font-size:13.5px;font-weight:600;margin-bottom:16px;">
						<?php echo html_escape($this->session->flashdata('db_msg')); ?>
					</div>
				<?php endif; ?>
				<?php if ($this->session->flashdata('db_err')): ?>
					<div style="background:#fef2f2;border:1px solid #fecaca;color:#b91c1c;border-radius:10px;padding:11px 14px;font-size:13.5px;font-weight:600;margin-bottom:16px;">
						<?php echo html_escape($this->session->flashdata('db_err')); ?>
					</div>
				<?php endif; ?>

				<form method="post" action="<?php echo base_url('admin/default-batch-settings/save'); ?>">
					<input type="hidden" name="<?php echo $this->security->get_csrf_token_name(); ?>" value="<?php echo $this->security->get_csrf_hash(); ?>">
					<div class="form-group" style="margin-bottom:18px;">
						<label style="font-weight:700;color:#1e293b;margin-bottom:6px;display:block;">Default Batch for New Registrations</label>
						<select name="default_register_batch_id" class="form-control" style="max-width:520px;height:42px;border-radius:8px;">
							<option value="0" <?php echo ((int) $current_batch_id === 0) ? 'selected' : ''; ?>>— None (Disabled) —</option>
							<?php foreach ($batches as $b):
								$bid = (int) $b['id'];
								$isFree = ((int) $b['batch_type'] === 1 || (float) $b['batch_price'] <= 0);
								$typeLabel = $isFree ? '[FREE]' : '[PAID]';
								$enrolled = isset($enrolled_counts[$bid]) ? (int) $enrolled_counts[$bid] : 0;
							?>
								<option value="<?php echo $bid; ?>" <?php echo ((int) $current_batch_id === $bid) ? 'selected' : ''; ?>>
									<?php echo html_escape($typeLabel . ' ' . $b['batch_name'] . ' (ID #' . $bid . ' · ' . $enrolled . ' students)'); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>
					<button type="submit" class="btn btn-primary" style="padding:9px 20px;font-weight:700;border-radius:8px;">
						<i class="fas fa-save mr-1"></i> Save Auto-Enroll Batch
					</button>
				</form>

				<hr style="margin:26px 0;border-color:#e2e8f0;">

				<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:18px;">
					<h4 style="margin:0 0 6px;font-size:16px;font-weight:700;color:#0f172a;">
						Enroll All Existing Students
					</h4>
					<?php if ((int) $current_batch_id > 0): ?>
						<p style="margin:0 0 14px;color:#475569;font-size:13px;">
							Total students: <strong><?php echo (int) $total_students; ?></strong> &nbsp;·&nbsp;
							Already in selected batch: <strong><?php echo (int) $already_enrolled; ?></strong> &nbsp;·&nbsp;
							Missing: <strong style="color:#dc2626;"><?php echo (int) max(0, $total_students - $already_enrolled); ?></strong>
						</p>
						<form method="post" action="<?php echo base_url('admin/default-batch-settings/backfill'); ?>" onsubmit="return confirm('Add all existing students who are missing from this batch? This is safe and will not create duplicates.');">
							<input type="hidden" name="<?php echo $this->security->get_csrf_token_name(); ?>" value="<?php echo $this->security->get_csrf_hash(); ?>">
							<input type="hidden" name="batch_id" value="<?php echo (int) $current_batch_id; ?>">
							<button type="submit" class="btn btn-success" style="padding:9px 18px;font-weight:700;border-radius:8px;">
								<i class="fas fa-users mr-1"></i> Enroll All Existing Students Now
							</button>
						</form>
					<?php else: ?>
						<p style="margin:0;color:#64748b;font-size:13px;">Select and save a batch above first to backfill existing students.</p>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</div>
</section>
