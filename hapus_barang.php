
<?php
session_start();
if (!isset($_SESSION['iduser'])) {
    header('Location: login.php');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: data_barang.php');
    exit;
}
require 'config/database.php';

$id = filter_input(INPUT_POST, 'idbarang', FILTER_VALIDATE_INT);

if (!$id) {
    $_SESSION['pesan_barang'] = 'ID barang tidak valid.';
    header('Location: data_barang.php');
    exit;
}

try {
    $stmt = $pdo->prepare("DELETE FROM barang WHERE idbarang = ?");
    $stmt->execute([$id]);
    $_SESSION['pesan_barang'] = $stmt->rowCount()
        ? 'Barang berhasil dihapus.'
        : 'Barang tidak ditemukan.';
} catch (PDOException $e) {
    $_SESSION['pesan_barang'] =
        'Barang tidak dapat dihapus karena mungkin sudah digunakan dalam transaksi.';
}

header('Location: data_barang.php');
exit;
