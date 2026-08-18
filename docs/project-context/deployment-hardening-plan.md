# Production Hardening and Hostinger Deployment Plan

Last reviewed: 2026-08-02

This is the permanent checklist for preparing the Laravel web system and Flutter mobile app for production. Update the status here as each phase is verified. Do not skip a phase merely because a later phase appears easier.

Status legend: `[ ]` pending, `[~]` in progress, `[x]` verified complete.

## Non-negotiable safety rules

- Never run `migrate:fresh`, `migrate:refresh`, `db:wipe`, or sample seeders against the real local or production database.
- Never upload the working folder wholesale.
- The current local SQL backup is a recovery copy and may contain test data. Do not import that test dataset into the final production database by default. Build the final production schema with reviewed migrations, create only the required real administrator/bootstrap records through a controlled procedure, and let real operational records come from real users.
- If production smoke testing requires temporary accounts or records, label them clearly and remove or archive them through reviewed, targeted operations before the official implementation starts. Take a production backup before cleanup; never wipe a database that may already contain real-user data.
- Codex implements and verifies in-repository Laravel/Flutter changes. The user performs credential-bearing or account-owner actions such as phpMyAdmin exports, Hostinger/hPanel actions, Firebase and Google Cloud console settings, DNS, and secret entry, with exact step-by-step guidance from Codex.
- Every implementation step must explain what is changing, why it is needed, what is excluded, the affected files and logic, exact user-side instructions, automated verification, manual checks, rollback considerations, and the next step. Do not give unexplained code-only changes.
- Never place `.env`, SQL dumps, private uploads, Firebase service credentials, logs, Git metadata, signing keys, or tests in the public web directory.
- Back up MySQL and private uploads before database/schema/deployment work.
- Use a temporary Hostinger domain before pointing the final domain.
- Test each role on web and a real Android device before official implementation.
- Keep Super Admin visual polish separate from production hardening unless a UI defect blocks deployment.

## Phase 0 — Recovery and baseline

Status: `[x]` verified complete

- [x] Export a fresh complete MySQL backup through phpMyAdmin and record its date/time.
- [x] Back up `storage/app/private` separately.
- [x] Record current database table counts without changing records.
- [x] Record current private-upload file counts and sizes without opening sensitive files.
- [x] Record the current environment mode using only non-secret settings.
- [x] Record repository working-tree state; preserve all user changes.
- [x] Run the protected full automated test suite.
- [x] Run Blade compilation and the production Vite build.
- [x] Record known external-service limitations and any existing warnings.

### Phase 0 baseline recorded on 2026-08-02

- [x] Database table counts were recorded read-only. Key counts: users 11, students 3, parents 2, drivers 3, trips 124, boarding logs 41, audit logs 833, notification events 745. No MySQL record was changed.
- [x] Private upload baseline was recorded without opening files: 28 files, 11,792,924 bytes total.
- [x] Non-secret local environment baseline was recorded: local/debug mode, local URL, Asia/Manila timezone, file session/cache, sync queue, local filesystem, SMTP mail, and public contact requests enabled.
- [x] Dirty working-tree state was recorded and must be preserved. No reset, checkout, clean, or unrelated deletion is authorized.
- [x] Production Vite build passed and generated local Bootstrap assets (`app-D6AOXSaw.css` and `app-CXGBas-l.js`).
- [x] Blade template compilation passed.
- [x] `git diff --check` passed; the only messages were non-blocking CRLF/LF notices.
- [x] Automated test baseline: the initial sandboxed run exposed temporary-folder permission failures only. A normal-permission rerun verified the affected upload suite at 12 tests / 64 assertions, followed by the complete suite at 366 tests / 1,980 assertions. No real MySQL data was used or changed by the protected tests.
- [x] Fresh MySQL recovery backup verified without opening its contents: `C:\Users\thirdee\Downloads\school_service_monitoring (1).sql`, 616,831 bytes, exported 2026-08-02 16:57.
- [x] Separate private-upload backup verified without opening documents: `C:\Users\thirdee\OneDrive\Documents\private`, 28 files and 11,792,924 bytes, matching the source baseline.
- [ ] External-service warnings remain: deployed Firestore rules and Google/Firebase console restrictions cannot be verified from this repository; Hostinger cron, SMTP, PHP version/extensions, HTTPS, and document root must be verified during later phases.

Exit condition: a fresh recoverable backup exists and the current system has a documented passing baseline.

## Phase 1 — Abuse protection and registration integrity

Status: `[x]` verified complete

- [x] Define named rate limiters for mobile login, Student registration, Parent registration, and Contact Request submission.
- [x] Apply reasonable per-IP/per-identity limits and return understandable retry messages.
- [x] Add tests for allowed requests, exhausted limits, reset windows, and unaffected authenticated workflows.
- [x] Wrap Student registration database writes in a transaction.
- [x] Remove a newly uploaded Student ID file if registration fails.
- [x] Wrap Parent registration database writes in a transaction.
- [x] Remove a newly uploaded Parent proof file if registration fails.
- [x] Test duplicate email, Student ID, parent linkage, upload validation, and simulated write failures.

### Phase 1 verification recorded on 2026-08-02

- Mobile login allows 5 attempts per 2 minutes per normalized email+IP and 30 per minute per IP. A blocked API request returns HTTP 429 with a retry message; an existing authenticated token remains usable.
- Student and Parent registration each allow 5 submissions per 10 minutes per normalized email+IP and 30 per hour per IP. Their limiter buckets are separate so one form cannot block the other.
- Contact Request allows 3 submissions per 10 minutes per normalized email+IP and 15 per hour per IP. The feature switch continues to block the endpoint when disabled.
- New Student and Parent User/profile writes are atomic database transactions. A database exception rolls both records back and removes only the newly uploaded private file. Admin notification failures remain intentionally non-blocking after the committed registration.
- Focused verification passed 45 tests / 347 assertions before final edge cases; final focused verification passed 30 tests / 220 assertions. The complete regression suite then passed 375 tests / 2,078 assertions.
- Blade compilation, production Vite build, route discovery, and `git diff --check` passed. No migration, production environment change, real-MySQL write, or existing private-upload modification occurred.
- Affected implementation files: `app/Providers/AppServiceProvider.php`, `routes/web.php`, `routes/api.php`, `app/Http/Controllers/StudentRegistrationController.php`, and `app/Http/Controllers/ParentRegistrationController.php`. Tests are in `tests/Feature/PublicEndpointRateLimitTest.php`, `tests/Feature/MobileAuthTest.php`, and `tests/Feature/RegistrationUploadValidationTest.php`.
- Rollback scope, if ever required: revert these Phase 1 files together. Do not remove only the route middleware while leaving tests/limiters inconsistent, and do not revert registration transactions independently from their upload-cleanup catch blocks.

Exit condition: public endpoints resist basic flooding and registration cannot leave partial database/file records.

## Phase 2 — Flutter credential and release security

Status: `[~]` in progress

### Android foreground trip-tracking implementation checkpoint — 2026-08-05

- [x] Replaced the Driver dashboard's ordinary location timer with the existing geolocator Android foreground location stream. It uses an ongoing `Trip tracking active` notification, a wake lock, high accuracy, and approximately five-second update throttling without adding a second tracking package or backend.
- [x] Added only the Android foreground-service and foreground-location permissions. Unrestricted background-location permission was deliberately not added; the service starts while the Driver screen is visible and an active trip is authorized.
- [x] Tracking stops locally on successful Trip End, Driver logout, dashboard disposal, loss of permission/readiness, and the backend's no-active-trip response. Laravel still rejects location writes without an authenticated Driver and active Trip, and retains all MySQL, Firestore, overspeed, barangay, and notification rules.
- [x] The web Driver dashboard now warns that browsers may pause geolocation while hidden/locked and immediately resumes/resynchronizes foreground tracking when visible. Web is not represented as equivalent to Android foreground-service tracking.
- [x] Automated verification passed: Flutter analyze clean, 8 Flutter tests passed, production-URL debug APK built, Blade cache compiled, and Mobile Driver Trip/Location regression passed 25 tests / 136 assertions. The known Pest result-cache permission warning occurred after passing assertions.
- [ ] Physical Android verification remains required before release: active Trip with Home/app-switch/screen-off, persistent notification, recent server timestamps, Trip End, logout, GPS/network loss and recovery, Battery Saver, permission revocation, and representative OEM battery restrictions. Force Stop is intentionally not survivable.

- [x] Add `flutter_secure_storage`.
- [x] Move the Sanctum bearer token out of SharedPreferences.
- [x] Keep only non-sensitive UI preferences in SharedPreferences.
- [x] Clear secure credentials on logout, invalid token, and account deactivation.
- [~] Verify cold-start session restoration and logout behavior. Automated storage/startup/logout tests pass; final real-device verification remains pending.
- [x] Confirm signing files remain ignored and create the protected release keystore. `school-service-upload.jks` exists under the private `Documents/SchoolServiceRelease` folder; Git-ignored `android/key.properties` contains non-empty store password, key password, alias, and store-file fields (values were not displayed); Build 3 is copied out of disposable Flutter build output into `SchoolServiceRelease/artifacts` (75,798,995 bytes); and the owner confirmed a separate protected keystore backup without disclosing its location or secrets.
- [x] Configure the production API base URL through `--dart-define` using HTTPS. Signed Build 3 uses the final Hostinger HTTPS API/web URLs and contains no localhost/ngrok endpoint remnants.
- [x] Build and test a signed release APK; Build 3 is signed by the protected release keystore, downloads from the production site, and has working Android Maps and Driver location submission on a real phone. Full lifecycle/device regression remains separately pending below.

### Phase 2 secure-storage checkpoint recorded on 2026-08-02

- Added stable `flutter_secure_storage` 10.3.1 to `C:\xampp\htdocs\school_service_mobile`. Android uses the package's default Keystore-backed RSA OAEP/AES-GCM storage; no biometric prompt was added.
- Only the Sanctum bearer token is now persisted. The cached User/profile JSON is no longer stored because startup already refreshes `/api/mobile/me` before opening an authenticated dashboard.
- A legacy `mobile_auth_token` is migrated once from SharedPreferences to encrypted storage. Legacy token and `mobile_auth_payload` entries are then removed. Logout, failed session refresh, invalid token, and inactive-account responses clear encrypted and legacy credentials.
- FCM state and Student UI preferences remain in SharedPreferences because they are not bearer credentials. No unrelated dashboard preference or notification behavior was migrated.
- Android application backup is disabled to prevent cloud restoration of encrypted values without their device-bound key. The Android debug APK compiled successfully after integration.
- `flutter analyze` reported no issues. Four secure-session tests and four existing widget tests passed (8 total). They cover encrypted-token loading, legacy migration, plaintext cleanup, logout cleanup during API failure, startup login rendering, privacy menu behavior, and privacy gating.
- Existing `android/key.properties` remains ignored and its contents were not read. No `.jks` or `.keystore` file was found inside the mobile repository. The external keystore location/backup, final HTTPS `--dart-define`, signed release build, and real-device cold-start/logout verification remain pending.
- Phase-order decision: hosting-dependent Phase 2 items are intentionally not blockers for local Phase 3-6 hardening. Resume the final HTTPS dart-defines, signed release APK, compiled URL inspection, and real-device cold-start/logout/revocation checks during Phase 8/9. Do not mark Phase 2 complete until those deferred checks pass.
- Phase 2 implementation files: `pubspec.yaml`, `pubspec.lock`, generated Flutter plugin registrants, `lib/src/services/credential_storage.dart`, `lib/src/services/auth_session.dart`, `lib/main.dart`, `android/app/src/main/AndroidManifest.xml`, `test/auth_session_test.dart`, and `test/widget_test.dart`.
- Rollback scope: revert the secure-storage dependency/registrants, credential wrapper, AuthSession/Main injection, manifest backup flag, and secure-session tests together. Do not revert only `auth_session.dart`, because that could strand encrypted credentials or restore plaintext token storage.

### Web and Flutter behavior-mirroring audit recorded on 2026-08-02

- Flutter is not intended to duplicate every web management screen. Barangay Admin/Super Admin maintenance is fuller on web, while Flutter concentrates on role dashboards and operational actions. This is intentional feature allocation, not conflicting business logic.
- Web and mobile Student waiting-state create/clear, Student feedback submission, Driver waiting response/done, trip start/depart/end, manual boarding preview/confirmation, QR preview/confirmation, and Driver location updates call the same Laravel controllers. Therefore validation, role checks, barangay scope, active-trip rules, MySQL writes, audit logs, and notification triggers are shared.
- Separate mobile read/JSON controllers for dashboards, waiting snapshots/status, route detail, notifications, privacy, FCM, Firebase custom tokens, and QR presentation were inspected. They use the authenticated Sanctum user and preserve role/ownership/barangay/approval/active/privacy restrictions. Web and mobile notification dismissals both create per-user dismissal records rather than deleting official notification events.
- Web and mobile QR presentation controllers are separate, but both require an approved Student, deactivate prior active tokens, and create the same `StudentQrToken` fields and expiry behavior. FCM controllers apply the same Student/Parent approval requirement and token ownership. Firebase custom-token controllers issue the same role, barangay, active, approved, and approval-status claims.
- Existing protected Laravel regression coverage includes dedicated mobile tests for authentication, active/privacy middleware, every role dashboard, Student waiting/feedback/QR/route detail, Parent status, Driver waiting/trips/location/manual and QR boarding, notifications, FCM, Firebase token, and same-barangay/role restrictions. The latest full suite passed 375 tests / 2,078 assertions; Flutter analysis was clean and all 8 Flutter tests passed.
- Honest remaining risk: shared application-level duplicate checks are not sufficient against two nearly simultaneous web/mobile requests. That is the purpose of Phase 3 transactions, row locks, and idempotency. Do not claim simultaneous-submit safety until Phase 3 passes.
- Release signing reference was checked without reading passwords: `android/key.properties` points to `C:\Users\thirdee\Documents\SchoolServiceRelease\school-service-upload.jks`; the file exists (2,838 bytes, modified 2026-06-15) outside the repository. The property file is ignored. A OneDrive copy was not made because exporting signing material requires explicit authorization of the exact destination.

Exit condition: the production APK stores credentials securely and communicates only with the production HTTPS API.

## Phase 3 — Critical workflow concurrency and idempotency

Status: `[x]` verified complete

- [x] Harden QR boarding confirmation with a transaction/row lock and duplicate-safe response.
- [x] Harden non-QR boarding confirmation.
- [x] Harden trip start, departure, and trip end.
- [x] Harden driver waiting-state response and completion where retries can duplicate work.
- [x] Add database constraints or idempotency keys only where the business rule is unambiguous.
- [x] Add double-submit and multi-request regression tests.
- [x] Reconfirm audit logs and notifications are not duplicated incorrectly.

### Phase 3 verification recorded on 2026-08-02

- Manual and QR boarding now use short database transactions. They lock only the exact active Trip and Student involved; QR confirmation additionally locks its exact token, and an active waiting-state row is locked only when present. The boarding log, matching audit log, QR consumption, and waiting-state completion commit atomically.
- Manual and QR submissions for different Students or trips do not share these row locks. Parent/Student notification delivery remains after commit, so FCM does not extend lock duration. Existing web redirects, JSON payloads, validation, role/barangay checks, QR expiry/reuse messages, and boarding rules remain intact.
- Trip start locks only the assigned Driver and Bus while rechecking active Driver/Bus trips and creating the Trip plus start audit. Return-trip departure and Trip end lock only the exact active Trip; audit creation and waiting-state closure commit atomically. Firestore synchronization and notification delivery remain after commit.
- Driver waiting responses and Done actions lock only the exact waiting-state row. A repeated action for the current request returns the already-completed state without duplicating audit logs or notifications. The intentional reuse of the same waiting-state row for a later new Student request remains supported by comparing request/response timestamps.
- No new database constraint or migration was added. The current unambiguous protection is achieved with existing Student, Trip, QR-token, and waiting-state rows, avoiding deployment risk from imposing a new constraint on historical records without a production-data audit.
- Focused verification passed: manual boarding 15 tests / 90 assertions; QR boarding 13 / 121; Trip lifecycle 16 / 86; waiting plus notification regression 55 / 309; explicit repeated waiting-response/Done coverage 10 / 46. The complete Laravel regression passed 377 tests / 2,089 assertions.
- Blade compilation, Driver route discovery, Vite production build, PHP syntax checks, and `git diff --check` passed. No real MySQL record, private upload, environment value, external service, or production database was changed by verification.
- Phase 3 implementation files: `app/Http/Controllers/Driver/DriverBoardingController.php`, `DriverQrValidationController.php`, `DriverTripController.php`, `DriverWaitingStateController.php`, and `tests/Feature/MobileDriverWaitingStateTest.php`.
- Rollback scope: revert all four Phase 3 Driver controllers and the retry tests together. Do not remove only one lock layer because manual and QR boarding deliberately share the Student-row serialization rule.

### Phase 3 pre-deployment manual concurrency check

- [ ] Using test data only, prepare the same boarding confirmation in the web dashboard and Flutter app, submit them nearly simultaneously, and confirm exactly one boarding record is created.
- [ ] Repeat with two different test Students on the same active Trip and confirm both receive their own boarding record. Different Students must never be classified as duplicates.
- [ ] Back up the test database first. Do not perform this experiment on official implementation data.
- This is a final real-device verification, not another feature or optimization. Keep the current short Trip lock because it prevents boarding from committing after the same Trip has ended.

Exit condition: simultaneous or retried requests cannot create conflicting trip, boarding, or waiting records.

## Phase 4 — Safe web hardening

Status: `[x]` verified complete

- [x] Add and test safe basic response headers: `X-Content-Type-Options`, `X-Frame-Options`, and `Referrer-Policy`.
- [x] Add only the Permissions Policy directives that do not block required camera/geolocation behavior.
- [x] Defer strict CSP until Google Maps, Firebase, FCM, inline scripts, camera, and geolocation sources are inventoried.
- [x] Recheck logs for passwords, bearer tokens, full FCM tokens, service credentials, and unnecessary precise GPS data.
- [x] Verify private-file responses remain authorization-protected and `no-store`.
- [x] Run the full regression suite again.

### Phase 4 verification recorded on 2026-08-02

- Added global `AddSecurityHeaders` middleware with `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, and `Referrer-Policy: strict-origin-when-cross-origin` for Laravel web and API responses.
- Added the deliberately narrow Permissions Policy `camera=(self), geolocation=(self), microphone=()`. Same-origin camera QR scanning and Student/Driver geolocation remain permitted; microphone is unused and disabled. No broad feature restrictions were introduced.
- Strict Content Security Policy remains intentionally deferred. Current pages use Google Maps, Firebase/FCM modules, an external QR scanner, a service worker, and inline Blade scripts; adding CSP without a complete nonce/source migration would risk breaking required production workflows.
- Server logging call sites were reviewed. No intentional password, bearer token, Firebase service credential, or full FCM token logging was found. Existing FCM failure diagnostics expose only a shortened token prefix and errors use operational record IDs rather than precise GPS coordinates.
- Existing `FileAccessController` authorization and `Cache-Control: no-store` behavior was preserved. Regression coverage reconfirmed wrong-role/wrong-owner private document denial and protected authenticated-page no-cache behavior.
- Added `tests/Feature/SecurityHeadersTest.php` for web and API headers and to ensure no premature CSP is emitted. Focused verification passed 37 tests / 233 assertions. The complete Laravel regression passed 379 tests / 2,100 assertions.
- PHP syntax, Blade compilation, and `git diff --check` passed. Phase 4 changes do not alter routes, controllers, database schema, business logic, camera/geolocation JavaScript, Firebase, Firestore, Maps, or private files.
- Phase 4 implementation files: `app/Http/Middleware/AddSecurityHeaders.php`, `bootstrap/app.php`, and `tests/Feature/SecurityHeadersTest.php`.
- Rollback scope: remove the middleware append and the middleware/test files together. Do not replace this safe header set with a strict CSP without a separate source/nonce inventory and real-browser regression pass.

Exit condition: basic browser hardening is active without breaking required web features.

## Phase 5 — Production configuration and deployment package

Status: `[x]` verified complete

- [x] Update `.env.example` with required variable names and safe placeholders only.
- [x] Prepare a separate production `.env` checklist; never commit the real production `.env`.
- [x] Prepare production mode, debug-off, HTTPS URL, Manila timezone, warning-level daily logs, and secure-cookie values for private entry after hosting exists.
- [x] Choose session/cache drivers based on one-server Hostinger behavior; database drivers are optional, not mandatory.
- [x] Keep `QUEUE_CONNECTION=sync` for the controlled rollout unless a tested worker/cron strategy exists.
- [x] Prepare a deployment manifest that excludes SQL dumps, local `.env`, Git, logs, tests, Node modules, private local uploads, and local Firebase credentials.
- [x] Build Vite assets locally and install Composer production dependencies with the lock file.
- [x] Verify Laravel 12 PHP 8.2+ and required extensions: local PHP 8.2.12 and Composer production requirements passed, and the Laravel application is deployed and operating on Hostinger HTTPS.
- [x] Prepare the preferred Hostinger directory layout so only Laravel's public entry point is web-accessible; verify the account's exact path after activation.
- [x] Prepare maintenance-mode, migration, cache, health-check, and rollback commands.

### Phase 5 local preparation recorded on 2026-08-02

- Added `docs/project-context/deployment-file-inventory.md`, classifying production-required files, repository-only files, sensitive/local exclusions, and cleanup candidates. No file was deleted or moved.
- Corrected `.gitignore` so `.env.example` is trackable while real `.env` variants remain ignored. Rebuilt `.env.example` with safe local placeholders and every project-specific production variable; no real credential or key was copied.
- Added `docs/project-context/production-deployment-guide.md` with the production environment checklist, explicit include/exclude manifest, preferred private-app/public-root layout, Composer/Vite preparation, migration/maintenance/rollback commands, scheduler guidance, smoke tests, and the production seeder prohibition.
- For the initial single-server controlled rollout, the prepared choice is file sessions, file cache, synchronous queues, daily warning logs, secure HTTP-only SameSite=Lax cookies, and `PUBLIC_CONTACT_REQUESTS_ENABLED=false`. These become real only in the private Hostinger `.env`; the local `.env` was not changed.
- Local PHP 8.2.12 and all Composer non-development platform requirements pass. `composer validate --strict`, placeholder-secret scan, and `git diff --check` pass.
- A split-layout deployment rehearsal was built under the Git-ignored `storage/framework/testing/deployment-rehearsal/` directory. Its private `school_service_app/` contains the explicit Laravel allowlist plus a successful `composer install --no-dev --optimize-autoloader`; its `public_html/` contains only the approved public assets. Final audit measured 6,468 private files / 26.14 MB and 10 public files / 0.61 MB, with zero `.env`, SQL, logs, signing files, local private payloads, `public/storage`, or known development-package directories.
- The rehearsal caught and verified one required split-layout detail: deployed `public_html/index.php` must load the sibling private application and call `$app->usePublicPath(__DIR__)` so Laravel/Vite resolves `public_html/build/manifest.json`. With a temporary process-only key, array session/cache, in-memory SQLite, and disabled public Contact UI, the isolated HTTP smoke test returned 200, rendered the Welcome page and local Vite CSS, and retained the nosniff/SAMEORIGIN headers. No real `.env`, MySQL database, migration, seeder, credential, or Hostinger account was used.
- Production deployment later confirmed the private Laravel application plus `public_html` split layout on Hostinger. The final HTTPS site and compiled assets are operating. Direct public requests for `.env`, `composer.json`, `storage/logs/laravel.log`, and `.git/config` returned only 403/404 responses on 2026-08-11; no raw private content was exposed.

Exit condition: a reproducible production package and configuration checklist exist without secrets or public private files.

## Phase 6 — External service verification

Status: `[~]` in progress

- [x] Inspect deployed Firestore Security Rules in Firebase Console.
- [x] Require authenticated same-barangay reads and deny client writes; hardened rules were published by the user on 2026-08-03 and remain pending real-browser/device role verification.
- [x] Verify Laravel service-account write behavior and store credentials outside public access: production live tracking/FCM proves the server-side Firebase flow, and direct sensitive-path checks returned only 403/404.
- [x] Restrict the browser Maps key by production referrer and required APIs: it permits the production apex/`www` HTTPS origins and is restricted to Maps JavaScript API. Legacy localhost/ngrok referrers remain optional development cleanup, not a launch blocker.
- [~] Restrict the backend Routes key to the required API and strongest Hostinger-compatible restriction: it is restricted to Routes API and works from production Laravel; application restriction remains `None` until Hostinger confirms whether PHP cURL has a stable outbound IP. Never apply a guessed IP or a website restriction to this server-side key.
- [x] Restrict the Android Maps key by package name and signing SHA-1: the key is Android-app restricted, limited to Maps SDK for Android, has registered package/fingerprint entries, and the signed Build 3 map works on a real phone.
- [~] **Optional Android Maps project consolidation, not a launch blocker:** `My First Project` still serves browser Maps/backend Routes and `Maps SDK for Android` serves the working signed Android key. Keep both projects and the rollback owner/key while Build 3 is live. Consolidate only through a separately tested signed release; do not disable the working Android project/key merely for tidiness.
- [~] Set Google/Firebase quotas, billing alerts, and authorized domains: the billing account now has a $5 monthly alerts-only budget at 50/90/100 percent, and Firebase authorizes the production apex and `www` domains. Custom Google Maps daily/per-minute quotas are deliberately deferred until real launch usage is measured so an arbitrary cap cannot interrupt school operations; `Unlimited` means no custom cap, not unlimited free usage.
- [x] Configure and test production SMTP: the active Hostinger `no-reply@schoolservicemonitoring.site` mailbox is authenticated by healthy MX/SPF/DKIM/DMARC records. Production Laravel generated the branded password-reset email and Gmail received it successfully in the Inbox on 2026-08-11. A separate earlier bounce was only `550 5.1.1 NoSuchUser` for an invalid typed recipient, not a sending failure.
- [ ] Document key rotation and credential ownership.
- [ ] **Google Cloud pre-launch billing decision:** the Free Trial showed the full $300 credit, $0 cost, and 83 days remaining on 2026-08-11; it expires November 3, 2026. Because real users are expected in August, complete key/quota/backup/smoke-test safeguards and make the deliberate paid-account activation decision before sustained official use rather than waiting until October. Activating enables charges beyond remaining credits/free usage; budget alerts alone do not stop usage.
- [x] **Google Cloud project and billing control checkpoint (2026-08-04):** the dedicated account `schoolservicemonitoringapp@gmail.com` is a direct Owner of both standalone (`No organization`) projects, `My First Project` and `Maps SDK for Android`. Both projects were deliberately relinked to the dedicated account's active standalone `My Billing Account`; existing projects, API keys, enabled APIs, IAM bindings, and key restrictions were retained. The previous trusted Owner remains temporarily for rollback until production HTTPS, signed Android release, and consolidation proof pass. Project API quotas/restrictions remain attached to the projects, but billing-account budgets/alerts do not transfer from the previous billing account and must be configured on the new billing account.
- [x] **Hostinger HTTPS Flutter/API checkpoint:** signed Build 3 uses the production HTTPS API, is published through the current website button/QR, and its Android map plus Driver location flow work on a real phone. Build 2 is no longer retained; release recovery now depends on the preserved Build 3 artifact, source/signing configuration, release keystore, and its separate protected backup. Cold-start/logout/screen-off/GPS-network recovery checks remain Phase 9 regression items rather than an API-URL blocker.
- [x] Bus-delay scheduler timing finalized on 2026-08-11: an active Trip becomes eligible only after 10 minutes without a MySQL location update (or 10 minutes after Trip start if it never produced a location). Laravel now scans every minute and dedupes per Trip/user, producing approximately 10–11 minute detection without the five-minute false-alarm risk. Hostinger must call `artisan schedule:run` every minute.

### Phase 6 Firestore inventory and local rules verification — 2026-08-02

- Laravel issues Firebase custom tokens with `user_id`, `role`, `barangay_id`, `is_active`, `is_approved`, and `approval_status` claims for both authenticated web and Sanctum mobile users.
- Current client live reads target only `barangays/{barangay_id}/live_buses/{bus_id}` and `barangays/{barangay_id}/active_trips/{trip_id}`. Laravel performs Firestore writes through the private service-account flow; no client-write requirement was found.
- Firebase Console history was inspected: the expired Apr 6 test-mode rule is historical/inactive, while the starred May 8 rule is active and already provides authenticated same-barangay reads, denies all client writes, and defaults every other path to deny. It does not check active/approval state or allowed reader roles, so a pending same-barangay account with a custom token could still read a known live document path.
- Added tracked `firestore.rules` hardening that preserves the two existing live paths and Laravel service-account writes while requiring `is_active=true`, `is_approved=true`, `approval_status='approved'`, same barangay, and role `student`, `parent`, or `admin`. Driver/Super Admin direct reads remain denied because no current web/Flutter client uses them.
- Added isolated Firebase Emulator configuration and 16 Node rules tests using the non-production `demo-school-service-monitoring` project ID. Tests passed for approved Student/Parent/Admin same-barangay reads and active-trip reads; every unauthenticated, other-barangay, pending, rejected, inactive, unsupported-role, missing-claim, unknown-path, and client create/update/delete case was denied. No Firebase login, production read/write, deployment, or Publish occurred.
- Android Studio's bundled Java is used only for the emulator process; no system Java installation or permanent PATH change was made. `npm audit --omit=dev` reports zero production dependency vulnerabilities. The Firebase/build development toolchain reports advisories that are not shipped in the minimal production package; no broad automatic dependency upgrade was applied during the rules step.
- The hardened local rule was published by the user on 2026-08-03. The known May 8 version remains available in Firebase Rules history as the deliberate rollback option; if rollback is ever required, republish it and repeat all live-read checks.
- Post-change automated regression passed: complete Laravel suite 379 tests / 2,100 assertions; Firestore Emulator 16 / 16; Flutter analysis no issues; Flutter tests 8 / 8; Vite production build; and Flutter debug APK build. One Laravel fake-upload test initially hit the restricted sandbox directory permission and passed when rerun with normal workspace permission. These checks do not replace real-browser, real-device, external-console, or production-service verification.
- Remaining verification is external and credential-bearing: Firebase Rules/authorized domains/quotas, Google browser/backend/Android key restrictions and quotas, production SMTP, and ownership/rotation records. The user performs those console actions with exact reviewed guidance.

### Phase 6 local live-service incident and recovery — 2026-08-03

- The user published the locally tested hardened Firestore rules. During the first physical test, the Driver map showed the browser's correct GPS position while Student, Parent, and Barangay Admin retained an old PSAU Firestore position. Logs proved this was not a rules denial or UI-redesign regression: the Laravel development server could not connect to `oauth2.googleapis.com`, `firestore.googleapis.com`, or `routes.googleapis.com` and emitted cURL error 7 for Trip start/end, Driver location, FCM OAuth, and route refresh.
- Port 8000 was owned by a PHP development-server process started in a restricted network context. Only that exact server process was stopped and Laravel was restarted outside the restricted context; XAMPP MySQL, source, accounts, and records were not restarted or cleared. Authenticated read-only verification then passed for Firebase OAuth and Google Routes, producing a 151-character Route #4 polyline with four legs.
- Existing command `routes:backfill-polylines 4 --force` regenerated Route #4 successfully. The stored `route_polyline` length is now 151. A guarded one-time sync first verified Trip #244 was ended in MySQL, then republished only its ended state to Firestore so stale Bus #2 coordinates were cleared. Both temporary scripts were deleted immediately.
- Notification history was functioning. Parent user 19 and Student user 39 had no current FCM tokens; earlier Student sends also failed during the same OAuth outage. Foreground/background handlers were present and unchanged. Physical login/permission/token registration plus a new event are still required; old history is not resent automatically.
- A real assignment gap was hardened without changing Trip behavior: Admin can no longer change/unassign a Driver's active-trip bus, assign a bus held by another active trip, archive an active-trip Driver, or permanently delete a legacy archived Driver with an active trip. Keeping the same active-trip bus while editing other Driver details remains allowed, and an inactive Driver may still finish the current trip.
- Implementation: `app/Http/Controllers/Admin/DriverManagementController.php` and `tests/Feature/AdminDriverActiveTripAssignmentTest.php`. No migration or database constraint was added. Focused verification passed 28 tests / 144 assertions across the five new assignment guards plus existing Driver Trip and Location regressions; an earlier broader run passed 49 relevant tests and hit only the known sandbox fake-upload directory permission on one unrelated private-file test. Blade compilation, Vite production build, syntax, and diff checks passed.
- [x] Local physical live-service checkpoint completed on 2026-08-04. The user verified a fresh Driver trip through Trip #250, current-location and saved-route behavior across the applicable Student/Parent/Admin views, Student wait-request/Driver-response flow, foreground/background notification delivery, Parent notification delivery, and Trip End behavior. The corresponding recent Laravel logs show successful Parent and Driver FCM sends and no recurrence of the earlier Firestore/Routes outbound-connectivity failure. Google key restrictions may now proceed. Production HTTPS retesting, including Brave, remains required later.
- False-overspeed hardening now preserves every valid location/map update while requiring official overspeed evidence to have GPS accuracy of 50 meters or better, meet or exceed the Barangay Admin's configured speed limit, and remain at or above that limit for two consecutive samples within 30 seconds. Confirmation state is short-lived cache only; MySQL remains the source of truth for confirmed events. A cache-lock timeout fails safe by skipping only the candidate and never blocking live tracking. The existing 120-second confirmed-event cooldown remains unchanged. Web and Flutter Driver send `location_accuracy_meters`; requests without accuracy can still update location but cannot create an official overspeed event.
- Browser notification readiness now distinguishes permission, service-worker readiness, and saved device registration instead of claiming that permission alone guarantees delivery. The Notifications page provides a retry action and permanent Inbox fallback; Student and Driver setup messages consume the same shared state. New web tokens are labeled by detected browser family for troubleshooting. Chrome/desktop Edge/Firefox are the supported targets, Brave remains best effort subject to Shields/privacy policy, and Safari remains Inbox fallback unless a separate Apple Web Push/APNs implementation is later authorized.
- Browser-labeled token compatibility was corrected after physical testing: legacy `web` and diagnostic labels such as `web:chrome`, `web:edge`, `web:firefox`, and `web:brave` all remain on the existing web data-only FCM payload path. Android/mobile payload behavior, recipients, Inbox records, foreground sound/toasts, and notification click targets remain unchanged. Regression coverage now prevents a future browser label from accidentally entering the mobile notification-payload branch.
- **Production HTTPS browser-push blocker:** Brave local testing currently reaches granted permission and a ready service worker but fails device-token registration. Do not claim Brave support from the local HTTP loopback test. After Hostinger HTTPS is live, retest Brave with Shields enabled and disabled, verify token registration plus foreground/background delivery, and document the result. Chrome and Edge plus the permanent Notification Inbox remain the required supported web paths; Brave may remain documented as best effort if its privacy policy still blocks FCM. Do not close the final production browser-notification checkpoint without this retest/result being recorded.
- Chrome background push, Windows banner display, and notification delivery to the registered Student were physically confirmed after Windows Do Not Disturb was disabled. A reported pair of banners was verified against MySQL as two separate official events (`bus_arrived_pickup` and `driver_response`) created/sent one second apart, not duplicate delivery; Student user 39 had exactly one `web:chrome` token. Edge device registration is also confirmed. Parent browser registration/delivery and the approved Student/Parent/Admin live-read plus current-route/location checks were subsequently physically confirmed by the user during the Trip #250 checkpoint.
- Focused Laravel location/notification regression covers weak accuracy, at-limit two-sample confirmation, single-sample rejection, cooldown, recipients, continued map updates, and readiness UI. PHP syntax, Blade cache, Vite production build, diff checks, Dart formatting, and direct analysis of the changed Flutter Driver file passed. The bounded full Flutter test runner did not initialize before its 240-second timeout and produced no test failure; repeat the full Flutter suite during the next normal Flutter/IDE verification checkpoint.

Exit condition: externally deployed rules/keys are verified, not merely assumed secure from source code.

## Phase 7 — Purchase and Hostinger environment setup

Status: `[x]` verified complete

- [x] Purchase and configure the compatible Hostinger hosting account.
- [x] Create the PHP/Laravel website rather than Website Builder.
- [x] Deploy the production MySQL-backed Laravel application.
- [x] Confirm working HTTPS, storage/runtime permissions, and the private-app/public-root layout through the live system.
- [x] Point and verify the final `schoolservicemonitoring.site` domain.

Exit condition: an empty, compatible, HTTPS-capable Hostinger environment is ready for controlled deployment.

## Phase 8 — Controlled deployment and service configuration

Status: `[~]` in progress

- [x] Upload/deploy only the approved production package.
- [ ] Install Composer production dependencies without changing locked versions unexpectedly.
- [x] Place the production `.env` and Firebase credentials in protected locations; public sensitive-path probes returned only 403/404.
- [ ] Configure writable `storage` and `bootstrap/cache` permissions.
- [ ] Run only pending migrations using `php artisan migrate --force` after confirming the target database.
- [ ] Run Laravel optimization/cache commands after final environment values are present.
- [x] Verify live login/database behavior, protected files, and generated HTTPS URLs.
- [x] Configure Hostinger SSL/HTTPS on the final domain.
- [~] Configure the scheduler cron and account for Hostinger's UTC cron schedule: one Custom cron now runs `/usr/bin/php /home/u360613743/domains/schoolservicemonitoring.site/school_service_app/artisan schedule:run` at `* * * * *`. The row is saved correctly; Hostinger View Output was blank, so retain in-progress status until execution/notification behavior is observed.
- [x] Configure/test SMTP and the chosen queue behavior: Hostinger `no-reply` is active, MX/SPF/DKIM/DMARC are healthy, and a production Laravel password-reset email was received in Gmail Inbox with the intended branded layout. Sync queue remains the verified rollout choice.
- [x] Keep a rollback package and database backup available: Hostinger daily backups include the production database and files at the 2026-08-11 22:27 restore point. Off-host downloads were completed for `u360613743_ssm_prod` (`.sql.gz`, 12.9 KB compressed) and the website files archive (`.tar.gz`, 151 MB). Build 2 is no longer available; preserve the current Build 3 APK and protected release keystore/config so the same release can be retained or rebuilt.

### Final production-data procedure

#### Private-upload quarantine deletion gate

Status: `[ ]` **BLOCKED until 2026-08-24 at the earliest and until verification passes**

- [x] On 2026-08-17, move 8 unreferenced Student ID-photo files and 1 unreferenced Parent proof-document file out of the active private-upload directories and into private local-disk directory `orphan_quarantine_20260817`. This was a reversible quarantine, not permanent deletion.
- [x] Immediately verify the active production files against current production database references: Student files=53/referenced=53/orphans=0/missing=0; Parent files=1/referenced=1/orphans=0/missing=0.
- [ ] After 2026-08-24, have a Barangay Admin open a representative sample of retained and newly registered Student documents plus the retained Parent proof document. Record that none returns missing-file, 403, or 404 errors. Every Student does not need to be contacted individually.
- [ ] Immediately before any permanent quarantine deletion, rerun the read-only active-file/reference audit and require `Student missing=0` and `Parent missing=0`.
- [ ] Permanently delete only the exact `orphan_quarantine_20260817` directory after both checks pass and the owner explicitly approves that exact deletion. Never target the active `student_id_photos` or `parent_proof_documents` directories.
- [ ] If any check fails or a document is reported missing, keep the quarantine intact and investigate/restore the exact file before further cleanup.

- [ ] Keep the local development database and its test records intact for regression testing and recovery. Do not manually empty it merely because production is starting.
- [x] Create/select a separate Hostinger production database and verify its exact name before any migration command. Live `.env` uses `u360613743_ssm_prod`; `u360613743_ssm_stage` remains separate.
- [x] Create the production schema from reviewed Laravel migrations. The live application is operating against the production schema; existing ID gaps caused by targeted test-record cleanup are valid and must not be renumbered.
- [x] Create only the minimum real bootstrap records needed to operate the system, including the real Super Admin and approved initial barangay/admin records, using a reviewed procedure and strong unique credentials. Real role accounts are already registered and under their respective owners' control.
- [ ] If production-environment smoke testing needs temporary users or operational records, give every temporary record an unmistakable test identity and keep a written cleanup list.
- [ ] Before cleanup, export a fresh production SQL backup. Remove or archive only the listed temporary records through supported UI/business operations or a separately reviewed targeted cleanup procedure. Never manually truncate related tables and never use `migrate:fresh`, `migrate:refresh`, or `db:wipe`.
- [~] Recheck users, roles, barangay scope, uploads, trips, notifications, and audit records after cleanup. Real users were deliberately retained in production and test routes/buses were removed; final five-role ownership/scope observation remains scheduled for the first official operation.
- [x] Official registration is already open and real users exist. From this checkpoint onward, all new operational data must come from real users or authorized admins, and destructive database-wide cleanup, ID renumbering, `migrate:fresh`, `migrate:refresh`, and `db:wipe` are permanently prohibited.

Exit condition: the temporary production site is healthy and all scheduled/external services operate correctly.

## Phase 9 — Production regression, domain cutover, and handoff

Status: `[ ]` pending

- [ ] Smoke-test Welcome, registration, login, privacy, notifications, and profile.
- [ ] Test Student, Parent, Driver, Barangay Admin, and Super Admin roles.
- [ ] Test same-barangay/ownership restrictions and private file access.
- [ ] Test live map, Firestore, FCM, Google Routes, camera, QR/non-QR boarding, waiting actions, and trip controls.
- [ ] Test scheduler, delayed-bus alerts, email, logs, pagination, archive/restore, and mobile layout.
- [~] Test the signed Flutter APK against the production API. Build 3 login/Maps/Driver location submission work on a real phone; cold start, logout, screen-off, GPS/network recovery, full Trip lifecycle, and all-role observation remain pending.
- [x] The final `schoolservicemonitoring.site` domain is live on HTTPS.
- [x] Re-test SSL, sensitive-path denial, Maps browser referrers, Firebase authorized domains, Android package/SHA/API restriction, and production email after cutover. Cookie/session behavior remains part of the Monday role regression rather than an external-service blocker.
- [~] Record production backup, recovery, renewal, monitoring, credential rotation, and maintenance procedures. Hostinger daily restore points plus downloaded off-host database/files backups and the separate protected keystore backup are confirmed; Google/Firebase key-rotation rehearsal and routine monitoring ownership remain pending documentation.
- [ ] Resume the deferred Super Admin module-by-module visual polish after production stability unless required before defense.

Exit condition: production is validated on the final domain and can be maintained or rolled back using documented procedures.

## Post-Phase 9 — Safe local tool/cache cleanup gate

Status: `[ ]` BLOCKED until production proof is complete

This is a reminder and release gate, not a current deletion instruction. Do not uninstall or delete the Firestore testing toolchain, Flutter build output, or deployment rehearsal while Phase 6-9 verification is still in progress. Cleanup becomes eligible only after all of the following are true:

- [ ] The hardened Firestore rules were deliberately published and approved Student, Parent, and Barangay Admin live reads were verified; unauthenticated, cross-barangay, pending/rejected/inactive, unsupported-role, unknown-path, and client-write checks remain denied.
- [ ] The Laravel site is stable on Hostinger HTTPS and every role completed the Phase 9 production regression checklist.
- [ ] The signed Flutter release was tested on a real Android phone against the production HTTPS API.
- [ ] A fresh Git commit/remote copy preserves all tracked source/config/test files, and required APK/AAB artifacts plus keystore backups are stored separately.
- [ ] A fresh production database backup and the documented deployment rollback package exist.

### Safe/regeneratable local cleanup candidates after the gate passes

- [ ] Laravel `node_modules/` — generated dependency installation; restore with `npm ci`. This can also remove the local copies of `firebase-tools`, `firebase`, and `@firebase/rules-unit-testing` without removing their reproducible declarations.
- [ ] Firebase Emulator download cache `C:\Users\thirdee\.cache\firebase\emulators\cloud-firestore-emulator-v1.22.0.jar` — generated testing software; Firebase CLI downloads it again when a future emulator test needs it.
- [ ] Flutter `C:\xampp\htdocs\school_service_mobile\build\` — generated build output and the largest disposable cache. Preserve any required signed APK/AAB somewhere safe first; regenerate using the documented Flutter build command.
- [ ] Flutter `C:\xampp\htdocs\school_service_mobile\.dart_tool\` — generated tool cache; restore with `flutter pub get`. Remove only while Flutter/IDE processes are stopped.
- [ ] Laravel generated Blade/cache/session/log contents under `storage/framework/` and `storage/logs/` — clear only using reviewed Laravel cache commands and never remove tracked `.gitignore` placeholders. Clearing local sessions logs local browsers out but does not delete accounts.
- [ ] Git-ignored `storage/framework/testing/deployment-rehearsal/` — delete only after the exact deployed/rollback archives have been preserved and the Hostinger split layout has passed production verification.

### Keep permanently; these are not cleanup junk

- `firestore.rules`, `firebase.json`, `tests/firestore/`, `package.json`, and `package-lock.json` must remain tracked. They are the reproducible Firestore security specification and regression suite.
- Laravel/Flutter source tests must remain in the repositories. They are small maintenance assets and are excluded from the production upload package.
- Do not uninstall the Firestore dev dependencies from `package.json` merely to reduce the working-folder size. Keeping them in `devDependencies` does not place them in the approved production package; deleting `node_modules/` is the reversible space-saving action.
- Keep production APK/AAB releases, Android keystore and its separate backup, database backups, deployment rollback archives, and recovery documentation in protected non-public locations.

### Never treat these as routine cleanup targets

- Never delete application source, migrations, production `.env`, the production Firebase service credential, private user uploads, keystores, real-user database records, audit records, or production backups through this cleanup checklist.
- Never run `migrate:fresh`, `migrate:refresh`, `db:wipe`, broad table truncation, or an unreviewed recursive deletion after real-user use begins.
- Resolve every cleanup target to its exact absolute path, confirm it is a known generated/cache location, back up required artifacts, and rerun the relevant Laravel/Firestore/Flutter checks afterward.

Exit condition: only reproducible generated local caches have been removed, permanent source/test/credential/backup assets remain protected, and production behavior is unchanged.

## Deferred Super Admin visual backlog

Status: `[ ]` pending after production readiness

1. Replace six native confirmation dialogs with local Bootstrap modals.
2. Refine the combined Barangay/Admin Management page without changing its restrictions or maintenance tools.
3. Align Edit Barangay and Edit Admin with the Super Admin shell.
4. Review Barangay Summary mobile/table presentation.
5. Perform the final Super Admin Dashboard consistency pass.
