<?php
use App\Core\Helpers;

$serializeAuctionItem = function (array $a): array {
    $images = array_map([Helpers::class, 'resolveImageUrl'], $a['images_list'] ?? []);
    $firstImg = !empty($images[0]) ? $images[0] : Helpers::svgPlaceholder($a['title']);

    return [
        'id' => (int) $a['id'],
        'asset_code' => $a['asset_code'],
        'title' => $a['title'],
        'description' => Helpers::plainTextExcerpt((string) $a['description']),
        'category' => $a['category'],
        'phase' => $a['phase'],
        'image' => $firstImg,
        'images' => $images,
        'fallback' => Helpers::svgPlaceholder($a['title']),
        'remaining_seconds' => (int) $a['remaining_seconds'],
        'starts_in_seconds' => max(0, (int) $a['start_ts'] - (int) $a['server_ts']),
        'is_urgent' => (bool) $a['is_urgent'],
        'open_bid' => (float) $a['open_bid'],
        'current_bid' => (float) $a['current_bid'],
        'bid_increment' => (float) $a['bid_increment'],
        'increment_label' => '+Kelipatan ' . str_replace('Rp ', '', Helpers::formatRupiahShort((float) $a['bid_increment'])),
        'top_bidder' => $a['top_bidder_name']
            ? ($a['top_bidder_name'] . ' (' . $a['top_bidder_dept'] . ')')
            : 'Belum Ada Penawar',
        'open_date' => 'Buka: ' . Helpers::formatDateWib((string) $a['start_time']),
        'close_date' => 'Tutup: ' . Helpers::formatDateWib((string) $a['end_time']),
        'start_date_short' => date('d M H:i', strtotime((string) $a['start_time'])),
        'unique_bidders' => (int) $a['unique_bidders'],
        'total_bids' => (int) $a['total_bids'],
        'url' => Helpers::baseUrl('/lelang/' . $a['id']),
    ];
};
?>
<script>
  function escapeHtml(str) {
    return String(str ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
  }

  function formatRupiah(amount) {
    return "Rp " + Math.round(Number(amount || 0)).toLocaleString("id-ID");
  }

  function formatShortCountdown(item) {
    if (item.phase === "closed") return "Selesai";
    if (item.phase === "upcoming") return "Mulai " + item.start_date_short;
    const secs = Math.max(0, item.remaining_seconds);
    const d = Math.floor(secs / 86400);
    const h = Math.floor((secs % 86400) / 3600);
    const m = Math.floor((secs % 3600) / 60);
    if (d > 0) return `${d}h ${String(h).padStart(2, "0")}j`;
    return `${String(h).padStart(2, "0")}j ${String(m).padStart(2, "0")}m`;
  }

  function getCategoryBadgeClass(cat) {
    switch (cat) {
      case "Elektronik":
        return "bg-sky-50 text-sky-700 border-sky-200";
      case "Furnitur":
        return "bg-amber-50 text-amber-700 border-amber-200";
      case "Perangkat Kerja":
        return "bg-stone-100 text-[#544843] border-stone-200";
      case "Aksesoris":
        return "bg-emerald-50 text-emerald-700 border-emerald-200";
      default:
        return "bg-surface text-on-surface border-border-subtle";
    }
  }

  function createAuctionCardHTML(item) {
    const countdownClass = item.phase === "closed"
      ? "bg-gray-caption text-white"
      : (item.is_urgent ? "bg-[#EF4444] text-white" : "bg-[#1B1E28] text-white");
    const catClass = getCategoryBadgeClass(item.category);

    return `
      <article class="bg-white border border-border-subtle rounded-lg overflow-hidden flex flex-col h-full transition-transform duration-card-hover ease-card-hover hover:-translate-y-0.5 hover:border-[#6A5C56]">
        <a href="${escapeHtml(item.url)}" class="relative aspect-square w-full bg-white overflow-hidden shrink-0 block border-b border-border-subtle">
          <img src="${escapeHtml(item.image)}" onerror="this.onerror=null;this.src='${escapeHtml(item.fallback)}'" alt="${escapeHtml(item.title)}" class="w-full h-full object-cover" />
          <div class="absolute inset-x-xs sm:inset-x-sm top-xs sm:top-sm flex items-center justify-between gap-xs">
            <span class="px-xs sm:px-sm py-0.5 sm:py-xs rounded-full border ${catClass} font-label text-[10px] sm:text-label-sm max-w-[54%] truncate">${escapeHtml(item.category)}</span>
            <span class="px-xs sm:px-sm py-0.5 sm:py-xs rounded-full ${countdownClass} font-label text-[10px] sm:text-label-sm tabular-nums whitespace-nowrap" data-card-cd="${item.id}">${escapeHtml(formatShortCountdown(item))}</span>
          </div>
        </a>

        <div class="p-sm sm:p-lg flex-1 flex flex-col justify-between gap-sm sm:gap-md bg-white">
          <header class="flex flex-col gap-xs">
            <h3 class="font-title text-xs sm:text-title-md text-on-surface line-clamp-2 leading-snug">${escapeHtml(item.title)}</h3>
            <p class="font-body text-[11px] sm:text-body-md text-gray-caption line-clamp-2 leading-snug">${escapeHtml(item.description)}</p>
          </header>

          <div class="flex flex-col gap-xs sm:gap-sm pt-xs sm:pt-sm border-t border-border-subtle">
            <span class="font-body text-[11px] sm:text-body-md text-gray-caption tabular-nums">Open: ${formatRupiah(item.open_bid)}</span>
            <div class="flex items-center justify-between gap-xs flex-wrap">
              <span class="font-title text-sm sm:text-title-lg text-ink tabular-nums">${formatRupiah(item.current_bid)}</span>
              <span class="px-xs sm:px-sm py-0.5 sm:py-xs rounded-full bg-[#E0F2FE] text-[#0369A1] border border-[#BAE6FD] font-label text-[10px] sm:text-label-sm tabular-nums whitespace-nowrap">${escapeHtml(item.increment_label)}</span>
            </div>
            <div class="px-xs sm:px-md py-xs rounded bg-surface border border-border-subtle flex items-center gap-xs">
              <span class="material-symbols-outlined text-label-md sm:text-title-md text-[#F59E0B] shrink-0" aria-hidden="true">emoji_events</span>
              <span class="font-label text-[10px] sm:text-label-md text-on-surface truncate">${escapeHtml(item.top_bidder)}</span>
            </div>
            <div class="flex flex-col gap-0.5 sm:gap-xs pt-xs border-t border-border-subtle">
              <div class="flex items-center gap-xs min-w-0 text-[#16A34A]">
                <span class="material-symbols-outlined text-label-md sm:text-label-lg shrink-0" aria-hidden="true">schedule</span>
                <span class="font-label text-[10px] sm:text-label-sm tabular-nums truncate">${escapeHtml(item.open_date)}</span>
              </div>
              <div class="flex items-center gap-xs min-w-0 text-[#DC2626]">
                <span class="material-symbols-outlined text-label-md sm:text-label-lg shrink-0" aria-hidden="true">event</span>
                <span class="font-label text-[10px] sm:text-label-sm tabular-nums truncate">${escapeHtml(item.close_date)}</span>
              </div>
            </div>
          </div>
        </div>

        <footer class="px-sm pb-sm sm:px-lg sm:pb-lg bg-white">
          <a href="${escapeHtml(item.url)}" class="w-full inline-flex items-center justify-center px-xs sm:px-md py-sm sm:py-md rounded bg-[#111827] text-white hover:bg-[#6A5C56] transition-colors whitespace-nowrap">
            <span class="font-label text-[11px] sm:text-label-md sm:hidden">Ikut Lelang →</span>
            <span class="font-label text-label-md hidden sm:inline">Masuk Dashboard Lelang →</span>
          </a>
        </footer>
      </article>
    `;
  }
</script>
