<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: " . base_url('index.php'));
    exit;
}

$mode = "Tambah";
$id_kelompok = "";
$data = [
    'nama_kelompok' => '',
    'jenis_soal' => isset($_GET['jenis']) ? $_GET['jenis'] : 'listening',
    'instruksi' => '',
    'audio_file' => '',
    'teks_bacaan' => ''
];

// EDIT MODE
if (isset($_GET['id'])) {
    $mode = "Edit";
    $id_kelompok = $_GET['id'];
    $q = mysqli_query($koneksi, "SELECT * FROM kelompok_soal WHERE id='$id_kelompok'");
    if (mysqli_num_rows($q) > 0) $data = mysqli_fetch_assoc($q);
}

// PROSES SIMPAN
if (isset($_POST['simpan'])) {
    $nama  = mysqli_real_escape_string($koneksi, $_POST['nama_kelompok']);
    $jenis = $_POST['jenis_soal'];
    $inst  = mysqli_real_escape_string($koneksi, $_POST['instruksi']);
    $teks  = addslashes($_POST['teks_bacaan']); 

    // --- LOGIC UPLOAD AUDIO ---
    $sql_audio = "";
    $upload_error = ""; // Variabel penampung error

    // Cek apakah user mengupload file?
    if ($jenis == 'listening' && !empty($_FILES['file_audio']['name'])) {
        $fileName = $_FILES['file_audio']['name'];
        $fileSize = $_FILES['file_audio']['size'];
        $fileTmp  = $_FILES['file_audio']['tmp_name'];
        $fileErr  = $_FILES['file_audio']['error']; // Cek error kode PHP
        
        $fileExt  = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $allowed  = ['mp3', 'wav', 'ogg', 'm4a'];

        // 1. Cek Error Bawaan PHP
        if ($fileErr !== 0) {
            $upload_error = "Error Code $fileErr. (Cek upload_max_filesize di php.ini)";
        } 
        // 2. Cek Ekstensi
        elseif (!in_array($fileExt, $allowed)) {
            $upload_error = "Format file tidak didukung! Hanya MP3, WAV, OGG.";
        }
        // 3. Proses Upload
        else {
            $newFileName = "group_" . time() . "." . $fileExt;
            $targetDir   = "../assets/audio/";

            // Cek folder ada tidak?
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0777, true); // Buat folder otomatis jika tidak ada
            }

            if (move_uploaded_file($fileTmp, $targetDir . $newFileName)) {
                $sql_audio = ", audio_file = '$newFileName'";
                
                // Hapus file lama jika edit
                if ($mode == "Edit" && !empty($data['audio_file'])) {
                    if (file_exists($targetDir . $data['audio_file'])) unlink($targetDir . $data['audio_file']);
                }
            } else {
                $upload_error = "Gagal memindahkan file ke folder assets/audio. Cek permission folder.";
            }
        }
    }

    // JIKA ADA ERROR UPLOAD, HENTIKAN PROSES
    if (!empty($upload_error)) {
        echo "<script>alert('UPLOAD GAGAL: $upload_error'); window.history.back();</script>";
        exit;
    }

    // QUERY DATABASE
    if ($mode == "Tambah") {
        // Jika tambah baru tapi tidak upload audio (untuk listening), set NULL
        $val_audio = (!empty($sql_audio)) ? "'" . $newFileName . "'" : "NULL";
        
        $query = "INSERT INTO kelompok_soal (nama_kelompok, jenis_soal, instruksi, audio_file, teks_bacaan) 
                  VALUES ('$nama', '$jenis', '$inst', $val_audio, '$teks')";
    } else {
        $query = "UPDATE kelompok_soal SET 
                  nama_kelompok='$nama', jenis_soal='$jenis', instruksi='$inst', teks_bacaan='$teks' 
                  $sql_audio 
                  WHERE id='$id_kelompok'";
    }

    if (mysqli_query($koneksi, $query)) {
        $_SESSION['notif'] = ['type' => 'success', 'title' => 'Berhasil', 'text' => 'Data tersimpan.'];
        header("Location: kelompok.php?jenis=$jenis");
        exit;
    } else {
        echo "<script>alert('Database Error: ".mysqli_error($koneksi)."');</script>";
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
            <h4 class="fw-bold mb-1 text-dark"><?= $mode ?> Kelompok</h4>
            <p class="text-muted small mb-0">Form input Audio atau Teks Bacaan.</p>
        </div>
        <a href="kelompok.php?jenis=<?= $data['jenis_soal'] ?>" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-2"></i> Kembali
        </a>
    </div>

    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-body p-4">
            <form action="" method="POST" enctype="multipart/form-data">
                
                <div class="row mb-3">
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Jenis Kelompok</label>
                        <select name="jenis_soal" id="jenis_select" class="form-select bg-light" onchange="toggleInputs()">
                            <option value="listening" <?= ($data['jenis_soal']=='listening')?'selected':'' ?>>Listening (Audio)</option>
                            <option value="reading" <?= ($data['jenis_soal']=='reading')?'selected':'' ?>>Reading (Teks)</option>
                            <option value="structure" <?= ($data['jenis_soal']=='structure')?'selected':'' ?>>Structure (Lainnya)</option>
                        </select>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label fw-bold">Nama Kelompok / Judul</label>
                        <input type="text" name="nama_kelompok" class="form-control" value="<?= $data['nama_kelompok'] ?>" placeholder="Contoh: Part A Conversation 1" required>
                    </div>
                </div>

                <div id="area_listening" class="mb-4 p-4 bg-primary bg-opacity-10 rounded border border-primary border-opacity-25" style="display:none;">
                    <label class="form-label fw-bold text-primary"><i class="fa-solid fa-file-audio me-2"></i>Upload File Audio</label>
                    <input type="file" name="file_audio" class="form-control" accept=".mp3,.wav,.ogg,.m4a">
                    
                    <?php if(!empty($data['audio_file'])): ?>
                        <div class="mt-3 p-2 bg-white rounded border d-flex align-items-center">
                            <i class="fa-solid fa-music me-3 text-primary fa-2x"></i>
                            <div class="flex-grow-1">
                                <div class="small text-muted">File saat ini:</div>
                                <div class="fw-bold text-break"><?= $data['audio_file'] ?></div>
                            </div>
                            <audio controls class="ms-3" style="height: 30px;">
                                <source src="<?= base_url('assets/audio/'.$data['audio_file']) ?>" type="audio/mpeg">
                            </audio>
                        </div>
                    <?php endif; ?>
                    
                    <div class="form-text mt-2 text-danger fw-bold">* Pastikan settingan upload_max_filesize di php.ini sudah > 10MB.</div>
                </div>

                <div id="area_reading" class="mb-4" style="display:none;">
                    <label class="form-label fw-bold text-dark"><i class="fa-solid fa-paragraph me-2"></i>Isi Teks Bacaan</label>
                    <textarea id="summernote" name="teks_bacaan"><?= $data['teks_bacaan'] ?></textarea>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-bold">Instruksi Khusus</label>
                    <textarea name="instruksi" class="form-control" rows="3"><?= $data['instruksi'] ?></textarea>
                </div>

                <hr>
                <div class="d-flex justify-content-end">
                    <button type="submit" name="simpan" class="btn btn-navy px-5 fw-bold shadow-sm">Simpan Data</button>
                </div>

            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.js"></script>

<script>
    $(document).ready(function() {
        $('#summernote').summernote({
            placeholder: 'Tulis atau paste teks bacaan di sini...',
            tabsize: 2,
            height: 400,
            toolbar: [
                ['style', ['style']],
                ['font', ['bold', 'underline', 'clear']],
                ['color', ['color']],
                ['para', ['ul', 'ol', 'paragraph']],
                ['table', ['table']],
                ['insert', ['link', 'picture', 'video']], // Aktifkan tombol gambar
                ['view', ['fullscreen', 'codeview', 'help']]
            ],
            // CALLBACK UNTUK UPLOAD GAMBAR
            callbacks: {
                onImageUpload: function(files) {
                    sendFile(files[0]);
                }
            }
        });

        // FUNGSI AJAX UPLOAD
        function sendFile(file) {
            var data = new FormData();
            data.append("file", file);
            $.ajax({
                data: data,
                type: "POST",
                url: "upload_image.php", // File PHP yang baru kita buat
                cache: false,
                contentType: false,
                processData: false,
                success: function(url) {
                    // Masukkan gambar ke editor
                    $('#summernote').summernote('insertImage', url);
                },
                error: function(data) {
                    console.log(data);
                    alert("Gagal upload gambar. Pastikan folder assets/img/reading/ ada.");
                }
            });
        }

        // Toggle Input (Biarkan kode lama toggleInputs di sini)
        function toggleInputs() {
            var jenis = document.getElementById('jenis_select').value;
            var areaAudio = document.getElementById('area_listening');
            var areaReading = document.getElementById('area_reading');

            if (jenis == 'listening') {
                areaAudio.style.display = 'block';
                areaReading.style.display = 'none';
            } else if (jenis == 'reading') {
                areaAudio.style.display = 'none';
                areaReading.style.display = 'block';
            } else {
                areaAudio.style.display = 'none';
                areaReading.style.display = 'none';
            }
        }
        toggleInputs(); // Run on load
    });
</script>
</body>
</div> <?php include 'layouts/footer.php'; ?>

</html>