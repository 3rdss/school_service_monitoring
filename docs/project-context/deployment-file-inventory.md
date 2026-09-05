# Deployment File Inventory

Last verified: 2026-08-11

This inventory separates files needed by the live Laravel application from files that remain useful only in the development repository. **Do not delete or upload files based only on memory. Recheck this document and the current repository before each deployment.**

## A. Required in the production application

These are required for Laravel to run or for the current web/mobile API behavior to remain complete.

- `app/` — controllers, middleware, models, services, commands, providers, and business logic.
- `bootstrap/` — Laravel application startup and generated production cache location. Keep `bootstrap/app.php` and `bootstrap/providers.php`; generated cache files may be recreated.
- `config/` — application, database, sessions, logging, mail, Firebase, privacy, features, and service configuration.
- `database/migrations/` — production database schema history. Run with `php artisan migrate --force`; never replace migrations with a local SQL test-data dump.
- `public/.htaccess` — Apache/Laravel URL rewriting and public entry routing.
- `public/index.php` — the only Laravel web entry point.
- `public/build/` — compiled local Vite/Bootstrap CSS and JavaScript. Required because production will not compile assets during ordinary requests.
- `public/images/`, `public/favicon.ico`, `public/favicon.png`, `public/robots.txt` — public brand/static assets.
- Production-only `public/downloads/` contents — versioned signed Android APK downloads intentionally published from the live website. Upload and retain these directly in the protected production/release workflow; do not track APK/AAB binaries in either the Laravel or Flutter source repository. The directory may be absent or empty in a local source checkout.
- `public/firebase-messaging-sw.js` — FCM web service worker.
- `resources/` — Blade templates and source CSS/JavaScript. Keep in the production application directory even though browsers receive compiled `public/build` assets.
- `routes/` — web, API, authentication, console/scheduler routes.
- `storage/` directory structure and tracked `.gitignore` placeholders — Laravel sessions/cache/views/logs and private uploads need writable, non-public locations.
- `artisan` — Laravel command entry point.
- `composer.json` and `composer.lock` — exact PHP dependency definition.
- `vendor/` — required at runtime. Generate using `composer install --no-dev --optimize-autoloader` on a compatible environment or upload a verified production vendor build.
- Production `.env` — required but created privately on Hostinger. It must never come from the local `.env` and must never be committed.
- Firebase service-account credential — required for server-side Firebase/Firestore/FCM operations, but it must be placed in a private non-public location referenced by production `.env`.

## B. Keep in Git/development, but do not include in the production upload package

These are not junk. They support testing, maintenance, documentation, and reproducible builds.

- `tests/` — regression coverage; keep in Git, exclude from the minimal production package.
- `docs/` — handoff, deployment plan, this inventory, and reference notes; keep in Git, exclude from public hosting package.
- `.agents/`, `AGENTS.md`, `GEMINI.md` — development-agent safety instructions; keep in Git, exclude from deployment.
- `phpunit.xml` — testing configuration; keep in Git, exclude from production package.
- `database/seeders/DatabaseSeeder.php` and `InitialUserSeeder.php` — retain for local history/development, but **never run in production** because they create sample Barangays and predictable `password123` accounts.
- `package.json`, `package-lock.json`, `vite.config.js` — reproducible frontend build inputs. Keep in Git. They may be omitted from a minimal package only after `public/build` has been generated and verified.
- `firebase.json`, `firestore.rules`, and `tests/firestore/` — reproducible local Firestore Rules source and Emulator coverage. Keep in Git, but do not place them in `public_html` or the minimal Laravel runtime package.
- `.editorconfig`, `.gitattributes`, `.gitignore` — repository hygiene; keep in Git. They are not needed by runtime hosting.
- `README.md` — repository documentation; keep in Git, exclude from minimal production package.

## C. Local-only or sensitive: never include in a deployment package

- Local `.env`, `.env.backup`, or any `.env.*` containing real values.
- `.git/` and local Git metadata.
- `.vscode/` and editor settings.
- `node_modules/` — local frontend dependencies; production uses compiled `public/build` assets.
- Local `database/database.sqlite` used for testing/development.
- `storage/logs/*.log`.
- Generated `storage/framework/cache`, `sessions`, `testing`, and `views` contents. Keep only the directory structure; Laravel regenerates contents.
- `bootstrap/cache/*.php` and temporary cache files. Laravel regenerates production caches after deployment.
- Local `storage/app/private/student_id_photos/` and `parent_proof_documents/` test files. Production starts with its own protected upload storage.
- Local `storage/app/private/firebase/` credentials.
- `public/storage` local symbolic link or copied local public-storage contents.
- Local SQL/phpMyAdmin dumps.
- Flutter keystore, `key.properties`, `.jks`, `.keystore`, signing passwords, and mobile build secrets.
- Generated APK/AAB binaries in Laravel `public/downloads/`, Flutter `build/`, or Flutter `artifacts/`. Preserve required signed releases in protected storage or attach distributable builds to an appropriate GitHub Release; do not commit them to normal source history.

## D. Former root SQL backups: cleaned after private-backup verification

The following redundant project-root recovery copies were removed on 2026-08-02 only after confirming the fresh external SQL backup and the separate private-upload backup still existed:

- `school_service_monitoring_before_db_repair.sql`
- `school_service_monitoring_recovery_2026-07-04.sql`
- `school_service_monitoring_recovery_2026-07-12.sql`

These were not runtime files and would be dangerous if exposed under a website root. The retained recovery copies are outside the Laravel workspace: `C:\Users\thirdee\Downloads\school_service_monitoring (1).sql` and `C:\Users\thirdee\OneDrive\Documents\private`. Reconfirm both before any future destructive database or upload operation.

## E. Cleanup candidates — no automatic deletion

The following were safely cleared on 2026-08-02 after exact target checks:

- Generated Blade cache files under `storage/framework/views/` (Laravel regenerated the required cache during verification).
- Local session files under `storage/framework/sessions/`; this logs out local browser sessions but does not delete users or data.
- Generated Laravel cache files under `storage/framework/cache/` and `bootstrap/cache/`.
- Local `storage/logs/laravel.log`.
- The three redundant root SQL copies listed above.
- The confirmed-empty untracked `tools/` folder.

All tracked `.gitignore` directory placeholders were preserved. Application boot, Blade caching, focused HTTP/security tests, Vite production build, and external-backup existence checks passed after cleanup. None of these deletions touched Laravel/Flutter source, database tables, users, migrations, private external backups, or production assets.

## F. Files that must not be deleted

- Do not delete `public/build`; it contains the local/offline Bootstrap design bundle.
- Do not delete `public/.htaccess` or `public/index.php`.
- Do not delete `storage/` placeholder files/directories; Laravel needs writable runtime paths.
- Do not delete migrations after they have been used.
- Do not delete controllers, models, routes, Blade views, configuration, services, or middleware merely because their feature is hidden by a feature flag.
- Do not delete tests or documentation from Git merely because they are excluded from production.
- Do not delete the sample seeders without a separate decision; prevent production execution instead.

## G. Production package safety rule

Never use **Select all → ZIP the whole project folder**. Build the package from an explicit allow/exclude manifest, verify its contents, and ensure only Laravel's `public` entry point is web-accessible. The live `.env`, private uploads, Firebase credential, logs, backups, and application source must remain outside the public web root.
