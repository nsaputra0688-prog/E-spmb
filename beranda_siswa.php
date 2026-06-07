<?php
// ==========================================
// === PENGATURAN KEAMANAN SESSION & HEADER ===
// ==========================================
ini_set('session.use_strict_mode', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_httponly', 1);
// ini_set('session.cookie_secure', 1);

session_start();

header("X-Frame-Options: SAMEORIGIN");
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: strict-origin-when-cross-origin");
header("X-XSS-Protection: 1; mode=block");

// ==========================================
// === KONEKSI DATABASE REAL (e_spmb)     ===
// ==========================================
 $host     = "127.0.0.1";
 $user     = "root";
 $password = "";
 $database = "e_spmb";

 $koneksi = new mysqli($host, $user, $password, $database);

if ($koneksi->connect_error) {
    die("Koneksi database gagal: " . $koneksi->connect_error);
}
 $koneksi->set_charset("utf8mb4");

// ==========================================
// === CEK SESSION LOGIN SISWA            ===
// ==========================================
 $is_logged_in       = isset($_SESSION['id_akun']) && !empty($_SESSION['id_akun']);
 $id_akun_login      = $is_logged_in ? (int)$_SESSION['id_akun'] : 0;
 $nama_siswa_login   = $is_logged_in ? $_SESSION['nama_lengkap'] : '';
 $nisn_siswa_login   = $is_logged_in ? $_SESSION['nisn'] : '';

// ==========================================
// === AMBIL DATA AKUN DARI TABEL akun_calon_siswa ===
// ==========================================
 $akun_data = null;
if ($is_logged_in) {
    $stmtAkun = $koneksi->prepare("SELECT * FROM akun_calon_siswa WHERE id_akun = ?");
    $stmtAkun->bind_param("i", $id_akun_login);
    $stmtAkun->execute();
    $resAkun = $stmtAkun->get_result();
    if ($resAkun && $resAkun->num_rows > 0) {
        $akun_data = $resAkun->fetch_assoc();
    }
    $stmtAkun->close();

    // Kalau akun tidak ditemukan atau nonaktif, hancurkan session
    if (!$akun_data || $akun_data['status_akun'] !== 'Aktif') {
        session_unset();
        session_destroy();
        header("Location: login_siswa");
        exit;
    }
}

// ==========================================
// === CEK STATUS PENDAFTARAN SISWA       ===
// ==========================================
// Karena tabel data_siswa TIDAK PUNYA kolom status_formulir,
// kita tentukan kelengkapan dari field wajib yang terisi.
//
// Logika:
//   - Tidak ada record → "Belum Mengisi"
//   - Ada record, field wajib masih kosong → "Belum Lengkap"
//   - Ada record, field wajib terisi → "Lengkap"

 $status_verifikasi_db = 'Belum';
 $status_formulir_db   = 'Belum Mengisi'; // default: belum isi sama sekali

if ($is_logged_in && !empty($nisn_siswa_login)) {

    // ============================================================
    // FIX: Hanya SELECT kolom yang ADA di tabel data_siswa
    // Tidak ada kolom status_formulir, jadi kita ambil semua kolom
    // dan tentukan kelengkapan dari PHP
    // ============================================================
    $stmtCekSiswa = $koneksi->prepare("
        SELECT * 
        FROM data_siswa 
        WHERE nisn = ?
        ORDER BY id_siswa DESC 
        LIMIT 1
    ");
    $stmtCekSiswa->bind_param("s", $nisn_siswa_login);
    $stmtCekSiswa->execute();
    $cekDataSiswa = $stmtCekSiswa->get_result();

    if ($cekDataSiswa && $cekDataSiswa->num_rows > 0) {
        $dataSiswa = $cekDataSiswa->fetch_assoc();

        // Ambil status_verifikasi (kolom ini ADA di tabel)
        $status_verifikasi_db = $dataSiswa['status_verifikasi'] ?? 'Belum';

        // ============================================================
        // Tentukan kelengkapan formulir dari field wajib
        // Field yang dianggap wajib untuk menyatakan formulir "Lengkap":
        //   nama_lengkap, jenis_kelamin, tempat_lahir, tanggal_lahir,
        //   alamat, minat_jurusan
        // ============================================================
        $field_wajib = [
            'nama_lengkap',
            'jenis_kelamin',
            'tempat_lahir',
            'tanggal_lahir',
            'alamat',
            'minat_jurusan'
        ];

        $lengkap = true;
        foreach ($field_wajib as $field) {
            $val = $dataSiswa[$field] ?? null;
            // Jika kosong atau NULL, berarti belum lengkap
            if ($val === null || $val === '') {
                $lengkap = false;
                break;
            }
        }

        $status_formulir_db = $lengkap ? 'Lengkap' : 'Belum Lengkap';
    }
    $stmtCekSiswa->close();
}

// ==========================================
// 1. DATA PROFIL SEKOLAH
// ==========================================
 $sqlProfil = "SELECT * FROM profil_sekolah_web ORDER BY id_profil ASC LIMIT 1";
 $resProfil = $koneksi->query($sqlProfil);
 $profil = ($resProfil && $resProfil->num_rows > 0) ? $resProfil->fetch_assoc() : null;

 $nama_sekolah    = $profil['nama_sekolah'] ?? "SMK TEKNOLOGI HARAPAN BANGSA";
 $alamat_sekolah  = $profil['alamat'] ?? "Jl. Merdeka No. 45, Kompleks Edukasi Digital";
 $telepon_sekolah = $profil['telepon'] ?? "-";
 $email_sekolah   = $profil['email'] ?? "-";
 $nama_kepsek     = $profil['nama_kepsek'] ?? "Nama Kepala Sekolah";
 $sambutan_kepsek = $profil['sambutan_kepsek'] ?? "Selamat datang di platform pendaftaran siswa baru kami.";
 $tahun_ajaran    = $profil['tahun_ajaran'] ?? "2026/2027";

 $path_logo   = "uploads/logo_sekolah_web/";
 $path_kepsek = "uploads/foto_kepsek_web/";

 $logo_sekolah = (!empty($profil['logo_sekolah_web']) && file_exists($path_logo . basename($profil['logo_sekolah_web'])))
    ? $path_logo . basename($profil['logo_sekolah_web'])
    : "";
 $foto_kepsek  = (!empty($profil['foto_kepsek_web']) && file_exists($path_kepsek . basename($profil['foto_kepsek_web'])))
    ? $path_kepsek . basename($profil['foto_kepsek_web'])
    : "https://images.unsplash.com/photo-1560250097-0b93528c311a?auto=format&fit=crop&q=80&w=400&h=530";

// ==========================================
// 2. DATA JURUSAN & KUOTA
// ==========================================
 $jurusan_list  = [];
 $path_jurusan  = "uploads/logo_jurusan_web/";
 $sqlJurusan    = "SELECT * FROM data_jurusan_web ORDER BY nama_jurusan ASC";
 $resJurusan    = $koneksi->query($sqlJurusan);

 $sisa_kuota_list = [];

// ============================================================
// FIX: Hapus referensi ke s.status_formulir yang TIDAK ADA
// Ganti dengan: s.minat_jurusan IS NOT NULL
// Artinya: siswa yang sudah memilih jurusan = sudah mengisi formulir
// ============================================================
 $qKuota = "SELECT j.nama_jurusan, j.kuota, COUNT(s.id_siswa) as terisi
           FROM data_jurusan j
           LEFT JOIN data_siswa s ON j.id_jurusan = s.minat_jurusan AND s.minat_jurusan IS NOT NULL
           WHERE j.status = 'Aktif'
           GROUP BY j.id_jurusan";
 $rKuota = $koneksi->query($qKuota);
if ($rKuota) {
    while ($k = $rKuota->fetch_assoc()) {
        $sisa = max(0, (int)$k['kuota'] - (int)$k['terisi']);
        $sisa_kuota_list[$k['nama_jurusan']] = $sisa;
    }
}

if ($resJurusan && $resJurusan->num_rows > 0) {
    while ($row = $resJurusan->fetch_assoc()) {
        $jurusan_list[] = $row;
    }
} else {
    $jurusan_list = [
        ['nama_jurusan' => 'Rekayasa Perangkat Lunak', 'kuota' => 64, 'deskripsi' => 'Pengembangan perangkat lunak dan sistem komputasi modern.', 'logo_jurusan' => ''],
        ['nama_jurusan' => 'Teknik Komputer Jaringan',  'kuota' => 64, 'deskripsi' => 'Infrastruktur jaringan, server komputer, dan keamanan siber.', 'logo_jurusan' => '']
    ];
}

// ==========================================
// 3. DATA GELOMBANG
// ==========================================
 $gelombang_aktif = null;
 $sqlGel = "SELECT * FROM data_gelombang WHERE status='Aktif' ORDER BY id_gelombang DESC LIMIT 1";
 $resGel = $koneksi->query($sqlGel);
if ($resGel && $resGel->num_rows > 0) {
    $gelombang_aktif = $resGel->fetch_assoc();
}

// ==========================================
// 4. DATA GURU
// ==========================================
 $guru_list = [];
 $path_guru = "uploads/foto_guru_web/";
 $sqlGuru   = "SELECT * FROM data_guru_web ORDER BY id_guru_web DESC";
 $resGuru   = $koneksi->query($sqlGuru);
if ($resGuru && $resGuru->num_rows > 0) {
    while ($row = $resGuru->fetch_assoc()) { $guru_list[] = $row; }
} else {
    $guru_list = [
        ['nama_guru' => 'Budi Santoso, M.Kom.', 'mata_pelajaran' => 'Pemrograman Pemweb', 'foto_guru' => ''],
        ['nama_guru' => 'Siti Aminah, S.Pd.',    'mata_pelajaran' => 'UI/UX & Grafis',      'foto_guru' => '']
    ];
}

// ==========================================
// 5. DATA ALUR
// ==========================================
 $alur_list = [];
 $sqlAlur   = "SELECT * FROM alur_pendaftaran_web ORDER BY tahap ASC";
 $resAlur   = $koneksi->query($sqlAlur);
if ($resAlur && $resAlur->num_rows > 0) {
    while ($row = $resAlur->fetch_assoc()) { $alur_list[] = $row; }
} else {
    $alur_list = [
        ['tahap' => '1', 'judul_tahap' => 'Registrasi Akun',   'sub_judul' => 'Langkah Awal',     'deskripsi' => 'Buat akun siswa menggunakan NISN aktif.'],
        ['tahap' => '2', 'judul_tahap' => 'Isi Formulir',      'sub_judul' => 'Biodata Lengkap',  'deskripsi' => 'Lengkapi data rapor dan unggah berkas pendukung.']
    ];
}

// ==========================================
// 6. DATA PRESTASI
// ==========================================
 $prestasi_list  = [];
 $path_prestasi  = "uploads/foto_kegiatan_web/";
 $sqlPrestasi    = "SELECT * FROM data_prestasi_web ORDER BY id_prestasi DESC LIMIT 5";
 $resPrestasi    = $koneksi->query($sqlPrestasi);
if ($resPrestasi && $resPrestasi->num_rows > 0) {
    while ($row = $resPrestasi->fetch_assoc()) { $prestasi_list[] = $row; }
} else {
    $prestasi_list = [
        ['tingkat' => 'Nasional', 'nama_juara' => 'Juara 1', 'nama_lomba' => 'LKS Cyber Security',      'foto_kegiatan' => ''],
        ['tingkat' => 'Provinsi', 'nama_juara' => 'Juara 2', 'nama_lomba' => 'Web Design Competition',   'foto_kegiatan' => '']
    ];
}

// ==========================================
// 7. DATA MITRA
// ==========================================
 $mitra_list  = [];
 $path_mitra  = "uploads/logo_perusahaan_web/";
 $sqlMitra    = "SELECT * FROM data_mitra_web ORDER BY id_mitra DESC";
 $resMitra    = $koneksi->query($sqlMitra);
if ($resMitra && $resMitra->num_rows > 0) {
    while ($row = $resMitra->fetch_assoc()) { $mitra_list[] = $row; }
} else {
    $mitra_list = [
        ['nama_perusahaan' => 'PT Google Cloud Indonesia', 'logo_perusahaan' => ''],
        ['nama_perusahaan' => 'PT Telkom Indonesia',       'logo_perusahaan' => '']
    ];
}

 $slider_banner = [
    ['gambar' => 'https://images.unsplash.com/photo-1562774053-701939374585?auto=format&fit=crop&w=1200&q=80', 'tag' => 'PPDB TAHUN AJARAN ' . $tahun_ajaran, 'judul' => 'Selamat Datang di Portal Resmi PPDB', 'deskripsi' => 'Proses seleksi penerimaan murid baru digital terintegrasi, transparan, cepat dan akurat.'],
    ['gambar' => 'https://images.unsplash.com/photo-1524178232363-1fb2b075b655?auto=format&fit=crop&w=1200&q=80', 'tag' => 'FASILITAS UTAMA', 'judul' => 'Ruang Praktek Berstandar Kerja Industri', 'deskripsi' => 'Kami memastikan lingkungan belajar siswa didukung oleh sarana teknologi terkini.']
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Portal SPMB - <?= htmlspecialchars($nama_sekolah) ?></title>

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        traveloka: '#0284C7',
                        travelokaDark: '#0369A1',
                        travelokaOrange: '#F97316',
                        bgLight: '#F8FAFC'
                    }
                }
            }
        }
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.0.3/src/regular/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />

    <style>
        body { font-family: 'Inter', sans-serif; -webkit-tap-highlight-color: transparent; }
        .hide-scrollbar::-webkit-scrollbar { display: none; }
        .hide-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        .swiper-pagination-bullet-active { background: #F97316 !important; width: 24px !important; border-radius: 4px !important; }

        .profile-card {
            background: linear-gradient(135deg, #0284C7 0%, #0369A1 60%, #075985 100%);
            border-radius: 16px;
            padding: 24px;
            color: #fff;
            position: relative;
            overflow: hidden;
        }
        .profile-card::before {
            content: '';
            position: absolute;
            top: -40px; right: -40px;
            width: 140px; height: 140px;
            background: rgba(255,255,255,0.06);
            border-radius: 50%;
        }
        .profile-card::after {
            content: '';
            position: absolute;
            bottom: -30px; left: -20px;
            width: 100px; height: 100px;
            background: rgba(255,255,255,0.04);
            border-radius: 50%;
        }
        .profile-avatar {
            width: 52px; height: 52px;
            background: rgba(255,255,255,0.15);
            border: 2px solid rgba(255,255,255,0.3);
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            font-weight: 900;
            flex-shrink: 0;
        }
        .profile-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 10px;
            font-weight: 700;
            padding: 3px 10px;
            border-radius: 50px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .badge-aktif    { background: rgba(34,197,94,0.2);  color: #86efac; }
        .badge-menunggu { background: rgba(250,204,21,0.2); color: #fde047; }
        .badge-belum    { background: rgba(251,146,60,0.2); color: #fdba74; }
        .badge-lulus    { background: rgba(34,197,94,0.25); color: #bbf7d0; }
        .badge-ditolak  { background: rgba(239,68,68,0.2);  color: #fca5a5; }

        @keyframes softPulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
        }
        .pulse-status { animation: softPulse 2s ease-in-out infinite; }
    </style>
</head>
<body class="bg-bgLight text-[#334155] pb-24 md:pb-0">

    <!-- Top Info Bar -->
    <div class="hidden md:block bg-[#F1F5F9] border-b border-slate-200 text-xs py-2 text-slate-500">
        <div class="max-w-7xl mx-auto px-4 flex justify-between items-center">
            <div class="flex items-center gap-4">
                <span class="flex items-center gap-1"><i class="ph ph-device-mobile text-base text-traveloka"></i> Hubungi Kami: <?= htmlspecialchars($telepon_sekolah) ?></span>
                <span class="text-slate-300">|</span>
                <span class="flex items-center gap-1"><i class="ph ph-envelope text-base text-slate-400"></i> <?= htmlspecialchars($email_sekolah) ?></span>
            </div>
            <div class="flex items-center gap-4">
                <span>TA: <strong><?= htmlspecialchars($tahun_ajaran) ?></strong></span>
                <span><i class="ph ph-translate"></i> Indonesia (ID)</span>
            </div>
        </div>
    </div>

    <!-- Navbar Header -->
    <header class="bg-white sticky top-0 z-50 shadow-xs border-b border-slate-100 backdrop-blur-md bg-white/95">
        <div class="max-w-7xl mx-auto px-4 h-20 flex justify-between items-center">
            <a href="beranda_siswa" class="flex items-center gap-3">
                <?php if (!empty($logo_sekolah)): ?>
                    <img src="<?= htmlspecialchars($logo_sekolah) ?>" alt="Logo" class="h-11 w-auto object-contain">
                <?php else: ?>
                    <div class="h-10 w-10 bg-traveloka text-white font-extrabold flex items-center justify-center rounded-xl text-xs">SPMB</div>
                <?php endif; ?>
                <div>
                    <h1 class="text-lg font-black text-traveloka tracking-tight flex items-center gap-0.5">
                        HALAMAN UTAMA <span class="text-[9px] bg-travelokaOrange text-white font-bold px-1.5 py-0.5 rounded-md ml-1">SPMB</span>
                    </h1>
                    <p class="text-[9px] font-bold text-slate-400 uppercase tracking-wider max-w-[180px] md:max-w-xs truncate"><?= htmlspecialchars($nama_sekolah) ?></p>
                </div>
            </a>

            <nav class="hidden md:flex items-center gap-6 text-xs font-bold text-slate-600 uppercase tracking-wider">
                <a href="beranda_siswa" class="text-traveloka border-b-2 border-traveloka py-2 px-1">Beranda</a>
                <a href="#seksiProfil" class="hover:text-traveloka py-2 px-1 transition">Profil</a>
                <a href="#seksiJurusan" class="hover:text-traveloka py-2 px-1 transition">Kompetensi</a>
                <a href="#seksiAlur" class="hover:text-traveloka py-2 px-1 transition">Alur Seleksi</a>

                <div class="flex items-center gap-2 ml-4">
                    <?php if ($is_logged_in): ?>
                        <span class="text-slate-500 text-[11px] normal-case tracking-normal font-semibold">Halo, <?= htmlspecialchars($nama_siswa_login) ?></span>
                        <a href="status_siswa" class="px-4 py-2 bg-traveloka text-white rounded-lg text-xs hover:bg-travelokaDark shadow-xs transition">Dashboard</a>
                        <a href="logout_siswa" class="px-4 py-2 text-red-600 hover:bg-red-50 rounded-lg text-xs transition">Keluar</a>
                    <?php else: ?>
                        <a href="login_siswa" class="px-4 py-2 text-slate-700 hover:bg-slate-50 rounded-lg text-xs transition">Log In</a>
                        <a href="buat_akun" class="px-4 py-2 bg-traveloka text-white rounded-lg text-xs hover:bg-travelokaDark shadow-xs transition">Daftar Akun</a>
                    <?php endif; ?>
                </div>
            </nav>

            <button class="md:hidden p-2 text-2xl text-slate-700 focus:outline-none" onclick="toggleMobileMenu()">
                <i class="ph ph-list" id="menuIcon"></i>
            </button>
        </div>
    </header>

    <!-- Mobile Menu Sidebar -->
    <div id="mobileMenu" class="fixed inset-y-0 right-0 w-72 bg-white shadow-2xl z-50 transform translate-x-full transition-transform duration-300 ease-in-out md:hidden flex flex-col justify-between p-6">
        <div>
            <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                <span class="font-black text-xs text-traveloka uppercase tracking-wider">Menu Navigasi</span>
                <button class="text-2xl text-slate-400" onclick="toggleMobileMenu()"><i class="ph ph-x"></i></button>
            </div>

            <?php if ($is_logged_in): ?>
                <div class="mt-4 mb-4 p-3 bg-sky-50 rounded-xl border border-sky-100">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 bg-traveloka text-white rounded-lg flex items-center justify-center font-black text-sm">
                            <?= strtoupper(substr($nama_siswa_login, 0, 1)) ?>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-slate-800"><?= htmlspecialchars($nama_siswa_login) ?></p>
                            <p class="text-[10px] text-slate-500">NISN: <?= htmlspecialchars($nisn_siswa_login) ?></p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <nav class="flex flex-col gap-4 pt-2 text-sm font-semibold text-slate-600">
                <a href="beranda_siswa" class="flex items-center gap-3 py-2 px-3 rounded-lg text-traveloka bg-sky-50/50"><i class="ph ph-house"></i> Beranda</a>
                <a href="#seksiProfil" onclick="toggleMobileMenu()" class="flex items-center gap-3 py-2 px-3 rounded-lg hover:bg-slate-50"><i class="ph ph-user-focus"></i> Profil</a>
                <a href="#seksiJurusan" onclick="toggleMobileMenu()" class="flex items-center gap-3 py-2 px-3 rounded-lg hover:bg-slate-50"><i class="ph ph-graduation-cap"></i> Kompetensi</a>
                <a href="#seksiAlur" onclick="toggleMobileMenu()" class="flex items-center gap-3 py-2 px-3 rounded-lg hover:bg-slate-50"><i class="ph ph-info"></i> Alur Pendaftaran</a>
            </nav>
        </div>
        <div class="space-y-2 pt-6 border-t border-slate-100">
            <?php if ($is_logged_in): ?>
                <a href="status_siswa" class="block w-full py-2.5 text-center font-bold text-xs text-white bg-traveloka rounded-xl">Dashboard Siswa</a>
                <a href="logout_siswa" class="block w-full py-2.5 text-center font-bold text-xs text-red-600 border border-red-200 bg-red-50 rounded-xl">Keluar</a>
            <?php else: ?>
                <a href="login_siswa" class="block w-full py-2.5 text-center font-bold text-xs text-slate-700 border border-slate-200 rounded-xl">Log In</a>
                <a href="buat_akun" class="block w-full py-2.5 text-center font-bold text-xs text-white bg-traveloka rounded-xl">Daftar Akun</a>
            <?php endif; ?>
        </div>
    </div>
    <div id="menuOverlay" class="fixed inset-0 bg-black/20 z-40 hidden md:hidden" onclick="toggleMobileMenu()"></div>

    <!-- Hero Slider -->
    <section class="relative w-full bg-slate-950 overflow-hidden">
        <div class="swiper heroSwiper w-full">
            <div class="swiper-wrapper">
                <?php foreach ($slider_banner as $banner): ?>
                <div class="swiper-slide relative w-full min-h-[340px] md:min-h-[440px] flex items-center bg-slate-900">
                    <img src="<?= htmlspecialchars($banner['gambar']) ?>" alt="Banner" class="absolute inset-0 w-full h-full object-cover opacity-35 mix-blend-multiply">
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-900/60 to-transparent"></div>
                    <div class="relative z-10 max-w-4xl mx-auto text-center text-white px-6 py-12 space-y-4">
                        <span class="text-[9px] md:text-[10px] font-extrabold uppercase tracking-widest bg-travelokaOrange text-white px-3 py-1 rounded-full shadow-xs inline-block">
                            <?= htmlspecialchars($banner['tag']) ?>
                        </span>
                        <h2 class="text-xl md:text-4xl font-black tracking-tight leading-tight max-w-2xl mx-auto"><?= htmlspecialchars($banner['judul']) ?></h2>
                        <p class="text-xs md:text-sm text-slate-200 max-w-lg mx-auto font-medium opacity-90"><?= htmlspecialchars($banner['deskripsi']) ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="swiper-pagination !bottom-4"></div>
        </div>
    </section>

    <!-- ========================================== -->
    <!-- === KARTU PROFIL + STATUS SISWA LOGIN   === -->
    <!-- ========================================== -->
    <section class="max-w-5xl mx-auto px-4 mb-8 mt-8 relative z-20 space-y-4">

        <?php if ($is_logged_in): ?>

            <div class="profile-card shadow-lg">
                <div class="relative z-10 flex flex-col md:flex-row md:items-center gap-4">
                    <div class="profile-avatar">
                        <?= strtoupper(substr($nama_siswa_login, 0, 1)) ?>
                    </div>

                    <div class="flex-1 min-w-0">
                        <h3 class="text-lg font-black tracking-tight leading-tight truncate">
                            <?= htmlspecialchars($nama_siswa_login) ?>
                        </h3>
                        <div class="flex flex-wrap items-center gap-2 mt-1.5">
                            <span class="text-[10px] bg-white/10 px-2 py-0.5 rounded font-semibold flex items-center gap-1">
                                <i class="ph ph-identification-card text-xs"></i>
                                NISN: <?= htmlspecialchars($nisn_siswa_login) ?>
                            </span>
                            <span class="text-[10px] bg-white/10 px-2 py-0.5 rounded font-semibold flex items-center gap-1">
                                <i class="ph ph-calendar text-xs"></i>
                                Daftar: <?= date('d M Y', strtotime($akun_data['tanggal_daftar'])) ?>
                            </span>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 mt-3">
                            <span class="profile-badge badge-aktif">
                                <i class="ph-fill ph-check-circle text-xs"></i>
                                Akun Aktif
                            </span>

                            <?php if ($status_verifikasi_db == 'Lulus'): ?>
                                <span class="profile-badge badge-lulus">
                                    <i class="ph-fill ph-check-circle text-xs"></i>
                                    Lulus Seleksi
                                </span>
                            <?php elseif ($status_verifikasi_db == 'Ditolak'): ?>
                                <span class="profile-badge badge-ditolak">
                                    <i class="ph-fill ph-x-circle text-xs"></i>
                                    Belum Lolos
                                </span>
                            <?php elseif ($status_formulir_db == 'Lengkap'): ?>
                                <span class="profile-badge badge-menunggu pulse-status">
                                    <i class="ph-fill ph-hourglass text-xs"></i>
                                    Menunggu Verifikasi
                                </span>
                            <?php elseif ($status_formulir_db == 'Belum Lengkap'): ?>
                                <span class="profile-badge badge-belum">
                                    <i class="ph-fill ph-pencil-simple text-xs"></i>
                                    Formulir Belum Lengkap
                                </span>
                            <?php else: ?>
                                <span class="profile-badge badge-belum">
                                    <i class="ph-fill ph-pencil-simple text-xs"></i>
                                    Belum Isi Formulir
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="flex flex-col gap-2 flex-shrink-0 md:w-auto">
                        <?php if ($status_verifikasi_db == 'Lulus'): ?>
                            <a href="status_siswa" class="bg-white/20 hover:bg-white/30 text-white font-bold text-[11px] px-5 py-2.5 rounded-xl text-center transition flex items-center gap-2 justify-center">
                                <i class="ph ph-printer text-sm"></i> Cetak Bukti
                            </a>
                        <?php elseif ($status_formulir_db != 'Lengkap' && $status_verifikasi_db != 'Ditolak'): ?>
                            <a href="pendaftaran_online" class="bg-travelokaOrange hover:bg-orange-600 text-white font-bold text-[11px] px-5 py-2.5 rounded-xl text-center transition flex items-center gap-2 justify-center">
                                <i class="ph ph-pencil-simple text-sm"></i> Isi Formulir
                            </a>
                        <?php endif; ?>
                        <a href="status_siswa" class="bg-white/10 hover:bg-white/20 text-white font-semibold text-[10px] px-5 py-2 rounded-xl text-center transition flex items-center gap-2 justify-center">
                            <i class="ph ph-chart-bar text-sm"></i> Dashboard
                        </a>
                    </div>
                </div>
            </div>

            <!-- Pesan detail berdasarkan status -->
            <?php if ($status_verifikasi_db == 'Lulus'): ?>
                <div class="bg-green-50 border border-green-200 text-green-900 px-5 py-4 rounded-2xl flex flex-col md:flex-row items-center gap-4 shadow-sm">
                    <i class="ph ph-check-circle text-3xl text-green-600 flex-shrink-0"></i>
                    <div class="text-xs font-medium flex-1">
                        <strong class="text-sm block mb-1">Selamat! Anda Dinyatakan LULUS</strong>
                        Selamat bergabung di <b><?= htmlspecialchars($nama_sekolah) ?></b>. Silakan cetak bukti kelulusan Anda dan melakukan daftar ulang sesuai jadwal.
                    </div>
                </div>
            <?php elseif ($status_verifikasi_db == 'Ditolak'): ?>
                <div class="bg-red-50 border border-red-200 text-red-900 px-5 py-4 rounded-2xl flex flex-col md:flex-row items-center gap-4 shadow-sm">
                    <i class="ph ph-x-circle text-3xl text-red-600 flex-shrink-0"></i>
                    <div class="text-xs font-medium flex-1">
                        <strong class="text-sm block mb-1">Mohon Maaf, Anda Belum Lolos Seleksi</strong>
                        Silakan cek detail alasan di halaman Dashboard Siswa.
                    </div>
                    <a href="status_siswa" class="flex-shrink-0 bg-red-600 text-white font-bold text-[11px] px-6 py-2.5 rounded-lg hover:bg-red-700 transition w-full md:w-auto text-center">
                        Lihat Detail
                    </a>
                </div>
            <?php elseif ($status_formulir_db == 'Lengkap'): ?>
                <div class="bg-yellow-50 border border-yellow-200 text-yellow-900 px-5 py-4 rounded-2xl flex flex-col md:flex-row items-center gap-4 shadow-sm">
                    <i class="ph ph-hourglass text-3xl text-yellow-600 flex-shrink-0"></i>
                    <div class="text-xs font-medium flex-1">
                        <strong class="text-sm block mb-1">Pendaftaran Sedang Diverifikasi!</strong>
                        Terima kasih <b><?= htmlspecialchars($nama_siswa_login) ?></b>. Data Anda telah lengkap dan sedang ditinjau oleh Panitia PPDB. Harap menunggu.
                    </div>
                    <a href="status_siswa" class="flex-shrink-0 bg-yellow-600 text-white font-bold text-[11px] px-6 py-2.5 rounded-lg hover:bg-yellow-700 transition w-full md:w-auto text-center">
                        Cek Status
                    </a>
                </div>
            <?php elseif ($status_formulir_db == 'Belum Lengkap'): ?>
                <div class="bg-orange-50 border border-orange-200 text-orange-900 px-5 py-4 rounded-2xl flex flex-col md:flex-row items-center gap-4 shadow-sm">
                    <i class="ph ph-pencil-simple text-3xl text-orange-600 flex-shrink-0"></i>
                    <div class="text-xs font-medium flex-1">
                        <strong class="text-sm block mb-1">Formulir Belum Lengkap</strong>
                        Halo, <b><?= htmlspecialchars($nama_siswa_login) ?></b>. Data formulir Anda belum lengkap. Silakan lengkapi sekarang agar bisa diverifikasi.
                    </div>
                    <a href="pendaftaran_online" class="flex-shrink-0 bg-orange-600 text-white font-bold text-[11px] px-6 py-2.5 rounded-lg hover:bg-orange-700 transition w-full md:w-auto text-center">
                        Lengkapi Sekarang
                    </a>
                </div>
            <?php else: ?>
                <div class="bg-blue-50 border border-blue-200 text-blue-900 px-5 py-4 rounded-2xl flex flex-col md:flex-row items-center gap-4 shadow-sm">
                    <i class="ph ph-user-plus text-3xl text-traveloka flex-shrink-0"></i>
                    <div class="text-xs font-medium flex-1">
                        <strong class="text-sm block mb-1">Langkah Selanjutnya: Isi Formulir Pendaftaran</strong>
                        Halo, <b><?= htmlspecialchars($nama_siswa_login) ?></b>. Akun Anda sudah aktif. Silakan isi formulir pendaftaran untuk melanjutkan proses SPMB.
                    </div>
                    <a href="pendaftaran_online" class="flex-shrink-0 bg-traveloka text-white font-bold text-[11px] px-6 py-2.5 rounded-lg hover:bg-travelokaDark transition w-full md:w-auto text-center">
                        Isi Formulir Sekarang
                    </a>
                </div>
            <?php endif; ?>

        <?php else: ?>

            <?php if ($gelombang_aktif): ?>
                <div class="bg-blue-50 border border-blue-200 text-blue-800 px-5 py-4 rounded-2xl flex flex-col md:flex-row items-center gap-4 shadow-sm">
                    <i class="ph ph-broadcast text-3xl text-traveloka flex-shrink-0"></i>
                    <div class="text-xs font-medium flex-1">
                        <strong class="text-sm block mb-1">Pendaftaran Sedang Dibuka!</strong>
                        Gelombang <strong><?= htmlspecialchars($gelombang_aktif['nama_gelombang']) ?></strong> aktif mulai <strong><?= date('d M Y', strtotime($gelombang_aktif['tanggal_mulai'])) ?></strong> s/d <strong><?= date('d M Y', strtotime($gelombang_aktif['tanggal_selesai'])) ?></strong>. Segera daftarkan diri Anda!
                    </div>
                    <a href="buat_akun" class="flex-shrink-0 bg-traveloka text-white font-bold text-[11px] px-6 py-2.5 rounded-lg hover:bg-travelokaDark transition w-full md:w-auto text-center">
                        Daftar Sekarang
                    </a>
                </div>
            <?php endif; ?>

            <div class="bg-white border border-slate-200 px-5 py-5 rounded-2xl flex flex-col md:flex-row items-center gap-4 shadow-sm">
                <i class="ph ph-shield-check text-3xl text-traveloka flex-shrink-0"></i>
                <div class="text-xs font-medium flex-1 text-slate-600">
                    <strong class="text-sm block mb-1 text-slate-800">Sudah Punya Akun?</strong>
                    Login untuk melengkapi formulir pendaftaran dan memantau status seleksi Anda secara real-time.
                </div>
                <div class="flex gap-2 flex-shrink-0 w-full md:w-auto">
                    <a href="login_siswa" class="flex-1 md:flex-none bg-traveloka text-white font-bold text-[11px] px-6 py-2.5 rounded-lg hover:bg-travelokaDark transition text-center">
                        Login
                    </a>
                    <a href="buat_akun" class="flex-1 md:flex-none border border-slate-300 text-slate-700 font-bold text-[11px] px-6 py-2.5 rounded-lg hover:bg-slate-50 transition text-center">
                        Buat Akun
                    </a>
                </div>
            </div>

        <?php endif; ?>

    </section>

    <!-- Quick Menu Bar -->
    <section class="max-w-5xl mx-auto mb-8 px-4 relative z-20">
        <div class="bg-white rounded-2xl shadow-md p-4 flex gap-4 justify-between items-center overflow-x-auto hide-scrollbar border border-slate-100">
            <?php if ($is_logged_in && $status_formulir_db != 'Lengkap' && $status_verifikasi_db != 'Lulus' && $status_verifikasi_db != 'Ditolak'): ?>
                <a href="pendaftaran_online" class="flex flex-col items-center shrink-0 min-w-[72px] text-center group">
                    <div class="w-11 h-11 bg-orange-50 text-travelokaOrange rounded-full flex items-center justify-center text-xl group-hover:bg-travelokaOrange group-hover:text-white transition"><i class="ph ph-pencil-simple"></i></div>
                    <span class="text-[10px] font-bold text-slate-600 mt-2">Isi Formulir</span>
                </a>
            <?php else: ?>
                <a href="buat_akun" class="flex flex-col items-center shrink-0 min-w-[72px] text-center group">
                    <div class="w-11 h-11 bg-sky-50 text-traveloka rounded-full flex items-center justify-center text-xl group-hover:bg-traveloka group-hover:text-white transition"><i class="ph ph-user-plus"></i></div>
                    <span class="text-[10px] font-bold text-slate-600 mt-2">Daftar Baru</span>
                </a>
            <?php endif; ?>

            <?php if ($is_logged_in): ?>
                <a href="status_siswa" class="flex flex-col items-center shrink-0 min-w-[72px] text-center group">
                    <div class="w-11 h-11 bg-emerald-50 text-emerald-600 rounded-full flex items-center justify-center text-xl group-hover:bg-emerald-600 group-hover:text-white transition"><i class="ph ph-chart-bar"></i></div>
                    <span class="text-[10px] font-bold text-slate-600 mt-2">Dashboard</span>
                </a>
            <?php else: ?>
                <a href="login_siswa" class="flex flex-col items-center shrink-0 min-w-[72px] text-center group">
                    <div class="w-11 h-11 bg-orange-50 text-travelokaOrange rounded-full flex items-center justify-center text-xl group-hover:bg-travelokaOrange group-hover:text-white transition"><i class="ph ph-key"></i></div>
                    <span class="text-[10px] font-bold text-slate-600 mt-2">Login Siswa</span>
                </a>
            <?php endif; ?>

            <a href="#seksiJurusan" class="flex flex-col items-center shrink-0 min-w-[72px] text-center group">
                <div class="w-11 h-11 bg-purple-50 text-purple-600 rounded-full flex items-center justify-center text-xl group-hover:bg-purple-600 group-hover:text-white transition"><i class="ph ph-book-open"></i></div>
                <span class="text-[10px] font-bold text-slate-600 mt-2">Pagu Kuota</span>
            </a>
            <a href="#seksiAlur" class="flex flex-col items-center shrink-0 min-w-[72px] text-center group">
                <div class="w-11 h-11 bg-emerald-50 text-emerald-600 rounded-full flex items-center justify-center text-xl group-hover:bg-emerald-600 group-hover:text-white transition"><i class="ph ph-info"></i></div>
                <span class="text-[10px] font-bold text-slate-600 mt-2">Tahapan Alur</span>
            </a>
            <a href="#seksiMitra" class="flex flex-col items-center shrink-0 min-w-[72px] text-center group">
                <div class="w-11 h-11 bg-teal-50 text-teal-600 rounded-full flex items-center justify-center text-xl group-hover:bg-teal-600 group-hover:text-white transition"><i class="ph ph-handshake"></i></div>
                <span class="text-[10px] font-bold text-slate-600 mt-2">Kemitraan</span>
            </a>
        </div>
    </section>

    <!-- Search Jurusan -->
    <section class="max-w-5xl mx-auto px-4 mb-12 relative z-20">
        <div class="bg-white rounded-2xl border border-slate-100 p-5 shadow-xs">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <div class="border border-slate-200 rounded-xl p-3 flex items-center gap-3 hover:border-traveloka transition md:col-span-2">
                    <i class="ph ph-magnifying-glass text-xl text-slate-400"></i>
                    <div class="w-full">
                        <label class="block text-[9px] font-bold text-slate-400 uppercase tracking-wider">Cari Jurusan Tersedia</label>
                        <select id="searchJurusan" class="w-full text-xs font-semibold bg-transparent focus:outline-none text-slate-700 mt-0.5">
                            <option value="">Semua Program Kompetensi Keahlian</option>
                            <?php foreach ($jurusan_list as $j): ?>
                                <option value="<?= htmlspecialchars($j['nama_jurusan']) ?>"><?= htmlspecialchars($j['nama_jurusan']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <button onclick="document.getElementById('seksiJurusan').scrollIntoView({ behavior: 'smooth' });" class="w-full bg-travelokaOrange hover:bg-orange-600 text-white font-bold rounded-xl flex items-center justify-center gap-2 transition py-3 text-xs uppercase tracking-wider">
                    <i class="ph ph-sparkles text-lg"></i> Periksa Sisa Pagu
                </button>
            </div>
        </div>
    </section>

    <!-- Profil Section -->
    <section id="seksiProfil" class="max-w-7xl mx-auto px-4 mb-12 scroll-mt-24">
        <div class="bg-white rounded-2xl border border-slate-100 p-6 md:p-8 shadow-xs grid grid-cols-1 md:grid-cols-3 gap-8 items-center">
            <div class="flex flex-col items-center text-center border-b md:border-b-0 md:border-r border-slate-100 pb-6 md:pb-0 md:pr-6">
                <div class="w-full max-w-[280px] h-80 md:h-[380px] rounded-2xl overflow-hidden shadow-md mb-4 bg-slate-50 border border-slate-200">
                    <img src="<?= htmlspecialchars($foto_kepsek) ?>" alt="Foto Kepala Sekolah" class="w-full h-full object-cover object-top">
                </div>
                <h4 class="font-extrabold text-slate-800 text-base md:text-lg tracking-tight"><?= htmlspecialchars($nama_kepsek) ?></h4>
                <p class="text-[10px] text-traveloka font-black uppercase tracking-wider mt-1">Kepala Sekolah</p>
            </div>
            <div class="md:col-span-2 space-y-4">
                <span class="text-[10px] font-extrabold bg-sky-50 text-traveloka px-3 py-1 rounded-full uppercase tracking-wider inline-block">Sambutan Kepala Sekolah</span>
                <h3 class="text-lg md:text-2xl font-black text-slate-800 tracking-tight leading-tight">Mewujudkan Masa Depan Gemilang Melalui Visi Digital</h3>
                <p class="text-xs md:text-sm text-slate-500 leading-relaxed text-justify font-medium"><?= nl2br(htmlspecialchars($sambutan_kepsek)) ?></p>
            </div>
        </div>
    </section>

    <!-- Jurusan Section -->
    <section id="seksiJurusan" class="max-w-7xl mx-auto px-4 mb-12 scroll-mt-24">
        <div class="mb-5">
            <h3 class="text-base md:text-lg font-black text-slate-800 tracking-tight flex items-center gap-1.5"><i class="ph ph-buildings text-traveloka"></i> Kompetensi Keahlian & Pagu Kuota</h3>
            <p class="text-[11px] text-slate-400">Silakan pilih kluster jurusan yang sesuai minat bakat Anda.</p>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <?php foreach ($jurusan_list as $j): ?>
                <?php
                $sisa  = isset($sisa_kuota_list[$j['nama_jurusan']]) ? $sisa_kuota_list[$j['nama_jurusan']] : (int)$j['kuota'];
                $habis = $sisa <= 0;
                ?>
                <div class="bg-white rounded-xl border border-slate-100 shadow-xs p-5 flex flex-col justify-between hover:border-traveloka transition group <?= $habis ? 'opacity-75' : '' ?>">
                    <div>
                        <div class="flex items-center gap-3 mb-4">
                            <?php
                            $img_jurusan = (!empty($j['logo_jurusan']) && file_exists($path_jurusan . basename($j['logo_jurusan'])))
                                ? $path_jurusan . basename($j['logo_jurusan'])
                                : "";
                            if (!empty($img_jurusan)): ?>
                                <img src="<?= htmlspecialchars($img_jurusan) ?>" alt="Logo Jurusan" class="w-10 h-10 object-contain">
                            <?php else: ?>
                                <div class="w-10 h-10 bg-sky-50 text-traveloka rounded-xl flex items-center justify-center text-lg"><i class="ph ph-graduation-cap"></i></div>
                            <?php endif; ?>
                            <h4 class="font-black text-slate-800 text-sm md:text-base group-hover:text-traveloka transition leading-tight"><?= htmlspecialchars($j['nama_jurusan']) ?></h4>
                        </div>
                        <p class="text-xs text-slate-500 leading-relaxed text-justify mb-4 line-clamp-4"><?= htmlspecialchars($j['deskripsi']) ?></p>
                    </div>
                    <div class="border-t border-slate-50 pt-3 flex justify-between items-center">
                        <div>
                            <p class="text-[8px] text-slate-400 font-bold uppercase tracking-wider">Sisa Pagu Kuota</p>
                            <p class="text-xs font-extrabold <?= $habis ? 'text-red-500' : 'text-emerald-600' ?>"><?= $habis ? 'Penuh' : $sisa ?> <span class="text-[10px] font-medium text-slate-400">Siswa</span></p>
                        </div>
                        <?php if ($habis): ?>
                            <button disabled class="bg-slate-300 text-slate-500 cursor-not-allowed font-bold text-[11px] px-3 py-1.5 rounded-lg">Penuh</button>
                        <?php else: ?>
                            <?php if ($is_logged_in && $status_formulir_db != 'Lengkap' && $status_verifikasi_db != 'Lulus' && $status_verifikasi_db != 'Ditolak'): ?>
                                <a href="pendaftaran_online" class="bg-traveloka text-white font-bold text-[11px] px-3 py-1.5 rounded-lg hover:bg-travelokaDark transition">Pilih</a>
                            <?php elseif (!$is_logged_in): ?>
                                <a href="buat_akun" class="bg-traveloka text-white font-bold text-[11px] px-3 py-1.5 rounded-lg hover:bg-travelokaDark transition">Pilih</a>
                            <?php else: ?>
                                <span class="text-[10px] text-slate-400 font-medium">Sudah Mendaftar</span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Alur Section -->
    <section id="seksiAlur" class="max-w-7xl mx-auto px-4 mb-12 scroll-mt-24">
        <div class="mb-6">
            <h3 class="text-base md:text-lg font-black text-slate-800 tracking-tight flex items-center gap-1.5"><i class="ph ph-info text-traveloka"></i> Alur Tahapan Pendaftaran PPDB</h3>
            <p class="text-[11px] text-slate-400">Ikuti prosedur langkah demi langkah berikut agar tidak terjadi kesalahan berkas.</p>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <?php foreach ($alur_list as $alur): ?>
                <div class="bg-white p-4 rounded-xl border border-slate-100 shadow-xs relative overflow-hidden">
                    <div class="absolute -right-2 -top-2 text-slate-100 text-5xl font-black select-none"><?= htmlspecialchars($alur['tahap']) ?></div>
                    <span class="text-[9px] bg-emerald-50 text-emerald-600 px-2 py-0.5 rounded font-bold uppercase tracking-wider"><?= htmlspecialchars($alur['sub_judul']) ?></span>
                    <h4 class="font-bold text-slate-800 text-xs md:text-sm mt-2 mb-1 relative z-10"><?= htmlspecialchars($alur['judul_tahap']) ?></h4>
                    <p class="text-[11px] text-slate-400 text-justify leading-relaxed relative z-10"><?= htmlspecialchars($alur['deskripsi']) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Guru Section -->
    <section class="max-w-7xl mx-auto px-4 mb-12">
        <div class="flex items-center justify-between mb-5">
            <div>
                <h3 class="text-base md:text-lg font-black text-slate-800 tracking-tight flex items-center gap-1.5"><i class="ph ph-chalkboard-teacher text-traveloka"></i> Tenaga Pengajar / Mentor Ahli</h3>
            </div>
            <div class="flex gap-1">
                <button class="guru-prev w-7 h-7 rounded-full border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 flex items-center justify-center transition"><i class="ph ph-caret-left text-xs font-bold"></i></button>
                <button class="guru-next w-7 h-7 rounded-full border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 flex items-center justify-center transition"><i class="ph ph-caret-right text-xs font-bold"></i></button>
            </div>
        </div>
        <div class="swiper guruSwiper !pb-2">
            <div class="swiper-wrapper">
                <?php foreach ($guru_list as $guru): ?>
                <div class="swiper-slide h-auto">
                    <div class="bg-white rounded-xl border border-slate-100 p-4 text-center shadow-xs flex flex-col items-center h-full">
                        <?php
                        $img_guru = (!empty($guru['foto_guru']) && file_exists($path_guru . basename($guru['foto_guru'])))
                            ? $path_guru . basename($guru['foto_guru'])
                            : "https://i.pravatar.cc/300?img=" . rand(1, 50);
                        ?>
                        <img src="<?= htmlspecialchars($img_guru) ?>" alt="Foto Guru" class="w-12 h-12 rounded-full object-cover mb-2 border-2 border-sky-50 shadow-xs">
                        <h4 class="font-bold text-slate-800 text-xs md:text-sm leading-tight"><?= htmlspecialchars($guru['nama_guru']) ?></h4>
                        <p class="text-[10px] text-slate-400 font-medium mt-1 leading-snug"><?= htmlspecialchars($guru['mata_pelajaran']) ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Prestasi Section -->
    <section class="max-w-7xl mx-auto px-4 mb-12">
        <div class="mb-5">
            <h3 class="text-base md:text-lg font-black text-slate-800 tracking-tight flex items-center gap-1.5"><i class="ph ph-trophy text-traveloka"></i> Dokumentasi & Galeri Prestasi Terbaru</h3>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <?php foreach ($prestasi_list as $pres): ?>
                <div class="bg-white rounded-xl overflow-hidden border border-slate-100 shadow-xs group">
                    <div class="h-40 overflow-hidden relative bg-slate-100">
                        <?php
                        $img_kegiatan = (!empty($pres['foto_kegiatan']) && file_exists($path_prestasi . basename($pres['foto_kegiatan'])))
                            ? $path_prestasi . basename($pres['foto_kegiatan'])
                            : "https://images.unsplash.com/photo-1516321318423-f06f85e504b3?auto=format&fit=crop&w=500&q=80";
                        ?>
                        <img src="<?= htmlspecialchars($img_kegiatan) ?>" alt="Prestasi" class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                    </div>
                    <div class="p-4">
                        <span class="text-[9px] bg-amber-50 text-amber-600 font-bold uppercase px-2 py-0.5 rounded"><?= htmlspecialchars($pres['tingkat']) ?></span>
                        <h4 class="font-bold text-slate-700 text-xs md:text-sm mt-2 line-clamp-2"><?= htmlspecialchars($pres['nama_lomba']) ?></h4>
                        <p class="text-[10px] text-slate-400 mt-1 font-semibold text-traveloka">Pemenang: <?= htmlspecialchars($pres['nama_juara']) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Mitra Section -->
    <section id="seksiMitra" class="max-w-7xl mx-auto px-4 mb-16 text-center">
        <p class="text-[10px] font-bold uppercase tracking-widest text-slate-400 mb-4">Mitra Perusahaan Dunia Industri Mitra Sekolah</p>
        <div class="flex flex-wrap justify-center items-center gap-6 md:gap-10 bg-white p-4 rounded-xl border border-slate-100">
            <?php foreach ($mitra_list as $mitra): ?>
                <?php
                $img_mitra = (!empty($mitra['logo_perusahaan']) && file_exists($path_mitra . basename($mitra['logo_perusahaan'])))
                    ? $path_mitra . basename($mitra['logo_perusahaan'])
                    : "https://upload.wikimedia.org/wikipedia/commons/b/bb/Telkom_Indonesia_2013.svg";
                ?>
                <img src="<?= htmlspecialchars($img_mitra) ?>" alt="<?= htmlspecialchars($mitra['nama_perusahaan']) ?>" class="h-6 md:h-8 max-w-[110px] object-contain grayscale opacity-60 hover:opacity-100 transition duration-300" title="<?= htmlspecialchars($mitra['nama_perusahaan']) ?>">
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Mobile Bottom Nav -->
    <div class="md:hidden fixed bottom-0 inset-x-0 bg-white/95 backdrop-blur-md border-t border-slate-100 px-2 py-2 z-40 flex justify-around items-center shadow-lg">
        <a href="beranda_siswa" class="flex flex-col items-center gap-0.5 text-traveloka"><i class="ph ph-house text-lg font-fill"></i><span class="text-[9px] font-bold">Beranda</span></a>
        <a href="#seksiJurusan" class="flex flex-col items-center gap-0.5 text-slate-400"><i class="ph ph-graduation-cap text-lg"></i><span class="text-[9px] font-bold">Jurusan</span></a>
        <a href="#seksiAlur" class="flex flex-col items-center gap-0.5 text-slate-400"><i class="ph ph-info text-lg"></i><span class="text-[9px] font-bold">Alur</span></a>
        <?php if ($is_logged_in): ?>
            <a href="status_siswa" class="flex flex-col items-center gap-0.5 text-slate-400"><i class="ph ph-user text-lg"></i><span class="text-[9px] font-bold">Dashboard</span></a>
        <?php else: ?>
            <a href="login_siswa" class="flex flex-col items-center gap-0.5 text-slate-400"><i class="ph ph-user text-lg"></i><span class="text-[9px] font-bold">Akun</span></a>
        <?php endif; ?>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
    <script>
        const heroSwiper = new Swiper('.heroSwiper', {
            loop: true,
            autoplay: { delay: 4500, disableOnInteraction: false },
            pagination: { el: '.swiper-pagination', clickable: true },
            effect: 'fade',
            fadeEffect: { crossFade: true }
        });
        const guruSwiper = new Swiper('.guruSwiper', {
            slidesPerView: 2,
            spaceBetween: 12,
            navigation: { nextEl: '.guru-next', prevEl: '.guru-prev' },
            breakpoints: {
                640: { slidesPerView: 2 },
                768: { slidesPerView: 3 },
                1024: { slidesPerView: 5 }
            }
        });
        function toggleMobileMenu() {
            const menu = document.getElementById('mobileMenu');
            const overlay = document.getElementById('menuOverlay');
            const icon = document.getElementById('menuIcon');
            if (menu.classList.contains('translate-x-full')) {
                menu.classList.remove('translate-x-full');
                overlay.classList.remove('hidden');
                icon.className = "ph ph-x";
            } else {
                menu.classList.add('translate-x-full');
                overlay.classList.add('hidden');
                icon.className = "ph ph-list";
            }
        }
    </script>
</body>
</html>