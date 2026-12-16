<?php
use App\Core\Helpers;

$footerCurveBg = ($isHomePage ?? false) ? 'bg-white' : 'bg-surface';
?>
  <!-- Multi-Column Corporate Marketplace Footer (Matching Reference Layout with Signature Top Curve) -->
  <footer class="w-full bg-[#1E1E1D] text-white mt-auto">
    <!-- Top Curved Edge Transition -->
    <div class="w-full <?= $footerCurveBg ?> rounded-b-[28px] md:rounded-b-[44px] h-7 md:h-10" aria-hidden="true"></div>

    <div class="max-w-[1440px] mx-auto px-lg md:px-2xl lg:px-page-x pt-2xl pb-2xl">
      <!-- Top Bar: Brand + Single Keranjang Saya CTA on Far Right -->
      <div class="pb-2xl border-b border-white/10 flex flex-col sm:flex-row sm:items-center justify-between gap-lg">
        <!-- Left Brand -->
        <a href="<?= Helpers::e(Helpers::baseUrl('/')) ?>" class="inline-flex items-center gap-sm shrink-0">
          <img src="<?= Helpers::e(Helpers::baseUrl('uploads/assets/logo-maka-putih.png')) ?>" alt="Logo MAKA" class="w-9 h-9 object-contain shrink-0">
          <div class="flex flex-col">
            <span class="font-title text-title-lg text-white leading-none tracking-tight">lelang.maka.id</span>
            <span class="font-label text-label-sm text-neutral-400">MAKA Asset Auction</span>
          </div>
        </a>

        <!-- Far Right: Keranjang Saya CTA -->
        <a href="<?= Helpers::e(Helpers::baseUrl('/bid-saya')) ?>" class="inline-flex items-center gap-sm px-md py-sm rounded-lg bg-black/70 border border-white/15 hover:border-[#A8673A] transition-colors shrink-0 self-start sm:self-auto">
          <span class="material-symbols-outlined text-headline-md text-amber-300" aria-hidden="true">shopping_cart</span>
          <div class="flex flex-col leading-tight">
            <span class="font-label text-[10px] text-neutral-400">Pantau Tawaran</span>
            <span class="font-title text-label-md text-white">Keranjang Saya</span>
          </div>
        </a>
      </div>

      <!-- Middle 5-Column Directory Grid -->
      <div class="py-2xl border-b border-white/10 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-xl">
        <div class="flex flex-col gap-xs">
          <span class="font-label text-label-sm text-neutral-400 mb-xs">Kategori Aset</span>
          <a href="<?= Helpers::e(Helpers::baseUrl('/katalog?cat=Elektronik')) ?>" class="font-body text-body-md text-neutral-200 hover:text-white transition-colors">Elektronik &amp; Laptop</a>
          <a href="<?= Helpers::e(Helpers::baseUrl('/katalog?cat=Furnitur')) ?>" class="font-body text-body-md text-neutral-200 hover:text-white transition-colors">Furnitur Kantor</a>
          <a href="<?= Helpers::e(Helpers::baseUrl('/katalog?cat=Perangkat+Kerja')) ?>" class="font-body text-body-md text-neutral-200 hover:text-white transition-colors">Perangkat Kerja</a>
          <a href="<?= Helpers::e(Helpers::baseUrl('/katalog?cat=Aksesoris')) ?>" class="font-body text-body-md text-neutral-200 hover:text-white transition-colors">Aksesoris Studio</a>
        </div>

        <div class="flex flex-col gap-xs">
          <span class="font-label text-label-sm text-neutral-400 mb-xs">Portal Lelang</span>
          <a href="<?= Helpers::e(Helpers::baseUrl('/')) ?>" class="font-body text-body-md text-neutral-200 hover:text-white transition-colors">Beranda Marketplace</a>
          <a href="<?= Helpers::e(Helpers::baseUrl('/#deals')) ?>" class="font-body text-body-md text-neutral-200 hover:text-white transition-colors">Lelang Segera Berakhir</a>
          <a href="<?= Helpers::e(Helpers::baseUrl('/katalog')) ?>" class="font-body text-body-md text-neutral-200 hover:text-white transition-colors">Katalog Produk Lelang</a>
          <a href="<?= Helpers::e(Helpers::baseUrl('/bid-saya')) ?>" class="font-body text-body-md text-neutral-200 hover:text-white transition-colors">Keranjang Saya</a>
        </div>

        <div class="flex flex-col gap-xs">
          <span class="font-label text-label-sm text-neutral-400 mb-xs">Akses Akun</span>
          <a href="<?= Helpers::e(Helpers::baseUrl('/login')) ?>" class="font-body text-body-md text-neutral-200 hover:text-white transition-colors">Login Karyawan (NIP)</a>
          <a href="<?= Helpers::e(Helpers::baseUrl('/admin/login')) ?>" class="font-body text-body-md text-neutral-200 hover:text-white transition-colors">Login Admin Panel</a>
          <a href="<?= Helpers::e(Helpers::baseUrl('/admin?tab=aset')) ?>" class="font-body text-body-md text-neutral-200 hover:text-white transition-colors">Manajemen Aset</a>
          <a href="<?= Helpers::e(Helpers::baseUrl('/admin?tab=bid')) ?>" class="font-body text-body-md text-neutral-200 hover:text-white transition-colors">Laporan Pemenang</a>
        </div>

        <div class="flex flex-col gap-xs">
          <span class="font-label text-label-sm text-neutral-400 mb-xs">Panduan Lelang</span>
          <a href="<?= Helpers::e(Helpers::baseUrl('/#aturan')) ?>" class="font-body text-body-md text-neutral-200 hover:text-white transition-colors">Syarat Karyawan Aktif</a>
          <a href="<?= Helpers::e(Helpers::baseUrl('/#aturan')) ?>" class="font-body text-body-md text-neutral-200 hover:text-white transition-colors">Aturan Kelipatan Bid</a>
          <a href="<?= Helpers::e(Helpers::baseUrl('/#aturan')) ?>" class="font-body text-body-md text-neutral-200 hover:text-white transition-colors">Serah Terima GA/IT</a>
          <a href="<?= Helpers::e(Helpers::baseUrl('/katalog')) ?>" class="font-body text-body-md text-neutral-200 hover:text-white transition-colors">Inspeksi Unit Studio</a>
        </div>

        <div class="flex flex-col gap-xs">
          <span class="font-label text-label-sm text-neutral-400 mb-xs">Bantuan Internal</span>
          <span class="font-body text-body-md text-neutral-200">Tim Asset Management</span>
          <span class="font-body text-body-md text-neutral-200">IT Operations MAKA</span>
          <a href="mailto:asset-ops@maka.id" class="font-body text-body-md text-amber-300 hover:underline">asset-ops@maka.id</a>
          <span class="font-body text-body-md text-neutral-400">Gedung MAKA Lt. 3 • Ext. 412</span>
        </div>
      </div>

      <!-- Bottom Legal & Trust Strip -->
      <div class="pt-lg flex flex-col sm:flex-row items-center justify-between gap-md">
        <p class="font-label text-label-md text-neutral-400">© 2026 by Rusdi — Portal Lelang Aset Internal MAKA</p>
        <div class="flex flex-wrap items-center gap-xs">
          <span class="px-sm py-xs rounded bg-white/10 font-label text-[11px] text-neutral-200">Transparan</span>
          <span class="px-sm py-xs rounded bg-white/10 font-label text-[11px] text-neutral-200">Terverifikasi NIP</span>
          <span class="px-sm py-xs rounded bg-white/10 font-label text-[11px] text-neutral-200">Real-Time Bid</span>
        </div>
      </div>
    </div>
  </footer>
