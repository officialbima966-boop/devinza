<?php
session_start();
require_once "../inc/koneksi.php";

$id = $_POST['id'];
$judul = $_POST['judul'];
$deskripsi = $_POST['deskripsi'];
$status = $_POST['status'];

$mysqli->query("UPDATE tasks SET judul='$judul', deskripsi='$deskripsi', status='$status' WHERE id='$id'");

header("Location: tasks.php");
exit;
