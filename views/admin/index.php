<?php
use App\Core\Helpers;

$pageTitle = 'lelang.maka.id — Admin Panel & No-Code CMS';
$bodyClass = 'min-h-screen bg-white text-on-surface font-body antialiased selection:bg-terracotta selection:text-on-terracotta';
require __DIR__ . '/../partials/head.php';

$heroPreview = !empty($settings['hero_image'])
    ? Helpers::resolveImageUrl($settings['hero_image'])
    : Helpers::svgPlaceholder('Hero Banner');

$navItems = [
    ['id' => 'ringkasan', 'icon' => 'dashboard', 'label' => 'Ringkasan Lelang'],
    ['id' => 'aset', 'icon' => 'inventory_2', 'label' => 'Kelola Aset Lelang'],
    ['id' => 'monitoring', 'icon' => 'monitoring', 'label' => 'Monitoring Live Bid'],
    ['id' => 'cms', 'icon' => 'palette', 'label' => 'Kustomisasi Tampilan (CMS)'],
    ['id' => 'karyawan', 'icon' => 'group', 'label' => 'Database Karyawan (NIP)'],
];

$headerTitles = [
    'ringkasan' => ['PANEL MONITORING', 'Ringkasan Operasional Lelang'],
    'aset' => ['MANAJEMEN INVENTARIS', 'Kelola Aset & Jadwal Lelang'],
    'monitoring' => ['AUDIT PENAWARAN REAL-TIME', 'Monitoring Live Bid & Pembatalan'],
    'cms' => ['PANEL PENGELOLAAN NO-CODE', 'Kustomisasi Tampilan & Aturan Global'],
    'karyawan' => ['SINKRONISASI DATA PEGAWAI', 'Database Karyawan (NIP) & Import CSV'],
];
[$eyebrowTitle, $mainTitle] = $headerTitles[$tab];
?>

  <div class="min-h-screen flex flex-col lg:flex-row bg-white">
    <!-- Mobile Compact Admin Top Header (without nav bar; nav is floating at bottom) -->
    <div class="lg:hidden bg-[#3B2314] text-[#FAF8F2] border-b border-[#543420] px-md py-md flex items-center justify-between gap-sm">
      <a href="<?= Helpers::e(Helpers::baseUrl('/')) ?>" class="flex items-center gap-sm min-w-0">
        <img src="<?= Helpers::e(Helpers::baseUrl('uploads/assets/logo-maka-putih.png')) ?>" alt="Logo MAKA" class="w-8 h-8 object-contain shrink-0">
        <span class="font-display text-title-md text-white leading-tight truncate">MAKA Admin</span>
      </a>
      <div class="flex items-center gap-xs shrink-0">
        <a href="<?= Helpers::e(Helpers::baseUrl('/')) ?>" class="inline-flex items-center gap-xs px-sm py-xs rounded-full border border-[#6E452C] bg-[#4A2D1B] font-label text-label-sm text-[#FAF8F2]">
          <span class="material-symbols-outlined text-label-lg" aria-hidden="true">storefront</span>
          <span>Portal</span>
        </a>
        <form method="POST" action="<?= Helpers::e(Helpers::baseUrl('/logout')) ?>" class="inline">
          <input type="hidden" name="_csrf" value="<?= Helpers::e(Helpers::csrfToken()) ?>">
          <button type="submit" title="Logout" aria-label="Logout" class="inline-flex items-center justify-center w-8 h-8 rounded-full border border-[#6E452C] bg-[#4A2D1B] text-[#E4D7C8] hover:text-white">
            <span class="material-symbols-outlined text-label-lg" aria-hidden="true">logout</span>
          </button>
        </form>
      </div>
    </div>

    <!-- Desktop Left Sticky Dark-Brown Sidebar -->
    <aside class="hidden lg:flex w-64 shrink-0 lg:sticky lg:top-0 lg:h-screen lg:overflow-y-auto bg-[#3B2314] text-[#FAF8F2] border-r border-[#543420] flex-col justify-between p-lg">
      <div class="flex flex-col gap-xl">
        <div class="flex items-center justify-between">
          <a href="<?= Helpers::e(Helpers::baseUrl('/')) ?>" class="flex items-center gap-md px-sm py-xs rounded focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-terracotta">
            <img src="<?= Helpers::e(Helpers::baseUrl('uploads/assets/logo-maka-putih.png')) ?>" alt="Logo MAKA" class="w-9 h-9 object-contain shrink-0">
            <div class="flex flex-col">
              <span class="font-display text-title-md text-white leading-tight">MAKA Admin</span>
            </div>
          </a>
        </div>

        <nav aria-label="Menu Admin" class="flex flex-col gap-xs">
          <?php foreach ($navItems as $item): ?>
            <?php $active = ($tab === $item['id']); ?>
            <a
              href="<?= Helpers::e(Helpers::baseUrl('/admin?tab=' . $item['id'])) ?>"
              <?= $active ? 'aria-current="page"' : '' ?>
              class="shrink-0 flex items-center gap-md px-md py-md rounded font-label text-label-md transition-colors duration-state-change <?= $active ? 'bg-terracotta text-white shadow-sm' : 'text-[#E4D7C8] hover:bg-[#52321F] hover:text-white' ?>"
            >
              <span class="material-symbols-outlined text-title-lg shrink-0" aria-hidden="true"><?= Helpers::e($item['icon']) ?></span>
              <span class="whitespace-nowrap"><?= Helpers::e($item['label']) ?></span>
            </a>
          <?php endforeach; ?>
        </nav>
      </div>

      <!-- Admin Profile Footer -->
      <div class="flex flex-col gap-md pt-lg border-t border-[#543420]">
        <a href="<?= Helpers::e(Helpers::baseUrl('/')) ?>" class="inline-flex items-center justify-center gap-xs px-md py-sm rounded border border-[#6E452C] bg-[#4A2D1B] hover:bg-[#5B3822] font-label text-label-md text-[#FAF8F2] transition-colors">
          <span class="material-symbols-outlined text-title-md" aria-hidden="true">storefront</span>
          <span>Lihat Portal Lelang</span>
        </a>
        <div class="flex items-center justify-between gap-sm px-xs">
          <div class="flex items-center gap-sm min-w-0">
            <span class="w-8 h-8 rounded-full bg-terracotta text-white flex items-center justify-center font-label text-label-sm shrink-0">
              <?= Helpers::e(Helpers::initials($admin['full_name'])) ?>
            </span>
            <div class="min-w-0">
              <p class="font-label text-label-md text-white truncate"><?= Helpers::e($admin['full_name']) ?></p>
              <p class="font-label text-label-sm text-[#D6C3B3] truncate"><?= Helpers::e($admin['department']) ?></p>
            </div>
          </div>
          <form method="POST" action="<?= Helpers::e(Helpers::baseUrl('/logout')) ?>">
            <input type="hidden" name="_csrf" value="<?= Helpers::e(Helpers::csrfToken()) ?>">
            <button type="submit" title="Logout" aria-label="Logout" class="p-xs rounded text-[#E4D7C8] hover:text-white hover:bg-[#52321F]">
              <span class="material-symbols-outlined text-title-md" aria-hidden="true">logout</span>
            </button>
          </form>
        </div>
      </div>
    </aside>

    <!-- Main Content Area -->
    <div class="flex-1 min-w-0 flex flex-col bg-white">
      <header class="bg-white border-b border-border-warm px-lg md:px-2xl py-lg flex flex-wrap items-center justify-between gap-lg">
        <div class="flex flex-col gap-xs">
          <span class="font-label text-label-sm uppercase tracking-wider text-terracotta-hover"><?= Helpers::e($eyebrowTitle) ?></span>
          <h1 class="font-headline text-headline-md text-on-surface"><?= Helpers::e($mainTitle) ?></h1>
        </div>

        <div class="flex flex-wrap items-center gap-md">
          <?php if ($tab === 'cms'): ?>
            <button form="cms-settings-form" type="submit" class="inline-flex items-center justify-center gap-sm px-xl py-md rounded bg-[#1E1E1D] text-white hover:bg-[#333331] transition-colors duration-state-change">
              <span class="material-symbols-outlined text-title-md" aria-hidden="true">save</span>
              <span class="font-label text-label-lg whitespace-nowrap">Simpan Perubahan</span>
            </button>
          <?php elseif ($tab === 'aset'): ?>
            <button id="open-new-asset-btn" type="button" class="inline-flex items-center justify-center gap-sm px-xl py-md rounded bg-[#1E1E1D] text-white hover:bg-[#333331] transition-colors duration-state-change">
              <span class="material-symbols-outlined text-title-md" aria-hidden="true">add</span>
              <span class="font-label text-label-lg whitespace-nowrap">Tambah Aset Lelang</span>
            </button>
          <?php elseif ($tab === 'karyawan'): ?>
            <button id="open-new-user-btn" type="button" class="inline-flex items-center justify-center gap-sm px-xl py-md rounded bg-[#1E1E1D] text-white hover:bg-[#333331] transition-colors duration-state-change">
              <span class="material-symbols-outlined text-title-md" aria-hidden="true">person_add</span>
              <span class="font-label text-label-lg whitespace-nowrap">Tambah Karyawan</span>
            </button>
          <?php endif; ?>

          <a href="<?= Helpers::e(Helpers::baseUrl('/admin/export?format=xlsx')) ?>" class="inline-flex items-center gap-xs px-md py-md rounded border border-[#1E1E1D] text-[#1E1E1D] bg-surface-elevated hover:bg-[#1E1E1D] hover:text-white font-label text-label-md transition-colors">
            <span class="material-symbols-outlined text-title-md" aria-hidden="true">download</span>
            <span>Export Excel (.xlsx)</span>
          </a>
          <a href="<?= Helpers::e(Helpers::baseUrl('/admin/export?format=csv')) ?>" class="inline-flex items-center gap-xs px-md py-md rounded border border-border-warm text-on-surface bg-surface-elevated hover:bg-surface-highlight font-label text-label-md transition-colors">
            <span>CSV</span>
          </a>
        </div>
      </header>

      <main class="p-md md:p-2xl pb-28 lg:pb-2xl flex flex-col gap-2xl">
        <?php if (!empty($success)): ?>
          <div role="status" class="px-lg py-md rounded bg-success-tint border border-success/30 text-on-success-tint font-body text-body-md flex items-center gap-sm">
            <span class="material-symbols-outlined text-title-lg shrink-0" aria-hidden="true">check_circle</span>
            <span><?= Helpers::e($success) ?></span>
          </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
          <div role="alert" class="px-lg py-md rounded bg-urgent-tint border border-urgent/30 text-on-urgent-tint font-body text-body-md flex items-center gap-sm">
            <span class="material-symbols-outlined text-title-lg shrink-0" aria-hidden="true">error</span>
            <span><?= Helpers::e($error) ?></span>
          </div>
        <?php endif; ?>

        <?php if ($tab === 'ringkasan'): ?>
          <!-- KPI Summary Cards -->
          <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-lg">
            <div class="bg-surface border border-border-warm rounded-lg p-xl flex flex-col gap-xs">
              <span class="font-label text-label-sm uppercase text-on-surface-variant">Total Aset Terpublikasi</span>
              <span class="font-display text-headline-lg text-on-surface tabular-nums"><?= (int) $metrics['total_assets'] ?></span>
            </div>
            <div class="bg-surface border border-border-warm rounded-lg p-xl flex flex-col gap-xs">
              <span class="font-label text-label-sm uppercase text-on-surface-variant">Lelang Sedang Berlangsung</span>
              <span class="font-display text-headline-lg text-terracotta tabular-nums"><?= (int) $metrics['active_auctions'] ?></span>
            </div>
            <div class="bg-surface border border-border-warm rounded-lg p-xl flex flex-col gap-xs">
              <span class="font-label text-label-sm uppercase text-on-surface-variant">Total Penawaran Masuk</span>
              <span class="font-display text-headline-lg text-on-surface tabular-nums"><?= (int) $metrics['total_bids'] ?></span>
            </div>
            <div class="bg-surface border border-border-warm rounded-lg p-xl flex flex-col gap-xs">
              <span class="font-label text-label-sm uppercase text-on-surface-variant">Partisipan Karyawan Unik</span>
              <span class="font-display text-headline-lg text-on-surface tabular-nums"><?= (int) $metrics['unique_bidders'] ?></span>
            </div>
          </div>

          <div class="bg-surface border border-border-warm rounded-lg overflow-hidden">
            <div class="px-xl py-lg border-b border-border-warm flex items-center justify-between">
              <h2 class="font-title text-title-md text-on-surface">Rekap Status &amp; Pemenang Sementara</h2>
              <a href="<?= Helpers::e(Helpers::baseUrl('/admin?tab=aset')) ?>" class="font-label text-label-md text-terracotta-hover hover:underline">Kelola Semua Aset →</a>
            </div>
            <div class="overflow-x-auto">
              <table class="w-full text-left border-collapse">
                <thead>
                  <tr class="bg-surface-highlight border-b border-border-warm">
                    <th class="px-lg py-md font-label text-label-md text-on-surface-variant">Aset</th>
                    <th class="px-md py-md font-label text-label-md text-on-surface-variant">Fase</th>
                    <th class="px-md py-md font-label text-label-md text-on-surface-variant">Penawaran Tertinggi</th>
                    <th class="px-md py-md font-label text-label-md text-on-surface-variant">Top Bidder</th>
                    <th class="px-lg py-md font-label text-label-md text-on-surface-variant text-right">Batas Tutup</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-border-warm">
                  <?php foreach ($assets as $a): ?>
                    <tr>
                      <td class="px-lg py-md">
                        <a href="<?= Helpers::e(Helpers::baseUrl('/lelang/' . $a['id'])) ?>" class="font-label text-label-md text-on-surface hover:text-terracotta-hover">
                          <?= Helpers::e($a['title']) ?>
                        </a>
                        <p class="font-label text-label-sm text-on-surface-variant tabular-nums"><?= Helpers::e($a['asset_code']) ?> • <?= Helpers::e($a['category']) ?></p>
                      </td>
                      <td class="px-md py-md font-label text-label-md text-on-surface">
                        <?= match ($a['phase']) { 'ongoing' => 'Berlangsung', 'upcoming' => 'Akan Datang', 'draft' => 'Draft', default => 'Selesai' } ?>
                      </td>
                      <td class="px-md py-md font-label text-label-md text-terracotta-hover tabular-nums">
                        <?= Helpers::e(Helpers::formatRupiah($a['current_bid'])) ?>
                      </td>
                      <td class="px-md py-md font-body text-body-md text-on-surface">
                        <?= $a['top_bidder_name'] ? Helpers::e($a['top_bidder_name'] . ' (' . $a['top_bidder_dept'] . ')') : 'Belum ada penawar' ?>
                      </td>
                      <td class="px-lg py-md font-body text-body-md text-on-surface-variant text-right tabular-nums">
                        <?= Helpers::e(Helpers::formatDateWib((string) $a['end_time'])) ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>

        <?php elseif ($tab === 'cms'): ?>
          <!-- Two-Column CMS Workspace (Matches code-cms.html) -->
          <div class="grid grid-cols-1 xl:grid-cols-12 gap-2xl items-start">
            <form id="cms-settings-form" method="POST" action="<?= Helpers::e(Helpers::baseUrl('/admin/cms')) ?>" enctype="multipart/form-data" class="xl:col-span-5 bg-surface border border-border-warm rounded-lg p-xl flex flex-col gap-xl">
              <input type="hidden" name="_csrf" value="<?= Helpers::e(Helpers::csrfToken()) ?>">

              <div class="flex items-center justify-between border-b border-border-warm pb-md">
                <div class="flex items-center gap-sm">
                  <span class="material-symbols-outlined text-title-lg text-terracotta" aria-hidden="true">web</span>
                  <h2 class="font-title text-title-md text-on-surface">Homepage Visual CMS</h2>
                </div>
                <span class="font-label text-label-sm text-terracotta-hover">No-Code Editor</span>
              </div>

              <!-- Hero Image Preview & Uploader -->
              <div class="flex flex-col gap-sm">
                <span class="font-label text-label-md text-on-surface">Hero Background Banner Homepage</span>
                <div class="relative aspect-video w-full rounded overflow-hidden border border-border-warm bg-dark-scrim">
                  <img id="cms-preview-img" src="<?= Helpers::e($heroPreview) ?>" onerror="this.onerror=null;this.src='<?= Helpers::e(Helpers::svgPlaceholder('Hero Banner')) ?>'" alt="Pratinjau Hero Banner" class="w-full h-full object-cover">
                  <div class="absolute inset-0 bg-gradient-to-t from-dark-scrim/80 via-dark-scrim/25 to-transparent flex items-end p-md">
                    <p id="cms-preview-headline" class="font-display text-title-md text-on-dark-scrim line-clamp-2">
                      <?= Helpers::e($settings['hero_title']) ?>
                    </p>
                  </div>
                </div>

                <label class="mt-xs border-2 border-dashed border-border-strong rounded p-lg bg-surface-elevated hover:border-terracotta transition-colors duration-state-change cursor-pointer flex flex-col items-center text-center gap-xs">
                  <span class="material-symbols-outlined text-headline-md text-terracotta" aria-hidden="true">cloud_upload</span>
                  <span class="font-label text-label-md text-on-surface">Klik untuk unggah gambar Hero baru</span>
                  <span class="font-label text-label-sm text-on-surface-variant">JPG, PNG, atau WebP (maks. 5MB)</span>
                  <input id="hero-file-input" type="file" name="hero_image" accept="image/jpeg,image/png,image/webp" class="sr-only">
                </label>
              </div>

              <label class="flex flex-col gap-xs">
                <span class="font-label text-label-md text-on-surface">Headline Utama Homepage</span>
                <input id="cms-headline-input" name="hero_title" type="text" value="<?= Helpers::e($settings['hero_title']) ?>" required class="w-full px-md py-sm rounded bg-surface-elevated border border-border-warm font-body text-body-md text-on-surface focus:border-terracotta focus:ring-1 focus:ring-terracotta">
              </label>

              <label class="flex flex-col gap-xs">
                <span class="font-label text-label-md text-on-surface">Sub-headline / Eyebrow Tag</span>
                <input name="hero_eyebrow" type="text" value="<?= Helpers::e($settings['hero_eyebrow']) ?>" required class="w-full px-md py-sm rounded bg-surface-elevated border border-border-warm font-body text-body-md text-on-surface focus:border-terracotta focus:ring-1 focus:ring-terracotta">
              </label>

              <label class="flex flex-col gap-xs">
                <span class="font-label text-label-md text-on-surface">Pengumuman &amp; Jadwal Periode</span>
                <textarea name="hero_announcement" rows="2" class="w-full px-md py-sm rounded bg-surface-elevated border border-border-warm font-body text-body-md text-on-surface focus:border-terracotta focus:ring-1 focus:ring-terracotta"><?= Helpers::e($settings['hero_announcement']) ?></textarea>
              </label>

              <!-- Toggle Switch: Section Top Lelang -->
              <div class="pt-md border-t border-border-warm flex items-center justify-between gap-md">
                <div class="flex flex-col gap-xs">
                  <span class="font-label text-label-lg text-on-surface">Section Top Lelang</span>
                  <span class="font-body text-body-md text-on-surface-variant">Tampilkan 4 aset terpopuler di beranda</span>
                </div>
                <input type="hidden" id="show-top-input" name="show_top_lelang" value="<?= $settings['show_top_lelang'] === '1' ? '1' : '0' ?>">
                <button id="toggle-top-lelang" type="button" role="switch" aria-checked="<?= $settings['show_top_lelang'] === '1' ? 'true' : 'false' ?>" aria-label="Aktifkan Section Top Lelang" class="relative inline-flex h-7 w-12 shrink-0 cursor-pointer rounded-full border-2 border-transparent <?= $settings['show_top_lelang'] === '1' ? 'bg-terracotta' : 'bg-border-strong' ?> transition-colors duration-state-change">
                  <span id="toggle-knob" class="pointer-events-none inline-block h-6 w-6 <?= $settings['show_top_lelang'] === '1' ? 'translate-x-5' : 'translate-x-0' ?> rounded-full bg-surface-elevated shadow transition-transform duration-state-change"></span>
                </button>
              </div>

              <!-- Global Default Bid Increment inside the same CMS Form -->
              <div class="pt-md border-t border-border-warm flex flex-col gap-xs">
                <label class="flex flex-col gap-xs">
                  <span class="font-label text-label-md text-on-surface">Default Kelipatan Bid (Rp)</span>
                  <input name="default_increment" type="number" min="1000" step="1000" value="<?= (int) $settings['default_increment'] ?>" required class="w-full px-md py-sm rounded bg-surface-elevated border border-border-warm font-title text-title-md text-on-surface tabular-nums focus:border-terracotta focus:ring-1 focus:ring-terracotta">
                </label>
                <p class="font-body text-body-md text-on-surface-variant">
                  Menjadi nilai default saat menambah aset lelang baru.
                </p>
              </div>
            </form>

            <!-- Right Column: Global Rules Summary & Active Asset Table -->
            <section class="xl:col-span-7 flex flex-col gap-xl">
              <div class="bg-surface border border-border-warm rounded-lg overflow-hidden">
                <div class="px-xl py-lg border-b border-border-warm flex flex-wrap items-center justify-between gap-md">
                  <div class="flex items-center gap-sm">
                    <span class="material-symbols-outlined text-title-lg text-terracotta" aria-hidden="true">table_view</span>
                    <h2 class="font-title text-title-md text-on-surface">Daftar Aset Lelang</h2>
                  </div>
                  <a href="<?= Helpers::e(Helpers::baseUrl('/admin?tab=aset')) ?>" class="font-label text-label-md text-terracotta-hover hover:underline">
                    Kelola Detail &amp; Foto →
                  </a>
                </div>

                <div class="overflow-x-auto">
                  <table class="w-full text-left border-collapse">
                    <thead>
                      <tr class="bg-surface-highlight border-b border-border-warm">
                        <th class="px-lg py-md font-label text-label-md text-on-surface-variant">Nama Aset</th>
                        <th class="px-md py-md font-label text-label-md text-on-surface-variant">Open Bid</th>
                        <th class="px-md py-md font-label text-label-md text-on-surface-variant">Kelipatan</th>
                        <th class="px-md py-md font-label text-label-md text-on-surface-variant">Top Bidder</th>
                        <th class="px-lg py-md font-label text-label-md text-on-surface-variant text-right">Aksi</th>
                      </tr>
                    </thead>
                    <tbody class="divide-y divide-border-warm">
                      <?php foreach ($assets as $a): ?>
                        <tr>
                          <td class="px-lg py-md">
                            <p class="font-label text-label-md text-on-surface"><?= Helpers::e($a['title']) ?></p>
                            <span class="font-label text-label-sm text-on-surface-variant tabular-nums"><?= Helpers::e($a['asset_code']) ?></span>
                          </td>
                          <td class="px-md py-md font-body text-body-md text-on-surface tabular-nums whitespace-nowrap"><?= Helpers::e(Helpers::formatRupiah($a['open_bid'])) ?></td>
                          <td class="px-md py-md font-body text-body-md text-on-surface tabular-nums whitespace-nowrap"><?= Helpers::e(Helpers::formatRupiah($a['bid_increment'])) ?></td>
                          <td class="px-md py-md">
                            <span class="font-label text-label-md text-terracotta-hover"><?= Helpers::e($a['top_bidder_name'] ?: 'Belum ada') ?></span>
                            <p class="font-label text-label-sm text-on-surface-variant tabular-nums"><?= Helpers::e(Helpers::formatRupiah($a['current_bid'])) ?></p>
                          </td>
                          <td class="px-lg py-md text-right">
                            <a href="<?= Helpers::e(Helpers::baseUrl('/admin?tab=aset&edit=' . $a['id'])) ?>" class="px-md py-xs rounded border border-border-warm bg-surface-elevated hover:border-terracotta font-label text-label-sm text-on-surface">
                              Edit
                            </a>
                          </td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </section>
          </div>

        <?php elseif ($tab === 'aset'): ?>
          <!-- Asset Management Table -->
          <div class="bg-surface border border-border-warm rounded-lg overflow-hidden">
            <div class="overflow-x-auto">
              <table class="w-full text-left border-collapse">
                <thead>
                  <tr class="bg-surface-highlight border-b border-border-warm">
                    <th class="px-lg py-md font-label text-label-md text-on-surface-variant">Aset &amp; Kategori</th>
                    <th class="px-md py-md font-label text-label-md text-on-surface-variant">Open Bid / Tertinggi</th>
                    <th class="px-md py-md font-label text-label-md text-on-surface-variant">Kelipatan</th>
                    <th class="px-md py-md font-label text-label-md text-on-surface-variant">Jadwal Buka – Tutup</th>
                    <th class="px-md py-md font-label text-label-md text-on-surface-variant">Status</th>
                    <th class="px-lg py-md font-label text-label-md text-on-surface-variant text-right">Aksi</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-border-warm">
                  <?php foreach ($assets as $a): ?>
                    <?php
                      $editPayload = [
                          'id' => $a['id'],
                          'asset_code' => $a['asset_code'],
                          'title' => $a['title'],
                          'category' => $a['category'],
                          'description' => $a['description'],
                          'images' => $a['images_list'],
                          'open_bid' => (int) round((float) $a['open_bid']),
                          'bid_increment' => (int) round((float) $a['bid_increment']),
                          'start_time' => date('Y-m-d\TH:i', strtotime((string) $a['start_time'])),
                          'end_time' => date('Y-m-d\TH:i', strtotime((string) $a['end_time'])),
                          'status' => $a['status'],
                      ];
                    ?>
                    <tr>
                      <td class="px-lg py-md">
                        <div class="flex items-center gap-md">
                          <img src="<?= Helpers::e(Helpers::resolveImageUrl($a['images_list'][0] ?? '')) ?>" onerror="this.onerror=null;this.src='<?= Helpers::e(Helpers::svgPlaceholder($a['title'])) ?>'" alt="" class="w-12 h-12 rounded object-cover border border-border-warm shrink-0 bg-surface-highlight">
                          <div>
                            <p class="font-label text-label-md text-on-surface"><?= Helpers::e($a['title']) ?></p>
                            <p class="font-label text-label-sm text-on-surface-variant tabular-nums"><?= Helpers::e($a['asset_code']) ?> • <?= Helpers::e($a['category']) ?> (<?= count($a['images_list']) ?> foto)</p>
                          </div>
                        </div>
                      </td>
                      <td class="px-md py-md tabular-nums">
                        <p class="font-body text-body-md text-on-surface-variant">Open: <?= Helpers::e(Helpers::formatRupiah($a['open_bid'])) ?></p>
                        <p class="font-label text-label-md text-terracotta-hover">Top: <?= Helpers::e(Helpers::formatRupiah($a['current_bid'])) ?></p>
                      </td>
                      <td class="px-md py-md font-body text-body-md text-on-surface tabular-nums whitespace-nowrap">
                        <?= Helpers::e(Helpers::formatRupiah($a['bid_increment'])) ?>
                      </td>
                      <td class="px-md py-md font-body text-body-md text-on-surface-variant tabular-nums">
                        <div>Buka: <?= Helpers::e(date('d/m/Y H:i', strtotime((string) $a['start_time']))) ?></div>
                        <div>Tutup: <?= Helpers::e(date('d/m/Y H:i', strtotime((string) $a['end_time']))) ?></div>
                      </td>
                      <td class="px-md py-md font-label text-label-md">
                        <?= match ($a['phase']) { 'ongoing' => 'Berlangsung', 'upcoming' => 'Akan Datang', 'draft' => 'Draft', default => 'Selesai' } ?>
                      </td>
                      <td class="px-lg py-md text-right whitespace-nowrap">
                        <div class="inline-flex items-center gap-xs">
                          <button type="button" data-edit-asset='<?= Helpers::e(json_encode($editPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>' class="edit-asset-btn px-md py-xs rounded border border-border-warm bg-surface-elevated hover:border-terracotta font-label text-label-sm text-on-surface">
                            Edit
                          </button>
                          <?php if ($a['phase'] === 'ongoing'): ?>
                            <form method="POST" action="<?= Helpers::e(Helpers::baseUrl('/admin/assets/close')) ?>" onsubmit="return confirm('Tutup lelang aset ini sekarang?');" class="inline">
                              <input type="hidden" name="_csrf" value="<?= Helpers::e(Helpers::csrfToken()) ?>">
                              <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                              <input type="hidden" name="return_tab" value="aset">
                              <button type="submit" class="px-md py-xs rounded border border-border-warm bg-surface-elevated hover:border-terracotta font-label text-label-sm text-terracotta-hover">
                                Tutup
                              </button>
                            </form>
                          <?php endif; ?>
                          <form method="POST" action="<?= Helpers::e(Helpers::baseUrl('/admin/assets/delete')) ?>" onsubmit="return confirm('Hapus aset ini beserta seluruh riwayat penawarannya?');" class="inline">
                            <input type="hidden" name="_csrf" value="<?= Helpers::e(Helpers::csrfToken()) ?>">
                            <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                            <button type="submit" class="px-md py-xs rounded border border-urgent/40 bg-urgent-tint font-label text-label-sm text-on-urgent-tint">
                              Hapus
                            </button>
                          </form>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>

        <?php elseif ($tab === 'monitoring'): ?>
          <!-- Live Bid Monitoring & Void Control -->
          <div class="bg-surface border border-border-warm rounded-lg p-lg flex flex-wrap items-center justify-between gap-md">
            <form method="GET" action="<?= Helpers::e(Helpers::baseUrl('/admin')) ?>" class="flex items-center gap-md flex-wrap">
              <input type="hidden" name="tab" value="monitoring">
              <label for="filter-asset-select" class="font-label text-label-md text-on-surface">Filter Aset:</label>
              <select id="filter-asset-select" name="asset_id" onchange="this.form.submit()" class="px-md py-sm rounded bg-surface-elevated border border-border-warm font-body text-body-md text-on-surface">
                <option value="">Semua Aset</option>
                <?php foreach ($assets as $a): ?>
                  <option value="<?= (int) $a['id'] ?>" <?= ($filterAssetId === (int) $a['id']) ? 'selected' : '' ?>>
                    <?= Helpers::e($a['asset_code'] . ' — ' . $a['title']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </form>
            <p class="font-body text-body-md text-on-surface-variant">
              Pembatalan (Void) penawaran otomatis mengembalikan status Top Bidder ke penawar tertinggi sebelumnya.
            </p>
          </div>

          <div class="bg-surface border border-border-warm rounded-lg overflow-hidden">
            <div class="overflow-x-auto">
              <table class="w-full text-left border-collapse">
                <thead>
                  <tr class="bg-surface-highlight border-b border-border-warm">
                    <th class="px-lg py-md font-label text-label-md text-on-surface-variant">Waktu Bid</th>
                    <th class="px-md py-md font-label text-label-md text-on-surface-variant">Aset</th>
                    <th class="px-md py-md font-label text-label-md text-on-surface-variant">Karyawan (NIP)</th>
                    <th class="px-md py-md font-label text-label-md text-on-surface-variant text-right">Nominal Bid</th>
                    <th class="px-md py-md font-label text-label-md text-on-surface-variant">Status</th>
                    <th class="px-lg py-md font-label text-label-md text-on-surface-variant text-right">Aksi</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-border-warm">
                  <?php if (empty($recentBids)): ?>
                    <tr>
                      <td colspan="6" class="px-lg py-2xl text-center font-body text-body-md text-on-surface-variant">
                        Belum ada transaksi penawaran tercatat.
                      </td>
                    </tr>
                  <?php else: ?>
                    <?php foreach ($recentBids as $bid): ?>
                      <tr class="<?= ((int) $bid['is_highest'] === 1) ? 'bg-terracotta-tint/30' : '' ?>">
                        <td class="px-lg py-md font-body text-body-md text-on-surface-variant tabular-nums whitespace-nowrap">
                          <?= Helpers::e(Helpers::formatDateWib((string) $bid['bid_time'])) ?>
                        </td>
                        <td class="px-md py-md">
                          <p class="font-label text-label-md text-on-surface"><?= Helpers::e($bid['asset_title']) ?></p>
                          <span class="font-label text-label-sm text-on-surface-variant tabular-nums"><?= Helpers::e($bid['asset_code']) ?></span>
                        </td>
                        <td class="px-md py-md">
                          <p class="font-label text-label-md text-on-surface"><?= Helpers::e($bid['full_name']) ?></p>
                          <span class="font-body text-body-md text-on-surface-variant tabular-nums"><?= Helpers::e($bid['nip']) ?> • <?= Helpers::e($bid['department']) ?></span>
                        </td>
                        <td class="px-md py-md font-label text-label-md text-on-surface text-right tabular-nums whitespace-nowrap">
                          <?= Helpers::e(Helpers::formatRupiah($bid['bid_amount'])) ?>
                        </td>
                        <td class="px-md py-md font-label text-label-sm <?= ((int) $bid['is_highest'] === 1) ? 'text-terracotta-hover' : 'text-on-surface-variant' ?>">
                          <?= ((int) $bid['is_highest'] === 1) ? 'Top Bidder Aktif' : 'Terkalahkan' ?>
                        </td>
                        <td class="px-lg py-md text-right">
                          <form method="POST" action="<?= Helpers::e(Helpers::baseUrl('/admin/bids/void')) ?>" onsubmit="return confirm('Batalkan (Void) penawaran ini? Sistem akan otomatis mengembalikan status top bidder ke penawar sebelumnya.');" class="inline">
                            <input type="hidden" name="_csrf" value="<?= Helpers::e(Helpers::csrfToken()) ?>">
                            <input type="hidden" name="bid_id" value="<?= (int) $bid['id'] ?>">
                            <button type="submit" class="px-md py-xs rounded border border-urgent/40 bg-urgent-tint font-label text-label-sm text-on-urgent-tint hover:bg-urgent hover:text-on-urgent transition-colors">
                              Void Bid
                            </button>
                          </form>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>

        <?php elseif ($tab === 'karyawan'): ?>
          <!-- Employee Management & CSV Import -->
          <div class="grid grid-cols-1 lg:grid-cols-12 gap-xl items-start">
            <form method="POST" action="<?= Helpers::e(Helpers::baseUrl('/admin/users/import')) ?>" enctype="multipart/form-data" class="lg:col-span-5 bg-surface border border-border-warm rounded-lg p-xl flex flex-col gap-md">
              <input type="hidden" name="_csrf" value="<?= Helpers::e(Helpers::csrfToken()) ?>">
              <h2 class="font-title text-title-md text-on-surface">Import CSV Karyawan</h2>
              <p class="font-body text-body-md text-on-surface-variant">
                Format kolom CSV: <code class="font-label text-on-surface">nip, full_name, department, email, phone</code>. Karyawan login hanya menggunakan NIP tanpa registrasi manual.
              </p>
              <input type="file" name="csv_file" accept=".csv,text/csv" required class="font-body text-body-md text-on-surface file:mr-md file:py-sm file:px-md file:rounded file:border file:border-border-warm file:bg-surface-highlight file:font-label file:text-label-md">
              <button type="submit" class="inline-flex items-center justify-center gap-xs px-lg py-sm rounded bg-[#1E1E1D] text-white hover:bg-[#333331] font-label text-label-md transition-colors">
                <span class="material-symbols-outlined text-title-md" aria-hidden="true">upload_file</span>
                <span>Proses Import CSV</span>
              </button>
            </form>

            <form method="GET" action="<?= Helpers::e(Helpers::baseUrl('/admin')) ?>" class="lg:col-span-7 bg-surface border border-border-warm rounded-lg p-xl flex flex-col gap-md">
              <input type="hidden" name="tab" value="karyawan">
              <h2 class="font-title text-title-md text-on-surface">Cari Karyawan</h2>
              <div class="flex gap-md">
                <input type="search" name="user_q" value="<?= Helpers::e($userSearch) ?>" placeholder="Cari NIP, nama, divisi, atau email..." class="flex-1 px-md py-sm rounded bg-surface-elevated border border-border-warm font-body text-body-md text-on-surface focus:border-[#1E1E1D] focus:ring-1 focus:ring-[#1E1E1D]">
                <button type="submit" class="px-lg py-sm rounded bg-[#1E1E1D] text-white hover:bg-[#333331] font-label text-label-md transition-colors">Cari</button>
              </div>
              <p class="font-body text-body-md text-on-surface-variant">Total data ditampilkan: <?= count($users) ?> pengguna.</p>
            </form>
          </div>

          <div class="bg-surface border border-border-warm rounded-lg overflow-hidden">
            <div class="overflow-x-auto">
              <table class="w-full text-left border-collapse">
                <thead>
                  <tr class="bg-surface-highlight border-b border-border-warm">
                    <th class="px-lg py-md font-label text-label-md text-on-surface-variant">NIP</th>
                    <th class="px-md py-md font-label text-label-md text-on-surface-variant">Nama Lengkap</th>
                    <th class="px-md py-md font-label text-label-md text-on-surface-variant">Divisi</th>
                    <th class="px-md py-md font-label text-label-md text-on-surface-variant">Kontak</th>
                    <th class="px-md py-md font-label text-label-md text-on-surface-variant">Role</th>
                    <th class="px-lg py-md font-label text-label-md text-on-surface-variant text-right">Aksi</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-border-warm">
                  <?php foreach ($users as $u): ?>
                    <tr>
                      <td class="px-lg py-md font-label text-label-md text-on-surface tabular-nums"><?= Helpers::e($u['nip']) ?></td>
                      <td class="px-md py-md font-label text-label-md text-on-surface"><?= Helpers::e($u['full_name']) ?></td>
                      <td class="px-md py-md font-body text-body-md text-on-surface-variant"><?= Helpers::e($u['department']) ?></td>
                      <td class="px-md py-md font-body text-body-md text-on-surface-variant">
                        <div><?= Helpers::e($u['email'] ?: '-') ?></div>
                        <div class="tabular-nums"><?= Helpers::e($u['phone'] ?: '-') ?></div>
                      </td>
                      <td class="px-md py-md font-label text-label-sm <?= $u['role'] === 'admin' ? 'text-terracotta-hover' : 'text-on-surface-variant' ?>">
                        <?= strtoupper(Helpers::e($u['role'])) ?>
                      </td>
                      <td class="px-lg py-md text-right whitespace-nowrap">
                        <div class="inline-flex items-center gap-xs">
                          <button type="button" data-edit-user='<?= Helpers::e(json_encode($u, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>' class="edit-user-btn px-md py-xs rounded border border-border-warm bg-surface-elevated hover:border-terracotta font-label text-label-sm text-on-surface">
                            Edit
                          </button>
                          <?php if ((int) $u['id'] !== (int) $admin['id']): ?>
                            <form method="POST" action="<?= Helpers::e(Helpers::baseUrl('/admin/users/delete')) ?>" onsubmit="return confirm('Hapus data karyawan ini?');" class="inline">
                              <input type="hidden" name="_csrf" value="<?= Helpers::e(Helpers::csrfToken()) ?>">
                              <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                              <button type="submit" class="px-md py-xs rounded border border-urgent/40 bg-urgent-tint font-label text-label-sm text-on-urgent-tint">
                                Hapus
                              </button>
                            </form>
                          <?php endif; ?>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        <?php endif; ?>
      </main>
    </div>
  </div>

  <!-- Mobile Floating iPhone-Style Bottom Sidebar Dock -->
  <?php
    $mobileDockLabels = [
      'cms' => 'CMS',
      'aset' => 'Aset',
      'bid' => 'Bid',
      'karyawan' => 'Pegawai',
    ];
  ?>
  <nav aria-label="Navigasi Admin Mobile" class="lg:hidden fixed bottom-4 inset-x-4 z-40 mx-auto max-w-md rounded-[28px] bg-[#3B2314]/95 backdrop-blur-md border border-white/15 shadow-2xl px-2 py-1.5 flex items-center justify-around gap-1">
    <?php foreach ($navItems as $item): ?>
      <?php
        $active = ($tab === $item['id']);
        $shortLabel = $mobileDockLabels[$item['id']] ?? $item['label'];
      ?>
      <a
        href="<?= Helpers::e(Helpers::baseUrl('/admin?tab=' . $item['id'])) ?>"
        <?= $active ? 'aria-current="page"' : '' ?>
        class="flex-1 rounded-[22px] py-2 px-1 flex flex-col items-center justify-center gap-0.5 transition-all duration-state-change <?= $active ? 'bg-[#A8673A] text-white shadow-sm' : 'text-[#E4D7C8] hover:text-white hover:bg-white/10' ?>"
      >
        <span class="material-symbols-outlined text-[20px]" aria-hidden="true"><?= Helpers::e($item['icon']) ?></span>
        <span class="font-label text-[10px] leading-none tracking-wide"><?= Helpers::e($shortLabel) ?></span>
      </a>
    <?php endforeach; ?>
  </nav>

  <!-- Asset Add/Edit Modal -->
  <div id="asset-modal" class="hidden fixed inset-0 z-50 bg-dark-scrim/60 items-center justify-center p-lg overflow-y-auto" role="dialog" aria-modal="true">
    <div class="bg-surface border border-border-warm rounded-lg max-w-2xl w-full p-2xl flex flex-col gap-lg shadow-xl my-auto">
      <div class="flex items-center justify-between border-b border-border-warm pb-md">
        <h3 id="asset-modal-title" class="font-title text-title-lg text-on-surface">Tambah Aset Lelang</h3>
        <button type="button" id="close-asset-modal" class="text-on-surface-variant hover:text-on-surface">
          <span class="material-symbols-outlined text-title-lg" aria-hidden="true">close</span>
        </button>
      </div>

      <form id="asset-form" method="POST" action="<?= Helpers::e(Helpers::baseUrl('/admin/assets/save')) ?>" enctype="multipart/form-data" class="flex flex-col gap-md">
        <input type="hidden" name="_csrf" value="<?= Helpers::e(Helpers::csrfToken()) ?>">
        <input type="hidden" name="id" id="asset-id" value="0">

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-md">
          <label class="flex flex-col gap-xs">
            <span class="font-label text-label-md text-on-surface">Kode Aset</span>
            <input name="asset_code" id="asset-code" type="text" required placeholder="AST-2026-120" class="px-md py-sm rounded bg-surface-elevated border border-border-warm font-body text-body-md tabular-nums">
          </label>
          <label class="flex flex-col gap-xs">
            <span class="font-label text-label-md text-on-surface">Kategori</span>
            <select name="category" id="asset-category" class="px-md py-sm rounded bg-surface-elevated border border-border-warm font-body text-body-md">
              <option value="Elektronik">Elektronik</option>
              <option value="Furnitur">Furnitur</option>
              <option value="Perangkat Kerja">Perangkat Kerja</option>
              <option value="Aksesoris">Aksesoris</option>
              <option value="Kendaraan">Kendaraan</option>
              <option value="Lainnya">Lainnya</option>
            </select>
          </label>
        </div>

        <label class="flex flex-col gap-xs">
          <span class="font-label text-label-md text-on-surface">Nama Barang Lelang</span>
          <input name="title" id="asset-title" type="text" required class="px-md py-sm rounded bg-surface-elevated border border-border-warm font-body text-body-md">
        </label>

        <label class="flex flex-col gap-xs">
          <span class="font-label text-label-md text-on-surface">Deskripsi &amp; Kondisi Barang</span>
          <textarea name="description" id="asset-description" rows="3" required class="px-md py-sm rounded bg-surface-elevated border border-border-warm font-body text-body-md"></textarea>
        </label>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-md">
          <label class="flex flex-col gap-xs">
            <span class="font-label text-label-md text-on-surface">Open Bid (Rp)</span>
            <input name="open_bid" id="asset-open-bid" type="number" min="1000" step="1000" required class="px-md py-sm rounded bg-surface-elevated border border-border-warm font-body text-body-md tabular-nums">
          </label>
          <label class="flex flex-col gap-xs">
            <span class="font-label text-label-md text-on-surface">Kelipatan Bid (Rp)</span>
            <input name="bid_increment" id="asset-increment" type="number" min="1000" step="1000" value="<?= (int) $settings['default_increment'] ?>" required class="px-md py-sm rounded bg-surface-elevated border border-border-warm font-body text-body-md tabular-nums">
          </label>
          <label class="flex flex-col gap-xs">
            <span class="font-label text-label-md text-on-surface">Status Publikasi</span>
            <select name="status" id="asset-status" class="px-md py-sm rounded bg-surface-elevated border border-border-warm font-body text-body-md">
              <option value="active">Active (Tampil)</option>
              <option value="draft">Draft</option>
              <option value="closed">Closed (Ditutup)</option>
            </select>
          </label>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-md">
          <label class="flex flex-col gap-xs">
            <span class="font-label text-label-md text-on-surface">Waktu Buka</span>
            <input name="start_time" id="asset-start" type="datetime-local" required class="px-md py-sm rounded bg-surface-elevated border border-border-warm font-body text-body-md tabular-nums">
          </label>
          <label class="flex flex-col gap-xs">
            <span class="font-label text-label-md text-on-surface">Waktu Tutup</span>
            <input name="end_time" id="asset-end" type="datetime-local" required class="px-md py-sm rounded bg-surface-elevated border border-border-warm font-body text-body-md tabular-nums">
          </label>
        </div>

        <div id="existing-images-container" class="flex flex-wrap gap-sm"></div>

        <label class="flex flex-col gap-xs">
          <span class="font-label text-label-md text-on-surface">Upload Foto Barang (Maks. 5 Foto Total)</span>
          <input name="photos[]" type="file" multiple accept="image/jpeg,image/png,image/webp" class="font-body text-body-md text-on-surface file:mr-md file:py-sm file:px-md file:rounded file:border file:border-border-warm file:bg-surface-highlight file:font-label file:text-label-md">
        </label>

        <div class="flex justify-end gap-md pt-md border-t border-border-warm">
          <button type="button" id="cancel-asset-modal" class="px-lg py-sm rounded border border-border-warm bg-surface-elevated font-label text-label-md">Batal</button>
          <button type="submit" class="px-xl py-sm rounded bg-[#1E1E1D] text-white hover:bg-[#333331] font-label text-label-md transition-colors">Simpan Aset</button>
        </div>
      </form>
    </div>
  </div>

  <!-- User Add/Edit Modal -->
  <div id="user-modal" class="hidden fixed inset-0 z-50 bg-dark-scrim/60 items-center justify-center p-lg overflow-y-auto" role="dialog" aria-modal="true">
    <div class="bg-surface border border-border-warm rounded-lg max-w-lg w-full p-2xl flex flex-col gap-lg shadow-xl my-auto">
      <div class="flex items-center justify-between border-b border-border-warm pb-md">
        <h3 id="user-modal-title" class="font-title text-title-lg text-on-surface">Tambah Karyawan</h3>
        <button type="button" id="close-user-modal" class="text-on-surface-variant hover:text-on-surface">
          <span class="material-symbols-outlined text-title-lg" aria-hidden="true">close</span>
        </button>
      </div>

      <form method="POST" action="<?= Helpers::e(Helpers::baseUrl('/admin/users/save')) ?>" class="flex flex-col gap-md">
        <input type="hidden" name="_csrf" value="<?= Helpers::e(Helpers::csrfToken()) ?>">
        <input type="hidden" name="id" id="user-id" value="0">

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-md">
          <label class="flex flex-col gap-xs">
            <span class="font-label text-label-md text-on-surface">NIP</span>
            <input name="nip" id="user-nip" type="text" required class="px-md py-sm rounded bg-surface-elevated border border-border-warm font-body text-body-md tabular-nums">
          </label>
          <label class="flex flex-col gap-xs">
            <span class="font-label text-label-md text-on-surface">Role</span>
            <select name="role" id="user-role" class="px-md py-sm rounded bg-surface-elevated border border-border-warm font-body text-body-md">
              <option value="user">User (Karyawan)</option>
              <option value="admin">Admin</option>
            </select>
          </label>
        </div>

        <label class="flex flex-col gap-xs">
          <span class="font-label text-label-md text-on-surface">Nama Lengkap</span>
          <input name="full_name" id="user-name" type="text" required class="px-md py-sm rounded bg-surface-elevated border border-border-warm font-body text-body-md">
        </label>

        <label class="flex flex-col gap-xs">
          <span class="font-label text-label-md text-on-surface">Divisi / Departemen</span>
          <input name="department" id="user-dept" type="text" required class="px-md py-sm rounded bg-surface-elevated border border-border-warm font-body text-body-md">
        </label>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-md">
          <label class="flex flex-col gap-xs">
            <span class="font-label text-label-md text-on-surface">Email Internal</span>
            <input name="email" id="user-email" type="email" class="px-md py-sm rounded bg-surface-elevated border border-border-warm font-body text-body-md">
          </label>
          <label class="flex flex-col gap-xs">
            <span class="font-label text-label-md text-on-surface">No. WhatsApp</span>
            <input name="phone" id="user-phone" type="text" class="px-md py-sm rounded bg-surface-elevated border border-border-warm font-body text-body-md tabular-nums">
          </label>
        </div>

        <label id="user-password-wrap" class="hidden flex-col gap-xs">
          <span class="font-label text-label-md text-on-surface">Password Admin (Kosongkan jika tidak diubah)</span>
          <input name="password" id="user-password" type="password" class="px-md py-sm rounded bg-surface-elevated border border-border-warm font-body text-body-md">
        </label>

        <div class="flex justify-end gap-md pt-md border-t border-border-warm">
          <button type="button" id="cancel-user-modal" class="px-lg py-sm rounded border border-border-warm bg-surface-elevated font-label text-label-md">Batal</button>
          <button type="submit" class="px-xl py-sm rounded bg-[#1E1E1D] text-white hover:bg-[#333331] font-label text-label-md transition-colors">Simpan Data</button>
        </div>
      </form>
    </div>
  </div>

  <script>
    // CMS live preview
    const headlineInput = document.getElementById("cms-headline-input");
    const previewHeadline = document.getElementById("cms-preview-headline");
    headlineInput?.addEventListener("input", () => {
      previewHeadline.textContent = headlineInput.value || "Headline Utama Homepage";
    });

    const heroFileInput = document.getElementById("hero-file-input");
    const heroPreviewImg = document.getElementById("cms-preview-img");
    heroFileInput?.addEventListener("change", () => {
      const file = heroFileInput.files?.[0];
      if (file) {
        heroPreviewImg.src = URL.createObjectURL(file);
      }
    });

    // Top Lelang Toggle Switch
    const toggleBtn = document.getElementById("toggle-top-lelang");
    const toggleKnob = document.getElementById("toggle-knob");
    const showTopInput = document.getElementById("show-top-input");
    toggleBtn?.addEventListener("click", () => {
      const active = toggleBtn.getAttribute("aria-checked") === "true";
      const next = !active;
      toggleBtn.setAttribute("aria-checked", String(next));
      showTopInput.value = next ? "1" : "0";
      if (next) {
        toggleBtn.classList.remove("bg-border-strong");
        toggleBtn.classList.add("bg-terracotta");
        toggleKnob.classList.remove("translate-x-0");
        toggleKnob.classList.add("translate-x-5");
      } else {
        toggleBtn.classList.remove("bg-terracotta");
        toggleBtn.classList.add("bg-border-strong");
        toggleKnob.classList.remove("translate-x-5");
        toggleKnob.classList.add("translate-x-0");
      }
    });

    // Asset Modal Logic
    const assetModal = document.getElementById("asset-modal");
    const existingImgsWrap = document.getElementById("existing-images-container");

    function openAssetModal(data = null) {
      document.getElementById("asset-modal-title").textContent = data ? "Edit Aset Lelang" : "Tambah Aset Lelang";
      document.getElementById("asset-id").value = data ? data.id : 0;
      document.getElementById("asset-code").value = data ? data.asset_code : "";
      document.getElementById("asset-title").value = data ? data.title : "";
      document.getElementById("asset-category").value = data ? data.category : "Elektronik";
      document.getElementById("asset-description").value = data ? data.description : "";
      document.getElementById("asset-open-bid").value = data ? data.open_bid : "";
      document.getElementById("asset-increment").value = data ? data.bid_increment : <?= (int) $settings['default_increment'] ?>;
      document.getElementById("asset-status").value = data ? data.status : "active";
      document.getElementById("asset-start").value = data ? data.start_time : "";
      document.getElementById("asset-end").value = data ? data.end_time : "";

      existingImgsWrap.innerHTML = "";
      if (data && Array.isArray(data.images)) {
        data.images.forEach((imgPath, idx) => {
          const item = document.createElement("div");
          item.className = "relative flex items-center gap-xs bg-surface-highlight border border-border-warm rounded px-sm py-xs";
          item.innerHTML = `
            <input type="hidden" name="existing_images[]" value="${imgPath.replace(/"/g, '&quot;')}">
            <span class="font-label text-label-sm text-on-surface">Foto ${idx + 1}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-urgent font-label text-label-sm">×</button>
          `;
          existingImgsWrap.appendChild(item);
        });
      }

      assetModal.classList.remove("hidden");
      assetModal.classList.add("flex");
    }

    function closeAssetModal() {
      assetModal.classList.add("hidden");
      assetModal.classList.remove("flex");
    }

    document.getElementById("open-new-asset-btn")?.addEventListener("click", () => openAssetModal(null));
    document.getElementById("close-asset-modal")?.addEventListener("click", closeAssetModal);
    document.getElementById("cancel-asset-modal")?.addEventListener("click", closeAssetModal);

    document.querySelectorAll(".edit-asset-btn").forEach(btn => {
      btn.addEventListener("click", () => {
        openAssetModal(JSON.parse(btn.dataset.editAsset));
      });
    });

    // Auto-open edit modal if ?edit=ID is passed
    const urlParams = new URLSearchParams(window.location.search);
    const editId = urlParams.get("edit");
    if (editId) {
      const targetBtn = Array.from(document.querySelectorAll(".edit-asset-btn")).find(b => JSON.parse(b.dataset.editAsset).id == editId);
      if (targetBtn) openAssetModal(JSON.parse(targetBtn.dataset.editAsset));
    }

    // User Modal Logic
    const userModal = document.getElementById("user-modal");
    const userRoleSelect = document.getElementById("user-role");
    const userPwWrap = document.getElementById("user-password-wrap");

    function syncUserRolePw() {
      if (userRoleSelect.value === "admin") {
        userPwWrap.classList.remove("hidden");
        userPwWrap.classList.add("flex");
      } else {
        userPwWrap.classList.add("hidden");
        userPwWrap.classList.remove("flex");
      }
    }

    userRoleSelect?.addEventListener("change", syncUserRolePw);

    function openUserModal(data = null) {
      document.getElementById("user-modal-title").textContent = data ? "Edit Karyawan" : "Tambah Karyawan";
      document.getElementById("user-id").value = data ? data.id : 0;
      document.getElementById("user-nip").value = data ? data.nip : "";
      document.getElementById("user-name").value = data ? data.full_name : "";
      document.getElementById("user-dept").value = data ? data.department : "";
      document.getElementById("user-email").value = data ? (data.email || "") : "";
      document.getElementById("user-phone").value = data ? (data.phone || "") : "";
      document.getElementById("user-role").value = data ? data.role : "user";
      document.getElementById("user-password").value = "";
      syncUserRolePw();
      userModal.classList.remove("hidden");
      userModal.classList.add("flex");
    }

    function closeUserModal() {
      userModal.classList.add("hidden");
      userModal.classList.remove("flex");
    }

    document.getElementById("open-new-user-btn")?.addEventListener("click", () => openUserModal(null));
    document.getElementById("close-user-modal")?.addEventListener("click", closeUserModal);
    document.getElementById("cancel-user-modal")?.addEventListener("click", closeUserModal);

    document.querySelectorAll(".edit-user-btn").forEach(btn => {
      btn.addEventListener("click", () => {
        openUserModal(JSON.parse(btn.dataset.editUser));
      });
    });
  </script>

</body>
</html>
