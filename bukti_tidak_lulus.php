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
// === FLAG AKSES ===
// ==========================================
 $bolehAkses = in_array($levelUser, ['admin', 'panitia']);
if (!$bolehAkses) {
    header("Location: beranda.php?akses=ditolak");
    exit;
}

// ==========================================
// === AMBIL DATA SEKOLAH ===
// ==========================================
 $sekQ = $koneksi->query("SELECT * FROM data_sekolah ORDER BY id_sekolah ASC LIMIT 1");
 $sekolah = $sekQ->num_rows > 0 ? $sekQ->fetch_assoc() : null;
 $namaSekolah  = $sekolah['nama_sekolah'] ?? "Belum Diatur";
 $npsnSekolah  = $sekolah['npsn'] ?? "-";
 $alamatSekolah = trim(($sekolah['alamat_sekolah'] ?? "-") . ", Desa " . ($sekolah['desa'] ?? "-") . ", Kec. " . ($sekolah['kecamatan'] ?? "-") . ", " . ($sekolah['kabupaten'] ?? "-") . ", " . ($sekolah['provinsi'] ?? "-"), " ,");
 $kepsekNama   = $sekolah['kepala_sekolah'] ?? "-";
 $kepsekNip    = $sekolah['nip_npsn_kepsek'] ?? "-";
 $akreditasi   = $sekolah['status_akreditasi'] ?? "-";
 $kotaTtd      = $sekolah['kabupaten'] ?? $namaSekolah;
  $logoPath     = !empty($sekolah['logo_sekolah']) && file_exists('logo_sekolah/' . $sekolah['logo_sekolah']) 
                ? 'logo_sekolah/' . htmlspecialchars($sekolah['logo_sekolah']) 
                : '';

// ==========================================
// === AMBIL KOP SURAT & TTD ===
// ==========================================
 $kopQ = $koneksi->query("SELECT * FROM kop_surat ORDER BY id_kop_surat DESC LIMIT 1");
 $kopData = $kopQ->num_rows > 0 ? $kopQ->fetch_assoc() : null;
 $kopSuratImg = ($kopData && file_exists("uploads/kop_surat/" . $kopData['uplod_kop_surat'])) ? "uploads/kop_surat/" . $kopData['uplod_kop_surat'] : null;

 $capQ = $koneksi->query("SELECT * FROM cap_ttd_kepsek ORDER BY id_ttd_cap DESC LIMIT 1");
 $capData = $capQ->num_rows > 0 ? $capQ->fetch_assoc() : null;
 $capTtdImg = ($capData && file_exists("uploads/uplod_ttd/" . $capData['uplod_ttd'])) ? "uploads/uplod_ttd/" . $capData['uplod_ttd'] : null;

// ==========================================
// === AMBIL TAHUN AJARAN AKTIF ===
// ==========================================
 $taQ = $koneksi->query("SELECT * FROM tahun_ajaran WHERE status='Aktif' ORDER BY id_tahun_ajaran DESC LIMIT 1");
if (!$taQ || $taQ->num_rows == 0) {
    $taQ = $koneksi->query("SELECT * FROM tahun_ajaran ORDER BY id_tahun_ajaran DESC LIMIT 1");
}
 $ta = ($taQ && $taQ->num_rows > 0) ? $taQ->fetch_assoc() : null;
 $tahunAjaran = $ta['tahun'] ?? "2025/2026";

// ==========================================
// === FUNGSI BULAN INDONESIA ===
// ==========================================
function bulanIndo($bulan) {
    $bln = [1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    return $bln[(int)$bulan] ?? $bulan;
}

// ==========================================
// === DATA SISWA YANG DITOLAK ===
// ==========================================
 $sqlDitolak = "SELECT ds.*, dg.nama_gelombang, dj.nama_jurusan,
                    (SELECT nama_sekolah FROM pendidikan_siswa WHERE id_siswa=ds.id_siswa LIMIT 1) as asal_sekolah_nama
               FROM data_siswa ds 
               LEFT JOIN data_gelombang dg ON ds.id_gelombang = dg.id_gelombang
               LEFT JOIN data_jurusan dj ON ds.minat_jurusan = dj.id_jurusan
               WHERE ds.status_verifikasi = 'Ditolak' 
               ORDER BY ds.nama_lengkap ASC";
 $dataDitolak = $koneksi->query($sqlDitolak);
 $totalDitolak = $dataDitolak->num_rows;

 $totalSemua   = $koneksi->query("SELECT COUNT(*) as c FROM data_siswa")->fetch_assoc()['c'];
 $totalLulus   = $koneksi->query("SELECT COUNT(*) as c FROM data_siswa WHERE status_verifikasi='Lulus'")->fetch_assoc()['c'];
 $totalBelum   = $koneksi->query("SELECT COUNT(*) as c FROM data_siswa WHERE status_verifikasi='Belum'")->fetch_assoc()['c'];

 $dropGelombangArr = [];
 $dg = $koneksi->query("SELECT DISTINCT dg.id_gelombang, dg.nama_gelombang FROM data_gelombang dg INNER JOIN data_siswa ds ON ds.id_gelombang=dg.id_gelombang WHERE ds.status_verifikasi='Ditolak' ORDER BY dg.id_gelombang ASC");
if ($dg) while ($g = $dg->fetch_assoc()) $dropGelombangArr[] = $g;

 $dropJurusanArr = [];
 $dj = $koneksi->query("SELECT DISTINCT dj.id_jurusan, dj.nama_jurusan FROM data_jurusan dj INNER JOIN data_siswa ds ON ds.minat_jurusan=dj.id_jurusan WHERE ds.status_verifikasi='Ditolak' ORDER BY dj.id_jurusan ASC");
if ($dj) while ($j = $dj->fetch_assoc()) $dropJurusanArr[] = $j;

// ==========================================
// === ENDPOINT CETAK (AJAX) ===
// ==========================================
if (isset($_GET['cetak_id'])) {
    header('Content-Type: application/json');
    $id = (int)$_GET['cetak_id'];
    $ds = $koneksi->query("SELECT ds.*, dg.nama_gelombang, dj.nama_jurusan FROM data_siswa ds LEFT JOIN data_gelombang dg ON ds.id_gelombang=dg.id_gelombang LEFT JOIN data_jurusan dj ON ds.minat_jurusan=dj.id_jurusan WHERE ds.id_siswa=$id AND ds.status_verifikasi='Ditolak'")->fetch_assoc();
    if (!$ds) { echo json_encode(['error' => 'Data tidak ditemukan']); exit; }
    $dp = $koneksi->query("SELECT * FROM pendidikan_siswa WHERE id_siswa=$id")->fetch_assoc();
    $do = $koneksi->query("SELECT * FROM data_orang_tua WHERE id_siswa=$id")->fetch_assoc();
    $noUrut = str_pad($id, 4, '0', STR_PAD_LEFT);
    $thn = date('Y');
    echo json_encode([
        'siswa'=>$ds,'pendidikan'=>$dp,'ortu'=>$do,
        'no_surat'=>"422.2/" . $noUrut . "/SPMB/" . $thn,
        'no_daftar'=>"PPDB-" . $thn . "-" . str_pad($id, 5, '0', STR_PAD_LEFT),
        'tgl_surat'=>date('j') . ' ' . bulanIndo(date('n')) . ' ' . date('Y'),
        'tahun_ajaran'=>$tahunAjaran,'sekolah'=>$sekolah
    ]);
    exit;
}

if (isset($_GET['cetak_massal'])) {
    header('Content-Type: application/json');
    $ids = explode(',', $_GET['cetak_massal']);
    $results = [];
    foreach ($ids as $id) {
        $id = (int)$id;
        $ds = $koneksi->query("SELECT ds.*, dg.nama_gelombang, dj.nama_jurusan FROM data_siswa ds LEFT JOIN data_gelombang dg ON ds.id_gelombang=dg.id_gelombang LEFT JOIN data_jurusan dj ON ds.minat_jurusan=dj.id_jurusan WHERE ds.id_siswa=$id AND ds.status_verifikasi='Ditolak'")->fetch_assoc();
        if (!$ds) continue;
        $dp = $koneksi->query("SELECT * FROM pendidikan_siswa WHERE id_siswa=$id")->fetch_assoc();
        $do = $koneksi->query("SELECT * FROM data_orang_tua WHERE id_siswa=$id")->fetch_assoc();
        $noUrut = str_pad($id, 4, '0', STR_PAD_LEFT);
        $thn = date('Y');
        $results[] = [
            'siswa'=>$ds,'pendidikan'=>$dp,'ortu'=>$do,
            'no_surat'=>"422.2/" . $noUrut . "/SPMB/" . $thn,
            'no_daftar'=>"PPDB-" . $thn . "-" . str_pad($id, 5, '0', STR_PAD_LEFT),
            'tgl_surat'=>date('j') . ' ' . bulanIndo(date('n')) . ' ' . date('Y'),
            'tahun_ajaran'=>$tahunAjaran,'sekolah'=>$sekolah
        ];
    }
    echo json_encode($results);
    exit;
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
    <title>Surat Tidak Lolos - E-SPMB</title>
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
        .infobar-item { display: flex; align-items: center; gap: 5px; }
        .infobar-item i { font-size: 13px; color: #FFD54F; }
        .infobar-divider { width: 1px; height: 16px; background: rgba(255,255,255,0.12); flex-shrink: 0; }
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
        .page-header p span { color: var(--danger); font-weight: 600; }

        /* BUTTONS */
        .btn-primary { background: linear-gradient(135deg, #1565C0, #1976D2); color: #FFF; padding: 8px 16px; border-radius: var(--radius-sm); font-weight: 600; font-size: 12.5px; display: inline-flex; align-items: center; gap: 6px; transition: all var(--transition); box-shadow: 0 2px 8px rgba(21,101,192,0.25); }
        .btn-primary:hover { background: linear-gradient(135deg, #0D47A1, #1565C0); transform: translateY(-1px); }
        .btn-outline { background: var(--card-bg); color: var(--text-dark); padding: 8px 16px; border-radius: var(--radius-sm); font-weight: 600; font-size: 12.5px; display: inline-flex; align-items: center; gap: 6px; border: 1px solid var(--border); transition: all var(--transition); }
        .btn-outline:hover { border-color: var(--blue-700); color: var(--blue-700); background: var(--blue-50); }
        .btn-danger { background: linear-gradient(135deg, #C62828, #E53935); color: #FFF; padding: 8px 16px; border-radius: var(--radius-sm); font-weight: 600; font-size: 12.5px; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 2px 8px rgba(198,40,40,0.25); }
        .btn-danger:hover { transform: translateY(-1px); }
        .btn-orange { background: linear-gradient(135deg, #E65100, #F57C00); color: #FFF; padding: 8px 16px; border-radius: var(--radius-sm); font-weight: 600; font-size: 12.5px; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 2px 8px rgba(230,81,0,0.25); }

        /* STATS */
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 20px; }
        .stat-card { background: #fff; border: 1px solid var(--border-light); border-radius: var(--radius-md); padding: 16px; display: flex; align-items: center; gap: 12px; transition: all var(--transition); box-shadow: var(--shadow-sm); cursor: pointer; }
        .stat-card:hover { box-shadow: var(--shadow-md); transform: translateY(-2px); }
        .stat-icon { width: 42px; height: 42px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 18px; color: #fff; flex-shrink: 0; }
        .stat-label { font-size: 10px; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: .3px; }
        .stat-value { font-size: 1.3rem; font-weight: 800; color: var(--text-dark); line-height: 1.2; }

        /* CARDS */
        .card { border-radius: var(--radius-md); overflow: hidden; border: 1px solid var(--border-light); background: var(--card-bg); margin-bottom: 20px; }
        .card.ch-red .card-header { background: linear-gradient(135deg, #C62828, #E53935); color: #FFF; }
        .card-header { padding: 14px 16px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; }
        .card-header h3 { font-size: 13px; font-weight: 700; display: flex; align-items: center; gap: 7px; }
        .card-header h3 i { font-size: 15px; }

        /* FILTER BAR */
        .filter-bar { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; padding: 16px; border-bottom: 1px solid var(--border-light); }
        .search-box { position: relative; flex: 1; min-width: 200px; max-width: 280px; }
        .search-box input { width: 100%; height: 38px; border: 1px solid var(--border); border-radius: var(--radius-sm); padding: 0 14px 0 38px; font-size: 13px; color: var(--text-body); background: #fff; outline: none; transition: all var(--transition); }
        .search-box input:focus { border-color: var(--blue-400); box-shadow: 0 0 0 3px rgba(33,150,243,0.12); }
        .search-box i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); font-size: 16px; color: var(--text-muted); }
        .filter-select { height: 38px; border: 1px solid var(--border); border-radius: var(--radius-sm); padding: 0 10px; font-size: 12.5px; color: var(--text-body); background: #fff; outline: none; max-width: 150px; }
        .filter-select:focus { border-color: var(--blue-400); box-shadow: 0 0 0 3px rgba(33,150,243,0.12); }
        .count-label { font-size: 11px; color: var(--text-muted); font-weight: 500; white-space: nowrap; }

        /* BULK BAR */
        .bulk-bar { background: linear-gradient(135deg, #1E293B, #334155); color: #FFF; padding: 10px 16px; display: none; align-items: center; gap: 10px; flex-wrap: wrap; }
        .bulk-bar.show { display: flex; }
        .bulk-bar .bulk-count { font-size: 12.5px; font-weight: 600; }

        /* TABLE */
        .table-wrap { overflow-x: auto; -webkit-overflow-scrolling: touch; }
        .premium-table { width: 100%; border-collapse: collapse; min-width: 900px; }
        .premium-table th { text-align: left; font-size: 10px; color: var(--text-muted); font-weight: 700; text-transform: uppercase; letter-spacing: 0.4px; padding: 8px 10px; background: #F7F8FA; border-bottom: 2px solid var(--border-light); white-space: nowrap; }
        .premium-table td { padding: 10px; font-size: 12.5px; color: var(--text-body); border-bottom: 1px solid var(--border-light); vertical-align: middle; background: #fff; }
        .premium-table tr:last-child td { border-bottom: none; }
        .premium-table tr:hover td { background: #FAFBFC; }

        /* PILLS */
        .pill { padding: 2px 9px; border-radius: 20px; font-size: 10.5px; font-weight: 600; display: inline-flex; align-items: center; gap: 4px; white-space: nowrap; }
        .pill-green { background: var(--success-bg); color: #006644; }
        .pill-red { background: var(--danger-bg); color: #BF2600; }
        .pill-blue { background: var(--info-bg); color: #0747A6; }
        .pill-gray { background: #F7F8FA; color: #475569; }
        .pill-purple { background: #F3F0FF; color: #5243AA; }
        .pill-orange { background: var(--warning-bg); color: #92400E; }
        .pill-pink { background: #FCE7F3; color: #9D174D; }

        /* ACTIONS */
        .act-btns { display: flex; gap: 4px; align-items: center; }
        .act-btn { width: 30px; height: 30px; border-radius: var(--radius-sm); display: flex; align-items: center; justify-content: center; font-size: 15px; transition: all var(--transition); border: 1px solid var(--border-light); background: var(--card-bg); color: var(--text-muted); cursor: pointer; }
        .act-btn:hover { transform: scale(1.08); }
        .act-btn.print:hover { background: #DEEBFF; color: #0747A6; border-color: #B3D4FF; }
        .act-btn.pdf:hover { background: #FFF7E6; color: #92400E; border-color: #FDE68A; }
        .act-btn.eye:hover { background: #DEEBFF; color: #0747A6; border-color: #B3D4FF; }

        /* CHECKBOX */
        .custom-check { width: 16px; height: 16px; accent-color: #C62828; cursor: pointer; }

        /* MOBILE CARDS */
        .mobile-cards { display: none; flex-direction: column; gap: 12px; padding: 16px; }
        .vrf-card { background: var(--card-bg); border-radius: var(--radius-md); border: 1px solid var(--border-light); overflow: hidden; box-shadow: var(--shadow-sm); }
        .vrf-card-top { padding: 14px; display: flex; gap: 12px; align-items: flex-start; }
        .vrf-card-icon { width: 44px; height: 44px; border-radius: 10px; background: #F1F5F9; display: flex; align-items: center; justify-content: center; font-size: 20px; color: var(--blue-700); flex-shrink: 0; }
        .vrf-card-info { flex: 1; min-width: 0; }
        .vrf-card-name { font-size: 14px; font-weight: 700; color: var(--text-dark); line-height: 1.3; margin-bottom: 2px; }
        .vrf-card-meta { font-size: 11px; color: var(--text-muted); font-weight: 500; }
        .vrf-card-catatan { font-size: 10px; color: #92400E; background: #FFF7E6; padding: 6px 10px; border-radius: 6px; margin: 8px 0; line-height: 1.4; border-left: 3px solid #F59E0B; }
        .vrf-card-pills { padding: 0 14px 8px; display: flex; gap: 6px; flex-wrap: wrap; }
        .vrf-card-actions { display: flex; border-top: 1px solid var(--border-light); }
        .vrf-card-actions button { flex: 1; display: flex; align-items: center; justify-content: center; gap: 5px; padding: 10px 0; font-size: 11px; font-weight: 600; color: var(--text-muted); transition: all 0.12s; border: none; background: none; cursor: pointer; }
        .vrf-card-actions button:active { background: #F9FAFB; }

        /* EMPTY STATE */
        .empty-state { text-align: center; padding: 50px 20px; }
        .empty-state i { font-size: 56px; color: var(--border); margin-bottom: 14px; display: block; }
        .empty-state h4 { font-size: 16px; font-weight: 700; color: var(--text-dark); margin-bottom: 4px; }
        .empty-state p { font-size: 13px; color: var(--text-muted); }

        /* FOOTER */
        .app-footer { height: var(--footer-h); background: #F7F8FA; border-top: 1px solid var(--border-light); display: flex; align-items: center; justify-content: space-between; padding: 0 20px; font-size: 10px; color: var(--text-light); flex-shrink: 0; }

        /* MODAL */
        .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(6,16,31,0.6); backdrop-filter: blur(4px); z-index: 500; align-items: center; justify-content: center; padding: 20px; }
        .modal-overlay.show { display: flex; }
        .modal-box { background: var(--card-bg); border-radius: var(--radius-lg); max-width: 900px; width: 100%; max-height: 90vh; overflow: hidden; box-shadow: 0 20px 60px rgba(0,0,0,0.25); animation: modalIn 0.25s ease; display: flex; flex-direction: column; }
        @keyframes modalIn { from { opacity: 0; transform: scale(0.95) translateY(10px); } to { opacity: 1; transform: scale(1) translateY(0); } }
        .modal-header { padding: 16px 20px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border-light); position: sticky; top: 0; background: var(--card-bg); z-index: 1; flex-shrink: 0; }
        .modal-header h3 { font-size: 15px; font-weight: 700; color: var(--text-dark); display: flex; align-items: center; gap: 8px; }
        .modal-header h3 i { font-size: 18px; color: var(--danger); }
        .modal-close-btn { width: 32px; height: 32px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 18px; color: var(--text-muted); background: #F7F8FA; border: 1px solid var(--border-light); transition: all var(--transition); }
        .modal-close-btn:hover { background: #FFEBE6; color: var(--danger); border-color: #FFCDD2; }
        .modal-body { padding: 20px; overflow-y: auto; flex: 1; background: #e5e7eb; display: flex; justify-content: center; }
        .modal-footer { padding: 14px 20px; display: flex; justify-content: flex-end; gap: 10px; border-top: 1px solid var(--border-light); position: sticky; bottom: 0; background: var(--card-bg); flex-shrink: 0; }

        /* SURAT STYLES (PRINT) */
        .surat-container { width: 210mm; min-height: 297mm; background: #fff; padding: 14mm 20mm; font-family: 'Times New Roman', serif; color: #000; position: relative; box-shadow: 0 0 20px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .surat-kop { text-align: center; border-bottom: 3px double #000; padding-bottom: 8px; margin-bottom: 14px; }
        .surat-kop h2 { font-size: 17pt; font-weight: bold; margin: 0; letter-spacing: 2px; text-transform: uppercase; }
        .surat-kop h3 { font-size: 11pt; font-weight: normal; margin: 2px 0; text-transform: uppercase; }
        .surat-kop .kop-alamat { font-size: 8.5pt; color: #444; margin-top: 2px; }
        .img-kop-surat { width: 100%; height: auto; display: block; margin-bottom: 4px; }
        .surat-title { text-align: center; margin-bottom: 14px; }
        .surat-title h3 { font-size: 12pt; font-weight: bold; text-decoration: underline; margin: 0; text-transform: uppercase; letter-spacing: 1px; }
        .surat-title .surat-no { font-size: 9.5pt; margin-top: 5px; }
        .surat-buka { font-size: 10.5pt; text-align: justify; margin-bottom: 8px; line-height: 1.5; text-indent: 40px; }
        .surat-tabel { width: 100%; border-collapse: collapse; margin-bottom: 8px; font-size: 10.5pt; }
        .surat-tabel th, .surat-tabel td { padding: 3px 8px; vertical-align: top; }
        .surat-tabel th { width: 38%; font-weight: normal; }
        .surat-tabel td { font-weight: bold; }
        .surat-tabel tr { border-bottom: 1px dotted #ccc; }
        .surat-isi { font-size: 10.5pt; text-align: justify; margin-bottom: 6px; line-height: 1.5; text-indent: 40px; }
        .surat-alasan { font-size: 10pt; text-align: justify; margin-bottom: 8px; line-height: 1.45; background: #fef2f2; border: 1px solid #fecaca; border-radius: 4px; padding: 7px 10px; -webkit-print-color-adjust:exact; print-color-adjust:exact; }
        .surat-alasan strong { color: #991b1b; }
        .surat-tutup { font-size: 10.5pt; text-align: justify; margin-bottom: 8px; line-height: 1.5; text-indent: 40px; }
        .surat-himbauan { font-size: 9pt; text-align: justify; margin-bottom: 10px; line-height: 1.4; background: #fffbeb; border: 1px solid #fde68a; border-radius: 4px; padding: 7px 10px; -webkit-print-color-adjust:exact; print-color-adjust:exact; }
        .surat-ttd { display: flex; justify-content: flex-end; margin-top: 6px; }
        .surat-ttd-box { text-align: center; width: 230px; position: relative; }
        .surat-ttd-box .ttd-kota { font-size: 10.5pt; }
        .surat-ttd-box .ttd-jabatan { font-size: 10.5pt; margin-top: 3px; position: relative; z-index: 1; }
        .surat-ttd-box .ttd-space { height: 70px; position: relative; }
        .surat-ttd-box .ttd-nama { font-size: 10.5pt; font-weight: bold; text-decoration: underline; position: relative; z-index: 1; }
        .surat-ttd-box .ttd-nip { font-size: 9.5pt; position: relative; z-index: 1; }
        .surat-watermark { position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%) rotate(-30deg); font-size: 60pt; font-weight: bold; color: rgba(239, 68, 68, 0.04); pointer-events: none; white-space: nowrap; z-index: 0; text-transform: uppercase; }
        .page-break { page-break-before: always; }
        .cap-ttd-img { position: absolute; width: 140px; height: auto; top: 50%; left: 45%; transform: translate(-50%, -50%) rotate(-12deg); opacity: 0.8; pointer-events: none; z-index: 0; }

        @media (max-width: 768px) {
            :root { --topbar-h: 52px; --footer-h: 32px; }
            .sidebar { position: fixed; left: 0; top: 0; transform: translateX(-100%); box-shadow: var(--shadow-lg); width: 286px; }
            .sidebar.open { transform: translateX(0); }
            .btn-toggle { display: flex; }
            .infobar { display: none; }
            .dashboard-content { padding: 14px; padding-bottom: 80px; }
            .user-chip-info { display: none; }
            .table-wrap { display: none; }
            .mobile-cards { display: flex !important; }
            .stats-grid { grid-template-columns: repeat(2, 1fr); gap: 10px; }
            .filter-bar { flex-direction: column; }
            .search-box { max-width: 100%; }
            .filter-select { max-width: 100%; }
            .modal-box { max-width: 100%; margin: 10px; max-height: 95vh; }
            .header-actions .btn-outline span { display: none; }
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
            <img src="<?= $logoPath ?>" alt="Logo Sekolah" class="sidebar-logo-img">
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
                <div class="menu-item"><a href="formulir" class="menu-link"><i class="ph ph-pencil-simple menu-icon"></i><span class="menu-text">Input Formulir</span></a></div>
                <?php endif; ?>
                <div class="menu-item"><a href="verifikasi_data" class="menu-link"><i class="ph ph-check-circle menu-icon"></i><span class="menu-text">Verifikasi Data</span></a></div>
                <div class="menu-item"><a href="bukti_lulus" class="menu-link"><i class="ph ph-certificate menu-icon"></i><span class="menu-text">Bukti Lulus</span></a></div>
                <?php if (in_array($levelUser, ['admin', 'panitia'])): ?>
                <div class="menu-item"><a href="bukti_tidak_lulus" class="menu-link active"><i class="ph ph-x-circle menu-icon"></i><span class="menu-text">Surat Tolak</span></a></div>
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
            <div class="infobar-item"><i class="ph ph-shield-check"></i><span>Akreditasi <strong><?= htmlspecialchars($akreditasi) ?></strong></span></div>
        </div>

        <header class="topbar">
            <div class="topbar-left">
                <button class="btn-toggle" onclick="toggleSidebar()" aria-label="Menu"><i class="ph ph-list"></i></button>
                <div class="breadcrumb"><i class="ph ph-house"></i> E-SPMB <i class="ph ph-caret-right"></i> Pengumuman <i class="ph ph-caret-right"></i> <b>Surat Tidak Lolos</b></div>
            </div>
            <div class="topbar-right">
                <button class="topbar-btn" onclick="window.location.reload()" aria-label="Refresh"><i class="ph ph-arrows-clockwise"></i></button>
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
                <div>
                    <h2>Surat Pemberitahuan Tidak Lolos</h2>
                    <p>Cetak surat untuk peserta yang <span>dinyatakan Ditolak</span> pada seleksi.</p>
                </div>
                <div class="header-actions">
                    <button class="btn-outline" onclick="window.location.href=window.location.pathname"><i class="ph ph-arrows-clockwise"></i> <span>Segarkan</span></button>
                </div>
            </div>

            <!-- STATS -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon" style="background:linear-gradient(135deg,#ef4444,#dc2626);"><i class="ph ph-x-circle"></i></div>
                    <div><div class="stat-label">Ditolak</div><div class="stat-value"><?= $totalDitolak ?></div></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="background:linear-gradient(135deg,#10b981,#059669);"><i class="ph ph-check-circle"></i></div>
                    <div><div class="stat-label">Lulus</div><div class="stat-value"><?= $totalLulus ?></div></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="background:linear-gradient(135deg,#f59e0b,#d97706);"><i class="ph ph-clock"></i></div>
                    <div><div class="stat-label">Belum Verif</div><div class="stat-value"><?= $totalBelum ?></div></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="background:linear-gradient(135deg,#64748b,#475569);"><i class="ph ph-users"></i></div>
                    <div><div class="stat-label">Total Pendaftar</div><div class="stat-value"><?= $totalSemua ?></div></div>
                </div>
            </div>

            <!-- TABLE CARD -->
            <div class="card ch-red">
                <div class="card-header">
                    <h3><i class="ph ph-file-earmark-x"></i> Daftar Peserta Ditolak</h3>
                    <button class="btn-outline" style="background:rgba(255,255,255,0.15);color:#fff;border-color:rgba(255,255,255,0.3);" onclick="cetakMassal()"><i class="ph ph-printer"></i> <span>Cetak Massal</span></button>
                </div>

                <div class="filter-bar">
                    <div class="search-box"><i class="ph ph-magnifying-glass"></i><input type="text" id="searchDitolak" placeholder="Cari nama, NISN..." onkeyup="filterTable()"></div>
                    <select class="filter-select" id="filterGelombang" onchange="filterTable()"><option value="">Semua Gelombang</option><?php foreach($dropGelombangArr as $g): ?><option value="<?= htmlspecialchars($g['nama_gelombang']) ?>"><?= htmlspecialchars($g['nama_gelombang']) ?></option><?php endforeach; ?></select>
                    <select class="filter-select" id="filterJurusan" onchange="filterTable()"><option value="">Semua Jurusan</option><?php foreach($dropJurusanArr as $j): ?><option value="<?= htmlspecialchars($j['nama_jurusan']) ?>"><?= htmlspecialchars($j['nama_jurusan']) ?></option><?php endforeach; ?></select>
                    <span class="count-label" id="countDitolak"></span>
                </div>

                <div class="bulk-bar" id="bulkBar">
                    <span class="bulk-count"><i class="ph ph-checks"></i> Dipilih: <span id="selectedCount">0</span></span>
                    <form method="POST" action="" id="bulkForm" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                        <div id="bulkIdsContainer"></div>
                        <button type="button" class="btn-danger" style="padding:6px 14px;font-size:12px;" onclick="cetakMassalSelected()"><i class="ph ph-printer"></i> Cetak</button>
                        <button type="button" style="padding:6px 14px;font-size:12px;background:rgba(255,255,255,0.15);color:#fff;border:1px solid rgba(255,255,255,0.3);border-radius:var(--radius-sm);font-weight:600;" onclick="batalBulk()"><i class="ph ph-x"></i> Batal</button>
                    </form>
                </div>

                <div class="table-wrap">
                    <?php if($totalDitolak > 0): ?>
                    <table class="premium-table" id="tableDitolak">
                        <thead><tr>
                            <th style="width:40px"><input type="checkbox" class="custom-check" id="checkAll" onchange="toggleCheckAll()"></th>
                            <th style="width:40px">No</th>
                            <th>Nama Lengkap</th>
                            <th>NISN</th>
                            <th>L/P</th>
                            <th>Asal Sekolah</th>
                            <th>Gelombang</th>
                            <th>Minat Jurusan</th>
                            <th>Catatan</th>
                            <th class="text-center" style="width:140px">Aksi</th>
                        </tr></thead>
                        <tbody>
                        <?php $no=1; while($r=$dataDitolak->fetch_assoc()): ?>
                        <tr data-search="<?= strtolower(htmlspecialchars($r['nama_lengkap'].' '.$r['nisn'].' '.$r['asal_sekolah_nama'])) ?>" data-gelombang="<?= htmlspecialchars($r['nama_gelombang']??'') ?>" data-jurusan="<?= htmlspecialchars($r['nama_jurusan']??'') ?>">
                            <td><input type="checkbox" class="custom-check check-item" value="<?= $r['id_siswa'] ?>" onchange="updateBulkBar()"></td>
                            <td style="text-align:center;font-weight:600;color:var(--text-muted)"><?= $no++ ?></td>
                            <td>
                                <div style="font-weight:600;color:var(--text-dark)"><?= htmlspecialchars($r['nama_lengkap']) ?></div>
                            </td>
                            <td><?= htmlspecialchars($r['nisn']) ?></td>
                            <td><span class="pill <?= $r['jenis_kelamin']=='Laki-laki'?'pill-blue':'pill-purple' ?>"><?= $r['jenis_kelamin'] ?></span></td>
                            <td><?= htmlspecialchars($r['asal_sekolah_nama'] ?: '-') ?></td>
                            <td><?php if(!empty($r['nama_gelombang'])): ?><span class="pill pill-gray"><?= htmlspecialchars($r['nama_gelombang']) ?></span><?php else: ?>-<?php endif; ?></td>
                            <td><?php if(!empty($r['nama_jurusan'])): ?><span class="pill pill-orange"><?= htmlspecialchars($r['nama_jurusan']) ?></span><?php else: ?>-<?php endif; ?></td>
                            <td>
                                <?php if(!empty($r['catatan_verifikasi'])): ?>
                                <span style="font-size:10px;color:#b45309;background:#fffbeb;padding:2px 6px;border-radius:4px;border:1px solid #fde68a;display:inline-block;max-width:150px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?= htmlspecialchars($r['catatan_verifikasi']) ?>"><?= htmlspecialchars($r['catatan_verifikasi']) ?></span>
                                <?php else: ?>
                                <span class="pill pill-gray">-</span>
                                <?php endif; ?>
                            </td>
                            <td><div class="act-btns justify-content-center">
                                <button class="act-btn pdf" onclick="downloadSinglePDF(<?= $r['id_siswa'] ?>)" title="Download PDF"><i class="ph ph-file-pdf"></i></button>
                                <button class="act-btn eye" onclick="previewSurat(<?= $r['id_siswa'] ?>)" title="Preview & Cetak"><i class="ph ph-eye"></i></button>
                            </div></td>
                        </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <div class="empty-state"><i class="ph ph-check-circle" style="color:var(--success)"></i><h4>Tidak Ada Data</h4><p>Tidak ada siswa yang dinyatakan ditolak.</p></div>
                    <?php endif; ?>
                </div>

                <!-- MOBILE CARDS -->
                <div class="mobile-cards" id="mobileCards">
                    <?php 
                    $dataDitolak->data_seek(0);
                    $no=1;
                    while($r=$dataDitolak->fetch_assoc()): 
                        $avatarColors = ['#ef4444','#f97316','#8b5cf6','#3b82f6'];
                        $avatarColor = $avatarColors[$no % count($avatarColors)];
                        $initials = strtoupper(substr($r['nama_lengkap'], 0, 1));
                    ?>
                    <div class="vrf-card" data-search="<?= strtolower(htmlspecialchars($r['nama_lengkap'].' '.$r['nisn'])) ?>" data-gelombang="<?= htmlspecialchars($r['nama_gelombang']??'') ?>" data-jurusan="<?= htmlspecialchars($r['nama_jurusan']??'') ?>">
                        <div style="position:absolute;top:10px;right:10px;">
                            <input type="checkbox" class="custom-check check-item" value="<?= $r['id_siswa'] ?>" onchange="updateBulkBar()">
                        </div>
                        <div class="vrf-card-top">
                            <div class="vrf-card-icon" style="background:<?= $avatarColor ?>;color:#fff;"><?= $initials ?></div>
                            <div class="vrf-card-info">
                                <div class="vrf-card-name"><?= htmlspecialchars($r['nama_lengkap']) ?></div>
                                <div class="vrf-card-meta"><?= htmlspecialchars($r['nisn']) ?></div>
                            </div>
                        </div>
                        <div class="vrf-card-catatan">
                            <?php if(!empty($r['catatan_verifikasi'])): ?>
                            <strong>Alasan:</strong> <?= htmlspecialchars($r['catatan_verifikasi']) ?>
                            <?php else: ?>
                            Tidak ada catatan penolakan.
                            <?php endif; ?>
                        </div>
                        <div class="vrf-card-pills">
                            <?php if(!empty($r['nama_gelombang'])): ?><span class="pill pill-gray"><?= htmlspecialchars($r['nama_gelombang']) ?></span><?php endif; ?>
                            <?php if(!empty($r['nama_jurusan'])): ?><span class="pill pill-orange"><?= htmlspecialchars($r['nama_jurusan']) ?></span><?php endif; ?>
                        </div>
                        <div class="vrf-card-actions">
                            <button onclick="downloadSinglePDF(<?= $r['id_siswa'] ?>)" style="color:#92400E"><i class="ph ph-file-pdf"></i> PDF</button>
                            <button onclick="previewSurat(<?= $r['id_siswa'] ?>)" style="color:#0747A6"><i class="ph ph-eye"></i> Lihat</button>
                        </div>
                    </div>
                    <?php $no++; endwhile; ?>
                </div>
            </div>
        </section>

        <footer class="app-footer">
            <div class="footer-left"><span>Hak Cipta &copy; <?= date('Y') ?> Panitia PPDB</span></div>
            <div class="footer-right"><span style="color:var(--success);font-weight:600;display:flex;align-items:center;gap:4px"><i class="ph-fill ph-shield-check" style="font-size:12px"></i> Terlindungi</span><span style="font-weight:600;color:var(--text-muted);margin-left:12px">E-SPMB v2.0</span></div>
        </footer>
    </div>

<!-- MODAL PREVIEW SURAT -->
<div class="modal-overlay" id="modalSurat">
    <div class="modal-box">
        <div class="modal-header">
            <h3><i class="ph ph-file-earmark-x"></i> Preview Surat Tidak Lolos</h3>
            <button class="modal-close-btn" onclick="closeModal('modalSurat')"><i class="ph ph-x"></i></button>
        </div>
        <div class="modal-body" id="surat-render-area"></div>
        <div class="modal-footer">
            <button type="button" class="btn-outline" onclick="closeModal('modalSurat')">Tutup</button>
            <button type="button" class="btn-orange" onclick="downloadCurrentPDF()"><i class="ph ph-file-pdf"></i> PDF</button>
            <button type="button" class="btn-danger" onclick="printCurrent()"><i class="ph ph-printer"></i> Cetak</button>
        </div>
    </div>
</div>

<!-- Div tersembunyi khusus render PDF -->
<div id="pdf-render-area" style="position:absolute;left:-9999px;top:0;"></div>

<script>
// ==========================================
// CSS PRINT KHUSUS (PERBAIKAN UTAMA)
// ==========================================
var printStyles = `
@page { size: A4; margin: 0; }
body { margin: 0; padding: 0; background: #fff; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
.surat-container { width: 210mm; height: 297mm; margin: 0 auto; background: #fff; padding: 14mm 20mm; font-family: 'Times New Roman', serif; color: #000; position: relative; overflow: hidden; box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
.surat-kop { text-align: center; border-bottom: 3px double #000; padding-bottom: 8px; margin-bottom: 14px; }
.surat-kop h2 { font-size: 17pt; font-weight: bold; margin: 0; letter-spacing: 2px; text-transform: uppercase; }
.surat-kop h3 { font-size: 11pt; font-weight: normal; margin: 2px 0; text-transform: uppercase; }
.surat-kop .kop-alamat { font-size: 8.5pt; color: #444; margin-top: 2px; }
.img-kop-surat { width: 100%; height: auto; display: block; margin-bottom: 4px; }
.surat-title { text-align: center; margin-bottom: 14px; }
.surat-title h3 { font-size: 12pt; font-weight: bold; text-decoration: underline; margin: 0; text-transform: uppercase; letter-spacing: 1px; }
.surat-title .surat-no { font-size: 9.5pt; margin-top: 5px; }
.surat-buka { font-size: 10.5pt; text-align: justify; margin-bottom: 8px; line-height: 1.5; text-indent: 40px; }
.surat-tabel { width: 100%; border-collapse: collapse; margin-bottom: 8px; font-size: 10.5pt; }
.surat-tabel th, .surat-tabel td { padding: 3px 8px; vertical-align: top; }
.surat-tabel th { width: 38%; font-weight: normal; }
.surat-tabel td { font-weight: bold; }
.surat-tabel tr { border-bottom: 1px dotted #ccc; }
.surat-isi { font-size: 10.5pt; text-align: justify; margin-bottom: 6px; line-height: 1.5; text-indent: 40px; }
.surat-tutup { font-size: 10.5pt; text-align: justify; margin-bottom: 8px; line-height: 1.5; text-indent: 40px; }
.surat-alasan { font-size: 10pt; text-align: justify; margin-bottom: 8px; line-height: 1.45; background: #fef2f2; border: 1px solid #fecaca; border-radius: 4px; padding: 7px 10px; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
.surat-alasan strong { color: #991b1b; }
.surat-himbauan { font-size: 9pt; text-align: justify; margin-bottom: 10px; line-height: 1.4; background: #fffbeb; border: 1px solid #fde68a; border-radius: 4px; padding: 7px 10px; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
.surat-ttd { display: flex; justify-content: flex-end; margin-top: 6px; }
.surat-ttd-box { text-align: center; width: 230px; position: relative; }
.surat-ttd-box .ttd-kota { font-size: 10.5pt; }
.surat-ttd-box .ttd-jabatan { font-size: 10.5pt; margin-top: 3px; position: relative; z-index: 1; }
.surat-ttd-box .ttd-space { height: 70px; position: relative; }
.surat-ttd-box .ttd-nama { font-size: 10.5pt; font-weight: bold; text-decoration: underline; position: relative; z-index: 1; }
.surat-ttd-box .ttd-nip { font-size: 9.5pt; position: relative; z-index: 1; }
.surat-watermark { position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%) rotate(-30deg); font-size: 60pt; font-weight: bold; color: rgba(239, 68, 68, 0.04); pointer-events: none; white-space: nowrap; z-index: 0; text-transform: uppercase; }
.page-break { page-break-before: always; }
.cap-ttd-img { position: absolute; width: 140px; height: auto; top: 50%; left: 45%; transform: translate(-50%, -50%) rotate(-12deg); opacity: 0.8; pointer-events: none; z-index: 0; }
`;

// SIDEBAR & UI
function toggleSidebar(){document.getElementById('sidebar').classList.toggle('open');document.getElementById('sidebarOverlay').classList.toggle('show')}
function openModal(id){document.getElementById(id).classList.add('show');document.body.style.overflow='hidden'}
function closeModal(id){document.getElementById(id).classList.remove('show');document.body.style.overflow=''}
document.querySelectorAll('.modal-overlay').forEach(function(ov){ov.addEventListener('click',function(e){if(e.target===ov){ov.classList.remove('show');document.body.style.overflow=''}})});

// FILTER
function filterTable(){
    var search=document.getElementById('searchDitolak').value.toLowerCase();
    var gelombang=document.getElementById('filterGelombang').value;
    var jurusan=document.getElementById('filterJurusan').value;
    var rows=document.querySelectorAll('#tableDitolak tbody tr');
    var cards=document.querySelectorAll('#mobileCards .vrf-card');
    var visible=0,total=0;
    
    rows.forEach(function(row){
        total++;
        var rSearch=row.getAttribute('data-search')||'';
        var rGel=row.getAttribute('data-gelombang')||'';
        var rJur=row.getAttribute('data-jurusan')||'';
        var show=true;
        if(search&&rSearch.indexOf(search)===-1)show=false;
        if(gelombang&&rGel!==gelombang)show=false;
        if(jurusan&&rJur!==jurusan)show=false;
        row.style.display=show?'':'none';
        if(show)visible++;
    });

    cards.forEach(function(card){
        var cSearch=card.getAttribute('data-search')||'';
        var cGel=card.getAttribute('data-gelombang')||'';
        var cJur=card.getAttribute('data-jurusan')||'';
        var show=true;
        if(search&&cSearch.indexOf(search)===-1)show=false;
        if(gelombang&&cGel!==gelombang)show=false;
        if(jurusan&&cJur!==jurusan)show=false;
        card.style.display=show?'':'none';
    });

    document.getElementById('countDitolak').textContent='Menampilkan '+visible+' dari '+total;
}
document.addEventListener('DOMContentLoaded',function(){filterTable()});

// BULK
function toggleCheckAll(){
    var checked=document.getElementById('checkAll').checked;
    document.querySelectorAll('.check-item').forEach(function(cb){if(cb.closest('tr')&&cb.closest('tr').style.display!=='none')cb.checked=checked;if(cb.closest('.vrf-card')&&cb.closest('.vrf-card').style.display!=='none')cb.checked=checked});
    updateBulkBar();
}
function updateBulkBar(){
    var checked=document.querySelectorAll('.check-item:checked');
    document.getElementById('selectedCount').textContent=checked.length;
    document.getElementById('bulkBar').classList.toggle('show',checked.length>0);
}
function batalBulk(){
    document.querySelectorAll('.check-item').forEach(function(cb){cb.checked=false});
    document.getElementById('checkAll').checked=false;
    document.getElementById('bulkBar').classList.remove('show');
}

// RENDER SURAT
function renderSuratHTML(d) {
    var s=d.siswa,p=d.pendidikan,o=d.ortu,ta=d.tahun_ajaran||'<?= htmlspecialchars($tahunAjaran) ?>';
    var tglLahir=s.tanggal_lahir&&s.tanggal_lahir!=='0000-00-00'?new Date(s.tanggal_lahir).toLocaleDateString('id-ID',{day:'numeric',month:'long',year:'numeric'}):'-';
    var ap=[];if(s.alamat)ap.push(s.alamat);if(s.desa&&s.desa!=='-')ap.push('Desa '+s.desa);if(s.kecamatan&&s.kecamatan!=='-')ap.push('Kec. '+s.kecamatan);if(s.kabupaten&&s.kabupaten!=='-')ap.push(s.kabupaten);if(s.provinsi&&s.provinsi!=='-')ap.push(s.provinsi);
    var alamatLengkap=ap.length>0?ap.join(', '):'-';
    var kotaTtd='<?= htmlspecialchars($kotaTtd) ?>';
    var namaOrtu=o?(o.nama_ayah||o.nama_ibu||'-'):'-';
    var catatan=s.catatan_verifikasi||'Tidak memenuhi persyaratan yang ditentukan.';
    var namaJurusan=s.nama_jurusan||'-';

    var kopSuratImgUrl = '<?= $kopSuratImg ? htmlspecialchars($kopSuratImg) : "" ?>';
    var kopHtml = '';
    if(kopSuratImgUrl) {
        kopHtml = '<img src="'+kopSuratImgUrl+'" alt="Kop Surat" class="img-kop-surat">';
    } else {
        kopHtml = '<h2><?= htmlspecialchars($namaSekolah) ?></h2><h3>NPSN: <?= htmlspecialchars($npsnSekolah) ?> | Akreditasi: <?= htmlspecialchars($akreditasi) ?></h3><div class="kop-alamat"><?= htmlspecialchars($alamatSekolah) ?></div>';
    }

    var capTtdImgUrl = '<?= $capTtdImg ? htmlspecialchars($capTtdImg) : "" ?>';
    var capTtdHtml = '';
    if(capTtdImgUrl) {
        capTtdHtml = '<img src="'+capTtdImgUrl+'" alt="Cap & TTD Kepala Sekolah" class="cap-ttd-img" />';
    }

    return `
    <div class="surat-container" id="surat-cetak">
        <div class="surat-watermark">TIDAK LOLOS</div>
        <div class="surat-kop">
            ${kopHtml}
        </div>
        <div class="surat-title">
            <h3>Surat Keterangan Tidak Lolos Seleksi</h3>
            <div class="surat-no">Nomor: ${d.no_surat}</div>
        </div>
        <div class="surat-buka">Yang bertanda tangan di bawah ini, Kepala <?= '<?= htmlspecialchars($namaSekolah) ?>' ?>, dengan ini memberitahukan bahwa:</div>
        <table class="surat-tabel">
            <tr><th>No. Pendaftaran</th><td>: ${d.no_daftar}</td></tr>
            <tr><th>Nama Lengkap</th><td>: ${s.nama_lengkap}</td></tr>
            <tr><th>NISN</th><td>: ${s.nisn}</td></tr>
            <tr><th>Tempat, Tanggal Lahir</th><td>: ${s.tempat_lahir||'-'}, ${tglLahir}</td></tr>
            <tr><th>Jenis Kelamin</th><td>: ${s.jenis_kelamin||'-'}</td></tr>
            <tr><th>Asal Sekolah</th><td>: ${p?(p.nama_sekolah||p.asal_sekolah||'-'):'-'}</td></tr>
            <tr><th>Gelombang Pendaftaran</th><td>: ${s.nama_gelombang||'-'}</td></tr>
            <tr><th>Minat Jurusan</th><td>: ${namaJurusan}</td></tr>
            <tr><th>Alamat</th><td>: ${alamatLengkap}</td></tr>
            <tr><th>Nama Orang Tua/Wali</th><td>: ${namaOrtu}</td></tr>
        </table>
        <div class="surat-isi">Berdasarkan hasil seleksi Penerimaan Peserta Didik Baru (PPDB) Tahun Pelajaran ${ta}, dengan ini kami sampaikan bahwa peserta tersebut di atas <strong>dinyatakan TIDAK LOLOS</strong> seleksi.</div>
        <div class="surat-alasan"><strong>Alasan/Keterangan:</strong><br>${catatan}</div>
        <div class="surat-tutup"><p class="mb-2">Demikian surat keterangan ini diterbitkan. Kami menghargai minat dan partisipasi peserta dalam proses seleksi PPDB Tahun Pelajaran ${ta} dan mohon maaf atas ketidakberhasilan ini.</p></div>
        <div class="surat-himbauan"><strong>Himbauan:</strong> Peserta yang belum berkesempatan pada gelombang/seleksi ini tetap dapat mendaftar kembali pada tahun pelajaran berikutnya atau mengikuti jalur masuk lain yang tersedia. Tetap semangat dan jangan menyerah!</div>
        <div class="surat-ttd">
            <div class="surat-ttd-box">
                <div class="ttd-kota">${kotaTtd}, ${d.tgl_surat}</div>
                <div class="ttd-jabatan">Kepala Sekolah,</div>
                <div class="ttd-space">
                    ${capTtdHtml}
                </div>
                <div class="ttd-nama"><?= htmlspecialchars($kepsekNama) ?></div>
                <div class="ttd-nip">NIP. <?= htmlspecialchars($kepsekNip) ?></div>
            </div>
        </div>
    </div>`;
}

function previewSurat(id){
    Swal.fire({title:'Memuat Data...',allowOutsideClick:false,didOpen:()=>Swal.showLoading()});
    fetch('bukti_tidak_lulus.php?cetak_id='+id).then(function(r){return r.json()}).then(function(d){
        Swal.close();
        if(d.error)return Swal.fire('Gagal',d.error,'error');
        document.getElementById('surat-render-area').innerHTML=renderSuratHTML(d);
        openModal('modalSurat');
    }).catch(function(){Swal.close();Swal.fire('Error','Gagal mengambil data.','error')});
}

function printCurrent(){
    var el=document.getElementById('surat-cetak');
    if(!el)return;
    var w=window.open('','_blank','width=900,height=750');
    if(!w)return;
    w.document.write('<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Surat Tidak Lolos</title><style>'+printStyles+'</style></head><body onload="setTimeout(function(){window.print();},600);">'+el.outerHTML+'</body></html>');
    w.document.close();
}

// PDF
function generatePDF(htmlContent, filename) {
    Swal.fire({title:'Membuat PDF...',html:'Harap tunggu, file akan otomatis terunduh.',allowOutsideClick:false,didOpen:()=>Swal.showLoading()});
    var container=document.getElementById('pdf-render-area');
    container.innerHTML=htmlContent;
    var element=container.firstElementChild;
    var opt={margin:0,filename:filename,image:{type:'jpeg',quality:0.95},html2canvas:{scale:2,useCORS:true,letterRendering:true},jsPDF:{unit:'mm',format:'a4',orientation:'portrait'},pagebreak:{mode:['avoid-all','css','legacy']}};
    html2pdf().set(opt).from(element).save().then(function(){
        container.innerHTML='';
        Swal.fire({title:'Berhasil!',html:'File <strong>'+filename+'</strong> berhasil diunduh.',icon:'success',timer:2500,timerProgressBar:true,confirmButtonColor:'#10b981'});
    }).catch(function(){
        container.innerHTML='';
        Swal.fire('Error','Gagal membuat PDF.','error');
    });
}

function downloadSinglePDF(id){
    Swal.fire({title:'Memuat...',allowOutsideClick:false,didOpen:()=>Swal.showLoading()});
    fetch('bukti_tidak_lulus.php?cetak_id='+id).then(function(r){return r.json()}).then(function(d){
        Swal.close();
        if(d.error)return Swal.fire('Gagal',d.error,'error');
        var nama=d.siswa.nama_lengkap||'Siswa';
        generatePDF(renderSuratHTML(d),'Surat_Tidak_Lolos_'+nama.replace(/\s+/g,'_')+'.pdf');
    }).catch(function(){Swal.close();Swal.fire('Error','Gagal.','error')});
}

function downloadCurrentPDF(){
    var el=document.getElementById('surat-cetak');
    if(!el)return;
    var nama=el.querySelector('table td:nth-child(2)').textContent.replace(':','').trim()||'Siswa';
    generatePDF(el.outerHTML,'Surat_Tidak_Lolos_'+nama.replace(/\s+/g,'_')+'.pdf');
}

function cetakMassal(){
    Swal.fire({title:'Cetak Semua Surat?',html:'Semua surat akan dicetak sekaligus.',icon:'question',showCancelButton:true,confirmButtonColor:'#C62828',cancelButtonColor:'#64748b',confirmButtonText:'Ya, Cetak',cancelButtonText:'Batal'}).then(function(r){
        if(r.isConfirmed){
            Swal.fire({title:'Memuat...',allowOutsideClick:false,didOpen:()=>Swal.showLoading()});
            var ids=[];document.querySelectorAll('.check-item').forEach(function(cb){ids.push(cb.value)});
            fetchAndPrintMassal(ids);
        }
    });
}

function cetakMassalSelected(){
    var checked=document.querySelectorAll('.check-item:checked');
    if(checked.length===0)return Swal.fire('Perhatian','Pilih siswa terlebih dahulu!','warning');
    var ids=[];checked.forEach(function(cb){ids.push(cb.value)});
    Swal.fire({title:'Cetak '+ids.length+' Surat?',html:'Surat untuk <strong>'+ids.length+' siswa</strong> akan dicetak.',icon:'question',showCancelButton:true,confirmButtonColor:'#C62828',confirmButtonText:'Ya, Cetak',cancelButtonText:'Batal'}).then(function(r){
        if(r.isConfirmed){
            Swal.fire({title:'Memuat...',allowOutsideClick:false,didOpen:()=>Swal.showLoading()});
            fetchAndPrintMassal(ids);
        }
    });
}

function fetchAndPrintMassal(ids){
    fetch('bukti_tidak_lulus.php?cetak_massal='+ids.join(',')).then(function(r){return r.json()}).then(function(dataList){
        Swal.close();
        if(!dataList||dataList.length===0)return Swal.fire('Gagal','Tidak ada data.','error');
        var allHTML='';var printStyles = '@page { size: A4; margin: 0; } body { margin: 0; padding: 0; background: #fff; -webkit-print-color-adjust: exact; print-color-adjust: exact; } .surat-container { width: 210mm; height: 297mm; margin: 0 auto; background: #fff; padding: 14mm 20mm; font-family: "Times New Roman", serif; color: #000; position: relative; overflow: hidden; box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; } .surat-kop { text-align: center; border-bottom: 3px double #000; padding-bottom: 8px; margin-bottom: 14px; } .surat-kop h2 { font-size: 17pt; font-weight: bold; margin: 0; letter-spacing: 2px; text-transform: uppercase; } .surat-kop h3 { font-size: 11pt; font-weight: normal; margin: 2px 0; text-transform: uppercase; } .surat-kop .kop-alamat { font-size: 8.5pt; color: #444; margin-top: 2px; } .img-kop-surat { width: 100%; height: auto; display: block; margin-bottom: 4px; } .surat-title { text-align: center; margin-bottom: 14px; } .surat-title h3 { font-size: 12pt; font-weight: bold; text-decoration: underline; margin: 0; text-transform: uppercase; letter-spacing: 1px; } .surat-title .surat-no { font-size: 9.5pt; margin-top: 5px; } .surat-buka { font-size: 10.5pt; text-align: justify; margin-bottom: 8px; line-height: 1.5; text-indent: 40px; } .surat-tabel { width: 100%; border-collapse: collapse; margin-bottom: 8px; font-size: 10.5pt; } .surat-tabel th,.surat-tabel td { padding: 3px 8px; vertical-align: top; } .surat-tabel th { width: 38%; font-weight: normal; } .surat-tabel td { font-weight: bold; } .surat-tabel tr { border-bottom: 1px dotted #ccc; } .surat-isi { font-size: 10.5pt; text-align: justify; margin-bottom: 6px; line-height: 1.5; text-indent: 40px; } .surat-tutup { font-size: 10.5pt; text-align: justify; margin-bottom: 8px; line-height: 1.5; text-indent: 40px; } .surat-alasan { font-size: 10pt; text-align: justify; margin-bottom: 8px; line-height: 1.45; background: #fef2f2; border: 1px solid #fecaca; border-radius: 4px; padding: 7px 10px; -webkit-print-color-adjust: exact; print-color-adjust: exact; } .surat-alasan strong { color: #991b1b; } .surat-himbauan { font-size: 9pt; text-align: justify; margin-bottom: 10px; line-height: 1.4; background: #fffbeb; border: 1px solid #fde68a; border-radius: 4px; padding: 7px 10px; -webkit-print-color-adjust: exact; print-color-adjust: exact; } .surat-ttd { display: flex; justify-content: flex-end; margin-top: 6px; } .surat-ttd-box { text-align: center; width: 230px; position: relative; } .surat-ttd-box .ttd-kota { font-size: 10.5pt; } .surat-ttd-box .ttd-jabatan { font-size: 10.5pt; margin-top: 3px; position: relative; z-index: 1; } .surat-ttd-box .ttd-space { height: 70px; position: relative; } .surat-ttd-box .ttd-nama { font-size: 10.5pt; font-weight: bold; text-decoration: underline; position: relative; z-index: 1; } .surat-ttd-box .ttd-nip { font-size: 9.5pt; position: relative; z-index: 1; } .surat-watermark { position: absolute; top: 50%; left: 50%; transform: translate(-50%,-50%) rotate(-30deg); font-size: 60pt; font-weight: bold; color: rgba(239, 68, 68, 0.04); pointer-events: none; white-space: nowrap; z-index: 0; text-transform: uppercase; } .page-break { page-break-before: always; } .cap-ttd-img { position: absolute; width: 140px; height: auto; top: 50%; left: 45%; transform: translate(-50%,-50%) rotate(-12deg); opacity: .8; pointer-events: none; z-index: 0; }';
        dataList.forEach(function(d,i){if(i>0)allHTML+='<div class="page-break"></div>';allHTML+=renderSuratHTML(d)});
        var printWin=window.open('','_blank','width=900,height=750');
        if(!printWin)return Swal.fire('Diblokir','Pop-up diblokir.','warning');
        printWin.document.write('<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Surat Tidak Lolos - Massal</title><style>'+printStyles+'</style></head><body onload="setTimeout(function(){window.print();},600);">'+allHTML+'</body></html>');
        printWin.document.close();
        batalBulk();
    }).catch(function(){Swal.close();Swal.fire('Error','Gagal.','error')});
}

// AKSES DITOLAK
var urlParams=new URLSearchParams(window.location.search);
if(urlParams.has('akses')&&urlParams.get('akses')==='ditolak'){
    Swal.fire({icon:'error',title:'Akses Ditolak!',text:'Anda tidak memiliki hak akses.',confirmButtonColor:'#C62828',confirmButtonText:'Mengerti'});
    window.history.replaceState({},document.title,window.location.pathname);
}
</script>
</body>
</html>