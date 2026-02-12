<?php
session_start();
require_once '../config/koneksi.php';

// Check if user is logged in and has admin role
if (!isLoggedIn() || !isAdmin()) {
    redirect('login.php');
}

$user = getCurrentUser();
$role = $user['role'];
$roleLabel = $role === 'admin_kabupaten' ? 'Admin Kabupaten' : ($role === 'admin_kecamatan' ? 'Admin Kecamatan' : ($role === 'admin_desa' ? 'Admin Desa' : 'Superadmin'));
$dashboardLink = $role === 'superadmin' ? 'dashboard_superadmin.php' : ($role === 'admin_kabupaten' ? 'dashboard_kabupaten.php' : ($role === 'admin_kecamatan' ? 'dashboard_kecamatan.php' : 'dashboard_desa.php'));
$error = '';
$success = '';

// Handle status update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'update_status') {
    $pengaduanId = sanitize($_POST['pengaduan_id'] ?? '');
    $newStatus = sanitize($_POST['new_status'] ?? '');
    $catatan = sanitize($_POST['catatan'] ?? '');
    
    if (!empty($pengaduanId) && !empty($newStatus)) {
        try {
            $pdo->beginTransaction();
            
            // Get current status
            $stmt = $pdo->prepare("SELECT status_pengaduan FROM pengaduan WHERE id = ?");
            $stmt->execute([$pengaduanId]);
            $currentStatus = $stmt->fetchColumn();
            
            // Update complaint status
            $updateStmt = $pdo->prepare("UPDATE pengaduan SET status_pengaduan = ?, catatan_penanganan = ?, tanggal_update = NOW() WHERE id = ?");
            $updateStmt->execute([$newStatus, $catatan, $pengaduanId]);
            
            // Add to riwayat
            $riwayatStmt = $pdo->prepare("INSERT INTO riwayat_pengaduan (id_pengaduan, id_admin, status_sebelumnya, status_baru, catatan) VALUES (?, ?, ?, ?, ?)");
            $riwayatStmt->execute([$pengaduanId, $user['id'], $currentStatus, $newStatus, $catatan]);
            
            $pdo->commit();
            $success = 'Status pengaduan berhasil diperbarui!';
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Gagal memperbarui status pengaduan!';
        }
    }
}

// Build query based on role
$whereClause = "";
$params = [];

if ($role == 'admin_kabupaten') {
    if (!empty($user['id_kabupaten'])) {
        $whereClause = "WHERE COALESCE(p.id_kabupaten, u.id_kabupaten) = ?";
        $params[] = $user['id_kabupaten'];
    }
} elseif ($role == 'admin_kecamatan') {
    if (!empty($user['id_kecamatan'])) {
        $whereClause = "WHERE COALESCE(p.id_kecamatan, u.id_kecamatan) = ?";
        $params[] = $user['id_kecamatan'];
    }
} elseif ($role == 'admin_desa') {
    if (!empty($user['id_desa'])) {
        $whereClause = "WHERE COALESCE(p.id_desa, u.id_desa) = ?";
        $params[] = $user['id_desa'];
    }
}

// Get all complaints
$query = "SELECT p.*, u.nama_lengkap as pemohon_nama, u.alamat as user_alamat, u.no_hp as user_hp,
          u.id_kabupaten, u.id_kecamatan, u.id_desa
          FROM pengaduan p 
          JOIN users u ON p.id_user = u.id 
          $whereClause 
          ORDER BY p.tanggal_pengaduan DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$complaints = $stmt->fetchAll();

// Get statistics
if ($role === 'superadmin') {
    $countBaseSql = "SELECT COUNT(*) FROM pengaduan p";
    $countWhere = '';
    $countParams = [];
} else {
    $countBaseSql = "SELECT COUNT(*) FROM pengaduan p JOIN users u ON p.id_user = u.id";
    $countWhere = $whereClause ?: '';
    $countParams = $params;
}

$totalStmt = $pdo->prepare(trim($countBaseSql . ' ' . $countWhere));
$totalStmt->execute($countParams);
$totalComplaints = (int) $totalStmt->fetchColumn();

$statusCountSql = function(string $status) use ($pdo, $countBaseSql, $countWhere, $countParams): int {
    $statusWhere = $countWhere ? ($countWhere . " AND LOWER(TRIM(p.status_pengaduan)) = ?") : "WHERE LOWER(TRIM(p.status_pengaduan)) = ?";
    $stmt = $pdo->prepare(trim($countBaseSql . ' ' . $statusWhere));
    $stmt->execute(array_merge($countParams, [$status]));
    return (int) $stmt->fetchColumn();
};

$pendingComplaints = $statusCountSql('diterima');
$inProgressComplaints = $statusCountSql('diproses');
$forwardedComplaints = $statusCountSql('diteruskan');
$completedComplaints = $statusCountSql('selesai');
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pengaduan - Pusat Pelayanan Pengaduan Sosial</title>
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
            background: linear-gradient(135deg, 
            <?php echo $role == 'superadmin' ? '#FBC02D' : 
                ($role == 'admin_kabupaten' ? '#1976D2' : 
                ($role == 'admin_kecamatan' ? '#F57C00' : '#7B1FA2')); ?> 0%, 
            <?php echo $role == 'superadmin' ? '#FFA000' : 
                ($role == 'admin_kabupaten' ? '#2196F3' : 
                ($role == 'admin_kecamatan' ? '#FF9800' : '#9C27B0')); ?> 100%);
            color: white;
            padding: 25px;
        }
        
        .sidebar-avatar {
            background: rgba(255,255,255,0.2);
        }

        .sidebar-user {
            display: flex;
            align-items: center;
            gap: 12px;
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
            color: 
                <?php echo $role == 'superadmin' ? '#FBC02D' : 
                        ($role == 'admin_kabupaten' ? '#1976D2' : 
                        ($role == 'admin_kecamatan' ? '#F57C00' : '#7B1FA2')); ?>;
            border-left-color: 
                <?php echo $role == 'superadmin' ? '#FBC02D' : 
                        ($role == 'admin_kabupaten' ? '#1976D2' : 
                        ($role == 'admin_kecamatan' ? '#F57C00' : '#7B1FA2')); ?>;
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
            grid-template-columns: repeat(5, 1fr);
            gap: 15px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }
        
        .stat-card:hover {
            transform: translateY(-3px);
        }
        
        .stat-card.active {
            border-color: 
                <?php echo $role == 'superadmin' ? '#FBC02D' : 
                        ($role == 'admin_kabupaten' ? '#1976D2' : 
                        ($role == 'admin_kecamatan' ? '#F57C00' : '#7B1FA2')); ?>;
        }
        
        .stat-card h3 {
            font-size: 1.5rem;
            color: #212121;
            margin-bottom: 5px;
        }
        
        .stat-card p {
            font-size: 0.8rem;
            color: #757575;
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
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .card-header h3 {
            font-size: 1.125rem;
            color: #212121;
        }
        
        .card-body {
            padding: 25px;
        }
        
        .card-body.no-padding {
            padding: 0;
        }
        
        .filter-section {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: center;
        }
        
        .filter-section select,
        .filter-section input {
            padding: 10px 15px;
            border: 2px solid #E0E0E0;
            border-radius: 10px;
            font-size: 0.9rem;
            min-width: 150px;
        }
        
        .filter-section select:focus,
        .filter-section input:focus {
            outline: none;
            border-color: 
                <?php echo $role == 'superadmin' ? '#FBC02D' : 
                        ($role == 'admin_kabupaten' ? '#1976D2' : 
                        ($role == 'admin_kecamatan' ? '#F57C00' : '#7B1FA2')); ?>;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 18px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 0.9rem;
            cursor: pointer;
            border: none;
            transition: all 0.3s ease;
        }
        
        .btn-primary {
            background: 
                <?php echo $role == 'superadmin' ? '#FBC02D' : 
                        ($role == 'admin_kabupaten' ? '#1976D2' : 
                        ($role == 'admin_kecamatan' ? '#F57C00' : '#7B1FA2')); ?>;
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
        
        .btn-sm {
            padding: 6px 12px;
            font-size: 0.8rem;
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
            background: #FAFAFA;
            font-weight: 600;
            color: #616161;
            font-size: 0.85rem;
            text-transform: uppercase;
            white-space: nowrap;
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
            text-transform: capitalize;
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
        }
        
        .modal-overlay.active {
            display: flex;
        }
        
        .modal {
            background: white;
            border-radius: 20px;
            max-width: 700px;
            width: 95%;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .modal-header {
            padding: 25px;
            border-bottom: 1px solid #E0E0E0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .modal-header h3 {
            font-size: 1.25rem;
            color: #212121;
        }
        
        .modal-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #9E9E9E;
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
        }
        
        .alert.success {
            background: #FFF8E1;
            color: #FBC02D;
        }
        
        .detail-row {
            display: flex;
            padding: 12px 0;
            border-bottom: 1px solid #E0E0E0;
        }
        
        .detail-label {
            width: 140px;
            font-weight: 600;
            color: #616161;
            font-size: 0.9rem;
        }
        
        .detail-value {
            flex: 1;
            color: #212121;
            font-size: 0.9rem;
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
        
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #E0E0E0;
            border-radius: 10px;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            font-family: inherit;
        }
        
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: 
                <?php echo $role == 'superadmin' ? '#FBC02D' : 
                        ($role == 'admin_kabupaten' ? '#1976D2' : 
                        ($role == 'admin_kecamatan' ? '#F57C00' : '#7B1FA2')); ?>;
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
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
        
        @media (max-width: 1024px) {
            .sidebar {
                position: static;
                width: 100%;
                height: auto;
            }

            .main-content {
                margin-left: 0;
            }

            .stats-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }
        
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .page-header {
                flex-direction: column;
                align-items: flex-start;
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
                    <div class="sidebar-avatar">👤</div>
                    <div class="sidebar-user-info">
                        <h4><?php echo htmlspecialchars($user['nama_lengkap']); ?></h4>
                        <span><?php echo htmlspecialchars($roleLabel); ?></span>
                    </div>
                </div>
            </div>
            <nav class="sidebar-nav">
                <?php if ($role === 'admin_kecamatan'): ?>
                    <a href="dashboard_kecamatan.php">
                        <span>📊</span> Dashboard
                    </a>
                    <a href="kelola_pengaduan.php" class="active">
                        <span>📋</span> Kelola Pengaduan
                    </a>
                    <a href="data_warga.php">
                        <span>👤</span> Data Warga
                    </a>
                    <a href="laporan.php">
                        <span>📈</span> Laporan
                    </a>
                    <a href="logout.php">
                        <span>🚪</span> Logout
                    </a>
                <?php elseif ($role === 'admin_kabupaten'): ?>
                    <a href="dashboard_kabupaten.php">
                        <span>📊</span> Dashboard
                    </a>
                    <a href="kelola_pengaduan.php" class="active">
                        <span>📋</span> Kelola Pengaduan
                    </a>
                    <a href="kelola_admin.php">
                        <span>👥</span> Kelola Admin
                    </a>
                    <a href="data_warga.php">
                        <span>👤</span> Data Warga
                    </a>
                    <a href="laporan.php">
                        <span>📈</span> Laporan
                    </a>
                    <a href="logout.php">
                        <span>🚪</span> Logout
                    </a>
                <?php elseif ($role === 'admin_desa'): ?>
                    <a href="dashboard_desa.php">
                        <span>📊</span> Dashboard
                    </a>
                    <a href="kelola_pengaduan.php" class="active">
                        <span>📋</span> Kelola Pengaduan
                    </a>
                    <a href="data_warga.php">
                        <span>👤</span> Data Warga
                    </a>
                    <a href="laporan.php">
                        <span>📈</span> Laporan
                    </a>
                    <a href="logout.php">
                        <span>🚪</span> Logout
                    </a>
                <?php elseif ($role === 'superadmin'): ?>
                    <a href="dashboard_superadmin.php">
                        <span>📊</span> Dashboard
                    </a>
                    <a href="kelola_pengaduan.php" class="active">
                        <span>📋</span> Kelola Pengaduan
                    </a>
                    <a href="kelola_admin.php">
                        <span>👥</span> Kelola Admin Desa
                    </a>
                    <a href="kelola_jenis_bantuan.php">
                        <span>🎁</span> Jenis Bantuan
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
                    <a href="pengaturan_tema.php">
                        <span>🎨</span> Pengaturan Tema
                    </a>
                    <a href="pengaturan.php">
                        <span>⚙️</span> Pengaturan
                    </a>
                    <a href="logout.php">
                        <span>🚪</span> Logout
                    </a>
                <?php endif; ?>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1>Kelola Pengaduan</h1>
                    <p>Kelola dan tindaklanjuti pengaduan dari masyarakat.</p>
                </div>
            </div>
            
            <?php if ($error): ?>
                <div class="alert error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <!-- Statistics -->
            <div class="stats-grid">
                <div class="stat-card" onclick="filterByStatus('')" data-status="">
                    <h3><?php echo $totalComplaints; ?></h3>
                    <p>Semua</p>
                </div>
                <div class="stat-card" onclick="filterByStatus('diterima')" data-status="diterima">
                    <h3><?php echo $pendingComplaints; ?></h3>
                    <p>Diterima</p>
                </div>
                <div class="stat-card" onclick="filterByStatus('diproses')" data-status="diproses">
                    <h3><?php echo $inProgressComplaints; ?></h3>
                    <p>Diproses</p>
                </div>
                <div class="stat-card" onclick="filterByStatus('diteruskan')" data-status="diteruskan">
                    <h3><?php echo $forwardedComplaints; ?></h3>
                    <p>Diteruskan</p>
                </div>
                <div class="stat-card" onclick="filterByStatus('selesai')" data-status="selesai">
                    <h3><?php echo $completedComplaints; ?></h3>
                    <p>Selesai</p>
                </div>
            </div>
            
            <!-- Complaints Table -->
            <div class="card">
                <div class="card-header">
                    <h3>Daftar Pengaduan</h3>
                    <div class="filter-section">
                        <select id="kategoriFilter" onchange="applyFilters()">
                            <option value="">Semua Kategori</option>
                            <option value="bantuan_sosial">Bantuan Sosial</option>
                            <option value="konseling_rehabilitasi">Konseling & Rehab</option>
                            <option value="rujukan_layanan">Rujukan Layanan</option>
                        </select>
                        <input type="date" id="dateFilter" onchange="applyFilters()" placeholder="Tanggal">
                        <input type="text" id="searchFilter" onkeyup="applyFilters()" placeholder="Cari pemohon...">
                    </div>
                </div>
                <div class="card-body no-padding">
                    <?php if (empty($complaints)): ?>
                        <div class="empty-state">
                            <div class="empty-state-icon">📭</div>
                            <h3>Belum Ada Pengaduan</h3>
                            <p>Belum ada pengaduan yang masuk untuk wilayah Anda.</p>
                        </div>
                    <?php else: ?>
                        <table class="data-table" id="complaintsTable">
                            <thead>
                                <tr>
                                    <th>No. Pengaduan</th>
                                    <th>Tanggal</th>
                                    <th>Pemohon</th>
                                    <th>Kategori</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($complaints as $complaint): ?>
                                    <?php $statusKey = strtolower(trim($complaint['status_pengaduan'] ?? '')); ?>
                                    <tr data-status="<?php echo $statusKey; ?>" 
                                        data-kategori="<?php echo $complaint['kategori_pengaduan']; ?>"
                                        data-tanggal="<?php echo date('Y-m-d', strtotime($complaint['tanggal_pengaduan'])); ?>"
                                        data-pemohon="<?php echo strtolower($complaint['pemohon_nama']); ?>">
                                        <td><strong>#<?php echo $complaint['id']; ?></strong></td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($complaint['tanggal_pengaduan'])); ?></td>
                                        <td><?php echo htmlspecialchars($complaint['pemohon_nama']); ?></td>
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
                                            <span class="status-badge <?php echo $statusKey; ?>">
                                                <?php echo htmlspecialchars($statusKey ?: '-'); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button class="btn btn-secondary btn-sm" onclick="viewComplaint(<?php echo $complaint['id']; ?>)">
                                                👁️ Detail
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <!-- Modal Detail Pengaduan -->
    <div class="modal-overlay" id="modal-detail">
        <div class="modal">
            <div class="modal-header">
                <h3>Detail Pengaduan</h3>
                <button class="modal-close" onclick="hideModal('modal-detail')">×</button>
            </div>
            <div class="modal-body">
                <div id="complaintDetail">
                    <!-- Detail will be loaded here -->
                </div>
                
                <div id="printBtnContainer" style="margin: 24px 0 0 0; display: flex; gap: 10px; justify-content: flex-end;">
                    <a id="printTindakLanjutBtn" href="#" class="btn btn-success print-pdf-btn" target="_blank" style="display:none; text-decoration:none; font-weight:600; font-size:1rem; padding:12px 28px; border-radius:8px; box-shadow:0 2px 8px rgba(251,192,45,0.08); transition:background 0.2s;">
                        <span style="display:inline-flex;align-items:center;gap:8px;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" style="vertical-align:middle;"><rect width="18" height="14" x="3" y="7" fill="#fff" stroke="#FBC02D" stroke-width="2" rx="2"/><path stroke="#FBC02D" stroke-width="2" d="M7 7V5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v2"/><rect width="8" height="4" x="8" y="13" fill="#FFF9C4" stroke="#FBC02D" stroke-width="2" rx="1"/><path stroke="#FBC02D" stroke-width="2" d="M12 17v-2"/></svg>
                            <span>Cetak PDF Tindak Lanjut</span>
                        </span>
                    </a>
                </div>
                <form method="POST" action="" id="updateForm" style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #E0E0E0;">
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="pengaduan_id" id="pengaduanId">
                    <div class="form-group">
                        <label for="new_status">Ubah Status Pengaduan</label>
                        <select id="new_status" name="new_status">
                            <option value="diterima">Diterima</option>
                            <option value="diproses">Diproses</option>
                            <option value="diteruskan">Diteruskan</option>
                            <option value="selesai">Selesai</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="catatan">Catatan Penanganan</label>
                        <textarea id="catatan" name="catatan" placeholder="Tambahkan catatan penanganan atau tindak lanjut..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary" style="width: 100%;">
                        Simpan Perubahan
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script src="../assets/js/app.js"></script>
    <script>
        const complaints = <?php echo json_encode($complaints); ?>;
        const role = '<?php echo $role; ?>';
        
        function showModal(modalId) {
            document.getElementById(modalId).classList.add('active');
        }
        
        function hideModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }
        
        function viewComplaint(id) {
            const complaint = complaints.find(c => c.id === id);
            if (complaint) {
                document.getElementById('pengaduanId').value = id;
                document.getElementById('new_status').value = complaint.status_pengaduan;
                document.getElementById('catatan').value = complaint.catatan_penanganan || '';
                const kategoriLabels = {
                    'bantuan_sosial': 'Permasalahan Bantuan Sosial',
                    'konseling_rehabilitasi': 'Konseling dan Rehabilitasi',
                    'rujukan_layanan': 'Rujukan Layanan'
                };
                document.getElementById('complaintDetail').innerHTML = `
                    <div class="detail-row">
                        <span class="detail-label">No. Pengaduan:</span>
                        <span class="detail-value"><strong>#${complaint.id}</strong></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Tanggal Masuk:</span>
                        <span class="detail-value">${new Date(complaint.tanggal_pengaduan).toLocaleDateString('id-ID', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit' })}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Nama Pemohon:</span>
                        <span class="detail-value">${complaint.pemohon_nama}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Alamat:</span>
                        <span class="detail-value">${complaint.user_alamat || '-'}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">No. HP:</span>
                        <span class="detail-value">${complaint.user_hp}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Kategori:</span>
                        <span class="detail-value">${kategoriLabels[complaint.kategori_pengaduan] || complaint.kategori_pengaduan}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Sub Kategori:</span>
                        <span class="detail-value">${complaint.sub_kategori_pengaduan || '-'}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Status Saat Ini:</span>
                        <span class="detail-value">
                            <span class="status-badge ${complaint.status_pengaduan}">${complaint.status_pengaduan}</span>
                        </span>
                    </div>
                    <div class="detail-row" style="border: none;">
                        <span class="detail-label">Permasalahan:</span>
                    </div>
                    <div style="background: #F5F5F5; padding: 15px; border-radius: 10px; margin-bottom: 15px; line-height: 1.6;">
                        ${complaint.permasalahan}
                    </div>
                    ${complaint.catatan_penanganan ? `
                        <div class="detail-row" style="border: none;">
                            <span class="detail-label">Catatan Sebelumnya:</span>
                        </div>
                        <div style="background: #FFF8E1; padding: 15px; border-radius: 10px; line-height: 1.6;">
                            ${complaint.catatan_penanganan}
                        </div>
                    ` : ''}
                `;
                // Atur tombol cetak dan form update status (untuk semua admin, termasuk admin kecamatan)
                var printBtn = document.getElementById('printTindakLanjutBtn');
                var printContainer = document.getElementById('printBtnContainer');
                var updateForm = document.getElementById('updateForm');
                if (printBtn && printContainer) {
                    const pdfUrl = 'laporan.php?export=pdf&id=' + complaint.id;
                    printBtn.href = pdfUrl;
                    printBtn.onclick = null;
                    if (complaint.status_pengaduan === 'selesai') {
                        printBtn.style.display = '';
                        if (updateForm) updateForm.style.display = 'none';
                        printBtn.onclick = function(e) {
                            e.preventDefault();
                            window.open(pdfUrl, '_blank');
                        };
                    } else {
                        printBtn.style.display = 'none';
                        if (updateForm) updateForm.style.display = '';
                    }
                }
                showModal('modal-detail');
            }
        }
        
        function filterByStatus(status) {
            // Update active stat card
            document.querySelectorAll('.stat-card').forEach(card => {
                card.classList.remove('active');
                if (card.dataset.status === status) {
                    card.classList.add('active');
                }
            });
            
            // Apply filters
            applyFilters();
        }
        
        function applyFilters() {
            const status = document.querySelector('.stat-card.active')?.dataset.status || '';
            const kategori = document.getElementById('kategoriFilter').value;
            const date = document.getElementById('dateFilter').value;
            const search = document.getElementById('searchFilter').value.toLowerCase();
            
            const rows = document.querySelectorAll('#complaintsTable tbody tr');
            
            rows.forEach(row => {
                const rowStatus = row.dataset.status;
                const rowKategori = row.dataset.kategori;
                const rowDate = row.dataset.tanggal;
                const rowPemohon = row.dataset.pemohon;
                
                const statusMatch = !status || rowStatus === status;
                const kategoriMatch = !kategori || rowKategori === kategori;
                const dateMatch = !date || rowDate === date;
                const searchMatch = !search || rowPemohon.includes(search);
                
                if (statusMatch && kategoriMatch && dateMatch && searchMatch) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        }
        
        // Close modal on outside click
        document.querySelectorAll('.modal-overlay').forEach(overlay => {
            overlay.addEventListener('click', function(e) {
                if (e.target === this) {
                    this.classList.remove('active');
                }
            });
        });
    </script>
</body>
</html>
