<?php
// test_debug.php
session_start();
require_once "../inc/koneksi.php";

echo "<h1>Debug Users</h1>";

// Test koneksi
if (!isset($mysqli)) {
    die("❌ Koneksi database gagal");
}
echo "✅ Koneksi database berhasil<br>";

// Test session
if (!isset($_SESSION['admin'])) {
    die("❌ Session admin tidak ada");
}
echo "✅ Session admin: " . $_SESSION['admin'] . "<br>";

// Test query users
$result = $mysqli->query("SELECT * FROM users LIMIT 5");
if (!$result) {
    die("❌ Query gagal: " . $mysqli->error);
}
echo "✅ Query users berhasil<br>";

// Tampilkan struktur users
echo "<h2>Struktur Tabel Users:</h2>";
$structure = $mysqli->query("DESCRIBE users");
while ($row = $structure->fetch_assoc()) {
    echo $row['Field'] . " | " . $row['Type'] . " | " . $row['Null'] . " | " . $row['Default'] . "<br>";
}

echo "<h2>Data Users:</h2>";
while ($user = $result->fetch_assoc()) {
    echo "ID: " . $user['id'] . " | Name: " . $user['name'] . " | Email: " . $user['email'] . "<br>";
}
?>