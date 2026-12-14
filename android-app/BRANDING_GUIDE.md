# Android App — White-Label Rebranding & Server Configuration Guide

Use this checklist to rebrand the Android Student App for a new institute, server URL, or Play Store listing.

---

## 1. Change Server Domain & Jitsi Host (`AppConsts.java`)
Open `app/src/main/java/com/nexedu/classes/AppConsts.java` and update:
- `MAIN_URl` — Your LMS URL with a trailing slash (e.g. `"https://app.yourinstitute.com/"`).
- `DEFAULT_JITSI_URL` — Your live class Jitsi server (e.g. `"https://meet.yourinstitute.com"`).

All API endpoints (`BASE_URL`, `URL_PRIVACY_POLICY`, MCQ tests, videos, books, notes, doubts) automatically derive from `MAIN_URl`.

---

## 2. Change App Name, Support & Social Links (`strings.xml`)
Open `app/src/main/res/values/strings.xml` and update:
- `app_name` — App display name (also automatically used for notification channels, FCM fallback titles, and video player fallback watermark).
- `support_whatsapp_phone` & `support_whatsapp_secondary_phone` — Support WhatsApp numbers (country code + number, no `+`).
- `social_youtube_url`, `social_instagram_url`, `social_whatsapp_channel_url`, `social_telegram_url`.

---

## 3. Change Brand Colors (`colors.xml` & `themes.xml`)
Open `app/src/main/res/values/colors.xml`:
- Update primary, primaryDark, accent, button gradient, and status bar colors.
- Check `app/src/main/res/values/themes.xml` (`Theme.NexEDU` & `Theme.NexEDU.Splash`) for splash screen background and toolbar colors.

---

## 4. Replace App Icon & Splash Logo
- Use Android Studio → **File → New → Image Asset** to regenerate `ic_launcher` and `ic_launcher_round` across all `mipmap-*` folders.
- Replace the logo drawable inside `app/src/main/res/drawable/` used on Login & Splash screens.

---

## 5. Change Application ID & Firebase (New Play Store Listing Only)
1. Open `app/build.gradle`:
   - Change `applicationId` (e.g. `"com.yourinstitute.student"`).
   - Increment `versionCode` and `versionName`.
2. Replace `app/google-services.json` with the new Firebase project's config file matching your new `applicationId`.
3. Update the matching Firebase Service Account JSON inside the LMS Admin settings for push notifications.

---

## 6. Build Commands
```powershell
$env:JAVA_HOME = 'C:\Program Files\Android\Android Studio\jbr'
# Debug APK (for direct testing)
.\gradlew.bat assembleDebug --no-daemon

# Release AAB (for Google Play Store upload)
.\gradlew.bat bundleRelease --no-daemon
```
Output APK: `app\build\outputs\apk\debug\app-debug.apk`
Output AAB: `app\build\outputs\bundle\release\app-release.aab`
