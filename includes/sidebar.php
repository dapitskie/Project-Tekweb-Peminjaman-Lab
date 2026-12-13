<?php
/**
 * includes/sidebar.php
 *
 * Menu samping yang isinya berbeda sesuai role user:
 * - laboran : Beranda, Kelola user
 * - peminjam: Beranda, Ajukan peminjaman, Riwayat peminjaman
 */

require_once __DIR__ . '/../classes/Auth.php';

$auth = new Auth();

// Kalau belum login, kembalikan ke halaman login.
if (!$auth->checkSession()) {
    header('Location: ' . url('views/auth/login.php'));
    exit;
}

$role = $_SESSION['role'];

// Menu disimpan dalam array. Tiap item berisi: label, alamat file, ikon, dan kunci.
if ($role === 'laboran') {
    $menu = [
        ['label' => 'Beranda',       'link' => 'index.php',                      'icon' => 'grid',      'key' => 'home'],
        ['label' => 'Kelola user',   'link' => 'views/users/index.php',          'icon' => 'users',     'key' => 'users'],
        ['label' => 'Ruangan lab',   'link' => 'views/inventory/labs.php',       'icon' => 'lab',       'key' => 'labs'],
        ['label' => 'Inventaris alat', 'link' => 'views/inventory/equipments.php', 'icon' => 'equipment', 'key' => 'equipments'],
    ];
} else {
    $menu = [
        ['label' => 'Beranda',           'link' => 'index.php',                    'icon' => 'grid',    'key' => 'home'],
        ['label' => 'Ajukan peminjaman', 'link' => 'views/loans/create_loan.php',  'icon' => 'cart',    'key' => 'loan_create'],
        ['label' => 'Riwayat peminjaman', 'link' => 'views/loans/my_loans.php',    'icon' => 'history', 'key' => 'my_loans'],
    ];
}

// Gambar ikon (path SVG) supaya tidak perlu library ikon tambahan.
$icons = [
    'grid'      => 'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z',
    'users'     => 'M8 11a3 3 0 100-6 3 3 0 000 6zM2 20a6 6 0 0112 0M16 11a3 3 0 100-6M17 20a6 6 0 00-3-5.2',
    'lab'       => 'M9 3h6M10 3v6L5 18a2 2 0 002 3h10a2 2 0 002-3L14 9V3M7.5 14h9',
    'equipment' => 'M3 7l9-4 9 4-9 4-9-4zM3 7v10l9 4 9-4V7M12 11v10',
    'cart'      => 'M3 4h2l2.5 11h10L20 7H6M9 20h.01M17 20h.01',
    'history'   => 'M12 7v5l3 2M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
];

$roleLabel = $role === 'laboran' ? 'Laboran' : 'Peminjam';
$initial   = strtoupper(substr($_SESSION['nama'], 0, 1));
?>
<!-- Latar gelap saat menu dibuka di HP -->
<div id="sidebar-backdrop" class="fixed inset-0 z-30 hidden bg-ink/40 lg:hidden"></div>

<aside
    id="sidebar"
    class="fixed inset-y-0 left-0 z-40 flex w-72 -translate-x-full flex-col border-r border-line
           bg-teal-deep text-white transition-transform duration-200
           lg:static lg:z-auto lg:translate-x-0"
>
    <!-- Judul aplikasi -->
    <div class="flex items-start justify-between gap-3 border-b border-white/10 px-6 py-6">
        <a href="<?= e(url('index.php')) ?>" class="block">
            <span class="font-mono text-[11px] tracking-[0.18em] text-white/60">SIMLAB</span>
            <span class="mt-1 block text-lg font-bold leading-tight">
                Peminjaman<br>Lab &amp; Alat
            </span>
        </a>

        <button
            type="button"
            id="sidebar-close"
            class="-mr-2 rounded-lg p-1.5 text-white/60 hover:bg-white/10 hover:text-white lg:hidden"
            aria-label="Tutup navigasi"
        >
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                 stroke-width="2" stroke-linecap="round" aria-hidden="true">
                <path d="M6 6l12 12M18 6L6 18"/>
            </svg>
        </button>
    </div>

    <!-- Daftar menu -->
    <nav class="flex-1 overflow-y-auto px-3 py-5" aria-label="Navigasi utama">
        <ul class="space-y-1">
            <?php foreach ($menu as $item): ?>
                <?php $active = ($activeMenu === $item['key']); ?>
                <li>
                    <a
                        href="<?= e(url($item['link'])) ?>"
                        class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm transition-colors
                               <?= $active
                                   ? 'bg-white font-semibold text-teal-deep'
                                   : 'text-white/75 hover:bg-white/10 hover:text-white' ?>"
                    >
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none"
                             stroke="currentColor" stroke-width="1.8"
                             stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="<?= e($icons[$item['icon']]) ?>"/>
                        </svg>
                        <?= e($item['label']) ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>

    <!-- Info user yang sedang login -->
    <div class="border-t border-white/10 p-3">
        <div class="flex items-center gap-3 rounded-lg bg-white/5 px-3 py-3">
            <span
                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-md bg-white
                       font-mono text-sm font-semibold text-teal-deep"
            ><?= e($initial) ?></span>

            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-semibold"><?= e($_SESSION['nama']) ?></p>
                <p class="truncate font-mono text-[11px] text-white/55">
                    <?= e($roleLabel) ?> (<?= e($_SESSION['nrp_nip']) ?>)
                </p>
            </div>
        </div>

        <a
            href="<?= e(url('views/auth/logout.php')) ?>"
            class="mt-2 flex items-center justify-center rounded-lg border border-white/15 px-3 py-2
                   text-sm text-white/75 hover:border-white/35 hover:text-white"
        >Keluar</a>
    </div>
</aside>

<script>
    // Buka/tutup menu di layar kecil.
    jQuery(function ($) {
        const $sidebar  = $('#sidebar');
        const $backdrop = $('#sidebar-backdrop');
        const $toggle   = $('#sidebar-toggle');

        function bukaMenu() {
            $sidebar.removeClass('-translate-x-full');
            $backdrop.removeClass('hidden');
            $toggle.attr('aria-expanded', 'true');
        }

        function tutupMenu() {
            $sidebar.addClass('-translate-x-full');
            $backdrop.addClass('hidden');
            $toggle.attr('aria-expanded', 'false');
        }

        $toggle.on('click', bukaMenu);
        $('#sidebar-close, #sidebar-backdrop').on('click', tutupMenu);

        $(document).on('keydown', function (event) {
            if (event.key === 'Escape') {
                tutupMenu();
            }
        });
    });
</script>
