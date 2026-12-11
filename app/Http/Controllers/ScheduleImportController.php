<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\NamedRange;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Throwable;

class ScheduleImportController extends Controller
{
    public function template()
    {
        $workbook = new Spreadsheet();
        $scheduleSheet = $workbook->getActiveSheet();
        $scheduleSheet->setTitle('Jadwal');
        $scheduleSheet->fromArray([[
            'employee_code',
            'work_date',
            'shift_code',
            'start_time',
            'end_time',
        ]], null, 'A1');
        $scheduleSheet->getStyle('A1:E1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '24476B']],
            'alignment' => ['horizontal' => 'center'],
        ]);
        foreach (['A' => 22, 'B' => 20, 'C' => 18, 'D' => 18, 'E' => 18] as $column => $width) {
            $scheduleSheet->getColumnDimension($column)->setWidth($width);
        }
        $scheduleSheet->getStyle('A2:A1001')->getNumberFormat()->setFormatCode('@');
        $scheduleSheet->getStyle('B2:B1001')->getNumberFormat()->setFormatCode('yyyy-mm-dd');
        $scheduleSheet->getStyle('D2:E1001')->getNumberFormat()->setFormatCode('hh:mm');
        $scheduleSheet->freezePane('A2');
        $scheduleSheet->setAutoFilter('A1:E1001');

        $shiftSheet = $workbook->createSheet();
        $shiftSheet->setTitle('Daftar Shift');
        $shiftSheet->fromArray([['shift_code', 'shift_name', 'start_time', 'end_time']], null, 'A1');
        $shifts = DB::table('shifts')->orderBy('shift_name')->get();
        foreach ($shifts as $index => $shift) {
            $row = $index + 2;
            $shiftSheet->fromArray([[
                $shift->shift_code,
                $shift->shift_name,
                $shift->start_time ? substr($shift->start_time, 0, 5) : '',
                $shift->end_time ? substr($shift->end_time, 0, 5) : '',
            ]], null, 'A'.$row);
        }
        $shiftSheet->getStyle('A1:D1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '24476B']],
        ]);
        foreach (['A' => 18, 'B' => 28, 'C' => 18, 'D' => 18] as $column => $width) {
            $shiftSheet->getColumnDimension($column)->setWidth($width);
        }
        $shiftSheet->freezePane('A2');

        $lastShiftRow = max(2, $shifts->count() + 1);
        $workbook->addNamedRange(new NamedRange('KodeShift', $shiftSheet, '$A$2:$A$'.$lastShiftRow));
        $shiftValidation = (new DataValidation())
            ->setType(DataValidation::TYPE_LIST)
            ->setErrorStyle(DataValidation::STYLE_STOP)
            ->setAllowBlank(false)
            ->setShowInputMessage(true)
            ->setShowErrorMessage(true)
            ->setPromptTitle('Kode shift')
            ->setPrompt('Pilih kode dari daftar shift.')
            ->setErrorTitle('Kode shift tidak dikenal')
            ->setError('Gunakan salah satu kode pada sheet Daftar Shift.')
            ->setFormula1('=KodeShift');
        for ($row = 2; $row <= 1001; $row++) {
            $scheduleSheet->getCell('C'.$row)->setDataValidation(clone $shiftValidation);
        }

        $employeeSheet = $workbook->createSheet();
        $employeeSheet->setTitle('Daftar Pegawai');
        $employeeSheet->fromArray([['employee_code', 'employee_name', 'department_name']], null, 'A1');
        $employeeQuery = DB::table('employees as e')
            ->leftJoin('departments as d', 'd.department_id', '=', 'e.department_id')
            ->where('e.is_active', true);
        if (Auth::user()->role === 'unit_user') {
            $employeeQuery->where('e.department_id', Auth::user()->department_id);
        }
        foreach ($employeeQuery->orderBy('e.employee_code')->get() as $index => $employee) {
            $employeeSheet->fromArray([[
                $employee->employee_code,
                $employee->employee_name,
                $employee->department_name ?? '',
            ]], null, 'A'.($index + 2));
        }
        $employeeSheet->getStyle('A1:C1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '24476B']],
        ]);
        foreach (['A' => 22, 'B' => 34, 'C' => 30] as $column => $width) {
            $employeeSheet->getColumnDimension($column)->setWidth($width);
        }
        $employeeSheet->getStyle('A2:A10000')->getNumberFormat()->setFormatCode('@');
        $employeeSheet->freezePane('A2');

        $guideSheet = $workbook->createSheet();
        $guideSheet->setTitle('Panduan');
        $guideSheet->fromArray([
            ['PANDUAN TEMPLATE JADWAL KERJA'],
            ['Satu baris mewakili satu karyawan pada satu tanggal kerja.'],
            ['Kolom', 'Cara mengisi'],
            ['employee_code', 'ID karyawan yang sudah terdaftar pada aplikasi.'],
            ['work_date', 'Tanggal dalam format YYYY-MM-DD, contoh 2026-12-03.'],
            ['shift_code', 'Pilih kode shift pada dropdown atau lihat sheet Daftar Shift.'],
            ['start_time', 'Jam mulai HH:MM; boleh kosong untuk memakai jam default shift.'],
            ['end_time', 'Jam selesai HH:MM; boleh kosong untuk memakai jam default shift.'],
            ['Contoh', 'EMP001 | 2026-12-03 | PAGI | 07:00 | 14:00'],
            ['Catatan', 'Upload hanya menambahkan jadwal yang belum ada. Jadwal karyawan/tanggal yang sudah ada tidak ditimpa.'],
            ['Unit', 'Akun unit hanya dapat mengupload jadwal untuk pegawai di unitnya (lihat sheet Daftar Pegawai).'],
        ], null, 'A1');
        $guideSheet->getStyle('A1:A1')->getFont()->setBold(true)->setSize(15);
        $guideSheet->getStyle('A3:B3')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '24476B']],
        ]);
        $guideSheet->getColumnDimension('A')->setWidth(24);
        $guideSheet->getColumnDimension('B')->setWidth(92);
        $guideSheet->getStyle('A1:B11')->getAlignment()->setWrapText(true);
        $guideSheet->getRowDimension(10)->setRowHeight(34);
        $guideSheet->getRowDimension(11)->setRowHeight(34);
        $workbook->setActiveSheetIndex(0);

        return response()->streamDownload(function () use ($workbook) {
            (new Xlsx($workbook))->save('php://output');
            $workbook->disconnectWorksheets();
        }, 'template-jadwal-karyawan.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx|max:10240',
        ]);

        try {
            $workbook = \PhpOffice\PhpSpreadsheet\IOFactory::load($request->file('file')->getRealPath());
        } catch (Throwable $exception) {
            report($exception);

            return back()->with('error', 'File Excel tidak dapat dibaca. Unduh template terbaru lalu coba kembali.');
        }

        $sheet = $workbook->getSheetByName('Jadwal');
        if ($sheet === null) {
            $workbook->disconnectWorksheets();

            return back()->with('error', 'Sheet "Jadwal" tidak ditemukan. Gunakan template jadwal yang disediakan.');
        }

        $rows = $sheet->toArray(null, true, true, false);
        $workbook->disconnectWorksheets();
        if (count($rows) > 5001) {
            return back()->with('error', 'Maksimal 5.000 baris jadwal per file.');
        }

        $employeeQuery = DB::table('employees')->where('is_active', true);
        if ($request->user()->role === 'unit_user') {
            $employeeQuery->where('department_id', $request->user()->department_id);
        }
        $employees = $employeeQuery->get()
            ->mapWithKeys(fn ($employee) => [(string) $employee->employee_code => (int) $employee->employee_id])
            ->all();
        $shifts = DB::table('shifts')->get()->keyBy('shift_code');
        $records = [];
        $errors = [];
        $seen = [];

        foreach ($rows as $rowIndex => $row) {
            if ($rowIndex === 0 || collect($row)->every(fn ($value) => $value === null || trim((string) $value) === '')) {
                continue;
            }

            $excelRow = $rowIndex + 1;
            try {
                $employeeCode = trim((string) ($row[0] ?? ''));
                $date = $this->parseDate($row[1] ?? null);
                $shiftCode = trim((string) ($row[2] ?? ''));
                if ($employeeCode === '') {
                    throw new \InvalidArgumentException('ID karyawan wajib diisi.');
                }
                if (!isset($employees[$employeeCode])) {
                    $reason = $request->user()->role === 'unit_user'
                        ? 'tidak ditemukan, nonaktif, atau bukan dari unit Anda.'
                        : 'tidak ditemukan atau nonaktif.';
                    throw new \InvalidArgumentException("ID karyawan '{$employeeCode}' {$reason}");
                }
                if ($shiftCode === '' || !isset($shifts[$shiftCode])) {
                    throw new \InvalidArgumentException("Kode shift '{$shiftCode}' tidak ditemukan.");
                }

                $employeeId = $employees[$employeeCode];
                $uniqueKey = $employeeId.'|'.$date;
                if (isset($seen[$uniqueKey])) {
                    throw new \InvalidArgumentException('ID karyawan dan tanggal kerja muncul lebih dari sekali di file.');
                }
                $seen[$uniqueKey] = true;

                $shift = $shifts[$shiftCode];
                $records[] = [
                    'employee_id' => $employeeId,
                    'work_date' => $date,
                    'shift_id' => $shift->shift_id,
                    'source_shift_code' => $shiftCode,
                    'scheduled_start_time' => $this->parseTime($row[3] ?? null) ?: $shift->start_time,
                    'scheduled_end_time' => $this->parseTime($row[4] ?? null) ?: $shift->end_time,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            } catch (\InvalidArgumentException $exception) {
                $errors[] = 'Baris '.$excelRow.': '.$exception->getMessage();
            }
        }

        if ($errors !== []) {
            return back()->with('error', 'Import dibatalkan karena ada data yang perlu diperbaiki.')
                ->with('schedule_import_errors', array_slice($errors, 0, 50));
        }
        if ($records === []) {
            return back()->with('error', 'Tidak ada baris jadwal untuk diimpor.');
        }

        $inserted = 0;
        DB::transaction(function () use ($records, &$inserted) {
            foreach ($records as $record) {
                $inserted += DB::table('employee_schedules')->insertOrIgnore($record);
            }
        });

        $result = [
            'inserted' => $inserted,
            'skipped' => count($records) - $inserted,
        ];

        return redirect()->route('schedules.index')
            ->with('schedule_import_result', $result)
            ->with('success', 'Jadwal Excel berhasil diproses. Jadwal yang sudah ada tidak ditimpa.');
    }

    private function parseDate(mixed $value): string
    {
        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value)->toDateString();
        }
        if (is_numeric($value) && (float) $value > 20000) {
            return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $value))->toDateString();
        }

        $date = trim((string) $value);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            throw new \InvalidArgumentException('Tanggal kerja wajib menggunakan format YYYY-MM-DD.');
        }

        $parsed = Carbon::createFromFormat('!Y-m-d', $date);
        if (!$parsed || $parsed->toDateString() !== $date) {
            throw new \InvalidArgumentException('Tanggal kerja tidak valid.');
        }

        return $date;
    }

    private function parseTime(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value)->format('H:i:s');
        }
        if (trim((string) $value) === '') {
            return null;
        }
        if (is_numeric($value) && (float) $value >= 0 && (float) $value < 1) {
            return gmdate('H:i:s', (int) round((float) $value * 86400) % 86400);
        }

        $time = trim((string) $value);
        if (!preg_match('/^([01]?\d|2[0-3]):([0-5]\d)(?::([0-5]\d))?$/', $time, $matches)) {
            throw new \InvalidArgumentException('Jam mulai/selesai harus menggunakan format HH:MM.');
        }

        return sprintf('%02d:%02d:%02d', (int) $matches[1], (int) $matches[2], (int) ($matches[3] ?? 0));
    }
}
