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
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Username dan password harus diisi!';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND status_aktif = 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            
            // Update last login (optional, will be skipped if column doesn't exist)
            try {
                $updateStmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                $updateStmt->execute([$user['id']]);
            } catch (PDOException $e) {
                // Column doesn't exist, ignore
            }
            
            redirect('dashboard.php');
        } else {
            $error = 'Username atau password salah!';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - Pusat Pelayanan Pengaduan Sosial</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
                .btn-primary.btn-auth {
                    background: #ff9900 !important;
                    color: #fff !important;
                    border: none !important;
                }
                .btn-primary.btn-auth:hover {
                    background: #ffa914 !important;
                    color: #fff !important;
                }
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
            max-width: 450px;
        }
        
        .auth-card {
            background: white;
            border-radius: 20px;
            padding: 50px 40px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
        }
        
        .auth-header {
            text-align: center;
            margin-bottom: 40px;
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
            margin-bottom: 25px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #424242;
        }
        
        .form-group input {
            width: 100%;
            padding: 16px 20px;
            border: 2px solid #E0E0E0;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .form-group input:focus {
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
            font-size: 1.2rem;
            color: #9E9E9E;
        }
        
        .form-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            font-size: 0.9rem;
        }
        
        .form-options a {
            color: #FBC02D;
            font-weight: 500;
        }
        
        .btn-auth {
            width: 100%;
            padding: 18px;
            font-size: 1.1rem;
            border-radius: 12px;
        }
        
        .auth-divider {
            display: flex;
            align-items: center;
            margin: 30px 0;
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
            margin-top: 30px;
            color: #757575;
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
            border: 1px solid #A5D6A7;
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
        
        @media (max-width: 480px) {
            .auth-card {
                padding: 30px 25px;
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
                    <h1>Masuk ke Sistem</h1>
                    <p>Pusat Pelayanan Pengaduan Sosial</p>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert error"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="username">Username</label>
                        <div class="input-icon">
                            <span>👤</span>
                            <input type="text" id="username" name="username" 
                                   placeholder="Masukkan username" required 
                                   value="<?php echo sanitize($_POST['username'] ?? ''); ?>">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Password</label>
                        <div class="input-icon">
                            <span>🔒</span>
                            <input type="password" id="password" name="password" 
                                   placeholder="Masukkan password" required>
                            <button type="button" class="password-toggle" onclick="togglePassword()">👁️</button>
                        </div>
                    </div>
                    
                    <div class="form-options">
                        <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                            <input type="checkbox" name="remember" style="width: auto;">
                            <span>Ingat saya</span>
                        </label>
                        <a href="#">Lupa password?</a>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-auth">
                        Masuk
                    </button>
                </form>
                
                <div class="auth-divider">
                    <span>atau</span>
                </div>
                
                <div class="auth-footer">
                    <p>Belum memiliki akun? <a href="register.php">Daftar sekarang</a></p>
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
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const toggleBtn = document.querySelector('.password-toggle');
            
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
