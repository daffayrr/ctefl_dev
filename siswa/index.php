<?php
session_start();
require_once '../config/database.php'; // Pastikan file ini ada variabel $app_name & $app_logo

// Integrasi Security Browser (Wajib ada file ini di folder config)
//require_once '../config/security_browser.php'; 

// 1. CEK KEAMANAN
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'peserta') {
    header("Location: ../index.php");
    exit;
}

$id_user       = $_SESSION['id_user'];
$nama_user     = $_SESSION['nama'];
$username      = $_SESSION['username'];
$nomor_peserta = isset($_SESSION['nomor_peserta']) ? $_SESSION['nomor_peserta'] : '-';
$prodi         = isset($_SESSION['prodi']) ? $_SESSION['prodi'] : '-';

// 2. PROSES VALIDASI TOKEN
$error = "";

if (isset($_POST['submit_token'])) {
    $token_input = mysqli_real_escape_string($koneksi, trim($_POST['token']));

    // Cek Token
    $query_ujian = "SELECT * FROM ujian 
                    WHERE token = '$token_input' 
                    AND is_active = 1 
                    AND NOW() >= waktu_mulai 
                    AND NOW() <= waktu_selesai 
                    LIMIT 1";
    
    $result_ujian = mysqli_query($koneksi, $query_ujian);

    if (mysqli_num_rows($result_ujian) > 0) {
        $data_ujian = mysqli_fetch_assoc($result_ujian);
        $ujian_id = $data_ujian['id'];

        // Cek Sesi (Buat baru jika belum ada)
        $cek_sesi = mysqli_query($koneksi, "SELECT id FROM sesi_peserta WHERE user_id = '$id_user' AND ujian_id = '$ujian_id'");
        
        if (mysqli_num_rows($cek_sesi) == 0) {
            $insert_sesi = "INSERT INTO sesi_peserta 
                            (user_id, ujian_id, status_listening, status_structure, status_reading, 
                             waktu_sisa_listening, waktu_sisa_structure, waktu_sisa_reading) 
                            VALUES 
                            ('$id_user', '$ujian_id', 'belum', 'belum', 'belum', 
                             2100, 1800, 3300)";
            mysqli_query($koneksi, $insert_sesi);
        }

        // Set Session Ujian
        $_SESSION['ujian_id']   = $ujian_id;
        $_SESSION['nama_ujian'] = $data_ujian['nama_ujian'];

        header("Location: dashboard.php");
        exit;

    } else {
        // Error handling yang lebih spesifik
        $cek_token_saja = mysqli_query($koneksi, "SELECT * FROM ujian WHERE token = '$token_input'");
        if(mysqli_num_rows($cek_token_saja) > 0) {
            $data_err = mysqli_fetch_assoc($cek_token_saja);
            if ($data_err['is_active'] == 0) {
                $error = "Ujian sedang tidak aktif.";
            } elseif (strtotime(date('Y-m-d H:i:s')) < strtotime($data_err['waktu_mulai'])) {
                 $error = "Ujian belum dimulai.";
            } else {
                $error = "Waktu ujian telah habis.";
            }
        } else {
            $error = "Token Ujian tidak ditemukan.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konfirmasi Peserta - <?= $app_name ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f0f2f5; }
        
        /* NAVBAR FIX: TEXT WHITE */
        .navbar-custom { background-color: #0d2141; color: white; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        .navbar-brand { color: #ffffff !important; font-weight: 700; }
        
        /* CARD UTAMA */
        .card-confirm { 
            border: none; 
            border-radius: 20px; 
            box-shadow: 0 15px 35px rgba(0,0,0,0.08); 
            overflow: hidden; 
            background: #fff;
        }
        
        /* SIDE KIRI (PROFIL) */
        .profile-side {
            background-color: #f8f9fa; /* Abu-abu sangat muda */
            border-right: 1px solid #eee;
            padding: 40px 30px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
        }

        .profile-icon {
            width: 100px; height: 100px; 
            background-color: #fff; 
            color: #0d2141;
            border-radius: 50%; 
            display: flex; align-items: center; justify-content: center;
            font-size: 3.5rem; 
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }

        .data-label { font-size: 0.75rem; color: #888; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 2px; font-weight: 600; }
        .data-value { font-weight: 700; color: #2c3e50; font-size: 1rem; margin-bottom: 20px; }

        /* SIDE KANAN (TOKEN) */
        .token-side { padding: 50px 40px; }

        .input-token {
            font-size: 1.5rem;
            letter-spacing: 5px;
            text-align: center;
            text-transform: uppercase;
            font-weight: 700;
            color: #0d2141;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 15px;
            transition: all 0.3s;
        }
        .input-token:focus {
            border-color: #0d2141;
            box-shadow: 0 0 0 4px rgba(13, 33, 65, 0.1);
        }
        .input-token::placeholder { letter-spacing: 2px; font-weight: 400; opacity: 0.5; font-size: 1.2rem; }

        /* TOMBOL MULAI */
        .btn-start {
            background-color: #0d2141; 
            border: none; 
            padding: 15px; 
            font-weight: 700; 
            width: 100%; 
            letter-spacing: 0.5px;
            border-radius: 50px; /* Rounded Pill */
            color: white;
            transition: all 0.3s;
        }
        .btn-start:hover { 
            background-color: #1a3a6c; 
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(13, 33, 65, 0.3);
        }
        
        .footer-text { margin-top: 40px; text-align: center; color: #888; font-size: 0.85rem; }
    </style>
</head>
<body>

    <nav class="navbar navbar-custom py-3">
        <div class="container">
            <div class="d-flex align-items-center">
                <img src="<?= base_url('assets/img/'.$app_logo) ?>" alt="Logo" height="35" class="me-3 bg-white rounded p-1">
                <span class="navbar-brand mb-0 h1 fs-5"><?= strtoupper($app_name) ?></span>
            </div>
            
            <div>
                <a href="../logout.php" class="btn btn-outline-light btn-sm px-4 rounded-pill fw-bold">
                    <i class="fa-solid fa-power-off me-2"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-lg-9">
                
                <div class="card card-confirm">
                    <div class="row g-0">
                        
                        <div class="col-md-5 profile-side">
                            <div class="profile-icon">
                                <i class="fa-solid fa-user-graduate"></i>
                            </div>
                            <h5 class="fw-bold mb-4 text-dark"><?= $nama_user ?></h5>
                            
                            <div class="w-100 text-start px-3">
                                <div class="data-label">Nomor Peserta</div>
                                <div class="data-value border-bottom pb-2"><?= $nomor_peserta ?></div>
                                
                                <div class="data-label">Program Studi</div>
                                <div class="data-value border-bottom pb-2"><?= $prodi ?></div>

                                <div class="data-label">Status Akun</div>
                                <div class="text-success fw-bold small"><i class="fa-solid fa-circle-check me-1"></i> Terverifikasi</div>
                            </div>
                        </div>

                        <div class="col-md-7 token-side d-flex flex-column justify-content-center">
                            
                            <div class="mb-4">
                                <h3 class="fw-bold text-dark mb-1">Konfirmasi Ujian</h3>
                                <p class="text-muted small">Masukkan <strong>Token Ujian</strong> dari Proktor untuk masuk.</p>
                            </div>

                            <?php if(!empty($error)): ?>
                                <div class="alert alert-danger d-flex align-items-center mb-4 shadow-sm border-0 rounded-3" role="alert">
                                    <i class="fa-solid fa-triangle-exclamation me-3 fa-lg"></i>
                                    <div><?= $error ?></div>
                                </div>
                            <?php endif; ?>

                            <form action="" method="POST">
                                <div class="mb-4">
                                    <label for="token" class="form-label fw-bold text-secondary small">TOKEN UJIAN</label>
                                    <div class="input-group">
                                        <input type="text" class="form-control input-token" id="token" name="token" placeholder="XXXXX" maxlength="5" required autocomplete="off">
                                    </div>
                                </div>

                                <button type="submit" name="submit_token" class="btn btn-start">
                                    VERIFIKASI & MASUK <i class="fa-solid fa-arrow-right ms-2"></i>
                                </button>
                            </form>
                            
                            <div class="mt-4 pt-3 border-top text-center">
                                <small class="text-muted" style="font-size: 0.75rem;">
                                    <i class="fa-solid fa-lock me-1"></i> Pastikan koneksi internet Anda stabil sebelum memulai.
                                </small>
                            </div>

                        </div>

                    </div>
                </div>

                <div class="footer-text">
                    &copy; <?= date('Y'); ?> <strong><?= $app_name ?></strong>. All Rights Reserved.
                </div>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>