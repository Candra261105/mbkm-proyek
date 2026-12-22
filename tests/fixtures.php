<?php
// CLI saja; semua operasi dibatasi untuk data uji berawalan DEEP.
if (PHP_SAPI !== 'cli' || getenv('TEST_ALLOW_WRITES') !== '1') exit(1);
require __DIR__ . '/../project/config.php';
$action = $argv[1] ?? '';
$key = $argv[2] ?? '';
if ($action === 'reset-limits') {
    $pdo->exec('DELETE FROM request_limits');
    exit;
}
if (!str_starts_with($key, 'DEEP')) exit(1);
switch ($action) {
    case 'admin':
        $stmt = $pdo->prepare('INSERT INTO admin (username,password) VALUES (?,?) ON DUPLICATE KEY UPDATE password=VALUES(password)');
        $stmt->execute([$key, password_hash($argv[3], PASSWORD_DEFAULT)]);
        break;
    case 'delete-admin':
        $pdo->prepare('DELETE FROM admin WHERE username=?')->execute([$key]);
        break;
    case 'student':
        $pdo->prepare("INSERT INTO students (nipd,nama,kelas,jurusan,angkatan) VALUES (?,?,'X RPL','RPL','2026') ON DUPLICATE KEY UPDATE nama=VALUES(nama)")
            ->execute([$key, $argv[3] ?? $key]);
        $stmt = $pdo->prepare('SELECT id FROM students WHERE nipd=?');
        $stmt->execute([$key]);
        echo $stmt->fetchColumn();
        break;
    case 'student-count':
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM students WHERE nipd=?');
        $stmt->execute([$key]);
        echo $stmt->fetchColumn();
        break;
    case 'zero-values':
        $pdo->prepare("INSERT INTO students (nipd,nama,kelas,jurusan,angkatan) VALUES (?,?,'0','0','0')")
            ->execute([$key, $key]);
        break;
    case 'cleanup':
        $pdo->prepare('DELETE FROM students WHERE nipd=?')->execute([$key]);
        $pdo->prepare('DELETE FROM visits WHERE nama=? OR nipd=?')->execute([$key, $key]);
        $pdo->prepare('DELETE FROM admin WHERE username=?')->execute([$key]);
        break;
    default: exit(1);
}
