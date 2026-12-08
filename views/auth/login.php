<?php
declare(strict_types=1);

/**
 * views/auth/login.php
 *
 * Halaman masuk untuk kedua role. Akun yang sudah login langsung
 * diarahkan ke dashboard.
 */

require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../classes/Auth.php';

$auth = new Auth();

if ($auth->checkSession()) {
    header('Location: ' . url('index.php'));
    exit;
}

$errors = [];
$old    = ['identifier' => ''];

$flash = (string) ($_SESSION['flash'] ?? '');
unset($_SESSION['flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['identifier'] = trim((string) ($_POST['identifier'] ?? ''));
    $password          = (string) ($_POST['password'] ?? '');

    if (!$auth->verifyCsrf($_POST['csrf_token'] ?? null)) {
        $errors['form'] = 'Sesi form kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    } elseif ($old['identifier'] === '' || $password === '') {
        $errors['form'] = 'Email/NRP dan password wajib diisi.';
    } elseif (!$auth->login($old['identifier'], $password)) {
        $errors['form'] = 'Email/NRP atau password salah, atau akun sedang nonaktif.';
    } else {
        header('Location: ' . url('index.php'));
        exit;
    }
}

$pageTitle  = 'Masuk';
$pageLayout = 'auth';
require __DIR__ . '/../../includes/header.php';
?>
<main class="grid min-h-screen lg:grid-cols-[1.05fr_1fr]">
    <!-- Panel identitas: menampilkan konteks produk, bukan sekadar dekorasi. -->
    <section class="lab-grid relative hidden flex-col justify-between bg-teal-deep p-12 text-white lg:flex">
        <div>
            <p class="font-mono text-[11px] tracking-[0.2em] text-white/55">SIMLAB / KELOMPOK A</p>
            <h1 class="mt-6 max-w-md text-4xl font-extrabold leading-[1.15]">
                Satu tempat untuk meminjam ruang lab dan alat praktikum.
            </h1>
            <p class="mt-4 max-w-sm text-sm leading-relaxed text-white/70">
                Ajukan peminjaman tanpa mengisi formulir kertas, cek ketersediaan alat
                secara langsung, dan pantau status pengajuan sampai selesai.
            </p>
        </div>

        <dl class="grid max-w-md grid-cols-3 gap-6 border-t border-white/15 pt-6">
            <div>
                <dt class="text-[11px] text-white/55">Ruangan</dt>
                <dd class="mt-1 font-mono text-sm">Lab terdaftar</dd>
            </div>
            <div>
                <dt class="text-[11px] text-white/55">Alat</dt>
                <dd class="mt-1 font-mono text-sm">Stok terpantau</dd>
            </div>
            <div>
                <dt class="text-[11px] text-white/55">Status</dt>
                <dd class="mt-1 font-mono text-sm">Real-time</dd>
            </div>
        </dl>
    </section>

    <!-- Panel formulir -->
    <section class="flex items-center justify-center px-6 py-14 sm:px-10">
        <div class="w-full max-w-sm">
            <p class="font-mono text-[11px] tracking-[0.18em] text-teal">SIMLAB</p>
            <h2 class="mt-3 text-2xl font-bold">Masuk ke akun</h2>
            <p class="mt-2 text-sm text-ink/60">
                Gunakan email atau NRP/NIP yang terdaftar.
            </p>

            <?php if ($flash !== ''): ?>
                <p
                    role="status"
                    class="mt-6 rounded-lg border-l-2 border-teal bg-teal-soft px-4 py-3 text-sm text-teal-deep"
                ><?= e($flash) ?></p>
            <?php endif; ?>

            <?php if (isset($errors['form'])): ?>
                <p
                    role="alert"
                    class="mt-6 rounded-lg border-l-2 border-rose bg-rose/5 px-4 py-3 text-sm text-rose"
                ><?= e($errors['form']) ?></p>
            <?php endif; ?>

            <form method="post" class="mt-6 space-y-5" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e($auth->csrfToken()) ?>">

                <div>
                    <label for="identifier" class="block text-sm font-medium">Email atau NRP/NIP</label>
                    <input
                        id="identifier"
                        name="identifier"
                        type="text"
                        required
                        autocomplete="username"
                        value="<?= e($old['identifier']) ?>"
                        class="mt-2 w-full rounded-lg border border-line bg-white px-3.5 py-2.5 text-sm
                               placeholder:text-ink/35 focus:border-teal focus:outline-none"
                        placeholder="nama@kampus.ac.id atau C14250002"
                    >
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium">Password</label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        required
                        autocomplete="current-password"
                        class="mt-2 w-full rounded-lg border border-line bg-white px-3.5 py-2.5 text-sm
                               placeholder:text-ink/35 focus:border-teal focus:outline-none"
                        placeholder="Minimal 8 karakter"
                    >
                </div>

                <button
                    type="submit"
                    class="w-full rounded-lg bg-teal px-4 py-2.5 text-sm font-semibold text-white
                           transition-colors hover:bg-teal-deep"
                >Masuk</button>
            </form>

            <p class="mt-6 text-sm text-ink/60">
                Belum punya akun peminjam?
                <a href="<?= e(url('views/auth/register.php')) ?>" class="font-semibold text-teal underline-offset-4 hover:underline">
                    Daftar di sini
                </a>
            </p>

            <div class="mt-8 rounded-lg border border-line bg-white/60 px-4 py-3">
                <p class="font-mono text-[11px] text-ink/45">Akun demo</p>
                <p class="mt-2 font-mono text-xs leading-relaxed text-ink/70">
                    laboran@simlab.test / laboran123<br>
                    peminjam@simlab.test / peminjam123
                </p>
            </div>
        </div>
    </section>
</main>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
