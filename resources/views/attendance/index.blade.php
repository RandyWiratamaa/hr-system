@extends('layouts.app')
@section('title','Absensi Harian') @section('heading','Absensi Harian')
@section('content')
<div class="page-intro">
    <div><h2 class="h5 mb-0">Pemantauan kehadiran</h2><p>Lihat waktu masuk, pulang, keterlambatan, dan total jam karyawan.</p></div>
    <a class="btn btn-outline-primary" href="{{ route('attendance.comparison') }}"><i class="fa-solid fa-chart-line me-2" aria-hidden="true"></i>Jadwal vs Absensi</a>
</div>
<div class="card p-3 p-lg-4">
    <form class="row g-2 align-items-end mb-3">
        <div class="col-sm-5 col-lg-3"><label class="form-label" for="attendance-date">Tanggal</label><input id="attendance-date" type="date" name="date" class="form-control" value="{{ request('date') }}"></div>
        <div class="col-sm-5 col-lg-4"><label class="form-label" for="attendance-employee">Karyawan</label><input id="attendance-employee" name="employee" class="form-control" placeholder="Cari nama pegawai" value="{{ request('employee') }}"></div>
        <div class="col-sm-auto"><button class="btn btn-primary"><i class="fa-solid fa-filter me-2" aria-hidden="true"></i>Filter</button></div>
    </form>
    <div class="d-flex justify-content-between align-items-center mb-2"><span class="fw-semibold">Riwayat absensi</span><span class="text-secondary small">{{ number_format($rows->total()) }} catatan</span></div>
    <div class="table-responsive responsive-table" role="region" aria-label="Daftar absensi harian" tabindex="0">
        <div class="table-scroll-hint" aria-hidden="true">Geser tabel untuk melihat kolom lainnya <i class="fa-solid fa-arrows-left-right"></i></div>
        <table class="table">
            <thead><tr><th>Tanggal</th><th>ID Pegawai</th><th>Nama</th><th>Masuk Z1</th><th>Keluar Z1</th><th>Masuk Z2</th><th>Keluar Z2</th><th>Terlambat</th><th>Pulang awal</th><th>Total menit</th></tr></thead>
            <tbody>
            @forelse($rows as $r)
                <tr>
                    <td class="text-nowrap">{{ \Carbon\Carbon::parse($r->attendance_date)->locale('id')->translatedFormat('d M Y') }}</td>
                    <td><span class="badge text-bg-light">{{ $r->employee_code }}</span></td>
                    <td class="fw-semibold">{{ $r->employee_name }}</td>
                    <td>{{ $r->timezone1_check_in ? substr($r->timezone1_check_in, 0, 5) : '—' }}</td>
                    <td>{{ $r->timezone1_check_out ? substr($r->timezone1_check_out, 0, 5) : '—' }}</td>
                    <td>{{ $r->timezone2_check_in ? substr($r->timezone2_check_in, 0, 5) : '—' }}</td>
                    <td>{{ $r->timezone2_check_out ? substr($r->timezone2_check_out, 0, 5) : '—' }}</td>
                    <td><span class="badge {{ $r->late_minutes > 0 ? 'text-bg-danger' : 'text-bg-success' }}">{{ number_format($r->late_minutes) }} mnt</span></td>
                    <td>{{ number_format($r->early_leave_minutes) }} mnt</td>
                    <td class="fw-semibold">{{ number_format($r->total_minutes) }} mnt</td>
                </tr>
            @empty
                <tr><td colspan="10" class="text-center text-secondary py-4">Tidak ada data absensi untuk filter ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $rows->links() }}
</div>
@endsection
