<?php
session_start();
require_once '../config/database.php';

// 1. CEK ADMIN
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../index.php"); exit;
}

// 2. TANGKAP ID PAKET
if (!isset($_GET['id_paket'])) {
    header("Location: paket_soal.php"); exit;
}

$id_paket = mysqli_real_escape_string($koneksi, $_GET['id_paket']);
$jenis_aktif = isset($_GET['jenis']) ? $_GET['jenis'] : 'listening';

// Ambil Info Paket
$q_info = mysqli_query($koneksi, "SELECT nama_paket FROM paket_soal WHERE id_paket='$id_paket'");
$d_info = mysqli_fetch_assoc($q_info);
$nama_paket = $d_info['nama_paket'];

// ============================================================
// 3. PROSES IMPORT CSV (TEXT ONLY)
// ============================================================
if (isset($_POST['import'])) {
    
    $file_csv = $_FILES['file_csv']['tmp_name'];
    $ext_csv  = pathinfo($_FILES['file_csv']['name'], PATHINFO_EXTENSION);

    if ($ext_csv != 'csv') {
        echo "<script>alert('Format file harus .CSV!');</script>";
    } else {
        $handle = fopen($file_csv, "r");
        $berhasil = 0;
        $gagal    = 0;
        $baris    = 1;

        // Loop CSV (Parameter default PHP 8.x ditambahkan agar tidak deprecated)
        while (($data = fgetcsv($handle, 10000, ",", "\"", "\\")) !== FALSE) {
            
            // Skip Header Baris 1
            if ($baris == 1 && (strtolower($data[0]) == 'jenis' || strtolower($data[0]) == 'type')) {
                $baris++; continue;
            }

            // Pastikan jumlah kolom minimal 7 (Jenis s/d Kunci)
            if (count($data) < 7) { $gagal++; continue; }

            // --- MAPPING DATA CSV ---
            // Urutan: Jenis | Soal | A | B | C | D | Kunci
            $jenis      = mysqli_real_escape_string($koneksi, strtolower(trim($data[0])));
            $pertanyaan = mysqli_real_escape_string($koneksi, trim($data[1])); 
            
            $opsi_a     = mysqli_real_escape_string($koneksi, trim($data[2]));
            $opsi_b     = mysqli_real_escape_string($koneksi, trim($data[3]));
            $opsi_c     = mysqli_real_escape_string($koneksi, trim($data[4]));
            $opsi_d     = mysqli_real_escape_string($koneksi, trim($data[5]));
            $kunci      = mysqli_real_escape_string($koneksi, strtoupper(trim($data[6])));
            
            // Validasi Jenis (Jika typo, masukkan ke tab yang sedang aktif)
            if (!in_array($jenis, ['listening', 'structure', 'reading', 'written'])) {
                $jenis = $jenis_aktif;
            }

            // Query Insert (Gambar & Kelompok diset NULL/Kosong dulu)
            $sql = "INSERT INTO soal 
                    (id_paket, jenis_soal, kelompok_soal_id, pertanyaan, opsi_a, opsi_b, opsi_c, opsi_d, kunci_jawaban, gambar, nomor_urut) 
                    VALUES 
                    ('$id_paket', '$jenis', NULL, '$pertanyaan', '$opsi_a', '$opsi_b', '$opsi_c', '$opsi_d', '$kunci', '', '$baris')";

            if (mysqli_query($koneksi, $sql)) {
                $berhasil++;
            } else {
                $gagal++;
            }
            $baris++;
        }
        fclose($handle);

        $_SESSION['notif'] = [
            'type' => 'success',
            'title' => 'Import Selesai',
            'text' => "Berhasil: <b>$berhasil</b> soal. Gagal: <b>$gagal</b> soal."
        ];
        
        header("Location: soal.php?id_paket=$id_paket&jenis=$jenis_aktif");
        exit;
    }
}

// ============================================================
// 4. DOWNLOAD TEMPLATE (CLEAN)
// ============================================================
if (isset($_GET['download_template'])) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="template_soal_clean.csv"');
    
    $output = fopen('php://output', 'w');
    
    // Header CSV (Hanya 7 Kolom Utama)
    fputcsv($output, array('Jenis', 'Pertanyaan', 'Opsi A', 'Opsi B', 'Opsi C', 'Opsi D', 'Kunci'), ",", "\"", "\\");
    
    // Contoh Data 1 (Structure HTML)
    fputcsv($output, array('structure', 'I ... to <b>school</b> yesterday.', 'go', 'went', 'gone', 'going', 'B'), ",", "\"", "\\");
    
    // Contoh Data 2 (Written Expression)
    fputcsv($output, array('written', 'The <u>boy</u> (A) are <u>happy</u> (B).', 'boy', 'are', 'happy', 'The', 'B'), ",", "\"", "\\");
    
    fclose($output);
    exit;
}

include 'layouts/head.php'; 
?>

<style>
    .upload-area { border: 2px dashed #dee2e6; padding: 40px; text-align: center; border-radius: 10px; transition: 0.3s; background: #fff; cursor: pointer; }
    .upload-area:hover { border-color: #0d6efd; background: #f1f7ff; }
    .upload-icon { font-size: 3rem; color: #6c757d; margin-bottom: 15px; }
</style>

<?php include 'layouts/sidebar.php'; ?>
<?php include 'layouts/header.php'; ?>

<div class="main-content">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1 text-dark"><i class="fa-solid fa-file-import me-2"></i>Import Soal (Text Only)</h4>
            <p class="text-muted small mb-0">Paket: <strong class="text-primary"><?= $nama_paket ?></strong></p>
        </div>
        <a href="soal.php?id_paket=<?= $id_paket ?>&jenis=<?= $jenis_aktif ?>" class="btn btn-secondary rounded-pill px-4 shadow-sm">
            <i class="fa-solid fa-arrow-left me-2"></i> Kembali
        </a>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0 text-primary"><i class="fa-solid fa-upload me-2"></i>Upload File CSV</h6>
                </div>
                <div class="card-body p-4">
                    <form action="" method="POST" enctype="multipart/form-data">
                        
                        <div class="mb-4">
                            <div class="upload-area" onclick="document.getElementById('file_csv').click()">
                                <i class="fa-solid fa-file-csv upload-icon text-success"></i>
                                <div class="fw-bold fs-5">Klik untuk Pilih CSV</div>
                                <div class="small text-muted mt-1" id="csv_name">Format wajib: .csv (Comma Delimited)</div>
                            </div>
                            <input type="file" name="file_csv" id="file_csv" class="d-none" accept=".csv" required onchange="showName('file_csv', 'csv_name')">
                        </div>

                        <div class="d-flex justify-content-between align-items-center">
                            <a href="?download_template=1&id_paket=<?= $id_paket ?>" class="btn btn-outline-success fw-bold">
                                <i class="fa-solid fa-download me-2"></i> Download Template
                            </a>
                            <button type="submit" name="import" class="btn btn-primary fw-bold px-5 rounded-pill shadow-sm">
                                <i class="fa-solid fa-paper-plane me-2"></i> IMPORT DATA
                            </button>
                        </div>

                    </form>
                </div>
                <div class="card-footer bg-light p-3">
                    <small class="text-muted"><i class="fa-solid fa-circle-info me-1"></i> Kolom wajib: <strong>Jenis, Pertanyaan, Opsi A, Opsi B, Opsi C, Opsi D, Kunci</strong>.</small>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function showName(inputId, labelId) {
    var input = document.getElementById(inputId);
    if(input.files && input.files.length > 0) {
        document.getElementById(labelId).innerText = "File Terpilih: " + input.files[0].name;
        document.getElementById(labelId).className = 'text-success fw-bold mt-1';
    }
}
</script>

<?php include 'layouts/footer.php'; ?>