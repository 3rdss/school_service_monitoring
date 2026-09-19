# Flutter Signed-Revision Mirror Backlog

Status: Authoritative mobile handoff; Flutter project not present in this workspace  
Updated: 2026-09-17  
Primary requirements: `signed-major-revision-system-scope.md`  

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
| Wait Request countdown/expiry | Not implemented. | Display server-synchronized countdown on Student and Driver screens, expiry/closed states, refresh recovery, and correct behavior after background/resume or poor connectivity. | Pending API |
| Typed Wait Request conversation | Not implemented. | Add request-scoped typed Student/Driver conversation, unread state, message validation, polling, notification navigation, closed/read-only history, and safe keyboard layout. Not a general unrestricted chat. | Pending API |
| Student activity/history/trips | Not implemented in revised form. | Create an organized Student detail/activity destination; keep Trips in a separate list/table-equivalent screen; show date and time clearly; avoid one long mixed page. | Pending API |
| Driver license document | Laravel web Company Admin create now requires a private JPG/JPEG/PNG/PDF license file up to 5MB; edit can safely add or replace one while legacy Drivers remain editable. Only the same-Company Admin may use the authenticated web file route; Driver and Super Admin have no visible license-document workflow. No mobile upload/download API was added. | Add private upload/select/replace/status UI only after a scoped authenticated Laravel API and role need are approved. Never expose public file URLs or use Firebase Storage for this sensitive document. | Web complete locally; mobile API/UI pending |
| Driver action icons/status | Web Driver actions use compact accessible icon controls for Edit, Deactivate/Activate, Archive, Restore, and Delete. The quick status action has confirmation, same-Company authorization, synchronized User/Driver state, normal token revocation, and preserves finish-current-Trip access for an already active Trip. | If Driver management enters approved mobile scope, add the same understandable status control through an authorized Laravel API; use touch-friendly controls with semantics and preserve confirmation, ownership, token revocation, and active-Trip completion behavior. | Web complete locally; mobile scope/API pending |
| Company Logs/Reports/metrics | Partially present on web; signed metric instrumentation incomplete. | Provide role-appropriate summaries/details only if included in the approved mobile scope/API. Do not calculate authoritative metrics only on-device. | Pending API |
| Franchise/authorization | Exact document type not confirmed; not implemented. | Add Company authorization status/details and private-document handling only after adviser confirmation and Laravel API completion. | Pending API |
| Email/contact/duplicate validation | Partially implemented on Laravel. | Mirror normalization hints and field errors returned by Laravel; do not claim syntax validation proves email ownership. | Partial/inspect |
| Account details and important information | Laravel Super Admin Management is now split into focused Companies, Company Admins, Archives, and Maintenance destinations with one fixed hamburger/offcanvas navigation pattern across desktop and mobile. Existing business actions and authorization are preserved; browser/device visual evidence remains manual. | Inspect Flutter independently. Split role content into focused screens/sections, add drawer/hamburger navigation where appropriate, prioritize status and frequent tasks, and hide/collapse nonessential detail without deleting history. Do not copy the desktop layout literally. | Laravel web structure implemented; Flutter pending inspection |
| Privacy/security | Existing authentication/privacy groundwork reported. | Re-audit every revised screen for least privilege, secure token handling, screenshots/sensitive display, inactive/revoked sessions, private documents, location disclosure, and no direct Firestore writes. | Partial/inspect |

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
