CURRENT DIRECTION NOTE

This folder is reference/archive only.

The active source of truth is:
- docs/project-context/handoff-summary.txt
- the current Laravel codebase
- AGENTS.md project rules

Mobile direction:
- The current mobile app direction is Flutter, not Android native.
- Android / Play Store first is acceptable.
- iOS deployment can be skipped for now.
- Flutter code may still be written with iOS compatibility in mind for later.

Architecture direction:
- Laravel + MySQL remain the source of truth and handle all writes.
- Firestore is live operational data only.
- Web/mobile clients may direct-read Firestore only for selected live tracking and only with Firebase Auth + Security Rules.
- Clients must not write directly to Firestore.
- Laravel Sanctum is planned for mobile/API authentication before Flutter UI implementation.

How to use old archive files:
- Treat old Android-native wording as historical only.
- Treat Flutter-related notes as useful background, not implementation truth.
- Do not copy archive instructions blindly into the current codebase.
- Prefer the handoff-summary file and current source code when planning new work.
