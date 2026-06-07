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
// === PENGATURAN FOLDER UPLOAD ===
// ==========================================
 $target_dir = "uploads/uplod_ttd/";
if (!is_dir($target_dir)) {
    mkdir($target_dir, 0777, true);
}

// ==========================================
// === AMBIL DATA TTD/CAP AKTIF ===
// ==========================================
 $ttdQ = $koneksi->query("SELECT * FROM cap_ttd_kepsek ORDER BY id_ttd_cap DESC LIMIT 1");
 $ttdData = $ttdQ->num_rows > 0 ? $ttdQ->fetch_assoc() : null;

// ==========================================
// === PROSES UPLOAD TTD/CAP ===
// ==========================================
 $upload_msg = '';
 $upload_status = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['uplod_ttd'])) {
    $file = $_FILES['uplod_ttd'];
    $allowed_ext = array('jpg', 'jpeg', 'png', 'gif', 'webp');
    $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $upload_msg = "Terjadi kesalahan saat upload file.";
        $upload_status = "error";
    } elseif (!in_array($file_ext, $allowed_ext)) {
        $upload_msg = "Format file tidak diizinkan! Hanya JPG, JPEG, PNG, GIF, WEBP.";
        $upload_status = "error";
    } elseif ($file['size'] > 2000000) {
        $upload_msg = "Ukuran file terlalu besar! Maksimal 2MB.";
        $upload_status = "error";
    } else {
        $new_filename = "ttd_kepsek_" . date('Ymd_His') . "." . $file_ext;
        $target_file = $target_dir . $new_filename;

        if (move_uploaded_file($file['tmp_name'], $target_file)) {
            if ($ttdData && file_exists($target_dir . $ttdData['uplod_ttd'])) {
                unlink($target_dir . $ttdData['uplod_ttd']);
            }

            if ($ttdData) {
                $stmt = $koneksi->prepare("UPDATE cap_ttd_kepsek SET uplod_ttd = ? WHERE id_ttd_cap = ?");
                $stmt->bind_param("si", $new_filename, $ttdData['id_ttd_cap']);
            } else {
                $stmt = $koneksi->prepare("INSERT INTO cap_ttd_kepsek (uplod_ttd) VALUES (?)");
                $stmt->bind_param("s", $new_filename);
            }

            if ($stmt->execute()) {
                $upload_msg = "TTD / Cap berhasil diupload dan diperbarui!";
                $upload_status = "success";
                $ttdQ = $koneksi->query("SELECT * FROM cap_ttd_kepsek ORDER BY id_ttd_cap DESC LIMIT 1");
                $ttdData = $ttdQ->fetch_assoc();
            } else {
                $upload_msg = "Gagal menyimpan ke database.";
                $upload_status = "error";
            }
            $stmt->close();
        } else {
            $upload_msg = "Gagal memindahkan file ke server.";
            $upload_status = "error";
        }
    }
}

// ==========================================
// === PROSES HAPUS TTD/CAP ===
// ==========================================
 $alert = '';
if (isset($_GET['hapus'])) {
    if ($ttdData) {
        if (file_exists($target_dir . $ttdData['uplod_ttd'])) {
            unlink($target_dir . $ttdData['uplod_ttd']);
        }
        $koneksi->query("DELETE FROM cap_ttd_kepsek WHERE id_ttd_cap=" . $ttdData['id_ttd_cap']);
        $alert = "hapus_success";
        // Refresh data
        $ttdQ = $koneksi->query("SELECT * FROM cap_ttd_kepsek ORDER BY id_ttd_cap DESC LIMIT 1");
        $ttdData = $ttdQ->num_rows > 0 ? $ttdQ->fetch_assoc() : null;
    }
}

// ==========================================
// === AMBIL NAMA SEKOLAH & LOGO (UNTUK DESAIN BARU) ===
// ==========================================
 $sekolahPertama = $koneksi->query("SELECT * FROM data_sekolah ORDER BY id_sekolah ASC LIMIT 1");
if ($sekolahPertama->num_rows > 0) {
    $sp = $sekolahPertama->fetch_assoc();
    $namaSekolah = $sp['nama_sekolah'];
    $npsnSekolah = $sp['npsn'];
    $akreditasiSekolah = $sp['status_akreditasi'];
    $logoPath = !empty($sp['logo_sekolah']) && file_exists('logo_sekolah/' . $sp['logo_sekolah']) 
                ? 'logo_sekolah/' . htmlspecialchars($sp['logo_sekolah']) 
                : '';
} else {
    $namaSekolah = "Belum Ada Data";
    $npsnSekolah = "-";
    $akreditasiSekolah = "-";
    $logoPath = "";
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
    <title>TTD & Cap Kepsek - E-SPMB</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.0.3/src/regular/style.css">
    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.0.3/src/bold/style.css">
    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.0.3/src/fill/style.css">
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
        input, select, textarea { font-family: inherit; }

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
            color: #0D47A1; font-weight: 800; font-size: 14px;
            box-shadow: 0 3px 12px rgba(255,179,0,0.35); flex-shrink: 0;
            overflow: hidden;
        }
        .sidebar-logo-img {
            height: 60px; width: auto; max-width: 110px;
            object-fit: contain; flex-shrink: 0;
            background: transparent; border-radius: 0;
            box-shadow: none;
        }
        .logo-text h1 { font-size: 16px; font-weight: 800; color: #FFF; letter-spacing: 0.5px; line-height: 1.2; }
        .logo-text .logo-sub { font-size: 9.5px; color: #90CAF9; font-weight: 500; letter-spacing: 0.3px; display: flex; align-items: center; gap: 6px; margin-top: 2px; }
        .logo-version { font-size: 7.5px; font-weight: 700; background: rgba(255,213,79,0.3); color: #FFD54F; padding: 1px 6px; border-radius: 3px; letter-spacing: 0.5px; }

        .sidebar-menu { flex: 1; overflow-y: auto; padding: 12px 10px; }
        .sidebar-menu::-webkit-scrollbar { width: 4px; }
        .sidebar-menu::-webkit-scrollbar-thumb { background: #D0D5DD; border-radius: 4px; }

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
        .menu-link .menu-text { flex: 1; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

        .sidebar-footer {
            margin-top: auto; padding: 12px 14px; border-top: 1px solid var(--border-light);
            display: flex; align-items: center; gap: 10px; flex-shrink: 0; background: #FFFFFF;
        }
        .sidebar-footer .sf-avatar {
            width: 36px; height: 36px; border-radius: 10px;
            background: linear-gradient(135deg, #1565C0, #42A5F5);
            color: #FFF; display: flex; align-items: center; justify-content: center;
            font-weight: 700; font-size: 12px; flex-shrink: 0;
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
        .topbar-btn { width: 36px; height: 36px; border-radius: var(--radius-sm); display: flex; align-items: center; justify-content: center; color: var(--text-muted); font-size: 19px; transition: all var(--transition); }
        .topbar-btn:hover { background: var(--bg-main); color: var(--text-dark); }
        .topbar-sep { width: 1px; height: 22px; background: var(--border); margin: 0 6px; }
        .user-chip { display: flex; align-items: center; gap: 8px; padding: 4px 8px 4px 4px; border-radius: var(--radius-sm); transition: background var(--transition); cursor: pointer; }
        .user-chip:hover { background: #F4F5F7; }
        .user-chip-avatar { width: 30px; height: 30px; border-radius: var(--radius-sm); background: var(--blue-700); color: #FFF; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 11px; }
        .user-chip-info { line-height: 1.2; }
        .user-chip-name { font-size: 12px; font-weight: 600; color: var(--text-dark); }
        .user-chip-role { font-size: 10px; color: var(--text-muted); }

        /* ===== DASHBOARD CONTENT ===== */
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

        /* ===== CARDS ===== */
        .card { border-radius: var(--radius-md); overflow: hidden; border: 1px solid var(--border-light); background: var(--card-bg); margin-bottom: 20px; }
        .card-header { padding: 14px 16px; display: flex; justify-content: space-between; align-items: center; }
        .card-header h3 { font-size: 13px; font-weight: 700; display: flex; align-items: center; gap: 7px; }
        .card-header h3 i { font-size: 15px; }
        .card.ch-blue .card-header { background: linear-gradient(135deg, #1565C0, #1E88E5); color: #FFF; }
        .card.ch-blue .card-header h3 i { color: #FFD54F; }
        .card-body { padding: 20px; }

        /* ===== INFO GRID (STATS) ===== */
        .info-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 20px; }
        .info-stat { background: var(--card-bg); padding: 16px; border-radius: var(--radius-md); border: 1px solid var(--border-light); display: flex; align-items: center; gap: 14px; transition: all var(--transition); }
        .info-stat:hover { transform: translateY(-2px); box-shadow: var(--shadow-sm); border-color: var(--blue-200); }
        .stat-icon { width: 44px; height: 44px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 20px; color: #FFF; flex-shrink: 0; }
        .stat-info { flex: 1; min-width: 0; }
        .stat-label { font-size: 10.5px; color: var(--text-muted); font-weight: 600; text-transform: uppercase; letter-spacing: 0.3px; margin-bottom: 2px; }
        .stat-value { font-size: 14px; font-weight: 700; color: var(--text-dark); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

        /* ===== UPLOAD AREA ===== */
        .upload-zone {
            border: 2px dashed var(--border); border-radius: var(--radius-md);
            background: #F9FAFB; padding: 40px 20px; text-align: center;
            cursor: pointer; transition: all var(--transition);
        }
        .upload-zone:hover, .upload-zone.dragover { border-color: var(--blue-500); background: var(--blue-50); }
        .upload-icon { font-size: 40px; color: var(--text-light); margin-bottom: 12px; transition: color var(--transition); }
        .upload-zone:hover .upload-icon { color: var(--blue-500); }
        .upload-text h4 { font-size: 15px; font-weight: 700; color: var(--text-dark); margin-bottom: 4px; }
        .upload-text p { font-size: 12.5px; color: var(--text-muted); }
        
        .preview-area { margin-top: 20px; border: 1px solid var(--border-light); border-radius: var(--radius-md); overflow: hidden; background: #fff; display: none; }
        .preview-area img { width: 100%; height: auto; max-height: 400px; object-fit: contain; display: block; }

        /* ===== PREVIEW CARD ===== */
        .preview-img-wrap { position: relative; border: 1px solid var(--border-light); border-radius: var(--radius-md); overflow: hidden; background: #f0f0f0; text-align: center; }
        .preview-img-wrap img { max-width: 100%; height: auto; display: inline-block; }
        .preview-overlay {
            position: absolute; inset: 0; background: rgba(0,0,0,0.6);
            display: flex; align-items: center; justify-content: center;
            opacity: 0; transition: opacity var(--transition);
        }
        .preview-img-wrap:hover .preview-overlay { opacity: 1; }
        .preview-meta { margin-top: 12px; font-size: 12px; color: var(--text-muted); background: #F7F8FA; padding: 10px; border-radius: 6px; }

        /* ===== TIPS BOX ===== */
        .tips-box {
            background: #FFFDE7; border-left: 4px solid #F59E0B;
            padding: 16px; border-radius: var(--radius-md); margin-bottom: 20px;
        }
        .tips-box h4 { font-size: 14px; font-weight: 700; color: #92400E; margin-bottom: 8px; display: flex; align-items: center; gap: 8px; }
        .tips-box ul { margin: 0; padding-left: 20px; color: #78350F; font-size: 13px; line-height: 1.6; }
        .tips-box li { margin-bottom: 4px; }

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

        /* ===== FOOTER ===== */
        .app-footer {
            height: var(--footer-h); background: #F7F8FA; border-top: 1px solid var(--border-light);
            display: flex; align-items: center; justify-content: space-between;
            padding: 0 20px; font-size: 10px; color: var(--text-light); flex-shrink: 0;
        }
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
            .modal-box { max-width: 100%; margin: 10px; max-height: 95vh; }
            .info-grid { grid-template-columns: 1fr; }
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
                <div class="menu-item"><a href="beranda" class="menu-link"><i class="ph ph-squares-four menu-icon"></i><span class="menu-text">Dashboard</span></a></div>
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
                <div class="menu-item"><a href="ttd_kepsek" class="menu-link active"><i class="ph ph-signature menu-icon"></i><span class="menu-text">TTD Kepsek</span></a></div>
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
            <div class="infobar-item"><i class="ph ph-identification-card"></i><span>NPSN: <strong><?= htmlspecialchars($npsnSekolah) ?></strong></span></div><div class="infobar-divider"></div>
            <div class="infobar-item"><i class="ph ph-shield-check"></i><span>Akreditasi <strong><?= htmlspecialchars($akreditasiSekolah) ?></strong></span></div>
            <div class="infobar-sync"><i class="ph-fill ph-check-circle"></i> Data Tersinkronisasi</div>
        </div>

        <header class="topbar">
            <div class="topbar-left">
                <button class="btn-toggle" onclick="toggleSidebar()" aria-label="Menu"><i class="ph ph-list"></i></button>
                <div class="breadcrumb"><i class="ph ph-house"></i> E-SPMB <i class="ph ph-caret-right"></i> Master Data <i class="ph ph-caret-right"></i> <b>TTD & Cap Kepala Sekolah</b></div>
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
                    <h2>TTD & Cap Kepala Sekolah</h2>
                    <p>Master Data &mdash; <span>Kelola tanda tangan & cap untuk dokumen resmi</span></p>
                </div>
                <div class="header-actions">
                    <button class="btn-outline" onclick="window.location.href=window.location.pathname"><i class="ph ph-arrows-clockwise"></i> <span>Segarkan</span></button>
                </div>
            </div>

            <!-- INFO GRID -->
            <div class="info-grid">
                <div class="info-stat">
                    <div class="stat-icon" style="background:linear-gradient(135deg,#00875A,#006644)"><i class="ph ph-signature"></i></div>
                    <div class="stat-info">
                        <div class="stat-label">Status TTD</div>
                        <div class="stat-value"><?= $ttdData ? 'Aktif' : 'Belum Diupload'; ?></div>
                    </div>
                </div>
                <div class="info-stat">
                    <div class="stat-icon" style="background:linear-gradient(135deg,#0065FF,#0047CC)"><i class="ph ph-file"></i></div>
                    <div class="stat-info">
                        <div class="stat-label">Format File</div>
                        <div class="stat-value"><?= $ttdData ? strtoupper(pathinfo($ttdData['uplod_ttd'], PATHINFO_EXTENSION)) : '-'; ?></div>
                    </div>
                </div>
                <div class="info-stat">
                    <div class="stat-icon" style="background:linear-gradient(135deg,#FF991F,#E65100)"><i class="ph ph-folder-open"></i></div>
                    <div class="stat-info">
                        <div class="stat-label">Nama File</div>
                        <div class="stat-value" style="font-size:11px"><?= $ttdData ? htmlspecialchars($ttdData['uplod_ttd']) : '-'; ?></div>
                    </div>
                </div>
            </div>

            <!-- UPLOAD CARD -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="ph ph-cloud-arrow-up"></i> Upload TTD / Cap</h3>
                </div>
                <div class="card-body">
                    <form action="" method="POST" enctype="multipart/form-data" id="formUpload">
                        <div class="upload-zone" id="dropZone" onclick="document.getElementById('fileInput').click()">
                            <i class="ph ph-signature upload-icon"></i>
                            <div class="upload-text">
                                <h4>Klik atau Drag & Drop Gambar</h4>
                                <p>JPG, JPEG, PNG, GIF, WEBP (Maks: 2MB)</p>
                            </div>
                            <input type="file" name="uplod_ttd" id="fileInput" accept="image/*" style="display:none" required>
                        </div>

                        <div class="preview-area" id="previewWrapper">
                            <img id="imagePreview" src="" alt="Preview">
                        </div>

                        <div style="margin-top:16px;display:flex;justify-content:flex-end">
                            <button type="submit" class="btn-primary">
                                <i class="ph ph-upload-simple"></i> Upload & Simpan
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- CURRENT TTD CARD -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="ph ph-signature"></i> TTD / Cap Aktif</h3>
                    <?php if($ttdData): ?>
                    <button class="btn-danger" style="padding:6px 12px;font-size:11px" onclick="confirmHapus()"><i class="ph ph-trash-simple"></i> Hapus</button>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <?php if($ttdData && file_exists($target_dir . $ttdData['uplod_ttd'])): ?>
                        <div class="preview-img-wrap">
                            <img src="<?= $target_dir . htmlspecialchars($ttdData['uplod_ttd']) ?>?d=<?= time() ?>" alt="TTD Kepsek Aktif">
                            <div class="preview-overlay">
                                <a href="<?= $target_dir . htmlspecialchars($ttdData['uplod_ttd']) ?>?d=<?= time() ?>" target="_blank" class="btn-outline" style="background:#fff;border:none;color:#fff"><i class="ph ph-eye"></i> Lihat Penuh</a>
                            </div>
                        </div>
                        <div class="preview-meta">
                            <i class="ph ph-info" style="color:var(--blue-500)"></i> Nama File: <strong style="color:var(--text-dark)"><?= htmlspecialchars($ttdData['uplod_ttd']); ?></strong>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="ph ph-signature"></i>
                            <h4>Belum Ada TTD / Cap</h4>
                            <p>Silakan upload gambar tanda tangan atau cap terlebih dahulu.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- TIPS BOX -->
            <div class="tips-box">
                <h4><i class="ph ph-lightbulb"></i> Tips Upload TTD / Cap</h4>
                <ul>
                    <li>Gunakan gambar dengan <strong>latar belakang transparan (PNG)</strong> untuk hasil terbaik.</li>
                    <li>Pastikan resolusi gambar cukup tinggi agar tidak pecah saat dicetak.</li>
                    <li>Ukuran file maksimal <strong>2MB</strong>, disarankan di bawah 1MB.</li>
                    <li>Jika mengupload gambar baru, gambar lama akan otomatis diganti.</li>
                </ul>
            </div>
        </section>

        <footer class="app-footer">
            <div class="footer-left"><span style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis">Hak Cipta &copy; <?= date('Y') ?> Panitia PPDB</span></div>
            <div class="footer-right"><span class="footer-security"><i class="ph-fill ph-shield-check"></i> Terlindungi</span><span class="footer-version">E-SPMB v2.0</span></div>
        </footer>
    </div>

    <!-- MODAL HAPUS -->
    <div class="modal-overlay" id="deleteModal"><div class="modal-box" style="max-width:440px">
        <div class="modal-header"><h3><i class="ph ph-warning text-danger"></i> Konfirmasi Hapus</h3><button class="modal-close-btn" onclick="closeModal('deleteModal')"><i class="ph ph-x"></i></button></div>
        <div class="del-body"><div class="del-icon"><i class="ph ph-trash-simple"></i></div><h3>Hapus TTD / Cap?</h3><p>Gambar tanda tangan akan dihapus secara permanen dan tidak dapat dikembalikan.</p></div>
        <div class="modal-footer" style="justify-content:center;gap:14px"><button type="button" class="btn-outline" onclick="closeModal('deleteModal')">Batal</button><a href="ttd_kepsek.php?hapus=1" class="btn-danger" style="text-decoration:none"><i class="ph ph-trash-simple"></i> Ya, Hapus</a></div>
    </div></div>

    <script>
    function toggleSidebar(){document.getElementById('sidebar').classList.toggle('open');document.getElementById('sidebarOverlay').classList.toggle('show')}
    function closeSidebar(){document.getElementById('sidebar').classList.remove('open');document.getElementById('sidebarOverlay').classList.remove('show')}
    function toggleFullscreen(){if(!document.fullscreenElement)document.documentElement.requestFullscreen().catch(function(){});else document.exitFullscreen()}

    function openModal(id){document.getElementById(id).classList.add('show');document.body.style.overflow='hidden'}
    function closeModal(id){document.getElementById(id).classList.remove('show');document.body.style.overflow=''}
    document.querySelectorAll('.modal-overlay').forEach(function(ov){ov.addEventListener('click',function(e){if(e.target===ov){ov.classList.remove('show');document.body.style.overflow=''}})});

    // === UPLOAD PREVIEW & DRAG DROP ===
    var dropZone=document.getElementById('dropZone');
    var fileInput=document.getElementById('fileInput');
    var previewWrapper=document.getElementById('previewWrapper');
    var imagePreview=document.getElementById('imagePreview');

    fileInput.addEventListener('change',function(event){
        var file=event.target.files[0];
        if(file){
            var reader=new FileReader();
            reader.onload=function(e){imagePreview.src=e.target.result;previewWrapper.style.display='block'};
            reader.readAsDataURL(file);
        }
    });

    ['dragenter','dragover','dragleave','drop'].forEach(function(eventName){
        dropZone.addEventListener(eventName,function(e){e.preventDefault();e.stopPropagation()},false);
    });
    ['dragenter','dragover'].forEach(function(eventName){
        dropZone.addEventListener(eventName,function(){dropZone.classList.add('dragover')},false);
    });
    ['dragleave','drop'].forEach(function(eventName){
        dropZone.addEventListener(eventName,function(){dropZone.classList.remove('dragover')},false);
    });
    dropZone.addEventListener('drop',function(e){
        var dt=e.dataTransfer;var files=dt.files;fileInput.files=files;
        fileInput.dispatchEvent(new Event('change'));
    });

    function confirmHapus(){openModal('deleteModal')}

    document.addEventListener('keydown',function(e){
        if(e.key==='Escape'){
            document.querySelectorAll('.modal-overlay.show').forEach(function(m){m.classList.remove('show')});
            document.body.style.overflow='';
            closeSidebar();
        }
    });

    <?php if($upload_status==='success'): ?>
    Swal.fire({icon:'success',title:'Berhasil!',text:'<?= $upload_msg; ?>',confirmButtonColor:'#1565C0',timer:3000,timerProgressBar:true,showConfirmButton:false,allowOutsideClick:true}).then(function(){window.history.replaceState({},document.title,window.location.pathname)});
    <?php elseif($upload_status==='error'): ?>
    Swal.fire({icon:'error',title:'Gagal!',text:'<?= $upload_msg; ?>',confirmButtonColor:'#DE350B'});
    <?php endif; ?>

    <?php if(isset($alert)&&$alert==='hapus_success'): ?>
    Swal.fire({icon:'success',title:'Berhasil!',text:'TTD / Cap berhasil dihapus.',confirmButtonColor:'#1565C0',timer:3000,timerProgressBar:true,showConfirmButton:false,allowOutsideClick:true}).then(function(){window.history.replaceState({},document.title,window.location.pathname)});
    <?php endif; ?>
    </script>
</body>
</html>