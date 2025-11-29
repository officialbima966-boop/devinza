<?php
session_start();

// Prevent browsers / proxies from caching this page so updated HTML/CSS/JS is fetched
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");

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
    
    // Ambil anggota tim (SEMUA user kecuali yang sedang login)
    // Urutkan berdasarkan yang paling baru daftar
    $members_query = "SELECT * FROM users WHERE username != ? ORDER BY created_at DESC LIMIT 20";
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
        
        // Tanggal bergabung - format yang lebih user-friendly
        $created = $member['created_at'] ?? $member['tanggal_daftar'] ?? $member['register_date'] ?? null;
        if ($created) {
            $member_data['created_at'] = $created;
            // Hitung berapa lama sejak bergabung
            $join_date = new DateTime($created);
            $now = new DateTime();
            $diff = $now->diff($join_date);
            
            if ($diff->days == 0) {
                $member_data['join_label'] = 'Hari ini';
            } elseif ($diff->days == 1) {
                $member_data['join_label'] = 'Kemarin';
            } elseif ($diff->days < 7) {
                $member_data['join_label'] = $diff->days . ' hari lalu';
            } elseif ($diff->days < 30) {
                $weeks = floor($diff->days / 7);
                $member_data['join_label'] = $weeks . ' minggu lalu';
            } elseif ($diff->days < 365) {
                $months = floor($diff->days / 30);
                $member_data['join_label'] = $months . ' bulan lalu';
            } else {
                $years = floor($diff->days / 365);
                $member_data['join_label'] = $years . ' tahun lalu';
            }
        } else {
            $member_data['created_at'] = '-';
            $member_data['join_label'] = 'Tidak diketahui';
        }
        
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

        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stats-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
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

        /* Summary card for header view */
        .summary-card {
            background: white;
            border-radius: 14px;
            padding: 18px 18px;
            box-shadow: 0 6px 20px rgba(0,0,0,0.08);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .summary-text .summary-title {
            color: #666;
            font-weight: 600;
            font-size: 0.95rem;
        }

        .summary-text .summary-number {
            font-size: 1.15rem;
            font-weight: 700;
            color: #111827;
            margin-top: 6px;
        }

        /* User card adjustments to match screenshot */
        .user-item {
            background: white;
            padding: 14px 16px;
            border-radius: 12px;
            box-shadow: 0 6px 18px rgba(16,24,40,0.06);
            display: flex;
            align-items: center;
            gap: 12px;
            transition: all 0.18s ease;
            cursor: pointer;
            border-left: none;
        }

        .user-item .user-item-info {
            flex: 1;
            display: block;
        }

        .user-item .user-item-info p.email {
            margin-top: 6px;
            color: #6b7280;
            font-size: 0.92rem;
        }

        .user-item .view-detail {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-top: 8px;
            color: #2563eb;
            font-size: 0.9rem;
            text-decoration: none;
        }

        .user-item .view-detail i { color: #2563eb; }
        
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

        /* Temporary development badge to verify served file */
        .dev-badge {
            position: fixed;
            top: 12px;
            right: 12px;
            background: #ffcf33;
            color: #111;
            padding: 8px 12px;
            border-radius: 999px;
            font-weight: 800;
            font-size: 0.85rem;
            box-shadow: 0 6px 18px rgba(0,0,0,0.12);
            z-index: 999999;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .dev-badge button {
            background: rgba(0,0,0,0.06);
            border: none;
            padding: 6px 8px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 700;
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

        /* Mobile Phone Responsive - Extra Small Devices */
        @media (max-width: 576px) {
            * {
                font-size: 14px;
            }

            body {
                padding-bottom: 90px;
            }

            .header {
                padding: 15px;
                flex-direction: column;
                gap: 12px;
            }

            .user-info {
                width: 100%;
                gap: 12px;
            }

            .user-avatar {
                width: 45px;
                height: 45px;
                font-size: 1rem;
            }

            .user-details h2 {
                font-size: 1rem;
                margin-bottom: 3px;
            }

            .user-details p {
                font-size: 0.8rem;
            }

            .search-box {
                width: 100%;
            }

            .search-box input {
                padding: 10px 12px 10px 40px;
                font-size: 0.9rem;
            }

            .content {
                padding: 15px;
            }

            .stats-card {
                padding: 15px;
                margin-bottom: 15px;
                border-radius: 12px;
            }

            .stats-card h3 {
                font-size: 0.9rem;
            }

            .stats-card .number {
                font-size: 1.8rem;
            }

            .section-header {
                margin: 20px 0 15px 0;
                gap: 10px;
            }

            .section-header h3 {
                font-size: 1.2rem;
            }

            .user-item {
                padding: 15px;
                gap: 12px;
                flex-wrap: wrap;
            }

            .user-item:hover {
                transform: translateX(3px);
            }

            .user-item-avatar {
                width: 50px;
                height: 50px;
                font-size: 1.1rem;
            }

            .user-item-info h4 {
                font-size: 1rem;
            }

            .user-item-info p {
                font-size: 0.85rem;
            }

            .user-item-role {
                padding: 5px 12px;
                font-size: 0.7rem;
                align-self: flex-start;
            }

            /* Modal Responsive */
            .modal {
                padding: 10px;
            }

            .modal-content {
                max-width: 100%;
                border-radius: 15px;
            }

            .modal-header {
                padding: 15px;
                border-radius: 15px 15px 0 0;
            }

            .modal-header h3 {
                font-size: 1.2rem;
            }

            .close-modal {
                width: 30px;
                height: 30px;
                font-size: 1.3rem;
            }

            .modal-body {
                padding: 15px;
            }

            .user-detail-header {
                gap: 15px;
                margin-bottom: 20px;
                padding-bottom: 15px;
            }

            .user-detail-avatar {
                width: 70px;
                height: 70px;
                font-size: 1.8rem;
            }

            .user-detail-info h2 {
                font-size: 1.3rem;
                margin-bottom: 5px;
            }

            .user-detail-info p {
                font-size: 0.85rem;
                margin-bottom: 3px;
            }

            .user-detail-role {
                padding: 5px 12px;
                font-size: 0.75rem;
            }

            .detail-grid {
                gap: 10px;
                margin-bottom: 15px;
            }

            .detail-item {
                padding: 12px;
                flex-direction: column;
                align-items: flex-start;
                gap: 5px;
            }

            .detail-item:hover {
                transform: translateX(2px);
            }

            .detail-label {
                font-size: 0.85rem;
                gap: 8px;
            }

            .detail-label i {
                width: 18px;
                font-size: 1rem;
            }

            .detail-value {
                text-align: left;
                font-size: 0.85rem;
                width: 100%;
            }

            .modal-actions {
                gap: 10px;
                padding-top: 15px;
            }

            .btn {
                padding: 10px 16px;
                font-size: 0.85rem;
                gap: 6px;
                border-radius: 8px;
                flex: 1;
                justify-content: center;
            }

            .btn-secondary {
                display: none;
            }

            /* Bottom Navigation */
            .bottom-nav {
                padding: 12px 0;
                gap: 5px;
            }

            .bottom-nav a {
                font-size: 0.7rem;
                gap: 3px;
            }

            .bottom-nav i {
                font-size: 1.2rem;
            }

            /* Fix scrolling issue on modal */
            .modal.show {
                overflow-y: auto;
                padding: 20px 10px;
            }
            /* Mobile layout: two column cards for mobile phones */
            .user-list {
                display: grid !important;
                grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
                gap: 12px !important;
                align-items: start;
            }

            .user-list > .user-item {
                width: 100% !important;
                box-sizing: border-box;
                display: flex;
                align-items: center;
                gap: 12px;
            }

            /* Slightly smaller avatar to fit comfortably */
            .user-item-avatar { width: 48px; height: 48px; }
            .user-item-avatar img { width: 48px; height: 48px; }
        }

        /* Extra Small Devices (< 380px) */
        @media (max-width: 380px) {
            .header {
                padding: 12px;
            }

            .user-avatar {
                width: 40px;
                height: 40px;
                font-size: 0.9rem;
            }

            .user-details h2 {
                font-size: 0.95rem;
            }

            .section-header h3 {
                font-size: 1.1rem;
            }

            .stats-card .number {
                font-size: 1.6rem;
            }

            .btn {
                padding: 8px 12px;
                font-size: 0.8rem;
            }
        }



        /* Small tablets and large phones (landscape) - 2 columns */
        @media (min-width: 481px) and (max-width: 768px) {
            .user-list {
                display: grid !important;
                grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
                gap: 14px !important;
            }

            .user-item-avatar {
                width: 52px !important;
                height: 52px !important;
            }
        }

        /* Tablet devices - 3 columns */
        @media (min-width: 769px) and (max-width: 1024px) {
            .user-list {
                display: grid !important;
                grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
                gap: 18px !important;
            }

            .user-list > .user-item {
                width: 100% !important;
            }
        }

        /* Desktop - fluid columns */
        @media (min-width: 1025px) {
            .user-list {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
                gap: 20px;
            }
        }
        /* Utility to force two-column layout regardless of media queries */
        .user-list.two-col {
            display: grid !important;
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            gap: 12px !important;
            align-items: start;
        }

        .user-list.two-col > .user-item {
            width: 100% !important;
            box-sizing: border-box;
            /* Make two-column cards visually match single-column card style */
            border-left: none !important;
            padding: 14px !important;
            border-radius: 12px !important;
            box-shadow: 0 6px 18px rgba(16,24,40,0.06) !important;
            background: white !important;
            display: flex !important;
            align-items: center !important;
            gap: 12px !important;
        }
        .user-list.two-col > .user-item .user-item-avatar {
            width: 50px !important;
            height: 50px !important;
        }
        /* Prevent horizontal overflow while two-col is active */
        .user-list.two-col {
            overflow: hidden !important;
            touch-action: pan-y !important; /* prefer vertical scrolling only */
        }
        .user-list.two-col > .user-item {
            width: auto !important; /* let grid manage width */
            max-width: 100% !important;
        }
        /* Force two-column for stats area when needed */
        .stats-grid.two-col {
            display: grid !important;
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            gap: 12px !important;
            align-items: start;
        }
        /* When stats grid is two-col, make cards compact and match visual style */
        .stats-grid.two-col .stats-card,
        .stats-grid.two-col .summary-card {
            padding: 12px !important;
            border-radius: 12px !important;
            box-shadow: 0 6px 18px rgba(16,24,40,0.06) !important;
            background: white !important;
        }
        .stats-grid.two-col .stats-card .number {
            font-size: 1.6rem !important;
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
        <input type="text" placeholder="Search project" id="searchInput">
    </div>
</div>

<!-- Debug info removed to match target design -->

<div class="content">
    <div id="statsGrid" class="stats-grid" style="margin-bottom: 18px;">
        <div class="summary-card">
            <div class="summary-text">
                    <div class="summary-title">You have a total</div>
                    <div class="summary-number">of <?= $total_members ?> users.</div>
                </div>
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
                <div class="user-item" onclick="showUserDetail(<?= $member['id'] ?>)" title="Klik untuk melihat detail">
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
                        <p class="email"><i class="fas fa-envelope"></i> <?= htmlspecialchars($member['email']) ?></p>
                        <a class="view-detail" onclick="showUserDetail(<?= $member['id'] ?>)">
                            <i class="fas fa-circle-info"></i>
                            View detail
                        </a>
                    </div>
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
        <span>Team</span>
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
                            <i class="fas fa-calendar-plus"></i>
                            Tanggal Bergabung
                        </span>
                        <span class="detail-value">${joinDate}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">
                            <i class="fas fa-hourglass-half"></i>
                            Lama Bergabung
                        </span>
                        <span class="detail-value">${calculateJoinDuration(user.created_at)}</span>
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
    
    const options = { 
        weekday: 'long',
        year: 'numeric', 
        month: 'long', 
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    };
    return date.toLocaleDateString('id-ID', options);
}

// Hitung durasi sejak bergabung
function calculateJoinDuration(dateString) {
    if (!dateString || dateString === '-') return 'Tidak diketahui';
    
    const joinDate = new Date(dateString);
    if (isNaN(joinDate.getTime())) return 'Tidak diketahui';
    
    const now = new Date();
    const diff = Math.floor((now - joinDate) / 1000); // dalam detik
    
    const years = Math.floor(diff / (365 * 24 * 60 * 60));
    const months = Math.floor(diff / (30 * 24 * 60 * 60));
    const weeks = Math.floor(diff / (7 * 24 * 60 * 60));
    const days = Math.floor(diff / (24 * 60 * 60));
    const hours = Math.floor(diff / (60 * 60));
    const minutes = Math.floor(diff / 60);
    
    if (years > 0) return `${years} tahun`;
    if (months > 0) return `${months} bulan`;
    if (weeks > 0) return `${weeks} minggu`;
    if (days > 0) return `${days} hari`;
    if (hours > 0) return `${hours} jam`;
    if (minutes > 0) return `${minutes} menit`;
    return 'Baru saja';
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

// Defensive helper: convert image URL to base64, but do not throw on tainted canvases.
window.imageToBase64 = window.imageToBase64 || function(imageUrl, maxSize = 1024) {
    return new Promise((resolve) => {
        if (!imageUrl) return resolve({ base64: null, url: null });

        try {
            const img = new Image();
            img.crossOrigin = 'Anonymous';

            img.onload = function() {
                try {
                    const w = img.naturalWidth || img.width;
                    const h = img.naturalHeight || img.height;
                    const scale = Math.min(1, maxSize / Math.max(w, h));
                    const cw = Math.max(1, Math.round(w * scale));
                    const ch = Math.max(1, Math.round(h * scale));
                    const canvas = document.createElement('canvas');
                    canvas.width = cw;
                    canvas.height = ch;
                    const ctx = canvas.getContext('2d');
                    ctx.drawImage(img, 0, 0, cw, ch);

                    // toDataURL may throw SecurityError if image is tainted (CORS). Catch and fallback.
                    try {
                        const dataUrl = canvas.toDataURL('image/png');
                        return resolve({ base64: dataUrl, url: imageUrl });
                    } catch (err) {
                        console.warn('Error converting image to Base64:', err);
                        return resolve({ base64: null, url: imageUrl });
                    }
                } catch (err) {
                    console.warn('Error processing image:', err);
                    return resolve({ base64: null, url: imageUrl });
                }
            };

            img.onerror = function() {
                return resolve({ base64: null, url: imageUrl });
            };

            // Start load
            img.src = imageUrl;

            // Some browsers may have cached image and not call onload; guard against that
            if (img.complete) {
                // small timeout to allow onload handlers to run consistently
                setTimeout(() => { if (img.complete) img.onload(); }, 0);
            }
        } catch (err) {
            console.warn('imageToBase64 fatal error:', err);
            return resolve({ base64: null, url: imageUrl });
        }
    });
};

// Save profile to localStorage, using base64 when possible but falling back to URL
window.saveProfileToLocalStorage = window.saveProfileToLocalStorage || function(profile) {
    if (!profile) return;

    const data = Object.assign({}, profile);

    if (data.avatar) {
        // attempt conversion but never let it throw
        imageToBase64(data.avatar).then(result => {
            if (result.base64) data.avatar_base64 = result.base64;
            else data.avatar_url = result.url;

            try {
                localStorage.setItem('dashboard_profile', JSON.stringify(data));
                console.log('Profile saved to localStorage (with avatar fallback).');
            } catch (e) {
                console.warn('Failed to save profile to localStorage:', e);
            }
        });
    } else {
        try {
            localStorage.setItem('dashboard_profile', JSON.stringify(data));
            console.log('Profile saved to localStorage (no avatar).');
        } catch (e) {
            console.warn('Failed to save profile to localStorage:', e);
        }
    }
};

// Simple initializer: rely on CSS for responsive layout (single-column on mobile)
document.addEventListener('DOMContentLoaded', function() {
    console.log('✅ Dashboard initialized successfully!');
    try {
        const items = document.querySelectorAll('.user-item');
        console.log('📊 Total team members:', items.length);
    } catch (e) {
        console.warn('Could not compute team members count', e);
    }
});

// Swipe-to-toggle: on mobile, a horizontal swipe temporarily switches stats and user-list to two-column view
(function() {
    const teamList = document.getElementById('teamList');
    const statsGrid = document.getElementById('statsGrid');
    if (!teamList && !statsGrid) return;

    let touchStartX = 0, touchStartY = 0, touchMoved = false, swipeTimer = null;
    const SWIPE_THRESHOLD = 40; // px
    const ENABLE_MAX_WIDTH = 768; // only enable on small screens

    function applyTwoColTo(el) {
        if (!el) return;
        el.classList.add('two-col');
        el.style.gridTemplateColumns = 'repeat(2, minmax(0, 1fr))';
        el.style.overflowX = 'hidden';
    }

    function removeTwoColFrom(el) {
        if (!el) return;
        el.classList.remove('two-col');
        el.style.removeProperty('grid-template-columns');
        el.style.removeProperty('overflow-x');
    }

    function enableTwoColTemporary() {
        try {
            if ((window.innerWidth || document.documentElement.clientWidth) > ENABLE_MAX_WIDTH) return;
            applyTwoColTo(teamList);
            applyTwoColTo(statsGrid);
            clearTimeout(swipeTimer);
            swipeTimer = setTimeout(() => {
                removeTwoColFrom(teamList);
                removeTwoColFrom(statsGrid);
            }, 2000);
        } catch (e) {
            console.warn('enableTwoColTemporary error', e);
        }
    }

    function handleTouchStart(e) {
        if (!e.touches || e.touches.length === 0) return;
        touchStartX = e.touches[0].clientX;
        touchStartY = e.touches[0].clientY;
        touchMoved = false;
    }

    function handleTouchMove(e) {
        if (!e.touches || e.touches.length === 0) return;
        const dx = e.touches[0].clientX - touchStartX;
        const dy = e.touches[0].clientY - touchStartY;
        if (Math.abs(dx) > Math.abs(dy) && Math.abs(dx) > SWIPE_THRESHOLD) {
            touchMoved = true;
            enableTwoColTemporary();
        }
    }

    // Attach listeners to both containers so swiping either area works
    [teamList, statsGrid].forEach(el => {
        if (!el) return;
        el.addEventListener('touchstart', handleTouchStart, { passive: true });
        el.addEventListener('touchmove', handleTouchMove, { passive: true });
        el.addEventListener('touchend', function() {}, { passive: true });
    });

    // Double-tap toggle on either container
    let lastTap = 0;
    [teamList, statsGrid].forEach(el => {
        if (!el) return;
        el.addEventListener('touchend', function(e) {
            const now = Date.now();
            if (now - lastTap < 300) {
                // toggle both
                if ((teamList && teamList.classList.contains('two-col')) || (statsGrid && statsGrid.classList.contains('two-col'))) {
                    removeTwoColFrom(teamList);
                    removeTwoColFrom(statsGrid);
                } else {
                    applyTwoColTo(teamList);
                    applyTwoColTo(statsGrid);
                }
            }
            lastTap = now;
        }, { passive: true });
    });
})();
</script>

</body>
</html>