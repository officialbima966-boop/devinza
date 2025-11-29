<?php
require_once "../inc/koneksi.php";
session_start();

if (!isset($_POST['task_id'], $_POST['comment'])) {
    echo json_encode(['success' => false]);
    exit;
}

$task_id = intval($_POST['task_id']);
$comment = trim($_POST['comment']);
$username = $_SESSION['admin'] ?? 'Guest';

$q = $mysqli->prepare("INSERT INTO task_comments (task_id, username, comment, created_at) VALUES (?, ?, ?, NOW())");
$q->bind_param("iss", $task_id, $username, $comment);
$q->execute();

echo json_encode([
    'success' => true,
    'username' => $username,
    'time' => date("Y-m-d H:i"),
]);
