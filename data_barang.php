
<?php
session_start();

if (!isset($_SESSION['iduser'])) {
    header('Location: login.php');
    exit;
}

require 'config/database.php';

$halamanAktif = 'barang';

$sql = "SELECT
            idbarang,
            jenis,
            nama_barang AS nama,
            status,
            harga,
            nama_satuan
        FROM v_data_barang
        ORDER BY idbarang ASC";

$daftarBarang = $pdo->query($sql)->fetchAll();

$pesan = $_SESSION['pesan_barang'] ?? '';
unset($_SESSION['pesan_barang']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Data Barang | ATK STORE</title>

    <link rel="stylesheet" href="assets/style.css?v=100">
</head>
<body>

<?php require 'includes/sidebar.php'; ?>

<main class="main-content">

    <header class="page-header">
        <div>
            <h1>Data Barang</h1>
            <p>Kelola daftar barang ATK STORE.</p>
        </div>

        <a href="tambah_barang.php" class="btn btn-primary">
            <span class="plus">+</span> Tambah Barang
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
                        <th>ID Barang</th>
                        <th>Jenis</th>
                        <th>Nama Barang</th>
                        <th>Satuan</th>
                        <th>Status</th>
                        <th>Harga</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (count($daftarBarang) > 0): ?>

                    <?php foreach ($daftarBarang as $i => $barang): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>

                            <td>
                                <?= (int) $barang['idbarang'] ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $barang['jenis'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $barang['nama'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $barang['nama_satuan'] ?? '-',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </td>

                            <td>
                                <?php if ((int) $barang['status'] === 1): ?>
                                    <span class="badge badge-active">
                                        Aktif
                                    </span>
                                <?php else: ?>
                                    <span class="badge badge-inactive">
                                        Tidak Aktif
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td>
                                Rp <?= number_format(
                                    (float) $barang['harga'],
                                    0,
                                    ',',
                                    '.'
                                ) ?>
                            </td>

                            <td>
                                <div class="action-buttons">

                                    <a
                                        href="edit_barang.php?id=<?= (int) $barang['idbarang'] ?>"
                                        class="btn btn-edit"
                                    >
                                        Edit
                                    </a>

                                    <form
                                        action="hapus_barang.php"
                                        method="POST"
                                        onsubmit="return confirm('Yakin ingin menghapus barang ini?')"
                                    >
                                        <input
                                            type="hidden"
                                            name="idbarang"
                                            value="<?= (int) $barang['idbarang'] ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="btn btn-hapus"
                                        >
                                            Hapus
                                        </button>
                                    </form>

                                </div>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8" class="empty-state">
                            Belum ada data barang.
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
