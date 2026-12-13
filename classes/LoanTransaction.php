<?php
/**
 * classes/LoanTransaction.php
 *
 * Transaksi peminjaman ala POS (Tahap 3).
 * Stok langsung dikurangi saat diajukan, lalu dikembalikan
 * kalau pengajuan diubah atau dibatalkan.
 */

require_once __DIR__ . '/../config/Database.php';

// Supaya "hari ini" sesuai waktu Indonesia, bukan waktu UTC server.
date_default_timezone_set('Asia/Jakarta');

class LoanTransaction
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Bentrok = ruangan sudah disetujui untuk jam yang beririsan.
     * Pengajuan pending boleh tumpang tindih. 08-10 dan 10-12 tidak bentrok.
     * $exceptId: pengajuan yang tidak dihitung (saat edit atau persetujuan).
     */
    public function checkLabConflict($labId, $tanggal, $jamMulai, $jamSelesai, $exceptId = 0)
    {
        $sql = "SELECT 1 FROM loans
                WHERE lab_id = :lab_id AND tgl_pinjam = :tanggal AND status = 'disetujui'
                  AND jam_mulai < :selesai AND jam_selesai > :mulai AND id <> :except_id
                LIMIT 1";

        return $this->jalankan($sql, [
            ':lab_id'    => $labId,
            ':tanggal'   => $tanggal,
            ':mulai'     => $jamMulai,
            ':selesai'   => $jamSelesai,
            ':except_id' => $exceptId,
        ])->fetchColumn() !== false;
    }

    /**
     * $data: lab_id, tgl_pinjam, jam_mulai, jam_selesai, keperluan.
     * $items: [equipment_id => jumlah].
     *
     * @return string kode transaksi
     */
    public function createTransaction($userId, $data, $items)
    {
        return $this->simpan(0, $userId, $data, $items);
    }

    public function updatePendingLoan($loanId, $userId, $data, $items)
    {
        $this->simpan($loanId, $userId, $data, $items);
    }

    /**
     * Stok dikembalikan, lalu pengajuan pending dihapus permanen.
     */
    public function cancelPendingLoan($loanId, $userId)
    {
        $this->db->beginTransaction();

        try {
            $this->lockPendingLoan($loanId, $userId);
            $this->releaseItems($loanId);
            $this->jalankan('DELETE FROM loans WHERE id = :id', [':id' => $loanId]);
            $this->db->commit();
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Pengajuan milik user (terbaru di atas) beserta alatnya.
     * Isi $loanId kalau hanya perlu satu pengajuan.
     */
    public function getUserLoans($userId, $loanId = null)
    {
        $sql = 'SELECT loans.*, labs.nama_lab
                FROM loans
                LEFT JOIN labs ON labs.id = loans.lab_id
                WHERE loans.user_id = :user_id';
        $params = [':user_id' => $userId];

        if ($loanId !== null) {
            $sql .= ' AND loans.id = :id';
            $params[':id'] = $loanId;
        }

        $loans = $this->jalankan($sql . ' ORDER BY loans.id DESC', $params)->fetchAll();

        $sqlAlat = 'SELECT loan_details.equipment_id, loan_details.jumlah_pinjam, equipments.nama_alat
                    FROM loan_details
                    JOIN equipments ON equipments.id = loan_details.equipment_id
                    WHERE loan_details.loan_id = :id
                    ORDER BY equipments.kode_alat';

        foreach ($loans as $index => $loan) {
            $loans[$index]['items'] = $this->jalankan($sqlAlat, [':id' => $loan['id']])->fetchAll();
        }

        return $loans;
    }

    /**
     * null kalau tidak ada atau milik orang lain.
     */
    public function getUserLoan($loanId, $userId)
    {
        return $this->getUserLoans($userId, $loanId)[0] ?? null;
    }

    // ------------------------------------------------------------------
    // Fungsi bantu
    // ------------------------------------------------------------------

    private function jalankan($sql, $params)
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt;
    }

    /**
     * Membuat ($loanId = 0) atau mengubah pengajuan secara atomik:
     * kalau satu langkah gagal, semuanya dibatalkan (rollBack).
     */
    private function simpan($loanId, $userId, $data, $items)
    {
        $loan  = $this->validateLoan($data);
        $items = $this->validateItems($items, $loan['lab_id']);
        $kode  = 'TRX-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $nilai = [
            ':lab_id'    => $loan['lab_id'],
            ':tanggal'   => $loan['tgl_pinjam'],
            ':mulai'     => $loan['jam_mulai'],
            ':selesai'   => $loan['jam_selesai'],
            ':keperluan' => $loan['keperluan'],
        ];

        $this->db->beginTransaction();

        try {
            if ($loanId > 0) {
                $this->lockPendingLoan($loanId, $userId);
                $this->releaseItems($loanId);
            }

            $this->lockLab($loan, $loanId);

            if ($loanId > 0) {
                $sql = 'UPDATE loans SET lab_id = :lab_id, tgl_pinjam = :tanggal, jam_mulai = :mulai,
                        jam_selesai = :selesai, keperluan = :keperluan WHERE id = :id';
                $this->jalankan($sql, $nilai + [':id' => $loanId]);
            } else {
                $sql = 'INSERT INTO loans (kode_transaksi, user_id, lab_id, tgl_pinjam, jam_mulai, jam_selesai, keperluan)
                        VALUES (:kode, :user_id, :lab_id, :tanggal, :mulai, :selesai, :keperluan)';
                $this->jalankan($sql, $nilai + [':kode' => $kode, ':user_id' => $userId]);
                $loanId = (int) $this->db->lastInsertId();
            }

            $this->reserveItems($loanId, $items);
            $this->db->commit();
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }

        return $kode;
    }

    /**
     * FOR UPDATE mengunci baris supaya tidak diubah bersamaan.
     */
    private function lockPendingLoan($loanId, $userId)
    {
        $status = $this->jalankan(
            'SELECT status FROM loans WHERE id = :id AND user_id = :user_id FOR UPDATE',
            [':id' => $loanId, ':user_id' => $userId]
        )->fetchColumn();

        if ($status !== 'pending') {
            throw new InvalidArgumentException('Pengajuan pending tidak ditemukan.');
        }
    }

    private function lockLab($loan, $exceptId)
    {
        if ($loan['lab_id'] === null) {
            return;
        }

        $status = $this->jalankan(
            'SELECT status FROM labs WHERE id = :id FOR UPDATE',
            [':id' => $loan['lab_id']]
        )->fetchColumn();

        if ($status !== 'tersedia') {
            throw new InvalidArgumentException('Ruangan lab tidak tersedia.');
        }

        if ($this->checkLabConflict($loan['lab_id'], $loan['tgl_pinjam'], $loan['jam_mulai'], $loan['jam_selesai'], $exceptId)) {
            throw new InvalidArgumentException('Jadwal bentrok: ruangan sudah dipesan pada jam tersebut.');
        }
    }

    private function reserveItems($loanId, $items)
    {
        foreach ($items as $equipmentId => $jumlah) {
            // Stok hanya berkurang kalau masih cukup (dicek langsung oleh MySQL).
            $berubah = $this->jalankan(
                'UPDATE equipments SET stok_tersedia = stok_tersedia - :jumlah
                 WHERE id = :id AND stok_tersedia >= :minimal',
                [':jumlah' => $jumlah, ':id' => $equipmentId, ':minimal' => $jumlah]
            )->rowCount();

            if ($berubah === 0) {
                throw new InvalidArgumentException('Stok alat tidak mencukupi. Periksa lagi jumlah pinjam.');
            }

            $this->jalankan(
                'INSERT INTO loan_details (loan_id, equipment_id, jumlah_pinjam) VALUES (:loan_id, :equipment_id, :jumlah)',
                [':loan_id' => $loanId, ':equipment_id' => $equipmentId, ':jumlah' => $jumlah]
            );
        }
    }

    /**
     * Mengembalikan stok (tidak melebihi stok_total) lalu menghapus rincian alatnya.
     */
    private function releaseItems($loanId)
    {
        $rows = $this->jalankan(
            'SELECT equipment_id, jumlah_pinjam FROM loan_details WHERE loan_id = :id FOR UPDATE',
            [':id' => $loanId]
        )->fetchAll();

        foreach ($rows as $row) {
            $this->jalankan(
                'UPDATE equipments SET stok_tersedia = LEAST(stok_total, stok_tersedia + :jumlah) WHERE id = :id',
                [':jumlah' => $row['jumlah_pinjam'], ':id' => $row['equipment_id']]
            );
        }

        $this->jalankan('DELETE FROM loan_details WHERE loan_id = :id', [':id' => $loanId]);
    }

    private function validateLoan($data)
    {
        $tanggal   = trim($data['tgl_pinjam'] ?? '');
        $mulai     = trim($data['jam_mulai'] ?? '');
        $selesai   = trim($data['jam_selesai'] ?? '');
        $keperluan = trim($data['keperluan'] ?? '');
        $labId     = (int) ($data['lab_id'] ?? 0);
        $polaJam   = '/^([01]\d|2[0-3]):[0-5]\d$/';
        $cek       = DateTime::createFromFormat('Y-m-d', $tanggal);

        if ($cek === false || $cek->format('Y-m-d') !== $tanggal) {
            throw new InvalidArgumentException('Tanggal pinjam wajib diisi dengan benar.');
        }

        if ($tanggal < date('Y-m-d')) {
            throw new InvalidArgumentException('Tanggal pinjam tidak boleh sebelum hari ini.');
        }

        if (!preg_match($polaJam, $mulai) || !preg_match($polaJam, $selesai)) {
            throw new InvalidArgumentException('Jam mulai dan jam selesai wajib diisi.');
        }

        if ($tanggal === date('Y-m-d') && $mulai < date('H:i')) {
            throw new InvalidArgumentException('Jam mulai sudah lewat.');
        }

        if ($mulai >= $selesai) {
            throw new InvalidArgumentException('Jam selesai harus setelah jam mulai.');
        }

        if ($keperluan === '' || mb_strlen($keperluan) > 255) {
            throw new InvalidArgumentException('Keperluan wajib diisi, maksimal 255 karakter.');
        }

        return [
            'lab_id'      => $labId > 0 ? $labId : null,
            'tgl_pinjam'  => $tanggal,
            'jam_mulai'   => $mulai,
            'jam_selesai' => $selesai,
            'keperluan'   => $keperluan,
        ];
    }

    private function validateItems($items, $labId)
    {
        $bersih = [];

        foreach ($items as $equipmentId => $jumlah) {
            if (!preg_match('/^\d{1,6}$/', (string) $jumlah)) {
                throw new InvalidArgumentException('Jumlah pinjam harus berupa angka bulat.');
            }

            if ((int) $jumlah > 0) {
                $bersih[(int) $equipmentId] = (int) $jumlah;
            }
        }

        if ($labId === null && count($bersih) === 0) {
            throw new InvalidArgumentException('Pilih minimal satu ruangan atau satu alat.');
        }

        // Urutan yang selalu sama mencegah dua transaksi saling mengunci.
        ksort($bersih);

        return $bersih;
    }
}
