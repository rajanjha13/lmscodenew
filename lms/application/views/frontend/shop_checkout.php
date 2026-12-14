		<section class="edu_page_title_wrapper">
			<div class="container">
				<div class="row">
					<div class="col-lg-12 text-center">
						<div class="edu_page_title_text">
							<h1>Checkout</h1>
							<ul>
								<li><a href="<?php echo base_url('shop'); ?>">Shop</a></li>
								<li><a href="<?php echo base_url('shop/course/' . (int) $course['id']); ?>"><?php echo html_escape($course['course_name']); ?></a></li>
								<li><a href="javascript:void(0);">Pay</a></li>
							</ul>
						</div>
					</div>
				</div>
			</div>
		</section>
		<section class="edu_form_wrapper enroll-wrapper enroll-wrapper_res section_padding">
			<div class="container">
				<div class="row justify-content-center">
					<div class="col-lg-8">
						<div class="edu_form_container withoutMapFrm">
							<h4><?php echo html_escape($course['course_name']); ?></h4>
							<?php
							$cp = isset($cp) ? $cp : storefront_course_pricing_defaults($course);
							$dq = isset($default_quote) ? $default_quote : storefront_compute_checkout_amount($course, storefront_default_delivery_choice($course), 0, 0);
							$dd = isset($default_delivery) ? $default_delivery : storefront_default_delivery_choice($course);
							?>
							<p class="mb-1">Total to pay: <strong id="shopTotal"><?php echo html_escape($currency_decimal); ?><?php echo number_format($dq['ok'] ? (float) $dq['amount'] : 0, 2); ?></strong></p>
							<?php if (!empty($cp['price_regular']) && (float) $cp['price_regular'] > 0) { ?>
							<p class="small text-muted mb-2">List price: <del><?php echo html_escape($currency_decimal); ?><?php echo number_format((float) $cp['price_regular'], 2); ?></del></p>
							<?php } ?>
							<p class="small text-muted mb-3">Payment: <?php echo $checkout_gateway === 'zoho' ? 'Zoho Pay (hosted checkout)' : 'Razorpay'; ?>. You are signed in — we use your account name, email and phone for this order.</p>
							<?php
							$stu = isset($shop_student) ? $shop_student : null;
							if (!empty($stu)) {
							?>
							<div class="mb-3 p-3" style="border:1px solid #e2e8f0;border-radius:8px;background:#f8fafc;">
								<p class="mb-1 small text-muted">Purchasing as</p>
								<p class="mb-0"><strong><?php echo html_escape($stu['name']); ?></strong> — <?php echo html_escape($stu['email']); ?> — <?php echo html_escape($stu['contact_no']); ?></p>
								<p class="mb-0 mt-2 small"><a href="<?php echo base_url('front_ajax/logout'); ?>">Sign out</a> to use a different account.</p>
							</div>
							<div id="shopBuyerPrefill" style="display:none" data-name="<?php echo html_escape($stu['name']); ?>" data-email="<?php echo html_escape($stu['email']); ?>" data-mobile="<?php echo html_escape($stu['contact_no']); ?>"></div>
							<?php } ?>

							<div id="shopOptionsWrap" class="mb-4 p-3" style="border:1px solid #eee;border-radius:8px;background:#fafafa;">
								<h6 class="mb-3">Your selection</h6>
								<?php if (!empty($cp['offer_delivery_online']) && !empty($cp['offer_delivery_recording'])) { ?>
								<div class="edu_field_holder mb-3">
									<label class="d-block font-weight-bold">Access type</label>
									<label class="mr-3"><input type="radio" name="delivery_mode" value="online" <?php echo ($dd === 'online') ? 'checked' : ''; ?>> Live / online classes — <?php echo html_escape($currency_decimal); ?><?php echo number_format((float) $cp['price_delivery_online'], 2); ?> <span class="text-muted small">(or sale price if 0)</span></label>
									<label><input type="radio" name="delivery_mode" value="recording" <?php echo ($dd === 'recording') ? 'checked' : ''; ?>> Recording only — <?php echo html_escape($currency_decimal); ?><?php echo number_format((float) $cp['price_delivery_recording'], 2); ?></label>
								</div>
								<?php } elseif (!empty($cp['offer_delivery_online']) || !empty($cp['offer_delivery_recording'])) { ?>
								<input type="hidden" name="delivery_mode" value="<?php echo html_escape($dd); ?>" />
								<p class="small mb-2"><?php echo !empty($cp['offer_delivery_online']) ? 'This product is priced for <strong>live / online</strong> access.' : 'This product is priced for <strong>recording-only</strong> access.'; ?></p>
								<?php } else { ?>
								<input type="hidden" name="delivery_mode" value="" />
								<?php } ?>

								<?php if (!empty($cp['offer_hardcopy_books'])) { ?>
								<div class="edu_field_holder mb-2">
									<?php if (!empty($course['requires_delivery_address'])) { ?>
									<input type="hidden" id="opt_hardcopy_books" value="1">
									<p class="mb-1"><strong>Physical item included with this product</strong></p>
									<?php } else { ?>
									<label><input type="checkbox" id="opt_hardcopy_books" value="1"> Include hard copy books (+<?php echo html_escape($currency_decimal); ?><?php echo number_format((float) $cp['price_hardcopy_books'], 2); ?>)</label>
									<?php } ?>
								</div>
								<?php
								$modes = isset($shop_book_modes) ? $shop_book_modes : array('self_pickup', 'home_delivery');
								$show_ship_choice = count($modes) > 1;
								$has_home = in_array('home_delivery', $modes, true);
								?>
								<div id="bookShipModeWrap" class="edu_field_holder mb-2 pl-3" style="display:<?php echo !empty($course['requires_delivery_address']) ? 'block' : 'none'; ?>;border-left:3px solid var(--Primary-Color,#2563eb);">
									<?php if ($show_ship_choice && $has_home) { ?>
									<label class="d-block font-weight-bold small mb-2">How do you want to receive books?</label>
									<?php if (in_array('self_pickup', $modes, true)) { ?>
									<label class="d-block"><input type="radio" name="book_shipping" value="self_pickup" checked> Self pickup at our office</label>
									<?php } ?>
									<?php if (in_array('home_delivery', $modes, true)) { ?>
									<label class="d-block"><input type="radio" name="book_shipping" value="home_delivery" <?php echo !in_array('self_pickup', $modes, true) ? 'checked' : ''; ?>> Home delivery<?php $df=(float)($course['physical_home_delivery_fee'] ?? 0); echo $df > 0 ? ' (+' . html_escape($currency_decimal) . number_format($df, 2) . ')' : ''; ?> — enter address below</label>
									<?php } ?>
									<?php } elseif ($has_home && !in_array('self_pickup', $modes, true)) { ?>
									<input type="hidden" name="book_shipping" value="home_delivery" />
									<p class="small mb-0 text-muted">Books will be sent to the delivery address below.</p>
									<?php } else { ?>
									<input type="hidden" name="book_shipping" value="self_pickup" />
									<p class="small mb-0 text-muted">Books: self pickup at our office.</p>
									<?php } ?>
								</div>
								<div id="shopAddressWrap" class="mb-3 p-3" style="display:none;border:1px solid #eee;border-radius:8px;background:#fffbeb;">
									<h6 class="mb-3">Delivery address</h6>
									<div class="row">
										<div class="col-md-12">
											<div class="edu_field_holder">
												<label>Address line 1 *</label>
												<input type="text" class="edu_form_field" name="ship_line1" id="shopShipLine1" maxlength="180" placeholder="Street, building" />
											</div>
										</div>
										<div class="col-md-12">
											<div class="edu_field_holder">
												<label>Address line 2</label>
												<input type="text" class="edu_form_field" name="ship_line2" id="shopShipLine2" maxlength="180" placeholder="Apartment, landmark (optional)" />
											</div>
										</div>
										<div class="col-md-4">
											<div class="edu_field_holder">
												<label>City *</label>
												<input type="text" class="edu_form_field" name="ship_city" id="shopShipCity" maxlength="80" />
											</div>
										</div>
										<div class="col-md-4">
											<div class="edu_field_holder">
												<label>State *</label>
												<input type="text" class="edu_form_field" name="ship_state" id="shopShipState" maxlength="80" />
											</div>
										</div>
										<div class="col-md-4">
											<div class="edu_field_holder">
												<label>PIN / ZIP *</label>
												<input type="text" class="edu_form_field" name="ship_pin" id="shopShipPin" maxlength="12" />
											</div>
										</div>
									</div>
								</div>
								<?php } else { ?>
								<input type="hidden" id="opt_hardcopy_books" value="0" disabled />
								<?php } ?>

								<?php if (!empty($cp['offer_extra_validity'])) { ?>
								<div class="edu_field_holder mb-0">
									<label><input type="checkbox" id="opt_extra_validity" value="1"> <?php echo !empty($cp['extra_validity_label']) ? html_escape($cp['extra_validity_label']) : 'Extra validity / extended access'; ?> (+<?php echo html_escape($currency_decimal); ?><?php echo number_format((float) $cp['price_extra_validity'], 2); ?>)</label>
									<?php if (!empty($cp['extra_validity_days'])) { ?>
									<span class="small text-muted d-block mt-1">Includes +<?php echo (int) $cp['extra_validity_days']; ?> days access (for your records).</span>
									<?php } ?>
								</div>
								<?php } else { ?>
								<input type="hidden" id="opt_extra_validity" value="0" disabled />
								<?php } ?>
							</div>

							<form id="courseCheckoutForm" onsubmit="return false;">
								<input type="hidden" id="shopCourseId" value="<?php echo (int) $course['id']; ?>" />
								<input type="hidden" id="shopGateway" value="<?php echo html_escape($checkout_gateway); ?>" />
								<input type="hidden" id="shopStudentCheckout" value="1" />
								<div class="col-md-12 mt-2 px-0">
									<button type="button" class="edu_btn" id="btnPayCourse">Pay securely</button>
								</div>
							</form>
						</div>
					</div>
				</div>
			</div>
		</section>

		<?php if ($checkout_gateway === 'zoho') {
			$zoho_host = storefront_gs($this, 'zoho_payments_host', 'https://payments.zoho.in');
			$widget_js = strpos($zoho_host, 'zoho.in') !== false ? 'https://static.zoho.in/payments/widget/zp-widget.js' : 'https://static.zoho.com/payments/widget/zp-widget.js';
		?>
		<script src="<?php echo $widget_js; ?>"></script>
		<?php } ?>
		<script>var currency_decimal = "<?php echo addslashes((string) $currency_decimal); ?>";</script>
		<script src="<?php echo base_url(); ?>assets/js/shop.js?v=<?php echo @filemtime(FCPATH . 'assets/js/shop.js'); ?>"></script>
