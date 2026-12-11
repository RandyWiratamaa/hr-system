# Aplikasi Absensi RS Restu Ibu

Aplikasi web untuk mengelola pegawai, jadwal shift, impor data absensi, dan laporan kehadiran. Antarmuka menggunakan Bahasa Indonesia dan menyediakan menu sesuai peran pengguna.

## Fitur utama

- Login dan pembatasan akses berdasarkan peran.
- Dashboard ringkasan pegawai, jadwal dan kehadiran hari ini, tren 7 hari, serta agenda jadwal mendatang.
- CRUD pegawai dan shift.
- Penjadwalan pegawai per tanggal; satu pegawai hanya memiliki satu jadwal per tanggal.
- Impor jadwal dari Excel dengan validasi karyawan, tanggal, shift, dan batasan unit.
- Impor file absensi Excel ke data jadwal, absensi harian, log scan, dan rekap periode.
- Laporan absensi harian, log scan mesin, rekap periode, dan perbandingan jadwal dengan waktu masuk aktual.
- Notifikasi sukses dan error menggunakan Toastr.

## Teknologi

- PHP 8.2 atau lebih baru, Laravel 12, Composer.
- SQLite sebagai konfigurasi database default; MySQL/MariaDB juga didukung oleh konfigurasi Laravel.
- PhpSpreadsheet untuk membaca dan menghasilkan file Excel.
- Blade dan Bootstrap 5 untuk antarmuka.
- Font Awesome, Toastr, Select2, dan Chart.js dimuat dari CDN. Browser perlu akses internet agar ikon, notifikasi, dropdown pencarian, dan grafik tampil lengkap.

## Menyiapkan lingkungan lokal

1. Pastikan PHP, Composer, Node.js/npm, dan ekstensi PHP database yang sesuai telah tersedia. Untuk MySQL gunakan ekstensi `pdo_mysql`; untuk SQLite gunakan `pdo_sqlite`.
2. Pasang dependency PHP:

   ```powershell
   composer install
   ```

3. Buat konfigurasi lokal dari contoh bila `.env` belum tersedia:

   ```powershell
   Copy-Item .env.example .env
   php artisan key:generate
   ```

   Jangan menimpa `.env` yang sudah berisi konfigurasi lokal.

4. Konfigurasikan database di `.env`.

   SQLite (default):

   ```dotenv
   DB_CONNECTION=sqlite
   ```

   Biarkan `DB_DATABASE` tidak disetel untuk memakai `database/database.sqlite`. Buat file tersebut bila belum ada:

   ```powershell
   if (-not (Test-Path database\database.sqlite)) {
       New-Item -ItemType File database\database.sqlite
   }
   ```

   MySQL/MariaDB:

   ```dotenv
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=nama_database
   DB_USERNAME=nama_user
   DB_PASSWORD=password_database
   ```

   Buat database MySQL/MariaDB lebih dahulu sebelum menjalankan migrasi.

5. Jalankan migrasi:

   ```powershell
   php artisan migrate
   ```

   Migrasi membuat tabel aplikasi dan mengisi shift awal `REG`, `PAGI`, `SIANG`, `MALAM`, dan `OFF`.

6. (Opsional) Atur akun Super User awal di `.env`, lalu jalankan seeder:

   ```dotenv
   BOOTSTRAP_SUPERUSER_NAME="Super User"
   BOOTSTRAP_SUPERUSER_EMAIL=admin@example.test
   BOOTSTRAP_SUPERUSER_PASSWORD=ganti-dengan-password-kuat
   ```

   ```powershell
   php artisan db:seed
   ```

   Seeder membuat akun hanya jika email dan password diisi. Password minimal 12 karakter. Bila konfigurasi tidak lengkap atau password terlalu pendek, seeder berhenti dengan pesan error.

7. Jalankan aplikasi:

   ```powershell
   php artisan serve
   ```

   Buka `http://127.0.0.1:8000/login`. Untuk XAMPP, atur `APP_URL` sesuai URL instalasi, contohnya `http://localhost/absensi-restuibu/public`.

8. Aset frontend saat pengembangan:

   ```powershell
   npm install
   npm run dev
   ```

   Untuk membuat build aset:

   ```powershell
   npm run build
   ```

   Script `composer run dev` juga tersedia untuk menjalankan server Laravel, queue worker, log viewer, dan Vite secara bersamaan.

## Peran dan hak akses

| Peran | Fitur |
|---|---|
| `super_user` | Dashboard; kelola pegawai, shift, jadwal, dan akun; impor jadwal serta absensi; seluruh laporan absensi. |
| `administrator` | Kelola pegawai dan melihat laporan perbandingan jadwal dengan absensi. |
| `unit_user` | Melihat jadwal dan mengimpor jadwal untuk pegawai di unitnya; mengunduh template jadwal. |

Setiap rute internal berada di bawah middleware `auth`. Pembatasan peran diterapkan melalui alias middleware `role` yang didaftarkan pada `bootstrap/app.php`. Login diarahkan ke halaman awal sesuai peran:

- Super User → dashboard.
- Administrator → daftar pegawai.
- Pengguna Unit → jadwal kerja.

Menu sidebar mengikuti hak akses tersebut; menyembunyikan menu bukan pengganti otorisasi server-side.

## Peta rute

Nama rute adalah referensi utama untuk tautan internal Blade dan controller.

| Modul | Rute utama | Akses |
|---|---|---|
| Autentikasi | `GET /login`, `POST /login`, `POST /logout` | Guest / pengguna login |
| Dashboard | `GET /` (`dashboard`) | Super User |
| Pegawai | Resource `/employees` (`employees.*`) | Administrator, Super User |
| Shift | `GET /shifts`, `POST /shifts`, `PUT /shifts/{shift}`, `DELETE /shifts/{shift}` (`shifts.*`) | Super User |
| Jadwal | `GET /schedules`; operasi create/update/delete melalui resource `schedules.*` | Daftar: Pengguna Unit dan Super User; perubahan: Super User |
| Impor jadwal | `GET /schedules/template`, `POST /schedules/import` | Pengguna Unit, Super User |
| Absensi harian | `GET /attendance` (`attendance.index`) | Super User |
| Log scan | `GET /punches` (`attendance.punches`) | Super User |
| Rekap periode | `GET /summaries` (`attendance.summaries`) | Super User |
| Perbandingan jadwal/absensi | `GET /attendance-comparison` (`attendance.comparison`) | Administrator, Super User |
| Impor absensi | `GET /imports`, `POST /imports`, `GET /imports/template` | Super User |
| Pengguna | Resource `/users` (`users.*`) | Super User |

## Struktur kode

| Lokasi | Isi |
|---|---|
| `app/Http/Controllers/` | Controller autentikasi, dashboard, pegawai, shift, jadwal, impor, serta laporan. |
| `app/Http/Middleware/EnsureUserHasRole.php` | Middleware otorisasi berdasarkan peran pengguna. |
| `app/Models/User.php` | Model Eloquent pengguna untuk autentikasi dan pengelolaan akun. |
| `routes/web.php` | Pemetaan URL, nama rute, dan middleware akses. |
| `resources/views/layouts/app.blade.php` | Layout admin, navigasi, CDN UI, dan notifikasi Toastr. |
| `resources/views/` | Halaman Blade untuk dashboard, master data, impor, jadwal, dan laporan. |
| `database/migrations/` | Skema database dan data awal shift. |
| `database/seeders/DatabaseSeeder.php` | Pembuatan opsional akun Super User awal. |
| `tests/Feature/` | Tes alur akses, CRUD, impor, dashboard, dan laporan. |
| `skema_database_absensi.sql` | Referensi skema MySQL; migrasi Laravel tetap menjadi sumber skema yang dijalankan aplikasi. |

Sebagian besar data absensi dan master menggunakan `DB::table()` agar konsisten dengan skema impor; akun menggunakan model `User`. Ikuti pola yang sudah digunakan pada modul terkait saat menambah fitur.

## Model data

- `departments`: unit/departemen.
- `employees`: kode pegawai unik, nama, departemen opsional, tipe kerja (`regular` atau `shift`), status aktif.
- `shifts`: kode shift unik, nama, jam mulai/selesai, penanda libur, keterangan. Shift libur tidak memerlukan jam.
- `employee_schedules`: penugasan pegawai per tanggal, kode sumber, shift, dan jam jadwal. Kombinasi pegawai/tanggal unik; penghapusan pegawai menghapus jadwalnya, penghapusan shift mengosongkan `shift_id`.
- `attendance_periods`: rentang periode absensi, unik menurut tanggal mulai dan akhir.
- `attendance_daily`: absensi per pegawai/tanggal, jam masuk/pulang hingga dua zona, keterlambatan, pulang awal, durasi, dan catatan. Pegawai/tanggal unik.
- `attendance_punches`: catatan scan mentah berisi waktu, tipe, zona, dan nilai sumber.
- `attendance_period_summaries`: ringkasan kehadiran, lembur, potongan, dan pembayaran per pegawai/periode. Pegawai/periode unik.
- `users`: akun aplikasi; setiap akun memiliki `role` dan departemen opsional.

Relasi foreign key, indeks, serta detail kolom terdapat di migrasi, khususnya `2026_12_03_000000_create_attendance_tables.php` dan `2026_12_03_000002_add_role_and_department_to_users_table.php`.

## Aturan impor Excel

### Impor data absensi

Halaman: `/imports`. File acuan dapat diunduh melalui tombol **Unduh file acuan Excel** atau rute `imports.template`.

- File yang diterima: `.xls` dan `.xlsx`, maksimal 20 MB.
- Workbook harus memiliki empat sheet dengan nama persis: `Jadwal Info`, `Stat. Absen`, `Lap. Log Absen`, dan `Exception Stat.`. File acuan juga menyertakan sheet `Panduan`.
- Isi rentang periode pada sel `B2` sheet `Jadwal Info` dengan format `YYYY-MM-DD ~ YYYY-MM-DD`. Gunakan rentang yang sama di `Stat. Absen`.
- `Jadwal Info`: baris 3 berisi angka tanggal mulai kolom D; data pegawai dimulai baris 5. Kolom A-C adalah kode pegawai, nama, dan unit; kolom berikutnya berisi kode shift per tanggal.
- `Stat. Absen`: ringkasan pegawai mulai baris 5, mengikuti susunan kolom pada baris 4.
- `Lap. Log Absen`: angka tanggal pada baris 4; setiap pegawai memakai baris identitas dan baris scan setelahnya. Baris identitas memakai `ID:` di kolom A, kode pegawai di C, nama di K, dan unit di U.
- `Exception Stat.`: satu baris per pegawai/tanggal mulai baris 5; kolom berisi identitas, tanggal, jam zona, menit keterlambatan/pulang awal/absen, durasi, dan catatan.
- File acuan masih kosong dan menyertakan placeholder rentang tanggal; lengkapi data dan ganti placeholder sebelum upload.
- Impor mengganti data absensi harian, log scan, dan rekap pada rentang periode yang sama. Jadwal karyawan yang sudah tersimpan dipertahankan; jadwal baru hanya ditambahkan jika pegawai/tanggal belum ada.
- Data periode, absensi, dan jadwal diproses dalam transaksi database. Jika terjadi exception, perubahan transaksi dibatalkan.

### Impor jadwal kerja

Halaman: `/schedules`; template tersedia di `GET /schedules/template`.

- File harus `.xlsx`, maksimal 10 MB dan 5.000 baris jadwal.
- Sheet harus bernama `Jadwal` dengan kolom `employee_code`, `work_date`, `shift_code`, `start_time`, `end_time`.
- Tanggal memakai `YYYY-MM-DD`; jam memakai `HH:MM`. Jam mulai/selesai boleh kosong untuk menggunakan jam default shift.
- Kode pegawai harus aktif. Pengguna Unit hanya dapat menjadwalkan pegawai dari unitnya.
- Setiap pegawai/tanggal hanya boleh muncul sekali dalam file. Jadwal yang sudah tersimpan tidak ditimpa; baris duplikat yang valid dilewati.
- Template jadwal juga menyertakan daftar kode shift dan pegawai pada sheet terpisah.

## Dashboard dan laporan

- Dashboard menghitung pegawai aktif, jadwal hari ini, data absensi masuk, serta keterlambatan hari ini.
- Grafik mingguan membandingkan jumlah jadwal, catatan absensi, dan pegawai terlambat selama tujuh hari terakhir.
- Widget pembagian shift menggunakan jadwal kerja hari ini; tabel agenda menampilkan maksimal delapan jadwal terdekat dalam tujuh hari berikutnya.
- Laporan perbandingan hanya menganalisis jadwal kerja non-libur. Waktu masuk aktual memakai scan masuk pertama dari dua zona. Untuk shift yang dimulai pukul 18:00 atau lebih, scan sebelum pukul 12:00 dianggap terjadi setelah tengah malam pada hari berikutnya.
- Filter karyawan pada laporan perbandingan adalah dropdown pencarian; opsi karyawan mengikuti jadwal pada rentang tanggal terpilih.

## Menjalankan tes

```powershell
php artisan test
```

Tes menggunakan SQLite in-memory seperti yang didefinisikan di `phpunit.xml`, dan migrasi di-refresh per tes. Bila `APP_URL` lokal berisi prefix subfolder XAMPP dan tes route menghasilkan 404, jalankan tes dengan URL dasar sementara:

```powershell
$env:APP_URL = 'http://localhost'
php artisan test
```

Tes fitur yang relevan berada di `tests/Feature/AttendanceImportTemplateTest.php`, `AttendanceImportScheduleTest.php`, `AttendanceComparisonTest.php`, `ScheduleImportTest.php`, `ScheduleTest.php`, `ShiftTest.php`, dan `AuthenticationAccessTest.php`.

## Catatan pengembangan

- Gunakan route bernama dari `routes/web.php` untuk tautan, redirect, dan form.
- Saat menambah rute, tetapkan middleware peran server-side; jangan hanya menyembunyikan menu di Blade.
- Saat mengubah workbook impor, pertahankan nama sheet dan indeks baris/kolom yang dipakai `AttendanceImportController` atau `ScheduleImportController`, atau ubah parser dan tesnya bersamaan.
- Perubahan skema harus dibuat melalui migration. Hindari perubahan langsung ke database produksi.
- Pertahankan pesan error yang informatif; pesan validasi dan flash error pada halaman admin ditampilkan melalui Toastr.
- Perbarui tes fitur saat aturan akses, format Excel, atau efek pembaruan data berubah.
