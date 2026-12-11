<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AttendanceComparisonTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_marks_late_attendance_in_red_and_calculates_minutes(): void
    {
        $this->signInAsAdministrator();

        $employeeId = DB::table('employees')->insertGetId([
            'employee_code' => 'E-101',
            'employee_name' => 'Karyawan Terlambat',
            'employee_type' => 'regular',
            'is_active' => true,
        ], 'employee_id');
        $shiftId = DB::table('shifts')->where('shift_code', 'REG')->value('shift_id');
        DB::table('employee_schedules')->insert([
            'employee_id' => $employeeId,
            'work_date' => '2026-12-01',
            'shift_id' => $shiftId,
            'scheduled_start_time' => '08:00:00',
        ]);
        DB::table('attendance_daily')->insert([
            'employee_id' => $employeeId,
            'attendance_date' => '2026-12-01',
            'timezone1_check_in' => '08:17:00',
        ]);

        $this->get(route('attendance.comparison', [
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-05',
            'employee_id' => $employeeId,
        ]))
            ->assertOk()
            ->assertSee('17 menit')
            ->assertSee('Terlambat')
            ->assertSee('table-danger')
            ->assertSee('text-bg-danger')
            ->assertSee('name="date_from"', false)
            ->assertSee('name="date_to"', false)
            ->assertSee('name="employee_id"', false)
            ->assertSee('employee-filter')
            ->assertSee('minimumResultsForSearch: 0', false)
            ->assertDontSee('id="employee-search"', false);
    }

    public function test_it_counts_lateness_after_midnight_for_an_overnight_shift(): void
    {
        $this->signInAsAdministrator();

        $employeeId = DB::table('employees')->insertGetId([
            'employee_code' => 'E-102',
            'employee_name' => 'Karyawan Shift Malam',
            'employee_type' => 'shift',
            'is_active' => true,
        ], 'employee_id');
        $shiftId = DB::table('shifts')->where('shift_code', 'MALAM')->value('shift_id');
        DB::table('employee_schedules')->insert([
            'employee_id' => $employeeId,
            'work_date' => '2026-12-01',
            'shift_id' => $shiftId,
            'scheduled_start_time' => '21:00:00',
        ]);
        DB::table('attendance_daily')->insert([
            'employee_id' => $employeeId,
            'attendance_date' => '2026-12-01',
            'timezone1_check_in' => '00:10:00',
        ]);

        $this->get(route('attendance.comparison', [
            'date_from' => '2026-11-30',
            'date_to' => '2026-12-01',
        ]))
            ->assertOk()
            ->assertSee('190 menit');
    }

    public function test_it_rejects_an_end_date_before_the_start_date(): void
    {
        $this->signInAsAdministrator();

        $this->get(route('attendance.comparison', [
            'date_from' => '2026-12-05',
            'date_to' => '2026-12-01',
        ]))->assertSessionHasErrors('date_to');
    }
}
