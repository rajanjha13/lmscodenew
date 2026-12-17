# Complete Deployment & White-Label Guide (AI-Friendly)

This repository is a self-contained, multi-client LMS platform with **Backend LMS**, **two Storefronts** (Ecommerce & Non-Ecommerce), **Android Student App**, and **Windows Laptop Student App**.

---

## 1. Repository Map (For Humans & AI Agents)

| Folder | Stack | Purpose | Entry / Build File |
| :--- | :--- | :--- | :--- |
| `lms/` | PHP 7.4 (CodeIgniter 3) + Apache | Core LMS, Admin/Teacher/Student Portals, APIs, LiveKit Classroom | `lms/Dockerfile`, `lms/database/schema.sql`, `lms/database/auto_init.php` |
| `storefront-ecommerce/` | Next.js (React + TypeScript) | Full ecommerce storefront (cart, Razorpay/Zoho checkout, courses, blog) | `storefront-ecommerce/Dockerfile`, `package.json` |
| `storefront-non-ecommerce/` | Vite + React | Lightweight informational/lead-gen institute website | `storefront-non-ecommerce/package.json` |
| `android-app/` | Android (Java / Gradle) | Student Android APK / Play Store AAB with LiveKit HD | `android-app/app/build.gradle`, `AppConsts.java` |
| `laptop-app/` | Electron (Windows Desktop) | Protected Windows Student App (`.exe` / `.msix`) | `laptop-app/config.js`, `laptop-app/package.json` |

---

## 2. Environment Variables Reference (`lms/`)

| Variable | Required | Default | Description |
| :--- | :--- | :--- | :--- |
| `DB_HOST` | Yes | `localhost` | MySQL hostname (`mysql` in Docker Compose) |
| `DB_NAME` | Yes | `lms_db` | MySQL database name |
| `DB_USER` | Yes | `root` | MySQL username |
| `DB_PASS` | Yes | `""` | MySQL password |
| `REDIS_HOST` | Recommended | `""` | Redis hostname. If set, CodeIgniter uses Redis for sessions + cache; if empty, falls back to MySQL `ci_sessions`. |
| `REDIS_PORT` | No | `6379` | Redis port |
| `REDIS_PASSWORD` | No | `""` | Redis password |
| `LIVEKIT_WS_URL` | Yes (Live Class) | `wss://live.classbackupapp.in` | LiveKit WebSocket URL |
| `LIVEKIT_API_KEY` | Yes (Live Class) | `""` | LiveKit API Key |
| `LIVEKIT_API_SECRET` | Yes (Live Class) | `""` | LiveKit API Secret (must be >= 16 chars) |
| `TWILIO_SID` | Optional | `""` | Twilio Account SID for SMS OTP |
| `TWILIO_TOKEN` | Optional | `""` | Twilio Auth Token |

### Zero-Touch Database Auto-Initialization
- `lms/application/config/database.php` loads `lms/database/auto_init.php`.
- On the **first HTTP request**, if the `students` table does not exist in `DB_NAME`, it automatically executes `lms/database/schema.sql` and creates a temp lockfile so subsequent requests have zero overhead.

---

## 3. Option A: Deploy on Coolify (Recommended — Fastest)

### Method 1: 1-Click Stack (`docker-compose.coolify.yml`)
1. In Coolify, click **+ New Resource → Docker Compose** (from your GitHub repo `rajanjha13/lmscodenew`).
2. Set **Docker Compose Location** to `/docker-compose.coolify.yml`.
3. Set your environment variables (`DB_PASS`, `REDIS_PASSWORD`, `LIVEKIT_WS_URL`, `LIVEKIT_API_KEY`, `LIVEKIT_API_SECRET`).
4. Assign your LMS domain (e.g. `https://app.clientdomain.com`) to the `lms` service (port `80`).
5. Click **Deploy**. MySQL, Redis, OPcache, `phpredis`, `/app/uploads` persistent volume, and all database tables are created automatically.

### Method 2: Separate Resources in Coolify
1. Add **MySQL 8.0** and **Redis 7** in the Coolify project.
2. Add **Application** from GitHub with **Base Directory** `/lms` and **Build Pack** `Dockerfile`.
3. Add a **Persistent Storage** volume mounted at `/app/uploads` (prevents uploaded course images/PDFs from being wiped on redeploy).
4. Set the `DB_*`, `REDIS_*`, and `LIVEKIT_*` environment variables and **Deploy**.

### Deploying the Storefront on Coolify
- **Ecommerce (`storefront-ecommerce/`):** Add Application with Base Directory `/storefront-ecommerce`, Build Pack `Dockerfile`, set `NEXT_PUBLIC_API_URL=https://app.clientdomain.com`, and attach your root domain (`https://clientdomain.com` + `https://www.clientdomain.com`).
- **Non-Ecommerce (`storefront-non-ecommerce/`):** Add Application with Base Directory `/storefront-non-ecommerce`, Build Pack `Nixpacks` (or `Static`), `npm run build`, publish dir `dist`.

---

## 4. Option B: Deploy on cPanel / Shared Hosting

1. **Upload `lms/`:** Zip the contents of `lms/` and extract into `public_html/` (or a subdomain folder like `app.clientdomain.com/`).
2. **PHP Version & Extensions:** In cPanel → **Select PHP Version**, choose **PHP 7.4** (or 8.0/8.1), and enable: `mysqli`, `pdo_mysql`, `curl`, `gd`, `mbstring`, `zip`, `json`, `opcache`, and `redis` (optional).
3. **Database:**
   - Create a MySQL Database & User in **cPanel → MySQL Databases** and grant **All Privileges**.
   - Either import `lms/database/schema.sql` via **phpMyAdmin**, or set `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` in `.htaccess` (`SetEnv DB_HOST localhost`, etc.) or directly in `application/config/database.php` for auto-init.
4. **URL Rewriting (`.htaccess`):** Ensure `lms/.htaccess` is present (hidden files visible in File Manager) so routes like `/login`, `/teacher/live-class`, and `/api/...` work without `index.php`.
5. **Permissions:** Ensure `uploads/` and `application/cache/` are writable (`755`).
6. **Storefront (if static/Vite):** Run `npm install && npm run build` locally inside `storefront-non-ecommerce/` and upload the `dist/` contents to `public_html/`.

---

## 5. Option C: Deploy on a Raw Ubuntu VPS (Nginx/Apache + PHP + MySQL + Redis)

```bash
# 1. Install PHP 7.4 (via ondrej/php PPA), Apache, MySQL, Redis, Certbot
sudo apt update && sudo apt install -y software-properties-common git unzip curl
sudo add-apt-repository -y ppa:ondrej/php
sudo apt update && sudo apt install -y apache2 mysql-server redis-server \
  php7.4 libapache2-mod-php7.4 php7.4-mysql php7.4-curl php7.4-gd \
  php7.4-mbstring php7.4-xml php7.4-zip php7.4-redis certbot python3-certbot-apache

# 2. Clone repo & set document root
sudo git clone https://github.com/rajanjha13/lmscodenew.git /var/www/lmscodenew
sudo chown -R www-data:www-data /var/www/lmscodenew/lms
sudo a2enmod rewrite headers expires

# 3. Create MySQL DB & user
sudo mysql -e "CREATE DATABASE lms_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'lms_user'@'localhost' IDENTIFIED BY 'STRONG_PASS';
GRANT ALL PRIVILEGES ON lms_db.* TO 'lms_user'@'localhost'; FLUSH PRIVILEGES;"

# 4. Configure Apache VirtualHost (/etc/apache2/sites-available/lms.conf)
# Set DocumentRoot /var/www/lmscodenew/lms, AllowOverride All, and SetEnv for DB_*, REDIS_*, LIVEKIT_*
sudo a2ensite lms.conf && sudo systemctl reload apache2
sudo certbot --apache -d app.clientdomain.com
```

---

## 6. Option D: Deploy on Cloud Providers (AWS, DigitalOcean, GCP)

- **AWS Elastic Beanstalk / EC2 / Lightsail:**
  - Compute: Ubuntu EC2/Lightsail (or ECS using `lms/Dockerfile`).
  - Database: **AWS RDS (MySQL 8.0)** → set `DB_HOST` to the RDS endpoint.
  - Cache/Sessions: **AWS ElastiCache (Redis)** → set `REDIS_HOST` to the ElastiCache endpoint.
  - Media Storage: Attach an EBS volume (or EFS for multi-instance) at `/app/uploads`.
  - SSL & CDN: Terminate HTTPS at **AWS ALB** or **CloudFront** (forward `Host`, `X-Forwarded-Proto`, and `Authorization` headers).
- **DigitalOcean / GCP:**
  - Use **Managed MySQL** + **Managed Redis**, deploy `lms/Dockerfile` on App Platform / Cloud Run (with persistent storage or GCS/Spaces for `/app/uploads`).

---

## 7. LiveKit Server Setup (Self-Hosted HD Live Classes)
- Ports required on the LiveKit VPS: `443/tcp` (WSS), `7881/tcp` (WebRTC TCP), `7882/udp` (WebRTC UDP mux).
- Set `LIVEKIT_WS_URL`, `LIVEKIT_API_KEY`, and `LIVEKIT_API_SECRET` in `lms` environment variables (or configure them in **Admin → Live Class Settings**).
- Teacher moderation (**Mute All**, **Block Unmute**, **Block Chat**, **Remove Student**) uses LiveKit `RoomService` Twirp API (`nexedu_livekit_room_service`) and works across Web, Android, and iOS.

---

## 8. White-Labeling Mobile & Desktop Apps

- **Android App (`android-app/`):**
  1. Update `MAIN_URl` in `android-app/app/src/main/java/com/nexedu/classes/AppConsts.java`.
  2. Update `app_name`, WhatsApp support numbers, and social links in `app/src/main/res/values/strings.xml`.
  3. Update `applicationId` in `app/build.gradle` and replace `app/google-services.json`.
  4. Build: `./gradlew.bat assembleDebug` (APK) or `./gradlew.bat bundleRelease` (Play Store AAB).
- **Windows Laptop App (`laptop-app/`):**
  1. Update `BASE_URL`, `STUDENT_LOGIN_URL`, `ALLOWED_HOSTS`, `APP_TITLE`, and brand colors in `laptop-app/config.js`.
  2. Replace icons in `laptop-app/assets/` and metadata in `laptop-app/package.json`.
  3. Build: `npm run build` (NSIS `.exe`) or `npm run build:msix` (Microsoft Store `.msix`).

---

## 9. AI-Agent Autonomous Verification Checklist
When an AI coding agent deploys this repository, verify in order:
1. `GET https://<lms-domain>/login` returns `HTTP 200` (confirms Apache + PHP + `schema.sql` auto-init + DB connection).
2. Confirm `php -m | grep -i redis` and `php -i | grep opcache.enable` return enabled inside the `lms` container.
3. Confirm `/app/uploads` is mounted as a persistent volume (not ephemeral container storage).
4. Confirm `https://<lms-domain>/teacher/live-class` renders the 3-step studio and launches LiveKit without console errors.

---

## 10. Upgrading an Existing Client LMS (Zero Data Loss)
Use this exact sequence when upgrading an existing legacy/bind-mounted LMS (like NEX Edu or CMA Guru) to `rajanjha13/lmscodenew`:
1. **Full Backup First:** Dump the existing MySQL database (`mysqldump ... | gzip > pre_upgrade.sql.gz`) and verify the file is non-empty.
2. **Add Redis:** Create a **Redis** service in the client's Coolify project and note `REDIS_HOST`, `REDIS_PORT`, `REDIS_PASSWORD`.
3. **Create Git-Connected Application:** Add an Application from `rajanjha13/lmscodenew` (`main`, Base Directory `/lms`, Build Pack `Dockerfile`).
4. **Mount Existing Uploads:** Mount the client's existing `uploads/` folder to `/app/uploads` in Persistent Storage so all logos, PDFs, course images, and `.secrets` (Firebase / Google Drive) are preserved.
5. **Set Env Vars:** Configure `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`, `REDIS_*`, and `LIVEKIT_*`.
6. **Run Additive Schema Upgrade:** Pipe `lms/database/upgrade_schema.sql` into the existing MySQL database (100% additive `CREATE TABLE IF NOT EXISTS` / `ALTER TABLE` — zero `DROP`s).
7. **Cut Over Domains & Stop Old Container:** Move the LMS domain(s) from the old service to the new GitHub-connected application, redeploy, stop the old duplicate LMS container, and verify `/login` returns `HTTP 200`.
