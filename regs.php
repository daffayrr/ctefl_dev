<?php
// regs.php (UPDATED)

// 1. KONFIGURASI DATABASE
$host = "localhost";
$user = "root";
$pass = "abc_123";
$db   = "cbt_toefl"; 

$koneksi = mysqli_connect($host, $user, $pass, $db);

if (!$koneksi) {
    die("Koneksi Database Gagal: " . mysqli_connect_error());
}

// 2. DATA USER DUMMY (Disesuaikan dengan Gambar Anda)
$users_to_add = [
    [
        'username'      => 'proktor2',
        'password_raw'  => 'proktor2',
        'nama'          => 'Administrator Utama',
        'nomor_peserta' => '-',           // Admin tidak punya nomor peserta
        'prodi'         => 'Pusat Bahasa', // Unit kerja admin
        'email'         => 'admin@poltekkesjogja.ac.id',
        'role'          => 'admin'
    ],
    [
        'username'      => 'student2',
        'password_raw'  => 'student2',
        'nama'          => 'Mahasiswa Percobaan',
        'nomor_peserta' => 'P07120123001', // Contoh NIM/No Peserta
        'prodi'         => 'D-III Keperawatan',
        'email'         => 'mahasiswa@poltekkesjogja.ac.id',
        'role'          => 'peserta'
    ],
    [
        'username'      => 'mhs_bidan2',
        'password_raw'  => 'mhs_bidan2',
        'nama'          => 'Siti Aisyah',
        'nomor_peserta' => 'P07124123045',
        'prodi'         => 'D-IV Kebidanan',
        'email'         => 'siti@poltekkesjogja.ac.id',
        'role'          => 'peserta'
    ]
];

echo "<h3>Update Registrasi User (Struktur Baru)...</h3>";
echo "<hr>";

// 3. PROSES INSERT
foreach ($users_to_add as $user) {
    $username       = $user['username'];
    $password_raw   = $user['password_raw'];
    $nama           = $user['nama'];
    $nomor_peserta  = $user['nomor_peserta']; // Data baru
    $prodi          = $user['prodi'];         // Data baru
    $email          = $user['email'];
    $role           = $user['role'];

    // Cek username
    $check_query = "SELECT id FROM users WHERE username = '$username'";
    $check_result = mysqli_query($koneksi, $check_query);

    if (mysqli_num_rows($check_result) > 0) {
        echo "<div style='color: orange;'>[SKIP] User <b>$username</b> sudah ada.</div><br>";
    } else {
        // HASH PASSWORD
        $password_hash = password_hash($password_raw, PASSWORD_DEFAULT);

        // QUERY INSERT (Menyertakan kolom baru)
        $sql = "INSERT INTO users (username, password, nama_lengkap, nomor_peserta, prodi, email, role) 
                VALUES ('$username', '$password_hash', '$nama', '$nomor_peserta', '$prodi', '$email', '$role')";

        if (mysqli_query($koneksi, $sql)) {
            echo "<div style='color: green;'>[SUKSES] User <b>$username</b> ($prodi) berhasil dibuat!</div>";
        } else {
            echo "<div style='color: red;'>[ERROR] Gagal: " . mysqli_error($koneksi) . "</div><br>";
        }
    }
}

echo "<hr>";
echo "<p>Selesai. Database kini sudah memiliki kolom <b>nomor_peserta</b> dan <b>prodi</b>.</p>";

mysqli_close($koneksi);
?>