<?php
// config/ajax_wilayah.php
require_once 'koneksi.php';
header('Content-Type: application/json');

if (isset($_GET['kabupaten'])) {
    $id_kabupaten = intval($_GET['kabupaten']);
    $stmt = $pdo->prepare("SELECT id, nama_kecamatan FROM kecamatan WHERE id_kabupaten = ? ORDER BY nama_kecamatan");
    $stmt->execute([$id_kabupaten]);
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($result);
    exit;
}
if (isset($_GET['kecamatan'])) {
    $id_kecamatan = intval($_GET['kecamatan']);
    $stmt = $pdo->prepare("SELECT id, nama_desa FROM desa WHERE id_kecamatan = ? ORDER BY nama_desa");
    $stmt->execute([$id_kecamatan]);
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($result);
    exit;
}
echo json_encode([]);