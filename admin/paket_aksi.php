<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit;
}

// 1. TAMBAH PAKET
if (isset($_POST['simpan_paket'])) {
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama_paket']);
    $desc = mysqli_real_escape_string($koneksi, $_POST['deskripsi']);
    
    $q = "INSERT INTO paket_soal (nama_paket, deskripsi, status) VALUES ('$nama', '$desc', 'nonaktif')";
    if (mysqli_query($koneksi, $q)) {
        $_SESSION['notif'] = ['type'=>'success', 'title'=>'Berhasil', 'text'=>'Paket soal berhasil dibuat.'];
    } else {
        $_SESSION['notif'] = ['type'=>'error', 'title'=>'Gagal', 'text'=>'Error DB: '.mysqli_error($koneksi)];
    }
    header("Location: paket_soal.php"); exit;
}

// 2. UPDATE PAKET
if (isset($_POST['update_paket'])) {
    $id = $_POST['id_paket'];
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama_paket']);
    $desc = mysqli_real_escape_string($koneksi, $_POST['deskripsi']);
    
    $q = "UPDATE paket_soal SET nama_paket='$nama', deskripsi='$desc' WHERE id_paket='$id'";
    if (mysqli_query($koneksi, $q)) {
        $_SESSION['notif'] = ['type'=>'success', 'title'=>'Update', 'text'=>'Info paket diperbarui.'];
    }
    header("Location: paket_soal.php"); exit;
}

// 3. TOGGLE STATUS (SLIDER)
if (isset($_GET['toggle_id'])) {
    $id = $_GET['toggle_id'];
    $status_baru = ($_GET['status'] == '1') ? 'aktif' : 'nonaktif';
    
    mysqli_query($koneksi, "UPDATE paket_soal SET status='$status_baru' WHERE id_paket='$id'");
    
    $_SESSION['notif'] = ['type'=>'success', 'title'=>'Status', 'text'=>'Paket sekarang '.$status_baru];
    header("Location: paket_soal.php"); exit;
}

// 4. DUPLIKASI PAKET (PERBAIKAN: HAPUS AUDIO/GAMBAR DARI QUERY)
if (isset($_GET['duplikat'])) {
    $id_asal = $_GET['duplikat'];
    
    // A. Ambil Data Paket Asal
    $q_asal = mysqli_query($koneksi, "SELECT * FROM paket_soal WHERE id_paket='$id_asal'");
    $d_asal = mysqli_fetch_assoc($q_asal);
    
    if ($d_asal) {
        $nama_baru = $d_asal['nama_paket'] . " (Copy)";
        $desc_baru = $d_asal['deskripsi'];
        
        // B. Buat Paket Baru
        mysqli_query($koneksi, "INSERT INTO paket_soal (nama_paket, deskripsi, status) VALUES ('$nama_baru', '$desc_baru', 'nonaktif')");
        $id_baru = mysqli_insert_id($koneksi); // Dapat ID paket baru
        
        // C. Salin Semua Soal
        // Kolom audio & gambar DIHAPUS agar tidak error 'Unknown column'
        $q_copy = "INSERT INTO soal (id_paket, jenis_soal, kelompok_soal_id, nomor_urut, instruksi, pertanyaan, opsi_a, opsi_b, opsi_c, opsi_d, kunci_jawaban)
                   SELECT '$id_baru', jenis_soal, kelompok_soal_id, nomor_urut, instruksi, pertanyaan, opsi_a, opsi_b, opsi_c, opsi_d, kunci_jawaban
                   FROM soal WHERE id_paket='$id_asal'";
                   
        if (mysqli_query($koneksi, $q_copy)) {
            $_SESSION['notif'] = ['type'=>'success', 'title'=>'Duplikasi Sukses', 'text'=>'Paket dan soal berhasil diduplikasi.'];
        } else {
            $_SESSION['notif'] = ['type'=>'error', 'title'=>'Gagal', 'text'=>'Gagal menyalin soal: '.mysqli_error($koneksi)];
        }
    }
    header("Location: paket_soal.php"); exit;
}

// 5. HAPUS PAKET
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    // Cek Ketergantungan Ujian
    $cek = mysqli_query($koneksi, "SELECT id FROM ujian WHERE id_paket='$id'");
    if(mysqli_num_rows($cek) > 0) {
        $_SESSION['notif'] = ['type'=>'error', 'title'=>'Ditolak', 'text'=>'Paket ini sedang dipakai di jadwal ujian.'];
    } else {
        // Hapus Paket
        mysqli_query($koneksi, "DELETE FROM paket_soal WHERE id_paket='$id'");
        // Hapus Soal Terkait
        mysqli_query($koneksi, "DELETE FROM soal WHERE id_paket='$id'");
        
        $_SESSION['notif'] = ['type'=>'success', 'title'=>'Terhapus', 'text'=>'Paket dan soal terkait dihapus.'];
    }
    header("Location: paket_soal.php"); exit;
}
?>