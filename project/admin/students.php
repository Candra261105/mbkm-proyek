<?php
require_once '../includes/bootstrap.php';
require_admin();
require_once '../config.php';
try { [$where, $params] = student_filters($_GET); }
catch (InvalidArgumentException $e) { fail_request(422, $e->getMessage()); }
$search = $_GET['search'] ?? '';
$edit_id = isset($_GET['edit']) ? record_id($_GET['edit']) : null;

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

$message = '';
$error = '';

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') require_csrf();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    $id = record_id($_POST['delete']);
    try {
        $stmt = $pdo->prepare("DELETE FROM students WHERE id = ?");
        $stmt->execute([$id]);
        if ($stmt->rowCount() === 0) fail_request(404, 'Data siswa tidak ditemukan.');
        audit_event('student_delete');
        $message = "Data siswa berhasil dihapus.";
    } catch (Exception $e) {
        error_log($e->getMessage());
        $error = "Data gagal dihapus. Hubungi petugas.";
    }
}

// Handle add/edit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['delete'])) {
    $id = isset($_POST['id']) ? record_id($_POST['id']) : 0;
    try {
        $nipd = post_text('nipd', 20);
        $nama = post_text('nama', 100);
        $kelas = post_text('kelas', 20);
        $jurusan = post_text('jurusan', 50);
        $angkatan = post_text('angkatan', 10, false);
        if ($id > 0) {
            $exists = $pdo->prepare('SELECT id FROM students WHERE id = ?');
            $exists->execute([$id]);
            if (!$exists->fetchColumn()) fail_request(404, 'Data siswa tidak ditemukan.');
            // Update
            $stmt = $pdo->prepare("UPDATE students SET nipd = ?, nama = ?, kelas = ?, jurusan = ?, angkatan = ? WHERE id = ?");
            $stmt->execute([$nipd, $nama, $kelas, $jurusan, $angkatan, $id]);
            $message = "Data siswa berhasil diupdate.";
        } else {
            // Insert
            $stmt = $pdo->prepare("INSERT INTO students (nipd, nama, kelas, jurusan, angkatan) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$nipd, $nama, $kelas, $jurusan, $angkatan]);
            $message = "Data siswa berhasil ditambahkan.";
        }
    } catch (Exception $e) {
        error_log($e->getMessage());
        $error = $e instanceof InvalidArgumentException ? $e->getMessage() : "Data gagal disimpan. Periksa NIPD yang mungkin sudah digunakan.";
    }
}

// Get student for edit
$edit_student = null;
if ($edit_id !== null) {
    $id = $edit_id;
    $stmt = $pdo->prepare("SELECT * FROM students WHERE id = ?");
    $stmt->execute([$id]);
    $edit_student = $stmt->fetch();
    if (!$edit_student) fail_request(404, 'Data siswa tidak ditemukan.');
}

// Get all students
$classes = $pdo->query('SELECT DISTINCT kelas FROM students ORDER BY kelas')->fetchAll(PDO::FETCH_COLUMN);
$majors = $pdo->query('SELECT DISTINCT jurusan FROM students ORDER BY jurusan')->fetchAll(PDO::FETCH_COLUMN);

$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM students $where");
$count_stmt->execute($params);
$total_students = (int)$count_stmt->fetchColumn();
$page = max(1, min((int)($_GET['page'] ?? 1), max(1, (int)ceil($total_students / 20))));
$offset = ($page - 1) * 20;
$stmt = $pdo->prepare("SELECT * FROM students $where ORDER BY nama ASC LIMIT 20 OFFSET $offset");
$stmt->execute($params);
$students = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Siswa - Sistem Kunjungan Perpustakaan</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body style="background: #f5f5f5;">
    <div class="admin-header">
        <div class="admin-container">
            <h1>Data siswa.</h1>
        </div>
    </div>

    <div class="admin-container">
        <?php require '../includes/navigation.php'; ?>

        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <!-- Form Add/Edit -->
        <div class="card">
            <h3><?php echo $edit_student ? 'Edit' : 'Tambah'; ?> Data Siswa</h3>
            <form method="POST">
                <?= csrf_field() ?>
                <?php if ($edit_student): ?>
                    <input type="hidden" name="id" value="<?php echo $edit_student['id']; ?>">
                <?php endif; ?>
                
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
                    <div class="form-group">
                        <label for="nipd">NIPD:</label>
                        <input type="text" id="nipd" name="nipd" class="form-control" required 
                               value="<?php echo $edit_student ? htmlspecialchars($edit_student['nipd']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label for="nama">Nama:</label>
                        <input type="text" id="nama" name="nama" class="form-control" required 
                               value="<?php echo $edit_student ? htmlspecialchars($edit_student['nama']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label for="kelas">Kelas:</label>
                        <input type="text" id="kelas" name="kelas" class="form-control" required 
                               value="<?php echo $edit_student ? htmlspecialchars($edit_student['kelas']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label for="jurusan">Jurusan:</label>
                        <input type="text" id="jurusan" name="jurusan" class="form-control" required 
                               value="<?php echo $edit_student ? htmlspecialchars($edit_student['jurusan']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label for="angkatan">Angkatan:</label>
                        <input type="text" id="angkatan" name="angkatan" class="form-control" 
                               value="<?php echo $edit_student ? htmlspecialchars($edit_student['angkatan']) : ''; ?>">
                    </div>
                </div>
                
                <div style="margin-top: 20px;">
                    <button type="submit" class="btn btn-primary">
                        <?php echo $edit_student ? 'Update' : 'Tambah'; ?> Data
                    </button>
                    <?php if ($edit_student): ?>
                        <a href="students.php" class="btn btn-secondary">Batal</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Search and List -->
        <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 15px;">
                <h3>Daftar Siswa (<?php echo $total_students; ?> siswa)</h3>
                <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                    <form method="GET" style="display: flex; gap: 10px;">
                        <?php foreach (['kelas' => $classes, 'jurusan' => $majors] as $field => $choices): ?>
                        <select name="<?= $field ?>" class="form-control" aria-label="Filter <?= $field ?>">
                            <option value="">Semua <?= $field ?></option>
                            <?php foreach ($choices as $choice): ?><option value="<?= htmlspecialchars($choice) ?>" <?= ($_GET[$field] ?? '') === $choice ? 'selected' : '' ?>><?= htmlspecialchars($choice) ?></option><?php endforeach; ?>
                        </select>
                        <?php endforeach; ?>
                        <input type="text" name="search" placeholder="Cari siswa..." class="form-control" 
                               value="<?php echo htmlspecialchars($search); ?>" style="width: 200px;">
                        <button type="submit" class="btn btn-primary">Cari</button>
                        <?php if ($search): ?>
                            <a href="students.php" class="btn btn-secondary">Reset</a>
                        <?php endif; ?>
                    </form>
                    <a href="../export.php?<?= htmlspecialchars(http_build_query(array_merge($_GET, ['type' => 'students']))) ?>" class="btn btn-success">Export CSV</a>
                </div>
            </div>

            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>NIPD</th>
                            <th>Nama</th>
                            <th>Kelas</th>
                            <th>Jurusan</th>
                            <th>Angkatan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $student): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($student['nipd']); ?></td>
                            <td><?php echo htmlspecialchars($student['nama']); ?></td>
                            <td><?php echo htmlspecialchars($student['kelas']); ?></td>
                            <td><?php echo htmlspecialchars($student['jurusan']); ?></td>
                            <td><?php echo htmlspecialchars($student['angkatan']); ?></td>
                            <td>
                                <a href="?edit=<?php echo $student['id']; ?>" class="btn btn-primary" style="padding: 5px 10px; font-size: 12px;">Edit</a>
                                <form method="post" style="display:inline">
                                    <?= csrf_field() ?>
                                    <button name="delete" value="<?= (int)$student['id'] ?>" data-delete-name="<?= htmlspecialchars($student['nama'], ENT_QUOTES, 'UTF-8') ?>" class="btn btn-danger" style="padding:5px 10px;font-size:12px">Hapus</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        
                        <?php if (empty($students)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 40px; color: #666;">
                                <?php echo $search ? 'Tidak ada data yang ditemukan.' : 'Belum ada data siswa.'; ?>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <p>Halaman <?= $page ?> dari <?= max(1, (int)ceil($total_students / 20)) ?>.
                <?php if ($page > 1): ?><a href="?<?= htmlspecialchars(http_build_query(array_merge($_GET, ['page' => $page - 1]))) ?>">Sebelumnya</a><?php endif; ?>
                <?php if ($page * 20 < $total_students): ?><a href="?<?= htmlspecialchars(http_build_query(array_merge($_GET, ['page' => $page + 1]))) ?>">Berikutnya</a><?php endif; ?>
            </p>
        </div>
    </div>

    <script src="../assets/script.js"></script>
</body>
</html>
