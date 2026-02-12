<?php
session_start();
require_once '../config/koneksi.php';

// Superadmin and admin_kabupaten may edit users
if (!isLoggedIn() || !in_array(getUserRole(), ['superadmin', 'admin_kabupaten'], true)) {
    redirect('login.php');
}

$currentUser = getCurrentUser();
$currentRole = getUserRole();
$currentKabupatenId = $currentUser['id_kabupaten'] ?? null;
$error = '';
$success = '';

$id = intval($_REQUEST['id'] ?? 0);
if ($id <= 0) {
    redirect('kelola_admin.php');
}

// Fetch target user
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$id]);
$target = $stmt->fetch();
if (!$target) {
    redirect('kelola_admin.php');
}

// Do not allow editing superadmin accounts here
if ($target['role'] === 'superadmin') {
    $error = 'Akun superadmin tidak dapat diedit melalui halaman ini.';
}

if ($currentRole === 'admin_kabupaten') {
    if (!in_array($target['role'], ['admin_kecamatan', 'admin_desa'], true)) {
        $error = 'Anda hanya dapat mengelola admin kecamatan atau admin desa.';
    }
    if ((int) ($target['id_kabupaten'] ?? 0) !== (int) $currentKabupatenId) {
        $error = 'Anda tidak berhak mengelola user di luar kabupaten Anda.';
    }
}

// Get wilayah lists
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

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_admin' && empty($error)) {
    try {
        $editId = intval($_POST['id'] ?? 0);
        if ($editId <= 0) throw new Exception('ID tidak valid.');

        $email = sanitize($_POST['email'] ?? '');
        $nama = sanitize($_POST['nama_lengkap'] ?? '');
        $role = sanitize($_POST['role'] ?? '');
        $id_kabupaten = !empty($_POST['id_kabupaten']) ? intval($_POST['id_kabupaten']) : null;
        $id_kecamatan = !empty($_POST['id_kecamatan']) ? intval($_POST['id_kecamatan']) : null;
        $id_desa = !empty($_POST['id_desa']) ? intval($_POST['id_desa']) : null;
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($nama) || empty($role)) {
            throw new Exception('Field nama, email, dan role wajib diisi.');
        }

        // If assigning superadmin role, require current superadmin confirmation
        if ($role === 'superadmin') {
            $confirm = $_POST['confirm_password'] ?? '';
            if (empty($confirm)) {
                throw new Exception('Untuk menetapkan role superadmin, masukkan password Anda untuk konfirmasi.');
            }
            if (!password_verify($confirm, $currentUser['password'])) {
                throw new Exception('Password konfirmasi salah.');
            }
        }

        if ($currentRole === 'admin_kabupaten') {
            if (!in_array($role, ['admin_kecamatan', 'admin_desa'], true)) {
                throw new Exception('Admin kabupaten hanya dapat mengubah admin kecamatan atau admin desa.');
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

        // Prepare for audit: capture old role
        $oldRole = $target['role'];

        // Update
        if (!empty($password)) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $upd = $pdo->prepare("UPDATE users SET email = ?, password = ?, nama_lengkap = ?, role = ?, id_kabupaten = ?, id_kecamatan = ?, id_desa = ? WHERE id = ?");
            $upd->execute([$email, $hash, $nama, $role, $id_kabupaten, $id_kecamatan, $id_desa, $editId]);
        } else {
            $upd = $pdo->prepare("UPDATE users SET email = ?, nama_lengkap = ?, role = ?, id_kabupaten = ?, id_kecamatan = ?, id_desa = ? WHERE id = ?");
            $upd->execute([$email, $nama, $role, $id_kabupaten, $id_kecamatan, $id_desa, $editId]);
        }

        $success = 'Data user berhasil diperbarui.';
        // If role changed, write audit log
        if ($oldRole !== $role) {
            try {
                $insertLog = $pdo->prepare("INSERT INTO audit_logs (actor_id, target_user_id, field_changed, old_value, new_value, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $ip = $_SERVER['REMOTE_ADDR'] ?? null;
                $ua = $_SERVER['HTTP_USER_AGENT'] ?? null;
                $insertLog->execute([
                    $currentUser['id'],
                    $editId,
                    'role',
                    $oldRole,
                    $role,
                    $ip,
                    $ua
                ]);
            } catch (Exception $e) {
                // non-fatal: don't block the main operation if logging fails
            }
        }

        // Refresh target data
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $target = $stmt->fetch();
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Edit User - Kelola Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>.container{padding:80px 30px}.form-row{margin-bottom:12px}</style>
</head>
<body>
    <div class="container">
        <h1>Edit User</h1>
        <?php if ($error): ?>
            <div class="alert error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="action" value="edit_admin">
            <input type="hidden" name="id" value="<?php echo $target['id']; ?>">

            <div class="form-row">
                <label>Username<br>
                    <input name="username" value="<?php echo htmlspecialchars($target['username']); ?>" disabled>
                </label>
            </div>

            <div class="form-row">
                <label>Nama Lengkap<br>
                    <input name="nama_lengkap" required value="<?php echo htmlspecialchars($target['nama_lengkap']); ?>">
                </label>
            </div>

            <div class="form-row">
                <label>Email<br>
                    <input name="email" type="email" required value="<?php echo htmlspecialchars($target['email']); ?>">
                </label>
            </div>

            <div class="form-row">
                <label>Role<br>
                    <select name="role" required onchange="toggleWilayahEdit(this.value)">
                        <?php if ($currentRole === 'superadmin'): ?>
                            <option value="admin_kabupaten" <?php echo $target['role']==='admin_kabupaten' ? 'selected' : ''; ?>>Admin Kabupaten</option>
                            <option value="admin_kecamatan" <?php echo $target['role']==='admin_kecamatan' ? 'selected' : ''; ?>>Admin Kecamatan</option>
                            <option value="admin_desa" <?php echo $target['role']==='admin_desa' ? 'selected' : ''; ?>>Admin Desa</option>
                            <option value="pemohon" <?php echo $target['role']==='pemohon' ? 'selected' : ''; ?>>Pemohon</option>
                            <option value="superadmin" <?php echo $target['role']==='superadmin' ? 'selected' : ''; ?>>Superadmin</option>
                        <?php else: ?>
                            <option value="admin_kecamatan" <?php echo $target['role']==='admin_kecamatan' ? 'selected' : ''; ?>>Admin Kecamatan</option>
                            <option value="admin_desa" <?php echo $target['role']==='admin_desa' ? 'selected' : ''; ?>>Admin Desa</option>
                        <?php endif; ?>
                    </select>
                </label>
            </div>

            <div class="form-row" id="kabupaten-group" style="display:none">
                <label>Kabupaten<br>
                    <select name="id_kabupaten" <?php echo $currentRole === 'admin_kabupaten' ? 'disabled' : ''; ?>>
                        <option value="">-</option>
                        <?php foreach ($kabupatenList as $k): ?>
                            <option value="<?php echo $k['id']; ?>" <?php echo ($target['id_kabupaten']==$k['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($k['nama_kabupaten']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>
            <?php if ($currentRole === 'admin_kabupaten' && !empty($currentKabupatenId)): ?>
                <input type="hidden" name="id_kabupaten" value="<?php echo (int) $currentKabupatenId; ?>">
            <?php endif; ?>

            <div class="form-row" id="kecamatan-group" style="display:none">
                <label>Kecamatan<br>
                    <select name="id_kecamatan">
                        <option value="">-</option>
                        <?php foreach ($kecamatanList as $kc): ?>
                            <option value="<?php echo $kc['id']; ?>" <?php echo ($target['id_kecamatan']==$kc['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($kc['nama_kecamatan']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>

            <div class="form-row" id="desa-group" style="display:none">
                <label>Desa<br>
                    <select name="id_desa">
                        <option value="">-</option>
                        <?php foreach ($desaList as $d): ?>
                            <option value="<?php echo $d['id']; ?>" <?php echo ($target['id_desa']==$d['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($d['nama_desa']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>

            <div class="form-row" id="confirm-password-group" style="display:none">
                <label>Konfirmasi Password Superadmin Anda<br>
                    <input type="password" name="confirm_password" placeholder="Masukkan password Anda untuk mengonfirmasi">
                </label>
            </div>

            <div class="form-row">
                <label>Password (biarkan kosong jika tidak ingin mengganti)<br>
                    <input name="password" type="password">
                </label>
            </div>

            <div style="margin-top:12px">
                <button class="btn btn-primary">Simpan</button>
                <a class="btn btn-secondary" href="kelola_admin.php">Batal</a>
            </div>
        </form>
    </div>

    <script>
        function toggleWilayahEdit(role){
            const kab=document.getElementById('kabupaten-group');
            const kec=document.getElementById('kecamatan-group');
            const desa=document.getElementById('desa-group');
            kab.style.display='none';kec.style.display='none';desa.style.display='none';
            if(role==='admin_kabupaten') kab.style.display='block';
                if(role==='admin_kecamatan'){ kab.style.display='block'; kec.style.display='block'; }
                if(role==='admin_desa'){ kab.style.display='block'; kec.style.display='block'; desa.style.display='block'; }
                // show confirm password when selecting superadmin
                const confirmGroup = document.getElementById('confirm-password-group');
                if(role==='superadmin'){
                    confirmGroup.style.display='block';
                } else {
                    confirmGroup.style.display='none';
                }
        }
        // Initialize visibility
        toggleWilayahEdit('<?php echo $target['role']; ?>');
    </script>
</body>
</html>