@extends('layouts.app')
@section('title','Log Mesin') @section('heading','Log Scan Mesin')
@section('content')
<div class="page-intro">
    <div><h2 class="h5 mb-0">Aktivitas mesin absensi</h2><p>Telusuri setiap scan karyawan yang diimpor dari mesin.</p></div>
    <span class="topbar-role"><i class="fa-solid fa-fingerprint" aria-hidden="true"></i>{{ number_format($rows->total()) }} catatan</span>
</div>
<div class="card p-3 p-lg-4">
    <form class="row g-2 align-items-end mb-3">
        <div class="col-sm-5 col-lg-3"><label class="form-label" for="punch-date">Tanggal scan</label><input id="punch-date" type="date" name="date" class="form-control" value="{{ request('date') }}"></div>
        <div class="col-sm-auto"><button class="btn btn-primary"><i class="fa-solid fa-filter me-2" aria-hidden="true"></i>Filter</button></div>
    </form>
    <div class="table-responsive responsive-table" role="region" aria-label="Daftar log scan mesin" tabindex="0">
        <div class="table-scroll-hint" aria-hidden="true">Geser tabel untuk melihat kolom lainnya <i class="fa-solid fa-arrows-left-right"></i></div>
        <table class="table">
            <thead><tr><th>Waktu Scan</th><th>ID Pegawai</th><th>Nama</th><th>Tipe Scan</th><th>Zona</th><th>Nilai Sumber</th></tr></thead>
            <tbody>
            @forelse($rows as $r)
                <tr>
                    <td class="text-nowrap">{{ \Carbon\Carbon::parse($r->punch_datetime)->format('d M Y, H:i:s') }}</td>
                    <td><span class="badge text-bg-light">{{ $r->employee_code }}</span></td>
                    <td class="fw-semibold">{{ $r->employee_name }}</td>
                    <td><span class="badge {{ strtoupper($r->punch_type) === 'IN' ? 'text-bg-success' : (strtoupper($r->punch_type) === 'OUT' ? 'text-bg-warning' : 'text-bg-secondary') }}">{{ $r->punch_type }}</span></td>
                    <td>{{ $r->timezone_group ?? '—' }}</td>
                    <td>{{ $r->source_value ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-secondary py-4">Tidak ada log scan untuk filter ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $rows->links() }}
</div>
@endsection
