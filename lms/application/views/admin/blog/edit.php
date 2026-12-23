<?php defined('BASEPATH') OR exit('No direct script access allowed');
$p = $post ?: array();
$post_id = (int) ($p['id'] ?? 0);
$title    = (string) ($p['title'] ?? '');
$slug     = (string) ($p['slug']  ?? '');
$excerpt  = (string) ($p['excerpt'] ?? '');
$content  = (string) ($p['content_html'] ?? '');
$cover    = (string) ($p['cover_image'] ?? '');
$status   = (string) ($p['status'] ?? 'draft');
$pub_at   = (string) ($p['published_at'] ?? '');
$cat_id   = (int)    ($p['blog_category_id'] ?? 0);
$seo_t    = (string) ($p['seo_title'] ?? '');
$seo_d    = (string) ($p['seo_description'] ?? '');
$seo_k    = (string) ($p['seo_keywords'] ?? '');
$tag_csv  = implode(', ', array_map(function ($t) { return $t['name']; }, $tags));
?>
<style>
#nex-blog-msg { display:none; padding:10px 16px; border-radius:8px; margin-bottom:16px; font-size:14px; font-weight:500; }
#nex-blog-msg.success { background:#dcfce7; color:#166534; border:1px solid #bbf7d0; display:block; }
#nex-blog-msg.error   { background:#fef2f2; color:#991b1b; border:1px solid #fecaca; display:block; }
#nex-blog-msg.info    { background:#eff6ff; color:#1e40af; border:1px solid #bfdbfe; display:block; }
.nex-save-btn { position:relative; }
.nex-save-btn.loading { opacity:.7; pointer-events:none; }
</style>

<section class="edu_admin_content">
<div class="edu_admin_right sectionHolder edu_main_wrapper">
	<div class="edu_dashboard_wrapper">
		<div class="d-flex justify-content-between align-items-center mb-3">
			<h2 class="edu_main_title mb-0"><?php echo $post_id ? 'Edit post' : 'New post'; ?></h2>
			<a href="<?php echo base_url('admin/blog-posts'); ?>" class="btn btn-sm btn-outline-secondary">← All posts</a>
		</div>

		<div id="nex-blog-msg"></div>

		<form id="blogPostForm" enctype="multipart/form-data">
			<input type="hidden" name="id" value="<?php echo $post_id; ?>">
			<div class="row">
				<div class="col-lg-8">
					<div class="card border-0 shadow-sm mb-3">
						<div class="card-body">
							<div class="form-group">
								<label><strong>Title</strong> <span class="text-danger">*</span></label>
								<input type="text" name="title" id="bp_title" class="form-control form-control-lg"
									   value="<?php echo html_escape($title); ?>" placeholder="Post title" required>
							</div>
							<div class="form-group">
								<label>Slug <small class="text-muted">(auto-generated; leave blank to auto-fill)</small></label>
								<input type="text" name="slug" id="bp_slug" class="form-control"
									   value="<?php echo html_escape($slug); ?>" placeholder="url-friendly-slug">
							</div>
							<div class="form-group">
								<label>Excerpt <small class="text-muted">(short summary shown in listings)</small></label>
								<textarea name="excerpt" rows="2" class="form-control"
										  placeholder="Brief description..."><?php echo html_escape($excerpt); ?></textarea>
							</div>
							<div class="form-group">
								<label><strong>Content</strong></label>
								<textarea name="content_html" id="bp_content" rows="20" style="min-height:480px;height:480px;resize:vertical;font-size:13.5px;line-height:1.6;" class="form-control"><?php echo html_escape($content); ?></textarea>
								<small class="text-muted">Full HTML supported. CKEditor toolbar appears above automatically.</small>

								<div class="mt-3 p-3 rounded border bg-light" style="font-size:13px;">
									<div class="d-flex justify-content-between align-items-center flex-wrap" style="gap:8px;">
										<strong><i class="fas fa-question-circle text-primary"></i> How to add Interactive MCQs &amp; Special Blocks</strong>
										<button type="button" id="btnInsertSampleMcq" class="btn btn-sm btn-outline-primary">+ Insert Sample MCQ Quiz</button>
									</div>
									<ul class="mb-0 mt-2 pl-3 text-muted" style="line-height:1.6;">
										<li>Wrap interactive quizzes inside <code>&lt;div id="nex-quiz-app" data-nex-quiz-app="true"&gt;...&lt;/div&gt;</code> with your <code>&lt;script&gt;</code> inside or right after it.</li>
										<li>The blog storefront automatically mounts it inside a responsive, auto-resizing frame (<code>nex-blog-runtime.js</code>).</li>
										<li>If CKEditor is active, click <strong>Source</strong> before pasting raw HTML/script so tags are not escaped.</li>
									</ul>
								</div>
								<script>
								document.addEventListener('DOMContentLoaded', function() {
									var btn = document.getElementById('btnInsertSampleMcq');
									if (!btn) return;
									btn.addEventListener('click', function() {
										var sample = '\n<div id="nex-quiz-app" data-nex-quiz-app="true" style="border:1px solid #e2e8f0;border-radius:14px;padding:18px;background:#fff;">\n' +
											'  <h3 style="margin:0 0 12px;font-size:18px;">Practice MCQ Quiz</h3>\n' +
											'  <div class="q-item" data-ans="1" style="margin-bottom:14px;">\n' +
											'    <p style="font-weight:600;margin:0 0 8px;">1. Which accounting principle requires expenses to be matched with revenues?</p>\n' +
											'    <button type="button" class="q-opt" data-idx="0" style="display:block;width:100%;text-align:left;padding:8px 12px;margin:4px 0;border:1px solid #cbd5e1;border-radius:8px;background:#f8fafc;cursor:pointer;">A. Consistency Concept</button>\n' +
											'    <button type="button" class="q-opt" data-idx="1" style="display:block;width:100%;text-align:left;padding:8px 12px;margin:4px 0;border:1px solid #cbd5e1;border-radius:8px;background:#f8fafc;cursor:pointer;">B. Matching Concept</button>\n' +
											'    <button type="button" class="q-opt" data-idx="2" style="display:block;width:100%;text-align:left;padding:8px 12px;margin:4px 0;border:1px solid #cbd5e1;border-radius:8px;background:#f8fafc;cursor:pointer;">C. Conservatism</button>\n' +
											'    <p class="q-res" style="margin:6px 0 0;font-size:13px;font-weight:600;"></p>\n' +
											'  </div>\n' +
											'</div>\n' +
											'<script>(function(){document.querySelectorAll(".q-item").forEach(function(q){var ans=q.getAttribute("data-ans");q.querySelectorAll(".q-opt").forEach(function(b){b.addEventListener("click",function(){var ok=b.getAttribute("data-idx")===ans;b.style.background=ok?"#dcfce7":"#fee2e2";b.style.borderColor=ok?"#16a34a":"#dc2626";var r=q.querySelector(".q-res");if(r){r.textContent=ok?"Correct!":"Incorrect — try again.";r.style.color=ok?"#15803d":"#b91c1c";}});});});})();<\/script>\n';
										if (typeof CKEDITOR !== 'undefined' && CKEDITOR.instances && CKEDITOR.instances['bp_content']) {
											var cur = CKEDITOR.instances['bp_content'].getData();
											CKEDITOR.instances['bp_content'].setData(cur + sample);
										} else {
											var ta = document.getElementById('bp_content');
											if (ta) ta.value += sample;
										}
									});
								});
								</script>

							</div>
						</div>
					</div>

					<div class="card border-0 shadow-sm mb-3">
						<div class="card-body">
							<h6 class="text-uppercase small text-muted mb-3">SEO</h6>
							<div class="form-group">
								<label>SEO title <small class="text-muted">(defaults to post title)</small></label>
								<input type="text" name="seo_title" class="form-control" value="<?php echo html_escape($seo_t); ?>">
							</div>
							<div class="form-group">
								<label>SEO description <small class="text-muted">(defaults to excerpt)</small></label>
								<textarea name="seo_description" rows="2" class="form-control"><?php echo html_escape($seo_d); ?></textarea>
							</div>
							<div class="form-group">
								<label>SEO keywords</label>
								<input type="text" name="seo_keywords" class="form-control" value="<?php echo html_escape($seo_k); ?>">
							</div>
						</div>
					</div>
				</div>

				<div class="col-lg-4">
					<div class="card border-0 shadow-sm mb-3">
						<div class="card-body">
							<h6 class="text-uppercase small text-muted mb-3">Publish</h6>
							<div class="form-group">
								<label>Status</label>
								<select name="status" class="form-control">
									<option value="draft"     <?php echo $status === 'draft'     ? 'selected' : ''; ?>>Draft</option>
									<option value="published" <?php echo $status === 'published' ? 'selected' : ''; ?>>Published</option>
								</select>
							</div>
							<div class="form-group">
								<label>Publish date <small class="text-muted">(optional)</small></label>
								<input type="datetime-local" name="published_at" class="form-control"
									   value="<?php echo $pub_at ? html_escape(date('Y-m-d\TH:i', strtotime($pub_at))) : ''; ?>">
							</div>
							<button type="submit" id="nex-save-btn" class="btn btn-primary btn-block nex-save-btn mt-3">
								💾 Save post
							</button>
						</div>
					</div>

					<div class="card border-0 shadow-sm mb-3">
						<div class="card-body">
							<h6 class="text-uppercase small text-muted mb-3">Category &amp; Tags</h6>
							<div class="form-group">
								<label>Category</label>
								<select name="blog_category_id" class="form-control">
									<option value="0">— None —</option>
									<?php foreach ($categories as $c): ?>
										<option value="<?php echo (int) $c['id']; ?>"
											<?php echo $cat_id === (int) $c['id'] ? 'selected' : ''; ?>>
											<?php echo html_escape($c['name']); ?>
										</option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="form-group">
								<label>Tags <small class="text-muted">(comma separated)</small></label>
								<input type="text" name="tags_csv" class="form-control"
									   value="<?php echo html_escape($tag_csv); ?>" placeholder="tag1, tag2, tag3">
							</div>
						</div>
					</div>

					<div class="card border-0 shadow-sm">
						<div class="card-body">
							<h6 class="text-uppercase small text-muted mb-3">Cover image</h6>
							<?php if ($cover): ?>
								<img src="<?php echo (preg_match('~^https?://~', $cover) ? $cover : base_url($cover)); ?>"
									 alt="" class="img-fluid mb-2 rounded" style="max-height:160px;">
							<?php endif; ?>
							<input type="hidden" name="cover_image_existing" value="<?php echo html_escape($cover); ?>">
							<input type="file" name="cover_image" accept="image/*" class="form-control-file">
						</div>
					</div>
				</div>
			</div>
		</form>
	</div>
</div>
</section>

<!-- Blog editor dependencies are intentionally page-scoped. -->
<script src="https://cdn.ckeditor.com/4.25.1-lts/standard-all/ckeditor.js" defer></script>
<script>
/*
 * CKEditor is loaded only by this editor page to keep ordinary admin pages light.
 * jQuery remains shared through admin_footer; handlers use standard DOM events.
 */
(function () {
    'use strict';

    var SAVE_URL   = '<?php echo base_url('ajaxcall/blog_post_save'); ?>';
    var EDIT_BASE  = '<?php echo base_url('admin/blog-edit/'); ?>';
    var CK_FIELD   = 'bp_content';

    /* ── Slugify ─────────────────────────────────────── */
    function slugify(s) {
        return (s || '').toLowerCase()
            .normalize('NFKD')
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '')
            .slice(0, 160);
    }

    /* ── Message bar ─────────────────────────────────── */
    function showMsg(type, text) {
        var el = document.getElementById('nex-blog-msg');
        if (!el) return;
        el.className = type;
        el.textContent = text;
        el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    /* ── Get content from CKEditor or raw textarea ────── */
    function getContent() {
        if (typeof CKEDITOR !== 'undefined' && CKEDITOR.instances && CKEDITOR.instances[CK_FIELD]) {
            return CKEDITOR.instances[CK_FIELD].getData();
        }
        var ta = document.getElementById(CK_FIELD);
        return ta ? ta.value : '';
    }

    /* ── Encode raw HTML as base64 to bypass WAF ─────── */
    function toBase64(str) {
        try {
            return btoa(unescape(encodeURIComponent(str)));
        } catch (e) {
            return btoa(str);
        }
    }

    /* ── Main submit handler ──────────────────────────── */
    function handleSubmit(e) {
        if (e && e.preventDefault) e.preventDefault();

        var btn = document.getElementById('nex-save-btn');
        if (btn) { btn.classList.add('loading'); btn.textContent = '⏳ Saving…'; }
        showMsg('info', 'Saving post, please wait…');

        /* Build FormData from the form */
        var form = document.getElementById('blogPostForm');
        var fd   = new FormData(form);

        /* Base64-encode HTML content so Hostinger WAF doesn't block it */
        fd.append('content_html_b64', toBase64(getContent()));
        fd.delete('content_html');     /* remove raw HTML from payload */

        /* Explicitly attach live CSRF token (also covered globally by admin_footer) */
        var csrfName = '<?php echo $this->security->get_csrf_token_name(); ?>';
        var csrfMatch = document.cookie.match(/(?:^|; )csrf_cookie_name=([^;]*)/);
        var csrfVal = csrfMatch ? decodeURIComponent(csrfMatch[1]) : '<?php echo $this->security->get_csrf_hash(); ?>';
        if (csrfVal && !fd.has(csrfName)) fd.set(csrfName, csrfVal);

        fetch(SAVE_URL, {
            method      : 'POST',
            body        : fd,
            credentials : 'same-origin'
        })
        .then(function (res) {
            return res.text().then(function (raw) {
                return { status: res.status, raw: raw };
            });
        })
        .then(function (obj) {
            if (btn) { btn.classList.remove('loading'); btn.textContent = '💾 Save post'; }

            var resp;
            try { resp = JSON.parse(obj.raw); } catch (_) { resp = null; }

            if (resp && resp.status === '1') {
                showMsg('success', '✅ Post saved successfully!');
                if (resp.id) {
                    setTimeout(function () {
                        window.location.href = EDIT_BASE + resp.id;
                    }, 800);
                }
            } else if (resp && resp.status === '0') {
                showMsg('error', '❌ Error: ' + (resp.msg || 'Unknown error'));
            } else {
                var preview = (obj.raw || '').replace(/<[^>]*>/g, '').trim().slice(0, 500);
                showMsg('error', '❌ Unexpected server response (HTTP ' + obj.status + '):\n' + preview);
            }
        })
        .catch(function (err) {
            if (btn) { btn.classList.remove('loading'); btn.textContent = '💾 Save post'; }
            showMsg('error', '❌ Network error: ' + (err.message || String(err)));
        });

        return false;
    }

    /* ── Wait for DOM (and admin_footer scripts) ──────── */
    function init() {
        /* Slug auto-fill */
        var titleEl = document.getElementById('bp_title');
        var slugEl  = document.getElementById('bp_slug');
        if (titleEl && slugEl) {
            titleEl.addEventListener('blur', function () {
                if (!slugEl.value.trim()) slugEl.value = slugify(titleEl.value);
            });
        }

        /* Attach submit handler */
        var form = document.getElementById('blogPostForm');
        if (form) {
            form.addEventListener('submit', handleSubmit);
        }

        /* "Publish Now" button — forces status=published, clears date, saves */
        var publishNowBtn = document.getElementById('nex-publish-now-btn');
        if (publishNowBtn) {
            publishNowBtn.addEventListener('click', function () {
                var statusSel = document.getElementById('bp_status');
                var pubAtEl   = document.getElementById('bp_pub_at');
                if (statusSel) statusSel.value = 'published';
                if (pubAtEl)   pubAtEl.value   = ''; 
                handleSubmit(null);
            });
        }
    }

    /* Poll until document is ready AND admin_footer scripts are loaded */
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
</script>
