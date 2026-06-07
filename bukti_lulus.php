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
// === AMBIL DATA SEKOLAH ===
// ==========================================
 $sekQ = $koneksi->query("SELECT * FROM data_sekolah ORDER BY id_sekolah ASC LIMIT 1");
 $sekolah = ($sekQ && $sekQ->num_rows > 0) ? $sekQ->fetch_assoc() : null;
 $namaSekolah  = $sekolah['nama_sekolah'] ?? "Belum Diatur";
 $npsnSekolah  = $sekolah['npsn'] ?? "-";
 $alamatSekolah = trim(($sekolah['alamat_sekolah'] ?? "-") . ", Desa " . ($sekolah['desa'] ?? "-") . ", Kec. " . ($sekolah['kecamatan'] ?? "-") . ", " . ($sekolah['kabupaten'] ?? "-") . ", " . ($sekolah['provinsi'] ?? "-"), " ,");
 $kepsekNama   = $sekolah['kepala_sekolah'] ?? "-";
 $kepsekNip    = $sekolah['nip_npsn_kepsek'] ?? "-";
 $akreditasiSekolah = $sekolah['status_akreditasi'] ?? "-";
 $kotaTtd      = $sekolah['kabupaten'] ?? $namaSekolah;
 $logoPath = (!empty($sekolah['logo_sekolah']) && file_exists('logo_sekolah/' . $sekolah['logo_sekolah'])) 
            ? 'logo_sekolah/' . htmlspecialchars($sekolah['logo_sekolah']) : '';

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
// === TAHUN AJARAN ===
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
// === DATA SISWA LULUS ===
// ==========================================
 $sqlLulus = "SELECT ds.*, dg.nama_gelombang, dj.nama_jurusan,
                    (SELECT nama_sekolah FROM pendidikan_siswa WHERE id_siswa=ds.id_siswa LIMIT 1) as asal_sekolah_nama
             FROM data_siswa ds 
             LEFT JOIN data_gelombang dg ON ds.id_gelombang = dg.id_gelombang
             LEFT JOIN data_jurusan dj ON ds.minat_jurusan = dj.id_jurusan
             WHERE ds.status_verifikasi = 'Lulus' 
             ORDER BY ds.nama_lengkap ASC";
 $dataLulus = $koneksi->query($sqlLulus);
 $totalLulus = $dataLulus->num_rows;

 $totalSemua   = $koneksi->query("SELECT COUNT(*) as c FROM data_siswa")->fetch_assoc()['c'];
 $totalBelum   = $koneksi->query("SELECT COUNT(*) as c FROM data_siswa WHERE status_verifikasi='Belum'")->fetch_assoc()['c'];
 $totalDitolak = $koneksi->query("SELECT COUNT(*) as c FROM data_siswa WHERE status_verifikasi='Ditolak'")->fetch_assoc()['c'];

 $dropGelombangArr = [];
 $dg = $koneksi->query("SELECT id_gelombang, nama_gelombang FROM data_gelombang ORDER BY id_gelombang ASC");
if ($dg) while ($g = $dg->fetch_assoc()) $dropGelombangArr[] = $g;

 $dropJurusanArr = [];
 $dj = $koneksi->query("SELECT id_jurusan, nama_jurusan FROM data_jurusan ORDER BY id_jurusan ASC");
if ($dj) while ($j = $dj->fetch_assoc()) $dropJurusanArr[] = $j;

// ==========================================
// === AJAX ENDPOINTS ===
// ==========================================
if (isset($_GET['cetak_id'])) {
    header('Content-Type: application/json');
    $id = (int)$_GET['cetak_id'];
    $ds = $koneksi->query("SELECT ds.*, dg.nama_gelombang, dj.nama_jurusan FROM data_siswa ds LEFT JOIN data_gelombang dg ON ds.id_gelombang=dg.id_gelombang LEFT JOIN data_jurusan dj ON ds.minat_jurusan=dj.id_jurusan WHERE ds.id_siswa=$id AND ds.status_verifikasi='Lulus'")->fetch_assoc();
    if (!$ds) { echo json_encode(['error' => 'Data tidak ditemukan']); exit; }
    $dp = $koneksi->query("SELECT * FROM pendidikan_siswa WHERE id_siswa=$id")->fetch_assoc();
    $do = $koneksi->query("SELECT * FROM data_orang_tua WHERE id_siswa=$id")->fetch_assoc();
    $noUrut = str_pad($id, 4, '0', STR_PAD_LEFT);
    $thn = date('Y');
    echo json_encode([
        'siswa'       => $ds,
        'pendidikan'  => $dp,
        'ortu'        => $do,
        'no_surat'    => "422.1/" . $noUrut . "/SPMB/" . $thn,
        'no_daftar'   => "PPDB-" . $thn . "-" . str_pad($id, 5, '0', STR_PAD_LEFT),
        'tgl_surat'   => date('j') . ' ' . bulanIndo(date('n')) . ' ' . date('Y'),
        'tahun_ajaran'=> $tahunAjaran,
        'sekolah'     => $sekolah
    ]);
    exit;
}

if (isset($_GET['cetak_massal'])) {
    header('Content-Type: application/json');
    $ids = explode(',', $_GET['cetak_massal']);
    $results = [];
    foreach ($ids as $id) {
        $id = (int)$id;
        $ds = $koneksi->query("SELECT ds.*, dg.nama_gelombang, dj.nama_jurusan FROM data_siswa ds LEFT JOIN data_gelombang dg ON ds.id_gelombang=dg.id_gelombang LEFT JOIN data_jurusan dj ON ds.minat_jurusan=dj.id_jurusan WHERE ds.id_siswa=$id AND ds.status_verifikasi='Lulus'")->fetch_assoc();
        if (!$ds) continue;
        $dp = $koneksi->query("SELECT * FROM pendidikan_siswa WHERE id_siswa=$id")->fetch_assoc();
        $do = $koneksi->query("SELECT * FROM data_orang_tua WHERE id_siswa=$id")->fetch_assoc();
        $noUrut = str_pad($id, 4, '0', STR_PAD_LEFT);
        $thn = date('Y');
        $results[] = [
            'siswa'       => $ds,
            'pendidikan'  => $dp,
            'ortu'        => $do,
            'no_surat'    => "422.1/" . $noUrut . "/SPMB/" . $thn,
            'no_daftar'   => "PPDB-" . $thn . "-" . str_pad($id, 5, '0', STR_PAD_LEFT),
            'tgl_surat'   => date('j') . ' ' . bulanIndo(date('n')) . ' ' . date('Y'),
            'tahun_ajaran'=> $tahunAjaran,
            'sekolah'     => $sekolah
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
    <title>Cetak Bukti Lulus - E-SPMB</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.0.3/src/regular/style.css">
    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.0.3/src/bold/style.css">
    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.0.3/src/fill/style.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <style>
        :root{--sidebar-w:280px;--topbar-h:56px;--infobar-h:40px;--footer-h:38px;--blue-900:#0B3D91;--blue-800:#0D47A1;--blue-700:#1565C0;--blue-600:#1976D2;--blue-500:#2196F3;--blue-400:#42A5F5;--blue-300:#64B5F6;--blue-200:#90CAF9;--blue-100:#BBDEFB;--blue-50:#E3F2FD;--bg-main:#EDF1F7;--card-bg:#FFFFFF;--text-dark:#172B4D;--text-body:#253858;--text-muted:#6B778C;--text-light:#8993A4;--border:#DFE1E6;--border-light:#EBECF0;--success:#00875A;--success-bg:#E3FCEF;--danger:#DE350B;--danger-bg:#FFEBE6;--warning:#FF991F;--warning-bg:#FFF7E6;--info:#0065FF;--info-bg:#DEEBFF;--radius-sm:6px;--radius-md:10px;--radius-lg:14px;--shadow-sm:0 1px 3px rgba(23,43,77,0.06);--shadow-md:0 4px 14px rgba(23,43,77,0.08);--shadow-lg:0 8px 28px rgba(23,43,77,0.12);--transition:0.2s ease}
        *,*::before,*::after{margin:0;padding:0;box-sizing:border-box}
        body{font-family:'Plus Jakarta Sans',-apple-system,BlinkMacSystemFont,sans-serif;background:var(--bg-main);color:var(--text-body);display:flex;height:100vh;height:100dvh;overflow:hidden;-webkit-font-smoothing:antialiased}
        a{text-decoration:none;color:inherit}button{font-family:inherit;cursor:pointer;border:none;background:none}input,select,textarea{font-family:inherit}
        .sidebar-overlay{display:none;position:fixed;inset:0;background:rgba(6,16,31,0.55);backdrop-filter:blur(2px);z-index:90;opacity:0;transition:opacity .3s ease}.sidebar-overlay.show{display:block;opacity:1}
        .sidebar{width:var(--sidebar-w);height:100vh;height:100dvh;background:#F8FAFD;display:flex;flex-direction:column;border-right:1px solid var(--border-light);transition:transform .3s cubic-bezier(.4,0,.2,1);z-index:100;flex-shrink:0}
        .sidebar-header{padding:18px 16px 14px;border-bottom:1px solid rgba(255,255,255,.15);background:linear-gradient(135deg,#0B3D91,#1565C0,#1976D2);flex-shrink:0}
        .sidebar-brand{display:flex;align-items:center;gap:11px}
        .logo-icon{width:40px;height:40px;background:linear-gradient(135deg,#FFD54F,#FFB300);border-radius:10px;display:flex;align-items:center;justify-content:center;color:#0D47A1;font-weight:800;font-size:14px;box-shadow:0 3px 12px rgba(255,179,0,.35);flex-shrink:0;overflow:hidden}
        .sidebar-logo-img{height:60px;width:auto;max-width:110px;object-fit:contain;flex-shrink:0;background:transparent;border-radius:0;box-shadow:none}
        .logo-text h1{font-size:16px;font-weight:800;color:#FFF;letter-spacing:.5px;line-height:1.2}.logo-text .logo-sub{font-size:9.5px;color:#90CAF9;font-weight:500;letter-spacing:.3px;display:flex;align-items:center;gap:6px;margin-top:2px}.logo-version{font-size:7.5px;font-weight:700;background:rgba(255,213,79,.3);color:#FFD54F;padding:1px 6px;border-radius:3px;letter-spacing:.5px}
        .sidebar-menu{flex:1;overflow-y:auto;padding:12px 10px}.sidebar-menu::-webkit-scrollbar{width:4px}.sidebar-menu::-webkit-scrollbar-thumb{background:#D0D5DD;border-radius:4px}
        .menu-section{margin-bottom:6px}.menu-section-label{padding:8px 12px 6px;font-size:9px;text-transform:uppercase;letter-spacing:1.2px;color:var(--text-light);font-weight:700}.menu-item{margin-bottom:3px}
        .menu-link{display:flex;align-items:center;padding:10px 12px;font-size:13px;font-weight:500;color:var(--text-body);cursor:pointer;transition:all .15s ease;border-radius:10px;position:relative}
        .menu-link:hover{background:#FFF;box-shadow:0 1px 4px rgba(23,43,77,.06);color:var(--text-dark)}
        .menu-link.active{background:linear-gradient(135deg,#0D47A1,#1565C0);color:#FFF;box-shadow:0 2px 10px rgba(13,71,161,.25);font-weight:600}
        .menu-link i.menu-icon{width:34px;height:34px;margin-right:10px;font-size:17px;flex-shrink:0;display:flex;align-items:center;justify-content:center;border-radius:8px;background:#EEF1F6;color:var(--blue-700);transition:all .15s ease}
        .menu-link:hover i.menu-icon{background:#E3F2FD;color:var(--blue-800)}.menu-link.active i.menu-icon{background:rgba(255,255,255,.18);color:#FFD54F}
        .menu-link .menu-text{flex:1;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .sidebar-footer{margin-top:auto;padding:12px 14px;border-top:1px solid var(--border-light);display:flex;align-items:center;gap:10px;flex-shrink:0;background:#FFF}
        .sidebar-footer .sf-avatar{width:36px;height:36px;border-radius:10px;background:linear-gradient(135deg,#1565C0,#42A5F5);color:#FFF;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:12px;flex-shrink:0}
        .sidebar-footer .sf-info{flex:1;min-width:0}.sidebar-footer .sf-name{font-size:12.5px;font-weight:700;color:var(--text-dark);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.sidebar-footer .sf-role{font-size:10px;color:var(--text-muted);font-weight:500}
        .sidebar-footer .sf-logout{width:34px;height:34px;display:flex;align-items:center;justify-content:center;color:var(--text-light);font-size:18px;transition:all var(--transition);border-radius:8px}.sidebar-footer .sf-logout:hover{color:#FF5252;background:#FFEBEE}
        .main-wrapper{flex:1;display:flex;flex-direction:column;overflow:hidden;min-width:0}
        .infobar{height:var(--infobar-h);background:linear-gradient(90deg,#0B3D91,#0D47A1,#1565C0);display:flex;align-items:center;padding:0 20px;gap:16px;font-size:11px;color:rgba(255,255,255,.65);flex-shrink:0;overflow-x:auto;white-space:nowrap}.infobar::-webkit-scrollbar{display:none}
        .infobar-item{display:flex;align-items:center;gap:5px}.infobar-item i{font-size:13px;color:#FFD54F}.infobar-item strong{color:#E3F2FD;font-weight:600}.infobar-divider{width:1px;height:16px;background:rgba(255,255,255,.12);flex-shrink:0}.infobar-sync{margin-left:auto;display:flex;align-items:center;gap:5px;color:#69F0AE;font-weight:500;font-size:11px}.infobar-sync i{font-size:13px}
        .topbar{height:var(--topbar-h);background:var(--card-bg);padding:0 16px;display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid var(--border);flex-shrink:0;z-index:50}
        .topbar-left{display:flex;align-items:center;gap:12px;min-width:0}.btn-toggle{font-size:21px;color:var(--text-muted);display:none;padding:4px;transition:color var(--transition);align-items:center;justify-content:center;width:40px;height:40px}.btn-toggle:hover{color:var(--text-dark)}
        .breadcrumb{font-size:12.5px;color:var(--text-muted);display:flex;align-items:center;gap:5px;white-space:nowrap;overflow:hidden}.breadcrumb i{font-size:12px;flex-shrink:0}.breadcrumb b{color:var(--text-dark);font-weight:600}
        .topbar-right{display:flex;align-items:center;gap:4px;flex-shrink:0}.topbar-btn{width:36px;height:36px;border-radius:var(--radius-sm);display:flex;align-items:center;justify-content:center;color:var(--text-muted);font-size:19px;transition:all var(--transition)}.topbar-btn:hover{background:var(--bg-main);color:var(--text-dark)}.topbar-sep{width:1px;height:22px;background:var(--border);margin:0 6px}
        .user-chip{display:flex;align-items:center;gap:8px;padding:4px 8px 4px 4px;border-radius:var(--radius-sm);transition:background var(--transition);cursor:pointer}.user-chip:hover{background:#F4F5F7}.user-chip-avatar{width:30px;height:30px;border-radius:var(--radius-sm);background:var(--blue-700);color:#FFF;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:11px}.user-chip-info{line-height:1.2}.user-chip-name{font-size:12px;font-weight:600;color:var(--text-dark)}.user-chip-role{font-size:10px;color:var(--text-muted)}
        .dashboard-content{flex:1;overflow-y:auto;padding:20px;padding-bottom:calc(20px + var(--footer-h))}.dashboard-content::-webkit-scrollbar{width:5px}.dashboard-content::-webkit-scrollbar-thumb{background:#C1C7D0;border-radius:5px}
        .page-header{margin-bottom:20px;display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px}.page-header h2{font-size:20px;font-weight:800;color:var(--text-dark);line-height:1.2}.page-header p{font-size:12.5px;color:var(--text-muted);margin-top:3px}.page-header p span{color:var(--blue-700);font-weight:600}
        .header-actions{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
        .btn-primary{background:linear-gradient(135deg,#1565C0,#1976D2);color:#FFF;padding:8px 16px;border-radius:var(--radius-sm);font-weight:600;font-size:12.5px;display:inline-flex;align-items:center;gap:6px;transition:all var(--transition);box-shadow:0 2px 8px rgba(21,101,192,.25)}.btn-primary:hover{background:linear-gradient(135deg,#0D47A1,#1565C0);transform:translateY(-1px);box-shadow:0 4px 14px rgba(21,101,192,.35)}
        .btn-outline{background:var(--card-bg);color:var(--text-dark);padding:8px 16px;border-radius:var(--radius-sm);font-weight:600;font-size:12.5px;display:inline-flex;align-items:center;gap:6px;border:1px solid var(--border);transition:all var(--transition)}.btn-outline:hover{border-color:var(--blue-700);color:var(--blue-700);background:var(--blue-50)}
        .btn-success{background:linear-gradient(135deg,#2E7D32,#43A047);color:#FFF;padding:8px 16px;border-radius:var(--radius-sm);font-weight:600;font-size:12.5px;display:inline-flex;align-items:center;gap:6px;box-shadow:0 2px 8px rgba(46,125,50,.25)}.btn-success:hover{transform:translateY(-1px)}
        .btn-danger{background:linear-gradient(135deg,#C62828,#E53935);color:#FFF;padding:8px 16px;border-radius:var(--radius-sm);font-weight:600;font-size:12.5px;display:inline-flex;align-items:center;gap:6px;box-shadow:0 2px 8px rgba(198,40,40,.25)}.btn-danger:hover{transform:translateY(-1px)}
        .btn-warning{background:linear-gradient(135deg,#E65100,#F57C00);color:#FFF;padding:8px 16px;border-radius:var(--radius-sm);font-weight:600;font-size:12.5px;display:inline-flex;align-items:center;gap:6px;box-shadow:0 2px 8px rgba(230,81,0,.25)}.btn-warning:hover{transform:translateY(-1px)}
        .stats-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:20px}
        .stat-card{background:#fff;border:1px solid var(--border-light);border-radius:var(--radius-md);padding:16px;display:flex;align-items:center;gap:12px;transition:all var(--transition);box-shadow:var(--shadow-sm);cursor:pointer}.stat-card:hover{box-shadow:var(--shadow-md);transform:translateY(-2px)}
        .stat-icon{width:42px;height:42px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:18px;color:#fff;flex-shrink:0}.stat-label{font-size:10px;font-weight:600;color:var(--text-muted);text-transform:uppercase;letter-spacing:.3px}.stat-value{font-size:1.3rem;font-weight:800;color:var(--text-dark);line-height:1.2}
        .card{border-radius:var(--radius-md);overflow:hidden;border:1px solid var(--border-light);background:var(--card-bg);margin-bottom:20px}
        .card-header{padding:14px 16px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px}.card-header h3{font-size:13px;font-weight:700;display:flex;align-items:center;gap:7px}.card-header h3 i{font-size:15px}
        .card.ch-green .card-header{background:linear-gradient(135deg,#2E7D32,#43A047);color:#FFF}.card.ch-green .card-header h3 i{color:#FFD54F}
        .filter-bar{display:flex;gap:10px;align-items:center;flex-wrap:wrap;padding:16px;border-bottom:1px solid var(--border-light)}
        .search-box{position:relative;flex:1;min-width:200px;max-width:280px}.search-box input{width:100%;height:38px;border:1px solid var(--border);border-radius:var(--radius-sm);padding:0 14px 0 38px;font-size:13px;color:var(--text-body);background:#fff;outline:none;transition:all var(--transition)}.search-box input:focus{border-color:var(--blue-400);box-shadow:0 0 0 3px rgba(33,150,243,.12)}.search-box i{position:absolute;left:12px;top:50%;transform:translateY(-50%);font-size:16px;color:var(--text-muted)}
        .filter-select{height:38px;border:1px solid var(--border);border-radius:var(--radius-sm);padding:0 10px;font-size:12.5px;color:var(--text-body);background:#fff;outline:none;max-width:150px}.filter-select:focus{border-color:var(--blue-400);box-shadow:0 0 0 3px rgba(33,150,243,.12)}
        .count-label{font-size:11px;color:var(--text-muted);font-weight:500;white-space:nowrap}
        .bulk-bar{background:linear-gradient(135deg,#1E293B,#334155);color:#FFF;padding:10px 16px;display:none;align-items:center;gap:10px;flex-wrap:wrap}.bulk-bar.show{display:flex}.bulk-bar .bulk-count{font-size:12.5px;font-weight:600}
        .table-wrap{overflow-x:auto;-webkit-overflow-scrolling:touch}
        .premium-table{width:100%;border-collapse:collapse;min-width:900px}.premium-table th{text-align:left;font-size:10px;color:var(--text-muted);font-weight:700;text-transform:uppercase;letter-spacing:.4px;padding:8px 10px;background:#F7F8FA;border-bottom:2px solid var(--border-light);white-space:nowrap}.premium-table td{padding:10px;font-size:12.5px;color:var(--text-body);border-bottom:1px solid var(--border-light);vertical-align:middle;background:#fff}.premium-table tr:last-child td{border-bottom:none}.premium-table tr:hover td{background:#FAFBFC}
        .pill{padding:2px 9px;border-radius:20px;font-size:10.5px;font-weight:600;display:inline-flex;align-items:center;gap:4px;white-space:nowrap}.pill-green{background:var(--success-bg);color:#006644}.pill-blue{background:var(--info-bg);color:#0747A6}.pill-red{background:var(--danger-bg);color:#BF2600}.pill-gray{background:#F7F8FA;color:#475569}.pill-purple{background:#F3F0FF;color:#5243AA}.pill-orange{background:var(--warning-bg);color:#92400E}.pill-pink{background:#FCE7F3;color:#9D174D}
        .custom-check{width:16px;height:16px;accent-color:var(--blue-600);cursor:pointer}
        .act-btns{display:flex;gap:4px;align-items:center}.act-btn{height:30px;border-radius:var(--radius-sm);display:flex;align-items:center;justify-content:center;font-size:13px;transition:all var(--transition);border:1px solid var(--border-light);background:var(--card-bg);color:var(--text-muted);cursor:pointer;padding:0 10px;gap:5px;font-weight:600;white-space:nowrap}.act-btn:hover{transform:scale(1.04)}.act-btn.print:hover{background:#E3FCEF;color:#006644;border-color:#A7F3D0}.act-btn.pdf:hover{background:#FFF7E6;color:#92400E;border-color:#FDE68A}.act-btn.eye:hover{background:#DEEBFF;color:#0747A6;border-color:#B3D4FF}
        .mobile-cards{display:none;flex-direction:column;gap:12px;padding:16px}.m-card{background:var(--card-bg);border-radius:var(--radius-md);border:1px solid var(--border-light);overflow:hidden;box-shadow:var(--shadow-sm)}.m-card-top{padding:14px;display:flex;gap:12px;align-items:flex-start}.m-card-icon{width:44px;height:44px;border-radius:10px;background:#E3FCEF;display:flex;align-items:center;justify-content:center;font-size:20px;color:var(--success);flex-shrink:0}.m-card-info{flex:1;min-width:0}.m-card-name{font-size:14px;font-weight:700;color:var(--text-dark);line-height:1.3;margin-bottom:2px}.m-card-meta{font-size:11px;color:var(--text-muted);font-weight:500}.m-card-pills{padding:0 14px 8px;display:flex;gap:6px;flex-wrap:wrap}.m-card-actions{display:flex;border-top:1px solid var(--border-light)}.m-card-actions button{flex:1;display:flex;align-items:center;justify-content:center;gap:5px;padding:10px 0;font-size:11px;font-weight:600;color:var(--text-muted);transition:all .12s;border:none;background:none;cursor:pointer}.m-card-actions button:active{background:#F9FAFB}
        .modal-overlay{display:none;position:fixed;inset:0;background:rgba(6,16,31,.6);backdrop-filter:blur(4px);z-index:500;align-items:center;justify-content:center;padding:20px}.modal-overlay.show{display:flex}
        .modal-box{background:var(--card-bg);border-radius:var(--radius-lg);max-width:960px;width:100%;max-height:90vh;overflow:hidden;box-shadow:0 20px 60px rgba(0,0,0,.25);animation:modalIn .25s ease;display:flex;flex-direction:column}@keyframes modalIn{from{opacity:0;transform:scale(.95) translateY(10px)}to{opacity:1;transform:scale(1) translateY(0)}}
        .modal-header{padding:16px 20px;display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid var(--border-light);position:sticky;top:0;background:var(--card-bg);z-index:1;flex-shrink:0}.modal-header h3{font-size:15px;font-weight:700;color:var(--text-dark);display:flex;align-items:center;gap:8px}.modal-header h3 i{font-size:18px;color:var(--success)}
        .modal-close-btn{width:32px;height:32px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:18px;color:var(--text-muted);background:#F7F8FA;border:1px solid var(--border-light);transition:all var(--transition)}.modal-close-btn:hover{background:#FFEBE6;color:var(--danger);border-color:#FFCDD2}
        .modal-body{padding:0;background:#E5E7EB;overflow:auto;flex:1;position:relative}.modal-footer{padding:14px 20px;display:flex;justify-content:flex-end;gap:10px;border-top:1px solid var(--border-light);position:sticky;bottom:0;background:var(--card-bg);flex-shrink:0}
        .empty-state{text-align:center;padding:50px 20px}.empty-state i{font-size:56px;color:var(--border);margin-bottom:14px;display:block}.empty-state h4{font-size:16px;font-weight:700;color:var(--text-dark);margin-bottom:4px}.empty-state p{font-size:13px;color:var(--text-muted)}
        .app-footer{height:var(--footer-h);background:#F7F8FA;border-top:1px solid var(--border-light);display:flex;align-items:center;justify-content:space-between;padding:0 20px;font-size:10px;color:var(--text-light);flex-shrink:0}
        .surat-container{width:210mm;min-height:297mm;margin:0 auto;background:#fff;padding:14mm 20mm;font-family:'Times New Roman',serif;color:#000;position:relative;overflow:hidden;box-sizing:border-box}.surat-kop{text-align:center;border-bottom:3px double #000;padding-bottom:8px;margin-bottom:14px}.surat-kop h2{font-size:17pt;font-weight:bold;margin:0;letter-spacing:2px;text-transform:uppercase}.surat-kop h3{font-size:11pt;font-weight:normal;margin:2px 0;text-transform:uppercase}.surat-kop .kop-alamat{font-size:8.5pt;color:#444;margin-top:2px}.img-kop-surat{width:100%;height:auto;display:block;margin-bottom:4px}.surat-title{text-align:center;margin-bottom:14px}.surat-title h3{font-size:12pt;font-weight:bold;text-decoration:underline;margin:0;text-transform:uppercase;letter-spacing:1px}.surat-title .surat-no{font-size:9.5pt;margin-top:5px}.surat-buka{font-size:10.5pt;text-align:justify;margin-bottom:8px;line-height:1.5;text-indent:40px}.surat-tabel{width:100%;border-collapse:collapse;margin-bottom:8px;font-size:10.5pt}.surat-tabel th,.surat-tabel td{padding:3px 8px;vertical-align:top}.surat-tabel th{width:38%;font-weight:normal}.surat-tabel td{font-weight:bold}.surat-tabel tr{border-bottom:1px dotted #ccc}.surat-isi{font-size:10.5pt;text-align:justify;margin-bottom:6px;line-height:1.5;text-indent:40px}.surat-tutup{font-size:10.5pt;text-align:justify;margin-bottom:8px;line-height:1.5;text-indent:40px}.surat-catatan{font-size:9pt;text-align:justify;margin-bottom:10px;line-height:1.4;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:4px;padding:7px 10px;-webkit-print-color-adjust:exact;print-color-adjust:exact}.surat-catatan strong{color:#166534}.surat-ttd{display:flex;justify-content:flex-end;margin-top:6px}.surat-ttd-box{text-align:center;width:230px;position:relative}.surat-ttd-box .ttd-kota{font-size:10.5pt}.surat-ttd-box .ttd-jabatan{font-size:10.5pt;margin-top:3px;position:relative;z-index:1}.surat-ttd-box .ttd-space{height:70px;position:relative}.surat-ttd-box .ttd-nama{font-size:10.5pt;font-weight:bold;text-decoration:underline;position:relative;z-index:1}.surat-ttd-box .ttd-nip{font-size:9.5pt;position:relative;z-index:1}.surat-watermark{position:absolute;top:50%;left:50%;transform:translate(-50%,-50%) rotate(-30deg);font-size:60pt;font-weight:bold;color:rgba(16,185,129,.04);pointer-events:none;white-space:nowrap;z-index:0;text-transform:uppercase}.page-break{page-break-before:always}.cap-ttd-img{position:absolute;width:140px;height:auto;top:50%;left:45%;transform:translate(-50%,-50%) rotate(-12deg);opacity:.8;pointer-events:none;z-index:0}
        @media(max-width:768px){:root{--topbar-h:52px;--footer-h:32px}.sidebar{position:fixed;left:0;top:0;transform:translateX(-100%);box-shadow:var(--shadow-lg);width:286px}.sidebar.open{transform:translateX(0)}.btn-toggle{display:flex}.infobar{display:none}.dashboard-content{padding:14px;padding-bottom:80px}.user-chip-info{display:none}.table-wrap{display:none}.mobile-cards{display:flex!important}.stats-grid{grid-template-columns:repeat(2,1fr);gap:10px}.filter-bar{flex-direction:column}.search-box{max-width:100%}.filter-select{max-width:100%}.modal-box{max-width:100%;margin:10px;max-height:95vh}.header-actions .btn-outline span{display:none}}
        @media(max-width:480px){.dashboard-content{padding:10px;padding-bottom:72px}.app-footer{flex-direction:column;height:auto;padding:6px 12px;gap:2px;align-items:center}}
    </style>
</head>
<body>
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

    <aside class="sidebar" id="sidebar" role="navigation" aria-label="Menu utama">
        <div class="sidebar-header"><div class="sidebar-brand"><?php if(!empty($logoPath)): ?><img src="<?= $logoPath ?>" alt="Logo" class="sidebar-logo-img"><?php else: ?><div class="logo-icon">ES</div><?php endif; ?><div class="logo-text"><h1>E-SPMB</h1><span class="logo-sub">Sistem PPDB Online <span class="logo-version">v2.0</span></span></div></div></div>
        <nav class="sidebar-menu">
            <div class="menu-section"><div class="menu-item"><a href="beranda" class="menu-link"><i class="ph ph-squares-four menu-icon"></i><span class="menu-text">Dashboard</span></a></div></div>
            <?php if (in_array($levelUser, ['admin'])): ?>
            <div class="menu-section"><div class="menu-section-label">Master Data</div>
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
            <div class="menu-item"><a href="user" class="menu-link"><i class="ph ph-users-three menu-icon"></i><span class="menu-text">Kelola User</span></a></div></div>
            <?php endif; ?>
            <?php if (in_array($levelUser, ['admin','panitia','kepsek'])): ?>
            <div class="menu-section"><div class="menu-section-label">Data Peserta</div>
            <div class="menu-item"><a href="data_siswa" class="menu-link"><i class="ph ph-student menu-icon"></i><span class="menu-text">Data Peserta</span></a></div>
            <?php if (in_array($levelUser, ['admin','panitia'])): ?><div class="menu-item"><a href="formulir.php" class="menu-link"><i class="ph ph-pencil-simple menu-icon"></i><span class="menu-text">Input Formulir</span></a></div><?php endif; ?>
            <div class="menu-item"><a href="verifikasi_data" class="menu-link"><i class="ph ph-check-circle menu-icon"></i><span class="menu-text">Verifikasi Data</span></a></div>
            <div class="menu-item"><a href="bukti_lulus" class="menu-link active"><i class="ph ph-certificate menu-icon"></i><span class="menu-text">Bukti Lulus</span></a></div>
            <?php if (in_array($levelUser, ['admin','panitia'])): ?>
            <div class="menu-item"><a href="bukti_tidak_lulus" class="menu-link"><i class="ph ph-x-circle menu-icon"></i><span class="menu-text">Surat Tolak</span></a></div>
            <div class="menu-item"><a href="tanda_terima" class="menu-link"><i class="ph ph-receipt menu-icon"></i><span class="menu-text">Tanda Terima</span></a></div>
           
            <?php endif; ?></div>
            <?php endif; ?>
        </nav>
        <div class="sidebar-footer"><div class="sf-avatar"><?= getUserInitials($namaUser) ?></div><div class="sf-info"><div class="sf-name"><?= htmlspecialchars($namaUser) ?></div><div class="sf-role"><?= $levelLabel ?></div></div><a href="logout.php" class="sf-logout" aria-label="Keluar" onclick="return confirm('Anda yakin ingin keluar?')"><i class="ph ph-sign-out"></i></a></div>
    </aside>

    <div class="main-wrapper">
        <div class="infobar">
            <div class="infobar-item"><i class="ph ph-graduation-cap"></i><span><?= htmlspecialchars($namaSekolah) ?></span></div><div class="infobar-divider"></div>
            <div class="infobar-item"><i class="ph ph-identification-card"></i><span>NPSN: <strong><?= htmlspecialchars($npsnSekolah) ?></strong></span></div><div class="infobar-divider"></div>
            <div class="infobar-item"><i class="ph ph-shield-check"></i><span>Akreditasi <strong><?= htmlspecialchars($akreditasiSekolah) ?></strong></span></div>
            <div class="infobar-sync"><i class="ph-fill ph-check-circle"></i> Sistem Aktif</div>
        </div>
        <header class="topbar">
            <div class="topbar-left"><button class="btn-toggle" onclick="toggleSidebar()" aria-label="Menu"><i class="ph ph-list"></i></button><div class="breadcrumb"><i class="ph ph-house"></i> E-SPMB <i class="ph ph-caret-right"></i> Pengumuman <i class="ph ph-caret-right"></i> <b>Bukti Lulus</b></div></div>
            <div class="topbar-right"><button class="topbar-btn" onclick="window.location.reload()"><i class="ph ph-arrows-clockwise"></i></button><button class="topbar-btn" onclick="toggleFullscreen()"><i class="ph ph-arrows-out"></i></button><div class="topbar-sep"></div><div class="user-chip"><div class="user-chip-avatar"><?= getUserInitials($namaUser) ?></div><div class="user-chip-info"><div class="user-chip-name"><?= htmlspecialchars($namaUser) ?></div><div class="user-chip-role"><?= $levelLabel ?></div></div></div></div>
        </header>

        <section class="dashboard-content">
            <div class="page-header">
                <div><h2>Cetak Bukti Lulus</h2><p>Pengumuman &mdash; <span>Cetak surat bukti kelulusan peserta didik</span></p></div>
                <div class="header-actions"><button class="btn-outline" onclick="window.location.href=window.location.pathname"><i class="ph ph-arrows-clockwise"></i> <span>Segarkan</span></button></div>
            </div>

            <div class="stats-grid">
                <div class="stat-card"><div class="stat-icon" style="background:linear-gradient(135deg,#10b981,#059669);"><i class="ph ph-trophy"></i></div><div><div class="stat-label">Lulus Seleksi</div><div class="stat-value"><?= $totalLulus ?></div></div></div>
                <div class="stat-card"><div class="stat-icon" style="background:linear-gradient(135deg,#f59e0b,#d97706);"><i class="ph ph-clock"></i></div><div><div class="stat-label">Belum Verif</div><div class="stat-value"><?= $totalBelum ?></div></div></div>
                <div class="stat-card"><div class="stat-icon" style="background:linear-gradient(135deg,#ef4444,#dc2626);"><i class="ph ph-x-circle"></i></div><div><div class="stat-label">Ditolak</div><div class="stat-value"><?= $totalDitolak ?></div></div></div>
                <div class="stat-card"><div class="stat-icon" style="background:linear-gradient(135deg,#8b5cf6,#7c3aed);"><i class="ph ph-calendar-check"></i></div><div><div class="stat-label">Tahun Pelajaran</div><div class="stat-value" style="font-size:1rem"><?= htmlspecialchars($tahunAjaran) ?></div></div></div>
            </div>

            <div class="card">
                <div class="card-header ch-green" style="background:linear-gradient(135deg,#2E7D32,#43A047);color:#FFF;">
                    <h3><i class="ph ph-certificate" style="color:#FFD54F"></i> Peserta Dinyatakan Lulus <span class="pill" style="background:rgba(255,255,255,.2);color:#fff;font-size:11px;margin-left:6px"><?= $totalLulus ?> Orang</span></h3>
                    <div style="display:flex;gap:8px;">
                        <?php if (in_array($levelUser, ['admin','panitia'])): ?>
                        <button class="btn-outline" style="background:rgba(255,255,255,.15);color:#fff;border-color:rgba(255,255,255,.3);" onclick="cetakMassal()"><i class="ph ph-printer"></i> <span>Cetak Massal</span></button>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="filter-bar">
                    <div class="search-box"><i class="ph ph-magnifying-glass"></i><input type="text" id="searchLulus" placeholder="Cari nama, NISN..." onkeyup="filterTable()"></div>
                    <select class="filter-select" id="filterGelombang" onchange="filterTable()"><option value="">Semua Gelombang</option><?php foreach($dropGelombangArr as $g): ?><option value="<?= htmlspecialchars($g['nama_gelombang']) ?>"><?= htmlspecialchars($g['nama_gelombang']) ?></option><?php endforeach; ?></select>
                    <select class="filter-select" id="filterJurusan" onchange="filterTable()"><option value="">Semua Jurusan</option><?php foreach($dropJurusanArr as $j): ?><option value="<?= htmlspecialchars($j['nama_jurusan']) ?>"><?= htmlspecialchars($j['nama_jurusan']) ?></option><?php endforeach; ?></select>
                    <span class="count-label" id="countLulus"></span>
                </div>

                <?php if (in_array($levelUser, ['admin','panitia'])): ?>
                <div class="bulk-bar" id="bulkBar">
                    <span class="bulk-count"><i class="ph ph-checks"></i> Dipilih: <span id="selectedCount">0</span></span>
                    <button type="button" class="btn-success" style="padding:6px 14px;font-size:12px;" onclick="cetakMassalSelected()"><i class="ph ph-printer"></i> Cetak</button>
                    <button type="button" style="padding:6px 14px;font-size:12px;background:rgba(255,255,255,.15);color:#fff;border:1px solid rgba(255,255,255,.3);border-radius:var(--radius-sm);font-weight:600;" onclick="batalBulk()"><i class="ph ph-x"></i> Batal</button>
                </div>
                <?php endif; ?>

                <div class="table-wrap">
                    <?php if($totalLulus > 0): ?>
                    <table class="premium-table" id="tableLulus">
                        <thead><tr>
                            <?php if (in_array($levelUser, ['admin','panitia'])): ?><th style="width:40px"><input type="checkbox" class="custom-check" id="checkAll" onchange="toggleCheckAll()"></th><?php endif; ?>
                            <th style="width:40px">No</th><th>Nama Lengkap</th><th>NISN</th><th>L/P</th><th>Asal Sekolah</th><th>Gelombang</th><th>Jurusan</th><th style="width:200px">Aksi</th>
                        </tr></thead>
                        <tbody>
                        <?php $no=1; while($r=$dataLulus->fetch_assoc()): ?>
                        <tr data-search="<?= strtolower(htmlspecialchars($r['nama_lengkap'].' '.$r['nisn'].' '.$r['asal_sekolah_nama'])) ?>" data-gelombang="<?= htmlspecialchars($r['nama_gelombang']??'') ?>" data-jurusan="<?= htmlspecialchars($r['nama_jurusan']??'') ?>">
                            <?php if (in_array($levelUser, ['admin','panitia'])): ?><td><input type="checkbox" class="custom-check check-item" value="<?= $r['id_siswa'] ?>" onchange="updateBulkBar()"></td><?php endif; ?>
                            <td style="text-align:center;font-weight:600;color:var(--text-muted)"><?= $no++ ?></td>
                            <td style="font-weight:600;color:var(--text-dark)"><?= htmlspecialchars($r['nama_lengkap']) ?></td>
                            <td><?= htmlspecialchars($r['nisn']) ?></td>
                            <td><span class="pill <?= $r['jenis_kelamin']=='Laki-laki'?'pill-blue':'pill-pink' ?>"><?= $r['jenis_kelamin']=='Laki-laki'?'L':'P' ?></span></td>
                            <td><?= htmlspecialchars($r['asal_sekolah_nama']?:'-') ?></td>
                            <td><?php if(!empty($r['nama_gelombang'])): ?><span class="pill pill-purple"><?= htmlspecialchars($r['nama_gelombang']) ?></span><?php else: ?>-<?php endif; ?></td>
                            <td><?php if(!empty($r['nama_jurusan'])): ?><span class="pill pill-orange"><?= htmlspecialchars($r['nama_jurusan']) ?></span><?php else: ?>-<?php endif; ?></td>
                            <td><div class="act-btns">
                                <button class="act-btn eye" onclick="previewSurat(<?= $r['id_siswa'] ?>)" title="Preview"><i class="ph ph-eye"></i></button>
                                <?php if (in_array($levelUser, ['admin','panitia'])): ?>
                                <button class="act-btn pdf" onclick="downloadSinglePDF(<?= $r['id_siswa'] ?>)" title="Download PDF"><i class="ph ph-file-pdf"></i> PDF</button>
                                <button class="act-btn print" onclick="cetakBukti(<?= $r['id_siswa'] ?>)" title="Cetak"><i class="ph ph-printer"></i></button>
                                <?php endif; ?>
                            </div></td>
                        </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <div class="empty-state"><i class="ph ph-emoji-sad"></i><h4>Belum Ada Siswa yang Lulus</h4><p>Lakukan verifikasi data peserta terlebih dahulu.</p></div>
                    <?php endif; ?>
                </div>

                <div class="mobile-cards" id="mobileCards">
                    <?php if($totalLulus > 0): $dataLulus->data_seek(0); while($r=$dataLulus->fetch_assoc()): ?>
                    <div class="m-card" data-search="<?= strtolower(htmlspecialchars($r['nama_lengkap'].' '.$r['nisn'])) ?>" data-gelombang="<?= htmlspecialchars($r['nama_gelombang']??'') ?>" data-jurusan="<?= htmlspecialchars($r['nama_jurusan']??'') ?>">
                        <div class="m-card-top"><div class="m-card-icon"><i class="ph ph-trophy"></i></div><div class="m-card-info"><div class="m-card-name"><?= htmlspecialchars($r['nama_lengkap']) ?></div><div class="m-card-meta">NISN: <?= htmlspecialchars($r['nisn']) ?></div></div></div>
                        <div class="m-card-pills">
                            <span class="pill pill-green">Lulus</span>
                            <span class="pill <?= $r['jenis_kelamin']=='Laki-laki'?'pill-blue':'pill-pink' ?>"><?= $r['jenis_kelamin']=='Laki-laki'?'L':'P' ?></span>
                            <?php if(!empty($r['nama_gelombang'])): ?><span class="pill pill-purple"><?= htmlspecialchars($r['nama_gelombang']) ?></span><?php endif; ?>
                            <?php if(!empty($r['nama_jurusan'])): ?><span class="pill pill-orange"><?= htmlspecialchars($r['nama_jurusan']) ?></span><?php endif; ?>
                        </div>
                        <div class="m-card-actions">
                            <button onclick="previewSurat(<?= $r['id_siswa'] ?>)" style="color:var(--blue-700)"><i class="ph ph-eye"></i> Preview</button>
                            <?php if (in_array($levelUser, ['admin','panitia'])): ?>
                            <button onclick="downloadSinglePDF(<?= $r['id_siswa'] ?>)" style="color:var(--warning)"><i class="ph ph-file-pdf"></i> PDF</button>
                            <button onclick="cetakBukti(<?= $r['id_siswa'] ?>)" style="color:var(--success)"><i class="ph ph-printer"></i> Cetak</button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endwhile; else: ?>
                    <div class="empty-state"><i class="ph ph-emoji-sad"></i><h4>Belum Ada Siswa yang Lulus</h4><p>Lakukan verifikasi data peserta terlebih dahulu.</p></div>
                    <?php endif; ?>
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
<div class="modal-overlay" id="modalSurat">
    <div class="modal-box">
        <div class="modal-header" style="background:linear-gradient(135deg,#2E7D32,#43A047);color:#FFF;">
            <h3 style="color:#FFF"><i class="ph ph-certificate" style="color:#FFD54F"></i> Preview Bukti Kelulusan</h3>
            <button type="button" class="modal-close-btn" style="background:rgba(255,255,255,.15);color:#fff;border-color:rgba(255,255,255,.2)" onclick="closeModal('modalSurat')"><i class="ph ph-x"></i></button>
        </div>
        <div class="modal-body" id="surat-render-area"></div>
        <div class="modal-footer">
            <button type="button" class="btn-outline" onclick="closeModal('modalSurat')">Tutup</button>
            <?php if (in_array($levelUser, ['admin','panitia'])): ?>
            <button type="button" class="btn-warning" onclick="downloadCurrentPDF()"><i class="ph ph-file-pdf"></i> Download PDF</button>
            <button type="button" class="btn-success" id="btnPrint"><i class="ph ph-printer"></i> Cetak</button>
            <?php endif; ?>
        </div>
    </div>
</div>

<div id="pdf-render-area" style="position:absolute;left:-9999px;top:0;"></div>

<script>
var currentSiswaId=null,currentSiswaName='';
var bolehCetak=<?= in_array($levelUser,['admin','panitia'])?'true':'false' ?>;

var printStyles='@page{size:A4;margin:0}*{margin:0;padding:0;box-sizing:border-box}body{margin:0;padding:0;background:#fff}.surat-container{width:210mm;height:297mm;margin:0 auto;background:#fff;padding:14mm 20mm;font-family:"Times New Roman",serif;color:#000;position:relative;overflow:hidden;box-sizing:border-box}.surat-kop{text-align:center;border-bottom:3px double #000;padding-bottom:8px;margin-bottom:14px}.surat-kop h2{font-size:17pt;font-weight:bold;margin:0;letter-spacing:2px;text-transform:uppercase}.surat-kop h3{font-size:11pt;font-weight:normal;margin:2px 0;text-transform:uppercase}.surat-kop .kop-alamat{font-size:8.5pt;color:#444;margin-top:2px}.img-kop-surat{width:100%;height:auto;display:block;margin-bottom:4px}.surat-title{text-align:center;margin-bottom:14px}.surat-title h3{font-size:12pt;font-weight:bold;text-decoration:underline;margin:0;text-transform:uppercase;letter-spacing:1px}.surat-title .surat-no{font-size:9.5pt;margin-top:5px}.surat-buka{font-size:10.5pt;text-align:justify;margin-bottom:8px;line-height:1.5;text-indent:40px}.surat-tabel{width:100%;border-collapse:collapse;margin-bottom:8px;font-size:10.5pt}.surat-tabel th,.surat-tabel td{padding:3px 8px;vertical-align:top}.surat-tabel th{width:38%;font-weight:normal}.surat-tabel td{font-weight:bold}.surat-tabel tr{border-bottom:1px dotted #ccc}.surat-isi{font-size:10.5pt;text-align:justify;margin-bottom:6px;line-height:1.5;text-indent:40px}.surat-tutup{font-size:10.5pt;text-align:justify;margin-bottom:8px;line-height:1.5;text-indent:40px}.surat-catatan{font-size:9pt;text-align:justify;margin-bottom:10px;line-height:1.4;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:4px;padding:7px 10px;-webkit-print-color-adjust:exact;print-color-adjust:exact}.surat-catatan strong{color:#166534}.surat-ttd{display:flex;justify-content:flex-end;margin-top:6px}.surat-ttd-box{text-align:center;width:230px;position:relative}.surat-ttd-box .ttd-kota{font-size:10.5pt}.surat-ttd-box .ttd-jabatan{font-size:10.5pt;margin-top:3px;position:relative;z-index:1}.surat-ttd-box .ttd-space{height:70px;position:relative}.surat-ttd-box .ttd-nama{font-size:10.5pt;font-weight:bold;text-decoration:underline;position:relative;z-index:1}.surat-ttd-box .ttd-nip{font-size:9.5pt;position:relative;z-index:1}.surat-watermark{position:absolute;top:50%;left:50%;transform:translate(-50%,-50%) rotate(-30deg);font-size:60pt;font-weight:bold;color:rgba(16,185,129,.04);pointer-events:none;white-space:nowrap;z-index:0;text-transform:uppercase}.page-break{page-break-before:always}.cap-ttd-img{position:absolute;width:140px;height:auto;top:50%;left:45%;transform:translate(-50%,-50%) rotate(-12deg);opacity:.8;pointer-events:none;z-index:0}';

function toggleSidebar(){document.getElementById('sidebar').classList.toggle('open');document.getElementById('sidebarOverlay').classList.toggle('show')}
function toggleFullscreen(){if(!document.fullscreenElement)document.documentElement.requestFullscreen().catch(function(){});else document.exitFullscreen()}
function openModal(id){document.getElementById(id).classList.add('show');document.body.style.overflow='hidden'}
function closeModal(id){document.getElementById(id).classList.remove('show');document.body.style.overflow=''}
document.querySelectorAll('.modal-overlay').forEach(function(ov){ov.addEventListener('click',function(e){if(e.target===ov){ov.classList.remove('show');document.body.style.overflow=''}})});

function filterTable(){
    var search=document.getElementById('searchLulus').value.toLowerCase(),
        gelombang=document.getElementById('filterGelombang').value,
        jurusan=document.getElementById('filterJurusan').value,
        rows=document.querySelectorAll('#tableLulus tbody tr'),
        cards=document.querySelectorAll('#mobileCards .m-card');
    var visible=0,total=0;
    rows.forEach(function(row){total++;var rS=row.getAttribute('data-search')||'',rG=row.getAttribute('data-gelombang')||'',rJ=row.getAttribute('data-jurusan')||'';var show=true;if(search&&rS.indexOf(search)===-1)show=false;if(gelombang&&rG!==gelombang)show=false;if(jurusan&&rJ!==jurusan)show=false;row.style.display=show?'':'none';if(show)visible++});
    var cVisible=0,cTotal=0;
    cards.forEach(function(card){cTotal++;var cS=card.getAttribute('data-search')||'',cG=card.getAttribute('data-gelombang')||'',cJ=card.getAttribute('data-jurusan')||'';var show=true;if(search&&cS.indexOf(search)===-1)show=false;if(gelombang&&cG!==gelombang)show=false;if(jurusan&&cJ!==jurusan)show=false;card.style.display=show?'':'none';if(show)cVisible++});
    var dT=total>0?total:cTotal,dV=total>0?visible:cVisible;
    document.getElementById('countLulus').textContent=dV+'/'+dT;
}
document.addEventListener('DOMContentLoaded',function(){filterTable()});

<?php if (in_array($levelUser, ['admin','panitia'])): ?>
function toggleCheckAll(){var checked=document.getElementById('checkAll').checked;document.querySelectorAll('.check-item').forEach(function(cb){var tr=cb.closest('tr'),mc=cb.closest('.m-card');if((tr&&tr.style.display!=='none')||(mc&&mc.style.display!=='none'))cb.checked=checked});updateBulkBar()}
function updateBulkBar(){var checked=document.querySelectorAll('.check-item:checked');document.getElementById('selectedCount').textContent=checked.length;document.getElementById('bulkBar').classList.toggle('show',checked.length>0)}
function batalBulk(){document.querySelectorAll('.check-item').forEach(function(cb){cb.checked=false});var ca=document.getElementById('checkAll');if(ca)ca.checked=false;document.getElementById('bulkBar').classList.remove('show')}
<?php endif; ?>

function renderSuratHTML(d){
    var s=d.siswa,p=d.pendidikan,o=d.ortu,ta=d.tahun_ajaran||'<?= htmlspecialchars($tahunAjaran) ?>';
    var tglLahir=s.tanggal_lahir&&s.tanggal_lahir!=='0000-00-00'?new Date(s.tanggal_lahir).toLocaleDateString('id-ID',{day:'numeric',month:'long',year:'numeric'}):'-';
    var ap=[];if(s.alamat)ap.push(s.alamat);if(s.desa&&s.desa!=='-')ap.push('Desa '+s.desa);if(s.kecamatan&&s.kecamatan!=='-')ap.push('Kec. '+s.kecamatan);if(s.kabupaten&&s.kabupaten!=='-')ap.push(s.kabupaten);if(s.provinsi&&s.provinsi!=='-')ap.push(s.provinsi);
    var alamatLengkap=ap.length>0?ap.join(', '):'-';
    var kotaTtd='<?= htmlspecialchars($kotaTtd) ?>';
    var namaOrtu=o?(o.nama_ayah||o.nama_ibu||'-'):'-';
    var namaJurusan=s.nama_jurusan||'-';
    var kopSuratImgUrl='<?= $kopSuratImg?htmlspecialchars($kopSuratImg):"" ?>';
    var kopHtml='';
    if(kopSuratImgUrl){kopHtml='<img src="'+kopSuratImgUrl+'" alt="Kop Surat" class="img-kop-surat">'}else{kopHtml='<h2><?= htmlspecialchars($namaSekolah) ?></h2><h3>NPSN: <?= htmlspecialchars($npsnSekolah) ?> | Akreditasi: <?= htmlspecialchars($akreditasiSekolah) ?></h3><div class="kop-alamat"><?= htmlspecialchars($alamatSekolah) ?></div>'}
    var capTtdImgUrl='<?= $capTtdImg?htmlspecialchars($capTtdImg):"" ?>';
    var capHtml='';
    if(capTtdImgUrl){capHtml='<img src="'+capTtdImgUrl+'" alt="Cap & TTD" class="cap-ttd-img" />'}
    return '<div class="surat-container" id="surat-cetak"><div class="surat-watermark">LULUS SELEKSI</div><div class="surat-kop">'+kopHtml+'</div><div class="surat-title"><h3>Surat Bukti Kelulusan</h3><div class="surat-no">Nomor: '+d.no_surat+'</div></div><div class="surat-buka">Yang bertanda tangan di bawah ini, Kepala <?= htmlspecialchars($namaSekolah) ?>, dengan ini menerangkan bahwa:</div><table class="surat-tabel"><tr><th>No. Pendaftaran</th><td>: '+d.no_daftar+'</td></tr><tr><th>Nama Lengkap</th><td>: '+s.nama_lengkap+'</td></tr><tr><th>NISN</th><td>: '+s.nisn+'</td></tr><tr><th>Tempat, Tanggal Lahir</th><td>: '+(s.tempat_lahir||'-')+', '+tglLahir+'</td></tr><tr><th>Jenis Kelamin</th><td>: '+(s.jenis_kelamin||'-')+'</td></tr><tr><th>Asal Sekolah</th><td>: '+(p?(p.nama_sekolah||p.asal_sekolah||'-'):'-')+'</td></tr><tr><th>Gelombang Pendaftaran</th><td>: '+(s.nama_gelombang||'-')+'</td></tr><tr><th>Minat Jurusan</th><td>: '+namaJurusan+'</td></tr><tr><th>Alamat Calon Peserta Didik</th><td>: '+alamatLengkap+'</td></tr><tr><th>Nama Orang Tua/Wali</th><td>: '+namaOrtu+'</td></tr></table><div class="surat-isi">Berdasarkan hasil seleksi Penerimaan Peserta Didik Baru (PPDB) Tahun Pelajaran '+ta+', peserta tersebut di atas <strong>dinyatakan LULUS</strong> dan berhak untuk melaksanakan <strong>DAFTAR ULANG</strong> sesuai dengan jadwal yang telah ditentukan oleh panitia.</div><div class="surat-tutup"><p style="margin:0">Demikian surat bukti ini diterbitkan untuk dapat dipergunakan sebagaimana mestinya.</p></div><div class="surat-catatan"><strong>Catatan:</strong> Surat bukti ini diterbitkan secara resmi oleh sistem E-SPMB <?= htmlspecialchars($namaSekolah) ?> dan merupakan dokumen sah yang dapat digunakan sebagai syarat administrasi daftar ulang. Jika ditemukan pemalsuan data, maka kelulusan dapat dibatalkan.</div><div class="surat-ttd"><div class="surat-ttd-box"><div class="ttd-kota">'+kotaTtd+', '+d.tgl_surat+'</div><div class="ttd-jabatan">Kepala Sekolah,</div><div class="ttd-space">'+capHtml+'</div><div class="ttd-nama"><?= htmlspecialchars($kepsekNama) ?></div><div class="ttd-nip">NIP. <?= htmlspecialchars($kepsekNip) ?></div></div></div></div>';
}

function previewSurat(id){
    Swal.fire({title:'Memuat Data...',allowOutsideClick:false,didOpen:function(){Swal.showLoading()}});
    fetch('bukti_lulus.php?cetak_id='+id).then(function(r){return r.json()}).then(function(data){
        Swal.close();if(data.error)return Swal.fire('Gagal',data.error,'error');
        currentSiswaId=id;currentSiswaName=data.siswa.nama_lengkap||'Siswa';
        document.getElementById('surat-render-area').innerHTML=renderSuratHTML(data);
        openModal('modalSurat');
    }).catch(function(){Swal.close();Swal.fire('Error','Gagal mengambil data.','error')});
}

<?php if (in_array($levelUser, ['admin','panitia'])): ?>
function cetakBukti(id){
    Swal.fire({title:'Cetak Bukti Lulus?',text:'Preview surat akan ditampilkan terlebih dahulu.',icon:'question',showCancelButton:true,confirmButtonColor:'#2E7D32',cancelButtonColor:'#64748b',confirmButtonText:'Lanjutkan',cancelButtonText:'Batal'}).then(function(r){if(r.isConfirmed)previewSurat(id)});
}

document.getElementById('btnPrint').addEventListener('click',function(){
    var el=document.getElementById('surat-cetak');if(!el)return;
    var w=window.open('','_blank','width=900,height=750');if(!w)return;
    w.document.write('<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Bukti Kelulusan</title><style>'+printStyles+'</style></head><body onload="setTimeout(function(){window.print();},600);">'+el.outerHTML+'</body></html>');
    w.document.close();
});

function generatePDF(htmlContent,filename){
    Swal.fire({title:'Membuat PDF...',html:'Harap tunggu...',allowOutsideClick:false,didOpen:function(){Swal.showLoading()}});
    var container=document.getElementById('pdf-render-area');container.innerHTML=htmlContent;var element=container.firstElementChild;
    var opt={margin:0,filename:filename,image:{type:'jpeg',quality:0.95},html2canvas:{scale:2,useCORS:true,letterRendering:true},jsPDF:{unit:'mm',format:'a4',orientation:'portrait'},pagebreak:{mode:['avoid-all','css','legacy']}};
    html2pdf().set(opt).from(element).save().then(function(){container.innerHTML='';Swal.fire({title:'Berhasil!',html:'File <strong>'+filename+'</strong> berhasil diunduh.',icon:'success',timer:2500,timerProgressBar:true,confirmButtonColor:'#2E7D32'})}).catch(function(){container.innerHTML='';Swal.fire('Error','Gagal membuat PDF.','error')});
}

function downloadSinglePDF(id){
    Swal.fire({title:'Memuat...',allowOutsideClick:false,didOpen:function(){Swal.showLoading()}});
    fetch('bukti_lulus.php?cetak_id='+id).then(function(r){return r.json()}).then(function(data){
        Swal.close();if(data.error)return Swal.fire('Gagal',data.error,'error');
        var nama=data.siswa.nama_lengkap||'Siswa';
        generatePDF(renderSuratHTML(data),'Surat_Bukti_Lulus_'+nama.replace(/\s+/g,'_')+'.pdf');
    }).catch(function(){Swal.close();Swal.fire('Error','Gagal.','error')});
}

function downloadCurrentPDF(){var el=document.getElementById('surat-cetak');if(!el)return;var nama=currentSiswaName||'Siswa';generatePDF(el.outerHTML,'Surat_Bukti_Lulus_'+nama.replace(/\s+/g,'_')+'.pdf')}

function cetakMassal(){
    Swal.fire({title:'Cetak Semua Surat?',html:'Semua <strong><?= $totalLulus ?></strong> surat bukti kelulusan akan dicetak sekaligus.',icon:'question',showCancelButton:true,confirmButtonColor:'#2E7D32',cancelButtonColor:'#64748b',confirmButtonText:'Ya, Cetak Semua',cancelButtonText:'Batal'}).then(function(r){if(r.isConfirmed){Swal.fire({title:'Memuat Surat...',allowOutsideClick:false,didOpen:function(){Swal.showLoading()}});var ids=[];document.querySelectorAll('.check-item').forEach(function(cb){ids.push(cb.value)});fetchAndPrintMassal(ids)}});
}

function cetakMassalSelected(){
    var checked=document.querySelectorAll('.check-item:checked');if(checked.length===0)return Swal.fire('Perhatian','Pilih siswa terlebih dahulu!','warning');var ids=[];checked.forEach(function(cb){ids.push(cb.value)});
    Swal.fire({title:'Cetak '+ids.length+' Surat?',html:'Bukti kelulusan untuk <strong>'+ids.length+' siswa</strong> akan dicetak.',icon:'question',showCancelButton:true,confirmButtonColor:'#2E7D32',confirmButtonText:'Ya, Cetak',cancelButtonText:'Batal'}).then(function(r){if(r.isConfirmed){Swal.fire({title:'Memuat Surat...',allowOutsideClick:false,didOpen:function(){Swal.showLoading()}});fetchAndPrintMassal(ids)}});
}

function fetchAndPrintMassal(ids){
    fetch('bukti_lulus.php?cetak_massal='+ids.join(',')).then(function(r){return r.json()}).then(function(dataList){
        Swal.close();if(!dataList||dataList.length===0)return Swal.fire('Gagal','Tidak ada data.','error');
        var allHTML='';dataList.forEach(function(d,i){if(i>0)allHTML+='<div class="page-break"></div>';allHTML+=renderSuratHTML(d)});
        var printWin=window.open('','_blank','width=900,height=750');if(!printWin)return Swal.fire('Diblokir','Pop-up diblokir.','warning');
        printWin.document.write('<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Cetak Bukti Kelulusan</title><style>'+printStyles+'</style></head><body onload="setTimeout(function(){window.print();},600);">'+allHTML+'</body></html>');
        printWin.document.close();batalBulk();
    }).catch(function(){Swal.close();Swal.fire('Error','Gagal.','error')});
}
<?php endif; ?>

document.addEventListener('keydown',function(e){if(e.key==='Escape'){document.querySelectorAll('.modal-overlay.show').forEach(function(m){m.classList.remove('show')});document.body.style.overflow='';document.getElementById('sidebar').classList.remove('open');document.getElementById('sidebarOverlay').classList.remove('show')}});

var urlParams=new URLSearchParams(window.location.search);
if(urlParams.has('akses')&&urlParams.get('akses')==='ditolak'){Swal.fire({icon:'error',title:'Akses Ditolak!',text:'Anda tidak memiliki hak akses.',confirmButtonColor:'#1565C0',confirmButtonText:'Mengerti'});window.history.replaceState({},document.title,window.location.pathname)}
</script>
</body>
</html>