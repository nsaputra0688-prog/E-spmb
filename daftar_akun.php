<?php
// ==========================================
// === KONEKSI DATABASE ===
// ==========================================
 $host     = "127.0.0.1";
 $user     = "root";
 $password = "";
 $database = "e_spmb";

 $koneksi = new mysqli($host, $user, $password, $database);
if ($koneksi->connect_error) die("Koneksi Database Gagal: " . $koneksi->connect_error);
 $koneksi->set_charset("utf8mb4");

session_start();

// Jika sudah login (sudah mendaftar sebelumnya), langsung lempar ke beranda
if (isset($_SESSION['id_siswa'])) {
    header("Location: beranda_siswa.php");
    exit();
}

 $pesan_error = "";

if (isset($_POST['register'])) {
    $nisn          = htmlspecialchars($_POST['nisn']);
    $nama_lengkap  = htmlspecialchars($_POST['nama_lengkap']);
    $tanggal_lahir = $_POST['tanggal_lahir'];
    $password      = $_POST['password'];
    $konfirmasi    = $_POST['konfirmasi_password'];

    if (empty($nisn) || empty($nama_lengkap) || empty($tanggal_lahir) || empty($password)) {
        $pesan_error = "Semua field wajib diisi!";
    } elseif ($password !== $konfirmasi) {
        $pesan_error = "Password dan Konfirmasi Password tidak cocok!";
    } else {
        // Cek apakah NISN sudah terdaftar
        $cek = $koneksi->prepare("SELECT id_siswa FROM data_siswa WHERE nisn = ?");
        $cek->bind_param("s", $nisn);
        $cek->execute();
        $cek->store_result();

        if ($cek->num_rows > 0) {
            $pesan_error = "NISN ini sudah terdaftar! Silakan login atau gunakan NISN lain.";
        } else {
            // Hash password untuk keamanan
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $status_formulir = 'Belum Lengkap';
            $status_verifikasi = 'Belum';

            $stmt = $koneksi->prepare("INSERT INTO data_siswa (nama_lengkap, nisn, tanggal_lahir, password, status_formulir, status_verifikasi) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssss", $nama_lengkap, $nisn, $tanggal_lahir, $hashed_password, $status_formulir, $status_verifikasi);

            if ($stmt->execute()) {
                // ==========================================
                // OTOMATIS LOGIN SETELAH DAFTAR
                // ==========================================
                $_SESSION['id_siswa'] = $stmt->insert_id; // Mengambil ID yang baru di-insert
                $_SESSION['nisn'] = $nisn;
                $_SESSION['nama_lengkap'] = $nama_lengkap;
                $_SESSION['status_formulir'] = $status_formulir;
                $_SESSION['status_verifikasi'] = $status_verifikasi;

                echo "<script>
                    Swal.fire({ icon: 'success', title: 'Akun Berhasil Dibuat!', text: 'Anda akan otomatis masuk ke Beranda Siswa.', confirmButtonColor: '#0D47A1' })
                    .then(() => { window.location.href = 'beranda_siswa.php'; });
                </script>";
                exit();
            } else {
                $pesan_error = "Terjadi kesalahan sistem: " . $stmt->error;
            }
            $stmt->close();
        }
        $cek->close();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - E-SPMB</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.0.3/src/regular/style.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root { --primary: #0D47A1; --primary-light: #E3F2FD; --primary-hover: #1565C0; --bg-light: #F8FAFC; --text-dark: #1E293B; --text-gray: #64748B; --white: #FFFFFF; --radius: 16px; --border: #E2E8F0; --error: #EF4444; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: linear-gradient(135deg, #0D47A1 0%, #1976D2 50%, #42A5F5 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; color: var(--text-dark); padding: 20px; }
        .login-container { display: flex; width: 100%; max-width: 1000px; background: var(--white); border-radius: 24px; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1); overflow: hidden; min-height: 600px; }
        .login-brand { flex: 1; background: linear-gradient(135deg, #0D47A1 0%, #1565C0 100%); padding: 60px 50px; display: flex; flex-direction: column; justify-content: center; color: var(--white); position: relative; overflow: hidden; }
        .login-brand::before { content: ''; position: absolute; width: 300px; height: 300px; background: rgba(255,255,255,0.1); border-radius: 50%; top: -50px; right: -50px; }
        .brand-icon { font-size: 4rem; margin-bottom: 20px; color: var(--white); }
        .login-brand h2 { font-size: 2rem; font-weight: 800; margin-bottom: 15px; line-height: 1.3; }
        .login-brand p { font-size: 1rem; line-height: 1.6; opacity: 0.9; }
        .login-form-section { flex: 1; padding: 60px 50px; display: flex; flex-direction: column; justify-content: center; }
        .form-header { margin-bottom: 35px; }
        .form-header h3 { font-size: 1.8rem; color: var(--text-dark); margin-bottom: 8px; font-weight: 800; }
        .form-header p { color: var(--text-gray); font-size: 0.95rem; }
        .form-group { margin-bottom: 24px; }
        .form-group label { display: block; font-size: 0.9rem; font-weight: 600; color: var(--text-dark); margin-bottom: 8px; }
        .input-icon-wrapper { position: relative; }
        .input-icon-wrapper i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-gray); font-size: 1.2rem; }
        .input-icon-wrapper input { width: 100%; padding: 14px 14px 14px 44px; border: 1.5px solid var(--border); border-radius: 12px; font-family: inherit; font-size: 1rem; transition: 0.3s; background: var(--bg-light); }
        .input-icon-wrapper input:focus { outline: none; border-color: var(--primary); background: var(--white); box-shadow: 0 0 0 4px rgba(13, 71, 161, 0.1); }
        .btn-login { width: 100%; padding: 16px; background: var(--primary); color: var(--white); border: none; border-radius: 12px; font-size: 1.05rem; font-weight: 700; cursor: pointer; transition: 0.3s; display: flex; align-items: center; justify-content: center; gap: 10px; }
        .btn-login:hover { background: var(--primary-hover); transform: translateY(-2px); box-shadow: 0 10px 20px rgba(13,71,161,0.2); }
        .register-link { text-align: center; margin-top: 30px; font-size: 0.95rem; color: var(--text-gray); }
        .register-link a { color: var(--primary); text-decoration: none; font-weight: 700; }
        .register-link a:hover { text-decoration: underline; }
        @media (max-width: 768px) { .login-container { flex-direction: column; max-width: 450px; } .login-brand { padding: 30px; min-height: auto; } .login-form-section { padding: 30px; } }
    </style>
</head>
<body>
    <?php if (!empty($pesan_error)): ?>
        <script> Swal.fire({ icon: 'error', title: 'Gagal Registrasi', text: <?= json_encode($pesan_error) ?>, confirmButtonColor: '#0D47A1' }); </script>
    <?php endif; ?>

    <div class="login-container">
        <div class="login-brand">
            <i class="ph ph-user-plus brand-icon"></i>
            <h2>Buat Akun PPDB</h2>
            <p>Langkah pertama untuk mendaftar. Buat akun menggunakan NISN aktif Anda untuk mengakses formulir pendaftaran online.</p>
        </div>

        <div class="login-form-section">
            <div class="form-header">
                <h3>Formulir Registrasi</h3>
                <p>Isi data berikut dengan benar untuk membuat akun baru.</p>
            </div>

            <form action="" method="POST">
                <div class="form-group">
                    <label>NISN (Nomor Induk Siswa Nasional)</label>
                    <div class="input-icon-wrapper">
                        <i class="ph ph-identification-badge"></i>
                        <input type="text" name="nisn" placeholder="10 digit angka" required inputmode="numeric">
                    </div>
                </div>
                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <div class="input-icon-wrapper">
                        <i class="ph ph-user"></i>
                        <input type="text" name="nama_lengkap" placeholder="Sesuai Ijazah" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Tanggal Lahir</label>
                    <div class="input-icon-wrapper">
                        <i class="ph ph-calendar"></i>
                        <input type="date" name="tanggal_lahir" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Buat Password</label>
                    <div class="input-icon-wrapper">
                        <i class="ph ph-lock-key"></i>
                        <input type="password" name="password" placeholder="Min. 6 karakter" required minlength="6">
                    </div>
                </div>
                <div class="form-group">
                    <label>Konfirmasi Password</label>
                    <div class="input-icon-wrapper">
                        <i class="ph ph-lock-key"></i>
                        <input type="password" name="konfirmasi_password" placeholder="Ulangi password" required>
                    </div>
                </div>

                <button type="submit" name="register" class="btn-login">
                    <i class="ph ph-check-circle"></i> Daftar Akun
                </button>
            </form>

            <div class="register-link">
                Sudah punya akun? <a href="login_pendaftar.php">Login di sini</a>
            </div>
        </div>
    </div>
</body>
</html>