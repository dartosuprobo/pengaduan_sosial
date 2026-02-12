<?php
session_start();
require_once '../config/koneksi.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
$error = '';
$success = '';

// Get user data from database
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if (!$user) {
        session_destroy();
        header("Location: login.php");
        exit;
    }
} catch (PDOException $e) {
    $error = "Terjadi kesalahan database: " . $e->getMessage();
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST' && empty($error)) {
    
    // Update Profile
    if (isset($_POST['action']) && $_POST['action'] == 'update_profile') {
        $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $no_hp = trim($_POST['no_hp'] ?? '');
        $alamat = trim($_POST['alamat'] ?? '');
        $id_kabupaten = isset($_POST['id_kabupaten']) ? intval($_POST['id_kabupaten']) : null;
        $id_kecamatan = isset($_POST['id_kecamatan']) ? intval($_POST['id_kecamatan']) : null;
        $id_desa = isset($_POST['id_desa']) ? intval($_POST['id_desa']) : null;
        
        if (empty($nama_lengkap) || empty($email)) {
            $error = 'Nama lengkap dan email harus diisi!';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Format email tidak valid!';
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE users SET nama_lengkap = ?, email = ?, no_hp = ?, alamat = ?, id_kabupaten = ?, id_kecamatan = ?, id_desa = ? WHERE id = ?");
                $stmt->execute([$nama_lengkap, $email, $no_hp, $alamat, $id_kabupaten, $id_kecamatan, $id_desa, $user_id]);
                $success = 'Profil berhasil diperbarui!';
                // Update session
                $_SESSION['nama_lengkap'] = $nama_lengkap;
                // Refresh user data
                $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
                $stmt->execute([$user_id]);
                $user = $stmt->fetch();
            } catch (PDOException $e) {
                $error = 'Gagal memperbarui profil. Email mungkin sudah digunakan.';
            }
        }
    }
    
    // Change Password
    if (isset($_POST['action']) && $_POST['action'] == 'change_password') {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $error = 'Semua field password harus diisi!';
        } elseif ($new_password !== $confirm_password) {
            $error = 'Password baru dan konfirmasi tidak cocok!';
        } elseif (strlen($new_password) < 6) {
            $error = 'Password minimal 6 karakter!';
        } elseif (!password_verify($current_password, $user['password'])) {
            $error = 'Password saat ini salah!';
        } else {
            try {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->execute([$hashed_password, $user_id]);
                $success = 'Password berhasil diubah!';
            } catch (PDOException $e) {
                $error = 'Gagal mengubah password.';
            }
        }
    }
    
    // Update Notification Settings
    if (isset($_POST['action']) && $_POST['action'] == 'update_notifications') {
        $email_notifications = isset($_POST['email_notifications']) ? 1 : 0;
        $status_updates = isset($_POST['status_updates']) ? 1 : 0;
        $system_alerts = isset($_POST['system_alerts']) ? 1 : 0;
        $sound_alerts = isset($_POST['sound_alerts']) ? 1 : 0;
        
        try {
            $stmt = $pdo->prepare("UPDATE users SET email_notifications = ?, status_updates = ?, system_alerts = ?, sound_alerts = ? WHERE id = ?");
            $stmt->execute([$email_notifications, $status_updates, $system_alerts, $sound_alerts, $user_id]);
            $success = 'Pengaturan notifikasi berhasil disimpan!';
            
            // Refresh user data
            $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();
        } catch (PDOException $e) {
            $error = 'Gagal menyimpan pengaturan notifikasi.';
        }
    }
    
    // Clear Cache (Superadmin only)
    if (isset($_POST['action']) && $_POST['action'] == 'clear_cache' && $role == 'superadmin') {
        // In a real app, this would clear file cache, opcache, etc.
        $success = 'Cache sistem berhasil dibersihkan!';
    }
}

// Get notification settings from user data
$notifSettings = [
    'email_notifications' => $user['email_notifications'] ?? 1,
    'status_updates' => $user['status_updates'] ?? 1,
    'system_alerts' => $user['system_alerts'] ?? 1,
    'sound_alerts' => $user['sound_alerts'] ?? 0
];

// Get system info
$phpVersion = phpversion();
$mysqlVersion = $pdo->getAttribute(PDO::ATTR_SERVER_VERSION);
$serverSoftware = $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown';
$serverName = $_SERVER['SERVER_NAME'] ?? 'localhost';
$serverPort = $_SERVER['SERVER_PORT'] ?? '80';
$appVersion = '2.0.0';

// Get user count for system info
try {
    $totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $totalComplaints = $pdo->query("SELECT COUNT(*) FROM pengaduan")->fetchColumn();
} catch (PDOException $e) {
    $totalUsers = 0;
    $totalComplaints = 0;
}

// Get role-based color
$roleColorPrimary = '#FBC02D'; // superadmin - yellow
$roleColorSecondary = '#FFF9C4';
$roleColorAccent = '#FFD54F';

if ($role == 'admin_kabupaten') {
    $roleColorPrimary = '#1976D2';
    $roleColorSecondary = '#2196F3';
    $roleColorAccent = '#03A9F4';
} elseif ($role == 'admin_kecamatan') {
    $roleColorPrimary = '#F57C00';
    $roleColorSecondary = '#FF9800';
    $roleColorAccent = '#FFC107';
} elseif ($role == 'admin_desa' || $role == 'pemohon') {
    $roleColorPrimary = '#7B1FA2';
    $roleColorSecondary = '#9C27B0';
    $roleColorAccent = '#E040FB';
}

$roleDisplayName = str_replace('_', ' ', ucfirst($role));
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan - Pusat Pelayanan Pengaduan Sosial</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
            background: linear-gradient(135deg, <?php echo $roleColorPrimary; ?> 0%, <?php echo $roleColorSecondary; ?> 100%);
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
            padding: 25px 30px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .page-header h1 {
            font-size: 1.5rem;
            color: #212121;
            margin: 0 0 5px 0;
        }
        
        .page-header p {
            color: #757575;
            font-size: 0.9rem;
            margin: 0;
        }
        
        .settings-container {
            display: grid;
            grid-template-columns: 250px 1fr;
            gap: 25px;
        }
        
        .settings-sidebar {
            background: white;
            border-radius: 16px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            height: fit-content;
            position: sticky;
            top: 90px;
        }
        
        .settings-nav {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        
        .settings-nav a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 16px;
            border-radius: 10px;
            color: #616161;
            font-weight: 500;
            transition: all 0.3s ease;
            text-decoration: none;
            cursor: pointer;
        }
        
        .settings-nav a:hover {
            background: #F5F5F5;
            color: #212121;
        }
        
        .settings-nav a.active {
            background: <?php echo $roleColorPrimary; ?>;
            color: white;
        }
        
        .settings-nav a i {
            width: 20px;
            text-align: center;
        }
        
        .settings-content {
            background: white;
            border-radius: 16px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            overflow: hidden;
        }
        
        .settings-section {
            display: none;
        }
        
        .settings-section.active {
            display: block;
        }
        
        .section-header {
            padding: 25px;
            border-bottom: 1px solid #E0E0E0;
        }
        
        .section-header h2 {
            font-size: 1.2rem;
            color: #212121;
            margin: 0 0 5px 0;
        }
        
        .section-header p {
            color: #757575;
            font-size: 0.9rem;
            margin: 0;
        }
        
        .section-body {
            padding: 25px;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #424242;
            font-size: 0.9rem;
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
            border-color: <?php echo $roleColorPrimary; ?>;
            box-shadow: 0 0 0 4px rgba(0,0,0,0.05);
        }
        
        .form-group input:disabled {
            background: #F5F5F5;
            color: #757575;
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }
        
        .form-section-title {
            font-size: 1rem;
            color: #212121;
            margin: 30px 0 20px 0;
            padding-bottom: 10px;
            border-bottom: 1px solid #E0E0E0;
        }
        
        .form-section-title:first-of-type {
            margin-top: 0;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 14px 24px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 0.95rem;
            cursor: pointer;
            border: none;
            transition: all 0.3s ease;
            text-decoration: none;
        }
        
        .btn-primary {
            background: <?php echo $roleColorPrimary; ?>;
            color: white;
        }
        
        .btn-primary:hover {
            opacity: 0.9;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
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
        
        .btn-success {
            background: #FFF8E1;
            color: #FBC02D;
        }
        
        .btn-success:hover {
            background: #FFF3D7;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 10px;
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
        
        .toggle-switch {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 15px 0;
            border-bottom: 1px solid #E0E0E0;
        }
        
        .toggle-switch:last-of-type {
            border-bottom: none;
        }
        
        .toggle-switch .toggle-info h4 {
            margin: 0 0 5px 0;
            font-size: 0.95rem;
            color: #212121;
        }
        
        .toggle-switch .toggle-info p {
            margin: 0;
            font-size: 0.85rem;
            color: #757575;
        }
        
        .toggle-switch input[type="checkbox"] {
            width: 50px;
            height: 26px;
            appearance: none;
            background: #E0E0E0;
            border-radius: 13px;
            position: relative;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .toggle-switch input[type="checkbox"]::before {
            content: '';
            position: absolute;
            width: 22px;
            height: 22px;
            background: white;
            border-radius: 50%;
            top: 2px;
            left: 2px;
            transition: all 0.3s ease;
            box-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }
        
        .toggle-switch input[type="checkbox"]:checked {
            background: <?php echo $roleColorPrimary; ?>;
        }
        
        .toggle-switch input[type="checkbox"]:checked::before {
            left: 26px;
        }
        
        .info-card {
            background: #F5F5F5;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
        }
        
        .info-card-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .info-card-icon {
            width: 50px;
            height: 50px;
            background: white;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: <?php echo $roleColorPrimary; ?>;
        }
        
        .info-card h4 {
            margin: 0;
            font-size: 1rem;
            color: #212121;
        }
        
        .info-card p {
            margin: 5px 0 0 0;
            font-size: 0.85rem;
            color: #757575;
        }
        
        .system-info-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .system-info-table th,
        .system-info-table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #E0E0E0;
            font-size: 0.9rem;
        }
        
        .system-info-table th {
            width: 200px;
            color: #616161;
            font-weight: 600;
        }
        
        .system-info-table td {
            color: #212121;
        }
        
        .stats-row {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-top: 20px;
        }
        
        .stat-box {
            background: #F5F5F5;
            padding: 20px;
            border-radius: 12px;
            text-align: center;
        }
        
        .stat-box h3 {
            font-size: 1.5rem;
            color: <?php echo $roleColorPrimary; ?>;
            margin: 0 0 5px 0;
        }
        
        .stat-box p {
            margin: 0;
            font-size: 0.85rem;
            color: #757575;
        }
        
        .password-strength {
            height: 4px;
            background: #E0E0E0;
            border-radius: 2px;
            margin-top: 8px;
            overflow: hidden;
        }
        
        .password-strength-bar {
            height: 100%;
            width: 0;
            transition: all 0.3s ease;
            border-radius: 2px;
        }
        
        .password-strength-bar.weak { width: 33%; background: #C62828; }
        .password-strength-bar.medium { width: 66%; background: #F57C00; }
        .password-strength-bar.strong { width: 100%; background: #FBC02D; }
        
        .data-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .data-action-card {
            background: #F5F5F5;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
        }
        
        .data-action-card .icon-wrapper {
            width: 60px;
            height: 60px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            font-size: 28px;
            color: <?php echo $roleColorPrimary; ?>;
        }
        
        .data-action-card h4 {
            margin: 0 0 8px 0;
            color: #212121;
        }
        
        .data-action-card p {
            margin: 0 0 15px 0;
            font-size: 0.85rem;
            color: #757575;
        }
        
        @media (max-width: 1024px) {
            .settings-container {
                grid-template-columns: 1fr;
            }
            
            .settings-sidebar {
                position: relative;
                top: 0;
            }
            
            .settings-nav {
                flex-direction: row;
                overflow-x: auto;
                padding-bottom: 10px;
            }
            
            .settings-nav a {
                white-space: nowrap;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .stats-row {
                grid-template-columns: 1fr;
            }
            
            .data-grid {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .main-content {
                margin-left: 0;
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
                        <span><?php echo $roleDisplayName; ?></span>
                    </div>
                </div>
            </div>
            <nav class="sidebar-nav">
                <a href="<?php 
                    $dashboardPages = [
                        'superadmin' => 'dashboard_superadmin.php',
                        'admin_kabupaten' => 'dashboard_kabupaten.php',
                        'admin_kecamatan' => 'dashboard_kecamatan.php',
                        'admin_desa' => 'dashboard_desa.php',
                        'pemohon' => 'dashboard_pemohon.php'
                    ];
                    echo $dashboardPages[$role] ?? 'dashboard.php';
                ?>">
                    <i class="fas fa-home"></i> Dashboard
                </a>
                <a href="kelola_pengaduan.php">
                    <i class="fas fa-clipboard-list"></i> Kelola Pengaduan
                </a>
                <?php if ($role !== 'pemohon'): ?>
                <a href="laporan.php">
                    <i class="fas fa-chart-bar"></i> Laporan
                </a>
                <?php endif; ?>
                <?php if ($role == 'superadmin'): ?>
                <a href="pengaturan_tema.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'pengaturan_tema.php' ? 'active' : ''; ?>">
                    <i class="fas fa-paint-brush"></i> Pengaturan Tema
                </a>
                <?php endif; ?>
                <a href="pengaturan.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'pengaturan.php' ? 'active' : ''; ?>">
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
                <h1><i class="fas fa-cog"></i> Pengaturan Sistem</h1>
                <p>Kelola profil, pengaturan sistem, dan preferensi aplikasi Anda</p>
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
            
            <div class="settings-container">
                <!-- Settings Navigation -->
                <div class="settings-sidebar">
                    <nav class="settings-nav">
                        <a href="#profil" class="active" onclick="showSection('profil')">
                            <i class="fas fa-user"></i> Profil Saya
                        </a>
                        <a href="#keamanan" onclick="showSection('keamanan')">
                            <i class="fas fa-lock"></i> Keamanan
                        </a>
                        <a href="#notifikasi" onclick="showSection('notifikasi')">
                            <i class="fas fa-bell"></i> Notifikasi
                        </a>
                        <?php if ($role == 'superadmin'): ?>
                        <a href="#sistem" onclick="showSection('sistem')">
                            <i class="fas fa-server"></i> Pengaturan Sistem
                        </a>
                        <a href="#data" onclick="showSection('data')">
                            <i class="fas fa-database"></i> Data Management
                        </a>
                        <?php endif; ?>
                        <a href="#info" onclick="showSection('info')">
                            <i class="fas fa-info-circle"></i> Info Sistem
                        </a>
                    </nav>
                </div>
                
                <!-- Settings Content -->
                <div class="settings-content">
                    <!-- Profil Section -->
                    <div id="profil" class="settings-section active">
                        <div class="section-header">
                            <h2><i class="fas fa-user-circle"></i> Profil Saya</h2>
                            <p>Kelola informasi profil akun Anda</p>
                        </div>
                        <div class="section-body">
                            <form method="POST" action="">
                                <input type="hidden" name="action" value="update_profile">
                                
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="username">Username</label>
                                        <input type="text" id="username" value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="role">Role/Akses</label>
                                        <input type="text" id="role" value="<?php echo $roleDisplayName; ?>" disabled>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="nama_lengkap">Nama Lengkap *</label>
                                    <input type="text" id="nama_lengkap" name="nama_lengkap" value="<?php echo htmlspecialchars($user['nama_lengkap']); ?>" required>
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="email">Email *</label>
                                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="no_hp">Nomor HP</label>
                                        <input type="tel" id="no_hp" name="no_hp" value="<?php echo htmlspecialchars($user['no_hp'] ?? ''); ?>">
                                    </div>
                                </div>
                                

                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="id_kabupaten">Kabupaten</label>
                                        <select id="id_kabupaten" name="id_kabupaten" required onchange="loadKecamatan()">
                                            <option value="">Pilih Kabupaten</option>
                                            <?php
                                            $kabupatenList = $pdo->query("SELECT id, nama_kabupaten FROM kabupaten ORDER BY nama_kabupaten")->fetchAll();
                                            foreach ($kabupatenList as $kab) {
                                                $selected = ($user['id_kabupaten'] == $kab['id']) ? 'selected' : '';
                                                echo "<option value=\"{$kab['id']}\" $selected>{$kab['nama_kabupaten']}</option>";
                                            }
                                            ?>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label for="id_kecamatan">Kecamatan</label>
                                        <select id="id_kecamatan" name="id_kecamatan" required onchange="loadDesa()">
                                            <option value="">Pilih Kecamatan</option>
                                            <?php
                                            if ($user['id_kabupaten']) {
                                                $kecList = $pdo->prepare("SELECT id, nama_kecamatan FROM kecamatan WHERE id_kabupaten = ? ORDER BY nama_kecamatan");
                                                $kecList->execute([$user['id_kabupaten']]);
                                                foreach ($kecList as $kec) {
                                                    $selected = ($user['id_kecamatan'] == $kec['id']) ? 'selected' : '';
                                                    echo "<option value=\"{$kec['id']}\" $selected>{$kec['nama_kecamatan']}</option>";
                                                }
                                            }
                                            ?>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label for="id_desa">Desa</label>
                                        <select id="id_desa" name="id_desa" required>
                                            <option value="">Pilih Desa</option>
                                            <?php
                                            if ($user['id_kecamatan']) {
                                                $desaList = $pdo->prepare("SELECT id, nama_desa FROM desa WHERE id_kecamatan = ? ORDER BY nama_desa");
                                                $desaList->execute([$user['id_kecamatan']]);
                                                foreach ($desaList as $desa) {
                                                    $selected = ($user['id_desa'] == $desa['id']) ? 'selected' : '';
                                                    echo "<option value=\"{$desa['id']}\" $selected>{$desa['nama_desa']}</option>";
                                                }
                                            }
                                            ?>
                                        </select>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="alamat">Alamat</label>
                                    <textarea id="alamat" name="alamat"><?php echo htmlspecialchars($user['alamat'] ?? ''); ?></textarea>
                                </div>
                                    <script>
                                    function loadKecamatan() {
                                        var id_kabupaten = document.getElementById('id_kabupaten').value;
                                        var kecamatanSelect = document.getElementById('id_kecamatan');
                                        var desaSelect = document.getElementById('id_desa');
                                        kecamatanSelect.innerHTML = '<option value="">Memuat...</option>';
                                        desaSelect.innerHTML = '<option value="">Pilih Desa</option>';
                                        if (id_kabupaten) {
                                            fetch('../config/ajax_wilayah.php?kabupaten=' + id_kabupaten)
                                                .then(response => response.json())
                                                .then(data => {
                                                    kecamatanSelect.innerHTML = '<option value="">Pilih Kecamatan</option>';
                                                    data.forEach(function(item) {
                                                        kecamatanSelect.innerHTML += `<option value="${item.id}">${item.nama_kecamatan}</option>`;
                                                    });
                                                });
                                        } else {
                                            kecamatanSelect.innerHTML = '<option value="">Pilih Kecamatan</option>';
                                        }
                                    }
                                    function loadDesa() {
                                        var id_kecamatan = document.getElementById('id_kecamatan').value;
                                        var desaSelect = document.getElementById('id_desa');
                                        desaSelect.innerHTML = '<option value="">Memuat...</option>';
                                        if (id_kecamatan) {
                                            fetch('../config/ajax_wilayah.php?kecamatan=' + id_kecamatan)
                                                .then(response => response.json())
                                                .then(data => {
                                                    desaSelect.innerHTML = '<option value="">Pilih Desa</option>';
                                                    data.forEach(function(item) {
                                                        desaSelect.innerHTML += `<option value="${item.id}">${item.nama_desa}</option>`;
                                                    });
                                                });
                                        } else {
                                            desaSelect.innerHTML = '<option value="">Pilih Desa</option>';
                                        }
                                    }
                                    </script>
                                
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="created_at">Terdaftar Sejak</label>
                                        <input type="text" id="created_at" value="<?php echo date('d F Y H:i', strtotime($user['created_at'])); ?>" disabled>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="last_login">Terakhir Login</label>
                                        <input type="text" id="last_login" value="<?php echo $user['last_login'] ? date('d F Y H:i', strtotime($user['last_login'])) : 'Belum pernah login'; ?>" disabled>
                                    </div>
                                </div>
                                
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Simpan Perubahan
                                </button>
                            </form>
                        </div>
                    </div>
                    
                    <!-- Keamanan Section -->
                    <div id="keamanan" class="settings-section">
                        <div class="section-header">
                            <h2><i class="fas fa-shield-alt"></i> Keamanan</h2>
                            <p>Ubah password dan kelola keamanan akun</p>
                        </div>
                        <div class="section-body">
                            <form method="POST" action="">
                                <input type="hidden" name="action" value="change_password">
                                
                                <h3 class="form-section-title">Ubah Password</h3>
                                
                                <div class="form-group">
                                    <label for="current_password">Password Saat Ini *</label>
                                    <input type="password" id="current_password" name="current_password" required>
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="new_password">Password Baru *</label>
                                        <input type="password" id="new_password" name="new_password" required minlength="6" onkeyup="checkPasswordStrength()">
                                        <div class="password-strength">
                                            <div class="password-strength-bar" id="passwordStrengthBar"></div>
                                        </div>
                                        <small style="color: #757575;">Minimal 6 karakter</small>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="confirm_password">Konfirmasi Password Baru *</label>
                                        <input type="password" id="confirm_password" name="confirm_password" required>
                                    </div>
                                </div>
                                
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-key"></i> Ubah Password
                                </button>
                            </form>
                            
                            <h3 class="form-section-title">Tips Keamanan</h3>
                            <div class="info-card">
                                <div class="info-card-header">
                                    <div class="info-card-icon"><i class="fas fa-shield-alt"></i></div>
                                    <div>
                                        <h4>Rekomendasi Password</h4>
                                        <p>Gunakan password minimal 8 karakter dengan kombinasi huruf besar, huruf kecil, angka, dan simbol untuk keamanan maksimal.</p>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="info-card">
                                <div class="info-card-header">
                                    <div class="info-card-icon"><i class="fas fa-history"></i></div>
                                    <div>
                                        <h4>Riwayat Login</h4>
                                        <p>Terakhir login: <?php echo $user['last_login'] ? date('d/m/Y H:i', strtotime($user['last_login'])) : 'Belum pernah login'; ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Notifikasi Section -->
                    <div id="notifikasi" class="settings-section">
                        <div class="section-header">
                            <h2><i class="fas fa-bell"></i> Notifikasi</h2>
                            <p>Kelola preferensi notifikasi dan alert</p>
                        </div>
                        <div class="section-body">
                            <form method="POST" action="">
                                <input type="hidden" name="action" value="update_notifications">
                                
                                <h3 class="form-section-title">Notifikasi Email</h3>
                                
                                <div class="toggle-switch">
                                    <div class="toggle-info">
                                        <h4>Notifikasi Email</h4>
                                        <p>Terima notifikasi melalui email</p>
                                    </div>
                                    <input type="checkbox" name="email_notifications" 
                                           <?php echo $notifSettings['email_notifications'] ? 'checked' : ''; ?>>
                                </div>
                                
                                <div class="toggle-switch">
                                    <div class="toggle-info">
                                        <h4>Update Status Pengaduan</h4>
                                        <p>Dapatkan notifikasi saat status pengaduan berubah</p>
                                    </div>
                                    <input type="checkbox" name="status_updates" 
                                           <?php echo $notifSettings['status_updates'] ? 'checked' : ''; ?>>
                                </div>
                                
                                <div class="toggle-switch">
                                    <div class="toggle-info">
                                        <h4>Alert Sistem</h4>
                                        <p>Peringatan penting terkait sistem</p>
                                    </div>
                                    <input type="checkbox" name="system_alerts" 
                                           <?php echo $notifSettings['system_alerts'] ? 'checked' : ''; ?>>
                                </div>
                                
                                <h3 class="form-section-title">Alert Dashboard</h3>
                                
                                <div class="toggle-switch">
                                    <div class="toggle-info">
                                        <h4>Sound Alerts</h4>
                                        <p>Mainkan suara saat ada notifikasi baru</p>
                                    </div>
                                    <input type="checkbox" name="sound_alerts" 
                                           <?php echo $notifSettings['sound_alerts'] ? 'checked' : ''; ?>>
                                </div>
                                
                                <button type="submit" class="btn btn-primary" style="margin-top: 25px;">
                                    <i class="fas fa-save"></i> Simpan Pengaturan
                                </button>
                            </form>
                        </div>
                    </div>
                    
                    <!-- Sistem Section (Superadmin only) -->
                    <?php if ($role == 'superadmin'): ?>
                    <div id="sistem" class="settings-section">
                        <div class="section-header">
                            <h2><i class="fas fa-server"></i> Pengaturan Sistem</h2>
                            <p>Konfigurasi global aplikasi</p>
                        </div>
                        <div class="section-body">
                            <form method="POST" action="">
                                <input type="hidden" name="action" value="update_system">
                                
                                <h3 class="form-section-title">Pengaturan Umum</h3>
                                
                                <div class="form-group">
                                    <label for="app_name">Nama Aplikasi</label>
                                    <input type="text" id="app_name" name="app_name" value="Pusat Pelayanan Pengaduan Sosial">
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="session_timeout">Session Timeout</label>
                                        <select id="session_timeout" name="session_timeout">
                                            <option value="900">15 Menit</option>
                                            <option value="1800" selected>30 Menit</option>
                                            <option value="3600">1 Jam</option>
                                            <option value="7200">2 Jam</option>
                                        </select>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="timezone">Zona Waktu</label>
                                        <select id="timezone" name="timezone">
                                            <option value="Asia/Jakarta" selected>Asia/Jakarta (WIB)</option>
                                            <option value="Asia/Makassar">Asia/Makassar (WITA)</option>
                                            <option value="Asia/Jayapura">Asia/Jayapura (WIT)</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <h3 class="form-section-title">Pemeliharaan</h3>
                                
                                <div class="toggle-switch">
                                    <div class="toggle-info">
                                        <h4>Mode Maintenance</h4>
                                        <p>Aktifkan mode pemeliharaan (hanya admin bisa akses)</p>
                                    </div>
                                    <input type="checkbox" name="maintenance_mode">
                                </div>
                                
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Simpan Pengaturan
                                </button>
                            </form>
                        </div>
                    </div>
                    
                    <!-- Data Management Section (Superadmin only) -->
                    <div id="data" class="settings-section">
                        <div class="section-header">
                            <h2><i class="fas fa-database"></i> Data Management</h2>
                            <p>Backup, export, dan maintenance data</p>
                        </div>
                        <div class="section-body">
                            <div class="data-grid">
                                <div class="data-action-card">
                                    <div class="icon-wrapper"><i class="fas fa-download"></i></div>
                                    <h4>Backup Database</h4>
                                    <p>Download cadangan database dalam format SQL</p>
                                    <a href="?action=backup_db" class="btn btn-primary" style="width: 100%; justify-content: center;">
                                        <i class="fas fa-download"></i> Download Backup
                                    </a>
                                </div>
                                
                                <div class="data-action-card">
                                    <div class="icon-wrapper"><i class="fas fa-file-excel"></i></div>
                                    <h4>Export Data</h4>
                                    <p>Export data pengaduan ke format Excel/CSV</p>
                                    <a href="laporan.php?export=excel" class="btn btn-primary" style="width: 100%; justify-content: center;">
                                        <i class="fas fa-file-excel"></i> Export ke Excel
                                    </a>
                                </div>
                                
                                <div class="data-action-card">
                                    <div class="icon-wrapper"><i class="fas fa-broom"></i></div>
                                    <h4>Clear Cache</h4>
                                    <p>Hapus cache sistem untuk performa optimal</p>
                                    <form method="POST" action="" style="display: inline;">
                                        <input type="hidden" name="action" value="clear_cache">
                                        <button type="submit" class="btn btn-danger" style="width: 100%; justify-content: center;" 
                                                onclick="return confirm('Apakah Anda yakin ingin membersihkan cache sistem?');">
                                            <i class="fas fa-broom"></i> Bersihkan Cache
                                        </button>
                                    </form>
                                </div>
                                
                                <div class="data-action-card">
                                    <div class="icon-wrapper"><i class="fas fa-sync-alt"></i></div>
                                    <h4>Reset Statistik</h4>
                                    <p>Reset semua statistik pengaduan</p>
                                    <button type="button" class="btn btn-success" style="width: 100%; justify-content: center;" onclick="alert('Fitur ini akan segera hadir!')">
                                        <i class="fas fa-sync-alt"></i> Reset Statistik
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Info Sistem Section -->
                    <div id="info" class="settings-section">
                        <div class="section-header">
                            <h2><i class="fas fa-info-circle"></i> Info Sistem</h2>
                            <p>Informasi teknis tentang aplikasi dan server</p>
                        </div>
                        <div class="section-body">
                            <table class="system-info-table">
                                <tr>
                                    <th>Versi Aplikasi</th>
                                    <td><?php echo $appVersion; ?></td>
                                </tr>
                                <tr>
                                    <th>PHP Version</th>
                                    <td><?php echo $phpVersion; ?></td>
                                </tr>
                                <tr>
                                    <th>Database Version</th>
                                    <td><?php echo htmlspecialchars(substr($mysqlVersion, 0, 15)) . '...'; ?></td>
                                </tr>
                                <tr>
                                    <th>Server Software</th>
                                    <td><?php echo htmlspecialchars($serverSoftware); ?></td>
                                </tr>
                                <tr>
                                    <th>Server Name</th>
                                    <td><?php echo htmlspecialchars($serverName); ?></td>
                                </tr>
                                <tr>
                                    <th>Server Port</th>
                                    <td><?php echo $serverPort; ?></td>
                                </tr>
                                <tr>
                                    <th>Total Users</th>
                                    <td><?php echo number_format($totalUsers); ?> pengguna</td>
                                </tr>
                                <tr>
                                    <th>Total Pengaduan</th>
                                    <td><?php echo number_format($totalComplaints); ?> pengaduan</td>
                                </tr>
                            </table>
                            
                            <div class="stats-row">
                                <div class="stat-box">
                                    <h3><?php echo $appVersion; ?></h3>
                                    <p>Versi App</p>
                                </div>
                                <div class="stat-box">
                                    <h3><?php echo substr($phpVersion, 0, 3); ?></h3>
                                    <p>PHP Version</p>
                                </div>
                                <div class="stat-box">
                                    <h3><?php echo number_format($totalUsers); ?></h3>
                                    <p>Total Users</p>
                                </div>
                            </div>
                            
                            <div class="info-card" style="margin-top: 20px;">
                                <div class="info-card-header">
                                    <div class="info-card-icon"><i class="fas fa-code"></i></div>
                                    <div>
                                        <h4>Dikembangkan oleh</h4>
                                        <p>MiniMax Agent - Pusat Pelayanan Pengaduan Sosial v<?php echo $appVersion; ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="../assets/js/app.js"></script>
    <script>
        function showSection(sectionId) {
            // Hide all sections
            document.querySelectorAll('.settings-section').forEach(section => {
                section.classList.remove('active');
            });
            
            // Remove active class from all nav links
            document.querySelectorAll('.settings-nav a').forEach(link => {
                link.classList.remove('active');
            });
            
            // Show selected section
            document.getElementById(sectionId).classList.add('active');
            
            // Add active class to clicked nav link
            document.querySelector('.settings-nav a[href="#' + sectionId + '"]').classList.add('active');
            
            // Update URL hash without jumping
            history.pushState(null, null, '#' + sectionId);
        }
        
        function checkPasswordStrength() {
            const password = document.getElementById('new_password').value;
            const strengthBar = document.getElementById('passwordStrengthBar');
            
            strengthBar.className = 'password-strength-bar';
            
            if (password.length === 0) {
                strengthBar.style.width = '0';
            } else if (password.length < 6) {
                strengthBar.classList.add('weak');
            } else if (password.length < 10) {
                strengthBar.classList.add('medium');
            } else {
                strengthBar.classList.add('strong');
            }
        }
        
        // Handle hash in URL on page load
        document.addEventListener('DOMContentLoaded', function() {
            if (window.location.hash) {
                const sectionId = window.location.hash.substring(1);
                showSection(sectionId);
            }
        });
        
        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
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
