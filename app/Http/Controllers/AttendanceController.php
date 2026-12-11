<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $rows = DB::table('attendance_daily as a')
            ->join('employees as e', 'e.employee_id', '=', 'a.employee_id')
            ->select('a.*', 'e.employee_code', 'e.employee_name')
            ->when($request->date, fn($q) => $q->whereDate('a.attendance_date', $request->date))
            ->when($request->employee, fn($q) => $q->where('e.employee_name', 'like', '%'.$request->employee.'%'))
            ->orderByDesc('a.attendance_date')->paginate(20)->withQueryString();
        return view('attendance.index', compact('rows'));
    }

    public function punches(Request $request)
    {
        $rows = DB::table('attendance_punches as p')
            ->join('employees as e', 'e.employee_id', '=', 'p.employee_id')
            ->select('p.*', 'e.employee_code', 'e.employee_name')
            ->when($request->date, fn($q) => $q->whereDate('p.punch_datetime', $request->date))
            ->orderByDesc('p.punch_datetime')->paginate(30)->withQueryString();
        return view('attendance.punches', compact('rows'));
    }

    public function summaries(Request $request)
    {
        $rows = DB::table('attendance_period_summaries as s')
            ->join('employees as e', 'e.employee_id', '=', 's.employee_id')
            ->join('attendance_periods as p', 'p.period_id', '=', 's.period_id')
            ->select('s.*', 'e.employee_code', 'e.employee_name', 'p.period_name')
            ->when($request->period, fn($q) => $q->where('s.period_id', $request->period))
            ->orderBy('e.employee_name')->paginate(20)->withQueryString();
        $periods = DB::table('attendance_periods')->orderByDesc('start_date')->get();
        return view('attendance.summaries', compact('rows', 'periods'));
    }
}
