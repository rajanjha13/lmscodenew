		<section class="edu_page_title_wrapper">
			<div class="container">
				<div class="row">
					<div class="col-lg-12 text-center">
						<div class="edu_page_title_text">
							<h1><?php echo html_escape($course['course_name']); ?></h1>
							<ul>
								<li><a href="<?php echo base_url(); ?>"><?php echo html_escape($this->common->languageTranslator('ltr_home')); ?></a></li>
								<li><a href="<?php echo base_url('shop'); ?>">Shop</a></li>
								<li><a href="javascript:void(0);"><?php echo html_escape($course['course_name']); ?></a></li>
							</ul>
						</div>
					</div>
				</div>
			</div>
		</section>
		<section class="edu_about_wrapper edu_about_wrapper_res section_padding">
			<div class="container">
				<div class="row align-items-start">
					<div class="col-lg-5 col-md-12 mb-4">
						<?php $img = !empty($course['image']) ? base_url('uploads/courses/' . $course['image']) : base_url('assets/images/slider1.png'); ?>
						<img src="<?php echo html_escape($img); ?>" alt="" class="w-100" style="border-radius:8px;max-height:360px;object-fit:cover;" />
					</div>
					<div class="col-lg-7 col-md-12">
						<h3 class="edu_heading mb-3"><?php echo html_escape($course['course_name']); ?></h3>
						<p class="mb-3"><?php echo nl2br(html_escape($course['description'])); ?></p>
						<?php if (!empty($mapped_batches)) { ?>
						<p class="mb-2"><strong>Included batches after purchase:</strong></p>
						<ul class="mb-4">
							<?php foreach ($mapped_batches as $b) { ?>
							<li><?php echo html_escape($b['batch_name']); ?></li>
							<?php } ?>
						</ul>
						<?php } ?>
						<?php
						$cp = isset($cp) ? $cp : storefront_course_pricing_defaults($course);
						$can = isset($can_buy) ? $can_buy : storefront_course_can_checkout($course);
						$defDel = storefront_default_delivery_choice($course);
						$q = storefront_compute_checkout_amount($course, $defDel, 0, 0);
						?>
						<p class="mb-2">
							<?php if (!empty($cp['price_regular']) && (float) $cp['price_regular'] > 0) { ?>
							<span class="text-muted"><del><?php echo html_escape($currency_decimal); ?><?php echo number_format((float) $cp['price_regular'], 2); ?></del></span>
							<?php } ?>
							<span class="edu_sub_title"> From <?php echo html_escape($currency_decimal); ?><?php echo $q['ok'] ? number_format((float) $q['amount'], 2) : number_format((float) $cp['online_sale_price'], 2); ?></span>
						</p>
						<?php if (!empty($cp['offer_delivery_online']) || !empty($cp['offer_delivery_recording'])) { ?>
						<ul class="small mb-3">
							<?php if (!empty($cp['offer_delivery_online'])) { ?><li>Live / online: <?php echo html_escape($currency_decimal); ?><?php echo number_format((float) $cp['price_delivery_online'], 2); ?> <?php if ((float) $cp['price_delivery_online'] <= 0) { ?>(uses sale price)<?php } ?></li><?php } ?>
							<?php if (!empty($cp['offer_delivery_recording'])) { ?><li>Recording only: <?php echo html_escape($currency_decimal); ?><?php echo number_format((float) $cp['price_delivery_recording'], 2); ?> <?php if ((float) $cp['price_delivery_recording'] <= 0) { ?>(uses sale price)<?php } ?></li><?php } ?>
						</ul>
						<?php } ?>
						<?php if (!empty($cp['offer_hardcopy_books'])) { ?><p class="small mb-1">Optional books add-on: <?php echo html_escape($currency_decimal); ?><?php echo number_format((float) $cp['price_hardcopy_books'], 2); ?></p><?php } ?>
						<?php if (!empty($cp['offer_extra_validity'])) { ?><p class="small mb-3">Optional extra access: <?php echo html_escape($currency_decimal); ?><?php echo number_format((float) $cp['price_extra_validity'], 2); ?> <?php echo !empty($cp['extra_validity_label']) ? ' — ' . html_escape($cp['extra_validity_label']) : ''; ?></p><?php } ?>

						<?php if ($can && !empty($mapped_batches)) { ?>
						<p class="small text-muted mb-2">Sign in with your student account to purchase — checkout uses your profile contact details.</p>
						<a class="edu_btn" href="<?php echo base_url('shop/checkout/' . (int) $course['id']); ?>">Buy now</a>
						<?php } else { ?>
						<p class="text-muted">This course is not yet configured for checkout (price or batches).</p>
						<?php } ?>
					</div>
				</div>
			</div>
		</section>
