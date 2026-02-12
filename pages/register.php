<?php
session_start();
require_once '../config/koneksi.php';

$error = '';
$success = '';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect('dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_lengkap = sanitize($_POST['nama_lengkap'] ?? '');
    $username = sanitize($_POST['username'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $no_hp = sanitize($_POST['no_hp'] ?? '');
    $alamat = sanitize($_POST['alamat'] ?? '');
    $id_kabupaten = isset($_POST['id_kabupaten']) ? intval($_POST['id_kabupaten']) : null;
    $id_kecamatan = isset($_POST['id_kecamatan']) ? intval($_POST['id_kecamatan']) : null;
    $id_desa = isset($_POST['id_desa']) ? intval($_POST['id_desa']) : null;
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validation
    if (empty($nama_lengkap) || empty($username) || empty($email) || 
        empty($no_hp) || empty($alamat) || empty($password) || empty($id_kabupaten) || empty($id_kecamatan) || empty($id_desa)) {
        $error = 'Semua field harus diisi!';
    } elseif ($password !== $confirm_password) {
        $error = 'Password dan konfirmasi password tidak cocok!';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter!';
    } else {
        // Check if username already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            $error = 'Username sudah digunakan!';
        } else {
            // Check if email already exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = 'Email sudah digunakan!';
            } else {
                // Insert new user
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $insertStmt = $pdo->prepare("
                    INSERT INTO users (nama_lengkap, username, email, no_hp, alamat, id_kabupaten, id_kecamatan, id_desa, password, role) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pemohon')
                ");
                try {
                    $insertStmt->execute([$nama_lengkap, $username, $email, $no_hp, $alamat, $id_kabupaten, $id_kecamatan, $id_desa, $hashedPassword]);
                    $success = 'Pendaftaran berhasil! Silakan login untuk melanjutkan.';
                } catch (PDOException $e) {
                    $error = 'Terjadi kesalahan! Silakan coba lagi.';
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar - Pusat Pelayanan Pengaduan Sosial</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .auth-page {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #FFF9C4 0%, #F5F5F5 100%);
            padding: 20px;
        }
        
        .auth-container {
            width: 100%;
            max-width: 500px;
        }
        
        .auth-card {
            background: white;
            border-radius: 20px;
            padding: 50px 40px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .auth-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .auth-logo {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #FBC02D 0%, #FFF9C4 100%);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            margin: 0 auto 20px;
        }
        
        .auth-header h1 {
            font-size: 1.75rem;
            color: #212121;
            margin-bottom: 10px;
        }
        
        .auth-header p {
            color: #757575;
            font-size: 0.95rem;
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
        .form-group textarea {
            width: 100%;
            padding: 14px 18px;
            border: 2px solid #E0E0E0;
            border-radius: 12px;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            font-family: inherit;
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }
        
        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #FBC02D;
            box-shadow: 0 0 0 4px rgba(251, 192, 45, 0.1);
        }
        
        .form-group .input-icon {
            position: relative;
        }
        
        .form-group .input-icon input {
            padding-left: 50px;
        }
        
        .form-group .input-icon span {
            position: absolute;
            left: 18px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 1.1rem;
            color: #9E9E9E;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        
        .form-options {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 25px;
            font-size: 0.9rem;
        }
        
        .form-options input {
            width: auto;
        }
        
        .form-options a {
            color: #FBC02D;
            font-weight: 500;
        }
        
        .btn-auth {
            width: 100%;
            padding: 16px;
            font-size: 1.05rem;
            border-radius: 12px;
        }
        
        .auth-divider {
            display: flex;
            align-items: center;
            margin: 25px 0;
            color: #9E9E9E;
            font-size: 0.9rem;
        }
        
        .auth-divider::before,
        .auth-divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: #E0E0E0;
        }
        
        .auth-divider span {
            padding: 0 20px;
        }
        
        .auth-footer {
            text-align: center;
            margin-top: 25px;
            color: #757575;
            font-size: 0.9rem;
        }
        
        .auth-footer a {
            color: #FBC02D;
            font-weight: 600;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            font-size: 0.95rem;
        }
        
        .alert.error {
            background: #FFEBEE;
            color: #C62828;
            border: 1px solid #EF9A9A;
        }
        
        .alert.success {
            background: #FFF9C4;
            color: #FBC02D;
            border: 1px solid #FFE082;
        }
        
        .password-toggle {
            position: absolute;
            right: 18px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            font-size: 1.2rem;
            color: #9E9E9E;
        }
        
        .form-group .password-wrapper {
            position: relative;
        }
        
        .form-group .password-wrapper input {
            padding-right: 50px;
        }
        
        @media (max-width: 480px) {
            .auth-card {
                padding: 25px 20px;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .auth-header h1 {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="auth-page">
        <div class="auth-container">
            <div class="auth-card">
                <div class="auth-header">
                    <div class="auth-logo">📋</div>
                    <h1>Daftar Akun</h1>
                    <p>Pusat Pelayanan Pengaduan Sosial</p>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert error"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert success">
                        <?php echo $success; ?>
                        <br><br>
                        <a href="login.php" class="btn btn-primary" style="display: inline-block; padding: 10px 25px;">
                            Login Sekarang
                        </a>
                    </div>
                <?php else: ?>
                    <form method="POST" action="">
                        <div class="form-group">
                            <label for="nama_lengkap">Nama Lengkap</label>
                            <div class="input-icon">
                                <span>👤</span>
                                <input type="text" id="nama_lengkap" name="nama_lengkap" 
                                       placeholder="Masukkan nama lengkap" required
                                       value="<?php echo sanitize($_POST['nama_lengkap'] ?? ''); ?>">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="username">Username</label>
                                <div class="input-icon">
                                    <span>👤</span>
                                    <input type="text" id="username" name="username" 
                                           placeholder="Username" required
                                           value="<?php echo sanitize($_POST['username'] ?? ''); ?>">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="email">Email</label>
                                <div class="input-icon">
                                    <span>📧</span>
                                    <input type="email" id="email" name="email" 
                                           placeholder="Email aktif" required
                                           value="<?php echo sanitize($_POST['email'] ?? ''); ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="no_hp">Nomor HP</label>
                            <div class="input-icon">
                                <span>📱</span>
                                <input type="tel" id="no_hp" name="no_hp" 
                                       placeholder="Masukkan nomor HP" required
                                       value="<?php echo sanitize($_POST['no_hp'] ?? ''); ?>">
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
                                        $selected = (isset($_POST['id_kabupaten']) && $_POST['id_kabupaten'] == $kab['id']) ? 'selected' : '';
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
                                    if (!empty($_POST['id_kabupaten'])) {
                                        $kecList = $pdo->prepare("SELECT id, nama_kecamatan FROM kecamatan WHERE id_kabupaten = ? ORDER BY nama_kecamatan");
                                        $kecList->execute([$_POST['id_kabupaten']]);
                                        foreach ($kecList as $kec) {
                                            $selected = (isset($_POST['id_kecamatan']) && $_POST['id_kecamatan'] == $kec['id']) ? 'selected' : '';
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
                                    if (!empty($_POST['id_kecamatan'])) {
                                        $desaList = $pdo->prepare("SELECT id, nama_desa FROM desa WHERE id_kecamatan = ? ORDER BY nama_desa");
                                        $desaList->execute([$_POST['id_kecamatan']]);
                                        foreach ($desaList as $desa) {
                                            $selected = (isset($_POST['id_desa']) && $_POST['id_desa'] == $desa['id']) ? 'selected' : '';
                                            echo "<option value=\"{$desa['id']}\" $selected>{$desa['nama_desa']}</option>";
                                        }
                                    }
                                    ?>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="alamat">Alamat Lengkap</label>
                            <textarea id="alamat" name="alamat" 
                                      placeholder="Masukkan alamat lengkap" required><?php echo sanitize($_POST['alamat'] ?? ''); ?></textarea>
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
                                <label for="password">Password</label>
                                <div class="password-wrapper input-icon">
                                    <span>🔒</span>
                                    <input type="password" id="password" name="password" 
                                           placeholder="Minimal 6 karakter" required>
                                    <button type="button" class="password-toggle" onclick="togglePassword('password')">👁️</button>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="confirm_password">Konfirmasi Password</label>
                                <div class="password-wrapper input-icon">
                                    <span>🔒</span>
                                    <input type="password" id="confirm_password" name="confirm_password" 
                                           placeholder="Ulangi password" required>
                                    <button type="button" class="password-toggle" onclick="togglePassword('confirm_password')">👁️</button>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-options">
                            <label style="display: flex; align-items: flex-start; gap: 8px; cursor: pointer;">
                                <input type="checkbox" name="terms" required style="margin-top: 3px;">
                                <span>Saya menyetujui <a href="#" style="color: #FBC02D;">syarat dan ketentuan</a> yang berlaku</span>
                            </label>
                        </div>
                        
                        <button type="submit" class="btn btn-primary btn-auth">
                            Daftar Sekarang
                        </button>
                    </form>
                <?php endif; ?>
                
                <div class="auth-divider">
                    <span>atau</span>
                </div>
                
                <div class="auth-footer">
                    <p>Sudah memiliki akun? <a href="login.php">Masuk di sini</a></p>
                </div>
                
                <div style="text-align: center; margin-top: 20px;">
                    <a href="../index.php" class="btn btn-outline" style="width: 100%;">
                        ← Kembali ke Beranda
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        function togglePassword(inputId) {
            const passwordInput = document.getElementById(inputId);
            const toggleBtn = passwordInput.parentElement.querySelector('.password-toggle');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleBtn.textContent = '🙈';
            } else {
                passwordInput.type = 'password';
                toggleBtn.textContent = '👁️';
            }
        }
    </script>
</body>
</html>
