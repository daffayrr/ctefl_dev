<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['id_user']) || !isset($_GET['section'])) {
    header("Location: dashboard.php");
    exit;
}

$id_user  = $_SESSION['id_user'];
$id_ujian = $_SESSION['ujian_id'];
$section  = $_GET['section']; // listening, structure, reading

// 1. Update Status Selesai
$col_status = "status_" . $section;
mysqli_query($koneksi, "UPDATE sesi_peserta SET $col_status = 'selesai' WHERE user_id='$id_user' AND ujian_id='$id_ujian'");

// 2. Hitung Nilai Mentah (Jumlah Benar)
// Logic: Join jawaban_peserta dengan soal, cek jika jawaban_dipilih == kunci_jawaban
$q_sesi = mysqli_query($koneksi, "SELECT id FROM sesi_peserta WHERE user_id='$id_user' AND ujian_id='$id_ujian'");
$sesi   = mysqli_fetch_assoc($q_sesi);
$sesi_id = $sesi['id'];

// Tentukan jenis soal untuk filter hitung
$jenis_db = ($section == 'structure') ? "('structure', 'written')" : "('$section')";

$q_hitung = "SELECT COUNT(*) as jumlah_benar 
             FROM jawaban_peserta j
             JOIN soal s ON j.soal_id = s.id
             WHERE j.sesi_id = '$sesi_id' 
             AND s.jenis_soal IN $jenis_db
             AND j.jawaban_dipilih = s.kunci_jawaban";

$res_hitung = mysqli_query($koneksi, $q_hitung);
$row_hitung = mysqli_fetch_assoc($res_hitung);
$jml_benar  = $row_hitung['jumlah_benar'];

// 3. Simpan Nilai Raw ke Database
// Kolom di db: raw_score_l, raw_score_s, raw_score_r
$col_score_map = [
    'listening' => 'raw_score_l',
    'structure' => 'raw_score_s',
    'reading'   => 'raw_score_r'
];
$col_score = $col_score_map[$section];

// Jika bagian terakhir selesai, update tgl_selesai
$update_time = "";
if ($section == 'reading') { // Asumsi reading adalah section terakhir
    $update_time = ", tgl_selesai = NOW()";
}

mysqli_query($koneksi, "UPDATE sesi_peserta SET $col_score = '$jml_benar' $update_time WHERE id='$sesi_id'");

// 4. Kembali ke Dashboard
header("Location: dashboard.php");
exit;
?>