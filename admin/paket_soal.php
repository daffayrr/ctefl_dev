<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit;
}

$data_paket = mysqli_query($koneksi, "SELECT * FROM paket_soal ORDER BY id_paket DESC");

include 'layouts/head.php'; 
?>

<?php include 'layouts/sidebar.php'; ?>
<?php include 'layouts/header.php'; ?>

<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1 text-dark">Bank Soal (Paket)</h4>
            <p class="text-muted small mb-0">Kelola, duplikasi, dan aktifkan paket soal.</p>
        </div>
        <button class="btn btn-primary shadow-sm px-4 rounded-pill fw-bold" data-bs-toggle="modal" data-bs-target="#modalTambah">
            <i class="fa-solid fa-plus me-2"></i> Buat Paket Baru
        </button>
    </div>

    <div class="row g-4">
        <?php while($row = mysqli_fetch_assoc($data_paket)): 
            $pid = $row['id_paket'];
            
            // HITUNG SOAL PER BAGIAN
            $q_count = mysqli_query($koneksi, "
                SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN jenis_soal='listening' THEN 1 ELSE 0 END) as L,
                    SUM(CASE WHEN jenis_soal='structure' OR jenis_soal='written' THEN 1 ELSE 0 END) as S,
                    SUM(CASE WHEN jenis_soal='reading' THEN 1 ELSE 0 END) as R
                FROM soal WHERE id_paket='$pid'
            ");
            $c = mysqli_fetch_assoc($q_count);
            
            $nama_safe = htmlspecialchars((string)$row['nama_paket']);
            $desc_safe = htmlspecialchars((string)$row['deskripsi']);
            $is_active = ($row['status'] == 'aktif');
        ?>
        <div class="col-md-6 col-xl-4">
            <div class="card h-100 border-0 shadow-sm hover-top transition-base">
                <div class="card-body p-4 d-flex flex-column">
                    
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div class="me-2" style="width: 80%;">
                            <h5 class="fw-bold text-dark mb-1 text-truncate" title="<?= $nama_safe ?>"><?= $nama_safe ?></h5>
                            <span class="badge <?= $is_active ? 'bg-success bg-opacity-10 text-success border-success' : 'bg-light text-secondary border' ?> border">
                                <?= $is_active ? 'PUBLISHED' : 'DRAFT' ?>
                            </span>
                        </div>
                        
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" style="width: 2.5em; height: 1.25em; cursor: pointer;" 
                                   onchange="window.location.href='paket_aksi.php?toggle_id=<?= $pid ?>&status=' + (this.checked ? '1' : '0')"
                                   <?= $is_active ? 'checked' : '' ?> title="Aktifkan/Nonaktifkan">
                        </div>
                    </div>

                    <p class="text-muted small flex-grow-1 mt-2 mb-3" style="line-height: 1.5; min-height: 40px;">
                        <?= empty($desc_safe) ? '<i class="text-light">Tidak ada deskripsi.</i>' : substr($desc_safe, 0, 80).'...' ?>
                    </p>
                    
                    <div class="d-flex justify-content-between mb-3 bg-light p-2 rounded small text-center">
                        <div class="px-2 border-end w-100">
                            <div class="fw-bold text-secondary">List</div>
                            <div class="fw-bold text-dark fs-6"><?= $c['L'] ?></div>
                        </div>
                        <div class="px-2 border-end w-100">
                            <div class="fw-bold text-secondary">Struc</div>
                            <div class="fw-bold text-dark fs-6"><?= $c['S'] ?></div>
                        </div>
                        <div class="px-2 w-100">
                            <div class="fw-bold text-secondary">Read</div>
                            <div class="fw-bold text-dark fs-6"><?= $c['R'] ?></div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                        <div class="btn-group mt-2">
                            <button onclick="editPaket('<?= $pid ?>', '<?= addslashes($nama_safe) ?>', '<?= addslashes($desc_safe) ?>')" class="btn btn-light btn-sm text-secondary border" title="Edit Info">
                                <i class="fa-solid fa-pen"></i>
                            </button>
                            
                            <button onclick="konfirmasiDuplikat('<?= $pid ?>', '<?= addslashes($nama_safe) ?>')" class="btn btn-light btn-sm text-info border" title="Duplikat Paket">
                                <i class="fa-solid fa-copy"></i>
                            </button>
                            
                            <button onclick="konfirmasiHapus('<?= $pid ?>', '<?= addslashes($nama_safe) ?>')" class="btn btn-light btn-sm text-danger border" title="Hapus Paket">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </div>

                        <a href="soal.php?id_paket=<?= $pid ?>" class="btn btn-navy btn-sm rounded-pill px-3 fw-bold mt-2 shadow-sm">
                            Kelola Soal <i class="fa-solid fa-arrow-right ms-1"></i>
                        </a>
                    </div>

                </div>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
</div>

<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold">Buat Paket Baru</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="paket_aksi.php">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="fw-bold">Nama Paket</label>
                        <input type="text" name="nama_paket" class="form-control" required placeholder="Cth: TOEFL Batch 1">
                    </div>
                    <div class="mb-3">
                        <label class="fw-bold">Deskripsi</label>
                        <textarea name="deskripsi" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" name="simpan_paket" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalEdit" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title fw-bold">Edit Info Paket</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="paket_aksi.php">
                <input type="hidden" name="id_paket" id="edit_id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="fw-bold">Nama Paket</label>
                        <input type="text" name="nama_paket" id="edit_nama" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="fw-bold">Deskripsi</label>
                        <textarea name="deskripsi" id="edit_desc" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" name="update_paket" class="btn btn-warning fw-bold">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    // 1. Edit Modal
    function editPaket(id, nama, desc) {
        document.getElementById('edit_id').value = id;
        document.getElementById('edit_nama').value = nama;
        document.getElementById('edit_desc').value = desc;
        new bootstrap.Modal(document.getElementById('modalEdit')).show();
    }

    // 2. Konfirmasi Hapus (SweetAlert)
    function konfirmasiHapus(id, nama) {
        Swal.fire({
            title: 'Hapus Paket?',
            text: "Anda akan menghapus paket \"" + nama + "\" beserta SELURUH SOAL di dalamnya. Data tidak bisa dikembalikan!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = 'paket_aksi.php?hapus=' + id;
            }
        });
    }

    // 3. Konfirmasi Duplikat (SweetAlert)
    function konfirmasiDuplikat(id, nama) {
        Swal.fire({
            title: 'Duplikat Paket?',
            text: "Sistem akan menyalin \"" + nama + "\" menjadi paket baru beserta semua butir soalnya.",
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#0dcaf0', // Info color
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Salin!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = 'paket_aksi.php?duplikat=' + id;
            }
        });
    }

    // 4. Notifikasi
    <?php if(isset($_SESSION['notif'])): ?>
        Swal.fire({
            icon: '<?= $_SESSION['notif']['type'] ?>',
            title: '<?= isset($_SESSION['notif']['title']) ? $_SESSION['notif']['title'] : "Info" ?>',
            text: '<?= $_SESSION['notif']['text'] ?>',
            timer: 2500,
            showConfirmButton: false
        });
        <?php unset($_SESSION['notif']); ?>
    <?php endif; ?>
</script>

<?php include 'layouts/footer.php'; ?>