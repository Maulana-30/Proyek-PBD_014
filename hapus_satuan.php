
<?php
session_start();
if (!isset($_SESSION['iduser'])) {
    header('Location: login.php'); exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: data_satuan.php'); exit;
}
require 'config/database.php';

$id = filter_input(INPUT_POST, 'idsatuan', FILTER_VALIDATE_INT);

if (!$id) {
    $_SESSION['pesan_satuan'] = 'ID satuan tidak valid.';
} else {
    try {
        $stmt = $pdo->prepare("DELETE FROM satuan WHERE idsatuan = ?");
        $stmt->execute([$id]);
        $_SESSION['pesan_satuan'] = $stmt->rowCount()
            ? 'Satuan berhasil dihapus.'
            : 'Satuan tidak ditemukan.';
    } catch (PDOException $e) {
        $_SESSION['pesan_satuan'] =
            'Satuan tidak dapat dihapus karena masih digunakan oleh barang.';
    }
}

header('Location: data_satuan.php');
exit;
