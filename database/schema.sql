-- Database: library_visitor_system
-- Sistem Kunjungan Perpustakaan

CREATE DATABASE IF NOT EXISTS library_visitor_system;
USE library_visitor_system;

-- Tabel admin
CREATE TABLE IF NOT EXISTS admin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL COMMENT 'password_hash PHP; tidak boleh plaintext',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Buat akun melalui scripts/create-admin.php; tidak ada kredensial default.

-- Tabel siswa
CREATE TABLE IF NOT EXISTS students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nipd VARCHAR(20) NOT NULL UNIQUE,
    nama VARCHAR(100) NOT NULL,
    kelas VARCHAR(20) NOT NULL,
    jurusan VARCHAR(50) NOT NULL,
    angkatan VARCHAR(10),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Tabel kunjungan
CREATE TABLE IF NOT EXISTS visits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type ENUM('student', 'guest') NOT NULL,
    nipd VARCHAR(20) NULL,
    nama VARCHAR(100) NOT NULL,
    kelas VARCHAR(20) NULL,
    jurusan VARCHAR(50) NULL,
    alamat VARCHAR(200) NULL,
    instansi VARCHAR(100) NULL,
    activity ENUM('membaca', 'meminjam', 'berkunjung') NOT NULL,
    visit_date DATE NOT NULL,
    visit_time TIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Index untuk performa
CREATE INDEX idx_nipd ON students(nipd);
CREATE INDEX idx_visit_date ON visits(visit_date);
CREATE INDEX idx_visit_type ON visits(type);

-- Tidak memasukkan data siswa pada instalasi produksi.
