<?php
// Class verifikasi pengajuan peminjaman, pengembalian alat + stok balik, dan rekap dashboard (Tahap 4)

require_once __DIR__ . '/../config/Database.php';

date_default_timezone_set('Asia/Jakarta');

class LoanApproval
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getAllTransactions($status = '', $keyword = '')
    {
        $status  = is_string($status) ? trim($status) : '';
        $keyword = is_string($keyword) ? trim($keyword) : '';

        $sql = 'SELECT loans.*,
                       peminjam.nama AS nama_peminjam,
                       peminjam.nrp_nip AS nrp_peminjam,
                       labs.kode_lab,
                       labs.nama_lab,
                       petugas.nama AS nama_approver
                FROM loans
                JOIN users AS peminjam ON peminjam.id = loans.user_id
                LEFT JOIN labs ON labs.id = loans.lab_id
                LEFT JOIN users AS petugas ON petugas.id = loans.approved_by
                WHERE 1=1';

        $params = [];

        $daftarStatus = ['pending', 'disetujui', 'ditolak', 'selesai'];
        if (in_array($status, $daftarStatus, true)) {
            $sql .= ' AND loans.status = :status';
            $params[':status'] = $status;
        }

        if ($keyword !== '') {
            $sql .= ' AND (loans.kode_transaksi LIKE :kw1
                        OR peminjam.nama LIKE :kw2
                        OR peminjam.nrp_nip LIKE :kw3
                        OR loans.keperluan LIKE :kw4)';
            $cari = '%' . $keyword . '%';
            $params[':kw1'] = $cari;
            $params[':kw2'] = $cari;
            $params[':kw3'] = $cari;
            $params[':kw4'] = $cari;
        }

        $sql .= ' ORDER BY loans.id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $loans = $stmt->fetchAll();

        foreach ($loans as $i => $loan) {
            $loans[$i]['items'] = $this->ambilDetailAlat($loan['id']);
        }

        return $loans;
    }

    public function getTransactionById($loanId)
    {
        $loanId = (int) $loanId;
        if ($loanId <= 0) {
            return null;
        }

        $sql = 'SELECT loans.*,
                       peminjam.nama AS nama_peminjam,
                       peminjam.nrp_nip AS nrp_peminjam,
                       labs.kode_lab,
                       labs.nama_lab,
                       petugas.nama AS nama_approver
                FROM loans
                JOIN users AS peminjam ON peminjam.id = loans.user_id
                LEFT JOIN labs ON labs.id = loans.lab_id
                LEFT JOIN users AS petugas ON petugas.id = loans.approved_by
                WHERE loans.id = :id
                LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $loanId]);
        $loan = $stmt->fetch();

        if ($loan === false) {
            return null;
        }

        $loan['items'] = $this->ambilDetailAlat($loan['id']);
        return $loan;
    }

    public function verifyLoan($loanId, $approverId, $statusBaru, $catatanLaboran = '')
    {
        $loanId         = (int) $loanId;
        $approverId     = (int) $approverId;
        $statusBaru     = is_string($statusBaru) ? trim($statusBaru) : '';
        $catatanLaboran = is_string($catatanLaboran) ? trim($catatanLaboran) : '';

        if ($statusBaru !== 'disetujui' && $statusBaru !== 'ditolak') {
            throw new InvalidArgumentException('Status verifikasi harus disetujui atau ditolak.');
        }

        if (mb_strlen($catatanLaboran) > 255) {
            throw new InvalidArgumentException('Catatan laboran maksimal 255 karakter.');
        }

        $this->db->beginTransaction();

        try {
            $stmtLoan = $this->db->prepare('SELECT * FROM loans WHERE id = :id FOR UPDATE');
            $stmtLoan->execute([':id' => $loanId]);
            $loan = $stmtLoan->fetch();

            if ($loan === false) {
                throw new InvalidArgumentException('Data pengajuan tidak ditemukan.');
            }

            if ($loan['status'] !== 'pending') {
                throw new InvalidArgumentException('Hanya pengajuan berstatus pending yang bisa diverifikasi.');
            }

            if ($statusBaru === 'disetujui') {
                // Kalau memakai ruangan lab, cek ruangan masih tersedia dan tidak bentrok jadwal
                if ($loan['lab_id'] !== null) {
                    $stmtLab = $this->db->prepare('SELECT status FROM labs WHERE id = :lab_id FOR UPDATE');
                    $stmtLab->execute([':lab_id' => $loan['lab_id']]);
                    $statusLab = $stmtLab->fetchColumn();

                    if ($statusLab !== 'tersedia') {
                        throw new InvalidArgumentException('Ruangan lab sedang tidak tersedia.');
                    }

                    $sqlBentrok = "SELECT kode_transaksi FROM loans
                                   WHERE lab_id = :lab_id
                                     AND tgl_pinjam = :tanggal
                                     AND status = 'disetujui'
                                     AND jam_mulai < :selesai
                                     AND jam_selesai > :mulai
                                     AND id <> :except_id
                                   LIMIT 1";
                    $stmtBentrok = $this->db->prepare($sqlBentrok);
                    $stmtBentrok->execute([
                        ':lab_id'    => $loan['lab_id'],
                        ':tanggal'   => $loan['tgl_pinjam'],
                        ':selesai'   => $loan['jam_selesai'],
                        ':mulai'     => $loan['jam_mulai'],
                        ':except_id' => $loanId,
                    ]);
                    $kodeBentrok = $stmtBentrok->fetchColumn();

                    if ($kodeBentrok !== false) {
                        throw new InvalidArgumentException(
                            'Jadwal ruangan bentrok dengan pengajuan ' . $kodeBentrok . ' yang sudah disetujui.'
                        );
                    }
                }
            } else {
                // Pengajuan ditolak: kembalikan stok alat ke tabel equipments
                $this->kembalikanSemuaStok($loanId);
            }

            $stmtUpdate = $this->db->prepare(
                'UPDATE loans
                 SET status = :status,
                     approved_by = :approved_by,
                     catatan_laboran = :catatan
                 WHERE id = :id'
            );
            $stmtUpdate->execute([
                ':status'      => $statusBaru,
                ':approved_by' => $approverId,
                ':catatan'     => $catatanLaboran,
                ':id'          => $loanId,
            ]);

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function processReturn($loanId, $kondisiItems = [], $catatanItems = [], $catatanLaboran = '')
    {
        $loanId         = (int) $loanId;
        $kondisiItems   = is_array($kondisiItems) ? $kondisiItems : [];
        $catatanItems   = is_array($catatanItems) ? $catatanItems : [];
        $catatanLaboran = is_string($catatanLaboran) ? trim($catatanLaboran) : '';

        if (mb_strlen($catatanLaboran) > 255) {
            throw new InvalidArgumentException('Catatan laboran maksimal 255 karakter.');
        }

        $this->db->beginTransaction();

        try {
            $stmtLoan = $this->db->prepare('SELECT * FROM loans WHERE id = :id FOR UPDATE');
            $stmtLoan->execute([':id' => $loanId]);
            $loan = $stmtLoan->fetch();

            if ($loan === false) {
                throw new InvalidArgumentException('Data peminjaman tidak ditemukan.');
            }

            if ($loan['status'] !== 'disetujui') {
                throw new InvalidArgumentException('Hanya peminjaman berstatus disetujui yang bisa diproses pengembaliannya.');
            }

            $stmtDetail = $this->db->prepare(
                'SELECT id, equipment_id, jumlah_pinjam
                 FROM loan_details
                 WHERE loan_id = :loan_id
                 ORDER BY equipment_id ASC
                 FOR UPDATE'
            );
            $stmtDetail->execute([':loan_id' => $loanId]);
            $details = $stmtDetail->fetchAll();

            // Cek kondisi tiap alat lalu simpan; kalau ada yang tidak valid, rollBack() membatalkan semua perubahan
            foreach ($details as $item) {
                $eqId = (int) $item['equipment_id'];

                $kondisi = isset($kondisiItems[$eqId]) && is_string($kondisiItems[$eqId])
                    ? trim($kondisiItems[$eqId])
                    : '';

                if ($kondisi !== 'baik' && $kondisi !== 'rusak') {
                    throw new InvalidArgumentException('Kondisi kembali tiap alat wajib dipilih (baik atau rusak).');
                }

                $catatanAlat = isset($catatanItems[$eqId]) && is_string($catatanItems[$eqId])
                    ? trim($catatanItems[$eqId])
                    : '';

                if (mb_strlen($catatanAlat) > 255) {
                    throw new InvalidArgumentException('Catatan pengembalian alat maksimal 255 karakter.');
                }

                $stmtUpdateDetail = $this->db->prepare(
                    'UPDATE loan_details
                     SET kondisi_kembali = :kondisi,
                         catatan_kembali = :catatan
                     WHERE id = :id'
                );
                $stmtUpdateDetail->execute([
                    ':kondisi' => $kondisi,
                    ':catatan' => $catatanAlat,
                    ':id'      => $item['id'],
                ]);

                $this->tambahStokAlat($eqId, (int) $item['jumlah_pinjam']);
            }

            $catatanAkhir = $catatanLaboran !== '' ? $catatanLaboran : $loan['catatan_laboran'];

            $stmtSelesai = $this->db->prepare(
                "UPDATE loans
                 SET status = 'selesai',
                     tgl_kembali = :tgl_kembali,
                     catatan_laboran = :catatan
                 WHERE id = :id"
            );
            $stmtSelesai->execute([
                ':tgl_kembali' => date('Y-m-d H:i:s'),
                ':catatan'     => $catatanAkhir,
                ':id'          => $loanId,
            ]);

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function getDashboardSummary()
    {
        $totalRuangan    = (int) $this->db->query('SELECT COUNT(*) FROM labs')->fetchColumn();
        $ruanganTersedia = (int) $this->db->query("SELECT COUNT(*) FROM labs WHERE status = 'tersedia'")->fetchColumn();

        $rekapAlat = $this->db->query(
            'SELECT COUNT(*) AS jenis_alat,
                    COALESCE(SUM(stok_total), 0) AS total_unit,
                    COALESCE(SUM(stok_tersedia), 0) AS unit_tersedia
             FROM equipments'
        )->fetch();

        $jumlahPending     = (int) $this->db->query("SELECT COUNT(*) FROM loans WHERE status = 'pending'")->fetchColumn();
        $peminjamanAktif   = (int) $this->db->query("SELECT COUNT(*) FROM loans WHERE status = 'disetujui'")->fetchColumn();
        $peminjamanSelesai = (int) $this->db->query("SELECT COUNT(*) FROM loans WHERE status = 'selesai'")->fetchColumn();

        $hariIni   = date('Y-m-d');
        $sqlJadwal = "SELECT loans.id,
                             loans.kode_transaksi,
                             loans.tgl_pinjam,
                             loans.jam_mulai,
                             loans.jam_selesai,
                             loans.keperluan,
                             loans.status,
                             users.nama AS nama_peminjam,
                             users.nrp_nip AS nrp_peminjam,
                             labs.kode_lab,
                             labs.nama_lab
                      FROM loans
                      JOIN users ON users.id = loans.user_id
                      JOIN labs ON labs.id = loans.lab_id
                      WHERE loans.tgl_pinjam = :hari_ini
                        AND loans.status IN ('disetujui', 'pending', 'selesai')
                      ORDER BY loans.jam_mulai ASC";

        $stmtJadwal = $this->db->prepare($sqlJadwal);
        $stmtJadwal->execute([':hari_ini' => $hariIni]);
        $jadwalHariIni = $stmtJadwal->fetchAll();

        $sqlPending = "SELECT loans.id,
                              loans.kode_transaksi,
                              loans.tgl_pinjam,
                              loans.jam_mulai,
                              loans.jam_selesai,
                              loans.keperluan,
                              users.nama AS nama_peminjam,
                              labs.nama_lab
                       FROM loans
                       JOIN users ON users.id = loans.user_id
                       LEFT JOIN labs ON labs.id = loans.lab_id
                       WHERE loans.status = 'pending'
                       ORDER BY loans.id DESC
                       LIMIT 5";
        $pendingTerbaru = $this->db->query($sqlPending)->fetchAll();

        return [
            'total_ruangan'      => $totalRuangan,
            'ruangan_tersedia'   => $ruanganTersedia,
            'jenis_alat'         => (int) $rekapAlat['jenis_alat'],
            'total_unit_alat'    => (int) $rekapAlat['total_unit'],
            'alat_tersedia'      => (int) $rekapAlat['unit_tersedia'],
            'pengajuan_pending'  => $jumlahPending,
            'peminjaman_aktif'   => $peminjamanAktif,
            'peminjaman_selesai' => $peminjamanSelesai,
            'hari_ini'           => $hariIni,
            'jadwal_hari_ini'    => $jadwalHariIni,
            'pending_terbaru'    => $pendingTerbaru,
        ];
    }

    private function ambilDetailAlat($loanId)
    {
        $sql = 'SELECT loan_details.id AS detail_id,
                       loan_details.equipment_id,
                       loan_details.jumlah_pinjam,
                       loan_details.kondisi_kembali,
                       loan_details.catatan_kembali,
                       equipments.kode_alat,
                       equipments.nama_alat
                FROM loan_details
                JOIN equipments ON equipments.id = loan_details.equipment_id
                WHERE loan_details.loan_id = :loan_id
                ORDER BY equipments.kode_alat ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':loan_id' => (int) $loanId]);
        return $stmt->fetchAll();
    }

    private function kembalikanSemuaStok($loanId)
    {
        $stmt = $this->db->prepare(
            'SELECT equipment_id, jumlah_pinjam
             FROM loan_details
             WHERE loan_id = :loan_id
             ORDER BY equipment_id ASC
             FOR UPDATE'
        );
        $stmt->execute([':loan_id' => (int) $loanId]);
        $items = $stmt->fetchAll();

        foreach ($items as $item) {
            $this->tambahStokAlat((int) $item['equipment_id'], (int) $item['jumlah_pinjam']);
        }
    }

    private function tambahStokAlat($equipmentId, $jumlah)
    {
        $stmtAlat = $this->db->prepare('SELECT stok_total, stok_tersedia FROM equipments WHERE id = :id FOR UPDATE');
        $stmtAlat->execute([':id' => (int) $equipmentId]);
        $alat = $stmtAlat->fetch();

        if ($alat === false) {
            return;
        }

        $stokBaru = (int) $alat['stok_tersedia'] + (int) $jumlah;
        if ($stokBaru > (int) $alat['stok_total']) {
            $stokBaru = (int) $alat['stok_total'];
        }

        $stmtUpdate = $this->db->prepare('UPDATE equipments SET stok_tersedia = :stok WHERE id = :id');
        $stmtUpdate->execute([
            ':stok' => $stokBaru,
            ':id'   => (int) $equipmentId,
        ]);
    }
}
