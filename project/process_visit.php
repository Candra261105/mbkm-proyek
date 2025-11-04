<?php
require_once 'config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    $type = $_POST['type'] ?? 'student';
    $activity = $_POST['activity'] ?? '';
    $nama = '';
    $kelas = '';
    $jurusan = '';
    $alamat = '';
    $instansi = '';
    $nipd = '';

    if ($type === 'student') {
        $nipd = sanitize($_POST['nipd'] ?? '');
        
        if (empty($nipd)) {
            echo json_encode(['success' => false, 'message' => 'NIPD harus diisi']);
            exit;
        }

        // Cari data siswa
        $stmt = $pdo->prepare("SELECT * FROM students WHERE nipd = ?");
        $stmt->execute([$nipd]);
        $student = $stmt->fetch();

        if (!$student) {
            echo json_encode(['success' => false, 'message' => 'NIPD tidak ditemukan dalam database']);
            exit;
        }

        $nama = $student['nama'];
        $kelas = $student['kelas'];
        $jurusan = $student['jurusan'];
    } else {
        $nama = sanitize($_POST['nama'] ?? '');
        $alamat = sanitize($_POST['alamat'] ?? '');
        $instansi = sanitize($_POST['instansi'] ?? '');
        $activity = 'berkunjung';

        if (empty($nama) || empty($alamat)) {
            echo json_encode(['success' => false, 'message' => 'Nama dan alamat harus diisi']);
            exit;
        }
    }

    // Simpan kunjungan
    $stmt = $pdo->prepare("
        INSERT INTO visits (type, nipd, nama, kelas, jurusan, alamat, instansi, activity, visit_date, visit_time) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, CURDATE(), CURTIME())
    ");
    
    $stmt->execute([
        $type,
        $nipd ?: null,
        $nama,
        $kelas ?: null,
        $jurusan ?: null,
        $alamat ?: null,
        $instansi ?: null,
        $activity
    ]);

    echo json_encode([
        'success' => true,
        'nama' => $nama,
        'kelas' => $kelas,
        'jurusan' => $jurusan,
        'alamat' => $alamat,
        'activity' => ucfirst($activity)
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan: ' . $e->getMessage()]);
}
?>