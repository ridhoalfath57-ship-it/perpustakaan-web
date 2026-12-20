-- Database Perpustakaan Sederhana
CREATE DATABASE IF NOT EXISTS db_perpustakaan CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_perpustakaan;

DROP TABLE IF EXISTS peminjaman;
DROP TABLE IF EXISTS buku;
DROP TABLE IF EXISTS kategori;
DROP TABLE IF EXISTS anggota;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    username VARCHAR(30) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','petugas') NOT NULL DEFAULT 'petugas',
    dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE kategori (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE buku (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kategori_id INT NOT NULL,
    judul VARCHAR(150) NOT NULL,
    penulis VARCHAR(100) NOT NULL,
    penerbit VARCHAR(100) DEFAULT NULL,
    tahun YEAR DEFAULT NULL,
    stok INT NOT NULL DEFAULT 1,
    sampul VARCHAR(255) DEFAULT NULL,
    FOREIGN KEY (kategori_id) REFERENCES kategori(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE anggota (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    nim VARCHAR(20) NOT NULL UNIQUE,
    email VARCHAR(100) DEFAULT NULL,
    telepon VARCHAR(20) DEFAULT NULL
) ENGINE=InnoDB;

CREATE TABLE peminjaman (
    id INT AUTO_INCREMENT PRIMARY KEY,
    buku_id INT NOT NULL,
    anggota_id INT NOT NULL,
    tgl_pinjam DATE NOT NULL,
    tgl_jatuh_tempo DATE NOT NULL,
    tgl_kembali DATE DEFAULT NULL,
    status ENUM('Dipinjam','Dikembalikan') NOT NULL DEFAULT 'Dipinjam',
    FOREIGN KEY (buku_id) REFERENCES buku(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (anggota_id) REFERENCES anggota(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Akun demo: username admin, password admin123
INSERT INTO users (nama, username, password, role) VALUES
('Administrator', 'admin', '$2y$10$fiwbb6nj6cNYmyK1/0B/NuhzW1vn5gzOg5xIOzV2Wf89s6g8NvaTu', 'admin');

INSERT INTO kategori (nama) VALUES ('Pemrograman'), ('Basis Data'), ('Jaringan'), ('Fiksi'), ('Sains');

INSERT INTO buku (kategori_id, judul, penulis, penerbit, tahun, stok) VALUES
(1, 'Dasar-Dasar Pemrograman Web', 'Andi Pratama', 'Informatika', 2021, 4),
(1, 'PHP dan MySQL untuk Pemula', 'Siti Rahma', 'Elex Media', 2020, 3),
(2, 'Perancangan Basis Data', 'Budi Santoso', 'Andi Offset', 2019, 2),
(3, 'Jaringan Komputer Modern', 'Dewi Lestari', 'Graha Ilmu', 2022, 2),
(4, 'Laskar Pelangi', 'Andrea Hirata', 'Bentang', 2005, 5),
(5, 'Kosmos', 'Carl Sagan', 'Gramedia', 2017, 1);

INSERT INTO anggota (nama, nim, email, telepon) VALUES
('Ridho Surya Protano', '2511102441161', 'ridho@example.com', '081200000001'),
('Ikhsan Maulana', '2511102441162', 'ikhsan@example.com', '081200000002');
