<?php
session_start();
require_once "../inc/koneksi.php";

// Jika tombol submit belum ditekan
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: tambah_tugas.php");
    exit;
}

$judul       = $_POST['judul'];
$kategori    = $_POST['kategori'];
$progress    = $_POST['progress'];
$status      = $_POST['status'];
$catatan     = $_POST['catatan'];
$ditugaskan  = $_POST['ditugaskan'];
$deadline    = $_POST['deadline'];

// ---- Upload File ---- //
$namaFile = "";
if (!empty($_FILES['file']['name'])) {

    $folder = "../uploads/";
    if (!is_dir($folder)) {
        mkdir($folder, 0777, true);
    }

    $namaFile = time() . "_" . basename($_FILES['file']['name']);
    $lokasiSementara = $_FILES['file']['tmp_name'];
    move_uploaded_file($lokasiSementara, $folder . $namaFile);
}

// ---- Simpan ke database ---- //
$query = "INSERT INTO tugas (judul, kategori, progress, status, catatan, ditugaskan, deadline, file)
          VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

$stmt = $mysqli->prepare($query);
$stmt->bind_param("ssisssss", 
    $judul, 
    $kategori, 
    $progress, 
    $status, 
    $catatan, 
    $ditugaskan, 
    $deadline, 
    $namaFile
);

if ($stmt->execute()) {
    echo "<script>
            alert('Tugas berhasil disimpan!');
            window.location='tambah_tugas.php';
          </script>";
} else {
    echo "<script>
            alert('Gagal menyimpan tugas!');
            window.location='tambah_tugas.php';
          </script>";
}

?>
