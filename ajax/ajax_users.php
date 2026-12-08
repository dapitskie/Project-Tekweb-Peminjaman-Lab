<?php
declare(strict_types=1);

/**
 * ajax/ajax_users.php
 *
 * Endpoint AJAX untuk manajemen user (khusus role laboran).
 * Selalu membalas JSON dengan format:
 *   { "success": bool, "message": string, "data": mixed }
 *
 * Aksi yang tersedia:
 *   - list   : daftar user + live search  (GET  ?action=list&q=...)
 *   - get    : detail satu user           (GET  ?action=get&id=...)
 *   - create : tambah user                (POST)
 *   - update : ubah user                  (POST)
 */

require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/User.php';

header('Content-Type: application/json; charset=utf-8');

const ROLE_OPTIONS   = ['laboran', 'peminjam'];
const STATUS_OPTIONS = ['aktif', 'nonaktif'];

$auth = new Auth();

/**
 * Mengirim balasan JSON lalu menghentikan eksekusi.
 */
function respond(bool $success, string $message, mixed $data = null, int $status = 200): never
{
    http_response_code($status);

    echo json_encode(
        ['success' => $success, 'message' => $message, 'data' => $data],
        JSON_UNESCAPED_UNICODE
    );

    exit;
}

/**
 * Menyusun data user dari input request, hanya field yang dikenal.
 *
 * @param array<string, mixed> $input
 * @return array<string, string>
 */
function collectUserInput(array $input): array
{
    $fields = ['nrp_nip', 'nama', 'email', 'password', 'role', 'status'];
    $data   = [];

    foreach ($fields as $field) {
        $data[$field] = trim((string) ($input[$field] ?? ''));
    }

    return $data;
}

/**
 * Memvalidasi nilai role dan status agar sesuai ENUM database.
 *
 * @param array<string, string> $data
 */
function validateUserInput(array $data, bool $isCreate): void
{
    if (!in_array($data['role'], ROLE_OPTIONS, true)) {
        throw new InvalidArgumentException('Role harus laboran atau peminjam.');
    }

    if (!in_array($data['status'], STATUS_OPTIONS, true)) {
        throw new InvalidArgumentException('Status harus aktif atau nonaktif.');
    }

    if ($isCreate && $data['password'] === '') {
        throw new InvalidArgumentException('Password wajib diisi untuk user baru.');
    }
}

/* ---------------------------------------------------------------------
 * Semua aksi butuh login laboran.
 * ------------------------------------------------------------------- */
if (!$auth->checkRole('laboran')) {
    respond(false, 'Akses ditolak. Silakan login sebagai laboran.', null, 403);
}

/* ---------------------------------------------------------------------
 * Semua aksi pengubah data wajib menyertakan token CSRF.
 * ------------------------------------------------------------------- */
$action = (string) ($_GET['action'] ?? $_POST['action'] ?? '');

if (in_array($action, ['create', 'update'], true) && !$auth->verifyCsrf($_POST['csrf_token'] ?? null)) {
    respond(false, 'Sesi form kedaluwarsa. Muat ulang halaman lalu coba lagi.', null, 419);
}

$userModel = new User();

try {
    switch ($action) {
        case 'list':
            $keyword = (string) ($_GET['q'] ?? '');
            $users   = $userModel->searchUsers($keyword);

            respond(true, 'Data user berhasil dimuat.', [
                'users' => $users,
                'total' => count($users),
                'q'     => $keyword,
            ]);

        case 'get':
            $user = $userModel->getUserById((int) ($_GET['id'] ?? 0));

            if ($user === null) {
                respond(false, 'User tidak ditemukan.', null, 404);
            }

            respond(true, 'Detail user berhasil dimuat.', ['user' => $user]);

        case 'create':
            $data = collectUserInput($_POST);
            validateUserInput($data, true);

            if ($userModel->isEmailTaken($data['email'])) {
                respond(false, 'Email sudah dipakai user lain.', null, 422);
            }

            if ($userModel->isNrpTaken($data['nrp_nip'])) {
                respond(false, 'NRP/NIP sudah dipakai user lain.', null, 422);
            }

            $newId = $userModel->createUser($data);

            respond(true, 'User baru berhasil ditambahkan.', ['id' => $newId], 201);

        case 'update':
            $id   = (int) ($_POST['id'] ?? 0);
            $data = collectUserInput($_POST);
            validateUserInput($data, false);

            if ($userModel->getUserById($id) === null) {
                respond(false, 'User tidak ditemukan.', null, 404);
            }

            // Cegah laboran mengunci dirinya sendiri dari sistem.
            if ($id === (int) $_SESSION['user_id']
                && ($data['role'] !== 'laboran' || $data['status'] !== 'aktif')
            ) {
                respond(
                    false,
                    'Akun yang sedang dipakai tidak bisa diturunkan role-nya atau dinonaktifkan.',
                    null,
                    422
                );
            }

            if ($userModel->isEmailTaken($data['email'], $id)) {
                respond(false, 'Email sudah dipakai user lain.', null, 422);
            }

            if ($userModel->isNrpTaken($data['nrp_nip'], $id)) {
                respond(false, 'NRP/NIP sudah dipakai user lain.', null, 422);
            }

            $userModel->updateUser($id, $data);

            // Bila yang diubah adalah akun sendiri, samakan data di session.
            if ($id === (int) $_SESSION['user_id']) {
                $auth->refreshSession();
            }

            respond(true, 'Data user berhasil diperbarui.');

        default:
            respond(false, 'Aksi tidak dikenal.', null, 400);
    }
} catch (InvalidArgumentException $e) {
    respond(false, $e->getMessage(), null, 422);
} catch (Throwable $e) {
    error_log('[ajax_users] ' . $e->getMessage());
    respond(false, 'Terjadi kesalahan pada server. Coba lagi.', null, 500);
}
