<?php
declare(strict_types=1);

/**
 * views/users/index.php
 *
 * Manajemen pengguna (khusus laboran):
 * - tabel user dengan live search AJAX
 * - modal form tambah user
 * - modal form edit user (termasuk role & status)
 */

require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../classes/Auth.php';

$auth = new Auth();

if (!$auth->checkRole('laboran')) {
    header('Location: ' . url('index.php'));
    exit;
}

$csrfToken = $auth->csrfToken();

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
            class="inline-flex items-center gap-2 rounded-lg bg-teal px-4 py-2.5 text-sm
                   font-semibold text-white transition-colors hover:bg-teal-deep"
        >
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                 stroke-width="2" stroke-linecap="round" aria-hidden="true">
                <path d="M12 5v14M5 12h14"/>
            </svg>
            Tambah user
        </button>
    </header>

    <section class="mt-8 overflow-hidden rounded-xl border border-line bg-white">
        <div class="flex flex-wrap items-center gap-3 border-b border-line px-4 py-3 sm:px-5">
            <div class="relative min-w-[220px] flex-1">
                <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink/35"
                     viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                     stroke-linecap="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="7"/>
                    <path d="M20 20l-3.5-3.5"/>
                </svg>
                <label for="search" class="sr-only">Cari user</label>
                <input
                    id="search"
                    type="search"
                    autocomplete="off"
                    placeholder="Cari nama, NRP/NIP, atau email"
                    class="w-full rounded-lg border border-line bg-white py-2 pl-9 pr-3 text-sm
                           placeholder:text-ink/35 focus:border-teal focus:outline-none"
                >
            </div>

            <p id="user-count" class="ml-auto font-mono text-xs text-ink/45" aria-live="polite"></p>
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
                            Memuat data user…
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <p class="mt-3 font-mono text-[11px] text-ink/40">
        Perubahan role dan status langsung berlaku pada login berikutnya.
    </p>
</div>

<!-- Modal tambah / edit user -->
<div
    id="user-modal"
    class="fixed inset-0 z-50 hidden items-center justify-center p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="modal-title"
>
    <div id="modal-backdrop" class="absolute inset-0 bg-ink/45 backdrop-blur-[2px]"></div>

    <div class="relative w-full max-w-lg rounded-xl border border-line bg-white shadow-xl">
        <div class="border-b border-line px-6 py-4">
            <h2 id="modal-title" class="text-lg font-bold">Tambah user</h2>
            <p id="modal-desc" class="mt-1 text-sm text-ink/55">
                Buat akun baru untuk laboran atau peminjam.
            </p>
        </div>

        <form id="user-form" class="space-y-4 px-6 py-5" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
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
                        autocomplete="new-password"
                        class="mt-2 w-full rounded-lg border border-line bg-white px-3.5 py-2.5 text-sm
                               focus:border-teal focus:outline-none"
                    >
                </div>
            </div>

            <p id="password-hint" class="font-mono text-[11px] text-ink/45">Minimal 8 karakter.</p>

            <p
                id="self-note"
                class="hidden rounded-lg border-l-2 border-amber bg-amber/5 px-4 py-2.5 text-sm text-amber"
            >
                Ini akun yang sedang kamu pakai. Role dan status dikunci agar kamu tidak
                kehilangan akses.
            </p>

            <p
                id="form-error"
                role="alert"
                class="hidden rounded-lg border-l-2 border-rose bg-rose/5 px-4 py-2.5 text-sm text-rose"
            ></p>

            <div class="flex items-center justify-end gap-2 border-t border-line pt-4">
                <button
                    type="button"
                    id="btn-cancel"
                    class="rounded-lg border border-line px-4 py-2.5 text-sm font-medium text-ink/70
                           transition-colors hover:border-ink/30 hover:text-ink"
                >Batal</button>

                <button
                    type="submit"
                    id="btn-submit"
                    class="rounded-lg bg-teal px-4 py-2.5 text-sm font-semibold text-white
                           transition-colors hover:bg-teal-deep disabled:opacity-60"
                >Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
    (function ($) {
        'use strict';

        const ENDPOINT = '<?= e(url('ajax/ajax_users.php')) ?>';
        const CURRENT_USER_ID = <?= (int) $_SESSION['user_id'] ?>;
        let currentQuery = '';
        let searchTimer = null;

        function escapeHtml(value) {
            return String(value == null ? '' : value).replace(/[&<>"']/g, function (char) {
                return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[char];
            });
        }

        function roleBadge(role) {
            return role === 'laboran'
                ? '<span class="inline-flex rounded-full bg-teal-soft px-2.5 py-0.5 text-xs font-semibold text-teal-deep">Laboran</span>'
                : '<span class="inline-flex rounded-full border border-line bg-paper px-2.5 py-0.5 text-xs font-medium text-ink/65">Peminjam</span>';
        }

        function statusBadge(status) {
            return status === 'aktif'
                ? '<span class="inline-flex items-center gap-1.5 text-xs font-medium text-teal-deep">'
                    + '<span class="h-1.5 w-1.5 rounded-full bg-teal"></span>Aktif</span>'
                : '<span class="inline-flex items-center gap-1.5 text-xs font-medium text-amber">'
                    + '<span class="h-1.5 w-1.5 rounded-full bg-amber"></span>Nonaktif</span>';
        }

        function renderUsers(users, total, query) {
            const $rows = $('#user-rows');
            $('#user-count').text(total + ' akun');

            if (!users.length) {
                $rows.html(
                    '<tr><td colspan="5" class="px-5 py-12 text-center">'
                    + '<p class="text-sm font-medium">Tidak ada user yang cocok.</p>'
                    + '<p class="mt-1 text-sm text-ink/50">'
                    + (query ? 'Coba kata kunci lain atau tambah user baru.' : 'Tambahkan user pertama lewat tombol di atas.')
                    + '</p></td></tr>'
                );
                return;
            }

            $rows.html(users.map(function (user) {
                const isSelf = Number(user.id) === CURRENT_USER_ID;

                return '<tr class="border-b border-line last:border-0 hover:bg-paper/70">'
                    + '<td class="px-5 py-4">'
                    + '<p class="font-medium">' + escapeHtml(user.nama)
                    + (isSelf ? ' <span class="ml-1 rounded-full bg-teal-soft px-2 py-0.5 text-[11px] font-semibold text-teal-deep">Anda</span>' : '')
                    + '</p>'
                    + '<p class="mt-0.5 text-xs text-ink/50">' + escapeHtml(user.email) + '</p>'
                    + '</td>'
                    + '<td class="px-5 py-4 font-mono text-xs text-ink/70">' + escapeHtml(user.nrp_nip) + '</td>'
                    + '<td class="px-5 py-4">' + roleBadge(user.role) + '</td>'
                    + '<td class="px-5 py-4">' + statusBadge(user.status) + '</td>'
                    + '<td class="px-5 py-4 text-right">'
                    + '<button type="button" class="btn-edit rounded-lg border border-line px-3 py-1.5 '
                    + 'text-xs font-medium text-ink/70 transition-colors hover:border-teal/40 hover:text-teal" '
                    + 'data-id="' + Number(user.id) + '">Edit</button>'
                    + '</td></tr>';
            }).join(''));
        }

        function loadUsers(query) {
            $.getJSON(ENDPOINT, {action: 'list', q: query})
                .done(function (response) {
                    if (!response.success) {
                        window.showToast(response.message || 'Gagal memuat user.', 'error');
                        return;
                    }

                    renderUsers(response.data.users, response.data.total, response.data.q);
                })
                .fail(function (xhr) {
                    const message = (xhr.responseJSON && xhr.responseJSON.message)
                        || 'Gagal memuat data user.';
                    window.showToast(message, 'error');
                });
        }

        function setModalMode(mode) {
            const isEdit = mode === 'edit';

            $('#modal-title').text(isEdit ? 'Edit user' : 'Tambah user');
            $('#modal-desc').text(isEdit
                ? 'Perbarui data, role, atau status akun.'
                : 'Buat akun baru untuk laboran atau peminjam.');
            $('#password').prop('required', !isEdit);
            $('#password-hint').text(isEdit
                ? 'Kosongkan jika password tidak diubah.'
                : 'Minimal 8 karakter.');
        }

        /**
         * Akun yang sedang dipakai tidak boleh diturunkan role atau
         * dinonaktifkan. Opsi lain dinonaktifkan agar nilai tetap ikut
         * terkirim saat form diserialisasi.
         */
        function lockSelfFields(isSelf) {
            $('#role option, #status option').prop('disabled', false);

            if (isSelf) {
                $('#role option').filter(function () {
                    return this.value !== 'laboran';
                }).prop('disabled', true);

                $('#status option').filter(function () {
                    return this.value !== 'aktif';
                }).prop('disabled', true);
            }

            $('#self-note').toggleClass('hidden', !isSelf);
        }

        function openModal(mode) {
            $('#form-error').addClass('hidden').text('');
            setModalMode(mode);
            $('#user-modal').removeClass('hidden').addClass('flex');
            setTimeout(function () {
                $('#nrp_nip').trigger('focus');
            }, 30);
        }

        function closeModal() {
            $('#user-modal').addClass('hidden').removeClass('flex');
        }

        function resetForm() {
            $('#user-form')[0].reset();
            $('#user-id').val('');
            $('#form-error').addClass('hidden').text('');
        }

        $('#btn-add').on('click', function () {
            resetForm();
            lockSelfFields(false);
            openModal('create');
        });

        $('#user-rows').on('click', '.btn-edit', function () {
            const id = $(this).data('id');

            $.getJSON(ENDPOINT, {action: 'get', id: id})
                .done(function (response) {
                    if (!response.success) {
                        window.showToast(response.message || 'Gagal memuat user.', 'error');
                        return;
                    }

                    const user = response.data.user;

                    resetForm();
                    $('#user-id').val(user.id);
                    $('#nrp_nip').val(user.nrp_nip);
                    $('#nama').val(user.nama);
                    $('#email').val(user.email);
                    $('#role').val(user.role);
                    $('#status').val(user.status);

                    lockSelfFields(Number(user.id) === CURRENT_USER_ID);
                    openModal('edit');
                })
                .fail(function () {
                    window.showToast('Gagal memuat detail user.', 'error');
                });
        });

        $('#user-form').on('submit', function (event) {
            event.preventDefault();

            const id = $('#user-id').val();
            const action = id ? 'update' : 'create';
            const $submit = $('#btn-submit');

            $submit.prop('disabled', true).text('Menyimpan…');

            $.ajax({
                url: ENDPOINT,
                method: 'POST',
                dataType: 'json',
                data: $(this).serialize() + '&action=' + action,
            })
                .done(function (response) {
                    if (!response.success) {
                        $('#form-error').removeClass('hidden').text(response.message);
                        return;
                    }

                    closeModal();
                    window.showToast(response.message, 'ok');
                    loadUsers(currentQuery);
                })
                .fail(function (xhr) {
                    const message = (xhr.responseJSON && xhr.responseJSON.message)
                        || 'Gagal menyimpan data. Coba lagi.';
                    $('#form-error').removeClass('hidden').text(message);
                })
                .always(function () {
                    $submit.prop('disabled', false).text('Simpan');
                });
        });

        $('#search').on('input', function () {
            const value = $(this).val().trim();

            clearTimeout(searchTimer);
            searchTimer = setTimeout(function () {
                currentQuery = value;
                loadUsers(currentQuery);
            }, 250);
        });

        $('#btn-cancel, #modal-backdrop').on('click', closeModal);

        $(document).on('keydown', function (event) {
            if (event.key === 'Escape' && !$('#user-modal').hasClass('hidden')) {
                closeModal();
            }
        });

        loadUsers(currentQuery);
    })(jQuery);
</script>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
