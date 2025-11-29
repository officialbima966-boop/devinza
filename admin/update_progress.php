<?php
require_once 'config/database.php';

if ($_POST) {
    $task_id = intval($_POST['task_id']);
    $progress = intval($_POST['progress']);
    
    // Validate progress range
    if ($progress < 0) $progress = 0;
    if ($progress > 100) $progress = 100;
    
    // Update progress
    $sql = "UPDATE tasks SET progress = ?, manual_progress = TRUE WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $progress, $task_id);
    
    if ($stmt->execute()) {
        // Update category and status based on progress
        $category = '';
        $status = '';
        
        if ($progress == 0) {
            $category = 'Belum Dijalankan';
            $status = 'todo';
        } elseif ($progress > 0 && $progress < 100) {
            $category = 'Sedang Berjalan';
            $status = 'progress';
        } else {
            $category = 'Selesai';
            $status = 'completed';
        }
        
        $update_sql = "UPDATE tasks SET category = ?, status = ? WHERE id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("ssi", $category, $status, $task_id);
        $update_stmt->execute();
        
        header("Location: task_detail.php?id=" . $task_id . "&success=1");
    } else {
        header("Location: task_detail.php?id=" . $task_id . "&error=1");
    }
    exit;
}
?>