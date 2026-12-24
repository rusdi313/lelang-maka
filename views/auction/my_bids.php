<?php
use App\Core\Helpers;

$pageTitle = 'lelang.maka.id — Keranjang Bid Saya';
require __DIR__ . '/../partials/head.php';

$activeNav = '';
$isHomePage = false;
require __DIR__ . '/../partials/user_navbar.php';
require __DIR__ . '/../partials/bid_cart_drawer.php';
?>

  <main class="w-full bg-surface py-2xl lg:py-3xl min-h-[75vh]">
    <div class="max-w-[1440px] mx-auto px-lg md:px-2xl lg:px-page-x">
      <div class="flex flex-wrap items-end justify-between gap-md mb-2xl pb-lg border-b border-border-subtle">
        <div class="flex flex-col gap-xs">
          <nav aria-label="Breadcrumb" class="flex items-center gap-xs text-gray-caption font-label text-label-md mb-xs">
            <a href="<?= Helpers::e(Helpers::baseUrl('/')) ?>" class="text-cold-blue hover:underline">Beranda</a>
            <span class="material-symbols-outlined text-label-lg" aria-hidden="true">chevron_right</span>
            <span class="text-on-surface">Bid Saya</span>
          </nav>
          <span class="font-label text-label-sm uppercase tracking-wider text-cold-blue">KERANJANG PENAWARAN</span>
          <h1 class="font-headline text-headline-lg uppercase text-on-surface">KERANJANG BID SAYA</h1>
          <p class="font-body text-body-lg text-gray-caption">
            Pantau seluruh barang lelang yang sedang Anda tawar beserta status posisi penawaran Anda saat ini.
          </p>
        </div>

        <a href="<?= Helpers::e(Helpers::baseUrl('/katalog')) ?>" class="inline-flex items-center gap-xs px-lg py-md rounded border border-border-subtle text-on-surface bg-surface-elevated hover:border-ink font-label text-label-md transition-colors">
          <span>Cari Barang Lain di Katalog →</span>
        </a>
      </div>

      <?php if (empty($myBids)): ?>
        <div class="bg-surface-elevated border border-border-subtle rounded-lg p-3xl text-center flex flex-col items-center gap-md">
          <span class="material-symbols-outlined text-display-lg text-cold-blue/70" aria-hidden="true">gavel</span>
          <h2 class="font-title text-title-lg text-on-surface">Belum Ada Barang yang Sedang Di-Bid</h2>
          <p class="font-body text-body-md text-gray-caption max-w-md">
            Anda belum mengajukan penawaran pada barang lelang apa pun. Jelajahi katalog untuk mulai menawar aset perusahaan.
          </p>
          <a href="<?= Helpers::e(Helpers::baseUrl('/katalog')) ?>" class="px-xl py-md rounded bg-ink text-on-ink hover:bg-cold-blue hover:text-on-cold-blue font-label text-label-lg transition-colors">
            Buka Katalog Lelang →
          </a>
        </div>
      <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-xl">
          <?php foreach ($myBids as $item): ?>
            <?php
              $imgUrl = !empty($item['image'])
                  ? Helpers::resolveImageUrl($item['image'])
                  : Helpers::svgPlaceholder($item['title']);
              $fallback = Helpers::svgPlaceholder($item['title']);

              if ($item['phase'] === 'closed') {
                  $badgeLabel = $item['is_winning'] ? 'Menang Lelang' : 'Selesai (Kalah)';
                  $badgeClass = $item['is_winning']
                      ? 'bg-success-tint text-on-success-tint'
                      : 'bg-surface text-gray-caption border border-border-subtle';
              } else {
                  $badgeLabel = $item['is_winning'] ? 'Anda Memimpin (Top Bidder)' : 'Terkalahkan — Ayo Naikkan Bid';
                  $badgeClass = $item['is_winning']
                      ? 'bg-success-tint text-on-success-tint'
                      : 'bg-urgent-tint text-on-urgent-tint';
              }
            ?>
            <article class="bg-surface-elevated border border-border-subtle rounded-lg overflow-hidden flex flex-col justify-between hover:border-ink transition-colors">
              <div class="p-lg flex flex-col gap-md">
                <div class="flex gap-md items-start">
                  <img
                    src="<?= Helpers::e($imgUrl) ?>"
                    onerror="this.onerror=null;this.src='<?= Helpers::e($fallback) ?>'"
                    alt="<?= Helpers::e($item['title']) ?>"
                    class="w-20 h-20 rounded object-cover border border-border-subtle shrink-0 bg-surface"
                  >
                  <div class="min-w-0 flex-1 flex flex-col gap-xs">
                    <span class="self-start px-sm py-0.5 rounded-full font-label text-label-sm <?= $badgeClass ?>">
                      <?= Helpers::e($badgeLabel) ?>
                    </span>
                    <h2 class="font-title text-title-md text-on-surface line-clamp-2"><?= Helpers::e($item['title']) ?></h2>
                    <span class="font-label text-label-sm text-gray-caption"><?= Helpers::e($item['category']) ?> • <?= (int) $item['my_bids_count'] ?>× tawaran Anda</span>
                  </div>
                </div>

                <div class="grid grid-cols-2 gap-md pt-md border-t border-border-subtle">
                  <div class="flex flex-col">
                    <span class="font-label text-label-sm text-gray-caption">Bid Tertinggi Anda</span>
                    <span class="font-title text-title-md text-on-surface tabular-nums"><?= Helpers::e(Helpers::formatRupiah($item['my_highest_bid'])) ?></span>
                  </div>
                  <div class="flex flex-col">
                    <span class="font-label text-label-sm text-cold-blue">Harga Tertinggi Saat Ini</span>
                    <span class="font-title text-title-md text-cold-blue tabular-nums"><?= Helpers::e(Helpers::formatRupiah($item['current_bid'])) ?></span>
                  </div>
                </div>

                <div class="flex flex-col gap-xs pt-xs border-t border-border-subtle">
                  <div class="flex items-center gap-xs text-[#16A34A]">
                    <span class="material-symbols-outlined text-label-lg" aria-hidden="true">schedule</span>
                    <span class="font-label text-label-sm tabular-nums">Buka: <?= Helpers::e(Helpers::formatDateWib((string) $item['start_time'])) ?></span>
                  </div>
                  <div class="flex items-center gap-xs text-[#DC2626]">
                    <span class="material-symbols-outlined text-label-lg" aria-hidden="true">event</span>
                    <span class="font-label text-label-sm tabular-nums">Tutup: <?= Helpers::e(Helpers::formatDateWib((string) $item['end_time'])) ?></span>
                  </div>
                </div>
              </div>

              <footer class="px-lg pb-lg flex flex-col gap-xs">
                <?php if ($item['phase'] === 'closed' && $item['is_winning']): ?>
                  <?php if (($item['payment_status'] ?? '') === 'verified'): ?>
                    <a href="<?= Helpers::e(Helpers::baseUrl('/pembayaran/' . $item['id'])) ?>" class="w-full inline-flex items-center justify-center gap-xs px-md py-sm rounded bg-success-tint text-on-success-tint font-label text-label-md">
                      Pembayaran Terverifikasi Lunas ✓
                    </a>
                  <?php elseif (($item['payment_status'] ?? '') === 'pending_verification'): ?>
                    <a href="<?= Helpers::e(Helpers::baseUrl('/pembayaran/' . $item['id'])) ?>" class="w-full inline-flex items-center justify-center gap-xs px-md py-sm rounded bg-amber-50 border border-amber-200 text-amber-800 font-label text-label-md">
                      Bukti Bayar Diterima (Menunggu Tim GA) →
                    </a>
                  <?php else: ?>
                    <a href="<?= Helpers::e(Helpers::baseUrl('/pembayaran/' . $item['id'])) ?>" class="w-full inline-flex items-center justify-center gap-xs px-md py-md rounded bg-[#16A34A] text-white hover:bg-[#15803D] font-label text-label-md transition-colors">
                      Upload Bukti Pembayaran →
                    </a>
                  <?php endif; ?>
                <?php endif; ?>
                <a href="<?= Helpers::e(Helpers::baseUrl('/lelang/' . $item['id'])) ?>" class="w-full inline-flex items-center justify-center gap-xs px-md py-md rounded bg-ink text-on-ink hover:bg-cold-blue hover:text-on-cold-blue font-label text-label-md transition-colors">
                  <span><?= $item['phase'] === 'ongoing' ? 'Pantau & Naikkan Bid →' : 'Lihat Detail Lelang →' ?></span>
                </a>
              </footer>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </main>

<?php require __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
