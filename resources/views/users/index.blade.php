@extends('layouts.app')
@section('title', 'Pengguna')
@section('heading', 'Pengguna & Hak Akses')
@section('content')
@php($roleNames = ['administrator' => 'Administrator / SDM', 'unit_user' => 'Pengguna Unit', 'super_user' => 'Super User'])
<div class="page-intro">
    <div><h2 class="h5 mb-0">Kelola akses aplikasi</h2><p>Atur akun, peran, unit kerja, dan kata sandi pengguna.</p></div>
    <span class="topbar-role"><i class="fa-solid fa-user-shield" aria-hidden="true"></i>{{ number_format($users->count()) }} akun</span>
</div>
<div class="card p-3 p-lg-4 mb-4">
    <h2 class="h5 mb-1"><i class="fa-solid fa-user-plus text-primary me-2" aria-hidden="true"></i>Tambah pengguna</h2>
    <p class="text-secondary small mb-3">Pengguna unit hanya dapat mengupload jadwal untuk pegawai di unit yang dipilih.</p>
    <form method="POST" action="{{ route('users.store') }}" class="row g-3">
        @csrf
        <div class="col-md-6"><label class="form-label" for="new-name">Nama</label><input id="new-name" name="name" class="form-control" value="{{ old('name') }}" required maxlength="255"></div>
        <div class="col-md-6"><label class="form-label" for="new-email">Email login</label><input id="new-email" type="email" name="email" class="form-control" value="{{ old('email') }}" required maxlength="255"></div>
        <div class="col-md-4"><label class="form-label" for="new-role">Jenis pengguna</label><select id="new-role" name="role" class="form-select" required>@foreach($roleNames as $role => $label)<option value="{{ $role }}" @selected(old('role', 'unit_user') === $role)>{{ $label }}</option>@endforeach</select></div>
        <div class="col-md-4"><label class="form-label" for="new-department">Unit</label><select id="new-department" name="department_id" class="form-select"><option value="">Pilih unit untuk pengguna unit</option>@foreach($departments as $department)<option value="{{ $department->department_id }}" @selected(old('department_id') == $department->department_id)>{{ $department->department_name }}</option>@endforeach</select></div>
        <div class="col-md-4"><label class="form-label" for="new-password">Kata sandi (minimal 12 karakter)</label><input id="new-password" type="password" name="password" class="form-control" required minlength="12" autocomplete="new-password"></div>
        <div class="col-md-4"><label class="form-label" for="new-password-confirmation">Ulangi kata sandi</label><input id="new-password-confirmation" type="password" name="password_confirmation" class="form-control" required minlength="12" autocomplete="new-password"></div>
        <div class="col-12"><button class="btn btn-primary"><i class="fa-solid fa-plus me-2" aria-hidden="true"></i>Tambah pengguna</button></div>
    </form>
</div>
<div class="card p-3 p-lg-4">
    <h2 class="h5 mb-3">Daftar akun</h2>
    @foreach($users as $user)
        <form id="update-user-{{ $user->id }}" method="POST" action="{{ route('users.update', $user->id) }}">
            @csrf
            @method('PUT')
        </form>
    @endforeach
    <div class="table-responsive responsive-table" role="region" aria-label="Daftar pengguna" tabindex="0">
        <div class="table-scroll-hint" aria-hidden="true">Geser tabel untuk melihat kolom lainnya <i class="fa-solid fa-arrows-left-right"></i></div>
        <table class="table align-middle">
            <thead><tr><th>Nama dan email</th><th>Jenis akses</th><th>Unit</th><th>Kata sandi baru</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse($users as $user)
                <tr>
                    <td>
                        <input form="update-user-{{ $user->id }}" name="name" class="form-control form-control-sm mb-2" value="{{ $user->name }}" required aria-label="Nama pengguna">
                        <input form="update-user-{{ $user->id }}" type="email" name="email" class="form-control form-control-sm" value="{{ $user->email }}" required aria-label="Email pengguna">
                    </td>
                    <td><select form="update-user-{{ $user->id }}" name="role" class="form-select form-select-sm" required>@foreach($roleNames as $role => $label)<option value="{{ $role }}" @selected($user->role === $role)>{{ $label }}</option>@endforeach</select></td>
                    <td><select form="update-user-{{ $user->id }}" name="department_id" class="form-select form-select-sm"><option value="">—</option>@foreach($departments as $department)<option value="{{ $department->department_id }}" @selected($user->department_id == $department->department_id)>{{ $department->department_name }}</option>@endforeach</select></td>
                    <td><input form="update-user-{{ $user->id }}" type="password" name="password" class="form-control form-control-sm mb-2" minlength="12" autocomplete="new-password" aria-label="Kata sandi baru (opsional)"><input form="update-user-{{ $user->id }}" type="password" name="password_confirmation" class="form-control form-control-sm" minlength="12" autocomplete="new-password" aria-label="Konfirmasi kata sandi baru"></td>
                    <td class="text-nowrap">
                        <button form="update-user-{{ $user->id }}" class="btn btn-sm btn-outline-primary mb-2"><i class="fa-regular fa-floppy-disk me-1" aria-hidden="true"></i>Simpan</button>
                        @if(auth()->id() !== $user->id)
                            <form method="POST" action="{{ route('users.destroy', $user->id) }}" onsubmit="return confirm('Hapus akun {{ $user->name }}?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger"><i class="fa-regular fa-trash-can me-1" aria-hidden="true"></i>Hapus</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-secondary py-4">Belum ada akun pengguna.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
