<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class AttendanceImportTemplateTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_user_can_download_the_attendance_import_reference_file(): void
    {
        $this->signInAsSuperUser();

        $this->get(route('imports.create'))
            ->assertOk()
            ->assertSee(route('imports.template'), false)
            ->assertSee('Unduh file acuan Excel');

        $response = $this->get(route('imports.template'));
        $response->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->assertHeader('content-disposition', 'attachment; filename=contoh-format-upload-absensi.xlsx');

        $path = tempnam(sys_get_temp_dir(), 'attendance-template-');
        try {
            file_put_contents($path, $response->streamedContent());
            $workbook = IOFactory::load($path);

            $this->assertSame(
                ['Jadwal Info', 'Stat. Absen', 'Lap. Log Absen', 'Exception Stat.', 'Panduan'],
                $workbook->getSheetNames()
            );
            $this->assertSame('GANTI: YYYY-MM-DD ~ YYYY-MM-DD', $workbook->getSheetByName('Jadwal Info')->getCell('B2')->getValue());
            $this->assertSame(1, $workbook->getSheetByName('Jadwal Info')->getCell('D3')->getValue());
            $this->assertSame('employee_code', $workbook->getSheetByName('Stat. Absen')->getCell('A4')->getValue());
            $this->assertSame('notes', $workbook->getSheetByName('Exception Stat.')->getCell('M4')->getValue());
            $this->assertSame('Isi data sesuai kolom pada empat sheet sumber. Jangan mengubah nama sheet yang diwajibkan.', $workbook->getSheetByName('Panduan')->getCell('A2')->getValue());

            $workbook->disconnectWorksheets();
        } finally {
            if (file_exists($path)) {
                unlink($path);
            }
        }
    }
}
