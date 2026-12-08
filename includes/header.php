<?php
declare(strict_types=1);

/**
 * includes/header.php
 *
 * Template kepala halaman: memuat Tailwind CSS (CDN), jQuery (CDN),
 * font, serta token desain SimLab. Setiap halaman menyetel variabel
 * berikut sebelum meng-include file ini:
 *   $pageTitle  : judul halaman (string)
 *   $activeMenu : kunci menu sidebar yang sedang aktif (string)
 *   $pageLayout : 'app' (default, dengan sidebar) atau 'auth'
 */

require_once __DIR__ . '/../config/helpers.php';

if (!isset($pageTitle)) {
    $pageTitle = 'SimLab';
}

$pageLayout = $pageLayout ?? 'app';
$activeMenu = $activeMenu ?? '';
?>
<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | SimLab</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >

    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        ink: '#0F201C',
                        teal: {
                            DEFAULT: '#0E5C4B',
                            deep: '#0A3F34',
                            soft: '#E4EDE9',
                        },
                        paper: '#F3F5F1',
                        line: '#D9E1DA',
                        amber: '#B4761B',
                        rose: '#A63D40',
                    },
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif'],
                        mono: ['"IBM Plex Mono"', 'ui-monospace', 'monospace'],
                    },
                },
            },
        };
    </script>

    <style>
        /* Motif garis buku laboratorium sebagai latar halaman autentikasi. */
        .lab-grid {
            background-image:
                linear-gradient(to right, rgba(255, 255, 255, .07) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(255, 255, 255, .07) 1px, transparent 1px);
            background-size: 28px 28px;
        }

        :focus-visible {
            outline: 2px solid #0E5C4B;
            outline-offset: 2px;
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: .001ms !important;
                transition-duration: .001ms !important;
            }
        }
    </style>
</head>
<body class="h-full bg-paper font-sans text-ink antialiased">
<?php if ($pageLayout === 'app'): ?>
<div class="flex min-h-full">
    <?php require __DIR__ . '/sidebar.php'; ?>
    <div class="flex min-w-0 flex-1 flex-col">
        <div class="flex items-center gap-3 border-b border-line bg-white px-4 py-3 lg:hidden">
            <button
                type="button"
                id="sidebar-toggle"
                class="-ml-2 rounded-lg p-2 text-ink/70 transition-colors hover:bg-paper hover:text-ink"
                aria-controls="sidebar"
                aria-expanded="false"
                aria-label="Buka navigasi"
            >
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                     stroke-width="2" stroke-linecap="round" aria-hidden="true">
                    <path d="M4 7h16M4 12h16M4 17h16"/>
                </svg>
            </button>
            <span class="font-mono text-[11px] tracking-[0.18em] text-teal">SIMLAB</span>
        </div>
<?php endif; ?>
