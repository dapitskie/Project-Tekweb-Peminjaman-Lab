<?php
// Class autentikasi: login, register, cek session & role, token CSRF, dan logout

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/User.php';

class Auth
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public function login($identifier, $password)
    {
        $identifier = is_string($identifier) ? trim($identifier) : '';
        $password   = is_string($password) ? $password : '';

        if ($identifier === '' || $password === '') {
            return false;
        }

        $sql = 'SELECT id, nrp_nip, nama, email, password, role, status
                FROM users
                WHERE email = :email OR nrp_nip = :nrp
                LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':email' => $identifier,
            ':nrp'   => $identifier,
        ]);

        $user = $stmt->fetch();

        if ($user === false || $user['status'] !== 'aktif') {
            return false;
        }

        if (!password_verify($password, $user['password'])) {
            return false;
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['nrp_nip'] = $user['nrp_nip'];
        $_SESSION['nama']    = $user['nama'];
        $_SESSION['email']   = $user['email'];
        $_SESSION['role']    = $user['role'];

        return true;
    }

    public function register($data)
    {
        $userModel = new User();

        if ($userModel->isEmailTaken($data['email'] ?? '') || $userModel->isNrpTaken($data['nrp_nip'] ?? '')) {
            return false;
        }

        $userModel->createUser([
            'nrp_nip'  => $data['nrp_nip'] ?? '',
            'nama'     => $data['nama'] ?? '',
            'email'    => $data['email'] ?? '',
            'password' => $data['password'] ?? '',
            'role'     => 'peminjam',
            'status'   => 'aktif',
        ]);

        return true;
    }

    public function checkSession()
    {
        if (!isset($_SESSION['user_id'])) {
            return false;
        }

        $stmt = $this->db->prepare('SELECT status FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => (int) $_SESSION['user_id']]);

        if ($stmt->fetchColumn() !== 'aktif') {
            $this->logout();
            return false;
        }

        return true;
    }

    public function checkRole($role)
    {
        return $this->checkSession() && isset($_SESSION['role']) && $_SESSION['role'] === $role;
    }

    public function csrfToken()
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    public function verifyCsrf($token)
    {
        if (!is_string($token) || $token === '' || empty($_SESSION['csrf_token'])) {
            return false;
        }

        return hash_equals($_SESSION['csrf_token'], $token);
    }

    public function refreshSession()
    {
        if (!isset($_SESSION['user_id'])) {
            return;
        }

        $stmt = $this->db->prepare('SELECT nrp_nip, nama, email, role, status FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => (int) $_SESSION['user_id']]);
        $user = $stmt->fetch();

        if ($user === false || $user['status'] !== 'aktif') {
            $this->logout();
            return;
        }

        $_SESSION['nrp_nip'] = $user['nrp_nip'];
        $_SESSION['nama']    = $user['nama'];
        $_SESSION['email']   = $user['email'];
        $_SESSION['role']    = $user['role'];
    }

    public function logout()
    {
        $_SESSION = [];

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }
}
