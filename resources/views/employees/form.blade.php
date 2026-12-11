@extends('layouts.app')
@section('title', $employee?'Edit Pegawai':'Tambah Pegawai') @section('heading', $employee?'Edit Pegawai':'Tambah Pegawai')
@section('content')
<div class="card p-4"><form method="POST" action="{{ $employee?route('employees.update',$employee->employee_id):route('employees.store') }}">
@csrf @if($employee) @method('PUT') @endif
<div class="mb-3"><label class="form-label">ID Pegawai</label><input name="employee_code" class="form-control" required maxlength="50" value="{{ old('employee_code',$employee->employee_code??'') }}"></div>
<div class="mb-3"><label class="form-label">Nama Pegawai</label><input name="employee_name" class="form-control" required maxlength="150" value="{{ old('employee_name',$employee->employee_name??'') }}"></div>
<div class="mb-3"><label class="form-label">Jenis Kerja</label><select name="employee_type" class="form-select" required><option value="regular" @selected(old('employee_type',$employee->employee_type??'regular')==='regular')>Reguler</option><option value="shift" @selected(old('employee_type',$employee->employee_type??'')==='shift')>Shift</option></select><div class="form-text">Karyawan shift dapat dijadwalkan untuk shift pagi, siang, atau malam.</div></div>
<div class="mb-3"><label class="form-label">Departemen</label><select name="department_id" class="form-select"><option value="">-- Pilih Departemen --</option>@foreach($departments as $d)<option value="{{ $d->department_id }}" @selected(old('department_id',$employee->department_id??'')==$d->department_id)>{{ $d->department_name }}</option>@endforeach</select></div>
<div class="form-check mb-4"><input type="checkbox" name="is_active" value="1" class="form-check-input" id="active" @checked(old('is_active',$employee->is_active??true))><label for="active" class="form-check-label">Pegawai aktif</label></div>
<button class="btn btn-primary">Simpan</button> <a href="{{ route('employees.index') }}" class="btn btn-light">Kembali</a>
</form></div>
@endsection
