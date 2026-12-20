<?php
require_once __DIR__ . '/../config/helpers.php';
$judul  = $judul ?? 'Perpustakaan';
$aktif  = $aktif ?? '';
$login  = !empty($_SESSION['user']);
$menu   = [
    'dashboard'  => ['Dashboard', '/pages/dashboard.php'],
    'buku'       => ['Buku', '/pages/buku.php'],
    'kategori'   => ['Kategori', '/pages/kategori.php'],
    'anggota'    => ['Anggota', '/pages/anggota.php'],
    'peminjaman' => ['Peminjaman', '/pages/peminjaman.php'],
];
$flash = flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul) ?> | Perpustakaan Sederhana</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
<header class="topbar">
    <a class="brand" href="<?= BASE_URL ?>/">Perpustakaan Sederhana</a>
    <?php if ($login): ?>
    <nav aria-label="Menu utama">
        <?php foreach ($menu as $kunci => [$label, $url]): ?>
            <a href="<?= BASE_URL . $url ?>" <?= $aktif === $kunci ? 'class="aktif"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
        <a class="keluar" href="<?= BASE_URL ?>/auth/logout.php">Keluar (<?= e($_SESSION['user']['username']) ?>)</a>
    </nav>
    <?php endif; ?>
</header>
<main class="konten">
<?php if ($flash): ?>
    <div class="pesan <?= e($flash['tipe']) ?>" role="status"><?= e($flash['pesan']) ?></div>
<?php endif; ?>
