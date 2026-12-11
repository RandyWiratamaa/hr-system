@extends('layouts.app')
@section('title', 'Data Shift') @section('heading', 'Data Shift')
@section('content')
<div class="page-intro">
    <div><h2 class="h5 mb-0">Master shift kerja</h2><p>Kelola nama shift, kode, dan jam kerja yang digunakan pada jadwal pegawai.</p></div>
    <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#shiftModal"><i class="fa-solid fa-plus me-2" aria-hidden="true"></i>Tambah Shift</button>
</div>
<div class="card p-3">
    <form class="row g-2 mb-3">
        <div class="col-md-5"><input class="form-control" name="q" value="{{ $q }}" placeholder="Cari kode atau nama shift" aria-label="Cari kode atau nama shift"></div>
        <div class="col-auto"><button class="btn btn-outline-primary">Cari</button> <a class="btn btn-light" href="{{ route('shifts.index') }}">Reset</a></div>
    </form>
    <div class="table-responsive responsive-table" role="region" aria-label="Daftar shift" tabindex="0">
        <div class="table-scroll-hint" aria-hidden="true">Geser tabel untuk melihat kolom lainnya <i class="fa-solid fa-arrows-left-right"></i></div>
        <table class="table align-middle">
            <thead><tr><th>Kode</th><th>Nama Shift</th><th>Jam Kerja</th><th>Jenis</th><th>Keterangan</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse($shifts as $shift)
                    <tr>
                        <td><span class="badge text-bg-light">{{ $shift->shift_code }}</span></td>
                        <td class="fw-semibold">{{ $shift->shift_name }}</td>
                        <td>{{ $shift->start_time ? substr($shift->start_time, 0, 5).'–'.substr($shift->end_time, 0, 5) : '—' }}</td>
                        <td><span class="badge {{ $shift->is_day_off ? 'text-bg-secondary' : 'text-bg-info' }}">{{ $shift->is_day_off ? 'Libur' : 'Hari kerja' }}</span></td>
                        <td>{{ $shift->description ?: '—' }}</td>
                        <td class="text-nowrap">
                            <button class="btn btn-sm btn-outline-primary" type="button"
                                data-bs-toggle="modal" data-bs-target="#shiftModal"
                                data-shift-id="{{ $shift->shift_id }}"
                                data-shift-code="{{ $shift->shift_code }}"
                                data-shift-name="{{ $shift->shift_name }}"
                                data-start-time="{{ $shift->start_time ? substr($shift->start_time, 0, 5) : '' }}"
                                data-end-time="{{ $shift->end_time ? substr($shift->end_time, 0, 5) : '' }}"
                                data-is-day-off="{{ $shift->is_day_off }}"
                                data-description="{{ $shift->description }}"><i class="fa-solid fa-pen-to-square me-1" aria-hidden="true"></i>Ubah</button>
                            <form class="d-inline" method="POST" action="{{ route('shifts.destroy', $shift->shift_id) }}" onsubmit="return confirm('Hapus shift ini?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger"><i class="fa-regular fa-trash-can me-1" aria-hidden="true"></i>Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-secondary py-4">Belum ada data shift.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $shifts->links() }}
</div>

@php
    $hasShiftErrors = $errors->hasAny(['shift_code', 'shift_name', 'start_time', 'end_time', 'is_day_off', 'description']);
    $editingAfterError = $hasShiftErrors && old('_method') === 'PUT';
@endphp
<div class="modal fade" id="shiftModal" tabindex="-1" aria-labelledby="shiftModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="shiftForm" method="POST" action="{{ $editingAfterError ? route('shifts.update', old('shift_id')) : route('shifts.store') }}">
                @csrf
                <input type="hidden" name="shift_id" id="shiftId" value="{{ old('shift_id') }}">
                <input type="hidden" name="_method" id="shiftMethod" value="{{ $editingAfterError ? 'PUT' : 'POST' }}">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="shiftModalTitle">{{ $editingAfterError ? 'Ubah Shift' : 'Tambah Shift' }}</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-sm-4">
                            <label for="shiftCode" class="form-label">Kode shift</label>
                            <input id="shiftCode" name="shift_code" class="form-control" maxlength="30" required value="{{ old('shift_code') }}">
                        </div>
                        <div class="col-sm-8">
                            <label for="shiftName" class="form-label">Nama shift</label>
                            <input id="shiftName" name="shift_name" class="form-control" maxlength="100" required value="{{ old('shift_name') }}">
                        </div>
                        <div class="col-sm-6">
                            <label for="startTime" class="form-label">Jam mulai</label>
                            <input id="startTime" type="time" name="start_time" class="form-control" value="{{ old('start_time') }}">
                        </div>
                        <div class="col-sm-6">
                            <label for="endTime" class="form-label">Jam selesai</label>
                            <input id="endTime" type="time" name="end_time" class="form-control" value="{{ old('end_time') }}">
                        </div>
                        <div class="col-12">
                            <div class="form-check">
                                <input id="isDayOff" type="checkbox" name="is_day_off" value="1" class="form-check-input" @checked(old('is_day_off'))>
                                <label for="isDayOff" class="form-check-label">Shift libur (tanpa jam kerja)</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <label for="description" class="form-label">Keterangan <span class="text-secondary">(opsional)</span></label>
                            <textarea id="description" name="description" class="form-control" rows="2" maxlength="255">{{ old('description') }}</textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button class="btn btn-primary">Simpan Shift</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const shiftModal = document.getElementById('shiftModal');
    const shiftForm = document.getElementById('shiftForm');
    const shiftMethod = document.getElementById('shiftMethod');
    const shiftId = document.getElementById('shiftId');
    const shiftModalTitle = document.getElementById('shiftModalTitle');
    const isDayOff = document.getElementById('isDayOff');
    const startTime = document.getElementById('startTime');
    const endTime = document.getElementById('endTime');

    function updateShiftTimeFields() {
        startTime.disabled = isDayOff.checked;
        endTime.disabled = isDayOff.checked;
        startTime.required = !isDayOff.checked;
        endTime.required = !isDayOff.checked;
        if (isDayOff.checked) {
            startTime.value = '';
            endTime.value = '';
        }
    }

    shiftModal.addEventListener('show.bs.modal', function (event) {
        const button = event.relatedTarget;
        if (!button || !button.dataset.shiftId) {
            shiftForm.reset();
            shiftForm.action = @json(route('shifts.store'));
            shiftMethod.value = 'POST';
            shiftId.value = '';
            shiftModalTitle.textContent = 'Tambah Shift';
        } else {
            shiftForm.action = @json(route('shifts.index')) + '/' + button.dataset.shiftId;
            shiftMethod.value = 'PUT';
            shiftId.value = button.dataset.shiftId;
            shiftModalTitle.textContent = 'Ubah Shift';
            document.getElementById('shiftCode').value = button.dataset.shiftCode;
            document.getElementById('shiftName').value = button.dataset.shiftName;
            startTime.value = button.dataset.startTime;
            endTime.value = button.dataset.endTime;
            isDayOff.checked = button.dataset.isDayOff === '1';
            document.getElementById('description').value = button.dataset.description;
        }
        updateShiftTimeFields();
    });

    isDayOff.addEventListener('change', updateShiftTimeFields);
    updateShiftTimeFields();

    @if($hasShiftErrors)
        bootstrap.Modal.getOrCreateInstance(shiftModal).show();
    @endif
</script>
@endpush
