<?php
session_start();
require_once '../config.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

// Get statistics
$today_visits = $pdo->query("SELECT COUNT(*) FROM visits WHERE visit_date = CURDATE()")->fetchColumn();
$total_students = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
$total_visits = $pdo->query("SELECT COUNT(*) FROM visits")->fetchColumn();
$this_month_visits = $pdo->query("SELECT COUNT(*) FROM visits WHERE MONTH(visit_date) = MONTH(CURDATE()) AND YEAR(visit_date) = YEAR(CURDATE())")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Sistem Kunjungan Perpustakaan</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body style="background: #f5f5f5;">
    <div class="admin-header">
        <div class="admin-container">
            <div class="header-content">
                <h1>📊 Dashboard Admin</h1>
                <div>
                    <span>Selamat datang, <?php echo htmlspecialchars($_SESSION['admin_username']); ?></span>
                    <a href="logout.php" class="btn btn-secondary" style="margin-left: 10px;">Logout</a>
                </div>
            </div>
        </div>
    </div>

    <div class="admin-container">
        <div class="nav">
            <a href="dashboard.php" class="active">Dashboard</a>
            <a href="students.php">Data Siswa</a>
            <a href="visits.php">Data Kunjungan</a>
            <a href="reports.php">Laporan</a>
            <a href="import.php">Import Data</a>
        </div>

        <div class="stats">
            <div class="stat-card">
                <div class="stat-number"><?php echo $today_visits; ?></div>
                <div class="stat-label">Kunjungan Hari Ini</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $this_month_visits; ?></div>
                <div class="stat-label">Kunjungan Bulan Ini</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_students; ?></div>
                <div class="stat-label">Total Siswa</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_visits; ?></div>
                <div class="stat-label">Total Kunjungan</div>
            </div>
        </div>

        <div class="card">
            <h3>📈 Kunjungan 7 Hari Terakhir</h3>
            <?php
            $stmt = $pdo->query("
                SELECT visit_date, COUNT(*) as total 
                FROM visits 
                WHERE visit_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                GROUP BY visit_date 
                ORDER BY visit_date DESC
            ");
            $weekly_data = $stmt->fetchAll();
            ?>
            
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Jumlah Kunjungan</th>
                            <th>Siswa</th>
                            <th>Tamu</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($weekly_data as $data): ?>
                        <?php
                        $student_count = $pdo->prepare("SELECT COUNT(*) FROM visits WHERE visit_date = ? AND type = 'student'");
                        $student_count->execute([$data['visit_date']]);
                        $students = $student_count->fetchColumn();
                        
                        $guest_count = $pdo->prepare("SELECT COUNT(*) FROM visits WHERE visit_date = ? AND type = 'guest'");
                        $guest_count->execute([$data['visit_date']]);
                        $guests = $guest_count->fetchColumn();
                        ?>
                        <tr>
                            <td><?php echo formatDate($data['visit_date']); ?></td>
                            <td><strong><?php echo $data['total']; ?></strong></td>
                            <td><?php echo $students; ?></td>
                            <td><?php echo $guests; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <h3>🕒 Kunjungan Terbaru</h3>
            <?php
            $stmt = $pdo->query("
                SELECT * FROM visits 
                ORDER BY created_at DESC 
                LIMIT 10
            ");
            $recent_visits = $stmt->fetchAll();
            ?>
            
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Tipe</th>
                            <th>Kelas/Alamat</th>
                            <th>Aktivitas</th>
                            <th>Tanggal</th>
                            <th>Waktu</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_visits as $visit): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($visit['nama']); ?></td>
                            <td>
                                <span style="padding: 4px 8px; border-radius: 4px; font-size: 12px; 
                                      background: <?php echo $visit['type'] === 'student' ? '#e7f3ff' : '#fff3e7'; ?>; 
                                      color: <?php echo $visit['type'] === 'student' ? '#0066cc' : '#cc6600'; ?>;">
                                    <?php echo $visit['type'] === 'student' ? 'Siswa' : 'Tamu'; ?>
                                </span>
                            </td>
                            <td>
                                <?php 
                                if ($visit['type'] === 'student') {
                                    echo htmlspecialchars($visit['kelas'] . ' - ' . $visit['jurusan']);
                                } else {
                                    echo htmlspecialchars($visit['alamat']);
                                }
                                ?>
                            </td>
                            <td><?php echo ucfirst($visit['activity']); ?></td>
                            <td><?php echo formatDate($visit['visit_date']); ?></td>
                            <td><?php echo formatTime($visit['visit_time']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div style="text-align: center; margin-top: 20px;">
                <a href="visits.php" class="btn btn-primary">Lihat Semua Kunjungan</a>
            </div>
        </div>
    </div>
</body>
</html>