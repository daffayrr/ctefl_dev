<?php
session_start();
require_once '../config/database.php';

// Cek Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    exit("Akses Ditolak");
}

$id_user = isset($_GET['id']) ? mysqli_real_escape_string($koneksi, $_GET['id']) : '';
$redirect = isset($_GET['ref']) ? $_GET['ref'] : 'peserta.php';

if (!empty($id_user)) {
    
    // 1. RESET LOGIN (Paksa Logout)
    // Set is_login = 0 dan hapus session_id yang tersimpan di database
    // Sesuaikan nama tabel 'users' atau 'siswa' dengan database Anda
    $q_login = "UPDATE users SET is_login = '0', session_token = NULL WHERE id = '$id_user'";
    mysqli_query($koneksi, $q_login);

    // 2. RESET AUDIO (Hapus Log Audio)
    // Ini membuat sistem lupa bahwa siswa pernah memutar audio, jadi bisa diputar lagi
    $q_audio = "DELETE FROM log_audio_peserta WHERE user_id = '$id_user'";
    mysqli_query($koneksi, $q_audio);

    // 3. OPTIONAL: RESET WAKTU MULAI (Jika timer server-side macet)
    // Hapus waktu_mulai di sesi_peserta agar timer menghitung ulang dari sisa durasi
    // (Jangan hapus 'status', hanya waktu start-nya saja agar dianggap resume)
    // mysqli_query($koneksi, "UPDATE sesi_peserta SET waktu_mulai_listening = NULL, waktu_mulai_structure = NULL, waktu_mulai_reading = NULL WHERE user_id = '$id_user'");

    $_SESSION['notif'] = [
        'type' => 'success',
        'title' => 'Berhasil Direset',
        'text' => 'Status Login dan Audio peserta telah dibersihkan. Jawaban tetap aman.'
    ];
} else {
    $_SESSION['notif'] = [
        'type' => 'error',
        'title' => 'Gagal',
        'text' => 'ID Peserta tidak ditemukan.'
    ];
}

header("Location: " . $redirect);
exit;
?>