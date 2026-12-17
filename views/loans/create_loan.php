<?php
// Halaman pengajuan peminjaman ala POS 2 kolom (kiri: katalog lab & alat, kanan: keranjang & jadwal)

require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../classes/Auth.php';
require_once __DIR__ . '/../../classes/LoanTransaction.php';

$auth = new Auth();

if (!$auth->checkRole('peminjam')) {
    header('Location: ' . url('index.php'));
    exit;
}

$hariIni = date('Y-m-d');

$pageTitle  = 'Ajukan Peminjaman';
$pageLayout = 'app';
$activeMenu = 'loan_create';
require __DIR__ . '/../../includes/header.php';
?>
<div class="mx-auto max-w-6xl">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Ajukan Peminjaman</h1>
            <p class="mt-1 text-sm text-gray-600">Pilih ruangan lab dan/atau beberapa alat praktikum ke keranjang, lalu isi jadwalnya.</p>
        </div>

        <a href="<?= e(url('views/loans/my_loans.php')) ?>"
           class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
            Lihat Riwayat Saya
        </a>
    </div>

    <div class="mt-6 grid items-start gap-6 lg:grid-cols-3">
        <!-- Kolom kiri (2 bagian): katalog ruangan & alat -->
        <div class="space-y-6 lg:col-span-2">
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <input
                    type="text"
                    id="cari-katalog"
                    placeholder="Cari nama ruangan lab atau alat praktikum..."
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none"
                >
            </div>

            <div>
                <h2 class="text-base font-bold text-gray-900">Ruangan Lab Tersedia</h2>
                <div id="daftar-katalog-lab" class="mt-3 grid gap-3 sm:grid-cols-2"></div>
            </div>

            <div>
                <h2 class="text-base font-bold text-gray-900">Alat Praktikum Tersedia</h2>
                <div id="daftar-katalog-alat" class="mt-3 grid gap-3 sm:grid-cols-2"></div>
            </div>
        </div>

        <!-- Kolom kanan (1 bagian): keranjang & form jadwal -->
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-bold text-gray-900">Keranjang Peminjaman</h2>
            <div id="isi-keranjang" class="mt-3 text-sm"></div>

            <form id="form-checkout" class="mt-5 space-y-4 border-t border-gray-200 pt-4">
                <input type="hidden" name="csrf_token" value="<?= e($auth->csrfToken()) ?>">

                <div>
                    <label for="tgl_pinjam" class="block text-sm font-medium text-gray-700">Tanggal Pinjam</label>
                    <input type="date" id="tgl_pinjam" name="tgl_pinjam" min="<?= e($hariIni) ?>" value="<?= e($hariIni) ?>" required
                           class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="jam_mulai" class="block text-sm font-medium text-gray-700">Jam Mulai</label>
                        <input type="time" id="jam_mulai" name="jam_mulai" required
                               class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
                    </div>
                    <div>
                        <label for="jam_selesai" class="block text-sm font-medium text-gray-700">Jam Selesai</label>
                        <input type="time" id="jam_selesai" name="jam_selesai" required
                               class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
                    </div>
                </div>

                <div>
                    <label for="keperluan" class="block text-sm font-medium text-gray-700">Keperluan</label>
                    <textarea id="keperluan" name="keperluan" rows="2" maxlength="255" required
                              placeholder="Contoh: Praktikum Rangkaian Listrik"
                              class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none"></textarea>
                </div>

                <p id="error-checkout" style="display:none;" class="rounded-lg bg-red-50 p-3 text-sm text-red-700"></p>

                <button type="submit" id="btn-kirim-pengajuan"
                        class="w-full rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
                    Kirim Pengajuan
                </button>
            </form>
        </div>
    </div>
</div>

<script>
$(document).ready(function () {
    var urlAjax = '<?= e(url('ajax/ajax_cart_loan.php')) ?>';
    var csrfToken = $('#form-checkout input[name="csrf_token"]').val();
    var timerCari = null;

    function muatKatalog() {
        $.ajax({
            url: urlAjax,
            type: 'GET',
            dataType: 'json',
            data: {
                action: 'catalog',
                q: $('#cari-katalog').val()
            },
            success: function (response) {
                var labs = response.data.labs;
                var alat = response.data.equipments;

                $('#daftar-katalog-lab').html('');
                if (labs.length === 0) {
                    $('#daftar-katalog-lab').append('<p class="text-sm text-gray-500">Tidak ada ruangan tersedia.</p>');
                } else {
                    $.each(labs, function (index, lab) {
                        var kartuLab = '<div class="flex items-center justify-between gap-3 rounded-xl border border-gray-200 bg-white p-4 shadow-sm">' +
                            '<div>' +
                                '<p class="text-sm font-bold text-gray-900">' + esc(lab.nama_lab) + '</p>' +
                                '<p class="mt-1 text-xs text-gray-500">' + esc(lab.kode_lab) + ' | Kapasitas ' + Number(lab.kapasitas) + '</p>' +
                            '</div>' +
                            '<button type="button" data-id="' + Number(lab.id) + '" class="btn-pilih-lab rounded-lg border border-blue-600 px-3 py-1.5 text-xs font-semibold text-blue-600 hover:bg-blue-50">Pilih</button>' +
                        '</div>';
                        $('#daftar-katalog-lab').append(kartuLab);
                    });
                }

                $('#daftar-katalog-alat').html('');
                if (alat.length === 0) {
                    $('#daftar-katalog-alat').append('<p class="text-sm text-gray-500">Tidak ada alat tersedia.</p>');
                } else {
                    $.each(alat, function (index, item) {
                        var kartuAlat = '<div class="flex items-center justify-between gap-3 rounded-xl border border-gray-200 bg-white p-4 shadow-sm">' +
                            '<div>' +
                                '<p class="text-sm font-bold text-gray-900">' + esc(item.nama_alat) + '</p>' +
                                '<p class="mt-1 text-xs text-gray-500">' + esc(item.kode_alat) + ' | Stok: ' + Number(item.stok_tersedia) + '</p>' +
                            '</div>' +
                            '<button type="button" data-id="' + Number(item.id) + '" class="btn-tambah-keranjang rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-700">+ Tambah</button>' +
                        '</div>';
                        $('#daftar-katalog-alat').append(kartuAlat);
                    });
                }
            },
            error: function (xhr) {
                showToast(ambilPesanGagal(xhr), 'error');
            }
        });
    }

    function tampilkanKeranjang(data) {
        $('#isi-keranjang').html('');
        var adaIsi = false;

        if (data.lab) {
            adaIsi = true;
            $('#isi-keranjang').append(
                '<div class="flex items-center justify-between gap-2 border-b border-gray-100 py-2.5">' +
                    '<div><span class="rounded bg-blue-100 px-1.5 py-0.5 text-xs font-semibold text-blue-800">Lab</span> ' +
                    '<span class="font-medium">' + esc(data.lab.nama_lab) + '</span></div>' +
                    '<button type="button" class="btn-lepas-lab text-xs font-semibold text-red-600 hover:underline">Hapus</button>' +
                '</div>'
            );
        }

        if (data.items && data.items.length > 0) {
            adaIsi = true;
            $.each(data.items, function (index, item) {
                $('#isi-keranjang').append(
                    '<div class="flex items-center justify-between gap-2 border-b border-gray-100 py-2.5">' +
                        '<div class="flex-1">' +
                            '<p class="font-medium text-gray-900">' + esc(item.nama_alat) + '</p>' +
                            '<p class="text-xs text-gray-500">Maks ' + Number(item.stok_tersedia) + '</p>' +
                        '</div>' +
                        '<input type="number" min="1" max="' + Number(item.stok_tersedia) + '" value="' + Number(item.jumlah) + '" ' +
                               'data-id="' + Number(item.id) + '" class="input-jumlah-keranjang w-16 rounded border border-gray-300 px-2 py-1 text-sm">' +
                        '<button type="button" data-id="' + Number(item.id) + '" class="btn-hapus-keranjang text-xs font-semibold text-red-600 hover:underline">Hapus</button>' +
                    '</div>'
                );
            });
        }

        if (!adaIsi) {
            $('#isi-keranjang').html('<p class="py-4 text-center text-gray-500">Keranjang masih kosong.</p>');
        }
    }

    function muatKeranjang() {
        $.ajax({
            url: urlAjax,
            type: 'GET',
            dataType: 'json',
            data: { action: 'cart_get' },
            success: function (response) {
                tampilkanKeranjang(response.data);
            }
        });
    }

    function kirimAksiKeranjang(payload) {
        payload.csrf_token = csrfToken;
        $.ajax({
            url: urlAjax,
            type: 'POST',
            dataType: 'json',
            data: payload,
            success: function (response) {
                tampilkanKeranjang(response.data);
            },
            error: function (xhr) {
                showToast(ambilPesanGagal(xhr), 'error');
                muatKeranjang();
            }
        });
    }

    $('#cari-katalog').on('keyup', function () {
        clearTimeout(timerCari);
        timerCari = setTimeout(function () {
            muatKatalog();
        }, 250);
    });

    $('#daftar-katalog-lab').on('click', '.btn-pilih-lab', function () {
        kirimAksiKeranjang({ action: 'cart_set_lab', lab_id: $(this).data('id') });
    });

    $('#isi-keranjang').on('click', '.btn-lepas-lab', function () {
        kirimAksiKeranjang({ action: 'cart_set_lab', lab_id: 0 });
    });

    $('#daftar-katalog-alat').on('click', '.btn-tambah-keranjang', function () {
        kirimAksiKeranjang({ action: 'cart_add', equipment_id: $(this).data('id') });
    });

    $('#isi-keranjang').on('change', '.input-jumlah-keranjang', function () {
        kirimAksiKeranjang({
            action: 'cart_update',
            equipment_id: $(this).data('id'),
            jumlah: $(this).val()
        });
    });

    $('#isi-keranjang').on('click', '.btn-hapus-keranjang', function () {
        kirimAksiKeranjang({ action: 'cart_remove', equipment_id: $(this).data('id') });
    });

    $('#form-checkout').submit(function (e) {
        e.preventDefault();
        $('#error-checkout').hide();
        $('#btn-kirim-pengajuan').prop('disabled', true).text('Mengirim...');

        $.ajax({
            url: urlAjax,
            type: 'POST',
            dataType: 'json',
            data: $(this).serialize() + '&action=checkout',
            success: function (response) {
                $('#form-checkout')[0].reset();
                showToast(response.message, 'ok');
                muatKatalog();
                muatKeranjang();
            },
            error: function (xhr) {
                $('#error-checkout').text(ambilPesanGagal(xhr)).show();
            },
            complete: function () {
                $('#btn-kirim-pengajuan').prop('disabled', false).text('Kirim Pengajuan');
            }
        });
    });

    muatKatalog();
    muatKeranjang();
});
</script>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
