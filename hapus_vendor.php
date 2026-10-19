
<?php
session_start();
if (!isset($_SESSION['iduser'])) {
    header('Location: login.php'); exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: data_vendor.php'); exit;
}
require 'config/database.php';

$id = filter_input(INPUT_POST, 'idvendor', FILTER_VALIDATE_INT);

if (!$id) {
    $_SESSION['pesan_vendor'] = 'ID vendor tidak valid.';
} else {
    try {
        $stmt = $pdo->prepare("DELETE FROM vendor WHERE idvendor = ?");
        $stmt->execute([$id]);
        $_SESSION['pesan_vendor'] = $stmt->rowCount()
            ? 'Vendor berhasil dihapus.'
            : 'Vendor tidak ditemukan.';
    } catch (PDOException $e) {
        $_SESSION['pesan_vendor'] =
            'Vendor tidak dapat dihapus karena sudah terkait dengan transaksi.';
    }
}

header('Location: data_vendor.php');
exit;
