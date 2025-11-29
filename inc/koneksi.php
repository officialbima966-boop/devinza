<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "coba"; // ganti sesuai nama database kamu

$mysqli = new mysqli($host, $user, $pass, $db);

if ($mysqli->connect_errno) {
    die("❌ Koneksi gagal: " . $mysqli->connect_error);
}
