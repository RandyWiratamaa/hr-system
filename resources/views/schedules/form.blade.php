@extends('layouts.app')
@section('title', $schedule ? 'Ubah Jadwal' : 'Atur Jadwal Kerja')
@section('heading', $schedule ? 'Ubah Jadwal' : 'Atur Jadwal Kerja')
@section('content')
<div class="card p-4">
    <p class="text-secondary">Pilih karyawan, tanggal kerja, dan shift. Setiap karyawan hanya memiliki satu jadwal per tanggal.</p>
    <form method="POST" action="{{ $schedule ? route('schedules.update', $schedule->schedule_id) : route('schedules.store') }}">
        @csrf
        @if($schedule) @method('PUT') @endif
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Karyawan</label>
                <select name="employee_id" class="form-select" required>
                    <option value="">Pilih karyawan</option>
                    @foreach($employees as $employee)
                        <option value="{{ $employee->employee_id }}" @selected(old('employee_id', $schedule->employee_id ?? '') == $employee->employee_id)>{{ $employee->employee_name }} ({{ $employee->employee_code }}) — {{ $employee->employee_type === 'shift' ? 'Shift' : 'Reguler' }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3"><label class="form-label">Tanggal kerja</label><input type="date" name="work_date" class="form-control" required value="{{ old('work_date', $schedule->work_date ?? now()->toDateString()) }}"></div>
            <div class="col-md-6">
                <label class="form-label">Shift / jadwal</label>
                <select name="shift_id" id="shift_id" class="form-select" required>
                    <option value="">Pilih shift</option>
                    @foreach($shifts as $shift)
                        <option value="{{ $shift->shift_id }}" data-start="{{ $shift->start_time }}" data-end="{{ $shift->end_time }}" data-off="{{ $shift->is_day_off }}" @selected(old('shift_id', $schedule->shift_id ?? '') == $shift->shift_id)>{{ $shift->shift_name }}{{ $shift->start_time ? ' ('.substr($shift->start_time, 0, 5).'–'.substr($shift->end_time, 0, 5).')' : '' }}</option>
                    @endforeach
                </select>
                <small class="text-secondary">Reguler, pagi, siang, malam, atau libur. Jam jadwal dapat disesuaikan.</small>
            </div>
            <div class="col-md-3"><label class="form-label">Jam mulai</label><input type="time" name="scheduled_start_time" id="scheduled_start_time" class="form-control" value="{{ old('scheduled_start_time', isset($schedule->scheduled_start_time) ? substr($schedule->scheduled_start_time, 0, 5) : '') }}"></div>
            <div class="col-md-3"><label class="form-label">Jam selesai</label><input type="time" name="scheduled_end_time" id="scheduled_end_time" class="form-control" value="{{ old('scheduled_end_time', isset($schedule->scheduled_end_time) ? substr($schedule->scheduled_end_time, 0, 5) : '') }}"></div>
        </div>
        <div class="mt-4"><button class="btn btn-primary">Simpan Jadwal</button> <a href="{{ route('schedules.index') }}" class="btn btn-light">Kembali</a></div>
    </form>
</div>
<script>
    const shiftSelect = document.getElementById('shift_id');
    const startTime = document.getElementById('scheduled_start_time');
    const endTime = document.getElementById('scheduled_end_time');
    shiftSelect.addEventListener('change', function () {
        const option = shiftSelect.options[shiftSelect.selectedIndex];
        startTime.value = option.dataset.start ? option.dataset.start.slice(0, 5) : '';
        endTime.value = option.dataset.end ? option.dataset.end.slice(0, 5) : '';
    });
</script>
@endsection
