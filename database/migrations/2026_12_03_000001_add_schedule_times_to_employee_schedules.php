<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('employee_schedules', 'scheduled_start_time')) {
            Schema::table('employee_schedules', function (Blueprint $table) {
                $table->time('scheduled_start_time')->nullable();
            });
        }

        if (! Schema::hasColumn('employee_schedules', 'scheduled_end_time')) {
            Schema::table('employee_schedules', function (Blueprint $table) {
                $table->time('scheduled_end_time')->nullable();
            });
        }

        if (! Schema::hasColumn('employee_schedules', 'updated_at')) {
            Schema::table('employee_schedules', function (Blueprint $table) {
                $table->timestamp('updated_at')->nullable();
            });
        }

        foreach ([
            ['REG', 'Reguler', '08:00:00', '16:00:00', false],
            ['PAGI', 'Pagi', '07:00:00', '14:00:00', false],
            ['SIANG', 'Siang', '14:00:00', '21:00:00', false],
            ['MALAM', 'Malam', '21:00:00', '07:00:00', false],
            ['OFF', 'Libur', null, null, true],
        ] as [$code, $name, $start, $end, $dayOff]) {
            DB::table('shifts')->insertOrIgnore([
                'shift_code' => $code,
                'shift_name' => $name,
                'start_time' => $start,
                'end_time' => $end,
                'is_day_off' => $dayOff,
            ]);
        }
    }

    public function down(): void
    {
        // Schedule times are retained to avoid removing user-entered roster data.
    }
};
