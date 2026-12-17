<?php
// Endpoint AJAX verifikasi peminjaman, pengembalian alat, dan ringkasan dashboard (khusus laboran)

require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/LoanApproval.php';

header('Content-Type: application/json; charset=utf-8');

$auth = new Auth();

if (!$auth->checkRole('laboran')) {
    kirimJson(false, 'Akses ditolak. Silakan login sebagai laboran.', null, 403);
}

$action    = bacaInput($_GET, 'action') ?: bacaInput($_POST, 'action');
$aksiTulis = ['verify', 'return'];

if (in_array($action, $aksiTulis, true)
    && ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$auth->verifyCsrf(bacaInput($_POST, 'csrf_token')))) {
    kirimJson(false, 'Sesi form habis, silakan muat ulang halaman.', null, 419);
}

$approval = new LoanApproval();

try {
    if ($action === 'list') {
        $status  = bacaInput($_GET, 'status');
        $keyword = bacaInput($_GET, 'q');
        $loans   = $approval->getAllTransactions($status, $keyword);

        kirimJson(true, 'Daftar transaksi berhasil dimuat.', [
            'loans' => $loans,
            'total' => count($loans),
        ]);
    }

    if ($action === 'detail') {
        $id   = (int) bacaInput($_GET, 'id');
        $loan = $approval->getTransactionById($id);

        if ($loan === null) {
            kirimJson(false, 'Transaksi tidak ditemukan.', null, 404);
        }

        kirimJson(true, 'Detail transaksi berhasil dimuat.', [
            'loan' => $loan,
        ]);
    }

    if ($action === 'verify') {
        $loanId    = (int) bacaInput($_POST, 'loan_id');
        $keputusan = bacaInput($_POST, 'keputusan');
        $catatan   = bacaInput($_POST, 'catatan_laboran');
        $laboranId = (int) $_SESSION['user_id'];

        $approval->verifyLoan($loanId, $laboranId, $keputusan, $catatan);

        if ($keputusan === 'disetujui') {
            kirimJson(true, 'Pengajuan peminjaman berhasil disetujui.');
        } else {
            kirimJson(true, 'Pengajuan ditolak dan stok alat sudah dikembalikan.');
        }
    }

    if ($action === 'return') {
        $loanId         = (int) bacaInput($_POST, 'loan_id');
        $kondisi        = isset($_POST['kondisi']) && is_array($_POST['kondisi']) ? $_POST['kondisi'] : [];
        $catatanAlat    = isset($_POST['catatan_kembali']) && is_array($_POST['catatan_kembali']) ? $_POST['catatan_kembali'] : [];
        $catatanLaboran = bacaInput($_POST, 'catatan_laboran');

        $approval->processReturn($loanId, $kondisi, $catatanAlat, $catatanLaboran);

        kirimJson(true, 'Pengembalian berhasil disimpan dan stok alat sudah bertambah kembali.');
    }

    if ($action === 'summary') {
        $ringkasan = $approval->getDashboardSummary();
        kirimJson(true, 'Data dashboard berhasil dimuat.', $ringkasan);
    }

    kirimJson(false, 'Aksi tidak dikenal.', null, 400);
} catch (InvalidArgumentException $e) {
    kirimJson(false, $e->getMessage(), null, 422);
} catch (Exception $e) {
    error_log('ajax_return_report: ' . $e->getMessage());
    kirimJson(false, 'Terjadi kesalahan pada server.', null, 500);
}
