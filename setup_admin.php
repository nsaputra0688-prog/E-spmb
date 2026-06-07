<?php
 $host = "127.0.0.1";
 $user = "root";
 $pass = "";
 $db   = "e_spmb";

 $koneksi = new mysqli($host, $user, $pass, $db);

// GANTI PASSWORD DI BAWAH SESUKA ANDA
 $password_plain = "admin123"; 
 $password_hash = password_hash($password_plain, PASSWORD_DEFAULT);

 $username = "admin";
 $nama_lengkap = "Administrator";
 $level = "admin";

// Cek apakah username sudah ada
 $cek = $koneksi->query("SELECT username FROM users_login WHERE username='$username'");
if($cek->num_rows == 0) {
    $sql = "INSERT INTO users_login (nama_lengkap, username, password, level) VALUES (?, ?, ?, ?)";
    $stmt = $koneksi->prepare($sql);
    $stmt->bind_param("ssss", $nama_lengkap, $username, $password_hash, $level);
    
    if($stmt->execute()) {
        echo "Akun Admin berhasil dibuat!<br>Username: <b>$username</b><br>Password: <b>$password_plain</b>";
    } else {
        echo "Gagal membuat akun: " . $stmt->error;
    }
    $stmt->close();
} else {
    echo "Username admin sudah ada di database.";
}
?>