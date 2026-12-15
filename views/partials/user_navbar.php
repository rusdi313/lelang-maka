<?php
use App\Core\Helpers;

$activeNav = $activeNav ?? '';
$searchQueryValue = $searchQueryValue ?? '';
$selectedCategory = $selectedCategory ?? 'Semua';
$isHomePage = $isHomePage ?? false;
$inlineCatalogSearch = $inlineCatalogSearch ?? $isHomePage;
$bidCartCount = isset($myBids) && is_array($myBids) ? count($myBids) : 0;
?>
  <!-- Sticky Marketplace Header -->
  <header class="sticky top-0 z-50 w-full bg-[#1E1E1D] text-white border-b border-white/10 shadow-sm">
    <!-- Main Brand & Navigation Row -->
    <div class="max-w-[1440px] mx-auto px-md sm:px-lg md:px-2xl lg:px-page-x h-16 md:h-20 flex items-center justify-between gap-sm md:gap-xl">
      <a href="<?= Helpers::e(Helpers::baseUrl('/')) ?>" class="inline-flex items-center gap-xs sm:gap-sm shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-300 rounded-full py-xs">
        <img src="<?= Helpers::e(Helpers::baseUrl('uploads/assets/Logo-Maka.png')) ?>" alt="Logo MAKA" class="w-8 h-8 sm:w-10 sm:h-10 object-contain shrink-0">
        <span class="font-title text-title-md sm:text-title-lg text-white leading-none uppercase whitespace-nowrap">MAKA LELANG</span>
      </a>

      <!-- Desktop Horizontal Nav -->
      <nav aria-label="Navigasi utama" class="hidden md:flex items-center gap-2xl">
        <a href="<?= Helpers::e(Helpers::baseUrl('/')) ?>" class="font-label text-label-lg <?= $activeNav === 'home' ? 'text-amber-300' : 'text-neutral-300 hover:text-white' ?> transition-colors whitespace-nowrap">Beranda</a>
        <a href="<?= Helpers::e(Helpers::baseUrl('/#deals')) ?>" class="font-label text-label-lg text-neutral-300 hover:text-white transition-colors whitespace-nowrap">Segera Berakhir</a>
        <a href="<?= Helpers::e(Helpers::baseUrl('/katalog')) ?>" class="font-label text-label-lg <?= $activeNav === 'katalog' ? 'text-amber-300' : 'text-neutral-300 hover:text-white' ?> transition-colors whitespace-nowrap">Katalog Aset</a>
        <a href="<?= Helpers::e(Helpers::baseUrl('/#kategori')) ?>" class="font-label text-label-lg text-neutral-300 hover:text-white transition-colors whitespace-nowrap">Kategori</a>
        <a href="<?= Helpers::e(Helpers::baseUrl('/#aturan')) ?>" class="font-label text-label-lg text-neutral-300 hover:text-white transition-colors whitespace-nowrap">Aturan</a>
      </nav>

      <!-- Right Controls: Compact on Mobile + Hamburger 3-Line Menu -->
      <div class="flex items-center gap-xs sm:gap-sm md:gap-md shrink-0">
        <button id="open-bid-cart-btn" type="button" class="inline-flex items-center gap-xs px-sm sm:px-md py-xs sm:py-sm rounded bg-white/10 border border-white/15 text-white hover:bg-white/20 transition-colors">
          <span class="material-symbols-outlined text-title-md text-amber-300" aria-hidden="true">gavel</span>
          <span class="font-label text-label-sm sm:text-label-md whitespace-nowrap">
            <span class="hidden sm:inline">Live Bid</span>
            <span class="sm:hidden">Bid</span>
            (<span id="bid-cart-badge" class="tabular-nums"><?= $bidCartCount ?></span>)
          </span>
        </button>

        <div class="hidden md:inline-flex items-center gap-sm pl-xs pr-md py-xs rounded-full bg-white/10 border border-white/15">
          <span class="w-8 h-8 rounded-full bg-[#A8673A] text-white flex items-center justify-center font-label text-label-sm">
            <?= Helpers::e(Helpers::initials($user['full_name'])) ?>
          </span>
          <div class="hidden lg:flex flex-col">
            <span class="font-label text-label-sm text-white leading-tight"><?= Helpers::e($user['full_name']) ?></span>
            <span class="font-label text-label-sm text-neutral-300 leading-tight"><?= Helpers::e($user['department']) ?></span>
          </div>
        </div>

        <form method="POST" action="<?= Helpers::e(Helpers::baseUrl('/logout')) ?>" class="hidden md:inline">
          <input type="hidden" name="_csrf" value="<?= Helpers::e(Helpers::csrfToken()) ?>">
          <button type="submit" title="Keluar" aria-label="Keluar dari akun" class="inline-flex items-center justify-center w-9 h-9 rounded-full bg-white/10 border border-white/15 text-neutral-300 hover:bg-urgent hover:border-urgent hover:text-white transition-colors">
            <span class="material-symbols-outlined text-title-md" aria-hidden="true">logout</span>
          </button>
        </form>

        <!-- Mobile 3-Line Hamburger Button -->
        <button id="mobile-menu-btn" type="button" aria-label="Buka menu navigasi" aria-expanded="false" aria-controls="mobile-nav-drawer" class="md:hidden inline-flex items-center justify-center w-9 h-9 rounded bg-white/10 border border-white/15 text-white hover:bg-white/20 transition-colors">
          <span id="mobile-menu-icon" class="material-symbols-outlined text-title-lg" aria-hidden="true">menu</span>
        </button>
      </div>
    </div>

    <!-- Mobile Hamburger Dropdown Menu -->
    <div id="mobile-nav-drawer" class="hidden md:hidden bg-[#1E1E1D] border-t border-white/10 px-md py-md flex-col gap-md">
      <div class="flex items-center justify-between gap-sm pb-sm border-b border-white/10"> 
        <div class="flex items-center gap-sm min-w-0">
          <span class="w-9 h-9 rounded-full bg-[#A8673A] text-white flex items-center justify-center font-label text-label-sm shrink-0">
            <?= Helpers::e(Helpers::initials($user['full_name'])) ?>
          </span>
          <div class="flex flex-col min-w-0">
            <span class="font-label text-label-md text-white truncate"><?= Helpers::e($user['full_name']) ?></span>
            <span class="font-label text-label-sm text-neutral-300 truncate"><?= Helpers::e($user['department']) ?></span>
          </div>
        </div>
        <span class="px-sm py-xs rounded-full bg-white/10 font-label text-label-sm text-amber-300 shrink-0 tabular-nums">
          NIP <?= Helpers::e($user['nip']) ?>
        </span>
      </div>

      <nav aria-label="Navigasi mobile" class="flex flex-col gap-xs">
        <a href="<?= Helpers::e(Helpers::baseUrl('/')) ?>" class="mobile-nav-link flex items-center justify-between px-md py-sm rounded font-label text-label-md <?= $activeNav === 'home' ? 'bg-white/10 text-amber-300' : 'text-neutral-200 hover:bg-white/5' ?>">
          <span>Beranda</span>
          <span class="material-symbols-outlined text-title-md" aria-hidden="true">chevron_right</span>
        </a>
        <a href="<?= Helpers::e(Helpers::baseUrl('/#deals')) ?>" class="mobile-nav-link flex items-center justify-between px-md py-sm rounded font-label text-label-md text-neutral-200 hover:bg-white/5">
          <span>Segera Berakhir</span>
          <span class="material-symbols-outlined text-title-md" aria-hidden="true">chevron_right</span>
        </a>
        <a href="<?= Helpers::e(Helpers::baseUrl('/katalog')) ?>" class="mobile-nav-link flex items-center justify-between px-md py-sm rounded font-label text-label-md <?= $activeNav === 'katalog' ? 'bg-white/10 text-amber-300' : 'text-neutral-200 hover:bg-white/5' ?>">
          <span>Katalog Aset</span>
          <span class="material-symbols-outlined text-title-md" aria-hidden="true">chevron_right</span>
        </a>
        <a href="<?= Helpers::e(Helpers::baseUrl('/#kategori')) ?>" class="mobile-nav-link flex items-center justify-between px-md py-sm rounded font-label text-label-md text-neutral-200 hover:bg-white/5">
          <span>Kategori</span>
          <span class="material-symbols-outlined text-title-md" aria-hidden="true">chevron_right</span>
        </a>
        <a href="<?= Helpers::e(Helpers::baseUrl('/#aturan')) ?>" class="mobile-nav-link flex items-center justify-between px-md py-sm rounded font-label text-label-md text-neutral-200 hover:bg-white/5">
          <span>Aturan Lelang</span>
          <span class="material-symbols-outlined text-title-md" aria-hidden="true">chevron_right</span>
        </a>
      </nav>

      <div class="grid grid-cols-2 gap-sm pt-sm border-t border-white/10">
        <a href="<?= Helpers::e(Helpers::baseUrl('/bid-saya')) ?>" class="inline-flex items-center justify-center gap-xs px-md py-sm rounded bg-white/10 border border-white/15 font-label text-label-md text-white hover:bg-white/20 transition-colors">
          <span class="material-symbols-outlined text-title-md text-amber-300" aria-hidden="true">shopping_bag</span>
          <span>Bid Saya</span>
        </a>
        <form method="POST" action="<?= Helpers::e(Helpers::baseUrl('/logout')) ?>" class="flex">
          <input type="hidden" name="_csrf" value="<?= Helpers::e(Helpers::csrfToken()) ?>">
          <button type="submit" class="w-full inline-flex items-center justify-center gap-xs px-md py-sm rounded bg-urgent/90 text-white hover:bg-urgent font-label text-label-md transition-colors">
            <span class="material-symbols-outlined text-title-md" aria-hidden="true">logout</span>
            <span>Keluar</span>
          </button>
        </form>
      </div>
    </div>

    <!-- Colored Search & Trust Strip (Warm Taupe #6A5C56) -->
    <div class="w-full bg-[#6A5C56] text-white">
      <div class="max-w-[1440px] mx-auto px-md sm:px-lg md:px-2xl lg:px-page-x py-sm sm:py-md flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-lg">
        <?php if ($inlineCatalogSearch): ?>
          <!-- Inline live search & category selector -->
          <div class="flex-1 max-w-2xl flex items-center bg-surface-elevated rounded overflow-hidden border border-border-subtle min-w-0">
            <select id="top-category-select" aria-label="Pilih kategori aset" class="max-w-[116px] sm:max-w-none shrink-0 bg-surface border-0 border-r border-border-subtle px-sm sm:px-md py-sm font-label text-label-sm sm:text-label-md text-on-surface focus:ring-0 truncate">
              <option value="Semua" <?= $selectedCategory === 'Semua' ? 'selected' : '' ?>>Semua Kategori</option>
              <option value="Elektronik" <?= $selectedCategory === 'Elektronik' ? 'selected' : '' ?>>Elektronik</option>
              <option value="Furnitur" <?= $selectedCategory === 'Furnitur' ? 'selected' : '' ?>>Furnitur</option>
              <option value="Perangkat Kerja" <?= $selectedCategory === 'Perangkat Kerja' ? 'selected' : '' ?>>Perangkat Kerja</option>
              <option value="Aksesoris" <?= $selectedCategory === 'Aksesoris' ? 'selected' : '' ?>>Aksesoris</option>
            </select>
            <input id="catalog-search" type="search" value="<?= Helpers::e($searchQueryValue) ?>" aria-label="Cari aset lelang" placeholder="Cari laptop, kursi, monitor..." class="flex-1 min-w-0 bg-surface-elevated border-0 px-sm sm:px-md py-sm font-body text-body-md text-on-surface placeholder:text-gray-caption focus:ring-0">
            <button id="search-submit-btn" type="button" aria-label="Cari sekarang" class="px-md sm:px-lg py-sm shrink-0 bg-ink text-on-ink hover:bg-ink-hover transition-colors flex items-center justify-center">
              <span class="material-symbols-outlined text-title-lg" aria-hidden="true">search</span>
            </button>
          </div>
        <?php else: ?>
          <!-- Sub-pages search form navigating to /katalog -->
          <form action="<?= Helpers::e(Helpers::baseUrl('/katalog')) ?>" method="GET" class="flex-1 max-w-2xl flex items-center bg-surface-elevated rounded overflow-hidden border border-border-subtle min-w-0">
            <select name="cat" aria-label="Pilih kategori aset" class="max-w-[116px] sm:max-w-none shrink-0 bg-surface border-0 border-r border-border-subtle px-sm sm:px-md py-sm font-label text-label-sm sm:text-label-md text-on-surface focus:ring-0 truncate">
              <option value="Semua" <?= $selectedCategory === 'Semua' ? 'selected' : '' ?>>Semua Kategori</option>
              <option value="Elektronik" <?= $selectedCategory === 'Elektronik' ? 'selected' : '' ?>>Elektronik</option>
              <option value="Furnitur" <?= $selectedCategory === 'Furnitur' ? 'selected' : '' ?>>Furnitur</option>
              <option value="Perangkat Kerja" <?= $selectedCategory === 'Perangkat Kerja' ? 'selected' : '' ?>>Perangkat Kerja</option>
              <option value="Aksesoris" <?= $selectedCategory === 'Aksesoris' ? 'selected' : '' ?>>Aksesoris</option>
            </select>
            <input type="search" name="q" value="<?= Helpers::e($searchQueryValue) ?>" aria-label="Cari aset lelang" placeholder="Cari laptop, kursi, monitor..." class="flex-1 min-w-0 bg-surface-elevated border-0 px-sm sm:px-md py-sm font-body text-body-md text-on-surface placeholder:text-gray-caption focus:ring-0">
            <button type="submit" aria-label="Cari sekarang" class="px-md sm:px-lg py-sm shrink-0 bg-ink text-on-ink hover:bg-ink-hover transition-colors flex items-center justify-center">
              <span class="material-symbols-outlined text-title-lg" aria-hidden="true">search</span>
            </button>
          </form>
        <?php endif; ?>

        <!-- 3 Trust Highlights -->
        <div class="hidden xl:flex items-center gap-2xl shrink-0">
          <div class="flex items-center gap-xs">
            <span class="material-symbols-outlined text-title-md text-stone-200" aria-hidden="true">verified_user</span>
            <span class="font-label text-label-sm uppercase tracking-wider text-white whitespace-nowrap">VERIFIKASI NIP OTOMATIS</span>
          </div>
          <div class="flex items-center gap-xs">
            <span class="material-symbols-outlined text-title-md text-amber-300" aria-hidden="true">bolt</span>
            <span class="font-label text-label-sm uppercase tracking-wider text-white whitespace-nowrap">PENAWARAN REAL-TIME</span>
          </div>
          <div class="flex items-center gap-xs">
            <span class="material-symbols-outlined text-title-md text-emerald-300" aria-hidden="true">inventory_2</span>
            <span class="font-label text-label-sm uppercase tracking-wider text-white whitespace-nowrap">INSPEKSI TIM IT &amp; GA</span>
          </div>
        </div>
      </div>
    </div>
  </header>

  <script>
    (function () {
      const menuBtn = document.getElementById("mobile-menu-btn");
      const menuIcon = document.getElementById("mobile-menu-icon");
      const drawer = document.getElementById("mobile-nav-drawer");
      if (!menuBtn || !drawer) return;

      function toggleMobileMenu(forceClose = false) {
        const isOpen = !drawer.classList.contains("hidden");
        const nextOpen = forceClose ? false : !isOpen;
        drawer.classList.toggle("hidden", !nextOpen);
        drawer.classList.toggle("flex", nextOpen);
        menuBtn.setAttribute("aria-expanded", nextOpen ? "true" : "false");
        if (menuIcon) menuIcon.textContent = nextOpen ? "close" : "menu";
      }

      menuBtn.addEventListener("click", () => toggleMobileMenu(false));
      drawer.querySelectorAll(".mobile-nav-link").forEach(link => {
        link.addEventListener("click", () => toggleMobileMenu(true));
      });
    })();
  </script>
