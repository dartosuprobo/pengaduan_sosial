<?php
session_start();
require_once '../config/koneksi.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('login.php');
}

// Redirect based on role
$role = getUserRole();

switch ($role) {
    case 'superadmin':
        redirect('dashboard_superadmin.php');
    case 'admin_kabupaten':
        redirect('dashboard_kabupaten.php');
    case 'admin_kecamatan':
        redirect('dashboard_kecamatan.php');
    case 'admin_desa':
        redirect('dashboard_desa.php');
    case 'pemohon':
        redirect('dashboard_pemohon.php');
    default:
        redirect('login.php');
}
