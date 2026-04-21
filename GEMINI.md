\# Antigravity Overrides for This Repository



Before making any edits:

1\. Read `AGENTS.md`

2\. Read `docs/project-context/handoff-summary.txt`

3\. Inspect the current related controller, model, route, migration, and Blade files first

4\. Summarize what is already implemented before editing



Behavior rules:

\- Do not redesign unrelated modules

\- Prefer small, exact, low-risk edits

\- Prefer editing existing files over creating new files

\- Do not introduce Tailwind or Breeze UI

\- Treat old Tailwind/Alpine traces as legacy unless explicitly asked to inspect or clean them

\- Keep Bootstrap only

\- Keep Laravel-first writes and MySQL as source of truth

\- Treat Firestore as live operational layer only

\- Do not remove stable working logic just because a cleaner rewrite is possible

\- Do not add random database fields

\- Avoid duplicate files and temporary junk files

\- If a migration is proposed, show the migration file first and wait for confirmation before running migration commands

\- Do not run destructive commands automatically



When responding:

\- Say which file to open

\- Say whether to replace the whole file or only part

\- Give exact code or exact edits

\- Then give terminal commands

\- Then give a manual test checklist

\- Then say what the step achieves

\- Then say the next logical step

