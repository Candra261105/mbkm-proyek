<?php require_once __DIR__ . '/includes/bootstrap.php'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#163f32">
    <meta name="description" content="Pencatatan kunjungan perpustakaan SMK Yapensu Sungailiat. Masuk sebagai siswa atau tamu.">
    <title>Perpustakaan — SMK Yapensu Sungailiat</title>
    <link rel="icon" href="assets/brand/logo-yapensu.jpg">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="public-page">
    <a class="skip-link" href="#kunjungan">Langsung ke formulir kunjungan</a>
    <header class="site-header">
        <a class="school-brand" href="./" aria-label="Perpustakaan SMK Yapensu Sungailiat — beranda">
            <img src="assets/brand/logo-yapensu.jpg" alt="Lambang SMK Yapensu Sungailiat" width="48" height="64">
            <span><span class="brand-eyebrow">Yayasan Pendidikan Sungailiat</span><strong>SMK YAPENSU</strong><span>Sungailiat, Bangka</span></span>
        </a>
        <nav class="site-nav" aria-label="Navigasi perpustakaan">
            <a href="#kunjungan" aria-current="page">Buku kunjungan</a>
            <a href="#tentang">Tentang</a>
            <a href="admin/" class="staff-link">Untuk petugas <span aria-hidden="true">↗</span></a>
        </nav>
    </header>
    <main class="arrival-layout">
        <section class="library-story" aria-labelledby="library-title">
            <p class="eyebrow"><span class="small-rule" aria-hidden="true"></span> Perpustakaan sekolah</p>
            <h1 id="library-title">Ruang baca,<br>ruang bersama.</h1>
            <p class="story-intro">Selamat datang di perpustakaan SMK Yapensu Sungailiat. Catat kunjunganmu, lalu nikmati waktu untuk membaca dan belajar.</p>
            <figure class="school-photo">
                <img src="assets/brand/gedung-yapensu.jpg" alt="Tampak depan gedung SMK Yapensu Sungailiat" width="547" height="365" fetchpriority="high">
                <figcaption><span>SMK Yapensu Sungailiat</span><span>Dokumentasi sekolah</span></figcaption>
            </figure>
            <p class="location-note">Jl. Jenderal Ahmad Yani · Sungailiat, Bangka</p>
        </section>

        <section class="arrival-panel" id="kunjungan" aria-labelledby="arrival-title">
            <div class="panel-heading"><span class="eyebrow">Buku kunjungan</span><span class="panel-number" aria-hidden="true">01 / MASUK</span></div>
            <h2 id="arrival-title">Hari ini, kamu<br>datang untuk apa?</h2>
            <p class="panel-description">Pilih jenis pengunjung, lalu lengkapi isian berikut.</p>
            <div class="tabs" role="tablist" aria-label="Jenis pengunjung">
                <button type="button" id="student-choice" role="tab" aria-selected="true" aria-controls="student-tab" class="tab active" onclick="switchTab('student')">Siswa</button>
                <button type="button" id="guest-choice" role="tab" aria-selected="false" aria-controls="guest-tab" tabindex="-1" class="tab" onclick="switchTab('guest')">Tamu</button>
            </div>
            <div id="formFeedback" class="form-feedback" role="alert" hidden></div>
            <div id="student-tab" class="tab-content active" role="tabpanel" aria-labelledby="student-choice">
                <form id="studentForm" onsubmit="submitStudentForm(event)">
                    <?= csrf_field() ?>
                    <div class="form-group">
                        <label for="nipd">Nomor Induk Peserta Didik <span class="label-note">NIPD</span></label>
                        <input type="text" id="nipd" name="nipd" class="form-control" required maxlength="20" inputmode="numeric" autocomplete="off" placeholder="Masukkan NIPD kamu" aria-describedby="nipd-help">
                        <p class="field-help" id="nipd-help">Gunakan NIPD yang terdaftar di sekolah.</p>
                    </div>
                    <fieldset class="activity-fieldset">
                        <legend>Tujuan kunjungan</legend>
                        <div class="radio-group">
                            <label class="radio-item" for="membaca"><input type="radio" id="membaca" name="activity" value="membaca" required><span><strong>Membaca</strong><small>Belajar di perpustakaan</small></span></label>
                            <label class="radio-item" for="meminjam"><input type="radio" id="meminjam" name="activity" value="meminjam" required><span><strong>Meminjam</strong><small>Membawa pulang buku</small></span></label>
                        </div>
                    </fieldset>
                    <button type="submit" class="btn btn-primary arrival-submit">Masuk Perpustakaan <span aria-hidden="true">↗</span></button>
                </form>
            </div>
            <div id="guest-tab" class="tab-content" role="tabpanel" aria-labelledby="guest-choice" hidden>
                <form id="guestForm" onsubmit="submitGuestForm(event)">
                    <?= csrf_field() ?>
                    <div class="form-group"><label for="guest_nama">Nama lengkap</label><input type="text" id="guest_nama" name="nama" class="form-control" required maxlength="100" autocomplete="name" placeholder="Nama pengunjung"></div>
                    <div class="form-group"><label for="alamat">Alamat atau asal</label><input type="text" id="alamat" name="alamat" class="form-control" required maxlength="200" placeholder="Kota atau asal sekolah / instansi"></div>
                    <div class="form-group"><label for="instansi">Instansi <span class="label-note">Opsional</span></label><input type="text" id="instansi" name="instansi" class="form-control" maxlength="100" autocomplete="organization" placeholder="Nama sekolah atau instansi"></div>
                    <button type="submit" class="btn btn-primary arrival-submit">Masuk Perpustakaan <span aria-hidden="true">↗</span></button>
                </form>
            </div>
            <p class="privacy-note">Data digunakan untuk pencatatan kunjungan perpustakaan. NIPD tidak ditemukan? Hubungi petugas.</p>
        </section>
    </main>
    <section class="library-about" id="tentang" aria-labelledby="about-title">
        <p class="eyebrow">Sebelum mulai membaca</p>
        <h2 id="about-title">Sederhana untuk pengunjung.<br>Berarti untuk perpustakaan.</h2>
        <div class="about-notes">
            <div><span>01</span><h3>Catat kedatangan</h3><p>Isi NIPD atau data tamu. Pilih aktivitas yang sesuai dengan kunjunganmu.</p></div>
            <div><span>02</span><h3>Tunggu sambutan</h3><p>Nama akan muncul setelah kunjungan berhasil dicatat. Formulir kembali siap untuk pengunjung berikutnya.</p></div>
            <div><span>03</span><h3>Silakan membaca</h3><p>Untuk bantuan data siswa atau peminjaman buku, hubungi petugas perpustakaan.</p></div>
        </div>
    </section>
    <footer class="site-footer"><div><strong>Perpustakaan SMK Yapensu Sungailiat</strong><p>Yayasan Pendidikan Sungailiat · NPSN 10900225</p></div><a href="https://smkyapensu.sch.id/" target="_blank" rel="noopener noreferrer">Website sekolah <span aria-hidden="true">↗</span></a></footer>
    <div id="welcomeScreen" class="welcome-screen" role="status" aria-live="polite" aria-atomic="true">
        <div class="welcome-content"><img src="assets/brand/logo-yapensu.jpg" alt="" width="54" height="72"><p class="eyebrow">Kunjungan berhasil dicatat</p><h2>Selamat datang.</h2><p id="welcomeName"></p><p id="welcomeDetails"></p><small>Selamat membaca dan belajar. Formulir akan kembali siap sebentar lagi.</small></div>
    </div>
    <script src="assets/script.js"></script>
</body>
</html>
