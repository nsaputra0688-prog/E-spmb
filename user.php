<?php
// ==========================================
// === CEK AKSES & SESSION ===
// ==========================================
require_once 'cek_akses.php';

// Proteksi khusus: Hanya admin yang boleh mengakses Manajemen User
if ($_SESSION['level'] !== 'admin') {
    header("Location: beranda.php?akses=ditolak");
    exit;
}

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
 $currentUserId = (int)$_SESSION['id_user'];

switch($levelUser) {
    case 'admin':   $levelLabel = 'Administrator'; break;
    case 'panitia': $levelLabel = 'Panitia PPDB'; break;
    case 'kepsek':  $levelLabel = 'Kepala Sekolah'; break;
    default:        $levelLabel = ucfirst($levelUser); break;
}

// ==========================================
// === DATA SEKOLAH (UNTUK SIDEBAR & INFOBAR) ===
// ==========================================
 $sekolahPertama = $koneksi->query("SELECT * FROM data_sekolah ORDER BY id_sekolah ASC LIMIT 1");
if ($sekolahPertama && $sekolahPertama->num_rows > 0) {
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

// ==========================================
// === CRUD USERS LOGIN ===
// ==========================================
 $alert = "";
 $alertMsg = "";

// --- TAMBAH USER ---
if (isset($_POST['simpan_user'])) {
    $nama_lengkap = $koneksi->real_escape_string(trim($_POST['nama_lengkap']));
    $username     = $koneksi->real_escape_string(trim($_POST['username']));
    $password     = $_POST['password'];
    $konfirmasi   = $_POST['konfirmasi_password'];
    $level        = $koneksi->real_escape_string($_POST['level']);

    if (empty($nama_lengkap) || empty($username) || empty($password) || empty($level)) {
        $alert = "user_error";
        $alertMsg = "Semua field wajib diisi!";
    }
    elseif (strlen($username) < 4) {
        $alert = "user_error";
        $alertMsg = "Username minimal 4 karakter!";
    }
    elseif (strlen($password) < 6) {
        $alert = "user_error";
        $alertMsg = "Password minimal 6 karakter!";
    }
    elseif ($password !== $konfirmasi) {
        $alert = "user_error";
        $alertMsg = "Konfirmasi password tidak cocok!";
    }
    else {
        $cek = $koneksi->prepare("SELECT id_user FROM users_login WHERE username = ?");
        $cek->bind_param("s", $username);
        $cek->execute();
        $cek->store_result();

        if ($cek->num_rows > 0) {
            $alert = "user_error";
            $alertMsg = "Username <strong>$username</strong> sudah digunakan!";
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $password_plain = $password;

            $stmt = $koneksi->prepare("INSERT INTO users_login (nama_lengkap, username, password, level, password_plain) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $nama_lengkap, $username, $hashedPassword, $level, $password_plain);

            if ($stmt->execute()) {
                $alert = "user_success";
            } else {
                $alert = "user_error";
                $alertMsg = "Gagal menyimpan data: " . $stmt->error;
            }
            $stmt->close();
        }
        $cek->close();
    }
}

// --- EDIT USER ---
if (isset($_POST['edit_user'])) {
    $id_user      = (int)$_POST['id_user'];
    $nama_lengkap = $koneksi->real_escape_string(trim($_POST['nama_lengkap']));
    $username     = $koneksi->real_escape_string(trim($_POST['username']));
    $level        = $koneksi->real_escape_string($_POST['level']);
    $password_baru = isset($_POST['password_baru']) ? $_POST['password_baru'] : '';

    if (empty($nama_lengkap) || empty($username) || empty($level)) {
        $alert = "user_error";
        $alertMsg = "Data wajib diisi!";
    }
    elseif (strlen($username) < 4) {
        $alert = "user_error";
        $alertMsg = "Username minimal 4 karakter!";
    }
    else {
        $cek = $koneksi->prepare("SELECT id_user FROM users_login WHERE username = ? AND id_user != ?");
        $cek->bind_param("si", $username, $id_user);
        $cek->execute();
        $cek->store_result();

        if ($cek->num_rows > 0) {
            $alert = "user_error";
            $alertMsg = "Username sudah digunakan user lain!";
        } else {
            if (!empty($password_baru)) {
                if (strlen($password_baru) < 6) {
                    $alert = "user_error";
                    $alertMsg = "Password baru minimal 6 karakter!";
                } else {
                    $hashedPassword = password_hash($password_baru, PASSWORD_DEFAULT);
                    $password_plain = $password_baru;
                    $stmt = $koneksi->prepare("UPDATE users_login SET nama_lengkap=?, username=?, password=?, level=?, password_plain=? WHERE id_user=?");
                    $stmt->bind_param("sssssi", $nama_lengkap, $username, $hashedPassword, $level, $password_plain, $id_user);
                }
            } else {
                $stmt = $koneksi->prepare("UPDATE users_login SET nama_lengkap=?, username=?, level=? WHERE id_user=?");
                $stmt->bind_param("sssi", $nama_lengkap, $username, $level, $id_user);
            }

            if (!isset($alert) || $alert !== "user_error") {
                if ($stmt->execute()) {
                    $alert = "user_success";
                } else {
                    $alert = "user_error";
                    $alertMsg = "Gagal update: " . $stmt->error;
                }
                $stmt->close();
            }
        }
        $cek->close();
    }
}

// --- HAPUS USER ---
if (isset($_GET['hapus_user'])) {
    $id_user = (int)$_GET['hapus_user'];

    if ($currentUserId > 0 && $id_user === $currentUserId) {
        $alert = "user_error";
        $alertMsg = "Tidak dapat menghapus akun sendiri!";
    } else {
        $stmt = $koneksi->prepare("DELETE FROM users_login WHERE id_user = ?");
        $stmt->bind_param("i", $id_user);
        if ($stmt->execute()) {
            $alert = "user_success";
        } else {
            $alert = "user_error";
            $alertMsg = "Gagal menghapus!";
        }
        $stmt->close();
    }
}

// ==========================================
// === STATISTIK ===
// ==========================================
 $totalUser   = $koneksi->query("SELECT COUNT(*) as c FROM users_login")->fetch_assoc()['c'];
 $totalAdmin  = $koneksi->query("SELECT COUNT(*) as c FROM users_login WHERE level='admin'")->fetch_assoc()['c'];
 $totalPanitia = $koneksi->query("SELECT COUNT(*) as c FROM users_login WHERE level='panitia'")->fetch_assoc()['c'];
 $totalKepsek = $koneksi->query("SELECT COUNT(*) as c FROM users_login WHERE level='kepsek'")->fetch_assoc()['c'];

// ==========================================
// === DATA UNTUK TAMPILAN ===
// ==========================================
 $dataUser = $koneksi->query("SELECT * FROM users_login ORDER BY level ASC, id_user ASC");

// ==========================================
// === ENDPOINT AJAX ===
// ==========================================
if (isset($_GET['get_user'])) {
    header('Content-Type: application/json');
    $id = (int)$_GET['get_user'];
    $d = $koneksi->query("SELECT id_user, nama_lengkap, username, level, created_at FROM users_login WHERE id_user=$id");
    echo $d->num_rows > 0 ? json_encode($d->fetch_assoc()) : json_encode(['error' => 'Not found']);
    exit;
}

if (isset($_GET['get_plain_password'])) {
    header('Content-Type: application/json');
    $id = (int)$_GET['get_plain_password'];
    $d = $koneksi->query("SELECT nama_lengkap, username, password_plain FROM users_login WHERE id_user=$id");
    if ($d && $d->num_rows > 0) {
        $row = $d->fetch_assoc();
        echo json_encode([
            'nama_lengkap'   => $row['nama_lengkap'],
            'username'       => $row['username'],
            'password_plain' => $row['password_plain']
        ]);
    } else {
        echo json_encode(['error' => 'User tidak ditemukan']);
    }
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
    <title>Kelola User - E-SPMB</title>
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
            background: transparent; border-radius: 0; box-shadow: none;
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
        .btn-primary:hover { background: linear-gradient(135deg, #0D47A1, #1565C0); transform: translateY(-1px); box-shadow: 0 4px 14px rgba(21,101,192,0.35); }
        .btn-outline { background: var(--card-bg); color: var(--text-dark); padding: 8px 16px; border-radius: var(--radius-sm); font-weight: 600; font-size: 12.5px; display: inline-flex; align-items: center; gap: 6px; border: 1px solid var(--border); transition: all var(--transition); }
        .btn-outline:hover { border-color: var(--blue-700); color: var(--blue-700); background: var(--blue-50); }
        .btn-danger { background: linear-gradient(135deg, #C62828, #E53935); color: #FFF; padding: 8px 16px; border-radius: var(--radius-sm); font-weight: 600; font-size: 12.5px; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 2px 8px rgba(198,40,40,0.25); }
        .btn-danger:hover { transform: translateY(-1px); }
        .btn-success { background: linear-gradient(135deg, #00695C, #00897B); color: #FFF; padding: 8px 16px; border-radius: var(--radius-sm); font-weight: 600; font-size: 12.5px; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 2px 8px rgba(0,105,92,0.25); }
        .btn-success:hover { transform: translateY(-1px); }
        .btn-warning { background: linear-gradient(135deg, #F57C00, #FF9800); color: #FFF; padding: 8px 16px; border-radius: var(--radius-sm); font-weight: 600; font-size: 12.5px; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 2px 8px rgba(245,124,0,0.25); }
        .btn-warning:hover { transform: translateY(-1px); }

        /* ===== STATS (Adapted) ===== */
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 20px; }
        .stat-card { background: #fff; border: 1px solid var(--border-light); border-radius: var(--radius-md); padding: 16px; display: flex; align-items: center; gap: 12px; transition: all var(--transition); box-shadow: var(--shadow-sm); }
        .stat-card:hover { box-shadow: var(--shadow-md); transform: translateY(-2px); }
        .stat-icon { width: 42px; height: 42px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 18px; color: #fff; flex-shrink: 0; }
        .stat-label { font-size: 10px; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: .3px; }
        .stat-value { font-size: 1.3rem; font-weight: 800; color: var(--text-dark); line-height: 1.2; }

        /* ===== CARDS ===== */
        .card { border-radius: var(--radius-md); overflow: hidden; border: 1px solid var(--border-light); background: var(--card-bg); margin-bottom: 20px; }
        .card-header { padding: 14px 16px; display: flex; justify-content: space-between; align-items: center; }
        .card-header h3 { font-size: 13px; font-weight: 700; display: flex; align-items: center; gap: 7px; }
        .card-header h3 i { font-size: 15px; }
        .card.ch-blue .card-header { background: linear-gradient(135deg, #1565C0, #1E88E5); color: #FFF; }
        .card.ch-blue .card-header h3 i { color: #FFD54F; }
        .card-body { padding: 0; }
        
        .toolbar { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; padding: 16px; border-bottom: 1px solid var(--border-light); }
        .search-box { position: relative; flex: 1; min-width: 200px; max-width: 360px; }
        .search-box input { width: 100%; height: 38px; border: 1px solid var(--border); border-radius: var(--radius-sm); padding: 0 14px 0 38px; font-size: 13px; color: var(--text-body); background: #fff; outline: none; transition: all var(--transition); }
        .search-box input:focus { border-color: var(--blue-400); box-shadow: 0 0 0 3px rgba(33,150,243,0.12); }
        .search-box i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); font-size: 16px; color: var(--text-muted); }
        .filter-select { height: 38px; border: 1px solid var(--border); border-radius: var(--radius-sm); padding: 0 12px; font-size: 13px; color: var(--text-body); background: #fff; outline: none; }
        .count-label { font-size: 11px; color: var(--text-muted); font-weight: 500; white-space: nowrap; }

        /* ===== TABLE ===== */
        .table-wrap { overflow-x: auto; -webkit-overflow-scrolling: touch; }
        .premium-table { width: 100%; border-collapse: collapse; min-width: 800px; }
        .premium-table th { text-align: left; font-size: 10px; color: var(--text-muted); font-weight: 700; text-transform: uppercase; letter-spacing: 0.4px; padding: 8px 10px; background: #F7F8FA; border-bottom: 2px solid var(--border-light); }
        .premium-table td { padding: 10px; font-size: 12.5px; color: var(--text-body); border-bottom: 1px solid var(--border-light); vertical-align: middle; }
        .premium-table tr:last-child td { border-bottom: none; }
        .premium-table tr:hover td { background: #FAFBFC; }
        .td-bold { font-weight: 600; color: var(--text-dark); }

        /* ===== PILLS ===== */
        .pill { padding: 2px 9px; border-radius: 20px; font-size: 10.5px; font-weight: 600; display: inline-flex; align-items: center; gap: 4px; white-space: nowrap; }
        .pill-green { background: var(--success-bg); color: #006644; }
        .pill-blue { background: var(--info-bg); color: #0747A6; }
        .pill-purple { background: #F3F0FF; color: #403294; }
        .pill-red { background: var(--danger-bg); color: #BF2600; }

        /* ===== ACTION BUTTONS ===== */
        .act-btns { display: flex; gap: 4px; align-items: center; }
        .act-btn {
            width: 30px; height: 30px; border-radius: var(--radius-sm);
            display: flex; align-items: center; justify-content: center;
            font-size: 15px; transition: all var(--transition);
            border: 1px solid var(--border-light); background: var(--card-bg); color: var(--text-muted); cursor: pointer;
        }
        .act-btn:hover { transform: scale(1.08); }
        .act-btn.edit:hover { background: #FFF7E6; color: #B45309; border-color: #FFD54F; }
        .act-btn.del:hover { background: #FFEBE6; color: #DE350B; border-color: #FFCDD2; }
        .act-btn.key:hover { background: #FFF7E6; color: #B45309; border-color: #FFD54F; }
        .act-btn.eye:hover { background: #E3FCEF; color: #00875A; border-color: #A7F3D0; }

        /* ===== MOBILE CARDS ===== */
        .mobile-cards { display: none; flex-direction: column; gap: 12px; padding: 16px; }
        .usr-card { background: var(--card-bg); border-radius: var(--radius-md); border: 1px solid var(--border-light); overflow: hidden; }
        .usr-card-top { padding: 14px; display: flex; gap: 12px; align-items: flex-start; }
        .usr-card-icon { width: 44px; height: 44px; display: flex; align-items: center; justify-content: center; font-size: 18px; font-weight: 700; color: #fff; border-radius: 10px; flex-shrink: 0; }
        .usr-card-info { flex: 1; min-width: 0; }
        .usr-card-name { font-size: 14px; font-weight: 700; color: var(--text-dark); line-height: 1.3; margin-bottom: 2px; }
        .usr-card-sub { font-size: 11px; color: var(--text-muted); font-weight: 500; }
        .usr-card-badges { display: flex; gap: 6px; flex-wrap: wrap; padding: 0 14px 10px; }
        .usr-card-meta { display: flex; gap: 14px; padding: 8px 14px; background: #F7F8FA; border-top: 1px solid var(--border-light); font-size: 11px; color: var(--text-muted); }
        .usr-card-meta span { display: flex; align-items: center; gap: 4px; }
        .usr-card-actions { display: flex; border-top: 1px solid var(--border-light); }
        .usr-card-actions button { flex: 1; display: flex; align-items: center; justify-content: center; gap: 5px; padding: 10px 0; font-size: 10px; font-weight: 600; transition: all 0.12s ease; border: none; background: none; cursor: pointer; }

        /* ===== FORMS ===== */
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .form-grid .fg-full { grid-column: 1 / -1; }
        .fg { display: flex; flex-direction: column; gap: 4px; }
        .fg label { font-size: 11px; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.3px; }
        .fg label .req { color: var(--danger); font-weight: 700; }
        .fg input, .fg select, .fg textarea {
            height: 38px; border: 1px solid var(--border); border-radius: var(--radius-sm);
            padding: 0 12px; font-size: 13px; color: var(--text-body); background: #FFF;
            transition: all var(--transition); outline: none; width: 100%;
        }
        .fg input:focus, .fg select:focus, .fg textarea:focus { border-color: var(--blue-400); box-shadow: 0 0 0 3px rgba(33,150,243,0.12); }
        .fg textarea { height: 70px; padding: 10px 12px; resize: vertical; }

        /* ===== MODAL ===== */
        .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(6,16,31,0.6); backdrop-filter: blur(4px); z-index: 500; align-items: center; justify-content: center; padding: 20px; }
        .modal-overlay.show { display: flex; }
        .modal-box { background: var(--card-bg); border-radius: var(--radius-lg); max-width: 720px; width: 100%; max-height: 90vh; overflow-y: auto; box-shadow: 0 20px 60px rgba(0,0,0,0.25); animation: modalIn 0.25s ease; }
        @keyframes modalIn { from { opacity: 0; transform: scale(0.95) translateY(10px); } to { opacity: 1; transform: scale(1) translateY(0); } }
        .modal-header { padding: 16px 20px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border-light); position: sticky; top: 0; background: var(--card-bg); z-index: 1; }
        .modal-header h3 { font-size: 15px; font-weight: 700; color: var(--text-dark); display: flex; align-items: center; gap: 8px; }
        .modal-header h3 i { font-size: 18px; color: var(--blue-700); }
        .modal-header h3.text-warning { color: #B45309; } i.text-warning { color: #B45309; }
        .modal-header h3.text-success { color: #006644; } i.text-success { color: #006644; }
        .modal-close-btn { width: 32px; height: 32px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 18px; color: var(--text-muted); background: #F7F8FA; border: 1px solid var(--border-light); transition: all var(--transition); }
        .modal-close-btn:hover { background: #FFEBE6; color: var(--danger); border-color: #FFCDD2; }
        .modal-body { padding: 20px; }
        .modal-footer { padding: 14px 20px; display: flex; justify-content: flex-end; gap: 10px; border-top: 1px solid var(--border-light); position: sticky; bottom: 0; background: var(--card-bg); }

        .pwd-section { border-radius: var(--radius-md); padding: 14px; margin-top: 4px; border: 1px solid var(--border-light); }
        .pwd-section-add { background: #E6FFFA; border-color: #B2F5EA; }
        .pwd-section-edit { background: #FFFBEB; border-color: #FBD38D; }
        .pwd-hint { font-size: 11px; color: var(--text-muted); margin-top: 4px; display: flex; align-items: center; gap: 4px; }
        .pwd-strength { height: 4px; border-radius: 2px; margin-top: 6px; background: #E2E8F0; overflow: hidden; }
        .pwd-strength-bar { height: 100%; border-radius: 2px; transition: all 0.3s ease; width: 0; }
        .input-pwd-wrap { position: relative; }
        .input-pwd-wrap input { padding-right: 40px; }
        .pwd-toggle { position: absolute; right: 8px; top: 50%; transform: translateY(-50%); color: var(--text-muted); cursor: pointer; font-size: 16px; transition: color 0.15s; }
        .pwd-toggle:hover { color: var(--blue-600); }

        .pwd-display-box { background: linear-gradient(135deg, #E6FFFA, #F0FFF4); border: 2px solid #68D391; border-radius: var(--radius-md); padding: 14px 16px; position: relative; }
        .pwd-val { font-family: 'Courier New', Courier, monospace; font-size: 1.1rem; font-weight: 700; color: #22543D; letter-spacing: 1.5px; word-break: break-all; user-select: all; }
        .pwd-match { font-size: 11px; margin-top: 4px; font-weight: 600; }

        /* ===== EMPTY STATE ===== */
        .empty-state { text-align: center; padding: 50px 20px; }
        .empty-state i { font-size: 56px; color: var(--border); margin-bottom: 14px; display: block; }
        .empty-state h4 { font-size: 16px; font-weight: 700; color: var(--text-dark); margin-bottom: 4px; }
        .empty-state p { font-size: 13px; color: var(--text-muted); }

        /* ===== AVATAR HELPERS ===== */
        .usr-av { width: 34px; height: 34px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 12px; color: #fff; flex-shrink: 0; }
        .av-admin { background: linear-gradient(135deg, #E53E3E, #FC8181); }
        .av-panitia { background: linear-gradient(135deg, #3182CE, #63B3ED); }
        .av-kepsek { background: linear-gradient(135deg, #805AD5, #B794F4); }

        /* ===== FOOTER ===== */
        .app-footer {
            height: var(--footer-h); background: #F7F8FA; border-top: 1px solid var(--border-light);
            display: flex; align-items: center; justify-content: space-between;
            padding: 0 20px; font-size: 10px; color: var(--text-light); flex-shrink: 0;
        }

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
            .stats-grid { grid-template-columns: repeat(2, 1fr); gap: 10px; }
        }
        @media (max-width: 480px) {
            .dashboard-content { padding: 10px; padding-bottom: 72px; }
            .app-footer { flex-direction: column; height: auto; padding: 6px 12px; gap: 2px; align-items: center; }
            .stats-grid { gap: 8px; }
            .stat-card { padding: 12px; gap: 8px; }
        }
    </style>
</head>
<body>

    <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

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
                <div class="menu-item"><a href="ttd_kepsek" class="menu-link"><i class="ph ph-signature menu-icon"></i><span class="menu-text">TTD Kepsek</span></a></div>
            </div>

            <div class="menu-section">
                <div class="menu-section-label">Sistem</div>
                <div class="menu-item"><a href="user" class="menu-link active"><i class="ph ph-users-three menu-icon"></i><span class="menu-text">Kelola User</span></a></div>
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
            <a href="logout.php" class="sf-logout" aria-label="Keluar" onclick="return confirm('Anda yakin ingin keluar?')"><i class="ph ph-sign-out"></i></a>
        </div>
    </aside>

    <!-- ===== MAIN ===== -->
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
                <div class="breadcrumb"><i class="ph ph-house"></i> E-SPMB <i class="ph ph-caret-right"></i> Manajemen User <i class="ph ph-caret-right"></i> <b>Kelola User</b></div>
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
                    <h2>Kelola User Login</h2>
                    <p>Manajemen User &mdash; <span>Kelola akun pengguna sistem</span></p>
                </div>
                <div class="header-actions">
                    <button class="btn-outline" onclick="window.location.href=window.location.pathname"><i class="ph ph-arrows-clockwise"></i> <span>Segarkan</span></button>
                    <button class="btn-primary" onclick="openAddUser()"><i class="ph ph-plus"></i> <span>Tambah User</span></button>
                </div>
            </div>

            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon" style="background:linear-gradient(135deg,#6366f1,#4f46e5);"><i class="ph ph-users"></i></div>
                    <div><div class="stat-label">Total User</div><div class="stat-value"><?= $totalUser ?></div></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="background:linear-gradient(135deg,#dc2626,#ef4444);"><i class="ph ph-shield-check"></i></div>
                    <div><div class="stat-label">Admin</div><div class="stat-value"><?= $totalAdmin ?></div></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="background:linear-gradient(135deg,#2563eb,#3b82f6);"><i class="ph ph-user-check"></i></div>
                    <div><div class="stat-label">Panitia</div><div class="stat-value"><?= $totalPanitia ?></div></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="background:linear-gradient(135deg,#7c3aed,#8b5cf6);"><i class="ph ph-chalkboard-teacher"></i></div>
                    <div><div class="stat-label">Kepala Sekolah</div><div class="stat-value"><?= $totalKepsek ?></div></div>
                </div>
            </div>

            <!-- Table Card -->
            <div class="card ch-blue">
                <div class="card-header">
                    <h3><i class="ph ph-users-three"></i> Data User Login</h3>
                    <span style="font-size:12px;color:rgba(255,255,255,0.7);font-weight:500"><?= $totalUser ?> data</span>
                </div>
                <div class="card-body">
                    <!-- Toolbar -->
                    <div class="toolbar">
                        <div class="search-box">
                            <i class="ph ph-magnifying-glass"></i>
                            <input type="text" id="searchUser" placeholder="Cari nama, username..." onkeyup="filterTable()">
                        </div>
                        <select class="filter-select" id="filterLevel" onchange="filterTable()">
                            <option value="">Semua Level</option>
                            <option value="admin">Admin</option>
                            <option value="panitia">Panitia</option>
                            <option value="kepsek">Kepala Sekolah</option>
                        </select>
                        <span class="count-label" id="countUser"></span>
                    </div>

                    <!-- Desktop Table -->
                    <div class="table-wrap">
                    <?php if($dataUser && $dataUser->num_rows > 0): ?>
                    <table class="premium-table" id="tableUser">
                        <thead><tr>
                            <th style="width:40px">No</th>
                            <th>User</th>
                            <th>Username</th>
                            <th>Level</th>
                            <th>Tanggal Dibuat</th>
                            <th style="width:180px">Aksi</th>
                        </tr></thead>
                        <tbody>
                        <?php $no=1; while($r=$dataUser->fetch_assoc()):
                            $isSelf = ($currentUserId > 0 && $r['id_user'] == $currentUserId);
                            $initials = strtoupper(substr($r['nama_lengkap'], 0, 1));
                            $avClass = 'av-' . $r['level'];
                            $lvlLabel = $r['level'] === 'kepsek' ? 'Kepala Sekolah' : ucfirst($r['level']);
                            
                            if($r['level']=='admin') $pillClass = 'pill-red';
                            elseif($r['level']=='panitia') $pillClass = 'pill-blue';
                            else $pillClass = 'pill-purple';
                        ?>
                        <tr data-level="<?= htmlspecialchars($r['level']) ?>" data-search="<?= strtolower(htmlspecialchars($r['nama_lengkap'].' '.$r['username'])) ?>">
                            <td style="text-align:center;font-weight:600;color:var(--text-muted)"><?= $no++ ?></td>
                            <td>
                                <div style="display:flex;align-items:center;gap:10px">
                                    <div class="usr-av <?= $avClass ?>"><?= $initials ?></div>
                                    <div>
                                        <div class="td-bold"><?= htmlspecialchars($r['nama_lengkap']) ?> <?= $isSelf ? '<span class="pill pill-green" style="font-size:9px;margin-left:4px">Anda</span>' : '' ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><code style="font-size:.82rem;background:#F7F8FA;padding:3px 8px;border-radius:4px;"><?= htmlspecialchars($r['username']) ?></code></td>
                            <td><span class="pill <?= $pillClass ?>"><?= $lvlLabel ?></span></td>
                            <td><span style="font-size:12px;color:var(--text-muted)"><i class="ph ph-calendar" style="font-size:13px;margin-right:3px"></i><?= date('d M Y, H:i', strtotime($r['created_at'])) ?></span></td>
                            <td><div class="act-btns">
                                <!-- PERBAIKAN: Menggunakan addslashes untuk parameter string di onclick -->
                                <button class="act-btn eye" onclick="viewPassword(<?= $r['id_user'] ?>, '<?= addslashes($r['nama_lengkap']) ?>')" title="Lihat Password"><i class="ph ph-eye"></i></button>
                                <button class="act-btn edit" onclick="editUser(<?= $r['id_user'] ?>)" title="Edit User"><i class="ph ph-pencil-simple"></i></button>
                                <button class="act-btn key" onclick="resetPassword(<?= $r['id_user'] ?>, '<?= addslashes($r['nama_lengkap']) ?>')" title="Reset Password"><i class="ph ph-key"></i></button>
                                <?php if(!$isSelf): ?>
                                <button class="act-btn del" onclick="hapusUser(<?= $r['id_user'] ?>, '<?= addslashes($r['nama_lengkap']) ?>')" title="Hapus User"><i class="ph ph-trash-simple"></i></button>
                                <?php endif; ?>
                            </div></td>
                        </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <div class="empty-state"><i class="ph ph-users"></i><h4>Data Kosong</h4><p>Belum ada data user. Klik "Tambah User" untuk menambahkan.</p></div>
                    <?php endif; ?>
                    </div>

                    <!-- Mobile Cards -->
                    <div class="mobile-cards" id="mobileCardList">
                    <?php if($dataUser && $dataUser->num_rows > 0):
                        $dataUser->data_seek(0);
                        while($r=$dataUser->fetch_assoc()):
                            $isSelf = ($currentUserId > 0 && $r['id_user'] == $currentUserId);
                            $initials = strtoupper(substr($r['nama_lengkap'], 0, 1));
                            $avClass = 'av-' . $r['level'];
                            $lvlLabel = $r['level'] === 'kepsek' ? 'Kepala Sekolah' : ucfirst($r['level']);
                            if($r['level']=='admin') $pillClass = 'pill-red';
                            elseif($r['level']=='panitia') $pillClass = 'pill-blue';
                            else $pillClass = 'pill-purple';
                    ?>
                        <div class="usr-card" data-level="<?= htmlspecialchars($r['level']) ?>" data-search="<?= strtolower(htmlspecialchars($r['nama_lengkap'].' '.$r['username'])) ?>">
                            <div class="usr-card-top">
                                <div class="usr-card-icon <?= $avClass ?>"><?= $initials ?></div>
                                <div class="usr-card-info">
                                    <div class="usr-card-name"><?= htmlspecialchars($r['nama_lengkap']) ?> <?= $isSelf ? '<span class="pill pill-green" style="font-size:8px">Anda</span>' : '' ?></div>
                                    <div class="usr-card-sub">@<?= htmlspecialchars($r['username']) ?></div>
                                </div>
                            </div>
                            <div class="usr-card-badges">
                                <span class="pill <?= $pillClass ?>"><?= $lvlLabel ?></span>
                                <span style="font-size:10px;color:var(--text-muted)"><i class="ph ph-calendar" style="font-size:11px"></i> <?= date('d M Y', strtotime($r['created_at'])) ?></span>
                            </div>
                            <div class="usr-card-actions">
                                <!-- PERBAIKAN: Menggunakan addslashes -->
                                <button onclick="viewPassword(<?= $r['id_user'] ?>, '<?= addslashes($r['nama_lengkap']) ?>')" style="color:#00875A"><i class="ph ph-eye"></i> Lihat</button>
                                <button onclick="editUser(<?= $r['id_user'] ?>)" style="color:#B45309"><i class="ph ph-pencil-simple"></i> Edit</button>
                                <button onclick="resetPassword(<?= $r['id_user'] ?>, '<?= addslashes($r['nama_lengkap']) ?>')" style="color:#B45309"><i class="ph ph-key"></i> Reset</button>
                                <?php if(!$isSelf): ?>
                                <button onclick="hapusUser(<?= $r['id_user'] ?>, '<?= addslashes($r['nama_lengkap']) ?>')" style="color:#DE350B"><i class="ph ph-trash-simple"></i> Hapus</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endwhile; endif; ?>
                    </div>
                </div>
            </div>
        </section>

        <footer class="app-footer">
            <div class="footer-left"><span style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis">Hak Cipta &copy; <?= date('Y') ?> Panitia PPDB</span></div>
            <div class="footer-right"><span style="color:var(--success);font-weight:600;display:flex;align-items:center;gap:4px"><i class="ph-fill ph-shield-check" style="font-size:12px"></i> Terlindungi</span><span style="font-weight:600;color:var(--text-muted);margin-left:12px">E-SPMB v2.0</span></div>
        </footer>
    </div>

    <!-- ==================== MODAL TAMBAH/EDIT USER ==================== -->
    <div class="modal-overlay" id="userModal">
        <div class="modal-box" style="max-width:640px">
            <div class="modal-header">
                <h3><i class="ph ph-user-plus"></i> <span id="judulModal">Tambah User Baru</span></h3>
                <button class="modal-close-btn" onclick="closeModal('userModal')"><i class="ph ph-x"></i></button>
            </div>
            <form method="POST" action="" id="formUser">
                <input type="hidden" name="id_user" id="u_id">
                <div class="modal-body">
                    <div class="form-grid">
                        <div class="fg fg-full">
                            <label>Nama Lengkap <span class="req">*</span></label>
                            <input type="text" name="nama_lengkap" id="u_nama" placeholder="Masukkan nama lengkap" required>
                        </div>
                        <div class="fg">
                            <label>Username <span class="req">*</span></label>
                            <input type="text" name="username" id="u_username" placeholder="Minimal 4 karakter" required minlength="4" autocomplete="off">
                            <div style="font-size:10px;color:var(--text-muted);margin-top:2px">Username digunakan untuk login.</div>
                        </div>
                        <div class="fg">
                            <label>Level / Hak Akses <span class="req">*</span></label>
                            <select name="level" id="u_level" required>
                                <option value="">-- Pilih Level --</option>
                                <option value="admin">Admin</option>
                                <option value="panitia">Panitia</option>
                                <option value="kepsek">Kepala Sekolah</option>
                            </select>
                        </div>

                        <!-- Password: Tambah -->
                        <div class="fg fg-full" id="sectionPasswordTambah">
                            <div class="pwd-section pwd-section-add">
                                <label style="font-size:11px;font-weight:600;color:#006644;text-transform:uppercase;letter-spacing:.3px;margin-bottom:8px;display:flex;align-items:center;gap:4px"><i class="ph ph-lock"></i> Password *</label>
                                <div class="fg" style="gap:2px">
                                    <div class="input-pwd-wrap">
                                        <input type="password" name="password" id="u_password" placeholder="Minimal 6 karakter" required minlength="6">
                                        <span class="pwd-toggle" onclick="togglePass('u_password','iconPass1')"><i class="ph ph-eye" id="iconPass1"></i></span>
                                    </div>
                                    <div class="pwd-strength"><div class="pwd-strength-bar" id="strengthBar1"></div></div>
                                    <div id="strengthText1" style="font-size:10px;margin-top:2px"></div>
                                </div>
                                <label style="font-size:11px;font-weight:600;color:#006644;text-transform:uppercase;letter-spacing:.3px;margin-top:12px;margin-bottom:8px;display:flex;align-items:center;gap:4px"><i class="ph ph-lock"></i> Konfirmasi Password *</label>
                                <div class="fg" style="gap:2px">
                                    <div class="input-pwd-wrap">
                                        <input type="password" name="konfirmasi_password" id="u_konfirmasi" placeholder="Ulangi password" required minlength="6">
                                        <span class="pwd-toggle" onclick="togglePass('u_konfirmasi','iconPass2')"><i class="ph ph-eye" id="iconPass2"></i></span>
                                    </div>
                                    <div id="matchInfo" class="pwd-match"></div>
                                </div>
                                <div class="pwd-hint" style="color:#006644"><i class="ph ph-info"></i> Password akan di-hash otomatis (bcrypt) dan aman tersimpan di database.</div>
                            </div>
                        </div>

                        <!-- Password: Edit -->
                        <div class="fg fg-full" id="sectionPasswordEdit" style="display:none">
                            <div class="pwd-section pwd-section-edit">
                                <label style="font-size:11px;font-weight:600;color:#975600;text-transform:uppercase;letter-spacing:.3px;margin-bottom:8px;display:flex;align-items:center;gap:4px"><i class="ph ph-key"></i> Password Baru (Opsional)</label>
                                <div class="fg" style="gap:2px">
                                    <div class="input-pwd-wrap">
                                        <input type="password" name="password_baru" id="u_password_baru" placeholder="Kosongkan jika tidak ingin mengubah password" minlength="6">
                                        <span class="pwd-toggle" onclick="togglePass('u_password_baru','iconPass3')"><i class="ph ph-eye" id="iconPass3"></i></span>
                                    </div>
                                    <div class="pwd-strength"><div class="pwd-strength-bar" id="strengthBar2"></div></div>
                                    <div id="strengthText2" style="font-size:10px;margin-top:2px"></div>
                                </div>
                                <div class="pwd-hint" style="color:#975600"><i class="ph ph-info"></i> Kosongkan jika tidak ingin mengubah password.</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-outline" onclick="closeModal('userModal')"><i class="ph ph-x"></i> Batal</button>
                    <button type="submit" name="simpan_user" id="u_btn" class="btn-primary"><i class="ph ph-floppy-disk"></i> <span id="u_btn_text">Simpan</span></button>
                </div>
            </form>
        </div>
    </div>

    <!-- ==================== MODAL RESET PASSWORD ==================== -->
    <div class="modal-overlay" id="resetModal">
        <div class="modal-box" style="max-width:480px">
            <div class="modal-header" style="background:linear-gradient(135deg,#F59E0B,#F6AD55)">
                <h3 style="color:#FFF"><i class="ph ph-key"></i> Reset Password</h3>
                <button class="modal-close-btn" onclick="closeModal('resetModal')"><i class="ph ph-x"></i></button>
            </div>
            <form method="POST" action="" id="formReset">
                <input type="hidden" name="id_user" id="r_id">
                <input type="hidden" name="nama_lengkap" id="r_nama_hidden">
                <input type="hidden" name="username" id="r_username_hidden">
                <input type="hidden" name="level" id="r_level_hidden">
                <div class="modal-body">
                    <div style="background:#FFFBEB;border:1px solid #FBD38D;border-radius:8px;padding:12px 14px;margin-bottom:16px;display:flex;align-items:center;gap:8px;font-size:13px;color:#975600">
                        <i class="ph ph-warning" style="font-size:18px;color:#DD6B20"></i>
                        Anda akan mereset password user: <strong id="r_nama"></strong>
                    </div>
                    <div class="fg" style="margin-bottom:14px">
                        <label>Password Baru <span class="req">*</span></label>
                        <div class="input-pwd-wrap">
                            <input type="password" name="password_baru" id="r_password" placeholder="Minimal 6 karakter" required minlength="6">
                            <span class="pwd-toggle" onclick="togglePass('r_password','iconPassReset')"><i class="ph ph-eye" id="iconPassReset"></i></span>
                        </div>
                        <div class="pwd-strength"><div class="pwd-strength-bar" id="strengthBar3"></div></div>
                        <div id="strengthText3" style="font-size:10px;margin-top:2px"></div>
                    </div>
                    <div class="fg">
                        <label>Konfirmasi Password Baru <span class="req">*</span></label>
                        <div class="input-pwd-wrap">
                            <input type="password" id="r_konfirmasi" placeholder="Ulangi password baru" required minlength="6">
                            <span class="pwd-toggle" onclick="togglePass('r_konfirmasi','iconPassReset2')"><i class="ph ph-eye" id="iconPassReset2"></i></span>
                        </div>
                        <div id="matchInfoReset" class="pwd-match"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-outline" onclick="closeModal('resetModal')"><i class="ph ph-x"></i> Batal</button>
                    <button type="submit" name="edit_user" class="btn-warning"><i class="ph ph-key"></i> Reset Password</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ==================== MODAL LIHAT PASSWORD ASLI ==================== -->
    <div class="modal-overlay" id="viewPwdModal">
        <div class="modal-box" style="max-width:480px">
            <div class="modal-header" style="background:linear-gradient(135deg,#00897B,#26A69A)">
                <h3 style="color:#FFF"><i class="ph ph-eye"></i> Lihat Password Asli</h3>
                <button class="modal-close-btn" onclick="closeModal('viewPwdModal')"><i class="ph ph-x"></i></button>
            </div>
            <div class="modal-body">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:16px">
                    <div>
                        <div style="font-size:10px;font-weight:600;color:var(--text-muted);text-transform:uppercase;letter-spacing:.3px;margin-bottom:2px">Nama User</div>
                        <div id="lp_nama" style="font-size:14px;font-weight:600;color:var(--text-dark)"></div>
                    </div>
                    <div>
                        <div style="font-size:10px;font-weight:600;color:var(--text-muted);text-transform:uppercase;letter-spacing:.3px;margin-bottom:2px">Username</div>
                        <div id="lp_username" style="font-size:14px"></div>
                    </div>
                </div>
                <div style="font-size:10px;font-weight:600;color:var(--text-muted);text-transform:uppercase;letter-spacing:.3px;margin-bottom:6px;display:flex;align-items:center;gap:4px"><i class="ph ph-lock"></i> Password Asli</div>
                <div class="pwd-display-box" style="margin-bottom:14px">
                    <div style="display:flex;align-items:center;gap:8px">
                        <span class="pwd-val" id="lp_password_masked">••••••••</span>
                        <span class="pwd-val" id="lp_password_visible" style="display:none"></span>
                        <button type="button" style="margin-left:auto;background:rgba(0,102,68,.1);color:#006644;border-radius:6px;padding:4px 10px;font-size:13px;cursor:pointer" onclick="togglePlainPassword()" title="Tampilkan/Sembunyikan">
                            <i class="ph ph-eye" id="iconPassLihat"></i>
                        </button>
                    </div>
                </div>
                <button type="button" class="btn-success" style="width:100%;justify-content:center" onclick="copyPassword()">
                    <i class="ph ph-clipboard"></i> Salin Password
                </button>
                <div style="background:#E3F2FD;border:1px solid #BBDEFB;border-radius:8px;padding:10px 14px;margin-top:14px;font-size:12px;color:#0D47A1;display:flex;align-items:flex-start;gap:8px">
                    <i class="ph ph-info" style="font-size:16px;flex-shrink:0;margin-top:1px"></i>
                    <span>Ini adalah password asli saat user dibuat atau terakhir kali diubah/reset. Password di database tetap tersimpan dalam bentuk <strong>hash (bcrypt)</strong> yang aman.</span>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-outline" onclick="closeModal('viewPwdModal')"><i class="ph ph-x"></i> Tutup</button>
            </div>
        </div>
    </div>

    <script>
    // ==========================================
    // SIDEBAR & UI
    // ==========================================
    function toggleSidebar(){
        document.getElementById('sidebar').classList.toggle('open');
        document.getElementById('sidebarOverlay').classList.toggle('show');
    }
    function toggleFullscreen(){
        if(!document.fullscreenElement)document.documentElement.requestFullscreen().catch(function(){});
        else document.exitFullscreen();
    }

    function openModal(id){
        document.getElementById(id).classList.add('show');
        document.body.style.overflow='hidden';
    }
    function closeModal(id){
        document.getElementById(id).classList.remove('show');
        document.body.style.overflow='';
    }
    document.querySelectorAll('.modal-overlay').forEach(function(ov){
        ov.addEventListener('click',function(e){
            if(e.target===ov){
                ov.classList.remove('show');
                document.body.style.overflow='';
            }
        });
    });

    // ==========================================
    // FILTER & SEARCH
    // ==========================================
    function filterTable(){
        const search=document.getElementById('searchUser').value.toLowerCase();
        const filterLevel=document.getElementById('filterLevel').value;
        const rows=document.querySelectorAll('#tableUser tbody tr');
        const cards=document.querySelectorAll('#mobileCardList .usr-card');
        let visible=0,total=0;
        rows.forEach(function(row){
            total++;
            const rowData=row.getAttribute('data-search')||'';
            const rowLevel=row.getAttribute('data-level')||'';
            let show=true;
            if(search&&!rowData.includes(search))show=false;
            if(filterLevel&&rowLevel!==filterLevel)show=false;
            row.style.display=show?'':'none';
            if(show)visible++;
        });
        let cardVisible=0,cardTotal=0;
        cards.forEach(function(card){
            cardTotal++;
            const cSearch=card.getAttribute('data-search')||'';
            const cLevel=card.getAttribute('data-level')||'';
            let show=true;
            if(search&&!cSearch.includes(search))show=false;
            if(filterLevel&&cLevel!==filterLevel)show=false;
            card.style.display=show?'':'none';
            if(show)cardVisible++;
        });
        const dispTotal=total>0?total:cardTotal;
        const dispVisible=total>0?visible:cardVisible;
        document.getElementById('countUser').textContent='Menampilkan '+dispVisible+' dari '+dispTotal;
    }
    document.addEventListener('DOMContentLoaded',function(){filterTable()});

    // ==========================================
    // PASSWORD TOGGLE
    // ==========================================
    function togglePass(inputId,iconId){
        const input=document.getElementById(inputId);
        const icon=document.getElementById(iconId);
        if(input.type==='password'){input.type='text';icon.className='ph ph-eye-slash'}
        else{input.type='password';icon.className='ph ph-eye'}
    }

    // ==========================================
    // PASSWORD STRENGTH & MATCH
    // ==========================================
    function checkStrength(password,barId,textId){
        const bar=document.getElementById(barId);
        const text=document.getElementById(textId);
        if(!bar||!text)return;
        let score=0;
        if(password.length>=6)score++;
        if(password.length>=10)score++;
        if(/[a-z]/.test(password)&&/[A-Z]/.test(password))score++;
        if(/[0-9]/.test(password))score++;
        if(/[^a-zA-Z0-9]/.test(password))score++;
        const levels=[
            {width:'0%',color:'#E2E8F0',text:''},
            {width:'20%',color:'#E53E3E',text:'Sangat Lemah'},
            {width:'40%',color:'#DD6B20',text:'Lemah'},
            {width:'60%',color:'#D69E2E',text:'Cukup'},
            {width:'80%',color:'#38A169',text:'Kuat'},
            {width:'100%',color:'#006644',text:'Sangat Kuat'}
        ];
        const level=levels[score]||levels[0];
        bar.style.width=level.width;
        bar.style.background=level.color;
        text.textContent=password.length>0?level.text:'';
        text.style.color=level.color;
    }

    document.getElementById('u_password')?.addEventListener('input',function(){
        checkStrength(this.value,'strengthBar1','strengthText1');checkMatch();
    });
    document.getElementById('u_konfirmasi')?.addEventListener('input',checkMatch);
    document.getElementById('u_password_baru')?.addEventListener('input',function(){
        checkStrength(this.value,'strengthBar2','strengthText2');
    });
    document.getElementById('r_password')?.addEventListener('input',function(){
        checkStrength(this.value,'strengthBar3','strengthText3');checkMatchReset();
    });
    document.getElementById('r_konfirmasi')?.addEventListener('input',checkMatchReset);

    function checkMatch(){
        const pass=document.getElementById('u_password').value;
        const konfirmasi=document.getElementById('u_konfirmasi').value;
        const info=document.getElementById('matchInfo');
        if(konfirmasi.length===0){info.textContent='';return}
        if(pass===konfirmasi){info.textContent='✓ Password cocok';info.style.color='#006644'}
        else{info.textContent='✗ Password tidak cocok';info.style.color='#E53E3E'}
    }
    function checkMatchReset(){
        const pass=document.getElementById('r_password').value;
        const konfirmasi=document.getElementById('r_konfirmasi').value;
        const info=document.getElementById('matchInfoReset');
        if(konfirmasi.length===0){info.textContent='';return}
        if(pass===konfirmasi){info.textContent='✓ Password cocok';info.style.color='#006644'}
        else{info.textContent='✗ Password tidak cocok';info.style.color='#E53E3E'}
    }

    // ==========================================
    // USER LOGIC (ADD/EDIT/RESET/VIEW)
    // ==========================================
    function openAddUser(){
        document.getElementById('formUser').reset();
        document.getElementById('u_id').value='';
        document.getElementById('judulModal').textContent='Tambah User Baru';
        document.getElementById('sectionPasswordTambah').style.display='block';
        document.getElementById('sectionPasswordEdit').style.display='none';
        document.getElementById('u_password').setAttribute('required','');
        document.getElementById('u_konfirmasi').setAttribute('required','');
        document.getElementById('u_btn').name='simpan_user';
        document.getElementById('u_btn_text').textContent='Simpan';
        resetStrengthBars();
        openModal('userModal');
    }

    function editUser(id){
        Swal.fire({title:'Memuat...',didOpen:()=>Swal.showLoading()});
        fetch('user.php?get_user='+id)
            .then(function(r){return r.json()})
            .then(function(d){
                Swal.close();
                if(d.error)return Swal.fire('Gagal',d.error,'error');
                document.getElementById('formUser').reset();
                document.getElementById('u_id').value=d.id_user;
                document.getElementById('u_nama').value=d.nama_lengkap;
                document.getElementById('u_username').value=d.username;
                document.getElementById('u_level').value=d.level;
                document.getElementById('judulModal').textContent='Edit Data User';
                document.getElementById('sectionPasswordTambah').style.display='none';
                document.getElementById('sectionPasswordEdit').style.display='block';
                document.getElementById('u_password').removeAttribute('required');
                document.getElementById('u_konfirmasi').removeAttribute('required');
                document.getElementById('u_btn').name='edit_user';
                document.getElementById('u_btn_text').textContent='Update';
                resetStrengthBars();
                openModal('userModal');
            })
            .catch(function(){Swal.close();Swal.fire('Error','Gagal mengambil data.','error')});
    }

    function resetPassword(id,nama){
        Swal.fire({title:'Memuat...',didOpen:()=>Swal.showLoading()});
        fetch('user.php?get_user='+id)
            .then(function(r){return r.json()})
            .then(function(d){
                Swal.close();
                if(d.error)return Swal.fire('Gagal',d.error,'error');
                document.getElementById('formReset').reset();
                document.getElementById('r_id').value=d.id_user;
                document.getElementById('r_nama_hidden').value=d.nama_lengkap;
                document.getElementById('r_username_hidden').value=d.username;
                document.getElementById('r_level_hidden').value=d.level;
                document.getElementById('r_nama').textContent=d.nama_lengkap;
                resetStrengthBars();
                openModal('resetModal');
            })
            .catch(function(){Swal.close();Swal.fire('Error','Gagal mengambil data.','error')});
    }

    function resetStrengthBars(){
        ['strengthBar1','strengthBar2','strengthBar3'].forEach(function(id){
            var el=document.getElementById(id);if(el)el.style.width='0%';
        });
        ['strengthText1','strengthText2','strengthText3','matchInfo','matchInfoReset'].forEach(function(id){
            var el=document.getElementById(id);if(el)el.textContent='';
        });
    }

    let currentPlainPassword='';
    function viewPassword(id,nama){
        Swal.fire({title:'Memuat...',text:'Mengambil data password...',allowOutsideClick:false,showConfirmButton:false,didOpen:()=>Swal.showLoading()});
        fetch('user.php?get_plain_password='+id)
            .then(function(r){return r.json()})
            .then(function(d){
                Swal.close();
                if(d.error){Swal.fire('Gagal',d.error,'error');return}
                document.getElementById('lp_nama').textContent=d.nama_lengkap;
                document.getElementById('lp_username').innerHTML='<code style="font-size:.82rem;background:#F7F8FA;padding:3px 8px;border-radius:4px">'+d.username+'</code>';
                var pwd=d.password_plain;
                if(pwd&&pwd.length>0){
                    currentPlainPassword=pwd;
                    document.getElementById('lp_password_masked').textContent='••••••••';
                    document.getElementById('lp_password_masked').style.display='';
                    document.getElementById('lp_password_visible').style.display='none';
                    document.getElementById('lp_password_visible').textContent='';
                    document.getElementById('iconPassLihat').className='ph ph-eye';
                }else{
                    currentPlainPassword='';
                    document.getElementById('lp_password_masked').textContent='Tidak tersedia';
                    document.getElementById('lp_password_masked').style.display='';
                    document.getElementById('lp_password_visible').style.display='none';
                    document.getElementById('iconPassLihat').className='ph ph-eye';
                }
                openModal('viewPwdModal');
            })
            .catch(function(){Swal.close();Swal.fire('Error','Gagal mengambil data password.','error')});
    }

    function togglePlainPassword(){
        var masked=document.getElementById('lp_password_masked');
        var visible=document.getElementById('lp_password_visible');
        var icon=document.getElementById('iconPassLihat');
        if(currentPlainPassword===''){Swal.fire('Info','Password asli tidak tersedia.','info');return}
        if(visible.style.display==='none'){
            visible.textContent=currentPlainPassword;
            visible.style.display='';
            masked.style.display='none';
            icon.className='ph ph-eye-slash';
        }else{
            visible.style.display='none';
            visible.textContent='';
            masked.style.display='';
            masked.textContent='••••••••';
            icon.className='ph ph-eye';
        }
    }

    function copyPassword(){
        if(currentPlainPassword===''){Swal.fire('Gagal','Tidak ada password.','warning');return}
        navigator.clipboard.writeText(currentPlainPassword).then(function(){
            Swal.fire({title:'Disalin!',text:'Password berhasil disalin.',icon:'success',timer:2000,showConfirmButton:false,timerProgressBar:true});
        }).catch(function(){
            var ta=document.createElement('textarea');ta.value=currentPlainPassword;ta.style.position='fixed';ta.style.left='-9999px';
            document.body.appendChild(ta);ta.focus();ta.select();
            try{document.execCommand('copy');Swal.fire({title:'Disalin!',text:'Password berhasil disalin.',icon:'success',timer:2000,showConfirmButton:false,timerProgressBar:true})}
            catch(e){Swal.fire('Gagal','Tidak dapat menyalin.','error')}
            document.body.removeChild(ta);
        });
    }

    function hapusUser(id,nama){
        Swal.fire({
            title:'Hapus User?',
            html:'Anda yakin ingin menghapus user <strong>'+nama+'</strong>?<br><small style="color:#DE350B">Tindakan ini tidak dapat dibatalkan!</small>',
            icon:'warning',
            showCancelButton:true,
            confirmButtonColor:'#E53E3E',
            cancelButtonColor:'#6B778C',
            confirmButtonText:'Ya, Hapus',
            cancelButtonText:'Batal',
            reverseButtons:true
        }).then(function(r){
            if(r.isConfirmed)window.location.href='user.php?hapus_user='+id;
        });
    }

    document.getElementById('formUser')?.addEventListener('submit',function(e){
        var mode=document.getElementById('u_btn').name;
        if(mode==='simpan_user'){
            var pass=document.getElementById('u_password').value;
            var konfirmasi=document.getElementById('u_konfirmasi').value;
            if(pass!==konfirmasi){e.preventDefault();Swal.fire('Gagal','Konfirmasi password tidak cocok!','error')}
        }
    });
    document.getElementById('formReset')?.addEventListener('submit',function(e){
        var pass=document.getElementById('r_password').value;
        var konfirmasi=document.getElementById('r_konfirmasi').value;
        if(pass!==konfirmasi){e.preventDefault();Swal.fire('Gagal','Konfirmasi password tidak cocok!','error')}
    });

    document.addEventListener('keydown',function(e){
        if(e.key==='Escape'){
            document.querySelectorAll('.modal-overlay.show').forEach(function(m){m.classList.remove('show')});
            document.body.style.overflow='';
            document.getElementById('sidebar').classList.remove('open');
            document.getElementById('sidebarOverlay').classList.remove('show');
        }
    });

    // ==========================================
    // ALERT NOTIFICATIONS (PERBAIKAN PENTING)
    // ==========================================
    <?php if (!empty($alert)): ?>
        <?php 
            // Gunakan json_encode agar string dengan tanda kutip tidak merusak JS
            $swalIcon = ($alert === 'user_success') ? 'success' : 'error';
            $swalTitle = ($alert === 'user_success') ? 'Berhasil!' : 'Gagal!';
            $swalText = ($alert === 'user_success') ? 'Data user berhasil disimpan.' : (empty($alertMsg) ? 'Terjadi kesalahan.' : $alertMsg);
            $swalColor = ($alert === 'user_success') ? '#1565C0' : '#E53E3E';
        ?>
        Swal.fire({
            icon: '<?= $swalIcon ?>',
            title: '<?= $swalTitle ?>',
            text: <?= json_encode($swalText) ?>, 
            confirmButtonColor: '<?= $swalColor ?>',
            timer: 3000,
            timerProgressBar: true
        }).then(function() {
            <?php if($alert !== 'user_error'): ?>
            window.history.replaceState({}, document.title, window.location.pathname);
            <?php endif; ?>
        });
    <?php endif; ?>

    var urlParams=new URLSearchParams(window.location.search);
    if(urlParams.has('akses')&&urlParams.get('akses')==='ditolak'){
        Swal.fire({icon:'error',title:'Akses Ditolak!',text:'Anda tidak memiliki hak akses.',confirmButtonColor:'#1565C0',confirmButtonText:'Mengerti'});
        window.history.replaceState({},document.title,window.location.pathname);
    }
    </script>
</body>
</html>