@extends('layouts.app')
@section('title', 'Laporan Jadwal vs Absensi')
@section('heading', 'Laporan Jadwal vs Absensi')
@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
<style>
    .select2-container--default .select2-selection--single{height:39px;border:1px solid #d0d5dd;border-radius:8px}
    .select2-container--default .select2-selection--single .select2-selection__rendered{padding-left:12px;color:#344054;line-height:37px;font-size:.84rem}
    .select2-container--default .select2-selection--single .select2-selection__arrow{height:37px;right:7px}
    .select2-dropdown{border-color:#d0d5dd;border-radius:8px;overflow:hidden}
    .select2-container--default .select2-search--dropdown .select2-search__field{padding:7px 10px;border:1px solid #d0d5dd;border-radius:6px;outline:0}
    .select2-container--default .select2-search--dropdown .select2-search__field:focus{border-color:#9aa9ff;box-shadow:0 0 0 .15rem rgba(70,95,255,.12)}
    .select2-container--default .select2-results__option{padding:8px 11px;font-size:.83rem}
    .select2-container--default .select2-results__option--highlighted[aria-selected]{background:#465fff}
</style>
@endpush
@section('content')
<div class="card p-3 mb-4">
    <form class="row g-2 align-items-end">
        <div class="col-md-2"><label class="form-label">Dari tanggal</label><input type="date" name="date_from" class="form-control" value="{{ $dateFrom }}" required></div>
        <div class="col-md-2"><label class="form-label">Sampai tanggal</label><input type="date" name="date_to" class="form-control" value="{{ $dateTo }}" required></div>
        <div class="col-md-4">
            <label for="employee-filter" class="form-label">Karyawan</label>
            <select id="employee-filter" name="employee_id" class="form-select employee-filter">
                <option value="">Semua karyawan</option>
                @foreach($employees as $employeeOption)
                    <option value="{{ $employeeOption->employee_id }}" @selected((string) $employeeId === (string) $employeeOption->employee_id)>{{ $employeeOption->employee_name }} ({{ $employeeOption->employee_code }})</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2"><button class="btn btn-primary">Tampilkan</button><a class="btn btn-outline-secondary" href="{{ route('attendance.comparison') }}">Reset</a></div>
    </form>
</div>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div><h2 class="h5 mb-1">Ringkasan keterlambatan</h2><div class="text-secondary small">{{ \Carbon\Carbon::parse($dateFrom)->locale('id')->translatedFormat('d M Y') }} – {{ \Carbon\Carbon::parse($dateTo)->locale('id')->translatedFormat('d M Y') }}</div></div>
</div>
<div class="row g-3 mb-4">
    @foreach([['Karyawan Terjadwal', $summary['scheduled'], 'text-bg-primary'], ['Ada Data Absensi', $summary['with_attendance'], 'text-bg-info'], ['Terlambat', $summary['late'], 'text-bg-danger'], ['Total Menit Terlambat', $summary['late_minutes'], 'text-bg-warning']] as $item)
        <div class="col-sm-6 col-xl-3"><div class="card stat-card h-100"><div class="d-flex justify-content-between align-items-start"><div><div class="stat-label">{{ $item[0] }}</div><div class="stat-value">{{ number_format($item[1]) }}</div></div><span class="badge {{ $item[2] }}">{{ $item[0] === 'Total Menit Terlambat' ? 'menit' : 'orang' }}</span></div><div class="stat-caption">Untuk rentang tanggal terpilih</div></div></div>
    @endforeach
</div>
<div class="card p-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div><h5 class="mb-1">Rincian keterlambatan</h5><div class="text-secondary small">Waktu masuk aktual memakai scan masuk pertama pada tanggal absensi.</div></div>
        <a class="btn btn-outline-secondary btn-sm" href="{{ route('attendance.index', ['date' => $dateTo]) }}">Lihat absensi harian</a>
    </div>
    <div class="table-responsive responsive-table" role="region" aria-label="Perbandingan jadwal kerja dan absensi" tabindex="0">
        <div class="table-scroll-hint" aria-hidden="true">Geser tabel untuk melihat kolom lainnya <i class="fa-solid fa-arrows-left-right"></i></div>
        <table class="table align-middle">
            <thead><tr><th>Tanggal</th><th>ID Karyawan</th><th>Nama Karyawan</th><th>Shift</th><th>Jadwal Masuk</th><th>Masuk Aktual</th><th>Keterlambatan</th><th>Indikator</th></tr></thead>
            <tbody>
            @forelse($rows as $row)
                <tr class="{{ $row->late_minutes > 0 ? 'table-danger' : '' }}">
                    <td>{{ \Carbon\Carbon::parse($row->work_date)->format('d M Y') }}</td>
                    <td>{{ $row->employee_code }}</td>
                    <td>{{ $row->employee_name }}</td>
                    <td>{{ $row->shift_name ?? $row->source_shift_code ?? '—' }}</td>
                    <td>{{ $row->scheduled_start ? substr($row->scheduled_start, 0, 5) : '—' }}</td>
                    <td>{{ $row->actual_check_in ? substr($row->actual_check_in, 0, 5) : '—' }}</td>
                    <td class="{{ $row->late_minutes > 0 ? 'fw-bold text-danger' : '' }}">{{ $row->late_minutes === null ? '—' : $row->late_minutes.' menit' }}</td>
                    <td>
                        @if($row->late_minutes > 0)
                            <span class="badge text-bg-danger">Terlambat</span>
                        @elseif($row->comparison_status === 'Tepat waktu')
                            <span class="badge text-bg-success">Tepat waktu</span>
                        @else
                            <span class="badge text-bg-secondary">{{ $row->comparison_status }}</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-secondary py-4">Tidak ada jadwal kerja pada tanggal ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $rows->links() }}
</div>
@endsection
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $('.employee-filter').select2({
        placeholder: 'Semua karyawan',
        allowClear: true,
        minimumResultsForSearch: 0,
        width: '100%',
        language: {
            noResults: function () { return 'Karyawan tidak ditemukan'; },
            searching: function () { return 'Mencari karyawan...'; }
        }
    });
</script>
@endpush
