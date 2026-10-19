
<?php
session_start();

if (!isset($_SESSION['iduser'])) {
    header('Location: login.php');
    exit;
}

require 'config/database.php';

$halamanAktif = 'penerimaan';
$pesanError = '';
$dataPenerimaan = null;
$detailBarang = [];

$idpenerimaan = isset($_GET['id'])
    ? (int) $_GET['id']
    : 0;

if ($idpenerimaan <= 0) {
    header('Location: data_penerimaan.php');
    exit;
}

try {
    // Mengambil informasi utama penerimaan.
    $stmt = $pdo->prepare("
        SELECT
            p.idpenerimaan,
            p.created_at,
            p.status,
            p.idpengadaan,
            u.username,
            v.nama_vendor
        FROM penerimaan p
        LEFT JOIN `user` u
            ON u.iduser = p.iduser
        LEFT JOIN pengadaan pg
            ON pg.idpengadaan = p.idpengadaan
        LEFT JOIN vendor v
            ON v.idvendor = pg.vendor_idvendor
        WHERE p.idpenerimaan = :idpenerimaan
    ");

    $stmt->execute([
        'idpenerimaan' => $idpenerimaan
    ]);

    $dataPenerimaan = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$dataPenerimaan) {
        throw new Exception('Data penerimaan tidak ditemukan.');
    }

    // Mengambil rincian barang yang diterima.
    $stmtDetail = $pdo->prepare("
        SELECT
            dp.iddetail_penerimaan,
            dp.barang_idbarang,
            dp.jumlah_terima,
            dp.harga_satuan_terima,
            dp.sub_total_terima,
            b.nama AS nama_barang,
            s.nama_satuan
        FROM detail_penerimaan dp
        JOIN barang b
            ON b.idbarang = dp.barang_idbarang
        LEFT JOIN satuan s
            ON s.idsatuan = b.idsatuan
        WHERE dp.idpenerimaan = :idpenerimaan
        ORDER BY dp.iddetail_penerimaan ASC
    ");

    $stmtDetail->execute([
        'idpenerimaan' => $idpenerimaan
    ]);

    $detailBarang = $stmtDetail->fetchAll(PDO::FETCH_ASSOC);

} catch (Throwable $e) {
    $pesanError = $e instanceof PDOException
        ? 'Data penerimaan gagal dimuat. Periksa database.'
        : $e->getMessage();
}

function statusPenerimaanDetail($status)
{
    if ((string) $status === '0') {
        return 'Menunggu';
    }

    if ((string) $status === '1') {
        return 'Selesai';
    }

    return 'Status ' . htmlspecialchars((string) $status);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Detail Penerimaan | ATK STORE</title>

    <link rel="stylesheet" href="assets/style.css?v=115">
</head>
<body>

<?php require 'includes/sidebar.php'; ?>

<main class="main-content">

    <header class="page-header">
        <div>
            <h1>Detail Penerimaan</h1>
            <p>Informasi penerimaan barang dari pengadaan.</p>
        </div>
    </header>

    <?php if ($pesanError !== ''): ?>

        <div class="alert alert-error">
            <?= htmlspecialchars($pesanError) ?>
        </div>

        <a href="data_penerimaan.php" class="btn btn-secondary">
            Kembali ke Data Penerimaan
        </a>

    <?php elseif ($dataPenerimaan): ?>

        <section class="card">
            <div class="card-header">
                <h2>Informasi Penerimaan</h2>
            </div>

            <div class="info-pengadaan">
                <p>
                    <strong>ID Penerimaan:</strong>
                    <?= (int) $dataPenerimaan['idpenerimaan'] ?>
                </p>

                <p>
                    <strong>ID Pengadaan:</strong>
                    <?= (int) $dataPenerimaan['idpengadaan'] ?>
                </p>

                <p>
                    <strong>Vendor:</strong>
                    <?= htmlspecialchars(
                        $dataPenerimaan['nama_vendor'] ?? '-'
                    ) ?>
                </p>

                <p>
                    <strong>Petugas:</strong>
                    <?= htmlspecialchars(
                        $dataPenerimaan['username'] ?? '-'
                    ) ?>
                </p>

                <p>
                    <strong>Tanggal Penerimaan:</strong>
                    <?= htmlspecialchars(
                        $dataPenerimaan['created_at'] ?? '-'
                    ) ?>
                </p>

                <p>
                    <strong>Status:</strong>
                    <?= statusPenerimaanDetail(
                        $dataPenerimaan['status']
                    ) ?>
                </p>
            </div>
        </section>

        <section class="card">
            <div class="card-header">
                <h2>Rincian Barang Diterima</h2>
            </div>

            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Nama Barang</th>
                            <th>Satuan</th>
                            <th>Jumlah Diterima</th>
                            <th>Harga Satuan</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if (!empty($detailBarang)): ?>

                            <?php
                            $totalPenerimaan = 0;
                            ?>

                            <?php foreach ($detailBarang as $i => $barang): ?>

                                <?php
                                $subtotal = (int) $barang['sub_total_terima'];
                                $totalPenerimaan += $subtotal;
                                ?>

                                <tr>
                                    <td><?= $i + 1 ?></td>

                                    <td>
                                        <?= htmlspecialchars(
                                            $barang['nama_barang']
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars(
                                            $barang['nama_satuan'] ?? '-'
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= (int) $barang['jumlah_terima'] ?>
                                    </td>

                                    <td>
                                        Rp <?= number_format(
                                            (int) $barang['harga_satuan_terima'],
                                            0,
                                            ',',
                                            '.'
                                        ) ?>
                                    </td>

                                    <td>
                                        Rp <?= number_format(
                                            $subtotal,
                                            0,
                                            ',',
                                            '.'
                                        ) ?>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                            <tr>
                                <td colspan="5" style="text-align: right;">
                                    <strong>Total Penerimaan</strong>
                                </td>

                                <td>
                                    <strong>
                                        Rp <?= number_format(
                                            $totalPenerimaan,
                                            0,
                                            ',',
                                            '.'
                                        ) ?>
                                    </strong>
                                </td>
                            </tr>

                        <?php else: ?>

                            <tr>
                                <td colspan="6" class="empty-state">
                                    Belum ada rincian barang pada penerimaan ini.
                                </td>
                            </tr>

                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="form-actions">
                <a
                    href="data_penerimaan.php"
                    class="btn btn-secondary"
                >
                    Kembali ke Data Penerimaan
                </a>
            </div>
        </section>

    <?php endif; ?>

</main>

</body>
</html>
