<?php
session_start();

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

require '../models/koneksi.php';

$error    = '';
$oldEmail = '';

// Pesan flash + pesan session invalid
$flash = $_SESSION["flash_success"] ?? "";
$errInvalid = isset($_GET["err"]) && $_GET["err"] === "session_invalid" ? "Sesi Anda sudah tidak valid, silakan login ulang." : "";
unset($_SESSION['flash_success']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']    ?? '');
    $password = trim($_POST['password'] ?? '');
    $oldEmail = $email;

    if (empty($email) || empty($password)) {
        $error = 'Email dan password wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } else {
        $emailSafe = $conn->real_escape_string($email);
        $result = $conn->query("SELECT id, nama, email, password FROM users WHERE email = '{$emailSafe}' LIMIT 1");

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id']    = $user['id'];
                $_SESSION['user_nama']  = $user['nama'];
                $_SESSION['user_email'] = $user['email'];
                header('Location: dashboard.php');
                exit;
            } else {
                $error = 'Password salah. Silakan coba lagi.';
            }
        } else {
            $error = 'Email tidak ditemukan. Silakan registrasi terlebih dahulu.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — SmartWaste Monitor</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-logo">
            <span class="logo-icon">🗑️</span>
            <h1>SmartWaste Monitor</h1>
            <p>Sistem Monitoring Sampah Kota</p>
        </div>

        <?php if ($flash): ?>
            <div class="alert alert-success">✅ <?= htmlspecialchars($flash) ?></div>
        <?php endif; ?>
        <?php if ($errInvalid): ?>
            <div class="alert alert-warning">⚠ <?= htmlspecialchars($errInvalid) ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error">⚠ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php" novalidate>
            <div class="form-group">
                <label for="email">Email <span style="color:var(--danger)">*</span></label>
                <input type="email" id="email" name="email" class="form-control"
                       placeholder="email@contoh.com"
                       value="<?= htmlspecialchars($oldEmail) ?>" required>
            </div>

            <div class="form-group">
                <label for="password">Password <span style="color:var(--danger)">*</span></label>
                <input type="password" id="password" name="password" class="form-control"
                       placeholder="••••••••" required>
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%; justify-content:center;">
                Masuk
            </button>
        </form>

        <div class="auth-footer">
            Belum punya akun? <a href="register.php">Daftar di sini</a>
        </div>
    </div>
</div>
</body>
</html>
