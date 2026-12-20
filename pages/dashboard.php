<?php
require_once __DIR__ . '/../config/helpers.php';
wajib_login();

$total_buku     = $pdo->query('SELECT COUNT(*) FROM buku')->fetchColumn();
$total_stok     = $pdo->query('SELECT COALESCE(SUM(stok),0) FROM buku')->fetchColumn();
$total_anggota  = $pdo->query('SELECT COUNT(*) FROM anggota')->fetchColumn();
$sedang_pinjam  = $pdo->query("SELECT COUNT(*) FROM peminjaman WHERE status = 'Dipinjam'")->fetchColumn();
$terlambat      = $pdo->query("SELECT COUNT(*) FROM peminjaman WHERE status = 'Dipinjam' AND tgl_jatuh_tempo < CURDATE()")->fetchColumn();

$terbaru = $pdo->query(
    'SELECT p.id, b.judul, a.nama, p.tgl_pinjam, p.tgl_jatuh_tempo, p.status
     FROM peminjaman p
     JOIN buku b ON b.id = p.buku_id
     JOIN anggota a ON a.id = p.anggota_id
     ORDER BY p.id DESC LIMIT 5'
)->fetchAll();

$judul = 'Dashboard';
$aktif = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>
<h1>Halo, <?= e($_SESSION['user']['nama']) ?></h1>

<section class="ringkasan" aria-label="Ringkasan">
    <div class="angka"><strong><?= (int) $total_buku ?></strong><span>judul buku</span></div>
    <div class="angka"><strong><?= (int) $total_stok ?></strong><span>eksemplar tersedia</span></div>
    <div class="angka"><strong><?= (int) $total_anggota ?></strong><span>anggota</span></div>
    <div class="angka"><strong><?= (int) $sedang_pinjam ?></strong><span>sedang dipinjam</span></div>
    <div class="angka <?= $terlambat ? 'peringatan' : '' ?>"><strong><?= (int) $terlambat ?></strong><span>lewat jatuh tempo</span></div>
</section>

<section class="kartu">
    <div class="baris-judul">
        <h2>Peminjaman terbaru</h2>
        <a class="tombol kecil" href="peminjaman.php">Catat peminjaman</a>
    </div>
    <div class="tabel-gulir">
    <table>
        <thead><tr><th>Buku</th><th>Peminjam</th><th>Pinjam</th><th>Jatuh tempo</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($terbaru as $r): ?>
            <tr class="<?= $r['status'] === 'Dipinjam' ? 'dipinjam' : 'kembali' ?>">
                <td><?= e($r['judul']) ?></td>
                <td><?= e($r['nama']) ?></td>
                <td><?= tanggal($r['tgl_pinjam']) ?></td>
                <td><?= tanggal($r['tgl_jatuh_tempo']) ?></td>
                <td><?= e($r['status']) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$terbaru): ?><tr><td colspan="5" class="kosong">Belum ada peminjaman. Catat peminjaman pertama dari menu Peminjaman.</td></tr><?php endif; ?>
        </tbody>
    </table>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
