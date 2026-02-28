<?php
// config/security_browser.php
// Peserta tambahkan : require_once '../config/security_browser.php';

// 1. Pastikan Session Dimulai (untuk membaca Role user)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. KUNCI RAHASIA (Wajib SAMA PERSIS dengan settingan di VB.NET)
// Jangan sampai beda spasi atau huruf besar/kecil
$rahasia_key = "CTEFL_SECURE_EXAM_BROWSER_V1"; 

// 3. Ambil User Agent Pengunjung
$user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';

// 4. LOGIKA PENGECEKAN
// Cek: Apakah user yang sedang login adalah 'peserta'?
// (Admin tidak dicek, jadi admin bebas pakai Chrome biasa)
if (isset($_SESSION['role']) && $_SESSION['role'] == 'peserta') {
    
    // Cek: Apakah User Agent TIDAK mengandung kata kunci rahasia?
    if (strpos($user_agent, $rahasia_key) === false) {
        
        // --- JIKA TERDETEKSI BUKAN EXAM BROWSER ---
        
        http_response_code(403); // Beri kode Forbidden
        ?>
        <!DOCTYPE html>
        <html lang="id">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Akses Ditolak - Security System</title>
            <style>
                body {
                    background-color: #f8f9fa;
                    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                    display: flex;
                    justify-content: center;
                    align-items: center;
                    height: 100vh;
                    margin: 0;
                    color: #333;
                }
                .security-card {
                    background: white;
                    padding: 40px;
                    border-radius: 15px;
                    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
                    text-align: center;
                    max-width: 500px;
                    width: 90%;
                    border-top: 5px solid #dc3545; /* Merah Error */
                }
                h1 { margin-top: 0; color: #dc3545; font-size: 24px; }
                p { line-height: 1.6; color: #6c757d; margin-bottom: 25px; }
                .icon { font-size: 60px; margin-bottom: 20px; display: block; }
                
                .btn-logout {
                    display: inline-block;
                    padding: 10px 25px;
                    background-color: #343a40;
                    color: white;
                    text-decoration: none;
                    border-radius: 50px;
                    font-weight: bold;
                    transition: background 0.3s;
                }
                .btn-logout:hover { background-color: #000; }
                
                .debug-info {
                    margin-top: 30px;
                    padding: 10px;
                    background: #eee;
                    font-size: 11px;
                    border-radius: 5px;
                    word-break: break-all;
                    text-align: left;
                    color: #555;
                }
            </style>
        </head>
        <body>
            <div class="security-card">
                <div class="icon">🚫</div>
                <h1>AKSES DITOLAK</h1>
                <p>
                    <strong>Sistem Keamanan Ujian Mendeteksi Ilegal Browser.</strong><br>
                    Anda mencoba mengakses halaman ujian menggunakan browser biasa. 
                    Silakan masuk menggunakan <strong>Aplikasi Ujian (Exam Browser)</strong> yang telah disediakan oleh panitia.
                </p>
                
                <a href="../logout.php" class="btn-logout">Logout Akun</a>

                <div class="debug-info">
                    <strong>Browser Anda terdeteksi sebagai:</strong><br>
                    <?= htmlspecialchars(substr($user_agent, 0, 150)) ?>...
                </div>
            </div>
        </body>
        </html>
        <?php
        exit; // MATIKAN PROSES PHP DISINI. Jangan load halaman di bawahnya.
    }
}
?>