@extends('layouts.app')
@section('title', 'Jadwal Kerja') @section('heading', 'Jadwal Kerja')
@section('content')
<div class="page-intro">
    <div><h2 class="h5 mb-0">Jadwal karyawan</h2><p>{{ auth()->user()->role === 'unit_user' ? 'Upload dan pantau jadwal pegawai pada unit Anda.' : 'Atur penugasan shift untuk setiap karyawan per tanggal.' }}</p></div>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-outline-primary" href="{{ route('schedules.template') }}"><i class="fa-solid fa-file-arrow-down me-2" aria-hidden="true"></i>Unduh format Excel</a>
        @if(auth()->user()->role === 'super_user')
        <a class="btn btn-primary" href="{{ route('schedules.create') }}"><i class="fa-solid fa-plus me-2" aria-hidden="true"></i>Atur Jadwal</a>
        @endif
    </div>
</div>
<div class="card p-3 mb-3">
    <div class="row g-3 align-items-center">
        <div class="col-lg-5">
            <h5 class="mb-1">Upload jadwal dari Excel</h5>
            <p class="text-secondary small mb-0">Satu baris untuk satu karyawan dan tanggal. Template berisi panduan serta daftar kode shift.</p>
        </div>
        <div class="col-lg-7">
            <form method="POST" action="{{ route('schedules.import') }}" enctype="multipart/form-data" class="d-flex flex-wrap gap-2 align-items-center">
                @csrf
                <input type="file" name="file" class="form-control flex-grow-1" accept=".xlsx" required aria-label="Pilih file jadwal Excel">
                <button class="btn btn-primary text-nowrap"><i class="fa-solid fa-cloud-arrow-up me-2" aria-hidden="true"></i>Upload jadwal</button>
                <small class="form-text w-100">File .xlsx, maksimal 10 MB. Jadwal karyawan/tanggal yang sudah ada tidak ditimpa.</small>
            </form>
        </div>
    </div>
    @if(session('schedule_import_result'))
        <div class="alert alert-success mt-3 mb-0">
            Berhasil menambahkan {{ number_format(session('schedule_import_result')['inserted']) }} jadwal.
            {{ number_format(session('schedule_import_result')['skipped']) }} baris dilewati karena jadwal karyawan/tanggal sudah ada.
        </div>
    @endif
</div>
<div class="card p-3">
    <form class="row g-2 mb-3">
        <div class="col-md-2"><input type="date" name="date" class="form-control" value="{{ request('date') }}" aria-label="Tanggal kerja"></div>
        <div class="col-md-3"><input name="employee" class="form-control" placeholder="Cari nama karyawan" value="{{ request('employee') }}"></div>
        <div class="col-md-3"><select name="shift" class="form-select"><option value="">Semua shift</option>@foreach($shifts as $shift)<option value="{{ $shift->shift_id }}" @selected(request('shift') == $shift->shift_id)>{{ $shift->shift_name }}</option>@endforeach</select></div>
        <div class="col-md-3"><button class="btn btn-outline-primary">Filter</button> <a class="btn btn-light" href="{{ route('schedules.index') }}">Reset</a></div>
    </form>
    <div class="table-responsive responsive-table" role="region" aria-label="Daftar jadwal karyawan" tabindex="0">
        <div class="table-scroll-hint" aria-hidden="true">Geser tabel untuk melihat kolom lainnya <i class="fa-solid fa-arrows-left-right"></i></div>
        <table class="table align-middle">
            <thead><tr><th>Tanggal</th><th>Karyawan</th><th>Jenis Kerja</th><th>Shift</th><th>Jam Jadwal</th>@if(auth()->user()->role === 'super_user')<th>Aksi</th>@endif</tr></thead>
            <tbody>
            @forelse($rows as $row)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($row->work_date)->format('d M Y') }}</td>
                    <td><div class="fw-semibold">{{ $row->employee_name }}</div><small class="text-secondary">{{ $row->employee_code }}</small></td>
                    <td>{{ $row->employee_type === 'shift' ? 'Karyawan shift' : 'Karyawan reguler' }}</td>
                    <td><span class="badge {{ $row->is_day_off ? 'text-bg-secondary' : 'text-bg-info' }}">{{ $row->shift_name ?? $row->source_shift_code ?? 'Belum dipetakan' }}</span></td>
                    <td>{{ substr($row->scheduled_start_time ?? '', 0, 5) ?: '—' }}–{{ substr($row->scheduled_end_time ?? '', 0, 5) ?: '—' }}</td>
                    @if(auth()->user()->role === 'super_user')
                        <td class="text-nowrap">
                            <a class="btn btn-sm btn-outline-primary" href="{{ route('schedules.edit', $row->schedule_id) }}"><i class="fa-solid fa-pen-to-square me-1" aria-hidden="true"></i>Ubah</a>
                            <form class="d-inline" method="POST" action="{{ route('schedules.destroy', $row->schedule_id) }}" onsubmit="return confirm('Hapus jadwal karyawan ini?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="fa-regular fa-trash-can me-1" aria-hidden="true"></i>Hapus</button></form>
                        </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="{{ auth()->user()->role === 'super_user' ? 6 : 5 }}" class="text-center text-secondary py-4">Belum ada jadwal kerja untuk ditampilkan.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $rows->links() }}
</div>
@endsection
