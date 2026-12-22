<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../project/config.php';

$username = $argv[1] ?? '';
$password = getenv('ADMIN_PASSWORD') ?: '';
if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username) || strlen($password) < 12 || strlen($password) > 72) {
    fwrite(STDERR, "Pemakaian: ADMIN_PASSWORD='<12–72 karakter>' php scripts/create-admin.php nama_admin\n");
    exit(1);
}
$stmt = $pdo->prepare('INSERT INTO admin (username, password) VALUES (?, ?) ON DUPLICATE KEY UPDATE password = VALUES(password)');
$stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT)]);
echo "Akun admin dibuat/diperbarui. Gunakan password baru untuk login.\n";
