---
trigger: always_on
---

Always read these before making edits:
- AGENTS.md
- GEMINI.md
- docs/project-context/handoff-summary.txt

This repository is Laravel 12 + Blade + Bootstrap only.
Do not use Tailwind or Breeze UI.
MySQL is the source of truth.
Firestore is the live operational layer only.
Do not redesign unrelated modules.
Prefer small, exact, low-risk edits.
Summarize first before editing.
Do not run destructive terminal or migration commands automatically.
If migrations are involved, inspect the migration file first and wait for confirmation before execution.
Treat old Tailwind/Alpine traces as legacy unless explicitly asked to inspect them.