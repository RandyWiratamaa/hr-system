<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ScheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_and_schedule_pages_render(): void
    {
        $this->signInAsSuperUser();

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Aktivitas mingguan')
            ->assertSee('attendanceTrendChart');
        $this->get(route('schedules.index'))->assertOk();
        $this->get(route('schedules.create'))->assertOk();
        $this->get(route('employees.create'))->assertOk();
    }

    public function test_it_assigns_a_shift_and_uses_its_default_hours(): void
    {
        $this->signInAsSuperUser();

        $employeeId = DB::table('employees')->insertGetId([
            'employee_code' => 'E-001',
            'employee_name' => 'Karyawan Shift',
            'employee_type' => 'shift',
            'is_active' => true,
        ], 'employee_id');
        $shiftId = DB::table('shifts')->where('shift_code', 'MALAM')->value('shift_id');

        $response = $this->post(route('schedules.store'), [
            'employee_id' => $employeeId,
            'work_date' => '2026-12-01',
            'shift_id' => $shiftId,
        ]);

        $response->assertRedirect(route('schedules.index'));
        $this->assertDatabaseHas('employee_schedules', [
            'employee_id' => $employeeId,
            'work_date' => '2026-12-01',
            'shift_id' => $shiftId,
            'scheduled_start_time' => '21:00:00',
            'scheduled_end_time' => '07:00:00',
        ]);
    }

    public function test_it_prevents_duplicate_employee_schedules_for_the_same_date(): void
    {
        $this->signInAsSuperUser();

        $employeeId = DB::table('employees')->insertGetId([
            'employee_code' => 'E-002',
            'employee_name' => 'Karyawan Reguler',
            'employee_type' => 'regular',
            'is_active' => true,
        ], 'employee_id');
        $shiftId = DB::table('shifts')->where('shift_code', 'REG')->value('shift_id');
        DB::table('employee_schedules')->insert([
            'employee_id' => $employeeId,
            'work_date' => '2026-12-01',
            'shift_id' => $shiftId,
        ]);

        $response = $this->from(route('schedules.create'))->post(route('schedules.store'), [
            'employee_id' => $employeeId,
            'work_date' => '2026-12-01',
            'shift_id' => $shiftId,
        ]);

        $response->assertRedirect(route('schedules.create'));
        $response->assertSessionHasErrors('work_date');
    }

    public function test_employee_pagination_uses_compact_bootstrap_controls(): void
    {
        $this->signInAsSuperUser();

        for ($index = 1; $index <= 16; $index++) {
            DB::table('employees')->insert([
                'employee_code' => 'PAGE-'.$index,
                'employee_name' => 'Pegawai '.$index,
                'employee_type' => 'regular',
                'is_active' => true,
            ]);
        }

        $this->get(route('employees.index'))
            ->assertOk()
            ->assertSee('<ul class="pagination">', false)
            ->assertSee('<li class="page-item', false)
            ->assertDontSee('<svg', false);
    }
}
