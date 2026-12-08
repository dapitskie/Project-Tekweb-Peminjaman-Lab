<?php
/**
 * classes/User.php
 *
 * Class untuk mengelola data user (tabel users):
 * menampilkan, mencari, menambah, mengubah, dan mengecek duplikat.
 * Validasi input juga ditaruh di sini supaya semua pemanggil
 * (halaman maupun AJAX) memakai aturan yang sama.
 */

require_once __DIR__ . '/../config/Database.php';

class User
{
    private $db;

    // Panjang minimal password.
    private const MIN_PASSWORD = 8;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Mengambil semua user, diurutkan berdasarkan nama.
     */
    public function getAllUsers()
    {
        return $this->findUsers('');
    }

    /**
     * Mencari user berdasarkan nama, NRP/NIP, atau email.
     */
    public function searchUsers($keyword)
    {
        return $this->findUsers(trim($keyword));
    }

    /**
     * Mengambil satu user berdasarkan id.
     * Mengembalikan null kalau tidak ditemukan.
     */
    public function getUserById($id)
    {
        $sql = 'SELECT id, nrp_nip, nama, email, role, status, created_at, updated_at
                FROM users
                WHERE id = :id
                LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);

        $user = $stmt->fetch();

        return $user === false ? null : $user;
    }

    /**
     * Menambah user baru. Password disimpan dalam bentuk hash.
     *
     * @return int id user yang baru dibuat
     */
    public function createUser($data)
    {
        $this->validate($data, true);

        $sql = 'INSERT INTO users (nrp_nip, nama, email, password, role, status)
                VALUES (:nrp_nip, :nama, :email, :password, :role, :status)';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':nrp_nip'  => trim($data['nrp_nip']),
            ':nama'     => trim($data['nama']),
            ':email'    => trim($data['email']),
            ':password' => password_hash($data['password'], PASSWORD_DEFAULT),
            ':role'     => $data['role'],
            ':status'   => $data['status'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Mengubah data user.
     * Password hanya diganti kalau kolomnya diisi.
     */
    public function updateUser($id, $data)
    {
        $this->validate($data, false);

        $sql = 'UPDATE users
                SET nrp_nip = :nrp_nip,
                    nama    = :nama,
                    email   = :email,
                    role    = :role,
                    status  = :status';

        $params = [
            ':nrp_nip' => trim($data['nrp_nip']),
            ':nama'    => trim($data['nama']),
            ':email'   => trim($data['email']),
            ':role'    => $data['role'],
            ':status'  => $data['status'],
            ':id'      => $id,
        ];

        // Password hanya ikut diubah kalau diisi.
        if (!empty($data['password'])) {
            $sql .= ', password = :password';
            $params[':password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }

        $sql .= ' WHERE id = :id';

        $stmt = $this->db->prepare($sql);

        return $stmt->execute($params);
    }

    /**
     * Mengecek apakah email sudah dipakai.
     * $exceptId dipakai saat edit, supaya email milik user itu sendiri
     * tidak dianggap duplikat.
     */
    public function isEmailTaken($email, $exceptId = null)
    {
        return $this->isTaken('email', $email, $exceptId);
    }

    /**
     * Mengecek apakah NRP/NIP sudah dipakai.
     */
    public function isNrpTaken($nrpNip, $exceptId = null)
    {
        return $this->isTaken('nrp_nip', $nrpNip, $exceptId);
    }

    /**
     * Query dasar untuk daftar user.
     * Kalau $keyword tidak kosong, cari di nama, NRP/NIP, dan email.
     */
    private function findUsers($keyword)
    {
        $sql    = 'SELECT id, nrp_nip, nama, email, role, status, created_at FROM users';
        $params = [];

        if ($keyword !== '') {
            $sql .= ' WHERE nama LIKE :keyword OR nrp_nip LIKE :keyword2 OR email LIKE :keyword3';

            $like = '%' . $keyword . '%';

            // PDO tidak boleh memakai nama parameter yang sama dua kali,
            // jadi kita buat tiga nama berbeda dengan nilai yang sama.
            $params[':keyword']  = $like;
            $params[':keyword2'] = $like;
            $params[':keyword3'] = $like;
        }

        $sql .= ' ORDER BY nama ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Mengecek apakah sebuah kolom (email / nrp_nip) sudah dipakai.
     */
    private function isTaken($column, $value, $exceptId)
    {
        // Nama kolom tidak boleh dari input user, jadi dibatasi di sini.
        if ($column !== 'email' && $column !== 'nrp_nip') {
            throw new InvalidArgumentException('Kolom yang dicek tidak valid.');
        }

        $sql    = "SELECT 1 FROM users WHERE {$column} = :value";
        $params = [':value' => trim($value)];

        if ($exceptId !== null) {
            $sql .= ' AND id <> :id';
            $params[':id'] = $exceptId;
        }

        $stmt = $this->db->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * Validasi data user.
     * Melempar InvalidArgumentException kalau ada yang salah,
     * nanti pesannya ditangkap dan ditampilkan ke pengguna.
     */
    private function validate($data, $isCreate)
    {
        $wajib = ['nrp_nip', 'nama', 'email', 'role', 'status'];

        foreach ($wajib as $field) {
            if (!isset($data[$field]) || trim($data[$field]) === '') {
                throw new InvalidArgumentException("Field '{$field}' wajib diisi.");
            }
        }

        if (filter_var(trim($data['email']), FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('Format email tidak valid.');
        }

        if ($isCreate && trim($data['password'] ?? '') === '') {
            throw new InvalidArgumentException('Password wajib diisi untuk user baru.');
        }

        $password = (string) ($data['password'] ?? '');

        if ($password !== '' && strlen($password) < self::MIN_PASSWORD) {
            throw new InvalidArgumentException('Password minimal ' . self::MIN_PASSWORD . ' karakter.');
        }
    }
}
