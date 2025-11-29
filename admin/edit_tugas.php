<?php
session_start();
require_once "../inc/koneksi.php";

if (!isset($_GET['id'])) die("ID tugas tidak ditemukan!");

$id = $_GET['id'];
$data = $mysqli->query("SELECT * FROM tasks WHERE id='$id'")->fetch_assoc();
?>

<?php include 'sidebar.php'; ?>

<div class="main" style="margin-left:250px;padding:30px;">
  <h2>Edit Tugas</h2>

  <form method="POST" action="proses_edit_tugas.php">
    <input type="hidden" name="id" value="<?= $data['id']; ?>">

    <label>Judul Tugas:</label><br>
    <input type="text" name="judul" value="<?= $data['judul']; ?>" required style="width:100%; padding:10px;"><br><br>

    <label>Deskripsi:</label><br>
    <textarea name="deskripsi" style="width:100%; height:120px; padding:10px;"><?= $data['deskripsi']; ?></textarea><br><br>

    <label>Status:</label><br>
    <select name="status" style="padding:10px; width:200px;">
      <option <?= $data['status']=="Pending" ? "selected":""; ?>>Pending</option>
      <option <?= $data['status']=="Proses" ? "selected":""; ?>>Proses</option>
      <option <?= $data['status']=="Selesai" ? "selected":""; ?>>Selesai</option>
    </select><br><br>

    <button type="submit" style="padding:10px 20px; background:green; color:white; border:none; border-radius:5px;">
      Update
    </button>
  </form>
</div>
