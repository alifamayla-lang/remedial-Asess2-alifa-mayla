<?php
session_start();

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

require '../models/koneksi.php';

$errors = [];
$old    = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama     = trim($_POST['nama']                  ?? '');
    $email    = trim($_POST['email']                 ?? '');
    $password = trim($_POST['password']              ?? '');
    $konfirm  = trim($_POST['konfirmasi_password']   ?? '');

    $old = compact('nama', 'email');

    if (empty($nama))     $errors[] = 'Nama lengkap wajib diisi.';
    if (empty($email))    $errors[] = 'Email wajib diisi.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Format email tidak valid.';
    if (empty($password)) $errors[] = 'Password wajib diisi.';
    elseif (strlen($password) < 6) $errors[] = 'Password minimal 6 karakter.';
    if ($password !== $konfirm) $errors[] = 'Konfirmasi password tidak cocok.';

    if (empty($errors)) {
        $emailSafe = $conn->real_escape_string($email);
        $cek = $conn->query("SELECT id FROM users WHERE email = '{$emailSafe}' LIMIT 1");
        if ($cek->num_rows > 0) {
            $errors[] = 'Email sudah terdaftar. Gunakan email lain atau login.';
        }
    }

    if (empty($errors)) {
        $namaSafe  = $conn->real_escape_string($nama);
        $emailSafe = $conn->real_escape_string($email);
        $hash      = password_hash($password, PASSWORD_BCRYPT);

        $sql = "INSERT INTO users (nama, email, password) VALUES ('{$namaSafe}', '{$emailSafe}', '{$hash}')";
        if ($conn->query($sql)) {
            $_SESSION['flash_success'] = 'Registrasi berhasil! Silakan login.';
            header('Location: login.php');
            exit;
        } else {
            $errors[] = 'Gagal menyimpan data: ' . $conn->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi — SmartWaste Monitor</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-logo">
            <span class="logo-icon">🗑️</span>
            <h1>SmartWaste Monitor</h1>
            <p>Daftar Akun Operator Baru</p>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $e): ?>
                    <div>⚠ <?= htmlspecialchars($e) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="register.php" novalidate>
            <div class="form-group">
                <label for="nama">Nama Lengkap <span style="color:var(--danger)">*</span></label>
                <input type="text" id="nama" name="nama" class="form-control"
                       placeholder="Nama lengkap Anda"
                       value="<?= htmlspecialchars($old['nama'] ?? '') ?>" required>
            </div>

            <div class="form-group">
                <label for="email">Email <span style="color:var(--danger)">*</span></label>
                <input type="email" id="email" name="email" class="form-control"
                       placeholder="email@contoh.com"
                       value="<?= htmlspecialchars($old['email'] ?? '') ?>" required>
            </div>

            <div class="form-group">
                <label for="password">Password <span style="color:var(--danger)">*</span></label>
                <input type="password" id="password" name="password" class="form-control"
                       placeholder="Minimal 6 karakter" required>
                <div class="form-hint">Minimal 6 karakter</div>
            </div>

            <div class="form-group">
                <label for="konfirmasi_password">Konfirmasi Password <span style="color:var(--danger)">*</span></label>
                <input type="password" id="konfirmasi_password" name="konfirmasi_password"
                       class="form-control" placeholder="Ulangi password" required>
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%; justify-content:center;">
                Daftar Sekarang
            </button>
        </form>

        <div class="auth-footer">
            Sudah punya akun? <a href="login.php">Login di sini</a>
        </div>
    </div>
</div>
</body>
</html>
