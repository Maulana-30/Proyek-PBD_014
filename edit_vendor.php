
<?php
session_start();
if (!isset($_SESSION['iduser'])) {
    header('Location: login.php'); exit;
}
require 'config/database.php';

$halamanAktif = 'vendor';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) { header('Location: data_vendor.php'); exit; }

$stmt = $pdo->prepare("SELECT * FROM vendor WHERE idvendor = ?");
$stmt->execute([$id]);
$vendor = $stmt->fetch();

if (!$vendor) {
    $_SESSION['pesan_vendor'] = 'Vendor tidak ditemukan.';
    header('Location: data_vendor.php'); exit;
}

$error = '';
$nama = $vendor['nama_vendor'];
$badanHukum = $vendor['badan_hukum'];
$status = (int)$vendor['status'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama_vendor'] ?? '');
    $badanHukum = trim($_POST['badan_hukum'] ?? '');
    $statusInput = filter_input(INPUT_POST, 'status', FILTER_VALIDATE_INT);

    if ($nama === '' || $badanHukum === '' ||
        mb_strlen($nama) > 100 || mb_strlen($badanHukum) > 100 ||
        !in_array($statusInput, [0, 1], true)) {
        $error = 'Periksa kembali seluruh data vendor.';
    } else {
        $update = $pdo->prepare(
            "UPDATE vendor
             SET nama_vendor = ?, badan_hukum = ?, status = ?
             WHERE idvendor = ?"
        );
        $update->execute([$nama, $badanHukum, $statusInput, $id]);

        $_SESSION['pesan_vendor'] = 'Vendor berhasil diperbarui.';
        header('Location: data_vendor.php'); exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Edit Vendor | ATK STORE</title>
<link rel="stylesheet" href="assets/style.css?v=101">
</head>
<body>
<?php require 'includes/sidebar.php'; ?>
<main class="main-content">
<header class="page-header"><div><h1>Edit Vendor</h1><p>Perbarui informasi pemasok.</p></div></header>
<section class="card">
<?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<form method="POST">
    <div class="form-group">
        <label for="nama_vendor">Nama Vendor</label>
        <input class="form-control" id="nama_vendor" name="nama_vendor"
               maxlength="100" value="<?= htmlspecialchars($nama) ?>" required>
    </div>
    <div class="form-group">
        <label for="badan_hukum">Badan Hukum</label>
        <input class="form-control" id="badan_hukum" name="badan_hukum"
               maxlength="100" value="<?= htmlspecialchars($badanHukum) ?>" required>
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
        <a class="btn btn-secondary" href="data_vendor.php">Batal</a>
    </div>
</form>
</section>
</main>
</body>
</html>
