<?php
use App\Core\Helpers;

$pageTitle = '404 — Halaman Tidak Ditemukan | lelang.maka.id';
require __DIR__ . '/../partials/head.php';
?>
  <main class="min-h-screen flex items-center justify-center p-2xl bg-surface">
    <div class="max-w-md w-full bg-surface-elevated border border-border-subtle rounded-lg p-3xl text-center flex flex-col items-center gap-lg">
      <span class="material-symbols-outlined text-display-lg text-cold-blue" aria-hidden="true">inventory_2</span>
      <h1 class="font-headline text-headline-lg text-on-surface">Aset atau Halaman Tidak Ditemukan</h1>
      <p class="font-body text-body-md text-gray-caption">
        Item lelang yang Anda cari mungkin sudah dihapus atau tautan tidak valid.
      </p>
      <a href="<?= Helpers::e(Helpers::baseUrl('/')) ?>" class="inline-flex items-center gap-sm px-xl py-md rounded bg-ink text-on-ink hover:bg-cold-blue hover:text-on-cold-blue font-label text-label-lg transition-colors">
        Kembali ke Katalog Lelang
      </a>
    </div>
  </main>
</body>
</html>
