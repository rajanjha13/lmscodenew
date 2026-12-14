<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Shared post-payment UX for storefront orders (email, push, Meta CAPI).
 * Used by Zoho webhooks/confirm and Razorpay verify.
 */
class Storefront_notifications
{
    /** @var CI_Controller */
    protected $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->load->model('Order_model');
        $this->CI->load->helper(array('storefront', 'website_builder'));
    }

    public function notify_order_paid($order)
    {
        $order = $this->CI->Order_model->find_by_order_no((string) $order['order_no']) ?: $order;
        $email = (string) ($order['email'] ?? '');
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $subj = 'Order ' . $order['order_no'] . ' — payment received';
            $html = $this->build_paid_email_html($order);
            $this->try_send_smtp($email, $subj, $html);
        }

        if (!empty($order['student_id']) && file_exists(APPPATH . 'libraries/OneSignalHelper.php')) {
            try {
                $this->CI->load->library('OneSignalHelper');
                if (method_exists($this->CI->onesignalhelper, 'sendToStudent')) {
                    $this->CI->onesignalhelper->sendToStudent(
                        (int) $order['student_id'],
                        'Order confirmed',
                        'Order ' . $order['order_no'] . ' is paid. Tap to view.',
                        '/my-orders/' . $order['order_no']
                    );
                }
            } catch (Throwable $e) {
                log_message('error', 'OneSignal push for order ' . $order['order_no'] . ' failed: ' . $e->getMessage());
            }
        }
    }

    public function fire_meta_capi_purchase($order, $payment_id, $amount, $currency)
    {
        try {
            $token = (string) wb_get('marketing_meta_capi_token', '');
            $pixel = (string) wb_get('marketing_meta_pixel_id', '');
            if ($token === '' || $pixel === '' || (string) wb_get('marketing_tracking_enabled', '1') !== '1') {
                return;
            }

            $event = array(
                'event_name'    => 'Purchase',
                'event_time'    => time(),
                'event_id'      => 'order-' . $order['order_no'],
                'action_source' => 'website',
                'event_source_url' => storefront_resolved_public_url($this->CI, rtrim(base_url(), '/')) . '/return?o=' . urlencode((string) $order['order_no']),
                'user_data'     => array(),
                'custom_data'   => array(
                    'currency' => $currency,
                    'value'    => (float) $amount,
                    'order_id' => (string) $order['order_no'],
                ),
            );
            if (!empty($order['email'])) {
                $event['user_data']['em'] = array(hash('sha256', strtolower(trim((string) $order['email']))));
            }
            if (!empty($order['phone'])) {
                $event['user_data']['ph'] = array(hash('sha256', preg_replace('/\D+/', '', (string) $order['phone'])));
            }
            if (!empty($order['name'])) {
                $parts = explode(' ', trim((string) $order['name']), 2);
                if (!empty($parts[0])) {
                    $event['user_data']['fn'] = array(hash('sha256', strtolower($parts[0])));
                }
                if (!empty($parts[1])) {
                    $event['user_data']['ln'] = array(hash('sha256', strtolower($parts[1])));
                }
            }
            $payload = array('data' => array($event), 'access_token' => $token);
            $test = (string) wb_get('marketing_meta_test_event_code', '');
            if ($test !== '') {
                $payload['test_event_code'] = $test;
            }

            $url = 'https://graph.facebook.com/v18.0/' . urlencode($pixel) . '/events';
            $ch  = curl_init($url);
            curl_setopt_array($ch, array(
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => json_encode($payload),
                CURLOPT_HTTPHEADER     => array('Content-Type: application/json'),
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 6,
            ));
            curl_exec($ch);
            curl_close($ch);
        } catch (Throwable $e) {
            log_message('error', 'Meta CAPI purchase fire failed: ' . $e->getMessage());
        } catch (Exception $e) {
            log_message('error', 'Meta CAPI purchase fire failed: ' . $e->getMessage());
        }
    }

    private function build_paid_email_html($order)
    {
        $brand   = !empty($this->CI->common->siteTitle) ? (string) $this->CI->common->siteTitle : 'Your institute';
        $public  = storefront_resolved_public_url($this->CI, rtrim(base_url(), '/'));
        $support = (string) storefront_gs($this->CI, 'storefront_support_email', '');
        if ($support === '' && method_exists($this->CI->common, 'general_settings')) {
            $support = (string) $this->CI->common->general_settings('smtp_mail');
        }

        $items   = $this->CI->Order_model->items_for((int) $order['id']);
        $addons  = $this->CI->Order_model->addons_for((int) $order['id']);
        $by_item = array();
        foreach ((array) $addons as $a) {
            $by_item[(int) $a['order_item_id']][] = $a;
        }

        $currency = (string) ($order['currency'] ?? 'INR');
        $tok      = isset($order['view_token']) ? (string) $order['view_token'] : '';
        $deep     = $public . '/return?o=' . urlencode((string) $order['order_no'])
                    . ($tok !== '' ? '&t=' . urlencode($tok) : '');

        $rows = '';
        $has_soft_copy = false;
        foreach ((array) $items as $it) {
            $is_soft_copy = isset($it['item_type']) && (string) $it['item_type'] === 'soft_copy';
            $has_soft_copy = $has_soft_copy || $is_soft_copy;
            $item_name = $is_soft_copy ? ((string) $it['course_name'] ?: 'Soft copy') : (string) $it['course_name'];
            $rows .= '<tr>'
                . '<td style="padding:10px 8px;border-bottom:1px solid #e5e7eb;font-size:14px;color:#111827;">'
                .   htmlspecialchars($item_name)
                .   ($is_soft_copy ? ' <span style="color:#6b7280;font-size:12px;">(PDF download)</span>' : '')
                .   (!empty($it['mode']) ? ' <span style="color:#6b7280;font-size:12px;">(' . htmlspecialchars((string) $it['mode']) . ')</span>' : '')
                . '</td>'
                . '<td style="padding:10px 8px;border-bottom:1px solid #e5e7eb;font-size:14px;color:#111827;text-align:right;white-space:nowrap;">'
                .   htmlspecialchars($currency) . ' ' . number_format((float) $it['line_total'], 2)
                . '</td>'
                . '</tr>';
            foreach ((array) ($by_item[(int) $it['id']] ?? array()) as $a) {
                $rows .= '<tr>'
                    . '<td style="padding:4px 8px 8px 24px;font-size:12px;color:#6b7280;">+ ' . htmlspecialchars((string) $a['label']) . '</td>'
                    . '<td style="padding:4px 8px 8px;font-size:12px;color:#6b7280;text-align:right;white-space:nowrap;">'
                    .   ((float) $a['total'] > 0 ? htmlspecialchars($currency) . ' ' . number_format((float) $a['total'], 2) : 'included')
                    . '</td>'
                    . '</tr>';
            }
        }

        if ($has_soft_copy) $deep = base_url('student/my-purchases');

        $totals = '';
        $totals .= '<tr><td style="padding:6px 8px;font-size:13px;color:#6b7280;">Subtotal</td>'
                .  '<td style="padding:6px 8px;font-size:13px;color:#111827;text-align:right;white-space:nowrap;">'
                .  htmlspecialchars($currency) . ' ' . number_format((float) $order['subtotal'], 2) . '</td></tr>';
        if ((float) $order['discount'] > 0) {
            $totals .= '<tr><td style="padding:6px 8px;font-size:13px;color:#6b7280;">Discount'
                    .  (!empty($order['coupon_code']) ? ' <span style="color:#059669;">(' . htmlspecialchars((string) $order['coupon_code']) . ')</span>' : '')
                    .  '</td>'
                    .  '<td style="padding:6px 8px;font-size:13px;color:#059669;text-align:right;white-space:nowrap;">- '
                    .  htmlspecialchars($currency) . ' ' . number_format((float) $order['discount'], 2) . '</td></tr>';
        }
        if ((float) $order['tax'] > 0) {
            $totals .= '<tr><td style="padding:6px 8px;font-size:13px;color:#6b7280;">Tax</td>'
                    .  '<td style="padding:6px 8px;font-size:13px;color:#111827;text-align:right;white-space:nowrap;">'
                    .  htmlspecialchars($currency) . ' ' . number_format((float) $order['tax'], 2) . '</td></tr>';
        }
        if ((float) ($order['shipping_amount'] ?? 0) > 0) {
            $totals .= '<tr><td style="padding:6px 8px;font-size:13px;color:#6b7280;">Shipping</td>'
                    .  '<td style="padding:6px 8px;font-size:13px;color:#111827;text-align:right;white-space:nowrap;">'
                    .  htmlspecialchars($currency) . ' ' . number_format((float) $order['shipping_amount'], 2) . '</td></tr>';
        }
        $totals .= '<tr><td style="padding:10px 8px 6px;font-size:14px;color:#111827;border-top:2px solid #e5e7eb;font-weight:700;">Total paid</td>'
                .  '<td style="padding:10px 8px 6px;font-size:16px;color:#111827;text-align:right;white-space:nowrap;border-top:2px solid #e5e7eb;font-weight:700;">'
                .  htmlspecialchars($currency) . ' ' . number_format((float) $order['total'], 2) . '</td></tr>';

        $support_block = $support !== ''
            ? '<p style="margin:24px 0 0;font-size:12px;color:#6b7280;">Need help with this order? Reply to this email or write to '
              . '<a href="mailto:' . htmlspecialchars($support) . '" style="color:#2563eb;">' . htmlspecialchars($support) . '</a>.</p>'
            : '';

        return ''
            . '<div style="background:#f3f4f6;padding:24px 0;font-family:-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,Helvetica,Arial,sans-serif;">'
            . '  <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 auto;width:100%;max-width:560px;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 1px 3px rgba(0,0,0,0.05);">'
            . '    <tr><td style="padding:24px 28px 0;">'
            . '      <p style="margin:0;font-size:13px;color:#6b7280;letter-spacing:.04em;text-transform:uppercase;font-weight:600;">' . htmlspecialchars($brand) . '</p>'
            . '      <h1 style="margin:6px 0 4px;font-size:22px;color:#111827;">Payment received — thank you!</h1>'
            . '      <p style="margin:0;font-size:14px;color:#374151;">'
            . '        Hi ' . htmlspecialchars((string) $order['name']) . ', we&rsquo;ve confirmed your payment for '
            . '        order <strong>' . htmlspecialchars((string) $order['order_no']) . '</strong>.'
            . '      </p>'
            . '    </td></tr>'
            . '    <tr><td style="padding:18px 28px 0;">'
            . '      <table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;border-collapse:collapse;">' . $rows . '</table>'
            . '      <table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;margin-top:8px;border-collapse:collapse;">' . $totals . '</table>'
            . '    </td></tr>'
            . '    <tr><td style="padding:24px 28px;">'
            . '      <a href="' . htmlspecialchars($deep) . '" style="display:inline-block;background:#2563eb;color:#fff;font-weight:600;text-decoration:none;padding:11px 20px;border-radius:10px;font-size:14px;">' . ($has_soft_copy ? 'Open My Purchases' : 'View order details') . '</a>'
            . '      <p style="margin:18px 0 0;font-size:13px;color:#374151;">Courses are active in your dashboard. Paid PDFs are available from My Purchases after you sign in.</p>'
            .         $support_block
            . '    </td></tr>'
            . '  </table>'
            . '  <p style="text-align:center;margin:14px 0 0;font-size:11px;color:#9ca3af;">Sent by ' . htmlspecialchars($brand) . ' &middot; <a href="' . htmlspecialchars($public) . '" style="color:#9ca3af;">' . htmlspecialchars(parse_url($public, PHP_URL_HOST) ?: $public) . '</a></p>'
            . '</div>';
    }

    private function try_send_smtp($to, $subject, $html)
    {
        try {
            $this->CI->load->library('email');
            $smtp_host = method_exists($this->CI->common, 'general_settings') ? $this->CI->common->general_settings('smtp_host') : '';
            if (empty($smtp_host)) {
                return;
            }
            $config = array(
                'protocol'    => $this->CI->common->general_settings('server_type'),
                'smtp_host'   => $smtp_host,
                'smtp_port'   => $this->CI->common->general_settings('smtp_port'),
                'smtp_user'   => $this->CI->common->general_settings('smtp_mail'),
                'smtp_pass'   => $this->CI->common->general_settings('smtp_pwd'),
                'smtp_crypto' => $this->CI->common->general_settings('smtp_encryption'),
                'mailtype'    => 'html',
                'charset'     => 'utf-8',
                'newline'     => "\r\n",
            );
            $this->CI->email->initialize($config);
            $from = $this->CI->common->general_settings('smtp_mail');
            $name = !empty($this->CI->common->siteTitle) ? $this->CI->common->siteTitle : 'Your institute';
            $this->CI->email->from($from, $name);
            $this->CI->email->to($to);
            $this->CI->email->subject($subject);
            $this->CI->email->message($html);
            $this->CI->email->send();
        } catch (Throwable $e) {
            log_message('error', 'Storefront_notifications::try_send_smtp failed: ' . $e->getMessage());
        }
    }
}
