<?php
session_start();
require_once "../inc/koneksi.php";

// Cek koneksi
if (!isset($mysqli)) {
    die("⚠️ Koneksi belum terbentuk. Cek file koneksi.php");
}

// Cek login
if (!isset($_SESSION['admin'])) {
    header("Location: ../auth/login.php");
    exit;
}

$admin = $_SESSION['admin'];
$query = $mysqli->query("SELECT * FROM users WHERE username = '$admin'");
$user = $query->fetch_assoc();

if (!$user) {
    die("⚠️ User tidak ditemukan. Silakan login kembali.");
}

// CREATE DATABASE IF NOT EXISTS (jika perlu)
// $mysqli->query("CREATE DATABASE IF NOT EXISTS your_database_name");

// Create tasks table if not exists
$createTableQuery = "CREATE TABLE IF NOT EXISTS tasks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    category VARCHAR(100) DEFAULT 'Belum Dijalankan',
    progress INT DEFAULT 0,
    status VARCHAR(50) DEFAULT 'todo',
    start_date DATE,
    end_date DATE,
    note TEXT,
    assigned_users TEXT,
    tasks_completed INT DEFAULT 0,
    tasks_total INT DEFAULT 0,
    comments INT DEFAULT 0,
    attachments TEXT,
    created_by VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";

if ($mysqli->query($createTableQuery)) {
    // Table created successfully
} else {
    echo "Error creating table: " . $mysqli->error;
}

// Create task_comments table if not exists
$createCommentsTable = "CREATE TABLE IF NOT EXISTS task_comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    task_id INT NOT NULL,
    user_id INT NOT NULL,
    username VARCHAR(100),
    comment TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE
)";
$mysqli->query($createCommentsTable);

// Create task_subtasks table if not exists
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
)";
$mysqli->query($createSubtasksTable);

// =============================================
// 🔧 PERBAIKAN 1: NORMALISASI DATA EXISTING
// =============================================

// Perbaiki data progress yang tidak valid
$mysqli->query("UPDATE tasks SET progress = 0 WHERE progress IS NULL OR progress NOT BETWEEN 0 AND 100");

// Sync progress dengan tasks_completed/tasks_total
$mysqli->query("UPDATE tasks t SET t.progress = ROUND((t.tasks_completed / NULLIF(t.tasks_total, 0)) * 100) WHERE t.tasks_total > 0");

// Perbaiki kategori dan status berdasarkan progress
$mysqli->query("UPDATE tasks 
    SET 
        category = CASE 
            WHEN progress = 0 THEN 'Belum Dijalankan'
            WHEN progress > 0 AND progress < 100 THEN 'Sedang Berjalan' 
            WHEN progress = 100 THEN 'Selesai'
            ELSE category
        END,
        status = CASE
            WHEN progress = 0 THEN 'todo'
            WHEN progress > 0 AND progress < 100 THEN 'progress'
            WHEN progress = 100 THEN 'completed'
            ELSE status
        END
    WHERE created_by = '$admin' 
       OR FIND_IN_SET('$admin', assigned_users)");

// Check if tasks table is empty and add sample data
$checkTasks = $mysqli->query("SELECT COUNT(*) as count FROM tasks");
$taskCount = $checkTasks->fetch_assoc()['count'];

if ($taskCount == 0) {
    // Add sample tasks
    $sampleTasks = [
        [
            'title' => 'Develop Website E-commerce',
            'category' => 'Belum Dijalankan', 
            'progress' => 0,
            'status' => 'todo',
            'start_date' => date('Y-m-d'),
            'end_date' => date('Y-m-d', strtotime('+7 days')),
            'note' => 'Membuat website e-commerce dengan fitur lengkap',
            'assigned_users' => $admin,
            'created_by' => $admin
        ],
        [
            'title' => 'UI/UX Design Mobile App',
            'category' => 'Sedang Berjalan',
            'progress' => 50,
            'status' => 'progress', 
            'start_date' => date('Y-m-d', strtotime('-3 days')),
            'end_date' => date('Y-m-d', strtotime('+4 days')),
            'note' => 'Mendesain interface untuk aplikasi mobile',
            'assigned_users' => $admin,
            'created_by' => $admin
        ]
    ];
    
    foreach ($sampleTasks as $task) {
        $stmt = $mysqli->prepare("INSERT INTO tasks (title, category, progress, status, start_date, end_date, note, assigned_users, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssissssss", 
            $task['title'],
            $task['category'], 
            $task['progress'],
            $task['status'],
            $task['start_date'],
            $task['end_date'], 
            $task['note'],
            $task['assigned_users'],
            $task['created_by']
        );
        $stmt->execute();
    }
    
    echo "<!-- DEBUG: Sample tasks added -->";
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    if ($_POST['action'] === 'add_task') {
        try {
            if (!isset($_POST['title']) || empty(trim($_POST['title']))) {
                echo json_encode(['success' => false, 'message' => 'Judul tugas tidak boleh kosong']);
                exit;
            }
            
            if (!isset($_POST['assignedUsers']) || empty(trim($_POST['assignedUsers']))) {
                echo json_encode(['success' => false, 'message' => 'Harus memilih minimal 1 teman']);
                exit;
            }
            
            $title = $mysqli->real_escape_string(trim($_POST['title']));
            $startDate = $mysqli->real_escape_string($_POST['startDate']);
            $endDate = $mysqli->real_escape_string($_POST['endDate']);
            $note = $mysqli->real_escape_string($_POST['note'] ?? '');
            $assignedUsers = $mysqli->real_escape_string($_POST['assignedUsers']);
            $subtasks = isset($_POST['subtasks']) ? $_POST['subtasks'] : [];
            $subtaskAssignments = isset($_POST['subtaskAssignments']) ? $_POST['subtaskAssignments'] : [];
            
            // Handle file upload
            $attachments = [];
            if (isset($_FILES['attachments']) && !empty($_FILES['attachments']['name'][0])) {
                $uploadDir = "../uploads/tasks/";
                
                // Create directory if not exists
                if (!file_exists($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                
                foreach ($_FILES['attachments']['name'] as $key => $name) {
                    if ($_FILES['attachments']['error'][$key] === UPLOAD_ERR_OK) {
                        $tempName = $_FILES['attachments']['tmp_name'][$key];
                        $fileExtension = pathinfo($name, PATHINFO_EXTENSION);
                        $fileName = uniqid() . '_' . time() . '.' . $fileExtension;
                        $filePath = $uploadDir . $fileName;
                        
                        if (move_uploaded_file($tempName, $filePath)) {
                            $attachments[] = $fileName;
                        }
                    }
                }
            }
            
            $attachmentsString = !empty($attachments) ? implode(',', $attachments) : '';
            
            // Insert main task
            $sql = "INSERT INTO tasks (title, start_date, end_date, note, assigned_users, attachments, created_by, tasks_total) 
                    VALUES ('$title', '$startDate', '$endDate', '$note', '$assignedUsers', '$attachmentsString', '$admin', " . count($subtasks) . ")";
            
            if ($mysqli->query($sql)) {
                $taskId = $mysqli->insert_id;
                
                // Insert subtasks dengan assign
                foreach ($subtasks as $index => $subtaskTitle) {
                    if (!empty(trim($subtaskTitle))) {
                        $subtaskTitle = $mysqli->real_escape_string(trim($subtaskTitle));
                        $assignedTo = isset($subtaskAssignments[$index]) ? $mysqli->real_escape_string($subtaskAssignments[$index]) : '';
                        
                        $mysqli->query("INSERT INTO task_subtasks (task_id, title, assigned_to) VALUES ($taskId, '$subtaskTitle', '$assignedTo')");
                    }
                }
                
                echo json_encode(['success' => true, 'message' => 'Task berhasil ditambahkan!', 'taskId' => $taskId]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Database error: ' . $mysqli->error]);
            }
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
        exit;
    }
    
    if ($_POST['action'] === 'update_progress') {
        $taskId = (int)$_POST['taskId'];
        $progress = (int)$_POST['progress'];
        
        // =============================================
        // 🔧 PERBAIKAN 2: VALIDASI PROGRESS
        // =============================================
        if ($progress < 0) $progress = 0;
        if ($progress > 100) $progress = 100;
        
        $category = 'Belum Dijalankan';
        $status = 'todo';
        
        if ($progress > 0 && $progress < 100) {
            $category = 'Sedang Berjalan';
            $status = 'progress';
        } elseif ($progress === 100) {
            $category = 'Selesai';
            $status = 'completed';
        }
        
        $sql = "UPDATE tasks SET progress = $progress, category = '$category', status = '$status' WHERE id = $taskId";
        
        if ($mysqli->query($sql)) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false]);
        }
        exit;
    }
    
    if ($_POST['action'] === 'delete_task') {
        $taskId = (int)$_POST['taskId'];
        
        // Delete associated files first
        $taskQuery = $mysqli->query("SELECT attachments FROM tasks WHERE id = $taskId");
        if ($taskQuery->num_rows > 0) {
            $taskData = $taskQuery->fetch_assoc();
            if (!empty($taskData['attachments'])) {
                $uploadDir = "../uploads/tasks/";
                $attachments = explode(',', $taskData['attachments']);
                foreach ($attachments as $filename) {
                    $filePath = $uploadDir . $filename;
                    if (file_exists($filePath)) {
                        unlink($filePath);
                    }
                }
            }
        }
        
        $sql = "DELETE FROM tasks WHERE id = $taskId";
        
        if ($mysqli->query($sql)) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false]);
        }
        exit;
    }
    
    if ($_POST['action'] === 'add_comment') {
        $taskId = (int)$_POST['taskId'];
        $comment = $mysqli->real_escape_string($_POST['comment']);
        $userId = $user['id'];
        $username = $user['username'];
        
        $sql = "INSERT INTO task_comments (task_id, user_id, username, comment) 
                VALUES ($taskId, $userId, '$username', '$comment')";
        
        if ($mysqli->query($sql)) {
            // Update comment count
            $mysqli->query("UPDATE tasks SET comments = comments + 1 WHERE id = $taskId");
            echo json_encode(['success' => true, 'username' => $username, 'comment' => $comment]);
        } else {
            echo json_encode(['success' => false]);
        }
        exit;
    }
    
    if ($_POST['action'] === 'get_comments') {
        $taskId = (int)$_POST['taskId'];
        $sql = "SELECT * FROM task_comments WHERE task_id = $taskId ORDER BY created_at DESC";
        $result = $mysqli->query($sql);
        $comments = [];
        
        while ($row = $result->fetch_assoc()) {
            $comments[] = $row;
        }
        
        echo json_encode(['success' => true, 'comments' => $comments]);
        exit;
    }
    
    if ($_POST['action'] === 'get_subtasks') {
        $taskId = (int)$_POST['taskId'];
        $sql = "SELECT * FROM task_subtasks WHERE task_id = $taskId ORDER BY created_at ASC";
        $result = $mysqli->query($sql);
       $subtasks = [];

     while ($row = $result->fetch_assoc()) {
    $subtasks[] = [
        'id'        => intval($row['id']),
        'task_id'   => intval($row['task_id']),
        'title'     => $row['title'],
        'assigned_to' => $row['assigned_to'],
        'is_completed' => intval($row['is_completed']),
        'completed_by' => $row['completed_by'],
        'completed_at' => $row['completed_at']
    ];
}

           echo json_encode(['success' => true, 'subtasks' => $subtasks]);

        exit;
    }
    
    if ($_POST['action'] === 'toggle_subtask') {
        $subtaskId = (int)$_POST['subtaskId'];
        $isCompleted = (int)$_POST['isCompleted'];
        $completedBy = $mysqli->real_escape_string($user['username']);
        
        if ($isCompleted) {
            $sql = "UPDATE task_subtasks SET is_completed = 1, completed_by = '$completedBy', completed_at = NOW() WHERE id = $subtaskId";
        } else {
            $sql = "UPDATE task_subtasks SET is_completed = 0, completed_by = NULL, completed_at = NULL WHERE id = $subtaskId";
        }
        
        if ($mysqli->query($sql)) {
            // Update task progress
            $taskId = (int)$_POST['taskId'];
            $subtasksResult = $mysqli->query("SELECT COUNT(*) as total, SUM(is_completed) as completed FROM task_subtasks WHERE task_id = $taskId");
            $subtasksData = $subtasksResult->fetch_assoc();
            
            $total = $subtasksData['total'];
            $completed = $subtasksData['completed'];
            $progress = $total > 0 ? round(($completed / $total) * 100) : 0;
            
            // =============================================
            // 🔧 PERBAIKAN 3: VALIDASI PROGRESS OTOMATIS
            // =============================================
            if ($progress < 0) $progress = 0;
            if ($progress > 100) $progress = 100;
            
            // Update task progress and counts
            $category = 'Belum Dijalankan';
            $status = 'todo';
            
            if ($progress > 0 && $progress < 100) {
                $category = 'Sedang Berjalan';
                $status = 'progress';
            } elseif ($progress === 100) {
                $category = 'Selesai';
                $status = 'completed';
            }
            
            $mysqli->query("UPDATE tasks SET progress = $progress, category = '$category', status = '$status', tasks_completed = $completed, tasks_total = $total WHERE id = $taskId");
            
            echo json_encode(['success' => true, 'progress' => $progress, 'completed' => $completed, 'total' => $total]);
        } else {
            echo json_encode(['success' => false]);
        }
        exit;
    }
    
    if ($_POST['action'] === 'add_subtask') {
        $taskId = (int)$_POST['taskId'];
        $title = $mysqli->real_escape_string($_POST['title']);
        $assignedTo = $mysqli->real_escape_string($_POST['assignedTo'] ?? '');
        
        $sql = "INSERT INTO task_subtasks (task_id, title, assigned_to) VALUES ($taskId, '$title', '$assignedTo')";
        
        if ($mysqli->query($sql)) {
            // Update total tasks count
            $mysqli->query("UPDATE tasks SET tasks_total = tasks_total + 1 WHERE id = $taskId");
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false]);
        }
        exit;
    }
    
    if ($_POST['action'] === 'assign_subtask') {
        $subtaskId = (int)$_POST['subtaskId'];
        $assignedTo = $mysqli->real_escape_string($_POST['assignedTo']);
        
        $sql = "UPDATE task_subtasks SET assigned_to = '$assignedTo' WHERE id = $subtaskId";
        
        if ($mysqli->query($sql)) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false]);
        }
        exit;
    }
}

// =============================================
// 🔧 PERBAIKAN 4: QUERY DENGAN VALIDASI DATA
// =============================================

// Get tasks created by current admin or assigned to current admin - Tampilkan tugas yang dibuat oleh admin saat ini atau yang ditugaskan kepadanya
$tasksQuery = "SELECT * FROM tasks WHERE created_by = '$admin' OR FIND_IN_SET('$admin', assigned_users) ORDER BY created_at DESC";
$tasksResult = $mysqli->query($tasksQuery);

// Fungsi untuk validasi dan normalisasi data task
function validateTaskData($task) {
    // Pastikan progress valid
    if (!is_numeric($task['progress']) || $task['progress'] < 0 || $task['progress'] > 100) {
        $task['progress'] = 0;
    }
    
    // Pastikan tasks_completed dan tasks_total valid
    if (!is_numeric($task['tasks_completed']) || $task['tasks_completed'] < 0) {
        $task['tasks_completed'] = 0;
    }
    if (!is_numeric($task['tasks_total']) || $task['tasks_total'] < 0) {
        $task['tasks_total'] = 0;
    }
    
    // Sync kategori dan status dengan progress
    if ($task['progress'] == 0) {
        $task['category'] = 'Belum Dijalankan';
        $task['status'] = 'todo';
    } elseif ($task['progress'] > 0 && $task['progress'] < 100) {
        $task['category'] = 'Sedang Berjalan';
        $task['status'] = 'progress';
    } else {
        $task['category'] = 'Selesai';
        $task['status'] = 'completed';
    }
    
    return $task;
}

$tasks = [];
if ($tasksResult && $tasksResult->num_rows > 0) {
    while ($task = $tasksResult->fetch_assoc()) {
        $task = validateTaskData($task);
        $tasks[] = $task;
    }
}

// Debug: Cek apakah ada tasks
if (empty($tasks)) {
    echo "<!-- DEBUG: Tidak ada tugas di database untuk user: $admin -->";
} else {
    echo "<!-- DEBUG: Total tasks found: " . count($tasks) . " -->";
    foreach ($tasks as $task) {
        echo "<!-- DEBUG Task: ID={$task['id']}, Title={$task['title']}, Progress={$task['progress']}%, Category={$task['category']}, Status={$task['status']} -->";
    }
}

// Get all users for assignment - Tampilkan semua user
$usersQuery = "SELECT * FROM users ORDER BY username ASC";
$usersResult = $mysqli->query($usersQuery);

// Debug: Cek apakah ada users
if ($usersResult->num_rows === 0) {
    echo "<!-- DEBUG: Tidak ada users di database -->";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Tasks | BM Garage</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  
  <!-- SOLUSI: Font Awesome dengan fallback -->
  <link rel="stylesheet" href="../assets/fontawesome/css/all.min.css" onerror="loadFallbackIcons()">
  
  <style>
    /* Fallback icons manual untuk semua icon yang digunakan */
    .fa-fallback {
        display: inline-block;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        font-weight: 900;
        font-style: normal;
        margin-right: 5px;
    }
    
    /* Ikon fallback untuk semua icon yang digunakan di aplikasi */
    .fa-house::before { content: "🏠"; }
    .fa-list-check::before { content: "📋"; }
    .fa-user-group::before { content: "👥"; }
    .fa-user::before { content: "👤"; }
    .fa-plus::before { content: "➕"; }
    .fa-search::before { content: "🔍"; }
    .fa-calendar-alt::before { content: "📅"; }
    .fa-arrow-left::before { content: "⬅️"; }
    .fa-ellipsis-v::before { content: "⋯"; }
    .fa-check::before { content: "✅"; }
    .fa-comment::before { content: "💬"; }
    .fa-paperclip::before { content: "📎"; }
    .fa-trash::before { content: "🗑️"; }
    .fa-eye::before { content: "👁️"; }
    .fa-check-circle::before { content: "✅"; }
    .fa-spinner::before { content: "⏳"; }
    .fa-times::before { content: "❌"; }
    .fa-cloud-upload-alt::before { content: "☁️"; }
    .fa-users::before { content: "👥"; }
    .fa-paper-plane::before { content: "✈️"; }
    .fa-file::before { content: "📄"; }
    .fa-image::before { content: "🖼️"; }
    .fa-check-square::before { content: "☑️"; }
    .fa-list-alt::before { content: "📝"; }
    
    /* Sembunyikan fallback jika Font Awesome berhasil load */
    .font-awesome-loaded .fa-fallback {
        display: none !important;
    }
    
    .font-awesome-loaded .fas,
    .font-awesome-loaded .far,
    .font-awesome-loaded .fa-solid {
        display: inline-block !important;
    }

    /* CSS styles yang sudah ada */
    * {
      margin: 0; padding: 0; box-sizing: border-box;
      font-family: 'Poppins', sans-serif;
    }

    body {
      background: #f8f9fe;
      min-height: 100vh;
      padding-bottom: 90px;
    }

    header {
      background: linear-gradient(135deg, #4169E1, #1e3a8a);
      color: #fff;
      padding: 20px 20px 30px 20px;
      position: relative;
      border-radius: 0 0 25px 25px;
      box-shadow: 0 4px 20px rgba(65, 105, 225, 0.2);
    }

    .header-content {
      display: flex;
      align-items: center;
      gap: 15px;
      margin-bottom: 5px;
    }

    .back-btn {
      background: rgba(255, 255, 255, 0.25);
      border: none;
      color: white;
      width: 38px;
      height: 38px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      font-size: 1.1rem;
      transition: all 0.3s;
    }

    .back-btn:hover {
      background: rgba(255, 255, 255, 0.35);
    }

    .header-title {
      font-size: 1.4rem;
      font-weight: 600;
      letter-spacing: 0.3px;
    }

    .content {
      padding: 20px;
      margin-top: -15px;
    }

    .search-box {
      background: white;
      border-radius: 15px;
      padding: 14px 18px;
      display: flex;
      align-items: center;
      gap: 12px;
      margin-bottom: 18px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.06);
      border: 1px solid #e8ecf4;
    }

    .search-box i {
      color: #9ca3af;
      font-size: 1.05rem;
    }

    .search-box input {
      border: none;
      outline: none;
      flex: 1;
      font-size: 0.95rem;
      color: #333;
    }

    .search-box input::placeholder {
      color: #b0b7c3;
    }

    .filter-tabs {
      display: flex;
      gap: 10px;
      margin-bottom: 22px;
      overflow-x: auto;
      padding-bottom: 5px;
    }

    .filter-tabs::-webkit-scrollbar {
      display: none;
    }

    .filter-tab {
      padding: 10px 20px;
      border-radius: 25px;
      border: none;
      background: white;
      color: #4169E1;
      font-weight: 500;
      font-size: 0.88rem;
      cursor: pointer;
      white-space: nowrap;
      transition: all 0.3s;
      box-shadow: 0 2px 8px rgba(0,0,0,0.06);
      border: 1px solid transparent;
    }

    .filter-tab:hover {
      border-color: #4169E1;
    }

    .filter-tab.active {
      background: #4169E1;
      color: white;
      box-shadow: 0 3px 12px rgba(65, 105, 225, 0.3);
      transform: translateY(-1px);
    }

    .task-card {
      background: white;
      border-radius: 18px;
      padding: 18px;
      margin-bottom: 14px;
      box-shadow: 0 2px 12px rgba(0,0,0,0.07);
      position: relative;
      cursor: pointer;
      transition: all 0.3s;
      border: 1px solid #f0f3f8;
    }

    .task-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 4px 20px rgba(0,0,0,0.12);
      border-color: #e0e5ed;
    }

    .task-header {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      margin-bottom: 14px;
    }

    .task-category {
      font-size: 0.75rem;
      color: #f59e0b;
      font-weight: 600;
      margin-bottom: 6px;
      text-transform: capitalize;
      letter-spacing: 0.3px;
    }

    .task-category.sedang {
      color: #4169E1;
    }

    .task-category.selesai {
      color: #10b981;
    }

    .task-title {
      font-size: 1.05rem;
      font-weight: 600;
      color: #1f2937;
      margin-bottom: 12px;
      line-height: 1.4;
    }

    .task-menu {
      background: none;
      border: none;
      color: #9ca3af;
      font-size: 1.3rem;
      cursor: pointer;
      padding: 5px;
      position: relative;
      transition: all 0.2s;
    }

    .task-menu:hover {
      color: #4169E1;
    }

    .task-dropdown-menu {
      position: absolute;
      top: 100%;
      right: 0;
      background: white;
      border-radius: 8px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.15);
      display: none;
      z-index: 100;
      min-width: 150px;
      overflow: hidden;
    }

    .task-dropdown-menu.active {
      display: block;
    }

    .task-dropdown-item {
      padding: 12px 16px;
      cursor: pointer;
      transition: background 0.2s;
      display: flex;
      align-items: center;
      gap: 10px;
      font-size: 0.9rem;
    }

    .task-dropdown-item:hover {
      background: #f3f4f6;
    }

    .task-dropdown-item i {
      width: 20px;
    }

    .task-dropdown-item.delete {
      color: #ef4444;
    }

    .progress-section {
      margin-bottom: 14px;
    }

    .progress-label {
      font-size: 0.8rem;
      color: #6b7280;
      font-weight: 500;
      margin-bottom: 8px;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    .progress-bar-container {
      height: 7px;
      background: #e8ecf4;
      border-radius: 10px;
      overflow: hidden;
      margin-bottom: 0;
      cursor: pointer;
    }

    .progress-bar-fill {
      height: 100%;
      background: linear-gradient(90deg, #4169E1, #5b7ff5);
      border-radius: 10px;
      transition: width 0.3s ease;
    }

    /* ============================================= */
    /* 🔧 PERBAIKAN 5: PROGRESS BAR YANG LEBIH BAIK */
    /* ============================================= */
    .progress-percentage {
      text-align: right;
      font-size: 0.85rem;
      font-weight: 600;
      color: #1f2937;
      min-width: 40px;
    }

    .progress-percentage.invalid {
      color: #ef4444;
    }

    .task-stats {
      display: flex;
      align-items: center;
      gap: 18px;
      margin-bottom: 0;
      padding-top: 12px;
      border-top: 1px solid #f0f3f8;
    }

    .stat-item {
      display: flex;
      align-items: center;
      gap: 6px;
      font-size: 0.82rem;
      color: #6b7280;
      cursor: pointer;
      transition: color 0.2s;
    }

    .stat-item:hover {
      color: #4169E1;
    }

    .stat-item i {
      font-size: 0.95rem;
    }

    .assigned-users {
      display: flex;
      align-items: center;
      gap: 8px;
      margin-left: auto;
    }

    .user-avatar {
      width: 28px;
      height: 28px;
      border-radius: 50%;
      border: 2px solid white;
      margin-left: -10px;
      box-shadow: 0 2px 6px rgba(0,0,0,0.12);
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      font-size: 0.7rem;
      font-weight: 600;
    }

    .user-avatar:first-child {
      margin-left: 0;
    }

    .user-avatar.user1 {
      background: linear-gradient(135deg, #f59e0b, #f97316);
    }

    .user-avatar.user2 {
      background: linear-gradient(135deg, #4169E1, #5b7ff5);
    }

    .user-avatar.user3 {
      background: linear-gradient(135deg, #10b981, #059669);
    }

    .user-avatar.user4 {
      background: linear-gradient(135deg, #8b5cf6, #7c3aed);
    }

    .floating-add-btn {
      position: fixed;
      right: 20px;
      bottom: 90px;
      background: linear-gradient(135deg, #4169E1, #5b7ff5);
      color: white;
      border: none;
      border-radius: 50%;
      width: 58px;
      height: 58px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.4rem;
      cursor: pointer;
      box-shadow: 0 6px 20px rgba(65, 105, 225, 0.4);
      z-index: 99;
      transition: all 0.3s ease;
    }

    .floating-add-btn:hover {
      transform: scale(1.08) rotate(90deg);
      box-shadow: 0 8px 25px rgba(65, 105, 225, 0.5);
    }

    .floating-add-btn:active {
      transform: scale(0.95) rotate(90deg);
    }

    .modal {
      display: none;
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background-color: rgba(0, 0, 0, 0.3);
      z-index: 1000;
      animation: fadeIn 0.3s ease;
    }

    @keyframes fadeIn {
      from { opacity: 0; }
      to { opacity: 1; }
    }

    @keyframes slideUp {
      from { transform: translateY(100%); }
      to { transform: translateY(0); }
    }

    .modal-content {
      position: absolute;
      bottom: 0;
      left: 0;
      right: 0;
      background-color: white;
      border-top-left-radius: 30px;
      border-top-right-radius: 30px;
      width: 100%;
      max-height: 90vh;
      overflow-y: auto;
      box-shadow: 0 -5px 30px rgba(0, 0, 0, 0.15);
      animation: slideUp 0.3s ease;
    }

    .modal-header {
      background: linear-gradient(135deg, #4169E1, #1e3a8a);
      color: white;
      padding: 25px 20px;
      border-top-left-radius: 30px;
      border-top-right-radius: 30px;
      position: relative;
      text-align: center;
    }

    .modal-back-btn {
      position: absolute;
      left: 15px;
      top: 50%;
      transform: translateY(-50%);
      background: rgba(255, 255, 255, 0.2);
      border: none;
      color: white;
      width: 40px;
      height: 40px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      font-size: 1.2rem;
      transition: all 0.3s;
    }

    .modal-back-btn:hover {
      background: rgba(255, 255, 255, 0.3);
    }

    .modal-header h3 {
      color: white;
      font-size: 1.3rem;
      margin: 0;
      font-weight: 600;
    }

    .modal-body {
      padding: 25px 20px;
    }

    .form-title {
      font-size: 1.1rem;
      font-weight: 700;
      color: #333;
      margin-bottom: 25px;
    }

    .form-group {
      margin-bottom: 20px;
    }

    .form-group label {
      display: block;
      margin-bottom: 8px;
      color: #333;
      font-weight: 500;
      font-size: 0.9rem;
    }

    .form-group input,
    .form-group select,
    .form-group textarea {
      width: 100%;
      padding: 14px 16px;
      border: 1px solid #ddd;
      border-radius: 8px;
      font-size: 0.95rem;
      background: white;
      transition: all 0.3s;
      font-family: 'Poppins', sans-serif;
    }

    .form-group input::placeholder,
    .form-group textarea::placeholder {
      color: #999;
    }

    .form-group input:focus,
    .form-group select:focus,
    .form-group textarea:focus {
      outline: none;
      border-color: #4169E1;
      box-shadow: 0 0 0 3px rgba(65, 105, 225, 0.1);
    }

    .form-group textarea {
      resize: vertical;
      min-height: 100px;
    }

    .date-input-wrapper {
      position: relative;
    }

    .date-input-wrapper input {
      padding-right: 45px;
    }

    .date-input-wrapper i {
      position: absolute;
      right: 15px;
      top: 50%;
      transform: translateY(-50%);
      color: #666;
      pointer-events: none;
    }

    .form-row {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 15px;
    }

    .form-row .form-group {
      margin-bottom: 0;
    }

    .user-selection {
      position: relative;
    }

    .user-selection input {
      cursor: pointer;
    }

    .user-dropdown {
      position: absolute;
      top: 100%;
      left: 0;
      right: 0;
      background: white;
      border: 1px solid #ddd;
      border-radius: 8px;
      max-height: 200px;
      overflow-y: auto;
      display: none;
      z-index: 10;
      box-shadow: 0 4px 12px rgba(0,0,0,0.1);
      margin-top: 5px;
    }

    .user-dropdown.active {
      display: block;
    }

    .user-dropdown-item {
      padding: 12px 16px;
      cursor: pointer;
      transition: background 0.2s;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .user-dropdown-item:hover {
      background: #f8faff;
    }

    .user-dropdown-item.selected {
      background: #eff6ff;
      color: #4169E1;
      font-weight: 500;
    }

    .user-dropdown-avatar {
      width: 30px;
      height: 30px;
      border-radius: 50%;
      background: linear-gradient(135deg, #667eea, #764ba2);
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      font-size: 0.8rem;
      font-weight: 600;
    }

    .divider {
      height: 1px;
      background: #e5e7eb;
      margin: 25px 0;
    }

    .form-actions {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 15px;
      margin-top: 30px;
      padding: 20px;
      background: white;
    }

    .btn {
      padding: 15px 30px;
      border: none;
      border-radius: 10px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.3s;
      font-size: 1rem;
      font-family: 'Poppins', sans-serif;
    }

    .btn-cancel {
      background: white;
      color: #333;
      border: 1px solid #ddd;
    }

    .btn-cancel:hover {
      background: #f5f5f5;
    }

    .btn-save {
      background: #4169E1;
      color: white;
      border: none;
    }

    .btn-save:hover {
      background: #1e3a8a;
      box-shadow: 0 4px 12px rgba(65, 105, 225, 0.3);
    }

    .no-results {
      text-align: center;
      padding: 60px 20px;
      color: #666;
    }

    .no-results i {
      font-size: 4rem;
      color: #ddd;
      margin-bottom: 20px;
    }

    .no-results p {
      margin-bottom: 15px;
      font-size: 1.1rem;
    }

    .bottom-nav {
      position: fixed;
      bottom: 20px;
      left: 50%;
      transform: translateX(-50%);
      background: #ffffff;
      display: flex;
      justify-content: center;
      align-items: center;
      gap: 5px;
      width: auto;
      max-width: 90%;
      padding: 8px;
      border-radius: 50px;
      box-shadow: 0 4px 15px rgba(0,0,0,0.1);
      z-index: 100;
    }

    .bottom-nav a {
      text-align: center;
      color: #9ca3af;
      text-decoration: none;
      font-weight: 500;
      border-radius: 25px;
      padding: 11px 20px;
      font-size: 15px;
      transition: all 0.3s ease;
      display: inline-flex;
      align-items: center;
      gap: 7px;
      white-space: nowrap;
    }

    .bottom-nav a i {
      font-size: 17px;
    }

    .bottom-nav a.active { 
      background: #4169E1; 
      color: #fff;
    }

    .bottom-nav a:not(.active):hover {
      color: #4169E1;
      background: #f3f4f6;
    }

    @media (max-width: 480px) {
      .bottom-nav {
        bottom: 10px;
        padding: 6px 8px;
        gap: 4px;
      }

      .bottom-nav a {
        padding: 10px 16px;
        font-size: 13px;
        gap: 6px;
      }

      .bottom-nav a i {
        font-size: 16px;
      }
    }

    .subtasks-section {
      margin-top: 20px;
    }
    
    .subtask-item {
      display: flex;
      align-items: flex-start;
      gap: 12px;
      padding: 14px;
      background: #f8faff;
      border-radius: 8px;
      margin-bottom: 10px;
      transition: all 0.3s;
    }
    
    .subtask-item:hover {
      background: #eff6ff;
      box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    }
    
    .subtask-checkbox {
      width: 20px;
      height: 20px;
      border-radius: 4px;
      border: 2px solid #ddd;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      transition: all 0.3s;
      flex-shrink: 0;
    }
    
    .subtask-checkbox:hover {
      border-color: #10b981;
      transform: scale(1.1);
    }
    
    .subtask-checkbox.checked {
      background: #10b981;
      border-color: #10b981;
      color: white;
    }
    
    .subtask-content {
      flex: 1;
    }
    
    .subtask-title {
      font-size: 0.9rem;
      margin-bottom: 4px;
    }
    
    .subtask-title.completed {
      text-decoration: line-through;
      color: #9ca3af;
    }
    
    .subtask-assigned {
      font-size: 0.75rem;
      color: #6b7280;
      font-style: italic;
    }
    
    .subtask-completed-by {
      font-size: 0.75rem;
      color: #10b981;
      font-style: italic;
    }
    
    .add-subtask-form {
      display: flex;
      gap: 10px;
      margin-top: 15px;
    }
    
    .add-subtask-form input {
      flex: 1;
      padding: 10px 12px;
      border: 1px solid #ddd;
      border-radius: 8px;
      font-size: 0.9rem;
    }
    
    .add-subtask-form button {
      padding: 10px 15px;
      background: #4169E1;
      color: white;
      border: none;
      border-radius: 8px;
      cursor: pointer;
    }
    
    .progress-info {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-top: 10px;
      font-size: 0.85rem;
      color: #6b7280;
    }
    
    .progress-stats {
      font-weight: 600;
      color: #4169E1;
    }

    .subtask-input-item {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 10px;
      background: #f8faff;
      border-radius: 8px;
      margin-bottom: 8px;
    }
    
    .subtask-input-content {
      flex: 1;
      display: flex;
      gap: 10px;
      align-items: center;
    }
    
    .subtask-input-content input {
      flex: 1;
      padding: 8px 12px;
      border: 1px solid #ddd;
      border-radius: 6px;
      font-size: 0.9rem;
    }
    
    .subtask-assign-select {
      min-width: 120px;
      padding: 8px 12px;
      border: 1px solid #ddd;
      border-radius: 6px;
      font-size: 0.8rem;
      background: white;
    }
    
    .subtask-input-item button {
      background: #ef4444;
      color: white;
      border: none;
      border-radius: 6px;
      width: 30px;
      height: 30px;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .assignment-badge {
      display: inline-block;
      padding: 2px 8px;
      background: #dbeafe;
      color: #1e40af;
      border-radius: 12px;
      font-size: 0.7rem;
      font-weight: 500;
      margin-left: 8px;
    }

    .quick-assign-section {
      background: #f0f9ff;
      padding: 15px;
      border-radius: 10px;
      margin-bottom: 20px;
      border: 1px solid #bae6fd;
    }

    .quick-assign-title {
      font-size: 0.9rem;
      font-weight: 600;
      color: #0369a1;
      margin-bottom: 10px;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .quick-assign-users {
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
    }

    .quick-assign-user {
      display: flex;
      align-items: center;
      gap: 6px;
      padding: 6px 12px;
      background: white;
      border: 1px solid #bae6fd;
      border-radius: 20px;
      cursor: pointer;
      transition: all 0.3s;
      font-size: 0.8rem;
    }

    .quick-assign-user:hover {
      background: #dbeafe;
      border-color: #4169E1;
    }

    .quick-assign-user.selected {
      background: #4169E1;
      color: white;
      border-color: #4169E1;
    }

    .quick-assign-avatar {
      width: 20px;
      height: 20px;
      border-radius: 50%;
      background: linear-gradient(135deg, #667eea, #764ba2);
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      font-size: 0.6rem;
      font-weight: 600;
    }

    .file-upload-section {
      background: #f0f9ff;
      padding: 15px;
      border-radius: 10px;
      margin-bottom: 20px;
      border: 1px solid #bae6fd;
    }

    .file-upload-title {
      font-size: 0.9rem;
      font-weight: 600;
      color: #0369a1;
      margin-bottom: 10px;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .file-upload-area {
      border: 2px dashed #bae6fd;
      border-radius: 8px;
      padding: 20px;
      text-align: center;
      cursor: pointer;
      transition: all 0.3s;
      background: white;
    }

    .file-upload-area:hover {
      border-color: #4169E1;
      background: #f8faff;
    }

    .file-upload-area.dragover {
      border-color: #4169E1;
      background: #eff6ff;
    }

    .file-upload-icon {
      font-size: 2rem;
      color: #4169E1;
      margin-bottom: 10px;
    }

    .file-upload-text {
      color: #6b7280;
      font-size: 0.9rem;
      margin-bottom: 5px;
    }

    .file-upload-hint {
      color: #9ca3af;
      font-size: 0.8rem;
    }

    .file-preview-container {
      margin-top: 15px;
    }

    .file-preview-item {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 10px;
      background: white;
      border: 1px solid #e5e7eb;
      border-radius: 6px;
      margin-bottom: 8px;
    }

    .file-preview-icon {
      color: #4169E1;
      font-size: 1.2rem;
    }

    .file-preview-info {
      flex: 1;
    }

    .file-preview-name {
      font-size: 0.9rem;
      font-weight: 500;
      color: #333;
    }

    .file-preview-size {
      font-size: 0.75rem;
      color: #6b7280;
    }

    .file-preview-remove {
      background: #ef4444;
      color: white;
      border: none;
      border-radius: 4px;
      width: 24px;
      height: 24px;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 0.8rem;
    }

    .attachments-section {
      margin-top: 20px;
    }

    .attachments-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
      gap: 10px;
      margin-top: 10px;
    }

    .attachment-item {
      position: relative;
      border-radius: 8px;
      overflow: hidden;
      cursor: pointer;
      transition: transform 0.2s;
    }

    .attachment-item:hover {
      transform: scale(1.05);
    }

    .attachment-image {
      width: 100%;
      height: 80px;
      object-fit: cover;
      border-radius: 8px;
    }

    .attachment-file {
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      background: #f3f4f6;
      border-radius: 8px;
      padding: 15px;
      text-align: center;
    }

    .attachment-file-icon {
      font-size: 1.5rem;
      color: #6b7280;
      margin-bottom: 5px;
    }

    .attachment-file-name {
      font-size: 0.7rem;
      color: #333;
      word-break: break-all;
    }

    .attachment-remove {
      position: absolute;
      top: 5px;
      right: 5px;
      background: rgba(239, 68, 68, 0.8);
      color: white;
      border: none;
      border-radius: 50%;
      width: 20px;
      height: 20px;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 0.7rem;
    }

    @keyframes slideIn {
      from {
        transform: translateX(100%);
        opacity: 0;
      }
      to {
        transform: translateX(0);
        opacity: 1;
      }
    }

    /* ============================================= */
    /* 🔧 PERBAIKAN 6: STYLE UNTUK PROGRESS INVALID */
    /* ============================================= */
    .progress-bar-fill.invalid {
      background: linear-gradient(90deg, #ef4444, #f87171);
    }

    .data-consistency-warning {
      background: #fef3f2;
      border: 1px solid #fecaca;
      border-radius: 8px;
      padding: 10px;
      margin: 10px 0;
      font-size: 0.8rem;
      color: #dc2626;
    }

    .data-consistency-warning i {
      color: #dc2626;
      margin-right: 5px;
    }
  </style>
</head>
<body>

  <header>
    <div class="header-content">
      <button class="back-btn" onclick="window.location.href='dashboard.php'">
        <i class="fas fa-arrow-left"></i>
        <span class="fa-fallback fa-arrow-left"></span>
      </button>
      <div class="header-title">Tugas</div>
    </div>
  </header>

  <div class="content">
    <div class="search-box">
      <i class="fas fa-search"></i>
      <span class="fa-fallback fa-search"></span>
      <input type="text" placeholder="Search task" id="searchInput">
    </div>

    <div class="filter-tabs">
      <button class="filter-tab active" data-status="all">Semua Tugas</button>
      <button class="filter-tab" data-status="todo">Belum Dimulai</button>
      <button class="filter-tab" data-status="progress">Sedang Berjalan</button>
      <button class="filter-tab" data-status="completed">Selesai</button>
    </div>

    <!-- ============================================= -->
    <!-- 🔧 PERBAIKAN 7: TAMPILKAN WARNING JIKA ADA DATA INKONSISTEN -->
    <!-- ============================================= -->
    <?php
    // Cek data yang inkonsisten
    $inconsistentQuery = $mysqli->query("
        SELECT COUNT(*) as inconsistent_count 
        FROM tasks 
        WHERE (progress > 0 AND category = 'Belum Dijalankan') 
           OR (progress = 0 AND category != 'Belum Dijalankan')
           OR progress NOT BETWEEN 0 AND 100
    ");
    $inconsistentData = $inconsistentQuery->fetch_assoc();
    
    if ($inconsistentData['inconsistent_count'] > 0) {
        echo '<div class="data-consistency-warning">';
        echo '<i class="fas fa-exclamation-triangle"></i>';
        echo '<span class="fa-fallback">⚠️</span>';
        echo 'Ditemukan ' . $inconsistentData['inconsistent_count'] . ' data yang tidak konsisten. Data telah diperbaiki otomatis.';
        echo '</div>';
    }
    ?>

    <div id="tasksContainer"></div>
  </div>

  <button class="floating-add-btn" id="addTaskBtn">
    <i class="fas fa-plus"></i>
    <span class="fa-fallback fa-plus"></span>
  </button>

  <div class="modal" id="addTaskModal">
    <div class="modal-content">
      <div class="modal-header">
        <button class="modal-back-btn" id="closeModalBtn">
          <i class="fas fa-arrow-left"></i>
          <span class="fa-fallback fa-arrow-left"></span>
        </button>
        <h3>Tugas Baru</h3>
      </div>
      
      <div class="modal-body">
        <div class="form-title">Form Tugas - Bagikan ke Teman</div>
        
        <form id="addTaskForm" enctype="multipart/form-data">
          <div class="form-group">
            <label for="taskTitle">Judul Tugas</label>
            <input type="text" id="taskTitle" placeholder="Contoh: Develop Website E-commerce" required>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label for="startDate">Tanggal Mulai</label>
              <div class="date-input-wrapper">
                <input type="date" id="startDate" required>
                <i class="far fa-calendar-alt"></i>
                <span class="fa-fallback fa-calendar-alt"></span>
              </div>
            </div>

            <div class="form-group">
              <label for="endDate">Tanggal Selesai</label>
              <div class="date-input-wrapper">
                <input type="date" id="endDate" required>
                <i class="far fa-calendar-alt"></i>
                <span class="fa-fallback fa-calendar-alt"></span>
              </div>
            </div>
          </div>

          <div class="divider"></div>

          <div class="file-upload-section">
            <div class="file-upload-title">
              <i class="fas fa-paperclip"></i>
              <span class="fa-fallback fa-paperclip"></span>
              Lampirkan Foto/Dokumen:
            </div>
            <div class="file-upload-area" id="fileUploadArea">
              <div class="file-upload-icon">
                <i class="fas fa-cloud-upload-alt"></i>
                <span class="fa-fallback fa-cloud-upload-alt"></span>
              </div>
              <div class="file-upload-text">Klik atau drag file ke sini untuk upload</div>
              <div class="file-upload-hint">Maksimal 5 file, masing-masing maksimal 5MB</div>
              <input type="file" id="fileInput" multiple accept="image/*,.pdf,.doc,.docx" style="display: none;">
            </div>
            <div class="file-preview-container" id="filePreviewContainer"></div>
          </div>

          <div class="quick-assign-section">
            <div class="quick-assign-title">
              <i class="fas fa-users"></i>
              <span class="fa-fallback fa-users"></span>
              Pilih Teman untuk Bagi Tugas:
            </div>
            <div class="quick-assign-users" id="quickAssignUsers">
              <?php
              $userIndex = 1;
              $usersResult->data_seek(0);
              while ($userRow = $usersResult->fetch_assoc()) {
                  $initial = strtoupper(substr($userRow['username'], 0, 1));
                  $userClass = 'user' . ($userIndex % 4 + 1);
                  echo '<div class="quick-assign-user" data-user-id="'.$userRow['id'].'" data-user-name="'.$userRow['username'].'">';
                  echo '<div class="quick-assign-avatar '.$userClass.'">'.$initial.'</div>';
                  echo '<span>'.$userRow['username'].'</span>';
                  echo '</div>';
                  $userIndex++;
              }
              ?>
            </div>
          </div>

          <div class="form-group">
            <label for="assignMember">Anggota Tim yang Dipilih</label>
            <div class="user-selection">
              <input type="text" id="assignMember" placeholder="Klik untuk pilih teman..." readonly>
              <div class="user-dropdown" id="userDropdown">
                <?php
                $usersResult->data_seek(0);
                $userIndex = 1;
                while ($userRow = $usersResult->fetch_assoc()) {
                    $initial = strtoupper(substr($userRow['username'], 0, 1));
                    $userClass = 'user' . ($userIndex % 4 + 1);
                    echo '<div class="user-dropdown-item" data-user-id="'.$userRow['id'].'" data-user-name="'.$userRow['username'].'">';
                    echo '<div class="user-dropdown-avatar '.$userClass.'">'.$initial.'</div>';
                    echo '<span>'.$userRow['username'].'</span>';
                    echo '</div>';
                    $userIndex++;
                }
                ?>
              </div>
            </div>
          </div>

          <div class="form-group">
            <label>Subtasks / Pekerjaan (Bisa assign ke teman spesifik)</label>
            <div id="subtasksContainer"></div>
            <div class="add-subtask-form">
              <input type="text" id="newSubtask" placeholder="Tambah pekerjaan...">
              <select id="subtaskAssign" class="subtask-assign-select">
                <option value="">Pilih teman...</option>
                <?php
                $usersResult->data_seek(0);
                while ($userRow = $usersResult->fetch_assoc()) {
                    echo '<option value="'.$userRow['username'].'">'.$userRow['username'].'</option>';
                }
                ?>
              </select>
              <button type="button" onclick="addSubtaskInput()">
                <i class="fas fa-plus"></i>
                <span class="fa-fallback fa-plus"></span>
              </button>
            </div>
          </div>

          <div class="form-group">
            <label for="taskNote">Catatan</label>
            <textarea id="taskNote" placeholder="Tambahkan catatan atau instruksi..."></textarea>
          </div>

          <div class="form-actions">
            <button type="button" class="btn btn-cancel" id="cancelBtn">Batal</button>
            <button type="submit" class="btn btn-save">Bagikan Tugas</button>
          </div>
        </form>
      </div>
    </div>
  </div>

   <div class="bottom-nav">
    <a href="dashboard.php">
      <i class="fa-solid fa-house"></i>
      <span class="fa-fallback fa-house"></span>
      <span>Home</span>
    </a>
    <a href="tasks.php" class="active">
      <i class="fa-solid fa-list-check"></i>
      <span class="fa-fallback fa-list-check"></span>
      <span>Tasks</span>
    </a>
    <a href="users.php">
      <i class="fa-solid fa-user-group"></i>
      <span class="fa-fallback fa-user-group"></span>
    <a href="profile.php">
      <i class="fa-solid fa-user"></i>
      <span class="fa-fallback fa-user"></span>
      <span>Profile</span>
    </a>
   </div>

  <script>
    // Fungsi untuk fallback icons
    function loadFallbackIcons() {
        console.log('Font Awesome gagal load, menggunakan fallback icons');
        document.body.classList.remove('font-awesome-loaded');
        
        // Sembunyikan semua icon Font Awesome
        const faIcons = document.querySelectorAll('.fas, .far, .fa-solid, .fa-regular, .fa-bold');
        faIcons.forEach(icon => {
            icon.style.display = 'none';
        });
        
        // Tampilkan fallback icons
        const fallbacks = document.querySelectorAll('.fa-fallback');
        fallbacks.forEach(fallback => {
            fallback.style.display = 'inline-block';
        });
    }

    // Deteksi jika Font Awesome berhasil load
    function checkFontAwesome() {
        setTimeout(function() {
            const testIcon = document.createElement('i');
            testIcon.className = 'fas fa-check';
            testIcon.style.position = 'absolute';
            testIcon.style.left = '-9999px';
            document.body.appendChild(testIcon);
            
            const faLoaded = window.getComputedStyle(testIcon).fontFamily.includes('Font Awesome');
            if (faLoaded) {
                document.body.classList.add('font-awesome-loaded');
                console.log('Font Awesome berhasil di-load');
            } else {
                loadFallbackIcons();
            }
            
            document.body.removeChild(testIcon);
        }, 1000);
    }

    // =============================================
    // 🔧 PERBAIKAN 8: VALIDASI DATA DI JAVASCRIPT
    // =============================================
    function validateTaskProgress(progress) {
        if (typeof progress !== 'number' || isNaN(progress)) {
            return 0;
        }
        if (progress < 0) return 0;
        if (progress > 100) return 100;
        return Math.round(progress);
    }

    function getTaskCategoryAndStatus(progress) {
        progress = validateTaskProgress(progress);
        
        if (progress === 0) {
            return { category: 'Belum Dijalankan', status: 'todo' };
        } else if (progress > 0 && progress < 100) {
            return { category: 'Sedang Berjalan', status: 'progress' };
        } else {
            return { category: 'Selesai', status: 'completed' };
        }
    }

    // Inisialisasi tasks array dengan data dari PHP
    const tasksFromDB = <?php
        $tasksArray = [];
        if (!empty($tasks)) {
            foreach ($tasks as $task) {
                $tasksArray[] = [
                    'id' => (int)$task['id'],
                    'title' => $task['title'],
                    'category' => $task['category'],
                    'progress' => validateTaskProgress($task['progress']),
                    'status' => $task['status'],
                    'assigned_users' => $task['assigned_users'],
                    'tasks' => [
                        'completed' => (int)$task['tasks_completed'], 
                        'total' => (int)$task['tasks_total']
                    ],
                    'comments' => (int)$task['comments'],
                    'start_date' => $task['start_date'],
                    'end_date' => $task['end_date'],
                    'note' => $task['note'],
                    'attachments' => $task['attachments']
                ];
            }
        }
        echo json_encode($tasksArray);
    ?>;

    let tasks = tasksFromDB || []; // Fallback ke array kosong jika null
    let selectedUsers = [];
    let currentTaskId = null;
    let subtasks = [];
    let selectedFiles = [];

    const tasksContainer = document.getElementById('tasksContainer');
    const searchInput = document.getElementById('searchInput');
    const addTaskBtn = document.getElementById('addTaskBtn');
    const addTaskModal = document.getElementById('addTaskModal');
    const addTaskForm = document.getElementById('addTaskForm');
    const cancelBtn = document.getElementById('cancelBtn');
    const closeModalBtn = document.getElementById('closeModalBtn');
    const filterTabs = document.querySelectorAll('.filter-tab');
    const assignMemberInput = document.getElementById('assignMember');
    const userDropdown = document.getElementById('userDropdown');
    const subtasksContainer = document.getElementById('subtasksContainer');
    const quickAssignUsers = document.getElementById('quickAssignUsers');
    const fileUploadArea = document.getElementById('fileUploadArea');
    const fileInput = document.getElementById('fileInput');
    const filePreviewContainer = document.getElementById('filePreviewContainer');

    function initApp() {
      console.log('📊 Tasks loaded:', tasks.length);
      console.log('📋 Tasks data:', tasks);
      
      // Validasi ulang semua tasks
      tasks.forEach(task => {
        task.progress = validateTaskProgress(task.progress);
        const { category, status } = getTaskCategoryAndStatus(task.progress);
        task.category = category;
        task.status = status;
      });

      if (tasks.length === 0) {
        console.log('⚠️ Tidak ada tugas di database');
        showNoTasksMessage();
      }
      
      renderTasks();
      setupEventListeners();
      setupFileUpload();
      setupDateDefaults();
      checkFontAwesome(); // Check Font Awesome load
    }

    function showNoTasksMessage() {
        const container = document.getElementById('tasksContainer');
        if (container) {
            container.innerHTML = `
                <div class="no-results">
                    <i class="fas fa-tasks"></i>
                    <span class="fa-fallback fa-list-check"></span>
                    <p>Belum ada tugas</p>
                    <p>Buat tugas baru dan bagikan ke teman-teman!</p>
                    <button onclick="document.getElementById('addTaskBtn').click()" 
                            style="margin-top: 15px; padding: 10px 20px; background: #4169E1; color: white; border: none; border-radius: 8px; cursor: pointer;">
                        <i class="fas fa-plus"></i>
                        <span class="fa-fallback fa-plus"></span>
                        Buat Tugas Pertama
                    </button>
                </div>
            `;
        }
    }

    function setupFileUpload() {
      fileUploadArea.addEventListener('click', () => {
        fileInput.click();
      });

      fileInput.addEventListener('change', handleFileSelect);

      fileUploadArea.addEventListener('dragover', (e) => {
        e.preventDefault();
        fileUploadArea.classList.add('dragover');
      });

      fileUploadArea.addEventListener('dragleave', () => {
        fileUploadArea.classList.remove('dragover');
      });

      fileUploadArea.addEventListener('drop', (e) => {
        e.preventDefault();
        fileUploadArea.classList.remove('dragover');
        
        if (e.dataTransfer.files.length > 0) {
          fileInput.files = e.dataTransfer.files;
          handleFileSelect();
        }
      });
    }

    function setupDateDefaults() {
      const today = new Date().toISOString().split('T')[0];
      const threeDaysLater = new Date();
      threeDaysLater.setDate(threeDaysLater.getDate() + 3);
      const threeDaysLaterStr = threeDaysLater.toISOString().split('T')[0];

      document.getElementById('startDate').value = today;
      document.getElementById('startDate').min = today;
      document.getElementById('endDate').value = threeDaysLaterStr;
      document.getElementById('endDate').min = today;
    }

    function handleFileSelect() {
      const files = Array.from(fileInput.files);
      
      const validFiles = files.filter(file => {
        const maxSize = 5 * 1024 * 1024;
        if (file.size > maxSize) {
          alert(`File ${file.name} terlalu besar. Maksimal 5MB.`);
          return false;
        }
        return true;
      });

      if (selectedFiles.length + validFiles.length > 5) {
        alert('Maksimal 5 file yang dapat diupload.');
        return;
      }

      selectedFiles = [...selectedFiles, ...validFiles];
      renderFilePreviews();
      fileInput.value = '';
    }

    function renderFilePreviews() {
      filePreviewContainer.innerHTML = '';

      selectedFiles.forEach((file, index) => {
        const fileSize = (file.size / (1024 * 1024)).toFixed(2);
        const isImage = file.type.startsWith('image/');
        
        const previewItem = document.createElement('div');
        previewItem.className = 'file-preview-item';
        
        previewItem.innerHTML = `
          <div class="file-preview-icon">
            <i class="fas ${isImage ? 'fa-image' : 'fa-file'}"></i>
            <span class="fa-fallback ${isImage ? 'fa-image' : 'fa-file'}"></span>
          </div>
          <div class="file-preview-info">
            <div class="file-preview-name">${file.name}</div>
            <div class="file-preview-size">${fileSize} MB</div>
          </div>
          <button type="button" class="file-preview-remove" onclick="removeFile(${index})">
            <i class="fas fa-times"></i>
            <span class="fa-fallback fa-times"></span>
          </button>
        `;
        
        filePreviewContainer.appendChild(previewItem);
      });
    }

    function removeFile(index) {
      selectedFiles.splice(index, 1);
      renderFilePreviews();
    }

    function renderTasks(filteredTasks = null) {
      const tasksToRender = filteredTasks || tasks;
      const container = document.getElementById('tasksContainer');
      
      if (!container) {
        console.error('❌ tasksContainer tidak ditemukan');
        return;
      }
      
      if (tasksToRender.length === 0) {
        showNoTasksMessage();
        return;
      }

      container.innerHTML = tasksToRender.map(task => {
        const progress = validateTaskProgress(task.progress);
        const { category, status } = getTaskCategoryAndStatus(progress);
        const categoryClass = status === 'progress' ? 'sedang' : status === 'completed' ? 'selesai' : '';
        const assignedUsersArray = task.assigned_users ? task.assigned_users.split(',') : [];
        const hasAttachments = task.attachments && task.attachments.trim() !== '';
        const isProgressValid = progress >= 0 && progress <= 100;
        
        return `
          <div class="task-card" onclick="window.location.href='task_detail.php?id=${task.id}'">
            <div class="task-header">
              <div>
                <div class="task-category ${categoryClass}">${category}</div>
                <div class="task-title">${task.title}</div>
              </div>

              <button class="task-menu" onclick="event.stopPropagation(); toggleTaskMenu(${task.id})">
                <i class="fas fa-ellipsis-v"></i>
                <span class="fa-fallback fa-ellipsis-v"></span>
                <div class="task-dropdown-menu" id="menu-${task.id}">
                  <div class="task-dropdown-item" onclick="event.stopPropagation(); window.location.href='task_detail.php?id=${task.id}'">
                    <i class="fas fa-eye"></i>
                    <span class="fa-fallback fa-eye"></span>
                    Lihat Detail
                  </div>
                  <div class="task-dropdown-item delete" onclick="event.stopPropagation(); confirmDelete(${task.id})">
                    <i class="fas fa-trash"></i>
                    <span class="fa-fallback fa-trash"></span>
                    Hapus
                  </div>
                </div>
              </button>
            </div>

            <div class="progress-section">
              <div class="progress-label">
                <span>Progress</span>
                <span class="progress-percentage ${!isProgressValid ? 'invalid' : ''}">${progress}%</span>
              </div>
              <div class="progress-bar-container">
                <div class="progress-bar-fill ${!isProgressValid ? 'invalid' : ''}" style="width: ${progress}%"></div>
              </div>
            </div>

            <div class="task-stats">
              <div class="stat-item" title="Subtasks completed">
                <i class="far fa-check-square"></i>
                <span class="fa-fallback fa-check-square"></span>
                <span>${task.tasks.completed}</span>
              </div>

              <div class="stat-item" title="Total tasks">
                <i class="far fa-list-alt"></i>
                <span class="fa-fallback fa-list-alt"></span>
                <span>${task.tasks.total}</span>
              </div>

              <div class="stat-item" title="Komentar">
                <i class="far fa-comment"></i>
                <span class="fa-fallback fa-comment"></span>
                <span>${task.comments}</span>
              </div>

              ${hasAttachments ? `
                <div class="stat-item" title="Lampiran">
                  <i class="fas fa-paperclip"></i>
                  <span class="fa-fallback fa-paperclip"></span>
                  <span>${task.attachments.split(',').length}</span>
                </div>
              ` : ''}

              <div class="assigned-users">
                ${assignedUsersArray.slice(0, 3).map((userName, index) => {
                  const initial = userName.trim().charAt(0).toUpperCase();
                  const userClass = `user${(index % 4) + 1}`;
                  return `<div class="user-avatar ${userClass}" title="${userName}">${initial}</div>`;
                }).join('')}
                ${assignedUsersArray.length > 3 ? 
                  `<div class="user-avatar" style="background: #6b7280;">+${assignedUsersArray.length - 3}</div>` 
                  : ''}
              </div>
            </div>
          </div>
        `;
      }).join('');
    }

    function setupEventListeners() {
      // Modal event listeners
      addTaskBtn.addEventListener('click', () => {
        addTaskModal.style.display = 'block';
        document.body.style.overflow = 'hidden';
      });

      closeModalBtn.addEventListener('click', () => {
        addTaskModal.style.display = 'none';
        document.body.style.overflow = 'auto';
      });

      cancelBtn.addEventListener('click', () => {
        addTaskModal.style.display = 'none';
        document.body.style.overflow = 'auto';
      });

      // User selection
      assignMemberInput.addEventListener('click', () => {
        userDropdown.classList.toggle('active');
      });

      document.querySelectorAll('.user-dropdown-item').forEach(item => {
        item.addEventListener('click', () => {
          const userName = item.getAttribute('data-user-name');
          selectedUsers = [userName];
          assignMemberInput.value = userName;
          userDropdown.classList.remove('active');
        });
      });

      // Quick assign users
      document.querySelectorAll('.quick-assign-user').forEach(user => {
        user.addEventListener('click', () => {
          user.classList.toggle('selected');
          const userName = user.getAttribute('data-user-name');
          
          if (user.classList.contains('selected')) {
            if (!selectedUsers.includes(userName)) {
              selectedUsers.push(userName);
            }
          } else {
            selectedUsers = selectedUsers.filter(u => u !== userName);
          }
          
          assignMemberInput.value = selectedUsers.join(', ');
        });
      });

      // Filter tabs
      filterTabs.forEach(tab => {
        tab.addEventListener('click', () => {
          filterTabs.forEach(t => t.classList.remove('active'));
          tab.classList.add('active');
          
          const status = tab.getAttribute('data-status');
          let filteredTasks = tasks;
          
          if (status !== 'all') {
            filteredTasks = tasks.filter(task => task.status === status);
          }
          
          renderTasks(filteredTasks);
        });
      });

      // Search functionality
      searchInput.addEventListener('input', (e) => {
        const searchTerm = e.target.value.toLowerCase();
        const filteredTasks = tasks.filter(task => 
          task.title.toLowerCase().includes(searchTerm) ||
          task.category.toLowerCase().includes(searchTerm)
        );
        renderTasks(filteredTasks);
      });

      // Form submission
      addTaskForm.addEventListener('submit', handleAddTask);
    }

    function toggleTaskMenu(taskId) {
      const menu = document.getElementById(`menu-${taskId}`);
      const allMenus = document.querySelectorAll('.task-dropdown-menu');
      
      allMenus.forEach(m => {
        if (m.id !== `menu-${taskId}`) {
          m.classList.remove('active');
        }
      });
      
      menu.classList.toggle('active');
    }

    function confirmDelete(taskId) {
      if (!confirm('Yakin ingin menghapus tugas ini?')) {
        return;
      }

      const formData = new FormData();
      formData.append('action', 'delete_task');
      formData.append('taskId', taskId);

      fetch('tasks.php', {
        method: 'POST',
        body: formData
      })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          alert('Tugas berhasil dihapus');
          location.reload();
        } else {
          alert('Gagal menghapus tugas'); 
        }
      })
      .catch(err => {
        console.error(err);
        alert('Terjadi kesalahan');
      });
    }

    function addSubtaskInput() {
      const newSubtaskInput = document.getElementById('newSubtask');
      const subtaskAssign = document.getElementById('subtaskAssign');
      
      if (!newSubtaskInput.value.trim()) {
        alert('Masukkan judul subtask terlebih dahulu');
        return;
      }
      
      const subtaskItem = document.createElement('div');
      subtaskItem.className = 'subtask-input-item';
      subtaskItem.innerHTML = `
        <div class="subtask-input-content">
          <input type="text" value="${newSubtaskInput.value}" readonly>
          <select class="subtask-assign-select" disabled>
            <option value="">Pilih teman...</option>
            <?php
            $usersResult->data_seek(0);
            while ($userRow = $usersResult->fetch_assoc()) {
                echo '<option value="'.$userRow['username'].'">'.$userRow['username'].'</option>';
            }
            ?>
          </select>
        </div>
        <button type="button" onclick="this.parentElement.remove()">
          <i class="fas fa-times"></i>
          <span class="fa-fallback fa-times"></span>
        </button>
      `;
      
      // Set selected value
      const select = subtaskItem.querySelector('select');
      select.value = subtaskAssign.value;
      
      subtasksContainer.appendChild(subtaskItem);
      newSubtaskInput.value = '';
      subtaskAssign.value = '';
    }

    async function handleAddTask(e) {
      e.preventDefault();
      
      if (selectedUsers.length === 0) {
        alert('Pilih minimal 1 teman untuk dibagikan tugas');
        return;
      }
      
      const formData = new FormData();
      formData.append('action', 'add_task');
      formData.append('title', document.getElementById('taskTitle').value);
      formData.append('startDate', document.getElementById('startDate').value);
      formData.append('endDate', document.getElementById('endDate').value);
      formData.append('note', document.getElementById('taskNote').value);
      formData.append('assignedUsers', selectedUsers.join(','));
      
      // Add subtasks
      const subtaskInputs = document.querySelectorAll('.subtask-input-item input[type="text"]');
      const subtaskAssigns = document.querySelectorAll('.subtask-input-item select');
      
      subtaskInputs.forEach((input, index) => {
        formData.append('subtasks[]', input.value);
        formData.append('subtaskAssignments[]', subtaskAssigns[index].value);
      });
      
      // Add files
      selectedFiles.forEach(file => {
        formData.append('attachments[]', file);
      });
      
      try {
        const response = await fetch('tasks.php', {
          method: 'POST',
          body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
          alert(data.message);
          addTaskModal.style.display = 'none';
          document.body.style.overflow = 'auto';
          location.reload();
        } else {
          alert(data.message);
        }
      } catch (error) {
        console.error('Error:', error);
        alert('Terjadi kesalahan saat menambahkan tugas');
      }
    }

    // Close modals when clicking outside
    window.addEventListener('click', (e) => {
      if (e.target === addTaskModal) {
        addTaskModal.style.display = 'none';
        document.body.style.overflow = 'auto';
      }
      
      // Close dropdowns when clicking outside
      if (!e.target.closest('.user-selection')) {
        userDropdown.classList.remove('active');
      }
      
      if (!e.target.closest('.task-menu')) {
        document.querySelectorAll('.task-dropdown-menu').forEach(menu => {
          menu.classList.remove('active');
        });
      }
    });

    // =============================================
    // 🔧 PERBAIKAN 9: AUTO-REPAIR DATA PADA LOAD
    // =============================================
    function autoRepairInconsistentData() {
        console.log('🔧 Memeriksa dan memperbaiki data yang tidak konsisten...');
        
        tasks.forEach(task => {
            const originalProgress = task.progress;
            task.progress = validateTaskProgress(task.progress);
            
            if (originalProgress !== task.progress) {
                console.log(`📝 Memperbaiki progress task ${task.id}: ${originalProgress}% -> ${task.progress}%`);
            }
            
            const { category, status } = getTaskCategoryAndStatus(task.progress);
            if (task.category !== category || task.status !== status) {
                console.log(`📝 Memperbaiki kategori task ${task.id}: ${task.category} -> ${category}`);
                task.category = category;
                task.status = status;
            }
        });
    }

    // Jalankan auto-repair saat load
    document.addEventListener('DOMContentLoaded', function() {
        console.log('🚀 Aplikasi tasks diinisialisasi');
        autoRepairInconsistentData();
        initApp();
    });
  </script>
</body>
</html>