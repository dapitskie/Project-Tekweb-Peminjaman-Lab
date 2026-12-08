<?php
/**
 * views/auth/register.php
 *
 * Halaman daftar akun peminjam.
 * Akun laboran tidak dibuat di sini, tapi lewat menu Kelola user.
 */

require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../classes/Auth.php';

$auth = new Auth();

if ($auth->checkSession()) {
    header('Location: ' . url('index.php'));
    exit;
}

$error = '';

// Isi kolom disimpan supaya tidak hilang kalau pendaftaran gagal.
$nrpNip = '';
$nama   = '';
$email  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nrpNip = trim($_POST['nrp_nip'] ?? '');
    $nama   = trim($_POST['nama'] ?? '');
    $email  = trim($_POST['email'] ?? '');

    $password        = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';

    if (!$auth->verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Sesi form kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    } elseif ($nrpNip === '' || $nama === '' || $email === '' || $password === '') {
        $error = 'Semua kolom wajib diisi.';
    } elseif ($password !== $passwordConfirm) {
        $error = 'Konfirmasi password tidak sama.';
    } else {
        try {
            if (!$auth->register([
                'nrp_nip'  => $nrpNip,
                'nama'     => $nama,
                'email'    => $email,
                'password' => $password,
            ])) {
                $error = 'Email atau NRP/NIP sudah terdaftar. Gunakan data lain.';
            } else {
                $_SESSION['flash'] = 'Akun berhasil dibuat. Silakan masuk.';
                header('Location: ' . url('views/auth/login.php'));
                exit;
            }
        } catch (InvalidArgumentException $e) {
            // Pesan dari class User, misalnya email tidak valid.
            $error = $e->getMessage();
        }
    }
}

$pageTitle  = 'Daftar akun peminjam';
$pageLayout = 'auth';
require __DIR__ . '/../../includes/header.php';
?>
<main class="mx-auto flex min-h-screen max-w-5xl flex-col justify-center px-6 py-14">
    <div class="grid gap-12 lg:grid-cols-[0.9fr_1fr] lg:gap-20">
        <!-- Penjelasan singkat -->
        <div class="lg:pt-6">
            <p class="font-mono text-[11px] tracking-[0.18em] text-teal">SIMLAB</p>
            <h1 class="mt-3 text-3xl font-extrabold leading-tight">Daftar akun peminjam</h1>
            <p class="mt-4 max-w-sm text-sm leading-relaxed text-ink/65">
                Akun ini dipakai untuk mengajukan peminjaman ruangan dan alat.
                Setelah terdaftar, kamu bisa langsung masuk dan menyusun keranjang peminjaman.
            </p>

            <ul class="mt-8 space-y-3 border-t border-line pt-6 text-sm text-ink/70">
                <li class="flex gap-3">
                    <span class="font-mono text-teal">01</span>
                    Isi data diri sesuai kartu identitas kampus.
                </li>
                <li class="flex gap-3">
                    <span class="font-mono text-teal">02</span>
                    Gunakan password minimal 8 karakter.
                </li>
                <li class="flex gap-3">
                    <span class="font-mono text-teal">03</span>
                    Masuk dan ajukan peminjaman pertama.
                </li>
            </ul>
        </div>

        <!-- Form pendaftaran -->
        <div class="rounded-xl border border-line bg-white p-6 sm:p-8">
            <?php if ($error !== ''): ?>
                <p class="mb-6 rounded-lg border-l-2 border-rose bg-rose/5 px-4 py-3 text-sm text-rose">
                    <?= e($error) ?>
                </p>
            <?php endif; ?>

            <form method="post" class="space-y-5">
                <input type="hidden" name="csrf_token" value="<?= e($auth->csrfToken()) ?>">

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="nrp_nip" class="block text-sm font-medium">NRP / NIP</label>
                        <input
                            id="nrp_nip"
                            name="nrp_nip"
                            type="text"
                            required
                            value="<?= e($nrpNip) ?>"
                            placeholder="C14250002"
                            class="mt-2 w-full rounded-lg border border-line bg-white px-3.5 py-2.5 font-mono
                                   text-sm placeholder:font-sans placeholder:text-ink/35
                                   focus:border-teal focus:outline-none"
                        >
                    </div>

                    <div>
                        <label for="nama" class="block text-sm font-medium">Nama lengkap</label>
                        <input
                            id="nama"
                            name="nama"
                            type="text"
                            required
                            value="<?= e($nama) ?>"
                            placeholder="Nama sesuai kartu"
                            class="mt-2 w-full rounded-lg border border-line bg-white px-3.5 py-2.5 text-sm
                                   placeholder:text-ink/35 focus:border-teal focus:outline-none"
                        >
                    </div>
                </div>

                <div>
                    <label for="email" class="block text-sm font-medium">Email</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        required
                        value="<?= e($email) ?>"
                        placeholder="nama@kampus.ac.id"
                        class="mt-2 w-full rounded-lg border border-line bg-white px-3.5 py-2.5 text-sm
                               placeholder:text-ink/35 focus:border-teal focus:outline-none"
                    >
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="password" class="block text-sm font-medium">Password</label>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            required
                            placeholder="Minimal 8 karakter"
                            class="mt-2 w-full rounded-lg border border-line bg-white px-3.5 py-2.5 text-sm
                                   placeholder:text-ink/35 focus:border-teal focus:outline-none"
                        >
                    </div>

                    <div>
                        <label for="password_confirm" class="block text-sm font-medium">Ulangi password</label>
                        <input
                            id="password_confirm"
                            name="password_confirm"
                            type="password"
                            required
                            placeholder="Ketik ulang password"
                            class="mt-2 w-full rounded-lg border border-line bg-white px-3.5 py-2.5 text-sm
                                   placeholder:text-ink/35 focus:border-teal focus:outline-none"
                        >
                    </div>
                </div>

                <button
                    type="submit"
                    class="w-full rounded-lg bg-teal px-4 py-2.5 text-sm font-semibold text-white
                           hover:bg-teal-deep"
                >Buat akun</button>
            </form>

            <p class="mt-6 text-sm text-ink/60">
                Sudah punya akun?
                <a href="<?= e(url('views/auth/login.php')) ?>" class="font-semibold text-teal hover:underline">
                    Masuk di sini
                </a>
            </p>
        </div>
    </div>
</main>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
