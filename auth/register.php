<?php
session_start();
require_once '../inc/koneksi.php';

// Jika sudah login, langsung arahkan ke dashboard
if (isset($_SESSION['admin'])) {
    header("Location: ../admin/dashboard.php");
    exit;
}

$error = "";
$success = "";

// Proses registrasi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);
    $email = trim($_POST['email']);
    $name = trim($_POST['name']);

    // Validasi
    if (empty($username) || empty($password) || empty($confirm_password) || empty($email) || empty($name)) {
        $error = "❌ Semua field harus diisi!";
    } elseif ($password !== $confirm_password) {
        $error = "❌ Password tidak cocok!";
    } elseif (strlen($password) < 6) {
        $error = "❌ Password minimal 6 karakter!";
    } else {
        // Cek apakah username sudah ada
        $check_query = $mysqli->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $check_query->bind_param("ss", $username, $email);
        $check_query->execute();
        $check_result = $check_query->get_result();

        if ($check_result->num_rows > 0) {
            $error = "❌ Username atau email sudah terdaftar!";
        } else {
            // PERBAIKAN: Gunakan kolom yang ada di database
            // Sesuaikan dengan struktur tabel users Anda
            $hashed_password = md5($password);
            $role = 'user';
            $created_at = date('Y-m-d H:i:s');
            
            // Query dengan kolom yang benar
            $insert_query = $mysqli->prepare("INSERT INTO users (username, password, email, nama_lengkap, role, created_at) VALUES (?, ?, ?, ?, ?, ?)");
            $insert_query->bind_param("ssssss", $username, $hashed_password, $email, $name, $role, $created_at);

            if ($insert_query->execute()) {
                $success = "✅ Registrasi berhasil! Silakan login.";
                // Auto redirect ke login setelah 2 detik
                header("refresh:2;url=login.php");
            } else {
                $error = "❌ Gagal registrasi: " . $mysqli->error;
            }
            $insert_query->close();
        }
        $check_query->close();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up | BM Garage</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 20px;
        }
        .register-container {
            background: #fff;
            padding: 40px;
            border-radius: 15px;
            width: 100%;
            max-width: 450px;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.2);
        }
        .register-header { text-align: center; margin-bottom: 30px; }
        .register-header h1 { color: #667eea; font-size: 24px; font-weight: 600; margin-bottom: 10px; }
        .register-header p { color: #666; font-size: 14px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; color: #333; font-weight: 500; }
        .form-group input {
            width: 100%; padding: 12px 15px;
            border: 1px solid #ddd; border-radius: 8px; font-size: 14px;
            transition: border-color 0.3s;
        }
        .form-group input:focus { border-color: #667eea; outline: none; }
        .signup-btn {
            width: 100%; padding: 12px;
            border: none; border-radius: 8px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff;
            font-weight: 600; font-size: 16px;
            cursor: pointer; transition: all 0.3s;
            margin-bottom: 20px;
        }
        .signup-btn:hover { 
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        .login-link { text-align: center; font-size: 14px; color: #666; }
        .login-link a { color: #667eea; text-decoration: none; font-weight: 500; }
        .login-link a:hover { text-decoration: underline; }
        .error {
            color: #ff3333; text-align: center; margin-bottom: 15px;
            padding: 10px; background-color: #ffe6e6; border-radius: 5px;
            font-size: 14px;
        }
        .success {
            color: #00a800; text-align: center; margin-bottom: 15px;
            padding: 10px; background-color: #e8ffe8; border-radius: 5px;
            font-size: 14px;
        }
        .password-requirements {
            font-size: 12px; color: #666; margin-top: 5px;
        }
        .info-box {
            background: #e8f4ff;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 13px;
            color: #667eea;
            border-left: 4px solid #667eea;
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-header">
            <h1>Sign Up</h1>
            <p>Buat akun baru untuk mulai</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <div class="info-box">
            💡 <strong>Info:</strong> Akun akan otomatis muncul di Dashboard → Anggota Tim
        </div>

        <form method="POST" action="">
            <div class="form-group">
                <label for="name">Nama Lengkap</label>
                <input type="text" id="name" name="name" placeholder="Masukkan nama lengkap" required value="<?= isset($_POST['name']) ? htmlspecialchars($_POST['name']) : '' ?>">
            </div>

            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" placeholder="Buat username" required value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : '' ?>">
            </div>

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" placeholder="Masukkan email" required value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Buat password" required>
                <div class="password-requirements">Minimal 6 karakter</div>
            </div>

            <div class="form-group">
                <label for="confirm_password">Konfirmasi Password</label>
                <input type="password" id="confirm_password" name="confirm_password" placeholder="Ulangi password" required>
            </div>

            <button type="submit" class="signup-btn">Sign Up</button>
        </form>

        <div class="login-link">
            Sudah punya akun? <a href="login.php">Sign In</a>
        </div>
    </div>

    <script>
        // Validasi password match real-time
        document.getElementById('confirm_password').addEventListener('input', function() {
            const password = document.getElementById('password').value;
            const confirmPassword = this.value;
            
            if (confirmPassword !== '' && password !== confirmPassword) {
                this.style.borderColor = '#ff3333';
            } else {
                this.style.borderColor = '#667eea';
            }
        });

        // Validasi form sebelum submit
        document.querySelector('form').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('❌ Password tidak cocok!');
                return false;
            }
            
            if (password.length < 6) {
                e.preventDefault();
                alert('❌ Password minimal 6 karakter!');
                return false;
            }
        });
    </script>
</body>
</html>