<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UserManagementController extends Controller
{
    public function index()
    {
        $users = DB::table('users as u')
            ->leftJoin('departments as d', 'd.department_id', '=', 'u.department_id')
            ->select('u.id', 'u.name', 'u.email', 'u.role', 'u.department_id', 'd.department_name')
            ->orderBy('u.name')
            ->get();
        $departments = DB::table('departments')->orderBy('department_name')->get();

        return view('users.index', compact('users', 'departments'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        User::create($this->userData($data));

        return redirect()->route('users.index')->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function update(Request $request, User $user)
    {
        $data = $this->validated($request, $user);
        if ($user->role === 'super_user' && $data['role'] !== 'super_user') {
            $this->ensureAnotherSuperUserExists($user);
        }

        $user->update($this->userData($data, $request->filled('password')));

        return redirect()->route('users.index')->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function destroy(User $user)
    {
        abort_if($user->is(auth()->user()), 422, 'Akun yang sedang digunakan tidak dapat dihapus.');

        if ($user->role === 'super_user') {
            $this->ensureAnotherSuperUserExists($user);
        }

        $user->delete();

        return redirect()->route('users.index')->with('success', 'Pengguna berhasil dihapus.');
    }

    private function validated(Request $request, ?User $user = null): array
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'role' => ['required', Rule::in(['administrator', 'unit_user', 'super_user'])],
            'department_id' => [
                Rule::requiredIf($request->input('role') === 'unit_user'),
                'nullable',
                'exists:departments,department_id',
            ],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:12', 'confirmed'],
        ]);
    }

    private function userData(array $data, bool $updatePassword = true): array
    {
        $userData = [
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $data['role'],
            'department_id' => $data['role'] === 'unit_user' ? $data['department_id'] : null,
        ];

        if ($updatePassword && ! empty($data['password'])) {
            $userData['password'] = $data['password'];
        }

        return $userData;
    }

    private function ensureAnotherSuperUserExists(User $user): void
    {
        abort_if(
            User::where('role', 'super_user')->whereKeyNot($user->id)->doesntExist(),
            422,
            'Harus tersedia setidaknya satu akun Super User.'
        );
    }
}
