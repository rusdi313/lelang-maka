<?php
use App\Core\Helpers;

$activeNav = $activeNav ?? '';
$searchQueryValue = $searchQueryValue ?? '';
$selectedCategory = $selectedCategory ?? 'Semua';
$isHomePage = $isHomePage ?? false;
$inlineCatalogSearch = $inlineCatalogSearch ?? $isHomePage;
$bidCartCount = isset($myBids) && is_array($myBids) ? count($myBids) : 0;
$showRulesPopup = !empty($_SESSION['show_rules_popup']) && !empty($user['id']);
$initialNotifs = !empty($user['id']) ? \App\Models\NotificationModel::forUser((int) $user['id'], 15) : [];
$initialUnreadCount = !empty($user['id']) ? \App\Models\NotificationModel::unreadCount((int) $user['id']) : 0;
?>
  <!-- Dark Brown Top Backdrop Bar behind Navbar (scrolls up with page) -->
  <div id="navbar-top-backdrop" aria-hidden="true" class="absolute top-0 inset-x-0 h-[112px] sm:h-[132px] bg-[#1E1E1D] border-b border-[#543420] pointer-events-none z-0"></div>

  <!-- Top In-Flow Spacer so Glass Pill is Vertically Centered inside Dark Brown Bar at scroll=0, then scrolls off cleanly -->
  <div aria-hidden="true" class="w-full h-[17px] sm:h-[27px] pointer-events-none"></div>

  <!-- Floating Frosted Glass Navbar (stays sticky while backdrop scrolls away) -->
  <header class="sticky top-0 pt-3 z-50 w-full px-sm sm:px-lg md:px-2xl pointer-events-none">
    <div class="pointer-events-auto max-w-[1400px] mx-auto px-md sm:px-lg py-2 rounded-full bg-white/80 backdrop-blur-xl backdrop-saturate-150 border border-white/50 ring-1 ring-black/[0.07] shadow-[0_8px_32px_rgba(15,23,42,0.12)] flex items-center justify-between gap-sm md:gap-md text-[#0B0B0D]">

      <!-- Left: Brand Logo -->
      <a href="<?= Helpers::e(Helpers::baseUrl('/')) ?>" class="inline-flex items-center gap-xs sm:gap-sm shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#6A5C56] rounded-full py-0.5 pr-1">
        <img src="<?= Helpers::e(Helpers::baseUrl('uploads/assets/Logo-Maka.png')) ?>" alt="Logo MAKA" class="w-7 h-7 sm:w-8 sm:h-8 object-contain shrink-0">
        <span class="font-title text-label-lg sm:text-title-md text-[#0B0B0D] leading-none uppercase tracking-tight whitespace-nowrap">MAKA LELANG</span>
      </a>

      <!-- Center: Nav Links + Inline Search Right Beside Links -->
      <div class="flex items-center gap-md xl:gap-lg min-w-0 flex-1 justify-center">
        <nav aria-label="Navigasi utama" class="hidden lg:flex items-center gap-md xl:gap-lg shrink-0">
          <a href="<?= Helpers::e(Helpers::baseUrl('/')) ?>" class="font-label text-[13px] xl:text-label-md <?= $activeNav === 'home' ? 'text-[#0B0B0D] font-semibold' : 'text-[#4B5563] hover:text-[#0B0B0D]' ?> transition-colors whitespace-nowrap">Beranda</a>
          <a href="<?= Helpers::e(Helpers::baseUrl('/#deals')) ?>" class="font-label text-[13px] xl:text-label-md text-[#4B5563] hover:text-[#0B0B0D] transition-colors whitespace-nowrap">Segera Berakhir</a>
          <a href="<?= Helpers::e(Helpers::baseUrl('/katalog')) ?>" class="font-label text-[13px] xl:text-label-md <?= $activeNav === 'katalog' ? 'text-[#0B0B0D] font-semibold' : 'text-[#4B5563] hover:text-[#0B0B0D]' ?> transition-colors whitespace-nowrap">Katalog Aset</a>
          <a href="<?= Helpers::e(Helpers::baseUrl('/#kategori')) ?>" class="font-label text-[13px] xl:text-label-md text-[#4B5563] hover:text-[#0B0B0D] transition-colors whitespace-nowrap">Kategori</a>
          <a href="<?= Helpers::e(Helpers::baseUrl('/#aturan')) ?>" class="font-label text-[13px] xl:text-label-md text-[#4B5563] hover:text-[#0B0B0D] transition-colors whitespace-nowrap">Aturan</a>
        </nav>

        <?php if ($inlineCatalogSearch): ?>
          <!-- Search Pill right beside Nav Links (Inline Live Filter on Home & Katalog) -->
          <div class="hidden sm:flex items-center bg-black/[0.045] hover:bg-black/[0.06] focus-within:bg-white focus-within:ring-2 focus-within:ring-[#6A5C56]/25 border border-black/10 rounded-full pl-md pr-1 py-1 w-48 md:w-64 lg:w-52 xl:w-64 transition-all min-w-0">
            <input id="catalog-search" type="search" value="<?= Helpers::e($searchQueryValue) ?>" aria-label="Cari aset lelang" placeholder="Cari aset lelang..." class="flex-1 min-w-0 bg-transparent border-0 p-0 pr-xs font-body text-[13px] text-[#0B0B0D] placeholder:text-[#6B7280] focus:ring-0">
            <button id="search-submit-btn" type="button" aria-label="Cari sekarang" class="w-7 h-7 rounded-full bg-[#0B0B0D] text-white hover:bg-[#6A5C56] transition-colors flex items-center justify-center shrink-0">
              <span class="material-symbols-outlined text-[16px]" aria-hidden="true">search</span>
            </button>
          </div>
        <?php else: ?>
          <!-- Search Pill right beside Nav Links (Submits to /katalog on Detail / Bid Saya) -->
          <form action="<?= Helpers::e(Helpers::baseUrl('/katalog')) ?>" method="GET" class="hidden sm:flex items-center bg-black/[0.045] hover:bg-black/[0.06] focus-within:bg-white focus-within:ring-2 focus-within:ring-[#6A5C56]/25 border border-black/10 rounded-full pl-md pr-1 py-1 w-48 md:w-64 lg:w-52 xl:w-64 transition-all min-w-0">
            <input type="search" name="q" value="<?= Helpers::e($searchQueryValue) ?>" aria-label="Cari aset lelang" placeholder="Cari aset lelang..." class="flex-1 min-w-0 bg-transparent border-0 p-0 pr-xs font-body text-[13px] text-[#0B0B0D] placeholder:text-[#6B7280] focus:ring-0">
            <button type="submit" aria-label="Cari sekarang" class="w-7 h-7 rounded-full bg-[#0B0B0D] text-white hover:bg-[#6A5C56] transition-colors flex items-center justify-center shrink-0">
              <span class="material-symbols-outlined text-[16px]" aria-hidden="true">search</span>
            </button>
          </form>
        <?php endif; ?>
      </div>

      <!-- Right Controls: Icon-Only (Keranjang, Profile, Login/Logout) + Mobile Toggles -->
      <div class="relative flex items-center gap-xs sm:gap-sm shrink-0">
        <!-- Mobile Search Icon Toggle (<sm) -->
        <button id="mobile-search-btn" type="button" aria-label="Cari aset" aria-expanded="false" aria-controls="mobile-search-drawer" class="sm:hidden inline-flex items-center justify-center w-9 h-9 rounded-full bg-black/[0.045] hover:bg-black/[0.09] border border-black/10 text-[#0B0B0D] transition-colors">
          <span class="material-symbols-outlined text-[19px]" aria-hidden="true">search</span>
        </button>

        <!-- Notification Bell Icon Only (Outbid & Winner Alerts) -->
        <button id="notif-btn" type="button" title="Notifikasi Lelang" aria-label="Notifikasi Lelang" aria-expanded="false" aria-controls="notif-popover" class="relative inline-flex items-center justify-center w-9 h-9 rounded-full bg-black/[0.045] hover:bg-black/[0.09] border border-black/10 text-[#0B0B0D] transition-colors">
          <span class="material-symbols-outlined text-[19px]" aria-hidden="true">notifications</span>
          <span id="notif-badge" class="<?= $initialUnreadCount > 0 ? 'flex' : 'hidden' ?> absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-[#EF4444] text-white font-label text-[10px] leading-none items-center justify-center tabular-nums shadow-sm"><?= $initialUnreadCount ?></span>
        </button>

        <!-- Keranjang Icon Only -->
        <button id="open-bid-cart-btn" type="button" title="Keranjang Saya" aria-label="Keranjang Saya" class="relative inline-flex items-center justify-center w-9 h-9 rounded-full bg-black/[0.045] hover:bg-black/[0.09] border border-black/10 text-[#0B0B0D] transition-colors">
          <span class="material-symbols-outlined text-[19px]" aria-hidden="true">shopping_cart</span>
          <span id="bid-cart-badge" class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-[#A8673A] text-white font-label text-[10px] leading-none flex items-center justify-center tabular-nums shadow-sm"><?= $bidCartCount ?></span>
        </button>

        <!-- Profile Icon Only (click reveals employee details popover) -->
        <button id="profile-popover-btn" type="button" title="<?= Helpers::e($user['full_name'] . ' • ' . $user['department']) ?>" aria-label="Profil Karyawan" aria-expanded="false" aria-controls="profile-popover" class="inline-flex items-center justify-center w-9 h-9 rounded-full bg-black/[0.045] hover:bg-black/[0.09] border border-black/10 text-[#0B0B0D] transition-colors">
          <span class="material-symbols-outlined text-[20px]" aria-hidden="true">person</span>
        </button>

        <!-- Login / Logout Icon Only -->
        <?php if (!empty($user['id'])): ?>
          <form method="POST" action="<?= Helpers::e(Helpers::baseUrl('/logout')) ?>" class="hidden sm:inline-flex">
            <input type="hidden" name="_csrf" value="<?= Helpers::e(Helpers::csrfToken()) ?>">
            <button type="submit" title="Keluar" aria-label="Keluar dari akun" class="inline-flex items-center justify-center w-9 h-9 rounded-full bg-[#0B0B0D] hover:bg-[#6A5C56] text-white transition-colors shadow-sm">
              <span class="material-symbols-outlined text-[18px]" aria-hidden="true">logout</span>
            </button>
          </form>
        <?php else: ?>
          <a href="<?= Helpers::e(Helpers::baseUrl('/login')) ?>" title="Masuk" aria-label="Masuk ke portal" class="hidden sm:inline-flex items-center justify-center w-9 h-9 rounded-full bg-[#0B0B0D] hover:bg-[#6A5C56] text-white transition-colors shadow-sm">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">login</span>
          </a>
        <?php endif; ?>

        <!-- Mobile 3-Line Hamburger Button (<lg) -->
        <button id="mobile-menu-btn" type="button" aria-label="Buka menu navigasi" aria-expanded="false" aria-controls="mobile-nav-drawer" class="lg:hidden inline-flex items-center justify-center w-9 h-9 rounded-full bg-black/[0.045] hover:bg-black/[0.09] border border-black/10 text-[#0B0B0D] transition-colors">
          <span id="mobile-menu-icon" class="material-symbols-outlined text-[20px]" aria-hidden="true">menu</span>
        </button>

        <!-- Notification Glass Popover -->
        <div id="notif-popover" class="hidden absolute right-0 top-12 w-80 sm:w-96 rounded-2xl bg-white/95 backdrop-blur-xl border border-black/10 shadow-[0_12px_36px_rgba(15,23,42,0.16)] overflow-hidden z-50 text-[#0B0B0D] flex-col">
          <div class="px-md py-sm border-b border-black/10 flex items-center justify-between gap-sm bg-[#F5F3F1]">
            <span class="font-title text-label-md text-[#0B0B0D]">Notifikasi Lelang</span>
            <button id="notif-mark-all-btn" type="button" class="font-label text-label-sm text-[#6A5C56] hover:underline">Tandai semua dibaca</button>
          </div>
          <div id="notif-list" class="max-h-80 overflow-y-auto divide-y divide-black/5"></div>
        </div>

        <!-- Profile Glass Popover -->
        <div id="profile-popover" class="hidden absolute right-0 top-12 w-64 rounded-2xl bg-white/90 backdrop-blur-xl border border-black/10 shadow-[0_12px_36px_rgba(15,23,42,0.14)] p-md flex-col gap-sm z-50 text-[#0B0B0D]">
          <div class="flex items-center gap-sm pb-sm border-b border-black/10">
            <span class="w-9 h-9 rounded-full bg-[#A8673A] text-white flex items-center justify-center font-label text-label-sm shrink-0">
              <?= Helpers::e(Helpers::initials($user['full_name'])) ?>
            </span>
            <div class="flex flex-col min-w-0">
              <span class="font-title text-label-md text-[#0B0B0D] truncate"><?= Helpers::e($user['full_name']) ?></span>
              <span class="font-label text-label-sm text-[#6B7280] truncate"><?= Helpers::e($user['department']) ?> • NIP <?= Helpers::e($user['nip']) ?></span>
            </div>
          </div>
          <a href="<?= Helpers::e(Helpers::baseUrl('/bid-saya')) ?>" class="flex items-center justify-between px-sm py-xs rounded-lg hover:bg-black/5 font-label text-label-md text-[#0B0B0D] transition-colors">
            <span class="inline-flex items-center gap-xs">
              <span class="material-symbols-outlined text-[18px] text-[#A8673A]" aria-hidden="true">shopping_cart</span>
              <span>Keranjang Bid Saya</span>
            </span>
            <span class="material-symbols-outlined text-[16px] text-[#6B7280]" aria-hidden="true">chevron_right</span>
          </a>
          <form method="POST" action="<?= Helpers::e(Helpers::baseUrl('/logout')) ?>" class="pt-xs border-t border-black/10">
            <input type="hidden" name="_csrf" value="<?= Helpers::e(Helpers::csrfToken()) ?>">
            <button type="submit" class="w-full flex items-center gap-xs px-sm py-xs rounded-lg hover:bg-urgent/10 text-urgent font-label text-label-md transition-colors">
              <span class="material-symbols-outlined text-[18px]" aria-hidden="true">logout</span>
              <span>Keluar</span>
            </button>
          </form>
        </div>
      </div>
    </div>

    <!-- Mobile Search Glass Bar (<sm) -->
    <div id="mobile-search-drawer" class="hidden sm:hidden pointer-events-auto max-w-[1400px] mx-auto mt-2 px-md py-2 rounded-full bg-white/85 backdrop-blur-xl border border-black/10 shadow-[0_8px_28px_rgba(15,23,42,0.1)]">
      <?php if ($inlineCatalogSearch): ?>
        <div class="flex items-center gap-xs">
          <input id="mobile-catalog-search" type="search" value="<?= Helpers::e($searchQueryValue) ?>" aria-label="Cari aset lelang" placeholder="Cari laptop, kursi, monitor..." class="flex-1 min-w-0 bg-transparent border-0 p-0 px-xs font-body text-body-md text-[#0B0B0D] placeholder:text-[#6B7280] focus:ring-0">
          <button id="mobile-search-submit-btn" type="button" aria-label="Cari sekarang" class="w-8 h-8 rounded-full bg-[#0B0B0D] text-white flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-[17px]" aria-hidden="true">search</span>
          </button>
        </div>
      <?php else: ?>
        <form action="<?= Helpers::e(Helpers::baseUrl('/katalog')) ?>" method="GET" class="flex items-center gap-xs">
          <input type="search" name="q" value="<?= Helpers::e($searchQueryValue) ?>" aria-label="Cari aset lelang" placeholder="Cari laptop, kursi, monitor..." class="flex-1 min-w-0 bg-transparent border-0 p-0 px-xs font-body text-body-md text-[#0B0B0D] placeholder:text-[#6B7280] focus:ring-0">
          <button type="submit" aria-label="Cari sekarang" class="w-8 h-8 rounded-full bg-[#0B0B0D] text-white flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-[17px]" aria-hidden="true">search</span>
          </button>
        </form>
      <?php endif; ?>
    </div>

    <!-- Mobile Frosted Glass Dropdown Menu (<lg) -->
    <div id="mobile-nav-drawer" class="hidden lg:hidden pointer-events-auto max-w-[1400px] mx-auto mt-2 rounded-2xl bg-white/90 backdrop-blur-xl border border-black/10 shadow-[0_12px_36px_rgba(15,23,42,0.14)] px-md py-md flex-col gap-md text-[#0B0B0D]">
      <div class="flex items-center justify-between gap-sm pb-sm border-b border-black/10">
        <div class="flex items-center gap-sm min-w-0">
          <span class="w-9 h-9 rounded-full bg-[#A8673A] text-white flex items-center justify-center font-label text-label-sm shrink-0">
            <?= Helpers::e(Helpers::initials($user['full_name'])) ?>
          </span>
          <div class="flex flex-col min-w-0">
            <span class="font-title text-label-md text-[#0B0B0D] truncate"><?= Helpers::e($user['full_name']) ?></span>
            <span class="font-label text-label-sm text-[#6B7280] truncate"><?= Helpers::e($user['department']) ?></span>
          </div>
        </div>
        <span class="px-sm py-xs rounded-full bg-black/5 font-label text-label-sm text-[#6A5C56] shrink-0 tabular-nums">
          NIP <?= Helpers::e($user['nip']) ?>
        </span>
      </div>

      <nav aria-label="Navigasi mobile" class="flex flex-col gap-xs">
        <a href="<?= Helpers::e(Helpers::baseUrl('/')) ?>" class="mobile-nav-link flex items-center justify-between px-md py-sm rounded-xl font-label text-label-md <?= $activeNav === 'home' ? 'bg-black/5 text-[#0B0B0D] font-semibold' : 'text-[#374151] hover:bg-black/5' ?>">
          <span>Beranda</span>
          <span class="material-symbols-outlined text-title-md text-[#6B7280]" aria-hidden="true">chevron_right</span>
        </a>
        <a href="<?= Helpers::e(Helpers::baseUrl('/#deals')) ?>" class="mobile-nav-link flex items-center justify-between px-md py-sm rounded-xl font-label text-label-md text-[#374151] hover:bg-black/5">
          <span>Segera Berakhir</span>
          <span class="material-symbols-outlined text-title-md text-[#6B7280]" aria-hidden="true">chevron_right</span>
        </a>
        <a href="<?= Helpers::e(Helpers::baseUrl('/katalog')) ?>" class="mobile-nav-link flex items-center justify-between px-md py-sm rounded-xl font-label text-label-md <?= $activeNav === 'katalog' ? 'bg-black/5 text-[#0B0B0D] font-semibold' : 'text-[#374151] hover:bg-black/5' ?>">
          <span>Katalog Aset</span>
          <span class="material-symbols-outlined text-title-md text-[#6B7280]" aria-hidden="true">chevron_right</span>
        </a>
        <a href="<?= Helpers::e(Helpers::baseUrl('/#kategori')) ?>" class="mobile-nav-link flex items-center justify-between px-md py-sm rounded-xl font-label text-label-md text-[#374151] hover:bg-black/5">
          <span>Kategori</span>
          <span class="material-symbols-outlined text-title-md text-[#6B7280]" aria-hidden="true">chevron_right</span>
        </a>
        <a href="<?= Helpers::e(Helpers::baseUrl('/#aturan')) ?>" class="mobile-nav-link flex items-center justify-between px-md py-sm rounded-xl font-label text-label-md text-[#374151] hover:bg-black/5">
          <span>Aturan Lelang</span>
          <span class="material-symbols-outlined text-title-md text-[#6B7280]" aria-hidden="true">chevron_right</span>
        </a>
      </nav>

      <div class="grid grid-cols-2 gap-sm pt-sm border-t border-black/10">
        <a href="<?= Helpers::e(Helpers::baseUrl('/bid-saya')) ?>" class="inline-flex items-center justify-center gap-xs px-md py-sm rounded-full bg-black/5 border border-black/10 font-label text-label-md text-[#0B0B0D] hover:bg-black/10 transition-colors">
          <span class="material-symbols-outlined text-title-md text-[#A8673A]" aria-hidden="true">shopping_cart</span>
          <span>Keranjang</span>
        </a>
        <form method="POST" action="<?= Helpers::e(Helpers::baseUrl('/logout')) ?>" class="flex">
          <input type="hidden" name="_csrf" value="<?= Helpers::e(Helpers::csrfToken()) ?>">
          <button type="submit" class="w-full inline-flex items-center justify-center gap-xs px-md py-sm rounded-full bg-[#0B0B0D] text-white hover:bg-[#6A5C56] font-label text-label-md transition-colors">
            <span class="material-symbols-outlined text-title-md" aria-hidden="true">logout</span>
            <span>Keluar</span>
          </button>
        </form>
      </div>
    </div>
  </header>

  <!-- Bottom In-Flow Spacer completing the Dark Brown Backdrop Band below Navbar -->
  <div aria-hidden="true" class="w-full h-[29px] sm:h-[39px] pointer-events-none"></div>

  <!-- Live Outbid / Winner Floating Toast Container -->
  <div id="live-alert-toast" class="fixed bottom-5 right-5 z-50 max-w-sm w-[calc(100%-2.5rem)] flex flex-col gap-sm pointer-events-none"></div>

  <?php if ($showRulesPopup): ?>
    <!-- Aturan Lelang Modal Popup (Post-Login Agreement) -->
    <div id="rules-popup-modal" class="fixed inset-0 z-[70] bg-[#1B1E28]/75 backdrop-blur-sm flex items-center justify-center p-md sm:p-lg overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="rules-popup-title">
      <div class="w-full max-w-xl bg-white border border-border-subtle rounded-2xl shadow-2xl overflow-hidden my-auto">
        <div class="bg-[#3B2314] text-white px-xl py-lg flex items-center gap-md">
          <span class="w-10 h-10 rounded-full bg-white/15 text-amber-300 flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-title-lg" aria-hidden="true">gavel</span>
          </span>
          <div>
            <span class="font-label text-[11px] uppercase tracking-widest text-amber-200">PERSETUJUAN PESERTA LELANG</span>
            <h2 id="rules-popup-title" class="font-headline text-title-lg text-white">Aturan Lelang Internal MAKA</h2>
          </div>
        </div>

        <div class="p-xl flex flex-col gap-lg">
          <p class="font-body text-body-md text-gray-caption">
            Selamat datang, <strong class="text-on-surface"><?= Helpers::e($user['full_name']) ?></strong>. Sebelum mengikuti penawaran, harap baca dan setujui ketentuan resmi berikut:
          </p>

          <ol class="flex flex-col gap-sm bg-[#F5F3F1] border border-border-subtle rounded-xl p-lg font-body text-body-md text-on-surface list-decimal pl-2xl">
            <li><strong>Khusus Karyawan Aktif:</strong> Seluruh penawaran tercatat berdasarkan NIP resmi karyawan dan bersifat mengikat.</li>
            <li><strong>Kelipatan Bid Tetap:</strong> Setiap kenaikan tawaran harus mengikuti nominal kelipatan yang berlaku pada aset lelang.</li>
            <li><strong>Pembayaran &amp; Bukti Bayar:</strong> Pemenang lelang menerima email invoice sesuai rekening Company pemilik aset dan wajib mengunggah bukti pembayaran melalui portal.</li>
            <li><strong>Serah Terima Tim GA:</strong> Setelah bukti pembayaran diterima, mohon menunggu verifikasi dan konfirmasi jadwal pengambilan oleh <strong>Tim GA</strong>.</li>
          </ol>

          <label class="flex items-start gap-sm p-md rounded-xl border border-border-subtle bg-white hover:border-[#6A5C56] cursor-pointer select-none">
            <input id="rules-agree-checkbox" type="checkbox" class="mt-0.5 rounded border-border-strong text-[#16A34A] focus:ring-[#16A34A]">
            <span class="font-label text-label-md text-on-surface">
              <strong>Agree</strong> — Saya telah membaca, memahami, dan menyetujui seluruh Aturan Lelang Internal MAKA.
            </span>
          </label>

          <button id="war-lelang-btn" type="button" disabled class="w-full py-md px-xl rounded-full bg-[#16A34A] text-white font-label text-label-lg inline-flex items-center justify-center gap-xs transition-all disabled:opacity-40 disabled:cursor-not-allowed hover:bg-[#15803D]">
            <span class="material-symbols-outlined text-title-md" aria-hidden="true">bolt</span>
            <span>War Lelang Aset</span>
          </button>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <script>
    (function () {
      const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.getAttribute("content") || "";
      const NOTIF_API = <?= json_encode(Helpers::baseUrl('/api/notifications')) ?>;
      const NOTIF_READ_API = <?= json_encode(Helpers::baseUrl('/api/notifications/read')) ?>;
      const ACCEPT_RULES_API = <?= json_encode(Helpers::baseUrl('/api/accept-rules')) ?>;
      const INITIAL_NOTIFS = <?= json_encode(array_map(static function ($n) {
          return [
              'id' => (int) $n['id'],
              'asset_id' => $n['asset_id'] ? (int) $n['asset_id'] : null,
              'type' => $n['type'],
              'title' => $n['title'],
              'message' => $n['message'],
              'action_url' => $n['action_url'] ? Helpers::baseUrl($n['action_url']) : null,
              'is_read' => ((int) $n['is_read'] === 1),
              'created_at_formatted' => Helpers::formatDateWib((string) $n['created_at']),
          ];
      }, $initialNotifs), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

      const menuBtn = document.getElementById("mobile-menu-btn");
      const menuIcon = document.getElementById("mobile-menu-icon");
      const drawer = document.getElementById("mobile-nav-drawer");
      const profileBtn = document.getElementById("profile-popover-btn");
      const profilePopover = document.getElementById("profile-popover");
      const mobileSearchBtn = document.getElementById("mobile-search-btn");
      const mobileSearchDrawer = document.getElementById("mobile-search-drawer");
      const mobileSearchInput = document.getElementById("mobile-catalog-search");
      const desktopSearchInput = document.getElementById("catalog-search");
      const mobileSearchSubmit = document.getElementById("mobile-search-submit-btn");
      const desktopSearchSubmit = document.getElementById("search-submit-btn");

      function toggleMobileMenu(forceClose = false) {
        if (!menuBtn || !drawer) return;
        const isOpen = !drawer.classList.contains("hidden");
        const nextOpen = forceClose ? false : !isOpen;
        drawer.classList.toggle("hidden", !nextOpen);
        drawer.classList.toggle("flex", nextOpen);
        menuBtn.setAttribute("aria-expanded", nextOpen ? "true" : "false");
        if (menuIcon) menuIcon.textContent = nextOpen ? "close" : "menu";
        if (nextOpen && mobileSearchDrawer) {
          mobileSearchDrawer.classList.add("hidden");
        }
      }

      if (menuBtn && drawer) {
        menuBtn.addEventListener("click", () => toggleMobileMenu(false));
        drawer.querySelectorAll(".mobile-nav-link").forEach(link => {
          link.addEventListener("click", () => toggleMobileMenu(true));
        });
      }

      if (profileBtn && profilePopover) {
        profileBtn.addEventListener("click", e => {
          e.stopPropagation();
          const isOpen = !profilePopover.classList.contains("hidden");
          profilePopover.classList.toggle("hidden", isOpen);
          profilePopover.classList.toggle("flex", !isOpen);
          profileBtn.setAttribute("aria-expanded", !isOpen ? "true" : "false");
        });
        document.addEventListener("click", e => {
          if (!profilePopover.contains(e.target) && !profileBtn.contains(e.target)) {
            profilePopover.classList.add("hidden");
            profilePopover.classList.remove("flex");
            profileBtn.setAttribute("aria-expanded", "false");
          }
        });
      }

      if (mobileSearchBtn && mobileSearchDrawer) {
        mobileSearchBtn.addEventListener("click", () => {
          const isOpen = !mobileSearchDrawer.classList.contains("hidden");
          mobileSearchDrawer.classList.toggle("hidden", isOpen);
          mobileSearchBtn.setAttribute("aria-expanded", !isOpen ? "true" : "false");
          if (!isOpen) {
            toggleMobileMenu(true);
            const inp = mobileSearchDrawer.querySelector("input");
            if (inp) setTimeout(() => inp.focus(), 50);
          }
        });
      }

      if (mobileSearchInput && desktopSearchInput) {
        mobileSearchInput.addEventListener("input", () => {
          desktopSearchInput.value = mobileSearchInput.value;
          desktopSearchInput.dispatchEvent(new Event("input", { bubbles: true }));
        });
        desktopSearchInput.addEventListener("input", () => {
          if (mobileSearchInput.value !== desktopSearchInput.value) {
            mobileSearchInput.value = desktopSearchInput.value;
          }
        });
        if (mobileSearchSubmit && desktopSearchSubmit) {
          mobileSearchSubmit.addEventListener("click", () => desktopSearchSubmit.click());
        }
      }

      // --- Aturan Lelang Post-Login Popup ---
      const rulesModal = document.getElementById("rules-popup-modal");
      const agreeChk = document.getElementById("rules-agree-checkbox");
      const warBtn = document.getElementById("war-lelang-btn");
      if (rulesModal && agreeChk && warBtn) {
        agreeChk.addEventListener("change", () => {
          warBtn.disabled = !agreeChk.checked;
        });
        warBtn.addEventListener("click", async () => {
          if (!agreeChk.checked) return;
          warBtn.disabled = true;
          try {
            await fetch(ACCEPT_RULES_API, {
              method: "POST",
              headers: { "Content-Type": "application/json", "X-CSRF-Token": CSRF_TOKEN },
              body: JSON.stringify({ _csrf: CSRF_TOKEN })
            });
          } catch (_) {}
          rulesModal.remove();
        });
      }

      // --- Real-time Outbid & Winner Notification Bell + Polling ---
      const notifBtn = document.getElementById("notif-btn");
      const notifBadge = document.getElementById("notif-badge");
      const notifPopover = document.getElementById("notif-popover");
      const notifList = document.getElementById("notif-list");
      const markAllBtn = document.getElementById("notif-mark-all-btn");
      const toastContainer = document.getElementById("live-alert-toast");

      let notifsState = Array.isArray(INITIAL_NOTIFS) ? INITIAL_NOTIFS : [];
      let lastSeenNotifId = notifsState.reduce((mx, n) => Math.max(mx, Number(n.id || 0)), 0);

      function escHtml(s) {
        return String(s ?? "").replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
      }

      function renderNotifs(items, unreadCount) {
        if (notifBadge) {
          notifBadge.textContent = String(unreadCount);
          notifBadge.classList.toggle("hidden", unreadCount <= 0);
          notifBadge.classList.toggle("flex", unreadCount > 0);
        }
        if (!notifList) return;
        if (!items || items.length === 0) {
          notifList.innerHTML = `<div class="p-lg text-center font-body text-body-md text-[#6B7280]">Belum ada notifikasi lelang.</div>`;
          return;
        }
        notifList.innerHTML = items.map(n => {
          const icon = n.type === "auction_won" ? "emoji_events" : (n.type === "outbid" ? "warning" : "notifications");
          const iconColor = n.type === "auction_won" ? "text-[#16A34A]" : (n.type === "outbid" ? "text-[#EF4444]" : "text-[#6A5C56]");
          const unreadBg = !n.is_read ? "bg-amber-50/70" : "bg-white";
          const href = n.action_url || "#";
          return `
            <a href="${escHtml(href)}" data-notif-id="${n.id}" class="notif-item block p-md hover:bg-black/[0.03] transition-colors ${unreadBg}">
              <div class="flex items-start gap-sm">
                <span class="material-symbols-outlined text-[19px] ${iconColor} shrink-0 mt-0.5" aria-hidden="true">${icon}</span>
                <div class="min-w-0 flex-1">
                  <div class="flex items-center justify-between gap-xs">
                    <span class="font-title text-label-md text-[#0B0B0D] truncate">${escHtml(n.title)}</span>
                    ${!n.is_read ? '<span class="w-2 h-2 rounded-full bg-[#EF4444] shrink-0"></span>' : ''}
                  </div>
                  <p class="font-body text-[12px] text-[#4B5563] mt-0.5 leading-snug">${escHtml(n.message)}</p>
                  <span class="font-label text-[10px] text-[#9CA3AF] mt-1 block">${escHtml(n.created_at_formatted)}</span>
                </div>
              </div>
            </a>
          `;
        }).join("");

        notifList.querySelectorAll(".notif-item").forEach(el => {
          el.addEventListener("click", () => {
            const nid = Number(el.dataset.notifId || 0);
            if (nid > 0) {
              navigator.sendBeacon?.(NOTIF_READ_API, new Blob([JSON.stringify({ _csrf: CSRF_TOKEN, id: nid })], { type: "application/json" }));
            }
          });
        });
      }

      function showAlertToast(n) {
        if (!toastContainer) return;
        const el = document.createElement("div");
        const isWin = n.type === "auction_won";
        el.className = "pointer-events-auto rounded-2xl bg-[#1E1E1D] text-white border border-white/15 shadow-2xl p-md flex items-start gap-sm";
        el.innerHTML = `
          <span class="material-symbols-outlined text-[22px] ${isWin ? "text-[#16A34A]" : "text-[#F59E0B]"} shrink-0" aria-hidden="true">${isWin ? "emoji_events" : "notifications_active"}</span>
          <div class="min-w-0 flex-1">
            <p class="font-title text-label-md text-white leading-tight">${escHtml(n.title)}</p>
            <p class="font-body text-[12px] text-neutral-300 mt-1 leading-snug">${escHtml(n.message)}</p>
            ${n.action_url ? `<a href="${escHtml(n.action_url)}" class="inline-block mt-xs font-label text-label-sm text-amber-300 hover:underline">${isWin ? "Upload Bukti Pembayaran →" : "Lihat & Naikkan Bid →"}</a>` : ""}
          </div>
          <button type="button" aria-label="Tutup" class="text-neutral-400 hover:text-white shrink-0">
            <span class="material-symbols-outlined text-[18px]">close</span>
          </button>
        `;
        el.querySelector("button")?.addEventListener("click", () => el.remove());
        toastContainer.appendChild(el);
        setTimeout(() => el.remove(), 9000);
      }

      if (notifBtn && notifPopover) {
        renderNotifs(notifsState, <?= (int) $initialUnreadCount ?>);
        notifBtn.addEventListener("click", e => {
          e.stopPropagation();
          const isOpen = !notifPopover.classList.contains("hidden");
          notifPopover.classList.toggle("hidden", isOpen);
          notifPopover.classList.toggle("flex", !isOpen);
          notifBtn.setAttribute("aria-expanded", !isOpen ? "true" : "false");
          if (!isOpen && profilePopover) {
            profilePopover.classList.add("hidden");
            profilePopover.classList.remove("flex");
          }
        });
        document.addEventListener("click", e => {
          if (!notifPopover.contains(e.target) && !notifBtn.contains(e.target)) {
            notifPopover.classList.add("hidden");
            notifPopover.classList.remove("flex");
            notifBtn.setAttribute("aria-expanded", "false");
          }
        });
      }

      markAllBtn?.addEventListener("click", async () => {
        try {
          await fetch(NOTIF_READ_API, {
            method: "POST",
            headers: { "Content-Type": "application/json", "X-CSRF-Token": CSRF_TOKEN },
            body: JSON.stringify({ _csrf: CSRF_TOKEN })
          });
          notifsState = notifsState.map(n => ({ ...n, is_read: true }));
          renderNotifs(notifsState, 0);
        } catch (_) {}
      });

      async function pollNotifications() {
        try {
          const url = NOTIF_API + (lastSeenNotifId > 0 ? `?since_id=${lastSeenNotifId}` : "");
          const res = await fetch(url, { cache: "no-store" });
          if (!res.ok) return;
          const data = await res.json();
          if (!data.success) return;
          notifsState = data.items || [];
          renderNotifs(notifsState, Number(data.unread_count || 0));
          if (Array.isArray(data.new_unread) && data.new_unread.length > 0) {
            data.new_unread.forEach(n => {
              if (n.id > lastSeenNotifId) {
                lastSeenNotifId = n.id;
                showAlertToast(n);
              }
            });
            window.refreshBidCart?.();
          } else {
            lastSeenNotifId = notifsState.reduce((mx, n) => Math.max(mx, Number(n.id || 0)), lastSeenNotifId);
          }
        } catch (_) {}
      }

      if (notifBtn) {
        setInterval(pollNotifications, 6000);
      }
    })();
  </script>
