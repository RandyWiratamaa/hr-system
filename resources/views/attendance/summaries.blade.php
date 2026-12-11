@extends('layouts.app')
@section('title','Rekap Periode') @section('heading','Rekap Absensi Periode')
@section('content')
<div class="page-intro">
    <div><h2 class="h5 mb-0">Ringkasan periode kerja</h2><p>Rekap kehadiran, ketidakhadiran, lembur, dan gaji aktual karyawan.</p></div>
    <span class="topbar-role"><i class="fa-solid fa-file-invoice" aria-hidden="true"></i>{{ number_format($rows->total()) }} rekap</span>
</div>
<div class="card p-3 p-lg-4">
    <form class="row g-2 align-items-end mb-3">
        <div class="col-sm-8 col-lg-5">
            <label for="summary-period" class="form-label">Periode absensi</label>
            <select id="summary-period" name="period" class="form-select">
                <option value="">Semua periode</option>
                @foreach($periods as $p)<option value="{{ $p->period_id }}" @selected(request('period') == $p->period_id)>{{ $p->period_name }}</option>@endforeach
            </select>
        </div>
        <div class="col-sm-auto"><button class="btn btn-primary"><i class="fa-solid fa-filter me-2" aria-hidden="true"></i>Tampilkan</button></div>
    </form>
    <div class="table-responsive responsive-table" role="region" aria-label="Daftar rekap absensi per periode" tabindex="0">
        <div class="table-scroll-hint" aria-hidden="true">Geser tabel untuk melihat kolom lainnya <i class="fa-solid fa-arrows-left-right"></i></div>
        <table class="table">
            <thead><tr><th>Periode</th><th>ID Pegawai</th><th>Nama</th><th>Hari Absen</th><th>Hari Luar</th><th>Tidak Hadir</th><th>Terlambat</th><th>Lembur Kerja</th><th>Lembur Libur</th><th>Gaji Aktual</th></tr></thead>
            <tbody>
            @forelse($rows as $r)
                <tr>
                    <td><span class="badge text-bg-light">{{ $r->period_name }}</span></td>
                    <td>{{ $r->employee_code }}</td>
                    <td class="fw-semibold">{{ $r->employee_name }}</td>
                    <td>{{ $r->source_attendance_days ?? $r->attendance_days ?? '—' }}</td>
                    <td>{{ number_format($r->outside_days, 2) }}</td>
                    <td>{{ number_format($r->absence_days, 2) }}</td>
                    <td>{{ number_format($r->late_minutes) }} mnt</td>
                    <td>{{ number_format($r->overtime_workday_minutes) }} mnt</td>
                    <td>{{ number_format($r->overtime_holiday_minutes) }} mnt</td>
                    <td class="fw-semibold">{{ $r->actual_pay_amount === null ? '—' : 'Rp '.number_format($r->actual_pay_amount, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="10" class="text-center text-secondary py-4">Belum ada rekap untuk periode ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $rows->links() }}
</div>
@endsection
