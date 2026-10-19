
<?php
session_start();

if (!isset($_SESSION['iduser'])) {
    header('Location: login.php');
    exit;
}

require_once 'config/database.php';

$pesanError = '';
$vendorTerpilih = '';
$ppnPersen = 11;
$barangTerpilih = [];
$jumlahTerpilih = [];

$stmtVendor = $pdo->query("
    SELECT idvendor, nama_vendor
    FROM vendor
    WHERE status = 1
    ORDER BY nama_vendor
");
$daftarVendor = $stmtVendor->fetchAll();

$stmtBarang = $pdo->query("
    SELECT b.idbarang, b.nama, b.harga, s.nama_satuan
    FROM barang b
    LEFT JOIN satuan s ON b.idsatuan = s.idsatuan
    WHERE b.status = 1
    ORDER BY b.nama
");
$daftarBarang = $stmtBarang->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vendorTerpilih = $_POST['vendor_idvendor'] ?? '';
    $barangTerpilih = $_POST['idbarang'] ?? [];
    $jumlahTerpilih = $_POST['jumlah'] ?? [];
    $ppnPersen = (float) ($_POST['ppn_persen'] ?? 11);

    try {
        if (
            !ctype_digit((string) $vendorTerpilih) ||
            $vendorTerpilih === ''
        ) {
            throw new RuntimeException('Silakan pilih vendor.');
        }

        if (
            !is_array($barangTerpilih) ||
            !is_array($jumlahTerpilih) ||
            count($barangTerpilih) === 0 ||
            count($barangTerpilih) !== count($jumlahTerpilih)
        ) {
            throw new RuntimeException('Detail barang belum lengkap.');
        }

        if ($ppnPersen < 0 || $ppnPersen > 100) {
            throw new RuntimeException('Persentase PPN tidak valid.');
        }

        $stmtCekVendor = $pdo->prepare("
            SELECT idvendor
            FROM vendor
            WHERE idvendor = ? AND status = 1
        ");
        $stmtCekVendor->execute([(int) $vendorTerpilih]);

        if (!$stmtCekVendor->fetch()) {
            throw new RuntimeException(
                'Vendor tidak ditemukan atau tidak aktif.'
            );
        }

        $detailBarang = [];
        $subtotal = 0;
        $barangSudahDipilih = [];

        foreach ($barangTerpilih as $i => $idbarang) {
            $jumlahInput = $jumlahTerpilih[$i] ?? '';

            if (
                !ctype_digit((string) $idbarang) ||
                $idbarang === '' ||
                filter_var($jumlahInput, FILTER_VALIDATE_INT) === false ||
                (int) $jumlahInput < 1
            ) {
                throw new RuntimeException(
                    'Pilih barang dan masukkan jumlah minimal 1.'
                );
            }

            if (in_array((string) $idbarang, $barangSudahDipilih, true)) {
                throw new RuntimeException(
                    'Barang yang sama tidak boleh dipilih dua kali.'
                );
            }

            $barangSudahDipilih[] = (string) $idbarang;

            $stmtCekBarang = $pdo->prepare("
                SELECT idbarang, nama, harga
                FROM barang
                WHERE idbarang = ? AND status = 1
            ");
            $stmtCekBarang->execute([(int) $idbarang]);
            $barang = $stmtCekBarang->fetch();

            if (!$barang) {
                throw new RuntimeException(
                    'Barang tidak ditemukan atau tidak aktif.'
                );
            }

            $harga = (int) $barang['harga'];
            $jumlah = (int) $jumlahInput;
            $subTotalDetail = $harga * $jumlah;

            $subtotal += $subTotalDetail;

            $detailBarang[] = [
                'idbarang' => (int) $barang['idbarang'],
                'harga_satuan' => $harga,
                'jumlah' => $jumlah,
                'sub_total' => $subTotalDetail
            ];
        }

        // Kolom nilai pada database bertipe INT.
        $subtotal = (int) round($subtotal);
        $ppn = (int) round($subtotal * $ppnPersen / 100);
        $total = $subtotal + $ppn;

        $pdo->beginTransaction();

        /*
         * Asumsi kode status awal:
         * '0' = menunggu.
         * Sesuaikan jika aturan tugas menetapkan kode lain.
         */
        $statusAwal = '0';

        $stmtPengadaan = $pdo->prepare("
            INSERT INTO pengadaan (
                `timestamp`,
                status,
                vendor_idvendor,
                subtotal_nilai,
                ppn,
                total_nilai,
                user_iduser
            ) VALUES (
                CURRENT_TIMESTAMP, ?, ?, ?, ?, ?, ?
            )
        ");

        $stmtPengadaan->execute([
            $statusAwal,
            (int) $vendorTerpilih,
            $subtotal,
            $ppn,
            $total,
            (int) $_SESSION['iduser']
        ]);

        $idPengadaan = $pdo->lastInsertId();

        $stmtDetail = $pdo->prepare("
            INSERT INTO detail_pengadaan (
                harga_satuan,
                jumlah,
                sub_total,
                idbarang,
                idpengadaan
            ) VALUES (?, ?, ?, ?, ?)
        ");

        foreach ($detailBarang as $detail) {
            $stmtDetail->execute([
                $detail['harga_satuan'],
                $detail['jumlah'],
                $detail['sub_total'],
                $detail['idbarang'],
                $idPengadaan
            ]);
        }

        $pdo->commit();

        $_SESSION['pesan_pengadaan'] =
            'Pengadaan berhasil disimpan dengan ID ' . $idPengadaan;

        header('Location: data_pengadaan.php');
        exit;

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        if ($e instanceof RuntimeException) {
            $pesanError = $e->getMessage();
        } else {
            error_log('Tambah pengadaan: ' . $e->getMessage());
            $pesanError =
                'Pengadaan gagal disimpan. Periksa pesan error PHP dan database.';
        }
    }
}

if (empty($barangTerpilih)) {
    $barangTerpilih = [''];
    $jumlahTerpilih = [1];
}

function h($nilai)
{
    return htmlspecialchars((string) $nilai, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Pengadaan - ATK STORE</title>
    <link rel="stylesheet" href="assets/style.css?v=103">

    <style>
        .pengadaan-container {
            max-width: 1100px;
            margin: 0 auto;
        }

        .form-card {
            background: #fff;
            padding: 24px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(12,27,72,.06);
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label,
        .detail-row label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #24324b;
        }

        .form-group select,
        .form-group input,
        .detail-row select,
        .detail-row input {
            width: 100%;
            box-sizing: border-box;
            padding: 11px 12px;
            border: 1px solid #d7dfeb;
            border-radius: 7px;
            background: #fff;
        }

        .detail-row {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 14px;
            padding: 16px 0;
            border-bottom: 1px solid #e8edf5;
        }

        .detail-row:last-child {
            border-bottom: none;
        }

        .btn-tambah,
        .btn-simpan,
        .btn-kembali {
            display: inline-block;
            padding: 11px 16px;
            border: 0;
            border-radius: 7px;
            text-decoration: none;
            cursor: pointer;
            font-weight: 600;
        }

        .btn-tambah {
            margin-top: 14px;
            background: #e8f1ff;
            color: #174a91;
        }

        .btn-simpan {
            background: #1e407b;
            color: #fff;
        }

        .btn-kembali {
            background: #edf1f7;
            color: #24324b;
        }

        .pesan-error {
            background: #fee2e2;
            color: #991b1b;
            padding: 12px 16px;
            border-radius: 7px;
            margin-bottom: 18px;
        }

        .ringkasan {
            background: #f5f8fd;
            border-radius: 8px;
            padding: 16px;
            margin-top: 22px;
        }

        .ringkasan p {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            margin: 10px 0;
        }

        .ringkasan .total {
            border-top: 1px solid #d7dfeb;
            padding-top: 12px;
            font-size: 18px;
            font-weight: 700;
        }

        .aksi-form {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 22px;
        }

        @media (max-width: 600px) {
            .form-card {
                padding: 16px;
            }

            .detail-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

<?php
$halamanAktif = 'pengadaan';
require 'includes/sidebar.php';
?>

<main class="main-content">
    <div class="pengadaan-container">
        <h1>Tambah Pengadaan</h1>
        <p>Masukkan vendor dan barang yang akan dipesan.</p>

        <?php if ($pesanError !== ''): ?>
            <div class="pesan-error"><?= h($pesanError) ?></div>
        <?php endif; ?>

        <form method="POST" id="formPengadaan">
            <section class="form-card">
                <h2>Informasi Pengadaan</h2>

                <div class="form-group">
                    <label for="vendor_idvendor">Vendor</label>
                    <select
                        name="vendor_idvendor"
                        id="vendor_idvendor"
                        required
                    >
                        <option value="">-- Pilih Vendor --</option>

                        <?php foreach ($daftarVendor as $vendor): ?>
                            <option
                                value="<?= (int) $vendor['idvendor'] ?>"
                                <?= (string) $vendorTerpilih ===
                                    (string) $vendor['idvendor']
                                    ? 'selected' : '' ?>
                            >
                                <?= h($vendor['nama_vendor']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </section>

            <section class="form-card">
                <h2>Detail Barang</h2>

                <div id="daftarDetail">
                    <?php foreach ($barangTerpilih as $i => $idDipilih): ?>
                        <div class="detail-row">
                            <div>
                                <label>Barang</label>
                                <select
                                    name="idbarang[]"
                                    class="pilihan-barang"
                                    required
                                >
                                    <option value="">-- Pilih Barang --</option>

                                    <?php foreach ($daftarBarang as $barang): ?>
                                        <option
                                            value="<?= (int) $barang['idbarang'] ?>"
                                            data-harga="<?= (int) $barang['harga'] ?>"
                                            <?= (string) $idDipilih ===
                                                (string) $barang['idbarang']
                                                ? 'selected' : '' ?>
                                        >
                                            <?= h($barang['nama']) ?>
                                            (<?= h($barang['nama_satuan'] ?? '-') ?>)
                                            - Rp <?= number_format(
                                                (int) $barang['harga'],
                                                0, ',', '.'
                                            ) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div>
                                <label>Jumlah</label>
                                <input
                                    type="number"
                                    name="jumlah[]"
                                    class="jumlah-barang"
                                    min="1"
                                    step="1"
                                    value="<?= (int) ($jumlahTerpilih[$i] ?? 1) ?>"
                                    required
                                >
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <button
                    type="button"
                    class="btn-tambah"
                    id="btnTambahBarang"
                >
                    + Tambah Baris Barang
                </button>

                <div class="form-group" style="margin-top:24px">
                    <label for="ppn_persen">PPN (%)</label>
                    <input
                        type="number"
                        name="ppn_persen"
                        id="ppn_persen"
                        min="0"
                        max="100"
                        step="0.01"
                        value="<?= h($ppnPersen) ?>"
                        required
                    >
                </div>

                <div class="ringkasan">
                    <p>
                        <span>Subtotal</span>
                        <strong id="tampilanSubtotal">Rp 0</strong>
                    </p>
                    <p>
                        <span>PPN</span>
                        <strong id="tampilanPpn">Rp 0</strong>
                    </p>
                    <p class="total">
                        <span>Total Pengadaan</span>
                        <strong id="tampilanTotal">Rp 0</strong>
                    </p>
                </div>

                <div class="aksi-form">
                    <a href="data_pengadaan.php" class="btn-kembali">
                        Kembali
                    </a>
                    <button type="submit" class="btn-simpan">
                        Simpan Pengadaan
                    </button>
                </div>
            </section>
        </form>
    </div>
</main>

<script>
const daftarDetail = document.getElementById('daftarDetail');
const tombolTambah = document.getElementById('btnTambahBarang');
const inputPpn = document.getElementById('ppn_persen');

function formatRupiah(nilai) {
    return 'Rp ' + Math.round(nilai).toLocaleString('id-ID');
}

function hitungTotal() {
    let subtotal = 0;

    document.querySelectorAll('.detail-row').forEach(function(baris) {
        const select = baris.querySelector('.pilihan-barang');
        const jumlahInput = baris.querySelector('.jumlah-barang');
        const opsi = select.options[select.selectedIndex];

        const harga = opsi && opsi.dataset.harga
            ? Number(opsi.dataset.harga)
            : 0;

        const jumlah = Math.max(0, Number(jumlahInput.value) || 0);
        subtotal += harga * jumlah;
    });

    const persen = Math.max(0, Number(inputPpn.value) || 0);
    const ppn = Math.round(subtotal * persen / 100);
    const total = subtotal + ppn;

    document.getElementById('tampilanSubtotal').textContent =
        formatRupiah(subtotal);

    document.getElementById('tampilanPpn').textContent =
        formatRupiah(ppn);

    document.getElementById('tampilanTotal').textContent =
        formatRupiah(total);
}

function perbaruiPilihanBarang() {
    const semuaSelect = document.querySelectorAll('.pilihan-barang');
    const pilihanTerpakai = Array.from(semuaSelect)
        .map(select => select.value)
        .filter(value => value !== '');

    semuaSelect.forEach(function(select) {
        Array.from(select.options).forEach(function(opsi) {
            if (opsi.value === '') {
                return;
            }

            opsi.disabled =
                pilihanTerpakai.includes(opsi.value) &&
                opsi.value !== select.value;
        });
    });
}

function pasangEvent(baris) {
    baris.querySelector('.pilihan-barang').addEventListener(
        'change',
        function() {
            perbaruiPilihanBarang();
            hitungTotal();
        }
    );

    baris.querySelector('.jumlah-barang').addEventListener(
        'input',
        hitungTotal
    );
}

document.querySelectorAll('.detail-row').forEach(pasangEvent);

tombolTambah.addEventListener('click', function() {
    const barisAwal = document.querySelector('.detail-row');
    const barisBaru = barisAwal.cloneNode(true);

    barisBaru.querySelector('.pilihan-barang').selectedIndex = 0;
    barisBaru.querySelector('.jumlah-barang').value = 1;

    daftarDetail.appendChild(barisBaru);

    pasangEvent(barisBaru);
    perbaruiPilihanBarang();
    hitungTotal();
});

inputPpn.addEventListener('input', hitungTotal);

document.getElementById('formPengadaan').addEventListener(
    'submit',
    function(event) {
        const pilihan = Array.from(
            document.querySelectorAll('.pilihan-barang')
        ).map(select => select.value);

        if (pilihan.some(id => id === '')) {
            event.preventDefault();
            alert('Silakan pilih barang pada setiap baris.');
            return;
        }

        if (new Set(pilihan).size !== pilihan.length) {
            event.preventDefault();
            alert('Barang yang sama tidak boleh dipilih dua kali.');
        }
    }
);

perbaruiPilihanBarang();
hitungTotal();
</script>

</body>
</html>
