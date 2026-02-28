<?php
// siswa/set_audio_selesai.php
session_start();
require_once '../config/database.php';

// Cek Sesi
if (!isset($_SESSION['id_user']) || !isset($_SESSION['ujian_id'])) {
    http_response_code(403);
    exit;
}

if (isset($_POST['kelompok_id'])) {
    $id_user = $_SESSION['id_user'];
    $id_ujian = $_SESSION['ujian_id'];
    $id_kelompok = mysqli_real_escape_string($koneksi, $_POST['kelompok_id']);

    // Insert Log (Ignore jika sudah ada agar tidak error duplicate)
    $query = "INSERT IGNORE INTO log_audio_peserta (user_id, ujian_id, kelompok_soal_id) 
              VALUES ('$id_user', '$id_ujian', '$id_kelompok')";
    
    if (mysqli_query($koneksi, $query)) {
        echo "recorded";
    } else {
        echo "error";
    }
}
?>