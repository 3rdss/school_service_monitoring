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

Status: `[ ]` pending

- [ ] Define named rate limiters for mobile login, Student registration, Parent registration, and Contact Request submission.
- [ ] Apply reasonable per-IP/per-identity limits and return understandable retry messages.
- [ ] Add tests for allowed requests, exhausted limits, reset windows, and unaffected authenticated workflows.
- [ ] Wrap Student registration database writes in a transaction.
- [ ] Remove a newly uploaded Student ID file if registration fails.
- [ ] Wrap Parent registration database writes in a transaction.
- [ ] Remove a newly uploaded Parent proof file if registration fails.
- [ ] Test duplicate email, Student ID, parent linkage, upload validation, and simulated write failures.

Exit condition: public endpoints resist basic flooding and registration cannot leave partial database/file records.

## Phase 2 — Flutter credential and release security

Status: `[ ]` pending

- [ ] Add `flutter_secure_storage`.
- [ ] Move the Sanctum bearer token out of SharedPreferences.
- [ ] Keep only non-sensitive UI preferences in SharedPreferences.
- [ ] Clear secure credentials on logout, invalid token, and account deactivation.
- [ ] Verify cold-start session restoration and logout behavior.
- [ ] Confirm signing files remain ignored and create the protected release keystore.
- [ ] Configure the production API base URL through `--dart-define` using HTTPS.
- [ ] Build and test a signed release APK; do not use localhost, LAN HTTP, or ngrok.

Exit condition: the production APK stores credentials securely and communicates only with the production HTTPS API.

## Phase 3 — Critical workflow concurrency and idempotency

Status: `[ ]` pending

- [ ] Harden QR boarding confirmation with a transaction/row lock and duplicate-safe response.
- [ ] Harden non-QR boarding confirmation.
- [ ] Harden trip start, departure, and trip end.
- [ ] Harden driver waiting-state response and completion where retries can duplicate work.
- [ ] Add database constraints or idempotency keys only where the business rule is unambiguous.
- [ ] Add double-submit and multi-request regression tests.
- [ ] Reconfirm audit logs and notifications are not duplicated incorrectly.

Exit condition: simultaneous or retried requests cannot create conflicting trip, boarding, or waiting records.

## Phase 4 — Safe web hardening

Status: `[ ]` pending

- [ ] Add and test safe basic response headers: `X-Content-Type-Options`, `X-Frame-Options`, and `Referrer-Policy`.
- [ ] Add only the Permissions Policy directives that do not block required camera/geolocation behavior.
- [ ] Defer strict CSP until Google Maps, Firebase, FCM, inline scripts, camera, and geolocation sources are inventoried.
- [ ] Recheck logs for passwords, bearer tokens, full FCM tokens, service credentials, and unnecessary precise GPS data.
- [ ] Verify private-file responses remain authorization-protected and `no-store`.
- [ ] Run the full regression suite again.

Exit condition: basic browser hardening is active without breaking required web features.

## Phase 5 — Production configuration and deployment package

Status: `[ ]` pending

- [ ] Update `.env.example` with required variable names and safe placeholders only.
- [ ] Prepare a separate production `.env` checklist; never commit the real production `.env`.
- [ ] Set production mode, debug off, HTTPS application URL, Manila timezone, warning-level daily logs, and secure cookies.
- [ ] Choose session/cache drivers based on one-server Hostinger behavior; database drivers are optional, not mandatory.
- [ ] Keep `QUEUE_CONNECTION=sync` for the controlled rollout unless a tested worker/cron strategy exists.
- [ ] Prepare a deployment manifest that excludes SQL dumps, local `.env`, Git, logs, tests, Node modules, private local uploads, and local Firebase credentials.
- [ ] Build Vite assets locally and install Composer production dependencies with the lock file.
- [ ] Verify Laravel 12 PHP 8.2+ and required extensions.
- [ ] Decide the Hostinger directory layout so only Laravel's public entry point is web-accessible.
- [ ] Prepare maintenance-mode, migration, cache, health-check, and rollback commands.

Exit condition: a reproducible production package and configuration checklist exist without secrets or public private files.

## Phase 6 — External service verification

Status: `[ ]` pending

- [ ] Inspect deployed Firestore Security Rules in Firebase Console.
- [ ] Require authenticated same-barangay reads and deny client writes.
- [ ] Verify Laravel service-account write behavior and store credentials outside public access.
- [ ] Restrict the browser Maps key by production referrer and required APIs.
- [ ] Restrict the backend Routes key to the required API and strongest Hostinger-compatible restriction.
- [ ] Restrict the Android Maps key by package name and production signing SHA-1.
- [ ] Set Google/Firebase quotas, billing alerts, and authorized domains.
- [ ] Configure and test production SMTP.
- [ ] Document key rotation and credential ownership.

Exit condition: externally deployed rules/keys are verified, not merely assumed secure from source code.

## Phase 7 — Purchase and Hostinger environment setup

Status: `[ ]` pending

- [ ] Verify the exact checkout term, total price, taxes, renewal, refund terms, and domain conditions before paying.
- [ ] Select a Web Premium-or-higher plan only after confirming PHP, SSH, MySQL, cron, storage, database, and worker limits.
- [ ] Add an empty PHP website or temporary domain, not Website Builder.
- [ ] Select PHP 8.2 or newer and verify required extensions.
- [ ] Create the production MySQL database/user and record credentials securely.
- [ ] Confirm SSH, Composer, file permissions, backups, SSL, and cron are available in hPanel.
- [ ] Do not point the final domain yet.

Exit condition: an empty, compatible, HTTPS-capable Hostinger environment is ready for controlled deployment.

## Phase 8 — Controlled deployment and service configuration

Status: `[ ]` pending

- [ ] Upload/deploy only the approved production package.
- [ ] Install Composer production dependencies without changing locked versions unexpectedly.
- [ ] Place the production `.env` and Firebase credentials in protected locations.
- [ ] Configure writable `storage` and `bootstrap/cache` permissions.
- [ ] Run only pending migrations using `php artisan migrate --force` after confirming the target database.
- [ ] Run Laravel optimization/cache commands after final environment values are present.
- [ ] Verify `/up`, login, database, private files, and generated HTTPS URLs.
- [ ] Configure Hostinger SSL/Force HTTPS and secure session cookies.
- [ ] Configure the scheduler cron and account for Hostinger's UTC cron schedule.
- [ ] Configure/test SMTP and the chosen queue behavior.
- [ ] Keep a tested rollback package and database backup available.

### Final production-data procedure

- [ ] Keep the local development database and its test records intact for regression testing and recovery. Do not manually empty it merely because production is starting.
- [ ] Create/select a separate Hostinger production database and verify its exact name before any migration command.
- [ ] Create the production schema from reviewed Laravel migrations. Do not import the local test-data SQL dump by default and do not run sample/demo seeders.
- [ ] Create only the minimum real bootstrap records needed to operate the system, including the real Super Admin and approved initial barangay/admin records, using a reviewed procedure and strong unique credentials.
- [ ] If production-environment smoke testing needs temporary users or operational records, give every temporary record an unmistakable test identity and keep a written cleanup list.
- [ ] Before cleanup, export a fresh production SQL backup. Remove or archive only the listed temporary records through supported UI/business operations or a separately reviewed targeted cleanup procedure. Never manually truncate related tables and never use `migrate:fresh`, `migrate:refresh`, or `db:wipe`.
- [ ] Recheck users, roles, barangay scope, uploads, trips, notifications, and audit records after cleanup. Confirm that no real-user record was created before declaring the database ready for official implementation.
- [ ] Open official registration/use only after the clean-production checkpoint is recorded. From that point onward, all new operational data must come from real users or authorized admins, and destructive database-wide cleanup is permanently prohibited.

Exit condition: the temporary production site is healthy and all scheduled/external services operate correctly.

## Phase 9 — Production regression, domain cutover, and handoff

Status: `[ ]` pending

- [ ] Smoke-test Welcome, registration, login, privacy, notifications, and profile.
- [ ] Test Student, Parent, Driver, Barangay Admin, and Super Admin roles.
- [ ] Test same-barangay/ownership restrictions and private file access.
- [ ] Test live map, Firestore, FCM, Google Routes, camera, QR/non-QR boarding, waiting actions, and trip controls.
- [ ] Test scheduler, delayed-bus alerts, email, logs, pagination, archive/restore, and mobile layout.
- [ ] Test the signed Flutter APK against the temporary production API.
- [ ] Point the final domain only after temporary-domain approval.
- [ ] Re-test SSL, redirects, cookies, Maps referrers, Firebase authorized domains, Android API, and email after cutover.
- [ ] Record production backup, recovery, renewal, monitoring, credential rotation, and maintenance procedures.
- [ ] Resume the deferred Super Admin module-by-module visual polish after production stability unless required before defense.

Exit condition: production is validated on the final domain and can be maintained or rolled back using documented procedures.

## Deferred Super Admin visual backlog

Status: `[ ]` pending after production readiness

1. Replace six native confirmation dialogs with local Bootstrap modals.
2. Refine the combined Barangay/Admin Management page without changing its restrictions or maintenance tools.
3. Align Edit Barangay and Edit Admin with the Super Admin shell.
4. Review Barangay Summary mobile/table presentation.
5. Perform the final Super Admin Dashboard consistency pass.
