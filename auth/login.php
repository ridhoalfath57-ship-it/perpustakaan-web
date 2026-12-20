<?php
require_once __DIR__ . '/../config/helpers.php';
if (!empty($_SESSION['user'])) arahkan('pages/dashboard.php');

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare('SELECT id, nama, username, password, role FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => $user['id'], 'nama' => $user['nama'],
            'username' => $user['username'], 'role' => $user['role'],
        ];
        arahkan('pages/dashboard.php');
    }
    $error = 'Username atau password salah.';
}
$judul = 'Masuk';
require __DIR__ . '/../includes/header.php';
?>
<section class="kartu form-auth">
    <h1>Masuk</h1>
    <?php if ($error): ?><div class="pesan gagal"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
        <?= csrf_field() ?>
        <label>Username <input type="text" name="username" value="<?= e($username) ?>" required autofocus></label>
        <label>Password <input type="password" name="password" required></label>
        <button class="tombol" type="submit">Masuk</button>
    </form>
    <p class="catatan">Belum punya akun? <a href="register.php">Daftar</a></p>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
