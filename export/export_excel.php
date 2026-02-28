<?php
// export/export_excel.php
session_start();
require_once '../config/database.php';
require_once '../helpers/fungsi_skor.php'; // Helper Skor Wajib

// 1. Cek Akses & Parameter
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    die("Akses ditolak.");
}

$ujian_id = isset($_GET['ujian_id']) ? $_GET['ujian_id'] : '';

// Query Data (Sama seperti di nilai.php)
$sql = "SELECT s.*, u.nama_lengkap, u.nomor_peserta, u.prodi, j.nama_ujian 
        FROM sesi_peserta s
        JOIN users u ON s.user_id = u.id
        JOIN ujian j ON s.ujian_id = j.id
        WHERE 1=1";

if (!empty($ujian_id)) {
    $sql .= " AND s.ujian_id = '$ujian_id'";
}
$sql .= " ORDER BY s.tgl_mulai DESC";
$result = mysqli_query($koneksi, $sql);

// 2. Setup Nama File
$filename = "Rekap_Nilai_CTEFL_" . date('Y-m-d_H-i') . ".xls";

// 3. Header HTTP untuk Download Excel
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");

// 4. Output Data dalam Format HTML Table (Excel akan membacanya sebagai sel)
?>

<!DOCTYPE html>
<html>
<head>
    <style>
        /* CSS Sederhana agar tampilan di Excel rapi */
        table { border-collapse: collapse; width: 100%; }
        th { background-color: #0d2141; color: #ffffff; border: 1px solid #000; padding: 10px; }
        td { border: 1px solid #000; padding: 5px; vertical-align: middle; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .bg-yellow { background-color: #ffffcc; }
        .str { mso-number-format:"\@"; } /* Memaksa format teks (agar nol di depan tidak hilang) */
    </style>
</head>
<body>

    <h3 style="text-align: center;">REKAPITULASI NILAI UJIAN CTEFL</h3>
    <p style="text-align: center;">Poltekkes Kemenkes Yogyakarta</p>
    <br>

    <table>
        <thead>
            <tr>
                <th width="50">NO</th>
                <th width="200">NAMA LENGKAP</th>
                <th width="150">NOMOR PESERTA</th>
                <th width="150">PRODI / UNIT</th>
                <th width="200">BATCH UJIAN</th>
                <th width="150">TANGGAL UJIAN</th>
                
                <th width="80" style="background-color: #4CAF50;">LISTENING</th>
                <th width="80" style="background-color: #4CAF50;">STRUCTURE</th>
                <th width="80" style="background-color: #4CAF50;">READING</th>
                <th width="100" style="background-color: #2196F3;">TOTAL SCORE</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $no = 1;
            if (mysqli_num_rows($result) > 0):
                while ($row = mysqli_fetch_assoc($result)): 
                    // Hitung Konversi
                    $l_score = getToeflScore('listening', $row['raw_score_l']);
                    $s_score = getToeflScore('structure', $row['raw_score_s']);
                    $r_score = getToeflScore('reading', $row['raw_score_r']);
                    $total   = round((($l_score + $s_score + $r_score) * 10) / 3);
                    $tgl     = date('d/m/Y', strtotime($row['tgl_mulai']));
            ?>
            <tr>
                <td class="text-center"><?= $no++ ?></td>
                <td><?= strtoupper($row['nama_lengkap']) ?></td>
                <td class="text-center str"><?= $row['nomor_peserta'] ?></td> <td class="text-center"><?= $row['prodi'] ?></td>
                <td><?= $row['nama_ujian'] ?></td>
                <td class="text-center"><?= $tgl ?></td>
                
                <td class="text-center bg-yellow"><?= $l_score ?></td>
                <td class="text-center bg-yellow"><?= $s_score ?></td>
                <td class="text-center bg-yellow"><?= $r_score ?></td>
                <td class="text-center" style="font-weight: bold; font-size: 14px;"><?= $total ?></td>
            </tr>
            <?php 
                endwhile; 
            else:
            ?>
            <tr>
                <td colspan="10" class="text-center">Belum ada data nilai.</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>

</body>
</html>