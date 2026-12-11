@extends('layouts.app')
@section('title', 'Dashboard')
@section('heading', 'Ringkasan Absensi')
@section('content')
@php($dateLabel = \Carbon\Carbon::parse($today)->locale('id'))
<div class="dashboard-hero mb-4">
    <div class="dashboard-hero-copy">
        <span class="dashboard-eyebrow">RINGKASAN OPERASIONAL</span>
        <h2>Selamat datang, {{ auth()->user()->name }}</h2>
        <p>Pantau jadwal, kehadiran, dan keterlambatan tim dari satu tempat.</p>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('schedules.create') }}" class="btn btn-primary"><i class="fa-solid fa-plus me-2" aria-hidden="true"></i>Atur jadwal</a>
            <a href="{{ route('attendance.comparison', ['date_from' => \Carbon\Carbon::parse($today)->startOfMonth()->toDateString(), 'date_to' => $today]) }}" class="btn btn-outline-primary"><i class="fa-solid fa-chart-line me-2" aria-hidden="true"></i>Laporan keterlambatan</a>
        </div>
    </div>
    <div class="dashboard-date-card" aria-label="Tanggal hari ini">
        <span class="dashboard-date-weekday">{{ $dateLabel->translatedFormat('l') }}</span>
        <span class="dashboard-date-day">{{ $dateLabel->format('d') }}</span>
        <span class="dashboard-date-month">{{ $dateLabel->translatedFormat('F Y') }}</span>
    </div>
</div>

<div class="dashboard-section-title">
    <div><h2>Ringkasan hari ini</h2><p>Metrik operasional dan kehadiran karyawan</p></div>
    <span class="text-secondary small"><i class="fa-regular fa-calendar me-1" aria-hidden="true"></i>{{ $dateLabel->translatedFormat('d F Y') }}</span>
</div>
<div class="row g-3 mb-4">
    @foreach([
        ['Karyawan aktif', $stats['employees'], 'Pegawai yang dapat dijadwalkan', 'fa-users', 'stat-icon-blue'],
        ['Terjadwal hari ini', $stats['scheduled_today'], 'Termasuk jadwal libur', 'fa-calendar-check', 'stat-icon-violet'],
        ['Data absensi masuk', $stats['attendance_today'], 'Catatan absensi hari ini', 'fa-clipboard-check', 'stat-icon-green'],
        ['Terlambat hari ini', $stats['late_today'], 'Karyawan dengan keterlambatan', 'fa-clock', 'stat-icon-orange'],
    ] as $item)
        <div class="col-6 col-xl-3">
            <section class="card stat-card h-100">
                <div class="d-flex justify-content-between align-items-start">
                    <div><div class="stat-label">{{ $item[0] }}</div><div class="stat-value">{{ number_format($item[1]) }}</div></div>
                    <div class="stat-icon {{ $item[4] }}" aria-hidden="true"><i class="fa-solid {{ $item[3] }}"></i></div>
                </div>
                <div class="stat-caption">{{ $item[2] }}</div>
            </section>
        </div>
    @endforeach
</div>

<div class="dashboard-section-title">
    <div><h2>Tren dan operasional</h2><p>Perbandingan jadwal kerja dan data absensi selama 7 hari terakhir</p></div>
</div>
<div class="row g-3 mb-4">
    <div class="col-xl-8">
        <section class="card dashboard-panel h-100">
            <div class="panel-heading">
                <div><h2>Aktivitas mingguan</h2><p>Jumlah jadwal, catatan absensi, dan keterlambatan per hari</p></div>
                <span class="panel-heading-icon" aria-hidden="true"><i class="fa-solid fa-chart-column"></i></span>
            </div>
            <div class="dashboard-chart-wrap"><canvas id="attendanceTrendChart" aria-label="Grafik jadwal dan data absensi mingguan"></canvas></div>
        </section>
    </div>
    <div class="col-xl-4">
        <section class="card dashboard-panel h-100">
            <div class="panel-heading">
                <div><h2>Pembagian shift hari ini</h2><p>{{ number_format($stats['working_today']) }} karyawan dijadwalkan bekerja</p></div>
                <a class="panel-link" href="{{ route('schedules.index', ['date' => $today]) }}">Lihat <i class="fa-solid fa-arrow-right ms-1" aria-hidden="true"></i></a>
            </div>
            @forelse($shiftCoverage as $shift)
                @php($share = $stats['working_today'] > 0 ? min(100, round($shift->employee_count / $stats['working_today'] * 100)) : 0)
                <div class="shift-summary">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="shift-name">{{ $shift->shift_name }}</span>
                        <span class="shift-count">{{ number_format($shift->employee_count) }} <small>orang</small></span>
                    </div>
                    <div class="progress shift-progress" role="progressbar" aria-label="Proporsi karyawan pada shift {{ $shift->shift_name }}" aria-valuenow="{{ $share }}" aria-valuemin="0" aria-valuemax="100">
                        <div class="progress-bar" style="width: {{ $share }}%"></div>
                    </div>
                </div>
            @empty
                <div class="empty-dashboard">
                    <div class="empty-dashboard-icon" aria-hidden="true"><i class="fa-regular fa-calendar"></i></div>
                    <h3>Belum ada jadwal masuk</h3>
                    <p>Jadwal shift kerja hari ini akan dirangkum di sini.</p>
                    <a href="{{ route('schedules.create') }}" class="btn btn-sm btn-outline-primary">Atur jadwal</a>
                </div>
            @endforelse
            @if($stats['off_today'] > 0)
                <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top small">
                    <span class="text-secondary"><i class="fa-solid fa-mug-hot me-2" aria-hidden="true"></i>Jadwal libur</span>
                    <strong>{{ number_format($stats['off_today']) }} karyawan</strong>
                </div>
            @endif
        </section>
    </div>
</div>

<div class="dashboard-section-title">
    <div><h2>Agenda mendatang</h2><p>Jadwal karyawan untuk tujuh hari ke depan</p></div>
    <a class="panel-link" href="{{ route('schedules.index') }}">Semua jadwal <i class="fa-solid fa-arrow-right ms-1" aria-hidden="true"></i></a>
</div>
<section class="card dashboard-panel mb-4">
    @if($recent->isNotEmpty())
        <div class="table-responsive responsive-table" role="region" aria-label="Agenda karyawan tujuh hari ke depan" tabindex="0">
            <div class="table-scroll-hint" aria-hidden="true">Geser tabel untuk melihat kolom lainnya <i class="fa-solid fa-arrows-left-right"></i></div>
            <table class="table dashboard-table align-middle">
                <thead><tr><th>Tanggal</th><th>Karyawan</th><th>Jadwal shift</th><th>Jam kerja</th><th>Status</th></tr></thead>
                <tbody>
                @foreach($recent as $row)
                    <tr>
                        <td class="text-nowrap">
                            <span class="fw-semibold">{{ \Carbon\Carbon::parse($row->work_date)->locale('id')->translatedFormat('d M Y') }}</span>
                            @if($row->work_date === $today)<span class="badge text-bg-primary ms-1">Hari ini</span>@endif
                        </td>
                        <td>
                            <div class="employee-cell">
                                <span class="employee-avatar">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($row->employee_name, 0, 1)) }}</span>
                                <span><span class="employee-name">{{ $row->employee_name }}</span><small class="employee-code">{{ $row->employee_code }}</small></span>
                            </div>
                        </td>
                        <td><span class="shift-pill {{ $row->is_day_off ? 'shift-pill-off' : '' }}">{{ $row->shift_name ?? $row->source_shift_code ?? 'Belum dipetakan' }}</span></td>
                        <td class="text-nowrap">{{ substr($row->scheduled_start_time ?? '', 0, 5) ?: '—' }}–{{ substr($row->scheduled_end_time ?? '', 0, 5) ?: '—' }}</td>
                        <td><span class="schedule-status {{ $row->is_day_off ? 'schedule-status-off' : '' }}"><span></span>{{ $row->is_day_off ? 'Libur' : 'Terjadwal' }}</span></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="empty-dashboard">
            <div class="empty-dashboard-icon" aria-hidden="true"><i class="fa-regular fa-calendar"></i></div>
            <h3>Agenda masih kosong</h3>
            <p>Jadwal aktif untuk tujuh hari ke depan akan muncul di sini.</p>
            <a href="{{ route('schedules.create') }}" class="btn btn-sm btn-outline-primary">Buat jadwal pertama</a>
        </div>
    @endif
</section>

<div class="dashboard-section-title">
    <div><h2>Data dan periode</h2><p>Status data absensi yang tersimpan di sistem</p></div>
</div>
<div class="row g-3">
    <div class="col-md-6">
        <section class="card dashboard-info-card h-100">
            <div class="info-symbol info-symbol-blue" aria-hidden="true"><i class="fa-regular fa-calendar-check"></i></div>
            <div class="flex-grow-1">
                <h2>Periode data absensi</h2>
                @if($period)
                    <p class="mb-1">{{ $period->period_name }}</p>
                    <small>{{ \Carbon\Carbon::parse($period->start_date)->locale('id')->translatedFormat('d M Y') }} – {{ \Carbon\Carbon::parse($period->end_date)->locale('id')->translatedFormat('d M Y') }}</small>
                @else
                    <p class="mb-1">Belum ada data periode absensi.</p>
                    <small>Unggah file absensi untuk mengisi rekap periode.</small>
                @endif
            </div>
            <a href="{{ route('imports.create') }}" class="btn btn-sm btn-outline-primary">Import data</a>
        </section>
    </div>
    <div class="col-md-6">
        <a href="{{ route('attendance.punches') }}" class="card dashboard-info-card dashboard-punch-card h-100 text-decoration-none">
            <div class="info-symbol info-symbol-violet" aria-hidden="true"><i class="fa-solid fa-fingerprint"></i></div>
            <div class="flex-grow-1">
                <h2>Log scan mesin</h2>
                <p class="mb-1">{{ number_format($stats['punches_today']) }} scan tercatat hari ini</p>
                <small>{{ number_format($stats['punches']) }} total catatan tersimpan</small>
            </div>
            <span class="panel-link" aria-hidden="true"><i class="fa-solid fa-arrow-right"></i></span>
        </a>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
    const trend = @json($trend);
    const trendCanvas = document.getElementById('attendanceTrendChart');
    new Chart(trendCanvas, {
        data: {
            labels: trend.map((day) => day.label),
            datasets: [
                { type: 'bar', label: 'Jadwal kerja', data: trend.map((day) => day.scheduled), backgroundColor: '#465fff', borderRadius: 5, maxBarThickness: 24 },
                { type: 'bar', label: 'Data absensi', data: trend.map((day) => day.attendance), backgroundColor: '#12b76a', borderRadius: 5, maxBarThickness: 24 },
                { type: 'line', label: 'Terlambat', data: trend.map((day) => day.late), borderColor: '#f79009', backgroundColor: '#f79009', tension: .35, pointRadius: 3, pointHoverRadius: 5 }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 7, padding: 18 } } },
            scales: {
                x: { grid: { display: false }, border: { display: false } },
                y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f0f1f3' }, border: { display: false } }
            }
        }
    });
</script>
@endpush
