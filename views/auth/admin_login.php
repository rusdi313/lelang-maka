<?php
use App\Core\Helpers;

$pageTitle = 'lelang.maka.id — Masuk Admin Panel';
require __DIR__ . '/../partials/head.php';

$officeBgPath = !empty($settings['hero_image'])
    ? (string) $settings['hero_image']
    : 'uploads/cms/hero_maka_studio.jpg';
$officeBgUrl = Helpers::resolveImageUrl($officeBgPath);
?>

  <main class="relative min-h-screen flex items-center justify-center p-2xl overflow-hidden bg-[#1E1E1D]">
    <!-- Office Background Image (50% Blur) -->
    <img
      src="<?= Helpers::e($officeBgUrl) ?>"
      alt="Kantor MAKA"
      aria-hidden="true"
      class="absolute inset-0 w-full h-full object-cover scale-105 blur-[12px] opacity-75 pointer-events-none select-none"
    >
    <div class="absolute inset-0 bg-[#1E1E1D]/45 pointer-events-none" aria-hidden="true"></div>

    <div class="relative z-10 w-full max-w-md bg-white/95 backdrop-blur-sm border border-white/25 rounded-xl p-2xl md:p-3xl shadow-2xl flex flex-col gap-xl">

      <header class="flex flex-col items-center text-center gap-md">
        <div class="w-14 h-14 rounded-full bg-cold-blue text-on-cold-blue flex items-center justify-center shadow-sm">
          <span class="material-symbols-outlined text-headline-md" aria-hidden="true">admin_panel_settings</span>
        </div>
        <div class="flex flex-col gap-xs">
          <span class="font-label text-label-sm uppercase tracking-widest text-cold-blue">MAKA ASSET OPS</span>
          <h1 class="font-headline text-headline-md text-on-surface">Login Administrator</h1>
          <p class="font-body text-body-md text-gray-caption">
            Masuk untuk mengelola aset lelang, CMS, dan laporan pemenang.
          </p>
        </div>
      </header>

      <?php if (!empty($error)): ?>
        <div role="alert" class="px-lg py-md rounded bg-urgent-tint border border-urgent/30 text-on-urgent-tint font-body text-body-md flex items-center gap-sm">
          <span class="material-symbols-outlined text-title-lg shrink-0" aria-hidden="true">error</span>
          <span><?= Helpers::e($error) ?></span>
        </div>
      <?php endif; ?>

      <form method="POST" action="<?= Helpers::e(Helpers::baseUrl('/admin/login')) ?>" class="flex flex-col gap-lg">
        <input type="hidden" name="_csrf" value="<?= Helpers::e(Helpers::csrfToken()) ?>">

        <label class="flex flex-col gap-xs">
          <span class="font-label text-label-md text-on-surface">Username / Email Admin</span>
          <div class="relative flex items-center">
            <span aria-hidden="true" class="material-symbols-outlined absolute left-md text-gray-caption text-title-lg pointer-events-none">person</span>
            <input
              name="identifier"
              type="text"
              autocomplete="username"
              value="<?= Helpers::e($oldIdentifier ?? '') ?>"
              placeholder="admin@maka.id atau ADMIN001"
              required
              <?= $rateBlocked ? 'disabled' : '' ?>
              class="w-full pl-3xl pr-lg py-md rounded bg-surface border border-border-subtle font-body text-body-lg text-on-surface placeholder:text-gray-caption focus:border-cold-blue focus:ring-1 focus:ring-cold-blue disabled:opacity-60"
            >
          </div>
        </label>

        <label class="flex flex-col gap-xs">
          <span class="font-label text-label-md text-on-surface">Password</span>
          <div class="relative flex items-center">
            <span aria-hidden="true" class="material-symbols-outlined absolute left-md text-gray-caption text-title-lg pointer-events-none">lock</span>
            <input
              id="admin-password"
              name="password"
              type="password"
              autocomplete="current-password"
              placeholder="••••••••"
              required
              <?= $rateBlocked ? 'disabled' : '' ?>
              class="w-full pl-3xl pr-3xl py-md rounded bg-surface border border-border-subtle font-body text-body-lg text-on-surface placeholder:text-gray-caption focus:border-cold-blue focus:ring-1 focus:ring-cold-blue disabled:opacity-60"
            >
            <button id="toggle-admin-pw" type="button" aria-label="Tampilkan password" class="absolute right-md text-gray-caption hover:text-ink">
              <span id="toggle-admin-pw-icon" class="material-symbols-outlined text-title-lg" aria-hidden="true">visibility</span>
            </button>
          </div>
        </label>

        <button
          type="submit"
          <?= $rateBlocked ? 'disabled' : '' ?>
          class="w-full mt-xs inline-flex items-center justify-center gap-sm px-xl py-lg rounded bg-ink text-on-ink hover:bg-cold-blue hover:text-on-cold-blue transition-colors duration-state-change disabled:opacity-50"
        >
          <span class="font-label text-label-lg">Masuk Admin Panel</span>
        </button>
      </form>

      <footer class="pt-md border-t border-border-subtle text-center">
        <a href="<?= Helpers::e(Helpers::baseUrl('/login')) ?>" class="font-label text-label-md text-cold-blue hover:underline">
          ← Kembali ke Login Karyawan (NIP)
        </a>
      </footer>
    </div>
  </main>

  <script>
    const pwInput = document.getElementById('admin-password');
    const toggleBtn = document.getElementById('toggle-admin-pw');
    const toggleIcon = document.getElementById('toggle-admin-pw-icon');
    toggleBtn?.addEventListener('click', () => {
      const isPw = pwInput.type === 'password';
      pwInput.type = isPw ? 'text' : 'password';
      toggleIcon.textContent = isPw ? 'visibility_off' : 'visibility';
    });
  </script>

</body>
</html>
