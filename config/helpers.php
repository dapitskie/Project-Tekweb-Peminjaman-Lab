<?php
/**
 * config/helpers.php
 *
 * Kumpulan fungsi kecil yang dipakai di banyak halaman:
 *   url() -> membuat alamat lengkap menuju file di dalam proyek
 *   e()   -> mengamankan teks sebelum ditampilkan di HTML
 */

/**
 * Menghitung alamat dasar proyek.
 * Contoh hasil: "" (kalau proyek ada di htdocs) atau "/tugas_final_uas".
 * Dengan begitu url() tetap benar walau proyek ditaruh di dalam subfolder.
 */
function baseUrl()
{
    $folderProyek = str_replace('\\', '/', realpath(dirname(__DIR__)));
    $folderWeb    = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));

    // Kalau proyek berada di dalam folder web, ambil selisihnya.
    if ($folderWeb !== '' && strpos($folderProyek, $folderWeb) === 0) {
        return substr($folderProyek, strlen($folderWeb));
    }

    return '';
}

/**
 * Membuat alamat menuju file di dalam proyek.
 * Contoh: url('views/auth/login.php')
 */
function url($path = '')
{
    return baseUrl() . '/' . ltrim($path, '/');
}

/**
 * Mengubah karakter khusus HTML menjadi aman.
 * Selalu pakai fungsi ini saat menampilkan data dari database
 * atau dari input user, supaya tidak bisa menyisipkan HTML/script.
 */
function e($text)
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}
