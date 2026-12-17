<?php
// Halaman dashboard rekap statistik inventaris, status peminjaman, dan jadwal lab hari ini (Tahap 4)

require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../classes/Auth.php';
require_once __DIR__ . '/../../classes/LoanApproval.php';

$auth = new Auth();

if (!$auth->checkRole('laboran')) {
    header('Location: ' . url('index.php'));
    exit;
}

$approval  = new LoanApproval();
$ringkasan = $approval->getDashboardSummary();

$pageTitle  = 'Dashboard Rekap';
$pageLayout = 'app';
$activeMenu = 'dashboard';
require __DIR__ . '/../../includes/header.php';
?>
<div class="mx-auto max-w-6xl">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Dashboard Rekap Laboratorium</h1>
            <p class="mt-1 text-sm text-gray-600">Ringkasan ketersediaan ruangan &amp; alat, pengajuan pending, dan jadwal lab hari ini.</p>
        </div>

        <div class="flex flex-wrap gap-2">
            <button
                type="button"
                id="btn-refresh-dashboard"
                class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
            >
                Muat Ulang
            </button>
            <a
                href="<?= e(url('views/approvals/manage_loans.php')) ?>"
                class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700"
            >
                Verifikasi Peminjaman
            </a>
        </div>
    </div>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-medium text-gray-500">Total Ruangan Lab</p>
            <p id="angka-ruangan" class="mt-2 text-3xl font-bold text-gray-900"><?= e($ringkasan['total_ruangan']) ?></p>
            <p id="sub-ruangan" class="mt-1 text-xs text-green-700">
                <?= e($ringkasan['ruangan_tersedia']) ?> ruangan tersedia
            </p>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-medium text-gray-500">Stok Alat Tersedia</p>
            <p id="angka-alat" class="mt-2 text-3xl font-bold text-gray-900"><?= e($ringkasan['alat_tersedia']) ?></p>
            <p id="sub-alat" class="mt-1 text-xs text-gray-500">
                dari <?= e($ringkasan['total_unit_alat']) ?> unit (<?= e($ringkasan['jenis_alat']) ?> jenis)
            </p>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-medium text-gray-500">Peminjaman Aktif</p>
            <p id="angka-aktif" class="mt-2 text-3xl font-bold text-blue-600"><?= e($ringkasan['peminjaman_aktif']) ?></p>
            <p id="sub-selesai" class="mt-1 text-xs text-gray-500">
                <?= e($ringkasan['peminjaman_selesai']) ?> transaksi selesai
            </p>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-medium text-gray-500">Pengajuan Pending</p>
            <p id="angka-pending" class="mt-2 text-3xl font-bold text-yellow-600"><?= e($ringkasan['pengajuan_pending']) ?></p>
            <a href="<?= e(url('views/approvals/manage_loans.php?status=pending')) ?>"
               class="mt-1 inline-block text-xs font-semibold text-blue-600 hover:underline">
                Periksa pengajuan
            </a>
        </div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="border-b border-gray-200 px-5 py-4">
                <h2 class="text-base font-bold text-gray-900">Jadwal Pemakaian Lab Hari Ini</h2>
                <p class="mt-0.5 text-xs text-gray-500">Tanggal: <span id="label-tanggal"><?= e($ringkasan['hari_ini']) ?></span></p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 bg-gray-50 text-xs font-semibold text-gray-600">
                            <th class="px-4 py-3">Jam</th>
                            <th class="px-4 py-3">Ruangan</th>
                            <th class="px-4 py-3">Peminjam</th>
                            <th class="px-4 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-jadwal-hari-ini">
                        <?php if (count($ringkasan['jadwal_hari_ini']) === 0): ?>
                            <tr>
                                <td colspan="4" class="px-4 py-8 text-center text-sm text-gray-500">
                                    Belum ada jadwal pemakaian ruangan lab untuk hari ini.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($ringkasan['jadwal_hari_ini'] as $jdw): ?>
                                <tr class="border-b border-gray-100">
                                    <td class="px-4 py-3 text-xs font-medium">
                                        <?= e(substr($jdw['jam_mulai'], 0, 5) . ' - ' . substr($jdw['jam_selesai'], 0, 5)) ?>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-medium text-gray-900"><?= e($jdw['nama_lab']) ?></div>
                                        <div class="text-xs text-gray-500"><?= e($jdw['keperluan']) ?></div>
                                    </td>
                                    <td class="px-4 py-3 text-xs">
                                        <div class="font-medium text-gray-900"><?= e($jdw['nama_peminjam']) ?></div>
                                        <div class="text-gray-500"><?= e($jdw['nrp_peminjam']) ?></div>
                                    </td>
                                    <td class="px-4 py-3 text-xs font-semibold capitalize">
                                        <?= e($jdw['status']) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-gray-200 px-5 py-4">
                <div>
                    <h2 class="text-base font-bold text-gray-900">Menunggu Persetujuan</h2>
                    <p class="mt-0.5 text-xs text-gray-500">Maksimal 5 pengajuan pending terbaru</p>
                </div>
                <a href="<?= e(url('views/approvals/manage_loans.php?status=pending')) ?>"
                   class="text-xs font-semibold text-blue-600 hover:underline">Lihat semua</a>
            </div>

            <div id="box-pending-terbaru" class="divide-y divide-gray-100">
                <?php if (count($ringkasan['pending_terbaru']) === 0): ?>
                    <p class="px-5 py-8 text-center text-sm text-gray-500">
                        Tidak ada pengajuan pending saat ini.
                    </p>
                <?php else: ?>
                    <?php foreach ($ringkasan['pending_terbaru'] as $item): ?>
                        <div class="flex items-center justify-between gap-3 px-5 py-3.5 text-sm">
                            <div>
                                <p class="text-xs text-gray-500"><?= e($item['kode_transaksi']) ?></p>
                                <p class="font-semibold text-gray-900"><?= e($item['nama_peminjam']) ?></p>
                                <p class="text-xs text-gray-600">
                                    <?= e($item['tgl_pinjam']) ?> (<?= e(substr($item['jam_mulai'], 0, 5)) ?> - <?= e(substr($item['jam_selesai'], 0, 5)) ?>)
                                    <?= $item['nama_lab'] ? ' - ' . e($item['nama_lab']) : ' - Pinjam alat saja' ?>
                                </p>
                            </div>
                            <a href="<?= e(url('views/approvals/manage_loans.php?status=pending')) ?>"
                               class="rounded-lg border border-blue-600 px-3 py-1.5 text-xs font-semibold text-blue-600 hover:bg-blue-50">
                                Cek
                            </a>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function () {
    var urlAjax = '<?= e(url('ajax/ajax_return_report.php')) ?>';
    var linkPending = '<?= e(url('views/approvals/manage_loans.php?status=pending')) ?>';

    $('#btn-refresh-dashboard').click(function () {
        var $btn = $(this);
        $btn.prop('disabled', true).text('Memuat...');

        $.ajax({
            url: urlAjax,
            type: 'GET',
            dataType: 'json',
            data: { action: 'summary' },
            success: function (response) {
                var d = response.data;
                $('#angka-ruangan').text(d.total_ruangan);
                $('#sub-ruangan').text(d.ruangan_tersedia + ' ruangan tersedia');
                $('#angka-alat').text(d.alat_tersedia);
                $('#sub-alat').text('dari ' + d.total_unit_alat + ' unit (' + d.jenis_alat + ' jenis)');
                $('#angka-aktif').text(d.peminjaman_aktif);
                $('#sub-selesai').text(d.peminjaman_selesai + ' transaksi selesai');
                $('#angka-pending').text(d.pengajuan_pending);
                $('#label-tanggal').text(d.hari_ini);

                $('#tbody-jadwal-hari-ini').html('');
                if (d.jadwal_hari_ini.length === 0) {
                    $('#tbody-jadwal-hari-ini').append(
                        '<tr><td colspan="4" class="px-4 py-8 text-center text-sm text-gray-500">Belum ada jadwal pemakaian ruangan lab untuk hari ini.</td></tr>'
                    );
                } else {
                    $.each(d.jadwal_hari_ini, function (index, j) {
                        var jam = j.jam_mulai.substring(0, 5) + ' - ' + j.jam_selesai.substring(0, 5);
                        $('#tbody-jadwal-hari-ini').append(
                            '<tr class="border-b border-gray-100">' +
                                '<td class="px-4 py-3 text-xs font-medium">' + esc(jam) + '</td>' +
                                '<td class="px-4 py-3"><div class="font-medium text-gray-900">' + esc(j.nama_lab) + '</div>' +
                                    '<div class="text-xs text-gray-500">' + esc(j.keperluan) + '</div></td>' +
                                '<td class="px-4 py-3 text-xs"><div class="font-medium text-gray-900">' + esc(j.nama_peminjam) + '</div>' +
                                    '<div class="text-gray-500">' + esc(j.nrp_peminjam) + '</div></td>' +
                                '<td class="px-4 py-3 text-xs font-semibold capitalize">' + esc(j.status) + '</td>' +
                            '</tr>'
                        );
                    });
                }

                $('#box-pending-terbaru').html('');
                if (d.pending_terbaru.length === 0) {
                    $('#box-pending-terbaru').append(
                        '<p class="px-5 py-8 text-center text-sm text-gray-500">Tidak ada pengajuan pending saat ini.</p>'
                    );
                } else {
                    $.each(d.pending_terbaru, function (index, p) {
                        var infoLab = p.nama_lab ? ' - ' + esc(p.nama_lab) : ' - Pinjam alat saja';
                        $('#box-pending-terbaru').append(
                            '<div class="flex items-center justify-between gap-3 px-5 py-3.5 text-sm">' +
                                '<div>' +
                                    '<p class="text-xs text-gray-500">' + esc(p.kode_transaksi) + '</p>' +
                                    '<p class="font-semibold text-gray-900">' + esc(p.nama_peminjam) + '</p>' +
                                    '<p class="text-xs text-gray-600">' + esc(p.tgl_pinjam) +
                                        ' (' + esc(p.jam_mulai.substring(0, 5)) + ' - ' + esc(p.jam_selesai.substring(0, 5)) + ')' +
                                        infoLab + '</p>' +
                                '</div>' +
                                '<a href="' + linkPending + '" class="rounded-lg border border-blue-600 px-3 py-1.5 text-xs font-semibold text-blue-600 hover:bg-blue-50">Cek</a>' +
                            '</div>'
                        );
                    });
                }

                showToast('Data dashboard diperbarui.', 'ok');
            },
            error: function () {
                showToast('Gagal memuat ulang dashboard.', 'error');
            },
            complete: function () {
                $btn.prop('disabled', false).text('Muat Ulang');
            }
        });
    });
});
</script>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
