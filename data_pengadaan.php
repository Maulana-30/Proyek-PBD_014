
<?php
session_start();

if (!isset($_SESSION['iduser'])) {
    header('Location: login.php');
    exit;
}

require 'config/database.php';

$halamanAktif = 'pengadaan';

$sql = "SELECT
            p.idpengadaan,
            p.`timestamp`,
            p.status,
            p.subtotal_nilai,
            p.ppn,
            p.total_nilai,
            v.nama_vendor,
            u.username
        FROM pengadaan AS p
        LEFT JOIN vendor AS v
            ON p.vendor_idvendor = v.idvendor
        LEFT JOIN `user` AS u
            ON p.user_iduser = u.iduser
        ORDER BY p.idpengadaan ASC";

$daftarPengadaan = $pdo->query($sql)->fetchAll();

function rupiah($nilai)
{
    return 'Rp ' . number_format((float) $nilai, 0, ',', '.');
}

function tanggalPengadaan($tanggal)
{
    if (empty($tanggal)) {
        return '-';
    }

    $waktu = strtotime($tanggal);

    return $waktu === false
        ? htmlspecialchars((string) $tanggal, ENT_QUOTES, 'UTF-8')
        : date('d-m-Y H:i', $waktu);
}

function labelStatus($status)
{
    $status = (string) $status;

    if ($status === '0') {
        return 'Menunggu';
    }

    if ($status === '1') {
        return 'Diproses';
    }

    if ($status === '2') {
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

    <title>Pengadaan | ATK STORE</title>

    <link rel="stylesheet" href="assets/style.css?v=105">

    <style>
        .btn-detail {
            display: inline-block;
            padding: 8px 12px;
            background: #e8f1ff;
            color: #174a91;
            text-decoration: none;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            white-space: nowrap;
        }

        .btn-detail:hover {
            background: #d8e7ff;
        }

        .status-label {
            display: inline-block;
            padding: 5px 9px;
            border-radius: 5px;
            background: #edf1f7;
            color: #344054;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }

        .aksi-cell {
            white-space: nowrap;
        }

        .aksi-cell form {
            display: inline;
            margin-left: 4px;
        }
    </style>
</head>

<body>

<?php require 'includes/sidebar.php'; ?>

<main class="main-content">

    <header class="page-header">
        <div>
            <h1>Pengadaan</h1>
            <p>Daftar transaksi pengadaan barang dari vendor.</p>
        </div>

        <a href="tambah_pengadaan.php" class="btn btn-primary">
            <span class="plus">+</span> Tambah Pengadaan
        </a>
    </header>

    <?php if (!empty($_SESSION['pesan_pengadaan'])): ?>
        <div class="alert alert-success">
            <?= htmlspecialchars(
                $_SESSION['pesan_pengadaan'],
                ENT_QUOTES,
                'UTF-8'
            ) ?>
        </div>

        <?php unset($_SESSION['pesan_pengadaan']); ?>
    <?php endif; ?>

    <section class="card">

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>ID Pengadaan</th>
                        <th>Tanggal</th>
                        <th>Vendor</th>
                        <th>User</th>
                        <th>Status</th>
                        <th>Subtotal</th>
                        <th>PPN</th>
                        <th>Total</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                <?php if (count($daftarPengadaan) > 0): ?>

                    <?php foreach ($daftarPengadaan as $i => $pengadaan): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>

                            <td>
                                <?= htmlspecialchars(
                                    (string) $pengadaan['idpengadaan'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </td>

                            <td>
                                <?= tanggalPengadaan(
                                    $pengadaan['timestamp']
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $pengadaan['nama_vendor'] ?? '-',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $pengadaan['username'] ?? '-',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </td>

                            <td>
                                <span class="status-label">
                                    <?= htmlspecialchars(
                                        labelStatus($pengadaan['status']),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </span>
                            </td>

                            <td>
                                <?= rupiah($pengadaan['subtotal_nilai']) ?>
                            </td>

                            <td>
                                <?= rupiah($pengadaan['ppn']) ?>
                            </td>

                            <td>
                                <strong>
                                    <?= rupiah($pengadaan['total_nilai']) ?>
                                </strong>
                            </td>

                            <td class="aksi-cell">
                                <a
                                    class="btn-detail"
                                    href="detail_pengadaan.php?id=<?= (int) $pengadaan['idpengadaan'] ?>"
                                >
                                    Detail
                                </a>

                                <a
                                    class="btn-detail"
                                    href="edit_pengadaan.php?id=<?= (int) $pengadaan['idpengadaan'] ?>"
                                >
                                    Edit
                                </a>

                                <form
                                    action="hapus_pengadaan.php"
                                    method="POST"
                                    onsubmit="return confirm('Yakin ingin menghapus pengadaan ini? Detail barang dalam transaksi ini juga akan dihapus.');"
                                >
                                    <input
                                        type="hidden"
                                        name="idpengadaan"
                                        value="<?= (int) $pengadaan['idpengadaan'] ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="btn btn-hapus"
                                    >
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="10" class="empty-state">
                            Belum ada transaksi pengadaan.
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
