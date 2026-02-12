<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require_once '../config/koneksi.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('login.php');
}

$user = getCurrentUser();
$role = $user['role'];

// Allow pemohon to export PDF for their own complaint only, dan admin kecamatan untuk wilayahnya
if (isset($_GET['export']) && $_GET['export'] == 'pdf' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    if ($role === 'pemohon') {
        $singleStmt = $pdo->prepare("SELECT p.*, u.nama_lengkap as pemohon_nama, u.alamat as user_alamat, kab.nama_kabupaten, kec.nama_kecamatan, des.nama_desa FROM pengaduan p LEFT JOIN users u ON p.id_user = u.id LEFT JOIN kabupaten kab ON p.id_kabupaten = kab.id LEFT JOIN kecamatan kec ON p.id_kecamatan = kec.id LEFT JOIN desa des ON p.id_desa = des.id WHERE p.id = ? AND p.id_user = ?");
        $singleStmt->execute([$id, $user['id']]);
        $single = $singleStmt->fetch();
        if (!$single) {
            die('Akses ditolak atau data tidak ditemukan.');
        }
        $complaints = [$single];
        // Bypass the rest of the admin-only logic, jump to PDF export logic below
        // (PDF export logic already exists below, so let it run as normal)
    } elseif ($role === 'admin_kecamatan') {
        // Admin kecamatan hanya boleh cetak pengaduan di wilayahnya (baik p.id_kecamatan maupun u.id_kecamatan)
        $singleStmt = $pdo->prepare("SELECT p.*, u.nama_lengkap as pemohon_nama, u.alamat as user_alamat, kab.nama_kabupaten, kec.nama_kecamatan, des.nama_desa FROM pengaduan p LEFT JOIN users u ON p.id_user = u.id LEFT JOIN kabupaten kab ON p.id_kabupaten = kab.id LEFT JOIN kecamatan kec ON p.id_kecamatan = kec.id LEFT JOIN desa des ON p.id_desa = des.id WHERE p.id = ? AND (p.id_kecamatan = ? OR u.id_kecamatan = ?)");
        $singleStmt->execute([$id, $user['id_kecamatan'], $user['id_kecamatan']]);
        $single = $singleStmt->fetch();
        if (!$single) {
            die('Akses ditolak atau data tidak ditemukan.');
        }
        $complaints = [$single];
    }
    // Bypass the rest of the admin-only logic, jump to PDF export logic below
    // (PDF export logic already exists below, so let it run as normal)
}
$error = '';
$success = '';

// Get user region filters
$kabupatenId = $user['id_kabupaten'];
$kecamatanId = $user['id_kecamatan'];
$desaId = $user['id_desa'];

// Get filter values from GET parameters
$filterStartDate = sanitize($_GET['start_date'] ?? date('Y-m-01'));
$filterEndDate = sanitize($_GET['end_date'] ?? date('Y-m-t'));
$filterStatus = sanitize($_GET['status'] ?? '');
$filterKategori = sanitize($_GET['kategori'] ?? '');

// Build WHERE clause based on role and filters
$whereConditions = ["p.tanggal_pengaduan BETWEEN ? AND ?"];
$queryParams = [$filterStartDate . ' 00:00:00', $filterEndDate . ' 23:59:59'];

// Apply role-based region filter
if ($role == 'admin_kabupaten') {
    // filter by region stored on the pengaduan row
    $whereConditions[] = "p.id_kabupaten = ?";
    $queryParams[] = $kabupatenId;
} elseif ($role == 'admin_kecamatan') {
    $whereConditions[] = "p.id_kecamatan = ?";
    $queryParams[] = $kecamatanId;
} elseif ($role == 'admin_desa') {
    $whereConditions[] = "p.id_desa = ?";
    $queryParams[] = $desaId;
}

// Apply additional filters
if (!empty($filterStatus)) {
    $whereConditions[] = "p.status_pengaduan = ?";
    $queryParams[] = $filterStatus;
}

if (!empty($filterKategori)) {
    $whereConditions[] = "p.kategori_pengaduan = ?";
    $queryParams[] = $filterKategori;
}

$whereClause = implode(' AND ', $whereConditions);

// Get summary statistics
$summaryQuery = "SELECT 
    COUNT(*) as total_pengaduan,
    SUM(CASE WHEN p.status_pengaduan = 'diterima' THEN 1 ELSE 0 END) as belum_diproses,
    SUM(CASE WHEN p.status_pengaduan = 'diproses' THEN 1 ELSE 0 END) as dalam_proses,
    SUM(CASE WHEN p.status_pengaduan = 'diteruskan' THEN 1 ELSE 0 END) as diteruskan,
    SUM(CASE WHEN p.status_pengaduan = 'selesai' THEN 1 ELSE 0 END) as selesai
    FROM pengaduan p 
    JOIN users u ON p.id_user = u.id 
    WHERE " . $whereClause;

$stmt = $pdo->prepare($summaryQuery);
$stmt->execute($queryParams);
$summaryData = $stmt->fetch();

// Ensure all values are integers
$summary = array(
    'total_pengaduan' => intval($summaryData['total_pengaduan'] ?? 0),
    'belum_diproses' => intval($summaryData['belum_diproses'] ?? 0),
    'dalam_proses' => intval($summaryData['dalam_proses'] ?? 0),
    'diteruskan' => intval($summaryData['diteruskan'] ?? 0),
    'selesai' => intval($summaryData['selesai'] ?? 0)
);

// Get complaints for table
$tableQuery = "SELECT p.*, u.nama_lengkap as pemohon_nama, u.alamat as user_alamat,
               kab.nama_kabupaten, kec.nama_kecamatan, des.nama_desa
               FROM pengaduan p 
               JOIN users u ON p.id_user = u.id 
               LEFT JOIN kabupaten kab ON p.id_kabupaten = kab.id
               LEFT JOIN kecamatan kec ON p.id_kecamatan = kec.id
               LEFT JOIN desa des ON p.id_desa = des.id
               WHERE " . $whereClause . "
               ORDER BY p.tanggal_pengaduan DESC";

$stmt = $pdo->prepare($tableQuery);
$stmt->execute($queryParams);
$complaints = $stmt->fetchAll();

// Get data for charts - monthly trend
$trendQuery = "SELECT 
    DATE_FORMAT(p.tanggal_pengaduan, '%Y-%m') as bulan,
    COUNT(*) as total,
    SUM(CASE WHEN p.status_pengaduan = 'selesai' THEN 1 ELSE 0 END) as selesai
    FROM pengaduan p 
    JOIN users u ON p.id_user = u.id 
    WHERE p.tanggal_pengaduan BETWEEN ? AND ?";

$trendParams = array($filterStartDate . ' 00:00:00', $filterEndDate . ' 23:59:59');
if ($role == 'admin_kabupaten') {
    $trendQuery .= " AND p.id_kabupaten = ?";
    $trendParams[] = $kabupatenId;
} elseif ($role == 'admin_kecamatan') {
    $trendQuery .= " AND p.id_kecamatan = ?";
    $trendParams[] = $kecamatanId;
} elseif ($role == 'admin_desa') {
    $trendQuery .= " AND p.id_desa = ?";
    $trendParams[] = $desaId;
}
$trendQuery .= " GROUP BY DATE_FORMAT(p.tanggal_pengaduan, '%Y-%m') ORDER BY bulan";

$stmt = $pdo->prepare($trendQuery);
$stmt->execute($trendParams);
$trendData = $stmt->fetchAll();

// Get data for category chart
$categoryQuery = "SELECT p.kategori_pengaduan, COUNT(*) as total 
                  FROM pengaduan p 
                  JOIN users u ON p.id_user = u.id 
                  WHERE p.tanggal_pengaduan BETWEEN ? AND ?";
$categoryParams = array($filterStartDate . ' 00:00:00', $filterEndDate . ' 23:59:59');
if ($role == 'admin_kabupaten') {
    $categoryQuery .= " AND p.id_kabupaten = ?";
    $categoryParams[] = $kabupatenId;
} elseif ($role == 'admin_kecamatan') {
    $categoryQuery .= " AND p.id_kecamatan = ?";
    $categoryParams[] = $kecamatanId;
} elseif ($role == 'admin_desa') {
    $categoryQuery .= " AND p.id_desa = ?";
    $categoryParams[] = $desaId;
}
$categoryQuery .= " GROUP BY p.kategori_pengaduan";

$stmt = $pdo->prepare($categoryQuery);
$stmt->execute($categoryParams);
$categoryData = $stmt->fetchAll();

// Get data for status chart
$statusQuery = "SELECT p.status_pengaduan, COUNT(*) as total 
                FROM pengaduan p 
                JOIN users u ON p.id_user = u.id 
                WHERE p.tanggal_pengaduan BETWEEN ? AND ?";
$statusParams = array($filterStartDate . ' 00:00:00', $filterEndDate . ' 23:59:59');
if ($role == 'admin_kabupaten') {
    $statusQuery .= " AND p.id_kabupaten = ?";
    $statusParams[] = $kabupatenId;
} elseif ($role == 'admin_kecamatan') {
    $statusQuery .= " AND p.id_kecamatan = ?";
    $statusParams[] = $kecamatanId;
} elseif ($role == 'admin_desa') {
    $statusQuery .= " AND p.id_desa = ?";
    $statusParams[] = $desaId;
}
$statusQuery .= " GROUP BY p.status_pengaduan";

$stmt = $pdo->prepare($statusQuery);
$stmt->execute($statusParams);
$statusData = $stmt->fetchAll();

// Process chart data for JavaScript
$trendLabels = array();
$trendTotals = array();
$trendSelesai = array();

foreach ($trendData as $row) {
    $bulanIndo = array('Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec');
    $parts = explode('-', $row['bulan']);
    $trendLabels[] = $bulanIndo[intval($parts[1])-1] . ' ' . $parts[0];
    $trendTotals[] = intval($row['total']);
    $trendSelesai[] = intval($row['selesai']);
}

$categoryLabels = array();
$categoryValues = array();
foreach ($categoryData as $row) {
    $kategoriLabels = array(
        'bantuan_sosial' => 'Bantuan Sosial',
        'konseling_rehabilitasi' => 'Konseling & Rehab',
        'rujukan_layanan' => 'Rujukan Layanan'
    );
    $categoryLabels[] = $kategoriLabels[$row['kategori_pengaduan']] ?? $row['kategori_pengaduan'];
    $categoryValues[] = intval($row['total']);
}

$statusLabels = array();
$statusValues = array();
foreach ($statusData as $row) {
    $statusLabels[] = ucfirst($row['status_pengaduan']);
    $statusValues[] = intval($row['total']);
}

// Export functions
if (isset($_GET['export']) && $_GET['export'] == 'excel') {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename=laporan_pengaduan_' . date('YmdHis') . '.xls');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    echo '<table border="1">
        <tr>
            <th>No</th>
            <th>Tanggal</th>
            <th>ID Pengaduan</th>
            <th>Nama Pemohon</th>
            <th>Kategori</th>
            <th>Status</th>
            <th>Lokasi</th>
            <th>Permasalahan</th>
        </tr>';
    
    $no = 1;
    foreach ($complaints as $c) {
        $kategoriLabels = array(
            'bantuan_sosial' => 'Bantuan Sosial',
            'konseling_rehabilitasi' => 'Konseling & Rehabilitasi',
            'rujukan_layanan' => 'Rujukan Layanan'
        );
        $lokasi = ($c['nama_desa'] ?? '') . ', ' . ($c['nama_kecamatan'] ?? '') . ', ' . ($c['nama_kabupaten'] ?? '');
        
        echo '<tr>
            <td>' . $no++ . '</td>
            <td>' . date('d/m/Y H:i', strtotime($c['tanggal_pengaduan'])) . '</td>
            <td>#' . $c['id'] . '</td>
            <td>' . htmlspecialchars($c['pemohon_nama']) . '</td>
            <td>' . ($kategoriLabels[$c['kategori_pengaduan']] ?? $c['kategori_pengaduan']) . '</td>
            <td>' . ucfirst($c['status_pengaduan']) . '</td>
            <td>' . htmlspecialchars($lokasi) . '</td>
            <td>' . htmlspecialchars(substr($c['permasalahan'], 0, 100)) . '</td>
        </tr>';
    }
    
    echo '</table>';
    exit;
}

if (isset($_GET['export']) && $_GET['export'] == 'pdf') {
    // Export PDF detail pengaduan + riwayat tindak lanjut (catatan)
    if (isset($_GET['id']) && is_numeric($_GET['id'])) {
        $id = intval($_GET['id']);
        $stmt = $pdo->prepare("SELECT p.*, u.nama_lengkap as pemohon_nama, u.alamat as user_alamat, kab.nama_kabupaten, kec.nama_kecamatan, des.nama_desa
            FROM pengaduan p
            LEFT JOIN users u ON p.id_user = u.id
            LEFT JOIN kabupaten kab ON p.id_kabupaten = kab.id
            LEFT JOIN kecamatan kec ON p.id_kecamatan = kec.id
            LEFT JOIN desa des ON p.id_desa = des.id
            WHERE p.id = ?");
        $stmt->execute([$id]);
        $c = $stmt->fetch();
        if (!$c) die('Data tidak ditemukan');

        // Ambil riwayat tindak lanjut
        $histStmt = $pdo->prepare("SELECT r.*, a.nama_lengkap as admin_nama, a.role as admin_role FROM riwayat_pengaduan r LEFT JOIN users a ON r.id_admin = a.id WHERE r.id_pengaduan = ? ORDER BY r.created_at ASC");
        $histStmt->execute([$id]);
        $riwayat = $histStmt->fetchAll();

        $kategoriLabels = array(
            'bantuan_sosial' => 'Bantuan Sosial',
            'konseling_rehabilitasi' => 'Konseling & Rehabilitasi',
            'rujukan_layanan' => 'Rujukan Layanan'
        );
        $lokasi = ($c['nama_desa'] ?? '-') . ', Kecamatan ' . ($c['nama_kecamatan'] ?? '-') . ', Kabupaten ' . ($c['nama_kabupaten'] ?? '-');

        $pdfContent = '<html><head><style>
            body { font-family: Arial, sans-serif; font-size: 13px; }
            table { border-collapse: collapse; width: 100%; margin-bottom: 16px; }
            th, td { border: 1px solid #000; padding: 7px 10px; text-align: left; }
            th { background: #f0f0f0; }
            .header { text-align: center; margin-bottom: 20px; }
            .sub-header { text-align: center; font-size: 13px; margin-bottom: 10px; }
            .section-title { font-weight: bold; margin: 18px 0 8px 0; }
        </style></head><body>';
        $pdfContent .= '<div class="header"><h1>LAPORAN PENGADUAN SOSIAL</h1><div class="sub-header">ID Pengaduan: #'.htmlspecialchars($c['id']).'</div></div>';
        $pdfContent .= '<table style="width:100%;margin-bottom:0;">
            <tr><th style="width:140px;">Tanggal</th><td>'.date('d/m/Y', strtotime($c['tanggal_pengaduan'])).'</td></tr>
            <tr><th>Nama Pemohon</th><td>'.htmlspecialchars($c['pemohon_nama']).'</td></tr>
            <tr><th>Kategori</th><td>'.($kategoriLabels[$c['kategori_pengaduan']] ?? $c['kategori_pengaduan']).'</td></tr>
            <tr><th>Sub Kategori</th><td>'.htmlspecialchars($c['sub_kategori_pengaduan'] ?? '-').'</td></tr>
            <tr><th>Status</th><td>'.ucfirst($c['status_pengaduan']).'</td></tr>
            <tr><th>Lokasi</th><td>'.htmlspecialchars($lokasi).'</td></tr>
            <tr><th>Permasalahan</th><td>'.nl2br(htmlspecialchars($c['permasalahan'])).'</td></tr>
        </table>';

        $pdfContent .= '<div class="section-title">Rincian Tindak Lanjut Penanganan</div>';
        $pdfContent .= '<table style="width:100%;">
            <tr><th style="width:120px;">Tanggal</th><th>Status</th><th>Catatan</th><th>Petugas</th></tr>';
        if (empty($riwayat)) {
            $pdfContent .= '<tr><td colspan="4" style="text-align:center;color:#888;">Belum ada tindak lanjut</td></tr>';
        } else {
            foreach ($riwayat as $h) {
                $pdfContent .= '<tr>';
                $pdfContent .= '<td>'.htmlspecialchars($h['created_at']).'</td>';
                $pdfContent .= '<td>'.htmlspecialchars($h['status_baru']).'</td>';
                $pdfContent .= '<td>'.nl2br(htmlspecialchars($h['catatan']));
                if (!empty($h['catatan'])) {
                    $pdfContent .= '<br><span style="color:#888;font-size:11px;">['.date('Y-m-d H:i', strtotime($h['created_at'])).'] oleh '.htmlspecialchars($h['admin_nama'] ?? 'Admin').'</span>';
                }
                $pdfContent .= '</td>';
                $pdfContent .= '<td>'.htmlspecialchars($h['admin_nama'] ?? '-');
                if (!empty($h['admin_role'])) {
                    $pdfContent .= '<br><span style="color:#888;font-size:11px;">'.str_replace('_',' ',ucfirst($h['admin_role'])).'</span>';
                }
                $pdfContent .= '</td>';
                $pdfContent .= '</tr>';
            }
        }
        $pdfContent .= '</table>';
        $pdfContent .= '<div style="margin-top:18px;text-align:right;font-size:12px;">Dicetak: '.date('d/m/Y H:i').'</div>';
        $pdfContent .= '</body></html>';

        // Gunakan mPDF jika tersedia
        if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
            require_once __DIR__ . '/../vendor/autoload.php';
            $mpdf = new \Mpdf\Mpdf(['format' => 'A4']);
            $mpdf->WriteHTML($pdfContent);
            $mpdf->Output('Laporan_Pengaduan_'.htmlspecialchars($c['id']).'.pdf', 'D');
            exit;
        } else {
            echo '<div style="padding:30px;font-family:monospace;color:#C62828;background:#FFF3E0;">'
                . 'Fitur PDF membutuhkan library <b>mpdf/mpdf</b>.<br>Jalankan perintah:<br>'
                . '<code>composer require mpdf/mpdf</code><br>di folder project Anda.'
                . '</div>';
            echo $pdfContent;
            echo '<script>window.print();</script>';
            exit;
        }
    }
}

// Calculate completion rate
$completionRate = 0;
if ($summary['total_pengaduan'] > 0) {
    $completionRate = round(($summary['selesai'] / $summary['total_pengaduan']) * 100, 1);
}
$notCompleteRate = 100 - $completionRate;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan - Pusat Pelayanan Pengaduan Sosial</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
            background: linear-gradient(135deg, 
            <?php echo $role == 'superadmin' ? '#FBC02D' : 
                ($role == 'admin_kabupaten' ? '#1976D2' : 
                ($role == 'admin_kecamatan' ? '#F57C00' : '#7B1FA2')); ?> 0%, 
            <?php echo $role == 'superadmin' ? '#FFF9C4' : 
                ($role == 'admin_kabupaten' ? '#2196F3' : 
                ($role == 'admin_kecamatan' ? '#FF9800' : '#9C27B0')); ?> 100%);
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
            padding: 25px 30px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .page-header h1 {
            font-size: 1.5rem;
            color: #212121;
            margin: 0;
        }
        
        .page-header p {
            color: #757575;
            font-size: 0.9rem;
            margin: 5px 0 0 0;
        }
        
        .card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 25px;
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
            font-size: 1.1rem;
            color: #212121;
            margin: 0;
        }
        
        .card-body {
            padding: 25px;
        }
        
        .filter-section {
            background: white;
            border-radius: 16px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .filter-form {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: flex-end;
        }
        
        .filter-group {
            flex: 1;
            min-width: 150px;
        }
        
        .filter-group label {
            display: block;
            font-size: 0.85rem;
            font-weight: 600;
            color: #616161;
            margin-bottom: 8px;
        }
        
        .filter-group input,
        .filter-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #E0E0E0;
            border-radius: 10px;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }
        
        .filter-group input:focus,
        .filter-group select:focus {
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
            padding: 12px 20px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 0.9rem;
            cursor: pointer;
            border: none;
            transition: all 0.3s ease;
            text-decoration: none;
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
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background: #F5F5F5;
            color: #424242;
        }
        
        .btn-secondary:hover {
            background: #EEEEEE;
        }
        
        .btn-success {
            background: #FBC02D;
            color: var(--text-primary);
        }
        
        .btn-danger {
            background: #C62828;
            color: white;
        }
        
        .export-buttons {
            display: flex;
            gap: 10px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 25px;
        }
        
        .stat-card {
            background: white;
            border-radius: 14px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            text-align: center;
            border-top: 4px solid;
        }
        
        .stat-card.primary { border-top-color: #1976D2; }
        .stat-card.warning { border-top-color: #F57C00; }
        .stat-card.info { border-top-color: #0288D1; }
        .stat-card.success { border-top-color: #FBC02D; }
        
        .stat-card h3 {
            font-size: 2rem;
            color: #212121;
            margin: 0 0 5px 0;
            font-weight: 700;
        }
        
        .stat-card p {
            font-size: 0.85rem;
            color: #757575;
            margin: 0;
        }
        
        .charts-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 25px;
            margin-bottom: 25px;
        }
        
        .chart-container {
            background: white;
            border-radius: 16px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .chart-container h3 {
            font-size: 1rem;
            color: #212121;
            margin: 0 0 20px 0;
            padding-bottom: 15px;
            border-bottom: 1px solid #E0E0E0;
        }
        
        .chart-wrapper {
            position: relative;
            height: 300px;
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
            font-size: 0.9rem;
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
        
        .data-table tbody tr:last-child td {
            border-bottom: none;
        }
        
        .status-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: capitalize;
        }
        
        .status-badge.diterima { background: #E3F2FD; color: #1565C0; }
        .status-badge.diproses { background: #FFF3E0; color: #E65100; }
        .status-badge.diteruskan { background: #FCE4EC; color: #C2185B; }
        .status-badge.selesai { background: #FFF9C4; color: #FBC02D; }
        
        .table-responsive {
            overflow-x: auto;
        }
        
        .info-text {
            font-size: 0.85rem;
            color: #757575;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #E0E0E0;
        }
        
        @media (max-width: 1024px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .charts-grid {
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
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .filter-form {
                flex-direction: column;
            }
            
            .filter-group {
                width: 100%;
            }
            
            .export-buttons {
                width: 100%;
                justify-content: flex-end;
            }
        }
        
        @media print {
            .sidebar, .filter-section, .export-buttons, .card-header button {
                display: none !important;
            }
            
            .main-content {
                margin-left: 0 !important;
            }
            
            .charts-grid {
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
                    <div class="sidebar-avatar">&#128100;</div>
                    <div class="sidebar-user-info">
                        <h4><?php echo htmlspecialchars($user['nama_lengkap']); ?></h4>
                        <span style="text-transform: capitalize;">
                            <?php echo str_replace('_', ' ', htmlspecialchars($role)); ?>
                        </span>
                    </div>
                </div>
            </div>
            <nav class="sidebar-nav">
                <?php if ($role === 'admin_kecamatan'): ?>
                    <a href="dashboard_kecamatan.php">
                        <span>📊</span> Dashboard
                    </a>
                    <a href="kelola_pengaduan.php">
                        <span>📋</span> Kelola Pengaduan
                    </a>
                    <a href="data_warga.php">
                        <span>👤</span> Data Warga
                    </a>
                    <a href="laporan.php" class="active">
                        <span>📈</span> Laporan
                    </a>
                    <a href="logout.php">
                        <span>🚪</span> Logout
                    </a>
                <?php elseif ($role === 'admin_kabupaten'): ?>
                    <a href="dashboard_kabupaten.php">
                        <span>📊</span> Dashboard
                    </a>
                    <a href="kelola_pengaduan.php">
                        <span>📋</span> Kelola Pengaduan
                    </a>
                    <a href="kelola_admin.php">
                        <span>👥</span> Kelola Admin
                    </a>
                    <a href="data_warga.php">
                        <span>👤</span> Data Warga
                    </a>
                    <a href="laporan.php" class="active">
                        <span>📈</span> Laporan
                    </a>
                    <a href="logout.php">
                        <span>🚪</span> Logout
                    </a>
                <?php elseif ($role === 'admin_desa'): ?>
                    <a href="dashboard_desa.php">
                        <span>📊</span> Dashboard
                    </a>
                    <a href="kelola_pengaduan.php">
                        <span>📋</span> Kelola Pengaduan
                    </a>
                    <a href="data_warga.php">
                        <span>👤</span> Data Warga
                    </a>
                    <a href="laporan.php" class="active">
                        <span>📈</span> Laporan
                    </a>
                    <a href="logout.php">
                        <span>🚪</span> Logout
                    </a>
                <?php elseif ($role === 'superadmin'): ?>
                    <a href="dashboard_superadmin.php">
                        <span>📊</span> Dashboard
                    </a>
                    <a href="kelola_pengaduan.php">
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
                    <a href="laporan.php" class="active">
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
                    <h1>Laporan Pengaduan</h1>
                    <p>Monitoring dan analisis data pengaduan sosial</p>
                </div>
            </div>
            
            <!-- Filter Section -->
            <div class="filter-section">
                <form method="GET" action="" class="filter-form">
                    <div class="filter-group">
                        <label for="start_date">Tanggal Mulai</label>
                        <input type="date" id="start_date" name="start_date" value="<?php echo $filterStartDate; ?>">
                    </div>
                    
                    <div class="filter-group">
                        <label for="end_date">Tanggal Akhir</label>
                        <input type="date" id="end_date" name="end_date" value="<?php echo $filterEndDate; ?>">
                    </div>
                    
                    <div class="filter-group">
                        <label for="status">Status</label>
                        <select id="status" name="status">
                            <option value="">Semua Status</option>
                            <option value="diterima" <?php echo $filterStatus == 'diterima' ? 'selected' : ''; ?>>Diterima</option>
                            <option value="diproses" <?php echo $filterStatus == 'diproses' ? 'selected' : ''; ?>>Diproses</option>
                            <option value="diteruskan" <?php echo $filterStatus == 'diteruskan' ? 'selected' : ''; ?>>Diteruskan</option>
                            <option value="selesai" <?php echo $filterStatus == 'selesai' ? 'selected' : ''; ?>>Selesai</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="kategori">Kategori</label>
                        <select id="kategori" name="kategori">
                            <option value="">Semua Kategori</option>
                            <option value="bantuan_sosial" <?php echo $filterKategori == 'bantuan_sosial' ? 'selected' : ''; ?>>Bantuan Sosial</option>
                            <option value="konseling_rehabilitasi" <?php echo $filterKategori == 'konseling_rehabilitasi' ? 'selected' : ''; ?>>Konseling & Rehab</option>
                            <option value="rujukan_layanan" <?php echo $filterKategori == 'rujukan_layanan' ? 'selected' : ''; ?>>Rujukan Layanan</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        &#128269; Tampilkan
                    </button>
                    
                    <a href="laporan.php" class="btn btn-secondary">
                        &#8634; Reset
                    </a>
                    
                    <div class="export-buttons">
                        <a href="?export=excel&<?php echo http_build_query($_GET); ?>" class="btn btn-success">
                            &#128202; Excel
                        </a>
                        <a href="?export=pdf&<?php echo http_build_query($_GET); ?>" class="btn btn-danger" target="_blank">
                            &#128196; PDF
                        </a>
                    </div>
                </form>
            </div>
            
            <!-- Summary Statistics -->
            <div class="stats-grid">
                <div class="stat-card primary">
                    <h3><?php echo number_format($summary['total_pengaduan']); ?></h3>
                    <p>Total Pengaduan</p>
                </div>
                <div class="stat-card info">
                    <h3><?php echo number_format($summary['belum_diproses']); ?></h3>
                    <p>Belum Diproses</p>
                </div>
                <div class="stat-card warning">
                    <h3><?php echo number_format($summary['dalam_proses'] + $summary['diteruskan']); ?></h3>
                    <p>Dalam Proses</p>
                </div>
                <div class="stat-card success">
                    <h3><?php echo number_format($summary['selesai']); ?></h3>
                    <p>Selesai</p>
                </div>
            </div>
            
            <!-- Charts Section -->
            <div class="charts-grid">
                <div class="chart-container">
                    <h3>Tren Pengaduan</h3>
                    <div class="chart-wrapper">
                        <canvas id="trendChart"></canvas>
                    </div>
                </div>
                
                <div class="chart-container">
                    <h3>Statistik per Status</h3>
                    <div class="chart-wrapper">
                        <canvas id="statusChart"></canvas>
                    </div>
                </div>
                
                <div class="chart-container">
                    <h3>Distribusi per Kategori</h3>
                    <div class="chart-wrapper">
                        <canvas id="categoryChart"></canvas>
                    </div>
                </div>
                
                <div class="chart-container">
                    <h3>Tingkat Penyelesaian</h3>
                    <div class="chart-wrapper">
                        <canvas id="completionChart"></canvas>
                    </div>
                </div>
            </div>
            
            <!-- Data Table -->
            <div class="card">
                <div class="card-header">
                    <h3>Detail Pengaduan</h3>
                    <span style="color: #757575; font-size: 0.9rem;">
                        Menampilkan <?php echo count($complaints); ?> data
                    </span>
                </div>
                <div class="card-body" style="padding: 0;">
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Tanggal</th>
                                    <th>ID</th>
                                    <th>Pemohon</th>
                                    <th>Kategori</th>
                                    <th>Status</th>
                                    <th>Lokasi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($complaints)): ?>
                                    <tr>
                                        <td colspan="7" style="text-align: center; padding: 40px; color: #757575;">
                                            Tidak ada data pengaduan untuk periode yang dipilih
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php $no = 1; ?>
                                    <?php foreach ($complaints as $complaint): ?>
                                        <?php 
                                        $kategoriLabels = array(
                                            'bantuan_sosial' => 'Bantuan Sosial',
                                            'konseling_rehabilitasi' => 'Konseling & Rehab',
                                            'rujukan_layanan' => 'Rujukan Layanan'
                                        );
                                        $lokasi = trim(($complaint['nama_desa'] ?? '') . ', ' . ($complaint['nama_kecamatan'] ?? ''));
                                        ?>
                                        <tr>
                                            <td><?php echo $no++; ?></td>
                                            <td><?php echo date('d/m/Y', strtotime($complaint['tanggal_pengaduan'])); ?></td>
                                            <td><strong>#<?php echo $complaint['id']; ?></strong></td>
                                            <td><?php echo htmlspecialchars($complaint['pemohon_nama']); ?></td>
                                            <td><?php echo $kategoriLabels[$complaint['kategori_pengaduan']] ?? $complaint['kategori_pengaduan']; ?></td>
                                            <td>
                                                <span class="status-badge <?php echo $complaint['status_pengaduan']; ?>">
                                                    <?php echo htmlspecialchars($complaint['status_pengaduan']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo htmlspecialchars($lokasi); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <div class="info-text">
                <strong>Catatan:</strong> Laporan ini menampilkan data pengaduan dari periode 
                <strong><?php echo date('d/m/Y', strtotime($filterStartDate)); ?></strong> 
                hingga 
                <strong><?php echo date('d/m/Y', strtotime($filterEndDate)); ?></strong>.
                Data di-filter berdasarkan role: 
                <strong><?php echo str_replace('_', ' ', ucfirst($role)); ?></strong>.
            </div>
        </main>
    </div>

    <script src="../assets/js/app.js"></script>
    <script>
        // Chart color palette
        var colors = {
            primary: '#1976D2',
            success: '#FBC02D',
            warning: '#F57C00',
            danger: '#C62828',
            info: '#0288D1',
            purple: '#7B1FA2',
            lightBlue: '#64B5F6',
            lightGreen: '#FFECB3',
            lightOrange: '#FFB74D',
            lightPink: '#F48FB1'
        };
        
        // Trend Chart (Line)
        var trendCtx = document.getElementById('trendChart').getContext('2d');
        new Chart(trendCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($trendLabels); ?>,
                datasets: [{
                    label: 'Total Pengaduan',
                    data: <?php echo json_encode($trendTotals); ?>,
                    borderColor: colors.primary,
                    backgroundColor: colors.primary + '20',
                    tension: 0.4,
                    fill: true
                }, {
                    label: 'Selesai',
                    data: <?php echo json_encode($trendSelesai); ?>,
                    borderColor: colors.success,
                    backgroundColor: colors.success + '20',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });
        
        // Status Chart (Doughnut)
        var statusCtx = document.getElementById('statusChart').getContext('2d');
        new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode($statusLabels); ?>,
                datasets: [{
                    data: <?php echo json_encode($statusValues); ?>,
                    backgroundColor: [
                        colors.info,
                        colors.warning,
                        colors.danger,
                        colors.success
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right'
                    }
                }
            }
        });
        
        // Category Chart (Bar)
        var categoryCtx = document.getElementById('categoryChart').getContext('2d');
        new Chart(categoryCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($categoryLabels); ?>,
                datasets: [{
                    label: 'Jumlah',
                    data: <?php echo json_encode($categoryValues); ?>,
                    backgroundColor: [
                        colors.primary,
                        colors.warning,
                        colors.purple
                    ],
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });
        
        // Completion Chart (Pie)
        var completionCtx = document.getElementById('completionChart').getContext('2d');
        var completionRate = <?php echo $completionRate; ?>;
        var notCompleteRate = <?php echo $notCompleteRate; ?>;
        
        new Chart(completionCtx, {
            type: 'pie',
            data: {
                labels: ['Selesai', 'Belum Selesai'],
                datasets: [{
                    data: [completionRate, notCompleteRate],
                    backgroundColor: [
                        colors.success,
                        colors.warning
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right'
                    },
                    title: {
                        display: true,
                        text: 'Tingkat Penyelesaian: ' + completionRate + '%',
                        font: {
                            size: 14
                        }
                    }
                }
            }
        });
        
        // Date validation
        document.querySelector('form').addEventListener('submit', function(e) {
            var startDate = document.getElementById('start_date').value;
            var endDate = document.getElementById('end_date').value;
            
            if (startDate > endDate) {
                e.preventDefault();
                alert('Tanggal mulai tidak boleh lebih besar dari tanggal akhir!');
            }
        });
    </script>
</body>
</html>
