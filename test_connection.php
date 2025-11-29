<?php
// test_connection.php
session_start();
echo "<h1>Testing Connection</h1>";

// Test include koneksi
require_once "../inc/koneksi.php";

if (!isset($mysqli)) {
    die("❌ Koneksi NULL - cek file koneksi.php");
}

echo "✅ Koneksi berhasil<br>";

// Test query
$result = $mysqli->query("SELECT * FROM users LIMIT 1");
if ($result) {
    echo "✅ Query users berhasil<br>";
    echo "Jumlah user: " . $result->num_rows . "<br>";
} else {
    echo "❌ Query gagal: " . $mysqli->error . "<br>";
}
?>