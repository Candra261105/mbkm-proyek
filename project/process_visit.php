<?php
require_once 'includes/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail_request(405, 'Gunakan formulir kunjungan.');
require_csrf();
require_kiosk();
require_once 'config.php';
try {
    rate_limit($pdo, 'visits', 60, 60);
    $type = post_text('type', 10, false) ?: 'student';
    if (!in_array($type, ['student', 'guest'], true)) throw new InvalidArgumentException('Jenis pengunjung tidak valid.');
    $activity = $type === 'guest' ? 'berkunjung' : post_text('activity', 20);
    if (!in_array($activity, ['membaca', 'meminjam', 'berkunjung'], true)
        || ($type === 'student' && $activity === 'berkunjung')) throw new InvalidArgumentException('Pilih aktivitas yang tersedia.');
    $nipd = $kelas = $jurusan = $alamat = $instansi = '';
    if ($type === 'student') {
        $nipd = post_text('nipd', 20);
        $stmt = $pdo->prepare('SELECT nama, kelas, jurusan FROM students WHERE nipd = ?');
        $stmt->execute([$nipd]);
        $student = $stmt->fetch();
        if (!$student) throw new InvalidArgumentException('Data belum dapat dicatat. Periksa NIPD atau hubungi petugas.');
        ['nama' => $nama, 'kelas' => $kelas, 'jurusan' => $jurusan] = $student;
    } else {
        $nama = post_text('nama', 100);
        $alamat = post_text('alamat', 200);
        $instansi = post_text('instansi', 100, false);
    }
    // Satu sesi kiosk tidak mencatat permintaan identik berulang dalam 30 detik.
    $fingerprint = hash('sha256', json_encode([$type, $nipd, $nama, $activity]));
    if (($_SESSION['last_visit']['key'] ?? '') === $fingerprint && time() - $_SESSION['last_visit']['time'] < 30) {
        fail_request(409, 'Kunjungan ini baru saja dicatat. Silakan tunggu sebentar.');
    }
    $stmt = $pdo->prepare('INSERT INTO visits (type, nipd, nama, kelas, jurusan, alamat, instansi, activity, visit_date, visit_time) VALUES (?, ?, ?, ?, ?, ?, ?, ?, CURDATE(), CURTIME())');
    $values = [$type, $nipd, $nama, $kelas, $jurusan, $alamat, $instansi, $activity];
    $stmt->execute(array_map(static fn(string $value) => $value === '' ? null : $value, $values));
    $_SESSION['last_visit'] = ['key' => $fingerprint, 'time' => time()];
    // Tidak mengirim alamat/instansi tamu kembali ke layar publik.
    echo json_encode(['success' => true, 'nama' => $nama, 'kelas' => $kelas, 'jurusan' => $jurusan, 'activity' => ucfirst($activity)]);
} catch (InvalidArgumentException $e) {
    fail_request(422, $e->getMessage());
} catch (Exception $e) {
    error_log('Pencatatan gagal: ' . $e->getMessage());
    fail_request(503, 'Pencatatan belum berhasil. Silakan coba lagi atau hubungi petugas.');
}
