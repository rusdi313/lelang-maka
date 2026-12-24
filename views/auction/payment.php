<?php
use App\Core\Helpers;

$pageTitle = 'lelang.maka.id — Upload Bukti Pembayaran Lelang';
$bodyClass = 'min-h-screen bg-surface text-on-surface font-body antialiased flex flex-col';
require __DIR__ . '/../partials/head.php';

$activeNav = '';
$isHomePage = false;
require __DIR__ . '/../partials/user_navbar.php';
require __DIR__ . '/../partials/bid_cart_drawer.php';

$images = array_map([Helpers::class, 'resolveImageUrl'], $asset['images_list'] ?? []);
$mainImg = $images[0] ?? Helpers::svgPlaceholder($asset['title']);
$companyName = $asset['company_name'] ?: 'PT Makna Angan Karya Andanu';
$bankName = $asset['bank_name'] ?: 'BCA';
$accountNumber = $asset['account_number'] ?: '-';
$accountHolder = $asset['account_holder'] ?: $companyName;
$invoiceNo = 'INV-' . date('Ymd', strtotime((string) ($asset['closed_notified_at'] ?: $asset['end_time']))) . '-' . str_pad((string) $asset['id'], 3, '0', STR_PAD_LEFT);
$paymentDeadlineStr = !empty($asset['payment_deadline_at'])
    ? (string) $asset['payment_deadline_at']
    : Helpers::addWorkingDays((string) ($asset['closed_notified_at'] ?: $asset['end_time'] ?: date('Y-m-d H:i:s')), 3);
$paymentDeadlineFmt = Helpers::formatDateWib($paymentDeadlineStr);
?>

  <main class="w-full max-w-[1040px] mx-auto px-lg md:px-2xl py-2xl flex flex-col gap-xl flex-1">
    <nav aria-label="Breadcrumb" class="flex items-center gap-xs font-label text-label-md text-gray-caption">
      <a href="<?= Helpers::e(Helpers::baseUrl('/')) ?>" class="text-cold-blue hover:underline">Beranda</a>
      <span class="material-symbols-outlined text-label-lg" aria-hidden="true">chevron_right</span>
      <a href="<?= Helpers::e(Helpers::baseUrl('/lelang/' . $asset['id'])) ?>" class="text-cold-blue hover:underline"><?= Helpers::e($asset['asset_code']) ?></a>
      <span class="material-symbols-outlined text-label-lg" aria-hidden="true">chevron_right</span>
      <span class="text-on-surface">Pembayaran &amp; Upload Bukti Transfer</span>
    </nav>

    <?php if (!empty($success)): ?>
      <div role="status" class="p-xl rounded-xl bg-success-tint border border-success/30 text-on-success-tint flex items-start gap-md shadow-sm">
        <span class="material-symbols-outlined text-headline-md shrink-0" aria-hidden="true">check_circle</span>
        <div class="flex flex-col gap-xs">
          <h2 class="font-title text-title-md">Pembayaran Berhasil Diunggah</h2>
          <p class="font-body text-body-md"><?= Helpers::e($success) ?></p>
        </div>
      </div>
    <?php elseif (!empty($payment) && $payment['status'] === 'pending_verification'): ?>
      <div role="status" class="p-xl rounded-xl bg-success-tint border border-success/30 text-on-success-tint flex items-start gap-md shadow-sm">
        <span class="material-symbols-outlined text-headline-md shrink-0" aria-hidden="true">task_alt</span>
        <div class="flex flex-col gap-xs">
          <h2 class="font-title text-title-md">Bukti Pembayaran Sudah Masuk</h2>
          <p class="font-body text-body-md">Bukti bayar telah diterima, mohon menunggu selanjutnya akan dihubungi tim GA</p>
        </div>
      </div>
    <?php elseif (!empty($payment) && $payment['status'] === 'verified'): ?>
      <div role="status" class="p-xl rounded-xl bg-success-tint border border-success/30 text-on-success-tint flex items-start gap-md shadow-sm">
        <span class="material-symbols-outlined text-headline-md shrink-0" aria-hidden="true">verified</span>
        <div class="flex flex-col gap-xs">
          <h2 class="font-title text-title-md">Pembayaran Lunas Terverifikasi</h2>
          <p class="font-body text-body-md">Pembayaran Anda telah diverifikasi. Silakan koordinasi jadwal pengambilan unit dengan tim GA.</p>
        </div>
      </div>
    <?php elseif (!empty($payment) && $payment['status'] === 'rejected'): ?>
      <div role="alert" class="p-xl rounded-xl bg-urgent-tint border border-urgent/30 text-on-urgent-tint flex items-start gap-md shadow-sm">
        <span class="material-symbols-outlined text-headline-md shrink-0" aria-hidden="true">warning</span>
        <div class="flex flex-col gap-xs">
          <h2 class="font-title text-title-md">Bukti Bayar Ditolak — Unggah Ulang</h2>
          <p class="font-body text-body-md">Tim Finance/GA meminta Anda mengunggah ulang bukti transfer yang lebih jelas.</p>
        </div>
      </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
      <div role="alert" class="p-lg rounded-xl bg-urgent-tint border border-urgent/30 text-on-urgent-tint flex items-center gap-sm">
        <span class="material-symbols-outlined text-title-lg shrink-0" aria-hidden="true">error</span>
        <span class="font-body text-body-md"><?= Helpers::e($error) ?></span>
      </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-xl items-start">
      <!-- Left: Invoice & Rekening Tujuan -->
      <section class="lg:col-span-7 bg-white border border-border-subtle rounded-xl overflow-hidden shadow-sm">
        <div class="bg-[#3B2314] text-white px-xl py-lg flex items-center justify-between gap-md">
          <div>
            <span class="font-label text-[11px] uppercase tracking-widest text-amber-200">INVOICE PEMENANG LELANG</span>
            <h1 class="font-headline text-headline-md text-white mt-0.5"><?= Helpers::e($invoiceNo) ?></h1>
          </div>
          <span class="px-md py-xs rounded-full bg-white/15 font-label text-label-sm text-white tabular-nums">
            <?= Helpers::e($asset['asset_code']) ?>
          </span>
        </div>

        <div class="p-xl flex flex-col gap-lg">
          <div class="flex items-center gap-md pb-lg border-b border-border-subtle">
            <img src="<?= Helpers::e($mainImg) ?>" alt="<?= Helpers::e($asset['title']) ?>" class="w-20 h-20 rounded-lg object-cover border border-border-subtle shrink-0">
            <div class="min-w-0 flex-1">
              <span class="font-label text-label-sm uppercase text-[#6A5C56]"><?= Helpers::e($asset['category']) ?></span>
              <h2 class="font-title text-title-lg text-on-surface mt-0.5"><?= Helpers::e($asset['title']) ?></h2>
              <p class="font-body text-body-md text-gray-caption mt-0.5">Company Pemilik: <strong class="text-on-surface"><?= Helpers::e($companyName) ?></strong></p>
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-md bg-[#F5F3F1] rounded-lg p-lg border border-border-subtle">
            <div>
              <span class="font-label text-label-sm text-gray-caption uppercase">Pemenang Lelang</span>
              <p class="font-title text-title-md text-on-surface mt-0.5"><?= Helpers::e($asset['top_bidder_name'] ?: $user['full_name']) ?></p>
              <p class="font-body text-body-md text-gray-caption">NIP <?= Helpers::e($asset['top_bidder_nip'] ?: $user['nip']) ?> • <?= Helpers::e($asset['top_bidder_dept'] ?: $user['department']) ?></p>
            </div>
            <div>
              <span class="font-label text-label-sm text-gray-caption uppercase">Total Harga Harus Dibayar</span>
              <p class="font-headline text-headline-lg text-[#16A34A] tabular-nums mt-0.5"><?= Helpers::e(Helpers::formatRupiah($asset['current_bid'])) ?></p>
            </div>
          </div>

          <div class="rounded-xl bg-[#F3EFEC] border border-[#D6CCC5] p-lg flex flex-col gap-xs">
            <span class="font-label text-label-sm uppercase tracking-wider text-[#6A5C56]">Rekening Pembayaran Resmi (<?= Helpers::e($companyName) ?>)</span>
            <div class="flex flex-wrap items-baseline justify-between gap-sm mt-xs">
              <span class="font-headline text-headline-md text-on-surface tabular-nums">Bank <?= Helpers::e($bankName) ?> • <?= Helpers::e($accountNumber) ?></span>
            </div>
            <span class="font-body text-body-md text-[#3F3531]">Atas Nama: <strong><?= Helpers::e($accountHolder) ?></strong></span>
            <div class="pt-sm mt-xs border-t border-[#D6CCC5] flex flex-wrap items-center justify-between gap-xs">
              <span class="font-label text-label-sm uppercase text-[#6A5C56]">Tenggat Bayar (Maks. 3 Hari Kerja)</span>
              <span class="font-label text-label-md text-[#DC2626] tabular-nums"><?= Helpers::e($paymentDeadlineFmt) ?></span>
            </div>
          </div>
        </div>
      </section>

      <!-- Right: Upload Bukti Transfer Form -->
      <section class="lg:col-span-5 bg-white border border-border-subtle rounded-xl p-xl shadow-sm flex flex-col gap-lg">
        <div>
          <span class="font-label text-label-sm uppercase tracking-wider text-[#6A5C56]">KONFIRMASI TRANSFER</span>
          <h2 class="font-title text-title-lg text-on-surface mt-0.5">Upload Bukti Pembayaran</h2>
          <p class="font-body text-body-md text-gray-caption mt-xs">
            Unggah foto atau screenshot bukti transfer Anda agar Tim GA &amp; Finance dapat memverifikasi pembayaran.
          </p>
        </div>

        <?php if (!empty($payment['proof_image'])): ?>
          <div class="flex flex-col gap-xs">
            <span class="font-label text-label-sm text-gray-caption">Bukti Terunggah (<?= Helpers::e(Helpers::formatDateWib((string) $payment['uploaded_at'])) ?>)</span>
            <a href="<?= Helpers::e(Helpers::resolveImageUrl($payment['proof_image'])) ?>" target="_blank" rel="noopener" class="block rounded-lg overflow-hidden border border-border-subtle bg-surface">
              <img src="<?= Helpers::e(Helpers::resolveImageUrl($payment['proof_image'])) ?>" alt="Bukti pembayaran" class="w-full max-h-56 object-contain">
            </a>
          </div>
        <?php endif; ?>

        <?php if (empty($payment) || $payment['status'] !== 'verified'): ?>
          <form method="POST" action="<?= Helpers::e(Helpers::baseUrl('/pembayaran/' . $asset['id'] . '/upload')) ?>" enctype="multipart/form-data" class="flex flex-col gap-md">
            <input type="hidden" name="_csrf" value="<?= Helpers::e(Helpers::csrfToken()) ?>">

            <label class="flex flex-col gap-xs">
              <span class="font-label text-label-md text-on-surface">File Bukti Transfer (JPG, PNG, WebP maks. 3MB)</span>
              <input type="file" name="proof_image" accept="image/jpeg,image/png,image/webp" required class="font-body text-body-md text-on-surface file:mr-md file:py-sm file:px-md file:rounded file:border file:border-border-subtle file:bg-[#F5F3F1] file:font-label file:text-label-md">
            </label>

            <label class="flex flex-col gap-xs">
              <span class="font-label text-label-md text-on-surface">Catatan Transfer (Opsional)</span>
              <textarea name="notes" rows="2" placeholder="Contoh: Transfer via m-BCA tgl 21 Des jam 15:30..." class="w-full px-md py-sm rounded bg-surface border border-border-subtle font-body text-body-md text-on-surface focus:border-[#6A5C56] focus:ring-1 focus:ring-[#6A5C56]"><?= Helpers::e($payment['notes'] ?? '') ?></textarea>
            </label>

            <button type="submit" class="w-full py-md px-xl rounded-full bg-[#16A34A] text-white hover:bg-[#15803D] font-label text-label-lg transition-colors">
              <?= !empty($payment) ? 'Kirim Ulang Bukti Pembayaran' : 'Kirim Bukti Pembayaran' ?>
            </button>
          </form>
        <?php endif; ?>
      </section>
    </div>
  </main>

<?php require __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
