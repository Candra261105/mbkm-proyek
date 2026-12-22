<?php
$current_page = basename($_SERVER['SCRIPT_NAME']);
?>
<div class="admin-identity">
    <img src="../assets/brand/logo-yapensu.jpg" alt="Lambang SMK Yapensu Sungailiat" width="26" height="35">
    <span><strong>Perpustakaan SMK Yapensu Sungailiat</strong> · Ruang petugas</span>
    <a href="../">Kembali ke buku kunjungan ↗</a>
</div>
<nav class="nav" aria-label="Navigasi petugas">
<?php foreach ([
    'dashboard.php' => 'Dashboard',
    'students.php' => 'Data Siswa',
    'visits.php' => 'Data Kunjungan',
    'reports.php' => 'Laporan',
    'import.php' => 'Import Data',
] as $path => $label): ?>
    <a href="<?= $path ?>"<?= $current_page === $path ? ' class="active" aria-current="page"' : '' ?>><?= $label ?></a>
<?php endforeach; ?>
</nav>
