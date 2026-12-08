<?php
/**
 * ajax/ajax_users.php
 *
 * Endpoint AJAX untuk mengelola user. Hanya boleh diakses laboran.
 *
 * Setiap balasan selalu berbentuk JSON:
 *   { "success": true/false, "message": "...", "data": ... }
 *
 * Aksi yang tersedia:
 *   list   : daftar user + pencarian   (GET  ?action=list&q=...)
 *   get    : detail satu user          (GET  ?action=get&id=...)
 *   create : tambah user               (POST)
 *   update : ubah user                 (POST)
 */

require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/User.php';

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

$auth = new Auth();

// Semua aksi di file ini hanya untuk laboran.
if (!$auth->checkRole('laboran')) {
    kirimJson(false, 'Akses ditolak. Silakan login sebagai laboran.', null, 403);
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

// Aksi yang mengubah data wajib membawa token CSRF.
if (($action === 'create' || $action === 'update') && !$auth->verifyCsrf($_POST['csrf_token'] ?? '')) {
    kirimJson(false, 'Sesi form kedaluwarsa. Muat ulang halaman lalu coba lagi.', null, 419);
}

// Ambil input form dan buang spasi di awal/akhir.
$input = [
    'nrp_nip'  => trim($_POST['nrp_nip'] ?? ''),
    'nama'     => trim($_POST['nama'] ?? ''),
    'email'    => trim($_POST['email'] ?? ''),
    'password' => $_POST['password'] ?? '',
    'role'     => $_POST['role'] ?? '',
    'status'   => $_POST['status'] ?? '',
];

$userModel = new User();

try {
    // ------------------------------------------------------------------
    // Ambil daftar user (dengan pencarian).
    // ------------------------------------------------------------------
    if ($action === 'list') {
        $keyword = trim($_GET['q'] ?? '');
        $users   = $userModel->searchUsers($keyword);

        kirimJson(true, 'Data user berhasil dimuat.', [
            'users' => $users,
            'total' => count($users),
        ]);
    }

    // ------------------------------------------------------------------
    // Ambil detail satu user (dipakai saat membuka form edit).
    // ------------------------------------------------------------------
    if ($action === 'get') {
        $user = $userModel->getUserById((int) ($_GET['id'] ?? 0));

        if ($user === null) {
            kirimJson(false, 'User tidak ditemukan.', null, 404);
        }

        kirimJson(true, 'Detail user berhasil dimuat.', ['user' => $user]);
    }

    // ------------------------------------------------------------------
    // Tambah user baru.
    // ------------------------------------------------------------------
    if ($action === 'create') {
        // Role dan status harus sesuai isi ENUM di database.
        if ($input['role'] !== 'laboran' && $input['role'] !== 'peminjam') {
            kirimJson(false, 'Role harus laboran atau peminjam.', null, 422);
        }

        if ($input['status'] !== 'aktif' && $input['status'] !== 'nonaktif') {
            kirimJson(false, 'Status harus aktif atau nonaktif.', null, 422);
        }

        if ($userModel->isEmailTaken($input['email'])) {
            kirimJson(false, 'Email sudah dipakai user lain.', null, 422);
        }

        if ($userModel->isNrpTaken($input['nrp_nip'])) {
            kirimJson(false, 'NRP/NIP sudah dipakai user lain.', null, 422);
        }

        $newId = $userModel->createUser($input);

        kirimJson(true, 'User baru berhasil ditambahkan.', ['id' => $newId], 201);
    }

    // ------------------------------------------------------------------
    // Ubah data user.
    // ------------------------------------------------------------------
    if ($action === 'update') {
        $id = (int) ($_POST['id'] ?? 0);

        if ($userModel->getUserById($id) === null) {
            kirimJson(false, 'User tidak ditemukan.', null, 404);
        }

        if ($input['role'] !== 'laboran' && $input['role'] !== 'peminjam') {
            kirimJson(false, 'Role harus laboran atau peminjam.', null, 422);
        }

        if ($input['status'] !== 'aktif' && $input['status'] !== 'nonaktif') {
            kirimJson(false, 'Status harus aktif atau nonaktif.', null, 422);
        }

        // Laboran tidak boleh menurunkan role atau menonaktifkan akunnya sendiri,
        // karena bisa langsung kehilangan akses ke halaman ini.
        $isSelf = ($id === (int) $_SESSION['user_id']);

        if ($isSelf && ($input['role'] !== 'laboran' || $input['status'] !== 'aktif')) {
            kirimJson(
                false,
                'Akun yang sedang dipakai tidak bisa diturunkan role-nya atau dinonaktifkan.',
                null,
                422
            );
        }

        if ($userModel->isEmailTaken($input['email'], $id)) {
            kirimJson(false, 'Email sudah dipakai user lain.', null, 422);
        }

        if ($userModel->isNrpTaken($input['nrp_nip'], $id)) {
            kirimJson(false, 'NRP/NIP sudah dipakai user lain.', null, 422);
        }

        $userModel->updateUser($id, $input);

        // Kalau yang diubah akun sendiri, data di session ikut diperbarui.
        if ($isSelf) {
            $auth->refreshSession();
        }

        kirimJson(true, 'Data user berhasil diperbarui.');
    }

    // Kalau action tidak dikenal.
    kirimJson(false, 'Aksi tidak dikenal.', null, 400);
} catch (InvalidArgumentException $e) {
    // Pesan validasi dari class User ditampilkan apa adanya.
    kirimJson(false, $e->getMessage(), null, 422);
} catch (Exception $e) {
    // Kesalahan lain dicatat ke log, user hanya melihat pesan umum.
    error_log('ajax_users: ' . $e->getMessage());
    kirimJson(false, 'Terjadi kesalahan pada server. Coba lagi.', null, 500);
}
