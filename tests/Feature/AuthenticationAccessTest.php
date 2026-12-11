<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class AuthenticationAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_redirects_each_user_to_their_authorized_area(): void
    {
        $administrator = User::factory()->create([
            'email' => 'sdm@example.test',
            'password' => 'StrongPassword!123',
            'role' => 'administrator',
        ]);

        $this->get(route('login'))->assertOk();
        $this->post(route('login.store'), [
            'email' => $administrator->email,
            'password' => 'StrongPassword!123',
        ])->assertRedirect(route('employees.index'));
        $this->assertAuthenticatedAs($administrator);
    }

    public function test_login_errors_are_presented_as_toastr_notifications(): void
    {
        $this->from(route('login'))->post(route('login.store'), [
            'email' => 'invalid@example.test',
            'password' => 'incorrect',
        ])->assertRedirect(route('login'))->assertSessionHasErrors('email');

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('toastr.error', false)
            ->assertDontSee('alert-danger', false);
    }

    public function test_administrator_can_manage_employees_and_view_lateness_but_not_schedules(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'administrator']));

        $this->get(route('employees.index'))
            ->assertOk()
            ->assertSee('Data Master')
            ->assertDontSee('Data Shift');
        $this->get(route('attendance.comparison'))->assertOk()->assertSee('Laporan Absensi');
        $this->get(route('schedules.index'))->assertForbidden();
        $this->get(route('dashboard'))->assertForbidden();
    }

    public function test_super_user_can_manage_accounts_and_create_a_unit_user(): void
    {
        $this->signInAsSuperUser();
        $departmentId = DB::table('departments')->insertGetId([
            'department_name' => 'Unit Akun',
        ], 'department_id');

        $this->get(route('users.index'))
            ->assertOk()
            ->assertSee('Data Shift')
            ->assertSee('Operasional');
        $this->post(route('users.store'), [
            'name' => 'Pengguna Unit',
            'email' => 'unit@example.test',
            'role' => 'unit_user',
            'department_id' => $departmentId,
            'password' => 'StrongPassword!123',
            'password_confirmation' => 'StrongPassword!123',
        ])->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'unit@example.test',
            'role' => 'unit_user',
            'department_id' => $departmentId,
        ]);
    }

    public function test_unit_user_only_sees_and_uploads_schedules_for_their_unit(): void
    {
        $unitId = DB::table('departments')->insertGetId(['department_name' => 'Unit Utama'], 'department_id');
        $otherUnitId = DB::table('departments')->insertGetId(['department_name' => 'Unit Lain'], 'department_id');
        $unitEmployeeId = DB::table('employees')->insertGetId([
            'employee_code' => 'UNIT-001',
            'employee_name' => 'Pegawai Unit Utama',
            'department_id' => $unitId,
            'is_active' => true,
        ], 'employee_id');
        DB::table('employees')->insert([
            'employee_code' => 'OTHER-001',
            'employee_name' => 'Pegawai Unit Lain',
            'department_id' => $otherUnitId,
            'is_active' => true,
        ]);
        DB::table('employee_schedules')->insert([
            'employee_id' => $unitEmployeeId,
            'work_date' => '2026-12-10',
            'shift_id' => DB::table('shifts')->where('shift_code', 'PAGI')->value('shift_id'),
        ]);

        $this->actingAs(User::factory()->create([
            'role' => 'unit_user',
            'department_id' => $unitId,
        ]));

        $this->get(route('schedules.index'))
            ->assertOk()
            ->assertSee('Pegawai Unit Utama')
            ->assertDontSee('Pegawai Unit Lain');
        $this->get(route('schedules.template'))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->get(route('employees.index'))->assertForbidden();
        $this->get(route('attendance.comparison'))->assertForbidden();
        $this->get(route('schedules.create'))->assertForbidden();

        $workbook = new Spreadsheet();
        $sheet = $workbook->getActiveSheet();
        $sheet->setTitle('Jadwal');
        $sheet->fromArray([
            ['employee_code', 'work_date', 'shift_code', 'start_time', 'end_time'],
            ['OTHER-001', '2026-12-11', 'PAGI', '', ''],
        ], null, 'A1');
        $path = tempnam(sys_get_temp_dir(), 'unit-schedule-');

        try {
            (new Xlsx($workbook))->save($path);
            $this->post(route('schedules.import'), [
                'file' => new UploadedFile(
                    $path,
                    'unit-jadwal.xlsx',
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    null,
                    true
                ),
            ])->assertSessionHas('schedule_import_errors', fn (array $errors) => str_contains($errors[0], 'bukan dari unit Anda'));

            $this->assertDatabaseMissing('employee_schedules', [
                'work_date' => '2026-12-11',
            ]);
        } finally {
            $workbook->disconnectWorksheets();
            if (file_exists($path)) {
                unlink($path);
            }
        }
    }
}
