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
// === EXPORT DATA (TAMBAHAN) ===
// ==========================================
if (isset($_GET['action']) && $_GET['action'] == 'export_csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="data_siswa_'.date('Y-m-d').'.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, array('ID', 'Nama Lengkap', 'NISN', 'JK', 'Tempat Lahir', 'Tanggal Lahir', 'Alamat', 'Gelombang', 'Jurusan', 'Status'));
    
    $query = $koneksi->query("SELECT ds.id_siswa, ds.nama_lengkap, ds.nisn, ds.jenis_kelamin, ds.tempat_lahir, ds.tanggal_lahir, ds.alamat, dg.nama_gelombang, dj.nama_jurusan, ds.status_verifikasi 
                              FROM data_siswa ds 
                              LEFT JOIN data_gelombang dg ON ds.id_gelombang=dg.id_gelombang 
                              LEFT JOIN data_jurusan dj ON ds.minat_jurusan=dj.id_jurusan 
                              ORDER BY ds.id_siswa ASC");
                              
    while ($row = $query->fetch_assoc()) {
        fputcsv($output, $row);
    }
    fclose($output);
    exit;
}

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
// === DATA SEKOLAH (UNTUK LOGO & INFOBAR) ===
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
// === FLAG AKSES BERDASARKAN LEVEL ===
// ==========================================
 $bolehCRUD  = in_array($levelUser, ['admin', 'panitia']);
 $bolehHapus = ($levelUser === 'admin');
 $bolehView  = true;

// ==========================================
// [FIX] AUTO-CREATE UPLOAD DIRECTORIES
// ==========================================
 $uploadDirs = ['uploads/scan_pas_foto','uploads/scan_kk','uploads/scan_ijazah','uploads/scan_skhu','uploads/scan_kip','uploads/scan_ktp_ayah','uploads/scan_ktp_ibu','uploads/scan_pkh'];
foreach ($uploadDirs as $dir) {
    if (!is_dir($dir)) mkdir($dir, 0777, true);
}

// ==========================================
// === FUNGSI UPLOAD GAMBAR ===
// ==========================================
function uploadFile($fileInput, $targetSubFolder) {
    if (!isset($_FILES[$fileInput]) || $_FILES[$fileInput]['error'] === 4) return null;
    
    $namaFile = $_FILES[$fileInput]['name'];
    $tmpName  = $_FILES[$fileInput]['tmp_name'];
    $ukuran   = $_FILES[$fileInput]['size'];
    $error    = $_FILES[$fileInput]['error'];

    if ($error !== UPLOAD_ERR_OK) {
        return $error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE 
            ? "File terlalu besar! Maks 2MB." 
            : "Error upload kode: $error";
    }
    
    $maxSize = 2 * 1024 * 1024;
    if ($ukuran > $maxSize) return "File terlalu besar! Maksimal 2MB.";
    
    $ekstensi = strtolower(pathinfo($namaFile, PATHINFO_EXTENSION));
    $allowed = ['jpg','jpeg','png','gif','pdf'];
    if (!in_array($ekstensi, $allowed)) return "Format file tidak didukung! Gunakan JPG, PNG, GIF, atau PDF.";
    
    $namaBaru = uniqid() . '_' . time() . '.' . $ekstensi;
    $path = "uploads/" . $targetSubFolder . "/" . $namaBaru; 
    
    if (move_uploaded_file($tmpName, $path)) {
        return $namaBaru;
    } else {
        return "Gagal upload! Cek folder permissions.";
    }
}

// ==========================================
// === PROTEKSI AKSES TIDAK SAH ===
// ==========================================
if (!$bolehCRUD && (isset($_POST['simpan_siswa']) || isset($_POST['edit_siswa']) || isset($_POST['simpan_pendidikan']) || isset($_POST['simpan_ortu']) || isset($_POST['simpan_berkas']))) {
    header("Location: data_siswa.php?akses=ditolak");
    exit;
}
if (!$bolehHapus && isset($_GET['hapus_siswa'])) {
    header("Location: data_siswa.php?akses=ditolak");
    exit;
}

// ==========================================
// === BULK DELETE (TAMBAHAN) ===
// ==========================================
if ($bolehHapus && isset($_POST['bulk_delete']) && !empty($_POST['selected_ids'])) {
    $selectedIds = $_POST['selected_ids'];
    $countDeleted = 0;
    
    foreach ($selectedIds as $id) {
        $id = (int)$id;
        // Hapus File
        $berkasRow = $koneksi->query("SELECT * FROM berkas_siswa WHERE id_siswa=$id");
        if ($berkasRow && $berkasRow->num_rows > 0) {
            $brk = $berkasRow->fetch_assoc();
            $fileFields = ['scan_pas_foto','scan_kk','scan_ijazah','scan_skhu','scan_kip','scan_ktp_ayah','scan_ktp_ibu','scan_pkh'];
            foreach ($fileFields as $fld) {
                if (!empty($brk[$fld])) {
                    $filePath = "uploads/$fld/" . $brk[$fld];
                    if (file_exists($filePath)) unlink($filePath);
                }
            }
        }
        // Hapus Database
        $koneksi->query("DELETE FROM pendidikan_siswa WHERE id_siswa=$id");
        $koneksi->query("DELETE FROM data_orang_tua WHERE id_siswa=$id");
        $koneksi->query("DELETE FROM berkas_siswa WHERE id_siswa=$id");
        $koneksi->query("DELETE FROM data_siswa WHERE id_siswa=$id");
        $countDeleted++;
    }
    $alert = "bulk_success";
}

// ==========================================
// === CRUD DATA SISWA (PRIBADI) - TAMBAH
// ==========================================
if ($bolehCRUD && isset($_POST['simpan_siswa'])) {
    $nama  = $koneksi->real_escape_string($_POST['nama_lengkap'] ?? '');
    $nisn  = $koneksi->real_escape_string($_POST['nisn'] ?? '');
    $jk    = $koneksi->real_escape_string($_POST['jenis_kelamin'] ?? 'Laki-laki');
    $tpl   = $koneksi->real_escape_string($_POST['tempat_lahir'] ?? '');
    $tgl   = $koneksi->real_escape_string($_POST['tanggal_lahir'] ?? '');
    $pang  = $koneksi->real_escape_string($_POST['nama_panggilan'] ?? '');
    $alamat= $koneksi->real_escape_string($_POST['alamat'] ?? '');
    $desa  = $koneksi->real_escape_string($_POST['desa'] ?? '');
    $kec   = $koneksi->real_escape_string($_POST['kecamatan'] ?? '');
    $kab   = $koneksi->real_escape_string($_POST['kabupaten'] ?? '');
    $prov  = $koneksi->real_escape_string($_POST['provinsi'] ?? '');
    $jml   = $koneksi->real_escape_string($_POST['jumlah_saudara'] ?? '');
    $anak  = (int)($_POST['anak_ke'] ?? 0);
    $goldar= $koneksi->real_escape_string($_POST['golongan_darah'] ?? '-');
    $status = $koneksi->real_escape_string($_POST['status_verifikasi'] ?? 'Belum');
    $catatan = $koneksi->real_escape_string($_POST['catatan_verifikasi'] ?? '');
    
    $gelombang = isset($_POST['id_gelombang']) && $_POST['id_gelombang'] !== '' ? (int)$_POST['id_gelombang'] : 0;
    $jurusan = isset($_POST['minat_jurusan']) && $_POST['minat_jurusan'] !== '' ? (int)$_POST['minat_jurusan'] : 0;

    if ($gelombang > 0) {
        $sql = "INSERT INTO data_siswa (nama_lengkap, nisn, jenis_kelamin, tempat_lahir, tanggal_lahir, nama_panggilan, alamat, desa, kecamatan, kabupaten, provinsi, jumlah_saudara, anak_ke, golongan_darah, status_verifikasi, catatan_verifikasi, id_gelombang, minat_jurusan) 
                VALUES ('$nama', '$nisn', '$jk', '$tpl', '$tgl', '$pang', '$alamat', '$desa', '$kec', '$kab', '$prov', '$jml', '$anak', '$goldar', '$status', '$catatan', $gelombang, $jurusan)";
        
        $q = $koneksi->query($sql);
        $alert = $q ? "siswa_success" : "siswa_error";
    } else {
        $alert = "gelombang_error";
    }
}

// ==========================================
// === CRUD DATA SISWA (PRIBADI) - EDIT
// ==========================================
if ($bolehCRUD && isset($_POST['edit_siswa'])) {
    $id    = (int)$_POST['id_siswa'];
    $nama  = $koneksi->real_escape_string($_POST['nama_lengkap'] ?? '');
    $nisn  = $koneksi->real_escape_string($_POST['nisn'] ?? '');
    $jk    = $koneksi->real_escape_string($_POST['jenis_kelamin'] ?? 'Laki-laki');
    $tpl   = $koneksi->real_escape_string($_POST['tempat_lahir'] ?? '');
    $tgl   = $koneksi->real_escape_string($_POST['tanggal_lahir'] ?? '');
    $pang  = $koneksi->real_escape_string($_POST['nama_panggilan'] ?? '');
    $alamat= $koneksi->real_escape_string($_POST['alamat'] ?? '');
    $desa  = $koneksi->real_escape_string($_POST['desa'] ?? '');
    $kec   = $koneksi->real_escape_string($_POST['kecamatan'] ?? '');
    $kab   = $koneksi->real_escape_string($_POST['kabupaten'] ?? '');
    $prov  = $koneksi->real_escape_string($_POST['provinsi'] ?? '');
    $jml   = $koneksi->real_escape_string($_POST['jumlah_saudara'] ?? '');
    $anak  = (int)($_POST['anak_ke'] ?? 0);
    $goldar= $koneksi->real_escape_string($_POST['golongan_darah'] ?? '-');
    $status = $koneksi->real_escape_string($_POST['status_verifikasi'] ?? 'Belum');
    $catatan = $koneksi->real_escape_string($_POST['catatan_verifikasi'] ?? '');
    
    $gelombang = isset($_POST['id_gelombang']) && $_POST['id_gelombang'] !== '' ? (int)$_POST['id_gelombang'] : 0;
    $jurusan = isset($_POST['minat_jurusan']) && $_POST['minat_jurusan'] !== '' ? (int)$_POST['minat_jurusan'] : 0;

    if ($gelombang > 0) {
        $sql = "UPDATE data_siswa SET nama_lengkap='$nama', nisn='$nisn', jenis_kelamin='$jk', tempat_lahir='$tpl', tanggal_lahir='$tgl', nama_panggilan='$pang', alamat='$alamat', desa='$desa', kecamatan='$kec', kabupaten='$kab', provinsi='$prov', jumlah_saudara='$jml', anak_ke='$anak', golongan_darah='$goldar', status_verifikasi='$status', catatan_verifikasi='$catatan', id_gelombang=$gelombang, minat_jurusan=$jurusan WHERE id_siswa=$id";
        
        $q = $koneksi->query($sql);
        $alert = $q ? "siswa_success" : "siswa_error";
    } else {
        $alert = "gelombang_error";
    }
}

if ($bolehHapus && isset($_GET['hapus_siswa'])) {
    $id = (int)$_GET['hapus_siswa'];
    
    $berkasRow = $koneksi->query("SELECT * FROM berkas_siswa WHERE id_siswa=$id");
    if ($berkasRow && $berkasRow->num_rows > 0) {
        $brk = $berkasRow->fetch_assoc();
        $fileFields = ['scan_pas_foto','scan_kk','scan_ijazah','scan_skhu','scan_kip','scan_ktp_ayah','scan_ktp_ibu','scan_pkh'];
        foreach ($fileFields as $fld) {
            if (!empty($brk[$fld])) {
                $filePath = "uploads/$fld/" . $brk[$fld];
                if (file_exists($filePath)) unlink($filePath);
            }
        }
    }
    
    $koneksi->query("DELETE FROM pendidikan_siswa WHERE id_siswa=$id");
    $koneksi->query("DELETE FROM data_orang_tua WHERE id_siswa=$id");
    $koneksi->query("DELETE FROM berkas_siswa WHERE id_siswa=$id");
    $koneksi->query("DELETE FROM data_siswa WHERE id_siswa=$id");
    $alert = "siswa_success";
}

// ==========================================
// === CRUD PENDIDIKAN SISWA ===
// ==========================================
if ($bolehCRUD && isset($_POST['simpan_pendidikan'])) {
    $ids  = (int)$_POST['id_siswa'];
    $asl  = $koneksi->real_escape_string($_POST['asal_sekolah']);
    $nmsk = $koneksi->real_escape_string($_POST['nama_sekolah']);
    $almt = $koneksi->real_escape_string($_POST['alamat_sekolah']);
    $ijz  = $koneksi->real_escape_string($_POST['no_ijazah_skhu']);
    
    $cek = $koneksi->query("SELECT id_pendidikan FROM pendidikan_siswa WHERE id_siswa=$ids");
    if($cek->num_rows > 0){
        $q = $koneksi->query("UPDATE pendidikan_siswa SET asal_sekolah='$asl', nama_sekolah='$nmsk', alamat_sekolah='$almt', no_ijazah_skhu='$ijz' WHERE id_siswa=$ids");
    } else {
        $q = $koneksi->query("INSERT INTO pendidikan_siswa (id_siswa, asal_sekolah, nama_sekolah, alamat_sekolah, no_ijazah_skhu) VALUES ($ids, '$asl', '$nmsk', '$almt', '$ijz')");
    }
    $alert = $q ? "pend_success" : "pend_error";
}

// ==========================================
// === CRUD ORANG TUA ===
// ==========================================
if ($bolehCRUD && isset($_POST['simpan_ortu'])) {
    $ids   = (int)$_POST['id_siswa'];
    $namaA = $koneksi->real_escape_string($_POST['nama_ayah']);
    $nikA  = $koneksi->real_escape_string($_POST['nik_ayah']);
    $pekA  = $koneksi->real_escape_string($_POST['pekerjaan_ayah']);
    $pendA = $koneksi->real_escape_string($_POST['pendidikan_ayah']);
    $namaI = $koneksi->real_escape_string($_POST['nama_ibu']);
    $pekI  = $koneksi->real_escape_string($_POST['pekerjaan_ibu']);
    $pendI = $koneksi->real_escape_string($_POST['pendidikan_ibu']);
    $nikI  = $koneksi->real_escape_string($_POST['nik_ibu']);
    $stA   = $koneksi->real_escape_string($_POST['status_ayah']);
    $stI   = $koneksi->real_escape_string($_POST['status_ibu']);
    $almt  = $koneksi->real_escape_string($_POST['alamat_ortu']);
    $wali  = $koneksi->real_escape_string($_POST['nama_wali']);
    $almtW = $koneksi->real_escape_string($_POST['alamat_wali']);
    $hp    = $koneksi->real_escape_string($_POST['nomor_hp']);

    $cek = $koneksi->query("SELECT id_ortu FROM data_orang_tua WHERE id_siswa=$ids");
    if($cek->num_rows > 0){
        $q = $koneksi->query("UPDATE data_orang_tua SET nama_ayah='$namaA', nik_ayah='$nikA', pekerjaan_ayah='$pekA', pendidikan_ayah='$pendA', nama_ibu='$namaI', pekerjaan_ibu='$pekI', pendidikan_ibu='$pendI', nik_ibu='$nikI', status_ayah='$stA', status_ibu='$stI', alamat_ortu='$almt', nama_wali='$wali', alamat_wali='$almtW', nomor_hp='$hp' WHERE id_siswa=$ids");
    } else {
        $q = $koneksi->query("INSERT INTO data_orang_tua (id_siswa, nama_ayah, nik_ayah, pekerjaan_ayah, pendidikan_ayah, nama_ibu, pekerjaan_ibu, pendidikan_ibu, nik_ibu, status_ayah, status_ibu, alamat_ortu, nama_wali, alamat_wali, nomor_hp) VALUES ($ids, '$namaA', '$nikA', '$pekA', '$pendA', '$namaI', '$pekI', '$pendI', '$nikI', '$stA', '$stI', '$almt', '$wali', '$almtW', '$hp')");
    }
    $alert = $q ? "ortu_success" : "ortu_error";
}

// ==========================================
// === CRUD BERKAS (UPLOAD) ===
// ==========================================
if ($bolehCRUD && isset($_POST['simpan_berkas'])) {
    $ids = (int)$_POST['id_siswa'];
    
    $uploads = [
        'scan_pas_foto' => 'scan_pas_foto',
        'scan_kk'       => 'scan_kk',
        'scan_ijazah'   => 'scan_ijazah',
        'scan_skhu'     => 'scan_skhu',
        'scan_kip'      => 'scan_kip',
        'scan_ktp_ayah' => 'scan_ktp_ayah',
        'scan_ktp_ibu'  => 'scan_ktp_ibu',
        'scan_pkh'      => 'scan_pkh'
    ];

    $sqlSet = [];
    $errorUpload = false;
    $errorMsg = '';
    $hasFile = false;

    foreach ($uploads as $input => $folder) {
        $result = uploadFile($input, $folder);
        if ($result) {
            if (!is_string($result) || (is_string($result) && strpos($result, ' ') === false && strpos($result, '!') === false && strpos($result, 'Error') === false && strpos($result, 'Maks') === false && strpos($result, 'Format') === false)) {
                $ext = pathinfo($result, PATHINFO_EXTENSION);
                if ($ext && in_array(strtolower($ext), ['jpg','jpeg','png','gif','pdf'])) {
                    $oldFile = $koneksi->query("SELECT $input FROM berkas_siswa WHERE id_siswa=$ids");
                    if ($oldFile && $oldFile->num_rows > 0) {
                        $oldName = $oldFile->fetch_assoc()[$input];
                        if (!empty($oldName)) {
                            $oldPath = "uploads/$folder/" . $oldName;
                            if (file_exists($oldPath)) unlink($oldPath);
                        }
                    }
                    $sqlSet[] = "$input = '$result'";
                    $hasFile = true;
                } else {
                    $errorUpload = true;
                    $errorMsg = $result;
                }
            } else {
                $errorUpload = true;
                $errorMsg = $result;
            }
        }
    }

    if (!$errorUpload && $hasFile) {
        $cek = $koneksi->query("SELECT id_berkas FROM berkas_siswa WHERE id_siswa=$ids");
        
        if($cek->num_rows > 0){
            $setString = implode(", ", $sqlSet);
            $q = $koneksi->query("UPDATE berkas_siswa SET $setString WHERE id_siswa=$ids");
        } else {
            $insertCols = ["id_siswa"];
            $insertVals = [$ids];
            
            foreach ($sqlSet as $setClause) {
                list($col, $val) = explode(" = ", $setClause, 2);
                $insertCols[] = trim($col);
                $insertVals[] = trim($val);
            }
            
            $colsString = implode(", ", $insertCols);
            $valsString = implode(", ", $insertVals);
            $q = $koneksi->query("INSERT INTO berkas_siswa ($colsString) VALUES ($valsString)");
        }
        $alert = $q ? "berkas_success" : "berkas_error";
    } elseif($errorUpload) {
        $alert = "berkas_error";
        $alertMsg = $errorMsg;
    } else {
        $alert = "berkas_nochange"; 
    }
}

// ==========================================
// HITUNG STATISTIK PER STATUS
// ==========================================
 $totalSiswa   = $koneksi->query("SELECT COUNT(*) as c FROM data_siswa")->fetch_assoc()['c'];
 $totalLulus   = $koneksi->query("SELECT COUNT(*) as c FROM data_siswa WHERE status_verifikasi='Lulus'")->fetch_assoc()['c'];
 $totalBelum   = $koneksi->query("SELECT COUNT(*) as c FROM data_siswa WHERE status_verifikasi='Belum'")->fetch_assoc()['c'];
 $totalDitolak = $koneksi->query("SELECT COUNT(*) as c FROM data_siswa WHERE status_verifikasi='Ditolak'")->fetch_assoc()['c'];

// ==========================================
// === LOGIKA PAGINATION (TAMBAHAN) ===
// ==========================================
 $halamanAktif = isset($_GET['halaman']) ? (int)$_GET['halaman'] : 1;
 $dataPerHalaman = 10;
 $mulai = ($halamanAktif > 1) ? ($halamanAktif * $dataPerHalaman) - $dataPerHalaman : 0;

 // Hitung total data untuk pagination
 $totalDataQuery = $koneksi->query("SELECT COUNT(*) as total FROM data_siswa");
 $totalData = $totalDataQuery->fetch_assoc()['total'];
 $totalHalaman = ceil($totalData / $dataPerHalaman);

// ==========================================
// === DATA NOTIFIKASI BARU (SISWA BARU) ===
// ==========================================
 // Mengambil 5 siswa terbaru dengan status Belum
 $dataSiswaBaru = $koneksi->query("SELECT ds.*, dg.nama_gelombang, dj.nama_jurusan 
                                 FROM data_siswa ds 
                                 LEFT JOIN data_gelombang dg ON ds.id_gelombang=dg.id_gelombang 
                                 LEFT JOIN data_jurusan dj ON ds.minat_jurusan=dj.id_jurusan 
                                 WHERE ds.status_verifikasi = 'Belum' 
                                 ORDER BY ds.id_siswa DESC LIMIT 5"); 
 $countSiswaBaru = $dataSiswaBaru ? $dataSiswaBaru->num_rows : 0;

// ==========================================
// === DATA UNTUK TAMPILAN (DENGAN LIMIT) ===
// ==========================================
 $dataSiswa     = $koneksi->query("SELECT ds.*, dg.nama_gelombang, dj.nama_jurusan 
                                    FROM data_siswa ds 
                                    LEFT JOIN data_gelombang dg ON ds.id_gelombang=dg.id_gelombang 
                                    LEFT JOIN data_jurusan dj ON ds.minat_jurusan=dj.id_jurusan 
                                    ORDER BY ds.id_siswa DESC LIMIT $mulai, $dataPerHalaman");
                                    
 $dataPendidikan= $koneksi->query("SELECT ps.*, ds.nama_lengkap FROM pendidikan_siswa ps LEFT JOIN data_siswa ds ON ps.id_siswa=ds.id_siswa ORDER BY ps.id_pendidikan DESC");
 $dataOrtu      = $koneksi->query("SELECT do.*, ds.nama_lengkap FROM data_orang_tua do LEFT JOIN data_siswa ds ON do.id_siswa=ds.id_siswa ORDER BY do.id_ortu DESC");
 $dataBerkas    = $koneksi->query("SELECT bs.*, ds.nama_lengkap FROM berkas_siswa bs LEFT JOIN data_siswa ds ON bs.id_siswa=ds.id_siswa ORDER BY bs.id_berkas DESC");

 $dropSiswaArr = [];
 $ds = $koneksi->query("SELECT id_siswa, nama_lengkap, nisn FROM data_siswa ORDER BY nama_lengkap ASC");
if ($ds) while($s = $ds->fetch_assoc()) $dropSiswaArr[] = $s;

 $dropGelombangArr = [];
 $dg = $koneksi->query("SELECT id_gelombang, nama_gelombang FROM data_gelombang ORDER BY id_gelombang ASC");
if ($dg) while($g = $dg->fetch_assoc()) $dropGelombangArr[] = $g;

 $dropJurusanArr = [];
 $dj = $koneksi->query("SELECT id_jurusan, nama_jurusan FROM data_jurusan ORDER BY id_jurusan ASC");
if ($dj) while($j = $dj->fetch_assoc()) $dropJurusanArr[] = $j;

// ==========================================
// AJAX ENDPOINTS
// ==========================================
if (isset($_GET['get_siswa'])) {
    header('Content-Type: application/json');
    $d = $koneksi->query("SELECT * FROM data_siswa WHERE id_siswa=".(int)$_GET['get_siswa']);
    echo $d->num_rows > 0 ? json_encode($d->fetch_assoc()) : json_encode(['error'=>'Not found']);
    exit;
}
if (isset($_GET['get_pendidikan'])) {
    header('Content-Type: application/json');
    $d = $koneksi->query("SELECT * FROM pendidikan_siswa WHERE id_siswa=".(int)$_GET['get_pendidikan']);
    echo $d->num_rows > 0 ? json_encode($d->fetch_assoc()) : json_encode(['empty'=>true]);
    exit;
}
if (isset($_GET['get_ortu'])) {
    header('Content-Type: application/json');
    $d = $koneksi->query("SELECT * FROM data_orang_tua WHERE id_siswa=".(int)$_GET['get_ortu']);
    echo $d->num_rows > 0 ? json_encode($d->fetch_assoc()) : json_encode(['empty'=>true]);
    exit;
}
if (isset($_GET['get_berkas'])) {
    header('Content-Type: application/json');
    $d = $koneksi->query("SELECT * FROM berkas_siswa WHERE id_siswa=".(int)$_GET['get_berkas']);
    echo $d->num_rows > 0 ? json_encode($d->fetch_assoc()) : json_encode(['empty'=>true]);
    exit;
}
if (isset($_GET['get_detail'])) {
    header('Content-Type: application/json');
    $id = (int)$_GET['get_detail'];
    $response = [];
    
    $s = $koneksi->query("SELECT ds.*, dg.nama_gelombang, dj.nama_jurusan FROM data_siswa ds LEFT JOIN data_gelombang dg ON ds.id_gelombang=dg.id_gelombang LEFT JOIN data_jurusan dj ON ds.minat_jurusan=dj.id_jurusan WHERE ds.id_siswa=$id");
    $response['siswa'] = $s->num_rows > 0 ? $s->fetch_assoc() : null;
    
    $p = $koneksi->query("SELECT * FROM pendidikan_siswa WHERE id_siswa=$id");
    $response['pendidikan'] = $p->num_rows > 0 ? $p->fetch_assoc() : null;
    
    $o = $koneksi->query("SELECT * FROM data_orang_tua WHERE id_siswa=$id");
    $response['ortu'] = $o->num_rows > 0 ? $o->fetch_assoc() : null;
    
    $b = $koneksi->query("SELECT * FROM berkas_siswa WHERE id_siswa=$id");
    $response['berkas'] = $b->num_rows > 0 ? $b->fetch_assoc() : null;
    
    echo json_encode($response);
    exit;
}

function getUserInitials($name) {
    $words = explode(' ', $name);
    $initials = '';
    foreach ($words as $w) { $initials .= strtoupper($w[0]); }
    return substr($initials, 0, 2);
}

// Helper Format Tanggal Indonesia
function formatTanggalIndo($dateStr) {
    if(empty($dateStr) || $dateStr == '0000-00-00') return '-';
    $bulan = array (1 => 'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember');
    $pecahkan = explode('-', $dateStr);
    return $pecahkan[2] . ' ' . $bulan[ (int)$pecahkan[1] ] . ' ' . $pecahkan[0];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Data Peserta - E-SPMB</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.0.3/src/regular/style.css">
    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.0.3/src/bold/style.css">
    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.0.3/src/fill/style.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        :root {
            --sidebar-w: 280px; --topbar-h: 56px; --infobar-h: 40px; --footer-h: 38px;
            --blue-900: #0B3D91; --blue-800: #0D47A1; --blue-700: #1565C0; --blue-600: #1976D2;
            --blue-500: #2196F3; --blue-400: #42A5F5; --blue-300: #64B5F6; --blue-200: #90CAF9;
            --blue-100: #BBDEFB; --blue-50: #E3F2FD; --bg-main: #EDF1F7; --card-bg: #FFFFFF;
            --text-dark: #172B4D; --text-body: #253858; --text-muted: #6B778C; --text-light: #8993A4;
            --border: #DFE1E6; --border-light: #EBECF0; --success: #00875A; --success-bg: #E3FCEF;
            --danger: #DE350B; --danger-bg: #FFEBE6; --warning: #FF991F; --warning-bg: #FFF7E6;
            --info: #0065FF; --info-bg: #DEEBFF; --radius-sm: 6px; --radius-md: 10px;
            --radius-lg: 14px; --shadow-sm: 0 1px 3px rgba(23,43,77,0.06); --shadow-md: 0 4px 14px rgba(23,43,77,0.08);
            --shadow-lg: 0 8px 28px rgba(23,43,77,0.12); --transition: 0.2s ease;
        }

        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif; background: var(--bg-main); color: var(--text-body); display: flex; height: 100vh; height: 100dvh; overflow: hidden; -webkit-font-smoothing: antialiased; -webkit-tap-highlight-color: transparent; }
        a { text-decoration: none; color: inherit; } button { font-family: inherit; cursor: pointer; border: none; background: none; } input, select, textarea { font-family: inherit; }
        
        .sidebar-overlay { display: none; position: fixed; inset: 0; background: rgba(6,16,31,0.55); backdrop-filter: blur(2px); z-index: 90; opacity: 0; transition: opacity 0.3s ease; }
        .sidebar-overlay.show { display: block; opacity: 1; }

        /* SIDEBAR */
        .sidebar { width: var(--sidebar-w); height: 100vh; height: 100dvh; background: #F8FAFD; display: flex; flex-direction: column; border-right: 1px solid var(--border-light); transition: transform 0.3s cubic-bezier(0.4,0,0.2,1); z-index: 100; flex-shrink: 0; }
        .sidebar-header { padding: 18px 16px 14px; border-bottom: 1px solid rgba(255,255,255,0.15); background: linear-gradient(135deg, #0B3D91 0%, #1565C0 60%, #1976D2 100%); flex-shrink: 0; }
        .sidebar-brand { display: flex; align-items: center; gap: 11px; }
        .logo-icon { width: 40px; height: 40px; background: linear-gradient(135deg, #FFD54F, #FFB300); border-radius: 10px; display: flex; align-items: center; justify-content: center; color: #0D47A1; font-weight: 800; font-size: 14px; box-shadow: 0 3px 12px rgba(255,179,0,0.35); flex-shrink: 0; overflow: hidden; }
        .sidebar-logo-img { height: 60px; width: auto; max-width: 110px; object-fit: contain; flex-shrink: 0; background: transparent; border-radius: 0; box-shadow: none; }
        .logo-text h1 { font-size: 16px; font-weight: 800; color: #FFF; letter-spacing: 0.5px; line-height: 1.2; }
        .logo-text .logo-sub { font-size: 9.5px; color: #90CAF9; font-weight: 500; letter-spacing: 0.3px; display: flex; align-items: center; gap: 6px; margin-top: 2px; }
        .logo-version { font-size: 7.5px; font-weight: 700; background: rgba(255,213,79,0.3); color: #FFD54F; padding: 1px 6px; border-radius: 3px; letter-spacing: 0.5px; }

        .sidebar-menu { flex: 1; overflow-y: auto; padding: 12px 10px; }
        .sidebar-menu::-webkit-scrollbar { width: 4px; } .sidebar-menu::-webkit-scrollbar-thumb { background: #D0D5DD; border-radius: 4px; }
        .menu-section { margin-bottom: 6px; }
        .menu-section-label { padding: 8px 12px 6px; font-size: 9px; text-transform: uppercase; letter-spacing: 1.2px; color: var(--text-light); font-weight: 700; }
        .menu-item { margin-bottom: 3px; }
        .menu-link { display: flex; align-items: center; padding: 10px 12px; font-size: 13px; font-weight: 500; color: var(--text-body); cursor: pointer; transition: all 0.15s ease; border-radius: 10px; position: relative; }
        .menu-link:hover { background: #FFFFFF; box-shadow: 0 1px 4px rgba(23,43,77,0.06); color: var(--text-dark); }
        .menu-link.active { background: linear-gradient(135deg, #0D47A1, #1565C0); color: #FFFFFF; box-shadow: 0 2px 10px rgba(13,71,161,0.25); font-weight: 600; }
        .menu-link i.menu-icon { width: 34px; height: 34px; margin-right: 10px; font-size: 17px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; border-radius: 8px; background: #EEF1F6; color: var(--blue-700); transition: all 0.15s ease; }
        .menu-link:hover i.menu-icon { background: #E3F2FD; color: var(--blue-800); }
        .menu-link.active i.menu-icon { background: rgba(255,255,255,0.18); color: #FFD54F; }
        .menu-link .menu-text { flex: 1; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .sidebar-footer { margin-top: auto; padding: 12px 14px; border-top: 1px solid var(--border-light); display: flex; align-items: center; gap: 10px; flex-shrink: 0; background: #FFFFFF; }
        .sidebar-footer .sf-avatar { width: 36px; height: 36px; border-radius: 10px; background: linear-gradient(135deg, #1565C0, #42A5F5); color: #FFF; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 12px; flex-shrink: 0; }
        .sidebar-footer .sf-info { flex: 1; min-width: 0; }
        .sidebar-footer .sf-name { font-size: 12.5px; font-weight: 700; color: var(--text-dark); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .sidebar-footer .sf-role { font-size: 10px; color: var(--text-muted); font-weight: 500; }
        .sidebar-footer .sf-logout { width: 34px; height: 34px; display: flex; align-items: center; justify-content: center; color: var(--text-light); font-size: 18px; transition: all var(--transition); border-radius: 8px; }
        .sidebar-footer .sf-logout:hover { color: #FF5252; background: #FFEBEE; }

        /* MAIN WRAPPER */
        .main-wrapper { flex: 1; display: flex; flex-direction: column; overflow: hidden; min-width: 0; }
        .infobar { height: var(--infobar-h); background: linear-gradient(90deg, #0B3D91, #0D47A1, #1565C0); display: flex; align-items: center; padding: 0 20px; gap: 16px; font-size: 11px; color: rgba(255,255,255,0.65); flex-shrink: 0; overflow-x: auto; white-space: nowrap; }
        .infobar::-webkit-scrollbar { display: none; }
        .infobar-item { display: flex; align-items: center; gap: 5px; }
        .infobar-item i { font-size: 13px; color: #FFD54F; }
        .infobar-item strong { color: #E3F2FD; font-weight: 600; }
        .infobar-divider { width: 1px; height: 16px; background: rgba(255,255,255,0.12); flex-shrink: 0; }
        .infobar-sync { margin-left: auto; display: flex; align-items: center; gap: 5px; color: #69F0AE; font-weight: 500; font-size: 11px; }
        .infobar-sync i { font-size: 13px; }

        .topbar { height: var(--topbar-h); background: var(--card-bg); padding: 0 16px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border); flex-shrink: 0; position: relative; z-index: 50; }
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

        /* CONTENT */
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
        .btn-warning { background: linear-gradient(135deg, #E65100, #F57C00); color: #FFF; padding: 8px 16px; border-radius: var(--radius-sm); font-weight: 600; font-size: 12.5px; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 2px 8px rgba(230,81,0,0.25); }
        .btn-warning:hover { transform: translateY(-1px); }

        /* STATS */
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 20px; }
        .stat-card { background: #fff; border: 1px solid var(--border-light); border-radius: var(--radius-md); padding: 16px; display: flex; align-items: center; gap: 12px; transition: all var(--transition); box-shadow: var(--shadow-sm); }
        .stat-card:hover { box-shadow: var(--shadow-md); transform: translateY(-2px); }
        .stat-icon { width: 42px; height: 42px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 18px; color: #fff; flex-shrink: 0; }
        .stat-label { font-size: 10px; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: .3px; }
        .stat-value { font-size: 1.3rem; font-weight: 800; color: var(--text-dark); line-height: 1.2; }

        /* CARDS */
        .card { border-radius: var(--radius-md); overflow: hidden; border: 1px solid var(--border-light); background: var(--card-bg); margin-bottom: 20px; }
        .card-header { padding: 14px 16px; display: flex; justify-content: space-between; align-items: center; }
        .card-header h3 { font-size: 13px; font-weight: 700; display: flex; align-items: center; gap: 7px; }
        .card-header h3 i { font-size: 15px; }
        .card.ch-blue .card-header { background: linear-gradient(135deg, #1565C0, #1E88E5); color: #FFF; }
        .card.ch-blue .card-header h3 i { color: #FFD54F; }
        .card-body { padding: 0; }
        
        /* NOTIFIKASI CARD */
        .notif-card { border: 1px solid #FF991F; background: #FFF7E6; }
        .notif-list { display: flex; flex-direction: column; }
        .notif-item { display: flex; align-items: center; justify-content: space-between; padding: 12px 16px; border-bottom: 1px solid rgba(0,0,0,0.05); }
        .notif-item:last-child { border-bottom: none; }
        .notif-left { display: flex; align-items: center; gap: 12px; }
        .notif-icon { width: 36px; height: 36px; border-radius: 50%; background: #FF991F; color: #fff; display: flex; align-items: center; justify-content: center; font-size: 18px; flex-shrink: 0; }
        .notif-info h4 { font-size: 13px; font-weight: 700; color: var(--text-dark); margin-bottom: 2px; }
        .notif-info p { font-size: 11px; color: var(--text-muted); }

        /* TABS */
        .nav-tabs-custom { display: flex; gap: 20px; border-bottom: 1px solid var(--border-light); padding: 0 20px; background: #fff; border-radius: var(--radius-md) var(--radius-md) 0 0; }
        .nav-tabs-custom .nav-link { padding: 12px 0; font-size: 13px; font-weight: 600; color: var(--text-muted); background: none; border: none; border-bottom: 2px solid transparent; transition: all .2s var(--transition); cursor: pointer; white-space: nowrap; }
        .nav-tabs-custom .nav-link:hover { color: var(--blue-500); }
        .nav-tabs-custom .nav-link.active { color: var(--blue-600); border-bottom-color: var(--blue-600); }

        .toolbar { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; padding: 16px; border-bottom: 1px solid var(--border-light); }
        .search-box { position: relative; flex: 1; min-width: 200px; max-width: 360px; }
        .search-box input { width: 100%; height: 38px; border: 1px solid var(--border); border-radius: var(--radius-sm); padding: 0 14px 0 38px; font-size: 13px; color: var(--text-body); background: #fff; outline: none; transition: all var(--transition); }
        .search-box input:focus { border-color: var(--blue-400); box-shadow: 0 0 0 3px rgba(33,150,243,0.12); }
        .search-box i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); font-size: 16px; color: var(--text-muted); }
        .filter-select { height: 38px; border: 1px solid var(--border); border-radius: var(--radius-sm); padding: 0 12px; font-size: 13px; color: var(--text-body); background: #fff; outline: none; }
        .count-label { font-size: 11px; color: var(--text-muted); font-weight: 500; white-space: nowrap; }

        /* PAGINATION - TAMBAHAN */
        .pagination-wrap { display: flex; justify-content: space-between; align-items: center; padding: 12px 16px; border-top: 1px solid var(--border-light); background: #F9FAFB; margin-top: 0; }
        .page-info { font-size: 12px; color: var(--text-muted); font-weight: 500; }
        .page-btn { padding: 6px 12px; border: 1px solid var(--border); background: #fff; border-radius: var(--radius-sm); font-size: 12px; font-weight: 600; color: var(--text-dark); cursor: pointer; transition: all 0.2s; display: inline-flex; align-items: center; gap: 6px; }
        .page-btn:hover:not(:disabled) { background: var(--blue-50); color: var(--blue-600); border-color: var(--blue-200); }
        .page-btn:disabled { opacity: 0.5; cursor: not-allowed; background: #f0f0f0; }
        .pagination-btns { display: flex; gap: 8px; }

        /* TABLE */
        .table-wrap { overflow-x: auto; -webkit-overflow-scrolling: touch; }
        .premium-table { width: 100%; border-collapse: collapse; min-width: 900px; }
        .premium-table th { text-align: left; font-size: 10px; color: var(--text-muted); font-weight: 700; text-transform: uppercase; letter-spacing: 0.4px; padding: 8px 10px; background: #F7F8FA; border-bottom: 2px solid var(--border-light); white-space: nowrap; }
        .premium-table td { padding: 10px; font-size: 12.5px; color: var(--text-body); border-bottom: 1px solid var(--border-light); vertical-align: middle; background: #fff; }
        .premium-table tr:last-child td { border-bottom: none; }
        .premium-table tr:hover td { background: #FAFBFC; }
        .td-bold { font-weight: 600; color: var(--text-dark); }

        /* PILLS */
        .pill { padding: 2px 9px; border-radius: 20px; font-size: 10.5px; font-weight: 600; display: inline-flex; align-items: center; gap: 4px; white-space: nowrap; }
        .pill-green { background: var(--success-bg); color: #006644; }
        .pill-blue { background: var(--info-bg); color: #0747A6; }
        .pill-red { background: var(--danger-bg); color: #BF2600; }
        .pill-gray { background: #F7F8FA; color: #475569; }
        .pill-purple { background: #F3F0FF; color: #5243AA; }
        .pill-orange { background: var(--warning-bg); color: #92400E; }

        /* ACTIONS */
        .act-btns { display: flex; gap: 4px; align-items: center; }
        .act-btn { width: 30px; height: 30px; border-radius: var(--radius-sm); display: flex; align-items: center; justify-content: center; font-size: 15px; transition: all var(--transition); border: 1px solid var(--border-light); background: var(--card-bg); color: var(--text-muted); cursor: pointer; }
        .act-btn:hover { transform: scale(1.08); }
        .act-btn.edit:hover { background: #FFF7E6; color: #B45309; border-color: #FFD54F; }
        .act-btn.del:hover { background: #FFEBE6; color: #DE350B; border-color: #FFCDD2; }
        .act-btn.detail:hover { background: #F3F0FF; color: #5243AA; border-color: #DFD8FD; }

        /* MOBILE CARDS */
        .mobile-cards { display: none; flex-direction: column; gap: 12px; padding: 16px; }
        .usr-card { background: var(--card-bg); border-radius: var(--radius-md); border: 1px solid var(--border-light); overflow: hidden; transition: all var(--transition); box-shadow: var(--shadow-sm); }
        .usr-card-top { padding: 14px; display: flex; gap: 12px; align-items: flex-start; }
        .usr-card-icon { width: 50px; height: 50px; display: flex; align-items: center; justify-content: center; font-size: 22px; flex-shrink: 0; overflow: hidden; border-radius: 12px; background: #F1F5F9; color: #475569; }
        .usr-card-info { flex: 1; min-width: 0; }
        .usr-card-name { font-size: 14px; font-weight: 700; color: var(--text-dark); line-height: 1.3; margin-bottom: 2px; }
        .usr-card-meta { font-size: 11px; color: var(--text-muted); font-weight: 500; font-feature-settings: 'tnum'; }
        .usr-card-actions { display: flex; border-top: 1px solid var(--border-light); }
        .usr-card-actions button { flex: 1; display: flex; align-items: center; justify-content: center; gap: 5px; padding: 10px 0; font-size: 10px; font-weight: 600; transition: all 0.12s var(--transition); border: none; background: none; cursor: pointer; color: var(--text-muted); }
        .usr-card-actions button:active { background: #F9FAFB; }

        /* FORMS & MODALS */
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .form-grid .fg-full { grid-column: 1 / -1; }
        .fg { display: flex; flex-direction: column; gap: 4px; }
        .fg label { font-size: 11px; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.3px; }
        .fg label .req { color: var(--danger); font-weight: 700; }
        .fg input, .fg select, .fg textarea { height: 38px; border: 1px solid var(--border); border-radius: var(--radius-sm); padding: 0 12px; font-size: 13px; color: var(--text-body); background: #FFF; transition: all var(--transition); outline: none; width: 100%; }
        .fg input:focus, .fg select:focus, .fg textarea:focus { border-color: var(--blue-400); box-shadow: 0 0 0 3px rgba(33,150,243,0.12); }
        .fg textarea { height: 70px; padding: 10px 12px; resize: vertical; }
        
        .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(6,16,31,0.6); backdrop-filter: blur(4px); z-index: 500; align-items: center; justify-content: center; padding: 20px; }
        .modal-overlay.show { display: flex; }
        .modal-box { background: var(--card-bg); border-radius: var(--radius-lg); max-width: 720px; width: 100%; max-height: 90vh; overflow-y: auto; box-shadow: 0 20px 60px rgba(0,0,0,0.25); animation: modalIn 0.25s ease; }
        @keyframes modalIn { from { opacity: 0; transform: scale(0.95) translateY(10px); } to { opacity: 1; transform: scale(1) translateY(0); } }
        .modal-header { padding: 16px 20px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border-light); position: sticky; top: 0; background: var(--card-bg); z-index: 1; }
        .modal-header h3 { font-size: 15px; font-weight: 700; color: var(--text-dark); display: flex; align-items: center; gap: 8px; }
        .modal-header h3 i { font-size: 18px; color: var(--blue-700); }
        .modal-close-btn { width: 32px; height: 32px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 18px; color: var(--text-muted); background: #F7F8FA; border: 1px solid var(--border-light); transition: all var(--transition); }
        .modal-close-btn:hover { background: #FFEBE6; color: var(--danger); border-color: #FFCDD2; }
        .modal-body { padding: 20px; }
        .modal-footer { padding: 14px 20px; display: flex; justify-content: flex-end; gap: 10px; border-top: 1px solid var(--border-light); position: sticky; bottom: 0; background: var(--card-bg); }

        /* ALERT */
        .alert { padding: 12px 16px; border-radius: 8px; font-size: 12.5px; font-weight: 500; display: flex; align-items: center; gap: 8px; margin-bottom: 16px; animation: alertIn 0.3s var(--transition); }
        .alert-success { background: #E3FCEF; color: #047857; border: 1px solid #A7F3D0; }
        .alert-error { background: #FFEBE6; color: #991B1B; border: 1px solid #FECACA; }
        .alert i { font-size: 18px; flex-shrink: 0; }
        @keyframes alertIn { from { opacity: 0; transform: translateY(-8px); } to { opacity: 1; transform: translateY(0); } }

        .empty-state { text-align: center; padding: 50px 20px; }
        .empty-state i { font-size: 56px; color: var(--border); margin-bottom: 14px; display: block; }
        .empty-state h4 { font-size: 16px; font-weight: 700; color: var(--text-dark); margin-bottom: 4px; }
        .empty-state p { font-size: 13px; color: var(--text-muted); }

        /* FOOTER */
        .app-footer { height: var(--footer-h); background: #F7F8FA; border-top: 1px solid var(--border-light); display: flex; align-items: center; justify-content: space-between; padding: 0 20px; font-size: 10px; color: var(--text-light); flex-shrink: 0; }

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
            .header-actions .btn-outline span { display: none; }
            .stats-grid { grid-template-columns: repeat(2, 1fr); gap: 10px; }
            .nav-tabs-custom { overflow-x: auto; padding: 0 14px; }
            .pagination-wrap { flex-direction: column; gap: 10px; text-align: center; }
        }
        @media (max-width: 480px) {
            .dashboard-content { padding: 10px; padding-bottom: 72px; }
            .app-footer { flex-direction: column; height: auto; padding: 6px 12px; gap: 2px; align-items: center; }
        }
    </style>
</head>
<body>
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

    <!-- SIDEBAR -->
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
            <div class="menu-section"><div class="menu-item"><a href="beranda" class="menu-link"><i class="ph ph-squares-four menu-icon"></i><span class="menu-text">Dashboard</span></a></div></div>
            
            <?php if (in_array($levelUser, ['admin'])): ?>
            <div class="menu-section">
                <div class="menu-section-label">Master Data</div>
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
                <div class="menu-item"><a href="user" class="menu-link"><i class="ph ph-users-three menu-icon"></i><span class="menu-text">Kelola User</span></a></div>
            </div>
            <?php endif; ?>

            <?php if (in_array($levelUser, ['admin', 'panitia', 'kepsek'])): ?>
            <div class="menu-section">
                <div class="menu-section-label">Data Peserta</div>
                <div class="menu-item"><a href="data_siswa" class="menu-link active"><i class="ph ph-student menu-icon"></i><span class="menu-text">Data Peserta</span></a></div>
                <?php if (in_array($levelUser, ['admin', 'panitia'])): ?>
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

    <!-- MAIN WRAPPER -->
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
                <div class="breadcrumb"><i class="ph ph-house"></i> E-SPMB <i class="ph ph-caret-right"></i> Data Peserta <i class="ph ph-caret-right"></i> <b>Data Peserta Didik</b></div>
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
                <div><h2>Data Peserta Didik</h2><p>Data Peserta &mdash; <span>Kelola data pendaftar PPDB</span></p></div>
                <div class="header-actions">
                    <button class="btn-outline" onclick="window.location.href=window.location.pathname"><i class="ph ph-arrows-clockwise"></i> <span>Segarkan</span></button>
                    <button class="btn-outline" onclick="exportData()"><i class="ph ph-file-csv"></i> <span>Format Data</span></button>
                    <?php if ($bolehCRUD): ?><button class="btn-primary" onclick="openModal('addModal')"><i class="ph ph-plus"></i> <span>Tambah Siswa</span></button><?php endif; ?>
                </div>
            </div>

            <?php if (isset($alert)): ?>
            <?php
                $isSuccess = (strpos($alert, 'success') !== false);
                $alertClass = $isSuccess ? 'success' : 'error';
                $alertIcon = $isSuccess ? 'ph-check-circle' : 'ph-warning-circle';
                $alertMsg = 'Operasi berhasil.';
                if($alert==='gelombang_error') $alertMsg = 'Gelombang wajib dipilih!';
                elseif($alert==='bulk_success') $alertMsg = 'Data siswa terpilih berhasil dihapus!';
                elseif(strpos($alert, 'error')!==false) $alertMsg = !empty($alertMsg) ? $alertMsg : 'Terjadi kesalahan sistem.';
            ?>
            <div class="alert alert-<?= $alertClass ?>"><i class="ph <?= $alertIcon ?>"></i><span><?= $alertMsg ?></span></div>
            <?php endif; ?>

            <!-- STATS -->
            <div class="stats-grid">
                <div class="stat-card"><div class="stat-icon" style="background:linear-gradient(135deg,#3b82f6,#2563eb);"><i class="ph ph-users"></i></div><div><div class="stat-label">Total Siswa</div><div class="stat-value"><?= $totalSiswa ?></div></div></div>
                <div class="stat-card"><div class="stat-icon" style="background:linear-gradient(135deg,#10b981,#059669);"><i class="ph ph-check-circle"></i></div><div><div class="stat-label">Lulus</div><div class="stat-value"><?= $totalLulus ?></div></div></div>
                <div class="stat-card"><div class="stat-icon" style="background:linear-gradient(135deg,#f59e0b,#d97706);"><i class="ph ph-clock"></i></div><div><div class="stat-label">Belum Verif</div><div class="stat-value"><?= $totalBelum ?></div></div></div>
                <div class="stat-card"><div class="stat-icon" style="background:linear-gradient(135deg,#ef4444,#dc2626);"><i class="ph ph-x-circle"></i></div><div><div class="stat-label">Ditolak</div><div class="stat-value"><?= $totalDitolak ?></div></div></div>
            </div>

            <!-- NOTIFIKASI: PENDAFTAR BARU (Hanya muncul jika ada) -->
            <?php if ($countSiswaBaru > 0): ?>
            <div class="card notif-card">
                <div class="card-header" style="background: transparent; padding: 10px 16px; border-bottom: 1px solid rgba(0,0,0,0.05);">
                    <h3 style="color: var(--text-dark);"><i class="ph ph-bell-ringing" style="color:#FF991F"></i> Ada <?= $countSiswaBaru ?> Pendaftaran Baru</h3>
                </div>
                <div class="notif-list">
                    <?php while($r=$dataSiswaBaru->fetch_assoc()): 
                        // Cek kolom created_at, jika kosong gunakan '-'
                        $tglDaftar = !empty($r['created_at']) ? formatTanggalIndo($r['created_at']) : 'Tanggal tidak tersedia';
                    ?>
                    <div class="notif-item">
                        <div class="notif-left">
                            <div class="notif-icon"><i class="ph ph-user-plus"></i></div>
                            <div class="notif-info">
                                <h4><?= htmlspecialchars($r['nama_lengkap']) ?></h4>
                                <p>Mendaftar pada tanggal: <strong><?= $tglDaftar ?></strong></p>
                            </div>
                        </div>
                        <div>
                            <!-- Tombol Verifikasi: Mengarah ke halaman verifikasi_data.php -->
                            <a href="verifikasi_data.php" class="btn-warning" style="padding: 6px 12px; font-size: 11px; text-decoration: none;">
                                <i class="ph ph-check-circle"></i> Verifikasi
                            </a>
                            <button class="btn-outline" onclick="viewDetail(<?= $r['id_siswa'] ?>)" style="padding: 6px 12px; font-size: 11px; margin-left: 5px;">Lihat</button>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- TABS CARD -->
            <div class="card ch-white" style="padding-top:0; overflow:hidden; display:flex; flex-direction:column;">
                <div class="nav-tabs-custom">
                    <button class="nav-link active" onclick="switchTab('tab1', this)">Data Pribadi</button>
                    <button class="nav-link" onclick="switchTab('tab2', this)">Pendidikan</button>
                    <button class="nav-link" onclick="switchTab('tab3', this)">Orang Tua</button>
                    <button class="nav-link" onclick="switchTab('tab4', this)">Berkas</button>
                </div>

                <!-- TAB 1: PRIBADI -->
                <div id="tab1" class="tab-content" style="flex:1; overflow:hidden; display:flex; flex-direction:column;">
                    <div class="toolbar">
                        <div class="search-box"><i class="ph ph-magnifying-glass"></i><input type="text" placeholder="Cari nama, NISN..." onkeyup="filterTable('tab1')" id="searchSiswa"></div>
                        <select class="filter-select" onchange="filterTable('tab1')" id="filterStatus"><option value="">Semua Status</option><option value="Lulus">Lulus</option><option value="Belum">Belum</option><option value="Ditolak">Ditolak</option></select>
                        <!-- Tombol Hapus Terpilih (Muncul jika ada checkbox dicentang) -->
                        <button id="btnBulkDelete" class="btn-danger" style="display:none;" onclick="confirmBulkDelete()"><i class="ph ph-trash"></i> Hapus Terpilih</button>
                        <span class="count-label" id="countSiswa"></span>
                    </div>
                    
                    <div class="table-wrap">
                        <table class="premium-table" id="tableSiswa">
                            <thead><tr>
                                <th style="width:40px;text-align:center"><input type="checkbox" id="checkAll" onclick="toggleCheckAll()"></th>
                                <th style="width:40px">No</th><th>Nama Lengkap</th><th>NISN</th><th>L/P</th><th>Gelombang</th><th>Jurusan</th><th>Status</th><th>Aksi</th>
                            </tr></thead>
                            <tbody>
                            <?php 
                                $no = $mulai + 1;
                                while($r=$dataSiswa->fetch_assoc()): 
                                $stClass = 'pill-gray';
                                if($r['status_verifikasi'] == 'Lulus') $stClass = 'pill-green';
                                if($r['status_verifikasi'] == 'Ditolak') $stClass = 'pill-red';
                                $jkClass = $r['jenis_kelamin']=='Laki-laki'?'pill-blue':'pill-purple';
                            ?>
                            <tr data-status="<?= htmlspecialchars($r['status_verifikasi']) ?>" data-search="<?= strtolower(htmlspecialchars($r['nama_lengkap'].' '.$r['nisn'].' '.$r['alamat'])) ?>">
                                <td style="text-align:center"><input type="checkbox" class="checkItem" value="<?= $r['id_siswa'] ?>" onclick="updateBulkBtn()"></td>
                                <td style="text-align:center;font-weight:600;color:var(--text-muted)"><?= $no++ ?></td>
                                <td><?= htmlspecialchars($r['nama_lengkap']) ?></td>
                                <td><?= htmlspecialchars($r['nisn']) ?></td>
                                <td><span class="pill <?= $jkClass ?>"><?= $r['jenis_kelamin']=='Laki-laki'?'L':'P' ?></span></td>
                                <td><?= htmlspecialchars($r['nama_gelombang']??'-') ?></td>
                                <td><?= htmlspecialchars($r['nama_jurusan']??'-') ?></td>
                                <td><span class="pill <?= $stClass ?>"><?= $r['status_verifikasi'] ?></span></td>
                                <td><div class="act-btns">
                                    <button class="act-btn detail" onclick="viewDetail(<?= $r['id_siswa'] ?>)" title="Detail"><i class="ph ph-eye"></i></button>
                                    <?php if($bolehCRUD): ?><button class="act-btn edit" onclick="editSiswa(<?= $r['id_siswa'] ?>)" title="Edit"><i class="ph ph-pencil-simple"></i></button><?php endif; ?>
                                    <?php if($bolehHapus): ?><button class="act-btn del" onclick="confirmHapus(<?= $r['id_siswa'] ?>, '<?= addslashes($r['nama_lengkap']) ?>')" title="Hapus"><i class="ph ph-trash-simple"></i></button><?php endif; ?>
                                </div></td>
                            </tr>
                            <?php endwhile; ?>
                            </tbody>
                        </table>
                        <?php if($dataSiswa->num_rows==0): ?><div class="empty-state"><i class="ph ph-student"></i><h4>Data Kosong</h4><p>Belum ada data siswa.</p></div><?php endif; ?>
                    </div>

                    <!-- PAGINATION AREA (Hanya muncul jika data > 10) -->
                    <?php if($totalData > 10): ?>
                    <div class="pagination-wrap">
                        <div class="page-info">Halaman <?= $halamanAktif ?> dari <?= $totalHalaman ?> (Total <?= $totalData ?> Data)</div>
                        <div class="pagination-btns">
                            <button class="page-btn" onclick="window.location.href='?halaman=<?= $halamanAktif - 1 ?>'" <?= $halamanAktif == 1 ? 'disabled' : '' ?>>
                                <i class="ph ph-caret-left"></i> Sebelumnya
                            </button>
                            <button class="page-btn" onclick="window.location.href='?halaman=<?= $halamanAktif + 1 ?>'" <?= $halamanAktif == $totalHalaman ? 'disabled' : '' ?>>
                                Selanjutnya <i class="ph ph-caret-right"></i>
                            </button>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- MOBILE CARDS TAB 1 -->
                    <div class="mobile-cards" id="mobileTab1">
                        <?php 
                        $dataSiswa->data_seek(0);
                        while($r=$dataSiswa->fetch_assoc()): 
                            $stClass = 'pill-green'; if($r['status_verifikasi']!='Lulus') $stClass = ($r['status_verifikasi']=='Ditolak'?'pill-red':'pill-gray');
                        ?>
                        <div class="usr-card">
                            <div class="usr-card-top">
                                <div class="usr-card-icon"><i class="ph ph-student"></i></div>
                                <div class="usr-card-info"><div class="usr-card-name"><?= htmlspecialchars($r['nama_lengkap']) ?></div><div class="usr-card-meta"><?= htmlspecialchars($r['nisn']) ?></div></div>
                            </div>
                            <div style="padding:0 14px 8px;display:flex;gap:6px;flex-wrap:wrap">
                                <span class="pill <?= $stClass ?>"><?= $r['status_verifikasi'] ?></span>
                                <span class="pill pill-purple"><?= htmlspecialchars($r['nama_gelombang']??'-') ?></span>
                            </div>
                            <div class="usr-card-actions">
                                <button onclick="viewDetail(<?= $r['id_siswa'] ?>)" style="color:#5243AA"><i class="ph ph-eye"></i></button>
                                <?php if($bolehCRUD): ?><button onclick="editSiswa(<?= $r['id_siswa'] ?>)" style="color:#B45309"><i class="ph ph-pencil-simple"></i></button><?php endif; ?>
                                <?php if($bolehHapus): ?><button onclick="confirmHapus(<?= $r['id_siswa'] ?>, '<?= addslashes($r['nama_lengkap']) ?>')" style="color:#DE350B"><i class="ph ph-trash-simple"></i></button><?php endif; ?>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                </div>

                <!-- TAB 2: PENDIDIKAN -->
                <div id="tab2" class="tab-content" style="flex:1; overflow:hidden; display:none; flex-direction:column;">
                    <div class="toolbar">
                        <div class="search-box"><i class="ph ph-magnifying-glass"></i><input type="text" placeholder="Cari nama sekolah..." onkeyup="filterTable('tab2')" id="searchPend"></div>
                        <?php if ($bolehCRUD): ?><button class="btn-primary" onclick="openModal('pendModal')"><i class="ph ph-plus"></i> Input</button><?php endif; ?>
                    </div>
                    <div class="table-wrap">
                        <table class="premium-table" id="tablePend">
                            <thead><tr><th>No</th><th>Nama Siswa</th><th>Asal Sekolah</th><th>Nama Sekolah</th><th>Aksi</th></tr></thead>
                            <tbody>
                            <?php $no=1; while($r=$dataPendidikan->fetch_assoc()): ?>
                            <tr data-search="<?= strtolower(htmlspecialchars($r['nama_lengkap'].' '.$r['asal_sekolah'])) ?>">
                                <td><?= $no++ ?></td><td><?= htmlspecialchars($r['nama_lengkap']) ?></td><td><?= htmlspecialchars($r['asal_sekolah']) ?></td><td><?= htmlspecialchars($r['nama_sekolah']) ?></td>
                                <td><?php if($bolehCRUD): ?><button class="act-btn edit" onclick="editPendidikan(<?= $r['id_siswa'] ?>)"><i class="ph ph-pencil-simple"></i></button><?php endif; ?></td>
                            </tr>
                            <?php endwhile; ?>
                            </tbody>
                        </table>
                        <?php if($dataPendidikan->num_rows==0): ?><div class="empty-state"><i class="ph ph-student"></i><h4>Data Kosong</h4></div><?php endif; ?>
                    </div>
                </div>

                <!-- TAB 3: ORTU -->
                <div id="tab3" class="tab-content" style="flex:1; overflow:hidden; display:none; flex-direction:column;">
                    <div class="toolbar">
                        <div class="search-box"><i class="ph ph-magnifying-glass"></i><input type="text" placeholder="Cari nama ayah/ibu..." onkeyup="filterTable('tab3')" id="searchOrtu"></div>
                        <?php if ($bolehCRUD): ?><button class="btn-primary" onclick="openModal('ortuModal')"><i class="ph ph-plus"></i> Input</button><?php endif; ?>
                    </div>
                    <div class="table-wrap">
                        <table class="premium-table" id="tableOrtu">
                            <thead><tr><th>No</th><th>Nama Siswa</th><th>Nama Ayah</th><th>Nama Ibu</th><th>No HP</th><th>Aksi</th></tr></thead>
                            <tbody>
                            <?php $no=1; while($r=$dataOrtu->fetch_assoc()): ?>
                            <tr data-search="<?= strtolower(htmlspecialchars($r['nama_lengkap'].' '.$r['nama_ayah'].' '.$r['nama_ibu'])) ?>">
                                <td><?= $no++ ?></td><td><?= htmlspecialchars($r['nama_lengkap']) ?></td><td><?= htmlspecialchars($r['nama_ayah']) ?></td><td><?= htmlspecialchars($r['nama_ibu']) ?></td><td><?= htmlspecialchars($r['nomor_hp']) ?></td>
                                <td><?php if($bolehCRUD): ?><button class="act-btn edit" onclick="editOrtu(<?= $r['id_siswa'] ?>)"><i class="ph ph-pencil-simple"></i></button><?php endif; ?></td>
                            </tr>
                            <?php endwhile; ?>
                            </tbody>
                        </table>
                        <?php if($dataOrtu->num_rows==0): ?><div class="empty-state"><i class="ph ph-users-three"></i><h4>Data Kosong</h4></div><?php endif; ?>
                    </div>
                </div>

                <!-- TAB 4: BERKAS -->
                <div id="tab4" class="tab-content" style="flex:1; overflow:hidden; display:none; flex-direction:column;">
                    <div class="toolbar">
                        <div class="search-box"><i class="ph ph-magnifying-glass"></i><input type="text" placeholder="Cari nama siswa..." onkeyup="filterTable('tab4')" id="searchBerkas"></div>
                        <?php if ($bolehCRUD): ?><button class="btn-primary" onclick="openModal('berkasModal')"><i class="ph ph-upload-simple"></i> Upload</button><?php endif; ?>
                    </div>
                    <div class="table-wrap">
                        <table class="premium-table" id="tableBerkas">
                            <thead><tr><th>No</th><th>Nama Siswa</th><th>Foto</th><th>KK</th><th>Ijazah</th><th>Aksi</th></tr></thead>
                            <tbody>
                            <?php $no=1; while($r=$dataBerkas->fetch_assoc()): ?>
                            <tr data-search="<?= strtolower(htmlspecialchars($r['nama_lengkap'])) ?>">
                                <td><?= $no++ ?></td><td><?= htmlspecialchars($r['nama_lengkap']) ?></td>
                                <td><?= $r['scan_pas_foto'] ? '<i class="ph ph-check-circle" style="color:#10b981"></i>' : '<i class="ph ph-x-circle" style="color:#ef4444"></i>' ?></td>
                                <td><?= $r['scan_kk'] ? '<i class="ph ph-check-circle" style="color:#10b981"></i>' : '<i class="ph ph-x-circle" style="color:#ef4444"></i>' ?></td>
                                <td><?= $r['scan_ijazah'] ? '<i class="ph ph-check-circle" style="color:#10b981"></i>' : '<i class="ph ph-x-circle" style="color:#ef4444"></i>' ?></td>
                                <td><?php if($bolehCRUD): ?><button class="act-btn edit" onclick="editBerkas(<?= $r['id_siswa'] ?>)"><i class="ph ph-pencil-simple"></i></button><?php endif; ?></td>
                            </tr>
                            <?php endwhile; ?>
                            </tbody>
                        </table>
                        <?php if($dataBerkas->num_rows==0): ?><div class="empty-state"><i class="ph ph-files"></i><h4>Data Kosong</h4></div><?php endif; ?>
                    </div>
                </div>
            </div>
        </section>

        <footer class="app-footer">
            <div class="footer-left"><span style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis">Hak Cipta &copy; <?= date('Y') ?> Panitia PPDB</span></div>
            <div class="footer-right"><span style="color:var(--success);font-weight:600;display:flex;align-items:center;gap:4px"><i class="ph-fill ph-shield-check" style="font-size:12px"></i> Terlindungi</span><span style="font-weight:600;color:var(--text-muted);margin-left:12px">E-SPMB v2.0</span></div>
        </footer>
    </div>
</div>

<!-- FORM BULK DELETE HIDDEN -->
<form id="bulkDeleteForm" method="POST" style="display:none">
    <input type="hidden" name="bulk_delete" value="1">
    <input type="hidden" name="selected_ids" id="bulkIdsInput">
</form>

<!-- MODAL ADD/EDIT SISWA -->
<div class="modal-overlay" id="addModal">
    <div class="modal-box">
        <div class="modal-header">
            <h3 id="judulSiswa"><i class="ph ph-user-plus"></i> Tambah Siswa</h3>
            <button class="modal-close-btn" onclick="closeModal('addModal')"><i class="ph ph-x"></i></button>
        </div>
        <form method="POST" action="" id="formSiswa">
            <input type="hidden" name="id_siswa" id="s_id">
            <div class="modal-body">
                <div class="form-grid">
                    <!-- === Data Identitas === -->
                    <div class="fg fg-full"><label>Nama Lengkap <span class="req">*</span></label><input type="text" name="nama_lengkap" id="s_nama" required></div>
                    <div class="fg"><label>Nama Panggilan</label><input type="text" name="nama_panggilan" id="s_panggilan"></div>
                    <div class="fg"><label>NISN <span class="req">*</span></label><input type="text" name="nisn" id="s_nisn" required pattern="[0-9]{10}"></div>
                    <div class="fg"><label>Jenis Kelamin <span class="req">*</span></label>
                        <select name="jenis_kelamin" id="s_jk" required>
                            <option value="Laki-laki">Laki-laki</option>
                            <option value="Perempuan">Perempuan</option>
                        </select>
                    </div>
                    <div class="fg"><label>Tempat Lahir</label><input type="text" name="tempat_lahir" id="s_tpl"></div>
                    <div class="fg"><label>Tanggal Lahir</label><input type="date" name="tanggal_lahir" id="s_tgl"></div>
                    <div class="fg"><label>Gol. Darah</label>
                        <select name="golongan_darah" id="s_goldar">
                            <option value="-">-</option>
                            <option value="A">A</option>
                            <option value="B">B</option>
                            <option value="AB">AB</option>
                            <option value="O">O</option>
                        </select>
                    </div>
                    <div class="fg"><label>Jumlah Saudara</label><input type="number" name="jumlah_saudara" id="s_saudara" min="0"></div>
                    <div class="fg"><label>Anak Ke</label><input type="number" name="anak_ke" id="s_anakke" min="1"></div>

                    <!-- === Alamat === -->
                    <div class="fg fg-full"><label>Alamat Lengkap</label><textarea name="alamat" id="s_alamat"></textarea></div>
                    <div class="fg"><label>Desa/Kelurahan</label><input type="text" name="desa" id="s_desa"></div>
                    <div class="fg"><label>Kecamatan</label><input type="text" name="kecamatan" id="s_kec"></div>
                    <div class="fg"><label>Kabupaten/Kota</label><input type="text" name="kabupaten" id="s_kab"></div>
                    <div class="fg"><label>Provinsi</label><input type="text" name="provinsi" id="s_prov"></div>

                    <!-- === PPDB === -->
                    <div class="fg"><label>Gelombang <span class="req">*</span></label>
                        <select name="id_gelombang" id="s_gelombang" required>
                            <option value="">-- Pilih --</option>
                            <?php foreach($dropGelombangArr as $g): ?>
                            <option value="<?= $g['id_gelombang'] ?>"><?= htmlspecialchars($g['nama_gelombang']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="fg"><label>Jurusan</label>
                        <select name="minat_jurusan" id="s_jurusan">
                            <option value="">-- Pilih --</option>
                            <?php foreach($dropJurusanArr as $j): ?>
                            <option value="<?= $j['id_jurusan'] ?>"><?= htmlspecialchars($j['nama_jurusan']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="fg"><label>Status Verifikasi</label>
                        <select name="status_verifikasi" id="s_status">
                            <option value="Belum">Belum</option>
                            <option value="Lulus">Lulus</option>
                            <option value="Ditolak">Ditolak</option>
                        </select>
                    </div>
                    <div class="fg fg-full"><label>Catatan</label><textarea name="catatan_verifikasi" id="s_catatan"></textarea></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-outline" onclick="closeModal('addModal')">Batal</button>
                <button type="submit" name="simpan_siswa" id="s_btn" class="btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL PENDIDIKAN -->
<div class="modal-overlay" id="pendModal">
    <div class="modal-box">
        <div class="modal-header"><h3><i class="ph ph-graduation-cap"></i> Data Pendidikan</h3><button class="modal-close-btn" onclick="closeModal('pendModal')"><i class="ph ph-x"></i></button></div>
        <form method="POST" action="">
            <div class="modal-body">
                <div class="form-grid">
                    <div class="fg fg-full"><label>Siswa <span class="req">*</span></label><select name="id_siswa" id="pend_id_siswa" required><option value="">-- Pilih --</option><?php foreach($dropSiswaArr as $s):?><option value="<?= $s['id_siswa'] ?>"><?= htmlspecialchars($s['nama_lengkap']) ?></option><?php endforeach; ?></select></div>
                    <div class="fg fg-full"><label>Asal Sekolah</label><input type="text" name="asal_sekolah" id="pend_asal"></div>
                    <div class="fg fg-full"><label>Nama Sekolah</label><input type="text" name="nama_sekolah" id="pend_nama"></div>
                    <div class="fg fg-full"><label>No Ijazah/SKHU</label><input type="text" name="no_ijazah_skhu" id="pend_ijazah"></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn-outline" onclick="closeModal('pendModal')">Batal</button><button type="submit" name="simpan_pendidikan" class="btn-primary">Simpan</button></div>
        </form>
    </div>
</div>

<!-- MODAL ORTU -->
<div class="modal-overlay" id="ortuModal">
    <div class="modal-box">
        <div class="modal-header"><h3><i class="ph ph-users-three"></i> Data Orang Tua</h3><button class="modal-close-btn" onclick="closeModal('ortuModal')"><i class="ph ph-x"></i></button></div>
        <form method="POST" action="">
            <div class="modal-body">
                <div class="form-grid">
                    <div class="fg fg-full"><label>Siswa <span class="req">*</span></label><select name="id_siswa" id="ortu_id_siswa" required><option value="">-- Pilih --</option><?php foreach($dropSiswaArr as $s):?><option value="<?= $s['id_siswa'] ?>"><?= htmlspecialchars($s['nama_lengkap']) ?></option><?php endforeach; ?></select></div>
                    <div class="fg fg-full" style="border-top:1px solid var(--border-light); padding-top:10px; font-weight:600; color:var(--text-dark);">Data Ayah</div>
                    <div class="fg"><label>Nama Ayah</label><input type="text" name="nama_ayah" id="ortu_nama_ayah"></div>
                    <div class="fg"><label>NIK Ayah</label><input type="text" name="nik_ayah" id="ortu_nik_ayah"></div>
                    <div class="fg fg-full" style="border-top:1px solid var(--border-light); padding-top:10px; font-weight:600; color:var(--text-dark);">Data Ibu</div>
                    <div class="fg"><label>Nama Ibu</label><input type="text" name="nama_ibu" id="ortu_nama_ibu"></div>
                    <div class="fg"><label>NIK Ibu</label><input type="text" name="nik_ibu" id="ortu_nik_ibu"></div>
                    <div class="fg fg-full" style="border-top:1px solid var(--border-light); padding-top:10px; font-weight:600; color:var(--text-dark);">Wali & Kontak</div>
                    <div class="fg fg-full"><label>Alamat</label><textarea name="alamat_ortu" id="ortu_alamat"></textarea></div>
                    <div class="fg"><label>Nama Wali</label><input type="text" name="nama_wali" id="ortu_wali"></div>
                    <div class="fg"><label>No HP</label><input type="text" name="nomor_hp" id="ortu_hp"></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn-outline" onclick="closeModal('ortuModal')">Batal</button><button type="submit" name="simpan_ortu" class="btn-primary">Simpan</button></div>
        </form>
    </div>
</div>

<!-- MODAL BERKAS -->
<div class="modal-overlay" id="berkasModal">
    <div class="modal-box">
        <div class="modal-header"><h3><i class="ph ph-files"></i> Upload Berkas</h3><button class="modal-close-btn" onclick="closeModal('berkasModal')"><i class="ph ph-x"></i></button></div>
        <form method="POST" action="" enctype="multipart/form-data">
            <div class="modal-body">
                <div class="form-grid">
                    <div class="fg fg-full"><label>Siswa <span class="req">*</span></label><select name="id_siswa" id="berkas_id_siswa" required><option value="">-- Pilih --</option><?php foreach($dropSiswaArr as $s):?><option value="<?= $s['id_siswa'] ?>"><?= htmlspecialchars($s['nama_lengkap']) ?></option><?php endforeach; ?></select></div>
                    <div class="fg"><label>Pas Foto</label><input type="file" name="scan_pas_foto"></div>
                    <div class="fg"><label>Kartu Keluarga</label><input type="file" name="scan_kk"></div>
                    <div class="fg"><label>Ijazah</label><input type="file" name="scan_ijazah"></div>
                    <div class="fg"><label>SKHU</label><input type="file" name="scan_skhu"></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn-outline" onclick="closeModal('berkasModal')">Batal</button><button type="submit" name="simpan_berkas" class="btn-primary">Upload</button></div>
        </form>
    </div>
</div>

<!-- MODAL DETAIL -->
<div class="modal-overlay" id="detailModal">
    <div class="modal-box" style="max-width:800px">
        <div class="modal-header"><h3><i class="ph ph-identification-card"></i> Detail Siswa</h3><button class="modal-close-btn" onclick="closeModal('detailModal')"><i class="ph ph-x"></i></button></div>
        <div class="modal-body" id="detailContent"></div>
        <div class="modal-footer"><button type="button" class="btn-primary" onclick="closeModal('detailModal')">Tutup</button></div>
    </div>
</div>

<!-- MODAL HAPUS -->
<div class="modal-overlay" id="deleteModal">
    <div class="modal-box" style="max-width:440px">
        <div class="modal-header"><h3><i class="ph ph-warning" style="color:#DE350B"></i> Konfirmasi Hapus</h3><button class="modal-close-btn" onclick="closeModal('deleteModal')"><i class="ph ph-x"></i></button></div>
        <div style="text-align:center;padding:30px 24px">
            <div style="width:64px;height:64px;border-radius:50%;background:#FFEBE6;display:flex;align-items:center;justify-content:center;font-size:32px;color:#DE350B;margin:0 auto 16px;border:2px solid #FECACA"><i class="ph ph-trash-simple"></i></div>
            <h3 style="font-size:17px;font-weight:700;color:var(--text-dark);margin-bottom:6px">Hapus Data?</h3>
            <p style="color:var(--text-muted);font-size:13px">Data tidak dapat dikembalikan.</p>
            <p style="font-weight:700;color:var(--text-dark)" id="delName"></p>
        </div>
        <form method="GET" action=""><input type="hidden" name="hapus_siswa" id="delId">
            <div style="padding:16px 24px;display:flex;justify-content:center;gap:14px;border-top:1px solid var(--border-light)">
                <button type="button" class="btn-outline" onclick="closeModal('deleteModal')">Batal</button>
                <button type="submit" class="btn-danger">Ya, Hapus</button>
            </div>
        </form>
    </div>
</div>

<script>
// SIDEBAR & UI
function toggleSidebar(){document.getElementById('sidebar').classList.toggle('open');document.getElementById('sidebarOverlay').classList.toggle('show')}
function toggleFullscreen(){if(!document.fullscreenElement)document.documentElement.requestFullscreen().catch(function(){});else document.exitFullscreen()}

function openModal(id){document.getElementById(id).classList.add('show');document.body.style.overflow='hidden'}
function closeModal(id){document.getElementById(id).classList.remove('show');document.body.style.overflow=''}
document.querySelectorAll('.modal-overlay').forEach(function(ov){ov.addEventListener('click',function(e){if(e.target===ov){ov.classList.remove('show');document.body.style.overflow=''}})});

// TABS LOGIC
function switchTab(tabId, btn) {
    document.querySelectorAll('.tab-content').forEach(el => el.style.display = 'none');
    document.getElementById(tabId).style.display = 'flex';
    document.querySelectorAll('.nav-link').forEach(el => el.classList.remove('active'));
    btn.classList.add('active');
}

// FILTER TABLE LOGIC
function filterTable(type) {
    let input, filter, table, tr, i, txtValue;
    let statusFilter = "";
    
    if(type==='tab1') {
        input = document.getElementById('searchSiswa');
        statusFilter = document.getElementById('filterStatus').value;
        table = document.getElementById('tableSiswa');
    } else if(type==='tab2') {
        input = document.getElementById('searchPend');
        table = document.getElementById('tablePend');
    } else if(type==='tab3') {
        input = document.getElementById('searchOrtu');
        table = document.getElementById('tableOrtu');
    } else {
        input = document.getElementById('searchBerkas');
        table = document.getElementById('tableBerkas');
    }

    filter = input.value.toUpperCase();
    tr = table.getElementsByTagName("tr");
    let visibleCount = 0;

    for (i = 1; i < tr.length; i++) {
        let show = false;
        // Search logic
        let searchAttr = tr[i].getAttribute("data-search");
        if (searchAttr) {
            if (searchAttr.toUpperCase().indexOf(filter) > -1) show = true;
        }
        
        // Status Filter Logic (Tab 1 Only)
        if(type==='tab1' && statusFilter!=="") {
            let rowStatus = tr[i].getAttribute("data-status");
            if(rowStatus !== statusFilter) show = false;
        }

        if (show) {
            tr[i].style.display = "";
            visibleCount++;
        } else {
            tr[i].style.display = "none";
        }
    }
    
    let countEl = document.getElementById('countSiswa');
    if(countEl) countEl.innerText = visibleCount + " Data";
}

// BULK ACTIONS LOGIC (TAMBAHAN)
function toggleCheckAll() {
    const checkAll = document.getElementById('checkAll');
    const checkboxes = document.querySelectorAll('.checkItem');
    checkboxes.forEach(cb => cb.checked = checkAll.checked);
    updateBulkBtn();
}

function updateBulkBtn() {
    const checkedBoxes = document.querySelectorAll('.checkItem:checked');
    const btn = document.getElementById('btnBulkDelete');
    if (checkedBoxes.length > 0) {
        btn.style.display = 'inline-flex';
        btn.innerHTML = '<i class="ph ph-trash"></i> Hapus Terpilih ('+checkedBoxes.length+')';
    } else {
        btn.style.display = 'none';
    }
}

function confirmBulkDelete() {
    const checkedBoxes = document.querySelectorAll('.checkItem:checked');
    let ids = [];
    checkedBoxes.forEach(cb => ids.push(cb.value));
    
    Swal.fire({
        title: 'Hapus Banyak Data?',
        text: "Anda akan menghapus " + ids.length + " data siswa. Data tidak dapat dikembalikan!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#DE350B',
        cancelButtonColor: '#172B4D',
        confirmButtonText: 'Ya, Hapus Semua!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            document.getElementById('bulkIdsInput').value = JSON.stringify(ids);
            document.getElementById('bulkDeleteForm').submit();
        }
    });
}

function exportData() {
    window.location.href = 'data_siswa.php?action=export_csv';
}

// CRUD JS
function confirmHapus(id, nama) {
    document.getElementById('delId').value = id;
    document.getElementById('delName').textContent = nama;
    openModal('deleteModal');
}

<?php if ($bolehCRUD): ?>
function editSiswa(id){
    Swal.fire({title:'Memuat...',didOpen:()=>Swal.showLoading()});
    fetch(`data_siswa.php?get_siswa=${id}`).then(r=>r.json()).then(d=>{
        Swal.close();
        if(d.error) return Swal.fire('Gagal',d.error,'error');
        document.getElementById('s_id').value = d.id_siswa;
        document.getElementById('s_nama').value = d.nama_lengkap || '';
        document.getElementById('s_panggilan').value = d.nama_panggilan || '';
        document.getElementById('s_nisn').value = d.nisn || '';
        document.getElementById('s_jk').value = d.jenis_kelamin || 'Laki-laki';
        document.getElementById('s_tpl').value = d.tempat_lahir || '';
        document.getElementById('s_tgl').value = d.tanggal_lahir || '';
        document.getElementById('s_goldar').value = d.golongan_darah || '-';
        document.getElementById('s_saudara').value = d.jumlah_saudara || '';
        document.getElementById('s_anakke').value = d.anak_ke || '';
        document.getElementById('s_alamat').value = d.alamat || '';
        document.getElementById('s_desa').value = d.desa || '';
        document.getElementById('s_kec').value = d.kecamatan || '';
        document.getElementById('s_kab').value = d.kabupaten || '';
        document.getElementById('s_prov').value = d.provinsi || '';
        document.getElementById('s_gelombang').value = d.id_gelombang || '';
        document.getElementById('s_jurusan').value = d.minat_jurusan || '';
        document.getElementById('s_status').value = d.status_verifikasi || 'Belum';
        document.getElementById('s_catatan').value = d.catatan_verifikasi || '';
        document.getElementById('judulSiswa').innerHTML = '<i class="ph ph-pencil-simple"></i> Edit Siswa';
        document.getElementById('s_btn').name = 'edit_siswa';
        openModal('addModal');
    }).catch(()=>Swal.close());
}

// Reset modal on close for add/edit
document.querySelector('#addModal .modal-close-btn').onclick = function(){
    document.getElementById('formSiswa').reset();
    document.getElementById('s_id').value = '';
    document.getElementById('judulSiswa').innerHTML = '<i class="ph ph-user-plus"></i> Tambah Siswa';
    document.getElementById('s_btn').name = 'simpan_siswa';
};

function editPendidikan(id){
    Swal.fire({title:'Memuat...',didOpen:()=>Swal.showLoading()});
    fetch(`data_siswa.php?get_pendidikan=${id}`).then(r=>r.json()).then(d=>{
        Swal.close();
        document.getElementById('pend_id_siswa').value=id;
        if(d.empty){document.getElementById('pend_asal').value='';document.getElementById('pend_nama').value='';document.getElementById('pend_ijazah').value='';
        }else{document.getElementById('pend_asal').value=d.asal_sekolah;document.getElementById('pend_nama').value=d.nama_sekolah;document.getElementById('pend_ijazah').value=d.no_ijazah_skhu;}
        openModal('pendModal');
    }).catch(()=>Swal.close());
}

function editOrtu(id){
    Swal.fire({title:'Memuat...',didOpen:()=>Swal.showLoading()});
    fetch(`data_siswa.php?get_ortu=${id}`).then(r=>r.json()).then(d=>{
        Swal.close();
        document.getElementById('ortu_id_siswa').value=id;
        if(d.empty){ 
             document.getElementById('ortu_nama_ayah').value='';document.getElementById('ortu_nama_ibu').value='';document.getElementById('ortu_hp').value='';
             document.getElementById('ortu_alamat').value='';document.getElementById('ortu_wali').value='';
        } else { 
            document.getElementById('ortu_nama_ayah').value=d.nama_ayah;document.getElementById('ortu_nik_ayah').value=d.nik_ayah;
            document.getElementById('ortu_nama_ibu').value=d.nama_ibu;document.getElementById('ortu_nik_ibu').value=d.nik_ibu;
            document.getElementById('ortu_alamat').value=d.alamat_ortu;
            document.getElementById('ortu_wali').value=d.nama_wali;document.getElementById('ortu_hp').value=d.nomor_hp;
        }
        openModal('ortuModal');
    }).catch(()=>Swal.close());
}

function editBerkas(id){
    document.getElementById('berkas_id_siswa').value=id;openModal('berkasModal');
}
<?php endif; ?>

function viewDetail(id) {
    openModal('detailModal');
    document.getElementById('detailContent').innerHTML = '<div style="text-align:center;padding:40px"><div style="font-size:20px;color:var(--blue-500);"><i class="ph ph-spinner" style="animation: spin 1s linear infinite;"></i></div></div>';
    fetch(`data_siswa.php?get_detail=${id}`).then(r=>r.json()).then(data=>{
        const s=data.siswa, p=data.pendidikan, o=data.ortu, b=data.berkas;
        if(!s){document.getElementById('detailContent').innerHTML='<div class="empty-state"><i class="ph ph-warning-circle"></i><h4>Data tidak ditemukan</h4></div>';return;}
        
        let html = `<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
            <div style="grid-column:1/-1;font-weight:700;padding-bottom:8px;border-bottom:1px solid var(--border-light);margin-bottom:10px;color:var(--blue-700)">Data Pribadi</div>
            <div><small style="color:var(--text-muted)">Nama</small><div style="font-weight:600">${s.nama_lengkap||''}</div></div>
            <div><small style="color:var(--text-muted)">NISN</small><div style="font-weight:600">${s.nisn||''}</div></div>
            <div><small style="color:var(--text-muted)">TTL</small><div style="font-weight:600">${s.tempat_lahir||''}, ${s.tanggal_lahir||''}</div></div>
            <div><small style="color:var(--text-muted)">Jenis Kelamin</small><div style="font-weight:600">${s.jenis_kelamin||''}</div></div>
            <div><small style="color:var(--text-muted)">Gol. Darah</small><div style="font-weight:600">${s.golongan_darah||'-'}</div></div>
            <div><small style="color:var(--text-muted)">Jumlah Saudara</small><div style="font-weight:600">${s.jumlah_saudara||'-'}</div></div>
            <div><small style="color:var(--text-muted)">Anak Ke</small><div style="font-weight:600">${s.anak_ke||'-'}</div></div>
            <div style="grid-column:1/-1"><small style="color:var(--text-muted)">Alamat</small><div style="font-weight:600">${s.alamat||''}, ${s.desa||''}, ${s.kecamatan||''}, ${s.kabupaten||''}, ${s.provinsi||''}</div></div>
            <div><small style="color:var(--text-muted)">Status</small><div>${s.status_verifikasi||'Belum'}</div></div>
            <div><small style="color:var(--text-muted)">Catatan</small><div>${s.catatan_verifikasi||'-'}</div></div>
        </div>`;
        
        if(o){
            html += `<div style="grid-column:1/-1;font-weight:700;padding-bottom:8px;border-bottom:1px solid var(--border-light);margin:10px 0;color:var(--blue-700)">Orang Tua</div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
                <div><small style="color:var(--text-muted)">Ayah</small><div style="font-weight:600">${o.nama_ayah||''}</div></div>
                <div><small style="color:var(--text-muted)">Ibu</small><div style="font-weight:600">${o.nama_ibu||''}</div></div>
                <div style="grid-column:1/-1"><small style="color:var(--text-muted)">No HP</small><div style="font-weight:600">${o.nomor_hp||'-'}</div></div>
            </div>`;
        }
        if(b){
             html += `<div style="grid-column:1/-1;font-weight:700;padding-bottom:8px;border-bottom:1px solid var(--border-light);margin:10px 0;color:var(--blue-700)">Berkas</div>
             <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px">
                <div><small style="color:var(--text-muted)">Foto</small><div>${b.scan_pas_foto?'<i class="ph ph-check" style="color:#10b981"></i> Ada':'<i class="ph ph-x" style="color:#ef4444"></i> Tidak'}</div></div>
                <div><small style="color:var(--text-muted)">KK</small><div>${b.scan_kk?'<i class="ph ph-check" style="color:#10b981"></i> Ada':'<i class="ph ph-x" style="color:#ef4444"></i> Tidak'}</div></div>
                <div><small style="color:var(--text-muted)">Ijazah</small><div>${b.scan_ijazah?'<i class="ph ph-check" style="color:#10b981"></i> Ada':'<i class="ph ph-x" style="color:#ef4444"></i> Tidak'}</div></div>
             </div>`;
        }
        html += `</div>`;
        document.getElementById('detailContent').innerHTML = html;
    }).catch(()=>document.getElementById('detailContent').innerHTML='<div class="empty-state"><i class="ph ph-warning"></i><h4>Error Loading</h4></div>');
}

document.addEventListener('keydown',function(e){
    if(e.key==='Escape'){
        document.querySelectorAll('.modal-overlay.show').forEach(function(m){m.classList.remove('show')});
        document.body.style.overflow='';
        document.getElementById('sidebar').classList.remove('open');
        document.getElementById('sidebarOverlay').classList.remove('show');
    }
});

<?php if (isset($alert)): ?>
    <?php 
        $isSuccess = (strpos($alert, 'success') !== false);
        $swalIcon = $isSuccess ? 'success' : 'error';
        $swalTitle = $isSuccess ? 'Berhasil!' : 'Gagal!';
        $swalText = ($alert==='gelombang_error') ? 'Gelombang wajib dipilih!' : (empty($alertMsg) ? 'Operasi berhasil.' : $alertMsg);
        $swalColor = $isSuccess ? '#1565C0' : '#E53E3E';
    ?>
    Swal.fire({
        icon: '<?= $swalIcon ?>',
        title: '<?= $swalTitle ?>',
        text: <?= json_encode($swalText) ?>,
        confirmButtonColor: '<?= $swalColor ?>',
        timer: 3000,
        timerProgressBar: true
    }).then(function() {
        window.history.replaceState({}, document.title, window.location.pathname);
    });
<?php endif; ?>
</script>
</body>
</html>