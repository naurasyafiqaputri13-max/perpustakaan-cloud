-- =====================================================
-- db_perpustakaan.sql
-- Sistem Informasi Peminjaman Perpustakaan Berbasis Cloud
-- Kelompok 5 | Divisi Database: Mar'atul Mukarromah
-- Sesuai ERD & Panduan Kesepakatan (tabel: users, books, transactions)
-- Bisa dijalankan di MySQL lokal (XAMPP) maupun Cloud SQL
-- =====================================================

CREATE DATABASE IF NOT EXISTS db_perpustakaan
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE db_perpustakaan;

-- Hapus tabel lama (urutan: anak dulu, baru induk) supaya script bisa dijalankan ulang
DROP TABLE IF EXISTS transactions;
DROP TABLE IF EXISTS books;
DROP TABLE IF EXISTS users;

-- -----------------------------------------------------
-- Tabel users : akun mahasiswa & admin
-- -----------------------------------------------------
CREATE TABLE users (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  nim         VARCHAR(20)  NOT NULL UNIQUE,
  nama        VARCHAR(100) NOT NULL,
  email       VARCHAR(100) NOT NULL UNIQUE,
  password    VARCHAR(255) NOT NULL,              -- hasil password_hash()
  role        ENUM('mahasiswa','admin') NOT NULL DEFAULT 'mahasiswa',
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Tabel books : data buku
-- -----------------------------------------------------
CREATE TABLE books (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  judul         VARCHAR(150) NOT NULL,
  penulis       VARCHAR(100) NOT NULL,
  penerbit      VARCHAR(100) NOT NULL,
  tahun_terbit  YEAR NOT NULL,
  deskripsi     TEXT,
  stok          INT NOT NULL DEFAULT 0,
  cover         VARCHAR(255) DEFAULT NULL,        -- path gambar di Cloud Storage
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_stok_tidak_negatif CHECK (stok >= 0)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Tabel transactions : transaksi peminjaman (1 transaksi = 1 buku)
-- -----------------------------------------------------
CREATE TABLE transactions (
  id                 INT AUTO_INCREMENT PRIMARY KEY,
  user_id            INT NOT NULL,
  book_id            INT NOT NULL,
  tanggal_pengajuan  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  tanggal_pinjam     DATE DEFAULT NULL,           -- diisi saat disetujui
  tanggal_kembali    DATE DEFAULT NULL,           -- diisi saat dikembalikan
  status             ENUM('diajukan','disetujui','ditolak','dikembalikan')
                     NOT NULL DEFAULT 'diajukan',
  CONSTRAINT fk_trx_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_trx_book FOREIGN KEY (book_id) REFERENCES books(id)
) ENGINE=InnoDB;

-- =====================================================
-- DATA SAMPEL
-- =====================================================

-- Akun (password admin: admin123 | password mahasiswa: mahasiswa123)
INSERT INTO users (nim, nama, email, password, role) VALUES
('ADMIN001',     'Admin Perpustakaan', 'admin@perpus.test',
 '$2y$10$6g0cqcoT3AmGGxsQBVeG..TKtIdsQEWa1z/K33ZC2E82geI60Hrt.', 'admin'),
('244110601030', 'Mar''atul Mukarromah', 'maratul@mahasiswa.test',
 '$2y$10$drR7tz.VyDQwPB4B4TTTkuaYsBYy153lWhr1Mqqs4MiSnZxmAuit.', 'mahasiswa');

-- 8 buku dummy
INSERT INTO books (judul, penulis, penerbit, tahun_terbit, deskripsi, stok, cover) VALUES
('Pemrograman Web dengan PHP dan MySQL', 'Budi Raharjo', 'Informatika', 2020,
 'Panduan membuat aplikasi web dinamis menggunakan PHP Native dan MySQL.', 5, 'covers/php-mysql.jpg'),
('Basis Data: Konsep dan Implementasi', 'Fathansyah', 'Informatika', 2018,
 'Pengantar perancangan basis data, ERD, normalisasi, dan SQL.', 4, 'covers/basis-data.jpg'),
('Algoritma dan Struktur Data', 'Rinaldi Munir', 'Informatika', 2016,
 'Dasar algoritma dan struktur data untuk mahasiswa informatika.', 3, 'covers/algoritma.jpg'),
('Jaringan Komputer', 'Andrew S. Tanenbaum', 'Pearson', 2011,
 'Konsep dasar jaringan komputer dan protokol.', 2, 'covers/jaringan.jpg'),
('Cloud Computing: Konsep dan Praktik', 'Thomas Erl', 'Prentice Hall', 2013,
 'Pengenalan cloud computing, model layanan, dan arsitektur.', 6, 'covers/cloud.jpg'),
('Rekayasa Perangkat Lunak', 'Roger S. Pressman', 'Andi', 2015,
 'Pendekatan praktisi dalam pengembangan perangkat lunak.', 3, 'covers/rpl.jpg'),
('HTML, CSS, dan JavaScript untuk Pemula', 'Jubilee Enterprise', 'Elex Media', 2019,
 'Belajar membuat tampilan web responsif dari dasar.', 5, 'covers/html-css-js.jpg'),
('Sistem Operasi', 'Abraham Silberschatz', 'Wiley', 2018,
 'Konsep sistem operasi: proses, memori, dan penyimpanan.', 1, 'covers/sistem-operasi.jpg');

-- Contoh transaksi (supaya tabel transactions ada isinya)
INSERT INTO transactions (user_id, book_id, tanggal_pengajuan, tanggal_pinjam, tanggal_kembali, status) VALUES
(2, 1, NOW(), NULL,         NULL,         'diajukan'),
(2, 2, NOW(), CURDATE(),    NULL,         'disetujui'),
(2, 3, NOW(), NULL,         NULL,         'ditolak'),
(2, 5, NOW(), CURDATE(),    CURDATE(),    'dikembalikan');

-- =====================================================
-- QUERY PENGECEKAN (jalankan manual setelah import)
-- =====================================================
-- SHOW TABLES;
-- SELECT COUNT(*) AS jumlah_buku FROM books;
-- SELECT t.id, u.nama, b.judul, t.status
--   FROM transactions t
--   JOIN users u ON u.id = t.user_id
--   JOIN books b ON b.id = t.book_id;
