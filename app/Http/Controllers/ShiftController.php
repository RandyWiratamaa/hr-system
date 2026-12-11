<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ShiftController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'q' => 'nullable|string|max:100',
        ]);

        $q = trim($request->input('q', ''));
        $shifts = DB::table('shifts')
            ->when($q, fn ($query) => $query->where(function ($query) use ($q) {
                $query->where('shift_code', 'like', "%{$q}%")
                    ->orWhere('shift_name', 'like', "%{$q}%");
            }))
            ->orderBy('is_day_off')
            ->orderBy('start_time')
            ->orderBy('shift_name')
            ->paginate(15)
            ->withQueryString();

        return view('shifts.index', compact('shifts', 'q'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        DB::table('shifts')->insert($data);

        return redirect()->route('shifts.index')->with('success', 'Shift berhasil ditambahkan.');
    }

    public function update(Request $request, string $id)
    {
        $shift = DB::table('shifts')->where('shift_id', $id)->firstOrFail();
        $data = $this->validated($request, (int) $shift->shift_id);
        DB::table('shifts')->where('shift_id', $shift->shift_id)->update($data);

        return redirect()->route('shifts.index')->with('success', 'Shift berhasil diperbarui.');
    }

    public function destroy(string $id)
    {
        DB::table('shifts')->where('shift_id', $id)->delete();

        return redirect()->route('shifts.index')->with('success', 'Shift berhasil dihapus.');
    }

    private function validated(Request $request, ?int $ignoreShiftId = null): array
    {
        $isDayOff = $request->boolean('is_day_off');
        $request->merge(['is_day_off' => $isDayOff]);

        $data = $request->validate([
            'shift_code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('shifts', 'shift_code')->ignore($ignoreShiftId, 'shift_id'),
            ],
            'shift_name' => 'required|string|max:100',
            'start_time' => $isDayOff ? 'nullable|date_format:H:i' : 'required|date_format:H:i',
            'end_time' => $isDayOff ? 'nullable|date_format:H:i' : 'required|date_format:H:i',
            'is_day_off' => 'required|boolean',
            'description' => 'nullable|string|max:255',
        ]);

        if ($data['is_day_off']) {
            $data['start_time'] = null;
            $data['end_time'] = null;
        } else {
            $data['start_time'] .= ':00';
            $data['end_time'] .= ':00';
        }

        return $data;
    }
}
