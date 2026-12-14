<style>
.shop-filters-shell{margin-bottom:1.25rem}
.shop-filters-quick{display:flex;flex-wrap:wrap;gap:.5rem;align-items:center;margin-bottom:.75rem}
.shop-filters-quick .edu_form_field{flex:1 1 160px;min-width:0;height:44px;border-radius:8px;border:1px solid #dbe3ef;padding:0 12px;font-size:15px}
.shop-filters-quick .edu_btn{height:44px;padding:0 18px;border-radius:8px;white-space:nowrap}
.shop-filter-details{border:1px solid #e8edf4;border-radius:12px;background:#fafbfc;overflow:hidden}
.shop-filter-details summary{cursor:pointer;font-weight:700;padding:14px 16px;list-style:none;display:flex;justify-content:space-between;align-items:center;gap:8px;-webkit-tap-highlight-color:transparent}
.shop-filter-details summary::-webkit-details-marker{display:none}
.shop-filter-details summary::after{content:'▾';font-size:12px;opacity:.6;transition:transform .2s}
.shop-filter-details[open] summary::after{transform:rotate(-180deg)}
.shop-filter-body{padding:0 16px 16px;display:grid;gap:12px}
@media (min-width:576px){.shop-filter-body{grid-template-columns:1fr 1fr}}
@media (min-width:992px){.shop-filter-body{grid-template-columns:repeat(4,1fr)}}
.shop-filter-body label.small{font-weight:600;color:#475569;font-size:12px;margin-bottom:4px;display:block}
.shop-reco-section{margin-top:2.5rem;padding-top:1.5rem;border-top:1px solid #e8edf4}
.shop-reco-section h3{font-size:1.25rem;font-weight:800;margin-bottom:.35rem}
.shop-badge-cat{display:inline-block;font-size:11px;font-weight:600;color:#0f172a;background:#e2e8f0;border-radius:6px;padding:2px 8px;margin-bottom:6px}
.shop-card-badges{display:flex;flex-wrap:wrap;gap:4px;margin-top:6px}
.shop-card-badges span{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.02em;padding:2px 6px;border-radius:4px;background:#eff6ff;color:#1d4ed8}
</style>
		<section class="edu_page_title_wrapper">
			<div class="container">
				<div class="row">
					<div class="col-lg-12 text-center">
						<div class="edu_page_title_text">
							<h1>Online courses</h1>
							<ul>
								<li><a href="<?php echo base_url(); ?>"><?php echo html_escape($this->common->languageTranslator('ltr_home')); ?></a></li>
								<li><a href="javascript:void(0);">Shop</a></li>
							</ul>
						</div>
					</div>
				</div>
			</div>
		</section>
		<section class="edu_about_wrapper edu_about_wrapper_res section_padding">
			<div class="container">
				<div class="row">
					<div class="col-lg-12 text-center mb-4">
						<h4 class="edu_subTitle">Next Toppers–style learning hub</h4>
						<h3 class="edu_heading">Enroll online &amp; start learning in the same LMS</h3>
						<img src="<?php echo base_url(); ?>assets/images/border.png" alt="" />
					</div>
				</div>

				<?php
				$this->load->helper('storefront');
				$fq = isset($filter_q) ? $filter_q : '';
				$fcat = isset($filter_cat) ? (int) $filter_cat : 0;
				$fsub = isset($filter_sub) ? (int) $filter_sub : 0;
				$fsort = isset($filter_sort) ? $filter_sort : 'newest';
				$fpmin = isset($filter_price_min) ? (float) $filter_price_min : 0;
				$fpmax = isset($filter_price_max) ? (float) $filter_price_max : 0;
				$fmode = isset($filter_mode) ? $filter_mode : '';
				$fbooks = !empty($filter_books);
				$cats = isset($shop_categories) ? $shop_categories : array();
				$subs_by_cat = isset($shop_subcategories) ? $shop_subcategories : array();
				$reco = isset($shop_recommended) ? $shop_recommended : array();
				?>

				<form method="get" action="<?php echo base_url('shop'); ?>" class="shop-filters-shell" id="shopCatalogFilters">
					<div class="shop-filters-quick">
						<input type="search" name="q" class="edu_form_field" placeholder="Search courses…" value="<?php echo html_escape($fq); ?>" autocomplete="off" />
						<button type="submit" class="edu_btn">Search</button>
						<?php if ($fq !== '' || $fcat > 0 || $fsub > 0 || $fsort !== 'newest' || $fpmin > 0 || $fpmax > 0 || $fmode !== '' || $fbooks) { ?>
						<a href="<?php echo base_url('shop'); ?>" class="edu_btn" style="background:#64748b;">Reset</a>
						<?php } ?>
					</div>
					<details class="shop-filter-details">
						<summary>Filters &amp; sort <span class="text-muted font-weight-normal" style="font-size:13px">(tap to expand)</span></summary>
						<div class="shop-filter-body">
							<div>
								<label class="small">Category</label>
								<select name="cat" class="edu_form_field w-100" id="shopFilterCat" style="height:44px;border-radius:8px;">
									<option value="0">All categories</option>
									<?php foreach ($cats as $bc) { ?>
									<option value="<?php echo (int) $bc['id']; ?>" <?php echo $fcat === (int) $bc['id'] ? 'selected' : ''; ?>><?php echo html_escape($bc['name']); ?></option>
									<?php } ?>
								</select>
							</div>
							<div>
								<label class="small">Subcategory</label>
								<select name="sub" class="edu_form_field w-100" id="shopFilterSub" style="height:44px;border-radius:8px;">
									<option value="0">All</option>
									<?php
									if ($fcat > 0 && !empty($subs_by_cat[$fcat])) {
										foreach ($subs_by_cat[$fcat] as $bs) {
									?>
									<option value="<?php echo (int) $bs['id']; ?>" <?php echo $fsub === (int) $bs['id'] ? 'selected' : ''; ?>><?php echo html_escape($bs['name']); ?></option>
									<?php
										}
									}
									?>
								</select>
							</div>
							<div>
								<label class="small">Sort</label>
								<select name="sort" class="edu_form_field w-100" style="height:44px;border-radius:8px;">
									<option value="newest" <?php echo $fsort === 'newest' ? 'selected' : ''; ?>>Newest</option>
									<option value="name" <?php echo $fsort === 'name' ? 'selected' : ''; ?>>Name A–Z</option>
									<option value="price-asc" <?php echo $fsort === 'price-asc' ? 'selected' : ''; ?>>Price ↑</option>
									<option value="price-desc" <?php echo $fsort === 'price-desc' ? 'selected' : ''; ?>>Price ↓</option>
								</select>
							</div>
							<div>
								<label class="small">Class format</label>
								<select name="mode" class="edu_form_field w-100" style="height:44px;border-radius:8px;">
									<option value="" <?php echo $fmode === '' ? 'selected' : ''; ?>>Any</option>
									<option value="live" <?php echo $fmode === 'live' ? 'selected' : ''; ?>>Live / online</option>
									<option value="recorded" <?php echo $fmode === 'recorded' ? 'selected' : ''; ?>>Recorded only</option>
								</select>
							</div>
							<div>
								<label class="small">Min price (<?php echo html_escape($currency_decimal); ?>)</label>
								<input type="number" name="price_min" class="edu_form_field w-100" min="0" step="1" placeholder="0" value="<?php echo $fpmin > 0 ? (float) $fpmin : ''; ?>" style="height:44px;border-radius:8px;" />
							</div>
							<div>
								<label class="small">Max price (<?php echo html_escape($currency_decimal); ?>)</label>
								<input type="number" name="price_max" class="edu_form_field w-100" min="0" step="1" placeholder="Any" value="<?php echo $fpmax > 0 ? (float) $fpmax : ''; ?>" style="height:44px;border-radius:8px;" />
							</div>
							<div style="display:flex;align-items:flex-end;">
								<label class="d-flex align-items-center gap-2 mb-0" style="cursor:pointer;">
									<input type="checkbox" name="books" value="1" <?php echo $fbooks ? 'checked' : ''; ?> />
									<span class="small" style="font-weight:600;">With hard-copy books</span>
								</label>
							</div>
							<div style="display:flex;align-items:flex-end;">
								<button type="submit" class="edu_btn w-100">Apply filters</button>
							</div>
						</div>
					</details>
				</form>

				<script>
				(function(){
					var catSel = document.getElementById('shopFilterCat');
					var subSel = document.getElementById('shopFilterSub');
					if (!catSel || !subSel) return;
					var subs = <?php echo json_encode($subs_by_cat, JSON_UNESCAPED_UNICODE); ?>;
					function rebuildSub() {
						var cid = parseInt(catSel.value, 10) || 0;
						var cur = parseInt(subSel.getAttribute('data-selected') || '0', 10) || 0;
						subSel.innerHTML = '';
						var o0 = document.createElement('option');
						o0.value = '0';
						o0.textContent = 'All';
						subSel.appendChild(o0);
						if (cid > 0 && subs[String(cid)]) {
							subs[String(cid)].forEach(function (s) {
								var o = document.createElement('option');
								o.value = String(s.id);
								o.textContent = s.name;
								if (parseInt(s.id, 10) === cur) o.selected = true;
								subSel.appendChild(o);
							});
						}
					}
					subSel.setAttribute('data-selected', '<?php echo (int) $fsub; ?>');
					catSel.addEventListener('change', function () {
						subSel.setAttribute('data-selected', '0');
						rebuildSub();
					});
					rebuildSub();
				})();
				</script>

				<?php if (!empty($reco)) { ?>
				<div class="shop-reco-section">
					<h3>Recommended for you</h3>
					<p class="text-muted small mb-4">Based on courses you opened recently in this browser.</p>
					<div class="row">
						<?php foreach ($reco as $c) {
							$img = !empty($c['image']) ? base_url('uploads/courses/' . $c['image']) : base_url('assets/images/slider1.png');
							$cp = storefront_course_pricing_defaults($c);
							$defDel = storefront_default_delivery_choice($c);
							$quote = storefront_compute_checkout_amount($c, $defDel, 0, 0);
							$showPrice = $quote['ok'] ? (float) $quote['amount'] : (float) $cp['online_sale_price'];
						?>
						<div class="col-lg-3 col-md-4 col-sm-6 mb-4">
							<div class="edu_about_section text-left h-100" style="border:1px solid #eee;border-radius:8px;padding:18px;background:#fff;">
								<div class="edu_about_img mb-3" style="height:140px;overflow:hidden;border-radius:6px;">
									<a href="<?php echo base_url('shop/course/' . (int) $c['id']); ?>"><img src="<?php echo html_escape($img); ?>" alt="" style="width:100%;height:100%;object-fit:cover;" /></a>
								</div>
								<?php if (!empty($c['cat_name'])) { ?><span class="shop-badge-cat"><?php echo html_escape($c['cat_name']); ?></span><?php } ?>
								<h4 class="edu_sub_title" style="font-size:1rem;"><a href="<?php echo base_url('shop/course/' . (int) $c['id']); ?>"><?php echo html_escape($c['course_name']); ?></a></h4>
								<p class="mb-2"><strong><?php echo html_escape($currency_decimal); ?><?php echo number_format($showPrice, 2); ?></strong></p>
								<div class="shop-card-badges">
									<?php if (!empty($c['offer_delivery_online'])) { ?><span>Live</span><?php } ?>
									<?php if (!empty($c['offer_delivery_recording'])) { ?><span>Rec</span><?php } ?>
									<?php if (!empty($c['offer_hardcopy_books'])) { ?><span>Books</span><?php } ?>
								</div>
							</div>
						</div>
						<?php } ?>
					</div>
				</div>
				<?php } ?>

				<div class="row mt-2">
					<div class="col-12 mb-3">
						<h3 class="edu_heading" style="font-size:1.35rem;">All courses</h3>
					</div>
					<?php
					if (!empty($shop_courses)) {
						foreach ($shop_courses as $c) {
							$img = !empty($c['image']) ? base_url('uploads/courses/' . $c['image']) : base_url('assets/images/slider1.png');
							$cp = storefront_course_pricing_defaults($c);
							$defDel = storefront_default_delivery_choice($c);
							$quote = storefront_compute_checkout_amount($c, $defDel, 0, 0);
							$showPrice = $quote['ok'] ? (float) $quote['amount'] : (float) $cp['online_sale_price'];
							$snippet = strip_tags((string) $c['description']);
							if (strlen($snippet) > 120) {
								$snippet = substr($snippet, 0, 120) . '…';
							}
					?>
					<div class="col-lg-4 col-md-6 col-sm-12 mb-4">
						<div class="edu_about_section text-left h-100" style="border:1px solid #eee;border-radius:8px;padding:18px;background:#fff;">
							<div class="edu_about_img mb-3" style="height:160px;overflow:hidden;border-radius:6px;">
								<a href="<?php echo base_url('shop/course/' . (int) $c['id']); ?>"><img src="<?php echo html_escape($img); ?>" alt="" style="width:100%;height:100%;object-fit:cover;" /></a>
							</div>
							<?php if (!empty($c['cat_name'])) { ?><span class="shop-badge-cat"><?php echo html_escape($c['cat_name']); ?></span><?php } ?>
							<h4 class="edu_sub_title"><a href="<?php echo base_url('shop/course/' . (int) $c['id']); ?>"><?php echo html_escape($c['course_name']); ?></a></h4>
							<p class="mb-2"><?php echo html_escape($snippet); ?></p>
							<p class="mb-3"><strong><?php echo html_escape($currency_decimal); ?><?php echo number_format($showPrice, 2); ?></strong></p>
							<div class="shop-card-badges mb-2">
								<?php if (!empty($c['offer_delivery_online'])) { ?><span>Live</span><?php } ?>
								<?php if (!empty($c['offer_delivery_recording'])) { ?><span>Recorded</span><?php } ?>
								<?php if (!empty($c['offer_hardcopy_books'])) { ?><span>Books</span><?php } ?>
							</div>
							<a class="edu_btn" href="<?php echo base_url('shop/course/' . (int) $c['id']); ?>">View details</a>
						</div>
					</div>
					<?php
						}
					} else {
					?>
					<div class="col-12 text-center">
						<p>No courses match your filters. <a href="<?php echo base_url('shop'); ?>">Clear filters</a></p>
					</div>
					<?php } ?>
				</div>
			</div>
		</section>
