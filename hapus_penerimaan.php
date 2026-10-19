
<?php
session_start();

if (!isset($_SESSION['iduser'])) {
    header('Location: login.php');
    exit;
}

require 'config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: data_penerimaan.php');
    exit;
}

$idpenerimaan = filter_input(
    INPUT_POST,
    'idpenerimaan',
    FILTER_VALIDATE_INT
);

if (!$idpenerimaan || $idpenerimaan < 1) {
    $_SESSION['pesan_penerimaan'] = 'ID penerimaan tidak valid.';
    header('Location: data_penerimaan.php');
    exit;
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        'SELECT idpenerimaan, status
         FROM penerimaan
         WHERE idpenerimaan = ?
         FOR UPDATE'
    );
    $stmt->execute([$idpenerimaan]);
    $penerimaan = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$penerimaan) {
        throw new RuntimeException('Data penerimaan tidak ditemukan.');
    }

    // Hanya penerimaan berstatus Menunggu yang boleh dihapus.
    if ((string) $penerimaan['status'] !== '0') {
        throw new RuntimeException(
            'Penerimaan tidak dapat dihapus karena statusnya bukan Menunggu.'
        );
    }

    // Cegah penghapusan jika penerimaan sudah digunakan dalam retur.
    $stmt = $pdo->prepare(
        'SELECT COUNT(*)
         FROM retur
         WHERE idpenerimaan = ?'
    );
    $stmt->execute([$idpenerimaan]);

    if ((int) $stmt->fetchColumn() > 0) {
        throw new RuntimeException(
            'Penerimaan tidak dapat dihapus karena sudah memiliki data retur.'
        );
    }

    // Pastikan tidak ada detail penerimaan yang digunakan dalam detail retur.
    $stmt = $pdo->prepare(
        'SELECT COUNT(*)
         FROM detail_retur dr
         INNER JOIN detail_penerimaan dp
             ON dp.iddetail_penerimaan = dr.iddetail_penerimaan
         WHERE dp.idpenerimaan = ?'
    );
    $stmt->execute([$idpenerimaan]);

    if ((int) $stmt->fetchColumn() > 0) {
        throw new RuntimeException(
            'Penerimaan tidak dapat dihapus karena detailnya digunakan dalam retur.'
        );
    }

    // Hapus detail terlebih dahulu untuk menjaga foreign key.
    $stmt = $pdo->prepare(
        'DELETE FROM detail_penerimaan WHERE idpenerimaan = ?'
    );
    $stmt->execute([$idpenerimaan]);

    // Hapus penerimaan setelah detailnya terhapus.
    $stmt = $pdo->prepare(
        'DELETE FROM penerimaan WHERE idpenerimaan = ?'
    );
    $stmt->execute([$idpenerimaan]);

    $pdo->commit();

    $_SESSION['pesan_penerimaan'] =
        'Data penerimaan berhasil dihapus.';
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    $_SESSION['pesan_penerimaan'] =
        $e instanceof RuntimeException
            ? $e->getMessage()
            : 'Penerimaan gagal dihapus. Periksa hubungan data dan stok terlebih dahulu.';
}

header('Location: data_penerimaan.php');
exit;
