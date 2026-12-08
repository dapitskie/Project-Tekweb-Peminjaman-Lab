<?php
/**
 * views/users/index.php
 *
 * Halaman kelola user (khusus laboran):
 * - tabel daftar user dengan pencarian langsung (live search)
 * - tombol tambah user  -> membuka modal form kosong
 * - tombol edit         -> membuka modal berisi data user
 *
 * Semua proses ambil data dan simpan data dilakukan lewat AJAX
 * ke ajax/ajax_users.php, jadi halaman tidak perlu di-reload.
 */

require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../classes/Auth.php';

$auth = new Auth();

// Hanya laboran yang boleh membuka halaman ini.
if (!$auth->checkRole('laboran')) {
    header('Location: ' . url('index.php'));
    exit;
}

$pageTitle  = 'Kelola user';
$pageLayout = 'app';
$activeMenu = 'users';
require __DIR__ . '/../../includes/header.php';
?>
<div class="mx-auto w-full max-w-6xl px-6 py-10 sm:px-10">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight">Kelola user</h1>
            <p class="mt-2 max-w-lg text-sm leading-relaxed text-ink/60">
                Tambah akun laboran atau peminjam, ubah role, dan atur status akses.
                Akun nonaktif tetap tersimpan untuk riwayat, tetapi tidak bisa login.
            </p>
        </div>

        <button
            type="button"
            id="btn-add"
            class="rounded-lg bg-teal px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-deep"
        >+ Tambah user</button>
    </header>

    <!-- Kotak tabel -->
    <section class="mt-8 overflow-hidden rounded-xl border border-line bg-white">
        <div class="flex flex-wrap items-center gap-3 border-b border-line px-4 py-3 sm:px-5">
            <div class="min-w-[220px] flex-1">
                <label for="search" class="sr-only">Cari user</label>
                <input
                    id="search"
                    type="search"
                    autocomplete="off"
                    placeholder="Cari nama, NRP/NIP, atau email"
                    class="w-full rounded-lg border border-line bg-white px-3 py-2 text-sm
                           placeholder:text-ink/35 focus:border-teal focus:outline-none"
                >
            </div>

            <p id="user-count" class="ml-auto font-mono text-xs text-ink/45"></p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[720px] border-collapse text-left text-sm">
                <thead>
                    <tr class="border-b border-line text-xs font-semibold text-ink/45">
                        <th scope="col" class="px-5 py-3">Pengguna</th>
                        <th scope="col" class="px-5 py-3">NRP / NIP</th>
                        <th scope="col" class="px-5 py-3">Role</th>
                        <th scope="col" class="px-5 py-3">Status</th>
                        <th scope="col" class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody id="user-rows">
                    <tr>
                        <td colspan="5" class="px-5 py-10 text-center text-sm text-ink/45">
                            Memuat data user...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</div>

<!-- ==================================================================
     Modal form tambah / edit user
     ================================================================== -->
<div
    id="user-modal"
    class="fixed inset-0 z-50 hidden items-center justify-center p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="modal-title"
>
    <div id="modal-backdrop" class="absolute inset-0 bg-ink/45"></div>

    <div class="relative w-full max-w-lg rounded-xl border border-line bg-white shadow-xl">
        <div class="border-b border-line px-6 py-4">
            <h2 id="modal-title" class="text-lg font-bold">Tambah user</h2>
            <p id="modal-desc" class="mt-1 text-sm text-ink/55">
                Buat akun baru untuk laboran atau peminjam.
            </p>
        </div>

        <form id="user-form" class="space-y-4 px-6 py-5">
            <input type="hidden" name="csrf_token" value="<?= e($auth->csrfToken()) ?>">
            <input type="hidden" name="id" id="user-id" value="">

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="nrp_nip" class="block text-sm font-medium">NRP / NIP</label>
                    <input
                        id="nrp_nip"
                        name="nrp_nip"
                        type="text"
                        required
                        class="mt-2 w-full rounded-lg border border-line bg-white px-3.5 py-2.5 font-mono
                               text-sm focus:border-teal focus:outline-none"
                    >
                </div>

                <div>
                    <label for="role" class="block text-sm font-medium">Role</label>
                    <select
                        id="role"
                        name="role"
                        class="mt-2 w-full rounded-lg border border-line bg-white px-3.5 py-2.5 text-sm
                               focus:border-teal focus:outline-none"
                    >
                        <option value="peminjam">Peminjam</option>
                        <option value="laboran">Laboran</option>
                    </select>
                </div>
            </div>

            <div>
                <label for="nama" class="block text-sm font-medium">Nama lengkap</label>
                <input
                    id="nama"
                    name="nama"
                    type="text"
                    required
                    class="mt-2 w-full rounded-lg border border-line bg-white px-3.5 py-2.5 text-sm
                           focus:border-teal focus:outline-none"
                >
            </div>

            <div>
                <label for="email" class="block text-sm font-medium">Email</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    required
                    class="mt-2 w-full rounded-lg border border-line bg-white px-3.5 py-2.5 text-sm
                           focus:border-teal focus:outline-none"
                >
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="status" class="block text-sm font-medium">Status</label>
                    <select
                        id="status"
                        name="status"
                        class="mt-2 w-full rounded-lg border border-line bg-white px-3.5 py-2.5 text-sm
                               focus:border-teal focus:outline-none"
                    >
                        <option value="aktif">Aktif</option>
                        <option value="nonaktif">Nonaktif</option>
                    </select>
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium">Password</label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        class="mt-2 w-full rounded-lg border border-line bg-white px-3.5 py-2.5 text-sm
                               focus:border-teal focus:outline-none"
                    >
                </div>
            </div>

            <p id="password-hint" class="font-mono text-[11px] text-ink/45">Minimal 8 karakter.</p>

            <!-- Muncul saat laboran mengedit akunnya sendiri -->
            <p
                id="self-note"
                class="hidden rounded-lg border-l-2 border-amber bg-amber/5 px-4 py-2.5 text-sm text-amber"
            >
                Ini akun yang sedang kamu pakai. Role dan status dikunci agar kamu
                tidak kehilangan akses.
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
        const ENDPOINT = '<?= e(url('ajax/ajax_users.php')) ?>';
        const MY_ID    = <?= (int) $_SESSION['user_id'] ?>;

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

        function labelRole(role) {
            if (role === 'laboran') {
                return '<span class="rounded-full bg-teal-soft px-2.5 py-0.5 text-xs font-semibold text-teal-deep">Laboran</span>';
            }

            return '<span class="rounded-full border border-line bg-paper px-2.5 py-0.5 text-xs font-medium text-ink/65">Peminjam</span>';
        }

        function labelStatus(status) {
            if (status === 'aktif') {
                return '<span class="text-xs font-medium text-teal-deep">&#9679; Aktif</span>';
            }

            return '<span class="text-xs font-medium text-amber">&#9679; Nonaktif</span>';
        }

        // ------------------------------------------------------------------
        // Menampilkan daftar user ke tabel
        // ------------------------------------------------------------------
        function tampilkanUser(users, total) {
            const $rows = $('#user-rows');

            $('#user-count').text(total + ' akun');

            // Kalau hasilnya kosong.
            if (users.length === 0) {
                $rows.html(
                    '<tr><td colspan="5" class="px-5 py-12 text-center text-sm text-ink/50">' +
                    'Tidak ada user yang cocok.' +
                    '</td></tr>'
                );
                return;
            }

            let html = '';

            users.forEach(function (user) {
                const tandaSendiri = Number(user.id) === MY_ID
                    ? ' <span class="rounded-full bg-teal-soft px-2 py-0.5 text-[11px] font-semibold text-teal-deep">Anda</span>'
                    : '';

                html +=
                    '<tr class="border-b border-line last:border-0 hover:bg-paper/70">' +
                        '<td class="px-5 py-4">' +
                            '<p class="font-medium">' + esc(user.nama) + tandaSendiri + '</p>' +
                            '<p class="mt-0.5 text-xs text-ink/50">' + esc(user.email) + '</p>' +
                        '</td>' +
                        '<td class="px-5 py-4 font-mono text-xs text-ink/70">' + esc(user.nrp_nip) + '</td>' +
                        '<td class="px-5 py-4">' + labelRole(user.role) + '</td>' +
                        '<td class="px-5 py-4">' + labelStatus(user.status) + '</td>' +
                        '<td class="px-5 py-4 text-right">' +
                            '<button type="button" class="btn-edit rounded-lg border border-line px-3 py-1.5 ' +
                            'text-xs font-medium text-ink/70 hover:border-teal/40 hover:text-teal" ' +
                            'data-id="' + Number(user.id) + '">Edit</button>' +
                        '</td>' +
                    '</tr>';
            });

            $rows.html(html);
        }

        // ------------------------------------------------------------------
        // Mengambil data user dari server
        // ------------------------------------------------------------------
        function muatUser(keyword) {
            $.getJSON(ENDPOINT, { action: 'list', q: keyword })
                .done(function (res) {
                    if (!res.success) {
                        showToast(res.message, 'error');
                        return;
                    }

                    tampilkanUser(res.data.users, res.data.total);
                })
                .fail(function () {
                    showToast('Gagal memuat data user.', 'error');
                });
        }

        // ------------------------------------------------------------------
        // Buka / tutup modal
        // ------------------------------------------------------------------
        function bukaModal(judul, deskripsi) {
            $('#modal-title').text(judul);
            $('#modal-desc').text(deskripsi);
            $('#form-error').addClass('hidden').text('');
            $('#user-modal').removeClass('hidden').addClass('flex');
        }

        function tutupModal() {
            $('#user-modal').addClass('hidden').removeClass('flex');
        }

        function kosongkanForm() {
            document.getElementById('user-form').reset();
            $('#user-id').val('');
            $('#form-error').addClass('hidden').text('');
        }

        // Kunci role & status saat mengedit akun sendiri.
        function kunciAkunSendiri(isSelf) {
            $('#role option, #status option').prop('disabled', false);

            if (isSelf) {
                $('#role option[value="peminjam"]').prop('disabled', true);
                $('#status option[value="nonaktif"]').prop('disabled', true);
            }

            $('#self-note').toggleClass('hidden', !isSelf);
        }

        // ------------------------------------------------------------------
        // Tombol tambah user
        // ------------------------------------------------------------------
        $('#btn-add').on('click', function () {
            kosongkanForm();
            kunciAkunSendiri(false);

            $('#password').prop('required', true);
            $('#password-hint').text('Minimal 8 karakter.');

            bukaModal('Tambah user', 'Buat akun baru untuk laboran atau peminjam.');
            $('#nrp_nip').trigger('focus');
        });

        // ------------------------------------------------------------------
        // Tombol edit user
        // ------------------------------------------------------------------
        $('#user-rows').on('click', '.btn-edit', function () {
            const id = $(this).data('id');

            $.getJSON(ENDPOINT, { action: 'get', id: id })
                .done(function (res) {
                    if (!res.success) {
                        showToast(res.message, 'error');
                        return;
                    }

                    const user = res.data.user;

                    kosongkanForm();

                    $('#user-id').val(user.id);
                    $('#nrp_nip').val(user.nrp_nip);
                    $('#nama').val(user.nama);
                    $('#email').val(user.email);
                    $('#role').val(user.role);
                    $('#status').val(user.status);

                    $('#password').prop('required', false);
                    $('#password-hint').text('Kosongkan jika password tidak diubah.');

                    kunciAkunSendiri(Number(user.id) === MY_ID);

                    bukaModal('Edit user', 'Perbarui data, role, atau status akun.');
                })
                .fail(function () {
                    showToast('Gagal memuat detail user.', 'error');
                });
        });

        // ------------------------------------------------------------------
        // Simpan form (tambah atau edit)
        // ------------------------------------------------------------------
        $('#user-form').on('submit', function (event) {
            event.preventDefault();

            const id     = $('#user-id').val();
            const action = id ? 'update' : 'create';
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
                    muatUser($('#search').val().trim());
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
        // Pencarian langsung saat mengetik (tanpa reload)
        // ------------------------------------------------------------------
        $('#search').on('input', function () {
            const keyword = $(this).val().trim();

            clearTimeout(searchTimer);
            searchTimer = setTimeout(function () {
                muatUser(keyword);
            }, 250);
        });

        // Tutup modal lewat tombol batal, klik latar, atau tombol Escape.
        $('#btn-cancel, #modal-backdrop').on('click', tutupModal);

        $(document).on('keydown', function (event) {
            if (event.key === 'Escape') {
                tutupModal();
            }
        });

        // Muat data saat halaman pertama kali dibuka.
        muatUser('');
    });
</script>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
