<?php
require_once __DIR__ . '/../config/helpers.php';
wajib_login();

$q  = trim($_GET['q'] ?? '');
$kt = (int) ($_GET['kategori'] ?? 0);

// Pencarian (LIKE) dan filter kategori dengan prepared statement
$sql = 'SELECT b.*, k.nama AS kategori FROM buku b JOIN kategori k ON k.id = b.kategori_id WHERE 1=1';
$par = [];
if ($q !== '') {
    $sql .= ' AND (b.judul LIKE ? OR b.penulis LIKE ?)';
    $par[] = "%$q%";
    $par[] = "%$q%";
}
if ($kt > 0) {
    $sql .= ' AND b.kategori_id = ?';
    $par[] = $kt;
}
$sql .= ' ORDER BY b.judul';
$stmt = $pdo->prepare($sql);
$stmt->execute($par);
$daftar = $stmt->fetchAll();
$kategori = $pdo->query('SELECT id, nama FROM kategori ORDER BY nama')->fetchAll();

$judul = 'Buku';
$aktif = 'buku';
require __DIR__ . '/../includes/header.php';
?>
<div class="baris-judul">
    <h1>Koleksi buku</h1>
    <a class="tombol" href="buku_form.php">Tambah buku</a>
</div>

<form class="cari" method="get" role="search">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari judul atau penulis" aria-label="Cari buku">
    <select name="kategori" aria-label="Filter kategori">
        <option value="0">Semua kategori</option>
        <?php foreach ($kategori as $k): ?>
            <option value="<?= (int) $k['id'] ?>" <?= $kt === (int) $k['id'] ? 'selected' : '' ?>><?= e($k['nama']) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="tombol" type="submit">Cari</button>
    <?php if ($q !== '' || $kt): ?><a class="tombol sekunder" href="buku.php">Reset</a><?php endif; ?>
</form>

<section class="rak">
<?php foreach ($daftar as $b): ?>
    <article class="buku">
        <div class="sampul">
            <?php if ($b['sampul']): ?>
                <img src="<?= BASE_URL ?>/assets/uploads/<?= e($b['sampul']) ?>" alt="Sampul <?= e($b['judul']) ?>" loading="lazy">
            <?php else: ?>
                <span><?= e(mb_strtoupper(mb_substr($b['judul'], 0, 1))) ?></span>
            <?php endif; ?>
        </div>
        <div class="info">
            <h3><?= e($b['judul']) ?></h3>
            <p><?= e($b['penulis']) ?><?= $b['tahun'] ? ', ' . e($b['tahun']) : '' ?></p>
            <p class="label"><?= e($b['kategori']) ?></p>
            <p class="stok <?= $b['stok'] > 0 ? 'ada' : 'habis' ?>"><?= $b['stok'] > 0 ? 'Stok ' . (int) $b['stok'] : 'Stok habis' ?></p>
            <div class="aksi">
                <a class="tombol kecil sekunder" href="buku_form.php?id=<?= (int) $b['id'] ?>">Ubah</a>
                <form method="post" action="buku_hapus.php" onsubmit="return confirm('Hapus buku ini?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                    <button class="tombol kecil bahaya" type="submit">Hapus</button>
                </form>
            </div>
        </div>
    </article>
<?php endforeach; ?>
</section>
<?php if (!$daftar): ?>
    <p class="kosong kartu">Tidak ada buku yang cocok. Ubah kata kunci atau <a href="buku_form.php">tambah buku baru</a>.</p>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
