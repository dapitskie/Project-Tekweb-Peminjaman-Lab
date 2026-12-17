<?php
// Fungsi bantu yang dipakai bersama di halaman view dan file AJAX

function baseUrl()
{
    $folderProyek = str_replace('\\', '/', realpath(dirname(__DIR__)));
    $folderWeb    = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));

    if ($folderWeb !== '' && strpos($folderProyek, $folderWeb) === 0) {
        return substr($folderProyek, strlen($folderWeb));
    }

    return '';
}

function url($path = '')
{
    return baseUrl() . '/' . ltrim($path, '/');
}

// Amankan teks sebelum dicetak ke HTML supaya terhindar dari XSS
function e($text)
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

// Baca satu input string dari $_GET atau $_POST (kalau dikirim array dianggap kosong)
function bacaInput($sumber, $nama)
{
    if (isset($sumber[$nama]) && is_string($sumber[$nama])) {
        return trim($sumber[$nama]);
    }

    return '';
}

// Kirim response JSON standar untuk endpoint AJAX
function kirimJson($success, $message, $data = null, $kodeStatus = 200)
{
    http_response_code($kodeStatus);
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data'    => $data,
    ]);
    exit;
}
