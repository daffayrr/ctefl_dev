<?php
session_start();
require_once '../config/database.php'; // Pastikan meload $koneksi, $app_name, $app_logo

// ==========================================
// 1. CEK KEAMANAN & AKSES
// ==========================================
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'peserta') {
    header("Location: ../index.php");
    exit;
}

// Integrasi Security Browser (Wajib ada file ini di folder config)
//require_once '../config/security_browser.php'; 

if (!isset($_SESSION['ujian_id'])) {
    header("Location: index.php"); // Kembali ke halaman pilih ujian jika sesi hilang
    exit;
}

$id_user  = $_SESSION['id_user'];
$id_ujian = $_SESSION['ujian_id'];

// ==========================================
// 2. LOGIKA RESET NILAI AWAL (PENTING!)
// ==========================================
// Cek apakah data nilai sudah ada untuk siswa & ujian ini?
$cek_nilai = mysqli_query($koneksi, "SELECT id_nilai FROM nilai WHERE id_siswa = '$id_user' AND ujian_id = '$id_ujian'");

if (mysqli_num_rows($cek_nilai) == 0) {
    // JIKA BELUM ADA: Buat data baru dengan nilai 0 semua.
    // Ini mencegah error "null" atau munculnya nilai sampah.
    $sql_insert = "INSERT INTO nilai (
        id_siswa, ujian_id, 
        benar_listening, benar_structure, benar_reading, 
        skor_listening, skor_structure, skor_reading, skor_total
    ) VALUES (
        '$id_user', '$id_ujian', 
        0, 0, 0, 
        0, 0, 0, 0
    )";
    mysqli_query($koneksi, $sql_insert);
}

// ==========================================
// 3. AMBIL DATA STATUS & SKOR (JOIN TABLE)
// ==========================================
// Kita ambil status pengerjaan dari 'sesi_peserta'
// DAN skor hasil dari tabel 'nilai'.
$query = "SELECT 
            s.status_listening, s.status_structure, s.status_reading,
            n.skor_listening, n.skor_structure, n.skor_reading, n.skor_total,
            n.benar_listening, n.benar_structure, n.benar_reading
          FROM sesi_peserta s
          LEFT JOIN nilai n ON s.user_id = n.id_siswa AND s.ujian_id = n.ujian_id
          WHERE s.user_id = '$id_user' AND s.ujian_id = '$id_ujian'";

$result = mysqli_query($koneksi, $query);
$data   = mysqli_fetch_assoc($result);

if (!$data) { 
    // Jika masih gagal (sangat jarang terjadi setelah logika reset di atas), kembalikan.
    header("Location: index.php"); 
    exit; 
}

// ==========================================
// 4. DEFINISI STATUS & VARIABEL
// ==========================================
$is_lis_done = ($data['status_listening'] == 'selesai');
$is_str_done = ($data['status_structure'] == 'selesai');
$is_red_done = ($data['status_reading'] == 'selesai');
$all_finished = ($is_lis_done && $is_str_done && $is_red_done);

// Ambil Nilai Skor Konversi (Untuk ditampilkan di dashboard)
// Menggunakan Null Coalescing Operator (??) untuk fallback ke 0 jika kosong
$nilai_l = $data['skor_listening'] ?? 0;
$nilai_s = $data['skor_structure'] ?? 0;
$nilai_r = $data['skor_reading'] ?? 0;
$total_skor = $data['skor_total'] ?? 0;

// Logika Penguncian (Locking)
$lock_structure = !$is_lis_done; // Structure terkunci jika Listening belum selesai
$lock_reading   = !$is_str_done; // Reading terkunci jika Structure belum selesai
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Ujian - <?= $app_name ?></title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f0f2f5; }
        
        /* WARNA TEMA: DARK TOSCA */
        :root {
            --tosca-dark: #0f766e;  /* Warna Header */
            --tosca-main: #14b8a6;  
            --tosca-hover: #115e59; 
            --locked-bg: #e9ecef;   
        }

        /* Navbar */
        .navbar-custom { background-color: #1e293b; color: white; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .navbar-brand { color: #ffffff !important; font-weight: 700; letter-spacing: 0.5px; }
        
        /* Card Style */
        .card-section {
            border: none; border-radius: 12px; background: #fff;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
            transition: all 0.3s ease; overflow: hidden; height: 100%;
            display: flex; flex-direction: column;
        }
        .card-section:hover { transform: translateY(-5px); box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1); }

        .card-header-custom {
            padding: 25px 20px; text-align: center; color: white;
            background: linear-gradient(135deg, var(--tosca-dark) 0%, #134e4a 100%); 
        }

        .icon-box { font-size: 2.5rem; margin-bottom: 10px; opacity: 0.95; }
        .section-title { font-weight: 700; font-size: 1.1rem; text-transform: uppercase; letter-spacing: 0.5px; }
        .section-subtitle { font-size: 0.85rem; opacity: 0.9; font-weight: 300; }

        .info-box {
            background-color: #fff; padding: 15px 0; margin-bottom: 20px;
            border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-around;
        }
        .info-item { text-align: center; font-size: 0.8rem; color: #64748b; }
        .info-item i { color: var(--tosca-dark); margin-bottom: 4px; display: block; font-size: 1rem; }

        /* Buttons */
        .btn-action {
            width: 100%; padding: 10px; border-radius: 8px; font-weight: 600;
            color: var(--tosca-dark); border: 2px solid var(--tosca-dark); background: transparent;
            transition: all 0.3s;
        }
        .btn-action:hover { background: var(--tosca-dark); color: white; }

        /* Skor Display */
        .score-box {
            background: #f0fdfa; border: 1px dashed var(--tosca-dark);
            border-radius: 8px; padding: 10px; text-align: center; margin-bottom: 15px;
        }
        .score-label { font-size: 0.7rem; text-transform: uppercase; color: #64748b; letter-spacing: 1px; }
        .score-val { font-size: 1.8rem; font-weight: 800; color: var(--tosca-dark); line-height: 1.2; }

        /* Status States */
        .card-locked { filter: grayscale(100%); opacity: 0.7; pointer-events: none; background-color: #f8fafc; }
        .card-locked .card-header-custom { background: #64748b; }
        
        .card-done { border: 1px solid var(--tosca-dark); }
        .badge-status { 
            position: absolute; top: 15px; right: 15px; 
            padding: 5px 12px; border-radius: 20px; 
            font-size: 0.7rem; font-weight: bold; color: white; z-index: 10;
        }
        .bg-done { background: #10b981; }
        .bg-lock { background: #64748b; }
        .bg-open { background: #3b82f6; }
    </style>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    // Cek status login setiap 5 detik
    setInterval(function() {
        $.get('cek_status_user.php', function(status) {
            if (status.trim() == 'logout') {
                Swal.fire({
                    title: 'LOGOUT',
                    text: 'Sesi Anda telah berakhir.',
                    icon: 'warning',
                    showConfirmButton: false,
                    timer: 2000
                }).then(() => {
                    window.location.href = '../logout.php';
                });
            }
        });
    }, 5000);
</script>
</head>
<body>

    <nav class="navbar navbar-custom py-3">
        <div class="container">
            <div class="d-flex align-items-center">
                <img src="<?= base_url('assets/img/'.$app_logo) ?>" alt="Logo" height="40" class="me-3 bg-white rounded p-1">
                <div>
                    <div class="navbar-brand mb-0 lh-1" style="font-size: 1.2rem;"><?= strtoupper($app_name) ?></div>
                    <div class="text-white opacity-75 small" style="font-size: 0.75rem;">Computer Based Test</div>
                </div>
            </div>
            <div class="d-flex align-items-center gap-3">
                <div class="text-end text-white d-none d-md-block lh-sm">
                    <div class="fw-bold text-uppercase"><?= $_SESSION['nama'] ?></div>
                    <div class="small opacity-75">Peserta Ujian</div>
                </div>
                <a href="../logout.php" class="btn btn-danger btn-sm px-3 rounded-pill fw-bold" onclick="return confirm('Yakin ingin logout?')">
                    <i class="fa-solid fa-power-off"></i>
                </a>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        
        <div class="text-center mb-5">
            <h3 class="fw-bold text-dark mb-2">Dashboard Ujian</h3>
            <p class="text-muted small">Silakan kerjakan modul ujian secara berurutan.</p>
            
            <?php if($all_finished): ?>
                <div class="alert alert-success d-inline-block px-5 py-3 border-0 shadow-sm rounded-4 mt-3">
                    <div class="d-flex align-items-center gap-3">
                        <i class="fa-solid fa-trophy text-warning fa-3x"></i>
                        <div class="text-start">
                            <div class="small text-uppercase opacity-75 fw-bold">Prediction Score</div>
                            <div class="display-4 fw-bold mb-0 lh-1"><?= $total_skor ?></div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="row g-4 justify-content-center">
            
            <div class="col-lg-4 col-md-6">
                <div class="card-section <?= $is_lis_done ? 'card-done' : '' ?>">
                    
                    <?php if($is_lis_done): ?>
                        <div class="badge-status bg-done"><i class="fa-solid fa-check"></i> SELESAI</div>
                    <?php else: ?>
                        <div class="badge-status bg-open"><i class="fa-solid fa-lock-open"></i> TERBUKA</div>
                    <?php endif; ?>

                    <div class="card-header-custom">
                        <i class="fa-solid fa-headphones icon-box"></i>
                        <div class="section-title">Listening</div>
                        <div class="section-subtitle">Comprehension</div>
                    </div>
                    
                    <div class="card-body p-4 pt-2">
                        <div class="info-box">
                            <div class="info-item"><i class="fa-regular fa-clock"></i> <strong>35 Menit</strong></div>
                            <div class="info-item"><i class="fa-regular fa-file-lines"></i> <strong>50 Soal</strong></div>
                        </div>
                        
                        <div class="mt-auto">
                            <?php if ($is_lis_done): ?>
                                <div class="score-box">
                                    <div class="score-label">Section Score</div>
                                    <div class="score-val"><?= $nilai_l ?></div>
                                </div>
                                <button class="btn btn-secondary w-100 disabled" disabled>Terkirim</button>
                            <?php else: ?>
                                <a href="ujian.php?section=listening" class="btn btn-action">
                                    <?= ($data['status_listening'] == 'sedang') ? 'Lanjutkan' : 'Mulai' ?> <i class="fa-solid fa-arrow-right ms-1"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 col-md-6">
                <div class="card-section <?= $lock_structure ? 'card-locked' : ($is_str_done ? 'card-done' : '') ?>">
                    
                    <?php if($lock_structure): ?>
                        <div class="badge-status bg-lock"><i class="fa-solid fa-lock"></i> TERKUNCI</div>
                    <?php elseif($is_str_done): ?>
                        <div class="badge-status bg-done"><i class="fa-solid fa-check"></i> SELESAI</div>
                    <?php else: ?>
                        <div class="badge-status bg-open"><i class="fa-solid fa-lock-open"></i> TERBUKA</div>
                    <?php endif; ?>

                    <div class="card-header-custom">
                        <i class="fa-solid fa-pen-nib icon-box"></i>
                        <div class="section-title">Structure</div>
                        <div class="section-subtitle">& Written Exp.</div>
                    </div>
                    
                    <div class="card-body p-4 pt-2">
                        <div class="info-box">
                            <div class="info-item"><i class="fa-regular fa-clock"></i> <strong>25 Menit</strong></div>
                            <div class="info-item"><i class="fa-regular fa-file-lines"></i> <strong>40 Soal</strong></div>
                        </div>

                        <div class="mt-auto">
                            <?php if ($is_str_done): ?>
                                <div class="score-box">
                                    <div class="score-label">Section Score</div>
                                    <div class="score-val"><?= $nilai_s ?></div>
                                </div>
                                <button class="btn btn-secondary w-100 disabled" disabled>Terkirim</button>
                            <?php elseif ($lock_structure): ?>
                                <button class="btn btn-action" disabled>Selesaikan Listening</button>
                            <?php else: ?>
                                <a href="ujian.php?section=structure" class="btn btn-action">
                                    <?= ($data['status_structure'] == 'sedang') ? 'Lanjutkan' : 'Mulai' ?> <i class="fa-solid fa-arrow-right ms-1"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 col-md-6">
                <div class="card-section <?= $lock_reading ? 'card-locked' : ($is_red_done ? 'card-done' : '') ?>">
                    
                    <?php if($lock_reading): ?>
                        <div class="badge-status bg-lock"><i class="fa-solid fa-lock"></i> TERKUNCI</div>
                    <?php elseif($is_red_done): ?>
                        <div class="badge-status bg-done"><i class="fa-solid fa-check"></i> SELESAI</div>
                    <?php else: ?>
                        <div class="badge-status bg-open"><i class="fa-solid fa-lock-open"></i> TERBUKA</div>
                    <?php endif; ?>

                    <div class="card-header-custom">
                        <i class="fa-solid fa-book-open icon-box"></i>
                        <div class="section-title">Reading</div>
                        <div class="section-subtitle">Comprehension</div>
                    </div>
                    
                    <div class="card-body p-4 pt-2">
                        <div class="info-box">
                            <div class="info-item"><i class="fa-regular fa-clock"></i> <strong>55 Menit</strong></div>
                            <div class="info-item"><i class="fa-regular fa-file-lines"></i> <strong>50 Soal</strong></div>
                        </div>

                        <div class="mt-auto">
                            <?php if ($is_red_done): ?>
                                <div class="score-box">
                                    <div class="score-label">Section Score</div>
                                    <div class="score-val"><?= $nilai_r ?></div>
                                </div>
                                <button class="btn btn-secondary w-100 disabled" disabled>Terkirim</button>
                            <?php elseif ($lock_reading): ?>
                                <button class="btn btn-action" disabled>Selesaikan Structure</button>
                            <?php else: ?>
                                <a href="ujian.php?section=reading" class="btn btn-action">
                                    <?= ($data['status_reading'] == 'sedang') ? 'Lanjutkan' : 'Mulai' ?> <i class="fa-solid fa-arrow-right ms-1"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

        </div> </div>
    
    <footer class="text-center py-4 text-muted small mt-5">
        &copy; <?= date('Y') ?> <?= $app_name ?>. All Rights Reserved.
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>