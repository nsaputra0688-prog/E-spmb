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
// === PROSES TAMBAH DATA ===
// ==========================================
if (isset($_POST['tambah_data'])) {
    $nama_sekolah       = $koneksi->real_escape_string($_POST['nama_sekolah']);
    $npsn               = $koneksi->real_escape_string($_POST['npsn']);
    $alamat_sekolah     = $koneksi->real_escape_string($_POST['alamat_sekolah']);
    $desa               = $koneksi->real_escape_string($_POST['desa']);
    $kecamatan          = $koneksi->real_escape_string($_POST['kecamatan']);
    $kabupaten          = $koneksi->real_escape_string($_POST['kabupaten']);
    $provinsi           = $koneksi->real_escape_string($_POST['provinsi']);
    $kode_pos           = $koneksi->real_escape_string($_POST['kode_pos']);
    $kepala_sekolah     = $koneksi->real_escape_string($_POST['kepala_sekolah']);
    $nip_npsn_kepsek    = $koneksi->real_escape_string($_POST['nip_npsn_kepsek']);
    $ops_sekolah        = $koneksi->real_escape_string($_POST['ops_sekolah']);
    $nip_npsn_ops       = $koneksi->real_escape_string($_POST['nip_npsn_ops']);
    $status_akreditasi  = $koneksi->real_escape_string($_POST['status_akreditasi']);

    $logo_sekolah = '';
    if(isset($_FILES['logo_sekolah']) && $_FILES['logo_sekolah']['error'] == 0){
        $target_dir = "logo_sekolah/";
        if(!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        $logo_sekolah = time() . '_' . preg_replace('/\s+/', '_', basename($_FILES["logo_sekolah"]["name"]));
        move_uploaded_file($_FILES["logo_sekolah"]["tmp_name"], $target_dir . $logo_sekolah);
    }

    $query = "INSERT INTO data_sekolah (nama_sekolah, npsn, alamat_sekolah, desa, kecamatan, kabupaten, provinsi, kode_pos, kepala_sekolah, nip_npsn_kepsek, ops_sekolah, nip_npsn_ops, status_akreditasi, logo_sekolah) 
              VALUES ('$nama_sekolah', '$npsn', '$alamat_sekolah', '$desa', '$kecamatan', '$kabupaten', '$provinsi', '$kode_pos', '$kepala_sekolah', '$nip_npsn_kepsek', '$ops_sekolah', '$nip_npsn_ops', '$status_akreditasi', '$logo_sekolah')";
    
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
    $id_sekolah         = (int)$_POST['id_sekolah'];
    $nama_sekolah       = $koneksi->real_escape_string($_POST['nama_sekolah']);
    $npsn               = $koneksi->real_escape_string($_POST['npsn']);
    $alamat_sekolah     = $koneksi->real_escape_string($_POST['alamat_sekolah']);
    $desa               = $koneksi->real_escape_string($_POST['desa']);
    $kecamatan          = $koneksi->real_escape_string($_POST['kecamatan']);
    $kabupaten          = $koneksi->real_escape_string($_POST['kabupaten']);
    $provinsi           = $koneksi->real_escape_string($_POST['provinsi']);
    $kode_pos           = $koneksi->real_escape_string($_POST['kode_pos']);
    $kepala_sekolah     = $koneksi->real_escape_string($_POST['kepala_sekolah']);
    $nip_npsn_kepsek    = $koneksi->real_escape_string($_POST['nip_npsn_kepsek']);
    $ops_sekolah        = $koneksi->real_escape_string($_POST['ops_sekolah']);
    $nip_npsn_ops       = $koneksi->real_escape_string($_POST['nip_npsn_ops']);
    $status_akreditasi  = $koneksi->real_escape_string($_POST['status_akreditasi']);

    $q_exist = $koneksi->query("SELECT logo_sekolah FROM data_sekolah WHERE id_sekolah=$id_sekolah");
    $exist_data = $q_exist->fetch_assoc();
    $logo_sekolah = $exist_data['logo_sekolah'];

    if(isset($_FILES['logo_sekolah']) && $_FILES['logo_sekolah']['error'] == 0){
        $target_dir = "logo_sekolah/";
        if(!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        if(!empty($logo_sekolah) && file_exists($target_dir . $logo_sekolah)){
            unlink($target_dir . $logo_sekolah);
        }
        $logo_sekolah = time() . '_' . preg_replace('/\s+/', '_', basename($_FILES["logo_sekolah"]["name"]));
        move_uploaded_file($_FILES["logo_sekolah"]["tmp_name"], $target_dir . $logo_sekolah);
    }

    $query = "UPDATE data_sekolah SET 
                nama_sekolah='$nama_sekolah', npsn='$npsn', alamat_sekolah='$alamat_sekolah', 
                desa='$desa', kecamatan='$kecamatan', kabupaten='$kabupaten', provinsi='$provinsi', 
                kode_pos='$kode_pos', kepala_sekolah='$kepala_sekolah', nip_npsn_kepsek='$nip_npsn_kepsek', 
                ops_sekolah='$ops_sekolah', nip_npsn_ops='$nip_npsn_ops', status_akreditasi='$status_akreditasi', 
                logo_sekolah='$logo_sekolah'
              WHERE id_sekolah=$id_sekolah";
    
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
    $id_sekolah = (int)$_GET['hapus'];
    $q_del = $koneksi->query("SELECT logo_sekolah FROM data_sekolah WHERE id_sekolah=$id_sekolah");
    $del_data = $q_del->fetch_assoc();
    if(!empty($del_data['logo_sekolah']) && file_exists('logo_sekolah/' . $del_data['logo_sekolah'])){
        unlink('logo_sekolah/' . $del_data['logo_sekolah']);
    }
    $koneksi->query("DELETE FROM data_sekolah WHERE id_sekolah=$id_sekolah");
    $alert = "hapus_success";
}

// ==========================================
// === ENDPOINT AJAX UNTUK CETAK & EDIT ===
// ==========================================
if (isset($_GET['get_data'])) {
    header('Content-Type: application/json');
    $id = (int)$_GET['get_data'];
    $q = $koneksi->query("SELECT * FROM data_sekolah WHERE id_sekolah=$id");
    if ($q->num_rows > 0) {
        echo json_encode($q->fetch_assoc());
    } else {
        echo json_encode(array('error' => 'Data tidak ditemukan'));
    }
    exit;
}

if (isset($_GET['cetak_id'])) {
    header('Content-Type: application/json');
    $id = (int)$_GET['cetak_id'];
    $q = $koneksi->query("SELECT * FROM data_sekolah WHERE id_sekolah=$id");
    if ($q->num_rows > 0) {
        echo json_encode($q->fetch_assoc());
    } else {
        echo json_encode(array('error' => 'Data tidak ditemukan'));
    }
    exit;
}

// ==========================================
// === GENERATE PDF MENGGUNAKAN FPDF ===
// ==========================================
if (isset($_GET['download_pdf'])) {
    require('fpdf/fpdf.php');
    
    $id = (int)$_GET['download_pdf'];
    $q = $koneksi->query("SELECT * FROM data_sekolah WHERE id_sekolah=$id");
    if ($q->num_rows == 0) die("Data tidak ditemukan");
    $d = $q->fetch_assoc();

    $kopQ = $koneksi->query("SELECT * FROM kop_surat ORDER BY id_kop_surat DESC LIMIT 1");
    $kopData = $kopQ->num_rows > 0 ? $kopQ->fetch_assoc() : null;
    $kopFile = ($kopData && file_exists("uploads/kop_surat/" . $kopData['uplod_kop_surat'])) ? "uploads/kop_surat/" . $kopData['uplod_kop_surat'] : null;

    $ttdQ = $koneksi->query("SELECT * FROM cap_ttd_kepsek ORDER BY id_ttd_cap DESC LIMIT 1");
    $ttdData = $ttdQ->num_rows > 0 ? $ttdQ->fetch_assoc() : null;
    $ttdFile = ($ttdData && file_exists("uploads/uplod_ttd/" . $ttdData['uplod_ttd'])) ? "uploads/uplod_ttd/" . $ttdData['uplod_ttd'] : null;

    $pdf = new FPDF('P','mm','A4');
    $pdf->AddPage();
    $pdf->SetAutoPageBreak(true, 20);

    if ($kopFile) {
        $pdf->Image($kopFile, 10, 10, 190, 0, 'PNG');
        $y_kop = 45;
    } else {
        $pdf->SetFont('Arial','B',16);
        $pdf->Cell(190,7,strtoupper($d['nama_sekolah']),0,1,'C');
        $pdf->SetFont('Arial','',11);
        $pdf->Cell(190,5,"NPSN: ".$d['npsn']." | Akreditasi: ".$d['status_akreditasi'],0,1,'C');
        $pdf->Cell(190,5,$d['alamat_sekolah'].", ".$d['kecamatan'].", ".$d['kabupaten'].", ".$d['provinsi'],0,1,'C');
        $pdf->Ln(5);
        $y_kop = 35;
    }

    $pdf->Ln(5);
    $pdf->SetFont('Arial','B',14);
    $pdf->Cell(190,10,"PROFIL SEKOLAH",0,1,'C');
    $pdf->SetFont('Arial','',10);
    $pdf->Cell(190,5,"Dokumen Resmi Identitas Sekolah",0,1,'C');
    $pdf->Ln(10);

    $pdf->SetFont('Arial','',11);
    $left = 35;
    $width = 155;
    
    function RowPDF($pdf, $label, $value, $left, $width) {
        $pdf->Cell($left, 7, $label, 0, 0, 'L');
        $pdf->Cell(5, 7, ':', 0, 0, 'C');
        $pdf->Cell($width, 7, $value, 0, 1, 'L');
    }

    RowPDF($pdf, 'Nama Sekolah', $d['nama_sekolah'], $left, $width);
    RowPDF($pdf, 'NPSN', $d['npsn'], $left, $width);
    RowPDF($pdf, 'Status Akreditasi', $d['status_akreditasi'], $left, $width);
    RowPDF($pdf, 'Alamat Lengkap', $d['alamat_sekolah'], $left, $width);
    RowPDF($pdf, 'Desa/Kelurahan', $d['desa'], $left, $width);
    RowPDF($pdf, 'Kecamatan', $d['kecamatan'], $left, $width);
    RowPDF($pdf, 'Kabupaten/Kota', $d['kabupaten'], $left, $width);
    RowPDF($pdf, 'Provinsi', $d['provinsi'], $left, $width);
    RowPDF($pdf, 'Kode Pos', $d['kode_pos'], $left, $width);
    
    $pdf->Ln(5);
    $pdf->SetFont('Arial','B',11);
    $pdf->Cell(190, 5, "Kepala Sekolah", 0, 1, 'L');
    $pdf->SetFont('Arial','',11);
    RowPDF($pdf, 'Nama Kepala Sekolah', $d['kepala_sekolah'], $left, $width);
    RowPDF($pdf, 'NIP / NPSN', $d['nip_npsn_kepsek'], $left, $width);
    
    $pdf->Ln(5);
    $pdf->SetFont('Arial','B',11);
    $pdf->Cell(190, 5, "Operator Sekolah", 0, 1, 'L');
    $pdf->SetFont('Arial','',11);
    RowPDF($pdf, 'Nama Operator', $d['ops_sekolah'], $left, $width);
    RowPDF($pdf, 'NIP / NPSN', $d['nip_npsn_ops'], $left, $width);

    $pdf->Ln(15);
    $months = ["","Januari","Februari","Maret","April","Mei","Juni","Juli","Agustus","September","Oktober","November","Desember"];
    $tgl = date('d') . " " . $months[date('n')] . " " . date('Y');
    
    $pdf->Cell(110);
    $pdf->Cell(80, 5, $d['kabupaten'] . ", " . $tgl, 0, 1, 'C');
    $pdf->Cell(110); 
    $pdf->Cell(80, 5, "Kepala Sekolah,", 0, 1, 'C');
    $pdf->Ln(30);
    
    if ($ttdFile) {
        $pdf->Image($ttdFile, 155, $pdf->GetY() - 30, 30, 0, 'PNG');
    }
    
    $pdf->Cell(110);
    $pdf->SetFont('Arial','BU',11);
    $pdf->Cell(80, 7, $d['kepala_sekolah'], 0, 1, 'C');
    $pdf->SetFont('Arial','',11);
    $pdf->Cell(110);
    $pdf->Cell(80, 5, "NIP. " . $d['nip_npsn_kepsek'], 0, 1, 'C');

    $filename = "Profil_Sekolah_" . str_replace(' ', '_', $d['nama_sekolah']) . ".pdf";
    $pdf->Output('D', $filename);
    exit;
}

// ==========================================
// === AMBIL DATA UMUM ===
// ==========================================
 $dataSekolah = $koneksi->query("SELECT * FROM data_sekolah ORDER BY id_sekolah DESC");
 $totalData   = $dataSekolah->num_rows;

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

 $kopQ = $koneksi->query("SELECT * FROM kop_surat ORDER BY id_kop_surat DESC LIMIT 1");
 $kopData = $kopQ->num_rows > 0 ? $kopQ->fetch_assoc() : null;
 $kopSuratImg = ($kopData && file_exists("uploads/kop_surat/" . $kopData['uplod_kop_surat'])) ? "uploads/kop_surat/" . $kopData['uplod_kop_surat'] : null;

 $capQ = $koneksi->query("SELECT * FROM cap_ttd_kepsek ORDER BY id_ttd_cap DESC LIMIT 1");
 $capData = $capQ->num_rows > 0 ? $capQ->fetch_assoc() : null;
 $capTtdImg = ($capData && file_exists("uploads/uplod_ttd/" . $capData['uplod_ttd'])) ? "uploads/uplod_ttd/" . $capData['uplod_ttd'] : null;

function getUserInitials($name) {
    $words = explode(' ', $name);
    $initials = '';
    foreach ($words as $w) { $initials .= strtoupper($w[0]); }
    return substr($initials, 0, 2);
}

function badgeAkreditasi($val) {
    $v = strtoupper(trim($val));
    if ($v === 'A' || strpos($v, 'UNGgUL') !== false)       return 'pill-green';
    if ($v === 'B' || strpos($v, 'BAIK') !== false)         return 'pill-blue';
    if ($v === 'C' || strpos($v, 'CUKUP') !== false)        return 'pill-gold';
    if ($v === 'TTA' || strpos($v, 'TERAKREDITASI') !== false || strpos($v, 'BELUM') !== false) return 'pill-red';
    return 'pill-blue';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Data Sekolah - E-SPMB</title>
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
        
        /* Logo Fallback (Tanpa Gambar) */
        .logo-icon {
            width: 40px; height: 40px;
            background: linear-gradient(135deg, #FFD54F, #FFB300);
            border-radius: 10px; display: flex; align-items: center; justify-content: center;
            color: #0D47A1; font-weight: 800; font-size: 14px;
            box-shadow: 0 3px 12px rgba(255,179,0,0.35); flex-shrink: 0;
            overflow: hidden;
        }

        /* Logo Gambar (Tanpa Card/Bayangan, Lebih Besar, Warna Asli) */
        .sidebar-logo-img {
            height: 60px; /* Diperbesar lagi agar sangat terlihat jelas */
            width: auto;
            max-width: 110px;
            object-fit: contain;
            flex-shrink: 0;
            background: transparent;
            border-radius: 0;
            box-shadow: none;
            /* FILTER INI SUDAH DIHAPUS AGAR WARNA ASLI LOGO MUNCUL */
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
        .btn-success { background: linear-gradient(135deg, #00695C, #00897B); color: #FFF; padding: 8px 16px; border-radius: var(--radius-sm); font-weight: 600; font-size: 12.5px; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 2px 8px rgba(0,105,92,0.25); }
        .btn-success:hover { transform: translateY(-1px); }

        /* ===== CARDS ===== */
        .card { border-radius: var(--radius-md); overflow: hidden; border: 1px solid var(--border-light); background: var(--card-bg); margin-bottom: 20px; }
        .card-header { padding: 14px 16px; display: flex; justify-content: space-between; align-items: center; }
        .card-header h3 { font-size: 13px; font-weight: 700; display: flex; align-items: center; gap: 7px; }
        .card-header h3 i { font-size: 15px; }
        .card.ch-blue .card-header { background: linear-gradient(135deg, #1565C0, #1E88E5); color: #FFF; }
        .card.ch-blue .card-header h3 i { color: #FFD54F; }

        /* ===== TABLE ===== */
        .table-wrap { overflow-x: auto; -webkit-overflow-scrolling: touch; }
        .premium-table { width: 100%; border-collapse: collapse; min-width: 900px; }
        .premium-table th { text-align: left; font-size: 10px; color: var(--text-muted); font-weight: 700; text-transform: uppercase; letter-spacing: 0.4px; padding: 8px 10px; background: #F7F8FA; border-bottom: 2px solid var(--border-light); }
        .premium-table td { padding: 10px; font-size: 12.5px; color: var(--text-body); border-bottom: 1px solid var(--border-light); vertical-align: middle; }
        .premium-table tr:last-child td { border-bottom: none; }
        .premium-table tr:hover td { background: #FAFBFC; }
        .td-bold { font-weight: 600; color: var(--text-dark); }

        /* ===== PILLS ===== */
        .pill { padding: 2px 9px; border-radius: 20px; font-size: 10.5px; font-weight: 600; display: inline-flex; align-items: center; gap: 4px; white-space: nowrap; }
        .pill-green { background: var(--success-bg); color: #006644; }
        .pill-gold { background: var(--warning-bg); color: #975600; }
        .pill-blue { background: var(--info-bg); color: #0747A6; }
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
        .act-btn.print:hover { background: #E3FCEF; color: #00875A; border-color: #A7F3D0; }
        .act-btn.pdf:hover { background: #DEEBFF; color: #0065FF; border-color: #B3D4FF; }
        .act-btn.detail:hover { background: #F3F0FF; color: #5243AA; border-color: #DFD8FD; }

        /* ===== FORM ===== */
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
        .fg textarea { height: 70px; padding: 10px 12px; resize: vertical; }
        .fg input:focus, .fg select:focus, .fg textarea:focus { border-color: var(--blue-400); box-shadow: 0 0 0 3px rgba(33,150,243,0.12); }
        .fg input:disabled, .fg textarea:disabled, .fg select:disabled { background: #F7F8FA; color: var(--text-muted); cursor: default; border-color: var(--border-light); }
        .form-section-label { grid-column: 1 / -1; font-size: 12px; color: var(--blue-700); font-weight: 700; border-top: 1px solid var(--border-light); padding-top: 12px; margin-top: 4px; display: flex; align-items: center; gap: 6px; }
        .form-section-label i { font-size: 14px; }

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

        .preview-container { width: 100%; height: 60vh; overflow: auto; background: #525659; padding: 20px; display: flex; justify-content: center; border-radius: var(--radius-sm); }
        .preview-page { width: 210mm; min-height: 297mm; background: white; padding: 20mm; box-shadow: 0 0 10px rgba(0,0,0,0.5); font-family: 'Times New Roman', serif; font-size: 12pt; color: #000; }

        /* ===== EMPTY STATE ===== */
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

        /* ===== PRINT ===== */
        @media print {
            .sidebar, .topbar, .infobar, .app-footer, .page-header, .modal-overlay, .sidebar-overlay, .mobile-cards { display: none !important; }
            .main-wrapper { display: block; overflow: visible; height: auto; }
            .dashboard-content { overflow: visible; padding: 0; }
            body { background: #fff; color: #000; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .print-area { display: block !important; }
            .print-page { width: 210mm; min-height: 297mm; padding: 20mm; margin: 0 auto; background: #fff; }
            .surat-kop { text-align: center; border-bottom: 3px double #000; padding-bottom: 10px; margin-bottom: 20px; }
            .surat-kop img.kop-img { width: 100%; max-height: 120px; object-fit: contain; display: block; margin-bottom: 5px; }
            .surat-kop h2 { font-size: 16pt; font-weight: bold; margin: 0; text-transform: uppercase; }
            .surat-kop h3 { font-size: 11pt; margin: 2px 0; font-weight: normal; text-transform: uppercase; }
            .surat-kop .alamat { font-size: 9pt; color: #444; }
            .surat-title { text-align: center; margin-bottom: 25px; }
            .surat-title h3 { font-size: 14pt; font-weight: bold; text-transform: uppercase; margin: 0; }
            .profil-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; font-size: 11pt; }
            .profil-table td { padding: 6px 0; vertical-align: top; }
            .profil-table td:first-child { width: 35%; font-weight: bold; color: #333; }
            .profil-table tr { border-bottom: 1px dotted #ccc; }
            .ttd-area { float: right; width: 250px; text-align: center; margin-top: 30px; }
            .ttd-area .ttd-header { font-size: 11pt; font-weight: bold; margin-bottom: 5px; }
            .ttd-area .ttd-space { height: 90px; position: relative; }
            .ttd-area img.ttd-img { position: absolute; top: 50%; left: 50%; transform: translate(-50%,-50%) rotate(-5deg); width: 140px; opacity: 0.9; }
            .ttd-area .ttd-name { font-size: 11pt; font-weight: bold; text-decoration: underline; margin-top: 5px; }
            .ttd-area .ttd-nip { font-size: 10pt; margin-top: 2px; }
        }
        .print-area { display: none; }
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
                <div class="menu-item"><a href="data_sekolah" class="menu-link active"><i class="ph ph-buildings menu-icon"></i><span class="menu-text">Data Sekolah</span></a></div>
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
            <div class="infobar-item"><i class="ph ph-identification-card"></i><span>NPSN: <strong><?= htmlspecialchars($npsnSekolah) ?></strong></span></div><div class="infobar-divider"></div>
            <div class="infobar-item"><i class="ph ph-shield-check"></i><span>Akreditasi <strong><?= htmlspecialchars($akreditasiSekolah) ?></strong></span></div>
            <div class="infobar-sync"><i class="ph-fill ph-check-circle"></i> Data Tersinkronisasi</div>
        </div>

        <header class="topbar">
            <div class="topbar-left">
                <button class="btn-toggle" onclick="toggleSidebar()" aria-label="Menu"><i class="ph ph-list"></i></button>
                <div class="breadcrumb"><i class="ph ph-house"></i> E-SPMB <i class="ph ph-caret-right"></i> Master Data <i class="ph ph-caret-right"></i> <b>Data Sekolah</b></div>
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
                    <h2>Data Sekolah</h2>
                    <p>Master Data &mdash; <span>Kelola informasi profil sekolah</span></p>
                </div>
                <div class="header-actions">
                    <button class="btn-outline" onclick="window.location.href=window.location.pathname"><i class="ph ph-arrows-clockwise"></i> <span>Segarkan</span></button>
                    <button class="btn-primary" onclick="openModal('addModal')"><i class="ph ph-plus"></i> <span>Tambah Sekolah</span></button>
                </div>
            </div>

            <div class="card ch-blue">
                <div class="card-header">
                    <h3><i class="ph ph-buildings"></i> Daftar Sekolah</h3>
                    <span style="font-size:12px;color:rgba(255,255,255,0.7);font-weight:500"><?= $totalData ?> data</span>
                </div>
                <div class="card-body" style="padding:0">
                    <div class="table-wrap">
                        <table class="premium-table">
                            <thead><tr><th style="width:40px">No</th><th>Nama Sekolah</th><th>NPSN</th><th>Alamat</th><th>Kecamatan</th><th>Kabupaten</th><th>Kepala Sekolah</th><th>Operator</th><th>Akreditasi</th><th style="width:180px">Aksi</th></tr></thead>
                            <tbody>
                            <?php $no = 1; if ($totalData > 0): while ($row = $dataSekolah->fetch_assoc()): $akrClass = badgeAkreditasi($row['status_akreditasi']); ?>
                            <tr>
                                <td style="text-align:center;font-weight:600;color:var(--text-muted)"><?= $no++; ?></td>
                                <td class="td-bold"><?= htmlspecialchars($row['nama_sekolah']); ?></td>
                                <td><?= htmlspecialchars($row['npsn']); ?></td>
                                <td><?= htmlspecialchars($row['alamat_sekolah']); ?></td>
                                <td><?= htmlspecialchars($row['kecamatan']); ?></td>
                                <td><?= htmlspecialchars($row['kabupaten']); ?></td>
                                <td><div style="font-weight:600"><?= htmlspecialchars($row['kepala_sekolah']); ?></div><small style="color:var(--text-muted);font-size:11px"><?= htmlspecialchars($row['nip_npsn_kepsek']); ?></small></td>
                                <td><div style="font-weight:600"><?= htmlspecialchars($row['ops_sekolah']); ?></div><small style="color:var(--text-muted);font-size:11px"><?= htmlspecialchars($row['nip_npsn_ops']); ?></small></td>
                                <td><span class="pill <?= $akrClass; ?>"><?= htmlspecialchars($row['status_akreditasi']); ?></span></td>
                                <td><div class="act-btns">
                                    <button class="act-btn detail" onclick="lihatDetail(<?= $row['id_sekolah']; ?>)" title="Detail"><i class="ph ph-eye"></i></button>
                                    <button class="act-btn pdf" onclick="previewPDF(<?= $row['id_sekolah']; ?>)" title="Preview PDF"><i class="ph ph-file-pdf"></i></button>
                                    <button class="act-btn print" onclick="cetakSekolah(<?= $row['id_sekolah']; ?>)" title="Cetak"><i class="ph ph-printer"></i></button>
                                    <button class="act-btn edit" onclick="bukaEdit(<?= $row['id_sekolah']; ?>)" title="Edit"><i class="ph ph-pencil-simple"></i></button>
                                    <button class="act-btn del" onclick="confirmHapus(<?= $row['id_sekolah']; ?>,'<?= htmlspecialchars(addslashes($row['nama_sekolah'])); ?>')"><i class="ph ph-trash-simple"></i></button>
                                </div></td>
                            </tr>
                            <?php endwhile; else: ?>
                            <tr><td colspan="10"><div class="empty-state"><i class="ph ph-buildings"></i><h4>Data Kosong</h4><p>Belum ada data sekolah.</p></div></td></tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="mobile-cards">
                    <?php if ($totalData > 0) { $dataSekolah->data_seek(0); } while ($totalData > 0 && $row = $dataSekolah->fetch_assoc()): $akrClass = badgeAkreditasi($row['status_akreditasi']); ?>
                    <div class="skl-card">
                        <div class="skl-card-top"><div class="skl-card-icon"><i class="ph ph-buildings"></i></div><div class="skl-card-info"><div class="skl-card-name"><?= htmlspecialchars($row['nama_sekolah']); ?></div><div class="skl-card-npsn">NPSN: <?= htmlspecialchars($row['npsn']); ?></div></div></div>
                        <div class="skl-card-badges"><span class="pill <?= $akrClass; ?>"><?= htmlspecialchars($row['status_akreditasi']); ?></span></div>
                        <div class="skl-card-meta"><span><i class="ph ph-map-pin"></i> <?= htmlspecialchars($row['kecamatan']); ?></span><span><i class="ph ph-user"></i> <?= htmlspecialchars($row['kepala_sekolah']); ?></span></div>
                        <div class="skl-card-actions">
                            <button onclick="lihatDetail(<?= $row['id_sekolah']; ?>)" style="color:#5243AA"><i class="ph ph-eye"></i></button>
                            <button onclick="previewPDF(<?= $row['id_sekolah']; ?>)" style="color:#0065FF"><i class="ph ph-file-pdf"></i></button>
                            <button onclick="cetakSekolah(<?= $row['id_sekolah']; ?>)" style="color:#00875A"><i class="ph ph-printer"></i></button>
                            <button onclick="bukaEdit(<?= $row['id_sekolah']; ?>)" style="color:#B45309"><i class="ph ph-pencil-simple"></i></button>
                            <button onclick="confirmHapus(<?= $row['id_sekolah']; ?>,'<?= htmlspecialchars(addslashes($row['nama_sekolah'])); ?>')" style="color:#DE350B"><i class="ph ph-trash-simple"></i></button>
                        </div>
                    </div>
                    <?php endwhile; ?>
                    </div>
                </div>
            </div>
        </section>

        <footer class="app-footer">
            <div class="footer-left"><span style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis">Hak Cipta &copy; <?= date('Y') ?> Panitia PPDB</span></div>
            <div class="footer-right"><span class="footer-security"><i class="ph-fill ph-shield-check"></i> Terlindungi</span><span class="footer-version">E-SPMB v2.0</span></div>
        </footer>
    </div>

    <div class="print-area" id="printArea"><div class="print-page" id="printPageContent"></div></div>

    <!-- MODAL TAMBAH -->
    <div class="modal-overlay" id="addModal"><div class="modal-box">
        <div class="modal-header"><h3><i class="ph ph-plus-circle"></i> Tambah Sekolah Baru</h3><button class="modal-close-btn" onclick="closeModal('addModal')"><i class="ph ph-x"></i></button></div>
        <form method="POST" action="" enctype="multipart/form-data">
            <div class="modal-body"><div class="form-grid">
                <div class="fg fg-full"><label>Nama Sekolah <span class="req">*</span></label><input type="text" name="nama_sekolah" required></div>
                <div class="fg"><label>NPSN <span class="req">*</span></label><input type="text" name="npsn" required></div>
                <div class="fg"><label>Status Akreditasi <span class="req">*</span></label><select name="status_akreditasi" required><option value="A (Unggul)">A (Unggul)</option><option value="B (Baik)">B (Baik)</option><option value="C (Cukup)">C (Cukup)</option><option value="Belum Terakreditasi">Belum Terakreditasi</option><option value="TTA (Tidak Terakreditasi)">TTA (Tidak Terakreditasi)</option></select></div>
                <div class="fg fg-full"><label>Logo Sekolah</label><input type="file" name="logo_sekolah" accept="image/*" style="height:auto;padding:8px 0"></div>
                <div class="fg fg-full"><label>Alamat Lengkap <span class="req">*</span></label><textarea name="alamat_sekolah" required></textarea></div>
                <div class="fg"><label>Desa/Kelurahan <span class="req">*</span></label><input type="text" name="desa" required></div>
                <div class="fg"><label>Kecamatan <span class="req">*</span></label><input type="text" name="kecamatan" required></div>
                <div class="fg"><label>Kabupaten/Kota <span class="req">*</span></label><input type="text" name="kabupaten" required></div>
                <div class="fg"><label>Provinsi <span class="req">*</span></label><input type="text" name="provinsi" required></div>
                <div class="fg"><label>Kode Pos <span class="req">*</span></label><input type="text" name="kode_pos" required></div>
                <div class="form-section-label"><i class="ph ph-user"></i> Kepala Sekolah</div>
                <div class="fg"><label>Nama Kepala Sekolah <span class="req">*</span></label><input type="text" name="kepala_sekolah" required></div>
                <div class="fg"><label>NIP / NPSN Kepsek <span class="req">*</span></label><input type="text" name="nip_npsn_kepsek" required></div>
                <div class="form-section-label"><i class="ph ph-user-gear"></i> Operator Sekolah</div>
                <div class="fg"><label>Nama Operator <span class="req">*</span></label><input type="text" name="ops_sekolah" required></div>
                <div class="fg"><label>NIP / NPSN Operator <span class="req">*</span></label><input type="text" name="nip_npsn_ops" required></div>
            </div></div>
            <div class="modal-footer"><button type="button" class="btn-outline" onclick="closeModal('addModal')"><i class="ph ph-x"></i> Batal</button><button type="submit" name="tambah_data" class="btn-primary"><i class="ph ph-floppy-disk"></i> Simpan Data</button></div>
        </form>
    </div></div>

    <!-- MODAL DETAIL -->
    <div class="modal-overlay" id="detailModal"><div class="modal-box">
        <div class="modal-header"><h3><i class="ph ph-info"></i> Detail Sekolah</h3><button class="modal-close-btn" onclick="closeModal('detailModal')"><i class="ph ph-x"></i></button></div>
        <div class="modal-body"><div class="form-grid">
            <div class="fg fg-full"><label>Nama Sekolah</label><input type="text" id="det_nama_sekolah" disabled></div>
            <div class="fg"><label>NPSN</label><input type="text" id="det_npsn" disabled></div>
            <div class="fg"><label>Status Akreditasi</label><input type="text" id="det_status_akreditasi" disabled></div>
            <div class="fg fg-full"><label>Alamat Lengkap</label><textarea id="det_alamat_sekolah" disabled style="height:60px"></textarea></div>
            <div class="fg"><label>Desa/Kelurahan</label><input type="text" id="det_desa" disabled></div>
            <div class="fg"><label>Kecamatan</label><input type="text" id="det_kecamatan" disabled></div>
            <div class="fg"><label>Kabupaten/Kota</label><input type="text" id="det_kabupaten" disabled></div>
            <div class="fg"><label>Provinsi</label><input type="text" id="det_provinsi" disabled></div>
            <div class="fg"><label>Kode Pos</label><input type="text" id="det_kode_pos" disabled></div>
            <div class="form-section-label"><i class="ph ph-user"></i> Kepala Sekolah</div>
            <div class="fg"><label>Nama Kepala Sekolah</label><input type="text" id="det_kepala_sekolah" disabled></div>
            <div class="fg"><label>NIP / NPSN Kepsek</label><input type="text" id="det_nip_npsn_kepsek" disabled></div>
            <div class="form-section-label"><i class="ph ph-user-gear"></i> Operator Sekolah</div>
            <div class="fg"><label>Nama Operator</label><input type="text" id="det_ops_sekolah" disabled></div>
            <div class="fg"><label>NIP / NPSN Operator</label><input type="text" id="det_nip_npsn_ops" disabled></div>
        </div></div>
        <div class="modal-footer"><button type="button" class="btn-primary" onclick="closeModal('detailModal')">Tutup</button></div>
    </div></div>

    <!-- MODAL PREVIEW PDF -->
    <div class="modal-overlay" id="pdfPreviewModal"><div class="modal-box" style="max-width:900px">
        <div class="modal-header"><h3><i class="ph ph-file-pdf"></i> Preview Dokumen</h3><button class="modal-close-btn" onclick="closeModal('pdfPreviewModal')"><i class="ph ph-x"></i></button></div>
        <div class="modal-body" style="padding:0;background:#525659"><div class="preview-container"><div id="pdfPreviewContent" class="preview-page"></div></div></div>
        <div class="modal-footer"><button type="button" class="btn-outline" onclick="closeModal('pdfPreviewModal')"><i class="ph ph-x"></i> Tutup</button><button type="button" class="btn-success" onclick="downloadRealPDF()"><i class="ph ph-download-simple"></i> Download PDF</button></div>
    </div></div>

    <!-- MODAL EDIT -->
    <div class="modal-overlay" id="editModal"><div class="modal-box">
        <div class="modal-header"><h3><i class="ph ph-pencil-simple"></i> Edit Data Sekolah</h3><button class="modal-close-btn" onclick="closeModal('editModal')"><i class="ph ph-x"></i></button></div>
        <form method="POST" action="" enctype="multipart/form-data">
            <input type="hidden" name="id_sekolah" id="edit_id_sekolah">
            <div class="modal-body"><div class="form-grid">
                <div class="fg fg-full"><label>Nama Sekolah <span class="req">*</span></label><input type="text" name="nama_sekolah" id="edit_nama_sekolah" required></div>
                <div class="fg"><label>NPSN <span class="req">*</span></label><input type="text" name="npsn" id="edit_npsn" required></div>
                <div class="fg"><label>Status Akreditasi <span class="req">*</span></label><select name="status_akreditasi" id="edit_status_akreditasi" required><option value="A (Unggul)">A (Unggul)</option><option value="B (Baik)">B (Baik)</option><option value="C (Cukup)">C (Cukup)</option><option value="Belum Terakreditasi">Belum Terakreditasi</option><option value="TTA (Tidak Terakreditasi)">TTA (Tidak Terakreditasi)</option></select></div>
                <div class="fg fg-full"><label>Logo Sekolah</label><input type="file" name="logo_sekolah" accept="image/*" style="height:auto;padding:8px 0"></div>
                <div class="fg fg-full"><label>Alamat Lengkap <span class="req">*</span></label><textarea name="alamat_sekolah" id="edit_alamat_sekolah" required></textarea></div>
                <div class="fg"><label>Desa/Kelurahan <span class="req">*</span></label><input type="text" name="desa" id="edit_desa" required></div>
                <div class="fg"><label>Kecamatan <span class="req">*</span></label><input type="text" name="kecamatan" id="edit_kecamatan" required></div>
                <div class="fg"><label>Kabupaten/Kota <span class="req">*</span></label><input type="text" name="kabupaten" id="edit_kabupaten" required></div>
                <div class="fg"><label>Provinsi <span class="req">*</span></label><input type="text" name="provinsi" id="edit_provinsi" required></div>
                <div class="fg"><label>Kode Pos <span class="req">*</span></label><input type="text" name="kode_pos" id="edit_kode_pos" required></div>
                <div class="form-section-label"><i class="ph ph-user"></i> Kepala Sekolah</div>
                <div class="fg"><label>Nama Kepala Sekolah <span class="req">*</span></label><input type="text" name="kepala_sekolah" id="edit_kepala_sekolah" required></div>
                <div class="fg"><label>NIP / NPSN Kepsek <span class="req">*</span></label><input type="text" name="nip_npsn_kepsek" id="edit_nip_npsn_kepsek" required></div>
                <div class="form-section-label"><i class="ph ph-user-gear"></i> Operator Sekolah</div>
                <div class="fg"><label>Nama Operator <span class="req">*</span></label><input type="text" name="ops_sekolah" id="edit_ops_sekolah" required></div>
                <div class="fg"><label>NIP / NPSN Operator <span class="req">*</span></label><input type="text" name="nip_npsn_ops" id="edit_nip_npsn_ops" required></div>
            </div></div>
            <div class="modal-footer"><button type="button" class="btn-outline" onclick="closeModal('editModal')"><i class="ph ph-x"></i> Batal</button><button type="submit" name="edit_data" class="btn-primary"><i class="ph ph-floppy-disk"></i> Perbarui Data</button></div>
        </form>
    </div></div>

    <!-- MODAL HAPUS -->
    <div class="modal-overlay" id="deleteModal"><div class="modal-box" style="max-width:440px">
        <div class="modal-header"><h3><i class="ph ph-warning text-danger"></i> Konfirmasi Hapus</h3><button class="modal-close-btn" onclick="closeModal('deleteModal')"><i class="ph ph-x"></i></button></div>
        <div class="del-body"><div class="del-icon"><i class="ph ph-trash-simple"></i></div><h3>Hapus Data Sekolah?</h3><p>Data yang dihapus tidak dapat dikembalikan.</p><p class="del-name" id="delName"></p></div>
        <form method="GET" action=""><input type="hidden" name="hapus" id="delId">
            <div class="modal-footer" style="justify-content:center;gap:14px"><button type="button" class="btn-outline" onclick="closeModal('deleteModal')"><i class="ph ph-x"></i> Batal</button><button type="submit" class="btn-danger"><i class="ph ph-trash-simple"></i> Ya, Hapus</button></div>
        </form>
    </div></div>

    <script>
    let currentPDFId = null;

    function toggleSidebar(){document.getElementById('sidebar').classList.toggle('open');document.getElementById('sidebarOverlay').classList.toggle('show')}
    function closeSidebar(){document.getElementById('sidebar').classList.remove('open');document.getElementById('sidebarOverlay').classList.remove('show')}
    function toggleFullscreen(){if(!document.fullscreenElement)document.documentElement.requestFullscreen().catch(function(){});else document.exitFullscreen()}

    function openModal(id){document.getElementById(id).classList.add('show');document.body.style.overflow='hidden'}
    function closeModal(id){document.getElementById(id).classList.remove('show');document.body.style.overflow=''}
    document.querySelectorAll('.modal-overlay').forEach(function(ov){ov.addEventListener('click',function(e){if(e.target===ov){ov.classList.remove('show');document.body.style.overflow=''}})});

    function lihatDetail(id) {
        Swal.fire({title:'Memuat...',didOpen:()=>Swal.showLoading(),allowOutsideClick:false});
        fetch('data_sekolah.php?get_data='+id).then(r=>r.json()).then(data=>{
            Swal.close();
            if(data.error) return Swal.fire('Gagal',data.error,'error');
            document.getElementById('det_nama_sekolah').value = data.nama_sekolah||'';
            document.getElementById('det_npsn').value = data.npsn||'';
            document.getElementById('det_status_akreditasi').value = data.status_akreditasi||'';
            document.getElementById('det_alamat_sekolah').value = data.alamat_sekolah||'';
            document.getElementById('det_desa').value = data.desa||'';
            document.getElementById('det_kecamatan').value = data.kecamatan||'';
            document.getElementById('det_kabupaten').value = data.kabupaten||'';
            document.getElementById('det_provinsi').value = data.provinsi||'';
            document.getElementById('det_kode_pos').value = data.kode_pos||'';
            document.getElementById('det_kepala_sekolah').value = data.kepala_sekolah||'';
            document.getElementById('det_nip_npsn_kepsek').value = data.nip_npsn_kepsek||'';
            document.getElementById('det_ops_sekolah').value = data.ops_sekolah||'';
            document.getElementById('det_nip_npsn_ops').value = data.nip_npsn_ops||'';
            openModal('detailModal');
        }).catch(()=>Swal.close());
    }

    function previewPDF(id) {
        currentPDFId = id;
        Swal.fire({title:'Memuat Preview...',didOpen:()=>Swal.showLoading(),allowOutsideClick:false});
        fetch('data_sekolah.php?cetak_id='+id).then(r=>r.json()).then(data=>{
            Swal.close();
            if(data.error) return Swal.fire('Gagal',data.error,'error');
            document.getElementById('pdfPreviewContent').innerHTML = generatePrintHTML(data);
            openModal('pdfPreviewModal');
        }).catch(()=>Swal.close());
    }

    function downloadRealPDF() {
        if(!currentPDFId) return;
        window.location.href = 'data_sekolah.php?download_pdf=' + currentPDFId;
    }

    function cetakSekolah(id) {
        Swal.fire({title:'Menyiapkan Cetak...',didOpen:()=>Swal.showLoading(),allowOutsideClick:false});
        fetch('data_sekolah.php?cetak_id='+id).then(r=>r.json()).then(data=>{
            Swal.close();
            if(data.error) return Swal.fire('Gagal',data.error,'error');
            document.getElementById('printPageContent').innerHTML = generatePrintHTML(data);
            window.print();
        }).catch(()=>Swal.close());
    }

    function generatePrintHTML(d) {
        const kopImg = '<?= $kopSuratImg ? htmlspecialchars($kopSuratImg) : ""; ?>';
        const ttdImg = '<?= $capTtdImg ? htmlspecialchars($capTtdImg) : ""; ?>';
        const months = ["Januari","Februari","Maret","April","Mei","Juni","Juli","Agustus","September","Oktober","November","Desember"];
        const dateStr = new Date().getDate() + ' ' + months[new Date().getMonth()] + ' ' + new Date().getFullYear();
        let kopHTML = kopImg ? '<img src="'+kopImg+'" class="kop-img">' : '<h2>'+d.nama_sekolah+'</h2><h3>NPSN: '+d.npsn+' | Akreditasi: '+d.status_akreditasi+'</h3><div class="alamat">'+d.alamat_sekolah+', '+d.kecamatan+', '+d.kabupaten+', '+d.provinsi+'</div>';
        let ttdHTML = ttdImg ? '<img src="'+ttdImg+'" class="ttd-img">' : '';
        return '<div class="surat-kop">'+kopHTML+'</div><div class="surat-title"><h3>PROFIL SEKOLAH</h3><p>Dokumen Resmi Identitas Sekolah</p></div><table class="profil-table"><tr><td>Nama Sekolah</td><td>: '+d.nama_sekolah+'</td></tr><tr><td>NPSN</td><td>: '+d.npsn+'</td></tr><tr><td>Status Akreditasi</td><td>: '+d.status_akreditasi+'</td></tr><tr><td>Alamat Lengkap</td><td>: '+d.alamat_sekolah+'</td></tr><tr><td>Desa/Kelurahan</td><td>: '+d.desa+'</td></tr><tr><td>Kecamatan</td><td>: '+d.kecamatan+'</td></tr><tr><td>Kabupaten/Kota</td><td>: '+d.kabupaten+'</td></tr><tr><td>Provinsi</td><td>: '+d.provinsi+'</td></tr><tr><td>Kode Pos</td><td>: '+d.kode_pos+'</td></tr><tr><td colspan="2" style="padding-top:10px;border:none"><strong>Kepala Sekolah</strong></td></tr><tr><td>Nama Kepala Sekolah</td><td>: '+d.kepala_sekolah+'</td></tr><tr><td>NIP / NPSN</td><td>: '+d.nip_npsn_kepsek+'</td></tr><tr><td colspan="2" style="padding-top:10px;border:none"><strong>Operator Sekolah</strong></td></tr><tr><td>Nama Operator</td><td>: '+d.ops_sekolah+'</td></tr><tr><td>NIP / NPSN</td><td>: '+d.nip_npsn_ops+'</td></tr></table><div style="clear:both"></div><div class="ttd-area"><div class="ttd-header">'+d.kabupaten+', '+dateStr+'</div><div class="ttd-header">Kepala Sekolah,</div><div class="ttd-space">'+ttdHTML+'</div><div class="ttd-name">'+d.kepala_sekolah+'</div><div class="ttd-nip">NIP. '+d.nip_npsn_kepsek+'</div></div>';
    }

    function bukaEdit(id) {
        Swal.fire({title:'Memuat...',didOpen:()=>Swal.showLoading(),allowOutsideClick:false});
        fetch('data_sekolah.php?get_data='+id).then(r=>r.json()).then(data=>{
            Swal.close();
            if(data.error) return Swal.fire('Gagal',data.error,'error');
            document.getElementById('edit_id_sekolah').value = data.id_sekolah;
            document.getElementById('edit_nama_sekolah').value = data.nama_sekolah||'';
            document.getElementById('edit_npsn').value = data.npsn||'';
            document.getElementById('edit_status_akreditasi').value = data.status_akreditasi||'A (Unggul)';
            document.getElementById('edit_alamat_sekolah').value = data.alamat_sekolah||'';
            document.getElementById('edit_desa').value = data.desa||'';
            document.getElementById('edit_kecamatan').value = data.kecamatan||'';
            document.getElementById('edit_kabupaten').value = data.kabupaten||'';
            document.getElementById('edit_provinsi').value = data.provinsi||'';
            document.getElementById('edit_kode_pos').value = data.kode_pos||'';
            document.getElementById('edit_kepala_sekolah').value = data.kepala_sekolah||'';
            document.getElementById('edit_nip_npsn_kepsek').value = data.nip_npsn_kepsek||'';
            document.getElementById('edit_ops_sekolah').value = data.ops_sekolah||'';
            document.getElementById('edit_nip_npsn_ops').value = data.nip_npsn_ops||'';
            openModal('editModal');
        }).catch(()=>Swal.fire('Error','Gagal mengambil data.','error'));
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
        $swalText = $alert==='tambah_success' ? 'Data berhasil ditambahkan.' : 
                    ($alert==='edit_success' ? 'Data berhasil diperbarui.' : 
                    ($alert==='hapus_success' ? 'Data berhasil dihapus.' : 'Terjadi kesalahan sistem.'));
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