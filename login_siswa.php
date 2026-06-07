<?php
session_start();
require_once 'koneksi.php';

// Jika sudah login, langsung ke beranda
if (isset($_SESSION['id_akun'])) {
    header('Location: beranda_siswa');
    exit;
}

// ============================================================
// PROSES LOGIN
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nisn     = trim($_POST['nisn'] ?? '');
    $password = $_POST['password'] ?? '';

    $errors = [];

    if ($nisn === '') {
        $errors[] = 'NISN wajib diisi.';
    }
    if ($password === '') {
        $errors[] = 'Password wajib diisi.';
    }

    if (empty($errors)) {
        $stmt = $koneksi->prepare("
            SELECT id_akun, nama_lengkap, nisn, password, status_akun 
            FROM akun_calon_siswa 
            WHERE nisn = ?
        ");
        $stmt->bind_param('s', $nisn);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $row = $result->fetch_assoc();

            if ($row['status_akun'] !== 'Aktif') {
                $errors[] = 'Akun Anda tidak aktif. Hubungi administrasi sekolah.';
            }
            elseif (password_verify($password, $row['password'])) {
                $_SESSION['id_akun']     = $row['id_akun'];
                $_SESSION['nama_lengkap'] = $row['nama_lengkap'];
                $_SESSION['nisn']        = $row['nisn'];

                header('Location: beranda_siswa');
                exit;
            } else {
                $errors[] = 'NISN atau Password salah. Silakan coba lagi.';
            }
        } else {
            $errors[] = 'NISN atau Password salah. Silakan coba lagi.';
        }
        $stmt->close();
    }
}

// Ambil info sekolah untuk panel kiri
 $nama_sekolah = "SMK TEKNOLOGI HARAPAN BANGSA";
 $tahun_ajaran = "2026/2027";
 $resProfil = $koneksi->query("SELECT nama_sekolah, tahun_ajaran FROM profil_sekolah_web LIMIT 1");
if ($resProfil && $resProfil->num_rows > 0) {
    $prof = $resProfil->fetch_assoc();
    $nama_sekolah = $prof['nama_sekolah'] ?? $nama_sekolah;
    $tahun_ajaran = $prof['tahun_ajaran'] ?? $tahun_ajaran;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Siswa — SPMB</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.0.3/src/regular/style.css">
    <style>
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }

        :root {
            --primary: #0284C7;
            --primary-dark: #0369A1;
            --primary-deeper: #075985;
            --accent: #F97316;
            --bg-form: #F8FAFC;
            --card-bg: #FFFFFF;
            --fg: #1E293B;
            --muted: #64748B;
            --border: #E2E8F0;
            --danger: #EF4444;
            --success: #22C55E;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: var(--bg-form);
            color: var(--fg);
            min-height: 100vh;
            display: flex;
        }

        /* ===================== PANEL KIRI (INFO) ===================== */
        .info-panel {
            width: 45%;
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary-deeper) 100%);
            color: white;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 60px;
            position: relative;
            overflow: hidden;
        }

        /* Dekorasi Lingkaran */
        .info-panel::before {
            content: '';
            position: absolute;
            top: -100px; right: -100px;
            width: 300px; height: 300px;
            background: rgba(255,255,255,0.05);
            border-radius: 50%;
        }
        .info-panel::after {
            content: '';
            position: absolute;
            bottom: -80px; left: -80px;
            width: 250px; height: 250px;
            background: rgba(255,255,255,0.05);
            border-radius: 50%;
        }

        .info-content { position: relative; z-index: 2; }
        
        .info-badge {
            display: inline-flex; align-items: center; gap: 6px;
            background: rgba(255,255,255,0.15);
            backdrop-filter: blur(10px);
            padding: 6px 16px; border-radius: 50px;
            font-size: 12px; font-weight: 700; letter-spacing: 1px;
            text-transform: uppercase; margin-bottom: 24px;
        }

        .info-content h1 {
            font-size: 36px; font-weight: 800; line-height: 1.2;
            margin-bottom: 16px;
        }
        .info-content h1 span { color: var(--accent); }

        .info-content p {
            font-size: 15px; line-height: 1.6; opacity: 0.9;
            margin-bottom: 40px; max-width: 380px;
        }

        .info-steps { display: flex; flex-direction: column; gap: 16px; }
        .step-item {
            display: flex; align-items: center; gap: 16px;
            background: rgba(255,255,255,0.08);
            padding: 14px 20px; border-radius: 12px;
            border-left: 4px solid var(--accent);
            transition: transform 0.2s;
        }
        .step-item:hover { transform: translateX(5px); }
        .step-num {
            width: 32px; height: 32px; background: var(--accent);
            color: var(--primary-deeper); font-weight: 800;
            border-radius: 8px; display: flex; align-items: center;
            justify-content: center; flex-shrink: 0;
        }
        .step-text { font-size: 14px; font-weight: 600; }

        /* ===================== PANEL KANAN (FORM) ===================== */
        .form-panel {
            width: 55%;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px;
            background: var(--bg-form);
        }

        .form-wrapper {
            width: 100%;
            max-width: 420px;
            animation: slideUp 0.5s ease-out both;
        }
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(20px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .mobile-brand { display: none; margin-bottom: 24px; text-align: center; }
        .mobile-brand h2 { font-size: 18px; font-weight: 800; color: var(--primary); }
        .mobile-brand p { font-size: 12px; color: var(--muted); }

        .form-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 36px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
        }

        .form-header { margin-bottom: 28px; }
        .form-header h2 { font-size: 22px; font-weight: 800; color: var(--fg); }
        .form-header p { font-size: 13.5px; color: var(--muted); margin-top: 6px; line-height: 1.5; }

        /* Flash Message */
        .alert-box {
            padding: 14px 18px; border-radius: 12px;
            margin-bottom: 20px; font-size: 13px; line-height: 1.5;
            display: flex; align-items: flex-start; gap: 10px;
        }
        .alert-box i { font-size: 18px; margin-top: 1px; flex-shrink: 0; }
        .alert-success { background: #F0FDF4; border: 1px solid #BBF7D0; color: #166534; }
        .alert-error { background: #FEF2F2; border: 1px solid #FECACA; color: #991B1B; }

        /* Form Elements */
        .form-group { margin-bottom: 20px; }
        .form-group label {
            display: block; font-size: 12.5px; font-weight: 600;
            color: var(--fg); margin-bottom: 8px;
        }
        .input-wrap { position: relative; }
        .input-wrap input {
            width: 100%; background: var(--bg-form);
            border: 1.5px solid var(--border);
            border-radius: 12px; padding: 14px 16px;
            font-size: 14px; font-family: inherit;
            color: var(--fg); outline: none;
            transition: all 0.2s;
        }
        .input-wrap input::placeholder { color: #94A3B8; }
        .input-wrap input:focus {
            border-color: var(--primary);
            background: white;
            box-shadow: 0 0 0 3px rgba(2,132,199,0.1);
        }
        .toggle-pw {
            position: absolute; right: 14px; top: 50%; transform: translateY(-50%);
            background: none; border: none; color: var(--muted);
            cursor: pointer; font-size: 13px; font-weight: 600;
            padding: 4px; transition: color 0.2s;
        }
        .toggle-pw:hover { color: var(--primary); }

        .btn-submit {
            width: 100%; background: var(--primary); color: white;
            font-family: inherit; font-size: 15px; font-weight: 700;
            border: none; border-radius: 12px; padding: 15px;
            cursor: pointer; margin-top: 8px;
            transition: all 0.2s; display: flex;
            align-items: center; justify-content: center; gap: 8px;
        }
        .btn-submit:hover {
            background: var(--primary-dark);
            box-shadow: 0 6px 20px rgba(2,132,199,0.3);
            transform: translateY(-1px);
        }
        .btn-submit:active { transform: translateY(0) scale(0.98); }

        .divider {
            display: flex; align-items: center; gap: 12px; margin: 24px 0;
        }
        .divider span { font-size: 12px; color: var(--muted); font-weight: 600; }
        .divider::before, .divider::after { content: ''; flex: 1; height: 1px; background: var(--border); }

        .footer-link {
            text-align: center; font-size: 14px; color: var(--muted);
        }
        .footer-link a {
            color: var(--primary); text-decoration: none; font-weight: 700;
            transition: color 0.2s;
        }
        .footer-link a:hover { color: var(--primary-dark); text-decoration: underline; }

        /* ===================== RESPONSIVE MOBILE ===================== */
        @media (max-width: 1024px) {
            .info-panel { padding: 40px; }
            .info-content h1 { font-size: 28px; }
        }

        @media (max-width: 768px) {
            body { flex-direction: column; }
            
            .info-panel {
                width: 100%; padding: 30px 20px; text-align: center;
                max-height: 280px; /* Batasi tinggi di mobile */
            }
            .info-content h1 { font-size: 24px; }
            .info-content p { display: none; } /* Sembunyikan paragraf panjang di mobile */
            .info-steps { display: none; } /* Sembunyikan steps di mobile, form lebih penting */
            .info-badge { margin-bottom: 10px; }

            .form-panel { width: 100%; padding: 24px 16px; }
            .mobile-brand { display: block; }
        }
    </style>
</head>
<body>

    <!-- ===================== PANEL KIRI (INFO) ===================== -->
    <div class="info-panel">
        <div class="info-content">
            <div class="info-badge">
                <i class="ph ph-graduation-cap"></i> PPDB ONLINE
            </div>
            <h1>Selamat Datang di Portal <span>SPMB</span> <?= htmlspecialchars($tahun_ajaran) ?></h1>
            <p>Akses portal pendaftaran resmi <?= htmlspecialchars($nama_sekolah) ?>. Pastikan Anda sudah membuat akun sebelum melanjutkan proses pendaftaran.</p>
            
            <div class="info-steps">
                <div class="step-item">
                    <div class="step-num">1</div>
                    <div class="step-text">Daftar akun menggunakan NISN aktif</div>
                </div>
                <div class="step-item">
                    <div class="step-num">2</div>
                    <div class="step-text">Lengkapi formulir & unggah berkas</div>
                </div>
                <div class="step-item">
                    <div class="step-num">3</div>
                    <div class="step-text">Pantau status seleksi secara real-time</div>
                </div>
            </div>
        </div>
    </div>

    <!-- ===================== PANEL KANAN (FORM) ===================== -->
    <div class="form-panel">
        <div class="form-wrapper">
            
            <!-- Branding Mobile (Muncul saat layar kecil) -->
            <div class="mobile-brand">
                <h2>PORTAL SPMB</h2>
                <p><?= htmlspecialchars($nama_sekolah) ?></p>
            </div>

            <div class="form-card">
                <div class="form-header">
                    <h2>Login Siswa</h2>
                    <p>Masuk menggunakan NISN dan password yang telah didaftarkan.</p>
                </div>

                <!-- Flash sukses dari buat_akun -->
                <?php if (isset($_SESSION['flash_sukses'])): ?>
                    <div class="alert-box alert-success">
                        <i class="ph ph-check-circle"></i>
                        <div><?= htmlspecialchars($_SESSION['flash_sukses']) ?></div>
                    </div>
                    <?php unset($_SESSION['flash_sukses']); ?>
                <?php endif; ?>

                <!-- Error -->
                <?php if (!empty($errors)): ?>
                    <div class="alert-box alert-error">
                        <i class="ph ph-warning-circle"></i>
                        <div>
                            <?php foreach ($errors as $err): ?>
                                <div><?= htmlspecialchars($err) ?></div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" autocomplete="off">

                    <div class="form-group">
                        <label for="nisn">Nomor Induk Siswa Nasional (NISN)</label>
                        <div class="input-wrap">
                            <input 
                                type="text" 
                                id="nisn" 
                                name="nisn" 
                                placeholder="Contoh: 0012345678"
                                value="<?= htmlspecialchars($_POST['nisn'] ?? '') ?>"
                                required
                            >
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <div class="input-wrap">
                            <input 
                                type="password" 
                                id="password" 
                                name="password" 
                                placeholder="Masukkan password Anda"
                                required
                            >
                            <button type="button" class="toggle-pw" data-target="password">Lihat</button>
                        </div>
                    </div>

                    <button type="submit" class="btn-submit">
                        <i class="ph ph-sign-in"></i> MASUK
                    </button>
                </form>

                <div class="divider"><span>ATAU</span></div>

                <div class="footer-link">
                    Belum punya akun? <a href="buat_akun">Buat Akun Baru</a>
                </div>
            </div>

        </div>
    </div>

    <!-- ===================== SCRIPTS ===================== -->
    <script>
        // Toggle lihat/sembunyikan password
        document.querySelectorAll('.toggle-pw').forEach(btn => {
            btn.addEventListener('click', function () {
                const targetId = this.getAttribute('data-target');
                const input = document.getElementById(targetId);
                if (input.type === 'password') {
                    input.type = 'text';
                    this.textContent = 'Sembunyikan';
                } else {
                    input.type = 'password';
                    this.textContent = 'Lihat';
                }
            });
        });

        // Animasi label saat input fokus (Hanya jika diperlukan, di desain baru label sudah permanen)
    </script>
</body>
</html>