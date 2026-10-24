# Flutter Signed-Revision Mirror Backlog

## Panel feedback follow-up - 2026-10-25 (Laravel web only; no Flutter change required)

- Live phone/email form feedback, the Driver form layout, the greyed-out bus picker, license OCR Clear Selection, the 6th Year option, and pending-owner proof viewing are web-form changes. No mobile API payload or rule changed, and Flutter has no registration or Driver management screens.
- The new `POST /account/email-availability` endpoint is web-only (session + CSRF); Flutter does not call it.
- Verification state: no Flutter file was changed or tested.

## Panel feedback round - 2026-10-23 (Laravel implemented locally; Flutter not started)

- **Laravel status:** Students, Parents, and Drivers (not only Company Admins) must confirm their email before logging in. Existing accounts were marked confirmed by a one-time migration.
- **API dependency (no new fields):** `POST /api/mobile/login` returns 422 with an `email` message for an unconfirmed Student/Parent/Driver: "Your email address has not been confirmed yet. ... use Resend confirmation email on the website Log In page." Routes behind `mobile.active` return 403 with the same `message` if an account becomes unconfirmed (for example after an email change).
- **Required Flutter work:** show the Laravel `email` error as-is on Login for every role; on a 403 with this message, sign out locally and return to Login with the message. Optionally add a "Resend confirmation email" link that opens the website Log In page.
- **Not affected:** Driver `address` and the Trip History changes are web-only; no payload changed.
- **Verification state:** no Flutter file was changed or tested.

## Panel Step G checkpoint - 2026-10-22 (Laravel web only; no Flutter change required)

- Company Admin web Driver create/edit gained a License Expiry Date (expired licenses rejected) and an on-device license OCR assistant. Driver management is web-only and no API payload changed (the mobile Driver dashboard still returns only `license_number`), so there is no Flutter work for this step. If Flutter later shows Driver license details, add `license_expiry_date` to the API additively first.

## Panel Step F checkpoint - 2026-10-22 (Laravel web only; no Flutter change required)

- Company Admin web Trip History gained quick date ranges, a period summary, per-date overspeed badges, and a boarding log. No API or payload changed, so there is no Flutter work for this step.

## Panel Step E checkpoint - 2026-10-22 (Laravel web only; no Flutter change required)

- Super Admin Company and Company Admin creation moved to dedicated web pages with sidebar sub-links. No API, payload, or mobile route changed, so there is no Flutter work for this step.

## Panel Step D checkpoint - 2026-10-22 (Laravel implemented locally; Flutter not started)

- **Laravel status:** a Company Admin must confirm their email (signed 72-hour link) before logging in. Existing Company Admins were marked confirmed by a one-time migration. When the Super Admin changes a Company Admin's email, it must be confirmed again and that admin's mobile tokens are revoked.
- **API dependency (no new fields):** `POST /api/mobile/login` returns 422 with an `email` validation message ("Your email address has not been confirmed yet. ...") for an unconfirmed Company Admin, and creates no token. Any route behind `mobile.active` returns 403 JSON with the same `message` if the admin's email becomes unconfirmed.
- **Required Flutter work:** show the Laravel `email` error text on the Login screen as-is (it already displays credential errors the same way); on a 403 with this message from an admin endpoint, sign out locally and return to Login showing the message. No confirmation screen or link handling is needed in the app (the link opens in the browser).
- **Exclusions:** no Flutter email-change or resend UI; Profile email for Company Admins is Super Admin-managed.
- **Verification state:** no Flutter file was changed or tested.

## Panel Step C checkpoint - 2026-10-22 (Laravel implemented locally; Flutter not started)

- **Laravel status:** Student IDs now accept 4-30 letters, numbers, and hyphens with at least one number (for example `202312345`, `2024-00123`, `HS-2026-001`); Laravel trims and uppercases them. Students can be College (Course + Year Level) or High School (`grade_level` such as `Grade 9` or `Grade 11 - STEM`).
- **API dependency (additive):** the `POST /api/mobile/login` student payload, the mobile Student dashboard student payload, and the mobile Parent dashboard linked-student payload gained `education_level` (`college` or `high_school`; legacy rows return `college`) and `grade_level` (null for College). Existing `course`/`year_level` keys are unchanged (null for High School).
- **Required Flutter work:**
  1. Driver Non-QR manual boarding: the Student ID field must accept letters and hyphens (text keyboard with character capitalization, max 30), and must not block or strip non-digits. Show Laravel's `student_id_number` validation message.
  2. Student and Parent screens that show Course/Year: when `education_level == 'high_school'`, show Education Level "High School" and the Grade Level instead; otherwise keep Course/Year. Treat a missing `education_level` as College for older servers.
- **Exclusions:** Student/Parent registration stays web-only; there is no Flutter write path for education fields.
- **Verification state:** no Flutter file was changed or tested.

## Panel Step B checkpoint - 2026-10-22 (Laravel implemented locally; no Flutter change required)

- Laravel now accepts common Philippine mobile formats (`0917 123 4567`, `0917-123-4567`, `+63 917 123 4567`, `639171234567`) and stores `09XXXXXXXXX`. Email rules are unchanged.
- No mobile API accepts a contact number (mobile responses only return the stored `09XXXXXXXXX` value), so no Flutter work is required. If a future Flutter form submits a contact number, Laravel remains the authoritative normalizer; the app may mirror the same display normalization.
- Verification state: no Flutter file was changed or tested.

## Panel Steps A and A.1 checkpoint - 2026-10-22 (Laravel implemented locally; Flutter not started)

- **Step A (expired Business Permit):** Laravel web Company Admin dashboard now shows a danger alert while the Company's recorded Business Permit expiry date is past. The mobile admin dashboard response gained two additive fields under `dashboard.barangay`: `business_permit_expiry_date` (`Y-m-d` or null) and `business_permit_expired` (bool). Existing keys are unchanged.
- **Required Flutter work:** on the Company Admin mobile dashboard, show a clear, non-dismissable-for-the-session warning card when `business_permit_expired` is true ("Business Permit expired on <date>. Please submit the renewed permit to the Super Admin."). Treat a missing field as false for older servers. No Flutter write path exists for permits; Company create/edit, owner name, contact number, and permit validation remain Super Admin web-only.
- **Step A.1 (owner name/contact/Code):** web-only Super Admin Company forms; no mobile API or Flutter change required.
- Verification state: Flutter project and SDK were not available on this PC; nothing in Flutter was changed or tested.

## Morning Depart for School checkpoint - 2026-10-19 (implemented locally; build/device acceptance pending)

- Flutter Driver Trip Controls now show `Depart for School` only for an active outbound Trip. The action posts to Laravel `/driver/trips/depart-for-school`, records busy/success/already-recorded state, and refreshes the dashboard. It consumes additive `active_trip.departed_for_school`; the existing return departure action and parser remain unchanged.
- Laravel writes the audit event and sends a distinct Company-scoped notification, then updates the existing Firestore live status to `departed`; later GPS updates retain that status. Student and Parent already display the server/Firestore `departed` state. Wait Request state is not changed or closed.
- Flutter format passed, focused `driver_navigation_test.dart` passed 3 tests, and targeted Dart analysis reported no issues. Full-project analyzer initially stalled; targeted analysis passed. Local debug APK build succeeded at `C:\xampp\htdocs\school_service_mobile\build\app\outputs\flutter-apk\app-debug.apk`; installation, real-device check, and manual notification delivery check remain pending. No dependency, database/migration, API auth, Firebase config, or direct Flutter Firestore write was added.

## Driver QR wording checkpoint - 2026-10-19 (implemented locally; verification partial)

- Laravel Driver QR form no longer shows 64-character guidance; backend retains exact 64-character validation. Invalid length/unknown QR says 'QR is invalid or not registered.' Expired/inactive QR asks the Student to show their current QR. A recognized QR from another Company says 'No Student in this Company is registered with this QR.' Boarding and credential rules remain enforced. Laravel-focused suite passed 21 tests / 215 assertions using isolated SQLite `:memory:`.
- Flutter `lib/src/features/driver/driver_qr_validation_screen.dart` no longer rejects non-empty manual/scanned tokens locally by length, allowing Laravel's response to appear. Its input hint no longer mentions 64 characters. Empty input still prompts the Driver; valid tokens and distinct expired/inactive/used responses remain server-controlled. Laravel distinguishes unknown QR from a recognized QR registered under another Company.
- Flutter `dart format`, `flutter analyze --no-pub`, focused tests, and even `flutter --version` did not return output within the available tool window and were stopped; no Flutter verification is claimed. Manual device/API acceptance remains pending. No API contract, database, dependencies, build config, or Firestore behavior changed.

## Owner panel follow-up plan - 2026-10-19 (remaining items pending)

- **Driver next Trip direction (Laravel implemented locally 2026-10-19):** the Laravel web and mobile dashboard endpoints now suggest the opposite direction from the latest started Trip scoped to the same Company, Driver, and assigned Bus; no-history behavior retains the existing schedule suggestion. The response fields are unchanged. Existing Flutter `TripDirectionSuggestion` parsing and Start Trip dialog already read `direction`, `label`, `highlight`, and `message`, prefill the suggested direction, and allow the Driver to change/confirm it. No Flutter source edit or APK rebuild is required for this server-only value change. Manually verify with the current app against the updated Laravel API; analyzer/widget/build/device verification was not run for this step because Dart code did not change.
- **Wait Request location lifecycle:** deferred by the owner due to deadline and GPS/database/testing risk. The Student's current location is checked at request time but not persisted; Laravel recognizes reliable bus arrival samples but has no persisted pickup-radius exit transition. Keep Laravel authoritative and the existing Cancel Request and timer behavior. Do not implement a client-side inferred closure or claim Flutter parity until an API lifecycle design is approved.
- **Morning Depart for School:** owner-promoted and implemented locally; see the checkpoint at the top of this mirror. It remains a manual outbound Trip-level audit/notification/live-status action, distinct from Start Trip and the return departure, and does not close Wait Requests. Local debug APK is built; device acceptance remains pending.

- **Driver QR wording (implemented locally 2026-10-19; manual/API verification pending):** no visible 64-character guidance; Laravel retains exact-size validation, gives unknown QR a generic invalid/not-registered response, and gives a recognized QR from another Company a Company-specific response. Flutter forwards non-empty scans to Laravel. No auth, credential, or boarding rule change is intended.
- **Wait Request location lifecycle:** review Flutter Student/Driver status handling for server-reported closure when the Bus departs the relevant pickup radius or the Student leaves it. Laravel must remain authoritative; no client-side Firestore writes or fabricated local closure. Exact API/lifecycle contract is pending Laravel design.
- **Driver next Trip direction:** when starting a new Trip, mirror Laravel's suggestion/default opposite to the Driver's last started direction; preserve schedule/manual fallback when history is absent and existing correction policy. No direct Flutter-owned business rule or database write.
- Laravel Trip History daily report is implemented locally as a date-first web report: one report per service date with a consolidated one-row-per-Student Morning/Afternoon boarding matrix with separate Student, Date, and Time columns and period/pattern columns when applicable, plus separate Morning and Afternoon Trip sections with boarders, Trip-linked Wait Request history and Audit Logs, totals, filters, and matching print. The Time column labels each boarding time by period. Web/print Trip Activity Logs use the same Date, Time, Performed By, Action Taken fields as Student Activity History. No Flutter report UI or API was required or changed. Manual browser/print acceptance remains pending.
- Student Activity History now displays Date, Time, Performed By, and Action Taken on the Laravel web Student detail page. Actor labels use existing Student/Driver relations or a safely recognized admin name in existing action descriptions; unresolved historical attribution displays `Not recorded`. No database/API/Flutter change is required for this web-only presentation step. Focused Laravel tests passed; manual browser/mobile-width acceptance remains pending.
- Driver QR wording and next Trip direction have Laravel implementations recorded above; the previously described Flutter QR change remains unverified, while direction requires no Dart edit because the existing model/UI consume the unchanged Laravel response fields. Wait Request location lifecycle remains planned only. No Flutter source, API contract, build config, or database was changed by the Daily Trip report. The Flutter Driver source locations for later inspection are `lib/src/features/driver/driver_dashboard_screen.dart` and `lib/src/features/driver/driver_qr_validation_screen.dart`.

## Driver QR camera-permission UX - 2026-09-26

- Laravel web preserves the local-only QR image upload under `@env('local')`; production now requests camera access from Start Scanner and uses permission/device-specific recovery text that references only Manual Token Fallback.
- Flutter Driver QR uses an explicit Enable Camera & Start Scanner action with `autoStart: false`, permission-denied retry/App-settings recovery, and preserved manual token input. No API, database, Firebase, authorization, active-Trip, boarding, or scan-source contract changed.
- Automated status: Flutter formatting passed, targeted analysis found no issues, and focused permission/navigation tests passed 5 tests. Laravel isolated QR/Driver suites passed 18 tests / 231 assertions. Browser and real-Android permission acceptance remain unverified; no APK/AAB deployment was performed.

Status: Authoritative mobile handoff; Flutter project not present in this workspace  
Updated: 2026-09-20
Primary requirements: `signed-major-revision-system-scope.md`  

## Web-only Business Permit OCR note - 2026-09-25

- The optional OCR helper is limited to the Laravel Super Admin Company create/edit Business Permit field and runs locally in that web browser. It adds no API, database, authentication, storage, Driver License, Student proof, or Parent proof contract.
- No Flutter source change or parity task is required. Flutter must not independently add document OCR or upload sensitive documents to a third-party service without a separately approved requirement and privacy review.

## Purpose

This file prevents Laravel web/API revisions from being forgotten when work moves to the separate Flutter project. Every signed revision with a mobile impact must be recorded here when the Laravel side changes.

Laravel completion does not mean Flutter completion. Flutter work may begin only after inspecting the actual Flutter source, current API models/services, navigation, state management, tests, and build configuration. Do not recreate the app from scratch or overwrite more complete existing mobile logic.

## Required reading in the Flutter project

1. This file.
2. `AGENTS.md`.
3. `handoff-summary.txt`.
4. `signed-major-revision-system-scope.md`.
5. Current Laravel API routes/controllers/tests for the active module.

## Mobile navigation and UX direction

- Replace any role dashboard implemented as one very long page with focused destinations that match the role's real tasks.
- For roles with several destinations, use a clear app bar plus drawer/hamburger navigation or an equally familiar mobile pattern already compatible with the app architecture.
- Do not hide the most frequent action behind several taps. A dashboard may show concise status and shortcuts, while detailed workflows live on their own screens.
- Keep Student, Parent, Driver, Company Admin, and Super Admin navigation role-specific. Do not show inaccessible modules.
- Preserve back navigation, selected state, loading/empty/error/success feedback, keyboard-safe forms, readable touch targets, accessible semantics, and confirmation/recovery for risky actions.
- Use ordinary-user wording. Do not expose terms such as compatibility layer, backfill, tenant key, database identifier, or migration stage.
- Visual redesign must not change server authorization, workflow meanings, or stored data. Laravel remains the source of truth.

## Mirror status legend

- **Pending API**: Laravel API contract is not ready for Flutter.
- **Ready for Flutter**: required Laravel endpoint/contract exists and mobile implementation can begin.
- **Partial/inspect**: related Flutter behavior previously existed but must be re-audited against the signed revision.
- **Implemented/unverified**: code reportedly exists but build/device verification is incomplete.
- **Verified**: Flutter tests, API integration, signed build where relevant, and real-device checks passed.

## Signed revision mirror matrix

| Revision | Laravel/web status | Flutter work required | Mobile status |
| --- | --- | --- | --- |
| Company vs geographic Barangay | Focused Laravel audit completed. Provider-facing web labels and user/API messages use Company; the Super Admin summary is titled Company Operations Overview. Geographic Barangay wording and existing `barangay_id` compatibility/ownership keys remain. No Company schema was added. | Mirror the finalized provider-facing wording in Flutter, including an operations-oriented title for mixed Company counts, while retaining Barangay for geographic addresses/service areas. Reuse current server authorization and response keys; no new Company foreign key is required. Test every role screen plus forged cross-Company access. | Ready for Flutter wording update; Flutter not changed or verified |
| Structured personal names | Laravel foundation phases 1-2, all scoped web account write workflows through shared Profile, the shared web display/search/email/QR/report compatibility audit, and additive mobile-auth API reads are complete locally. Mobile login and `/api/mobile/me` now retain `name`/`profile.full_name` and additionally return nullable `first_name`, `middle_name`, `last_name`, and `suffix`. Historical names are not parsed. | When the mobile Profile workflow is placed in scope, consume the four additive fields for First Name, optional Middle Name, Last Name, and optional Suffix. Continue displaying `name`/`full_name` when components are incomplete, preserve submitted capitalization, and do not infer existing names. No mobile structured-name write endpoint is approved yet; do not invent one. | Laravel read contract ready for Flutter; mobile Profile/UI/write workflow pending; no Flutter source changed |
| Structured geographic address | Laravel has the local PSA PSGC Q2 2026 foundation and polished Super Admin Company web create/edit/list workflow, including NCR/direct-locality loading. Company codes and formatted address are saved only after server-side hierarchy validation; historical free-text Company addresses remain untouched until deliberate valid selection. Student/Parent residential address is confirmed not applicable; their existing Company assignment/selectors remain unchanged. Current dependent endpoints are session-authenticated Super Admin web routes, not a mobile API. | If a future approved Flutter Company-address workflow needs selectors, first add a scoped authenticated Laravel mobile API, preserve nullable Province and historical fallback, and test loading/retry/offline/stale/forged hierarchy behavior. Do not add Student/Parent residential-address UI or copy the Company address. Do not call PSA live or write geographic data to Firestore. | Laravel Company web foundation complete locally; manual browser acceptance pending; no Flutter source changed or verified |
| Company-scoped Bus selection | Laravel web audit is complete locally. Driver assignment, Student selection, Live Monitoring, and Trip History use same-Company lists; Student options remain available-only. Driver writes validate the submitted Bus directly against the signed-in Company and reject forged/deleted/cross-Company IDs with a field error. Labels include Bus Name and Plate Number plus workflow-relevant Route/Status context; empty states are explicit. | Consume only authorized server-returned Bus lists. Preserve available-only Student selection, readable labels and empty/selected/error states, and forged cross-Company rejection. Do not infer a duplicate Company ownership model. | Laravel web complete locally; Flutter implementation/verification still pending and not changed |
| Driver schedule visibility | Laravel web and mobile Driver dashboards now return only the active Trip Route schedule, or the assigned Bus Route schedule when no Trip is active. Company Admin Schedule Management still shows all authorized Company schedules. | Mirror the server-provided filtered schedule list; do not fetch or locally expose every Company/Barangay schedule. Show a clear no-schedule state when the Driver has no operational Route. | Ready for Flutter |
| Verified Student direct QR boarding | Laravel web live-camera scanning now sends the decoded QR directly to the existing locked/validated boarding endpoint and shows the confirmed result. Manual token/image and non-QR Student-ID fallbacks retain review/confirmation. The server now derives the recorded method from the verified credential: dynamic=`qr`, reusable=`qr_reusable`, and only Student-ID fallback=`manual`, regardless of how a QR token was supplied. The existing mobile boarding endpoint performs the authoritative write with active-account, approval, active-Trip, Company scope, QR validity, duplicate, audit, and notification protections. Historical `manual` rows were not reclassified. | Update the Flutter camera success path to call the direct boarding endpoint without a second confirmation, then show a concise success/error result. A typed/pasted valid QR token may retain explicit review, but must still display and report as QR; reserve Manual Confirmation for the Student-ID fallback. Re-test inactive/unapproved/wrong-scope/no-active-Trip/reused/duplicate cases and real-device camera behavior. | Laravel web/API contract ready; Flutter source not changed or verified |
| Wait Request countdown/expiry | Laravel/MySQL lifecycle is implemented locally. Existing waiting-state responses remain compatible and now add nullable `lifecycle_status`, `expires_at`, `server_time`, `remaining_seconds`, and `is_writable`. Wait 5/10 expiry is derived from the locked server response time. Student status and Driver snapshot polling reconcile due expiry and exclude closed rows while preserving history. | Flutter Batch 3 now consumes the Student status lifecycle fields, shows pending and timed-wait states, derives its countdown only from server values, re-fetches at zero and on foreground resume, and retains light polling. It never locally claims expiry. The current Student status response does not expose a general latest closed lifecycle record, so dedicated expired/cancelled/boarded/completed/Trip-ended/deactivated post-closure labels remain a documented API gap rather than fabricated client state. Driver mirroring remains pending. | Student Flutter implemented locally; formatting/diff passed; analyzer/tests/build/device verification UNVERIFIED; closed-state API gap documented |
| Typed Wait Request conversation | Laravel request-scoped message storage and authenticated Student/Driver endpoints are implemented locally: `GET/POST /api/mobile/student/waiting-states/{id}/messages` and Driver equivalent. Payloads contain sender role/name, escaped-as-text message content, sent/read timestamps, `is_mine`, unread state, and request writability. Sends are max 1,000 characters, rate-limited, notification-deduped by request/message/recipient, and rejected after closure or context mismatch. | Student Flutter Batch 4 now provides one focused active-Wait-Request Messages screen with request context, eight-second/foreground refresh, plain-text bubbles, loading/empty/error/retry states, a bounded keyboard-safe composer, and server-controlled read-only closure. `I'm Here`, general chat, HTML, and attachments remain excluded. Driver Flutter mirroring and real notification-tap/device behavior remain pending. Current Laravel replacement behavior can cancel the active row and create a new request on repeat/cross-Bus/action-change submission; that cross-client policy gap is documented separately and was not hidden inside Flutter. | Student Flutter implemented locally; formatting/diff passed; analyzer/tests/build/device UNVERIFIED; Driver mirror and lifecycle-policy decision pending |
| Student activity/history/trips | Laravel Company Admin web now has a same-Company Student details/activity destination using existing Audit Logs and Wait Request history, with Student Trips in a distinct boarding-linked table and Date/Time shown separately. No mobile API was added. | Create an organized Student detail/activity destination only after a scoped authenticated Laravel API is approved; keep Trips in a separate list/table-equivalent screen, show date and time clearly, and avoid one long mixed page. Preserve same-Company authorization and historical records. | Laravel web implemented locally; Pending API/Flutter |
| Driver license document | Laravel web Company Admin create now requires a private JPG/JPEG/PNG/PDF license file up to 10MB; edit can safely add or replace one while legacy Drivers remain editable. Only the same-Company Admin may use the authenticated web file route; Driver and Super Admin have no visible license-document workflow. No mobile upload/download API was added. | Add private upload/select/replace/status UI only after a scoped authenticated Laravel API and role need are approved. Never expose public file URLs or use Firebase Storage for this sensitive document. | Web complete locally; mobile API/UI pending |
| Driver action icons/status | Web Driver actions use compact accessible icon controls for Edit, Deactivate/Activate, Archive, Restore, and Delete. The quick status action has confirmation, same-Company authorization, synchronized User/Driver state, normal token revocation, and preserves finish-current-Trip access for an already active Trip. | If Driver management enters approved mobile scope, add the same understandable status control through an authorized Laravel API; use touch-friendly controls with semantics and preserve confirmation, ownership, token revocation, and active-Trip completion behavior. | Web complete locally; mobile scope/API pending |
| Company Logs/Reports/metrics | Laravel Company Admin web now provides date-filtered, explicitly defined Company-scoped summaries and bounded details for Trips/tracking sessions, QR boarding attempts, Wait Requests, notifications, overspeed, stale-location incidents, and scoped measured successes/failures. QR rejections are prospectively instrumented without storing tokens; historical failures are not fabricated. Audit Date/Time and printable reports are consistent. No reporting API was added. | Provide role-appropriate summaries/details only after an authenticated scoped reporting API and mobile reporting scope are approved. Reuse the Laravel metric definitions and never calculate authoritative counts only on-device. | Laravel web implemented locally; Pending API/Flutter |
| Company Business Permit / operating authorization | Laravel Super Admin web now stores the panel-confirmed current LGU Business Permit (Mayor's Permit). New Company creation requires permit number, issuing LGU, expiry date, and one private local-disk JPG/JPEG/PNG/PDF document up to 10MB; Issue Date and Valid From are optional when absent from the document. Complete permits show a factual Recorded state, while a passed recorded expiry date is identified separately; there is no redundant manual review selector because no separate submitter/reviewer workflow exists. Nullable storage preserves historical Companies, and permit state has no automatic account, Company, registration, or Trip consequence. Only Super Admin manages/views it. No mobile API or Flutter source was added. | Do not add a Flutter upload/download screen unless an authenticated least-privilege mobile role and API are separately approved. If later approved, preserve the exact Laravel validation, private-file authorization, status/expiry wording, Company ownership, and no-public-URL rule; never use Firebase Storage. | Laravel web implemented locally; manual web acceptance pending; Pending API/Flutter |
| Email/contact/duplicate validation | Laravel web now sends one post-commit, non-secret account-created notification after authorized Company Admin creation. Pre-persistence failures and updates send nothing; mail failure preserves the account and produces a sanitized warning. This is notification only, not email verification or mailbox proof. | Mirror normalization hints and field errors returned by Laravel. Do not send this server-owned creation email from Flutter, expose a password/token, or claim syntax/delivery proves email ownership. No mobile API or Flutter implementation was added by this web gate. | Laravel web gate verified automatically; real delivery and Flutter remain unverified |
| Account details and important information | Laravel Super Admin Management is now split into focused Companies, Company Admins, Archives, and Maintenance destinations with one fixed hamburger/offcanvas navigation pattern across desktop and mobile. Existing business actions and authorization are preserved; browser/device visual evidence remains manual. | Inspect Flutter independently. Split role content into focused screens/sections, add drawer/hamburger navigation where appropriate, prioritize status and frequent tasks, and hide/collapse nonessential detail without deleting history. Do not copy the desktop layout literally. | Laravel web structure implemented; Flutter pending inspection |
| Privacy/security | Laravel Step 8 is implemented locally with manual browser acceptance pending. Existing private-file ownership rules were preserved, while Student ID, Parent School Proof, and Driver License copied-URL access now additionally requires an active, approved account and returns `nosniff`; Business Permit remains active/approved Super Admin-only. No Firebase architecture or mobile API changed. | Re-audit every revised Flutter screen for least privilege, secure token handling, screenshots/sensitive display, inactive/revoked sessions, private documents, location disclosure, and no direct Firestore writes. Do not infer that Laravel browser-header work updates Flutter navigation. | Laravel automated audit complete; web manual acceptance and Flutter inspection pending |
| Student Feedback / Reports navigation | Laravel web now provides a focused Student Feedback / Reports page while preserving the existing mobile feedback API contract, records, submission limit, notifications, status meanings, and dismiss-on-current-update behavior. The Student dashboard retains only a concise shortcut and latest status summary. No API field, schema, Firebase, or Flutter source changed. | Keep the existing mobile feedback workflow as a focused screen/destination. Do not duplicate the full submission form on the mobile dashboard; preserve the current API ownership, validation, status, dismissal, and error contracts. | Laravel web Batch 1 verified automatically; Flutter unchanged and deferred to Step 9 |
| Student authenticated navigation shell | Laravel web Student Dashboard, Feedback / Reports, My QR, Profile, Notifications, and normal authenticated Privacy now share one fixed role shell with a hamburger drawer, active destinations, notification bell, and Profile avatar. Mandatory acceptance and public/mobile-source Privacy remain intentionally restricted. This is web presentation only; no API or Flutter source changed. | Use Flutter-native role navigation rather than copying the Blade header. Retain focused Feedback and QR destinations, Notifications and Profile shortcuts, and restricted mandatory Privacy acceptance behavior. | Laravel source/automated verification complete; rendered web acceptance and all Flutter work pending |

## Previously reported Flutter functionality requiring re-verification

- Dynamic and Reusable QR mode selector was reportedly implemented in Flutter source outside this repository; real-device verification remained incomplete.
- Driver arrival/status mapping reportedly mirrors Laravel (`At Pickup`, `On the Way`, `Ended`); real-device verification remained incomplete.
- Existing mobile authentication, dashboards, notifications, maps, tracking, QR, waiting-state, feedback, and privacy APIs have Laravel regression tests, but the signed-revision UI/UX and Company changes above are not thereby complete in Flutter.

## Update contract for every Laravel revision

After each Laravel step with possible mobile impact, update one or more rows above with:

- Exact Laravel/API behavior now available.
- Exact Flutter screen/service/model/navigation change required.
- Whether an API migration or compatibility fallback remains.
- Required widget/unit/integration and real-device tests.
- Status: pending, partial, implemented/unverified, or verified.

## Flutter final verification gate

- Role navigation is understandable without developer guidance.
- No role is presented as a single excessively long page when multiple tasks exist.
- Company and geographic Barangay wording is correct everywhere.
- Laravel and Flutter validation/status messages agree.
- Cross-Company and ownership isolation is tested against forged IDs.
- Wait timer and messages recover after backgrounding/network interruption.
- QR boarding behavior matches the approved direct-scan workflow.
- Sensitive documents remain private and authorized.
- Poor connectivity, offline recovery, GPS, battery, different phone sizes, accessibility, and field conditions are tested.
- `dart format`, targeted/static analysis, Flutter tests, API integration tests, signed build checks, and real-device checks are recorded with honest results.

### Deferred structured-name mobile verification checklist

When the separate Flutter phase begins, complete these checks together rather than treating the current Laravel API work as Flutter completion:

1. Inspect the actual Flutter API models and services.
2. Consume the four nullable structured-name fields: `first_name`, `middle_name`, `last_name`, and `suffix`.
3. Preserve the existing `name` and `profile.full_name` fallback for historical accounts and incomplete structured names.
4. Test both newly structured accounts and historical accounts.
5. Run Flutter formatting, static analysis, and focused tests.
6. Verify the revised flows on a real phone.

Current status: deferred to the Flutter phase; no Flutter source or device verification has been performed by the Laravel API compatibility step.
Web Step 8 Student navigation note (2026-09-20): Laravel now uses a combined Schedule/Announcements drawer destination only at desktop widths where those summaries are side-by-side, and separate same-dashboard anchors below `lg` where they stack. This is web responsive behavior, not evidence that Flutter navigation has been implemented. The Student web header remains the approved interaction/sizing reference; Flutter must translate the information architecture into native mobile navigation during Step 9.
Web Step 8 Driver navigation note (2026-09-20): Laravel now has a Driver-only read-only Boarding History destination backed by existing `boarding_logs`, scoped to the authenticated Driver, Company, and matching Trip. The web Dashboard keeps the tightly connected live Trip/waiting/map/location/QR/Non-QR boarding workflow, Recent Trips, and a compact boarding-history shortcut. No separate Board Students web page is required. This does not implement a Flutter screen or change an API; Flutter must not be described as updated.
Public authentication terminology note (2026-09-21): Laravel public Welcome, Log In, and relevant transactional/status emails now use `Log In` for visible actions, `log in` as a verb, and `login` only as a noun/adjective. Provider-facing public wording uses Company while geographic Barangay/SK office wording remains. Mirror this user-facing terminology during Step 9 without renaming technical routes/controllers or claiming the Flutter source has already changed.
Web-only confirmation note (2026-09-21): Laravel's seven remaining native browser confirmations now use one shared Bootstrap confirmation presentation. This changes web presentation only; routes, authorization, archive/delete consequences, reusable-QR rotation, API contracts, and Flutter business logic did not change. Do not describe Flutter as updated, and do not copy Bootstrap markup into Flutter during Step 9; retain native mobile confirmation UX for equivalent risky actions where those actions are actually in approved Flutter scope.

## Step 9 active execution checkpoint (2026-09-21)

- The owner explicitly deferred the remaining Step 8 real-browser/device checks. They remain `UNVERIFIED`; none is treated as passed. Flutter mutation is authorized batch-by-batch without rewriting Step 8 history.
- The canonical 14-batch order and next-chat checkpoint are stored in Flutter `docs/project-context/canonical-step-9-flutter-plan.md`.
- Batch 1 is implemented locally in Flutter only: a Student-native five-destination shell (Home, Tracking, QR, Alerts/Notifications, More), lazy persistent destination state, secondary-tab Back-to-Home behavior, preserved pending/rejected Tracking/QR gates, and a More destination with read-only identity summary, approved-only Feedback / Reports, Privacy, and confirmed Log Out.
- Existing Student screens/services are reused. No Laravel route/controller/model/schema/test, API contract, database record, Firebase behavior, Student Home content, tracking calculation, QR behavior, Wait Request behavior, or non-Student role was changed.
- Exact Flutter files: `lib/src/features/home/role_home_screen.dart`, `lib/src/features/student/student_dashboard_screen.dart`, new `lib/src/features/student/student_navigation_shell.dart`, new `lib/src/features/student/student_more_screen.dart`, and new `test/student_navigation_shell_test.dart`.
- Live-tracking diagnostic: no line-level error was reproduced and `student_live_tracking_screen.dart` was not changed. Focused `dart analyze` and `flutter test` attempts repeatedly stalled with zero output; formatting passed, while analysis/tests/build/emulator/real-device checks remain BLOCKED or `UNVERIFIED`. Batch 1 must not be called verified until those gates complete.
- Stop before Batch 2. The next implementation target, only after separate authorization and Batch 1 verification, is the concise status-first Student Home split.

### Step 9 Batch 5 checkpoint (2026-09-22)

- The owner authorized the focused Student Live Tracking states batch. Flutter preserves the existing Firebase Auth/Firestore reads, Google Map, marker animation, route geometry, ETA and freshness calculations, shared selected-Bus context, and Parent preview behavior.
- Student Tracking removes its duplicate in-body heading and adds explicit recovery for dashboard-context loading, Firebase connection, Firestore stream failure, and no-location-yet states. A server-reported ended Trip now clearly presents the last received location instead of claiming that the Bus is still updating.
- No Laravel route/controller/model/schema/API/database record, Firebase configuration/rule/write, map calculation, new permission, or connectivity dependency changed. Student device-location permission denial is not shown because the read-only Student map does not request device location and keeps `myLocationEnabled: false`.
- Focused Trip-ended parsing coverage was added. Formatting and diff checks passed, but focused analysis/tests again stalled silently during bounded 30-second attempts. Automated tests, Android build, emulator, and Batch 5 real-device state verification remain `UNVERIFIED`. Step 8 manual checks also remain deferred and `UNVERIFIED`. Stop before Batch 6 unless separately authorized.
- Android screenshot follow-up removed redundant successful/fresh-location banners from the focused Student Tracking page, replaced generic Selected Bus inventory status with the existing API-provided Driver name, and changed ended-without-location presentation from an active GPS wait to `No location recorded` / `Trip Summary`. The compact shared Parent/legacy preview and all tracking calculations remain unchanged.

### Step 9 Batch 6 checkpoint (2026-09-22)

- Owner authorized the Student QR contract/presentation batch. Flutter preserves the existing Laravel Dynamic and Reusable QR endpoints, payloads, two-minute Dynamic lifetime, Reusable credential behavior, Driver validation, and one-boarding-per-active-Trip enforcement.
- Flutter now presents `My Boarding QR` with compact Student identity, narrow-phone responsive QR sizing, an expired-Dynamic state that hides the unusable QR, confirmation before replacing a still-active Dynamic QR, and no printed raw credential below the visual code. Reusable replacement retains its existing confirmation.
- No Laravel/API/database/Firebase source, credential rule, token lifetime, or boarding behavior changed. Focused assigned-Driver parsing and 320px QR/raw-token presentation coverage was added. Formatting and diff checks passed; focused analysis/tests stalled silently during bounded attempts. Android build, emulator, and real-device Dynamic/Reusable generation, scan, expiry, replacement, offline screenshot/print, and Driver validation remain `UNVERIFIED`. Step 8 manual checks remain deferred and `UNVERIFIED`. Stop before Batch 7 unless separately authorized.
- QR screenshot follow-up changed the Dynamic replacement confirmation to stacked full-width actions for large text scale and simplified visible details to local `Valid Until` time plus standard `m:ss` `Time Remaining`. Redundant active status and long date/time/seconds display were removed; QR contracts remain unchanged.

### Step 9 Batch 7 checkpoint (2026-09-22)

- Owner authorized Student Notifications, Feedback, and Profile. Flutter Notifications preserves the existing recipient-scoped API list, actual type labels/icons, refresh/states, and confirmed dismissal while removing its duplicate in-body heading and applying Student green icon treatment. No unsupported grouping, unread field, or badge was invented.
- Feedback / Reports preserves existing categories, validation, two-per-day guidance, submission/history/status/dismiss behavior while removing its duplicate page heading. The More Profile summary now opens a focused read-only Student Profile from authenticated session fields when available.
- There is no mobile profile-edit API, so Flutter does not fabricate editing or write Laravel data; profile changes are identified as secured web-account work. No Laravel/API/database/Firebase/notification contract changed. Focused Profile navigation/details coverage was added. Formatting and diff checks passed; focused analysis/tests stalled silently during bounded attempts. Android build, emulator, Notification dismissal, Feedback submit/history, Profile target-width/text-scale rendering, and real-device checks remain `UNVERIFIED`. Step 8 manual checks remain deferred and `UNVERIFIED`. Stop before Batch 8 unless separately authorized.
- Tracking screenshot follow-up removed the duplicate Selected Bus summary. The selector now carries Bus/Route plus assigned Driver; the live summary keeps authoritative Today Status and Last Updated, with Route/Driver/technical fields in details. Server-reported no-active-Trip hides the live map and explains when it appears. Ended Trips show a last-known map only with coordinates, otherwise one no-location state. Firebase reads and tracking calculations remain unchanged.

### Step 9 Batch 8 checkpoint (2026-09-22)

- Owner authorized Parent focused navigation and linked-Student workflows. Flutter Parent now uses one five-destination shell—Home, Child, Tracking, Notifs, and More—over one shared dashboard/status-polling state. Home prioritizes status/request/boarding/announcements; Child focuses linked-Student and Bus/Trip context; Tracking reuses the read-only preview and authoritative monitoring gate; Notifications embeds the existing inbox; More contains Parent identity, Privacy, and confirmed Log Out.
- Android Back returns secondary Parent destinations to Home and repeated selected-tab taps do not push routes. Existing pending/rejected registration correction remains. No Parent write action, linked-Student mutation, Student-only action, new API, or Laravel/database/Firebase source changed.
- Focused Parent destination/Child/More coverage was added. Formatting and diff checks passed; focused analysis and Parent widget test stalled silently during bounded attempts. Android build, emulator, target widths/text scales, approval/linked-Student/tracking states, Back behavior, notification state preservation, and real-device checks remain `UNVERIFIED`. Step 8 manual checks remain deferred and `UNVERIFIED`. Stop before Batch 9 unless separately authorized.

### Step 9 Batch 2 checkpoint (2026-09-21)

- The owner authorized the concise status-first Student Home batch and elected to perform one combined Android manual check after Batches 1-2 rather than testing the navigation template separately. This did not convert any Batch 1 or Step 8 check to passed.
- Shell-hosted Home now avoids a duplicate live Firestore/map preview and hands a selected Bus to the existing persistent Tracking destination through a concise `Open Live Tracking` action. Legacy standalone dashboard behavior retains its existing preview. The shared tracking file, Firestore reads, ETA/geometry/stale-state logic, permissions, and Parent behavior were not changed.
- Immediately visible Home hierarchy is identity/status, active request, Today's Ride actions, Next Schedule, and Latest Boarding. Full Schedules and Announcements are preserved in one collapsed secondary section with factual counts. No response field or Laravel API changed.
- Focused navigation/Home widget coverage was added, but both focused analysis and focused tests repeatedly stalled with no output for bounded 60-second attempts. Formatting and diff checks passed; automated tests, Android build, emulator, and real-device verification remain BLOCKED or `UNVERIFIED`.
- Stop before Batch 3 (Student Wait Request lifecycle/countdown); it requires separate authorization after the combined Batch 1-2 verification/checkpoint.
- Owner IDE evidence subsequently identified the previously missing Flutter compile diagnostic: `_StatusBanner` requires a `MaterialColor` swatch for shade variants, but the stale freshness branch returned the ordinary `Color` `Colors.orange.shade800`. The exhaustive switch is now explicitly `MaterialColor` and uses the `Colors.orange` swatch. No freshness threshold, Firebase/Firestore read, map/ETA behavior, API, or Parent behavior changed. The shared tracking file remains required and was not deleted. Agent-side format/build retries again stalled silently, so post-fix analyzer/build/device status remains `UNVERIFIED` pending the owner's Android rerun.
- Owner Android screenshots also proved a 56px Tracking dropdown overflow and an overly neutral Student presentation. Flutter now expands/ellipsizes the Bus label, uses a compact `Notifs` navigation label with full tooltip, strengthens only the Student mint/green navigation theme, and presents Home identity/status in a responsive green banner with user-facing neutral wording. No API field, unread badge, tracking behavior, or other role theme changed. Formatting passed; analyzer/device acceptance remains `UNVERIFIED` because the focused analyzer stalled silently again.


Yes, plan muna. Ito ang recommended final behavior para consistent ang Student, Parent, mobile, at web.

## Plan A — Shared Student Bus selection

### Kapag walang active request

- Kapag pumili ang Student ng Bus #2 sa Home o Tracking:
  - Same selection sa dalawang Student pages.
  - Isi-save sa server ang `selected_bus_id`.
  - Makikita ng Parent ang Bus #2 sa Child at Tracking pages.
  - Lalabas ang route, pickup points, radius, Driver, live location, at ETA ng Bus #2.
- Magpapatuloy ito kahit:
  - lumipat ng Student tab,
  - isara at buksan ulit ang app,
  - gumamit ng ibang phone,
  - buksan ng Parent ang web dashboard.

### Kapag nagpalit ulit ang Student

- Bus #1 → Bus #2 updates Parent automatically sa next poll/refresh.
- Only available Bus from the same barangay can be selected.
- Kapag naging unavailable ang selected Bus:
  - hindi ito silently papalitan ng random Bus;
  - Student sees “Selected Bus is currently unavailable”;
  - Parent sees the same honest unavailable state;
  - Student must select another available Bus.

### Initial/default selection

- Existing saved selection first.
- Kapag walang saved selection:
  - no Bus selected initially, or use current valid legacy context once for migration.
- Hindi automatic na Bus #1 dahil lang iyon ang alphabetically first.

## Plan B — Active request and Bus ownership

Kapag may active Wait Request, ang request Bus ang authoritative request context.

Example: may Wait Request sa Bus #2.

- Parent tracks Bus #2 while that request is active.
- Student can still browse another Bus’s public live location if allowed, but:
  - clearly labeled na `Viewing Bus #1`;
  - active-request card says `Your request is with Bus #2`;
  - request actions for Bus #1 are disabled.
- Hindi malilipat ang existing request dahil lang nagpalit ng viewed Bus.

This prevents:

- Parent tracking the wrong Bus;
- Driver receiving a request that silently moved;
- messages/countdown becoming attached to another Bus.

## Plan C — Request replacement rules

### Duplicate Wait Request

If the Student presses Wait Request again for the same active request:

- No new database record.
- Server returns:
  - `You already have an active Wait Request for Bus #2.`
- Existing countdown/messages remain intact.

### Different Bus while request is active

If the request is for Bus #2 but Student tries to request Bus #1:

- Block the new request.
- Message:
  - `Finish or cancel your current request for Bus #2 before requesting another Bus.`

### When Driver has already responded

If Driver selected Wait 5 or Wait 10 minutes:

- Request becomes locked to that Bus and pickup point.
- Student cannot replace it with another Wait Request.
- Student cannot silently switch it to another Bus.
- Countdown, messages, and Parent status remain connected to the same request.

### “I’m Here” during an active Wait Request

Recommended behavior:

- “I’m Here” updates the same request as an arrival transition.
- It does not cancel the old request and create an unrelated record.
- Countdown stops.
- Driver receives the updated arrival status.
- Request Bus, pickup point, messages, and audit history remain connected.

This part needs careful Laravel lifecycle changes and tests because it affects Driver, notifications, web, and mobile.

### Cancellation

Recommended:

- Before Driver response:
  - Student may cancel with confirmation.
- After Driver responds with Wait 5/10:
  - avoid accidental cancellation;
  - either lock cancellation or require a stronger confirmation.
- After expiry, boarded, trip ended, or Driver Cannot Wait:
  - request closes server-side;
  - Student may create a new request.

## Plan D — Fix stale “Driver Cannot Wait”

Current bug: Parent searches for the latest historical record whose response was `cannot_wait`, even when a newer request/response already exists.

Correct rule:

1. Check active request first.
2. Otherwise retrieve the actual latest closed request.
3. Show Cannot Wait only if that latest closed request has `driver_response = cannot_wait`.
4. If a newer request has Wait 5, Wait 10, completed, cancelled, expired, boarded, or trip-ended state, do not resurrect the older Cannot Wait.
5. Parent web and mobile use the same rule.

Optional UX safeguard:

- Closed Cannot Wait appears as a recent result, not as an everlasting current warning.
- Once a newer request/trip exists, it disappears automatically.

## Plan E — Parent final behavior

### Home

Order:

1. Current child request/Driver response
2. Latest Boarding
3. Announcements

Only one authoritative request/status card—no duplicate warning.

### Child

Show:

- linked Student details;
- selected/request Bus;
- route;
- Driver;
- current trip status.

No fixed/random Bus #1.

### Tracking

- Same `380px` map height as Student.
- If active request exists: request Bus.
- Otherwise: Student’s persisted selected Bus.
- Map does not require a Wait Request.
- If selected Bus has an active Trip and location: live map.
- If Trip ended with coordinates: last-known map.
- If no active Trip: clear no-active-trip state.
- If no coordinates: no misleading blank map.

### Driver response visibility

Parent will see:

- Waiting for Driver
- Driver will wait 5 minutes
- Driver will wait 10 minutes
- Driver cannot wait
- I’m Here/arrival state
- expired/completed/boarded/ended where supported by the finalized lifecycle

## Technical implementation

1. Database

- Add nullable `students.selected_bus_id`.
- Foreign key to `buses`, `nullOnDelete`.

2. Laravel API

- Authenticated endpoint to update/clear Student selected Bus.
- Validate role, approval, barangay ownership, and Bus availability.
- Return `selected_bus_id` in Student dashboard payload.
- Parent API resolves:
  1. active request Bus;
  2. persisted selected Bus;
  3. valid legacy boarding fallback only when needed.
- Correct latest-closed-request query.

3. Laravel web

- Student web Bus selection also updates `selected_bus_id`.
- Parent web uses the same resolver and stale-response rule.

4. Flutter Student

- Sync selection to server.
- Restore server selection.
- Keep Home/Tracking synchronized.
- Show request Bus separately if viewing another Bus.
- Prevent invalid request replacement.

5. Flutter Parent

- Refresh when selected/request Bus changes.
- Display consistent Bus/route/Driver/map/ETA.
- Remove stale Cannot Wait presentation.

6. Tests

- Student cannot select another barangay’s Bus.
- Unavailable Bus cannot be selected.
- Parent follows persisted selection without a request.
- Active request Bus overrides browsing selection.
- Latest closed Wait 5/10 prevents an older Cannot Wait from resurfacing.
- Duplicate/different-Bus requests are blocked.
- “I’m Here” transitions the same request.
- Web/mobile payload parity.
- Migration rollback test/check.

## Recommended execution split

- Phase 1: persisted Bus selection + Parent map + stale Cannot Wait fix.
- Phase 2: strict request replacement rules and same-request “I’m Here” transition.
- Phase 3: regression tests and real-device/web verification.

I recommend authorizing both phases together so the final behavior is consistent, but implementation should still be done and verified phase by phase. No Batch 9 Driver redesign will be started; only the Driver-facing request behavior required by this lifecycle correction will be touched.
# Driver Step 11 parity checkpoint - 2026-09-23

- Driver web and Flutter no longer expose the standalone Close Request action. The endpoint remains for backward compatibility, but current UI resolution is response/lifecycle, boarding, or Trip end.
- Flutter Driver Wait Requests reuse the existing secured conversation endpoints and pause the dashboard snapshot timer while the conversation's eight-second poll is active.
- Flutter hides direction correction after request/boarding activity from its existing snapshot. Web already enforced and rendered this server-side rule.
- Web and Flutter show prominent QR failure feedback; camera dynamic/reusable QR scans board directly, while manual token and non-QR Student ID entry retain confirmation.
- No migration, new endpoint, new Firebase behavior, or duplicate dashboard/conversation polling was added.

# Email validation consistency checkpoint - 2026-09-23

- Laravel web Student, Parent, Driver, Reviewer, Company Admin, and Profile account forms now consistently require a complete `name@domain.tld`-style email where their scoped account validation applies; the shared forms trim/lowercase email and present syntax/duplicate errors beside the field.
- This changes web form UX and server normalization only. It does not change the mobile API contract, authentication, approval, email ownership verification, or SMTP behavior.
- No Flutter file was changed. Flutter/API parity work is not required for this scoped web presentation patch; Laravel remains authoritative for validation received by existing server endpoints.

# Web auth email normalization follow-up - 2026-09-23

- Web Login and Forgot Password now normalize email before their existing Laravel flows; Forgot Password uses a neutral response that does not reveal whether an account exists.
- Reset Password compatibility behavior was preserved, and Shared Profile's existing common web feedback was verified.
- No mobile API or Flutter authentication code changed in this follow-up. Mobile behavior remains separately governed by the existing API and was not claimed as updated.
- The web Forgot Password page (including when opened with `source=mobile`) now rejects incomplete domain suffixes and shows shared red/green format feedback. This is a hosted web-flow change only; no Flutter source was modified.

# Mobile login email normalization follow-up - 2026-09-23

- Laravel's existing `POST /api/mobile/login` endpoint now trims and lowercases email before validation and account lookup, matching web Login normalization.
- No token, role, approval, inactive-account, rate-limit, response-contract, or Flutter UI behavior changed. No Flutter source edit is required because normalization is authoritative at the API boundary.

# Visible Flutter/Web login normalization - 2026-09-24

- Flutter Login now visibly trims/lowercases the field on focus exit and Submit, and `AuthSession` sends the same normalized value. Laravel still normalizes at the API boundary.
- Web Login now visibly performs the same normalization on blur/Submit while retaining server-side normalization.
- No green Login feedback, auth policy, API contract, token, role, approval, inactive-account, or rate-limit behavior changed. Focused Flutter widget verification passed and targeted Dart analysis reported no issues.

# Panel upload-limit and Company-address wording revision - 2026-09-25

- Laravel web removes only the visible `PSA geographic record` kicker from Company create/edit. Official PSGC selection, stored geographic codes, formatted address, and geographic Barangay wording remain unchanged.
- Laravel raises the private Company Business Permit, Driver license, Student school proof, and Parent proof limits consistently from 5MB to 10MB while preserving allowed types, private storage, authorization, ownership, and file lifecycle rules.
- Flutter has no native management or registration document-upload workflow and receives no source/API change. Existing secured web handoffs use Laravel's updated validation.
- Permit-number OCR remains a separately gated follow-up. Hostinger Business supports the upload size, but its restricted shared-hosting shell does not guarantee the OCR/PDF binaries; do not add an external OCR provider or expose a sensitive permit without explicit privacy/deployment approval.

# Driver camera permission/retry follow-up - 2026-09-27

- Laravel web camera-start errors now open the existing centered Driver QR error modal so phone-width users do not need to scroll to discover a blocked camera. Production text mentions Manual Token Fallback only; the unchanged image-upload scanner remains local-only behind `@env('local')`.
- Flutter retains explicit `Enable Camera & Start Scanner`, existing `mobile_scanner`, manual tokens, API contracts, and active-Trip checks. After invalid/already-boarded/other Laravel QR failures, the dialog's `Scan Again` action now clears failed state and restarts the camera controller.
- Web Trip activation and Flutter GPS activation remain deliberately separate: the active Trip is server state, while Flutter live location requires its own device permission and explicit in-app activation. No background/implicit tracking was added.
- Verified: targeted Flutter analysis passed and focused QR/navigation tests passed 6/6. APK/AAB build, publication, and production mobile release remain excluded; real-device Allow/Deny/settings recovery and error-retry scanning remain manual.

# Android v1.0.6+9 release preparation - 2026-09-27

- Flutter version metadata is prepared as `1.0.6+9`; Laravel Welcome and its new QR SVG are prepared for the versioned official filename `school-service-monitoring-v1.0.6.apk`.
- Full Flutter analysis passed and focused Driver QR/navigation verification remains green. Full-suite release verification exposed four deterministic pre-existing/stale navigation-test expectations outside the Driver QR scope. No unrelated product behavior was changed to satisfy them, and an incomplete test-only adjustment was fully reverted.
- APK build, Hostinger upload, Welcome deployment, and old-artifact cleanup remain paused until the full-test gate is reconciled or the owner explicitly authorizes a separate stale-navigation-test maintenance step. Existing v1.0.5 hosted download remains the safe live release.

# Android v1.0.6+9 verified build - 2026-09-27

- Owner authorized test-only maintenance. Three stale navigation tests were aligned with existing destination indices, PopScope Back handling, and lazy viewport behavior; no production screen or behavior changed. The complete Flutter suite passed 46/46 and full analysis found no issues.
- Verified signed APK: `school-service-monitoring-v1.0.6.apk`, 77,376,046 bytes, SHA-256 `B782C3750B05025CE55DEE167304CCC2375BE870F89FBA5F8DE0E0D07412BA1D`, package `ph.schoolservicemonitoring.app`, version `1.0.6` (9), min SDK 24, target SDK 36, valid v2 signature, same signing certificate as v1.0.5.
- Official production HTTPS API/web URLs are embedded; no ngrok/localhost/127.0.0.1 match was found. Hostinger upload and hosted smoke testing remain pending; do not activate the prepared Welcome/QR references before the v1.0.6 APK is uploaded.
