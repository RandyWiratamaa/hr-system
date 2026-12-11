<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $today = now()->toDateString();
        $weekEnd = now()->addDays(6)->toDateString();
        $weekStart = now()->subDays(6)->toDateString();
        $todaySchedules = DB::table('employee_schedules as es')
            ->join('employees as e', 'e.employee_id', '=', 'es.employee_id')
            ->where('es.work_date', $today)
            ->where('e.is_active', true);
        $attendanceToday = DB::table('attendance_daily')->whereDate('attendance_date', $today);
        $stats = [
            'employees' => DB::table('employees')->where('is_active', true)->count(),
            'scheduled_today' => (clone $todaySchedules)->count(),
            'working_today' => (clone $todaySchedules)->join('shifts as s', 's.shift_id', '=', 'es.shift_id')
                ->where('s.is_day_off', false)->count(),
            'off_today' => (clone $todaySchedules)->join('shifts as s', 's.shift_id', '=', 'es.shift_id')
                ->where('s.is_day_off', true)->count(),
            'punches' => DB::table('attendance_punches')->count(),
            'punches_today' => DB::table('attendance_punches')->whereDate('punch_datetime', $today)->count(),
            'attendance_today' => (clone $attendanceToday)->count(),
            'late_today' => (clone $attendanceToday)->where('late_minutes', '>', 0)->count(),
        ];
        $period = DB::table('attendance_periods')->orderByDesc('start_date')->first();
        $recent = DB::table('employee_schedules as es')
            ->join('employees as e', 'e.employee_id', '=', 'es.employee_id')
            ->leftJoin('shifts as s', 's.shift_id', '=', 'es.shift_id')
            ->select('es.*', 'e.employee_code', 'e.employee_name', 's.shift_name', 's.is_day_off')
            ->where('e.is_active', true)
            ->whereBetween('es.work_date', [$today, $weekEnd])
            ->orderBy('es.work_date')->orderBy('s.start_time')->orderBy('e.employee_name')
            ->limit(8)->get();
        $shiftCoverage = DB::table('employee_schedules as es')
            ->join('shifts as s', 's.shift_id', '=', 'es.shift_id')
            ->whereDate('es.work_date', $today)
            ->where('s.is_day_off', false)
            ->select('s.shift_name', DB::raw('COUNT(*) as employee_count'))
            ->groupBy('s.shift_id', 's.shift_name')
            ->orderBy('s.start_time')->get();
        $scheduleTrend = DB::table('employee_schedules as es')
            ->join('employees as e', 'e.employee_id', '=', 'es.employee_id')
            ->where('e.is_active', true)
            ->whereBetween('es.work_date', [$weekStart, $today])
            ->select('es.work_date', DB::raw('COUNT(*) as schedule_count'))
            ->groupBy('es.work_date')
            ->get()
            ->keyBy('work_date');
        $attendanceTrend = DB::table('attendance_daily')
            ->whereBetween('attendance_date', [$weekStart, $today])
            ->select(
                'attendance_date',
                DB::raw('COUNT(*) as attendance_count'),
                DB::raw('SUM(CASE WHEN late_minutes > 0 THEN 1 ELSE 0 END) as late_count')
            )
            ->groupBy('attendance_date')
            ->get()
            ->keyBy('attendance_date');
        $trend = collect(range(0, 6))->map(function (int $offset) use ($weekStart, $scheduleTrend, $attendanceTrend) {
            $date = Carbon::parse($weekStart)->addDays($offset);
            $key = $date->toDateString();
            $schedule = $scheduleTrend->get($key);
            $attendance = $attendanceTrend->get($key);

            return [
                'label' => $date->locale('id')->translatedFormat('d M'),
                'scheduled' => (int) ($schedule->schedule_count ?? 0),
                'attendance' => (int) ($attendance->attendance_count ?? 0),
                'late' => (int) ($attendance->late_count ?? 0),
            ];
        });

        return view('dashboard', compact('stats', 'period', 'recent', 'shiftCoverage', 'today', 'trend'));
    }
}
