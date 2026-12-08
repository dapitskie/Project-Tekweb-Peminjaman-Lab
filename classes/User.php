<?php
declare(strict_types=1);

/**
 * classes/User.php
 *
 * Class pengelolaan data pengguna (tabel users).
 * Fokus pada operasi data: baca, tambah, ubah, pencarian, dan validasi
 * input. Dengan begitu seluruh pemanggil (halaman maupun endpoint AJAX)
 * mendapat aturan validasi yang sama.
 */

require_once __DIR__ . '/../config/Database.php';

class User
{
    private PDO $db;

    /** Field yang wajib ada pada setiap data user. */
    private const REQUIRED_FIELDS = ['nrp_nip', 'nama', 'email', 'role', 'status'];

    /** Panjang minimal password yang diizinkan. */
    private const MIN_PASSWORD_LENGTH = 8;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Mengambil seluruh user, diurutkan berdasarkan nama.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAllUsers(): array
    {
        return $this->fetchUsers('');
    }

    /**
     * Mencari user berdasarkan nama, NRP/NIP, atau email.
     *
     * @return array<int, array<string, mixed>>
     */
    public function searchUsers(string $keyword): array
    {
        return $this->fetchUsers(trim($keyword));
    }

    /**
     * Mengambil satu user berdasarkan id.
     *
     * @return array<string, mixed>|null
     */
    public function getUserById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, nrp_nip, nama, email, role, status, created_at, updated_at
             FROM users
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);

        $user = $stmt->fetch();

        return $user === false ? null : $user;
    }

    /**
     * Menambah user baru. Password di-hash sebelum disimpan.
     *
     * @param array<string, string> $data
     * @return int id user yang baru dibuat
     *
     * @throws InvalidArgumentException jika data wajib kosong atau email tidak valid
     */
    public function createUser(array $data): int
    {
        $this->validateRequiredFields($data, ['password']);

        $stmt = $this->db->prepare(
            'INSERT INTO users (nrp_nip, nama, email, password, role, status)
             VALUES (:nrp_nip, :nama, :email, :password, :role, :status)'
        );

        $stmt->execute([
            'nrp_nip'  => trim($data['nrp_nip']),
            'nama'     => trim($data['nama']),
            'email'    => trim($data['email']),
            'password' => $this->hashPassword($data['password']),
            'role'     => $data['role'],
            'status'   => $data['status'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Mengubah data user. Password hanya diperbarui jika diisi.
     *
     * @param array<string, string> $data
     *
     * @throws InvalidArgumentException jika data wajib kosong atau email tidak valid
     */
    public function updateUser(int $id, array $data): bool
    {
        $this->validateRequiredFields($data, []);

        $fields = [
            'nrp_nip' => trim($data['nrp_nip']),
            'nama'    => trim($data['nama']),
            'email'   => trim($data['email']),
            'role'    => $data['role'],
            'status'  => $data['status'],
        ];

        if (!empty($data['password'])) {
            $fields['password'] = $this->hashPassword($data['password']);
        }

        $assignments = implode(', ', array_map(
            static fn (string $column): string => "{$column} = :{$column}",
            array_keys($fields)
        ));

        $params         = $fields;
        $params['id']   = $id;

        $stmt = $this->db->prepare("UPDATE users SET {$assignments} WHERE id = :id");

        return $stmt->execute($params);
    }

    /**
     * Mengecek apakah email sudah dipakai user lain.
     */
    public function isEmailTaken(string $email, ?int $exceptUserId = null): bool
    {
        return $this->isFieldTaken('email', $email, $exceptUserId);
    }

    /**
     * Mengecek apakah NRP/NIP sudah dipakai user lain.
     */
    public function isNrpTaken(string $nrpNip, ?int $exceptUserId = null): bool
    {
        return $this->isFieldTaken('nrp_nip', $nrpNip, $exceptUserId);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fetchUsers(string $keyword): array
    {
        $sql    = 'SELECT id, nrp_nip, nama, email, role, status, created_at
                   FROM users';
        $params = [];

        if ($keyword !== '') {
            $sql   .= ' WHERE nama LIKE ? OR nrp_nip LIKE ? OR email LIKE ?';
            $like   = '%' . $keyword . '%';
            $params = [$like, $like, $like];
        }

        $sql .= ' ORDER BY nama ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    private function isFieldTaken(string $column, string $value, ?int $exceptUserId): bool
    {
        $allowedColumns = ['email', 'nrp_nip'];

        if (!in_array($column, $allowedColumns, true)) {
            throw new InvalidArgumentException('Kolom yang dicek tidak valid.');
        }

        $sql    = "SELECT 1 FROM users WHERE {$column} = :value";
        $params = ['value' => trim($value)];

        if ($exceptUserId !== null) {
            $sql            .= ' AND id <> :id';
            $params['id']    = $exceptUserId;
        }

        $stmt = $this->db->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * @param array<string, string> $data
     * @param array<int, string>    $extraRequired
     */
    private function validateRequiredFields(array $data, array $extraRequired): void
    {
        $required = array_merge(self::REQUIRED_FIELDS, $extraRequired);

        foreach ($required as $field) {
            if (!isset($data[$field]) || trim((string) $data[$field]) === '') {
                throw new InvalidArgumentException("Field '{$field}' wajib diisi.");
            }
        }

        $email = trim((string) $data['email']);

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('Format email tidak valid.');
        }

        $password = (string) ($data['password'] ?? '');

        if ($password !== '' && strlen($password) < self::MIN_PASSWORD_LENGTH) {
            throw new InvalidArgumentException(
                'Password minimal ' . self::MIN_PASSWORD_LENGTH . ' karakter.'
            );
        }
    }

    private function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }
}
