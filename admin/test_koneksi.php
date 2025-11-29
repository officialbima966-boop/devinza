<?php
// admin/test_session.php
session_start();

echo "<h1>🔐 TEST SESSION & LOGIN</h1>";

// Cek session admin
if (isset($_SESSION['admin'])) {
    echo "✅ SUDAH LOGIN - User: " . $_SESSION['admin'] . "<br>";
    echo "<a href='users.php'>→ Lanjut ke Users</a><br>";
} else {
    echo "❌ BELUM LOGIN<br>";
    echo "<a href='../auth/login.php'>→ Login dulu</a><br>";
}

echo "<h3>Data Session:</h3>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

echo "<hr>";
echo "<a href='test_koneksi.php'>→ Test Koneksi Database</a><br>";
echo "<a href='../auth/login.php'>→ Ke Halaman Login</a>";
?>