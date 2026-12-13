// Fungsi bantu yang dipakai kedua halaman peminjaman.

// Mengamankan teks sebelum dimasukkan ke HTML.
function esc(text) {
    return String(text === null || text === undefined ? '' : text)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function pesanGagal(xhr) {
    return xhr.responseJSON ? xhr.responseJSON.message : 'Terjadi kesalahan. Coba lagi.';
}

// Menampilkan pesan gagal sebagai notifikasi.
function gagal(xhr) {
    showToast(pesanGagal(xhr), 'error');
}
