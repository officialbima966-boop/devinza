<?php
require_once "../inc/koneksi.php";

if (!isset($_POST['task_id'], $_POST['progress'])) {
    exit("ERR");
}

$task_id = intval($_POST['task_id']);
$progress = intval($_POST['progress']);

$q = $mysqli->prepare("UPDATE tasks SET progress = ? WHERE id = ?");
$q->bind_param("ii", $progress, $task_id);
$q->execute();

echo "OK";
