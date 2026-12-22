-- DATA FIKTIF. Hanya untuk database uji terpisah, bukan database sekolah.
INSERT INTO students (nipd, nama, kelas, jurusan, angkatan) VALUES
('DEMO001', 'Siswa Contoh A', 'XII RPL 1', 'Rekayasa Perangkat Lunak', '2024'),
('DEMO002', 'Siswa Contoh B', 'XI TKJ 1', 'Teknik Komputer Jaringan', '2025'),
('DEMO003', 'Siswa Contoh C', 'X RPL 2', 'Rekayasa Perangkat Lunak', '2026');
INSERT INTO visits (type, nipd, nama, kelas, jurusan, activity, visit_date, visit_time)
SELECT 'student', nipd, nama, kelas, jurusan, 'membaca', CURDATE(), '08:00:00' FROM students WHERE nipd LIKE 'DEMO%';
INSERT INTO visits (type, nama, alamat, instansi, activity, visit_date, visit_time)
VALUES ('guest', 'Tamu Contoh', 'Asal Sekolah Contoh', 'Instansi Contoh', 'berkunjung', CURDATE(), '09:00:00');
