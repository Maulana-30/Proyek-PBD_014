
<?php
session_start();

if (!isset($_SESSION['iduser'])) {
    header('Location: login.php');
    exit;
}

require 'config/database.php';

$halamanAktif = 'user';

$sql = "SELECT
            iduser,
            username,
            idrole,
            nama_role
        FROM v_data_user
        ORDER BY iduser ASC";

$daftarUser = $pdo->query($sql)->fetchAll();

$pesan = $_SESSION['pesan_user'] ?? '';
unset($_SESSION['pesan_user']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data User | ATK STORE</title>
    <link rel="stylesheet" href="assets/style.css?v=100">
</head>
<body>

<?php require 'includes/sidebar.php'; ?>

<main class="main-content">
    <header class="page-header">
        <div>
            <h1>Data User</h1>
            <p>Kelola akun pengguna dan hak akses sistem.</p>
        </div>

        <a href="tambah_user.php" class="btn btn-primary">
            <span class="plus">+</span> Tambah User
        </a>
    </header>

    <?php if ($pesan !== ''): ?>
        <div class="alert alert-success">
            <?= htmlspecialchars(
                $pesan,
                ENT_QUOTES,
                'UTF-8'
            ) ?>
        </div>
    <?php endif; ?>

    <section class="card">
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>ID User</th>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                <?php if (count($daftarUser) > 0): ?>
                    <?php foreach ($daftarUser as $i => $user): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>

                            <td>
                                <?= (int) $user['iduser'] ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $user['username'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $user['nama_role'] ?? '-',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </td>

                            <td>
                                <div class="action-buttons">
                                    <a
                                        href="edit_user.php?id=<?= (int) $user['iduser'] ?>"
                                        class="btn btn-edit">
                                        Edit
                                    </a>

                                    <?php if (
                                        (int) $user['iduser'] ===
                                        (int) $_SESSION['iduser']
                                    ): ?>
                                        <button
                                            type="button"
                                            class="btn btn-hapus"
                                            disabled>
                                            Hapus
                                        </button>
                                    <?php else: ?>
                                        <form
                                            action="hapus_user.php"
                                            method="POST"
                                            onsubmit="return confirm('Yakin ingin menghapus user ini?')">

                                            <input
                                                type="hidden"
                                                name="iduser"
                                                value="<?= (int) $user['iduser'] ?>">

                                            <button
                                                type="submit"
                                                class="btn btn-hapus">
                                                Hapus
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="empty-state">
                            Belum ada data user.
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
