<?php
/**
 * index.php
 *
 * Beranda setelah login. Isinya menyesuaikan role:
 * laboran melihat ringkasan jumlah akun dan tombol menuju Kelola user,
 * peminjam melihat informasi bahwa fitur peminjaman menyusul.
 */

require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/classes/Auth.php';
require_once __DIR__ . '/classes/User.php';

$auth = new Auth();

if (!$auth->checkSession()) {
    header('Location: ' . url('views/auth/login.php'));
    exit;
}

$role      = $_SESSION['role'];
$roleLabel = $role === 'laboran' ? 'Laboran' : 'Peminjam';

// Jumlah user hanya dihitung untuk laboran.
$totalUsers = 0;

if ($role === 'laboran') {
    $totalUsers = count((new User())->getAllUsers());
}

$pageTitle  = 'Beranda';
$pageLayout = 'app';
$activeMenu = 'home';
require __DIR__ . '/includes/header.php';
?>
<div class="mx-auto w-full max-w-5xl px-6 py-10 sm:px-10">
    <header>
        <h1 class="text-3xl font-extrabold tracking-tight">
            Selamat datang, <?= e($_SESSION['nama']) ?>.
        </h1>

        <?php if ($role === 'laboran'): ?>
            <p class="mt-2 max-w-xl text-sm leading-relaxed text-ink/60">
                Kamu masuk sebagai laboran. Kelola akun pengguna dan siapkan data
                laboratorium untuk peminjaman.
            </p>
        <?php else: ?>
            <p class="mt-2 max-w-xl text-sm leading-relaxed text-ink/60">
                Kamu masuk sebagai peminjam. Pantau akunmu di sini; fitur pengajuan
                peminjaman disiapkan pada tahap berikutnya.
            </p>
        <?php endif; ?>
    </header>

    <div class="mt-8 grid gap-5 lg:grid-cols-[1.35fr_1fr]">
        <!-- Kartu utama sesuai role -->
        <section class="rounded-xl border border-line bg-white p-6 sm:p-8">
            <?php if ($role === 'laboran'): ?>
                <p class="font-mono text-[11px] text-ink/45">Manajemen akses</p>
                <h2 class="mt-2 text-xl font-bold">Kelola akun pengguna</h2>
                <p class="mt-2 text-sm leading-relaxed text-ink/65">
                    Tambah akun laboran atau peminjam, ubah role, dan atur status akses.
                    Perubahan langsung berlaku pada login berikutnya.
                </p>

                <div class="mt-6 flex flex-wrap items-end gap-6 border-t border-line pt-6">
                    <div>
                        <span class="font-mono text-3xl font-semibold"><?= e($totalUsers) ?></span>
                        <p class="mt-1 text-xs text-ink/50">Akun terdaftar</p>
                    </div>

                    <a
                        href="<?= e(url('views/users/index.php')) ?>"
                        class="ml-auto rounded-lg bg-teal px-4 py-2.5 text-sm font-semibold text-white
                               hover:bg-teal-deep"
                    >Buka kelola user</a>
                </div>
            <?php else: ?>
                <p class="font-mono text-[11px] text-ink/45">Peminjaman</p>
                <h2 class="mt-2 text-xl font-bold">Pengajuan peminjaman</h2>
                <p class="mt-2 text-sm leading-relaxed text-ink/65">
                    Katalog ruangan, daftar alat, keranjang peminjaman, dan riwayat
                    pengajuan akan tersedia pada tahap transaksi. Untuk sekarang,
                    akunmu sudah siap dipakai.
                </p>

                <div class="mt-6 grid grid-cols-3 gap-4 border-t border-line pt-6">
                    <div>
                        <p class="font-mono text-[11px] text-ink/45">Ruang</p>
                        <p class="mt-1 text-sm font-medium">Segera</p>
                    </div>
                    <div>
                        <p class="font-mono text-[11px] text-ink/45">Alat</p>
                        <p class="mt-1 text-sm font-medium">Segera</p>
                    </div>
                    <div>
                        <p class="font-mono text-[11px] text-ink/45">Riwayat</p>
                        <p class="mt-1 text-sm font-medium">Segera</p>
                    </div>
                </div>
            <?php endif; ?>
        </section>

        <!-- Kartu data akun -->
        <aside class="rounded-xl border border-line bg-white p-6">
            <div class="flex items-center gap-3 border-b border-line pb-4">
                <span
                    class="flex h-11 w-11 items-center justify-center rounded-md bg-teal-soft
                           font-mono text-base font-semibold text-teal-deep"
                ><?= e(strtoupper(substr($_SESSION['nama'], 0, 1))) ?></span>

                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold"><?= e($_SESSION['nama']) ?></p>
                    <p class="text-xs text-ink/50">Akun aktif</p>
                </div>
            </div>

            <dl class="mt-4 space-y-3 text-sm">
                <div class="flex items-center justify-between gap-4">
                    <dt class="text-ink/50">NRP / NIP</dt>
                    <dd class="font-mono"><?= e($_SESSION['nrp_nip']) ?></dd>
                </div>
                <div class="flex items-center justify-between gap-4">
                    <dt class="text-ink/50">Email</dt>
                    <dd class="truncate text-right"><?= e($_SESSION['email']) ?></dd>
                </div>
                <div class="flex items-center justify-between gap-4">
                    <dt class="text-ink/50">Role</dt>
                    <dd>
                        <span class="rounded-full bg-teal-soft px-2.5 py-0.5 text-xs font-semibold text-teal-deep">
                            <?= e($roleLabel) ?>
                        </span>
                    </dd>
                </div>
            </dl>

            <a
                href="<?= e(url('views/auth/logout.php')) ?>"
                class="mt-6 block rounded-lg border border-line px-4 py-2.5 text-center text-sm
                       font-medium text-ink/70 hover:border-ink/30 hover:text-ink"
            >Keluar dari akun</a>
        </aside>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
