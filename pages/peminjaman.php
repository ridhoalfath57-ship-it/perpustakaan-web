<?php
require_once __DIR__ . '/../config/helpers.php';
wajib_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $aksi = $_POST['aksi'] ?? '';
    $id   = (int) ($_POST['id'] ?? 0);

    try {
        if ($aksi === 'pinjam') {
            $buku_id    = (int) ($_POST['buku_id'] ?? 0);
            $anggota_id = (int) ($_POST['anggota_id'] ?? 0);
            $lama       = max(1, min(30, (int) ($_POST['lama'] ?? 7)));

            $pdo->beginTransaction();
            // Kurangi stok hanya jika masih tersedia
            $kurang = $pdo->prepare('UPDATE buku SET stok = stok - 1 WHERE id = ? AND stok > 0');
            $kurang->execute([$buku_id]);
            if ($kurang->rowCount() === 0) {
                $pdo->rollBack();
                flash('gagal', 'Stok buku habis atau buku tidak ditemukan.');
            } else {
                $pdo->prepare('INSERT INTO peminjaman (buku_id, anggota_id, tgl_pinjam, tgl_jatuh_tempo) VALUES (?, ?, CURDATE(), DATE_ADD(CURDATE(), INTERVAL ? DAY))')
                    ->execute([$buku_id, $anggota_id, $lama]);
                $pdo->commit();
                flash('sukses', 'Peminjaman dicatat. Jatuh tempo ' . $lama . ' hari lagi.');
            }
        } elseif ($aksi === 'kembali') {
            $pdo->beginTransaction();
            $upd = $pdo->prepare("UPDATE peminjaman SET status = 'Dikembalikan', tgl_kembali = CURDATE() WHERE id = ? AND status = 'Dipinjam'");
            $upd->execute([$id]);
            if ($upd->rowCount()) {
                $pdo->prepare('UPDATE buku SET stok = stok + 1 WHERE id = (SELECT buku_id FROM (SELECT buku_id FROM peminjaman WHERE id = ?) AS t)')->execute([$id]);
                flash('sukses', 'Buku dikembalikan.');
            }
            $pdo->commit();
        } elseif ($aksi === 'hapus') {
            $pdo->beginTransaction();
            $s = $pdo->prepare('SELECT buku_id, status FROM peminjaman WHERE id = ?');
            $s->execute([$id]);
            if ($r = $s->fetch()) {
                if ($r['status'] === 'Dipinjam') {
                    $pdo->prepare('UPDATE buku SET stok = stok + 1 WHERE id = ?')->execute([$r['buku_id']]);
                }
                $pdo->prepare('DELETE FROM peminjaman WHERE id = ?')->execute([$id]);
                flash('sukses', 'Catatan peminjaman dihapus.');
            }
            $pdo->commit();
        }
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash('gagal', 'Terjadi kesalahan pada database.');
    }
    arahkan('pages/peminjaman.php');
}

$status = $_GET['status'] ?? '';
$q      = trim($_GET['q'] ?? '');
$sql = 'SELECT p.*, b.judul, a.nama, a.nim
        FROM peminjaman p
        JOIN buku b ON b.id = p.buku_id
        JOIN anggota a ON a.id = p.anggota_id
        WHERE (b.judul LIKE ? OR a.nama LIKE ?)';
$par = ["%$q%", "%$q%"];
if (in_array($status, ['Dipinjam', 'Dikembalikan'], true)) {
    $sql .= ' AND p.status = ?';
    $par[] = $status;
}
$sql .= ' ORDER BY p.status ASC, p.tgl_jatuh_tempo ASC, p.id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($par);
$daftar = $stmt->fetchAll();

$pilihBuku    = $pdo->query('SELECT id, judul, stok FROM buku WHERE stok > 0 ORDER BY judul')->fetchAll();
$pilihAnggota = $pdo->query('SELECT id, nama, nim FROM anggota ORDER BY nama')->fetchAll();

$judul = 'Peminjaman';
$aktif = 'peminjaman';
require __DIR__ . '/../includes/header.php';
?>
<h1>Peminjaman dan pengembalian</h1>

<section class="kartu">
    <h2>Catat peminjaman</h2>
    <?php if (!$pilihBuku || !$pilihAnggota): ?>
        <p class="kosong">Peminjaman butuh minimal satu buku bersetok dan satu anggota. Lengkapi dulu di menu <a href="buku.php">Buku</a> dan <a href="anggota.php">Anggota</a>.</p>
    <?php else: ?>
    <form method="post" class="grid-form">
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="pinjam">
        <label>Buku
            <select name="buku_id" required>
                <?php foreach ($pilihBuku as $b): ?><option value="<?= (int) $b['id'] ?>"><?= e($b['judul']) ?> (stok <?= (int) $b['stok'] ?>)</option><?php endforeach; ?>
            </select>
        </label>
        <label>Anggota
            <select name="anggota_id" required>
                <?php foreach ($pilihAnggota as $a): ?><option value="<?= (int) $a['id'] ?>"><?= e($a['nama']) ?> (<?= e($a['nim']) ?>)</option><?php endforeach; ?>
            </select>
        </label>
        <label>Lama pinjam (hari) <input type="number" name="lama" value="7" min="1" max="30" required></label>
        <div class="aksi"><button class="tombol" type="submit">Catat peminjaman</button></div>
    </form>
    <?php endif; ?>
</section>

<section class="kartu">
    <form class="cari" method="get" role="search">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari judul buku atau nama anggota" aria-label="Cari peminjaman">
        <select name="status" aria-label="Filter status">
            <option value="">Semua status</option>
            <option value="Dipinjam" <?= $status === 'Dipinjam' ? 'selected' : '' ?>>Dipinjam</option>
            <option value="Dikembalikan" <?= $status === 'Dikembalikan' ? 'selected' : '' ?>>Dikembalikan</option>
        </select>
        <button class="tombol" type="submit">Cari</button>
    </form>
    <div class="tabel-gulir">
    <table>
        <thead><tr><th>Buku</th><th>Peminjam</th><th>Pinjam</th><th>Jatuh tempo</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($daftar as $p):
            $telat = $p['status'] === 'Dipinjam' && $p['tgl_jatuh_tempo'] < date('Y-m-d'); ?>
            <tr class="<?= $p['status'] === 'Dipinjam' ? ($telat ? 'telat' : 'dipinjam') : 'kembali' ?>">
                <td><?= e($p['judul']) ?></td>
                <td><?= e($p['nama']) ?><br><small><?= e($p['nim']) ?></small></td>
                <td><?= tanggal($p['tgl_pinjam']) ?></td>
                <td><?= tanggal($p['tgl_jatuh_tempo']) ?></td>
                <td><?= $telat ? 'Terlambat' : e($p['status']) ?><?= $p['tgl_kembali'] ? '<br><small>Kembali ' . tanggal($p['tgl_kembali']) . '</small>' : '' ?></td>
                <td class="aksi">
                    <?php if ($p['status'] === 'Dipinjam'): ?>
                    <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="aksi" value="kembali">
                        <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                        <button class="tombol kecil" type="submit">Kembalikan</button>
                    </form>
                    <?php endif; ?>
                    <form method="post" onsubmit="return confirm('Hapus catatan ini?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="aksi" value="hapus">
                        <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                        <button class="tombol kecil bahaya" type="submit">Hapus</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$daftar): ?><tr><td colspan="6" class="kosong">Belum ada data peminjaman yang cocok.</td></tr><?php endif; ?>
        </tbody>
    </table>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
