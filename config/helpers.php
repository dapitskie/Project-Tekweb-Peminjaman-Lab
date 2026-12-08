<?php
declare(strict_types=1);

/**
 * config/helpers.php
 *
 * Helper kecil yang dipakai bersama oleh halaman dan template:
 * - APP_BASE : prefix URL proyek (mendukung deploy di root maupun subfolder)
 * - url()    : membentuk URL absolut dari path relatif terhadap akar proyek
 * - e()      : escape teks untuk output HTML
 */

if (!defined('APP_BASE')) {
    $projectRoot  = realpath(dirname(__DIR__));
    $documentRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');

    $base = '';

    if ($projectRoot !== false && $documentRoot !== false) {
        // Samakan separator & abaikan perbedaan huruf besar/kecil (Windows).
        $projectRoot  = rtrim(str_replace('\\', '/', $projectRoot), '/');
        $documentRoot = rtrim(str_replace('\\', '/', $documentRoot), '/');

        if ($documentRoot !== '' && stripos($projectRoot, $documentRoot) === 0) {
            $base = substr($projectRoot, strlen($documentRoot));
        }
    }

    define('APP_BASE', rtrim($base, '/'));
}

if (!function_exists('url')) {
    /**
     * Membentuk URL absolut terhadap akar proyek.
     */
    function url(string $path = ''): string
    {
        return APP_BASE . '/' . ltrim($path, '/');
    }
}

if (!function_exists('e')) {
    /**
     * Meng-escape teks agar aman ditampilkan di HTML.
     */
    function e(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
