# Sistem Kunjungan Perpustakaan

Sistem kunjungan perpustakaan berbasis web dengan PHP dan MySQL yang memungkinkan pencatatan kunjungan siswa dan tamu dengan fitur lengkap.

## 🚀 Fitur Utama

### Untuk Pengunjung
- **Input NIPD Siswa**: Siswa cukup memasukkan NIPD dan memilih aktivitas (membaca/meminjam)
- **Form Tamu**: Pengunjung umum mengisi nama, alamat, dan instansi
- **Sambutan Suara**: Text-to-speech "Selamat datang" dengan nama pengunjung
- **Tampilan Welcome**: Menampilkan nama dan detail selama 3 detik
- **Auto Reset**: Form otomatis reset setelah sambutan untuk pengunjung berikutnya

### Untuk Admin
- **Dashboard Lengkap**: Statistik kunjungan harian, bulanan, dan total
- **Manajemen Data Siswa**: CRUD data siswa dengan pencarian dan filter
- **Data Kunjungan**: Lihat, filter, dan hapus data kunjungan dengan pagination
- **Import Data**: Import data siswa dari file CSV tanpa batas maksimum
- **Laporan Visual**: Grafik kunjungan per minggu, bulan, dan tahun
- **Export Data**: Export ke CSV/Excel dengan berbagai filter periode
- **Login Sederhana**: Username: admin, Password: admin123

## 📋 Persyaratan Sistem

- PHP 7.4 atau lebih tinggi
- MySQL 5.7 atau lebih tinggi
- Web server (Apache/Nginx)
- Browser modern dengan dukungan JavaScript

## 🛠️ Instalasi

1. **Download dan Extract**
   ```bash
   # Extract file ke folder web server (htdocs/www)
   ```

2. **Setup Database**
   ```bash
   # Import database.sql ke MySQL
   mysql -u root -p < database.sql
   ```

3. **Konfigurasi Database**
   ```php
   // Edit config.php sesuai setting database Anda
   $host = 'localhost';
   $dbname = 'library_visitor_system';
   $username = 'root';
   $password = '';
   ```

4. **Set Permissions**
   ```bash
   # Pastikan folder dapat diakses web server
   chmod -R 755 /path/to/project
   ```

5. **Akses Aplikasi**
   ```
   http://localhost/nama-folder-project/
   ```

## 📁 Struktur Folder

```
library-system/
├── admin/                  # Panel admin
│   ├── dashboard.php      # Dashboard utama
│   ├── students.php       # Manajemen data siswa
│   ├── visits.php         # Data kunjungan
│   ├── reports.php        # Laporan dan grafik
│   ├── import.php         # Import data CSV
│   └── login.php          # Login admin
├── assets/                # File CSS dan JS
│   ├── style.css          # Stylesheet utama
│   └── script.js          # JavaScript functions
├── config.php             # Konfigurasi database
├── index.php              # Halaman utama kunjungan
├── process_visit.php      # Proses data kunjungan
├── export.php             # Export data ke CSV
├── database.sql           # Struktur database
└── README.md              # Dokumentasi
```

## 🎯 Cara Penggunaan

### Untuk Pengunjung
1. Buka halaman utama sistem
2. **Siswa**: Pilih tab "Siswa", masukkan NIPD, pilih aktivitas, klik "Masuk Perpustakaan"
3. **Tamu**: Pilih tab "Tamu", isi nama dan alamat, klik "Masuk Perpustakaan"
4. Sistem akan menampilkan sambutan dengan suara selama 3 detik
5. Form otomatis reset untuk pengunjung berikutnya

### Untuk Admin
1. Klik "Login Admin" di halaman utama
2. Login dengan username: `admin`, password: `admin123`
3. **Dashboard**: Lihat statistik kunjungan
4. **Data Siswa**: Kelola data siswa, tambah/edit/hapus
5. **Import Data**: Upload file CSV untuk import data siswa
6. **Data Kunjungan**: Lihat dan filter data kunjungan
7. **Laporan**: Lihat grafik dan export data

## 📊 Format Import CSV

File CSV harus memiliki kolom dalam urutan:
```csv
NIPD,Nama,Kelas,Jurusan,Angkatan
2024001,Ahmad Rizki,XII RPL 1,Rekayasa Perangkat Lunak,2024
2024002,Siti Nurhaliza,XII TKJ 1,Teknik Komputer Jaringan,2024
```

**Catatan Import:**
- Tidak ada batas maksimum data
- Data dengan NIPD sama akan diupdate otomatis
- File dapat ditumpuk untuk update data
- Gunakan encoding UTF-8

## 🔧 Kustomisasi

### Mengubah Login Admin
Edit file `admin/login.php`:
```php
if ($username === 'admin' && $password === 'password_baru') {
    // Login berhasil
}
```

### Mengubah Pesan Sambutan
Edit file `assets/script.js`:
```javascript
const utterance = new SpeechSynthesisUtterance(`Selamat datang ${nama}`);
```

### Mengubah Durasi Sambutan
Edit file `assets/script.js`:
```javascript
setTimeout(() => {
    // Ubah 3000 (3 detik) sesuai kebutuhan
}, 3000);
```

## 📈 Fitur Laporan

- **Grafik Mingguan**: Kunjungan 7 hari terakhir
- **Grafik Bulanan**: Kunjungan 12 bulan terakhir  
- **Grafik Tahunan**: Kunjungan 5 tahun terakhir
- **Statistik Aktivitas**: Pie chart membaca vs meminjam vs berkunjung
- **Top 10 Kelas**: Kelas paling aktif berkunjung
- **Top 10 Jurusan**: Jurusan paling aktif berkunjung
- **Export Fleksibel**: Export berdasarkan periode dan filter

## 🛡️ Keamanan

- Input sanitization untuk mencegah XSS
- Prepared statements untuk mencegah SQL injection
- Session management untuk admin
- CSRF protection pada form

## 🐛 Troubleshooting

### Database Connection Error
```php
// Periksa config.php
$host = 'localhost';     // Sesuaikan dengan server database
$dbname = 'library_visitor_system';
$username = 'root';      // Username database
$password = '';          // Password database
```

### Import CSV Gagal
- Pastikan file menggunakan encoding UTF-8
- Periksa format kolom sesuai template
- Pastikan tidak ada karakter khusus di NIPD

### Suara Tidak Keluar
- Pastikan browser mendukung Web Speech API
- Periksa pengaturan suara di browser
- Test di browser Chrome/Firefox terbaru

## 📞 Support

Jika mengalami masalah atau butuh bantuan:
1. Periksa log error di browser (F12 → Console)
2. Periksa log error PHP di server
3. Pastikan semua file ter-upload dengan benar
4. Periksa permission folder dan file

## 📝 Changelog

### Version 1.0
- ✅ Sistem kunjungan siswa dan tamu
- ✅ Import data CSV tanpa batas
- ✅ Sambutan suara dan visual
- ✅ Panel admin lengkap
- ✅ Laporan dan grafik
- ✅ Export data fleksibel
- ✅ Responsive design

## 📄 Lisensi

Sistem ini dibuat untuk keperluan pendidikan dan dapat digunakan secara bebas dengan menyertakan credit kepada pembuat.

---

**Dibuat dengan ❤️ untuk kemajuan perpustakaan Indonesia**