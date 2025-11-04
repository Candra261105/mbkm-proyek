<?php
require_once 'config.php';

$type = $_GET['type'] ?? 'visits';
$period = $_GET['period'] ?? '';

// Build filename
$filename = '';
$data = [];
$headers = [];

if ($type === 'students') {
    $filename = 'data_siswa_' . date('Y-m-d') . '.csv';
    $headers = ['NIPD', 'Nama', 'Kelas', 'Jurusan', 'Angkatan', 'Tanggal Dibuat'];
    
    $stmt = $pdo->query("SELECT nipd, nama, kelas, jurusan, angkatan, created_at FROM students ORDER BY nama ASC");
    $data = $stmt->fetchAll();
    
} else {
    // Visits export
    $where_clause = '';
    $params = [];
    
    switch ($period) {
        case 'today':
            $where_clause = 'WHERE visit_date = CURDATE()';
            $filename = 'kunjungan_hari_ini_' . date('Y-m-d') . '.csv';
            break;
        case 'week':
            $where_clause = 'WHERE visit_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)';
            $filename = 'kunjungan_minggu_ini_' . date('Y-m-d') . '.csv';
            break;
        case 'month':
            $where_clause = 'WHERE MONTH(visit_date) = MONTH(CURDATE()) AND YEAR(visit_date) = YEAR(CURDATE())';
            $filename = 'kunjungan_bulan_ini_' . date('Y-m') . '.csv';
            break;
        case 'year':
            $where_clause = 'WHERE YEAR(visit_date) = YEAR(CURDATE())';
            $filename = 'kunjungan_tahun_ini_' . date('Y') . '.csv';
            break;
        default:
            $filename = 'semua_kunjungan_' . date('Y-m-d') . '.csv';
    }
    
    // Apply additional filters from URL
    $additional_filters = [];
    if (isset($_GET['date_from']) && $_GET['date_from']) {
        $additional_filters[] = "visit_date >= ?";
        $params[] = $_GET['date_from'];
    }
    if (isset($_GET['date_to']) && $_GET['date_to']) {
        $additional_filters[] = "visit_date <= ?";
        $params[] = $_GET['date_to'];
    }
    if (isset($_GET['type']) && $_GET['type']) {
        $additional_filters[] = "type = ?";
        $params[] = $_GET['type'];
    }
    if (isset($_GET['activity']) && $_GET['activity']) {
        $additional_filters[] = "activity = ?";
        $params[] = $_GET['activity'];
    }
    
    if (!empty($additional_filters)) {
        if ($where_clause) {
            $where_clause .= ' AND ' . implode(' AND ', $additional_filters);
        } else {
            $where_clause = 'WHERE ' . implode(' AND ', $additional_filters);
        }
    }
    
    $headers = ['Tanggal', 'Waktu', 'Nama', 'Tipe', 'NIPD', 'Kelas', 'Jurusan', 'Alamat', 'Instansi', 'Aktivitas'];
    
    $stmt = $pdo->prepare("
        SELECT visit_date, visit_time, nama, type, nipd, kelas, jurusan, alamat, instansi, activity 
        FROM visits 
        $where_clause 
        ORDER BY visit_date DESC, visit_time DESC
    ");
    $stmt->execute($params);
    $data = $stmt->fetchAll();
}

// Set headers for CSV download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

// Create file pointer connected to the output stream
$output = fopen('php://output', 'w');

// Add BOM for UTF-8
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Add CSV headers
fputcsv($output, $headers);

// Add data
foreach ($data as $row) {
    if ($type === 'students') {
        fputcsv($output, [
            $row['nipd'],
            $row['nama'],
            $row['kelas'],
            $row['jurusan'],
            $row['angkatan'],
            formatDate($row['created_at'])
        ]);
    } else {
        fputcsv($output, [
            formatDate($row['visit_date']),
            formatTime($row['visit_time']),
            $row['nama'],
            $row['type'] === 'student' ? 'Siswa' : 'Tamu',
            $row['nipd'],
            $row['kelas'],
            $row['jurusan'],
            $row['alamat'],
            $row['instansi'],
            ucfirst($row['activity'])
        ]);
    }
}

fclose($output);
?>