<?php
require_once __DIR__ . '/../config/helpers.php';
wajib_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $aksi = $_POST['aksi'] ?? '';
    $id   = (int) ($_POST['id'] ?? 0);
    $nama = trim($_POST['nama'] ?? '');

    try {
        if ($aksi === 'hapus') {
            $pdo->prepare('DELETE FROM kategori WHERE id = ?')->execute([$id]);
            flash('sukses', 'Kategori dihapus.');
        } elseif ($nama === '' || strlen($nama) > 60) {
            flash('gagal', 'Nama kategori wajib diisi (maksimal 60 karakter).');
        } elseif ($aksi === 'tambah') {
            $pdo->prepare('INSERT INTO kategori (nama) VALUES (?)')->execute([$nama]);
            flash('sukses', 'Kategori ditambahkan.');
        } elseif ($aksi === 'ubah') {
            $pdo->prepare('UPDATE kategori SET nama = ? WHERE id = ?')->execute([$nama, $id]);
            flash('sukses', 'Kategori diperbarui.');
        }
    } catch (PDOException $ex) {
        $kode = $ex->errorInfo[1] ?? 0;
        if ($kode == 1451) flash('gagal', 'Kategori tidak bisa dihapus karena masih dipakai oleh buku.');
        elseif ($kode == 1062) flash('gagal', 'Nama kategori sudah ada.');
        else flash('gagal', 'Terjadi kesalahan pada database.');
    }
    arahkan('pages/kategori.php');
}

$edit = null;
if (isset($_GET['edit'])) {
    $s = $pdo->prepare('SELECT * FROM kategori WHERE id = ?');
    $s->execute([(int) $_GET['edit']]);
    $edit = $s->fetch();
}
$daftar = $pdo->query(
    'SELECT k.id, k.nama, COUNT(b.id) AS jumlah
     FROM kategori k LEFT JOIN buku b ON b.kategori_id = k.id
     GROUP BY k.id, k.nama ORDER BY k.nama'
)->fetchAll();

$judul = 'Kategori';
$aktif = 'kategori';
require __DIR__ . '/../includes/header.php';
?>
<h1>Kategori buku</h1>
<div class="dua-kolom">
    <section class="kartu">
        <h2><?= $edit ? 'Ubah kategori' : 'Tambah kategori' ?></h2>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="<?= $edit ? 'ubah' : 'tambah' ?>">
            <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
            <label>Nama kategori <input type="text" name="nama" value="<?= e($edit['nama'] ?? '') ?>" maxlength="60" required></label>
            <div class="aksi">
                <button class="tombol" type="submit">Simpan kategori</button>
                <?php if ($edit): ?><a class="tombol sekunder" href="kategori.php">Batal</a><?php endif; ?>
            </div>
        </form>
    </section>
    <section class="kartu">
        <h2>Daftar kategori</h2>
        <div class="tabel-gulir">
        <table>
            <thead><tr><th>Nama</th><th>Jumlah buku</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($daftar as $k): ?>
                <tr>
                    <td><?= e($k['nama']) ?></td>
                    <td><?= (int) $k['jumlah'] ?></td>
                    <td class="aksi">
                        <a class="tombol kecil sekunder" href="?edit=<?= (int) $k['id'] ?>">Ubah</a>
                        <form method="post" onsubmit="return confirm('Hapus kategori ini?')">
                            <?= csrf_field() ?>
                            <input type="hidden" name="aksi" value="hapus">
                            <input type="hidden" name="id" value="<?= (int) $k['id'] ?>">
                            <button class="tombol kecil bahaya" type="submit">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$daftar): ?><tr><td colspan="3" class="kosong">Belum ada kategori. Tambahkan satu di formulir sebelah.</td></tr><?php endif; ?>
            </tbody>
        </table>
        </div>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
