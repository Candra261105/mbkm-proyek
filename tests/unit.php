<?php
require __DIR__ . '/../project/includes/bootstrap.php';
function check(bool $ok, string $name): void {
    if (!$ok) throw new RuntimeException($name);
    echo "PASS $name\n";
}
check(csv_cell('=SUM(A1)') === "'=SUM(A1)", 'CSV formula sebagai teks');
check(csv_cell(" \t+1") === "' \t+1", 'CSV formula dengan whitespace');
check(csv_cell('Siswa Contoh') === 'Siswa Contoh', 'teks biasa tidak berubah');
check(sanitize(" O'Neil ") === "O'Neil", 'penyimpanan teks tanpa double encoding');
[$where, $params] = visit_filters(['visitor_type' => 'student', 'activity' => 'membaca', 'search' => 'Demo']);
check(str_contains($where, 'type = ?') && count($params) === 6, 'filter memakai parameter terikat');
foreach ([
    ['date_from' => '2026-02-30'],
    ['date_from' => '2026-12-02', 'date_to' => '2026-12-01'],
    ['activity' => 'invalid'],
    ['visitor_type' => 'visits'],
    ['search' => []],
] as $query) {
    $rejected = false;
    try { visit_filters($query); } catch (InvalidArgumentException $e) { $rejected = true; }
    check($rejected, 'filter tidak valid ditolak ' . json_encode($query));
}
