<?php
// admin/simple_test.php
echo "<h1>✅ TEST SIMPLE BERHASIL!</h1>";
echo "Server: " . $_SERVER['SERVER_NAME'] . "<br>";
echo "File: " . __FILE__ . "<br>";
echo "Waktu: " . date('Y-m-d H:i:s') . "<br>";

// Test koneksi
$koneksi_file = '../inc/koneksi.php';
if (file_exists($koneksi_file)) {
    echo "✅ koneksi.php ADA<br>";
} else {
    echo "❌ koneksi.php TIDAK ADA<br>";
}

// Test auth folder
$login_file = '../auth/login.php';
if (file_exists($login_file)) {
    echo "✅ login.php ADA<br>";
} else {
    echo "❌ login.php TIDAK ADA<br>";
}
?>