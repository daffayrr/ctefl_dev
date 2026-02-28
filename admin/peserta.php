<?php
// admin/peserta.php
session_start();
require_once '../config/database.php';

// Cek Akses
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit;
}

// QUERY DATA (SEARCHING & LIST)
$keyword = "";
if (isset($_GET['q'])) {
    $keyword = mysqli_real_escape_string($koneksi, $_GET['q']);
    // Urutkan: Sedang Login -> Status Aktif -> Tanggal Buat
    $query_data = mysqli_query($koneksi, "SELECT * FROM users WHERE role='peserta' AND (nama_lengkap LIKE '%$keyword%' OR nomor_peserta LIKE '%$keyword%' OR prodi LIKE '%$keyword%') ORDER BY status_login DESC, is_active ASC, created_at DESC");
} else {
    $query_data = mysqli_query($koneksi, "SELECT * FROM users WHERE role='peserta' ORDER BY status_login DESC, is_active ASC, created_at DESC");
}

include 'layouts/head.php'; 
?>

<?php include 'layouts/sidebar.php'; ?>
<?php include 'layouts/header.php'; ?>

<div class="main-content">
    
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h4 class="fw-bold mb-1 text-dark">Manajemen Peserta</h4>
            <p class="text-muted small mb-0">Kelola akses, blokir, dan data peserta.</p>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-success shadow-sm" data-bs-toggle="modal" data-bs-target="#modalImport">
                <i class="fa-solid fa-file-csv me-2"></i> Import CSV
            </button>
            <button type="button" class="btn btn-navy shadow-sm" data-bs-toggle="modal" data-bs-target="#modalTambah">
                <i class="fa-solid fa-user-plus me-2"></i> Tambah Manual
            </button>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3">
            <form action="" method="GET">
                <div class="row g-2 align-items-center">
                    <div class="col-md-4">
                        <div class="input-group">
                            <span class="input-group-text bg-white text-muted"><i class="fa-solid fa-search"></i></span>
                            <input type="text" name="q" class="form-control border-start-0 ps-0" placeholder="Cari Nama / NIM / Prodi..." value="<?= htmlspecialchars((string)$keyword) ?>">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-secondary w-100">Cari Data</button>
                    </div>
                    <?php if(!empty($keyword)): ?>
                    <div class="col-md-2">
                        <a href="peserta.php" class="btn btn-light w-100 border">Reset</a>
                    </div>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light text-secondary">
                        <tr>
                            <th class="ps-4 py-3" width="5%">No</th>
                            <th width="25%">Nama Peserta</th>
                            <th width="15%">Akun Login</th>
                            <th width="10%" class="text-center">Status Akun</th> <th width="10%" class="text-center">Sesi</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $no = 1;
                        if (mysqli_num_rows($query_data) > 0):
                            while ($row = mysqli_fetch_assoc($query_data)): 
                        ?>
                        <tr class="<?= ($row['is_active'] == '0') ? 'bg-danger bg-opacity-10' : '' ?>">
                            <td class="ps-4 fw-bold text-muted"><?= $no++; ?></td>
                            <td>
                                <div class="fw-bold text-dark"><?= htmlspecialchars((string)$row['nama_lengkap']) ?></div>
                                <div class="small text-muted"><i class="fa-solid fa-id-card me-1"></i> <?= htmlspecialchars((string)$row['nomor_peserta']) ?></div>
                                <div class="small text-muted d-md-none"><?= htmlspecialchars((string)$row['prodi']) ?></div>
                            </td>
                            <td>
                                <div class="small fw-bold text-dark"><?= htmlspecialchars((string)$row['username']) ?></div>
                                <div class="small text-muted" style="font-size: 0.75rem;">Prodi: <?= htmlspecialchars((string)$row['prodi']) ?></div>
                            </td>
                            
                            <td class="text-center">
                                <?php if($row['is_active'] == '1'): ?>
                                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary px-2 rounded-pill">Aktif</span>
                                <?php else: ?>
                                    <span class="badge bg-danger text-white px-2 rounded-pill shadow-sm">
                                        <i class="fa-solid fa-ban me-1"></i> DIBLOKIR
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td class="text-center">
                                <?php if($row['status_login'] == '1'): ?>
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success px-2 rounded-pill blink-animation">
                                        <i class="fa-solid fa-circle fa-2xs me-1"></i> ONLINE
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-secondary bg-opacity-10 text-secondary px-2 rounded-pill">
                                        OFFLINE
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td class="text-end pe-4">
                                <div class="btn-group">
                                    
                                    <?php if($row['is_active'] == '1'): ?>
                                        <button type="button" class="btn btn-sm btn-outline-danger shadow-sm" 
                                                title="Blokir Peserta (Kick & Ban)"
                                                onclick="toggleBlock('<?= $row['id'] ?>', '<?= addslashes((string)$row['nama_lengkap']) ?>', 0)">
                                            <i class="fa-solid fa-ban"></i>
                                        </button>
                                    <?php else: ?>
                                        <button type="button" class="btn btn-sm btn-success text-white shadow-sm" 
                                                title="Buka Blokir (Aktifkan Kembali)"
                                                onclick="toggleBlock('<?= $row['id'] ?>', '<?= addslashes((string)$row['nama_lengkap']) ?>', 1)">
                                            <i class="fa-solid fa-check"></i> Buka Blokir
                                        </button>
                                    <?php endif; ?>

                                    <button type="button" class="btn btn-sm btn-warning text-white" 
                                            title="Reset Audio Log"
                                            onclick="konfirmasiReset('<?= $row['id'] ?>', '<?= addslashes((string)$row['nama_lengkap']) ?>')">
                                        <i class="fa-solid fa-arrows-rotate"></i>
                                    </button>

                                    <button type="button" class="btn btn-sm btn-outline-primary"
                                            onclick="editUser(
                                                '<?= $row['id'] ?>',
                                                '<?= addslashes((string)$row['nama_lengkap']) ?>',
                                                '<?= addslashes((string)$row['nomor_peserta']) ?>',
                                                '<?= addslashes((string)$row['prodi']) ?>',
                                                '<?= addslashes((string)$row['email']) ?>',
                                                '<?= addslashes((string)$row['username']) ?>'
                                            )">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </button>
                                    
                                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="konfirmasiHapus('<?= $row['id'] ?>', '<?= addslashes((string)$row['nama_lengkap']) ?>')">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        
                        <?php endwhile; else: ?>
                        <tr><td colspan="7" class="text-center py-5 text-muted">Data peserta tidak ditemukan.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer bg-white py-3">
            <small class="text-muted">Total Data: <strong><?= mysqli_num_rows($query_data) ?></strong> Peserta</small>
        </div>
    </div>
</div>

<div class="modal fade" id="modalImport" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title fw-bold">Import Data Peserta</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="peserta_aksi.php" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="alert alert-info small border-0">
                        <strong>Format File:</strong> CSV (Comma delimited).
                        <br>Urutan: Username, Password, Nama, No Peserta, Prodi, Email.
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Pilih File CSV</label>
                        <input type="file" class="form-control" name="file_csv" accept=".csv" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" name="import_csv" class="btn btn-success">Upload & Proses</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold">Tambah Peserta Baru</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="peserta_aksi.php">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold small text-muted">DATA PRIBADI</label>
                            <div class="mb-3"><label>Nama Lengkap</label><input type="text" class="form-control" name="nama" required></div>
                            <div class="mb-3"><label>Nomor Peserta</label><input type="text" class="form-control" name="nomor_peserta" required></div>
                            <div class="mb-3"><label>Prodi / Unit</label><input type="text" class="form-control" name="prodi" required></div>
                        </div>
                        <div class="col-md-6 mb-3 border-start">
                            <label class="form-label fw-bold small text-muted">AKUN LOGIN</label>
                            <div class="mb-3"><label>Username</label><input type="text" class="form-control" name="username" required></div>
                            <div class="mb-3"><label>Password</label><input type="text" class="form-control" name="password" required></div>
                            <div class="mb-3"><label>Email (Opsional)</label><input type="email" class="form-control" name="email"></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="submit" name="tambah_manual" class="btn btn-primary fw-bold">Simpan Data</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalEdit" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title fw-bold">Edit Data Peserta</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="peserta_aksi.php">
                <input type="hidden" name="id_user" id="edit_id">
                <div class="modal-body">
                    <div class="mb-2 text-center"><span class="badge bg-dark" id="edit_username_badge">Username</span></div>
                    <div class="mb-3"><label class="form-label fw-bold">Nama Lengkap</label><input type="text" class="form-control" name="nama" id="edit_nama" required></div>
                    <div class="row">
                        <div class="col-6 mb-3"><label class="form-label fw-bold">No. Peserta</label><input type="text" class="form-control" name="nomor_peserta" id="edit_no" required></div>
                        <div class="col-6 mb-3"><label class="form-label fw-bold">Prodi</label><input type="text" class="form-control" name="prodi" id="edit_prodi" required></div>
                    </div>
                    <div class="mb-3"><label class="form-label fw-bold">Email</label><input type="email" class="form-control" name="email" id="edit_email"></div>
                    <hr>
                    <div class="mb-3">
                        <label class="form-label fw-bold text-danger">Reset Password</label>
                        <input type="text" class="form-control border-danger" name="password" placeholder="Kosongkan jika tidak ingin mengubah password">
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="submit" name="edit_peserta" class="btn btn-warning fw-bold">Update Data</button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
    @keyframes blink { 0% { opacity: 1; } 50% { opacity: 0.5; } 100% { opacity: 1; } }
    .blink-animation { animation: blink 2s infinite; }
</style>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // 1. FUNGSI BLOCK / UNBLOCK (UTAMA)
    function toggleBlock(id, nama, status) {
        let title = status == 0 ? 'Blokir Peserta?' : 'Buka Blokir?';
        let text = status == 0 
            ? "Peserta <b>" + nama + "</b> akan dikeluarkan (Logout Paksa) dan tidak bisa login kembali." 
            : "Peserta <b>" + nama + "</b> akan diaktifkan kembali.";
        let confirmBtn = status == 0 ? 'Ya, Blokir!' : 'Ya, Aktifkan!';
        let btnColor = status == 0 ? '#d33' : '#198754';
        let iconType = status == 0 ? 'warning' : 'question';

        Swal.fire({
            title: title,
            html: text,
            icon: iconType,
            showCancelButton: true,
            confirmButtonColor: btnColor,
            cancelButtonColor: '#6c757d',
            confirmButtonText: confirmBtn,
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                // Arahkan ke action toggle_active
                window.location.href = 'peserta_aksi.php?act=toggle_active&id=' + id + '&val=' + status;
            }
        })
    }

    // 2. FUNGSI EDIT
    function editUser(id, nama, no, prodi, email, username) {
        document.getElementById('edit_id').value = id;
        document.getElementById('edit_nama').value = nama;
        document.getElementById('edit_no').value = no;
        document.getElementById('edit_prodi').value = prodi;
        document.getElementById('edit_email').value = email;
        document.getElementById('edit_username_badge').innerText = username;
        new bootstrap.Modal(document.getElementById('modalEdit')).show();
    }

    // 3. FUNGSI RESET AUDIO
    function konfirmasiReset(id, nama) {
        Swal.fire({
            title: 'Reset Log Audio?',
            html: "Anda akan mereset riwayat audio untuk <b>" + nama + "</b>.<br>Siswa bisa memutar audio kembali.",
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#ffc107',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Reset!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = 'reset_status_peserta.php?id=' + id + '&ref=peserta.php';
            }
        })
    }

    // 4. FUNGSI HAPUS
    function konfirmasiHapus(id, nama) {
        Swal.fire({
            title: 'Hapus?', text: "Data " + nama + " akan hilang permanen!", icon: 'error',
            showCancelButton: true, confirmButtonColor: '#d33', confirmButtonText: 'Hapus'
        }).then((res) => { if(res.isConfirmed) window.location.href = 'peserta_aksi.php?hapus=' + id; })
    }

    // 5. TOAST NOTIFIKASI
    <?php if(isset($_SESSION['notif'])): ?>
        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true,
            didOpen: (toast) => {
                toast.addEventListener('mouseenter', Swal.stopTimer)
                toast.addEventListener('mouseleave', Swal.resumeTimer)
            }
        });

        var type = '<?= $_SESSION['notif']['type'] ?>';
        var title = '<?= $_SESSION['notif']['title'] ?>';
        var text = '<?= $_SESSION['notif']['text'] ?>';

        if (type == 'success') {
            Toast.fire({ icon: 'success', title: title });
        } else if (type == 'error') {
            Swal.fire({ icon: 'error', title: title, text: text, confirmButtonColor: '#d33' });
        } else {
            Toast.fire({ icon: type, title: title });
        }

        <?php unset($_SESSION['notif']); ?>
    <?php endif; ?>
</script>

</body>
</div> <?php include 'layouts/footer.php'; ?>
</html>