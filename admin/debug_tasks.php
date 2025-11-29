<?php
session_start();
require_once "../inc/koneksi.php";

// Cek login
if (!isset($_SESSION['admin'])) {
    header("Location: ../auth/login.php");
    exit;
}

$admin = $_SESSION['admin'];

echo "<h2>🔍 DEBUG TASKS DATABASE</h2>";
echo "<hr>";

// 1. Cek koneksi database
echo "<h3>1. Status Koneksi Database</h3>";
if ($mysqli->connect_error) {
    echo "<span style='color: red;'>❌ Koneksi gagal: " . $mysqli->connect_error . "</span>";
} else {
    echo "<span style='color: green;'>✅ Koneksi berhasil</span>";
}
echo "<hr>";

// 2. Cek user login
echo "<h3>2. User Login</h3>";
echo "Username: <strong>" . htmlspecialchars($admin) . "</strong>";
echo "<hr>";

// 3. Cek table tasks ada atau tidak
echo "<h3>3. Cek Tabel Tasks</h3>";
$checkTable = $mysqli->query("SHOW TABLES LIKE 'tasks'");
if ($checkTable->num_rows > 0) {
    echo "<span style='color: green;'>✅ Tabel 'tasks' ada</span>";
} else {
    echo "<span style='color: red;'>❌ Tabel 'tasks' tidak ada</span>";
}
echo "<hr>";

// 4. Cek struktur tabel
echo "<h3>4. Struktur Tabel Tasks</h3>";
$columns = $mysqli->query("DESCRIBE tasks");
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
while ($col = $columns->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . $col['Field'] . "</td>";
    echo "<td>" . $col['Type'] . "</td>";
    echo "<td>" . $col['Null'] . "</td>";
    echo "<td>" . $col['Key'] . "</td>";
    echo "<td>" . $col['Default'] . "</td>";
    echo "</tr>";
}
echo "</table>";
echo "<hr>";

// 5. Cek jumlah tasks di database
echo "<h3>5. Total Tasks di Database</h3>";
$countTasks = $mysqli->query("SELECT COUNT(*) as total FROM tasks");
$countResult = $countTasks->fetch_assoc();
echo "Total tasks: <strong>" . $countResult['total'] . "</strong>";
echo "<hr>";

// 6. List semua tasks
echo "<h3>6. Daftar Semua Tasks</h3>";
if ($countResult['total'] == 0) {
    echo "<span style='color: orange;'>⚠️ Tidak ada task di database</span>";
} else {
    $allTasks = $mysqli->query("SELECT id, title, category, progress, status, created_by, assigned_users FROM tasks ORDER BY id DESC");
    echo "<table border='1' cellpadding='5' style='font-size: 12px;'>";
    echo "<tr><th>ID</th><th>Title</th><th>Category</th><th>Progress</th><th>Status</th><th>Created By</th><th>Assigned Users</th></tr>";
    while ($task = $allTasks->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $task['id'] . "</td>";
        echo "<td>" . htmlspecialchars($task['title']) . "</td>";
        echo "<td>" . $task['category'] . "</td>";
        echo "<td>" . $task['progress'] . "%</td>";
        echo "<td>" . $task['status'] . "</td>";
        echo "<td>" . $task['created_by'] . "</td>";
        echo "<td>" . $task['assigned_users'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}
echo "<hr>";

// 7. Cek user yang login dan tugas yang dibuat/ditugaskan
echo "<h3>7. Tasks untuk User: <strong>" . htmlspecialchars($admin) . "</strong></h3>";
$userTasks = $mysqli->query("SELECT id, title FROM tasks WHERE created_by = '$admin' OR FIND_IN_SET('$admin', assigned_users)");
echo "Total: " . $userTasks->num_rows . " tasks<br>";
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>ID</th><th>Title</th></tr>";
while ($task = $userTasks->fetch_assoc()) {
    echo "<tr>";
    echo "<td><a href='task_detail.php?id=" . $task['id'] . "'>" . $task['id'] . "</a></td>";
    echo "<td>" . htmlspecialchars($task['title']) . "</td>";
    echo "</tr>";
}
echo "</table>";
echo "<hr>";

// 8. Cek URL parameter
echo "<h3>8. Test URL Parameters</h3>";
if (isset($_GET['id'])) {
    $testId = (int)$_GET['id'];
    echo "ID dari URL: <strong>" . $testId . "</strong><br>";
    
    $testQuery = $mysqli->query("SELECT * FROM tasks WHERE id = $testId");
    if ($testQuery->num_rows > 0) {
        echo "<span style='color: green;'>✅ Task dengan ID $testId ditemukan</span>";
        $testTask = $testQuery->fetch_assoc();
        echo "<pre>";
        print_r($testTask);
        echo "</pre>";
    } else {
        echo "<span style='color: red;'>❌ Task dengan ID $testId tidak ditemukan</span>";
    }
} else {
    echo "Tidak ada parameter ID di URL";
}
echo "<hr>";

// 9. Cek sample queries
echo "<h3>9. Sample Query untuk Testing</h3>";
echo "Coba akses task dengan ID:<br>";
if ($countResult['total'] > 0) {
    $sampleTask = $mysqli->query("SELECT id FROM tasks LIMIT 1");
    if ($sampleTask->num_rows > 0) {
        $sample = $sampleTask->fetch_assoc();
        echo "<a href='task_detail.php?id=" . $sample['id'] . "' style='color: blue;'>task_detail.php?id=" . $sample['id'] . "</a>";
    }
} else {
    echo "<span style='color: orange;'>⚠️ Tidak ada task untuk di-test</span>";
}
echo "<hr>";

echo "<h3>✅ Debug Complete</h3>";
echo "<a href='tasks.php'>← Kembali ke Tasks</a>";
?>