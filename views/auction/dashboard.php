<?php
use App\Core\Helpers;

$pageTitle = 'lelang.maka.id — Detail Aset ' . $asset['title'];
$bodyClass = 'min-h-screen bg-surface text-on-surface font-body antialiased selection:bg-cold-blue selection:text-on-cold-blue flex flex-col';
require __DIR__ . '/../partials/head.php';
require __DIR__ . '/../partials/auction_card_js.php';

$images = array_map([Helpers::class, 'resolveImageUrl'], $asset['images_list'] ?? []);
if (empty($images)) {
    $images = [Helpers::svgPlaceholder($asset['title'])];
}
$mainImg = $images[0];
$fallbackImg = Helpers::svgPlaceholder($asset['title']);

$isOngoing = ($asset['phase'] === 'ongoing');
$isUpcoming = ($asset['phase'] === 'upcoming');
$isClosed = ($asset['phase'] === 'closed');

$remaining = (int) $asset['remaining_seconds'];
$days = (int) floor($remaining / 86400);
$hours = (int) floor(($remaining % 86400) / 3600);
$mins = (int) floor(($remaining % 3600) / 60);
$secs = $remaining % 60;

$leaderText = $asset['top_bidder_name']
    ? ('Pemimpin Lelang Saat Ini: ' . $asset['top_bidder_name'] . ' — Divisi ' . $asset['top_bidder_dept'])
    : 'Belum ada penawaran masuk — Jadilah penawar pertama!';

$descHtml = Helpers::sanitizeRichHtml((string) ($asset['description'] ?? ''));
$specsHtml = Helpers::sanitizeRichHtml((string) ($asset['specifications'] ?? ''));

// Build concise bullet highlights from description plain text
$highlightBullets = [];
$fullDescText = Helpers::plainTextExcerpt((string) $asset['description']);
if ($fullDescText !== '') {
    $sentences = preg_split('/(?<=[.!?])\s+|\s*\|\s*/', $fullDescText) ?: [];
    foreach ($sentences as $s) {
        $s = trim($s, " \t\n\r\0\x0B.");
        if ($s !== '') {
            $highlightBullets[] = $s;
        }
        if (count($highlightBullets) >= 3) {
            break;
        }
    }
}

// Promo cards (2 other auctions) and Related Auctions (4 other auctions)
$serializedOthers = array_map($serializeAuctionItem, $otherAssets ?? []);
$promoAuctions = array_slice($serializedOthers, 0, 2);
$sameCategoryFirst = [];
$otherCategoryRest = [];
foreach ($serializedOthers as $item) {
    if ($item['category'] === $asset['category']) {
        $sameCategoryFirst[] = $item;
    } else {
        $otherCategoryRest[] = $item;
    }
}
$relatedAuctions = array_slice(array_merge($sameCategoryFirst, $otherCategoryRest), 0, 4);

$isHomePage = false;
$inlineCatalogSearch = false;
$activeNav = 'katalog';
$selectedCategory = $asset['category'] ?? 'Semua';
$searchQueryValue = '';
require __DIR__ . '/../partials/user_navbar.php';
require __DIR__ . '/../partials/bid_cart_drawer.php';
?>

  <main class="w-full max-w-[1440px] mx-auto px-lg md:px-2xl lg:px-page-x py-xl pb-28 lg:pb-xl flex flex-col gap-lg flex-1">

    <!-- Breadcrumb Bar -->
    <nav aria-label="Breadcrumb" class="bg-surface-elevated border border-border-subtle rounded-lg px-xl py-md flex flex-wrap items-center gap-sm">
      <a href="<?= Helpers::e(Helpers::baseUrl('/')) ?>" data-design-text-token="label-md" class="font-label text-label-md text-gray-caption hover:text-on-surface transition-colors">Beranda</a>
      <span data-design-text-token="label-md" class="font-label text-label-md text-gray-caption">/</span>
      <a href="<?= Helpers::e(Helpers::baseUrl('/katalog')) ?>" data-design-text-token="label-md" class="font-label text-label-md text-gray-caption hover:text-on-surface transition-colors">Katalog Produk</a>
      <span data-design-text-token="label-md" class="font-label text-label-md text-gray-caption">/</span>
      <a href="<?= Helpers::e(Helpers::baseUrl('/katalog?cat=' . urlencode((string) $asset['category']))) ?>" data-design-text-token="label-md" class="font-label text-label-md text-gray-caption hover:text-on-surface transition-colors"><?= Helpers::e($asset['category']) ?></a>
      <span data-design-text-token="label-md" class="font-label text-label-md text-gray-caption">/</span>
      <span data-design-text-token="label-md" class="font-label text-label-md text-on-surface truncate"><?= Helpers::e($asset['title']) ?></span>
    </nav>

    <!-- Main 3-Column Single Product Cockpit -->
    <section aria-label="Detail Aset & Panel Penawaran" class="bg-surface-elevated border border-border-subtle rounded-lg p-xl grid grid-cols-1 lg:grid-cols-12 gap-2xl items-start">

      <!-- Left Column: Gallery with Left/Right Arrows & Touch Swipe (4 cols) -->
      <div class="lg:col-span-4 flex flex-col gap-md">
        <div id="gallery-main-wrap" class="relative aspect-square rounded-lg overflow-hidden bg-surface border border-border-subtle select-none" style="touch-action: pan-y;">
          <img
            id="gallery-main-img"
            src="<?= Helpers::e($mainImg) ?>"
            onerror="this.onerror=null;this.src='<?= Helpers::e($fallbackImg) ?>'"
            alt="<?= Helpers::e($asset['title']) ?>"
            class="w-full h-full object-cover transition-opacity duration-200 pointer-events-none"
          >
          <?php if (count($images) > 1): ?>
            <button id="gallery-prev-btn" type="button" aria-label="Foto sebelumnya" class="absolute left-sm top-1/2 -translate-y-1/2 w-9 h-9 rounded-full bg-white/85 backdrop-blur-sm border border-black/10 text-[#0B0B0D] hover:bg-white shadow-md flex items-center justify-center transition-colors">
              <span class="material-symbols-outlined text-title-lg" aria-hidden="true">chevron_left</span>
            </button>
            <button id="gallery-next-btn" type="button" aria-label="Foto berikutnya" class="absolute right-sm top-1/2 -translate-y-1/2 w-9 h-9 rounded-full bg-white/85 backdrop-blur-sm border border-black/10 text-[#0B0B0D] hover:bg-white shadow-md flex items-center justify-center transition-colors">
              <span class="material-symbols-outlined text-title-lg" aria-hidden="true">chevron_right</span>
            </button>
            <span id="gallery-counter" class="absolute bottom-sm right-sm px-sm py-0.5 rounded-full bg-black/65 text-white font-label text-label-sm tabular-nums">
              1 / <?= count($images) ?>
            </span>
          <?php endif; ?>
        </div>

        <?php if (count($images) > 1): ?>
          <div class="grid grid-cols-4 sm:grid-cols-5 gap-sm" role="group" aria-label="Pilih foto aset">
            <?php foreach (array_slice($images, 0, 10) as $idx => $imgUrl): ?>
              <button
                type="button"
                data-gallery-src="<?= Helpers::e($imgUrl) ?>"
                data-gallery-alt="<?= Helpers::e($asset['title']) ?> foto <?= $idx + 1 ?>"
                aria-pressed="<?= $idx === 0 ? 'true' : 'false' ?>"
                class="gallery-thumb aspect-square rounded overflow-hidden <?= $idx === 0 ? 'border-2 border-cold-blue' : 'border border-border-subtle hover:border-ink' ?> bg-surface transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cold-blue"
              >
                <img
                  src="<?= Helpers::e($imgUrl) ?>"
                  onerror="this.onerror=null;this.src='<?= Helpers::e($fallbackImg) ?>'"
                  alt="Thumbnail <?= $idx + 1 ?>"
                  class="w-full h-full object-cover"
                >
              </button>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <!-- Center Column: Product Info, Countdown & Specs (5 cols) -->
      <div class="lg:col-span-5 flex flex-col gap-md">
        <div class="flex flex-wrap items-center gap-sm">
          <span class="font-label text-label-sm uppercase tracking-wider text-cold-blue">
            <?= Helpers::e($asset['category']) ?>
          </span>
          <span class="text-border-strong">•</span>
          <span data-design-text-token="label-sm" class="px-sm py-0.5 rounded bg-surface border border-border-subtle font-label text-label-sm text-on-surface tabular-nums">
            <?= Helpers::e($asset['asset_code']) ?>
          </span>
        </div>

        <h1 data-design-text-token="headline-md" class="font-headline text-headline-md text-on-surface text-balance">
          <?= Helpers::e($asset['title']) ?>
        </h1>

        <div class="flex items-baseline gap-md flex-wrap">
          <span id="current-highest-bid" data-design-text-token="headline-md" class="font-headline text-headline-md text-on-surface tabular-nums">
            <?= Helpers::e(Helpers::formatRupiah($asset['current_bid'])) ?>
          </span>
          <span data-design-text-token="body-md" class="font-body text-body-md text-gray-caption tabular-nums">
            Open Bid: <?= Helpers::e(Helpers::formatRupiah($asset['open_bid'])) ?>
          </span>
        </div>

        <?php if (!empty($highlightBullets)): ?>
          <ul class="flex flex-col gap-xs text-gray-caption font-body text-body-md pl-md list-disc">
            <?php foreach ($highlightBullets as $bullet): ?>
              <li><?= Helpers::e($bullet) ?></li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>

        <div class="flex flex-wrap items-center gap-sm">
          <span class="px-md py-xs rounded bg-success-tint text-on-success-tint font-label text-label-sm uppercase">TERVERIFIKASI TIM GA</span>
          <span class="px-md py-xs rounded bg-[#E0F2FE] text-[#0369A1] border border-[#BAE6FD] font-label text-label-sm uppercase tabular-nums">
            +KELIPATAN <?= Helpers::e(Helpers::formatRupiah($asset['bid_increment'])) ?>
          </span>
        </div>

        <!-- Countdown & Leader Section -->
        <div class="pt-md border-t border-border-subtle flex flex-col gap-md">
          <div class="flex items-center justify-between gap-sm flex-wrap">
            <span id="timer-heading" data-design-text-token="label-md" class="font-label text-label-md uppercase text-on-surface">
              <?= $isClosed ? 'Waktu Lelang Telah Berakhir' : ($isUpcoming ? 'Lelang Akan Dibuka Pada Jadwal' : 'Sisa Waktu Lelang') ?>
            </span>
            <span data-design-text-token="label-sm" class="font-label text-label-sm text-[#DC2626] tabular-nums">
              Tutup: <?= Helpers::e(Helpers::formatDateWib((string) $asset['end_time'])) ?>
            </span>
          </div>

          <div class="grid grid-cols-4 gap-sm text-center">
            <div class="bg-[#1B1E28] text-white rounded py-sm">
              <div id="cd-days" class="font-title text-title-lg tabular-nums"><?= str_pad((string) $days, 2, '0', STR_PAD_LEFT) ?></div>
              <div class="font-label text-label-sm text-slate-300">Hari</div>
            </div>
            <div class="bg-[#1B1E28] text-white rounded py-sm">
              <div id="cd-hours" class="font-title text-title-lg tabular-nums"><?= str_pad((string) $hours, 2, '0', STR_PAD_LEFT) ?></div>
              <div class="font-label text-label-sm text-slate-300">Jam</div>
            </div>
            <div class="bg-[#1B1E28] text-white rounded py-sm">
              <div id="cd-mins" class="font-title text-title-lg tabular-nums"><?= str_pad((string) $mins, 2, '0', STR_PAD_LEFT) ?></div>
              <div class="font-label text-label-sm text-slate-300">Menit</div>
            </div>
            <div class="bg-[#EF4444] text-white rounded py-sm">
              <div id="cd-secs" class="font-title text-title-lg tabular-nums"><?= str_pad((string) $secs, 2, '0', STR_PAD_LEFT) ?></div>
              <div class="font-label text-label-sm text-red-100">Detik</div>
            </div>
          </div>

          <!-- Highlighted Leader Note Box -->
          <div class="bg-[#F3EFEC] border border-[#6A5C56]/25 rounded-md p-md flex items-start gap-md">
            <span class="material-symbols-outlined text-title-lg text-[#F59E0B] shrink-0" aria-hidden="true">emoji_events</span>
            <div class="flex flex-col gap-xs min-w-0">
              <span id="current-leader-text" data-design-text-token="label-md" class="font-label text-label-md text-[#3F3531]">
                <?= Helpers::e($leaderText) ?>
              </span>
              <span data-design-text-token="label-sm" class="font-label text-label-sm text-[#544843]">
                Unit dapat dicek langsung di ruang GA sebelum waktu lelang ditutup.
              </span>
            </div>
          </div>
        </div>

        <!-- Metadata Footer -->
        <div class="pt-md border-t border-border-subtle flex flex-col gap-xs font-body text-body-md text-gray-caption">
          <div><span class="font-label text-on-surface">COMPANY:</span> <span><?= Helpers::e($asset['company_name'] ?: 'PT Makna Angan Karya Andanu') ?></span></div>
          <div><span class="font-label text-on-surface">KATEGORI:</span> <?= Helpers::e($asset['category']) ?></div>
          <div><span class="font-label text-on-surface">JADWAL BUKA:</span> <span class="tabular-nums text-[#16A34A] font-medium"><?= Helpers::e(Helpers::formatDateWib((string) $asset['start_time'])) ?></span></div>
          <div><span class="font-label text-on-surface">JADWAL TUTUP:</span> <span class="tabular-nums text-[#DC2626] font-medium"><?= Helpers::e(Helpers::formatDateWib((string) $asset['end_time'])) ?></span></div>
        </div>
      </div>

      <!-- Right Column: Sticky Interactive Bidding Sidebar Box (3 cols) -->
      <aside aria-label="Panel Penawaran Cepat" class="lg:col-span-3 lg:sticky lg:top-[88px] flex flex-col gap-md">
        <div class="bg-surface border border-border-subtle rounded-lg p-lg flex flex-col gap-md">
          <div class="flex flex-col gap-xs">
            <span data-design-text-token="label-sm" class="font-label text-label-sm uppercase text-gray-caption">HARGA TERTINGGI SAAT INI</span>
            <span id="sidebar-current-bid" data-design-text-token="headline-lg" class="font-headline text-headline-lg text-on-surface tabular-nums">
              <?= Helpers::e(Helpers::formatRupiah($asset['current_bid'])) ?>
            </span>
            <span id="sidebar-status-line" data-design-text-token="label-sm" class="font-label text-label-sm <?= $isOngoing ? 'text-success' : ($isUpcoming ? 'text-cold-blue' : 'text-gray-caption') ?>">
              <?= $isOngoing
                  ? '● Lelang Aktif • Min. +' . Helpers::e(Helpers::formatRupiah($asset['bid_increment']))
                  : ($isUpcoming ? 'Lelang Akan Datang' : 'Periode Lelang Ditutup') ?>
            </span>
          </div>

          <div id="bid-feedback" class="hidden px-md py-sm rounded font-body text-body-md items-center gap-xs" role="status"></div>

          <div id="bid-controls-wrapper" class="<?= $isOngoing ? 'flex' : 'hidden' ?> flex-col gap-md">
            <!-- Stepper Input (- / Rp / +) -->
            <div class="flex items-center border border-border-subtle rounded bg-surface-elevated overflow-hidden">
              <button id="stepper-minus" type="button" aria-label="Kurangi nominal bid" class="w-10 h-11 flex items-center justify-center hover:bg-surface font-title text-title-lg text-on-surface transition-colors">−</button>
              <input id="custom-bid-input" type="text" readonly value="<?= Helpers::e(Helpers::formatRupiah($asset['next_min_bid'])) ?>" aria-label="Nominal penawaran kustom" class="flex-1 w-full bg-surface-elevated border-0 text-center font-title text-title-md text-on-surface tabular-nums focus:ring-0">
              <button id="stepper-plus" type="button" aria-label="Tambah nominal bid" class="w-10 h-11 flex items-center justify-center hover:bg-surface font-title text-title-lg text-on-surface transition-colors">+</button>
            </div>

            <!-- Primary Bid Cepat Button -->
            <button id="quick-bid-btn" type="button" class="w-full py-md px-md rounded bg-[#111827] text-white hover:bg-[#6A5C56] font-label text-label-md transition-colors tabular-nums">
              <span id="quick-bid-label">Bid Cepat <?= Helpers::e(Helpers::formatRupiah($asset['next_min_bid'])) ?></span>
            </button>

            <!-- Secondary Custom Bid Button -->
            <button id="custom-bid-btn" type="button" class="w-full py-md px-md rounded bg-[#6A5C56] text-white hover:bg-[#544843] font-label text-label-md transition-colors">
              Ajukan Penawaran
            </button>
          </div>

          <div id="bid-closed-notice" class="<?= $isOngoing ? 'hidden' : 'flex' ?> flex-col gap-sm">
            <div class="px-md py-md rounded bg-surface-elevated border border-border-subtle flex items-start gap-sm">
              <span class="material-symbols-outlined text-title-md text-cold-blue shrink-0" aria-hidden="true">info</span>
              <p id="bid-closed-text" class="font-body text-body-md text-on-surface">
                <?= $isUpcoming
                    ? 'Lelang belum dibuka. Anda dapat menawar mulai ' . Helpers::e(Helpers::formatDateWib((string) $asset['start_time'])) . '.'
                    : 'Lelang telah ditutup dan pemenang tertinggi telah dikunci oleh sistem.' ?>
              </p>
            </div>
            <?php if ($isClosed && (int) ($asset['top_bidder_id'] ?? 0) === (int) $user['id']): ?>
              <?php if (($asset['payment_status'] ?? '') === 'verified'): ?>
                <div class="px-md py-sm rounded bg-success-tint text-on-success-tint font-label text-label-md text-center">
                  Pembayaran Terverifikasi Lunas ✓
                </div>
              <?php elseif (($asset['payment_status'] ?? '') === 'pending_verification'): ?>
                <a href="<?= Helpers::e(Helpers::baseUrl('/pembayaran/' . $asset['id'])) ?>" class="w-full py-md px-md rounded bg-success-tint text-on-success-tint border border-success/30 font-label text-label-md text-center hover:opacity-90 transition-opacity">
                  Bukti Bayar Diterima — Lihat Status →
                </a>
              <?php else: ?>
                <a href="<?= Helpers::e(Helpers::baseUrl('/pembayaran/' . $asset['id'])) ?>" class="w-full py-md px-md rounded bg-[#16A34A] text-white hover:bg-[#15803D] font-label text-label-md text-center transition-colors">
                  Upload Bukti Pembayaran →
                </a>
              <?php endif; ?>
            <?php endif; ?>
          </div>

          <div class="pt-sm border-t border-border-subtle flex flex-col gap-xs">
            <span data-design-text-token="label-sm" class="font-label text-label-sm text-gray-caption">Keamanan Transaksi Internal</span>
            <div class="px-md py-sm rounded bg-surface-elevated border border-border-subtle flex items-center gap-xs">
              <span class="material-symbols-outlined text-title-md text-cold-blue shrink-0" aria-hidden="true">verified_user</span>
              <span data-design-text-token="label-sm" class="font-label text-label-sm text-on-surface truncate">
                Terhubung NIP: <?= Helpers::e($user['nip']) ?>
              </span>
            </div>
          </div>
        </div>

        <!-- Quick Support Box -->
        <div class="bg-surface border border-border-subtle rounded-lg p-lg flex flex-col gap-xs">
          <span class="self-start px-sm py-xs rounded bg-deep-blue text-on-deep-blue font-label text-label-sm uppercase">Bantuan Inspeksi</span>
          <span data-design-text-token="title-md" class="font-title text-title-md text-on-surface">Tim GA</span>
          <span data-design-text-token="label-sm" class="font-label text-label-sm text-gray-caption">PT Makna Angan Karya Andanu</span>
        </div>
      </aside>
    </section>

    <!-- Middle 2-Column Strip: Live Bid History + 2 Stacked Promo Cards -->
    <section id="riwayat-bid" class="grid grid-cols-1 lg:grid-cols-12 gap-lg items-stretch">
      <!-- Left: Riwayat Penawaran Langsung (8 cols) -->
      <div class="lg:col-span-8 bg-surface-elevated border border-border-subtle rounded-lg overflow-hidden flex flex-col">
        <div class="px-xl py-md border-b border-border-subtle flex items-center justify-between">
          <h2 data-design-text-token="title-md" class="font-title text-title-md uppercase text-on-surface">Riwayat Penawaran Langsung</h2>
          <span data-design-text-token="label-sm" class="font-label text-label-sm text-cold-blue uppercase">REAL-TIME LOG</span>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse">
            <thead>
              <tr class="bg-surface border-b border-border-subtle">
                <th data-design-text-token="label-md" class="px-xl py-md font-label text-label-md text-gray-caption">Penawar</th>
                <th data-design-text-token="label-md" class="px-lg py-md font-label text-label-md text-gray-caption">Divisi</th>
                <th data-design-text-token="label-md" class="px-lg py-md font-label text-label-md text-gray-caption text-right">Nominal Bid</th>
                <th data-design-text-token="label-md" class="px-xl py-md font-label text-label-md text-gray-caption text-right">Waktu</th>
              </tr>
            </thead>
            <tbody id="bid-history-body" class="divide-y divide-border-subtle">
              <?php if (empty($history)): ?>
                <tr>
                  <td colspan="4" class="px-xl py-2xl text-center font-body text-body-md text-gray-caption">
                    Belum ada penawaran masuk untuk aset ini.
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($history as $row): ?>
                  <?php $isMe = ((int) $row['user_id'] === (int) $user['id']); ?>
                  <tr class="<?= ((int) $row['is_highest'] === 1) ? 'bg-cold-blue-tint' : '' ?>">
                    <td class="px-xl py-md font-label text-label-md <?= ((int) $row['is_highest'] === 1) ? 'text-on-cold-blue-tint' : 'text-on-surface' ?>">
                      <?= Helpers::e($row['full_name']) ?><?= $isMe ? ' (Anda)' : '' ?>
                    </td>
                    <td class="px-lg py-md font-body text-body-md <?= ((int) $row['is_highest'] === 1) ? 'text-on-cold-blue-tint' : 'text-gray-caption' ?>">
                      <?= Helpers::e($row['department']) ?>
                    </td>
                    <td class="px-lg py-md font-label text-label-md <?= ((int) $row['is_highest'] === 1) ? 'text-cold-blue' : 'text-on-surface' ?> text-right tabular-nums">
                      <?= Helpers::e(Helpers::formatRupiah($row['bid_amount'])) ?>
                    </td>
                    <td class="px-xl py-md font-body text-body-md <?= ((int) $row['is_highest'] === 1) ? 'text-on-cold-blue-tint' : 'text-gray-caption' ?> text-right tabular-nums">
                      <?= Helpers::e(Helpers::formatDateWib((string) $row['bid_time'])) ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Right: 2 Stacked Promo Cards (4 cols) -->
      <div class="lg:col-span-4 flex flex-col gap-md">
        <?php
          $promoBgs = [
            'bg-[#1B1E28]',
            'bg-[#6A5C56]',
          ];
        ?>
        <?php foreach ($promoAuctions as $pIdx => $promo):
          $pBadgeCls = $promo['is_urgent'] ? 'bg-[#EF4444] text-white' : 'bg-white text-[#111827]';
          $pRem = (int) $promo['remaining_seconds'];
          $pTimeText = $promo['phase'] === 'closed'
            ? 'Lelang Ditutup'
            : ($promo['phase'] === 'upcoming'
                ? 'Mulai ' . $promo['start_date_short']
                : sprintf('%02dj %02dm lagi', (int) floor($pRem / 3600), (int) floor(($pRem % 3600) / 60)));
          $pBg = $promoBgs[$pIdx % count($promoBgs)];
        ?>
          <a href="<?= Helpers::e($promo['url']) ?>" class="relative flex-1 min-h-[140px] rounded-lg overflow-hidden <?= $pBg ?> p-lg flex flex-col justify-between group">
            <img src="<?= Helpers::e($promo['image']) ?>" onerror="this.onerror=null;this.src='<?= Helpers::e($promo['fallback']) ?>'" alt="<?= Helpers::e($promo['title']) ?>" class="absolute inset-0 w-full h-full object-cover opacity-35 group-hover:scale-105 transition-transform duration-300">
            <div class="relative z-10 flex flex-col gap-xs">
              <span class="self-start px-sm py-xs rounded-full <?= $pBadgeCls ?> font-label text-label-sm tabular-nums"><?= Helpers::e($pTimeText) ?></span>
              <h3 data-design-text-token="title-md" class="font-title text-title-md text-white line-clamp-1"><?= Helpers::e($promo['title']) ?></h3>
              <span data-design-text-token="label-md" class="font-label text-label-md text-white/90 tabular-nums"><?= Helpers::e(Helpers::formatRupiah($promo['current_bid'])) ?></span>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- Tabbed Description & Visual Showcase Card -->
    <section class="bg-surface-elevated border border-border-subtle rounded-lg overflow-hidden">
      <div role="tablist" aria-label="Informasi detail aset" class="border-b border-border-subtle px-xl flex items-center gap-2xl overflow-x-auto">
        <button type="button" role="tab" aria-selected="true" data-tab-target="tab-desc" class="asset-tab py-lg border-b-2 border-cold-blue font-label text-label-lg text-on-surface whitespace-nowrap">
          Deskripsi Barang
        </button>
        <button type="button" role="tab" aria-selected="false" data-tab-target="tab-spec" class="asset-tab py-lg border-b-2 border-transparent font-label text-label-lg text-gray-caption hover:text-on-surface whitespace-nowrap">
          Kondisi &amp; Spesifikasi
        </button>
        <button type="button" role="tab" aria-selected="false" data-tab-target="tab-rules" class="asset-tab py-lg border-b-2 border-transparent font-label text-label-lg text-gray-caption hover:text-on-surface whitespace-nowrap">
          Ketentuan Pengambilan
        </button>
      </div>

      <div id="tab-desc" role="tabpanel" class="tab-panel p-2xl flex flex-col gap-xl">
        <div class="rich-content font-body text-body-lg text-on-surface leading-relaxed max-w-4xl">
          <?= $descHtml ?>
        </div>

        <?php if (count($images) > 1): ?>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-lg">
            <?php foreach (array_slice($images, 1, 2) as $gIdx => $extraImg): ?>
              <figure class="flex flex-col gap-sm">
                <img src="<?= Helpers::e($extraImg) ?>" onerror="this.onerror=null;this.src='<?= Helpers::e($fallbackImg) ?>'" alt="<?= Helpers::e($asset['title']) ?> sudut <?= $gIdx + 2 ?>" class="w-full h-[260px] object-cover rounded-md border border-border-subtle">
                <figcaption data-design-text-token="label-md" class="font-label text-label-md text-gray-caption">
                  Foto detail unit #<?= $gIdx + 2 ?> — Telah melewati verifikasi kondisi oleh tim Asset Operations.
                </figcaption>
              </figure>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <div id="tab-spec" role="tabpanel" class="tab-panel hidden p-2xl flex-col gap-xl">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-lg">
          <div class="p-lg rounded bg-surface border border-border-subtle">
            <div data-design-text-token="label-sm" class="font-label text-label-sm text-gray-caption uppercase">Kode Inventaris</div>
            <div data-design-text-token="title-md" class="font-title text-title-md text-on-surface mt-xs tabular-nums"><?= Helpers::e($asset['asset_code']) ?></div>
          </div>
          <div class="p-lg rounded bg-surface border border-border-subtle">
            <div data-design-text-token="label-sm" class="font-label text-label-sm text-gray-caption uppercase">Kategori Aset</div>
            <div data-design-text-token="title-md" class="font-title text-title-md text-on-surface mt-xs"><?= Helpers::e($asset['category']) ?></div>
          </div>
          <div class="p-lg rounded bg-surface border border-border-subtle">
            <div data-design-text-token="label-sm" class="font-label text-label-sm text-gray-caption uppercase">Open Bid</div>
            <div data-design-text-token="title-md" class="font-title text-title-md text-on-surface mt-xs tabular-nums"><?= Helpers::e(Helpers::formatRupiah($asset['open_bid'])) ?></div>
          </div>
          <div class="p-lg rounded bg-surface border border-border-subtle">
            <div data-design-text-token="label-sm" class="font-label text-label-sm text-gray-caption uppercase">Kelipatan Penawaran</div>
            <div data-design-text-token="title-md" class="font-title text-title-md text-on-surface mt-xs tabular-nums"><?= Helpers::e(Helpers::formatRupiah($asset['bid_increment'])) ?></div>
          </div>
        </div>
        <?php if ($specsHtml !== ''): ?>
          <div class="pt-lg border-t border-border-subtle">
            <h3 class="font-title text-title-md text-on-surface uppercase mb-sm">Kondisi &amp; Spesifikasi Detail</h3>
            <div class="rich-content font-body text-body-lg text-on-surface leading-relaxed max-w-4xl bg-surface border border-border-subtle rounded-lg p-lg">
              <?= $specsHtml ?>
            </div>
          </div>
        <?php endif; ?>
      </div>

      <div id="tab-rules" role="tabpanel" class="tab-panel hidden p-2xl">
        <ul class="flex flex-col gap-sm font-body text-body-lg text-on-surface list-disc pl-xl max-w-3xl">
          <li>Pemenang dihubungi tim GA maksimal 1×24 jam setelah lelang ditutup.</li>
          <li>Pelunasan dilakukan melalui transfer rekening internal atau pemotongan gaji sesuai kebijakan HR.</li>
          <li>Pengambilan unit dilakukan langsung di PT Makna Angan Karya Andanu dengan menunjukkan kartu karyawan.</li>
        </ul>
      </div>
    </section>

    <!-- Related Auctions Row -->
    <section class="bg-surface-elevated border border-border-subtle rounded-lg p-xl flex flex-col gap-lg">
      <div class="flex items-center justify-between gap-md">
        <h2 data-design-text-token="title-md" class="font-title text-title-md uppercase text-on-surface">Aset Lelang Serupa</h2>
        <a href="<?= Helpers::e(Helpers::baseUrl('/katalog')) ?>" data-design-text-token="label-md" class="font-label text-label-md text-cold-blue hover:underline">Lihat Semua Katalog →</a>
      </div>

      <div id="related-auctions-grid" class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-sm sm:gap-md items-stretch"></div>
    </section>

  </main>

  <?php if ($isOngoing): ?>
    <div id="mobile-sticky-bid" class="lg:hidden fixed bottom-0 inset-x-0 z-30 bg-surface-elevated border-t border-border-subtle px-lg py-md shadow-lg flex items-center justify-between gap-md">
      <div class="flex flex-col min-w-0">
        <span class="font-label text-label-sm text-gray-caption">Harga Tertinggi</span>
        <span id="mobile-highest-bid" class="font-title text-title-lg text-ink tabular-nums truncate">
          <?= Helpers::e(Helpers::formatRupiah($asset['current_bid'])) ?>
        </span>
      </div>
      <button id="mobile-quick-bid-btn" type="button" class="shrink-0 inline-flex items-center gap-xs px-lg py-md rounded bg-ink text-on-ink hover:bg-cold-blue font-label text-label-md tabular-nums">
        <span class="material-symbols-outlined text-title-md" aria-hidden="true">bolt</span>
        <span id="mobile-quick-bid-label">Bid Cepat <?= Helpers::e(Helpers::formatRupiah($asset['next_min_bid'])) ?></span>
      </button>
    </div>
  <?php endif; ?>

  <!-- Bid Confirmation Modal -->
  <div id="confirm-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-ink/60 p-lg" role="dialog" aria-modal="true" aria-labelledby="modal-title">
    <div class="w-full max-w-md bg-surface-elevated border border-border-subtle rounded-lg p-2xl flex flex-col gap-lg shadow-xl">
      <div class="flex items-start justify-between gap-md">
        <div class="flex flex-col gap-xs">
          <span data-design-text-token="label-sm" class="font-label text-label-sm uppercase tracking-wider text-cold-blue">Konfirmasi Penawaran</span>
          <h3 id="modal-title" data-design-text-token="title-lg" class="font-title text-title-lg text-on-surface">Ajukan Penawaran Mengikat?</h3>
        </div>
        <button id="modal-close-btn" type="button" aria-label="Tutup modal" class="text-gray-caption hover:text-on-surface">
          <span class="material-symbols-outlined text-title-lg" aria-hidden="true">close</span>
        </button>
      </div>
      <div class="p-lg rounded bg-surface border border-border-subtle flex flex-col gap-xs">
        <span data-design-text-token="label-sm" class="font-label text-label-sm text-gray-caption">Nominal Penawaran Anda</span>
        <span id="modal-bid-amount" data-design-text-token="headline-lg" class="font-headline text-headline-lg text-cold-blue tabular-nums"></span>
        <span data-design-text-token="body-md" class="font-body text-body-md text-gray-caption">
          Atas nama <?= Helpers::e($user['full_name']) ?> • <?= Helpers::e($user['department']) ?>
        </span>
      </div>
      <div class="flex items-center justify-end gap-md">
        <button id="modal-cancel-btn" type="button" class="px-lg py-sm rounded border border-border-subtle bg-surface font-label text-label-md text-on-surface hover:border-ink transition-colors">Batal</button>
        <button id="modal-confirm-btn" type="button" class="px-xl py-sm rounded bg-ink text-on-ink hover:bg-cold-blue font-label text-label-md transition-colors">Kirim Penawaran →</button>
      </div>
    </div>
  </div>

  <?php require __DIR__ . '/../partials/footer.php'; ?>

  <script>
    const ASSET_ID = <?= (int) $asset['id'] ?>;
    const MIN_INCREMENT = <?= (int) round((float) $asset['bid_increment']) ?>;
    const LIVE_URL = <?= json_encode(Helpers::baseUrl('/api/assets/' . $asset['id'] . '/live')) ?>;
    const BID_URL = <?= json_encode(Helpers::baseUrl('/api/bids')) ?>;
    const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const RELATED_ITEMS = <?= json_encode($relatedAuctions, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

    let currentHighestBid = <?= (int) round((float) $asset['current_bid']) ?>;
    let nextMinBid = <?= (int) round((float) $asset['next_min_bid']) ?>;
    let customBidValue = nextMinBid;
    let pendingBidValue = nextMinBid;
    let remainingSeconds = <?= (int) $asset['remaining_seconds'] ?>;
    let currentPhase = <?= json_encode($asset['phase']) ?>;

    function renderRelatedAuctions() {
      const container = document.getElementById("related-auctions-grid");
      if (!container) return;
      container.innerHTML = RELATED_ITEMS.map(item => createAuctionCardHTML(item)).join("");
    }

    function syncBidControls() {
      if (customBidValue < nextMinBid) {
        customBidValue = nextMinBid;
      }
      document.getElementById("current-highest-bid").textContent = formatRupiah(currentHighestBid);
      document.getElementById("sidebar-current-bid").textContent = formatRupiah(currentHighestBid);
      document.getElementById("quick-bid-label").textContent = "Bid Cepat " + formatRupiah(nextMinBid);
      document.getElementById("custom-bid-input").value = formatRupiah(customBidValue);

      const mobileHighest = document.getElementById("mobile-highest-bid");
      const mobileQuickLabel = document.getElementById("mobile-quick-bid-label");
      if (mobileHighest) mobileHighest.textContent = formatRupiah(currentHighestBid);
      if (mobileQuickLabel) mobileQuickLabel.textContent = "Bid Cepat " + formatRupiah(nextMinBid);

      const controls = document.getElementById("bid-controls-wrapper");
      const closedNotice = document.getElementById("bid-closed-notice");
      const mobileSticky = document.getElementById("mobile-sticky-bid");

      if (currentPhase === "ongoing" && remainingSeconds > 0) {
        controls.classList.remove("hidden");
        controls.classList.add("flex");
        closedNotice.classList.add("hidden");
        closedNotice.classList.remove("flex");
        if (mobileSticky) mobileSticky.classList.remove("hidden");
      } else {
        controls.classList.add("hidden");
        controls.classList.remove("flex");
        closedNotice.classList.remove("hidden");
        closedNotice.classList.add("flex");
        if (mobileSticky) mobileSticky.classList.add("hidden");
        if (currentPhase === "closed" || remainingSeconds <= 0) {
          document.getElementById("timer-heading").textContent = "Waktu Lelang Telah Berakhir";
          document.getElementById("bid-closed-text").textContent = "Lelang telah ditutup dan pemenang tertinggi telah dikunci oleh sistem.";
        }
      }
    }

    function showFeedback(message, isSuccess) {
      const box = document.getElementById("bid-feedback");
      box.className = "px-md py-sm rounded font-body text-body-md flex items-center gap-xs " + (
        isSuccess
          ? "bg-success-tint border border-success/30 text-on-success-tint"
          : "bg-urgent-tint border border-urgent/30 text-on-urgent-tint"
      );
      box.innerHTML = `<span class="material-symbols-outlined text-title-md shrink-0" aria-hidden="true">${isSuccess ? "check_circle" : "error"}</span><span>${escapeHtml(message)}</span>`;
      setTimeout(() => {
        box.classList.add("hidden");
      }, 5000);
    }

    function renderBidHistory(history) {
      const tbody = document.getElementById("bid-history-body");
      if (!history || history.length === 0) {
        tbody.innerHTML = `<tr><td colspan="4" class="px-xl py-2xl text-center font-body text-body-md text-gray-caption">Belum ada penawaran masuk untuk aset ini.</td></tr>`;
        return;
      }

      tbody.innerHTML = history.map(row => `
        <tr class="${row.is_highest ? "bg-cold-blue-tint" : ""}">
          <td class="px-xl py-md font-label text-label-md ${row.is_highest ? "text-on-cold-blue-tint" : "text-on-surface"}">${escapeHtml(row.full_name)}</td>
          <td class="px-lg py-md font-body text-body-md ${row.is_highest ? "text-on-cold-blue-tint" : "text-gray-caption"}">${escapeHtml(row.department)}</td>
          <td class="px-lg py-md font-label text-label-md ${row.is_highest ? "text-cold-blue" : "text-on-surface"} text-right tabular-nums">${escapeHtml(row.bid_amount_formatted)}</td>
          <td class="px-xl py-md font-body text-body-md ${row.is_highest ? "text-on-cold-blue-tint" : "text-gray-caption"} text-right tabular-nums">${escapeHtml(row.bid_time_formatted)}</td>
        </tr>
      `).join("");
    }

    function applyLiveState(data) {
      if (!data || !data.asset) return;
      const a = data.asset;
      currentHighestBid = Math.round(a.current_bid);
      nextMinBid = Math.round(a.next_min_bid);
      remainingSeconds = Number(a.remaining_seconds || 0);
      currentPhase = a.phase;

      document.getElementById("current-leader-text").textContent = a.top_bidder_name
        ? `Pemimpin Lelang Saat Ini: ${a.top_bidder_name} — Divisi ${a.top_bidder_dept}`
        : "Belum ada penawaran masuk — Jadilah penawar pertama!";

      syncBidControls();
      renderBidHistory(data.history || []);
      renderCountdown();
    }

    // Gallery slider switching (thumbnails + prev/next arrows + mobile touch swipe)
    const galleryThumbs = Array.from(document.querySelectorAll(".gallery-thumb"));
    const galleryMainImg = document.getElementById("gallery-main-img");
    const galleryMainWrap = document.getElementById("gallery-main-wrap");
    const galleryPrevBtn = document.getElementById("gallery-prev-btn");
    const galleryNextBtn = document.getElementById("gallery-next-btn");
    const galleryCounter = document.getElementById("gallery-counter");
    const GALLERY_IMAGES = <?= json_encode(array_values($images), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    let galleryIndex = 0;

    function showGallerySlide(idx) {
      if (!GALLERY_IMAGES.length || !galleryMainImg) return;
      galleryIndex = (idx + GALLERY_IMAGES.length) % GALLERY_IMAGES.length;
      galleryMainImg.src = GALLERY_IMAGES[galleryIndex];
      galleryMainImg.alt = <?= json_encode($asset['title']) ?> + " foto " + (galleryIndex + 1);
      if (galleryCounter) {
        galleryCounter.textContent = `${galleryIndex + 1} / ${GALLERY_IMAGES.length}`;
      }
      galleryThumbs.forEach((btn, bIdx) => {
        const active = bIdx === galleryIndex;
        btn.setAttribute("aria-pressed", active ? "true" : "false");
        btn.classList.toggle("border-2", active);
        btn.classList.toggle("border-cold-blue", active);
        btn.classList.toggle("border", !active);
        btn.classList.toggle("border-border-subtle", !active);
      });
    }

    galleryThumbs.forEach((btn, idx) => {
      btn.addEventListener("click", () => showGallerySlide(idx));
    });
    galleryPrevBtn?.addEventListener("click", () => showGallerySlide(galleryIndex - 1));
    galleryNextBtn?.addEventListener("click", () => showGallerySlide(galleryIndex + 1));

    if (galleryMainWrap && GALLERY_IMAGES.length > 1) {
      let touchStartX = 0;
      let touchStartY = 0;
      galleryMainWrap.addEventListener("touchstart", e => {
        if (!e.touches || !e.touches[0]) return;
        touchStartX = e.touches[0].clientX;
        touchStartY = e.touches[0].clientY;
      }, { passive: true });
      galleryMainWrap.addEventListener("touchend", e => {
        if (!e.changedTouches || !e.changedTouches[0]) return;
        const dx = e.changedTouches[0].clientX - touchStartX;
        const dy = e.changedTouches[0].clientY - touchStartY;
        if (Math.abs(dx) >= 40 && Math.abs(dx) > Math.abs(dy)) {
          showGallerySlide(dx < 0 ? galleryIndex + 1 : galleryIndex - 1);
        }
      }, { passive: true });
    }

    // Tab switching
    document.querySelectorAll(".asset-tab").forEach(tab => {
      tab.addEventListener("click", () => {
        const targetId = tab.dataset.tabTarget;
        document.querySelectorAll(".asset-tab").forEach(other => {
          other.setAttribute("aria-selected", "false");
          other.classList.remove("border-cold-blue", "text-on-surface");
          other.classList.add("border-transparent", "text-gray-caption");
        });
        tab.setAttribute("aria-selected", "true");
        tab.classList.remove("border-transparent", "text-gray-caption");
        tab.classList.add("border-cold-blue", "text-on-surface");

        document.querySelectorAll(".tab-panel").forEach(panel => {
          if (panel.id === targetId) {
            panel.classList.remove("hidden");
            if (panel.id === "tab-desc") panel.classList.add("flex");
          } else {
            panel.classList.add("hidden");
            panel.classList.remove("flex");
          }
        });
      });
    });

    // Stepper controls
    document.getElementById("stepper-minus").addEventListener("click", () => {
      if (customBidValue - MIN_INCREMENT >= nextMinBid) {
        customBidValue -= MIN_INCREMENT;
        syncBidControls();
      }
    });

    document.getElementById("stepper-plus").addEventListener("click", () => {
      customBidValue += MIN_INCREMENT;
      syncBidControls();
    });

    // Modal handling
    const modal = document.getElementById("confirm-modal");
    function openConfirmModal(amount) {
      pendingBidValue = amount;
      document.getElementById("modal-bid-amount").textContent = formatRupiah(amount);
      modal.classList.remove("hidden");
      modal.classList.add("flex");
    }

    function closeConfirmModal() {
      modal.classList.add("hidden");
      modal.classList.remove("flex");
    }

    document.getElementById("quick-bid-btn").addEventListener("click", () => openConfirmModal(nextMinBid));
    document.getElementById("mobile-quick-bid-btn")?.addEventListener("click", () => openConfirmModal(nextMinBid));
    document.getElementById("custom-bid-btn").addEventListener("click", () => openConfirmModal(customBidValue));
    document.getElementById("modal-close-btn").addEventListener("click", closeConfirmModal);
    document.getElementById("modal-cancel-btn").addEventListener("click", closeConfirmModal);

    // Submit Bid via AJAX POST
    const confirmBtn = document.getElementById("modal-confirm-btn");
    confirmBtn.addEventListener("click", async () => {
      confirmBtn.disabled = true;
      confirmBtn.textContent = "Memproses...";

      try {
        const res = await fetch(BID_URL, {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            "X-CSRF-Token": CSRF_TOKEN
          },
          body: JSON.stringify({
            _csrf: CSRF_TOKEN,
            asset_id: ASSET_ID,
            bid_amount: pendingBidValue
          })
        });

        const data = await res.json();
        closeConfirmModal();

        if (!res.ok || !data.success) {
          showFeedback(data.message || "Penawaran gagal diproses.", false);
          await pollLive();
        } else {
          customBidValue = Math.round(data.asset.next_min_bid);
          applyLiveState(data);
          showFeedback(data.message || "Penawaran berhasil diajukan!", true);
          window.refreshBidCart?.();
        }
      } catch (err) {
        closeConfirmModal();
        showFeedback("Koneksi terputus saat mengirim penawaran. Silakan coba lagi.", false);
      } finally {
        confirmBtn.disabled = false;
        confirmBtn.textContent = "Kirim Penawaran →";
      }
    });

    // Server-synchronized 1-second countdown tick
    function renderCountdown() {
      const secs = Math.max(0, remainingSeconds);
      const d = Math.floor(secs / 86400);
      const h = Math.floor((secs % 86400) / 3600);
      const m = Math.floor((secs % 3600) / 60);
      const s = secs % 60;
      document.getElementById("cd-days").textContent = String(d).padStart(2, "0");
      document.getElementById("cd-hours").textContent = String(h).padStart(2, "0");
      document.getElementById("cd-mins").textContent = String(m).padStart(2, "0");
      document.getElementById("cd-secs").textContent = String(s).padStart(2, "0");
    }

    setInterval(() => {
      if (remainingSeconds > 0 && currentPhase !== "closed") {
        remainingSeconds -= 1;
        if (remainingSeconds <= 0 && currentPhase === "ongoing") {
          currentPhase = "closed";
          syncBidControls();
        }
        renderCountdown();
      }
      RELATED_ITEMS.forEach(item => {
        if (item.phase === "ongoing" && item.remaining_seconds > 0) {
          item.remaining_seconds -= 1;
          if (item.remaining_seconds <= 0) item.phase = "closed";
        }
        document.querySelectorAll(`[data-card-cd="${item.id}"]`).forEach(el => {
          el.textContent = formatShortCountdown(item);
        });
      });
    }, 1000);

    // AJAX Short-Polling (every 2.5 seconds)
    async function pollLive() {
      try {
        const res = await fetch(LIVE_URL, { cache: "no-store" });
        if (!res.ok) return;
        const data = await res.json();
        if (data.success) {
          applyLiveState(data);
        }
      } catch (_) {
        // Silent retry on next poll interval
      }
    }

    renderRelatedAuctions();
    syncBidControls();
    setInterval(pollLive, 2500);
  </script>

</body>
</html>
