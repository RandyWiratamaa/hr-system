<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Carbon\Carbon;
use Throwable;

class AttendanceImportController extends Controller
{
    public function create() { return view('imports.create'); }

    public function template()
    {
        $workbook = new Spreadsheet();
        $scheduleSheet = $workbook->getActiveSheet();
        $scheduleSheet->setTitle('Jadwal Info');
        $scheduleSheet->mergeCells('A1:AH1');
        $scheduleSheet->setCellValue('A1', 'FORMAT JADWAL INFO');
        $scheduleSheet->setCellValue('A2', 'Periode (wajib diisi)');
        $scheduleSheet->setCellValue('B2', 'GANTI: YYYY-MM-DD ~ YYYY-MM-DD');
        $scheduleSheet->setCellValue('A3', 'Tanggal');
        $scheduleSheet->setCellValue('A4', 'employee_code');
        $scheduleSheet->setCellValue('B4', 'employee_name');
        $scheduleSheet->setCellValue('C4', 'department_name');
        for ($day = 1; $day <= 31; $day++) {
            $column = Coordinate::stringFromColumnIndex($day + 3);
            $scheduleSheet->setCellValue($column.'3', $day);
            $scheduleSheet->setCellValue($column.'4', 'shift_code');
        }
        $scheduleSheet->getStyle('A1:AH1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 14],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '3448C5']],
        ]);
        $scheduleSheet->getStyle('A3:AH4')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '465FFF']],
            'alignment' => ['horizontal' => 'center'],
        ]);
        $scheduleSheet->getColumnDimension('A')->setWidth(22);
        $scheduleSheet->getColumnDimension('B')->setWidth(30);
        $scheduleSheet->getColumnDimension('C')->setWidth(24);
        for ($column = 4; $column <= 34; $column++) {
            $scheduleSheet->getColumnDimension(Coordinate::stringFromColumnIndex($column))->setWidth(13);
        }
        $scheduleSheet->freezePane('D5');
        $scheduleSheet->setAutoFilter('A4:AH500');

        $summarySheet = $workbook->createSheet();
        $summarySheet->setTitle('Stat. Absen');
        $summarySheet->setCellValue('A2', 'Periode (sama dengan Jadwal Info)');
        $summarySheet->setCellValue('B2', 'GANTI: YYYY-MM-DD ~ YYYY-MM-DD');
        $summaryHeaders = [
            'employee_code', 'employee_name', 'department_name', 'normal_work_minutes', 'actual_work_minutes',
            'late_count', 'late_minutes', 'early_leave_count', 'early_leave_minutes', 'overtime_workday_minutes',
            'overtime_holiday_minutes', 'attendance_days', 'outside_days', 'absence_days', 'afl_days',
            'pay_addition_label', 'pay_overtime_amount', 'pay_subsidy_amount', 'pay_late_leave_deduction',
            'pay_afl_amount', 'pay_deduction_amount', 'actual_pay_amount', 'notes',
        ];
        foreach ($summaryHeaders as $index => $header) {
            $summarySheet->setCellValue(Coordinate::stringFromColumnIndex($index + 1).'4', $header);
        }
        $summarySheet->getStyle('A4:W4')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '465FFF']],
        ]);
        $summarySheet->getColumnDimension('A')->setWidth(20);
        $summarySheet->getColumnDimension('B')->setWidth(28);
        $summarySheet->getColumnDimension('C')->setWidth(22);
        for ($column = 4; $column <= count($summaryHeaders); $column++) {
            $summarySheet->getColumnDimension(Coordinate::stringFromColumnIndex($column))->setWidth(22);
        }
        $summarySheet->freezePane('A5');
        $summarySheet->setAutoFilter('A4:W500');

        $logSheet = $workbook->createSheet();
        $logSheet->setTitle('Lap. Log Absen');
        $logSheet->setCellValue('A2', 'Periode (sama dengan Jadwal Info)');
        $logSheet->setCellValue('B2', 'GANTI: YYYY-MM-DD ~ YYYY-MM-DD');
        for ($day = 1; $day <= 31; $day++) {
            $column = Coordinate::stringFromColumnIndex($day);
            $logSheet->setCellValue($column.'4', $day);
            $logSheet->getColumnDimension($column)->setWidth(13);
        }
        $logSheet->getStyle('A4:AE4')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '465FFF']],
            'alignment' => ['horizontal' => 'center'],
        ]);
        $logSheet->freezePane('A5');
        $logSheet->setAutoFilter('A4:AE500');

        $exceptionSheet = $workbook->createSheet();
        $exceptionSheet->setTitle('Exception Stat.');
        $exceptionHeaders = [
            'employee_code', 'employee_name', 'department_name', 'attendance_date', 'timezone1_check_in',
            'timezone1_check_out', 'timezone2_check_in', 'timezone2_check_out', 'late_minutes',
            'early_leave_minutes', 'absent_minutes', 'total_minutes', 'notes',
        ];
        foreach ($exceptionHeaders as $index => $header) {
            $exceptionSheet->setCellValue(Coordinate::stringFromColumnIndex($index + 1).'4', $header);
        }
        $exceptionSheet->getStyle('A4:M4')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '465FFF']],
        ]);
        for ($column = 1; $column <= count($exceptionHeaders); $column++) {
            $exceptionSheet->getColumnDimension(Coordinate::stringFromColumnIndex($column))->setWidth(23);
        }
        $exceptionSheet->freezePane('A5');
        $exceptionSheet->setAutoFilter('A4:M500');

        $guideSheet = $workbook->createSheet();
        $guideSheet->setTitle('Panduan');
        $guideSheet->fromArray([
            ['PANDUAN FORMAT UPLOAD ABSENSI'],
            ['Isi data sesuai kolom pada empat sheet sumber. Jangan mengubah nama sheet yang diwajibkan.'],
            ['Sheet', 'Petunjuk pengisian'],
            ['Jadwal Info', 'Isi periode pada B2 dengan format YYYY-MM-DD ~ YYYY-MM-DD. Isi ID, nama, unit, dan kode shift pada baris 5 ke bawah; angka tanggal tersedia pada baris 3.'],
            ['Stat. Absen', 'Isi ringkasan per pegawai mulai baris 5. Urutan kolom tersedia pada baris 4.'],
            ['Lap. Log Absen', 'Tanggal berada pada baris 4. Untuk setiap pegawai, gunakan satu baris identitas dan satu baris di bawahnya untuk jam scan. Baris identitas memakai ID: di kolom A, ID di C, nama di K, dan unit di U.'],
            ['Exception Stat.', 'Isi satu baris per pegawai per tanggal mulai baris 5. Gunakan format tanggal YYYY-MM-DD dan jam HH:MM.'],
            ['Periode', 'Gunakan rentang tanggal yang sama pada B2 sheet Jadwal Info dan Stat. Absen. Hapus teks GANTI sebelum upload.'],
            ['Sebelum upload', 'Lengkapi data dari file ekspor absensi Anda. File acuan ini belum berisi data karyawan dan tidak dapat diimpor sebelum periode serta data diisi.'],
            ['Perhatian', 'Upload ulang periode yang sama akan memperbarui absensi harian, log scan, dan rekap. Jadwal karyawan yang sudah tersimpan tidak ditimpa.'],
        ], null, 'A1');
        $guideSheet->getStyle('A1:B1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 14],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '3448C5']],
        ]);
        $guideSheet->getStyle('A3:B3')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '465FFF']],
        ]);
        $guideSheet->getColumnDimension('A')->setWidth(24);
        $guideSheet->getColumnDimension('B')->setWidth(110);
        $guideSheet->getStyle('A1:B10')->getAlignment()->setWrapText(true)->setVertical('top');
        foreach ([4, 5, 6, 7, 8, 9, 10] as $row) {
            $guideSheet->getRowDimension($row)->setRowHeight(34);
        }
        $workbook->setActiveSheetIndex(0);

        return response()->streamDownload(function () use ($workbook) {
            (new Xlsx($workbook))->save('php://output');
            $workbook->disconnectWorksheets();
        }, 'contoh-format-upload-absensi.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function store(Request $request)
    {
        $request->validate(['file'=>'required|file|mimes:xls,xlsx|max:20480']);
        try {
            $book = IOFactory::load($request->file('file')->getRealPath());
            $names = ['Jadwal Info','Stat. Absen','Lap. Log Absen','Exception Stat.'];
            foreach ($names as $name) {
                if (!$book->sheetNameExists($name)) return back()->with('error',"Sheet wajib tidak ditemukan: {$name}");
            }
            $s = $book->getSheetByName($names[0])->toArray(null,true,true,false);
            $r = $book->getSheetByName($names[1])->toArray(null,true,true,false);
            $l = $book->getSheetByName($names[2])->toArray(null,true,true,false);
            $d = $book->getSheetByName($names[3])->toArray(null,true,true,false);

            $periodText = (string)($s[1][1] ?? $r[1][1] ?? '');
            if (!preg_match('/(\d{4}-\d{2}-\d{2})\s*~\s*(\d{4}-\d{2}-\d{2})/',$periodText,$m)) {
                throw new \RuntimeException('Rentang tanggal Stat. Tgl tidak ditemukan.');
            }
            $start=Carbon::parse($m[1]); $end=Carbon::parse($m[2]);
            $periodName='Absensi '.$start->format('d-m-Y').' - '.$end->format('d-m-Y');
            $count=['pegawai'=>0,'jadwal'=>0,'absensi_harian'=>0,'log_scan'=>0,'rekap'=>0];

            DB::transaction(function() use($s,$r,$l,$d,$start,$end,$periodName,&$count) {
                DB::table('attendance_periods')->updateOrInsert(
                    ['start_date'=>$start->toDateString(),'end_date'=>$end->toDateString()],
                    ['period_name'=>$periodName]
                );
                $periodId=DB::table('attendance_periods')->where('start_date',$start->toDateString())
                    ->where('end_date',$end->toDateString())->value('period_id');

                DB::table('attendance_punches')->whereBetween('punch_datetime',[$start->toDateString().' 00:00:00',$end->toDateString().' 23:59:59'])->delete();
                DB::table('attendance_daily')->whereBetween('attendance_date',[$start->toDateString(),$end->toDateString()])->delete();
                DB::table('attendance_period_summaries')->where('period_id',$periodId)->delete();

                $emps=[]; $depts=[]; $shifts=[];
                $emp=function($code,$name,$dept) use(&$emps,&$depts,&$count) {
                    $code=trim((string)$code); $name=trim((string)$name); $dept=trim((string)$dept);
                    if($code===''||$name==='') return null;
                    if(!isset($depts[$dept])) {
                        DB::table('departments')->updateOrInsert(['department_name'=>$dept],['department_name'=>$dept]);
                        $depts[$dept]=DB::table('departments')->where('department_name',$dept)->value('department_id');
                    }
                    if(!isset($emps[$code])) {
                        DB::table('employees')->updateOrInsert(['employee_code'=>$code],
                            ['employee_name'=>$name,'department_id'=>$depts[$dept],'is_active'=>1,'updated_at'=>now()]);
                        $emps[$code]=DB::table('employees')->where('employee_code',$code)->value('employee_id');
                        $count['pegawai']++;
                    }
                    return $emps[$code];
                };
                $mins=function($v) {
                    if($v===null||$v==='') return 0;
                    if(is_numeric($v) && !is_string($v)) return (int)round($v*1440);
                    return preg_match('/^(\d+):(\d{1,2})$/',trim((string)$v),$m) ? ((int)$m[1]*60+(int)$m[2]) : 0;
                };
                $date=function($v) {
                    if($v instanceof \DateTimeInterface) return Carbon::instance($v)->toDateString();
                    if(is_numeric($v) && $v>20000) return Carbon::instance(ExcelDate::excelToDateTimeObject($v))->toDateString();
                    return Carbon::parse(trim((string)$v))->toDateString();
                };
                $time=function($v) {
                    if($v===null||$v==='') return null;
                    if($v instanceof \DateTimeInterface) return Carbon::instance($v)->format('H:i:s');
                    if(is_numeric($v)&&$v>=0&&$v<1) return gmdate('H:i:s',(int)round($v*86400));
                    return preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/',trim((string)$v),$m)
                        ? sprintf('%02d:%02d:%02d',$m[1],$m[2],$m[3]??0) : null;
                };
                $dateDay=function($day) use($start,$end) {
                    $x=Carbon::create($start->year,$start->month,(int)$day);
                    if($x->lt($start)) $x->addMonth();
                    return $x->between($start,$end,true)?$x->toDateString():null;
                };
                $num=fn($v)=>(is_numeric($v)?(float)$v:0);

                // Jadwal Info: tanggal di baris Excel 3, pegawai mulai baris 5.
                $days=[];
                foreach(array_slice($s[2]??[],3,null,true) as $col=>$day) if($day!==null&&$day!=='') $days[$col]=(int)$day;
                for($i=4;$i<count($s);$i++) {
                    $row=$s[$i]; $id=$emp($row[0]??null,$row[1]??null,$row[2]??'');
                    if(!$id) continue;
                    foreach($days as $col=>$day) {
                        $dt=$dateDay($day); if(!$dt) continue;
                        $code=isset($row[$col])&&$row[$col]!==''?trim((string)$row[$col]):null;
                        $shiftId=null;
                        if($code!==null) {
                            if(!isset($shifts[$code])) {
                                DB::table('shifts')->insertOrIgnore([
                                    'shift_code'=>$code,
                                    'shift_name'=>in_array($code,['25','26'])?($code==='25'?'Cuti':'Keluar'):'Shift '.$code,
                                ]);
                                $shifts[$code]=DB::table('shifts')->where('shift_code',$code)->value('shift_id');
                            }
                            $shiftId=$shifts[$code];
                        }
                        $count['jadwal']+=DB::table('employee_schedules')->insertOrIgnore([
                            'employee_id'=>$id,
                            'work_date'=>$dt,
                            'shift_id'=>$shiftId,
                            'source_shift_code'=>$code,
                            'created_at'=>now(),
                        ]);
                    }
                }

                // Exception Stat.: baris data dimulai Excel baris 5.
                for($i=4;$i<count($d);$i++) {
                    $v=$d[$i]; if(empty($v[0])||empty($v[3])) continue;
                    try{$dt=$date($v[3]);}catch(Throwable $e){continue;}
                    if($dt<$start->toDateString()||$dt>$end->toDateString()) continue;
                    $id=$emp($v[0],$v[1]??'',$v[2]??''); if(!$id) continue;
                    DB::table('attendance_daily')->insert([
                        'employee_id'=>$id,'attendance_date'=>$dt,
                        'timezone1_check_in'=>$time($v[4]??null),'timezone1_check_out'=>$time($v[5]??null),
                        'timezone2_check_in'=>$time($v[6]??null),'timezone2_check_out'=>$time($v[7]??null),
                        'late_minutes'=>(int)$num($v[8]??0),'early_leave_minutes'=>(int)$num($v[9]??0),
                        'absent_minutes'=>(int)$num($v[10]??0),'total_minutes'=>(int)$num($v[11]??0),
                        'notes'=>$v[12]??null,'created_at'=>now(),'updated_at'=>now()
                    ]);
                    $count['absensi_harian']++;
                }

                // Stat. Absen: ringkasan per pegawai (kolom mengikuti header bertingkat Excel).
                for($i=4;$i<count($r);$i++) {
                    $v=$r[$i]; if(empty($v[0])||empty($v[1])) continue;
                    $id=$emp($v[0],$v[1],$v[2]??''); if(!$id) continue;
                    DB::table('attendance_period_summaries')->insert([
                        'period_id'=>$periodId,'employee_id'=>$id,
                        'normal_work_minutes'=>$mins($v[3]??0),'actual_work_minutes'=>$mins($v[4]??0),
                        'late_count'=>(int)$num($v[5]??0),'late_minutes'=>(int)$num($v[6]??0),
                        'early_leave_count'=>(int)$num($v[7]??0),'early_leave_minutes'=>(int)$num($v[8]??0),
                        'overtime_workday_minutes'=>$mins($v[9]??0),'overtime_holiday_minutes'=>$mins($v[10]??0),
                        'source_attendance_days'=>isset($v[11])?(string)$v[11]:null,
                        'outside_days'=>$num($v[12]??0),'absence_days'=>$num($v[13]??0),'afl_days'=>$num($v[14]??0),
                        'pay_addition_label'=>$v[15]??null,
                        'pay_overtime_amount'=>isset($v[16])?$num($v[16]):null,'pay_subsidy_amount'=>isset($v[17])?$num($v[17]):null,
                        'pay_late_leave_deduction'=>isset($v[18])?$num($v[18]):null,'pay_afl_amount'=>isset($v[19])?$num($v[19]):null,
                        'pay_deduction_amount'=>isset($v[20])?$num($v[20]):null,'actual_pay_amount'=>isset($v[21])?$num($v[21]):null,
                        'notes'=>$v[22]??null,'created_at'=>now(),'updated_at'=>now()
                    ]);
                    $count['rekap']++;
                }

                // Log Absen: setiap pegawai memiliki baris ID lalu baris jam; jenis scan tidak dinyatakan sumber.
                $dayHeaders=$l[3]??[];
                for($i=4;$i<count($l)-1;$i++) {
                    $h=$l[$i];
                    if(strtoupper(trim((string)($h[0]??'')))!=='ID:') continue;
                    $id=$emp($h[2]??null,$h[10]??null,$h[20]??''); if(!$id) continue;
                    $timesRow=$l[$i+1]??[];
                    for($c=0;$c<count($dayHeaders);$c++) {
                        if(!is_numeric($dayHeaders[$c]??null)) continue;
                        $dt=$dateDay($dayHeaders[$c]); if(!$dt) continue;
                        $raw=trim((string)($timesRow[$c]??'')); if($raw==='') continue;
                        preg_match_all('/(?<!\d)([01]?\d|2[0-3]):([0-5]\d)(?!\d)/',$raw,$matches,PREG_SET_ORDER);
                        $seen=[];
                        foreach($matches as $match) {
                            $t=sprintf('%02d:%02d:00',(int)$match[1],(int)$match[2]);
                            if(isset($seen[$t])) continue; $seen[$t]=true;
                            DB::table('attendance_punches')->insert([
                                'employee_id'=>$id,'punch_datetime'=>$dt.' '.$t,'punch_type'=>'UNKNOWN',
                                'timezone_group'=>null,'source_value'=>$raw,'created_at'=>now()
                            ]);
                            $count['log_scan']++;
                        }
                    }
                    $i++;
                }
            });

            return back()->with('success','Import Excel berhasil. Jadwal shift yang sudah ada tetap dipertahankan.')->with('import_result',$count);
        } catch(Throwable $e) {
            report($e);
            return back()->with('error','Import gagal: '.$e->getMessage());
        }
    }
}
