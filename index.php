<?php
// Halaman beranda setelah login (menyesuaikan tampilan untuk laboran atau peminjam)

require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/classes/Auth.php';
require_once __DIR__ . '/config/Database.php';

$auth = new Auth();

if (!$auth->checkSession()) {
    header('Location: ' . url('views/auth/login.php'));
    exit;
}

$pdo  = Database::getInstance()->getConnection();
$role = $_SESSION['role'];

$jumlahPending = 0;
$jumlahAktif   = 0;
$jumlahUser    = 0;

if ($role === 'laboran') {
    $jumlahUser    = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $jumlahPending = (int) $pdo->query("SELECT COUNT(*) FROM loans WHERE status = 'pending'")->fetchColumn();
    $jumlahAktif   = (int) $pdo->query("SELECT COUNT(*) FROM loans WHERE status = 'disetujui'")->fetchColumn();
}

$pageTitle  = 'Beranda';
$pageLayout = 'app';
$activeMenu = 'home';
require __DIR__ . '/includes/header.php';
?>
<div class="mx-auto max-w-5xl">
    <h1 class="text-2xl font-bold text-gray-900">Halo, <?= e($_SESSION['nama']) ?></h1>
    <p class="mt-1 text-sm text-gray-600">
        Selamat datang di Sistem Informasi Peminjaman Ruangan &amp; Alat Laboratorium (SimLab).
    </p>

    <div class="mt-6 grid gap-6 md:grid-cols-2">
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <?php if ($role === 'laboran'): ?>
                <h2 class="text-lg font-bold text-gray-900">Panel Cepat Laboran</h2>
                <p class="mt-1 text-sm text-gray-600">
                    Saat ini terdapat <strong><?= e($jumlahPending) ?></strong> pengajuan berstatus pending,
                    <strong><?= e($jumlahAktif) ?></strong> peminjaman aktif, dan
                    <strong><?= e($jumlahUser) ?></strong> akun terdaftar.
                </p>

                <div class="mt-5 flex flex-wrap gap-2">
                    <a href="<?= e(url('views/approvals/manage_loans.php')) ?>"
                       class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                        Verifikasi Peminjaman
                    </a>
                    <a href="<?= e(url('views/approvals/dashboard.php')) ?>"
                       class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                        Dashboard Rekap
                    </a>
                    <a href="<?= e(url('views/users/index.php')) ?>"
                       class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                        Kelola User
                    </a>
                </div>
            <?php else: ?>
                <h2 class="text-lg font-bold text-gray-900">Peminjaman Lab &amp; Alat</h2>
                <p class="mt-1 text-sm text-gray-600">
                    Pilih ruangan laboratorium dan beberapa alat praktikum dalam satu keranjang pengajuan, lalu pantau status persetujuannya.
                </p>

                <div class="mt-5 flex flex-wrap gap-2">
                    <a href="<?= e(url('views/loans/create_loan.php')) ?>"
                       class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                        Ajukan Peminjaman
                    </a>
                    <a href="<?= e(url('views/loans/my_loans.php')) ?>"
                       class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                        Riwayat Peminjaman
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-bold text-gray-900">Informasi Akun</h2>
            <table class="mt-3 w-full text-sm">
                <tbody>
                    <tr class="border-b border-gray-100">
                        <td class="py-2 text-gray-500">Nama</td>
                        <td class="py-2 font-medium text-right"><?= e($_SESSION['nama']) ?></td>
                    </tr>
                    <tr class="border-b border-gray-100">
                        <td class="py-2 text-gray-500">NRP / NIP</td>
                        <td class="py-2 font-medium text-right"><?= e($_SESSION['nrp_nip']) ?></td>
                    </tr>
                    <tr class="border-b border-gray-100">
                        <td class="py-2 text-gray-500">Email</td>
                        <td class="py-2 font-medium text-right"><?= e($_SESSION['email']) ?></td>
                    </tr>
                    <tr>
                        <td class="py-2 text-gray-500">Role</td>
                        <td class="py-2 text-right">
                            <span class="rounded bg-blue-100 px-2.5 py-0.5 text-xs font-semibold text-blue-800">
                                <?= e(ucfirst($role)) ?>
                            </span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
