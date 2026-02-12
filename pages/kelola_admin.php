<?php
session_start();
require_once '../config/koneksi.php';

// Superadmin and admin_kabupaten may manage users
if (!isLoggedIn() || !in_array(getUserRole(), ['superadmin', 'admin_kabupaten'], true)) {
    redirect('login.php');
}

$user = getCurrentUser();
$currentRole = getUserRole();
$currentKabupatenId = $user['id_kabupaten'] ?? null;
$roleLabel = $currentRole === 'admin_kabupaten' ? 'Admin Kabupaten' : 'Superadmin';
$dashboardLink = $currentRole === 'admin_kabupaten' ? 'dashboard_kabupaten.php' : 'dashboard_superadmin.php';
$themePrimary = $currentRole === 'admin_kabupaten' ? '#1976D2' : '#FBC02D';
$themePrimaryLight = $currentRole === 'admin_kabupaten' ? '#2196F3' : '#FFF9C4';
$error = '';
$success = '';

// Handle create / edit / delete actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    try {
        if ($action === 'add_admin') {
            $username = sanitize($_POST['username'] ?? '');
            $email = sanitize($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $nama = sanitize($_POST['nama_lengkap'] ?? '');
            $role = sanitize($_POST['role'] ?? '');
            $id_kabupaten = !empty($_POST['id_kabupaten']) ? intval($_POST['id_kabupaten']) : null;
            $id_kecamatan = !empty($_POST['id_kecamatan']) ? intval($_POST['id_kecamatan']) : null;
            $id_desa = !empty($_POST['id_desa']) ? intval($_POST['id_desa']) : null;

            if (empty($username) || empty($email) || empty($password) || empty($nama) || empty($role)) {
                throw new Exception('Semua field wajib diisi (kecuali wilayah jika tidak relevan).');
            }

            if ($currentRole === 'admin_kabupaten') {
                if (!in_array($role, ['admin_kecamatan', 'admin_desa'], true)) {
                    throw new Exception('Admin kabupaten hanya dapat membuat admin kecamatan atau admin desa.');
                }
                if (empty($currentKabupatenId)) {
                    throw new Exception('Akun Anda belum terhubung ke kabupaten.');
                }
                $id_kabupaten = (int) $currentKabupatenId;

                if ($role === 'admin_kecamatan') {
                    if (empty($id_kecamatan)) {
                        throw new Exception('Pilih kecamatan untuk admin kecamatan.');
                    }
                    $checkKec = $pdo->prepare('SELECT id FROM kecamatan WHERE id = ? AND id_kabupaten = ?');
                    $checkKec->execute([$id_kecamatan, $id_kabupaten]);
                    if (!$checkKec->fetch()) {
                        throw new Exception('Kecamatan tidak sesuai dengan kabupaten Anda.');
                    }
                    $id_desa = null;
                }

                if ($role === 'admin_desa') {
                    if (empty($id_kecamatan) || empty($id_desa)) {
                        throw new Exception('Pilih kecamatan dan desa untuk admin desa.');
                    }
                    $checkKec = $pdo->prepare('SELECT id FROM kecamatan WHERE id = ? AND id_kabupaten = ?');
                    $checkKec->execute([$id_kecamatan, $id_kabupaten]);
                    if (!$checkKec->fetch()) {
                        throw new Exception('Kecamatan tidak sesuai dengan kabupaten Anda.');
                    }
                    $checkDesa = $pdo->prepare('SELECT id FROM desa WHERE id = ? AND id_kecamatan = ?');
                    $checkDesa->execute([$id_desa, $id_kecamatan]);
                    if (!$checkDesa->fetch()) {
                        throw new Exception('Desa tidak sesuai dengan kecamatan yang dipilih.');
                    }
                }
            }

            // Insert
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password, nama_lengkap, role, id_kabupaten, id_kecamatan, id_desa) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt->execute([$username, $email, $hash, $nama, $role, $id_kabupaten, $id_kecamatan, $id_desa]);
            $success = 'Admin baru berhasil dibuat.';

        } elseif ($action === 'edit_admin') {
            $editId = intval($_POST['id'] ?? 0);
            $email = sanitize($_POST['email'] ?? '');
            $nama = sanitize($_POST['nama_lengkap'] ?? '');
            $role = sanitize($_POST['role'] ?? '');
            $id_kabupaten = !empty($_POST['id_kabupaten']) ? intval($_POST['id_kabupaten']) : null;
            $id_kecamatan = !empty($_POST['id_kecamatan']) ? intval($_POST['id_kecamatan']) : null;
            $id_desa = !empty($_POST['id_desa']) ? intval($_POST['id_desa']) : null;
            $password = $_POST['password'] ?? '';

            if ($editId <= 0) throw new Exception('ID admin tidak valid.');

            if ($currentRole === 'admin_kabupaten') {
                if (!in_array($role, ['admin_kecamatan', 'admin_desa'], true)) {
                    throw new Exception('Admin kabupaten hanya dapat mengubah admin kecamatan atau admin desa.');
                }
                if (empty($currentKabupatenId)) {
                    throw new Exception('Akun Anda belum terhubung ke kabupaten.');
                }
                $id_kabupaten = (int) $currentKabupatenId;

                $checkTarget = $pdo->prepare("SELECT id FROM users WHERE id = ? AND role IN ('admin_kecamatan','admin_desa') AND id_kabupaten = ?");
                $checkTarget->execute([$editId, $id_kabupaten]);
                if (!$checkTarget->fetch()) {
                    throw new Exception('Anda tidak berhak mengubah user ini.');
                }

                if ($role === 'admin_kecamatan') {
                    if (empty($id_kecamatan)) {
                        throw new Exception('Pilih kecamatan untuk admin kecamatan.');
                    }
                    $checkKec = $pdo->prepare('SELECT id FROM kecamatan WHERE id = ? AND id_kabupaten = ?');
                    $checkKec->execute([$id_kecamatan, $id_kabupaten]);
                    if (!$checkKec->fetch()) {
                        throw new Exception('Kecamatan tidak sesuai dengan kabupaten Anda.');
                    }
                    $id_desa = null;
                }

                if ($role === 'admin_desa') {
                    if (empty($id_kecamatan) || empty($id_desa)) {
                        throw new Exception('Pilih kecamatan dan desa untuk admin desa.');
                    }
                    $checkKec = $pdo->prepare('SELECT id FROM kecamatan WHERE id = ? AND id_kabupaten = ?');
                    $checkKec->execute([$id_kecamatan, $id_kabupaten]);
                    if (!$checkKec->fetch()) {
                        throw new Exception('Kecamatan tidak sesuai dengan kabupaten Anda.');
                    }
                    $checkDesa = $pdo->prepare('SELECT id FROM desa WHERE id = ? AND id_kecamatan = ?');
                    $checkDesa->execute([$id_desa, $id_kecamatan]);
                    if (!$checkDesa->fetch()) {
                        throw new Exception('Desa tidak sesuai dengan kecamatan yang dipilih.');
                    }
                }
            }

            if (!empty($password)) {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET email = ?, password = ?, nama_lengkap = ?, role = ?, id_kabupaten = ?, id_kecamatan = ?, id_desa = ? WHERE id = ?");
                $stmt->execute([$email, $hash, $nama, $role, $id_kabupaten, $id_kecamatan, $id_desa, $editId]);
            } else {
                $stmt = $pdo->prepare("UPDATE users SET email = ?, nama_lengkap = ?, role = ?, id_kabupaten = ?, id_kecamatan = ?, id_desa = ? WHERE id = ?");
                $stmt->execute([$email, $nama, $role, $id_kabupaten, $id_kecamatan, $id_desa, $editId]);
            }
            $success = 'Data admin berhasil diperbarui.';

        } elseif ($action === 'delete_admin') {
            $delId = intval($_POST['id'] ?? 0);
            if ($delId <= 0) throw new Exception('ID admin tidak valid.');
            if ($delId == $user['id']) throw new Exception('Anda tidak dapat menghapus akun Anda sendiri.');

            // Prevent deleting other superadmins accidentally
            $check = $pdo->prepare("SELECT role, username, nama_lengkap, id_kabupaten FROM users WHERE id = ?");
            $check->execute([$delId]);
            $r = $check->fetch();
            if ($r && $r['role'] === 'superadmin') throw new Exception('Tidak diperkenankan menghapus user dengan role superadmin.');
            if ($currentRole === 'admin_kabupaten') {
                if (!in_array($r['role'] ?? '', ['admin_kecamatan', 'admin_desa'], true)) {
                    throw new Exception('Anda hanya dapat menghapus admin kecamatan atau admin desa.');
                }
                if ((int) ($r['id_kabupaten'] ?? 0) !== (int) $currentKabupatenId) {
                    throw new Exception('Anda tidak berhak menghapus user ini.');
                }
            }

            // perform delete
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$delId]);

            // insert audit log (non-fatal)
            try {
                $log = $pdo->prepare("INSERT INTO audit_logs (actor_id, target_user_id, field_changed, old_value, new_value, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $ip = $_SERVER['REMOTE_ADDR'] ?? null;
                $ua = $_SERVER['HTTP_USER_AGENT'] ?? null;
                $oldVal = isset($r['role']) ? $r['role'] : '';
                $log->execute([
                    $user['id'],
                    $delId,
                    'deleted_user',
                    $oldVal,
                    'deleted',
                    $ip,
                    $ua
                ]);
            } catch (Exception $e) {
                // ignore audit errors
            }

            $success = 'Admin berhasil dihapus.';
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$baseSql = "SELECT u.*, kab.nama_kabupaten, kec.nama_kecamatan, des.nama_desa FROM users u
            LEFT JOIN kabupaten kab ON u.id_kabupaten = kab.id
            LEFT JOIN kecamatan kec ON u.id_kecamatan = kec.id
            LEFT JOIN desa des ON u.id_desa = des.id";
$params = [];
if ($currentRole === 'admin_kabupaten') {
    $baseSql .= " WHERE u.role IN ('admin_kecamatan','admin_desa') AND u.id_kabupaten = ?";
    $params[] = $currentKabupatenId;
} else {
    $baseSql .= " WHERE u.role != 'superadmin'";
}
$baseSql .= " ORDER BY u.role, u.nama_lengkap";
$stmt = $pdo->prepare($baseSql);
$stmt->execute($params);
$admins = $stmt->fetchAll();

// Get wilayah lists for select inputs
if ($currentRole === 'admin_kabupaten') {
    $kabStmt = $pdo->prepare('SELECT id, nama_kabupaten FROM kabupaten WHERE id = ?');
    $kabStmt->execute([$currentKabupatenId]);
    $kabupatenList = $kabStmt->fetchAll();

    $kecStmt = $pdo->prepare('SELECT id, id_kabupaten, nama_kecamatan FROM kecamatan WHERE id_kabupaten = ? ORDER BY nama_kecamatan');
    $kecStmt->execute([$currentKabupatenId]);
    $kecamatanList = $kecStmt->fetchAll();

    $desaStmt = $pdo->prepare('SELECT d.id, d.id_kecamatan, d.nama_desa FROM desa d JOIN kecamatan k ON d.id_kecamatan = k.id WHERE k.id_kabupaten = ? ORDER BY d.nama_desa');
    $desaStmt->execute([$currentKabupatenId]);
    $desaList = $desaStmt->fetchAll();
} else {
    $kabStmt = $pdo->query('SELECT id, nama_kabupaten FROM kabupaten ORDER BY nama_kabupaten');
    $kabupatenList = $kabStmt->fetchAll();
    $kecStmt = $pdo->query('SELECT id, id_kabupaten, nama_kecamatan FROM kecamatan ORDER BY nama_kecamatan');
    $kecamatanList = $kecStmt->fetchAll();
    $desaStmt = $pdo->query('SELECT id, id_kecamatan, nama_desa FROM desa ORDER BY nama_desa');
    $desaList = $desaStmt->fetchAll();
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Kelola Admin - Pusat Pelayanan Pengaduan Sosial</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .dashboard-wrapper {
            min-height: 100vh;
            background: #F5F5F5;
        }

        .sidebar {
            width: 280px;
            background: white;
            box-shadow: 2px 0 10px rgba(0,0,0,0.05);
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            overflow-y: auto;
        }

        .sidebar-header {
            background: linear-gradient(135deg, <?php echo $themePrimary; ?> 0%, <?php echo $themePrimaryLight; ?> 100%);
            color: white;
            padding: 25px;
        }

        .sidebar-user {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .sidebar-avatar {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: rgba(255,255,255,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }

        .sidebar-user-info h4 {
            font-size: 1rem;
            margin-bottom: 4px;
        }

        .sidebar-user-info span {
            font-size: 0.8rem;
            opacity: 0.9;
        }

        .sidebar-nav {
            padding: 15px 0;
        }

        .sidebar-nav a {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 20px;
            color: #424242;
            text-decoration: none;
            border-left: 3px solid transparent;
            transition: all 0.2s ease;
        }

        .sidebar-nav a:hover {
            background: #F5F5F5;
        }

        .sidebar-nav a.active {
            background: #E3F2FD;
            color: <?php echo $themePrimary; ?>;
            border-left-color: <?php echo $themePrimary; ?>;
            font-weight: 600;
        }

        .main-content {
            margin-left: 280px;
            padding: 30px;
            background: #F5F5F5;
        }

        .page-header {
            background: white;
            border-radius: 16px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .page-header h1 {
            font-size: 1.75rem;
            color: #212121;
            margin-bottom: 6px;
        }

        .page-header p {
            color: #757575;
        }

        .card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }

        .card-header {
            padding: 18px 22px;
            border-bottom: 1px solid #E0E0E0;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .card-body {
            padding: 22px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .form-group label {
            font-weight: 600;
            color: #424242;
            font-size: 0.9rem;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px 14px;
            border: 2px solid #E0E0E0;
            border-radius: 10px;
            font-size: 0.95rem;
            font-family: inherit;
            transition: all 0.2s ease;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: <?php echo $themePrimary; ?>;
        }

        .form-span-2 {
            grid-column: span 2;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 16px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 0.9rem;
            cursor: pointer;
            border: none;
            transition: all 0.2s ease;
            text-decoration: none;
        }

        .btn-primary {
            background: <?php echo $themePrimary; ?>;
            color: white;
        }

        .btn-primary:hover {
            opacity: 0.9;
        }

        .btn-secondary {
            background: #F5F5F5;
            color: #424242;
        }

        .btn-secondary:hover {
            background: #EEEEEE;
        }

        .btn-danger {
            background: #FFEBEE;
            color: #C62828;
        }

        .btn-danger:hover {
            background: #FFCDD2;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table th,
        .data-table td {
            padding: 14px 16px;
            text-align: left;
            border-bottom: 1px solid #E0E0E0;
        }

        .data-table th {
            background: #F5F5F5;
            font-weight: 600;
            color: #616161;
            font-size: 0.85rem;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .data-table tbody tr:hover {
            background: #FAFAFA;
        }

        .actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .alert {
            padding: 14px 18px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .alert.error {
            background: #FFEBEE;
            color: #C62828;
            border-left: 4px solid #D32F2F;
        }

        .alert.success {
            background: #FFF9C4;
            color: #FFA000;
            border-left: 4px solid #FBC02D;
        }

        @media (max-width: 1024px) {
            .sidebar {
                position: static;
                width: 100%;
                height: auto;
            }

            .main-content {
                margin-left: 0;
            }
        }

        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }

            .form-span-2 {
                grid-column: span 1;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <aside class="sidebar">
            <div class="sidebar-header">
                <div class="sidebar-user">
                    <div class="sidebar-avatar">👤</div>
                    <div class="sidebar-user-info">
                        <h4><?php echo htmlspecialchars($user['nama_lengkap']); ?></h4>
                        <span><?php echo htmlspecialchars($roleLabel); ?></span>
                    </div>
                </div>
            </div>
            <nav class="sidebar-nav">
                <a href="<?php echo $dashboardLink; ?>">
                    <span>📊</span> Dashboard
                </a>
                <a href="kelola_admin.php" class="active">
                    <span>👥</span> Kelola Admin
                </a>
                <a href="kelola_pengaduan.php">
                    <span>📋</span> Kelola Pengaduan
                </a>
                <a href="data_warga.php">
                    <span>👤</span> Data Warga
                </a>
                <a href="laporan.php">
                    <span>📈</span> Laporan
                </a>
                <a href="audit_logs.php">
                    <span>📝</span> Audit Log
                </a>
                <a href="logout.php">
                    <span>🚪</span> Logout
                </a>
            </nav>
        </aside>

        <main class="main-content">
            <div class="page-header">
                <h1>Kelola Admin</h1>
                <p>Kelola admin kecamatan dan admin desa dengan mudah.</p>
            </div>

            <?php if ($error): ?>
                <div class="alert error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header">
                    <span>➕ Tambah Admin Baru</span>
                </div>
                <div class="card-body">
                    <form method="post">
                        <input type="hidden" name="action" value="add_admin">
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Username</label>
                                <input name="username" required>
                            </div>
                            <div class="form-group">
                                <label>Email</label>
                                <input name="email" type="email" required>
                            </div>
                            <div class="form-group">
                                <label>Password</label>
                                <input name="password" type="password" required>
                            </div>
                            <div class="form-group">
                                <label>Nama Lengkap</label>
                                <input name="nama_lengkap" required>
                            </div>
                            <div class="form-group">
                                <label>Role</label>
                                <select name="role" required>
                                    <?php if ($currentRole === 'superadmin'): ?>
                                        <option value="admin_kabupaten">Admin Kabupaten</option>
                                        <option value="admin_kecamatan">Admin Kecamatan</option>
                                        <option value="admin_desa">Admin Desa</option>
                                        <option value="pemohon">Pemohon</option>
                                    <?php else: ?>
                                        <option value="admin_kecamatan">Admin Kecamatan</option>
                                        <option value="admin_desa">Admin Desa</option>
                                    <?php endif; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Kabupaten (opsional)</label>
                                <select name="id_kabupaten" <?php echo $currentRole === 'admin_kabupaten' ? 'disabled' : ''; ?>>
                                    <option value="">-</option>
                                    <?php foreach ($kabupatenList as $k): ?>
                                        <option value="<?php echo $k['id']; ?>" <?php echo ($currentRole === 'admin_kabupaten') ? 'selected' : ''; ?>><?php echo htmlspecialchars($k['nama_kabupaten']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if ($currentRole === 'admin_kabupaten' && !empty($currentKabupatenId)): ?>
                                    <input type="hidden" name="id_kabupaten" value="<?php echo (int) $currentKabupatenId; ?>">
                                <?php endif; ?>
                            </div>
                            <div class="form-group">
                                <label>Kecamatan (opsional)</label>
                                <select name="id_kecamatan">
                                    <option value="">-</option>
                                    <?php foreach ($kecamatanList as $kc): ?>
                                        <option value="<?php echo $kc['id']; ?>"><?php echo htmlspecialchars($kc['nama_kecamatan']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Desa (opsional)</label>
                                <select name="id_desa">
                                    <option value="">-</option>
                                    <?php foreach ($desaList as $d): ?>
                                        <option value="<?php echo $d['id']; ?>"><?php echo htmlspecialchars($d['nama_desa']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group form-span-2">
                                <button class="btn btn-primary">Buat Admin</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <span>📋 Daftar Admin</span>
                </div>
                <div class="card-body" style="padding: 0;">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Nama</th>
                                <th>Username</th>
                                <th>Role</th>
                                <th>Wilayah</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($admins as $a): ?>
                                <tr>
                                    <td><?php echo $a['id']; ?></td>
                                    <td><?php echo htmlspecialchars($a['nama_lengkap']); ?></td>
                                    <td><?php echo htmlspecialchars($a['username']); ?></td>
                                    <td><?php echo htmlspecialchars($a['role']); ?></td>
                                    <td><?php echo htmlspecialchars(($a['nama_desa'] ? $a['nama_desa'].', ' : '') . ($a['nama_kecamatan'] ? $a['nama_kecamatan'].', ' : '') . ($a['nama_kabupaten'] ?? '')); ?></td>
                                    <td class="actions">
                                        <form method="post" style="display:inline">
                                            <input type="hidden" name="action" value="delete_admin">
                                            <input type="hidden" name="id" value="<?php echo $a['id']; ?>">
                                            <button class="btn btn-danger" onclick="return confirm('Hapus admin ini?')">Hapus</button>
                                        </form>
                                        <form method="post" action="kelola_admin_edit.php" style="display:inline">
                                            <input type="hidden" name="id" value="<?php echo $a['id']; ?>">
                                            <button class="btn btn-secondary">Edit</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</body>
</html>