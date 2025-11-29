<?php
$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'coba';

// 1. Buat koneksi ke MySQL server
$mysqli = new mysqli($host, $user, $pass);

// 2. Cek koneksi server
if ($mysqli->connect_error) {
    die("❌ Koneksi ke MySQL gagal: " . $mysqli->connect_error);
}

// 3. Cek apakah database ada
if (!$mysqli->select_db($db)) {
    // Database tidak ada → buat otomatis
    $sql = "CREATE DATABASE `$db` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci";
    if ($mysqli->query($sql) === TRUE) {
        echo "✅ Database '$db' berhasil dibuat.<br>";
        // Pilih database baru dibuat
        $mysqli->select_db($db);
    } else {
        die("❌ Gagal membuat database '$db': " . $mysqli->error);
    }
} else {
    echo "✅ Database '$db' sudah ada dan siap digunakan.<br>";
}

// 4. Siap pakai untuk query
// echo "Koneksi siap digunakan!";
?>
