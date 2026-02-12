<?php
session_start();
require_once '../config/koneksi.php';

// Accessible to superadmin, admin_kabupaten, admin_kecamatan, and admin_desa only
if (!isLoggedIn() || !in_array(getUserRole(), ['superadmin', 'admin_kabupaten', 'admin_kecamatan', 'admin_desa'], true)) {
    redirect('login.php');
}

$user = getCurrentUser();
$role = $user['role'] ?? getUserRole();
$roleLabel = $role === 'admin_kabupaten' ? 'Admin Kabupaten' : ($role === 'admin_kecamatan' ? 'Admin Kecamatan' : ($role === 'admin_desa' ? 'Admin Desa' : 'Superadmin'));
$dashboardLink = $role === 'superadmin' ? 'dashboard_superadmin.php' : ($role === 'admin_kabupaten' ? 'dashboard_kabupaten.php' : ($role === 'admin_kecamatan' ? 'dashboard_kecamatan.php' : 'dashboard_desa.php'));
$themePrimary = $role === 'superadmin' ? '#FBC02D' : ($role === 'admin_kabupaten' ? '#1976D2' : ($role === 'admin_kecamatan' ? '#F57C00' : '#7B1FA2'));
$themePrimaryLight = $role === 'superadmin' ? '#FFF9C4' : ($role === 'admin_kabupaten' ? '#2196F3' : ($role === 'admin_kecamatan' ? '#FF9800' : '#9C27B0'));
$scopeKabupaten = null;
$scopeKecamatan = null;
$scopeDesa = null;
$locationLabel = '';
$error = '';
$success = '';
$rows = [];

$bantuanTypes = [];
$stmtJenis = $pdo->query('SELECT nama FROM jenis_bantuan ORDER BY nama ASC');
while ($rowJenis = $stmtJenis->fetch()) {
    $bantuanTypes[] = $rowJenis['nama'];
}

if ($role === 'admin_kabupaten' && !empty($user['id_kabupaten'])) {
    $kabStmt = $pdo->prepare('SELECT nama_kabupaten FROM kabupaten WHERE id = ?');
    $kabStmt->execute([$user['id_kabupaten']]);
    $scopeKabupaten = $kabStmt->fetchColumn() ?: null;
} elseif ($role === 'admin_kecamatan' && !empty($user['id_kecamatan'])) {
    $kecStmt = $pdo->prepare('SELECT k.nama_kecamatan, kab.nama_kabupaten FROM kecamatan k JOIN kabupaten kab ON k.id_kabupaten = kab.id WHERE k.id = ?');
    $kecStmt->execute([$user['id_kecamatan']]);
    $kecRow = $kecStmt->fetch();
    if ($kecRow) {
        $scopeKecamatan = $kecRow['nama_kecamatan'];
        $scopeKabupaten = $kecRow['nama_kabupaten'];
    }
} elseif ($role === 'admin_desa' && !empty($user['id_desa'])) {
    $desaStmt = $pdo->prepare('SELECT d.nama_desa, k.nama_kecamatan, kab.nama_kabupaten FROM desa d JOIN kecamatan k ON d.id_kecamatan = k.id JOIN kabupaten kab ON k.id_kabupaten = kab.id WHERE d.id = ?');
    $desaStmt->execute([$user['id_desa']]);
    $desaRow = $desaStmt->fetch();
    if ($desaRow) {
        $scopeDesa = $desaRow['nama_desa'];
        $scopeKecamatan = $desaRow['nama_kecamatan'];
        $scopeKabupaten = $desaRow['nama_kabupaten'];
    }
}

if ($scopeDesa || $scopeKecamatan || $scopeKabupaten) {
    $parts = array_filter([$scopeDesa, $scopeKecamatan, $scopeKabupaten]);
    $locationLabel = implode(', ', $parts);
}

// Handle CSV export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    try {
        $exportWhere = [];
        $exportParams = [];
        if ($role === 'admin_kabupaten' && $scopeKabupaten) { $exportWhere[] = 'kabupaten = ?'; $exportParams[] = $scopeKabupaten; }
        if ($role === 'admin_kecamatan' && $scopeKecamatan) { $exportWhere[] = 'kecamatan = ?'; $exportParams[] = $scopeKecamatan; }
        if ($role === 'admin_desa' && $scopeDesa) { $exportWhere[] = 'desa = ?'; $exportParams[] = $scopeDesa; }
        $exportSql = 'SELECT * FROM penerima_bantuan';
        if ($exportWhere) {
            $exportSql .= ' WHERE ' . implode(' AND ', $exportWhere);
        }
        $exportSql .= ' ORDER BY created_at DESC';
        $stmt = $pdo->prepare($exportSql);
        $stmt->execute($exportParams);
        $rows = $stmt->fetchAll();
        
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=penerima_bantuan_' . date('YmdHis') . '.csv');
        
        $output = fopen('php://output', 'w');
        fputcsv($output, ['id', 'nik', 'kk', 'nama', 'alamat', 'rt_rw', 'desa', 'kecamatan', 'kabupaten', 'jenis_bantuan', 'keterangan', 'created_by', 'created_at', 'updated_at']);
        
        foreach ($rows as $r) {
            fputcsv($output, [$r['id'], $r['nik'], $r['kk'], $r['nama'], $r['alamat'], $r['rt_rw'], $r['desa'], $r['kecamatan'], $r['kabupaten'], $r['jenis_bantuan'], $r['keterangan'], $r['created_by'], $r['created_at'], $r['updated_at']]);
        }
        fclose($output);
        exit;
    } catch (Exception $e) {
        // fallthrough to normal page
    }
}

// Handle actions: add / edit / delete
try {
    // Ensure table exists — queries will throw if not
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
        $action = $_POST['action'];
        if ($action === 'add') {
            $nik = sanitize($_POST['nik'] ?? '');
            $kk = sanitize($_POST['kk'] ?? '');
            $nama = sanitize($_POST['nama'] ?? '');
            $alamat = sanitize($_POST['alamat'] ?? '');
            $jenis = sanitize($_POST['jenis_bantuan'] ?? '');
            $keterangan = sanitize($_POST['keterangan'] ?? '');

            if ($role === 'admin_kabupaten' && empty($scopeKabupaten)) throw new Exception('Kabupaten Anda belum terhubung.');
            if ($role === 'admin_kecamatan' && empty($scopeKecamatan)) throw new Exception('Kecamatan Anda belum terhubung.');
            if ($role === 'admin_desa' && empty($scopeDesa)) throw new Exception('Desa Anda belum terhubung.');

            $kabupatenVal = $role === 'superadmin' ? null : $scopeKabupaten;
            $kecamatanVal = ($role === 'admin_kecamatan' || $role === 'admin_desa') ? $scopeKecamatan : null;
            $desaVal = $role === 'admin_desa' ? $scopeDesa : null;

            if (empty($nik) || empty($nama) || empty($jenis)) throw new Exception('NIK, Nama dan Jenis bantuan wajib diisi.');
            if (!preg_match('/^\d{16}$/', $nik)) throw new Exception('NIK harus 16 digit angka.');
            $dup = $pdo->prepare('SELECT id FROM penerima_bantuan WHERE nik = ? LIMIT 1');
            $dup->execute([$nik]);
            if ($dup->fetch()) throw new Exception('NIK sudah terdaftar.');
            $ins = $pdo->prepare("INSERT INTO penerima_bantuan (nik, kk, nama, alamat, jenis_bantuan, keterangan, kabupaten, kecamatan, desa, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $ins->execute([$nik, $kk, $nama, $alamat, $jenis, $keterangan, $kabupatenVal, $kecamatanVal, $desaVal, $user['id']]);
            $newId = $pdo->lastInsertId();
            $success = 'Penerima bantuan berhasil ditambahkan.';

            // audit log (if table exists)
            try {
                $log = $pdo->prepare("INSERT INTO audit_logs (actor_id, target_user_id, field_changed, old_value, new_value, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $ip = $_SERVER['REMOTE_ADDR'] ?? null;
                $ua = $_SERVER['HTTP_USER_AGENT'] ?? null;
                $log->execute([$user['id'], $newId, 'create_penerima', '', $jenis, $ip, $ua]);
            } catch (Exception $e) {}

        } elseif ($action === 'edit') {
            $id = intval($_POST['id'] ?? 0);
            if ($id <= 0) throw new Exception('ID tidak valid.');
            $nik = sanitize($_POST['nik'] ?? '');
            $kk = sanitize($_POST['kk'] ?? '');
            $nama = sanitize($_POST['nama'] ?? '');
            $alamat = sanitize($_POST['alamat'] ?? '');
            $jenis = sanitize($_POST['jenis_bantuan'] ?? '');
            $keterangan = sanitize($_POST['keterangan'] ?? '');

            if (empty($nik) || empty($nama) || empty($jenis)) throw new Exception('NIK, Nama dan Jenis bantuan wajib diisi.');
            if (!preg_match('/^\d{16}$/', $nik)) throw new Exception('NIK harus 16 digit angka.');

            // capture old jenis for audit
            $old = $pdo->prepare("SELECT jenis_bantuan, kabupaten, kecamatan, desa FROM penerima_bantuan WHERE id = ?");
            $old->execute([$id]);
            $oldRow = $old->fetch();
            if (!$oldRow) throw new Exception('Data tidak ditemukan.');
            if ($role === 'admin_kabupaten' && $scopeKabupaten && $oldRow['kabupaten'] !== $scopeKabupaten) throw new Exception('Anda tidak berhak mengubah data ini.');
            if ($role === 'admin_kecamatan' && $scopeKecamatan && $oldRow['kecamatan'] !== $scopeKecamatan) throw new Exception('Anda tidak berhak mengubah data ini.');
            if ($role === 'admin_desa' && $scopeDesa && $oldRow['desa'] !== $scopeDesa) throw new Exception('Anda tidak berhak mengubah data ini.');
            $oldJenis = $oldRow['jenis_bantuan'] ?? '';

            $kabupatenVal = $oldRow['kabupaten'] ?? null;
            $kecamatanVal = $oldRow['kecamatan'] ?? null;
            $desaVal = $oldRow['desa'] ?? null;
            if ($role === 'admin_kabupaten') {
                $kabupatenVal = $scopeKabupaten;
            } elseif ($role === 'admin_kecamatan') {
                $kabupatenVal = $scopeKabupaten;
                $kecamatanVal = $scopeKecamatan;
            } elseif ($role === 'admin_desa') {
                $kabupatenVal = $scopeKabupaten;
                $kecamatanVal = $scopeKecamatan;
                $desaVal = $scopeDesa;
            }

            $upd = $pdo->prepare("UPDATE penerima_bantuan SET nik = ?, kk = ?, nama = ?, alamat = ?, jenis_bantuan = ?, keterangan = ?, kabupaten = ?, kecamatan = ?, desa = ?, updated_at = NOW() WHERE id = ?");
            $upd->execute([$nik, $kk, $nama, $alamat, $jenis, $keterangan, $kabupatenVal, $kecamatanVal, $desaVal, $id]);
            $success = 'Data penerima berhasil diperbarui.';

            if ($oldJenis !== $jenis) {
                try {
                    $log = $pdo->prepare("INSERT INTO audit_logs (actor_id, target_user_id, field_changed, old_value, new_value, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
                    $ua = $_SERVER['HTTP_USER_AGENT'] ?? null;
                    $log->execute([$user['id'], $id, 'jenis_bantuan', $oldJenis, $jenis, $ip, $ua]);
                } catch (Exception $e) {}
            }

        } elseif ($action === 'delete') {
            $id = intval($_POST['id'] ?? 0);
            if ($id <= 0) throw new Exception('ID tidak valid.');

            $t = $pdo->prepare("SELECT jenis_bantuan, kabupaten, kecamatan, desa FROM penerima_bantuan WHERE id = ?");
            $t->execute([$id]);
            $tr = $t->fetch();
            if (!$tr) throw new Exception('Data tidak ditemukan.');
            if ($role === 'admin_kabupaten' && $scopeKabupaten && $tr['kabupaten'] !== $scopeKabupaten) throw new Exception('Anda tidak berhak menghapus data ini.');
            if ($role === 'admin_kecamatan' && $scopeKecamatan && $tr['kecamatan'] !== $scopeKecamatan) throw new Exception('Anda tidak berhak menghapus data ini.');
            if ($role === 'admin_desa' && $scopeDesa && $tr['desa'] !== $scopeDesa) throw new Exception('Anda tidak berhak menghapus data ini.');
            $oldJenis = $tr['jenis_bantuan'] ?? '';

            $d = $pdo->prepare("DELETE FROM penerima_bantuan WHERE id = ?");
            $d->execute([$id]);
            $success = 'Data penerima berhasil dihapus.';

            try {
                $log = $pdo->prepare("INSERT INTO audit_logs (actor_id, target_user_id, field_changed, old_value, new_value, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $ip = $_SERVER['REMOTE_ADDR'] ?? null;
                $ua = $_SERVER['HTTP_USER_AGENT'] ?? null;
                $log->execute([$user['id'], $id, 'deleted_penerima', $oldJenis, 'deleted', $ip, $ua]);
            } catch (Exception $e) {}
        }
    }

    // Fetch list with optional filter/search
    $filterJenis = sanitize($_GET['jenis'] ?? '');
    $q = sanitize($_GET['q'] ?? '');
    $page = max(1, (int)($_GET['page'] ?? 1));
    $perPage = 10;
    $offset = ($page - 1) * $perPage;
    $where = [];
    $params = [];
    if ($filterJenis) { $where[] = 'jenis_bantuan = ?'; $params[] = $filterJenis; }
    if ($q) { $where[] = '(nik LIKE ? OR kk LIKE ? OR nama LIKE ?)'; $params[] = "%$q%"; $params[] = "%$q%"; $params[] = "%$q%"; }
    if ($role === 'admin_kabupaten' && $scopeKabupaten) { $where[] = 'kabupaten = ?'; $params[] = $scopeKabupaten; }
    if ($role === 'admin_kecamatan' && $scopeKecamatan) { $where[] = 'kecamatan = ?'; $params[] = $scopeKecamatan; }
    if ($role === 'admin_desa' && $scopeDesa) { $where[] = 'desa = ?'; $params[] = $scopeDesa; }
    $whereSql = count($where) ? ('WHERE ' . implode(' AND ', $where)) : '';

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM penerima_bantuan $whereSql");
    $countStmt->execute($params);
    $totalRows = (int) $countStmt->fetchColumn();
    $totalPages = max(1, (int) ceil($totalRows / $perPage));
    if ($page > $totalPages) {
        $page = $totalPages;
        $offset = ($page - 1) * $perPage;
    }

    $limit = (int) $perPage;
    $offset = (int) $offset;
    $listSql = "SELECT * FROM penerima_bantuan $whereSql ORDER BY created_at DESC LIMIT $limit OFFSET $offset";
    $stmt = $pdo->prepare($listSql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

} catch (PDOException $e) {
    $rows = [];
    $code = $e->getCode();
    $message = $e->getMessage();
    if ($code === '42S02' || stripos($message, 'penerima_bantuan') !== false && stripos($message, 'doesn') !== false) {
        $error = 'Tabel `penerima_bantuan` belum dibuat. Jalankan migration db/create_penerima_bantuan.sql';
    } else {
        $error = $message;
    }
} catch (Exception $e) {
    $error = $e->getMessage();
}

?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Data Warga Penerima Bantuan</title>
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
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .page-header h1 {
            font-size: 1.75rem;
            color: #212121;
            margin-bottom: 6px;
        }

        .page-header p {
            color: #757575;
        }

        .page-header .location-badge {
            padding: 8px 12px;
            background: <?php echo $role === 'superadmin' ? '#FFF8E1' : ($role === 'admin_kabupaten' ? '#E3F2FD' : ($role === 'admin_kecamatan' ? '#FFF3E0' : '#F3E5F5')); ?>;
            border-radius: 999px;
            color: <?php echo $themePrimary; ?>;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-top: 10px;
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
            flex-wrap: wrap;
        }

        .card-body {
            padding: 22px;
        }

        .card-body.no-padding {
            padding: 0;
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

        .btn-group {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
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
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 14px;
            border: 2px solid #E0E0E0;
            border-radius: 10px;
            font-size: 0.95rem;
            font-family: inherit;
            transition: all 0.2s ease;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: <?php echo $themePrimary; ?>;
        }

        .form-span-2 {
            grid-column: span 2;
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

        .table-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            padding: 16px;
            border-top: 1px solid #E0E0E0;
        }

        .pagination a,
        .pagination span {
            min-width: 36px;
            height: 36px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0 10px;
            font-weight: 600;
            font-size: 0.85rem;
            text-decoration: none;
        }

        .pagination a {
            background: #F5F5F5;
            color: #424242;
        }

        .pagination a:hover {
            background: #EEEEEE;
        }

        .pagination .active {
            background: <?php echo $themePrimary; ?>;
            color: white;
        }

        .pagination .disabled {
            opacity: 0.5;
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
            background: #FFF8E1;
            color: #FBC02D;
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
                    <div class="sidebar-avatar">U</div>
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
                <?php if (in_array($role, ['superadmin', 'admin_kabupaten'], true)): ?>
                    <a href="kelola_admin.php">
                        <span>👥</span> Kelola Admin
                    </a>
                <?php endif; ?>
                <a href="kelola_pengaduan.php">
                    <span>📋</span> Kelola Pengaduan
                </a>
                <a href="data_warga.php" class="active">
                    <span>👤</span> Data Warga
                </a>
                <a href="laporan.php">
                    <span>📈</span> Laporan
                </a>
                <?php if ($role === 'superadmin'): ?>
                    <a href="audit_logs.php">
                        <span>📝</span> Audit Log
                    </a>
                <?php endif; ?>
                <a href="logout.php">
                    <span>🚪</span> Logout
                </a>
            </nav>
        </aside>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1>Data Warga Penerima Bantuan</h1>
                    <p>Kelola data penerima bantuan sosial per wilayah.</p>
                </div>
                <?php if (!empty($locationLabel)): ?>
                    <span class="location-badge">
                        📍 <?php echo htmlspecialchars($locationLabel); ?>
                    </span>
                <?php endif; ?>
            </div>

            <?php if ($error): ?><div class="alert error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
            <?php if ($success): ?><div class="alert success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

            <div class="card">
                <div class="card-header">
                    <span>Aksi Cepat</span>
                </div>
                <div class="card-body">
                    <div class="btn-group">
                        <a class="btn btn-primary" href="#add-form" onclick="document.getElementById('add-form').scrollIntoView()">Tambah Penerima</a>
                        <a class="btn btn-secondary" href="import_penerima.php">Import CSV</a>
                        <a class="btn btn-secondary" href="?export=csv">Export CSV</a>
                        <a class="btn btn-secondary" href="laporan_penerima.php">Laporan</a>
                        <?php if ($role === 'superadmin'): ?>
                            <a class="btn btn-secondary" href="audit_logs.php">Audit Log</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <span>Filter Data</span>
                </div>
                <div class="card-body">
                    <form method="get" class="form-grid">
                        <div class="form-group">
                            <label>Jenis Bantuan</label>
                            <select name="jenis">
                                <option value="">- Semua -</option>
                                <?php foreach ($bantuanTypes as $b): ?>
                                    <option value="<?php echo htmlspecialchars($b); ?>" <?php if($filterJenis===$b) echo 'selected'; ?>><?php echo htmlspecialchars($b); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Pencarian (NIK/Nama/KK)</label>
                            <input name="q" value="<?php echo htmlspecialchars($q ?? ''); ?>">
                        </div>
                        <div class="form-group form-span-2">
                            <div class="btn-group">
                                <button class="btn btn-primary">Filter</button>
                                <a class="btn btn-secondary" href="data_warga.php">Reset</a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <span>Daftar Penerima</span>
                </div>
                <div class="card-body no-padding">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>NIK</th>
                                <th>KK</th>
                                <th>Nama</th>
                                <th>Jenis</th>
                                <th>Alamat</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $r): ?>
                                <tr>
                                    <td><?php echo $r['id']; ?></td>
                                    <td><?php echo htmlspecialchars($r['nik']); ?></td>
                                    <td><?php echo htmlspecialchars($r['kk'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($r['nama']); ?></td>
                                    <td><?php echo htmlspecialchars($r['jenis_bantuan']); ?></td>
                                    <td><?php echo htmlspecialchars($r['alamat']); ?></td>
                                    <td class="table-actions">
                                        <form method="post" style="display:inline">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $r['id']; ?>">
                                            <button class="btn btn-danger" onclick="return confirm('Hapus data ini?')">Hapus</button>
                                        </form>
                                        <a class="btn btn-secondary" href="?edit=<?php echo $r['id']; ?>#edit-form">Edit</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php if ($totalPages > 1): ?>
                        <?php
                            $queryBase = $_GET;
                        ?>
                        <div class="pagination">
                            <?php
                                $prevPage = max(1, $page - 1);
                                $nextPage = min($totalPages, $page + 1);
                                $queryBase['page'] = $prevPage;
                            ?>
                            <a href="?<?php echo htmlspecialchars(http_build_query($queryBase)); ?>" class="<?php echo $page === 1 ? 'disabled' : ''; ?>">«</a>
                            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                                <?php $queryBase['page'] = $p; ?>
                                <?php if ($p === $page): ?>
                                    <span class="active"><?php echo $p; ?></span>
                                <?php else: ?>
                                    <a href="?<?php echo htmlspecialchars(http_build_query($queryBase)); ?>"><?php echo $p; ?></a>
                                <?php endif; ?>
                            <?php endfor; ?>
                            <?php
                                $queryBase['page'] = $nextPage;
                            ?>
                            <a href="?<?php echo htmlspecialchars(http_build_query($queryBase)); ?>" class="<?php echo $page === $totalPages ? 'disabled' : ''; ?>">»</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div id="add-form" class="card">
                <div class="card-header">
                    <span>Tambah Penerima</span>
                </div>
                <div class="card-body">
                    <form method="post">
                        <input type="hidden" name="action" value="add">
                        <div class="form-grid">
                            <div class="form-group">
                                <label>NIK (16 digit)</label>
                                <input name="nik" pattern="\d{16}" title="NIK harus 16 digit angka" required>
                            </div>
                            <div class="form-group">
                                <label>KK (Nomor Kartu Keluarga)</label>
                                <input name="kk">
                            </div>
                            <div class="form-group">
                                <label>Nama</label>
                                <input name="nama" required>
                            </div>
                            <div class="form-group">
                                <label>Jenis Bantuan</label>
                                <select name="jenis_bantuan" required>
                                    <?php foreach ($bantuanTypes as $b): ?>
                                        <option value="<?php echo htmlspecialchars($b); ?>"><?php echo htmlspecialchars($b); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group form-span-2">
                                <label>Alamat</label>
                                <textarea name="alamat"></textarea>
                            </div>
                            <div class="form-group form-span-2">
                                <label>Keterangan</label>
                                <input name="keterangan">
                            </div>
                            <div class="form-group form-span-2">
                                <button class="btn btn-primary">Simpan</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <?php if (!empty($_GET['edit'])):
                $editId = intval($_GET['edit']);
                $editWhere = ['id = ?'];
                $editParams = [$editId];
                if ($role === 'admin_kabupaten' && $scopeKabupaten) { $editWhere[] = 'kabupaten = ?'; $editParams[] = $scopeKabupaten; }
                if ($role === 'admin_kecamatan' && $scopeKecamatan) { $editWhere[] = 'kecamatan = ?'; $editParams[] = $scopeKecamatan; }
                if ($role === 'admin_desa' && $scopeDesa) { $editWhere[] = 'desa = ?'; $editParams[] = $scopeDesa; }
                $eStmt = $pdo->prepare('SELECT * FROM penerima_bantuan WHERE ' . implode(' AND ', $editWhere));
                $eStmt->execute($editParams);
                $e = $eStmt->fetch();
                if ($e): ?>
                <div id="edit-form" class="card">
                    <div class="card-header">
                        <span>Edit Penerima</span>
                    </div>
                    <div class="card-body">
                        <form method="post">
                            <input type="hidden" name="action" value="edit">
                            <input type="hidden" name="id" value="<?php echo $e['id']; ?>">
                            <div class="form-grid">
                                <div class="form-group">
                                    <label>NIK (16 digit)</label>
                                    <input name="nik" pattern="\d{16}" title="NIK harus 16 digit angka" value="<?php echo htmlspecialchars($e['nik']); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>KK (Nomor Kartu Keluarga)</label>
                                    <input name="kk" value="<?php echo htmlspecialchars($e['kk'] ?? ''); ?>">
                                </div>
                                <div class="form-group">
                                    <label>Nama</label>
                                    <input name="nama" value="<?php echo htmlspecialchars($e['nama']); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Jenis Bantuan</label>
                                    <select name="jenis_bantuan" required>
                                        <?php foreach ($bantuanTypes as $b): ?>
                                            <option value="<?php echo htmlspecialchars($b); ?>" <?php if($e['jenis_bantuan']===$b) echo 'selected'; ?>><?php echo htmlspecialchars($b); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group form-span-2">
                                    <label>Alamat</label>
                                    <textarea name="alamat"><?php echo htmlspecialchars($e['alamat']); ?></textarea>
                                </div>
                                <div class="form-group form-span-2">
                                    <label>Keterangan</label>
                                    <input name="keterangan" value="<?php echo htmlspecialchars($e['keterangan']); ?>">
                                </div>
                                <div class="form-group form-span-2">
                                    <button class="btn btn-primary">Simpan Perubahan</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                <?php endif; endif; ?>
        </main>
    </div>
</body>
</html>