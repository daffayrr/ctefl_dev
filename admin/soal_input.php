<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: " . base_url('index.php'));
    exit;
}

// -----------------------------------------------------------
// 1. INISIALISASI DATA (Kode Lama + Logika Baru Paket)
// -----------------------------------------------------------
$mode = "Tambah";
$id_soal = "";

// Tangkap ID Paket dari URL (Logika Baru)
$id_paket_url = isset($_GET['id_paket']) ? $_GET['id_paket'] : '';

$data = [
    'id_paket' => $id_paket_url, // Menyimpan ID Paket
    'jenis_soal' => isset($_GET['jenis']) ? $_GET['jenis'] : 'listening',
    'kelompok_soal_id' => '',
    'nomor_urut' => '',
    'instruksi' => '',
    'pertanyaan' => '',
    'opsi_a' => '', 'opsi_b' => '', 'opsi_c' => '', 'opsi_d' => '',
    'kunci_jawaban' => 'A'
];

// Mode Edit: Ambil Data Lama
if (isset($_GET['id'])) {
    $mode = "Edit";
    $id_soal = $_GET['id'];
    $q = mysqli_query($koneksi, "SELECT * FROM soal WHERE id='$id_soal'");
    if (mysqli_num_rows($q) > 0) {
        $data = mysqli_fetch_assoc($q);
        // Pastikan id_paket terisi (jika edit, ambil dari DB)
        if(empty($id_paket_url)) {
            $id_paket_url = $data['id_paket'];
        }
    }
}

// Safety Check: Jika ID Paket hilang, kembalikan ke manajemen paket
if(empty($data['id_paket']) && empty($id_paket_url)) {
    header("Location: paket_soal.php");
    exit;
}
$current_id_paket = !empty($data['id_paket']) ? $data['id_paket'] : $id_paket_url;

// Ambil Nama Paket untuk Judul (Logika Baru - Kosmetik)
$q_pak = mysqli_query($koneksi, "SELECT nama_paket FROM paket_soal WHERE id_paket='$current_id_paket'");
$d_pak = mysqli_fetch_assoc($q_pak);
$nama_paket_display = $d_pak ? $d_pak['nama_paket'] : 'Paket Tidak Dikenal';


// Query untuk Dropdown Bank (Kode Lama)
$jenis_sekarang = $data['jenis_soal'];
if ($jenis_sekarang == 'written') $jenis_sekarang = 'structure'; 

$q_kelompok = mysqli_query($koneksi, "SELECT id, nama_kelompok, jenis_soal FROM kelompok_soal WHERE jenis_soal = '$jenis_sekarang' ORDER BY id DESC");


// -----------------------------------------------------------
// 2. PROSES SIMPAN (Kode Lama + Fix Error + Logika Paket)
// -----------------------------------------------------------
if (isset($_POST['simpan'])) {
    // Logika Baru: Tangkap ID Paket
    $id_paket_save = $_POST['id_paket'];

    $jenis      = $_POST['jenis_soal'];
    $nomor      = $_POST['nomor_urut'];
    
    // FIX ERROR: Cek isset sebelum escape string
    $instruksi_raw = isset($_POST['instruksi']) ? $_POST['instruksi'] : '';
    $instruksi  = mysqli_real_escape_string($koneksi, $instruksi_raw);
    
    // Logic Bank Soal
    if ($jenis == 'reading' || $jenis == 'listening') {
        $kelompok_id = !empty($_POST['kelompok_soal_id']) ? $_POST['kelompok_soal_id'] : "NULL";
    } else {
        $kelompok_id = "NULL"; 
    }

    $tanya  = mysqli_real_escape_string($koneksi, $_POST['pertanyaan']); 
    $oa     = mysqli_real_escape_string($koneksi, $_POST['opsi_a']);
    $ob     = mysqli_real_escape_string($koneksi, $_POST['opsi_b']);
    $oc     = mysqli_real_escape_string($koneksi, $_POST['opsi_c']);
    $od     = mysqli_real_escape_string($koneksi, $_POST['opsi_d']);
    $kunci  = $_POST['kunci_jawaban'];

    // Validasi Sederhana
    if ($jenis == 'reading' && $kelompok_id == "NULL") {
        echo "<script>alert('Error: Soal Reading harus memilih Teks Bacaan dari Bank Soal!'); window.history.back();</script>";
        exit;
    }

    if ($mode == "Tambah") {
        // UPDATE QUERY: Tambahkan id_paket ke dalam INSERT
        $query = "INSERT INTO soal (id_paket, jenis_soal, kelompok_soal_id, nomor_urut, instruksi, pertanyaan, opsi_a, opsi_b, opsi_c, opsi_d, kunci_jawaban) 
                  VALUES ('$id_paket_save', '$jenis', $kelompok_id, '$nomor', '$instruksi', '$tanya', '$oa', '$ob', '$oc', '$od', '$kunci')";
    } else {
        // UPDATE QUERY: Tambahkan id_paket ke dalam UPDATE
        $query = "UPDATE soal SET 
                  id_paket='$id_paket_save', 
                  jenis_soal='$jenis', kelompok_soal_id=$kelompok_id, nomor_urut='$nomor', instruksi='$instruksi',
                  pertanyaan='$tanya', opsi_a='$oa', opsi_b='$ob', opsi_c='$oc', opsi_d='$od', kunci_jawaban='$kunci' 
                  WHERE id='$id_soal'";
    }

    if (mysqli_query($koneksi, $query)) {
        $_SESSION['notif'] = ['type' => 'success', 'title' => 'Berhasil', 'text' => 'Soal tersimpan di '.$nama_paket_display];
        
        // Redirect Cerdas: Kembali ke halaman list soal paket tersebut
        $redirect_jenis = ($jenis == 'written') ? 'structure' : $jenis;
        header("Location: soal.php?id_paket=$id_paket_save&jenis=$redirect_jenis");
        exit;
    } else {
        echo "<script>alert('Error DB: ".mysqli_error($koneksi)."');</script>";
    }
}

include 'layouts/head.php'; 
?>

<link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.css" rel="stylesheet">

<?php include 'layouts/sidebar.php'; ?>
<?php include 'layouts/header.php'; ?>

<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1 text-dark"><?= $mode ?> Soal</h4>
            <p class="text-muted small mb-0">
                Paket: <strong class="text-primary"><?= $nama_paket_display ?></strong> &bull; 
                Section: <strong><?= strtoupper($data['jenis_soal']) ?></strong>
            </p>
        </div>
        <a href="soal.php?id_paket=<?= $current_id_paket ?>&jenis=<?= ($data['jenis_soal']=='written')?'structure':$data['jenis_soal'] ?>" class="btn btn-secondary rounded-pill px-4 shadow-sm">
            <i class="fa-solid fa-arrow-left me-2"></i> Kembali
        </a>
    </div>

    <form method="POST">
        <input type="hidden" name="id_paket" value="<?= $current_id_paket ?>">

        <div class="row">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm rounded-3 mb-4">
                    <div class="card-header bg-white py-3 fw-bold border-bottom">
                        <i class="fa-solid fa-pen-to-square me-2 text-primary"></i> Konten Soal
                    </div>
                    <div class="card-body p-4">
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Jenis Section</label>
                                <select name="jenis_soal" id="jenis_soal" class="form-select bg-light" 
                                        onchange="window.location.href='soal_input.php?id_paket=<?= $current_id_paket ?>&act=<?= isset($_GET['act'])?$_GET['act']:'' ?>&id=<?= $id_soal ?>&jenis='+this.value">
                                    <option value="listening" <?= ($data['jenis_soal']=='listening')?'selected':'' ?>>Listening</option>
                                    <option value="structure" <?= ($data['jenis_soal']=='structure')?'selected':'' ?>>Structure</option>
                                    <option value="written"   <?= ($data['jenis_soal']=='written')?'selected':'' ?>>Written Expression</option>
                                    <option value="reading"   <?= ($data['jenis_soal']=='reading')?'selected':'' ?>>Reading</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Nomor Urut</label>
                                <input type="number" name="nomor_urut" class="form-control" value="<?= $data['nomor_urut'] ?>" required placeholder="1">
                            </div>
                        </div>

                        <div id="area_bank_soal" class="mb-4 bg-info bg-opacity-10 p-3 rounded border border-info border-opacity-25">
                            <label class="form-label fw-bold text-dark">
                                <i class="fa-solid fa-link me-1"></i> Hubungkan ke Bank (Audio/Teks)
                            </label>
                            <div class="input-group">
                                <select name="kelompok_soal_id" id="kelompok_select" class="form-select">
                                    <option value="">-- Pilih Data Bank --</option>
                                    <?php while($k = mysqli_fetch_assoc($q_kelompok)): ?>
                                        <?php $prefix = ($k['jenis_soal'] == 'reading') ? "[Teks] " : "[Audio] "; ?>
                                        <option value="<?= $k['id'] ?>" <?= ($data['kelompok_soal_id'] == $k['id']) ? 'selected' : '' ?>>
                                            <?= $prefix . substr($k['nama_kelompok'], 0, 80) ?>...
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                                <a href="kelompok_input.php?id_paket=<?= $current_id_paket ?>&jenis=<?= ($data['jenis_soal']=='written')?'structure':$data['jenis_soal'] ?>" class="btn btn-primary" title="Buat Bank Baru">
                                    <i class="fa-solid fa-plus"></i>
                                </a>
                            </div>
                            <div class="form-text text-danger fw-bold" id="text_reading_wajib" style="display:none;">
                                <i class="fa-solid fa-circle-exclamation me-1"></i> Soal Reading wajib memilih teks bacaan.
                            </div>
                            <div class="form-text text-muted" id="text_info_bank">Pilih Audio (Listening) atau Teks Bacaan (Reading) yang menjadi induk soal ini.</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Instruksi Soal <span class="badge bg-light text-secondary border fw-normal">Opsional</span></label>
                            <input type="text" name="instruksi" class="form-control" value="<?= $data['instruksi'] ?>" placeholder="Contoh: Choose the incorrect word">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Pertanyaan / Kalimat Soal</label>
                            
                            <?php if($data['jenis_soal'] == 'written'): ?>
                                <div class="alert alert-warning py-2 small border-0 d-flex align-items-center mb-2">
                                    <i class="fa-solid fa-highlighter me-2"></i>
                                    <div><strong>Mode Written Expression:</strong> Tulis kalimat lengkap, blok kata yang salah, lalu klik <u><b>U</b></u> (Underline).</div>
                                </div>
                            <?php endif; ?>

                            <textarea id="summernote" name="pertanyaan" class="form-control"><?= $data['pertanyaan'] ?></textarea>
                        </div>

                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header bg-white py-3 fw-bold border-bottom">Pilihan Jawaban</div>
                    <div class="card-body p-4">
                        <?php foreach(['a','b','c','d'] as $opt): ?>
                        <div class="mb-3">
                            <label class="form-label fw-bold small text-muted">OPSI <?= strtoupper($opt) ?></label>
                            <input type="text" name="opsi_<?= $opt ?>" class="form-control" value="<?= $data['opsi_'.$opt] ?>" required>
                        </div>
                        <?php endforeach; ?>
                        
                        <hr>
                        <div class="mb-3">
                            <label class="form-label fw-bold text-success">Kunci Jawaban</label>
                            <select name="kunci_jawaban" class="form-select border-success text-success fw-bold">
                                <?php foreach(['A','B','C','D'] as $k): ?>
                                    <option value="<?= $k ?>" <?= ($data['kunci_jawaban']==$k)?'selected':'' ?>><?= $k ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="d-grid mt-4">
                            <button type="submit" name="simpan" class="btn btn-navy btn-lg shadow-sm fw-bold rounded-pill">
                                <i class="fa-solid fa-save me-2"></i> Simpan Soal
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.js"></script>

<script>
    // Konfigurasi Summernote
    $('#summernote').summernote({
        placeholder: 'Tulis pertanyaan di sini...',
        tabsize: 2,
        height: 180,
        toolbar: [
            ['style', ['bold', 'italic', 'underline', 'clear']],
            ['font', ['strikethrough', 'superscript', 'subscript']],
            ['color', ['color']],
            ['para', ['ul', 'ol', 'paragraph']],
            ['table', ['table']], 
            ['view', ['codeview', 'help']]
        ]
    });

    // Logic Show/Hide Bank Soal
    function adjustUI() {
        var jenis = document.getElementById('jenis_soal').value;
        var areaBank = document.getElementById('area_bank_soal');
        var textReading = document.getElementById('text_reading_wajib');
        var selectBank = document.getElementById('kelompok_select');

        if (jenis === 'structure' || jenis === 'written') {
            areaBank.style.display = 'none';
            selectBank.required = false;
        } else {
            areaBank.style.display = 'block';
            if (jenis === 'reading') {
                textReading.style.display = 'block';
            } else {
                textReading.style.display = 'none';
            }
        }
    }

    // Jalankan saat load
    adjustUI();
</script>

</body>
</div> <?php include 'layouts/footer.php'; ?>
</html>