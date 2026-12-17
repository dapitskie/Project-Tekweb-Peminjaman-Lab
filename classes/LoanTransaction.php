<?php
// Class transaksi pengajuan peminjaman ruangan & alat oleh peminjam (Tahap 3)
// Stok alat langsung dikurangi saat pengajuan dibuat, dan dikembalikan jika pengajuan diedit/dibatalkan.

require_once __DIR__ . '/../config/Database.php';

date_default_timezone_set('Asia/Jakarta');

class LoanTransaction
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    // Cek apakah ruangan sudah dipesan (status disetujui) pada tanggal dan jam yang beririsan
    public function checkLabConflict($labId, $tanggal, $jamMulai, $jamSelesai, $exceptId = 0)
    {
        $sql = "SELECT 1 FROM loans
                WHERE lab_id = :lab_id
                  AND tgl_pinjam = :tanggal
                  AND status = 'disetujui'
                  AND jam_mulai < :selesai
                  AND jam_selesai > :mulai
                  AND id <> :except_id
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':lab_id'    => (int) $labId,
            ':tanggal'   => $tanggal,
            ':selesai'   => $jamSelesai,
            ':mulai'     => $jamMulai,
            ':except_id' => (int) $exceptId,
        ]);

        return $stmt->fetchColumn() !== false;
    }

    public function createTransaction($userId, $data, $items)
    {
        $userId = (int) $userId;
        $jadwal = $this->validasiJadwal($data);
        $barang = $this->validasiItems($items, $jadwal['lab_id']);
        $kode   = 'TRX-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

        $this->db->beginTransaction();

        try {
            $this->cekDanKunciLab($jadwal, 0);

            $sql = 'INSERT INTO loans (kode_transaksi, user_id, lab_id, tgl_pinjam, jam_mulai, jam_selesai, keperluan)
                    VALUES (:kode, :user_id, :lab_id, :tgl, :mulai, :selesai, :keperluan)';

            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':kode'      => $kode,
                ':user_id'   => $userId,
                ':lab_id'    => $jadwal['lab_id'],
                ':tgl'       => $jadwal['tgl_pinjam'],
                ':mulai'     => $jadwal['jam_mulai'],
                ':selesai'   => $jadwal['jam_selesai'],
                ':keperluan' => $jadwal['keperluan'],
            ]);

            $loanId = (int) $this->db->lastInsertId();
            $this->kunciStokDanSimpanDetail($loanId, $barang);

            $this->db->commit();
            return $kode;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function updatePendingLoan($loanId, $userId, $data, $items)
    {
        $loanId = (int) $loanId;
        $userId = (int) $userId;
        $jadwal = $this->validasiJadwal($data);
        $barang = $this->validasiItems($items, $jadwal['lab_id']);

        $this->db->beginTransaction();

        try {
            $this->kunciPengajuanPending($loanId, $userId);
            $this->kembalikanStokDanHapusDetail($loanId);
            $this->cekDanKunciLab($jadwal, $loanId);

            $sql = 'UPDATE loans
                    SET lab_id = :lab_id,
                        tgl_pinjam = :tgl,
                        jam_mulai = :mulai,
                        jam_selesai = :selesai,
                        keperluan = :keperluan
                    WHERE id = :id';

            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':lab_id'    => $jadwal['lab_id'],
                ':tgl'       => $jadwal['tgl_pinjam'],
                ':mulai'     => $jadwal['jam_mulai'],
                ':selesai'   => $jadwal['jam_selesai'],
                ':keperluan' => $jadwal['keperluan'],
                ':id'        => $loanId,
            ]);

            $this->kunciStokDanSimpanDetail($loanId, $barang);

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function cancelPendingLoan($loanId, $userId)
    {
        $loanId = (int) $loanId;
        $userId = (int) $userId;

        $this->db->beginTransaction();

        try {
            $this->kunciPengajuanPending($loanId, $userId);
            $this->kembalikanStokDanHapusDetail($loanId);

            $stmt = $this->db->prepare('DELETE FROM loans WHERE id = :id');
            $stmt->execute([':id' => $loanId]);

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function getUserLoans($userId)
    {
        $sql = 'SELECT loans.*, labs.nama_lab
                FROM loans
                LEFT JOIN labs ON labs.id = loans.lab_id
                WHERE loans.user_id = :user_id
                ORDER BY loans.id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':user_id' => (int) $userId]);
        $daftar = $stmt->fetchAll();

        foreach ($daftar as $i => $loan) {
            $daftar[$i]['items'] = $this->ambilDetailAlat($loan['id']);
        }

        return $daftar;
    }

    public function getUserLoan($loanId, $userId)
    {
        $sql = 'SELECT loans.*, labs.nama_lab
                FROM loans
                LEFT JOIN labs ON labs.id = loans.lab_id
                WHERE loans.id = :id AND loans.user_id = :user_id
                LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':id'      => (int) $loanId,
            ':user_id' => (int) $userId,
        ]);
        $loan = $stmt->fetch();

        if ($loan === false) {
            return null;
        }

        $loan['items'] = $this->ambilDetailAlat($loan['id']);
        return $loan;
    }

    private function ambilDetailAlat($loanId)
    {
        $sql = 'SELECT loan_details.equipment_id,
                       loan_details.jumlah_pinjam,
                       loan_details.kondisi_kembali,
                       loan_details.catatan_kembali,
                       equipments.kode_alat,
                       equipments.nama_alat
                FROM loan_details
                JOIN equipments ON equipments.id = loan_details.equipment_id
                WHERE loan_details.loan_id = :id
                ORDER BY equipments.kode_alat ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => (int) $loanId]);
        return $stmt->fetchAll();
    }

    private function kunciPengajuanPending($loanId, $userId)
    {
        $stmt = $this->db->prepare('SELECT status FROM loans WHERE id = :id AND user_id = :user_id FOR UPDATE');
        $stmt->execute([
            ':id'      => $loanId,
            ':user_id' => $userId,
        ]);
        $status = $stmt->fetchColumn();

        if ($status !== 'pending') {
            throw new InvalidArgumentException('Pengajuan berstatus pending tidak ditemukan.');
        }
    }

    private function cekDanKunciLab($jadwal, $exceptId)
    {
        if ($jadwal['lab_id'] === null) {
            return;
        }

        $stmt = $this->db->prepare('SELECT status FROM labs WHERE id = :id FOR UPDATE');
        $stmt->execute([':id' => $jadwal['lab_id']]);
        $statusLab = $stmt->fetchColumn();

        if ($statusLab !== 'tersedia') {
            throw new InvalidArgumentException('Ruangan lab sedang tidak tersedia.');
        }

        if ($this->checkLabConflict($jadwal['lab_id'], $jadwal['tgl_pinjam'], $jadwal['jam_mulai'], $jadwal['jam_selesai'], $exceptId)) {
            throw new InvalidArgumentException('Jadwal bentrok: ruangan sudah disetujui untuk peminjam lain pada jam tersebut.');
        }
    }

    private function kunciStokDanSimpanDetail($loanId, $barang)
    {
        $stmtKurang = $this->db->prepare(
            'UPDATE equipments
             SET stok_tersedia = stok_tersedia - :jumlah
             WHERE id = :id AND stok_tersedia >= :minimal'
        );

        $stmtInsert = $this->db->prepare(
            'INSERT INTO loan_details (loan_id, equipment_id, jumlah_pinjam)
             VALUES (:loan_id, :equipment_id, :jumlah)'
        );

        foreach ($barang as $equipmentId => $jumlah) {
            $stmtKurang->execute([
                ':jumlah'  => $jumlah,
                ':id'      => $equipmentId,
                ':minimal' => $jumlah,
            ]);

            if ($stmtKurang->rowCount() === 0) {
                throw new InvalidArgumentException('Stok salah satu alat tidak mencukupi. Silakan periksa kembali jumlah pinjam.');
            }

            $stmtInsert->execute([
                ':loan_id'      => $loanId,
                ':equipment_id' => $equipmentId,
                ':jumlah'       => $jumlah,
            ]);
        }
    }

    private function kembalikanStokDanHapusDetail($loanId)
    {
        $stmt = $this->db->prepare('SELECT equipment_id, jumlah_pinjam FROM loan_details WHERE loan_id = :id ORDER BY equipment_id ASC FOR UPDATE');
        $stmt->execute([':id' => $loanId]);
        $rows = $stmt->fetchAll();

        foreach ($rows as $row) {
            $eqId = (int) $row['equipment_id'];
            $jml  = (int) $row['jumlah_pinjam'];

            $stmtAlat = $this->db->prepare('SELECT stok_total, stok_tersedia FROM equipments WHERE id = :id FOR UPDATE');
            $stmtAlat->execute([':id' => $eqId]);
            $alat = $stmtAlat->fetch();

            if ($alat !== false) {
                $stokBaru = (int) $alat['stok_tersedia'] + $jml;
                if ($stokBaru > (int) $alat['stok_total']) {
                    $stokBaru = (int) $alat['stok_total'];
                }

                $stmtUp = $this->db->prepare('UPDATE equipments SET stok_tersedia = :stok WHERE id = :id');
                $stmtUp->execute([':stok' => $stokBaru, ':id' => $eqId]);
            }
        }

        $stmtDel = $this->db->prepare('DELETE FROM loan_details WHERE loan_id = :id');
        $stmtDel->execute([':id' => $loanId]);
    }

    private function validasiJadwal($data)
    {
        $tanggal   = isset($data['tgl_pinjam']) && is_string($data['tgl_pinjam']) ? trim($data['tgl_pinjam']) : '';
        $mulai     = isset($data['jam_mulai']) && is_string($data['jam_mulai']) ? trim($data['jam_mulai']) : '';
        $selesai   = isset($data['jam_selesai']) && is_string($data['jam_selesai']) ? trim($data['jam_selesai']) : '';
        $keperluan = isset($data['keperluan']) && is_string($data['keperluan']) ? trim($data['keperluan']) : '';
        $labId     = isset($data['lab_id']) && !is_array($data['lab_id']) ? (int) $data['lab_id'] : 0;

        $cekTgl = DateTime::createFromFormat('Y-m-d', $tanggal);
        if ($cekTgl === false || $cekTgl->format('Y-m-d') !== $tanggal) {
            throw new InvalidArgumentException('Tanggal pinjam tidak valid.');
        }

        if ($tanggal < date('Y-m-d')) {
            throw new InvalidArgumentException('Tanggal pinjam tidak boleh sebelum hari ini.');
        }

        $polaJam = '/^([01]\d|2[0-3]):[0-5]\d$/';
        if (!preg_match($polaJam, $mulai) || !preg_match($polaJam, $selesai)) {
            throw new InvalidArgumentException('Format jam mulai dan jam selesai harus HH:MM.');
        }

        if ($tanggal === date('Y-m-d') && $mulai < date('H:i')) {
            throw new InvalidArgumentException('Jam mulai untuk hari ini sudah lewat.');
        }

        if ($mulai >= $selesai) {
            throw new InvalidArgumentException('Jam selesai harus setelah jam mulai.');
        }

        if ($keperluan === '' || mb_strlen($keperluan) > 255) {
            throw new InvalidArgumentException('Keperluan wajib diisi (maksimal 255 karakter).');
        }

        return [
            'lab_id'      => $labId > 0 ? $labId : null,
            'tgl_pinjam'  => $tanggal,
            'jam_mulai'   => $mulai,
            'jam_selesai' => $selesai,
            'keperluan'   => $keperluan,
        ];
    }

    private function validasiItems($items, $labId)
    {
        if (!is_array($items)) {
            $items = [];
        }

        $bersih = [];
        foreach ($items as $equipmentId => $jumlah) {
            if (is_array($jumlah) || !preg_match('/^\d{1,6}$/', trim((string) $jumlah))) {
                throw new InvalidArgumentException('Jumlah pinjam alat harus berupa angka bulat.');
            }

            $angka = (int) $jumlah;
            if ($angka > 0) {
                $bersih[(int) $equipmentId] = $angka;
            }
        }

        if ($labId === null && count($bersih) === 0) {
            throw new InvalidArgumentException('Pilih minimal satu ruangan lab atau satu alat praktikum.');
        }

        ksort($bersih);
        return $bersih;
    }
}
