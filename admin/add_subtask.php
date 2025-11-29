<?php
require_once "../inc/koneksi.php";

if (!isset($_POST['task_id'], $_POST['content'])) {
    echo json_encode(['success' => false]);
    exit;
}

$task_id = intval($_POST['task_id']);
$content = trim($_POST['content']);

// Tambahkan subtask
$q = $mysqli->prepare("INSERT INTO tasks_subtasks (task_id, content, is_completed) VALUES (?, ?, 0)");
$q->bind_param("is", $task_id, $content);
$q->execute();

$subtask_id = $mysqli->insert_id;

// Hitung ulang
$total = $mysqli->query("SELECT COUNT(*) AS c FROM tasks_subtasks WHERE task_id = $task_id")->fetch_assoc()['c'];

// Update tasks_total
$u = $mysqli->prepare("UPDATE tasks SET tasks_total = ? WHERE id = ?");
$u->bind_param("ii", $total, $task_id);
$u->execute();

echo json_encode([
    'success' => true,
    'subtask_id' => $subtask_id
]);
