<?php
session_start();
require_once "../inc/koneksi.php";

// Cek koneksi
if (!isset($mysqli)) {
    die("⚠️ Koneksi database gagal!");
}

echo "<h2>🔧 Database Repair Tool</h2>";
echo "<p>Memperbaiki struktur database untuk Tasks...</p><hr>";

// Drop tables jika ada (untuk clean install)
echo "<h3>1. Menghapus table lama (jika ada)...</h3>";
$mysqli->query("DROP TABLE IF EXISTS task_comments");
echo "✓ Table task_comments dihapus<br>";

$mysqli->query("DROP TABLE IF EXISTS task_subtasks");
echo "✓ Table task_subtasks dihapus<br>";

$mysqli->query("DROP TABLE IF EXISTS tasks");
echo "✓ Table tasks dihapus<br><br>";

// Create tasks table
echo "<h3>2. Membuat table tasks...</h3>";
$createTasksTable = "CREATE TABLE IF NOT EXISTS tasks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    category VARCHAR(100) DEFAULT 'Belum Dijalankan',
    progress INT DEFAULT 0,
    status VARCHAR(50) DEFAULT 'todo',
    start_date VARCHAR(50),
    end_date VARCHAR(50),
    note TEXT,
    assigned_users TEXT,
    tasks_completed INT DEFAULT 0,
    tasks_total INT DEFAULT 0,
    comments INT DEFAULT 0,
    attachments TEXT,
    created_by VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if ($mysqli->query($createTasksTable)) {
    echo "✅ Table <strong>tasks</strong> berhasil dibuat!<br><br>";
} else {
    echo "❌ Error: " . $mysqli->error . "<br><br>";
}

// Create task_comments table
echo "<h3>3. Membuat table task_comments...</h3>";
$createCommentsTable = "CREATE TABLE IF NOT EXISTS task_comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    task_id INT NOT NULL,
    user_id INT NOT NULL,
    username VARCHAR(100),
    comment TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if ($mysqli->query($createCommentsTable)) {
    echo "✅ Table <strong>task_comments</strong> berhasil dibuat!<br><br>";
} else {
    echo "❌ Error: " . $mysqli->error . "<br><br>";
}

// Create task_subtasks table
echo "<h3>4. Membuat table task_subtasks...</h3>";
$createSubtasksTable = "CREATE TABLE IF NOT EXISTS task_subtasks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    task_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    assigned_to VARCHAR(100),
    is_completed BOOLEAN DEFAULT FALSE,
    completed_by VARCHAR(100),
    completed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if ($mysqli->query($createSubtasksTable)) {
    echo "✅ Table <strong>task_subtasks</strong> berhasil dibuat!<br><br>";
} else {
    echo "❌ Error: " . $mysqli->error . "<br><br>";
}

// Create uploads directory
echo "<h3>5. Membuat folder uploads...</h3>";
$uploadDir = "../uploads/tasks/";
if (!file_exists($uploadDir)) {
    if (mkdir($uploadDir, 0777, true)) {
        echo "✅ Folder <strong>uploads/tasks/</strong> berhasil dibuat!<br><br>";
    } else {
        echo "❌ Gagal membuat folder uploads<br><br>";
    }
} else {
    echo "✅ Folder uploads sudah ada<br><br>";
}

// Verify tables
echo "<h3>6. Verifikasi Tables...</h3>";
$tables = ['tasks', 'task_comments', 'task_subtasks'];
foreach ($tables as $table) {
    $result = $mysqli->query("SHOW TABLES LIKE '$table'");
    if ($result->num_rows > 0) {
        echo "✅ Table <strong>$table</strong> OK<br>";
        
        // Show columns
        $columns = $mysqli->query("SHOW COLUMNS FROM $table");
        echo "<small style='color: #666; margin-left: 20px;'>Columns: ";
        $cols = [];
        while ($col = $columns->fetch_assoc()) {
            $cols[] = $col['Field'];
        }
        echo implode(', ', $cols) . "</small><br>";
    } else {
        echo "❌ Table <strong>$table</strong> tidak ditemukan!<br>";
    }
}

echo "<hr>";
echo "<h3>✅ Selesai!</h3>";
echo "<p>Database sudah siap digunakan. Silakan kembali ke <a href='tasks.php'>Tasks Page</a></p>";

// Insert sample data (optional)
echo "<br><h3>7. Insert Sample Data? (Optional)</h3>";
echo "<form method='post'>";
echo "<button type='submit' name='insert_sample' style='padding: 10px 20px; background: #4169E1; color: white; border: none; border-radius: 5px; cursor: pointer;'>Insert Sample Task</button>";
echo "</form>";

if (isset($_POST['insert_sample'])) {
    $sampleTitle = "Contoh Task Pertama";
    $sampleNote = "Ini adalah contoh task untuk testing";
    $sampleDate = date('Y-m-d');
    $admin = isset($_SESSION['admin']) ? $_SESSION['admin'] : 'admin';
    
    $sql = "INSERT INTO tasks (title, start_date, end_date, note, assigned_users, created_by, tasks_total) 
            VALUES ('$sampleTitle', '$sampleDate', '$sampleDate', '$sampleNote', 'user1,user2', '$admin', 2)";
    
    if ($mysqli->query($sql)) {
        $taskId = $mysqli->insert_id;
        
        // Insert sample subtasks
        $mysqli->query("INSERT INTO task_subtasks (task_id, title, assigned_to) VALUES ($taskId, 'Subtask 1', 'user1')");
        $mysqli->query("INSERT INTO task_subtasks (task_id, title, assigned_to) VALUES ($taskId, 'Subtask 2', 'user2')");
        
        echo "<p style='color: green;'>✅ Sample task berhasil ditambahkan! Task ID: $taskId</p>";
    } else {
        echo "<p style='color: red;'>❌ Gagal insert sample: " . $mysqli->error . "</p>";
    }
}
?>

<style>
    body {
        font-family: Arial, sans-serif;
        max-width: 800px;
        margin: 50px auto;
        padding: 20px;
        background: #f5f5f5;
    }
    h2 {
        color: #333;
        border-bottom: 3px solid #4169E1;
        padding-bottom: 10px;
    }
    h3 {
        color: #4169E1;
        margin-top: 20px;
    }
    hr {
        margin: 30px 0;
        border: none;
        border-top: 2px solid #ddd;
    }
    a {
        color: #4169E1;
        text-decoration: none;
        font-weight: bold;
    }
    a:hover {
        text-decoration: underline;
    }
</style>