<?php
// Halaman laboran untuk memantau semua transaksi, verifikasi pengajuan, dan pengembalian alat (Tahap 4)

require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../classes/Auth.php';

$auth = new Auth();

if (!$auth->checkRole('laboran')) {
    header('Location: ' . url('index.php'));
    exit;
}

$filterAwal = bacaInput($_GET, 'status');
if (!in_array($filterAwal, ['pending', 'disetujui', 'ditolak', 'selesai'], true)) {
    $filterAwal = '';
}

$pageTitle  = 'Verifikasi Peminjaman';
$pageLayout = 'app';
$activeMenu = 'manage_loans';
require __DIR__ . '/../../includes/header.php';
?>
<div class="mx-auto max-w-6xl">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Verifikasi &amp; Pengembalian</h1>
            <p class="mt-1 text-sm text-gray-600">Setujui atau tolak pengajuan yang masuk, lalu catat pengembalian alat agar stok bertambah lagi.</p>
        </div>

        <a href="<?= e(url('views/approvals/dashboard.php')) ?>"
           class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
            Lihat Dashboard
        </a>
    </div>

    <div class="mt-6 rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center gap-3 border-b border-gray-200 p-4">
            <input
                type="text"
                id="input-cari"
                placeholder="Cari kode transaksi, nama peminjam, NRP, atau keperluan..."
                class="w-full flex-1 rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none sm:w-auto"
            >
            <select
                id="filter-status"
                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none sm:w-44"
            >
                <option value="">Semua status</option>
                <option value="pending" <?= $filterAwal === 'pending' ? 'selected' : '' ?>>Pending</option>
                <option value="disetujui" <?= $filterAwal === 'disetujui' ? 'selected' : '' ?>>Disetujui</option>
                <option value="ditolak" <?= $filterAwal === 'ditolak' ? 'selected' : '' ?>>Ditolak</option>
                <option value="selesai" <?= $filterAwal === 'selesai' ? 'selected' : '' ?>>Selesai</option>
            </select>
            <span id="info-total" class="ml-auto text-xs text-gray-500"></span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-sm">
                <thead>
                    <tr class="border-b border-gray-200 bg-gray-50 text-xs font-semibold text-gray-600">
                        <th class="px-4 py-3">Kode</th>
                        <th class="px-4 py-3">Peminjam</th>
                        <th class="px-4 py-3">Jadwal</th>
                        <th class="px-4 py-3">Ruangan &amp; Alat</th>
                        <th class="px-4 py-3">Keperluan</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody id="tbody-transaksi">
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-gray-500">Memuat data peminjaman...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal verifikasi pengajuan -->
<div id="modal-verifikasi" style="display:none;" class="fixed inset-0 z-50 overflow-y-auto bg-black/50 p-4">
    <div class="mx-auto mt-10 w-full max-w-lg rounded-xl bg-white p-6 shadow-lg">
        <h2 class="text-lg font-bold text-gray-900">Verifikasi Pengajuan</h2>
        <p id="info-verifikasi" class="mt-1 text-xs text-gray-500"></p>

        <form id="form-verifikasi" class="mt-4 space-y-4">
            <input type="hidden" name="csrf_token" value="<?= e($auth->csrfToken()) ?>">
            <input type="hidden" name="loan_id" id="verifikasi-loan-id" value="">

            <div id="ringkasan-verifikasi" class="rounded-lg bg-gray-50 p-3 text-xs leading-relaxed text-gray-700"></div>

            <div>
                <label for="pilihan-keputusan" class="block text-sm font-medium text-gray-700">Keputusan Laboran</label>
                <select id="pilihan-keputusan" name="keputusan"
                        class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
                    <option value="disetujui">Setujui Peminjaman</option>
                    <option value="ditolak">Tolak Peminjaman (Kembalikan Stok)</option>
                </select>
            </div>

            <div>
                <label for="verifikasi-catatan" class="block text-sm font-medium text-gray-700">Catatan Laboran (opsional)</label>
                <textarea id="verifikasi-catatan" name="catatan_laboran" rows="3" maxlength="255"
                          placeholder="Contoh: Silakan ambil alat di ruang laboran sebelum praktikum dimulai"
                          class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none"></textarea>
            </div>

            <p id="error-verifikasi" style="display:none;" class="rounded-lg bg-red-50 p-3 text-sm text-red-700"></p>

            <div class="flex justify-end gap-2 border-t border-gray-200 pt-4">
                <button type="button" id="btn-batal-verifikasi"
                        class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                    Batal
                </button>
                <button type="submit" id="btn-simpan-verifikasi"
                        class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                    Simpan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal pengembalian barang -->
<div id="modal-kembali" style="display:none;" class="fixed inset-0 z-50 overflow-y-auto bg-black/50 p-4">
    <div class="mx-auto mt-10 w-full max-w-xl rounded-xl bg-white p-6 shadow-lg">
        <h2 class="text-lg font-bold text-gray-900">Form Pengembalian Alat &amp; Ruangan</h2>
        <p id="info-kembali" class="mt-1 text-xs text-gray-500"></p>

        <form id="form-kembali" class="mt-4 space-y-4">
            <input type="hidden" name="csrf_token" value="<?= e($auth->csrfToken()) ?>">
            <input type="hidden" name="loan_id" id="kembali-loan-id" value="">

            <div>
                <p class="text-sm font-medium text-gray-700">Kondisi Tiap Alat yang Dikembalikan</p>
                <div id="tempat-cek-alat" class="mt-2 space-y-3"></div>
            </div>

            <div>
                <label for="kembali-catatan" class="block text-sm font-medium text-gray-700">Catatan Tambahan Laboran (opsional)</label>
                <input type="text" id="kembali-catatan" name="catatan_laboran" maxlength="255"
                       placeholder="Kosongkan bila tidak ada catatan tambahan"
                       class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
            </div>

            <p id="error-kembali" style="display:none;" class="rounded-lg bg-red-50 p-3 text-sm text-red-700"></p>

            <div class="flex justify-end gap-2 border-t border-gray-200 pt-4">
                <button type="button" id="btn-batal-kembali"
                        class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                    Batal
                </button>
                <button type="submit" id="btn-simpan-kembali"
                        class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                    Selesaikan Pengembalian
                </button>
            </div>
        </form>
    </div>
</div>

<script>
$(document).ready(function () {
    var urlAjax = '<?= e(url('ajax/ajax_return_report.php')) ?>';
    var timerCari = null;

    function badgeStatus(status) {
        if (status === 'pending') {
            return '<span class="rounded bg-yellow-100 px-2 py-0.5 text-xs font-semibold text-yellow-800">Pending</span>';
        }
        if (status === 'disetujui') {
            return '<span class="rounded bg-blue-100 px-2 py-0.5 text-xs font-semibold text-blue-800">Disetujui</span>';
        }
        if (status === 'ditolak') {
            return '<span class="rounded bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-700">Ditolak</span>';
        }
        return '<span class="rounded bg-green-100 px-2 py-0.5 text-xs font-semibold text-green-700">Selesai</span>';
    }

    function muatTransaksi() {
        $.ajax({
            url: urlAjax,
            type: 'GET',
            dataType: 'json',
            data: {
                action: 'list',
                status: $('#filter-status').val(),
                q: $('#input-cari').val()
            },
            success: function (response) {
                var daftar = response.data.loans;
                $('#info-total').text('Total: ' + response.data.total + ' transaksi');
                $('#tbody-transaksi').html('');

                if (daftar.length === 0) {
                    $('#tbody-transaksi').append('<tr><td colspan="7" class="px-4 py-8 text-center text-gray-500">Tidak ada data transaksi yang cocok.</td></tr>');
                    return;
                }

                $.each(daftar, function (index, row) {
                    var bagianBarang = '';
                    if (row.nama_lab) {
                        bagianBarang += '<div class="font-semibold text-gray-900">' + esc(row.nama_lab) + '</div>';
                    }

                    if (row.items && row.items.length > 0) {
                        $.each(row.items, function (i, it) {
                            bagianBarang += '<div class="text-xs text-gray-600">- ' + esc(it.nama_alat) + ' (' + Number(it.jumlah_pinjam) + ' unit)';
                            if (row.status === 'selesai' && it.kondisi_kembali) {
                                var warnaKondisi = it.kondisi_kembali === 'rusak' ? 'text-red-600 font-semibold' : 'text-green-700';
                                bagianBarang += ' <span class="' + warnaKondisi + '">[' + esc(it.kondisi_kembali) + ']</span>';
                                if (it.catatan_kembali) {
                                    bagianBarang += ' <span class="text-gray-500">(' + esc(it.catatan_kembali) + ')</span>';
                                }
                            }
                            bagianBarang += '</div>';
                        });
                    }

                    var infoStatus = '';
                    if (row.catatan_laboran) {
                        infoStatus += '<p class="mt-1 text-xs text-gray-500">Catatan: ' + esc(row.catatan_laboran) + '</p>';
                    }
                    if (row.tgl_kembali) {
                        infoStatus += '<p class="mt-0.5 text-xs text-gray-400">Kembali: ' + esc(row.tgl_kembali) + '</p>';
                    }

                    var tombolAksi = '<span class="text-xs text-gray-400">-</span>';
                    if (row.status === 'pending') {
                        tombolAksi = '<button type="button" data-id="' + Number(row.id) + '" class="btn-buka-verifikasi rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-700">Verifikasi</button>';
                    } else if (row.status === 'disetujui') {
                        tombolAksi = '<button type="button" data-id="' + Number(row.id) + '" class="btn-buka-kembali rounded-lg border border-blue-600 px-3 py-1.5 text-xs font-semibold text-blue-600 hover:bg-blue-50">Pengembalian</button>';
                    }

                    var jamPinjam = row.jam_mulai.substring(0, 5) + ' - ' + row.jam_selesai.substring(0, 5);

                    var baris = '<tr class="border-b border-gray-100 align-top">' +
                        '<td class="px-4 py-3 font-medium text-gray-900">' + esc(row.kode_transaksi) + '</td>' +
                        '<td class="px-4 py-3"><div class="font-medium text-gray-900">' + esc(row.nama_peminjam) + '</div>' +
                            '<div class="text-xs text-gray-500">' + esc(row.nrp_peminjam) + '</div></td>' +
                        '<td class="px-4 py-3"><div>' + esc(row.tgl_pinjam) + '</div>' +
                            '<div class="text-xs text-gray-500">' + esc(jamPinjam) + '</div></td>' +
                        '<td class="px-4 py-3">' + bagianBarang + '</td>' +
                        '<td class="px-4 py-3 text-gray-700">' + esc(row.keperluan) + '</td>' +
                        '<td class="px-4 py-3">' + badgeStatus(row.status) + infoStatus + '</td>' +
                        '<td class="px-4 py-3 text-right">' + tombolAksi + '</td>' +
                    '</tr>';

                    $('#tbody-transaksi').append(baris);
                });
            },
            error: function (xhr) {
                $('#tbody-transaksi').html('<tr><td colspan="7" class="px-4 py-8 text-center text-red-600">' + esc(ambilPesanGagal(xhr)) + '</td></tr>');
            }
        });
    }

    $('#filter-status').change(function () {
        muatTransaksi();
    });

    $('#input-cari').on('keyup', function () {
        clearTimeout(timerCari);
        timerCari = setTimeout(function () {
            muatTransaksi();
        }, 250);
    });

    $('#tbody-transaksi').on('click', '.btn-buka-verifikasi', function () {
        var id = $(this).data('id');

        $.ajax({
            url: urlAjax,
            type: 'GET',
            dataType: 'json',
            data: { action: 'detail', id: id },
            success: function (response) {
                var loan = response.data.loan;
                $('#verifikasi-loan-id').val(loan.id);
                $('#info-verifikasi').text(loan.kode_transaksi + ' - ' + loan.nama_peminjam + ' (' + loan.nrp_peminjam + ')');
                $('#pilihan-keputusan').val('disetujui');
                $('#verifikasi-catatan').val(loan.catatan_laboran || '');
                $('#error-verifikasi').hide();

                var infoHtml = '<div><strong>Jadwal:</strong> ' + esc(loan.tgl_pinjam) + ' (' +
                    esc(loan.jam_mulai.substring(0, 5)) + ' - ' + esc(loan.jam_selesai.substring(0, 5)) + ')</div>';
                infoHtml += '<div><strong>Ruangan:</strong> ' + (loan.nama_lab ? esc(loan.nama_lab) : 'Tidak meminjam ruangan') + '</div>';

                if (loan.items && loan.items.length > 0) {
                    var daftarAlat = [];
                    $.each(loan.items, function (i, alat) {
                        daftarAlat.push(esc(alat.nama_alat) + ' x' + Number(alat.jumlah_pinjam));
                    });
                    infoHtml += '<div><strong>Alat:</strong> ' + daftarAlat.join(', ') + '</div>';
                }

                $('#ringkasan-verifikasi').html(infoHtml);
                $('#modal-verifikasi').show();
            },
            error: function (xhr) {
                showToast(ambilPesanGagal(xhr), 'error');
            }
        });
    });

    $('#btn-batal-verifikasi').click(function () {
        $('#modal-verifikasi').hide();
    });

    $('#form-verifikasi').submit(function (e) {
        e.preventDefault();
        $('#btn-simpan-verifikasi').prop('disabled', true).text('Menyimpan...');

        $.ajax({
            url: urlAjax,
            type: 'POST',
            dataType: 'json',
            data: $(this).serialize() + '&action=verify',
            success: function (response) {
                $('#modal-verifikasi').hide();
                showToast(response.message, 'ok');
                muatTransaksi();
            },
            error: function (xhr) {
                $('#error-verifikasi').text(ambilPesanGagal(xhr)).show();
            },
            complete: function () {
                $('#btn-simpan-verifikasi').prop('disabled', false).text('Simpan');
            }
        });
    });

    $('#tbody-transaksi').on('click', '.btn-buka-kembali', function () {
        var id = $(this).data('id');

        $.ajax({
            url: urlAjax,
            type: 'GET',
            dataType: 'json',
            data: { action: 'detail', id: id },
            success: function (response) {
                var loan = response.data.loan;
                $('#kembali-loan-id').val(loan.id);
                $('#info-kembali').text(loan.kode_transaksi + ' - ' + loan.nama_peminjam);
                $('#kembali-catatan').val(loan.catatan_laboran || '');
                $('#error-kembali').hide();
                $('#tempat-cek-alat').html('');

                if (!loan.items || loan.items.length === 0) {
                    $('#tempat-cek-alat').append(
                        '<p class="rounded-lg bg-gray-50 p-3 text-xs text-gray-600">' +
                        'Peminjaman ini hanya memakai ruangan lab tanpa alat. Klik Selesaikan Pengembalian untuk menutup transaksi.' +
                        '</p>'
                    );
                } else {
                    $.each(loan.items, function (i, alat) {
                        var eqId = Number(alat.equipment_id);
                        var itemHtml = '<div class="rounded-lg border border-gray-200 p-3">' +
                            '<div class="flex items-center justify-between gap-2">' +
                                '<span class="text-sm font-semibold text-gray-900">' + esc(alat.nama_alat) + '</span>' +
                                '<span class="text-xs text-gray-500">' + Number(alat.jumlah_pinjam) + ' unit</span>' +
                            '</div>' +
                            '<div class="mt-2 grid gap-3 sm:grid-cols-2">' +
                                '<div>' +
                                    '<label class="block text-xs text-gray-600">Kondisi Kembali</label>' +
                                    '<select name="kondisi[' + eqId + ']" required class="mt-1 w-full rounded-lg border border-gray-300 px-2.5 py-1.5 text-sm">' +
                                        '<option value="baik">Baik</option>' +
                                        '<option value="rusak">Rusak</option>' +
                                    '</select>' +
                                '</div>' +
                                '<div>' +
                                    '<label class="block text-xs text-gray-600">Catatan Alat (opsional)</label>' +
                                    '<input type="text" name="catatan_kembali[' + eqId + ']" maxlength="255" placeholder="Contoh: lengkap / kabel longgar" ' +
                                           'class="mt-1 w-full rounded-lg border border-gray-300 px-2.5 py-1.5 text-sm">' +
                                '</div>' +
                            '</div>' +
                        '</div>';

                        $('#tempat-cek-alat').append(itemHtml);
                    });
                }

                $('#modal-kembali').show();
            },
            error: function (xhr) {
                showToast(ambilPesanGagal(xhr), 'error');
            }
        });
    });

    $('#btn-batal-kembali').click(function () {
        $('#modal-kembali').hide();
    });

    $('#form-kembali').submit(function (e) {
        e.preventDefault();
        $('#btn-simpan-kembali').prop('disabled', true).text('Memproses...');

        $.ajax({
            url: urlAjax,
            type: 'POST',
            dataType: 'json',
            data: $(this).serialize() + '&action=return',
            success: function (response) {
                $('#modal-kembali').hide();
                showToast(response.message, 'ok');
                muatTransaksi();
            },
            error: function (xhr) {
                $('#error-kembali').text(ambilPesanGagal(xhr)).show();
            },
            complete: function () {
                $('#btn-simpan-kembali').prop('disabled', false).text('Selesaikan Pengembalian');
            }
        });
    });

    muatTransaksi();
});
</script>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
