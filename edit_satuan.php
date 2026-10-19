
<?php
session_start();
if (!isset($_SESSION['iduser'])) {
    header('Location: login.php'); exit;
}
require 'config/database.php';

$halamanAktif = 'satuan';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) { header('Location: data_satuan.php'); exit; }

$stmt = $pdo->prepare("SELECT * FROM satuan WHERE idsatuan = ?");
$stmt->execute([$id]);
$satuan = $stmt->fetch();

if (!$satuan) {
    $_SESSION['pesan_satuan'] = 'Satuan tidak ditemukan.';
    header('Location: data_satuan.php'); exit;
}

$error = '';
$nama = $satuan['nama_satuan'];
$status = (int)$satuan['status'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama_satuan'] ?? '');
    $statusInput = filter_input(INPUT_POST, 'status', FILTER_VALIDATE_INT);

    if ($nama === '' || mb_strlen($nama) > 45 ||
        !in_array($statusInput, [0, 1], true)) {
        $error = 'Periksa kembali nama dan status satuan.';
    } else {
        $update = $pdo->prepare(
            "UPDATE satuan SET nama_satuan = ?, status = ? WHERE idsatuan = ?"
        );
        $update->execute([$nama, $statusInput, $id]);

        $_SESSION['pesan_satuan'] = 'Satuan berhasil diperbarui.';
        header('Location: data_satuan.php'); exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Edit Satuan | ATK STORE</title>
<link rel="stylesheet" href="assets/style.css?v=101">
</head>
<body>
<?php require 'includes/sidebar.php'; ?>
<main class="main-content">
<header class="page-header"><div><h1>Edit Satuan</h1><p>Perbarui informasi satuan.</p></div></header>
<section class="card">
<?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<form method="POST">
    <div class="form-group">
        <label for="nama_satuan">Nama Satuan</label>
        <input class="form-control" id="nama_satuan" name="nama_satuan"
               maxlength="45" value="<?= htmlspecialchars($nama) ?>" required>
    </div>
    <div class="form-group">
        <label for="status">Status</label>
        <select class="form-control" id="status" name="status">
            <option value="1" <?= $status === 1 ? 'selected' : '' ?>>Aktif</option>
            <option value="0" <?= $status === 0 ? 'selected' : '' ?>>Tidak Aktif</option>
        </select>
    </div>
    <div class="form-actions">
        <button class="btn btn-primary" type="submit">Simpan Perubahan</button>
        <a class="btn btn-secondary" href="data_satuan.php">Batal</a>
    </div>
</form>
</section>
</main>
</body>
</html>
