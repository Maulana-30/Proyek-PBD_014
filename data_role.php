
<?php
session_start();

if (!isset($_SESSION['iduser'])) {
    header('Location: login.php');
    exit;
}

require 'config/database.php';

$halamanAktif = 'role';

$sql = "SELECT
            idrole,
            nama_role
        FROM v_data_role
        ORDER BY idrole ASC";

$daftarRole = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Data Role | ATK STORE</title>

    <link rel="stylesheet" href="assets/style.css?v=106">
</head>

<body>

<?php require 'includes/sidebar.php'; ?>

<main class="main-content">

    <header class="page-header">
        <div>
            <h1>Data Role</h1>
            <p>Daftar role atau hak akses pengguna sistem.</p>
        </div>

        <a href="tambah_role.php" class="btn btn-primary">
            + Tambah Role
        </a>
    </header>

    <?php if (!empty($_SESSION['pesan_role'])): ?>
        <div class="alert alert-success">
            <?= htmlspecialchars(
                $_SESSION['pesan_role'],
                ENT_QUOTES,
                'UTF-8'
            ) ?>
        </div>

        <?php unset($_SESSION['pesan_role']); ?>
    <?php endif; ?>

    <section class="card">

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>ID Role</th>
                        <th>Nama Role</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (count($daftarRole) > 0): ?>

                        <?php foreach ($daftarRole as $i => $role): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>

                                <td>
                                    <?= (int) $role['idrole'] ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $role['nama_role'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <div class="action-buttons">
                                        <a
                                            href="edit_role.php?id=<?= (int) $role['idrole'] ?>"
                                            class="btn btn-edit"
                                        >
                                            Edit
                                        </a>

                                        <form
                                            action="hapus_role.php"
                                            method="POST"
                                            onsubmit="return confirm('Yakin ingin menghapus role ini?');"
                                            style="display:inline"
                                        >
                                            <input
                                                type="hidden"
                                                name="idrole"
                                                value="<?= (int) $role['idrole'] ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="btn btn-hapus"
                                            >
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="empty-state">
                                Belum ada data role.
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
