<?php
// Halaman registrasi akun peminjam (role otomatis menjadi peminjam)

require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../classes/Auth.php';

$auth = new Auth();

if ($auth->checkSession()) {
    header('Location: ' . url('index.php'));
    exit;
}

$error  = '';
$nrpNip = '';
$nama   = '';
$email  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nrpNip          = bacaInput($_POST, 'nrp_nip');
    $nama            = bacaInput($_POST, 'nama');
    $email           = bacaInput($_POST, 'email');
    $password        = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
    $passwordConfirm = isset($_POST['password_confirm']) && is_string($_POST['password_confirm']) ? $_POST['password_confirm'] : '';

    if (!$auth->verifyCsrf(bacaInput($_POST, 'csrf_token'))) {
        $error = 'Sesi form habis, silakan muat ulang halaman.';
    } elseif ($nrpNip === '' || $nama === '' || $email === '' || $password === '') {
        $error = 'Semua kolom wajib diisi.';
    } elseif ($password !== $passwordConfirm) {
        $error = 'Konfirmasi password tidak cocok.';
    } else {
        try {
            $berhasil = $auth->register([
                'nrp_nip'  => $nrpNip,
                'nama'     => $nama,
                'email'    => $email,
                'password' => $password,
            ]);

            if (!$berhasil) {
                $error = 'Email atau NRP/NIP sudah terdaftar.';
            } else {
                $_SESSION['flash'] = 'Pendaftaran berhasil. Silakan login.';
                header('Location: ' . url('views/auth/login.php'));
                exit;
            }
        } catch (InvalidArgumentException $e) {
            $error = $e->getMessage();
        }
    }
}

$pageTitle  = 'Daftar Akun';
$pageLayout = 'auth';
require __DIR__ . '/../../includes/header.php';
?>
<div class="flex min-h-screen items-center justify-center p-4">
    <div class="w-full max-w-md rounded-xl border border-gray-200 bg-white p-6 shadow-md sm:p-8">
        <div class="mb-6 text-center">
            <h1 class="text-2xl font-bold text-blue-900">Daftar Akun Peminjam</h1>
            <p class="mt-1 text-sm text-gray-600">Buat akun mahasiswa atau dosen untuk meminjam lab &amp; alat</p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?= e($auth->csrfToken()) ?>">

            <div>
                <label for="nrp_nip" class="block text-sm font-medium text-gray-700">NRP / NIP</label>
                <input
                    type="text"
                    id="nrp_nip"
                    name="nrp_nip"
                    maxlength="20"
                    value="<?= e($nrpNip) ?>"
                    required
                    placeholder="Contoh: C14250124"
                    class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none"
                >
            </div>

            <div>
                <label for="nama" class="block text-sm font-medium text-gray-700">Nama Lengkap</label>
                <input
                    type="text"
                    id="nama"
                    name="nama"
                    maxlength="100"
                    value="<?= e($nama) ?>"
                    required
                    class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none"
                >
            </div>

            <div>
                <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    maxlength="100"
                    value="<?= e($email) ?>"
                    required
                    class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none"
                >
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-gray-700">Password (minimal 8 karakter)</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    required
                    class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none"
                >
            </div>

            <div>
                <label for="password_confirm" class="block text-sm font-medium text-gray-700">Ulangi Password</label>
                <input
                    type="password"
                    id="password_confirm"
                    name="password_confirm"
                    required
                    class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none"
                >
            </div>

            <button
                type="submit"
                class="w-full rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700"
            >
                Daftar
            </button>
        </form>

        <p class="mt-5 text-center text-sm text-gray-600">
            Sudah punya akun?
            <a href="<?= e(url('views/auth/login.php')) ?>" class="font-semibold text-blue-600 hover:underline">
                Kembali ke login
            </a>
        </p>
    </div>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
