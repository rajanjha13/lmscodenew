<?php defined('BASEPATH') OR exit('No direct script access allowed');
/**
 * Modern course editor — replaces the old monolithic course modal.
 *
 * - Single, focused, full-page form.
 * - Tabbed sections so the page stays scannable.
 * - Dynamic Add-on Groups: admin can build any number of checkbox/dropdown
 *   groups; each option carries its own price delta. The frontend uses the
 *   exact same JSON to render the picker and live-recalculate the total.
 *
 * No legacy fields are exposed — the database keeps them around for old
 * reports, but nothing here writes them.
 */

$c = $course ?: array();
$is_new = empty($c);

$id              = (int) ($c['id'] ?? 0);
$name            = (string) ($c['course_name'] ?? '');
$slug            = (string) ($c['slug'] ?? '');
$image           = (string) ($c['image'] ?? '');
$promo_video_url = trim((string) ($c['promo_video_url'] ?? ''));
$short_desc      = (string) ($c['short_description'] ?? '');
$long_desc       = (string) ($c['long_description'] ?? ($c['description'] ?? ''));
$mrp             = isset($c['mrp']) && $c['mrp'] !== null ? (string) $c['mrp'] : (string) ($c['price_regular'] ?? '');
$sale            = isset($c['sale_price']) && $c['sale_price'] !== null ? (string) $c['sale_price'] : (string) ($c['online_sale_price'] ?? '');
$is_published    = $is_new ? 1 : (int) ($c['is_published'] ?? 0);
$cat_id          = (int) ($c['cat_id'] ?? 0);
$sub_cat_id      = (int) ($c['sub_cat_id'] ?? 0);
$language        = (string) ($c['language'] ?? '');
$level           = (string) ($c['level'] ?? '');
$instructor_name = (string) ($c['instructor_name'] ?? '');
$instructor_bio  = (string) ($c['instructor_bio'] ?? '');
$instructor_pic  = (string) ($c['instructor_photo'] ?? '');
$seo_title       = (string) ($c['seo_title'] ?? '');
$seo_desc        = (string) ($c['seo_description'] ?? '');
$seo_keywords    = (string) ($c['seo_keywords'] ?? '');
$enroll_batches  = json_decode((string) ($c['enroll_batch_ids'] ?? '[]'), true);
if (!is_array($enroll_batches)) $enroll_batches = array();
$highlights      = json_decode((string) ($c['highlights_json'] ?? '[]'), true);
if (!is_array($highlights)) $highlights = array();
$curriculum      = json_decode((string) ($c['curriculum_json'] ?? '[]'), true);
if (!is_array($curriculum)) $curriculum = array();
$fulfillment_type = 'shippable';
if (!empty($c['fulfillment_type']) && strtolower((string) $c['fulfillment_type']) === 'digital') {
	$fulfillment_type = 'digital';
}
$physical_home_delivery_fee = isset($c['physical_home_delivery_fee']) && $c['physical_home_delivery_fee'] !== null && $c['physical_home_delivery_fee'] !== ''
	? (string) $c['physical_home_delivery_fee'] : '0';
$direct_physical_product = !empty($c['requires_delivery_address']) ? 1 : 0;
$book_shipping_modes = array_filter(array_map('trim', explode(',', (string) ($c['book_shipping_modes'] ?? 'self_pickup,home_delivery'))));
if (empty($book_shipping_modes)) $book_shipping_modes = array('self_pickup', 'home_delivery');
$convenience_fee = isset($c['convenience_fee']) && $c['convenience_fee'] !== null && $c['convenience_fee'] !== ''
	? (string) $c['convenience_fee'] : '0';
$is_contact_only = !empty($c['is_contact_only']) ? 1 : 0;
$contact_url     = trim((string) ($c['contact_url'] ?? ''));
$contact_button_label = trim((string) ($c['contact_button_label'] ?? ''));
$media_items = isset($course_media) && is_array($course_media) ? $course_media : array();

$image_url = $image !== '' ? base_url('uploads/courses/' . $image) : '';
$instructor_pic_url = $instructor_pic !== '' ? base_url('uploads/courses/' . $instructor_pic) : '';
?>

<style>
.ce-wrap { max-width: 1240px; margin: 0 auto; padding: 22px 18px 96px; }
.ce-shell { background:#fff; border:1px solid #e6ecf5; border-radius:18px; box-shadow:0 18px 50px -28px rgba(15,23,42,0.18); overflow:hidden; }
.ce-hero { background: linear-gradient(135deg,#01172e 0%, #0f3a6b 60%, #1f6fbf 100%); color:#fff; padding: 28px 32px; display:flex; align-items:center; justify-content:space-between; gap:18px; flex-wrap:wrap; }
.ce-hero h1 { font-size:22px; font-weight:700; margin:0 0 4px; color:#ffffff !important; }
.ce-hero p { margin:0; opacity:.85; font-size:13px; color:#e2e8f0; }
.ce-hero .ce-status { display:inline-flex; align-items:center; gap:6px; padding:4px 10px; border-radius:999px; font-size:11px; font-weight:700; letter-spacing:.04em; text-transform:uppercase; background:rgba(255,255,255,.15); border:1px solid rgba(255,255,255,.25); }
.ce-hero .ce-status.draft { background:rgba(248,113,113,.25); border-color:rgba(252,165,165,.5); }
.ce-hero .ce-actions { display:flex; gap:10px; align-items:center; }
.ce-hero .ce-actions .btn { padding:9px 16px; border-radius:10px; font-weight:600; font-size:13px; border:none; cursor:pointer; }
.ce-hero .ce-actions .btn-primary { background:#fff; color:#01172e; }
.ce-hero .ce-actions .btn-ghost { background:transparent; color:#fff; border:1px solid rgba(255,255,255,.4); }

.ce-tabs { display:flex; gap:4px; padding: 14px 26px; background:#f7f9fc; border-bottom:1px solid #e6ecf5; flex-wrap:wrap; }
.ce-tabs button { background:transparent; border:none; padding:10px 16px; font-weight:600; font-size:13.5px; color:#44597a; border-radius:10px; cursor:pointer; transition:.18s; }
.ce-tabs button:hover { background:#eef2f9; color:#01172e; }
.ce-tabs button.active { background:#01172e; color:#fff; box-shadow:0 6px 12px -4px rgba(1,23,46,.45); }

.ce-body { padding: 28px 32px 24px; }
.ce-pane { display:none; }
.ce-pane.active { display:block; }
.ce-section { margin-bottom: 26px; padding:22px; border:1px solid #eef2f9; border-radius:14px; background:#fff; }
.ce-section h3 { font-size:15px; font-weight:700; color:#01172e; margin:0 0 4px; }
.ce-section .hint { color:#6f7c92; font-size:12.5px; margin:0 0 16px; }
.ce-grid { display:grid; gap:14px; grid-template-columns:repeat(2, minmax(0,1fr)); }
.ce-grid .full { grid-column:1/-1; }
.ce-field label { display:block; font-size:12.5px; font-weight:600; color:#1d2a44; margin-bottom:4px; }
.ce-field input, .ce-field select, .ce-field textarea { width:100%; padding:10px 12px; border:1px solid #d6dde9; border-radius:10px; font-size:14px; font-family:inherit; background:#fff; transition:.18s; }
.ce-field input:focus, .ce-field select:focus, .ce-field textarea:focus { outline:none; border-color:#01172e; box-shadow:0 0 0 3px rgba(1,23,46,.1); }
/* Admin theme sometimes forces light text on selects — keep chosen value readable */
.ce-shell .ce-field select,
#ceForm .ce-field select { color:#0f172a !important; background-color:#fff !important; }
.ce-shell .ce-field select option,
#ceForm .ce-field select option { color:#0f172a; background:#fff; }
.ce-field textarea { min-height:90px; resize:vertical; }
.ce-field .row-row { display:flex; gap:8px; }
.ce-image-row { display:flex; gap:14px; align-items:center; }
.ce-image-preview { width:120px; height:80px; border-radius:10px; background:#f1f4fa; border:1px dashed #cdd6e4; display:flex; align-items:center; justify-content:center; color:#8a98ad; font-size:11px; overflow:hidden; }
.ce-image-preview img { width:100%; height:100%; object-fit:cover; }
.ce-media-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(170px,1fr)); gap:12px; margin:12px 0 16px; }
.ce-media-card { position:relative; border:1px solid #dbe3ef; border-radius:12px; background:#f8fafc; overflow:hidden; }
.ce-media-card .preview { aspect-ratio:16/10; display:grid; place-items:center; background:#eef2f7; overflow:hidden; }
.ce-media-card .preview img { width:100%; height:100%; object-fit:contain; background:#fff; }
.ce-media-card .preview .video { padding:12px; text-align:center; color:#334155; font-size:12px; word-break:break-word; }
.ce-media-card .meta { display:flex; align-items:center; justify-content:space-between; gap:8px; padding:8px 10px; font-size:11px; color:#64748b; }
.ce-media-card button { border:0; border-radius:8px; background:#fee2e2; color:#b91c1c; padding:5px 8px; cursor:pointer; font-weight:700; }
.ce-toggle { display:inline-flex; align-items:center; gap:8px; cursor:pointer; }
.ce-toggle input { width:18px; height:18px; }

.ce-pricing-card { display:grid; gap:16px; grid-template-columns:1fr 1fr 1fr; }
@media (max-width: 720px) { .ce-pricing-card { grid-template-columns:1fr; } }
.ce-price-pill { background:#f7f9fc; border:1px solid #e6ecf5; border-radius:14px; padding:18px; text-align:center; }
.ce-price-pill h4 { font-size:11px; font-weight:700; color:#7a8aa8; margin:0 0 6px; letter-spacing:.06em; text-transform:uppercase; }
.ce-price-pill .v { font-size:22px; font-weight:700; color:#01172e; min-height:2.5rem; display:flex; align-items:center; justify-content:center; }
.ce-price-pill input { text-align:center; font-size:18px; font-weight:700; min-height:48px; box-sizing:border-box; border:1px solid #c5cedd !important; background:#fff !important; }

/* Add-on groups */
.ce-addons-empty { background:#f8fafc; border:2px dashed #d6dde9; border-radius:14px; padding:30px 20px; text-align:center; color:#5f6e87; }
.ce-addons-empty h4 { color:#01172e; margin:0 0 6px; }
.ce-addon-group { background:#f9fbff; border:1px solid #e3eafa; border-radius:14px; padding:18px; margin-bottom:16px; position:relative; }
.ce-addon-group .ce-grp-head { display:flex; gap:10px; align-items:center; margin-bottom:12px; flex-wrap:wrap; }
.ce-addon-group .ce-grp-head input[type=text] { flex:1; min-width:180px; }
.ce-addon-group .pill-select { display:inline-flex; gap:0; border:1px solid #d6dde9; border-radius:10px; overflow:hidden; }
.ce-addon-group .pill-select label { padding:8px 14px; font-size:12.5px; font-weight:600; color:#5e6c84; cursor:pointer; background:#fff; transition:.15s; }
.ce-addon-group .pill-select label.active { background:#01172e; color:#fff; }
.ce-addon-group .pill-select input { display:none; }
.ce-addon-group .grp-required { display:inline-flex; align-items:center; gap:6px; font-size:12.5px; color:#5e6c84; }
.ce-addon-group .delete-grp { background:transparent; color:#dc2626; border:none; cursor:pointer; padding:6px 10px; border-radius:8px; font-size:13px; font-weight:600; }
.ce-addon-group .delete-grp:hover { background:#fee2e2; }
.ce-addon-group .ce-grp-help { width:100%; }
.ce-addon-group .ce-grp-help input { font-size:12.5px; padding:8px 12px; }
.ce-addon-group table { width:100%; border-collapse:collapse; margin-top:10px; }
.ce-addon-group table th { font-size:11px; font-weight:700; color:#7a8aa8; text-transform:uppercase; letter-spacing:.05em; padding:6px; text-align:left; }
.ce-addon-group table td { padding:6px; vertical-align:top; }
.ce-addon-group table input[type=text] { padding:8px 10px; font-size:13px; }
.ce-addon-group table input[type=number] { padding:8px 10px; font-size:13px; }
.ce-addon-group .add-opt { background:transparent; color:#01172e; border:1px dashed #b9c7dc; padding:8px 14px; border-radius:10px; font-weight:600; font-size:13px; cursor:pointer; margin-top:6px; }
.ce-addon-group .add-opt:hover { background:#01172e; color:#fff; border-style:solid; }
.ce-addon-group .opt-del { color:#dc2626; cursor:pointer; padding:6px 8px; border:none; background:transparent; }
.ce-addon-group .ce-dep-row select { min-height:40px; font-size:13px; }

.ce-list { margin:0; padding:0; list-style:none; }
.ce-list li { display:flex; gap:8px; padding:8px 12px; background:#f7f9fc; border-radius:10px; margin-bottom:6px; align-items:center; }
.ce-list li input { flex:1; border:none; background:transparent; padding:0; font-size:13.5px; }
.ce-list li input:focus { outline:none; }
.ce-list li button { background:transparent; border:none; color:#dc2626; cursor:pointer; padding:4px 8px; }

.ce-batch-pick { display:grid; gap:8px; grid-template-columns:repeat(auto-fill, minmax(220px,1fr)); max-height:280px; overflow:auto; padding:14px; background:#fff; border:1px solid #e6ecf5; border-radius:12px; }
.ce-batch-pick label { display:flex; gap:8px; align-items:center; padding:6px 8px; border-radius:8px; cursor:pointer; font-size:13px; }
.ce-batch-pick label:hover { background:#f1f5fb; }

.ce-bottom-bar { position:sticky; bottom:0; padding: 14px 28px; background:rgba(255,255,255,0.96); border-top:1px solid #e6ecf5; display:flex; justify-content:space-between; align-items:center; gap:14px; flex-wrap:wrap; backdrop-filter: blur(8px); }
.ce-bottom-bar .left { display:flex; gap:14px; align-items:center; flex-wrap:wrap; }
.ce-bottom-bar .left .pub-toggle { display:flex; gap:8px; align-items:center; padding:6px 12px; border:1px solid #d6dde9; border-radius:10px; cursor:pointer; font-weight:600; font-size:13px; }
.ce-bottom-bar .right { display:flex; gap:10px; }
.ce-bottom-bar .right button { padding:11px 22px; border-radius:11px; font-weight:700; font-size:13.5px; cursor:pointer; border:none; }
.ce-bottom-bar .right .btn-cancel { background:#f1f5fb; color:#5e6c84; }
.ce-bottom-bar .right .btn-save { background:linear-gradient(135deg,#01172e,#1f6fbf); color:#fff; box-shadow:0 6px 18px -8px rgba(1,23,46,.6); }

.ce-toast { position:fixed; right:24px; bottom:24px; background:#0f172a; color:#fff; padding:12px 18px; border-radius:12px; font-size:14px; box-shadow:0 8px 26px rgba(0,0,0,.25); transform:translateY(20px); opacity:0; transition:.25s; z-index:9999; }
.ce-toast.show { transform:translateY(0); opacity:1; }
.ce-toast.error { background:#b91c1c; }

/* Visibility & Contrast Safeguards against Admin Theme CSS overrides */
.ce-wrap { color:#0f172a; }
.ce-shell { overflow:visible !important; position:relative; }
.ce-hero { border-radius:18px 18px 0 0; }
.ce-hero p { color:#e2e8f0 !important; opacity:.92; }
.ce-hero .ce-status { color:#fff !important; }
.ce-hero .ce-actions .btn { display:inline-flex; align-items:center; gap:6px; text-decoration:none; }
.ce-hero .ce-actions .btn-primary { background:#ffffff !important; color:#01172e !important; }
.ce-hero .ce-actions .btn-ghost { background:rgba(255,255,255,.14) !important; color:#ffffff !important; border:1px solid rgba(255,255,255,.45) !important; }
.ce-tabs { gap:8px; }
.ce-tabs button { background:#ffffff !important; border:1px solid #cbd5e1 !important; color:#1e293b !important; opacity:1 !important; visibility:visible !important; }
.ce-tabs button:hover { background:#eef2f9 !important; color:#01172e !important; }
.ce-tabs button.active { background:#01172e !important; color:#ffffff !important; border-color:#01172e !important; }
.ce-body, .ce-section { background:#ffffff !important; color:#0f172a !important; }
.ce-section h3, .ce-section h4 { color:#01172e !important; }
.ce-section .hint { color:#475569 !important; }
.ce-field label { color:#1e293b !important; opacity:1 !important; visibility:visible !important; }
.ce-field input:not([type=checkbox]):not([type=radio]), .ce-field select, .ce-field textarea { background:#ffffff !important; color:#0f172a !important; border:1px solid #cbd5e1 !important; opacity:1 !important; visibility:visible !important; box-sizing:border-box; height:auto !important; min-height:42px !important; line-height:1.45 !important; padding:9px 12px !important; font-size:14px !important; }
.ce-shell select, #ceForm select { height:auto !important; min-height:42px !important; line-height:1.45 !important; padding:9px 32px 9px 12px !important; color:#0f172a !important; background-color:#ffffff !important; font-size:14px !important; text-indent:0 !important; -webkit-text-fill-color:#0f172a !important; }
.ce-field input::placeholder, .ce-field textarea::placeholder { color:#94a3b8 !important; opacity:1 !important; }
.ce-shell input[type=checkbox], .ce-shell input[type=radio] { -webkit-appearance:auto !important; appearance:auto !important; opacity:1 !important; position:static !important; width:18px !important; height:18px !important; min-width:18px !important; margin:0 !important; accent-color:#0f3a6b; display:inline-block !important; visibility:visible !important; cursor:pointer; }
.ce-shell .ce-addon-group .pill-select input { display:none !important; }
.ce-shell .ce-toggle span, .ce-shell .ce-batch-pick label, .ce-shell .ce-bottom-bar .pub-toggle { color:#0f172a !important; }
.ce-shell .add-opt { display:inline-flex !important; align-items:center; gap:6px; background:#f8fafc !important; color:#0f172a !important; border:1.5px dashed #94a3b8 !important; padding:9px 15px; border-radius:10px; font-weight:600; font-size:13px; cursor:pointer; }
.ce-shell .add-opt:hover { background:#01172e !important; color:#ffffff !important; border-style:solid !important; border-color:#01172e !important; }
.ce-bottom-bar { z-index:40; border-radius:0 0 18px 18px; }
.ce-bottom-bar .right .btn-cancel { background:#e2e8f0 !important; color:#1e293b !important; }
.ce-bottom-bar .right .btn-save { background:linear-gradient(135deg,#01172e,#1f6fbf) !important; color:#ffffff !important; }
@media (max-width: 768px) { .ce-grid { grid-template-columns:1fr !important; } .ce-body { padding:18px 14px !important; } .ce-hero { padding:20px 16px !important; } .ce-tabs { padding:12px 14px !important; } .ce-image-row { flex-direction:column; align-items:flex-start; } }
</style>

<section class="edu_admin_content">
<div class="edu_admin_right sectionHolder edu_main_wrapper">
	<div class="ce-wrap">
		<div class="ce-shell">
			<div class="ce-hero">
				<div>
					<h1><?php echo $is_new ? 'Create new course' : 'Edit course'; ?></h1>
					<p><?php echo $is_new ? 'Fill in the sections below, then save. Use “Listed on storefront” to control visibility.' : html_escape($name); ?></p>
				</div>
				<div class="ce-actions">
					<span class="ce-status <?php echo $is_published ? 'live' : 'draft'; ?>" id="ce-status-pill">
						<i class="fas fa-circle" style="font-size:8px;"></i>
						<span id="ce-status-text"><?php echo $is_published ? 'Listed on storefront' : 'Hidden from storefront'; ?></span>
					</span>
					<a href="<?php echo base_url('admin/course-manage'); ?>" class="btn btn-ghost"><i class="fas fa-arrow-left"></i> Back</a>
					<?php if (!$is_new): ?>
						<button type="button" id="ce-duplicate-btn" class="btn btn-ghost" title="Create a draft copy of this course"><i class="fas fa-copy"></i> Duplicate</button>
						<a id="ce-preview" target="_blank" rel="noopener" class="btn btn-primary"><i class="fas fa-external-link-alt"></i> Preview</a>
					<?php endif; ?>
				</div>
			</div>

			<div class="ce-tabs" role="tablist">
				<button type="button" data-tab="basics"     class="active">1. Basics</button>
				<button type="button" data-tab="pricing">2. Pricing</button>
				<button type="button" data-tab="variants">3. Variants</button>
				<button type="button" data-tab="addons">4. Add-ons</button>
				<button type="button" data-tab="curriculum">5. Curriculum &amp; enrollment</button>
				<button type="button" data-tab="seo">6. SEO</button>
			</div>

			<form id="ceForm" enctype="multipart/form-data" onsubmit="return false;">
				<input type="hidden" name="<?php echo $this->security->get_csrf_token_name(); ?>" value="<?php echo $this->security->get_csrf_hash(); ?>">
				<input type="hidden" name="course_id" value="<?php echo $id; ?>">
				<input type="hidden" name="variants_json" id="ce-variants-json" value="">
				<input type="hidden" name="addon_groups_json" id="ce-addon-json" value="">
				<input type="hidden" name="highlights_json"   id="ce-highlights-json" value="">
				<input type="hidden" name="curriculum_json"   id="ce-curriculum-json" value="">
				<input type="hidden" name="media_keep_ids_json" id="ce-media-keep-ids" value="<?php echo html_escape(json_encode(array_map('intval', array_column($media_items, 'id')))); ?>">

				<input type="hidden" name="is_published" id="ce-is-published" value="<?php echo $is_published ? '1' : '0'; ?>">

				<div class="ce-body">

					<!-- ===== BASICS ===== -->
					<div class="ce-pane active" data-pane="basics">
						<div class="ce-section">
							<h3>Course identity</h3>
							<div class="ce-grid">
								<div class="ce-field full">
									<label for="ce-name">Course name <span style="color:#dc2626;">*</span></label>
									<input type="text" id="ce-name" name="course_name" value="<?php echo html_escape($name); ?>" placeholder="Course title" required>
								</div>
								<div class="ce-field">
									<label for="ce-slug">URL slug <span class="hint" style="display:inline; margin-left:4px;">(auto-filled if blank)</span></label>
									<input type="text" id="ce-slug" name="slug" value="<?php echo html_escape($slug); ?>" placeholder="cma-foundation-2027">
								</div>
								<div class="ce-field">
									<label for="ce-cat">Category</label>
									<select id="ce-cat" name="cat_id">
										<option value="0">— None —</option>
										<?php foreach ((array) $categories as $cat): ?>
											<option value="<?php echo (int) $cat['id']; ?>" <?php echo $cat_id === (int) $cat['id'] ? 'selected' : ''; ?>><?php echo html_escape($cat['name']); ?></option>
										<?php endforeach; ?>
									</select>
								</div>
								<div class="ce-field">
									<label for="ce-subcat">Sub-category</label>
									<select id="ce-subcat" name="sub_cat_id">
										<option value="0">— None —</option>
										<?php foreach ((array) $subcategories as $sub): ?>
											<option value="<?php echo (int) $sub['id']; ?>" data-cat="<?php echo (int) $sub['cat_id']; ?>" <?php echo $sub_cat_id === (int) $sub['id'] ? 'selected' : ''; ?>><?php echo html_escape($sub['name']); ?></option>
										<?php endforeach; ?>
									</select>
                                                                        <p class="hint" style="margin-top:6px;">The same category and sub-category are used for courses and PDF products.</p>
								</div>
								<div class="ce-field">
									<label for="ce-lang">Language</label>
									<input type="text" id="ce-lang" name="language" value="<?php echo html_escape($language); ?>" placeholder="English / Bengali / Bilingual">
								</div>
								<div class="ce-field">
									<label for="ce-level">Difficulty / level</label>
									<select id="ce-level" name="level">
										<option value="">— Choose —</option>
										<?php foreach (array('Beginner','Intermediate','Advanced','All levels') as $lv): ?>
											<option value="<?php echo $lv; ?>" <?php echo $level === $lv ? 'selected' : ''; ?>><?php echo $lv; ?></option>
										<?php endforeach; ?>
									</select>
								</div>
								<div class="ce-field full">
									<label class="ce-toggle">
										<input type="checkbox" id="ce-published-cb" <?php echo $is_published ? 'checked' : ''; ?> data-symb="no">
										<span><strong>Listed on storefront</strong> — buyers see this course in the catalog and can purchase. Turn off to hide it without deleting.</span>
									</label>
								</div>
								<div class="ce-field full">
									<label for="ce-image">Cover image (16:9 recommended, ≤ 2&nbsp;MB)</label>
									<div class="ce-image-row">
										<div class="ce-image-preview" id="ce-img-preview">
											<?php if ($image_url !== ''): ?><img src="<?php echo html_escape($image_url); ?>" alt=""><?php else: ?>No image<?php endif; ?>
										</div>
										<input type="file" id="ce-image" name="image" accept="image/*" data-symb="no">
									</div>
								</div>
								<div class="ce-field full">
									<label for="ce-promo-video">Product video (YouTube link, optional)</label>
									<input type="url" id="ce-promo-video" name="promo_video_url" maxlength="500" value="<?php echo html_escape($promo_video_url); ?>" placeholder="https://www.youtube.com/watch?v=..." data-symb="no">
									<p class="hint" style="margin-top:6px;">Paste a YouTube watch, share, Shorts, Live or embed link. It will appear on this product's public detail page.</p>
								</div>
								<div class="ce-field full">
									<label>Product gallery</label>
									<p class="hint">Add multiple product images and YouTube videos. Buyers can browse them in an Amazon/Flipkart-style gallery. Removing an image here deletes its old file after the course saves successfully.</p>
									<div class="ce-media-grid" id="ce-media-grid">
										<?php foreach ($media_items as $media):
											$mid = (int)($media['id'] ?? 0);
											$mtype = strtolower((string)($media['media_type'] ?? 'image'));
											if ($mid <= 0) continue;
										?>
										<div class="ce-media-card" data-media-id="<?php echo $mid; ?>">
											<div class="preview">
											<?php if ($mtype === 'youtube'): ?>
												<div class="video"><i class="fab fa-youtube" style="font-size:28px;color:#dc2626;display:block;margin-bottom:6px;"></i><?php echo html_escape((string)($media['video_url'] ?? 'YouTube video')); ?></div>
											<?php else: ?>
												<img src="<?php echo html_escape(base_url('uploads/courses/'.(string)($media['file_name'] ?? ''))); ?>" alt="Product gallery image">
											<?php endif; ?>
											</div>
											<div class="meta"><span><?php echo $mtype === 'youtube' ? 'Video' : 'Image'; ?></span><button type="button" class="ce-remove-media">Remove</button></div>
										</div>
										<?php endforeach; ?>
									</div>
									<div class="ce-grid">
										<div class="ce-field">
											<label for="ce-gallery-images">Add gallery images (up to 12)</label>
											<input type="file" id="ce-gallery-images" name="gallery_images[]" accept="image/jpeg,image/png,image/webp" multiple data-symb="no">
										</div>
										<div class="ce-field">
											<label for="ce-gallery-videos">Add YouTube videos (one link per line)</label>
											<textarea id="ce-gallery-videos" name="gallery_video_urls" rows="4" maxlength="6000" placeholder="https://youtu.be/...&#10;https://www.youtube.com/watch?v=..." data-symb="no"></textarea>
										</div>
									</div>
								</div>
								<div class="ce-field full">
									<label for="ce-short">Short description</label>
									<textarea id="ce-short" name="short_description" maxlength="500" data-symb="no" placeholder="Summary for listings and search (max 500 characters)"><?php echo html_escape($short_desc); ?></textarea>
								</div>
								<div class="ce-field full">
									<label for="ce-long">Long description / sales page (HTML allowed)</label>
									<textarea id="ce-long" name="long_description" rows="8" data-symb="no" style="min-height:160px;"><?php echo html_escape($long_desc); ?></textarea>
								</div>
							</div>
						</div>

						<div class="ce-section">
							<h3>Highlights</h3>
							<ul class="ce-list" id="ce-highlights"></ul>
							<button type="button" class="add-opt" id="ce-add-highlight"><i class="fas fa-plus"></i> Add highlight</button>
						</div>
					</div>

					<!-- ===== PRICING ===== -->
					<div class="ce-pane" data-pane="pricing">
						<div class="ce-section">
							<h3>Enrollment / Checkout Mode</h3>
							<p class="hint">Enable <strong>Contact / Enquiry Only</strong> if you want to publish this course without online checkout and send students to your custom contact link (WhatsApp, Google Form, phone, etc.).</p>
							<div style="margin-bottom:20px;padding:16px;border:1.5px solid #cbd5e1;border-radius:12px;background:#f8fafc;">
								<label class="ce-toggle" style="align-items:flex-start;white-space:normal;">
									<input type="checkbox" name="is_contact_only" id="ce-contact-only" value="1" <?php echo $is_contact_only ? 'checked' : ''; ?>>
									<span><strong>Contact / Enquiry Only (Disable Online Checkout)</strong><br><small>Replaces "Add to Cart" and "Enroll Now" with a Contact button that opens the link you paste below.</small></span>
								</label>
								<div id="ce-contact-only-fields" style="margin-top:14px;<?php echo $is_contact_only ? '' : 'display:none;'; ?>">
									<div class="ce-grid">
										<div class="ce-field">
											<label for="ce-contact-url">Contact / Redirect Link (URL) <span style="color:#dc2626;">*</span></label>
											<input type="url" name="contact_url" id="ce-contact-url" value="<?php echo html_escape($contact_url); ?>" placeholder="https://wa.me/91... or https://forms.gle/...">
											<small>Paste any WhatsApp link, Google Form, website URL, or <code>tel:+91...</code>.</small>
										</div>
										<div class="ce-field">
											<label for="ce-contact-label">Button Text (Optional)</label>
											<input type="text" name="contact_button_label" id="ce-contact-label" maxlength="80" value="<?php echo html_escape($contact_button_label); ?>" placeholder="Contact to Enroll">
											<small>Defaults to <strong>Contact to Enroll</strong> if left blank.</small>
										</div>
									</div>
								</div>
							</div>

							<div id="ce-checkout-pricing-blocks">
							<h3>Product type</h3>
							<p class="hint">Choose whether this course may contain a physical item. Delivery is charged only when the buyer chooses home delivery.</p>
							<div class="ce-field full" style="display:flex; flex-direction:column; gap:12px;">
								<label class="ce-toggle" style="align-items:flex-start; white-space:normal;">
									<input type="radio" name="fulfillment_type" value="shippable" <?php echo $fulfillment_type !== 'digital' ? 'checked' : ''; ?>>
									<span><strong>Course can include physical items</strong> — use this for a physical product or for optional hard-copy add-ons.</span>
								</label>
								<label class="ce-toggle" style="align-items:flex-start; white-space:normal;">
									<input type="radio" name="fulfillment_type" value="digital" <?php echo $fulfillment_type === 'digital' ? 'checked' : ''; ?>>
									<span><strong>Virtual / online only</strong> — no printed materials. Book-style add-on groups are hidden on the storefront and checkout will not charge or ship physical items.</span>
								</label>
							</div>
							<div id="ce-direct-physical-wrap" style="margin-top:16px;padding:16px;border:1px solid #dbe5f3;border-radius:12px;background:#f8fbff;">
								<label class="ce-toggle" style="align-items:flex-start;white-space:normal;">
									<input type="checkbox" name="requires_delivery_address" id="ce-direct-physical" value="1" <?php echo $direct_physical_product ? 'checked' : ''; ?>>
									<span><strong>The course price itself includes a physical item</strong><br><small>Enable when the base product must be picked up or delivered. Leave off when physical books are only an optional add-on.</small></span>
								</label>
								<div id="ce-direct-delivery-fields" style="margin-top:14px;">
									<div class="ce-grid">
										<div class="ce-field">
											<label>Available fulfilment options</label>
											<label style="font-weight:400;"><input type="checkbox" class="ce-book-mode" value="self_pickup" <?php echo in_array('self_pickup', $book_shipping_modes, true) ? 'checked' : ''; ?>> Self pickup — always ₹0</label>
											<label style="font-weight:400;"><input type="checkbox" class="ce-book-mode" value="home_delivery" <?php echo in_array('home_delivery', $book_shipping_modes, true) ? 'checked' : ''; ?>> Home delivery</label>
											<input type="hidden" name="book_shipping_modes" id="ce-book-shipping-modes" value="<?php echo html_escape(implode(',', $book_shipping_modes)); ?>">
										</div>
										<div class="ce-field">
											<label for="ce-home-delivery-fee">Home-delivery charge (₹)</label>
											<input type="number" min="0" step="0.01" name="physical_home_delivery_fee" id="ce-home-delivery-fee" value="<?php echo html_escape($physical_home_delivery_fee); ?>">
											<small>Added only for home delivery. Self pickup never receives this charge.</small>
										</div>
									</div>
								</div>
							</div>
						</div>
						<div class="ce-section" id="ce-headline-price-section">
							<h3>Headline price <span id="ce-price-override-note" style="display:none;margin-left:8px;font-size:11px;font-weight:600;background:#fef3c7;color:#92400e;padding:3px 8px;border-radius:6px;">Auto-set from variants</span></h3>
							<p class="hint" id="ce-price-hint">Required when no variants are defined. If you add Variants, the lowest variant price is used automatically here.</p>
							<div class="ce-pricing-card">
								<div class="ce-price-pill">
									<h4>MRP (₹)</h4>
									<input type="number" min="0" step="1" name="mrp" value="<?php echo html_escape($mrp); ?>">
								</div>
								<div class="ce-price-pill">
									<h4>Sale price (₹) <span style="color:#dc2626;">*</span></h4>
									<input type="number" min="0" step="1" name="sale_price" id="ce-sale-price" value="<?php echo html_escape($sale); ?>" <?php echo $is_contact_only ? '' : 'required'; ?>>
								</div>
								<div class="ce-price-pill">
									<h4>You save</h4>
									<div class="v" id="ce-save-display">—</div>
								</div>
							</div>
						</div>
						<div class="ce-section">
							<h3>Convenience charge</h3>
							<p class="hint">Optional flat amount added <strong>per enrollment</strong> for this course (e.g. payment gateway / platform fee). It appears as a separate line on the invoice and is included in the total the buyer pays. Use <strong>0</strong> to disable.</p>
							<div class="ce-field" style="max-width:280px;">
								<label for="ce-conv-fee">Convenience charge (₹)</label>
								<input type="number" min="0" step="1" name="convenience_fee" id="ce-conv-fee" value="<?php echo html_escape($convenience_fee); ?>">
							</div>
						</div>
						</div><!-- /#ce-checkout-pricing-blocks -->
					</div>

					<!-- ===== VARIANTS ===== -->
					<div class="ce-pane" data-pane="variants">
						<div class="ce-section">
							<h3>Course Variants</h3>
							<p class="hint">Create pricing variants (e.g., Duration, Mode) that replace the base price. Each variant can automatically enroll buyers into specific batches.</p>
							<div id="ce-variants-host"></div>
							<div style="text-align:center; margin-top:14px;">
								<button type="button" class="add-opt" id="ce-add-variant" style="font-size:14px; padding:12px 24px;">
									<i class="fas fa-plus"></i> Add a Variant
								</button>
							</div>
						</div>
					</div>

					<!-- ===== ADDONS ===== -->
					<div class="ce-pane" data-pane="addons">
						<div class="ce-section">
							<h3>Custom add-on groups</h3>
							<p class="hint" style="margin-bottom:12px;">Single-choice: one option. Multi-choice: any combination. Optional: show a group only when a specific option is chosen in an earlier single-choice group.</p>
							<div style="margin-bottom:16px;padding:14px;border:1px solid #dbe5f3;border-radius:12px;background:#f8fbff;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
								<div><strong>Physical book / kit add-on</strong><div class="hint" style="margin:3px 0 0;">Creates “PDF / Hard Copy” and a dependent “Self pickup / Home delivery” choice. Edit the prices after adding.</div></div>
								<button type="button" class="add-opt" id="ce-add-physical-preset"><i class="fas fa-truck"></i> Add physical add-on</button>
							</div>
							<div id="ce-addons-host"></div>
							<div style="text-align:center; margin-top:14px;">
								<button type="button" class="add-opt" id="ce-add-group" style="font-size:14px; padding:12px 24px;">
									<i class="fas fa-plus"></i> Add new add-on group
								</button>
							</div>
						</div>
					</div>

					<!-- ===== CURRICULUM ===== -->
					<div class="ce-pane" data-pane="curriculum">
						<div class="ce-section">
							<h3>Curriculum outline</h3>
							<div id="ce-curriculum-host"></div>
							<button type="button" class="add-opt" id="ce-add-section" style="margin-top:8px;"><i class="fas fa-plus"></i> Add a section</button>
						</div>

						<div class="ce-section">
							<h3>Auto-enrollment batches</h3>
							<p class="hint">Paid buyers are enrolled into every batch you tick below.</p>
							<?php if (!empty($batches_list)): ?>
							<div class="ce-batch-pick">
								<?php foreach ($batches_list as $b): $bid=(int)$b['id']; ?>
									<label>
										<input type="checkbox" name="enroll_batch_ids[]" value="<?php echo $bid; ?>" <?php echo in_array($bid, $enroll_batches, true) ? 'checked' : ''; ?>>
										<span><?php echo html_escape($b['batch_name']); ?> <small style="color:#8a98ad;">#<?php echo $bid; ?></small></span>
									</label>
								<?php endforeach; ?>
							</div>
							<?php else: ?>
								<p class="hint">No batches found yet. Create one from <a href="<?php echo base_url('admin/batch-manage'); ?>">Batch manage</a> first.</p>
							<?php endif; ?>
						</div>
					</div>

					<!-- ===== SEO ===== -->
					<div class="ce-pane" data-pane="seo">
						<div class="ce-section">
							<h3>Search-engine snippet</h3>
							<div class="ce-grid">
								<div class="ce-field full">
									<label for="ce-seo-title">SEO title</label>
									<input type="text" id="ce-seo-title" name="seo_title" data-symb="no" maxlength="180" value="<?php echo html_escape($seo_title); ?>">
								</div>
								<div class="ce-field full">
									<label for="ce-seo-desc">Meta description</label>
									<textarea id="ce-seo-desc" name="seo_description" data-symb="no" maxlength="300"><?php echo html_escape($seo_desc); ?></textarea>
								</div>
								<div class="ce-field full">
									<label for="ce-seo-kw">Keywords (comma separated)</label>
									<input type="text" id="ce-seo-kw" name="seo_keywords" data-symb="no" value="<?php echo html_escape($seo_keywords); ?>">
								</div>
							</div>
						</div>
					</div>

				</div>

				<!-- ===== Sticky save bar ===== -->
				<div class="ce-bottom-bar">
					<div class="left" style="display:flex;align-items:center;gap:8px;color:#475569;font-size:13px;">
						<i class="fas fa-globe" style="color:#10b981;"></i>
						<span>Visibility is controlled by “Listed on storefront” in Basics. Other edits apply when you save.</span>
					</div>
					<div class="right">
						<button type="button" class="btn-cancel" id="ce-cancel">Cancel</button>
						<button type="button" class="btn-save" id="ce-save-btn"><i class="fas fa-save"></i> Save course</button>
					</div>
				</div>
			</form>
		</div>
	</div>
</div>
</section>

<div class="ce-toast" id="ceToast"></div>

<script>
(function () {
	'use strict';

	function syncDirectDeliveryUi() {
		var shippable = document.querySelector('input[name="fulfillment_type"]:checked');
		var wrap = document.getElementById('ce-direct-physical-wrap');
		var direct = document.getElementById('ce-direct-physical');
		var fields = document.getElementById('ce-direct-delivery-fields');
		var modes = [];
		document.querySelectorAll('.ce-book-mode:checked').forEach(function (el) { modes.push(el.value); });
		document.getElementById('ce-book-shipping-modes').value = modes.join(',');
		if (wrap) wrap.style.display = shippable && shippable.value === 'shippable' ? '' : 'none';
		if (fields) fields.style.display = direct && direct.checked ? '' : 'none';
		var home = document.querySelector('.ce-book-mode[value="home_delivery"]');
		var fee = document.getElementById('ce-home-delivery-fee');
		if (fee) fee.disabled = !(direct && direct.checked && home && home.checked);
	}
	document.querySelectorAll('input[name="fulfillment_type"], #ce-direct-physical, .ce-book-mode').forEach(function (el) {
		el.addEventListener('change', syncDirectDeliveryUi);
	});
	syncDirectDeliveryUi();

	// ---------- Tab switching ----------
	document.querySelectorAll('.ce-tabs button').forEach(function (b) {
		b.addEventListener('click', function () {
			document.querySelectorAll('.ce-tabs button').forEach(function (bb) { bb.classList.remove('active'); });
			document.querySelectorAll('.ce-pane').forEach(function (p) { p.classList.remove('active'); });
			b.classList.add('active');
			var t = b.getAttribute('data-tab');
			var pane = document.querySelector('.ce-pane[data-pane="' + t + '"]');
			if (pane) pane.classList.add('active');
		});
	});

	function toast(msg, isErr) {
		var t = document.getElementById('ceToast');
		t.textContent = msg;
		t.classList.toggle('error', !!isErr);
		t.classList.add('show');
		clearTimeout(t._h);
		t._h = setTimeout(function () { t.classList.remove('show'); }, 3500);
	}

	// ---------- Slug auto-fill ----------
	function slugify(s) {
		return (s || '')
			.toLowerCase().normalize('NFKD')
			.replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 160);
	}
	var nameEl = document.getElementById('ce-name');
	var slugEl = document.getElementById('ce-slug');
	nameEl.addEventListener('blur', function () {
		if (!slugEl.value) slugEl.value = slugify(nameEl.value);
	});

	// ---------- Image preview ----------
	function bindPreview(inputId, prevId) {
		var inp = document.getElementById(inputId);
		var prev = document.getElementById(prevId);
		if (!inp || !prev) return;
		inp.addEventListener('change', function () {
			var f = inp.files && inp.files[0];
			if (!f) return;
			var u = URL.createObjectURL(f);
			prev.innerHTML = '<img src="' + u + '" alt="">';
		});
	}
	bindPreview('ce-image', 'ce-img-preview');

	// ---------- Storefront visibility (checkbox → hidden is_published + hero pill) ----------
	(function () {
		var h = document.getElementById('ce-is-published');
		var cb = document.getElementById('ce-published-cb');
		var pill = document.getElementById('ce-status-pill');
		var txt = document.getElementById('ce-status-text');
		if (!h || !cb || !pill || !txt) return;
		function syncPubUi() {
			h.value = cb.checked ? '1' : '0';
			if (cb.checked) {
				pill.classList.add('live');
				pill.classList.remove('draft');
				txt.textContent = 'Listed on storefront';
			} else {
				pill.classList.remove('live');
				pill.classList.add('draft');
				txt.textContent = 'Hidden from storefront';
			}
		}
		cb.addEventListener('change', syncPubUi);
		syncPubUi();
	})();

	// ---------- Pricing live save calc ----------
	function updateSave() {
		var mrp = parseFloat(document.querySelector('input[name=mrp]').value) || 0;
		var sale = parseFloat(document.querySelector('input[name=sale_price]').value) || 0;
		var diff = Math.max(0, mrp - sale);
		var el = document.getElementById('ce-save-display');
		if (el) el.textContent = diff > 0 ? '₹' + diff.toLocaleString('en-IN') : '—';
	}
	document.querySelector('input[name=mrp]').addEventListener('input', updateSave);
	document.querySelector('input[name=sale_price]').addEventListener('input', updateSave);
	updateSave();

	function filterSubcatsByCategory() {
		var catEl = document.getElementById('ce-cat');
		var subEl = document.getElementById('ce-subcat');
		if (!catEl || !subEl) return;
		var cat = parseInt(catEl.value, 10) || 0;
		var current = parseInt(subEl.value, 10) || 0;
		Array.prototype.forEach.call(subEl.options, function (opt) {
			if (opt.value === '0') { opt.hidden = false; return; }
			var oc = parseInt(opt.getAttribute('data-cat'), 10) || 0;
			opt.hidden = (cat > 0 && oc !== cat);
		});
		var sel = subEl.querySelector('option[value="' + current + '"]');
		if (sel && sel.hidden) subEl.value = '0';
	}
	var ceCat = document.getElementById('ce-cat');
	if (ceCat) {
		ceCat.addEventListener('change', filterSubcatsByCategory);
		filterSubcatsByCategory();
	}

	// ---------- Highlights (chip list) ----------
	var initHighlights = <?php echo json_encode(array_values(array_filter(array_map('strval', (array) $highlights)))); ?>;
	var hlList = document.getElementById('ce-highlights');
	function addHighlight(text) {
		var li = document.createElement('li');
		li.innerHTML = '<input type="text" value="' + (text || '').replace(/"/g, '&quot;') + '" placeholder="Highlight"><button type="button" title="Remove">&times;</button>';
		li.querySelector('button').addEventListener('click', function () { li.remove(); });
		hlList.appendChild(li);
	}
	initHighlights.forEach(function (h) { addHighlight(h); });
	if (initHighlights.length === 0) addHighlight('');
	document.getElementById('ce-add-highlight').addEventListener('click', function () { addHighlight(''); });

	// ---------- Curriculum sections ----------
	var initCurriculum = <?php echo json_encode((array) $curriculum); ?>;
	var curHost = document.getElementById('ce-curriculum-host');
	function addCurriculumSection(s) {
		s = s || { title: '', items: [''] };
		var wrap = document.createElement('div');
		wrap.className = 'ce-addon-group';
		wrap.style.background = '#fff';
		wrap.innerHTML =
			'<div class="ce-grp-head">' +
				'<input type="text" placeholder="Section title (e.g. Module 1: Foundations)" value="' + ((s.title || '') + '').replace(/"/g, '&quot;') + '">' +
				'<button type="button" class="delete-grp"><i class="fas fa-trash"></i> Remove section</button>' +
			'</div>' +
			'<ul class="ce-list cur-items"></ul>' +
			'<button type="button" class="add-opt cur-add"><i class="fas fa-plus"></i> Add a topic</button>';
		var ul = wrap.querySelector('.cur-items');
		(s.items || ['']).forEach(function (it) {
			var li = document.createElement('li');
			li.innerHTML = '<input type="text" value="' + ((it || '') + '').replace(/"/g, '&quot;') + '" placeholder="Topic / lesson"><button type="button">&times;</button>';
			li.querySelector('button').addEventListener('click', function () { li.remove(); });
			ul.appendChild(li);
		});
		wrap.querySelector('.cur-add').addEventListener('click', function () {
			var li = document.createElement('li');
			li.innerHTML = '<input type="text" placeholder="Topic / lesson"><button type="button">&times;</button>';
			li.querySelector('button').addEventListener('click', function () { li.remove(); });
			ul.appendChild(li);
		});
		wrap.querySelector('.delete-grp').addEventListener('click', function () { wrap.remove(); });
		curHost.appendChild(wrap);
	}
	initCurriculum.forEach(addCurriculumSection);
	document.getElementById('ce-add-section').addEventListener('click', function () { addCurriculumSection(); });

	// ---------- ADD-ON GROUPS ----------
	var initAddons = <?php echo json_encode($addon_groups, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
	var addonsHost = document.getElementById('ce-addons-host');
	var grpCounter = 0;

	function buildOptionRow(opt) {
		opt = opt || { label: '', price_delta: 0, sku: '', default_selected: 0 };
		var tr = document.createElement('tr');
		var oid = (opt.id && String(opt.id).trim()) ? String(opt.id).trim().replace(/"/g, '') : '';
		if (oid) tr.dataset.optId = oid;
		tr.innerHTML =
			'<td><input type="text" class="opt-label" value="' + ((opt.label || '') + '').replace(/"/g, '&quot;') + '" placeholder="Option label"></td>' +
			'<td><input type="number" class="opt-price" value="' + (Number(opt.price_delta) || 0) + '" step="0.01" min="0"></td>' +
			'<td><input type="text" class="opt-sku" value="' + ((opt.sku || '') + '').replace(/"/g, '&quot;') + '" placeholder="SKU (optional)"></td>' +
			'<td style="text-align:center;"><input type="checkbox" class="opt-default" ' + (opt.default_selected ? 'checked' : '') + '></td>' +
			'<td><button type="button" class="opt-del" title="Remove option">&times;</button></td>';
		tr.querySelector('.opt-del').addEventListener('click', function () { tr.remove(); refreshAddonDepUi(); });
		var olab = tr.querySelector('.opt-label');
		if (olab) olab.addEventListener('input', function () { refreshAddonDepUi(); });
		return tr;
	}

	function findAddonCardByGid(gid) {
		var found = null;
		addonsHost.querySelectorAll('.ce-addon-group').forEach(function (c) {
			if (c.dataset.gid === gid) found = c;
		});
		return found;
	}

	function fillDepOptsForCard(card) {
		var parSel = card.querySelector('.dep-parent');
		var optSel = card.querySelector('.dep-opt');
		if (!parSel || !optSel) return;
		var gid = parSel.value;
		var keep = optSel.value;
		optSel.innerHTML = '<option value="">— Option —</option>';
		if (!gid) return;
		var par = findAddonCardByGid(gid);
		if (!par) return;
		par.querySelectorAll('.opts-body tr').forEach(function (tr, oix) {
			var lab = (tr.querySelector('.opt-label').value || '').trim();
			var id = (tr.dataset.optId || '').trim();
			if (!lab) return;
			if (!id) id = 'o_' + (par.dataset.gid || 'g') + '_' + (oix + 1);
			var o = document.createElement('option');
			o.value = id;
			o.textContent = lab;
			optSel.appendChild(o);
		});
		if (keep) {
			for (var i = 0; i < optSel.options.length; i++) {
				if (optSel.options[i].value === keep) { optSel.value = keep; break; }
			}
		}
	}

	function refreshAddonDepUi() {
		var cards = addonsHost.querySelectorAll('.ce-addon-group');
		cards.forEach(function (card, idx) {
			var row = card.querySelector('.ce-dep-row');
			if (!row) return;
			var en = card.querySelector('.dep-en');
			var fields = card.querySelector('.ce-dep-fields');
			var parSel = card.querySelector('.dep-parent');
			var optSel = card.querySelector('.dep-opt');
			if (idx === 0) {
				row.style.display = 'none';
				if (en) en.checked = false;
				if (fields) fields.style.display = 'none';
				if (parSel) parSel.innerHTML = '';
				if (optSel) optSel.innerHTML = '<option value="">— Option —</option>';
				return;
			}
			row.style.display = '';
			var prevVal = parSel.value;
			parSel.innerHTML = '<option value="">— Earlier group —</option>';
			for (var i = 0; i < idx; i++) {
				var pc = cards[i];
				var id = pc.dataset.gid;
				var lab = (pc.querySelector('.grp-label').value || '').trim() || id;
				var opt = document.createElement('option');
				opt.value = id;
				opt.textContent = lab;
				parSel.appendChild(opt);
			}
			if (prevVal) {
				for (var j = 0; j < parSel.options.length; j++) {
					if (parSel.options[j].value === prevVal) { parSel.value = prevVal; break; }
				}
			}
			fillDepOptsForCard(card);
		});
	}

	function wireDepRow(card) {
		var en = card.querySelector('.dep-en');
		var fields = card.querySelector('.ce-dep-fields');
		var parSel = card.querySelector('.dep-parent');
		if (!en || !fields || !parSel) return;
		en.addEventListener('change', function () {
			fields.style.display = en.checked ? 'flex' : 'none';
			if (!en.checked) {
				parSel.value = '';
				var os = card.querySelector('.dep-opt');
				if (os) os.innerHTML = '<option value="">— Option —</option>';
			}
		});
		parSel.addEventListener('change', function () { fillDepOptsForCard(card); });
	}

	function buildGroupCard(g) {
		grpCounter++;
		g = g || { id: 'g_' + grpCounter, label: '', help: '', type: 'multi', required: 0, options: [] };

		var initDepG = (g.depends_on_group_id && String(g.depends_on_group_id).trim()) ? String(g.depends_on_group_id).trim() : '';
		var initDepO = (g.depends_on_option_id && String(g.depends_on_option_id).trim()) ? String(g.depends_on_option_id).trim() : '';

		var card = document.createElement('div');
		card.className = 'ce-addon-group';
		card.dataset.gid = g.id || 'g_' + grpCounter;

		var groupName = 'gtype_' + grpCounter;
		card.innerHTML =
			'<div class="ce-grp-head">' +
				'<input type="text" class="grp-label" placeholder="Group label" value="' + ((g.label || '') + '').replace(/"/g, '&quot;') + '">' +
				'<div class="pill-select">' +
					'<label class="' + (g.type === 'single' ? 'active' : '') + '"><input type="radio" name="' + groupName + '" value="single" ' + (g.type === 'single' ? 'checked' : '') + '> Single choice</label>' +
					'<label class="' + (g.type !== 'single' ? 'active' : '') + '"><input type="radio" name="' + groupName + '" value="multi" ' + (g.type !== 'single' ? 'checked' : '') + '> Multi choice</label>' +
				'</div>' +
				'<label class="grp-required"><input type="checkbox" class="grp-req" ' + (g.required ? 'checked' : '') + '> Required</label>' +
				'<button type="button" class="delete-grp"><i class="fas fa-trash"></i></button>' +
			'</div>' +
			'<div class="ce-grp-help">' +
				'<input type="text" class="grp-help" placeholder="Optional helper under the label" value="' + ((g.help || '') + '').replace(/"/g, '&quot;') + '">' +
			'</div>' +
			'<table>' +
				'<thead><tr><th>Label</th><th style="width:120px;">Price (₹)</th><th style="width:140px;">SKU</th><th style="width:90px; text-align:center;">Default</th><th style="width:40px;"></th></tr></thead>' +
				'<tbody class="opts-body"></tbody>' +
			'</table>' +
			'<button type="button" class="add-opt"><i class="fas fa-plus"></i> Add option</button>' +
			'<div class="ce-dep-row" style="margin-top:14px;padding-top:12px;border-top:1px solid #e3eafa;">' +
				'<label class="grp-required" style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">' +
					'<input type="checkbox" class="dep-en"> Show only when a specific option is selected in an earlier <strong>single-choice</strong> group' +
				'</label>' +
				'<div class="ce-dep-fields" style="display:none;flex-wrap:wrap;align-items:center;gap:10px;">' +
					'<span style="font-size:12px;color:#5e6c84;">Group</span> <select class="dep-parent" style="min-width:180px;padding:8px 10px;border-radius:8px;border:1px solid #d6dde9;font-size:13px;"></select>' +
					'<span style="font-size:12px;color:#5e6c84;">Option</span> <select class="dep-opt" style="min-width:180px;padding:8px 10px;border-radius:8px;border:1px solid #d6dde9;font-size:13px;"></select>' +
				'</div>' +
			'</div>';

		var tbody = card.querySelector('.opts-body');
		(g.options && g.options.length ? g.options : [{}, {}]).forEach(function (opt) {
			tbody.appendChild(buildOptionRow(opt));
		});

		card.querySelectorAll('.pill-select label').forEach(function (lab) {
			lab.addEventListener('click', function () {
				card.querySelectorAll('.pill-select label').forEach(function (l) { l.classList.remove('active'); });
				lab.classList.add('active');
			});
		});
		card.querySelectorAll('.pill-select input[type=radio]').forEach(function (ri) {
			ri.addEventListener('change', function () { refreshAddonDepUi(); });
		});

		card.querySelector('.add-opt').addEventListener('click', function () {
			tbody.appendChild(buildOptionRow());
			refreshAddonDepUi();
		});
		card.querySelector('.delete-grp').addEventListener('click', function () {
			if (confirm('Remove this entire add-on group?')) { card.remove(); refreshAddonDepUi(); }
		});

		var glab = card.querySelector('.grp-label');
		if (glab) glab.addEventListener('input', function () { refreshAddonDepUi(); });

		addonsHost.appendChild(card);
		wireDepRow(card);
		refreshAddonDepUi();
		if (initDepG && initDepO) {
			var rowEl = card.querySelector('.ce-dep-row');
			if (rowEl && rowEl.style.display !== 'none') {
				card.querySelector('.dep-en').checked = true;
				card.querySelector('.ce-dep-fields').style.display = 'flex';
				card.querySelector('.dep-parent').value = initDepG;
				fillDepOptsForCard(card);
				card.querySelector('.dep-opt').value = initDepO;
			}
		}
	}

	(initAddons || []).forEach(buildGroupCard);
	document.getElementById('ce-add-group').addEventListener('click', function () { buildGroupCard(); });
	document.getElementById('ce-add-physical-preset').addEventListener('click', function () {
		var stamp = String(Date.now());
		var materialGroup = 'g_material_' + stamp;
		var hardCopyOption = 'hardcopy_' + stamp;
		buildGroupCard({
			id: materialGroup,
			label: 'Study material',
			help: 'Choose digital PDF or printed hard-copy books.',
			type: 'single',
			required: 1,
			options: [
				{id: 'pdf_' + stamp, label: 'PDF', price_delta: 0, sku: 'book_pdf', default_selected: 1},
				{id: hardCopyOption, label: 'Hard Copy Books', price_delta: 399, sku: 'book_hardcopy', default_selected: 0}
			]
		});
		buildGroupCard({
			id: 'g_delivery_' + stamp,
			label: 'Book delivery',
			help: 'Self pickup is free. The home-delivery option price is the delivery charge.',
			type: 'single',
			required: 1,
			depends_on_group_id: materialGroup,
			depends_on_option_id: hardCopyOption,
			options: [
				{id: 'self_pickup_' + stamp, label: 'Self pickup', price_delta: 0, sku: 'ship_pick', default_selected: 1},
				{id: 'home_delivery_' + stamp, label: 'Home Delivery', price_delta: 0, sku: 'ship_home', default_selected: 0}
			]
		});
		toast('Physical add-on added. Set the hard-copy and home-delivery prices, then save.');
	});

	function collectAddonGroups() {
		var out = [];
		document.querySelectorAll('#ce-addons-host .ce-addon-group').forEach(function (card, gix) {
			var label = (card.querySelector('.grp-label').value || '').trim();
			if (!label) return;
			var typeInput = card.querySelector('input[type=radio]:checked');
			var type = typeInput ? typeInput.value : 'multi';
			var required = card.querySelector('.grp-req').checked ? 1 : 0;
			var help = (card.querySelector('.grp-help').value || '').trim();
			var gid = card.dataset.gid || ('g' + (gix + 1));
			var opts = [];
			card.querySelectorAll('.opts-body tr').forEach(function (tr, oix) {
				var ol = (tr.querySelector('.opt-label').value || '').trim();
				if (!ol) return;
				var optId = (tr.dataset.optId || '').trim();
				if (!optId) optId = 'o_' + gid + '_' + (oix + 1);
				tr.dataset.optId = optId;
				opts.push({
					id: optId,
					label: ol,
					price_delta: parseFloat(tr.querySelector('.opt-price').value) || 0,
					sku: (tr.querySelector('.opt-sku').value || '').trim(),
					default_selected: tr.querySelector('.opt-default').checked ? 1 : 0,
					sort_order: oix
				});
			});
			if (!opts.length) return;
			var depG = '';
			var depO = '';
			var den = card.querySelector('.dep-en');
			if (den && den.checked) {
				depG = (card.querySelector('.dep-parent').value || '').trim();
				depO = (card.querySelector('.dep-opt').value || '').trim();
			}
			out.push({
				id: gid,
				label: label,
				help: help,
				type: type,
				required: required,
				sort_order: gix,
				depends_on_group_id: depG,
				depends_on_option_id: depO,
				options: opts
			});
		});
		return out;
	}

	// ---------- VARIANTS ----------
	var initVariants = <?php
		$init_v = isset($variants) ? $variants : array();
		foreach ($init_v as &$_iv) {
			if (isset($_iv['enroll_batch_ids']) && is_string($_iv['enroll_batch_ids'])) {
				$_decoded = json_decode($_iv['enroll_batch_ids'], true);
				$_iv['enroll_batch_ids'] = is_array($_decoded) ? array_values($_decoded) : array();
			} elseif (!isset($_iv['enroll_batch_ids'])) {
				$_iv['enroll_batch_ids'] = array();
			}
		}
		unset($_iv);
		echo json_encode(array_values($init_v), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
	?>;
	var variantsHost = document.getElementById('ce-variants-host');
	var varCounter = 0;

	function updateMainBatchVisibility() {
		var hasVariants = document.querySelectorAll('#ce-variants-host .ce-variant-card').length > 0;
		var mainBatchSection = document.querySelector('.ce-pane[data-pane="curriculum"] .ce-batch-pick') ? document.querySelector('.ce-pane[data-pane="curriculum"] .ce-batch-pick').closest('.ce-section') : null;
		if (!mainBatchSection) return;
		var hint = mainBatchSection.querySelector('.hint');
		if (hasVariants) {
			mainBatchSection.style.opacity = '0.5';
			mainBatchSection.style.pointerEvents = 'none';
			if (hint) hint.innerHTML = '<span style="color:#e11d48;font-weight:bold;">Disabled:</span> You have Variants enabled for this course. Batches must be assigned directly inside each Variant on the Pricing & Variants tab.';
			mainBatchSection.querySelectorAll('input[type="checkbox"]').forEach(function(cb) {
				cb.checked = false;
			});
		} else {
			mainBatchSection.style.opacity = '1';
			mainBatchSection.style.pointerEvents = 'auto';
			if (hint) hint.innerHTML = 'Paid buyers are enrolled into every batch you tick below.';
		}
		updateHeadlinePriceVisibility();
	}

	// Hide / show headline price section based on whether variants are defined.
	// When variants exist each variant has its own price — headline price is a
	// legacy fallback only, so we grey it out to prevent confusion.
	function updateHeadlinePriceVisibility() {
		var hasVariants = document.querySelectorAll('#ce-variants-host .ce-variant-card').length > 0;
		var headlineSec = document.getElementById('ce-headline-price-section');
		var note        = document.getElementById('ce-price-override-note');
		if (!headlineSec) return;
		if (hasVariants) {
			headlineSec.style.opacity = '0.45';
			headlineSec.style.pointerEvents = 'none';
			headlineSec.title = 'Price is controlled by Variants — set automatically.';
			// Use readonly (not disabled) so the values still submit with FormData.
			headlineSec.querySelectorAll('input[type=number]').forEach(function(inp) { inp.readOnly = true; });
			if (note) note.style.display = 'inline';
		} else {
			headlineSec.style.opacity = '1';
			headlineSec.style.pointerEvents = 'auto';
			headlineSec.title = '';
			headlineSec.querySelectorAll('input[type=number]').forEach(function(inp) { inp.readOnly = false; });
			if (note) note.style.display = 'none';
		}

	}

	function buildVariantCard(v) {
		varCounter++;
		v = v || { title: '', price: 0, discount: 0, enroll_batch_ids: [] };
		var card = document.createElement('div');
		card.className = 'ce-addon-group ce-variant-card';
		
		var batchOpts = '';
		<?php if (!empty($batches_list)): ?>
		<?php foreach ($batches_list as $b): ?>
		var bid = <?php echo (int) $b['id']; ?>;
		var bname = "<?php echo html_escape($b['batch_name']); ?>";
		var isChecked = (v.enroll_batch_ids && v.enroll_batch_ids.indexOf(bid) > -1) ? 'checked' : '';
		batchOpts += '<label style="display:flex;gap:8px;align-items:center;font-size:13px;"><input type="checkbox" class="var-batch-chk" value="'+bid+'" '+isChecked+'><span>'+bname+'</span></label>';
		<?php endforeach; ?>
		<?php endif; ?>

		card.innerHTML = 
			'<div class="ce-grp-head">' +
				'<input type="text" class="var-title" placeholder="Variant Title (e.g. 6 Months Live)" value="' + ((v.title || '') + '').replace(/"/g, '&quot;') + '" style="flex:2;">' +
				'<button type="button" class="delete-grp"><i class="fas fa-trash"></i> Remove Variant</button>' +
			'</div>' +
			'<div style="display:flex; gap:14px; margin-bottom:14px;">' +
				'<div style="flex:1;"><label style="font-size:11px;font-weight:700;color:#7a8aa8;text-transform:uppercase;">Price (₹)</label><input type="number" class="var-price" value="' + (v.price || 0) + '" style="width:100%;padding:8px 10px;border-radius:8px;border:1px solid #d6dde9;font-size:13px;"></div>' +
				'<div style="flex:1;"><label style="font-size:11px;font-weight:700;color:#7a8aa8;text-transform:uppercase;">Discount (₹)</label><input type="number" class="var-discount" value="' + (v.discount || 0) + '" style="width:100%;padding:8px 10px;border-radius:8px;border:1px solid #d6dde9;font-size:13px;"></div>' +
			'</div>' +
			'<div style="background:#fff;border:1px solid #e6ecf5;border-radius:10px;padding:12px;">' +
				'<label style="font-size:11px;font-weight:700;color:#7a8aa8;text-transform:uppercase;margin-bottom:8px;display:block;">Assign to Batches</label>' +
				'<div class="var-batch-pick" style="display:grid;gap:8px;grid-template-columns:repeat(auto-fill, minmax(200px,1fr));max-height:180px;overflow:auto;">' +
					(batchOpts || '<span style="font-size:12px;color:#8a98ad;">No batches available</span>') +
				'</div>' +
			'</div>';

		card.querySelector('.delete-grp').addEventListener('click', function() {
			if (confirm('Remove this variant?')) { 
				card.remove(); 
				updateMainBatchVisibility();
				updateHeadlinePriceVisibility();
			}
		});

		variantsHost.appendChild(card);
		updateMainBatchVisibility();
		updateHeadlinePriceVisibility();
	}

	(initVariants || []).forEach(buildVariantCard);
	document.getElementById('ce-add-variant').addEventListener('click', function() { buildVariantCard(); });
	updateMainBatchVisibility();
	updateHeadlinePriceVisibility();

	function collectVariants() {
		var out = [];
		document.querySelectorAll('#ce-variants-host .ce-variant-card').forEach(function(card) {
			var title = (card.querySelector('.var-title').value || '').trim();
			if (!title) return;
			var price = parseFloat(card.querySelector('.var-price').value) || 0;
			var discount = parseFloat(card.querySelector('.var-discount').value) || 0;
			var batchIds = [];
			card.querySelectorAll('.var-batch-chk:checked').forEach(function(chk) {
				batchIds.push(parseInt(chk.value, 10));
			});
			out.push({
				title: title,
				price: price,
				discount: discount,
				batch_ids: batchIds
			});
		});
		return out;
	}

	function collectHighlights() {
		var out = [];
		document.querySelectorAll('#ce-highlights li input').forEach(function (i) {
			var v = (i.value || '').trim();
			if (v) out.push(v);
		});
		return out;
	}

	function collectCurriculum() {
		var out = [];
		document.querySelectorAll('#ce-curriculum-host > .ce-addon-group').forEach(function (sec) {
			var title = (sec.querySelector('.grp-head input[type=text], .ce-grp-head input[type=text]') || {}).value;
			title = (title || '').trim();
			var items = [];
			sec.querySelectorAll('.cur-items li input').forEach(function (i) {
				var v = (i.value || '').trim();
				if (v) items.push(v);
			});
			if (title || items.length) out.push({ title: title, items: items });
		});
		return out;
	}

	// ---------- Product gallery ----------
	function syncMediaKeepIds() {
		var ids = [];
		document.querySelectorAll('#ce-media-grid .ce-media-card[data-media-id]').forEach(function (card) {
			var id = parseInt(card.getAttribute('data-media-id') || '0', 10);
			if (id > 0) ids.push(id);
		});
		document.getElementById('ce-media-keep-ids').value = JSON.stringify(ids);
	}
	document.querySelectorAll('.ce-remove-media').forEach(function (button) {
		button.addEventListener('click', function () {
			var card = button.closest('.ce-media-card');
			if (card) card.remove();
			syncMediaKeepIds();
		});
	});
	syncMediaKeepIds();

	// ---------- Contact-Only Mode Toggle ----------
	var contactCbEl = document.getElementById('ce-contact-only');
	function syncContactOnlyUi() {
		var isContact = !!(contactCbEl && contactCbEl.checked);
		var fieldsWrap = document.getElementById('ce-contact-only-fields');
		var pricingWrap = document.getElementById('ce-checkout-pricing-blocks');
		var saleEl = document.getElementById('ce-sale-price');
		if (fieldsWrap) fieldsWrap.style.display = isContact ? 'block' : 'none';
		if (pricingWrap) pricingWrap.style.display = isContact ? 'none' : '';
		if (saleEl) {
			if (isContact) saleEl.removeAttribute('required');
			else saleEl.setAttribute('required', 'required');
		}
		['variants', 'addons'].forEach(function(tabKey) {
			var tabBtn = document.querySelector('.ce-tabs button[data-tab="' + tabKey + '"]');
			if (!tabBtn) return;
			tabBtn.disabled = isContact;
			tabBtn.style.opacity = isContact ? '0.42' : '';
			tabBtn.style.pointerEvents = isContact ? 'none' : '';
			tabBtn.title = isContact ? 'Disabled in Contact / Enquiry Only mode' : '';
		});
	}
	if (contactCbEl) {
		contactCbEl.addEventListener('change', syncContactOnlyUi);
		syncContactOnlyUi();
	}

	// ---------- Duplicate ----------
	var dupBtn = document.getElementById('ce-duplicate-btn');
	if (dupBtn) {
		dupBtn.addEventListener('click', function () {
			if (dupBtn.disabled) return;
			dupBtn.disabled = true;
			dupBtn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Duplicating…';
			var fd = new FormData();
			fd.append('course_id', '<?php echo $id; ?>');
			var csrfMatchDup = document.cookie.match(/(?:^|; )csrf_cookie_name=([^;]*)/);
			fd.append('<?php echo $this->security->get_csrf_token_name(); ?>', csrfMatchDup ? decodeURIComponent(csrfMatchDup[1]) : '<?php echo $this->security->get_csrf_hash(); ?>');
			fetch('<?php echo base_url('ajaxcall/duplicate_course'); ?>', {
				method: 'POST',
				body: fd,
				credentials: 'same-origin',
				headers: { 'X-Requested-With': 'XMLHttpRequest' }
			}).then(function(r){ return r.json(); }).then(function(j){
				if (j && String(j.status) === '1' && j.edit_url) {
					toast(j.msg || 'Course duplicated! Opening editor...');
					setTimeout(function(){ window.location.href = j.edit_url; }, 450);
				} else {
					dupBtn.disabled = false;
					dupBtn.innerHTML = '<i class="fas fa-copy"></i> Duplicate';
					toast((j && j.msg) ? j.msg : 'Could not duplicate course.', true);
				}
			}).catch(function(){
				dupBtn.disabled = false;
				dupBtn.innerHTML = '<i class="fas fa-copy"></i> Duplicate';
				toast('Server error while duplicating course.', true);
			});
		});
	}

	// ---------- Save ----------
	document.getElementById('ce-cancel').addEventListener('click', function () {
		window.location.href = '<?php echo base_url('admin/course-manage'); ?>';
	});

	document.getElementById('ce-save-btn').addEventListener('click', function () {
		var btn = this;
		var name = (document.getElementById('ce-name').value || '').trim();
		if (!name) { toast('Course name is required.', true); return; }
		syncDirectDeliveryUi();
		var fulfillment = document.querySelector('input[name="fulfillment_type"]:checked');
		var directPhysical = document.getElementById('ce-direct-physical');
		if (fulfillment && fulfillment.value === 'shippable' && directPhysical && directPhysical.checked) {
			var configuredModes = document.getElementById('ce-book-shipping-modes').value;
			if (!configuredModes) { toast('Choose self pickup, home delivery, or both for the physical product.', true); return; }
		}

		// Collect variants BEFORE validating price so we know if variants cover the price.
		var variants = collectVariants();
		document.getElementById('ce-variants-json').value = JSON.stringify(variants);

		var contactCb = document.getElementById('ce-contact-only');
		var isContactOnly = contactCb && contactCb.checked;
		if (isContactOnly) {
			var cUrl = (document.getElementById('ce-contact-url') ? document.getElementById('ce-contact-url').value : '').trim();
			if (!cUrl) { toast('Please paste a Contact / Redirect Link URL.', true); return; }
		} else if (variants.length === 0) {
			// Only require headline sale_price when there are no variants and checkout is enabled.
			var sale = parseFloat(document.querySelector('input[name=sale_price]').value);
			if (!(sale > 0)) { toast('Sale price must be greater than 0 (or add at least one Variant).', true); return; }
		}

		document.getElementById('ce-addon-json').value     = JSON.stringify(collectAddonGroups());
		document.getElementById('ce-highlights-json').value = JSON.stringify(collectHighlights());
		document.getElementById('ce-curriculum-json').value = JSON.stringify(collectCurriculum());

		// When variants are active, clear the root-level batch checkboxes so
		// they don't send stale data that might conflict with variant batches.
		if (variants.length > 0) {
			document.querySelectorAll('input[name="enroll_batch_ids[]"]').forEach(function(cb) { cb.checked = false; });
		}

		var pubCb = document.getElementById('ce-published-cb');
		var pubH = document.getElementById('ce-is-published');
		if (pubCb && pubH) pubH.value = pubCb.checked ? '1' : '0';

		btn.disabled = true;
		btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Saving…';

		var fd = new FormData(document.getElementById('ceForm'));
		var csrfCookieMatch = document.cookie.match(/(?:^|; )csrf_cookie_name=([^;]*)/);
		var csrfTokName = '<?php echo $this->security->get_csrf_token_name(); ?>';
		if (csrfCookieMatch && csrfCookieMatch[1]) {
			fd.set(csrfTokName, decodeURIComponent(csrfCookieMatch[1]));
		} else if (!fd.get(csrfTokName)) {
			fd.set(csrfTokName, '<?php echo $this->security->get_csrf_hash(); ?>');
		}
		fetch('<?php echo base_url('ajaxcall/course_save_v2'); ?>', {
			method: 'POST',
			body: fd,
			credentials: 'same-origin',
			headers: { 'X-Requested-With': 'XMLHttpRequest' }
		}).then(function (r) {
			// If the server returned HTML (a PHP crash page) r.json() will throw.
			// We catch it below and show the status text so the user knows WHY.
			return r.text().then(function(text) {
				try { return JSON.parse(text); }
				catch(e) {
					// Extract first line of PHP error from HTML for display.
					var m = text.match(/(<b>Fatal error|<b>Warning|<b>Parse error)[^<]*<\/b>([^<]+)/i);
					var detail = m ? m[2].trim() : text.substring(0, 300);
					return { status: '0', msg: 'Server error: ' + detail };
				}
			});
		}).then(function (j) {
			if (j && j.status === '1') {
				toast(j.msg || 'Course saved.');
				if (j.id && '<?php echo $id; ?>' === '0') {
					setTimeout(function () { window.location.href = '<?php echo base_url('admin/course-edit'); ?>/' + j.id; }, 800);
				} else if (j.media_changed) {
					setTimeout(function () { window.location.reload(); }, 700);
				}
			} else {
				toast((j && j.msg) || 'Save failed.', true);
			}
		}).catch(function (e) {
			toast('Network error: ' + e, true);
		}).finally(function () {
			btn.disabled = false;
			btn.innerHTML = '<i class="fas fa-save"></i> Save course';
		});
	});

	// ---------- Preview link ----------
	<?php if (!$is_new && $id > 0): ?>
	(function () {
		var prev = document.getElementById('ce-preview');
		fetch('<?php echo base_url('ajaxcall/course_storefront_url'); ?>?id=<?php echo (int) $id; ?>', {
			credentials: 'same-origin',
			headers: { 'X-Requested-With': 'XMLHttpRequest' }
		}).then(function (r) { return r.json(); }).then(function (j) {
			if (j && j.url) prev.href = j.url;
		}).catch(function () {});
	})();
	<?php endif; ?>

})();
</script>
