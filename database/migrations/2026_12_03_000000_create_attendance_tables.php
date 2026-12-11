<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $createdTables = [];
        $employeeTypeAdded = false;

        if (! Schema::hasTable('departments')) {
            Schema::create('departments', function (Blueprint $table) {
                $table->bigIncrements('department_id');
                $table->string('department_name', 150)->unique();
            });
            $createdTables[] = 'departments';
        }

        if (! Schema::hasTable('employees')) {
            Schema::create('employees', function (Blueprint $table) {
                $table->bigIncrements('employee_id');
                $table->string('employee_code', 50)->unique();
                $table->string('employee_name', 150);
                $table->unsignedBigInteger('department_id')->nullable();
                $table->boolean('is_active')->default(true);
                $table->string('employee_type', 20)->default('regular');
                $table->timestamps();
                $table->foreign('department_id')->references('department_id')->on('departments')
                    ->cascadeOnUpdate()->nullOnDelete();
            });
            $createdTables[] = 'employees';
        } elseif (! Schema::hasColumn('employees', 'employee_type')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->string('employee_type', 20)->default('regular');
            });
            $employeeTypeAdded = true;
        }

        if (! Schema::hasTable('attendance_periods')) {
            Schema::create('attendance_periods', function (Blueprint $table) {
                $table->bigIncrements('period_id');
                $table->string('period_name', 100);
                $table->date('start_date');
                $table->date('end_date');
                $table->timestamps();
                $table->unique(['start_date', 'end_date']);
            });
            $createdTables[] = 'attendance_periods';
        }

        if (! Schema::hasTable('shifts')) {
            Schema::create('shifts', function (Blueprint $table) {
                $table->bigIncrements('shift_id');
                $table->string('shift_code', 30)->unique();
                $table->string('shift_name', 100)->nullable();
                $table->time('start_time')->nullable();
                $table->time('end_time')->nullable();
                $table->boolean('is_day_off')->default(false);
                $table->string('description')->nullable();
            });
            $createdTables[] = 'shifts';
        }

        if (! Schema::hasTable('employee_schedules')) {
            Schema::create('employee_schedules', function (Blueprint $table) {
                $table->bigIncrements('schedule_id');
                $table->unsignedBigInteger('employee_id');
                $table->date('work_date');
                $table->unsignedBigInteger('shift_id')->nullable();
                $table->string('source_shift_code', 30)->nullable();
                $table->time('scheduled_start_time')->nullable();
                $table->time('scheduled_end_time')->nullable();
                $table->timestamps();
                $table->unique(['employee_id', 'work_date']);
                $table->foreign('employee_id')->references('employee_id')->on('employees')->cascadeOnDelete();
                $table->foreign('shift_id')->references('shift_id')->on('shifts')->nullOnDelete();
            });
            $createdTables[] = 'employee_schedules';
        }

        if (! Schema::hasTable('attendance_daily')) {
            Schema::create('attendance_daily', function (Blueprint $table) {
                $table->bigIncrements('attendance_id');
                $table->unsignedBigInteger('employee_id');
                $table->date('attendance_date');
                $table->time('timezone1_check_in')->nullable();
                $table->time('timezone1_check_out')->nullable();
                $table->time('timezone2_check_in')->nullable();
                $table->time('timezone2_check_out')->nullable();
                $table->unsignedInteger('late_minutes')->default(0);
                $table->unsignedInteger('early_leave_minutes')->default(0);
                $table->unsignedInteger('absent_minutes')->default(0);
                $table->unsignedInteger('total_minutes')->default(0);
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->unique(['employee_id', 'attendance_date']);
                $table->foreign('employee_id')->references('employee_id')->on('employees')->cascadeOnDelete();
            });
            $createdTables[] = 'attendance_daily';
        }

        if (! Schema::hasTable('attendance_punches')) {
            Schema::create('attendance_punches', function (Blueprint $table) {
                $table->bigIncrements('punch_id');
                $table->unsignedBigInteger('employee_id');
                $table->dateTime('punch_datetime');
                $table->string('punch_type', 10)->default('UNKNOWN');
                $table->unsignedTinyInteger('timezone_group')->nullable();
                $table->string('source_value', 100)->nullable();
                $table->timestamps();
                $table->index(['employee_id', 'punch_datetime']);
                $table->foreign('employee_id')->references('employee_id')->on('employees')->cascadeOnDelete();
            });
            $createdTables[] = 'attendance_punches';
        }

        if (! Schema::hasTable('attendance_period_summaries')) {
            Schema::create('attendance_period_summaries', function (Blueprint $table) {
                $table->bigIncrements('summary_id');
                $table->unsignedBigInteger('period_id');
                $table->unsignedBigInteger('employee_id');
                $table->unsignedInteger('normal_work_minutes')->default(0);
                $table->unsignedInteger('actual_work_minutes')->default(0);
                $table->unsignedInteger('late_count')->default(0);
                $table->unsignedInteger('late_minutes')->default(0);
                $table->unsignedInteger('early_leave_count')->default(0);
                $table->unsignedInteger('early_leave_minutes')->default(0);
                $table->unsignedInteger('overtime_workday_minutes')->default(0);
                $table->unsignedInteger('overtime_holiday_minutes')->default(0);
                $table->decimal('attendance_days', 6, 2)->nullable();
                $table->string('source_attendance_days', 20)->nullable();
                $table->decimal('outside_days', 6, 2)->default(0);
                $table->decimal('absence_days', 6, 2)->default(0);
                $table->decimal('afl_days', 6, 2)->default(0);
                $table->string('pay_addition_label', 150)->nullable();
                $table->decimal('pay_overtime_amount', 14, 2)->nullable();
                $table->decimal('pay_subsidy_amount', 14, 2)->nullable();
                $table->decimal('pay_late_leave_deduction', 14, 2)->nullable();
                $table->decimal('pay_afl_amount', 14, 2)->nullable();
                $table->decimal('pay_deduction_amount', 14, 2)->nullable();
                $table->decimal('actual_pay_amount', 14, 2)->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->unique(['period_id', 'employee_id']);
                $table->foreign('period_id')->references('period_id')->on('attendance_periods')->cascadeOnDelete();
                $table->foreign('employee_id')->references('employee_id')->on('employees')->cascadeOnDelete();
            });
            $createdTables[] = 'attendance_period_summaries';
        }

        DB::table('shifts')->insertOrIgnore([
            ['shift_code' => 'REG', 'shift_name' => 'Reguler', 'start_time' => '08:00:00', 'end_time' => '16:00:00', 'is_day_off' => false],
            ['shift_code' => 'PAGI', 'shift_name' => 'Pagi', 'start_time' => '07:00:00', 'end_time' => '14:00:00', 'is_day_off' => false],
            ['shift_code' => 'SIANG', 'shift_name' => 'Siang', 'start_time' => '14:00:00', 'end_time' => '21:00:00', 'is_day_off' => false],
            ['shift_code' => 'MALAM', 'shift_name' => 'Malam', 'start_time' => '21:00:00', 'end_time' => '07:00:00', 'is_day_off' => false],
            ['shift_code' => 'OFF', 'shift_name' => 'Libur', 'start_time' => null, 'end_time' => null, 'is_day_off' => true],
        ]);

        Schema::create('attendance_schema_changes', function (Blueprint $table) {
            $table->string('change_name')->primary();
        });
        foreach ($createdTables as $tableName) {
            DB::table('attendance_schema_changes')->insert(['change_name' => 'table:'.$tableName]);
        }
        if ($employeeTypeAdded) {
            DB::table('attendance_schema_changes')->insert(['change_name' => 'column:employees:employee_type']);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('attendance_schema_changes')) {
            return;
        }

        $changes = DB::table('attendance_schema_changes')->pluck('change_name')->all();
        foreach (array_reverse($changes) as $change) {
            if (str_starts_with($change, 'column:')) {
                [, $tableName, $columnName] = explode(':', $change);
                if (Schema::hasColumn($tableName, $columnName)) {
                    Schema::table($tableName, function (Blueprint $table) use ($columnName) {
                        $table->dropColumn($columnName);
                    });
                }
            } elseif (str_starts_with($change, 'table:')) {
                Schema::dropIfExists(substr($change, 6));
            }
        }

        Schema::dropIfExists('attendance_schema_changes');
    }
};
