<?php
use App\Core\Helpers;

$pageTitle = 'lelang.maka.id — Katalog Lelang (Marketplace)';
require __DIR__ . '/../partials/head.php';
require __DIR__ . '/../partials/auction_card_js.php';

$heroImg = !empty($settings['hero_image'])
    ? Helpers::resolveImageUrl($settings['hero_image'])
    : Helpers::svgPlaceholder('MAKA Asset Auction');

$assetsJson = array_map($serializeAuctionItem, $assets);
$totalCount = count($assetsJson);

// Count per category & per status dynamically
$categoryCounts = [
    'Elektronik' => 0,
    'Furnitur' => 0,
    'Perangkat Kerja' => 0,
    'Aksesoris' => 0,
];
$ongoingList = [];
$upcomingCount = 0;

foreach ($assetsJson as $it) {
    if (isset($categoryCounts[$it['category']])) {
        $categoryCounts[$it['category']]++;
    }
    if ($it['phase'] === 'ongoing') {
        $ongoingList[] = $it;
    } elseif ($it['phase'] === 'upcoming') {
        $upcomingCount++;
    }
}
$ongoingCount = count($ongoingList);

// Deals of the Day: soonest-ending ongoing auctions (fallback to all if none ongoing)
$dealsPool = !empty($ongoingList) ? $ongoingList : $assetsJson;
usort($dealsPool, fn($a, $b) => $a['remaining_seconds'] <=> $b['remaining_seconds']);
$featuredDeal = $dealsPool[0] ?? null;
$stackedDeals = array_slice($dealsPool, 1, 3);

$dealRem = $featuredDeal ? (int) $featuredDeal['remaining_seconds'] : 0;
$dealDays = (int) floor($dealRem / 86400);
$dealHours = (int) floor(($dealRem % 86400) / 3600);
$dealMins = (int) floor(($dealRem % 3600) / 60);
$dealSecs = $dealRem % 60;

$uniqueBiddersStat = max(1, (int) ($metrics['unique_bidders'] ?? 0));

$activeNav = 'home';
$isHomePage = true;
require __DIR__ . '/../partials/user_navbar.php';
require __DIR__ . '/../partials/bid_cart_drawer.php';
?>

  <main class="max-w-[1440px] mx-auto px-lg md:px-2xl lg:px-page-x pt-lg pb-2xl flex flex-col gap-xl">

    <!-- Section 1: Bento Hero Row (Category Sidebar Card + Hero Banner, scaled cleanly to fill 1 laptop screen with Section 2) -->
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-lg items-stretch lg:min-h-[clamp(440px,calc(100vh-375px),680px)]">
      <!-- Left Category Card (3 cols) -->
      <aside class="lg:col-span-3 bg-surface-elevated border border-border-subtle rounded-lg p-xl flex flex-col justify-between gap-lg">
        <div class="flex flex-col gap-md flex-1 justify-between">
          <div class="flex items-center justify-between pb-sm border-b border-border-subtle">
            <h2 class="font-title text-title-md text-on-surface uppercase">Kategori Aset</h2>
            <span class="font-label text-label-sm text-cold-blue"><?= $totalCount ?> Aset</span>
          </div>

          <div class="flex flex-col divide-y divide-border-subtle flex-1 justify-evenly">
            <button type="button" data-cat-filter="Semua" class="cat-quick-btn py-md lg:py-lg flex items-center justify-between text-left hover:text-[#6A5C56] transition-colors">
              <span class="flex items-center gap-sm">
                <span class="w-8 h-8 rounded-md bg-[#F3EFEC] text-[#6A5C56] flex items-center justify-center shrink-0">
                  <span class="material-symbols-outlined text-title-md" aria-hidden="true">apps</span>
                </span>
                <span class="font-body text-body-md text-on-surface">Semua Aset Lelang</span>
              </span>
              <span class="px-sm py-xs rounded-full bg-[#F5F3F1] text-gray-caption font-label text-label-sm tabular-nums"><?= $totalCount ?></span>
            </button>
            <button type="button" data-cat-filter="Elektronik" class="cat-quick-btn py-md lg:py-lg flex items-center justify-between text-left hover:text-[#6A5C56] transition-colors">
              <span class="flex items-center gap-sm">
                <span class="w-8 h-8 rounded-md bg-sky-50 text-sky-600 flex items-center justify-center shrink-0">
                  <span class="material-symbols-outlined text-title-md" aria-hidden="true">laptop_mac</span>
                </span>
                <span class="font-body text-body-md text-on-surface">Elektronik &amp; Laptop</span>
              </span>
              <span class="px-sm py-xs rounded-full bg-[#F5F3F1] text-gray-caption font-label text-label-sm tabular-nums"><?= $categoryCounts['Elektronik'] ?></span>
            </button>
            <button type="button" data-cat-filter="Furnitur" class="cat-quick-btn py-md lg:py-lg flex items-center justify-between text-left hover:text-[#6A5C56] transition-colors">
              <span class="flex items-center gap-sm">
                <span class="w-8 h-8 rounded-md bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                  <span class="material-symbols-outlined text-title-md" aria-hidden="true">chair</span>
                </span>
                <span class="font-body text-body-md text-on-surface">Furnitur Kantor</span>
              </span>
              <span class="px-sm py-xs rounded-full bg-[#F5F3F1] text-gray-caption font-label text-label-sm tabular-nums"><?= $categoryCounts['Furnitur'] ?></span>
            </button>
            <button type="button" data-cat-filter="Perangkat Kerja" class="cat-quick-btn py-md lg:py-lg flex items-center justify-between text-left hover:text-[#6A5C56] transition-colors">
              <span class="flex items-center gap-sm">
                <span class="w-8 h-8 rounded-md bg-[#F3EFEC] text-[#6A5C56] flex items-center justify-center shrink-0">
                  <span class="material-symbols-outlined text-title-md" aria-hidden="true">desktop_windows</span>
                </span>
                <span class="font-body text-body-md text-on-surface">Perangkat Kerja</span>
              </span>
              <span class="px-sm py-xs rounded-full bg-[#F5F3F1] text-gray-caption font-label text-label-sm tabular-nums"><?= $categoryCounts['Perangkat Kerja'] ?></span>
            </button>
            <button type="button" data-cat-filter="Aksesoris" class="cat-quick-btn py-md lg:py-lg flex items-center justify-between text-left hover:text-[#6A5C56] transition-colors">
              <span class="flex items-center gap-sm">
                <span class="w-8 h-8 rounded-md bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                  <span class="material-symbols-outlined text-title-md" aria-hidden="true">keyboard</span>
                </span>
                <span class="font-body text-body-md text-on-surface">Aksesoris Studio</span>
              </span>
              <span class="px-sm py-xs rounded-full bg-[#F5F3F1] text-gray-caption font-label text-label-sm tabular-nums"><?= $categoryCounts['Aksesoris'] ?></span>
            </button>
          </div>
        </div>

        <a href="<?= Helpers::e(Helpers::baseUrl('/katalog')) ?>" class="w-full inline-flex items-center justify-center gap-xs px-md py-md rounded bg-surface border border-border-subtle font-label text-label-md text-on-surface hover:border-ink transition-colors">
          <span>Jelajahi Semua Katalog →</span>
        </a>
      </aside>

      <!-- Right Hero Banner (9 cols) -->
      <div class="lg:col-span-9 relative rounded-lg overflow-hidden bg-deep-blue min-h-[380px] lg:h-full flex items-center">
        <img
          src="<?= Helpers::e($heroImg) ?>"
          onerror="this.onerror=null;this.src='<?= Helpers::e(Helpers::svgPlaceholder('MAKA Studio')) ?>'"
          alt="Interior studio arsitektural MAKA"
          class="absolute inset-0 w-full h-full object-cover"
        >
        <div class="absolute inset-0 bg-[#1B1E28]/70" aria-hidden="true"></div>
        <div class="relative z-10 p-2xl lg:p-3xl max-w-4xl flex flex-col items-start gap-lg">
          <?php
            $rawHeroTitle = mb_strtoupper(trim((string) $settings['hero_title']));
            $formattedHeroTitle = preg_replace(
                '/^(MILIKI ASET TERBAIK PERUSAHAAN)\s+(DENGAN PENAWARAN TRANSPARAN\.?)$/u',
                "$1<br class=\"hidden sm:block\"> $2",
                Helpers::e($rawHeroTitle)
            );
          ?>
          <h1 class="font-display text-[28px] leading-[34px] lg:text-[42px] lg:leading-[48px] tracking-tight uppercase text-white">
            <?= $formattedHeroTitle ?>
          </h1>
          <p class="font-body text-body-lg text-slate-200 max-w-2xl">
            <?= Helpers::e($settings['hero_announcement'] ?: 'Kurasi perangkat kerja, elektronik, dan furnitur ergonomis eks studio untuk karyawan aktif MAKA.') ?>
          </p>
          <div class="flex flex-wrap items-center gap-md">
            <a href="#deals" class="inline-flex items-center gap-sm px-2xl py-md rounded bg-[#16A34A] text-white hover:bg-[#15803D] transition-colors">
              <span class="font-label text-label-lg">Mulai Menawar →</span>
            </a>
            <a href="#aturan" class="inline-flex items-center px-xl py-md rounded border border-white/45 text-white hover:bg-white/15 transition-colors">
              <span class="font-label text-label-lg">Baca Aturan Lelang</span>
            </a>
          </div>
        </div>
      </div>
    </section>

    <!-- Section 2: Divisi Terverifikasi & Kategori Populer (2-Card Strip) -->
    <section class="grid grid-cols-1 lg:grid-cols-2 gap-lg">
      <!-- Divisi Berpartisipasi -->
      <div class="bg-surface-elevated border border-border-subtle rounded-lg p-xl flex flex-col gap-lg">
        <div class="flex items-center justify-between">
          <h2 class="font-title text-title-md text-on-surface uppercase">Divisi Terverifikasi</h2>
          <span class="font-label text-label-sm text-gray-caption"><?= $uniqueBiddersStat ?>+ Penawar Aktif</span>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-sm">
          <div class="px-md py-sm rounded bg-[#F5F3F1] border border-border-subtle text-center font-label text-label-md text-on-surface hover:border-[#6A5C56] transition-colors">Engineering</div>
          <div class="px-md py-sm rounded bg-[#F5F3F1] border border-border-subtle text-center font-label text-label-md text-on-surface hover:border-[#6A5C56] transition-colors">Product</div>
          <div class="px-md py-sm rounded bg-[#F5F3F1] border border-border-subtle text-center font-label text-label-md text-on-surface hover:border-[#6A5C56] transition-colors">Finance</div>
          <div class="px-md py-sm rounded bg-[#F5F3F1] border border-border-subtle text-center font-label text-label-md text-on-surface hover:border-[#6A5C56] transition-colors">Design</div>
          <div class="px-md py-sm rounded bg-[#F5F3F1] border border-border-subtle text-center font-label text-label-md text-on-surface hover:border-[#6A5C56] transition-colors">Operations</div>
          <div class="px-md py-sm rounded bg-[#F5F3F1] border border-border-subtle text-center font-label text-label-md text-on-surface hover:border-[#6A5C56] transition-colors">Marketing</div>
          <div class="px-md py-sm rounded bg-[#F5F3F1] border border-border-subtle text-center font-label text-label-md text-on-surface hover:border-[#6A5C56] transition-colors">People</div>
          <div class="px-md py-sm rounded bg-[#F5F3F1] border border-border-subtle text-center font-label text-label-md text-on-surface hover:border-[#6A5C56] transition-colors">IT &amp; GA</div>
        </div>
      </div>

      <!-- Top Categories Strip -->
      <div class="bg-surface-elevated border border-border-subtle rounded-lg p-xl flex flex-col gap-lg">
        <div class="flex items-center justify-between">
          <h2 class="font-title text-title-md text-on-surface uppercase">Kategori Populer</h2>
          <a href="<?= Helpers::e(Helpers::baseUrl('/katalog')) ?>" class="font-label text-label-sm text-cold-blue hover:underline">Lihat Semua →</a>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-md">
          <a href="<?= Helpers::e(Helpers::baseUrl('/katalog?cat=Elektronik')) ?>" class="flex flex-col items-center gap-xs group p-xs rounded-lg bg-[#F5F3F1] border border-border-subtle hover:border-[#6A5C56] transition-colors">
            <div class="w-full h-20 rounded bg-white overflow-hidden">
              <img src="<?= Helpers::e(Helpers::baseUrl('/uploads/assets/item_macbook_pro.jpg')) ?>" alt="Laptop" class="w-full h-full object-cover group-hover:scale-105 transition-transform">
            </div>
            <span class="font-label text-label-md text-on-surface">Laptop</span>
          </a>
          <a href="<?= Helpers::e(Helpers::baseUrl('/katalog?cat=Perangkat+Kerja')) ?>" class="flex flex-col items-center gap-xs group p-xs rounded-lg bg-[#F5F3F1] border border-border-subtle hover:border-[#6A5C56] transition-colors">
            <div class="w-full h-20 rounded bg-white overflow-hidden">
              <img src="<?= Helpers::e(Helpers::baseUrl('/uploads/assets/item_dell_ultrasharp.jpg')) ?>" alt="Monitor 4K" class="w-full h-full object-cover group-hover:scale-105 transition-transform">
            </div>
            <span class="font-label text-label-md text-on-surface">Monitor</span>
          </a>
          <a href="<?= Helpers::e(Helpers::baseUrl('/katalog?cat=Furnitur')) ?>" class="flex flex-col items-center gap-xs group p-xs rounded-lg bg-[#F5F3F1] border border-border-subtle hover:border-[#6A5C56] transition-colors">
            <div class="w-full h-20 rounded bg-white overflow-hidden">
              <img src="<?= Helpers::e(Helpers::baseUrl('/uploads/assets/item_herman_miller.jpg')) ?>" alt="Kursi Ergonomis" class="w-full h-full object-cover group-hover:scale-105 transition-transform">
            </div>
            <span class="font-label text-label-md text-on-surface">Kursi Kerja</span>
          </a>
          <a href="<?= Helpers::e(Helpers::baseUrl('/katalog?cat=Aksesoris')) ?>" class="flex flex-col items-center gap-xs group p-xs rounded-lg bg-[#F5F3F1] border border-border-subtle hover:border-[#6A5C56] transition-colors">
            <div class="w-full h-20 rounded bg-white overflow-hidden">
              <img src="<?= Helpers::e(Helpers::baseUrl('/uploads/assets/item_keychron_q1.jpg')) ?>" alt="Aksesoris" class="w-full h-full object-cover group-hover:scale-105 transition-transform">
            </div>
            <span class="font-label text-label-md text-on-surface">Aksesoris</span>
          </a>
        </div>
      </div>
    </section>

    <!-- Section 3: Lelang Segera Berakhir ("Deals of the Day" Showcase + 3 Stacked Cards) -->
    <?php if ($featuredDeal): ?>
      <section id="deals" class="bg-[#F5F3F1] border border-border-subtle rounded-lg p-xl grid grid-cols-1 lg:grid-cols-12 gap-lg items-stretch">
        <!-- Left Featured Deal Card (8 cols) -->
        <div class="lg:col-span-8 bg-white border border-border-subtle rounded-lg overflow-hidden flex flex-col">
          <div class="bg-white border-b border-border-subtle px-xl py-md flex items-center justify-between gap-md flex-wrap">
            <div class="flex items-center gap-md">
              <h2 class="font-title text-title-md uppercase text-on-surface">Lelang Segera Berakhir</h2>
              <span class="px-md py-xs rounded-full bg-[#EF4444] text-white font-label text-label-sm">HOT DEALS</span>
            </div>
            <a href="<?= Helpers::e($featuredDeal['url']) ?>" class="font-label text-label-sm text-[#6A5C56] hover:underline">
              Buka Dashboard Lelang →
            </a>
          </div>

          <div class="p-xl grid grid-cols-1 md:grid-cols-12 gap-xl items-center flex-1">
            <!-- Thumbnails + Main Photo -->
            <div class="md:col-span-5 flex flex-col gap-md">
              <div class="relative aspect-square rounded-md overflow-hidden bg-white border border-border-subtle">
                <img
                  src="<?= Helpers::e($featuredDeal['image']) ?>"
                  onerror="this.onerror=null;this.src='<?= Helpers::e($featuredDeal['fallback']) ?>'"
                  alt="<?= Helpers::e($featuredDeal['title']) ?>"
                  class="w-full h-full object-cover"
                >
                <span class="absolute top-sm left-sm px-sm py-xs rounded-full bg-[#6A5C56] text-white font-label text-label-sm">
                  <?= (int) $featuredDeal['unique_bidders'] ?> Penawar
                </span>
              </div>
              <?php if (count($featuredDeal['images']) > 1): ?>
                <div class="grid grid-cols-3 gap-sm">
                  <?php foreach (array_slice($featuredDeal['images'], 0, 3) as $thumb): ?>
                    <img src="<?= Helpers::e($thumb) ?>" alt="" class="h-16 w-full object-cover rounded border border-border-subtle bg-surface">
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </div>

            <!-- Details, Price, Countdown -->
            <div class="md:col-span-7 flex flex-col gap-md">
              <h3 class="font-headline text-headline-md text-on-surface">
                <?= Helpers::e($featuredDeal['title']) ?>
              </h3>
              <p class="font-body text-body-md text-gray-caption line-clamp-3">
                <?= Helpers::e($featuredDeal['description']) ?>
              </p>

              <div class="flex items-baseline gap-md pt-sm border-t border-border-subtle flex-wrap">
                <span class="font-headline text-headline-md text-[#EF4444] tabular-nums"><?= Helpers::e(Helpers::formatRupiah($featuredDeal['current_bid'])) ?></span>
                <span class="font-body text-body-md text-gray-caption line-through tabular-nums">Open Bid: <?= Helpers::e(Helpers::formatRupiah($featuredDeal['open_bid'])) ?></span>
              </div>

              <div class="bg-[#F5F3F1] border border-border-subtle rounded-md p-md flex flex-col gap-sm">
                <span class="font-label text-label-sm uppercase tracking-wider text-gray-caption">Sisa Waktu Penawaran</span>
                <div class="grid grid-cols-4 gap-sm text-center">
                  <div class="bg-[#1B1E28] text-white rounded py-sm">
                    <div id="deal-days" class="font-title text-title-lg tabular-nums"><?= str_pad((string) $dealDays, 2, '0', STR_PAD_LEFT) ?></div>
                    <div class="font-label text-label-sm text-slate-300">Hari</div>
                  </div>
                  <div class="bg-[#1B1E28] text-white rounded py-sm">
                    <div id="deal-hours" class="font-title text-title-lg tabular-nums"><?= str_pad((string) $dealHours, 2, '0', STR_PAD_LEFT) ?></div>
                    <div class="font-label text-label-sm text-slate-300">Jam</div>
                  </div>
                  <div class="bg-[#1B1E28] text-white rounded py-sm">
                    <div id="deal-mins" class="font-title text-title-lg tabular-nums"><?= str_pad((string) $dealMins, 2, '0', STR_PAD_LEFT) ?></div>
                    <div class="font-label text-label-sm text-slate-300">Menit</div>
                  </div>
                  <div class="bg-[#EF4444] text-white rounded py-sm">
                    <div id="deal-seconds" class="font-title text-title-lg tabular-nums"><?= str_pad((string) $dealSecs, 2, '0', STR_PAD_LEFT) ?></div>
                    <div class="font-label text-label-sm text-red-100">Detik</div>
                  </div>
                </div>
                <div class="flex items-center justify-between pt-xs gap-sm flex-wrap">
                  <span class="font-label text-label-sm text-on-surface">Pemimpin: <?= Helpers::e($featuredDeal['top_bidder']) ?></span>
                  <span class="px-sm py-0.5 rounded-full bg-[#E0F2FE] text-[#0369A1] border border-[#BAE6FD] font-label text-label-sm tabular-nums"><?= Helpers::e($featuredDeal['increment_label']) ?></span>
                </div>
                <div class="flex flex-wrap items-center gap-sm font-label text-label-sm tabular-nums pt-xs border-t border-border-subtle">
                  <span class="inline-flex items-center gap-xs text-[#16A34A]">
                    <span class="material-symbols-outlined text-label-md" aria-hidden="true">schedule</span>
                    <span><?= Helpers::e($featuredDeal['open_date']) ?></span>
                  </span>
                  <span class="text-border-strong">•</span>
                  <span class="inline-flex items-center gap-xs text-[#DC2626]">
                    <span class="material-symbols-outlined text-label-md" aria-hidden="true">event</span>
                    <span><?= Helpers::e($featuredDeal['close_date']) ?></span>
                  </span>
                </div>
              </div>

              <a href="<?= Helpers::e($featuredDeal['url']) ?>" class="w-full inline-flex items-center justify-center gap-xs px-lg py-md rounded bg-ink text-on-ink hover:bg-cold-blue hover:text-on-cold-blue transition-colors">
                <span class="font-label text-label-lg">Masuk Dashboard Lelang →</span>
              </a>
            </div>
          </div>
        </div>

        <!-- Right 3 Stacked Promo/Hot Cards (4 cols) -->
        <div class="lg:col-span-4 flex flex-col gap-md">
          <?php
            $stackSolidOverlays = [
              'bg-[#1B1E28]/75',
              'bg-[#6A5C56]/80',
              'bg-[#C25E44]/80',
            ];
          ?>
          <?php foreach ($stackedDeals as $sIdx => $deal): ?>
            <?php
              $sRem = (int) $deal['remaining_seconds'];
              $sD = (int) floor($sRem / 86400);
              $sH = (int) floor(($sRem % 86400) / 3600);
              $sM = (int) floor(($sRem % 3600) / 60);
              $sLabel = $sD > 0 ? "{$sD}h " . str_pad((string)$sH, 2, '0', STR_PAD_LEFT) . "j lagi" : str_pad((string)$sH, 2, '0', STR_PAD_LEFT) . "j " . str_pad((string)$sM, 2, '0', STR_PAD_LEFT) . "m lagi";
              $badgeCls = $deal['is_urgent'] ? 'bg-[#EF4444] text-white' : 'bg-white text-[#111827]';
              $overlayCls = $stackSolidOverlays[$sIdx % count($stackSolidOverlays)];
            ?>
            <a href="<?= Helpers::e($deal['url']) ?>" class="relative flex-1 min-h-[120px] rounded-lg overflow-hidden bg-[#1B1E28] group">
              <img
                src="<?= Helpers::e($deal['image']) ?>"
                onerror="this.onerror=null;this.src='<?= Helpers::e($deal['fallback']) ?>'"
                alt="<?= Helpers::e($deal['title']) ?>"
                class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition-transform"
              >
              <div class="absolute inset-0 <?= $overlayCls ?>" aria-hidden="true"></div>
              <div class="relative z-10 p-lg h-full flex flex-col justify-between">
                <span class="self-start px-sm py-xs rounded-full <?= $badgeCls ?> font-label text-label-sm tabular-nums"><?= Helpers::e($sLabel) ?></span>
                <div>
                  <h3 class="font-title text-title-md text-white line-clamp-1"><?= Helpers::e($deal['title']) ?></h3>
                  <p class="font-label text-label-md text-white/90 tabular-nums">Bid Tertinggi: <?= Helpers::e(Helpers::formatRupiah($deal['current_bid'])) ?></p>
                </div>
              </div>
            </a>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endif; ?>

    <!-- Section 4: Full-Width Clean Charcoal Promo Strip -->
    <section class="relative rounded-lg overflow-hidden bg-[#1B1E28] text-white">
      <img src="<?= Helpers::e(Helpers::baseUrl('/uploads/cms/login_maka_lounge.jpg')) ?>" alt="Kurasi ruang kerja MAKA" class="absolute inset-0 w-full h-full object-cover opacity-30">
      <div class="relative z-10 px-2xl py-xl flex flex-col md:flex-row items-start md:items-center justify-between gap-lg">
        <div class="flex flex-col gap-xs">
          <span class="font-label text-label-sm uppercase tracking-wider text-stone-300">PERIODE LELANG AKTIF</span>
          <h2 class="font-headline text-headline-md text-white">
            Semua aset telah melalui factory reset &amp; uji kelayakan tim IT Operations.
          </h2>
        </div>
        <a href="<?= Helpers::e(Helpers::baseUrl('/katalog')) ?>" class="px-xl py-md rounded bg-white text-[#111827] hover:bg-[#6A5C56] hover:text-white font-label text-label-lg whitespace-nowrap transition-colors">
          Lihat Semua Aset →
        </a>
      </div>
    </section>

    <!-- Section 5: Tabbed Main Auction Catalog Grid -->
    <section id="katalog" class="bg-surface-elevated border border-border-subtle rounded-lg p-md sm:p-xl flex flex-col gap-xl">
      <!-- Tabs & Sort Bar -->
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-md pb-lg border-b border-border-subtle">
        <div class="flex flex-wrap items-center gap-sm">
          <button type="button" data-status-tab="Semua" class="status-tab px-lg py-sm rounded-full bg-ink text-on-ink font-label text-label-md transition-colors">
            Semua Aset (<?= $totalCount ?>)
          </button>
          <button type="button" data-status-tab="ongoing" class="status-tab px-lg py-sm rounded-full bg-surface text-on-surface border border-border-subtle font-label text-label-md hover:border-ink transition-colors">
            Sedang Berlangsung (<?= $ongoingCount ?>)
          </button>
          <button type="button" data-status-tab="upcoming" class="status-tab px-lg py-sm rounded-full bg-surface text-on-surface border border-border-subtle font-label text-label-md hover:border-ink transition-colors">
            Akan Datang (<?= $upcomingCount ?>)
          </button>
        </div>

        <div class="flex items-center gap-md">
          <span id="catalog-count" class="font-body text-body-md text-gray-caption tabular-nums">Menampilkan <?= $totalCount ?> aset</span>
          <select id="catalog-sort" aria-label="Urutkan aset" class="pl-md pr-2xl py-sm rounded bg-surface border border-border-subtle font-label text-label-md text-on-surface focus:border-cold-blue focus:ring-1 focus:ring-cold-blue">
            <option value="ending-soon">Segera Berakhir</option>
            <option value="lowest-price">Harga Terendah</option>
            <option value="highest-price">Harga Tertinggi</option>
            <option value="most-popular">Paling Ramai</option>
          </select>
        </div>
      </div>

      <!-- 4-Column Desktop / 2-Column Mobile Product Grid -->
      <div id="catalog-grid" class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-sm sm:gap-lg items-stretch"></div>

      <div id="catalog-empty" class="hidden py-3xl text-center flex-col items-center gap-md">
        <span class="material-symbols-outlined text-display-lg text-cold-blue" aria-hidden="true">inventory_2</span>
        <h3 class="font-title text-title-lg text-on-surface">Tidak ada aset yang cocok</h3>
        <button id="reset-btn" type="button" class="px-lg py-sm rounded bg-ink text-on-ink font-label text-label-md">Reset Filter</button>
      </div>

      <div class="pt-sm flex justify-center">
        <a href="<?= Helpers::e(Helpers::baseUrl('/katalog')) ?>" class="inline-flex items-center justify-center gap-sm px-2xl py-md rounded-full bg-[#111827] text-white hover:bg-[#6A5C56] font-label text-label-lg transition-colors shadow-sm">
          <span>Lihat Selengkapnya</span>
          <span class="material-symbols-outlined text-title-md" aria-hidden="true">arrow_forward</span>
        </a>
      </div>
    </section>

    <!-- Section 6: 3-Column Category Quick-Explore Cards -->
    <section id="kategori" class="grid grid-cols-1 md:grid-cols-3 gap-lg">
      <div class="bg-[#F6EFE4] border border-amber-200/70 rounded-lg p-xl flex flex-col gap-lg">
        <div class="flex items-center justify-between">
          <h3 class="font-title text-title-md uppercase text-on-surface">Elektronik &amp; Studio</h3>
          <a href="<?= Helpers::e(Helpers::baseUrl('/katalog?cat=Elektronik')) ?>" class="font-label text-label-sm text-[#6A5C56] hover:underline">Lihat →</a>
        </div>
        <div class="grid grid-cols-2 gap-md">
          <a href="<?= Helpers::e(Helpers::baseUrl('/katalog?cat=Elektronik')) ?>" class="flex flex-col items-center gap-xs text-center group">
            <img src="<?= Helpers::e(Helpers::baseUrl('/uploads/assets/item_macbook_pro.jpg')) ?>" alt="MacBook Pro" class="w-20 h-20 rounded-full object-cover border-2 border-white group-hover:border-[#6A5C56] transition-colors">
            <span class="font-label text-label-md text-on-surface">Laptop Kerja</span>
          </a>
          <a href="<?= Helpers::e(Helpers::baseUrl('/katalog?cat=Elektronik')) ?>" class="flex flex-col items-center gap-xs text-center group">
            <img src="<?= Helpers::e(Helpers::baseUrl('/uploads/assets/item_ipad_pro.jpg')) ?>" alt="iPad Pro" class="w-20 h-20 rounded-full object-cover border-2 border-white group-hover:border-[#6A5C56] transition-colors">
            <span class="font-label text-label-md text-on-surface">Tablet &amp; Stylus</span>
          </a>
        </div>
      </div>

      <div class="bg-[#F5F3F1] border border-border-subtle rounded-lg p-xl flex flex-col gap-lg">
        <div class="flex items-center justify-between">
          <h3 class="font-title text-title-md uppercase text-on-surface">Furnitur Ergonomis</h3>
          <a href="<?= Helpers::e(Helpers::baseUrl('/katalog?cat=Furnitur')) ?>" class="font-label text-label-sm text-[#6A5C56] hover:underline">Lihat →</a>
        </div>
        <div class="grid grid-cols-2 gap-md">
          <a href="<?= Helpers::e(Helpers::baseUrl('/katalog?cat=Furnitur')) ?>" class="flex flex-col items-center gap-xs text-center group">
            <img src="<?= Helpers::e(Helpers::baseUrl('/uploads/assets/item_herman_miller.jpg')) ?>" alt="Kursi Aeron" class="w-20 h-20 rounded-full object-cover border-2 border-white group-hover:border-[#6A5C56] transition-colors">
            <span class="font-label text-label-md text-on-surface">Kursi Mesh</span>
          </a>
          <a href="<?= Helpers::e(Helpers::baseUrl('/katalog?cat=Furnitur')) ?>" class="flex flex-col items-center gap-xs text-center group">
            <img src="<?= Helpers::e(Helpers::baseUrl('/uploads/assets/item_standing_desk.jpg')) ?>" alt="Standing Desk" class="w-20 h-20 rounded-full object-cover border-2 border-white group-hover:border-[#6A5C56] transition-colors">
            <span class="font-label text-label-md text-on-surface">Standing Desk</span>
          </a>
        </div>
      </div>

      <div class="bg-[#F3EFEC] border border-stone-200 rounded-lg p-xl flex flex-col gap-lg">
        <div class="flex items-center justify-between">
          <h3 class="font-title text-title-md uppercase text-on-surface">Perangkat &amp; Audio</h3>
          <a href="<?= Helpers::e(Helpers::baseUrl('/katalog?cat=Perangkat+Kerja')) ?>" class="font-label text-label-sm text-[#6A5C56] hover:underline">Lihat →</a>
        </div>
        <div class="grid grid-cols-2 gap-md">
          <a href="<?= Helpers::e(Helpers::baseUrl('/katalog?cat=Perangkat+Kerja')) ?>" class="flex flex-col items-center gap-xs text-center group">
            <img src="<?= Helpers::e(Helpers::baseUrl('/uploads/assets/item_dell_ultrasharp.jpg')) ?>" alt="Monitor 4K" class="w-20 h-20 rounded-full object-cover border-2 border-white group-hover:border-[#6A5C56] transition-colors">
            <span class="font-label text-label-md text-on-surface">Monitor 4K</span>
          </a>
          <a href="<?= Helpers::e(Helpers::baseUrl('/katalog?cat=Aksesoris')) ?>" class="flex flex-col items-center gap-xs text-center group">
            <img src="<?= Helpers::e(Helpers::baseUrl('/uploads/assets/item_sony_wh1000xm5.jpg')) ?>" alt="Headphone ANC" class="w-20 h-20 rounded-full object-cover border-2 border-white group-hover:border-[#6A5C56] transition-colors">
            <span class="font-label text-label-md text-on-surface">Audio &amp; Gear</span>
          </a>
        </div>
      </div>
    </section>

    <!-- Section 7: Aturan Lelang Internal MAKA (Warm Brown #A8673A) -->
    <section id="aturan" class="bg-[#A8673A] text-white rounded-lg p-2xl">
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-xl items-center">
        <div class="lg:col-span-4 flex flex-col gap-xs">
          <span class="font-label text-label-sm uppercase tracking-wider text-amber-100">PANDUAN KARYAWAN</span>
          <h2 class="font-headline text-headline-lg uppercase text-white">ATURAN LELANG INTERNAL</h2>
        </div>
        <div class="lg:col-span-8 grid grid-cols-1 sm:grid-cols-3 gap-md">
          <div class="bg-white/15 border border-white/20 rounded-md p-lg flex flex-col gap-xs">
            <span class="w-9 h-9 rounded-md bg-white/15 text-white flex items-center justify-center mb-xs">
              <span class="material-symbols-outlined text-title-lg" aria-hidden="true">verified_user</span>
            </span>
            <h3 class="font-title text-title-md text-white">Khusus Karyawan Aktif</h3>
            <p class="font-body text-body-md text-amber-50">Terverifikasi melalui NIP dan divisi resmi untuk menjamin transparansi.</p>
          </div>
          <div class="bg-white/15 border border-white/20 rounded-md p-lg flex flex-col gap-xs">
            <span class="w-9 h-9 rounded-md bg-white/15 text-white flex items-center justify-center mb-xs">
              <span class="material-symbols-outlined text-title-lg" aria-hidden="true">gavel</span>
            </span>
            <h3 class="font-title text-title-md text-white">Kelipatan Bid Mengikat</h3>
            <p class="font-body text-body-md text-amber-50">Setiap kenaikan tawaran mengikuti kelipatan tetap yang tertera pada kartu aset.</p>
          </div>
          <div class="bg-white/15 border border-white/20 rounded-md p-lg flex flex-col gap-xs">
            <span class="w-9 h-9 rounded-md bg-white/15 text-white flex items-center justify-center mb-xs">
              <span class="material-symbols-outlined text-title-lg" aria-hidden="true">receipt_long</span>
            </span>
            <h3 class="font-title text-title-md text-white">Serah Terima GA/IT</h3>
            <p class="font-body text-body-md text-amber-50">Pemenang dihubungi tim GA/IT maksimal 1x24 jam setelah waktu lelang ditutup.</p>
          </div>
        </div>
      </div>
    </section>

  </main>

<?php require __DIR__ . '/../partials/footer.php'; ?>

  <script>
    const AUCTION_ITEMS = <?= json_encode($assetsJson, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    let activeCategory = "Semua";
    let activeStatus = "Semua";

    function renderCatalog() {
      const q = document.getElementById("catalog-search").value.trim().toLowerCase();
      const sortVal = document.getElementById("catalog-sort").value;

      let filtered = AUCTION_ITEMS.filter(item => {
        const matchQ = !q ||
          item.title.toLowerCase().includes(q) ||
          item.asset_code.toLowerCase().includes(q) ||
          item.description.toLowerCase().includes(q) ||
          item.category.toLowerCase().includes(q);
        const matchCat = activeCategory === "Semua" || item.category === activeCategory;
        const matchStatus = activeStatus === "Semua" || item.phase === activeStatus;
        return matchQ && matchCat && matchStatus;
      });

      if (sortVal === "ending-soon") {
        const rank = { ongoing: 0, upcoming: 1, closed: 2 };
        filtered.sort((a, b) => (rank[a.phase] - rank[b.phase]) || (a.remaining_seconds - b.remaining_seconds));
      } else if (sortVal === "lowest-price") {
        filtered.sort((a, b) => a.current_bid - b.current_bid);
      } else if (sortVal === "highest-price") {
        filtered.sort((a, b) => b.current_bid - a.current_bid);
      } else if (sortVal === "most-popular") {
        filtered.sort((a, b) => (b.unique_bidders - a.unique_bidders) || (b.total_bids - a.total_bids));
      }

      const visibleItems = filtered.slice(0, 8);
      const grid = document.getElementById("catalog-grid");
      const empty = document.getElementById("catalog-empty");
      document.getElementById("catalog-count").textContent = `Menampilkan ${visibleItems.length} dari ${filtered.length} aset`;

      if (visibleItems.length === 0) {
        grid.innerHTML = "";
        empty.classList.remove("hidden");
        empty.classList.add("flex");
      } else {
        empty.classList.add("hidden");
        empty.classList.remove("flex");
        grid.innerHTML = visibleItems.map(createAuctionCardHTML).join("");
      }
    }

    document.addEventListener("DOMContentLoaded", () => {
      renderCatalog();

      document.getElementById("catalog-search")?.addEventListener("input", renderCatalog);
      document.getElementById("catalog-sort")?.addEventListener("change", renderCatalog);
      document.getElementById("top-category-select")?.addEventListener("change", e => {
        activeCategory = e.target.value;
        renderCatalog();
        document.getElementById("katalog").scrollIntoView({ behavior: "smooth" });
      });

      document.getElementById("search-submit-btn")?.addEventListener("click", () => {
        renderCatalog();
        document.getElementById("katalog").scrollIntoView({ behavior: "smooth" });
      });

      document.querySelectorAll(".cat-quick-btn").forEach(btn => {
        btn.addEventListener("click", () => {
          activeCategory = btn.getAttribute("data-cat-filter");
          const sel = document.getElementById("top-category-select");
          if (sel) sel.value = activeCategory;
          renderCatalog();
          document.getElementById("katalog").scrollIntoView({ behavior: "smooth" });
        });
      });

      document.querySelectorAll(".status-tab").forEach(tab => {
        tab.addEventListener("click", () => {
          activeStatus = tab.getAttribute("data-status-tab");
          document.querySelectorAll(".status-tab").forEach(t => {
            t.classList.remove("bg-ink", "text-on-ink");
            t.classList.add("bg-surface", "text-on-surface", "border", "border-border-subtle");
          });
          tab.classList.add("bg-ink", "text-on-ink");
          tab.classList.remove("bg-surface", "text-on-surface", "border", "border-border-subtle");
          renderCatalog();
        });
      });

      document.getElementById("reset-btn")?.addEventListener("click", () => {
        activeCategory = "Semua";
        activeStatus = "Semua";
        document.getElementById("catalog-search").value = "";
        const sel = document.getElementById("top-category-select");
        if (sel) sel.value = "Semua";
        renderCatalog();
      });

      // Tick countdown on featured deal + catalog cards
      let dealRemaining = <?= (int) $dealRem ?>;
      setInterval(() => {
        if (dealRemaining > 0) {
          dealRemaining -= 1;
          const dEl = document.getElementById("deal-days");
          const hEl = document.getElementById("deal-hours");
          const mEl = document.getElementById("deal-mins");
          const sEl = document.getElementById("deal-seconds");
          if (dEl && hEl && mEl && sEl) {
            dEl.textContent = String(Math.floor(dealRemaining / 86400)).padStart(2, "0");
            hEl.textContent = String(Math.floor((dealRemaining % 86400) / 3600)).padStart(2, "0");
            mEl.textContent = String(Math.floor((dealRemaining % 3600) / 60)).padStart(2, "0");
            sEl.textContent = String(dealRemaining % 60).padStart(2, "0");
          }
        }

        AUCTION_ITEMS.forEach(item => {
          if (item.phase === "ongoing" && item.remaining_seconds > 0) {
            item.remaining_seconds -= 1;
            if (item.remaining_seconds <= 0) item.phase = "closed";
          }
          document.querySelectorAll(`[data-card-cd="${item.id}"]`).forEach(el => {
            el.textContent = formatShortCountdown(item);
          });
        });
      }, 1000);
    });
  </script>

</body>
</html>
