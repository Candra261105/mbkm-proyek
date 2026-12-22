<?php
require_once 'includes/bootstrap.php';
require_admin();
require_once 'config.php';
$type = $_GET['type'] ?? 'visits';
if (!in_array($type, ['students', 'visits'], true)) fail_request(422, 'Jenis ekspor tidak valid.');
$query = $_GET;
$period = $_GET['period'] ?? '';
switch ($period) {
    case 'today': $query['date_from'] = $query['date_to'] = date('Y-m-d'); break;
    case 'week': $query['date_from'] = date('Y-m-d', strtotime('-6 days')); $query['date_to'] = date('Y-m-d'); break;
    case 'month': $query['date_from'] = date('Y-m-01'); $query['date_to'] = date('Y-m-t'); break;
    case 'year': $query['date_from'] = date('Y-01-01'); $query['date_to'] = date('Y-12-31'); break;
    case '': break;
    default: fail_request(422, 'Periode tidak valid.');
}
try {
    [$where, $params] = $type === 'students' ? student_filters($query) : visit_filters($query);
} catch (InvalidArgumentException $e) { fail_request(422, $e->getMessage()); }
$pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
if ($type === 'students') {
    $stmt = $pdo->prepare("SELECT nipd, nama, kelas, jurusan, angkatan, created_at FROM students $where ORDER BY nama");
    $stmt->execute($params);
    $headers = ['NIPD', 'Nama', 'Kelas', 'Jurusan', 'Angkatan', 'Tanggal Dibuat'];
} else {
    $stmt = $pdo->prepare("SELECT visit_date, visit_time, nama, type, nipd, kelas, jurusan, alamat, instansi, activity FROM visits $where ORDER BY visit_date DESC, visit_time DESC");
    $stmt->execute($params);
    $headers = ['Tanggal', 'Waktu', 'Nama', 'Tipe', 'NIPD', 'Kelas', 'Jurusan', 'Alamat', 'Instansi', 'Aktivitas'];
}
audit_event('export_' . $type);
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $type . '_' . date('Y-m-d') . '.csv"');
$output = fopen('php://output', 'w');
fwrite($output, "\xEF\xBB\xBF");
fputcsv($output, $headers, ',', '"', '');
while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
    if ($type === 'students') $row[5] = formatDate($row[5]);
    else {
        $row[0] = formatDate($row[0]);
        $row[1] = formatTime($row[1]);
        $row[3] = $row[3] === 'student' ? 'Siswa' : 'Tamu';
        $row[9] = ucfirst($row[9]);
    }
    fputcsv($output, array_map('csv_cell', $row), ',', '"', '');
}
fclose($output);
