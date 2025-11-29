<?php
session_start();
if (!isset($_SESSION['admin'])) {
  header("Location: login.php");
  exit;
}

require_once __DIR__ . '/../inc/koneksi.php';

$username = $_SESSION['admin'];
$user = null;

// Query AMAN - ambil semua kolom tanpa specify nama kolom
try {
    $query = "SELECT * FROM users WHERE username = ?";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result && $result->num_rows > 0) {
        $user = $result->fetch_assoc();
    }
} catch (Exception $e) {
    // Jika error, set data default
    $user = null;
}

// Data default jika tidak ditemukan
if (!$user) {
    $user = [
        'username' => $username,
        'email' => 'noreply@bmgarage.com'
    ];
}

// Normalisasi nama kolom - support berbagai variasi
$nama_tampil = '';
if (isset($user['nama_lengkap']) && !empty($user['nama_lengkap'])) {
    $nama_tampil = $user['nama_lengkap'];
} elseif (isset($user['nama']) && !empty($user['nama'])) {
    $nama_tampil = $user['nama'];
} else {
    $nama_tampil = ucwords($user['username']);
}

// Normalisasi email
$email_tampil = isset($user['email']) && !empty($user['email']) ? $user['email'] : 'noreply@bmgarage.com';

// Normalisasi avatar/foto
$avatar = null;
if (isset($user['avatar']) && !empty($user['avatar'])) {
    $avatar = $user['avatar'];
} elseif (isset($user['foto']) && !empty($user['foto'])) {
    $avatar = $user['foto'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>My Profile | BM Garage</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Poppins', sans-serif;
    }
    
    body {
      background: #f5f7fa;
      min-height: 100vh;
      padding-bottom: 100px;
    }
    
    /* Header dengan gradient biru */
    .header {
      background: linear-gradient(135deg, #4169e1, #5c7cfa);
      padding: 20px 20px 100px 20px;
      position: relative;
    }
    
    .back-button {
      background: rgba(255, 255, 255, 0.2);
      border: none;
      width: 40px;
      height: 40px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      cursor: pointer;
      font-size: 1.1rem;
      transition: all 0.3s ease;
    }
    
    .back-button:hover {
      background: rgba(255, 255, 255, 0.3);
    }
    
    .header-title {
      color: white;
      text-align: center;
      font-size: 1.3rem;
      font-weight: 600;
      margin-top: -30px;
    }
    
    /* Container profil dengan foto di tengah */
    .profile-container {
      max-width: 500px;
      margin: 0 auto;
      padding: 0 20px;
      position: relative;
      margin-top: -60px;
    }
    
    .profile-card {
      background: white;
      border-radius: 20px;
      padding: 70px 25px 30px 25px;
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
      text-align: center;
      position: relative;
    }
    
    /* Avatar foto profil */
    .profile-avatar {
      position: absolute;
      top: -50px;
      left: 50%;
      transform: translateX(-50%);
      width: 100px;
      height: 100px;
      border-radius: 50%;
      border: 5px solid white;
      box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
      overflow: hidden;
      background: #e8eef7;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    
    .profile-avatar img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }
    
    .profile-avatar-text {
      font-size: 2.5rem;
      font-weight: 700;
      color: #4169e1;
    }
    
    /* Badge online */
    .online-badge {
      position: absolute;
      bottom: 3px;
      right: 3px;
      width: 22px;
      height: 22px;
      background: #4169e1;
      border: 4px solid white;
      border-radius: 50%;
    }
    
    /* Info nama dan email */
    .profile-name {
      font-size: 1.5rem;
      font-weight: 700;
      color: #1a202c;
      margin-bottom: 5px;
    }
    
    .profile-email {
      font-size: 0.9rem;
      color: #718096;
    }
    
    /* Menu list */
    .menu-list {
      margin-top: 25px;
    }
    
    .menu-item {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 18px 0;
      border-bottom: 1px solid #f0f0f0;
      cursor: pointer;
      transition: all 0.2s ease;
      text-decoration: none;
      color: inherit;
    }
    
    .menu-item:last-child {
      border-bottom: none;
    }
    
    .menu-item:hover {
      padding-left: 5px;
    }
    
    .menu-title {
      font-size: 1rem;
      color: #1a202c;
      font-weight: 500;
    }
    
    .menu-item.logout .menu-title {
      color: #ef4444;
    }
    
    .menu-arrow {
      color: #cbd5e0;
      font-size: 1rem;
    }
    
    .menu-item.logout .menu-arrow {
      color: #ef4444;
    }
    
    /* Bottom Navigation */
    .bottom-nav {
      position: fixed;
      bottom: 20px;
      left: 50%;
      transform: translateX(-50%);
      background: linear-gradient(135deg, #4169e1, #5c7cfa);
      display: flex;
      justify-content: space-around;
      align-items: center;
      padding: 10px 15px;
      border-radius: 50px;
      box-shadow: 0 8px 30px rgba(65, 105, 225, 0.4);
      z-index: 100;
      width: calc(100% - 40px);
      max-width: 450px;
    }
    
    .bottom-nav a {
      text-align: center;
      color: rgba(255, 255, 255, 0.7);
      text-decoration: none;
      border-radius: 25px;
      padding: 10px 20px;
      transition: all 0.3s ease;
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 4px;
      flex: 1;
    }
    
    .bottom-nav a i {
      font-size: 1.3rem;
    }
    
    .bottom-nav a span {
      font-size: 0.7rem;
      font-weight: 500;
    }
    
    .bottom-nav a.active {
      background: white;
      color: #4169e1;
    }
    
    @media (max-width: 400px) {
      .bottom-nav a span {
        display: none;
      }
      
      .bottom-nav a {
        padding: 10px 15px;
      }
    }
  </style>
</head>
<body>

<!-- Header -->
<div class="header">
  <button class="back-button" onclick="window.location.href='dashboard.php'">
    <i class="fas fa-arrow-left"></i>
  </button>
  <h1 class="header-title">My Profile</h1>
</div>

<!-- Profile Container -->
<div class="profile-container">
  <div class="profile-card">
    <!-- Avatar -->
    <div class="profile-avatar">
      <?php if ($avatar && file_exists($avatar)): ?>
        <img src="<?= htmlspecialchars($avatar) ?>" alt="Profile">
      <?php else: ?>
        <div class="profile-avatar-text">
          <?= strtoupper(substr($nama_tampil, 0, 1)) ?>
        </div>
      <?php endif; ?>
      <div class="online-badge"></div>
    </div>
    
    <!-- Info -->
    <h2 class="profile-name">Hi, <?= htmlspecialchars($nama_tampil) ?></h2>
    <p class="profile-email"><?= htmlspecialchars($email_tampil) ?></p>
    
    <!-- Menu List -->
    <div class="menu-list">
      <a href="edit_profile.php" class="menu-item">
        <span class="menu-title">Edit Profile</span>
        <i class="fas fa-chevron-right menu-arrow"></i>
      </a>
      
      <a href="change_password.php" class="menu-item">
        <span class="menu-title">Ganti Password</span>
        <i class="fas fa-chevron-right menu-arrow"></i>
      </a>
      
      <a href="logout.php" class="menu-item logout" onclick="return confirm('Yakin ingin logout?')">
        <span class="menu-title">Logout</span>
        <i class="fas fa-chevron-right menu-arrow"></i>
      </a>
    </div>
  </div>
</div>

<!-- Bottom Navigation -->
<div class="bottom-nav">
  <a href="dashboard.php">
    <i class="fa-solid fa-house"></i>
    <span>Home</span>
  </a>
  <a href="tasks.php">
    <i class="fa-solid fa-clipboard-list"></i>
    <span>Tasks</span>
  </a>
  <a href="users.php">
    <i class="fa-solid fa-user-group"></i>
    <span>Users</span>
  </a>
  <a href="profile.php" class="active">
    <i class="fa-solid fa-user-circle"></i>
    <span>Profile</span>
  </a>
</div>

</body>
</html>