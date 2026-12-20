<?php
require_once __DIR__ . '/../config/helpers.php';
wajib_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $aksi    = $_POST['aksi'] ?? '';
    $id      = (int) ($_POST['id'] ?? 0);
    $nama    = trim($_POST['nama'] ?? '');
    $nim     = trim($_POST['nim'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $telepon = trim($_POST['telepon'] ?? '');

    try {
        if ($aksi === 'hapus') {
            $pdo->prepare('DELETE FROM anggota WHERE id = ?')->execute([$id]);
            flash('sukses', 'Anggota dihapus.');
        } elseif ($nama === '' || !preg_match('/^[0-9]{5,20}$/', $nim)) {
            flash('gagal', 'Nama wajib diisi dan NIM berupa angka (5-20 digit).');
        } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('gagal', 'Format email tidak valid.');
        } elseif ($aksi === 'tambah') {
            $pdo->prepare('INSERT INTO anggota (nama, nim, email, telepon) VALUES (?,?,?,?)')
                ->execute([$nama, $nim, $email ?: null, $telepon ?: null]);
            flash('sukses', 'Anggota ditambahkan.');
        } elseif ($aksi === 'ubah') {
            $pdo->prepare('UPDATE anggota SET nama=?, nim=?, email=?, telepon=? WHERE id=?')
                ->execute([$nama, $nim, $email ?: null, $telepon ?: null, $id]);
            flash('sukses', 'Data anggota diperbarui.');
        }
    } catch (PDOException $ex) {
        $kode = $ex->errorInfo[1] ?? 0;
        if ($kode == 1451) flash('gagal', 'Anggota tidak bisa dihapus karena punya riwayat peminjaman.');
        elseif ($kode == 1062) flash('gagal', 'NIM sudah terdaftar.');
        else flash('gagal', 'Terjadi kesalahan pada database.');
    }
    arahkan('pages/anggota.php');
}

$edit = null;
if (isset($_GET['edit'])) {
    $s = $pdo->prepare('SELECT * FROM anggota WHERE id = ?');
    $s->execute([(int) $_GET['edit']]);
    $edit = $s->fetch();
}
$q = trim($_GET['q'] ?? '');
$stmt = $pdo->prepare('SELECT * FROM anggota WHERE nama LIKE ? OR nim LIKE ? ORDER BY nama');
$stmt->execute(["%$q%", "%$q%"]);
$daftar = $stmt->fetchAll();

$judul = 'Anggota';
$aktif = 'anggota';
require __DIR__ . '/../includes/header.php';
?>
<h1>Anggota perpustakaan</h1>
<div class="dua-kolom">
    <section class="kartu">
        <h2><?= $edit ? 'Ubah anggota' : 'Tambah anggota' ?></h2>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="<?= $edit ? 'ubah' : 'tambah' ?>">
            <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
            <label>Nama <input type="text" name="nama" value="<?= e($edit['nama'] ?? '') ?>" maxlength="100" required></label>
            <label>NIM <input type="text" name="nim" value="<?= e($edit['nim'] ?? '') ?>" inputmode="numeric" maxlength="20" required></label>
            <label>Email <input type="email" name="email" value="<?= e($edit['email'] ?? '') ?>" maxlength="100"></label>
            <label>Telepon <input type="tel" name="telepon" value="<?= e($edit['telepon'] ?? '') ?>" maxlength="20"></label>
            <div class="aksi">
                <button class="tombol" type="submit">Simpan anggota</button>
                <?php if ($edit): ?><a class="tombol sekunder" href="anggota.php">Batal</a><?php endif; ?>
            </div>
        </form>
    </section>
    <section class="kartu">
        <form class="cari" method="get" role="search">
            <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari nama atau NIM" aria-label="Cari anggota">
            <button class="tombol" type="submit">Cari</button>
        </form>
        <div class="tabel-gulir">
        <table>
            <thead><tr><th>Nama</th><th>NIM</th><th>Kontak</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($daftar as $a): ?>
                <tr>
                    <td><?= e($a['nama']) ?></td>
                    <td><?= e($a['nim']) ?></td>
                    <td><?= e($a['email'] ?: '-') ?><br><small><?= e($a['telepon'] ?: '') ?></small></td>
                    <td class="aksi">
                        <a class="tombol kecil sekunder" href="?edit=<?= (int) $a['id'] ?>">Ubah</a>
                        <form method="post" onsubmit="return confirm('Hapus anggota ini?')">
                            <?= csrf_field() ?>
                            <input type="hidden" name="aksi" value="hapus">
                            <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                            <button class="tombol kecil bahaya" type="submit">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$daftar): ?><tr><td colspan="4" class="kosong">Anggota tidak ditemukan.</td></tr><?php endif; ?>
            </tbody>
        </table>
        </div>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
