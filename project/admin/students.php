<?php
session_start();
require_once '../config.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

$message = '';
$error = '';

// Handle delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM students WHERE id = ?");
        $stmt->execute([$id]);
        $message = "Data siswa berhasil dihapus.";
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Handle add/edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $nipd = sanitize($_POST['nipd']);
    $nama = sanitize($_POST['nama']);
    $kelas = sanitize($_POST['kelas']);
    $jurusan = sanitize($_POST['jurusan']);
    $angkatan = sanitize($_POST['angkatan']);
    
    try {
        if ($id > 0) {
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
        $error = "Error: " . $e->getMessage();
    }
}

// Get student for edit
$edit_student = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM students WHERE id = ?");
    $stmt->execute([$id]);
    $edit_student = $stmt->fetch();
}

// Get all students
$search = $_GET['search'] ?? '';
$where = '';
$params = [];

if ($search) {
    $where = "WHERE nipd LIKE ? OR nama LIKE ? OR kelas LIKE ? OR jurusan LIKE ?";
    $params = ["%$search%", "%$search%", "%$search%", "%$search%"];
}

$stmt = $pdo->prepare("SELECT * FROM students $where ORDER BY nama ASC");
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
            <h1>👥 Data Siswa</h1>
        </div>
    </div>

    <div class="admin-container">
        <div class="nav">
            <a href="dashboard.php">Dashboard</a>
            <a href="students.php" class="active">Data Siswa</a>
            <a href="visits.php">Data Kunjungan</a>
            <a href="reports.php">Laporan</a>
            <a href="import.php">Import Data</a>
        </div>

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
                <h3>Daftar Siswa (<?php echo count($students); ?> siswa)</h3>
                <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                    <form method="GET" style="display: flex; gap: 10px;">
                        <input type="text" name="search" placeholder="Cari siswa..." class="form-control" 
                               value="<?php echo htmlspecialchars($search); ?>" style="width: 200px;">
                        <button type="submit" class="btn btn-primary">Cari</button>
                        <?php if ($search): ?>
                            <a href="students.php" class="btn btn-secondary">Reset</a>
                        <?php endif; ?>
                    </form>
                    <a href="../export.php?type=students" class="btn btn-success">Export Excel</a>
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
                                <a href="?delete=<?php echo $student['id']; ?>" class="btn btn-danger" style="padding: 5px 10px; font-size: 12px;" 
                                   onclick="return confirmDelete(<?php echo $student['id']; ?>, '<?php echo htmlspecialchars($student['nama']); ?>')">Hapus</a>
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
        </div>
    </div>

    <script src="../assets/script.js"></script>
</body>
</html>