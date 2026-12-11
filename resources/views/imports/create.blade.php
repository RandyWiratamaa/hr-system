@extends('layouts.app')
@section('title','Upload Excel') @section('heading','Import Data Absensi Excel')
@section('content')
<div class="page-intro">
 <div><h2 class="h5 mb-0">Import data absensi</h2><p>Unggah file Excel untuk memperbarui catatan jadwal dan kehadiran.</p></div>
 <a class="btn btn-outline-primary" href="{{ route('imports.template') }}"><i class="fa-solid fa-file-arrow-down me-2" aria-hidden="true"></i>Unduh file acuan Excel</a>
</div>
<div class="row g-3">
 <div class="col-lg-7"><div class="card p-4">
  <h5><i class="fa-solid fa-cloud-arrow-up text-primary me-2" aria-hidden="true"></i>Upload file absensi</h5>
  <p class="text-secondary">Gunakan file acuan Excel jika Anda memerlukan panduan nama sheet, susunan kolom, dan format data yang diperlukan.</p>
  <div class="alert alert-info small">Jadwal karyawan yang sudah tersimpan tidak akan ditimpa. Data jadwal dari Excel hanya ditambahkan jika karyawan belum memiliki jadwal pada tanggal tersebut.</div>
  <form method="POST" action="{{ route('imports.store') }}" enctype="multipart/form-data">
   @csrf
   <div class="mb-3"><label class="form-label">File Excel (.xls / .xlsx)</label>
    <input type="file" name="file" class="form-control" accept=".xls,.xlsx" required>
    <div class="form-text">Maksimal 20 MB.</div></div>
   <button class="btn btn-primary"><i class="fa-solid fa-file-import me-2" aria-hidden="true"></i>Upload dan Import</button>
  </form>
 </div>
 @if(session('import_result'))
 <div class="card p-4 mt-3"><h5>Hasil import</h5><div class="row g-3">
 @foreach(['pegawai'=>'Pegawai diproses','jadwal'=>'Jadwal','absensi_harian'=>'Absensi harian','log_scan'=>'Log scan','rekap'=>'Rekap periode'] as $key=>$label)
 <div class="col-6"><div class="border rounded p-3"><div class="small text-secondary">{{ $label }}</div><strong class="fs-4">{{ number_format(session('import_result')[$key] ?? 0) }}</strong></div></div>
 @endforeach
 </div></div>@endif
 </div>
 <div class="col-lg-5"><div class="card p-4"><h6>Sheet yang harus tersedia</h6>
  <ol class="text-secondary small"><li>Jadwal Info</li><li>Stat. Absen</li><li>Lap. Log Absen</li><li>Exception Stat.</li></ol>
  <div class="alert alert-warning small mb-0">Upload ulang periode yang sama akan memperbarui absensi harian, log scan, dan rekap. Jadwal karyawan yang sudah ada serta pengaturan shift yang telah disesuaikan akan dipertahankan; hanya jadwal yang belum ada yang ditambahkan dari Excel.</div>
 </div></div>
</div>
@endsection
