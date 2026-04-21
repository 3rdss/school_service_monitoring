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

## Live update rules
- Firestore realtime should be used for selected live bus tracking only.
- Light polling is the preferred permanent direction for student/driver waiting-state and request-response UI unless a later step clearly requires otherwise.

## Dashboard and polish rules
- Do not do broad dashboard redesigns all at once.
- Apply UI polish module-by-module when that module is actively being worked on.
- Preserve stable working logic and layer improvements on top of it.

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