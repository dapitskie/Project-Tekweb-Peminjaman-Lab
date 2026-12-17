<?php
// Halaman manajemen ruangan laboratorium (khusus laboran)

require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../classes/Auth.php';

$auth = new Auth();

if (!$auth->checkRole('laboran')) {
    header('Location: ' . url('index.php'));
    exit;
}

$pageTitle  = 'Ruangan Lab';
$pageLayout = 'app';
$activeMenu = 'labs';
require __DIR__ . '/../../includes/header.php';
?>
<div class="mx-auto max-w-6xl">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Ruangan Laboratorium</h1>
            <p class="mt-1 text-sm text-gray-600">Kelola daftar ruangan lab, kapasitas, serta status tersedia atau maintenance.</p>
        </div>

        <button
            type="button"
            id="btn-tambah-lab"
            class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700"
        >
            + Tambah Ruangan
        </button>
    </div>

    <div class="mt-6 rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center gap-3 border-b border-gray-200 p-4">
            <input
                type="text"
                id="cari-lab"
                placeholder="Cari kode, nama ruangan, atau lokasi..."
                class="w-full flex-1 rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none sm:w-auto"
            >
            <select
                id="filter-status-lab"
                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none sm:w-44"
            >
                <option value="">Semua status</option>
                <option value="tersedia">Tersedia</option>
                <option value="maintenance">Maintenance</option>
            </select>
            <span id="jumlah-lab" class="ml-auto text-xs text-gray-500"></span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-sm">
                <thead>
                    <tr class="border-b border-gray-200 bg-gray-50 text-xs font-semibold text-gray-600">
                        <th class="px-4 py-3">Kode</th>
                        <th class="px-4 py-3">Nama Ruangan</th>
                        <th class="px-4 py-3">Lokasi</th>
                        <th class="px-4 py-3">Kapasitas</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody id="tbody-lab">
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-gray-500">Memuat data ruangan...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal tambah / edit ruangan -->
<div id="modal-lab" style="display:none;" class="fixed inset-0 z-50 overflow-y-auto bg-black/50 p-4">
    <div class="mx-auto mt-10 w-full max-w-lg rounded-xl bg-white p-6 shadow-lg">
        <h2 id="judul-modal-lab" class="text-lg font-bold text-gray-900">Tambah Ruangan</h2>

        <form id="form-lab" class="mt-4 space-y-4">
            <input type="hidden" name="csrf_token" value="<?= e($auth->csrfToken()) ?>">
            <input type="hidden" name="id" id="lab-id" value="">

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="kode_lab" class="block text-sm font-medium text-gray-700">Kode Lab</label>
                    <input type="text" id="kode_lab" name="kode_lab" maxlength="20" required placeholder="Contoh: LAB-04"
                           class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
                </div>
                <div>
                    <label for="kapasitas" class="block text-sm font-medium text-gray-700">Kapasitas (orang)</label>
                    <input type="number" id="kapasitas" name="kapasitas" min="0" value="0" required
                           class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
                </div>
            </div>

            <div>
                <label for="nama_lab" class="block text-sm font-medium text-gray-700">Nama Ruangan</label>
                <input type="text" id="nama_lab" name="nama_lab" maxlength="100" required
                       class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
            </div>

            <div>
                <label for="lokasi" class="block text-sm font-medium text-gray-700">Lokasi</label>
                <input type="text" id="lokasi" name="lokasi" maxlength="150" placeholder="Contoh: Gedung P Lt. 3"
                       class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
            </div>

            <div>
                <label for="status_lab" class="block text-sm font-medium text-gray-700">Status</label>
                <select id="status_lab" name="status"
                        class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
                    <option value="tersedia">Tersedia</option>
                    <option value="maintenance">Maintenance</option>
                </select>
            </div>

            <p id="error-lab" style="display:none;" class="rounded-lg bg-red-50 p-3 text-sm text-red-700"></p>

            <div class="flex justify-end gap-2 border-t border-gray-200 pt-4">
                <button type="button" id="btn-batal-lab"
                        class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                    Batal
                </button>
                <button type="submit" id="btn-simpan-lab"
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
    var csrfToken = $('#form-lab input[name="csrf_token"]').val();
    var timerCari = null;

    function muatLab() {
        $.ajax({
            url: urlAjax,
            type: 'GET',
            dataType: 'json',
            data: {
                action: 'lab_list',
                q: $('#cari-lab').val(),
                status: $('#filter-status-lab').val()
            },
            success: function (response) {
                var daftar = response.data.labs;
                $('#jumlah-lab').text('Total: ' + response.data.total + ' ruangan');
                $('#tbody-lab').html('');

                if (daftar.length === 0) {
                    $('#tbody-lab').append('<tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">Tidak ada ruangan yang cocok.</td></tr>');
                    return;
                }

                $.each(daftar, function (index, lab) {
                    var badgeStatus = lab.status === 'tersedia'
                        ? '<span class="rounded bg-green-100 px-2 py-0.5 text-xs font-semibold text-green-700">Tersedia</span>'
                        : '<span class="rounded bg-yellow-100 px-2 py-0.5 text-xs font-semibold text-yellow-800">Maintenance</span>';

                    var baris = '<tr class="border-b border-gray-100">' +
                        '<td class="px-4 py-3 font-medium text-gray-900">' + esc(lab.kode_lab) + '</td>' +
                        '<td class="px-4 py-3">' + esc(lab.nama_lab) + '</td>' +
                        '<td class="px-4 py-3 text-gray-600">' + esc(lab.lokasi || '-') + '</td>' +
                        '<td class="px-4 py-3">' + Number(lab.kapasitas) + ' orang</td>' +
                        '<td class="px-4 py-3">' + badgeStatus + '</td>' +
                        '<td class="px-4 py-3 text-right">' +
                            '<button type="button" data-id="' + Number(lab.id) + '" class="btn-edit-lab mr-1 rounded border border-gray-300 px-3 py-1 text-xs font-medium text-gray-700 hover:bg-gray-50">Edit</button>' +
                            '<button type="button" data-id="' + Number(lab.id) + '" class="btn-hapus-lab rounded border border-red-200 px-3 py-1 text-xs font-medium text-red-600 hover:bg-red-50">Hapus</button>' +
                        '</td>' +
                    '</tr>';

                    $('#tbody-lab').append(baris);
                });
            },
            error: function (xhr) {
                $('#tbody-lab').html('<tr><td colspan="6" class="px-4 py-8 text-center text-red-600">' + esc(ambilPesanGagal(xhr)) + '</td></tr>');
            }
        });
    }

    $('#cari-lab').on('keyup', function () {
        clearTimeout(timerCari);
        timerCari = setTimeout(function () {
            muatLab();
        }, 250);
    });

    $('#filter-status-lab').change(function () {
        muatLab();
    });

    $('#btn-tambah-lab').click(function () {
        $('#judul-modal-lab').text('Tambah Ruangan Lab');
        $('#form-lab')[0].reset();
        $('#lab-id').val('');
        $('#kapasitas').val('0');
        $('#error-lab').hide();
        $('#modal-lab').show();
    });

    $('#tbody-lab').on('click', '.btn-edit-lab', function () {
        var id = $(this).data('id');

        $.ajax({
            url: urlAjax,
            type: 'GET',
            dataType: 'json',
            data: { action: 'lab_get', id: id },
            success: function (response) {
                var lab = response.data.lab;
                $('#judul-modal-lab').text('Edit Ruangan Lab');
                $('#lab-id').val(lab.id);
                $('#kode_lab').val(lab.kode_lab);
                $('#nama_lab').val(lab.nama_lab);
                $('#lokasi').val(lab.lokasi);
                $('#kapasitas').val(lab.kapasitas);
                $('#status_lab').val(lab.status);
                $('#error-lab').hide();
                $('#modal-lab').show();
            },
            error: function (xhr) {
                showToast(ambilPesanGagal(xhr), 'error');
            }
        });
    });

    $('#tbody-lab').on('click', '.btn-hapus-lab', function () {
        var id = $(this).data('id');
        if (!confirm('Yakin ingin menghapus ruangan ini?')) {
            return;
        }

        $.ajax({
            url: urlAjax,
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'lab_delete',
                id: id,
                csrf_token: csrfToken
            },
            success: function (response) {
                showToast(response.message, 'ok');
                muatLab();
            },
            error: function (xhr) {
                showToast(ambilPesanGagal(xhr), 'error');
            }
        });
    });

    $('#btn-batal-lab').click(function () {
        $('#modal-lab').hide();
    });

    $('#form-lab').submit(function (e) {
        e.preventDefault();
        var aksi = $('#lab-id').val() === '' ? 'lab_create' : 'lab_update';
        $('#btn-simpan-lab').prop('disabled', true).text('Menyimpan...');

        $.ajax({
            url: urlAjax,
            type: 'POST',
            dataType: 'json',
            data: $(this).serialize() + '&action=' + aksi,
            success: function (response) {
                $('#modal-lab').hide();
                showToast(response.message, 'ok');
                muatLab();
            },
            error: function (xhr) {
                $('#error-lab').text(ambilPesanGagal(xhr)).show();
            },
            complete: function () {
                $('#btn-simpan-lab').prop('disabled', false).text('Simpan');
            }
        });
    });

    muatLab();
});
</script>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
