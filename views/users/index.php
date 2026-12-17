<?php
// Halaman manajemen user untuk laboran (tabel + live search + modal tambah/edit via jQuery AJAX)

require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../classes/Auth.php';

$auth = new Auth();

if (!$auth->checkRole('laboran')) {
    header('Location: ' . url('index.php'));
    exit;
}

$pageTitle  = 'Kelola User';
$pageLayout = 'app';
$activeMenu = 'users';
require __DIR__ . '/../../includes/header.php';
?>
<div class="mx-auto max-w-6xl">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Kelola User</h1>
            <p class="mt-1 text-sm text-gray-600">Tambah akun baru, ubah role, atau nonaktifkan akses pengguna.</p>
        </div>

        <button
            type="button"
            id="btn-tambah-user"
            class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700"
        >
            + Tambah User
        </button>
    </div>

    <div class="mt-6 rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 p-4">
            <input
                type="text"
                id="cari-user"
                placeholder="Cari nama, NRP/NIP, atau email..."
                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none sm:w-80"
            >
            <span id="jumlah-user" class="text-xs text-gray-500"></span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-sm">
                <thead>
                    <tr class="border-b border-gray-200 bg-gray-50 text-xs font-semibold text-gray-600">
                        <th class="px-4 py-3">Nama &amp; Email</th>
                        <th class="px-4 py-3">NRP / NIP</th>
                        <th class="px-4 py-3">Role</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody id="tbody-user">
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-gray-500">Memuat data user...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal tambah / edit user -->
<div id="modal-user" style="display:none;" class="fixed inset-0 z-50 overflow-y-auto bg-black/50 p-4">
    <div class="mx-auto mt-10 w-full max-w-lg rounded-xl bg-white p-6 shadow-lg">
        <h2 id="judul-modal-user" class="text-lg font-bold text-gray-900">Tambah User</h2>

        <form id="form-user" class="mt-4 space-y-4">
            <input type="hidden" name="csrf_token" value="<?= e($auth->csrfToken()) ?>">
            <input type="hidden" name="id" id="user-id" value="">

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="nrp_nip" class="block text-sm font-medium text-gray-700">NRP / NIP</label>
                    <input type="text" id="nrp_nip" name="nrp_nip" maxlength="20" required
                           class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
                </div>
                <div>
                    <label for="role" class="block text-sm font-medium text-gray-700">Role</label>
                    <select id="role" name="role"
                            class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
                        <option value="peminjam">Peminjam</option>
                        <option value="laboran">Laboran</option>
                    </select>
                </div>
            </div>

            <div>
                <label for="nama" class="block text-sm font-medium text-gray-700">Nama Lengkap</label>
                <input type="text" id="nama" name="nama" maxlength="100" required
                       class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
            </div>

            <div>
                <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
                <input type="email" id="email" name="email" maxlength="100" required
                       class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="status" class="block text-sm font-medium text-gray-700">Status</label>
                    <select id="status" name="status"
                            class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
                        <option value="aktif">Aktif</option>
                        <option value="nonaktif">Nonaktif</option>
                    </select>
                </div>
                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
                    <input type="password" id="password" name="password"
                           class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
                </div>
            </div>

            <p id="info-password" class="text-xs text-gray-500">Minimal 8 karakter.</p>
            <p id="catatan-akun-sendiri" style="display:none;" class="rounded-lg bg-yellow-50 p-3 text-xs text-yellow-800">
                Ini akun yang sedang kamu pakai. Role dan status tidak bisa diubah agar tidak terkunci.
            </p>
            <p id="error-user" style="display:none;" class="rounded-lg bg-red-50 p-3 text-sm text-red-700"></p>

            <div class="flex justify-end gap-2 border-t border-gray-200 pt-4">
                <button type="button" id="btn-batal-user"
                        class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                    Batal
                </button>
                <button type="submit" id="btn-simpan-user"
                        class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                    Simpan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
$(document).ready(function () {
    var urlAjax = '<?= e(url('ajax/ajax_users.php')) ?>';
    var myId = <?= (int) $_SESSION['user_id'] ?>;
    var timerCari = null;

    function muatUser() {
        $.ajax({
            url: urlAjax,
            type: 'GET',
            dataType: 'json',
            data: {
                action: 'list',
                q: $('#cari-user').val()
            },
            success: function (response) {
                var users = response.data.users;
                $('#jumlah-user').text('Total: ' + response.data.total + ' user');
                $('#tbody-user').html('');

                if (users.length === 0) {
                    $('#tbody-user').append('<tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">Data user tidak ditemukan.</td></tr>');
                    return;
                }

                $.each(users, function (index, u) {
                    var badgeRole = u.role === 'laboran'
                        ? '<span class="rounded bg-blue-100 px-2 py-0.5 text-xs font-semibold text-blue-800">Laboran</span>'
                        : '<span class="rounded bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-700">Peminjam</span>';

                    var badgeStatus = u.status === 'aktif'
                        ? '<span class="rounded bg-green-100 px-2 py-0.5 text-xs font-semibold text-green-700">Aktif</span>'
                        : '<span class="rounded bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-700">Nonaktif</span>';

                    var tandaSendiri = Number(u.id) === myId ? ' <span class="text-xs text-blue-600">(Anda)</span>' : '';

                    var baris = '<tr class="border-b border-gray-100">' +
                        '<td class="px-4 py-3"><div class="font-medium text-gray-900">' + esc(u.nama) + tandaSendiri + '</div>' +
                            '<div class="text-xs text-gray-500">' + esc(u.email) + '</div></td>' +
                        '<td class="px-4 py-3">' + esc(u.nrp_nip) + '</td>' +
                        '<td class="px-4 py-3">' + badgeRole + '</td>' +
                        '<td class="px-4 py-3">' + badgeStatus + '</td>' +
                        '<td class="px-4 py-3 text-right">' +
                            '<button type="button" data-id="' + Number(u.id) + '" class="btn-edit-user rounded border border-gray-300 px-3 py-1 text-xs font-medium text-gray-700 hover:bg-gray-50">Edit</button>' +
                        '</td>' +
                    '</tr>';

                    $('#tbody-user').append(baris);
                });
            },
            error: function (xhr) {
                $('#tbody-user').html('<tr><td colspan="5" class="px-4 py-8 text-center text-red-600">' + esc(ambilPesanGagal(xhr)) + '</td></tr>');
            }
        });
    }

    $('#cari-user').on('keyup', function () {
        clearTimeout(timerCari);
        timerCari = setTimeout(function () {
            muatUser();
        }, 250);
    });

    $('#btn-tambah-user').click(function () {
        $('#judul-modal-user').text('Tambah User Baru');
        $('#form-user')[0].reset();
        $('#user-id').val('');
        $('#password').prop('required', true);
        $('#info-password').text('Minimal 8 karakter (wajib diisi).');
        $('#catatan-akun-sendiri').hide();
        $('#error-user').hide();
        $('#modal-user').show();
    });

    $('#tbody-user').on('click', '.btn-edit-user', function () {
        var id = $(this).data('id');

        $.ajax({
            url: urlAjax,
            type: 'GET',
            dataType: 'json',
            data: { action: 'get', id: id },
            success: function (response) {
                var u = response.data.user;
                $('#judul-modal-user').text('Edit User');
                $('#user-id').val(u.id);
                $('#nrp_nip').val(u.nrp_nip);
                $('#nama').val(u.nama);
                $('#email').val(u.email);
                $('#role').val(u.role);
                $('#status').val(u.status);
                $('#password').val('').prop('required', false);
                $('#info-password').text('Kosongkan jika tidak ingin mengganti password.');
                $('#error-user').hide();

                if (Number(u.id) === myId) {
                    $('#catatan-akun-sendiri').show();
                } else {
                    $('#catatan-akun-sendiri').hide();
                }

                $('#modal-user').show();
            },
            error: function (xhr) {
                showToast(ambilPesanGagal(xhr), 'error');
            }
        });
    });

    $('#btn-batal-user').click(function () {
        $('#modal-user').hide();
    });

    $('#form-user').submit(function (e) {
        e.preventDefault();
        var aksi = $('#user-id').val() === '' ? 'create' : 'update';
        $('#btn-simpan-user').prop('disabled', true).text('Menyimpan...');

        $.ajax({
            url: urlAjax,
            type: 'POST',
            dataType: 'json',
            data: $(this).serialize() + '&action=' + aksi,
            success: function (response) {
                $('#modal-user').hide();
                showToast(response.message, 'ok');
                muatUser();
            },
            error: function (xhr) {
                $('#error-user').text(ambilPesanGagal(xhr)).show();
            },
            complete: function () {
                $('#btn-simpan-user').prop('disabled', false).text('Simpan');
            }
        });
    });

    muatUser();
});
</script>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
