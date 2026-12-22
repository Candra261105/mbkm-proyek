<?php require_once __DIR__ . '/includes/bootstrap.php'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Kunjungan Perpustakaan</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📚 Sistem Kunjungan Perpustakaan</h1>
            <p>Selamat datang di perpustakaan kami</p>
        </div>

        <div class="card">
            <div class="tabs">
                <button class="tab active" onclick="switchTab(event, 'student')">Siswa</button>
                <button class="tab" onclick="switchTab(event, 'guest')">Tamu</button>
            </div>

            <!-- Form Siswa -->
            <div id="student-tab" class="tab-content active">
                <form id="studentForm" onsubmit="submitStudentForm(event)">
                    <?= csrf_field() ?>
                    <div class="form-group">
                        <label for="nipd">NIPD:</label>
                        <input type="text" id="nipd" name="nipd" class="form-control" required maxlength="20" inputmode="numeric" autocomplete="off" placeholder="Masukkan NIPD">
                    </div>
                    <div class="form-group">
                        <label>Aktivitas:</label>
                        <div class="radio-group">
                            <div class="radio-item">
                                <input type="radio" id="membaca" name="activity" value="membaca" required>
                                <label for="membaca">Membaca</label>
                            </div>
                            <div class="radio-item">
                                <input type="radio" id="meminjam" name="activity" value="meminjam" required>
                                <label for="meminjam">Meminjam</label>
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary">Masuk Perpustakaan</button>
                </form>
            </div>

            <!-- Form Tamu -->
            <div id="guest-tab" class="tab-content">
                <form id="guestForm" onsubmit="submitGuestForm(event)">
                    <?= csrf_field() ?>
                    <div class="form-group">
                        <label for="guest_nama">Nama:</label>
                        <input type="text" id="guest_nama" name="nama" class="form-control" required placeholder="Masukkan nama lengkap">
                    </div>
                    <div class="form-group">
                        <label for="alamat">Alamat/Asal:</label>
                        <input type="text" id="alamat" name="alamat" class="form-control" required placeholder="Alamat atau asal sekolah/instansi">
                    </div>
                    <div class="form-group">
                        <label for="instansi">Instansi (Opsional):</label>
                        <input type="text" id="instansi" name="instansi" class="form-control" placeholder="Nama instansi/sekolah">
                    </div>
                    <button type="submit" class="btn btn-success">Masuk Perpustakaan</button>
                </form>
            </div>
        </div>

        <div class="card" style="text-align: center;">
            <a href="admin/" class="btn btn-secondary">Login Admin</a>
        </div>
    </div>

    <!-- Welcome Screen -->
    <div id="welcomeScreen" class="welcome-screen">
        <div class="welcome-content">
            <h2>Selamat Datang!</h2>
            <p id="welcomeName"></p>
            <p id="welcomeDetails"></p>
        </div>
    </div>

    <script src="assets/script.js"></script>
</body>
</html>
