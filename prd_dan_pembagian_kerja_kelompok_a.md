# Product Requirements Document (PRD): Sistem Peminjaman Lab (SimLab)

## 1. Identitas Proyek & Tim (Kelompok A)
* **Nama Proyek:** Sistem Informasi Peminjaman Ruangan & Alat Laboratorium (SimLab)
* **Mata Kuliah:** Teknologi Web (Tekweb)
* **Anggota Kelompok A (Sesuai Urutan Estafet Pengerjaan):**
  1. **Brian David Nathaniel** (`C14250002`) — Tahap 1
  2. **Raymond Chandler Gunawan** (`C14250121`) — Tahap 2
  3. **Jefferson Wijaya** (`C14250027`) — Tahap 3
  4. **Reynardo Farrel Tjahjono** (`C14250124`) — Tahap 4

---

## 2. Latar Belakang, Tujuan, dan Manfaat
Bagian ini disusun agar selaras dengan indikator penilaian *"Latar belakang, tujuan dan manfaat $\rightarrow$ kesesuaian hasilnya"*.

* **Latar Belakang:** Proses peminjaman ruangan laboratorium dan alat praktikum yang masih dilakukan secara manual (pencatatan buku atau formulir kertas) sering menimbulkan bentrok jadwal penggunaan lab, ketidakjelasan ketersediaan stok alat, serta sulitnya melacak riwayat peminjaman dan kondisi alat saat dikembalikan.
* **Tujuan:** Membangun aplikasi web berbasis PHP OOP dan MySQL tanpa framework yang memfasilitasi pengajuan peminjaman ruangan dan alat lab secara *real-time*, tervalidasi otomatis, serta terdokumentasi dalam satu basis data terpusat.
* **Manfaat & Kesesuaian Hasil:**
  * **Bagi Peminjam (Mahasiswa/Dosen):** Dapat mengecek ketersediaan ruang & alat secara langsung, mengajukan peminjaman banyak item dalam satu transaksi (ala POS/keranjang), dan memantau status persetujuan tanpa harus datang berulang kali ke ruang laboran.
  * **Bagi Petugas (Laboran):** Mempermudah pengelolaan inventaris alat/ruangan, mempercepat verifikasi pengajuan peminjaman, mencatat pengembalian beserta kondisi alat, serta otomatis memperbarui stok inventaris.

---

## 3. Spesifikasi Teknis & Kepatuhan Ketentuan
Seluruh pengembangan wajib mengikuti batasan teknis proyek:
* **Frontend:** HTML5, CSS dengan **Tailwind CSS** (via CDN), JavaScript, dan **jQuery** untuk manipulasi DOM serta request **AJAX** (tanpa reload halaman pada proses pencarian, keranjang transaksi, dan CRUD).
* **Backend:** **PHP Native berorientasi objek (OOP)** (menggunakan class, constructor, encapsulation, dan koneksi terpusat) serta manajemen hak akses berbasis **PHP Session**.
* **Database:** **MySQL** (menggunakan PDO atau MySQLi OOP) dengan relasi antar-tabel (`FOREIGN KEY`) dan siap diekspor ke file `.sql` untuk pengumpulan di Lentera.
* **Larangan Keras:** **TIDAK menggunakan framework** apa pun (dilarang menggunakan Laravel, CodeIgniter, Bootstrap, React, Vue, dll.).
* **Role Pengguna (2 Roles):**
  1. **Laboran (Petugas):** Mengelola user, mengelola master data ruang lab & alat, menyetujui/menolak peminjaman, memproses pengembalian, dan melihat laporan.
  2. **Peminjam (Mahasiswa/Dosen):** Melihat katalog ruang & alat tersedia, melakukan transaksi peminjaman (keranjang multi-item), mengedit/membatalkan pengajuan pending, dan melihat riwayat peminjaman sendiri.

---

## 4. Desain Skema Database MySQL (`db_peminjaman_lab`)
Struktur database dirancang saling terhubung agar mendukung pengerjaan berantai antar anggota:

| Nama Tabel | Kolom Utama | Relasi & Keterangan |
| :--- | :--- | :--- |
| **`users`** | `id`, `nrp_nip`, `nama`, `email`, `password`, `role` (`laboran`/`peminjam`), `status` (`aktif`/`nonaktif`) | Menyimpan akun & role untuk autentikasi session (Tahap 1). |
| **`labs`** | `id`, `kode_lab`, `nama_lab`, `lokasi`, `kapasitas`, `status` (`tersedia`/`maintenance`) | Master data ruangan laboratorium (Tahap 2). |
| **`equipments`** | `id`, `kode_alat`, `nama_alat`, `kategori`, `stok_total`, `stok_tersedia`, `kondisi` | Master data peralatan praktikum di lab (Tahap 2). |
| **`loans`** | `id`, `kode_transaksi`, `user_id`, `lab_id` (nullable), `approved_by` (nullable), `tgl_pinjam`, `jam_mulai`, `jam_selesai`, `keperluan`, `status` (`pending`/`disetujui`/`ditolak`/`selesai`), `catatan_laboran`, `tgl_kembali` (nullable) | Header transaksi peminjaman ala struk POS (Tahap 3 & 4). |
| **`loan_details`** | `id`, `loan_id`, `equipment_id`, `jumlah_pinjam`, `kondisi_kembali`, `catatan_kembali` | Detail item alat yang dipinjam dalam satu transaksi `loans` (Tahap 3 & 4). |

---

## 5. Struktur Folder Proyek (Standar OOP Native)
```text
sistem-peminjaman-lab/
├── config/
│   ├── Database.php            # Class koneksi MySQL OOP (Tahap 1 - Brian)
│   └── helpers.php             # Helper url() & e() untuk semua view (Tahap 1 - Brian)
├── classes/
│   ├── Auth.php                # Class login, register, cek session & role (Tahap 1 - Brian)
│   ├── User.php                # Class CRUD data pengguna (Tahap 1 - Brian)
│   ├── LabInventory.php        # Class CRUD ruangan lab & alat praktikum (Tahap 2 - Raymond)
│   ├── LoanTransaction.php     # Class transaksi peminjaman ala POS (Tahap 3 - Jefferson)
│   └── LoanApproval.php        # Class approval, pengembalian & rekap laporan (Tahap 4 - Reynardo)
├── ajax/
│   ├── ajax_users.php          # Endpoint AJAX kelola user (Tahap 1 - Brian)
│   ├── ajax_inventory.php      # Endpoint AJAX search/CRUD lab & alat (Tahap 2 - Raymond)
│   ├── ajax_cart_loan.php      # Endpoint AJAX keranjang & submit transaksi (Tahap 3 - Jefferson)
│   └── ajax_return_report.php  # Endpoint AJAX approval & pengembalian (Tahap 4 - Reynardo)
├── views/
│   ├── auth/                   # login.php, register.php, logout.php (Tahap 1 - Brian)
│   ├── users/                  # index.php manajemen user (Tahap 1 - Brian)
│   ├── inventory/              # labs.php, equipments.php (Tahap 2 - Raymond)
│   ├── loans/                  # create_loan.php, my_loans.php (Tahap 3 - Jefferson)
│   └── approvals/              # manage_loans.php, dashboard.php (Tahap 4 - Reynardo)
├── includes/
│   ├── header.php              # Load Tailwind CSS CDN & jQuery CDN (Tahap 1 - Brian)
│   ├── sidebar.php             # Navigasi dinamis sesuai $_SESSION['role'] (Tahap 1 - Brian)
│   └── footer.php              # Penutup layout & toast global (Tahap 1 - Brian)
├── index.php                   # Beranda setelah login, konten per role (Tahap 1 - Brian)
└── db_peminjaman_lab.sql       # File export SQL untuk dikumpulkan di Lentera
```

---

## 6. Pembagian Pengerjaan Berantai (Estafet Kelompok A)

Sistem pembagian kerja dirancang **berantai (estafet)**: output kode, tabel database, dan session dari anggota sebelumnya langsung menjadi input/prasyarat bagi anggota berikutnya. Setiap anggota memegang **minimal 1 fitur lengkap** (tampilan tabel + form input + form edit/aksi + jQuery AJAX + Class PHP OOP) sehingga memenuhi syarat nilai individu saat demo.

### Alur Rantai Pengerjaan
```text
[1. Brian David] ──► [2. Raymond] ──► [3. Jefferson] ──► [4. Reynardo]
Pondasi OOP,         Master Data       Transaksi          Verifikasi,
Login Session,       Ruang Lab &       Peminjaman         Pengembalian,
& CRUD User          Inventaris Alat   (POS Multi-Item)   Stok Balik & Rekap
```

| Urutan Rantai | Anggota & NRP | Fitur Utama yang Dikerjakan | Ketergantungan (Input dari Rantai Sebelumnya) | Hasil yang Diserahkan ke Rantai Berikutnya |
| :--- | :--- | :--- | :--- | :--- |
| **Tahap 1** | **Brian David Nathaniel**<br>(`C14250002`) | **Autentikasi Session & Manajemen Data Pengguna (CRUD User)** | *(Titik awal proyek)* | Struktur folder, `Database.php`, sistem login/session 2 role, layout dasar Tailwind, & tabel `users`. |
| **Tahap 2** | **Raymond Chandler Gunawan**<br>(`C14250121`) | **Manajemen Ruangan Lab & Inventaris Alat (CRUD Master Data)** | Menggunakan `Database.php` & proteksi session role `laboran` dari **Brian David**. | Tabel `labs` & `equipments` beserta data siap pinjam dan validasi `stok_tersedia`. |
| **Tahap 3** | **Jefferson Wijaya**<br>(`C14250027`) | **Transaksi Pengajuan Peminjaman Lab & Alat (POS Cart)** | Menggunakan session `peminjam` (**Brian David**) & katalog `labs`/`equipments` (**Raymond**). | Record transaksi masuk di tabel `loans` & `loan_details` (status `pending`) + kunci stok. |
| **Tahap 4** | **Reynardo Farrel Tjahjono**<br>(`C14250124`) | **Verifikasi Peminjaman, Pengembalian Alat & Dashboard Rekap** | Memproses `loans` & `loan_details` dari **Jefferson**, mengupdate stok `equipments` (**Raymond**), pakai session `laboran` (**Brian David**). | Status transaksi selesai (`selesai`/`ditolak`), pengembalian stok otomatis, & laporan final. |

---

## 7. Rincian Subtahap & Spesifikasi Kerja per Anggota

### Tahap 1: Brian David Nathaniel (`C14250002`)
**Fokus:** Pondasi OOP, Autentikasi Session (2 Roles), & Manajemen User

* **Subtahap 1.1 — Inisialisasi Proyek & Tabel `users`** — ✅ **SELESAI**
  * ✅ Membuat struktur folder proyek (`config/`, `classes/`, `ajax/`, `views/`, `includes/`).
  * ✅ Membuat database `db_peminjaman_lab` dan tabel `users` lengkap dengan 2 akun *dummy* awal (`1 laboran` dan `1 peminjam`) agar bisa langsung dites.
  * ✅ Membuat `config/Database.php` berisi *class* koneksi MySQL berbasis OOP (PDO/MySQLi).
* **Subtahap 1.2 — Backend PHP OOP (`Auth.php` & `User.php`)** — ✅ **SELESAI**
  * ✅ Membuat `classes/Auth.php` dengan *method* `login()`, `register()`, `checkSession()`, `checkRole()`, dan `logout()`.
  * ✅ Membuat `classes/User.php` dengan *method* `getAllUsers()`, `createUser()`, `updateUser()` (termasuk ubah role dan status `aktif`/`nonaktif`), serta pencarian user.
* **Subtahap 1.3 — Template UI Global & Halaman Autentikasi** — ✅ **SELESAI**
  * ✅ Membuat `includes/header.php` (memuat CDN Tailwind CSS dan CDN jQuery) serta `includes/sidebar.php` (navigasi menu dinamis mengikuti `$_SESSION['role']`).
  * ✅ Membuat halaman `views/auth/login.php` dan `views/auth/register.php` dengan styling Tailwind CSS.
  * ✅ Tambahan pendukung: `includes/footer.php` (toast global), `config/helpers.php` (`url()` & `e()`), `index.php` (beranda per role), `views/auth/logout.php`, serta token CSRF di semua form.
* **Subtahap 1.4 — Fitur CRUD User (jQuery AJAX) & Serah Terima Rantai 1** — ✅ **SELESAI**
  * ✅ Membuat `ajax/ajax_users.php` dan halaman `views/users/index.php` yang memuat **tampilan tabel** (dengan *live search* AJAX), **form input** tambah user baru, dan **form edit** user.
  * ✅ Aksi AJAX: `list` (+`q` pencarian), `get`, `create`, `update`; balasan JSON seragam + kode status 200/201/400/403/404/419/422/500.
  * ✅ Pengamanan: CSRF pada aksi tulis, validasi role/status, dan akun yang sedang dipakai tidak bisa diturunkan role atau dinonaktifkan.
  * ✅ **Checklist Estafet ke Raymond:** koneksi `Database.php` dan proteksi session role `laboran` sudah berjalan tanpa error. Terverifikasi 59 skenario tes HTTP end-to-end: 59 PASS.

---

### Tahap 2: Raymond Chandler Gunawan (`C14250121`)
**Fokus:** Master Data Ruangan Lab & Inventaris Alat Praktikum

* **Subtahap 2.1 — Skema Tabel `labs` & `equipments`** — ✅ **SELESAI**
  * Menambahkan tabel `labs` dan `equipments` ke dalam database `db_peminjaman_lab`.
  * Mengisi minimal 3 data ruangan lab dan 5 data alat praktikum sebagai data awal pengujian.
* **Subtahap 2.2 — Backend PHP OOP (`LabInventory.php`)** — ✅ **SELESAI**
  * Membuat `classes/LabInventory.php` yang mewarisi/memanggil `Database.php`.
  * Menulis *method* CRUD ruangan lab (`getLabs()`, `addLab()`, `updateLab()`, `deleteLab()`) dan CRUD alat (`getEquipments()`, `addEquipment()`, `updateEquipment()`, `deleteEquipment()`), termasuk logika penyesuaian `stok_tersedia` saat `stok_total` diedit.
* **Subtahap 2.3 — Endpoint AJAX Master Data (`ajax_inventory.php`)** — ✅ **SELESAI**
  * Membuat `ajax/ajax_inventory.php` untuk melayani *request* tambah, edit, hapus, serta filter pencarian berdasarkan kategori alat atau status ruangan (`tersedia`/`maintenance`) tanpa *reload* halaman.
* **Subtahap 2.4 — UI Manajemen Lab & Alat + Serah Terima Rantai 2** — ✅ **SELESAI**
  * Membuat `views/inventory/labs.php` dan `views/inventory/equipments.php` yang masing-masing dilengkapi **tampilan tabel**, **form input data**, dan **form edit data** via modal/inline form jQuery.
  * **Checklist Estafet ke Jefferson:** Memastikan data ruangan berstatus `tersedia` dan alat dengan `stok_tersedia > 0` siap dibaca untuk katalog transaksi.

---

### Tahap 3: Jefferson Wijaya (`C14250027`)
**Fokus:** Transaksi Peminjaman Ala POS (Keranjang Multi-Item)

* **Subtahap 3.1 — Skema Tabel Transaksi (`loans` & `loan_details`)** — ✅ **SELESAI**
  * Membuat tabel `loans` (header transaksi dengan `lab_id` *nullable*) dan `loan_details` (rincian banyak alat dalam 1 transaksi) beserta relasi *Foreign Key* ke `users`, `labs`, dan `equipments`.
* **Subtahap 3.2 — Backend PHP OOP (`LoanTransaction.php`)** — ✅ **SELESAI**
  * Membuat `classes/LoanTransaction.php` berisi *method*:
    * `checkLabConflict()` untuk mencegah peminjaman ruangan lab di tanggal dan jam yang bentrok.
    * `createTransaction()` untuk menyimpan header `loans` + banyak baris `loan_details` secara atomik (database transaction) dan mengurangi `stok_tersedia` di tabel `equipments`.
    * `getUserLoans()` dan `updatePendingLoan()` untuk melihat serta mengedit pengajuan yang masih berstatus `pending`.
* **Subtahap 3.3 — Endpoint AJAX Keranjang POS (`ajax_cart_loan.php`)** — ✅ **SELESAI**
  * Membuat `ajax/ajax_cart_loan.php` untuk mengelola keranjang peminjaman sementara (tambah alat ke keranjang, ubah jumlah pinjam, hapus item, validasi batas `stok_tersedia`), proses *checkout* transaksi, dan pembatalan/edit transaksi `pending`.
* **Subtahap 3.4 — UI Katalog POS, Riwayat Peminjam & Serah Terima Rantai 3** — ✅ **SELESAI**
  * Membuat `views/loans/create_loan.php` dengan tata letak **POS 2 kolom** (kiri: katalog ruangan & alat; kanan: keranjang peminjaman & form input jadwal/keperluan).
  * Membuat `views/loans/my_loans.php` berisi **tampilan tabel** riwayat peminjaman user dan **form edit** untuk pengajuan berstatus `pending`.
  * **Checklist Estafet ke Reynardo:** Membuat minimal 2–3 transaksi peminjaman berstatus `pending` sebagai bahan uji verifikasi dan pengembalian.

---

### Tahap 4: Reynardo Farrel Tjahjono (`C14250124`)
**Fokus:** Persetujuan Laboran, Pengembalian Alat & Dashboard Rekap

* **Subtahap 4.1 — Backend PHP OOP (`LoanApproval.php`)**
  * Membuat `classes/LoanApproval.php` berisi *method*:
    * `getAllTransactions()` dengan filter status (`pending`, `disetujui`, `ditolak`, `selesai`).
    * `verifyLoan()` untuk mengubah status menjadi `disetujui` atau `ditolak` (jika ditolak, `stok_tersedia` di tabel `equipments` otomatis dikembalikan).
    * `processReturn()` untuk mencatat waktu kembali aktual, menyimpan `kondisi_kembali` tiap alat (`baik`/`rusak`), mengubah status menjadi `selesai`, dan **menambah kembali `stok_tersedia`** ke tabel `equipments`.
    * `getDashboardSummary()` untuk menghitung total ruangan, total alat tersedia, peminjaman aktif, dan jumlah pengajuan `pending`.
* **Subtahap 4.2 — Endpoint AJAX Verifikasi & Pengembalian (`ajax_return_report.php`)**
  * Membuat `ajax/ajax_return_report.php` untuk memproses filter tabel transaksi, simpan status persetujuan/penolakan laboran, serta submit form pengembalian barang secara asinkron.
* **Subtahap 4.3 — UI Monitoring Transaksi, Form Pengembalian & Dashboard**
  * Membuat `views/approvals/manage_loans.php` berisi **tampilan tabel** seluruh transaksi masuk, **form edit status** (setujui/tolak dengan catatan laboran), dan **form input pengembalian** (checklist kondisi tiap item alat yang kembali).
  * Membuat `views/approvals/dashboard.php` sebagai halaman utama setelah login yang menampilkan kartu ringkasan statistik dan jadwal pemakaian lab hari ini.
* **Subtahap 4.4 — Integrasi Akhir, Gladi Demo & Export SQL Lentera**
  * Melakukan pengujian berantai *end-to-end* dari Tahap 1 (Brian) hingga Tahap 4 (Reynardo) bersama seluruh anggota agar semua memahami alur kode.
  * Mengekspor database final menjadi `db_peminjaman_lab.sql` dan mengemas folder proyek untuk dikumpulkan di Lentera.

---

## 8. Ringkasan Matriks Subtahap Kelompok A

| Subtahap | Penanggung Jawab | Fokus Pengerjaan | File Utama yang Dihasilkan |
| :--- | :--- | :--- | :--- |
| **1.1 – 1.2** | **Brian David** (`C14250002`) | DB `users` & Class OOP Auth/User | `Database.php`, `Auth.php`, `User.php` |
| **1.3 – 1.4** | **Brian David** (`C14250002`) | UI Login, Layout Tailwind & CRUD User AJAX | `header.php`, `sidebar.php`, `login.php`, `users/index.php` |
| **2.1 – 2.2** | **Raymond** (`C14250121`) | DB `labs` & `equipments` + Class OOP Inventory | `LabInventory.php` |
| **2.3 – 2.4** | **Raymond** (`C14250121`) | AJAX & UI CRUD Ruangan Lab & Alat | `ajax_inventory.php`, `labs.php`, `equipments.php` |
| **3.1 – 3.2** | **Jefferson** (`C14250027`) | DB `loans` & `loan_details` + Class OOP Transaksi | `LoanTransaction.php` |
| **3.3 – 3.4** | **Jefferson** (`C14250027`) | AJAX Keranjang POS, Checkout & Edit Pending | `ajax_cart_loan.php`, `create_loan.php`, `my_loans.php` |
| **4.1 – 4.2** | **Reynardo** (`C14250124`) | Class OOP Approval, Stok Balik & AJAX Return | `LoanApproval.php`, `ajax_return_report.php` |
| **4.3 – 4.4** | **Reynardo** (`C14250124`) | UI Verifikasi, Form Pengembalian, Dashboard & SQL | `manage_loans.php`, `dashboard.php`, `db_peminjaman_lab.sql` |

---

## 9. Checklist Persiapan Demo & Pengumpulan Lentera
Agar seluruh poin penilaian terpenuhi saat hari demo:
1. **Alur Demo Berurutan Sesuai Rantai:**
   * **Brian David** login sebagai Laboran, mendemokan manajemen user (tambah/edit/cari user via AJAX), lalu membuat akun Peminjam baru untuk didemokan.
   * **Raymond** menggunakan akun Laboran tersebut untuk mendemokan penambahan & pengeditan Ruangan Lab serta Alat Praktikum baru (stok masuk ke database).
   * **Jefferson** login menggunakan akun Peminjam yang dibuat Brian, memilih ruangan & alat yang baru ditambahkan Raymond ke dalam keranjang POS, lalu melakukan transaksi peminjaman dan menunjukkan fitur edit pengajuan pending.
   * **Reynardo** login kembali sebagai Laboran, menyetujui transaksi dari Jefferson, mendemokan proses pengembalian alat hingga stok otomatis bertambah kembali, serta menunjukkan ringkasan di dashboard.
2. **File Pengumpulan Lentera:** Satukan seluruh folder proyek menjadi `.zip` beserta satu file hasil export database `db_peminjaman_lab.sql` dari phpMyAdmin/MySQL.

---

## 10. Status Pengerjaan (Progress Log)

Legenda: ✅ Selesai · 🔄 Sedang dikerjakan · ⬜ Belum mulai

| Subtahap | Penanggung Jawab | Status | Keterangan / Bukti |
| :--- | :--- | :---: | :--- |
| **1.1** — Inisialisasi Proyek & Tabel `users` | Brian David | ✅ | Struktur folder, `config/Database.php`, database `db_peminjaman_lab` + tabel `users` (2 akun dummy, hash bcrypt), `db_peminjaman_lab.sql`. Terverifikasi koneksi & `password_verify()`. |
| **1.2** — Backend PHP OOP (`Auth.php` & `User.php`) | Brian David | ✅ | `classes/Auth.php` (login via email/NRP, register role peminjam, checkSession, checkRole, logout) dan `classes/User.php` (getAllUsers, searchUsers, getUserById, createUser, updateUser, cek duplikat). Terverifikasi 40 skenario tes: 40 PASS. |
| **1.3** — Template UI Global & Halaman Autentikasi | Brian David | ✅ | `includes/header.php` (Tailwind + jQuery CDN, token desain), `includes/sidebar.php` (menu per role, responsif), `includes/footer.php`, `views/auth/login.php`, `views/auth/register.php`, `views/auth/logout.php`, `config/helpers.php`, `index.php`. Form memakai CSRF + `password_verify`. |
| **1.4** — Fitur CRUD User (jQuery AJAX) | Brian David | ✅ | `ajax/ajax_users.php` (list/search/get/create/update, khusus laboran, CSRF untuk aksi tulis, validasi role/status, JSON + status code) dan `views/users/index.php` (tabel, live search 250ms, modal tambah/edit, badge role & status, penanda akun sendiri, toast). Terverifikasi 63 skenario tes HTTP end-to-end: 63 PASS. Rantai 1 siap diserahkan ke Raymond. |

> **Catatan refactor:** seluruh kode Tahap 1 sudah dirapikan dengan gaya yang mudah dibaca pemula — komentar Bahasa Indonesia, alur `if` sederhana (bukan `switch`/closure bertingkat), nama variabel deskriptif, dan tanpa type declaration yang membuat bingung. Perilaku aplikasi tidak berubah; 63 tes E2E tetap PASS.
| **2.1 – 2.2** — Tabel & Class OOP Inventaris | Raymond | ✅ | Tabel `labs` + `equipments`, seed 3 ruangan + 5 alat, `LabInventory.php` (CRUD labs/equipments, pencarian/filter, penyesuaian `stok_tersedia`, validasi + kode unik + kapasitas/stok non-negatif + status ENUM). Terverifikasi 29 skenario tes unit: 29 PASS. |
| **2.3 – 2.4** — AJAX & UI CRUD Lab/Alat | Raymond | ✅ | `ajax_inventory.php`, `views/inventory/labs.php`, `views/inventory/equipments.php`, menu sidebar laboran. Modal tambah/edit + hapus + pencarian + filter kategori/status via jQuery AJAX. Checklist Rantai 2: ruangan `tersedia` + alat `stok_tersedia > 0` siap untuk katalog; halaman & JS tervalidasi, SQL rebuild bersih. |
| **3.1 – 3.2** — Tabel & Class OOP Transaksi | Jefferson | ✅ | Tabel `loans` + `loan_details` (FK), 3 pengajuan contoh berstatus `pending`, `LoanTransaction.php` (cek bentrok jadwal, transaksi atomik, kunci stok, edit & batal pengajuan pending). Pembatalan menghapus pengajuan. Tambahan untuk Tahap 4: kolom `catatan_laboran` dan `tgl_kembali`. |
| **3.3 – 3.4** — AJAX & UI POS Peminjaman | Jefferson | ✅ | `ajax_cart_loan.php` (katalog, keranjang di session, checkout, edit/batal, CSRF), `views/loans/create_loan.php` (POS 2 kolom), `views/loans/my_loans.php`, menu peminjam. Terverifikasi 46 skenario tes HTTP: 46 PASS, plus uji alur kirim, edit, batal di browser. |
| **4.1 – 4.2** — Class OOP Approval & AJAX Return | Reynardo | ⬜ | Belum mulai. |
| **4.3 – 4.4** — UI Verifikasi, Dashboard & Export SQL | Reynardo | ⬜ | Belum mulai. |
