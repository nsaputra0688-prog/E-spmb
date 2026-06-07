<?php
session_start();

// ==========================================
// === JIKA SUDAH LOGIN, REDIRECT KE BERANDA ===
// ==========================================
if (isset($_SESSION['id_user'])) {
    header("Location: beranda.php");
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
// === LOGIKA LOGIN ===
// ==========================================
 $alert_type = "";
 $alert_message = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        $alert_type = "warning";
        $alert_message = "Username dan Password wajib diisi!";
    } else {
        $stmt = $koneksi->prepare("SELECT * FROM users_login WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $row = $result->fetch_assoc();
            
            if (password_verify($password, $row['password'])) {
                $_SESSION['id_user'] = $row['id_user'];
                $_SESSION['nama_lengkap'] = $row['nama_lengkap'];
                $_SESSION['username'] = $row['username'];
                $_SESSION['level'] = $row['level'];

                $alert_type = "success";
                $alert_message = "Login berhasil! Mengalihkan ke dashboard...";
            } else {
                $alert_type = "error";
                $alert_message = "Username atau Password salah!";
            }
        } else {
            $alert_type = "error";
            $alert_message = "Username atau Password salah!";
        }
        $stmt->close();
    }
}

// Ambil nama sekolah untuk branding
 $namaSekolah = "E-SPMB";
 $sp = $koneksi->query("SELECT nama_sekolah FROM data_sekolah ORDER BY id_sekolah ASC LIMIT 1");
if ($sp && $sp->num_rows > 0) $namaSekolah = $sp->fetch_assoc()['nama_sekolah'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Login - E-SPMB</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root { --accent:#0d6efd; --accent-dark:#0b5ed7; --accent-light:#e8f0fe; }
        
        *, *::before, *::after { box-sizing: border-box; }
        
        body { 
            font-family: 'Inter', sans-serif; 
            margin: 0; 
            padding: 0; 
            min-height: 100vh; 
            background: #f0f2f5;
            display: flex; 
            align-items: center; 
            justify-content: center; 
        }

        /* ========== BACKGROUND PATTERN ========== */
        body::before {
            content: '';
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: 
                radial-gradient(circle at 20% 20%, rgba(13,110,253,0.06) 0%, transparent 50%),
                radial-gradient(circle at 80% 80%, rgba(99,102,241,0.06) 0%, transparent 50%),
                radial-gradient(circle at 50% 50%, rgba(16,185,129,0.04) 0%, transparent 50%);
            pointer-events: none;
            z-index: 0;
        }

        /* ========== LOGIN WRAPPER ========== */
        .login-wrapper { 
            width: 100%; 
            max-width: 920px; 
            display: flex; 
            border-radius: 20px; 
            overflow: hidden; 
            box-shadow: 0 20px 60px rgba(0,0,0,.1), 0 0 0 1px rgba(0,0,0,.04); 
            background: #fff; 
            min-height: 520px; 
            position: relative;
            z-index: 1;
            animation: wrapperIn .6s ease-out;
        }

        @keyframes wrapperIn {
            from { opacity: 0; transform: translateY(20px) scale(.98); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        
        /* ========== LEFT PANEL ========== */
        .login-left { 
            flex: 1; 
            background: linear-gradient(135deg, var(--accent) 0%, var(--accent-dark) 50%, #1e40af 100%); 
            color: #fff; 
            padding: 48px 40px; 
            display: flex; 
            flex-direction: column; 
            justify-content: center; 
            position: relative;
            overflow: hidden;
        }
        
        .login-left::before {
            content: '';
            position: absolute;
            top: -60px;
            right: -60px;
            width: 220px;
            height: 220px;
            background: rgba(255,255,255,0.08);
            border-radius: 50%;
        }
        
        .login-left::after {
            content: '';
            position: absolute;
            bottom: -40px;
            left: -40px;
            width: 160px;
            height: 160px;
            background: rgba(255,255,255,0.05);
            border-radius: 50%;
        }

        .login-left .deco-line {
            position: absolute;
            top: 30px;
            left: 30px;
            width: 40px;
            height: 3px;
            background: rgba(255,255,255,.3);
            border-radius: 2px;
        }

        .login-left .deco-dots {
            position: absolute;
            bottom: 30px;
            right: 30px;
            display: grid;
            grid-template-columns: repeat(3, 6px);
            gap: 6px;
        }
        .login-left .deco-dots span {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: rgba(255,255,255,.15);
        }

        .login-icon { 
            font-size: 3.2rem; 
            margin-bottom: 24px; 
            text-shadow: 0 4px 12px rgba(0,0,0,.2);
            position: relative;
            z-index: 1;
            animation: iconFloat 3s ease-in-out infinite;
        }

        @keyframes iconFloat {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-6px); }
        }
        
        .login-title { 
            font-size: 1.75rem; 
            font-weight: 800; 
            margin-bottom: 12px; 
            line-height: 1.25;
            position: relative;
            z-index: 1;
        }
        
        .login-subtitle { 
            font-size: .92rem; 
            opacity: .85; 
            line-height: 1.6; 
            margin-bottom: 0;
            position: relative;
            z-index: 1;
        }

        .login-features {
            margin-top: 32px;
            position: relative;
            z-index: 1;
        }

        .login-features .feature-item {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 12px;
            font-size: .82rem;
            opacity: .9;
        }

        .login-features .feature-item i {
            width: 28px;
            height: 28px;
            border-radius: 8px;
            background: rgba(255,255,255,.15);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: .78rem;
            flex-shrink: 0;
        }

        /* ========== RIGHT PANEL ========== */
        .login-right { 
            flex: 1; 
            padding: 48px 40px; 
            display: flex; 
            flex-direction: column; 
            justify-content: center; 
        }

        .login-brand-mobile {
            display: none;
            text-align: center;
            margin-bottom: 28px;
        }

        .login-brand-mobile .brand-icon {
            width: 52px;
            height: 52px;
            border-radius: 14px;
            background: linear-gradient(135deg, var(--accent), var(--accent-dark));
            color: #fff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
            margin-bottom: 12px;
            box-shadow: 0 6px 20px rgba(13,110,253,.3);
        }

        .login-brand-mobile .brand-name {
            font-size: .82rem;
            color: #64748b;
            font-weight: 500;
        }

        .login-right h4 {
            font-size: 1.35rem;
            font-weight: 800;
            color: #1e293b;
        }

        .login-right .subtitle {
            font-size: .88rem;
            color: #64748b;
        }

        /* ========== FORM ========== */
        .form-login { margin-top: 8px; }

        .form-login .form-label { 
            font-weight: 600; 
            color: #475569; 
            font-size: .8rem; 
            margin-bottom: 6px;
            text-transform: uppercase;
            letter-spacing: .3px;
        }

        .form-login .form-control { 
            border-radius: 10px; 
            padding: 11px 14px; 
            font-size: .92rem; 
            border: 1.5px solid #e2e8f0; 
            transition: all .3s ease;
        }

        .form-login .form-control:focus { 
            border-color: var(--accent); 
            box-shadow: 0 0 0 3px rgba(13,110,253,.12); 
        }

        .form-login .form-control::placeholder {
            color: #cbd5e1;
        }
        
        .input-group-text { 
            background: #f8fafc; 
            border: 1.5px solid #e2e8f0; 
            border-right: none; 
            border-radius: 10px 0 0 10px; 
            color: var(--accent);
            padding: 11px 14px;
        }

        .input-group .form-control { 
            border-left: none; 
            border-radius: 0 10px 10px 0; 
        }

        .btn-login { 
            background: linear-gradient(135deg, var(--accent), var(--accent-dark)); 
            color: #fff; 
            border: none; 
            border-radius: 10px; 
            padding: 12px; 
            font-weight: 700; 
            font-size: .95rem; 
            letter-spacing: .5px;
            transition: all .3s ease; 
            width: 100%;
            position: relative;
            overflow: hidden;
        }

        .btn-login:hover { 
            transform: translateY(-2px); 
            box-shadow: 0 8px 24px rgba(13,110,253,.35); 
            color: #fff;
        }

        .btn-login:active {
            transform: translateY(0);
        }

        .btn-login::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            background: rgba(255,255,255,.2);
            border-radius: 50%;
            transform: translate(-50%, -50%);
            transition: width .4s, height .4s;
        }

        .btn-login:active::after {
            width: 300px;
            height: 300px;
        }

        .password-toggle { cursor: pointer; color: #94a3b8; transition: color .2s; }
        .password-toggle:hover { color: var(--accent); }

        .form-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 16px;
        }

        .form-footer .secure-badge {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: .72rem;
            color: #94a3b8;
        }

        .form-footer .secure-badge i {
            color: #10b981;
        }

        .footer-login { 
            font-size: .75rem; 
            color: #94a3b8; 
            margin-top: 32px; 
            text-align: center; 
        }

        .footer-login a {
            color: var(--accent);
            text-decoration: none;
            font-weight: 600;
        }

        .footer-login a:hover {
            text-decoration: underline;
        }

        /* ========== INPUT FOCUS ANIMATION ========== */
        .input-group:focus-within .input-group-text {
            border-color: var(--accent);
            color: var(--accent);
            background: var(--accent-light);
        }

        .input-group:focus-within .form-control {
            border-color: var(--accent);
        }

        /* ========== MOBILE BREAKPOINTS ========== */
        @media(max-width: 767px) {
            body {
                padding: 16px;
                align-items: flex-start;
                padding-top: 24px;
            }

            .login-left { 
                display: none; 
            }

            .login-brand-mobile {
                display: block;
            }

            .login-wrapper { 
                max-width: 100%; 
                border-radius: 16px;
                min-height: auto;
            }

            .login-right { 
                padding: 32px 24px; 
            }

            .login-right h4 {
                font-size: 1.2rem;
                text-align: center;
            }

            .login-right .subtitle {
                font-size: .82rem;
                text-align: center;
            }
        }

        @media(max-width: 380px) {
            body {
                padding: 10px;
                padding-top: 16px;
            }

            .login-wrapper {
                border-radius: 14px;
            }

            .login-right {
                padding: 24px 18px;
            }

            .login-brand-mobile .brand-icon {
                width: 46px;
                height: 46px;
                font-size: 1.2rem;
            }

            .form-login .form-control {
                padding: 10px 12px;
                font-size: .88rem;
            }

            .input-group-text {
                padding: 10px 12px;
            }

            .btn-login {
                padding: 11px;
                font-size: .9rem;
            }

            .login-right h4 {
                font-size: 1.1rem;
            }
        }

        /* ========== LANDSCAPE MOBILE ========== */
        @media(max-width: 767px) and (orientation: landscape) {
            body {
                padding-top: 10px;
            }

            .login-brand-mobile {
                margin-bottom: 16px;
            }

            .login-right {
                padding: 20px 24px;
            }

            .footer-login {
                margin-top: 16px;
            }
        }

        /* ========== LARGE SCREENS ========== */
        @media(min-width: 1400px) {
            .login-wrapper {
                max-width: 1000px;
                min-height: 580px;
            }

            .login-left {
                padding: 60px 50px;
            }

            .login-right {
                padding: 60px 50px;
            }
        }
    </style>
</head>
<body>

    <div class="login-wrapper">
        <!-- Bagian Kiri (Info / Branding) -->
        <div class="login-left">
            <div class="deco-line"></div>
            <div class="deco-dots">
                <span></span><span></span><span></span>
                <span></span><span></span><span></span>
                <span></span><span></span><span></span>
            </div>
            <i class="bi bi-mortarboard-fill login-icon"></i>
            <h2 class="login-title">Sistem Penerimaan Murid Baru</h2>
            <p class="login-subtitle">Kelola data pendaftaran, verifikasi, dan kelulusan peserta didik baru dengan mudah, cepat, dan terintegrasi.</p>
            
            <div class="login-features">
                <div class="feature-item">
                    <i class="bi bi-people"></i>
                    <span>Manajemen peserta didik</span>
                </div>
                <div class="feature-item">
                    <i class="bi bi-clipboard-check"></i>
                    <span>Verifikasi data otomatis</span>
                </div>
                <div class="feature-item">
                    <i class="bi bi-printer"></i>
                    <span>Cetak bukti kelulusan</span>
                </div>
                <div class="feature-item">
                    <i class="bi bi-shield-lock"></i>
                    <span>Data aman & terenkripsi</span>
                </div>
            </div>
        </div>

        <!-- Bagian Kanan (Form) -->
        <div class="login-right">
            <!-- Branding Mobile (hanya tampil di mobile) -->
            <div class="login-brand-mobile">
                <div class="brand-icon">
                    <i class="bi bi-mortarboard-fill"></i>
                </div>
                <div class="brand-name"><?= htmlspecialchars($namaSekolah) ?></div>
            </div>

            <div class="mb-4">
                <h4 class="fw-bold text-dark mb-1">Selamat Datang!</h4>
                <p class="subtitle mb-0">Silakan masuk ke akun Anda</p>
            </div>

            <form class="form-login" method="POST" action="" id="formLogin">
                <div class="mb-3">
                    <label class="form-label">Username</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-person-fill"></i></span>
                        <input type="text" name="username" class="form-control" placeholder="Masukkan username" required autocomplete="off" autofocus>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label">Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                        <input type="password" name="password" id="passwordInput" class="form-control" placeholder="Masukkan password" required>
                        <span class="input-group-text" onclick="togglePassword()" style="border-radius:0 10px 10px 0;cursor:pointer;">
                            <i class="bi bi-eye-fill password-toggle" id="toggleIcon"></i>
                        </span>
                    </div>
                </div>

                <button type="submit" class="btn btn-login">
                    <i class="bi bi-box-arrow-in-right me-2"></i>MASUK
                </button>

                <div class="form-footer">
                    <div class="secure-badge">
                        <i class="bi bi-shield-check"></i>
                        <span>Koneksi aman</span>
                    </div>
                    <div class="secure-badge">
                        <i class="bi bi-lock-fill"></i>
                        <span>Data terenkripsi</span>
                    </div>
                </div>
            </form>

            <div class="footer-login">
                &copy; 2025 E-SPMB | Developed by Nanda Saputra
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Fungsi Toggle Password
        function togglePassword() {
            const input = document.getElementById('passwordInput');
            const icon = document.getElementById('toggleIcon');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('bi-eye-fill');
                icon.classList.add('bi-eye-slash-fill');
            } else {
                input.type = 'password';
                icon.classList.remove('bi-eye-slash-fill');
                icon.classList.add('bi-eye-fill');
            }
        }

        // Notifikasi SweetAlert2 dari PHP
        <?php if (!empty($alert_type)): ?>
            Swal.fire({
                icon: '<?= $alert_type ?>',
                title: '<?= $alert_type === "success" ? "Berhasil!" : "Gagal!" ?>',
                text: '<?= $alert_message ?>',
                confirmButtonColor: '#0d6efd',
                timer: <?= $alert_type === "success" ? "2000" : "false" ?>,
                timerProgressBar: <?= $alert_type === "success" ? "true" : "false" ?>
            }).then((result) => {
                <?php if ($alert_type === "success"): ?>
                    window.location.href = "beranda.php";
                <?php endif; ?>
            });
        <?php endif; ?>
    </script>
</body>
</html>