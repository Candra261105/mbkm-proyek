# Audit keamanan dan regresi

## Kesimpulan

Perbaikan telah diuji pada **database dummy lokal**, bukan hosting atau database sekolah.
Status ini **bukan jaminan bebas celah atau bebas bug**. Kesiapan produksi tetap bergantung pada konfigurasi server, akses kiosk, HTTPS, hak database, dan backup.

Audit meliputi 19 file PHP aplikasi/CLI/tes, JavaScript aplikasi, autentikasi/sesi, CSV, query/filter, dan akses pencatatan. Tampilan tidak didesain ulang pada audit ini.

## Temuan yang direproduksi dan diperbaiki

Seluruh kasus di bawah mempunyai assertion yang gagal pada versi sebelum perbaikan dan lulus setelahnya. Tes berada di `tests/deep_integration.py`.

| Temuan | Bukti sebelum perbaikan | Perbaikan |
|---|---|---|
| Reset password tidak mencabut sesi lama | Sesi lama masih berhasil mengunduh CSV | Hash versi password di sesi dibandingkan dengan akun database pada setiap akses admin |
| Akun admin yang dihapus masih mempunyai akses | Dashboard masih dapat dibuka dengan sesi lama | Akun yang tidak lagi ditemukan ditolak dan sesi dibersihkan |
| ID hapus yang rusak diterima sebagai ID angka | ID dengan akhiran nonangka mendapat HTTP 200 | ID wajib integer positif utuh; array, akhiran, nol, dan nilai di luar batas ditolak |
| Validasi query terjadi setelah penghapusan | Respons 422 tetapi baris siswa sudah terhapus | Validasi filter dilakukan sebelum perubahan data |
| Edit ID tidak ditemukan membuka formulir tambah | HTTP 200 dengan formulir tambah | Respons 404, bukan mengalihkan maksud pengguna menjadi tambah data |
| Update baris tidak ditemukan dilaporkan berhasil | HTTP 200 walaupun baris tidak ada | Keberadaan siswa diperiksa sebelum update |
| Bentuk unggahan array tidak ditolak secara konsisten | HTTP 200 untuk struktur file yang tidak didukung | Hanya satu unggahan asli yang lengkap diterima; bentuk tidak valid mendapat 422 |
| Request impor terlalu besar gagal tanpa penjelasan ukuran | HTTP 200 untuk request 3 MB tanpa file | Pemeriksaan ukuran request sebelum CSRF/pemrosesan file; respons 413 |
| CSV valid dengan backslash sebelum kutip salah dibaca | Baris valid ditandai tidak valid | Mode CSV tanpa proprietary backslash escaping |
| Ekspor CSV mengubah teks berkutip/backslash | Nilai berubah saat dibaca ulang dengan parser CSV standar | Ekspor/template menggunakan aturan CSV yang sama dengan impor |
| Pencatatan tidak mempunyai kebijakan kiosk di aplikasi | Request dari IP yang sengaja tidak diizinkan tetap berhasil dan mengembalikan identitas siswa | Allowlist `APP_KIOSK_ALLOWED_IPS`, diperiksa sebelum pencarian siswa; spoof `X-Forwarded-For` tidak dipercaya |
| Teks `"0"` berubah menjadi NULL | Kelas/jurusan `"0"` kosong dalam ekspor kunjungan | Hanya string kosong yang diubah menjadi NULL, bukan semua nilai falsy |

Tidak semua temuan merupakan kerentanan dengan tingkat keparahan tinggi. Beberapa adalah kesalahan integritas data atau penanganan input. Jangan menyebutnya sebagai “12 celah kritis”.

## Kebijakan akses

| Operasi | Kebijakan |
|---|---|
| Melihat halaman kunjungan | Publik; tidak menampilkan daftar/identitas siswa dari database |
| Mencatat siswa/tamu | POST + CSRF + IP kiosk yang diizinkan + rate limit |
| Melihat siswa, kunjungan, laporan, impor, template, ekspor | Admin aktif dengan sesi yang masih cocok dengan akun database |
| Tambah/edit/hapus/impor | Admin + POST + CSRF; ID/filter divalidasi sebelum mutasi |
| Logout | POST + CSRF, sesi server dihancurkan |
| Membuat admin/retensi | CLI, berada di luar document root |

Aplikasi saat ini mempunyai **satu peran admin**; semua admin dipercaya mengelola seluruh data sekolah yang sama. Ini bukan isolasi multi-tenant. Jangan memakai satu database ini untuk beberapa sekolah tanpa desain otorisasi tambahan.

## Konfigurasi yang wajib sebelum produksi

1. Document root hanya `project/`; SQL, tes, skrip, dan environment tidak boleh dilayani web.
2. Gunakan HTTPS dan `APP_HTTPS=1`, pengguna database khusus, password kuat, dan folder session yang terlindungi.
3. Konfigurasikan `APP_KIOSK_ALLOWED_IPS` dengan IP kiosk yang benar. Default hanya `127.0.0.1,::1`. Tidak mendukung wildcard atau CIDR.
4. **Reverse proxy:** jangan menganggap allowlist IP pengganti autentikasi atau firewall. Jika semua request diteruskan lewat proxy ber-IP yang diizinkan (termasuk localhost), pembatasan origin harus dilakukan di proxy/firewall. Aplikasi sengaja tidak mempercayai header forwarding dari klien.
5. NIPD adalah pengenal, bukan bukti identitas siswa. Kiosk yang diizinkan tetap memerlukan pengawasan fisik. Sistem ini belum memverifikasi kartu/PIN siswa.
6. Ganti password admin lama melalui CLI; sesi lama ditolak setelah reset. Kredensial default versi awal masih terdapat di riwayat Git dan tidak boleh digunakan kembali.
7. Terapkan batas request, rate limit di edge, backup terproteksi, retensi, dan uji pemulihan sesuai kebijakan sekolah.
8. Hosting dengan batas unggah PHP di bawah 2 MB perlu disesuaikan; batas aplikasi tidak dapat menaikkan batas hosting.

Push ke GitHub tidak menjalankan migrasi atau mengubah hosting sekolah.

## Cakupan verifikasi

- **10 pemeriksaan unit** untuk filter dan CSV.
- **11 tes integrasi awal**: akses anonim, CSRF, CRUD, impor, filter ekspor, logout, rate limit, dan privasi respons.
- **12 tes regresi audit mendalam**: tabel temuan di atas.
- **Tes browser nyata**: siswa/tamu, keyboard, formulir gagal/tidak hilang, sambutan/reset, login, halaman admin/grafik, responsivitas, dan reduced motion.
- Lint PHP untuk seluruh sumber dan tes PHP; pemeriksaan sintaks JavaScript.
- Gitleaks dan aturan cepat lokal: tidak ada temuan pada working tree dalam cakupan cek.
- Semgrep dengan aturan lokal dan timeout 60 detik: tidak ada temuan yang dilaporkan, tetapi parsing bundle minified Chart.js **masih parsial**. Hasil ini bukan PASS menyeluruh.
- Bug Hunter untuk sumber JS/Python aplikasi/tes: diperiksa terpisah dari vendor. Petunjuk `no-self-assign` di bundle Chart.js belum menjadi bug perilaku yang terkonfirmasi; vendor tidak diubah untuk membungkam pemindai.
- OSV untuk `chart.js` versi `4.5.0`, pada 22 Desember 2026: respons tidak memuat advisory. Ini tidak membuktikan ketiadaan kerentanan yang belum dilaporkan.

**Belum diaudit:** konfigurasi server produksi, TLS aktual, permission file/session di hosting, firewall/proxy, seluruh riwayat Git, pentest produksi, beban serentak, serta seluruh perilaku internal library pihak ketiga. Adapter Bug Hunter tidak memeriksa PHP/SQL secara semantik; PHP diperiksa lewat review dan tes native. Aturan keamanan otomatis untuk CSS belum tersedia.

## Menjalankan tes audit

Gunakan database uji yang sudah berisi skema, migrasi keamanan, data contoh, serta admin uji. Jalankan server pengujian di port 8765 dengan environment database yang sama.

```bash
php tests/unit.php
TEST_ALLOW_WRITES=1 python3 tests/integration.py
TEST_ALLOW_WRITES=1 python3 tests/deep_integration.py
```

Tes integrasi awal memerlukan `TEST_ADMIN_USER`/`TEST_ADMIN_PASSWORD`. Tes mendalam memerlukan PHP CLI dengan PDO MySQL dan environment `DB_DSN`, `DB_USER`, `DB_PASSWORD`; `PHP_BINARY` boleh diatur bila nama executable PHP berbeda. Fixture hanya menerima operasi terhadap data dummy berawalan `DEEP`, kecuali pembersihan rate limit pada database uji.

**Jangan jalankan pada database sekolah.** Fixture menulis/menghapus data uji dan mereset penghitung rate limit. Hapus salinan pengujian yang tidak lagi diperlukan dengan prosedur operator, bukan dengan skrip yang menargetkan database produksi.
