<?php
session_start();
require_once "../inc/koneksi.php";

// Cek login
if (!isset($_SESSION['admin'])) {
    header("Location: ../auth/login.php");
    exit;
}

$admin = $_SESSION['admin'];

echo "<h1>Simple Debug - Tasks Database</h1>";
echo "<hr>";

// Cek koneksi
if ($mysqli->connect_error) {
    echo "<p style='color: red;'>❌ Koneksi gagal: " . $mysqli->connect_error . "</p>";
} else {
    echo "<p style='color: green;'>✅ Koneksi berhasil</p>";
}

// Cek tabel tasks
$result = $mysqli->query("SHOW TABLES LIKE 'tasks'");
if ($result->num_rows > 0) {
    echo "<p style='color: green;'>✅ Tabel 'tasks' ada</p>";
} else {
    echo "<p style='color: red;'>❌ Tabel 'tasks' tidak ada</p>";
}

// Hitung total tasks
$count = $mysqli->query("SELECT COUNT(*) as total FROM tasks");
$total = $count->fetch_assoc()['total'];
echo "<p><strong>Total tasks di database:</strong> $total</p>";

// Tasks untuk user ini
$userTasks = $mysqli->query("SELECT id, title FROM tasks WHERE created_by = '$admin' OR FIND_IN_SET('$admin', assigned_users)");
echo "<p><strong>Tasks untuk user '$admin':</strong> " . $userTasks->num_rows . " tasks</p>";

if ($userTasks->num_rows > 0) {
    echo "<h3>Daftar Tasks:</h3>";
    echo "<ul>";
    while ($task = $userTasks->fetch_assoc()) {
        echo "<li><a href='task_detail.php?id=" . $task['id'] . "'>ID: " . $task['id'] . " - " . htmlspecialchars($task['title']) . "</a></li>";
    }
    echo "</ul>";
} else {
    echo "<p style='color: orange;'>⚠️ Tidak ada tasks untuk user ini</p>";
}

echo "<hr>";
echo "<a href='tasks.php'>← Kembali ke Tasks</a>";
?>
