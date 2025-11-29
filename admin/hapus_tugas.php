<?php
session_start();
require_once "../inc/koneksi.php";

$id = $_GET['id'];

$mysqli->query("DELETE FROM tasks WHERE id='$id'");

header("Location: tasks.php");
exit;
