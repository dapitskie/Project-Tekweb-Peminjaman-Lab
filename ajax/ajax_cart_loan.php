<?php
/**
 * ajax/ajax_cart_loan.php
 *
 * Endpoint katalog, keranjang, dan pengajuan (khusus peminjam).
 * Balasan JSON: { success, message, data }.
 *
 * GET : catalog, cart_get, loan_list, loan_get
 * POST (wajib CSRF): cart_add, cart_update, cart_remove, cart_set_lab,
 *                    checkout, loan_update, loan_cancel
 *
 * Keranjang disimpan di $_SESSION['cart'] sampai diajukan.
 */

require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/LabInventory.php';
require_once __DIR__ . '/../classes/LoanTransaction.php';

header('Content-Type: application/json; charset=utf-8');

function kirimJson($success, $message, $data = null, $status = 200)
{
    http_response_code($status);
    echo json_encode(['success' => $success, 'message' => $message, 'data' => $data]);
    exit;
}

/**
 * Membaca satu input teks. Input berbentuk array dianggap kosong.
 */
function bacaInput($sumber, $nama)
{
    return isset($sumber[$nama]) && is_string($sumber[$nama]) ? trim($sumber[$nama]) : '';
}

function jadwalInput($labId)
{
    return [
        'lab_id'      => $labId,
        'tgl_pinjam'  => bacaInput($_POST, 'tgl_pinjam'),
        'jam_mulai'   => bacaInput($_POST, 'jam_mulai'),
        'jam_selesai' => bacaInput($_POST, 'jam_selesai'),
        'keperluan'   => bacaInput($_POST, 'keperluan'),
    ];
}

/**
 * Mengirim isi keranjang dengan data terbaru. Alat yang hilang atau habis
 * dikeluarkan, dan jumlah yang melebihi stok dipotong.
 */
function kirimKeranjang($inventory)
{
    $items = [];
    $lab   = null;

    foreach ($_SESSION['cart']['items'] as $id => $jumlah) {
        $alat = $inventory->getEquipmentById($id);

        if ($alat === null || (int) $alat['stok_tersedia'] === 0) {
            unset($_SESSION['cart']['items'][$id]);
            continue;
        }

        $alat['jumlah']                 = min($jumlah, (int) $alat['stok_tersedia']);
        $_SESSION['cart']['items'][$id] = $alat['jumlah'];
        $items[]                        = $alat;
    }

    if ($_SESSION['cart']['lab_id'] > 0) {
        $lab = $inventory->getLabById($_SESSION['cart']['lab_id']);

        if ($lab === null || $lab['status'] !== 'tersedia') {
            $lab                        = null;
            $_SESSION['cart']['lab_id'] = 0;
        }
    }

    kirimJson(true, 'Keranjang diperbarui.', ['lab' => $lab, 'items' => $items]);
}

$auth = new Auth();

if (!$auth->checkRole('peminjam')) {
    kirimJson(false, 'Akses ditolak. Silakan login sebagai peminjam.', null, 403);
}

$action    = bacaInput($_GET, 'action') ?: bacaInput($_POST, 'action');
$aksiTulis = ['cart_add', 'cart_update', 'cart_remove', 'cart_set_lab', 'checkout', 'loan_update', 'loan_cancel'];

// Aksi tulis hanya lewat POST dan wajib membawa token CSRF.
if (in_array($action, $aksiTulis, true)
    && ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$auth->verifyCsrf($_POST['csrf_token'] ?? ''))) {
    kirimJson(false, 'Sesi form kedaluwarsa. Muat ulang halaman lalu coba lagi.', null, 419);
}

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = ['lab_id' => 0, 'items' => []];
}

$userId = $_SESSION['user_id'];

try {
    $inventory   = new LabInventory();
    $transaction = new LoanTransaction();

    if ($action === 'catalog') {
        $keyword = bacaInput($_GET, 'q');
        $alat    = [];

        foreach ($inventory->getEquipments($keyword) as $row) {
            if ((int) $row['stok_tersedia'] > 0) {
                $alat[] = $row;
            }
        }

        kirimJson(true, 'Katalog berhasil dimuat.', [
            'labs'       => $inventory->getLabs($keyword, 'tersedia'),
            'equipments' => $alat,
        ]);
    }

    if ($action === 'cart_get') {
        kirimKeranjang($inventory);
    }

    if ($action === 'cart_add' || $action === 'cart_update') {
        $id   = (int) bacaInput($_POST, 'equipment_id');
        $alat = $inventory->getEquipmentById($id);

        if ($alat === null) {
            kirimJson(false, 'Alat praktikum tidak ditemukan.', null, 404);
        }

        $jumlah = $action === 'cart_add'
            ? ($_SESSION['cart']['items'][$id] ?? 0) + 1
            : (int) bacaInput($_POST, 'jumlah');

        if ($jumlah < 1) {
            kirimJson(false, 'Jumlah pinjam minimal 1.', null, 422);
        }

        if ($jumlah > (int) $alat['stok_tersedia']) {
            kirimJson(false, 'Stok ' . $alat['nama_alat'] . ' hanya ' . $alat['stok_tersedia'] . '.', null, 422);
        }

        $_SESSION['cart']['items'][$id] = $jumlah;
        kirimKeranjang($inventory);
    }

    if ($action === 'cart_remove') {
        unset($_SESSION['cart']['items'][(int) bacaInput($_POST, 'equipment_id')]);
        kirimKeranjang($inventory);
    }

    if ($action === 'cart_set_lab') {
        $labId = (int) bacaInput($_POST, 'lab_id');
        $lab   = $labId > 0 ? $inventory->getLabById($labId) : null;

        if ($labId > 0 && ($lab === null || $lab['status'] !== 'tersedia')) {
            kirimJson(false, 'Ruangan lab tidak tersedia.', null, 422);
        }

        $_SESSION['cart']['lab_id'] = $labId;
        kirimKeranjang($inventory);
    }

    if ($action === 'checkout') {
        $data = jadwalInput($_SESSION['cart']['lab_id']);
        $kode = $transaction->createTransaction($userId, $data, $_SESSION['cart']['items']);

        $_SESSION['cart'] = ['lab_id' => 0, 'items' => []];
        kirimJson(true, 'Pengajuan ' . $kode . ' terkirim, menunggu persetujuan.', ['kode' => $kode], 201);
    }

    if ($action === 'loan_list') {
        kirimJson(true, 'Riwayat berhasil dimuat.', ['loans' => $transaction->getUserLoans($userId)]);
    }

    if ($action === 'loan_get') {
        $loan = $transaction->getUserLoan((int) bacaInput($_GET, 'id'), $userId);

        if ($loan === null) {
            kirimJson(false, 'Pengajuan tidak ditemukan.', null, 404);
        }

        // Jumlah yang sedang dipegang pengajuan ini boleh dipakai lagi.
        $dipinjam = array_column($loan['items'], 'jumlah_pinjam', 'equipment_id');
        $pilihan  = [];

        foreach ($inventory->getEquipments() as $alat) {
            $alat['jumlah']   = (int) ($dipinjam[$alat['id']] ?? 0);
            $alat['maksimal'] = (int) $alat['stok_tersedia'] + $alat['jumlah'];

            if ($alat['maksimal'] > 0) {
                $pilihan[] = $alat;
            }
        }

        kirimJson(true, 'Detail pengajuan berhasil dimuat.', [
            'loan'       => $loan,
            'labs'       => $inventory->getLabs('', 'tersedia'),
            'equipments' => $pilihan,
        ]);
    }

    if ($action === 'loan_update') {
        $items = isset($_POST['items']) && is_array($_POST['items']) ? $_POST['items'] : [];
        $data  = jadwalInput(bacaInput($_POST, 'lab_id'));

        $transaction->updatePendingLoan((int) bacaInput($_POST, 'id'), $userId, $data, $items);
        kirimJson(true, 'Pengajuan berhasil diperbarui.');
    }

    if ($action === 'loan_cancel') {
        $transaction->cancelPendingLoan((int) bacaInput($_POST, 'id'), $userId);
        kirimJson(true, 'Pengajuan dibatalkan dan dihapus, stok dikembalikan.');
    }

    kirimJson(false, 'Aksi tidak dikenal.', null, 400);
} catch (InvalidArgumentException $e) {
    kirimJson(false, $e->getMessage(), null, 422);
} catch (Exception $e) {
    error_log('ajax_cart_loan: ' . $e->getMessage());
    kirimJson(false, 'Terjadi kesalahan pada server. Coba lagi.', null, 500);
}
