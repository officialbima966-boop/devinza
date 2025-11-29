<?php
require_once "../inc/koneksi.php";
session_start();

if (!isset($_POST['subtask_id'])) {
    echo json_encode(['success' => false]);
    exit;
}

$subtask_id = intval($_POST['subtask_id']);

// Ambil subtask
$q = $mysqli->prepare("SELECT task_id, is_completed FROM tasks_subtasks WHERE id = ?");
$q->bind_param("i", $subtask_id);
$q->execute();
$res = $q->get_result()->fetch_assoc();

if (!$res) {
    echo json_encode(['success' => false]);
    exit;
}

$task_id = $res['task_id'];
$new_status = $res['is_completed'] ? 0 : 1;

// Update status subtask
$u = $mysqli->prepare("UPDATE tasks_subtasks SET is_completed = ? WHERE id = ?");
$u->bind_param("ii", $new_status, $subtask_id);
$u->execute();

// Hitung ulang total subtask
$total = $mysqli->query("SELECT COUNT(*) AS c FROM tasks_subtasks WHERE task_id = $task_id")->fetch_assoc()['c'];
$done  = $mysqli->query("SELECT COUNT(*) AS c FROM tasks_subtasks WHERE task_id = $task_id AND is_completed = 1")->fetch_assoc()['c'];

// Hitung progress
$progress = $total > 0 ? round(($done / $total) * 100) : 0;

// Validasi progress 0–100
$progress = max(0, min(100, (int)$progress));

// Update progress di tabel tasks
$u2 = $mysqli->prepare("UPDATE tasks SET tasks_completed = ?, tasks_total = ?, progress = ? WHERE id = ?");
$u2->bind_param("iiii", $done, $total, $progress, $task_id);
$u2->execute();

echo json_encode([
    'success' => true,
    'completed' => $done,
    'total' => $total,
    'progress' => $progress
]);
