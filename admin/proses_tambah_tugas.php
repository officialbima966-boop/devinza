<?php
session_start();
require_once "../inc/koneksi.php";

$judul = $_POST['judul'];
$deskripsi = $_POST['deskripsi'];
$status = $_POST['status'];

$mysqli->query("INSERT INTO tasks (judul, deskripsi, status) VALUES ('$judul', '$deskripsi', '$status')");

header("Location: tasks.php");
exit;
