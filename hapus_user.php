
<?php
session_start();
if (!isset($_SESSION['iduser'])) {
    header('Location: login.php'); exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: data_user.php'); exit;
}
require 'config/database.php';

$id = filter_input(INPUT_POST, 'iduser', FILTER_VALIDATE_INT);

if (!$id) {
    $_SESSION['pesan_user'] = 'ID user tidak valid.';
} elseif ((int)$id === (int)$_SESSION['iduser']) {
    $_SESSION['pesan_user'] = 'Akun yang sedang login tidak dapat dihapus.';
} else {
    try {
        $stmt = $pdo->prepare("DELETE FROM `user` WHERE iduser = ?");
        $stmt->execute([$id]);
        $_SESSION['pesan_user'] = $stmt->rowCount()
            ? 'User berhasil dihapus.'
            : 'User tidak ditemukan.';
    } catch (PDOException $e) {
        $_SESSION['pesan_user'] =
            'User tidak dapat dihapus karena masih terkait dengan data transaksi.';
    }
}

header('Location: data_user.php');
exit;
