<?php
// Endpoint AJAX untuk CRUD data pengguna (khusus laboran)

require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/User.php';

header('Content-Type: application/json; charset=utf-8');

$auth = new Auth();

if (!$auth->checkRole('laboran')) {
    kirimJson(false, 'Akses ditolak. Silakan login sebagai laboran.', null, 403);
}

$action    = bacaInput($_GET, 'action') ?: bacaInput($_POST, 'action');
$aksiTulis = ['create', 'update'];

if (in_array($action, $aksiTulis, true)
    && ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$auth->verifyCsrf(bacaInput($_POST, 'csrf_token')))) {
    kirimJson(false, 'Sesi form habis, silakan muat ulang halaman.', null, 419);
}

$input = [
    'nrp_nip'  => bacaInput($_POST, 'nrp_nip'),
    'nama'     => bacaInput($_POST, 'nama'),
    'email'    => bacaInput($_POST, 'email'),
    'password' => isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '',
    'role'     => bacaInput($_POST, 'role'),
    'status'   => bacaInput($_POST, 'status'),
];

$userModel = new User();

try {
    if ($action === 'list') {
        $keyword = bacaInput($_GET, 'q');
        $users   = $userModel->searchUsers($keyword);

        kirimJson(true, 'Data user berhasil dimuat.', [
            'users' => $users,
            'total' => count($users),
        ]);
    }

    if ($action === 'get') {
        $id   = (int) bacaInput($_GET, 'id');
        $user = $userModel->getUserById($id);

        if ($user === null) {
            kirimJson(false, 'User tidak ditemukan.', null, 404);
        }

        kirimJson(true, 'Detail user berhasil dimuat.', ['user' => $user]);
    }

    if ($action === 'create') {
        if ($userModel->isEmailTaken($input['email'])) {
            kirimJson(false, 'Email sudah dipakai user lain.', null, 422);
        }

        if ($userModel->isNrpTaken($input['nrp_nip'])) {
            kirimJson(false, 'NRP/NIP sudah dipakai user lain.', null, 422);
        }

        $newId = $userModel->createUser($input);
        kirimJson(true, 'User baru berhasil ditambahkan.', ['id' => $newId], 201);
    }

    if ($action === 'update') {
        $id = (int) bacaInput($_POST, 'id');

        if ($userModel->getUserById($id) === null) {
            kirimJson(false, 'User tidak ditemukan.', null, 404);
        }

        $akunSendiri = ($id === (int) $_SESSION['user_id']);
        if ($akunSendiri && ($input['role'] !== 'laboran' || $input['status'] !== 'aktif')) {
            kirimJson(false, 'Akun yang sedang dipakai tidak boleh diturunkan role-nya atau dinonaktifkan.', null, 422);
        }

        if ($userModel->isEmailTaken($input['email'], $id)) {
            kirimJson(false, 'Email sudah dipakai user lain.', null, 422);
        }

        if ($userModel->isNrpTaken($input['nrp_nip'], $id)) {
            kirimJson(false, 'NRP/NIP sudah dipakai user lain.', null, 422);
        }

        $userModel->updateUser($id, $input);

        if ($akunSendiri) {
            $auth->refreshSession();
        }

        kirimJson(true, 'Data user berhasil diperbarui.');
    }

    kirimJson(false, 'Aksi tidak dikenal.', null, 400);
} catch (InvalidArgumentException $e) {
    kirimJson(false, $e->getMessage(), null, 422);
} catch (Exception $e) {
    error_log('ajax_users: ' . $e->getMessage());
    kirimJson(false, 'Terjadi kesalahan pada server.', null, 500);
}
