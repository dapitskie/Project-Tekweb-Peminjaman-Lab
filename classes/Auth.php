<?php
/**
 * classes/Auth.php
 *
 * Class untuk urusan login, register, cek session, dan logout.
 * Session dipakai untuk mengingat siapa yang sedang login.
 */

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/User.php';

class Auth
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
        $this->startSession();
    }

    /**
     * Login memakai email ATAU NRP/NIP.
     * Akun dengan status "nonaktif" tidak boleh login.
     *
     * @return bool true kalau login berhasil
     */
    public function login($identifier, $password)
    {
        $identifier = trim($identifier);

        if ($identifier === '' || $password === '') {
            return false;
        }

        // Cari user berdasarkan email atau NRP/NIP.
        // Nama parameter sengaja dibedakan (:email dan :nrp) karena
        // PDO tidak mengizinkan satu nama parameter dipakai dua kali.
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

        // User tidak ada atau sedang nonaktif.
        if ($user === false || $user['status'] !== 'aktif') {
            return false;
        }

        // Cocokkan password yang diketik dengan hash di database.
        if (!password_verify($password, $user['password'])) {
            return false;
        }

        $this->saveSession($user);

        return true;
    }

    /**
     * Mendaftarkan akun baru dari halaman register.
     * Role selalu "peminjam" supaya pendaftar tidak bisa jadi laboran.
     *
     * @return bool false kalau email atau NRP/NIP sudah dipakai
     */
    public function register($data)
    {
        $userModel = new User();

        if ($userModel->isEmailTaken($data['email']) || $userModel->isNrpTaken($data['nrp_nip'])) {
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
     * Mengecek apakah user masih login dan akunnya masih aktif.
     * Kalau akun sudah dinonaktifkan, session langsung dihapus.
     */
    public function checkSession()
    {
        if (!isset($_SESSION['user_id'])) {
            return false;
        }

        $stmt = $this->db->prepare('SELECT status FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $_SESSION['user_id']]);

        if ($stmt->fetchColumn() !== 'aktif') {
            $this->logout();

            return false;
        }

        return true;
    }

    /**
     * Cek session sekaligus role.
     * Contoh: $auth->checkRole('laboran')
     */
    public function checkRole($role)
    {
        return $this->checkSession() && $_SESSION['role'] === $role;
    }

    /**
     * Mengambil token CSRF milik session ini.
     * Token dipakai di form supaya form hanya bisa dikirim dari halaman kita.
     */
    public function csrfToken()
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    /**
     * Membandingkan token dari form dengan token di session.
     */
    public function verifyCsrf($token)
    {
        if (!is_string($token) || $token === '') {
            return false;
        }

        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }

    /**
     * Memperbarui data user di session setelah akunnya diubah sendiri.
     * Kalau akun ternyata sudah nonaktif, langsung logout.
     */
    public function refreshSession()
    {
        if (!isset($_SESSION['user_id'])) {
            return;
        }

        $stmt = $this->db->prepare(
            'SELECT nrp_nip, nama, email, role, status FROM users WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $_SESSION['user_id']]);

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

    /**
     * Menghapus session lalu mengembalikan user ke halaman login.
     */
    public function logout()
    {
        $_SESSION = [];

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    /**
     * Menyalakan session dengan cookie yang aman.
     */
    private function startSession()
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        session_set_cookie_params([
            'httponly' => true,   // cookie tidak bisa dibaca JavaScript
            'samesite' => 'Lax',  // mengurangi risiko CSRF
            'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
        ]);

        session_start();
    }

    /**
     * Menyimpan data user ke session.
     * session_regenerate_id() dipakai supaya ID session lama tidak bisa dibajak.
     */
    private function saveSession($user)
    {
        session_regenerate_id(true);

        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['nrp_nip'] = $user['nrp_nip'];
        $_SESSION['nama']    = $user['nama'];
        $_SESSION['email']   = $user['email'];
        $_SESSION['role']    = $user['role'];
    }
}
