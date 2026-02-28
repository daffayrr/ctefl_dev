<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit;
}

// 1. TANGKAP ID PAKET (Wajib)
if (!isset($_GET['id_paket'])) {
    header("Location: paket_soal.php");
    exit;
}

$id_paket = mysqli_real_escape_string($koneksi, $_GET['id_paket']);
$jenis_aktif = isset($_GET['jenis']) ? $_GET['jenis'] : 'listening';

// Ambil Nama Paket
$q_info = mysqli_query($koneksi, "SELECT nama_paket FROM paket_soal WHERE id_paket='$id_paket'");
$info_paket = mysqli_fetch_assoc($q_info);
$nama_paket = $info_paket ? $info_paket['nama_paket'] : 'Paket Tidak Dikenal';

// --- LOGIC HAPUS ---
if (isset($_GET['hapus'])) {
    $id_soal = $_GET['hapus'];
    // Hapus file gambar jika ada
    $q_img = mysqli_query($koneksi, "SELECT gambar FROM soal WHERE id='$id_soal'");
    $d_img = mysqli_fetch_assoc($q_img);
    if (!empty($d_img['gambar'])) {
        $path = "../assets/img/soal/" . $d_img['gambar'];
        if (file_exists($path)) unlink($path);
    }

    mysqli_query($koneksi, "DELETE FROM soal WHERE id='$id_soal'");
    $_SESSION['notif'] = ['type'=>'success', 'title'=>'Terhapus!', 'text'=>'Soal berhasil dihapus.'];
    header("Location: soal.php?id_paket=$id_paket&jenis=$jenis_aktif"); exit;
}

// --- LOGIC RE-ORDER (AUTO NUMBER) ---
if (isset($_GET['action']) && $_GET['action'] == 'reorder') {
    $q_all = mysqli_query($koneksi, "SELECT id FROM soal WHERE id_paket='$id_paket' AND jenis_soal='$jenis_aktif' ORDER BY nomor_urut ASC, id ASC");
    $no_baru = 1;
    while($r = mysqli_fetch_assoc($q_all)) {
        mysqli_query($koneksi, "UPDATE soal SET nomor_urut='$no_baru' WHERE id='".$r['id']."'");
        $no_baru++;
    }
    $_SESSION['notif'] = ['type'=>'success', 'title'=>'Beres!', 'text'=>'Nomor soal diurutkan ulang.'];
    header("Location: soal.php?id_paket=$id_paket&jenis=$jenis_aktif"); exit;
}

// QUERY SOAL
$query = "SELECT s.*, k.nama_kelompok 
          FROM soal s 
          LEFT JOIN kelompok_soal k ON s.kelompok_soal_id = k.id 
          WHERE s.id_paket='$id_paket' AND s.jenis_soal='$jenis_aktif' 
          ORDER BY s.nomor_urut ASC";
$result = mysqli_query($koneksi, $query);

include 'layouts/head.php'; 
?>

<style>
    /* 1. Paksa Warna Teks Tab agar selalu terlihat */
    .nav-tabs .nav-link {
        color: #6c757d !important;
        font-weight: 500;
        background: transparent !important;
        border: none !important;
        border-bottom: 2px solid transparent !important;
        padding: 12px 25px;
        transition: all 0.2s ease;
    }
    
    .nav-tabs .nav-link:hover {
        color: #0d6efd !important;
        background: rgba(13, 110, 253, 0.05) !important;
    }

    /* 2. Style Tab Aktif (Biru Tegas) */
    .nav-tabs .nav-link.active {
        color: #0d6efd !important;
        background: #ffffff !important;
        border-bottom: 3px solid #0d6efd !important;
        font-weight: bold !important;
    }

    /* 3. Jarak Antara Tab dan Tabel */
    .tab-content-spacer {
        height: 20px;
        background-color: #f4f6f9;
        border-top: 1px solid #dee2e6;
    }

    /* 4. Tabel yang lebih rapi */
    .table-container {
        border-radius: 10px;
        overflow: hidden;
        border: 1px solid #e9ecef;
    }
</style>

<?php include 'layouts/sidebar.php'; ?>
<?php include 'layouts/header.php'; ?>

<div class="main-content">
    
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <a href="paket_soal.php" class="btn btn-sm btn-light border rounded-circle shadow-sm" title="Kembali ke Paket">
                    <i class="fa-solid fa-arrow-left"></i>
                </a>
                <h4 class="fw-bold mb-0 text-dark">Butir Soal</h4>
            </div>
            <p class="text-muted small mb-0 ms-5">
                Paket: <strong class="text-primary"><i class="fa-solid fa-box-archive me-1"></i> <?= $nama_paket ?></strong>
            </p>
        </div>
        
        <div class="d-flex gap-2">
            <a href="kelompok.php?id_paket=<?= $id_paket ?>&jenis=<?= $jenis_aktif ?>" class="btn btn-info text-white shadow-sm fw-bold rounded-pill px-3">
                <i class="fa-solid fa-folder-open me-2"></i> Audio & Wacana
            </a>

            <a href="soal.php?id_paket=<?= $id_paket ?>&jenis=<?= $jenis_aktif ?>&action=reorder" class="btn btn-warning text-dark shadow-sm fw-bold rounded-pill px-3" title="Urutkan Nomor">
                <i class="fa-solid fa-arrow-down-1-9 me-2"></i> Re-Order
            </a>
            
            <a href="soal_import.php?id_paket=<?= $id_paket ?>&jenis=<?= $jenis_aktif ?>" class="btn btn-success text-white shadow-sm fw-bold rounded-pill px-3">
                <i class="fa-solid fa-file-csv me-2"></i> Import CSV
            </a>
            
            <a href="soal_input.php?act=tambah&id_paket=<?= $id_paket ?>&jenis=<?= $jenis_aktif ?>" class="btn btn-navy shadow-sm fw-bold rounded-pill px-4">
                <i class="fa-solid fa-plus me-2"></i> Tambah Soal
            </a>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-top-4 mb-0">
        <div class="card-header bg-white pt-2 px-3 pb-0 border-bottom-0">
            <ul class="nav nav-tabs card-header-tabs m-0">
                <li class="nav-item">
                    <a class="nav-link <?= ($jenis_aktif == 'listening') ? 'active' : '' ?>" 
                       href="soal.php?id_paket=<?= $id_paket ?>&jenis=listening">
                       <i class="fa-solid fa-headphones me-2"></i> Listening
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($jenis_aktif == 'structure') ? 'active' : '' ?>" 
                       href="soal.php?id_paket=<?= $id_paket ?>&jenis=structure">
                       <i class="fa-solid fa-pen-nib me-2"></i> Structure
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($jenis_aktif == 'reading') ? 'active' : '' ?>" 
                       href="soal.php?id_paket=<?= $id_paket ?>&jenis=reading">
                       <i class="fa-solid fa-book-open me-2"></i> Reading
                    </a>
                </li>
            </ul>
        </div>
    </div>

    <div class="tab-content-spacer mb-3"></div>

    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-body p-0 table-container">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light text-secondary small text-uppercase" style="border-bottom: 2px solid #eef2f7;">
                        <tr>
                            <th class="ps-4 py-3" width="5%">No</th>
                            <th width="45%">Konten Soal</th>
                            <th width="10%" class="text-center">Kunci</th>
                            <th width="20%">Media / Induk</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white">
                        <?php if (mysqli_num_rows($result) > 0): ?>
                            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td class="ps-4 fw-bold text-muted fs-5"><?= $row['nomor_urut'] ?></td>
                                <td class="py-3">
                                    <div class="text-dark text-wrap mb-1" style="max-height: 60px; overflow: hidden; line-height: 1.4;">
                                        <?= !empty($row['pertanyaan']) ? strip_tags($row['pertanyaan']) : '<span class="text-muted fst-italic small">(Pertanyaan ada pada Audio/Bacaan)</span>' ?>
                                    </div>
                                    <div class="small text-muted border-start border-3 ps-2">
                                        A. <?= substr(strip_tags((string)$row['opsi_a']), 0, 40) ?>... 
                                    </div>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success rounded-pill px-3 fs-6"><?= $row['kunci_jawaban'] ?></span>
                                </td>
                                <td>
                                    <?php if(!empty($row['nama_kelompok'])): ?>
                                        <span class="badge bg-info text-dark bg-opacity-10 border border-info rounded-pill">
                                            <i class="fa-solid fa-link me-1"></i> <?= substr((string)$row['nama_kelompok'], 0, 15) ?>..
                                        </span>
                                    <?php endif; ?>
                                    
                                    <?php if(!empty($row['gambar'])): ?>
                                        <div class="mt-1">
                                            <span class="badge bg-secondary bg-opacity-10 text-dark border"><i class="fa-regular fa-image me-1"></i>Img</span>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if(empty($row['nama_kelompok']) && empty($row['gambar'])): ?>
                                        <span class="text-muted small">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end pe-4">
                                    <div class="btn-group">
                                        <a href="soal_input.php?act=edit&id=<?= $row['id'] ?>&id_paket=<?= $id_paket ?>&jenis=<?= $jenis_aktif ?>" class="btn btn-sm btn-light border text-primary rounded-circle shadow-sm me-1" title="Edit">
                                            <i class="fa-solid fa-pen"></i>
                                        </a>
                                        <a href="soal.php?hapus=<?= $row['id'] ?>&id_paket=<?= $id_paket ?>&jenis=<?= $jenis_aktif ?>" class="btn btn-sm btn-light border text-danger rounded-circle shadow-sm" onclick="return confirm('Hapus Soal No <?= $row['nomor_urut'] ?>?')" title="Hapus">
                                            <i class="fa-solid fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center py-5">
                                    <div class="text-muted mb-2"><i class="fa-regular fa-folder-open fa-3x"></i></div>
                                    <p class="text-muted mb-0">Belum ada soal di bagian <strong><?= ucfirst($jenis_aktif) ?></strong>.</p>
                                    <a href="soal_input.php?act=tambah&id_paket=<?= $id_paket ?>&jenis=<?= $jenis_aktif ?>" class="btn btn-sm btn-primary mt-2 rounded-pill px-4">
                                        <i class="fa-solid fa-plus me-1"></i> Tambah Sekarang
                                    </a>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    <?php if(isset($_SESSION['notif'])): ?>
        Swal.fire({
            icon: '<?= $_SESSION['notif']['type'] ?>',
            title: '<?= isset($_SESSION['notif']['title']) ? $_SESSION['notif']['title'] : "Info" ?>',
            text: '<?= $_SESSION['notif']['text'] ?>',
            timer: 2000,
            showConfirmButton: false
        });
        <?php unset($_SESSION['notif']); ?>
    <?php endif; ?>
</script>

<?php include 'layouts/footer.php'; ?>
</body>
</html>