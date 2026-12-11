@extends('layouts.app')
@section('title','Data Pegawai') @section('heading','Data Pegawai')
@section('content')
<div class="page-intro">
    <div><h2 class="h5 mb-0">Direktori pegawai</h2><p>Kelola informasi, jenis kerja, dan status pegawai.</p></div>
    <a class="btn btn-primary" href="{{ route('employees.create') }}"><i class="fa-solid fa-user-plus me-2" aria-hidden="true"></i>Tambah Pegawai</a>
</div>
<div class="card p-3 p-lg-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <form class="d-flex gap-2">
            <input class="form-control" name="q" value="{{ $q }}" placeholder="Cari ID / nama pegawai" aria-label="Cari ID atau nama pegawai">
            <button class="btn btn-outline-primary"><i class="fa-solid fa-magnifying-glass me-1" aria-hidden="true"></i>Cari</button>
        </form>
        <span class="text-secondary small">{{ number_format($employees->total()) }} pegawai terdaftar</span>
    </div>
    <div class="table-responsive responsive-table" role="region" aria-label="Daftar karyawan" tabindex="0">
        <div class="table-scroll-hint" aria-hidden="true">Geser tabel untuk melihat kolom lainnya <i class="fa-solid fa-arrows-left-right"></i></div>
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nama Pegawai</th>
                    <th>Departemen</th>
                    <th>Jenis Kerja</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($employees as $e)
                    <tr>
                        <td>{{ $e->employee_code }}</td>
                        <td><span class="fw-semibold">{{ $e->employee_name }}</span></td>
                        <td>{{ $e->department_name ?? 'Belum ditentukan' }}</td>
                        <td><span class="badge {{ $e->employee_type === 'shift' ? 'text-bg-info' : 'text-bg-primary' }}">{{ $e->employee_type === 'shift' ? 'Shift' : 'Reguler' }}</span></td>
                        <td><span class="badge {{ $e->is_active?'text-bg-success':'text-bg-secondary' }}">{{ $e->is_active?'Aktif':'Nonaktif' }}</span></td>
                        <td class="text-nowrap">
                            <a class="btn btn-sm btn-outline-primary" href="{{ route('employees.edit',$e->employee_id) }}"><i class="fa-solid fa-pen-to-square me-1" aria-hidden="true"></i>Edit</a>
                            <form class="d-inline" method="POST" action="{{ route('employees.destroy',$e->employee_id) }}" onsubmit="return confirm('Hapus pegawai ini?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger"><i class="fa-regular fa-trash-can me-1" aria-hidden="true"></i>Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-secondary py-4">Data pegawai belum tersedia.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $employees->links() }}
</div>
@endsection
