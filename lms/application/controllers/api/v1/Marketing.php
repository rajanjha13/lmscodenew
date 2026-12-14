<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'core/Api_v1_Controller.php';

/**
 * Marketing endpoints — product feed for Google Merchant Center / Meta
 * Catalog and a server-to-server purchase event for Meta Conversions API.
 *
 * Routes (registered automatically by CodeIgniter):
 *   GET  /api/v1/marketing/product-feed[.xml|.tsv|.json]
 *   POST /api/v1/marketing/capi/purchase   (called internally by webhook)
 */
class Marketing extends Api_v1_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->helper(array('storefront', 'storefront_v2', 'website_builder'));
    }

    /**
     * Auto-built product feed.
     *
     * - .xml  → Google Merchant Center compatible RSS 2.0 feed (default).
     * - .tsv  → Tab-separated rows (also accepted by Merchant Center & Meta).
     * - .json → Array, useful for previews and Meta's Catalog API ingest.
     *
     * Includes every published, online-saleable course with a non-empty price.
     */
    public function product_feed($format = 'xml')
    {
        $format = strtolower(trim($format ?: 'xml'));
        if (!in_array($format, array('xml', 'tsv', 'json'), true)) {
            $format = 'xml';
        }

        $rows = $this->db->query("
            SELECT id, course_name, slug, image, short_description, long_description,
                   mrp, sale_price, online_sale_price, price_regular,
                   cat_id, sub_cat_id,
                   created_at, updated_at
            FROM `courses`
            WHERE `is_published` = 1
              AND (`sell_online` = 1 OR `online_sale_price` IS NOT NULL)
            ORDER BY `id` DESC
            LIMIT 5000
        ")->result_array();

        $cat_names = array();
        $sub_names = array();
        if ($this->db->table_exists('batch_category')) {
            foreach ($this->db->query('SELECT `id`, `name` FROM `batch_category` WHERE `status` = 1')->result_array() as $c) {
                $cat_names[(int) $c['id']] = (string) $c['name'];
            }
        }
        if ($this->db->table_exists('batch_subcategory')) {
            foreach ($this->db->query('SELECT `id`, `name` FROM `batch_subcategory` WHERE `status` = 1')->result_array() as $s) {
                $sub_names[(int) $s['id']] = (string) $s['name'];
            }
        }

        $base = rtrim(base_url(), '/');
        $public_root = trim((string) wb_get('site_public_url', ''));
        if ($public_root === '') {
            $public_root = storefront_resolved_public_url($this, '');
        }
        $public_root = rtrim($public_root !== '' ? $public_root : $base, '/');
        $brand = (string) wb_get('site_brand_name', 'Online Coaching');
        $currency = (string) storefront_gs($this, 'storefront_currency', 'INR');

        $items = array();
        foreach ($rows as $r) {
            $price = $r['sale_price'] !== null ? (float) $r['sale_price']
                   : ($r['online_sale_price'] !== null ? (float) $r['online_sale_price']
                   : ($r['price_regular'] !== null ? (float) $r['price_regular'] : 0.0));
            if ($price <= 0) continue;

            $slug  = isset($r['slug']) && $r['slug'] !== '' ? (string) $r['slug'] : (string) $r['id'];
            $img   = !empty($r['image']) ? $base . '/uploads/courses/' . $r['image'] : '';
            $desc  = trim(strip_tags((string) ($r['short_description'] !== '' ? $r['short_description'] : $r['long_description'])));
            if ($desc === '') $desc = $r['course_name'] . ' — premium coaching by ' . $brand;
            if (mb_strlen($desc) > 4500) $desc = mb_substr($desc, 0, 4490) . '…';

            $cid = isset($r['cat_id']) ? (int) $r['cat_id'] : 0;
            $sid = isset($r['sub_cat_id']) ? (int) $r['sub_cat_id'] : 0;
            $type_tail = 'General';
            if ($sid > 0 && isset($sub_names[$sid])) {
                $type_tail = $sub_names[$sid];
            } elseif ($cid > 0 && isset($cat_names[$cid])) {
                $type_tail = $cat_names[$cid];
            }

            $items[] = array(
                'id'                 => 'course-' . (int) $r['id'],
                'title'              => mb_substr((string) $r['course_name'], 0, 150),
                'description'        => $desc,
                'link'               => $public_root . '/courses/' . $slug,
                'image_link'         => $img,
                'availability'       => 'in stock',
                'condition'          => 'new',
                'price'              => number_format($price, 2, '.', '') . ' ' . $currency,
                'sale_price'         => $r['sale_price'] !== null ? number_format((float) $r['sale_price'], 2, '.', '') . ' ' . $currency : null,
                'brand'              => $brand,
                'identifier_exists'  => 'no',
                'google_product_category' => 'Education > Online Courses',
                'product_type'       => 'Online Coaching > ' . $type_tail,
                'mpn'                => 'NEX-' . (int) $r['id'],
                'updated'            => $r['updated_at'] ?: $r['created_at'],
            );
        }

        if ($format === 'json') {
            header('Cache-Control: public, max-age=900');
            $this->ok($items);
            return;
        }
        if ($format === 'tsv') {
            header('Cache-Control: public, max-age=900');
            header('Content-Type: text/tab-separated-values; charset=utf-8');
            $cols = array('id','title','description','link','image_link','availability','price','sale_price','brand','condition','google_product_category','product_type','mpn','identifier_exists');
            echo implode("\t", $cols) . "\n";
            foreach ($items as $it) {
                $row = array();
                foreach ($cols as $c) {
                    $v = isset($it[$c]) ? str_replace(array("\t","\n","\r"), ' ', (string) $it[$c]) : '';
                    $row[] = $v;
                }
                echo implode("\t", $row) . "\n";
            }
            return;
        }

        // Default: Google Merchant Center compatible RSS 2.0 feed.
        header('Cache-Control: public, max-age=900');
        header('Content-Type: application/xml; charset=utf-8');
        echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        echo "<rss xmlns:g=\"http://base.google.com/ns/1.0\" version=\"2.0\">\n";
        echo "<channel>\n";
        echo "  <title>" . htmlspecialchars($brand, ENT_XML1) . " — Course catalog</title>\n";
        echo "  <link>" . htmlspecialchars($public_root, ENT_XML1) . "</link>\n";
        echo "  <description>Auto-generated feed for Google Merchant Center and Meta Catalog.</description>\n";
        foreach ($items as $it) {
            echo "  <item>\n";
            foreach ($it as $k => $v) {
                if ($v === null || $v === '') continue;
                $tag = strpos($k, 'updated') === 0 ? 'updated' : 'g:' . $k;
                echo "    <{$tag}>" . htmlspecialchars((string) $v, ENT_XML1) . "</{$tag}>\n";
            }
            echo "  </item>\n";
        }
        echo "</channel>\n</rss>\n";
    }

    /**
     * Server-side Purchase event for Meta Conversions API. Fired automatically
     * by the Zoho payments webhook after a successful payment so the conversion
     * lands even when the buyer has an ad-blocker or iOS ATT prompt active.
     *
     * Internal use — protected by an admin-only secret check on the caller.
     */
    public function capi_purchase()
    {
        $body = $this->json_input();
        if (!is_array($body)) { $this->fail('bad_input', 'Bad input', 422); }
        $token = (string) wb_get('marketing_meta_capi_token', '');
        $pixel = (string) wb_get('marketing_meta_pixel_id', '');
        if ($token === '' || $pixel === '') { $this->ok(array('skipped' => true, 'reason' => 'no_meta_capi_creds')); return; }

        $event = array(
            'event_name'    => 'Purchase',
            'event_time'    => isset($body['event_time']) ? (int) $body['event_time'] : time(),
            'event_id'      => isset($body['event_id']) ? (string) $body['event_id'] : '',
            'action_source' => 'website',
            'event_source_url' => isset($body['event_source_url']) ? (string) $body['event_source_url'] : '',
            'user_data'     => array(),
            'custom_data'   => array(
                'currency' => isset($body['currency']) ? (string) $body['currency'] : 'INR',
                'value'    => isset($body['value']) ? (float) $body['value'] : 0,
                'order_id' => isset($body['order_id']) ? (string) $body['order_id'] : '',
            ),
        );
        if (!empty($body['email']))  $event['user_data']['em'] = array(hash('sha256', strtolower(trim((string) $body['email']))));
        if (!empty($body['phone']))  $event['user_data']['ph'] = array(hash('sha256', preg_replace('/\D+/', '', (string) $body['phone'])));
        if (!empty($body['name'])) {
            $parts = explode(' ', trim((string) $body['name']), 2);
            if (!empty($parts[0])) $event['user_data']['fn'] = array(hash('sha256', strtolower($parts[0])));
            if (!empty($parts[1])) $event['user_data']['ln'] = array(hash('sha256', strtolower($parts[1])));
        }

        $payload = array('data' => array($event), 'access_token' => $token);
        $test = (string) wb_get('marketing_meta_test_event_code', '');
        if ($test !== '') $payload['test_event_code'] = $test;

        $url = 'https://graph.facebook.com/v18.0/' . urlencode($pixel) . '/events';
        $ch  = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_HTTPHEADER     => array('Content-Type: application/json'),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 8,
        ));
        $resp = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $this->ok(array('http' => (int) $code, 'response' => json_decode($resp, true)));
    }
}
