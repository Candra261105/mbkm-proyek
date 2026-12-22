<?php
date_default_timezone_set('Asia/Jakarta');

if (PHP_SAPI !== 'cli') {
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header('X-Frame-Options: DENY');
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
    header('Cache-Control: no-store');
    ini_set('display_errors', '0');
    $sessionStarted = session_start([
        'use_strict_mode' => true,
        'use_only_cookies' => true,
        'cookie_httponly' => true,
        'cookie_secure' => getenv('APP_HTTPS') === '1',
        'cookie_samesite' => 'Lax',
    ]);
    if (!$sessionStarted) {
        fail_request(503, 'Sesi belum tersedia. Hubungi petugas perpustakaan.');
    }
    if (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > 1800) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    $_SESSION['last_activity'] = time();
}

function fail_request(int $status, string $message): void {
    http_response_code($status);
    if (str_contains($_SERVER['SCRIPT_NAME'] ?? '', 'process_visit.php')) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => $message]);
    } else {
        echo htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
    exit;
}

function require_admin(): void {
    if (!empty($_SESSION['admin_logged_in'])) {
        global $pdo;
        require_once __DIR__ . '/../config.php';
        $stmt = $pdo->prepare('SELECT id, username, password FROM admin WHERE id = ?');
        $stmt->execute([$_SESSION['admin_id'] ?? 0]);
        $admin = $stmt->fetch();
        $stamp = $_SESSION['admin_auth_stamp'] ?? '';
        if ($admin && is_string($stamp) && hash_equals(hash('sha256', $admin['password']), $stamp)) {
            $_SESSION['admin_username'] = $admin['username'];
            return;
        }
        $_SESSION = [];
        session_regenerate_id(true);
    }
    header('Location: ' . (str_contains($_SERVER['SCRIPT_NAME'], '/admin/') ? 'login.php' : 'admin/login.php'));
    exit;
}

function csrf_token(): string {
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function require_csrf(): void {
    $token = $_POST['csrf'] ?? null;
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        fail_request(403, 'Sesi formulir kedaluwarsa. Muat ulang halaman dan coba lagi.');
    }
}

function require_kiosk(): void {
    $allowed = explode(',', getenv('APP_KIOSK_ALLOWED_IPS') ?: '127.0.0.1,::1');
    $allowed = array_map('trim', $allowed);
    if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', $allowed, true)) {
        fail_request(403, 'Pencatatan hanya tersedia di perangkat perpustakaan yang diizinkan. Hubungi petugas.');
    }
}

function post_text(string $key, int $max, bool $required = true): string {
    $value = $_POST[$key] ?? '';
    if (!is_string($value) || strlen(trim($value)) > $max || ($required && trim($value) === '')) {
        throw new InvalidArgumentException('Kolom ' . $key . ' wajib diisi dengan panjang yang sesuai.');
    }
    return trim($value);
}

function record_id($value): int {
    if (!is_string($value) || !preg_match('/^[1-9][0-9]*$/D', $value)
        || filter_var($value, FILTER_VALIDATE_INT) === false) {
        fail_request(422, 'ID data tidak valid.');
    }
    return (int)$value;
}

function sanitize($data): string {
    // Simpan teks asli; lakukan escaping sesuai konteks saat menampilkan.
    return trim((string)$data);
}

function formatDate($date): string { return date('d/m/Y', strtotime($date)); }
function formatTime($time): string { return date('H:i', strtotime($time)); }

function csv_cell($value): string {
    $value = (string)($value ?? '');
    return preg_match('/^[\s\x00-\x1f]*[=+\-@]/u', $value) ? "'" . $value : $value;
}

function audit_event(string $event): void {
    error_log('library_audit ' . json_encode([
        'event' => $event,
        'admin_id' => $_SESSION['admin_id'] ?? null,
        'time' => date(DATE_ATOM),
    ]));
}

function rate_limit(PDO $pdo, string $bucket, int $limit, int $seconds): void {
    $key = hash('sha256', $bucket . ':' . ($_SERVER['REMOTE_ADDR'] ?? 'local'));
    $pdo->prepare('DELETE FROM request_limits WHERE expires_at < ?')->execute([time()]);
    $pdo->prepare('INSERT INTO request_limits (bucket, hits, expires_at) VALUES (?, 1, ?) ON DUPLICATE KEY UPDATE hits = hits + 1')
        ->execute([$key, time() + $seconds]);
    $stmt = $pdo->prepare('SELECT hits FROM request_limits WHERE bucket = ?');
    $stmt->execute([$key]);
    if ((int)$stmt->fetchColumn() > $limit) {
        header('Retry-After: ' . $seconds);
        fail_request(429, 'Terlalu banyak percobaan. Silakan tunggu sebelum mencoba lagi.');
    }
}

function visit_filters(array $query): array {
    $conditions = [];
    $params = [];
    foreach (['date_from' => '>=', 'date_to' => '<='] as $key => $operator) {
        $date = $query[$key] ?? '';
        if (!is_string($date)) throw new InvalidArgumentException('Tanggal tidak valid.');
        if ($date !== '') {
            $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
            if (!$parsed || $parsed->format('Y-m-d') !== $date) throw new InvalidArgumentException('Tanggal tidak valid.');
            $conditions[] = "visit_date $operator ?";
            $params[] = $date;
        }
    }
    if (!empty($query['date_from']) && !empty($query['date_to']) && $query['date_from'] > $query['date_to']) {
        throw new InvalidArgumentException('Tanggal awal tidak boleh melebihi tanggal akhir.');
    }
    foreach (['visitor_type' => ['student', 'guest'], 'activity' => ['membaca', 'meminjam', 'berkunjung']] as $key => $allowed) {
        $value = $query[$key] ?? '';
        if ($value !== '') {
            if (!in_array($value, $allowed, true)) throw new InvalidArgumentException('Filter tidak valid.');
            $conditions[] = ($key === 'visitor_type' ? 'type' : $key) . ' = ?';
            $params[] = $value;
        }
    }
    $search = $query['search'] ?? '';
    if (!is_string($search) || strlen($search) > 200) throw new InvalidArgumentException('Pencarian terlalu panjang.');
    if ($search !== '') {
        $conditions[] = '(nama LIKE ? OR nipd LIKE ? OR kelas LIKE ? OR alamat LIKE ?)';
        array_push($params, ...array_fill(0, 4, '%' . $search . '%'));
    }
    return [$conditions ? 'WHERE ' . implode(' AND ', $conditions) : '', $params];
}

function student_filters(array $query): array {
    $conditions = $params = [];
    foreach (['kelas' => 20, 'jurusan' => 50, 'search' => 200] as $field => $max) {
        $value = $query[$field] ?? '';
        if (!is_string($value) || strlen($value) > $max) throw new InvalidArgumentException('Filter siswa tidak valid.');
        if ($value === '') continue;
        if ($field === 'search') {
            $conditions[] = '(nipd LIKE ? OR nama LIKE ? OR kelas LIKE ? OR jurusan LIKE ?)';
            array_push($params, ...array_fill(0, 4, '%' . $value . '%'));
        } else {
            $conditions[] = $field . ' = ?';
            $params[] = $value;
        }
    }
    return [$conditions ? 'WHERE ' . implode(' AND ', $conditions) : '', $params];
}
