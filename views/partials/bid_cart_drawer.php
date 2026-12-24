<?php
use App\Core\Helpers;

$initialCart = array_map(function (array $item): array {
    $item['image_url'] = !empty($item['image'])
        ? Helpers::resolveImageUrl($item['image'])
        : Helpers::svgPlaceholder($item['title']);
    $item['fallback_url'] = Helpers::svgPlaceholder($item['title']);
    $item['my_highest_bid_formatted'] = Helpers::formatRupiah($item['my_highest_bid']);
    $item['current_bid_formatted'] = Helpers::formatRupiah($item['current_bid']);
    $item['end_time_formatted'] = Helpers::formatDateWib((string) $item['end_time']);
    $item['url'] = Helpers::baseUrl('/lelang/' . $item['id']);
    $item['payment_url'] = Helpers::baseUrl('/pembayaran/' . $item['id']);
    return $item;
}, $myBids ?? []);
?>

<!-- Slide-Over Drawer: Keranjang Bid Saya -->
<div id="bid-cart-backdrop" class="hidden fixed inset-0 z-50 bg-deep-blue/50 transition-opacity" aria-hidden="true"></div>
<aside
  id="bid-cart-drawer"
  aria-label="Keranjang Bid Saya"
  class="hidden fixed top-0 right-0 z-50 h-full w-full max-w-md bg-white-canvas border-l border-border-subtle shadow-2xl flex-col"
>
  <div class="px-xl py-lg border-b border-border-subtle bg-surface-elevated flex items-center justify-between gap-md">
    <div class="flex items-center gap-sm">
      <span class="material-symbols-outlined text-title-lg text-cold-blue" aria-hidden="true">gavel</span>
      <div>
        <h2 class="font-title text-title-md text-on-surface">Keranjang Bid Saya</h2>
        <p id="bid-cart-subtitle" class="font-body text-body-md text-gray-caption">
          Barang lelang yang sedang Anda ikuti
        </p>
      </div>
    </div>
    <button id="close-bid-cart-btn" type="button" aria-label="Tutup keranjang bid" class="p-xs rounded text-gray-caption hover:text-ink">
      <span class="material-symbols-outlined text-title-lg" aria-hidden="true">close</span>
    </button>
  </div>

  <div id="bid-cart-items" class="flex-1 overflow-y-auto p-lg flex flex-col gap-md bg-surface"></div>

  <div class="p-lg border-t border-border-subtle bg-surface-elevated flex items-center justify-between gap-md">
    <a href="<?= Helpers::e(Helpers::baseUrl('/bid-saya')) ?>" class="w-full inline-flex items-center justify-center gap-xs px-lg py-md rounded bg-ink text-on-ink hover:bg-cold-blue hover:text-on-cold-blue font-label text-label-md transition-colors">
      <span>Lihat Halaman Lengkap Bid Saya →</span>
    </a>
  </div>
</aside>

<script>
  (function() {
    const MY_BIDS_API = <?= json_encode(Helpers::baseUrl('/api/my-bids')) ?>;
    let cartItems = <?= json_encode($initialCart, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

    function esc(str) {
      return String(str ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
    }

    function renderBidCart(items) {
      const badge = document.getElementById("bid-cart-badge");
      const container = document.getElementById("bid-cart-items");
      const subtitle = document.getElementById("bid-cart-subtitle");

      if (badge) {
        badge.textContent = String(items.length);
      }

      if (subtitle) {
        const leading = items.filter(i => i.is_winning).length;
        subtitle.textContent = items.length > 0
          ? `${items.length} barang diikuti • ${leading} memimpin`
          : "Belum ada barang yang Anda tawar";
      }

      if (!container) return;
      if (items.length === 0) {
        container.innerHTML = `
          <div class="py-3xl px-lg text-center flex flex-col items-center gap-md">
            <span class="material-symbols-outlined text-display-lg text-cold-blue/70" aria-hidden="true">gavel</span>
            <p class="font-title text-title-md text-on-surface">Keranjang Bid Masih Kosong</p>
            <p class="font-body text-body-md text-gray-caption">
              Anda belum mengajukan penawaran pada barang lelang mana pun.
            </p>
            <a href="<?= Helpers::e(Helpers::baseUrl('/katalog')) ?>" class="px-lg py-sm rounded bg-ink text-on-ink hover:bg-cold-blue font-label text-label-md">
              Jelajahi Katalog →
            </a>
          </div>
        `;
        return;
      }

      container.innerHTML = items.map(item => {
        let statusText = "";
        let statusClass = "";
        if (item.phase === "closed") {
          statusText = item.is_winning ? "Menang Lelang" : "Lelang Selesai (Kalah)";
          statusClass = item.is_winning
            ? "bg-success-tint text-on-success-tint"
            : "bg-surface text-gray-caption border border-border-subtle";
        } else {
          statusText = item.is_winning ? "Anda Memimpin" : "Terkalahkan — Naikkan Bid";
          statusClass = item.is_winning
            ? "bg-success-tint text-on-success-tint"
            : "bg-urgent-tint text-on-urgent-tint";
        }

        return `
          <a href="${esc(item.url)}" class="block p-md rounded-lg border border-border-subtle bg-surface-elevated hover:border-ink transition-colors">
            <div class="flex gap-md">
              <img src="${esc(item.image_url)}" onerror="this.onerror=null;this.src='${esc(item.fallback_url)}'" alt="" class="w-16 h-16 rounded object-cover border border-border-subtle shrink-0 bg-surface">
              <div class="min-w-0 flex-1 flex flex-col gap-xs">
                <div class="flex items-center justify-between gap-xs">
                  <span class="px-sm py-0.5 rounded-full font-label text-label-sm ${statusClass}">${esc(statusText)}</span>
                </div>
                <h3 class="font-title text-title-md text-on-surface line-clamp-1">${esc(item.title)}</h3>
                <div class="flex flex-wrap items-center justify-between gap-xs text-body-md">
                  <span class="font-body text-gray-caption tabular-nums">Bid Anda: <strong class="text-on-surface">${esc(item.my_highest_bid_formatted)}</strong></span>
                  <span class="font-label text-cold-blue tabular-nums">Tertinggi: ${esc(item.current_bid_formatted)}</span>
                </div>
                <span class="font-body text-label-sm text-[#DC2626] tabular-nums">Tutup: ${esc(item.end_time_formatted)}</span>
                ${item.phase === "closed" && item.is_winning ? `<span class="mt-xs inline-flex items-center gap-xs font-label text-label-sm text-[#16A34A]">Menang! Upload / Cek Bukti Bayar di halaman pembayaran →</span>` : ""}
              </div>
            </div>
          </a>
          ${item.phase === "closed" && item.is_winning ? `<a href="${esc(item.payment_url || ('/pembayaran/' + item.id))}" class="-mt-sm block w-full py-xs px-md rounded-b-lg bg-[#16A34A] text-white text-center font-label text-label-sm hover:bg-[#15803D] transition-colors">${item.payment_status === 'pending_verification' ? 'Bukti Bayar Diterima — Cek Status →' : (item.payment_status === 'verified' ? 'Lunas Terverifikasi ✓' : 'Upload Bukti Pembayaran →')}</a>` : ""}
        `;
      }).join("");
    }

    async function refreshBidCart() {
      try {
        const res = await fetch(MY_BIDS_API, { cache: "no-store" });
        if (!res.ok) return;
        const data = await res.json();
        if (data.success && Array.isArray(data.items)) {
          cartItems = data.items;
          renderBidCart(cartItems);
        }
      } catch (_) {}
    }

    window.refreshBidCart = refreshBidCart;

    const drawer = document.getElementById("bid-cart-drawer");
    const backdrop = document.getElementById("bid-cart-backdrop");

    function openDrawer() {
      renderBidCart(cartItems);
      backdrop.classList.remove("hidden");
      drawer.classList.remove("hidden");
      drawer.classList.add("flex");
      refreshBidCart();
    }

    function closeDrawer() {
      backdrop.classList.add("hidden");
      drawer.classList.add("hidden");
      drawer.classList.remove("flex");
    }

    document.getElementById("open-bid-cart-btn")?.addEventListener("click", openDrawer);
    document.getElementById("close-bid-cart-btn")?.addEventListener("click", closeDrawer);
    backdrop?.addEventListener("click", closeDrawer);

    document.addEventListener("DOMContentLoaded", () => {
      renderBidCart(cartItems);
    });
  })();
</script>
