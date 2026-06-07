<?php
// ==========================================
// === KEAMANAN SESSION & KONEKSI         ===
// ==========================================
ini_set('session.use_strict_mode', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_httponly', 1);

session_start();

header("X-Frame-Options: SAMEORIGIN");
header("X-Content-Type-Options: nosniff");

 $host     = "127.0.0.1";
 $user     = "root";
 $password = "";
 $database = "e_spmb";

 $koneksi = new mysqli($host, $user, $password, $database);
if ($koneksi->connect_error) {
    die("Koneksi Gagal: " . $koneksi->connect_error);
}
 $koneksi->set_charset("utf8mb4");

// === CEK LOGIN ===
if (!isset($_SESSION['id_akun']) || empty($_SESSION['id_akun'])) {
    $_SESSION['flash_sukses'] = 'Silakan login terlebih dahulu untuk mengisi formulir.';
    header("Location: login_siswa");
    exit;
}

 $id_akun_login    = (int)$_SESSION['id_akun'];
 $nisn_siswa_login = $_SESSION['nisn'];
 $nama_siswa_login = $_SESSION['nama_lengkap'];

// === AMBIL DATA JURUSAN UNTUK DROPDOWN ===
 $jurusan_options = [];
 $resJur = $koneksi->query("SELECT id_jurusan, nama_jurusan FROM data_jurusan WHERE status='Aktif' ORDER BY nama_jurusan ASC");
if ($resJur) {
    while ($j = $resJur->fetch_assoc()) {
        $jurusan_options[] = $j;
    }
}

// === AMBIL GELOMBANG AKTIF ===
 $gelombang_aktif_id = null;
 $resGel = $koneksi->query("SELECT id_gelombang FROM data_gelombang WHERE status='Aktif' LIMIT 1");
if ($resGel && $resGel->num_rows > 0) {
    $gel = $resGel->fetch_assoc();
    $gelombang_aktif_id = $gel['id_gelombang'];
}

// ==========================================
// === CEK DATA YANG SUDAH ADA (MODE EDIT) ===
// ==========================================
 $siswa = [
    'nama_lengkap' => $nama_siswa_login, 'nisn' => $nisn_siswa_login,
    'jenis_kelamin' => '', 'tempat_lahir' => '', 'tanggal_lahir' => '',
    'nama_panggilan' => '', 'alamat' => '', 'desa' => '', 'kecamatan' => '',
    'kabupaten' => '', 'provinsi' => '', 'jumlah_saudara' => '', 'anak_ke' => '',
    'golongan_darah' => '', 'minat_jurusan' => '', 'id_gelombang' => $gelombang_aktif_id,
    'status_verifikasi' => 'Belum'
];
 $pendidikan = ['asal_sekolah' => '', 'nama_sekolah' => '', 'alamat_sekolah' => '', 'no_ijazah_skhu' => ''];
 $ortu = [
    'nama_ayah' => '', 'nik_ayah' => '', 'pekerjaan_ayah' => '', 'pendidikan_ayah' => '',
    'nama_ibu' => '', 'nik_ibu' => '', 'pekerjaan_ibu' => '', 'pendidikan_ibu' => '',
    'status_ayah' => 'Masih Hidup', 'status_ibu' => 'Masih Hidup',
    'alamat_ortu' => '', 'nama_wali' => '', 'alamat_wali' => '', 'nomor_hp' => ''
];
 $berkas = [
    'scan_pas_foto' => '', 'scan_kk' => '', 'scan_ijazah' => '', 'scan_skhu' => '',
    'scan_kip' => '', 'scan_ktp_ayah' => '', 'scan_ktp_ibu' => '', 'scan_pkh' => ''
];

 $id_siswa_db = 0;

 $stmtCek = $koneksi->prepare("SELECT * FROM data_siswa WHERE nisn = ?");
 $stmtCek->bind_param("s", $nisn_siswa_login);
 $stmtCek->execute();
 $resCek = $stmtCek->get_result();

if ($resCek && $resCek->num_rows > 0) {
    $rowSiswa = $resCek->fetch_assoc();
    $id_siswa_db = (int)$rowSiswa['id_siswa'];
    
    // Jika sudah Lulus/Ditolak, tidak boleh edit
    if (in_array($rowSiswa['status_verifikasi'], ['Lulus', 'Ditolak'])) {
        header("Location: beranda_siswa");
        exit;
    }

    foreach ($siswa as $key => $val) {
        if (isset($rowSiswa[$key])) $siswa[$key] = $rowSiswa[$key];
    }

    // Ambil data pendidikan
    $resPend = $koneksi->query("SELECT * FROM pendidikan_siswa WHERE id_siswa = $id_siswa_db");
    if ($resPend && $resPend->num_rows > 0) {
        $rowPend = $resPend->fetch_assoc();
        foreach ($pendidikan as $key => $val) {
            if (isset($rowPend[$key])) $pendidikan[$key] = $rowPend[$key];
        }
    }

    // Ambil data ortu
    $resOrtu = $koneksi->query("SELECT * FROM data_orang_tua WHERE id_siswa = $id_siswa_db");
    if ($resOrtu && $resOrtu->num_rows > 0) {
        $rowOrtu = $resOrtu->fetch_assoc();
        foreach ($ortu as $key => $val) {
            if (isset($rowOrtu[$key])) $ortu[$key] = $rowOrtu[$key];
        }
    }

    // Ambil data berkas
    $resBerkas = $koneksi->query("SELECT * FROM berkas_siswa WHERE id_siswa = $id_siswa_db");
    if ($resBerkas && $resBerkas->num_rows > 0) {
        $rowBerkas = $resBerkas->fetch_assoc();
        foreach ($berkas as $key => $val) {
            if (isset($rowBerkas[$key])) $berkas[$key] = $rowBerkas[$key];
        }
    }
}
 $stmtCek->close();

// ==========================================
// === PROSES SIMPAN FORMULIR (POST)      ===
// ==========================================
 $errors = [];
 $success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Ambil POST Data Siswa
    $siswa_post = [
        'nama_lengkap'    => trim($_POST['nama_lengkap'] ?? ''),
        'nisn'            => $nisn_siswa_login,
        'jenis_kelamin'   => $_POST['jenis_kelamin'] ?? '',
        'tempat_lahir'    => trim($_POST['tempat_lahir'] ?? ''),
        'tanggal_lahir'   => $_POST['tanggal_lahir'] ?? '',
        'nama_panggilan'  => trim($_POST['nama_panggilan'] ?? ''),
        'alamat'          => trim($_POST['alamat'] ?? ''),
        'desa'            => trim($_POST['desa'] ?? ''),
        'kecamatan'       => trim($_POST['kecamatan'] ?? ''),
        'kabupaten'       => trim($_POST['kabupaten'] ?? ''),
        'provinsi'        => trim($_POST['provinsi'] ?? ''),
        'jumlah_saudara'  => trim($_POST['jumlah_saudara'] ?? ''),
        'anak_ke'         => (int)($_POST['anak_ke'] ?? 0),
        'golongan_darah'  => trim($_POST['golongan_darah'] ?? ''),
        'minat_jurusan'   => (int)($_POST['minat_jurusan'] ?? 0),
        'id_gelombang'    => (int)($_POST['id_gelombang'] ?? $gelombang_aktif_id),
        'status_verifikasi' => 'Belum'
    ];

    $pendidikan_post = [
        'asal_sekolah'   => trim($_POST['asal_sekolah'] ?? ''),
        'nama_sekolah'   => trim($_POST['nama_sekolah'] ?? ''),
        'alamat_sekolah' => trim($_POST['alamat_sekolah'] ?? ''),
        'no_ijazah_skhu' => trim($_POST['no_ijazah_skhu'] ?? '')
    ];

    $ortu_post = [
        'nama_ayah'      => trim($_POST['nama_ayah'] ?? ''),
        'nik_ayah'       => trim($_POST['nik_ayah'] ?? ''),
        'pekerjaan_ayah' => $_POST['pekerjaan_ayah'] ?? '',
        'pendidikan_ayah'=> $_POST['pendidikan_ayah'] ?? '',
        'nama_ibu'       => trim($_POST['nama_ibu'] ?? ''),
        'nik_ibu'        => trim($_POST['nik_ibu'] ?? ''),
        'pekerjaan_ibu'  => $_POST['pekerjaan_ibu'] ?? '',
        'pendidikan_ibu' => $_POST['pendidikan_ibu'] ?? '',
        'status_ayah'    => $_POST['status_ayah'] ?? 'Masih Hidup',
        'status_ibu'     => $_POST['status_ibu'] ?? 'Masih Hidup',
        'alamat_ortu'    => trim($_POST['alamat_ortu'] ?? ''),
        'nama_wali'      => trim($_POST['nama_wali'] ?? ''),
        'alamat_wali'    => trim($_POST['alamat_wali'] ?? ''),
        'nomor_hp'       => trim($_POST['nomor_hp'] ?? '')
    ];

    // Update variabel form agar value tetap ada jika error
    $siswa = array_merge($siswa, $siswa_post);
    $pendidikan = array_merge($pendidikan, $pendidikan_post);
    $ortu = array_merge($ortu, $ortu_post);

    // === VALIDASI DASAR ===
    if (empty($siswa_post['nama_lengkap'])) $errors[] = 'Nama Lengkap wajib diisi.';
    if (empty($siswa_post['jenis_kelamin'])) $errors[] = 'Jenis Kelamin wajib dipilih.';
    if (empty($siswa_post['tempat_lahir'])) $errors[] = 'Tempat Lahir wajib diisi.';
    if (empty($siswa_post['tanggal_lahir'])) $errors[] = 'Tanggal Lahir wajib diisi.';
    if (empty($siswa_post['alamat'])) $errors[] = 'Alamat wajib diisi.';
    if (empty($siswa_post['minat_jurusan'])) $errors[] = 'Minat Jurusan wajib dipilih.';
    if (empty($pendidikan_post['nama_sekolah'])) $errors[] = 'Nama Sekolah Asal wajib diisi.';
    if (empty($ortu_post['nama_ayah'])) $errors[] = 'Nama Ayah wajib diisi.';
    if (empty($ortu_post['nama_ibu'])) $errors[] = 'Nama Ibu wajib diisi.';
    if (empty($ortu_post['nomor_hp'])) $errors[] = 'Nomor HP wajib diisi.';

    if (empty($errors)) {
        $koneksi->begin_transaction();
        try {
            // 1. SIMPAN/UPDATE data_siswa
            if ($id_siswa_db > 0) {
                $stmtS = $koneksi->prepare("UPDATE data_siswa SET nama_lengkap=?, jenis_kelamin=?, tempat_lahir=?, tanggal_lahir=?, nama_panggilan=?, alamat=?, desa=?, kecamatan=?, kabupaten=?, provinsi=?, jumlah_saudara=?, anak_ke=?, golongan_darah=?, minat_jurusan=?, id_gelombang=? WHERE id_siswa=?");
                $stmtS->bind_param("sssssssssssiiii", 
                    $siswa_post['nama_lengkap'], $siswa_post['jenis_kelamin'], $siswa_post['tempat_lahir'], 
                    $siswa_post['tanggal_lahir'], $siswa_post['nama_panggilan'], $siswa_post['alamat'], 
                    $siswa_post['desa'], $siswa_post['kecamatan'], $siswa_post['kabupaten'], $siswa_post['provinsi'], 
                    $siswa_post['jumlah_saudara'], $siswa_post['anak_ke'], $siswa_post['golongan_darah'], 
                    $siswa_post['minat_jurusan'], $siswa_post['id_gelombang'], $id_siswa_db
                );
                $stmtS->execute();
            } else {
                $stmtS = $koneksi->prepare("INSERT INTO data_siswa (nama_lengkap, nisn, jenis_kelamin, tempat_lahir, tanggal_lahir, nama_panggilan, alamat, desa, kecamatan, kabupaten, provinsi, jumlah_saudara, anak_ke, golongan_darah, status_verifikasi, id_gelombang, minat_jurusan) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
                $stmtS->bind_param("ssssssssssssiisii", 
                    $siswa_post['nama_lengkap'], $siswa_post['nisn'], $siswa_post['jenis_kelamin'], 
                    $siswa_post['tempat_lahir'], $siswa_post['tanggal_lahir'], $siswa_post['nama_panggilan'], 
                    $siswa_post['alamat'], $siswa_post['desa'], $siswa_post['kecamatan'], $siswa_post['kabupaten'], 
                    $siswa_post['provinsi'], $siswa_post['jumlah_saudara'], $siswa_post['anak_ke'], 
                    $siswa_post['golongan_darah'], $siswa_post['status_verifikasi'], $siswa_post['id_gelombang'], 
                    $siswa_post['minat_jurusan']
                );
                $stmtS->execute();
                $id_siswa_db = $koneksi->insert_id;
            }

            // 2. SIMPAN/UPDATE pendidikan_siswa
            $cekPend = $koneksi->query("SELECT id_pendidikan FROM pendidikan_siswa WHERE id_siswa = $id_siswa_db");
            if ($cekPend && $cekPend->num_rows > 0) {
                $stmtP = $koneksi->prepare("UPDATE pendidikan_siswa SET asal_sekolah=?, nama_sekolah=?, alamat_sekolah=?, no_ijazah_skhu=? WHERE id_siswa=?");
                $stmtP->bind_param("ssssi", $pendidikan_post['asal_sekolah'], $pendidikan_post['nama_sekolah'], $pendidikan_post['alamat_sekolah'], $pendidikan_post['no_ijazah_skhu'], $id_siswa_db);
            } else {
                $stmtP = $koneksi->prepare("INSERT INTO pendidikan_siswa (asal_sekolah, nama_sekolah, alamat_sekolah, no_ijazah_skhu, id_siswa) VALUES (?,?,?,?,?)");
                $stmtP->bind_param("ssssi", $pendidikan_post['asal_sekolah'], $pendidikan_post['nama_sekolah'], $pendidikan_post['alamat_sekolah'], $pendidikan_post['no_ijazah_skhu'], $id_siswa_db);
            }
            $stmtP->execute();

            // 3. SIMPAN/UPDATE data_orang_tua
            $cekOrtu = $koneksi->query("SELECT id_ortu FROM data_orang_tua WHERE id_siswa = $id_siswa_db");
            if ($cekOrtu && $cekOrtu->num_rows > 0) {
                $stmtO = $koneksi->prepare("UPDATE data_orang_tua SET nama_ayah=?, nik_ayah=?, pekerjaan_ayah=?, pendidikan_ayah=?, nama_ibu=?, nik_ibu=?, pekerjaan_ibu=?, pendidikan_ibu=?, status_ayah=?, status_ibu=?, alamat_ortu=?, nama_wali=?, alamat_wali=?, nomor_hp=? WHERE id_siswa=?");
                $stmtO->bind_param("sssssssssssssi", 
                    $ortu_post['nama_ayah'], $ortu_post['nik_ayah'], $ortu_post['pekerjaan_ayah'], $ortu_post['pendidikan_ayah'],
                    $ortu_post['nama_ibu'], $ortu_post['nik_ibu'], $ortu_post['pekerjaan_ibu'], $ortu_post['pendidikan_ibu'],
                    $ortu_post['status_ayah'], $ortu_post['status_ibu'], $ortu_post['alamat_ortu'],
                    $ortu_post['nama_wali'], $ortu_post['alamat_wali'], $ortu_post['nomor_hp'], $id_siswa_db
                );
            } else {
                $stmtO = $koneksi->prepare("INSERT INTO data_orang_tua (nama_ayah, nik_ayah, pekerjaan_ayah, pendidikan_ayah, nama_ibu, nik_ibu, pekerjaan_ibu, pendidikan_ibu, status_ayah, status_ibu, alamat_ortu, nama_wali, alamat_wali, nomor_hp, id_siswa) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
                $stmtO->bind_param("sssssssssssssii", 
                    $ortu_post['nama_ayah'], $ortu_post['nik_ayah'], $ortu_post['pekerjaan_ayah'], $ortu_post['pendidikan_ayah'],
                    $ortu_post['nama_ibu'], $ortu_post['nik_ibu'], $ortu_post['pekerjaan_ibu'], $ortu_post['pendidikan_ibu'],
                    $ortu_post['status_ayah'], $ortu_post['status_ibu'], $ortu_post['alamat_ortu'],
                    $ortu_post['nama_wali'], $ortu_post['alamat_wali'], $ortu_post['nomor_hp'], $id_siswa_db
                );
            }
            $stmtO->execute();

            // 4. PROSES UPLOAD BERKAS
            $berkas_post = [];
            $dir_map = [
                'scan_pas_foto' => 'uploads/scan_pas_foto/',
                'scan_kk'       => 'uploads/scan_kk/',
                'scan_ijazah'   => 'uploads/scan_ijazah/',
                'scan_skhu'     => 'uploads/scan_skhu/',
                'scan_kip'      => 'uploads/scan_kip/',
                'scan_ktp_ayah' => 'uploads/scan_ktp_ayah/',
                'scan_ktp_ibu'  => 'uploads/scan_ktp_ibu/',
                'scan_pkh'      => 'uploads/scan_pkh/'
            ];

            $allowed_ext = ['jpg', 'jpeg', 'png', 'pdf'];

            foreach ($dir_map as $field => $dir) {
                if (isset($_FILES[$field]) && $_FILES[$field]['error'] === UPLOAD_ERR_OK) {
                    $file_tmp  = $_FILES[$field]['tmp_name'];
                    $file_name = $_FILES[$field]['name'];
                    $file_size = $_FILES[$field]['size'];
                    
                    $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                    
                    if (!in_array($ext, $allowed_ext)) {
                        throw new Exception("Format file " . strtoupper(str_replace('scan_', '', $field)) . " harus JPG, PNG, atau PDF.");
                    }
                    if ($file_size > 2 * 1024 * 1024) { // 2MB Max
                        throw new Exception("Ukuran file " . strtoupper(str_replace('scan_', '', $field)) . " maksimal 2MB.");
                    }

                    // Buat folder jika belum ada
                    if (!is_dir($dir)) mkdir($dir, 0777, true);

                    $new_name = $nisn_siswa_login . '_' . str_replace('scan_', '', $field) . '_' . time() . '.' . $ext;
                    $destination = $dir . $new_name;

                    if (move_uploaded_file($file_tmp, $destination)) {
                        $berkas_post[$field] = $new_name;
                        
                        // Hapus file lama jika ada (saat update)
                        if (!empty($berkas[$field]) && file_exists($dir . $berkas[$field])) {
                            unlink($dir . $berkas[$field]);
                        }
                    }
                } else {
                    // Jika tidak upload baru, pakai nama file lama
                    $berkas_post[$field] = $berkas[$field] ?? '';
                }
            }

            // 5. SIMPAN/UPDATE berkas_siswa
            $cekBerkas = $koneksi->query("SELECT id_berkas FROM berkas_siswa WHERE id_siswa = $id_siswa_db");
            if ($cekBerkas && $cekBerkas->num_rows > 0) {
                $stmtB = $koneksi->prepare("UPDATE berkas_siswa SET scan_pas_foto=?, scan_kk=?, scan_ijazah=?, scan_skhu=?, scan_kip=?, scan_ktp_ayah=?, scan_ktp_ibu=?, scan_pkh=? WHERE id_siswa=?");
                $stmtB->bind_param("ssssssssi", 
                    $berkas_post['scan_pas_foto'], $berkas_post['scan_kk'], $berkas_post['scan_ijazah'], 
                    $berkas_post['scan_skhu'], $berkas_post['scan_kip'], $berkas_post['scan_ktp_ayah'], 
                    $berkas_post['scan_ktp_ibu'], $berkas_post['scan_pkh'], $id_siswa_db
                );
            } else {
                $stmtB = $koneksi->prepare("INSERT INTO berkas_siswa (scan_pas_foto, scan_kk, scan_ijazah, scan_skhu, scan_kip, scan_ktp_ayah, scan_ktp_ibu, scan_pkh, id_siswa) VALUES (?,?,?,?,?,?,?,?,?)");
                $stmtB->bind_param("ssssssssi", 
                    $berkas_post['scan_pas_foto'], $berkas_post['scan_kk'], $berkas_post['scan_ijazah'], 
                    $berkas_post['scan_skhu'], $berkas_post['scan_kip'], $berkas_post['scan_ktp_ayah'], 
                    $berkas_post['scan_ktp_ibu'], $berkas_post['scan_pkh'], $id_siswa_db
                );
            }
            $stmtB->execute();

            // COMMIT JIKA SEMUA SUKSES
            $koneksi->commit();
            
            $_SESSION['flash_sukses'] = 'Formulir pendaftaran berhasil disimpan! Lengkapi berkas jika belum terupload.';
            header("Location: beranda_siswa");
            exit;

        } catch (Exception $e) {
            $koneksi->rollback();
            $errors[] = $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Formulir Pendaftaran - SPMB</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.0.3/src/regular/style.css">
    <style>
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }
        :root {
            --bg: #F8FAFC; --card: #FFFFFF; --border: #E2E8F0;
            --fg: #1E293B; --muted: #64748B; --accent: #0284C7; --accent-hover: #0369A1;
            --danger: #EF4444; --success: #22C55E; --orange: #F97316;
        }
        body { font-family: 'Inter', sans-serif; background: var(--bg); color: var(--fg); min-height: 100vh; }
        
        /* HEADER */
        .top-bar { background: var(--card); border-bottom: 1px solid var(--border); padding: 16px 24px; display: flex; justify-content: space-between; align-items: center; }
        .top-bar h1 { font-size: 16px; font-weight: 800; color: var(--accent); }
        .top-bar a { font-size: 12px; color: var(--muted); text-decoration: none; font-weight: 600; display: flex; align-items: center; gap: 4px; }
        .top-bar a:hover { color: var(--accent); }

        /* WIZARD CONTAINER */
        .wizard-wrap { max-width: 800px; margin: 32px auto; padding: 0 16px; }
        
        /* STEP INDICATOR */
        .steps { display: flex; justify-content: space-between; margin-bottom: 32px; position: relative; }
        .steps::before { content: ''; position: absolute; top: 15px; left: 0; right: 0; height: 2px; background: var(--border); z-index: 0; }
        .step-item { text-align: center; position: relative; z-index: 1; flex: 1; }
        .step-circle { width: 32px; height: 32px; background: var(--border); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 14px; margin: 0 auto 8px; transition: all 0.3s; }
        .step-item.active .step-circle { background: var(--accent); box-shadow: 0 0 0 4px rgba(2,132,199,0.2); }
        .step-item.completed .step-circle { background: var(--success); }
        .step-label { font-size: 11px; font-weight: 600; color: var(--muted); }
        .step-item.active .step-label { color: var(--accent); }

        /* CARD & FORM */
        .form-card { background: var(--card); border: 1px solid var(--border); border-radius: 16px; padding: 32px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
        .form-step { display: none; animation: fadeIn 0.3s; }
        .form-step.active { display: block; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }

        .section-title { font-size: 18px; font-weight: 800; margin-bottom: 4px; color: var(--fg); }
        .section-sub { font-size: 13px; color: var(--muted); margin-bottom: 24px; padding-bottom: 16px; border-bottom: 1px solid var(--border); }

        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .form-group { display: flex; flex-direction: column; }
        .form-group.full { grid-column: span 2; }
        
        .form-label { font-size: 12px; font-weight: 600; color: var(--muted); margin-bottom: 6px; }
        .form-label .req { color: var(--danger); }
        
        .form-input, .form-select, .form-textarea {
            width: 100%; padding: 10px 14px; border: 1.5px solid var(--border); border-radius: 10px;
            font-family: inherit; font-size: 14px; color: var(--fg); background: var(--bg); transition: border 0.2s;
        }
        .form-input:focus, .form-select:focus, .form-textarea:focus { outline: none; border-color: var(--accent); background: white; box-shadow: 0 0 0 3px rgba(2,132,199,0.1); }
        .form-textarea { resize: vertical; min-height: 80px; }
        
        /* FILE UPLOAD */
        .file-upload { border: 2px dashed var(--border); border-radius: 10px; padding: 16px; text-align: center; cursor: pointer; transition: all 0.2s; position: relative; background: var(--bg); }
        .file-upload:hover { border-color: var(--accent); background: rgba(2,132,199,0.03); }
        .file-upload input { position: absolute; inset: 0; opacity: 0; cursor: pointer; }
        .file-upload i { font-size: 24px; color: var(--muted); margin-bottom: 4px; }
        .file-upload p { font-size: 12px; color: var(--muted); font-weight: 500; }
        .file-upload .file-name { font-size: 11px; color: var(--success); font-weight: 600; margin-top: 4px; }
        .existing-file { font-size: 11px; color: var(--orange); font-weight: 600; margin-top: 4px; }

        /* BUTTONS */
        .btn-nav { display: flex; justify-content: space-between; margin-top: 32px; padding-top: 24px; border-top: 1px solid var(--border); }
        .btn { padding: 12px 24px; border-radius: 10px; font-family: inherit; font-size: 14px; font-weight: 700; cursor: pointer; border: none; transition: all 0.2s; display: inline-flex; align-items: center; gap: 6px; }
        .btn-back { background: white; color: var(--muted); border: 1.5px solid var(--border); }
        .btn-back:hover { background: var(--bg); }
        .btn-next { background: var(--accent); color: white; margin-left: auto; }
        .btn-next:hover { background: var(--accent-hover); box-shadow: 0 4px 12px rgba(2,132,199,0.3); }
        .btn-submit { background: var(--success); color: white; margin-left: auto; }
        .btn-submit:hover { background: #16A34A; box-shadow: 0 4px 12px rgba(34,197,94,0.3); }

        /* ERROR BOX */
        .error-box { background: #FEF2F2; border: 1px solid #FECACA; color: #991B1B; padding: 16px; border-radius: 10px; margin-bottom: 24px; font-size: 13px; }

        @media (max-width: 640px) {
            .form-grid { grid-template-columns: 1fr; }
            .form-group.full { grid-column: span 1; }
            .form-card { padding: 20px; }
            .steps { gap: 4px; }
            .step-label { font-size: 9px; }
        }
    </style>
</head>
<body>

    <!-- Top Bar -->
    <div class="top-bar">
        <h1><i class="ph ph-scroll" style="font-size:20px;"></i> Formulir Pendaftaran Siswa Baru</h1>
        <a href="beranda_siswa"><i class="ph ph-arrow-left"></i> Kembali ke Beranda</a>
    </div>

    <div class="wizard-wrap">
        <!-- Step Indicator -->
        <div class="steps">
            <div class="step-item active" data-step="1">
                <div class="step-circle">1</div>
                <div class="step-label">Data Diri</div>
            </div>
            <div class="step-item" data-step="2">
                <div class="step-circle">2</div>
                <div class="step-label">Pendidikan</div>
            </div>
            <div class="step-item" data-step="3">
                <div class="step-circle">3</div>
                <div class="step-label">Orang Tua</div>
            </div>
            <div class="step-item" data-step="4">
                <div class="step-circle">4</div>
                <div class="step-label">Berkas</div>
            </div>
        </div>

        <!-- Error Box -->
        <?php if (!empty($errors)): ?>
            <div class="error-box">
                <strong>Terjadi Kesalahan:</strong><br>
                <?php foreach ($errors as $err): ?>
                    • <?= htmlspecialchars($err) ?><br>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="" enctype="multipart/form-data" id="formWizard">
            <div class="form-card">

                <!-- ==================== STEP 1: DATA DIRI ==================== -->
                <div class="form-step active" id="step1">
                    <div class="section-title">Data Diri Calon Siswa</div>
                    <div class="section-sub">Lengkapi informasi pribadi sesuai dengan akta kelahiran atau kartu identitas.</div>
                    
                    <div class="form-grid">
                        <div class="form-group full">
                            <label class="form-label">Nama Lengkap <span class="req">*</span></label>
                            <input type="text" name="nama_lengkap" class="form-input" value="<?= htmlspecialchars($siswa['nama_lengkap']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">NISN (Otomatis)</label>
                            <input type="text" class="form-input" value="<?= htmlspecialchars($siswa['nisn']) ?>" disabled>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Jenis Kelamin <span class="req">*</span></label>
                            <select name="jenis_kelamin" class="form-select" required>
                                <option value="">-- Pilih --</option>
                                <option value="Laki-laki" <?= $siswa['jenis_kelamin']=='Laki-laki'?'selected':'' ?>>Laki-laki</option>
                                <option value="Perempuan" <?= $siswa['jenis_kelamin']=='Perempuan'?'selected':'' ?>>Perempuan</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Tempat Lahir <span class="req">*</span></label>
                            <input type="text" name="tempat_lahir" class="form-input" value="<?= htmlspecialchars($siswa['tempat_lahir']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Tanggal Lahir <span class="req">*</span></label>
                            <input type="date" name="tanggal_lahir" class="form-input" value="<?= htmlspecialchars($siswa['tanggal_lahir']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Nama Panggilan</label>
                            <input type="text" name="nama_panggilan" class="form-input" value="<?= htmlspecialchars($siswa['nama_panggilan']) ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Golongan Darah</label>
                            <select name="golongan_darah" class="form-select">
                                <option value="">-- Pilih --</option>
                                <?php foreach(['A','B','AB','O'] as $gd): ?>
                                <option value="<?= $gd ?>" <?= $siswa['golongan_darah']==$gd?'selected':'' ?>><?= $gd ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group full">
                            <label class="form-label">Alamat Lengkap <span class="req">*</span></label>
                            <textarea name="alamat" class="form-textarea" required><?= htmlspecialchars($siswa['alamat']) ?></textarea>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Desa/Kelurahan</label>
                            <input type="text" name="desa" class="form-input" value="<?= htmlspecialchars($siswa['desa']) ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Kecamatan</label>
                            <input type="text" name="kecamatan" class="form-input" value="<?= htmlspecialchars($siswa['kecamatan']) ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Kabupaten/Kota</label>
                            <input type="text" name="kabupaten" class="form-input" value="<?= htmlspecialchars($siswa['kabupaten']) ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Provinsi</label>
                            <input type="text" name="provinsi" class="form-input" value="<?= htmlspecialchars($siswa['provinsi']) ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Jumlah Saudara</label>
                            <input type="number" name="jumlah_saudara" class="form-input" value="<?= htmlspecialchars($siswa['jumlah_saudara']) ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Anak Ke</label>
                            <input type="number" name="anak_ke" class="form-input" value="<?= htmlspecialchars($siswa['anak_ke']) ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Minat Jurusan <span class="req">*</span></label>
                            <select name="minat_jurusan" class="form-select" required>
                                <option value="">-- Pilih Jurusan --</option>
                                <?php foreach($jurusan_options as $j): ?>
                                <option value="<?= $j['id_jurusan'] ?>" <?= $siswa['minat_jurusan']==$j['id_jurusan']?'selected':'' ?>><?= htmlspecialchars($j['nama_jurusan']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <input type="hidden" name="id_gelombang" value="<?= $gelombang_aktif_id ?>">
                    </div>

                    <div class="btn-nav">
                        <div></div>
                        <button type="button" class="btn btn-next" onclick="nextStep()">Selanjutnya <i class="ph ph-arrow-right"></i></button>
                    </div>
                </div>

                <!-- ==================== STEP 2: PENDIDIKAN ==================== -->
                <div class="form-step" id="step2">
                    <div class="section-title">Riwayat Pendidikan</div>
                    <div class="section-sub">Data asal sekolah dan riwayat pendidikan sebelumnya.</div>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">Asal Sekolah (Jenjang)</label>
                            <select name="asal_sekolah" class="form-select">
                                <option value="">-- Pilih --</option>
                                <?php foreach(['SMP','MTs','Lainnya'] as $a): ?>
                                <option value="<?= $a ?>" <?= $pendidikan['asal_sekolah']==$a?'selected':'' ?>><?= $a ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Nama Sekolah <span class="req">*</span></label>
                            <input type="text" name="nama_sekolah" class="form-input" value="<?= htmlspecialchars($pendidikan['nama_sekolah']) ?>" required>
                        </div>
                        <div class="form-group full">
                            <label class="form-label">Alamat Sekolah</label>
                            <textarea name="alamat_sekolah" class="form-textarea"><?= htmlspecialchars($pendidikan['alamat_sekolah']) ?></textarea>
                        </div>
                        <div class="form-group full">
                            <label class="form-label">Nomor Ijazah / SKHU</label>
                            <input type="text" name="no_ijazah_skhu" class="form-input" value="<?= htmlspecialchars($pendidikan['no_ijazah_skhu']) ?>">
                        </div>
                    </div>

                    <div class="btn-nav">
                        <button type="button" class="btn btn-back" onclick="prevStep()"><i class="ph ph-arrow-left"></i> Kembali</button>
                        <button type="button" class="btn btn-next" onclick="nextStep()">Selanjutnya <i class="ph ph-arrow-right"></i></button>
                    </div>
                </div>

                <!-- ==================== STEP 3: ORANG TUA ==================== -->
                <div class="form-step" id="step3">
                    <div class="section-title">Data Orang Tua / Wali</div>
                    <div class="section-sub">Isi data ayah dan ibu kandung. Jika sudah meninggal, pilih status yang sesuai.</div>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">Nama Ayah <span class="req">*</span></label>
                            <input type="text" name="nama_ayah" class="form-input" value="<?= htmlspecialchars($ortu['nama_ayah']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">NIK Ayah</label>
                            <input type="text" name="nik_ayah" class="form-input" value="<?= htmlspecialchars($ortu['nik_ayah']) ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Pekerjaan Ayah</label>
                            <select name="pekerjaan_ayah" class="form-select">
                                <?php $pkj_ayah = ['Tidak Bekerja','Petani','Buruh','Pedagang','PNS','TNI/Polri','Wiraswasta','Lainnya']; ?>
                                <option value="">-- Pilih --</option>
                                <?php foreach($pkj_ayah as $p): ?>
                                <option value="<?= $p ?>" <?= $ortu['pekerjaan_ayah']==$p?'selected':'' ?>><?= $p ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Pendidikan Ayah</label>
                            <select name="pendidikan_ayah" class="form-select">
                                <?php $pddk = ['Tidak Sekolah','SD','SMP','SMA/SMK','D1','D2','D3','S1','S2','S3']; ?>
                                <option value="">-- Pilih --</option>
                                <?php foreach($pddk as $p): ?>
                                <option value="<?= $p ?>" <?= $ortu['pendidikan_ayah']==$p?'selected':'' ?>><?= $p ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Status Ayah</label>
                            <select name="status_ayah" class="form-select">
                                <option value="Masih Hidup" <?= $ortu['status_ayah']=='Masih Hidup'?'selected':'' ?>>Masih Hidup</option>
                                <option value="Sudah Meninggal" <?= $ortu['status_ayah']=='Sudah Meninggal'?'selected':'' ?>>Sudah Meninggal</option>
                            </select>
                        </div>
                        <div class="form-group" style="border-bottom: 1px solid var(--border); padding-bottom: 16px;">
                            <!-- Spacer -->
                        </div>

                        <div class="form-group">
                            <label class="form-label">Nama Ibu <span class="req">*</span></label>
                            <input type="text" name="nama_ibu" class="form-input" value="<?= htmlspecialchars($ortu['nama_ibu']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">NIK Ibu</label>
                            <input type="text" name="nik_ibu" class="form-input" value="<?= htmlspecialchars($ortu['nik_ibu']) ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Pekerjaan Ibu</label>
                            <select name="pekerjaan_ibu" class="form-select">
                                <?php $pkj_ibu = ['Tidak Bekerja','Ibu Rumah Tangga','Petani','Buruh','Pedagang','PNS','Wiraswasta','Lainnya']; ?>
                                <option value="">-- Pilih --</option>
                                <?php foreach($pkj_ibu as $p): ?>
                                <option value="<?= $p ?>" <?= $ortu['pekerjaan_ibu']==$p?'selected':'' ?>><?= $p ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Pendidikan Ibu</label>
                            <select name="pendidikan_ibu" class="form-select">
                                <option value="">-- Pilih --</option>
                                <?php foreach($pddk as $p): ?>
                                <option value="<?= $p ?>" <?= $ortu['pendidikan_ibu']==$p?'selected':'' ?>><?= $p ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Status Ibu</label>
                            <select name="status_ibu" class="form-select">
                                <option value="Masih Hidup" <?= $ortu['status_ibu']=='Masih Hidup'?'selected':'' ?>>Masih Hidup</option>
                                <option value="Sudah Meninggal" <?= $ortu['status_ibu']=='Sudah Meninggal'?'selected':'' ?>>Sudah Meninggal</option>
                            </select>
                        </div>
                        <div class="form-group full">
                            <label class="form-label">Alamat Orang Tua</label>
                            <textarea name="alamat_ortu" class="form-textarea"><?= htmlspecialchars($ortu['alamat_ortu']) ?></textarea>
                        </div>
                        <div class="form-group">
                            <label class="form-label">No. HP / WhatsApp <span class="req">*</span></label>
                            <input type="text" name="nomor_hp" class="form-input" value="<?= htmlspecialchars($ortu['nomor_hp']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Nama Wali (Opsional)</label>
                            <input type="text" name="nama_wali" class="form-input" value="<?= htmlspecialchars($ortu['nama_wali']) ?>">
                        </div>
                        <div class="form-group full">
                            <label class="form-label">Alamat Wali</label>
                            <input type="text" name="alamat_wali" class="form-input" value="<?= htmlspecialchars($ortu['alamat_wali']) ?>">
                        </div>
                    </div>

                    <div class="btn-nav">
                        <button type="button" class="btn btn-back" onclick="prevStep()"><i class="ph ph-arrow-left"></i> Kembali</button>
                        <button type="button" class="btn btn-next" onclick="nextStep()">Selanjutnya <i class="ph ph-arrow-right"></i></button>
                    </div>
                </div>

                <!-- ==================== STEP 4: BERKAS ==================== -->
                <div class="form-step" id="step4">
                    <div class="section-title">Unggah Berkas</div>
                    <div class="section-sub">Format file harus JPG, PNG, atau PDF. Ukuran maksimal tiap file adalah 2MB.</div>
                    
                    <div class="form-grid">
                        <?php 
                        $berkas_fields = [
                            'scan_pas_foto' => 'Pas Foto (3x4)',
                            'scan_kk' => 'Kartu Keluarga (KK)',
                            'scan_ijazah' => 'Ijazah/SKHU',
                            'scan_skhu' => 'Surat Keterangan Hasil Ujian',
                            'scan_kip' => 'Kartu Indonesia Pintar (KIP) - Opsional',
                            'scan_ktp_ayah' => 'KTP Ayah',
                            'scan_ktp_ibu' => 'KTP Ibu',
                            'scan_pkh' => 'Kartu PKH - Opsional'
                        ];
                        foreach($berkas_fields as $field => $label): 
                            $dir_map = [
                                'scan_pas_foto' => 'uploads/scan_pas_foto/',
                                'scan_kk' => 'uploads/scan_kk/',
                                'scan_ijazah' => 'uploads/scan_ijazah/',
                                'scan_skhu' => 'uploads/scan_skhu/',
                                'scan_kip' => 'uploads/scan_kip/',
                                'scan_ktp_ayah' => 'uploads/scan_ktp_ayah/',
                                'scan_ktp_ibu' => 'uploads/scan_ktp_ibu/',
                                'scan_pkh' => 'uploads/scan_pkh/'
                            ];
                            $dir = $dir_map[$field];
                            $existing_file = !empty($berkas[$field]) && file_exists($dir . $berkas[$field]);
                        ?>
                        <div class="form-group">
                            <label class="form-label"><?= $label ?></label>
                            <div class="file-upload" id="box_<?= $field ?>">
                                <input type="file" name="<?= $field ?>" accept=".jpg,.jpeg,.png,.pdf" onchange="previewFile(this, 'box_<?= $field ?>')">
                                <i class="ph ph-cloud-arrow-up"></i>
                                <p>Klik untuk pilih file</p>
                                <?php if($existing_file): ?>
                                    <div class="existing-file">✓ Terupload: <?= htmlspecialchars(basename($berkas[$field])) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="btn-nav">
                        <button type="button" class="btn btn-back" onclick="prevStep()"><i class="ph ph-arrow-left"></i> Kembali</button>
                        <button type="submit" class="btn btn-submit"><i class="ph ph-floppy-disk"></i> Simpan Formulir</button>
                    </div>
                </div>

            </div>
        </form>
    </div>

    <script>
        let currentStep = 1;
        const totalSteps = 4;

        function updateUI() {
            document.querySelectorAll('.form-step').forEach((el, idx) => {
                el.classList.toggle('active', idx + 1 === currentStep);
            });
            document.querySelectorAll('.step-item').forEach((el, idx) => {
                el.classList.remove('active', 'completed');
                if (idx + 1 === currentStep) el.classList.add('active');
                if (idx + 1 < currentStep) el.classList.add('completed');
            });
        }

        function nextStep() {
            if (currentStep < totalSteps) {
                currentStep++;
                updateUI();
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        }

        function prevStep() {
            if (currentStep > 1) {
                currentStep--;
                updateUI();
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        }

        function previewFile(input, boxId) {
            const box = document.getElementById(boxId);
            const fileName = input.files[0] ? input.files[0].name : '';
            
            // Hapus pesan file name lama jika ada
            const oldFn = box.querySelector('.file-name');
            if(oldFn) oldFn.remove();
            
            if (fileName) {
                const fnDiv = document.createElement('div');
                fnDiv.className = 'file-name';
                fnDiv.textContent = fileName;
                box.appendChild(fnDiv);
            }
        }
    </script>
</body>
</html>