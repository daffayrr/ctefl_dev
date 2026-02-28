<?php
// FILE: config/security_login_check.php

// Pastikan session sudah start dan koneksi database ada sebelum file ini di-include
if (isset($_SESSION['id_user'])) {
    $id_user_cek = $_SESSION['id_user'];
    
    // Cek status real-time di database
    $q_cek_status = mysqli_query($koneksi, "SELECT status_login FROM users WHERE id='$id_user_cek'");
    
    // Jika user dihapus saat sedang login, atau query gagal
    if (!$q_cek_status || mysqli_num_rows($q_cek_status) == 0) {
        session_destroy();
        header("Location: ../index.php");
        exit;
    }

    $d_cek = mysqli_fetch_assoc($q_cek_status);
    
    // LOGIKA UTAMA: 
    // Jika di database statusnya '0' (Offline/Kicked), TAPI session browser masih aktif
    if ($d_cek['status_login'] == '0') {
        // Hancurkan session secara paksa
        session_unset();
        session_destroy();
        
        // Lempar keluar dengan pesan
        echo "<script>
            alert('Sesi Anda telah dihentikan oleh Proktor atau akun Anda login di perangkat lain.');
            window.location = '../index.php';
        </script>";
        exit;
    }
}
?>