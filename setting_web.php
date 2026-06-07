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

function getUserInitials($name) {
    $words = explode(' ', $name);
    $initials = '';
    foreach ($words as $w) { $initials .= strtoupper($w[0]); }
    return substr($initials, 0, 2);
}

 $sekolahPertama = $koneksi->query("SELECT * FROM data_sekolah ORDER BY id_sekolah ASC LIMIT 1");
if ($sekolahPertama->num_rows > 0) {
    $sp = $sekolahPertama->fetch_assoc();
    $namaSekolah = $sp['nama_sekolah']; $npsnSekolah = $sp['npsn']; $akreditasiSekolah = $sp['status_akreditasi'];
    $logoPath = !empty($sp['logo_sekolah']) && file_exists('logo_sekolah/' . $sp['logo_sekolah']) ? 'logo_sekolah/' . htmlspecialchars($sp['logo_sekolah']) : '';
} else {
    $namaSekolah = "Belum Ada Data"; $npsnSekolah = "-"; $akreditasiSekolah = "-"; $logoPath = "";
}

// ==========================================
// === PROSES CRUD WEB SETTINGS ===
// ==========================================
 $alert = '';

// --- 1. PROFIL SEKOLAH WEB ---
if (isset($_POST['simpan_profil'])) {
    $nama_sekolah = $koneksi->real_escape_string($_POST['nama_sekolah']);
    $alamat = $koneksi->real_escape_string($_POST['alamat']);
    $telepon = $koneksi->real_escape_string($_POST['telepon']);
    $email = $koneksi->real_escape_string($_POST['email']);
    $nama_kepsek = $koneksi->real_escape_string($_POST['nama_kepsek']);
    $sambutan_kepsek = $koneksi->real_escape_string($_POST['sambutan_kepsek']);
    $tahun_ajaran = $koneksi->real_escape_string($_POST['tahun_ajaran']);
    $id_profil = (int)$_POST['id_profil'];

    $logo_sekolah_web = $_POST['old_logo_sekolah_web'] ?? '';
    if(isset($_FILES['logo_sekolah_web']) && $_FILES['logo_sekolah_web']['error'] == 0){
        $target_dir = "uploads/logo_sekolah_web/"; if(!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        if(!empty($logo_sekolah_web) && file_exists($target_dir . $logo_sekolah_web)) unlink($target_dir . $logo_sekolah_web);
        $logo_sekolah_web = time() . '_' . preg_replace('/\s+/', '_', basename($_FILES["logo_sekolah_web"]["name"]));
        move_uploaded_file($_FILES["logo_sekolah_web"]["tmp_name"], $target_dir . $logo_sekolah_web);
    }

    $foto_kepsek_web = $_POST['old_foto_kepsek_web'] ?? '';
    if(isset($_FILES['foto_kepsek_web']) && $_FILES['foto_kepsek_web']['error'] == 0){
        $target_dir = "uploads/foto_kepsek_web/"; if(!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        if(!empty($foto_kepsek_web) && file_exists($target_dir . $foto_kepsek_web)) unlink($target_dir . $foto_kepsek_web);
        $foto_kepsek_web = time() . '_' . preg_replace('/\s+/', '_', basename($_FILES["foto_kepsek_web"]["name"]));
        move_uploaded_file($_FILES["foto_kepsek_web"]["tmp_name"], $target_dir . $foto_kepsek_web);
    }

    if($id_profil > 0) {
        $query = "UPDATE profil_sekolah_web SET nama_sekolah='$nama_sekolah', alamat='$alamat', telepon='$telepon', email='$email', nama_kepsek='$nama_kepsek', sambutan_kepsek='$sambutan_kepsek', tahun_ajaran='$tahun_ajaran', logo_sekolah_web='$logo_sekolah_web', foto_kepsek_web='$foto_kepsek_web' WHERE id_profil=$id_profil";
    } else {
        $query = "INSERT INTO profil_sekolah_web (nama_sekolah, alamat, telepon, email, nama_kepsek, sambutan_kepsek, tahun_ajaran, logo_sekolah_web, foto_kepsek_web) VALUES ('$nama_sekolah', '$alamat', '$telepon', '$email', '$nama_kepsek', '$sambutan_kepsek', '$tahun_ajaran', '$logo_sekolah_web', '$foto_kepsek_web')";
    }
    $alert = $koneksi->query($query) ? "edit_success" : "edit_error";
}

// --- 2. JURUSAN WEB ---
if (isset($_POST['simpan_jurusan'])) {
    $id_jurusan = (int)($_POST['id_jurusan'] ?? 0);
    $nama_jurusan = $koneksi->real_escape_string($_POST['nama_jurusan']);
    $kuota = (int)$_POST['kuota'];
    $deskripsi = $koneksi->real_escape_string($_POST['deskripsi']);
    
    $logo_jurusan = $_POST['old_logo_jurusan'] ?? '';
    if(isset($_FILES['logo_jurusan']) && $_FILES['logo_jurusan']['error'] == 0){
        $target_dir = "uploads/logo_jurusan_web/"; if(!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        if(!empty($logo_jurusan) && file_exists($target_dir . $logo_jurusan)) unlink($target_dir . $logo_jurusan);
        $logo_jurusan = time() . '_' . preg_replace('/\s+/', '_', basename($_FILES["logo_jurusan"]["name"]));
        move_uploaded_file($_FILES["logo_jurusan"]["tmp_name"], $target_dir . $logo_jurusan);
    }

    if($id_jurusan > 0) {
        $query = "UPDATE data_jurusan_web SET nama_jurusan='$nama_jurusan', kuota=$kuota, deskripsi='$deskripsi', logo_jurusan='$logo_jurusan' WHERE id_jurusan=$id_jurusan";
    } else {
        $query = "INSERT INTO data_jurusan_web (nama_jurusan, kuota, deskripsi, logo_jurusan) VALUES ('$nama_jurusan', $kuota, '$deskripsi', '$logo_jurusan')";
    }
    $alert = $koneksi->query($query) ? "edit_success" : "edit_error";
}
if (isset($_GET['hapus_jurusan'])) {
    $id = (int)$_GET['hapus_jurusan'];
    $q = $koneksi->query("SELECT logo_jurusan FROM data_jurusan_web WHERE id_jurusan=$id"); $d = $q->fetch_assoc();
    if(!empty($d['logo_jurusan']) && file_exists('uploads/logo_jurusan_web/'.$d['logo_jurusan'])) unlink('uploads/logo_jurusan_web/'.$d['logo_jurusan']);
    $koneksi->query("DELETE FROM data_jurusan_web WHERE id_jurusan=$id"); $alert = "hapus_success";
}

// --- 3. GURU WEB ---
if (isset($_POST['simpan_guru'])) {
    $id_guru_web = (int)($_POST['id_guru_web'] ?? 0);
    $nama_guru = $koneksi->real_escape_string($_POST['nama_guru']);
    $mata_pelajaran = $koneksi->real_escape_string($_POST['mata_pelajaran']);
    
    $foto_guru = $_POST['old_foto_guru'] ?? '';
    if(isset($_FILES['foto_guru']) && $_FILES['foto_guru']['error'] == 0){
        $target_dir = "uploads/foto_guru_web/"; if(!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        if(!empty($foto_guru) && file_exists($target_dir . $foto_guru)) unlink($target_dir . $foto_guru);
        $foto_guru = time() . '_' . preg_replace('/\s+/', '_', basename($_FILES["foto_guru"]["name"]));
        move_uploaded_file($_FILES["foto_guru"]["tmp_name"], $target_dir . $foto_guru);
    }

    if($id_guru_web > 0) {
        $query = "UPDATE data_guru_web SET nama_guru='$nama_guru', mata_pelajaran='$mata_pelajaran', foto_guru='$foto_guru' WHERE id_guru_web=$id_guru_web";
    } else {
        $query = "INSERT INTO data_guru_web (nama_guru, mata_pelajaran, foto_guru) VALUES ('$nama_guru', '$mata_pelajaran', '$foto_guru')";
    }
    $alert = $koneksi->query($query) ? "edit_success" : "edit_error";
}
if (isset($_GET['hapus_guru'])) {
    $id = (int)$_GET['hapus_guru'];
    $q = $koneksi->query("SELECT foto_guru FROM data_guru_web WHERE id_guru_web=$id"); $d = $q->fetch_assoc();
    if(!empty($d['foto_guru']) && file_exists('uploads/foto_guru_web/'.$d['foto_guru'])) unlink('uploads/foto_guru_web/'.$d['foto_guru']);
    $koneksi->query("DELETE FROM data_guru_web WHERE id_guru_web=$id"); $alert = "hapus_success";
}

// --- 4. ALUR PENDAFTARAN ---
if (isset($_POST['simpan_alur'])) {
    $id_alur = (int)($_POST['id_alur'] ?? 0);
    $tahap = $koneksi->real_escape_string($_POST['tahap']);
    $judul_tahap = $koneksi->real_escape_string($_POST['judul_tahap']);
    $sub_judul = $koneksi->real_escape_string($_POST['sub_judul']);
    $deskripsi = $koneksi->real_escape_string($_POST['deskripsi_alur']);

    if($id_alur > 0) {
        $query = "UPDATE alur_pendaftaran_web SET tahap='$tahap', judul_tahap='$judul_tahap', sub_judul='$sub_judul', deskripsi='$deskripsi' WHERE id_alur=$id_alur";
    } else {
        $query = "INSERT INTO alur_pendaftaran_web (tahap, judul_tahap, sub_judul, deskripsi) VALUES ('$tahap', '$judul_tahap', '$sub_judul', '$deskripsi')";
    }
    $alert = $koneksi->query($query) ? "edit_success" : "edit_error";
}
if (isset($_GET['hapus_alur'])) {
    $id = (int)$_GET['hapus_alur'];
    $koneksi->query("DELETE FROM alur_pendaftaran_web WHERE id_alur=$id"); $alert = "hapus_success";
}

// --- 5. PRESTASI WEB ---
if (isset($_POST['simpan_prestasi'])) {
    $id_prestasi = (int)($_POST['id_prestasi'] ?? 0);
    $tingkat = $koneksi->real_escape_string($_POST['tingkat']);
    $nama_juara = $koneksi->real_escape_string($_POST['nama_juara']);
    $nama_lomba = $koneksi->real_escape_string($_POST['nama_lomba']);
    
    $foto_kegiatan = $_POST['old_foto_kegiatan'] ?? '';
    if(isset($_FILES['foto_kegiatan']) && $_FILES['foto_kegiatan']['error'] == 0){
        $target_dir = "uploads/foto_kegiatan_web/"; if(!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        if(!empty($foto_kegiatan) && file_exists($target_dir . $foto_kegiatan)) unlink($target_dir . $foto_kegiatan);
        $foto_kegiatan = time() . '_' . preg_replace('/\s+/', '_', basename($_FILES["foto_kegiatan"]["name"]));
        move_uploaded_file($_FILES["foto_kegiatan"]["tmp_name"], $target_dir . $foto_kegiatan);
    }

    if($id_prestasi > 0) {
        $query = "UPDATE data_prestasi_web SET tingkat='$tingkat', nama_juara='$nama_juara', nama_lomba='$nama_lomba', foto_kegiatan='$foto_kegiatan' WHERE id_prestasi=$id_prestasi";
    } else {
        $query = "INSERT INTO data_prestasi_web (tingkat, nama_juara, nama_lomba, foto_kegiatan) VALUES ('$tingkat', '$nama_juara', '$nama_lomba', '$foto_kegiatan')";
    }
    $alert = $koneksi->query($query) ? "edit_success" : "edit_error";
}
if (isset($_GET['hapus_prestasi'])) {
    $id = (int)$_GET['hapus_prestasi'];
    $q = $koneksi->query("SELECT foto_kegiatan FROM data_prestasi_web WHERE id_prestasi=$id"); $d = $q->fetch_assoc();
    if(!empty($d['foto_kegiatan']) && file_exists('uploads/foto_kegiatan_web/'.$d['foto_kegiatan'])) unlink('uploads/foto_kegiatan_web/'.$d['foto_kegiatan']);
    $koneksi->query("DELETE FROM data_prestasi_web WHERE id_prestasi=$id"); $alert = "hapus_success";
}

// --- 6. MITRA WEB ---
if (isset($_POST['simpan_mitra'])) {
    $id_mitra = (int)($_POST['id_mitra'] ?? 0);
    $nama_perusahaan = $koneksi->real_escape_string($_POST['nama_perusahaan']);
    
    $logo_perusahaan = $_POST['old_logo_perusahaan'] ?? '';
    if(isset($_FILES['logo_perusahaan']) && $_FILES['logo_perusahaan']['error'] == 0){
        $target_dir = "uploads/logo_perusahaan_web/"; if(!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        if(!empty($logo_perusahaan) && file_exists($target_dir . $logo_perusahaan)) unlink($target_dir . $logo_perusahaan);
        $logo_perusahaan = time() . '_' . preg_replace('/\s+/', '_', basename($_FILES["logo_perusahaan"]["name"]));
        move_uploaded_file($_FILES["logo_perusahaan"]["tmp_name"], $target_dir . $logo_perusahaan);
    }

    if($id_mitra > 0) {
        $query = "UPDATE data_mitra_web SET nama_perusahaan='$nama_perusahaan', logo_perusahaan='$logo_perusahaan' WHERE id_mitra=$id_mitra";
    } else {
        $query = "INSERT INTO data_mitra_web (nama_perusahaan, logo_perusahaan) VALUES ('$nama_perusahaan', '$logo_perusahaan')";
    }
    $alert = $koneksi->query($query) ? "edit_success" : "edit_error";
}
if (isset($_GET['hapus_mitra'])) {
    $id = (int)$_GET['hapus_mitra'];
    $q = $koneksi->query("SELECT logo_perusahaan FROM data_mitra_web WHERE id_mitra=$id"); $d = $q->fetch_assoc();
    if(!empty($d['logo_perusahaan']) && file_exists('uploads/logo_perusahaan_web/'.$d['logo_perusahaan'])) unlink('uploads/logo_perusahaan_web/'.$d['logo_perusahaan']);
    $koneksi->query("DELETE FROM data_mitra_web WHERE id_mitra=$id"); $alert = "hapus_success";
}

// --- AJAX ENDPOINTS ---
if (isset($_GET['get_data'])) {
    header('Content-Type: application/json');
    $id = (int)$_GET['id']; $table = $_GET['table']; $data = [];
    
    if($table == 'jurusan') { $q = $koneksi->query("SELECT * FROM data_jurusan_web WHERE id_jurusan=$id"); $data = $q->fetch_assoc(); }
    elseif($table == 'guru') { $q = $koneksi->query("SELECT * FROM data_guru_web WHERE id_guru_web=$id"); $data = $q->fetch_assoc(); }
    elseif($table == 'alur') { $q = $koneksi->query("SELECT * FROM alur_pendaftaran_web WHERE id_alur=$id"); $data = $q->fetch_assoc(); }
    elseif($table == 'prestasi') { $q = $koneksi->query("SELECT * FROM data_prestasi_web WHERE id_prestasi=$id"); $data = $q->fetch_assoc(); }
    elseif($table == 'mitra') { $q = $koneksi->query("SELECT * FROM data_mitra_web WHERE id_mitra=$id"); $data = $q->fetch_assoc(); }
    
    echo json_encode($data ?: ['error'=>'Tidak ditemukan']); exit;
}

// Ambil Data
 $profilWeb = $koneksi->query("SELECT * FROM profil_sekolah_web LIMIT 1")->fetch_assoc() ?? [];
 $jurusanWeb = $koneksi->query("SELECT * FROM data_jurusan_web ORDER BY id_jurusan DESC");
 $guruWeb = $koneksi->query("SELECT * FROM data_guru_web ORDER BY id_guru_web DESC");
 $alurWeb = $koneksi->query("SELECT * FROM alur_pendaftaran_web ORDER BY id_alur ASC");
 $prestasiWeb = $koneksi->query("SELECT * FROM data_prestasi_web ORDER BY id_prestasi DESC");
 $mitraWeb = $koneksi->query("SELECT * FROM data_mitra_web ORDER BY id_mitra DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Setting Web - E-SPMB</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.0.3/src/regular/style.css">
    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.0.3/src/bold/style.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        :root { --sidebar-w: 280px; --topbar-h: 56px; --infobar-h: 40px; --footer-h: 38px; --blue-900: #0B3D91; --blue-800: #0D47A1; --blue-700: #1565C0; --blue-600: #1976D2; --blue-500: #2196F3; --blue-400: #42A5F5; --blue-300: #64B5F6; --blue-200: #90CAF9; --blue-100: #BBDEFB; --blue-50: #E3F2FD; --bg-main: #EDF1F7; --card-bg: #FFFFFF; --text-dark: #172B4D; --text-body: #253858; --text-muted: #6B778C; --text-light: #8993A4; --border: #DFE1E6; --border-light: #EBECF0; --success: #00875A; --success-bg: #E3FCEF; --danger: #DE350B; --danger-bg: #FFEBE6; --warning: #FF991F; --warning-bg: #FFF7E6; --info: #0065FF; --info-bg: #DEEBFF; --radius-sm: 6px; --radius-md: 10px; --radius-lg: 14px; --shadow-sm: 0 1px 3px rgba(23,43,77,0.06); --shadow-md: 0 4px 14px rgba(23,43,77,0.08); --shadow-lg: 0 8px 28px rgba(23,43,77,0.12); --transition: 0.2s ease; }
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif; background: var(--bg-main); color: var(--text-body); display: flex; height: 100vh; height: 100dvh; overflow: hidden; }
        a { text-decoration: none; color: inherit; } button { font-family: inherit; cursor: pointer; border: none; background: none; } input, select, textarea { font-family: inherit; }
        .sidebar-overlay { display: none; position: fixed; inset: 0; background: rgba(6,16,31,0.55); backdrop-filter: blur(2px); z-index: 90; opacity: 0; transition: opacity 0.3s ease; } .sidebar-overlay.show { display: block; opacity: 1; }
        .sidebar { width: var(--sidebar-w); height: 100vh; height: 100dvh; background: #F8FAFD; display: flex; flex-direction: column; border-right: 1px solid var(--border-light); transition: transform 0.3s cubic-bezier(0.4,0,0.2,1); z-index: 100; flex-shrink: 0; }
        .sidebar-header { padding: 18px 16px 14px; border-bottom: 1px solid rgba(255,255,255,0.15); background: linear-gradient(135deg, #0B3D91 0%, #1565C0 60%, #1976D2 100%); flex-shrink: 0; }
        .sidebar-brand { display: flex; align-items: center; gap: 11px; }
        .logo-icon { width: 40px; height: 40px; background: linear-gradient(135deg, #FFD54F, #FFB300); border-radius: 10px; display: flex; align-items: center; justify-content: center; color: #0D47A1; font-weight: 800; font-size: 14px; box-shadow: 0 3px 12px rgba(255,179,0,0.35); flex-shrink: 0; overflow: hidden; }
        .sidebar-logo-img { height: 60px; width: auto; max-width: 110px; object-fit: contain; flex-shrink: 0; background: transparent; border-radius: 0; box-shadow: none; }
        .logo-text h1 { font-size: 16px; font-weight: 800; color: #FFF; letter-spacing: 0.5px; line-height: 1.2; } .logo-text .logo-sub { font-size: 9.5px; color: #90CAF9; font-weight: 500; letter-spacing: 0.3px; display: flex; align-items: center; gap: 6px; margin-top: 2px; } .logo-version { font-size: 7.5px; font-weight: 700; background: rgba(255,213,79,0.3); color: #FFD54F; padding: 1px 6px; border-radius: 3px; letter-spacing: 0.5px; }
        .sidebar-menu { flex: 1; overflow-y: auto; padding: 12px 10px; } .sidebar-menu::-webkit-scrollbar { width: 4px; } .sidebar-menu::-webkit-scrollbar-thumb { background: #D0D5DD; border-radius: 4px; }
        .menu-section { margin-bottom: 6px; } .menu-section-label { padding: 8px 12px 6px; font-size: 9px; text-transform: uppercase; letter-spacing: 1.2px; color: var(--text-light); font-weight: 700; } .menu-item { margin-bottom: 3px; }
        .menu-link { display: flex; align-items: center; padding: 10px 12px; font-size: 13px; font-weight: 500; color: var(--text-body); cursor: pointer; transition: all 0.15s ease; border-radius: 10px; position: relative; }
        .menu-link:hover { background: #FFFFFF; box-shadow: 0 1px 4px rgba(23,43,77,0.06); color: var(--text-dark); } .menu-link.active { background: linear-gradient(135deg, #0D47A1, #1565C0); color: #FFFFFF; box-shadow: 0 2px 10px rgba(13,71,161,0.25); font-weight: 600; }
        .menu-link i.menu-icon { width: 34px; height: 34px; margin-right: 10px; font-size: 17px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; border-radius: 8px; background: #EEF1F6; color: var(--blue-700); transition: all 0.15s ease; }
        .menu-link:hover i.menu-icon { background: #E3F2FD; color: var(--blue-800); } .menu-link.active i.menu-icon { background: rgba(255,255,255,0.18); color: #FFD54F; } .menu-link .menu-text { flex: 1; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .sidebar-footer { margin-top: auto; padding: 12px 14px; border-top: 1px solid var(--border-light); display: flex; align-items: center; gap: 10px; flex-shrink: 0; background: #FFFFFF; }
        .sidebar-footer .sf-avatar { width: 36px; height: 36px; border-radius: 10px; background: linear-gradient(135deg, #1565C0, #42A5F5); color: #FFF; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 12px; flex-shrink: 0; }
        .sidebar-footer .sf-info { flex: 1; min-width: 0; } .sidebar-footer .sf-name { font-size: 12.5px; font-weight: 700; color: var(--text-dark); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; } .sidebar-footer .sf-role { font-size: 10px; color: var(--text-muted); font-weight: 500; }
        .sidebar-footer .sf-logout { width: 34px; height: 34px; display: flex; align-items: center; justify-content: center; color: var(--text-light); font-size: 18px; transition: all var(--transition); border-radius: 8px; } .sidebar-footer .sf-logout:hover { color: #FF5252; background: #FFEBEE; }
        .main-wrapper { flex: 1; display: flex; flex-direction: column; overflow: hidden; min-width: 0; }
        .infobar { height: var(--infobar-h); background: linear-gradient(90deg, #0B3D91, #0D47A1, #1565C0); display: flex; align-items: center; padding: 0 20px; gap: 16px; font-size: 11px; color: rgba(255,255,255,0.65); flex-shrink: 0; overflow-x: auto; white-space: nowrap; } .infobar::-webkit-scrollbar { display: none; } .infobar-item { display: flex; align-items: center; gap: 5px; } .infobar-item i { font-size: 13px; color: #FFD54F; } .infobar-item strong { color: #E3F2FD; font-weight: 600; } .infobar-divider { width: 1px; height: 16px; background: rgba(255,255,255,0.12); flex-shrink: 0; } .infobar-sync { margin-left: auto; display: flex; align-items: center; gap: 5px; color: #69F0AE; font-weight: 500; font-size: 11px; } .infobar-sync i { font-size: 13px; }
        .topbar { height: var(--topbar-h); background: var(--card-bg); padding: 0 16px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border); flex-shrink: 0; position: relative; z-index: 50; }
        .topbar-left { display: flex; align-items: center; gap: 12px; min-width: 0; } .btn-toggle { font-size: 21px; color: var(--text-muted); display: none; padding: 4px; transition: color var(--transition); align-items: center; justify-content: center; width: 40px; height: 40px; } .btn-toggle:hover { color: var(--text-dark); }
        .breadcrumb { font-size: 12.5px; color: var(--text-muted); display: flex; align-items: center; gap: 5px; white-space: nowrap; overflow: hidden; } .breadcrumb i { font-size: 12px; flex-shrink: 0; } .breadcrumb b { color: var(--text-dark); font-weight: 600; }
        .topbar-right { display: flex; align-items: center; gap: 4px; flex-shrink: 0; } .topbar-btn { width: 36px; height: 36px; border-radius: var(--radius-sm); display: flex; align-items: center; justify-content: center; color: var(--text-muted); font-size: 19px; transition: all var(--transition); } .topbar-btn:hover { background: var(--bg-main); color: var(--text-dark); } .topbar-sep { width: 1px; height: 22px; background: var(--border); margin: 0 6px; }
        .user-chip { display: flex; align-items: center; gap: 8px; padding: 4px 8px 4px 4px; border-radius: var(--radius-sm); transition: background var(--transition); cursor: pointer; } .user-chip:hover { background: #F4F5F7; } .user-chip-avatar { width: 30px; height: 30px; border-radius: var(--radius-sm); background: var(--blue-700); color: #FFF; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 11px; } .user-chip-info { line-height: 1.2; } .user-chip-name { font-size: 12px; font-weight: 600; color: var(--text-dark); } .user-chip-role { font-size: 10px; color: var(--text-muted); }
        .dashboard-content { flex: 1; overflow-y: auto; padding: 20px; padding-bottom: calc(20px + var(--footer-h)); } .dashboard-content::-webkit-scrollbar { width: 5px; } .dashboard-content::-webkit-scrollbar-thumb { background: #C1C7D0; border-radius: 5px; }
        .page-header { margin-bottom: 20px; display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px; } .page-header h2 { font-size: 20px; font-weight: 800; color: var(--text-dark); line-height: 1.2; } .page-header p { font-size: 12.5px; color: var(--text-muted); margin-top: 3px; } .page-header p span { color: var(--blue-700); font-weight: 600; }
        .header-actions { display: flex; gap: 8px; flex-wrap: wrap; }
        .btn-primary { background: linear-gradient(135deg, #1565C0, #1976D2); color: #FFF; padding: 8px 16px; border-radius: var(--radius-sm); font-weight: 600; font-size: 12.5px; display: inline-flex; align-items: center; gap: 6px; transition: all var(--transition); box-shadow: 0 2px 8px rgba(21,101,192,0.25); } .btn-primary:hover { background: linear-gradient(135deg, #0D47A1, #1565C0); transform: translateY(-1px); }
        .btn-outline { background: var(--card-bg); color: var(--text-dark); padding: 8px 16px; border-radius: var(--radius-sm); font-weight: 600; font-size: 12.5px; display: inline-flex; align-items: center; gap: 6px; border: 1px solid var(--border); transition: all var(--transition); } .btn-outline:hover { border-color: var(--blue-700); color: var(--blue-700); background: var(--blue-50); }
        .btn-danger { background: linear-gradient(135deg, #C62828, #E53935); color: #FFF; padding: 8px 16px; border-radius: var(--radius-sm); font-weight: 600; font-size: 12.5px; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 2px 8px rgba(198,40,40,0.25); }
        .card { border-radius: var(--radius-md); overflow: hidden; border: 1px solid var(--border-light); background: var(--card-bg); margin-bottom: 20px; }
        .card-header { padding: 14px 16px; display: flex; justify-content: space-between; align-items: center; } .card-header h3 { font-size: 13px; font-weight: 700; display: flex; align-items: center; gap: 7px; } .card-header h3 i { font-size: 15px; }
        .card.ch-blue .card-header { background: linear-gradient(135deg, #1565C0, #1E88E5); color: #FFF; } .card.ch-blue .card-header h3 i { color: #FFD54F; }
        .table-wrap { overflow-x: auto; -webkit-overflow-scrolling: touch; }
        .premium-table { width: 100%; border-collapse: collapse; min-width: 600px; } .premium-table th { text-align: left; font-size: 10px; color: var(--text-muted); font-weight: 700; text-transform: uppercase; letter-spacing: 0.4px; padding: 8px 10px; background: #F7F8FA; border-bottom: 2px solid var(--border-light); } .premium-table td { padding: 10px; font-size: 12.5px; color: var(--text-body); border-bottom: 1px solid var(--border-light); vertical-align: middle; } .premium-table tr:last-child td { border-bottom: none; } .premium-table tr:hover td { background: #FAFBFC; } .td-bold { font-weight: 600; color: var(--text-dark); }
        .act-btns { display: flex; gap: 4px; align-items: center; } .act-btn { width: 30px; height: 30px; border-radius: var(--radius-sm); display: flex; align-items: center; justify-content: center; font-size: 15px; transition: all var(--transition); border: 1px solid var(--border-light); background: var(--card-bg); color: var(--text-muted); cursor: pointer; text-decoration: none; } .act-btn:hover { transform: scale(1.08); } .act-btn.edit:hover { background: #FFF7E6; color: #B45309; border-color: #FFD54F; } .act-btn.del:hover { background: #FFEBE6; color: #DE350B; border-color: #FFCDD2; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; } .form-grid .fg-full { grid-column: 1 / -1; }
        .fg { display: flex; flex-direction: column; gap: 4px; } .fg label { font-size: 11px; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.3px; } .fg label .req { color: var(--danger); font-weight: 700; }
        .fg input, .fg select, .fg textarea { height: 38px; border: 1px solid var(--border); border-radius: var(--radius-sm); padding: 0 12px; font-size: 13px; color: var(--text-body); background: #FFF; transition: all var(--transition); outline: none; width: 100%; } .fg textarea { height: 70px; padding: 10px 12px; resize: vertical; } .fg input:focus, .fg select:focus, .fg textarea:focus { border-color: var(--blue-400); box-shadow: 0 0 0 3px rgba(33,150,243,0.12); }
        .form-section-label { grid-column: 1 / -1; font-size: 12px; color: var(--blue-700); font-weight: 700; border-top: 1px solid var(--border-light); padding-top: 12px; margin-top: 4px; display: flex; align-items: center; gap: 6px; } .form-section-label i { font-size: 14px; }
        .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(6,16,31,0.6); backdrop-filter: blur(4px); z-index: 500; align-items: center; justify-content: center; padding: 20px; } .modal-overlay.show { display: flex; }
        .modal-box { background: var(--card-bg); border-radius: var(--radius-lg); max-width: 720px; width: 100%; max-height: 90vh; overflow-y: auto; box-shadow: 0 20px 60px rgba(0,0,0,0.25); animation: modalIn 0.25s ease; } @keyframes modalIn { from { opacity: 0; transform: scale(0.95) translateY(10px); } to { opacity: 1; transform: scale(1) translateY(0); } }
        .modal-header { padding: 16px 20px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border-light); position: sticky; top: 0; background: var(--card-bg); z-index: 1; } .modal-header h3 { font-size: 15px; font-weight: 700; color: var(--text-dark); display: flex; align-items: center; gap: 8px; } .modal-header h3 i { font-size: 18px; color: var(--blue-700); } .modal-header h3 i.text-danger { color: var(--danger); }
        .modal-close-btn { width: 32px; height: 32px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 18px; color: var(--text-muted); background: #F7F8FA; border: 1px solid var(--border-light); transition: all var(--transition); } .modal-close-btn:hover { background: #FFEBE6; color: var(--danger); border-color: #FFCDD2; }
        .modal-body { padding: 20px; } .modal-footer { padding: 14px 20px; display: flex; justify-content: flex-end; gap: 10px; border-top: 1px solid var(--border-light); position: sticky; bottom: 0; background: var(--card-bg); }
        .app-footer { height: var(--footer-h); background: #F7F8FA; border-top: 1px solid var(--border-light); display: flex; align-items: center; justify-content: space-between; padding: 0 20px; font-size: 10px; color: var(--text-light); flex-shrink: 0; } .app-footer .footer-left { display: flex; align-items: center; gap: 12px; white-space: nowrap; overflow: hidden; } .app-footer .footer-right { display: flex; align-items: center; gap: 12px; flex-shrink: 0; } .footer-security { display: flex; align-items: center; gap: 4px; color: var(--success); font-weight: 600; } .footer-security i { font-size: 12px; } .footer-version { font-weight: 600; color: var(--text-muted); white-space: nowrap; }
        .tab-nav { display: flex; gap: 4px; margin-bottom: 20px; overflow-x: auto; padding-bottom: 5px; }
        .tab-btn { padding: 10px 18px; background: #F7F8FA; color: var(--text-muted); border: 1px solid var(--border-light); border-radius: var(--radius-sm); font-size: 12.5px; font-weight: 600; transition: all 0.2s; white-space: nowrap; }
        .tab-btn:hover { background: var(--blue-50); color: var(--blue-700); }
        .tab-btn.active { background: linear-gradient(135deg, #1565C0, #1976D2); color: #FFF; border-color: transparent; box-shadow: 0 2px 8px rgba(21,101,192,0.25); }
        .tab-content { display: none; }
        .tab-content.active { display: block; }
        .img-preview { width: 40px; height: 40px; object-fit: cover; border-radius: 6px; border: 1px solid var(--border-light); }
        @media (max-width: 768px) {
            .sidebar { position: fixed; left: 0; top: 0; transform: translateX(-100%); box-shadow: var(--shadow-lg); width: 286px; } .sidebar.open { transform: translateX(0); } .btn-toggle { display: flex; } .infobar { display: none; } .dashboard-content { padding: 14px; padding-bottom: 80px; } .user-chip-info { display: none; } .form-grid { grid-template-columns: 1fr; } .form-grid .fg-full { grid-column: 1; } .modal-box { max-width: 100%; margin: 10px; max-height: 95vh; }
        }
    </style>
</head>
<body>

    <div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

    <!-- SIDEBAR YANG SUDAH DIPERBAIKI SESUAI data_sekolah.php -->
    <aside class="sidebar" id="sidebar" role="navigation" aria-label="Menu utama">
        <div class="sidebar-header">
            <div class="sidebar-brand">
                <?php if(!empty($logoPath)): ?> <img src="<?= $logoPath ?>" alt="Logo" class="sidebar-logo-img"> <?php else: ?> <div class="logo-icon">ES</div> <?php endif; ?>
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
                <div class="menu-item"><a href="data_sekolah" class="menu-link"><i class="ph ph-buildings menu-icon"></i><span class="menu-text">Data Sekolah</span></a></div>
                <div class="menu-item"><a href="data_jurusan" class="menu-link"><i class="ph ph-books menu-icon"></i><span class="menu-text">Data Jurusan</span></a></div>
                <div class="menu-item"><a href="data_tahun_ajaran" class="menu-link"><i class="ph ph-calendar-blank menu-icon"></i><span class="menu-text">Tahun Ajaran</span></a></div>
                <div class="menu-item"><a href="data_gelombang" class="menu-link"><i class="ph ph-waves menu-icon"></i><span class="menu-text">Data Gelombang</span></a></div>
                <div class="menu-item"><a href="setting_web" class="menu-link active"><i class="ph ph-gear-six menu-icon"></i><span class="menu-text">Setting Web</span></a></div>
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
            <div class="sf-info"><div class="sf-name"><?= htmlspecialchars($namaUser) ?></div><div class="sf-role"><?= $levelLabel ?></div></div>
            <a href="logout.php" class="sf-logout" aria-label="Keluar"><i class="ph ph-sign-out"></i></a>
        </div>
    </aside>

    <div class="main-wrapper">
        <div class="infobar">
            <div class="infobar-item"><i class="ph ph-graduation-cap"></i><span><?= htmlspecialchars($namaSekolah) ?></span></div><div class="infobar-divider"></div>
            <div class="infobar-item"><i class="ph ph-identification-card"></i><span>NPSN: <strong><?= htmlspecialchars($npsnSekolah) ?></strong></span></div>
            <div class="infobar-sync"><i class="ph-fill ph-check-circle"></i> Data Tersinkronisasi</div>
        </div>

        <header class="topbar">
            <div class="topbar-left">
                <button class="btn-toggle" onclick="toggleSidebar()" aria-label="Menu"><i class="ph ph-list"></i></button>
                <div class="breadcrumb"><i class="ph ph-house"></i> E-SPMB <i class="ph ph-caret-right"></i> Master Data <i class="ph ph-caret-right"></i> <b>Setting Web</b></div>
            </div>
            <div class="topbar-right">
                <button class="topbar-btn" onclick="window.location.reload()"><i class="ph ph-arrows-clockwise"></i></button>
                <div class="topbar-sep"></div>
                <div class="user-chip">
                    <div class="user-chip-avatar"><?= getUserInitials($namaUser) ?></div>
                    <div class="user-chip-info"><div class="user-chip-name"><?= htmlspecialchars($namaUser) ?></div><div class="user-chip-role"><?= $levelLabel ?></div></div>
                </div>
            </div>
        </header>

        <section class="dashboard-content">
            <div class="page-header">
                <div>
                    <h2>Setting Web PPDB</h2>
                    <p>Kelola konten yang akan tampil di halaman <span>Beranda Siswa</span></p>
                </div>
            </div>

            <div class="tab-nav">
                <button class="tab-btn active" onclick="switchTab('profil', this)">Profil Sekolah</button>
                <button class="tab-btn" onclick="switchTab('jurusan', this)">Jurusan</button>
                <button class="tab-btn" onclick="switchTab('guru', this)">Guru</button>
                <button class="tab-btn" onclick="switchTab('alur', this)">Alur Pendaftaran</button>
                <button class="tab-btn" onclick="switchTab('prestasi', this)">Prestasi</button>
                <button class="tab-btn" onclick="switchTab('mitra', this)">Mitra</button>
            </div>

            <!-- TAB 1: PROFIL -->
            <div id="tab-profil" class="tab-content active">
                <div class="card ch-blue">
                    <div class="card-header"><h3><i class="ph ph-buildings"></i> Profil Sekolah (Beranda)</h3></div>
                    <div class="card-body" style="padding:20px">
                        <form method="POST" action="" enctype="multipart/form-data">
                            <input type="hidden" name="id_profil" value="<?= $profilWeb['id_profil'] ?? 0 ?>">
                            <input type="hidden" name="old_logo_sekolah_web" value="<?= $profilWeb['logo_sekolah_web'] ?? '' ?>">
                            <input type="hidden" name="old_foto_kepsek_web" value="<?= $profilWeb['foto_kepsek_web'] ?? '' ?>">
                            <div class="form-grid">
                                <div class="fg fg-full"><label>Nama Sekolah <span class="req">*</span></label><input type="text" name="nama_sekolah" value="<?= htmlspecialchars($profilWeb['nama_sekolah'] ?? '') ?>" required></div>
                                <div class="fg"><label>Telepon</label><input type="text" name="telepon" value="<?= htmlspecialchars($profilWeb['telepon'] ?? '') ?>"></div>
                                <div class="fg"><label>Email</label><input type="email" name="email" value="<?= htmlspecialchars($profilWeb['email'] ?? '') ?>"></div>
                                <div class="fg fg-full"><label>Alamat</label><textarea name="alamat"><?= htmlspecialchars($profilWeb['alamat'] ?? '') ?></textarea></div>
                                <div class="fg"><label>Tahun Ajaran <span class="req">*</span></label><input type="text" name="tahun_ajaran" value="<?= htmlspecialchars($profilWeb['tahun_ajaran'] ?? '') ?>" placeholder="2024/2025" required></div>
                                <div class="fg"><label>Logo Sekolah</label><input type="file" name="logo_sekolah_web" accept="image/*" style="height:auto;padding:8px 0"></div>
                                <div class="form-section-label"><i class="ph ph-user-circle"></i> Sambutan Kepala Sekolah</div>
                                <div class="fg"><label>Nama Kepala Sekolah</label><input type="text" name="nama_kepsek" value="<?= htmlspecialchars($profilWeb['nama_kepsek'] ?? '') ?>"></div>
                                <div class="fg"><label>Foto Kepala Sekolah</label><input type="file" name="foto_kepsek_web" accept="image/*" style="height:auto;padding:8px 0"></div>
                                <div class="fg fg-full"><label>Sambutan Kepala Sekolah</label><textarea name="sambutan_kepsek" style="height:120px"><?= htmlspecialchars($profilWeb['sambutan_kepsek'] ?? '') ?></textarea></div>
                            </div>
                            <div style="margin-top:20px; text-align:right"><button type="submit" name="simpan_profil" class="btn-primary"><i class="ph ph-floppy-disk"></i> Simpan Profil</button></div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- TAB 2: JURUSAN -->
            <div id="tab-jurusan" class="tab-content">
                <div class="card ch-blue">
                    <div class="card-header"><h3><i class="ph ph-books"></i> Data Jurusan</h3><button class="btn-primary" onclick="openModal('addJurusanModal')"><i class="ph ph-plus"></i> Tambah</button></div>
                    <div class="card-body" style="padding:0"><div class="table-wrap"><table class="premium-table"><thead><tr><th>No</th><th>Logo</th><th>Nama Jurusan</th><th>Kuota</th><th>Deskripsi</th><th>Aksi</th></tr></thead><tbody>
                    <?php $no=1; while($j = $jurusanWeb->fetch_assoc()): ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?= !empty($j['logo_jurusan']) && file_exists('uploads/logo_jurusan_web/'.$j['logo_jurusan']) ? '<img src="uploads/logo_jurusan_web/'.htmlspecialchars($j['logo_jurusan']).'" class="img-preview">' : '-' ?></td>
                        <td class="td-bold"><?= htmlspecialchars($j['nama_jurusan']) ?></td>
                        <td><?= $j['kuota'] ?></td>
                        <td><?= htmlspecialchars(substr($j['deskripsi'],0,50)) ?>...</td>
                        <td><div class="act-btns"><button class="act-btn edit" onclick="editJurusan(<?= $j['id_jurusan'] ?>)"><i class="ph ph-pencil-simple"></i></button><a class="act-btn del" href="?hapus_jurusan=<?= $j['id_jurusan'] ?>" onclick="return confirm('Hapus data?')"><i class="ph ph-trash-simple"></i></a></div></td>
                    </tr>
                    <?php endwhile; ?>
                    </tbody></table></div></div>
                </div>
            </div>

            <!-- TAB 3: GURU -->
            <div id="tab-guru" class="tab-content">
                <div class="card ch-blue">
                    <div class="card-header"><h3><i class="ph ph-chalkboard-teacher"></i> Data Guru</h3><button class="btn-primary" onclick="openModal('addGuruModal')"><i class="ph ph-plus"></i> Tambah</button></div>
                    <div class="card-body" style="padding:0"><div class="table-wrap"><table class="premium-table"><thead><tr><th>No</th><th>Foto</th><th>Nama Guru</th><th>Mata Pelajaran</th><th>Aksi</th></tr></thead><tbody>
                    <?php $no=1; while($g = $guruWeb->fetch_assoc()): ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?= !empty($g['foto_guru']) && file_exists('uploads/foto_guru_web/'.$g['foto_guru']) ? '<img src="uploads/foto_guru_web/'.htmlspecialchars($g['foto_guru']).'" class="img-preview">' : '-' ?></td>
                        <td class="td-bold"><?= htmlspecialchars($g['nama_guru']) ?></td>
                        <td><?= htmlspecialchars($g['mata_pelajaran']) ?></td>
                        <td><div class="act-btns"><button class="act-btn edit" onclick="editGuru(<?= $g['id_guru_web'] ?>)"><i class="ph ph-pencil-simple"></i></button><a class="act-btn del" href="?hapus_guru=<?= $g['id_guru_web'] ?>" onclick="return confirm('Hapus data?')"><i class="ph ph-trash-simple"></i></a></div></td>
                    </tr>
                    <?php endwhile; ?>
                    </tbody></table></div></div>
                </div>
            </div>

            <!-- TAB 4: ALUR -->
            <div id="tab-alur" class="tab-content">
                <div class="card ch-blue">
                    <div class="card-header"><h3><i class="ph ph-list-numbers"></i> Alur Pendaftaran</h3><button class="btn-primary" onclick="openModal('addAlurModal')"><i class="ph ph-plus"></i> Tambah</button></div>
                    <div class="card-body" style="padding:0"><div class="table-wrap"><table class="premium-table"><thead><tr><th>Tahap</th><th>Judul</th><th>Sub Judul</th><th>Deskripsi</th><th>Aksi</th></tr></thead><tbody>
                    <?php while($a = $alurWeb->fetch_assoc()): ?>
                    <tr>
                        <td class="td-bold"><?= htmlspecialchars($a['tahap']) ?></td>
                        <td><?= htmlspecialchars($a['judul_tahap']) ?></td>
                        <td><?= htmlspecialchars($a['sub_judul']) ?></td>
                        <td><?= htmlspecialchars(substr($a['deskripsi'],0,50)) ?></td>
                        <td><div class="act-btns"><button class="act-btn edit" onclick="editAlur(<?= $a['id_alur'] ?>)"><i class="ph ph-pencil-simple"></i></button><a class="act-btn del" href="?hapus_alur=<?= $a['id_alur'] ?>" onclick="return confirm('Hapus data?')"><i class="ph ph-trash-simple"></i></a></div></td>
                    </tr>
                    <?php endwhile; ?>
                    </tbody></table></div></div>
                </div>
            </div>

            <!-- TAB 5: PRESTASI -->
            <div id="tab-prestasi" class="tab-content">
                <div class="card ch-blue">
                    <div class="card-header"><h3><i class="ph ph-trophy"></i> Prestasi</h3><button class="btn-primary" onclick="openModal('addPrestasiModal')"><i class="ph ph-plus"></i> Tambah</button></div>
                    <div class="card-body" style="padding:0"><div class="table-wrap"><table class="premium-table"><thead><tr><th>No</th><th>Foto</th><th>Tingkat</th><th>Nama Juara</th><th>Lomba</th><th>Aksi</th></tr></thead><tbody>
                    <?php $no=1; while($p = $prestasiWeb->fetch_assoc()): ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?= !empty($p['foto_kegiatan']) && file_exists('uploads/foto_kegiatan_web/'.$p['foto_kegiatan']) ? '<img src="uploads/foto_kegiatan_web/'.htmlspecialchars($p['foto_kegiatan']).'" class="img-preview">' : '-' ?></td>
                        <td><?= htmlspecialchars($p['tingkat']) ?></td>
                        <td class="td-bold"><?= htmlspecialchars($p['nama_juara']) ?></td>
                        <td><?= htmlspecialchars($p['nama_lomba']) ?></td>
                        <td><div class="act-btns"><button class="act-btn edit" onclick="editPrestasi(<?= $p['id_prestasi'] ?>)"><i class="ph ph-pencil-simple"></i></button><a class="act-btn del" href="?hapus_prestasi=<?= $p['id_prestasi'] ?>" onclick="return confirm('Hapus data?')"><i class="ph ph-trash-simple"></i></a></div></td>
                    </tr>
                    <?php endwhile; ?>
                    </tbody></table></div></div>
                </div>
            </div>

            <!-- TAB 6: MITRA -->
            <div id="tab-mitra" class="tab-content">
                <div class="card ch-blue">
                    <div class="card-header"><h3><i class="ph ph-handshake"></i> Mitra / Kerja Sama</h3><button class="btn-primary" onclick="openModal('addMitraModal')"><i class="ph ph-plus"></i> Tambah</button></div>
                    <div class="card-body" style="padding:0"><div class="table-wrap"><table class="premium-table"><thead><tr><th>No</th><th>Logo</th><th>Nama Perusahaan</th><th>Aksi</th></tr></thead><tbody>
                    <?php $no=1; while($m = $mitraWeb->fetch_assoc()): ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?= !empty($m['logo_perusahaan']) && file_exists('uploads/logo_perusahaan_web/'.$m['logo_perusahaan']) ? '<img src="uploads/logo_perusahaan_web/'.htmlspecialchars($m['logo_perusahaan']).'" class="img-preview">' : '-' ?></td>
                        <td class="td-bold"><?= htmlspecialchars($m['nama_perusahaan']) ?></td>
                        <td><div class="act-btns"><button class="act-btn edit" onclick="editMitra(<?= $m['id_mitra'] ?>)"><i class="ph ph-pencil-simple"></i></button><a class="act-btn del" href="?hapus_mitra=<?= $m['id_mitra'] ?>" onclick="return confirm('Hapus data?')"><i class="ph ph-trash-simple"></i></a></div></td>
                    </tr>
                    <?php endwhile; ?>
                    </tbody></table></div></div>
                </div>
            </div>

        </section>

        <footer class="app-footer">
            <div class="footer-left"><span>Hak Cipta &copy; <?= date('Y') ?> Panitia PPDB</span></div>
            <div class="footer-right"><span class="footer-security"><i class="ph-fill ph-shield-check"></i> Terlindungi</span><span class="footer-version">E-SPMB v2.0</span></div>
        </footer>
    </div>

    <!-- MODAL JURUSAN -->
    <div class="modal-overlay" id="addJurusanModal"><div class="modal-box"><div class="modal-header"><h3><i class="ph ph-books"></i> Form Jurusan</h3><button class="modal-close-btn" onclick="closeModal('addJurusanModal')"><i class="ph ph-x"></i></button></div>
        <form method="POST" action="" enctype="multipart/form-data"><input type="hidden" name="id_jurusan" id="jurusan_id"><input type="hidden" name="old_logo_jurusan" id="jurusan_old_logo">
        <div class="modal-body"><div class="form-grid">
            <div class="fg fg-full"><label>Nama Jurusan <span class="req">*</span></label><input type="text" name="nama_jurusan" id="jurusan_nama" required></div>
            <div class="fg"><label>Kuota <span class="req">*</span></label><input type="number" name="kuota" id="jurusan_kuota" required></div>
            <div class="fg"><label>Logo Jurusan</label><input type="file" name="logo_jurusan" accept="image/*" style="height:auto;padding:8px 0"></div>
            <div class="fg fg-full"><label>Deskripsi</label><textarea name="deskripsi" id="jurusan_deskripsi"></textarea></div>
        </div></div>
        <div class="modal-footer"><button type="button" class="btn-outline" onclick="closeModal('addJurusanModal')">Batal</button><button type="submit" name="simpan_jurusan" class="btn-primary"><i class="ph ph-floppy-disk"></i> Simpan</button></div></form>
    </div></div>

    <!-- MODAL GURU -->
    <div class="modal-overlay" id="addGuruModal"><div class="modal-box"><div class="modal-header"><h3><i class="ph ph-chalkboard-teacher"></i> Form Guru</h3><button class="modal-close-btn" onclick="closeModal('addGuruModal')"><i class="ph ph-x"></i></button></div>
        <form method="POST" action="" enctype="multipart/form-data"><input type="hidden" name="id_guru_web" id="guru_id"><input type="hidden" name="old_foto_guru" id="guru_old_foto">
        <div class="modal-body"><div class="form-grid">
            <div class="fg"><label>Nama Guru <span class="req">*</span></label><input type="text" name="nama_guru" id="guru_nama" required></div>
            <div class="fg"><label>Mata Pelajaran <span class="req">*</span></label><input type="text" name="mata_pelajaran" id="guru_mapel" required></div>
            <div class="fg fg-full"><label>Foto Guru</label><input type="file" name="foto_guru" accept="image/*" style="height:auto;padding:8px 0"></div>
        </div></div>
        <div class="modal-footer"><button type="button" class="btn-outline" onclick="closeModal('addGuruModal')">Batal</button><button type="submit" name="simpan_guru" class="btn-primary"><i class="ph ph-floppy-disk"></i> Simpan</button></div></form>
    </div></div>

    <!-- MODAL ALUR -->
    <div class="modal-overlay" id="addAlurModal"><div class="modal-box"><div class="modal-header"><h3><i class="ph ph-list-numbers"></i> Form Alur</h3><button class="modal-close-btn" onclick="closeModal('addAlurModal')"><i class="ph ph-x"></i></button></div>
        <form method="POST" action=""><input type="hidden" name="id_alur" id="alur_id">
        <div class="modal-body"><div class="form-grid">
            <div class="fg"><label>Tahap <span class="req">*</span></label><input type="text" name="tahap" id="alur_tahap" required placeholder="1, 2, 3..."></div>
            <div class="fg"><label>Judul Tahap <span class="req">*</span></label><input type="text" name="judul_tahap" id="alur_judul" required></div>
            <div class="fg fg-full"><label>Sub Judul</label><input type="text" name="sub_judul" id="alur_sub"></div>
            <div class="fg fg-full"><label>Deskripsi</label><textarea name="deskripsi_alur" id="alur_deskripsi"></textarea></div>
        </div></div>
        <div class="modal-footer"><button type="button" class="btn-outline" onclick="closeModal('addAlurModal')">Batal</button><button type="submit" name="simpan_alur" class="btn-primary"><i class="ph ph-floppy-disk"></i> Simpan</button></div></form>
    </div></div>

    <!-- MODAL PRESTASI -->
    <div class="modal-overlay" id="addPrestasiModal"><div class="modal-box"><div class="modal-header"><h3><i class="ph ph-trophy"></i> Form Prestasi</h3><button class="modal-close-btn" onclick="closeModal('addPrestasiModal')"><i class="ph ph-x"></i></button></div>
        <form method="POST" action="" enctype="multipart/form-data"><input type="hidden" name="id_prestasi" id="prestasi_id"><input type="hidden" name="old_foto_kegiatan" id="prestasi_old_foto">
        <div class="modal-body"><div class="form-grid">
            <div class="fg"><label>Tingkat <span class="req">*</span></label><input type="text" name="tingkat" id="prestasi_tingkat" required></div>
            <div class="fg"><label>Nama Juara <span class="req">*</span></label><input type="text" name="nama_juara" id="prestasi_juara" required></div>
            <div class="fg fg-full"><label>Nama Lomba</label><input type="text" name="nama_lomba" id="prestasi_lomba"></div>
            <div class="fg fg-full"><label>Foto Kegiatan</label><input type="file" name="foto_kegiatan" accept="image/*" style="height:auto;padding:8px 0"></div>
        </div></div>
        <div class="modal-footer"><button type="button" class="btn-outline" onclick="closeModal('addPrestasiModal')">Batal</button><button type="submit" name="simpan_prestasi" class="btn-primary"><i class="ph ph-floppy-disk"></i> Simpan</button></div></form>
    </div></div>

    <!-- MODAL MITRA -->
    <div class="modal-overlay" id="addMitraModal"><div class="modal-box"><div class="modal-header"><h3><i class="ph ph-handshake"></i> Form Mitra</h3><button class="modal-close-btn" onclick="closeModal('addMitraModal')"><i class="ph ph-x"></i></button></div>
        <form method="POST" action="" enctype="multipart/form-data"><input type="hidden" name="id_mitra" id="mitra_id"><input type="hidden" name="old_logo_perusahaan" id="mitra_old_logo">
        <div class="modal-body"><div class="form-grid">
            <div class="fg fg-full"><label>Nama Perusahaan <span class="req">*</span></label><input type="text" name="nama_perusahaan" id="mitra_nama" required></div>
            <div class="fg fg-full"><label>Logo Perusahaan</label><input type="file" name="logo_perusahaan" accept="image/*" style="height:auto;padding:8px 0"></div>
        </div></div>
        <div class="modal-footer"><button type="button" class="btn-outline" onclick="closeModal('addMitraModal')">Batal</button><button type="submit" name="simpan_mitra" class="btn-primary"><i class="ph ph-floppy-disk"></i> Simpan</button></div></form>
    </div></div>

    <script>
    function toggleSidebar(){document.getElementById('sidebar').classList.toggle('open');document.getElementById('sidebarOverlay').classList.toggle('show')}
    function closeSidebar(){document.getElementById('sidebar').classList.remove('open');document.getElementById('sidebarOverlay').classList.remove('show')}
    function openModal(id){document.getElementById(id).classList.add('show');document.body.style.overflow='hidden'}
    function closeModal(id){document.getElementById(id).classList.remove('show');document.body.style.overflow=''}
    document.querySelectorAll('.modal-overlay').forEach(function(ov){ov.addEventListener('click',function(e){if(e.target===ov){ov.classList.remove('show');document.body.style.overflow=''}})});

    function switchTab(tabId, btn) {
        document.querySelectorAll('.tab-content').forEach(el => el.classList.remove('active'));
        document.querySelectorAll('.tab-btn').forEach(el => el.classList.remove('active'));
        document.getElementById('tab-'+tabId).classList.add('active');
        btn.classList.add('active');
    }

    function editJurusan(id) {
        fetch('setting_web.php?get_data=1&table=jurusan&id='+id).then(r=>r.json()).then(d=>{
            document.getElementById('jurusan_id').value = d.id_jurusan;
            document.getElementById('jurusan_nama').value = d.nama_jurusan;
            document.getElementById('jurusan_kuota').value = d.kuota;
            document.getElementById('jurusan_deskripsi').value = d.deskripsi;
            document.getElementById('jurusan_old_logo').value = d.logo_jurusan;
            openModal('addJurusanModal');
        });
    }
    function editGuru(id) {
        fetch('setting_web.php?get_data=1&table=guru&id='+id).then(r=>r.json()).then(d=>{
            document.getElementById('guru_id').value = d.id_guru_web;
            document.getElementById('guru_nama').value = d.nama_guru;
            document.getElementById('guru_mapel').value = d.mata_pelajaran;
            document.getElementById('guru_old_foto').value = d.foto_guru;
            openModal('addGuruModal');
        });
    }
    function editAlur(id) {
        fetch('setting_web.php?get_data=1&table=alur&id='+id).then(r=>r.json()).then(d=>{
            document.getElementById('alur_id').value = d.id_alur;
            document.getElementById('alur_tahap').value = d.tahap;
            document.getElementById('alur_judul').value = d.judul_tahap;
            document.getElementById('alur_sub').value = d.sub_judul;
            document.getElementById('alur_deskripsi').value = d.deskripsi;
            openModal('addAlurModal');
        });
    }
    function editPrestasi(id) {
        fetch('setting_web.php?get_data=1&table=prestasi&id='+id).then(r=>r.json()).then(d=>{
            document.getElementById('prestasi_id').value = d.id_prestasi;
            document.getElementById('prestasi_tingkat').value = d.tingkat;
            document.getElementById('prestasi_juara').value = d.nama_juara;
            document.getElementById('prestasi_lomba').value = d.nama_lomba;
            document.getElementById('prestasi_old_foto').value = d.foto_kegiatan;
            openModal('addPrestasiModal');
        });
    }
    function editMitra(id) {
        fetch('setting_web.php?get_data=1&table=mitra&id='+id).then(r=>r.json()).then(d=>{
            document.getElementById('mitra_id').value = d.id_mitra;
            document.getElementById('mitra_nama').value = d.nama_perusahaan;
            document.getElementById('mitra_old_logo').value = d.logo_perusahaan;
            openModal('addMitraModal');
        });
    }

    <?php if (isset($alert) && $alert !== ''): ?>
    <?php
        $isSuccess = ($alert==='edit_success'||$alert==='hapus_success');
        $swalIcon = $isSuccess ? 'success' : 'error';
        $swalTitle = $isSuccess ? 'Berhasil!' : 'Gagal!';
        $swalText = $isSuccess ? 'Data berhasil disimpan/diperbarui.' : 'Terjadi kesalahan sistem.';
    ?>
    Swal.fire({ icon: '<?php echo $swalIcon; ?>', title: '<?php echo $swalTitle; ?>', text: '<?php echo $swalText; ?>', confirmButtonColor: '#1565C0', timer: 3000, timerProgressBar: true });
    <?php endif; ?>
    </script>
</body>
</html>