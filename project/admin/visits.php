<?php
session_start();
require_once '../config.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM visits WHERE id = ?");
        $stmt->execute([$id]);
        $message = "Data kunjungan berhasil dihapus.";
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Get filters
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$type = $_GET['type'] ?? '';
$activity = $_GET['activity'] ?? '';
$search = $_GET['search'] ?? '';

// Build query
$where_conditions = [];
$params = [];

if ($date_from) {
    $where_conditions[] = "visit_date >= ?";
    $params[] = $date_from;
}

if ($date_to) {
    $where_conditions[] = "visit_date <= ?";
    $params[] = $date_to;
}

if ($type) {
    $where_conditions[] = "type = ?";
    $params[] = $type;
}

if ($activity) {
    $where_conditions[] = "activity = ?";
    $params[] = $activity;
}

if ($search) {
    $where_conditions[] = "(nama LIKE ? OR nipd LIKE ? OR kelas LIKE ? OR alamat LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$where_clause = '';
if (!empty($where_conditions)) {
    $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
}

// Get total count
$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM visits $where_clause");
$count_stmt->execute($params);
$total_visits = $count_stmt->fetchColumn();

// Pagination
$page = (int)($_GET['page'] ?? 1);
$per_page = 20;
$offset = ($page - 1) * $per_page;
$total_pages = ceil($total_visits / $per_page);

// Get visits
$stmt = $pdo->prepare("
    SELECT * FROM visits 
    $where_clause 
    ORDER BY created_at DESC 
    LIMIT $per_page OFFSET $offset
");
$stmt->execute($params);
$visits = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Kunjungan - Sistem Kunjungan Perpustakaan</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body style="background: #f5f5f5;">
    <div class="admin-header">
        <div class="admin-container">
            <h1>📋 Data Kunjungan</h1>
        </div>
    </div>

    <div class="admin-container">
        <div class="nav">
            <a href="dashboard.php">Dashboard</a>
            <a href="students.php">Data Siswa</a>
            <a href="visits.php" class="active">Data Kunjungan</a>
            <a href="reports.php">Laporan</a>
            <a href="import.php">Import Data</a>
        </div>

        <!-- Filters -->
        <div class="card">
            <h3>🔍 Filter Data</h3>
            <form method="GET">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 20px;">
                    <div class="form-group">
                        <label for="date_from">Dari Tanggal:</label>
                        <input type="date" id="date_from" name="date_from" class="form-control" value="<?php echo htmlspecialchars($date_from); ?>">
                    </div>
                    <div class="form-group">
                        <label for="date_to">Sampai Tanggal:</label>
                        <input type="date" id="date_to" name="date_to" class="form-control" value="<?php echo htmlspecialchars($date_to); ?>">
                    </div>
                    <div class="form-group">
                        <label for="type">Tipe:</label>
                        <select id="type" name="type" class="form-control">
                            <option value="">Semua</option>
                            <option value="student" <?php echo $type === 'student' ? 'selected' : ''; ?>>Siswa</option>
                            <option value="guest" <?php echo $type === 'guest' ? 'selected' : ''; ?>>Tamu</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="activity">Aktivitas:</label>
                        <select id="activity" name="activity" class="form-control">
                            <option value="">Semua</option>
                            <option value="membaca" <?php echo $activity === 'membaca' ? 'selected' : ''; ?>>Membaca</option>
                            <option value="meminjam" <?php echo $activity === 'meminjam' ? 'selected' : ''; ?>>Meminjam</option>
                            <option value="berkunjung" <?php echo $activity === 'berkunjung' ? 'selected' : ''; ?>>Berkunjung</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="search">Cari:</label>
                        <input type="text" id="search" name="search" class="form-control" placeholder="Nama, NIPD, Kelas..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </div>
                
                <div>
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="visits.php" class="btn btn-secondary">Reset</a>
                    <a href="../export.php?type=visits<?php echo http_build_query($_GET) ? '&' . http_build_query($_GET) : ''; ?>" class="btn btn-success">Export Excel</a>
                </div>
            </form>
        </div>

        <!-- Results -->
        <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h3>Hasil: <?php echo $total_visits; ?> kunjungan</h3>
                <?php if ($total_pages > 1): ?>
                <div>
                    Halaman <?php echo $page; ?> dari <?php echo $total_pages; ?>
                </div>
                <?php endif; ?>
            </div>

            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Waktu</th>
                            <th>Nama</th>
                            <th>Tipe</th>
                            <th>NIPD/Alamat</th>
                            <th>Kelas/Instansi</th>
                            <th>Aktivitas</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($visits as $visit): ?>
                        <tr>
                            <td><?php echo formatDate($visit['visit_date']); ?></td>
                            <td><?php echo formatTime($visit['visit_time']); ?></td>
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
                                    echo htmlspecialchars($visit['nipd']);
                                } else {
                                    echo htmlspecialchars($visit['alamat']);
                                }
                                ?>
                            </td>
                            <td>
                                <?php 
                                if ($visit['type'] === 'student') {
                                    echo htmlspecialchars($visit['kelas']);
                                } else {
                                    echo htmlspecialchars($visit['instansi']);
                                }
                                ?>
                            </td>
                            <td>
                                <span style="padding: 4px 8px; border-radius: 4px; font-size: 12px; 
                                      background: <?php 
                                      switch($visit['activity']) {
                                          case 'membaca': echo '#e8f5e8'; break;
                                          case 'meminjam': echo '#fff3e0'; break;
                                          case 'berkunjung': echo '#f3e5f5'; break;
                                      } ?>; 
                                      color: <?php 
                                      switch($visit['activity']) {
                                          case 'membaca': echo '#2e7d32'; break;
                                          case 'meminjam': echo '#f57c00'; break;
                                          case 'berkunjung': echo '#7b1fa2'; break;
                                      } ?>;">
                                    <?php echo ucfirst($visit['activity']); ?>
                                </span>
                            </td>
                            <td>
                                <a href="?delete=<?php echo $visit['id']; ?>&<?php echo http_build_query($_GET); ?>" 
                                   class="btn btn-danger" style="padding: 5px 10px; font-size: 12px;" 
                                   onclick="return confirmDelete(<?php echo $visit['id']; ?>, '<?php echo htmlspecialchars($visit['nama']); ?>')">Hapus</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        
                        <?php if (empty($visits)): ?>
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 40px; color: #666;">
                                Tidak ada data kunjungan yang ditemukan.
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
            <div style="display: flex; justify-content: center; margin-top: 20px; gap: 10px;">
                <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page-1; ?>&<?php echo http_build_query(array_filter($_GET, function($k) { return $k !== 'page'; }, ARRAY_FILTER_USE_KEY)); ?>" class="btn btn-secondary">« Sebelumnya</a>
                <?php endif; ?>
                
                <?php for ($i = max(1, $page-2); $i <= min($total_pages, $page+2); $i++): ?>
                    <a href="?page=<?php echo $i; ?>&<?php echo http_build_query(array_filter($_GET, function($k) { return $k !== 'page'; }, ARRAY_FILTER_USE_KEY)); ?>" 
                       class="btn <?php echo $i === $page ? 'btn-primary' : 'btn-secondary'; ?>"><?php echo $i; ?></a>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?php echo $page+1; ?>&<?php echo http_build_query(array_filter($_GET, function($k) { return $k !== 'page'; }, ARRAY_FILTER_USE_KEY)); ?>" class="btn btn-secondary">Selanjutnya »</a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="../assets/script.js"></script>
</body>
</html>