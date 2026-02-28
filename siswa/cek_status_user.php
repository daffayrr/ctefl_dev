<?php
// 1. TAMBAHKAN HEADER ANTI-CACHE (PENTING UNTUK AJAX HEARTBEAT)
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

session_start();
require_once '../config/database.php';

// 2. CEK SESSION BROWSER
// Jika session hilang (misal di-clear dari browser), langsung suruh logout
if (!isset($_SESSION['id_user'])) {
    echo "logout"; 
    exit;
}

$id_user = $_SESSION['id_user'];

// 3. CEK DATABASE (STATUS LOGIN & STATUS BLOKIR)
$query = mysqli_query($koneksi, "SELECT status_login, is_active FROM users WHERE id='$id_user'");
$data  = mysqli_fetch_assoc($query);

// Jika user dihapus dari database saat sedang ujian
if (!$data) {
    echo "logout"; 
    exit;
}

// 4. LOGIKA KICK (TENDANG)
// Kick jika: (Status Login jadi '0') ATAU (Akun Diblokir '0')
if ($data['status_login'] == '0' || $data['is_active'] == '0') {
    echo "logout";
} else {
    echo "active";
}
?>