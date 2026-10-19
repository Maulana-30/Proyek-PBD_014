
<?php
session_start();
if (!isset($_SESSION['iduser'])) {
    header('Location: login.php');
    exit;
}
require 'config/database.php';

$halamanAktif = 'barang';
$error = '';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    header('Location: data_barang.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM barang WHERE idbarang = ?");
$stmt->execute([$id]);
$barang = $stmt->fetch();

if (!$barang) {
    $_SESSION['pesan_barang'] = 'Barang tidak ditemukan.';
    header('Location: data_barang.php');
    exit;
}

$satuanList = $pdo->query(
    "SELECT idsatuan, nama_satuan FROM satuan ORDER BY nama_satuan"
)->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jenis = trim($_POST['jenis'] ?? '');
    $nama = trim($_POST['nama'] ?? '');
    $idsatuan = filter_input(INPUT_POST, 'idsatuan', FILTER_VALIDATE_INT);
    $harga = filter_input(INPUT_POST, 'harga', FILTER_VALIDATE_FLOAT);
    $status = filter_input(INPUT_POST, 'status', FILTER_VALIDATE_INT);

    if (
        !in_array($jenis, ['A', 'B'], true) ||
        $nama === '' || !$idsatuan ||
        $harga === false || $harga === null || $harga < 0 ||
        !in_array($status, [0, 1], true)
    ) {
        $error = 'Periksa kembali semua isian.';
    } else {
        $cek = $pdo->prepare("SELECT COUNT(*) FROM satuan WHERE idsatuan = ?");
        $cek->execute([$idsatuan]);

        if ((int)$cek->fetchColumn() === 0) {
            $error = 'Satuan tidak ditemukan.';
        } else {
            $update = $pdo->prepare(
                "UPDATE barang
                 SET jenis = ?, nama = ?, idsatuan = ?, harga = ?, status = ?
                 WHERE idbarang = ?"
            );
            $update->execute([$jenis, $nama, $idsatuan, $harga, $status, $id]);

            $_SESSION['pesan_barang'] = 'Barang berhasil diperbarui.';
            header('Location: data_barang.php');
            exit;
        }
    }
}

$nilai = $_POST ?: $barang;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Edit Barang | ATK STORE</title>
<link rel="stylesheet" href="assets/style.css?v=101">
</head>
<body>
<?php require 'includes/sidebar.php'; ?>
<main class="main-content">
<header class="page-header"><div><h1>Edit Barang</h1><p>Perbarui informasi barang.</p></div></header>
<section class="card">
<?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<form method="POST">
    <div class="form-group">
        <label for="jenis">Jenis Barang</label>
        <select class="form-control" id="jenis" name="jenis" required>
            <?php foreach (['A', 'B'] as $jenis): ?>
            <option value="<?= $jenis ?>" <?= ($nilai['jenis'] ?? '') === $jenis ? 'selected' : '' ?>><?= $jenis ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-group">
        <label for="nama">Nama Barang</label>
        <input class="form-control" id="nama" name="nama" maxlength="100"
               value="<?= htmlspecialchars($nilai['nama'] ?? '') ?>" required>
    </div>
    <div class="form-group">
        <label for="idsatuan">Satuan</label>
        <select class="form-control" id="idsatuan" name="idsatuan" required>
            <?php foreach ($satuanList as $s): ?>
            <option value="<?= (int)$s['idsatuan'] ?>"
                <?= (string)($nilai['idsatuan'] ?? '') === (string)$s['idsatuan'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($s['nama_satuan']) ?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-group">
        <label for="harga">Harga (Rp)</label>
        <input class="form-control" type="number" id="harga" name="harga" min="0" step="0.01"
               value="<?= htmlspecialchars((string)($nilai['harga'] ?? '')) ?>" required>
    </div>
    <div class="form-group">
        <label for="status">Status</label>
        <select class="form-control" id="status" name="status">
            <option value="1" <?= (int)($nilai['status'] ?? 1) === 1 ? 'selected' : '' ?>>Aktif</option>
            <option value="0" <?= (int)($nilai['status'] ?? 1) === 0 ? 'selected' : '' ?>>Tidak Aktif</option>
        </select>
    </div>
    <div class="form-actions">
        <button class="btn btn-primary" type="submit">Simpan Perubahan</button>
        <a class="btn btn-secondary" href="data_barang.php">Batal</a>
    </div>
</form>
</section>
</main>
</body>
</html>
