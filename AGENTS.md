# School Service Monitoring System — Permanent Project Rules

## Core stack
- Laravel 12
- Blade
- Bootstrap only
- MySQL via XAMPP/phpMyAdmin

## Locked architecture
- MySQL is the permanent source of truth.
- Laravel handles all writes, validation, approvals, logs, and business logic.
- Firestore is for live operational data only.
- Clients may direct-read Firestore later, but must not write directly to it.
- Firestore client access must use Firebase Auth + Security Rules.
- Laravel Sanctum is for later API/mobile authentication.
- Sensitive uploads must stay in Laravel private/local storage.
- No direct Firestore write from clients.
- No Firebase Storage for sensitive documents.
- No SMS OTP for now.
- No Tailwind.
- No Breeze UI.

## UI and coding rules
- Use Bootstrap only.
- Use Blade only for the current web UI.
- Keep the current project structure and naming style.
- Use role-based route groups.
- Use simple controllers and explicit validation.
- Preserve same-barangay filtering and ownership restrictions.
- Do not redesign unrelated modules during a step.
- Prefer extending existing working code over rewriting stable code.
- Avoid rework, duplicate systems, duplicate files, and throwaway files.
- Prefer final/permanent implementations when possible.
- If something is only groundwork or a temporary bridge, clearly label it as temporary.

## File hygiene rules
- Prefer modifying existing files into their final form when possible.
- Avoid creating junk temporary files.
- If a temporary file is no longer needed and cannot become part of the final system, remove it cleanly.
- Avoid unnecessary database clutter or junk fields.

## Permanent safe-change workflow
- These rules apply to every implementation, fix, cleanup, migration, and UI task in this repository, including future chats.
- Before editing, read this file and the current handoff, inspect the relevant code paths and tests, and state the exact included and excluded scope.
- Make the smallest coherent change that satisfies the active step. Extend stable behavior; do not broadly rewrite working modules for convenience.
- Touch only files directly required by the active step. Preserve unrelated tracked, modified, and untracked user files exactly as found.
- Do not delete files, folders, columns, records, compatibility code, or legacy relationships merely because they appear unused. Prove they are unused through repository references, runtime implications, migration history, and tests, and remove them only when deletion is explicitly in scope.
- Database changes must be additive whenever practical and must include a migration, existing-data backfill or compatibility plan, rollback consideration, integrity verification, and focused tests. Never run destructive cleanup against production data without explicit permission.
- Preserve role authorization, tenant ownership, same-scope filtering, historical records, private-file access, and API/mobile compatibility during transitions.
- Never perform blind terminology replacement when a term has both domain and geographic meanings, especially Company versus Barangay.
- Run syntax/static checks, focused tests, and proportionate regression tests after edits. Treat test-environment failures separately from code regressions; do not alter unrelated behavior merely to make an unrelated stale test pass.
- Deadline pressure is never permission to guess, skip relevant inspection, bypass authorization or ownership checks, omit migration/backfill/rollback safeguards, or claim completion without tests. Move faster through small scoped steps and reuse established tested patterns, not through riskier broad rewrites.
- Actively prevent avoidable mistakes: verify exact targets and assumptions before mutation, inspect diffs after edits, validate existing-data integrity after migrations, and stop to correct and retest any failure before continuing to the next revision item.
- Report exactly what changed, what was intentionally left unchanged, all test results and remaining failures, whether migrations were applied, and the next safe step. Never describe partial or unverified work as complete.
- Do not deploy, upload, publish, rotate credentials, or alter production data unless the user explicitly authorizes that external action.

## Permanent database safety rules
- Treat every schema-reset, database-wipe, broad delete, truncate, restore, and destructive seeder operation as destructive even when a command includes `--env=testing`.
- Never run `migrate:fresh`, `migrate:reset`, `migrate:refresh`, `db:wipe`, broad `DROP`/`TRUNCATE` SQL, destructive seeders, or equivalent commands against the normal development, recovery, staging, or production database.
- Destructive test setup may run only when all of the following are proven from Laravel's effective runtime configuration immediately before execution: the environment is `testing`; a dedicated `.env.testing` exists; the resolved database name follows the approved testing-only naming rule; and that database name differs from every development, recovery, staging, and production database.
- Never assume that `--env=testing`, `phpunit.xml`, `tests/TestCase.php`, or an intended environment proves database isolation. Report the resolved connection, host, and database name without exposing credentials before any destructive database command.
- Preserve an application-level/Artisan-level guard that refuses destructive testing commands unless the effective environment and database name are explicitly testing-only. A missing `.env.testing`, ambiguous database identity, missing guard, or failed isolation proof is a hard stop.
- Before any explicitly authorized destructive local database operation, create a timestamped full backup, verify its size and checksum, record current migration status and core counts, and state the exact target and recovery plan. Never overwrite the only backup.
- Before every migration or import, resolve and report the effective database connection, host, and exact database name. When existing records are present, take and checksum a timestamped backup before mutation.
- Before every automated test, prove from effective runtime configuration that the connection is isolated SQLite `:memory:` or a dedicated disposable testing database distinct from development, recovery, staging, and production. A prompt or `--env=testing` flag alone is never proof of isolation; if isolation cannot be proven, stop without running the command.
- During recovery, do not run a broad migration command while an unverified pending migration exists. Reconcile actual schema and migration history first, then apply only explicitly inspected migration paths in dependency order.
- Never manually mark a migration as applied unless recovery inspection proves the existing schema is exactly equivalent, data preservation requires reconciliation, the decision is documented, and a verified backup exists.
- Do not delete apparently empty or leftover tables blindly. Verify row counts, exact schema, indexes, foreign keys, incoming references, migration state, and backup coverage before proposing a controlled reconciliation.
- Automated tests must use only the isolated testing database. Recovery and development databases may receive non-destructive integrity checks and manual smoke tests, but never destructive test setup.
- After migrations, imports, or restoration, verify record counts, foreign-key and logical-link integrity, compatibility data, private-file references, and migration status before resuming feature work.
- Database incidents must be reported honestly in the handoff with cause, affected database, commands, backups/checksums, recovered and unrecoverable data, verification results, and permanent prevention measures. Never hide an incident or fabricate missing records.
- Preserve incident and recovery evidence. Do not delete recovery dumps, source backups, uploaded files, or isolated recovery databases until the owner explicitly authorizes cleanup after verification.
- Every future chat or agent must follow these safeguards even when a prompt omits them or asks to move quickly. Deadline pressure never overrides database isolation, backup, integrity, or authorization requirements.

## Live update rules
- Firestore realtime should be used for selected live bus tracking only.
- Light polling is the preferred permanent direction for student/driver waiting-state and request-response UI unless a later step clearly requires otherwise.

## Dashboard and polish rules
- Do not do broad dashboard redesigns all at once.
- Apply UI polish module-by-module when that module is actively being worked on.
- Preserve stable working logic and layer improvements on top of it.
- When an authorized role dashboard receives the established fixed hamburger/offcanvas header pattern, use the Super Admin and Student headers as the interaction reference. Preserve a clickable avatar that opens Profile and include consistent, accessible hover, keyboard-focus, and active feedback instead of inventing a different interaction per role.

## Revision scope and anti-overengineering rules
- Read `docs/project-context/revision-implementation-guardrails.md` before implementing any signed panel revision.
- Read and follow `docs/project-context/canonical-revision-execution-plan.md` before selecting or implementing the next signed revision. Do not skip or reorder its active steps without a verified dependency reason recorded in the handoff.
- Implement the smallest behavior that directly satisfies the signed wording and owner clarification. Do not infer a database-wide redesign from a user-facing terminology correction.
- Use `Company` for the transportation provider in visible UI/business wording and retain `Barangay` for geographic location/address. Legacy internal `barangay_id` keys may remain when ownership is one provider per existing scope and isolation remains correct.
- Add schema/state only when the requested behavior must persist, cannot safely use existing records, or requires enforceable authorization. Do not add duplicate ownership columns merely for naming consistency.
- Prioritize features explicitly required by the signed compliance form and the owner's recorded panel clarifications. Do not implement something merely because it seems useful, modern, or desirable when it is absent from those requirements.
- Treat unsolicited enhancements and owner ideas outside the active signed requirement as optional backlog. Explain that classification briefly and defer them until all signed system revisions are complete, unless the owner explicitly promotes one after hearing its time, risk, and dependency impact.
- Before implementation, critically self-review the proposed design against this file, the signed scope, implementation guardrails, current code, deadline, backward compatibility, and test burden. Remove unnecessary tables, columns, abstractions, services, dependencies, duplicate storage, broad rewrites, premature optimizations, and unrelated UI work without requiring the owner to identify them.
- Choose the smallest complete, secure, testable, and panel-defensible implementation. The owner should not need to act as the technical reviewer; surface material ambiguities and tradeoffs yourself in clear Taglish.

## Flutter revision mirroring rules
- The Flutter application is a separate project and must never be described as updated merely because Laravel web or API work is complete.
- Before changing a web/API workflow that has a mobile counterpart, read and update `docs/project-context/flutter-revision-mirror.md` with the Laravel status, required Flutter work, API dependency, exclusions, and verification state.
- When the Flutter project is available, read this repository's `AGENTS.md`, `docs/project-context/handoff-summary.txt`, `docs/project-context/signed-major-revision-system-scope.md`, and `docs/project-context/flutter-revision-mirror.md` before editing it.
- Mirror applicable signed major/minor revisions in Flutter without copying desktop layout literally. Preserve the same authorization, validation, Company ownership, status meanings, timers, messages, histories, and privacy rules through Laravel APIs.
- Flutter must use role-appropriate navigation and multiple focused screens or sections. Do not place an entire role workflow in one long single page. Use a clear app bar and drawer/hamburger or another established mobile navigation pattern when the role has multiple destinations.
- Apply user-friendly mobile UX: plain labels, obvious primary actions, short forms, progressive disclosure, readable cards/lists, empty/loading/error/success states, touch-friendly controls, confirmation for risky actions, accessible semantics, and no developer-facing migration terminology.
- Do not add direct Firestore writes from Flutter. MySQL/Laravel remain authoritative for writes; Firestore remains limited to approved live tracking reads.
- After Flutter changes, run formatting, static analysis, focused widget/unit tests, API integration checks, signed build verification when applicable, and real-device tests. Record anything unverified explicitly in the mirror file.

## Response style for this repository
Before making changes:
1. Read `AGENTS.md`.
2. Read `docs/project-context/handoff-summary.txt`.
3. Inspect the relevant controller, model, route, migration, and Blade files first.
4. Summarize what is already implemented before editing.
5. Do not overwrite more complete logic/models with simplified versions.

When responding:
- Explain what the step is.
- Say what is included and what is not included.
- Say exactly which file to open.
- Say whether to replace the whole file or only part.
- Give exact code or exact edits.
- Then give terminal commands.
- Then give a manual test checklist.
- Then say what the step achieves.
- Then say what the next logical step is.
