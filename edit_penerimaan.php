
<?php
session_start();

if (!isset($_SESSION['iduser'])) {
    header('Location: login.php');
    exit;
}

require 'config/database.php';

$halamanAktif = 'penerimaan';

$idpenerimaan = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$idpenerimaan || $idpenerimaan < 1) {
    $_SESSION['pesan_penerimaan'] = 'ID penerimaan tidak valid.';
    header('Location: data_penerimaan.php');
    exit;
}

$error = '';
$detailPengadaan = [];
$penerimaan = null;
$adaRetur = false;
$statusProgres = '0';

function e($nilai)
{
    return htmlspecialchars(
        (string) $nilai,
        ENT_QUOTES,
        'UTF-8'
    );
}

function rupiahEditPenerimaan($nilai)
{
    return 'Rp ' . number_format(
        (float) $nilai,
        0,
        ',',
        '.'
    );
}

function labelStatusPengadaan($status)
{
    switch ((string) $status) {
        case '0':
            return 'Menunggu';

        case '1':
            return 'Sebagian';

        case '2':
            return 'Selesai';

        default:
            return 'Tidak diketahui';
    }
}


// =====================================================
// 1. MENGAMBIL INFORMASI PENERIMAAN
// =====================================================

try {

    $stmt = $pdo->prepare("
        SELECT
            p.idpenerimaan,
            p.created_at,
            p.status,
            p.idpengadaan,
            v.nama_vendor
        FROM penerimaan AS p
        LEFT JOIN pengadaan AS pg
            ON pg.idpengadaan = p.idpengadaan
        LEFT JOIN vendor AS v
            ON v.idvendor = pg.vendor_idvendor
        WHERE p.idpenerimaan = ?
    ");

    $stmt->execute([$idpenerimaan]);

    $penerimaan = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$penerimaan) {
        $_SESSION['pesan_penerimaan'] =
            'Data penerimaan tidak ditemukan.';

        header('Location: data_penerimaan.php');
        exit;
    }


    // =================================================
    // 2. MEMERIKSA DATA RETUR
    // =================================================

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM retur
        WHERE idpenerimaan = ?
    ");

    $stmt->execute([$idpenerimaan]);

    $adaRetur = (int) $stmt->fetchColumn() > 0;


    // =================================================
    // 3. MEMPROSES FORM EDIT
    // =================================================

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        if ($adaRetur) {
            throw new RuntimeException(
                'Penerimaan tidak dapat diedit karena memiliki data retur.'
            );
        }

        $jumlahInput = $_POST['jumlah_tambahan'] ?? [];
        $hargaInput = $_POST['harga_satuan_terima'] ?? [];

        if (
            !is_array($jumlahInput)
            || !is_array($hargaInput)
        ) {
            throw new RuntimeException(
                'Format data barang tidak valid.'
            );
        }

        $pdo->beginTransaction();


        // =================================================
        // 4. MENGUNCI DATA PENGADAAN
        // =================================================

        $stmt = $pdo->prepare("
            SELECT idpengadaan
            FROM pengadaan
            WHERE idpengadaan = ?
            FOR UPDATE
        ");

        $stmt->execute([$penerimaan['idpengadaan']]);

        $idPengadaan = $stmt->fetchColumn();

        if ($idPengadaan === false) {
            throw new RuntimeException(
                'Data pengadaan tidak ditemukan.'
            );
        }


        // =================================================
        // 5. MENGUNCI HEADER PENERIMAAN
        // =================================================

        $stmt = $pdo->prepare("
            SELECT
                idpenerimaan,
                idpengadaan,
                status
            FROM penerimaan
            WHERE idpenerimaan = ?
            FOR UPDATE
        ");

        $stmt->execute([$idpenerimaan]);

        $header = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$header) {
            throw new RuntimeException(
                'Data penerimaan tidak ditemukan.'
            );
        }


        // Memeriksa kembali data retur.

        $stmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM retur
            WHERE idpenerimaan = ?
        ");

        $stmt->execute([$idpenerimaan]);

        if ((int) $stmt->fetchColumn() > 0) {
            throw new RuntimeException(
                'Penerimaan memiliki data retur dan tidak dapat diedit.'
            );
        }


        // =================================================
        // 6. MENGAMBIL SELURUH BARANG PESANAN
        // =================================================

        $stmt = $pdo->prepare("
            SELECT
                dp.idbarang,
                b.nama AS nama_barang,
                SUM(dp.jumlah) AS jumlah_dipesan,
                MAX(dp.harga_satuan) AS harga_pesanan
            FROM detail_pengadaan AS dp
            INNER JOIN barang AS b
                ON b.idbarang = dp.idbarang
            WHERE dp.idpengadaan = ?
            GROUP BY
                dp.idbarang,
                b.nama
            ORDER BY b.nama ASC
        ");

        $stmt->execute([$header['idpengadaan']]);

        $barangPesanan = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($barangPesanan)) {
            throw new RuntimeException(
                'Tidak terdapat barang pada pengadaan ini.'
            );
        }


        // =================================================
        // 7. MENGAMBIL DETAIL PENERIMAAN SAAT INI
        // =================================================

        $stmt = $pdo->prepare("
            SELECT
                iddetail_penerimaan,
                barang_idbarang,
                jumlah_terima,
                harga_satuan_terima
            FROM detail_penerimaan
            WHERE idpenerimaan = ?
            FOR UPDATE
        ");

        $stmt->execute([$idpenerimaan]);

        $detailLama = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $detailPerBarang = [];
        $jumlahLamaPerBarang = [];
        $hargaLamaPerBarang = [];

        foreach ($detailLama as $item) {

            $idBarang = (int) $item['barang_idbarang'];

            if (!isset($detailPerBarang[$idBarang])) {
                $detailPerBarang[$idBarang] = [];
            }

            $detailPerBarang[$idBarang][] = $item;

            $jumlahLamaPerBarang[$idBarang] =
                ($jumlahLamaPerBarang[$idBarang] ?? 0)
                + (int) $item['jumlah_terima'];

            $hargaLamaPerBarang[$idBarang] = max(
                $hargaLamaPerBarang[$idBarang] ?? 0,
                (int) $item['harga_satuan_terima']
            );
        }


        // =================================================
        // 8. MENGAMBIL PENERIMAAN DARI TRANSAKSI LAIN
        // DENGAN ID PENGADAAN YANG SAMA
        // =================================================

        $stmt = $pdo->prepare("
            SELECT
                dp.barang_idbarang,
                SUM(dp.jumlah_terima) AS jumlah_diterima
            FROM detail_penerimaan AS dp
            INNER JOIN penerimaan AS p
                ON p.idpenerimaan = dp.idpenerimaan
            WHERE p.idpengadaan = ?
              AND p.idpenerimaan <> ?
            GROUP BY dp.barang_idbarang
        ");

        $stmt->execute([
            $header['idpengadaan'],
            $idpenerimaan
        ]);

        $jumlahPenerimaanLain = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $item) {

            $jumlahPenerimaanLain[
                (int) $item['barang_idbarang']
            ] = (int) $item['jumlah_diterima'];
        }


        // =================================================
        // 9. VALIDASI JUMLAH TAMBAHAN DAN HARGA
        // =================================================

        $tambahanPerBarang = [];
        $hargaPerBarang = [];

        foreach ($barangPesanan as $barang) {

            $idBarang = (int) $barang['idbarang'];

            $jumlahPesan = (int) $barang['jumlah_dipesan'];

            $jumlahSaatIni =
                $jumlahLamaPerBarang[$idBarang] ?? 0;

            $jumlahLain =
                $jumlahPenerimaanLain[$idBarang] ?? 0;

            $sisaPesanan = max(
                0,
                $jumlahPesan - $jumlahSaatIni - $jumlahLain
            );


            // Mengambil jumlah tambahan.

            $nilaiTambahan = $jumlahInput[$idBarang] ?? '0';

            if (
                !is_scalar($nilaiTambahan)
                || trim((string) $nilaiTambahan) === ''
                || !ctype_digit((string) $nilaiTambahan)
            ) {
                throw new RuntimeException(
                    'Jumlah tambahan barang '
                    . $barang['nama_barang']
                    . ' tidak valid.'
                );
            }

            $jumlahTambahan = (int) $nilaiTambahan;

            if ($jumlahTambahan > $sisaPesanan) {
                throw new RuntimeException(
                    'Jumlah tambahan '
                    . $barang['nama_barang']
                    . ' melebihi sisa pesanan sebanyak '
                    . $sisaPesanan
                    . '.'
                );
            }


            // Mengambil harga satuan.

            $hargaDefault =
                $hargaLamaPerBarang[$idBarang]
                ?? (int) $barang['harga_pesanan'];

            $nilaiHarga = $hargaInput[$idBarang]
                ?? $hargaDefault;

            if (
                !is_scalar($nilaiHarga)
                || trim((string) $nilaiHarga) === ''
                || !ctype_digit((string) $nilaiHarga)
                || (int) $nilaiHarga <= 0
            ) {
                throw new RuntimeException(
                    'Harga barang '
                    . $barang['nama_barang']
                    . ' tidak valid.'
                );
            }

            $hargaBaru = (int) $nilaiHarga;

            $tambahanPerBarang[$idBarang] =
                $jumlahTambahan;

            $hargaPerBarang[$idBarang] =
                $hargaBaru;
        }


        // =================================================
        // 10. MEMERIKSA CATATAN KARTU STOK LAMA
        // =================================================

        $stokAktif = (string) $header['status'] === '1';

        $stmtKartuLama = $pdo->prepare("
            SELECT
                idkartu_stok,
                masuk
            FROM kartu_stok
            WHERE idtransaksi = ?
              AND idbarang = ?
              AND jenis_transaksi = 'M'
            ORDER BY idkartu_stok ASC
            FOR UPDATE
        ");

        if ($stokAktif) {

            foreach ($barangPesanan as $barang) {

                $idBarang = (int) $barang['idbarang'];

                $jumlahLama =
                    $jumlahLamaPerBarang[$idBarang] ?? 0;

                $stmtKartuLama->execute([
                    $idpenerimaan,
                    $idBarang
                ]);

                $kartuLama = $stmtKartuLama->fetchAll(
                    PDO::FETCH_ASSOC
                );

                $totalStokLama = 0;

                foreach ($kartuLama as $kartu) {
                    $totalStokLama += (int) $kartu['masuk'];
                }

                if ($totalStokLama !== $jumlahLama) {
                    throw new RuntimeException(
                        'Catatan kartu stok '
                        . $barang['nama_barang']
                        . ' tidak sesuai dengan detail penerimaan lama.'
                    );
                }
            }
        }


        // =================================================
        // 11. MEMPERBARUI ATAU MENAMBAHKAN DETAIL
        // =================================================

        $stmtUpdateDetail = $pdo->prepare("
            UPDATE detail_penerimaan
            SET
                jumlah_terima = ?,
                harga_satuan_terima = ?,
                sub_total_terima = ? * ?
            WHERE iddetail_penerimaan = ?
              AND idpenerimaan = ?
        ");

        $stmtInsertDetail = $pdo->prepare("
            INSERT INTO detail_penerimaan (
                idpenerimaan,
                barang_idbarang,
                jumlah_terima,
                harga_satuan_terima,
                sub_total_terima
            )
            VALUES (?, ?, ?, ?, ?)
        ");

        foreach ($barangPesanan as $barang) {

            $idBarang = (int) $barang['idbarang'];

            $jumlahTambahan =
                $tambahanPerBarang[$idBarang];

            $hargaBaru =
                $hargaPerBarang[$idBarang];

            $daftarDetail = $detailPerBarang[$idBarang] ?? [];


            // Barang sudah ada pada penerimaan saat ini.

            if (!empty($daftarDetail)) {

                foreach ($daftarDetail as $index => $detailLamaItem) {

                    $jumlahLama = (int) $detailLamaItem['jumlah_terima'];

                    if ($index === 0) {
                        $jumlahBaru = $jumlahLama + $jumlahTambahan;
                    } else {
                        $jumlahBaru = $jumlahLama;
                    }

                    $stmtUpdateDetail->execute([
                        $jumlahBaru,
                        $hargaBaru,
                        $jumlahBaru,
                        $hargaBaru,
                        $detailLamaItem['iddetail_penerimaan'],
                        $idpenerimaan
                    ]);
                }

            } elseif ($jumlahTambahan > 0) {

                // Barang belum pernah diterima pada penerimaan ini.
                // Trigger BEFORE dan AFTER INSERT akan berjalan.

                $stmtInsertDetail->execute([
                    $idpenerimaan,
                    $idBarang,
                    $jumlahTambahan,
                    $hargaBaru,
                    $jumlahTambahan * $hargaBaru
                ]);
            }
        }


        // =================================================
        // 12. MENYESUAIKAN KARTU STOK
        // =================================================

        if ($stokAktif) {

            $stmtKartu = $pdo->prepare("
                SELECT
                    idkartu_stok,
                    masuk
                FROM kartu_stok
                WHERE idtransaksi = ?
                  AND idbarang = ?
                  AND jenis_transaksi = 'M'
                ORDER BY idkartu_stok ASC
                FOR UPDATE
            ");

            $stmtUpdateKartu = $pdo->prepare("
                UPDATE kartu_stok
                SET masuk = ?
                WHERE idkartu_stok = ?
            ");

            $stmtInsertKartu = $pdo->prepare("
                INSERT INTO kartu_stok (
                    jenis_transaksi,
                    masuk,
                    keluar,
                    stock,
                    created_at,
                    idtransaksi,
                    idbarang
                )
                VALUES (
                    'M',
                    ?,
                    0,
                    0,
                    CURRENT_TIMESTAMP,
                    ?,
                    ?
                )
            ");

            $stmtRiwayat = $pdo->prepare("
                SELECT
                    idkartu_stok,
                    masuk,
                    keluar
                FROM kartu_stok
                WHERE idbarang = ?
                ORDER BY idkartu_stok ASC
                FOR UPDATE
            ");

            $stmtUpdateSaldo = $pdo->prepare("
                UPDATE kartu_stok
                SET stock = ?
                WHERE idkartu_stok = ?
            ");

            foreach ($barangPesanan as $barang) {

                $idBarang = (int) $barang['idbarang'];

                $jumlahTambahan =
                    $tambahanPerBarang[$idBarang];

                if ($jumlahTambahan <= 0) {
                    continue;
                }

                $jumlahBaru =
                    ($jumlahLamaPerBarang[$idBarang] ?? 0)
                    + $jumlahTambahan;


                // Mengambil kartu stok setelah INSERT detail.
                // Trigger mungkin sudah membuat catatan kartu stok.

                $stmtKartu->execute([
                    $idpenerimaan,
                    $idBarang
                ]);

                $daftarKartu = $stmtKartu->fetchAll(
                    PDO::FETCH_ASSOC
                );


                if (!empty($daftarKartu)) {

                    foreach ($daftarKartu as $index => $kartu) {

                        $jumlahMasuk = $index === 0
                            ? $jumlahBaru
                            : 0;

                        $stmtUpdateKartu->execute([
                            $jumlahMasuk,
                            $kartu['idkartu_stok']
                        ]);
                    }

                } elseif ($jumlahBaru > 0) {

                    // Pengaman jika catatan kartu stok belum tersedia.

                    $stmtInsertKartu->execute([
                        $jumlahBaru,
                        $idpenerimaan,
                        $idBarang
                    ]);
                }


                // Menghitung ulang saldo seluruh riwayat barang.

                $stmtRiwayat->execute([$idBarang]);

                $riwayat = $stmtRiwayat->fetchAll(
                    PDO::FETCH_ASSOC
                );

                $saldo = 0;

                foreach ($riwayat as $baris) {

                    $saldo += (int) $baris['masuk'];
                    $saldo -= (int) $baris['keluar'];

                    $stmtUpdateSaldo->execute([
                        $saldo,
                        $baris['idkartu_stok']
                    ]);
                }
            }
        }


        // =================================================
        // 13. MENGHITUNG ULANG STATUS PENGADAAN
        // =================================================

        $stmtTotalDiterima = $pdo->prepare("
            SELECT
                dp.barang_idbarang,
                SUM(dp.jumlah_terima) AS jumlah_diterima
            FROM detail_penerimaan AS dp
            INNER JOIN penerimaan AS p
                ON p.idpenerimaan = dp.idpenerimaan
            WHERE p.idpengadaan = ?
            GROUP BY dp.barang_idbarang
        ");

        $stmtTotalDiterima->execute([
            $header['idpengadaan']
        ]);

        $totalDiterimaSemua = [];

        foreach (
            $stmtTotalDiterima->fetchAll(PDO::FETCH_ASSOC) as $item
        ) {
            $totalDiterimaSemua[
                (int) $item['barang_idbarang']
            ] = (int) $item['jumlah_diterima'];
        }


        $semuaSelesai = !empty($barangPesanan);
        $adaPenerimaan = false;

        foreach ($barangPesanan as $barang) {

            $idBarang = (int) $barang['idbarang'];

            $jumlahPesan = (int) $barang['jumlah_dipesan'];

            $jumlahDiterima =
                $totalDiterimaSemua[$idBarang] ?? 0;

            if ($jumlahDiterima > 0) {
                $adaPenerimaan = true;
            }

            if ($jumlahDiterima < $jumlahPesan) {
                $semuaSelesai = false;
            }
        }


        if ($semuaSelesai) {

            $statusPengadaan = '2';

        } elseif ($adaPenerimaan) {

            $statusPengadaan = '1';

        } else {

            $statusPengadaan = '0';
        }


        $stmtUpdateStatus = $pdo->prepare("
            UPDATE pengadaan
            SET status = ?
            WHERE idpengadaan = ?
        ");

        $stmtUpdateStatus->execute([
            $statusPengadaan,
            $header['idpengadaan']
        ]);


        // =================================================
        // 14. MENYIMPAN PERUBAHAN
        // =================================================

        $pdo->commit();

        $_SESSION['pesan_penerimaan'] =
            'Penerimaan berhasil diperbarui. Status pengadaan telah diperbarui.';

        header('Location: data_penerimaan.php');
        exit;
    }

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    $error = $e->getMessage();
}


// =====================================================
// 15. MEMUAT ULANG DATA UNTUK TAMPILAN
// =====================================================

try {

    if ($penerimaan) {

        // Mengambil seluruh barang dari pengadaan.

        $stmt = $pdo->prepare("
            SELECT
                dp.idbarang,
                b.nama,
                SUM(dp.jumlah) AS jumlah_dipesan,
                MAX(dp.harga_satuan) AS harga_pesanan
            FROM detail_pengadaan AS dp
            INNER JOIN barang AS b
                ON b.idbarang = dp.idbarang
            WHERE dp.idpengadaan = ?
            GROUP BY
                dp.idbarang,
                b.nama
            ORDER BY b.nama ASC
        ");

        $stmt->execute([$penerimaan['idpengadaan']]);

        $detailPengadaan = $stmt->fetchAll(PDO::FETCH_ASSOC);


        // =============================================
        // TOTAL DITERIMA DARI SELURUH PENERIMAAN
        // =============================================

        $stmt = $pdo->prepare("
            SELECT
                dp.barang_idbarang,
                SUM(dp.jumlah_terima) AS jumlah_diterima
            FROM detail_penerimaan AS dp
            INNER JOIN penerimaan AS p
                ON p.idpenerimaan = dp.idpenerimaan
            WHERE p.idpengadaan = ?
            GROUP BY dp.barang_idbarang
        ");

        $stmt->execute([$penerimaan['idpengadaan']]);

        $totalSemuaDiterima = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $item) {

            $totalSemuaDiterima[
                (int) $item['barang_idbarang']
            ] = (int) $item['jumlah_diterima'];
        }


        // =============================================
        // JUMLAH PADA PENERIMAAN SAAT INI
        // =============================================

        $stmt = $pdo->prepare("
            SELECT
                barang_idbarang,
                SUM(jumlah_terima) AS jumlah_saat_ini,
                MAX(harga_satuan_terima) AS harga_satuan
            FROM detail_penerimaan
            WHERE idpenerimaan = ?
            GROUP BY barang_idbarang
        ");

        $stmt->execute([$idpenerimaan]);

        $jumlahSaatIni = [];
        $hargaSaatIni = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $item) {

            $idBarang = (int) $item['barang_idbarang'];

            $jumlahSaatIni[$idBarang] =
                (int) $item['jumlah_saat_ini'];

            $hargaSaatIni[$idBarang] =
                (int) $item['harga_satuan'];
        }


        // =============================================
        // MENGHITUNG SISA DAN STATUS PROGRES
        // =============================================

        $adaBarangDiterima = false;
        $semuaBarangSelesai = !empty($detailPengadaan);

        foreach ($detailPengadaan as &$barang) {

            $idBarang = (int) $barang['idbarang'];

            $jumlahDiterima =
                $totalSemuaDiterima[$idBarang] ?? 0;

            $barang['jumlah_saat_ini'] =
                $jumlahSaatIni[$idBarang] ?? 0;

            $barang['harga_tampil'] =
                $hargaSaatIni[$idBarang]
                ?? (int) $barang['harga_pesanan'];

            $barang['jumlah_diterima'] = $jumlahDiterima;

            $barang['sisa'] = max(
                0,
                (int) $barang['jumlah_dipesan'] - $jumlahDiterima
            );

            if ($jumlahDiterima > 0) {
                $adaBarangDiterima = true;
            }

            if ($barang['sisa'] > 0) {
                $semuaBarangSelesai = false;
            }
        }

        unset($barang);


        if (!$adaBarangDiterima) {

            $statusProgres = '0';

        } elseif ($semuaBarangSelesai) {

            $statusProgres = '2';

        } else {

            $statusProgres = '1';
        }
    }

} catch (Throwable $e) {

    $error = $error !== ''
        ? $error
        : $e->getMessage();
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Penerimaan | ATK STORE</title>

    <link rel="stylesheet" href="assets/style.css?v=121">
</head>

<body>

<?php require 'includes/sidebar.php'; ?>

<main class="main-content">

    <header class="page-header">
        <div>
            <h1>Edit Data Penerimaan</h1>
            <p>
                Tambahkan barang yang masih kurang sesuai jumlah pesanan.
            </p>
        </div>
    </header>


    <?php if ($error !== ''): ?>

        <div class="alert alert-error">
            <?= e($error) ?>
        </div>

    <?php endif; ?>


    <?php if ($penerimaan): ?>

        <?php if ($adaRetur): ?>

            <div class="alert">
                Penerimaan ini memiliki data retur. Jumlah dan harga barang
                tidak dapat diubah agar pencatatan retur dan kartu stok tetap konsisten.
            </div>

        <?php endif; ?>


        <section class="card">

            <div class="card-header">
                <h2>Informasi Penerimaan</h2>
            </div>

            <div class="info-pengadaan">

                <p>
                    <strong>ID Penerimaan:</strong>
                    <?= (int) $penerimaan['idpenerimaan'] ?>
                </p>

                <p>
                    <strong>Tanggal:</strong>
                    <?= e($penerimaan['created_at']) ?>
                </p>

                <p>
                    <strong>ID Pengadaan:</strong>
                    <?= (int) $penerimaan['idpengadaan'] ?>
                </p>

                <p>
                    <strong>Vendor:</strong>
                    <?= e($penerimaan['nama_vendor'] ?? '-') ?>
                </p>

                <p>
                    <strong>Status Pengadaan:</strong>
                    <span class="status-progres">
                        <?= e(labelStatusPengadaan($statusProgres)) ?>
                    </span>
                </p>

            </div>

        </section>


        <section class="card" style="margin-top: 20px;">

            <div class="card-header">
                <h2>Ubah Detail Penerimaan</h2>
            </div>

            <form method="POST" style="padding: 20px;">

                <div class="table-responsive edit-penerimaan-responsive">

                    <table id="tabel-edit-penerimaan">

                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Nama Barang</th>
                                <th>Harga Satuan</th>
                                <th>Diterima</th>
                                <th>Sisa Pesanan</th>
                                <th>Jumlah Tambahan</th>
                                <th>Subtotal Baru</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (!empty($detailPengadaan)): ?>

                                <?php foreach ($detailPengadaan as $i => $barang): ?>

                                    <?php
                                        $idBarang = (int) $barang['idbarang'];

                                        $jumlahSaatIni =
                                            (int) $barang['jumlah_saat_ini'];

                                        $sisa =
                                            (int) $barang['sisa'];

                                        $harga =
                                            $_POST['harga_satuan_terima'][$idBarang]
                                            ?? $barang['harga_tampil'];

                                        $tambahan =
                                            $_POST['jumlah_tambahan'][$idBarang]
                                            ?? 0;

                                        $jumlahBaru =
                                            $jumlahSaatIni + (int) $tambahan;

                                        $subtotal =
                                            $jumlahBaru * (int) $harga;

                                        $terkunci =
                                            $adaRetur || $sisa <= 0;
                                    ?>

                                    <tr>

                                        <td class="kolom-angka">
                                            <?= $i + 1 ?>
                                        </td>

                                        <td class="kolom-nama">
                                            <?= e($barang['nama']) ?>
                                        </td>

                                        <td class="kolom-input">
                                            <input
                                                type="number"
                                                class="form-control input-harga"
                                                name="harga_satuan_terima[<?= $idBarang ?>]"
                                                min="1"
                                                step="1"
                                                required
                                                value="<?= e($harga) ?>"
                                                <?= $adaRetur ? 'disabled' : '' ?>
                                            >
                                        </td>

                                        <td class="kolom-angka">
                                            <?= $jumlahSaatIni ?>
                                        </td>

                                        <td class="kolom-angka">
                                            <?= $sisa ?>
                                        </td>

                                        <td class="kolom-input">
                                            <input
                                                type="number"
                                                class="form-control input-jumlah"
                                                name="jumlah_tambahan[<?= $idBarang ?>]"
                                                min="0"
                                                max="<?= $sisa ?>"
                                                step="1"
                                                required
                                                value="<?= e($tambahan) ?>"
                                                data-jumlah-lama="<?= $jumlahSaatIni ?>"
                                                <?= $terkunci ? 'disabled' : '' ?>
                                            >
                                        </td>

                                        <td class="kolom-subtotal">
                                            <span
                                                class="subtotal-detail"
                                                data-jumlah-lama="<?= $jumlahSaatIni ?>"
                                            >
                                                <?= rupiahEditPenerimaan($subtotal) ?>
                                            </span>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="7" class="empty-state">
                                        Tidak ada barang pada pengadaan ini.
                                    </td>
                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>


                <div class="form-actions" style="margin-top: 24px;">

                    <button
                        type="submit"
                        class="btn btn-primary"
                        <?= empty($detailPengadaan) || $adaRetur ? 'disabled' : '' ?>
                    >
                        Simpan Perubahan
                    </button>

                    <a
                        href="data_penerimaan.php"
                        class="btn btn-secondary"
                    >
                        Batal
                    </a>

                </div>

            </form>

        </section>

    <?php endif; ?>

</main>


<script>
document.querySelectorAll('#tabel-edit-penerimaan tbody tr')
.forEach(function (baris) {

    const inputJumlah = baris.querySelector('.input-jumlah');
    const inputHarga = baris.querySelector('.input-harga');
    const subtotal = baris.querySelector('.subtotal-detail');

    if (!inputJumlah || !inputHarga || !subtotal) {
        return;
    }

    const jumlahLama = Number(
        inputJumlah.dataset.jumlahLama || 0
    );

    function hitungSubtotal() {

        const jumlahTambahan = Number(
            inputJumlah.value || 0
        );

        const harga = Number(
            inputHarga.value || 0
        );

        const total =
            (jumlahLama + jumlahTambahan) * harga;

        subtotal.textContent =
            'Rp ' + total.toLocaleString('id-ID');
    }

    inputJumlah.addEventListener('input', hitungSubtotal);
    inputHarga.addEventListener('input', hitungSubtotal);

    hitungSubtotal();

});
</script>

</body>
</html>
