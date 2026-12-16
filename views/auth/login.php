<?php
use App\Core\Helpers;

$pageTitle = 'lelang.maka.id — Masuk Portal Lelang Internal';
$loginImg = !empty($settings['login_image'])
    ? Helpers::resolveImageUrl($settings['login_image'])
    : Helpers::svgPlaceholder('MAKA Studio');

require __DIR__ . '/../partials/head.php';
?>

  <main class="min-h-screen grid grid-cols-1 lg:grid-cols-2">
    <!-- Left Half (50% width): Full-height Auto-Playing Looping Showcase Video & Editorial Caption -->
    <section aria-label="Atmosfer ruang kerja MAKA" class="relative hidden lg:flex min-h-screen items-end overflow-hidden bg-deep-blue">
      <video
        autoplay
        muted
        loop
        playsinline
        preload="auto"
        poster="<?= Helpers::e($loginImg) ?>"
        aria-label="Video showcase aset lelang internal MAKA"
        class="absolute inset-0 w-full h-full object-cover object-center"
      >
        <source src="<?= Helpers::e(Helpers::baseUrl('uploads/assets/intro-aset.mp4')) ?>" type="video/mp4">
      </video>
      <div class="absolute inset-0 bg-gradient-to-t from-deep-blue/85 via-deep-blue/35 to-transparent"></div>

      <div class="relative z-10 p-page-x pb-3xl max-w-lg flex flex-col gap-sm">
        <span class="font-label text-label-sm uppercase tracking-widest text-on-deep-blue-muted">
          LELANG.MAKA.ID • PORTAL INTERNAL KARYAWAN
        </span>
        <p class="font-display text-title-lg text-on-deep-blue text-pretty">
          Kurasi aset kantor terbaik untuk mendukung ruang kerja Anda di rumah maupun studio.
        </p>
      </div>
    </section>

    <!-- Right Half (50% width): Surface/White Login Container (NIP Only) -->
    <section aria-label="Formulir masuk karyawan" class="min-h-screen bg-white-canvas flex items-center justify-center p-2xl md:p-page-x">
      <div class="w-full max-w-md flex flex-col gap-2xl">

        <!-- Centered Geometric Circular "MAKA" Logo + Welcoming Header -->
        <header class="flex flex-col items-center text-center gap-lg">
          <img src="<?= Helpers::e(Helpers::baseUrl('uploads/assets/Logo-Maka.png')) ?>" alt="Logo MAKA" class="w-16 h-16 object-contain">
          <div class="flex flex-col gap-xs">
            <span class="font-label text-label-sm uppercase tracking-widest text-cold-blue">MAKA ASSET AUCTION</span>
            <h1 class="font-headline text-headline-lg text-on-white-canvas">
              Portal Lelang Internal
            </h1>
            <p class="font-body text-body-lg text-gray-caption">
              Masuk menggunakan Nomor Induk Pegawai (NIP) Anda.
            </p>
          </div>
        </header>

        <?php if (!empty($error)): ?>
          <div role="alert" class="px-lg py-md rounded bg-urgent-tint border border-urgent/30 text-on-urgent-tint font-body text-body-md flex items-center gap-sm">
            <span class="material-symbols-outlined text-title-lg shrink-0" aria-hidden="true">error</span>
            <span><?= Helpers::e($error) ?></span>
          </div>
        <?php endif; ?>

        <!-- Clean Login Form (NIP Only — No PIN Verification) -->
        <form id="login-form" method="POST" action="<?= Helpers::e(Helpers::baseUrl('/login')) ?>" class="flex flex-col gap-lg">
          <input type="hidden" name="_csrf" value="<?= Helpers::e(Helpers::csrfToken()) ?>">

          <label class="flex flex-col gap-xs">
            <span class="font-label text-label-md text-on-white-canvas">Nomor Induk Pegawai (NIP)</span>
            <div class="relative flex items-center">
              <span aria-hidden="true" class="material-symbols-outlined absolute left-md text-gray-caption text-title-lg pointer-events-none">badge</span>
              <input
                id="nip-input"
                name="nip"
                type="text"
                autocomplete="username"
                value="<?= Helpers::e($oldNip ?? '') ?>"
                placeholder="Contoh: 20240819"
                required
                autofocus
                class="w-full pl-3xl pr-lg py-md rounded bg-surface border border-border-subtle font-body text-body-lg text-on-surface placeholder:text-gray-caption tabular-nums focus:border-cold-blue focus:ring-1 focus:ring-cold-blue"
              >
            </div>
          </label>

          <button type="submit" class="w-full mt-sm inline-flex items-center justify-center gap-sm px-xl py-lg rounded bg-ink text-on-ink hover:bg-cold-blue hover:text-on-cold-blue transition-colors duration-state-change ease-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cold-blue focus-visible:ring-offset-2">
            <span class="font-label text-label-lg">Masuk dengan NIP</span>
          </button>
        </form>

        <!-- Subtle Footer Note -->
        <footer class="pt-md border-t border-border-subtle flex flex-col gap-sm text-center">
          <p class="font-body text-body-md text-gray-caption text-pretty">
            Profil karyawan Anda akan dimuat secara otomatis setelah login.
          </p>
          <a href="<?= Helpers::e(Helpers::baseUrl('/admin/login')) ?>" class="font-label text-label-md text-cold-blue hover:underline">
            Masuk sebagai Admin Asset Ops →
          </a>
        </footer>

      </div>
    </section>
  </main>

</body>
</html>
