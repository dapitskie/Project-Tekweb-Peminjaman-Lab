-- =====================================================================
-- Database  : db_peminjaman_lab
-- Proyek    : Sistem Informasi Peminjaman Ruangan & Alat Laboratorium
-- Mata Kuliah: Teknologi Web - Kelompok A
-- Cakupan   : Skema dari Subtahap 1.1 (tabel users) + data dummy.
--             Dipakai juga oleh Subtahap 1.2 (classes/Auth.php & User.php);
--             1.2 tidak menambah tabel/kolom baru.
--             Subtahap 2.1 menambahkan tabel labs & equipments + data awal.
--             Subtahap 3.1 menambahkan tabel loans & loan_details + contoh.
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

-- ---------------------------------------------------------------------
-- Tabel labs (Tahap 2)
-- Master data ruangan laboratorium.
-- status: "tersedia" atau "maintenance".
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS labs (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    kode_lab   VARCHAR(20)  NOT NULL,
    nama_lab   VARCHAR(100) NOT NULL,
    lokasi     VARCHAR(150) NOT NULL DEFAULT '',
    kapasitas  INT UNSIGNED NOT NULL DEFAULT 0,
    status     ENUM('tersedia', 'maintenance') NOT NULL DEFAULT 'tersedia',
    PRIMARY KEY (id),
    UNIQUE KEY uq_labs_kode_lab (kode_lab)
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Tabel equipments (Tahap 2)
-- Master data peralatan praktikum.
-- stok_total    : total alat yang dimiliki lab.
-- stok_tersedia : alat yang bisa dipinjam sekarang.
-- kondisi       : kondisi umum alat, contohnya "baik".
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS equipments (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    kode_alat     VARCHAR(30)  NOT NULL,
    nama_alat     VARCHAR(100) NOT NULL,
    kategori      VARCHAR(60)  NOT NULL DEFAULT '',
    stok_total    INT UNSIGNED NOT NULL DEFAULT 0,
    stok_tersedia INT UNSIGNED NOT NULL DEFAULT 0,
    kondisi       VARCHAR(50)  NOT NULL DEFAULT 'baik',
    PRIMARY KEY (id),
    UNIQUE KEY uq_equipments_kode_alat (kode_alat)
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Data awal Tahap 2
-- Minimal 3 ruangan lab + 5 alat praktikum.
-- INSERT IGNORE supaya script aman dijalankan berulang
-- dan tidak menimpa perubahan data yang sudah ada.
-- ---------------------------------------------------------------------
INSERT IGNORE INTO labs (kode_lab, nama_lab, lokasi, kapasitas, status)
VALUES
    ('LAB-01', 'Laboratorium Komputer', 'Gedung A Lt. 1', 30, 'tersedia'),
    ('LAB-02', 'Laboratorium Fisika',   'Gedung B Lt. 2', 24, 'tersedia'),
    ('LAB-03', 'Laboratorium Kimia',    'Gedung B Lt. 3', 20, 'maintenance');

INSERT IGNORE INTO equipments (kode_alat, nama_alat, kategori, stok_total, stok_tersedia, kondisi)
VALUES
    ('ALT-001', 'Osiloskop',           'Elektronika', 5,  5,  'baik'),
    ('ALT-002', 'Multimeter Digital',  'Elektronika', 10, 10, 'baik'),
    ('ALT-003', 'Mikroskop',           'Biologi',     4,  4,  'baik'),
    ('ALT-004', 'Neraca Analytical',   'Kimia',       3,  3,  'baik'),
    ('ALT-005', 'Kit Rangkaian Listrik', 'Elektronika', 8, 8, 'baik');

-- ---------------------------------------------------------------------
-- Tabel loans (Tahap 3)
-- Header transaksi peminjaman.
-- lab_id boleh kosong kalau hanya meminjam alat.
-- approved_by, catatan_laboran, dan tgl_kembali diisi di Tahap 4.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS loans (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    kode_transaksi  VARCHAR(30)  NOT NULL,
    user_id         INT UNSIGNED NOT NULL,
    lab_id          INT UNSIGNED NULL,
    approved_by     INT UNSIGNED NULL,
    tgl_pinjam      DATE NOT NULL,
    jam_mulai       TIME NOT NULL,
    jam_selesai     TIME NOT NULL,
    keperluan       VARCHAR(255) NOT NULL,
    status          ENUM('pending', 'disetujui', 'ditolak', 'selesai')
                    NOT NULL DEFAULT 'pending',
    catatan_laboran VARCHAR(255) NOT NULL DEFAULT '',
    tgl_kembali     DATETIME NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                    ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_loans_kode (kode_transaksi),
    KEY idx_loans_jadwal (lab_id, tgl_pinjam),
    CONSTRAINT fk_loans_user FOREIGN KEY (user_id) REFERENCES users (id),
    CONSTRAINT fk_loans_lab FOREIGN KEY (lab_id) REFERENCES labs (id),
    CONSTRAINT fk_loans_approver FOREIGN KEY (approved_by) REFERENCES users (id)
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Tabel loan_details (Tahap 3)
-- Rincian alat dalam satu transaksi.
-- kondisi_kembali dan catatan_kembali diisi di Tahap 4.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS loan_details (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    loan_id         INT UNSIGNED NOT NULL,
    equipment_id    INT UNSIGNED NOT NULL,
    jumlah_pinjam   INT UNSIGNED NOT NULL,
    kondisi_kembali ENUM('baik', 'rusak') NULL,
    catatan_kembali VARCHAR(255) NOT NULL DEFAULT '',
    PRIMARY KEY (id),
    UNIQUE KEY uq_loan_details_alat (loan_id, equipment_id),
    CONSTRAINT fk_details_loan FOREIGN KEY (loan_id) REFERENCES loans (id),
    CONSTRAINT fk_details_equipment FOREIGN KEY (equipment_id) REFERENCES equipments (id)
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Data awal Tahap 3: 3 pengajuan pending untuk diuji di Tahap 4.
-- Hanya dibuat kalau tabel loans masih kosong, supaya script aman
-- dijalankan berulang dan stok tidak berkurang dua kali.
-- ---------------------------------------------------------------------
SET @loans_kosong := (SELECT COUNT(*) = 0 FROM loans);

INSERT INTO loans (kode_transaksi, user_id, lab_id, tgl_pinjam, jam_mulai, jam_selesai, keperluan)
SELECT contoh.kode, users.id, labs.id,
       DATE_ADD(CURDATE(), INTERVAL contoh.hari DAY), contoh.mulai, contoh.selesai, contoh.keperluan
FROM (
    SELECT 'TRX-CONTOH-001' AS kode, 'LAB-01' AS kode_lab, 3 AS hari,
           '08:00' AS mulai, '10:00' AS selesai, 'Praktikum Rangkaian Listrik' AS keperluan
    UNION ALL
    SELECT 'TRX-CONTOH-002', 'LAB-02', 4, '13:00', '15:00', 'Pengukuran sinyal'
    UNION ALL
    SELECT 'TRX-CONTOH-003', NULL, 5, '09:00', '11:00', 'Pengamatan preparat'
) AS contoh
JOIN users ON users.email = 'peminjam@simlab.test'
LEFT JOIN labs ON labs.kode_lab = contoh.kode_lab
WHERE @loans_kosong = 1;

INSERT INTO loan_details (loan_id, equipment_id, jumlah_pinjam)
SELECT loans.id, equipments.id, contoh.jumlah
FROM (
    SELECT 'TRX-CONTOH-001' AS kode, 'ALT-005' AS kode_alat, 2 AS jumlah
    UNION ALL
    SELECT 'TRX-CONTOH-001', 'ALT-002', 2
    UNION ALL
    SELECT 'TRX-CONTOH-002', 'ALT-001', 1
    UNION ALL
    SELECT 'TRX-CONTOH-003', 'ALT-003', 1
) AS contoh
JOIN loans ON loans.kode_transaksi = contoh.kode
JOIN equipments ON equipments.kode_alat = contoh.kode_alat
WHERE @loans_kosong = 1;

-- Stok contoh ikut dikunci, sama seperti pengajuan lewat aplikasi.
UPDATE equipments
JOIN loan_details ON loan_details.equipment_id = equipments.id
SET equipments.stok_tersedia = IF(
    equipments.stok_tersedia >= loan_details.jumlah_pinjam,
    equipments.stok_tersedia - loan_details.jumlah_pinjam,
    0
)
WHERE @loans_kosong = 1;
