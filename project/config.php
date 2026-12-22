<?php
require_once __DIR__ . '/includes/bootstrap.php';

try {
    $pdo = new PDO(
        getenv('DB_DSN') ?: 'mysql:host=127.0.0.1;dbname=library_visitor_system;charset=utf8mb4',
        getenv('DB_USER') ?: 'library_app',
        getenv('DB_PASSWORD') ?: '',
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
    $pdo->exec("SET time_zone = '+07:00'");
} catch (PDOException $e) {
    error_log('Koneksi database gagal: ' . $e->getMessage());
    fail_request(503, 'Layanan belum tersedia. Hubungi petugas perpustakaan.');
}
