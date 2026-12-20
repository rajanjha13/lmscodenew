# AGENTS.md — LMS Backend (CodeIgniter 3)

Quick-reference map for AI coding agents working inside `lms/`. See [`ARCHITECTURE.md`](ARCHITECTURE.md) for deeper data flow and database conventions.

## Key Directories

- `application/config/` — `routes.php`, `config.php`, `database.php`, `autoload.php`.
- `application/controllers/` — Web portals & AJAX handlers:
  - `Admin_profile.php`, `Teacher_profile.php`, `Student_profile.php` — Role-specific dashboards.
  - `Ajaxcall.php` — Legacy monolithic AJAX controller (15K+ lines); newer AJAX methods are split into `BatchAjax.php`, `SubjectAjax.php`, `VideoAjax.php`, `LiveClassAjax.php`, `Mcq_ajax.php`.
  - `Front_ajax.php` — Public & settings AJAX endpoints (always guard admin mutations with `role === 1`).
  - `api/v1/` — Storefront REST API (`Site.php`, `Catalog.php`, `Cart.php`, `Checkout.php`, `Orders.php`, `Library.php`, `Blog.php`, `Auth.php`, `Me.php`, `Seo.php`). Extends `application/core/Api_v1_Controller.php`.
  - `api/android/` — Android & Laptop app API (`Home.php`, `Exam.php`, `Teacher.php`). Base route: `/api/android/home/<method>`.
  - `api/ios/` — iOS app API (`Home.php`, `Exam.php`). Base route: `/api/ios/home/<method>`.
  - `Cli_migrate.php`, `Media_maintenance.php`, `Session_maintenance.php`, `Storage_maintenance.php`, `Video_view_migrate.php` — CLI maintenance controllers (must remain `is_cli_request()` guarded).
  - `Google_drive_admin.php`, `Google_drive_video.php` — Google Drive OAuth & encrypted range streaming.
- `application/models/` — `Db_model.php` (shared query wrapper), `Device_model.php` (multi-device token auth), `Mcq_model.php`, etc.
- `application/helpers/` — `website_builder_helper.php`, `library_helper.php`, `nex_password_helper.php`, `storefront_v2_helper.php`, `seo_helper.php`, `course_progress_helper.php`.
- `application/views/` — `admin/`, `teacher/`, `student/`, `common/`, `frontend/`.
- `database/` — `schema.sql`, `upgrade_schema.sql` (idempotent additive upgrade script), `auto_init.php`.

## Critical Helper Functions

- `nex_hash_password($plain)` / `nex_password_matches($plain, $stored)` / `nex_upgrade_password_after_login(...)` (`application/helpers/nex_password_helper.php`)
- `wb_get($key, $default)` / `wb_field_groups()` / `wb_grouped_fields()` (`application/helpers/website_builder_helper.php`)
- `library_ensure_schema($CI)` (`application/helpers/library_helper.php`) — guarded by `general_settings.library_bcom_seeded` so deleted courses never re-seed.
- `$this->db_model->custom_slect_query($sql, $binds)` (`application/models/Db_model.php`) — supports bound parameters and returns `array()` safely on DB errors.

## Environment Variables

- `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME` — MySQL connection (`application/config/database.php`)
- `APP_BASE_URL` — Public LMS base URL (`application/config/config.php`)
- `APP_ENCRYPTION_KEY` — CI3 encryption key (`application/config/config.php`)
- `SMTP_HOST`, `SMTP_USER`, `SMTP_PASS`, `SMTP_PORT`, `SMTP_CRYPTO`, `SMTP_FROM` — Mobile API SMTP (`SendMailSmtp()`), falls back to `general_settings`
- `GOOGLE_API_KEY` — Optional YouTube API key for `encCode`, falls back to `general_settings.google_api_key`
- `ONESIGNAL_APP_ID` — OneSignal push app ID
- `WEBSITE_COMMERCE_UNLOCK_HASH` — Optional bcrypt hash for unlocking commerce mode in Website Builder

## Legacy Typo Glossary (Do NOT Rename Without Full Migration)

These spellings are wired across live databases, web views, and mobile apps:

| Actual Name | Meaning |
| :--- | :--- |
| `sudent_batchs` | Table mapping students to enrolled batches |
| `velue_text` | Value column in `general_settings` (`key_text` / `velue_text`) |
| `custom_slect_query()` | Raw SQL helper in `Db_model.php` (now accepts `$binds`) |
| `mock_sheduled_date` | Column on `exams` table for mock test scheduled date |
| `negetive` | Negative marking field |
| `brewers_check` | Legacy browser/device check field |
