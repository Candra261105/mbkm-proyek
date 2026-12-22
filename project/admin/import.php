<?php
require_once '../includes/bootstrap.php';
require_admin();
require_once '../config.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

$message = '';
$error = '';
$preview = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 2097152 + 65536) {
        fail_request(413, 'Unggahan melebihi batas 2 MB.');
    }
    require_csrf();
    $file = $_FILES['excel_file'] ?? null;
    if (!is_array($file) || !is_int($file['error'] ?? null)
        || !is_string($file['name'] ?? null) || !is_string($file['tmp_name'] ?? null)) {
        fail_request(422, 'Pilih satu file CSV yang valid.');
    }
    if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $file['size'] > 2097152) {
        fail_request(413, 'Unggahan melebihi batas 2 MB.');
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        fail_request(422, 'Unggahan tidak lengkap. Pilih ulang file CSV.');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['excel_file'])) {
    $file = $_FILES['excel_file'];
    
    if ($file['error'] === UPLOAD_ERR_OK && $file['size'] <= 2097152) {
        $filename = $file['tmp_name'];
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if ($extension === 'csv') {
            try {
                $handle = fopen($filename, 'r');
                if ($handle === false) {
                    throw new Exception("Tidak dapat membuka file CSV");
                }
                
                // Skip header row
                $header = fgetcsv($handle, 0, ',', '"', '');
                if ($header) $header[0] = ltrim($header[0], "\xEF\xBB\xBF");
                if ($header !== ['NIPD', 'Nama', 'Kelas', 'Jurusan', 'Angkatan']) {
                    throw new InvalidArgumentException('Header CSV harus NIPD,Nama,Kelas,Jurusan,Angkatan.');
                }
                
                $imported = 0;
                $updated = 0;
                $errors = 0;
                $rows = 0;
                $preview_only = isset($_POST['preview']);
                
                $pdo->beginTransaction();
                
                while (($data = fgetcsv($handle, 0, ',', '"', '')) !== FALSE) {
                    if (++$rows > 5000) throw new InvalidArgumentException('Maksimum 5.000 baris per impor.');
                    if (count($data) === 5 && trim($data[0]) !== '' && trim($data[1]) !== ''
                        && trim($data[2]) !== '' && trim($data[3]) !== ''
                        && strlen($data[0]) <= 20 && strlen($data[1]) <= 100
                        && strlen($data[2]) <= 20 && strlen($data[3]) <= 50 && strlen($data[4]) <= 10
                        && preg_match('//u', implode('', $data))) {
                        if ($preview_only) {
                            $imported++;
                            if (count($preview) < 20) $preview[] = $data;
                            continue;
                        }
                        try {
                            // Check if NIPD already exists
                            $check_stmt = $pdo->prepare("SELECT id FROM students WHERE nipd = ?");
                            $check_stmt->execute([trim($data[0])]);
                            $exists = $check_stmt->fetch();
                            
                            if ($exists) {
                                // Update existing record
                                $stmt = $pdo->prepare("
                                    UPDATE students 
                                    SET nama = ?, kelas = ?, jurusan = ?, angkatan = ?, updated_at = CURRENT_TIMESTAMP
                                    WHERE nipd = ?
                                ");
                                $stmt->execute([
                                    trim($data[1]), // Nama
                                    trim($data[2] ?? ''), // Kelas
                                    trim($data[3] ?? ''), // Jurusan
                                    trim($data[4] ?? ''), // Angkatan
                                    trim($data[0]) // NIPD
                                ]);
                                $updated++;
                            } else {
                                // Insert new record
                                $stmt = $pdo->prepare("
                                    INSERT INTO students (nipd, nama, kelas, jurusan, angkatan) 
                                    VALUES (?, ?, ?, ?, ?)
                                ");
                                $stmt->execute([
                                    trim($data[0]), // NIPD
                                    trim($data[1]), // Nama
                                    trim($data[2] ?? ''), // Kelas
                                    trim($data[3] ?? ''), // Jurusan
                                    trim($data[4] ?? '') // Angkatan
                                ]);
                                $imported++;
                            }
                        } catch (Exception $e) {
                            $errors++;
                            // Continue processing other rows
                        }
                    } else { $errors++; }
                }
                
                $pdo->commit();
                audit_event('students_import');
                fclose($handle);
                
                $message = $preview_only
                    ? "Pratinjau: $imported baris valid, $errors baris tidak valid. Belum ada data disimpan. Pilih ulang file yang sama lalu tekan Import Data."
                    : "Import selesai! Berhasil menambah $imported data baru, mengupdate $updated data existing.";
                if ($errors > 0) {
                    $message .= " $errors baris gagal diproses.";
                }
                
            } catch (Exception $e) {
                if (isset($handle) && is_resource($handle)) fclose($handle);
                if ($pdo->inTransaction()) $pdo->rollBack();
                error_log('Impor gagal: ' . $e->getMessage());
                $error = $e instanceof InvalidArgumentException ? $e->getMessage() : 'Impor gagal. Periksa format CSV dan coba lagi.';
            }
        } else {
            $error = "Format file tidak didukung. Gunakan file CSV.";
        }
    } else {
        $error = "Unggahan gagal atau melebihi 2 MB.";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Import Data - Sistem Kunjungan Perpustakaan</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body style="background: #f5f5f5;">
    <div class="admin-header">
        <div class="admin-container">
            <h1>Impor data siswa.</h1>
        </div>
    </div>

    <div class="admin-container">
        <?php require '../includes/navigation.php'; ?>

        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <?php if ($preview): ?>
            <div class="card table-responsive">
                <h3>Pratinjau maksimal 20 baris (belum disimpan)</h3>
                <table><thead><tr><th>NIPD</th><th>Nama</th><th>Kelas</th><th>Jurusan</th><th>Angkatan</th></tr></thead><tbody>
                <?php foreach ($preview as $row): ?><tr><?php foreach ($row as $cell): ?><td><?= htmlspecialchars($cell, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td><?php endforeach; ?></tr><?php endforeach; ?>
                </tbody></table>
            </div>
        <?php endif; ?>

        <div class="card">
            <h3>Unggah file CSV</h3>
            <form method="POST" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <p>Maksimum 2 MB dan 5.000 baris. Gunakan template CSV UTF-8.</p>
                <div class="form-group">
                    <label for="excel_file">Pilih File CSV:</label>
                    <input type="file" id="excel_file" name="excel_file" class="form-control" accept=".csv" required>
                </div>
                <button type="submit" class="btn btn-primary">Import Data</button>
                <button type="submit" name="preview" value="1" class="btn btn-secondary">Pratinjau</button>
            </form>
        </div>

        <div class="card">
            <h4>Format template CSV</h4>
            <p>File CSV harus memiliki kolom dengan urutan sebagai berikut:</p>
            <ol>
                <li><strong>NIPD</strong> - Nomor Induk Siswa (Wajib)</li>
                <li><strong>Nama</strong> - Nama Lengkap Siswa (Wajib)</li>
                <li><strong>Kelas</strong> - Kelas Siswa</li>
                <li><strong>Jurusan</strong> - Jurusan Siswa</li>
                <li><strong>Angkatan</strong> - Tahun Angkatan (Opsional)</li>
            </ol>
            
            <h4 style="margin-top: 20px;">Contoh format CSV</h4>
            <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; font-family: monospace; margin: 15px 0;">
NIPD,Nama,Kelas,Jurusan,Angkatan<br>
2024001,Ahmad Rizki Pratama,XII RPL 1,Rekayasa Perangkat Lunak,2024<br>
2024002,Siti Nurhaliza,XII TKJ 1,Teknik Komputer Jaringan,2024<br>
2024003,Budi Santoso,XI RPL 2,Rekayasa Perangkat Lunak,2023
            </div>

            <div class="alert alert-info">
                <strong>Petunjuk impor</strong>
                <ul style="margin-left: 20px; margin-top: 10px;">
                    <li>File dapat ditumpuk untuk update data existing</li>
                    <li>Data dengan NIPD yang sama akan diupdate otomatis</li>
                    <li>Maksimum 2 MB dan 5.000 baris per file; pecah file besar sebelum mengunggah</li>
                    <li>Pastikan format NIPD konsisten</li>
                    <li>Gunakan encoding UTF-8 untuk karakter Indonesia</li>
                    <li>Header harus persis NIPD,Nama,Kelas,Jurusan,Angkatan</li>
                </ul>
            </div>

            <div style="margin-top: 20px;">
                <a href="create_sample_csv.php" class="btn btn-success">Download Template CSV</a>
                <a href="../export.php?type=students" class="btn btn-secondary">Export Data Existing</a>
            </div>
        </div>

        <div class="card">
            <h4>Statistik data</h4>
            <?php
            $total_students = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
            $recent_imports = $pdo->query("SELECT COUNT(*) FROM students WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetchColumn();
            ?>
            
            <div class="stats">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $total_students; ?></div>
                    <div class="stat-label">Total Siswa</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $recent_imports; ?></div>
                    <div class="stat-label">Import 7 Hari Terakhir</div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
