<?php
/**
 * ajax/ajax_inventory.php
 *
 * Endpoint AJAX master data ruangan lab & alat praktikum.
 * Hanya boleh diakses laboran.
 *
 * Setiap balasan selalu berbentuk JSON:
 *   { "success": true/false, "message": "...", "data": ... }
 *
 * Aksi RUANGAN LAB:
 *   lab_list   : daftar + pencarian + filter   (GET  ?action=lab_list&q=...&status=...)
 *   lab_get    : detail satu ruangan           (GET  ?action=lab_get&id=...)
 *   lab_create : tambah ruangan                (POST)
 *   lab_update : ubah ruangan                  (POST)
 *   lab_delete : hapus ruangan                 (POST)
 *
 * Aksi ALAT PRAKTIKUM:
 *   equipment_list       : daftar + pencarian + filter kategori
 *                          (GET ?action=equipment_list&q=...&kategori=...)
 *   equipment_get        : detail satu alat    (GET  ?action=equipment_get&id=...)
 *   equipment_create     : tambah alat         (POST)
 *   equipment_update     : ubah alat           (POST)
 *   equipment_delete     : hapus alat          (POST)
 *   equipment_categories : daftar kategori     (GET  ?action=equipment_categories)
 *
 * Kode status: 200/201/400/403/404/419/422/500.
 */

require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/LabInventory.php';

header('Content-Type: application/json; charset=utf-8');

/**
 * Mengirim balasan JSON lalu berhenti.
 */
function kirimJson($success, $message, $data = null, $status = 200)
{
    http_response_code($status);

    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data'    => $data,
    ]);

    exit;
}

/**
 * Mengambil input form ruangan lab dari POST.
 */
function labInput()
{
    return [
        'kode_lab'  => trim($_POST['kode_lab'] ?? ''),
        'nama_lab'  => trim($_POST['nama_lab'] ?? ''),
        'lokasi'    => trim($_POST['lokasi'] ?? ''),
        'kapasitas' => trim($_POST['kapasitas'] ?? ''),
        'status'    => trim($_POST['status'] ?? 'tersedia'),
    ];
}

/**
 * Mengambil input form alat praktikum dari POST.
 */
function equipmentInput()
{
    return [
        'kode_alat'  => trim($_POST['kode_alat'] ?? ''),
        'nama_alat'  => trim($_POST['nama_alat'] ?? ''),
        'kategori'   => trim($_POST['kategori'] ?? ''),
        'stok_total' => trim($_POST['stok_total'] ?? ''),
        'kondisi'    => trim($_POST['kondisi'] ?? ''),
    ];
}

$auth = new Auth();

// Semua aksi di file ini hanya untuk laboran.
if (!$auth->checkRole('laboran')) {
    kirimJson(false, 'Akses ditolak. Silakan login sebagai laboran.', null, 403);
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

// Aksi yang mengubah data wajib membawa token CSRF.
$aksiTulis = [
    'lab_create',
    'lab_update',
    'lab_delete',
    'equipment_create',
    'equipment_update',
    'equipment_delete',
];

if (in_array($action, $aksiTulis, true) && !$auth->verifyCsrf($_POST['csrf_token'] ?? '')) {
    kirimJson(false, 'Sesi form kedaluwarsa. Muat ulang halaman lalu coba lagi.', null, 419);
}

$inventory = new LabInventory();

try {
    // ==================================================================
    // CRUD RUANGAN LAB
    // ==================================================================

    // Daftar ruangan + pencarian + filter status.
    if ($action === 'lab_list') {
        $keyword = trim($_GET['q'] ?? '');
        $status  = trim($_GET['status'] ?? '');

        $labs = $inventory->getLabs($keyword, $status);

        kirimJson(true, 'Data ruangan lab berhasil dimuat.', [
            'labs'  => $labs,
            'total' => count($labs),
        ]);
    }

    // Detail satu ruangan (dipakai saat membuka form edit).
    if ($action === 'lab_get') {
        $id = (int) ($_GET['id'] ?? 0);

        $lab = $inventory->getLabById($id);

        if ($lab === null) {
            kirimJson(false, 'Ruangan lab tidak ditemukan.', null, 404);
        }

        kirimJson(true, 'Detail ruangan lab berhasil dimuat.', ['lab' => $lab]);
    }

    // Tambah ruangan baru.
    if ($action === 'lab_create') {
        $newId = $inventory->addLab(labInput());

        kirimJson(true, 'Ruangan lab baru berhasil ditambahkan.', ['id' => $newId], 201);
    }

    // Ubah ruangan.
    if ($action === 'lab_update') {
        $id = (int) ($_POST['id'] ?? 0);

        if ($inventory->getLabById($id) === null) {
            kirimJson(false, 'Ruangan lab tidak ditemukan.', null, 404);
        }

        $inventory->updateLab($id, labInput());

        kirimJson(true, 'Ruangan lab berhasil diperbarui.');
    }

    // Hapus ruangan.
    if ($action === 'lab_delete') {
        $id = (int) ($_POST['id'] ?? 0);

        if ($inventory->getLabById($id) === null) {
            kirimJson(false, 'Ruangan lab tidak ditemukan.', null, 404);
        }

        $inventory->deleteLab($id);

        kirimJson(true, 'Ruangan lab berhasil dihapus.');
    }

    // ==================================================================
    // CRUD ALAT PRAKTIKUM
    // ==================================================================

    // Daftar alat + pencarian + filter kategori.
    if ($action === 'equipment_list') {
        $keyword  = trim($_GET['q'] ?? '');
        $kategori = trim($_GET['kategori'] ?? '');

        $equipments = $inventory->getEquipments($keyword, $kategori);

        kirimJson(true, 'Data alat praktikum berhasil dimuat.', [
            'equipments' => $equipments,
            'total'      => count($equipments),
        ]);
    }

    // Detail satu alat (dipakai saat membuka form edit).
    if ($action === 'equipment_get') {
        $id = (int) ($_GET['id'] ?? 0);

        $equipment = $inventory->getEquipmentById($id);

        if ($equipment === null) {
            kirimJson(false, 'Alat praktikum tidak ditemukan.', null, 404);
        }

        kirimJson(true, 'Detail alat praktikum berhasil dimuat.', ['equipment' => $equipment]);
    }

    // Tambah alat baru.
    if ($action === 'equipment_create') {
        $newId = $inventory->addEquipment(equipmentInput());

        kirimJson(true, 'Alat praktikum baru berhasil ditambahkan.', ['id' => $newId], 201);
    }

    // Ubah alat.
    if ($action === 'equipment_update') {
        $id = (int) ($_POST['id'] ?? 0);

        if ($inventory->getEquipmentById($id) === null) {
            kirimJson(false, 'Alat praktikum tidak ditemukan.', null, 404);
        }

        $inventory->updateEquipment($id, equipmentInput());

        kirimJson(true, 'Alat praktikum berhasil diperbarui.');
    }

    // Hapus alat.
    if ($action === 'equipment_delete') {
        $id = (int) ($_POST['id'] ?? 0);

        if ($inventory->getEquipmentById($id) === null) {
            kirimJson(false, 'Alat praktikum tidak ditemukan.', null, 404);
        }

        $inventory->deleteEquipment($id);

        kirimJson(true, 'Alat praktikum berhasil dihapus.');
    }

    // Daftar kategori alat untuk isi dropdown filter.
    if ($action === 'equipment_categories') {
        kirimJson(true, 'Daftar kategori berhasil dimuat.', [
            'kategori' => $inventory->getKategoriList(),
        ]);
    }

    // Kalau action tidak dikenal.
    kirimJson(false, 'Aksi tidak dikenal.', null, 400);
} catch (InvalidArgumentException $e) {
    // Pesan validasi dari class LabInventory ditampilkan apa adanya.
    kirimJson(false, $e->getMessage(), null, 422);
} catch (PDOException $e) {
    // Contoh: data ini masih terhubung ke transaksi lain (Foreign Key).
    error_log('ajax_inventory PDOException: ' . $e->getMessage());

    if ((string) $e->getCode() === '23000') {
        kirimJson(false, 'Tidak bisa diproses karena data ini masih terhubung dengan data lain.', null, 422);
    }

    kirimJson(false, 'Terjadi kesalahan pada server. Coba lagi.', null, 500);
} catch (Exception $e) {
    // Kesalahan lain dicatat ke log, user hanya melihat pesan umum.
    error_log('ajax_inventory: ' . $e->getMessage());
    kirimJson(false, 'Terjadi kesalahan pada server. Coba lagi.', null, 500);
}
