<?php
require_once __DIR__ . '/../config/helpers.php';
wajib_login();

$id   = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$buku = ['kategori_id' => 0, 'judul' => '', 'penulis' => '', 'penerbit' => '', 'tahun' => '', 'stok' => 1, 'sampul' => null];

if ($id) {
    $s = $pdo->prepare('SELECT * FROM buku WHERE id = ?');
    $s->execute([$id]);
    $buku = $s->fetch();
    if (!$buku) { flash('gagal', 'Buku tidak ditemukan.'); arahkan('pages/buku.php'); }
}

$error = [];
const EKSTENSI_BOLEH = ['jpg', 'jpeg', 'png', 'webp'];
const MAKS_UKURAN    = 2 * 1024 * 1024; // 2 MB

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $buku['kategori_id'] = (int) ($_POST['kategori_id'] ?? 0);
    $buku['judul']       = trim($_POST['judul'] ?? '');
    $buku['penulis']     = trim($_POST['penulis'] ?? '');
    $buku['penerbit']    = trim($_POST['penerbit'] ?? '');
    $buku['tahun']       = trim($_POST['tahun'] ?? '');
    $buku['stok']        = (int) ($_POST['stok'] ?? 0);

    if (!$buku['kategori_id']) $error[] = 'Pilih kategori.';
    if ($buku['judul'] === '' || strlen($buku['judul']) > 150) $error[] = 'Judul wajib diisi (maksimal 150 karakter).';
    if ($buku['penulis'] === '' || strlen($buku['penulis']) > 100) $error[] = 'Penulis wajib diisi (maksimal 100 karakter).';
    if ($buku['tahun'] !== '' && !preg_match('/^(19|20)\d{2}$/', $buku['tahun'])) $error[] = 'Tahun terbit harus 4 digit (1900-2099).';
    if ($buku['stok'] < 0) $error[] = 'Stok tidak boleh negatif.';

    // Upload sampul (opsional) dengan validasi ekstensi, ukuran, dan isi file
    $namaBaru = null;
    if (!empty($_FILES['sampul']['name'])) {
        $f = $_FILES['sampul'];
        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        if ($f['error'] !== UPLOAD_ERR_OK) {
            $error[] = 'Upload gagal. Coba pilih file lain.';
        } elseif (!in_array($ext, EKSTENSI_BOLEH, true)) {
            $error[] = 'Sampul harus berformat JPG, PNG, atau WEBP.';
        } elseif ($f['size'] > MAKS_UKURAN) {
            $error[] = 'Ukuran sampul maksimal 2 MB.';
        } elseif (@getimagesize($f['tmp_name']) === false) {
            $error[] = 'File yang diunggah bukan gambar yang valid.';
        } else {
            $namaBaru = bin2hex(random_bytes(8)) . '.' . $ext;
        }
    }

    if (!$error) {
        if ($namaBaru) {
            move_uploaded_file($_FILES['sampul']['tmp_name'], __DIR__ . '/../assets/uploads/' . $namaBaru);
            if ($buku['sampul']) @unlink(__DIR__ . '/../assets/uploads/' . $buku['sampul']);
            $buku['sampul'] = $namaBaru;
        }
        $tahun = $buku['tahun'] === '' ? null : $buku['tahun'];
        if ($id) {
            $pdo->prepare('UPDATE buku SET kategori_id=?, judul=?, penulis=?, penerbit=?, tahun=?, stok=?, sampul=? WHERE id=?')
                ->execute([$buku['kategori_id'], $buku['judul'], $buku['penulis'], $buku['penerbit'] ?: null, $tahun, $buku['stok'], $buku['sampul'], $id]);
            flash('sukses', 'Data buku diperbarui.');
        } else {
            $pdo->prepare('INSERT INTO buku (kategori_id, judul, penulis, penerbit, tahun, stok, sampul) VALUES (?,?,?,?,?,?,?)')
                ->execute([$buku['kategori_id'], $buku['judul'], $buku['penulis'], $buku['penerbit'] ?: null, $tahun, $buku['stok'], $buku['sampul']]);
            flash('sukses', 'Buku ditambahkan.');
        }
        arahkan('pages/buku.php');
    }
}

$kategori = $pdo->query('SELECT id, nama FROM kategori ORDER BY nama')->fetchAll();
$judul = $id ? 'Ubah buku' : 'Tambah buku';
$aktif = 'buku';
require __DIR__ . '/../includes/header.php';
?>
<h1><?= e($judul) ?></h1>
<section class="kartu">
    <?php foreach ($error as $er): ?><div class="pesan gagal"><?= e($er) ?></div><?php endforeach; ?>
    <?php if (!$kategori): ?>
        <div class="pesan gagal">Belum ada kategori. <a href="kategori.php">Tambah kategori</a> terlebih dahulu.</div>
    <?php endif; ?>
    <form method="post" enctype="multipart/form-data" class="grid-form">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $id ?>">
        <label>Judul <input type="text" name="judul" value="<?= e($buku['judul']) ?>" maxlength="150" required></label>
        <label>Penulis <input type="text" name="penulis" value="<?= e($buku['penulis']) ?>" maxlength="100" required></label>
        <label>Kategori
            <select name="kategori_id" required>
                <option value="">Pilih kategori</option>
                <?php foreach ($kategori as $k): ?>
                    <option value="<?= (int) $k['id'] ?>" <?= (int) $buku['kategori_id'] === (int) $k['id'] ? 'selected' : '' ?>><?= e($k['nama']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Penerbit <input type="text" name="penerbit" value="<?= e($buku['penerbit']) ?>" maxlength="100"></label>
        <label>Tahun terbit <input type="text" name="tahun" value="<?= e($buku['tahun']) ?>" inputmode="numeric" maxlength="4"></label>
        <label>Stok <input type="number" name="stok" value="<?= (int) $buku['stok'] ?>" min="0" required></label>
        <label class="penuh">Sampul (JPG, PNG, WEBP; maks. 2 MB)
            <input type="file" name="sampul" accept=".jpg,.jpeg,.png,.webp,image/*">
        </label>
        <?php if ($buku['sampul']): ?>
            <p class="penuh catatan">Sampul saat ini: <img class="mini" src="<?= BASE_URL ?>/assets/uploads/<?= e($buku['sampul']) ?>" alt="Sampul saat ini"> Unggah file baru untuk menggantinya.</p>
        <?php endif; ?>
        <div class="aksi penuh">
            <button class="tombol" type="submit">Simpan buku</button>
            <a class="tombol sekunder" href="buku.php">Batal</a>
        </div>
    </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
