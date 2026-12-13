# SimLab — Sistem Peminjaman Laboratorium & Alat

Aplikasi web peminjaman ruangan laboratorium dan alat praktikum. PHP native OOP
(PDO) + MySQL, tampilan Tailwind CSS (CDN), interaksi jQuery AJAX (CDN), tanpa
framework.

## Kebutuhan
- PHP 8.1+ dengan ekstensi `pdo_mysql` dan `mbstring`
- MySQL / MariaDB (Laragon, XAMPP, dll.)

## Menjalankan
1. Import database:
   ```
   mysql -u root -p < db_peminjaman_lab.sql
   ```
   atau impor `db_peminjaman_lab.sql` lewat phpMyAdmin.
2. Sesuaikan kredensial database di `config/Database.php` bila perlu.
3. Sajikan folder proyek, misalnya:
   ```
   php -S localhost:8000 -t .
   ```
   atau letakkan di `htdocs`/`www` Laragon.
4. Buka `http://localhost:8000/views/auth/login.php`.

## Akun demo
| Role | Email | Password |
| :--- | :--- | :--- |
| Laboran | `laboran@simlab.test` | `laboran123` |
| Peminjam | `peminjam@simlab.test` | `peminjam123` |

Login juga bisa memakai NRP/NIP yang terdaftar. Pendaftaran mandiri
(`register.php`) selalu membuat akun ber-role **peminjam**; akun laboran hanya
dibuat oleh laboran lewat menu **Kelola user**.

## Struktur
Lihat bagian 5 pada `prd_dan_pembagian_kerja_kelompok_a.md` untuk peta folder
lengkap dan pembagian kerja.
