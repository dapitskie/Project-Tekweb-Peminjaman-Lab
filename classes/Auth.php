<?php
declare(strict_types=1);

/**
 * classes/Auth.php
 *
 * Class autentikasi berbasis PHP Session.
 * Menangani login, register, pengecekan session/role, dan logout.
 */

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/User.php';

class Auth
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
        $this->startSession();
    }

    /**
     * Login memakai email atau NRP/NIP.
     * Akun berstatus nonaktif tidak dapat login.
     */
    public function login(string $identifier, string $password): bool
    {
        $identifier = trim($identifier);

        if ($identifier === '' || $password === '') {
            return false;
        }

        $stmt = $this->db->prepare(
            'SELECT id, nrp_nip, nama, email, password, role, status
             FROM users
             WHERE email = :email OR nrp_nip = :nrp_nip
             LIMIT 1'
        );
        $stmt->execute([
            'email'   => $identifier,
            'nrp_nip' => $identifier,
        ]);

        $user = $stmt->fetch();

        if ($user === false || $user['status'] !== 'aktif') {
            return false;
        }

        if (!password_verify($password, $user['password'])) {
            return false;
        }

        $this->storeSession($user);

        return true;
    }

    /**
     * Mendaftarkan akun peminjam baru.
     * Role selalu 'peminjam' agar pendaftar tidak bisa membuat akun laboran.
     *
     * @param array<string, string> $data
     *
     * @throws InvalidArgumentException jika data wajib kosong atau email tidak valid
     */
    public function register(array $data): bool
    {
        $userModel = new User();

        if ($userModel->isEmailTaken((string) ($data['email'] ?? ''))
            || $userModel->isNrpTaken((string) ($data['nrp_nip'] ?? ''))
        ) {
            return false;
        }

        $userModel->createUser([
            'nrp_nip'  => $data['nrp_nip'],
            'nama'     => $data['nama'],
            'email'    => $data['email'],
            'password' => $data['password'],
            'role'     => 'peminjam',
            'status'   => 'aktif',
        ]);

        return true;
    }

    /**
     * Mengecek apakah ada session login yang valid.
     * Akun yang sudah dinonaktifkan otomatis di-logout.
     */
    public function checkSession(): bool
    {
        if (!isset($_SESSION['user_id'], $_SESSION['role'])) {
            return false;
        }

        $stmt = $this->db->prepare('SELECT status FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => (int) $_SESSION['user_id']]);

        if ($stmt->fetchColumn() !== 'aktif') {
            $this->logout();
            return false;
        }

        return true;
    }

    /**
     * Mengecek session login sekaligus role user.
     */
    public function checkRole(string $role): bool
    {
        return $this->checkSession() && $_SESSION['role'] === $role;
    }

    /**
     * Menyegarkan data user di session setelah akunnya sendiri diubah
     * (misalnya nama atau email). Akun nonaktif langsung di-logout.
     */
    public function refreshSession(): void
    {
        if (!isset($_SESSION['user_id'])) {
            return;
        }

        $stmt = $this->db->prepare(
            'SELECT id, nrp_nip, nama, email, role, status
             FROM users
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => (int) $_SESSION['user_id']]);

        $user = $stmt->fetch();

        if ($user === false || $user['status'] !== 'aktif') {
            $this->logout();
            return;
        }

        $_SESSION['nrp_nip'] = (string) $user['nrp_nip'];
        $_SESSION['nama']    = (string) $user['nama'];
        $_SESSION['email']   = (string) $user['email'];
        $_SESSION['role']    = (string) $user['role'];
    }

    /**
     * Mengambil token CSRF untuk session aktif.
     */
    public function csrfToken(): string
    {
        $this->startSession();

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    /**
     * Memverifikasi token CSRF dari form atau header AJAX.
     */
    public function verifyCsrf(?string $token): bool
    {
        return is_string($token)
            && $token !== ''
            && isset($_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $token);
    }

    /**
     * Menghapus data session dan cookie session.
     */
    public function logout(): void
    {
        $_SESSION = [];

        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();

            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();
    }

    /**
     * Memulai session dengan opsi cookie yang aman.
     */
    private function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        session_set_cookie_params([
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => isset($_SERVER['HTTPS'])
                          && $_SERVER['HTTPS'] !== ''
                          && $_SERVER['HTTPS'] !== 'off',
        ]);

        session_start();
    }

    /**
     * Menyimpan identitas user ke session dan mencegah session fixation.
     *
     * @param array<string, mixed> $user
     */
    private function storeSession(array $user): void
    {
        $this->startSession();
        session_regenerate_id(true);

        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['nrp_nip'] = (string) $user['nrp_nip'];
        $_SESSION['nama']    = (string) $user['nama'];
        $_SESSION['email']   = (string) $user['email'];
        $_SESSION['role']    = (string) $user['role'];
    }
}
