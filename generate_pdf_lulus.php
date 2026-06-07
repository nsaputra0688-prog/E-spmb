<?php
// ==========================================
// === GENERATE PDF BUKTI KELULUSAN (FPDF) ===
// ==========================================
require_once __DIR__ . '/fpdf/fpdf.php';

// === KONEKSI DATABASE ===
 $host = "127.0.0.1";
 $user = "root";
 $pass = "";
 $db   = "e_spmb";
 $koneksi = new mysqli($host, $user, $pass, $db);
if ($koneksi->connect_error) die("Koneksi gagal: " . $koneksi->connect_error);

// === AMBIL ID DARI URL ===
 $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) die("ID tidak valid");

// === AMBIL DATA SEKOLAH ===
 $sekQ = $koneksi->query("SELECT * FROM data_sekolah ORDER BY id_sekolah ASC LIMIT 1");
 $sekolah = $sekQ->num_rows > 0 ? $sekQ->fetch_assoc() : null;

// === AMBIL DATA SISWA ===
 $siswa = $koneksi->query("SELECT * FROM data_siswa WHERE id_siswa=$id AND status_verifikasi='Lulus'")->fetch_assoc();
if (!$siswa) {
    die("<script>alert('Data siswa tidak ditemukan atau belum lulus'); window.history.back();</script>");
}
 $pendidikan = $koneksi->query("SELECT * FROM pendidikan_siswa WHERE id_siswa=$id")->fetch_assoc();

// === VARIABEL SEKOLAH ===
 $namaSekolah   = $sekolah['nama_sekolah'] ?? 'Belum Diatur';
 $npsn          = $sekolah['npsn'] ?? '-';
 $alamatSekolah = trim(($sekolah['alamat_sekolah'] ?? '-') . ", Desa " . ($sekolah['desa'] ?? '-') . ", Kec. " . ($sekolah['kecamatan'] ?? '-') . ", " . ($sekolah['kabupaten'] ?? '-') . ", " . ($sekolah['provinsi'] ?? '-'), ', ');
 $kepsek        = $sekolah['kepala_sekolah'] ?? '-';
 $nipKepsek     = $sekolah['nip_npsn_kepsek'] ?? '-';

// === NOMOR & TANGGAL SURAT ===
 $noUrut  = str_pad($id, 4, '0', STR_PAD_LEFT);
 $noSurat = "422.1/" . $noUrut . "/SPMB/2025";
 $tglSurat = date('d F Y');

// === VARIABEL SISWA ===
 $tglLahir = $siswa['tempat_lahir'];
if (!empty($siswa['tanggal_lahir'])) {
    $tglLahir .= ', ' . date('d F Y', strtotime($siswa['tanggal_lahir']));
}

// Alamat siswa - gabung hanya yang tidak kosong
 $alamatParts = [];
if (!empty($siswa['alamat']))     $alamatParts[] = $siswa['alamat'];
if (!empty($siswa['desa']))       $alamatParts[] = 'Desa ' . $siswa['desa'];
if (!empty($siswa['kecamatan']))  $alamatParts[] = 'Kec. ' . $siswa['kecamatan'];
if (!empty($siswa['kabupaten']))  $alamatParts[] = $siswa['kabupaten'];
if (!empty($siswa['provinsi']))   $alamatParts[] = $siswa['provinsi'];
 $alamatSiswa = implode(', ', $alamatParts) ?: '-';

 $asalSekolah = $pendidikan ? ($pendidikan['nama_sekolah'] ?? '-') : '-';

// ==========================================
// === BUAT PDF ===
// ==========================================
 $pdf = new FPDF('P', 'mm', 'A4');
 $pdf->AddPage();
 $pdf->SetAutoPageBreak(true, 25);
 $pdf->SetMargins(25, 20, 20);

// --- KOP SURAT ---
 $pdf->SetFont('Times', 'B', 16);
 $pdf->Cell(0, 10, strtoupper($namaSekolah), 0, 1, 'C');
 $pdf->SetFont('Times', '', 11);
 $pdf->Cell(0, 6, 'NPSN: ' . $npsn, 0, 1, 'C');
 $pdf->Cell(0, 6, $alamatSekolah, 0, 1, 'C');

// Garis ganda kop
 $yGaris = $pdf->GetY() + 2;
 $pdf->SetLineWidth(0.8);
 $pdf->Line(25, $yGaris, 185, $yGaris);
 $pdf->SetLineWidth(0.3);
 $pdf->Line(25, $yGaris + 2.5, 185, $yGaris + 2.5);
 $pdf->Ln(14);

// --- JUDUL SURAT ---
 $pdf->SetFont('Times', 'BU', 14);
 $pdf->Cell(0, 10, 'SURAT BUKTI KELULUSAN', 0, 1, 'C');
 $pdf->SetFont('Times', '', 11);
 $pdf->Cell(0, 6, 'Nomor: ' . $noSurat, 0, 1, 'C');
 $pdf->Cell(0, 6, $namaSekolah . ', ' . $tglSurat, 0, 1, 'C');
 $pdf->Ln(10);

// --- PEMBUKA ---
 $pdf->SetFont('Times', '', 12);
 $pdf->MultiCell(0, 7, 'Yang bertanda tangan di bawah ini, Kepala ' . $namaSekolah . ', dengan ini menerangkan bahwa:', 0, 'J');
 $pdf->Ln(4);

// --- TABEL DATA SISWA ---
 $pdf->SetFont('Times', '', 12);
 $w1 = 58; // lebar kolom label
 $w2 = 102; // lebar kolom isi

// Helper: baris normal
function rowNormal($pdf, $label, $value, $w1, $w2) {
    $pdf->Cell($w1, 9, $label, 'LTB', 0, 'L');
    $pdf->Cell($w2, 9, ': ' . $value, 'RTB', 1, 'L');
}

rowNormal($pdf, 'Nama Lengkap', $siswa['nama_lengkap'], $w1, $w2);
rowNormal($pdf, 'NISN', $siswa['nisn'], $w1, $w2);
rowNormal($pdf, 'Tempat, Tgl Lahir', $tglLahir, $w1, $w2);
rowNormal($pdf, 'Jenis Kelamin', $siswa['jenis_kelamin'], $w1, $w2);
rowNormal($pdf, 'Asal Sekolah', $asalSekolah, $w1, $w2);

// Baris Alamat (bisa multi-line)
 $pdf->SetFont('Times', '', 11);
 $addrText = ': ' . $alamatSiswa;
// Hitung kebutuhan baris
 $testW = $w2 - 4;
 $numCharsPerLine = floor($testW / $pdf->GetStringWidth('x'));
if ($numCharsPerLine < 1) $numCharsPerLine = 1;
 $numLines = max(1, ceil(strlen($addrText) / $numCharsPerLine));
 $addrH = max(9, $numLines * 5.5 + 2);

 $pdf->SetFont('Times', '', 12);
 $pdf->Cell($w1, $addrH, 'Alamat', 'LTB', 0, 'L');
 $xAddr = $pdf->GetX();
 $yAddr = $pdf->GetY();
 $pdf->Rect($xAddr, $yAddr, $w2, $addrH);
 $pdf->SetFont('Times', '', 11);
 $pdf->SetXY($xAddr + 2, $yAddr + 2);
 $pdf->MultiCell($w2 - 4, 5.5, $addrText, 0, 'L');
 $pdf->SetXY(25, $yAddr + $addrH);
 $pdf->Ln(8);

// --- PERNYATAAN ---
 $pdf->SetFont('Times', '', 12);
 $pdf->MultiCell(0, 7, 'Berdasarkan hasil seleksi Penerimaan Peserta Didik Baru (PPDB) Tahun Pelajaran 2025/2026, peserta tersebut di atas dinyatakan LULUS dan berhak untuk melaksanakan DAFTAR ULANG sesuai dengan jadwal yang telah ditentukan oleh panitia.', 0, 'J');
 $pdf->Ln(3);

 $pdf->SetFont('Times', 'I', 10);
 $pdf->SetTextColor(80, 80, 80);
 $pdf->MultiCell(0, 6, 'Surat bukti ini diterbitkan secara resmi oleh sistem E-SPMB ' . $namaSekolah . ' dan dapat digunakan sebagai syarat administrasi daftar ulang.', 0, 'J');
 $pdf->SetTextColor(0, 0, 0);
 $pdf->Ln(20);

// --- TANDA TANGAN ---
 $kotaTtd = explode(',', $alamatSekolah)[0] ?? $namaSekolah;
 $pdf->SetFont('Times', '', 12);
 $pdf->Cell(0, 6, trim($kotaTtd) . ', ' . $tglSurat, 0, 1, 'R');
 $pdf->Cell(0, 6, 'Kepala Sekolah,', 0, 1, 'R');
 $pdf->Ln(28);

 $pdf->SetFont('Times', 'BU', 12);
 $pdf->Cell(0, 7, $kepsek, 0, 1, 'R');
 $pdf->SetFont('Times', '', 11);
 $pdf->Cell(0, 6, 'NIP. ' . $nipKepsek, 0, 1, 'R');

// ==========================================
// === OUTPUT PDF ===
// ==========================================
 $filename = 'Bukti_Kelulusan_' . str_replace([' ', '/', '\\'], '_', $siswa['nama_lengkap']) . '.pdf';
 $pdf->Output($filename, 'D');