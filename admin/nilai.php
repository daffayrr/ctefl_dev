<?php
session_start();
require_once '../config/database.php';

// Cek Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: " . base_url('index.php'));
    exit;
}

// 1. FILTER DATA
$ujian_id = isset($_GET['ujian_id']) ? $_GET['ujian_id'] : '';
$keyword  = isset($_GET['q']) ? $_GET['q'] : '';

// 2. LOGIC HAPUS / RESET HASIL
if (isset($_GET['hapus'])) {
    $id_sesi = $_GET['hapus'];
    
    // Ambil detail dulu untuk hapus data di tabel 'nilai'
    $cek = mysqli_query($koneksi, "SELECT user_id, ujian_id FROM sesi_peserta WHERE id='$id_sesi'");
    $d = mysqli_fetch_assoc($cek);
    
    if($d) {
        // Hapus Nilai Skor
        mysqli_query($koneksi, "DELETE FROM nilai WHERE id_siswa='".$d['user_id']."' AND ujian_id='".$d['ujian_id']."'");
        // Hapus Sesi Status (Agar bisa ujian ulang jika perlu)
        mysqli_query($koneksi, "DELETE FROM sesi_peserta WHERE id='$id_sesi'");
        // Hapus Log Audio (Opsional, agar audio reset)
        mysqli_query($koneksi, "DELETE FROM log_audio_peserta WHERE user_id='".$d['user_id']."' AND ujian_id='".$d['ujian_id']."'");
        
        $_SESSION['notif'] = ['type' => 'success', 'title' => 'Direset', 'text' => 'Data nilai dan sesi berhasil dihapus.'];
    }
    
    header("Location: nilai.php?ujian_id=$ujian_id");
    exit;
}

// 3. QUERY UTAMA (JOIN TABEL NILAI)
$sql = "SELECT s.id AS id_sesi, s.status_listening, s.status_structure, s.status_reading, s.tgl_mulai,
               u.nama_lengkap, u.nomor_peserta, u.prodi, 
               j.nama_ujian,
               n.skor_listening, n.skor_structure, n.skor_reading, n.skor_total
        FROM sesi_peserta s
        JOIN users u ON s.user_id = u.id
        JOIN ujian j ON s.ujian_id = j.id
        LEFT JOIN nilai n ON s.user_id = n.id_siswa AND s.ujian_id = n.ujian_id
        WHERE 1=1";

if (!empty($ujian_id)) {
    $sql .= " AND s.ujian_id = '$ujian_id'";
}

if (!empty($keyword)) {
    $sql .= " AND (u.nama_lengkap LIKE '%$keyword%' OR u.nomor_peserta LIKE '%$keyword%')";
}

$sql .= " ORDER BY s.tgl_mulai DESC";
$result = mysqli_query($koneksi, $sql);

// Dropdown Filter Ujian
$q_ujian = mysqli_query($koneksi, "SELECT id, nama_ujian FROM ujian ORDER BY id DESC");

include 'layouts/head.php'; 
?>

<?php include 'layouts/sidebar.php'; ?>
<?php include 'layouts/header.php'; ?>

<div class="main-content">

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h4 class="fw-bold mb-1 text-dark">Rekapitulasi Nilai</h4>
            <p class="text-muted small mb-0">Pantau skor TOEFL peserta ujian.</p>
        </div>
        
        <div class="d-flex gap-2">
            <?php if(!empty($ujian_id)): ?>
                <a href="export_excel.php?ujian_id=<?= $ujian_id ?>" target="_blank" class="btn btn-success shadow-sm">
                    <i class="fa-solid fa-file-excel me-2"></i> Export Excel
                </a>
            <?php else: ?>
                <button class="btn btn-secondary shadow-sm" disabled title="Pilih Batch Ujian dulu">
                    <i class="fa-solid fa-file-excel me-2"></i> Export Excel
                </button>
            <?php endif; ?>
            
            <button class="btn btn-secondary shadow-sm" onclick="window.print()">
                <i class="fa-solid fa-print me-2"></i> Print View
            </button>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3">
            <form action="" method="GET">
                <div class="row g-2">
                    <div class="col-md-4">
                        <select name="ujian_id" class="form-select" onchange="this.form.submit()">
                            <option value="">-- Pilih Batch Ujian --</option>
                            <?php while($uj = mysqli_fetch_assoc($q_ujian)): ?>
                                <option value="<?= $uj['id'] ?>" <?= ($ujian_id == $uj['id']) ? 'selected' : '' ?>>
                                    <?= $uj['nama_ujian'] ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <div class="input-group">
                            <span class="input-group-text bg-white"><i class="fa-solid fa-search"></i></span>
                            <input type="text" name="q" class="form-control border-start-0" placeholder="Cari Nama / No Peserta..." value="<?= htmlspecialchars((string)$keyword) ?>">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-secondary w-100">Filter Data</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light text-secondary small text-uppercase">
                        <tr>
                            <th class="ps-4 py-3">Peserta</th>
                            <th>Batch Ujian</th>
                            <th class="text-center">L</th>
                            <th class="text-center">S</th>
                            <th class="text-center">R</th>
                            <th class="text-center">Total</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($result) > 0): ?>
                            <?php while ($row = mysqli_fetch_assoc($result)): 
                                // Ambil Skor
                                $l = $row['skor_listening'] ?? 0;
                                $s = $row['skor_structure'] ?? 0;
                                $r = $row['skor_reading'] ?? 0;
                                $total = $row['skor_total'] ?? 0;

                                // Cek Status Selesai
                                $is_finished = ($row['status_listening']=='selesai' && $row['status_structure']=='selesai' && $row['status_reading']=='selesai');
                            ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-bold text-dark"><?= $row['nama_lengkap'] ?></div>
                                    <div class="small text-muted"><i class="fa-solid fa-id-badge me-1"></i> <?= $row['nomor_peserta'] ?></div>
                                </td>
                                <td>
                                    <div class="small fw-bold"><?= $row['nama_ujian'] ?></div>
                                    <?php if(!$is_finished): ?>
                                        <span class="badge bg-warning text-dark" style="font-size: 0.65rem;">Belum Selesai</span>
                                    <?php else: ?>
                                        <div class="small text-muted" style="font-size: 0.7rem;">
                                            <i class="fa-regular fa-clock me-1"></i> <?= date('d M H:i', strtotime($row['tgl_mulai'])) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                
                                <td class="text-center fw-bold"><?= $l ?></td>
                                <td class="text-center fw-bold"><?= $s ?></td>
                                <td class="text-center fw-bold"><?= $r ?></td>
                                
                                <td class="text-center">
                                    <?php if($is_finished): ?>
                                        <span class="badge bg-primary fs-6"><?= $total ?></span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">-</span>
                                    <?php endif; ?>
                                </td>
                                
                                <td class="text-end pe-4">
                                    <button onclick="konfirmasiHapus('<?= $row['id_sesi'] ?>', '<?= addslashes((string)$row['nama_lengkap']) ?>')" class="btn btn-sm btn-outline-danger" title="Reset/Hapus Nilai">
                                        <i class="fa-solid fa-trash me-1"></i> Reset
                                    </button>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="7" class="text-center py-5 text-muted">Belum ada data nilai. Silakan pilih Batch Ujian.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    function konfirmasiHapus(id, nama) {
        Swal.fire({
            title: 'Hapus Nilai?',
            html: "Data nilai dan sesi ujian <b>" + nama + "</b> akan dihapus permanen.<br>Peserta dapat login untuk ujian ulang.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = `nilai.php?hapus=${id}&ujian_id=<?= $ujian_id ?>`;
            }
        })
    }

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
</div> 
<?php include 'layouts/footer.php'; ?>
</html>