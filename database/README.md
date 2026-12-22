# Database

- Instalasi baru: impor `schema.sql`, kemudian `002_security.sql`.
- Instalasi lama: **backup dahulu**, lalu impor hanya `002_security.sql`. Jangan mengimpor ulang skema atau data contoh pada database sekolah.
- Buat/ganti akun admin dengan `scripts/create-admin.php`. Akun plaintext lama tidak diterima login. Hapus akun default lama yang tidak diperlukan setelah admin baru dapat login.
- `sample.sql` hanya untuk database uji/screenshot, bukan data sekolah.
- Aplikasi memakai MySQL 8 atau MariaDB 10.11+, bukan PostgreSQL/Supabase.
