<?php
// koneksi.php — Koneksi database MySQL SmartWaste Monitoring

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'smartwaste_monitoring');

// Base URL project (sesuaikan jika nama folder berbeda)
define('BASE_URL', '/smartwaste_monitoring');
define('BASE_PATH', dirname(__DIR__));

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die("<div style='font-family:sans-serif;color:red;padding:20px;'>
        <strong>Koneksi Database Gagal:</strong> " . $conn->connect_error . "
        <br><small>Pastikan MySQL aktif dan database <b>smartwaste_monitoring</b> sudah dibuat.</small>
    </div>");
}

$conn->set_charset('utf8mb4');

// Helper: sanitasi input
function sanitize($conn, $data) {
    return $conn->real_escape_string(htmlspecialchars(trim($data)));
}

// Helper: tentukan status kondisi sampah berdasarkan volume (%)
function tentukanStatus(int $volume): string {
    if ($volume <= 40) {
        return 'Kosong';
    } elseif ($volume <= 80) {
        return 'Penuh';
    } else {
        return 'Overflow';
    }
}

// Helper: badge HTML status kondisi sampah
function badgeStatus(string $status): string {
    $map = [
        'Kosong'   => 'badge-kosong',
        'Penuh'    => 'badge-penuh',
        'Overflow' => 'badge-overflow',
    ];
    $cls = $map[$status] ?? 'badge-kosong';
    return "<span class=\"badge {$cls}\">{$status}</span>";
}
