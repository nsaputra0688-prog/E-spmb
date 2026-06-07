<?php
// ==========================================
// === KEAMANAN SESSION & KONEKSI         ===
// ==========================================
ini_set('session.use_strict_mode', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_httponly', 1);

session_start();

header("X-Frame-Options: SAMEORIGIN");
header("X-Content-Type-Options: nosniff");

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

 $nama_siswa_login = $_SESSION['nama_lengkap'];
 $nisn_siswa_login = $_SESSION['nisn'];

// ==========================================
// === AMBIL DATA SISWA DARI DATABASE     ===
// ==========================================
 $siswa = null;
 $pendidikan = null;
 $ortu = null;
 $berkas = null;
 $status_formulir = 'Belum Mengisi'; // Default jika belum ada record sama sekali
 $status_verifikasi = 'Belum';
 $catatan_verifikasi = '';

 $stmtCek = $koneksi->prepare("SELECT * FROM data_siswa WHERE nisn = ?");
 $stmtCek->bind_param("s", $nisn_siswa_login);
 $stmtCek->execute();
 $resCek = $stmtCek->get_result();

if ($resCek && $resCek->num_rows > 0) {
    $siswa = $resCek->fetch_assoc();
    $id_siswa_db = (int)$siswa['id_siswa'];
    $status_verifikasi = $siswa['status_verifikasi'] ?? 'Belum';
    $catatan_verifikasi = $siswa['catatan_verifikasi'] ?? '';

    // Cek kelengkapan formulir (sama seperti logika di beranda)
    $field_wajib = ['nama_lengkap', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'alamat', 'minat_jurusan'];
    $lengkap = true;
    foreach ($field_wajib as $field) {
        if (empty($siswa[$field])) { $lengkap = false; break; }
    }
    $status_formulir = $lengkap ? 'Lengkap' : 'Belum Lengkap';

    // Ambil data pendidikan
    $resPend = $koneksi->query("SELECT * FROM pendidikan_siswa WHERE id_siswa = $id_siswa_db");
    if ($resPend && $resPend->num_rows > 0) $pendidikan = $resPend->fetch_assoc();

    // Ambil data ortu
    $resOrtu = $koneksi->query("SELECT * FROM data_orang_tua WHERE id_siswa = $id_siswa_db");
    if ($resOrtu && $resOrtu->num_rows > 0) $ortu = $resOrtu->fetch_assoc();

    // Ambil data berkas
    $resBerkas = $koneksi->query("SELECT * FROM berkas_siswa WHERE id_siswa = $id_siswa_db");
    if ($resBerkas && $resBerkas->num_rows > 0) $berkas = $resBerkas->fetch_assoc();
}
 $stmtCek->close();

// Mapping status untuk tampilan UI
 $status_config = [];
if (!$siswa) {
    $status_config = [
        'icon' => 'ph-pencil-simple', 'color' => 'blue', 'bg' => 'bg-blue-50 border-blue-200 text-blue-800',
        'title' => 'Belum Mengisi Formulir', 'desc' => 'Anda belum mengisi data formulir pendaftaran. Silakan isi segera.'
    ];
} elseif ($status_formulir == 'Belum Lengkap') {
    $status_config = [
        'icon' => 'ph-warning', 'color' => 'orange', 'bg' => 'bg-orange-50 border-orange-200 text-orange-800',
        'title' => 'Data Belum Lengkap', 'desc' => 'Data formulir Anda masih ada yang kosong. Lengkapi segera agar bisa diverifikasi.'
    ];
} elseif ($status_verifikasi == 'Lulus') {
    $status_config = [
        'icon' => 'ph-check-circle', 'color' => 'green', 'bg' => 'bg-green-50 border-green-200 text-green-800',
        'title' => 'Selamat! Anda Dinyatakan LULUS', 'desc' => 'Anda resmi diterima sebagai siswa baru. Silakan lakukan daftar ulang sesuai jadwal.'
    ];
} elseif ($status_verifikasi == 'Ditolak') {
    $status_config = [
        'icon' => 'ph-x-circle', 'color' => 'red', 'bg' => 'bg-red-50 border-red-200 text-red-800',
        'title' => 'Mohon Maaf, Anda Belum Lolos Seleksi', 'desc' => 'Pendaftaran Anda ditolak. Silakan cek catatan dari panitia di bawah ini.'
    ];
} else {
    $status_config = [
        'icon' => 'ph-hourglass', 'color' => 'yellow', 'bg' => 'bg-yellow-50 border-yellow-200 text-yellow-800',
        'title' => 'Menunggu Verifikasi Panitia', 'desc' => 'Data Anda sudah lengkap dan sedang dalam proses peninjauan oleh Panitia PPDB.'
    ];
}

// Direktori berkas
 $dir_map = [
    'scan_pas_foto' => 'uploads/scan_pas_foto/', 'scan_kk' => 'uploads/scan_kk/',
    'scan_ijazah' => 'uploads/scan_ijazah/', 'scan_skhu' => 'uploads/scan_skhu/',
    'scan_kip' => 'uploads/scan_kip/', 'scan_ktp_ayah' => 'uploads/scan_ktp_ayah/',
    'scan_ktp_ibu' => 'uploads/scan_ktp_ibu/', 'scan_pkh' => 'uploads/scan_pkh/'
];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Status Pendaftaran - SPMB</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.0.3/src/regular/style.css">
    <style>
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }
        :root {
            --bg: #F8FAFC; --card: #FFFFFF; --border: #E2E8F0;
            --fg: #1E293B; --muted: #64748B; --accent: #0284C7; --accent-hover: #0369A1;
        }
        body { font-family: 'Inter', sans-serif; background: var(--bg); color: var(--fg); min-height: 100vh; }
        
        .top-bar { background: var(--card); border-bottom: 1px solid var(--border); padding: 16px 24px; display: flex; justify-content: space-between; align-items: center; }
        .top-bar h1 { font-size: 16px; font-weight: 800; color: var(--accent); }
        .top-bar a { font-size: 12px; color: var(--muted); text-decoration: none; font-weight: 600; display: flex; align-items: center; gap: 4px; }
        .top-bar a:hover { color: var(--accent); }

        .container { max-width: 900px; margin: 32px auto; padding: 0 16px; }

        .status-card { border: 1px solid; border-radius: 16px; padding: 24px; display: flex; gap: 20px; align-items: flex-start; margin-bottom: 24px; }
        .status-icon { font-size: 48px; line-height: 1; flex-shrink: 0; }
        .status-icon.blue { color: #3B82F6; } .status-icon.orange { color: #F97316; }
        .status-icon.yellow { color: #EAB308; } .status-icon.green { color: #22C55E; } .status-icon.red { color: #EF4444; }
        
        .status-title { font-size: 18px; font-weight: 800; margin-bottom: 4px; }
        .status-desc { font-size: 13px; line-height: 1.5; }
        
        .note-box { background: #FEF2F2; border: 1px solid #FECACA; border-radius: 10px; padding: 16px; margin-top: 12px; color: #991B1B; font-size: 13px; }
        .note-box strong { display: block; margin-bottom: 4px; color: #B91C1C; }

        .btn { padding: 10px 20px; border-radius: 10px; font-family: inherit; font-size: 13px; font-weight: 700; cursor: pointer; border: none; transition: all 0.2s; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
        .btn-primary { background: var(--accent); color: white; }
        .btn-primary:hover { background: var(--accent-hover); }
        .btn-success { background: #059669; color: white; }
        .btn-success:hover { background: #047857; }
        .action-bar { margin-top: 16px; display: flex; gap: 10px; flex-wrap: wrap; }

        /* Detail Cards */
        .detail-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        @media (max-width: 768px) { .detail-grid { grid-template-columns: 1fr; } }
        
        .detail-card { background: var(--card); border: 1px solid var(--border); border-radius: 16px; overflow: hidden; }
        .detail-header { padding: 14px 20px; border-bottom: 1px solid var(--border); background: #F8FAFC; display: flex; align-items: center; gap: 8px; }
        .detail-header i { color: var(--accent); font-size: 18px; }
        .detail-header h3 { font-size: 14px; font-weight: 700; color: var(--fg); }
        .detail-body { padding: 16px 20px; }
        
        .data-row { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px dashed var(--border); font-size: 13px; }
        .data-row:last-child { border-bottom: none; }
        .data-label { color: var(--muted); font-weight: 500; }
        .data-value { color: var(--fg); font-weight: 600; text-align: right; max-width: 60%; word-wrap: break-word; }
        .data-value.empty { color: #EF4444; font-style: italic; font-weight: 400; }

        /* Berkas List */
        .berkas-item { display: flex; align-items: center; gap: 10px; padding: 10px 0; border-bottom: 1px dashed var(--border); font-size: 13px; }
        .berkas-item:last-child { border-bottom: none; }
        .berkas-icon { width: 32px; height: 32px; background: #F1F5F9; border-radius: 8px; display: flex; align-items: center; justify-content: center; color: var(--muted); }
        .berkas-icon.uploaded { background: #ECFDF5; color: #059669; }
        .berkas-info { flex: 1; }
        .berkas-status { font-size: 11px; font-weight: 600; }
        .status-uploaded { color: #059669; }
        .status-missing { color: #EF4444; }
    </style>
</head>
<body>

    <div class="top-bar">
        <h1><i class="ph ph-chart-bar" style="font-size:20px;"></i> Dashboard Status Pendaftaran</h1>
        <a href="beranda_siswa"><i class="ph ph-arrow-left"></i> Kembali ke Beranda</a>
    </div>

    <div class="container">

        <!-- Status Utama -->
        <div class="status-card <?= $status_config['bg'] ?>">
            <div class="status-icon <?= $status_config['color'] ?>">
                <i class="ph <?= $status_config['icon'] ?>"></i>
            </div>
            <div style="flex: 1;">
                <div class="status-title"><?= $status_config['title'] ?></div>
                <div class="status-desc"><?= $status_config['desc'] ?></div>
                
                <?php if ($status_verifikasi == 'Ditolak' && !empty($catatan_verifikasi)): ?>
                    <div class="note-box">
                        <strong><i class="ph ph-megaphone-simple"></i> Catatan Penolakan dari Panitia:</strong>
                        <?= nl2br(htmlspecialchars($catatan_verifikasi)) ?>
                    </div>
                <?php endif; ?>

                <div class="action-bar">
                    <?php if (!$siswa || $status_formulir == 'Belum Lengkap'): ?>
                        <a href="pendaftaran_online" class="btn btn-primary"><i class="ph ph-pencil-simple"></i> Isi/Lengkapi Formulir</a>
                    <?php endif; ?>
                    <?php if ($status_verifikasi == 'Lulus'): ?>
                        <a href="cetak_bukti" class="btn btn-success" target="_blank"><i class="ph ph-printer"></i> Cetak Bukti Lulus</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if ($siswa): ?>
        <!-- Detail Data Yang Sudah Diisi -->
        <div class="detail-grid">
            
            <!-- Data Diri -->
            <div class="detail-card">
                <div class="detail-header">
                    <i class="ph ph-user-circle"></i>
                    <h3>Data Diri</h3>
                </div>
                <div class="detail-body">
                    <?php 
                    $data_diri = [
                        'Nama Lengkap' => $siswa['nama_lengkap'], 'NISN' => $siswa['nisn'], 
                        'Jenis Kelamin' => $siswa['jenis_kelamin'], 'Tempat Lahir' => $siswa['tempat_lahir'],
                        'Tanggal Lahir' => $siswa['tanggal_lahir'] ? date('d M Y', strtotime($siswa['tanggal_lahir'])) : '',
                        'Alamat' => $siswa['alamat'], 'Kecamatan' => $siswa['kecamatan'],
                        'Kabupaten' => $siswa['kabupaten'], 'Provinsi' => $siswa['provinsi'],
                        'Gol. Darah' => $siswa['golongan_darah'], 'Anak Ke' => $siswa['anak_ke']
                    ];
                    foreach($data_diri as $label => $val):
                    ?>
                    <div class="data-row">
                        <span class="data-label"><?= $label ?></span>
                        <span class="data-value <?= empty($val) ? 'empty' : '' ?>"><?= !empty($val) ? htmlspecialchars($val) : 'Belum diisi' ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Pendidikan -->
            <div class="detail-card">
                <div class="detail-header">
                    <i class="ph ph-graduation-cap"></i>
                    <h3>Riwayat Pendidikan</h3>
                </div>
                <div class="detail-body">
                    <?php 
                    $data_pend = [
                        'Asal Sekolah' => $pendidikan['asal_sekolah'] ?? '', 'Nama Sekolah' => $pendidikan['nama_sekolah'] ?? '',
                        'Alamat Sekolah' => $pendidikan['alamat_sekolah'] ?? '', 'No. Ijazah/SKHU' => $pendidikan['no_ijazah_skhu'] ?? ''
                    ];
                    foreach($data_pend as $label => $val):
                    ?>
                    <div class="data-row">
                        <span class="data-label"><?= $label ?></span>
                        <span class="data-value <?= empty($val) ? 'empty' : '' ?>"><?= !empty($val) ? htmlspecialchars($val) : 'Belum diisi' ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Orang Tua -->
            <div class="detail-card">
                <div class="detail-header">
                    <i class="ph ph-users-three"></i>
                    <h3>Data Orang Tua</h3>
                </div>
                <div class="detail-body">
                    <?php 
                    $data_ortu = [
                        'Nama Ayah' => $ortu['nama_ayah'] ?? '', 'Pekerjaan Ayah' => $ortu['pekerjaan_ayah'] ?? '',
                        'Nama Ibu' => $ortu['nama_ibu'] ?? '', 'Pekerjaan Ibu' => $ortu['pekerjaan_ibu'] ?? '',
                        'No. HP / WA' => $ortu['nomor_hp'] ?? '', 'Alamat Ortu' => $ortu['alamat_ortu'] ?? ''
                    ];
                    foreach($data_ortu as $label => $val):
                    ?>
                    <div class="data-row">
                        <span class="data-label"><?= $label ?></span>
                        <span class="data-value <?= empty($val) ? 'empty' : '' ?>"><?= !empty($val) ? htmlspecialchars($val) : 'Belum diisi' ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Berkas -->
            <div class="detail-card">
                <div class="detail-header">
                    <i class="ph ph-file-archive"></i>
                    <h3>Berkas Unggahan</h3>
                </div>
                <div class="detail-body">
                    <?php 
                    $berkas_labels = [
                        'scan_pas_foto' => 'Pas Foto', 'scan_kk' => 'Kartu Keluarga', 
                        'scan_ijazah' => 'Ijazah/SKHU', 'scan_skhu' => 'Surat Keterangan Hasil Ujian',
                        'scan_kip' => 'Kartu Indonesia Pintar', 'scan_ktp_ayah' => 'KTP Ayah',
                        'scan_ktp_ibu' => 'KTP Ibu', 'scan_pkh' => 'Kartu PKH'
                    ];
                    foreach($berkas_labels as $field => $label):
                        $is_uploaded = !empty($berkas[$field]);
                    ?>
                    <div class="berkas-item">
                        <div class="berkas-icon <?= $is_uploaded ? 'uploaded' : '' ?>">
                            <i class="ph <?= $is_uploaded ? 'ph-check-circle' : 'ph-warning-circle' ?>"></i>
                        </div>
                        <div class="berkas-info">
                            <div style="font-weight:600; color:var(--fg);"><?= $label ?></div>
                            <?php if($is_uploaded): ?>
                                <div class="berkas-status status-uploaded">✓ Terupload: <?= htmlspecialchars(basename($berkas[$field])) ?></div>
                            <?php else: ?>
                                <div class="berkas-status status-missing">Belum diupload</div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

        </div>
        <?php endif; ?>

    </div>

</body>
</html>