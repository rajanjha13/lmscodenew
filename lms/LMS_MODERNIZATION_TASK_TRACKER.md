# Nex Edu LMS — Modernization Task Tracker

**Created:** 12 September 2026  
**Scope:** Nex Edu staging first, then reusable for every LMS client.  
**Rule:** No task reaches production until its staging acceptance checks and rollback steps are recorded.

## Product decisions

| Decision | Direction |
| --- | --- |
| Backend language | Keep PHP. It is suitable for this LMS and avoids a disruptive rewrite. Modernize incrementally behind existing routes. |
| Framework | Keep CodeIgniter 3 as a compatibility shell short-term; do not attempt a full CI4/Laravel rewrite while Android, payments, notifications, and staff workflows depend on current behavior. |
| PHP runtime | PHP 7.4 is end-of-life. Create a separate compatibility container first; update CI 3.1.11 to 3.1.13, test PHP 8.2 compatibility, then prove PHP 8.3/8.4 only after deprecation and dependency checks pass. |
| API strategy | Keep Android and v1 URLs/responses stable. Build true v2 services beside them; v2 must not merely copy/paste v1 controller logic. |
| UI strategy | Improve the existing student/admin panels module-by-module. Do not launch a disconnected replacement dashboard. |
| Storefront strategy | One white-label codebase supports **standard LMS** and **commerce** modes via Website Builder settings. No hard-coded Nex Edu branding in shared code. |
| Mobile scope | Android compatibility is mandatory. iOS is explicitly out of scope for now. |

## Current verified baseline

- Separate `test.nexedu.org` container/database/uploads exist; production is not used for modernization tests.
- Test smoke suite currently checks login, readiness, SEO endpoints, catalog/library/blog APIs, feeds, and storefront contract: **11 passed, 0 failed**.
- The original staging baseline was PHP 7.4.33 and CodeIgniter 3.1.11. The active test container is now `nexedu-staging-lms-php82`; PHP 8.2 lint and public smoke checks pass, but authenticated/mobile compatibility remains an open gate. Recheck exact framework/runtime versions before closing D1–D3.
- API v1 already has JSON envelopes, bearer-token support, pagination helpers, CORS policy, and public catalog/checkout/feed endpoints. `/api/v2` currently delegates to v1 handlers, so it is a compatibility alias—not yet a complete modern API layer.
- Course-cover replacement registry is proven in staging: active replacement, recoverable old file, seven-day pending-delete state, no physical cleanup enabled.

## Non-breaking rules for every task

1. Preserve existing Android endpoints, HTTP status codes, JSON fields, and deep links until an app-version migration is complete.
2. Keep the current working notification path intact. Video/notes notifications must stay batch-targeted; teacher live-class notifications stay teacher-panel initiated; general notices remain **All students**.
3. Run database schema changes only through numbered, CLI/deploy migrations—not visitor requests.
4. Do not delete files immediately after replacement. Recovery first, logged cleanup later.
5. Every release requires: staging backup, syntax check, smoke/API checks, a real notification/device test where relevant, and a rollback file or image.
6. New code must be white-label: institute name, logo, colors, URLs, provider keys, email, payment, and notification settings come from configuration.

## Work board

Status legend: `DONE` verified in staging · `ACTIVE` currently being built · `READY` designed and unblocked · `BLOCKED` needs a dependency or user decision · `LATER` intentionally deferred.

### A. Safety, observability, and release discipline

| ID | Status | Task | Acceptance / rollback gate |
| --- | --- | --- | --- |
| A1 | DONE | Maintain isolated test LMS, cloned database, uploads, cache, sessions, and logs. | Production remains untouched during test work. |
| A2 | ACTIVE | Expand smoke checks into login, registration, demo/free batch enrollment, password reset, payment callback, video, notes, live class, notification, and Android API contracts. Public staging smoke is 10/10 and the unauthenticated API compatibility suite is 5/5; authenticated/device fixtures remain. | Every changed module has an automated or recorded manual check. |
| A3 | ACTIVE | A safe public readiness endpoint now checks application, database, schema, runtime storage, and uploads without exposing versions, paths, credentials, or data. Request IDs, disk alerts, and slow-query monitoring remain. | No credentials, tokens, student documents, or payment data in logs. |
| A4 | READY | Create per-release changelog, backup reference, acceptance evidence, and rollback command. | Production promotion is reversible without manual file surgery. |

### B. Media lifecycle and server storage

| ID | Status | Task | Acceptance / rollback gate |
| --- | --- | --- | --- |
| B1 | DONE | Media asset registry and read-only report in staging. | No existing files altered; smoke suite passed. |
| B2 | DONE | Track and replace course-cover images after a successful course save. | Real unpublished-course replacement verified; old file recoverable. |
| B3 | DONE | Reconcile pre-registry files already in recovery storage, dry-run first. | One exact staging match was corrected in registry metadata; no deletion; smoke suite passed. |
| B4 | ACTIVE | Extend registry pattern to gallery, teacher/profile, library, blog, notes, PDFs, and video uploads—one module at a time. Course covers, Free Library covers, and gallery images are verified in staging. Teacher/student profile saves now register the replacement, retain an unshared previous image for seven-day recovery, and discard a new upload when its database save fails. Large video files remain deliberately deferred for background checksum design. | Real authenticated teacher and student replacement/restore tests must pass before this module is closed. |
| B5 | READY | Add restore action, audit log, and a daily **dry-run** cleanup report. | Shows candidate count/bytes, deletes nothing. |
| B6 | READY | Enable worker deletion only for unreferenced `pending_delete` records after seven days; preserve backups separately. | Two successful dry runs and restore test before enablement. |

### C. Security, identity, and secrets

| ID | Status | Task | Acceptance / rollback gate |
| --- | --- | --- | --- |
| C1 | ACTIVE | Firebase Admin credentials are now managed from the existing admin page, validated, atomically stored in a per-institute directory outside the web root, and never displayed. The retired plaintext server key is blank. Continue moving the remaining payment, email, database, and integration secrets to the same per-client model. | No secret committed or shown in UI/logs. |
| C2 | ACTIVE | Migration 009 and a shared server-side login throttle are active in staging. API v1/v2, existing web login, and legacy Android login now share the five-attempt/15-minute backoff without changing their response shapes. Controlled API and Android sixth-attempt blocks passed and test rows were removed. Legacy iOS, registration, reset/OTP, uploads, payments, and public API limits remain. | Legitimate student/admin flows still pass. |
| C3 | READY | Centralize authorization for batches, videos, notes, PDFs, results, payments, and admin/teacher actions. | Attempted cross-batch/cross-student access is denied. |
| C4 | READY | Stage security headers, exact CORS origins, secure cookie behavior, CSP reporting mode, and upload MIME/content validation. | Android, admin AJAX, storefront, payment and embeds all pass. |

### D. PHP, CodeIgniter, and dependency modernization

| ID | Status | Task | Acceptance / rollback gate |
| --- | --- | --- | --- |
| D1 | READY | Upgrade CodeIgniter core from 3.1.11 to 3.1.13 in a disposable test image. | Full app/API smoke passes; custom system overrides diff reviewed. |
| D2 | DONE | Build a PHP 8.2 compatibility container with the current extensions and ionCube requirement; run syntax/deprecation scan. The staging route is running PHP 8.2.33 with `unless-stopped` recovery and passed a controlled restart. | No fatal errors; known warnings tracked by file/owner. |
| D3 | ACTIVE | Fix app/vendor compatibility findings without changing route contracts. Public and unauthenticated API checks pass on PHP 8.2; authenticated critical workflows remain open. | Login, payments, uploads, notifications, live class, PDFs, Android contract tests pass. |
| D4 | BLOCKED | Prove PHP 8.3/8.4 target in a separate image. CI3 may require compatibility patches; select target only after tests. | No unresolved deprecations/fatals; rollback remains PHP 7.4 image. |
| D5 | LATER | Migrate framework gradually using a strangler approach (new bounded modules/services), not a one-time rewrite. | Feature parity and traffic cutover evidence per module. |

### E. API modernization and performance

| ID | Status | Task | Acceptance / rollback gate |
| --- | --- | --- | --- |
| E1 | ACTIVE | Freeze an OpenAPI/contract inventory for Android legacy, public v1, checkout, live-class, and notifications. | Fixtures prove unchanged field names/types/statuses. |
| E2 | READY | Remove schema-healing work from ordinary API requests; run it only through migrations/releases. | API response behaviour unchanged; lower request overhead. |
| E3 | READY | Build real `/api/v2` services: versioned envelope, validation, pagination/filtering, request ID, idempotent writes, explicit authorization. | v1 and Android remain intact; v2 has contract tests. |
| E4 | READY | Add Redis-backed cache/session/rate-limit/job primitives after staging soak. | Graceful fallback and cache invalidation tests. |
| E5 | READY | Capture slow queries, add only measured indexes, fix N+1 query paths, cache public catalog/feed reads. | Measured response-time improvement without stale enrollment/access data. |

### F. Backend structure and reliability

| ID | Status | Task | Acceptance / rollback gate |
| --- | --- | --- | --- |
| F1 | ACTIVE | Firebase HTTP v1 is the only staging push provider. The existing Firebase Settings page now accepts each institute's Firebase Admin service-account JSON and shows only safe metadata. `NotificationService` and a compatibility adapter preserve installed-app/controller contracts; legacy OneSignal and server-key network calls are absent from active staging PHP. A real credential and one-device delivery tests remain. | One real-device batch-video/notes test; no duplicate sends. |
| F2 | READY | Extract `BatchAccessService` and `VideoContentService` behind existing controller methods. | Student sees only own batch content; teacher/admin workflows match baseline. |
| F3 | READY | Extract `PaymentVerificationService`, preserve provider callbacks and server-side signature validation. | Sandbox and real controlled payment verification. |
| F4 | READY | Extract `InstituteSettingsService` for branding, storefront mode, integrations, and white-label configuration. | Nex Edu and standard/non-commerce client modes render correctly. |
| F5 | READY | Add clear code comments, service boundaries, module assets, and test notes for every touched area. | No new "god controller" work added. |

### G. Student product improvements

| ID | Status | Task | Acceptance / rollback gate |
| --- | --- | --- | --- |
| G1 | ACTIVE | Keep current dashboard; improve hierarchy with active batch, continue learning, progress, and recent content. | Existing links and batch checks retained. |
| G2 | READY | Add reliable loading, empty, error, offline/low-data, and pagination states for long video/notes lists. | No initial full-list data load; mobile and desktop pass. |
| G3 | READY | Harden content viewing: authorized video/PDF URLs, batch-aware access, secure YouTube embed controls. | No direct file exposure; existing playback works. |
| G4 | READY | Add notification inbox/history layered over existing push path, not a second delivery system. | Push is delivered once and history is visible. |
| G5 | READY | Improve accessibility: keyboard focus, contrast, touch targets, responsive layouts, reduced motion. | Tested at desktop/tablet/mobile widths. |

### H. Admin, teacher, and operations UX

| ID | Status | Task | Acceptance / rollback gate |
| --- | --- | --- | --- |
| H1 | ACTIVE | Continue dashboard/admin UI modernization in place, retaining roles/navigation/forms. | No separate disconnected dashboard. |
| H2 | READY | Video/notes manager: one batch selection model, recipient preview/count, retry-safe publish, delivery audit. | Notification arrives once to selected batch only. |
| H3 | IN PROGRESS | Course editor: draft/publish state, client-side pre-validation, upload/replacement preview, autosave only after server-safe design. Product taxonomy and delivery controls are now simplified in staging. | No accidental publish or lost data. |
| H4 | READY | Batch/student/teacher management: searchable multi-select, enrollment counts, permission map. | Existing records/permissions unchanged. |
| H5 | READY | Notice Manager: remain simple **All students**, clearer UI and delivery history, no role-specific complexity. | Works without Android update. |
| H6 | READY | Operational panels: media cleanup, feed/sitemap refresh, imports, failed notifications, background work status. | Read-only first; actions audit logged. |

### I. Storefront, SEO, and white-label clients

| ID | Status | Task | Acceptance / rollback gate |
| --- | --- | --- | --- |
| I1 | DONE | Website Builder supports commerce and standard LMS storefront modes in staging contract. | Existing Nex Edu commerce settings stay compatible. |
| I2 | DONE (STAGING) | The separate React storefront source is restored, supports a `/home` base path, consumes live Website Builder/API settings, and is deployed only on `test.nexedu.org/home`. The retired PHP marketing templates were removed from staging; auth, payments, admin, student and API routes remain in the LMS. | Standard-client capability hiding still needs a second-client acceptance pass before production promotion. |
| I3 | READY | Keep course/category share URLs, sitemaps, Google SEO output and Meta product feed behavior tested. | Canonical URLs/feed validation pass. |
| I4 | READY | Remove remaining hard-coded institute branding from shared templates, emails, exports, app config and assets. | Two-client visual/configuration test passes. |

### J. Multi-client platform operations

| ID | Status | Task | Acceptance / rollback gate |
| --- | --- | --- | --- |
| J1 | READY | Create an institute provisioning template: container, DB/user, uploads, cache, sessions, logs, backups, domains, TLS, health checks. | New client can be provisioned without copying Nex Edu secrets/data. |
| J2 | READY | Apply resource limits, restart policy, log rotation, backup retention, disk alerts, and release history per client. | One client cannot exhaust another's storage/resources. |
| J3 | READY | Create client onboarding/offboarding and incident/restore runbooks. | Restore drill succeeds on a disposable client. |

### K. Optional video view restrictions (Android and browser)

Detailed design and security boundary: [VIDEO_VIEW_RESTRICTION_IMPLEMENTATION_PLAN.md](VIDEO_VIEW_RESTRICTION_IMPLEMENTATION_PLAN.md).

| ID | Status | Task | Acceptance / rollback gate |
| --- | --- | --- | --- |
| K1 | DONE | Inventory current video URL exposure: Android and browser lists contain playable URLs before playback. | Existing response paths identified; a counter alone is explicitly rejected as unenforceable. |
| K2 | IN PROGRESS | Staging migration 007 added per-batch policy, per-student/batch/video usage, and append-only audit tables; all are empty and disabled. Next: transactional grant service and concurrency tests. | Unlimited clients unchanged; concurrent starts and retries consume at most one view. |
| K3 | READY | Put browser playback behind one authenticated server grant, then add admin policy and scoped student reset UI. | Unassigned/cross-batch/exhausted users receive no playable URL; reset affects only the chosen student and batch. |
| K4 | READY | Add a small Android views-remaining display and play-grant call for limited lectures only; preserve production login/list/player/fullscreen/notification behaviour and unlimited-course legacy contract. | Student sees remaining/total in the app; real Android device and laptop use the same server count; older app handling is explicit. |
| K5 | DONE | Owner chose best-effort YouTube limits; one view is a new playback session, with reopening within 30 minutes of its start treated as a resume. | Do not advertise loophole-free enforcement while unlisted source URLs remain shareable. |

## Execution order

### Staging checkpoint — 3 October 2026

- Soft Copy Products in staging now accept a pasted HTTPS delivery URL instead of a PDF upload. Schema migration 006 adds a nullable external URL while retaining legacy private-PDF records and their download path. Paid entitlement checks and the existing My Purchases email link remain unchanged; only authorized download requests redirect to the stored URL. PHP 8.2 lint and the public smoke suite (10/10) passed; schema is version 6 with zero existing products. A controlled paid-order/email and authenticated admin-form test is still required before production promotion. Production was not changed.
- Video-limit migration 007 is live in Nex Edu **test only**: policy, usage, and audit tables exist and contain zero rows. No limits are active. PHP lint and the public smoke suite (10/10) passed after migration; the staging controller rollback copy is `application/controllers/Media_maintenance.php.rollback-20261003-video-views`. The temporary deployment candidate was removed. The Android source in this workspace does not send the student ID/session token required by the current staging video-list endpoint, so Android API compatibility and real-device verification are required before policy enablement. Local Android source has HTTP body, FCM-token, and playable-video-URL logging removed; `:app:compileDebugJavaWithJavac --offline` passed (Java 8/deprecation warnings only). This is not a released APK.
- Owner confirmed that the working production Android flow must not be changed for unlimited courses, and limited lectures need a visible remaining-views count in the app. A request to restore the earlier local logging was rejected by safety review because it would re-expose student/session data and playable URLs. The local privacy edits remain unreleased; production APK remains unchanged. No further Android source changes were made at this checkpoint.
- A new read-only staging contract script checks that the public PDF catalogue exposes no source URL, an anonymous purchase library request is denied, and a missing entitlement cannot download. All three checks passed.
- Staging rollback copies for this change are alongside the five replaced PHP files and `Media_maintenance.php`, all suffixed `.rollback-20261003-soft-copy-link`. The additive schema column intentionally remains during code rollback.
- Strengthened the staging smoke suite so JSON/content checks require HTTP 200 and valid JSON; all 10 public checks passed after deployment.
- Authenticated API and legacy Android contract scripts now verify TLS certificates; API logout also checks that the old token is rejected. These two suites still require a disposable student account and were not run in this checkpoint.
- Added best-effort media registry linking for newly saved teacher and student profile images in the staging `Ajaxcall.php` only. PHP 8.2 lint, file checksum comparison, public smoke suite (10/10), and teacher-manager list load passed. A real upload/replacement/restore test is still required before B4 is marked DONE or this code is considered for production.
- Staging rollback copies: `application/controllers/Ajaxcall.php.rollback-20261003-profile-media` and `scripts/{smoke-test,api-auth-contract,legacy-android-contract}.sh.rollback-20261003`. Production remains unchanged.

### Staging checkpoint — 1 November 2026

- Restored the teacher/student profile-image lifecycle hooks onto the current staging controller without replacing the newer product gallery, YouTube, checkout, or Android compatibility work. The earlier local controller was rejected during diff review because it was behind staging.
- A valid pre-change controller copy and compressed `nexedu_staging` database dump were created under `/data/backups/nexedu-staging/20261101-profile-media/`.
- New profile uploads are registered only after a successful row save. Replaced, unshared images move to `uploads/_retired/{teachers|students}/` and remain linked to their replacement with a seven-day recovery window. A newly uploaded image is removed if the database write fails.
- PHP 8.2 lint passed in the staging runtime. Public smoke passed 11/11 and the unauthenticated legacy/modern API contract suite passed 5/5. The authenticated Android suite was not run because disposable test credentials were not present.
- B4 remains **ACTIVE** until a real authenticated teacher replacement and student self-profile replacement are performed and the old image is restored from recovery. Production was not changed.

### Staging checkpoint — 25 October 2026

- Restored `test.nexedu.org` to the isolated PHP 8.2.33 staging container and set its restart policy to `unless-stopped`. A controlled container restart recovered automatically; the login route returned HTTP 200 on the second three-second probe.
- Blocked public access to hidden/deployment files. `/.git/config`, `/.env`, and the retired `/modern/` prototype return 404. Public smoke remains 10/10 and the unauthenticated API compatibility suite is 5/5.
- Replaced active staging OneSignal and retired Firebase server-key delivery code with a Firebase Cloud Messaging HTTP v1 service. Historical class/route/field names remain only as compatibility boundaries for installed Android versions; active staging PHP contains no OneSignal API URL or legacy FCM endpoint/key.
- Firebase delivery is intentionally fail-safe until a Firebase Admin service-account JSON for project `nexedu-classes` is mounted outside the web root. No credential is committed or stored in the site tree. Real-device direct/batch/all-student notification tests remain required.
- Additive migration 008 created `notification_devices` and `notification_deliveries` for multi-device registration, token revocation, safe delivery audit, and per-device idempotency. The old Android `player_id` request name remains compatible, but FCM tokens are stored only in the provider-neutral registry; active staging code no longer depends on a `students.onesignal_player_id` column. A transaction/rollback registry test passed and retained no test row.
- A root-only disposable staging student now supports repeatable authenticated checks without using a real student. Web API authentication passed 5/5, the legacy Android login/content suite passed 3/3, and an authenticated `update_player_id` test inserted exactly one registry row before deleting that exact test token. With credentials intentionally absent, a send test returned the expected `firebase_auth_failed` result and did not fall back to OneSignal.
- `/health` now returns HTTP 200 only when the staging application, database, schema, cache, and uploads are ready. The automated public smoke suite includes it and now passes 11/11. Correct staging runtime cache ownership was restored so OAuth cache files can be created safely.
- A second controlled PHP 8.2 container restart recovered readiness on the next three-second probe. After restart, the public suite passed 11/11, authenticated API passed 5/5, and legacy Android passed 3/3.
- Firebase activation and rollback instructions are committed at `docs/STAGING_FIREBASE_ACTIVATION.md`; commit `a922d4b`. Live delivery still requires the Firebase Admin service-account JSON and a real staging Android device.
- The existing Firebase Settings page was retained and upgraded in place: authenticated administrators can rotate a validated service-account JSON per institute without a rebuild. Credentials are mode-`0600` outside the web root; only safe metadata is stored in the database, and the retired plaintext server key was erased after a full staging database backup. Commit `d85f827`; public smoke 11/11, public API 5/5, authenticated API 5/5, and legacy Android 3/3 passed.
- Security migration 009 formalized login-throttle storage and removed request-time DDL from API authentication. The shared service stores only SHA-256 keys, preserves the existing five-attempt/15-minute behavior, and returned HTTP 429 on the sixth controlled failure. Commit `1bf20c9`; all public/API/Android regression suites passed. Rollback files are under `/data/restored-source/backups/nexedu-staging/login-throttle-20261026` and the pre-schema-9 database backup is `/data/restored-source/backups/nexedu-staging/nexedu_staging-pre-schema9-20261026.sql.gz`.
- The same shared throttle now protects the existing web and legacy Android login flows while preserving their installed-client JSON contracts. A controlled Android sixth-attempt block passed; public smoke 11/11, public API 5/5, authenticated API 5/5, and legacy Android 3/3 passed afterward. Commit `edc0309`; file rollback is under `/data/restored-source/backups/nexedu-staging/login-throttle-web-android-20261026`.
- Schema 010 makes paid PDF products reuse the exact active course category/sub-category taxonomy while preserving the legacy category text for compatibility. The public PDF catalogue now returns the shared category IDs and names. PHP lint, public smoke 11/11, public API 5/5, authenticated API 5/5, legacy Android 3/3, paid-PDF 3/3, and the new read-only delivery quote test passed. The staging change is recorded in commit `d177451`; its initial delivery simplification was superseded by the item-level workflow in the next checkpoint. The pre-change database backup is `/data/restored-source/backups/nexedu-staging/nexedu_staging-pre-catalog-taxonomy-20261026.sql.gz`. Production, client systems, Android, and iOS were not changed.
- Delivery pricing was refined after checkout review: the institute-wide charge is no longer used by checkout. A base physical product or a physical add-on now owns its home-delivery fee; self pickup is always ₹0. The course editor can mark the base price as including a physical item and choose pickup/home availability, or add a guided PDF/Hard Copy preset that automatically creates a dependent pickup/home-delivery choice. The legacy web checkout and modern cart API use the same item-level rules, require an address only for home delivery, and prevent mirrored legacy fields from double charging. Transactional direct-product and optional-add-on pricing tests roll back their data and pass alongside all existing suites. Staging commit: `520e418`. Production, client systems, Android, and iOS were not changed.
- Staging commits: `f585dbe` (remove retired prototype), `a52433a` (protect hidden files), `77d9405` (FCM HTTP v1 cutover), `dca33d9` (Firebase device registry), `77b1802` (registry-only token storage), and `f082def` (readiness health check). Firebase rollback files are under `/data/restored-source/backups/nexedu-staging/firebase-cutover-20261025` and `/data/restored-source/backups/nexedu-staging/firebase-devices-20261026`. The verified schema-8 database backup is `/data/restored-source/backups/nexedu-staging/nexedu_staging-schema8-20261026.sql.gz`. Production and client systems were not changed.

### Staging checkpoint — 29 October 2026

- Restored the separate React storefront source at `D:\LMS Code\nexedu public site\frontend`, removed its obsolete post-build LMS/backend copy step, added base-path support, and generated a clean 1,526-page static export against the live staging API.
- Deployed the verified export at `https://test.nexedu.org/home/`. Home, courses, cart, checkout, account, order tracking and hashed assets return HTTP 200. Staging remains `noindex`; security and cache headers are active.
- Added an admin-managed Team/Teachers/Founders block to the existing Website Builder and public settings API. Profiles support role, bio, image and HTTPS social links, with bounded input validation and safe replacement of builder-owned images. The React home page refreshes this block from the API without requiring a content rebuild.
- Removed the retired PHP marketing templates from staging and added HTTPS redirects from legacy public URLs to their React equivalents. PHP login, registration, password reset, admin/student authentication redirects, Store checkout shell and API controllers were retained.
- PHP 8.2 lint passed for all four modified backend files, Apache configuration syntax passed, the Team payload is present in `/api/v1/site/settings`, and the staging repository is clean at commit `92dbccf`. Production, client systems, Android and iOS were not changed.
- Improved the staging storefront without changing its established design: brand-aware button text contrast, a wider laptop blog/MCQ layout, explicit blog quiz runtime loading, desktop recommendation controls and native swipe/snap cards on phones. Website Builder team saves now include CSRF protection and clearer validation. The 1,531-page React export compiled and type-checked successfully; public smoke passed 11/11 and public API contracts passed 5/5. Staging commit: `3c46eba`.
- Added the same no-rebuild Google Reviews workflow used by the non-ecommerce storefronts. Website Builder now accepts a Featurable Widget ID, a Google Maps reviews link, and three optional curated reviews. The React home page prefers live Featurable reviews, safely falls back to server-cached Places reviews, and falls back again to the Maps link instead of hiding the section. Manual reviews render independently. PHP lint passed, public smoke passed 11/11, and public API contracts passed 5/5. Staging commit: `2dbc460`. Production, client systems, Android and iOS were not changed.
- Removed client-content static generation from the reusable storefront. The export now builds 34 application/template pages instead of 1,531 institute-specific pages; blog posts, tags/categories, course details and free-library details are resolved from the current client API at runtime. Clean content URLs use tenant-aware SEO templates, and `sitemap.xml` is generated from live API data with a five-minute cache and no tag/category page explosion. Existing generated content directories were removed from staging with a complete rollback copy at `/data/restored-source/backups/nexedu-staging/home-before-runtime-pages-20261029`. PHP lint, clean URL checks, HTTPS canonical/sitemap checks, public smoke 11/11 and public API 5/5 passed. Staging commit: `78c1bf2`. Production and client systems were not changed.
- Fixed the clean list-route rewrite regression that made `/home/courses/` treat `index.html` as a missing course slug. The storefront now places admin-managed 16:9 image/YouTube banners directly below the hero, exposes the existing student/class media collection as a responsive Gallery, and keeps all teacher profiles in one horizontal swipe row. The existing Home Gallery admin accepts a banner image or a validated YouTube URL and continues to publish at runtime without rebuilding. A dedicated `npm run build:staging` command now enforces the `/home` base path, test API and test canonical URL; this prevents CSS/JavaScript from being emitted at the domain root. The export remains 34 pages; the rendered page was visually checked, its CSS and JavaScript returned HTTP 200 with correct MIME types, and PHP lint, public smoke 11/11 and public API 5/5 passed. Rollbacks: `/data/restored-source/backups/nexedu-staging/home-before-media-sections-20261030` and `/data/restored-source/backups/nexedu-staging/home-broken-root-assets-20261030`. Staging commits: `a49dac6`, `a0ba47a`. Production and client systems were not changed.

1. **Finish B3–B6 and A2** — storage safety plus module/API contracts.
   In parallel, complete K2 only with its feature flag off; K3–K4 require the
   source-policy decision in K5 and a controlled Android release.
2. **Complete C1–C4 and D1–D3** — secrets/security plus PHP compatibility proof.
3. **Build E1–E5 and F1–F4** — API/services/performance while old routes remain stable.
4. **Deliver H2/H3/G1/G2** — the highest-value teacher, admin, and student workflow improvements.
5. **Complete I2–I4/J1–J3** — universal white-label storefront and multi-client operations.
6. **Only then decide D4/D5** — PHP 8.3/8.4 production target and long-term framework migration based on test evidence.

## “Do not proceed” gates

- Do not activate a physical media cleanup worker before two dry-runs and a restore test.
- Do not change notification code without a selected-batch, one-device delivery check.
- Do not change a legacy Android API route/field without a contract fixture and app release path.
- Do not promote a PHP upgrade until all critical workflows pass on the new runtime image.
- Do not put a new client on a shared database, uploads directory, cache, logs, or secrets.
