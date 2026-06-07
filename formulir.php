<?php
// ==========================================
// === CEK AKSES & SESSION ===
// ==========================================
require_once 'cek_akses.php';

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
// === DATA SESSION USER YANG LOGIN ===
// ==========================================
 $levelUser    = $_SESSION['level'];
 $namaUser     = $_SESSION['nama_lengkap'];
 $usernameUser = $_SESSION['username'];

switch($levelUser) {
    case 'admin':   $levelLabel = 'Administrator'; break;
    case 'panitia': $levelLabel = 'Panitia PPDB'; break;
    case 'kepsek':  $levelLabel = 'Kepala Sekolah'; break;
    default:        $levelLabel = ucfirst($levelUser); break;
}

// ==========================================
// === FLAG AKSES HALAMAN INI ===
// ==========================================
 $bolehAkses = in_array($levelUser, ['admin', 'panitia']);
if (!$bolehAkses) {
    header("Location: beranda.php?akses=ditolak");
    exit;
}

// ==========================================
// === DATA SEKOLAH (UNTUK LOGO & INFOBAR) ===
// ==========================================
 $sekolahPertama = $koneksi->query("SELECT * FROM data_sekolah ORDER BY id_sekolah ASC LIMIT 1");
if ($sekolahPertama && $sekolahPertama->num_rows > 0) {
    $sp = $sekolahPertama->fetch_assoc();
    $namaSekolah = $sp['nama_sekolah'];
    $npsnSekolah = $sp['npsn'] ?? '-';
    $akreditasiSekolah = $sp['status_akreditasi'] ?? '-';
    $logoPath = !empty($sp['logo_sekolah']) && file_exists('logo_sekolah/' . $sp['logo_sekolah']) 
                ? 'logo_sekolah/' . htmlspecialchars($sp['logo_sekolah']) 
                : '';
    $alamatSekolah = trim(($sp['alamat_sekolah'] ?? "-") . ", Desa " . ($sp['desa'] ?? "-") . ", Kec. " . ($sp['kecamatan'] ?? "-") . ", " . ($sp['kabupaten'] ?? "-") . ", " . ($sp['provinsi'] ?? "-"), " ,");
    $kepsekNama   = $sp['kepala_sekolah'] ?? "-";
    $kepsekNip    = $sp['nip_npsn_kepsek'] ?? "-";
    $kotaTtd      = $sp['kabupaten'] ?? $namaSekolah;
} else {
    $namaSekolah = "Belum Ada Data";
    $npsnSekolah = "-";
    $akreditasiSekolah = "-";
    $logoPath = "";
    $alamatSekolah = "-";
    $kepsekNama = "-";
    $kepsekNip = "-";
    $kotaTtd = "-";
}

// ==========================================
// === AMBIL KOP SURAT & CAP ===
// ==========================================
 $kopQ = $koneksi->query("SELECT * FROM kop_surat ORDER BY id_kop_surat DESC LIMIT 1");
 $kopData = ($kopQ && $kopQ->num_rows > 0) ? $kopQ->fetch_assoc() : null;
 $kopSuratImg = ($kopData && file_exists("uploads/kop_surat/" . $kopData['uplod_kop_surat'])) ? "uploads/kop_surat/" . $kopData['uplod_kop_surat'] : null;

 $capQ = $koneksi->query("SELECT * FROM cap_ttd_kepsek ORDER BY id_ttd_cap DESC LIMIT 1");
 $capData = ($capQ && $capQ->num_rows > 0) ? $capQ->fetch_assoc() : null;
 $capTtdImg = ($capData && file_exists("uploads/uplod_ttd/" . $capData['uplod_ttd'])) ? "uploads/uplod_ttd/" . $capData['uplod_ttd'] : null;

// ==========================================
// AMBIL TAHUN AJARAN
// ==========================================
 $taQ = $koneksi->query("SELECT * FROM tahun_ajaran WHERE status='Aktif' ORDER BY id_tahun_ajaran DESC LIMIT 1");
if (!$taQ || $taQ->num_rows == 0) {
    $taQ = $koneksi->query("SELECT * FROM tahun_ajaran ORDER BY id_tahun_ajaran DESC LIMIT 1");
}
 $ta = ($taQ && $taQ->num_rows > 0) ? $taQ->fetch_assoc() : null;
 $tahunAjaran = $ta['tahun'] ?? "2025/2026";

function bulanIndo($bulan) {
    $bln = [1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    return $bln[(int)$bulan] ?? $bulan;
}

// ==========================================
// AMBIL DATA JURUSAN
// ==========================================
 $jurusanQ = $koneksi->query("SELECT * FROM data_jurusan WHERE status='Aktif' ORDER BY id_jurusan ASC");
 $listJurusan = [];
if($jurusanQ) {
    while($j = $jurusanQ->fetch_assoc()) {
        $listJurusan[] = $j['nama_jurusan'];
    }
}
 $teksJurusan = !empty($listJurusan) ? '( ' . implode(' / ', $listJurusan) . ' )*' : '';

// ==========================================
// STATISTIK SISWA
// ==========================================
 $totalSiswa = $koneksi->query("SELECT COUNT(*) as c FROM data_siswa")->fetch_assoc()['c'];
 $totalLk    = $koneksi->query("SELECT COUNT(*) as c FROM data_siswa WHERE jenis_kelamin='Laki-laki'")->fetch_assoc()['c'];
 $totalPr    = $koneksi->query("SELECT COUNT(*) as c FROM data_siswa WHERE jenis_kelamin='Perempuan'")->fetch_assoc()['c'];

 $dropGelombangArr = [];
 $dg = $koneksi->query("SELECT id_gelombang, nama_gelombang FROM data_gelombang ORDER BY id_gelombang ASC");
if ($dg) while($g = $dg->fetch_assoc()) $dropGelombangArr[] = $g;

 $dropJurusanArr = [];
 $dj = $koneksi->query("SELECT id_jurusan, nama_jurusan FROM data_jurusan ORDER BY id_jurusan ASC");
if ($dj) while($j = $dj->fetch_assoc()) $dropJurusanArr[] = $j;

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
    <title>Cetak Formulir - E-SPMB</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.0.3/src/regular/style.css">
    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.0.3/src/bold/style.css">
    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.0.3/src/fill/style.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

    <style>
        :root {
            --sidebar-w: 280px; --topbar-h: 56px; --infobar-h: 40px; --footer-h: 38px;
            --blue-900: #0B3D91; --blue-800: #0D47A1; --blue-700: #1565C0; --blue-600: #1976D2;
            --blue-500: #2196F3; --blue-400: #42A5F5; --blue-300: #64B5F6; --blue-200: #90CAF9;
            --blue-100: #BBDEFB; --blue-50: #E3F2FD; --bg-main: #EDF1F7; --card-bg: #FFFFFF;
            --text-dark: #172B4D; --text-body: #253858; --text-muted: #6B778C; --text-light: #8993A4;
            --border: #DFE1E6; --border-light: #EBECF0; --success: #00875A; --success-bg: #E3FCEF;
            --danger: #DE350B; --danger-bg: #FFEBE6; --warning: #FF991F; --warning-bg: #FFF7E6;
            --info: #0065FF; --info-bg: #DEEBFF; --radius-sm: 6px; --radius-md: 10px;
            --radius-lg: 14px; --shadow-sm: 0 1px 3px rgba(23,43,77,0.06); --shadow-md: 0 4px 14px rgba(23,43,77,0.08);
            --shadow-lg: 0 8px 28px rgba(23,43,77,0.12); --transition: 0.2s ease;
        }

        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif; background: var(--bg-main); color: var(--text-body); display: flex; height: 100vh; height: 100dvh; overflow: hidden; -webkit-font-smoothing: antialiased; -webkit-tap-highlight-color: transparent; }
        a { text-decoration: none; color: inherit; } button { font-family: inherit; cursor: pointer; border: none; background: none; } input, select, textarea { font-family: inherit; }

        .sidebar-overlay { display: none; position: fixed; inset: 0; background: rgba(6,16,31,0.55); backdrop-filter: blur(2px); z-index: 90; opacity: 0; transition: opacity 0.3s ease; }
        .sidebar-overlay.show { display: block; opacity: 1; }

        /* SIDEBAR */
        .sidebar { width: var(--sidebar-w); height: 100vh; height: 100dvh; background: #F8FAFD; display: flex; flex-direction: column; border-right: 1px solid var(--border-light); transition: transform 0.3s cubic-bezier(0.4,0,0.2,1); z-index: 100; flex-shrink: 0; }
        .sidebar-header { padding: 18px 16px 14px; border-bottom: 1px solid rgba(255,255,255,0.15); background: linear-gradient(135deg, #0B3D91 0%, #1565C0 60%, #1976D2 100%); flex-shrink: 0; }
        .sidebar-brand { display: flex; align-items: center; gap: 11px; }
        .logo-icon { width: 40px; height: 40px; background: linear-gradient(135deg, #FFD54F, #FFB300); border-radius: 10px; display: flex; align-items: center; justify-content: center; color: #0D47A1; font-weight: 800; font-size: 14px; box-shadow: 0 3px 12px rgba(255,179,0,0.35); flex-shrink: 0; overflow: hidden; }
        .sidebar-logo-img { height: 60px; width: auto; max-width: 110px; object-fit: contain; flex-shrink: 0; background: transparent; border-radius: 0; box-shadow: none; }
        .logo-text h1 { font-size: 16px; font-weight: 800; color: #FFF; letter-spacing: 0.5px; line-height: 1.2; }
        .logo-text .logo-sub { font-size: 9.5px; color: #90CAF9; font-weight: 500; letter-spacing: 0.3px; display: flex; align-items: center; gap: 6px; margin-top: 2px; }
        .logo-version { font-size: 7.5px; font-weight: 700; background: rgba(255,213,79,0.3); color: #FFD54F; padding: 1px 6px; border-radius: 3px; letter-spacing: 0.5px; }

        .sidebar-menu { flex: 1; overflow-y: auto; padding: 12px 10px; }
        .sidebar-menu::-webkit-scrollbar { width: 4px; } .sidebar-menu::-webkit-scrollbar-thumb { background: #D0D5DD; border-radius: 4px; }
        .menu-section { margin-bottom: 6px; }
        .menu-section-label { padding: 8px 12px 6px; font-size: 9px; text-transform: uppercase; letter-spacing: 1.2px; color: var(--text-light); font-weight: 700; }
        .menu-item { margin-bottom: 3px; }
        .menu-link { display: flex; align-items: center; padding: 10px 12px; font-size: 13px; font-weight: 500; color: var(--text-body); cursor: pointer; transition: all 0.15s ease; border-radius: 10px; position: relative; }
        .menu-link:hover { background: #FFFFFF; box-shadow: 0 1px 4px rgba(23,43,77,0.06); color: var(--text-dark); }
        .menu-link.active { background: linear-gradient(135deg, #0D47A1, #1565C0); color: #FFFFFF; box-shadow: 0 2px 10px rgba(13,71,161,0.25); font-weight: 600; }
        .menu-link i.menu-icon { width: 34px; height: 34px; margin-right: 10px; font-size: 17px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; border-radius: 8px; background: #EEF1F6; color: var(--blue-700); transition: all 0.15s ease; }
        .menu-link:hover i.menu-icon { background: #E3F2FD; color: var(--blue-800); }
        .menu-link.active i.menu-icon { background: rgba(255,255,255,0.18); color: #FFD54F; }
        .menu-link .menu-text { flex: 1; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .sidebar-footer { margin-top: auto; padding: 12px 14px; border-top: 1px solid var(--border-light); display: flex; align-items: center; gap: 10px; flex-shrink: 0; background: #FFFFFF; }
        .sidebar-footer .sf-avatar { width: 36px; height: 36px; border-radius: 10px; background: linear-gradient(135deg, #1565C0, #42A5F5); color: #FFF; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 12px; flex-shrink: 0; }
        .sidebar-footer .sf-info { flex: 1; min-width: 0; }
        .sidebar-footer .sf-name { font-size: 12.5px; font-weight: 700; color: var(--text-dark); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .sidebar-footer .sf-role { font-size: 10px; color: var(--text-muted); font-weight: 500; }
        .sidebar-footer .sf-logout { width: 34px; height: 34px; display: flex; align-items: center; justify-content: center; color: var(--text-light); font-size: 18px; transition: all var(--transition); border-radius: 8px; }
        .sidebar-footer .sf-logout:hover { color: #FF5252; background: #FFEBEE; }

        /* MAIN WRAPPER */
        .main-wrapper { flex: 1; display: flex; flex-direction: column; overflow: hidden; min-width: 0; }
        .infobar { height: var(--infobar-h); background: linear-gradient(90deg, #0B3D91, #0D47A1, #1565C0); display: flex; align-items: center; padding: 0 20px; gap: 16px; font-size: 11px; color: rgba(255,255,255,0.65); flex-shrink: 0; overflow-x: auto; white-space: nowrap; }
        .infobar::-webkit-scrollbar { display: none; }
        .infobar-item { display: flex; align-items: center; gap: 5px; }
        .infobar-item i { font-size: 13px; color: #FFD54F; }
        .infobar-item strong { color: #E3F2FD; font-weight: 600; }
        .infobar-divider { width: 1px; height: 16px; background: rgba(255,255,255,0.12); flex-shrink: 0; }
        .infobar-sync { margin-left: auto; display: flex; align-items: center; gap: 5px; color: #69F0AE; font-weight: 500; font-size: 11px; }
        .infobar-sync i { font-size: 13px; }

        .topbar { height: var(--topbar-h); background: var(--card-bg); padding: 0 16px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border); flex-shrink: 0; position: relative; z-index: 50; }
        .topbar-left { display: flex; align-items: center; gap: 12px; min-width: 0; }
        .btn-toggle { font-size: 21px; color: var(--text-muted); display: none; padding: 4px; transition: color var(--transition); align-items: center; justify-content: center; width: 40px; height: 40px; }
        .btn-toggle:hover { color: var(--text-dark); }
        .breadcrumb { font-size: 12.5px; color: var(--text-muted); display: flex; align-items: center; gap: 5px; white-space: nowrap; overflow: hidden; }
        .breadcrumb i { font-size: 12px; flex-shrink: 0; }
        .breadcrumb b { color: var(--text-dark); font-weight: 600; }
        .topbar-right { display: flex; align-items: center; gap: 4px; flex-shrink: 0; }
        .topbar-btn { width: 36px; height: 36px; border-radius: var(--radius-sm); display: flex; align-items: center; justify-content: center; color: var(--text-muted); font-size: 19px; transition: all var(--transition); }
        .topbar-btn:hover { background: var(--bg-main); color: var(--text-dark); }
        .topbar-sep { width: 1px; height: 22px; background: var(--border); margin: 0 6px; }
        .user-chip { display: flex; align-items: center; gap: 8px; padding: 4px 8px 4px 4px; border-radius: var(--radius-sm); transition: background var(--transition); cursor: pointer; }
        .user-chip:hover { background: #F4F5F7; }
        .user-chip-avatar { width: 30px; height: 30px; border-radius: var(--radius-sm); background: var(--blue-700); color: #FFF; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 11px; }
        .user-chip-info { line-height: 1.2; }
        .user-chip-name { font-size: 12px; font-weight: 600; color: var(--text-dark); }
        .user-chip-role { font-size: 10px; color: var(--text-muted); }

        /* CONTENT */
        .dashboard-content { flex: 1; overflow-y: auto; padding: 20px; padding-bottom: calc(20px + var(--footer-h)); }
        .dashboard-content::-webkit-scrollbar { width: 5px; }
        .dashboard-content::-webkit-scrollbar-thumb { background: #C1C7D0; border-radius: 5px; }
        .page-header { margin-bottom: 20px; display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px; }
        .page-header h2 { font-size: 20px; font-weight: 800; color: var(--text-dark); line-height: 1.2; }
        .page-header p { font-size: 12.5px; color: var(--text-muted); margin-top: 3px; }
        .page-header p span { color: var(--blue-700); font-weight: 600; }
        .header-actions { display: flex; gap: 8px; flex-wrap: wrap; }
        .btn-primary { background: linear-gradient(135deg, #1565C0, #1976D2); color: #FFF; padding: 8px 16px; border-radius: var(--radius-sm); font-weight: 600; font-size: 12.5px; display: inline-flex; align-items: center; gap: 6px; transition: all var(--transition); box-shadow: 0 2px 8px rgba(21,101,192,0.25); }
        .btn-primary:hover { background: linear-gradient(135deg, #0D47A1, #1565C0); transform: translateY(-1px); box-shadow: 0 4px 14px rgba(21,101,192,0.35); }
        .btn-outline { background: var(--card-bg); color: var(--text-dark); padding: 8px 16px; border-radius: var(--radius-sm); font-weight: 600; font-size: 12.5px; display: inline-flex; align-items: center; gap: 6px; border: 1px solid var(--border); transition: all var(--transition); }
        .btn-outline:hover { border-color: var(--blue-700); color: var(--blue-700); background: var(--blue-50); }
        .btn-danger { background: linear-gradient(135deg, #C62828, #E53935); color: #FFF; padding: 8px 16px; border-radius: var(--radius-sm); font-weight: 600; font-size: 12.5px; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 2px 8px rgba(198,40,40,0.25); }
        .btn-danger:hover { transform: translateY(-1px); }
        .btn-warning { background: linear-gradient(135deg, #E65100, #F57C00); color: #FFF; padding: 8px 16px; border-radius: var(--radius-sm); font-weight: 600; font-size: 12.5px; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 2px 8px rgba(230,81,0,0.25); }
        .btn-warning:hover { transform: translateY(-1px); }

        /* STATS */
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 20px; }
        .stat-card { background: #fff; border: 1px solid var(--border-light); border-radius: var(--radius-md); padding: 16px; display: flex; align-items: center; gap: 12px; transition: all var(--transition); box-shadow: var(--shadow-sm); }
        .stat-card:hover { box-shadow: var(--shadow-md); transform: translateY(-2px); }
        .stat-icon { width: 42px; height: 42px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 18px; color: #fff; flex-shrink: 0; }
        .stat-label { font-size: 10px; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: .3px; }
        .stat-value { font-size: 1.3rem; font-weight: 800; color: var(--text-dark); line-height: 1.2; }

        /* CARDS */
        .card { border-radius: var(--radius-md); overflow: hidden; border: 1px solid var(--border-light); background: var(--card-bg); margin-bottom: 20px; }
        .card-header { padding: 14px 16px; display: flex; justify-content: space-between; align-items: center; }
        .card-header h3 { font-size: 13px; font-weight: 700; display: flex; align-items: center; gap: 7px; }
        .card-header h3 i { font-size: 15px; }
        .card.ch-blue .card-header { background: linear-gradient(135deg, #1565C0, #1E88E5); color: #FFF; }
        .card.ch-blue .card-header h3 i { color: #FFD54F; }
        .card-body { padding: 0; }

        /* ALERT */
        .alert { padding: 12px 16px; border-radius: 8px; font-size: 12.5px; font-weight: 500; display: flex; align-items: center; gap: 8px; margin-bottom: 16px; animation: alertIn 0.3s var(--transition); }
        .alert-info { background: var(--info-bg); color: #0747A6; border: 1px solid #B3D4FF; }
        .alert i { font-size: 18px; flex-shrink: 0; }
        @keyframes alertIn { from { opacity: 0; transform: translateY(-8px); } to { opacity: 1; transform: translateY(0); } }

        /* ACTION GRID */
        .action-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-bottom: 20px; }
        .action-item { background: var(--card-bg); border: 1px solid var(--border-light); border-radius: var(--radius-md); padding: 20px; display: flex; align-items: center; gap: 16px; transition: all 0.2s var(--transition); cursor: pointer; box-shadow: var(--shadow-sm); }
        .action-item:hover { transform: translateY(-3px); box-shadow: var(--shadow-md); border-color: var(--blue-300); }
        .action-icon { width: 56px; height: 56px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 28px; color: #fff; flex-shrink: 0; }
        .action-text h4 { font-size: 14px; font-weight: 700; color: var(--text-dark); margin-bottom: 2px; }
        .action-text p { font-size: 12px; color: var(--text-muted); margin: 0; }

        /* MODALS */
        .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(6,16,31,0.6); backdrop-filter: blur(4px); z-index: 500; align-items: center; justify-content: center; padding: 20px; }
        .modal-overlay.show { display: flex; }
        .modal-box { background: var(--card-bg); border-radius: var(--radius-lg); max-width: 960px; width: 100%; max-height: 90vh; overflow: hidden; box-shadow: 0 20px 60px rgba(0,0,0,0.25); animation: modalIn 0.25s ease; display: flex; flex-direction: column; }
        @keyframes modalIn { from { opacity: 0; transform: scale(0.95) translateY(10px); } to { opacity: 1; transform: scale(1) translateY(0); } }
        .modal-header { padding: 16px 20px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border-light); position: sticky; top: 0; background: var(--card-bg); z-index: 1; flex-shrink: 0; }
        .modal-header h3 { font-size: 15px; font-weight: 700; color: var(--text-dark); display: flex; align-items: center; gap: 8px; }
        .modal-header h3 i { font-size: 18px; color: var(--blue-700); }
        .modal-close-btn { width: 32px; height: 32px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 18px; color: var(--text-muted); background: #F7F8FA; border: 1px solid var(--border-light); transition: all var(--transition); }
        .modal-close-btn:hover { background: #FFEBE6; color: var(--danger); border-color: #FFCDD2; }
        .modal-body { padding: 0; background: #E5E7EB; overflow: auto; flex: 1; position: relative; }
        .modal-footer { padding: 14px 20px; display: flex; justify-content: flex-end; gap: 10px; border-top: 1px solid var(--border-light); position: sticky; bottom: 0; background: var(--card-bg); flex-shrink: 0; }

        /* FOOTER */
        .app-footer { height: var(--footer-h); background: #F7F8FA; border-top: 1px solid var(--border-light); display: flex; align-items: center; justify-content: space-between; padding: 0 20px; font-size: 10px; color: var(--text-light); flex-shrink: 0; }

        /* ==========================================
           STYLE SURAT (PREVIEW & CETAK)
           ========================================== */
        .surat-container { width: 210mm; min-height: 297mm; margin: 0 auto; background: #fff; padding: 20mm 20mm 20mm 25mm; font-family: 'Times New Roman', serif; color: #000; position: relative; box-sizing: border-box; font-size: 11pt; line-height: 1.4; }
        .surat-kop { text-align: center; border-bottom: 3px double #000; padding-bottom: 8px; margin-bottom: 12px; }
        .surat-kop h2 { font-size: 16pt; font-weight: bold; margin: 0; letter-spacing: 2px; text-transform: uppercase; }
        .surat-kop h3 { font-size: 11pt; font-weight: normal; margin: 2px 0; text-transform: uppercase; }
        .surat-kop .kop-alamat { font-size: 8.5pt; color: #444; margin-top: 2px; }
        .img-kop-surat { width: 100%; height: auto; display: block; margin-bottom: 4px; }
        .form-title { text-align: center; margin: 8px 0 12px; font-size: 12pt; font-weight: bold; text-transform: uppercase; }
        .form-subtitle { text-align: center; font-size: 10pt; margin-bottom: 12px; }
        .section-title { font-weight: bold; margin-top: 6px; margin-bottom: 3px; font-size: 10.5pt; text-decoration: underline; }
        .tabel-form { width: 100%; border-collapse: collapse; font-size: 10.5pt; }
        .tabel-form td { padding: 2px 0; vertical-align: top; }
        .tabel-form .num { width: 25px; text-align: right; padding-right: 5px; }
        .tabel-form .label { width: 240px; }
        .tabel-form .sep { width: 10px; text-align: center; }
        .blank-line { border-bottom: 1px dotted #000; min-width: 200px; display: inline-block; color: transparent; }
        .blank-sm { border-bottom: 1px dotted #000; width: 60px; display: inline-block; text-align: center; color: transparent; }
        .blank-md { border-bottom: 1px dotted #000; width: 120px; display: inline-block; text-align: center; color: transparent; }
        .blank-lg { border-bottom: 1px dotted #000; width: 300px; display: inline-block; text-align: center; color: transparent; }
        .tabel-sub { width: 100%; border-collapse: collapse; font-size: 10.5pt; margin-left: 10px; }
        .tabel-sub td { padding: 1.5px 0; vertical-align: top; }
        .tabel-sub .sub-label { width: 20px; }
        .tabel-sub .sub-sep { width: 10px; text-align: center; }
        .ttd-form { width: 100%; margin-top: 35px; font-size: 10.5pt; }
        .ttd-form td { vertical-align: top; padding: 0; }
        .ttd-box { text-align: center; width: 250px; position: relative; }
        .ttd-box .ttd-space { height: 60px; position: relative; }
        .ttd-box .ttd-nama { font-weight: bold; text-decoration: underline; position: relative; z-index: 1; }
        .cap-ttd-img { position: absolute; width: 120px; height: auto; top: 40%; left: 55%; transform: translate(-50%,-50%) rotate(-12deg); opacity: 0.7; pointer-events: none; z-index: 0; }
        .page-break { page-break-before: always; }

        @media (max-width: 768px) {
            :root { --topbar-h: 52px; --footer-h: 32px; }
            .sidebar { position: fixed; left: 0; top: 0; transform: translateX(-100%); box-shadow: var(--shadow-lg); width: 286px; }
            .sidebar.open { transform: translateX(0); }
            .btn-toggle { display: flex; }
            .infobar { display: none; }
            .dashboard-content { padding: 14px; padding-bottom: 80px; }
            .user-chip-info { display: none; }
            .stats-grid { grid-template-columns: repeat(2, 1fr); gap: 10px; }
            .action-grid { grid-template-columns: 1fr; }
            .modal-box { max-width: 100%; margin: 10px; max-height: 95vh; }
            .header-actions .btn-outline span { display: none; }
        }
        @media (max-width: 480px) {
            .dashboard-content { padding: 10px; padding-bottom: 72px; }
            .app-footer { flex-direction: column; height: auto; padding: 6px 12px; gap: 2px; align-items: center; }
        }
    </style>
</head>
<body>
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

    <!-- SIDEBAR -->
    <aside class="sidebar" id="sidebar" role="navigation" aria-label="Menu utama">
        <div class="sidebar-header">
            <div class="sidebar-brand">
                <?php if(!empty($logoPath)): ?>
                    <img src="<?= $logoPath ?>" alt="Logo" class="sidebar-logo-img">
                <?php else: ?>
                    <div class="logo-icon">ES</div>
                <?php endif; ?>
                <div class="logo-text"><h1>E-SPMB</h1><span class="logo-sub">Sistem PPDB Online <span class="logo-version">v2.0</span></span></div>
            </div>
        </div>
        <nav class="sidebar-menu">
            <div class="menu-section"><div class="menu-item"><a href="beranda" class="menu-link"><i class="ph ph-squares-four menu-icon"></i><span class="menu-text">Dashboard</span></a></div></div>
            
            <?php if (in_array($levelUser, ['admin'])): ?>
            <div class="menu-section">
                <div class="menu-section-label">Master Data</div>
                <div class="menu-item"><a href="data_sekolah" class="menu-link"><i class="ph ph-buildings menu-icon"></i><span class="menu-text">Data Sekolah</span></a></div>
                <div class="menu-item"><a href="data_jurusan" class="menu-link"><i class="ph ph-books menu-icon"></i><span class="menu-text">Data Jurusan</span></a></div>
                <div class="menu-item"><a href="data_tahun_ajaran" class="menu-link"><i class="ph ph-calendar-blank menu-icon"></i><span class="menu-text">Tahun Ajaran</span></a></div>
                <div class="menu-item"><a href="data_gelombang" class="menu-link"><i class="ph ph-waves menu-icon"></i><span class="menu-text">Data Gelombang</span></a></div>
                 <div class="menu-item"><a href="setting_web" class="menu-link"><i class="ph ph-gear-six menu-icon"></i><span class="menu-text">Setting Web</span></a></div>
               
                   <div class="menu-section">
                <div class="menu-section-label">Pengaturan Dokumen</div>
                <div class="menu-item"><a href="kop_surat" class="menu-link"><i class="ph ph-file-text menu-icon"></i><span class="menu-text">Kop Surat</span></a></div>
                <div class="menu-item"><a href="ttd_kepsek" class="menu-link"><i class="ph ph-signature menu-icon"></i><span class="menu-text">TTD Kepsek</span></a></div>
            </div>
               
                <div class="menu-section-label">Sistem</div>
                <div class="menu-item"><a href="user" class="menu-link"><i class="ph ph-users-three menu-icon"></i><span class="menu-text">Kelola User</span></a></div>
            </div>
            <?php endif; ?>

            <?php if (in_array($levelUser, ['admin', 'panitia', 'kepsek'])): ?>
            <div class="menu-section">
                <div class="menu-section-label">Data Peserta</div>
                <div class="menu-item"><a href="data_siswa" class="menu-link"><i class="ph ph-student menu-icon"></i><span class="menu-text">Data Peserta</span></a></div>
                <?php if (in_array($levelUser, ['admin', 'panitia'])): ?>
                <div class="menu-item"><a href="formulir" class="menu-link active"><i class="ph ph-pencil-simple menu-icon"></i><span class="menu-text">Input Formulir</span></a></div>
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
            <a href="logout.php" class="sf-logout" aria-label="Keluar" onclick="return confirm('Anda yakin ingin keluar?')"><i class="ph ph-sign-out"></i></a>
        </div>
    </aside>

    <!-- MAIN WRAPPER -->
    <div class="main-wrapper">
        <div class="infobar">
            <div class="infobar-item"><i class="ph ph-graduation-cap"></i><span><?= htmlspecialchars($namaSekolah) ?></span></div><div class="infobar-divider"></div>
            <div class="infobar-item"><i class="ph ph-identification-card"></i><span>NPSN: <strong><?= htmlspecialchars($npsnSekolah) ?></strong></span></div><div class="infobar-divider"></div>
            <div class="infobar-item"><i class="ph ph-shield-check"></i><span>Akreditasi <strong><?= htmlspecialchars($akreditasiSekolah) ?></strong></span></div>
            <div class="infobar-sync"><i class="ph-fill ph-check-circle"></i> Sistem Aktif</div>
        </div>

        <header class="topbar">
            <div class="topbar-left">
                <button class="btn-toggle" onclick="toggleSidebar()" aria-label="Menu"><i class="ph ph-list"></i></button>
                <div class="breadcrumb"><i class="ph ph-house"></i> E-SPMB <i class="ph ph-caret-right"></i> Data Peserta <i class="ph ph-caret-right"></i> <b>Input Formulir</b></div>
            </div>
            <div class="topbar-right">
                <button class="topbar-btn" onclick="window.location.reload()" aria-label="Refresh"><i class="ph ph-arrows-clockwise"></i></button>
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
            <div class="page-header">
                <div><h2>Cetak Blanko Formulir</h2><p>Data Peserta &mdash; <span>Generate dan cetak formulir pendaftaran</span></p></div>
                <div class="header-actions">
                    <button class="btn-outline" onclick="window.location.href=window.location.pathname"><i class="ph ph-arrows-clockwise"></i> <span>Segarkan</span></button>
                </div>
            </div>

            <!-- STATS -->
            <div class="stats-grid">
                <div class="stat-card"><div class="stat-icon" style="background:linear-gradient(135deg,#3b82f6,#2563eb);"><i class="ph ph-users"></i></div><div><div class="stat-label">Total Pendaftar</div><div class="stat-value"><?= $totalSiswa ?></div></div></div>
                <div class="stat-card"><div class="stat-icon" style="background:linear-gradient(135deg,#10b981,#059669);"><i class="ph ph-gender-male"></i></div><div><div class="stat-label">Laki-laki</div><div class="stat-value"><?= $totalLk ?></div></div></div>
                <div class="stat-card"><div class="stat-icon" style="background:linear-gradient(135deg,#f59e0b,#d97706);"><i class="ph ph-gender-female"></i></div><div><div class="stat-label">Perempuan</div><div class="stat-value"><?= $totalPr ?></div></div></div>
                <div class="stat-card"><div class="stat-icon" style="background:linear-gradient(135deg,#8b5cf6,#7c3aed);"><i class="ph ph-calendar-check"></i></div><div><div class="stat-label">Tahun Pelajaran</div><div class="stat-value" style="font-size:1rem"><?= htmlspecialchars($tahunAjaran) ?></div></div></div>
            </div>

            <!-- INFO -->
            <div class="alert alert-info"><i class="ph ph-info"></i><span>Halaman ini digunakan untuk <strong>mencetak blanko formulir pendaftaran</strong>. Blanko dapat dicetak satuan atau massal, dan juga dapat diunduh dalam format <strong>PDF</strong>.</span></div>

            <!-- ACTION CARDS -->
            <div class="action-grid">
                <div class="action-item" onclick="cetakBlanko()">
                    <div class="action-icon" style="background:linear-gradient(135deg,#f97316,#ea580c);"><i class="ph ph-file-plus"></i></div>
                    <div class="action-text"><h4>Cetak 1 Blanko</h4><p>Preview &amp; cetak 1 lembar formulir kosong</p></div>
                </div>
                <div class="action-item" onclick="cetakBlankoMassal(10)">
                    <div class="action-icon" style="background:linear-gradient(135deg,#3b82f6,#2563eb);"><i class="ph ph-printer"></i></div>
                    <div class="action-text"><h4>Cetak 10 Blanko</h4><p>Cetak massal 10 lembar sekaligus</p></div>
                </div>
                <div class="action-item" onclick="cetakBlankoMassal(25)">
                    <div class="action-icon" style="background:linear-gradient(135deg,#10b981,#059669);"><i class="ph ph-stack"></i></div>
                    <div class="action-text"><h4>Cetak 25 Blanko</h4><p>Cetak massal 25 lembar sekaligus</p></div>
                </div>
            </div>
        </section>

        <footer class="app-footer">
            <div class="footer-left"><span>Hak Cipta &copy; <?= date('Y') ?> Panitia PPDB</span></div>
            <div class="footer-right"><span style="color:var(--success);font-weight:600;display:flex;align-items:center;gap:4px"><i class="ph-fill ph-shield-check" style="font-size:12px"></i> Terlindungi</span><span style="font-weight:600;color:var(--text-muted);margin-left:12px">E-SPMB v2.0</span></div>
        </footer>
    </div>
</div>

<!-- MODAL PREVIEW -->
<div class="modal-overlay" id="previewModal">
    <div class="modal-box">
        <div class="modal-header">
            <h3><i class="ph ph-file-text"></i> Preview Blanko Formulir</h3>
            <button class="modal-close-btn" onclick="closeModal('previewModal')"><i class="ph ph-x"></i></button>
        </div>
        <div class="modal-body" id="surat-render-area"></div>
        <div class="modal-footer">
            <button type="button" class="btn-outline" onclick="closeModal('previewModal')">Tutup</button>
            <button type="button" onclick="downloadCurrentPDF()" class="btn-warning"><i class="ph ph-file-pdf"></i> Download PDF</button>
            <button type="button" id="btnPrint" class="btn-primary"><i class="ph ph-printer"></i> Cetak</button>
        </div>
    </div>
</div>

<div id="pdf-render-area" style="position:absolute;left:-9999px;top:0;"></div>

<script>
// SIDEBAR & UI
function toggleSidebar(){document.getElementById('sidebar').classList.toggle('open');document.getElementById('sidebarOverlay').classList.toggle('show')}
function toggleFullscreen(){if(!document.fullscreenElement)document.documentElement.requestFullscreen().catch(function(){});else document.exitFullscreen()}

function openModal(id){document.getElementById(id).classList.add('show');document.body.style.overflow='hidden'}
function closeModal(id){document.getElementById(id).classList.remove('show');document.body.style.overflow=''}
document.querySelectorAll('.modal-overlay').forEach(function(ov){ov.addEventListener('click',function(e){if(e.target===ov){ov.classList.remove('show');document.body.style.overflow=''}})});

// SCALE PREVIEW
function scalePreview(){
    var area=document.getElementById('surat-render-area');
    if(!area||!area.children.length)return;
    var container=area.parentElement;
    var availW=container.clientWidth;
    var formW=210*3.779;
    if(availW<formW){
        var scale=availW/formW;
        area.style.transform='scale('+scale+')';
        area.style.transformOrigin='top left';
        area.style.width=formW+'px';
        container.style.height=(area.scrollHeight*scale)+'px';
    }else{
        area.style.transform='';
        area.style.width='';
        container.style.height='';
    }
}
window.addEventListener('resize',scalePreview);

// PRINT STYLES
var printStyles='@page{size:A4;margin:0}*{margin:0!important;padding:0!important;box-sizing:border-box!important}body,html{margin:0!important;padding:0!important;width:100%!important;height:100%!important;background:#fff!important;display:block!important;overflow:visible!important}.surat-container{width:210mm!important;min-height:297mm!important;margin:0 auto!important;background:#fff!important;padding:20mm 20mm 20mm 25mm!important;font-family:"Times New Roman",serif!important;color:#000!important;position:relative!important;box-sizing:border-box!important;font-size:11pt!important;line-height:1.4!important;display:block!important;transform:none!important;left:auto!important;top:auto!important}.surat-kop{text-align:center!important;border-bottom:3px double #000!important;padding-bottom:8px!important;margin-bottom:12px!important}.surat-kop h2{font-size:16pt!important;font-weight:bold!important;margin:0!important;letter-spacing:2px!important;text-transform:uppercase!important;display:block!important}.surat-kop h3{font-size:11pt!important;font-weight:normal!important;margin:2px 0!important;text-transform:uppercase!important;display:block!important}.surat-kop .kop-alamat{font-size:8.5pt!important;color:#444!important;margin-top:2px!important;display:block!important}.img-kop-surat{width:100%!important;height:auto!important;display:block!important;margin-bottom:4px!important}.form-title{text-align:center!important;margin:8px 0 12px!important;font-size:12pt!important;font-weight:bold!important;text-transform:uppercase!important;display:block!important}.form-subtitle{text-align:center!important;font-size:10pt!important;margin-bottom:12px!important;display:block!important}.section-title{font-weight:bold!important;margin-top:6px!important;margin-bottom:3px!important;font-size:10.5pt!important;text-decoration:underline!important;display:block!important}.tabel-form{width:100%!important;border-collapse:collapse!important;font-size:10.5pt!important;table-layout:fixed!important}.tabel-form td{padding:2px 0!important;vertical-align:top!important;display:table-cell!important}.tabel-form .num{width:25px!important;text-align:right!important;padding-right:5px!important}.tabel-form .label{width:240px!important}.tabel-form .sep{width:10px!important;text-align:center!important}.blank-line{border-bottom:1px dotted #000!important;min-width:200px!important;display:inline-block!important;color:transparent!important}.blank-sm{border-bottom:1px dotted #000!important;width:60px!important;display:inline-block!important;text-align:center!important;color:transparent!important}.blank-md{border-bottom:1px dotted #000!important;width:120px!important;display:inline-block!important;text-align:center!important;color:transparent!important}.blank-lg{border-bottom:1px dotted #000!important;width:300px!important;display:inline-block!important;text-align:center!important;color:transparent!important}.tabel-sub{width:100%!important;border-collapse:collapse!important;font-size:10.5pt!important;margin-left:10px!important;table-layout:fixed!important}.tabel-sub td{padding:1.5px 0!important;vertical-align:top!important;display:table-cell!important}.tabel-sub .sub-label{width:20px!important}.tabel-sub .sub-sep{width:10px!important;text-align:center!important}.ttd-form{width:100%!important;margin-top:35px!important;font-size:10.5pt!important}.ttd-form td{vertical-align:top!important;padding:0!important;display:table-cell!important}.ttd-box{text-align:center!important;width:250px!important;position:relative!important;margin:0 auto!important}.ttd-box .ttd-space{height:60px!important;position:relative!important}.ttd-box .ttd-nama{font-weight:bold!important;text-decoration:underline!important;position:relative!important;z-index:1!important}.cap-ttd-img{position:absolute!important;width:120px!important;height:auto!important;top:40%!important;left:55%!important;transform:translate(-50%,-50%) rotate(-12deg)!important;opacity:0.7!important;pointer-events:none!important;z-index:0!important}.page-break{page-break-before:always!important;display:block!important;height:0!important}';

// RENDER FORMULIR HTML
function renderFormulirHTML(){
    var ta='<?= htmlspecialchars($tahunAjaran) ?>';
    var kopSuratImgUrl='<?= $kopSuratImg ? htmlspecialchars($kopSuratImg) : "" ?>';
    var kopHtml=kopSuratImgUrl?'<img src="'+kopSuratImgUrl+'" alt="Kop Surat" class="img-kop-surat">':'<h2><?= htmlspecialchars($namaSekolah) ?></h2><h3>NPSN: <?= htmlspecialchars($npsnSekolah) ?></h3><div class="kop-alamat"><?= htmlspecialchars($alamatSekolah) ?></div>';
    
    var capTtdImgUrl='<?= $capTtdImg ? htmlspecialchars($capTtdImg) : "" ?>';
    var capHtml=capTtdImgUrl?'<img src="'+capTtdImgUrl+'" alt="Cap" class="cap-ttd-img" />':'';

    var jurusanOptions='<?= $teksJurusan ?>';

    return '<div class="surat-container" id="surat-cetak">'+
        '<div class="surat-kop">'+kopHtml+'</div>'+
        '<div class="form-title">FORMULIR PENDAFTARAN PESERTA DIDIK BARU</div>'+
        '<div class="form-subtitle">Tahun Pelajaran '+ta+'</div>'+
        '<div class="section-title">A. KETERANGAN CALON PESERTA DIDIK</div>'+
        '<table class="tabel-form">'+
        '<tr><td class="num">1.</td><td class="label">Nama Lengkap</td><td class="sep">:</td><td><span class="blank-lg">&nbsp;</span></td></tr>'+
        '<tr><td class="num">2.</td><td class="label">Nama Panggilan</td><td class="sep">:</td><td><span class="blank-md">&nbsp;</span></td></tr>'+
        '<tr><td class="num">3.</td><td class="label">Jenis Kelamin</td><td class="sep">:</td><td>( Laki-laki / Perempuan )*</td></tr>'+
        '<tr><td class="num">4.</td><td class="label">NISN</td><td class="sep">:</td><td><span class="blank-md">&nbsp;</span> (10 digit angka)</td></tr>'+
        '<tr><td class="num">5.</td><td class="label">Tempat, Tgl. Bln. Thn. Lahir</td><td class="sep">:</td><td><span class="blank-lg">&nbsp;</span></td></tr>'+
        '<tr><td class="num">6.</td><td class="label">Agama</td><td class="sep">:</td><td>( Islam / Protestan / Katolik / Hindu / Budha / Kong Hu Cu )*</td></tr>'+
        '<tr><td class="num">7.</td><td class="label">Anak ke</td><td class="sep">:</td><td><span class="blank-sm">&nbsp;</span> ( <span class="blank-sm">&nbsp;</span> )</td></tr>'+
        '<tr><td class="num">8.</td><td class="label">Status dalam Keluarga</td><td class="sep">:</td><td>( Anak Kandung / Anak Tiri / Anak Angkat )*</td></tr>'+
        '<tr><td class="num">9.</td><td class="label">Jumlah Saudara Kandung</td><td class="sep">:</td><td><span class="blank-sm">&nbsp;</span> orang. Jumlah Adik = <span class="blank-sm">&nbsp;</span> orang, Jumlah Kakak = <span class="blank-sm">&nbsp;</span> orang</td></tr>'+
        '<tr><td class="num">10.</td><td class="label">Jumlah Saudara Tiri</td><td class="sep">:</td><td><span class="blank-sm">&nbsp;</span> orang. Jumlah Adik = <span class="blank-sm">&nbsp;</span> orang, Jumlah Kakak = <span class="blank-sm">&nbsp;</span> orang</td></tr>'+
        '<tr><td class="num">11.</td><td class="label">Jumlah Saudara Angkat</td><td class="sep">:</td><td><span class="blank-sm">&nbsp;</span> orang. Jumlah Adik = <span class="blank-sm">&nbsp;</span> orang, Jumlah Kakak = <span class="blank-sm">&nbsp;</span> orang</td></tr>'+
        '<tr><td class="num">12.</td><td class="label">Alamat Tempat Tinggal</td><td class="sep">:</td><td>Jln. <span class="blank-lg">&nbsp;</span> RT. <span class="blank-sm">&nbsp;</span> RW. <span class="blank-sm">&nbsp;</span> Ds. <span class="blank-md">&nbsp;</span><br>Kec. <span class="blank-md">&nbsp;</span> Kab. <span class="blank-md">&nbsp;</span></td></tr>'+
        '<tr><td class="num">13.</td><td class="label">No. Telp. / Hp</td><td class="sep">:</td><td><span class="blank-lg">&nbsp;</span></td></tr>'+
        '<tr><td class="num">14.</td><td class="label">Alumni dari SD / MI Asal</td><td class="sep">:</td><td><span class="blank-lg">&nbsp;</span></td></tr>'+
        '<tr><td class="num">15.</td><td class="label">Jumlah Nilai Akhir &amp; Rata-rata</td><td class="sep">:</td><td>Jumlah NA = <span class="blank-sm">&nbsp;</span>, Nilai Rata-rata = <span class="blank-sm">&nbsp;</span></td></tr>'+
        '<tr><td class="num">16.</td><td class="label">Jurusan yang Dipilih</td><td class="sep">:</td><td>'+jurusanOptions+'</td></tr>'+
        '</table>'+
        '<div class="section-title">B. KETERANGAN BAKAT DAN MINAT CALON PESERTA DIDIK</div>'+
        '<table class="tabel-form">'+
        '<tr><td class="num">1.</td><td class="label">Hobi</td><td class="sep">:</td><td><span class="blank-lg">&nbsp;</span></td></tr>'+
        '<tr><td class="num">2.</td><td class="label">Bidang Studi yang digemari</td><td class="sep">:</td><td><span class="blank-lg">&nbsp;</span></td></tr>'+
        '<tr><td class="num">3.</td><td class="label">Olah Raga yang paling digemari</td><td class="sep">:</td><td><span class="blank-lg">&nbsp;</span></td></tr>'+
        '<tr><td class="num">4.</td><td class="label">Cita &ndash; cita</td><td class="sep">:</td><td><span class="blank-lg">&nbsp;</span></td></tr>'+
        '</table>'+
        '<div style="margin-top:8px;font-size:9pt;font-style:italic;">Keterangan : * = Coret yang tidak perlu</div>'+
        '<div style="font-size:9pt;font-weight:bold;">Isilah data dengan benar dan jelas.</div>'+
        '<div class="page-break"></div>'+
        '<div style="height:15mm;"></div>'+
        '<div class="section-title">C. KETERANGAN ORANG TUA KANDUNG</div>'+
        '<table class="tabel-form">'+
        '<tr><td class="num">1.</td><td class="label">Nama Lengkap</td><td class="sep">:</td><td><table class="tabel-sub"><tr><td class="sub-label">a. Ayah</td><td class="sub-sep">:</td><td><span class="blank-lg">&nbsp;</span></td></tr></table><table class="tabel-sub"><tr><td class="sub-label">b. Ibu</td><td class="sub-sep">:</td><td><span class="blank-lg">&nbsp;</span></td></tr></table></td></tr>'+
        '<tr><td class="num">2.</td><td class="label">Tempat, Tgl. Bln. Thn. Lahir</td><td class="sep">:</td><td><table class="tabel-sub"><tr><td class="sub-label">a. Ayah</td><td class="sub-sep">:</td><td><span class="blank-lg">&nbsp;</span></td></tr></table><table class="tabel-sub"><tr><td class="sub-label">b. Ibu</td><td class="sub-sep">:</td><td><span class="blank-lg">&nbsp;</span></td></tr></table></td></tr>'+
        '<tr><td class="num">3.</td><td class="label">Pekerjaan</td><td class="sep">:</td><td><table class="tabel-sub"><tr><td class="sub-label">a. Ayah</td><td class="sub-sep">:</td><td><span class="blank-md">&nbsp;</span></td></tr></table><table class="tabel-sub"><tr><td class="sub-label">b. Ibu</td><td class="sub-sep">:</td><td><span class="blank-md">&nbsp;</span></td></tr></table></td></tr>'+
        '<tr><td class="num">4.</td><td class="label">Alamat Tempat Tinggal</td><td class="sep">:</td><td>Jln. <span class="blank-lg">&nbsp;</span> RT. <span class="blank-sm">&nbsp;</span> RW. <span class="blank-sm">&nbsp;</span> Ds. <span class="blank-md">&nbsp;</span> Kec. <span class="blank-md">&nbsp;</span> Kab. <span class="blank-md">&nbsp;</span></td></tr>'+
        '<tr><td class="num">5.</td><td class="label">Penghasilan rata-rata perbulan</td><td class="sep">:</td><td><table class="tabel-sub"><tr><td class="sub-label">a. Ayah</td><td class="sub-sep">:</td><td>( Kurang dari Rp. 1 Juta / Antara Rp. 1 &ndash; 2 Juta / Lebih dari Rp. 2 Juta )*</td></tr></table><table class="tabel-sub"><tr><td class="sub-label">b. Ibu</td><td class="sub-sep">:</td><td>( Kurang dari Rp. 1 Juta / Antara Rp. 1 &ndash; 2 Juta / Lebih dari Rp. 2 Juta )*</td></tr></table></td></tr>'+
        '<tr><td class="num">6.</td><td class="label">Keterangan</td><td class="sep">:</td><td><table class="tabel-sub"><tr><td class="sub-label">a. Ayah</td><td class="sub-sep">:</td><td>( Masih hidup / Meninggal tahun <span class="blank-sm">&nbsp;</span> )*</td></tr></table><table class="tabel-sub"><tr><td class="sub-label">b. Ibu</td><td class="sub-sep">:</td><td>( Masih hidup / Meninggal tahun <span class="blank-sm">&nbsp;</span> )*</td></tr></table></td></tr>'+
        '</table>'+
        '<div class="section-title">D. KETERANGAN WALI</div>'+
        '<div style="font-size:9pt;font-style:italic;margin-bottom:4px;">(Diisi hanya jika siswa tidak tinggal bersama orang tua kandung)</div>'+
        '<table class="tabel-form">'+
        '<tr><td class="num">1.</td><td class="label">Nama Lengkap</td><td class="sep">:</td><td><span class="blank-lg">&nbsp;</span></td></tr>'+
        '<tr><td class="num">2.</td><td class="label">Jenis Kelamin</td><td class="sep">:</td><td>( Laki-laki / Perempuan )*</td></tr>'+
        '<tr><td class="num">3.</td><td class="label">Tempat, Tgl. Bln. Thn. Lahir</td><td class="sep">:</td><td><span class="blank-lg">&nbsp;</span></td></tr>'+
        '<tr><td class="num">4.</td><td class="label">Agama</td><td class="sep">:</td><td>( Islam / Protestan / Katolik / Hindu / Budha / Kong Hu Cu )*</td></tr>'+
        '<tr><td class="num">5.</td><td class="label">Pekerjaan</td><td class="sep">:</td><td><span class="blank-md">&nbsp;</span></td></tr>'+
        '<tr><td class="num">6.</td><td class="label">Alamat Tempat Tinggal</td><td class="sep">:</td><td>Jln. <span class="blank-lg">&nbsp;</span> RT. <span class="blank-sm">&nbsp;</span> RW. <span class="blank-sm">&nbsp;</span> Ds. <span class="blank-md">&nbsp;</span> Kec. <span class="blank-md">&nbsp;</span> Kab. <span class="blank-md">&nbsp;</span></td></tr>'+
        '<tr><td class="num">7.</td><td class="label">Penghasilan rata-rata perbulan</td><td class="sep">:</td><td>( Kurang dari Rp. 1 Juta / Antara Rp. 1 &ndash; 2 Juta / Lebih dari Rp. 2 Juta )*</td></tr>'+
        '</table>'+
        '<table class="ttd-form"><tr>'+
        '<td style="width:50%;text-align:center;padding-top:20px;">'+
        '<div><?= htmlspecialchars($kotaTtd) ?>, ................. <?= bulanIndo(date('n')) ?> <?= date('Y') ?></div>'+
        '<div style="margin-bottom:2px;">Calon Peserta Didik,</div>'+
        '<div class="ttd-box" style="margin:0 auto;"><div class="ttd-space"></div><div class="ttd-nama">( .............................. )</div></div>'+
        '</td>'+
        '<td style="width:50%;text-align:center;padding-top:20px;">'+
        '<div style="margin-bottom:5px;font-weight:bold;">MENGETAHUI,</div>'+
        '<div style="margin-bottom:2px;">Kepala Sekolah</div>'+
        '<div class="ttd-box" style="margin:0 auto;"><div class="ttd-space">'+capHtml+'</div><div class="ttd-nama"><?= htmlspecialchars($kepsekNama) ?></div><div>NIP. <?= htmlspecialchars($kepsekNip) ?></div></div>'+
        '</td></tr></table>'+
        '</div>';
}

function cetakBlanko(){
    document.getElementById('surat-render-area').innerHTML=renderFormulirHTML();
    openModal('previewModal');
    setTimeout(scalePreview,100);
}

function cetakBlankoMassal(jumlah){
    Swal.fire({
        title:'Cetak '+jumlah+' Blanko?',
        html:'Anda akan mencetak <b>'+jumlah+' lembar</b> formulir kosong sekaligus.',
        icon:'question',showCancelButton:true,confirmButtonColor:'#1565C0',confirmButtonText:'Ya, Cetak',cancelButtonText:'Batal'
    }).then(function(r){
        if(r.isConfirmed){
            var allHTML='';
            for(var i=0;i<jumlah;i++){
                if(i>0) allHTML+='<div class="page-break"></div>';
                allHTML+=renderFormulirHTML();
            }
            var printWin=window.open('','_blank','width=900,height=750');
            if(!printWin) return Swal.fire('Diblokir','Pop-up diblokir browser.','warning');
            printWin.document.write('<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Cetak Blanko Formulir</title><style>'+printStyles+'</style></head><body onload="setTimeout(function(){window.print();},600);">'+allHTML+'</body></html>');
            printWin.document.close();
        }
    });
}

document.getElementById('btnPrint').addEventListener('click',function(){
    var el=document.getElementById('surat-cetak');
    if(!el) return;
    var w=window.open('','_blank','width=900,height=750');
    if(!w) return;
    w.document.write('<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Formulir Pendaftaran</title><style>'+printStyles+'</style></head><body onload="setTimeout(function(){window.print();},600);">'+el.outerHTML+'</body></html>');
    w.document.close();
});

function generatePDF(htmlContent,filename){
    Swal.fire({title:'Membuat PDF...',allowOutsideClick:false,didOpen:function(){Swal.showLoading()}});
    var container=document.getElementById('pdf-render-area');
    container.innerHTML=htmlContent;
    var element=container.firstElementChild;
    var opt={
        margin:0,
        filename:filename,
        image:{type:'jpeg',quality:0.95},
        html2canvas:{scale:2,useCORS:true,letterRendering:true},
        jsPDF:{unit:'mm',format:'a4',orientation:'portrait'},
        pagebreak:{mode:['css','legacy']},
        enableLinks:false
    };
    html2pdf().set(opt).from(element).save().then(function(){
        container.innerHTML='';
        Swal.fire({title:'Berhasil!',icon:'success',timer:2000,showConfirmButton:false});
    }).catch(function(){
        container.innerHTML='';
        Swal.fire('Error','Gagal membuat PDF.','error');
    });
}

function downloadCurrentPDF(){
    var el=document.getElementById('surat-cetak');
    if(!el) return;
    generatePDF(el.outerHTML,'Blanko_Formulir_Pendaftaran.pdf');
}

// KEYBOARD SHORTCUTS
document.addEventListener('keydown',function(e){
    if(e.key==='Escape'){
        document.querySelectorAll('.modal-overlay.show').forEach(function(m){m.classList.remove('show')});
        document.body.style.overflow='';
        document.getElementById('sidebar').classList.remove('open');
        document.getElementById('sidebarOverlay').classList.remove('show');
    }
});

// AKSES DITOLAK NOTIFIKASI
var urlParams=new URLSearchParams(window.location.search);
if(urlParams.has('akses')&&urlParams.get('akses')==='ditolak'){
    Swal.fire({
        icon:'error',title:'Akses Ditolak!',
        text:'Anda tidak memiliki hak akses untuk membuka halaman tersebut.',
        confirmButtonColor:'#1565C0',confirmButtonText:'Mengerti'
    });
    window.history.replaceState({},document.title,window.location.pathname);
}
</script>
</body>
</html>