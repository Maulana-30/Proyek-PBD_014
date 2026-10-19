
<?php
session_start();

if (!isset($_SESSION['iduser'])) {
    header('Location: login.php');
    exit;
}

require 'config/database.php';

$halamanAktif = 'vendor';

$sql = "SELECT
            idvendor,
            nama_vendor,
            badan_hukum,
            status
        FROM v_data_vendor
        ORDER BY idvendor ASC";

$daftarVendor = $pdo->query($sql)->fetchAll();

$pesan = $_SESSION['pesan_vendor'] ?? '';
unset($_SESSION['pesan_vendor']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Vendor | ATK STORE</title>
    <link rel="stylesheet" href="assets/style.css?v=100">
</head>
<body>

<?php require 'includes/sidebar.php'; ?>

<main class="main-content">
    <header class="page-header">
        <div>
            <h1>Data Vendor</h1>
            <p>Kelola data pemasok barang ATK STORE.</p>
        </div>

        <a href="tambah_vendor.php" class="btn btn-primary">
            <span class="plus">+</span> Tambah Vendor
        </a>
    </header>

    <?php if ($pesan !== ''): ?>
        <div class="alert alert-success">
            <?= htmlspecialchars(
                $pesan,
                ENT_QUOTES,
                'UTF-8'
            ) ?>
        </div>
    <?php endif; ?>

    <section class="card">
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>ID Vendor</th>
                        <th>Nama Vendor</th>
                        <th>Badan Hukum</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                <?php if (count($daftarVendor) > 0): ?>
                    <?php foreach ($daftarVendor as $i => $vendor): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>

                            <td>
                                <?= (int) $vendor['idvendor'] ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $vendor['nama_vendor'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $vendor['badan_hukum'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </td>

                            <td>
                                <?php if ((int) $vendor['status'] === 1): ?>
                                    <span class="badge badge-active">Aktif</span>
                                <?php else: ?>
                                    <span class="badge badge-inactive">Tidak Aktif</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <div class="action-buttons">
                                    <a
                                        href="edit_vendor.php?id=<?= (int) $vendor['idvendor'] ?>"
                                        class="btn btn-edit">
                                        Edit
                                    </a>

                                    <form
                                        action="hapus_vendor.php"
                                        method="POST"
                                        onsubmit="return confirm('Yakin ingin menghapus vendor ini?')">

                                        <input
                                            type="hidden"
                                            name="idvendor"
                                            value="<?= (int) $vendor['idvendor'] ?>">

                                        <button type="submit" class="btn btn-hapus">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="empty-state">
                            Belum ada data vendor.
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>

</body>
</html>
