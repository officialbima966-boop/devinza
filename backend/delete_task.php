<?php
require_once "../inc/koneksi.php";

if (!isset($_POST['task_id'])) {
    exit("ERR");
}

$task_id = intval($_POST['task_id']);

// Hapus subtasks
$mysqli->query("DELETE FROM tasks_subtasks WHERE task_id = $task_id");
// Hapus comments
$mysqli->query("DELETE FROM task_comments WHERE task_id = $task_id");

// Hapus task utama
$q = $mysqli->prepare("DELETE FROM tasks WHERE id = ?");
$q->bind_param("i", $task_id);
$q->execute();

echo "OK";
