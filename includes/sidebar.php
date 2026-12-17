<?php
// Menu navigasi samping berdasarkan role di $_SESSION['role']

require_once __DIR__ . '/../classes/Auth.php';

$authSidebar = new Auth();
if (!$authSidebar->checkSession()) {
    header('Location: ' . url('views/auth/login.php'));
    exit;
}

$roleUser = $_SESSION['role'];

if ($roleUser === 'laboran') {
    $daftarMenu = [
        ['label' => 'Beranda',             'link' => 'index.php',                        'key' => 'home'],
        ['label' => 'Dashboard Rekap',     'link' => 'views/approvals/dashboard.php',    'key' => 'dashboard'],
        ['label' => 'Verifikasi Pinjaman', 'link' => 'views/approvals/manage_loans.php', 'key' => 'manage_loans'],
        ['label' => 'Ruangan Lab',         'link' => 'views/inventory/labs.php',         'key' => 'labs'],
        ['label' => 'Inventaris Alat',     'link' => 'views/inventory/equipments.php',   'key' => 'equipments'],
        ['label' => 'Kelola User',         'link' => 'views/users/index.php',            'key' => 'users'],
    ];
} else {
    $daftarMenu = [
        ['label' => 'Beranda',            'link' => 'index.php',                   'key' => 'home'],
        ['label' => 'Ajukan Peminjaman',  'link' => 'views/loans/create_loan.php', 'key' => 'loan_create'],
        ['label' => 'Riwayat Peminjaman', 'link' => 'views/loans/my_loans.php',    'key' => 'my_loans'],
    ];
}
?>
<aside id="sidebar-menu" class="hidden w-full bg-blue-900 text-white lg:flex lg:w-64 lg:flex-col lg:justify-between">
    <div>
        <div class="border-b border-blue-800 px-6 py-5">
            <a href="<?= e(url('index.php')) ?>" class="text-xl font-bold tracking-wide text-white">
                SimLab
            </a>
            <p class="mt-1 text-xs text-blue-200">Sistem Peminjaman Lab &amp; Alat</p>
        </div>

        <nav class="px-3 py-4">
            <ul class="space-y-1">
                <?php foreach ($daftarMenu as $item): ?>
                    <?php $sedangAktif = ($activeMenu === $item['key']); ?>
                    <li>
                        <a
                            href="<?= e(url($item['link'])) ?>"
                            class="block rounded-lg px-4 py-2.5 text-sm <?= $sedangAktif
                                ? 'bg-white font-bold text-blue-900'
                                : 'text-blue-100 hover:bg-blue-800' ?>"
                        >
                            <?= e($item['label']) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>
    </div>

    <div class="border-t border-blue-800 p-4">
        <div class="rounded-lg bg-blue-800 p-3 text-sm">
            <p class="truncate font-semibold"><?= e($_SESSION['nama']) ?></p>
            <p class="text-xs text-blue-200">
                <?= e(ucfirst($roleUser)) ?> - <?= e($_SESSION['nrp_nip']) ?>
            </p>
        </div>
        <a
            href="<?= e(url('views/auth/logout.php')) ?>"
            class="mt-3 block rounded-lg border border-blue-700 px-3 py-2 text-center text-sm text-blue-100 hover:bg-blue-800"
        >
            Logout
        </a>
    </div>
</aside>

<script>
$(document).ready(function () {
    $('#btn-toggle-sidebar').click(function () {
        $('#sidebar-menu').toggleClass('hidden');
    });
});
</script>
