<?php
session_start();
require_once '../config/database.php';

if (isset($_SESSION['id_user']) && isset($_SESSION['ujian_id']) && isset($_POST['section'])) {
    
    $user_id = $_SESSION['id_user'];
    $ujian_id = $_SESSION['ujian_id'];
    $section = $_POST['section']; // 'listening', 'structure', 'reading'
    $sisa    = (int) $_POST['sisa'];

    $col = "waktu_sisa_" . $section;
    
    // Update sisa waktu
    mysqli_query($koneksi, "UPDATE sesi_peserta SET $col = '$sisa' WHERE user_id='$user_id' AND ujian_id='$ujian_id'");
}
?>