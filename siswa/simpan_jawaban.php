<?php
// siswa/simpan_jawaban.php
session_start();
require_once '../config/database.php';

// 1. Cek Parameter Wajib dari AJAX
if (!isset($_POST['sesi_id']) || !isset($_POST['soal_id']) || !isset($_POST['jawaban'])) {
    // Jangan redirect, cukup matikan script karena ini request background
    exit("Data param tidak lengkap");
}

$sesi_id = mysqli_real_escape_string($koneksi, $_POST['sesi_id']);
$soal_id = mysqli_real_escape_string($koneksi, $_POST['soal_id']);
$jawaban = mysqli_real_escape_string($koneksi, $_POST['jawaban']);

// 2. Keamanan Session
if (!isset($_SESSION['id_user'])) { exit("Session expired"); }

// 3. Cek apakah jawaban sudah ada?
$cek = mysqli_query($koneksi, "SELECT id FROM jawaban_peserta WHERE sesi_id='$sesi_id' AND soal_id='$soal_id'");

if (mysqli_num_rows($cek) > 0) {
    // UPDATE (Jika user mengganti jawaban)
    $q = "UPDATE jawaban_peserta SET jawaban_dipilih='$jawaban', tgl_input=NOW() 
          WHERE sesi_id='$sesi_id' AND soal_id='$soal_id'";
} else {
    // INSERT (Jika baru menjawab)
    $q = "INSERT INTO jawaban_peserta (sesi_id, soal_id, jawaban_dipilih, tgl_input) 
          VALUES ('$sesi_id', '$soal_id', '$jawaban', NOW())";
}

// Eksekusi
if (mysqli_query($koneksi, $q)) {
    echo "OK";
} else {
    echo "Gagal: " . mysqli_error($koneksi);
}
?>