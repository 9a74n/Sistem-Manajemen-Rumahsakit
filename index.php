<?php
/**
 * @package    RumahSakit
 * Halaman Login - Entry point aplikasi
 */

require_once __DIR__ . '/autoload.php';

use RumahSakit\Models\UserModel;
use RumahSakit\Helpers\{Session, Validator, Formatter, Response};

// Jika sudah login, redirect ke dashboard
if (Session::isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

// Proses form login (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = Formatter::sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validasi input
    $validator = new Validator(['username' => $username, 'password' => $password]);
    $validator->required(['username', 'password']);

    // If-else percabangan (poin d)
    if ($validator->fails()) {
        $error = $validator->firstError();
    } else {
        $userModel = new UserModel();
        $user = $userModel->login($username, $password);

        if ($user !== null) {
            // Set session login
            Session::set('user_id', $user['id']);
            Session::set('user_name', $user['nama_lengkap']);
            Session::set('user_role', $user['role']);
            Session::set('username', $user['username']);
            Response::redirect('dashboard.php');
        } else {
            $error = 'Username atau password salah!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — SIMRS Sehat Bersama</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root {
            --teal-dark: #0a3d3d;
            --teal-mid: #0d5e5e;
            --teal-light: #1a8a8a;
            --gold: #c9a84c;
            --gold-light: #e8c96b;
            --cream: #f7f3ed;
            --white: #ffffff;
            --text-dark: #1a2525;
            --text-mid: #3d5050;
            --error: #c0392b;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'DM Sans', sans-serif;
            background-color: var(--teal-dark);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }
        .bg-pattern {
            position: absolute; inset: 0;
            background-image:
                radial-gradient(circle at 20% 20%, rgba(201,168,76,0.12) 0%, transparent 50%),
                radial-gradient(circle at 80% 80%, rgba(26,138,138,0.2) 0%, transparent 50%);
        }
        .bg-cross {
            position: absolute; inset: 0; opacity: 0.04;
            background-image: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M25 10h10v15h15v10H35v15H25V35H10V25h15z' fill='%23fff'/%3E%3C/svg%3E");
            background-size: 80px 80px;
        }
        .login-container {
            position: relative; z-index: 10;
            width: 100%; max-width: 440px;
            padding: 20px;
        }
        .card {
            background: var(--cream);
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 32px 80px rgba(0,0,0,0.5), 0 0 0 1px rgba(201,168,76,0.15);
            animation: slideUp 0.6s ease;
        }
        @keyframes slideUp {
            from { opacity:0; transform:translateY(30px); }
            to   { opacity:1; transform:translateY(0); }
        }
        .card-header {
            background: linear-gradient(135deg, var(--teal-dark) 0%, var(--teal-mid) 100%);
            padding: 40px 40px 36px;
            text-align: center;
            position: relative;
        }
        .logo-ring {
            width: 72px; height: 72px;
            border-radius: 50%;
            background: rgba(201,168,76,0.15);
            border: 2px solid var(--gold);
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 18px;
        }
        .logo-ring i { font-size: 30px; color: var(--gold); }
        .card-header h1 {
            font-family: 'Playfair Display', serif;
            font-size: 24px; font-weight: 900;
            color: var(--white);
            letter-spacing: -0.5px;
        }
        .card-header p {
            font-size: 13px; color: rgba(255,255,255,0.6);
            margin-top: 6px; letter-spacing: 1.5px;
            text-transform: uppercase;
        }
        .gold-bar {
            height: 3px;
            background: linear-gradient(90deg, transparent, var(--gold), transparent);
        }
        .card-body { padding: 36px 40px 40px; }
        .error-msg {
            background: #fdf0ef; border-left: 4px solid var(--error);
            border-radius: 8px; padding: 12px 16px;
            color: var(--error); font-size: 14px;
            margin-bottom: 24px;
            display: flex; align-items: center; gap: 8px;
        }
        .form-group { margin-bottom: 20px; }
        .form-group label {
            display: block; font-size: 12px;
            font-weight: 600; color: var(--text-mid);
            text-transform: uppercase; letter-spacing: 1px;
            margin-bottom: 8px;
        }
        .input-wrap { position: relative; }
        .input-wrap i.icon-left {
            position: absolute; left: 14px; top: 50%;
            transform: translateY(-50%);
            color: var(--teal-light); font-size: 15px;
        }
        .input-wrap input {
            width: 100%; padding: 13px 14px 13px 42px;
            border: 1.5px solid #d5cec5;
            border-radius: 10px; font-size: 15px;
            font-family: 'DM Sans', sans-serif;
            background: white; color: var(--text-dark);
            transition: all 0.2s;
        }
        .input-wrap input:focus {
            outline: none; border-color: var(--teal-light);
            box-shadow: 0 0 0 3px rgba(26,138,138,0.12);
        }
        .toggle-pwd {
            position: absolute; right: 14px; top: 50%;
            transform: translateY(-50%);
            background: none; border: none; cursor: pointer;
            color: #9aa; font-size: 15px;
        }
        .btn-login {
            width: 100%; padding: 14px;
            background: linear-gradient(135deg, var(--teal-mid), var(--teal-dark));
            color: white; border: none; border-radius: 10px;
            font-size: 15px; font-weight: 600;
            font-family: 'DM Sans', sans-serif;
            cursor: pointer; letter-spacing: 0.5px;
            transition: all 0.2s;
            margin-top: 8px;
            position: relative; overflow: hidden;
        }
        .btn-login:hover { transform: translateY(-1px); box-shadow: 0 8px 24px rgba(13,94,94,0.4); }
        .btn-login:active { transform: translateY(0); }
        .hint {
            margin-top: 20px; padding: 14px 16px;
            background: rgba(26,138,138,0.06);
            border: 1px solid rgba(26,138,138,0.15);
            border-radius: 10px; font-size: 13px;
            color: var(--text-mid);
        }
        .hint strong { color: var(--teal-mid); }
        .hint code {
            background: rgba(13,94,94,0.1);
            padding: 1px 5px; border-radius: 4px;
            font-family: monospace; font-size: 12px;
        }
    </style>
</head>
<body>
<div class="bg-pattern"></div>
<div class="bg-cross"></div>

<div class="login-container">
    <div class="card">
        <div class="card-header">
            <div class="logo-ring"><i class="fas fa-hospital-alt"></i></div>
            <h1>SIMRS Sehat Bersama</h1>
            <p>Sistem Manajemen Rumah Sakit</p>
        </div>
        <div class="gold-bar"></div>
        <div class="card-body">
            <?php if ($error): ?>
            <div class="error-msg"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label>Username</label>
                    <div class="input-wrap">
                        <i class="fas fa-user icon-left"></i>
                        <input type="text" name="username" placeholder="Masukkan username"
                               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required autocomplete="off">
                    </div>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <div class="input-wrap">
                        <i class="fas fa-lock icon-left"></i>
                        <input type="password" name="password" id="passwordField" placeholder="Masukkan password" required>
                        <button type="button" class="toggle-pwd" onclick="togglePwd()">
                            <i class="fas fa-eye" id="eyeIcon"></i>
                        </button>
                    </div>
                </div>
                <button type="submit" class="btn-login"><i class="fas fa-sign-in-alt"></i> &nbsp; Masuk ke Sistem</button>
            </form>

            <div class="hint">
                <strong>Demo Login:</strong><br>
                Admin — <code>admin</code> / <code>admin123</code><br>
                Staff &nbsp;— <code>staff1</code> / <code>staff123</code>
            </div>
        </div>
    </div>
</div>

<script>
function togglePwd() {
    const f = document.getElementById('passwordField');
    const i = document.getElementById('eyeIcon');
    if (f.type === 'password') {
        f.type = 'text';
        i.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        f.type = 'password';
        i.classList.replace('fa-eye-slash', 'fa-eye');
    }
}
</script>
</body>
</html>
