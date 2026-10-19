
<?php
session_start();

if (!isset($_SESSION['iduser'])) {
    header('Location: login.php');
    exit;
}

require 'config/database.php';

$halamanAktif = 'penjualan';

$pesan = $_SESSION['pesan_penjualan'] ?? '';
unset($_SESSION['pesan_penjualan']);

$sql = "SELECT
            p.idpenjualan,
            p.created_at,
            p.subtotal_nilai,
            p.ppn,
            p.total_nilai,
            p.status,
            p.updated_at,
            u.username,
            mp.persen
        FROM penjualan AS p
        LEFT JOIN user AS u
            ON p.iduser = u.iduser
        LEFT JOIN margin_penjualan AS mp
            ON p.idmargin_penjualan = mp.idmargin_penjualan
        ORDER BY p.idpenjualan DESC";

$stmt = $pdo->query($sql);
$dataPenjualan = $stmt->fetchAll(PDO::FETCH_ASSOC);

function rupiahPenjualan($nilai)
{
    return 'Rp ' . number_format((float) $nilai, 0, ',', '.');
}

function statusPenjualan($status)
{
    switch ((string) $status) {
        case '0':
            return 'Dibatalkan';
        case '1':
            return 'Selesai';
        default:
            return 'Status ' . $status;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Penjualan | ATK STORE</title>
    <link rel="stylesheet" href="assets/style.css?v=100">

    <style>
        .status-penjualan {
            display: inline-block;
            padding: 5px 9px;
            border-radius: 5px;
            background: #dcfce7;
            color: #166534;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }

        .status-penjualan.batal {
            background: #fee2e2;
            color: #991b1b;
        }

        .aksi-penjualan {
            white-space: nowrap;
        }

        .tabel-penjualan {
            min-width: 950px;
        }
    </style>
</head>

<body>

<?php require 'includes/sidebar.php'; ?>

<main class="main-content">

    <header class="page-header">
        <div>
            <h1>Penjualan</h1>
            <p>Daftar transaksi penjualan barang ATK STORE.</p>
        </div>

        <a href="tambah_penjualan.php" class="btn btn-primary">
            + Tambah Penjualan
        </a>
    </header>

    <?php if ($pesan !== ''): ?>
        <div class="alert alert-success">
            <?= htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <section class="card">

        <div class="card-header">
            <h2>Data Transaksi Penjualan</h2>
        </div>

        <div class="table-wrapper">
            <table class="tabel-penjualan">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>ID Penjualan</th>
                        <th>Tanggal</th>
                        <th>Kasir</th>
                        <th>Margin</th>
                        <th>Subtotal</th>
                        <th>PPN</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (count($dataPenjualan) > 0): ?>

                        <?php foreach ($dataPenjualan as $i => $penjualan): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>

                                <td><?= (int) $penjualan['idpenjualan'] ?></td>

                                <td>
                                    <?= htmlspecialchars(
                                        $penjualan['created_at'] ?? '-',
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $penjualan['username'] ?? '-',
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        (string) ($penjualan['persen'] ?? '-'),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?><?= $penjualan['persen'] !== null ? '%' : '' ?>
                                </td>

                                <td>
                                    <?= rupiahPenjualan($penjualan['subtotal_nilai']) ?>
                                </td>

                                <td>
                                    <?= rupiahPenjualan($penjualan['ppn']) ?>
                                </td>

                                <td>
                                    <strong>
                                        <?= rupiahPenjualan($penjualan['total_nilai']) ?>
                                    </strong>
                                </td>

                                <td>
                                    <span class="status-penjualan <?= (string) $penjualan['status'] === '0' ? 'batal' : '' ?>">
                                        <?= htmlspecialchars(
                                            statusPenjualan($penjualan['status']),
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </span>
                                </td>

                                <td class="aksi-penjualan">
                                    <a
                                        href="detail_penjualan.php?id=<?= (int) $penjualan['idpenjualan'] ?>"
                                        class="btn btn-edit"
                                    >
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="10" class="empty-state">
                                Belum ada transaksi penjualan.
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
