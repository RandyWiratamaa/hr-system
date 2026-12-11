<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EmployeeController extends Controller
{
    public function index(Request $request)
    {
        $q = trim($request->get('q', ''));
        $employees = DB::table('employees as e')
            ->leftJoin('departments as d', 'd.department_id', '=', 'e.department_id')
            ->select('e.*', 'd.department_name')
            ->when($q, fn ($query) => $query->where(function ($w) use ($q) {
                $w->where('e.employee_code', 'like', "%{$q}%")
                    ->orWhere('e.employee_name', 'like', "%{$q}%");
            }))
            ->orderBy('e.employee_name')->paginate(15)->withQueryString();

        return view('employees.index', compact('employees', 'q'));
    }

    public function create()
    {
        $departments = DB::table('departments')->orderBy('department_name')->get();

        return view('employees.form', ['employee' => null, 'departments' => $departments]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'employee_code' => 'required|string|max:50|unique:employees,employee_code',
            'employee_name' => 'required|string|max:150',
            'department_id' => 'nullable|exists:departments,department_id',
            'employee_type' => 'required|in:regular,shift',
            'is_active' => 'nullable|boolean',
        ]);
        $data['is_active'] = $request->boolean('is_active');
        DB::table('employees')->insert($data + ['created_at' => now(), 'updated_at' => now()]);

        return redirect()->route('employees.index')->with('success', 'Pegawai berhasil ditambahkan.');
    }

    public function edit(string $id)
    {
        $employee = DB::table('employees')->where('employee_id', $id)->firstOrFail();
        $departments = DB::table('departments')->orderBy('department_name')->get();

        return view('employees.form', compact('employee', 'departments'));
    }

    public function update(Request $request, string $id)
    {
        $data = $request->validate([
            'employee_code' => ['required', 'string', 'max:50', Rule::unique('employees', 'employee_code')->ignore($id, 'employee_id')],
            'employee_name' => 'required|string|max:150',
            'department_id' => 'nullable|exists:departments,department_id',
            'employee_type' => 'required|in:regular,shift',
            'is_active' => 'nullable|boolean',
        ]);
        $data['is_active'] = $request->boolean('is_active');
        $data['updated_at'] = now();
        DB::table('employees')->where('employee_id', $id)->update($data);

        return redirect()->route('employees.index')->with('success', 'Data pegawai diperbarui.');
    }

    public function destroy(string $id)
    {
        try {
            DB::table('employees')->where('employee_id', $id)->delete();

            return back()->with('success', 'Pegawai dihapus.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Pegawai tidak dapat dihapus karena masih memiliki data absensi.');
        }
    }
}
