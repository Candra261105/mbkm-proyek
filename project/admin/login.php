<?php
require_once '../includes/bootstrap.php';
require_once '../config.php';

if (isset($_SESSION['admin_logged_in'])) {
    require_admin();
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    rate_limit($pdo, 'login', 10, 900);
    $username = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $stmt = $pdo->prepare('SELECT id, username, password FROM admin WHERE username = ?');
    $stmt->execute([substr($username, 0, 50)]);
    $admin = $stmt->fetch();
    // Hash dummy agar jalur akun yang tidak ada tetap menjalankan password_verify.
    $hash = $admin['password'] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
    $verified = password_verify(substr($password, 0, 73), $hash);
    if ($verified && $admin && strlen($password) <= 72 && strlen($username) <= 50) {
        session_regenerate_id(true);
        unset($_SESSION['csrf']);
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_auth_stamp'] = hash('sha256', $admin['password']);
        $_SESSION['admin_username'] = $username;
        audit_event('login_success');
        header('Location: dashboard.php');
        exit;
    } else {
        $error = 'Username atau password salah';
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin - Sistem Kunjungan Perpustakaan</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <a class="school-brand" href="../"><img src="../assets/brand/logo-yapensu.jpg" alt="Lambang SMK Yapensu Sungailiat" width="44" height="58"><span><strong>SMK YAPENSU</strong><span>Sungailiat, Bangka</span></span></a>
                <h1>Ruang petugas.</h1>
                <p>Masuk untuk mengelola kunjungan dan data perpustakaan.</p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="username">Username:</label>
                    <input type="text" id="username" name="username" class="form-control" required maxlength="50" autocomplete="username">
                </div>
                <div class="form-group">
                    <label for="password">Password:</label>
                    <input type="password" id="password" name="password" class="form-control" required maxlength="72" autocomplete="current-password">
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%;">Login</button>
            </form>

            <div class="back-link">
                <a href="../">← Kembali ke Halaman Utama</a>
            </div>

        </div>
    </div>
</body>
</html>
