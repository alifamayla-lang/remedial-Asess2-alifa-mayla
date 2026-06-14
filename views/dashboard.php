<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require '../models/koneksi.php';

$userId = (int) $_SESSION['user_id'];
$nama   = htmlspecialchars($_SESSION['user_nama'] ?? 'Operator');

// Statistik
$qTotal    = $conn->query("SELECT COUNT(*) AS total FROM monitoring WHERE user_id = {$userId}");
$total     = $qTotal->fetch_assoc()['total'];

$qKosong   = $conn->query("SELECT COUNT(*) AS n FROM monitoring WHERE user_id = {$userId} AND status_kondisi = 'Kosong'");
$nKosong   = $qKosong->fetch_assoc()['n'];

$qPenuh    = $conn->query("SELECT COUNT(*) AS n FROM monitoring WHERE user_id = {$userId} AND status_kondisi = 'Penuh'");
$nPenuh    = $qPenuh->fetch_assoc()['n'];

$qOverflow = $conn->query("SELECT COUNT(*) AS n FROM monitoring WHERE user_id = {$userId} AND status_kondisi = 'Overflow'");
$nOverflow = $qOverflow->fetch_assoc()['n'];

// Data terbaru
$qRecent = $conn->query(
    "SELECT * FROM monitoring WHERE user_id = {$userId} ORDER BY created_at DESC LIMIT 5"
);

$flashSuccess = $_SESSION['flash_success'] ?? '';
$flashError   = $_SESSION['flash_error']   ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — SmartWaste Monitor</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<?php require 'navbar.php'; ?>

<div class="main-content">

    <?php if ($flashSuccess): ?>
        <div class="alert alert-success">✅ <?= htmlspecialchars($flashSuccess) ?></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert alert-error">⚠ <?= htmlspecialchars($flashError) ?></div>
    <?php endif; ?>

    <h1 class="page-title">📊 Dashboard — Selamat datang, <?= $nama ?>!</h1>

    <!-- Statistik Ringkasan -->
    <div class="stats-grid">
        <div class="stat-card total">
            <span class="stat-icon">📋</span>
            <div class="stat-info">
                <div class="stat-value"><?= $total ?></div>
                <div class="stat-label">Total Monitoring</div>
            </div>
        </div>
        <div class="stat-card lancar">
            <span class="stat-icon">💚</span>
            <div class="stat-info">
                <div class="stat-value"><?= $nKosong ?></div>
                <div class="stat-label">Status Kosong</div>
            </div>
        </div>
        <div class="stat-card padat">
            <span class="stat-icon">💛</span>
            <div class="stat-info">
                <div class="stat-value"><?= $nPenuh ?></div>
                <div class="stat-label">Status Penuh</div>
            </div>
        </div>
        <div class="stat-card macet">
            <span class="stat-icon">🔴</span>
            <div class="stat-info">
                <div class="stat-value"><?= $nOverflow ?></div>
                <div class="stat-label">Status Overflow</div>
            </div>
        </div>
    </div>

    <!-- Data Monitoring Terbaru -->
    <div class="card">
        <div class="card-title">🕐 Data Monitoring Terbaru</div>

        <?php if ($qRecent->num_rows === 0): ?>
            <div class="empty-state">
                <span class="empty-icon">🗑️</span>
                <p>Belum ada data monitoring. Mulai catat sekarang!</p>
                <a href="tambah_monitoring.php" class="btn btn-primary">➕ Tambah Data Pertama</a>
            </div>
        <?php else: ?>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Lokasi Tempat Sampah</th>
                            <th>Waktu Monitoring</th>
                            <th>Volume (%)</th>
                            <th>Status</th>
                            <th>Deskripsi</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $qRecent->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($row['lokasi_tempat_sampah']) ?></strong></td>
                            <td><?= date('d/m/Y H:i', strtotime($row['waktu_monitoring'])) ?></td>
                            <td style="text-align:center;"><?= (int)$row['volume_sampah'] ?>%</td>
                            <td><?= badgeStatus($row['status_kondisi']) ?></td>
                            <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                                <?= htmlspecialchars($row['deskripsi']) ?>
                            </td>
                            <td>
                                <a href="edit_monitoring.php?id=<?= $row['id'] ?>" class="btn btn-warning btn-sm">✏ Edit</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <div style="margin-top:14px;">
                <a href="monitoring.php" class="btn btn-secondary">📋 Lihat Semua Data →</a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Quick Actions -->
    <div class="card">
        <div class="card-title">⚡ Aksi Cepat</div>
        <div style="display:flex;gap:12px;flex-wrap:wrap;">
            <a href="tambah_monitoring.php" class="btn btn-primary">➕ Tambah Data Monitoring</a>
            <a href="monitoring.php" class="btn btn-secondary">📋 Lihat Semua Monitoring</a>
            <a href="monitoring_react.php" class="btn btn-secondary">⚛ Tampilan React</a>
        </div>
    </div>

</div>

<?php require 'footer.php'; ?>
</body>
</html>
