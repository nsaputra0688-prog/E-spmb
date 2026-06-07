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
 $pass  = "";
 $db    = "e_spmb";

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
// === PROSES TAMBAH DATA ===
// ==========================================
if (isset($_POST['tambah_data'])) {
    $kode_jurusan = $koneksi->real_escape_string($_POST['kode_jurusan']);
    $nama_jurusan = $koneksi->real_escape_string($_POST['nama_jurusan']);
    $kuota        = (int)$_POST['kuota'];
    $deskripsi    = $koneksi->real_escape_string($_POST['deskripsi']);
    $status       = $koneksi->real_escape_string($_POST['status']);

    $query = "INSERT INTO data_jurusan (kode_jurusan, nama_jurusan, kuota, deskripsi, status) 
              VALUES ('$kode_jurusan', '$nama_jurusan', $kuota, '$deskripsi', '$status')";
    
    if ($koneksi->query($query)) {
        $alert = "tambah_success";
    } else {
        $alert = "tambah_error";
    }
}

// ==========================================
// === PROSES EDIT DATA ===
// ==========================================
if (isset($_POST['edit_data'])) {
    $id_jurusan   = (int)$_POST['id_jurusan'];
    $kode_jurusan = $koneksi->real_escape_string($_POST['kode_jurusan']);
    $nama_jurusan = $koneksi->real_escape_string($_POST['nama_jurusan']);
    $kuota        = (int)$_POST['kuota'];
    $deskripsi    = $koneksi->real_escape_string($_POST['deskripsi']);
    $status       = $koneksi->real_escape_string($_POST['status']);

    $query = "UPDATE data_jurusan SET 
                kode_jurusan='$kode_jurusan', nama_jurusan='$nama_jurusan', kuota=$kuota, 
                deskripsi='$deskripsi', status='$status' 
              WHERE id_jurusan=$id_jurusan";
    
    if ($koneksi->query($query)) {
        $alert = "edit_success";
    } else {
        $alert = "edit_error";
    }
}

// ==========================================
// === PROSES HAPUS DATA ===
// ==========================================
if (isset($_GET['hapus'])) {
    $id_jurusan = (int)$_GET['hapus'];
    $koneksi->query("DELETE FROM data_jurusan WHERE id_jurusan=$id_jurusan");
    $alert = "hapus_success";
}

// ==========================================
// === ENDPOINT AJAX ===
// ==========================================
if (isset($_GET['get_data'])) {
    header('Content-Type: application/json');
    $id = (int)$_GET['get_data'];
    $q = $koneksi->query("SELECT * FROM data_jurusan WHERE id_jurusan=$id");
    if ($q->num_rows > 0) {
        echo json_encode($q->fetch_assoc());
    } else {
        echo json_encode(['error' => 'Data tidak ditemukan']);
    }
    exit;
}

// ==========================================
// === AMBIL SEMUA DATA UNTUK TABEL ===
// ==========================================
 $dataJurusan = $koneksi->query("SELECT * FROM data_jurusan ORDER BY id_jurusan DESC");
 $totalData   = $dataJurusan->num_rows;

// ==========================================
// === AMBIL NAMA SEKOLAH & LOGO UNTUK SIDEBAR ===
// ==========================================
 $sekolahPertama = $koneksi->query("SELECT * FROM data_sekolah ORDER BY id_sekolah ASC LIMIT 1");
if ($sekolahPertama->num_rows > 0) {
    $sp = $sekolahPertama->fetch_assoc();
    $namaSekolah      = $sp['nama_sekolah'];
    $npsnSekolah      = $sp['npsn'];
    $akreditasiSekolah = $sp['status_akreditasi'];
    $logoPath = !empty($sp['logo_sekolah']) && file_exists('logo_sekolah/' . $sp['logo_sekolah']) 
                ? 'logo_sekolah/' . htmlspecialchars($sp['logo_sekolah']) 
                : '';
} else {
    $namaSekolah      = "Belum Ada Data";
    $npsnSekolah      = "-";
    $akreditasiSekolah = "-";
    $logoPath         = "";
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
    <title>Data Jurusan - E-SPMB</title>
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
            --blue-100: #BBDEFB; --blue-50: #E3F2FD;
            --bg-main: #EDF1F7; --card-bg: #FFFFFF;
            --text-dark: #172B4D; --text-body: #253858; --text-muted: #6B778C; --text-light: #8993A4;
            --border: #DFE1E6; --border-light: #EBECF0;
            --success: #00875A; --success-bg: #E3FCEF; --danger: #DE350B; --danger-bg: #FFEBE6;
            --warning: #FF991F; --warning-bg: #FFF7E6; --info: #0065FF; --info-bg: #DEEBFF;
            --radius-sm: 6px; --radius-md: 10px; --radius-lg: 14px;
            --shadow-sm: 0 1px 3px rgba(23,43,77,0.06); --shadow-md: 0 4px 14px rgba(23,43,77,0.08); --shadow-lg: 0 8px 28px rgba(23,43,77,0.12);
            --transition: 0.2s ease;
        }
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif; background: var(--bg-main); color: var(--text-body); display: flex; height: 100vh; height: 100dvh; overflow: hidden; -webkit-font-smoothing: antialiased; }
        a { text-decoration: none; color: inherit; }
        button { font-family: inherit; cursor: pointer; border: none; background: none; }
        input, select, textarea { font-family: inherit; }
        .sidebar-overlay { display: none; position: fixed; inset: 0; background: rgba(6,16,31,0.55); backdrop-filter: blur(2px); z-index: 90; opacity: 0; transition: opacity 0.3s ease; }
        .sidebar-overlay.show { display: block; opacity: 1; }

        /* ===== SIDEBAR ===== */
        .sidebar { width: var(--sidebar-w); height: 100vh; height: 100dvh; background: #F8FAFD; display: flex; flex-direction: column; border-right: 1px solid var(--border-light); transition: transform 0.3s cubic-bezier(0.4,0,0.2,1); z-index: 100; flex-shrink: 0; }
        .sidebar-header { padding: 18px 16px 14px; border-bottom: 1px solid rgba(255,255,255,0.15); background: linear-gradient(135deg, #0B3D91 0%, #1565C0 60%, #1976D2 100%); flex-shrink: 0; }
        .sidebar-brand { display: flex; align-items: center; gap: 11px; }
        .logo-icon { width: 40px; height: 40px; background: linear-gradient(135deg, #FFD54F, #FFB300); border-radius: 10px; display: flex; align-items: center; justify-content: center; color: #0D47A1; font-weight: 800; font-size: 14px; box-shadow: 0 3px 12px rgba(255,179,0,0.35); flex-shrink: 0; overflow: hidden; }
        .sidebar-logo-img { height: 60px; width: auto; max-width: 110px; object-fit: contain; flex-shrink: 0; background: transparent; border-radius: 0; box-shadow: none; }
        .logo-text h1 { font-size: 16px; font-weight: 800; color: #FFF; letter-spacing: 0.5px; line-height: 1.2; }
        .logo-text .logo-sub { font-size: 9.5px; color: #90CAF9; font-weight: 500; letter-spacing: 0.3px; display: flex; align-items: center; gap: 6px; margin-top: 2px; }
        .logo-version { font-size: 7.5px; font-weight: 700; background: rgba(255,213,79,0.3); color: #FFD54F; padding: 1px 6px; border-radius: 3px; letter-spacing: 0.5px; }
        .sidebar-menu { flex: 1; overflow-y: auto; padding: 12px 10px; }
        .sidebar-menu::-webkit-scrollbar { width: 4px; }
        .sidebar-menu::-webkit-scrollbar-thumb { background: #D0D5DD; border-radius: 4px; }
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

        /* ===== MAIN WRAPPER ===== */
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

        /* ===== CONTENT ===== */
        .dashboard-content { flex: 1; overflow-y: auto; padding: 20px; padding-bottom: calc(20px + var(--footer-h)); }
        .dashboard-content::-webkit-scrollbar { width: 5px; }
        .dashboard-content::-webkit-scrollbar-thumb { background: #C1C7D0; border-radius: 5px; }
        .page-header { margin-bottom: 20px; display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px; }
        .page-header h2 { font-size: 20px; font-weight: 800; color: var(--text-dark); line-height: 1.2; }
        .page-header p { font-size: 12.5px; color: var(--text-muted); margin-top: 3px; }
        .page-header p span { color: var(--blue-700); font-weight: 600; }
        .header-actions { display: flex; gap: 8px; flex-wrap: wrap; }
        .btn-primary { background: linear-gradient(135deg, #1565C0, #1976D2); color: #FFF; padding: 8px 16px; border-radius: var(--radius-sm); font-weight: 600; font-size: 12.5px; display: inline-flex; align-items: center; gap: 6px; transition: all var(--transition); box-shadow: 0 2px 8px rgba(21,101,192,0.25); }
        .btn-primary:hover { background: linear-gradient(135deg, #0D47A1, #1565C0); transform: translateY(-1px); }
        .btn-outline { background: var(--card-bg); color: var(--text-dark); padding: 8px 16px; border-radius: var(--radius-sm); font-weight: 600; font-size: 12.5px; display: inline-flex; align-items: center; gap: 6px; border: 1px solid var(--border); transition: all var(--transition); }
        .btn-outline:hover { border-color: var(--blue-700); color: var(--blue-700); background: var(--blue-50); }
        .btn-danger { background: linear-gradient(135deg, #C62828, #E53935); color: #FFF; padding: 8px 16px; border-radius: var(--radius-sm); font-weight: 600; font-size: 12.5px; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 2px 8px rgba(198,40,40,0.25); }
        .btn-danger:hover { transform: translateY(-1px); }

        /* ===== CARDS & TABLE ===== */
        .card { border-radius: var(--radius-md); overflow: hidden; border: 1px solid var(--border-light); background: var(--card-bg); margin-bottom: 20px; }
        .card-header { padding: 14px 16px; display: flex; justify-content: space-between; align-items: center; }
        .card-header h3 { font-size: 13px; font-weight: 700; display: flex; align-items: center; gap: 7px; }
        .card-header h3 i { font-size: 15px; }
        .card.ch-blue .card-header { background: linear-gradient(135deg, #1565C0, #1E88E5); color: #FFF; }
        .card.ch-blue .card-header h3 i { color: #FFD54F; }
        .table-wrap { overflow-x: auto; -webkit-overflow-scrolling: touch; }
        .premium-table { width: 100%; border-collapse: collapse; min-width: 700px; }
        .premium-table th { text-align: left; font-size: 10px; color: var(--text-muted); font-weight: 700; text-transform: uppercase; letter-spacing: 0.4px; padding: 8px 10px; background: #F7F8FA; border-bottom: 2px solid var(--border-light); }
        .premium-table td { padding: 10px; font-size: 12.5px; color: var(--text-body); border-bottom: 1px solid var(--border-light); vertical-align: middle; }
        .premium-table tr:last-child td { border-bottom: none; }
        .premium-table tr:hover td { background: #FAFBFC; }
        .td-bold { font-weight: 600; color: var(--text-dark); }

        /* ===== PILLS & BUTTONS ===== */
        .pill { padding: 2px 9px; border-radius: 20px; font-size: 10.5px; font-weight: 600; display: inline-flex; align-items: center; gap: 4px; white-space: nowrap; }
        .pill-green { background: var(--success-bg); color: #006644; }
        .pill-gold { background: var(--warning-bg); color: #975600; }
        .pill-blue { background: var(--info-bg); color: #0747A6; }
        .pill-red { background: var(--danger-bg); color: #BF2600; }
        .act-btns { display: flex; gap: 4px; align-items: center; }
        .act-btn { width: 30px; height: 30px; border-radius: var(--radius-sm); display: flex; align-items: center; justify-content: center; font-size: 15px; transition: all var(--transition); border: 1px solid var(--border-light); background: var(--card-bg); color: var(--text-muted); cursor: pointer; }
        .act-btn:hover { transform: scale(1.08); }
        .act-btn.edit:hover { background: #FFF7E6; color: #B45309; border-color: #FFD54F; }
        .act-btn.del:hover { background: #FFEBE6; color: #DE350B; border-color: #FFCDD2; }

        /* ===== FORM ===== */
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .form-grid .fg-full { grid-column: 1 / -1; }
        .fg { display: flex; flex-direction: column; gap: 4px; }
        .fg label { font-size: 11px; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.3px; }
        .fg label .req { color: var(--danger); font-weight: 700; }
        .fg input, .fg select, .fg textarea { height: 38px; border: 1px solid var(--border); border-radius: var(--radius-sm); padding: 0 12px; font-size: 13px; color: var(--text-body); background: #FFF; transition: all var(--transition); outline: none; width: 100%; }
        .fg textarea { height: 70px; padding: 10px 12px; resize: vertical; }
        .fg input:focus, .fg select:focus, .fg textarea:focus { border-color: var(--blue-400); box-shadow: 0 0 0 3px rgba(33,150,243,0.12); }

        /* ===== MODAL ===== */
        .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(6,16,31,0.6); backdrop-filter: blur(4px); z-index: 500; align-items: center; justify-content: center; padding: 20px; }
        .modal-overlay.show { display: flex; }
        .modal-box { background: var(--card-bg); border-radius: var(--radius-lg); max-width: 720px; width: 100%; max-height: 90vh; overflow-y: auto; box-shadow: 0 20px 60px rgba(0,0,0,0.25); animation: modalIn 0.25s ease; }
        @keyframes modalIn { from { opacity: 0; transform: scale(0.95) translateY(10px); } to { opacity: 1; transform: scale(1) translateY(0); } }
        .modal-header { padding: 16px 20px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border-light); position: sticky; top: 0; background: var(--card-bg); z-index: 1; }
        .modal-header h3 { font-size: 15px; font-weight: 700; color: var(--text-dark); display: flex; align-items: center; gap: 8px; }
        .modal-header h3 i { font-size: 18px; color: var(--blue-700); }
        .modal-header h3 i.text-danger { color: var(--danger); }
        .modal-close-btn { width: 32px; height: 32px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 18px; color: var(--text-muted); background: #F7F8FA; border: 1px solid var(--border-light); transition: all var(--transition); }
        .modal-close-btn:hover { background: #FFEBE6; color: var(--danger); border-color: #FFCDD2; }
        .modal-body { padding: 20px; }
        .modal-footer { padding: 14px 20px; display: flex; justify-content: flex-end; gap: 10px; border-top: 1px solid var(--border-light); position: sticky; bottom: 0; background: var(--card-bg); }
        .del-body { text-align: center; padding: 30px 20px; }
        .del-icon { width: 64px; height: 64px; border-radius: 50%; background: var(--danger-bg); display: flex; align-items: center; justify-content: center; font-size: 32px; color: var(--danger); margin: 0 auto 16px; border: 2px solid #FFCDD2; }
        .del-body h3 { font-size: 17px; font-weight: 700; color: var(--text-dark); margin-bottom: 6px; }
        .del-body p { font-size: 13px; color: var(--text-muted); line-height: 1.5; max-width: 360px; margin: 0 auto 6px; }
        .del-body .del-name { font-weight: 700; color: var(--text-dark); }
        .empty-state { text-align: center; padding: 50px 20px; }
        .empty-state i { font-size: 56px; color: var(--border); margin-bottom: 14px; display: block; }
        .empty-state h4 { font-size: 16px; font-weight: 700; color: var(--text-dark); margin-bottom: 4px; }
        .empty-state p { font-size: 13px; color: var(--text-muted); }

        /* ===== MOBILE CARDS ===== */
        .mobile-cards { display: none; flex-direction: column; gap: 12px; padding: 16px; }
        .skl-card { background: var(--card-bg); border-radius: var(--radius-md); border: 1px solid var(--border-light); overflow: hidden; }
        .skl-card-top { padding: 14px; display: flex; gap: 12px; align-items: flex-start; }
        .skl-card-icon { width: 44px; height: 44px; display: flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0; border-radius: 10px; background: var(--blue-50); color: var(--blue-700); }
        .skl-card-info { flex: 1; min-width: 0; }
        .skl-card-name { font-size: 14px; font-weight: 700; color: var(--text-dark); line-height: 1.3; margin-bottom: 2px; }
        .skl-card-npsn { font-size: 11px; color: var(--text-muted); font-weight: 500; }
        .skl-card-badges { display: flex; gap: 6px; flex-wrap: wrap; padding: 0 14px 10px; }
        .skl-card-meta { display: flex; gap: 14px; padding: 8px 14px; background: #F7F8FA; border-top: 1px solid var(--border-light); font-size: 11px; color: var(--text-muted); }
        .skl-card-meta span { display: flex; align-items: center; gap: 4px; }
        .skl-card-actions { display: flex; border-top: 1px solid var(--border-light); }
        .skl-card-actions button { flex: 1; display: flex; align-items: center; justify-content: center; gap: 5px; padding: 10px 0; font-size: 10px; font-weight: 600; transition: all 0.12s ease; border: none; background: none; cursor: pointer; }

        /* ===== FOOTER ===== */
        .app-footer { height: var(--footer-h); background: #F7F8FA; border-top: 1px solid var(--border-light); display: flex; align-items: center; justify-content: space-between; padding: 0 20px; font-size: 10px; color: var(--text-light); flex-shrink: 0; }
        .app-footer .footer-left { display: flex; align-items: center; gap: 12px; white-space: nowrap; overflow: hidden; }
        .app-footer .footer-right { display: flex; align-items: center; gap: 12px; flex-shrink: 0; }
        .footer-security { display: flex; align-items: center; gap: 4px; color: var(--success); font-weight: 600; }
        .footer-security i { font-size: 12px; }
        .footer-version { font-weight: 600; color: var(--text-muted); white-space: nowrap; }

        /* ===== RESPONSIVE ===== */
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
            .form-grid { grid-template-columns: 1fr; }
            .form-grid .fg-full { grid-column: 1; }
            .modal-box { max-width: 100%; margin: 10px; max-height: 95vh; }
            .header-actions .btn-outline span, .header-actions .btn-primary span { display: none; }
        }
        @media (max-width: 480px) {
            .dashboard-content { padding: 10px; padding-bottom: 72px; }
            .app-footer { flex-direction: column; height: auto; padding: 6px 12px; gap: 2px; align-items: center; }
        }
    </style>
</head>
<body>

    <div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

    <!-- ===== SIDEBAR ===== -->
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
            <div class="menu-section">
                <div class="menu-item"><a href="beranda.php" class="menu-link"><i class="ph ph-squares-four menu-icon"></i><span class="menu-text">Dashboard</span></a></div>
            </div>
            <?php if (in_array($levelUser, ['admin'])): ?>
            <div class="menu-section">
                <div class="menu-section-label">Master Data</div>
                <div class="menu-item"><a href="data_sekolah.php" class="menu-link"><i class="ph ph-buildings menu-icon"></i><span class="menu-text">Data Sekolah</span></a></div>
                <div class="menu-item"><a href="data_jurusan.php" class="menu-link active"><i class="ph ph-books menu-icon"></i><span class="menu-text">Data Jurusan</span></a></div>
                <div class="menu-item"><a href="data_tahun_ajaran.php" class="menu-link"><i class="ph ph-calendar-blank menu-icon"></i><span class="menu-text">Tahun Ajaran</span></a></div>
                <div class="menu-item"><a href="data_gelombang.php" class="menu-link"><i class="ph ph-waves menu-icon"></i><span class="menu-text">Data Gelombang</span></a></div>
                 <div class="menu-item"><a href="setting_web" class="menu-link"><i class="ph ph-gear-six menu-icon"></i><span class="menu-text">Setting Web</span></a></div>
            </div>
            <div class="menu-section">
                <div class="menu-section-label">Pengaturan Dokumen</div>
                <div class="menu-item"><a href="kop_surat.php" class="menu-link"><i class="ph ph-file-text menu-icon"></i><span class="menu-text">Kop Surat</span></a></div>
                <div class="menu-item"><a href="ttd_kepsek.php" class="menu-link"><i class="ph ph-signature menu-icon"></i><span class="menu-text">TTD Kepsek</span></a></div>
            </div>
            <div class="menu-section">
                <div class="menu-section-label">Sistem</div>
                <div class="menu-item"><a href="user.php" class="menu-link"><i class="ph ph-users-three menu-icon"></i><span class="menu-text">Kelola User</span></a></div>
            </div>
            <?php endif; ?>
            <?php if (in_array($levelUser, ['admin', 'panitia', 'kepsek'])): ?>
            <div class="menu-section">
                <div class="menu-section-label">Penerimaan</div>
                <?php if (in_array($levelUser, ['admin', 'panitia'])): ?>
                <div class="menu-item"><a href="data_siswa.php" class="menu-link"><i class="ph ph-student menu-icon"></i><span class="menu-text">Data Peserta</span></a></div>
                <div class="menu-item"><a href="formulir.php" class="menu-link"><i class="ph ph-pencil-simple menu-icon"></i><span class="menu-text">Input Formulir</span></a></div>
                <?php endif; ?>
                <div class="menu-item"><a href="verifikasi_data.php" class="menu-link"><i class="ph ph-check-circle menu-icon"></i><span class="menu-text">Verifikasi Data</span></a></div>
                <div class="menu-item"><a href="bukti_lulus.php" class="menu-link"><i class="ph ph-certificate menu-icon"></i><span class="menu-text">Bukti Lulus</span></a></div>
                <?php if (in_array($levelUser, ['admin', 'panitia'])): ?>
                <div class="menu-item"><a href="bukti_tidak_lulus.php" class="menu-link"><i class="ph ph-x-circle menu-icon"></i><span class="menu-text">Surat Tolak</span></a></div>
                <div class="menu-item"><a href="tanda_terima.php" class="menu-link"><i class="ph ph-receipt menu-icon"></i><span class="menu-text">Tanda Terima</span></a></div>
                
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
            <div class="infobar-item"><i class="ph ph-identification-card"></i><span>NPSN: <strong><?= htmlspecialchars($npsnSekolah) ?></strong></span></div><div class="infobar-divider"></div>
            <div class="infobar-item"><i class="ph ph-shield-check"></i><span>Akreditasi <strong><?= htmlspecialchars($akreditasiSekolah) ?></strong></span></div>
            <div class="infobar-sync"><i class="ph-fill ph-check-circle"></i> Data Tersinkronisasi</div>
        </div>

        <header class="topbar">
            <div class="topbar-left">
                <button class="btn-toggle" onclick="toggleSidebar()" aria-label="Menu"><i class="ph ph-list"></i></button>
                <div class="breadcrumb"><i class="ph ph-house"></i> E-SPMB <i class="ph ph-caret-right"></i> Master Data <i class="ph ph-caret-right"></i> <b>Data Jurusan</b></div>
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
                    <h2>Data Jurusan</h2>
                    <p>Master Data &mdash; <span>Kelola data jurusan dan kuota</span></p>
                </div>
                <div class="header-actions">
                    <button class="btn-outline" onclick="window.location.href=window.location.pathname"><i class="ph ph-arrows-clockwise"></i> <span>Segarkan</span></button>
                    <button class="btn-primary" onclick="openModal('addModal')"><i class="ph ph-plus"></i> <span>Tambah Jurusan</span></button>
                </div>
            </div>

            <div class="card ch-blue">
                <div class="card-header">
                    <h3><i class="ph ph-books"></i> Daftar Jurusan</h3>
                    <span style="font-size:12px;color:rgba(255,255,255,0.7);font-weight:500"><?= $totalData ?> data</span>
                </div>
                <div class="card-body" style="padding:0">
                    <!-- Desktop Table -->
                    <div class="table-wrap">
                        <table class="premium-table">
                            <thead>
                                <tr>
                                    <th style="width:40px">No</th>
                                    <th>Kode</th>
                                    <th>Nama Jurusan</th>
                                    <th>Kuota</th>
                                    <th>Status</th>
                                    <th>Dibuat</th>
                                    <th style="width:100px">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php $no = 1; if ($totalData > 0): while ($row = $dataJurusan->fetch_assoc()): ?>
                            <tr>
                                <td style="text-align:center;font-weight:600;color:var(--text-muted)"><?= $no++; ?></td>
                                <td><span class="pill pill-blue"><?= htmlspecialchars($row['kode_jurusan']) ?></span></td>
                                <td class="td-bold"><?= htmlspecialchars($row['nama_jurusan']) ?></td>
                                <td><?= number_format($row['kuota']) ?> Siswa</td>
                                <td>
                                    <?php if ($row['status'] === 'Aktif'): ?>
                                        <span class="pill pill-green"><i class="ph ph-check-circle"></i> Aktif</span>
                                    <?php else: ?>
                                        <span class="pill pill-red"><i class="ph ph-x-circle"></i> Non-Aktif</span>
                                    <?php endif; ?>
                                </td>
                                <td style="font-size:11px;color:var(--text-muted)"><?= isset($row['created_at']) ? date('d M Y', strtotime($row['created_at'])) : '-' ?></td>
                                <td>
                                    <div class="act-btns">
                                        <button class="act-btn edit" onclick="bukaEdit(<?= $row['id_jurusan'] ?>)" title="Edit"><i class="ph ph-pencil-simple"></i></button>
                                        <button class="act-btn del" onclick="confirmHapus(<?= $row['id_jurusan'] ?>,'<?= htmlspecialchars(addslashes($row['nama_jurusan'])) ?>')" title="Hapus"><i class="ph ph-trash-simple"></i></button>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; else: ?>
                            <tr><td colspan="7"><div class="empty-state"><i class="ph ph-books"></i><h4>Data Kosong</h4><p>Belum ada data jurusan.</p></div></td></tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <!-- Mobile Cards -->
                    <div class="mobile-cards">
                    <?php if ($totalData > 0) { $dataJurusan->data_seek(0); } $noCard = 1; while ($totalData > 0 && $row = $dataJurusan->fetch_assoc()): ?>
                    <div class="skl-card">
                        <div class="skl-card-top">
                            <div class="skl-card-icon" style="background:<?= ['#E3F2FD','#F3F0FF','#FFF7E6','#E0F2F1'][$noCard % 4] ?>;color:<?= ['#1565C0','#5243AA','#B45309','#00695C'][$noCard % 4] ?>"><i class="ph ph-books"></i></div>
                            <div class="skl-card-info">
                                <div class="skl-card-name"><?= htmlspecialchars($row['nama_jurusan']) ?></div>
                                <div class="skl-card-npsn"><?= htmlspecialchars($row['kode_jurusan']) ?> &middot; Kuota: <?= number_format($row['kuota']) ?></div>
                            </div>
                        </div>
                        <div class="skl-card-badges">
                            <?php if ($row['status'] === 'Aktif'): ?>
                                <span class="pill pill-green"><i class="ph ph-check-circle"></i> Aktif</span>
                            <?php else: ?>
                                <span class="pill pill-red"><i class="ph ph-x-circle"></i> Non-Aktif</span>
                            <?php endif; ?>
                        </div>
                        <div class="skl-card-actions">
                            <button onclick="bukaEdit(<?= $row['id_jurusan'] ?>)" style="color:#B45309"><i class="ph ph-pencil-simple"></i> Edit</button>
                            <button onclick="confirmHapus(<?= $row['id_jurusan'] ?>,'<?= htmlspecialchars(addslashes($row['nama_jurusan'])) ?>')" style="color:#DE350B"><i class="ph ph-trash-simple"></i> Hapus</button>
                        </div>
                    </div>
                    <?php $noCard++; endwhile; ?>
                    </div>
                </div>
            </div>
        </section>

        <footer class="app-footer">
            <div class="footer-left"><span style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis">Hak Cipta &copy; <?= date('Y') ?> Panitia PPDB</span></div>
            <div class="footer-right"><span class="footer-security"><i class="ph-fill ph-shield-check"></i> Terlindungi</span><span class="footer-version">E-SPMB v2.0</span></div>
        </footer>
    </div>

    <!-- ===== MODAL TAMBAH ===== -->
    <div class="modal-overlay" id="addModal">
        <div class="modal-box">
            <div class="modal-header">
                <h3><i class="ph ph-plus-circle"></i> Tambah Data Jurusan</h3>
                <button class="modal-close-btn" onclick="closeModal('addModal')"><i class="ph ph-x"></i></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <div class="form-grid">
                        <div class="fg"><label>Kode Jurusan <span class="req">*</span></label><input type="text" name="kode_jurusan" required placeholder="Contoh: RPL"></div>
                        <div class="fg"><label>Nama Jurusan <span class="req">*</span></label><input type="text" name="nama_jurusan" required placeholder="Rekayasa Perangkat Lunak"></div>
                        <div class="fg"><label>Kuota <span class="req">*</span></label><input type="number" name="kuota" required placeholder="36" min="0"></div>
                        <div class="fg"><label>Status <span class="req">*</span></label><select name="status" required><option value="Aktif">Aktif</option><option value="Tidak Aktif">Tidak Aktif</option></select></div>
                        <div class="fg fg-full"><label>Deskripsi <span class="req">*</span></label><textarea name="deskripsi" required placeholder="Deskripsikan kompetensi keahlian jurusan ini..."></textarea></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-outline" onclick="closeModal('addModal')"><i class="ph ph-x"></i> Batal</button>
                    <button type="submit" name="tambah_data" class="btn-primary"><i class="ph ph-floppy-disk"></i> Simpan Data</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ===== MODAL EDIT ===== -->
    <div class="modal-overlay" id="editModal">
        <div class="modal-box">
            <div class="modal-header">
                <h3><i class="ph ph-pencil-simple"></i> Edit Data Jurusan</h3>
                <button class="modal-close-btn" onclick="closeModal('editModal')"><i class="ph ph-x"></i></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="id_jurusan" id="edit_id_jurusan">
                <div class="modal-body">
                    <div class="form-grid">
                        <div class="fg"><label>Kode Jurusan <span class="req">*</span></label><input type="text" name="kode_jurusan" id="edit_kode_jurusan" required></div>
                        <div class="fg"><label>Nama Jurusan <span class="req">*</span></label><input type="text" name="nama_jurusan" id="edit_nama_jurusan" required></div>
                        <div class="fg"><label>Kuota <span class="req">*</span></label><input type="number" name="kuota" id="edit_kuota" min="0" required></div>
                        <div class="fg"><label>Status <span class="req">*</span></label><select name="status" id="edit_status" required><option value="Aktif">Aktif</option><option value="Tidak Aktif">Tidak Aktif</option></select></div>
                        <div class="fg fg-full"><label>Deskripsi <span class="req">*</span></label><textarea name="deskripsi" id="edit_deskripsi" required></textarea></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-outline" onclick="closeModal('editModal')"><i class="ph ph-x"></i> Batal</button>
                    <button type="submit" name="edit_data" class="btn-primary"><i class="ph ph-floppy-disk"></i> Perbarui Data</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ===== MODAL HAPUS ===== -->
    <div class="modal-overlay" id="deleteModal">
        <div class="modal-box" style="max-width:440px">
            <div class="modal-header">
                <h3><i class="ph ph-warning text-danger"></i> Konfirmasi Hapus</h3>
                <button class="modal-close-btn" onclick="closeModal('deleteModal')"><i class="ph ph-x"></i></button>
            </div>
            <div class="del-body">
                <div class="del-icon"><i class="ph ph-trash-simple"></i></div>
                <h3>Hapus Data Jurusan?</h3>
                <p>Data yang dihapus tidak dapat dikembalikan.</p>
                <p class="del-name" id="delName"></p>
            </div>
            <form method="GET" action="">
                <input type="hidden" name="hapus" id="delId">
                <div class="modal-footer" style="justify-content:center;gap:14px">
                    <button type="button" class="btn-outline" onclick="closeModal('deleteModal')"><i class="ph ph-x"></i> Batal</button>
                    <button type="submit" class="btn-danger"><i class="ph ph-trash-simple"></i> Ya, Hapus</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    function toggleSidebar(){document.getElementById('sidebar').classList.toggle('open');document.getElementById('sidebarOverlay').classList.toggle('show')}
    function closeSidebar(){document.getElementById('sidebar').classList.remove('open');document.getElementById('sidebarOverlay').classList.remove('show')}
    function toggleFullscreen(){if(!document.fullscreenElement)document.documentElement.requestFullscreen().catch(function(){});else document.exitFullscreen()}

    function openModal(id){document.getElementById(id).classList.add('show');document.body.style.overflow='hidden'}
    function closeModal(id){document.getElementById(id).classList.remove('show');document.body.style.overflow=''}
    document.querySelectorAll('.modal-overlay').forEach(function(ov){ov.addEventListener('click',function(e){if(e.target===ov){ov.classList.remove('show');document.body.style.overflow=''}})});

    function bukaEdit(id) {
        Swal.fire({title:'Memuat...',didOpen:()=>Swal.showLoading(),allowOutsideClick:false});
        fetch('data_jurusan.php?get_data='+id).then(r=>r.json()).then(data=>{
            Swal.close();
            if(data.error) return Swal.fire('Gagal',data.error,'error');
            document.getElementById('edit_id_jurusan').value = data.id_jurusan;
            document.getElementById('edit_kode_jurusan').value = data.kode_jurusan||'';
            document.getElementById('edit_nama_jurusan').value = data.nama_jurusan||'';
            document.getElementById('edit_kuota').value = data.kuota||0;
            document.getElementById('edit_deskripsi').value = data.deskripsi||'';
            document.getElementById('edit_status').value = data.status||'Aktif';
            openModal('editModal');
        }).catch(()=>Swal.close());
    }

    function confirmHapus(id, nama) {
        document.getElementById('delId').value = id;
        document.getElementById('delName').textContent = nama;
        openModal('deleteModal');
    }

    document.addEventListener('keydown',function(e){
        if(e.key==='Escape'){
            document.querySelectorAll('.modal-overlay.show').forEach(function(m){m.classList.remove('show')});
            document.body.style.overflow='';
            closeSidebar();
        }
    });

    <?php if (isset($alert)): ?>
    <?php
        $isSuccess = ($alert==='tambah_success'||$alert==='edit_success'||$alert==='hapus_success');
        $swalIcon = $isSuccess ? 'success' : 'error';
        $swalTitle = $isSuccess ? 'Berhasil!' : 'Gagal!';
        $swalText = $alert==='tambah_success' ? 'Data jurusan berhasil ditambahkan.' : 
                    ($alert==='edit_success' ? 'Data jurusan berhasil diperbarui.' : 
                    ($alert==='hapus_success' ? 'Data jurusan berhasil dihapus.' : 'Terjadi kesalahan sistem.'));
        $swalColor = $isSuccess ? '#1565C0' : '#DE350B';
    ?>
    Swal.fire({
        icon: '<?php echo $swalIcon; ?>',
        title: '<?php echo $swalTitle; ?>',
        text: '<?php echo $swalText; ?>',
        confirmButtonColor: '<?php echo $swalColor; ?>',
        timer: 3000,
        timerProgressBar: true
    }).then(function() {
        <?php if($alert !== 'tambah_error' && $alert !== 'edit_error'): ?>
        window.history.replaceState({}, document.title, window.location.pathname);
        <?php endif; ?>
    });
    <?php endif; ?>
    </script>
</body>
</html>