<?php
session_start();
require_once '../config/database.php';

// 1. Cek Akses
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    exit("Akses Ditolak");
}

if (!isset($_GET['ujian_id']) || empty($_GET['ujian_id'])) {
    exit("ID Ujian tidak ditemukan.");
}

$ujian_id = mysqli_real_escape_string($koneksi, $_GET['ujian_id']);

// 2. Ambil Nama Ujian (Untuk Nama File)
$q_ujian = mysqli_query($koneksi, "SELECT nama_ujian FROM ujian WHERE id='$ujian_id'");
$d_ujian = mysqli_fetch_assoc($q_ujian);

// Nama File Output
$nama_file = "Nilai_" . preg_replace('/[^a-zA-Z0-9]/', '_', $d_ujian['nama_ujian']) . "_" . date('Ymd') . ".xls";

// 3. Query Data Nilai & User
$query = "SELECT u.nama_lengkap, u.nomor_peserta, u.prodi, 
                 n.benar_listening, n.skor_listening,
                 n.benar_structure, n.skor_structure,
                 n.benar_reading, n.skor_reading,
                 n.skor_total
          FROM nilai n
          JOIN users u ON n.id_siswa = u.id
          WHERE n.ujian_id = '$ujian_id'
          ORDER BY n.skor_total DESC";

$result = mysqli_query($koneksi, $query);

// 4. Header Download Excel
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=\"$nama_file\"");
header("Pragma: no-cache");
header("Expires: 0");

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; margin: 0; padding: 0; }
        table { border-collapse: collapse; width: 100%; }
        th { 
            background-color: #4a69bd; /* Warna Biru Header */
            color: #ffffff; 
            border: 1px solid #000000; 
            padding: 8px; 
            text-align: center;
            vertical-align: middle;
            font-weight: bold;
            height: 40px;
        }
        td { 
            border: 1px solid #000000; 
            padding: 5px; 
            vertical-align: middle;
            text-align: center;
        }
        .text-left { text-align: left; }
        .bg-yellow { background-color: #f1c40f; color: #000; font-weight: bold; }
        
        /* Agar angka 0 di depan nomor peserta tidak hilang di Excel */
        .text-str { mso-number-format:"\@"; } 
    </style>
</head>
<body>

    <table border="1">
        <thead>
            <tr>
                <th style="background-color: #2c3e50;">NO</th>
                <th style="background-color: #2c3e50; width: 250px;">NAMA PESERTA</th>
                <th style="background-color: #2c3e50;">NO. PESERTA</th>
                <th style="background-color: #2c3e50;">PRODI</th>
                
                <th>L - BENAR</th>
                <th>L - SALAH</th>
                <th>L - TOTAL SOAL</th>
                <th>L - SKOR</th>
                
                <th>S - BENAR</th>
                <th>S - SALAH</th>
                <th>S - TOTAL SOAL</th>
                <th>S - SKOR</th>
                
                <th>R - BENAR</th>
                <th>R - SALAH</th>
                <th>R - TOTAL SOAL</th>
                <th>R - SKOR</th>
                
                <th class="bg-yellow">TOTAL SKOR</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $no = 1;
            while($row = mysqli_fetch_assoc($result)): 
                // Set Jumlah Soal Standar TOEFL ITP
                $total_L = 50;
                $total_S = 40;
                $total_R = 50;

                // Hitung Salah (Total - Benar)
                // Pastikan tidak minus (jika ada kesalahan data)
                $benar_L = (int)$row['benar_listening'];
                $salah_L = max(0, $total_L - $benar_L);

                $benar_S = (int)$row['benar_structure'];
                $salah_S = max(0, $total_S - $benar_S);

                $benar_R = (int)$row['benar_reading'];
                $salah_R = max(0, $total_R - $benar_R);
            ?>
            <tr>
                <td><?= $no++ ?></td>
                <td class="text-left"><?= $row['nama_lengkap'] ?></td>
                <td class="text-str"><?= $row['nomor_peserta'] ?></td>
                <td class="text-left"><?= $row['prodi'] ?></td>
                
                <td><?= $benar_L ?></td>
                <td><?= $salah_L ?></td>
                <td><?= $total_L ?></td>
                <td style="font-weight:bold;"><?= $row['skor_listening'] ?></td>
                
                <td><?= $benar_S ?></td>
                <td><?= $salah_S ?></td>
                <td><?= $total_S ?></td>
                <td style="font-weight:bold;"><?= $row['skor_structure'] ?></td>
                
                <td><?= $benar_R ?></td>
                <td><?= $salah_R ?></td>
                <td><?= $total_R ?></td>
                <td style="font-weight:bold;"><?= $row['skor_reading'] ?></td>
                
                <td class="bg-yellow" style="font-size: 14px;"><?= $row['skor_total'] ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>

</body>
</html>