<?php
session_start();
require_once '../config/database.php';

// Cek Akses
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: " . base_url('index.php'));
    exit;
}

// ---------------------------------------------------------
// LOGIC CRUD (CREATE, UPDATE, DELETE)
// ---------------------------------------------------------

// 1. TAMBAH DATA
if (isset($_POST['tambah_proktor'])) {
    $nama  = mysqli_real_escape_string($koneksi, $_POST['nama_lengkap']);
    $user  = mysqli_real_escape_string($koneksi, $_POST['username']);
    $email = mysqli_real_escape_string($koneksi, $_POST['email']);
    $pass  = $_POST['password'];

    // Cek Username Ganda
    $cek = mysqli_query($koneksi, "SELECT id FROM users WHERE username = '$user'");
    if (mysqli_num_rows($cek) > 0) {
        echo "<script>alert('Gagal: Username sudah digunakan!'); window.location='proktor.php';</script>";
        exit;
    }

    $pass_hash = password_hash($pass, PASSWORD_DEFAULT);
    $query = "INSERT INTO users (username, password, nama_lengkap, email, role) 
              VALUES ('$user', '$pass_hash', '$nama', '$email', 'admin')";
    
    if (mysqli_query($koneksi, $query)) {
        $_SESSION['notif'] = ['type' => 'success', 'title' => 'Berhasil', 'text' => 'Proktor baru ditambahkan.'];
    } else {
        $_SESSION['notif'] = ['type' => 'error', 'title' => 'Gagal', 'text' => 'Error database.'];
    }
    header("Location: proktor.php");
    exit;
}

// 2. EDIT DATA
if (isset($_POST['edit_proktor'])) {
    $id    = $_POST['id_user'];
    $nama  = mysqli_real_escape_string($koneksi, $_POST['nama_lengkap']);
    $user  = mysqli_real_escape_string($koneksi, $_POST['username']);
    $email = mysqli_real_escape_string($koneksi, $_POST['email']);
    $pass  = $_POST['password'];

    // Cek Username Ganda (Kecuali punya sendiri)
    $cek = mysqli_query($koneksi, "SELECT id FROM users WHERE username = '$user' AND id != '$id'");
    if (mysqli_num_rows($cek) > 0) {
        echo "<script>alert('Gagal: Username sudah digunakan orang lain!'); window.location='proktor.php';</script>";
        exit;
    }

    // Cek Password Diubah atau Tidak
    $sql_pass = "";
    if (!empty($pass)) {
        $pass_hash = password_hash($pass, PASSWORD_DEFAULT);
        $sql_pass = ", password = '$pass_hash'";
    }

    $query = "UPDATE users SET 
              nama_lengkap='$nama', username='$user', email='$email' $sql_pass 
              WHERE id='$id'";
    
    if (mysqli_query($koneksi, $query)) {
        $_SESSION['notif'] = ['type' => 'success', 'title' => 'Berhasil', 'text' => 'Data proktor diperbarui.'];
    }
    header("Location: proktor.php");
    exit;
}

// 3. HAPUS DATA
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    if ($id == $_SESSION['id_user']) {
        $_SESSION['notif'] = ['type' => 'error', 'title' => 'Ditolak', 'text' => 'Anda tidak bisa menghapus akun sendiri!'];
    } else {
        if (mysqli_query($koneksi, "DELETE FROM users WHERE id='$id'")) {
            $_SESSION['notif'] = ['type' => 'success', 'title' => 'Terhapus', 'text' => 'Proktor berhasil dihapus.'];
        }
    }
    header("Location: proktor.php");
    exit;
}

// AMBIL DATA PROKTOR
$query = "SELECT * FROM users WHERE role = 'admin' ORDER BY id ASC";
$result = mysqli_query($koneksi, $query);

include 'layouts/head.php'; 
?>

<?php include 'layouts/sidebar.php'; ?>
<?php include 'layouts/header.php'; ?>

<div class="main-content">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1 text-dark">Kelola Proktor</h4>
            <p class="text-muted small mb-0">Manajemen akun administrator aplikasi.</p>
        </div>
        <button type="button" class="btn btn-navy shadow-sm" data-bs-toggle="modal" data-bs-target="#modalTambah">
            <i class="fa-solid fa-user-plus me-2"></i> Tambah Proktor
        </button>
    </div>

    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light text-secondary">
                        <tr>
                            <th class="ps-4 py-3" width="5%">No</th>
                            <th width="30%">Nama Lengkap</th>
                            <th width="25%">Username</th>
                            <th width="25%">Email</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no=1; if (mysqli_num_rows($result) > 0): ?>
                            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                <tr>
                                    <td class="ps-4 fw-bold text-muted"><?= $no++ ?></td>
                                    <td>
                                        <div class="fw-bold text-dark"><?= $row['nama_lengkap'] ?></div>
                                        <?php if($row['id'] == $_SESSION['id_user']): ?>
                                            <span class="badge bg-success bg-opacity-10 text-success small border border-success" style="font-size: 0.65rem;">Akun Anda</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><code class="text-primary fw-bold"><?= $row['username'] ?></code></td>
                                    <td class="text-muted"><?= !empty($row['email']) ? $row['email'] : '-' ?></td>
                                    <td class="text-end pe-4">
                                        <div class="btn-group">
                                            <button type="button" class="btn btn-sm btn-outline-primary"
                                                onclick="editProktor(
                                                    '<?= $row['id'] ?>',
                                                    '<?= addslashes((string)$row['nama_lengkap']) ?>',
                                                    '<?= addslashes((string)$row['username']) ?>',
                                                    '<?= addslashes((string)$row['email']) ?>'
                                                )">
                                                <i class="fa-solid fa-pen-to-square"></i>
                                            </button>
                                            
                                            <?php if($row['id'] != $_SESSION['id_user']): ?>
                                                <button onclick="konfirmasiHapus('<?= $row['id'] ?>', '<?= $row['username'] ?>')" class="btn btn-sm btn-outline-danger">
                                                    <i class="fa-solid fa-trash"></i>
                                                </button>
                                            <?php else: ?>
                                                <button class="btn btn-sm btn-outline-secondary" disabled><i class="fa-solid fa-trash"></i></button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="5" class="text-center py-5 text-muted">Belum ada data proktor.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-navy text-white" style="background-color: #0d2141;">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-user-plus me-2"></i>Tambah Proktor</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Nama Lengkap</label>
                        <input type="text" name="nama_lengkap" class="form-control" required placeholder="Contoh: Budi Santoso, S.Kom">
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Username</label>
                            <input type="text" name="username" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Email (Opsional)</label>
                        <input type="email" name="email" class="form-control">
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="tambah_proktor" class="btn btn-navy fw-bold">Simpan Data</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalEdit" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-pen-to-square me-2"></i>Edit Proktor</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="id_user" id="edit_id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Nama Lengkap</label>
                        <input type="text" name="nama_lengkap" id="edit_nama" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Username</label>
                        <input type="text" name="username" id="edit_user" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Email</label>
                        <input type="email" name="email" id="edit_email" class="form-control">
                    </div>
                    <hr>
                    <div class="mb-3">
                        <label class="form-label fw-bold text-danger">Reset Password</label>
                        <input type="password" name="password" class="form-control border-danger" placeholder="Kosongkan jika tidak ingin mengubah password">
                        <div class="form-text">Isi kolom ini hanya jika Anda ingin mengganti password user ini.</div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="edit_proktor" class="btn btn-warning fw-bold">Update Data</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // Fungsi Transfer Data ke Modal Edit
    function editProktor(id, nama, user, email) {
        document.getElementById('edit_id').value = id;
        document.getElementById('edit_nama').value = nama;
        document.getElementById('edit_user').value = user;
        document.getElementById('edit_email').value = email;
        
        // Tampilkan Modal
        new bootstrap.Modal(document.getElementById('modalEdit')).show();
    }

    // Konfirmasi Hapus
    function konfirmasiHapus(id, nama) {
        Swal.fire({
            title: 'Hapus Admin?',
            text: "Akun " + nama + " akan dihapus permanen.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, Hapus!'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = `proktor.php?hapus=${id}`;
            }
        })
    }
    
    // Notifikasi PHP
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