<?php
declare(strict_types=1);

/**
 * includes/sidebar.php
 *
 * Navigasi utama yang menyesuaikan diri dengan $_SESSION['role'].
 * Menu laboran dan peminjam dipisah agar tidak saling tertukar.
 */

require_once __DIR__ . '/../classes/Auth.php';

$auth = new Auth();

if (!$auth->checkSession()) {
    header('Location: ' . url('views/auth/login.php'));
    exit;
}

$role = (string) $_SESSION['role'];

/**
 * Struktur menu per role. Tahap berikutnya tinggal menambah entri baru
 * pada grup yang sesuai; menu otomatis mengikuti role session.
 *
 * @var array<string, array<string, array<string, array{label: string, href: string, icon: string}>>>
 */
$menusByRole = [
    'laboran' => [
        'Navigasi' => [
            'home'  => ['label' => 'Beranda', 'href' => 'index.php', 'icon' => 'grid'],
            'users' => ['label' => 'Kelola user', 'href' => 'views/users/index.php', 'icon' => 'users'],
        ],
    ],
    'peminjam' => [
        'Navigasi' => [
            'home' => ['label' => 'Beranda', 'href' => 'index.php', 'icon' => 'grid'],
        ],
    ],
];

$menuGroups = $menusByRole[$role] ?? [];

/**
 * Ikon garis sederhana agar tidak bergantung pada library ikon.
 */
$icons = [
    'grid'  => 'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z',
    'check' => 'M4 12l5 5L20 6',
    'door'  => 'M6 3h12v18H6zM14 12h.01',
    'tool'  => 'M14 6a4 4 0 105 5l-9 9-4-4 9-9z',
    'users' => 'M8 11a3 3 0 100-6 3 3 0 000 6zM2 20a6 6 0 0112 0M16 11a3 3 0 100-6M17 20a6 6 0 00-3-5.2',
    'plus'  => 'M12 5v14M5 12h14',
    'list'  => 'M4 6h16M4 12h16M4 18h10',
];

$roleLabel = $role === 'laboran' ? 'Laboran' : 'Peminjam';
$initial   = strtoupper(substr((string) $_SESSION['nama'], 0, 1));
?>
<div
    id="sidebar-backdrop"
    class="fixed inset-0 z-30 hidden bg-ink/40 lg:hidden"
    aria-hidden="true"
></div>

<aside
    id="sidebar"
    class="fixed inset-y-0 left-0 z-40 flex w-72 shrink-0 -translate-x-full flex-col border-r
           border-line bg-teal-deep text-white transition-transform duration-200
           lg:static lg:z-auto lg:translate-x-0"
>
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
            class="-mr-2 rounded-lg p-1.5 text-white/60 transition-colors hover:bg-white/10 hover:text-white lg:hidden"
            aria-label="Tutup navigasi"
        >
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                 stroke-width="2" stroke-linecap="round" aria-hidden="true">
                <path d="M6 6l12 12M18 6L6 18"/>
            </svg>
        </button>
    </div>

    <nav class="flex-1 overflow-y-auto px-3 py-5" aria-label="Navigasi utama">
        <?php foreach ($menuGroups as $groupLabel => $items): ?>
            <p class="px-3 pb-2 pt-4 text-[11px] font-semibold text-white/45 first:pt-0">
                <?= e($groupLabel) ?>
            </p>

            <ul class="space-y-1">
                <?php foreach ($items as $key => $item): ?>
                    <?php $isActive = $activeMenu === $key; ?>
                    <li>
                        <a
                            href="<?= e(url($item['href'])) ?>"
                            <?= $isActive ? 'aria-current="page"' : '' ?>
                            class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm transition-colors
                                   <?= $isActive
                                       ? 'bg-white text-teal-deep font-semibold'
                                       : 'text-white/75 hover:bg-white/10 hover:text-white' ?>"
                        >
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none"
                                 stroke="currentColor" stroke-width="1.8"
                                 stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="<?= e($icons[$item['icon']] ?? $icons['grid']) ?>"/>
                            </svg>
                            <?= e($item['label']) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endforeach; ?>
    </nav>

    <div class="border-t border-white/10 p-3">
        <div class="flex items-center gap-3 rounded-lg bg-white/5 px-3 py-3">
            <span
                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-md bg-white font-mono
                       text-sm font-semibold text-teal-deep"
                aria-hidden="true"
            ><?= e($initial) ?></span>

            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-semibold"><?= e((string) $_SESSION['nama']) ?></p>
                <p class="truncate font-mono text-[11px] text-white/55">
                    <?= e($roleLabel) ?> (<?= e((string) $_SESSION['nrp_nip']) ?>)
                </p>
            </div>
        </div>

        <a
            href="<?= e(url('views/auth/logout.php')) ?>"
            class="mt-2 flex items-center justify-center gap-2 rounded-lg border border-white/15 px-3 py-2
                   text-sm text-white/75 transition-colors hover:border-white/35 hover:text-white"
        >
            Keluar
        </a>
    </div>
</aside>

<script>
    /* Sidebar dirender sebelum tombol toggle ada di DOM, jadi tunggu DOM siap. */
    jQuery(function ($) {
        'use strict';

        const $sidebar = $('#sidebar');
        const $backdrop = $('#sidebar-backdrop');
        const $toggle = $('#sidebar-toggle');

        function openSidebar() {
            $sidebar.removeClass('-translate-x-full');
            $backdrop.removeClass('hidden');
            $toggle.attr('aria-expanded', 'true');
        }

        function closeSidebar() {
            $sidebar.addClass('-translate-x-full');
            $backdrop.addClass('hidden');
            $toggle.attr('aria-expanded', 'false');
        }

        $toggle.on('click', openSidebar);
        $('#sidebar-close, #sidebar-backdrop').on('click', closeSidebar);

        $(document).on('keydown', function (event) {
            if (event.key === 'Escape') {
                closeSidebar();
            }
        });
    });
</script>
