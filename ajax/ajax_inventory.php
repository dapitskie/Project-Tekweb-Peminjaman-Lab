<?php
// Endpoint AJAX CRUD ruangan lab dan inventaris alat praktikum (khusus laboran)

require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/LabInventory.php';

header('Content-Type: application/json; charset=utf-8');

$auth = new Auth();

if (!$auth->checkRole('laboran')) {
    kirimJson(false, 'Akses ditolak. Silakan login sebagai laboran.', null, 403);
}

$action = bacaInput($_GET, 'action') ?: bacaInput($_POST, 'action');
$aksiTulis = [
    'lab_create', 'lab_update', 'lab_delete',
    'equipment_create', 'equipment_update', 'equipment_delete',
];

if (in_array($action, $aksiTulis, true)
    && ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$auth->verifyCsrf(bacaInput($_POST, 'csrf_token')))) {
    kirimJson(false, 'Sesi form habis, silakan muat ulang halaman.', null, 419);
}

$inventory = new LabInventory();

try {
    // --- Ruangan Lab ---
    if ($action === 'lab_list') {
        $labs = $inventory->getLabs(bacaInput($_GET, 'q'), bacaInput($_GET, 'status'));
        kirimJson(true, 'Data ruangan berhasil dimuat.', [
            'labs'  => $labs,
            'total' => count($labs),
        ]);
    }

    if ($action === 'lab_get') {
        $lab = $inventory->getLabById((int) bacaInput($_GET, 'id'));
        if ($lab === null) {
            kirimJson(false, 'Ruangan lab tidak ditemukan.', null, 404);
        }
        kirimJson(true, 'Detail ruangan dimuat.', ['lab' => $lab]);
    }

    if ($action === 'lab_create') {
        $newId = $inventory->addLab([
            'kode_lab'  => bacaInput($_POST, 'kode_lab'),
            'nama_lab'  => bacaInput($_POST, 'nama_lab'),
            'lokasi'    => bacaInput($_POST, 'lokasi'),
            'kapasitas' => bacaInput($_POST, 'kapasitas'),
            'status'    => bacaInput($_POST, 'status') ?: 'tersedia',
        ]);
        kirimJson(true, 'Ruangan lab baru berhasil ditambahkan.', ['id' => $newId], 201);
    }

    if ($action === 'lab_update') {
        $id = (int) bacaInput($_POST, 'id');
        if ($inventory->getLabById($id) === null) {
            kirimJson(false, 'Ruangan lab tidak ditemukan.', null, 404);
        }
        $inventory->updateLab($id, [
            'kode_lab'  => bacaInput($_POST, 'kode_lab'),
            'nama_lab'  => bacaInput($_POST, 'nama_lab'),
            'lokasi'    => bacaInput($_POST, 'lokasi'),
            'kapasitas' => bacaInput($_POST, 'kapasitas'),
            'status'    => bacaInput($_POST, 'status') ?: 'tersedia',
        ]);
        kirimJson(true, 'Data ruangan lab berhasil diperbarui.');
    }

    if ($action === 'lab_delete') {
        $id = (int) bacaInput($_POST, 'id');
        if ($inventory->getLabById($id) === null) {
            kirimJson(false, 'Ruangan lab tidak ditemukan.', null, 404);
        }
        $inventory->deleteLab($id);
        kirimJson(true, 'Ruangan lab berhasil dihapus.');
    }

    // --- Inventaris Alat ---
    if ($action === 'equipment_list') {
        $equipments = $inventory->getEquipments(bacaInput($_GET, 'q'), bacaInput($_GET, 'kategori'));
        kirimJson(true, 'Data alat berhasil dimuat.', [
            'equipments' => $equipments,
            'total'      => count($equipments),
        ]);
    }

    if ($action === 'equipment_get') {
        $alat = $inventory->getEquipmentById((int) bacaInput($_GET, 'id'));
        if ($alat === null) {
            kirimJson(false, 'Alat praktikum tidak ditemukan.', null, 404);
        }
        kirimJson(true, 'Detail alat dimuat.', ['equipment' => $alat]);
    }

    if ($action === 'equipment_create') {
        $newId = $inventory->addEquipment([
            'kode_alat'  => bacaInput($_POST, 'kode_alat'),
            'nama_alat'  => bacaInput($_POST, 'nama_alat'),
            'kategori'   => bacaInput($_POST, 'kategori'),
            'stok_total' => bacaInput($_POST, 'stok_total'),
            'kondisi'    => bacaInput($_POST, 'kondisi'),
        ]);
        kirimJson(true, 'Alat praktikum baru berhasil ditambahkan.', ['id' => $newId], 201);
    }

    if ($action === 'equipment_update') {
        $id = (int) bacaInput($_POST, 'id');
        if ($inventory->getEquipmentById($id) === null) {
            kirimJson(false, 'Alat praktikum tidak ditemukan.', null, 404);
        }
        $inventory->updateEquipment($id, [
            'kode_alat'  => bacaInput($_POST, 'kode_alat'),
            'nama_alat'  => bacaInput($_POST, 'nama_alat'),
            'kategori'   => bacaInput($_POST, 'kategori'),
            'stok_total' => bacaInput($_POST, 'stok_total'),
            'kondisi'    => bacaInput($_POST, 'kondisi'),
        ]);
        kirimJson(true, 'Data alat praktikum berhasil diperbarui.');
    }

    if ($action === 'equipment_delete') {
        $id = (int) bacaInput($_POST, 'id');
        if ($inventory->getEquipmentById($id) === null) {
            kirimJson(false, 'Alat praktikum tidak ditemukan.', null, 404);
        }
        $inventory->deleteEquipment($id);
        kirimJson(true, 'Alat praktikum berhasil dihapus.');
    }

    if ($action === 'equipment_categories') {
        kirimJson(true, 'Daftar kategori dimuat.', [
            'kategori' => $inventory->getKategoriList(),
        ]);
    }

    kirimJson(false, 'Aksi tidak dikenal.', null, 400);
} catch (InvalidArgumentException $e) {
    kirimJson(false, $e->getMessage(), null, 422);
} catch (PDOException $e) {
    error_log('ajax_inventory PDOException: ' . $e->getMessage());
    if ((string) $e->getCode() === '23000') {
        kirimJson(false, 'Data tidak bisa dihapus karena sudah pernah dipakai pada transaksi peminjaman.', null, 422);
    }
    kirimJson(false, 'Terjadi kesalahan database.', null, 500);
} catch (Exception $e) {
    error_log('ajax_inventory: ' . $e->getMessage());
    kirimJson(false, 'Terjadi kesalahan pada server.', null, 500);
}
