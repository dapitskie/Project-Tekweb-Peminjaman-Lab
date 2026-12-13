<?php
/**
 * views/loans/create_loan.php
 *
 * Pengajuan ala POS: katalog di kiri, keranjang dan form di kanan.
 */

require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../classes/Auth.php';
require_once __DIR__ . '/../../classes/LoanTransaction.php';

$auth = new Auth();

if (!$auth->checkRole('peminjam')) {
    header('Location: ' . url('index.php'));
    exit;
}

$pageTitle  = 'Ajukan peminjaman';
$pageLayout = 'app';
$activeMenu = 'loan_create';
require __DIR__ . '/../../includes/header.php';
?>
<div class="mx-auto w-full max-w-6xl px-6 py-10 sm:px-10">
    <header>
        <h1 class="text-2xl font-extrabold tracking-tight">Ajukan peminjaman</h1>
        <p class="mt-2 max-w-lg text-sm leading-relaxed text-ink/60">
            Pilih ruangan dan alat, isi jadwalnya, lalu kirim dalam satu pengajuan.
        </p>
    </header>

    <div class="mt-8 grid items-start gap-6 lg:grid-cols-[1.4fr_1fr]">
        <!-- Kolom kiri: katalog -->
        <section>
            <label for="search" class="sr-only">Cari ruangan atau alat</label>
            <input id="search" type="search" autocomplete="off" placeholder="Cari ruangan atau alat"
                   class="w-full rounded-lg border border-line bg-white px-3 py-2 text-sm focus:border-teal focus:outline-none">

            <h2 class="mt-6 text-sm font-bold">Ruangan lab</h2>
            <div id="lab-list" class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2"></div>

            <h2 class="mt-6 text-sm font-bold">Alat praktikum</h2>
            <div id="equipment-list" class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2"></div>
        </section>

        <!-- Kolom kanan: keranjang + form -->
        <section class="rounded-xl border border-line bg-white p-6">
            <h2 class="text-lg font-bold">Keranjang</h2>
            <div id="cart" class="mt-3 text-sm"></div>

            <form id="checkout-form" class="mt-5 space-y-4 border-t border-line pt-5">
                <input type="hidden" name="csrf_token" value="<?= e($auth->csrfToken()) ?>">
                <?php require __DIR__ . '/jadwal_fields.php'; ?>

                <p id="form-error" class="hidden rounded-lg border-l-2 border-rose bg-rose/5 px-4 py-2.5 text-sm text-rose"></p>

                <button type="submit" id="btn-submit"
                        class="w-full rounded-lg bg-teal px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-deep disabled:opacity-60"
                >Kirim pengajuan</button>
            </form>
        </section>
    </div>
</div>

<script src="<?= e(url('views/loans/loan.js')) ?>"></script>
<script>
    jQuery(function ($) {
        const ENDPOINT = '<?= e(url('ajax/ajax_cart_loan.php')) ?>';
        const TOKEN    = $('#checkout-form input[name="csrf_token"]').val();

        let searchTimer = null;

        function kartu(judul, keterangan, kelas, id, label) {
            return '<div class="flex items-center justify-between gap-3 rounded-xl border border-line bg-white p-4">' +
                '<div class="min-w-0">' +
                    '<p class="text-sm font-semibold">' + esc(judul) + '</p>' +
                    '<p class="mt-1 text-xs text-ink/50">' + esc(keterangan) + '</p>' +
                '</div>' +
                '<button type="button" class="' + kelas + ' rounded-lg border border-line px-3 py-1.5 ' +
                    'text-xs font-medium text-teal hover:border-teal/40" data-id="' + Number(id) + '">' + label + '</button>' +
            '</div>';
        }

        function kosong(teks) {
            return '<p class="text-sm text-ink/45">' + esc(teks) + '</p>';
        }

        function muatKatalog() {
            $.getJSON(ENDPOINT, { action: 'catalog', q: $('#search').val().trim() })
                .done(function (res) {
                    const labs = res.data.labs.map(function (lab) {
                        const info = lab.kode_lab + ' · ' + lab.lokasi + ' · kapasitas ' + lab.kapasitas;

                        return kartu(lab.nama_lab, info, 'btn-lab', lab.id, 'Pilih');
                    });

                    const alat = res.data.equipments.map(function (item) {
                        const info = item.kode_alat + ' · ' + item.kategori + ' · stok ' + item.stok_tersedia;

                        return kartu(item.nama_alat, info, 'btn-add', item.id, 'Tambah');
                    });

                    $('#lab-list').html(labs.join('') || kosong('Tidak ada ruangan yang tersedia.'));
                    $('#equipment-list').html(alat.join('') || kosong('Tidak ada alat yang tersedia.'));
                })
                .fail(gagal);
        }

        // Satu baris keranjang. "isian" adalah kotak jumlah (hanya untuk alat).
        function baris(nama, isian, kelas, id) {
            return '<div class="flex items-center justify-between gap-3 border-b border-line py-3">' +
                '<span class="min-w-0 flex-1">' + esc(nama) + '</span>' + isian +
                '<button type="button" class="' + kelas + ' text-xs font-medium text-rose" data-id="' + Number(id) + '">Hapus</button>' +
            '</div>';
        }

        function tampilkanKeranjang(res) {
            const cart = res.data;
            let html   = cart.lab ? baris(cart.lab.nama_lab, '', 'btn-lab-remove', cart.lab.id) : '';

            cart.items.forEach(function (item) {
                const isian = '<input type="number" min="1" max="' + Number(item.stok_tersedia) + '" ' +
                    'value="' + Number(item.jumlah) + '" data-id="' + Number(item.id) + '" ' +
                    'aria-label="Jumlah ' + esc(item.nama_alat) + '" ' +
                    'class="qty w-16 rounded-lg border border-line px-2 py-1 text-sm">';

                html += baris(item.nama_alat, isian, 'btn-remove', item.id);
            });

            $('#cart').html(html || kosong('Belum ada ruangan atau alat.'));
        }

        function muatKeranjang() {
            $.getJSON(ENDPOINT, { action: 'cart_get' }).done(tampilkanKeranjang).fail(gagal);
        }

        function ubahKeranjang(data) {
            data.csrf_token = TOKEN;

            $.post(ENDPOINT, data, null, 'json')
                .done(tampilkanKeranjang)
                .fail(function (xhr) {
                    gagal(xhr);
                    muatKeranjang();
                });
        }

        $('#lab-list').on('click', '.btn-lab', function () {
            ubahKeranjang({ action: 'cart_set_lab', lab_id: $(this).data('id') });
        });

        $('#equipment-list').on('click', '.btn-add', function () {
            ubahKeranjang({ action: 'cart_add', equipment_id: $(this).data('id') });
        });

        $('#cart').on('click', '.btn-lab-remove', function () {
            ubahKeranjang({ action: 'cart_set_lab', lab_id: 0 });
        });

        $('#cart').on('click', '.btn-remove', function () {
            ubahKeranjang({ action: 'cart_remove', equipment_id: $(this).data('id') });
        });

        $('#cart').on('change', '.qty', function () {
            ubahKeranjang({ action: 'cart_update', equipment_id: $(this).data('id'), jumlah: $(this).val() });
        });

        $('#checkout-form').on('submit', function (event) {
            event.preventDefault();

            const $btn = $('#btn-submit').prop('disabled', true).text('Mengirim...');

            $('#form-error').addClass('hidden').text('');

            $.post(ENDPOINT, $(this).serialize() + '&action=checkout', null, 'json')
                .done(function (res) {
                    document.getElementById('checkout-form').reset();
                    showToast(res.message, 'ok');
                    muatKeranjang();
                    muatKatalog();
                })
                .fail(function (xhr) {
                    $('#form-error').removeClass('hidden').text(pesanGagal(xhr));
                })
                .always(function () {
                    $btn.prop('disabled', false).text('Kirim pengajuan');
                });
        });

        // Pencarian langsung (tanpa reload).
        $('#search').on('input', function () {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(muatKatalog, 250);
        });

        muatKatalog();
        muatKeranjang();
    });
</script>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
