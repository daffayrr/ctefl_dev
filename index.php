<?php
session_start();
require_once 'config/database.php';

// 1. CEK SESSION
if (isset($_SESSION['role'])) {
    if ($_SESSION['role'] == 'admin') {
        header("Location: " . base_url('admin/'));
    } else {
        header("Location: " . base_url('siswa/'));
    }
    exit;
}

// 2. PROSES LOGIN
$error = "";
if (isset($_POST['login'])) {
    $username = trim(mysqli_real_escape_string($koneksi, $_POST['username']));
    $password = trim($_POST['password']);

    // Query Cari User
    $query = mysqli_query($koneksi, "SELECT * FROM users WHERE username = '$username' LIMIT 1");
    
    if (mysqli_num_rows($query) > 0) {
        $data = mysqli_fetch_assoc($query);
        
        // Verifikasi Password
        if (password_verify($password, $data['password'])) {
            
            // ============================================================
            // 1. CEK STATUS BLOKIR (IS_ACTIVE)
            // ============================================================
            if ($data['is_active'] == '0') {
                $error = "Akun Anda telah dinonaktifkan/diblokir oleh Proktor.";
            } else {
                // Login Valid & Akun Aktif
                
                // SET SESSION VARIABEL LENGKAP
                $_SESSION['id_user']       = $data['id'];
                $_SESSION['nama']          = $data['nama_lengkap'];
                $_SESSION['username']      = $data['username'];
                $_SESSION['role']          = $data['role'];
                $_SESSION['nomor_peserta'] = $data['nomor_peserta']; 
                $_SESSION['prodi']         = $data['prodi'];

                // ============================================================
                // 2. UPDATE STATUS LOGIN: SET JADI '1' (ONLINE)
                // Agar proktor tahu siswa ini sedang aktif
                // ============================================================
                mysqli_query($koneksi, "UPDATE users SET status_login='1' WHERE id='".$data['id']."'");

                // Redirect
                if ($data['role'] == 'admin') {
                    header("Location: " . base_url('admin/'));
                } else {
                    header("Location: " . base_url('siswa/'));
                }
                exit;
            }
            
        } else {
            $error = "Password yang Anda masukkan salah.";
        }
    } else {
        $error = "Username tidak ditemukan.";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - CTEFL CBT System</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">

    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f0f2f5;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.05);
            overflow: hidden;
            width: 100%;
            max-width: 400px;
        }
        .card-header-custom {
            background: linear-gradient(135deg, #0d2141 0%, #1a3a6c 100%);
            padding: 30px 20px;
            text-align: center;
            color: white;
        }
        .form-floating:focus-within { z-index: 2; }
        
        /* Tombol Kontras Tinggi */
        .btn-primary-custom {
            background-color: #0d2141;
            border-color: #0d2141;
            color: #ffffff !important;
            padding: 12px;
            font-weight: 700;
            letter-spacing: 0.5px;
            transition: all 0.3s ease;
        }
        .btn-primary-custom:hover {
            background-color: #1a3a6c;
            border-color: #1a3a6c;
            color: #ffffff !important;
        }

        .footer-text {
            font-size: 0.8rem;
            color: #6c757d;
            text-align: center;
            margin-top: 20px;
        }

        .password-toggle {
            cursor: pointer;
            color: #6c757d;
            z-index: 10;
        }
        .password-toggle:hover { color: #0d2141; }
    </style>
</head>
<body>

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-4">
                
                <div class="card login-card bg-white">
                    <div class="card-header-custom">
                        <div class="mb-2">
                            <i class="fa-solid fa-graduation-cap fa-3x"></i>
                        </div>
                        <h4 class="fw-bold mb-0"><?= isset($app_name) ? $app_name : 'CTEFL' ?></h4>
                        <small class="opacity-75"><?= isset($app_instansi) ? $app_instansi : 'CBT System' ?></small>
                    </div>

                    <div class="card-body p-4">
                        <?php if(!empty($error)): ?>
                            <div class="alert alert-danger d-flex align-items-center mb-3 p-2" role="alert">
                                <i class="fa-solid fa-circle-exclamation me-2"></i>
                                <div class="small fw-semibold"><?= $error; ?></div>
                            </div>
                        <?php endif; ?>

                        <form action="" method="POST">
                            <div class="form-floating mb-3">
                                <input type="text" class="form-control" id="username" name="username" placeholder="Username" required autofocus>
                                <label for="username"><i class="fa-regular fa-user me-1"></i> Username</label>
                            </div>
                            
                            <div class="form-floating mb-4 position-relative">
                                <input type="password" class="form-control" id="password" name="password" placeholder="Password" required style="padding-right: 40px;">
                                <label for="password"><i class="fa-solid fa-lock me-1"></i> Password</label>
                                <span class="position-absolute top-50 end-0 translate-middle-y me-3 password-toggle" id="togglePassword">
                                    <i class="fa-solid fa-eye"></i>
                                </span>
                            </div>

                            <div class="d-grid">
                                <button type="submit" name="login" class="btn btn-primary-custom btn-lg rounded-3 shadow-sm">
                                    MASUK <i class="fa-solid fa-arrow-right-to-bracket ms-2"></i>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="footer-text">
                    &copy; <?= date('Y'); ?> <strong>Poltekkes Kemenkes Yogyakarta</strong>. <br>All Rights Reserved.
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const togglePassword = document.querySelector('#togglePassword');
        const password = document.querySelector('#password');
        const icon = togglePassword.querySelector('i');

        togglePassword.addEventListener('click', function (e) {
            const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
            password.setAttribute('type', type);
            icon.classList.toggle('fa-eye');
            icon.classList.toggle('fa-eye-slash');
        });
    </script>
</body>
</html>