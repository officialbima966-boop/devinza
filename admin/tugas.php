<?php
session_start();
require_once "../inc/koneksi.php";

// Ambil semua data tugas
$result = $mysqli->query("SELECT * FROM tugas ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Tugas</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
</head>
<body class="bg-light">

<div class="container mt-5">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2>📋 Daftar Tugas</h2>
        <a href="tambah_tugas.php" class="btn btn-primary">Tambah Tugas</a>
    </div>

    <div class="card shadow">
        <div class="card-body">
            <table class="table table-bordered table-striped">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Judul</th>
                        <th>Kategori</th>
                        <th>Progress</th>
                        <th>Status</th>
                        <th>Deadline</th>
                        <th>Ditugaskan</th>
                        <th>File</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    <?php while ($row = $result->fetch_assoc()) : ?>
                    <tr>
                        <td><?= $row['id'] ?></td>
                        <td><?= $row['judul'] ?></td>
                        <td><?= $row['kategori'] ?></td>
                        <td><?= $row['progress'] ?>%</td>
                        <td><?= $row['status'] ?></td>
                        <td><?= $row['deadline'] ?></td>
                        <td><?= $row['ditugaskan'] ?></td>
                        <td>
                            <?php if ($row['file']) : ?>
                                <a href="../uploads/<?= $row['file'] ?>" target="_blank">Download</a>
                            <?php else : ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td>
                            <a class="btn btn-sm btn-warning" href="tugas_edit.php?id=<?= $row['id'] ?>">Edit</a>
                            <a class="btn btn-sm btn-danger" href="tugas_hapus.php?id=<?= $row['id'] ?>" 
                               onclick="return confirm('Yakin hapus tugas ini?');">
                                Hapus
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>

            </table>
        </div>
    </div>

</div>

</body>
</html>
