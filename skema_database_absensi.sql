-- Skema database MySQL 8.0 untuk data Absensi 26 Okt - 25 Nov 2026
-- Sumber: Jadwal Info, Stat. Absen, Lap. Log Absen, Exception Stat.
-- Catatan: employee_code menyimpan ID dari mesin/aplikasi absensi sebagai VARCHAR
-- agar ID sumber tetap terjaga. Durasi disimpan dalam menit agar mudah dihitung.

CREATE DATABASE IF NOT EXISTS db_absensi
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_absensi;

CREATE TABLE departments (
  department_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  department_name VARCHAR(150) NOT NULL,
  UNIQUE KEY uq_departments_name (department_name)
) ENGINE=InnoDB;

CREATE TABLE employees (
  employee_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  employee_code VARCHAR(50) NOT NULL COMMENT 'ID karyawan sesuai sumber absensi',
  employee_name VARCHAR(150) NOT NULL,
  department_id BIGINT UNSIGNED NULL,
  employee_type ENUM('regular','shift') NOT NULL DEFAULT 'regular' COMMENT 'Jenis kerja reguler atau shift',
  is_active BOOLEAN NOT NULL DEFAULT TRUE,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_employees_code (employee_code),
  KEY idx_employees_department (department_id),
  CONSTRAINT fk_employees_department FOREIGN KEY (department_id)
    REFERENCES departments(department_id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE attendance_periods (
  period_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  period_name VARCHAR(100) NOT NULL,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_attendance_period (start_date, end_date),
  CONSTRAINT chk_period_dates CHECK (end_date >= start_date)
) ENGINE=InnoDB;

-- Master shift / kode jadwal. Kode seperti "1", "25-Cuti", "26-Keluar"
-- dipertahankan sebagai kode sumber; arti kode dapat disesuaikan dengan aturan RS.
CREATE TABLE shifts (
  shift_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  shift_code VARCHAR(30) NOT NULL,
  shift_name VARCHAR(100) NULL,
  start_time TIME NULL,
  end_time TIME NULL,
  is_day_off BOOLEAN NOT NULL DEFAULT FALSE,
  description VARCHAR(255) NULL,
  UNIQUE KEY uq_shifts_code (shift_code)
) ENGINE=InnoDB;

-- Jadwal Info: satu baris untuk satu karyawan pada satu tanggal.
CREATE TABLE employee_schedules (
  schedule_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  employee_id BIGINT UNSIGNED NOT NULL,
  work_date DATE NOT NULL,
  shift_id BIGINT UNSIGNED NULL,
  source_shift_code VARCHAR(30) NULL COMMENT 'Kode asli dari Excel, bila belum dimapping ke master shift',
  scheduled_start_time TIME NULL,
  scheduled_end_time TIME NULL,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_employee_schedule (employee_id, work_date),
  KEY idx_schedule_date (work_date),
  CONSTRAINT fk_schedule_employee FOREIGN KEY (employee_id)
    REFERENCES employees(employee_id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_schedule_shift FOREIGN KEY (shift_id)
    REFERENCES shifts(shift_id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- Exception Stat.: rekap kejadian absensi per karyawan per tanggal.
-- Empat kolom waktu mengikuti dua kelompok timezone pada file Excel.
CREATE TABLE attendance_daily (
  attendance_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  employee_id BIGINT UNSIGNED NOT NULL,
  attendance_date DATE NOT NULL,
  timezone1_check_in TIME NULL,
  timezone1_check_out TIME NULL,
  timezone2_check_in TIME NULL,
  timezone2_check_out TIME NULL,
  late_minutes INT UNSIGNED NOT NULL DEFAULT 0,
  early_leave_minutes INT UNSIGNED NOT NULL DEFAULT 0,
  absent_minutes INT UNSIGNED NOT NULL DEFAULT 0,
  total_minutes INT UNSIGNED NOT NULL DEFAULT 0,
  notes TEXT NULL,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_attendance_employee_date (employee_id, attendance_date),
  KEY idx_attendance_date (attendance_date),
  KEY idx_attendance_employee_date (employee_id, attendance_date),
  CONSTRAINT fk_attendance_employee FOREIGN KEY (employee_id)
    REFERENCES employees(employee_id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- Lap. Log Absen: simpan setiap hasil scan sebagai baris terpisah.
-- Satu tanggal dapat memiliki lebih dari satu scan masuk/keluar.
CREATE TABLE attendance_punches (
  punch_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  employee_id BIGINT UNSIGNED NOT NULL,
  punch_datetime DATETIME NOT NULL,
  punch_type ENUM('IN','OUT','UNKNOWN') NOT NULL DEFAULT 'UNKNOWN',
  timezone_group TINYINT UNSIGNED NULL COMMENT '1 atau 2 sesuai kelompok timezone sumber',
  source_value VARCHAR(100) NULL COMMENT 'Nilai mentah dari sel Excel untuk keperluan audit/import',
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_punch_employee_datetime (employee_id, punch_datetime),
  KEY idx_punch_datetime (punch_datetime),
  CONSTRAINT chk_punch_timezone CHECK (timezone_group IS NULL OR timezone_group IN (1,2)),
  CONSTRAINT fk_punch_employee FOREIGN KEY (employee_id)
    REFERENCES employees(employee_id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- Stat. Absen: ringkasan per karyawan untuk satu periode laporan.
CREATE TABLE attendance_period_summaries (
  summary_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  period_id BIGINT UNSIGNED NOT NULL,
  employee_id BIGINT UNSIGNED NOT NULL,
  normal_work_minutes INT UNSIGNED NOT NULL DEFAULT 0,
  actual_work_minutes INT UNSIGNED NOT NULL DEFAULT 0,
  late_count INT UNSIGNED NOT NULL DEFAULT 0,
  late_minutes INT UNSIGNED NOT NULL DEFAULT 0,
  early_leave_count INT UNSIGNED NOT NULL DEFAULT 0,
  early_leave_minutes INT UNSIGNED NOT NULL DEFAULT 0,
  overtime_workday_minutes INT UNSIGNED NOT NULL DEFAULT 0,
  overtime_holiday_minutes INT UNSIGNED NOT NULL DEFAULT 0,
  attendance_days DECIMAL(6,2) NULL COMMENT 'Nilai Hari Absen dari sumber, contoh 23/15 disimpan sebagai teks di source_attendance_days',
  source_attendance_days VARCHAR(20) NULL COMMENT 'Nilai asli kolom Hari Absen, misalnya 23/15',
  outside_days DECIMAL(6,2) NOT NULL DEFAULT 0,
  absence_days DECIMAL(6,2) NOT NULL DEFAULT 0,
  afl_days DECIMAL(6,2) NOT NULL DEFAULT 0,
  pay_addition_label VARCHAR(150) NULL,
  pay_overtime_amount DECIMAL(14,2) NULL,
  pay_subsidy_amount DECIMAL(14,2) NULL,
  pay_late_leave_deduction DECIMAL(14,2) NULL,
  pay_afl_amount DECIMAL(14,2) NULL,
  pay_deduction_amount DECIMAL(14,2) NULL,
  actual_pay_amount DECIMAL(14,2) NULL,
  notes TEXT NULL,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_summary_period_employee (period_id, employee_id),
  KEY idx_summary_employee (employee_id),
  CONSTRAINT fk_summary_period FOREIGN KEY (period_id)
    REFERENCES attendance_periods(period_id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_summary_employee FOREIGN KEY (employee_id)
    REFERENCES employees(employee_id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO shifts (shift_code, shift_name, start_time, end_time, is_day_off, description)
VALUES
  ('REG', 'Reguler', '08:00:00', '16:00:00', FALSE, 'Jam dapat disesuaikan dengan kebijakan tempat kerja'),
  ('PAGI', 'Pagi', '07:00:00', '14:00:00', FALSE, 'Jam dapat disesuaikan dengan kebijakan tempat kerja'),
  ('SIANG', 'Siang', '14:00:00', '21:00:00', FALSE, 'Jam dapat disesuaikan dengan kebijakan tempat kerja'),
  ('MALAM', 'Malam', '21:00:00', '07:00:00', FALSE, 'Jam selesai pada hari berikutnya; jam dapat disesuaikan'),
  ('OFF', 'Libur', NULL, NULL, TRUE, 'Tidak dijadwalkan masuk')
ON DUPLICATE KEY UPDATE shift_name = VALUES(shift_name);

-- Contoh data periode dari file yang diberikan.
INSERT INTO attendance_periods (period_name, start_date, end_date)
VALUES ('Absensi 26 Oktober - 25 November 2026', '2026-10-26', '2026-11-25')
ON DUPLICATE KEY UPDATE period_name = VALUES(period_name);

-- Catatan implementasi:
-- 1. Isi departments dan employees terlebih dahulu dari kolom Departemen, ID, Nama.
-- 2. Isi shifts dan employee_schedules dari sheet Jadwal Info.
-- 3. Impor Exception Stat. ke attendance_daily (abaikan baris header bertingkat).
-- 4. Uraikan setiap waktu scan pada Lap. Log Absen menjadi attendance_punches.
--    Jangan menganggap string waktu berulang pada sel sebagai scan berbeda sebelum
--    memvalidasi format ekspor mesin; simpan nilai mentah pada source_value.
-- 5. Impor Stat. Absen ke attendance_period_summaries. Durasi jam:menit dikonversi
--    menjadi total menit. Nilai Hari Absen seperti "23/15" dipertahankan di
--    source_attendance_days karena formatnya bukan angka hari tunggal.
