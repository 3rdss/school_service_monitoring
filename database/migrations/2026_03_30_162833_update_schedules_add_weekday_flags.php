<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schedules', function (Blueprint $table) {
            $table->boolean('monday')->default(false)->after('schedule_name');
            $table->boolean('tuesday')->default(false)->after('monday');
            $table->boolean('wednesday')->default(false)->after('tuesday');
            $table->boolean('thursday')->default(false)->after('wednesday');
            $table->boolean('friday')->default(false)->after('thursday');
            $table->boolean('saturday')->default(false)->after('friday');
            $table->boolean('sunday')->default(false)->after('saturday');
        });

        DB::table('schedules')->where('day_of_week', 'Monday')->update(['monday' => true]);
        DB::table('schedules')->where('day_of_week', 'Tuesday')->update(['tuesday' => true]);
        DB::table('schedules')->where('day_of_week', 'Wednesday')->update(['wednesday' => true]);
        DB::table('schedules')->where('day_of_week', 'Thursday')->update(['thursday' => true]);
        DB::table('schedules')->where('day_of_week', 'Friday')->update(['friday' => true]);
        DB::table('schedules')->where('day_of_week', 'Saturday')->update(['saturday' => true]);
        DB::table('schedules')->where('day_of_week', 'Sunday')->update(['sunday' => true]);

        Schema::table('schedules', function (Blueprint $table) {
            $table->dropColumn('day_of_week');
        });
    }

    public function down(): void
    {
        Schema::table('schedules', function (Blueprint $table) {
            $table->string('day_of_week')->nullable()->after('schedule_name');
        });

        DB::table('schedules')->where('monday', true)->update(['day_of_week' => 'Monday']);
        DB::table('schedules')->where('tuesday', true)->update(['day_of_week' => 'Tuesday']);
        DB::table('schedules')->where('wednesday', true)->update(['day_of_week' => 'Wednesday']);
        DB::table('schedules')->where('thursday', true)->update(['day_of_week' => 'Thursday']);
        DB::table('schedules')->where('friday', true)->update(['day_of_week' => 'Friday']);
        DB::table('schedules')->where('saturday', true)->update(['day_of_week' => 'Saturday']);
        DB::table('schedules')->where('sunday', true)->update(['day_of_week' => 'Sunday']);

        Schema::table('schedules', function (Blueprint $table) {
            $table->dropColumn([
                'monday',
                'tuesday',
                'wednesday',
                'thursday',
                'friday',
                'saturday',
                'sunday',
            ]);
        });
    }
};