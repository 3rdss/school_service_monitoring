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
