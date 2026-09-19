# Signed Revision Implementation Guardrails

Status: Permanent scope-control reference  
Basis: Signed compliance form plus owner clarifications  

## Core interpretation

- Transportation operator/provider wording: **Company**.
- Geographic location/address wording: **Barangay**.
- Legacy `barangay_id` database keys may remain. Do not create a full Company-tenancy schema merely to rename user-facing provider terminology.
- Prefer visible, testable compliance with the panel requirement over speculative architecture.

## Smallest acceptable implementations

| Revision | Minimum defensible implementation | Avoid |
| --- | --- | --- |
| Company vs Barangay | Correct provider-facing labels and information; keep Barangay for geographic address; preserve existing ownership isolation. | Database-wide `company_id` duplication or destructive table/column renames without a proven multi-company requirement. |
| Name normalization | Separate form inputs where explicitly required, normalize capitalization/spacing, and compose the existing `full_name` for compatibility. | Immediately rewriting every historical table and API. |
| Wait timer | Persist one server expiry timestamp and use light polling/countdown UI. | WebSockets or a new realtime platform. |
| Typed Wait messages | Request-scoped Student/Driver typed messages with authorization and closed history. | A general unrestricted Messenger-style system. |
| Address dropdown | Cascading Region/Province/City-or-Municipality/Barangay selection and derived formatted address. | A GIS or mapping-data platform. |
| Email/contact/duplicate validation | Normalize input, validate format/uniqueness, show clear duplicate errors, and use Laravel email verification when ownership verification is required. | Paid email-legitimacy APIs or claiming syntax validation proves an inbox is real. |
| Logs/reports/metrics | Extend existing Audit Logs, Trips, Boarding, Notifications, Overspeed, and Analytics queries/exports. | Event sourcing or duplicate logging subsystems. |
| Student activity/history | One organized Student detail/activity view with a separate Trips table and separate date/time display. | Duplicate history databases. |
| Driver license | Private Laravel upload, file/type/size validation, authorized access, and status display. | Public URLs, Firebase Storage, or a document-management platform. |
| Franchise/authorization | Confirm exact document/field, then add the minimum private record/status needed. | A licensing-management platform before the requirement is confirmed. |
| Direct QR boarding | Successful authorized camera scan boards immediately; retain security and duplicate guards. | Removing server validation or redesigning the whole QR system. |
| UI/UX | Improve the active module using Bootstrap, clear navigation, modals/icons/feedback, and concise information. | Rebuilding the entire Laravel frontend at once. |
| Flutter | Mirror finalized Laravel/API behavior in focused role screens with user-friendly navigation. | Blind desktop copying or direct Firestore writes. |
| Testing evidence | Record real counts, videos, test conditions, failures, and dates. | Fabricated metrics or claiming one month before it occurs. |

## Effort and priority ranking

### Major / high-risk
- Structured-name compatibility across registration, accounts, APIs, and Flutter.
- Direct QR boarding workflow change.
- Wait Request expiry/countdown plus typed request-scoped messages.
- Company-scoped reports/metrics only to the extent supported by existing ownership.
- Flutter role navigation and screen reorganization.

### Moderate
- Student detail/activity/history and separate Trips table.
- Cascading geographic address dropdowns.
- Private Driver license upload and validation.
- Consistent Company/provider terminology and Company information presentation.
- Account detail organization and email verification workflow.

### Small / lower-risk
- Driver action icons and quick Active/Inactive control.
- Separate displayed date and time.
- Modals for appropriate actions.
- Bus dropdown improvements.
- Removal/collapse of nonessential displayed details.

### Evidence/paper-dependent
- One-month and field-condition testing.
- Bus-status testing video.
- GPS/ETA validation and threshold justification.
- Chapter 4 operational metrics and manuscript/diagram corrections.
- Exact franchise/authorization type confirmation.

## Decision gate for every task

Before adding a table, column, service, dependency, or realtime mechanism, answer:

1. Is it explicitly required by the signed form or owner clarification?
2. Can existing data/models safely satisfy it?
3. Is persistence or server enforcement genuinely necessary?
4. Is there a smaller implementation that remains correct, secure, testable, and explainable to the panel?

If the smaller implementation is sufficient, use it and record the limitation honestly.

## Required module-by-module UI/UX pairing

UI/UX is part of each signed functional revision, not a separate whole-system redesign to postpone until the end. When a workflow is actively changed, complete the directly related usability work in the same scoped phase and test both behavior and presentation. Do not redesign unrelated screens merely for visual consistency.

| Functional revision | UI/UX that must be completed with it |
| --- | --- |
| Company terminology/information | Clear provider-facing labels, concise Company information, responsive Company management/forms, inline validation, and understandable actions. Geographic Barangay wording remains distinct. |
| Structured Student names | Responsive First/Middle/Last/Suffix fields, optional markers, autocomplete, inline errors, old-input preservation, and readable Student name display on the touched registration/detail surfaces. |
| Structured Parent names | Apply the same name interaction pattern to Parent registration/edit and touched Parent account surfaces. |
| Structured Driver names and license | Apply the name pattern plus private license-upload guidance, validation feedback, status, accessible action icons, quick Active/Inactive control, confirmations, and responsive Driver Management presentation. |
| Company/Super Admin account names | Apply the name pattern and organized account details when those account create/edit/profile workflows are converted. After behavior stabilizes, split the overloaded Management experience into focused Companies, Company Admins, Archives, and Maintenance navigation without broadly redesigning the unrelated Super Admin dashboard or rewriting business logic. |
| Student activity/history | One organized Student detail/activity surface, a distinct Trips table, separate displayed date/time, useful empty states, and responsive navigation/modal behavior. |
| Wait Request timer/messages | Improve the Student request/status/countdown/message experience and the corresponding Driver response/countdown/message experience together with the server behavior; include loading, expired, closed, empty, error, and success states. |
| Direct QR boarding | Make scan outcome and immediate boarded/error states obvious, concise, accessible, and safe without adding a second confirmation that contradicts the signed workflow. |
| Logs/reports/metrics | Provide understandable filters, labels, summaries, empty states, tables/cards, export/print behavior, and responsive presentation using existing reporting data. |
| Address/Bus/Franchise controls | Use clear cascading address fields, authorized Bus dropdowns, concise private-document guidance/status, and field-specific validation in the exact forms being revised. |
| Flutter mirroring | Mirror each finalized workflow later with mobile-appropriate focused screens and navigation; never treat a Laravel UI change as proof that Flutter was changed. |

For structured-name registration/account forms, keep the Company selector and Contact Number full-row when they belong to the same information section. On a sufficiently wide form container, place First, Middle, Last, and Suffix in one readable row using sensible proportions (give Last Name more space and Suffix less); use two fields per row at medium widths and stack them on phones. Do not force four equal narrow columns inside a constrained card merely to keep them on one line. Middle Name accepts either the full middle name or a legitimate initial; do not reduce the stored field to middle-initial-only.

For account creation, ordinary validation plus a clear success state is normally preferable to repetitive confirmation modals. Use confirmation for destructive or genuinely consequential actions. Never show or email plaintext passwords; account ownership/setup must use the approved Laravel verification or password-setup workflow. Company-level deactivation must not be added until its effects on linked people, active Trips, sessions/tokens, and access are explicitly defined and tested.

After all signed modules are implemented, perform only a final cross-screen consistency and accessibility audit for shared navigation, terminology, spacing, responsive behavior, and states. That final audit must not become a second broad redesign or duplicate already completed module work.
