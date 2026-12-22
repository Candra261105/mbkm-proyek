<?php
require_once '../includes/bootstrap.php';
require_admin();
require_once '../config.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

// Get current year and month
$current_year = date('Y');
$current_month = date('m');

// Weekly data (last 7 days)
$weekly_data = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM visits WHERE visit_date = ?");
    $stmt->execute([$date]);
    $count = $stmt->fetchColumn();
    $weekly_data[] = [
        'date' => $date,
        'formatted_date' => date('d/m', strtotime($date)),
        'count' => $count
    ];
}

// Monthly data (last 12 months)
$monthly_data = [];
for ($i = 11; $i >= 0; $i--) {
    $date = date('Y-m', strtotime("-$i months", strtotime(date('Y-m-01'))));
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM visits WHERE DATE_FORMAT(visit_date, '%Y-%m') = ?");
    $stmt->execute([$date]);
    $count = $stmt->fetchColumn();
    $monthly_data[] = [
        'date' => $date,
        'formatted_date' => date('M Y', strtotime($date . '-01')),
        'count' => $count
    ];
}

// Yearly data (last 5 years)
$yearly_data = [];
for ($i = 4; $i >= 0; $i--) {
    $year = date('Y', strtotime("-$i years"));
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM visits WHERE YEAR(visit_date) = ?");
    $stmt->execute([$year]);
    $count = $stmt->fetchColumn();
    $yearly_data[] = [
        'year' => $year,
        'count' => $count
    ];
}

// Activity statistics
$activity_stats = $pdo->query("
    SELECT activity, COUNT(*) as count 
    FROM visits 
    GROUP BY activity 
    ORDER BY count DESC
")->fetchAll();

// Type statistics
$type_stats = $pdo->query("
    SELECT type, COUNT(*) as count 
    FROM visits 
    GROUP BY type
")->fetchAll();

// Top classes
$top_classes = $pdo->query("
    SELECT kelas, COUNT(*) as count 
    FROM visits 
    WHERE kelas IS NOT NULL AND kelas != ''
    GROUP BY kelas 
    ORDER BY count DESC 
    LIMIT 10
")->fetchAll();

// Top jurusan
$top_jurusan = $pdo->query("
    SELECT jurusan, COUNT(*) as count 
    FROM visits 
    WHERE jurusan IS NOT NULL AND jurusan != ''
    GROUP BY jurusan 
    ORDER BY count DESC 
    LIMIT 10
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan - Sistem Kunjungan Perpustakaan</title>
    <link rel="stylesheet" href="../assets/style.css">
    <script src="../assets/chart.umd.js"></script>
</head>
<body style="background: #f5f5f5;">
    <div class="admin-header">
        <div class="admin-container">
            <h1>📊 Laporan Kunjungan</h1>
        </div>
    </div>

    <div class="admin-container">
        <?php require '../includes/navigation.php'; ?>

        <!-- Export Options -->
        <div class="card">
            <h3>Ekspor kunjungan (CSV)</h3>
            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                <a class="btn btn-success" href="../export.php?type=visits&amp;period=today">Hari ini</a>
                <a class="btn btn-success" href="../export.php?type=visits&amp;period=week">7 hari terakhir</a>
                <a class="btn btn-success" href="../export.php?type=visits&amp;period=month">Bulan ini</a>
                <a class="btn btn-success" href="../export.php?type=visits&amp;period=year">Tahun ini</a>
            </div>
        </div>

        <!-- Charts -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 20px;">
            <!-- Weekly Chart -->
            <div class="card">
                <h3>📈 Kunjungan 7 Hari Terakhir</h3>
                <canvas id="weeklyChart" width="400" height="200"></canvas>
            </div>

            <!-- Monthly Chart -->
            <div class="card">
                <h3>📅 Kunjungan 12 Bulan Terakhir</h3>
                <canvas id="monthlyChart" width="400" height="200"></canvas>
            </div>
        </div>

        <!-- Yearly Chart -->
        <div class="card">
            <h3>📆 Kunjungan 5 Tahun Terakhir</h3>
            <canvas id="yearlyChart" width="800" height="300"></canvas>
        </div>

        <!-- Statistics -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px;">
            <!-- Activity Stats -->
            <div class="card">
                <h3>🎯 Statistik Aktivitas</h3>
                <canvas id="activityChart" width="300" height="300"></canvas>
                <div style="margin-top: 15px;">
                    <?php foreach ($activity_stats as $stat): ?>
                    <div style="display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #eee;">
                        <span><?php echo ucfirst($stat['activity']); ?></span>
                        <strong><?php echo $stat['count']; ?></strong>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Type Stats -->
            <div class="card">
                <h3>👥 Statistik Tipe Pengunjung</h3>
                <canvas id="typeChart" width="300" height="300"></canvas>
                <div style="margin-top: 15px;">
                    <?php foreach ($type_stats as $stat): ?>
                    <div style="display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #eee;">
                        <span><?php echo $stat['type'] === 'student' ? 'Siswa' : 'Tamu'; ?></span>
                        <strong><?php echo $stat['count']; ?></strong>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Top Lists -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 20px;">
            <!-- Top Classes -->
            <div class="card">
                <h3>🏆 Top 10 Kelas Paling Aktif</h3>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Ranking</th>
                                <th>Kelas</th>
                                <th>Jumlah Kunjungan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($top_classes as $index => $class): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td><?php echo htmlspecialchars($class['kelas']); ?></td>
                                <td><strong><?php echo $class['count']; ?></strong></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Top Jurusan -->
            <div class="card">
                <h3>🎓 Top 10 Jurusan Paling Aktif</h3>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Ranking</th>
                                <th>Jurusan</th>
                                <th>Jumlah Kunjungan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($top_jurusan as $index => $jurusan): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td><?php echo htmlspecialchars($jurusan['jurusan']); ?></td>
                                <td><strong><?php echo $jurusan['count']; ?></strong></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Weekly Chart
        const weeklyCtx = document.getElementById('weeklyChart').getContext('2d');
        new Chart(weeklyCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode(array_column($weekly_data, 'formatted_date')); ?>,
                datasets: [{
                    label: 'Kunjungan',
                    data: <?php echo json_encode(array_column($weekly_data, 'count')); ?>,
                    borderColor: '#667eea',
                    backgroundColor: 'rgba(102, 126, 234, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });

        // Monthly Chart
        const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
        new Chart(monthlyCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_column($monthly_data, 'formatted_date')); ?>,
                datasets: [{
                    label: 'Kunjungan',
                    data: <?php echo json_encode(array_column($monthly_data, 'count')); ?>,
                    backgroundColor: 'rgba(102, 126, 234, 0.8)',
                    borderColor: '#667eea',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });

        // Yearly Chart
        const yearlyCtx = document.getElementById('yearlyChart').getContext('2d');
        new Chart(yearlyCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode(array_column($yearly_data, 'year')); ?>,
                datasets: [{
                    label: 'Kunjungan',
                    data: <?php echo json_encode(array_column($yearly_data, 'count')); ?>,
                    borderColor: '#764ba2',
                    backgroundColor: 'rgba(118, 75, 162, 0.1)',
                    tension: 0.4,
                    fill: true,
                    pointRadius: 6,
                    pointHoverRadius: 8
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });

        // Activity Chart
        const activityCtx = document.getElementById('activityChart').getContext('2d');
        new Chart(activityCtx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode(array_map('ucfirst', array_column($activity_stats, 'activity'))); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_column($activity_stats, 'count')); ?>,
                    backgroundColor: ['#28a745', '#ffc107', '#17a2b8'],
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });

        // Type Chart
        const typeCtx = document.getElementById('typeChart').getContext('2d');
        new Chart(typeCtx, {
            type: 'pie',
            data: {
                labels: <?php echo json_encode(array_map(function($item) { return $item['type'] === 'student' ? 'Siswa' : 'Tamu'; }, $type_stats)); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_column($type_stats, 'count')); ?>,
                    backgroundColor: ['#667eea', '#764ba2'],
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    </script>
</body>
</html>
