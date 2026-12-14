<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * CLI-only entry point for explicit media-registry schema releases.
 *
 * Usage:
 *   php index.php media_maintenance migrate_registry
 *
 * Migration is intentionally not performed by a web request, API call, or
 * ordinary page load. The operation is idempotent and only advances the
 * versioned schema; it never scans, moves, or deletes existing uploads.
 */
class Media_maintenance extends CI_Controller
{
    /** Reuse course categories for PDFs and establish one delivery charge. */
    public function migrate_catalog_taxonomy_delivery()
    {
        if (!$this->input->is_cli_request()) { show_404(); return; }
        $row = $this->db->select('version')->get('migrations')->row_array();
        $version = isset($row['version']) ? (int) $row['version'] : 0;
        $fields = $this->db->list_fields('soft_copy_products');
        if ($version === 10 && in_array('cat_id', $fields, true) && in_array('sub_cat_id', $fields, true)) {
            echo "Catalogue taxonomy and delivery schema is already at version 10.\n";
            return;
        }
        if ($version !== 9) {
            fwrite(STDERR, "Catalogue taxonomy migration requires schema version 9.\n");
            exit(1);
        }
        try {
            require_once BASEPATH . 'libraries/Migration.php';
            require_once APPPATH . 'migrations/010_unify_catalog_taxonomy_and_delivery.php';
            $migration = new Migration_Unify_catalog_taxonomy_and_delivery();
            $migration->up();
            $fields = $this->db->list_fields('soft_copy_products');
            if (!in_array('cat_id', $fields, true) || !in_array('sub_cat_id', $fields, true)
                || !$this->db->update('migrations', array('version' => 10))) {
                throw new RuntimeException('Catalogue taxonomy schema verification failed.');
            }
        } catch (Throwable $e) {
            fwrite(STDERR, "Catalogue taxonomy migration failed: " . $e->getMessage() . "\n");
            exit(1);
        }
        echo "Catalogue taxonomy and delivery schema is at version 10. Existing data was preserved.\n";
    }

    /** Read-only checkout/taxonomy contract for the staging release. */
    public function test_catalog_taxonomy_delivery()
    {
        if (!$this->input->is_cli_request()) { show_404(); return; }
        $fields = $this->db->list_fields('soft_copy_products');
        if (!in_array('cat_id', $fields, true) || !in_array('sub_cat_id', $fields, true)) {
            fwrite(STDERR, "PDF taxonomy columns are missing.\n");
            exit(1);
        }
        $course = $this->db->select('id')->where('is_published', 1)
            ->where('offer_hardcopy_books', 1)->limit(1)->get('courses')->row_array();
        if (empty($course['id'])) {
            fwrite(STDERR, "No published hard-copy staging course is available for the quote test.\n");
            exit(1);
        }
        $this->load->model('Order_model');
        $line = array('course_id' => (int) $course['id'], 'qty' => 1,
            'selections' => array('add_books' => true, 'book_shipping' => 'home_delivery'));
        $home = $this->Order_model->quote_cart(array('lines' => array($line), 'delivery_mode' => 'home_delivery'));
        $line['selections']['book_shipping'] = 'self_pickup';
        $pickup = $this->Order_model->quote_cart(array('lines' => array($line), 'delivery_mode' => 'self_pickup'));
        if (empty($home['needs_shipping_address']) || (float) $home['shipping'] <= 0
            || !empty($pickup['needs_shipping_address']) || (float) $pickup['shipping'] !== 0.0) {
            fwrite(STDERR, "Home-delivery checkout contract failed.\n");
            exit(1);
        }
        echo "Catalogue taxonomy and delivery checkout test passed. No data was changed.\n";
    }

    /** Transactional contract for direct and add-on physical fulfilment pricing. */
    public function test_item_delivery_pricing()
    {
        if (!$this->input->is_cli_request()) { show_404(); return; }
        $course = $this->db->select('id')->where('is_published', 1)->where('status', 1)
            ->where('online_sale_price >', 0)->limit(1)->get('courses')->row_array();
        if (empty($course['id'])) {
            fwrite(STDERR, "No published staging course is available for the delivery pricing test.\n");
            exit(1);
        }
        $id = (int) $course['id'];
        $this->load->model('Order_model');
        $this->db->trans_begin();
        try {
            // Case 1: the course price itself includes a physical item.
            $this->db->where('id', $id)->update('courses', array(
                'fulfillment_type' => 'shippable',
                'requires_delivery_address' => 1,
                'offer_hardcopy_books' => 1,
                'price_hardcopy_books' => 0,
                'book_shipping_modes' => 'self_pickup,home_delivery',
                'physical_home_delivery_fee' => 75,
                'addon_groups_json' => '[]',
            ));
            $line = array('course_id' => $id, 'qty' => 1, 'selections' => array());
            $directPickup = $this->Order_model->quote_cart(array('lines' => array($line), 'delivery_mode' => 'self_pickup'));
            $directHome = $this->Order_model->quote_cart(array('lines' => array($line), 'delivery_mode' => 'home_delivery'));
            $directRow = $this->db->where('id', $id)->get('courses')->row_array();
            $legacyDirectPickup = storefront_compute_checkout_amount($directRow, '', 1, 0, 'self_pickup');
            $legacyDirectHome = storefront_compute_checkout_amount($directRow, '', 1, 0, 'home_delivery');
            if ((float) $directPickup['shipping'] !== 0.0 || !empty($directPickup['needs_shipping_address'])
                || (float) $directHome['shipping'] !== 75.0 || empty($directHome['needs_shipping_address'])
                || round((float) $legacyDirectHome['amount'] - (float) $legacyDirectPickup['amount'], 2) !== 75.0) {
                throw new RuntimeException('Direct physical-product delivery pricing failed.');
            }

            // Case 2: PDF is free; hard copy is a paid optional add-on. The
            // dependent delivery choice carries its own home-delivery charge.
            $groups = array(
                array('id' => 'g_material', 'label' => 'Study material', 'type' => 'single', 'required' => 1,
                    'options' => array(
                        array('id' => 'pdf', 'label' => 'PDF', 'price_delta' => 0, 'sku' => 'book_pdf', 'default_selected' => 1),
                        array('id' => 'hardcopy', 'label' => 'Hard Copy Books', 'price_delta' => 399, 'sku' => 'book_hardcopy', 'default_selected' => 0),
                    )),
                array('id' => 'g_delivery', 'label' => 'Book delivery', 'type' => 'single', 'required' => 1,
                    'depends_on_group_id' => 'g_material', 'depends_on_option_id' => 'hardcopy',
                    'options' => array(
                        array('id' => 'self_pickup', 'label' => 'Self pickup', 'price_delta' => 0, 'sku' => 'ship_pick', 'default_selected' => 1),
                        array('id' => 'home_delivery', 'label' => 'Home Delivery', 'price_delta' => 125, 'sku' => 'ship_home', 'default_selected' => 0),
                    )),
            );
            $this->db->where('id', $id)->update('courses', array(
                'requires_delivery_address' => 0,
                'offer_hardcopy_books' => 1,
                'price_hardcopy_books' => 399,
                'book_shipping_modes' => 'self_pickup,home_delivery',
                'physical_home_delivery_fee' => 125,
                'addon_groups_json' => json_encode($groups),
            ));
            $hardcopy = array('type' => 'single', 'choice' => array('id' => 'hardcopy'));
            $pickupChoice = array('type' => 'single', 'choice' => array('id' => 'self_pickup'));
            $homeChoice = array('type' => 'single', 'choice' => array('id' => 'home_delivery'));
            $linePickup = array('course_id' => $id, 'qty' => 1, 'selections' => array('picks' => array('g_material' => $hardcopy, 'g_delivery' => $pickupChoice)));
            $lineHome = array('course_id' => $id, 'qty' => 1, 'selections' => array('picks' => array('g_material' => $hardcopy, 'g_delivery' => $homeChoice)));
            $addonPickup = $this->Order_model->quote_cart(array('lines' => array($linePickup), 'delivery_mode' => 'self_pickup'));
            $addonHome = $this->Order_model->quote_cart(array('lines' => array($lineHome), 'delivery_mode' => 'home_delivery'));
            $addonRow = $this->db->where('id', $id)->get('courses')->row_array();
            $legacyAddonPickup = storefront_compute_checkout_amount($addonRow, '', 1, 0, 'self_pickup');
            $legacyAddonHome = storefront_compute_checkout_amount($addonRow, '', 1, 0, 'home_delivery');
            if ((float) $addonPickup['shipping'] !== 0.0 || !empty($addonPickup['needs_shipping_address'])
                || (float) $addonHome['shipping'] !== 125.0 || empty($addonHome['needs_shipping_address'])
                || round((float) $legacyAddonHome['amount'] - (float) $legacyAddonPickup['amount'], 2) !== 125.0) {
                throw new RuntimeException('Optional hard-copy delivery pricing failed or was double charged.');
            }
        } catch (Throwable $e) {
            $this->db->trans_rollback();
            fwrite(STDERR, "Item delivery pricing test failed: " . $e->getMessage() . "\n");
            exit(1);
        }
        $this->db->trans_rollback();
        echo "Per-item delivery pricing test passed. Transaction rolled back; no data was changed.\n";
    }

    /** Install shared server-side login throttling from CLI only. */
    public function migrate_login_throttles()
    {
        if (!$this->input->is_cli_request()) { show_404(); return; }
        $row = $this->db->select('version')->get('migrations')->row_array();
        $version = isset($row['version']) ? (int) $row['version'] : 0;
        if ($version === 9 && $this->db->table_exists('api_login_throttles')) {
            echo "Login throttling schema is already at version 9.\n";
            return;
        }
        if ($version !== 8) {
            fwrite(STDERR, "Login throttling migration requires schema version 8.\n");
            exit(1);
        }
        try {
            require_once BASEPATH . 'libraries/Migration.php';
            require_once APPPATH . 'migrations/009_create_login_throttles.php';
            $migration = new Migration_Create_login_throttles();
            $migration->up();
            if (!$this->db->table_exists('api_login_throttles')
                || !$this->db->update('migrations', array('version' => 9))) {
                throw new RuntimeException('Login throttling schema verification failed.');
            }
        } catch (Throwable $e) {
            fwrite(STDERR, "Login throttling migration failed: " . $e->getMessage() . "\n");
            exit(1);
        }
        echo "Login throttling schema is at version 9. Existing attempt state was preserved.\n";
    }

    /** Add the Firebase device registry from CLI only. */
    public function migrate_notification_devices()
    {
        if (!$this->input->is_cli_request()) { show_404(); return; }
        $row = $this->db->select('version')->get('migrations')->row_array();
        $version = isset($row['version']) ? (int) $row['version'] : 0;
        if ($version === 8 && $this->db->table_exists('notification_devices')
            && $this->db->table_exists('notification_deliveries')) {
            echo "Firebase notification schema is already at version 8.\n";
            return;
        }
        if ($version !== 7) {
            fwrite(STDERR, "Firebase notification migration requires schema version 7.\n");
            exit(1);
        }
        try {
            require_once BASEPATH . 'libraries/Migration.php';
            require_once APPPATH . 'migrations/008_create_notification_devices.php';
            $migration = new Migration_Create_notification_devices();
            $migration->up();
            if (!$this->db->table_exists('notification_devices')
                || !$this->db->table_exists('notification_deliveries')
                || !$this->db->update('migrations', array('version' => 8))) {
                throw new RuntimeException('Firebase notification schema verification failed.');
            }
        } catch (Throwable $e) {
            fwrite(STDERR, "Firebase notification migration failed: " . $e->getMessage() . "\n");
            exit(1);
        }
        echo "Firebase notification schema is at version 8. Existing tokens were not modified.\n";
    }

    /** Exercise registry writes inside a rolled-back staging transaction. */
    public function test_notification_registry()
    {
        if (!$this->input->is_cli_request()) { show_404(); return; }
        if (!$this->db->table_exists('notification_devices')) {
            fwrite(STDERR, "notification_devices is not installed.\n");
            exit(1);
        }
        $student = $this->db->select('id')->where('status', 1)->limit(1)->get('students')->row_array();
        if (empty($student['id'])) {
            fwrite(STDERR, "No active staging student is available for the rollback test.\n");
            exit(1);
        }

        $token = 'staging-registry-test:' . str_repeat('a', 96);
        $hash = hash('sha256', $token);
        $before = (int) $this->db->where('token_hash', $hash)->count_all_results('notification_devices');
        $this->db->trans_begin();
        $this->load->library('FirebaseMessagingService');
        $result = $this->firebasemessagingservice->registerDeviceToken(
            (int) $student['id'],
            $token,
            array('platform' => 'test', 'app_package' => 'staging.contract.test')
        );
        $during = (int) $this->db->where('token_hash', $hash)->count_all_results('notification_devices');
        $this->db->trans_rollback();
        $after = (int) $this->db->where('token_hash', $hash)->count_all_results('notification_devices');

        if (empty($result['success']) || $during !== 1 || $after !== $before) {
            fwrite(STDERR, "Firebase device registry rollback test failed.\n");
            exit(1);
        }
        echo "Firebase device registry rollback test passed. No test row was retained.\n";
    }

    /** CLI-only additive schema for optional, disabled-by-default view limits. */
    public function migrate_video_view_limits()
    {
        if (!$this->input->is_cli_request()) { show_404(); return; }
        $row = $this->db->select('version')->get('migrations')->row_array();
        $version = isset($row['version']) ? (int) $row['version'] : 0;
        if ($version === 7 && $this->db->table_exists('video_view_policies')
            && $this->db->table_exists('video_view_usage') && $this->db->table_exists('video_view_audit')) {
            echo "Video view limit schema is already at version 7.\n";
            return;
        }
        if ($version !== 6) {
            fwrite(STDERR, "Video view limit migration requires schema version 6.\n");
            exit(1);
        }
        try {
            require_once BASEPATH . 'libraries/Migration.php';
            require_once APPPATH . 'migrations/007_create_video_view_limits.php';
            $migration = new Migration_Create_video_view_limits();
            $migration->up();
            if (!$this->db->table_exists('video_view_policies')
                || !$this->db->table_exists('video_view_usage')
                || !$this->db->table_exists('video_view_audit')
                || !$this->db->update('migrations', array('version' => 7))) {
                throw new RuntimeException('Video view limit schema verification failed.');
            }
        } catch (Throwable $e) {
            fwrite(STDERR, "Video view limit migration failed: " . $e->getMessage() . "\n");
            exit(1);
        }
        echo "Video view limit schema is at version 7. No policies were enabled.\n";
    }

    /** Add externally hosted PDF links from CLI only; preserve existing uploads. */
    public function migrate_soft_copy_external_url()
    {
        if (!$this->input->is_cli_request()) { show_404(); return; }
        $row = $this->db->select('version')->get('migrations')->row_array();
        $version = isset($row['version']) ? (int) $row['version'] : 0;
        if ($version === 6 && in_array('external_url', $this->db->list_fields('soft_copy_products'), true)) {
            echo "Soft copy link schema is already at version 6.\n";
            return;
        }
        if ($version !== 5) {
            fwrite(STDERR, "Soft copy link migration requires schema version 5.\n");
            exit(1);
        }
        try {
            require_once BASEPATH . 'libraries/Migration.php';
            require_once APPPATH . 'migrations/006_add_soft_copy_external_url.php';
            $migration = new Migration_Add_soft_copy_external_url();
            $migration->up();
            if (!in_array('external_url', $this->db->list_fields('soft_copy_products'), true)
                || !$this->db->update('migrations', array('version' => 6))) {
                throw new RuntimeException('Soft copy link schema verification failed.');
            }
        } catch (Throwable $e) {
            fwrite(STDERR, "Soft copy link migration failed: " . $e->getMessage() . "\n");
            exit(1);
        }
        echo "Soft copy link schema is at version 6.\n";
    }

    /** Run the additive PDF category migration only from CLI, never a page request. */
    public function migrate_soft_copy_category()
    {
        if (!$this->input->is_cli_request()) { show_404(); return; }
        $row = $this->db->select('version')->get('migrations')->row_array();
        $version = isset($row['version']) ? (int) $row['version'] : 0;
        if ($version === 5) { echo "PDF category schema is already at version 5.\n"; return; }
        if ($version !== 4) {
            fwrite(STDERR, "PDF category migration requires schema version 4.\n");
            exit(1);
        }
        try {
            require_once BASEPATH . 'libraries/Migration.php';
            require_once APPPATH . 'migrations/005_add_soft_copy_category.php';
            $migration = new Migration_Add_soft_copy_category();
            $migration->up();
            if (!in_array('category', $this->db->list_fields('soft_copy_products'), true)
                || !$this->db->update('migrations', array('version' => 5))) {
                throw new RuntimeException('PDF category schema verification failed.');
            }
        } catch (Throwable $e) {
            fwrite(STDERR, "PDF category migration failed: " . $e->getMessage() . "\n");
            exit(1);
        }
        echo "PDF category schema is at version 5.\n";
    }

    /**
     * Explicit, CLI-only release step for protected paid-PDF tables.
     *
     * It is deliberately separate from normal traffic and does not make any
     * legacy library upload public/private. Existing course sales keep their
     * item type until the new checkout path creates a soft-copy order item.
     */
    public function migrate_soft_copy_selling()
    {
        if (!$this->input->is_cli_request()) {
            show_404();
            return;
        }

        // CI 3's migration validator checks non-static methods with
        // is_callable(array(ClassName, 'up')). PHP 8.2 correctly reports that
        // as false, even though an instance call is valid. Run only these two
        // reviewed, adjacent migrations explicitly until the framework itself
        // is upgraded; this keeps the web migration flag disabled.
        $row = $this->db->select('version')->get('migrations')->row_array();
        $version = isset($row['version']) ? (int) $row['version'] : 0;
        if ($version >= 4) {
            echo "Soft Copy Selling schema is already installed at version " . $version . ".\n";
            return;
        }
        try {
            // Load the base class without invoking CI3's PHP-8-incompatible
            // validator. The migration objects still receive the normal CI
            // database/dbforge services through the active controller.
            require_once BASEPATH . 'libraries/Migration.php';
            if ($version < 3) {
                require_once APPPATH . 'migrations/003_add_video_display_order.php';
                $migration = new Migration_Add_video_display_order();
                $migration->up();
                $this->db->update('migrations', array('version' => 3));
                $version = 3;
            }
            if ($version < 4) {
                require_once APPPATH . 'migrations/004_create_soft_copy_selling.php';
                $migration = new Migration_Create_soft_copy_selling();
                $migration->up();
                $this->db->update('migrations', array('version' => 4));
            }
        } catch (Throwable $e) {
            fwrite(STDERR, "Soft Copy Selling migration failed: " . $e->getMessage() . "\n");
            exit(1);
        }
        echo "Soft Copy Selling schema is at version 4.\n";
    }

    public function migrate_registry()
    {
        if (!$this->input->is_cli_request()) {
            show_404();
            return;
        }

        // Keep global auto-migration disabled. Pass the configuration directly
        // to the library for this one CLI process: CI reads migration options
        // while constructing the library, so changing the global config alone
        // is not sufficient on installations that loaded it earlier.
        $this->load->library('migration', array(
            'migration_enabled' => TRUE,
            'migration_type' => 'sequential',
            'migration_table' => 'migrations',
            'migration_path' => APPPATH . 'migrations/',
        ));

        if (!$this->migration->version(2)) {
            fwrite(STDERR, "Media registry migration failed: " . $this->migration->error_string() . "\n");
            exit(1);
        }

        echo "Media registry migration is at version 2.\n";
    }
}
