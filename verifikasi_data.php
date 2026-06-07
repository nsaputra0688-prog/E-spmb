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
 $bolehVerif = in_array($levelUser, ['admin', 'panitia']);

if (!$bolehVerif && (isset($_POST['simpan_verifikasi']) || isset($_POST['bulk_verifikasi']))) {
    header("Location: verifikasi_data.php?akses=ditolak");
    exit;
}

// ==========================================
// === LOGIKA VERIFIKASI ===
// ==========================================
if ($bolehVerif && isset($_POST['simpan_verifikasi'])) {
    $id = (int)($_POST['id_siswa'] ?? 0);
    $status = $koneksi->real_escape_string($_POST['status_verifikasi'] ?? 'Belum');
    $catatan = $koneksi->real_escape_string($_POST['catatan_verifikasi'] ?? '');
    
    $sql = "UPDATE data_siswa SET status_verifikasi='$status', catatan_verifikasi='$catatan' WHERE id_siswa=$id";
    $q = $koneksi->query($sql);
    $alert = $q ? "success" : "error";
}

if ($bolehVerif && isset($_POST['bulk_verifikasi'])) {
    $status = $koneksi->real_escape_string($_POST['bulk_status'] ?? '');
    $ids = isset($_POST['selected_ids']) ? $_POST['selected_ids'] : [];
    
    if (!empty($ids) && in_array($status, ['Lulus','Ditolak','Belum'])) {
        $count = 0;
        foreach ($ids as $id) {
            $id = (int)$id;
            $q = $koneksi->query("UPDATE data_siswa SET status_verifikasi='$status' WHERE id_siswa=$id");
            if ($q) $count++;
        }
        $alert = $count > 0 ? "bulk_success" : "error";
        $bulkCount = $count;
    } else {
        $alert = "bulk_empty";
    }
}

// ==========================================
// === DATA UNTUK TAMPILAN ===
// ==========================================
 $sql = "SELECT 
            ds.*,
            dg.nama_gelombang,
            dj.nama_jurusan,
            (SELECT id_pendidikan FROM pendidikan_siswa WHERE id_siswa=ds.id_siswa LIMIT 1) as ada_pend,
            (SELECT id_ortu FROM data_orang_tua WHERE id_siswa=ds.id_siswa LIMIT 1) as ada_ortu,
            (SELECT id_berkas FROM berkas_siswa WHERE id_siswa=ds.id_siswa LIMIT 1) as ada_berkas
        FROM data_siswa ds 
        LEFT JOIN data_gelombang dg ON ds.id_gelombang = dg.id_gelombang
        LEFT JOIN data_jurusan dj ON ds.minat_jurusan = dj.id_jurusan
        ORDER BY ds.id_siswa DESC";

 $dataVerif = $koneksi->query($sql);

 $total  = $dataVerif->num_rows;
 $lulus  = $koneksi->query("SELECT COUNT(*) as jml FROM data_siswa WHERE status_verifikasi='Lulus'")->fetch_assoc()['jml'];
 $belum  = $koneksi->query("SELECT COUNT(*) as jml FROM data_siswa WHERE status_verifikasi='Belum'")->fetch_assoc()['jml'];
 $ditolak= $koneksi->query("SELECT COUNT(*) as jml FROM data_siswa WHERE status_verifikasi='Ditolak'")->fetch_assoc()['jml'];

 $lengkapCount = 0;
 $kurangCount  = 0;
 $dataVerifCopy = $koneksi->query($sql);
if ($dataVerifCopy) {
    while ($r = $dataVerifCopy->fetch_assoc()) {
        $c = 0;
        if ($r['ada_pend']) $c++;
        if ($r['ada_ortu']) $c++;
        if ($r['ada_berkas']) $c++;
        if ($c == 3) $lengkapCount++; else $kurangCount++;
    }
}

 $sekolahPertama = $koneksi->query("SELECT * FROM data_sekolah ORDER BY id_sekolah ASC LIMIT 1");
if ($sekolahPertama && $sekolahPertama->num_rows > 0) {
    $sp = $sekolahPertama->fetch_assoc();
    $namaSekolah = $sp['nama_sekolah'];
    $npsnSekolah = $sp['npsn'] ?? '-';
    $akreditasiSekolah = $sp['status_akreditasi'] ?? '-';
    $logoPath = !empty($sp['logo_sekolah']) && file_exists('logo_sekolah/' . $sp['logo_sekolah']) 
                ? 'logo_sekolah/' . htmlspecialchars($sp['logo_sekolah']) 
                : '';
} else {
    $namaSekolah = "Belum Ada Data";
    $npsnSekolah = "-";
    $akreditasiSekolah = "-";
    $logoPath = "";
}

 $dropGelombangArr = [];
 $dg = $koneksi->query("SELECT id_gelombang, nama_gelombang FROM data_gelombang ORDER BY id_gelombang ASC");
if ($dg) while ($g = $dg->fetch_assoc()) $dropGelombangArr[] = $g;

 $dropJurusanArr = [];
 $dj = $koneksi->query("SELECT id_jurusan, nama_jurusan FROM data_jurusan ORDER BY id_jurusan ASC");
if ($dj) while ($j = $dj->fetch_assoc()) $dropJurusanArr[] = $j;

// AJAX Endpoint
if (isset($_GET['get_detail'])) {
    header('Content-Type: application/json');
    $id = (int)$_GET['get_detail'];
    
    $ds = $koneksi->query("SELECT ds.*, dg.nama_gelombang, dj.nama_jurusan FROM data_siswa ds LEFT JOIN data_gelombang dg ON ds.id_gelombang=dg.id_gelombang LEFT JOIN data_jurusan dj ON ds.minat_jurusan=dj.id_jurusan WHERE ds.id_siswa=$id")->fetch_assoc();
    $dp = $koneksi->query("SELECT * FROM pendidikan_siswa WHERE id_siswa=$id")->fetch_assoc();
    $do = $koneksi->query("SELECT * FROM data_orang_tua WHERE id_siswa=$id")->fetch_assoc();
    $db2 = $koneksi->query("SELECT * FROM berkas_siswa WHERE id_siswa=$id")->fetch_assoc();
    
    echo json_encode([
        'pribadi' => $ds,
        'pendidikan' => $dp,
        'ortu' => $do,
        'berkas' => $db2
    ]);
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
    <title>Verifikasi Data - E-SPMB</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.0.3/src/regular/style.css">
    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.0.3/src/bold/style.css">
    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.0.3/src/fill/style.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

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
        .header-actions { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
        .btn-primary { background: linear-gradient(135deg, #1565C0, #1976D2); color: #FFF; padding: 8px 16px; border-radius: var(--radius-sm); font-weight: 600; font-size: 12.5px; display: inline-flex; align-items: center; gap: 6px; transition: all var(--transition); box-shadow: 0 2px 8px rgba(21,101,192,0.25); }
        .btn-primary:hover { background: linear-gradient(135deg, #0D47A1, #1565C0); transform: translateY(-1px); box-shadow: 0 4px 14px rgba(21,101,192,0.35); }
        .btn-outline { background: var(--card-bg); color: var(--text-dark); padding: 8px 16px; border-radius: var(--radius-sm); font-weight: 600; font-size: 12.5px; display: inline-flex; align-items: center; gap: 6px; border: 1px solid var(--border); transition: all var(--transition); }
        .btn-outline:hover { border-color: var(--blue-700); color: var(--blue-700); background: var(--blue-50); }
        .btn-danger { background: linear-gradient(135deg, #C62828, #E53935); color: #FFF; padding: 8px 16px; border-radius: var(--radius-sm); font-weight: 600; font-size: 12.5px; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 2px 8px rgba(198,40,40,0.25); }
        .btn-danger:hover { transform: translateY(-1px); }
        .btn-success { background: linear-gradient(135deg, #2E7D32, #43A047); color: #FFF; padding: 8px 16px; border-radius: var(--radius-sm); font-weight: 600; font-size: 12.5px; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 2px 8px rgba(46,125,50,0.25); }
        .btn-success:hover { transform: translateY(-1px); }
        .btn-warning { background: linear-gradient(135deg, #E65100, #F57C00); color: #FFF; padding: 8px 16px; border-radius: var(--radius-sm); font-weight: 600; font-size: 12.5px; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 2px 8px rgba(230,81,0,0.25); }

        /* STATS */
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 20px; }
        .stat-card { background: #fff; border: 1px solid var(--border-light); border-radius: var(--radius-md); padding: 16px; display: flex; align-items: center; gap: 12px; transition: all var(--transition); box-shadow: var(--shadow-sm); cursor: pointer; }
        .stat-card:hover { box-shadow: var(--shadow-md); transform: translateY(-2px); }
        .stat-icon { width: 42px; height: 42px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 18px; color: #fff; flex-shrink: 0; }
        .stat-label { font-size: 10px; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: .3px; }
        .stat-value { font-size: 1.3rem; font-weight: 800; color: var(--text-dark); line-height: 1.2; }

        /* CARDS */
        .card { border-radius: var(--radius-md); overflow: hidden; border: 1px solid var(--border-light); background: var(--card-bg); margin-bottom: 20px; }
        .card.ch-blue .card-header { background: linear-gradient(135deg, #1565C0, #1E88E5); color: #FFF; }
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
        .pill-blue { background: var(--info-bg); color: #0747A6; }
        .pill-red { background: var(--danger-bg); color: #BF2600; }
        .pill-gray { background: #F7F8FA; color: #475569; }
        .pill-purple { background: #F3F0FF; color: #5243AA; }
        .pill-orange { background: var(--warning-bg); color: #92400E; }

        /* PROGRESS */
        .progress-mini { width: 80px; height: 6px; border-radius: 4px; background: #E9ECEF; overflow: hidden; display: inline-block; vertical-align: middle; }
        .progress-mini .bar { height: 100%; border-radius: 4px; transition: width 0.4s ease; }

        /* CHECKBOX */
        .custom-check { width: 16px; height: 16px; accent-color: var(--blue-600); cursor: pointer; }

        /* ACTIONS */
        .act-btns { display: flex; gap: 4px; align-items: center; }
        .act-btn { width: 30px; height: 30px; border-radius: var(--radius-sm); display: flex; align-items: center; justify-content: center; font-size: 15px; transition: all var(--transition); border: 1px solid var(--border-light); background: var(--card-bg); color: var(--text-muted); cursor: pointer; }
        .act-btn:hover { transform: scale(1.08); }
        .act-btn.verif:hover { background: #DEEBFF; color: #0747A6; border-color: #B3D4FF; }
        .act-btn.view:hover { background: #E3FCEF; color: #006644; border-color: #A7F3D0; }

        /* MOBILE CARDS */
        .mobile-cards { display: none; flex-direction: column; gap: 12px; padding: 16px; }
        .vrf-card { background: var(--card-bg); border-radius: var(--radius-md); border: 1px solid var(--border-light); overflow: hidden; box-shadow: var(--shadow-sm); }
        .vrf-card-top { padding: 14px; display: flex; gap: 12px; align-items: flex-start; }
        .vrf-card-icon { width: 44px; height: 44px; border-radius: 10px; background: #F1F5F9; display: flex; align-items: center; justify-content: center; font-size: 20px; color: var(--blue-700); flex-shrink: 0; }
        .vrf-card-info { flex: 1; min-width: 0; }
        .vrf-card-name { font-size: 14px; font-weight: 700; color: var(--text-dark); line-height: 1.3; margin-bottom: 2px; }
        .vrf-card-meta { font-size: 11px; color: var(--text-muted); font-weight: 500; }
        .vrf-card-pills { padding: 0 14px 8px; display: flex; gap: 6px; flex-wrap: wrap; }
        .vrf-card-actions { display: flex; border-top: 1px solid var(--border-light); }
        .vrf-card-actions button { flex: 1; display: flex; align-items: center; justify-content: center; gap: 5px; padding: 10px 0; font-size: 11px; font-weight: 600; color: var(--text-muted); transition: all 0.12s; border: none; background: none; cursor: pointer; }
        .vrf-card-actions button:active { background: #F9FAFB; }

        /* MODALS */
        .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(6,16,31,0.6); backdrop-filter: blur(4px); z-index: 500; align-items: center; justify-content: center; padding: 20px; }
        .modal-overlay.show { display: flex; }
        .modal-box { background: var(--card-bg); border-radius: var(--radius-lg); max-width: 900px; width: 100%; max-height: 90vh; overflow: hidden; box-shadow: 0 20px 60px rgba(0,0,0,0.25); animation: modalIn 0.25s ease; display: flex; flex-direction: column; }
        @keyframes modalIn { from { opacity: 0; transform: scale(0.95) translateY(10px); } to { opacity: 1; transform: scale(1) translateY(0); } }
        .modal-header { padding: 16px 20px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border-light); position: sticky; top: 0; background: var(--card-bg); z-index: 1; flex-shrink: 0; }
        .modal-header h3 { font-size: 15px; font-weight: 700; color: var(--text-dark); display: flex; align-items: center; gap: 8px; }
        .modal-header h3 i { font-size: 18px; color: var(--blue-700); }
        .modal-close-btn { width: 32px; height: 32px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 18px; color: var(--text-muted); background: #F7F8FA; border: 1px solid var(--border-light); transition: all var(--transition); }
        .modal-close-btn:hover { background: #FFEBE6; color: var(--danger); border-color: #FFCDD2; }
        .modal-body { padding: 20px; overflow-y: auto; flex: 1; }
        .modal-footer { padding: 14px 20px; display: flex; justify-content: flex-end; gap: 10px; border-top: 1px solid var(--border-light); position: sticky; bottom: 0; background: var(--card-bg); flex-shrink: 0; }

        /* DETAIL TABS */
        .detail-tabs { display: flex; gap: 4px; border-bottom: 1px solid var(--border-light); padding: 0 20px; background: #fff; overflow-x: auto; }
        .detail-tabs .dt-btn { padding: 10px 14px; font-size: 12px; font-weight: 600; color: var(--text-muted); background: none; border: none; border-bottom: 2px solid transparent; cursor: pointer; white-space: nowrap; transition: all 0.15s; }
        .detail-tabs .dt-btn:hover { color: var(--blue-500); }
        .detail-tabs .dt-btn.active { color: var(--blue-600); border-bottom-color: var(--blue-600); }
        .dt-content { display: none; }
        .dt-content.active { display: block; }

        /* DETAIL GRID */
        .detail-section { border: 1px solid var(--border-light); border-radius: var(--radius-md); overflow: hidden; margin-bottom: 14px; }
        .detail-section-title { background: #F7F8FA; padding: 10px 14px; font-weight: 700; font-size: 12px; color: var(--text-dark); border-bottom: 1px solid var(--border-light); display: flex; align-items: center; gap: 8px; }
        .detail-section-title i { color: var(--blue-700); font-size: 14px; }
        .detail-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0; }
        .detail-item { padding: 8px 14px; border-bottom: 1px solid var(--border-light); border-right: 1px solid var(--border-light); }
        .detail-item:nth-child(even) { border-right: none; }
        .detail-item:last-child, .detail-item:nth-last-child(2):nth-child(odd) { border-bottom: none; }
        .detail-label { font-size: 10px; color: var(--text-muted); font-weight: 600; text-transform: uppercase; letter-spacing: 0.3px; margin-bottom: 2px; }
        .detail-value { font-size: 12.5px; color: var(--text-dark); font-weight: 500; word-break: break-word; }
        .detail-value.empty { color: var(--text-light); font-style: italic; }
        .detail-full { grid-column: 1 / -1; border-right: none !important; }

        /* FILE PREVIEW */
        .file-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(110px, 1fr)); gap: 10px; padding: 14px; }
        .file-card { border: 1px solid var(--border-light); border-radius: 8px; overflow: hidden; text-align: center; transition: all 0.2s; }
        .file-card:hover { box-shadow: var(--shadow-md); transform: translateY(-2px); }
        .file-card img { width: 100%; height: 80px; object-fit: cover; cursor: pointer; }
        .file-card .file-icon-box { height: 80px; display: flex; align-items: center; justify-content: center; background: #F7F8FA; }
        .file-card .file-icon-box i { font-size: 28px; color: var(--danger); }
        .file-card .file-missing-box { height: 80px; display: flex; align-items: center; justify-content: center; background: #FFF5F5; }
        .file-card .file-missing-box i { font-size: 24px; color: #FCA5A5; }
        .file-card .file-name { padding: 4px 8px; font-size: 10px; color: var(--text-muted); background: #F7F8FA; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .file-card .file-name.missing { color: var(--danger); }
        .file-card a { text-decoration: none; color: inherit; }

        /* VERIF FORM */
        .verif-form-section { border-top: 1px solid var(--border-light); margin-top: 16px; padding-top: 16px; }
        .verif-form-section h4 { font-size: 13px; font-weight: 700; color: var(--text-dark); margin-bottom: 12px; display: flex; align-items: center; gap: 6px; }
        .verif-form-section h4 i { color: var(--blue-700); }
        .form-row { display: flex; gap: 16px; flex-wrap: wrap; }
        .form-row .fg { flex: 1; min-width: 200px; }
        .fg { display: flex; flex-direction: column; gap: 4px; margin-bottom: 12px; }
        .fg label { font-size: 11px; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.3px; }
        .fg select, .fg textarea { height: 38px; border: 1px solid var(--border); border-radius: var(--radius-sm); padding: 0 12px; font-size: 13px; color: var(--text-body); background: #FFF; outline: none; transition: all var(--transition); width: 100%; }
        .fg select:focus, .fg textarea:focus { border-color: var(--blue-400); box-shadow: 0 0 0 3px rgba(33,150,243,0.12); }
        .fg textarea { height: 70px; padding: 10px 12px; resize: vertical; }
        .catatan-box { background: #FFF7E6; border: 1px solid #FDE68A; border-radius: var(--radius-md); padding: 14px; }
        .catatan-box label { color: #92400E; }
        .catatan-hint { font-size: 10px; color: #B45309; margin-top: 4px; }

        /* READ ONLY BADGE */
        .readonly-badge { background: rgba(255,153,31,0.15); color: #B45309; padding: 3px 10px; border-radius: 20px; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.3px; border: 1px solid rgba(255,153,31,0.3); }

        /* EMPTY STATE */
        .empty-state { text-align: center; padding: 50px 20px; }
        .empty-state i { font-size: 56px; color: var(--border); margin-bottom: 14px; display: block; }
        .empty-state h4 { font-size: 16px; font-weight: 700; color: var(--text-dark); margin-bottom: 4px; }
        .empty-state p { font-size: 13px; color: var(--text-muted); }

        /* FOOTER */
        .app-footer { height: var(--footer-h); background: #F7F8FA; border-top: 1px solid var(--border-light); display: flex; align-items: center; justify-content: space-between; padding: 0 20px; font-size: 10px; color: var(--text-light); flex-shrink: 0; }

        /* IMAGE PREVIEW MODAL */
        .preview-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.85); z-index: 600; align-items: center; justify-content: center; padding: 20px; }
        .preview-overlay.show { display: flex; }
        .preview-overlay img { max-width: 100%; max-height: 85vh; border-radius: 8px; }
        .preview-close { position: absolute; top: 20px; right: 20px; width: 36px; height: 36px; border-radius: 50%; background: rgba(255,255,255,0.2); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 20px; cursor: pointer; }
        .preview-close:hover { background: rgba(255,255,255,0.3); }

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
            .form-row { flex-direction: column; }
            .modal-box { max-width: 100%; margin: 10px; max-height: 95vh; }
            .header-actions .btn-outline span { display: none; }
            .detail-grid { grid-template-columns: 1fr; }
            .detail-item { border-right: none !important; }
            .file-grid { grid-template-columns: repeat(auto-fill, minmax(90px, 1fr)); }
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
                <div class="menu-item"><a href="data_siswa" class="menu-link"><i class="ph ph-student menu-icon"></i><span class="menu-text">Data Peserta </span></a></div>
                <?php if (in_array($levelUser, ['admin', 'panitia'])): ?>
                <div class="menu-item"><a href="formulir" class="menu-link"><i class="ph ph-pencil-simple menu-icon"></i><span class="menu-text">Input Formulir</span></a></div>
                <?php endif; ?>
                <div class="menu-item"><a href="verifikasi_data" class="menu-link active"><i class="ph ph-check-circle menu-icon"></i><span class="menu-text">Verifikasi Data</span></a></div>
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
                <div class="breadcrumb"><i class="ph ph-house"></i> E-SPMB <i class="ph ph-caret-right"></i> Data Peserta <i class="ph ph-caret-right"></i> <b>Verifikasi Data</b></div>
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
                <div>
                    <h2>Verifikasi Data</h2>
                    <p>Data Peserta &mdash; <span>Verifikasi kelengkapan data pendaftar PPDB</span></p>
                </div>
                <div class="header-actions">
                    <button class="btn-outline" onclick="window.location.href=window.location.pathname"><i class="ph ph-arrows-clockwise"></i> <span>Segarkan</span></button>
                    <?php if (!$bolehVerif): ?>
                    <span class="readonly-badge"><i class="ph ph-eye" style="font-size:12px"></i> Mode Lihat</span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- STATS -->
            <div class="stats-grid">
                <div class="stat-card" onclick="filterByStatus('')">
                    <div class="stat-icon" style="background:linear-gradient(135deg,#3b82f6,#2563eb);"><i class="ph ph-users"></i></div>
                    <div><div class="stat-label">Total</div><div class="stat-value"><?= $total ?></div></div>
                </div>
                <div class="stat-card" onclick="filterByStatus('Belum')">
                    <div class="stat-icon" style="background:linear-gradient(135deg,#f59e0b,#d97706);"><i class="ph ph-clock"></i></div>
                    <div><div class="stat-label">Belum Verif</div><div class="stat-value"><?= $belum ?></div></div>
                </div>
                <div class="stat-card" onclick="filterByStatus('Lulus')">
                    <div class="stat-icon" style="background:linear-gradient(135deg,#10b981,#059669);"><i class="ph ph-check-circle"></i></div>
                    <div><div class="stat-label">Lulus</div><div class="stat-value"><?= $lulus ?></div></div>
                </div>
                <div class="stat-card" onclick="filterByStatus('Ditolak')">
                    <div class="stat-icon" style="background:linear-gradient(135deg,#ef4444,#dc2626);"><i class="ph ph-x-circle"></i></div>
                    <div><div class="stat-label">Ditolak</div><div class="stat-value"><?= $ditolak ?></div></div>
                </div>
            </div>

            <!-- TABLE CARD -->
            <div class="card">
                <div class="card-header ch-blue" style="background:linear-gradient(135deg,#1565C0,#1E88E5);color:#FFF;">
                    <h3><i class="ph ph-clipboard-check" style="color:#FFD54F"></i> Verifikasi Data Peserta</h3>
                    <div style="display:flex;gap:8px;">
                        <button class="btn-outline" style="background:rgba(255,255,255,0.15);color:#fff;border-color:rgba(255,255,255,0.3);" onclick="window.print()"><i class="ph ph-printer"></i> <span>Cetak</span></button>
                        <?php if ($bolehVerif): ?>
                        <button class="btn-outline" style="background:rgba(255,255,255,0.15);color:#fff;border-color:rgba(255,255,255,0.3);" onclick="toggleBulkBar()"><i class="ph ph-checks"></i> <span>Verifikasi Massal</span></button>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="filter-bar">
                    <div class="search-box"><i class="ph ph-magnifying-glass"></i><input type="text" id="searchVerif" placeholder="Cari nama, NISN..." onkeyup="filterTable()"></div>
                    <select class="filter-select" id="filterStatus" onchange="filterTable()"><option value="">Semua Status</option><option value="Belum">Belum</option><option value="Lulus">Lulus</option><option value="Ditolak">Ditolak</option></select>
                    <select class="filter-select" id="filterLengkap" onchange="filterTable()"><option value="">Kelengkapan</option><option value="lengkap">Lengkap</option><option value="kurang">Kurang</option></select>
                    <select class="filter-select" id="filterGelombang" onchange="filterTable()"><option value="">Gelombang</option><?php foreach($dropGelombangArr as $g): ?><option value="<?= htmlspecialchars($g['nama_gelombang']) ?>"><?= htmlspecialchars($g['nama_gelombang']) ?></option><?php endforeach; ?></select>
                    <select class="filter-select" id="filterJurusan" onchange="filterTable()"><option value="">Jurusan</option><?php foreach($dropJurusanArr as $j): ?><option value="<?= htmlspecialchars($j['nama_jurusan']) ?>"><?= htmlspecialchars($j['nama_jurusan']) ?></option><?php endforeach; ?></select>
                    <span class="count-label" id="countVerif"></span>
                </div>

                <?php if ($bolehVerif): ?>
                <div class="bulk-bar" id="bulkBar">
                    <span class="bulk-count"><i class="ph ph-checks"></i> Dipilih: <span id="selectedCount">0</span></span>
                    <form method="POST" action="" id="bulkForm" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                        <div id="bulkIdsContainer"></div>
                        <button type="button" class="btn-success" style="padding:6px 14px;font-size:12px;" onclick="submitBulk('Lulus')"><i class="ph ph-check-circle"></i> Luluskan</button>
                        <button type="button" class="btn-danger" style="padding:6px 14px;font-size:12px;" onclick="submitBulk('Ditolak')"><i class="ph ph-x-circle"></i> Tolak</button>
                        <button type="button" style="padding:6px 14px;font-size:12px;background:rgba(255,255,255,0.15);color:#fff;border:1px solid rgba(255,255,255,0.3);border-radius:var(--radius-sm);font-weight:600;" onclick="batalBulk()"><i class="ph ph-x"></i> Batal</button>
                    </form>
                </div>
                <?php endif; ?>

                <div class="table-wrap">
                    <?php if($dataVerif->num_rows > 0): ?>
                    <table class="premium-table" id="tableVerif">
                        <thead><tr>
                            <?php if ($bolehVerif): ?><th style="width:40px"><input type="checkbox" class="custom-check" id="checkAll" onchange="toggleCheckAll()"></th><?php endif; ?>
                            <th style="width:40px">No</th>
                            <th>Nama Siswa</th>
                            <th>NISN</th>
                            <th>Gelombang</th>
                            <th>Jurusan</th>
                            <th>Kelengkapan</th>
                            <th>Status</th>
                            <th style="width:80px">Aksi</th>
                        </tr></thead>
                        <tbody>
                        <?php $no=1; while($r=$dataVerif->fetch_assoc()): 
                            $count = 0; $komponen = [];
                            if($r['ada_pend']) { $count++; $komponen[] = 'Pendidikan'; }
                            if($r['ada_ortu']) { $count++; $komponen[] = 'Orang Tua'; }
                            if($r['ada_berkas']) { $count++; $komponen[] = 'Berkas'; }
                            $isLengkap = ($count == 3);
                            $persen = round(($count/3)*100);
                            $stClass = 'pill-gray';
                            if($r['status_verifikasi']=='Lulus') $stClass = 'pill-green';
                            if($r['status_verifikasi']=='Ditolak') $stClass = 'pill-red';
                            $lkClass = $isLengkap ? 'pill-green' : 'pill-orange';
                            $lkText = $isLengkap ? 'Lengkap' : $count.'/3';
                            $barColor = $isLengkap ? '#10b981' : ($count >= 2 ? '#f59e0b' : '#ef4444');
                            $allKomponen = ['Pendidikan','Orang Tua','Berkas'];
                            $missingKomponen = array_diff($allKomponen, $komponen);
                            $missingStr = implode(', ', $missingKomponen);
                        ?>
                        <tr data-status="<?= htmlspecialchars($r['status_verifikasi']) ?>" data-lengkap="<?= $isLengkap?'lengkap':'kurang' ?>" data-gelombang="<?= htmlspecialchars($r['nama_gelombang']??'') ?>" data-jurusan="<?= htmlspecialchars($r['nama_jurusan']??'') ?>" data-search="<?= strtolower(htmlspecialchars($r['nama_lengkap'].' '.$r['nisn'])) ?>">
                            <?php if ($bolehVerif): ?><td><input type="checkbox" class="custom-check check-item" value="<?= $r['id_siswa'] ?>" onchange="updateBulkBar()"></td><?php endif; ?>
                            <td style="text-align:center;font-weight:600;color:var(--text-muted)"><?= $no++ ?></td>
                            <td>
                                <div style="font-weight:600;color:var(--text-dark)"><?= htmlspecialchars($r['nama_lengkap']) ?></div>
                                <?php if(!empty($r['catatan_verifikasi'])): ?>
                                <div style="font-size:10px;color:var(--warning);margin-top:2px"><i class="ph ph-chat-circle-text"></i> <?= htmlspecialchars(mb_strimwidth($r['catatan_verifikasi'],0,30,'...')) ?></div>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($r['nisn']) ?></td>
                            <td><?php if(!empty($r['nama_gelombang'])): ?><span class="pill pill-purple"><?= htmlspecialchars($r['nama_gelombang']) ?></span><?php else: ?>-<?php endif; ?></td>
                            <td><?php if(!empty($r['nama_jurusan'])): ?><span class="pill pill-orange"><?= htmlspecialchars($r['nama_jurusan']) ?></span><?php else: ?>-<?php endif; ?></td>
                            <td>
                                <div style="display:flex;align-items:center;gap:6px;">
                                    <div class="progress-mini"><div class="bar" style="width:<?= $persen ?>%;background:<?= $barColor ?>"></div></div>
                                    <span class="pill <?= $lkClass ?>"><?= $lkText ?></span>
                                </div>
                                <?php if(!$isLengkap): ?><div style="font-size:9.5px;color:var(--danger);margin-top:3px"><i class="ph ph-warning"></i> Kurang: <?= $missingStr ?></div><?php endif; ?>
                            </td>
                            <td><span class="pill <?= $stClass ?>"><?= $r['status_verifikasi'] ?></span></td>
                            <td><div class="act-btns">
                                <?php if ($bolehVerif): ?>
                                <button class="act-btn verif" onclick="bukaVerif(<?= $r['id_siswa'] ?>)" title="Verifikasi"><i class="ph ph-shield-check"></i></button>
                                <?php else: ?>
                                <button class="act-btn view" onclick="bukaVerif(<?= $r['id_siswa'] ?>)" title="Lihat"><i class="ph ph-eye"></i></button>
                                <?php endif; ?>
                            </div></td>
                        </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <div class="empty-state"><i class="ph ph-clipboard"></i><h4>Data Kosong</h4><p>Belum ada data verifikasi.</p></div>
                    <?php endif; ?>
                </div>

                <!-- MOBILE CARDS -->
                <div class="mobile-cards" id="mobileCards">
                    <?php 
                    $dataVerif->data_seek(0);
                    $no=1;
                    while($r=$dataVerif->fetch_assoc()): 
                        $count = 0;
                        if($r['ada_pend']) $count++;
                        if($r['ada_ortu']) $count++;
                        if($r['ada_berkas']) $count++;
                        $isLengkap = ($count == 3);
                        $stClass = 'pill-green'; 
                        if($r['status_verifikasi']!='Lulus') $stClass = ($r['status_verifikasi']=='Ditolak'?'pill-red':'pill-gray');
                        $lkClass = $isLengkap ? 'pill-green' : 'pill-orange';
                    ?>
                    <div class="vrf-card">
                        <div class="vrf-card-top">
                            <div class="vrf-card-icon"><i class="ph ph-student"></i></div>
                            <div class="vrf-card-info">
                                <div class="vrf-card-name"><?= htmlspecialchars($r['nama_lengkap']) ?></div>
                                <div class="vrf-card-meta"><?= htmlspecialchars($r['nisn']) ?></div>
                            </div>
                        </div>
                        <div class="vrf-card-pills">
                            <span class="pill <?= $stClass ?>"><?= $r['status_verifikasi'] ?></span>
                            <span class="pill <?= $lkClass ?>"><?= $isLengkap?'Lengkap':$count.'/3' ?></span>
                            <?php if(!empty($r['nama_gelombang'])): ?><span class="pill pill-purple"><?= htmlspecialchars($r['nama_gelombang']) ?></span><?php endif; ?>
                        </div>
                        <div class="vrf-card-actions">
                            <?php if ($bolehVerif): ?>
                            <button onclick="bukaVerif(<?= $r['id_siswa'] ?>)" style="color:var(--blue-700)"><i class="ph ph-shield-check"></i> Verifikasi</button>
                            <?php else: ?>
                            <button onclick="bukaVerif(<?= $r['id_siswa'] ?>)" style="color:var(--success)"><i class="ph ph-eye"></i> Lihat</button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </section>

        <footer class="app-footer">
            <div class="footer-left"><span>Hak Cipta &copy; <?= date('Y') ?> Panitia PPDB</span></div>
            <div class="footer-right"><span style="color:var(--success);font-weight:600;display:flex;align-items:center;gap:4px"><i class="ph-fill ph-shield-check" style="font-size:12px"></i> Terlindungi</span><span style="font-weight:600;color:var(--text-muted);margin-left:12px">E-SPMB v2.0</span></div>
        </footer>
    </div>
</div>

<!-- MODAL VERIFIKASI -->
<div class="modal-overlay" id="modalVerif">
    <div class="modal-box">
        <div class="modal-header">
            <h3><i class="ph ph-shield-check"></i> <span id="modalTitle"><?= $bolehVerif ? 'Verifikasi Data Calon Siswa' : 'Detail Data Calon Siswa' ?></span></h3>
            <div style="display:flex;align-items:center;gap:8px;">
                <span class="pill pill-gray" id="v_header_badge">Belum</span>
                <button class="modal-close-btn" onclick="closeModal('modalVerif')"><i class="ph ph-x"></i></button>
            </div>
        </div>
        <?php if ($bolehVerif): ?><form method="POST" action=""><?php endif; ?>
        <div class="detail-tabs">
            <!-- PERBAIKAN: Menambahkan type="button" pada semua tombol tab agar tidak submit form -->
            <button type="button" class="dt-btn active" onclick="switchDetailTab('dtPribadi',this)"><i class="ph ph-user"></i> Pribadi</button>
            <button type="button" class="dt-btn" onclick="switchDetailTab('dtPend',this)"><i class="ph ph-graduation-cap"></i> Pendidikan</button>
            <button type="button" class="dt-btn" onclick="switchDetailTab('dtOrtu',this)"><i class="ph ph-users-three"></i> Orang Tua</button>
            <button type="button" class="dt-btn" onclick="switchDetailTab('dtBerkas',this)"><i class="ph ph-files"></i> Berkas</button>
        </div>
        <div class="modal-body">
            <?php if ($bolehVerif): ?><input type="hidden" name="id_siswa" id="v_id"><?php endif; ?>

            <!-- TAB PRIBADI -->
            <div class="dt-content active" id="dtPribadi">
                <div class="detail-section">
                    <div class="detail-section-title"><i class="ph ph-user"></i> Data Pribadi</div>
                    <div class="detail-grid">
                        <div class="detail-item"><div class="detail-label">Nama Lengkap</div><div class="detail-value" id="v_nama">-</div></div>
                        <div class="detail-item"><div class="detail-label">NISN</div><div class="detail-value" id="v_nisn">-</div></div>
                        <div class="detail-item"><div class="detail-label">Jenis Kelamin</div><div class="detail-value" id="v_jk">-</div></div>
                        <div class="detail-item"><div class="detail-label">TTL</div><div class="detail-value" id="v_ttl">-</div></div>
                        <div class="detail-item"><div class="detail-label">Panggilan</div><div class="detail-value" id="v_panggilan">-</div></div>
                        <div class="detail-item"><div class="detail-label">Gol. Darah</div><div class="detail-value" id="v_goldar">-</div></div>
                        <div class="detail-item"><div class="detail-label">Gelombang</div><div class="detail-value" id="v_gelombang">-</div></div>
                        <div class="detail-item"><div class="detail-label">Jurusan</div><div class="detail-value" id="v_jurusan">-</div></div>
                        <div class="detail-item"><div class="detail-label">Jml Saudara</div><div class="detail-value" id="v_saudara">-</div></div>
                        <div class="detail-item"><div class="detail-label">Anak Ke-</div><div class="detail-value" id="v_anak_ke">-</div></div>
                        <div class="detail-item detail-full"><div class="detail-label">Alamat</div><div class="detail-value" id="v_alamat">-</div></div>
                    </div>
                </div>
            </div>

            <!-- TAB PENDIDIKAN -->
            <div class="dt-content" id="dtPend">
                <div id="pend-data">
                    <div class="detail-section">
                        <div class="detail-section-title"><i class="ph ph-graduation-cap"></i> Pendidikan</div>
                        <div class="detail-grid">
                            <div class="detail-item"><div class="detail-label">Asal Sekolah</div><div class="detail-value" id="v_asal_sekolah">-</div></div>
                            <div class="detail-item"><div class="detail-label">Nama Sekolah</div><div class="detail-value" id="v_nama_sekolah">-</div></div>
                            <div class="detail-item"><div class="detail-label">No Ijazah</div><div class="detail-value" id="v_no_ijazah">-</div></div>
                            <div class="detail-item detail-full"><div class="detail-label">Alamat Sekolah</div><div class="detail-value" id="v_alamat_sekolah">-</div></div>
                        </div>
                    </div>
                </div>
                <div id="no-pend" style="display:none;text-align:center;padding:30px;"><i class="ph ph-warning-circle" style="font-size:40px;color:var(--warning);display:block;margin-bottom:8px"></i><p style="color:var(--text-muted);font-size:13px">Data Pendidikan belum diisi</p></div>
            </div>

            <!-- TAB ORTU -->
            <div class="dt-content" id="dtOrtu">
                <div id="ortu-content">
                    <div class="detail-section">
                        <div class="detail-section-title"><i class="ph ph-user"></i> Data Ayah</div>
                        <div class="detail-grid">
                            <div class="detail-item"><div class="detail-label">Nama</div><div class="detail-value" id="v_nama_ayah">-</div></div>
                            <div class="detail-item"><div class="detail-label">NIK</div><div class="detail-value" id="v_nik_ayah">-</div></div>
                            <div class="detail-item"><div class="detail-label">Pekerjaan</div><div class="detail-value" id="v_kerja_ayah">-</div></div>
                            <div class="detail-item"><div class="detail-label">Pendidikan</div><div class="detail-value" id="v_pend_ayah">-</div></div>
                            <div class="detail-item"><div class="detail-label">Status</div><div class="detail-value" id="v_status_ayah">-</div></div>
                        </div>
                    </div>
                    <div class="detail-section">
                        <div class="detail-section-title"><i class="ph ph-user"></i> Data Ibu</div>
                        <div class="detail-grid">
                            <div class="detail-item"><div class="detail-label">Nama</div><div class="detail-value" id="v_nama_ibu">-</div></div>
                            <div class="detail-item"><div class="detail-label">NIK</div><div class="detail-value" id="v_nik_ibu">-</div></div>
                            <div class="detail-item"><div class="detail-label">Pekerjaan</div><div class="detail-value" id="v_kerja_ibu">-</div></div>
                            <div class="detail-item"><div class="detail-label">Pendidikan</div><div class="detail-value" id="v_pend_ibu">-</div></div>
                            <div class="detail-item"><div class="detail-label">Status</div><div class="detail-value" id="v_status_ibu">-</div></div>
                        </div>
                    </div>
                    <div class="detail-section">
                        <div class="detail-section-title"><i class="ph ph-house"></i> Wali & Kontak</div>
                        <div class="detail-grid">
                            <div class="detail-item"><div class="detail-label">Wali</div><div class="detail-value" id="v_wali">-</div></div>
                            <div class="detail-item"><div class="detail-label">Alamat Wali</div><div class="detail-value" id="v_alamat_wali">-</div></div>
                            <div class="detail-item"><div class="detail-label">Alamat Ortu</div><div class="detail-value" id="v_alamat_ortu">-</div></div>
                            <div class="detail-item"><div class="detail-label">No HP/WA</div><div class="detail-value" id="v_no_hp">-</div></div>
                        </div>
                    </div>
                </div>
                <div id="no-ortu" style="display:none;text-align:center;padding:30px;"><i class="ph ph-warning-circle" style="font-size:40px;color:var(--warning);display:block;margin-bottom:8px"></i><p style="color:var(--text-muted);font-size:13px">Data Orang Tua belum diisi</p></div>
            </div>

            <!-- TAB BERKAS -->
            <div class="dt-content" id="dtBerkas">
                <div id="berkas-content">
                    <div class="detail-section">
                        <div class="detail-section-title"><i class="ph ph-files"></i> Dokumen</div>
                        <div class="file-grid" id="files-grid"></div>
                    </div>
                </div>
                <div id="no-berkas" style="display:none;text-align:center;padding:30px;"><i class="ph ph-cloud-upload" style="font-size:40px;color:var(--warning);display:block;margin-bottom:8px"></i><p style="color:var(--text-muted);font-size:13px">Belum ada berkas</p></div>
            </div>

            <?php if ($bolehVerif): ?>
            <div class="verif-form-section">
                <h4><i class="ph ph-shield-check"></i> Status Verifikasi</h4>
                <div class="form-row">
                    <div class="fg"><label>Status Akhir</label><select name="status_verifikasi" id="v_status" onchange="toggleCatatan()"><option value="Belum">Belum Diverifikasi</option><option value="Lulus">Lulus Verifikasi</option><option value="Ditolak">Ditolak</option></select></div>
                    <div class="fg" id="catatan-box" style="display:none;flex:2;">
                        <div class="catatan-box">
                            <label><i class="ph ph-chat-circle-text"></i> Catatan</label>
                            <textarea name="catatan_verifikasi" id="v_catatan" placeholder="Alasan penolakan / perbaikan..."></textarea>
                            <div class="catatan-hint"><i class="ph ph-info"></i> Wajib diisi jika Ditolak.</div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-outline" onclick="closeModal('modalVerif')">Tutup</button>
            <?php if ($bolehVerif): ?>
            <button type="submit" name="simpan_verifikasi" class="btn-primary"><i class="ph ph-floppy-disk"></i> Simpan</button>
            <?php endif; ?>
        </div>
        <?php if ($bolehVerif): ?></form><?php endif; ?>
    </div>
</div>

<!-- IMAGE PREVIEW -->
<div class="preview-overlay" id="previewOverlay" onclick="closePreview()">
    <button class="preview-close"><i class="ph ph-x"></i></button>
    <img id="previewImg" src="" alt="Preview">
</div>

<script>
var bolehVerif = <?= $bolehVerif ? 'true' : 'false' ?>;

// SIDEBAR & UI
function toggleSidebar(){document.getElementById('sidebar').classList.toggle('open');document.getElementById('sidebarOverlay').classList.toggle('show')}
function toggleFullscreen(){if(!document.fullscreenElement)document.documentElement.requestFullscreen().catch(function(){});else document.exitFullscreen()}
function openModal(id){document.getElementById(id).classList.add('show');document.body.style.overflow='hidden'}
function closeModal(id){document.getElementById(id).classList.remove('show');document.body.style.overflow=''}
document.querySelectorAll('.modal-overlay').forEach(function(ov){ov.addEventListener('click',function(e){if(e.target===ov){ov.classList.remove('show');document.body.style.overflow=''}})});

// DETAIL TABS
function switchDetailTab(tabId,btn){
    document.querySelectorAll('.dt-content').forEach(function(el){el.classList.remove('active')});
    document.getElementById(tabId).classList.add('active');
    document.querySelectorAll('.dt-btn').forEach(function(el){el.classList.remove('active')});
    btn.classList.add('active');
}

// FILTER
function filterTable(){
    var search=document.getElementById('searchVerif').value.toLowerCase();
    var status=document.getElementById('filterStatus').value;
    var lengkap=document.getElementById('filterLengkap').value;
    var gelombang=document.getElementById('filterGelombang').value;
    var jurusan=document.getElementById('filterJurusan').value;
    var rows=document.querySelectorAll('#tableVerif tbody tr');
    var visible=0,total=0;
    rows.forEach(function(row){
        total++;
        var rSearch=row.getAttribute('data-search')||'';
        var rStatus=row.getAttribute('data-status')||'';
        var rLengkap=row.getAttribute('data-lengkap')||'';
        var rGelombang=row.getAttribute('data-gelombang')||'';
        var rJurusan=row.getAttribute('data-jurusan')||'';
        var show=true;
        if(search&&rSearch.indexOf(search)===-1)show=false;
        if(status&&rStatus!==status)show=false;
        if(lengkap&&rLengkap!==lengkap)show=false;
        if(gelombang&&rGelombang!==gelombang)show=false;
        if(jurusan&&rJurusan!==jurusan)show=false;
        row.style.display=show?'':'none';
        if(show)visible++;
    });
    document.getElementById('countVerif').textContent=visible+'/'+total;
}
function filterByStatus(s){document.getElementById('filterStatus').value=s;filterTable()}
document.addEventListener('DOMContentLoaded',function(){filterTable()});

// BULK
<?php if ($bolehVerif): ?>
function toggleCheckAll(){
    var checked=document.getElementById('checkAll').checked;
    document.querySelectorAll('.check-item').forEach(function(cb){if(cb.closest('tr').style.display!=='none')cb.checked=checked});
    updateBulkBar();
}
function updateBulkBar(){
    var checked=document.querySelectorAll('.check-item:checked');
    document.getElementById('selectedCount').textContent=checked.length;
    document.getElementById('bulkBar').classList.toggle('show',checked.length>0);
}
function toggleBulkBar(){document.getElementById('bulkBar').classList.toggle('show')}
function batalBulk(){
    document.querySelectorAll('.check-item').forEach(function(cb){cb.checked=false});
    document.getElementById('checkAll').checked=false;
    document.getElementById('bulkBar').classList.remove('show');
}
function submitBulk(status){
    var checked=document.querySelectorAll('.check-item:checked');
    if(checked.length===0)return Swal.fire('Perhatian','Pilih siswa terlebih dahulu!','warning');
    var statusText=status==='Lulus'?'Lulus Verifikasi':'Ditolak';
    Swal.fire({
        title:'Verifikasi Massal?',
        html:'Set <strong>'+checked.length+' siswa</strong> menjadi <strong>'+statusText+'</strong>?',
        icon:'question',showCancelButton:true,
        confirmButtonColor:status==='Lulus'?'#10b981':'#ef4444',
        cancelButtonColor:'#64748b',
        confirmButtonText:'Ya, Verifikasi',cancelButtonText:'Batal',reverseButtons:true
    }).then(function(result){
        if(result.isConfirmed){
            var form=document.getElementById('bulkForm');
            form.innerHTML='<input type="hidden" name="bulk_verifikasi" value="1"><input type="hidden" name="bulk_status" value="'+status+'">';
            checked.forEach(function(cb){form.innerHTML+='<input type="hidden" name="selected_ids[]" value="'+cb.value+'">'});
            form.submit();
        }
    });
}
<?php endif; ?>

// CATATAN TOGGLE
function toggleCatatan(){
    var val=document.getElementById('v_status').value;
    var box=document.getElementById('catatan-box');
    if(box)box.style.display=(val==='Ditolak')?'block':'none';
}

// HELPER
function formatDate(dateStr){
    if(!dateStr||dateStr==='0000-00-00')return'-';
    var d=new Date(dateStr);
    return d.toLocaleDateString('id-ID',{day:'2-digit',month:'long',year:'numeric'});
}

// BUKA VERIFIKASI
function bukaVerif(id){
    fetch('verifikasi_data.php?get_detail='+id).then(function(r){return r.json()}).then(function(d){
        if(!d.pribadi)return;
        var p=d.pribadi;
        if(bolehVerif)document.getElementById('v_id').value=p.id_siswa;

        var hdrBadge=document.getElementById('v_header_badge');
        hdrBadge.textContent=p.status_verifikasi||'Belum';
        hdrBadge.className='pill '+(p.status_verifikasi==='Lulus'?'pill-green':p.status_verifikasi==='Ditolak'?'pill-red':'pill-gray');

        document.getElementById('v_nama').textContent=p.nama_lengkap||'-';
        document.getElementById('v_nisn').textContent=p.nisn||'-';
        document.getElementById('v_jk').textContent=p.jenis_kelamin||'-';
        document.getElementById('v_ttl').textContent=(p.tempat_lahir&&p.tanggal_lahir)?p.tempat_lahir+', '+formatDate(p.tanggal_lahir):'-';
        document.getElementById('v_panggilan').textContent=p.nama_panggilan||'-';
        document.getElementById('v_goldar').textContent=p.golongan_darah||'-';
        document.getElementById('v_gelombang').textContent=p.nama_gelombang||'-';
        document.getElementById('v_jurusan').textContent=p.nama_jurusan||'-';
        document.getElementById('v_saudara').textContent=p.jumlah_saudara||'-';
        document.getElementById('v_anak_ke').textContent=p.anak_ke||'-';
        document.getElementById('v_alamat').textContent=[p.alamat,p.desa,p.kecamatan,p.kabupaten,p.provinsi].filter(Boolean).join(', ')||'-';

        if(bolehVerif){
            document.getElementById('v_status').value=p.status_verifikasi||'Belum';
            document.getElementById('v_catatan').value=p.catatan_verifikasi||'';
            toggleCatatan();
        }

        var pd=d.pendidikan;
        if(pd){
            document.getElementById('no-pend').style.display='none';
            document.getElementById('pend-data').style.display='';
            document.getElementById('v_asal_sekolah').textContent=pd.asal_sekolah||'-';
            document.getElementById('v_nama_sekolah').textContent=pd.nama_sekolah||'-';
            document.getElementById('v_no_ijazah').textContent=pd.no_ijazah_skhu||'-';
            document.getElementById('v_alamat_sekolah').textContent=pd.alamat_sekolah||'-';
        }else{
            document.getElementById('no-pend').style.display='block';
            document.getElementById('pend-data').style.display='none';
        }

        var o=d.ortu;
        if(o){
            document.getElementById('no-ortu').style.display='none';
            document.getElementById('ortu-content').querySelectorAll('.detail-section').forEach(function(s){s.style.display=''});
            document.getElementById('v_nama_ayah').textContent=o.nama_ayah||'-';
            document.getElementById('v_nik_ayah').textContent=o.nik_ayah||'-';
            document.getElementById('v_kerja_ayah').textContent=o.pekerjaan_ayah||'-';
            document.getElementById('v_pend_ayah').textContent=o.pendidikan_ayah||'-';
            document.getElementById('v_status_ayah').textContent=o.status_ayah||'-';
            document.getElementById('v_nama_ibu').textContent=o.nama_ibu||'-';
            document.getElementById('v_nik_ibu').textContent=o.nik_ibu||'-';
            document.getElementById('v_kerja_ibu').textContent=o.pekerjaan_ibu||'-';
            document.getElementById('v_pend_ibu').textContent=o.pendidikan_ibu||'-';
            document.getElementById('v_status_ibu').textContent=o.status_ibu||'-';
            document.getElementById('v_wali').textContent=o.nama_wali||'-';
            document.getElementById('v_alamat_wali').textContent=o.alamat_wali||'-';
            document.getElementById('v_alamat_ortu').textContent=o.alamat_ortu||'-';
            document.getElementById('v_no_hp').textContent=o.nomor_hp||'-';
        }else{
            document.getElementById('no-ortu').style.display='block';
            document.getElementById('ortu-content').querySelectorAll('.detail-section').forEach(function(s){s.style.display='none'});
        }

        var b=d.berkas;
        var berkasFields=[
            {key:'scan_pas_foto',label:'Foto',folder:'scan_pas_foto'},
            {key:'scan_kk',label:'KK',folder:'scan_kk'},
            {key:'scan_ijazah',label:'Ijazah',folder:'scan_ijazah'},
            {key:'scan_skhu',label:'SKHU',folder:'scan_skhu'},
            {key:'scan_kip',label:'KIP',folder:'scan_kip'},
            {key:'scan_ktp_ayah',label:'KTP Ayah',folder:'scan_ktp_ayah'},
            {key:'scan_ktp_ibu',label:'KTP Ibu',folder:'scan_ktp_ibu'},
            {key:'scan_pkh',label:'PKH',folder:'scan_pkh'}
        ];
        if(b){
            document.getElementById('no-berkas').style.display='none';
            var html='';
            berkasFields.forEach(function(f){
                var file=b[f.key];
                if(file){
                    var ext=file.split('.').pop().toLowerCase();
                    var isImage=['jpg','jpeg','png','gif'].includes(ext);
                    var path='uploads/'+f.folder+'/'+file;
                    if(isImage){
                        html+='<div class="file-card"><a href="'+path+'" target="_blank" onclick="previewImage(\''+path+'\',\''+f.label+'\');return false;"><img src="'+path+'" alt="'+f.label+'" loading="lazy"></a><div class="file-name"><a href="'+path+'" target="_blank">'+f.label+'</a></div></div>';
                    }else{
                        html+='<div class="file-card"><a href="'+path+'" target="_blank"><div class="file-icon-box"><i class="ph ph-file-pdf"></i></div></a><div class="file-name"><a href="'+path+'" target="_blank">'+f.label+'</a></div></div>';
                    }
                }else{
                    html+='<div class="file-card"><div class="file-missing-box"><i class="ph ph-cloud-slash"></i></div><div class="file-name missing">'+f.label+' (Kosong)</div></div>';
                }
            });
            document.getElementById('files-grid').innerHTML=html;
        }else{
            document.getElementById('no-berkas').style.display='block';
            document.getElementById('files-grid').innerHTML='';
        }

        // Reset to first tab
        document.querySelectorAll('.dt-content').forEach(function(el){el.classList.remove('active')});
        document.getElementById('dtPribadi').classList.add('active');
        document.querySelectorAll('.dt-btn').forEach(function(el){el.classList.remove('active')});
        document.querySelector('.dt-btn').classList.add('active');

        openModal('modalVerif');
    });
}

// IMAGE PREVIEW
function previewImage(path,title){
    document.getElementById('previewImg').src=path;
    document.getElementById('previewOverlay').classList.add('show');
}
function closePreview(){document.getElementById('previewOverlay').classList.remove('show')}

// KEYBOARD
document.addEventListener('keydown',function(e){
    if(e.key==='Escape'){
        document.querySelectorAll('.modal-overlay.show').forEach(function(m){m.classList.remove('show')});
        document.getElementById('previewOverlay').classList.remove('show');
        document.body.style.overflow='';
        document.getElementById('sidebar').classList.remove('open');
        document.getElementById('sidebarOverlay').classList.remove('show');
    }
});

// ALERTS
<?php if(isset($alert)):?>
<?php if($alert==='success'):?>Swal.fire({title:'Berhasil!',text:'Status verifikasi diperbarui.',icon:'success',confirmButtonColor:'#1565C0',timer:3000,timerProgressBar:true});
<?php elseif($alert==='bulk_success'):?>Swal.fire({title:'Berhasil!',text:'<?= isset($bulkCount)?$bulkCount:0 ?> data diperbarui.',icon:'success',confirmButtonColor:'#1565C0',timer:3000,timerProgressBar:true});
<?php elseif($alert==='bulk_empty'):?>Swal.fire({title:'Gagal!',text:'Tidak ada siswa dipilih.',icon:'warning',confirmButtonColor:'#f59e0b'});
<?php elseif(strpos($alert,'error')!==false):?>Swal.fire({title:'Gagal!',text:'Terjadi kesalahan.',icon:'error',confirmButtonColor:'#dc2626'});
<?php endif;?>
<?php endif;?>

// AKSES DITOLAK
var urlParams=new URLSearchParams(window.location.search);
if(urlParams.has('akses')&&urlParams.get('akses')==='ditolak'){
    Swal.fire({icon:'error',title:'Akses Ditolak!',text:'Anda tidak memiliki hak akses.',confirmButtonColor:'#1565C0',confirmButtonText:'Mengerti'});
    window.history.replaceState({},document.title,window.location.pathname);
}
</script>
</body>
</html>