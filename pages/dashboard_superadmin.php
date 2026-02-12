<?php
session_start();
require_once '../config/koneksi.php';

// Check if user is logged in and has superadmin role
if (!isLoggedIn() || getUserRole() !== 'superadmin') {
    redirect('login.php');
}

$user = getCurrentUser();
$error = '';
$success = '';

// Handle admin creation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] == 'create_admin') {
        $nama_lengkap = sanitize($_POST['nama_lengkap'] ?? '');
        $username = sanitize($_POST['username'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $role = sanitize($_POST['role'] ?? '');
        $id_kabupaten = sanitize($_POST['id_kabupaten'] ?? '');
        $id_kecamatan = sanitize($_POST['id_kecamatan'] ?? '');
        $id_desa = sanitize($_POST['id_desa'] ?? '');
        $password = $_POST['password'] ?? '';
        
        if (empty($nama_lengkap) || empty($username) || empty($email) || empty($role) || empty($password)) {
            $error = 'Semua field harus diisi!';
        } elseif (strlen($password) < 6) {
            $error = 'Password minimal 6 karakter!';
        } else {
            // Check if username already exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                $error = 'Username sudah digunakan!';
            } else {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $insertStmt = $pdo->prepare("
                    INSERT INTO users (nama_lengkap, username, email, password, role, id_kabupaten, id_kecamatan, id_desa) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                
                try {
                    $insertStmt->execute([
                        $nama_lengkap, $username, $email, $hashedPassword, $role,
                        !empty($id_kabupaten) ? $id_kabupaten : null,
                        !empty($id_kecamatan) ? $id_kecamatan : null,
                        !empty($id_desa) ? $id_desa : null
                    ]);
                    $success = 'Admin berhasil dibuat!';
                } catch (PDOException $e) {
                    $error = 'Terjadi kesalahan! Silakan coba lagi.';
                }
            }
        }
    } elseif ($_POST['action'] == 'delete_user') {
        $userId = sanitize($_POST['user_id'] ?? '');
        if (!empty($userId) && $userId != $user['id']) {
            try {
                $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                $stmt->execute([$userId]);
                $success = 'User berhasil dihapus!';
            } catch (PDOException $e) {
                $error = 'Gagal menghapus user!';
            }
        }
    }
}

// Get statistics
$totalUsers = $pdo->query("SELECT COUNT(*) FROM users WHERE role != 'superadmin'")->fetchColumn();
$totalAdmins = $pdo->query("SELECT COUNT(*) FROM users WHERE role IN ('admin_kabupaten', 'admin_kecamatan', 'admin_desa')")->fetchColumn();
$totalPemohon = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'pemohon'")->fetchColumn();
$totalPengaduan = $pdo->query("SELECT COUNT(*) FROM pengaduan")->fetchColumn();

// Get all users
$stmt = $pdo->query("SELECT * FROM users WHERE role != 'superadmin' ORDER BY created_at DESC");
$users = $stmt->fetchAll();

// Get kabupaten data
$kabupatenData = $pdo->query("SELECT * FROM kabupaten ORDER BY nama_kabupaten")->fetchAll();

// Get recent complaints
$recentComplaints = $pdo->query("SELECT p.*, u.nama_lengkap as pemohon_nama 
                                  FROM pengaduan p 
                                  LEFT JOIN users u ON p.id_user = u.id 
                                  ORDER BY p.tanggal_pengaduan DESC LIMIT 10")->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Superadmin - Pusat Pelayanan Pengaduan Sosial</title>
    <link rel="stylesheet" href="../assets/css/style.css">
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
            background: linear-gradient(135deg, #FBC02D 0%, #FFF9C4 100%);
            color: var(--text-primary);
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
            grid-template-columns: repeat(4, 1fr);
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
        
        .stat-card-icon.green { background: #FFF9C4; color: #FBC02D; }
        .stat-card-icon.blue { background: #E3F2FD; color: #1976D2; }
        .stat-card-icon.orange { background: #FFF3E0; color: #F57C00; }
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
            background: #FBC02D;
            color: var(--text-primary);
        }

        .btn-primary:hover {
            background: #FFA000;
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
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 14px 18px;
            border: 2px solid #E0E0E0;
            border-radius: 10px;
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #FBC02D;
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
        
        .role-badge {
            display: inline-block;
            padding: 6px 14px;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: capitalize;
        }
        
        .role-badge.superadmin { background: #F3E5F5; color: #7B1FA2; }
        .role-badge.admin_kabupaten { background: #E3F2FD; color: #1565C0; }
        .role-badge.admin_kecamatan { background: #FFF8E1; color: #FBC02D; }
        .role-badge.admin_desa { background: #FFF3E0; color: #E65100; }
        .role-badge.pemohon { background: #FFEBEE; color: #C62828; }
        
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
        }
        
        .modal-overlay.active {
            display: flex;
        }
        
        .modal {
            background: white;
            border-radius: 20px;
            max-width: 500px;
            width: 90%;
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
        
        .action-btns {
            display: flex;
            gap: 8px;
        }
        
        .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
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
            
            .grid-2 {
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
                    <div class="sidebar-avatar">👤</div>
                    <div class="sidebar-user-info">
                        <h4><?php echo htmlspecialchars($user['nama_lengkap']); ?></h4>
                        <span>Superadmin</span>
                    </div>
                </div>
            </div>
            <nav class="sidebar-nav">
                <a href="dashboard_superadmin.php" class="active">
                    <span>📊</span> Dashboard
                </a>
                <a href="#" onclick="showModal('modal-admin')">
                    <span>➕</span> Tambah Admin
                </a>
                <a href="kelola_pengaduan.php">
                    <span>📋</span> Kelola Pengaduan
                </a>
                <a href="kelola_jenis_bantuan.php">
                    <span>🎁</span> Jenis Bantuan
                </a>
                <a href="kelola_admin.php">
                    <span>👥</span> Kelola Admin Desa
                </a>
                <a href="laporan.php">
                    <span>📈</span> Laporan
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
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="page-header">
                <h1>Dashboard Superadmin</h1>
                <p>Selamat datang, <?php echo htmlspecialchars($user['nama_lengkap']); ?>!</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <!-- Statistics -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-card-icon green">👥</div>
                    <div class="stat-card-info">
                        <h3><?php echo $totalUsers; ?></h3>
                        <p>Total User</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-card-icon blue">👮</div>
                    <div class="stat-card-info">
                        <h3><?php echo $totalAdmins; ?></h3>
                        <p>Total Admin</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-card-icon orange">🙋</div>
                    <div class="stat-card-info">
                        <h3><?php echo $totalPemohon; ?></h3>
                        <p>Total Pemohon</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-card-icon purple">📝</div>
                    <div class="stat-card-info">
                        <h3><?php echo $totalPengaduan; ?></h3>
                        <p>Total Pengaduan</p>
                    </div>
                </div>
            </div>
            
            <div class="grid-2">
                <!-- Recent Users -->
                <div class="card">
                    <div class="card-header">
                        <h3>User Terbaru</h3>
                        <button class="btn btn-primary btn-sm" onclick="showModal('modal-admin')">
                            ➕ Tambah Admin
                        </button>
                    </div>
                    <div class="card-body" style="padding: 0;">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Nama</th>
                                    <th>Username</th>
                                    <th>Role</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (array_slice($users, 0, 5) as $u): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($u['nama_lengkap']); ?></td>
                                        <td><?php echo htmlspecialchars($u['username']); ?></td>
                                        <td>
                                            <span class="role-badge <?php echo $u['role']; ?>">
                                                <?php echo str_replace('_', ' ', htmlspecialchars($u['role'])); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- Recent Complaints -->
                <div class="card">
                    <div class="card-header">
                        <h3>Pengaduan Terbaru</h3>
                        <a href="kelola_pengaduan.php" class="btn btn-secondary btn-sm">Lihat Semua</a>
                    </div>
                    <div class="card-body" style="padding: 0;">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Pemohon</th>
                                    <th>Kategori</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentComplaints as $complaint): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($complaint['pemohon_nama'] ?? 'Anonim'); ?></td>
                                        <td><?php echo htmlspecialchars($complaint['kategori_pengaduan']); ?></td>
                                        <td>
                                            <span class="status-badge <?php echo $complaint['status_pengaduan']; ?>">
                                                <?php echo htmlspecialchars($complaint['status_pengaduan']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Modal Tambah Admin -->
    <div class="modal-overlay" id="modal-admin">
        <div class="modal">
            <div class="modal-header">
                <h3>Tambah Admin Baru</h3>
                <button class="modal-close" onclick="hideModal('modal-admin')">×</button>
            </div>
            <div class="modal-body">
                <form method="POST" action="">
                    <input type="hidden" name="action" value="create_admin">
                    
                    <div class="form-group">
                        <label for="nama_lengkap">Nama Lengkap</label>
                        <input type="text" id="nama_lengkap" name="nama_lengkap" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="role">Role Admin</label>
                        <select id="role" name="role" required onchange="toggleWilayah()">
                            <option value="">Pilih Role...</option>
                            <option value="admin_kabupaten">Admin Kabupaten</option>
                            <option value="admin_kecamatan">Admin Kecamatan</option>
                            <option value="admin_desa">Admin Desa</option>
                        </select>
                    </div>
                    
                    <div class="form-group" id="kabupaten-group" style="display: none;">
                        <label for="id_kabupaten">Kabupaten</label>
                        <select id="id_kabupaten" name="id_kabupaten">
                            <option value="">Pilih Kabupaten...</option>
                            <?php foreach ($kabupatenData as $kab): ?>
                                <option value="<?php echo $kab['id']; ?>"><?php echo htmlspecialchars($kab['nama_kabupaten']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group" id="kecamatan-group" style="display: none;">
                        <label for="id_kecamatan">Kecamatan</label>
                        <select id="id_kecamatan" name="id_kecamatan">
                            <option value="">Pilih Kecamatan...</option>
                        </select>
                    </div>
                    
                    <div class="form-group" id="desa-group" style="display: none;">
                        <label for="id_desa">Desa</label>
                        <select id="id_desa" name="id_desa">
                            <option value="">Pilih Desa...</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" required minlength="6">
                    </div>
                    
                    <div class="modal-footer" style="padding: 0; border: 0; margin-top: 25px;">
                        <button type="button" class="btn btn-secondary" onclick="hideModal('modal-admin')">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="../assets/js/app.js"></script>
    <script>
        function showModal(modalId) {
            document.getElementById(modalId).classList.add('active');
        }
        
        function hideModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }
        
        function toggleWilayah() {
            const role = document.getElementById('role').value;
            const kabupatenGroup = document.getElementById('kabupaten-group');
            const kecamatanGroup = document.getElementById('kecamatan-group');
            const desaGroup = document.getElementById('desa-group');
            
            kabupatenGroup.style.display = 'none';
            kecamatanGroup.style.display = 'none';
            desaGroup.style.display = 'none';
            
            if (role === 'admin_kabupaten') {
                kabupatenGroup.style.display = 'block';
            } else if (role === 'admin_kecamatan') {
                kabupatenGroup.style.display = 'block';
                kecamatanGroup.style.display = 'block';
            } else if (role === 'admin_desa') {
                kabupatenGroup.style.display = 'block';
                kecamatanGroup.style.display = 'block';
                desaGroup.style.display = 'block';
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
    </script>
</body>
</html>
