<?php
/**
 * views/inventory/labs.php
 *
 * Halaman kelola ruangan laboratorium (khusus laboran):
 * - tabel daftar ruangan dengan pencarian langsung + filter status
 * - tombol tambah ruangan -> membuka modal form kosong
 * - tombol edit          -> membuka modal berisi data ruangan
 * - tombol hapus         -> konfirmasi lalu hapus
 *
 * Semua proses ambil data dan simpan dilakukan lewat AJAX
 * ke ajax/ajax_inventory.php, jadi halaman tidak perlu di-reload.
 */

require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../classes/Auth.php';

$auth = new Auth();

// Hanya laboran yang boleh membuka halaman ini.
if (!$auth->checkRole('laboran')) {
    header('Location: ' . url('index.php'));
    exit;
}

$pageTitle  = 'Ruangan lab';
$pageLayout = 'app';
$activeMenu = 'labs';
require __DIR__ . '/../../includes/header.php';
?>
<div class="mx-auto w-full max-w-6xl px-6 py-10 sm:px-10">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight">Ruangan laboratorium</h1>
            <p class="mt-2 max-w-lg text-sm leading-relaxed text-ink/60">
                Kelola master data ruangan: kode, nama, lokasi, kapasitas,
                dan status (<span class="font-medium">tersedia</span> /
                <span class="font-medium">maintenance</span>).
                Ruangan berstatus tersedia siap dipinjam.
            </p>
        </div>

        <button
            type="button"
            id="btn-add"
            class="rounded-lg bg-teal px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-deep"
        >+ Tambah ruangan</button>
    </header>

    <!-- Kotak tabel -->
    <section class="mt-8 overflow-hidden rounded-xl border border-line bg-white">
        <div class="flex flex-wrap items-center gap-3 border-b border-line px-4 py-3 sm:px-5">
            <div class="min-w-[220px] flex-1">
                <label for="search" class="sr-only">Cari ruangan</label>
                <input
                    id="search"
                    type="search"
                    autocomplete="off"
                    placeholder="Cari kode, nama, atau lokasi"
                    class="w-full rounded-lg border border-line bg-white px-3 py-2 text-sm
                           placeholder:text-ink/35 focus:border-teal focus:outline-none"
                >
            </div>

            <div class="min-w-[170px]">
                <label for="filter-status" class="sr-only">Filter status</label>
                <select
                    id="filter-status"
                    class="w-full rounded-lg border border-line bg-white px-3 py-2 text-sm
                           focus:border-teal focus:outline-none"
                >
                    <option value="">Semua status</option>
                    <option value="tersedia">Tersedia</option>
                    <option value="maintenance">Maintenance</option>
                </select>
            </div>

            <p id="lab-count" class="ml-auto font-mono text-xs text-ink/45"></p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] border-collapse text-left text-sm">
                <thead>
                    <tr class="border-b border-line text-xs font-semibold text-ink/45">
                        <th scope="col" class="px-5 py-3">Kode</th>
                        <th scope="col" class="px-5 py-3">Nama ruangan</th>
                        <th scope="col" class="px-5 py-3">Lokasi</th>
                        <th scope="col" class="px-5 py-3">Kapasitas</th>
                        <th scope="col" class="px-5 py-3">Status</th>
                        <th scope="col" class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody id="lab-rows">
                    <tr>
                        <td colspan="6" class="px-5 py-10 text-center text-sm text-ink/45">
                            Memuat data ruangan...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</div>

<!-- ==================================================================
     Modal form tambah / edit ruangan lab
     ================================================================== -->
<div
    id="lab-modal"
    class="fixed inset-0 z-50 hidden items-center justify-center p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="modal-title"
>
    <div id="modal-backdrop" class="absolute inset-0 bg-ink/45"></div>

    <div class="relative w-full max-w-lg rounded-xl border border-line bg-white shadow-xl">
        <div class="border-b border-line px-6 py-4">
            <h2 id="modal-title" class="text-lg font-bold">Tambah ruangan</h2>
            <p id="modal-desc" class="mt-1 text-sm text-ink/55">
                Buat ruangan laboratorium baru.
            </p>
        </div>

        <form id="lab-form" class="space-y-4 px-6 py-5">
            <input type="hidden" name="csrf_token" value="<?= e($auth->csrfToken()) ?>">
            <input type="hidden" name="id" id="lab-id" value="">

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="kode_lab" class="block text-sm font-medium">Kode lab</label>
                    <input
                        id="kode_lab"
                        name="kode_lab"
                        type="text"
                        required
                        maxlength="20"
                        placeholder="LAB-04"
                        class="mt-2 w-full rounded-lg border border-line bg-white px-3.5 py-2.5 font-mono
                               text-sm focus:border-teal focus:outline-none"
                    >
                </div>

                <div>
                    <label for="kapasitas" class="block text-sm font-medium">Kapasitas</label>
                    <input
                        id="kapasitas"
                        name="kapasitas"
                        type="number"
                        required
                        min="0"
                        step="1"
                        value="0"
                        class="mt-2 w-full rounded-lg border border-line bg-white px-3.5 py-2.5 text-sm
                               focus:border-teal focus:outline-none"
                    >
                </div>
            </div>

            <div>
                <label for="nama_lab" class="block text-sm font-medium">Nama ruangan</label>
                <input
                    id="nama_lab"
                    name="nama_lab"
                    type="text"
                    required
                    maxlength="100"
                    class="mt-2 w-full rounded-lg border border-line bg-white px-3.5 py-2.5 text-sm
                           focus:border-teal focus:outline-none"
                >
            </div>

            <div>
                <label for="lokasi" class="block text-sm font-medium">Lokasi</label>
                <input
                    id="lokasi"
                    name="lokasi"
                    type="text"
                    maxlength="150"
                    placeholder="Gedung A Lt. 1"
                    class="mt-2 w-full rounded-lg border border-line bg-white px-3.5 py-2.5 text-sm
                           focus:border-teal focus:outline-none"
                >
            </div>

            <div>
                <label for="status" class="block text-sm font-medium">Status</label>
                <select
                    id="status"
                    name="status"
                    class="mt-2 w-full rounded-lg border border-line bg-white px-3.5 py-2.5 text-sm
                           focus:border-teal focus:outline-none"
                >
                    <option value="tersedia">Tersedia</option>
                    <option value="maintenance">Maintenance</option>
                </select>
            </div>

            <p id="form-error" class="hidden rounded-lg border-l-2 border-rose bg-rose/5 px-4 py-2.5 text-sm text-rose"></p>

            <div class="flex items-center justify-end gap-2 border-t border-line pt-4">
                <button
                    type="button"
                    id="btn-cancel"
                    class="rounded-lg border border-line px-4 py-2.5 text-sm font-medium text-ink/70
                           hover:border-ink/30 hover:text-ink"
                >Batal</button>

                <button
                    type="submit"
                    id="btn-submit"
                    class="rounded-lg bg-teal px-4 py-2.5 text-sm font-semibold text-white
                           hover:bg-teal-deep disabled:opacity-60"
                >Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
    jQuery(function ($) {
        const ENDPOINT = '<?= e(url('ajax/ajax_inventory.php')) ?>';

        let searchTimer = null;

        // ------------------------------------------------------------------
        // Fungsi bantu tampilan
        // ------------------------------------------------------------------

        // Mengamankan teks sebelum dimasukkan ke HTML.
        function esc(text) {
            return String(text === null || text === undefined ? '' : text)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function labelStatus(status) {
            if (status === 'tersedia') {
                return '<span class="text-xs font-medium text-teal-deep">&#9679; Tersedia</span>';
            }

            return '<span class="text-xs font-medium text-amber">&#9679; Maintenance</span>';
        }

        // ------------------------------------------------------------------
        // Menampilkan daftar ruangan ke tabel
        // ------------------------------------------------------------------
        function tampilkanLab(labs, total) {
            const $rows = $('#lab-rows');

            $('#lab-count').text(total + ' ruangan');

            if (labs.length === 0) {
                $rows.html(
                    '<tr><td colspan="6" class="px-5 py-12 text-center text-sm text-ink/50">' +
                    'Tidak ada ruangan yang cocok.' +
                    '</td></tr>'
                );
                return;
            }

            let html = '';

            labs.forEach(function (lab) {
                html +=
                    '<tr class="border-b border-line last:border-0 hover:bg-paper/70">' +
                        '<td class="px-5 py-4 font-mono text-xs text-ink/70">' + esc(lab.kode_lab) + '</td>' +
                        '<td class="px-5 py-4 font-medium">' + esc(lab.nama_lab) + '</td>' +
                        '<td class="px-5 py-4 text-ink/70">' + esc(lab.lokasi) + '</td>' +
                        '<td class="px-5 py-4 text-ink/70">' + Number(lab.kapasitas) + '</td>' +
                        '<td class="px-5 py-4">' + labelStatus(lab.status) + '</td>' +
                        '<td class="px-5 py-4 text-right">' +
                            '<span class="inline-flex gap-2">' +
                                '<button type="button" class="btn-edit rounded-lg border border-line px-3 py-1.5 ' +
                                'text-xs font-medium text-ink/70 hover:border-teal/40 hover:text-teal" ' +
                                'data-id="' + Number(lab.id) + '">Edit</button>' +
                                '<button type="button" class="btn-delete rounded-lg border border-line px-3 py-1.5 ' +
                                'text-xs font-medium text-rose hover:border-rose/40 hover:bg-rose/5" ' +
                                'data-id="' + Number(lab.id) + '" data-nama="' + esc(lab.nama_lab) + '">Hapus</button>' +
                            '</span>' +
                        '</td>' +
                    '</tr>';
            });

            $rows.html(html);
        }

        // ------------------------------------------------------------------
        // Mengambil data ruangan dari server
        // ------------------------------------------------------------------
        function muatLab() {
            const keyword = $('#search').val().trim();
            const status  = $('#filter-status').val();

            $.getJSON(ENDPOINT, { action: 'lab_list', q: keyword, status: status })
                .done(function (res) {
                    if (!res.success) {
                        showToast(res.message, 'error');
                        return;
                    }

                    tampilkanLab(res.data.labs, res.data.total);
                })
                .fail(function () {
                    showToast('Gagal memuat data ruangan.', 'error');
                });
        }

        // ------------------------------------------------------------------
        // Buka / tutup modal
        // ------------------------------------------------------------------
        function bukaModal(judul, deskripsi) {
            $('#modal-title').text(judul);
            $('#modal-desc').text(deskripsi);
            $('#form-error').addClass('hidden').text('');
            $('#lab-modal').removeClass('hidden').addClass('flex');
        }

        function tutupModal() {
            $('#lab-modal').addClass('hidden').removeClass('flex');
        }

        function kosongkanForm() {
            document.getElementById('lab-form').reset();
            $('#lab-id').val('');
            $('#kapasitas').val(0);
            $('#form-error').addClass('hidden').text('');
        }

        // ------------------------------------------------------------------
        // Tombol tambah ruangan
        // ------------------------------------------------------------------
        $('#btn-add').on('click', function () {
            kosongkanForm();

            bukaModal('Tambah ruangan', 'Buat ruangan laboratorium baru.');
            $('#kode_lab').trigger('focus');
        });

        // ------------------------------------------------------------------
        // Tombol edit ruangan
        // ------------------------------------------------------------------
        $('#lab-rows').on('click', '.btn-edit', function () {
            const id = $(this).data('id');

            $.getJSON(ENDPOINT, { action: 'lab_get', id: id })
                .done(function (res) {
                    if (!res.success) {
                        showToast(res.message, 'error');
                        return;
                    }

                    const lab = res.data.lab;

                    kosongkanForm();

                    $('#lab-id').val(lab.id);
                    $('#kode_lab').val(lab.kode_lab);
                    $('#nama_lab').val(lab.nama_lab);
                    $('#lokasi').val(lab.lokasi);
                    $('#kapasitas').val(lab.kapasitas);
                    $('#status').val(lab.status);

                    bukaModal('Edit ruangan', 'Perbarui data ruangan laboratorium.');
                })
                .fail(function () {
                    showToast('Gagal memuat detail ruangan.', 'error');
                });
        });

        // ------------------------------------------------------------------
        // Tombol hapus ruangan
        // ------------------------------------------------------------------
        $('#lab-rows').on('click', '.btn-delete', function () {
            const id   = $(this).data('id');
            const nama = $(this).data('nama') || 'ruangan ini';

            if (!window.confirm('Hapus ruangan "' + nama + '"? Tindakan ini tidak bisa dibatalkan.')) {
                return;
            }

            const formData = new FormData();
            formData.append('action', 'lab_delete');
            formData.append('id', id);

            // Token CSRF diambil dari hidden input di modal form.
            formData.append('csrf_token', $('#lab-form input[name="csrf_token"]').val());

            $.ajax({
                url: ENDPOINT,
                method: 'POST',
                dataType: 'json',
                data: formData,
                processData: false,
                contentType: false,
            })
                .done(function (res) {
                    if (!res.success) {
                        showToast(res.message, 'error');
                        return;
                    }

                    showToast(res.message, 'ok');
                    muatLab();
                })
                .fail(function (xhr) {
                    const pesan = xhr.responseJSON ? xhr.responseJSON.message : 'Gagal menghapus ruangan.';
                    showToast(pesan, 'error');
                });
        });

        // ------------------------------------------------------------------
        // Simpan form (tambah atau edit)
        // ------------------------------------------------------------------
        $('#lab-form').on('submit', function (event) {
            event.preventDefault();

            const id     = $('#lab-id').val();
            const action = id ? 'lab_update' : 'lab_create';
            const $btn   = $('#btn-submit');

            $btn.prop('disabled', true).text('Menyimpan...');

            $.ajax({
                url: ENDPOINT,
                method: 'POST',
                dataType: 'json',
                data: $(this).serialize() + '&action=' + action,
            })
                .done(function (res) {
                    if (!res.success) {
                        $('#form-error').removeClass('hidden').text(res.message);
                        return;
                    }

                    tutupModal();
                    showToast(res.message, 'ok');
                    muatLab();
                })
                .fail(function (xhr) {
                    const pesan = xhr.responseJSON ? xhr.responseJSON.message : 'Gagal menyimpan data.';
                    $('#form-error').removeClass('hidden').text(pesan);
                })
                .always(function () {
                    $btn.prop('disabled', false).text('Simpan');
                });
        });

        // ------------------------------------------------------------------
        // Pencarian langsung + filter (tanpa reload)
        // ------------------------------------------------------------------
        $('#search').on('input', function () {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(muatLab, 250);
        });

        $('#filter-status').on('change', muatLab);

        // Tutup modal lewat tombol batal, klik latar, atau tombol Escape.
        $('#btn-cancel, #modal-backdrop').on('click', tutupModal);

        $(document).on('keydown', function (event) {
            if (event.key === 'Escape') {
                tutupModal();
            }
        });

        // Muat data saat halaman pertama kali dibuka.
        muatLab();
    });
</script>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
