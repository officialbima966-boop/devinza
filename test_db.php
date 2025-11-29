<?php
require_once 'inc/koneksi.php';
echo "Koneksi: " . ($mysqli ? "BERHASIL" : "GAGAL") . "<br>";

$result = $mysqli->query("SELECT * FROM users");
echo "Data users: " . $result->num_rows . " rows<br>";

while($row = $result->fetch_assoc()) {
    echo "User: " . $row['username'] . " | Pass: " . $row['password'] . "<br>";
}
?>