<?php
// test_session.php - simpan di folder admin
session_start();
echo "<h1>🔍 TEST SESSION</h1>";

// Cek session admin
if (isset($_SESSION['admin'])) {
    echo "✅ Session admin ADA: " . $_SESSION['admin'] . "<br>";
} else {
    echo "❌ Session admin TIDAK ADA<br>";
}

// Cek semua session
echo "<h3>All Sessions:</h3>";
print_r($_SESSION);

// Test set session
$_SESSION['test'] = "hello_world";
echo "<br>✅ Test session diset: hello_world";
?>