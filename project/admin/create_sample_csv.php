<?php
require_once '../includes/bootstrap.php';
require_admin();

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

// Set headers for CSV download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="template_siswa.csv"');

// Create file pointer connected to the output stream
$output = fopen('php://output', 'w');

// Add BOM for UTF-8
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Add CSV headers
fputcsv($output, ['NIPD', 'Nama', 'Kelas', 'Jurusan', 'Angkatan'], ',', '"', '');

// Add sample data
$sample_data = [
    ['2024001', 'Ahmad Rizki Pratama', 'XII RPL 1', 'Rekayasa Perangkat Lunak', '2024'],
    ['2024002', 'Siti Nurhaliza', 'XII TKJ 1', 'Teknik Komputer Jaringan', '2024'],
    ['2024003', 'Budi Santoso', 'XI RPL 2', 'Rekayasa Perangkat Lunak', '2023'],
    ['2024004', 'Dewi Sartika', 'XI TKJ 2', 'Teknik Komputer Jaringan', '2023'],
    ['2024005', 'Muhammad Fadli', 'X RPL 1', 'Rekayasa Perangkat Lunak', '2022']
];

foreach ($sample_data as $row) {
    fputcsv($output, $row, ',', '"', '');
}

fclose($output);
?>
