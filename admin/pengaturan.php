<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: " . base_url('index.php'));
    exit;
}

// PROSES SIMPAN
if (isset($_POST['simpan_pengaturan'])) {
    $nama_app = mysqli_real_escape_string($koneksi, $_POST['nama_aplikasi']);
    $nama_ins = mysqli_real_escape_string($koneksi, $_POST['nama_instansi']);
    
    // Logic Upload Logo
    $sql_logo = "";
    if (!empty($_FILES['logo']['name'])) {
        $fileName = $_FILES['logo']['name'];
        $fileTmp  = $_FILES['logo']['tmp_name'];
        $fileExt  = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $allowed  = ['png', 'jpg', 'jpeg'];

        if (in_array($fileExt, $allowed)) {
            $newLogoName = "logo_app." . $fileExt; // Timpa file lama agar storage hemat
            $targetDir   = "../assets/img/";
            
            if(move_uploaded_file($fileTmp, $targetDir . $newLogoName)) {
                $sql_logo = ", logo = '$newLogoName'";
            }
        } else {
            echo "<script>alert('Format logo harus JPG/PNG');</script>";
        }
    }

    $query = "UPDATE pengaturan SET nama_aplikasi='$nama_app', nama_instansi='$nama_ins' $sql_logo WHERE id=1";
    
    if (mysqli_query($koneksi, $query)) {
        $_SESSION['notif'] = ['type' => 'success', 'title' => 'Berhasil', 'text' => 'Pengaturan aplikasi diperbarui.'];
        header("Location: pengaturan.php");
        exit;
    }
}

include 'layouts/head.php'; 
?>

<?php include 'layouts/sidebar.php'; ?>
<?php include 'layouts/header.php'; ?>

<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1 text-dark">Pengaturan Aplikasi</h4>
            <p class="text-muted small mb-0">Ubah identitas aplikasi dan logo instansi.</p>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-4">
                    
                    <form action="" method="POST" enctype="multipart/form-data">
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">Nama Aplikasi</label>
                            <input type="text" name="nama_aplikasi" class="form-control" value="<?= $app_name ?>" required>
                            <div class="form-text">Muncul di halaman Login dan Header Dashboard.</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Nama Instansi</label>
                            <input type="text" name="nama_instansi" class="form-control" value="<?= $app_instansi ?>" required>
                            <div class="form-text">Muncul di footer dan sertifikat.</div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold">Logo Aplikasi</label>
                            <div class="d-flex align-items-center gap-3">
                                <div class="border p-2 rounded bg-light text-center" style="width: 100px;">
                                    <img src="<?= base_url('assets/img/'.$app_logo) ?>" alt="Logo" class="img-fluid" style="max-height: 80px;">
                                </div>
                                <div class="flex-grow-1">
                                    <input type="file" name="logo" class="form-control" accept=".png, .jpg, .jpeg">
                                    <div class="form-text small">Format: PNG/JPG. Rekomendasi ukuran 200x200 px (Transparan).</div>
                                </div>
                            </div>
                        </div>

                        <hr>
                        <div class="d-grid">
                            <button type="submit" name="simpan_pengaturan" class="btn btn-navy fw-bold">
                                <i class="fa-solid fa-save me-2"></i> Simpan Perubahan
                            </button>
                        </div>

                    </form>

                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="alert alert-info border-0 shadow-sm">
                <h5 class="fw-bold"><i class="fa-solid fa-circle-info me-2"></i>Informasi</h5>
                <p class="mb-0 small">Perubahan pada halaman ini akan berdampak langsung pada:</p>
                <ul class="small mb-0 mt-2">
                    <li>Judul pada Halaman Login Siswa & Admin.</li>
                    <li>Logo di Sidebar Admin.</li>
                    <li>Logo di Navbar Siswa.</li>
                    <li>Nama Instansi di Footer dan Sertifikat.</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    <?php if(isset($_SESSION['notif'])): ?>
        Swal.fire({
            icon: '<?= $_SESSION['notif']['type'] ?>',
            title: '<?= $_SESSION['notif']['title'] ?>',
            text: '<?= $_SESSION['notif']['text'] ?>',
            timer: 2000, showConfirmButton: false
        });
        <?php unset($_SESSION['notif']); ?>
    <?php endif; ?>
</script>
</body>
</div> <?php include 'layouts/footer.php'; ?>

</html>