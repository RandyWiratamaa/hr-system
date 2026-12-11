<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class AttendanceImportScheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_excel_import_preserves_existing_schedules_and_shift_names(): void
    {
        $this->signInAsSuperUser();

        $employeeId = DB::table('employees')->insertGetId([
            'employee_code' => 'EXISTING-1',
            'employee_name' => 'Karyawan Terjadwal',
            'employee_type' => 'shift',
            'is_active' => true,
        ], 'employee_id');
        $existingShiftId = DB::table('shifts')->where('shift_code', 'PAGI')->value('shift_id');
        DB::table('employee_schedules')->insert([
            'employee_id' => $employeeId,
            'work_date' => '2026-12-01',
            'shift_id' => $existingShiftId,
            'source_shift_code' => 'PAGI',
            'scheduled_start_time' => '07:00:00',
            'scheduled_end_time' => '14:00:00',
        ]);
        DB::table('shifts')->insert([
            'shift_code' => '2',
            'shift_name' => 'Shift Siang Kustom',
            'start_time' => '13:00:00',
            'end_time' => '20:00:00',
            'is_day_off' => false,
        ]);

        $workbook = new Spreadsheet;
        $scheduleSheet = $workbook->getActiveSheet();
        $scheduleSheet->setTitle('Jadwal Info');
        $scheduleSheet->setCellValue('B2', '2026-12-01 ~ 2026-12-01');
        $scheduleSheet->setCellValue('D3', 1);
        $scheduleSheet->setCellValue('A5', 'EXISTING-1');
        $scheduleSheet->setCellValue('B5', 'Karyawan Terjadwal');
        $scheduleSheet->setCellValue('C5', 'Unit A');
        $scheduleSheet->setCellValue('D5', '2');
        $scheduleSheet->setCellValue('A6', 'NEW-1');
        $scheduleSheet->setCellValue('B6', 'Karyawan Baru');
        $scheduleSheet->setCellValue('C6', 'Unit A');
        $scheduleSheet->setCellValue('D6', '2');
        $workbook->createSheet()->setTitle('Stat. Absen');
        $workbook->createSheet()->setTitle('Lap. Log Absen');
        $workbook->createSheet()->setTitle('Exception Stat.');

        $path = tempnam(sys_get_temp_dir(), 'attendance-import-');
        try {
            (new Xlsx($workbook))->save($path);
            $upload = new UploadedFile(
                $path,
                'attendance.xlsx',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                null,
                true
            );

            $response = $this->post(route('imports.store'), ['file' => $upload]);

            $response->assertSessionHas('success', 'Import Excel berhasil. Jadwal shift yang sudah ada tetap dipertahankan.');
            $response->assertSessionHas('import_result', fn (array $result) => $result['jadwal'] === 1);
            $this->assertDatabaseHas('employee_schedules', [
                'employee_id' => $employeeId,
                'work_date' => '2026-12-01',
                'shift_id' => $existingShiftId,
                'source_shift_code' => 'PAGI',
                'scheduled_start_time' => '07:00:00',
            ]);
            $this->assertDatabaseHas('shifts', [
                'shift_code' => '2',
                'shift_name' => 'Shift Siang Kustom',
                'start_time' => '13:00:00',
            ]);
            $this->assertDatabaseHas('employee_schedules', [
                'employee_id' => DB::table('employees')->where('employee_code', 'NEW-1')->value('employee_id'),
                'work_date' => '2026-12-01',
                'source_shift_code' => '2',
            ]);
        } finally {
            $workbook->disconnectWorksheets();
            if (file_exists($path)) {
                unlink($path);
            }
        }
    }
}
