
<?php
session_start();

if (!isset($_SESSION['iduser'])) {
    header('Location: login.php');
    exit;
}

require 'config/database.php';

$halamanAktif = 'penjualan';

// Tarif PPN penjualan adalah 11%.
$persenPpn = 11;

$idPenjualan = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$idPenjualan || $idPenjualan < 1) {
    header('Location: data_penjualan.php');
    exit;
}

// Mengambil informasi utama penjualan.
$stmtPenjualan = $pdo->prepare("
    SELECT
        p.idpenjualan,
        p.created_at,
        p.status,
        p.total_nilai,
        u.username
    FROM penjualan AS p
    LEFT JOIN `user` AS u
        ON p.iduser = u.iduser
    WHERE p.idpenjualan = ?
");

$stmtPenjualan->execute([$idPenjualan]);

$penjualan = $stmtPenjualan->fetch(PDO::FETCH_ASSOC);

$stmtPenjualan->closeCursor();

if (!$penjualan) {

    http_response_code(404);

    $tidakDitemukan = true;
    $daftarDetail = [];

    $subtotalPenjualan = 0;
    $nominalPpn = 0;
    $totalPenjualan = 0;

} else {

    $tidakDitemukan = false;

    // Mengambil subtotal menggunakan Function fn_total_penjualan.
    $stmtSubtotal = $pdo->prepare("
        SELECT fn_total_penjualan(?) AS subtotal_penjualan
    ");

    $stmtSubtotal->execute([$idPenjualan]);

    $subtotalPenjualan = (int) $stmtSubtotal->fetchColumn();

    $stmtSubtotal->closeCursor();

    // Menghitung nominal PPN 11% menggunakan Function fn_hitung_ppn.
    $stmtPpn = $pdo->prepare("
        SELECT ROUND(fn_hitung_ppn(?, ?)) AS nominal_ppn
    ");

    $stmtPpn->execute([
        $subtotalPenjualan,
        $persenPpn
    ]);

    $nominalPpn = (int) $stmtPpn->fetchColumn();

    $stmtPpn->closeCursor();

    // Menghitung total penjualan.
    $totalPenjualan = $subtotalPenjualan + $nominalPpn;

    // Mengambil rincian barang penjualan.
    $stmtDetail = $pdo->prepare("
        SELECT
            d.iddetail_penjualan,
            d.harga_satuan,
            d.jumlah,
            d.subtotal,
            b.idbarang,
            b.nama AS nama_barang,
            s.nama_satuan
        FROM detail_penjualan AS d
        INNER JOIN barang AS b
            ON d.idbarang = b.idbarang
        LEFT JOIN satuan AS s
            ON b.idsatuan = s.idsatuan
        WHERE d.penjualan_idpenjualan = ?
        ORDER BY d.iddetail_penjualan ASC
    ");

    $stmtDetail->execute([$idPenjualan]);

    $daftarDetail = $stmtDetail->fetchAll(PDO::FETCH_ASSOC);

    $stmtDetail->closeCursor();
}

// Format mata uang Rupiah.
function rupiahDetail($nilai)
{
    return 'Rp ' . number_format(
        (float) $nilai,
        0,
        ',',
        '.'
    );
}

// Mengamankan output HTML.
function h($nilai)
{
    return htmlspecialchars(
        (string) $nilai,
        ENT_QUOTES,
        'UTF-8'
    );
}

// Menampilkan status penjualan.
function statusPenjualan($status)
{
    $status = (string) $status;

    if ($status === '0') {
        return 'Dibatalkan';
    }

    if ($status === '1') {
        return 'Selesai';
    }

    return 'Status ' . $status;
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Detail Penjualan | ATK STORE</title>

    <link rel="stylesheet" href="assets/style.css?v=104">

    <style>
        .detail-info {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
        }

        .info-item {
            padding: 14px;
            background: #f5f8fd;
            border-radius: 8px;
        }

        .info-item small {
            display: block;
            margin-bottom: 6px;
            color: #667085;
        }

        .info-item strong {
            color: #24324b;
        }

        .total-box {
            max-width: 400px;
            margin: 22px 0 0 auto;
            padding: 18px;
            background: #f5f8fd;
            border-radius: 8px;
        }

        .total-box p {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            margin: 10px 0;
        }

        .total-box .total {
            padding-top: 12px;
            border-top: 1px solid #d7dfeb;
            font-size: 18px;
            font-weight: 700;
        }

        @media (max-width: 600px) {
            .detail-info {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

<?php require 'includes/sidebar.php'; ?>

<main class="main-content">

    <?php if ($tidakDitemukan): ?>

        <section class="card">

            <h1>Penjualan Tidak Ditemukan</h1>

            <p>
                Data penjualan dengan ID tersebut tidak tersedia.
            </p>

            <div class="form-actions">
                <a href="data_penjualan.php" class="btn btn-secondary">
                    Kembali ke Data Penjualan
                </a>
            </div>

        </section>

    <?php else: ?>

        <header class="page-header">
            <div>
                <h1>
                    Detail Penjualan #<?= (int) $penjualan['idpenjualan'] ?>
                </h1>

                <p>
                    Informasi transaksi dan rincian barang yang dijual.
                </p>
            </div>
        </header>

        <section class="card">

            <h2>Informasi Penjualan</h2>

            <div class="detail-info">

                <div class="info-item">
                    <small>ID Penjualan</small>

                    <strong>
                        <?= (int) $penjualan['idpenjualan'] ?>
                    </strong>
                </div>

                <div class="info-item">
                    <small>Tanggal</small>

                    <strong>
                        <?= h($penjualan['created_at']) ?>
                    </strong>
                </div>

                <div class="info-item">
                    <small>Kasir</small>

                    <strong>
                        <?= h($penjualan['username'] ?? '-') ?>
                    </strong>
                </div>

                <div class="info-item">
                    <small>Status</small>

                    <strong>
                        <?= h(statusPenjualan($penjualan['status'])) ?>
                    </strong>
                </div>

            </div>

        </section>

        <section class="card">

            <h2>Rincian Barang</h2>

            <div class="table-wrapper">

                <table>

                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Nama Barang</th>
                            <th>Satuan</th>
                            <th>Harga Satuan</th>
                            <th>Jumlah</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (count($daftarDetail) > 0): ?>

                        <?php foreach ($daftarDetail as $i => $detail): ?>

                            <tr>

                                <td>
                                    <?= $i + 1 ?>
                                </td>

                                <td>
                                    <?= h($detail['nama_barang'] ?? '-') ?>
                                </td>

                                <td>
                                    <?= h($detail['nama_satuan'] ?? '-') ?>
                                </td>

                                <td>
                                    <?= rupiahDetail($detail['harga_satuan']) ?>
                                </td>

                                <td>
                                    <?= (int) $detail['jumlah'] ?>
                                </td>

                                <td>
                                    <strong>
                                        <?= rupiahDetail($detail['subtotal']) ?>
                                    </strong>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" class="empty-state">
                                Belum ada rincian barang untuk penjualan ini.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <div class="total-box">

                <p>
                    <span>Subtotal</span>

                    <strong>
                        <?= rupiahDetail($subtotalPenjualan) ?>
                    </strong>
                </p>

                <p>
                    <span>PPN (<?= $persenPpn ?>%)</span>

                    <strong>
                        <?= rupiahDetail($nominalPpn) ?>
                    </strong>
                </p>

                <p class="total">
                    <span>Total</span>

                    <strong>
                        <?= rupiahDetail($totalPenjualan) ?>
                    </strong>
                </p>

            </div>

            <div class="form-actions">
                <a href="data_penjualan.php" class="btn btn-secondary">
                    Kembali ke Data Penjualan
                </a>
            </div>

        </section>

    <?php endif; ?>

</main>

</body>
</html>
