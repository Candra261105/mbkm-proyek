<?php
$current_page = basename($_SERVER['SCRIPT_NAME']);
?>
<div class="nav">
<?php foreach ([
    'dashboard.php' => 'Dashboard',
    'students.php' => 'Data Siswa',
    'visits.php' => 'Data Kunjungan',
    'reports.php' => 'Laporan',
    'import.php' => 'Import Data',
] as $path => $label): ?>
    <a href="<?= $path ?>"<?= $current_page === $path ? ' class="active"' : '' ?>><?= $label ?></a>
<?php endforeach; ?>
</div>
