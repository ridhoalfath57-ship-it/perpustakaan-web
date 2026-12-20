<?php
// Konfigurasi koneksi database (sesuaikan dengan XAMPP/Laragon Anda)
$DB_HOST = 'localhost';
$DB_NAME = 'db_perpustakaan';
$DB_USER = 'root';
$DB_PASS = '';

try {
    $pdo = new PDO(
        "mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $ex) {
    die('Koneksi database gagal. Pastikan MySQL aktif dan database sudah diimpor (database.sql).');
}

// Alamat dasar proyek, dideteksi otomatis (contoh: /perpustakaan-web)
$docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']));
$proyek  = str_replace('\\', '/', dirname(__DIR__));
define('BASE_URL', rtrim(str_replace($docRoot, '', $proyek), '/'));
