<?php
require_once '../includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail_request(405, 'Gunakan tombol Logout.');
require_csrf();
audit_event('logout');
$_SESSION = [];
setcookie(session_name(), '', [
    'expires' => time() - 3600,
    'path' => '/',
    'secure' => getenv('APP_HTTPS') === '1',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_destroy();
header('Location: ../');
