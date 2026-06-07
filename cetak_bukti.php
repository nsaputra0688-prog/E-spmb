<?php
// ==========================================
// === KEAMANAN SESSION & KONEKSI         ===
// ==========================================
ini_set('session.use_strict_mode', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_httponly', 1);

session_start();

 $host     = "127.0.0.1";
 $user     = "root";
 $password = "";
 $database = "e_spmb";

 $koneksi = new mysqli($host, $user, $password, $database);
if ($koneksi->connect_error) {
    die("Koneksi Gagal: " . $koneksi->connect_error);
}
 $koneksi->set_charset("utf8mb4");

// === CEK LOGIN ===
if (!isset($_SESSION['id_akun']) || empty($_SESSION['id_akun'])) {
    header("Location: login_siswa");
    exit;
}

 $nisn_siswa_login = $_SESSION['nisn'];

// ==========================================
// === AMBIL DATA SEKOLAH & KOP SURAT     ===
// ==========================================
 $sekolah = null;
 $resSek = $koneksi->query("SELECT * FROM data_sekolah LIMIT 1");
if ($resSek && $resSek->num_rows > 0) {
    $sekolah = $resSek->fetch_assoc();
}

 $kop_img = "";
 $resKop = $koneksi->query("SELECT uplod_kop_surat FROM kop_surat ORDER BY id_kop_surat DESC LIMIT 1");
if ($resKop && $resKop->num_rows > 0) {
    $rowKop = $resKop->fetch_assoc();
    $path_kop = "uploads/kop_surat/";
    if (!empty($rowKop['uplod_kop_surat']) && file_exists($path_kop . basename($rowKop['uplod_kop_surat']))) {
        $kop_img = $path_kop . basename($rowKop['uplod_kop_surat']);
    }
}

 $ttd_img = "";
 $resTtd = $koneksi->query("SELECT uplod_ttd FROM cap_ttd_kepsek ORDER BY id_ttd_cap DESC LIMIT 1");
if ($resTtd && $resTtd->num_rows > 0) {
    $rowTtd = $resTtd->fetch_assoc();
    $path_ttd = "uploads/uplod_ttd/";
    if (!empty($rowTtd['uplod_ttd']) && file_exists($path_ttd . basename($rowTtd['uplod_ttd']))) {
        $ttd_img = $path_ttd . basename($rowTtd['uplod_ttd']);
    }
}

// ==========================================
// === AMBIL DATA SISWA & CEK STATUS LULUS ===
// ==========================================
 $siswa = null;
 $pendidikan = null;
 $ortu = null;
 $foto_siswa = "";

 $stmtCek = $koneksi->prepare("SELECT * FROM data_siswa WHERE nisn = ?");
 $stmtCek->bind_param("s", $nisn_siswa_login);
 $stmtCek->execute();
 $resCek = $stmtCek->get_result();

if ($resCek && $resCek->num_rows > 0) {
    $siswa = $resCek->fetch_assoc();
    
    if ($siswa['status_verifikasi'] !== 'Lulus') {
        echo "<script>alert('Maaf, Anda belum dinyatakan LULUS.'); window.location='status_siswa';</script>";
        exit;
    }

    $id_siswa_db = (int)$siswa['id_siswa'];

    $resPend = $koneksi->query("SELECT * FROM pendidikan_siswa WHERE id_siswa = $id_siswa_db");
    if ($resPend && $resPend->num_rows > 0) $pendidikan = $resPend->fetch_assoc();

    $resOrtu = $koneksi->query("SELECT * FROM data_orang_tua WHERE id_siswa = $id_siswa_db");
    if ($resOrtu && $resOrtu->num_rows > 0) $ortu = $resOrtu->fetch_assoc();

    $resFoto = $koneksi->query("SELECT scan_pas_foto FROM berkas_siswa WHERE id_siswa = $id_siswa_db");
    if ($resFoto && $resFoto->num_rows > 0) {
        $rowFoto = $resFoto->fetch_assoc();
        $path_foto = "uploads/scan_pas_foto/";
        if (!empty($rowFoto['scan_pas_foto']) && file_exists($path_foto . basename($rowFoto['scan_pas_foto']))) {
            $foto_siswa = $path_foto . basename($rowFoto['scan_pas_foto']);
        }
    }
} else {
    echo "<script>alert('Data siswa tidak ditemukan.'); window.location='beranda_siswa';</script>";
    exit;
}
 $stmtCek->close();

function tgl_indo($tanggal) {
    $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $pecah = explode('-', $tanggal);
    return $pecah[2] . ' ' . $bulan[(int)$pecah[1]] . ' ' . $pecah[0];
}

 $nama_jurusan = '-';
if (!empty($siswa['minat_jurusan'])) {
    $id_jur = (int)$siswa['minat_jurusan'];
    $resJur = $koneksi->query("SELECT nama_jurusan FROM data_jurusan WHERE id_jurusan = $id_jur");
    if ($resJur && $resJur->num_rows > 0) {
        $nama_jurusan = $resJur->fetch_assoc()['nama_jurusan'];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bukti Kelulusan - <?= htmlspecialchars($siswa['nama_lengkap']) ?></title>
    <style>
        /* === RESET & BASE === */
        body { 
            font-family: 'Times New Roman', Times, serif; 
            background: #e2e8f0; 
            color: #000; 
            margin: 0; padding: 0; 
            font-size: 12pt; 
            line-height: 1.4;
        }

        /* === DEFAULT: A4 PRINT LAYOUT === */
        .page { 
            width: 210mm; 
            min-height: 297mm; 
            padding: 1.5cm 2.5cm 1.5cm 3.5cm; 
            margin: 20px auto; 
            background: white; 
            box-shadow: 0 4px 20px rgba(0,0,0,0.15); 
            position: relative;
            box-sizing: border-box;
        }

        .kop-surat { text-align: center; margin-bottom: 5px; }
        .kop-surat img { width: 100%; max-height: 90px; object-fit: contain; display: block; }
        
        .separator { border-bottom: 2.5px solid #000; margin-top: 5px; margin-bottom: 15px; position: relative; }
        .separator::after { content: ''; position: absolute; bottom: -2px; left: 0; width: 100%; border-bottom: 1px solid #000; }

        .title { text-align: center; margin-bottom: 12px; }
        .title h2 { font-size: 12pt; text-decoration: underline; margin: 0 0 2px; font-weight: bold; letter-spacing: 2px; }
        .title p { font-size: 10pt; margin: 0; }

        /* Pas Foto (Default Float Right untuk Print) */
        .pas-foto-box { 
            float: right; 
            margin: 0 0 10px 15px; 
            width: 2.8cm; 
            height: 3.8cm; 
            border: 2px solid #000; 
            padding: 2px; 
            background: #fff;
            box-sizing: border-box;
        }
        .pas-foto-box img { width: 100%; height: 100%; object-fit: cover; display: block; }

        .content p { text-align: justify; margin-bottom: 8px; text-indent: 1.2cm; font-size: 12pt; }
        .content p.no-indent { text-indent: 0; }

        .data-table { width: auto; border-collapse: collapse; margin: 5px 0 10px 0; }
        .data-table td { padding: 2px 5px 2px 0; vertical-align: top; font-size: 12pt; }
        .data-table .col-label { width: 3.5cm; }
        .data-table .col-sep { width: 0.5cm; }

        .daftar-ulang-box {
            clear: both; 
            border: 2px solid #000;
            padding: 8px 12px;
            margin: 15px 0 5px;
            border-radius: 4px;
        }
        .daftar-ulang-box h4 { margin: 0 0 5px 0; font-size: 11pt; text-transform: uppercase; text-align: center; letter-spacing: 1px; }
        .daftar-ulang-box ul { margin: 0; padding-left: 20px; font-size: 10pt; }
        .daftar-ulang-box ul li { margin-bottom: 3px; }

        /* TTD Default (Rata Kanan untuk Print) */
        .signature-section { margin-top: 15px; text-align: right; width: 50%; margin-left: auto; position: relative; }
        .signature-location { margin-bottom: 3px; font-size: 11pt; }
        .signature-title { font-size: 11pt; margin-bottom: 5px; font-weight: bold; }
        
        .signature-box { 
            position: relative; 
            min-height: 60px; 
            display: flex; 
            align-items: flex-end; 
            justify-content: flex-end; 
        }
        .ttd-img { 
            position: absolute; 
            bottom: 0; right: 5px; 
            width: 110px; height: auto; opacity: 0.85; z-index: 1; 
        }
        .signature-name { position: relative; z-index: 2; font-weight: bold; text-decoration: underline; font-size: 11pt; }
        .signature-nip { position: relative; z-index: 2; font-size: 10pt; }

        .footer-note { font-size: 8pt; text-align: center; font-style: italic; color: #444; margin-top: 15px; }

        /* Tombol Aksi */
        .print-btn-container { text-align: center; margin: 20px auto; width: 210mm; display: flex; justify-content: center; gap: 10px; }
        .btn-print { 
            background: #0284C7; color: white; border: none; padding: 12px 25px; 
            font-family: sans-serif; font-size: 14px; font-weight: bold; border-radius: 8px; 
            cursor: pointer; box-shadow: 0 4px 6px rgba(0,0,0,0.1); transition: background 0.2s;
        }
        .btn-print:hover { background: #0369A1; }
        .btn-back { 
            background: white; color: #64748B; border: 1px solid #CBD5E1; padding: 12px 25px; 
            font-family: sans-serif; font-size: 14px; font-weight: bold; border-radius: 8px; 
            cursor: pointer; text-decoration: none; display: inline-block;
        }

        /* ======================================================= */
        /* === RESPONSIF MOBILE (Lebar Layar < 800px)           === */
        /* ======================================================= */
        @media screen and (max-width: 800px) {
            body { background: white; }
            
            .page { 
                width: 100%; 
                min-height: auto; 
                height: auto;
                padding: 20px 15px; 
                margin: 0; 
                box-shadow: none; 
            }

            .print-btn-container { 
                width: 100%; 
                flex-direction: column; 
                padding: 0 15px; 
                box-sizing: border-box; 
                margin: 15px auto;
            }
            .btn-back, .btn-print { width: 100%; text-align: center; display: block; }

            /* Foto Pindah ke Tengah Atas di Mobile */
            .pas-foto-box { 
                float: none; 
                display: block; 
                margin: 0 auto 15px auto; 
                width: 100px; 
                height: 130px; 
            }

            .data-table { width: 100%; }
            .data-table .col-label { width: 40%; }
            .data-table td { font-size: 11pt; }

            .content p { font-size: 11pt; text-indent: 0.8cm; }

            /* TTD Pindah Rata Kiri di Mobile */
            .signature-section { 
                width: 100%; 
                margin-left: 0; 
                text-align: left; 
                margin-top: 20px; 
            }
            .signature-box { justify-content: flex-start; }
            .ttd-img { right: auto; left: 0; }
        }

        /* ======================================================= */
        /* === CSS KHUSUS CETAK (Force Kembali ke A4 Layout)    === */
        /* ======================================================= */
        @media print {
            body { background: white !important; }
            
            /* Paksa kembali ke format A4 walau dibuka di HP */
            .page { 
                width: 210mm !important; 
                min-height: 297mm !important; 
                padding: 1.5cm 2.5cm 1.5cm 3.5cm !important; 
                margin: 0 !important; 
                box-shadow: none !important; 
            }
            
            /* Pas Foto kembali ke Kanan */
            .pas-foto-box { 
                float: right !important; 
                margin: 0 0 10px 15px !important; 
                width: 2.8cm !important; 
                height: 3.8cm !important; 
            }

            /* TTD kembali ke Kanan */
            .signature-section { 
                width: 50% !important; 
                margin-left: auto !important; 
                text-align: right !important; 
            }
            .signature-box { justify-content: flex-end !important; }
            .ttd-img { right: 5px !important; left: auto !important; }

            /* Hilangkan Tombol */
            .print-btn-container { display: none !important; }

            * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
        }
    </style>
</head>
<body>

    <!-- Tombol Aksi Luar Halaman Cetak -->
    <div class="print-btn-container no-print">
        <a href="status_siswa" class="btn-back">← Kembali</a>
        <button onclick="window.print()" class="btn-print">🖨️ Cetak Bukti</button>
    </div>

    <div class="page">
        
        <!-- KOP SURAT -->
        <div class="kop-surat">
            <?php if (!empty($kop_img)): ?>
                <img src="<?= htmlspecialchars($kop_img) ?>" alt="Kop Surat">
            <?php elseif ($sekolah): ?>
                <h2 style="margin:0; font-size:12pt; letter-spacing:1px;">YAYASAN PENDIDIKAN HARAPAN BANGSA</h2>
                <h1 style="margin:0; font-size:16pt; text-transform:uppercase; letter-spacing:2px;"><?= htmlspecialchars($sekolah['nama_sekolah']) ?></h1>
                <p style="margin:2px 0 0; font-size:9pt;">NPSN: <?= htmlspecialchars($sekolah['npsn']) ?> | Akreditasi: <?= htmlspecialchars($sekolah['status_akreditasi'] ?? '-') ?></p>
                <p style="margin:0; font-size:9pt;"><?= htmlspecialchars($sekolah['alamat_sekolah']) ?>, Kec. <?= htmlspecialchars($sekolah['kecamatan']) ?>, <?= htmlspecialchars($sekolah['kabupaten']) ?></p>
            <?php else: ?>
                <h1 style="margin:0;">KOP SURAT SEKOLAH</h1>
            <?php endif; ?>
        </div>
        
        <div class="separator"></div>

        <!-- PAS FOTO -->
        <?php if (!empty($foto_siswa)): ?>
        <div class="pas-foto-box">
            <img src="<?= htmlspecialchars($foto_siswa) ?>" alt="Pas Foto">
        </div>
        <?php else: ?>
        <div class="pas-foto-box" style="display:flex; align-items:center; justify-content:center; font-family:sans-serif; font-size:8pt; color:#999; text-align:center;">
            Pas Foto<br>3x4
        </div>
        <?php endif; ?>

        <!-- JUDUL SURAT -->
        <div class="title">
            <h2>SURAT KETERANGAN LULUS</h2>
            <p>Nomor: ______/SKL/SPMB/<?= htmlspecialchars($sekolah['npsn'] ?? date('Y')) ?>/<?= date('Y') ?></p>
        </div>

        <!-- ISI SURAT -->
        <div class="content">
            <p>Yang bertanda tangan di bawah ini, Kepala <?= htmlspecialchars($sekolah['nama_sekolah'] ?? 'Sekolah') ?>, dengan ini menerangkan bahwa:</p>
            
            <table class="data-table">
                <tr>
                    <td class="col-label">Nama Lengkap</td>
                    <td class="col-sep">:</td>
                    <td><strong><?= htmlspecialchars($siswa['nama_lengkap']) ?></strong></td>
                </tr>
                <tr>
                    <td>NISN</td>
                    <td>:</td>
                    <td><?= htmlspecialchars($siswa['nisn']) ?></td>
                </tr>
                <tr>
                    <td>Tempat, Tgl Lahir</td>
                    <td>:</td>
                    <td><?= htmlspecialchars($siswa['tempat_lahir']) ?>, <?= tgl_indo($siswa['tanggal_lahir']) ?></td>
                </tr>
                <tr>
                    <td>Jenis Kelamin</td>
                    <td>:</td>
                    <td><?= htmlspecialchars($siswa['jenis_kelamin']) ?></td>
                </tr>
                <tr>
                    <td>Asal Sekolah</td>
                    <td>:</td>
                    <td><?= htmlspecialchars($pendidikan['nama_sekolah'] ?? '-') ?></td>
                </tr>
                <tr>
                    <td>Nama Orang Tua</td>
                    <td>:</td>
                    <td><?= htmlspecialchars($ortu['nama_ayah'] ?? '-') ?></td>
                </tr>
                <tr>
                    <td>Alamat Siswa</td>
                    <td>:</td>
                    <td><?= htmlspecialchars($siswa['alamat']) ?>, Kec. <?= htmlspecialchars($siswa['kecamatan']) ?>, <?= htmlspecialchars($siswa['kabupaten']) ?></td>
                </tr>
                <tr>
                    <td>Diterima di Jurusan</td>
                    <td>:</td>
                    <td><strong><?= htmlspecialchars($nama_jurusan) ?></strong></td>
                </tr>
            </table>

            <p>Telah dinyatakan <strong>LULUS SELEKSI</strong> dan diterima sebagai <strong>Peserta Didik Baru</strong> pada <?= htmlspecialchars($sekolah['nama_sekolah'] ?? 'Sekolah') ?> Tahun Pelajaran <?= date('Y') ?>/<?= date('Y', strtotime('+1 year')) ?>.</p>

            <!-- KOTAK DAFTAR ULANG -->
            <div class="daftar-ulang-box">
                <h4><i>Keterangan Daftar Ulang</i></h4>
                <ul>
                    <li>Calon siswa wajib melakukan <strong>Daftar Ulang</strong> di sekolah dengan membawa Surat Keterangan Lulus ini (<em>cetak asli</em>).</li>
                    <li>Membawa berkas asli (Ijazah/SKHU, KK, KTP Orang Tua, Pas Foto 3x4 4 lembar).</li>
                    <li>Batas akhir Daftar Ulang sesuai dengan jadwal yang ditentukan Panitia PPDB.</li>
                </ul>
            </div>

            <p>Demikian surat keterangan ini diberikan untuk dapat dipergunakan sebagaimana mestinya.</p>
        </div>

        <!-- TTD & CAP -->
        <div class="signature-section">
            <div class="signature-location"><?= htmlspecialchars($sekolah['kabupaten'] ?? 'Kabupaten/Kota') ?>, <?= tgl_indo(date('Y-m-d')) ?></div>
            <div class="signature-title">Kepala Sekolah</div>
            
            <div class="signature-box">
                <?php if (!empty($ttd_img)): ?>
                <img src="<?= htmlspecialchars($ttd_img) ?>" class="ttd-img" alt="TTD & Cap">
                <?php endif; ?>
                
                <div>
                    <div class="signature-name"><?= htmlspecialchars($sekolah['kepala_sekolah'] ?? '...........................') ?></div>
                    <div class="signature-nip">NIP. <?= htmlspecialchars($sekolah['nip_npsn_kepsek'] ?? '...........................') ?></div>
                </div>
            </div>
        </div>

        <!-- FOOTER CATATAN -->
        <div class="footer-note">
            Dokumen ini dicetak secara otomatis melalui Sistem Elektronik SPMB <?= htmlspecialchars($sekolah['nama_sekolah'] ?? '') ?> dan sah tanpa tanda tangan basah jika diverifikasi secara digital.
        </div>

    </div>

</body>
</html>