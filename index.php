<?php
session_start();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home | BM Garage</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: Arial, sans-serif; }
        body { background: #f5f5f5; }
        .header { background: #2455ff; color: white; padding: 20px; text-align: center; }
        .nav { background: #0038cc; padding: 10px; }
        .nav a { color: white; text-decoration: none; margin: 0 15px; }
        .container { max-width: 1200px; margin: 20px auto; padding: 20px; }
        .welcome { background: white; padding: 30px; border-radius: 10px; text-align: center; }
        .btn { background: #2455ff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block; margin: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>BM Garage</h1>
        <p>Selamat datang di sistem kami</p>
    </div>
    
    <div class="nav">
        <?php if(isset($_SESSION['admin'])): ?>
            <a href="admin/dashboard.php">Dashboard</a>
            <a href="admin/profile.php">Profile</a>
            <a href="admin/logout.php">Logout</a>
        <?php else: ?>
            <a href="login.php">Login</a>
            <a href="register.php">Register</a>
        <?php endif; ?>
    </div>

    <div class="container">
        <div class="welcome">
            <?php if(isset($_SESSION['admin'])): ?>
                <h2>Selamat Datang, <?= $_SESSION['admin'] ?>! 🎉</h2>
                <p>Anda berhasil login sebagai <?= $_SESSION['role'] ?></p>
                <a href="admin/dashboard.php" class="btn">Go to Dashboard</a>
                <a href="admin/logout.php" class="btn">Logout</a>
            <?php else: ?>
                <h2>Selamat Datang di BM Garage!</h2>
                <p>Silakan login atau register untuk melanjutkan</p>
                <a href="login.php" class="btn">Login</a>
                <a href="register.php" class="btn">Register</a>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>