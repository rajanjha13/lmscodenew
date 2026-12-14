# Laptop App — White-Label Rebranding & Server Configuration Guide

Use this checklist to rebrand the Electron Student Desktop App for a new institute or domain in under 5 minutes.

---

## 1. Change Server Domain & App Name (`config.js`)
Open `config.js` and edit ONLY these fields:

| Setting | What to Change | Example |
| :--- | :--- | :--- |
| `BASE_URL` | Your LMS backend URL (no trailing slash) | `'https://app.yourinstitute.com'` |
| `STUDENT_LOGIN_URL` | Login URL | `'https://app.yourinstitute.com/login'` |
| `ALLOWED_HOSTS` | Replace `test.nexedu.org` / `nexedu.org` with your LMS domain(s) and Jitsi host | `'app.yourinstitute.com'`, `'yourinstitute.com'` |
| `APP_TITLE` | Window title, login heading & offline header | `'Acme Academy Student'` |
| `APP_SUBTITLE` | Subtitle shown on splash & login | `'Secure Learning Platform'` |
| `PRIMARY_COLOR` | Main brand button / accent color | `'#1e3a8a'` |
| `ACCENT_COLOR` | Secondary highlight / active color | `'#2563eb'` |
| `BACKGROUND_COLOR` | Window load & splash dark background | `'#0a1628'` |
| `THEME_COLOR` | Splash progress accent color | `'#1a73e8'` |
| `ALLOW_SCREENSHOT_FOR_TESTING` | Set to `false` for production release builds | `false` |

> **Note:** `main.js` automatically reads `BASE_URL` to attach `X-NexEdu-Client: electron` and `X-Frame-Options` headers for your configured domain, and `app.js` automatically fetches your wide Hero Banner from `${BASE_URL}/api/v1/site/settings`.

---

## 2. Change App Colors & Theme (`app.html` & `splash.html`)
- Primary/accent CSS variables (`--brand-primary`, `--brand-accent`) are injected automatically from `config.js` on startup.
- For deep custom gradients (e.g., `.hero-banner` or dark mode palette), edit the `<style>` block in `app.html` and `splash.html`.

---

## 3. Replace App Icons & Installer Metadata
1. Replace the icon files inside `assets/`:
   - `assets/icon.ico` & `assets/win.ico` (256×256 multi-size `.ico`)
   - `assets/icon.png` (512×512 PNG)
2. Update `package.json`:
   - `name` (lowercase slug, e.g. `acme-student`)
   - `version` (e.g. `1.0.3`)
   - `description`
   - `build.appId` (e.g. `com.acme.student`)
   - `build.productName` & `build.nsis.shortcutName`
   - `build.appx.identityName`, `build.appx.publisher`, `build.appx.displayName` (for Microsoft Store MSIX builds)

---

## 4. Build / Repack Commands
```powershell
# Syntax check
node -c main.js; node -c preload.js; node -c app.js; node -c student-extras.js

# Quick repack into existing dist-latest portable folder
npx --yes @electron/asar pack . "dist-latest\resources\app.asar" --unpack-dir="{node_modules,dist*}"

# Full Windows NSIS Installer (.exe)
npm run build

# Microsoft Store Package (.appx / .msix)
npm run build:msix
```
