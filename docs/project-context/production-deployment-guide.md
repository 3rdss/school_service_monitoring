# Production Deployment Guide — Hostinger Preparation

Last local verification: 2026-08-02

This guide contains placeholders only. Never paste real database, email, Firebase, Google, signing, or Hostinger passwords into Git, source files, screenshots, or chat.

## 1. Responsibility split

Codex handles repository code, configuration templates, package inventory, commands, and regression verification. The user privately performs Hostinger/hPanel purchase and setup, creates the MySQL database/user, enters production secrets, configures Firebase/Google restrictions, and performs real-device tests with step-by-step guidance.

## 2. Production environment checklist

Create the real production `.env` directly in the private Laravel application directory on Hostinger. Start from the tracked `.env.example`, then use these production choices:

```dotenv
APP_NAME="School Service Monitoring"
APP_ENV=production
APP_KEY=GENERATE_ON_SERVER_DO_NOT_COPY_LOCAL_KEY
APP_DEBUG=false
APP_URL=https://schoolservicemonitoring.site
APP_TIMEZONE=Asia/Manila

APP_LOCALE=en
APP_FALLBACK_LOCALE=en
APP_MAINTENANCE_DRIVER=file

LOG_CHANNEL=daily
LOG_LEVEL=warning
LOG_DAILY_DAYS=14

DB_CONNECTION=mysql
DB_HOST=HOSTINGER_DATABASE_HOST
DB_PORT=3306
DB_DATABASE=HOSTINGER_DATABASE_NAME
DB_USERNAME=HOSTINGER_DATABASE_USER
DB_PASSWORD=PRIVATE_DATABASE_PASSWORD
DB_CHARSET=utf8mb4
DB_COLLATION=utf8mb4_unicode_ci
DB_TIMEZONE=+00:00

SESSION_DRIVER=file
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax

CACHE_STORE=file
QUEUE_CONNECTION=sync
FILESYSTEM_DISK=local
BROADCAST_CONNECTION=log

MAIL_MAILER=smtp
MAIL_SCHEME=null
MAIL_HOST=HOSTINGER_SMTP_HOST
MAIL_PORT=587
MAIL_USERNAME=PRIVATE_SMTP_USERNAME
MAIL_PASSWORD=PRIVATE_SMTP_PASSWORD
MAIL_FROM_ADDRESS="YOUR_VERIFIED_SENDER"
MAIL_FROM_NAME="${APP_NAME}"
MAIL_LOGO_URL=
CONTACT_REQUEST_MAIL_TO=OPTIONAL_PRIVATE_INBOX

PUBLIC_CONTACT_REQUESTS_ENABLED=false

GOOGLE_MAPS_API_KEY=RESTRICTED_BROWSER_KEY
GOOGLE_ROUTES_API_KEY=RESTRICTED_SERVER_KEY

FIREBASE_PROJECT_ID=YOUR_FIREBASE_PROJECT_ID
FIREBASE_FIRESTORE_DATABASE=(default)
FIREBASE_CREDENTIALS_PATH=/home/YOUR_ACCOUNT/private_credentials/firebase-service-account.json
FIREBASE_WEB_API_KEY=YOUR_FIREBASE_WEB_API_KEY
FIREBASE_WEB_AUTH_DOMAIN=YOUR_FIREBASE_AUTH_DOMAIN
FIREBASE_WEB_APP_ID=YOUR_FIREBASE_WEB_APP_ID
FIREBASE_WEB_MESSAGING_SENDER_ID=YOUR_FIREBASE_MESSAGING_SENDER_ID
FIREBASE_WEB_VAPID_KEY=YOUR_FIREBASE_WEB_VAPID_KEY

VITE_APP_NAME="${APP_NAME}"
```

Do not copy the local `APP_KEY`, database credentials, local URLs, or local Firebase credential path. Keep `DB_TIMEZONE=+00:00` until an explicit timestamp regression confirms a different database-session timezone is safe; Laravel displays business time using `Asia/Manila`.

Leave `MAIL_LOGO_URL` empty in production when the current branded file is publicly available at `https://schoolservicemonitoring.site/images/school-service-monitoring-logo-web.png`; the shared email layout then derives the logo from `APP_URL`. Before sending production mail, verify that exact URL returns HTTP 200 with `Content-Type: image/png` and visually matches the repository asset. The hosted file inspected on 2026-09-21 returned a valid PNG response but did not match the current complete bus-and-location-pin branding, so replace that public asset during the next explicitly authorized deployment before relying on the fallback. `MAIL_LOGO_URL` is an optional public HTTPS image override for temporary tunnel/local mail testing only; it must never point to private storage. Transactional links such as Sign In continue to use `APP_URL` and must not be redirected through this logo-only setting.

For the initial one-server controlled rollout, file sessions/cache and synchronous queue processing are deliberate. Do not select database queues without a tested worker or cron consumer.

## 3. Recommended Hostinger directory layout

Hostinger Web/Cloud hosting normally fixes the domain web root at `public_html`. The target layout is:

```text
/home/ACCOUNT/domains/DOMAIN/
├── school_service_app/              PRIVATE — Laravel application
│   ├── app/
│   ├── bootstrap/
│   ├── config/
│   ├── database/
│   ├── resources/
│   ├── routes/
│   ├── storage/
│   ├── vendor/
│   ├── artisan
│   ├── composer.json
│   ├── composer.lock
│   └── .env                         PRIVATE
├── private_credentials/             PRIVATE
│   └── firebase-service-account.json
└── public_html/                     PUBLIC WEB ROOT
    ├── .htaccess
    ├── index.php
    ├── build/
    ├── images/
    ├── favicon.ico
    ├── favicon.png
    ├── firebase-messaging-sw.js
    └── robots.txt
```

Only the **contents** of the local Laravel `public/` directory go into `public_html`. The deployed `public_html/index.php` must reference the private application paths, for example:

```php
require __DIR__.'/../school_service_app/vendor/autoload.php';
$app = require_once __DIR__.'/../school_service_app/bootstrap/app.php';
$app->usePublicPath(__DIR__);
```

`usePublicPath(__DIR__)` is required for this split layout so Laravel and Vite resolve `public_html/build/manifest.json` and other public assets from the actual web root. The exact relative application path still depends on the path shown by Hostinger FTP Accounts/SSH. Do not edit `index.php` from memory; verify with `pwd` and the actual directory tree first. If the plan prevents access to a private sibling directory, stop and choose a reviewed fallback rather than placing `.env`, credentials, backups, or private uploads under public access.

## 4. Package manifest

### Include in the private application package

```text
app/
bootstrap/app.php
bootstrap/providers.php
config/
database/migrations/
resources/
routes/
storage/ directory structure only
artisan
composer.json
composer.lock
```

`vendor/` may be generated on Hostinger with Composer or uploaded from a verified PHP-compatible production install. Build frontend assets locally; copy local `public/` contents separately to `public_html`.

### Exclude from every upload/archive

```text
.env
.env.* containing private values
.git/
.agents/
.vscode/
AGENTS.md
GEMINI.md
README.md
docs/
tests/
phpunit.xml
node_modules/
database/seeders/
database/database.sqlite
*.sql
storage/logs/*
storage/framework/cache/*
storage/framework/sessions/*
storage/framework/testing/*
storage/framework/views/*
storage/app/private/student_id_photos/*
storage/app/private/parent_proof_documents/*
storage/app/private/firebase/*
bootstrap/cache/*.php
public/storage
local Firebase credentials
Flutter signing files and APK build secrets
```

Do not use an archive command or File Manager “Select all” until the resulting archive has been listed and checked against this manifest.

## 5. Local pre-package commands

### Android website APK release-naming gate

Before publishing a future Android APK through the website:

- Keep Laravel and Flutter Git repositories source-only: do not `git add` or commit APK/AAB binaries. Build them from the Flutter project, preserve required signed rollback copies in protected storage, and use GitHub Releases when a repository-backed download is appropriate.
- Treat the live server's `public/downloads/` as a deployment destination, not as the source repository's artifact store. It is normal for the local Laravel `public/downloads/` directory to be empty or absent.
- Read the Flutter `versionName` and `versionCode`; do not infer one from the other.
- Name the public artifact from `versionName`, for example `school-service-monitoring-v1.0.4.apk`. Do not use the internal build number in the public filename (for example, do not publish `build6.apk`).
- Never rename an older APK to imitate a new release. Generate and sign the intended release from the matching source and version.
- Preserve the current working APK as rollback before uploading its replacement.
- Update the website download button and QR code to the same exact versioned APK URL.
- Verify the button and QR independently on a real phone before removing an older public APK or QR asset.
- Treat any mismatch among the embedded app version, filename, website link, QR target, signing identity, and intended release as a deployment blocker.
- Keep Laravel/Flutter test source in Git; exclude test folders from the Hostinger production package.

Run from the Laravel project root:

```powershell
git status --short
composer validate --strict
composer check-platform-reqs --no-dev
npm.cmd ci
npm.cmd run build
php artisan test
php artisan view:cache
php artisan route:list
git diff --check
```

The full test suite uses the testing environment, not the production database. Do not point `phpunit.xml` at real MySQL data.

## 6. Hostinger first-deployment commands

Run only for a first deployment after paths, `.env`, database backup, and maintenance procedure are verified:

```bash
cd /home/ACCOUNT/domains/DOMAIN/school_service_app
php -v
composer install --no-dev --optimize-autoloader
# FIRST FRESH DEPLOYMENT ONLY; do not run again on the live application:
php artisan key:generate --force
php artisan config:clear
php artisan migrate:status
php artisan migrate --force
php artisan optimize
php artisan about
```

Generate `APP_KEY` only for a fresh production environment. **The live Hostinger application already has its production key: never rerun `php artisan key:generate --force` on it.** Regenerating it can invalidate cookies and make existing encrypted values unreadable unless a deliberate key-rotation plan is used.

Writable directories must be verified for the hosting account:

```text
school_service_app/storage/
school_service_app/bootstrap/cache/
```

Do not automatically use broad `777` permissions. Start with the hosting defaults and grant write access only to the account/web process as required.

## 7. Scheduler

The application schedules delayed-bus notification checks. After deployment, test the Artisan command manually, then configure Hostinger hPanel → Advanced → Cron Jobs using the exact account path. Hostinger documents a command pattern similar to:

```text
/usr/bin/php /home/ACCOUNT/domains/DOMAIN/school_service_app/artisan schedule:run
```

Schedule it every minute if the selected plan permits. Verify the cron output in hPanel. Do not add output-redirection special characters directly unless using Hostinger's documented shell-script method.

## 8. Maintenance and rollback outline

Before an update:

1. Export the production MySQL database.
2. Back up production private uploads and `.env` separately.
3. Record the currently deployed Git commit/package version.
4. Upload the new private application/public assets into staged directories when possible.
5. Enable maintenance mode immediately before schema-changing deployment:

```bash
php artisan down --retry=60
```

Deploy and verify:

```bash
composer install --no-dev --optimize-autoloader
php artisan migrate:status
php artisan migrate --force
php artisan optimize
php artisan up
```

If application code fails without a destructive schema change, restore the previous code/public assets and run `php artisan optimize:clear`. Never run `migrate:rollback` blindly on production; inspect the exact migration and data consequence first.

## 9. Production smoke-test checklist

- HTTPS loads without mixed-content errors.
- Welcome, login, Privacy Notice, registration visibility, and feature flags match production choices.
- Student, Parent, Driver, Barangay Admin, and Super Admin authorization works.
- Same-barangay isolation and private View File access work.
- Camera QR, geolocation, Google Maps, Firestore live read, FCM foreground/background, SMTP, and scheduler work.
- Manual/QR boarding, waiting response, Trip start/depart/end, audit logs, and notification deduplication work using test-only records.
- Web and Flutter simultaneous boarding test from the Phase 3 checklist passes.
- No local URL, ngrok URL, debug trace, sample account, SQL dump, `.env`, or service credential is publicly accessible.
- Company Admin, Student, and Parent email renders show the current logo or meaningful logo alt text plus the `School Service Monitoring` text heading; their Sign In button and fallback URL use the production `APP_URL`.

## 10. Seeder warning

Do not run:

```bash
php artisan db:seed
php artisan migrate:fresh --seed
```

The current local seeder creates sample Barangays and predictable `password123` accounts. Create the real initial Super Admin deliberately through a reviewed one-time process after the production database exists.

## 11. Firestore Rules verification and publication

The repository's canonical client rules are `firestore.rules`. They allow active, approved Student/Parent/Barangay Admin users to read only their own barangay's `live_buses` and `active_trips` documents, deny all client writes, and deny every other path. Laravel service-account writes use Google IAM credentials and are not granted through client rules.

Run the isolated rules suite on this Windows workstation without changing the permanent system PATH:

```powershell
$taskJavaHome = 'C:\Program Files\Android\Android Studio\jbr'
$env:JAVA_HOME = $taskJavaHome
$env:PATH = "$taskJavaHome\bin;$env:PATH"
npm.cmd run test:firestore-rules
```

The npm script forces project ID `demo-school-service-monitoring`; attempts to access non-emulated services fail. A passing run currently reports 16 tests and shuts down the emulator automatically.

Before publishing:

1. Confirm the starred May 8 rule is still the active Firebase Console version.
2. Run the local emulator suite and require zero failures.
3. Copy the complete tracked `firestore.rules` into Firebase Console → Firestore → Rules.
4. Compare the editor content line-by-line; do not change database/project selection.
5. Publish once, then test approved Student, Parent, and Admin live tracking plus a different-barangay/unauthenticated denial.
6. Confirm Driver location and Trip start/direction/end still update Firestore through Laravel.

If the new rule unexpectedly blocks legitimate live reads, select the known May 8 version in Firebase Rules history and republish it, then stop and investigate before attempting another change. Rules source/testing files remain repository-only and are not copied into `public_html`.
