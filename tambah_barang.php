
<?php
session_start();
if (!isset($_SESSION['iduser'])) {
    header('Location: login.php');
    exit;
}
require 'config/database.php';

$halamanAktif = 'barang';
$error = '';

$satuanList = $pdo->query(
    "SELECT idsatuan, nama_satuan FROM satuan
     WHERE status = 1 ORDER BY nama_satuan"
)->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jenis = trim($_POST['jenis'] ?? '');
    $nama = trim($_POST['nama'] ?? '');
    $idsatuan = filter_input(INPUT_POST, 'idsatuan', FILTER_VALIDATE_INT);
    $harga = filter_input(INPUT_POST, 'harga', FILTER_VALIDATE_FLOAT);

    if (
        !in_array($jenis, ['A', 'B'], true) ||
        $nama === '' ||
        !$idsatuan ||
        $harga === false ||
        $harga === null ||
        $harga < 0
    ) {
        $error = 'Lengkapi data dengan benar.';
    } else {
        $cek = $pdo->prepare(
            "SELECT COUNT(*) FROM satuan
             WHERE idsatuan = ? AND status = 1"
        );
        $cek->execute([$idsatuan]);

        if ((int) $cek->fetchColumn() === 0) {
            $error = 'Satuan tidak tersedia.';
        } else {
            $stmt = $pdo->prepare(
                "INSERT INTO barang
                 (jenis, nama, idsatuan, status, harga)
                 VALUES (?, ?, ?, 1, ?)"
            );
            $stmt->execute([$jenis, $nama, $idsatuan, $harga]);

            $_SESSION['pesan_barang'] = 'Barang berhasil ditambahkan.';
            header('Location: data_barang.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Tambah Barang | ATK STORE</title>
<link rel="stylesheet" href="assets/style.css?v=101">
</head>
<body>
<?php require 'includes/sidebar.php'; ?>
<main class="main-content">
<header class="page-header">
    <div>
        <h1>Tambah Barang</h1>
        <p>Masukkan data barang baru.</p>
    </div>
</header>
<section class="card">
<?php if ($error): ?>
<div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>
<form method="POST">
    <div class="form-group">
        <label for="jenis">Jenis Barang</label>
        <select class="form-control" id="jenis" name="jenis" required>
            <option value="">Pilih jenis</option>
            <option value="A" <?= ($_POST['jenis'] ?? '') === 'A' ? 'selected' : '' ?>>A</option>
            <option value="B" <?= ($_POST['jenis'] ?? '') === 'B' ? 'selected' : '' ?>>B</option>
        </select>
    </div>
    <div class="form-group">
        <label for="nama">Nama Barang</label>
        <input class="form-control" id="nama" name="nama" maxlength="100"
               value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>" required>
    </div>
    <div class="form-group">
        <label for="idsatuan">Satuan</label>
        <select class="form-control" id="idsatuan" name="idsatuan" required>
            <option value="">Pilih satuan</option>
            <?php foreach ($satuanList as $s): ?>
            <option value="<?= (int)$s['idsatuan'] ?>"
                <?= (string)($_POST['idsatuan'] ?? '') === (string)$s['idsatuan'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($s['nama_satuan']) ?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-group">
        <label for="harga">Harga (Rp)</label>
        <input class="form-control" type="number" id="harga" name="harga"
               min="0" step="0.01"
               value="<?= htmlspecialchars($_POST['harga'] ?? '') ?>" required>
    </div>
    <div class="form-actions">
        <button class="btn btn-primary" type="submit">Tambah</button>
        <a class="btn btn-secondary" href="data_barang.php">Batal</a>
    </div>
</form>
</section>
</main>
</body>
</html>
