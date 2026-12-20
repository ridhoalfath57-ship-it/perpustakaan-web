<?php
require_once __DIR__ . '/../config/helpers.php';
wajib_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') arahkan('pages/buku.php');
csrf_cek();
$id = (int) ($_POST['id'] ?? 0);

$s = $pdo->prepare('SELECT sampul FROM buku WHERE id = ?');
$s->execute([$id]);
$buku = $s->fetch();

if ($buku) {
    try {
        $pdo->prepare('DELETE FROM buku WHERE id = ?')->execute([$id]);
        if ($buku['sampul']) @unlink(__DIR__ . '/../assets/uploads/' . $buku['sampul']);
        flash('sukses', 'Buku dihapus.');
    } catch (PDOException $ex) {
        flash('gagal', 'Buku tidak bisa dihapus karena masih punya riwayat peminjaman.');
    }
}
arahkan('pages/buku.php');
