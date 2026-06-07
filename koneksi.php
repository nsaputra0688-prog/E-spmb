<?php
// === KONFIGURASI DATABASE ===
$host     = "127.0.0.1";
$user     = "root";       // default XAMPP
$password = "";           // default kosong
$database = "e_spmb";

// === MEMBUAT KONEKSI ===
$koneksi = new mysqli($host, $user, $password, $database);

// === CEK KONEKSI ===
if ($koneksi->connect_error) {
    die("Koneksi Gagal: " . $koneksi->connect_error);
}

// OPTIONAL: SET CHARSET
$koneksi->set_charset("utf8");

?>