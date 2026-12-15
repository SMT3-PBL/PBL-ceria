<?php
require_once __DIR__ . '/../../includes/init.php';
$pageTitle = 'Masuk';
$role      = 'login';
$active    = '';

// Pesan dari login_process.php (tampil sekali, lalu dihapus)
$errorLogin = (string)($_SESSION['pesan'] ?? '');
$emailLama  = (string)($_SESSION['login_email'] ?? '');
unset($_SESSION['pesan'], $_SESSION['login_email']);

require __DIR__ . '/../../includes/header.php';
?>
<main class="mx-auto flex min-h-screen w-full max-w-md flex-col justify-center px-4 py-10">
  <div class="mb-6 flex items-center justify-center gap-3">
    <span class="grid size-10 place-items-center rounded-xl bg-primary text-white"><svg class="size-5"
        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
        stroke-linejoin="round" aria-hidden="true">
        <path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2" />
        <path d="M7 2v20" />
        <path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7" />
      </svg></span>
    <span class="text-xl font-extrabold tracking-tight">Food Court</span>
  </div>

  <section class="rounded-2xl bg-white p-4 shadow-[0_2px_12px_rgba(11,28,48,0.06)] ring-1 ring-line/60 sm:p-6 sm:!p-8">
    <!-- Keterangan Hak Akses Login -->
    <div class="mb-6 text-center">
      <h1 class="text-lg font-bold text-ink">Halaman Login</h1>
      <p class="mt-1 text-sm text-muted">Halaman ini khusus untuk <span class="font-semibold text-ink">Penjual</span> dan <span class="font-semibold text-ink">Admin</span>.</p>
    </div>
    <?php if ($errorLogin !== ''): ?>
    <div role="alert"
      class="mb-4 flex items-start gap-2 rounded-lg border border-danger/30 bg-danger-soft px-3 py-2.5 text-sm font-medium text-danger">
      <svg class="mt-0.5 size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <circle cx="12" cy="12" r="10" />
        <path d="M12 8v4" />
        <path d="M12 16h.01" />
      </svg>
      <span><?= e($errorLogin) ?></span>
    </div>
    <?php endif; ?>

    <form id="formLogin" action="handlers/login_process.php" method="post" class="space-y-4">

      <!--Input Email-->
      <p><label for="email" class="mb-1.5 block text-sm font-semibold text-ink">Email</label>
        <input type="email" id="email" name="email" required autocomplete="username" placeholder="nama@email.com"
          value="<?= e($emailLama) ?>" <?= $errorLogin !== '' ? '' : 'autofocus' ?>
          class="h-11 w-full rounded-lg border border-outline bg-white px-3 text-base text-ink placeholder:text-muted/60 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
      </p>

      <!-- Input Password-->
      <p><label for="password" class="mb-1.5 block text-sm font-semibold text-ink">Kata Sandi</label>
        <span class="relative block">
          <input type="password" id="password" name="password" required autocomplete="current-password"
            <?= $errorLogin !== '' ? 'autofocus' : '' ?>
            class="h-11 w-full rounded-lg border border-outline bg-white px-3 text-base text-ink placeholder:text-muted/60 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 pr-12">
          <button type="button" id="lihat" data-toggle-password="#password" aria-label="Tampilkan kata sandi"
            aria-pressed="false"
            class="absolute right-1 top-1/2 grid size-9 -translate-y-1/2 place-items-center rounded-lg text-muted hover:bg-soft">
            <!-- Ikon mata (sandi tersembunyi) -->
            <svg data-ikon="tampil" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"
              stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z" />
              <circle cx="12" cy="12" r="3" />
            </svg>
            <!-- Ikon mata dicoret (sandi terlihat) -->
            <svg data-ikon="sembunyi" class="size-5" hidden viewBox="0 0 24 24" fill="none" stroke="currentColor"
              stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24" />
              <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68" />
              <path d="M6.61 6.61A13.53 13.53 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61" />
              <path d="m2 2 20 20" />
            </svg>
          </button>
        </span>
      </p>

      <button type="submit"
        class="inline-flex h-11 items-center justify-center gap-2 rounded-lg bg-primary px-5 text-sm font-semibold text-white transition hover:bg-primary-dark focus:outline-none focus:ring-2 focus:ring-primary/40 focus:ring-offset-2 h-12 w-full">Masuk</button>
    </form>
    <!-- Tombol Kembali ke Dashboard -->
    <div class="mt-4 border-t border-line/60 pt-4">
      <a href="<?= e(url('index.php')) ?>" class="inline-flex h-11 w-full items-center justify-center gap-2 rounded-lg border border-outline bg-white px-5 text-sm font-semibold text-muted transition hover:bg-soft hover:text-ink">
        <span aria-hidden="true">←</span> Kembali ke Halaman Awal
      </a>
    </div>
  </section>
</main>

<script>
// Tombol mata: tampilkan / sembunyikan kata sandi
document.querySelectorAll('[data-toggle-password]').forEach(btn => {
  const input = document.querySelector(btn.dataset.togglePassword);
  if (!input) return;
  btn.addEventListener('click', () => {
    const tampil = input.type === 'password';
    input.type = tampil ? 'text' : 'password';
    btn.setAttribute('aria-pressed', tampil);
    btn.setAttribute('aria-label', tampil ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
    btn.querySelector('[data-ikon="tampil"]').hidden = tampil;
    btn.querySelector('[data-ikon="sembunyi"]').hidden = !tampil;
    input.focus();
  });
});
</script>
</body>

</html>