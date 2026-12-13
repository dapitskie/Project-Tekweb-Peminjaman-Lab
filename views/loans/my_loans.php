<?php
/**
 * views/loans/my_loans.php
 *
 * Riwayat peminjaman sendiri. Pengajuan pending bisa diedit atau dibatalkan.
 */

require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../classes/Auth.php';
require_once __DIR__ . '/../../classes/LoanTransaction.php';

$auth = new Auth();

if (!$auth->checkRole('peminjam')) {
    header('Location: ' . url('index.php'));
    exit;
}

$pageTitle  = 'Riwayat peminjaman';
$pageLayout = 'app';
$activeMenu = 'my_loans';
require __DIR__ . '/../../includes/header.php';
?>
<div class="mx-auto w-full max-w-6xl px-6 py-10 sm:px-10">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight">Riwayat peminjaman</h1>
            <p class="mt-2 max-w-lg text-sm leading-relaxed text-ink/60">
                Pengajuan berstatus pending masih bisa diubah atau dibatalkan.
            </p>
        </div>

        <a href="<?= e(url('views/loans/create_loan.php')) ?>"
           class="rounded-lg bg-teal px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-deep"
        >+ Ajukan peminjaman</a>
    </header>

    <section class="mt-8 overflow-hidden rounded-xl border border-line bg-white">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[820px] border-collapse text-left text-sm">
                <thead>
                    <tr class="border-b border-line text-xs font-semibold text-ink/45">
                        <th scope="col" class="px-5 py-3">Kode</th>
                        <th scope="col" class="px-5 py-3">Jadwal</th>
                        <th scope="col" class="px-5 py-3">Ruangan &amp; alat</th>
                        <th scope="col" class="px-5 py-3">Keperluan</th>
                        <th scope="col" class="px-5 py-3">Status</th>
                        <th scope="col" class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody id="loan-rows">
                    <tr><td colspan="6" class="px-5 py-10 text-center text-ink/45">Memuat riwayat...</td></tr>
                </tbody>
            </table>
        </div>
    </section>
</div>

<!-- Modal form edit pengajuan -->
<div id="loan-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4"
     role="dialog" aria-modal="true" aria-labelledby="modal-title">
    <div id="modal-backdrop" class="absolute inset-0 bg-ink/45"></div>

    <div class="relative max-h-full w-full max-w-lg overflow-y-auto rounded-xl border border-line bg-white shadow-xl">
        <div class="border-b border-line px-6 py-4">
            <h2 id="modal-title" class="text-lg font-bold">Edit pengajuan</h2>
        </div>

        <form id="loan-form" class="space-y-4 px-6 py-5">
            <input type="hidden" name="csrf_token" value="<?= e($auth->csrfToken()) ?>">
            <input type="hidden" name="id" id="loan-id" value="">

            <div>
                <label for="lab_id" class="block text-sm font-medium">Ruangan lab</label>
                <select id="lab_id" name="lab_id" class="mt-2 w-full rounded-lg border border-line bg-white px-3 py-2 text-sm"></select>
            </div>

            <?php require __DIR__ . '/jadwal_fields.php'; ?>

            <fieldset>
                <legend class="text-sm font-medium">Jumlah alat (0 = tidak dipinjam)</legend>
                <div id="item-fields" class="mt-2"></div>
            </fieldset>

            <p id="form-error" class="hidden rounded-lg border-l-2 border-rose bg-rose/5 px-4 py-2.5 text-sm text-rose"></p>

            <div class="flex items-center justify-end gap-2 border-t border-line pt-4">
                <button type="button" id="btn-close"
                        class="rounded-lg border border-line px-4 py-2.5 text-sm font-medium text-ink/70 hover:border-ink/30"
                >Tutup</button>
                <button type="submit" id="btn-submit"
                        class="rounded-lg bg-teal px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-deep disabled:opacity-60"
                >Simpan</button>
            </div>
        </form>
    </div>
</div>

<script src="<?= e(url('views/loans/loan.js')) ?>"></script>
<script>
    jQuery(function ($) {
        const ENDPOINT = '<?= e(url('ajax/ajax_cart_loan.php')) ?>';
        const TOKEN    = $('#loan-form input[name="csrf_token"]').val();

        function barisPesan(teks) {
            return '<tr><td colspan="6" class="px-5 py-12 text-center text-ink/50">' + esc(teks) + '</td></tr>';
        }

        function tombol(kelas, id, label) {
            return '<button type="button" class="' + kelas + ' rounded-lg border border-line px-3 py-1.5 ' +
                'text-xs font-medium" data-id="' + Number(id) + '">' + label + '</button>';
        }

        function barisLoan(loan) {
            const barang = loan.items.map(function (item) {
                return esc(item.nama_alat) + ' &times; ' + Number(item.jumlah_pinjam);
            });

            if (loan.nama_lab) {
                barang.unshift('<span class="font-medium">' + esc(loan.nama_lab) + '</span>');
            }

            let aksi = '';

            if (loan.status === 'pending') {
                aksi = '<span class="inline-flex gap-2">' +
                    tombol('btn-edit text-ink/70 hover:text-teal', loan.id, 'Edit') +
                    tombol('btn-cancel-loan text-rose hover:bg-rose/5', loan.id, 'Batalkan') + '</span>';
            }

            return '<tr class="border-b border-line align-top last:border-0">' +
                '<td class="px-5 py-4 font-mono text-xs">' + esc(loan.kode_transaksi) + '</td>' +
                '<td class="px-5 py-4">' + esc(loan.tgl_pinjam) + '<p class="text-xs text-ink/50">' +
                    esc(loan.jam_mulai.slice(0, 5) + ' - ' + loan.jam_selesai.slice(0, 5)) + '</p></td>' +
                '<td class="px-5 py-4">' + barang.join('<br>') + '</td>' +
                '<td class="px-5 py-4 text-ink/70">' + esc(loan.keperluan) + '</td>' +
                '<td class="px-5 py-4 text-xs font-medium capitalize">' + esc(loan.status) +
                    '<p class="mt-1 text-ink/50">' + esc(loan.catatan_laboran) + '</p></td>' +
                '<td class="px-5 py-4 text-right">' + aksi + '</td>' +
            '</tr>';
        }

        function muatRiwayat() {
            $.getJSON(ENDPOINT, { action: 'loan_list' })
                .done(function (res) {
                    const rows = res.data.loans.map(barisLoan).join('');

                    $('#loan-rows').html(rows || barisPesan('Belum ada pengajuan.'));
                })
                .fail(function (xhr) {
                    $('#loan-rows').html(barisPesan(pesanGagal(xhr)));
                });
        }

        function tutupModal() {
            $('#loan-modal').addClass('hidden').removeClass('flex');
        }

        // Mengisi form edit lalu menampilkannya.
        function bukaModal(data) {
            const loan = data.loan;
            let labs   = '<option value="0">Tanpa ruangan</option>';

            data.labs.forEach(function (lab) {
                labs += '<option value="' + Number(lab.id) + '">' + esc(lab.nama_lab) + '</option>';
            });

            const alat = data.equipments.map(function (item) {
                return '<label class="flex items-center justify-between gap-3 py-1.5 text-sm">' +
                    '<span>' + esc(item.nama_alat) +
                        ' <span class="text-xs text-ink/45">(maks ' + Number(item.maksimal) + ')</span></span>' +
                    '<input type="number" name="items[' + Number(item.id) + ']" min="0" ' +
                        'max="' + Number(item.maksimal) + '" value="' + Number(item.jumlah) + '" required ' +
                        'class="w-20 rounded-lg border border-line px-2 py-1">' +
                '</label>';
            });

            $('#loan-id').val(loan.id);
            $('#lab_id').html(labs).val(loan.lab_id || 0);
            $('#tgl_pinjam').val(loan.tgl_pinjam);
            $('#jam_mulai').val(loan.jam_mulai.slice(0, 5));
            $('#jam_selesai').val(loan.jam_selesai.slice(0, 5));
            $('#keperluan').val(loan.keperluan);
            $('#item-fields').html(alat.join(''));
            $('#form-error').addClass('hidden').text('');
            $('#loan-modal').removeClass('hidden').addClass('flex');
        }

        $('#loan-rows').on('click', '.btn-edit', function () {
            $.getJSON(ENDPOINT, { action: 'loan_get', id: $(this).data('id') })
                .done(function (res) {
                    bukaModal(res.data);
                })
                .fail(gagal);
        });

        $('#loan-form').on('submit', function (event) {
            event.preventDefault();

            const $btn = $('#btn-submit').prop('disabled', true).text('Menyimpan...');

            $.post(ENDPOINT, $(this).serialize() + '&action=loan_update', null, 'json')
                .done(function (res) {
                    tutupModal();
                    showToast(res.message, 'ok');
                    muatRiwayat();
                })
                .fail(function (xhr) {
                    $('#form-error').removeClass('hidden').text(pesanGagal(xhr));
                })
                .always(function () {
                    $btn.prop('disabled', false).text('Simpan');
                });
        });

        $('#loan-rows').on('click', '.btn-cancel-loan', function () {
            if (!window.confirm('Batalkan pengajuan ini? Pengajuan akan dihapus permanen.')) {
                return;
            }

            $.post(ENDPOINT, { action: 'loan_cancel', id: $(this).data('id'), csrf_token: TOKEN }, null, 'json')
                .done(function (res) {
                    showToast(res.message, 'ok');
                    muatRiwayat();
                })
                .fail(gagal);
        });

        $('#btn-close, #modal-backdrop').on('click', tutupModal);

        $(document).on('keydown', function (event) {
            if (event.key === 'Escape') {
                tutupModal();
            }
        });

        muatRiwayat();
    });
</script>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
