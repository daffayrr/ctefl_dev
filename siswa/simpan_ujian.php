<?php
// siswa/simpan_ujian.php
session_start();
require_once '../config/database.php';

// 1. Validasi Akses
if (!isset($_SESSION['id_user']) || !isset($_SESSION['ujian_id'])) {
    header("Location: dashboard.php");
    exit;
}

$id_siswa = $_SESSION['id_user'];
$id_ujian = $_SESSION['ujian_id'];
$modul    = $_POST['modul'] ?? '';

// Validasi Input Modul
if (!in_array($modul, ['listening', 'structure', 'reading'])) {
    header("Location: dashboard.php");
    exit;
}

// 2. AMBIL JAWABAN DARI DATABASE (Bukan dari $_POST)
// Ini menjamin yang dinilai adalah apa yang tersimpan di server
$benar = 0;

// Ambil Kunci Jawaban
$q_kunci = mysqli_query($koneksi, "SELECT id, kunci_jawaban FROM soal WHERE jenis_soal = '$modul' ORDER BY id ASC");

// Ambil Sesi ID Peserta
$q_sesi = mysqli_query($koneksi, "SELECT id FROM sesi_peserta WHERE user_id='$id_siswa' AND ujian_id='$id_ujian'");
$d_sesi = mysqli_fetch_assoc($q_sesi);
$sesi_id = $d_sesi['id'];

while ($soal = mysqli_fetch_assoc($q_kunci)) {
    $id_soal = $soal['id'];
    $kunci   = strtoupper(trim($soal['kunci_jawaban']));
    
    // Cek jawaban peserta di DB
    $q_jwb = mysqli_query($koneksi, "SELECT jawaban_dipilih FROM jawaban_peserta WHERE sesi_id='$sesi_id' AND soal_id='$id_soal'");
    if(mysqli_num_rows($q_jwb) > 0){
        $j = mysqli_fetch_assoc($q_jwb);
        if (strtoupper(trim($j['jawaban_dipilih'])) == $kunci) {
            $benar++;
        }
    }
}

// 3. FUNGSI KONVERSI SKOR (TOEFL)
function hitung_skor_toefl($tipe, $benar) {
    $skor = 0;
    if ($tipe == 'listening') {
        $skor = round(31 + ($benar / 50 * 37)); // Range 31-68
        if($skor > 68) $skor = 68;
    } 
    elseif ($tipe == 'structure') {
        $skor = round(31 + ($benar / 40 * 37)); // Range 31-68
        if($skor > 68) $skor = 68;
    } 
    elseif ($tipe == 'reading') {
        $skor = round(31 + ($benar / 50 * 36)); // Range 31-67
        if($skor > 67) $skor = 67;
    }
    return $skor;
}

$skor_akhir = hitung_skor_toefl($modul, $benar);

// 4. UPDATE DATABASE
// Set Status Selesai
mysqli_query($koneksi, "UPDATE sesi_peserta SET status_{$modul} = 'selesai' WHERE id='$sesi_id'");

// Pastikan row nilai ada
$cek_nilai = mysqli_query($koneksi, "SELECT id_nilai FROM nilai WHERE id_siswa='$id_siswa' AND ujian_id='$id_ujian'");
if(mysqli_num_rows($cek_nilai) == 0){
    mysqli_query($koneksi, "INSERT INTO nilai (id_siswa, ujian_id) VALUES ('$id_siswa', '$id_ujian')");
}

// Update Nilai Section
$col_benar = "benar_" . $modul;
$col_skor  = "skor_" . $modul;
mysqli_query($koneksi, "UPDATE nilai SET $col_benar='$benar', $col_skor='$skor_akhir', tgl_input=NOW() WHERE id_siswa='$id_siswa' AND ujian_id='$id_ujian'");

// 5. CEK TOTAL SKOR (Jika semua section selesai)
$cek_status = mysqli_query($koneksi, "SELECT * FROM sesi_peserta WHERE id='$sesi_id'");
$ds = mysqli_fetch_assoc($cek_status);

if ($ds['status_listening']=='selesai' && $ds['status_structure']=='selesai' && $ds['status_reading']=='selesai') {
    // Ambil semua skor
    $qn = mysqli_query($koneksi, "SELECT * FROM nilai WHERE id_siswa='$id_siswa' AND ujian_id='$id_ujian'");
    $dn = mysqli_fetch_assoc($qn);
    
    // Rumus Grand Total: ((L + S + R) * 10) / 3
    $grand_total = round((($dn['skor_listening'] + $dn['skor_structure'] + $dn['skor_reading']) * 10) / 3);
    
    mysqli_query($koneksi, "UPDATE nilai SET skor_total='$grand_total' WHERE id_siswa='$id_siswa' AND ujian_id='$id_ujian'");
}

header("Location: dashboard.php?status=saved");
?>