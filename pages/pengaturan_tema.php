<?php
session_start();
require_once '../config/koneksi.php';
require_once '../config/theme_config.php';

// Check if user is logged in and is superadmin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'superadmin') {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
$message = '';
$message_type = '';

// Get current user info
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // Save Colors
    if (isset($_POST['save_colors'])) {
        $new_config = [
            'primary_color' => $_POST['primary_color'],
            'primary_dark' => $_POST['primary_dark'],
            'primary_light' => $_POST['primary_light'],
            'secondary_color' => $_POST['secondary_color'],
            'secondary_dark' => $_POST['secondary_dark'],
            'secondary_light' => $_POST['secondary_light'],
            'accent_color' => $_POST['accent_color'],
            'background_color' => $_POST['background_color'],
            'surface_color' => $_POST['surface_color'],
            'text_primary' => $_POST['text_primary'],
            'text_secondary' => $_POST['text_secondary'],
            'updated_by' => $user['username']
        ];
        
        if (save_theme_config($new_config)) {
            $message = 'Warna berhasil disimpan!';
            $message_type = 'success';
        } else {
            $message = 'Gagal menyimpan warna!';
            $message_type = 'error';
        }
    }
    
    // Save Content
    if (isset($_POST['save_content'])) {
        $new_config = [
            'hero_title' => $_POST['hero_title'],
            'hero_subtitle' => $_POST['hero_subtitle'],
            'hero_cta_text' => $_POST['hero_cta_text'],
            'hero_secondary_text' => $_POST['hero_secondary_text'],
            'logo_icon' => $_POST['logo_icon'],
            'logo_text' => $_POST['logo_text'],
            'logo_subtext' => $_POST['logo_subtext'],
            'stat_complaints' => $_POST['stat_complaints'],
            'stat_satisfaction' => $_POST['stat_satisfaction'],
            'stat_service' => $_POST['stat_service'],
            'stat_complaints_label' => $_POST['stat_complaints_label'],
            'stat_satisfaction_label' => $_POST['stat_satisfaction_label'],
            'stat_service_label' => $_POST['stat_service_label'],
            'footer_text' => $_POST['footer_text'],
            'copyright_text' => $_POST['copyright_text'],
            'updated_by' => $user['username']
        ];
        
        if (save_theme_config($new_config)) {
            $message = 'Konten berhasil disimpan!';
            $message_type = 'success';
        } else {
            $message = 'Gagal menyimpan konten!';
            $message_type = 'error';
        }
    }
    
    // Upload Image
    if (isset($_POST['upload_image'])) {
        $image_type = $_POST['image_type'];
        $target_dir = "../uploads/themes/";
        
        // Create directory if not exists
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] == 0) {
            $file_ext = strtolower(pathinfo($_FILES['image_file']['name'], PATHINFO_EXTENSION));
            $allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            
            if (in_array($file_ext, $allowed_ext)) {
                $new_filename = $image_type . '_' . time() . '.' . $file_ext;
                $target_file = $target_dir . $new_filename;
                
                if (move_uploaded_file($_FILES['image_file']['tmp_name'], $target_file)) {
                    $image_mapping = [
                        'hero' => 'hero_image_url',
                        'logo' => 'logo_image_url',
                        'about' => 'about_image_url'
                    ];
                    
                    $new_config = [
                        $image_mapping[$image_type] => 'uploads/themes/' . $new_filename,
                        'updated_by' => $user['username']
                    ];
                    
                    if (save_theme_config($new_config)) {
                        $message = 'Gambar berhasil diupload!';
                        $message_type = 'success';
                    } else {
                        $message = 'Gagal menyimpan konfigurasi gambar!';
                        $message_type = 'error';
                    }
                } else {
                    $message = 'Gagal mengupload gambar!';
                    $message_type = 'error';
                }
            } else {
                $message = 'Format gambar tidak didukung! Gunakan JPG, PNG, GIF, atau WebP.';
                $message_type = 'error';
            }
        } else {
            $message = 'Silakan pilih file gambar!';
            $message_type = 'error';
        }
    }
    
    // Remove Image
    if (isset($_POST['remove_image'])) {
        $image_type = $_POST['image_type'];
        $image_mapping = [
            'hero' => 'hero_image_url',
            'logo' => 'logo_image_url',
            'about' => 'about_image_url'
        ];
        
        // Remove old file if exists
        if (!empty($theme_config[$image_mapping[$image_type]])) {
            $old_file = '../' . $theme_config[$image_mapping[$image_type]];
            if (file_exists($old_file)) {
                unlink($old_file);
            }
        }
        
        $new_config = [
            $image_mapping[$image_type] => '',
            'updated_by' => $user['username']
        ];
        
        if (save_theme_config($new_config)) {
            $message = 'Gambar berhasil dihapus!';
            $message_type = 'success';
        } else {
            $message = 'Gagal menghapus gambar!';
            $message_type = 'error';
        }
    }
    
    // Save Contact Info
    if (isset($_POST['save_contact'])) {
        $new_config = [
            'contact_email' => $_POST['contact_email'],
            'contact_phone' => $_POST['contact_phone'],
            'contact_address' => $_POST['contact_address'],
            'social_facebook' => $_POST['social_facebook'],
            'social_twitter' => $_POST['social_twitter'],
            'social_instagram' => $_POST['social_instagram'],
            'updated_by' => $user['username']
        ];
        
        if (save_theme_config($new_config)) {
            $message = 'Informasi kontak berhasil disimpan!';
            $message_type = 'success';
        } else {
            $message = 'Gagal menyimpan informasi kontak!';
            $message_type = 'error';
        }
    }
    
    // Save Custom CSS
    if (isset($_POST['save_custom_css'])) {
        $new_config = [
            'custom_css' => $_POST['custom_css'],
            'updated_by' => $user['username']
        ];
        
        if (save_theme_config($new_config)) {
            $message = 'Custom CSS berhasil disimpan!';
            $message_type = 'success';
        } else {
            $message = 'Gagal menyimpan custom CSS!';
            $message_type = 'error';
        }
    }
    
    // Reset to Defaults
    if (isset($_POST['reset_theme'])) {
        if (reset_theme_config()) {
            $message = 'Tema berhasil direset ke default!';
            $message_type = 'success';
        } else {
            $message = 'Gagal mereset tema!';
            $message_type = 'error';
        }
    }
}

// Get updated theme config
$theme = $theme_config;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Tema - Pusat Pelayanan Pengaduan Sosial</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #FBC02D;
            --secondary-color: #1976D2;
            --danger-color: #e74c3c;
            --warning-color: #f39c12;
            --success-color: #27ae60;
            --dark-color: #2c3e50;
            --light-color: #ecf0f1;
            --border-color: #ddd;
            --shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            --radius: 8px;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f6fa;
            color: #333;
            line-height: 1.6;
        }
        
        .app-container {
            display: flex;
            min-height: 100vh;
        }
        
        /* Sidebar */
        .sidebar {
            width: 260px;
            background: var(--dark-color);
            color: white;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }
        
        .sidebar-header {
            padding: 25px 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .sidebar-header h2 {
            font-size: 1.1rem;
            margin-bottom: 5px;
        }
        
        .sidebar-header p {
            font-size: 0.8rem;
            opacity: 0.7;
        }
        
        .sidebar-menu {
            padding: 20px 0;
        }
        
        .menu-section {
            margin-bottom: 20px;
        }
        
        .menu-section-title {
            padding: 10px 20px;
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            opacity: 0.5;
        }
        
        .menu-item {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
            cursor: pointer;
        }
        
        .menu-item:hover {
            background: rgba(255,255,255,0.1);
            color: white;
        }
        
        .menu-item.active {
            background: rgba(255,255,255,0.1);
            color: white;
            border-left-color: var(--secondary-color);
        }
        
        .menu-item i {
            width: 25px;
            margin-right: 10px;
            text-align: center;
        }
        
        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 260px;
            padding: 30px;
        }
        
        .page-header {
            background: white;
            border-radius: var(--radius);
            padding: 25px 30px;
            margin-bottom: 25px;
            box-shadow: var(--shadow);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .page-title {
            font-size: 1.5rem;
            color: var(--dark-color);
        }
        
        .page-subtitle {
            color: #666;
            font-size: 0.9rem;
            margin-top: 5px;
        }
        
        /* Alert Messages */
        .alert {
            padding: 15px 20px;
            border-radius: var(--radius);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        /* Settings Container */
        .settings-container {
            display: flex;
            gap: 25px;
        }
        
        /* Settings Tabs */
        .settings-tabs {
            width: 250px;
            background: white;
            border-radius: var(--radius);
            padding: 20px;
            box-shadow: var(--shadow);
            height: fit-content;
            position: sticky;
            top: 30px;
        }
        
        .tab-item {
            display: flex;
            align-items: center;
            padding: 12px 15px;
            border-radius: var(--radius);
            cursor: pointer;
            transition: all 0.3s ease;
            margin-bottom: 5px;
            color: #666;
        }
        
        .tab-item:hover {
            background: #f5f5f5;
            color: #333;
        }
        
        .tab-item.active {
            background: var(--secondary-color);
            color: white;
        }
        
        .tab-item i {
            width: 25px;
        }
        
        /* Settings Content */
        .settings-content {
            flex: 1;
        }
        
        .settings-panel {
            background: white;
            border-radius: var(--radius);
            padding: 25px;
            box-shadow: var(--shadow);
            display: none;
        }
        
        .settings-panel.active {
            display: block;
        }
        
        .panel-header {
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--border-color);
        }
        
        .panel-title {
            font-size: 1.3rem;
            color: var(--dark-color);
            margin-bottom: 5px;
        }
        
        .panel-description {
            color: #666;
            font-size: 0.9rem;
        }
        
        /* Form Styles */
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark-color);
        }
        
        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid var(--border-color);
            border-radius: var(--radius);
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--secondary-color);
            box-shadow: 0 0 0 3px rgba(25, 118, 210, 0.1);
        }
        
        textarea.form-control {
            resize: vertical;
            min-height: 100px;
        }
        
        select.form-control {
            cursor: pointer;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }
        
        .form-section {
            background: #f8f9fa;
            border-radius: var(--radius);
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .form-section-title {
            font-size: 1rem;
            color: var(--dark-color);
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--border-color);
        }
        
        /* Color Picker */
        .color-picker-group {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .color-picker-wrapper {
            position: relative;
            width: 50px;
            height: 50px;
            border-radius: var(--radius);
            overflow: hidden;
            border: 2px solid var(--border-color);
        }
        
        .color-picker-wrapper input[type="color"] {
            position: absolute;
            top: -10px;
            left: -10px;
            width: 70px;
            height: 70px;
            border: none;
            cursor: pointer;
        }
        
        .color-picker-label {
            flex: 1;
        }
        
        .color-picker-label small {
            display: block;
            color: #666;
            font-size: 0.8rem;
            margin-top: 3px;
        }
        
        /* Buttons */
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: var(--radius);
            cursor: pointer;
            font-size: 0.95rem;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
        }
        
        .btn-primary {
            background: var(--secondary-color);
            color: white;
        }
        
        .btn-primary:hover {
            background: #1565c0;
        }
        
        .btn-success {
            background: var(--success-color);
            color: white;
        }
        
        .btn-success:hover {
            background: #219a52;
        }
        
        .btn-danger {
            background: var(--danger-color);
            color: white;
        }
        
        .btn-danger:hover {
            background: #c0392b;
        }
        
        .btn-secondary {
            background: #f5f5f5;
            color: #333;
            border: 1px solid var(--border-color);
        }
        
        .btn-secondary:hover {
            background: #e9ecef;
        }
        
        .btn-group {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        
        /* Image Upload */
        .image-upload-area {
            border: 2px dashed var(--border-color);
            border-radius: var(--radius);
            padding: 30px;
            text-align: center;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        
        .image-upload-area:hover {
            border-color: var(--secondary-color);
            background: #f8f9fa;
        }
        
        .image-upload-area i {
            font-size: 48px;
            color: #ccc;
            margin-bottom: 15px;
        }
        
        .image-upload-area p {
            color: #666;
            margin-bottom: 10px;
        }
        
        .image-upload-area small {
            color: #999;
        }
        
        .image-preview {
            margin-top: 15px;
        }
        
        .image-preview img {
            max-width: 100%;
            max-height: 200px;
            border-radius: var(--radius);
            border: 1px solid var(--border-color);
        }
        
        .image-preview .preview-label {
            font-size: 0.85rem;
            color: #666;
            margin-bottom: 10px;
        }
        
        /* Preview Card */
        .preview-card {
            background: #f8f9fa;
            border-radius: var(--radius);
            padding: 20px;
            margin-top: 20px;
        }
        
        .preview-card h4 {
            margin-bottom: 15px;
            color: var(--dark-color);
        }
        
        .color-preview-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 10px;
        }
        
        .color-preview-item {
            padding: 15px;
            border-radius: var(--radius);
            color: white;
            text-align: center;
        }
        
        .color-preview-item small {
            display: block;
            opacity: 0.8;
            margin-top: 5px;
            font-size: 0.8rem;
        }
        
        /* Custom CSS Editor */
        .css-editor {
            font-family: 'Consolas', 'Monaco', monospace;
            font-size: 14px;
            line-height: 1.5;
            background: #2d2d2d;
            color: #f8f8f2;
            border-radius: var(--radius);
            padding: 15px;
            min-height: 300px;
        }
        
        /* Responsive */
        @media (max-width: 992px) {
            .settings-container {
                flex-direction: column;
            }
            
            .settings-tabs {
                width: 100%;
                position: static;
                display: flex;
                flex-wrap: wrap;
                gap: 10px;
            }
            
            .tab-item {
                flex: 1;
                min-width: 120px;
                justify-content: center;
            }
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
            }
            
            .sidebar-header h2,
            .sidebar-header p,
            .menu-section-title,
            .menu-item span {
                display: none;
            }
            
            .menu-item {
                justify-content: center;
            }
            
            .menu-item i {
                margin-right: 0;
            }
            
            .main-content {
                margin-left: 70px;
            }
        }
    </style>
</head>
<body>
    <div class="app-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>Pengaturan Tema</h2>
                <p>Kustomisasi Tampilan</p>
            </div>
            <nav class="sidebar-menu">
                <div class="menu-section">
                    <div class="menu-section-title">Menu</div>
                    <a href="dashboard_superadmin.php" class="menu-item">
                        <i class="fas fa-home"></i>
                        <span>Dashboard</span>
                    </a>
                    <a href="kelola_pengaduan.php" class="menu-item">
                        <i class="fas fa-clipboard-list"></i>
                        <span>Kelola Pengaduan</span>
                    </a>
                    <a href="laporan.php" class="menu-item">
                        <i class="fas fa-chart-bar"></i>
                        <span>Laporan</span>
                    </a>
                    <a href="pengaturan.php" class="menu-item">
                        <i class="fas fa-cog"></i>
                        <span>Pengaturan</span>
                    </a>
                </div>
                <div class="menu-section">
                    <div class="menu-section-title">Tema</div>
                    <a href="#" class="menu-item active" onclick="switchTab('colors')">
                        <i class="fas fa-palette"></i>
                        <span>Warna</span>
                    </a>
                    <a href="#" class="menu-item" onclick="switchTab('images')">
                        <i class="fas fa-image"></i>
                        <span>Gambar</span>
                    </a>
                    <a href="#" class="menu-item" onclick="switchTab('content')">
                        <i class="fas fa-edit"></i>
                        <span>Konten</span>
                    </a>
                    <a href="#" class="menu-item" onclick="switchTab('contact')">
                        <i class="fas fa-address-card"></i>
                        <span>Kontak</span>
                    </a>
                    <a href="#" class="menu-item" onclick="switchTab('advanced')">
                        <i class="fas fa-code"></i>
                        <span>Advanced</span>
                    </a>
                </div>
                <div class="menu-section">
                    <div class="menu-section-title">Aksi</div>
                    <a href="../index.php" target="_blank" class="menu-item">
                        <i class="fas fa-external-link-alt"></i>
                        <span>Lihat Website</span>
                    </a>
                    <a href="logout.php" class="menu-item">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
                    </a>
                </div>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1 class="page-title"><i class="fas fa-paint-brush"></i> Pengaturan Tema</h1>
                    <p class="page-subtitle">Kustomisasi warna, gambar, dan konten halaman utama</p>
                </div>
                <div style="text-align: right; font-size: 0.85rem; color: #666;">
                    <p>Terakhir diperbarui:</p>
                    <p><strong><?php echo $theme['last_updated']; ?></strong></p>
                    <?php if ($theme['updated_by']): ?>
                        <p>oleh: <?php echo htmlspecialchars($theme['updated_by']); ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Alert Messages -->
            <?php if ($message): ?>
                <div class="alert alert-<?php echo $message_type; ?>">
                    <i class="fas fa-<?php echo $message_type == 'success' ? 'check-circle' : 'times-circle'; ?>"></i>
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <div class="settings-container">
                <!-- Settings Tabs -->
                <div class="settings-tabs">
                    <div class="tab-item active" onclick="switchTab('colors')">
                        <i class="fas fa-palette"></i>
                        <span>Warna</span>
                    </div>
                    <div class="tab-item" onclick="switchTab('images')">
                        <i class="fas fa-image"></i>
                        <span>Gambar</span>
                    </div>
                    <div class="tab-item" onclick="switchTab('content')">
                        <i class="fas fa-edit"></i>
                        <span>Konten</span>
                    </div>
                    <div class="tab-item" onclick="switchTab('contact')">
                        <i class="fas fa-address-card"></i>
                        <span>Kontak</span>
                    </div>
                    <div class="tab-item" onclick="switchTab('advanced')">
                        <i class="fas fa-code"></i>
                        <span>Advanced</span>
                    </div>
                </div>

                <!-- Settings Content -->
                <div class="settings-content">
                    
                    <!-- Colors Panel -->
                    <div class="settings-panel active" id="colors">
                        <div class="panel-header">
                            <h3 class="panel-title"><i class="fas fa-palette"></i> Pengaturan Warna</h3>
                            <p class="panel-description">Kustomisasi warna tema website sesuai preferensi Anda</p>
                        </div>
                        
                        <form method="POST">
                            <!-- Primary Colors -->
                            <div class="form-section">
                                <h4 class="form-section-title">Warna Utama (Primary)</h4>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label class="form-label">Warna Utama</label>
                                        <div class="color-picker-group">
                                            <div class="color-picker-wrapper">
                                                <input type="color" name="primary_color" value="<?php echo $theme['primary_color']; ?>">
                                            </div>
                                            <div class="color-picker-label">
                                                <input type="text" class="form-control" value="<?php echo $theme['primary_color']; ?>" readonly>
                                                <small>Warna dominan tema</small>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Warna Gelap</label>
                                        <div class="color-picker-group">
                                            <div class="color-picker-wrapper">
                                                <input type="color" name="primary_dark" value="<?php echo $theme['primary_dark']; ?>">
                                            </div>
                                            <div class="color-picker-label">
                                                <input type="text" class="form-control" value="<?php echo $theme['primary_dark']; ?>" readonly>
                                                <small>Header, footer</small>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Warna Terang</label>
                                        <div class="color-picker-group">
                                            <div class="color-picker-wrapper">
                                                <input type="color" name="primary_light" value="<?php echo $theme['primary_light']; ?>">
                                            </div>
                                            <div class="color-picker-label">
                                                <input type="text" class="form-control" value="<?php echo $theme['primary_light']; ?>" readonly>
                                                <small>Hover, accent</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Secondary Colors -->
                            <div class="form-section">
                                <h4 class="form-section-title">Warna Sekunder (Secondary)</h4>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label class="form-label">Warna Sekunder</label>
                                        <div class="color-picker-group">
                                            <div class="color-picker-wrapper">
                                                <input type="color" name="secondary_color" value="<?php echo $theme['secondary_color']; ?>">
                                            </div>
                                            <div class="color-picker-label">
                                                <input type="text" class="form-control" value="<?php echo $theme['secondary_color']; ?>" readonly>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Warna Gelap</label>
                                        <div class="color-picker-group">
                                            <div class="color-picker-wrapper">
                                                <input type="color" name="secondary_dark" value="<?php echo $theme['secondary_dark']; ?>">
                                            </div>
                                            <div class="color-picker-label">
                                                <input type="text" class="form-control" value="<?php echo $theme['secondary_dark']; ?>" readonly>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Warna Terang</label>
                                        <div class="color-picker-group">
                                            <div class="color-picker-wrapper">
                                                <input type="color" name="secondary_light" value="<?php echo $theme['secondary_light']; ?>">
                                            </div>
                                            <div class="color-picker-label">
                                                <input type="text" class="form-control" value="<?php echo $theme['secondary_light']; ?>" readonly>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Accent and Background -->
                            <div class="form-section">
                                <h4 class="form-section-title">Warna Accent dan Background</h4>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label class="form-label">Warna Accent</label>
                                        <div class="color-picker-group">
                                            <div class="color-picker-wrapper">
                                                <input type="color" name="accent_color" value="<?php echo $theme['accent_color']; ?>">
                                            </div>
                                            <div class="color-picker-label">
                                                <input type="text" class="form-control" value="<?php echo $theme['accent_color']; ?>" readonly>
                                                <small>Tombol, highlight</small>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Warna Background</label>
                                        <div class="color-picker-group">
                                            <div class="color-picker-wrapper">
                                                <input type="color" name="background_color" value="<?php echo $theme['background_color']; ?>">
                                            </div>
                                            <div class="color-picker-label">
                                                <input type="text" class="form-control" value="<?php echo $theme['background_color']; ?>" readonly>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Warna Surface</label>
                                        <div class="color-picker-group">
                                            <div class="color-picker-wrapper">
                                                <input type="color" name="surface_color" value="<?php echo $theme['surface_color']; ?>">
                                            </div>
                                            <div class="color-picker-label">
                                                <input type="text" class="form-control" value="<?php echo $theme['surface_color']; ?>" readonly>
                                                <small>Kartu, container</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Text Colors -->
                            <div class="form-section">
                                <h4 class="form-section-title">Warna Teks</h4>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label class="form-label">Teks Utama</label>
                                        <div class="color-picker-group">
                                            <div class="color-picker-wrapper">
                                                <input type="color" name="text_primary" value="<?php echo $theme['text_primary']; ?>">
                                            </div>
                                            <div class="color-picker-label">
                                                <input type="text" class="form-control" value="<?php echo $theme['text_primary']; ?>" readonly>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Teks Sekunder</label>
                                        <div class="color-picker-group">
                                            <div class="color-picker-wrapper">
                                                <input type="color" name="text_secondary" value="<?php echo $theme['text_secondary']; ?>">
                                            </div>
                                            <div class="color-picker-label">
                                                <input type="text" class="form-control" value="<?php echo $theme['text_secondary']; ?>" readonly>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Preview -->
                            <div class="preview-card">
                                <h4><i class="fas fa-eye"></i> Pratinjau Warna</h4>
                                <div class="color-preview-grid">
                                    <div class="color-preview-item" style="background: <?php echo $theme['primary_color']; ?>;">
                                        <strong>Primary</strong>
                                        <small><?php echo $theme['primary_color']; ?></small>
                                    </div>
                                    <div class="color-preview-item" style="background: <?php echo $theme['secondary_color']; ?>;">
                                        <strong>Secondary</strong>
                                        <small><?php echo $theme['secondary_color']; ?></small>
                                    </div>
                                    <div class="color-preview-item" style="background: <?php echo $theme['accent_color']; ?>;">
                                        <strong>Accent</strong>
                                        <small><?php echo $theme['accent_color']; ?></small>
                                    </div>
                                    <div class="color-preview-item" style="background: <?php echo $theme['primary_dark']; ?>; color: white;">
                                        <strong>Primary Dark</strong>
                                        <small><?php echo $theme['primary_dark']; ?></small>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="btn-group">
                                <button type="submit" name="save_colors" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Simpan Warna
                                </button>
                                <button type="button" class="btn btn-secondary" onclick="resetColors()">
                                    <i class="fas fa-undo"></i> Reset
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Images Panel -->
                    <div class="settings-panel" id="images">
                        <div class="panel-header">
                            <h3 class="panel-title"><i class="fas fa-image"></i> Pengaturan Gambar</h3>
                            <p class="panel-description">Upload dan kustomisasi gambar website</p>
                        </div>
                        
                        <!-- Logo Upload -->
                        <div class="form-section">
                            <h4 class="form-section-title"><i class="fas fa-heading"></i> Logo Website</h4>
                            <form method="POST" enctype="multipart/form-data">
                                <input type="hidden" name="image_type" value="logo">
                                <div class="image-upload-area" onclick="document.getElementById('logo_file').click()">
                                    <i class="fas fa-cloud-upload-alt"></i>
                                    <p>Klik untuk upload logo</p>
                                    <small>Format: JPG, PNG, GIF, WebP (Maks 2MB)</small>
                                </div>
                                <input type="file" id="logo_file" name="image_file" style="display: none;" accept="image/*" onchange="this.form.submit()">
                            </form>
                            <?php if (!empty($theme['logo_image_url'])): ?>
                                <div class="image-preview">
                                    <div class="preview-label">Logo Saat Ini:</div>
                                    <img src="../<?php echo $theme['logo_image_url']; ?>" alt="Logo">
                                    <form method="POST" style="margin-top: 10px;">
                                        <input type="hidden" name="image_type" value="logo">
                                        <button type="submit" name="remove_image" class="btn btn-danger btn-sm">
                                            <i class="fas fa-trash"></i> Hapus
                                        </button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Hero Image Upload -->
                        <div class="form-section">
                            <h4 class="form-section-title"><i class="fas fa-desktop"></i> Gambar Hero Section</h4>
                            <form method="POST" enctype="multipart/form-data">
                                <input type="hidden" name="image_type" value="hero">
                                <div class="image-upload-area" onclick="document.getElementById('hero_file').click()">
                                    <i class="fas fa-cloud-upload-alt"></i>
                                    <p>Klik untuk upload gambar hero</p>
                                    <small>Format: JPG, PNG, GIF, WebP (Maks 5MB)</small>
                                </div>
                                <input type="file" id="hero_file" name="image_file" style="display: none;" accept="image/*" onchange="this.form.submit()">
                            </form>
                            <?php if (!empty($theme['hero_image_url'])): ?>
                                <div class="image-preview">
                                    <div class="preview-label">Hero Image Saat Ini:</div>
                                    <img src="../<?php echo $theme['hero_image_url']; ?>" alt="Hero">
                                    <form method="POST" style="margin-top: 10px;">
                                        <input type="hidden" name="image_type" value="hero">
                                        <button type="submit" name="remove_image" class="btn btn-danger btn-sm">
                                            <i class="fas fa-trash"></i> Hapus
                                        </button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- About Image Upload -->
                        <div class="form-section">
                            <h4 class="form-section-title"><i class="fas fa-info-circle"></i> Gambar About</h4>
                            <form method="POST" enctype="multipart/form-data">
                                <input type="hidden" name="image_type" value="about">
                                <div class="image-upload-area" onclick="document.getElementById('about_file').click()">
                                    <i class="fas fa-cloud-upload-alt"></i>
                                    <p>Klik untuk upload gambar about</p>
                                    <small>Format: JPG, PNG, GIF, WebP (Maks 5MB)</small>
                                </div>
                                <input type="file" id="about_file" name="image_file" style="display: none;" accept="image/*" onchange="this.form.submit()">
                            </form>
                            <?php if (!empty($theme['about_image_url'])): ?>
                                <div class="image-preview">
                                    <div class="preview-label">About Image Saat Ini:</div>
                                    <img src="../<?php echo $theme['about_image_url']; ?>" alt="About">
                                    <form method="POST" style="margin-top: 10px;">
                                        <input type="hidden" name="image_type" value="about">
                                        <button type="submit" name="remove_image" class="btn btn-danger btn-sm">
                                            <i class="fas fa-trash"></i> Hapus
                                        </button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Content Panel -->
                    <div class="settings-panel" id="content">
                        <div class="panel-header">
                            <h3 class="panel-title"><i class="fas fa-edit"></i> Pengaturan Konten</h3>
                            <p class="panel-description">Edit teks dan konten halaman utama</p>
                        </div>
                        
                        <form method="POST">
                            <!-- Logo Section -->
                            <div class="form-section">
                                <h4 class="form-section-title">Logo dan Branding</h4>
                                <div class="form-group">
                                    <label class="form-label">Ikon Logo (Emoji)</label>
                                    <input type="text" name="logo_icon" class="form-control" value="<?php echo htmlspecialchars($theme['logo_icon']); ?>" placeholder="📋">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Teks Logo Utama</label>
                                    <input type="text" name="logo_text" class="form-control" value="<?php echo htmlspecialchars($theme['logo_text']); ?>">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Teks Logo Sub</label>
                                    <input type="text" name="logo_subtext" class="form-control" value="<?php echo htmlspecialchars($theme['logo_subtext']); ?>">
                                </div>
                            </div>
                            
                            <!-- Hero Section -->
                            <div class="form-section">
                                <h4 class="form-section-title">Hero Section</h4>
                                <div class="form-group">
                                    <label class="form-label">Judul Utama</label>
                                    <input type="text" name="hero_title" class="form-control" value="<?php echo htmlspecialchars($theme['hero_title']); ?>">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">SubJudul</label>
                                    <textarea name="hero_subtitle" class="form-control" rows="3"><?php echo htmlspecialchars($theme['hero_subtitle']); ?></textarea>
                                </div>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label class="form-label">Tombol Utama</label>
                                        <input type="text" name="hero_cta_text" class="form-control" value="<?php echo htmlspecialchars($theme['hero_cta_text']); ?>">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Tombol Sekunder</label>
                                        <input type="text" name="hero_secondary_text" class="form-control" value="<?php echo htmlspecialchars($theme['hero_secondary_text']); ?>">
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Stats Section -->
                            <div class="form-section">
                                <h4 class="form-section-title">Statistik</h4>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label class="form-label">Statistik 1 (Angka)</label>
                                        <input type="text" name="stat_complaints" class="form-control" value="<?php echo htmlspecialchars($theme['stat_complaints']); ?>">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Statistik 1 (Label)</label>
                                        <input type="text" name="stat_complaints_label" class="form-control" value="<?php echo htmlspecialchars($theme['stat_complaints_label']); ?>">
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label class="form-label">Statistik 2 (Angka)</label>
                                        <input type="text" name="stat_satisfaction" class="form-control" value="<?php echo htmlspecialchars($theme['stat_satisfaction']); ?>">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Statistik 2 (Label)</label>
                                        <input type="text" name="stat_satisfaction_label" class="form-control" value="<?php echo htmlspecialchars($theme['stat_satisfaction_label']); ?>">
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label class="form-label">Statistik 3 (Angka)</label>
                                        <input type="text" name="stat_service" class="form-control" value="<?php echo htmlspecialchars($theme['stat_service']); ?>">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Statistik 3 (Label)</label>
                                        <input type="text" name="stat_service_label" class="form-control" value="<?php echo htmlspecialchars($theme['stat_service_label']); ?>">
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Footer -->
                            <div class="form-section">
                                <h4 class="form-section-title">Footer</h4>
                                <div class="form-group">
                                    <label class="form-label">Teks Footer</label>
                                    <textarea name="footer_text" class="form-control" rows="3"><?php echo htmlspecialchars($theme['footer_text']); ?></textarea>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Teks Copyright</label>
                                    <input type="text" name="copyright_text" class="form-control" value="<?php echo htmlspecialchars($theme['copyright_text']); ?>">
                                </div>
                            </div>
                            
                            <div class="btn-group">
                                <button type="submit" name="save_content" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Simpan Konten
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Contact Panel -->
                    <div class="settings-panel" id="contact">
                        <div class="panel-header">
                            <h3 class="panel-title"><i class="fas fa-address-card"></i> Informasi Kontak</h3>
                            <p class="panel-description">Kelola informasi kontak dan sosial media</p>
                        </div>
                        
                        <form method="POST">
                            <div class="form-section">
                                <h4 class="form-section-title">Kontak</h4>
                                <div class="form-group">
                                    <label class="form-label">Email</label>
                                    <input type="email" name="contact_email" class="form-control" value="<?php echo htmlspecialchars($theme['contact_email']); ?>" placeholder="email@contoh.com">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Telepon</label>
                                    <input type="text" name="contact_phone" class="form-control" value="<?php echo htmlspecialchars($theme['contact_phone']); ?>" placeholder="021-12345678">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Alamat</label>
                                    <textarea name="contact_address" class="form-control" rows="3" placeholder="Jl. Contoh No. 123, Kota"><?php echo htmlspecialchars($theme['contact_address']); ?></textarea>
                                </div>
                            </div>
                            
                            <div class="form-section">
                                <h4 class="form-section-title">Sosial Media</h4>
                                <div class="form-group">
                                    <label class="form-label">Facebook URL</label>
                                    <input type="url" name="social_facebook" class="form-control" value="<?php echo htmlspecialchars($theme['social_facebook']); ?>" placeholder="https://facebook.com/...">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Twitter URL</label>
                                    <input type="url" name="social_twitter" class="form-control" value="<?php echo htmlspecialchars($theme['social_twitter']); ?>" placeholder="https://twitter.com/...">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Instagram URL</label>
                                    <input type="url" name="social_instagram" class="form-control" value="<?php echo htmlspecialchars($theme['social_instagram']); ?>" placeholder="https://instagram.com/...">
                                </div>
                            </div>
                            
                            <div class="btn-group">
                                <button type="submit" name="save_contact" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Simpan Kontak
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Advanced Panel -->
                    <div class="settings-panel" id="advanced">
                        <div class="panel-header">
                            <h3 class="panel-title"><i class="fas fa-code"></i> Pengaturan Advanced</h3>
                            <p class="panel-description">Custom CSS dan pengaturan lanjutan</p>
                        </div>
                        
                        <!-- Custom CSS -->
                        <div class="form-section">
                            <h4 class="form-section-title">Custom CSS</h4>
                            <p style="margin-bottom: 15px; color: #666; font-size: 0.9rem;">
                                Tambahkan CSS kustom untuk menyesuaikan tampilan lebih lanjut.
                            </p>
                            <form method="POST">
                                <div class="form-group">
                                    <textarea name="custom_css" class="css-editor" placeholder="/* Tambahkan CSS kustom di sini */"><?php echo htmlspecialchars($theme['custom_css']); ?></textarea>
                                </div>
                                <button type="submit" name="save_custom_css" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Simpan Custom CSS
                                </button>
                            </form>
                        </div>
                        
                        <!-- Reset Theme -->
                        <div class="form-section">
                            <h4 class="form-section-title">Reset Tema</h4>
                            <p style="margin-bottom: 15px; color: #666; font-size: 0.9rem;">
                                Reset semua pengaturan tema ke default. Tindakan ini tidak dapat dibatalkan!
                            </p>
                            <form method="POST" onsubmit="return confirm('Apakah Anda yakin ingin mereset semua pengaturan tema ke default?');">
                                <button type="submit" name="reset_theme" class="btn btn-danger">
                                    <i class="fas fa-trash-restore"></i> Reset ke Default
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Tab switching
        function switchTab(tabId) {
            // Remove active class from all tabs and panels
            document.querySelectorAll('.tab-item').forEach(tab => tab.classList.remove('active'));
            document.querySelectorAll('.settings-panel').forEach(panel => panel.classList.remove('active'));
            
            // Add active class to clicked tab
            document.querySelector(`.tab-item[onclick="switchTab('${tabId}')"]`).classList.add('active');
            
            // Show corresponding panel
            document.getElementById(tabId).classList.add('active');
        }
        
        // Color picker sync
        document.querySelectorAll('input[type="color"]').forEach(picker => {
            picker.addEventListener('input', function() {
                const textInput = this.parentElement.nextElementSibling.querySelector('input[type="text"]');
                if (textInput) {
                    textInput.value = this.value;
                }
            });
        });
        
        // Reset colors function
        function resetColors() {
            if (confirm('Apakah Anda yakin ingin mereset warna ke default?')) {
                const defaultColors = {
                    primary_color: '#FBC02D',
                    primary_dark: '#FFA000',
                    primary_light: '#FFF9C4',
                    secondary_color: '#1976D2',
                    secondary_dark: '#1565C0',
                    secondary_light: '#42A5F5',
                    accent_color: '#FF9800',
                    background_color: '#F5F5F5',
                    surface_color: '#FFFFFF',
                    text_primary: '#212121',
                    text_secondary: '#757575'
                };
                
                // Set all color pickers to default
                Object.keys(defaultColors).forEach(key => {
                    const picker = document.querySelector(`input[name="${key}"]`);
                    if (picker) {
                        picker.value = defaultColors[key];
                        // Trigger input event to update text field
                        picker.dispatchEvent(new Event('input'));
                    }
                });
            }
        }
        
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
