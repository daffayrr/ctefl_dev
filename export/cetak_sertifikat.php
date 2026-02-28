<?php
session_start();
require_once '../config/database.php';
require_once '../helpers/fungsi_skor.php';
require_once '../libs/fpdf/fpdf.php';

// Validasi & Ambil Data (Sama seperti sebelumnya)
if (!isset($_GET['id'])) die("Error: ID Data tidak ditemukan.");
$id_sesi = $_GET['id'];

$query = "SELECT s.*, u.nama_lengkap, u.nomor_peserta, u.prodi, j.no_sk, j.tgl_sk 
          FROM sesi_peserta s JOIN users u ON s.user_id = u.id JOIN ujian j ON s.ujian_id = j.id 
          WHERE s.id = '$id_sesi'";
$result = mysqli_query($koneksi, $query);
$data = mysqli_fetch_assoc($result);

// Hitung Skor
$l = getToeflScore('listening', $data['raw_score_l']);
$s = getToeflScore('structure', $data['raw_score_s']);
$r = getToeflScore('reading', $data['raw_score_r']);
$total = round((($l + $s + $r) * 10) / 3);

// Setup Tanggal & Nomor
$nomor_surat = !empty($data['no_sk']) ? $data['no_sk'] : "P.01.04/F.XIX/5416/" . date('Y');
$tgl_issued = date('F jS, Y', strtotime($data['tgl_selesai']));
$tgl_sign = !empty($data['tgl_sk']) ? date('F jS Y', strtotime($data['tgl_sk'])) : date('F jS Y');

// ==============================================================
// MULAI GENERATE PDF
// ==============================================================
$pdf = new FPDF('L', 'mm', 'A4');
$pdf->AddPage();

// 1. LOAD BACKGROUND BERSIH (Hanya Logo & Hiasan, Tanpa Label Nilai)
// Pastikan Anda sudah menghapus tulisan label di gambar ini!
$bg_image = '../assets/img/template_clean.jpg'; 
if (file_exists($bg_image)) {
    $pdf->Image($bg_image, 0, 0, 297, 210);
}

// 2. TULIS NOMOR SURAT (Manual Coordinate karena di baris abu-abu)
$pdf->SetFont('Arial', 'B', 12);
$pdf->SetXY(55, 69.5); // Sesuaikan X agar pas setelah label 'Nomor:' (jika label masih di gambar)
// ATAU jika label "Nomor:" juga dihapus dari gambar, tulis manual:
// $pdf->Cell(0, 0, "Nomor: " . $nomor_surat); 
$pdf->Cell(100, 0, $nomor_surat);


// 3. TULIS NAMA PESERTA (CENTER ALIGNMENT OTOMATIS)
// Fitur ini membuat nama selalu di tengah, tidak peduli panjang pendeknya
$pdf->SetY(90); // Tentukan tinggi vertikal
$pdf->SetFont('Arial', 'B', 28);
$pdf->Cell(0, 10, strtoupper($data['nama_lengkap']), 0, 1, 'C'); // 'C' = Center


// 4. BUAT TABEL NILAI (RAHASIA AGAR RAPI)
// Kita gunakan logika tabel transparan.
// Kolom 1: Label (Listening...), Kolom 2: Nilai
$pdf->SetY(110); // Mulai dari ketinggian Y=110
$pdf->SetLeftMargin(65); // Geser margin kiri agar tabel ada di tengah
$pdf->SetFont('Arial', '', 12); // Font Label (Regular)

// Fungsi bantu baris (Label - Titik Dua - Nilai)
function rowSkor($pdf, $label, $nilai, $is_bold = false) {
    if ($is_bold) $pdf->SetFont('Arial', 'B', 13);
    else $pdf->SetFont('Arial', '', 12);
    
    $pdf->Cell(80, 8, $label, 0, 0, 'L'); // Lebar 80mm, Rata Kiri
    $pdf->Cell(10, 8, '', 0, 0, 'C'); // Spasi kosong
    $pdf->Cell(20, 8, $nilai, 0, 1, 'L'); // Lebar 20mm, Nilai
}

// Cetak Baris Nilai (Label ditulis di sini, bukan di gambar!)
rowSkor($pdf, 'Listening Comprehension', $l);
rowSkor($pdf, 'Sentence Structure', $s);
rowSkor($pdf, 'Reading Comprehension', $r);
$pdf->Ln(2); // Spasi dikit
rowSkor($pdf, 'Total Score', $total, true); // True = Bold


// 5. TANGGAL (Footer)
// Kembalikan margin normal
$pdf->SetLeftMargin(10); 

// Kiri: Issued Date
$pdf->SetFont('Arial', '', 11);
$pdf->SetXY(27, 156);
$pdf->Cell(100, 0, $tgl_issued);

// Kanan: Sign Date (Center Align terhadap area tanda tangan)
$pdf->SetXY(200, 163); // X=200 adalah titik tengah area kanan
$pdf->Cell(50, 0, "Yogyakarta, " . $tgl_sign, 0, 0, 'C'); 

$pdf->Output('I', 'Sertifikat.pdf');
?>