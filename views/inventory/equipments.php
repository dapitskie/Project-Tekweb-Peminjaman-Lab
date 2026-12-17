<?php
// Halaman manajemen inventaris alat praktikum (khusus laboran)

require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../classes/Auth.php';

$auth = new Auth();

if (!$auth->checkRole('laboran')) {
    header('Location: ' . url('index.php'));
    exit;
}

$pageTitle  = 'Inventaris Alat';
$pageLayout = 'app';
$activeMenu = 'equipments';
require __DIR__ . '/../../includes/header.php';
?>
<div class="mx-auto max-w-6xl">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Inventaris Alat Praktikum</h1>
            <p class="mt-1 text-sm text-gray-600">Kelola data alat praktikum, kategori, stok total, dan kondisi umum alat.</p>
        </div>

        <button
            type="button"
            id="btn-tambah-alat"
            class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700"
        >
            + Tambah Alat
        </button>
    </div>

    <div class="mt-6 rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center gap-3 border-b border-gray-200 p-4">
            <input
                type="text"
                id="cari-alat"
                placeholder="Cari kode alat, nama alat, atau kategori..."
                class="w-full flex-1 rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none sm:w-auto"
            >
            <select
                id="filter-kategori"
                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none sm:w-48"
            >
                <option value="">Semua kategori</option>
            </select>
            <span id="jumlah-alat" class="ml-auto text-xs text-gray-500"></span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-sm">
                <thead>
                    <tr class="border-b border-gray-200 bg-gray-50 text-xs font-semibold text-gray-600">
                        <th class="px-4 py-3">Kode</th>
                        <th class="px-4 py-3">Nama Alat</th>
                        <th class="px-4 py-3">Kategori</th>
                        <th class="px-4 py-3">Stok Tersedia / Total</th>
                        <th class="px-4 py-3">Kondisi</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody id="tbody-alat">
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-gray-500">Memuat data alat...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal tambah / edit alat -->
<div id="modal-alat" style="display:none;" class="fixed inset-0 z-50 overflow-y-auto bg-black/50 p-4">
    <div class="mx-auto mt-10 w-full max-w-lg rounded-xl bg-white p-6 shadow-lg">
        <h2 id="judul-modal-alat" class="text-lg font-bold text-gray-900">Tambah Alat Praktikum</h2>

        <form id="form-alat" class="mt-4 space-y-4">
            <input type="hidden" name="csrf_token" value="<?= e($auth->csrfToken()) ?>">
            <input type="hidden" name="id" id="alat-id" value="">

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="kode_alat" class="block text-sm font-medium text-gray-700">Kode Alat</label>
                    <input type="text" id="kode_alat" name="kode_alat" maxlength="30" required placeholder="Contoh: ALT-006"
                           class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
                </div>
                <div>
                    <label for="kategori" class="block text-sm font-medium text-gray-700">Kategori</label>
                    <input type="text" id="kategori" name="kategori" maxlength="60" required placeholder="Contoh: Elektronika"
                           class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
                </div>
            </div>

            <div>
                <label for="nama_alat" class="block text-sm font-medium text-gray-700">Nama Alat</label>
                <input type="text" id="nama_alat" name="nama_alat" maxlength="100" required
                       class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="stok_total" class="block text-sm font-medium text-gray-700">Stok Total</label>
                    <input type="number" id="stok_total" name="stok_total" min="0" value="1" required
                           class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
                </div>
                <div>
                    <label for="kondisi" class="block text-sm font-medium text-gray-700">Kondisi Umum</label>
                    <input type="text" id="kondisi" name="kondisi" maxlength="50" value="baik"
                           class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
                </div>
            </div>

            <p id="error-alat" style="display:none;" class="rounded-lg bg-red-50 p-3 text-sm text-red-700"></p>

            <div class="flex justify-end gap-2 border-t border-gray-200 pt-4">
                <button type="button" id="btn-batal-alat"
                        class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                    Batal
                </button>
                <button type="submit" id="btn-simpan-alat"
                        class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                    Simpan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
$(document).ready(function () {
    var urlAjax = '<?= e(url('ajax/ajax_inventory.php')) ?>';
    var csrfToken = $('#form-alat input[name="csrf_token"]').val();
    var timerCari = null;

    function muatKategori() {
        var pilihanLama = $('#filter-kategori').val();

        $.ajax({
            url: urlAjax,
            type: 'GET',
            dataType: 'json',
            data: { action: 'equipment_categories' },
            success: function (response) {
                $('#filter-kategori').html('<option value="">Semua kategori</option>');
                $.each(response.data.kategori, function (index, kat) {
                    $('#filter-kategori').append('<option value="' + esc(kat) + '">' + esc(kat) + '</option>');
                });
                $('#filter-kategori').val(pilihanLama);
            }
        });
    }

    function muatAlat() {
        $.ajax({
            url: urlAjax,
            type: 'GET',
            dataType: 'json',
            data: {
                action: 'equipment_list',
                q: $('#cari-alat').val(),
                kategori: $('#filter-kategori').val()
            },
            success: function (response) {
                var daftar = response.data.equipments;
                $('#jumlah-alat').text('Total: ' + response.data.total + ' alat');
                $('#tbody-alat').html('');

                if (daftar.length === 0) {
                    $('#tbody-alat').append('<tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">Tidak ada alat praktikum yang cocok.</td></tr>');
                    return;
                }

                $.each(daftar, function (index, item) {
                    var tersedia = Number(item.stok_tersedia);
                    var total = Number(item.stok_total);
                    var warnaStok = tersedia > 0 ? 'text-green-700 font-semibold' : 'text-red-600 font-semibold';

                    var baris = '<tr class="border-b border-gray-100">' +
                        '<td class="px-4 py-3 font-medium text-gray-900">' + esc(item.kode_alat) + '</td>' +
                        '<td class="px-4 py-3">' + esc(item.nama_alat) + '</td>' +
                        '<td class="px-4 py-3 text-gray-600">' + esc(item.kategori) + '</td>' +
                        '<td class="px-4 py-3"><span class="' + warnaStok + '">' + tersedia + '</span> / ' + total + '</td>' +
                        '<td class="px-4 py-3">' + esc(item.kondisi) + '</td>' +
                        '<td class="px-4 py-3 text-right">' +
                            '<button type="button" data-id="' + Number(item.id) + '" class="btn-edit-alat mr-1 rounded border border-gray-300 px-3 py-1 text-xs font-medium text-gray-700 hover:bg-gray-50">Edit</button>' +
                            '<button type="button" data-id="' + Number(item.id) + '" class="btn-hapus-alat rounded border border-red-200 px-3 py-1 text-xs font-medium text-red-600 hover:bg-red-50">Hapus</button>' +
                        '</td>' +
                    '</tr>';

                    $('#tbody-alat').append(baris);
                });
            },
            error: function (xhr) {
                $('#tbody-alat').html('<tr><td colspan="6" class="px-4 py-8 text-center text-red-600">' + esc(ambilPesanGagal(xhr)) + '</td></tr>');
            }
        });
    }

    $('#cari-alat').on('keyup', function () {
        clearTimeout(timerCari);
        timerCari = setTimeout(function () {
            muatAlat();
        }, 250);
    });

    $('#filter-kategori').change(function () {
        muatAlat();
    });

    $('#btn-tambah-alat').click(function () {
        $('#judul-modal-alat').text('Tambah Alat Praktikum');
        $('#form-alat')[0].reset();
        $('#alat-id').val('');
        $('#stok_total').val('1');
        $('#kondisi').val('baik');
        $('#error-alat').hide();
        $('#modal-alat').show();
    });

    $('#tbody-alat').on('click', '.btn-edit-alat', function () {
        var id = $(this).data('id');

        $.ajax({
            url: urlAjax,
            type: 'GET',
            dataType: 'json',
            data: { action: 'equipment_get', id: id },
            success: function (response) {
                var a = response.data.equipment;
                $('#judul-modal-alat').text('Edit Alat Praktikum');
                $('#alat-id').val(a.id);
                $('#kode_alat').val(a.kode_alat);
                $('#nama_alat').val(a.nama_alat);
                $('#kategori').val(a.kategori);
                $('#stok_total').val(a.stok_total);
                $('#kondisi').val(a.kondisi);
                $('#error-alat').hide();
                $('#modal-alat').show();
            },
            error: function (xhr) {
                showToast(ambilPesanGagal(xhr), 'error');
            }
        });
    });

    $('#tbody-alat').on('click', '.btn-hapus-alat', function () {
        var id = $(this).data('id');
        if (!confirm('Yakin ingin menghapus alat praktikum ini?')) {
            return;
        }

        $.ajax({
            url: urlAjax,
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'equipment_delete',
                id: id,
                csrf_token: csrfToken
            },
            success: function (response) {
                showToast(response.message, 'ok');
                muatKategori();
                muatAlat();
            },
            error: function (xhr) {
                showToast(ambilPesanGagal(xhr), 'error');
            }
        });
    });

    $('#btn-batal-alat').click(function () {
        $('#modal-alat').hide();
    });

    $('#form-alat').submit(function (e) {
        e.preventDefault();
        var aksi = $('#alat-id').val() === '' ? 'equipment_create' : 'equipment_update';
        $('#btn-simpan-alat').prop('disabled', true).text('Menyimpan...');

        $.ajax({
            url: urlAjax,
            type: 'POST',
            dataType: 'json',
            data: $(this).serialize() + '&action=' + aksi,
            success: function (response) {
                $('#modal-alat').hide();
                showToast(response.message, 'ok');
                muatKategori();
                muatAlat();
            },
            error: function (xhr) {
                $('#error-alat').text(ambilPesanGagal(xhr)).show();
            },
            complete: function () {
                $('#btn-simpan-alat').prop('disabled', false).text('Simpan');
            }
        });
    });

    muatKategori();
    muatAlat();
});
</script>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
