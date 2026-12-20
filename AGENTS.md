# AGENTS.md — Multi-Client White-Label LMS Repository Guide

This repository (`rajanjha13/lmscodenew`) is the **master template** for a white-label education platform powering multiple live client institutes.

## 1. Repository Layout

```text
/
├── lms/                         # CodeIgniter 3 backend (Admin, Teacher, Student web portals + REST APIs)
├── storefront-ecommerce/        # Next.js public storefront (e-commerce mode)
├── storefront-non-ecommerce/    # React/Vite public storefront (institute/non-ecommerce mode)
├── laptop-app/                  # Electron Windows desktop student app (Store .appx / NSIS .exe)
├── android-app/                 # Android student app
├── docker-compose.coolify.yml   # Coolify deployment config
└── DEPLOYMENT_GUIDE.md
```

## 2. Multi-Client Sync Map

When changing shared code (LMS, storefront, laptop app), sync to every client repo:

| Client | Local Repo Path | GitHub Remote | Laptop App Working Dir |
| :--- | :--- | :--- | :--- |
| **Master Template** | `D:\News LMS\lmscodenew-repo` | `rajanjha13/lmscodenew` | — |
| **NEX EDU** | `D:\News LMS\NEX Edu Prod\nexedu-prod-repo` *(no `laptop-app/`)* | `rajanjha13/nexedu-prod` | `D:\News LMS\NEX Edu Prod\Laptop App` |
| **CMA Guru** | `D:\News LMS\cmaguru-repo` | `rajanjha13/cmaguru` | `D:\CMAGuruClasses App\CMAGuru_Laptop_App` |
| **NVS Classes** | `D:\NVS Classes\nvsclasses-repo` | `rajanjha13/nvsclasses` | `D:\NVS Classes\NVS_Laptop_App` |

> **Never overwrite** client-specific `config.js`, `package.json` (`appId`, `productName`, `version`), `Assets/` branding icons, or Firebase/OneSignal credentials when syncing.

## 3. Core Subsystems

- **LMS Backend:** See [`lms/AGENTS.md`](lms/AGENTS.md) and [`lms/ARCHITECTURE.md`](lms/ARCHITECTURE.md).
- **Live Storefront Config Contract:**
  - Admin edits **Website Builder** (`lms/application/helpers/website_builder_helper.php`, `lms/application/views/admin/website_builder/index.php`).
  - Values are stored in `general_settings` under `wb_*` keys.
  - Served live via `GET /api/v1/site/settings` (`lms/application/controllers/api/v1/Site.php`).
  - Both storefronts refresh `site/settings` client-side (`fetchSiteSettingsLive()`) so brand, colors, reviews, and **Pages** (About, Contact, Privacy, Terms, Refund) update without rebuilding.
- **Laptop App (`laptop-app/`):**
  - `main.js` — Electron main process, `setContentProtection`, local `127.0.0.1` HTTP server, offline encrypted vault, IPC bridges.
  - `app.js` / `app.html` — Student UI, login + Forgot Password (`home/reset_password`), Plyr video player (YouTube + encrypted offline `<video>`), split-screen PDF viewer.
  - `package.json` — Keep `build.files: ["Assets/**/*"]` (capital `A`, case-sensitive in `electron-builder`) and always write UTF-8 **without BOM**.
  - Production Store builds **must** keep `ALLOW_SCREENSHOT_FOR_TESTING: false` in `config.js`.
  - Build commands: `npm run build` and `npm run build:msix`.

## 4. Non-Negotiable Rules for AI Agents

1. **Never hardcode secrets** (AWS IAM keys, SMTP passwords, Google API keys, payment secrets). Use `getenv()` or `general_settings`.
2. **Never trust `HTTP_X_REQUESTED_WITH` as authentication.** Always enforce explicit session role checks (e.g., `(int) $this->session->userdata('role') === 1`).
3. **Never interpolate user input into SQL.** Always use `$this->db->query($sql, $binds)` or Query Builder + `(int)` casts.
4. **Never commit backup files** (`*.orig*`, `*.before_*`, `.DS_Store`, scratch scripts). Rely on Git history.
5. **Keep backward compatibility** for live Android, iOS, and Laptop apps — do not rename existing JSON keys (e.g., `videoLecture`, `studentData`, `status: 'true'/'false'`) without versioning.
6. **Before pushing PHP edits**, run `php -l` if available (or verify braces, quotes, and helper names carefully when PHP CLI is absent).
