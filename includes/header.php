<?php
// Bagian atas halaman: memuat Tailwind CSS CDN & jQuery CDN sesuai materi kuliah

require_once __DIR__ . '/../config/helpers.php';

if (!isset($pageTitle)) {
    $pageTitle = 'SimLab';
}
if (!isset($pageLayout)) {
    $pageLayout = 'app';
}
if (!isset($activeMenu)) {
    $activeMenu = '';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> - SimLab</title>

    <!-- Tailwind CSS v4 Play CDN & jQuery 3.7.1 CDN -->
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
</head>
<body class="min-h-screen bg-gray-100 text-gray-800">
<?php if ($pageLayout === 'app'): ?>
    <!-- Bar atas untuk tampilan HP -->
    <div class="flex items-center justify-between bg-blue-900 px-4 py-3 text-white lg:hidden">
        <span class="font-bold">SimLab</span>
        <button type="button" id="btn-toggle-sidebar" class="rounded bg-blue-800 px-3 py-1 text-sm">
            Menu
        </button>
    </div>

    <div class="flex min-h-screen flex-col lg:flex-row">
        <?php require __DIR__ . '/sidebar.php'; ?>
        <main class="flex-1 p-4 sm:p-8">
<?php endif; ?>
