<?php
use App\Core\Helpers;

$pageTitle = 'Katalog Produk Lelang — lelang.maka.id';
$bodyClass = 'min-h-screen bg-surface text-on-surface font-body antialiased selection:bg-cold-blue selection:text-on-cold-blue flex flex-col';
require __DIR__ . '/../partials/head.php';
require __DIR__ . '/../partials/auction_card_js.php';

$isHomePage = false;
$inlineCatalogSearch = true;
$activeNav = 'katalog';
$selectedCategory = $initialCategory ?? 'Semua';
$searchQueryValue = $initialQuery ?? '';

$serializedCatalog = array_map($serializeAuctionItem, $assets ?? []);
$serializedTop = array_map($serializeAuctionItem, $topAuctions ?? []);

// Compute live category counts & representative images from hydrated assets
$categoryCounts = [];
$categoryImages = [];
foreach ($serializedCatalog as $row) {
    $cat = (string) ($row['category'] ?? 'Lainnya');
    $categoryCounts[$cat] = ($categoryCounts[$cat] ?? 0) + 1;
    if (!isset($categoryImages[$cat]) && !empty($row['image'])) {
        $categoryImages[$cat] = $row['image'];
    }
}
$totalAssetsCount = count($serializedCatalog);

// Pick promo banner assets dynamically with local fallbacks
$rightPromoAsset = null;
$sidebarPromoAsset = null;
foreach ($serializedCatalog as $row) {
    if (!$rightPromoAsset && stripos((string) $row['title'], 'iPad') !== false) {
        $rightPromoAsset = $row;
    }
    if (!$sidebarPromoAsset && (($row['phase'] ?? '') === 'upcoming' || stripos((string) $row['title'], 'Kamera') !== false || stripos((string) $row['title'], 'Alpha') !== false)) {
        $sidebarPromoAsset = $row;
    }
}
if (!$rightPromoAsset && !empty($serializedCatalog)) {
    $rightPromoAsset = $serializedCatalog[min(4, count($serializedCatalog) - 1)];
}
if (!$sidebarPromoAsset && !empty($serializedCatalog)) {
    $sidebarPromoAsset = $serializedCatalog[count($serializedCatalog) - 1];
}

// Popular category tiles matching mockup with soft solid pastel accents
$popularTiles = [
    [
        'category'  => 'Elektronik',
        'label'     => 'Laptop & Tablet',
        'image'     => $categoryImages['Elektronik'] ?? Helpers::baseUrl('uploads/assets/item_macbook_pro.jpg'),
        'alt'       => 'Laptop & Tablet',
        'tileClass' => 'bg-[#F5F3F1] border-border-subtle hover:border-[#6A5C56]',
    ],
    [
        'category'  => 'Furnitur',
        'label'     => 'Kursi & Meja',
        'image'     => $categoryImages['Furnitur'] ?? Helpers::baseUrl('uploads/assets/item_herman_miller.jpg'),
        'alt'       => 'Furnitur',
        'tileClass' => 'bg-[#F6EFE4] border-amber-200/70 hover:border-[#6A5C56]',
    ],
    [
        'category'  => 'Perangkat Kerja',
        'label'     => 'Monitor & Kamera',
        'image'     => $categoryImages['Perangkat Kerja'] ?? Helpers::baseUrl('uploads/assets/item_dell_ultrasharp.jpg'),
        'alt'       => 'Perangkat Kerja',
        'tileClass' => 'bg-[#F3EFEC] border-stone-200 hover:border-[#6A5C56]',
    ],
    [
        'category'  => 'Aksesoris',
        'label'     => 'Keyboard & Audio',
        'image'     => $categoryImages['Aksesoris'] ?? Helpers::baseUrl('uploads/assets/item_keychron_q1.jpg'),
        'alt'       => 'Aksesoris',
        'tileClass' => 'bg-[#F5F3F1] border-border-subtle hover:border-[#6A5C56]',
    ],
];

// Sidebar category items preserving DB categories
$sidebarCategories = [
    ['value' => 'Elektronik', 'label' => 'Elektronik'],
    ['value' => 'Furnitur', 'label' => 'Furnitur Kantor'],
    ['value' => 'Perangkat Kerja', 'label' => 'Perangkat Kerja'],
    ['value' => 'Aksesoris', 'label' => 'Aksesoris Studio'],
];
$knownSidebarValues = array_column($sidebarCategories, 'value');
foreach (($categories ?? []) as $catName) {
    if (!in_array($catName, $knownSidebarValues, true)) {
        $sidebarCategories[] = ['value' => $catName, 'label' => $catName];
    }
}

$heroSlides = [
    [
        'title' => 'Perangkat Kerja & Elektronik Studio',
        'desc'  => 'Unit eks studio terverifikasi tim IT Operations dengan kondisi prima dan garansi serah terima internal.',
        'image' => Helpers::baseUrl('uploads/assets/item_sony_wh1000xm5.jpg'),
        'alt'   => 'Perangkat audio dan kerja studio MAKA',
        'cat'   => 'Semua',
    ],
    [
        'title' => 'MacBook & Tablet Eks Engineering',
        'desc'  => 'Perangkat komputasi performa tinggi telah melalui factory reset aman dan inspeksi menyeluruh.',
        'image' => Helpers::baseUrl('uploads/assets/item_macbook_pro.jpg'),
        'alt'   => 'Laptop MacBook Pro MAKA',
        'cat'   => 'Elektronik',
    ],
    [
        'title' => 'Furnitur Ergonomis Ruang Kerja',
        'desc'  => 'Kursi ergonomis dan standing desk solid siap pakai kembali untuk mendukung produktivitas.',
        'image' => Helpers::baseUrl('uploads/assets/item_standing_desk.jpg'),
        'alt'   => 'Meja kerja dan kursi ergonomis MAKA',
        'cat'   => 'Furnitur',
    ],
];
?>

  <!-- Sticky Marketplace Header -->
  <?php include __DIR__ . '/../partials/user_navbar.php'; ?>

  <main class="w-full max-w-[1440px] mx-auto px-lg md:px-2xl lg:px-page-x py-xl flex flex-col gap-lg flex-1">

    <!-- Breadcrumb Bar -->
    <nav aria-label="Breadcrumb" class="bg-surface-elevated border border-border-subtle rounded-lg px-xl py-md flex items-center gap-sm">
      <a href="<?= Helpers::e(Helpers::baseUrl()) ?>" data-design-text-token="label-md" class="font-label text-label-md text-gray-caption hover:text-on-surface transition-colors">Beranda</a>
      <span data-design-text-token="label-md" class="font-label text-label-md text-gray-caption">/</span>
      <span data-design-text-token="label-md" class="font-label text-label-md text-on-surface">Katalog Produk Lelang</span>
    </nav>

    <!-- Category Hero Banner Card (2-Panel Top Banner) -->
    <section class="bg-surface-elevated border border-border-subtle rounded-lg p-xl flex flex-col gap-lg">
      <h1 data-design-text-token="title-lg" class="font-title text-title-lg uppercase text-on-surface">
        KATALOG ASET LELANG INTERNAL
      </h1>

      <div class="grid grid-cols-1 lg:grid-cols-12 gap-md">
        <!-- Left Wide Feature Banner (8 cols) -->
        <div class="lg:col-span-8 relative min-h-[240px] rounded-md overflow-hidden bg-[#1B1E28] flex items-center">
          <img id="catalog-banner-img" src="<?= Helpers::e($heroSlides[0]['image']) ?>" alt="<?= Helpers::e($heroSlides[0]['alt']) ?>" class="absolute inset-0 w-full h-full object-cover transition-opacity duration-300">
          <div class="absolute inset-0 bg-[#1B1E28]/70" aria-hidden="true"></div>
          <div class="relative z-10 p-2xl max-w-md flex flex-col items-start gap-md">
            <h2 id="catalog-banner-title" data-design-text-token="headline-md" class="font-headline text-headline-md text-on-deep-blue">
              <?= Helpers::e($heroSlides[0]['title']) ?>
            </h2>
            <p id="catalog-banner-desc" data-design-text-token="body-md" class="font-body text-body-md text-on-deep-blue-muted">
              <?= Helpers::e($heroSlides[0]['desc']) ?>
            </p>
            <a href="#katalog-utama" id="catalog-banner-cta" class="px-xl py-sm rounded-full bg-white-canvas text-on-white-canvas hover:bg-cold-blue hover:text-on-cold-blue font-label text-label-md transition-colors">
              Lihat Lelang Aktif
            </a>
          </div>
          <div class="absolute bottom-md right-lg z-10 flex items-center gap-xs">
            <button id="banner-prev-btn" type="button" aria-label="Slide sebelumnya" class="w-7 h-7 rounded-full bg-white-canvas/90 text-on-white-canvas hover:bg-cold-blue hover:text-on-cold-blue flex items-center justify-center transition-colors">
              <span class="material-symbols-outlined text-body-md" aria-hidden="true">chevron_left</span>
            </button>
            <span id="banner-counter" class="px-md py-xs rounded-full bg-white-canvas text-on-white-canvas font-label text-label-sm tabular-nums">
              1 / 3
            </span>
            <button id="banner-next-btn" type="button" aria-label="Slide berikutnya" class="w-7 h-7 rounded-full bg-white-canvas/90 text-on-white-canvas hover:bg-cold-blue hover:text-on-cold-blue flex items-center justify-center transition-colors">
              <span class="material-symbols-outlined text-body-md" aria-hidden="true">chevron_right</span>
            </button>
          </div>
        </div>

        <!-- Right Compact Promo Banner (4 cols) -->
        <?php if ($rightPromoAsset): ?>
        <div class="lg:col-span-4 relative min-h-[240px] rounded-md overflow-hidden bg-[#6A5C56] flex flex-col justify-between p-xl">
          <img src="<?= Helpers::e($rightPromoAsset['image']) ?>" onerror="this.onerror=null;this.src='<?= Helpers::e($rightPromoAsset['fallback']) ?>'" alt="<?= Helpers::e($rightPromoAsset['title']) ?>" class="absolute inset-0 w-full h-full object-cover opacity-35">
          <div class="relative z-10 flex items-start justify-between gap-md">
            <div class="flex flex-col gap-xs min-w-0">
              <h3 data-design-text-token="title-lg" class="font-title text-title-lg text-white line-clamp-2"><?= Helpers::e($rightPromoAsset['title']) ?></h3>
              <p data-design-text-token="body-md" class="font-body text-body-md text-[#EDE8E4] tabular-nums">
                Bid Tertinggi <?= Helpers::e(Helpers::formatRupiah((float) $rightPromoAsset['current_bid'])) ?>
              </p>
            </div>
            <a href="<?= Helpers::e($rightPromoAsset['url']) ?>" class="px-md py-sm rounded-full bg-white text-[#111827] hover:bg-[#111827] hover:text-white font-label text-label-sm whitespace-nowrap shrink-0 transition-colors">
              Tawar →
            </a>
          </div>
        </div>
        <?php endif; ?>
      </div>
    </section>

    <!-- Popular Categories Grid Card -->
    <section id="kategori-populer" class="bg-surface-elevated border border-border-subtle rounded-lg p-xl flex flex-col gap-lg">
      <h2 data-design-text-token="title-md" class="font-title text-title-md uppercase text-on-surface">
        KATEGORI POPULER
      </h2>
      <div class="grid grid-cols-2 sm:grid-cols-4 gap-lg">
        <?php foreach ($popularTiles as $tile):
          $tileCount = (int) ($categoryCounts[$tile['category']] ?? 0);
        ?>
        <button type="button" data-cat-tile="<?= Helpers::e($tile['category']) ?>" data-base-tile="<?= Helpers::e($tile['tileClass']) ?>" class="cat-tile flex items-center justify-between gap-md p-md rounded-md border <?= Helpers::e($tile['tileClass']) ?> text-left transition-colors">
          <div class="flex flex-col min-w-0">
            <span data-design-text-token="label-lg" class="font-label text-label-lg text-on-surface truncate"><?= Helpers::e($tile['label']) ?></span>
            <span data-design-text-token="label-sm" class="font-label text-label-sm text-gray-caption tabular-nums"><?= $tileCount ?> Aset</span>
          </div>
          <img src="<?= Helpers::e($tile['image']) ?>" alt="<?= Helpers::e($tile['alt']) ?>" class="w-12 h-12 rounded object-cover shrink-0">
        </button>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- Main Two-Column Catalog Section (Sticky Left Sidebar + Right Product Area) -->
    <section id="katalog-utama" class="bg-surface-elevated border border-border-subtle rounded-lg p-xl flex flex-col lg:flex-row items-start gap-2xl">
      <!-- Left Sticky Sidebar (24% width, stays fixed below sticky navbar when scrolling) -->
      <aside aria-label="Filter dan kategori katalog" class="w-full lg:w-[24%] shrink-0 lg:sticky lg:top-[156px] lg:max-h-[calc(100vh-172px)] lg:overflow-y-auto flex flex-col gap-lg pr-0.5">
        <!-- Categories Box -->
        <div class="bg-surface border border-border-subtle rounded-lg p-lg flex flex-col gap-md">
          <h2 data-design-text-token="title-md" class="font-title text-title-md uppercase text-on-surface">KATEGORI</h2>
          <button type="button" data-sidebar-cat="Semua" class="sidebar-cat-btn w-full px-md py-sm rounded bg-surface-elevated border border-border-subtle font-label text-label-md text-on-surface text-left hover:border-ink transition-colors">
            Semua Kategori (<?= $totalAssetsCount ?>)
          </button>
          <div class="flex flex-col gap-xs pl-xs">
            <?php foreach ($sidebarCategories as $sCat):
              $sCount = (int) ($categoryCounts[$sCat['value']] ?? 0);
            ?>
            <button type="button" data-sidebar-cat="<?= Helpers::e($sCat['value']) ?>" class="sidebar-cat-btn py-xs text-left font-body text-body-md text-gray-caption hover:text-on-surface transition-colors">
              <?= Helpers::e($sCat['label']) ?> (<?= $sCount ?>)
            </button>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Filters Box -->
        <div class="bg-surface border border-border-subtle rounded-lg p-lg flex flex-col gap-lg">
          <div class="flex items-center justify-between pb-sm border-b border-border-subtle">
            <h2 data-design-text-token="title-md" class="font-title text-title-md uppercase text-on-surface">FILTER</h2>
            <button id="reset-filters-btn" type="button" class="font-label text-label-md text-cold-blue hover:underline">Reset All</button>
          </div>

          <!-- Status Filter -->
          <fieldset class="flex flex-col gap-sm">
            <legend data-design-text-token="label-lg" class="font-label text-label-lg text-on-surface mb-xs">Status Lelang</legend>
            <label class="flex items-center gap-sm cursor-pointer">
              <input type="checkbox" name="status" value="ongoing" checked class="rounded-sm border-border-strong text-cold-blue focus:ring-cold-blue">
              <span data-design-text-token="body-md" class="font-body text-body-md text-on-surface">Sedang Berlangsung</span>
            </label>
            <label class="flex items-center gap-sm cursor-pointer">
              <input type="checkbox" name="status" value="upcoming" checked class="rounded-sm border-border-strong text-cold-blue focus:ring-cold-blue">
              <span data-design-text-token="body-md" class="font-body text-body-md text-on-surface">Akan Datang</span>
            </label>
            <label class="flex items-center gap-sm cursor-pointer">
              <input type="checkbox" name="status" value="closed" checked class="rounded-sm border-border-strong text-cold-blue focus:ring-cold-blue">
              <span data-design-text-token="body-md" class="font-body text-body-md text-on-surface">Lelang Ditutup</span>
            </label>
          </fieldset>

          <!-- Price Range -->
          <div class="flex flex-col gap-sm pt-md border-t border-border-subtle">
            <span data-design-text-token="label-lg" class="font-label text-label-lg text-on-surface">Rentang Harga (Rp)</span>
            <div class="grid grid-cols-2 gap-sm">
              <input id="price-min" type="number" min="0" step="100000" placeholder="Min Rp 0" class="w-full px-sm py-xs rounded bg-surface-elevated border border-border-subtle font-body text-body-md text-on-surface tabular-nums focus:border-cold-blue focus:ring-1 focus:ring-cold-blue">
              <input id="price-max" type="number" min="0" step="100000" placeholder="Max 25jt" class="w-full px-sm py-xs rounded bg-surface-elevated border border-border-subtle font-body text-body-md text-on-surface tabular-nums focus:border-cold-blue focus:ring-1 focus:ring-cold-blue">
            </div>
          </div>

          <!-- Condition Checkboxes -->
          <fieldset class="flex flex-col gap-sm pt-md border-t border-border-subtle">
            <legend data-design-text-token="label-lg" class="font-label text-label-lg text-on-surface mb-xs">Kondisi Unit</legend>
            <label class="flex items-center gap-sm cursor-pointer">
              <input type="checkbox" name="condition" value="grade_a" checked class="rounded-sm border-border-strong text-cold-blue focus:ring-cold-blue">
              <span data-design-text-token="body-md" class="font-body text-body-md text-on-surface">Mulus 95%+</span>
            </label>
            <label class="flex items-center gap-sm cursor-pointer">
              <input type="checkbox" name="condition" value="fullset" checked class="rounded-sm border-border-strong text-cold-blue focus:ring-cold-blue">
              <span data-design-text-token="body-md" class="font-body text-body-md text-on-surface">Lengkap Dus &amp; Charger</span>
            </label>
          </fieldset>
        </div>

        <!-- Bottom Clean Charcoal Sidebar Promo Card -->
        <?php if ($sidebarPromoAsset): ?>
        <a href="<?= Helpers::e($sidebarPromoAsset['url']) ?>" class="relative min-h-[220px] rounded-lg overflow-hidden bg-[#1B1E28] p-lg flex flex-col justify-between group shrink-0">
          <img src="<?= Helpers::e($sidebarPromoAsset['image']) ?>" onerror="this.onerror=null;this.src='<?= Helpers::e($sidebarPromoAsset['fallback']) ?>'" alt="<?= Helpers::e($sidebarPromoAsset['title']) ?>" class="absolute inset-0 w-full h-full object-cover opacity-35 group-hover:scale-105 transition-transform duration-300">
          <div class="relative z-10 flex flex-col gap-xs">
            <h3 data-design-text-token="title-md" class="font-title text-title-md text-white"><?= Helpers::e($sidebarPromoAsset['title']) ?></h3>
            <span data-design-text-token="label-sm" class="font-label text-label-sm text-stone-300 uppercase">OPEN BID</span>
            <span data-design-text-token="title-lg" class="font-title text-title-lg text-white tabular-nums"><?= Helpers::e(Helpers::formatRupiah((float) $sidebarPromoAsset['open_bid'])) ?></span>
          </div>
          <span class="relative z-10 inline-flex items-center gap-xs font-label text-label-sm text-white group-hover:underline mt-md">
            Lihat Detail Aset →
          </span>
        </a>
        <?php endif; ?>
      </aside>

      <!-- Right Main Product Area (76% width) -->
      <div class="w-full lg:w-[76%] flex flex-col gap-xl min-w-0">
        <!-- Top "LELANG TERPANAS SAAT INI" 4-Col Row -->
        <div class="flex flex-col gap-md pb-xl border-b border-border-subtle">
          <h2 data-design-text-token="title-md" class="font-title text-title-md uppercase text-on-surface">
            LELANG TERPANAS SAAT INI
          </h2>
          <div id="best-seller-grid" class="grid grid-cols-2 sm:grid-cols-2 xl:grid-cols-4 gap-sm sm:gap-md items-stretch">
          </div>
        </div>

        <!-- Control Bar (Results Count + Sort + View Toggle) -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-md pb-md border-b border-border-subtle">
          <p id="catalog-count" data-design-text-token="body-md" class="font-body text-body-md text-on-surface tabular-nums">
            1 – <?= $totalAssetsCount ?> dari <?= $totalAssetsCount ?> aset lelang
          </p>

          <div class="flex items-center gap-lg">
            <div class="flex items-center gap-sm">
              <label for="catalog-sort" data-design-text-token="label-md" class="font-label text-label-md text-gray-caption whitespace-nowrap">Urutkan:</label>
              <select id="catalog-sort" class="pl-md pr-2xl py-xs rounded bg-surface border border-border-subtle font-label text-label-md text-on-surface focus:border-cold-blue focus:ring-1 focus:ring-cold-blue">
                <option value="ending-soon">Segera Berakhir</option>
                <option value="lowest-price">Harga Terendah</option>
                <option value="highest-price">Harga Tertinggi</option>
                <option value="most-popular">Paling Ramai</option>
              </select>
            </div>

            <div class="hidden sm:flex items-center gap-xs">
              <button id="view-grid-btn" type="button" aria-label="Tampilan grid" class="w-8 h-8 rounded bg-surface border border-border-subtle flex items-center justify-center text-cold-blue transition-colors">
                <span class="material-symbols-outlined text-title-md" aria-hidden="true">grid_view</span>
              </button>
              <button id="view-list-btn" type="button" aria-label="Tampilan daftar" class="w-8 h-8 rounded bg-surface-elevated border border-border-subtle flex items-center justify-center text-gray-caption hover:text-on-surface transition-colors">
                <span class="material-symbols-outlined text-title-md" aria-hidden="true">view_list</span>
              </button>
            </div>
          </div>
        </div>

        <!-- Main Product Grid -->
        <div id="catalog-grid" class="grid grid-cols-2 sm:grid-cols-2 xl:grid-cols-4 gap-sm sm:gap-md items-stretch">
        </div>

        <!-- Empty State -->
        <div id="catalog-empty" class="hidden py-3xl text-center flex-col items-center gap-md bg-surface rounded-lg border border-border-subtle">
          <span class="material-symbols-outlined text-display-lg text-cold-blue" aria-hidden="true">inventory_2</span>
          <h3 data-design-text-token="title-lg" class="font-title text-title-lg text-on-surface">Tidak ada aset sesuai filter</h3>
          <button id="empty-reset-btn" type="button" class="px-lg py-sm rounded bg-ink text-on-ink font-label text-label-md hover:bg-cold-blue transition-colors">Reset Filter</button>
        </div>

        <!-- Pagination Row -->
        <div id="catalog-pagination" class="pt-lg flex items-center justify-center gap-xs"></div>
      </div>
    </section>

  </main>

  <!-- Shared Bid Cart Drawer & Footer -->
  <?php include __DIR__ . '/../partials/bid_cart_drawer.php'; ?>
  <?php include __DIR__ . '/../partials/footer.php'; ?>

  <script>
    const AUCTION_ITEMS = <?= json_encode($serializedCatalog, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const TOP_ITEMS = <?= json_encode($serializedTop, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const BANNER_SLIDES = <?= json_encode($heroSlides, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

    let activeCategory = <?= json_encode((string) ($initialCategory ?? 'Semua'), JSON_UNESCAPED_UNICODE) ?>;
    let viewMode = "grid";
    let currentPage = 1;
    const ITEMS_PER_PAGE = 8;
    let currentBannerIdx = 0;

    function createListCardHTML(item) {
      const cdText = formatShortCountdown(item);
      const badgeCls = item.phase === 'closed'
        ? 'bg-gray-caption text-white-canvas'
        : (item.is_urgent ? 'bg-urgent text-on-urgent' : 'bg-deep-blue text-on-deep-blue');

      return `
        <article class="bg-surface border border-border-subtle rounded-lg overflow-hidden flex flex-col sm:flex-row transition-colors duration-card-hover hover:border-ink">
          <a href="${escapeHtml(item.url)}" class="relative w-full sm:w-52 aspect-square sm:aspect-auto bg-surface-elevated overflow-hidden shrink-0 block">
            <img src="${escapeHtml(item.image)}" onerror="this.onerror=null;this.src='${escapeHtml(item.fallback)}'" alt="${escapeHtml(item.title)}" class="w-full h-full object-cover" />
            <div class="absolute inset-x-sm top-sm flex items-center justify-between gap-xs">
              <span class="px-sm py-xs rounded-full bg-surface-elevated border border-border-subtle font-label text-label-sm text-on-surface truncate">
                ${escapeHtml(item.category)}
              </span>
              <span data-card-cd="${item.id}" class="inline-flex items-center gap-xs px-sm py-xs rounded-full ${badgeCls} font-label text-label-sm tabular-nums shrink-0 whitespace-nowrap">
                ${escapeHtml(cdText)}
              </span>
            </div>
          </a>

          <div class="p-lg flex-1 flex flex-col justify-between gap-md min-w-0">
            <div class="flex flex-col gap-xs">
              <a href="${escapeHtml(item.url)}" class="hover:text-cold-blue transition-colors">
                <h3 class="font-title text-title-lg text-on-surface">${escapeHtml(item.title)}</h3>
              </a>
              <p class="font-body text-body-md text-gray-caption line-clamp-2">${escapeHtml(item.description)}</p>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-md pt-sm border-t border-border-subtle">
              <div class="flex flex-col gap-xs">
                <span class="font-label text-label-sm text-gray-caption tabular-nums">Open Bid: ${formatRupiah(item.open_bid)}</span>
                <div class="flex items-center gap-xs flex-wrap">
                  <span class="font-title text-title-lg text-ink tabular-nums">${formatRupiah(item.current_bid)}</span>
                  <span class="px-sm py-xs rounded-full bg-[#E0F2FE] text-[#0369A1] border border-[#BAE6FD] font-label text-label-sm tabular-nums whitespace-nowrap">${escapeHtml(item.increment_label)}</span>
                </div>
                <span class="font-label text-label-sm text-on-surface">Top: ${escapeHtml(item.top_bidder)}</span>
              </div>

              <div class="flex flex-col items-start sm:items-end gap-sm">
                <div class="flex flex-col gap-0.5 font-label text-label-sm tabular-nums">
                  <span class="inline-flex items-center gap-xs text-[#16A34A]">
                    <span class="material-symbols-outlined text-label-md" aria-hidden="true">schedule</span>
                    <span>${escapeHtml(item.open_date)}</span>
                  </span>
                  <span class="inline-flex items-center gap-xs text-[#DC2626]">
                    <span class="material-symbols-outlined text-label-md" aria-hidden="true">event</span>
                    <span>${escapeHtml(item.close_date)}</span>
                  </span>
                </div>
                <a
                  href="${escapeHtml(item.url)}"
                  class="inline-flex items-center justify-center px-lg py-sm rounded bg-ink text-on-ink hover:bg-cold-blue hover:text-on-cold-blue font-label text-label-md transition-colors whitespace-nowrap"
                >
                  Masuk Dashboard Lelang →
                </a>
              </div>
            </div>
          </div>
        </article>
      `;
    }

    function updateSidebarActiveUI() {
      document.querySelectorAll(".sidebar-cat-btn").forEach(btn => {
        const catVal = btn.getAttribute("data-sidebar-cat");
        const isAllBtn = catVal === "Semua";
        const isActive = catVal === activeCategory;
        if (isAllBtn) {
          btn.classList.toggle("border-cold-blue", isActive);
          btn.classList.toggle("bg-cold-blue-tint", isActive);
          btn.classList.toggle("text-on-cold-blue-tint", isActive);
          btn.classList.toggle("border-border-subtle", !isActive);
          btn.classList.toggle("bg-surface-elevated", !isActive);
          btn.classList.toggle("text-on-surface", !isActive);
        } else {
          btn.classList.toggle("text-cold-blue", isActive);
          btn.classList.toggle("font-semibold", isActive);
          btn.classList.toggle("text-gray-caption", !isActive);
        }
      });

      document.querySelectorAll(".cat-tile").forEach(btn => {
        const isActive = btn.getAttribute("data-cat-tile") === activeCategory;
        btn.classList.toggle("ring-2", isActive);
        btn.classList.toggle("ring-cold-blue", isActive);
      });
    }

    function renderBestSellers() {
      const container = document.getElementById("best-seller-grid");
      if (!container) return;
      const source = TOP_ITEMS.length ? TOP_ITEMS : AUCTION_ITEMS.slice(0, 4);
      container.innerHTML = source.slice(0, 4).map(item => createAuctionCardHTML(item)).join("");
    }

    function renderPagination(totalFiltered) {
      const paginationEl = document.getElementById("catalog-pagination");
      if (!paginationEl) return;
      const totalPages = Math.max(1, Math.ceil(totalFiltered / ITEMS_PER_PAGE));
      if (totalFiltered === 0 || totalPages <= 1) {
        paginationEl.innerHTML = totalFiltered > 0
          ? `<span class="w-9 h-9 rounded bg-cold-blue text-on-cold-blue flex items-center justify-center font-label text-label-md tabular-nums">1</span>`
          : "";
        return;
      }

      let html = "";
      for (let p = 1; p <= totalPages; p++) {
        const cls = p === currentPage
          ? "w-9 h-9 rounded bg-cold-blue text-on-cold-blue flex items-center justify-center font-label text-label-md tabular-nums"
          : "w-9 h-9 rounded bg-surface border border-border-subtle text-on-surface hover:border-ink flex items-center justify-center font-label text-label-md tabular-nums transition-colors";
        html += `<button type="button" data-page="${p}" class="${cls}">${p}</button>`;
      }
      if (currentPage < totalPages) {
        html += `<button type="button" data-page="${currentPage + 1}" class="px-md h-9 rounded bg-surface border border-border-subtle text-on-surface hover:border-ink flex items-center justify-center font-label text-label-md transition-colors">Selanjutnya →</button>`;
      }
      paginationEl.innerHTML = html;

      paginationEl.querySelectorAll("button[data-page]").forEach(btn => {
        btn.addEventListener("click", () => {
          currentPage = Number(btn.getAttribute("data-page")) || 1;
          renderCatalog(false);
          document.getElementById("katalog-utama").scrollIntoView({ behavior: "smooth" });
        });
      });
    }

    function renderCatalog(resetPage = false) {
      if (resetPage) currentPage = 1;

      const searchEl = document.getElementById("catalog-search");
      const q = searchEl ? searchEl.value.trim().toLowerCase() : "";
      const sortVal = document.getElementById("catalog-sort").value;
      const selectedStatuses = Array.from(document.querySelectorAll('input[name="status"]:checked')).map(el => el.value);
      const selectedConditions = Array.from(document.querySelectorAll('input[name="condition"]:checked')).map(el => el.value);
      const minVal = document.getElementById("price-min").value;
      const maxVal = document.getElementById("price-max").value;
      const minPrice = minVal ? Number(minVal) : 0;
      const maxPrice = maxVal ? Number(maxVal) : Infinity;

      let filtered = AUCTION_ITEMS.filter(item => {
        const hay = `${item.title} ${item.description} ${item.category} ${item.asset_code}`.toLowerCase();
        const matchQ = !q || hay.includes(q);
        const matchCat = activeCategory === "Semua" || item.category === activeCategory;
        const matchStatus = selectedStatuses.includes(item.phase);
        const matchPrice = item.current_bid >= minPrice && item.current_bid <= maxPrice;

        let matchCond = true;
        if (selectedConditions.length === 0) {
          matchCond = false;
        } else if (selectedConditions.length === 1) {
          const text = `${item.title} ${item.description}`.toLowerCase();
          if (selectedConditions[0] === "grade_a") {
            matchCond = text.includes("mulus") || text.includes("prima") || text.includes("bersih") || text.includes("terawat") || text.includes("rendah");
          } else if (selectedConditions[0] === "fullset") {
            matchCond = text.includes("charger") || text.includes("lengkap") || text.includes("original") || text.includes("dus") || text.includes("kabel");
          }
        }

        return matchQ && matchCat && matchStatus && matchPrice && matchCond;
      });

      if (sortVal === "ending-soon") {
        filtered.sort((a, b) => a.remaining_seconds - b.remaining_seconds);
      } else if (sortVal === "lowest-price") {
        filtered.sort((a, b) => a.current_bid - b.current_bid);
      } else if (sortVal === "highest-price") {
        filtered.sort((a, b) => b.current_bid - a.current_bid);
      } else if (sortVal === "most-popular") {
        filtered.sort((a, b) => b.unique_bidders - a.unique_bidders);
      }

      const totalPages = Math.max(1, Math.ceil(filtered.length / ITEMS_PER_PAGE));
      if (currentPage > totalPages) currentPage = totalPages;

      const startIdx = (currentPage - 1) * ITEMS_PER_PAGE;
      const pageItems = filtered.slice(startIdx, startIdx + ITEMS_PER_PAGE);

      const grid = document.getElementById("catalog-grid");
      const empty = document.getElementById("catalog-empty");
      const countEl = document.getElementById("catalog-count");

      if (filtered.length === 0) {
        countEl.textContent = `0 dari ${AUCTION_ITEMS.length} aset lelang`;
        grid.innerHTML = "";
        empty.classList.remove("hidden");
        empty.classList.add("flex");
      } else {
        const displayStart = startIdx + 1;
        const displayEnd = startIdx + pageItems.length;
        countEl.textContent = `${displayStart} – ${displayEnd} dari ${filtered.length} aset lelang`;
        empty.classList.add("hidden");
        empty.classList.remove("flex");

        if (viewMode === "list") {
          grid.className = "flex flex-col gap-md";
          grid.innerHTML = pageItems.map(createListCardHTML).join("");
        } else {
          grid.className = "grid grid-cols-2 sm:grid-cols-2 xl:grid-cols-4 gap-sm sm:gap-md items-stretch";
          grid.innerHTML = pageItems.map(item => createAuctionCardHTML(item)).join("");
        }
      }

      renderPagination(filtered.length);
      updateSidebarActiveUI();
    }

    function setBannerSlide(idx) {
      currentBannerIdx = (idx + BANNER_SLIDES.length) % BANNER_SLIDES.length;
      const slide = BANNER_SLIDES[currentBannerIdx];
      document.getElementById("catalog-banner-img").src = slide.image;
      document.getElementById("catalog-banner-img").alt = slide.alt;
      document.getElementById("catalog-banner-title").textContent = slide.title;
      document.getElementById("catalog-banner-desc").textContent = slide.desc;
      document.getElementById("banner-counter").textContent = `${currentBannerIdx + 1} / ${BANNER_SLIDES.length}`;
    }

    function resetAllFilters() {
      activeCategory = "Semua";
      const searchEl = document.getElementById("catalog-search");
      if (searchEl) searchEl.value = "";
      const topSelect = document.getElementById("top-category-select");
      if (topSelect) topSelect.value = "Semua";
      document.getElementById("price-min").value = "";
      document.getElementById("price-max").value = "";
      document.getElementById("catalog-sort").value = "ending-soon";
      document.querySelectorAll('input[name="status"], input[name="condition"]').forEach(el => { el.checked = true; });
      renderCatalog(true);
    }

    document.addEventListener("DOMContentLoaded", () => {
      const topSelect = document.getElementById("top-category-select");
      if (topSelect && activeCategory) {
        topSelect.value = activeCategory;
      }

      renderBestSellers();
      renderCatalog(true);

      const searchEl = document.getElementById("catalog-search");
      if (searchEl) {
        searchEl.addEventListener("input", () => renderCatalog(true));
        searchEl.addEventListener("keydown", e => {
          if (e.key === "Enter") {
            e.preventDefault();
            renderCatalog(true);
            document.getElementById("katalog-utama").scrollIntoView({ behavior: "smooth" });
          }
        });
      }

      document.getElementById("catalog-sort").addEventListener("change", () => renderCatalog(true));
      document.getElementById("price-min").addEventListener("input", () => renderCatalog(true));
      document.getElementById("price-max").addEventListener("input", () => renderCatalog(true));
      document.querySelectorAll('input[name="status"], input[name="condition"]').forEach(el => {
        el.addEventListener("change", () => renderCatalog(true));
      });

      if (topSelect) {
        topSelect.addEventListener("change", e => {
          activeCategory = e.target.value;
          renderCatalog(true);
          document.getElementById("katalog-utama").scrollIntoView({ behavior: "smooth" });
        });
      }

      const submitBtn = document.getElementById("search-submit-btn");
      if (submitBtn) {
        submitBtn.addEventListener("click", () => {
          renderCatalog(true);
          document.getElementById("katalog-utama").scrollIntoView({ behavior: "smooth" });
        });
      }

      document.querySelectorAll(".cat-tile").forEach(btn => {
        btn.addEventListener("click", () => {
          activeCategory = btn.getAttribute("data-cat-tile");
          if (topSelect) topSelect.value = activeCategory;
          renderCatalog(true);
          document.getElementById("katalog-utama").scrollIntoView({ behavior: "smooth" });
        });
      });

      document.querySelectorAll(".sidebar-cat-btn").forEach(btn => {
        btn.addEventListener("click", () => {
          activeCategory = btn.getAttribute("data-sidebar-cat");
          if (topSelect) topSelect.value = activeCategory;
          renderCatalog(true);
        });
      });

      const gridBtn = document.getElementById("view-grid-btn");
      const listBtn = document.getElementById("view-list-btn");
      if (gridBtn && listBtn) {
        gridBtn.addEventListener("click", () => {
          viewMode = "grid";
          gridBtn.className = "w-8 h-8 rounded bg-surface border border-border-subtle flex items-center justify-center text-cold-blue transition-colors";
          listBtn.className = "w-8 h-8 rounded bg-surface-elevated border border-border-subtle flex items-center justify-center text-gray-caption hover:text-on-surface transition-colors";
          renderCatalog(false);
        });
        listBtn.addEventListener("click", () => {
          viewMode = "list";
          listBtn.className = "w-8 h-8 rounded bg-surface border border-border-subtle flex items-center justify-center text-cold-blue transition-colors";
          gridBtn.className = "w-8 h-8 rounded bg-surface-elevated border border-border-subtle flex items-center justify-center text-gray-caption hover:text-on-surface transition-colors";
          renderCatalog(false);
        });
      }

      document.getElementById("banner-prev-btn")?.addEventListener("click", () => setBannerSlide(currentBannerIdx - 1));
      document.getElementById("banner-next-btn")?.addEventListener("click", () => setBannerSlide(currentBannerIdx + 1));

      document.getElementById("reset-filters-btn").addEventListener("click", resetAllFilters);
      document.getElementById("empty-reset-btn").addEventListener("click", resetAllFilters);

      // Tick all visible auction card countdowns every second
      setInterval(() => {
        [...AUCTION_ITEMS, ...TOP_ITEMS].forEach(item => {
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
