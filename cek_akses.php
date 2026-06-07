<?php
// cek_akses.php
session_start();

// Jika belum login, tendang ke login.php
if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit;
}

// ==========================================
// === MATRIX HAK AKSES LEVEL USER ===
// ==========================================
 $akses_menu = [
    'beranda.php'             => ['admin', 'panitia', 'kepsek'],
    
    // Master Data (Hanya Admin)
    'data_sekolah.php'        => ['admin'],
    'kop_surat.php'           => ['admin'],
    'ttd_kepsek.php'          => ['admin'],
    'data_jurusan.php'        => ['admin'],
    'data_tahun_ajaran.php'   => ['admin'],
    'data_gelombang.php'      => ['admin'],
    'setting_web.php'         => ['admin'], // <--- TAMBAHKAN BARIS INI
    
    // Data Peserta (Admin & Panitia)
    'data_siswa.php'          => ['admin', 'panitia'],
    'formulir.php'            => ['admin', 'panitia'],
    'verifikasi_data.php'     => ['admin', 'panitia', 'kepsek'], // Kepsek bisa lihat verifikasi
    'bukti_lulus.php'         => ['admin', 'panitia', 'kepsek'],
    'bukti_tidak_lulus.php'   => ['admin', 'panitia'],
    'tanda_terima.php'   => ['admin', 'panitia'],
    
    
    // Manajemen User (Hanya Admin)
    'user.php'                => ['admin']
];

// Ambil nama file yang sedang diakses saat ini
 $halaman_ini = basename($_SERVER['PHP_SELF']);
 $level_user  = $_SESSION['level'];

// Cek apakah halaman ada di daftar matrix
if (array_key_exists($halaman_ini, $akses_menu)) {
    // Cek apakah level user diizinkan mengakses halaman ini
    if (!in_array($level_user, $akses_menu[$halaman_ini])) {
        // Jika tidak diizinkan, tendang ke beranda dengan notifikasi
        header("Location: beranda.php?akses=ditolak");
        exit;
    }
} else {
    // Jika halaman tidak terdaftar di matrix (opsional: bisa dibiarkan atau ditolak)
    // Keamanan ketat: Jika halaman tidak ada di daftar, tolak akses
    header("Location: beranda.php?akses=ditolak");
    exit;
}
?>