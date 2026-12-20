<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
| -------------------------------------------------------------------------
| URI ROUTING
| -------------------------------------------------------------------------
| This file lets you re-map URI requests to specific controller functions.
|
| Typically there is a one-to-one relationship between a URL string
| and its corresponding controller class/method. The segments in a
| URL normally follow this pattern:
|
|	example.com/class/method/id/
|
| In some instances, however, you may want to remap this relationship
| so that a different class/function is called than the one
| corresponding to the URL.
|
| Please see the user guide for complete details:
|
|	https://codeigniter.com/user_guide/general/routing.html
|
| -------------------------------------------------------------------------
| RESERVED ROUTES
| -------------------------------------------------------------------------
|
| There are three reserved routes:
|
|	$route['default_controller'] = 'welcome';
|
| This route indicates which controller class should be loaded if the
| URI contains no data. In the above example, the "welcome" class
| would be loaded.
|
|	$route['404_override'] = 'errors/page_missing';
|
| This route will tell the Router which controller/method to use if those
| provided in the URL cannot be matched to a valid route.
|
|	$route['translate_uri_dashes'] = FALSE;
|
| This is not exactly a route, but allows you to automatically route
| controller and method names that contain dashes. '-' isn't a valid
| class or method name character, so it requires translation.
| When you set this option to TRUE, it will replace ALL dashes in the
| controller and method URI segments.
|
| Examples:	my-controller/index	-> my_controller/index
|		my-controller/my-method	-> my_controller/my_method
*/
$route['default_controller'] = 'home/login';
$route['404_override'] = '';
$route['translate_uri_dashes'] = FALSE;

/* ------------------------------------------------------------------
 * Public storefront API (Next.js SPA â†’ app.nexedu.org/api/v1/*)
 * Subfolder controllers under application/controllers/api/v1/.
 * Map slug-style routes that don't fit CI3's default segment layout.
 * ------------------------------------------------------------------ */
/* ------------------------------------------------------------------
 * Modern student web API transition layer.
 * /api/v2 is an additive contract for the React PWA. It deliberately
 * delegates to the hardened v1 handlers until each resource is extracted,
 * preserving verified login, enrolment and payment behavior.
 * ------------------------------------------------------------------ */
$route['api/v2/auth/register'] = 'api/v1/auth/register';
$route['api/v2/auth/login']    = 'api/v1/auth/login';
$route['api/v2/auth/forgot']   = 'api/v1/auth/forgot';
$route['api/v2/auth/logout']   = 'api/v1/auth/logout';
$route['api/v2/me']            = 'api/v1/me/index';
$route['api/v2/catalog/courses']       = 'api/v1/catalog/courses';
$route['api/v2/catalog/courses/(:any)'] = 'api/v1/catalog/course/$1';
$route['api/v2/catalog/categories']    = 'api/v1/catalog/categories';

$route['api/v1/catalog/courses/(:any)']    = 'api/v1/catalog/course/$1';
$route['api/v1/blog/posts']                 = 'api/v1/blog/posts';
$route['api/v1/blog/categories']            = 'api/v1/blog/categories';
$route['api/v1/blog/tags']                  = 'api/v1/blog/tags';
$route['api/v1/blog/posts/(:any)']          = 'api/v1/blog/post/$1';
$route['api/v1/blog/categories/(:any)']     = 'api/v1/blog/category/$1';
$route['api/v1/blog/tags/(:any)']           = 'api/v1/blog/tag/$1';
$route['api/v1/library/courses']            = 'api/v1/library/courses';
$route['api/v1/library/courses/(:any)']     = 'api/v1/library/course/$1';
$route['api/v1/orders/track']               = 'api/v1/orders/track';
$route['api/v1/orders/(:any)']              = 'api/v1/orders/show/$1';
$route['api/v1/soft-copies/mine']           = 'api/v1/soft_copies/mine';
$route['api/v1/soft-copies/download/(:num)']= 'api/v1/soft_copies/download/$1';
$route['api/v1/soft-copies']                = 'api/v1/soft_copies/index';

/* Admin storefront sales */
$route['admin/sales-dashboard']   = 'admin_profile/sales_dashboard';
$route['admin/sales-orders']      = 'admin_profile/sales_orders';
$route['admin/sales-deliveries']  = 'admin_profile/sales_deliveries';
$route['admin/sales-order/(:any)']= 'admin_profile/sales_order_detail/$1';
$route['admin/sales-invoice/(:any)']= 'admin_profile/sales_order_invoice/$1';
$route['admin/sales-order-update']= 'admin_profile/update_order_status';

/* Storefront rebuild trigger (cron) */
$route['admin/storefront/trigger_rebuild'] = 'admin_profile/storefront_trigger_rebuild';

/* Migration web runner (token-protected) */
$route['admin/migrate/web_run'] = 'cli_migrate/web_run';

/* Website Builder (white-label theme manager) */
$route['admin/website-builder']  = 'admin_profile/website_builder';
$route['admin/website-enquiries'] = 'admin_profile/website_enquiries';

/* Super Profile â€” curated public link hub (also editable under Website Builder â†’ Super Profile) */
$route['admin/super-profile']    = 'admin_profile/super_profile';

/* Home Gallery (Featured + Achievements images shown on storefront home) */
$route['admin/home-gallery']     = 'admin_profile/home_gallery';

/* Zoho Payments â€” dedicated credentials page for the public storefront. */
$route['admin/zoho-payments']    = 'admin_profile/zoho_payments';

/* Storefront coupons â€” promotional discount codes. */
$route['admin/coupons']          = 'admin_profile/coupons';

/* Marketing & ad-pixel integrations (Google Ads, GA4, GTM, Meta, TikTokâ€¦). */
$route['admin/marketing']        = 'admin_profile/marketing';

/* Admin blog */
$route['admin/blog-posts']         = 'admin_profile/blog_posts';
$route['admin/blog-edit']          = 'admin_profile/blog_edit';
$route['admin/blog-edit/(:num)']   = 'admin_profile/blog_edit/$1';
$route['admin/blog-categories']    = 'admin_profile/blog_categories';
$route['admin/blog-tags']          = 'admin_profile/blog_tags';

/* Admin Free Library */
$route['admin/free-library']                 = 'admin_profile/library_courses';
$route['admin/free-library/edit']            = 'admin_profile/library_course_edit';
$route['admin/free-library/edit/(:num)']     = 'admin_profile/library_course_edit/$1';
$route['admin/soft-copy-products']           = 'admin_profile/soft_copy_products';
$route['ajaxcall/soft-copy-product-save']    = 'ajaxcall/soft_copy_product_save';
$route['api/v1/zoho/webhook']               = 'api/v1/zoho/webhook';
$route['api/v1/zoho/confirm']               = 'api/v1/zoho/confirm';
$route['api/v1/checkout/retry']             = 'api/v1/checkout/retry';
$route['api/v1/checkout/quote']             = 'api/v1/checkout/quote';
$route['api/v1/checkout/create']            = 'api/v1/checkout/create';
$route['api/v1/soft-copy-checkout/create']  = 'api/v1/checkout/soft_copy_create';
$route['api/v1/checkout/razorpay-verify']   = 'api/v1/checkout/razorpay_verify';

/* Marketing â€” auto-built product feed for Google Merchant Center / Meta Catalog. */
$route['api/v1/marketing/product-feed']           = 'api/v1/marketing/product_feed/xml';
$route['api/v1/marketing/product-feed.xml']       = 'api/v1/marketing/product_feed/xml';
$route['api/v1/marketing/product-feed.tsv']       = 'api/v1/marketing/product_feed/tsv';
$route['api/v1/marketing/product-feed.json']      = 'api/v1/marketing/product_feed/json';

/* ------------------------------------------------------------------
 * SEO + AI-discovery artefacts (sitemap.xml, robots.txt, llms.txt).
 *
 * The Next.js storefront should rewrite its own root paths to these
 * endpoints (see application/helpers/seo_helper.php for instructions),
 * so search engines and LLM crawlers see them on the public domain.
 * ------------------------------------------------------------------ */
$route['api/v1/seo/sitemap.xml']            = 'api/v1/seo/sitemap_xml';
$route['api/v1/seo/sitemap']                = 'api/v1/seo/sitemap_xml';
$route['api/v1/seo/sitemap-pages.xml']      = 'api/v1/seo/sitemap_pages';
$route['api/v1/seo/sitemap-courses.xml']    = 'api/v1/seo/sitemap_courses';
$route['api/v1/seo/sitemap-library.xml']    = 'api/v1/seo/sitemap_library';
$route['api/v1/seo/sitemap-blog.xml']       = 'api/v1/seo/sitemap_blog';
$route['api/v1/seo/robots.txt']             = 'api/v1/seo/robots_txt';
$route['api/v1/seo/llms.txt']               = 'api/v1/seo/llms_txt';
$route['api/v1/seo/llms-full.txt']          = 'api/v1/seo/llms_full_txt';
$route['api/v1/seo/courses-feed']           = 'api/v1/seo/courses_feed';
$route['api/v1/seo/meta']                   = 'api/v1/seo/meta';

/* Convenience: also serve them at the LMS root so an admin can sanity-
 * check the artefacts directly without typing the API prefix. The
 * canonical URLs the SPA exposes still come from /api/v1/seo/* via the
 * Next.js rewrite â€” these aliases just make spot-checks easier. */
$route['sitemap.xml']         = 'api/v1/seo/sitemap_xml';
$route['sitemap-pages.xml']   = 'api/v1/seo/sitemap_pages';
$route['sitemap-courses.xml'] = 'api/v1/seo/sitemap_courses';
$route['sitemap-library.xml'] = 'api/v1/seo/sitemap_library';
$route['sitemap-blog.xml']    = 'api/v1/seo/sitemap_blog';
$route['robots.txt']          = 'api/v1/seo/robots_txt';
$route['llms.txt']            = 'api/v1/seo/llms_txt';
$route['llms-full.txt']       = 'api/v1/seo/llms_full_txt';
$route['courses-feed.json']   = 'api/v1/seo/courses_feed';

/* Admin routes */
$route['admin/dashboard'] = 'admin_profile/index';
$route['admin/change-password'] = 'admin_profile/profile';
$route['admin/course-manage'] = 'admin_profile/course_manage';
/* Modern course editor (full-page, replaces the old monolithic modal). */
$route['admin/course-edit']            = 'admin_profile/course_edit';
$route['admin/course-edit/(:num)']     = 'admin_profile/course_edit/$1';
$route['admin/add-batch'] = 'admin_profile/add_batch';
$route['admin/add-batch/(:any)'] = 'admin_profile/add_batch/$1';
$route['admin/batch-manage'] = 'admin_profile/batch_manage';
$route['admin/create-batch-wizard'] = 'admin_profile/create_batch_wizard';
$route['admin/batch-cat-manage'] = 'admin_profile/batch_cat_manage';
$route['admin/batch-subcat-manage'] = 'admin_profile/batch_subcat_manage';
$route['admin/student-manage'] = 'admin_profile/student_manage';
$route['admin/add-student'] = 'admin_profile/add_student';
$route['admin/add-student/(:any)'] = 'admin_profile/add_student/$1';
$route['admin/subject-manage'] = 'admin_profile/subject_manage';
$route['admin/question-manage'] = 'admin_profile/question_manage';
$route['admin/notice-manage'] = 'admin_profile/notice_manage';
$route['admin/vacancy-manage'] = 'admin_profile/vacancy_manage';
$route['admin/video-manage'] = 'admin_profile/video_manage';
$route['admin/timezone'] = 'admin_profile/timezone';
$route['admin/teacher-manage'] = 'admin_profile/teacher_manage';
$route['admin/teacher-progress/(:any)'] = 'admin_profile/teacher_progress/$1';
$route['admin/teacher-academic-record/(:any)'] = 'admin_profile/teacher_academic_record/$1';
$route['admin/extra-classes'] = 'admin_profile/index';
$route['admin/create-paper'] = 'admin_profile/create_exam';
$route['admin/exam-manage'] = 'admin_profile/exam_manage';
$route['admin/practice-result'] = 'admin_profile/practice_result';
$route['admin/mock-result'] = 'admin_profile/mock_result';
$route['admin/test-results'] = 'admin_profile/test_results_unified';
$route['admin/test-results/(:any)'] = 'admin_profile/test_results_unified/$1';
$route['admin/view-paper/(:any)'] = 'admin_profile/view_paper/$1';
$route['admin/student-notice/(:any)'] = 'admin_profile/student_notice/$1';
$route['admin/teacher-notice/(:any)'] = 'admin_profile/teacher_notice/$1';
$route['admin/answer-sheet/(:any)/(:any)'] = 'admin_profile/answer_sheet/$1/$2';
$route['admin/facility-manage'] = 'admin_profile/facility_manage';
$route['admin/gallery-manage'] = 'admin_profile/gallery_manage';
$route['admin/site-settings'] = 'admin_profile/site_settings';
$route['admin/contact-page'] = 'admin_profile/contact_page';
// DEAD â€” facility_page() method was never implemented in Admin_profile
// $route['admin/facility-page'] = 'admin_profile/facility_page';
$route['admin/course-page'] = 'admin_profile/course_page';
$route['admin/about-page'] = 'admin_profile/about_page';
$route['admin/home-page'] = 'admin_profile/home_page';
$route['admin/manage-student-leave'] = 'admin_profile/index';
$route['admin/manage-teacher-leave'] = 'admin_profile/index';
$route['admin/student-progress/(:any)'] = 'admin_profile/student_progress/$1';
$route['admin/student-academic-record/(:any)'] = 'admin_profile/student_academic_record/$1';
$route['admin/live-class'] = 'admin_profile/live_class';
$route['admin/start-class'] = 'admin_profile/start_class';
$route['admin/end_metting/(:any)'] = 'admin_profile/end_metting/$1';
$route['end_metting/(:any)'] = 'admin_profile/end_jetsi_metting/$1';
$route['teacher-end-metting/(:any)'] = 'teacher_profile/end_jetsi_metting/$1';
$route['admin/live-class-history'] = 'admin_profile/live_class_history';

/* ── Video AJAX routes (extracted from Ajaxcall.php) ── */
$route['ajaxcall/video_edit_manger'] = 'VideoAjax/video_edit_manger';
$route['ajaxcall/video_table/(:any)'] = 'VideoAjax/video_table/$1';
$route['ajaxcall/video_table'] = 'VideoAjax/video_table';
$route['ajaxcall/add_video'] = 'VideoAjax/add_video';
$route['ajaxcall/youtube_title'] = 'VideoAjax/youtube_title';
$route['ajaxcall/reorder_videos'] = 'VideoAjax/reorder_videos';
$route['ajaxcall/student_video_progress_ping'] = 'VideoAjax/student_video_progress_ping';
$route['ajaxcall/push_notification_android_video'] = 'VideoAjax/push_notification_android_video';
$route['ajaxcall/test_add_video_notification'] = 'VideoAjax/test_add_video_notification';
$route['ajaxcall/paidPreviewVideo'] = 'VideoAjax/paidPreviewVideo';
$route['ajaxcall/freePreviewVideo'] = 'VideoAjax/freePreviewVideo';
$route['ajaxcall/send_video_notification'] = 'VideoAjax/send_video_notification';

/* ── Batch AJAX routes (extracted from Ajaxcall.php) ── */
$route['ajaxcall/get_batch_student_ids'] = 'BatchAjax/get_batch_student_ids';
$route['ajaxcall/persist_batch_course_tracking_from_post'] = 'BatchAjax/persist_batch_course_tracking_from_post';
$route['ajaxcall/resolve_batch_schedule_for_form'] = 'BatchAjax/resolve_batch_schedule_for_form';
$route['ajaxcall/batch_table/(:any)'] = 'BatchAjax/batch_table/$1';
$route['ajaxcall/batch_table'] = 'BatchAjax/batch_table';
$route['ajaxcall/addbatch'] = 'BatchAjax/addbatch';
$route['ajaxcall/batchdetails_table/(:any)'] = 'BatchAjax/batchdetails_table/$1';
$route['ajaxcall/batchdetails_table'] = 'BatchAjax/batchdetails_table';
$route['ajaxcall/getBatches'] = 'BatchAjax/getBatches';
$route['ajaxcall/change_student_batch'] = 'BatchAjax/change_student_batch';
$route['ajaxcall/resolve_batch_label'] = 'BatchAjax/resolve_batch_label';
$route['ajaxcall/batch_course_tracking_save'] = 'BatchAjax/batch_course_tracking_save';
$route['ajaxcall/batch_data'] = 'BatchAjax/batch_data';
$route['ajaxcall/batch_data_teacher'] = 'BatchAjax/batch_data_teacher';
$route['ajaxcall/batch_data_student'] = 'BatchAjax/batch_data_student';
$route['ajaxcall/single_batchdata'] = 'BatchAjax/single_batchdata';
$route['ajaxcall/my_batchcourse'] = 'BatchAjax/my_batchcourse';
$route['ajaxcall/get_batchPrice'] = 'BatchAjax/get_batchPrice';
$route['ajaxcall/get_batch_subjects'] = 'BatchAjax/get_batch_subjects';

/* ── Subject AJAX routes (extracted from Ajaxcall.php) ── */
$route['ajaxcall/ensure_general_chapter'] = 'SubjectAjax/ensure_general_chapter';
$route['ajaxcall/resolve_exam_topic_id_from_post_data'] = 'SubjectAjax/resolve_exam_topic_id_from_post_data';
$route['ajaxcall/require_exam_topic_id_or_fail'] = 'SubjectAjax/require_exam_topic_id_or_fail';
$route['ajaxcall/change_chapter_staus'] = 'SubjectAjax/change_chapter_staus';
$route['ajaxcall/subject_table/(:any)'] = 'SubjectAjax/subject_table/$1';
$route['ajaxcall/subject_table'] = 'SubjectAjax/subject_table';
$route['ajaxcall/add_subject'] = 'SubjectAjax/add_subject';
$route['ajaxcall/deleteSubjects'] = 'SubjectAjax/deleteSubjects';
$route['ajaxcall/add_chapter'] = 'SubjectAjax/add_chapter';
$route['ajaxcall/edit_chapter'] = 'SubjectAjax/edit_chapter';
$route['ajaxcall/deleteChapter'] = 'SubjectAjax/deleteChapter';
$route['ajaxcall/get_chapter'] = 'SubjectAjax/get_chapter';
$route['ajaxcall/get_chapter_tech'] = 'SubjectAjax/get_chapter_tech';
$route['ajaxcall/resolve_subject_label'] = 'SubjectAjax/resolve_subject_label';
$route['ajaxcall/test_topic_list'] = 'SubjectAjax/test_topic_list';
$route['ajaxcall/test_topic_save'] = 'SubjectAjax/test_topic_save';
$route['ajaxcall/get_subject_list'] = 'SubjectAjax/get_subject_list';
$route['ajaxcall/readMoreChapter'] = 'SubjectAjax/readMoreChapter';
$route['ajaxcall/student_notes_chapters'] = 'SubjectAjax/student_notes_chapters';
$route['ajaxcall/get_subjects'] = 'SubjectAjax/get_subjects';
$route['ajaxcall/get_teacher_subject'] = 'SubjectAjax/get_teacher_subject';
$route['ajaxcall/get_subject_chapters'] = 'SubjectAjax/get_subject_chapters';

/* â”€â”€ Live Class AJAX â€” routed to LiveClassAjax.php (extracted from Ajaxcall.php) â”€â”€ */
/* All URLs remain on ajaxcall/* so no JS, views, or mobile API changes are needed.  */
$route['ajaxcall/liveclass_table/(:any)']          = 'LiveClassAjax/liveclass_table/$1';
$route['ajaxcall/liveclasscheckstudent/(:any)']    = 'LiveClassAjax/liveclasscheckstudent/$1';
$route['ajaxcall/student_live_attendance_ping']     = 'LiveClassAjax/student_live_attendance_ping';
$route['ajaxcall/add_live_class_jetsi']             = 'LiveClassAjax/add_live_class_jetsi';
$route['ajaxcall/edit_live_class_jetsi']            = 'LiveClassAjax/edit_live_class_jetsi';
$route['ajaxcall/add_live_class_Android']           = 'LiveClassAjax/add_live_class_Android';
$route['ajaxcall/live_class_jetsi_table']           = 'LiveClassAjax/live_class_jetsi_table';
$route['ajaxcall/live_class_list_teacher']          = 'LiveClassAjax/live_class_list_teacher';
$route['ajaxcall/live_class_history_table']         = 'LiveClassAjax/live_class_history_table';
$route['ajaxcall/checkActiveLiveClass']             = 'LiveClassAjax/checkActiveLiveClass';
$route['ajaxcall/live_class_edit_common']           = 'LiveClassAjax/live_class_edit_common';
$route['ajaxcall/send_live_class_notification']     = 'LiveClassAjax/send_live_class_notification';
$route['ajaxcall/get_jetsi_live_class_id']          = 'LiveClassAjax/get_jetsi_live_class_id';
$route['ajaxcall/live_class_heartbeat']             = 'LiveClassAjax/live_class_heartbeat';
$route['ajaxcall/get_jitsi_class_status']           = 'LiveClassAjax/get_jitsi_class_status';
$route['ajaxcall/force_end_jitsi_class']            = 'LiveClassAjax/force_end_jitsi_class';
$route['ajaxcall/set_jitsi_student_camera_policy']  = 'LiveClassAjax/set_jitsi_student_camera_policy';
/* â”€â”€ End Live Class AJAX routes â”€â”€ */
$route['admin/student-attendance/(:any)'] = 'admin_profile/index';
$route['admin/student-attendance-extra-class/(:any)'] = 'admin_profile/index';

$route['admin/certificate'] = 'admin_profile/certificate';
$route['admin/privacy-policy'] = 'admin_profile/privacy_policy';
$route['admin/terms-conditions'] = 'admin_profile/terms_conditions';
$route['admin/view-certificate'] = 'admin_profile/view_certificate';
$route['admin/view-certificate/(:any)/(:any)'] = 'admin_profile/view_certificate/$1/$2';
$route['admin/doubts-class/(:any)'] = 'admin_profile/index';
$route['admin/doubts-ask/(:any)'] = 'admin_profile/index';
$route['admin/payment-history'] = 'admin_profile/payment_history';
$route['admin/payments']         = 'admin_profile/zoho_payments';
$route['admin/payment-settings'] = 'admin_profile/payment_settings';
$route['admin/language-settings'] = 'admin_profile/language_settings';
$route['admin/email-settings'] = 'admin_profile/email_settings';
$route['admin/welcome-email'] = 'admin_profile/welcome_email_settings';
$route['admin/firebase-settings'] = 'admin_profile/firebase_settings';
$route['admin/default-batch-settings'] = 'admin_profile/default_batch_settings';
$route['admin/default-batch-settings/save'] = 'admin_profile/save_default_batch_settings';
$route['admin/default-batch-settings/backfill'] = 'admin_profile/backfill_default_batch';
$route['admin/blog-manage'] = 'admin_profile/blog_manage';
$route['admin/blog-reply/(:any)'] = 'admin_profile/blog_reply/$1';
$route['admin/add-question'] = 'admin_profile/add_question';
$route['admin/add-question/(:any)'] = 'admin_profile/add_question/$1';
$route['admin/doubts-classes'] = 'admin_profile/index';
$route['admin/manage-revanue'] = 'admin_profile/manage_revanue';
//new
$route['admin/book-manage'] = 'admin_profile/book_manage';
$route['admin/notes-manage'] = 'admin_profile/notes_manage';
$route['admin/library-manage'] = 'admin_profile/library_manage';
$route['admin/book-request'] = 'admin_profile/book_request';
$route['admin/file-view/(:any)/(:any)'] = 'admin_profile/file_view/$1/$2';
$route['admin/old-paper'] = 'admin_profile/index';
$route['admin/student-manage-certificate'] = 'admin_profile/manage_certificate';
$route['admin/student-manage-certificate/(:any)'] = 'admin_profile/manage_certificate/$1';
$route['admin/view-certificate-sample'] = 'admin_profile/view_certificate_demo';
$route['admin/manage-admin'] = 'admin_profile/manage_admin';
$route['admin/institute-details'] = 'admin_profile/institure_details';
$route['edit_paper_manage/(:any)'] = 'admin_profile/edit_paper_manage/$1';
$route['admin/device-setting'] = 'admin_profile/device_settings';
$route['admin/device-lock'] = 'admin_profile/device_lock';
$route['admin/device-manage'] = 'admin_profile/device_manage';


/* Teacher routes: only the new live-class dashboard (Teacher_dashboard + dashboard_new).
   Profile + Jitsi start/end stay on Teacher_profile. All other legacy menu URLs open the new dashboard. */
$route['teacher'] = 'teacher_dashboard/index';
$route['teacher/index'] = 'teacher_dashboard/index';
$route['teacher/dashboard'] = 'teacher_dashboard/index';
$route['teacher/live-class'] = 'teacher_dashboard/index';

$route['teacher/profile'] = 'teacher_profile/profile';
$route['teacher/start_live_class'] = 'teacher_profile/JetsiMeeting';
$route['teacher/start-class'] = 'teacher_profile/JetsiMeeting';
$route['teacher/end_metting/(:any)'] = 'teacher_profile/end_metting/$1';

$route['teacher/add-question'] = 'teacher_dashboard/index';
$route['teacher/add-question/(:any)'] = 'teacher_dashboard/index';
$route['teacher/video-manage'] = 'teacher_dashboard/index';
$route['teacher/question-manage'] = 'teacher_dashboard/index';
$route['teacher/exam-manage'] = 'teacher_dashboard/index';
$route['teacher/view-paper/(:any)'] = 'teacher_dashboard/index';
$route['teacher/practice-result'] = 'teacher_dashboard/index';
$route['teacher/mock-result'] = 'teacher_dashboard/index';
$route['teacher/test-results'] = 'teacher_dashboard/index';
$route['teacher/test-results/(:any)'] = 'teacher_dashboard/index';
$route['teacher/extra-classes'] = 'teacher_dashboard/index';
$route['teacher/homework-manage'] = 'homework_controller/manage';
$route['teacher/homework-manage/(:any)'] = 'homework_controller/manage';
$route['teacher/notification'] = 'teacher_dashboard/index';
$route['teacher/notice'] = 'teacher_dashboard/index';
$route['teacher/progress'] = 'teacher_dashboard/index';
$route['teacher/academic-record'] = 'teacher_dashboard/index';
$route['teacher/student-details/(:any)'] = 'teacher_dashboard/index';
$route['teacher/student-details'] = 'teacher_dashboard/index';
$route['teacher/student-notice/(:any)'] = 'teacher_dashboard/index';
$route['teacher/answer-sheet/(:any)/(:any)'] = 'teacher_dashboard/index';
$route['teacher/apply-leave'] = 'teacher_dashboard/index';
$route['teacher/student-progress/(:any)'] = 'teacher_dashboard/index';
$route['teacher/student-academic-record/(:any)'] = 'teacher_dashboard/index';
$route['teacher/create-exam'] = 'teacher_dashboard/index';
$route['teacher/student-attendance/(:any)'] = 'teacher_dashboard/index';
$route['teacher/student-attendance-extra-class/(:any)'] = 'teacher_dashboard/index';
$route['teacher/doubts-class'] = 'teacher_dashboard/index';
$route['teacher/doubts-ask/(:any)'] = 'teacher_dashboard/index';
$route['teacher/book-manage'] = 'teacher_dashboard/index';
$route['teacher/notes-manage'] = 'teacher_dashboard/index';
$route['teacher/file-view/(:any)/(:any)'] = 'teacher_dashboard/index';
$route['teacher/old-paper'] = 'teacher_dashboard/index';
$route['teacher/manage-student-leave'] = 'teacher_dashboard/index';

/* Student routes */
$route['student/dashboard'] = 'student_profile/index';
$route['student/profile'] = 'student_profile/profile';
$route['student/my-purchases'] = 'student_profile/my_purchases';
$route['plan-expired'] = 'student_profile/plan_expired';
$route['student/homework'] = 'homework_controller/student_view';
$route['student/video-lecture'] = 'student_profile/video_lecture';
$route['student/video-play-grant'] = 'video_view/grant';
$route['student/study-materials-json'] = 'student_profile/study_materials_json';
$route['gdrive_material/(:any)'] = 'google_drive_video/stream_material/$1';
$route['student/vacancy'] = 'student_profile/vacancy';
$route['student/extra-classes'] = 'student_profile/index';
$route['student/notice'] = 'student_profile/notice';
$route['student/notification'] = 'student_profile/notification';
$route['student/practice-paper/(:num)'] = 'student_profile/practice_paper/$1';
$route['student/practice-paper'] = 'student_profile/practice_paper';
$route['student/mock-paper/(:num)'] = 'student_profile/mock_paper/$1';
$route['student/mock-paper'] = 'student_profile/mock_paper';
$route['student/practice-result'] = 'student_profile/practice_result';
$route['student/mock-result'] = 'student_profile/mock_result';
$route['student/answer-sheet/(:any)/(:any)/(:any)'] = 'student_profile/answer_sheet/$1/$2/$3';
$route['student/apply-leave'] = 'student_profile/index';
$route['student/view-progress'] = 'student_profile/view_progress';
$route['student/academic-record'] = 'student_profile/academic_record';
$route['student/start-class/(:any)'] = 'student_profile/start_class/$1';
$route['student/attendance'] = 'student_profile/index';
$route['student/certificate'] = 'student_profile/certificate';
$route['student/doubts-ask'] = 'student_profile/index';
$route['student/get_live_classes_json'] = 'student_profile/get_live_classes_json';
$route['student/subjective-test/(:any)'] = 'student_profile/subjective_test/$1';


//new
$route['student/book'] = 'student_profile/book';
$route['student/notes'] = 'student_profile/notes';
$route['student/book-request'] = 'student_profile/book_request';
$route['student/file-view/(:any)/(:any)'] = 'student_profile/file_view/$1/$2';
$route['student/courses-data/(:any)'] = 'student_profile/courses_data/$1';
$route['student/my-course'] = 'student_profile/my_course';
$route['student/my_course'] = 'student_profile/my_course';
$route['student/select-course/(:any)'] = 'student_profile/select_course/$1';
$route['student/old-paper'] = 'student_profile/index';
// DEAD â€” dashboard_student() not in Student_profile; redirect to dashboard
$route['student/dashboard-student'] = 'student_profile/index';
$route['student/syllabus/(:any)'] = 'student_profile/all_syllabus/$1';
$route['student/select-dashboard'] = 'student_profile/select_dashboard';
$route['student/student-certificate/(:any)'] = 'student_profile/certificate_view/$1';


/* Course checkout return (payment gateways); React/catalog uses api/public-courses */
$route['zoho-course-return'] = 'front_ajax/zoho_course_return';
$route['zoho-widget-success'] = 'front_ajax/zoho_widget_success';
$route['api/public-courses'] = 'public_courses/index';

/* â”€â”€ Student Progress Report â”€â”€ */
$route['admin/progress-report']        = 'admin_profile/progress_report';
$route['admin/progress-report/(:num)'] = 'admin_profile/progress_report/$1';

/* â”€â”€ MCQ V2 Admin routes â”€â”€ */
$route['admin/mcq']                       = 'mcq_admin/index';
$route['admin/mcq/builder/(:num)']        = 'mcq_admin/builder/$1';
$route['admin/mcq/analytics/(:num)']      = 'mcq_admin/analytics/$1';
$route['admin/mcq/csv_template/(:num)']   = 'mcq_admin/csv_template/$1';
$route['admin/mcq/csv_template']          = 'mcq_admin/csv_template';

/* Optional, disabled-by-default lecture view restrictions. */
$route['admin/video-view-policy']              = 'video_view_admin/index';
$route['admin/video-view-policy/save']         = 'video_view_admin/policy_save';
$route['admin/video-view-policy/students']     = 'video_view_admin/students';
$route['admin/video-view-policy/student-save'] = 'video_view_admin/student_policy_save';
$route['admin/video-view-policy/reset']        = 'video_view_admin/reset';

/* Per-institute Google Drive private lecture storage settings & OAuth flow. */
$route['admin/google-drive-settings']            = 'google_drive_admin/index';
$route['admin/google-drive-settings/save']       = 'google_drive_admin/save';
$route['admin/google-drive-settings/connect']    = 'google_drive_admin/connect';
$route['admin/google-drive-settings/callback']   = 'google_drive_admin/callback';
$route['admin/google-drive-settings/test']       = 'google_drive_admin/test_connection';
$route['admin/google-drive-settings/disconnect'] = 'google_drive_admin/disconnect';

/* Google Drive resumable direct chunked lecture upload & signed range stream. */
$route['admin/gdrive-video/init-upload'] = 'google_drive_video/init_upload';
$route['admin/gdrive-video/verify-file'] = 'google_drive_video/verify_file';
$route['gdrive_stream/play/(:any)']      = 'google_drive_video/stream/$1';

/* Unified Batch -> Subject -> Topic Homework Manager & Student Homework routes. */
$route['admin/homework-manage']      = 'homework_controller/manage';
$route['homework_ajax/list']         = 'homework_controller/list_ajax';
$route['homework_ajax/save']         = 'homework_controller/save_ajax';
$route['homework_ajax/status']       = 'homework_controller/status_ajax';
$route['homework_ajax/delete']       = 'homework_controller/delete_ajax';
$route['homework_ajax/student_feed'] = 'homework_controller/student_feed';
$route['homework/file/(:num)']       = 'homework_controller/attachment/$1';

/* â”€â”€ MCQ V2 AJAX endpoints â”€â”€ */
$route['mcq_ajax/topics_list']       = 'mcq_ajax/topics_list';
$route['mcq_ajax/topic_save']        = 'mcq_ajax/topic_save';
$route['mcq_ajax/test_save']         = 'mcq_ajax/test_save';
$route['mcq_ajax/test_list']         = 'mcq_ajax/test_list';
$route['mcq_ajax/test_delete']       = 'mcq_ajax/test_delete';
$route['mcq_ajax/test_toggle_status']= 'mcq_ajax/test_toggle_status';
$route['mcq_ajax/sections_save']     = 'mcq_ajax/sections_save';
$route['mcq_ajax/question_save']     = 'mcq_ajax/question_save';
$route['mcq_ajax/question_delete']   = 'mcq_ajax/question_delete';
$route['mcq_ajax/questions_list']    = 'mcq_ajax/questions_list';
$route['mcq_ajax/question_import']   = 'mcq_ajax/question_import';
$route['mcq_ajax/analytics']         = 'mcq_ajax/analytics';
$route['mcq_ajax/student_tests']     = 'mcq_ajax/student_tests';
$route['mcq_ajax/start_test']        = 'mcq_ajax/start_test';
$route['mcq_ajax/exam_data']         = 'mcq_ajax/exam_data';
$route['mcq_ajax/save_answer']       = 'mcq_ajax/save_answer';
$route['mcq_ajax/toggle_flag']       = 'mcq_ajax/toggle_flag';
$route['mcq_ajax/log_violation']     = 'mcq_ajax/log_violation';
$route['mcq_ajax/submit_test']       = 'mcq_ajax/submit_test';
$route['mcq_ajax/result']            = 'mcq_ajax/result';

/* â”€â”€ MCQ V2 Student routes â”€â”€ */
$route['student/mcq']                = 'mcq_student/index';
$route['student/mcq/take/(:num)']    = 'mcq_student/take/$1';
$route['student/mcq/result/(:num)']  = 'mcq_student/result/$1';

/* â”€â”€ Progress tracker â€” Android â”€â”€ */
$route['Home/get_video_progress_batch'] = 'api/android/Home/get_video_progress_batch';
$route['Home/student_video_progress_ping'] = 'api/android/Home/student_video_progress_ping';
$route['Home/get_course_progress'] = 'api/android/Home/get_course_progress';
$route['Home/video_play_grant'] = 'api/android/Home/video_play_grant';

/* â”€â”€ MCQ V2 â€” Android (Home controller) student endpoints â”€â”€ */
$route['Home/mcq_tests']         = 'api/android/Home/mcq_tests';
$route['Home/mcq_start_test']    = 'api/android/Home/mcq_start_test';
$route['Home/mcq_exam_data']     = 'api/android/Home/mcq_exam_data';
$route['Home/mcq_save_answer']   = 'api/android/Home/mcq_save_answer';
$route['Home/mcq_toggle_flag']   = 'api/android/Home/mcq_toggle_flag';
$route['Home/mcq_log_violation'] = 'api/android/Home/mcq_log_violation';
$route['Home/mcq_submit_test']   = 'api/android/Home/mcq_submit_test';
$route['Home/mcq_result']        = 'api/android/Home/mcq_result';
$route['Home/mcq_leaderboard']   = 'api/android/Home/mcq_leaderboard';
$route['Home/mark_attendance']   = 'api/android/Home/mark_attendance';

/* â”€â”€ Live Class & Zoom â€” Android routes â”€â”€ */
$route['Home/checkActiveLiveClassJetsi']      = 'api/android/Home/checkActiveLiveClassJetsi';
$route['Home/checkActiveLiveClass']           = 'api/android/Home/checkActiveLiveClass';
$route['Home/getActiveLiveClassesAllBatches'] = 'api/android/Home/getActiveLiveClassesAllBatches';
$route['Home/getLiveClassData']               = 'api/android/Home/getLiveClassData';
$route['Home/zoom_mobile_join_ticket']        = 'api/android/Home/zoom_mobile_join_ticket';
$route['Home/zoom_signature']                 = 'api/android/Home/zoom_signature';
$route['Home/zoom_video_sdk_token']           = 'api/android/Home/zoom_video_sdk_token';

/* Front End Routes */
$route['login'] = 'home/login';
$route['register'] = 'home/register';
$route['forgot-password'] = 'home/forgot_password';
$route['courses-offered'] = 'home/courses';
$route['courses-details/(:any)'] = 'home/courses_details/$1';
$route['course-details/(:any)'] = 'home/courses_details/$1';
$route['courses/details/(:any)'] = 'home/courses_details/$1';
$route['course/details/(:any)'] = 'home/courses_details/$1';
$route['course/(:any)'] = 'home/courses_details/$1';
$route['courses/(:any)'] = 'home/courses_details/$1';
$route['free-books/(:any)'] = 'home/courses_details/$1';
$route['enroll-now/(:any)'] = 'home/enroll_now/$1';
$route['buy-now/(:any)'] = 'home/paypal_form/$1';
$route['blog'] = 'home/blog';
$route['blog/(:any)'] = 'home/blog/$1';
$route['facilities'] = 'home/facilities';
$route['gallery'] = 'home/gallery';
$route['video-gallery'] = 'home/video_gallery';
$route['contact-us'] = 'home/contact';
$route['privacy-policy'] = 'home/privacypolicy';
$route['privacyandpolicy'] = 'home/privacyandpolicy';
$route['term-condition'] = 'home/termscondition';

$route['themes-option'] = 'home/themes_option';


$route['jetsi-meeting'] = 'admin_profile/JetsiMeeting';
$route['teacher-jetsi-meeting'] = 'teacher_profile/JetsiMeeting';
$route['class-start/(:any)'] = 'student_profile/JetsiMeeting/$1';

/* ── In-App Notifications & Teacher Batch Doubts APIs ── */
$route['Home/mark_notifications_read'] = 'api/android/Home/mark_notifications_read';
$route['home/mark_notifications_read'] = 'api/android/Home/mark_notifications_read';
$route['Home/teacher_login']           = 'api/android/Home/teacher_login';
$route['Home/teacher_get_doubts']      = 'api/android/Home/teacher_get_doubts';
$route['Home/teacher_reply_doubt']     = 'api/android/Home/teacher_reply_doubt';
$route['Teacher/login']                = 'api/android/Home/teacher_login';
$route['Teacher/get_doubts']           = 'api/android/Home/teacher_get_doubts';
$route['Teacher/reply_doubt']          = 'api/android/Home/teacher_reply_doubt';
$route['api/android/Teacher/login']       = 'api/android/Home/teacher_login';
$route['api/android/Teacher/get_doubts']  = 'api/android/Home/teacher_get_doubts';
$route['api/android/Teacher/reply_doubt'] = 'api/android/Home/teacher_reply_doubt';
$route['api/android/teacher/login']       = 'api/android/Home/teacher_login';
$route['api/android/teacher/get_doubts']  = 'api/android/Home/teacher_get_doubts';
$route['api/android/teacher/reply_doubt'] = 'api/android/Home/teacher_reply_doubt';

/* Inventory companion app (admin-only device tokens). */
$route['api/v1/inventory/auth/login']                   = 'api/v1/inventory/login';
$route['api/v1/inventory/auth/logout']                  = 'api/v1/inventory/logout';
$route['api/v1/inventory/bootstrap']                    = 'api/v1/inventory/bootstrap';
$route['api/v1/inventory/items']                        = 'api/v1/inventory/items';
$route['api/v1/inventory/items/save']                   = 'api/v1/inventory/item_save';
$route['api/v1/inventory/items/(:num)/adjust']          = 'api/v1/inventory/item_adjust/$1';
$route['api/v1/inventory/items/(:num)/archive']         = 'api/v1/inventory/item_archive/$1';
$route['api/v1/inventory/pickups']                      = 'api/v1/inventory/pickups';
$route['api/v1/inventory/pickups/(:num)/complete']      = 'api/v1/inventory/pickup_complete/$1';
$route['api/v1/inventory/deliveries']                   = 'api/v1/inventory/deliveries';
$route['api/v1/inventory/deliveries/(:num)/dispatch']   = 'api/v1/inventory/delivery_dispatch/$1';
$route['api/v1/inventory/deliveries/bulk-dispatch']     = 'api/v1/inventory/delivery_bulk_dispatch';
$route['api/v1/inventory/orders/(:num)']                = 'api/v1/inventory/order/$1';
