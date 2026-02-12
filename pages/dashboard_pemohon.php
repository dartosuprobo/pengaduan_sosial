<?php
session_start();
require_once '../config/koneksi.php';

// Check if user is logged in and has pemohon role
if (!isLoggedIn() || getUserRole() !== 'pemohon') {
    redirect('login.php');
}

$user = getCurrentUser();
$error = '';
$success = '';

// Get wilayah data
$kabupatenList = $pdo->query("SELECT * FROM kabupaten ORDER BY nama_kabupaten")->fetchAll();

// --- BARU: Ambil semua data Kecamatan dan Desa di awal ---
$allKecamatan = $pdo->query("SELECT * FROM kecamatan ORDER BY nama_kecamatan")->fetchAll();
$allDesa = $pdo->query("SELECT * FROM desa ORDER BY nama_desa")->fetchAll();

// Organisir data untuk memudahkan akses via JavaScript
$kecamatanByKabupaten = [];
foreach ($allKecamatan as $kec) {
    $kecamatanByKabupaten[$kec['id_kabupaten']][] = $kec;
}

$desaByKecamatan = [];
foreach ($allDesa as $desa) {
    $desaByKecamatan[$desa['id_kecamatan']][] = $desa;
}
// ---------------------------------------------------------

// Handle complaint submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] == 'submit_complaint') {
        $nama_pemohon = sanitize($_POST['nama_pemohon'] ?? '');
        $id_kabupaten = sanitize($_POST['id_kabupaten'] ?? '');
        $id_kecamatan = sanitize($_POST['id_kecamatan'] ?? '');
        $id_desa = sanitize($_POST['id_desa'] ?? '');
        $alamat_lengkap = sanitize($_POST['alamat_lengkap'] ?? '');
        $no_hp = sanitize($_POST['no_hp'] ?? '');
        $kategori_pengaduan = sanitize($_POST['kategori_pengaduan'] ?? '');
        $sub_kategori_pengaduan = sanitize($_POST['sub_kategori_pengaduan'] ?? '');
        $permasalahan = sanitize($_POST['permasalahan'] ?? '');
        
        // Validation
        if (empty($nama_pemohon) || empty($id_kabupaten) || empty($id_kecamatan) || empty($id_desa) || 
            empty($alamat_lengkap) || empty($no_hp) || empty($kategori_pengaduan) || empty($sub_kategori_pengaduan) || empty($permasalahan)) {
            $error = 'Semua field wajib diisi!';
        } else {
            // File upload handling
            $upload_dir = '../uploads/pengaduan/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $upload_ktp = '';
            $upload_kk = '';
            $upload_dokumen_lainnya = '';
            
            // Upload KTP
            if (isset($_FILES['upload_ktp']) && $_FILES['upload_ktp']['error'] == 0) {
                $ktp_ext = strtolower(pathinfo($_FILES['upload_ktp']['name'], PATHINFO_EXTENSION));
                $allowed_ext = ['jpg', 'jpeg', 'png', 'pdf'];
                if (in_array($ktp_ext, $allowed_ext) && $_FILES['upload_ktp']['size'] <= 5000000) {
                    $upload_ktp = 'ktp_' . $user['id'] . '_' . time() . '.' . $ktp_ext;
                    if (!move_uploaded_file($_FILES['upload_ktp']['tmp_name'], $upload_dir . $upload_ktp)) {
                        $error = 'Gagal mengunggah file KTP! Silakan coba lagi.';
                        $upload_ktp = '';
                    }
                } else {
                    $error = 'File KTP tidak valid! Maksimum 5MB dengan format JPG, PNG, atau PDF.';
                }
            }
            
            // Upload KK
            if (empty($error) && isset($_FILES['upload_kk']) && $_FILES['upload_kk']['error'] == 0) {
                $kk_ext = strtolower(pathinfo($_FILES['upload_kk']['name'], PATHINFO_EXTENSION));
                $allowed_ext = ['jpg', 'jpeg', 'png', 'pdf'];
                if (in_array($kk_ext, $allowed_ext) && $_FILES['upload_kk']['size'] <= 5000000) {
                    $upload_kk = 'kk_' . $user['id'] . '_' . time() . '.' . $kk_ext;
                    if (!move_uploaded_file($_FILES['upload_kk']['tmp_name'], $upload_dir . $upload_kk)) {
                        $error = 'Gagal mengunggah file KK! Silakan coba lagi.';
                        $upload_kk = '';
                    }
                } else {
                    $error = 'File KK tidak valid! Maksimum 5MB dengan format JPG, PNG, atau PDF.';
                }
            }
            
            // Upload Dokumen Lainnya
            if (empty($error) && isset($_FILES['upload_dokumen_lainnya']) && $_FILES['upload_dokumen_lainnya']['error'] == 0) {
                $dok_ext = strtolower(pathinfo($_FILES['upload_dokumen_lainnya']['name'], PATHINFO_EXTENSION));
                $allowed_ext = ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx'];
                if (in_array($dok_ext, $allowed_ext) && $_FILES['upload_dokumen_lainnya']['size'] <= 5000000) {
                    $upload_dokumen_lainnya = 'dok_' . $user['id'] . '_' . time() . '.' . $dok_ext;
                    if (!move_uploaded_file($_FILES['upload_dokumen_lainnya']['tmp_name'], $upload_dir . $upload_dokumen_lainnya)) {
                        $error = 'Gagal mengunggah file dokumen! Silakan coba lagi.';
                        $upload_dokumen_lainnya = '';
                    }
                } else {
                    $error = 'File dokumen tidak valid! Maksimum 5MB dengan format JPG, PNG, PDF, DOC, atau DOCX.';
                }
            }
            
            // Insert to database
            if (empty($error)) {
                try {
                    $insertStmt = $pdo->prepare("
                        INSERT INTO pengaduan (id_user, nama_pemohon, id_kabupaten, id_kecamatan, id_desa, 
                                              alamat_lengkap, no_hp, kategori_pengaduan, sub_kategori_pengaduan, permasalahan, 
                                              upload_ktp, upload_kk, upload_dokumen_lainnya) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $insertStmt->execute([
                        $user['id'], $nama_pemohon, $id_kabupaten, $id_kecamatan, $id_desa,
                        $alamat_lengkap, $no_hp, $kategori_pengaduan, $sub_kategori_pengaduan, $permasalahan,
                        $upload_ktp, $upload_kk, $upload_dokumen_lainnya
                    ]);
                    
                    $success = 'Pengaduan berhasil dikirim! Kami akan merespons dalam waktu 24 jam.';
                } catch (PDOException $e) {
                    $error = 'Terjadi kesalahan: ' . $e->getMessage();
                    // Log error untuk debugging
                    error_log('[INSERT PENGADUAN ERROR] ' . date('Y-m-d H:i:s') . ' - ' . $e->getMessage());
                }
            }
        }
    }
    
    // Handle complaint edit
    if ($_POST['action'] == 'edit_complaint') {
        $complaint_id = intval($_POST['complaint_id'] ?? 0);
        $edit_nama = sanitize($_POST['nama_pemohon'] ?? '');
        $edit_alamat = sanitize($_POST['alamat_lengkap'] ?? '');
        $edit_no_hp = sanitize($_POST['no_hp'] ?? '');
        $edit_kategori = sanitize($_POST['kategori_pengaduan'] ?? '');
        $edit_sub_kategori = sanitize($_POST['sub_kategori_pengaduan'] ?? '');
        $edit_permasalahan = sanitize($_POST['permasalahan'] ?? '');

        if ($complaint_id <= 0) {
            $error = 'ID pengaduan tidak valid.';
        } else {
            try {
                // Pastikan pengaduan milik user dan belum diproses
                $stmtStatus = $pdo->prepare("SELECT status_pengaduan FROM pengaduan WHERE id = ? AND id_user = ?");
                $stmtStatus->execute([$complaint_id, $user['id']]);
                $curStatus = $stmtStatus->fetchColumn();

                if (!$curStatus) {
                    $error = 'Pengaduan tidak ditemukan.';
                } elseif ($curStatus !== 'diterima') {
                    $error = 'Pengaduan sudah diproses, tidak dapat diubah.';
                } else {
                    $updateStmt = $pdo->prepare("UPDATE pengaduan SET nama_pemohon = ?, alamat_lengkap = ?, no_hp = ?, kategori_pengaduan = ?, sub_kategori_pengaduan = ?, permasalahan = ? WHERE id = ? AND id_user = ?");
                    $updateStmt->execute([$edit_nama, $edit_alamat, $edit_no_hp, $edit_kategori, $edit_sub_kategori, $edit_permasalahan, $complaint_id, $user['id']]);
                    $success = 'Perubahan pengaduan berhasil disimpan.';
                }
            } catch (PDOException $e) {
                $error = 'Gagal menyimpan perubahan: ' . $e->getMessage();
                error_log('[EDIT PENGADUAN ERROR] ' . $e->getMessage());
            }
        }
    }
}

// Get user's complaints
$stmt = $pdo->prepare("SELECT p.*, k.nama_kabupaten, kec.nama_kecamatan, d.nama_desa 
                       FROM pengaduan p 
                       LEFT JOIN kabupaten k ON p.id_kabupaten = k.id
                       LEFT JOIN kecamatan kec ON p.id_kecamatan = kec.id
                       LEFT JOIN desa d ON p.id_desa = d.id
                       WHERE p.id_user = ? 
                       ORDER BY p.tanggal_pengaduan DESC");
$stmt->execute([$user['id']]);
$complaints = $stmt->fetchAll();

// Fetch riwayat (history) for all complaints of this user to show tindak lanjut
$riwayatByPengaduan = [];
if (!empty($complaints)) {
    $ids = array_column($complaints, 'id');
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $riwayatStmt = $pdo->prepare("SELECT r.*, u.nama_lengkap as admin_nama FROM riwayat_pengaduan r LEFT JOIN users u ON r.id_admin = u.id WHERE r.id_pengaduan IN ($placeholders) ORDER BY r.created_at DESC");
    $riwayatStmt->execute($ids);
    $allRiwayat = $riwayatStmt->fetchAll();
    foreach ($allRiwayat as $r) {
        $riwayatByPengaduan[$r['id_pengaduan']][] = $r;
    }
}

// Get statistics
$totalComplaints = count($complaints);
$pendingComplaints = count(array_filter($complaints, fn($c) => $c['status_pengaduan'] == 'diterima' || $c['status_pengaduan'] == 'diproses'));
$completedComplaints = count(array_filter($complaints, fn($c) => $c['status_pengaduan'] == 'selesai'));
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Pemohon - Pusat Pelayanan Pengaduan Sosial</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .dashboard-wrapper {
            padding-top: 70px;
            min-height: 100vh;
            background: #F5F5F5;
        }
        
        .sidebar {
            background: white;
            box-shadow: 2px 0 10px rgba(0,0,0,0.05);
        }
        
        .sidebar-header {
            background: linear-gradient(135deg, #7B1FA2 0%, #9C27B0 100%);
            color: white;
            padding: 25px;
        }
        
        .sidebar-avatar {
            background: rgba(255,255,255,0.2);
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
            margin-bottom: 5px;
        }
        
        .page-header p {
            color: #757575;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 25px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .stat-card-icon {
            width: 60px;
            height: 60px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
        }
        
        .stat-card-icon.blue { background: #E3F2FD; color: #1976D2; }
        .stat-card-icon.orange { background: #FFF3E0; color: #F57C00; }
        .stat-card-icon.green { background: #FFF9C4; color: #FBC02D; }
        .stat-card-icon.purple { background: #F3E5F5; color: #7B1FA2; }
        
        .stat-card-info h3 {
            font-size: 1.75rem;
            color: #212121;
            line-height: 1;
        }
        
        .stat-card-info p {
            font-size: 0.875rem;
            color: #757575;
            margin-top: 5px;
        }
        
        .card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }
        
        .card-header {
            padding: 20px 25px;
            border-bottom: 1px solid #E0E0E0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .card-header h3 {
            font-size: 1.125rem;
            color: #212121;
        }
        
        .card-body {
            padding: 25px;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 20px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 0.9rem;
            cursor: pointer;
            border: none;
            transition: all 0.3s ease;
        }
        
        .btn-primary {
            background: #7B1FA2;
            color: white;
        }
        
        .btn-primary:hover {
            background: #6B1FA2;
        }
        
        .btn-secondary {
            background: #F5F5F5;
            color: #424242;
        }
        
        .btn-secondary:hover {
            background: #EEEEEE;
        }
        
        .btn-outline {
            background: transparent;
            color: #7B1FA2;
            border: 2px solid #7B1FA2;
        }
        
        .btn-outline:hover {
            background: #7B1FA2;
            color: white;
        }
        
        .btn-sm {
            padding: 8px 14px;
            font-size: 0.85rem;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #424242;
            font-size: 0.9rem;
        }
        
        .form-group label .required {
            color: #C62828;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 14px 18px;
            border: 2px solid #E0E0E0;
            border-radius: 10px;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            font-family: inherit;
            box-sizing: border-box;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #7B1FA2;
        }
        
        .form-group input:disabled {
            background: #F5F5F5;
            color: #757575;
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 120px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }
        
        .form-section {
            background: #F8F9FA;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .form-section-title {
            font-size: 1rem;
            color: #7B1FA2;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #E0E0E0;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .file-upload {
            position: relative;
            border: 2px dashed #E0E0E0;
            border-radius: 10px;
            padding: 30px;
            text-align: center;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        
        .file-upload:hover {
            border-color: #7B1FA2;
            background: #F8F9FA;
        }
        
        .file-upload input[type="file"] {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
        }
        
        .file-upload-icon {
            font-size: 48px;
            color: #BDBDBD;
            margin-bottom: 10px;
        }
        
        .file-upload p {
            color: #757575;
            margin-bottom: 5px;
        }
        
        .file-upload small {
            color: #9E9E9E;
        }
        
        .file-upload .file-name {
            margin-top: 10px;
            font-size: 0.85rem;
            color: #FBC02D;
            font-weight: 600;
        }
        
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .data-table th,
        .data-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #E0E0E0;
        }
        
        .data-table th {
            background: #F5F5F5;
            font-weight: 600;
            color: #616161;
            font-size: 0.85rem;
            text-transform: uppercase;
        }
        
        .data-table tbody tr:hover {
            background: #FAFAFA;
        }
        
        .status-badge {
            display: inline-block;
            padding: 6px 14px;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .status-badge.diterima { background: #E3F2FD; color: #1565C0; }
        .status-badge.diproses { background: #FFF3E0; color: #E65100; }
        .status-badge.diteruskan { background: #FCE4EC; color: #C2185B; }
        .status-badge.selesai { background: #FFF8E1; color: #FBC02D; }
        
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 2000;
            padding: 20px;
        }
        
        .modal-overlay.active {
            display: flex;
        }
        
        .modal {
            background: white;
            border-radius: 20px;
            max-width: 700px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .modal-header {
            padding: 25px;
            border-bottom: 1px solid #E0E0E0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: linear-gradient(135deg, #7B1FA2 0%, #9C27B0 100%);
            color: white;
            border-radius: 20px 20px 0 0;
        }
        
        .modal-header h3 {
            font-size: 1.25rem;
            color: white;
        }
        
        .modal-close {
            background: rgba(255,255,255,0.2);
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: white;
            width: 35px;
            height: 35px;
            border-radius: 50%;
            transition: all 0.3s ease;
        }
        
        .modal-close:hover {
            background: rgba(255,255,255,0.3);
        }
        
        .modal-body {
            padding: 25px;
        }
        
        .modal-footer {
            padding: 20px 25px;
            border-top: 1px solid #E0E0E0;
            display: flex;
            justify-content: flex-end;
            gap: 12px;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        
        .alert.error {
            background: #FFEBEE;
            color: #C62828;
            border: 1px solid #EF9A9A;
        }
        
        .alert.success {
            background: #FFF8E1;
            color: #FBC02D;
            border: 1px solid rgba(251,192,45,0.25);
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #757575;
        }
        
        .empty-state-icon {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.5;
        }
        
        .empty-state h3 {
            color: #424242;
            margin-bottom: 10px;
        }
        
        @media (max-width: 1024px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <div class="sidebar-user">
                    <div class="sidebar-avatar"><i class="fas fa-user"></i></div>
                    <div class="sidebar-user-info">
                        <h4><?php echo htmlspecialchars($user['nama_lengkap']); ?></h4>
                        <span>Pemohon</span>
                    </div>
                </div>
            </div>
            <nav class="sidebar-nav">
                <a href="dashboard_pemohon.php" class="active">
                    <i class="fas fa-home"></i> Dashboard
                </a>
                <a href="#" onclick="showModal('modal-complaint'); return false;">
                    <i class="fas fa-edit"></i> Ajukan Pengaduan
                </a>
                <a href="pengaturan.php">
                    <i class="fas fa-cog"></i> Pengaturan
                </a>
                <a href="logout.php">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="page-header">
                <h1><i class="fas fa-user-circle"></i> Dashboard Pemohon</h1>
                <p>Selamat datang, <?php echo htmlspecialchars($user['nama_lengkap']); ?>! Ajukan pengaduan sosial Anda di sini.</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert error">
                    <i class="fas fa-times-circle"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>
            
            <!-- Statistics -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-card-icon blue"><i class="fas fa-file-alt"></i></div>
                    <div class="stat-card-info">
                        <h3><?php echo $totalComplaints; ?></h3>
                        <p>Total Pengaduan</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-card-icon orange"><i class="fas fa-spinner"></i></div>
                    <div class="stat-card-info">
                        <h3><?php echo $pendingComplaints; ?></h3>
                        <p>Dalam Proses</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-card-icon green"><i class="fas fa-check-circle"></i></div>
                    <div class="stat-card-info">
                        <h3><?php echo $completedComplaints; ?></h3>
                        <p>Selesai</p>
                    </div>
                </div>
            </div>
            
            <!-- Quick Action -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-plus-circle"></i> Ajukan Pengaduan Baru</h3>
                </div>
                <div class="card-body">
                    <div style="display: flex; gap: 20px; align-items: center; flex-wrap: wrap;">
                        <p style="color: #757575; flex: 1; min-width: 200px;">
                            <i class="fas fa-info-circle"></i>
                            Laporkan permasalahan sosial yang Anda alami. Tim kami akan merespons pengaduan Anda dalam waktu 24 jam.
                        </p>
                        <button class="btn btn-primary" onclick="showModal('modal-complaint')">
                            <i class="fas fa-edit"></i> Ajukan Pengaduan
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Complaint History -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-history"></i> Riwayat Pengaduan</h3>
                </div>
                <div class="card-body" style="padding: 0;">
                    <?php if (empty($complaints)): ?>
                        <div class="empty-state">
                            <div class="empty-state-icon"><i class="fas fa-folder-open"></i></div>
                            <h3>Belum Ada Pengaduan</h3>
                            <p>Anda belum pernah mengajukan pengaduan. Klik tombol di atas untuk mengajukan pengaduan pertama Anda.</p>
                        </div>
                    <?php else: ?>
                        <div style="overflow-x: auto;">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>No. Pengaduan</th>
                                        <th>Tanggal</th>
                                        <th>Wilayah</th>
                                        <th>Kategori</th>
                                        <th>Sub Kategori</th>
                                        <th>Permasalahan</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($complaints as $complaint): ?>
                                        <tr>
                                            <td><strong>#<?php echo $complaint['id']; ?></strong></td>
                                            <td><?php echo date('d/m/Y', strtotime($complaint['tanggal_pengaduan'])); ?></td>
                                            <td>
                                                <?php 
                                                    echo htmlspecialchars($complaint['nama_desa'] ?? '') . ', ' . 
                                                         htmlspecialchars($complaint['nama_kecamatan'] ?? '') . ', ' . 
                                                         htmlspecialchars($complaint['nama_kabupaten'] ?? '');
                                                ?>
                                            </td>
                                            <td>
                                                <?php 
                                                    $kategoriLabels = [
                                                        'bantuan_sosial' => 'Bantuan Sosial',
                                                        'konseling_rehabilitasi' => 'Konseling & Rehab',
                                                        'rujukan_layanan' => 'Rujukan Layanan'
                                                    ];
                                                    echo $kategoriLabels[$complaint['kategori_pengaduan']] ?? $complaint['kategori_pengaduan'];
                                                ?>
                                            </td>
                                            <td>
                                                <?php echo htmlspecialchars($complaint['sub_kategori_pengaduan'] ?? '-'); ?>
                                            </td>
                                            <td>
                                                <?php echo htmlspecialchars(substr($complaint['permasalahan'], 0, 50)); ?>
                                                <?php echo strlen($complaint['permasalahan']) > 50 ? '...' : ''; ?>
                                            </td>
                                            <td>
                                                <span class="status-badge <?php echo $complaint['status_pengaduan']; ?>">
                                                    <?php echo htmlspecialchars(ucfirst($complaint['status_pengaduan'])); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <button class="btn btn-secondary btn-sm" onclick="viewComplaint(<?php echo $complaint['id']; ?>)">
                                                    <i class="fas fa-eye"></i> Detail
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <!-- Modal Ajukan Pengaduan -->
    <div class="modal-overlay" id="modal-complaint">
        <div class="modal">
            <div class="modal-header">
                <h3><i class="fas fa-file-signature"></i> Form Pengaduan Sosial</h3>
                <button class="modal-close" onclick="hideModal('modal-complaint')">&times;</button>
            </div>
            <div class="modal-body">
                <form method="POST" action="" enctype="multipart/form-data" id="complaintForm">
                    <input type="hidden" name="action" value="submit_complaint">
                    
                    <!-- Data Pemohon -->
                    <div class="form-section">
                        <h4 class="form-section-title">
                            <i class="fas fa-user"></i> Data Pemohon
                        </h4>
                        
                        <div class="form-group">
                            <label for="nama_pemohon">Nama Pemohon <span class="required">*</span></label>
                            <input type="text" id="nama_pemohon" name="nama_pemohon" 
                                   value="<?php echo htmlspecialchars($user['nama_lengkap']); ?>" required>
                        </div>
                        

                        <div class="form-row">
                            <div class="form-group">
                                <label for="id_kabupaten">Kabupaten <span class="required">*</span></label>
                                <select id="id_kabupaten" name="id_kabupaten" required onchange="loadKecamatan(this.value)">
                                    <option value="">Pilih Kabupaten...</option>
                                    <?php foreach ($kabupatenList as $kab): ?>
                                        <option value="<?php echo $kab['id']; ?>" <?php echo (isset($user['id_kabupaten']) && $user['id_kabupaten'] == $kab['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($kab['nama_kabupaten']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="id_kecamatan">Kecamatan <span class="required">*</span></label>
                                <select id="id_kecamatan" name="id_kecamatan" required onchange="loadDesa(this.value)" <?php echo empty($user['id_kabupaten']) ? 'disabled' : ''; ?>>
                                    <option value="">Pilih Kecamatan...</option>
                                    <?php if (!empty($user['id_kabupaten']) && isset($kecamatanByKabupaten[$user['id_kabupaten']])): ?>
                                        <?php foreach ($kecamatanByKabupaten[$user['id_kabupaten']] as $kec): ?>
                                            <option value="<?php echo $kec['id']; ?>" <?php echo (isset($user['id_kecamatan']) && $user['id_kecamatan'] == $kec['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($kec['nama_kecamatan']); ?></option>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="id_desa">Desa <span class="required">*</span></label>
                                <select id="id_desa" name="id_desa" required <?php echo empty($user['id_kecamatan']) ? 'disabled' : ''; ?>>
                                    <option value="">Pilih Desa...</option>
                                    <?php if (!empty($user['id_kecamatan']) && isset($desaByKecamatan[$user['id_kecamatan']])): ?>
                                        <?php foreach ($desaByKecamatan[$user['id_kecamatan']] as $desa): ?>
                                            <option value="<?php echo $desa['id']; ?>" <?php echo (isset($user['id_desa']) && $user['id_desa'] == $desa['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($desa['nama_desa']); ?></option>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="alamat_lengkap">Alamat Lengkap <span class="required">*</span></label>
                            <textarea id="alamat_lengkap" name="alamat_lengkap" placeholder="Jl. Nomor rumah, RT/RW, Patokan..." required><?php echo htmlspecialchars($user['alamat'] ?? ''); ?></textarea>
                        </div>
                        <div class="form-group">
                            <label for="no_hp">Nomor HP <span class="required">*</span></label>
                            <input type="tel" id="no_hp" name="no_hp" placeholder="08123456789" value="<?php echo htmlspecialchars($user['no_hp'] ?? ''); ?>" required>
                        </div>
                        <script>
                        // Prefill wilayah jika user sudah punya data
                        document.addEventListener('DOMContentLoaded', function() {
                            var userKab = '<?php echo isset($user['id_kabupaten']) ? $user['id_kabupaten'] : ''; ?>';
                            var userKec = '<?php echo isset($user['id_kecamatan']) ? $user['id_kecamatan'] : ''; ?>';
                            var userDesa = '<?php echo isset($user['id_desa']) ? $user['id_desa'] : ''; ?>';
                            if (userKab) {
                                loadKecamatan(userKab);
                                document.getElementById('id_kabupaten').value = userKab;
                            }
                            if (userKec) {
                                setTimeout(function() {
                                    document.getElementById('id_kecamatan').value = userKec;
                                    loadDesa(userKec);
                                }, 100);
                            }
                            if (userDesa) {
                                setTimeout(function() {
                                    document.getElementById('id_desa').value = userDesa;
                                }, 200);
                            }
                        });
                        </script>
                    </div>
                    
                    <!-- Kategori Pengaduan -->
                    <div class="form-section">
                        <h4 class="form-section-title">
                            <i class="fas fa-tags"></i> Kategori Pengaduan
                        </h4>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="kategori_pengaduan">Kategori Pengaduan <span class="required">*</span></label>
                                <select id="kategori_pengaduan" name="kategori_pengaduan" required onchange="updateSubKategori()">
                                    <option value="">Pilih Kategori...</option>
                                    <option value="bantuan_sosial">Permasalahan Bantuan Sosial</option>
                                    <option value="konseling_rehabilitasi">Konseling dan Rehabilitasi</option>
                                    <option value="rujukan_layanan">Rujukan Layanan</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="sub_kategori_pengaduan">Sub Kategori <span class="required">*</span></label>
                                <select id="sub_kategori_pengaduan" name="sub_kategori_pengaduan" required>
                                    <option value="">Pilih Sub Kategori...</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="permasalahan">Permasalahan <span class="required">*</span></label>
                            <textarea id="permasalahan" name="permasalahan" 
                                      placeholder="Jelaskan permasalahan yang Anda alami secara rinci..." required></textarea>
                        </div>
                    </div>
                    
                    <!-- Lampiran Dokumen -->
                    <div class="form-section">
                        <h4 class="form-section-title">
                            <i class="fas fa-paperclip"></i> Lampiran Dokumen
                        </h4>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Upload KTP <span class="required">*</span></label>
                                <div class="file-upload" onclick="document.getElementById('upload_ktp').click()">
                                    <div class="file-upload-icon"><i class="fas fa-id-card"></i></div>
                                    <input type="file" id="upload_ktp" name="upload_ktp" accept="image/*,.pdf" required style="position:relative;z-index:2;opacity:1;width:100%;height:auto;margin-bottom:8px;" onchange="updateFileName(this, 'ktp')">
                                    <p>Klik untuk upload KTP</p>
                                    <small>Format: JPG, PNG, PDF (Maks 5MB)</small>
                                    <div class="file-name" id="ktp-filename"></div>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label>Upload KK <span class="required">*</span></label>
                                <div class="file-upload" onclick="document.getElementById('upload_kk').click()">
                                    <div class="file-upload-icon"><i class="fas fa-users"></i></div>
                                    <input type="file" id="upload_kk" name="upload_kk" accept="image/*,.pdf" required style="position:relative;z-index:2;opacity:1;width:100%;height:auto;margin-bottom:8px;" onchange="updateFileName(this, 'kk')">
                                    <p>Klik untuk upload KK</p>
                                    <small>Format: JPG, PNG, PDF (Maks 5MB)</small>
                                    <div class="file-name" id="kk-filename"></div>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label>Upload Dokumen Lainnya</label>
                                <div class="file-upload" onclick="document.getElementById('upload_dokumen_lainnya').click()">
                                    <div class="file-upload-icon"><i class="fas fa-file-alt"></i></div>
                                    <input type="file" id="upload_dokumen_lainnya" name="upload_dokumen_lainnya" accept="image/*,.pdf,.doc,.docx" style="position:relative;z-index:2;opacity:1;width:100%;height:auto;margin-bottom:8px;" onchange="updateFileName(this, 'dokumen')">
                                    <p>Klik untuk upload dokumen pendukung</p>
                                    <small>Format: JPG, PNG, PDF, DOC, DOCX (Maks 5MB)</small>
                                    <div class="file-name" id="dokumen-filename"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="modal-footer" style="padding: 0; border: 0; margin-top: 25px;">
                        <button type="button" class="btn btn-secondary" onclick="hideModal('modal-complaint')">
                            <i class="fas fa-times"></i> Batal
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-paper-plane"></i> Kirim Pengaduan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Modal Detail Pengaduan -->
    <?php if (!empty($complaints)): ?>
        <?php foreach ($complaints as $complaint): ?>
            <div class="modal-overlay" id="modal-detail-<?php echo $complaint['id']; ?>">
                <div class="modal">
                    <div class="modal-header">
                        <h3><i class="fas fa-file-alt"></i> Detail Pengaduan #<?php echo $complaint['id']; ?></h3>
                        <button class="modal-close" onclick="hideModal('modal-detail-<?php echo $complaint['id']; ?>')">&times;</button>
                    </div>
                    <div class="modal-body">
                        <div class="form-section" id="view-section-<?php echo $complaint['id']; ?>">
                            <h4 class="form-section-title"><i class="fas fa-file-alt"></i> Permasalahan</h4>
                            <div style="background: #F5F5F5; padding: 15px; border-radius: 10px; color: #424242; line-height: 1.6;">
                                <strong>Sub Kategori: </strong> <?php echo htmlspecialchars($complaint['sub_kategori_pengaduan'] ?? '-'); ?><br>
                                <?php echo nl2br(htmlspecialchars($complaint['permasalahan'])); ?>
                            </div>
                        </div>

                        <?php if (!empty($complaint['upload_ktp']) || !empty($complaint['upload_kk']) || !empty($complaint['upload_dokumen_lainnya'])): ?>
                        <div class="form-section">
                            <h4 class="form-section-title"><i class="fas fa-paperclip"></i> Lampiran Dokumen</h4>
                            <div style="display: flex; gap: 12px; flex-wrap: wrap;">
                                <?php if (!empty($complaint['upload_ktp'])): ?>
                                    <a href="../uploads/pengaduan/<?php echo htmlspecialchars($complaint['upload_ktp']); ?>" target="_blank">Lihat KTP</a>
                                <?php endif; ?>
                                <?php if (!empty($complaint['upload_kk'])): ?>
                                    <a href="../uploads/pengaduan/<?php echo htmlspecialchars($complaint['upload_kk']); ?>" target="_blank">Lihat KK</a>
                                <?php endif; ?>
                                <?php if (!empty($complaint['upload_dokumen_lainnya'])): ?>
                                    <a href="../uploads/pengaduan/<?php echo htmlspecialchars($complaint['upload_dokumen_lainnya']); ?>" target="_blank">Lihat Dokumen</a>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Tindak Lanjut / Riwayat Penanganan -->
                        <div class="form-section">
                            <h4 class="form-section-title"><i class="fas fa-history"></i> Tindak Lanjut Penanganan</h4>
                            <div style="display:flex; flex-direction:column; gap:12px;">
                                <?php $hist = $riwayatByPengaduan[$complaint['id']] ?? []; ?>
                                <?php if (empty($hist)): ?>
                                    <div style="color:#757575;">Belum ada tindak lanjut resmi. Anda akan menerima notifikasi saat ada pembaruan.</div>
                                <?php else: ?>
                                    <?php foreach ($hist as $h): ?>
                                        <div style="border-left:4px solid #E0E0E0; padding:12px; background:#FAFAFA; border-radius:8px;">
                                            <div style="font-size:0.95rem; color:#424242;">
                                                <?php echo nl2br(htmlspecialchars($h['catatan'])); ?>
                                            </div>
                                            <div style="font-size:0.8rem; color:#9E9E9E; margin-top:8px;">
                                                <?php echo htmlspecialchars($h['created_at']); ?> — <?php echo htmlspecialchars($h['admin_nama'] ?? 'Admin'); ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Edit form (hidden by default) -->
                        <div class="form-section" id="edit-section-<?php echo $complaint['id']; ?>" style="display: none;">
                            <h4 class="form-section-title"><i class="fas fa-edit"></i> Edit Pengaduan</h4>
                            <form method="POST" action="" id="editForm-<?php echo $complaint['id']; ?>">
                                <input type="hidden" name="action" value="edit_complaint">
                                <input type="hidden" name="complaint_id" value="<?php echo $complaint['id']; ?>">
                                <div class="form-group">
                                    <label>Nama Pemohon</label>
                                    <input type="text" name="nama_pemohon" value="<?php echo htmlspecialchars($complaint['nama_pemohon']); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Alamat</label>
                                    <textarea name="alamat_lengkap" required><?php echo htmlspecialchars($complaint['alamat_lengkap']); ?></textarea>
                                </div>
                                <div class="form-group">
                                    <label>Nomor HP</label>
                                    <input type="tel" name="no_hp" value="<?php echo htmlspecialchars($complaint['no_hp']); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Kategori</label>
                                    <select name="kategori_pengaduan" required>
                                        <option value="bantuan_sosial" <?php echo $complaint['kategori_pengaduan']=='bantuan_sosial' ? 'selected' : ''; ?>>Permasalahan Bantuan Sosial</option>
                                        <option value="konseling_rehabilitasi" <?php echo $complaint['kategori_pengaduan']=='konseling_rehabilitasi' ? 'selected' : ''; ?>>Konseling dan Rehabilitasi</option>
                                        <option value="rujukan_layanan" <?php echo $complaint['kategori_pengaduan']=='rujukan_layanan' ? 'selected' : ''; ?>>Rujukan Layanan</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Permasalahan</label>
                                    <textarea name="permasalahan" required><?php echo htmlspecialchars($complaint['permasalahan']); ?></textarea>
                                </div>
                                <div style="display:flex; gap:10px;">
                                    <button type="button" class="btn btn-secondary" onclick="toggleEditForm(<?php echo $complaint['id']; ?>)">Batal</button>
                                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                                </div>
                            </form>
                        </div>
                    </div>
                    <div class="modal-footer" style="padding: 0; border: 0; margin-top: 25px; display:flex; gap:10px; align-items:center;">
                        <?php if ($complaint['status_pengaduan'] === 'diterima'): ?>
                            <button type="button" class="btn btn-outline" onclick="toggleEditForm(<?php echo $complaint['id']; ?>)">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                        <?php else: ?>
                            <button type="button" class="btn btn-outline" disabled>
                                <i class="fas fa-edit"></i> Edit (Tidak tersedia)
                            </button>
                        <?php endif; ?>
                        <?php if ($complaint['status_pengaduan'] === 'selesai'): ?>
                            <a href="laporan.php?export=pdf&id=<?php echo $complaint['id']; ?>" target="_blank" class="btn btn-primary">
                                <i class="fas fa-print"></i> Cetak PDF
                            </a>
                        <?php endif; ?>
                        <button type="button" class="btn btn-secondary" onclick="hideModal('modal-detail-<?php echo $complaint['id']; ?>')">
                            <i class="fas fa-times"></i> Tutup
                        </button>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <script src="../assets/js/app.js"></script>
        <script>
            // Data sub kategori sesuai permintaan
            const subKategoriData = {
                bantuan_sosial: [
                    'Surat keterangan Tidak Mampu (SKTM)',
                    'Pembaharuan Peringkat Kesejahteraan',
                    'Kendala Bansos Tidak Cair',
                    'PBI/KIS Non Aktif dan Reaktivasi',
                    'Konsultasi Penerima Bansos'
                ],
                konseling_rehabilitasi: [
                    'Layanan Dukungan Psikososial',
                    'Rehabilitasi Bagi Individu',
                    'Rehabilitasi Keluarga',
                    'Konsultasi Permasalahan Sosial',
                    'Pendampingan Proses Rehabilitasi'
                ],
                rujukan_layanan: [
                    'Rujukan Layanan Kesehatan',
                    'Rujukan Layanan Pendidikan',
                    'Rujukan Perlindungan Hukum',
                    'Koordinasi Antar Lembaga',
                    'Penyaluran Bantuan Terpadu'
                ]
            };
            function updateSubKategori() {
                const kategori = document.getElementById('kategori_pengaduan').value;
                const subSelect = document.getElementById('sub_kategori_pengaduan');
                subSelect.innerHTML = '<option value="">Pilih Sub Kategori...</option>';
                if (kategori && subKategoriData[kategori]) {
                    subKategoriData[kategori].forEach(sub => {
                        const option = document.createElement('option');
                        option.value = sub;
                        option.textContent = sub;
                        subSelect.appendChild(option);
                    });
                    subSelect.disabled = false;
                } else {
                    subSelect.disabled = true;
                }
            }
        </script>
    <script>
        // --- BARU: Data wilayah dimuat langsung dari PHP ---
        const wilayahData = {
            kecamatan: <?php echo json_encode($kecamatanByKabupaten); ?>,
            desa: <?php echo json_encode($desaByKecamatan); ?>
        };
        
        function showModal(modalId) {
            document.getElementById(modalId).classList.add('active');
        }
        
        function hideModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
            // Reset form when closing
            if (modalId === 'modal-complaint') {
                document.getElementById('complaintForm').reset();
                document.getElementById('id_kecamatan').innerHTML = '<option value="">Pilih Kecamatan...</option>';
                document.getElementById('id_kecamatan').disabled = true;
                document.getElementById('id_desa').innerHTML = '<option value="">Pilih Desa...</option>';
                document.getElementById('id_desa').disabled = true;
                document.getElementById('ktp-filename').textContent = '';
                document.getElementById('kk-filename').textContent = '';
                document.getElementById('dokumen-filename').textContent = '';
            }
        }
        
        function viewComplaint(id) {
            const modalId = 'modal-detail-' + id;
            const modal = document.getElementById(modalId);
            if (!modal) {
                console.error('Modal tidak ditemukan: ' + modalId);
                alert('Detail pengaduan tidak tersedia. Silakan muat ulang halaman.');
                return;
            }
            modal.classList.add('active');
        }

        function toggleEditForm(id) {
            const viewSection = document.getElementById('view-section-' + id);
            const editSection = document.getElementById('edit-section-' + id);
            if (!editSection) return;
            if (editSection.style.display === 'none' || editSection.style.display === '') {
                editSection.style.display = 'block';
                if (viewSection) viewSection.style.display = 'none';
            } else {
                editSection.style.display = 'none';
                if (viewSection) viewSection.style.display = 'block';
            }
        }
        
        function updateFileName(input, prefix) {
            // Gunakan event input dan change agar selalu update
            const filename = input.files && input.files.length > 0 ? input.files[0].name : '';
            const element = document.getElementById(prefix + '-filename');
            if (element) {
                element.textContent = filename ? '✓ ' + filename : '';
            }
        }

        // Pastikan event listener juga diinisialisasi ulang saat modal dibuka
        document.addEventListener('DOMContentLoaded', function() {
            ['ktp','kk','dokumen'].forEach(function(prefix) {
                var input = document.getElementById('upload_' + prefix);
                if (input) {
                    input.addEventListener('input', function() { updateFileName(this, prefix); });
                    input.addEventListener('change', function() { updateFileName(this, prefix); });
                }
            });
        });
        
        // --- MODIFIKASI: Fungsi loadKecamatan menggunakan data lokal ---
        function loadKecamatan(kabupatenId) {
            const kecamatanSelect = document.getElementById('id_kecamatan');
            const desaSelect = document.getElementById('id_desa');
            
            kecamatanSelect.innerHTML = '<option value="">Pilih Kecamatan...</option>';
            desaSelect.innerHTML = '<option value="">Pilih Desa...</option>';
            desaSelect.disabled = true;
            
            if (kabupatenId && wilayahData.kecamatan[kabupatenId]) {
                kecamatanSelect.disabled = false;
                wilayahData.kecamatan[kabupatenId].forEach(kec => {
                    const option = document.createElement('option');
                    option.value = kec.id;
                    option.textContent = kec.nama_kecamatan;
                    kecamatanSelect.appendChild(option);
                });
            } else {
                kecamatanSelect.disabled = true;
            }
        }
        
        // --- MODIFIKASI: Fungsi loadDesa menggunakan data lokal ---
        function loadDesa(kecamatanId) {
            const desaSelect = document.getElementById('id_desa');
            
            desaSelect.innerHTML = '<option value="">Pilih Desa...</option>';
            
            if (kecamatanId && wilayahData.desa[kecamatanId]) {
                desaSelect.disabled = false;
                wilayahData.desa[kecamatanId].forEach(desa => {
                    const option = document.createElement('option');
                    option.value = desa.id;
                    option.textContent = desa.nama_desa;
                    desaSelect.appendChild(option);
                });
            } else {
                desaSelect.disabled = true;
            }
        }
        
        // Close modal on outside click
        document.querySelectorAll('.modal-overlay').forEach(overlay => {
            overlay.addEventListener('click', function(e) {
                if (e.target === this) {
                    this.classList.remove('active');
                }
            });
        });
        
        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.opacity = '0';
                alert.style.transition = 'opacity 0.5s ease';
                setTimeout(function() {
                    if (alert.parentNode) {
                        alert.parentNode.removeChild(alert);
                    }
                }, 500);
            });
        }, 5000);
    </script>
</body>
</html>