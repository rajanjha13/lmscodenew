# LMS Architecture Overview

## Request Flow

```mermaid
flowchart LR
    Web["Web Portal (Admin / Teacher / Student)"] --> CI["CodeIgniter 3 Router"]
    SF["Storefront (Next.js / React)"] --> V1["/api/v1/* (Api_v1_Controller)"]
    Apps["Android / iOS / Laptop Apps"] --> Mob["/api/android/* & /api/ios/*"]
    CI --> Ctrl["Controllers + Helpers"]
    V1 --> Ctrl
    Mob --> Ctrl
    Ctrl --> DB["MySQL (Db_model)"]
    Ctrl --> R2["Cloudflare R2 / Google Drive / Local Uploads"]
```

## Authentication Model

| Surface | Mechanism | Source |
| :--- | :--- | :--- |
| **Web Admin (`role=1`)** | CI3 DB session (`ci_sessions`) | `Admin_profile.php` |
| **Web Teacher (`role=3`)** | CI3 DB session (`ci_sessions`) | `Teacher_profile.php` |
| **Web Student (`role=2`)** | CI3 DB session (`ci_sessions`) | `Student_profile.php` |
| **Mobile / Laptop Student** | `student_id` + SHA-256 `token_hash` (per-device in `devices` table) | `Device_model.php`, `api/android/Home.php` |
| **Mobile Teacher** | Email + `nex_password_matches()` (auto-upgrades legacy MD5) + CSPRNG token | `api/android/Home.php::teacher_login()` |
| **Storefront Authenticated** | Bearer/session token via `Api_v1_Controller` | `api/v1/Auth.php`, `api/v1/Me.php` |

## Important Database Tables

- `users` — Admins (`role=1`) and Teachers (`role=3`).
- `students` — Student accounts (`token_hash`, `app_version`, `login_status`, `status`).
- `devices` — Active student device sessions (`student_id`, `device_id`, `token_hash`).
- `batches`, `subjects`, `chapters`, `batch_subjects` — Curriculum hierarchy.
- `sudent_batchs` — Multi-batch enrollments.
- `video_lectures`, `book_pdf`, `notes_pdf`, `old_paper_pdf`, `homeworks` — Learning content (legacy `batch` column stores scalar ID, CSV, or JSON array).
- `general_settings` — Key-value store (`key_text` / `velue_text`), including all `wb_*` Website Builder settings and `library_bcom_seeded`.
- `library_courses`, `library_sections`, `library_resources` — Free E-Library content.
- `api_login_throttles` — Rate limiting table for login attempts.
- `course_media`, `courses`, `order_items`, `website_enquiries` — Storefront catalog & enquiries.

## Schema Upgrades

Always apply additive schema updates via `database/upgrade_schema.sql` (idempotent `CREATE TABLE IF NOT EXISTS` + column check procedure). Never drop production tables/columns automatically during HTTP requests.

## Deployment

- Built from `lms/Dockerfile` (`webdevops/php-apache:7.4`, with `lms/.dockerignore` excluding `.git`, `database/`, `sql/`, and backup files).
- Auto-deployed via Coolify webhooks on push to `main` for each client repository.
