<?php
// Class CRUD untuk master data ruangan lab (labs) dan inventaris alat (equipments)

require_once __DIR__ . '/../config/Database.php';

class LabInventory
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    // --- Ruangan Lab ---

    public function getLabs($keyword = '', $status = '')
    {
        $keyword = is_string($keyword) ? trim($keyword) : '';
        $status  = is_string($status) ? trim($status) : '';

        $sql    = 'SELECT id, kode_lab, nama_lab, lokasi, kapasitas, status FROM labs WHERE 1=1';
        $params = [];

        if ($keyword !== '') {
            $sql .= ' AND (kode_lab LIKE :kw1 OR nama_lab LIKE :kw2 OR lokasi LIKE :kw3)';
            $cari = '%' . $keyword . '%';
            $params[':kw1'] = $cari;
            $params[':kw2'] = $cari;
            $params[':kw3'] = $cari;
        }

        if ($status === 'tersedia' || $status === 'maintenance') {
            $sql .= ' AND status = :status';
            $params[':status'] = $status;
        }

        $sql .= ' ORDER BY kode_lab ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function getLabById($id)
    {
        $stmt = $this->db->prepare('SELECT id, kode_lab, nama_lab, lokasi, kapasitas, status FROM labs WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => (int) $id]);
        $lab = $stmt->fetch();

        return $lab === false ? null : $lab;
    }

    public function addLab($data)
    {
        $lab = $this->validasiLab($data);

        if ($this->cekKodeLabTerpakai($lab['kode_lab'])) {
            throw new InvalidArgumentException('Kode lab sudah dipakai ruangan lain.');
        }

        $sql = 'INSERT INTO labs (kode_lab, nama_lab, lokasi, kapasitas, status)
                VALUES (:kode_lab, :nama_lab, :lokasi, :kapasitas, :status)';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':kode_lab'  => $lab['kode_lab'],
            ':nama_lab'  => $lab['nama_lab'],
            ':lokasi'    => $lab['lokasi'],
            ':kapasitas' => $lab['kapasitas'],
            ':status'    => $lab['status'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function updateLab($id, $data)
    {
        $id  = (int) $id;
        $lab = $this->validasiLab($data);

        if ($this->getLabById($id) === null) {
            throw new InvalidArgumentException('Ruangan lab tidak ditemukan.');
        }

        if ($this->cekKodeLabTerpakai($lab['kode_lab'], $id)) {
            throw new InvalidArgumentException('Kode lab sudah dipakai ruangan lain.');
        }

        $sql = 'UPDATE labs
                SET kode_lab  = :kode_lab,
                    nama_lab  = :nama_lab,
                    lokasi    = :lokasi,
                    kapasitas = :kapasitas,
                    status    = :status
                WHERE id = :id';

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':kode_lab'  => $lab['kode_lab'],
            ':nama_lab'  => $lab['nama_lab'],
            ':lokasi'    => $lab['lokasi'],
            ':kapasitas' => $lab['kapasitas'],
            ':status'    => $lab['status'],
            ':id'        => $id,
        ]);
    }

    public function deleteLab($id)
    {
        $stmt = $this->db->prepare('DELETE FROM labs WHERE id = :id');
        return $stmt->execute([':id' => (int) $id]);
    }

    private function cekKodeLabTerpakai($kodeLab, $exceptId = null)
    {
        $sql    = 'SELECT 1 FROM labs WHERE kode_lab = :kode';
        $params = [':kode' => $kodeLab];

        if ($exceptId !== null) {
            $sql .= ' AND id <> :id';
            $params[':id'] = (int) $exceptId;
        }

        $stmt = $this->db->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);

        return $stmt->fetchColumn() !== false;
    }

    private function validasiLab($data)
    {
        $kodeLab  = isset($data['kode_lab']) && is_string($data['kode_lab']) ? trim($data['kode_lab']) : '';
        $namaLab  = isset($data['nama_lab']) && is_string($data['nama_lab']) ? trim($data['nama_lab']) : '';
        $lokasi   = isset($data['lokasi']) && is_string($data['lokasi']) ? trim($data['lokasi']) : '';
        $rawKapas = isset($data['kapasitas']) && !is_array($data['kapasitas']) ? trim((string) $data['kapasitas']) : '';
        $status   = isset($data['status']) && is_string($data['status']) ? trim($data['status']) : 'tersedia';

        if ($kodeLab === '' || $namaLab === '') {
            throw new InvalidArgumentException('Kode lab dan nama ruangan wajib diisi.');
        }

        if (mb_strlen($kodeLab) > 20 || mb_strlen($namaLab) > 100 || mb_strlen($lokasi) > 150) {
            throw new InvalidArgumentException('Panjang teks ruangan melebihi batas.');
        }

        if ($rawKapas === '' || !preg_match('/^\d+$/', $rawKapas)) {
            throw new InvalidArgumentException('Kapasitas harus berupa angka bulat 0 atau lebih.');
        }

        if ($status !== 'tersedia' && $status !== 'maintenance') {
            throw new InvalidArgumentException('Status ruangan harus tersedia atau maintenance.');
        }

        return [
            'kode_lab'  => $kodeLab,
            'nama_lab'  => $namaLab,
            'lokasi'    => $lokasi,
            'kapasitas' => (int) $rawKapas,
            'status'    => $status,
        ];
    }

    // --- Inventaris Alat Praktikum ---

    public function getEquipments($keyword = '', $kategori = '')
    {
        $keyword  = is_string($keyword) ? trim($keyword) : '';
        $kategori = is_string($kategori) ? trim($kategori) : '';

        $sql    = 'SELECT id, kode_alat, nama_alat, kategori, stok_total, stok_tersedia, kondisi FROM equipments WHERE 1=1';
        $params = [];

        if ($keyword !== '') {
            $sql .= ' AND (kode_alat LIKE :kw1 OR nama_alat LIKE :kw2 OR kategori LIKE :kw3)';
            $cari = '%' . $keyword . '%';
            $params[':kw1'] = $cari;
            $params[':kw2'] = $cari;
            $params[':kw3'] = $cari;
        }

        if ($kategori !== '') {
            $sql .= ' AND kategori = :kategori';
            $params[':kategori'] = $kategori;
        }

        $sql .= ' ORDER BY kode_alat ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function getEquipmentById($id)
    {
        $stmt = $this->db->prepare(
            'SELECT id, kode_alat, nama_alat, kategori, stok_total, stok_tersedia, kondisi
             FROM equipments
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => (int) $id]);
        $alat = $stmt->fetch();

        return $alat === false ? null : $alat;
    }

    public function getKategoriList()
    {
        $stmt = $this->db->query("SELECT DISTINCT kategori FROM equipments WHERE kategori <> '' ORDER BY kategori ASC");
        $hasil = [];

        foreach ($stmt->fetchAll() as $row) {
            $hasil[] = $row['kategori'];
        }

        return $hasil;
    }

    public function addEquipment($data)
    {
        $alat = $this->validasiEquipment($data);

        if ($this->cekKodeAlatTerpakai($alat['kode_alat'])) {
            throw new InvalidArgumentException('Kode alat sudah dipakai alat lain.');
        }

        $stokTersedia = $alat['stok_total'];
        if (isset($data['stok_tersedia']) && !is_array($data['stok_tersedia']) && trim((string) $data['stok_tersedia']) !== '') {
            $rawTersedia = trim((string) $data['stok_tersedia']);
            if (!preg_match('/^\d+$/', $rawTersedia)) {
                throw new InvalidArgumentException('Stok tersedia harus berupa angka bulat.');
            }
            $stokTersedia = (int) $rawTersedia;
            if ($stokTersedia > $alat['stok_total']) {
                $stokTersedia = $alat['stok_total'];
            }
        }

        $sql = 'INSERT INTO equipments (kode_alat, nama_alat, kategori, stok_total, stok_tersedia, kondisi)
                VALUES (:kode_alat, :nama_alat, :kategori, :stok_total, :stok_tersedia, :kondisi)';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':kode_alat'     => $alat['kode_alat'],
            ':nama_alat'     => $alat['nama_alat'],
            ':kategori'      => $alat['kategori'],
            ':stok_total'    => $alat['stok_total'],
            ':stok_tersedia' => $stokTersedia,
            ':kondisi'       => $alat['kondisi'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function updateEquipment($id, $data)
    {
        $id   = (int) $id;
        $alat = $this->validasiEquipment($data);
        $lama = $this->getEquipmentById($id);

        if ($lama === null) {
            throw new InvalidArgumentException('Alat praktikum tidak ditemukan.');
        }

        if ($this->cekKodeAlatTerpakai($alat['kode_alat'], $id)) {
            throw new InvalidArgumentException('Kode alat sudah dipakai alat lain.');
        }

        // Sesuaikan stok_tersedia berdasarkan selisih perubahan stok_total
        $selisih      = $alat['stok_total'] - (int) $lama['stok_total'];
        $stokTersedia = (int) $lama['stok_tersedia'] + $selisih;

        if ($stokTersedia < 0) {
            $stokTersedia = 0;
        }
        if ($stokTersedia > $alat['stok_total']) {
            $stokTersedia = $alat['stok_total'];
        }

        $sql = 'UPDATE equipments
                SET kode_alat     = :kode_alat,
                    nama_alat     = :nama_alat,
                    kategori      = :kategori,
                    stok_total    = :stok_total,
                    stok_tersedia = :stok_tersedia,
                    kondisi       = :kondisi
                WHERE id = :id';

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':kode_alat'     => $alat['kode_alat'],
            ':nama_alat'     => $alat['nama_alat'],
            ':kategori'      => $alat['kategori'],
            ':stok_total'    => $alat['stok_total'],
            ':stok_tersedia' => $stokTersedia,
            ':kondisi'       => $alat['kondisi'],
            ':id'            => $id,
        ]);
    }

    public function deleteEquipment($id)
    {
        $stmt = $this->db->prepare('DELETE FROM equipments WHERE id = :id');
        return $stmt->execute([':id' => (int) $id]);
    }

    private function cekKodeAlatTerpakai($kodeAlat, $exceptId = null)
    {
        $sql    = 'SELECT 1 FROM equipments WHERE kode_alat = :kode';
        $params = [':kode' => $kodeAlat];

        if ($exceptId !== null) {
            $sql .= ' AND id <> :id';
            $params[':id'] = (int) $exceptId;
        }

        $stmt = $this->db->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);

        return $stmt->fetchColumn() !== false;
    }

    private function validasiEquipment($data)
    {
        $kodeAlat = isset($data['kode_alat']) && is_string($data['kode_alat']) ? trim($data['kode_alat']) : '';
        $namaAlat = isset($data['nama_alat']) && is_string($data['nama_alat']) ? trim($data['nama_alat']) : '';
        $kategori = isset($data['kategori']) && is_string($data['kategori']) ? trim($data['kategori']) : '';
        $rawStok  = isset($data['stok_total']) && !is_array($data['stok_total']) ? trim((string) $data['stok_total']) : '';
        $kondisi  = isset($data['kondisi']) && is_string($data['kondisi']) ? trim($data['kondisi']) : '';

        if ($kodeAlat === '' || $namaAlat === '' || $kategori === '') {
            throw new InvalidArgumentException('Kode alat, nama alat, dan kategori wajib diisi.');
        }

        if ($kondisi === '') {
            $kondisi = 'baik';
        }

        if (mb_strlen($kodeAlat) > 30 || mb_strlen($namaAlat) > 100 || mb_strlen($kategori) > 60 || mb_strlen($kondisi) > 50) {
            throw new InvalidArgumentException('Panjang teks alat melebihi batas.');
        }

        if ($rawStok === '' || !preg_match('/^\d+$/', $rawStok)) {
            throw new InvalidArgumentException('Stok total harus berupa angka bulat 0 atau lebih.');
        }

        return [
            'kode_alat'  => $kodeAlat,
            'nama_alat'  => $namaAlat,
            'kategori'   => $kategori,
            'stok_total' => (int) $rawStok,
            'kondisi'    => $kondisi,
        ];
    }
}
