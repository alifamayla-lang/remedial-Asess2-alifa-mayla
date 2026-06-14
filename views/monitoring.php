<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require '../models/koneksi.php';

$userId = (int) $_SESSION['user_id'];

// Filter via GET
$filterStatus = $_GET['status'] ?? '';
$filterLokasi = trim($_GET['lokasi'] ?? '');

$where = "WHERE m.user_id = {$userId}";
if ($filterStatus && in_array($filterStatus, ['Kosong', 'Penuh', 'Overflow'])) {
    $statusSafe = $conn->real_escape_string($filterStatus);
    $where .= " AND m.status_kondisi = '{$statusSafe}'";
}
if ($filterLokasi) {
    $lokasiSafe = $conn->real_escape_string($filterLokasi);
    $where .= " AND m.lokasi_tempat_sampah LIKE '%{$lokasiSafe}%'";
}

$sql   = "SELECT m.* FROM monitoring m {$where} ORDER BY m.created_at DESC";
$query = $conn->query($sql);

$flashSuccess = $_SESSION['flash_success'] ?? '';
$flashError   = $_SESSION['flash_error']   ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monitoring — SmartWaste Monitor</title>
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

    <h1 class="page-title">🗑️ Data Monitoring Sampah Kota</h1>

    <!-- Filter -->
    <div class="card" style="padding:18px 24px;">
        <form method="GET" action="monitoring.php">
            <div class="filter-bar">
                <div class="form-group">
                    <label>Filter Lokasi</label>
                    <input type="text" name="lokasi" class="form-control"
                           placeholder="Cari lokasi tempat sampah..."
                           value="<?= htmlspecialchars($filterLokasi) ?>" style="min-width:200px;">
                </div>
                <div class="form-group">
                    <label>Status Kondisi</label>
                    <select name="status" class="form-control">
                        <option value="">— Semua Status —</option>
                        <option value="Kosong"   <?= $filterStatus === 'Kosong'   ? 'selected' : '' ?>>🟢 Kosong</option>
                        <option value="Penuh"    <?= $filterStatus === 'Penuh'    ? 'selected' : '' ?>>🟡 Penuh</option>
                        <option value="Overflow" <?= $filterStatus === 'Overflow' ? 'selected' : '' ?>>🔴 Overflow</option>
                    </select>
                </div>
                <div class="form-group" style="align-self:flex-end;">
                    <button type="submit" class="btn btn-primary">🔍 Filter</button>
                    <a href="monitoring.php" class="btn btn-secondary">↩ Reset</a>
                </div>
                <div class="form-group" style="align-self:flex-end; margin-left:auto;">
                    <a href="tambah_monitoring.php" class="btn btn-success">➕ Tambah Data</a>
                </div>
            </div>
        </form>
    </div>

    <!-- Tabel -->
    <div class="card" style="padding:0;">
        <?php if ($query->num_rows === 0): ?>
            <div class="empty-state">
                <span class="empty-icon">🗑️</span>
                <p>Tidak ada data monitoring<?= $filterStatus || $filterLokasi ? ' dengan filter tersebut' : ' saat ini' ?>.</p>
                <a href="tambah_monitoring.php" class="btn btn-primary">➕ Tambah Data Monitoring</a>
            </div>
        <?php else: ?>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Lokasi Tempat Sampah</th>
                            <th>Waktu Monitoring</th>
                            <th>Volume Sampah</th>
                            <th>Status Kondisi</th>
                            <th>Deskripsi</th>
                            <th>Foto Bukti</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php $no = 1; while ($row = $query->fetch_assoc()): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><strong><?= htmlspecialchars($row['lokasi_tempat_sampah']) ?></strong></td>
                            <td><?= date('d/m/Y H:i', strtotime($row['waktu_monitoring'])) ?></td>
                            <td style="text-align:center;"><strong><?= (int)$row['volume_sampah'] ?>%</strong></td>
                            <td><?= badgeStatus($row['status_kondisi']) ?></td>
                            <td style="max-width:180px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;"
                                title="<?= htmlspecialchars($row['deskripsi']) ?>">
                                <?= htmlspecialchars($row['deskripsi']) ?>
                            </td>
                            <td>
                                <?php
                                $fotoPath = BASE_PATH . '/uploads/' . $row['foto_bukti'];
                                $fotoUrl  = '../uploads/' . htmlspecialchars($row['foto_bukti']);
                                ?>
                                <?php if (!empty($row['foto_bukti']) && file_exists($fotoPath)): ?>
                                    <div class="file-preview">
                                        <a href="<?= $fotoUrl ?>" target="_blank" title="Lihat foto bukti">
                                            <img src="<?= $fotoUrl ?>" alt="Foto Bukti">
                                        </a>
                                    </div>
                                <?php elseif (!empty($row['foto_bukti'])): ?>
                                    <a href="<?= $fotoUrl ?>" target="_blank" class="btn btn-secondary btn-sm">📎 Lihat</a>
                                <?php else: ?>
                                    <span class="no-file">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div style="display:flex; gap:5px; flex-wrap:wrap;">
                                    <a href="edit_monitoring.php?id=<?= $row['id'] ?>"
                                       class="btn btn-warning btn-sm">✏ Edit</a>
                                    <a href="../controllers/hapus_monitoring.php?id=<?= $row['id'] ?>"
                                       class="btn btn-danger btn-sm"
                                       onclick="return confirm('Hapus data monitoring ini beserta fotonya?')">🗑 Hapus</a>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

</div>

<?php require 'footer.php'; ?>
</body>
</html>
