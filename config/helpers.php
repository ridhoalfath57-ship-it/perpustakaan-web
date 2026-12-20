<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/koneksi.php';

// Mencegah XSS
function e($teks) {
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

function wajib_login() {
    if (empty($_SESSION['user'])) {
        header('Location: ' . BASE_URL . '/auth/login.php');
        exit;
    }
}

function arahkan($url) {
    header('Location: ' . BASE_URL . '/' . ltrim($url, '/'));
    exit;
}

// Pesan sekali tampil (flash message)
function flash($tipe = null, $pesan = null) {
    if ($tipe !== null) {
        $_SESSION['flash'] = ['tipe' => $tipe, 'pesan' => $pesan];
        return;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

// Token CSRF untuk semua form POST
function csrf_token() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field() {
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_cek() {
    $kirim = $_POST['csrf'] ?? '';
    if (!hash_equals($_SESSION['csrf'] ?? '', $kirim)) {
        http_response_code(419);
        die('Sesi formulir tidak valid. Kembali dan muat ulang halaman.');
    }
}

function tanggal($tgl) {
    return $tgl ? date('d M Y', strtotime($tgl)) : '-';
}
