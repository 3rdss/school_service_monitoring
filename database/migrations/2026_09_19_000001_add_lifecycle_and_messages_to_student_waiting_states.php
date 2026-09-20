<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // MySQL uses the existing unique student_id index to support the
        // student_id foreign key. Add the replacement left-most index in a
        // separate ALTER before removing the unique constraint.
        Schema::table('student_waiting_states', function (Blueprint $table) {
            $table->index(['student_id', 'is_active'], 'waiting_states_student_active_index');
        });

        Schema::table('student_waiting_states', function (Blueprint $table) {
            $table->dropUnique('student_waiting_states_student_id_unique');
        });

        Schema::table('student_waiting_states', function (Blueprint $table) {
            $table->foreignId('trip_id')->nullable()->after('pickup_point_id')
                ->constrained()->nullOnDelete();
            $table->foreignId('driver_id')->nullable()->after('trip_id')
                ->constrained()->nullOnDelete();
            $table->string('lifecycle_status', 32)->nullable()->after('driver_response');
            $table->timestamp('expires_at')->nullable()->after('driver_responded_at');

            $table->index(['barangay_id', 'bus_id', 'is_active'], 'waiting_states_company_bus_active_index');
            $table->index(['trip_id', 'is_active'], 'waiting_states_trip_active_index');
            $table->index(['is_active', 'expires_at'], 'waiting_states_active_expiry_index');
            $table->index('lifecycle_status', 'waiting_states_lifecycle_status_index');
        });

        Schema::table('student_waiting_states', function (Blueprint $table) {
            $activeStudentExpression = DB::getDriverName() === 'sqlite'
                ? 'CASE WHEN is_active = 1 THEN student_id ELSE NULL END'
                : 'IF(is_active = 1, student_id, NULL)';

            $table->unsignedBigInteger('active_student_id')
                ->nullable()
                ->virtualAs($activeStudentExpression)
                ->after('is_active');
            $table->unique('active_student_id', 'waiting_states_one_active_student_unique');
        });

        DB::table('student_waiting_states')
            ->where('is_active', true)
            ->whereNull('lifecycle_status')
            ->update(['lifecycle_status' => 'pending']);

        DB::table('student_waiting_states')
            ->where('is_active', false)
            ->where('driver_response', 'cannot_wait')
            ->whereNull('lifecycle_status')
            ->update(['lifecycle_status' => 'cannot_wait']);

        DB::table('student_waiting_states')
            ->where('is_active', false)
            ->whereNull('lifecycle_status')
            ->update(['lifecycle_status' => 'completed']);

        Schema::create('student_waiting_state_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_waiting_state_id')
                ->constrained('student_waiting_states')->restrictOnDelete();
            $table->foreignId('sender_user_id')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->string('sender_role', 16);
            $table->string('message', 1000);
            $table->timestamp('sent_at');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['student_waiting_state_id', 'id'], 'waiting_messages_request_poll_index');
            $table->index(['student_waiting_state_id', 'read_at'], 'waiting_messages_request_unread_index');
        });
    }

    public function down(): void
    {
        $hasMessages = Schema::hasTable('student_waiting_state_messages')
            && DB::table('student_waiting_state_messages')->exists();
        $hasMultipleRows = DB::table('student_waiting_states')
            ->select('student_id')
            ->groupBy('student_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($hasMessages || $hasMultipleRows) {
            throw new \RuntimeException(
                'Unsafe rollback refused: Step 4 request/message history exists and cannot fit the former one-row-per-Student schema.'
            );
        }

        Schema::dropIfExists('student_waiting_state_messages');

        Schema::table('student_waiting_states', function (Blueprint $table) {
            $table->dropUnique('waiting_states_one_active_student_unique');
            $table->dropColumn('active_student_id');
            $table->dropForeign(['trip_id']);
            $table->dropForeign(['driver_id']);
            $table->dropIndex('waiting_states_company_bus_active_index');
            $table->dropIndex('waiting_states_trip_active_index');
            $table->dropIndex('waiting_states_active_expiry_index');
            $table->dropIndex('waiting_states_lifecycle_status_index');
            $table->dropColumn(['trip_id', 'driver_id', 'lifecycle_status', 'expires_at']);
        });

        // Recreate the former uniqueness while the replacement index still
        // supports the foreign key, then remove only the replacement index.
        Schema::table('student_waiting_states', function (Blueprint $table) {
            $table->unique('student_id', 'student_waiting_states_student_id_unique');
        });

        Schema::table('student_waiting_states', function (Blueprint $table) {
            $table->dropIndex('waiting_states_student_active_index');
        });
    }
};
