-- =====================================================================
-- Database  : db_peminjaman_lab
-- Proyek    : Sistem Informasi Peminjaman Ruangan & Alat Laboratorium
-- Mata Kuliah: Teknologi Web - Kelompok A
-- Cakupan   : Skema dari Subtahap 1.1 (tabel users) + data dummy.
--             Dipakai juga oleh Subtahap 1.2 (classes/Auth.php & User.php);
--             1.2 tidak menambah tabel/kolom baru.
--
-- Cara pakai:
--   1. Jalankan MySQL (Laragon/XAMPP).
--   2. Import file ini melalui phpMyAdmin, atau lewat terminal:
--      mysql -u root -p < db_peminjaman_lab.sql
--   3. Script aman dijalankan berulang (tidak menduplikasi data dummy).
--
-- Akun dummy untuk pengujian:
--   - Laboran  : laboran@simlab.test  / laboran123
--   - Peminjam : peminjam@simlab.test / peminjam123
-- =====================================================================

SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS db_peminjaman_lab
    DEFAULT CHARACTER SET utf8mb4
    DEFAULT COLLATE utf8mb4_unicode_ci;

USE db_peminjaman_lab;

-- ---------------------------------------------------------------------
-- Tabel users
-- Menyimpan akun, role, dan status untuk autentikasi berbasis session.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nrp_nip    VARCHAR(20)  NOT NULL,
    nama       VARCHAR(100) NOT NULL,
    email      VARCHAR(100) NOT NULL,
    password   VARCHAR(255) NOT NULL, -- hash bcrypt dari password_hash()
    role       ENUM('laboran', 'peminjam') NOT NULL DEFAULT 'peminjam',
    status     ENUM('aktif', 'nonaktif')   NOT NULL DEFAULT 'aktif',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
               ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_nrp_nip (nrp_nip),
    UNIQUE KEY uq_users_email (email)
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Data awal (2 akun dummy)
-- Password di bawah sudah di-hash dengan password_hash() (bcrypt).
-- ---------------------------------------------------------------------
INSERT INTO users (nrp_nip, nama, email, password, role, status)
VALUES
    ('1987654321', 'Laboran SimLab', 'laboran@simlab.test',
     '$2y$10$evHTa3KNlV0f6orna2GiW.46BaXHVkxY1/MtRVpAAo9WBQOl7wJe.',
     'laboran', 'aktif'),
    ('C14250099', 'Mahasiswa Demo', 'peminjam@simlab.test',
     '$2y$10$9E/MAP9MY25djsURUb7eh.7.RRxLq8rcUDLq9KKXz4gR4gLzi4hV6',
     'peminjam', 'aktif')
ON DUPLICATE KEY UPDATE
    nama     = VALUES(nama),
    password = VALUES(password),
    role     = VALUES(role),
    status   = VALUES(status);
