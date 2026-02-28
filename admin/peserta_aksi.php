<?php
// admin/peserta_aksi.php
session_start();
require_once '../config/database.php';

// Cek Akses
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit;
}

// Helper Flash Message
function setFlash($type, $title, $text) {
    $_SESSION['notif'] = ['type' => $type, 'title' => $title, 'text' => $text];
}

// ------------------------------------------------------------------
// A. PROSES IMPORT CSV
// ------------------------------------------------------------------
if (isset($_POST['import_csv'])) {
    if (!isset($_FILES['file_csv']['name']) || $_FILES['file_csv']['error'] != 0) {
        setFlash('error', 'Gagal Upload', 'Terjadi kesalahan saat mengupload file.');
        header("Location: peserta.php"); exit;
    }

    $fileName = $_FILES['file_csv']['name'];
    $fileTmp  = $_FILES['file_csv']['tmp_name'];
    $fileExt  = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

    if ($fileExt != 'csv') {
        setFlash('error', 'Format Salah', 'Harap upload file berformat .csv (Comma Delimited)');
    } else {
        $handle = fopen($fileTmp, "r");
        $sukses = 0; $gagal = 0; $row = 0;

        while (($data = fgetcsv($handle, 1000, ",", "\"", "\\")) !== FALSE) {
            $row++;
            if ($row == 1) continue; // Skip Header

            $username = mysqli_real_escape_string($koneksi, trim($data[0] ?? ''));
            $password = trim($data[1] ?? '');
            $nama     = mysqli_real_escape_string($koneksi, trim($data[2] ?? ''));
            $no_pst   = mysqli_real_escape_string($koneksi, trim($data[3] ?? ''));
            $prodi    = mysqli_real_escape_string($koneksi, trim($data[4] ?? ''));
            $email    = mysqli_real_escape_string($koneksi, trim($data[5] ?? ''));

            if(empty($username) || empty($password)) { $gagal++; continue; }

            $cek = mysqli_query($koneksi, "SELECT id FROM users WHERE username = '$username'");
            if (mysqli_num_rows($cek) > 0) {
                $gagal++;
            } else {
                $pass_hash = password_hash($password, PASSWORD_DEFAULT);
                // INSERT BARU: Set is_active='1', status_login='0'
                $query = "INSERT INTO users (username, password, nama_lengkap, nomor_peserta, prodi, email, role, status_login, is_active) 
                          VALUES ('$username', '$pass_hash', '$nama', '$no_pst', '$prodi', '$email', 'peserta', '0', '1')";
                if (mysqli_query($koneksi, $query)) $sukses++; else $gagal++;
            }
        }
        fclose($handle);
        setFlash('success', 'Import Selesai', "$sukses data berhasil diimport. $gagal data gagal/duplikat.");
    }
    header("Location: peserta.php"); exit;
}

// ------------------------------------------------------------------
// B. PROSES TAMBAH MANUAL
// ------------------------------------------------------------------
if (isset($_POST['tambah_manual'])) {
    $nama     = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $no_pst   = mysqli_real_escape_string($koneksi, $_POST['nomor_peserta']);
    $prodi    = mysqli_real_escape_string($koneksi, $_POST['prodi']);
    $username = mysqli_real_escape_string($koneksi, $_POST['username']);
    $password = $_POST['password'];
    $email    = mysqli_real_escape_string($koneksi, $_POST['email']);

    $cek = mysqli_query($koneksi, "SELECT id FROM users WHERE username = '$username'");
    if (mysqli_num_rows($cek) > 0) {
        setFlash('warning', 'Gagal', 'Username sudah digunakan peserta lain.');
    } else {
        $pass_hash = password_hash($password, PASSWORD_DEFAULT);
        // INSERT BARU: Set is_active='1', status_login='0'
        $query = "INSERT INTO users (username, password, nama_lengkap, nomor_peserta, prodi, email, role, status_login, is_active) 
                  VALUES ('$username', '$pass_hash', '$nama', '$no_pst', '$prodi', '$email', 'peserta', '0', '1')";
        
        if (mysqli_query($koneksi, $query)) {
            setFlash('success', 'Berhasil', 'Peserta baru ditambahkan.');
        } else {
            setFlash('error', 'Error', mysqli_error($koneksi));
        }
    }
    header("Location: peserta.php"); exit;
}

// ------------------------------------------------------------------
// C. PROSES EDIT DATA
// ------------------------------------------------------------------
if (isset($_POST['edit_peserta'])) {
    $id       = $_POST['id_user'];
    $nama     = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $no_pst   = mysqli_real_escape_string($koneksi, $_POST['nomor_peserta']);
    $prodi    = mysqli_real_escape_string($koneksi, $_POST['prodi']);
    $email    = mysqli_real_escape_string($koneksi, $_POST['email']);
    
    $sql_pass = "";
    if (!empty($_POST['password'])) {
        $pass_hash = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $sql_pass = ", password = '$pass_hash'";
    }

    $query = "UPDATE users SET 
              nama_lengkap='$nama', nomor_peserta='$no_pst', prodi='$prodi', email='$email' $sql_pass 
              WHERE id='$id'";

    if (mysqli_query($koneksi, $query)) {
        setFlash('success', 'Update Berhasil', 'Data peserta telah diperbarui.');
    } else {
        setFlash('error', 'Gagal', mysqli_error($koneksi));
    }
    header("Location: peserta.php"); exit;
}

// ------------------------------------------------------------------
// D. PROSES BLOCK / UNBLOCK (PENGGANTI FORCE LOGOUT)
// ------------------------------------------------------------------
if (isset($_GET['act']) && $_GET['act'] == 'toggle_active') {
    $id_siswa = $_GET['id'];
    $val      = $_GET['val']; // 0 = Blokir, 1 = Aktifkan
    
    if ($val == '0') {
        // JIKA BLOKIR: Set is_active=0 DAN status_login=0 (Agar langsung kick dari ujian)
        $q = mysqli_query($koneksi, "UPDATE users SET is_active='0', status_login='0' WHERE id='$id_siswa'");
        $msg = "Peserta berhasil diblokir dan dikeluarkan paksa.";
    } else {
        // JIKA AKTIFKAN: Set is_active=1 saja
        $q = mysqli_query($koneksi, "UPDATE users SET is_active='1' WHERE id='$id_siswa'");
        $msg = "Akun peserta telah diaktifkan kembali.";
    }
    
    if ($q) {
        setFlash('success', 'Berhasil', $msg);
    } else {
        setFlash('error', 'Gagal', 'Terjadi kesalahan database.');
    }
    
    header("Location: peserta.php"); exit;
}

// ------------------------------------------------------------------
// E. PROSES HAPUS
// ------------------------------------------------------------------
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    // Hapus User
    if (mysqli_query($koneksi, "DELETE FROM users WHERE id='$id'")) {
        // Hapus data sampah (Orphan Data)
        mysqli_query($koneksi, "DELETE FROM sesi_peserta WHERE user_id='$id'");
        mysqli_query($koneksi, "DELETE FROM nilai WHERE id_siswa='$id'");
        mysqli_query($koneksi, "DELETE FROM log_audio_peserta WHERE user_id='$id'");
        
        setFlash('success', 'Terhapus', 'Data peserta dan riwayat ujiannya berhasil dihapus.');
    } else {
        setFlash('error', 'Gagal', 'Gagal menghapus data.');
    }
    header("Location: peserta.php"); exit;
}
?>