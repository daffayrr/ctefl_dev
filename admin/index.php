<?php
session_start();
require_once '../config/database.php';

// 1. CEK AKSES
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: " . base_url('index.php'));
    exit;
}

// 2. LOGIC: MENGAMBIL DATA STATISTIK

// A. Statistik Umum
$q_peserta = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM users WHERE role='peserta'");
$total_peserta = mysqli_fetch_assoc($q_peserta)['total'];

$q_ujian = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM ujian WHERE is_active=1");
$ujian_aktif = mysqli_fetch_assoc($q_ujian)['total'];

// B. Statistik Bank Soal (Per Section)
function countSoal($koneksi, $jenis) {
    $q = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM soal WHERE jenis_soal='$jenis'");
    $d = mysqli_fetch_assoc($q);
    return $d['total'];
}

$jml_listening = countSoal($koneksi, 'listening');
$jml_structure = countSoal($koneksi, 'structure');
$jml_written   = countSoal($koneksi, 'written');
$jml_reading   = countSoal($koneksi, 'reading');
$total_soal    = $jml_listening + $jml_structure + $jml_written + $jml_reading;

// C. Informasi Server
$server_soft = $_SERVER['SERVER_SOFTWARE'];
$php_version = phpversion();
$db_status   = $koneksi ? 'Connected' : 'Disconnected';
$server_ip   = $_SERVER['SERVER_ADDR'] ?? '127.0.0.1';
$db_version  = mysqli_get_server_info($koneksi);

include 'layouts/head.php'; 
?>

<?php include 'layouts/sidebar.php'; ?>
<?php include 'layouts/header.php'; ?>

<div class="main-content">
    
    <div class="alert alert-primary border-0 shadow-sm d-flex align-items-center mb-4 p-4" style="background-color: #e3f2fd; color: #0d2141; border-radius: 12px;">
        <i class="fa-solid fa-bullhorn fa-2x me-3"></i>
        <div>
            <h5 class="fw-bold mb-1">Selamat Datang, <?= $_SESSION['nama']; ?>!</h5>
            <p class="mb-0 small opacity-75">Sistem siap digunakan. Pantau status server dan ketersediaan bank soal di bawah ini.</p>
        </div>
    </div>

    <div class="row g-4">
        
        <div class="col-lg-8">
            
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <div class="card card-stat p-3 h-100 border-start border-4 border-primary">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="text-muted small fw-bold text-uppercase">Total Peserta</div>
                                <h2 class="fw-bold mb-0 text-dark"><?= $total_peserta ?></h2>
                            </div>
                            <div class="icon-box bg-primary bg-opacity-10 text-primary">
                                <i class="fa-solid fa-users"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card card-stat p-3 h-100 border-start border-4 border-success">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="text-muted small fw-bold text-uppercase">Ujian Aktif</div>
                                <h2 class="fw-bold mb-0 text-dark"><?= $ujian_aktif ?></h2>
                            </div>
                            <div class="icon-box bg-success bg-opacity-10 text-success">
                                <i class="fa-solid fa-toggle-on"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold m-0 text-dark"><i class="fa-solid fa-layer-group me-2 text-warning"></i> Ketersediaan Bank Soal</h6>
                    <span class="badge bg-light text-dark border">Total: <?= $total_soal ?> Butir</span>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6 col-xl-3">
                            <div class="p-3 rounded bg-light border text-center h-100">
                                <i class="fa-solid fa-headphones fa-2x mb-2 text-primary"></i>
                                <h4 class="fw-bold mb-0 text-dark"><?= $jml_listening ?></h4>
                                <small class="text-muted">Listening</small>
                            </div>
                        </div>
                        <div class="col-md-6 col-xl-3">
                            <div class="p-3 rounded bg-light border text-center h-100">
                                <i class="fa-solid fa-cube fa-2x mb-2 text-danger"></i>
                                <h4 class="fw-bold mb-0 text-dark"><?= $jml_structure ?></h4>
                                <small class="text-muted">Structure</small>
                            </div>
                        </div>
                        <div class="col-md-6 col-xl-3">
                            <div class="p-3 rounded bg-light border text-center h-100">
                                <i class="fa-solid fa-pen-nib fa-2x mb-2 text-warning"></i>
                                <h4 class="fw-bold mb-0 text-dark"><?= $jml_written ?></h4>
                                <small class="text-muted">Written Exp.</small>
                            </div>
                        </div>
                        <div class="col-md-6 col-xl-3">
                            <div class="p-3 rounded bg-light border text-center h-100">
                                <i class="fa-solid fa-book-open fa-2x mb-2 text-success"></i>
                                <h4 class="fw-bold mb-0 text-dark"><?= $jml_reading ?></h4>
                                <small class="text-muted">Reading</small>
                            </div>
                        </div>
                    </div>
                    <div class="mt-3 text-center">
                        <a href="soal.php" class="btn btn-sm btn-outline-primary rounded-pill px-4">Kelola Soal <i class="fa-solid fa-arrow-right ms-1"></i></a>
                    </div>
                </div>
            </div>

        </div>

        <div class="col-lg-4">
            
        <div class="card border-0 shadow-sm mb-4 rounded-3">
        <div class="card-header bg-white py-3 border-bottom">
            <h6 class="fw-bold m-0 text-dark"><i class="fa-solid fa-server me-2"></i>Informasi Server</h6>
        </div>
        <div class="card-body">
            <ul class="list-unstyled mb-0 small">
                <li class="d-flex justify-content-between mb-3 border-bottom pb-2">
                    <span class="text-muted">Status Database</span>
                    <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i> <?= $db_status ?></span>
                </li>
                <li class="d-flex justify-content-between mb-3">
                    <span class="text-muted">Waktu Server</span>
                    <span id="server-clock-widget" class="fw-bold text-primary"><?= date('H:i:s') ?> WIB</span>
                </li>

                <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        var widgetTime = new Date("<?= date('Y/m/d H:i:s') ?>").getTime();
                        
                        setInterval(function() {
                            widgetTime += 1000;
                            var date = new Date(widgetTime);
                            var h = date.getHours().toString().padStart(2, '0');
                            var m = date.getMinutes().toString().padStart(2, '0');
                            var s = date.getSeconds().toString().padStart(2, '0');
                            
                            var el = document.getElementById('server-clock-widget');
                            if(el) el.innerText = h + ":" + m + ":" + s + " WIB";
                        }, 1000);
                    });
                </script>
                <li class="d-flex justify-content-between mb-3">
                    <span class="text-muted">PHP Version</span>
                    <span class="fw-bold text-dark"><?= $php_version ?></span>
                </li>
                <li class="d-flex justify-content-between mb-3">
                    <span class="text-muted">MySQL Version</span>
                    <span class="text-dark"><?= $db_version ?></span>
                </li>
                <li class="mb-2">
                    <span class="text-muted d-block mb-1">Web Server Software</span>
                    <code class="text-primary"><?= $server_soft ?></code>
                </li>
            </ul>
        </div>
    </div>

            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold m-0 text-dark">Aksi Cepat</h6>
                </div>
                <div class="card-body p-3">
                    <div class="d-grid gap-2">
                        <a href="soal_input.php" class="btn-quick text-decoration-none">
                            <i class="fa-solid fa-circle-plus text-primary"></i> Tambah Bank Soal
                        </a>
                        <a href="peserta.php" class="btn-quick text-decoration-none">
                            <i class="fa-solid fa-user-plus text-info"></i> Import Data Peserta
                        </a>
                        <a href="nilai.php" class="btn-quick text-decoration-none">
                            <i class="fa-solid fa-print text-warning"></i> Cetak Laporan Nilai
                        </a>
                        <a href="proktor.php" class="btn-quick text-decoration-none">
                            <i class="fa-solid fa-user-shield text-danger"></i> Kelola Admin
                        </a>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<?php include 'layouts/footer.php'; ?>