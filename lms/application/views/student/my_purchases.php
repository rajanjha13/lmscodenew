<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<section class="edu_admin_content">
  <div class="edu_admin_right sectionHolder edu_main_wrapper">
    <div class="edu_dashboard_wrapper" style="max-width:1080px;margin:0 auto;padding:24px 16px 48px;">
      <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:16px;flex-wrap:wrap;margin-bottom:24px;">
        <div><h1 style="font-size:28px;margin:0 0 6px;">My Purchases</h1>
          <p style="margin:0;color:#526178;">Your PDF purchases and secure downloads.</p></div>
        <a href="<?php echo base_url('student/my-course'); ?>" class="edu_admin_btn">My Courses</a>
      </div>
      <?php if (empty($purchases)): ?>
        <div style="background:#fff;border:1px solid #dce4ee;border-radius:12px;padding:32px;text-align:center;">
          <h2 style="font-size:20px;margin:0 0 8px;">No PDF purchases yet</h2>
          <p style="margin:0;color:#526178;">When you buy a soft copy, it will appear here.</p>
        </div>
      <?php else: ?>
        <div style="display:grid;gap:14px;">
          <?php foreach ($purchases as $purchase): ?>
            <article style="background:#fff;border:1px solid #dce4ee;border-radius:12px;padding:20px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:18px;">
              <div style="min-width:220px;flex:1;">
                <h2 style="font-size:19px;margin:0 0 8px;line-height:1.35;"><?php echo html_escape($purchase['title']); ?></h2>
                <p style="margin:0;color:#526178;font-size:14px;">Order <?php echo html_escape($purchase['order_no']); ?>
                  &middot; <?php echo html_escape(date('d M Y', strtotime($purchase['ordered_at']))); ?>
                  &middot; <?php echo html_escape($purchase['currency']); ?> <?php echo number_format((float) $purchase['line_total'], 2); ?></p>
              </div>
              <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
                <?php if ($purchase['download_url']): ?>
                  <span style="color:#087550;font-weight:600;">Paid</span>
                  <a class="edu_admin_btn" href="<?php echo html_escape($purchase['download_url']); ?>">Download PDF</a>
                <?php elseif ($purchase['order_status'] === 'paid'): ?>
                  <span style="color:#995c00;">Paid — download being prepared. Please contact support if this continues.</span>
                <?php else: ?>
                  <span style="color:#526178;">Status: <?php echo html_escape(ucfirst($purchase['order_status'])); ?></span>
                <?php endif; ?>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>
