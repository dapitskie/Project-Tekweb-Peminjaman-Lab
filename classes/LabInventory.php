<?php
/**
 * classes/LabInventory.php
 *
 * Class untuk mengelola master data ruangan laboratorium (tabel labs)
 * dan inventaris alat praktikum (tabel equipments):
 * menampilkan, menambah, mengubah, menghapus, pencarian, dan filter.
 *
 * Khusus dipakai laboran. Semua input dibersihkan dan divalidasi di sini
 * supaya halaman maupun endpoint AJAX memakai aturan yang sama.
 */

require_once __DIR__ . '/../config/Database.php';

class LabInventory
{
    private $db;

    public function __construct()
    {
        // Memanggil koneksi terpusat dari config/Database.php (Tahap 1).
        $this->db = Database::getInstance()->getConnection();
    }

    // ==================================================================
    // CRUD RUANGAN LAB (tabel labs)
    // ==================================================================

    /**
     * Mengambil daftar ruangan lab.
     *
     * @param string $keyword kata kunci pencarian (kode, nama, lokasi)
     * @param string $status  filter status: "" / "tersedia" / "maintenance"
     */
    public function getLabs($keyword = '', $status = '')
    {
        $sql        = 'SELECT id, kode_lab, nama_lab, lokasi, kapasitas, status FROM labs';
        $params     = [];
        $conditions = [];

        $keyword = trim($keyword);

        if ($keyword !== '') {
            // PDO tidak boleh memakai nama parameter yang sama dua kali,
            // jadi dibuat tiga nama berbeda dengan nilai yang sama.
            $conditions[] = '(kode_lab LIKE :keyword1 OR nama_lab LIKE :keyword2 OR lokasi LIKE :keyword3)';

            $like = '%' . $keyword . '%';

            $params[':keyword1'] = $like;
            $params[':keyword2'] = $like;
            $params[':keyword3'] = $like;
        }

        // Filter status ruangan.
        if ($status === 'tersedia' || $status === 'maintenance') {
            $conditions[]    = 'status = :status';
            $params[':status'] = $status;
        }

        if (count($conditions) > 0) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' ORDER BY kode_lab ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Mengambil satu ruangan lab berdasarkan id.
     * Mengembalikan null kalau tidak ditemukan.
     */
    public function getLabById($id)
    {
        $sql = 'SELECT id, kode_lab, nama_lab, lokasi, kapasitas, status
                FROM labs
                WHERE id = :id
                LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);

        $lab = $stmt->fetch();

        return $lab === false ? null : $lab;
    }

    /**
     * Menambah ruangan lab baru.
     *
     * @return int id ruangan yang baru dibuat
     */
    public function addLab($data)
    {
        $lab = $this->validateLab($data);

        // Kode lab tidak boleh kembar.
        if ($this->isLabKodeTaken($lab['kode_lab'])) {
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

    /**
     * Mengubah data ruangan lab.
     */
    public function updateLab($id, $data)
    {
        $lab = $this->validateLab($data);

        // Pastikan ruangan yang akan diubah memang ada.
        if ($this->getLabById($id) === null) {
            throw new InvalidArgumentException('Ruangan lab tidak ditemukan.');
        }

        // Kode lab tidak boleh bentrok dengan ruangan lain.
        if ($this->isLabKodeTaken($lab['kode_lab'], $id)) {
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

    /**
     * Menghapus ruangan lab.
     */
    public function deleteLab($id)
    {
        $sql  = 'DELETE FROM labs WHERE id = :id';
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([':id' => $id]);
    }

    /**
     * Memeriksa apakah kode_lab sudah dipakai.
     * $exceptId dipakai saat edit, supaya kode milik ruangan itu sendiri
     * tidak dianggap bentrok.
     */
    private function isLabKodeTaken($kodeLab, $exceptId = null)
    {
        $sql    = 'SELECT 1 FROM labs WHERE kode_lab = :kode_lab';
        $params = [':kode_lab' => trim($kodeLab)];

        if ($exceptId !== null) {
            $sql .= ' AND id <> :id';
            $params[':id'] = $exceptId;
        }

        $stmt = $this->db->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * Validasi data ruangan lab.
     * Melempar InvalidArgumentException kalau ada yang salah.
     */
    private function validateLab($data)
    {
        // Field wajib diisi.
        $wajib = ['kode_lab', 'nama_lab'];

        foreach ($wajib as $field) {
            if (!isset($data[$field]) || trim($data[$field]) === '') {
                throw new InvalidArgumentException("Field '{$field}' wajib diisi.");
            }
        }

        $kodeLab  = trim($data['kode_lab']);
        $namaLab  = trim($data['nama_lab']);
        $lokasi   = trim($data['lokasi'] ?? '');
        $kapasitas = $this->bacaAngkaBulat(
            $data['kapasitas'] ?? '',
            'Field kapasitas wajib diisi.',
            'Field kapasitas harus berupa angka bulat.',
            'Field kapasitas tidak boleh negatif.'
        );
        $status   = trim($data['status'] ?? 'tersedia');

        // Status harus sesuai isi ENUM di database.
        if ($status !== 'tersedia' && $status !== 'maintenance') {
            throw new InvalidArgumentException('Status harus tersedia atau maintenance.');
        }

        return [
            'kode_lab'  => $kodeLab,
            'nama_lab'  => $namaLab,
            'lokasi'    => $lokasi,
            'kapasitas' => $kapasitas,
            'status'    => $status,
        ];
    }

    // ==================================================================
    // CRUD ALAT PRAKTIKUM (tabel equipments)
    // ==================================================================

    /**
     * Mengambil daftar alat praktikum.
     *
     * @param string $keyword kata kunci pencarian (kode, nama, kategori)
     * @param string $kategori filter kategori alat ("" = semua kategori)
     */
    public function getEquipments($keyword = '', $kategori = '')
    {
        $sql        = 'SELECT id, kode_alat, nama_alat, kategori, stok_total, stok_tersedia, kondisi
                       FROM equipments';
        $params     = [];
        $conditions = [];

        $keyword = trim($keyword);

        if ($keyword !== '') {
            // Tiga nama parameter berbeda karena PDO tidak boleh
            // memakai nama parameter yang sama dua kali.
            $conditions[] = '(kode_alat LIKE :keyword1 OR nama_alat LIKE :keyword2 OR kategori LIKE :keyword3)';

            $like = '%' . $keyword . '%';

            $params[':keyword1'] = $like;
            $params[':keyword2'] = $like;
            $params[':keyword3'] = $like;
        }

        // Filter kategori alat.
        $kategori = trim($kategori);

        if ($kategori !== '') {
            $conditions[]      = 'kategori = :kategori';
            $params[':kategori'] = $kategori;
        }

        if (count($conditions) > 0) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' ORDER BY kode_alat ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Mengambil satu alat berdasarkan id.
     * Mengembalikan null kalau tidak ditemukan.
     */
    public function getEquipmentById($id)
    {
        $sql = 'SELECT id, kode_alat, nama_alat, kategori, stok_total, stok_tersedia, kondisi
                FROM equipments
                WHERE id = :id
                LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);

        $equipment = $stmt->fetch();

        return $equipment === false ? null : $equipment;
    }

    /**
     * Mengambil daftar kategori alat yang sudah dipakai,
     * dipakai untuk isi dropdown filter kategori.
     */
    public function getKategoriList()
    {
        $sql = 'SELECT DISTINCT kategori FROM equipments
                WHERE kategori <> \'\'
                ORDER BY kategori ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        $kategori = [];

        foreach ($stmt->fetchAll() as $row) {
            $kategori[] = $row['kategori'];
        }

        return $kategori;
    }

    /**
     * Menambah alat praktikum baru.
     * Saat dibuat, stok_tersedia diisi sama dengan stok_total
     * (belum ada yang meminjam), kecuali diisi secara eksplisit.
     *
     * @return int id alat yang baru dibuat
     */
    public function addEquipment($data)
    {
        $equipment = $this->validateEquipment($data);

        // Kode alat tidak boleh kembar.
        if ($this->isEquipmentKodeTaken($equipment['kode_alat'])) {
            throw new InvalidArgumentException('Kode alat sudah dipakai alat lain.');
        }

        // Stok awal: sama dengan stok total, atau isian eksplisit.
        if (isset($data['stok_tersedia']) && trim((string) $data['stok_tersedia']) !== '') {
            $stokTersedia = $this->bacaAngkaBulat(
                $data['stok_tersedia'],
                'Field stok_tersedia wajib diisi.',
                'Field stok_tersedia harus berupa angka bulat.',
                'Field stok_tersedia tidak boleh negatif.'
            );
        } else {
            $stokTersedia = $equipment['stok_total'];
        }

        // Stok tersedia tidak boleh melebihi stok total.
        if ($stokTersedia > $equipment['stok_total']) {
            $stokTersedia = $equipment['stok_total'];
        }

        $sql = 'INSERT INTO equipments (kode_alat, nama_alat, kategori, stok_total, stok_tersedia, kondisi)
                VALUES (:kode_alat, :nama_alat, :kategori, :stok_total, :stok_tersedia, :kondisi)';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':kode_alat'     => $equipment['kode_alat'],
            ':nama_alat'     => $equipment['nama_alat'],
            ':kategori'      => $equipment['kategori'],
            ':stok_total'    => $equipment['stok_total'],
            ':stok_tersedia' => $stokTersedia,
            ':kondisi'       => $equipment['kondisi'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Mengubah data alat praktikum.
     *
     * Logika stok_tersedia saat stok_total diedit:
     * - Kalau stok_tersedia dikirim eksplisit, pakai nilai itu
     *   (dibatasi antara 0 dan stok_total baru).
     * - Kalau tidak dikirim dan stok_total berubah, stok_tersedia
     *   disesuaikan dengan selisih kenaikan/penurunan stok_total,
     *   supaya jumlah alat yang sedang dipinjam tetap sama.
     *   Contoh: total 10, tersedia 6 (4 dipinjam); total diedit jadi 12
     *   maka tersedia jadi 8. Total diedit jadi 3 maka tersedia
     *   jadi 0 (minimal 0), karena 1 alat lagi dipinjam di luar stok.
     * - Kalau stok_total tidak berubah, stok_tersedia tidak diubah,
     *   kecuali perlu dipotong agar tidak melebihi stok_total.
     */
    public function updateEquipment($id, $data)
    {
        $equipment = $this->validateEquipment($data);

        // Ambil data lama untuk membandingkan stok_total.
        $existing = $this->getEquipmentById($id);

        if ($existing === null) {
            throw new InvalidArgumentException('Alat praktikum tidak ditemukan.');
        }

        // Kode alat tidak boleh bentrok dengan alat lain.
        if ($this->isEquipmentKodeTaken($equipment['kode_alat'], $id)) {
            throw new InvalidArgumentException('Kode alat sudah dipakai alat lain.');
        }

        $stokTotalLama = (int) $existing['stok_total'];
        $stokTotalBaru = $equipment['stok_total'];

        if (isset($data['stok_tersedia']) && trim((string) $data['stok_tersedia']) !== '') {
            // Stok tersedia dikirim eksplisit oleh pemanggil.
            $stokTersedia = $this->bacaAngkaBulat(
                $data['stok_tersedia'],
                'Field stok_tersedia wajib diisi.',
                'Field stok_tersedia harus berupa angka bulat.',
                'Field stok_tersedia tidak boleh negatif.'
            );
        } elseif ($stokTotalBaru !== $stokTotalLama) {
            // Stok total diedit: geser stok tersedia dengan selisih yang sama.
            $stokTersediaLama = (int) $existing['stok_tersedia'];
            $selisih          = $stokTotalBaru - $stokTotalLama;
            $stokTersedia     = $stokTersediaLama + $selisih;

            if ($stokTersedia < 0) {
                $stokTersedia = 0;
            }
        } else {
            // Stok total tidak berubah: pertahankan stok tersedia.
            $stokTersedia = (int) $existing['stok_tersedia'];
        }

        // Stok tersedia dibatasi antara 0 dan stok total baru.
        if ($stokTersedia < 0) {
            $stokTersedia = 0;
        }

        if ($stokTersedia > $stokTotalBaru) {
            $stokTersedia = $stokTotalBaru;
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
            ':kode_alat'     => $equipment['kode_alat'],
            ':nama_alat'     => $equipment['nama_alat'],
            ':kategori'      => $equipment['kategori'],
            ':stok_total'    => $stokTotalBaru,
            ':stok_tersedia' => $stokTersedia,
            ':kondisi'       => $equipment['kondisi'],
            ':id'            => $id,
        ]);
    }

    /**
     * Menghapus alat praktikum.
     */
    public function deleteEquipment($id)
    {
        $sql  = 'DELETE FROM equipments WHERE id = :id';
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([':id' => $id]);
    }

    /**
     * Memeriksa apakah kode_alat sudah dipakai.
     * $exceptId dipakai saat edit, supaya kode milik alat itu sendiri
     * tidak dianggap bentrok.
     */
    private function isEquipmentKodeTaken($kodeAlat, $exceptId = null)
    {
        $sql    = 'SELECT 1 FROM equipments WHERE kode_alat = :kode_alat';
        $params = [':kode_alat' => trim($kodeAlat)];

        if ($exceptId !== null) {
            $sql .= ' AND id <> :id';
            $params[':id'] = $exceptId;
        }

        $stmt = $this->db->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * Validasi data alat praktikum.
     * Melempar InvalidArgumentException kalau ada yang salah.
     */
    private function validateEquipment($data)
    {
        // Field wajib diisi.
        $wajib = ['kode_alat', 'nama_alat', 'kategori'];

        foreach ($wajib as $field) {
            if (!isset($data[$field]) || trim($data[$field]) === '') {
                throw new InvalidArgumentException("Field '{$field}' wajib diisi.");
            }
        }

        $kodeAlat  = trim($data['kode_alat']);
        $namaAlat  = trim($data['nama_alat']);
        $kategori  = trim($data['kategori']);
        $stokTotal = $this->bacaAngkaBulat(
            $data['stok_total'] ?? '',
            'Field stok_total wajib diisi.',
            'Field stok_total harus berupa angka bulat.',
            'Field stok_total tidak boleh negatif.'
        );
        $kondisi   = trim($data['kondisi'] ?? '');

        if ($kondisi === '') {
            $kondisi = 'baik';
        }

        return [
            'kode_alat'  => $kodeAlat,
            'nama_alat'  => $namaAlat,
            'kategori'   => $kategori,
            'stok_total' => $stokTotal,
            'kondisi'    => $kondisi,
        ];
    }

    // ==================================================================
    // Fungsi bantu
    // ==================================================================

    /**
     * Membaca nilai angka bulat (tidak negatif). Memberi pesan error yang jelas.
     */
    private function bacaAngkaBulat($value, $pesanWajib, $pesanFormat, $pesanNegatif)
    {
        if ($value === null || trim((string) $value) === '') {
            throw new InvalidArgumentException($pesanWajib);
        }

        $teks = trim((string) $value);

        // Hanya menerima angka bulat (boleh berupa integer dari PDO/form).
        if (!preg_match('/^-?\d+$/', $teks)) {
            throw new InvalidArgumentException($pesanFormat);
        }

        $angka = (int) $teks;

        if ($angka < 0) {
            throw new InvalidArgumentException($pesanNegatif);
        }

        return $angka;
    }
}
