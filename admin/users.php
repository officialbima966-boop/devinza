<?php
session_start();
require_once "../inc/koneksi.php";

// Cek koneksi
if (!isset($mysqli)) {
    die("⚠️ Koneksi database gagal");
}

// Cek login
if (!isset($_SESSION['admin'])) {
    header("Location: ../auth/login.php");
    exit;
}

$admin = $_SESSION['admin'];
$query = $mysqli->query("SELECT * FROM users WHERE username = '$admin'");
$currentUser = $query->fetch_assoc();

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    if ($_POST['action'] === 'add_user') {
        $response = ['success' => false, 'message' => ''];
        
        $firstName = $mysqli->real_escape_string(trim($_POST['firstName']));
        $lastName = $mysqli->real_escape_string(trim($_POST['lastName']));
        $email = $mysqli->real_escape_string(trim($_POST['email']));
        $phone = $mysqli->real_escape_string(trim($_POST['phone']));
        $password = $_POST['password'];
        $confirmPassword = $_POST['confirmPassword'];

        // Validasi
        if (empty($firstName) || empty($lastName) || empty($email) || empty($phone) || empty($password)) {
            $response['message'] = 'Semua field harus diisi!';
            echo json_encode($response);
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $response['message'] = 'Format email tidak valid!';
            echo json_encode($response);
            exit;
        }

        if ($password !== $confirmPassword) {
            $response['message'] = 'Password tidak cocok!';
            echo json_encode($response);
            exit;
        }

        if (strlen($password) < 6) {
            $response['message'] = 'Password minimal 6 karakter!';
            echo json_encode($response);
            exit;
        }

        // Cek email exist
        $emailCheck = $mysqli->query("SELECT id FROM users WHERE email = '$email'");
        if ($emailCheck->num_rows > 0) {
            $response['message'] = 'Email sudah terdaftar!';
            echo json_encode($response);
            exit;
        }

        // Generate username
        $username = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $firstName));
        $baseUsername = $username;
        $counter = 1;
        
        while ($mysqli->query("SELECT id FROM users WHERE username = '$username'")->num_rows > 0) {
            $username = $baseUsername . $counter;
            $counter++;
            if ($counter > 100) break;
        }

        // Hash password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        // Handle file upload
        $foto = 'default.jpg';
        if (isset($_FILES['profileFile']) && $_FILES['profileFile']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = '../uploads/profiles/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $fileName = uniqid() . '_' . basename($_FILES['profileFile']['name']);
            $uploadFile = $uploadDir . $fileName;

            $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];
            $fileType = mime_content_type($_FILES['profileFile']['tmp_name']);

            if (in_array($fileType, $allowedTypes) && $_FILES['profileFile']['size'] <= 2 * 1024 * 1024) {
                if (move_uploaded_file($_FILES['profileFile']['tmp_name'], $uploadFile)) {
                    $foto = $fileName;
                }
            }
        }

        // Prepare data for insert
        $name_lengkap = $firstName . ' ' . $lastName;
        $name = $firstName;
        $motor = '';
        $address = '';
        $no_jip = '';
        $role = 'user';
        $status = 'active';

        // INSERT query dengan semua kolom
        $sql = "INSERT INTO users 
                (username, name_lengkap, name, email, phone, password, role, status, motor, address, no_jip, foto, created_at, updated_at) 
                VALUES 
                ('$username', '$name_lengkap', '$name', '$email', '$phone', '$hashedPassword', '$role', '$status', '$motor', '$address', '$no_jip', '$foto', NOW(), NOW())";

        if ($mysqli->query($sql)) {
            $response['success'] = true;
            $response['message'] = 'User berhasil ditambahkan!';
        } else {
            $response['message'] = 'Error database: ' . $mysqli->error;
        }
        
        echo json_encode($response);
        exit;
    }
    
    if ($_POST['action'] === 'delete_user') {
        $response = ['success' => false, 'message' => ''];
        $userId = (int)$_POST['userId'];
        
        if ($userId == $currentUser['id']) {
            $response['message'] = 'Tidak bisa hapus user yang sedang login!';
            echo json_encode($response);
            exit;
        }
        
        $sql = "DELETE FROM users WHERE id = $userId";
        
        if ($mysqli->query($sql)) {
            $response['success'] = true;
            $response['message'] = 'User berhasil dihapus!';
        } else {
            $response['message'] = 'Gagal menghapus user: ' . $mysqli->error;
        }
        
        echo json_encode($response);
        exit;
    }
}

// Provide GET endpoint for fetching users as JSON (useful for AJAX/fallback)
if (isset($_GET['action']) && $_GET['action'] === 'get_users') {
  header('Content-Type: application/json; charset=utf-8');
  $out = [];
  try {
    $stmt2 = $mysqli->prepare("SELECT id, username, name_lengkap, name, email, phone, role, status, created_at, foto FROM users ORDER BY created_at DESC");
    if ($stmt2) {
      $stmt2->execute();
      $res = $stmt2->get_result();
      $i = 0;
      while ($r = $res->fetch_assoc()) {
        $fullName = !empty($r['name_lengkap']) ? $r['name_lengkap'] : ($r['name'] ?? '');
        if (empty($fullName)) $fullName = $r['username'];
        $initial = strtoupper(substr($fullName, 0, 1));
        $avatarClass = 'avatar-' . (($i % 5) + 1);
        $avatarUrl = null;
        if (!empty($r['foto'])) {
          $p = __DIR__ . '/../uploads/profiles/' . $r['foto'];
          if (file_exists($p)) $avatarUrl = '../uploads/profiles/' . $r['foto'];
          else {
            $p2 = __DIR__ . '/../uploads/tasks/' . $r['foto'];
            if (file_exists($p2)) $avatarUrl = '../uploads/tasks/' . $r['foto'];
          }
        }

        $out[] = [
          'id' => (int)$r['id'],
          'name' => $fullName,
          'username' => $r['username'],
          'email' => $r['email'],
          'phone' => $r['phone'],
          'role' => $r['role'],
          'status' => $r['status'],
          'initial' => $initial,
          'avatarClass' => $avatarClass,
          'avatarUrl' => $avatarUrl,
          'created_at' => $r['created_at'] ?? null
        ];
        $i++;
      }
    }
  } catch (Exception $e) {
    // ignore and return empty
  }
  echo json_encode($out);
  exit;
}

// Get all users (prepared)
$usersResult = null;
try {
  $stmt = $mysqli->prepare("SELECT id, username, name_lengkap, name, email, phone, role, status, created_at, foto FROM users ORDER BY created_at DESC");
  if ($stmt) {
    $stmt->execute();
    $usersResult = $stmt->get_result();
  }
} catch (Exception $e) {
  error_log('Error preparing users query: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Users | BM Garage</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    * {
      margin: 0; padding: 0; box-sizing: border-box;
      font-family: 'Poppins', sans-serif;
    }

    body {
      background: #f8f9fe;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      padding-bottom: 90px;
    }

    /* Header */
    header {
      background: linear-gradient(135deg, #4169E1, #1e3a8a);
      color: #fff;
      padding: 20px 20px 30px 20px;
      position: relative;
      border-radius: 0 0 25px 25px;
      box-shadow: 0 4px 20px rgba(65, 105, 225, 0.2);
    }

    .header-content {
      display: flex;
      align-items: center;
      gap: 15px;
      margin-bottom: 5px;
    }

    .back-btn {
      background: rgba(255, 255, 255, 0.25);
      border: none;
      color: white;
      width: 38px;
      height: 38px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      font-size: 1.1rem;
      transition: all 0.3s;
    }

    .back-btn:hover {
      background: rgba(255, 255, 255, 0.35);
    }

    .header-title {
      font-size: 1.4rem;
      font-weight: 600;
      letter-spacing: 0.3px;
    }

    /* Content */
    .content {
      padding: 20px;
      margin-top: -15px;
    }

    /* Search Box */
    .search-box {
      background: white;
      border-radius: 15px;
      padding: 14px 18px;
      display: flex;
      align-items: center;
      gap: 12px;
      margin-bottom: 18px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.06);
      border: 1px solid #e8ecf4;
    }

    .search-box i {
      color: #9ca3af;
      font-size: 1.05rem;
    }

    .search-box input {
      border: none;
      outline: none;
      flex: 1;
      font-size: 0.95rem;
      color: #333;
    }

    .search-box input::placeholder {
      color: #b0b7c3;
    }

    .section-title {
      font-size: 1.1rem;
      margin-bottom: 20px;
      color: #333;
      font-weight: 600;
    }

    .user-list {
      display: flex;
      flex-direction: column;
      gap: 15px;
    }

    .user-item {
      background: #fff;
      border-radius: 18px;
      padding: 18px;
      box-shadow: 0 2px 12px rgba(0,0,0,0.07);
      display: flex;
      align-items: center;
      gap: 15px;
      transition: all 0.3s ease;
      border: 1px solid #f0f3f8;
    }

    .user-item:hover {
      transform: translateY(-2px);
      box-shadow: 0 4px 20px rgba(0,0,0,0.12);
      border-color: #e0e5ed;
    }

    .user-avatar {
      width: 50px;
      height: 50px;
      border-radius: 50%;
      background: linear-gradient(135deg, #667eea, #764ba2);
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      font-size: 1.1rem;
      font-weight: 600;
      border: 3px solid #fff;
      box-shadow: 0 4px 10px rgba(0,0,0,0.1);
    }

    .user-avatar.avatar-1 { background: linear-gradient(135deg, #667eea, #764ba2); }
    .user-avatar.avatar-2 { background: linear-gradient(135deg, #f093fb, #f5576c); }
    .user-avatar.avatar-3 { background: linear-gradient(135deg, #4facfe, #00f2fe); }
    .user-avatar.avatar-4 { background: linear-gradient(135deg, #43e97b, #38f9d7); }
    .user-avatar.avatar-5 { background: linear-gradient(135deg, #fa709a, #fee140); }

    .user-info-list {
      flex: 1;
    }

    .user-name {
      font-weight: 600;
      color: #333;
      margin-bottom: 5px;
      font-size: 1rem;
    }

    .user-role {
      font-size: 0.85rem;
      color: #666;
      background: #f8faff;
      padding: 4px 10px;
      border-radius: 8px;
      display: inline-block;
      border: 1px solid #e8f0ff;
    }

    .user-status {
      display: flex;
      align-items: center;
      gap: 8px;
      margin-top: 8px;
    }

    .status-dot {
      width: 8px;
      height: 8px;
      border-radius: 50%;
      background: #10b981;
    }

    .status-text {
      font-size: 0.8rem;
      color: #666;
    }

    .user-action {
      display: flex;
      gap: 10px;
    }

    .action-btn {
      background: #f8faff;
      border: none;
      border-radius: 8px;
      width: 36px;
      height: 36px;
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      color: #666;
      transition: all 0.3s ease;
      font-size: 0.9rem;
    }

    .action-btn:hover {
      transform: scale(1.1);
      box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }

    .more-btn:hover {
      background: #ef4444;
      color: white;
    }

    /* Floating Add Button */
    .floating-add-btn {
      position: fixed;
      right: 20px;
      bottom: 90px;
      background: linear-gradient(135deg, #4169E1, #5b7ff5);
      color: white;
      border: none;
      border-radius: 50%;
      width: 58px;
      height: 58px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.4rem;
      cursor: pointer;
      box-shadow: 0 6px 20px rgba(65, 105, 225, 0.4);
      z-index: 99;
      transition: all 0.3s ease;
    }

    .floating-add-btn:hover {
      transform: scale(1.08) rotate(90deg);
      box-shadow: 0 8px 25px rgba(65, 105, 225, 0.5);
    }

    /* Bottom Navigation */
    .bottom-nav {
      position: fixed;
      bottom: 20px;
      left: 50%;
      transform: translateX(-50%);
      background: #ffffff;
      display: flex;
      justify-content: center;
      align-items: center;
      gap: 5px;
      width: auto;
      max-width: 90%;
      padding: 8px;
      border-radius: 50px;
      box-shadow: 0 4px 15px rgba(0,0,0,0.1);
      z-index: 100;
    }

    .bottom-nav a {
      text-align: center;
      color: #9ca3af;
      text-decoration: none;
      font-weight: 500;
      border-radius: 25px;
      padding: 11px 20px;
      font-size: 15px;
      transition: all 0.3s ease;
      display: inline-flex;
      align-items: center;
      gap: 7px;
      white-space: nowrap;
    }

    .bottom-nav a i {
      font-size: 17px;
    }

    .bottom-nav a.active { 
      background: #4169E1; 
      color: #fff;
    }

    .bottom-nav a:not(.active):hover {
      color: #4169E1;
      background: #f3f4f6;
    }

    /* Modal styles */
    .modal {
      display: none;
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background-color: rgba(0, 0, 0, 0.3);
      z-index: 1000;
      animation: fadeIn 0.3s ease;
    }

    @keyframes fadeIn {
      from { opacity: 0; }
      to { opacity: 1; }
    }

    @keyframes slideUp {
      from { transform: translateY(100%); }
      to { transform: translateY(0); }
    }

    .modal-content {
      position: absolute;
      bottom: 0;
      left: 0;
      right: 0;
      background-color: white;
      border-top-left-radius: 30px;
      border-top-right-radius: 30px;
      width: 100%;
      max-height: 90vh;
      overflow-y: auto;
      box-shadow: 0 -5px 30px rgba(0, 0, 0, 0.15);
      animation: slideUp 0.3s ease;
    }

    .modal-header {
      background: linear-gradient(135deg, #4169E1, #1e3a8a);
      color: white;
      padding: 25px 20px;
      border-top-left-radius: 30px;
      border-top-right-radius: 30px;
      position: relative;
      text-align: center;
    }

    .modal-back-btn {
      position: absolute;
      left: 15px;
      top: 50%;
      transform: translateY(-50%);
      background: rgba(255, 255, 255, 0.2);
      border: none;
      color: white;
      width: 40px;
      height: 40px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      font-size: 1.2rem;
      transition: all 0.3s;
    }

    .modal-back-btn:hover {
      background: rgba(255, 255, 255, 0.3);
    }

    .modal-header h3 {
      color: white;
      font-size: 1.3rem;
      margin: 0;
      font-weight: 600;
    }

    .modal-body {
      padding: 25px 20px;
    }

    .form-title {
      font-size: 1.1rem;
      font-weight: 700;
      color: #333;
      margin-bottom: 25px;
    }

    .form-group {
      margin-bottom: 20px;
    }

    .form-group label {
      display: block;
      margin-bottom: 8px;
      color: #333;
      font-weight: 500;
      font-size: 0.9rem;
    }

    .form-group input {
      width: 100%;
      padding: 14px 16px;
      border: 1px solid #ddd;
      border-radius: 8px;
      font-size: 0.95rem;
      background: white;
      transition: all 0.3s;
      font-family: 'Poppins', sans-serif;
    }

    .form-group input:focus {
      outline: none;
      border-color: #4169E1;
      box-shadow: 0 0 0 3px rgba(65, 105, 225, 0.1);
    }

    .phone-input {
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .phone-prefix {
      background: #f8faff;
      padding: 14px 16px;
      border-radius: 8px;
      color: #4169E1;
      font-weight: 600;
      min-width: 70px;
      text-align: center;
      border: 1px solid #ddd;
      font-size: 0.95rem;
    }

    .phone-input input {
      flex: 1;
    }

    .form-row {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 15px;
    }

    .file-upload-section {
      margin-bottom: 20px;
    }

    .file-upload-title {
      display: flex;
      align-items: center;
      gap: 8px;
      font-size: 0.9rem;
      font-weight: 500;
      color: #333;
      margin-bottom: 12px;
    }

    .file-upload-title i {
      color: #4169E1;
    }

    .file-upload-area {
      border: 2px dashed #ddd;
      border-radius: 12px;
      padding: 30px 20px;
      text-align: center;
      cursor: pointer;
      transition: all 0.3s ease;
      background: #fafafa;
    }

    .file-upload-area:hover {
      border-color: #4169E1;
      background: #f0f4ff;
    }

    .file-upload-icon {
      font-size: 2.5rem;
      color: #ccc;
      margin-bottom: 10px;
    }

    .file-upload-text {
      font-size: 0.95rem;
      color: #666;
      margin-bottom: 5px;
      font-weight: 500;
    }

    .file-upload-hint {
      font-size: 0.8rem;
      color: #999;
    }

    .file-preview-container {
      margin-top: 15px;
      display: none;
    }

    .file-preview {
      position: relative;
      display: inline-block;
      margin-right: 10px;
      margin-bottom: 10px;
    }

    .file-preview img {
      width: 80px;
      height: 80px;
      object-fit: cover;
      border-radius: 8px;
      border: 2px solid #e0e5ed;
    }

    .file-preview-remove {
      position: absolute;
      top: -5px;
      right: -5px;
      background: #ef4444;
      color: white;
      border: none;
      border-radius: 50%;
      width: 20px;
      height: 20px;
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      font-size: 0.7rem;
    }

    .password-toggle {
      position: relative;
    }

    .password-toggle input {
      padding-right: 50px;
    }

    .toggle-icon {
      position: absolute;
      right: 15px;
      top: 50%;
      transform: translateY(-50%);
      color: #666;
      cursor: pointer;
      background: none;
      border: none;
      font-size: 1rem;
      transition: color 0.2s;
    }

    .toggle-icon:hover {
      color: #4169E1;
    }

    .divider {
      height: 1px;
      background: #e5e7eb;
      margin: 25px 0;
    }

    .form-actions {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 15px;
      margin-top: 30px;
      padding: 20px;
      background: white;
    }

    .btn {
      padding: 15px 30px;
      border: none;
      border-radius: 10px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.3s;
      font-size: 1rem;
      font-family: 'Poppins', sans-serif;
    }

    .btn-cancel {
      background: white;
      color: #333;
      border: 1px solid #ddd;
    }

    .btn-cancel:hover {
      background: #f5f5f5;
    }

    .btn-save {
      background: #4169E1;
      color: white;
      border: none;
    }

    .btn-save:hover {
      background: #1e3a8a;
      box-shadow: 0 4px 12px rgba(65, 105, 225, 0.3);
    }

    /* Notification */
    .notification {
      position: fixed;
      top: 20px;
      right: 20px;
      background: #10b981;
      color: white;
      padding: 15px 25px;
      border-radius: 10px;
      box-shadow: 0 4px 15px rgba(0,0,0,0.2);
      z-index: 1001;
      display: flex;
      align-items: center;
      gap: 10px;
      transform: translateX(150%);
      transition: transform 0.3s ease;
    }

    .notification.show {
      transform: translateX(0);
    }

    .notification.error {
      background: #ef4444;
    }

    .notification i {
      font-size: 1.2rem;
    }

    /* No results */
    .no-results {
      text-align: center;
      padding: 60px 20px;
      color: #666;
    }

    .no-results i {
      font-size: 4rem;
      color: #ddd;
      margin-bottom: 20px;
    }

    .no-results p {
      margin-bottom: 15px;
      font-size: 1.1rem;
    }

    /* Delete confirmation modal */
    .delete-modal {
      display: none;
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background-color: rgba(0, 0, 0, 0.3);
      z-index: 1000;
      animation: fadeIn 0.3s ease;
    }

    .delete-modal-content {
      position: absolute;
      bottom: 0;
      left: 0;
      right: 0;
      background-color: white;
      border-top-left-radius: 30px;
      border-top-right-radius: 30px;
      width: 100%;
      padding: 30px 20px;
      box-shadow: 0 -5px 30px rgba(0, 0, 0, 0.15);
      animation: slideUp 0.3s ease;
    }

    .delete-modal h3 {
      color: #333;
      margin-bottom: 15px;
      font-size: 1.3rem;
      text-align: center;
    }

    .delete-modal p {
      color: #666;
      margin-bottom: 25px;
      text-align: center;
      line-height: 1.5;
    }

    .delete-actions {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 15px;
    }

    .btn-delete {
      background: #ef4444;
      color: white;
    }

    .btn-delete:hover {
      background: #dc2626;
      box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
    }

    /* Dropdown Menu */
    .dropdown {
      position: relative;
      display: inline-block;
    }

    .dropdown-toggle {
      background: #f8faff;
      border: none;
      border-radius: 8px;
      width: 36px;
      height: 36px;
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      color: #666;
      transition: all 0.3s ease;
      font-size: 0.9rem;
    }

    .dropdown-toggle:hover {
      background: #eef2ff;
    }

    .dropdown-menu {
      position: absolute;
      top: 100%;
      right: 0;
      background: white;
      border-radius: 8px;
      box-shadow: 0 4px 15px rgba(0,0,0,0.1);
      padding: 5px 0;
      min-width: 120px;
      z-index: 10;
      display: none;
    }

    .dropdown-menu.show {
      display: block;
    }

    .dropdown-item {
      display: flex;
      align-items: center;
      gap: 8px;
      padding: 8px 15px;
      color: #333;
      text-decoration: none;
      font-size: 0.85rem;
      transition: all 0.2s;
      border: none;
      background: none;
      width: 100%;
      text-align: left;
      cursor: pointer;
    }

    .dropdown-item:hover {
      background: #f8faff;
    }

    .dropdown-item i {
      font-size: 0.8rem;
      width: 16px;
      text-align: center;
    }

    .dropdown-item.view {
      color: #4169E1;
    }

    .dropdown-item.edit {
      color: #10b981;
    }

    .dropdown-item.delete {
      color: #ef4444;
    }

    @media (max-width: 480px) {
      .bottom-nav {
        bottom: 10px;
        padding: 6px 8px;
        gap: 4px;
      }

      .bottom-nav a {
        padding: 10px 16px;
        font-size: 13px;
        gap: 6px;
      }

      .bottom-nav a i {
        font-size: 16px;
      }

      .floating-add-btn {
        bottom: 80px;
        right: 15px;
        width: 52px;
        height: 52px;
        font-size: 1.2rem;
      }
    }
  </style>
</head>
<body>

  <header>
    <div class="header-content">
      <button class="back-btn" onclick="window.location.href='dashboard.php'">
        <i class="fas fa-arrow-left"></i>
      </button>
      <div class="header-title">Users</div>
    </div>
  </header>

  <div class="notification" id="successNotification">
    <i class="fas fa-check-circle"></i>
    <span id="notificationText">User berhasil ditambahkan!</span>
  </div>

  <div class="content">
    <div class="search-box">
      <i class="fas fa-search"></i>
      <input type="text" placeholder="Cari pengguna..." id="searchInput">
    </div>

    <h2 class="section-title">Daftar Pengguna</h2>

    <div class="user-list" id="userList">
      <!-- User list akan diisi oleh JavaScript -->
    </div>
  </div>

  <button class="floating-add-btn" id="addUserBtn">
    <i class="fas fa-plus"></i>
  </button>

  <!-- Add User Modal -->
  <div class="modal" id="addUserModal">
    <div class="modal-content">
      <div class="modal-header">
        <button class="modal-back-btn" id="closeModalBtn">
          <i class="fas fa-arrow-left"></i>
        </button>
        <h3>User Baru</h3>
      </div>

      <div class="modal-body">
        <div class="form-title">Form User - Tambah Pengguna Baru</div>

        <form id="addUserForm" enctype="multipart/form-data">
          <div class="form-group">
            <label for="firstName">Nama Depan</label>
            <input type="text" id="firstName" placeholder="Masukkan nama depan" required>
          </div>

          <div class="form-group">
            <label for="lastName">Nama Belakang</label>
            <input type="text" id="lastName" placeholder="Masukkan nama belakang" required>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label for="userEmail">Email</label>
              <input type="email" id="userEmail" placeholder="contoh@email.com" required>
            </div>

            <div class="form-group">
              <label for="phoneNumber">No. Telepon</label>
              <div class="phone-input">
                <div class="phone-prefix">+62</div>
                <input type="tel" id="phoneNumber" placeholder="8123456789" required>
              </div>
            </div>
          </div>

          <div class="file-upload-section">
            <div class="file-upload-title">
              <i class="fas fa-camera"></i>
              Foto Profil (Opsional):
            </div>
            <div class="file-upload-area" id="profileFileUploadArea">
              <div class="file-upload-icon">
                <i class="fas fa-cloud-upload-alt"></i>
              </div>
              <div class="file-upload-text">Klik untuk upload foto profil</div>
              <div class="file-upload-hint">Maksimal 2MB, format: JPG, PNG</div>
              <input type="file" id="profileFileInput" accept="image/*" style="display: none;">
            </div>
            <div class="file-preview-container" id="profileFilePreviewContainer"></div>
          </div>

          <div class="form-group">
            <label for="password">Password</label>
            <div class="password-toggle">
              <input type="password" id="password" placeholder="Masukkan password" required>
              <button type="button" class="toggle-icon" id="togglePassword">
                <i class="fas fa-eye"></i>
              </button>
            </div>
          </div>

          <div class="form-group">
            <label for="confirmPassword">Konfirmasi Password</label>
            <div class="password-toggle">
              <input type="password" id="confirmPassword" placeholder="Masukkan ulang password" required>
              <button type="button" class="toggle-icon" id="toggleConfirmPassword">
                <i class="fas fa-eye"></i>
              </button>
            </div>
          </div>

          <div class="form-actions">
            <button type="button" class="btn btn-cancel" id="cancelBtn">Batal</button>
            <button type="submit" class="btn btn-save">Simpan</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Delete Confirmation Modal -->
  <div class="delete-modal" id="deleteModal">
    <div class="delete-modal-content">
      <h3>Hapus Pengguna</h3>
      <p>Apakah Anda yakin ingin menghapus pengguna ini? Tindakan ini tidak dapat dibatalkan.</p>
      <div class="delete-actions">
        <button class="btn btn-cancel" id="cancelDeleteBtn">Batal</button>
        <button class="btn btn-delete" id="confirmDeleteBtn">Hapus</button>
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
      <i class="fa-solid fa-list-check"></i>
      <span>Tasks</span>
    </a>
    <a href="users.php" class="active">
      <i class="fa-solid fa-user-group"></i>
      <span>Users</span>
    </a>
    <a href="profile.php">
      <i class="fa-solid fa-user"></i>
      <span>Profile</span>
    </a>
  </div>

  <script>
    // Data dari PHP
    const usersFromDB = <?php
      $usersArray = [];
      if ($usersResult && $usersResult->num_rows > 0) {
        $index = 0;
        while ($row = $usersResult->fetch_assoc()) {
          $fullName = !empty($row['name_lengkap']) ? $row['name_lengkap'] : ($row['name'] ?? '');
          if (empty($fullName)) $fullName = $row['username'];
          $initial = strtoupper(substr($fullName, 0, 1));
          $avatarClass = 'avatar-' . (($index % 5) + 1);

          // Resolve avatar URL if foto column present
          $avatarUrl = null;
          if (!empty($row['foto'])) {
            $possible = __DIR__ . '/../uploads/profiles/' . $row['foto'];
            if (file_exists($possible)) {
              $avatarUrl = '../uploads/profiles/' . $row['foto'];
            } else {
              // fallback to uploads root
              $possible2 = __DIR__ . '/../uploads/tasks/' . $row['foto'];
              if (file_exists($possible2)) {
                $avatarUrl = '../uploads/tasks/' . $row['foto'];
              } else {
                $avatarUrl = null;
              }
            }
          }

          $usersArray[] = [
            'id' => (int)$row['id'],
            'name' => $fullName,
            'username' => $row['username'],
            'email' => $row['email'],
            'phone' => $row['phone'],
            'role' => $row['role'],
            'status' => $row['status'],
            'initial' => $initial,
            'avatarClass' => $avatarClass,
            'avatarUrl' => $avatarUrl,
            'created_at' => $row['created_at'] ?? null
          ];
          $index++;
        }
      }
      echo json_encode($usersArray);
    ?>;

    let users = usersFromDB;
    let userToDelete = null;
    let activeDropdown = null;

    // DOM Elements
    const userList = document.getElementById('userList');
    const searchInput = document.getElementById('searchInput');
    const addUserBtn = document.getElementById('addUserBtn');
    const addUserModal = document.getElementById('addUserModal');
    const addUserForm = document.getElementById('addUserForm');
    const cancelBtn = document.getElementById('cancelBtn');
    const closeModalBtn = document.getElementById('closeModalBtn');
    const togglePassword = document.getElementById('togglePassword');
    const toggleConfirmPassword = document.getElementById('toggleConfirmPassword');
    const passwordInput = document.getElementById('password');
    const confirmPasswordInput = document.getElementById('confirmPassword');
    const successNotification = document.getElementById('successNotification');
    const notificationText = document.getElementById('notificationText');
    const deleteModal = document.getElementById('deleteModal');
    const cancelDeleteBtn = document.getElementById('cancelDeleteBtn');
    const confirmDeleteBtn = document.getElementById('confirmDeleteBtn');

    // Initialize
    function initApp() {
      // If server-injected users are empty, try AJAX fallback
      if (!users || users.length === 0) {
        fetch('users.php?action=get_users')
          .then(r => r.json())
          .then(data => {
            if (Array.isArray(data) && data.length > 0) {
              users = data;
            }
            displayUsers(users);
          })
          .catch(err => {
            console.warn('Failed to fetch users via AJAX fallback:', err);
            displayUsers(users);
          });
      } else {
        displayUsers(users);
      }

      setupEventListeners();
    }

    // Setup Event Listeners
    function setupEventListeners() {
      searchInput.addEventListener('input', searchUsers);
      addUserBtn.addEventListener('click', openModal);
      cancelBtn.addEventListener('click', closeModal);
      closeModalBtn.addEventListener('click', closeModal);

      addUserModal.addEventListener('click', (e) => {
        if (e.target === addUserModal) closeModal();
      });

      deleteModal.addEventListener('click', (e) => {
        if (e.target === deleteModal) closeDeleteModal();
      });

      cancelDeleteBtn.addEventListener('click', closeDeleteModal);
      confirmDeleteBtn.addEventListener('click', confirmDelete);

      togglePassword.addEventListener('click', () => {
        const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
        passwordInput.setAttribute('type', type);
        togglePassword.innerHTML = type === 'password' ? '<i class="fas fa-eye"></i>' : '<i class="fas fa-eye-slash"></i>';
      });

      toggleConfirmPassword.addEventListener('click', () => {
        const type = confirmPasswordInput.getAttribute('type') === 'password' ? 'text' : 'password';
        confirmPasswordInput.setAttribute('type', type);
        toggleConfirmPassword.innerHTML = type === 'password' ? '<i class="fas fa-eye"></i>' : '<i class="fas fa-eye-slash"></i>';
      });

      // File upload event listeners
      const profileFileUploadArea = document.getElementById('profileFileUploadArea');
      const profileFileInput = document.getElementById('profileFileInput');

      profileFileUploadArea.addEventListener('click', () => {
        profileFileInput.click();
      });

      profileFileInput.addEventListener('change', handleFileSelect);

      addUserForm.addEventListener('submit', handleAddUser);

      // Close dropdown when clicking outside
      document.addEventListener('click', (e) => {
        if (activeDropdown && !activeDropdown.contains(e.target)) {
          const dropdownMenu = activeDropdown.querySelector('.dropdown-menu');
          if (dropdownMenu) {
            dropdownMenu.classList.remove('show');
          }
          activeDropdown = null;
        }
      });
    }

    // Display users
    function displayUsers(userArray) {
      userList.innerHTML = '';
      
      if (userArray.length === 0) {
        userList.innerHTML = `
          <div class="no-results">
            <i class="fas fa-users"></i>
            <p>Belum ada pengguna</p>
            <p>Tambahkan pengguna baru dengan klik tombol +</p>
          </div>
        `;
        return;
      }
      
      userArray.forEach((user) => {
        const userItem = document.createElement('div');
        userItem.className = 'user-item';
        userItem.setAttribute('data-user-id', user.id);
        
        userItem.innerHTML = `
          <div class="user-avatar ${user.avatarClass}">${user.initial}</div>
          <div class="user-info-list">
            <div class="user-name">${user.name}</div>
            <div class="user-role">${user.role}</div>
            <div class="user-status">
              <div class="status-dot" style="background: ${user.status === 'active' ? '#10b981' : '#9ca3af'}"></div>
              <div class="status-text">${user.status === 'active' ? 'Active' : 'Inactive'}</div>
            </div>
          </div>
          <div class="user-action">
            <div class="dropdown">
              <button class="dropdown-toggle">
                <i class="fas fa-ellipsis-v"></i>
              </button>
              <div class="dropdown-menu">
                <button class="dropdown-item view" onclick="viewUser(${user.id})">
                  <i class="fas fa-eye"></i>
                  <span>View</span>
                </button>
                <button class="dropdown-item edit" onclick="editUser(${user.id})">
                  <i class="fas fa-edit"></i>
                  <span>Edit</span>
                </button>
                <button class="dropdown-item delete" onclick="showDeleteConfirmation(${user.id})">
                  <i class="fas fa-trash"></i>
                  <span>Delete</span>
                </button>
              </div>
            </div>
          </div>
        `;
        
        // Add event listener for dropdown toggle
        const dropdownToggle = userItem.querySelector('.dropdown-toggle');
        const dropdownMenu = userItem.querySelector('.dropdown-menu');
        
        dropdownToggle.addEventListener('click', (e) => {
          e.stopPropagation();
          
          // Close any other open dropdowns
          if (activeDropdown && activeDropdown !== userItem.querySelector('.dropdown')) {
            const otherDropdownMenu = activeDropdown.querySelector('.dropdown-menu');
            if (otherDropdownMenu) {
              otherDropdownMenu.classList.remove('show');
            }
          }
          
          // Toggle current dropdown
          dropdownMenu.classList.toggle('show');
          activeDropdown = userItem.querySelector('.dropdown');
        });
        
        userList.appendChild(userItem);
      });
    }

    // Search users
    function searchUsers() {
      const searchTerm = searchInput.value.toLowerCase();
      const filteredUsers = users.filter(user => 
        user.name.toLowerCase().includes(searchTerm) || 
        user.role.toLowerCase().includes(searchTerm) ||
        user.email.toLowerCase().includes(searchTerm) ||
        user.username.toLowerCase().includes(searchTerm)
      );
      displayUsers(filteredUsers);
    }

    // Show notification
    function showNotification(message, isError = false) {
      notificationText.textContent = message;
      successNotification.className = 'notification' + (isError ? ' error' : '');
      successNotification.classList.add('show');
      setTimeout(() => {
        successNotification.classList.remove('show');
      }, 3000);
    }

    // Open modal
    function openModal() {
      addUserModal.style.display = 'block';
      document.body.style.overflow = 'hidden';
    }

    // Close modal
    function closeModal() {
      addUserModal.style.display = 'none';
      document.body.style.overflow = 'auto';
      addUserForm.reset();
      removeFile();
    }

    // View user
    function viewUser(userId) {
      // Implement view user functionality
      showNotification('Fitur View akan diimplementasikan nanti');
    }

    // Edit user
    function editUser(userId) {
      // Implement edit user functionality
      showNotification('Fitur Edit akan diimplementasikan nanti');
    }

    // Show delete confirmation
    function showDeleteConfirmation(userId) {
      userToDelete = userId;
      deleteModal.style.display = 'block';
      document.body.style.overflow = 'hidde';
    }

    // Close delete modal
    function closeDeleteModal() {
      deleteModal.style.display = 'none';
      document.body.style.overflow = 'auto';
      userToDelete = null;
    }

    // Handle add user
    async function handleAddUser(e) {
      e.preventDefault();
      
      const firstName = document.getElementById('firstName').value.trim();
      const lastName = document.getElementById('lastName').value.trim();
      const email = document.getElementById('userEmail').value.trim();
      const phone = document.getElementById('phoneNumber').value.trim();
      const password = document.getElementById('password').value;
      const confirmPassword = document.getElementById('confirmPassword').value;

      // Validasi
      if (!firstName || !lastName || !email || !phone || !password || !confirmPassword) {
        showNotification('⚠️ Semua field harus diisi!', true);
        return;
      }

      const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
      if (!emailRegex.test(email)) {
        showNotification('⚠️ Format email tidak valid!', true);
        return;
      }

      if (phone.length < 9 || phone.length > 13) {
        showNotification('⚠️ Nomor telepon harus 9-13 digit!', true);
        return;
      }

      if (!/^\d+$/.test(phone)) {
        showNotification('⚠️ Nomor telepon hanya boleh berisi angka!', true);
        return;
      }

      if (password !== confirmPassword) {
        showNotification('⚠️ Password dan konfirmasi password tidak cocok!', true);
        return;
      }

      if (password.length < 6) {
        showNotification('⚠️ Password harus minimal 6 karakter!', true);
        return;
      }

      try {
        const formData = new FormData();
        formData.append('action', 'add_user');
        formData.append('firstName', firstName);
        formData.append('lastName', lastName);
        formData.append('email', email);
        formData.append('phone', '+62' + phone);
        formData.append('password', password);
        formData.append('confirmPassword', confirmPassword);

        const response = await fetch('users.php', {
          method: 'POST',
          body: formData
        });

        const result = await response.json();

        if (result.success) {
          showNotification('✅ ' + result.message);
          closeModal();
          
          // Reload page untuk update data
          setTimeout(() => {
            location.reload();
          }, 1500);
        } else {
          showNotification('❌ ' + result.message, true);
        }
      } catch (error) {
        console.error('Error:', error);
        showNotification('❌ Terjadi kesalahan saat menambahkan user', true);
      }
    }

    // Confirm delete
    async function confirmDelete() {
      if (!userToDelete) return;

      try {
        const formData = new FormData();
        formData.append('action', 'delete_user');
        formData.append('userId', userToDelete);

        const response = await fetch('users.php', {
          method: 'POST',
          body: formData
        });

        const result = await response.json();

        if (result.success) {
          showNotification('✅ ' + result.message);
          closeDeleteModal();
          
          // Remove user from local array
          users = users.filter(user => user.id !== userToDelete);
          displayUsers(users);
        } else {
          showNotification('❌ ' + result.message, true);
          closeDeleteModal();
        }
      } catch (error) {
        console.error('Error:', error);
        showNotification('❌ Terjadi kesalahan saat menghapus user', true);
        closeDeleteModal();
      }
    }

    // Handle file select
    function handleFileSelect(event) {
      const file = event.target.files[0];
      const previewContainer = document.getElementById('profileFilePreviewContainer');

      if (file) {
        // Validate file type
        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];
        if (!allowedTypes.includes(file.type)) {
          showNotification('⚠️ Hanya file JPG, JPEG, atau PNG yang diperbolehkan!', true);
          event.target.value = '';
          return;
        }

        // Validate file size (2MB max)
        const maxSize = 2 * 1024 * 1024; // 2MB
        if (file.size > maxSize) {
          showNotification('⚠️ Ukuran file maksimal 2MB!', true);
          event.target.value = '';
          return;
        }

        // Show preview
        const reader = new FileReader();
        reader.onload = function(e) {
          previewContainer.innerHTML = `
            <div class="file-preview">
              <img src="${e.target.result}" alt="Preview">
              <button type="button" class="file-preview-remove" onclick="removeFile()">
                <i class="fas fa-times"></i>
              </button>
            </div>
          `;
          previewContainer.style.display = 'block';
        };
        reader.readAsDataURL(file);
      } else {
        removeFile();
      }
    }

    // Remove file
    function removeFile() {
      const previewContainer = document.getElementById('profileFilePreviewContainer');
      const fileInput = document.getElementById('profileFileInput');

      previewContainer.innerHTML = '';
      previewContainer.style.display = 'none';
      fileInput.value = '';
    }

    // Export to global scope
    window.showDeleteConfirmation = showDeleteConfirmation;
    window.removeFile = removeFile;
    window.viewUser = viewUser;
    window.editUser = editUser;

    // Initialize app when DOM is ready
    document.addEventListener('DOMContentLoaded', initApp);
  </script>
</body>
</html>