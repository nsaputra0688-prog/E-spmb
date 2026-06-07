<?php
// ==========================================
// === KONEKSI DATABASE ===
// ==========================================
 $host = "127.0.0.1";
 $user = "root";
 $pass = "";
 $db   = "e_spmb";

 $koneksi = new mysqli($host, $user, $pass, $db);
if ($koneksi->connect_error) die("Koneksi gagal: " . $koneksi->connect_error);

// ==========================================
// === CEK KOLOM & TABEL OPSIONAL ===
// ==========================================
 $hasJurusan  = ($koneksi->query("SHOW COLUMNS FROM data_siswa LIKE 'id_jurusan'")->num_rows > 0);
 $hasBerkas   = ($koneksi->query("SHOW TABLES LIKE 'berkas_siswa'")->num_rows > 0);

// ==========================================
// === FUNGSI HELPER: PATH FOTO DARI BERKAS ===
// ==========================================
function getFotoFromBerkas($scan_pas_foto) {
    if (empty($scan_pas_foto)) return null;
    if (file_exists($scan_pas_foto)) return $scan_pas_foto;
    $path1 = "uploads/berkas_siswa/" . $scan_pas_foto;
    if (file_exists($path1)) return $path1;
    $path2 = "uploads/scan_pas_foto/" . $scan_pas_foto;
    if (file_exists($path2)) return $path2;
    return null;
}

// ==========================================
// === AMBIL DATA SEKOLAH ===
// ==========================================
 $sekQ = $koneksi->query("SELECT * FROM data_sekolah ORDER BY id_sekolah ASC LIMIT 1");
 $sekolah = $sekQ->num_rows > 0 ? $sekQ->fetch_assoc() : null;
 $namaSekolah   = $sekolah['nama_sekolah'] ?? "Belum Diatur";
 $npsnSekolah   = $sekolah['npsn'] ?? "-";
 $alamatSekolah = trim(($sekolah['alamat_sekolah'] ?? "-") . ", Desa " . ($sekolah['desa'] ?? "-") . ", Kec. " . ($sekolah['kecamatan'] ?? "-") . ", " . ($sekolah['kabupaten'] ?? "-") . ", " . ($sekolah['provinsi'] ?? "-"), " ,");
 $kotaTtd       = $sekolah['kabupaten'] ?? $namaSekolah;

// ==========================================
// === TAHUN AJARAN AKTIF ===
// ==========================================
 $taQ = $koneksi->query("SELECT * FROM tahun_ajaran WHERE status='Aktif' ORDER BY id_tahun_ajaran DESC LIMIT 1");
if (!$taQ || $taQ->num_rows == 0) {
    $taQ = $koneksi->query("SELECT * FROM tahun_ajaran ORDER BY id_tahun_ajaran DESC LIMIT 1");
}
 $ta = ($taQ && $taQ->num_rows > 0) ? $taQ->fetch_assoc() : null;
 $tahunAjaran = $ta['tahun'] ?? "2025/2026";

// ==========================================
// === BUILD QUERY DINAMIS (FOTO DARI BERKAS_SISWA) ===
// ==========================================
 $cols  = "ds.*, dg.nama_gelombang";
 $joins = " LEFT JOIN data_gelombang dg ON ds.id_gelombang = dg.id_gelombang";

if ($hasBerkas) {
    $cols  .= ", bs.scan_pas_foto";
    $joins .= " LEFT JOIN berkas_siswa bs ON ds.id_siswa = bs.id_siswa";
}
if ($hasJurusan) {
    $cols  .= ", dj.nama_jurusan, dj.kode_jurusan";
    $joins .= " LEFT JOIN data_jurusan dj ON ds.id_jurusan = dj.id_jurusan";
}

 $sqlSiswa   = "SELECT $cols FROM data_siswa ds $joins ORDER BY ds.nama_lengkap ASC";
 $dataSiswa  = $koneksi->query($sqlSiswa);
 $totalSiswa = $dataSiswa ? $dataSiswa->num_rows : 0;

 $totalLulus   = $koneksi->query("SELECT COUNT(*) as c FROM data_siswa WHERE status_verifikasi='Lulus'")->fetch_assoc()['c'];
 $totalBelum   = $koneksi->query("SELECT COUNT(*) as c FROM data_siswa WHERE status_verifikasi='Belum'")->fetch_assoc()['c'];
 $totalDitolak = $koneksi->query("SELECT COUNT(*) as c FROM data_siswa WHERE status_verifikasi='Ditolak'")->fetch_assoc()['c'];

 $dropGelombang = [];
 $dg = $koneksi->query("SELECT DISTINCT dg.id_gelombang, dg.nama_gelombang FROM data_gelombang dg INNER JOIN data_siswa ds ON ds.id_gelombang=dg.id_gelombang ORDER BY dg.id_gelombang ASC");
if ($dg) while ($g = $dg->fetch_assoc()) $dropGelombang[] = $g;

 $dropJurusan = [];
if ($hasJurusan) {
    $dj = $koneksi->query("SELECT id_jurusan, nama_jurusan, kode_jurusan FROM data_jurusan WHERE status='Aktif' ORDER BY nama_jurusan ASC");
    if ($dj) while ($j = $dj->fetch_assoc()) $dropJurusan[] = $j;
}

// ==========================================
// === ENDPOINT JSON (AJAX) ===
// ==========================================
if (isset($_GET['cetak_id'])) {
    header('Content-Type: application/json');
    $id = (int)$_GET['cetak_id'];
    $q  = "SELECT $cols FROM data_siswa ds $joins WHERE ds.id_siswa=$id";
    $ds = $koneksi->query($q)->fetch_assoc();
    if (!$ds) { echo json_encode(['error'=>'Data tidak ditemukan']); exit; }

    $thn       = date('Y');
    $noPeserta = "PPDB-" . $thn . "-" . str_pad($id, 5, '0', STR_PAD_LEFT);

    $fotoPath = null;
    if ($hasBerkas && !empty($ds['scan_pas_foto'])) {
        $fotoPath = getFotoFromBerkas($ds['scan_pas_foto']);
    }

    echo json_encode([
        'siswa'        => $ds,
        'no_peserta'   => $noPeserta,
        'foto_path'    => $fotoPath,
        'tahun_ajaran' => $tahunAjaran,
        'sekolah'      => [
            'nama'  => $namaSekolah,
            'npsn'  => $npsnSekolah,
            'alamat'=> $alamatSekolah,
            'kota'  => $kotaTtd
        ]
    ]);
    exit;
}

if (isset($_GET['cetak_massal'])) {
    header('Content-Type: application/json');
    $ids = explode(',', $_GET['cetak_massal']);
    $results = [];
    foreach ($ids as $id) {
        $id = (int)$id;
        $q  = "SELECT $cols FROM data_siswa ds $joins WHERE ds.id_siswa=$id";
        $ds = $koneksi->query($q)->fetch_assoc();
        if (!$ds) continue;
        $thn       = date('Y');
        $noPeserta = "PPDB-" . $thn . "-" . str_pad($id, 5, '0', STR_PAD_LEFT);

        $fotoPath = null;
        if ($hasBerkas && !empty($ds['scan_pas_foto'])) {
            $fotoPath = getFotoFromBerkas($ds['scan_pas_foto']);
        }

        $results[] = [
            'siswa'        => $ds,
            'no_peserta'   => $noPeserta,
            'foto_path'    => $fotoPath,
            'tahun_ajaran' => $tahunAjaran,
            'sekolah'      => [
                'nama'  => $namaSekolah,
                'npsn'  => $npsnSekolah,
                'alamat'=> $alamatSekolah,
                'kota'  => $kotaTtd
            ]
        ];
    }
    echo json_encode($results);
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Kartu Peserta - E-SPMB</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <style>
        :root { --sidebar-w:300px; --accent:#0d6efd; --sidebar-bg:#fff; --sidebar-text:#2c3e50; --sidebar-hover:#f8f9fa; }
        body { font-family:'Inter',"Roboto",sans-serif; background:#f5f6fa; margin:0; overflow-x:hidden; }
        .sidebar { position:fixed; top:0; left:0; width:var(--sidebar-w); height:100vh; background:var(--sidebar-bg); color:var(--sidebar-text); padding-top:14px; overflow-y:auto; transition:transform .35s ease; z-index:1100; box-shadow:2px 0 20px rgba(0,0,0,.08); border-right:1px solid #e9ecef; }
        .sidebar.closed { transform:translateX(-110%); }
        .sidebar .profile { text-align:center; padding:16px 10px 12px; border-bottom:2px solid #e9ecef; margin-bottom:10px; }
        .sidebar .profile img { width:70px; height:70px; border-radius:50%; border:3px solid var(--accent); }
        .sidebar .profile h5 { margin-top:8px; font-size:15px; color:var(--sidebar-text); font-weight:600; }
        .sidebar a,.sidebar .dropdown-btn { display:block; padding:10px 18px; color:var(--sidebar-text); text-decoration:none; font-size:15px; border:none; background:transparent; width:100%; text-align:left; cursor:pointer; transition:all .3s ease; border-left:3px solid transparent; }
        .sidebar a:hover,.sidebar .dropdown-btn:hover { background:var(--sidebar-hover); color:var(--accent); border-left:3px solid var(--accent); padding-left:22px; }
        .sidebar a.active { background:linear-gradient(90deg,rgba(13,110,253,.1),transparent); color:var(--accent); border-left:3px solid var(--accent); font-weight:600; }
        .sidebar a i,.sidebar .dropdown-btn i { color:var(--accent); }
        .dropdown-container { display:none; padding-left:16px; background:#f8f9fa; border-left:2px solid #e9ecef; margin-left:18px; }
        .dropdown-container a { padding:8px 18px; font-size:14px; color:#495057; display:block; border-left:2px solid transparent; }
        .dropdown-container a:hover { background:#fff; color:var(--accent); border-left:2px solid var(--accent); }
        .dropdown-container a.active { background:#fff; color:var(--accent); border-left:2px solid var(--accent); font-weight:600; }
        .main-content { margin-left:var(--sidebar-w); padding:20px 28px; transition:margin-left .3s ease; min-height:100vh; }
        .navbar { background:linear-gradient(135deg,#fff,#f8f9fa); border-radius:12px; padding:14px 20px; box-shadow:0 4px 15px rgba(0,0,0,.08); margin-bottom:18px; position:sticky; top:10px; z-index:1050; border:1px solid #e9ecef; }
        .sidebar-toggle-btn { position:fixed; top:15px; left:15px; z-index:1200; background:var(--accent); color:#fff; border:none; border-radius:10px; padding:10px 15px; font-size:1.5rem; cursor:pointer; box-shadow:0 6px 20px rgba(13,110,253,.3); display:none; }
        .overlay { display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,.5); z-index:1099; }
        .overlay.show { display:block; }
        #jamWIB { font-family:'Inter',sans-serif; font-size:1rem; background:linear-gradient(135deg,rgba(13,110,253,.1),rgba(13,110,253,.15)); color:var(--accent); padding:8px 14px; border-radius:8px; border:1px solid rgba(13,110,253,.2); font-weight:600; }
        .breadcrumb-custom { background:linear-gradient(135deg,#e7f1ff,#f0f7ff); border:1px solid rgba(13,110,253,.15); border-radius:12px; padding:14px 20px; margin-bottom:20px; }
        .mini-stat { background:#fff; border-radius:14px; padding:20px; box-shadow:0 2px 12px rgba(0,0,0,.06); border:1px solid #e9ecef; display:flex; align-items:center; gap:16px; transition:all .3s; cursor:pointer; }
        .mini-stat:hover { transform:translateY(-4px); box-shadow:0 8px 24px rgba(0,0,0,.1); }
        .mini-stat-icon { width:48px; height:48px; border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:1.3rem; color:#fff; flex-shrink:0; }
        .mini-stat-label { font-size:.78rem; color:#64748b; font-weight:600; text-transform:uppercase; letter-spacing:.3px; }
        .mini-stat-value { font-size:1.4rem; font-weight:800; color:#1e293b; }
        .table-wrapper { background:#fff; border-radius:0 0 12px 12px; box-shadow:0 4px 15px rgba(0,0,0,.08); border:1px solid #e9ecef; border-top:none; overflow:hidden; }
        .table-header-custom { background:linear-gradient(135deg,#6366f1,#4f46e5); color:#fff; padding:14px 20px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; border-radius:12px 12px 0 0; }
        .table thead th { background:#f8f9fa; color:#495057; font-weight:700; font-size:.75rem; text-transform:uppercase; letter-spacing:.5px; padding:12px 14px; border-bottom:2px solid #dee2e6; }
        .table tbody td { padding:12px 14px; vertical-align:middle; font-size:.85rem; color:#334155; border-bottom:1px solid #f1f3f5; }
        .btn-cetak { background:linear-gradient(135deg,#6366f1,#4f46e5); color:#fff; border-radius:8px; padding:7px 16px; font-size:.82rem; font-weight:600; border:none; transition:all .3s; display:inline-flex; align-items:center; gap:5px; }
        .btn-cetak:hover { background:linear-gradient(135deg,#4f46e5,#4338ca); color:#fff; transform:translateY(-2px); }
        .btn-pdf { background:linear-gradient(135deg,#f97316,#ea580c); color:#fff; border-radius:8px; padding:7px 16px; font-size:.82rem; font-weight:600; border:none; transition:all .3s; display:inline-flex; align-items:center; gap:5px; }
        .btn-pdf:hover { background:linear-gradient(135deg,#ea580c,#c2410c); color:#fff; transform:translateY(-2px); }
        .btn-action { background:rgba(99,102,241,.1); color:#6366f1; border-radius:7px; width:32px; height:32px; display:inline-flex; align-items:center; justify-content:center; border:none; cursor:pointer; transition:all .25s; }
        .btn-action:hover { background:#6366f1; color:#fff; transform:scale(1.1); }
        .btn-bulk { background:rgba(255,255,255,.2); color:#fff; border:1px solid rgba(255,255,255,.4); border-radius:8px; padding:6px 14px; font-size:.82rem; font-weight:600; }
        .badge-lk { background:linear-gradient(135deg,#3b82f6,#2563eb); color:#fff; padding:3px 10px; border-radius:6px; font-size:.72rem; }
        .badge-pr { background:linear-gradient(135deg,#ec4899,#db2777); color:#fff; padding:3px 10px; border-radius:6px; font-size:.72rem; }
        .badge-gelombang { background:linear-gradient(135deg,#8b5cf6,#7c3aed); color:#fff; padding:3px 10px; border-radius:6px; font-size:.72rem; }
        .badge-lulus { background:linear-gradient(135deg,#10b981,#059669); color:#fff; padding:3px 10px; border-radius:6px; font-size:.72rem; }
        .badge-belum { background:linear-gradient(135deg,#f59e0b,#d97706); color:#fff; padding:3px 10px; border-radius:6px; font-size:.72rem; }
        .badge-ditolak { background:linear-gradient(135deg,#ef4444,#dc2626); color:#fff; padding:3px 10px; border-radius:6px; font-size:.72rem; }
        .empty-state { text-align:center; padding:60px 20px; color:#94a3b8; }
        .bulk-bar { background:linear-gradient(135deg,#1e293b,#334155); color:#fff; padding:10px 20px; display:none; align-items:center; gap:12px; }
        .bulk-bar.show { display:flex; }
        .form-check-input:checked { background-color:#6366f1; border-color:#6366f1; }

        /* ==========================================
           === KARTU PELAJAR STYLE (DEPAN & BELAKANG) ===
           ========================================== */
        .kartu-set { display: flex; flex-direction: column; gap: 10mm; }
        
        .kartu-peserta {
            width: 100mm;
            height: 65mm; /* Fixed height like ID Card */
            background: #fff;
            border: 2px solid #0a2a4a;
            border-radius: 8px;
            overflow: hidden;
            font-family: 'Arial', 'Helvetica', sans-serif;
            margin: 0 auto;
            position: relative;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            display: flex;
            flex-direction: column;
        }
        
        /* === SISI DEPAN === */
        .kp-header {
            background: linear-gradient(135deg, #0a2a4a 0%, #1e5faa 100%);
            color: #fff;
            display: flex;
            align-items: center;
            padding: 2mm 4mm;
            gap: 3mm;
            flex-shrink: 0;
            border-bottom: 2px solid #ffd700;
        }
        .kp-logo-box {
            width: 13mm; height: 13mm; background: #fff; border-radius: 50%; 
            display: flex; align-items: center; justify-content: center; flex-shrink: 0;
            color: #0a2a4a; font-size: 9mm; border: 1px solid #eee;
        }
        .kp-title-box { flex: 1; text-align: center; }
        .kp-sekolah { font-size: 8.5pt; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px; margin: 0; text-shadow: 1px 1px 2px rgba(0,0,0,0.3); }
        .kp-subtitle { font-size: 12pt; font-weight: 800; text-transform: uppercase; letter-spacing: 3px; color: #ffd700; margin: 0; text-shadow: 1px 1px 2px rgba(0,0,0,0.5); }
        .kp-npsn { font-size: 6pt; margin-top: 0.5mm; opacity: 0.9; letter-spacing: 0.5px; }

        .kp-body {
            display: flex; padding: 3mm 4mm; gap: 4mm; flex: 1; background: #fff;
        }
        
        .kp-photo-box {
            width: 23mm; border: 1.5px solid #0a2a4a; padding: 1mm; border-radius: 3px; flex-shrink: 0;
            display: flex; flex-direction: column; height: 30mm;
        }
        .kp-photo-inner {
            width: 100%; flex: 1; background: #f0f0f0; overflow: hidden; border-radius: 2px;
            display: flex; align-items: center; justify-content: center;
        }
        .kp-photo-inner img { width: 100%; height: 100%; object-fit: cover; }
        .kp-photo-placeholder { width: 100%; height: 100%; display: flex; flex-direction: column; align-items: center; justify-content: center; color: #aaa; font-size: 6pt; text-align: center; background: #f8f9fa; }
        .kp-photo-placeholder i { font-size: 18pt; margin-bottom: 1px; color: #bbb; }
        .kp-photo-label { font-size: 5pt; text-align: center; margin-top: 0.5mm; color: #333; font-weight: bold; }

        .kp-data { flex: 1; display: flex; flex-direction: column; justify-content: center; gap: 1.2mm; }
        .kp-row { display: flex; font-size: 8pt; line-height: 1.3; }
        .kp-label { width: 55px; font-weight: 600; color: #333; flex-shrink: 0; }
        .kp-sep { width: 5px; font-weight: 600; color: #333; flex-shrink: 0; }
        .kp-val { font-weight: bold; color: #000; text-transform: uppercase; border-bottom: 1px dotted #aaa; flex: 1; padding-bottom: 0.5mm; }

        /* === SISI BELAKANG === */
        .kb-top-strip { height: 8mm; background: linear-gradient(135deg, #0a2a4a 0%, #1e5faa 100%); border-radius: 0 0 0 0; flex-shrink: 0; display: flex; align-items: center; justify-content: center; color: #ffd700; font-size: 9pt; font-weight: bold; letter-spacing: 2px; text-transform: uppercase; border-bottom: 2px solid #ffd700; }
        .kb-body { padding: 3mm 4mm; flex: 1; display: flex; flex-direction: column; justify-content: space-between; }
        .kb-info-box { border: 1px solid #0a2a4a; border-radius: 4px; padding: 2.5mm 3mm; background: #f8f9fa; flex: 1; margin-bottom: 2mm; }
        .kb-info-title { font-size: 7pt; font-weight: bold; color: #0a2a4a; text-transform: uppercase; margin-bottom: 1.5mm; border-bottom: 1px solid #0a2a4a; padding-bottom: 0.5mm; }
        .kb-info-box p { font-size: 5.5pt; color: #333; margin: 0; line-height: 1.5; text-align: justify; }
        .kb-footer { display: flex; justify-content: space-between; align-items: flex-end; }
        .kb-alamat { font-size: 5.5pt; color: #555; max-width: 55%; line-height: 1.4; text-align: left; }
        .kb-ttd { text-align: center; min-width: 35%; }
        .kb-ttd-kota { font-size: 6.5pt; margin-bottom: 10mm; }
        .kb-ttd-nama { font-size: 7.5pt; font-weight: bold; border-top: 1.5px solid #000; padding-top: 1mm; display: inline-block; }

        .kartu-grid { display: flex; flex-wrap: wrap; gap: 6mm; justify-content: center; padding: 15mm 10mm; }

        @media print {
            .sidebar,.navbar,.sidebar-toggle-btn,.overlay,.filter-bar,.table-header-custom .btn-bulk,footer,.bulk-bar,.td-cek{display:none!important}
            .main-content{margin-left:0!important;padding:0!important}
        }
        @media(max-width:992px) {
            .sidebar{transform:translateX(-110%)} .sidebar.open{transform:translateX(0)}
            .sidebar-toggle-btn{display:inline-block} .main-content{margin-left:0;padding-top:80px}
        }
    </style>
</head>
<body>
    <button class="sidebar-toggle-btn d-lg-none" id="sidebarToggle"><i class="bi bi-list"></i></button>
    <div id="overlay" class="overlay"></div>

    <aside class="sidebar" id="sidebar">
        <div class="profile">
            <img src="https://cdn-icons-png.flaticon.com/512/3135/3135715.png" alt="Admin" />
            <h5 class="mt-2 mb-0">Admin SPMB</h5>
            <small class="text-white-50"><?= htmlspecialchars($namaSekolah) ?></small>
        </div>
        <a href="beranda.php"><i class="bi bi-grid-fill me-2"></i> Dashboard</a>
        <button class="dropdown-btn w-100 text-start d-flex align-items-center"><i class="bi bi-shield-check me-2"></i><span class="flex-grow-1">Master Data</span><i class="bi bi-caret-down-fill ms-auto"></i></button>
        <div class="dropdown-container"><a href="data_sekolah.php">Data Sekolah</a><a href="data_jurusan.php">Data Jurusan</a><a href="data_tahun_ajaran.php">Data Tahun Ajaran</a><a href="data_gelombang.php">Data Gelombang</a></div>
        <button class="dropdown-btn w-100 text-start d-flex align-items-center"><i class="bi bi-clipboard-check me-2"></i><span class="flex-grow-1">Data Peserta</span><i class="bi bi-caret-down-fill ms-auto"></i></button>
        <div class="dropdown-container">
            <a href="data_siswa.php">Data Peserta Didik</a><a href="formulir.php">Formulir Siswa</a><a href="verifikasi_data.php">Verifikasi Data</a>
            <a href="kartu_peserta.php" class="active">Kartu Peserta</a><a href="bukti_lulus.php">Cetak Bukti Lulus</a><a href="Daftar_ulang.php">Daftar Ulang</a>
        </div>

        
        <a href="logout.php"><i class="bi bi-box-arrow-right me-2"></i> Keluar</a>
    </aside>

    <main class="main-content" id="mainContent">
        <nav class="navbar d-flex justify-content-between align-items-center">
            <div class="d-flex">
                <i class="bi bi-mortarboard-fill me-2" style="font-size:1.5rem;color:var(--accent);"></i>
                <div class="d-flex flex-column"><h5 class="mb-0"><?= htmlspecialchars($namaSekolah) ?></h5><small class="text-muted">Sistem Penerimaan Murid Baru</small></div>
            </div>
            <div class="d-flex align-items-center gap-3">
                <div class="fw-semibold" id="jamWIB" style="min-width:120px;"></div>
            </div>
        </nav>

        <div class="breadcrumb-custom animate-in d-flex align-items-center gap-2">
            <i class="bi bi-house-door-fill"></i>
            <a href="beranda.php" class="text-decoration-none" style="color:#495057;font-weight:500;">Dashboard</a>
            <i class="bi bi-chevron-right" style="font-size:.7rem;color:#94a3b8;"></i>
            <span style="color:#6366f1;font-weight:600;">Kartu Peserta</span>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3"><div class="mini-stat"><div class="mini-stat-icon" style="background:linear-gradient(135deg,#6366f1,#4f46e5);"><i class="bi bi-people-fill"></i></div><div><div class="mini-stat-label">Total Peserta</div><div class="mini-stat-value"><?= $totalSiswa ?></div></div></div></div>
            <div class="col-6 col-lg-3"><div class="mini-stat"><div class="mini-stat-icon" style="background:linear-gradient(135deg,#10b981,#059669);"><i class="bi bi-trophy-fill"></i></div><div><div class="mini-stat-label">Lulus Seleksi</div><div class="mini-stat-value"><?= $totalLulus ?></div></div></div></div>
            <div class="col-6 col-lg-3"><div class="mini-stat"><div class="mini-stat-icon" style="background:linear-gradient(135deg,#f59e0b,#d97706);"><i class="bi bi-hourglass-split"></i></div><div><div class="mini-stat-label">Belum Diverifikasi</div><div class="mini-stat-value"><?= $totalBelum ?></div></div></div></div>
            <div class="col-6 col-lg-3"><div class="mini-stat"><div class="mini-stat-icon" style="background:linear-gradient(135deg,#8b5cf6,#7c3aed);"><i class="bi bi-calendar-check"></i></div><div><div class="mini-stat-label">Tahun Pelajaran</div><div class="mini-stat-value" style="font-size:1rem;"><?= htmlspecialchars($tahunAjaran) ?></div></div></div></div>
        </div>

        <div class="table-wrapper animate-in delay-2">
            <div class="table-header-custom">
                <div class="d-flex align-items-center gap-2"><i class="bi bi-card-heading fs-5"></i><h6 class="mb-0">Daftar Peserta — Cetak Kartu</h6><span class="badge bg-light text-dark ms-2"><?= $totalSiswa ?> Orang</span></div>
                <button class="btn-bulk" onclick="cetakMassal()"><i class="bi bi-printer me-1"></i>Cetak Semua</button>
            </div>
            <div class="filter-bar">
                <div class="search-icon flex-grow-1" style="max-width:260px;"><i class="bi bi-search"></i><input type="text" class="form-control" id="searchSiswa" placeholder="Cari nama..." onkeyup="filterTable()"></div>
                <select class="form-select" id="filterGelombang" style="max-width:170px;" onchange="filterTable()"><option value="">Semua Gelombang</option><?php foreach($dropGelombang as $g): ?><option value="<?= htmlspecialchars($g['nama_gelombang']) ?>"><?= htmlspecialchars($g['nama_gelombang']) ?></option><?php endforeach; ?></select>
                <?php if($hasJurusan): ?><select class="form-select" id="filterJurusan" style="max-width:170px;" onchange="filterTable()"><option value="">Semua Jurusan</option><?php foreach($dropJurusan as $j): ?><option value="<?= htmlspecialchars($j['nama_jurusan']) ?>"><?= htmlspecialchars($j['nama_jurusan']) ?></option><?php endforeach; ?></select><?php endif; ?>
                <select class="form-select" id="filterStatus" style="max-width:160px;" onchange="filterTable()"><option value="">Semua Status</option><option value="Lulus">Lulus</option><option value="Belum">Belum</option><option value="Ditolak">Ditolak</option></select>
            </div>
            <div class="bulk-bar" id="bulkBar"><span class="fw-semibold"><i class="bi bi-check2-all me-1"></i>Dipilih: <span id="selectedCount">0</span></span><button class="btn btn-sm btn-success" onclick="cetakMassalSelected()"><i class="bi bi-printer me-1"></i>Cetak Terpilih</button><button class="btn btn-sm btn-outline-light" onclick="batalBulk()"><i class="bi bi-x-lg"></i></button></div>
            <div class="table-responsive">
                <?php if($totalSiswa > 0): ?>
                <table class="table table-hover mb-0" id="tableSiswa">
                    <thead><tr><th class="td-cek" style="width:40px;"><input type="checkbox" class="form-check-input" id="checkAll" onchange="toggleCheckAll()"></th><th>No</th><th>Nama Lengkap</th><th>NISN</th><th>L/P</th><?php if($hasJurusan): ?><th>Jurusan</th><?php endif; ?><th>Gelombang</th><th>Status</th><th class="text-center" style="width:200px;">Aksi</th></tr></thead>
                    <tbody>
                        <?php $no=1; while($r=$dataSiswa->fetch_assoc()): $jurusanNama=$hasJurusan?($r['nama_jurusan']??'-'):'-'; $fotoSrc=null; if($hasBerkas&&!empty($r['scan_pas_foto'])){$fotoSrc=getFotoFromBerkas($r['scan_pas_foto']);} ?>
                        <tr data-search="<?= strtolower(htmlspecialchars($r['nama_lengkap'].' '.$r['nisn'])) ?>" data-gelombang="<?= htmlspecialchars($r['nama_gelombang']??'') ?>" data-jurusan="<?= htmlspecialchars($jurusanNama) ?>" data-status="<?= htmlspecialchars($r['status_verifikasi']) ?>">
                            <td class="td-cek"><input type="checkbox" class="form-check-input check-item" value="<?= $r['id_siswa'] ?>" onchange="updateBulkBar()"></td>
                            <td class="fw-bold text-muted"><?= $no++ ?></td>
                            <td><div class="d-flex align-items-center gap-2"><?php if($fotoSrc): ?><img src="<?= $fotoSrc ?>" style="width:32px;height:32px;border-radius:50%;object-fit:cover;border:2px solid #e9ecef;"><?php else: ?><div style="width:32px;height:32px;border-radius:50%;background:#f0f0f0;display:flex;align-items:center;justify-content:center;border:2px solid #e9ecef;"><i class="bi bi-person" style="color:#aaa;"></i></div><?php endif; ?><span class="fw-semibold"><?= htmlspecialchars($r['nama_lengkap']) ?></span></div></td>
                            <td><?= htmlspecialchars($r['nisn']) ?></td>
                            <td><span class="badge-<?= $r['jenis_kelamin']=='Laki-laki'?'lk':'pr' ?>"><?= $r['jenis_kelamin'] ?></span></td>
                            <?php if($hasJurusan): ?><td><?= htmlspecialchars($jurusanNama) ?></td><?php endif; ?>
                            <td><?php if(!empty($r['nama_gelombang'])): ?><span class="badge-gelombang"><?= htmlspecialchars($r['nama_gelombang']) ?></span><?php else: ?><span class="text-muted">-</span><?php endif; ?></td>
                            <td><?php $sv=$r['status_verifikasi']; $bc=$sv=='Lulus'?'badge-lulus':($sv=='Ditolak'?'badge-ditolak':'badge-belum'); ?><span class="<?= $bc ?>"><?= $sv ?></span></td>
                            <td class="text-center"><div class="d-flex justify-content-center gap-1"><button class="btn-pdf" onclick="downloadSinglePDF(<?= $r['id_siswa'] ?>)"><i class="bi bi-file-earmark-pdf-fill"></i> PDF</button><button class="btn-cetak" onclick="cetakKartu(<?= $r['id_siswa'] ?>)"><i class="bi bi-printer-fill"></i></button><button class="btn-action" onclick="previewKartu(<?= $r['id_siswa'] ?>)"><i class="bi bi-eye"></i></button></div></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <?php else: ?><div class="empty-state"><i class="bi bi-card-heading d-block"></i><h6>Belum Ada Data Peserta</h6></div><?php endif; ?>
            </div>
        </div>
        <footer class="text-center text-muted py-3 mt-4">&copy; 2025 E-SPMB</footer>
    </main>

    <div class="modal fade" id="modalKartu" tabindex="-1"><div class="modal-dialog modal-dialog-centered modal-lg"><div class="modal-content" style="border-radius:12px;"><div class="modal-header" style="background:linear-gradient(135deg,#6366f1,#4f46e5); color:#fff; border:none;"><h5 class="modal-title"><i class="bi bi-card-heading me-2"></i>Preview Kartu Peserta</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div><div class="modal-body p-4" style="background:#e5e7eb; max-height:80vh; overflow-y:auto;"><div id="kartu-render-area" style="display:flex;justify-content:center;"></div></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button><button type="button" onclick="downloadCurrentPDF()" class="btn btn-warning text-white"><i class="bi bi-file-earmark-pdf-fill me-1"></i> Download PDF</button><button type="button" id="btnPrint" class="btn text-white" style="background:#6366f1;"><i class="bi bi-printer-fill me-1"></i> Cetak</button></div></div></div></div>
    <div id="pdf-render-area" style="position:absolute;left:-9999px;top:0;"></div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let currentSiswaId=null, currentSiswaName='';
        const infoKartuText = "Kartu peserta ini merupakan bukti resmi mengikuti Seleksi Penerimaan Murid Baru (SPMB). Peserta wajib membawa kartu saat pelaksanaan seleksi, hadir tepat waktu, menjaga ketertiban, serta mematuhi seluruh peraturan yang ditetapkan panitia. Kehilangan kartu menjadi tanggung jawab peserta dan wajib segera melapor kepada panitia SPMB sekolah.";

        const printStyles = `
            @page { size: A4; margin: 10mm; } * { margin:0; padding:0; box-sizing:border-box; } body { margin:0; padding:0; background:#fff; }
            .kartu-set { display:flex; flex-direction:column; gap:10mm; }
            .kartu-peserta { width:100mm; height:65mm; background:#fff; border:2px solid #0a2a4a; border-radius:8px; overflow:hidden; font-family:Arial,Helvetica,sans-serif; margin:0 auto; position:relative; box-shadow:0 4px 12px rgba(0,0,0,0.15); display:flex; flex-direction:column; }
            .kp-header { background:linear-gradient(135deg,#0a2a4a 0%,#1e5faa 100%); color:#fff; display:flex; align-items:center; padding:2mm 4mm; gap:3mm; flex-shrink:0; border-bottom:2px solid #ffd700; }
            .kp-logo-box { width:13mm; height:13mm; background:#fff; border-radius:50%; display:flex; align-items:center; justify-content:center; flex-shrink:0; color:#0a2a4a; font-size:9mm; border:1px solid #eee; }
            .kp-title-box { flex:1; text-align:center; }
            .kp-sekolah { font-size:8.5pt; font-weight:bold; text-transform:uppercase; letter-spacing:.5px; margin:0; text-shadow:1px 1px 2px rgba(0,0,0,0.3); }
            .kp-subtitle { font-size:12pt; font-weight:800; text-transform:uppercase; letter-spacing:3px; color:#ffd700; margin:0; text-shadow:1px 1px 2px rgba(0,0,0,0.5); }
            .kp-npsn { font-size:6pt; margin-top:.5mm; opacity:.9; }
            .kp-body { display:flex; padding:3mm 4mm; gap:4mm; flex:1; background:#fff; }
            .kp-photo-box { width:23mm; border:1.5px solid #0a2a4a; padding:1mm; border-radius:3px; flex-shrink:0; display:flex; flex-direction:column; height:30mm; }
            .kp-photo-inner { width:100%; flex:1; background:#f0f0f0; overflow:hidden; border-radius:2px; display:flex; align-items:center; justify-content:center; }
            .kp-photo-inner img { width:100%; height:100%; object-fit:cover; }
            .kp-photo-placeholder { width:100%; height:100%; display:flex; flex-direction:column; align-items:center; justify-content:center; color:#aaa; font-size:6pt; text-align:center; background:#f8f9fa; }
            .kp-photo-placeholder i { font-size:18pt; margin-bottom:1px; color:#bbb; }
            .kp-photo-label { font-size:5pt; text-align:center; margin-top:.5mm; color:#333; font-weight:bold; }
            .kp-data { flex:1; display:flex; flex-direction:column; justify-content:center; gap:1.2mm; }
            .kp-row { display:flex; font-size:8pt; line-height:1.3; }
            .kp-label { width:55px; font-weight:600; color:#333; flex-shrink:0; }
            .kp-sep { width:5px; font-weight:600; color:#333; flex-shrink:0; }
            .kp-val { font-weight:bold; color:#000; text-transform:uppercase; border-bottom:1px dotted #aaa; flex:1; padding-bottom:.5mm; }
            .kb-top-strip { height:8mm; background:linear-gradient(135deg,#0a2a4a 0%,#1e5faa 100%); flex-shrink:0; display:flex; align-items:center; justify-content:center; color:#ffd700; font-size:9pt; font-weight:bold; letter-spacing:2px; text-transform:uppercase; border-bottom:2px solid #ffd700; }
            .kb-body { padding:3mm 4mm; flex:1; display:flex; flex-direction:column; justify-content:space-between; }
            .kb-info-box { border:1px solid #0a2a4a; border-radius:4px; padding:2.5mm 3mm; background:#f8f9fa; flex:1; margin-bottom:2mm; }
            .kb-info-title { font-size:7pt; font-weight:bold; color:#0a2a4a; text-transform:uppercase; margin-bottom:1.5mm; border-bottom:1px solid #0a2a4a; padding-bottom:.5mm; }
            .kb-info-box p { font-size:5.5pt; color:#333; margin:0; line-height:1.5; text-align:justify; }
            .kb-footer { display:flex; justify-content:space-between; align-items:flex-end; }
            .kb-alamat { font-size:5.5pt; color:#555; max-width:55%; line-height:1.4; }
            .kb-ttd { text-align:center; min-width:35%; }
            .kb-ttd-kota { font-size:6.5pt; margin-bottom:10mm; }
            .kb-ttd-nama { font-size:7.5pt; font-weight:bold; border-top:1.5px solid #000; padding-top:1mm; display:inline-block; }
            .kartu-grid { display:flex; flex-wrap:wrap; gap:6mm; justify-content:center; padding:15mm 10mm; }
            .page-break { page-break-before:always; }
        `;

        const sidebar=document.getElementById('sidebar'),toggleBtn=document.getElementById('sidebarToggle'),overlayEl=document.getElementById('overlay');
        function toggleSidebar(){sidebar.classList.toggle('open');overlayEl.classList.toggle('show')}
        toggleBtn.addEventListener('click',toggleSidebar);overlayEl.addEventListener('click',toggleSidebar);
        function checkWidth(){if(window.innerWidth<992){toggleBtn.style.display='inline-block';sidebar.classList.add('closed')}else{toggleBtn.style.display='none';sidebar.classList.remove('closed','open')}}
        checkWidth();window.addEventListener('resize',checkWidth);
        document.querySelectorAll('.dropdown-btn').forEach(b=>{b.addEventListener('click',()=>{const c=b.nextElementSibling;document.querySelectorAll('.dropdown-container').forEach(d=>{if(d!==c)d.style.display='none'});c.style.display=c.style.display==='block'?'none':'block'})});
        (function(){const a=document.querySelector('.dropdown-container a.active');if(a){const dc=a.closest('.dropdown-container');if(dc){dc.style.display='block';const btn=dc.previousElementSibling;if(btn&&btn.classList.contains('dropdown-btn')){btn.style.color='var(--accent)';btn.style.fontWeight='600'}}}})();
        function updateJamWIB(){const n=new Date(),u=n.getTime()+(n.getTimezoneOffset()*60000),w=new Date(u+(7*60*60000));document.getElementById('jamWIB').innerHTML=`${String(w.getHours()).padStart(2,'0')}:${String(w.getMinutes()).padStart(2,'0')}:${String(w.getSeconds()).padStart(2,'0')} <span class="text-muted" style="font-size:0.8em">WIB</span>`}
        updateJamWIB();setInterval(updateJamWIB,1000);

        function filterTable(){const s=document.getElementById('searchSiswa').value.toLowerCase(),g=document.getElementById('filterGelombang').value,st=document.getElementById('filterStatus').value,jE=document.getElementById('filterJurusan'),j=jE?jE.value:'',rows=document.querySelectorAll('#tableSiswa tbody tr');let v=0,t=0;rows.forEach(r=>{t++;const rs=r.getAttribute('data-search')||'',rg=r.getAttribute('data-gelombang')||'',rj=r.getAttribute('data-jurusan')||'',rst=r.getAttribute('data-status')||'';let show=true;if(s&&!rs.includes(s))show=false;if(g&&rg!==g)show=false;if(j&&rj!==j)show=false;if(st&&rst!==st)show=false;r.style.display=show?'':'none';if(show)v++;});document.getElementById('countSiswa').textContent=`Menampilkan ${v} dari ${t}`;}
        document.addEventListener('DOMContentLoaded',()=>filterTable());
        function toggleCheckAll(){const c=document.getElementById('checkAll').checked;document.querySelectorAll('.check-item').forEach(cb=>{if(cb.closest('tr').style.display!=='none')cb.checked=c});updateBulkBar()}
        function updateBulkBar(){const c=document.querySelectorAll('.check-item:checked');document.getElementById('selectedCount').textContent=c.length;document.getElementById('bulkBar').classList.toggle('show',c.length>0)}
        function batalBulk(){document.querySelectorAll('.check-item').forEach(cb=>cb.checked=false);document.getElementById('checkAll').checked=false;document.getElementById('bulkBar').classList.remove('show')}

        function renderKartuHTML(d) {
            const s=d.siswa, ta=d.tahun_ajaran, sek=d.sekolah;
            const jurusan = s.nama_jurusan || s.kode_jurusan || '-';
            const noPeserta = d.no_peserta;
            const fotoPath = d.foto_path;
            const ttl = (s.tempat_lahir || '-') + ', ' + (s.tgl_lahir || '-');

            let fotoHTML = fotoPath 
                ? `<img src="${fotoPath}" alt="Foto">` 
                : `<div class="kp-photo-placeholder"><i class="bi bi-person-bounding-box"></i>Foto 3×4</div>`;

            return `
            <div class="kartu-set">
                <!-- SISI DEPAN -->
                <div class="kartu-peserta kartu-depan">
                    <div class="kp-header">
                        <div class="kp-logo-box"><i class="bi bi-mortarboard-fill"></i></div>
                        <div class="kp-title-box">
                            <p class="kp-sekolah">${sek.nama}</p>
                            <p class="kp-subtitle">Kartu Peserta</p>
                            <p class="kp-npsn">NPSN: ${sek.npsn} | SPMB TA. ${ta}</p>
                        </div>
                    </div>
                    <div class="kp-body">
                        <div class="kp-photo-box">
                            <div class="kp-photo-inner">${fotoHTML}</div>
                            <div class="kp-photo-label">Pas Foto 3×4</div>
                        </div>
                        <div class="kp-data">
                            <div class="kp-row"><span class="kp-label">No. Peserta</span><span class="kp-sep">:</span><span class="kp-val">${noPeserta}</span></div>
                            <div class="kp-row"><span class="kp-label">Nama</span><span class="kp-sep">:</span><span class="kp-val">${s.nama_lengkap || '-'}</span></div>
                            <div class="kp-row"><span class="kp-label">NISN</span><span class="kp-sep">:</span><span class="kp-val">${s.nisn || '-'}</span></div>
                            <div class="kp-row"><span class="kp-label">TTL</span><span class="kp-sep">:</span><span class="kp-val">${ttl}</span></div>
                            <div class="kp-row"><span class="kp-label">Jurusan</span><span class="kp-sep">:</span><span class="kp-val">${jurusan}</span></div>
                            <div class="kp-row"><span class="kp-label">Alamat</span><span class="kp-sep">:</span><span class="kp-val">${s.alamat || '-'}</span></div>
                        </div>
                    </div>
                </div>

                <!-- SISI BELAKANG -->
                <div class="kartu-peserta kartu-belakang">
                    <div class="kb-top-strip">Ketentuan Peserta</div>
                    <div class="kb-body">
                        <div class="kb-info-box">
                            <div class="kb-info-title">Perhatian:</div>
                            <p>${infoKartuText}</p>
                        </div>
                        <div class="kb-footer">
                            <div class="kb-alamat">
                                <strong>Alamat Sekolah:</strong><br>
                                ${sek.alamat}
                            </div>
                            <div class="kb-ttd">
                                <div class="kb-ttd-kota">${sek.kota}, ........................</div>
                                <div class="kb-ttd-nama">Kepala Panitia PPDB</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>`;
        }

        async function previewKartu(id) {
            Swal.fire({title:'Memuat...',allowOutsideClick:false,didOpen:()=>Swal.showLoading()});
            try { const res=await fetch(`kartu_peserta.php?cetak_id=${id}`); const data=await res.json(); Swal.close(); if(data.error)return Swal.fire('Gagal',data.error,'error'); currentSiswaId=id; currentSiswaName=data.siswa.nama_lengkap||'Siswa'; document.getElementById('kartu-render-area').innerHTML=renderKartuHTML(data); new bootstrap.Modal(document.getElementById('modalKartu')).show(); } catch(e){ Swal.close(); Swal.fire('Error','Gagal mengambil data.','error'); }
        }

        function cetakKartu(id) { Swal.fire({title:'Cetak Kartu?',text:'Preview depan & belakang akan ditampilkan.',icon:'question',showCancelButton:true,confirmButtonColor:'#6366f1',confirmButtonText:'Lanjutkan',cancelButtonText:'Batal'}).then(r=>{if(r.isConfirmed)previewKartu(id);}); }

        document.getElementById('btnPrint').addEventListener('click', function() {
            const el = document.querySelector('.kartu-set'); if(!el) return;
            const w = window.open('','_blank','width=900,height=750'); if(!w) return Swal.fire('Diblokir','Pop-up diblokir.','warning');
            w.document.write(`<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Kartu Peserta</title><style>${printStyles}</style></head><body><div style="display:flex;justify-content:center;padding:10mm;">${el.outerHTML}</div><script>setTimeout(function(){window.print();},600);<\/script></body></html>`);
            w.document.close();
        });

        async function generatePDF(htmlContent, filename) {
            Swal.fire({title:'Membuat PDF...',allowOutsideClick:false,didOpen:()=>Swal.showLoading()});
            const container=document.getElementById('pdf-render-area'); container.innerHTML=htmlContent; const element=container.firstElementChild;
            const opt={margin:0,filename:filename,image:{type:'jpeg',quality:0.98},html2canvas:{scale:3,useCORS:true},jsPDF:{unit:'mm',format:'a4',orientation:'portrait'}};
            html2pdf().set(opt).from(element).save().then(()=>{container.innerHTML='';Swal.fire({title:'Berhasil!',icon:'success',timer:2000,timerProgressBar:true});}).catch(()=>{container.innerHTML='';Swal.fire('Error','Gagal membuat PDF.','error');});
        }
        async function downloadSinglePDF(id) { Swal.fire({title:'Memuat...',allowOutsideClick:false,didOpen:()=>Swal.showLoading()}); try{const res=await fetch(`kartu_peserta.php?cetak_id=${id}`);const data=await res.json();Swal.close();if(data.error)return Swal.fire('Gagal',data.error,'error');await generatePDF(renderKartuHTML(data),`Kartu_Peserta_${(data.siswa.nama_lengkap||'Siswa').replace(/\s+/g,'_')}.pdf`);}catch(e){Swal.close();Swal.fire('Error','Gagal.','error');} }
        async function downloadCurrentPDF() { const el=document.querySelector('.kartu-set'); if(!el)return; await generatePDF(el.outerHTML,`Kartu_Peserta_${currentSiswaName.replace(/\s+/g,'_')}.pdf`); }

        function cetakMassal() { Swal.fire({title:'Cetak Semua?',icon:'question',showCancelButton:true,confirmButtonColor:'#6366f1',confirmButtonText:'Ya',cancelButtonText:'Batal'}).then(r=>{if(r.isConfirmed){const ids=[];document.querySelectorAll('.check-item').forEach(cb=>ids.push(cb.value));fetchAndPrintMassal(ids);}}); }
        function cetakMassalSelected() { const c=document.querySelectorAll('.check-item:checked');if(c.length===0)return Swal.fire('Perhatian','Pilih siswa!','warning');const ids=[];c.forEach(cb=>ids.push(cb.value));Swal.fire({title:`Cetak ${ids.length} Kartu?`,icon:'question',showCancelButton:true,confirmButtonText:'Ya'}).then(r=>{if(r.isConfirmed)fetchAndPrintMassal(ids);}); }
        async function fetchAndPrintMassal(ids) { try{Swal.fire({title:'Memuat...',allowOutsideClick:false,didOpen:()=>Swal.showLoading()});const res=await fetch(`kartu_peserta.php?cetak_massal=${ids.join(',')}`);const dataList=await res.json();Swal.close();if(!dataList||dataList.length===0)return Swal.fire('Gagal','Tidak ada data.','error');let html='';dataList.forEach((d,i)=>{html+=renderKartuHTML(d);if(i<dataList.length-1)html+='<div class="page-break"></div>';});const w=window.open('','_blank');if(!w)return Swal.fire('Diblokir','Pop-up diblokir.','warning');w.document.write(`<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Cetak Massal</title><style>${printStyles}</style></head><body><div class="kartu-grid" style="flex-direction:column;align-items:center;">${html}</div><script>setTimeout(function(){window.print();},800);<\/script></body></html>`);w.document.close();batalBulk();}catch(e){Swal.close();Swal.fire('Error','Gagal.','error');} }
    </script>
</body>
</html>