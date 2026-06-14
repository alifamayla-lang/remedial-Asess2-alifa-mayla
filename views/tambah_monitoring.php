<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require '../models/koneksi.php';

// ── Validasi user_id benar-benar ada di DB (fix FK error) ──────────────────
$userId = (int) $_SESSION['user_id'];
$cekUser = $conn->query("SELECT id FROM users WHERE id = {$userId} LIMIT 1");
if (!$cekUser || $cekUser->num_rows === 0) {
    // Session user sudah tidak ada di DB (misal DB di-reset), paksa logout
    session_destroy();
    header('Location: login.php?err=session_invalid');
    exit;
}
// ────────────────────────────────────────────────────────────────────────────

$errors = [];
$old    = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lokasi    = trim($_POST['lokasi_tempat_sampah'] ?? '');
    $waktu     = trim($_POST['waktu_monitoring']     ?? '');
    $volume    = trim($_POST['volume_sampah']         ?? '');
    $deskripsi = trim($_POST['deskripsi']             ?? '');
    $old       = compact('lokasi', 'waktu', 'volume', 'deskripsi');

    if (empty($lokasi))    $errors[] = 'Lokasi tempat sampah wajib diisi.';
    if (empty($waktu))     $errors[] = 'Waktu monitoring wajib diisi.';
    if ($volume === '')    $errors[] = 'Volume sampah wajib diisi.';
    elseif (!is_numeric($volume) || (int)$volume < 0 || (int)$volume > 100)
        $errors[] = 'Volume sampah harus berupa angka antara 0–100%.';
    if (empty($deskripsi)) $errors[] = 'Deskripsi kondisi wajib diisi.';

    $fotoNama = '';
    if (!isset($_FILES['foto_bukti']) || $_FILES['foto_bukti']['error'] === UPLOAD_ERR_NO_FILE) {
        $errors[] = 'Foto bukti wajib diupload.';
    } elseif ($_FILES['foto_bukti']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Gagal mengupload file. Kode error: ' . $_FILES['foto_bukti']['error'];
    } else {
        $file              = $_FILES['foto_bukti'];
        $ekstensiDiizinkan = ['jpg', 'jpeg', 'png'];
        $ekstensi          = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!in_array($ekstensi, $ekstensiDiizinkan)) {
            $errors[] = 'Format file tidak diizinkan. Gunakan JPG, JPEG, atau PNG.';
        } elseif ($file['size'] > 5 * 1024 * 1024) {
            $errors[] = 'Ukuran file maksimal 5 MB.';
        } else {
            $fotoNama = time() . '_' . bin2hex(random_bytes(8)) . '.' . $ekstensi;
        }
    }

    if (empty($errors)) {
        $uploadDir = BASE_PATH . '/uploads/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

        if (!move_uploaded_file($_FILES['foto_bukti']['tmp_name'], $uploadDir . $fotoNama)) {
            $errors[] = 'Gagal memindahkan file ke server. Cek permission folder uploads/.';
        } else {
            $volumeInt     = (int) $volume;
            $status        = tentukanStatus($volumeInt);

            $lokasiSafe    = $conn->real_escape_string($lokasi);
            $waktuSafe     = $conn->real_escape_string($waktu);
            $deskripsiSafe = $conn->real_escape_string($deskripsi);
            $fotoSafe      = $conn->real_escape_string($fotoNama);
            $statusSafe    = $conn->real_escape_string($status);

            $sql = "INSERT INTO monitoring
                        (user_id, lokasi_tempat_sampah, waktu_monitoring, volume_sampah,
                         status_kondisi, deskripsi, foto_bukti)
                    VALUES
                        ({$userId}, '{$lokasiSafe}', '{$waktuSafe}', {$volumeInt},
                         '{$statusSafe}', '{$deskripsiSafe}', '{$fotoSafe}')";

            if ($conn->query($sql)) {
                $_SESSION['flash_success'] = 'Data monitoring berhasil ditambahkan!';
                header('Location: monitoring.php');
                exit;
            } else {
                $errors[] = 'Gagal menyimpan data: ' . $conn->error;
                @unlink($uploadDir . $fotoNama);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Monitoring — SmartWaste Monitor</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<?php require 'navbar.php'; ?>

<div class="main-content">
    <h1 class="page-title">➕ Tambah Data Monitoring Sampah</h1>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $e): ?>
                <div>⚠ <?= htmlspecialchars($e) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <form method="POST" action="tambah_monitoring.php" enctype="multipart/form-data" novalidate>

            <div class="form-row">
                <div class="form-group">
                    <label for="lokasi_tempat_sampah">Lokasi Tempat Sampah <span style="color:var(--danger)">*</span></label>
                    <input type="text" id="lokasi_tempat_sampah" name="lokasi_tempat_sampah" class="form-control"
                           placeholder="cth: Pasar Kota, Taman Kota, Terminal, Sekolah"
                           value="<?= htmlspecialchars($old['lokasi'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label for="waktu_monitoring">Waktu Monitoring <span style="color:var(--danger)">*</span></label>
                    <input type="datetime-local" id="waktu_monitoring" name="waktu_monitoring"
                           class="form-control"
                           value="<?= htmlspecialchars($old['waktu'] ?? date('Y-m-d\TH:i')) ?>" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="volume_sampah">Volume Sampah (%) <span style="color:var(--danger)">*</span></label>
                    <input type="number" id="volume_sampah" name="volume_sampah"
                           class="form-control" placeholder="cth: 75" min="0" max="100"
                           value="<?= htmlspecialchars($old['volume'] ?? '') ?>"
                           oninput="previewStatus(this.value)" required>
                    <div class="form-hint">0–40%: Kosong &bull; 41–80%: Penuh &bull; &gt;80%: Overflow</div>
                    <div id="status-preview" class="status-indicator"></div>
                </div>
                <div class="form-group">
                    <label for="foto_bukti">Foto Bukti Kondisi <span style="color:var(--danger)">*</span></label>
                    <input type="file" id="foto_bukti" name="foto_bukti"
                           class="form-control" accept=".jpg,.jpeg,.png" required>
                    <div class="form-hint">Format: JPG, JPEG, PNG. Maks 5 MB.</div>
                    <div id="img-preview" style="margin-top:8px;"></div>
                </div>
            </div>

            <div class="form-group">
                <label for="deskripsi">Deskripsi Kondisi Lapangan <span style="color:var(--danger)">*</span></label>
                <textarea id="deskripsi" name="deskripsi" class="form-control"
                          rows="4" placeholder="Jelaskan kondisi tempat sampah dan lingkungan sekitarnya..."
                          required><?= htmlspecialchars($old['deskripsi'] ?? '') ?></textarea>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-success">💾 Simpan Data Monitoring</button>
                <a href="monitoring.php" class="btn btn-secondary">✖ Batal</a>
            </div>
        </form>
    </div>
</div>

<?php require 'footer.php'; ?>

<script>
function previewStatus(val) {
    const n  = parseInt(val);
    const el = document.getElementById('status-preview');
    el.className = 'status-indicator';
    if (isNaN(n) || val === '') { el.style.display = 'none'; return; }
    if (n <= 40)      { el.className += ' lancar'; el.textContent = '🟢 Status: Kosong (0–40%)'; }
    else if (n <= 80) { el.className += ' padat';  el.textContent = '🟡 Status: Penuh (41–80%)'; }
    else              { el.className += ' macet';  el.textContent = '🔴 Status: Overflow (>80%)'; }
    el.style.display = 'block';
}

document.getElementById('foto_bukti').addEventListener('change', function () {
    const file    = this.files[0];
    const preview = document.getElementById('img-preview');
    if (!file) { preview.innerHTML = ''; return; }
    const reader  = new FileReader();
    reader.onload = e => {
        preview.innerHTML = `<img src="${e.target.result}" alt="Preview"
            style="max-width:180px; max-height:120px; border-radius:6px;
                   border:2px solid #e2e8f0; margin-top:4px;">`;
    };
    reader.readAsDataURL(file);
});

window.addEventListener('load', () => {
    const v = document.getElementById('volume_sampah').value;
    if (v) previewStatus(v);
});
</script>
</body>
</html>
