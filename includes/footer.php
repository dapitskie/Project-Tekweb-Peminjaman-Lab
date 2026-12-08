<?php
/**
 * includes/footer.php
 *
 * Penutup layout yang dibuka oleh header.php,
 * ditambah notifikasi kecil (toast) dan fungsi showToast().
 */

if (!isset($pageLayout)) {
    $pageLayout = 'app';
}
?>
<?php if ($pageLayout === 'app'): ?>
    </div>
</div>
<?php endif; ?>

<!-- Notifikasi kecil di bawah layar -->
<div
    id="toast"
    role="status"
    aria-live="polite"
    class="pointer-events-none fixed bottom-6 left-1/2 z-50 hidden -translate-x-1/2
           rounded-lg border bg-ink px-4 py-3 text-sm text-white shadow-lg"
></div>

<script>
    /**
     * Menampilkan pesan singkat.
     * Contoh: showToast('Data tersimpan', 'ok');
     */
    function showToast(message, type) {
        const toast = $('#toast');

        toast.removeClass('hidden border-teal border-rose');
        toast.addClass(type === 'error' ? 'border-rose' : 'border-teal');
        toast.text(message);

        // Hilangkan lagi setelah 3 detik.
        clearTimeout(window.toastTimer);
        window.toastTimer = setTimeout(function () {
            toast.addClass('hidden');
        }, 3000);
    }
</script>
</body>
</html>
