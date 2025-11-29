<?php
session_start();
if (!isset($_SESSION['admin'])) {
  header("Location: ../auth/login.php");
  exit;
}
?>

<?php include 'sidebar.php'; ?>

<div class="main" style="margin-left:250px;padding:30px;">
  <h2>Tambah Tugas</h2>

  <form method="POST" action="proses_tambah_tugas.php" style="margin-top:20px;">
    <label>Judul Tugas:</label><br>
    <input type="text" name="judul" required style="width:100%; padding:10px;"><br><br>

    <label>Deskripsi:</label><br>
    <textarea name="deskripsi" required style="width:100%; height:120px; padding:10px;"></textarea><br><br>

    <label>Status:</label><br>
    <select name="status" required style="padding:10px; width:200px;">
      <option value="Pending">Pending</option>
      <option value="Proses">Proses</option>
      <option value="Selesai">Selesai</option>
    </select><br><br>

    <button type="submit" style="padding:10px 20px; background:blue; color:white; border:none; border-radius:5px;">
      Simpan
    </button>
  </form>
</div>
