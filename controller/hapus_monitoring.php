<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../views/login.php');
    exit;
}

require '../models/koneksi.php';

$userId = (int) $_SESSION['user_id'];

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    header('Location: ../views/monitoring.php');
    exit;
}

$qData = $conn->query("SELECT id, foto_bukti FROM monitoring WHERE id = {$id} AND user_id = {$userId} LIMIT 1");
if ($qData->num_rows === 0) {
    $_SESSION['flash_error'] = 'Data tidak ditemukan atau bukan milik Anda.';
    header('Location: ../views/monitoring.php');
    exit;
}
$row = $qData->fetch_assoc();

// Hapus file foto dari server
if (!empty($row['foto_bukti'])) {
    $fotoPath = BASE_PATH . '/uploads/' . $row['foto_bukti'];
    if (file_exists($fotoPath)) {
        @unlink($fotoPath);
    }
}

// Hapus record dari database
$conn->query("DELETE FROM monitoring WHERE id = {$id} AND user_id = {$userId}");

$_SESSION['flash_success'] = 'Data monitoring berhasil dihapus.';
header('Location: ../views/monitoring.php');
exit;
