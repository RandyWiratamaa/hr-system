<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ScheduleController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'date' => 'nullable|date',
            'employee' => 'nullable|string|max:150',
            'shift' => 'nullable|exists:shifts,shift_id',
        ]);

        $rows = DB::table('employee_schedules as es')
            ->join('employees as e', 'e.employee_id', '=', 'es.employee_id')
            ->leftJoin('shifts as s', 's.shift_id', '=', 'es.shift_id')
            ->select('es.*', 'e.employee_code', 'e.employee_name', 'e.employee_type', 's.shift_name', 's.shift_code', 's.is_day_off')
            ->when(Auth::user()->role === 'unit_user', fn ($query) => $query->where('e.department_id', Auth::user()->department_id))
            ->when($request->date, fn ($query) => $query->whereDate('es.work_date', $request->date))
            ->when($request->employee, fn ($query) => $query->where('e.employee_name', 'like', '%'.$request->employee.'%'))
            ->when($request->shift, fn ($query) => $query->where('es.shift_id', $request->shift))
            ->orderByDesc('es.work_date')
            ->orderBy('s.start_time')
            ->orderBy('e.employee_name')
            ->paginate(25)
            ->withQueryString();

        $shifts = $this->shifts();

        return view('schedules.index', compact('rows', 'shifts'));
    }

    public function create()
    {
        return view('schedules.form', [
            'schedule' => null,
            'employees' => $this->employees(),
            'shifts' => $this->shifts(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data = $this->withShiftTimes($data);
        $data['created_at'] = now();
        $data['updated_at'] = now();

        DB::table('employee_schedules')->insert($data);

        return redirect()->route('schedules.index')->with('success', 'Jadwal kerja berhasil disimpan.');
    }

    public function edit(string $id)
    {
        $schedule = DB::table('employee_schedules')->where('schedule_id', $id)->firstOrFail();

        return view('schedules.form', [
            'schedule' => $schedule,
            'employees' => $this->employees(),
            'shifts' => $this->shifts(),
        ]);
    }

    public function update(Request $request, string $id)
    {
        $schedule = DB::table('employee_schedules')->where('schedule_id', $id)->firstOrFail();
        $data = $this->validated($request, (int) $schedule->schedule_id);
        $data = $this->withShiftTimes($data);
        $data['updated_at'] = now();

        DB::table('employee_schedules')->where('schedule_id', $schedule->schedule_id)->update($data);

        return redirect()->route('schedules.index')->with('success', 'Jadwal kerja berhasil diperbarui.');
    }

    public function destroy(string $id)
    {
        DB::table('employee_schedules')->where('schedule_id', $id)->delete();

        return back()->with('success', 'Jadwal kerja berhasil dihapus.');
    }

    private function validated(Request $request, ?int $ignoreScheduleId = null): array
    {
        return $request->validate([
            'employee_id' => 'required|exists:employees,employee_id',
            'work_date' => [
                'required',
                'date',
                Rule::unique('employee_schedules', 'work_date')
                    ->where(fn ($query) => $query->where('employee_id', $request->input('employee_id')))
                    ->ignore($ignoreScheduleId, 'schedule_id'),
            ],
            'shift_id' => 'required|exists:shifts,shift_id',
            'scheduled_start_time' => 'nullable|date_format:H:i',
            'scheduled_end_time' => 'nullable|date_format:H:i',
            'source_shift_code' => 'nullable|string|max:30',
        ]);
    }

    private function withShiftTimes(array $data): array
    {
        $shift = DB::table('shifts')->where('shift_id', $data['shift_id'])->firstOrFail();
        $data['scheduled_start_time'] = ($data['scheduled_start_time'] ?? null) ?: $shift->start_time;
        $data['scheduled_end_time'] = ($data['scheduled_end_time'] ?? null) ?: $shift->end_time;
        $data['source_shift_code'] = $shift->shift_code;

        return $data;
    }

    private function employees()
    {
        return DB::table('employees')->where('is_active', true)->orderBy('employee_name')->get();
    }

    private function shifts()
    {
        return DB::table('shifts')->orderBy('is_day_off')->orderBy('shift_name')->get();
    }
}
