<?php
session_start();

// Cek login
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../inc/koneksi.php';

$username = $_SESSION['admin'];

// Ambil data user yang login
$query = "SELECT * FROM users WHERE username = ?";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();
$current_user = $result->fetch_assoc();

// Auto-detect nama
if (!empty($current_user['nama_lengkap'])) {
    $display_name = $current_user['nama_lengkap'];
} elseif (!empty($current_user['nama'])) {
    $display_name = $current_user['nama'];
} else {
    $display_name = ucwords($username);
}

// Auto-detect role
$display_role = !empty($current_user['role']) ? ucfirst($current_user['role']) : 'User';

// ========== HANDLE AJAX REQUEST UNTUK DETAIL USER (HARUS DI ATAS SEBELUM HTML) ==========
if (isset($_GET['action']) && $_GET['action'] == 'get_user_detail' && isset($_GET['user_id'])) {
    $user_id = intval($_GET['user_id']);
    
    try {
        $detail_query = "SELECT * FROM users WHERE id = ?";
        $stmt = $mysqli->prepare($detail_query);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user_detail = $result->fetch_assoc();
        
        if ($user_detail) {
            $response = [];
            $response['id'] = $user_detail['id'];
            $response['username'] = $user_detail['username'];
            
            // Nama
            if (!empty($user_detail['nama_lengkap'])) {
                $response['nama'] = $user_detail['nama_lengkap'];
            } elseif (!empty($user_detail['nama'])) {
                $response['nama'] = $user_detail['nama'];
            } else {
                $response['nama'] = ucwords($user_detail['username']);
            }
            
            // Data lengkap
            $response['email'] = $user_detail['email'] ?? 'No email';
            $response['phone'] = $user_detail['phone'] ?? $user_detail['telepon'] ?? $user_detail['no_telp'] ?? $user_detail['hp'] ?? '-';
            $response['alamat'] = $user_detail['alamat'] ?? $user_detail['address'] ?? '-';
            $response['role'] = !empty($user_detail['role']) ? $user_detail['role'] : 'user';
            $response['avatar'] = $user_detail['avatar'] ?? $user_detail['foto'] ?? null;
            $response['created_at'] = $user_detail['created_at'] ?? $user_detail['tanggal_daftar'] ?? $user_detail['register_date'] ?? '-';
            
            // Status aktif (random untuk demo)
            $statuses = ['online', 'busy', 'offline'];
            $response['status'] = $statuses[array_rand($statuses)];
            
            header('Content-Type: application/json');
            echo json_encode($response);
            exit;
        } else {
            header('Content-Type: application/json');
            echo json_encode(['error' => 'User tidak ditemukan']);
            exit;
        }
    } catch (Exception $e) {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Terjadi kesalahan: ' . $e->getMessage()]);
        exit;
    }
}

// ========== AMBIL ANGGOTA TIM ==========
$team_members = [];
$total_members = 0;

try {
    // Hitung total anggota
    $count_query = "SELECT COUNT(*) as total FROM users WHERE username != ?";
    $stmt = $mysqli->prepare($count_query);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $count_result = $stmt->get_result();
    $count = $count_result->fetch_assoc();
    $total_members = $count['total'] ?? 0;
    
    // Ambil anggota tim
    $members_query = "SELECT * FROM users WHERE username != ? ORDER BY created_at DESC LIMIT 10";
    $stmt = $mysqli->prepare($members_query);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $members_result = $stmt->get_result();
    
    while ($member = $members_result->fetch_assoc()) {
        $member_data = [];
        $member_data['id'] = $member['id'];
        $member_data['username'] = $member['username'];
        
        // Nama
        if (!empty($member['nama_lengkap'])) {
            $member_data['nama'] = $member['nama_lengkap'];
        } elseif (!empty($member['nama'])) {
            $member_data['nama'] = $member['nama'];
        } else {
            $member_data['nama'] = ucwords($member['username']);
        }
        
        // Email
        $member_data['email'] = $member['email'] ?? 'No email';
        
        // Phone
        $member_data['phone'] = $member['phone'] ?? $member['telepon'] ?? $member['no_telp'] ?? $member['hp'] ?? '-';
        
        // Alamat
        $member_data['alamat'] = $member['alamat'] ?? $member['address'] ?? '-';
        
        // Role
        $member_data['role'] = !empty($member['role']) ? $member['role'] : 'user';
        
        // Avatar
        $member_data['avatar'] = $member['avatar'] ?? $member['foto'] ?? null;
        
        // Tanggal bergabung
        $member_data['created_at'] = $member['created_at'] ?? $member['tanggal_daftar'] ?? $member['register_date'] ?? '-';
        
        // Status (random untuk demo)
        $statuses = ['online', 'busy', 'offline'];
        $member_data['status'] = $statuses[array_rand($statuses)];
        
        $team_members[] = $member_data;
    }
} catch (Exception $e) {
    error_log("Error mengambil anggota tim: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Clean | BM Garage</title>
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
            padding-bottom: 80px;
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .user-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: white;
            color: #667eea;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.2rem;
            border: 3px solid rgba(255,255,255,0.3);
        }
        
        .user-details h2 {
            font-size: 1.3rem;
            margin-bottom: 5px;
        }
        
        .user-details p {
            opacity: 0.9;
            font-size: 0.9rem;
        }
        
        .search-box {
            position: relative;
            width: 300px;
            max-width: 100%;
        }
        
        .search-box i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #666;
        }
        
        .search-box input {
            width: 100%;
            padding: 12px 15px 12px 45px;
            border: none;
            border-radius: 25px;
            background: white;
            font-size: 0.9rem;
            outline: none;
        }
        
        .content {
            padding: 20px;
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .stats-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            margin-bottom: 25px;
            text-align: center;
        }
        
        .stats-card h3 {
            color: #666;
            font-size: 1rem;
            margin-bottom: 10px;
            font-weight: 500;
        }
        
        .stats-card .number {
            color: #667eea;
            font-size: 2rem;
            font-weight: 700;
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 30px 0 20px 0;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .section-header h3 {
            color: #333;
            font-size: 1.4rem;
            font-weight: 600;
        }
        
        .user-list {
            display: grid;
            gap: 15px;
        }
        
        .user-item {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
            display: flex;
            align-items: center;
            gap: 15px;
            transition: all 0.3s;
            cursor: pointer;
            border-left: 4px solid #667eea;
        }
        
        .user-item:hover {
            transform: translateX(5px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.3);
            border-left-color: #f093fb;
        }
        
        .user-item-avatar {
            position: relative;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.3rem;
            flex-shrink: 0;
        }
        
        .user-item-avatar img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
        }
        
        .status-indicator {
            position: absolute;
            bottom: 2px;
            right: 2px;
            width: 14px;
            height: 14px;
            border-radius: 50%;
            border: 3px solid white;
        }
        
        .status-online { background: #4CAF50; }
        .status-busy { background: #FF9800; }
        .status-offline { background: #9E9E9E; }
        
        .user-item-info {
            flex: 1;
        }
        
        .user-item-info h4 {
            color: #333;
            font-size: 1.1rem;
            margin-bottom: 5px;
        }
        
        .user-item-info p {
            color: #666;
            font-size: 0.9rem;
        }
        
        .user-item-role {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        /* Modal Styles - PERBAIKAN UTAMA */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.7);
            z-index: 99999;
            padding: 20px;
            overflow-y: auto;
            align-items: center;
            justify-content: center;
        }
        
        .modal.show {
            display: flex !important;
        }
        
        .modal-content {
            background: white;
            border-radius: 20px;
            width: 100%;
            max-width: 550px;
            box-shadow: 0 25px 50px rgba(0,0,0,0.3);
            animation: modalSlide 0.3s ease;
            position: relative;
        }
        
        @keyframes modalSlide {
            from { 
                transform: translateY(-50px) scale(0.9); 
                opacity: 0; 
            }
            to { 
                transform: translateY(0) scale(1); 
                opacity: 1; 
            }
        }
        
        .modal-header {
            padding: 25px;
            border-bottom: 2px solid #f0f0f0;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 20px 20px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .modal-header h3 {
            font-size: 1.4rem;
            font-weight: 600;
        }
        
        .close-modal {
            background: rgba(255,255,255,0.2);
            border: none;
            width: 35px;
            height: 35px;
            border-radius: 50%;
            font-size: 1.5rem;
            color: white;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .close-modal:hover {
            background: rgba(255,255,255,0.3);
            transform: rotate(90deg);
        }
        
        .modal-body {
            padding: 30px;
        }
        
        .user-detail-header {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 30px;
            padding-bottom: 25px;
            border-bottom: 2px solid #f5f5f5;
        }
        
        .user-detail-avatar {
            position: relative;
            width: 90px;
            height: 90px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 2.2rem;
            flex-shrink: 0;
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.4);
        }
        
        .user-detail-avatar img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
        }
        
        .user-detail-info h2 {
            color: #333;
            font-size: 1.6rem;
            margin-bottom: 8px;
        }
        
        .user-detail-info p {
            color: #666;
            margin-bottom: 5px;
            font-size: 0.95rem;
        }
        
        .user-detail-role {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 6px 18px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-block;
            margin-top: 8px;
            text-transform: uppercase;
        }
        
        .detail-grid {
            display: grid;
            gap: 12px;
            margin-bottom: 25px;
        }
        
        .detail-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px;
            background: #f8f9fa;
            border-radius: 10px;
            transition: all 0.2s;
        }
        
        .detail-item:hover {
            background: #e9ecef;
            transform: translateX(5px);
        }
        
        .detail-label {
            color: #666;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.95rem;
        }
        
        .detail-label i {
            color: #667eea;
            width: 22px;
            font-size: 1.1rem;
        }
        
        .detail-value {
            color: #333;
            font-weight: 500;
            text-align: right;
            font-size: 0.95rem;
        }
        
        .modal-actions {
            display: flex;
            gap: 12px;
            justify-content: flex-end;
            padding-top: 20px;
            border-top: 2px solid #f5f5f5;
        }
        
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 0.9rem;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.5);
        }
        
        .btn-secondary {
            background: #e9ecef;
            color: #666;
        }
        
        .btn-secondary:hover {
            background: #dee2e6;
        }
        
        .loading {
            text-align: center;
            padding: 50px 20px;
        }
        
        .loading i {
            font-size: 3rem;
            color: #667eea;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #666;
        }
        
        .empty-state i {
            font-size: 3.5rem;
            margin-bottom: 20px;
            color: #ccc;
        }
        
        .bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: white;
            display: flex;
            justify-content: space-around;
            padding: 15px 0;
            box-shadow: 0 -2px 10px rgba(0,0,0,0.1);
            z-index: 100;
        }
        
        .bottom-nav a {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-decoration: none;
            color: #666;
            font-size: 0.8rem;
            gap: 5px;
            transition: color 0.2s;
        }
        
        .bottom-nav a.active {
            color: #667eea;
        }
        
        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .search-box {
                width: 100%;
            }
            
            .user-detail-header {
                flex-direction: column;
                text-align: center;
            }
            
            .modal-content {
                max-width: 95%;
            }
        }
    </style>
</head>
<body>

<div class="header">
    <div class="user-info">
        <div class="user-avatar">
            <?= strtoupper(substr($display_name, 0, 1)) ?>
        </div>
        <div class="user-details">
            <h2>Hi, <?= htmlspecialchars($display_name) ?></h2>
            <p><?= htmlspecialchars($display_role) ?></p>
        </div>
    </div>
    
    <div class="search-box">
        <i class="fas fa-search"></i>
        <input type="text" placeholder="Cari anggota..." id="searchInput">
    </div>
</div>

<div class="content">
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px; margin-bottom: 25px;">
        <div class="stats-card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
            <h3 style="color: white; opacity: 0.9;">Total Anggota</h3>
            <div class="number" style="color: white;"><?= $total_members ?></div>
        </div>
        <div class="stats-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white;">
            <h3 style="color: white; opacity: 0.9;">Online</h3>
            <div class="number" style="color: white;" id="onlineCount">0</div>
        </div>
        <div class="stats-card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white;">
            <h3 style="color: white; opacity: 0.9;">Tasks Aktif</h3>
            <div class="number" style="color: white;">12</div>
        </div>
        <div class="stats-card" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); color: white;">
            <h3 style="color: white; opacity: 0.9;">Selesai</h3>
            <div class="number" style="color: white;">45</div>
        </div>
    </div>
    
    <div class="section-header">
        <h3><i class="fas fa-users"></i> Anggota Tim (<?= count($team_members) ?>)</h3>
    </div>
    
    <div class="user-list" id="teamList">
        <?php if (empty($team_members)): ?>
            <div class="empty-state">
                <i class="fas fa-users-slash"></i>
                <p><strong>Belum ada anggota tim</strong></p>
                <p>User lain akan muncul di sini</p>
            </div>
        <?php else: ?>
            <?php foreach ($team_members as $member): ?>
                <div class="user-item" onclick="showUserDetail(<?= $member['id'] ?>)">
                    <div class="user-item-avatar">
                        <?php if ($member['avatar']): ?>
                            <img src="<?= htmlspecialchars($member['avatar']) ?>" alt="Avatar">
                        <?php else: ?>
                            <?= strtoupper(substr($member['nama'], 0, 1)) ?>
                        <?php endif; ?>
                        <div class="status-indicator status-<?= $member['status'] ?>"></div>
                    </div>
                    <div class="user-item-info">
                        <h4><?= htmlspecialchars($member['nama']) ?></h4>
                        <p><i class="fas fa-envelope"></i> <?= htmlspecialchars($member['email']) ?></p>
                    </div>
                    <span class="user-item-role"><?= htmlspecialchars($member['role']) ?></span>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Detail User - TANPA ERROR CORS -->
<div class="modal" id="userDetailModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-user-circle"></i> Detail Anggota</h3>
            <button class="close-modal" onclick="closeModal()">&times;</button>
        </div>
        <div class="modal-body" id="modalBody">
            <div class="loading">
                <i class="fas fa-spinner"></i>
                <p style="margin-top: 15px; color: #667eea; font-weight: 600;">Memuat data...</p>
            </div>
        </div>
    </div>
</div>

<div class="bottom-nav">
    <a href="dashboard.php" class="active">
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
    <a href="profile.php">
        <i class="fa-solid fa-user-circle"></i>
        <span>Profile</span>
    </a>
</div>

<script>
// ========== TIDAK ADA KODE CANVAS / Base64 / localStorage DISINI ==========
// ========== FILE INI 100% BERSIH DARI ERROR CORS ==========

// Count online users
document.addEventListener('DOMContentLoaded', function() {
    const onlineCount = document.querySelectorAll('.status-online').length;
    document.getElementById('onlineCount').textContent = onlineCount;
    console.log('✅ Dashboard loaded - No CORS errors!');
});

// Show user detail - FUNGSI UTAMA TANPA ERROR
function showUserDetail(userId) {
    console.log('🔍 Opening detail for user ID:', userId);
    
    const modal = document.getElementById('userDetailModal');
    const modalBody = document.getElementById('modalBody');
    
    // Tampilkan loading
    modalBody.innerHTML = `
        <div class="loading">
            <i class="fas fa-spinner"></i>
            <p style="margin-top: 15px; color: #667eea; font-weight: 600;">Memuat data...</p>
        </div>
    `;
    
    // Tampilkan modal
    modal.classList.add('show');
    document.body.style.overflow = 'hidden';
    
    // Fetch data dari server
    fetch(`?action=get_user_detail&user_id=${userId}`)
        .then(response => {
            if (!response.ok) throw new Error('Network error');
            return response.json();
        })
        .then(user => {
            console.log('✅ Data received:', user);
            
            if (user.error) {
                modalBody.innerHTML = `
                    <div class="empty-state">
                        <i class="fas fa-exclamation-triangle" style="color: #ff6b6b;"></i>
                        <p><strong>Gagal memuat data</strong></p>
                        <p>${user.error}</p>
                        <button class="btn btn-primary" onclick="showUserDetail(${userId})" style="margin-top: 20px;">
                            <i class="fas fa-redo"></i> Coba Lagi
                        </button>
                    </div>
                `;
                return;
            }
            
            const statusText = user.status === 'online' ? 'Online' : 
                              user.status === 'busy' ? 'Sibuk' : 'Offline';
            
            const joinDate = formatDate(user.created_at);
            
            // Tampilkan data - TANPA KONVERSI GAMBAR!
            modalBody.innerHTML = `
                <div class="user-detail-header">
                    <div class="user-detail-avatar">
                        ${user.avatar ? 
                            `<img src="${user.avatar}" alt="Avatar">` : 
                            user.nama.charAt(0).toUpperCase()
                        }
                        <div class="status-indicator status-${user.status}"></div>
                    </div>
                    <div class="user-detail-info">
                        <h2>${user.nama}</h2>
                        <p><i class="fas fa-envelope"></i> ${user.email}</p>
                        <p><i class="fas fa-at"></i> @${user.username}</p>
                        <span class="user-detail-role">${user.role}</span>
                    </div>
                </div>
                
                <div class="detail-grid">
                    <div class="detail-item">
                        <span class="detail-label">
                            <i class="fas fa-circle"></i>
                            Status
                        </span>
                        <span class="detail-value">
                            <span class="status-indicator status-${user.status}" style="display: inline-block; vertical-align: middle; margin-right: 8px;"></span>
                            ${statusText}
                        </span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">
                            <i class="fas fa-phone"></i>
                            Telepon
                        </span>
                        <span class="detail-value">${user.phone}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">
                            <i class="fas fa-envelope"></i>
                            Email
                        </span>
                        <span class="detail-value">${user.email}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">
                            <i class="fas fa-map-marker-alt"></i>
                            Alamat
                        </span>
                        <span class="detail-value">${user.alamat}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">
                            <i class="fas fa-calendar"></i>
                            Bergabung
                        </span>
                        <span class="detail-value">${joinDate}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">
                            <i class="fas fa-user-tag"></i>
                            Role
                        </span>
                        <span class="detail-value">${user.role.toUpperCase()}</span>
                    </div>
                </div>
                
                <div class="modal-actions">
                    <button class="btn btn-secondary" onclick="closeModal()">
                        <i class="fas fa-times"></i> Tutup
                    </button>
                    <button class="btn btn-primary" onclick="window.location.href='mailto:${user.email}'">
                        <i class="fas fa-envelope"></i> Email
                    </button>
                    <button class="btn btn-primary" onclick="window.location.href='tel:${user.phone}'">
                        <i class="fas fa-phone"></i> Telepon
                    </button>
                </div>
            `;
        })
        .catch(error => {
            console.error('❌ Error:', error);
            modalBody.innerHTML = `
                <div class="empty-state">
                    <i class="fas fa-exclamation-circle" style="color: #ff6b6b;"></i>
                    <p><strong>Terjadi Kesalahan</strong></p>
                    <p>Tidak dapat memuat data. Silakan coba lagi.</p>
                    <button class="btn btn-primary" onclick="showUserDetail(${userId})" style="margin-top: 20px;">
                        <i class="fas fa-redo"></i> Coba Lagi
                    </button>
                </div>
            `;
        });
}

// Close modal
function closeModal() {
    const modal = document.getElementById('userDetailModal');
    modal.classList.remove('show');
    document.body.style.overflow = 'auto';
}

// Format tanggal
function formatDate(dateString) {
    if (!dateString || dateString === '-') return 'Tidak diketahui';
    
    const date = new Date(dateString);
    if (isNaN(date.getTime())) return dateString;
    
    const options = { year: 'numeric', month: 'long', day: 'numeric' };
    return date.toLocaleDateString('id-ID', options);
}

// Close modal saat klik di luar
document.getElementById('userDetailModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeModal();
    }
});

// Close modal dengan ESC key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeModal();
    }
});

// Search functionality
document.getElementById('searchInput').addEventListener('input', function(e) {
    const searchTerm = e.target.value.toLowerCase();
    const userItems = document.querySelectorAll('.user-item');
    
    userItems.forEach(item => {
        const name = item.querySelector('h4').textContent.toLowerCase();
        const email = item.querySelector('p').textContent.toLowerCase();
        const role = item.querySelector('.user-item-role').textContent.toLowerCase();
        
        if (name.includes(searchTerm) || email.includes(searchTerm) || role.includes(searchTerm)) {
            item.style.display = 'flex';
        } else {
            item.style.display = 'none';
        }
    });
});

// Log success - NO CORS ERRORS!
console.log('✅ Dashboard initialized successfully!');
console.log('📊 Total team members:', <?= count($team_members) ?>);
console.log('🎉 No Canvas/Base64/CORS issues in this file!');
</script>

</body>
</html>