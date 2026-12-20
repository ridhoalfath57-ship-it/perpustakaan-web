<?php
require_once __DIR__ . '/../config/helpers.php';
if (!empty($_SESSION['user'])) arahkan('pages/dashboard.php');

$error = [];
$nama = $username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $nama     = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $ulang    = $_POST['ulang'] ?? '';

    if ($nama === '' || strlen($nama) > 100) $error[] = 'Nama wajib diisi';
    if (!preg_match('/^[a-zA-Z0-9_]{4,30}$/', $username)) $error[] = 'Username 4-30 karakter: huruf, angka, atau garis bawah.';
    if (strlen($password) < 6) $error[] = 'Password minimal 6 karakter.';
    if ($password !== $ulang) $error[] = 'Konfirmasi password tidak sama.';

    if (!$error) {
        $cek = $pdo->prepare('SELECT id FROM users WHERE username = ?');
        $cek->execute([$username]);
        if ($cek->fetch()) {
            $error[] = 'Username sudah terpakai.';
        } else {
            $ins = $pdo->prepare('INSERT INTO users (nama, username, password, role) VALUES (?, ?, ?, "petugas")');
            $ins->execute([$nama, $username, password_hash($password, PASSWORD_DEFAULT)]);
            flash('sukses', 'Akun berhasil dibuat. Silakan masuk.');
            arahkan('auth/login.php');
        }
    }
}
$judul = 'Daftar';
require __DIR__ . '/../includes/header.php';
?>
<section class="kartu form-auth">
    <h1>Buat akun petugas</h1>
    <?php foreach ($error as $er): ?><div class="pesan gagal"><?= e($er) ?></div><?php endforeach; ?>
    <form method="post">
        <?= csrf_field() ?>
        <label>Nama lengkap <input type="text" name="nama" value="<?= e($nama) ?>" required></label>
        <label>Username <input type="text" name="username" value="<?= e($username) ?>" required></label>
        <label>Password <input type="password" name="password" required></label>
        <label>Ulangi password <input type="password" name="ulang" required></label>
        <button class="tombol" type="submit">Daftar</button>
    </form>
    <p class="catatan">Sudah punya akun? <a href="login.php">Masuk</a></p>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
