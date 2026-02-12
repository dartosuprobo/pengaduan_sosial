<?php
session_start();
require_once 'config/koneksi.php';

$page = isset($_GET['page']) ? $_GET['page'] : 'home';

$user = null;
if (isLoggedIn()) {
    $user = getCurrentUser();
}

// Fetch statistics from database
$stats = [
    'total_pengaduan' => 0,
    'selesai_pengaduan' => 0,
    'completion_rate' => 0,
    'total_users' => 0,
    'total_admins' => 0
];

try {
    // Total complaints
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM pengaduan");
    $result = $stmt->fetch();
    $stats['total_pengaduan'] = intval($result['total'] ?? 0);
    
    // Completed complaints
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM pengaduan WHERE status_pengaduan = 'selesai'");
    $result = $stmt->fetch();
    $stats['selesai_pengaduan'] = intval($result['total'] ?? 0);
    
    // Completion rate
    if ($stats['total_pengaduan'] > 0) {
        $stats['completion_rate'] = round(($stats['selesai_pengaduan'] / $stats['total_pengaduan']) * 100);
    }
    
    // Total users (pemohon)
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'pemohon'");
    $result = $stmt->fetch();
    $stats['total_users'] = intval($result['total'] ?? 0);
    
    // Total admins
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role IN ('admin_kabupaten', 'admin_kecamatan', 'admin_desa')");
    $result = $stmt->fetch();
    $stats['total_admins'] = intval($result['total'] ?? 0);
} catch (Exception $e) {
    // If there's an error, keep default values
    error_log('[INDEX STATS ERROR] ' . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pusat Pelayanan Pengaduan Sosial</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* Additional styles for landing page */
        .hero-pattern {
            background-image: 
                radial-gradient(circle at 20% 80%, rgba(251, 192, 45, 0.10) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(251, 192, 45, 0.18) 0%, transparent 50%);
        }
        
        .about-card-icon {
            transition: transform 0.3s ease;
        }
        
        .about-card:hover .about-card-icon {
            transform: scale(1.1);
        }
        
        .role-card {
            position: relative;
            overflow: hidden;
        }
        
        .role-card::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-color), var(--primary-light));
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }
        
        .role-card:hover::after {
            transform: scaleX(1);
        }
        
        .service-card {
            position: relative;
            overflow: hidden;
        }
        
        .service-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(251, 192, 45, 0.08) 0%, transparent 100%);
            pointer-events: none;
        }
        
        .cta-section {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-light) 100%);
            position: relative;
            overflow: hidden;
        }
        
        .cta-section::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 60%);
            animation: pulse 4s ease-in-out infinite;
        }
        
        @keyframes pulse {
            0%, 100% { transform: scale(1); opacity: 0.5; }
            50% { transform: scale(1.1); opacity: 0.8; }
        }
        
        .flow-step {
            position: relative;
        }
        
        .flow-step:not(:last-child)::after {
            content: '→';
            position: absolute;
            top: 25px;
            right: -15px;
            font-size: 24px;
            color: rgba(255,255,255,0.5);
        }
        
        @media (max-width: 1024px) {
            .flow-step:not(:last-child)::after {
                display: none;
            }
        }
        
        .nav-links.active {
            display: flex;
            flex-direction: column;
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: var(--primary-dark);
            padding: 20px;
            gap: 10px;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="container">
            <nav class="nav">
                <a href="index.php" class="logo">
                    <div class="logo-icon">📋</div>
                    <div class="logo-text">
                        Pengaduan Sosial
                       
                    </div>
                </a>
                
                <div class="nav-links" id="navLinks">
                    <a href="#home">Beranda</a>
                    <a href="#about">Tentang</a>
                    <a href="#roles">Peran</a>
                    <a href="#services">Layanan</a>
                    <a href="#flow">Alur</a>
                </div>
                
                <div class="nav-buttons">
                    <?php if ($user): ?>
                        <a href="pages/dashboard.php" class="btn btn-secondary">Dashboard</a>
                        <a href="pages/logout.php" class="btn btn-outline">Logout</a>
                    <?php else: ?>
                        <a href="pages/login.php" class="btn btn-secondary">Masuk</a>
                        <a href="pages/register.php" class="btn btn-primary">Daftar</a>
                    <?php endif; ?>
                </div>
                
                <button class="mobile-menu-btn" id="mobileMenuBtn">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>
            </nav>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="hero hero-pattern" id="home">
        <div class="container">
            <div class="hero-content">
                <div class="hero-text">
                    <h1>
                        Pusat Pelayanan <br>
                        <span>Pengaduan Sosial</span>
                    </h1>
                    <p>
                        Platform terintegrasi untuk penanganan pengaduan sosial yang cepat, akurat, dan tepat sasaran. 
                        Kami menghubungkan masyarakat dengan layanan perlindungan sosial secara efektif dan efisien.
                    </p>
                    <div class="nav-buttons" style="justify-content: flex-start;">
                        <a href="#about" class="btn btn-primary">Pelajari Lebih Lanjut</a>
                        <a href="pages/register.php" class="btn btn-outline">Ajukan Pengaduan</a>
                    </div>
                    <div class="hero-stats">
                        <div class="stat-item">
                            <div class="stat-number"><?php echo $stats['total_pengaduan']; ?>+</div>
                            <div class="stat-label">Pengaduan Ditangani</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number"><?php echo $stats['completion_rate']; ?>%</div>
                            <div class="stat-label">Tingkat Penyelesaian</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number">24/7</div>
                            <div class="stat-label">Layanan Aktif</div>
                        </div>
                    </div>
                </div>
                <div class="hero-image">
                    <div class="hero-card">
                        <div class="hero-card-icon">🏛️</div>
                        <h3>Layanan Terintegrasi</h3>
                        <p>Sistem yang menghubungkan berbagai pihak terkait untuk penanganan pengaduan sosial yang optimal.</p>
                    </div>
                    <div class="hero-floating top">
                        <div class="hero-floating-icon">✅</div>
                        <div class="hero-floating-text">
                            Respon Cepat
                            <span>Dalam 24 jam</span>
                        </div>
                    </div>
                    <div class="hero-floating bottom">
                        <div class="hero-floating-icon">📊</div>
                        <div class="hero-floating-text">
                            Data Akurat
                            <span>Terintegrasi</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- About Section -->
    <section class="section about-section" id="about">
        <div class="container">
            <div class="section-header">
                <span class="section-tag">Tentang Layanan</span>
                <h2 class="section-title">Tujuan Layanan Pengaduan Sosial</h2>
                <p class="section-subtitle">
                    Kami berkomitmen untuk memberikan pelayanan pengaduan sosial yang berkualitas dan terpercaya
                </p>
            </div>
            
            <div class="about-grid">
                <div class="about-card">
                    <div class="about-card-icon about-icon">🎯</div>
                    <h3>Penanganan Tepat Sasaran</h3>
                    <p>
                        Memastikan setiap pengaduan ditangani secara tepat sasaran dengan 
                        analisa mendalam dan respons cepat sesuai urgensi permasalahan.
                    </p>
                </div>
                
                <div class="about-card">
                    <div class="about-card-icon about-icon">📈</div>
                    <h3>Akurasi Data</h3>
                    <p>
                        Memastikan akurasi data penerima bantuan sosial melalui verifikasi 
                        data dan integrasi dengan berbagai basis data yang tersedia.
                    </p>
                </div>
                
                <div class="about-card">
                    <div class="about-card-icon about-icon">🛡️</div>
                    <h3>Perlindungan Sosial</h3>
                    <p>
                        Memberikan perlindungan sosial bagi warga yang membutuhkan 
                        (pemerlu pelayanan kesejahteraan sosial) melalui intervensi cepat.
                    </p>
                </div>
                
                <div class="about-card">
                    <div class="about-card-icon about-icon">🔗</div>
                    <h3>Integrasi Layanan</h3>
                    <p>
                        Menyatukan berbagai sumber data seperti data kemiskinan dengan 
                        data kependudukan untuk penanganan yang lebih komprehensif.
                    </p>
                </div>
                
                <div class="about-card">
                    <div class="about-card-icon about-icon">⚡</div>
                    <h3>Respons Cepat</h3>
                    <p>
                        Sistem respons cepat yang memastikan setiap pengaduan 
                        ditindaklanjuti dalam waktu singkat dengan hasil yang optimal.
                    </p>
                </div>
                
                <div class="about-card">
                    <div class="about-card-icon about-icon">🤝</div>
                    <h3>Kerja Sama Terpadu</h3>
                    <p>
                        Membangun kerja sama antara berbagai pemangku kepentingan 
                        untuk penanganan pengaduan yang menyeluruh dan berkelanjutan.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Roles Section -->
    <section class="section roles-section" id="roles">
        <div class="container">
            <div class="section-header">
                <span class="section-tag">Tim Pelayanan</span>
                <h2 class="section-title">Siapa Saja yang Berperan?</h2>
                <p class="section-subtitle">
                    Tim profesional dari berbagai lini bekerja sama untuk memberikan pelayanan terbaik
                </p>
            </div>
            
            <div class="roles-grid">
                <div class="role-card">
                    <div class="role-icon">👥</div>
                    <h4>Pilar Sosial</h4>
                    <p>
                        Ujung tombak pelaksana utama asesmen, perencanaan, dan pemberi layanan 
                        (Pendamping PKH, TKSK, PPDM, TAGANA)
                    </p>
                </div>
                
                <div class="role-card">
                    <div class="role-icon">🏘️</div>
                    <h4>Pemerintah Desa</h4>
                    <p>
                        Bertindak sebagai fasilitator, koordinator, dan pendukung 
                        administrasi dalam penanganan pengaduan
                    </p>
                </div>
                
                <div class="role-card">
                    <div class="role-icon">🏛️</div>
                    <h4>Pemerintah Kecamatan</h4>
                    <p>
                        Penerima aduan berjenjang, koordinasi dan tindak lanjut, 
                        serta pemberdayaan dan edukasi masyarakat
                    </p>
                </div>
                
                <div class="role-card">
                    <div class="role-icon">🏢</div>
                    <h4>Dinas Sosial</h4>
                    <p>
                        Manage pengaduan pelayanan publik dari penerimaan hingga 
                        penyelesaian masalah sosial
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Services Section -->
    <section class="section" id="services">
        <div class="container">
            <div class="section-header">
                <span class="section-tag">Layanan Kami</span>
                <h2 class="section-title">Layanan yang Diberikan</h2>
                <p class="section-subtitle">
                    Berbagai layanan komprehensif untuk memenuhi kebutuhan masyarakat
                </p>
            </div>
            
            <div class="services-grid">
                <div class="service-card">
                    <span class="service-number">1</span>
                    <h3>Permasalahan Bantuan Sosial</h3>
                    <ul>
                        <li>Surat Keterangan Tidak Mampu (SKTM)</li>
                        <li>Pembaruan Peringkat Kesejahteraan</li>
                        <li>Kendala Bansos Tidak Cair</li>
                        <li>PBI/KIS Non Aktif dan Reaktivasi</li>
                        <li>Konsultasi Penerima Bantuan</li>
                    </ul>
                </div>
                
                <div class="service-card">
                    <span class="service-number">2</span>
                    <h3>Konseling dan Rehabilitasi</h3>
                    <ul>
                        <li>Layanan Dukungan Psikososial</li>
                        <li>Rehabilitasi bagi Individu</li>
                        <li>Rehabilitasi Keluarga</li>
                        <li>Konsultasi Permasalahan Sosial</li>
                        <li>Pendampingan Proses Rehabilitasi</li>
                    </ul>
                </div>
                
                <div class="service-card">
                    <span class="service-number">3</span>
                    <h3>Rujukan Layanan</h3>
                    <ul>
                        <li>Rujukan Layanan Kesehatan</li>
                        <li>Rujukan Layanan Pendidikan</li>
                        <li>Rujukan Perlindungan Hukum</li>
                        <li>Koordinasi Antar Lembaga</li>
                        <li>Penyaluran Bantuan Terpadu</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <!-- Flow Section -->
    <section class="section flow-section" id="flow">
        <div class="container">
            <div class="section-header">
                <span class="section-tag">Proses Kerja</span>
                <h2 class="section-title">Alur Pelayanan</h2>
                <p class="section-subtitle">
                    Proses penanganan pengaduan yang sistematis dan terstruktur
                </p>
            </div>
            
            <div class="flow-timeline">
                <div class="flow-step">
                    <div class="flow-icon">👤</div>
                    <h4>Masyarakat</h4>
                    <p>Masyarakat/pemohon mengajukan pengaduan permasalahan sosial</p>
                </div>
                
                <div class="flow-step">
                    <div class="flow-icon">📥</div>
                    <h4>Pilar Sosial</h4>
                    <p>Menerima pengaduan, melakukan analisa dan screening data</p>
                </div>
                
                <div class="flow-step">
                    <div class="flow-icon">🔍</div>
                    <h4>Integrasi</h4>
                    <p>Mengintegrasikan dengan berbagai pihak terkait</p>
                </div>
                
                <div class="flow-step">
                    <div class="flow-icon">🏦</div>
                    <h4>Petugas Terkait</h4>
                    <p>Admin Dukcapil, Bank Himbara, atau Dinas Sosial</p>
                </div>
                
                <div class="flow-step">
                    <div class="flow-icon">✅</div>
                    <h4>Solusi</h4>
                    <p>Pemberian solusi, verifikasi, dan penerbitan dokumen</p>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="section cta-section">
        <div class="container">
            <div class="section-header" style="position: relative; z-index: 1;">
                <h2 class="section-title" style="color: white;">Siapa Mengadukan?</h2>
                <p class="section-subtitle" style="color: rgba(255,255,255,0.9);">
                    Laporkan permasalahan sosial yang Anda alami atau saksikan. 
                    Setiap suara Anda penting untuk menciptakan masyarakat yang lebih baik.
                </p>
                <div style="margin-top: 30px;">
                    <?php if ($user): ?>
                        <a href="pages/dashboard.php" class="btn btn-primary" style="background: white; color: var(--primary-color);">
                            Akses Dashboard
                        </a>
                    <?php else: ?>
                        <a href="pages/register.php" class="btn btn-primary" style="background: white; color: var(--primary-color);">
                            Daftar Sekarang
                        </a>
                        <a href="pages/login.php" class="btn btn-secondary" style="border: 2px solid white;">
                            Masuk
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-brand">
                    <div class="logo">
                        <div class="logo-icon">📋</div>
                        <div class="logo-text" style="color: white;">
                            Pengaduan Sosial
                        </div>
                    </div>
                    <p>
                        Pusat Pelayanan Pengaduan Sosial hadir untuk memberikan layanan 
                        pengaduan yang cepat, akurat, dan terpercaya bagi masyarakat.
                    </p>
                </div>
                
                <div class="footer-col">
                    <h4 class="footer-title">Layanan</h4>
                    <div class="footer-links">
                        <a href="#services">Bantuan Sosial</a>
                        <a href="#services">Konseling</a>
                        <a href="#services">Rujukan Layanan</a>
                        <a href="#services">Verifikasi Data</a>
                    </div>
                </div>
                
                <div class="footer-col">
                    <h4 class="footer-title">Tentang</h4>
                    <div class="footer-links">
                        <a href="#about">Tujuan Kami</a>
                        <a href="#roles">Tim Pelayanan</a>
                        <a href="#flow">Alur Pelayanan</a>
                        <a href="#">FAQ</a>
                    </div>
                </div>
                
                <div class="footer-col">
                    <h4 class="footer-title">Kontak</h4>
                    <div class="footer-links">
                        <a href="#">Layanan Pengaduan</a>
                        <a href="#">Email Resmi</a>
                        <a href="#">Telepon Hotline</a>
                        <a href="#">Alamat Kantor</a>
                    </div>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; 2026 Pusat Pelayanan Pengaduan Sosial. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="assets/js/app.js"></script>
    <script>
        // Mobile menu toggle
        document.getElementById('mobileMenuBtn').addEventListener('click', function() {
            document.getElementById('navLinks').classList.toggle('active');
        });

        // Close mobile menu when clicking a link
        document.querySelectorAll('.nav-links a').forEach(link => {
            link.addEventListener('click', function() {
                document.getElementById('navLinks').classList.remove('active');
            });
        });

        // Smooth scroll for navigation links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        // Header background on scroll
        window.addEventListener('scroll', function() {
            const header = document.querySelector('.header');
            if (window.scrollY > 50) {
                header.style.background = 'linear-gradient(135deg, #FBC02D 0%, #FFD600 100%)';
                header.style.boxShadow = '0 4px 20px rgba(251,192,45,0.15)';
            } else {
                header.style.background = 'linear-gradient(135deg, #FFD600 0%, #FBC02D 100%)';
                header.style.boxShadow = '0 4px 12px rgba(251,192,45,0.12)';
            }
        });
    </script>
</body>
</html>
