# Signed Major Revision - System-Only Scope

Status: Audited system-only requirements reference; implementation is partly present, but the signed revision work is not complete  
Prepared: 2026-09-16  
Primary source: `Group-42-SF-14-Capstone-Compliance-Form-CORRECTED.docx`, signed revision dated 2026-09-15  
Supporting source: the project owner's earlier defense notes and later clarifications in chat  

## Audit conclusion (2026-09-16)

The signed form and current Laravel repository were compared directly. The task list below is faithful to the **System Software Corrections** section of the signed form, with two owner clarifications: structured personal-name fields and freely typed Wait Request messages.

This is a major revision, but it is technically possible. It does **not** require replacing Laravel, Blade, Bootstrap, MySQL, Firestore, Firebase Auth, FCM, or Flutter with new core technologies. The existing stack can support the work. A maintained Philippine geographic dataset/package may be added for cascading addresses, and secure private file handling is needed for license/franchise documents, but those are extensions of the present architecture.

A safe, production-quality completion of every major item in one week is not a credible promise for one developer because Company tenancy and structured-name migration affect the database, authorization, APIs, web UI, mobile UI, reports, notifications, tests, and existing production data. One week can produce a defensible prioritized revision if schema decisions are frozen immediately, work is done in small tested migrations, and paper/testing responsibilities run in parallel. Do not rush Company/name migrations without backups and backfill review.

## Current implementation audit

Status meanings: **Existing** = already substantially present; **Partial** = useful foundation exists but signed result is incomplete; **Missing** = no complete implementation found in the audited Laravel repository. Flutter source is not stored in this repository, so all Flutter changes remain **unverified** until its separate project is inspected.

| ID | Audited status | Current evidence and remaining system work |
| --- | --- | --- |
| SYS-MAJ-01 Company vs Barangay | Missing / highest risk | The tenant and authorization model still relies heavily on `barangay_id`; no `companies` domain was found. Add Company without removing genuine geographic Barangay data. |
| SYS-MAJ-02 Structured names | Missing / highest risk | `users.name` and `full_name` remain widely used by students, parents, drivers, logs, emails, APIs, views, and tests. Requires migration/backfill and compatibility accessors during transition. |
| SYS-MAJ-03 Address and scoped dropdowns | Partial | Driver bus assignment already uses a same-Barangay Bus dropdown. No authoritative cascading Region/Province/City-or-Municipality/Barangay model was found. |
| SYS-MAJ-04 Verified direct QR boarding | Partial | Student approval, active-account, active-trip, QR validity, scope, and duplicate-boarding checks exist. QR scanning still previews details and requires a second confirmation before writing the boarding log. |
| SYS-MAJ-05 Wait Request timer | Partial | Driver can choose wait 5 minutes, wait 10 minutes, or cannot wait. No persisted expiry field, synchronized countdown, or automatic expiration workflow was found. |
| SYS-MAJ-06 Typed Wait Request messaging | Missing | Existing driver responses are predefined values. No request-scoped typed conversation, read state, or message history was found. |
| SYS-MAJ-07 Logs, reports, and operational metrics | Partial | Audit Logs, Trip History, Analytics, date filtering, print/PDF-friendly output, trips, boarding-source counts, Wait Requests, overspeed, driver compliance, and bus utilization already exist. Tracking-session attempts, QR scan attempts/failures, notification delivery outcomes, stale-location events, generalized success/failure transactions, GPS sample totals, and downtime are not yet completely instrumented. |
| SYS-MAJ-08 Franchise/authorization | Missing / decision blocked | No confirmed Company-level franchise/authorization record was found. The exact legal document/type must be confirmed before validation rules are designed. |
| SYS-MIN-01 Email/contact validation | Partial | Several account flows already validate unique email syntax and `09` plus 9 digits. Normalization and consistent rules across every create/update/Super Admin flow are incomplete; email syntax is not proof of ownership. |
| SYS-MIN-02 Duplicate-account errors | Partial | Laravel uniqueness rules exist in several flows and normally display field errors. All identifiers and all account-creation paths still need a consistency audit and database constraint check. |
| SYS-MIN-03 Student activity/trip organization | Missing | Student Management has only the listing/actions plus a separate global Trip History link. No per-Student consolidated activity/detail page and distinct per-Student trips table were found. |
| SYS-MIN-04 Driver license upload | Partial | License number and format validation exist. Private license file upload, file validation, authorization, lifecycle, and audit trail are missing. |
| SYS-MIN-05 Driver action icons | Missing | Current Edit, Archive, Restore, and Permanent Delete controls are text buttons. Active/Inactive status already exists, but the separate quick-toggle action is an owner note rather than an explicit signed requirement. |
| SYS-MIN-06 Appropriate modals | Partial | Archive, delete, reject, deactivate, and reactivate modals already exist in relevant management screens. Apply modals only to remaining short actions/details that benefit from them. |
| SYS-MIN-07 Important details only | Needs screen-by-screen review | This is an acceptance criterion, not a single feature. Preserve safety, identity, authorization, and audit information while simplifying presentation. |
| SYS-MIN-08 Account detail presentation | Partial | Account/status information exists, but revised Company, structured-name, verification, license, and role details still need organized responsive presentation. |
| SYS-MIN-09 UI/UX consistency | Partial | The web UI already uses Bootstrap and responsive components. Apply only to revision-touched modules; Flutter remains unverified here. |
| SYS-MIN-10 Privacy/security | Partial and cross-cutting | Role/scope checks, private-storage direction, hashes, account deactivation, QR controls, and audit mechanisms exist. New Company, message, license, franchise, and metrics workflows require explicit authorization, retention, and disclosure tests. |

## One-week execution priority

This ordering is for risk control, not a promise that every item will be production-complete in seven days.

1. **Day 1: freeze definitions and backups.** Confirm Company fields, whether one Company may serve several Barangays, the franchise/authorization type, the name format, and the geographic dataset. Back up the production database and establish migration rollback/backfill checks.
2. **Days 1-3: database/domain foundation.** Add Company tenancy with compatibility migration, then structured names with safe backfill. Keep temporary compatibility accessors so stable screens are not broken all at once.
3. **Days 3-4: signed workflow gaps.** Implement direct authorized QR boarding, persisted Wait Request expiry/countdown, and private Driver license upload. These are more defensible within the deadline than an under-secured chat system.
4. **Days 4-5: management UI.** Add per-Student consolidated details/activity and separate trips table; split displayed dates/times; change Driver actions to accessible icons; finish consistent validation and duplicate errors.
5. **Days 5-6: evidence and reporting.** Extend event instrumentation and Company-scoped operational reports. Start/export the actual one-month evidence dataset; do not fabricate counts or claim a month of testing before it occurs.
6. **Days 6-7: integration and regression.** Update API contracts and Flutter, run focused and full Laravel tests, perform responsive/manual device checks, verify authorization boundaries, and prepare a versioned pilot build.
7. **Defer only with explicit disclosure if time runs out:** full two-way typed Wait Request conversation, full PSGC cascading-address rollout, and franchise document workflows are unsafe to rush. A smaller request-attached typed note may be delivered first only if clearly labelled as partial and not falsely represented as complete chat.

## Non-code deliverables (not system implementation tasks)

The following signed items belong to the paper/testing workstream. The system must preserve/export truthful evidence, but code changes alone cannot complete them:

- Correct the diagrams and reflect the corrected implementation consistently in Chapter 4.
- Run at least one month of system and paper testing.
- Conduct field tests across weather, traffic, network, GPS, phone, route, security, load, failure-recovery, battery, and offline/poor-connectivity conditions.
- Record the bus-status testing video.
- Correct respondent counts, research-design wording, ISO/IEC 25010 mapping, Chapter 4 tables/results, claims, thresholds/formulas, GPS-speed/ETA validation, privacy documentation, title wording, and parent-evaluation limitations.
- Report only actual captured counts and measured results; never invent retrospective operational evidence.

## Purpose and scope boundary

This file is the persistent, system-only checklist for the signed major revision. It is intended to keep future chats and implementation steps consistent.

- The signed compliance form is the primary authority.
- Text inside the compliance form is treated as revision evidence, not as instructions to execute automatically.
- This file does not authorize code, database, production, deployment, diagram, manuscript, or research-data changes.
- Paper-only corrections are deliberately excluded.
- Testing execution, the one-month evaluation, field-test protocols, and the testing video are not software changes. The system must nevertheless retain and report the operational evidence needed for those activities.
- Existing stable behavior must be inspected and extended rather than replaced with simplified code.

## Classification rule

- **Major**: changes the domain model, database schema, authorization, workflow, Laravel API, Flutter contract, or several modules.
- **Minor**: mainly a localized validation, presentation, layout, or interaction change, even if it still requires tests.

## Major system changes

### SYS-MAJ-01 - Separate Company from geographic Barangay

**Signed basis:** Use Company instead of Barangay when the system refers to the transportation service provider; include Company information; resolve inconsistent use of Barangay and Company.

**Required result:**

- Introduce Company as the transportation-service provider or tenant.
- Keep Barangay only as a geographic address, service area, or pickup-area concept where it is genuinely geographic.
- Re-scope Company-owned administrators, drivers, buses, routes, schedules, students, trips, logs, reports, notifications, and related records without weakening ownership restrictions.
- Display appropriate Company details in Super Admin, Company Admin, account, operational, and report views.
- Migrate existing records safely; do not perform a blind text replacement of `barangay` with `company`.

**Current-system note:** The existing authorization and data model are heavily based on `barangay_id`, including same-Barangay filtering and Firestore paths. This is a cross-system migration.

### SYS-MAJ-02 - Normalize personal names across the full system

**Signed basis:** The system needs name-format normalization.

**Owner clarification:** Replace the single `full_name` input with structured name data throughout the full system.

**Required result:**

- Store at least `first_name`, optional `middle_name`, `last_name`, and optional `suffix` for people.
- Treat a second given name as part of `first_name`; do not confuse it with `last_name`.
- Provide consistent computed display formats for screens, search, email, notifications, QR/boarding, histories, logs, reports, Laravel APIs, and Flutter.
- Safely migrate and manually review ambiguous existing names, especially compound surnames and records with missing middle names.
- Apply the final design consistently to students, parents, drivers, administrators, Super Admin details, and any reviewer/test accounts where applicable.

**Current-system note:** Students, parents, drivers, controllers, Blade views, reports, notifications, APIs, tests, and Flutter-facing responses currently depend on `full_name` or `users.name`.

### SYS-MAJ-03 - Structured address selection and scoped dropdowns

**Signed basis:** Use dropdowns for bus name and Barangay; make the address automatic through the selected dropdown option; improve UI/UX using appropriate dropdowns.

**Required result:**

- Use controlled Bus dropdowns populated only with records valid for the selected Company and user scope.
- Implement cascading geographic selection, such as Region/Province -> City or Municipality -> Barangay, using an approved Philippine geographic dataset.
- Populate or derive the formatted address from selected geographic records instead of unrestricted repeated typing.
- Preserve record identifiers/codes so names can be updated without breaking relationships.
- Apply equivalent behavior where applicable in Laravel web and Flutter.

**Decision still required before implementation:** Select the authoritative PSGC dataset/version and decide whether it will be locally seeded or accessed through a dependable API. A locally seeded dataset is preferred for operational reliability.

### SYS-MAJ-04 - Verified student identity and direct authorized boarding

**Signed basis:** A student's account must already be verified through the appropriate verification process so the driver does not manually verify the student during boarding.

**Required result:**

- Define and implement the approved student verification process before boarding access is enabled.
- A successful authorized QR scan must be able to record boarding without a second manual identity-verification/confirmation step by the driver.
- Retain server-side checks for active account, verified/approved student, valid QR credential, authenticated active driver, active trip, correct Company/bus scope, and duplicate-boarding prevention.
- Preserve server timestamping, audit logging, parent/student notification behavior, and manual fallback controls where authorized.
- Update both web and Flutter boarding flows and regression tests.

**Current-system note:** Student approval and QR safeguards already exist, but the current scan workflow includes a preview/confirmation stage that must be reviewed against this requirement.

### SYS-MAJ-05 - Expiring Wait Request timer

**Signed basis:** Add a timer to the Wait Request.

**Required result:**

- Store an authoritative server-side response/expiry time for timed waiting responses.
- Show a synchronized countdown to the Student and Driver in Laravel web and Flutter.
- Automatically close or expire the active request when the timer ends, while preserving its history.
- Define behavior for cancellation, boarding, trip end, account deactivation, network interruption, repeated submissions, and concurrent responses.
- Continue using Laravel/MySQL for writes and light polling for waiting-state UI; do not add direct client writes to Firestore.

**Current-system note:** The system already supports Driver responses such as wait 5 minutes, wait 10 minutes, and cannot wait, but these responses do not yet constitute a complete persisted expiry/countdown workflow.

### SYS-MAJ-06 - Freely typed Wait Request messaging

**Signed basis:** Add a message function for the driver in the Wait Request.

**Owner clarification:** This is not limited to predefined phrases. The Driver must be able to type the message they want to send. The interaction should support the Student/Driver communication required by the waiting workflow.

**Required result:**

- Associate messages with an authorized Wait Request and its Student, assigned Driver, Company, Bus, and/or Trip context.
- Store message text, sender, recipient/context, timestamps, and read state in MySQL.
- Authorize every send/read request in Laravel; clients must not write messages directly to Firestore.
- Provide typed message composition, conversation display, unread indication, and notification behavior in the applicable Laravel and Flutter screens.
- Use light polling plus existing notification infrastructure unless a later approved requirement demonstrates a need for another realtime technology.
- Close the writable conversation based on defined events such as expiry, cancellation, boarding, completion, or trip end, while keeping an auditable read-only history.
- Add message-length, plain-text, rate-limit, privacy, retention, and abuse safeguards.

**Scope guard:** File/image/audio attachments and an unrestricted general-purpose chat system are not required by the signed wording unless separately approved.

### SYS-MAJ-07 - Company operational logs, reports, and measurable metrics

**Signed basis:** Add Logs and Reports; report actual operational metrics including trips, tracking sessions, QR scans, Wait Requests, notifications, overspeed events, stale-location events, failures, and successful/failed transactions.

**Required result:**

- Preserve and re-scope existing Audit Logs and Analytics to Company ownership.
- Clearly separate audit/activity logs from operational reports.
- Provide filterable date-range totals and detailed records for all signed metric categories.
- Add missing instrumentation where the current database cannot reliably distinguish attempts, successes, failures, or relevant operational sessions.
- Include at minimum: trips, tracking sessions, QR scan/boarding attempts, Wait Requests, notifications, overspeed events, stale-location events, failures, and successful/failed transactions.
- Keep reports exportable or printable and restricted to authorized Company data.
- Define metric meanings so counts are not misleading or duplicated.

**Current-system note:** Audit Logs, Analytics, Trip History, boarding records, overspeed records, notification events, and printable reports already exist. This is an extension and Company re-scope, not a replacement. Some requested failure/attempt metrics may require new event records.

### SYS-MAJ-08 - Transportation franchise or operating authorization records

**Signed basis:** The appropriate franchise or authorization should be considered for operation of the transportation service.

**Required result:**

- Add Company-level franchise/authorization information once the exact legal/operational document is confirmed.
- Support appropriate identifier/type, issuing authority, issue/expiry dates, status, and secure supporting-document handling if required.
- Keep sensitive documents in Laravel private/local storage with authorized access and audit logging.
- Surface expiry/status warnings where operationally useful.

**Decision still required before implementation:** Confirm with the adviser/panel whether this means an LTFRB franchise/CPC, LGU permit, school accreditation/authorization, or another transport authority. Do not invent a legal classification or validation rule.

## Minor system changes

### SYS-MIN-01 - Standardize email and contact-number validation

- Trim and lowercase email addresses before uniqueness checks.
- Apply consistent syntax, maximum-length, and uniqueness validation across account-creation/update flows.
- Use an ownership-verification or invitation link where an email must be verified; syntax alone must not be described as proof that a person is legitimate.
- Normalize Philippine contact numbers to one stored format while accepting approved common input formats.
- Show clear field-level errors in web and Flutter.

### SYS-MIN-02 - Show explicit duplicate-account validation

- When an email, account identity, student number, or other unique identifier is already registered, show a clear validation error rather than a generic failure.
- Retain database uniqueness constraints as the final race-condition protection.
- Do not disclose unnecessary account details to unauthenticated users.

### SYS-MIN-03 - Reorganize Student details, activity, and trip history

- Place View History/View Activity in the Student module's appropriate row or account-details action area.
- Present the Student's account/activity information on one organized page or modal-driven detail page.
- Put View Trips in a distinct data table rather than mixing trips with general account activity.
- Display Date and Time in separate columns where required.
- Reuse existing boarding, trip, waiting, approval, and audit data when accurate; do not create duplicate history systems.

### SYS-MIN-04 - Add Driver license upload and upload validation

- Existing license-number validation must be retained.
- Add the requested license document/image upload using Laravel private/local storage.
- Validate allowed MIME types, file signature where practical, size, required fields, and replacement/removal lifecycle.
- Restrict viewing/downloading to authorized roles and prevent public paths or Firebase Storage use.
- If expiry information is collected, validate dates and expose relevant status.

### SYS-MIN-05 - Convert Driver row actions to accessible icons

- Replace verbose action-name buttons with consistent Bootstrap-compatible icons where appropriate.
- Keep tooltips, accessible labels, focus states, and confirmation for destructive actions.
- Do not rely on color or an unlabeled icon alone.

### SYS-MIN-06 - Use modals for appropriate actions

- Use modals for concise confirmation, quick viewing, or short actions where they improve usability.
- Do not force long histories, complex forms, or large tables into cramped modals; use a dedicated page when content size requires it.

### SYS-MIN-07 - Display only important details

- Review role-specific screens and remove, collapse, or relocate nonessential details.
- Preserve information required for safe identification, authorization, boarding, operations, and auditing.
- Avoid deleting stored historical data merely because it is hidden from the primary interface.

### SYS-MIN-08 - Improve account-detail presentation

- Organize identity, contact, Company, status, verification, and role-specific information into readable sections.
- Apply responsive Bootstrap web layouts and equivalent mobile-friendly Flutter layouts.
- Keep account status and permitted actions visible without exposing sensitive documents or unnecessary personal data.

### SYS-MIN-09 - General UI/UX consistency for revised modules

- Apply dropdowns, automatic address selection, validation, modals, icons, timers, and organized information consistently.
- Improve only the modules touched by the signed revision; do not perform an unrelated whole-system redesign in one step.
- Preserve Blade + Bootstrap for the web UI and the existing Flutter application architecture.

### SYS-MIN-10 - Privacy and security review of every revised workflow

- Preserve role-based authorization, Company ownership restrictions, password hashing, secure transport assumptions, private sensitive uploads, account deactivation, auditability, and safe retention/deletion behavior.
- Review location, identity, QR, trip, message, franchise, and license data for least-privilege display and access.
- Treat this as acceptance criteria across the revision rather than a cosmetic page.

## Earlier notes compared with the signed form

### Confirmed by the signed form

- Company/Barangay consistency and Company information
- Name normalization
- Email/contact and duplicate-account validation
- Student history/activity/trip-table organization and separate Date/Time display
- Bus and Barangay/address dropdown behavior
- Modals, action icons, and removal of unnecessary details
- Driver license information, upload, and validation
- Wait Request timer and messaging
- Verified Student flow without manual Driver verification during boarding
- Logs, reports, operational metrics, account-detail improvements, and privacy/security
- Franchise/operating authorization consideration

### Owner clarification used to interpret signed wording

- Name normalization means structured `first_name`, optional `middle_name`, `last_name`, and optional `suffix`, not merely reformatting a stored `full_name` string.
- Wait Request messaging must allow freely typed Driver messages rather than predefined replies only.

### Earlier system ideas not explicitly required by the signed form

These must not be treated as mandatory signed requirements unless the owner/adviser confirms them later:

- A separate Driver Active/Inactive action in addition to Edit and Archive.
- A completely unrestricted, always-open Student-Driver chat outside the Wait Request context.
- A specific five-minute or ten-minute default duration when no duration is selected; the signed form requires a timer but does not define the exact policy.
- Any specific franchise type, issuing authority, or legal validation rule.

## Recommended implementation order

1. Freeze the Company-versus-geographic-Barangay domain definitions and the required franchise/authorization type.
2. Design migrations and rollback/backfill plans for Company and structured names.
3. Implement Company scoping and authorization before dependent UI revisions.
4. Implement structured names and standardized account validation.
5. Implement geographic address and scoped Bus dropdowns.
6. Update verified Student and direct authorized boarding workflow.
7. Implement persisted Wait Request expiry/countdown.
8. Implement typed Wait Request messaging.
9. Extend Company logs, operational metrics, and reports.
10. Add secure Driver license upload and confirmed franchise records.
11. Reorganize Student/account screens and apply icons, modals, and detail reduction.
12. Complete Laravel, API, Flutter, privacy/security, concurrency, and regression testing for each changed module.

## Implementation gate

Before any code change, inspect the relevant current controller, model, routes, migration history, Blade view, Flutter/API contract, tests, and production-data implications. Each implementation step must state its included scope, exclusions, migration/backfill plan, rollback approach, automated tests, and manual test checklist.
