<section class="edu_admin_content">
	<div class="edu_admin_right sectionHolder edu_course_manager cm-manage">
		<style>
			.cm-manage .cm-wrap{max-width:1320px;margin:0 auto;}
			.cm-manage .cm-hero{display:flex;align-items:flex-start;gap:16px;flex-wrap:wrap;margin-bottom:20px;padding:20px 22px;background:linear-gradient(135deg,#f8fafc 0%,#eef2ff 100%);border:1px solid #e2e8f0;border-radius:16px;box-shadow:0 1px 2px rgba(15,23,42,.04);}
			.cm-manage .cm-hero .cm-ico{width:52px;height:52px;border-radius:14px;background:#0b3d91;color:#fff;display:flex;align-items:center;justify-content:center;font-size:22px;flex-shrink:0;}
			.cm-manage .cm-hero h1{margin:0;font-size:22px;font-weight:600;color:#0f172a;letter-spacing:-.02em;}
			.cm-manage .cm-hero p{margin:6px 0 0;font-size:13px;color:#64748b;max-width:560px;line-height:1.5;}
			.cm-manage .cm-hero .cm-actions{margin-left:auto;display:flex;align-items:center;gap:10px;flex-wrap:wrap;}
			.cm-manage .cm-btn{display:inline-flex;align-items:center;gap:8px;background:#0b3d91;color:#fff!important;border:none;border-radius:10px;padding:11px 18px;font-size:13px;font-weight:600;text-decoration:none;box-shadow:0 2px 8px rgba(11,61,145,.25);transition:background .15s,transform .15s;}
			.cm-manage .cm-btn:hover{background:#0a3578;color:#fff!important;text-decoration:none;transform:translateY(-1px);}
			.cm-manage .cm-btn i{font-size:15px;}
			.cm-manage .cm-toolbar{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:14px;}
			.cm-manage .cm-toolbar .cm-hint{font-size:12.5px;color:#64748b;}
			.cm-manage .cm-card{background:#fff;border:1px solid #e5e7eb;border-radius:14px;padding:0;overflow:hidden;box-shadow:0 1px 3px rgba(15,23,42,.06);}
			.cm-manage .cm-card .tableFullWrapper{padding:0 0 8px;}
			.cm-manage .cm-card .dataTables_wrapper{padding:16px 18px 8px;}
			.cm-manage .cm-card table.server_datatable thead th{background:#0b3d91!important;color:#fff!important;border-color:#0a3578!important;font-size:12.5px;font-weight:600;text-transform:none;letter-spacing:.02em;padding:12px 10px!important;vertical-align:middle;}
			.cm-manage .cm-card table.server_datatable.table-striped>tbody>tr:nth-of-type(odd){background-color:#f8fafc;}
			.cm-manage .cm-card table.server_datatable.table-hover>tbody>tr:hover{background-color:#f1f5f9!important;}
			.cm-manage .cm-card .dataTables_filter input{border:1px solid #cbd5e1;border-radius:8px;padding:8px 12px;font-size:13px;min-width:200px;}
			.cm-manage .cm-card .dataTables_filter label{font-weight:600;color:#475569;font-size:13px;}
			.cm-manage .cm-card .dataTables_length select{border:1px solid #cbd5e1;border-radius:8px;padding:6px 10px;font-size:13px;}
			.cm-manage .cm-bulk{margin-bottom:14px;padding:12px 16px;background:#fefce8;border:1px solid #fde047;border-radius:10px;font-size:13px;color:#713f12;display:flex;align-items:center;gap:12px;flex-wrap:wrap;}
			@media (max-width:768px){
				.cm-manage .cm-hero .cm-actions{width:100%;margin-left:0;}
				.cm-manage .cm-btn{width:100%;justify-content:center;}
			}
		</style>
		<div class="cm-wrap">
			<div class="cm-hero">
				<div class="cm-ico"><i class="fas fa-graduation-cap"></i></div>
				<div style="flex:1;min-width:200px;">
					<h1><?php echo html_escape($this->common->languageTranslator('ltr_manage_course')); ?></h1>
					<p>Create storefront-ready courses, set batches and pricing, then publish to your catalog. Use the row actions to edit the full course builder or deactivate listings.</p>
				</div>
				<div class="cm-actions">
					<a href="<?php echo base_url('admin/course-edit'); ?>" class="cm-btn add_course"><i class="icofont-plus"></i> <?php echo html_escape($this->common->languageTranslator('ltr_add_course')); ?></a>
					<?php $this->load->helper('website_builder'); if ($this->session->userdata('role') == '1' && wb_storefront_mode() === 'commerce'): ?>
					<a href="<?php echo base_url('admin/soft-copy-products'); ?>" class="cm-btn" style="background:#334155;box-shadow:none;"><i class="fas fa-file-pdf"></i> Create PDF-only product</a>
					<?php endif; ?>
				</div>
			</div>

			<div class="cm-bulk createDivWrapper edu_add_question create_ppr_popup hide">
				<span class="cm-hint" style="margin:0;color:#713f12;"><?php echo html_escape($this->common->languageTranslator('ltr_delete')); ?> selected rows:</span>
				<button class="multiDelete btn_delete btn btn-primary" data-placement="top" title="Delete" data-table="courses" data-column="id"><?php echo html_escape($this->common->languageTranslator('ltr_delete'));?></button>
			</div>

			<div class="cm-toolbar">
				<span class="cm-hint">Tip: Edit opens the full-page course editor with catalog, SEO, and add-ons.</span>
			</div>

			<div class="edu_main_wrapper edu_table_wrapper cm-card">
				<div class="edu_admin_informationdiv sectionHolder" style="box-shadow:none;border:none;padding:0;">
					<div class="tableFullWrapper">
						<table class="server_datatable table table-striped table-hover dt-responsive" cellspacing="0" width="100%" data-url="ajaxcall/course_table">
							<thead>
								<tr>
									<th><input type="checkbox" class="checkAllAttendance"></th>
									<th>#</th>
									<th><?php echo html_escape($this->common->languageTranslator('ltr_image'));?></th>
									<th><?php echo html_escape($this->common->languageTranslator('ltr_name'));?></th>
									<th><?php echo html_escape($this->common->languageTranslator('ltr_description'));?></th>
									<th>Online shop</th>
									<th class="no-sort"><?php echo html_escape($this->common->languageTranslator('ltr_status'));?></th>
									<th class="no-sort"><?php echo html_escape($this->common->languageTranslator('ltr_action'));?></th>
								</tr>
							</thead>
							<tbody>
							</tbody>
						</table>
					</div>
				</div>
			</div>
		</div>
	</div>
</section>


<!--
 * Legacy "Add / edit course" modal removed.
 *
 * The course-selling form lives at /admin/course-edit (full-page, modern,
 * dynamic add-ons). Existing DataTable edit handlers redirect to that URL
 * via the small compat shim at the bottom of this file, so old "edit" row
 * actions still work.
 *
 * The minimal hidden form below keeps backwards compat for any helper that
 * still queries `#courseForm` (e.g. validators) without rendering anything.
 -->
<div id="courseModal" class="mfp-hide" aria-hidden="true">
    <div>
        <div>
            <h4 id="courseModalLabel" class="sr-only">Course editor moved</h4>
            <form method="post" autocomplete="off" id="courseForm" style="display:none;">
                <div class="row">
                    <div class="col-lg-6 col-md-12 col-sm-12 col-12">
    					<div class="form-group">
    						<label><?php echo html_escape($this->common->languageTranslator('ltr_course_name'));?><sup>*</sup></label>
							<input type="text" class="form-control require"  placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_course_name'));?>" name="course_name"  id="courseName" >
    					</div>
    				</div>
					<div class="col-lg-6 col-md-12 col-sm-12 col-12">
        				<div class="form-group">
    						<label><?php echo html_escape($this->common->languageTranslator('ltr_image'));?><sup>*</sup></label>
    						<input type="file" class="form-control require" name="image"  id="c_crsImg" >
							<p class="fileNameShow"></p>
    					</div>
    				</div>
					<div class="col-lg-12 col-md-12 col-sm-12 col-12">
    					<div class="form-group">
							<label><?php echo html_escape($this->common->languageTranslator('ltr_description'));?><sup>*</sup></label>
							<textarea name="description" class="form-control require" placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_description'));?>" id="c_desc"  rows="3"></textarea>
						</div>
					</div>
					<div class="col-lg-12 col-md-12 col-sm-12 col-12">
						<div class="form-group">
							<label><input type="checkbox" name="sell_online" id="sell_online_course" value="1"> List this course on the public shop (purchasable online)</label>
						</div>
					</div>
					<div class="col-lg-12 col-md-12 col-sm-12 col-12">
						<div class="p-3 mb-3" style="border:1px solid #e0e0e0;border-radius:8px;background:#fafbff;">
							<h6 class="mb-3">Shop pricing &amp; optional add-ons</h6>
							<div class="row">
								<div class="col-md-6">
									<div class="form-group">
										<label>Regular (list) price</label>
										<input type="number" step="0.01" min="0" class="form-control" name="price_regular" id="price_regular" placeholder="MRP / strike-through price">
									</div>
								</div>
								<div class="col-md-6">
									<div class="form-group">
										<label>Sale price (default)</label>
										<input type="number" step="0.01" min="0" class="form-control" name="online_sale_price" id="online_sale_price" placeholder="0.00">
										<small class="text-muted">Used when you do not split live vs recording, or as fallback if a mode price is 0.</small>
									</div>
								</div>
							</div>
							<p class="small text-muted mb-2">If you enable both <strong>Live online</strong> and <strong>Recording</strong>, shoppers pick one; set each price below (or leave mode price 0 to use sale price above).</p>
							<div class="row">
								<div class="col-md-6">
									<div class="form-group">
										<label><input type="checkbox" name="offer_delivery_online" id="offer_delivery_online" value="1"> Offer: Live / online classes</label>
										<input type="number" step="0.01" min="0" class="form-control mt-1" name="price_delivery_online" id="price_delivery_online" placeholder="Price for live online">
									</div>
								</div>
								<div class="col-md-6">
									<div class="form-group">
										<label><input type="checkbox" name="offer_delivery_recording" id="offer_delivery_recording" value="1"> Offer: Recording-only access</label>
										<input type="number" step="0.01" min="0" class="form-control mt-1" name="price_delivery_recording" id="price_delivery_recording" placeholder="Price for recordings">
									</div>
								</div>
							</div>
							<div class="row">
								<div class="col-md-6">
									<div class="form-group">
										<label><input type="checkbox" name="offer_hardcopy_books" id="offer_hardcopy_books" value="1"> Optional: Hard copy books add-on</label>
										<input type="number" step="0.01" min="0" class="form-control mt-1" name="price_hardcopy_books" id="price_hardcopy_books" placeholder="Extra if student selects books">
										<label class="d-block mt-2" style="font-size:13px;color:#334155;">
											<input type="checkbox" name="requires_delivery_address" id="requires_delivery_address" value="1">
											<strong>Collect delivery address</strong> when this add-on is selected
										</label>
										<small class="text-muted d-block">If ticked, students who buy this course with hard-copy books will be asked for a shipping address at checkout (and any configured shipping fee is added).</small>
									</div>
								</div>
								<div class="col-md-6">
									<div class="form-group">
										<label><input type="checkbox" name="offer_extra_validity" id="offer_extra_validity" value="1"> Optional: Extra validity / access extension</label>
										<input type="number" step="0.01" min="0" class="form-control mt-1" name="price_extra_validity" id="price_extra_validity" placeholder="Add-on price">
										<div class="row mt-1">
											<div class="col-6">
												<input type="number" min="0" class="form-control" name="extra_validity_days" id="extra_validity_days" placeholder="Extra days">
											</div>
											<div class="col-6">
												<input type="text" class="form-control" name="extra_validity_label" id="extra_validity_label" placeholder="Label e.g. +3 months">
											</div>
										</div>
									</div>
								</div>
							</div>
						</div>
					</div>
					<div class="col-lg-6 col-md-6 col-sm-12 col-12">
						<div class="form-group">
							<label>Batches to enroll after purchase</label>
							<select name="enroll_batch_ids[]" id="enroll_batch_ids" class="form-control edu_selectbox_with_search" multiple="multiple" data-placeholder="Select one or more batches">
								<?php if (!empty($batches_list)) { foreach ($batches_list as $b) { ?>
								<option value="<?php echo (int)$b['id']; ?>"><?php echo html_escape($b['batch_name']); ?></option>
								<?php } } ?>
							</select>
							<small class="text-muted">Students who pay online are added to these batches (same admin as this course).</small>
						</div>
					</div>
					<!-- Storefront v2: catalog/SEO + add-ons editor -->
					<div class="col-lg-12 col-md-12 col-sm-12 col-12">
						<div class="p-3 mb-3" style="border:1px solid #e0e0e0;border-radius:8px;background:#f5f7ff;">
							<h6 class="mb-3">Public storefront — listing &amp; SEO</h6>
							<div class="row">
								<div class="col-md-6">
									<div class="form-group">
										<label>URL slug</label>
										<input type="text" class="form-control" name="slug" id="sf_slug" placeholder="auto-generated from name (e.g. cma-foundation-2026)">
										<small class="text-muted">Used in <code><?php echo html_escape(parse_url(base_url(), PHP_URL_HOST) ?: "your-domain.com"); ?>/courses/&lt;slug&gt;</code>.</small>
									</div>
								</div>
								<div class="col-md-6">
									<div class="form-group">
										<label>Publish on storefront?</label>
										<select class="form-control" name="is_published" id="sf_is_published">
											<option value="0">No (draft)</option>
											<option value="1" selected>Yes (visible)</option>
										</select>
									</div>
								</div>
								<div class="col-md-6">
									<div class="form-group">
										<label>MRP (₹)</label>
										<input type="number" step="0.01" min="0" class="form-control" name="mrp" id="sf_mrp" placeholder="Strike-through price">
										<small class="text-muted">Mirrored to "Regular price" above.</small>
									</div>
								</div>
								<div class="col-md-6">
									<div class="form-group">
										<label>Sale price (₹)</label>
										<input type="number" step="0.01" min="0" class="form-control" name="sale_price" id="sf_sale_price" placeholder="Discounted price">
										<small class="text-muted">Mirrored to "Sale price (default)" above.</small>
									</div>
								</div>
								<div class="col-md-12">
									<div class="form-group">
										<label>Short description (1–2 lines)</label>
										<textarea rows="2" class="form-control" name="short_description" id="sf_short_description" placeholder="Card subtitle on the storefront."></textarea>
									</div>
								</div>
								<div class="col-md-12">
									<div class="form-group">
										<label>Long description (HTML allowed)</label>
										<textarea rows="6" class="form-control" name="long_description" id="sf_long_description" placeholder="Full course details for the public details page."></textarea>
									</div>
								</div>
								<div class="col-md-6">
									<div class="form-group">
										<label>SEO title</label>
										<input type="text" class="form-control" name="seo_title" id="sf_seo_title" maxlength="180">
									</div>
								</div>
								<div class="col-md-6">
									<div class="form-group">
										<label>SEO keywords (comma separated)</label>
										<input type="text" class="form-control" name="seo_keywords" id="sf_seo_keywords">
									</div>
								</div>
								<div class="col-md-12">
									<div class="form-group">
										<label>SEO description</label>
										<textarea rows="2" class="form-control" name="seo_description" id="sf_seo_description" maxlength="255"></textarea>
									</div>
								</div>
							</div>
							<h6 class="mt-3 mb-2">Extra-device add-on</h6>
							<div class="row">
								<div class="col-md-4">
									<div class="form-group">
										<label><input type="checkbox" name="offer_extra_devices" id="sf_offer_extra_devices" value="1"> Allow buying extra device slots</label>
									</div>
								</div>
								<div class="col-md-4">
									<div class="form-group">
										<label>Max extra devices</label>
										<input type="number" min="0" class="form-control" name="extra_devices_count" id="sf_extra_devices_count" value="0">
									</div>
								</div>
								<div class="col-md-4">
									<div class="form-group">
										<label>Price per extra device (₹)</label>
										<input type="number" step="0.01" min="0" class="form-control" name="price_extra_devices" id="sf_price_extra_devices" value="0">
									</div>
								</div>
							</div>
							<h6 class="mt-3 mb-2">Book shipping options offered</h6>
							<div class="form-group">
								<label class="me-3"><input type="checkbox" class="sf_ship_mode" value="self_pickup" checked> Self-pickup at our office</label>
								<label class="me-3"><input type="checkbox" class="sf_ship_mode" value="home_delivery" checked> Home delivery (charges captured at checkout)</label>
								<input type="hidden" name="book_shipping_modes" id="sf_book_shipping_modes" value="self_pickup,home_delivery">
							</div>
							<h6 class="mt-3 mb-2">Add-ons editor (advanced)</h6>
							<p class="small text-muted mb-2">Optional. Each row becomes a row in <code>course_addons</code>. Leave the table empty to rely on the simpler checkboxes above (the system auto-derives equivalent add-on rows on save).</p>
							<table class="table table-sm" id="sf_addons_table">
								<thead>
									<tr>
										<th style="width:120px;">Type</th>
										<th>Label</th>
										<th>SKU</th>
										<th style="width:110px;">Price (₹)</th>
										<th style="width:90px;">Qty/Days</th>
										<th>Meta (JSON)</th>
										<th style="width:80px;">Active</th>
										<th style="width:60px;">&nbsp;</th>
									</tr>
								</thead>
								<tbody id="sf_addons_tbody"></tbody>
							</table>
							<button type="button" class="btn btn-sm btn-outline-primary" id="sf_addon_add_row">+ Add row</button>
							<input type="hidden" name="addons_json" id="sf_addons_json" value="[]">
						</div>
					</div>
					<script>
					/* Storefront v2 — add-ons editor + ship-mode sync */
					(function bindStorefrontAddonsWhenJqueryIsReady() {
						/*
						 * This view is rendered before the shared footer loads jQuery on
						 * some admin routes.  Wait for that dependency rather than throwing
						 * a browser error and leaving the editor only partly interactive.
						 */
						if (!window.jQuery) {
							window.setTimeout(bindStorefrontAddonsWhenJqueryIsReady, 25);
							return;
						}
						var $ = window.jQuery;
						function escAttr(v) { return String(v == null ? '' : v).replace(/"/g, '&quot;'); }
						function rowHtml(a) {
							a = a || {};
							var meta = a.meta;
							if (meta && typeof meta !== 'string') { meta = JSON.stringify(meta); }
							var sel = function (val, want) { return val === want ? ' selected' : ''; };
							return '<tr>'
								+ '<td><select class="form-control form-control-sm sf_a_type">'
								+ '<option value="">—</option>'
								+ '<option value="mode"' + sel(a.type, 'mode') + '>mode</option>'
								+ '<option value="book"' + sel(a.type, 'book') + '>book</option>'
								+ '<option value="validity"' + sel(a.type, 'validity') + '>validity</option>'
								+ '<option value="device"' + sel(a.type, 'device') + '>device</option>'
								+ '</select></td>'
								+ '<td><input type="text" class="form-control form-control-sm sf_a_label" value="' + escAttr(a.label) + '"></td>'
								+ '<td><input type="text" class="form-control form-control-sm sf_a_sku" value="' + escAttr(a.sku) + '"></td>'
								+ '<td><input type="number" step="0.01" min="0" class="form-control form-control-sm sf_a_price" value="' + escAttr(a.price || 0) + '"></td>'
								+ '<td><input type="number" min="0" class="form-control form-control-sm sf_a_qty" value="' + escAttr(a.quantity || 0) + '"></td>'
								+ '<td><input type="text" class="form-control form-control-sm sf_a_meta" value="' + escAttr(meta || '') + '" placeholder="{}"></td>'
								+ '<td class="text-center"><input type="checkbox" class="sf_a_active"' + (parseInt(a.active, 10) === 0 ? '' : ' checked') + '></td>'
								+ '<td><button type="button" class="btn btn-sm btn-outline-danger sf_a_del">×</button></td>'
								+ '</tr>';
						}
						window.sfRenderAddonsTable = function (addons) {
							var html = '';
							(addons || []).forEach(function (a) { html += rowHtml(a); });
							$('#sf_addons_tbody').html(html);
						};
						$(document).on('click', '#sf_addon_add_row', function () {
							$('#sf_addons_tbody').append(rowHtml({}));
						});
						$(document).on('click', '.sf_a_del', function () { $(this).closest('tr').remove(); });
						$(document).on('change', '.sf_ship_mode', function () {
							var modes = [];
							$('.sf_ship_mode:checked').each(function () { modes.push($(this).val()); });
							$('#sf_book_shipping_modes').val(modes.join(','));
						});
					})();
					</script>
					<div class="col-lg-12 col-md-12 col-sm-12 col-12">
    					<div class="edu_btn_wrapper">
							<input type="hidden" name="course_id" id="course_id" value="">
							<input type="button" value="<?php echo html_escape($this->common->languageTranslator('ltr_save'));?>" class="edu_admin_btn addEditCourse" data-type="add" />
						</div>
    				</div>
				</div>
            </form>
        </div>
    </div>
</div>

<div id="stImgModal" class="edu_popup_container mfp-hide">
    <div class="edu_popup_wrapper">
        <div class="edu_popup_inner">
            <h4 class="edu_sub_title" id="stImgModalLabel"><?php echo html_escape($this->common->languageTranslator('ltr_course_image'));?></h4>
            <div class="row">
				<div class="col-lg-12 col-md-12 col-sm-12 col-12">
					<div class="form-group text-center">
						<img id="std_img" src="" alt="Course Image"/>
					</div>
				</div>
			</div>
        </div>
    </div>
</div>
<!-- Pop view characters Start  -->
<div id="charactersViewPopup" class="edu_popup_container mfp-hide">
    <div class="edu_popup_wrapper">
        <div class="edu_popup_inner">
           .<h4 class="edu_sub_title" id="charaTitele"></h4>
            <div class="row">
                <div class="col-lg-12 col-md-12 col-sm-12 col-12">
					<div class="form-group">
                        <div class="charactersViewResult"></div>
                    </div>
				</div>
			</div>
        </div>
    </div>
</div>

<!-- Compat shim: route legacy "add / edit course" clicks to the new full-page editor -->
<script>
(function bindLegacyCourseLinksWhenJqueryIsReady() {
	if (!window.jQuery) {
		window.setTimeout(bindLegacyCourseLinksWhenJqueryIsReady, 25);
		return;
	}
	var $ = window.jQuery;
	var BASE = '<?php echo base_url(); ?>';
	function go(url) { window.location.href = url; return false; }
	$(document).on('click', '.add_course', function (e) {
		e.preventDefault(); e.stopImmediatePropagation();
		return go(BASE + 'admin/course-edit');
	});
	$(document).on('click', '.edit_course', function (e) {
		e.preventDefault(); e.stopImmediatePropagation();
		var id = parseInt($(this).attr('data-id'), 10) || 0;
		return go(BASE + 'admin/course-edit/' + id);
	});
	$(document).on('click', '.duplicate_course', function (e) {
		e.preventDefault(); e.stopImmediatePropagation();
		var $btn = $(this);
		var id = parseInt($btn.attr('data-id'), 10) || 0;
		if (!id || $btn.data('busy')) return false;
		$btn.data('busy', true).css('opacity', '0.55');
		$.ajax({
			method: 'POST',
			url: BASE + 'ajaxcall/duplicate_course',
			data: { course_id: id },
			dataType: 'json',
			success: function (res) {
				if (res && String(res.status) === '1' && res.edit_url) {
					if (window.toastr) toastr.success(res.msg || 'Course duplicated! Opening editor...');
					window.location.href = res.edit_url;
				} else {
					$btn.data('busy', false).css('opacity', '');
					var msg = (res && res.msg) ? res.msg : 'Could not duplicate course.';
					if (window.toastr) toastr.error(msg); else alert(msg);
				}
			},
			error: function () {
				$btn.data('busy', false).css('opacity', '');
				if (window.toastr) toastr.error('Server error while duplicating course.');
			}
		});
		return false;
	});
})();
</script>
