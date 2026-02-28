<?php
session_start();
require_once '../config/database.php';

// Cek Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: " . base_url('index.php'));
    exit;
}

// Filter Jenis
$jenis = isset($_GET['jenis']) ? $_GET['jenis'] : 'listening';
$allowed = ['listening', 'structure', 'reading'];
if (!in_array($jenis, $allowed)) $jenis = 'listening';

// LOGIC HAPUS
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    
    // 1. Ambil nama file audio lama untuk dihapus fisik
    $q_cek = mysqli_query($koneksi, "SELECT audio_file FROM kelompok_soal WHERE id='$id'");
    $data_file = mysqli_fetch_assoc($q_cek);
    
    if (!empty($data_file['audio_file'])) {
        $path = "../assets/audio/" . $data_file['audio_file'];
        if (file_exists($path)) unlink($path); // Hapus file dari folder
    }

    // 2. Hapus data database
    // Note: Soal-soal anakannya akan otomatis NULL pada kolom kelompok_soal_id (karena ON DELETE SET NULL)
    if (mysqli_query($koneksi, "DELETE FROM kelompok_soal WHERE id='$id'")) {
        $_SESSION['notif'] = ['type' => 'success', 'title' => 'Terhapus', 'text' => 'Data kelompok berhasil dihapus.'];
    } else {
        $_SESSION['notif'] = ['type' => 'error', 'title' => 'Gagal', 'text' => 'Gagal menghapus data.'];
    }
    header("Location: kelompok.php?jenis=$jenis");
    exit;
}

// QUERY DATA
$query = "SELECT * FROM kelompok_soal WHERE jenis_soal = '$jenis' ORDER BY id DESC";
$result = mysqli_query($koneksi, $query);

include 'layouts/head.php'; 
?>

<?php include 'layouts/sidebar.php'; ?>
<?php include 'layouts/header.php'; ?>

<div class="main-content">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1 text-dark">Bank Audio & Bacaan</h4>
            <p class="text-muted small mb-0">Kelola induk soal (Audio Conversation / Teks Reading).</p>
        </div>
        <div>
            <a href="soal.php?jenis=<?= $jenis ?>" class="btn btn-outline-secondary me-2">
                <i class="fa-solid fa-arrow-left me-2"></i> Kembali ke Soal
            </a>
            <a href="kelompok_input.php?jenis=<?= $jenis ?>" class="btn btn-navy shadow-sm">
                <i class="fa-solid fa-plus me-2"></i> Tambah Baru
            </a>
        </div>
    </div>

    <ul class="nav nav-pills mb-4 bg-white p-2 rounded shadow-sm border">
        <li class="nav-item">
            <a class="nav-link <?= ($jenis == 'listening') ? 'active bg-primary' : 'text-secondary' ?>" href="kelompok.php?jenis=listening"><i class="fa-solid fa-headphones me-2"></i> Audio (Listening)</a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= ($jenis == 'reading') ? 'active bg-primary' : 'text-secondary' ?>" href="kelompok.php?jenis=reading"><i class="fa-solid fa-book-open me-2"></i> Teks (Reading)</a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= ($jenis == 'structure') ? 'active bg-primary' : 'text-secondary' ?>" href="kelompok.php?jenis=structure"><i class="fa-solid fa-layer-group me-2"></i> Lainnya</a>
        </li>
    </ul>

    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light text-secondary">
                        <tr>
                            <th class="ps-4 py-3" width="5%">No</th>
                            <th width="25%">Nama Kelompok / Judul</th>
                            <th width="45%">Konten (Audio / Teks)</th>
                            <th width="15%">Instruksi</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no=1; if (mysqli_num_rows($result) > 0): ?>
                            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                <tr>
                                    <td class="ps-4 fw-bold text-muted valign-top"><?= $no++ ?></td>
                                    <td class="valign-top">
                                        <div class="fw-bold text-dark"><?= $row['nama_kelompok'] ?></div>
                                        <div class="small text-muted">ID: <?= $row['id'] ?></div>
                                    </td>
                                    
                                    <td class="valign-top">
                                        <?php if ($jenis == 'listening' && !empty($row['audio_file'])): ?>
                                            <audio controls class="w-100" style="height: 35px;">
                                                <source src="../assets/audio/<?= $row['audio_file'] ?>" type="audio/mpeg">
                                            </audio>
                                            <div class="small text-muted mt-1"><i class="fa-solid fa-file-audio me-1"></i> <?= $row['audio_file'] ?></div>
                                        
                                        <?php elseif ($jenis == 'reading'): ?>
                                            <div class="p-2 bg-light border rounded small text-muted" style="max-height: 80px; overflow: hidden;">
                                                <?= strip_tags($row['teks_bacaan']) ?>...
                                            </div>
                                        <?php endif; ?>
                                    </td>

                                    <td class="valign-top small text-muted">
                                        <?= !empty($row['instruksi']) ? nl2br(substr($row['instruksi'], 0, 50)).'...' : '-' ?>
                                    </td>

                                    <td class="text-end pe-4 valign-top">
                                        <a href="kelompok_input.php?id=<?= $row['id'] ?>&jenis=<?= $jenis ?>" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-pen"></i></a>
                                        <button onclick="konfirmasiHapus('<?= $row['id'] ?>', '<?= $jenis ?>')" class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="5" class="text-center py-5 text-muted">Belum ada data.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function konfirmasiHapus(id, jenis) {
        Swal.fire({
            title: 'Hapus Kelompok?',
            text: "Jika dihapus, soal-soal di dalamnya akan kehilangan induk (audio/teks)!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, Hapus!'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = `kelompok.php?hapus=${id}&jenis=${jenis}`;
            }
        })
    }
    
    <?php if(isset($_SESSION['notif'])): ?>
        Swal.fire({
            icon: '<?= $_SESSION['notif']['type'] ?>',
            title: '<?= $_SESSION['notif']['title'] ?>',
            text: '<?= $_SESSION['notif']['text'] ?>',
            timer: 2000,
            showConfirmButton: false
        });
        <?php unset($_SESSION['notif']); ?>
    <?php endif; ?>
</script>
</body>
</div> <?php include 'layouts/footer.php'; ?>

</html>