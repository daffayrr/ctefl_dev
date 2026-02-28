<?php
// siswa/api_autosave.php
session_start();
require_once '../config/database.php';

// Agar script jalan terus di background
ignore_user_abort(true);
set_time_limit(0);

// PENTING: Matikan error display agar tidak merusak format JSON
error_reporting(0); 
ini_set('display_errors', 0);

// Header wajib JSON
header('Content-Type: application/json; charset=utf-8');

$response = array();

try {
    // 1. Cek Koneksi DB
    if (!$koneksi) {
        throw new Exception("Koneksi DB Terputus");
    }

    // 2. Validasi Data
    if (empty($_POST['sesi_id']) || empty($_POST['soal_id']) || !isset($_POST['jawaban'])) {
        throw new Exception("Data tidak lengkap");
    }

    $sesi_id = mysqli_real_escape_string($koneksi, $_POST['sesi_id']);
    $soal_id = mysqli_real_escape_string($koneksi, $_POST['soal_id']);
    $jawaban = mysqli_real_escape_string($koneksi, $_POST['jawaban']);
    
    $id_user = $_SESSION['id_user'] ?? 0;
    $id_ujian = $_SESSION['ujian_id'] ?? 0;

    // 3. QUERY SAKTI (INSERT OR UPDATE)
    // Karena kita sudah buat UNIQUE KEY di Langkah 1, query ini 100% Aman.
    $query = "INSERT INTO jawaban_peserta (sesi_id, soal_id, jawaban_dipilih, tgl_input) 
              VALUES ('$sesi_id', '$soal_id', '$jawaban', NOW())
              ON DUPLICATE KEY UPDATE jawaban_dipilih = VALUES(jawaban_dipilih), tgl_input = NOW()";

    if (mysqli_query($koneksi, $query)) {
        $response['status'] = 'success';
        
        // --- BACKUP KE JSON LOG (OPSIONAL TAPI BAGUS) ---
        if ($id_user && $id_ujian) {
            // Ambil data lama
            $q_json = mysqli_query($koneksi, "SELECT data_json FROM log_tr_json WHERE user_id='$id_user' AND ujian_id='$id_ujian'");
            $row_json = mysqli_fetch_assoc($q_json);
            
            $data_tr = ($row_json && !empty($row_json['data_json'])) ? json_decode($row_json['data_json'], true) : [];
            
            // Update
            $data_tr['ans_'.$soal_id] = $jawaban;
            
            // Simpan
            $json_new = mysqli_real_escape_string($koneksi, json_encode($data_tr));
            $q_log = "INSERT INTO log_tr_json (user_id, ujian_id, data_json, last_update) 
                      VALUES ('$id_user', '$id_ujian', '$json_new', NOW())
                      ON DUPLICATE KEY UPDATE data_json = VALUES(data_json), last_update = NOW()";
            mysqli_query($koneksi, $q_log);
        }
        // ------------------------------------------------
    } else {
        throw new Exception("Gagal simpan ke DB: " . mysqli_error($koneksi));
    }

} catch (Exception $e) {
    $response['status'] = 'error';
    $response['message'] = $e->getMessage();
    // Catat error di server (bukan di browser)
    @file_put_contents("../logs/debug_autosave.txt", date('Y-m-d H:i:s') . " - " . $e->getMessage() . "\n", FILE_APPEND);
}

// Kirim Response JSON Bersih
echo json_encode($response);
exit;
?>