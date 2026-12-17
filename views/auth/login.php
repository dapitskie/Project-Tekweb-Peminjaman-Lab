<?php
// Halaman login: bisa masuk menggunakan email atau NRP/NIP

require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../classes/Auth.php';

$auth = new Auth();

if ($auth->checkSession()) {
    header('Location: ' . url('index.php'));
    exit;
}

$error      = '';
$identifier = '';
$flash      = isset($_SESSION['flash']) && is_string($_SESSION['flash']) ? $_SESSION['flash'] : '';
unset($_SESSION['flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = bacaInput($_POST, 'identifier');
    $password   = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';

    if (!$auth->verifyCsrf(bacaInput($_POST, 'csrf_token'))) {
        $error = 'Sesi form habis, silakan muat ulang halaman.';
    } elseif ($identifier === '' || $password === '') {
        $error = 'Email/NRP dan password wajib diisi.';
    } elseif (!$auth->login($identifier, $password)) {
        $error = 'Email/NRP atau password salah, atau akun sedang nonaktif.';
    } else {
        header('Location: ' . url('index.php'));
        exit;
    }
}

$pageTitle  = 'Login';
$pageLayout = 'auth';
require __DIR__ . '/../../includes/header.php';
?>
<div class="flex min-h-screen items-center justify-center p-4">
    <div class="w-full max-w-md rounded-xl border border-gray-200 bg-white p-6 shadow-md sm:p-8">
        <div class="mb-6 text-center">
            <h1 class="text-2xl font-bold text-blue-900">SimLab</h1>
            <p class="mt-1 text-sm text-gray-600">Sistem Peminjaman Ruangan &amp; Alat Laboratorium</p>
        </div>

        <?php if ($flash !== ''): ?>
            <div class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
                <?= e($flash) ?>
            </div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?= e($auth->csrfToken()) ?>">

            <div>
                <label for="identifier" class="block text-sm font-medium text-gray-700">Email atau NRP / NIP</label>
                <input
                    type="text"
                    id="identifier"
                    name="identifier"
                    value="<?= e($identifier) ?>"
                    required
                    placeholder="Contoh: peminjam@simlab.test"
                    class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none"
                >
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    required
                    class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none"
                >
            </div>

            <button
                type="submit"
                class="w-full rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700"
            >
                Masuk
            </button>
        </form>

        <p class="mt-5 text-center text-sm text-gray-600">
            Belum punya akun peminjam?
            <a href="<?= e(url('views/auth/register.php')) ?>" class="font-semibold text-blue-600 hover:underline">
                Daftar di sini
            </a>
        </p>
    </div>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
