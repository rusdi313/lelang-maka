<?php
use App\Core\Helpers;
?>
  <!-- Multi-Column Corporate Marketplace Footer -->
  <footer class="w-full bg-[#1E1E1D] text-white border-t border-white/10 py-2xl">
    <div class="max-w-[1440px] mx-auto px-lg md:px-2xl lg:px-page-x grid grid-cols-1 md:grid-cols-4 gap-2xl pb-2xl border-b border-white/10">
      <div class="flex flex-col gap-sm">
        <span class="font-title text-title-lg text-white uppercase">lelang.maka.id</span>
        <p class="font-body text-body-md text-neutral-300">
          Portal lelang aset internal resmi untuk seluruh karyawan aktif MAKA.
        </p>
      </div>
      <div class="flex flex-col gap-xs">
        <span class="font-label text-label-lg text-white mb-xs">Kategori</span>
        <a href="<?= Helpers::e(Helpers::baseUrl('/katalog?cat=Elektronik')) ?>" class="font-body text-body-md text-neutral-300 hover:text-white transition-colors">Elektronik</a>
        <a href="<?= Helpers::e(Helpers::baseUrl('/katalog?cat=Furnitur')) ?>" class="font-body text-body-md text-neutral-300 hover:text-white transition-colors">Furnitur Kantor</a>
        <a href="<?= Helpers::e(Helpers::baseUrl('/katalog?cat=Perangkat+Kerja')) ?>" class="font-body text-body-md text-neutral-300 hover:text-white transition-colors">Perangkat Kerja</a>
      </div>
      <div class="flex flex-col gap-xs">
        <span class="font-label text-label-lg text-white mb-xs">Portal Karyawan</span>
        <a href="<?= Helpers::e(Helpers::baseUrl('/katalog')) ?>" class="font-body text-body-md text-neutral-300 hover:text-white transition-colors">Katalog Lelang</a>
        <a href="<?= Helpers::e(Helpers::baseUrl('/bid-saya')) ?>" class="font-body text-body-md text-neutral-300 hover:text-white transition-colors">Keranjang Bid Saya</a>
        <a href="<?= Helpers::e(Helpers::baseUrl('/admin/login')) ?>" class="font-body text-body-md text-neutral-300 hover:text-white transition-colors">Admin Panel</a>
      </div>
      <div class="flex flex-col gap-xs">
        <span class="font-label text-label-lg text-white mb-xs">Bantuan Internal</span>
        <span class="font-body text-body-md text-neutral-300">Tim Asset Management &amp; IT Operations</span>
        <span class="font-body text-body-md text-amber-300">asset-ops@maka.id</span>
      </div>
    </div>
    <div class="max-w-[1440px] mx-auto px-lg md:px-2xl lg:px-page-x pt-lg flex flex-col sm:flex-row items-center justify-between gap-md">
      <p class="font-label text-label-md text-neutral-400">© 2026 by Rusdi — Portal Lelang Aset Internal MAKA</p>
      <p class="font-label text-label-md text-neutral-400">Transparan • Terverifikasi NIP</p>
    </div>
  </footer>
