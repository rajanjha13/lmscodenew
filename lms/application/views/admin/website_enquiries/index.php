<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<style>
	.we-wrap{width:100%;max-width:1500px;margin:0 auto;padding:8px 0 40px}.we-head{display:flex;justify-content:space-between;gap:16px;align-items:center;margin-bottom:18px;flex-wrap:wrap}.we-head h2{margin:0;color:#0f172a}.we-head p{margin:4px 0 0;color:#64748b}.we-back{display:inline-flex;align-items:center;gap:8px;padding:10px 15px;border-radius:10px;background:#0f172a;color:#fff!important;text-decoration:none;white-space:nowrap}.we-list{display:grid;gap:12px}.we-card{min-width:0;overflow:hidden;background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:16px;box-shadow:0 6px 24px rgba(15,23,42,.04)}.we-meta{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap}.we-person{font-weight:700;color:#0f172a}.we-contact{display:flex;gap:14px;flex-wrap:wrap;margin-top:5px}.we-contact a{color:#3f3c74;overflow-wrap:anywhere}.we-date{color:#64748b;font-size:12px;white-space:nowrap}.we-message{white-space:pre-wrap;overflow-wrap:anywhere;color:#334155;margin:13px 0 0;padding-top:13px;border-top:1px solid #eef2f7;line-height:1.6}.we-empty{background:#fff;border:1px dashed #cbd5e1;border-radius:14px;text-align:center;padding:44px;color:#64748b}@media(max-width:640px){.we-head{align-items:flex-start}.we-head>div{width:100%}.we-back{width:100%;justify-content:center}.we-contact{display:grid;gap:5px}.we-card{padding:14px}.we-meta{display:grid}.we-date{white-space:normal}}
</style>
<section class="edu_admin_content">
	<div class="edu_admin_right sectionHolder edu_main_wrapper">
		<div class="we-wrap">
	<div class="we-head">
		<div><h2>Website Enquiries</h2><p>Messages submitted through the public website contact section.</p></div>
		<a class="we-back" href="<?php echo base_url('admin/website-builder'); ?>"><i class="fas fa-arrow-left"></i> Website Builder</a>
	</div>
	<div class="we-list">
		<?php if (empty($enquiries)): ?>
			<div class="we-empty"><i class="fas fa-inbox fa-2x"></i><p>No website enquiries yet.</p></div>
		<?php else: foreach ($enquiries as $row): ?>
			<article class="we-card">
				<div class="we-meta">
					<div><div class="we-person"><?php echo html_escape($row['name']); ?></div><div class="we-contact"><a href="mailto:<?php echo html_escape($row['email']); ?>"><?php echo html_escape($row['email']); ?></a><a href="tel:<?php echo html_escape($row['phone']); ?>"><?php echo html_escape($row['phone']); ?></a></div></div>
					<time class="we-date"><?php echo html_escape(date('d M Y, h:i A', strtotime($row['created_at']))); ?></time>
				</div>
				<div class="we-message"><?php echo nl2br(html_escape($row['message'])); ?></div>
			</article>
		<?php endforeach; endif; ?>
		</div>
	</div>
	</div>
</section>
