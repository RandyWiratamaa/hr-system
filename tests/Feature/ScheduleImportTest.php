<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class ScheduleImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_downloads_a_template_with_instructions_and_shift_choices(): void
    {
        $this->signInAsSuperUser();

        $response = $this->get(route('schedules.template'));
        $response->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $path = tempnam(sys_get_temp_dir(), 'schedule-template-');
        try {
            file_put_contents($path, $response->streamedContent());
            $workbook = IOFactory::load($path);

            $this->assertSame(['Jadwal', 'Daftar Shift', 'Daftar Pegawai', 'Panduan'], $workbook->getSheetNames());
            $this->assertSame('employee_code', $workbook->getSheetByName('Jadwal')->getCell('A1')->getValue());
            $this->assertSame('=KodeShift', $workbook->getSheetByName('Jadwal')->getCell('C2')->getDataValidation()->getFormula1());
            $this->assertSame('Pilih kode shift pada dropdown atau lihat sheet Daftar Shift.', $workbook->getSheetByName('Panduan')->getCell('B6')->getValue());

            $workbook->disconnectWorksheets();
        } finally {
            if (file_exists($path)) {
                unlink($path);
            }
        }
    }

    public function test_bulk_upload_adds_missing_schedules_without_overwriting_existing_ones(): void
    {
        $this->signInAsSuperUser();

        $existingEmployeeId = DB::table('employees')->insertGetId([
            'employee_code' => 'EXISTING-1',
            'employee_name' => 'Pegawai Sudah Terjadwal',
            'employee_type' => 'shift',
            'is_active' => true,
        ], 'employee_id');
        $newEmployeeId = DB::table('employees')->insertGetId([
            'employee_code' => 'NEW-1',
            'employee_name' => 'Pegawai Baru',
            'employee_type' => 'shift',
            'is_active' => true,
        ], 'employee_id');
        $morningShiftId = DB::table('shifts')->where('shift_code', 'PAGI')->value('shift_id');
        $nightShiftId = DB::table('shifts')->where('shift_code', 'MALAM')->value('shift_id');
        DB::table('employee_schedules')->insert([
            'employee_id' => $existingEmployeeId,
            'work_date' => '2026-12-01',
            'shift_id' => $morningShiftId,
            'source_shift_code' => 'PAGI',
            'scheduled_start_time' => '07:00:00',
            'scheduled_end_time' => '14:00:00',
        ]);

        $workbook = new Spreadsheet();
        $sheet = $workbook->getActiveSheet();
        $sheet->setTitle('Jadwal');
        $sheet->fromArray([
            ['employee_code', 'work_date', 'shift_code', 'start_time', 'end_time'],
            ['EXISTING-1', '2026-12-01', 'MALAM', '21:00', '07:00'],
            ['NEW-1', '2026-12-01', 'MALAM', '', ''],
        ], null, 'A1');
        $path = tempnam(sys_get_temp_dir(), 'schedule-import-');

        try {
            (new Xlsx($workbook))->save($path);
            $response = $this->post(route('schedules.import'), [
                'file' => new UploadedFile(
                    $path,
                    'jadwal.xlsx',
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    null,
                    true
                ),
            ]);

            $response->assertRedirect(route('schedules.index'))
                ->assertSessionHas('schedule_import_result', ['inserted' => 1, 'skipped' => 1]);
            $this->assertDatabaseHas('employee_schedules', [
                'employee_id' => $existingEmployeeId,
                'work_date' => '2026-12-01',
                'shift_id' => $morningShiftId,
                'source_shift_code' => 'PAGI',
            ]);
            $this->assertDatabaseHas('employee_schedules', [
                'employee_id' => $newEmployeeId,
                'work_date' => '2026-12-01',
                'shift_id' => $nightShiftId,
                'scheduled_start_time' => '21:00:00',
                'scheduled_end_time' => '07:00:00',
            ]);
        } finally {
            $workbook->disconnectWorksheets();
            if (file_exists($path)) {
                unlink($path);
            }
        }
    }
}
