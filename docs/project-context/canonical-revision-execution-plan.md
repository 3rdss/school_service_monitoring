# Canonical Signed-Revision Execution Plan

Status: Required sequencing reference  
Basis: Signed compliance form, owner panel notes, current implementation state, and dependency/screen grouping  

## How to use this plan

- Follow the numbered order. Do not jump to a later module merely because it is smaller or visually nearby.
- Finish the active step's code, directly related UI/UX, automated tests, manual checklist, documentation, and Flutter mirror entry before starting the next step.
- A later step may be pulled forward only when a verified technical dependency blocks the current step. Record the reason in the handoff first.
- Do not reopen a completed module for optional polish. Reopen it only for a signed requirement, a proven regression, or a dependency explicitly listed below.
- Paper updates, diagram corrections, one-month evidence collection, and field-test logging run in parallel and must not fabricate results.

## Mandatory status reconciliation for every new chat

Before proposing or editing anything, reconcile this plan and the requirement traceability table against the authoritative current state: Git diff/status, migrations/schema, relevant controllers/models/routes/Blade/API code, focused tests, `handoff-summary.txt`, and `flutter-revision-mirror.md`. Do not rely only on a previous chat's completion statement.

Use exactly these statuses:

- **Complete:** implementation and directly related UI/UX are present, focused/regression tests pass, required migration/integrity checks pass, and any manual-only verification is explicitly recorded. Do not reopen it unless a regression, signed gap, or declared dependency is proven.
- **Partial:** some required behavior is present, but a named implementation, UI/UX, test, migration/integrity, API/Flutter-mirror, or manual-evidence gate is still missing. Resume only the missing portion; do not redo verified work.
- **Pending:** no qualifying implementation has started.
- **Externally blocked:** exact outside information, elapsed evidence, credentials, device access, adviser decision, or production authority is required. Continue other work only when the canonical order explicitly permits it.

At the start of each new implementation chat:

1. Identify the last verified Complete item.
2. Identify the first Partial or Pending item in canonical order.
3. List the evidence inspected for both conclusions.
4. State the exact missing portion of the active item.
5. Preserve every verified Complete behavior and its tests.
6. Update the handoff and Flutter mirror after the step so the next chat can resume without guessing.

A passing narrow test does not prove a broad item Complete. A manual screenshot does not prove backend authorization or database integrity. Conversely, do not repeat completed work merely because internal names such as `barangay_id` remain intentionally compatible.

## Current checkpoint

- **Complete:** Company-versus-geographic-Barangay terminology and provider-facing Company information wording.
- **Complete:** Structured-name Phase 1 formatter/validation foundation.
- **Complete:** Structured-name Phase 2 nullable User fields and compatibility fallback.
- **Complete:** Structured-name Phase 3A Student public registration and pending/rejected edit, including the related Student registration UX.
- **Pending manual evidence:** Confirm one known existing account can still log in and displays its legacy name correctly.
- **Retain:** Driver route-specific schedule visibility correction.

## Required order

### 1. Finish structured personal names and account validation

Do not start address dropdowns while the name migration is only partially adopted.

1. **Parent registration create/edit**
   - Structured names, legacy synchronization, validation, upload rollback, and Parent form UX.
2. **Driver Management create/edit**
   - Structured names plus the signed private Driver license upload/validation.
   - Complete the related Driver table UX here: accessible action icons, clear status, confirmations, and the owner-requested quick Active/Inactive action.
3. **Reviewer Student/Parent account creation**
   - Reuse the same structured-name rules and existing compatibility fields.
4. **Company Administrator and Super Administrator account create/edit/profile**
   - Structured names, organized account details, consistent email/contact normalization, explicit duplicate-account errors, Laravel email ownership verification where required, and related Super Admin form UX.
5. **Shared displays/search/email/QR/report compatibility**
   - Use structured display when complete and legacy fallback otherwise.
   - Preserve existing API keys and stored historical audit text.
6. **Additive Laravel API fields and compatibility tests**
   - Add only fields needed by future Flutter screens; do not remove `name` or `full_name`.
7. **Finish Super Admin Management information architecture**
   - After the Company/Super Admin account fields, validation, email-verification/setup workflow, and status behavior are stable, replace the overloaded one-long-page experience with focused, clearly navigable destinations or server-rendered sections for Companies, Company Admins, Archives/Restore, and Maintenance.
   - Preserve the existing controllers, authorization, validation, audit behavior, and internal compatibility names. Reuse shared Blade partials where that removes duplication; do not rewrite the business layer merely to change navigation.
   - Keep Create/Edit actions obvious, destructive confirmations appropriate, and mobile behavior usable. Do not add Company-level Activate/Deactivate until linked-account, active-Trip, session, and access consequences are explicitly defined and tested. Do not add confirmation modals to ordinary Create actions unless the action has unusual consequences; validation plus a clear success message is normally sufficient.
   - Company Admin quick Activate/Deactivate may be considered only after the required account status, token/session revocation, authorization, email/setup, and audit behavior is stable; it must not displace signed work. A Create Company Admin review summary is optional and must never display a password. Never send plaintext passwords by email; use the existing secure verification/password-setup direction when that signed account workflow is implemented.
   - **Local implementation status (2026-09-18):** Companies, Company Admins, Archives, and Maintenance are separate authorized server-rendered destinations with one fixed hamburger/offcanvas navigation pattern across desktop and mobile. Focused and privacy regressions passed; final browser/device visual checks are manual-only. Optional account setup email and quick status actions were not added.

Completion gate: all web write paths in scope use the canonical formatter; historical accounts still work; API compatibility passes; no ambiguous automatic backfill occurred; and Super Admin Management no longer requires users to navigate one overloaded page containing creation, active records, archives, and unrelated maintenance together.

### 2. Implement the geographic address foundation and scoped dropdowns

**Local status (2026-09-19):** Complete and owner-accepted locally. Company geographic foundation/create/edit/list, related Super Admin presentation, and the Bus-dropdown audit are implemented and tested. Driver assignment, Student selection, Live Monitoring, and Trip History retain same-Company collections; Driver writes have direct scoped existence validation; labels include Bus Name and Plate Number; empty states are explicit; forged cross-Company assignment and Student selection isolation have focused coverage. Student/Parent residential addresses are not applicable.

1. Confirm one maintained/authoritative Philippine Region/Province/City-or-Municipality/Barangay dataset approach.
2. Implement the smallest shared cascading selector/data endpoint and formatted-address behavior.
3. Apply it to the signed forms in this order:
   - Super Admin Company create/edit address.
   - Student registration create/edit residential address: **not applicable under the confirmed signed scope**. Its existing `barangay_id` is the legacy Company assignment key and its visible Company selector remains unchanged. A residential-address idea is optional backlog unless explicitly promoted after privacy/schema/API/Flutter review.
   - Parent registration create/edit residential address: **not applicable under the confirmed signed scope** for the same reason. Do not add PSGC fields, reinterpret the Company selector, or duplicate the Company's address.
   - Other address forms only when the signed requirement actually applies.
4. Audit Bus selectors and ensure each shows only authorized same-Company buses with readable labels, empty states, and server-side forged-ID rejection. **Complete locally 2026-09-19; manual label/empty-state confirmation remains.**

Completion gate: no free-text geographic ambiguity on revised forms, forged IDs are rejected server-side, ownership restrictions remain intact, and responsive/loading/error behavior is tested.

### 3. Complete verified Student direct QR boarding

**Local status (2026-09-19):** Implemented and focused-test verified. The web live-camera path boards immediately through the existing locked and validated endpoint, while manual token/image and non-QR Student-ID fallbacks retain explicit review/confirmation. Boarding source is server-derived from the verified credential: dynamic and reusable credentials remain QR boardings regardless of camera/token/image entry, while only Student-ID fallback is manual. Existing security, audit, notification, waiting-state, and duplicate protections remain. The Student dashboard now reuses its existing fixed hamburger/offcanvas navigation at desktop and mobile as the directly related role-navigation consistency pass. Manual camera/device and responsive browser acceptance remains; stop before Step 4 until the owner explicitly authorizes it.

- Successful authorized camera scan boards immediately.
- Preserve approval, active-account, active-Trip, correct-scope, QR validity, and duplicate-boarding protections.
- Manual Student-ID fallback may retain an explicit confirmation.
- Complete the scan/result/error UI on the touched Driver/Student surfaces.

Completion gate: web/API behavior, audit/boarding source, duplicate safety, and mobile contract tests pass.

### 4. Implement Wait Request timer and typed messaging as one coordinated module

**Local status (2026-09-19):** Implemented and focused-test verified; manual Student/Driver browser and real-phone acceptance remains. MySQL now preserves multiple request rows while a generated unique active-Student key and Student-row transaction lock enforce exactly one active request. Driver Wait 5/10 responses persist an exact server `expires_at`; Student and Driver web/API payloads include server time and remaining seconds for refresh-safe countdowns. Request-scoped plain-text messages persist sender, sent/read timestamps, unread counts, notification dedupe, and read-only history. Authorization is limited to the request Student and recorded active-Trip Driver. Student actions render only for a selected Bus with an active Trip and stop after boarding. Messaging appears only for an active Wait Request; `I'm Here` remains a status-only action. Expiry, cancellation, Cannot Wait, Mark Done, boarding, Trip end, and account deactivation close the request and active composer without deleting history. Expiry does not create a Boarding Log or missed-boarding state, and a fresh request is allowed while the Trip remains active and the Student has not boarded. No WebSocket, direct Firestore write, Flutter source, deployment, broad Driver navigation redesign, or Step 5 work occurred.

Implement in internal substeps, but do not treat them as unrelated projects:

1. Persist one authoritative server expiry timestamp and status transitions.
2. Add light polling and synchronized countdown/recovery behavior.
3. Add typed messages scoped to the authorized Wait Request, with sender, timestamp, read state, and closed/read-only history.
4. Add notification navigation only where supported by the existing notification system.
5. Complete both sides of the UI/UX together:
   - Student request, countdown, status, message composer/history.
   - Assigned Driver response, countdown, message composer/history.
   - Loading, empty, offline/retry, expired, closed, error, and success states.

Do not add WebSockets, a new realtime platform, or an unrestricted general chat.

Completion gate: authorization, expiry races, refresh/background recovery, polling, message ownership, closed-state behavior, and notification regressions pass.

### 5. Reorganize Student Management activity and Trip History

**Local status (2026-09-19):** Implemented at the smallest no-schema web scope; manual responsive acceptance remains. Student Management now links each same-Company Student to one focused details/activity destination. Existing Student-linked Audit Logs and Wait Request lifecycle rows are presented as separate readable history sections, while boardings linked to Trips appear in a distinct Student Trips table. Date and Time are separate columns. Existing Company-wide Trip History remains unchanged, and no duplicate history storage, API contract, Flutter source, deployment, or Step 6 reporting work was added.

- Put View History/Activity in the appropriate Student Management context.
- Provide one organized Student detail/activity surface.
- Keep Trips in a distinct table/section.
- Display Date and Time separately where requested.
- Reuse existing Trips, Boarding, Waiting, Approval, and Audit records; do not create duplicate history storage.

Completion gate: same-scope access, empty/history states, responsive layout, and correct date/time presentation pass.

### 6. Complete Logs, Reports, and operational metrics

**Local status (2026-09-20):** Implemented using the existing Company-scoped Audit Logs, Trips, Boarding Logs, Wait Requests, Notification Events, Overspeed Events, and Analytics. Metrics now have explicit definitions, shared date filtering, bounded recent-detail records, and printable output. Audit records show Date and Time separately. Missing QR rejection evidence is now recorded prospectively as sanitized Audit Logs without storing QR tokens; historical failed attempts are not fabricated. No migration or duplicate reporting subsystem was added. Automated verification passed; manual desktop/phone and print acceptance remains pending.

- Extend existing Audit Logs, Trips, Boarding, Notifications, Overspeed, Wait Requests, and Analytics.
- Define each metric before counting it.
- Add only missing instrumentation needed to report the signed categories: trips, tracking sessions, QR scans/boarding attempts, Wait Requests, notifications, overspeed events, stale-location events, failures, and successful/failed transactions.
- Provide authorized date filters, summaries, details, and print/export behavior.
- Do not build event sourcing or a duplicate logging subsystem.

This follows QR and Wait Request work so their finalized events can be measured once instead of retrofitted repeatedly.

Completion gate: metric definitions, counts, Company/same-scope isolation, empty states, date filters, and exports are verified against real implementation data.

### 7. Company Business Permit / operating-authorization record

**Local status (2026-09-20):** Implemented and automated-test verified; manual desktop/tablet/phone acceptance remains pending. New Company creation requires permit number, issuing LGU, expiry date, and the private document through matching browser and server validation; Issue Date and Valid From remain optional when absent from the permit. Edit dynamically requires the same core fields when a file/value starts a permit record, with independent server enforcement. Permit identifiers require a digit but allow common LGU letter and separator formats. Official City/Municipality selection safely pre-fills an empty Issuing LGU while preserving manual overrides. Nullable storage preserves historical Companies, which remain editable without a forced backfill, and an existing document need not be uploaded again. Super Admin alone manages and accesses the record through existing Company create/edit/archive authority. Because there is no separate submitter/reviewer workflow, the redundant manual Pending/Verified/Rejected selector was removed; complete records show a factual Recorded state and the UI separately identifies when the recorded expiry date has passed. Archive preserves the document, permanent deletion removes only the exact referenced file, and permit state has no automatic operational or account consequence. Migration batch 51, verified pre-migration backup, unchanged core counts, private-file lifecycle, audit entries, isolated rollback coverage, and focused regressions are recorded in the handoff. No API or Flutter source was changed. Step 8 must wait for owner acceptance of the recorded manual checklist.

- Owner clarification records that the panel intended the Company's current LGU **Business Permit (Mayor's Permit)** as the minimum system document. Do not label it “Barangay Permit”; Barangay Clearance is a distinct prerequisite in the local permitting process and is not a separate required upload unless the panel later explicitly adds it.
- Add only the minimum Company-level private Business Permit record needed for the signed revision: permit number, issuing City/Municipality or LGU, issue/validity or expiry information when present on the document, private file upload, review/status, authorized access, validation, and audit entry.
- Do not create a licensing-management platform or claim that an uploaded/verified Business Permit by itself replaces any LTFRB CPC, Provisional Authority, LTO, school/PTA endorsement, or other transport-specific legal requirement that may apply outside the capstone's confirmed system scope.

### 8. Cross-module privacy, security, and final web consistency audit

**Local status (2026-09-20):** All six audit batches are implemented or source-audited; owner manual acceptance remains pending. Company Admin, Parent, and Driver now use their existing role-specific fixed hamburger/offcanvas navigation at every width, matching the established Super Admin/Student interaction without changing role colors or destinations. Existing responsive record cards, separate report/history Date and Time columns, account presentation, map warning lifecycle, typography, and scoped accessibility patterns were preserved where the audit found no proven defect. Student ID, Parent School Proof, and Driver License access now additionally rejects inactive/unapproved accounts and sends `nosniff`, while existing owner/same-Company/role restrictions remain. Isolated regressions passed 41 tests / 239 assertions, 57 tests / 399 assertions, and a final cross-module 41 tests / 306 assertions; PHP syntax, Blade compilation, and diff checks passed. Browser tooling was unavailable, so the full five-role desktop/tablet/phone interaction checklist remains UNVERIFIED and is the exact owner-acceptance gate before Step 9. Effective local runtime still reports production with Debug Mode enabled and an ngrok URL; configuration was not changed, and debug must be disabled before public exposure.

**Owner screenshot refinement (2026-09-20):** Company Admin, Parent, and Driver retain full-width role-color header backgrounds but now use the same centered `1320px` desktop ceiling as Student and Super Admin for both header controls and dashboard content, with responsive gutters, 73px fixed-header sizing, 300px drawers, and consistent 40px avatar feedback. Company Admin uses flat Dashboard, Management, Operations, Reports, and Account groups; Super Admin Dashboard now lists the same focused Companies, Company Admins, Archives, and Maintenance destinations used elsewhere; Parent and Driver remain simpler flat menus. No new routes/pages or dashboard workflow splits were introduced. Automated follow-up passed 48 unaffected focused tests plus the isolated 8-test / 63-assertion tenant rerun; browser viewport and motion acceptance remains pending.

**Approved information-architecture follow-up (2026-09-20), Batch 1:** Student Feedback / Reports is now a focused authenticated Student destination using the existing submission, notification, status, dismissal, ownership, and daily-limit records. The Student dashboard keeps a concise launch card and at most two current status updates; it no longer duplicates the full submission form. Student dashboard and focused page reuse one Student navigation partial, and the focused route enforces approved Student plus same-Company ownership. Focused verification passed 16 tests / 68 assertions and proportionate Student/notification regressions passed 56 tests / 323 assertions. Blade compilation, PHP syntax, route registration, and diff check passed. Rendered desktop/tablet/phone behavior remains UNVERIFIED because browser tooling is unavailable. Driver authorized-context inspection/extraction remains the next controlled batch; Step 9 has not started.

**Student shell regression correction (2026-09-20):** Owner screenshots proved that Profile and My QR still exposed legacy button headers, the Student dashboard section links used full URL fragments that bypassed close-before-scroll behavior, and the approved notification bell was absent. Dashboard, Feedback / Reports, My QR, Profile, Notifications, and normal authenticated Privacy now reuse the Student navigation partial plus shared Student navigation styles. Mandatory Privacy acceptance, public/mobile-source Privacy, login, registration, and print flows remain excluded. Dashboard-only links now use true fragment targets, Bootstrap open/dismiss attributes remain available even when module initialization is delayed, and the registration script retries after asset load. The header retains the 73px height and centered 1320px boundary, adds an accessible 40px bell without a fabricated unread count, and keeps the 40px Profile avatar. Focused shell/Profile/Notifications/QR tests passed 43 tests / 344 assertions; the privacy regression passed 24 tests / 157 assertions with isolated fake-storage permission. Blade compilation, PHP syntax, and diff check passed. Rendered scroll lock, close-before-scroll motion, no-shift, and phone/desktop sizing remain owner-manual checks because no browser session was available.

**Student shell visual follow-up (2026-09-20):** The full header title is `School Service Monitoring`; Notifications uses the 1320px role shell; authenticated Privacy keeps a centered readable policy column but drops its redundant inner brand/topbar; and adjacent Dashboard Schedule/Announcement summaries share one drawer destination while remaining distinct cards. Latest feedback status remains a compact Dashboard summary, not a second full workflow. Direct avatar-to-Profile and drawer-only secure Logout are preserved. Follow-up passed 14 tests / 83 assertions plus Blade compilation and diff check; rendered acceptance remains manual.

- Re-run authorization, ownership, private-file, upload, concurrency, and compatibility regressions across every revised workflow.
- Perform only final shared consistency/accessibility fixes for navigation, terminology, spacing, responsive layout, labels, appropriate modals/confirmations, concise important-detail presentation, and loading/empty/error/success states.
- Audit report/history tables so genuine tabular timestamps use separate Date and Time columns, while compact notifications, announcements, and prose status cards retain one readable combined timestamp where that is clearer.
- Verify every wide table at desktop, tablet, and phone widths. Prefer responsive record cards on phones when horizontal scrolling would hide identity/action context; retain horizontal scrolling only as an intentional fallback for genuinely dense tables. Add sticky headers only where they improve long-table scanning without creating nested-scroll or fixed-header conflicts.
- Audit browser UI typography at real device/browser zoom: primary text, values, forms, and actions must remain standard and readable; smaller sizes are reserved for secondary labels, badges, metadata, and print-specific layouts. Do not shrink important content merely to fit columns.
- Complete the deferred role header/navigation consistency rollout using Super Admin and Student as the interaction reference, including hamburger/offcanvas behavior and clickable avatar hover/focus/active feedback that opens Profile.
- Real-device check Student, Parent, Driver, Company Admin, and Super Admin navigation at desktop/tablet/phone widths: fixed/sticky header visibility, hamburger open/close, background scroll lock, drawer-only scrolling, same-page smooth-scroll targets, route links, current/active state, back navigation, Logout, and no jump/reset or banner/header overlap.
- Recheck the revision-touched account-management presentation without broad redesign: status meanings remain visually distinct, buttons retain explicit text and touch targets, supporting proof/file actions remain aligned, helper text is useful rather than redundant, and empty/error/success states do not expose developer wording.
- Recheck Student, Parent, and Company Admin live-map presentation together: normal successful tracking must not show noisy technical connection banners, saved-route/fallback ETA wording must remain understandable and honest, delayed/stale/offline/error warnings must remain visible, and no map calculation, polling, or Firestore authority rule is weakened for visual consistency.
- Preserve concise daily information on dashboards and focused destinations for distinct workflows; do not split every card into a separate page or recombine Student Activity/Trips, reports, management, and chat into overloaded pages.
- Do not use this as a second whole-system redesign.

### 9. Flutter mirroring

- Read the Flutter mirror and implement only finalized Laravel/API contracts.
- Use role-appropriate focused screens/navigation, not one long page and not a literal desktop copy.
- Mirror structured names, address selectors, direct QR result behavior, Wait timer/messages, Student history, account details, reports in approved mobile scope, validation, ownership, and privacy rules.
- No direct Flutter writes to Firestore; Laravel/MySQL remain authoritative.

Completion gate: formatting, static analysis, widget/unit tests, API integration, signed build where applicable, and real-device role regression are recorded.

### 10. Final evidence and paper synchronization

- Update diagrams to match the final implementation.
- Record actual operational numbers and test dates; never invent one-month evidence.
- Complete bus-status video and field-condition testing evidence.
- Reconcile Chapter 4 results with measured system behavior.

## Parallel evidence track starting now

While Steps 1-9 are implemented, maintain dated evidence for weather, traffic, network, GPS, device, route, load, security, battery, offline/poor-connectivity, and failure-recovery testing. Evidence collection runs in parallel, but coding order remains unchanged.

## Signed requirement and panel-comment traceability

This checklist prevents a later chat from silently dropping a signed system correction or an owner-recorded panel clarification. `Complete` means the implementation is already present locally but still remains subject to final manual/regression evidence. `Step N` points to the required order above.

| Requirement/comment | Source classification | Execution location |
| --- | --- | --- |
| Use Company for the transportation provider and Barangay only for geographic meaning | Signed + panel clarification | Complete; final audit in Step 8 |
| Include Company information where applicable | Signed | Complete at minimal provider-facing scope; final audit in Step 8 |
| Structured First, optional Middle, Last, optional Suffix across the full system | Owner clarification of signed name normalization | Step 1; Student registration portion complete |
| Normalize email and contact number | Signed | Step 1 account workflows |
| Show explicit validation when an account/identifier already exists | Signed | Step 1 account workflows |
| Send/use appropriate Laravel email verification for account ownership where required | Owner interpretation of panel validation comment | Step 1 account workflows; no paid legitimacy API |
| Use authorized Bus-name dropdowns | Signed | Step 2 |
| Use cascading Region/Province/City-or-Municipality/Barangay selection and automatic formatted address | Signed + owner clarification | Step 2 |
| Record the Company Business Permit (Mayor's Permit) as the panel-confirmed minimum operating document | Signed + owner clarification | Step 7; Barangay Clearance is not a separate upload unless later explicitly required |
| Put View History/Activity in Student Management, show activity coherently, and place Student Trips in a distinct table | Signed | Step 5 |
| Display Date and Time separately where requested | Signed | Step 5 and relevant report tables |
| Include Driver license information plus private upload validation | Signed | Step 1 Driver substep |
| Replace Driver text actions with understandable accessible icons | Signed | Step 1 Driver substep |
| Provide quick Driver Active/Inactive action without entering Edit | Owner-recorded panel comment | Step 1 Driver substep |
| Use appropriate modals/confirmations | Signed | With each touched module; final check Step 8 |
| Add Wait Request timer and automatic expiry/removal behavior | Signed | Step 4 |
| Add freely typed Student/Driver messaging scoped to the Wait Request | Signed + owner clarification | Step 4 |
| Show only important details | Signed | With each module; final check Step 8 |
| Student is verified through the account process; Driver does not manually verify before QR boarding | Signed | Step 3 |
| Successful authorized camera scan boards immediately | Owner clarification | Step 3 |
| Add Logs and Reports, including rider/boarding information | Signed | Step 6 |
| Report actual trips, tracking sessions, QR scans, Wait Requests, notifications, overspeed, stale locations, failures, and successful/failed transactions | Signed | Step 6 and Step 10 evidence |
| Improve account-detail presentation | Signed | Step 1 account workflows; final check Step 8 |
| Avoid overloaded one-page Super Admin Management; provide focused Companies, Company Admins, Archives, and Maintenance navigation | Owner clarification of signed Laravel UI/UX requirement | Final substep of Step 1 after account behavior stabilizes |
| Improve Laravel and Flutter UI/UX with dropdowns, automatic selection, validation, modals, icons, timers, and organized information | Signed | Paired with Steps 1-7; Flutter Step 9; consistency Step 8 |
| Keep role-appropriate mobile navigation and avoid one long Flutter page | Owner-recorded panel comment | Step 9 |
| Data privacy and security | Signed | Enforced in every step; consolidated Step 8 |
| Provide bus-status testing evidence/video | Signed | Step 10 |
| Correct diagrams to match the implemented system | Owner-recorded panel comment | Step 10 |
| Reflect measured results in Chapter 4 | Owner-recorded panel comment | Step 10 |
| Test the system/paper for at least one month | Signed | Parallel evidence track + Step 10; never fabricate elapsed time |
| Field-test weather, traffic, network, GPS, phone/device, route, security, load, recovery, battery, and offline/poor connectivity | Signed | Parallel evidence track + Step 10 |

Anything outside this table and the detailed signed scope is optional backlog unless the owner explicitly promotes it after its cost and risk are explained.
Step 8 Student responsive navigation checkpoint (2026-09-20): the shared Student header desktop inner gutter was aligned to the same 1320px content boundary while retaining compact phone padding. Schedule/Announcement drawer navigation is combined at `lg` desktop and split below `lg` to match side-by-side versus stacked content. No Schedule or Announcement page was added. Blade compilation and 26 focused tests / 188 assertions passed; rendered breakpoint behavior remains pending owner browser acceptance. Driver extraction inspection confirmed that boarding UI/JavaScript is materially coupled to dashboard trip, waiting, map, and live-count elements; extraction must first isolate the shared Driver shell and boarding-only page context without duplicating business logic. Driver Boarding History must filter by current `driver_id` plus Company ownership.
Step 8 Student header/active-state correction (2026-09-20): removed the legacy Dashboard/Feedback desktop header inset that overrode the shared My QR shell, while preserving phone gutters. Updated the shared scroll-spy helper to ignore hidden breakpoint-specific drawer links so the visible desktop combined Schedule/Announcements link receives the active indication. Blade, 26 tests / 188 assertions, Vite production build, and diff check passed; manual breakpoint rendering remains pending.
Step 8 Student shared-style cascade audit (2026-09-20): confirmed that only Dashboard and Feedback had legacy competing Student-header selectors. The shared navigation stylesheet is now the final cascade authority on those pages, matching My QR, Notifications, Profile, and authenticated Privacy. The approved reference remains a 73px header, 1320px centered inner boundary, 1.05rem/.8rem desktop title/subtitle, 40px controls, and compact phone sizing. Focused tests passed (26 / 188); rendered breakpoint acceptance remains pending.
## Step 8 Driver focused-workflow implementation blueprint (owner-approved, 2026-09-20)

This blueprint is the permanent checkpoint for the Driver batch. It must be followed in small verified slices and must not be replaced by a copied dashboard or a broad redesign.

### Locked information architecture

- **Driver Dashboard:** assigned Bus/Route, Trip status and controls, live tracking/location, waiting requests and request-scoped messages, Dynamic/Reusable QR camera and image/manual-token boarding, confirmed Non-QR Student-ID fallback, current boarding count/summary, phone/location setup, compact Schedule and latest Announcement summaries, and Recent Trips.
- **Boarding History:** read-only records belonging to the authenticated recorded Driver, with separate Date and Time presentation and responsive mobile records.
- The compact Dashboard Boarding History summary/link is intentional contextual navigation even though the same destination is in the drawer. The full history table must not return to the Dashboard.
- No separate Board Students, Driver Schedule, or Driver Announcement page. No schema change. No Firebase/Firestore, API, Flutter, deployment, or production-data change.

### Safe implementation slices

1. **Authorization/context foundation.** Keep the existing `role:driver` route group. Boarding History is the only new Driver operational GET destination. Resolve the Driver from the signed-in User. Require matching Company ownership and the existing active/approved rules; preserve finish-current-Trip behavior for an inactive Driver where existing middleware/controller behavior permits it.
2. **Least-privilege history query.** Replace the Driver-facing Company-wide boarding-log read with a query requiring both `boarding_logs.driver_id = authenticated driver id` and the authenticated Company key. Where a Trip relationship is present, require the Trip's recorded `driver_id` to match as defense in depth. Missing or contradictory historical relationships remain inaccessible; never infer ownership. Company Admin reporting remains unchanged.
3. **Reusable Driver shell.** Extract only the fixed header/offcanvas/navigation structure needed by Dashboard, Boarding History, and ordinary authenticated shared pages. Match the approved Student reference for 73px height, centered 1320px inner boundary, responsive gutters, 40px bell/avatar targets, 300px drawer, focus/hover/pressed states, scroll lock, focus return, Escape/backdrop close, and close-before-scroll. Preserve Driver colors, label, authorized links, secure POST Logout, and collision-safe IDs.
4. **Live boarding preservation.** Keep QR camera/token/image and Non-QR fallback together on the Driver Dashboard with the active Trip, waiting, map/location, and live-count context. Do not refactor the coupled boarding JavaScript merely for architectural appearance. Preserve all existing IDs, endpoints, validation, confirmations, scanner cleanup, and duplicate protection.
5. **History presentation.** Render Driver-only records in a normal desktop table and labeled phone records. Keep identity, status, source, and actions/context together; show Date and Time separately. No write action belongs on this page.
6. **Reconciliation.** Retain Dashboard same-page anchors for QR and Non-QR sections and use the focused route for Boarding History. Mark Dashboard, Boarding History, Notifications, Profile, and Privacy active when applicable.

### Mandatory preservation and verification

- Preserve active-Trip enforcement, assigned Driver/Bus/Company scope, approved/active Student checks, dynamic/reusable QR validity, direct camera boarding, manual fallback confirmation, duplicate/rapid-scan rejection, Audit Logs, notifications, non-JavaScript redirects, waiting-state polling/messages, location tracking, map calculations, Trip direction/state, and existing mobile API behavior.
- Before each test run, prove effective `testing` + SQLite `:memory:` and active safety guards. Run focused Driver dashboard/schedule, QR/manual boarding, duplicate, inactive-account/current-Trip, ownership/history, notification, waiting-state, and location regressions; compile Blade, run PHP syntax checks, run Vite only for asset-source changes, and run `git diff --check`.
- Browser camera, permission, desktop/tablet/phone layout, drawer behavior, and real-device checks remain UNVERIFIED unless actually exercised. Stop before Step 9.
Driver extraction progress (2026-09-20): the least-privilege read foundation is complete. Driver-facing boarding history reads require current Driver + Company + matching Trip-driver ownership; a same-Company other-Driver regression passed. Recent Trips remains a compact Dashboard summary and full boarding records are reserved for Boarding History. Live QR/Non-QR boarding intentionally remains on the Dashboard; boarding POST behavior remains unchanged.
Driver shell progress (2026-09-20): reusable Driver role navigation/styles now cover Driver Profile, Notifications, normal authenticated Privacy, and Boarding History; mandatory Privacy remains restricted. Dashboard header matches the approved Student sizing/interaction reference and includes the required bell/avatar. Desktop Schedule/Announcements navigation is combined; below `lg` it is split. Step 9 remains excluded.
Driver drawer readability checkpoint (2026-09-20): removed the legacy smaller Dashboard-drawer sizing. Driver dashboard and focused/shared Driver drawers now use the Student-reference 1rem labels, 50px minimum rows, 300px width, and scrollable drawer behavior at desktop and mobile breakpoints. Verification passed 37 tests / 231 assertions; rendered acceptance remains pending.
Driver Boarding History checkpoint (2026-09-20): the focused read-only route/view is implemented using existing `boarding_logs`; no schema or data mutation occurred. It enforces current Driver + Company + matching Trip ownership, presents separate Date/Time and phone record cards, and leaves Recent Trips on the Dashboard. Driver shell/boarding verification passed 19 tests / 149 assertions. Owner finalized the coupled live boarding flow as an intentional Dashboard workflow; no Board Students page or boarding-JavaScript extraction remains required.
Cross-role navigation sizing gate: use the established Student/current Driver readable baseline (73px header, 1320px inner boundary, 40px controls, 300px drawer, 1rem labels, 50px rows) when each remaining role is audited. Do not claim Super Admin, Company Admin, or Parent alignment until its actual CSS and rendered breakpoints are verified; retain role-specific colors, grouping, and links.
Parent shell checkpoint (2026-09-20): Parent remains a single monitoring Dashboard with no new operational pages. Dashboard and normal authenticated Notifications/Profile/Privacy now use the established 73px/1320px/40px/300px/1rem/50px shell baseline while preserving Parent colors and simple destinations. Automated Parent dashboard, notification, privacy, and authorization regressions passed 82 tests / 521 assertions; rendered breakpoint and interaction acceptance remains pending. Company Admin is the next incremental role audit.
Company Admin shell checkpoint (2026-09-20): the Dashboard remains an overview/launchpad and existing focused modules remain unchanged. Normal authenticated Notifications/Profile/Privacy now reuse one Company Admin grouped-flat shell with the established sizing, bell/avatar, active Account links, and secure Logout. No nested submenu or new page was added. Focused verification passed 9 tests / 102 assertions; rendered breakpoint/interaction acceptance remains pending. Super Admin is the next role double-check.
Company Admin presentation checkpoint (2026-09-20): embedded focused pages and shared authenticated pages now explicitly share the 73px/1320px/1.05rem/.8rem/40px/300px/1rem/50px baseline. Active drawer destinations use a tinted row plus yellow left marker, and dense registration review tables use the 1320px boundary while intentionally focused forms may remain narrower. Do not add Dashboard category anchors or nested/collapsible navigation: Dashboard cards are contextual launch shortcuts and the grouped flat drawer links directly to the existing focused workflows. Verification passed 18 tests / 142 assertions plus Blade compilation and diff check; rendered breakpoint acceptance remains pending.
Company Admin width follow-up (2026-09-20): the Driver Management record list's legacy 1180px cap was the remaining visible management-list mismatch. Only that list now uses 1320px; Driver Create/Edit retain the narrower focused-form measure. The correction is presentation-only, and the Company Admin shell, Driver management/private-license, and Student/Parent activation regressions passed 28 tests / 233 assertions after isolated test-filesystem permission was supplied.
Super Admin spacing checkpoint (2026-09-21): the Dashboard and combined Companies/Management page now use 1.5rem top spacing below the fixed header on phone widths; desktop spacing remains unchanged. Contact Requests prove that Super Admin has a real recipient-scoped notification contract, so Notifications remains required. Before adding the compact bell or applying the authenticated shell to shared/focused pages, reconcile the duplicated Super Admin shell implementations, 48px legacy rows, route active states, and authorized destinations incrementally. Spacing-only verification passed 32 tests / 219 assertions plus Blade compilation and diff check; rendered acceptance remains pending.
Super Admin authenticated-shell checkpoint (2026-09-21): the Dashboard/Management headers and reusable shared-page shell now follow the same 73px/1320px/1.05rem/.8rem/40px/300px/1rem/50px accessibility baseline as the other roles. The proven Contact Request notification contract justifies the compact bell and Notifications route; no numeric badge was invented. Notifications, Profile, and normal authenticated Privacy use the authorized Super Admin shell with active destinations and secure Logout. Verification passed 55 tests / 378 assertions plus PHP syntax, Blade compilation, and diff checks; rendered acceptance remains pending.
Desktop header-boundary correction (2026-09-21): Company Admin and Super Admin header inner containers no longer add the legacy `.75rem` desktop inset. Their 40px hamburger hitbox now starts on the same centered 1320px/gutter boundary as the established Student reference across dashboard, focused, and shared authenticated pages. The 73px height, typography, control sizes, and compact phone gutters are unchanged. No workflow, authorization, route, database, or Flutter change was made; browser rendering remains pending acceptance.
Step 8 final shell/notification-capability checkpoint (2026-09-21): Company Summary and both Contact Request destinations use the reusable Super Admin shell with correct direct flat links and active states. A five-role rendered/source include-chain audit established exactly one existing toast/FCM initializer on normal authenticated pages, whether explicit on standalone Blade pages or inherited from `layouts.app`; navigation partials never initialize Firebase. Normal authenticated Privacy now receives that existing capability only when a role shell is active, while guest and mobile-source Privacy remain excluded. No unread contract, badge, second notification system, polling, schema, or delivery guarantee was added. Verification passed 78 tests / 703 assertions plus PHP syntax, Blade compilation, and diff checks. Step 8 implementation is locally complete, but browser/device and real foreground/background delivery acceptance remains UNVERIFIED. Stop before Step 9 Flutter.

Step 8 final native-confirmation reconciliation (2026-09-21): the seven remaining native browser confirmations—Company and Company Admin archive, their archived-record permanent deletes, Contact Request archive and permanent delete, and Student reusable-QR replacement—now use one shared accessible Bootstrap confirmation presentation. Safe text-only record rendering, action-specific consequences and labels, cancel/X/Escape/backdrop no-op behavior before confirmation, Bootstrap focus containment/return, explicit page-scroll locking, short-screen modal scrolling, phone-sized controls, and guarded one-time submission are centralized without changing any route, method, CSRF, controller, policy, tenant scope, archive/restore/delete consequence, QR rotation, audit, notification, database, API, Firebase, or Flutter behavior. Company Admin quick Activate/Deactivate and all automatic Company cascades remain deferred. The owner manually accepted the final visible confirmation/archive/QR presentation on 2026-09-21; the closing isolated run passed 57 tests / 632 assertions plus syntax, Blade, native-confirm absence, and diff checks. Step 8 is closed. Real notification delivery and hosted email-logo rendering remain deployment-environment acceptance items; Step 9 still requires explicit owner authorization.
Step 8 final spacing follow-up (2026-09-21): the three standalone Super Admin focused pages now use `py-4 py-lg-5`, reducing only their oversized phone/tablet gap after the fixed header while preserving established desktop spacing. Cross-role dashboard inspection retained the existing role-specific compact spacing where already appropriate; Parent's larger source padding remains necessary to clear its fixed header and does not represent rendered excess whitespace. Verification passed 27 tests / 297 assertions; real viewport acceptance remains UNVERIFIED.
Pre-Step-9 Company Admin create-confirmation checkpoint (2026-09-21): the existing Super Admin Company Admin creation form now has a progressive Bootstrap final-review modal that appears only after client validation succeeds and displays only Full Name, Email, Assigned Company, and Contact Number. Back to Edit preserves entered values; Confirm Create submits the original form through its current route once and retains the established submit guard. Password fields are never read or exposed by the review. The non-JavaScript path and all Laravel validation, authorization, ownership, account-state, and audit behavior remain unchanged. No schema, migration, email verification/password setup, API, Firebase, or Flutter change was made. Isolated verification passed 27 tests / 289 assertions plus syntax, Blade compilation, and diff checks; real-browser interactions remain UNVERIFIED. Stop after this owner-authorized batch before Step 9.
Pre-Step-9 Create Company confirmation checkpoint (2026-09-21): Create Company now uses the same progressive Bootstrap final-review contract. It presents only Company Name, Company Code, Contact Number, readable selected PSGC address, Business Permit Number, Issuing LGU, Expiry Date, filename-only private-document identification, and the Reviewer Test classification when selected. One reusable modal presentation partial and one shared submit-confirmation helper avoid a duplicate system while preserving the verified Company Admin behavior. Original routes/forms, submit guard, non-JavaScript fallback, PSGC and permit validation/private storage, Reviewer Test uniqueness, authorization, audit, and file lifecycle remain authoritative and unchanged. No schema, email/account, API, Firebase, Flutter, deployment, or production change was made. Isolated verification passed 32 tests / 309 assertions plus PHP syntax, Blade compilation, and diff checks; real-browser behavior remains UNVERIFIED. Stop after this batch.
Modal presentation follow-up (2026-09-21): Company and Company Admin reviews now share the clearer `Confirm & Create` action. The common modal uses a balanced 640px desktop maximum, a scrollable dialog for short viewports, and stacked full-width 44px phone actions. This was presentation-only; focused verification passed 18 tests / 196 assertions and browser rendering remains UNVERIFIED.
Review-modal scroll-lock follow-up (2026-09-21): the shared Company/Company Admin review explicitly locks the `html` scrolling root while Bootstrap's modal is open and contains overscroll within the modal body, correcting background movement in browsers where `body.modal-open` alone was insufficient. The lock is removed on the modal's completed hidden event. Focused verification passed 18 tests / 199 assertions; actual wheel/touch behavior remains pending browser confirmation.

Pre-Step-9 Company Admin account-created email gate (owner-promoted, 2026-09-21): Before Flutter mirroring begins, implement and verify one narrowly scoped transactional notification email for a newly created Company Admin. Reuse the existing Laravel mail layout/delivery conventions and include the recipient's name, assigned Company, a factual statement that the account was created, and the normal Sign In link. Never include or expose the password, password confirmation, reset token, private document, or sensitive internal data. This notification is not email-ownership verification and must not be described as proof that the mailbox exists or belongs to the intended person.

The email may be attempted only after the authoritative Company Admin record has been created successfully. Validation failure, duplicate email, inactive/forged Company assignment, authorization failure, database failure, or rolled-back creation must send nothing. Editing an existing Company Admin must not resend the account-created message. A rapid/repeated submit must not create duplicate accounts or intentionally send duplicate notifications; the existing unique-email rule and submit guard remain authoritative. Mail delivery failure after a successful save must not roll back, recreate, or corrupt the saved account: log the failure without credentials or sensitive payloads and show an honest result that the account exists but the notification could not be delivered. Do not leave the browser in a permanent loading state.

This gate does not authorize Gmail-only restrictions, mailbox probing, DNS-based ownership claims, third-party email-validation services, email verification, password-setup links, new account statuses, schema changes, API/Flutter/Firebase changes, or plaintext-password delivery. First inspect the current Student status-mail foundation, Super Admin create transaction boundary, mail configuration behavior, and existing tests; then implement the smallest reusable Company Admin mailable/template and focused tests for successful send, every no-send failure path, mail failure after persistence, duplicate submission protection, correct Sign In URL, and absence of password/sensitive values. Prove isolated test configuration before tests and preserve all permanent database-safety rules. Record exact verification and remaining real-mail/manual checks in the handoff. Step 9 remains blocked until this gate and the outstanding Step 8 owner browser acceptance are explicitly completed or consciously deferred by the owner.

Pre-Step-9 Company Admin account-created email checkpoint (2026-09-21): implemented as a post-commit Laravel Mailable using the existing shared email layout. Only the administrator name, assigned Company, factual creation notice, normal authentication URL, and unexpected-account guidance are rendered. Failure paths before persistence and existing-account updates send nothing. A transport exception after commit preserves the account, logs only record IDs plus exception class, and returns an honest delivery warning. No password/token/private-file data, verification or password-setup workflow, schema, API, Flutter, Firebase, or deployment change was introduced. Isolated automated verification passed 72 tests / 554 assertions plus PHP syntax, Blade compilation, and diff checks. Actual SMTP/Gmail receipt and browser/email-client acceptance remain UNVERIFIED. Stop before Step 9. The later public consistency checkpoint standardizes its visible action label to `Log In` without changing the route.

Pre-Step-9 public Welcome/Log In consistency checkpoint (2026-09-21): retained the existing public-page structure and authentication behavior while standardizing visible actions to `Log In`, verb usage to `log in`, and email buttons/fallback guidance to the same owner-approved terminology. Removed developer-facing MySQL architecture copy from Log In and corrected four provider-facing Welcome phrases from Barangay to Company while preserving geographic Barangay/SK wording. Laravel routes and URL helpers remain environment-specific; no hosted action URL was hardcoded. Hosted APK v1.0.5 was read-only verified as HTTP 200 with Android-package MIME. Isolated public/authentication/password-reset/registration/email regressions passed 93 tests / 612 assertions plus PHP syntax, Blade compilation, and diff check. Actual multi-viewport browser acceptance remains UNVERIFIED because no browser connection was available. Stop before Step 9.

Pre-Step-9 create-review dismissal-guard checkpoint (2026-09-21): after `Confirm & Create`, the shared Company/Company Admin review now disables its header X and blocks Bootstrap hide events from X, Escape, or backdrop until navigation completes, matching the already-disabled footer actions and preventing mid-submit dismissal. Before confirmation, ordinary Back to Edit/X/Escape/backdrop behavior remains. No form, endpoint, validation, transaction, email, authorization, schema, or persistent-data behavior changed. Isolated verification passed 24 tests / 253 assertions plus Blade compilation and diff check; real-browser interaction remains UNVERIFIED. Stop before Step 9.

Pre-Step-9 create-password client-validation checkpoint (2026-09-21): the shared `data-registration-form` validation layer now applies the Student/Parent registration password-strength and confirmation-match behavior to Company Admin, Driver, and Reviewer account creation. Invalid values are stopped before review-modal, loading-state, or request handling, while Laravel `Password::defaults()` and `confirmed` remain authoritative. No password policy, controller, route, hashing, database, email, API, Firebase, or Flutter behavior changed. Focused source/rendering verification passed; browser interaction remains manual. Stop before Step 9.

Create-password presentation follow-up (2026-09-21): the shared validation layer now prevents the Bootstrap invalid icon from overlapping password visibility controls, preserves control padding, and hides duplicate neutral guidance while its equivalent red strength error is active. No validation or account behavior changed; focused verification passed and browser rendering remains manual.
