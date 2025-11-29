<?php
session_start();
require_once '../inc/koneksi.php';

// Jika sudah login, langsung arahkan ke dashboard
if (isset($_SESSION['admin'])) {
    header("Location: ../admin/dashboard.php");
    exit;
}

$error = "";

// Proses login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    // Cari user di database
    $query = $mysqli->prepare("SELECT * FROM users WHERE username = ?");
    
    if ($query) {
        $query->bind_param("s", $username);
        $query->execute();
        $result = $query->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            // Check password dengan MD5
            $hashed_password = md5($password);
            
            // DEBUG: Tampilkan info untuk troubleshooting
            // echo "Input Password MD5: " . $hashed_password . "<br>";
            // echo "Database Password: " . $user['password'] . "<br>";
            
            if ($hashed_password === $user['password']) {
                $_SESSION['admin'] = $username;
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['role'] = $user['role'] ?? 'user';
                header("Location: ../admin/dashboard.php");
                exit;
            } else {
                $error = "❌ Password salah!";
            }
        } else {
            $error = "❌ Username tidak ditemukan!";
        }
        $query->close();
    } else {
        $error = "❌ Error sistem!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In | BM Garage</title>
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
        .login-container {
            background: #fff;
            padding: 40px;
            border-radius: 15px;
            width: 100%;
            max-width: 400px;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.2);
        }
        .login-header { text-align: center; margin-bottom: 30px; }
        .login-header h1 { color: #667eea; font-size: 24px; font-weight: 600; margin-bottom: 10px; }
        .login-header p { color: #666; font-size: 14px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; color: #333; font-weight: 500; }
        .form-group input {
            width: 100%; padding: 12px 15px;
            border: 1px solid #ddd; border-radius: 8px; font-size: 14px;
            transition: border-color 0.3s;
        }
        .form-group input:focus { border-color: #667eea; outline: none; }
        .options { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; font-size: 14px; }
        .remember-me { display: flex; align-items: center; }
        .remember-me input { margin-right: 8px; }
        .forgot-password { color: #667eea; text-decoration: none; }
        .forgot-password:hover { text-decoration: underline; }
        .signin-btn {
            width: 100%; padding: 12px;
            border: none; border-radius: 8px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff;
            font-weight: 600; font-size: 16px;
            cursor: pointer; transition: all 0.3s;
            margin-bottom: 20px;
        }
        .signin-btn:hover { 
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        .signup-link { text-align: center; font-size: 14px; color: #666; }
        .signup-link a { color: #667eea; text-decoration: none; font-weight: 500; }
        .signup-link a:hover { text-decoration: underline; }
        .error {
            color: #ff3333; text-align: center; margin-bottom: 15px;
            padding: 10px; background-color: #ffe6e6; border-radius: 5px;
            font-size: 14px;
            border-left: 4px solid #ff3333;
        }
        .demo-info {
            background: #e8f4ff;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 15px;
            text-align: center;
            font-size: 13px;
            color: #667eea;
            border-left: 4px solid #667eea;
        }
        .success-info {
            background: #e8ffe8;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 15px;
            text-align: center;
            font-size: 12px;
            color: #00a800;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <h1>Sign In</h1>
            <p>Please sign in to continue</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if (isset($_GET['registered']) && $_GET['registered'] == 'success'): ?>
            <div class="success-info">
                <strong>✅ Registrasi Berhasil!</strong><br>
                Silakan login dengan akun baru Anda
            </div>
        <?php endif; ?>

        <div class="demo-info">
            💡 <strong>Tips:</strong> Gunakan username & password yang sudah Anda daftarkan
        </div>

        <form method="POST" action="">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" placeholder="Masukkan username" required autofocus>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Masukkan password" required>
            </div>

            <div class="options">
                <div class="remember-me">
                    <input type="checkbox" id="remember" name="remember">
                    <label for="remember">Remember me</label>
                </div>
                <a href="#" class="forgot-password">Forgot password?</a>
            </div>

            <button type="submit" class="signin-btn">Sign In</button>
        </form>

        <div class="signup-link">
            Belum punya akun? <a href="register.php">Sign Up</a>
        </div>
    </div>

    <script>
        // Auto focus pada username saat halaman load
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('username').focus();
        });
    </script>
</body>
</html>