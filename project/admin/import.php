<?php
session_start();
require_once '../config.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['excel_file'])) {
    $file = $_FILES['excel_file'];
    
    if ($file['error'] === UPLOAD_ERR_OK) {
        $filename = $file['tmp_name'];
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if ($extension === 'csv') {
            try {
                $handle = fopen($filename, 'r');
                if ($handle === false) {
                    throw new Exception("Tidak dapat membuka file CSV");
                }
                
                // Skip header row
                $header = fgetcsv($handle);
                
                $imported = 0;
                $updated = 0;
                $errors = 0;
                
                $pdo->beginTransaction();
                
                while (($data = fgetcsv($handle)) !== FALSE) {
                    if (count($data) >= 4 && !empty(trim($data[0])) && !empty(trim($data[1]))) {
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
                    }
                }
                
                $pdo->commit();
                fclose($handle);
                
                $message = "Import selesai! Berhasil menambah $imported data baru, mengupdate $updated data existing.";
                if ($errors > 0) {
                    $message .= " $errors baris gagal diproses.";
                }
                
            } catch (Exception $e) {
                if (isset($handle)) fclose($handle);
                $pdo->rollBack();
                $error = "Error: " . $e->getMessage();
            }
        } else {
            $error = "Format file tidak didukung. Gunakan file CSV.";
        }
    } else {
        $error = "Error upload file.";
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
            <h1>📥 Import Data Siswa</h1>
        </div>
    </div>

    <div class="admin-container">
        <div class="nav">
            <a href="dashboard.php">Dashboard</a>
            <a href="students.php">Data Siswa</a>
            <a href="visits.php">Data Kunjungan</a>
            <a href="reports.php">Laporan</a>
            <a href="import.php" class="active">Import Data</a>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="card">
            <h3>📤 Upload File CSV</h3>
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="excel_file">Pilih File CSV:</label>
                    <input type="file" id="excel_file" name="excel_file" class="form-control" accept=".csv" required>
                </div>
                <button type="submit" class="btn btn-primary">Import Data</button>
            </form>
        </div>

        <div class="card">
            <h4>📋 Format Template CSV</h4>
            <p>File CSV harus memiliki kolom dengan urutan sebagai berikut:</p>
            <ol>
                <li><strong>NIPD</strong> - Nomor Induk Siswa (Wajib)</li>
                <li><strong>Nama</strong> - Nama Lengkap Siswa (Wajib)</li>
                <li><strong>Kelas</strong> - Kelas Siswa</li>
                <li><strong>Jurusan</strong> - Jurusan Siswa</li>
                <li><strong>Angkatan</strong> - Tahun Angkatan (Opsional)</li>
            </ol>
            
            <h4 style="margin-top: 20px;">📝 Contoh Format CSV:</h4>
            <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; font-family: monospace; margin: 15px 0;">
NIPD,Nama,Kelas,Jurusan,Angkatan<br>
2024001,Ahmad Rizki Pratama,XII RPL 1,Rekayasa Perangkat Lunak,2024<br>
2024002,Siti Nurhaliza,XII TKJ 1,Teknik Komputer Jaringan,2024<br>
2024003,Budi Santoso,XI RPL 2,Rekayasa Perangkat Lunak,2023
            </div>

            <div class="alert alert-info">
                <strong>💡 Tips Import:</strong>
                <ul style="margin-left: 20px; margin-top: 10px;">
                    <li>File dapat ditumpuk untuk update data existing</li>
                    <li>Data dengan NIPD yang sama akan diupdate otomatis</li>
                    <li>Tidak ada batas maksimum jumlah data</li>
                    <li>Pastikan format NIPD konsisten</li>
                    <li>Gunakan encoding UTF-8 untuk karakter Indonesia</li>
                    <li>Baris pertama akan diabaikan (header)</li>
                </ul>
            </div>

            <div style="margin-top: 20px;">
                <a href="create_sample_csv.php" class="btn btn-success">Download Template CSV</a>
                <a href="../export.php?type=students" class="btn btn-secondary">Export Data Existing</a>
            </div>
        </div>

        <div class="card">
            <h4>📊 Statistik Data</h4>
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