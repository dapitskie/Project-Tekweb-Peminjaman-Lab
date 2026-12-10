<?php
/**
 * views/inventory/equipments.php
 *
 * Halaman kelola inventaris alat praktikum (khusus laboran):
 * - tabel daftar alat dengan pencarian langsung + filter kategori
 * - tombol tambah alat -> membuka modal form kosong
 * - tombol edit        -> membuka modal berisi data alat
 * - tombol hapus       -> konfirmasi lalu hapus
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

$pageTitle  = 'Inventaris alat';
$pageLayout = 'app';
$activeMenu = 'equipments';
require __DIR__ . '/../../includes/header.php';
?>
<div class="mx-auto w-full max-w-6xl px-6 py-10 sm:px-10">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight">Inventaris alat praktikum</h1>
            <p class="mt-2 max-w-lg text-sm leading-relaxed text-ink/60">
                Kelola master data alat: kode, nama, kategori, stok total,
                stok tersedia, dan kondisi. Alat dengan
                <span class="font-medium">stok_tersedia &gt; 0</span> siap dipinjam.
                Mengubah stok total menyesuaikan stok tersedia.
            </p>
        </div>

        <button
            type="button"
            id="btn-add"
            class="rounded-lg bg-teal px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-deep"
        >+ Tambah alat</button>
    </header>

    <!-- Kotak tabel -->
    <section class="mt-8 overflow-hidden rounded-xl border border-line bg-white">
        <div class="flex flex-wrap items-center gap-3 border-b border-line px-4 py-3 sm:px-5">
            <div class="min-w-[220px] flex-1">
                <label for="search" class="sr-only">Cari alat</label>
                <input
                    id="search"
                    type="search"
                    autocomplete="off"
                    placeholder="Cari kode, nama, atau kategori"
                    class="w-full rounded-lg border border-line bg-white px-3 py-2 text-sm
                           placeholder:text-ink/35 focus:border-teal focus:outline-none"
                >
            </div>

            <div class="min-w-[170px]">
                <label for="filter-kategori" class="sr-only">Filter kategori</label>
                <select
                    id="filter-kategori"
                    class="w-full rounded-lg border border-line bg-white px-3 py-2 text-sm
                           focus:border-teal focus:outline-none"
                >
                    <option value="">Semua kategori</option>
                </select>
            </div>

            <p id="equipment-count" class="ml-auto font-mono text-xs text-ink/45"></p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[860px] border-collapse text-left text-sm">
                <thead>
                    <tr class="border-b border-line text-xs font-semibold text-ink/45">
                        <th scope="col" class="px-5 py-3">Kode</th>
                        <th scope="col" class="px-5 py-3">Nama alat</th>
                        <th scope="col" class="px-5 py-3">Kategori</th>
                        <th scope="col" class="px-5 py-3">Stok total</th>
                        <th scope="col" class="px-5 py-3">Stok tersedia</th>
                        <th scope="col" class="px-5 py-3">Kondisi</th>
                        <th scope="col" class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody id="equipment-rows">
                    <tr>
                        <td colspan="7" class="px-5 py-10 text-center text-sm text-ink/45">
                            Memuat data alat...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</div>

<!-- ==================================================================
     Modal form tambah / edit alat praktikum
     ================================================================== -->
<div
    id="equipment-modal"
    class="fixed inset-0 z-50 hidden items-center justify-center p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="modal-title"
>
    <div id="modal-backdrop" class="absolute inset-0 bg-ink/45"></div>

    <div class="relative w-full max-w-lg rounded-xl border border-line bg-white shadow-xl">
        <div class="border-b border-line px-6 py-4">
            <h2 id="modal-title" class="text-lg font-bold">Tambah alat</h2>
            <p id="modal-desc" class="mt-1 text-sm text-ink/55">
                Buat alat praktikum baru.
            </p>
        </div>

        <form id="equipment-form" class="space-y-4 px-6 py-5">
            <input type="hidden" name="csrf_token" value="<?= e($auth->csrfToken()) ?>">
            <input type="hidden" name="id" id="equipment-id" value="">

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="kode_alat" class="block text-sm font-medium">Kode alat</label>
                    <input
                        id="kode_alat"
                        name="kode_alat"
                        type="text"
                        required
                        maxlength="30"
                        placeholder="ALT-006"
                        class="mt-2 w-full rounded-lg border border-line bg-white px-3.5 py-2.5 font-mono
                               text-sm focus:border-teal focus:outline-none"
                    >
                </div>

                <div>
                    <label for="kategori" class="block text-sm font-medium">Kategori</label>
                    <input
                        id="kategori"
                        name="kategori"
                        type="text"
                        required
                        maxlength="60"
                        list="kategori-list"
                        placeholder="Elektronika"
                        class="mt-2 w-full rounded-lg border border-line bg-white px-3.5 py-2.5 text-sm
                               focus:border-teal focus:outline-none"
                    >
                    <datalist id="kategori-list"></datalist>
                </div>
            </div>

            <div>
                <label for="nama_alat" class="block text-sm font-medium">Nama alat</label>
                <input
                    id="nama_alat"
                    name="nama_alat"
                    type="text"
                    required
                    maxlength="100"
                    class="mt-2 w-full rounded-lg border border-line bg-white px-3.5 py-2.5 text-sm
                           focus:border-teal focus:outline-none"
                >
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="stok_total" class="block text-sm font-medium">Stok total</label>
                    <input
                        id="stok_total"
                        name="stok_total"
                        type="number"
                        required
                        min="0"
                        step="1"
                        value="0"
                        class="mt-2 w-full rounded-lg border border-line bg-white px-3.5 py-2.5 text-sm
                               focus:border-teal focus:outline-none"
                    >
                </div>

                <div>
                    <label for="kondisi" class="block text-sm font-medium">Kondisi</label>
                    <input
                        id="kondisi"
                        name="kondisi"
                        type="text"
                        maxlength="50"
                        value="baik"
                        placeholder="baik"
                        class="mt-2 w-full rounded-lg border border-line bg-white px-3.5 py-2.5 text-sm
                               focus:border-teal focus:outline-none"
                    >
                </div>
            </div>

            <p class="rounded-lg border-l-2 border-teal bg-teal-soft px-4 py-2.5 text-sm text-teal-deep">
                Stok tersedia disesuaikan otomatis. Saat alat baru, stok tersedia = stok total;
                saat stok total diedit, selisihnya ikut ditambah/dikurangi (tidak di bawah 0).
            </p>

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

        // Warna stok tersedia: hijau kalau > 0, merah kalau kosong.
        function labelStokTersedia(alat) {
            const sisa = Number(alat.stok_tersedia);
            const total = Number(alat.stok_total);

            if (sisa <= 0) {
                return '<span class="font-mono text-xs font-semibold text-rose">' + sisa + ' / ' + total + '</span>';
            }

            return '<span class="font-mono text-xs font-semibold text-teal-deep">' + sisa + ' / ' + total + '</span>';
        }

        // ------------------------------------------------------------------
        // Menampilkan daftar alat ke tabel
        // ------------------------------------------------------------------
        function tampilkanAlat(alatList, total) {
            const $rows = $('#equipment-rows');

            $('#equipment-count').text(total + ' alat');

            if (alatList.length === 0) {
                $rows.html(
                    '<tr><td colspan="7" class="px-5 py-12 text-center text-sm text-ink/50">' +
                    'Tidak ada alat yang cocok.' +
                    '</td></tr>'
                );
                return;
            }

            let html = '';

            alatList.forEach(function (alat) {
                html +=
                    '<tr class="border-b border-line last:border-0 hover:bg-paper/70">' +
                        '<td class="px-5 py-4 font-mono text-xs text-ink/70">' + esc(alat.kode_alat) + '</td>' +
                        '<td class="px-5 py-4 font-medium">' + esc(alat.nama_alat) + '</td>' +
                        '<td class="px-5 py-4 text-ink/70">' + esc(alat.kategori) + '</td>' +
                        '<td class="px-5 py-4 text-ink/70">' + Number(alat.stok_total) + '</td>' +
                        '<td class="px-5 py-4">' + labelStokTersedia(alat) + '</td>' +
                        '<td class="px-5 py-4 text-ink/70">' + esc(alat.kondisi) + '</td>' +
                        '<td class="px-5 py-4 text-right">' +
                            '<span class="inline-flex gap-2">' +
                                '<button type="button" class="btn-edit rounded-lg border border-line px-3 py-1.5 ' +
                                'text-xs font-medium text-ink/70 hover:border-teal/40 hover:text-teal" ' +
                                'data-id="' + Number(alat.id) + '">Edit</button>' +
                                '<button type="button" class="btn-delete rounded-lg border border-line px-3 py-1.5 ' +
                                'text-xs font-medium text-rose hover:border-rose/40 hover:bg-rose/5" ' +
                                'data-id="' + Number(alat.id) + '" data-nama="' + esc(alat.nama_alat) + '">Hapus</button>' +
                            '</span>' +
                        '</td>' +
                    '</tr>';
            });

            $rows.html(html);
        }

        // ------------------------------------------------------------------
        // Mengambil data alat dari server
        // ------------------------------------------------------------------
        function muatAlat() {
            const keyword  = $('#search').val().trim();
            const kategori = $('#filter-kategori').val();

            $.getJSON(ENDPOINT, { action: 'equipment_list', q: keyword, kategori: kategori })
                .done(function (res) {
                    if (!res.success) {
                        showToast(res.message, 'error');
                        return;
                    }

                    tampilkanAlat(res.data.equipments, res.data.total);
                })
                .fail(function () {
                    showToast('Gagal memuat data alat.', 'error');
                });
        }

        // Mengisi dropdown filter kategori dari server.
        function muatKategori() {
            $.getJSON(ENDPOINT, { action: 'equipment_categories' })
                .done(function (res) {
                    if (!res.success) {
                        return;
                    }

                    const kategori = res.data.kategori || [];
                    let html  = '<option value="">Semua kategori</option>';
                    let datalist = '';

                    kategori.forEach(function (namaKategori) {
                        html += '<option value="' + esc(namaKategori) + '">' + esc(namaKategori) + '</option>';
                        datalist += '<option value="' + esc(namaKategori) + '"></option>';
                    });

                    const filterSekarang = $('#filter-kategori').val();
                    $('#filter-kategori').html(html);
                    $('#filter-kategori').val(filterSekarang);
                    $('#kategori-list').html(datalist);
                });
        }

        // ------------------------------------------------------------------
        // Buka / tutup modal
        // ------------------------------------------------------------------
        function bukaModal(judul, deskripsi) {
            $('#modal-title').text(judul);
            $('#modal-desc').text(deskripsi);
            $('#form-error').addClass('hidden').text('');
            $('#equipment-modal').removeClass('hidden').addClass('flex');
        }

        function tutupModal() {
            $('#equipment-modal').addClass('hidden').removeClass('flex');
        }

        function kosongkanForm() {
            document.getElementById('equipment-form').reset();
            $('#equipment-id').val('');
            $('#stok_total').val(0);
            $('#kondisi').val('baik');
            $('#form-error').addClass('hidden').text('');
        }

        // ------------------------------------------------------------------
        // Tombol tambah alat
        // ------------------------------------------------------------------
        $('#btn-add').on('click', function () {
            kosongkanForm();

            bukaModal('Tambah alat', 'Buat alat praktikum baru.');
            $('#kode_alat').trigger('focus');
        });

        // ------------------------------------------------------------------
        // Tombol edit alat
        // ------------------------------------------------------------------
        $('#equipment-rows').on('click', '.btn-edit', function () {
            const id = $(this).data('id');

            $.getJSON(ENDPOINT, { action: 'equipment_get', id: id })
                .done(function (res) {
                    if (!res.success) {
                        showToast(res.message, 'error');
                        return;
                    }

                    const alat = res.data.equipment;

                    kosongkanForm();

                    $('#equipment-id').val(alat.id);
                    $('#kode_alat').val(alat.kode_alat);
                    $('#nama_alat').val(alat.nama_alat);
                    $('#kategori').val(alat.kategori);
                    $('#stok_total').val(alat.stok_total);
                    $('#kondisi').val(alat.kondisi);

                    bukaModal('Edit alat', 'Perbarui data alat praktikum.');
                })
                .fail(function () {
                    showToast('Gagal memuat detail alat.', 'error');
                });
        });

        // ------------------------------------------------------------------
        // Tombol hapus alat
        // ------------------------------------------------------------------
        $('#equipment-rows').on('click', '.btn-delete', function () {
            const id   = $(this).data('id');
            const nama = $(this).data('nama') || 'alat ini';

            if (!window.confirm('Hapus alat "' + nama + '"? Tindakan ini tidak bisa dibatalkan.')) {
                return;
            }

            const formData = new FormData();
            formData.append('action', 'equipment_delete');
            formData.append('id', id);

            // Token CSRF diambil dari hidden input di modal form.
            formData.append('csrf_token', $('#equipment-form input[name="csrf_token"]').val());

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
                    muatAlat();
                    muatKategori();
                })
                .fail(function (xhr) {
                    const pesan = xhr.responseJSON ? xhr.responseJSON.message : 'Gagal menghapus alat.';
                    showToast(pesan, 'error');
                });
        });

        // ------------------------------------------------------------------
        // Simpan form (tambah atau edit)
        // ------------------------------------------------------------------
        $('#equipment-form').on('submit', function (event) {
            event.preventDefault();

            const id     = $('#equipment-id').val();
            const action = id ? 'equipment_update' : 'equipment_create';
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
                    muatAlat();
                    muatKategori();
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
            searchTimer = setTimeout(muatAlat, 250);
        });

        $('#filter-kategori').on('change', muatAlat);

        // Tutup modal lewat tombol batal, klik latar, atau tombol Escape.
        $('#btn-cancel, #modal-backdrop').on('click', tutupModal);

        $(document).on('keydown', function (event) {
            if (event.key === 'Escape') {
                tutupModal();
            }
        });

        // Muat data saat halaman pertama kali dibuka.
        muatAlat();
        muatKategori();
    });
</script>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
