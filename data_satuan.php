
<?php
session_start();

if (!isset($_SESSION['iduser'])) {
    header('Location: login.php');
    exit;
}

require 'config/database.php';

$halamanAktif = 'satuan';

$sql = "SELECT
            idsatuan,
            nama_satuan,
            status
        FROM v_data_satuan
        ORDER BY idsatuan ASC";

$daftarSatuan = $pdo->query($sql)->fetchAll();

$pesan = $_SESSION['pesan_satuan'] ?? '';
unset($_SESSION['pesan_satuan']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Satuan | ATK STORE</title>
    <link rel="stylesheet" href="assets/style.css?v=100">
</head>
<body>

<?php require 'includes/sidebar.php'; ?>

<main class="main-content">
    <header class="page-header">
        <div>
            <h1>Data Satuan</h1>
            <p>Kelola satuan barang yang digunakan di toko.</p>
        </div>

        <a href="tambah_satuan.php" class="btn btn-primary">
            <span class="plus">+</span> Tambah Satuan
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
                        <th>ID Satuan</th>
                        <th>Nama Satuan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                <?php if (count($daftarSatuan) > 0): ?>
                    <?php foreach ($daftarSatuan as $i => $satuan): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>

                            <td>
                                <?= (int) $satuan['idsatuan'] ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $satuan['nama_satuan'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </td>

                            <td>
                                <?php if ((int) $satuan['status'] === 1): ?>
                                    <span class="badge badge-active">Aktif</span>
                                <?php else: ?>
                                    <span class="badge badge-inactive">Tidak Aktif</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <div class="action-buttons">
                                    <a
                                        href="edit_satuan.php?id=<?= (int) $satuan['idsatuan'] ?>"
                                        class="btn btn-edit">
                                        Edit
                                    </a>

                                    <form
                                        action="hapus_satuan.php"
                                        method="POST"
                                        onsubmit="return confirm('Yakin ingin menghapus satuan ini?')">

                                        <input
                                            type="hidden"
                                            name="idsatuan"
                                            value="<?= (int) $satuan['idsatuan'] ?>">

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
                        <td colspan="5" class="empty-state">
                            Belum ada data satuan.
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
