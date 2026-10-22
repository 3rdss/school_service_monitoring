<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * One-time compatibility backfill for Company Admin email confirmation (panel Step D).
 *
 * Before Step D no code ever set users.email_verified_at, so every existing Company Admin
 * (including archived ones that may be restored) would be locked out the moment the
 * confirmation check goes live. The owner decided on 2026-10-22 to treat these existing,
 * already-working accounts as confirmed. Only role = admin rows that are still null change;
 * other roles and already-confirmed admins are untouched.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->where('role', 'admin')
            ->whereNull('email_verified_at')
            ->update(['email_verified_at' => now()]);
    }

    /**
     * Intentionally a no-op: clearing the timestamps would lock every Company Admin out, and the
     * rows that were backfilled cannot be told apart afterwards. Restore the pre-migration backup
     * to return to the exact previous state.
     */
    public function down(): void
    {
    }
};
