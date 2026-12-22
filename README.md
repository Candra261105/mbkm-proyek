# Perpustakaan SMK Yapensu Sungailiat

Aplikasi **PHP/MySQL** untuk mencatat kunjungan siswa dan tamu, mengelola data siswa, serta membuat laporan perpustakaan **SMK Yapensu Sungailiat**. Identitas sekolah dipadukan dengan arah editorial yang terinspirasi Oodi Helsinki: warna hijau–kertas, tipografi serif, foto tempat nyata, serta formulir kunjungan yang langsung dapat digunakan.

![Formulir kunjungan siswa](docs/images/01-form-siswa.png)

*Siswa memasukkan NIPD dan memilih aktivitas membaca atau meminjam. Gambar berasal dari aplikasi yang dijalankan dan diuji, bukan mockup.*

> Seluruh data siswa, tamu, akun admin, dan angka statistik pada screenshot adalah **data fiktif** dari database uji lokal. Logo dan foto gedung diambil dari [situs SMK Yapensu Sungailiat](https://smkyapensu.sch.id/), bukan hasil generasi AI. Foto menunjukkan **gedung sekolah**, bukan ruang perpustakaan.

## Identitas dan arah tampilan

- **Sekolah:** SMK Yapensu Sungailiat; nama registri SMKS YAPENSU SUNGAILIAT, NPSN **10900225**, naungan Yayasan Pendidikan Sungailiat.
- **Logo:** lambang asli yang dipublikasikan pada situs sekolah, tidak digambar ulang atau diubah warnanya.
- **Inspirasi:** [Oodi Helsinki](https://oodihelsinki.fi/en/) sebagai arah editorial dan hierarki informasi, bukan salinan merek atau kode.
- **Pengunjung:** formulir siswa/tamu di sebelah pengantar pada desktop; pada ponsel, formulir didahulukan sebelum foto agar pencatatan tidak terhalang gambar besar.
- **Petugas:** tema yang senada, tabel tanpa bayangan berlebihan, navigasi aktif jelas, serta statistik yang tidak memenuhi seluruh layar.
- **Interaksi:** tab mendukung keyboard, status memproses, pesan gagal tanpa menghapus isian, dan penghormatan pada pengaturan reduced motion.
- **Aset lokal:** tidak memerlukan Google Fonts, CDN foto, atau layanan eksternal saat digunakan.

Sumber identitas, URL aset, dan catatan hak pemilik terdapat di [`project/assets/brand/SOURCES.md`](project/assets/brand/SOURCES.md). Aset publik tidak otomatis berlisensi bebas; pastikan persetujuan sekolah sebelum publikasi operasional. Jam buka dan foto ruang perpustakaan tidak dicantumkan karena belum ada sumber terverifikasi.

## Fitur dan cara penggunaan

| Pengguna | Alur |
|---|---|
| Siswa | Pilih tab Siswa → isi NIPD yang terdaftar → pilih Membaca/Meminjam → Masuk Perpustakaan. |
| Tamu | Pilih tab Tamu → isi nama dan asal/alamat → instansi opsional → Masuk Perpustakaan. Alamat tidak ditampilkan kembali pada layar sambutan. |
| Petugas | Login admin → kelola siswa, lihat kunjungan, impor CSV, buka grafik, atau ekspor CSV sesuai filter. |

Kunjungan yang berhasil mendapat sambutan selama tiga detik, kemudian formulir direset untuk pengguna berikutnya. Sambutan suara bergantung pada dukungan dan izin audio browser. Permintaan identik dari sesi yang sama dibatasi selama 30 detik untuk mencegah pencatatan ganda.

### Form tamu dan sambutan

| Tamu | Kunjungan berhasil |
|---|---|
| ![Form tamu](docs/images/02-form-tamu.png) | ![Sambutan setelah pencatatan berhasil](docs/images/03-sambutan.png) |
| Nama dan asal/alamat wajib; instansi opsional. | Nama ditampilkan setelah server berhasil menyimpan kunjungan. |

### Login dan dashboard admin

| Login | Dashboard |
|---|---|
| ![Login admin tanpa password bawaan](docs/images/04-login-admin.png) | ![Dashboard admin](docs/images/05-dashboard.png) |
| Tidak ada username/password bawaan yang terisi. Akun dibuat melalui CLI. | Statistik hari ini, bulan ini, jumlah siswa, total kunjungan, dan daftar kunjungan terbaru. |

### Pengelolaan data

| Data siswa | Data kunjungan |
|---|---|
| ![Daftar siswa](docs/images/06-data-siswa.png) | ![Daftar kunjungan](docs/images/07-kunjungan.png) |
| Tambah, edit, hapus, pencarian, filter kelas/jurusan, dan pagination 20 siswa per halaman. | Filter tanggal, jenis pengunjung, aktivitas, dan kata kunci. Ekspor mengikuti filter yang sama. |

### Laporan dan impor

| Laporan | Impor CSV |
|---|---|
| ![Grafik laporan kunjungan](docs/images/08-laporan.png) | ![Halaman impor siswa](docs/images/09-impor.png) |
| Grafik 7 hari, 12 bulan, 5 tahun; komposisi aktivitas/pengunjung dan kelas/jurusan teraktif. Angka contoh bukan klaim penggunaan sekolah. | Validasi header, pratinjau maksimal 20 baris, impor/update berdasarkan NIPD, dan ringkasan baris gagal. |

<details>
<summary>Tampilan pada layar ponsel</summary>

<img src="docs/images/10-mobile.png" alt="Form siswa pada viewport ponsel 390 piksel" width="300">

Screenshot viewport 390 × 844. Layout juga diuji pada lebar 320, 768, dan 1024 piksel tanpa overflow horizontal pada halaman pengunjung.
</details>

## Teknologi dan kebutuhan

- PHP **8.3+**, ekstensi PDO MySQL, session, dan akses folder session yang dapat ditulis oleh proses PHP.
- MySQL **8+** atau MariaDB **10.11+**.
- Apache/Nginx + PHP-FPM untuk produksi; server bawaan PHP hanya untuk pengembangan lokal.
- Chart.js **4.5.0** disimpan lokal agar grafik tidak bergantung pada CDN. [Lisensi pihak ketiga](project/assets/CHART-LICENSE.md).
- Python 3 untuk tes integrasi; Playwright Python/Chromium hanya untuk tes browser dan pembuatan screenshot.

Tidak membutuhkan Node/npm untuk menjalankan aplikasi. Starter React/Vite yang belum dipakai telah dikeluarkan.

## Instalasi baru — Linux

Jalankan dari root repositori:

```bash
git clone https://github.com/Candra261105/mbkm-proyek.git
cd mbkm-proyek
mysql -u root -p < database/schema.sql
mysql -u root -p library_visitor_system < database/002_security.sql
```

Buat pengguna database khusus untuk aplikasi melalui akun administrator MySQL. Berikan hanya `SELECT`, `INSERT`, `UPDATE`, dan `DELETE` pada database aplikasi. Jangan gunakan akun `root` untuk deployment.

Set konfigurasi pada proses PHP:

```bash
export DB_DSN='mysql:host=127.0.0.1;dbname=library_visitor_system;charset=utf8mb4'
export DB_USER='library_app'
read -rsp 'Password database: ' DB_PASSWORD; echo
export DB_PASSWORD
export APP_HTTPS=0
export APP_KIOSK_ALLOWED_IPS='127.0.0.1,::1'
```

Lihat [`.env.example`](.env.example). **File `.env` tidak dimuat otomatis**; gunakan environment shell, PHP-FPM, atau konfigurasi hosting. Jangan commit password.

### Membuat admin

```bash
read -rsp 'Password admin baru (12–72 karakter): ' ADMIN_PASSWORD; echo
export ADMIN_PASSWORD
php scripts/create-admin.php petugas
unset ADMIN_PASSWORD
php -S 127.0.0.1:8000 -t project
```

Buka **http://127.0.0.1:8000/** dan login di **http://127.0.0.1:8000/admin/**. Menjalankan perintah akun dengan username yang sudah ada akan mengganti password akun tersebut. Tidak ada akun default.

**Produksi:** document root harus menunjuk ke `project/`, bukan root repo. Dengan demikian SQL, skrip CLI, tes, dan dokumentasi tidak ikut tersedia melalui HTTP. Aktifkan HTTPS dan `APP_HTTPS=1`; jangan set itu saat localhost HTTP karena cookie sesi tidak akan terkirim. Isi `APP_KIOSK_ALLOWED_IPS` dengan IP perangkat kiosk yang sebenarnya, dipisah koma; konfigurasi localhost di atas hanya untuk pengembangan.

## Upgrade instalasi lama

1. Backup kode dan database; uji pembaruan pada salinan database terlebih dahulu.
2. Impor **hanya** `database/002_security.sql`. Jangan impor ulang `schema.sql` atau `sample.sql` ke database sekolah.
3. Atur environment database dengan kredensial pengguna aplikasi dan allowlist IP kiosk. Jika memakai reverse proxy, terapkan juga pembatasan origin di proxy.
4. Buat/ganti password admin melalui `scripts/create-admin.php`. Password plaintext versi lama tidak diterima lagi. Setelah admin baru teruji, nonaktifkan/hapus akun lama yang tidak diperlukan.
5. Deploy kode baru dengan document root `project/`; pastikan folder session PHP berfungsi. Sesi admin versi lama akan diminta login ulang.
6. Tes login, kunjungan, impor, dan ekspor sebelum membuka kembali layanan.

Push GitHub **tidak otomatis mengubah server atau database sekolah**. Migrasi tetap harus dijalankan pada hosting yang digunakan.

## Impor dan ekspor CSV

Header wajib persis:

```csv
NIPD,Nama,Kelas,Jurusan,Angkatan
DEMO001,Siswa Contoh A,XII RPL 1,Rekayasa Perangkat Lunak,2024
```

- UTF-8, maksimum **2 MB / 5.000 baris** per file; batas PHP/hosting bisa lebih rendah.
- NIPD, nama, kelas, dan jurusan wajib. Angkatan boleh kosong.
- NIPD yang sudah ada diperbarui. Pratinjau belum menyimpan data; pilih ulang file yang sama untuk impor.
- Baris tidak valid dilewati dan dihitung; kegagalan tingkat file membatalkan transaksi.
- Ekspor berformat **CSV**, bukan XLSX. Excel/LibreOffice dapat membukanya. Nilai berpotensi formula diekspor sebagai teks.
- Seluruh ekspor dan template siswa hanya tersedia bagi admin yang login.

## Keamanan dan batasan

Lihat [laporan audit mendalam, bukti regresi, dan batas cakupan](SECURITY.md). Lulus tes tidak berarti bebas celah.

Perubahan pada versi ini:

- Autentikasi admin dari database menggunakan `password_hash()`/`password_verify()`.
- Regenerasi session ID saat login, timeout tidak aktif 30 menit, cookie HttpOnly/SameSite dan Secure pada HTTPS.
- Akses admin diverifikasi ulang terhadap database: reset password atau penghapusan akun mencabut sesi lama.
- Token CSRF untuk login, pencatatan, tambah/edit/hapus, impor, dan logout. Hapus/logout menggunakan POST, bukan GET.
- Prepared statements, validasi server, dan escaping sesuai konteks output. Nama siswa tidak lagi disisipkan ke JavaScript inline.
- Pembatasan login **10 percobaan per IP / 15 menit** dan pencatatan **60 permintaan per IP / menit**; tidak mempercayai `X-Forwarded-For`.
- Detail error tidak ditampilkan kepada pengguna. Aktivitas login, hapus, impor, ekspor, dan logout dicatat pada error log PHP.
- Ekspor tidak dapat diakses anonim; CSV di-stream, bukan dimuat sekaligus ke memori.
- Pencatatan dibatasi pada IP kiosk yang dikonfigurasi melalui `APP_KIOSK_ALLOWED_IPS`, default hanya localhost. `X-Forwarded-For` dari klien tidak dipercaya.
- ID data wajib valid; query/filter ditolak sebelum perubahan data. Impor dan ekspor CSV mempertahankan kutip/backslash sesuai format standar.

**Batasan yang tetap perlu pengaturan sekolah:**

- Sistem mempunyai satu peran admin; bukan sistem multi-sekolah/multi-tenant.
- NIPD bukan bukti identitas. Perangkat kiosk yang diizinkan tetap dapat dipakai untuk mencoba NIPD lain dan memalsukan kunjungan; perlu pengawasan fisik. Konfigurasikan IP kiosk dan batasi origin melalui firewall/reverse proxy. CSRF bukan pengganti kontrol jaringan.
- Di balik reverse proxy, IP yang terlihat PHP bisa merupakan IP proxy. Jangan mengizinkan proxy publik tanpa pembatasan request di proxy itu sendiri. Aplikasi tidak mendukung CIDR/wildcard pada allowlist.
- Beberapa kiosk di balik satu IP berbagi batas permintaan. Sesuaikan kapasitas secara terukur jika diperlukan.
- Tidak ada klaim “bebas celah”. CSP masih mengizinkan inline script/style untuk mempertahankan implementasi lama.
- Pemindaian lokal Gitleaks tidak menemukan pola rahasia pada working tree; Semgrep masih parsial pada bundle minified Chart.js, termasuk setelah timeout diperpanjang. Riwayat Git lama tetap memuat kredensial default lama—jangan gunakan kembali kredensial tersebut.

## Backup dan retensi data

Contoh backup oleh petugas berwenang, simpan di luar web root:

```bash
mysqldump -u petugas_backup -p --single-transaction library_visitor_system > /lokasi-aman/perpustakaan.sql
```

Batasi akses backup dan uji pemulihannya. Tentukan masa simpan berdasarkan kebijakan sekolah, bukan otomatis mengikuti angka contoh di bawah.

```bash
# Hanya menghitung kunjungan lebih tua dari 365 hari, belum menghapus:
php scripts/retention.php 365
# Setelah backup dan persetujuan kebijakan:
php scripts/retention.php 365 --confirm
```

Retensi hanya menghapus kunjungan lama, tidak menghapus master siswa. Tidak ada job penghapusan yang dijalankan otomatis.

## Pengujian

Pengujian lokal dilakukan dengan PHP 8.3, MariaDB 10.11, dan Chromium Playwright pada **database terpisah**:

- 10 pemeriksaan unit: keamanan sel CSV, penyimpanan teks, filter dan validasi tanggal/aktivitas.
- 11 tes integrasi HTTP: otorisasi halaman/ekspor, CRUD siswa, hapus kunjungan, CSRF, validasi kunjungan, duplikasi, privasi respons tamu, pratinjau/impor/update CSV, filter ekspor, logout, dan rate limit login.
- 12 tes regresi audit mendalam: pencabutan sesi, validasi ID/sebelum mutasi, data tidak ditemukan, ukuran/struktur unggahan, round-trip CSV, akses kiosk, dan pelestarian nilai `"0"`.
- Tes browser: logo/identitas sekolah, tab siswa/tamu dengan keyboard, penanganan gagal dan pelestarian isian, pencatatan dan sambutan/reset, login, halaman admin/grafik, viewport 320/390/768/1024 piksel, serta reduced motion. Menghasilkan 10 screenshot pada README ini.

```bash
php tests/unit.php
# Pada database uji baru: schema.sql, 002_security.sql, lalu sample.sql.
# Buat admin uji dan jalankan PHP di port 8765 sebelum perintah berikut:
export TEST_ADMIN_USER='admin_uji'
read -rsp 'Password admin uji: ' TEST_ADMIN_PASSWORD; echo
export TEST_ADMIN_PASSWORD
TEST_ALLOW_WRITES=1 python3 tests/integration.py
# Dengan environment database uji yang sama tersedia untuk PHP CLI:
TEST_ALLOW_WRITES=1 python3 tests/deep_integration.py
```

**Jangan menjalankan tes integrasi pada database sekolah.** Tes menambah/menghapus data contoh, mereset penghitung rate limit pada database uji, dan sengaja mengaktifkan pembatasan login. Gunakan database uji baru untuk setiap run. Workflow [PHP MySQL regression](.github/workflows/test.yml) menjalankan lint, unit, integrasi awal, dan regresi mendalam pada MySQL terpisah di GitHub Actions.

Untuk tes browser, pasang Playwright pada virtual environment pengujian, jalankan instalasi Chromium, lalu `python tests/browser.py` dengan environment admin uji. Jangan gunakan akun produksi untuk screenshot.

## Struktur repo

```text
project/                 Document root aplikasi PHP
  admin/                 Login, siswa, kunjungan, laporan, impor
  assets/                CSS, JavaScript, logo/foto sekolah beserta sumbernya, Chart.js lokal
  includes/              Session, autentikasi, CSRF, validasi, navigasi bersama
  config.php             Koneksi PDO dari environment
  process_visit.php      Pencatatan siswa/tamu
  export.php             Ekspor CSV khusus admin
database/                Skema, migrasi keamanan, data contoh terpisah
scripts/                 CLI pembuatan admin dan retensi
tests/                   Unit, integrasi HTTP, tes browser/screenshot
docs/images/             Screenshot pengujian dengan data fiktif
.github/workflows/       Pengujian otomatis
```

Repo tidak menyertakan runtime PHP/MySQL, cache browser, virtual environment, dump database, atau password pengujian. Aplikasi PHP/MySQL ini **tidak dapat dijalankan langsung di GitHub Pages**.
