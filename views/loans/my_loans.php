<?php
// Halaman riwayat peminjaman milik peminjam sendiri (pengajuan pending masih bisa diedit / dibatalkan)

require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../classes/Auth.php';
require_once __DIR__ . '/../../classes/LoanTransaction.php';

$auth = new Auth();

if (!$auth->checkRole('peminjam')) {
    header('Location: ' . url('index.php'));
    exit;
}

$hariIni = date('Y-m-d');

$pageTitle  = 'Riwayat Peminjaman';
$pageLayout = 'app';
$activeMenu = 'my_loans';
require __DIR__ . '/../../includes/header.php';
?>
<div class="mx-auto max-w-6xl">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Riwayat Peminjaman Saya</h1>
            <p class="mt-1 text-sm text-gray-600">Pengajuan yang masih berstatus pending dapat diedit atau dibatalkan.</p>
        </div>

        <a href="<?= e(url('views/loans/create_loan.php')) ?>"
           class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
            + Ajukan Peminjaman
        </a>
    </div>

    <div class="mt-6 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-sm">
                <thead>
                    <tr class="border-b border-gray-200 bg-gray-50 text-xs font-semibold text-gray-600">
                        <th class="px-4 py-3">Kode</th>
                        <th class="px-4 py-3">Jadwal</th>
                        <th class="px-4 py-3">Ruangan &amp; Alat</th>
                        <th class="px-4 py-3">Keperluan</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody id="tbody-riwayat">
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-gray-500">Memuat riwayat peminjaman...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal edit pengajuan pending -->
<div id="modal-edit-loan" style="display:none;" class="fixed inset-0 z-50 overflow-y-auto bg-black/50 p-4">
    <div class="mx-auto mt-10 w-full max-w-lg rounded-xl bg-white p-6 shadow-lg">
        <h2 class="text-lg font-bold text-gray-900">Edit Pengajuan Pending</h2>

        <form id="form-edit-loan" class="mt-4 space-y-4">
            <input type="hidden" name="csrf_token" value="<?= e($auth->csrfToken()) ?>">
            <input type="hidden" name="id" id="edit-loan-id" value="">

            <div>
                <label for="edit_lab_id" class="block text-sm font-medium text-gray-700">Ruangan Lab</label>
                <select id="edit_lab_id" name="lab_id"
                        class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none"></select>
            </div>

            <div>
                <label for="edit_tgl_pinjam" class="block text-sm font-medium text-gray-700">Tanggal Pinjam</label>
                <input type="date" id="edit_tgl_pinjam" name="tgl_pinjam" min="<?= e($hariIni) ?>" required
                       class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="edit_jam_mulai" class="block text-sm font-medium text-gray-700">Jam Mulai</label>
                    <input type="time" id="edit_jam_mulai" name="jam_mulai" required
                           class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
                </div>
                <div>
                    <label for="edit_jam_selesai" class="block text-sm font-medium text-gray-700">Jam Selesai</label>
                    <input type="time" id="edit_jam_selesai" name="jam_selesai" required
                           class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
                </div>
            </div>

            <div>
                <label for="edit_keperluan" class="block text-sm font-medium text-gray-700">Keperluan</label>
                <textarea id="edit_keperluan" name="keperluan" rows="2" maxlength="255" required
                          class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none"></textarea>
            </div>

            <div>
                <p class="text-sm font-medium text-gray-700">Jumlah Alat (isi 0 bila tidak dipinjam)</p>
                <div id="daftar-edit-alat" class="mt-2 max-h-52 space-y-2 overflow-y-auto rounded-lg border border-gray-200 p-3"></div>
            </div>

            <p id="error-edit-loan" style="display:none;" class="rounded-lg bg-red-50 p-3 text-sm text-red-700"></p>

            <div class="flex justify-end gap-2 border-t border-gray-200 pt-4">
                <button type="button" id="btn-batal-edit-loan"
                        class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                    Tutup
                </button>
                <button type="submit" id="btn-simpan-edit-loan"
                        class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
$(document).ready(function () {
    var urlAjax = '<?= e(url('ajax/ajax_cart_loan.php')) ?>';
    var csrfToken = $('#form-edit-loan input[name="csrf_token"]').val();

    function badgeStatusLoan(status) {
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

    function muatRiwayat() {
        $.ajax({
            url: urlAjax,
            type: 'GET',
            dataType: 'json',
            data: { action: 'loan_list' },
            success: function (response) {
                var daftar = response.data.loans;
                $('#tbody-riwayat').html('');

                if (daftar.length === 0) {
                    $('#tbody-riwayat').append('<tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">Belum ada riwayat pengajuan peminjaman.</td></tr>');
                    return;
                }

                $.each(daftar, function (index, loan) {
                    var barangHtml = '';
                    if (loan.nama_lab) {
                        barangHtml += '<div class="font-semibold text-gray-900">' + esc(loan.nama_lab) + '</div>';
                    }
                    if (loan.items && loan.items.length > 0) {
                        $.each(loan.items, function (i, it) {
                            barangHtml += '<div class="text-xs text-gray-600">- ' + esc(it.nama_alat) + ' (' + Number(it.jumlah_pinjam) + ' unit)</div>';
                        });
                    }

                    var infoCatatan = '';
                    if (loan.catatan_laboran) {
                        infoCatatan = '<p class="mt-1 text-xs text-gray-500">Catatan: ' + esc(loan.catatan_laboran) + '</p>';
                    }

                    var aksiHtml = '<span class="text-xs text-gray-400">-</span>';
                    if (loan.status === 'pending') {
                        aksiHtml = '<button type="button" data-id="' + Number(loan.id) + '" class="btn-edit-loan mr-1 rounded border border-gray-300 px-3 py-1 text-xs font-medium text-gray-700 hover:bg-gray-50">Edit</button>' +
                                   '<button type="button" data-id="' + Number(loan.id) + '" class="btn-batal-loan rounded border border-red-200 px-3 py-1 text-xs font-medium text-red-600 hover:bg-red-50">Batalkan</button>';
                    }

                    var jam = loan.jam_mulai.substring(0, 5) + ' - ' + loan.jam_selesai.substring(0, 5);

                    var baris = '<tr class="border-b border-gray-100 align-top">' +
                        '<td class="px-4 py-3 font-medium text-gray-900">' + esc(loan.kode_transaksi) + '</td>' +
                        '<td class="px-4 py-3"><div>' + esc(loan.tgl_pinjam) + '</div><div class="text-xs text-gray-500">' + esc(jam) + '</div></td>' +
                        '<td class="px-4 py-3">' + barangHtml + '</td>' +
                        '<td class="px-4 py-3 text-gray-700">' + esc(loan.keperluan) + '</td>' +
                        '<td class="px-4 py-3">' + badgeStatusLoan(loan.status) + infoCatatan + '</td>' +
                        '<td class="px-4 py-3 text-right">' + aksiHtml + '</td>' +
                    '</tr>';

                    $('#tbody-riwayat').append(baris);
                });
            },
            error: function (xhr) {
                $('#tbody-riwayat').html('<tr><td colspan="6" class="px-4 py-8 text-center text-red-600">' + esc(ambilPesanGagal(xhr)) + '</td></tr>');
            }
        });
    }

    $('#tbody-riwayat').on('click', '.btn-edit-loan', function () {
        var id = $(this).data('id');

        $.ajax({
            url: urlAjax,
            type: 'GET',
            dataType: 'json',
            data: { action: 'loan_get', id: id },
            success: function (response) {
                var loan = response.data.loan;

                $('#edit_lab_id').html('<option value="0">-- Tanpa Ruangan --</option>');
                $.each(response.data.labs, function (index, lab) {
                    $('#edit_lab_id').append('<option value="' + Number(lab.id) + '">' + esc(lab.nama_lab) + '</option>');
                });

                $('#daftar-edit-alat').html('');
                $.each(response.data.equipments, function (index, item) {
                    $('#daftar-edit-alat').append(
                        '<div class="flex items-center justify-between gap-2 text-sm">' +
                            '<span>' + esc(item.nama_alat) + ' <span class="text-xs text-gray-500">(maks ' + Number(item.maksimal) + ')</span></span>' +
                            '<input type="number" name="items[' + Number(item.id) + ']" min="0" max="' + Number(item.maksimal) + '" value="' + Number(item.jumlah) + '" required ' +
                                   'class="w-20 rounded border border-gray-300 px-2 py-1 text-sm">' +
                        '</div>'
                    );
                });

                $('#edit-loan-id').val(loan.id);
                $('#edit_lab_id').val(loan.lab_id || 0);
                $('#edit_tgl_pinjam').val(loan.tgl_pinjam);
                $('#edit_jam_mulai').val(loan.jam_mulai.substring(0, 5));
                $('#edit_jam_selesai').val(loan.jam_selesai.substring(0, 5));
                $('#edit_keperluan').val(loan.keperluan);
                $('#error-edit-loan').hide();
                $('#modal-edit-loan').show();
            },
            error: function (xhr) {
                showToast(ambilPesanGagal(xhr), 'error');
            }
        });
    });

    $('#btn-batal-edit-loan').click(function () {
        $('#modal-edit-loan').hide();
    });

    $('#form-edit-loan').submit(function (e) {
        e.preventDefault();
        $('#btn-simpan-edit-loan').prop('disabled', true).text('Menyimpan...');

        $.ajax({
            url: urlAjax,
            type: 'POST',
            dataType: 'json',
            data: $(this).serialize() + '&action=loan_update',
            success: function (response) {
                $('#modal-edit-loan').hide();
                showToast(response.message, 'ok');
                muatRiwayat();
            },
            error: function (xhr) {
                $('#error-edit-loan').text(ambilPesanGagal(xhr)).show();
            },
            complete: function () {
                $('#btn-simpan-edit-loan').prop('disabled', false).text('Simpan Perubahan');
            }
        });
    });

    $('#tbody-riwayat').on('click', '.btn-batal-loan', function () {
        var id = $(this).data('id');
        if (!confirm('Batalkan pengajuan ini? Data pengajuan akan dihapus dan stok alat dikembalikan.')) {
            return;
        }

        $.ajax({
            url: urlAjax,
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'loan_cancel',
                id: id,
                csrf_token: csrfToken
            },
            success: function (response) {
                showToast(response.message, 'ok');
                muatRiwayat();
            },
            error: function (xhr) {
                showToast(ambilPesanGagal(xhr), 'error');
            }
        });
    });

    muatRiwayat();
});
</script>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
