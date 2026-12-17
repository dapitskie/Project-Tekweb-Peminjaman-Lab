<?php
// Endpoint AJAX keranjang POS dan pengajuan peminjaman (khusus role peminjam)

require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/LabInventory.php';
require_once __DIR__ . '/../classes/LoanTransaction.php';

header('Content-Type: application/json; charset=utf-8');

function kirimIsiKeranjang($inventory)
{
    $items = [];
    $lab   = null;

    foreach ($_SESSION['cart']['items'] as $id => $jumlah) {
        $alat = $inventory->getEquipmentById($id);

        if ($alat === null || (int) $alat['stok_tersedia'] === 0) {
            unset($_SESSION['cart']['items'][$id]);
            continue;
        }

        if ($jumlah > (int) $alat['stok_tersedia']) {
            $jumlah = (int) $alat['stok_tersedia'];
        }

        $alat['jumlah']                 = $jumlah;
        $_SESSION['cart']['items'][$id] = $jumlah;
        $items[]                        = $alat;
    }

    if ($_SESSION['cart']['lab_id'] > 0) {
        $lab = $inventory->getLabById($_SESSION['cart']['lab_id']);
        if ($lab === null || $lab['status'] !== 'tersedia') {
            $lab                        = null;
            $_SESSION['cart']['lab_id'] = 0;
        }
    }

    kirimJson(true, 'Keranjang diperbarui.', [
        'lab'   => $lab,
        'items' => $items,
    ]);
}

$auth = new Auth();

if (!$auth->checkRole('peminjam')) {
    kirimJson(false, 'Akses ditolak. Silakan login sebagai peminjam.', null, 403);
}

$action    = bacaInput($_GET, 'action') ?: bacaInput($_POST, 'action');
$aksiTulis = ['cart_add', 'cart_update', 'cart_remove', 'cart_set_lab', 'checkout', 'loan_update', 'loan_cancel'];

if (in_array($action, $aksiTulis, true)
    && ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$auth->verifyCsrf(bacaInput($_POST, 'csrf_token')))) {
    kirimJson(false, 'Sesi form habis, silakan muat ulang halaman.', null, 419);
}

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = ['lab_id' => 0, 'items' => []];
}

$userId = (int) $_SESSION['user_id'];

try {
    $inventory   = new LabInventory();
    $transaction = new LoanTransaction();

    if ($action === 'catalog') {
        $keyword  = bacaInput($_GET, 'q');
        $alatSiap = [];

        foreach ($inventory->getEquipments($keyword) as $row) {
            if ((int) $row['stok_tersedia'] > 0) {
                $alatSiap[] = $row;
            }
        }

        kirimJson(true, 'Katalog berhasil dimuat.', [
            'labs'       => $inventory->getLabs($keyword, 'tersedia'),
            'equipments' => $alatSiap,
        ]);
    }

    if ($action === 'cart_get') {
        kirimIsiKeranjang($inventory);
    }

    if ($action === 'cart_add' || $action === 'cart_update') {
        $id   = (int) bacaInput($_POST, 'equipment_id');
        $alat = $inventory->getEquipmentById($id);

        if ($alat === null) {
            kirimJson(false, 'Alat praktikum tidak ditemukan.', null, 404);
        }

        if ($action === 'cart_add') {
            $jumlah = (int) ($_SESSION['cart']['items'][$id] ?? 0) + 1;
        } else {
            $jumlah = (int) bacaInput($_POST, 'jumlah');
        }

        if ($jumlah < 1) {
            kirimJson(false, 'Jumlah pinjam minimal 1.', null, 422);
        }

        if ($jumlah > (int) $alat['stok_tersedia']) {
            kirimJson(false, 'Stok tersedia untuk ' . $alat['nama_alat'] . ' hanya ' . $alat['stok_tersedia'] . '.', null, 422);
        }

        $_SESSION['cart']['items'][$id] = $jumlah;
        kirimIsiKeranjang($inventory);
    }

    if ($action === 'cart_remove') {
        $id = (int) bacaInput($_POST, 'equipment_id');
        unset($_SESSION['cart']['items'][$id]);
        kirimIsiKeranjang($inventory);
    }

    if ($action === 'cart_set_lab') {
        $labId = (int) bacaInput($_POST, 'lab_id');
        if ($labId > 0) {
            $lab = $inventory->getLabById($labId);
            if ($lab === null || $lab['status'] !== 'tersedia') {
                kirimJson(false, 'Ruangan lab tidak tersedia.', null, 422);
            }
        }

        $_SESSION['cart']['lab_id'] = $labId > 0 ? $labId : 0;
        kirimIsiKeranjang($inventory);
    }

    if ($action === 'checkout') {
        $dataJadwal = [
            'lab_id'      => $_SESSION['cart']['lab_id'],
            'tgl_pinjam'  => bacaInput($_POST, 'tgl_pinjam'),
            'jam_mulai'   => bacaInput($_POST, 'jam_mulai'),
            'jam_selesai' => bacaInput($_POST, 'jam_selesai'),
            'keperluan'   => bacaInput($_POST, 'keperluan'),
        ];

        $kode = $transaction->createTransaction($userId, $dataJadwal, $_SESSION['cart']['items']);
        $_SESSION['cart'] = ['lab_id' => 0, 'items' => []];

        kirimJson(true, 'Pengajuan ' . $kode . ' berhasil dikirim dan menunggu persetujuan laboran.', ['kode' => $kode], 201);
    }

    if ($action === 'loan_list') {
        kirimJson(true, 'Riwayat peminjaman berhasil dimuat.', [
            'loans' => $transaction->getUserLoans($userId),
        ]);
    }

    if ($action === 'loan_get') {
        $loan = $transaction->getUserLoan((int) bacaInput($_GET, 'id'), $userId);
        if ($loan === null) {
            kirimJson(false, 'Data pengajuan tidak ditemukan.', null, 404);
        }

        $sedangDipinjam = [];
        foreach ($loan['items'] as $it) {
            $sedangDipinjam[(int) $it['equipment_id']] = (int) $it['jumlah_pinjam'];
        }

        $pilihanAlat = [];
        foreach ($inventory->getEquipments() as $alat) {
            $idAlat           = (int) $alat['id'];
            $alat['jumlah']   = $sedangDipinjam[$idAlat] ?? 0;
            $alat['maksimal'] = (int) $alat['stok_tersedia'] + $alat['jumlah'];

            if ($alat['maksimal'] > 0) {
                $pilihanAlat[] = $alat;
            }
        }

        kirimJson(true, 'Detail pengajuan berhasil dimuat.', [
            'loan'       => $loan,
            'labs'       => $inventory->getLabs('', 'tersedia'),
            'equipments' => $pilihanAlat,
        ]);
    }

    if ($action === 'loan_update') {
        $id    = (int) bacaInput($_POST, 'id');
        $items = isset($_POST['items']) && is_array($_POST['items']) ? $_POST['items'] : [];
        $data  = [
            'lab_id'      => bacaInput($_POST, 'lab_id'),
            'tgl_pinjam'  => bacaInput($_POST, 'tgl_pinjam'),
            'jam_mulai'   => bacaInput($_POST, 'jam_mulai'),
            'jam_selesai' => bacaInput($_POST, 'jam_selesai'),
            'keperluan'   => bacaInput($_POST, 'keperluan'),
        ];

        $transaction->updatePendingLoan($id, $userId, $data, $items);
        kirimJson(true, 'Pengajuan peminjaman berhasil diperbarui.');
    }

    if ($action === 'loan_cancel') {
        $id = (int) bacaInput($_POST, 'id');
        $transaction->cancelPendingLoan($id, $userId);
        kirimJson(true, 'Pengajuan dibatalkan dan stok alat sudah dikembalikan.');
    }

    kirimJson(false, 'Aksi tidak dikenal.', null, 400);
} catch (InvalidArgumentException $e) {
    kirimJson(false, $e->getMessage(), null, 422);
} catch (Exception $e) {
    error_log('ajax_cart_loan: ' . $e->getMessage());
    kirimJson(false, 'Terjadi kesalahan pada server.', null, 500);
}
