<?php
session_start();
require_once '../config/koneksi.php';

// Check if user is logged in and has admin_desa role
if (!isLoggedIn() || getUserRole() !== 'admin_desa') {
    redirect('login.php');
}

$user = getCurrentUser();
$error = '';
$success = '';

// Get statistics for this desa
$desaId = $user['id_desa'];
$kecamatanId = $user['id_kecamatan'];
$kabupatenId = $user['id_kabupaten'];

// Get total complaints for this desa
$stmt = $pdo->prepare("SELECT COUNT(*) FROM pengaduan p 
                       JOIN users u ON p.id_user = u.id 
                       WHERE COALESCE(p.id_desa, u.id_desa) = ?");
$stmt->execute([$desaId]);
$totalComplaints = $stmt->fetchColumn();

// Get complaints by status
$stmt = $pdo->prepare("SELECT COUNT(*) FROM pengaduan p 
                       JOIN users u ON p.id_user = u.id 
                       WHERE COALESCE(p.id_desa, u.id_desa) = ? AND p.status_pengaduan = 'diterima'");
$stmt->execute([$desaId]);
$pendingComplaints = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM pengaduan p 
                       JOIN users u ON p.id_user = u.id 
                       WHERE COALESCE(p.id_desa, u.id_desa) = ? AND p.status_pengaduan = 'diproses'");
$stmt->execute([$desaId]);
$inProgressComplaints = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM pengaduan p 
                       JOIN users u ON p.id_user = u.id 
                       WHERE COALESCE(p.id_desa, u.id_desa) = ? AND p.status_pengaduan = 'selesai'");
$stmt->execute([$desaId]);
$completedComplaints = $stmt->fetchColumn();

// Get complaints list
$stmt = $pdo->prepare("SELECT p.*, u.nama_lengkap as pemohon_nama, u.alamat as user_alamat, u.no_hp as user_hp
                       FROM pengaduan p 
                       JOIN users u ON p.id_user = u.id 
                       WHERE COALESCE(p.id_desa, u.id_desa) = ? 
                       ORDER BY p.tanggal_pengaduan DESC LIMIT 50");
$stmt->execute([$desaId]);
$complaints = $stmt->fetchAll();

// Get desa name
$stmt = $pdo->prepare("SELECT nama_desa FROM desa WHERE id = ?");
$stmt->execute([$desaId]);
$desaName = $stmt->fetchColumn();

// Get pemohon count in this desa
$stmt = $pdo->prepare("SELECT COUNT(DISTINCT u.id) FROM users u
                       LEFT JOIN pengaduan p ON p.id_user = u.id
                       WHERE u.role = 'pemohon' AND COALESCE(p.id_desa, u.id_desa) = ?");
$stmt->execute([$desaId]);
$totalPemohon = $stmt->fetchColumn();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin Desa - Pusat Pelayanan Pengaduan Sosial</title>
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
        
        .page-header .location-badge {
            display: inline-block;
            background: #F3E5F5;
            color: #7B1FA2;
            padding: 6px 14px;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 600;
            margin-top: 10px;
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
        
        .stat-card-icon.purple { background: #F3E5F5; color: #7B1FA2; }
        .stat-card-icon.orange { background: #FFF3E0; color: #E65100; }
        .stat-card-icon.blue { background: #E3F2FD; color: #1976D2; }
        .stat-card-icon.green { background: #FFF9C4; color: #FBC02D; }
        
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
        
        .card-body.no-padding {
            padding: 0;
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
            background: #6A1B9A;
        }
        
        .btn-secondary {
            background: #F5F5F5;
            color: #424242;
        }
        
        .btn-secondary:hover {
            background: #EEEEEE;
        }
        
        .btn-sm {
            padding: 8px 14px;
            font-size: 0.85rem;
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
        }
        
        .modal-overlay.active {
            display: flex;
        }
        
        .modal {
            background: white;
            border-radius: 20px;
            max-width: 700px;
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
        
        .detail-row {
            display: flex;
            padding: 12px 0;
            border-bottom: 1px solid #E0E0E0;
        }
        
        .detail-label {
            width: 150px;
            font-weight: 600;
            color: #616161;
        }
        
        .detail-value {
            flex: 1;
            color: #212121;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #424242;
        }
        
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 14px 18px;
            border: 2px solid #E0E0E0;
            border-radius: 10px;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            font-family: inherit;
        }
        
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #7B1FA2;
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        .quick-info {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-bottom: 25px;
        }
        
        .quick-info-item {
            background: #F3E5F5;
            padding: 15px;
            border-radius: 10px;
            text-align: center;
        }
        
        .quick-info-item h4 {
            font-size: 1.5rem;
            color: #7B1FA2;
            margin-bottom: 5px;
        }
        
        .quick-info-item p {
            font-size: 0.85rem;
            color: #616161;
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
            
            .quick-info {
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
                        <span>Admin Desa</span>
                    </div>
                </div>
            </div>
            <nav class="sidebar-nav">
                <a href="dashboard_desa.php" class="active">
                    <span>📊</span> Dashboard
                </a>
                <a href="kelola_pengaduan.php">
                    <span>📋</span> Kelola Pengaduan
                </a>
                <a href="data_warga.php">
                    <span>👥</span> Data Warga
                </a>
                <a href="laporan.php">
                    <span>📈</span> Laporan
                </a>
                <!-- <a href="kelola_admin.php">
                    <span>👥</span> Kelola Admin Desa
                </a> -->
                <a href="logout.php">
                    <span>🚪</span> Logout
                </a>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="page-header">
                <h1>Dashboard Admin Desa</h1>
                <p>Kelola pengaduan dan administrasi di wilayah Anda.</p>
                <span class="location-badge">📍 <?php echo htmlspecialchars($desaName); ?></span>
            </div>
            
            <?php if ($error): ?>
                <div class="alert error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <!-- Quick Info -->
            <div class="quick-info">
                <div class="quick-info-item">
                    <h4><?php echo $totalPemohon; ?></h4>
                    <p>Total Pemohon Terdaftar</p>
                </div>
                <div class="quick-info-item">
                    <h4><?php echo $totalComplaints; ?></h4>
                    <p>Total Pengaduan Masuk</p>
                </div>
            </div>
            
            <!-- Statistics -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-card-icon purple">📊</div>
                    <div class="stat-card-info">
                        <h3><?php echo $totalComplaints; ?></h3>
                        <p>Total Pengaduan</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-card-icon orange">⏳</div>
                    <div class="stat-card-info">
                        <h3><?php echo $pendingComplaints; ?></h3>
                        <p>Menunggu Proses</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-card-icon blue">📋</div>
                    <div class="stat-card-info">
                        <h3><?php echo $inProgressComplaints; ?></h3>
                        <p>Sedang Diproses</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-card-icon green">✅</div>
                    <div class="stat-card-info">
                        <h3><?php echo $completedComplaints; ?></h3>
                        <p>Selesai</p>
                    </div>
                </div>
            </div>
            
            <!-- Complaints Table -->
            <div class="card">
                <div class="card-header">
                    <h3>Daftar Pengaduan Terbaru</h3>
                    <div style="display: flex; gap: 10px;">
                        <select id="statusFilter" onchange="filterComplaints()">
                            <option value="">Semua Status</option>
                            <option value="diterima">Diterima</option>
                            <option value="diproses">Diproses</option>
                            <option value="diteruskan">Diteruskan</option>
                            <option value="selesai">Selesai</option>
                        </select>
                    </div>
                </div>
                <div class="card-body no-padding">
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
                                <tr data-status="<?php echo $complaint['status_pengaduan']; ?>">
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
                                        <span class="status-badge <?php echo $complaint['status_pengaduan']; ?>">
                                            <?php echo htmlspecialchars($complaint['status_pengaduan']); ?>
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
                
                <form method="POST" action="" id="updateForm" style="margin-top: 20px;">
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="pengaduan_id" id="pengaduanId">
                    
                    <div class="form-group">
                        <label for="new_status">Ubah Status</label>
                        <select id="new_status" name="new_status">
                            <option value="diterima">Diterima</option>
                            <option value="diproses">Diproses</option>
                            <option value="diteruskan">Diteruskan</option>
                            <option value="selesai">Selesai</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="catatan">Catatan Penanganan</label>
                        <textarea id="catatan" name="catatan" placeholder="Tambahkan catatan penanganan..."></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary" style="width: 100%; background: #7B1FA2;">
                        Update Status
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script src="../assets/js/app.js"></script>
    <script>
        const complaints = <?php echo json_encode($complaints); ?>;
        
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

                const kategoriLabels = {
                    'bantuan_sosial': 'Permasalahan Bantuan Sosial',
                    'konseling_rehabilitasi': 'Konseling dan Rehabilitasi',
                    'rujukan_layanan': 'Rujukan Layanan'
                };

                document.getElementById('complaintDetail').innerHTML = `
                    <div class="detail-row">
                        <span class="detail-label">No. Pengaduan:</span>
                        <span class="detail-value">#${complaint.id}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Tanggal:</span>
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
                        <span class="detail-label">Status:</span>
                        <span class="detail-value">
                            <span class="status-badge ${complaint.status_pengaduan}">${complaint.status_pengaduan}</span>
                        </span>
                    </div>
                    <div class="detail-row" style="border: none;">
                        <span class="detail-label">Permasalahan:</span>
                    </div>
                    <div style="background: #F5F5F5; padding: 15px; border-radius: 10px; margin-bottom: 15px;">
                        ${complaint.permasalahan}
                    </div>
                    ${complaint.catatan_penanganan ? `
                        <div class="detail-row" style="border: none;">
                            <span class="detail-label">Catatan:</span>
                        </div>
                        <div style="background: #F3E5F5; padding: 15px; border-radius: 10px;">
                            ${complaint.catatan_penanganan}
                        </div>
                    ` : ''}
                `;


                // Samakan tombol cetak PDF dengan kelola_pengaduan.php
                const updateForm = document.getElementById('updateForm');
                let printBtn = document.getElementById('printTindakLanjutBtn');
                let printContainer = document.getElementById('printBtnContainer');
                if (!printContainer) {
                    printContainer = document.createElement('div');
                    printContainer.id = 'printBtnContainer';
                    printContainer.style = 'margin: 24px 0 0 0; display: flex; gap: 10px; justify-content: flex-end;';
                    updateForm.parentNode.insertBefore(printContainer, updateForm);
                }
                if (!printBtn) {
                    printBtn = document.createElement('a');
                    printBtn.id = 'printTindakLanjutBtn';
                    printBtn.className = 'btn btn-success print-pdf-btn';
                    printBtn.target = '_blank';
                    printBtn.style = 'display:none; text-decoration:none; font-weight:600; font-size:1rem; padding:12px 28px; border-radius:8px; box-shadow:0 2px 8px rgba(251,192,45,0.08); transition:background 0.2s;';
                    printBtn.innerHTML = '<span style="display:inline-flex;align-items:center;gap:8px;"><svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" style="vertical-align:middle;"><rect width="18" height="14" x="3" y="7" fill="#fff" stroke="#FBC02D" stroke-width="2" rx="2"/><path stroke="#FBC02D" stroke-width="2" d="M7 7V5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v2"/><rect width="8" height="4" x="8" y="13" fill="#FFF8E1" stroke="#FBC02D" stroke-width="2" rx="1"/><path stroke="#FBC02D" stroke-width="2" d="M12 17v-2"/></svg><span>Cetak PDF Tindak Lanjut</span></span>';
                    printContainer.appendChild(printBtn);
                }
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

                showModal('modal-detail');
            }
        }
        
        function filterComplaints() {
            const status = document.getElementById('statusFilter').value;
            const rows = document.querySelectorAll('#complaintsTable tbody tr');
            
            rows.forEach(row => {
                if (!status || row.dataset.status === status) {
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
