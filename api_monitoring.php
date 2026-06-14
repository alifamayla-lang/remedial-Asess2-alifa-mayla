<?php
// RESTful API — SmartWaste Monitor
// Endpoint: /smartwaste_monitoring/api_monitoring.php

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require 'models/koneksi.php';

// Routing sederhana berdasarkan PATH_INFO atau query string
// Contoh: api_monitoring.php         → list semua
//         api_monitoring.php?id=5    → detail/update/delete id=5
$method = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id']) ? (int) $_GET['id'] : null;

// ─── Helper response ──────────────────────────────────────────────────────
function jsonResponse(array $data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

// ─── GET /api_monitoring.php  → list semua ──────────────────────────────
if ($method === 'GET' && $id === null) {
    $result = $conn->query("SELECT * FROM monitoring ORDER BY waktu_monitoring DESC");
    $rows   = [];
    while ($row = $result->fetch_assoc()) $rows[] = $row;
    jsonResponse(['status' => 'success', 'data' => $rows]);
}

// ─── GET /api_monitoring.php?id=N  → detail ─────────────────────────────
if ($method === 'GET' && $id !== null) {
    $q = $conn->query("SELECT * FROM monitoring WHERE id = {$id} LIMIT 1");
    if ($q->num_rows === 0) jsonResponse(['status' => 'error', 'message' => 'Data tidak ditemukan.'], 404);
    jsonResponse(['status' => 'success', 'data' => $q->fetch_assoc()]);
}

// ─── POST /api_monitoring.php  → tambah ─────────────────────────────────
if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

    $lokasi    = trim($input['lokasi_tempat_sampah'] ?? '');
    $waktu     = trim($input['waktu_monitoring']     ?? '');
    $volume    = isset($input['volume_sampah']) ? (int)$input['volume_sampah'] : null;
    $deskripsi = trim($input['deskripsi']             ?? '');
    $userId    = isset($input['user_id']) ? (int)$input['user_id'] : 1;
    $foto      = trim($input['foto_bukti']            ?? '');

    if (empty($lokasi) || empty($waktu) || $volume === null || empty($deskripsi)) {
        jsonResponse(['status' => 'error', 'message' => 'Field lokasi_tempat_sampah, waktu_monitoring, volume_sampah, deskripsi wajib diisi.'], 422);
    }
    if ($volume < 0 || $volume > 100) {
        jsonResponse(['status' => 'error', 'message' => 'volume_sampah harus antara 0 dan 100.'], 422);
    }

    $status        = tentukanStatus($volume);
    $lokasiSafe    = $conn->real_escape_string($lokasi);
    $waktuSafe     = $conn->real_escape_string($waktu);
    $deskripsiSafe = $conn->real_escape_string($deskripsi);
    $fotoSafe      = $conn->real_escape_string($foto);
    $statusSafe    = $conn->real_escape_string($status);

    $sql = "INSERT INTO monitoring (user_id, lokasi_tempat_sampah, waktu_monitoring, volume_sampah,
                status_kondisi, deskripsi, foto_bukti)
            VALUES ({$userId}, '{$lokasiSafe}', '{$waktuSafe}', {$volume},
                '{$statusSafe}', '{$deskripsiSafe}', '{$fotoSafe}')";

    if ($conn->query($sql)) {
        $newId = $conn->insert_id;
        $q = $conn->query("SELECT * FROM monitoring WHERE id = {$newId}");
        jsonResponse(['status' => 'success', 'message' => 'Data berhasil ditambahkan.', 'data' => $q->fetch_assoc()], 201);
    }
    jsonResponse(['status' => 'error', 'message' => 'Gagal menyimpan data: ' . $conn->error], 500);
}

// ─── PUT/PATCH /api_monitoring.php?id=N  → update ───────────────────────
if (($method === 'PUT' || $method === 'PATCH') && $id !== null) {
    $qCheck = $conn->query("SELECT id FROM monitoring WHERE id = {$id} LIMIT 1");
    if ($qCheck->num_rows === 0) jsonResponse(['status' => 'error', 'message' => 'Data tidak ditemukan.'], 404);

    $input = json_decode(file_get_contents('php://input'), true) ?? [];

    $sets = [];
    if (isset($input['lokasi_tempat_sampah']))
        $sets[] = "lokasi_tempat_sampah = '" . $conn->real_escape_string(trim($input['lokasi_tempat_sampah'])) . "'";
    if (isset($input['waktu_monitoring']))
        $sets[] = "waktu_monitoring = '" . $conn->real_escape_string(trim($input['waktu_monitoring'])) . "'";
    if (isset($input['volume_sampah'])) {
        $vol    = (int) $input['volume_sampah'];
        $status = tentukanStatus($vol);
        $sets[] = "volume_sampah = {$vol}";
        $sets[] = "status_kondisi = '" . $conn->real_escape_string($status) . "'";
    }
    if (isset($input['deskripsi']))
        $sets[] = "deskripsi = '" . $conn->real_escape_string(trim($input['deskripsi'])) . "'";
    if (isset($input['foto_bukti']))
        $sets[] = "foto_bukti = '" . $conn->real_escape_string(trim($input['foto_bukti'])) . "'";

    if (empty($sets)) jsonResponse(['status' => 'error', 'message' => 'Tidak ada field yang diperbarui.'], 422);

    $sql = "UPDATE monitoring SET " . implode(', ', $sets) . " WHERE id = {$id}";
    if ($conn->query($sql)) {
        $q = $conn->query("SELECT * FROM monitoring WHERE id = {$id}");
        jsonResponse(['status' => 'success', 'message' => 'Data berhasil diperbarui.', 'data' => $q->fetch_assoc()]);
    }
    jsonResponse(['status' => 'error', 'message' => 'Gagal memperbarui data: ' . $conn->error], 500);
}

// ─── DELETE /api_monitoring.php?id=N  → hapus ───────────────────────────
if ($method === 'DELETE' && $id !== null) {
    $qCheck = $conn->query("SELECT id, foto_bukti FROM monitoring WHERE id = {$id} LIMIT 1");
    if ($qCheck->num_rows === 0) jsonResponse(['status' => 'error', 'message' => 'Data tidak ditemukan.'], 404);

    $row = $qCheck->fetch_assoc();
    if (!empty($row['foto_bukti'])) {
        $fotoPath = __DIR__ . '/uploads/' . $row['foto_bukti'];
        if (file_exists($fotoPath)) @unlink($fotoPath);
    }

    if ($conn->query("DELETE FROM monitoring WHERE id = {$id}")) {
        jsonResponse(['status' => 'success', 'message' => 'Data berhasil dihapus.']);
    }
    jsonResponse(['status' => 'error', 'message' => 'Gagal menghapus data.'], 500);
}

jsonResponse(['status' => 'error', 'message' => 'Method atau endpoint tidak valid.'], 405);
