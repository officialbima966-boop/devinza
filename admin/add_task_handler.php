<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once "../inc/koneksi.php";

// Set header JSON di awal
header('Content-Type: application/json');

// Cek login
if (!isset($_SESSION['admin'])) {
    echo json_encode(['success' => false, 'message' => 'Tidak ada session login']);
    exit;
}

$admin = $_SESSION['admin'];

// Handle add task
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validasi title
        if (!isset($_POST['title']) || empty(trim($_POST['title']))) {
            echo json_encode(['success' => false, 'message' => 'Judul tugas tidak boleh kosong']);
            exit;
        }
        
        // Validasi assigned users
        if (!isset($_POST['assignedUsers']) || empty(trim($_POST['assignedUsers']))) {
            echo json_encode(['success' => false, 'message' => 'Harus memilih minimal 1 teman']);
            exit;
        }
        
        $title = $mysqli->real_escape_string(trim($_POST['title']));
        $startDate = isset($_POST['startDate']) && !empty($_POST['startDate']) ? "'".$mysqli->real_escape_string($_POST['startDate'])."'" : 'NULL';
        $endDate = isset($_POST['endDate']) && !empty($_POST['endDate']) ? "'".$mysqli->real_escape_string($_POST['endDate'])."'" : 'NULL';
        $note = isset($_POST['note']) ? $mysqli->real_escape_string($_POST['note']) : '';
        $assignedUsers = $mysqli->real_escape_string($_POST['assignedUsers']);
        $subtasks = isset($_POST['subtasks']) ? $_POST['subtasks'] : [];
        $subtaskAssignments = isset($_POST['subtaskAssignments']) ? $_POST['subtaskAssignments'] : [];
        
        // Handle file upload
        $attachments = [];
        if (isset($_FILES['attachments']) && is_array($_FILES['attachments']['name'])) {
            $uploadDir = "../uploads/tasks/";
            
            // Create directory if not exists
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            foreach ($_FILES['attachments']['name'] as $key => $name) {
                if (!empty($name) && $_FILES['attachments']['error'][$key] === UPLOAD_ERR_OK) {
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
                VALUES ('$title', $startDate, $endDate, '$note', '$assignedUsers', '$attachmentsString', '$admin', " . count($subtasks) . ")";
        
        if ($mysqli->query($sql)) {
            $taskId = $mysqli->insert_id;
            
            // Insert subtasks
            if (is_array($subtasks) && count($subtasks) > 0) {
                foreach ($subtasks as $index => $subtaskTitle) {
                    if (!empty(trim($subtaskTitle))) {
                        $subtaskTitle = $mysqli->real_escape_string(trim($subtaskTitle));
                        $assignedTo = isset($subtaskAssignments[$index]) && !empty($subtaskAssignments[$index]) ? $mysqli->real_escape_string($subtaskAssignments[$index]) : '';
                        
                        $subtaskSql = "INSERT INTO task_subtasks (task_id, title, assigned_to) VALUES ($taskId, '$subtaskTitle', '$assignedTo')";
                        $mysqli->query($subtaskSql);
                    }
                }
            }
            
            echo json_encode(['success' => true, 'message' => 'Tugas berhasil ditambahkan!', 'taskId' => $taskId]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $mysqli->error]);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
