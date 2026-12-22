<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../project/config.php';
$days = filter_var($argv[1] ?? '', FILTER_VALIDATE_INT);
if (!$days || $days < 30) { fwrite(STDERR, "Pemakaian: php scripts/retention.php JUMLAH_HARI [--confirm]\nMinimal 30 hari. Backup terlebih dahulu.\n"); exit(1); }
$cutoff = date('Y-m-d', strtotime("-$days days"));
$stmt = $pdo->prepare('SELECT COUNT(*) FROM visits WHERE visit_date < ?');
$stmt->execute([$cutoff]);
echo $stmt->fetchColumn() . " kunjungan sebelum $cutoff memenuhi kebijakan retensi.\n";
if (($argv[2] ?? '') === '--confirm') {
    $pdo->prepare('DELETE FROM visits WHERE visit_date < ?')->execute([$cutoff]);
    echo "Kunjungan lama dihapus. Data siswa tidak diubah.\n";
} else { echo "Dry run: belum ada data yang dihapus.\n"; }
