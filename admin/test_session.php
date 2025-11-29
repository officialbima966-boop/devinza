<?php
// admin/test_koneksi.php
echo "<h1>🔗 TEST KONEKSI DATABASE</h1>";

// Test include koneksi.php
$koneksi_path = __DIR__ . '/../inc/koneksi.php';
echo "Mencari koneksi di: " . $koneksi_path . "<br>";

if (file_exists($koneksi_path)) {
    require_once $koneksi_path;
    echo "✅ File koneksi.php ditemukan<br>";
} else {
    die("❌ File koneksi.php TIDAK ditemukan");
}

// Test koneksi database
if (isset($mysqli)) {
    echo "✅ Variable \$mysqli ada<br>";
    
    // Test query
    $result = $mysqli->query("SELECT 1");
    if ($result) {
        echo "✅ Query test berhasil<br>";
    } else {
        echo "❌ Query test gagal: " . $mysqli->error . "<br>";
    }
    
    // Test query users
    $users_result = $mysqli->query("SELECT * FROM users LIMIT 5");
    if ($users_result) {
        echo "✅ Query users berhasil - Total: " . $users_result->num_rows . " users<br>";
        
        // Tampilkan data users
        while ($user = $users_result->fetch_assoc()) {
            echo "👤 ID: " . $user['id'] . " - " . $user['name'] . " - " . $user['email'] . "<br>";
        }
    } else {
        echo "❌ Query users gagal: " . $mysqli->error . "<br>";
    }
    
} else {
    echo "❌ Variable \$mysqli TIDAK ada<br>";
}

echo "<hr>";
echo "<a href='test_session.php'>→ Test Session</a><br>";
echo "<a href='users.php'>→ Ke Users</a>";
?>