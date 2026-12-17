<?php
// Bagian penutup layout halaman + fungsi notifikasi dan fungsi escape HTML untuk jQuery

if (!isset($pageLayout)) {
    $pageLayout = 'app';
}
?>
<?php if ($pageLayout === 'app'): ?>
        </main>
    </div>
<?php endif; ?>

<!-- Kotak notifikasi singkat -->
<div
    id="toast-notif"
    style="display:none;"
    class="fixed right-5 bottom-5 z-50 rounded-lg px-4 py-3 text-sm font-medium text-white shadow-lg"
></div>

<script>
// Amankan teks sebelum digabung ke HTML lewat jQuery (.append / .html)
function esc(teks) {
    if (teks === null || teks === undefined) {
        return '';
    }
    return String(teks)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function ambilPesanGagal(xhr, pesanDefault) {
    if (xhr && xhr.responseJSON && xhr.responseJSON.message) {
        return xhr.responseJSON.message;
    }
    return pesanDefault || 'Terjadi kesalahan pada server.';
}

function showToast(pesan, tipe) {
    var $kotak = $('#toast-notif');
    $kotak.removeClass('bg-green-600 bg-red-600');

    if (tipe === 'error') {
        $kotak.addClass('bg-red-600');
    } else {
        $kotak.addClass('bg-green-600');
    }

    $kotak.text(pesan).show();

    clearTimeout(window.timerToast);
    window.timerToast = setTimeout(function () {
        $kotak.hide();
    }, 3000);
}
</script>
</body>
</html>
