<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once "../inc/koneksi.php";

// Set admin session jika belum ada (untuk testing)
if (!isset($_SESSION['admin'])) {
    $_SESSION['admin'] = 'admin'; // Ganti dengan username yang valid
}

$admin = $_SESSION['admin'];

// Simulate POST request
$_POST['action'] = 'add_task';
$_POST['title'] = 'Test Task ' . date('Y-m-d H:i:s');
$_POST['startDate'] = date('Y-m-d');
$_POST['endDate'] = date('Y-m-d', strtotime('+7 days'));
$_POST['note'] = 'Test note';
$_POST['assignedUsers'] = 'admin';
$_POST['subtasks'] = ['Subtask 1', 'Subtask 2'];
$_POST['subtaskAssignments'] = ['admin', 'admin'];

header('Content-Type: application/json');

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
    $startDate = isset($_POST['startDate']) && !empty($_POST['startDate']) ? $mysqli->real_escape_string($_POST['startDate']) : NULL;
    $endDate = isset($_POST['endDate']) && !empty($_POST['endDate']) ? $mysqli->real_escape_string($_POST['endDate']) : NULL;
    $note = isset($_POST['note']) ? $mysqli->real_escape_string($_POST['note']) : '';
    $assignedUsers = $mysqli->real_escape_string($_POST['assignedUsers']);
    $subtasks = isset($_POST['subtasks']) ? $_POST['subtasks'] : [];
    $subtaskAssignments = isset($_POST['subtaskAssignments']) ? $_POST['subtaskAssignments'] : [];
    
    $attachmentsString = '';
    
    // Insert main task with NULL handling
    if ($startDate === NULL && $endDate === NULL) {
        $sql = "INSERT INTO tasks (title, note, assigned_users, attachments, created_by, tasks_total) 
                VALUES ('$title', '$note', '$assignedUsers', '$attachmentsString', '$admin', " . count($subtasks) . ")";
    } elseif ($startDate === NULL) {
        $sql = "INSERT INTO tasks (title, end_date, note, assigned_users, attachments, created_by, tasks_total) 
                VALUES ('$title', '$endDate', '$note', '$assignedUsers', '$attachmentsString', '$admin', " . count($subtasks) . ")";
    } elseif ($endDate === NULL) {
        $sql = "INSERT INTO tasks (title, start_date, note, assigned_users, attachments, created_by, tasks_total) 
                VALUES ('$title', '$startDate', '$note', '$assignedUsers', '$attachmentsString', '$admin', " . count($subtasks) . ")";
    } else {
        $sql = "INSERT INTO tasks (title, start_date, end_date, note, assigned_users, attachments, created_by, tasks_total) 
                VALUES ('$title', '$startDate', '$endDate', '$note', '$assignedUsers', '$attachmentsString', '$admin', " . count($subtasks) . ")";
    }
    
    echo "SQL: $sql\n\n";
    
    if ($mysqli->query($sql)) {
        $taskId = $mysqli->insert_id;
        
        // Insert subtasks dengan assign
        if (is_array($subtasks)) {
            foreach ($subtasks as $index => $subtaskTitle) {
                if (!empty(trim($subtaskTitle))) {
                    $subtaskTitle = $mysqli->real_escape_string(trim($subtaskTitle));
                    $assignedTo = isset($subtaskAssignments[$index]) && !empty($subtaskAssignments[$index]) ? $mysqli->real_escape_string($subtaskAssignments[$index]) : '';
                    
                    $subtaskSql = "INSERT INTO task_subtasks (task_id, title, assigned_to) VALUES ($taskId, '$subtaskTitle', '$assignedTo')";
                    $mysqli->query($subtaskSql);
                }
            }
        }
        
        echo json_encode(['success' => true, 'message' => 'Task berhasil ditambahkan!', 'taskId' => $taskId]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $mysqli->error]);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
