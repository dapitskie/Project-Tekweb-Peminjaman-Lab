<?php
declare(strict_types=1);

/**
 * includes/footer.php
 *
 * Menutup struktur layout yang dibuka oleh includes/header.php dan
 * memuat skrip bersama (notifikasi ringan).
 */

if (!isset($pageLayout)) {
    $pageLayout = 'app';
}
?>
<?php if ($pageLayout === 'app'): ?>
    </div>
</div>
<?php endif; ?>

<div
    id="toast"
    role="status"
    aria-live="polite"
    class="pointer-events-none fixed bottom-6 left-1/2 z-50 hidden -translate-x-1/2 items-center gap-2
           rounded-lg border border-line bg-ink px-4 py-3 text-sm text-white shadow-lg"
></div>

<script>
    /**
     * Menampilkan notifikasi singkat di bagian bawah layar.
     *
     * @param {string} message
     * @param {'ok'|'error'} type
     */
    window.showToast = function (message, type) {
        const $toast = $('#toast');
        const accent = type === 'error' ? 'border-rose' : 'border-teal';

        $toast
            .removeClass('hidden flex border-rose border-teal')
            .addClass('flex ' + accent)
            .text(message);

        clearTimeout(window.__toastTimer);
        window.__toastTimer = setTimeout(function () {
            $toast.addClass('hidden').removeClass('flex');
        }, 3200);
    };
</script>
</body>
</html>
