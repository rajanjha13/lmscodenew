-- ============================================================
-- storefront_v2_down.sql — full rollback of storefront_v2_up
-- WARNING: this destroys orders/coupons/blog/webhook data.
-- The original storefront_helper.php columns and the existing
-- `course_orders` table are LEFT IN PLACE.
-- ============================================================

DROP TABLE IF EXISTS `student_api_tokens`;
DROP TABLE IF EXISTS `blog_post_tags`;
DROP TABLE IF EXISTS `blog_posts`;
DROP TABLE IF EXISTS `blog_tags`;
DROP TABLE IF EXISTS `blog_categories`;
DROP TABLE IF EXISTS `coupons`;
DROP TABLE IF EXISTS `order_sequence`;
DROP TABLE IF EXISTS `webhook_events`;
DROP TABLE IF EXISTS `order_shipping`;
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `order_addons`;
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `course_addons`;

ALTER TABLE `course_orders`
  DROP INDEX `uniq_order_no`,
  DROP INDEX `idx_course_orders_status_created`,
  DROP INDEX `idx_course_orders_delivery`,
  DROP COLUMN `order_no`,
  DROP COLUMN `coupon_code`,
  DROP COLUMN `discount`,
  DROP COLUMN `tax`,
  DROP COLUMN `subtotal`,
  DROP COLUMN `delivery_mode`,
  DROP COLUMN `gateway_status`,
  DROP COLUMN `client_ip`,
  DROP COLUMN `user_agent`,
  DROP COLUMN `notes`,
  DROP COLUMN `updated_at`;

ALTER TABLE `sudent_batchs`
  DROP COLUMN `valid_until`,
  DROP COLUMN `access_modes`;

DROP INDEX `idx_courses_published` ON `courses`;
ALTER TABLE `courses`
  DROP INDEX `uniq_courses_slug`,
  DROP COLUMN `slug`,
  DROP COLUMN `short_description`,
  DROP COLUMN `long_description`,
  DROP COLUMN `cat_id`,
  DROP COLUMN `sub_cat_id`,
  DROP COLUMN `mrp`,
  DROP COLUMN `sale_price`,
  DROP COLUMN `is_published`,
  DROP COLUMN `seo_title`,
  DROP COLUMN `seo_description`,
  DROP COLUMN `seo_keywords`,
  DROP COLUMN `created_at`,
  DROP COLUMN `updated_at`,
  DROP COLUMN `offer_extra_devices`,
  DROP COLUMN `extra_devices_count`,
  DROP COLUMN `price_extra_devices`,
  DROP COLUMN `book_shipping_modes`;

DELETE FROM `general_settings` WHERE `key_text` IN
  ('storefront_order_prefix','book_pickup_location','storefront_public_url',
   'zoho_payments_webhook_secret','zoho_payments_webhook_token',
   'storefront_currency','storefront_tax_percent',
   'storefront_invoice_business_name','storefront_invoice_address','storefront_invoice_gstin');
