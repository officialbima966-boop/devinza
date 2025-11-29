<?php
require_once "../inc/koneksi.php";
$result = $mysqli->query("SELECT * FROM tugas ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Daftar Tugas</title>

<style>
    table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 20px;
        background: white;
    }
    th, td {
        padding: 12px;
        border-bottom: 1px solid #ddd;
        text-align: left;
    }
    th {
        background: #0099ff;
        color: white;
    }
    a.btn {
        padding: 6px 10px;
        background: #00aaff;
        color: white;
        border-radius: 5px;
        text-decoration: none;
    }
    a.btn-danger {
        background: red;
    }
</style>
</head>

<body>
<h2>Daftar Semua Tugas</h2>

<a href="tambah_tugas.php" class="btn">+ Tambah Tugas</a>

<table>
    <tr>
        <th>ID</th>
        <th>Judul</th>
        <th>Kategori</th>
        <th>Progress</th>
        <th>Status</th>
        <th>Deadline</th>
        <th>File</th>
        <th>Aksi</th>
    </tr>

    <?php while ($row = $result->fetch_assoc()): ?>
    <tr>
        <td><?= $row['id'] ?></td>
        <td><?= $row['judul'] ?></td>
        <td><?= $row['kategori'] ?></td>
        <td><?= $row['progress'] ?>%</td>
        <td><?= $row['status'] ?></td>
        <td><?= $row['deadline'] ?></td>
        <td>
            <?php if ($row['file'] != ""): ?>
                <a href="../uploads/<?= $row['file'] ?>" target="_blank">Download</a>
            <?php else: ?>
                -
            <?php endif; ?>
        </td>
        <td>
            <a class="btn" href="edit_tugas.php?id=<?= $row['id'] ?>">Edit</a>
            <a class="btn btn-danger" href="hapus_tugas.php?id=<?= $row['id'] ?>" 
               onclick="return confirm('Hapus tugas ini?')">Hapus</a>
        </td>
    </tr>
    <?php endwhile; ?>
</table>

</body>
</html>
