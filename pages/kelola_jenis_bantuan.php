<?php
// Halaman kelola jenis bantuan (khusus superadmin)
session_start();
require_once '../config/koneksi.php';

if (!isLoggedIn() || getUserRole() !== 'superadmin') {
    redirect('login.php');
}

$error = '';
$success = '';

// Handle tambah/edit/hapus
try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        $nama = trim($_POST['nama'] ?? '');
        if ($action === 'add') {
            if ($nama === '') throw new Exception('Nama jenis bantuan wajib diisi.');
            $stmt = $pdo->prepare('INSERT INTO jenis_bantuan (nama) VALUES (?)');
            $stmt->execute([$nama]);
            $success = 'Jenis bantuan berhasil ditambahkan.';
        } elseif ($action === 'edit') {
            $id = intval($_POST['id'] ?? 0);
            if ($id <= 0 || $nama === '') throw new Exception('Data tidak valid.');
            $stmt = $pdo->prepare('UPDATE jenis_bantuan SET nama = ? WHERE id = ?');
            $stmt->execute([$nama, $id]);
            $success = 'Jenis bantuan berhasil diubah.';
        } elseif ($action === 'delete') {
            $id = intval($_POST['id'] ?? 0);
            if ($id <= 0) throw new Exception('Data tidak valid.');
            $stmt = $pdo->prepare('DELETE FROM jenis_bantuan WHERE id = ?');
            $stmt->execute([$id]);
            $success = 'Jenis bantuan berhasil dihapus.';
        }
    }
} catch (Exception $e) {
    $error = $e->getMessage();
}

// Ambil semua jenis bantuan
$stmt = $pdo->query('SELECT * FROM jenis_bantuan ORDER BY nama ASC');
$list = $stmt->fetchAll();

?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kelola Jenis Bantuan</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .container { max-width: 600px; margin: 40px auto; background: #fff; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.07); padding: 32px; }
        h1 { margin-bottom: 24px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 24px; }
        th, td { padding: 10px 12px; border-bottom: 1px solid #eee; }
        th { background: #f5f5f5; }
        .form-inline { display: flex; gap: 8px; }
        .form-inline input { flex: 1; }
        .btn { padding: 8px 16px; border-radius: 8px; border: none; cursor: pointer; font-weight: 600; }
        .btn-primary { background: #FBC02D; color: #fff; }
        .btn-danger { background: #C62828; color: #fff; }
        .btn-secondary { background: #F5F5F5; color: #333; }
    </style>
</head>
<body>
<div class="container">
    <h1>Kelola Jenis Bantuan</h1>
    <?php if ($error): ?><div class="alert error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
    <form method="post" class="form-inline" style="margin-bottom:18px;">
        <input type="hidden" name="action" value="add">
        <input name="nama" placeholder="Jenis bantuan baru" required>
        <button class="btn btn-primary">Tambah</button>
    </form>
    <table>
        <thead>
            <tr><th>Nama</th><th style="width:120px;">Aksi</th></tr>
        </thead>
        <tbody>
        <?php foreach ($list as $row): ?>
            <tr>
                <td>
                    <form method="post" class="form-inline" style="gap:4px;">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                        <input name="nama" value="<?php echo htmlspecialchars($row['nama']); ?>" required>
                        <button class="btn btn-secondary">Simpan</button>
                    </form>
                </td>
                <td>
                    <form method="post" onsubmit="return confirm('Hapus jenis bantuan ini?')">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                        <button class="btn btn-danger">Hapus</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <a href="data_warga.php" class="btn btn-secondary">Kembali ke Data Warga</a>
</div>
</body>
</html>
