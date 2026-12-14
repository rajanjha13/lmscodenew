<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<section class="edu_admin_content">
<div class="edu_admin_right sectionHolder edu_main_wrapper">
	<div class="edu_dashboard_wrapper">
		<h2 class="edu_main_title">Blog categories</h2>

		<div class="row">
			<div class="col-md-4">
				<div class="card border-0 shadow-sm mb-3">
					<div class="card-body">
						<form id="catForm">
							<input type="hidden" name="id" value="0">
							<div class="form-group"><label>Name</label><input type="text" name="name" class="form-control" required></div>
							<div class="form-group"><label>Slug <small class="text-muted">(auto)</small></label><input type="text" name="slug" class="form-control"></div>
							<div class="form-group"><label>Description</label><textarea name="description" rows="2" class="form-control"></textarea></div>
							<div class="form-group">
								<label>Status</label>
								<select name="status" class="form-control"><option value="1">Active</option><option value="0">Inactive</option></select>
							</div>
							<button type="submit" class="btn btn-primary btn-block">Save</button>
						</form>
					</div>
				</div>
			</div>
			<div class="col-md-8">
				<div class="card border-0 shadow-sm">
					<div class="card-body">
						<table class="table table-sm">
							<thead><tr><th>Name</th><th>Slug</th><th>Status</th><th></th></tr></thead>
							<tbody>
								<?php foreach ($rows as $r): ?>
									<tr data-id="<?php echo (int) $r['id']; ?>">
										<td><?php echo html_escape($r['name']); ?></td>
										<td><code><?php echo html_escape($r['slug']); ?></code></td>
										<td><?php echo (int) $r['status'] === 1 ? 'Active' : 'Inactive'; ?></td>
										<td>
											<a href="javascript:void(0);" class="btn btn-xs btn-outline-secondary cat-edit"
											   data-id="<?php echo (int) $r['id']; ?>"
											   data-name="<?php echo html_escape($r['name']); ?>"
											   data-slug="<?php echo html_escape($r['slug']); ?>"
											   data-desc="<?php echo html_escape((string) $r['description']); ?>"
											   data-status="<?php echo (int) $r['status']; ?>">Edit</a>
											<a href="javascript:void(0);" class="btn btn-xs btn-outline-danger cat-del" data-id="<?php echo (int) $r['id']; ?>">Delete</a>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>
</section>

<script>
jQuery(function () {
	jQuery('#catForm').on('submit', function (e) {
		e.preventDefault();
		jQuery.post('<?php echo base_url('ajaxcall/blog_category_save'); ?>', jQuery(this).serialize(), function (r) {
			if (r && r.status === '1') { window.location.reload(); } else { alert((r && r.msg) || 'Save failed'); }
		}, 'json');
	});
	jQuery('.cat-edit').on('click', function () {
		var f = jQuery('#catForm')[0];
		f.id.value          = jQuery(this).data('id');
		f.name.value        = jQuery(this).data('name');
		f.slug.value        = jQuery(this).data('slug');
		f.description.value = jQuery(this).data('desc');
		f.status.value      = jQuery(this).data('status');
		jQuery('html,body').animate({ scrollTop: 0 }, 200);
	});
	jQuery('.cat-del').on('click', function () {
		if (!confirm('Delete this category?')) return;
		jQuery.post('<?php echo base_url('ajaxcall/blog_category_delete'); ?>', { id: jQuery(this).data('id') }, function () { window.location.reload(); });
	});
});
</script>
