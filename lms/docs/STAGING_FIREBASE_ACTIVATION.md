# NexEdu staging Firebase activation

This runbook applies only to `test.nexedu.org`. Do not reuse its paths or
commands for production or client LMS containers.

## Required credential

Download a Firebase Admin SDK service-account JSON for project
`nexedu-classes`. The Android `google-services.json` file is not a server
credential and cannot authorize Firebase HTTP v1 sends.

Upload it from the existing **Admin > Firebase Settings** page. The page stores
the credential outside the web root at:

`/data/restored-source/data/sites/nex-edu-staging/firebase-secrets/firebase-service-account.json`

Inside the staging container this is mounted at:

`/var/lib/nexedu/firebase/firebase-service-account.json`

Required controls:

- per-institute directory mode `0700` and credential mode `0600`;
- writable only by the institute's PHP application user so the authenticated
  admin page can rotate it atomically;
- never display the JSON, private key, or unmasked account in the browser;
- never committed, copied into uploads, printed, or included in application logs;
- `FIREBASE_SERVICE_ACCOUNT_PATH` points to the container mount;
- project ID is read from the validated service account, so each client can use
  a different Firebase project without a code rebuild.

The old `firebase_key` database value is retired and blank. Only non-secret
project/account metadata is retained in `general_settings`.

## Pre-activation checks

1. Confirm `https://test.nexedu.org/health` returns HTTP 200 and `status=ok`.
2. Confirm schema version 8 and both notification tables exist.
3. Confirm active PHP contains no OneSignal API URL or retired FCM server-key endpoint.
4. Run `scripts/smoke-test.sh`, `scripts/api-contract-smoke.sh`,
   `scripts/api-auth-contract.sh`, and `scripts/legacy-android-contract.sh`.
5. Confirm the credential project ID is exactly `nexedu-classes` without logging the private key.

## Delivery acceptance matrix

Use only the disposable staging student and a staging Android device.

- direct student test notification;
- selected-batch video notification;
- selected-batch notes/book notification;
- teacher-started live-class notification;
- All Students notice;
- order/entitlement notification for the selected student;
- token refresh updates the same device row;
- a second device creates a separate active row;
- invalid/unregistered token becomes inactive;
- repeated event key does not deliver twice;
- notification history records sent/failed state without storing a full token.

After the matrix passes, run the public, API and Android suites again and retain
the output with the staging release record.

## Rollback

- Code before Firebase HTTP v1: commit `a52433a`.
- Code before the device registry: commit `77d9405`.
- File backups:
  `/data/restored-source/backups/nexedu-staging/firebase-cutover-20261025` and
  `/data/restored-source/backups/nexedu-staging/firebase-devices-20261026`.
- Schema-8 database backup:
  `/data/restored-source/backups/nexedu-staging/nexedu_staging-schema8-20261026.sql.gz`.

Rollback must preserve `notification_devices` and `notification_deliveries` for
forensics; do not drop them automatically.
