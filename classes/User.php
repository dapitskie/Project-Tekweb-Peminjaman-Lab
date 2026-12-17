<?php
// Class CRUD untuk tabel users (khusus kelola user oleh laboran & registrasi)

require_once __DIR__ . '/../config/Database.php';

class User
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getAllUsers()
    {
        return $this->searchUsers('');
    }

    public function searchUsers($keyword = '')
    {
        $keyword = is_string($keyword) ? trim($keyword) : '';
        $sql     = 'SELECT id, nrp_nip, nama, email, role, status, created_at FROM users';
        $params  = [];

        if ($keyword !== '') {
            $sql .= ' WHERE nama LIKE :kw1 OR nrp_nip LIKE :kw2 OR email LIKE :kw3';
            $cari = '%' . $keyword . '%';
            $params[':kw1'] = $cari;
            $params[':kw2'] = $cari;
            $params[':kw3'] = $cari;
        }

        $sql .= ' ORDER BY nama ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function getUserById($id)
    {
        $stmt = $this->db->prepare(
            'SELECT id, nrp_nip, nama, email, role, status, created_at, updated_at
             FROM users
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => (int) $id]);
        $user = $stmt->fetch();

        return $user === false ? null : $user;
    }

    public function createUser($data)
    {
        $bersih = $this->validasiUser($data, true);

        $sql = 'INSERT INTO users (nrp_nip, nama, email, password, role, status)
                VALUES (:nrp_nip, :nama, :email, :password, :role, :status)';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':nrp_nip'  => $bersih['nrp_nip'],
            ':nama'     => $bersih['nama'],
            ':email'    => $bersih['email'],
            ':password' => password_hash($bersih['password'], PASSWORD_DEFAULT),
            ':role'     => $bersih['role'],
            ':status'   => $bersih['status'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function updateUser($id, $data)
    {
        $id     = (int) $id;
        $bersih = $this->validasiUser($data, false);

        $sql = 'UPDATE users
                SET nrp_nip = :nrp_nip,
                    nama    = :nama,
                    email   = :email,
                    role    = :role,
                    status  = :status';

        $params = [
            ':nrp_nip' => $bersih['nrp_nip'],
            ':nama'    => $bersih['nama'],
            ':email'   => $bersih['email'],
            ':role'    => $bersih['role'],
            ':status'  => $bersih['status'],
            ':id'      => $id,
        ];

        if ($bersih['password'] !== '') {
            $sql .= ', password = :password';
            $params[':password'] = password_hash($bersih['password'], PASSWORD_DEFAULT);
        }

        $sql .= ' WHERE id = :id';

        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    public function isEmailTaken($email, $exceptId = null)
    {
        $email  = is_string($email) ? trim($email) : '';
        $sql    = 'SELECT 1 FROM users WHERE email = :email';
        $params = [':email' => $email];

        if ($exceptId !== null) {
            $sql .= ' AND id <> :id';
            $params[':id'] = (int) $exceptId;
        }

        $stmt = $this->db->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);

        return $stmt->fetchColumn() !== false;
    }

    public function isNrpTaken($nrpNip, $exceptId = null)
    {
        $nrpNip = is_string($nrpNip) ? trim($nrpNip) : '';
        $sql    = 'SELECT 1 FROM users WHERE nrp_nip = :nrp';
        $params = [':nrp' => $nrpNip];

        if ($exceptId !== null) {
            $sql .= ' AND id <> :id';
            $params[':id'] = (int) $exceptId;
        }

        $stmt = $this->db->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);

        return $stmt->fetchColumn() !== false;
    }

    private function validasiUser($data, $wajibPassword)
    {
        $nrp      = isset($data['nrp_nip']) && is_string($data['nrp_nip']) ? trim($data['nrp_nip']) : '';
        $nama     = isset($data['nama']) && is_string($data['nama']) ? trim($data['nama']) : '';
        $email    = isset($data['email']) && is_string($data['email']) ? trim($data['email']) : '';
        $password = isset($data['password']) && is_string($data['password']) ? $data['password'] : '';
        $role     = isset($data['role']) && is_string($data['role']) ? trim($data['role']) : '';
        $status   = isset($data['status']) && is_string($data['status']) ? trim($data['status']) : '';

        if ($nrp === '' || $nama === '' || $email === '') {
            throw new InvalidArgumentException('NRP/NIP, nama, dan email wajib diisi.');
        }

        if (mb_strlen($nrp) > 20 || mb_strlen($nama) > 100 || mb_strlen($email) > 100) {
            throw new InvalidArgumentException('Panjang input melebihi batas kolom.');
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('Format email tidak valid.');
        }

        if ($role !== 'laboran' && $role !== 'peminjam') {
            throw new InvalidArgumentException('Role harus laboran atau peminjam.');
        }

        if ($status !== 'aktif' && $status !== 'nonaktif') {
            throw new InvalidArgumentException('Status harus aktif atau nonaktif.');
        }

        if ($wajibPassword && trim($password) === '') {
            throw new InvalidArgumentException('Password wajib diisi untuk user baru.');
        }

        if ($password !== '' && mb_strlen($password) < 8) {
            throw new InvalidArgumentException('Password minimal 8 karakter.');
        }

        return [
            'nrp_nip'  => $nrp,
            'nama'     => $nama,
            'email'    => $email,
            'password' => $password,
            'role'     => $role,
            'status'   => $status,
        ];
    }
}
