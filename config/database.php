<?php
// config/database.php

$host = "localhost";
$user = "root";
$pass = "abc_123";
$db   = "cbt_toefl"; 

$koneksi = mysqli_connect($host, $user, $pass, $db);

if (!$koneksi) {
    die("Gagal Terhubung: " . mysqli_connect_error());
}

date_default_timezone_set('Asia/Jakarta');

// BASE URL OTOMATIS
$protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http");
$server_host = $_SERVER['HTTP_HOST'];
$app_root_path = dirname(__DIR__); 
$server_root = $_SERVER['DOCUMENT_ROOT'];
$relative_path = str_replace($server_root, '', $app_root_path);
$relative_path = str_replace('\\', '/', $relative_path);
$base_url = $protocol . "://" . $server_host . $relative_path . "/";

function base_url($path = "") {
    global $base_url;
    return $base_url . ltrim($path, '/');
}

// === TAMBAHAN BARU: LOAD PENGATURAN ===
$query_setting = mysqli_query($koneksi, "SELECT * FROM pengaturan WHERE id=1 LIMIT 1");
if(mysqli_num_rows($query_setting) > 0) {
    $app_set = mysqli_fetch_assoc($query_setting);
    
    // Buat Variabel Global
    $app_name = $app_set['nama_aplikasi'];
    $app_instansi = $app_set['nama_instansi'];
    $app_logo = $app_set['logo'];
} else {
    // Fallback jika tabel kosong
    $app_name = "CBT System";
    $app_instansi = "Instansi Default";
    $app_logo = "logo.png";
}
?>