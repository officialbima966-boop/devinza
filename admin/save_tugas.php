<?php
require_once "../inc/koneksi.php";

// Ambil data
$judul       = $_POST['judul'];
$kategori    = $_POST['kategori'];
$progress    = $_POST['progress'];
$status      = $_POST['status'];
$catatan     = $_POST['catatan'];
$ditugaskan  = $_POST['ditugaskan'];
$deadline    = $_POST['deadline'];

// Upload file
$nama_file = "";
if (!empty($_FILES['file_tugas']['name'])) {
    $nama_file = time() . "_" . $_FILES['file_tugas']['name'];
    move_uploaded_file($_FILES['file_tugas']['tmp_name'], "../uploads/" . $nama_file);
}

// Simpan ke database
$query = "INSERT INTO tugas (judul, kategori, progress, status, catatan, ditugaskan, deadline, file)
          VALUES ('$judul', '$kategori', '$progress', '$status', '$catatan', '$ditugaskan', '$deadline', '$nama_file')";

mysqli_query($mysqli, $query);

echo "<script>
        alert('Tugas berhasil ditambahkan!');
        window.location='tambah_tugas.php';
      </script>";
?>
