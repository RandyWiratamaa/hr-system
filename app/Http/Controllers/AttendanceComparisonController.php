<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class AttendanceComparisonController extends Controller
{
    public function index(Request $request)
    {
        $request->merge([
            'date_from' => $request->input('date_from') ?: now()->startOfMonth()->toDateString(),
            'date_to' => $request->input('date_to') ?: now()->toDateString(),
        ]);
        $filters = $request->validate([
            'date_from' => 'required|date',
            'date_to' => 'required|date|after_or_equal:date_from',
            'employee_id' => 'nullable|exists:employees,employee_id',
        ]);
        $dateFrom = Carbon::parse($filters['date_from'])->toDateString();
        $dateTo = Carbon::parse($filters['date_to'])->toDateString();

        $rows = DB::table('employee_schedules as es')
            ->join('employees as e', 'e.employee_id', '=', 'es.employee_id')
            ->leftJoin('shifts as s', 's.shift_id', '=', 'es.shift_id')
            ->leftJoin('attendance_daily as a', function ($join) {
                $join->on('a.employee_id', '=', 'es.employee_id')
                    ->on('a.attendance_date', '=', 'es.work_date');
            })
            ->whereBetween('es.work_date', [$dateFrom, $dateTo])
            ->where(function ($query) {
                $query->whereNull('s.is_day_off')->orWhere('s.is_day_off', false);
            })
            ->when($filters['employee_id'] ?? null, fn ($query, $employeeId) => $query->where('es.employee_id', $employeeId))
            ->select(
                'es.schedule_id',
                'es.work_date',
                'es.scheduled_start_time',
                'es.scheduled_end_time',
                'es.source_shift_code',
                'e.employee_code',
                'e.employee_name',
                's.shift_name',
                's.start_time as shift_start_time',
                's.end_time as shift_end_time',
                'a.timezone1_check_in',
                'a.timezone2_check_in'
            )
            ->orderBy('es.work_date')
            ->orderBy('es.scheduled_start_time')
            ->orderBy('e.employee_name')
            ->get()
            ->map(function ($row) {
                $row->scheduled_start = $row->scheduled_start_time ?: $row->shift_start_time;
                $checkIns = collect([$row->timezone1_check_in, $row->timezone2_check_in])
                    ->filter()
                    ->sort()
                    ->values();
                $row->actual_check_in = $checkIns->first();
                $row->late_minutes = null;
                $row->comparison_status = 'Belum ada absensi';

                if (! $row->scheduled_start) {
                    $row->comparison_status = 'Jadwal belum diatur';
                } elseif ($row->actual_check_in) {
                    $scheduled = Carbon::parse($row->work_date.' '.$row->scheduled_start);
                    $actual = Carbon::parse($row->work_date.' '.$row->actual_check_in);
                    if ($row->scheduled_start >= '18:00:00' && $row->actual_check_in < '12:00:00') {
                        $actual->addDay();
                    }

                    $row->late_minutes = max(0, (int) $scheduled->diffInMinutes($actual, false));
                    $row->comparison_status = $row->late_minutes > 0 ? 'Terlambat' : 'Tepat waktu';
                }

                return $row;
            });

        $summary = [
            'scheduled' => $rows->count(),
            'with_attendance' => $rows->whereNotNull('actual_check_in')->count(),
            'late' => $rows->where('late_minutes', '>', 0)->count(),
            'late_minutes' => $rows->sum('late_minutes'),
        ];
        $page = LengthAwarePaginator::resolveCurrentPage();
        $perPage = 25;
        $paginatedRows = new LengthAwarePaginator(
            $rows->forPage($page, $perPage)->values(),
            $rows->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('attendance.comparison', [
            'rows' => $paginatedRows,
            'summary' => $summary,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'employeeId' => $filters['employee_id'] ?? '',
            'employees' => DB::table('employee_schedules as es')
                ->join('employees as e', 'e.employee_id', '=', 'es.employee_id')
                ->whereBetween('es.work_date', [$dateFrom, $dateTo])
                ->select('e.employee_id', 'e.employee_name', 'e.employee_code')
                ->distinct()
                ->orderBy('e.employee_name')
                ->get(),
        ]);
    }
}
