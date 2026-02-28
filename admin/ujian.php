<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: " . base_url('index.php'));
    exit;
}

// FUNGSI HELPER: SET NOTIFIKASI
function setFlashMessage($type, $title, $text) {
    $_SESSION['notif'] = ['type' => $type, 'title' => $title, 'text' => $text];
}

// ---------------------------------------------------------
// LOGIC CRUD
// ---------------------------------------------------------

// A. TAMBAH DATA
if (isset($_POST['tambah_ujian'])) {
    $nama     = mysqli_real_escape_string($koneksi, $_POST['nama_ujian']);
    $id_paket = $_POST['id_paket'];
    $token    = strtoupper(mysqli_real_escape_string($koneksi, $_POST['token']));
    $mulai    = $_POST['waktu_mulai'];
    $selesai  = $_POST['waktu_selesai'];
    $admin    = $_SESSION['id_user'];
    
    // Ambil Durasi Custom
    $d_lis    = (int)$_POST['durasi_listening'];
    $d_str    = (int)$_POST['durasi_structure'];
    $d_red    = (int)$_POST['durasi_reading'];

    $query = "INSERT INTO ujian (nama_ujian, id_paket, token, waktu_mulai, waktu_selesai, is_active, created_by, durasi_listening, durasi_structure, durasi_reading) 
              VALUES ('$nama', '$id_paket', '$token', '$mulai', '$selesai', 0, '$admin', '$d_lis', '$d_str', '$d_red')";
    
    if (mysqli_query($koneksi, $query)) {
        setFlashMessage('success', 'Berhasil!', 'Jadwal ujian baru ditambahkan.');
    } else {
        setFlashMessage('error', 'Gagal!', 'Error: ' . mysqli_error($koneksi));
    }
    header("Location: ujian.php"); exit;
}

// B. EDIT DATA
if (isset($_POST['edit_ujian'])) {
    $id       = $_POST['id_ujian'];
    $nama     = mysqli_real_escape_string($koneksi, $_POST['nama_ujian']);
    $id_paket = $_POST['id_paket'];
    $mulai    = $_POST['waktu_mulai'];
    $selesai  = $_POST['waktu_selesai'];
    
    $d_lis    = (int)$_POST['durasi_listening'];
    $d_str    = (int)$_POST['durasi_structure'];
    $d_red    = (int)$_POST['durasi_reading'];

    $query = "UPDATE ujian SET 
              nama_ujian='$nama', id_paket='$id_paket', 
              waktu_mulai='$mulai', waktu_selesai='$selesai',
              durasi_listening='$d_lis', durasi_structure='$d_str', durasi_reading='$d_red'
              WHERE id='$id'";
    
    if (mysqli_query($koneksi, $query)) {
        setFlashMessage('success', 'Update Berhasil!', 'Data ujian diperbarui.');
    } else {
        setFlashMessage('error', 'Update Gagal!', 'Error DB.');
    }
    header("Location: ujian.php"); exit;
}

// C. UPDATE TOKEN OTOMATIS (AJAX HANDLER)
if (isset($_POST['ajax_update_token'])) {
    $id_ujian  = $_POST['id'];
    $new_token = $_POST['token'];
    mysqli_query($koneksi, "UPDATE ujian SET token='$new_token' WHERE id='$id_ujian'");
    exit; // Stop execution for AJAX
}

// D. HAPUS & TOGGLE (Sama seperti sebelumnya)
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    mysqli_query($koneksi, "DELETE FROM ujian WHERE id='$id'");
    setFlashMessage('success', 'Terhapus!', 'Data ujian dihapus.');
    header("Location: ujian.php"); exit;
}
if (isset($_GET['toggle'])) {
    $id = $_GET['toggle'];
    $status = ($_GET['status'] == 1) ? 0 : 1;
    mysqli_query($koneksi, "UPDATE ujian SET is_active='$status' WHERE id='$id'");
    header("Location: ujian.php"); exit;
}

// AMBIL DATA
$query_data = mysqli_query($koneksi, "SELECT u.*, p.nama_paket FROM ujian u LEFT JOIN paket_soal p ON u.id_paket = p.id_paket ORDER BY u.waktu_mulai DESC");

// LIST PAKET
$list_paket = [];
$q_p = mysqli_query($koneksi, "SELECT * FROM paket_soal WHERE status='aktif'");
while($p = mysqli_fetch_assoc($q_p)) { $list_paket[] = $p; }

include 'layouts/head.php'; 
?>

<?php include 'layouts/sidebar.php'; ?>
<?php include 'layouts/header.php'; ?>

<div class="main-content">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1 text-dark">Manajemen Ujian</h4>
            <p class="text-muted small mb-0">Token otomatis berubah setiap 10 menit saat halaman ini dibuka.</p>
        </div>
        <button type="button" class="btn btn-navy shadow-sm px-4" data-bs-toggle="modal" data-bs-target="#modalTambah">
            <i class="fa-solid fa-plus me-2"></i> Buat Jadwal
        </button>
    </div>

    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light text-secondary">
                        <tr>
                            <th class="ps-4 py-3">No</th>
                            <th>Nama Ujian & Paket</th>
                            <th>Token (Live)</th>
                            <th>Durasi (L/S/R)</th>
                            <th class="text-center">Status</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $no = 1;
                        if(mysqli_num_rows($query_data) > 0):
                            while($row = mysqli_fetch_assoc($query_data)): 
                        ?>
                        <tr>
                            <td class="ps-4 fw-bold text-muted"><?= $no++; ?></td>
                            <td>
                                <div class="fw-bold text-dark"><?= $row['nama_ujian']; ?></div>
                                <span class="badge bg-info bg-opacity-10 text-dark border border-info px-2">
                                    <i class="fa-solid fa-box-archive me-1"></i> <?= $row['nama_paket'] ?? 'Default' ?>
                                </span>
                                <div class="small text-muted mt-1"><i class="fa-regular fa-clock me-1"></i> <?= date('d M, H:i', strtotime($row['waktu_mulai'])) ?></div>
                            </td>
                            <td>
                                <div class="token-container" data-id="<?= $row['id'] ?>">
                                    <span class="badge bg-dark fs-6 px-3 py-2 token-text" style="letter-spacing: 2px;"><?= $row['token']; ?></span>
                                    <div class="progress mt-1" style="height: 3px; width: 60px;">
                                        <div class="progress-bar bg-warning token-progress" style="width: 100%"></div>
                                    </div>
                                    <small class="text-muted token-timer" style="font-size: 0.65rem;">Refresh in 10m</small>
                                </div>
                            </td>
                            <td>
                                <div class="d-flex gap-1">
                                    <span class="badge bg-light text-secondary border" title="Listening"><?= $row['durasi_listening'] ?>m</span>
                                    <span class="badge bg-light text-secondary border" title="Structure"><?= $row['durasi_structure'] ?>m</span>
                                    <span class="badge bg-light text-secondary border" title="Reading"><?= $row['durasi_reading'] ?>m</span>
                                </div>
                            </td>
                            <td class="text-center">
                                <a href="ujian.php?toggle=<?= $row['id'] ?>&status=<?= $row['is_active'] ?>" 
                                   class="btn btn-sm rounded-pill px-3 fw-bold <?= ($row['is_active'] == 1) ? 'btn-success bg-opacity-75 text-white' : 'btn-secondary bg-opacity-25 text-white' ?>">
                                    <?= ($row['is_active'] == 1) ? 'AKTIF' : 'NONAKTIF' ?>
                                </a>
                            </td>
                            <td class="text-end pe-4">
                                <div class="btn-group">
                                    <button type="button" class="btn btn-sm btn-outline-primary" 
                                            onclick="editUjian(
                                                '<?= $row['id'] ?>', '<?= addslashes($row['nama_ujian']) ?>', '<?= $row['id_paket'] ?>',
                                                '<?= date('Y-m-d\TH:i', strtotime($row['waktu_mulai'])) ?>', '<?= date('Y-m-d\TH:i', strtotime($row['waktu_selesai'])) ?>',
                                                '<?= $row['durasi_listening'] ?>', '<?= $row['durasi_structure'] ?>', '<?= $row['durasi_reading'] ?>'
                                            )">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="konfirmasiHapus('<?= $row['id'] ?>')">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; else: ?>
                        <tr><td colspan="6" class="text-center py-5 text-muted">Belum ada jadwal ujian.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold">Buat Jadwal Baru</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Nama Ujian</label>
                            <input type="text" class="form-control" name="nama_ujian" required placeholder="Contoh: UAS Bahasa Inggris">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Paket Soal</label>
                            <select name="id_paket" class="form-select" required>
                                <option value="">-- Pilih Paket --</option>
                                <?php foreach($list_paket as $pk): echo "<option value='".$pk['id_paket']."'>".$pk['nama_paket']."</option>"; endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Token Awal</label>
                        <div class="input-group">
                            <input type="text" class="form-control fw-bold text-center text-uppercase" name="token" id="token_field" maxlength="5" required>
                            <button class="btn btn-outline-secondary" type="button" onclick="generateTokenUI()">Acak</button>
                        </div>
                        <div class="form-text small">Token akan otomatis berubah setiap 10 menit setelah disimpan.</div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-6"><label class="fw-bold">Mulai</label><input type="datetime-local" class="form-control" name="waktu_mulai" required></div>
                        <div class="col-6"><label class="fw-bold">Selesai</label><input type="datetime-local" class="form-control" name="waktu_selesai" required></div>
                    </div>

                    <hr>
                    <h6 class="fw-bold text-primary mb-3"><i class="fa-regular fa-clock me-2"></i>Durasi Per Section (Menit)</h6>
                    <div class="row">
                        <div class="col-md-4 mb-2">
                            <label class="small text-muted fw-bold">Listening</label>
                            <input type="number" class="form-control" name="durasi_listening" value="35" required>
                        </div>
                        <div class="col-md-4 mb-2">
                            <label class="small text-muted fw-bold">Structure</label>
                            <input type="number" class="form-control" name="durasi_structure" value="25" required>
                        </div>
                        <div class="col-md-4 mb-2">
                            <label class="small text-muted fw-bold">Reading</label>
                            <input type="number" class="form-control" name="durasi_reading" value="55" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer"><button type="submit" name="tambah_ujian" class="btn btn-primary">Simpan</button></div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalEdit" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title fw-bold">Edit Jadwal</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="id_ujian" id="edit_id">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="fw-bold">Nama Ujian</label>
                            <input type="text" class="form-control" name="nama_ujian" id="edit_nama" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="fw-bold">Paket Soal</label>
                            <select name="id_paket" id="edit_id_paket" class="form-select" required>
                                <option value="">-- Pilih Paket --</option>
                                <?php foreach($list_paket as $pk): echo "<option value='".$pk['id_paket']."'>".$pk['nama_paket']."</option>"; endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-6"><label class="fw-bold">Mulai</label><input type="datetime-local" class="form-control" name="waktu_mulai" id="edit_mulai" required></div>
                        <div class="col-6"><label class="fw-bold">Selesai</label><input type="datetime-local" class="form-control" name="waktu_selesai" id="edit_selesai" required></div>
                    </div>

                    <hr>
                    <h6 class="fw-bold text-dark mb-3">Durasi (Menit)</h6>
                    <div class="row">
                        <div class="col-md-4">
                            <label class="small text-muted fw-bold">Listening</label>
                            <input type="number" class="form-control" name="durasi_listening" id="edit_dl" required>
                        </div>
                        <div class="col-md-4">
                            <label class="small text-muted fw-bold">Structure</label>
                            <input type="number" class="form-control" name="durasi_structure" id="edit_ds" required>
                        </div>
                        <div class="col-md-4">
                            <label class="small text-muted fw-bold">Reading</label>
                            <input type="number" class="form-control" name="durasi_reading" id="edit_dr" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer"><button type="submit" name="edit_ujian" class="btn btn-warning">Update</button></div>
            </form>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    // 1. Generate Token Acak
    function generateTokenUI() {
        const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        let res = '';
        for (let i = 0; i < 5; i++) res += chars.charAt(Math.floor(Math.random() * chars.length));
        document.getElementById('token_field').value = res;
    }
    document.addEventListener("DOMContentLoaded", function() { generateTokenUI(); });

    // 2. Edit Modal Filler
    function editUjian(id, nama, paket, mul, sel, dl, ds, dr) {
        $('#edit_id').val(id);
        $('#edit_nama').val(nama);
        $('#edit_id_paket').val(paket);
        $('#edit_mulai').val(mul);
        $('#edit_selesai').val(sel);
        $('#edit_dl').val(dl);
        $('#edit_ds').val(ds);
        $('#edit_dr').val(dr);
        new bootstrap.Modal(document.getElementById('modalEdit')).show();
    }

    // 3. Konfirmasi Hapus
    function konfirmasiHapus(id) {
        Swal.fire({
            title: 'Hapus?', text: "Data ujian akan dihapus permanen.", icon: 'warning',
            showCancelButton: true, confirmButtonColor: '#d33', confirmButtonText: 'Ya, Hapus!'
        }).then((result) => { if (result.isConfirmed) window.location.href = 'ujian.php?hapus=' + id; })
    }

    // 4. LOGIKA TOKEN BERUBAH TIAP 10 MENIT (AJAX)
    // Script ini berjalan setiap detik untuk update countdown, dan setiap 10 menit (600 detik) ganti token
    let tokenSeconds = 600; // 10 Menit
    
    function updateTokens() {
        tokenSeconds--;
        
        // Update visual progress bar
        let percent = (tokenSeconds / 600) * 100;
        $('.token-progress').css('width', percent + '%');
        
        // Update Text Timer
        let m = Math.floor(tokenSeconds / 60);
        let s = tokenSeconds % 60;
        $('.token-timer').text(`Refresh in ${m}m ${s}s`);

        if(tokenSeconds <= 0) {
            tokenSeconds = 600; // Reset Timer
            
            // Loop setiap baris ujian dan update token baru
            $('.token-container').each(function() {
                let idUjian = $(this).data('id');
                const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
                let newToken = '';
                for (let i = 0; i < 5; i++) newToken += chars.charAt(Math.floor(Math.random() * chars.length));
                
                // Update Tampilan
                $(this).find('.token-text').text(newToken);
                
                // Simpan ke Database via AJAX
                $.post('ujian.php', { ajax_update_token: true, id: idUjian, token: newToken });
            });
        }
    }
    
    // Jalankan timer
    setInterval(updateTokens, 1000);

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