-- Database: library_visitor_system
-- Sistem Kunjungan Perpustakaan

CREATE DATABASE IF NOT EXISTS library_visitor_system;
USE library_visitor_system;

-- Tabel admin
CREATE TABLE IF NOT EXISTS admin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert admin default (password: admin123)
INSERT INTO admin (username, password) VALUES ('admin', 'admin123') 
ON DUPLICATE KEY UPDATE password = 'admin123';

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

-- Sample data siswa
INSERT INTO students (nipd, nama, kelas, jurusan, angkatan) VALUES
('2024001', 'Ahmad Rizki Pratama', 'XII RPL 1', 'Rekayasa Perangkat Lunak', '2024'),
('2024002', 'Siti Nurhaliza', 'XII TKJ 1', 'Teknik Komputer Jaringan', '2024'),
('2024003', 'Budi Santoso', 'XI RPL 2', 'Rekayasa Perangkat Lunak', '2023'),
('2024004', 'Dewi Sartika', 'XI TKJ 2', 'Teknik Komputer Jaringan', '2023'),
('2024005', 'Muhammad Fadli', 'X RPL 1', 'Rekayasa Perangkat Lunak', '2022')
ON DUPLICATE KEY UPDATE 
nama = VALUES(nama), 
kelas = VALUES(kelas), 
jurusan = VALUES(jurusan), 
angkatan = VALUES(angkatan);