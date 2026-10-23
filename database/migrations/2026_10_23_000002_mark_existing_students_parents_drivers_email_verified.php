<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * One-time compatibility backfill for Student, Parent, and Driver email confirmation (panel feedback,
 * 2026-10-23). Before this change no code set users.email_verified_at for these roles, so every existing
 * account (including pending registrations already sent to their Company, and archived accounts that may
 * be restored) would be locked out once confirmation is required. The owner chose to treat these existing
 * accounts as confirmed. Only these three roles with a null value change; other roles are untouched.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->whereIn('role', ['student', 'parent', 'driver'])
            ->whereNull('email_verified_at')
            ->update(['email_verified_at' => now()]);
    }

    /**
     * Intentionally a no-op: clearing the timestamps would lock these accounts out, and backfilled rows
     * cannot be told apart afterwards. Restore the pre-migration backup to return to the exact previous state.
     */
    public function down(): void
    {
    }
};
