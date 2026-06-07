<?php
// ==========================================
// === CEK AKSES & SESSION (ORIGINAL E-SPMB) ===
// ==========================================
require_once 'cek_akses.php';

// ==========================================
// === KONEKSI DATABASE (ORIGINAL E-SPMB) ===
// ==========================================
 $host = "127.0.0.1";
 $user = "root";
 $pass = "";
 $db   = "e_spmb";

 $koneksi = new mysqli($host, $user, $pass, $db);
if ($koneksi->connect_error) die("Koneksi gagal: " . $koneksi->connect_error);

// ==========================================
// === MENGAMBIL DATA REAL (Original Logic) ===
// ==========================================

// 1. Data Sekolah
  $sqlSekolah = "SELECT nama_sekolah, npsn, kepala_sekolah, alamat_sekolah, desa, kecamatan, kabupaten, status_akreditasi, logo_sekolah FROM data_sekolah ORDER BY id_sekolah ASC LIMIT 1";
 $resultSekolah = $koneksi->query($sqlSekolah);
if (!$resultSekolah) die("Query Sekolah Error: " . $koneksi->error);
 $sekolah = $resultSekolah->fetch_assoc();

 $namaSekolah    = $sekolah['nama_sekolah'] ?? "Nama Sekolah Belum Diatur";
 $npsn           = $sekolah['npsn'] ?? "-";
 $kepsek         = $sekolah['kepala_sekolah'] ?? "-";
 $alamat_sekolah = $sekolah['alamat_sekolah'] ?? "-";
 $akreditasi     = $sekolah['status_akreditasi'] ?? "-";
  $logoPath       = !empty($sekolah['logo_sekolah']) && file_exists('logo_sekolah/' . $sekolah['logo_sekolah']) 
                  ? 'logo_sekolah/' . htmlspecialchars($sekolah['logo_sekolah']) 
                  : '';

function getBadgeAkreditasi($val) {
    $v = strtoupper(trim($val));
    if ($v === 'A' || strpos($v, 'UNGgUL') !== false)       return ['bg' => '#10b981', 'icon' => 'ph-certificate'];
    if ($v === 'B' || strpos($v, 'BAIK') !== false)         return ['bg' => '#3b82f6', 'icon' => 'ph-check-circle'];
    if ($v === 'C' || strpos($v, 'CUKUP') !== false)        return ['bg' => '#f59e0b', 'icon' => 'ph-shield-check'];
    if (strpos($v, 'TTA') !== false || strpos($v, 'BELUM') !== false) return ['bg' => '#64748b', 'icon' => 'ph-warning-circle'];
    return ['bg' => '#8b5cf6', 'icon' => 'ph-star'];
}
 $akrBadge = getBadgeAkreditasi($akreditasi);

// =======================================================
// AMBIL DATA TAHUN AJARAN YANG STATUSNYA AKTIF
// =======================================================
 $sqlTahunAjaran = "SELECT tahun FROM tahun_ajaran WHERE status='Aktif' LIMIT 1";
 $resultTahunAjaran = $koneksi->query($sqlTahunAjaran);
if (!$resultTahunAjaran) die("Query Tahun Ajaran Error: " . $koneksi->error);
 $rowTahun = $resultTahunAjaran->fetch_assoc();
 $tahunAjaranAktif = $rowTahun['tahun'] ?? "Belum Diatur";

// =======================================================
// DATA SESSION USER YANG LOGIN
// =======================================================
 $levelUser   = $_SESSION['level'];
 $namaUser    = $_SESSION['nama_lengkap'];
 $usernameUser = $_SESSION['username'];

// Label Level
 $levelLabel = match($levelUser) {
    'admin'   => 'Administrator',
    'panitia' => 'Panitia PPDB',
    'kepsek'  => 'Kepala Sekolah',
    default   => ucfirst($levelUser)
};

// Pesan Sambutan Dinamis
 $sambutan = match($levelUser) {
    'admin'   => 'Anda memiliki akses penuh untuk mengelola seluruh data Sistem Penerimaan Murid Baru.',
    'panitia' => 'Silakan lakukan verifikasi berkas dan input data peserta didik baru dengan teliti.',
    'kepsek'  => 'Anda dapat memantau proses PPDB dan melihat hasil verifikasi peserta didik baru.',
    default   => 'Selamat menggunakan Sistem Penerimaan Murid Baru.'
};

// 2. Statistik Siswa Keseluruhan
 $resTotal = $koneksi->query("SELECT COUNT(*) as jml FROM data_siswa");
 $total_pendaftar = $resTotal ? (int)$resTotal->fetch_assoc()['jml'] : 0;

 $resLulus = $koneksi->query("SELECT COUNT(*) as jml FROM data_siswa WHERE status_verifikasi='Lulus'");
 $verifikasi_lulus = $resLulus ? (int)$resLulus->fetch_assoc()['jml'] : 0;

 $resKuota = $koneksi->query("SELECT SUM(kuota) as total FROM data_jurusan WHERE status='Aktif'");
 $kuota_total = $resKuota ? ($resKuota->fetch_assoc()['total'] ?? 0) : 0;
 $sisa_kuota  = ($kuota_total - $total_pendaftar) < 0 ? 0 : ($kuota_total - $total_pendaftar);

// =============================================
// STATUS VERIFIKASI (untuk donut chart)
// =============================================
 $resBelum   = $koneksi->query("SELECT COUNT(*) as jml FROM data_siswa WHERE status_verifikasi='Belum'");
 $status_belum   = $resBelum ? (int)$resBelum->fetch_assoc()['jml'] : 0;

 $resLulusV  = $koneksi->query("SELECT COUNT(*) as jml FROM data_siswa WHERE status_verifikasi='Lulus'");
 $status_lulus   = $resLulusV ? (int)$resLulusV->fetch_assoc()['jml'] : 0;

 $resDitolak = $koneksi->query("SELECT COUNT(*) as jml FROM data_siswa WHERE status_verifikasi='Ditolak'");
 $status_ditolak = $resDitolak ? (int)$resDitolak->fetch_assoc()['jml'] : 0;

// =============================================
// QUERY GELOMBANG BERDASARKAN TAHUN AJARAN AKTIF
// =============================================
 $queryGelombang = mysqli_query($koneksi, "
    SELECT 
        dg.id_gelombang,
        dg.nama_gelombang,
        dg.tanggal_mulai,
        dg.tanggal_selesai,
        dg.kuota,
        dg.status,
        COUNT(ds.id_siswa) AS jumlah_siswa,
        SUM(CASE WHEN ds.status_verifikasi='Lulus' THEN 1 ELSE 0 END) AS jumlah_lulus
    FROM data_gelombang dg
    LEFT JOIN tahun_ajaran ta 
        ON dg.tahun_ajaran_id = ta.id_tahun_ajaran
    LEFT JOIN data_siswa ds 
        ON ds.id_gelombang = dg.id_gelombang
    WHERE ta.status='Aktif'
    GROUP BY dg.id_gelombang
    ORDER BY dg.id_gelombang ASC
");

if (!$queryGelombang) {
    die("Query Gelombang Error: " . mysqli_error($koneksi));
}

// =============================================
// SIAPKAN DATA TABEL & CHART
// =============================================
 $gelombangData = [];
 $labels        = [];
 $dataSiswa     = [];
 $dataLulus     = [];

while ($row = mysqli_fetch_assoc($queryGelombang)) {
    $gelombangData[] = $row;
    $labels[]    = $row['nama_gelombang'];
    $dataSiswa[] = (int)$row['jumlah_siswa'];
    $dataLulus[] = (int)$row['jumlah_lulus'];
}

 $adaGelombang = count($gelombangData) > 0;

if (!$adaGelombang) {
    $labels[]    = 'Semua Pendaftar';
    $dataSiswa[] = (int)$total_pendaftar;
    $dataLulus[] = (int)$verifikasi_lulus;
}

function formatTanggalID($tanggal) {
    if (empty($tanggal) || $tanggal === '0000-00-00') return '-';
    $bulan = [
        1 => 'Januari','Februari','Maret','April','Mei','Juni',
        'Juli','Agustus','September','Oktober','November','Desember'
    ];
    $pecah = explode('-', $tanggal);
    if (count($pecah) !== 3) return $tanggal;
    return (int)$pecah[2] . ' ' . $bulan[(int)$pecah[1]] . ' ' . $pecah[0];
}

function getBadgeStatusGelombang($status) {
    $s = strtolower(trim($status));
    if ($s === 'aktif')   return '<span class="pill pill-green"><i class="ph ph-check-circle"></i> Aktif</span>';
    if ($s === 'tutup')   return '<span class="pill pill-red"><i class="ph ph-x-circle"></i> Tutup</span>';
    if ($s === 'selesai') return '<span class="pill pill-gold"><i class="ph ph-stop-circle"></i> Selesai</span>';
    return '<span class="pill pill-blue">' . htmlspecialchars($status) . '</span>';
}

function getProgressKuota($jumlah, $kuota) {
    if ((int)$kuota <= 0) return '<div class="progress-bar-wrap"><div class="progress" style="height:6px;border-radius:3px;background:#e2e8f0;"><div class="progress-bar" style="width:0%;background:#94a3b8;border-radius:3px;"></div></div><small style="font-size:10px;color:#64748b">Kuota belum diatur</small></div>';
    $persen = min((($jumlah / $kuota) * 100), 100);
    $warna  = $persen >= 100 ? '#ef4444' : ($persen >= 80 ? '#f59e0b' : '#10b981');
    $sisa   = max($kuota - $jumlah, 0);
    $html   = '<div class="progress-bar-wrap"><div class="progress" style="height:6px;border-radius:3px;background:#e2e8f0;">';
    $html  .= '<div class="progress-bar" style="width:' . round($persen) . '%;background:' . $warna . ';border-radius:3px;transition:width 0.6s ease;"></div></div>';
    $html  .= '<small style="font-size:10px;color:#64748b">' . round($persen) . '% terisi &middot; sisa ' . $sisa . '</small></div>';
    return $html;
}

function getUserInitials($name) {
    $words = explode(' ', $name);
    $initials = '';
    foreach ($words as $w) { $initials .= strtoupper($w[0]); }
    return substr($initials, 0, 2);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Dashboard E-SPMB</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.0.3/src/regular/style.css">
    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.0.3/src/bold/style.css">
    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.0.3/src/fill/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        :root {
            --sidebar-w: 280px;
            --topbar-h: 56px;
            --infobar-h: 40px;
            --footer-h: 38px;
            --blue-900: #0B3D91;
            --blue-800: #0D47A1;
            --blue-700: #1565C0;
            --blue-600: #1976D2;
            --blue-500: #2196F3;
            --blue-400: #42A5F5;
            --blue-300: #64B5F6;
            --blue-200: #90CAF9;
            --blue-100: #BBDEFB;
            --blue-50: #E3F2FD;
            --bg-main: #EDF1F7;
            --card-bg: #FFFFFF;
            --text-dark: #172B4D;
            --text-body: #253858;
            --text-muted: #6B778C;
            --text-light: #8993A4;
            --border: #DFE1E6;
            --border-light: #EBECF0;
            --success: #00875A;
            --success-bg: #E3FCEF;
            --danger: #DE350B;
            --danger-bg: #FFEBE6;
            --warning: #FF991F;
            --warning-bg: #FFF7E6;
            --info: #0065FF;
            --info-bg: #DEEBFF;
            --radius-sm: 6px;
            --radius-md: 10px;
            --radius-lg: 14px;
            --shadow-sm: 0 1px 3px rgba(23,43,77,0.06);
            --shadow-md: 0 4px 14px rgba(23,43,77,0.08);
            --shadow-lg: 0 8px 28px rgba(23,43,77,0.12);
            --transition: 0.2s ease;
        }

        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--bg-main); color: var(--text-body);
            display: flex; height: 100vh; height: 100dvh; overflow: hidden;
            -webkit-font-smoothing: antialiased; -webkit-tap-highlight-color: transparent;
        }

        a { text-decoration: none; color: inherit; }
        button { font-family: inherit; cursor: pointer; border: none; background: none; }

        .sidebar-overlay {
            display: none; position: fixed; inset: 0;
            background: rgba(6,16,31,0.55); backdrop-filter: blur(2px);
            z-index: 90; opacity: 0; transition: opacity 0.3s ease;
        }
        .sidebar-overlay.show { display: block; opacity: 1; }

        /* ===== SIDEBAR ===== */
        .sidebar {
            width: var(--sidebar-w); height: 100vh; height: 100dvh;
            background: #F8FAFD; display: flex; flex-direction: column;
            border-right: 1px solid var(--border-light);
            transition: transform 0.3s cubic-bezier(0.4,0,0.2,1);
            z-index: 100; flex-shrink: 0;
        }
        .sidebar-header {
            padding: 18px 16px 14px;
            border-bottom: 1px solid rgba(255,255,255,0.15);
            background: linear-gradient(135deg, #0B3D91 0%, #1565C0 60%, #1976D2 100%);
            flex-shrink: 0;
        }
        .sidebar-brand { display: flex; align-items: center; gap: 11px; }
        .logo-icon {
            width: 40px; height: 40px;
            background: linear-gradient(135deg, #FFD54F, #FFB300);
            border-radius: 10px; display: flex; align-items: center; justify-content: center;
            color: #0D47A1; font-weight: 800; font-size: 15px;
            box-shadow: 0 3px 12px rgba(255,179,0,0.35); flex-shrink: 0;
        }
        .sidebar-logo-img {
            height: 60px;
            width: auto;
            max-width: 110px;
            object-fit: contain;
            flex-shrink: 0;
            background: transparent;
            border-radius: 0;
            box-shadow: none;
        }
        .logo-text h1 { font-size: 16px; font-weight: 800; color: #FFF; letter-spacing: 0.5px; line-height: 1.2; }
        .logo-text .logo-sub { font-size: 9.5px; color: #90CAF9; font-weight: 500; letter-spacing: 0.3px; display: flex; align-items: center; gap: 6px; margin-top: 2px; }
        .logo-version { font-size: 7.5px; font-weight: 700; background: rgba(255,213,79,0.3); color: #FFD54F; padding: 1px 6px; border-radius: 3px; letter-spacing: 0.5px; }

        .sidebar-menu { flex: 1; overflow-y: auto; padding: 12px 10px; }
        .sidebar-menu::-webkit-scrollbar { width: 4px; }
        .sidebar-menu::-webkit-scrollbar-thumb { background: #D0D5DD; border-radius: 4px; }
        .sidebar-menu::-webkit-scrollbar-track { background: transparent; }

        .menu-section { margin-bottom: 6px; }
        .menu-section-label { padding: 8px 12px 6px; font-size: 9px; text-transform: uppercase; letter-spacing: 1.2px; color: var(--text-light); font-weight: 700; }
        .menu-item { margin-bottom: 3px; }
        .menu-link {
            display: flex; align-items: center; padding: 10px 12px; font-size: 13px; font-weight: 500;
            color: var(--text-body); cursor: pointer; transition: all 0.15s ease; border-radius: 10px; position: relative;
        }
        .menu-link:hover { background: #FFFFFF; box-shadow: 0 1px 4px rgba(23,43,77,0.06); color: var(--text-dark); }
        .menu-link.active { background: linear-gradient(135deg, #0D47A1, #1565C0); color: #FFFFFF; box-shadow: 0 2px 10px rgba(13,71,161,0.25); font-weight: 600; }
        .menu-link i.menu-icon {
            width: 34px; height: 34px; margin-right: 10px; font-size: 17px; flex-shrink: 0;
            display: flex; align-items: center; justify-content: center;
            border-radius: 8px; background: #EEF1F6; color: var(--blue-700); transition: all 0.15s ease;
        }
        .menu-link:hover i.menu-icon { background: #E3F2FD; color: var(--blue-800); }
        .menu-link.active i.menu-icon { background: rgba(255,255,255,0.18); color: #FFD54F; }
        .menu-link .menu-text { flex: 1; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; line-height: 1.3; }

        /* ===== SIDEBAR FOOTER ===== */
        .sidebar-footer {
            margin-top: auto;
            padding: 12px 14px; border-top: 1px solid var(--border-light);
            display: flex; align-items: center; gap: 10px; flex-shrink: 0; background: #FFFFFF;
        }
        .sidebar-footer .sf-avatar {
            width: 36px; height: 36px; border-radius: 10px;
            background: linear-gradient(135deg, #1565C0, #42A5F5);
            color: #FFF; display: flex; align-items: center; justify-content: center;
            font-weight: 700; font-size: 12px; flex-shrink: 0; box-shadow: 0 2px 6px rgba(21,101,192,0.25);
        }
        .sidebar-footer .sf-info { flex: 1; min-width: 0; }
        .sidebar-footer .sf-name { font-size: 12.5px; font-weight: 700; color: var(--text-dark); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .sidebar-footer .sf-role { font-size: 10px; color: var(--text-muted); font-weight: 500; }
        .sidebar-footer .sf-logout { width: 34px; height: 34px; display: flex; align-items: center; justify-content: center; color: var(--text-light); font-size: 18px; transition: all var(--transition); border-radius: 8px; }
        .sidebar-footer .sf-logout:hover { color: #FF5252; background: #FFEBEE; }

        /* ===== MAIN WRAPPER ===== */
        .main-wrapper { flex: 1; display: flex; flex-direction: column; overflow: hidden; min-width: 0; }

        .infobar {
            height: var(--infobar-h); background: linear-gradient(90deg, #0B3D91, #0D47A1, #1565C0);
            display: flex; align-items: center; padding: 0 20px; gap: 16px;
            font-size: 11px; color: rgba(255,255,255,0.65); flex-shrink: 0; overflow-x: auto; white-space: nowrap;
        }
        .infobar::-webkit-scrollbar { display: none; }
        .infobar-item { display: flex; align-items: center; gap: 5px; }
        .infobar-item i { font-size: 13px; color: #FFD54F; }
        .infobar-item strong { color: #E3F2FD; font-weight: 600; }
        .infobar-divider { width: 1px; height: 16px; background: rgba(255,255,255,0.12); flex-shrink: 0; }
        .infobar-sync { margin-left: auto; display: flex; align-items: center; gap: 5px; color: #69F0AE; font-weight: 500; font-size: 11px; }
        .infobar-sync i { font-size: 13px; }

        .topbar {
            height: var(--topbar-h); background: var(--card-bg); padding: 0 16px;
            display: flex; justify-content: space-between; align-items: center;
            border-bottom: 1px solid var(--border); flex-shrink: 0; position: relative; z-index: 50;
        }
        .topbar-left { display: flex; align-items: center; gap: 12px; min-width: 0; }
        .btn-toggle { font-size: 21px; color: var(--text-muted); display: none; padding: 4px; transition: color var(--transition); align-items: center; justify-content: center; width: 40px; height: 40px; }
        .btn-toggle:hover { color: var(--text-dark); }
        .breadcrumb { font-size: 12.5px; color: var(--text-muted); display: flex; align-items: center; gap: 5px; white-space: nowrap; overflow: hidden; }
        .breadcrumb i { font-size: 12px; flex-shrink: 0; }
        .breadcrumb b { color: var(--text-dark); font-weight: 600; }
        .topbar-right { display: flex; align-items: center; gap: 4px; flex-shrink: 0; }
        .topbar-btn { width: 36px; height: 36px; border-radius: var(--radius-sm); display: flex; align-items: center; justify-content: center; color: var(--text-muted); font-size: 19px; transition: all var(--transition); position: relative; }
        .topbar-btn:hover { background: var(--bg-main); color: var(--text-dark); }
        .topbar-sep { width: 1px; height: 22px; background: var(--border); margin: 0 6px; }
        .user-chip { display: flex; align-items: center; gap: 8px; padding: 4px 8px 4px 4px; border-radius: var(--radius-sm); transition: background var(--transition); cursor: pointer; }
        .user-chip:hover { background: #F4F5F7; }
        .user-chip-avatar { width: 30px; height: 30px; border-radius: var(--radius-sm); background: var(--blue-700); color: #FFF; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 11px; }
        .user-chip-info { line-height: 1.2; }
        .user-chip-name { font-size: 12px; font-weight: 600; color: var(--text-dark); }
        .user-chip-role { font-size: 10px; color: var(--text-muted); }

        /* ===== DASHBOARD ===== */
        .dashboard-content { flex: 1; overflow-y: auto; padding: 20px; padding-bottom: calc(20px + var(--footer-h)); }
        .dashboard-content::-webkit-scrollbar { width: 5px; }
        .dashboard-content::-webkit-scrollbar-thumb { background: #C1C7D0; border-radius: 5px; }

        /* Welcome Card Baru */
        .welcome-card {
            background: linear-gradient(135deg, #0B3D91 0%, #1565C0 50%, #1976D2 100%);
            border-radius: var(--radius-lg);
            padding: 24px;
            color: #FFF;
            display: flex;
            align-items: center;
            gap: 20px;
            box-shadow: 0 4px 20px rgba(21, 101, 192, 0.25);
            position: relative;
            overflow: hidden;
            margin-bottom: 20px;
        }
        .welcome-card::before {
            content: '';
            position: absolute;
            top: -50px; right: -50px;
            width: 150px; height: 150px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
        }
        .welcome-card::after {
            content: '';
            position: absolute;
            bottom: -30px; right: 20px;
            width: 80px; height: 80px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 50%;
        }
        .welcome-icon {
            width: 60px; height: 60px;
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
            border: 2px solid rgba(255, 255, 255, 0.3);
            position: relative; z-index: 1;
        }
        .welcome-content { flex: 1; position: relative; z-index: 1; }
        .welcome-content h2 { margin: 0 0 6px 0; font-size: 22px; font-weight: 800; letter-spacing: 0.5px; line-height: 1.2; }
        .welcome-content p { margin: 0; font-size: 13px; opacity: 0.95; line-height: 1.5; max-width: 700px; }
        .welcome-actions { position: relative; z-index: 1; display: flex; gap: 10px; flex-shrink: 0; }
        
        .btn-white {
            background: rgba(255,255,255,0.2);
            color: #FFF;
            padding: 10px 20px;
            border-radius: var(--radius-sm);
            font-weight: 600;
            font-size: 12.5px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all var(--transition);
            border: 1px solid rgba(255,255,255,0.4);
            backdrop-filter: blur(5px);
        }
        .btn-white:hover { background: rgba(255,255,255,0.3); transform: translateY(-2px); }

        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; margin-bottom: 20px; }
        .stat-card { border-radius: var(--radius-md); border: none; padding: 16px; display: flex; gap: 12px; align-items: flex-start; transition: all var(--transition); position: relative; overflow: hidden; color: #FFF; cursor: default; }
        .stat-card::before { content: ''; position: absolute; top: -25px; right: -25px; width: 80px; height: 80px; border-radius: 50%; background: rgba(255,255,255,0.08); }
        .stat-card::after { content: ''; position: absolute; bottom: -35px; left: -15px; width: 65px; height: 65px; border-radius: 50%; background: rgba(255,255,255,0.05); }
        .stat-card:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(0,0,0,0.18); }
        .stat-card.sc-blue { background: linear-gradient(135deg, #1565C0, #1E88E5, #42A5F5); box-shadow: 0 3px 12px rgba(21,101,192,0.25); }
        .stat-card.sc-green { background: linear-gradient(135deg, #00695C, #00897B, #26A69A); box-shadow: 0 3px 12px rgba(0,137,123,0.25); }
        .stat-card.sc-gold { background: linear-gradient(135deg, #E65100, #F57C00, #FFB74D); box-shadow: 0 3px 12px rgba(245,124,0,0.25); }
        .stat-card.sc-purple { background: linear-gradient(135deg, #4A148C, #7B1FA2, #AB47BC); box-shadow: 0 3px 12px rgba(74,20,140,0.25); }
        .stat-icon { width: 42px; height: 42px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0; background: rgba(255,255,255,0.18); color: #FFF; }
        .stat-body { flex: 1; min-width: 0; position: relative; z-index: 1; }
        .stat-body .stat-label { font-size: 10.5px; color: rgba(255,255,255,0.78); font-weight: 600; text-transform: uppercase; letter-spacing: 0.3px; margin-bottom: 4px; }
        .stat-body .stat-value { font-size: 24px; font-weight: 800; color: #FFFFFF; line-height: 1; }
        .stat-body .stat-sub { font-size: 10.5px; color: rgba(255,255,255,0.7); margin-top: 5px; display: flex; align-items: center; gap: 4px; }

        .chart-section { display: grid; grid-template-columns: 3fr 2fr; gap: 16px; margin-bottom: 20px; }
        .card { border-radius: var(--radius-md); overflow: hidden; border: 1px solid var(--border-light); background: var(--card-bg); }
        .card-header { padding: 14px 16px; display: flex; justify-content: space-between; align-items: center; }
        .card-header h3 { font-size: 13px; font-weight: 700; display: flex; align-items: center; gap: 7px; }
        .card-header h3 i { font-size: 15px; }
        .card-header-link { font-size: 11px; font-weight: 600; display: flex; align-items: center; gap: 4px; transition: gap var(--transition); color: var(--blue-700); }
        .card-header-link:hover { gap: 7px; }
        .card-body { padding: 16px; }
        .card.ch-blue .card-header { background: linear-gradient(135deg, #1565C0, #1E88E5); color: #FFF; }
        .card.ch-blue .card-header h3 i { color: #FFD54F; }
        .card.ch-blue .card-header-link { color: #BBDEFB; }
        .card.ch-blue .card-header-link:hover { color: #FFF; }
        .card.ch-green .card-header { background: linear-gradient(135deg, #00695C, #00897B); color: #FFF; }
        .card.ch-green .card-header h3 i { color: #A5D6A7; }
        .card.ch-green .card-header-link { color: #B2DFDB; }
        .card.ch-green .card-header-link:hover { color: #FFF; }
        .card.ch-purple .card-header { background: linear-gradient(135deg, #4A148C, #7B1FA2); color: #FFF; }
        .card.ch-purple .card-header h3 i { color: #CE93D8; }
        .card.ch-purple .card-header-link { color: #E1BEE7; }
        .card.ch-purple .card-header-link:hover { color: #FFF; }
        .card.ch-orange .card-header { background: linear-gradient(135deg, #E65100, #F57C00); color: #FFF; }
        .card.ch-orange .card-header h3 i { color: #FFE0B2; }
        .card.ch-orange .card-header-link { color: #FFE0B2; }
        .card.ch-orange .card-header-link:hover { color: #FFF; }
        
        /* Card Style untuk Developer (Biru Gelap) */
        .card.ch-dev .card-header { background: linear-gradient(135deg, #1e293b, #334155, #475569); color: #FFF; }

        .table-wrap { overflow-x: auto; -webkit-overflow-scrolling: touch; }
        .premium-table { width: 100%; border-collapse: collapse; min-width: 500px; }
        .premium-table th { text-align: left; font-size: 10px; color: var(--text-muted); font-weight: 700; text-transform: uppercase; letter-spacing: 0.4px; padding: 8px 10px; background: #F7F8FA; border-bottom: 2px solid var(--border-light); }
        .premium-table td { padding: 10px; font-size: 12.5px; color: var(--text-body); border-bottom: 1px solid var(--border-light); }
        .premium-table tr:last-child td { border-bottom: none; }
        .premium-table tr:hover td { background: #FAFBFC; }
        .td-bold { font-weight: 600; color: var(--text-dark); }
        .pill { padding: 2px 9px; border-radius: 20px; font-size: 10.5px; font-weight: 600; display: inline-flex; align-items: center; gap: 4px; white-space: nowrap; }
        .pill-green { background: var(--success-bg); color: #006644; }
        .pill-gold { background: var(--warning-bg); color: #975600; }
        .pill-blue { background: var(--info-bg); color: #0747A6; }
        .pill-red { background: var(--danger-bg); color: #BF2600; }
        .progress { height: 6px; border-radius: 3px; background: #e2e8f0; overflow: hidden; }
        .progress-bar { height: 100%; border-radius: 3px; }
        .progress-bar-wrap { display: flex; flex-direction: column; gap: 2px; min-width: 100px; }

        /* ===== QUICK MENU ===== */
        .quick-menu-card-v2 {
            background: #fff; border-radius: 16px;
            padding: 20px;
            border: 1px solid var(--border-light);
            box-shadow: var(--shadow-sm);
            margin-bottom: 20px;
        }
        .qm-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; }
        .qm-header h3 { font-size: 14px; font-weight: 700; color: var(--text-dark); }
        .qm-grid-v2 { display: grid; grid-template-columns: repeat(6, 1fr); gap: 12px; }
        .qm-item-v2 {
            display: flex; flex-direction: column; align-items: center; gap: 8px;
            cursor: pointer; transition: var(--transition);
        }
        .qm-item-v2:hover { transform: translateY(-3px); }
        .qm-icon-circle {
            width: 44px; height: 44px;
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 20px; color: #fff;
            box-shadow: 0 4px 10px rgba(0,0,0,0.08);
            transition: var(--transition);
        }
        .qm-item-v2:hover .qm-icon-circle { transform: scale(1.1); box-shadow: 0 6px 14px rgba(0,0,0,0.15); }
        .qm-label-v2 { font-size: 10px; font-weight: 600; color: var(--text-dark); text-align: center; line-height: 1.2; }
        .bg-blue { background: linear-gradient(135deg, #42A5F5, #1976D2); }
        .bg-purple { background: linear-gradient(135deg, #AB47BC, #7B1FA2); }
        .bg-orange { background: linear-gradient(135deg, #FF9800, #F57C00); }
        .bg-green { background: linear-gradient(135deg, #66BB6A, #43A047); }
        .bg-teal { background: linear-gradient(135deg, #26A69A, #00897B); }
        .bg-indigo { background: linear-gradient(135deg, #5C6BC0, #3949AB); }
        .bg-cyan { background: linear-gradient(135deg, #26C6DA, #00ACC1); }
        .bg-slate { background: linear-gradient(135deg, #90A4AE, #607D8B); }

        /* Layout Grid yang diperbarui untuk menampung 3 card (Gelombang, Profil, Developer) */
        .content-grid { display: grid; grid-template-columns: 3.5fr 1fr 1fr; gap: 16px; margin-bottom: 20px; }

        /* ===== FOOTER ===== */
        .app-footer {
            height: var(--footer-h); background: #F7F8FA; border-top: 1px solid var(--border-light);
            display: flex; align-items: center; justify-content: space-between;
            padding: 0 20px; font-size: 10px; color: var(--text-light); flex-shrink: 0;
        }
        .app-footer .footer-left { display: flex; align-items: center; gap: 12px; white-space: nowrap; overflow: hidden; }
        .app-footer .footer-copyright { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .app-footer .footer-right { display: flex; align-items: center; gap: 12px; flex-shrink: 0; }
        .footer-security { display: flex; align-items: center; gap: 4px; color: var(--success); font-weight: 600; }
        .footer-security i { font-size: 12px; }
        .footer-version { font-weight: 600; color: var(--text-muted); white-space: nowrap; }

        /* ===== MODAL ===== */
        .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(6,16,31,0.6); backdrop-filter: blur(4px); z-index: 500; align-items: center; justify-content: center; padding: 20px; }
        .modal-overlay.show { display: flex; }
        .modal-box { background: var(--card-bg); border-radius: var(--radius-lg); max-width: 420px; width: 100%; overflow: hidden; animation: modalIn 0.25s ease; box-shadow: 0 20px 60px rgba(0,0,0,0.25); }
        @keyframes modalIn { from { opacity: 0; transform: scale(0.95) translateY(10px); } to { opacity: 1; transform: scale(1) translateY(0); } }
        .modal-header-app { background: linear-gradient(135deg, #0B3D91, #1565C0, #1976D2); padding: 28px 24px; text-align: center; color: #FFF; position: relative; overflow: hidden; }
        .modal-logo-big { width: 60px; height: 60px; background: linear-gradient(135deg, #FFD54F, #FFB300); border-radius: 14px; display: flex; align-items: center; justify-content: center; color: #0D47A1; font-weight: 800; font-size: 22px; margin: 0 auto 12px; box-shadow: 0 4px 16px rgba(255,179,0,0.4); position: relative; z-index: 1; }
        .modal-header-app h3 { font-size: 20px; font-weight: 800; position: relative; z-index: 1; }
        .modal-header-app .modal-ver { font-size: 11px; color: #90CAF9; font-weight: 500; margin-top: 4px; position: relative; z-index: 1; }
        .modal-body-app { padding: 20px 24px; }
        .modal-info-row { display: flex; align-items: center; gap: 10px; padding: 10px 0; border-bottom: 1px solid var(--border-light); }
        .modal-info-row:last-child { border-bottom: none; }
        .modal-info-row i { font-size: 18px; color: var(--blue-700); flex-shrink: 0; width: 22px; text-align: center; }
        .modal-info-row .mir-label { font-size: 10px; color: var(--text-muted); font-weight: 500; text-transform: uppercase; letter-spacing: 0.3px; }
        .modal-info-row .mir-value { font-size: 12.5px; color: var(--text-dark); font-weight: 600; }
        .modal-close-btn { width: 100%; padding: 12px; background: linear-gradient(135deg, #1565C0, #1976D2); color: #FFF; font-weight: 700; font-size: 13px; cursor: pointer; transition: background var(--transition); }
        .modal-close-btn:hover { background: linear-gradient(135deg, #0D47A1, #1565C0); }

        .toast-container { position: fixed; top: 16px; right: 16px; z-index: 9999; display: flex; flex-direction: column; gap: 8px; }
        .toast { background: var(--card-bg); border-radius: var(--radius-sm); box-shadow: var(--shadow-lg); border-left: 4px solid var(--blue-700); padding: 12px 14px; display: flex; align-items: flex-start; gap: 8px; min-width: 260px; max-width: 360px; animation: slideInRight 0.3s ease, fadeOut 0.3s ease 3.7s forwards; }
        .toast-success { border-left-color: var(--success); }
        .toast i { font-size: 16px; margin-top: 1px; }
        .toast-success i { color: var(--success); }
        .toast-body { flex: 1; }
        .toast-body strong { font-size: 12px; color: var(--text-dark); display: block; margin-bottom: 1px; }
        .toast-body p { font-size: 11px; color: var(--text-muted); }
        .toast-close { color: var(--text-muted); font-size: 14px; padding: 2px; cursor: pointer; }
        @keyframes slideInRight { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
        @keyframes fadeOut { to { opacity: 0; transform: translateX(40px); } }

        @media (max-width: 1280px) { .chart-section { grid-template-columns: 1fr; } }
        @media (max-width: 1024px) { 
            .stats-grid { grid-template-columns: repeat(2, 1fr); } 
            .content-grid { grid-template-columns: 1fr; } 
        }
        @media (max-width: 768px) {
            :root { --topbar-h: 52px; --footer-h: 32px; }
            .sidebar { position: fixed; left: 0; top: 0; transform: translateX(-100%); box-shadow: var(--shadow-lg); width: 286px; }
            .sidebar.open { transform: translateX(0); }
            .btn-toggle { display: flex; }
            .infobar { display: none; }
            .stats-grid { grid-template-columns: 1fr 1fr; gap: 10px; }
            .dashboard-content { padding: 14px; }
            .user-chip-info { display: none; }
            .stat-card { padding: 14px; }
            .stat-body .stat-value { font-size: 22px; }
            .qm-grid-v2 { grid-template-columns: repeat(3, 1fr); gap: 12px; }
            
            /* Welcome Card Mobile */
            .welcome-card { flex-direction: column; text-align: center; padding: 20px; gap: 16px; }
            .welcome-actions { width: 100%; }
            .welcome-actions button { flex: 1; justify-content: center; }
        }
        @media (max-width: 480px) {
            :root { --topbar-h: 50px; --footer-h: 30px; }
            .stats-grid { grid-template-columns: 1fr 1fr; gap: 8px; }
            .stat-card { padding: 12px; gap: 10px; }
            .stat-icon { width: 36px; height: 36px; font-size: 17px; }
            .stat-body .stat-value { font-size: 20px; }
            .dashboard-content { padding: 12px; }
            .card-body { padding: 12px; }
            .card-header { padding: 12px 14px; }
            .app-footer { flex-direction: column; height: auto; padding: 6px 12px; gap: 2px; align-items: center; }
            .topbar { padding: 0 10px; }
            .topbar-sep { display: none; }
            .breadcrumb { font-size: 11.5px; }
            .modal-box { margin: 10px; }
            .toast { min-width: 220px; max-width: 300px; }
            .qm-grid-v2 { grid-template-columns: repeat(3, 1fr); }
        }
        @media (max-width: 360px) { .stats-grid { grid-template-columns: 1fr; } }
        @media (prefers-reduced-motion: reduce) { *, *::before, *::after { animation-duration: 0.01ms !important; transition-duration: 0.01ms !important; } }
    </style>
</head>
<body>

    <div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

    <!-- ===== SIDEBAR ===== -->
    <aside class="sidebar" id="sidebar" role="navigation" aria-label="Menu utama">
        <div class="sidebar-header">
            <div class="sidebar-brand">
                <?php if(!empty($logoPath)): ?>
                    <img src="<?= $logoPath ?>" alt="Logo Sekolah" class="sidebar-logo-img">
                <?php else: ?>
                    <div class="logo-icon">ES</div>
                <?php endif; ?>
                <div class="logo-text"><h1>E-SPMB</h1><span class="logo-sub">Sistem PPDB Online <span class="logo-version">v2.0</span></span></div>
            </div>
        </div>
        <nav class="sidebar-menu">
            <div class="menu-section">
                <div class="menu-item"><a href="beranda" class="menu-link active"><i class="ph ph-squares-four menu-icon"></i><span class="menu-text">Dashboard</span></a></div>
            </div>

            <?php if (in_array($levelUser, ['admin'])): ?>
            <div class="menu-section">
                <div class="menu-section-label">Master Data</div>
                <div class="menu-item"><a href="data_sekolah" class="menu-link"><i class="ph ph-buildings menu-icon"></i><span class="menu-text">Data Sekolah</span></a></div>
                <div class="menu-item"><a href="data_jurusan" class="menu-link"><i class="ph ph-books menu-icon"></i><span class="menu-text">Data Jurusan</span></a></div>
                <div class="menu-item"><a href="data_tahun_ajaran" class="menu-link"><i class="ph ph-calendar-blank menu-icon"></i><span class="menu-text">Tahun Ajaran</span></a></div>
                <div class="menu-item"><a href="data_gelombang" class="menu-link"><i class="ph ph-waves menu-icon"></i><span class="menu-text">Data Gelombang</span></a></div>
                 <div class="menu-item"><a href="setting_web" class="menu-link"><i class="ph ph-gear-six menu-icon"></i><span class="menu-text">Setting Web</span></a></div>
               
            </div>

            <div class="menu-section">
                <div class="menu-section-label">Pengaturan Dokumen</div>
                <div class="menu-item"><a href="kop_surat" class="menu-link"><i class="ph ph-file-text menu-icon"></i><span class="menu-text">Kop Surat</span></a></div>
                <div class="menu-item"><a href="ttd_kepsek" class="menu-link"><i class="ph ph-signature menu-icon"></i><span class="menu-text">TTD Kepsek</span></a></div>
            </div>

            <div class="menu-section">
                <div class="menu-section-label">Sistem</div>
                <div class="menu-item"><a href="user" class="menu-link"><i class="ph ph-users-three menu-icon"></i><span class="menu-text">Kelola User</span></a></div>
            </div>
            <?php endif; ?>

            <?php if (in_array($levelUser, ['admin', 'panitia', 'kepsek'])): ?>
            <div class="menu-section">
                <div class="menu-section-label">Penerimaan</div>
                <?php if (in_array($levelUser, ['admin', 'panitia'])): ?>
                <div class="menu-item"><a href="data_siswa" class="menu-link"><i class="ph ph-student menu-icon"></i><span class="menu-text">Data Peserta</span></a></div>
                <div class="menu-item"><a href="formulir" class="menu-link"><i class="ph ph-pencil-simple menu-icon"></i><span class="menu-text">Input Formulir</span></a></div>
                <?php endif; ?>
                <div class="menu-item"><a href="verifikasi_data" class="menu-link"><i class="ph ph-check-circle menu-icon"></i><span class="menu-text">Verifikasi Data</span></a></div>
                <div class="menu-item"><a href="bukti_lulus" class="menu-link"><i class="ph ph-certificate menu-icon"></i><span class="menu-text">Bukti Lulus</span></a></div>
                <?php if (in_array($levelUser, ['admin', 'panitia'])): ?>
                <div class="menu-item"><a href="bukti_tidak_lulus" class="menu-link"><i class="ph ph-x-circle menu-icon"></i><span class="menu-text">Surat Tolak</span></a></div>
                <div class="menu-item"><a href="tanda_terima" class="menu-link"><i class="ph ph-receipt menu-icon"></i><span class="menu-text">Tanda Terima</span></a></div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </nav>

        <div class="sidebar-footer">
            <div class="sf-avatar"><?= getUserInitials($namaUser) ?></div>
            <div class="sf-info">
                <div class="sf-name"><?= htmlspecialchars($namaUser) ?></div>
                <div class="sf-role"><?= $levelLabel ?></div>
            </div>
            <a href="logout.php" class="sf-logout" aria-label="Keluar" onclick="return confirm('Anda yakin ingin keluar dari sistem?')"><i class="ph ph-sign-out"></i></a>
        </div>
    </aside>

    <!-- ===== MAIN ===== -->
    <div class="main-wrapper">
        <div class="infobar">
            <div class="infobar-item"><i class="ph ph-graduation-cap"></i><span><?= htmlspecialchars($namaSekolah) ?></span></div><div class="infobar-divider"></div>
            <div class="infobar-item"><i class="ph ph-identification-card"></i><span>NPSN: <strong><?= htmlspecialchars($npsn) ?></strong></span></div><div class="infobar-divider"></div>
            <div class="infobar-item"><i class="ph ph-calendar-check"></i><span>TA <strong><?= htmlspecialchars($tahunAjaranAktif) ?></strong></span></div><div class="infobar-divider"></div>
            <div class="infobar-item"><i class="ph ph-shield-check"></i><span>Akreditasi <strong><?= htmlspecialchars($akreditasi) ?></strong></span></div>
            <div class="infobar-sync"><i class="ph-fill ph-check-circle"></i> Data Tersinkronisasi</div>
        </div>
        
        <header class="topbar">
            <div class="topbar-left">
                <button class="btn-toggle" onclick="toggleSidebar()" aria-label="Menu"><i class="ph ph-list"></i></button>
                <div class="breadcrumb"><i class="ph ph-house"></i> E-SPMB <i class="ph ph-caret-right"></i> <b>Dashboard</b></div>
            </div>
            <div class="topbar-right">
                <button class="topbar-btn" onclick="window.location.reload()" aria-label="Refresh"><i class="ph ph-arrows-clockwise"></i></button>
                <button class="topbar-btn" onclick="openAboutModal()" aria-label="Info"><i class="ph ph-info"></i></button>
                <button class="topbar-btn" onclick="toggleFullscreen()" aria-label="Fullscreen"><i class="ph ph-arrows-out"></i></button>
                <div class="topbar-sep"></div>
                <div class="user-chip">
                    <div class="user-chip-avatar"><?= getUserInitials($namaUser) ?></div>
                    <div class="user-chip-info">
                        <div class="user-chip-name"><?= htmlspecialchars($namaUser) ?></div>
                        <div class="user-chip-role"><?= $levelLabel ?></div>
                    </div>
                </div>
            </div>
        </header>

        <section class="dashboard-content">
            <!-- WELCOME CARD (BARU) -->
            <div class="welcome-card">
                <div class="welcome-icon">
                    <i class="ph-fill ph-hand-waving" style="font-size: 32px; color: #FFD54F;"></i>
                </div>
                <div class="welcome-content">
                    <h2>Selamat Datang, <?= htmlspecialchars($namaUser) ?>!</h2>
                    <p><?= $sambutan ?></p>
                </div>
                <div class="welcome-actions">
                    <button class="btn-white" onclick="showToast('success','Diperbarui','Data dashboard berhasil disegarkan.'); setTimeout(function(){location.reload()},1500)">
                        <i class="ph ph-arrows-clockwise"></i> Segarkan
                    </button>
                </div>
            </div>

            <!-- STAT CARDS -->
            <div class="stats-grid">
                <div class="stat-card sc-blue">
                    <div class="stat-icon"><i class="ph ph-users"></i></div>
                    <div class="stat-body">
                        <div class="stat-label">Total Pendaftar</div>
                        <div class="stat-value" data-count="<?= $total_pendaftar ?>">0</div>
                        <div class="stat-sub">Tahun Ajaran Aktif</div>
                    </div>
                </div>
                <div class="stat-card sc-green">
                    <div class="stat-icon"><i class="ph ph-check-circle"></i></div>
                    <div class="stat-body">
                        <div class="stat-label">Lulus Verifikasi</div>
                        <div class="stat-value" data-count="<?= $verifikasi_lulus ?>">0</div>
                        <div class="stat-sub">Dinyatakan Lulus</div>
                    </div>
                </div>
                <div class="stat-card sc-gold">
                    <div class="stat-icon"><i class="ph ph-armchair"></i></div>
                    <div class="stat-body">
                        <div class="stat-label">Sisa Kuota</div>
                        <div class="stat-value" data-count="<?= $sisa_kuota ?>">0</div>
                        <div class="stat-sub">Kuota tersedia</div>
                    </div>
                </div>
                <div class="stat-card sc-purple">
                    <div class="stat-icon"><i class="ph ph-x-circle"></i></div>
                    <div class="stat-body">
                        <div class="stat-label">Ditolak</div>
                        <div class="stat-value" data-count="<?= $status_ditolak ?>">0</div>
                        <div class="stat-sub">Tidak memenuhi syarat</div>
                    </div>
                </div>
            </div>

            <!-- QUICK MENU (Daftar Ulang & Rincian Bayar DIHAPUS) -->
            <div class="quick-menu-card-v2">
                <div class="qm-header">
                    <h3>Akses Cepat</h3>
                </div>
                <div class="qm-grid-v2">
                    <?php if (in_array($levelUser, ['admin', 'panitia'])): ?>
                    <a href="formulir.php" class="qm-item-v2">
                        <div class="qm-icon-circle bg-purple"><i class="ph-fill ph-pencil-simple"></i></div>
                        <div class="qm-label-v2">Input Formulir</div>
                    </a>
                    <?php endif; ?>
                    <a href="verifikasi_data.php" class="qm-item-v2">
                        <div class="qm-icon-circle bg-orange"><i class="ph-fill ph-check-circle"></i></div>
                        <div class="qm-label-v2">Verifikasi</div>
                    </a>
                    <a href="data_siswa.php" class="qm-item-v2">
                        <div class="qm-icon-circle bg-green"><i class="ph-fill ph-users"></i></div>
                        <div class="qm-label-v2">Data Peserta</div>
                    </a>
                    <a href="bukti_lulus.php" class="qm-item-v2">
                        <div class="qm-icon-circle bg-indigo"><i class="ph-fill ph-certificate"></i></div>
                        <div class="qm-label-v2">Bukti Lulus</div>
                    </a>
                    <a href="data_gelombang.php" class="qm-item-v2">
                        <div class="qm-icon-circle bg-cyan"><i class="ph-fill ph-waves"></i></div>
                        <div class="qm-label-v2">Gelombang</div>
                    </a>
                    <?php if (in_array($levelUser, ['admin'])): ?>
                    <a href="user.php" class="qm-item-v2">
                        <div class="qm-icon-circle bg-blue"><i class="ph-fill ph-users-three"></i></div>
                        <div class="qm-label-v2">Kelola User</div>
                    </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- CHARTS -->
            <div class="chart-section">
                <div class="card ch-blue">
                    <div class="card-header">
                        <h3><i class="ph ph-chart-bar"></i> Statistik Pendaftar per Gelombang</h3>
                        <a href="data_siswa.php" class="card-header-link">Detail <i class="ph ph-arrow-right"></i></a>
                    </div>
                    <div class="card-body" style="height:320px; position:relative;">
                        <canvas id="spmbChart"></canvas>
                    </div>
                </div>
                <div class="card ch-green">
                    <div class="card-header">
                        <h3><i class="ph ph-chart-pie-slice"></i> Status Verifikasi</h3>
                        <a href="verifikasi_data.php" class="card-header-link">Detail <i class="ph ph-arrow-right"></i></a>
                    </div>
                    <div class="card-body" style="height:320px; position:relative; display:flex; align-items:center; justify-content:center;">
                        <canvas id="donutChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- CONTENT GRID (Diperbarui 3 Kolom) -->
            <div class="content-grid">
                <!-- GELOMBANG TABLE -->
                <div class="card ch-orange">
                    <div class="card-header">
                        <h3><i class="ph ph-waves"></i> Data Gelombang Aktif</h3>
                        <a href="data_gelombang.php" class="card-header-link">Kelola <i class="ph ph-arrow-right"></i></a>
                    </div>
                    <div class="card-body" style="padding:0">
                        <div class="table-wrap">
                            <table class="premium-table">
                                <thead>
                                    <tr>
                                        <th>Nama Gelombang</th>
                                        <th>Kuota</th>
                                        <th>Pendaftar</th>
                                        <th>Progress</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if($adaGelombang): ?>
                                        <?php foreach($gelombangData as $g): ?>
                                        <tr>
                                            <td class="td-bold"><?= htmlspecialchars($g['nama_gelombang']) ?></td>
                                            <td><?= number_format($g['kuota']) ?></td>
                                            <td><?= $g['jumlah_siswa'] ?> Siswa</td>
                                            <td><?= getProgressKuota((int)$g['jumlah_siswa'], (int)$g['kuota']) ?></td>
                                            <td><?= getBadgeStatusGelombang($g['status']) ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr><td colspan="5" style="text-align:center;padding:20px;color:var(--text-muted)">Tidak ada data gelombang</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- PROFIL SEKOLAH -->
                <div class="card ch-purple">
                    <div class="card-header">
                        <h3><i class="ph ph-buildings"></i> Profil Sekolah</h3>
                    </div>
                    <div class="card-body">
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px 20px;">
                            <div style="grid-column:span 2"><label style="display:block;font-size:9px;color:var(--text-muted);font-weight:700;text-transform:uppercase;letter-spacing:0.5px;margin-bottom:2px">Nama Sekolah</label><span style="display:block;font-size:13px;font-weight:700;color:var(--text-dark)"><?= htmlspecialchars($namaSekolah) ?></span></div>
                            <div><label style="display:block;font-size:9px;color:var(--text-muted);font-weight:700;text-transform:uppercase;letter-spacing:0.5px;margin-bottom:2px">NPSN</label><span style="display:block;font-size:13px;font-weight:600;color:var(--text-dark)"><?= htmlspecialchars($npsn) ?></span></div>
                            <div><label style="display:block;font-size:9px;color:var(--text-muted);font-weight:700;text-transform:uppercase;letter-spacing:0.5px;margin-bottom:2px">Kepala Sekolah</label><span style="display:block;font-size:13px;font-weight:600;color:var(--text-dark)"><?= htmlspecialchars($kepsek) ?></span></div>
                            <div><label style="display:block;font-size:9px;color:var(--text-muted);font-weight:700;text-transform:uppercase;letter-spacing:0.5px;margin-bottom:2px">TA Aktif</label><span style="display:block;font-size:13px;font-weight:600;color:var(--text-dark)"><?= htmlspecialchars($tahunAjaranAktif) ?></span></div>
                            <div><label style="display:block;font-size:9px;color:var(--text-muted);font-weight:700;text-transform:uppercase;letter-spacing:0.5px;margin-bottom:2px">Akreditasi</label>
                                <span style="display:block;font-size:13px;font-weight:600;">
                                    <span class="pill" style="background:<?= $akrBadge['bg'] ?>;color:#fff;"><i class="ph <?= $akrBadge['icon'] ?>"></i> <?= htmlspecialchars($akreditasi) ?></span>
                                </span>
                            </div>
                        </div>
                        <div style="margin-top:18px;padding:12px;background:var(--info-bg);border-radius:var(--radius-sm);color:var(--info);font-size:11px;font-weight:600;display:flex;align-items:center;gap:8px;">
                            <i class="ph ph-info" style="font-size:16px;flex-shrink:0;"></i> <?= $sambutan ?>
                        </div>
                    </div>
                </div>

                <!-- INFO DEVELOPER (BARU) -->
                <div class="card ch-dev">
                    <div class="card-header">
                        <h3><i class="ph ph-code"></i> Info Developer</h3>
                    </div>
                    <div class="card-body">
                        <div style="text-align:center; margin-bottom:16px;">
                            <div style="width:50px; height:50px; background:rgba(255,255,255,0.15); border-radius:50%; margin:0 auto 8px; display:flex; align-items:center; justify-content:center;">
                                <i class="ph-fill ph-user-circle" style="font-size:32px; color:#fff;"></i>
                            </div>
                            <div style="font-size:14px; font-weight:700; color:var(--text-dark);">Nanda Saputra</div>
                            <div style="font-size:11px; color:var(--text-muted); margin-top:4px; opacity:0.9;">Developer Aplikasi</div>
                        </div>
                        <div style="display:flex; justify-content:center; gap:12px; margin-bottom:16px;">
                            <div style="text-align:center;">
                                <i class="ph-fill ph-google-play-logo" style="font-size:24px; color:var(--text-muted); display:block;"></i>
                                <span style="font-size:9px; color:var(--text-muted);">PlayStore</span>
                            </div>
                            <div style="text-align:center;">
                                <i class="ph-fill ph-apple-logo" style="font-size:24px; color:var(--text-muted); display:block;"></i>
                                <span style="font-size:9px; color:var(--text-muted);">iPhone</span>
                            </div>
                        </div>
                        <div style="display:flex; flex-direction:column; gap:8px;">
                            <a href="https://wa.me/6288299172179" target="_blank" style="display:flex; align-items:center; gap:10px; padding:10px; background:var(--success-bg); border-radius:var(--radius-sm); text-decoration:none; color:#006644; font-size:12px; font-weight:600; transition:0.2s;">
                                <i class="ph-fill ph-whatsapp-logo" style="font-size:18px;"></i>
                                <span>088299172179</span>
                            </a>
                            <a href="mailto:nsaputra0688@gmail.com" style="display:flex; align-items:center; gap:10px; padding:10px; background:rgba(255,255,255,0.1); border:1px solid var(--border-light); border-radius:var(--radius-sm); text-decoration:none; color:#e2e8f0; font-size:12px; font-weight:600; transition:0.2s;">
                                <i class="ph-fill ph-envelope-simple" style="font-size:18px;"></i>
                                <span>nsaputra0688@gmail.com</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

        </section>

        <footer class="app-footer">
            <div class="footer-left"><span class="footer-copyright">Hak Cipta &copy; <?= date('Y') ?> Panitia PPDB. All rights reserved.</span></div>
            <div class="footer-right"><span class="footer-security"><i class="ph-fill ph-shield-check"></i> Terlindungi</span><span class="footer-version">E-SPMB v2.0</span></div>
        </footer>
    </div>

    <!-- MODAL TENTANG -->
    <div class="modal-overlay" id="aboutModal">
        <div class="modal-box">
            <div class="modal-header-app">
                <?php if(!empty($logoPath)): ?>
    <img src="<?= $logoPath ?>" alt="Logo" style="height:56px;width:auto;max-width:56px;object-fit:contain;border-radius:12px;">
<?php else: ?>
    <div class="modal-logo-big">ES</div>
<?php endif; ?>
                <h3>E-SPMB</h3>
                <div class="modal-ver">Sistem Penerimaan Murid Baru &mdash; Version 2.0</div>
            </div>
            <div class="modal-body-app">
                <div class="modal-info-row"><i class="ph ph-app-window"></i><div><div class="mir-label">Nama Aplikasi</div><div class="mir-value">E-SPMB (Sistem PPDB Online)</div></div></div>
                <div class="modal-info-row"><i class="ph ph-tag"></i><div><div class="mir-label">Versi</div><div class="mir-value">Version 2.0 &copy; <?= date('Y') ?></div></div></div>
                <div class="modal-info-row"><i class="ph ph-user-circle"></i><div><div class="mir-label">Login Sebagai</div><div class="mir-value"><?= htmlspecialchars($namaUser) ?> (<?= $levelLabel ?>)</div></div></div>
                <div class="modal-info-row"><i class="ph ph-buildings"></i><div><div class="mir-label">Sekolah</div><div class="mir-value"><?= htmlspecialchars($namaSekolah) ?></div></div></div>
            </div>
            <button class="modal-close-btn" onclick="closeAboutModal()">Tutup</button>
        </div>
    </div>

    <div class="toast-container" id="toastContainer"></div>

    <script>
        function toggleSidebar(){document.getElementById('sidebar').classList.toggle('open');document.getElementById('sidebarOverlay').classList.toggle('show')}
        function closeSidebar(){document.getElementById('sidebar').classList.remove('open');document.getElementById('sidebarOverlay').classList.remove('show')}
        document.querySelectorAll('.sidebar .menu-link[href],.sidebar .submenu a[href]').forEach(function(l){l.addEventListener('click',function(){if(window.innerWidth<=768)closeSidebar()})});
        
        function openAboutModal(){document.getElementById('aboutModal').classList.add('show')}
        function closeAboutModal(){document.getElementById('aboutModal').classList.remove('show')}
        document.getElementById('aboutModal').addEventListener('click',function(e){if(e.target===this)closeAboutModal()});
        
        function showToast(t,ti,m){var c=document.getElementById('toastContainer'),ic={success:'ph-fill ph-check-circle',warning:'ph-fill ph-warning-circle',error:'ph-fill ph-x-circle',info:'ph-fill ph-info'},ts=document.createElement('div');ts.className='toast toast-'+t;ts.innerHTML='<i class="'+(ic[t]||ic.info)+'"></i><div class="toast-body"><strong>'+ti+'</strong><p>'+m+'</p></div><button class="toast-close" onclick="this.parentElement.remove()"><i class="ph ph-x"></i></button>';c.appendChild(ts);setTimeout(function(){if(ts.parentElement)ts.remove()},4000)}
        
        function toggleFullscreen(){if(!document.fullscreenElement)document.documentElement.requestFullscreen().catch(function(){});else document.exitFullscreen()}
        
        function animateCounters(){document.querySelectorAll('.stat-value[data-count]').forEach(function(c){var t=parseInt(c.getAttribute('data-count')),d=1200,s=Math.ceil(t/(d/16)),cu=0,timer=setInterval(function(){cu+=s;if(cu>=t){cu=t;clearInterval(timer)}c.textContent=cu.toLocaleString('id-ID')},16)})}
        
        function highlightActiveMenu(){var cp=window.location.pathname.split('/').pop()||'beranda.php';document.querySelectorAll('.menu-item > a.menu-link').forEach(function(l){var h=l.getAttribute('href');if(h&&h!=='#'&&h===cp){document.querySelectorAll('.menu-link').forEach(function(x){x.classList.remove('active')});l.classList.add('active')}})}
        
        // Chart.js Configuration
        const chartLabels       = <?= json_encode($labels) ?>;
        const chartDataPendaftar= <?= json_encode($dataSiswa) ?>;
        const chartDataLulus    = <?= json_encode($dataLulus) ?>;
        const donutBelum        = <?= $status_belum ?>;
        const donutLulus        = <?= $status_lulus ?>;
        const donutDitolak      = <?= $status_ditolak ?>;

        // Bar Chart
        const ctxBar = document.getElementById('spmbChart').getContext('2d');
        new Chart(ctxBar, {
            type: 'bar',
            data: {
                labels: chartLabels,
                datasets: [
                    {
                        label: 'Total Pendaftar',
                        data: chartDataPendaftar,
                        backgroundColor: '#3b82f6',
                        borderRadius: 4,
                        barPercentage: 0.6
                    },
                    {
                        label: 'Lolos Verifikasi',
                        data: chartDataLulus,
                        backgroundColor: '#10b981',
                        borderRadius: 4,
                        barPercentage: 0.6
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 10, usePointStyle: true, font: { family: 'Plus Jakarta Sans' } } }
                },
                scales: {
                    y: { beginAtZero: true, grid: { color: '#f1f5f9' }, ticks: { font: { family: 'Plus Jakarta Sans', size: 10 } } },
                    x: { grid: { display: false }, ticks: { font: { family: 'Plus Jakarta Sans', size: 10 } } }
                }
            }
        });

        // Donut Chart
        const ctxDonut = document.getElementById('donutChart').getContext('2d');
        new Chart(ctxDonut, {
            type: 'doughnut',
            data: {
                labels: ['Belum Verifikasi', 'Lulus', 'Ditolak'],
                datasets: [{
                    data: [donutBelum, donutLulus, donutDitolak],
                    backgroundColor: ['#cbd5e1', '#10b981', '#ef4444'],
                    borderWidth: 0,
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '75%',
                plugins: {
                    legend: { display: false }
                }
            }
        });

        document.addEventListener('DOMContentLoaded',function(){
            animateCounters(); 
            highlightActiveMenu(); 
            setTimeout(function(){showToast('success','Selamat Datang','Anda login sebagai <?= $levelLabel ?> pada E-SPMB v2.0.')},800)
        });
        
        document.addEventListener('keydown',function(e){if(e.key==='Escape'){closeAboutModal();closeSidebar();}});
        
        // Check URL params for notifications
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.has('akses') && urlParams.get('akses') === 'ditolak') {
            Swal.fire({
                icon: 'error',
                title: 'Akses Ditolak!',
                text: 'Anda tidak memiliki hak akses untuk membuka halaman tersebut.',
                confirmButtonColor: '#2563eb',
                confirmButtonText: 'Mengerti'
            });
            window.history.replaceState({}, document.title, window.location.pathname);
        }
    </script>
</body>
</html>