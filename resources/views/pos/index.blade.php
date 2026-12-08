@extends('layouts.app')

@section('title', 'Kasir')

@push('styles')
<style>
/* ═══════════════════════════════════════════════
   POS LAYOUT — 2 Panel Tab (Produk | Keranjang)
   ══════════════════════════════════════════════ */

/* Tab switcher fixed di bawah navbar */
.pos-tabs {
    display: flex;
    background: #fff;
    border-bottom: 2px solid #e9ecef;
    position: sticky;
    top: 56px;      /* tinggi .top-navbar */
    z-index: 100;
}
.pos-tab-btn {
    flex: 1;
    padding: .65rem .5rem;
    border: none;
    background: none;
    font-size: .88rem;
    font-weight: 600;
    color: #6c757d;
    cursor: pointer;
    position: relative;
    transition: color .15s;
    -webkit-tap-highlight-color: transparent;
}
.pos-tab-btn.active { color: #0d6efd; }
.pos-tab-btn.active::after {
    content: '';
    position: absolute;
    bottom: -2px; left: 15%; right: 15%;
    height: 3px;
    background: #0d6efd;
    border-radius: 3px 3px 0 0;
}
.cart-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 18px; height: 18px;
    background: #dc3545;
    color: #fff;
    font-size: .65rem;
    font-weight: 700;
    border-radius: 50%;
    margin-left: 4px;
    vertical-align: middle;
    transition: transform .2s;
}
.cart-badge.bump { transform: scale(1.4); }

/* Panel content */
.pos-panel { display: none; }
.pos-panel.active { display: block; }

/* ── Produk ───────────────────────────────────── */
.search-bar { position: sticky; top: calc(56px + 44px); z-index: 99; background: #f5f5f5; padding: .5rem 0; }

.product-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: .6rem;
}
.product-card {
    background: #fff;
    border: 1px solid rgba(15, 23, 42, .08);
    border-radius: 14px;
    padding: .72rem;
    box-shadow: 0 2px 6px rgba(15, 23, 42, .05);
    display: flex;
    flex-direction: column;
    gap: .35rem;
    cursor: pointer;
    transition: box-shadow .15s, transform .1s;
    -webkit-tap-highlight-color: transparent;
    position: relative;
    overflow: hidden;
}
.product-card:active { transform: scale(.97); }
.product-card.out-of-stock {
    opacity: .68;
    cursor: not-allowed;
    border-color: #fca5a5;
    background: #fffafa;
}

.product-initial {
    width: 34px; height: 34px;
    border-radius: 10px;
    font-weight: 700;
    font-size: .95rem;
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0;
}
.product-name {
    font-size: .82rem;
    font-weight: 600;
    color: #0f172a;
    line-height: 1.3;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.product-cat {
    display: inline-block;
    align-self: flex-start;
    font-size: .65rem;
    font-weight: 600;
    padding: 2px 7px;
    border-radius: 20px;
    max-width: 100%;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.product-price { font-size: .9rem; font-weight: 700; color: #0d6efd; margin-top: auto; }
.product-stock-badge {
    font-size: .61rem;
    padding: 2px 6px;
    border-radius: 20px;
    font-weight: 600;
    line-height: 1.25;
    text-align: right;
    max-width: calc(100% - 40px);
}
.stock-ok    { background: #d1fae5; color: #047857; border: 1px solid #a7f3d0; }
.stock-low   { background: #fef3c7; color: #b45309; border: 1px solid #fde68a; }
.stock-empty { background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; }

/* in-cart indicator */
.product-card.in-cart::before {
    content: '';
    position: absolute;
    inset: 0;
    border: 2px solid #0d6efd;
    border-radius: 14px;
    pointer-events: none;
}
.product-card .in-cart-qty {
    display: none;
    position: absolute;
    bottom: 6px; right: 6px;
    background: #0d6efd;
    color: #fff;
    font-size: .65rem;
    font-weight: 700;
    border-radius: 20px;
    padding: 1px 6px;
}
.product-card.in-cart .in-cart-qty { display: block; }

/* ── Keranjang ────────────────────────────────── */
.cart-empty {
    text-align: center;
    padding: 3rem 1rem;
    color: #adb5bd;
}
.cart-empty i { font-size: 3.5rem; opacity: .4; }

.cart-item {
    background: #fff;
    border-radius: 12px;
    padding: .75rem;
    box-shadow: 0 1px 4px rgba(0,0,0,.07);
    display: flex;
    align-items: center;
    gap: .75rem;
}
.cart-item-info { flex: 1; min-width: 0; }
.cart-item-name { font-size: .85rem; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.cart-item-price { font-size: .75rem; color: #6c757d; }
.cart-item-subtotal { font-size: .85rem; font-weight: 700; color: #0d6efd; white-space: nowrap; }

.qty-control {
    display: flex;
    align-items: center;
    gap: 2px;
}
.qty-btn {
    width: 28px; height: 28px;
    border-radius: 8px;
    border: 1.5px solid #dee2e6;
    background: #f8f9fa;
    font-size: 1rem;
    font-weight: 700;
    color: #495057;
    cursor: pointer;
    display: flex; align-items: center; justify-content: center;
    -webkit-tap-highlight-color: transparent;
    transition: background .1s;
}
.qty-btn:active { background: #e9ecef; }
.qty-btn.btn-minus { color: #dc3545; border-color: #f5c6cb; }
.qty-input {
    width: 36px;
    text-align: center;
    border: 1.5px solid #dee2e6;
    border-radius: 8px;
    font-size: .88rem;
    font-weight: 600;
    padding: 2px 0;
    color: #212529;
    background: #fff;
}
.qty-input:focus { outline: none; border-color: #0d6efd; }

.btn-remove {
    background: none;
    border: none;
    color: #adb5bd;
    font-size: 1.1rem;
    cursor: pointer;
    padding: 4px;
    -webkit-tap-highlight-color: transparent;
    transition: color .15s;
}
.btn-remove:active { color: #dc3545; }

/* Sticky checkout footer — kartu putih berbingkai biru kontras tinggi */
.checkout-footer {
    position: fixed;
    bottom: 72px;   /* jarak aman tepat di atas bottom-nav */
    left: 10px;
    right: 10px;
    background: #ffffff;
    border: 2px solid #0d6efd;
    border-radius: 16px;
    padding: .75rem .9rem;
    z-index: 1020;
    box-shadow: 0 8px 24px rgba(13, 110, 253, .22);
}
.checkout-footer .total-label { font-size: .78rem; color: #475569; font-weight: 600; }
.checkout-footer .total-amount { font-size: 1.32rem; font-weight: 800; color: #0d6efd; }
.btn-checkout {
    width: 100%;
    padding: .72rem;
    background: linear-gradient(135deg, #0d6efd 0%, #0a58ca 100%);
    color: #fff;
    border: none;
    border-radius: 12px;
    font-size: .98rem;
    font-weight: 700;
    cursor: pointer;
    transition: filter .15s, transform .1s;
    box-shadow: 0 4px 10px rgba(13, 110, 253, .25);
}
.btn-checkout:active { transform: scale(.98); filter: brightness(.95); }
.btn-checkout:disabled { background: #94a3b8; box-shadow: none; cursor: not-allowed; transform: none; }

/* Ruang ekstra agar konten tidak tertutup bottom nav atau checkout footer */
#panel-products { padding-bottom: 1.75rem; }
#panel-cart { padding-bottom: 165px; }

/* Kotak pratinjau struk bergaya kertas struk thermal */
.receipt-preview-box {
    background: #fcfcfc;
    border: 1px dashed #ced4da;
    border-radius: 10px;
    padding: 12px 14px;
    font-family: 'Courier New', Courier, monospace;
    font-size: 12px;
    line-height: 1.4;
    color: #212529;
}
.receipt-preview-box .rcpt-center { text-align: center; }
.receipt-preview-box .rcpt-title { font-size: 14px; font-weight: 700; text-transform: uppercase; }
.receipt-preview-box .rcpt-subtitle { font-size: 11px; color: #495057; }
.receipt-preview-box .rcpt-divider { border: 0; border-bottom: 1px dashed #adb5bd; margin: 7px 0; }
.receipt-preview-box .rcpt-row { display: flex; justify-content: space-between; align-items: flex-start; gap: 6px; }
.receipt-preview-box .rcpt-item { margin-bottom: 5px; }
.receipt-preview-box .rcpt-item-name { font-weight: 600; word-break: break-word; }
.receipt-preview-box .rcpt-bold { font-weight: 700; }
.receipt-preview-box .rcpt-footer { font-size: 11px; color: #495057; margin-top: 6px; }

@media (min-width: 576px) {
    .checkout-footer { max-width: 460px; width: 100%; left: 50%; right: auto; transform: translateX(-50%); }
}
</style>
@endpush

@section('content')

{{-- ── Tab Switcher ── --}}
<div class="pos-tabs mx-n3">   {{-- mx-n3 agar full-width melampaui padding content-wrapper --}}
    <button class="pos-tab-btn active" id="tab-btn-products" onclick="POS.switchTab('products')">
        <i class="bi bi-grid-3x3-gap-fill me-1"></i> Produk
    </button>
    <button class="pos-tab-btn" id="tab-btn-cart" onclick="POS.switchTab('cart')">
        <i class="bi bi-cart3 me-1"></i> Keranjang
        <span class="cart-badge" id="cart-count" style="display:none">0</span>
    </button>
</div>

{{-- ══════════ PANEL 1: PRODUK ══════════ --}}
<div class="pos-panel active" id="panel-products">

    {{-- Search & Filter (sticky) --}}
    <div class="search-bar mx-n3 px-3">
        <div class="d-flex gap-2">
            <input type="search" id="search-input" class="form-control form-control-sm"
                   placeholder="🔍 Cari nama barang…"
                   oninput="POS.filterProducts()"
                   autocomplete="off">
            <select id="cat-filter" class="form-select form-select-sm" style="max-width:120px"
                    onchange="POS.filterProducts()">
                <option value="">Semua</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                @endforeach
            </select>
        </div>
    </div>

    {{-- Product Grid --}}
    <div class="product-grid mt-2" id="product-grid">
        {{-- Diisi oleh JS --}}
    </div>
    <p id="no-product-msg" class="text-center text-muted small py-4" style="display:none">
        Tidak ada produk ditemukan.
    </p>
</div>

{{-- ══════════ PANEL 2: KERANJANG ══════════ --}}
<div class="pos-panel" id="panel-cart">

    {{-- Cart Items --}}
    <div class="d-flex flex-column gap-2 mt-2" id="cart-list">
        {{-- Diisi oleh JS --}}
    </div>

    {{-- Empty state --}}
    <div class="cart-empty" id="cart-empty">
        <i class="bi bi-cart-x d-block mb-2"></i>
        <p class="small mb-0">Keranjang masih kosong.<br>Tambahkan barang dari tab Produk.</p>
    </div>
</div>

{{-- ══════════ CHECKOUT FOOTER (hanya tampil di panel Cart) ══════════ --}}
<div class="checkout-footer rounded-4 shadow-lg" id="checkout-footer" style="display:none">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <div class="d-flex align-items-center gap-2">
            <span class="total-label">Total Belanja</span>
            <span class="badge rounded-pill bg-primary bg-opacity-10 text-primary fw-semibold" id="checkout-item-count">0 item</span>
        </div>
        <span class="total-amount" id="grand-total">Rp 0</span>
    </div>
    <button class="btn-checkout" id="btn-checkout" disabled onclick="POS.checkout()">
        <i class="bi bi-bag-check-fill me-2"></i>
        Proses Pembayaran
    </button>
</div>

{{-- ══════════════ MODAL: PEMBAYARAN ══════════════ --}}
<div class="modal fade" id="modalPayment" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4">
            <div class="modal-header border-0 pb-1">
                <h6 class="modal-title fw-bold">
                    <i class="bi bi-cash-coin text-success me-2"></i>Proses Pembayaran
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body pt-1">

                {{-- Ringkasan item --}}
                <div id="pay-summary" class="d-flex flex-column gap-1 mb-3 pb-2 border-bottom"></div>

                {{-- Total --}}
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="fw-bold">Total Belanja</span>
                    <span class="fw-bold text-primary fs-5" id="pay-total">Rp 0</span>
                </div>

                {{-- Input Uang --}}
                <div class="mb-2">
                    <label class="form-label small fw-semibold mb-1">
                        Uang Diterima (Rp)
                    </label>
                    <input type="number"
                           id="pay-cash-input"
                           class="form-control form-control-lg text-end fw-bold"
                           placeholder="0"
                           min="0"
                           step="500"
                           oninput="POS.onCashInput()"
                           inputmode="numeric">
                </div>

                {{-- Tombol nominal cepat --}}
                <div class="d-flex flex-wrap gap-1 mb-3" id="quick-cash-btns"></div>

                {{-- Kembalian --}}
                <div class="d-flex justify-content-between align-items-center py-2 px-3 rounded-3 bg-light d-none"
                     id="pay-change-row">
                    <span class="fw-semibold">Kembalian</span>
                    <span class="fw-bold fs-5" id="pay-change">Rp 0</span>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0 flex-column gap-2">
                <button type="button"
                        class="btn btn-success w-100 py-3 fw-bold fs-6"
                        id="btn-pay-confirm"
                        disabled
                        onclick="POS.submitTransaction()">
                    <i class="bi bi-check-circle-fill me-2"></i>Konfirmasi Bayar
                </button>
                <button type="button"
                        class="btn btn-outline-secondary w-100 btn-sm"
                        data-bs-dismiss="modal">Batal, Kembali ke Keranjang</button>
            </div>
        </div>
    </div>
</div>

{{-- ══════════════ MODAL: STRUK / TRANSAKSI BERHASIL ══════════════ --}}
<div class="modal fade" id="modalReceipt" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4">
            <div class="modal-body p-3 p-sm-4" id="receipt-body">
                {{-- Diisi oleh JS setelah transaksi sukses --}}
            </div>
            <div class="modal-footer border-0 pt-0 flex-column gap-2">
                <button type="button"
                        class="btn btn-primary w-100 py-2 fw-bold"
                        onclick="POS.printLastReceipt()">
                    <i class="bi bi-printer-fill me-2"></i>Cetak Struk
                </button>
                <button type="button"
                        class="btn btn-outline-secondary w-100"
                        data-bs-dismiss="modal"
                        onclick="POS.startNewTransaction()">
                    <i class="bi bi-plus-circle me-2"></i>Transaksi Baru
                </button>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
{{-- Data produk dari server (embedded JSON) → langsung tersedia tanpa fetch --}}
<script>
const SERVER_PRODUCTS = @json($products);
</script>

<script>
/**
 * POS — Point of Sale UI Controller
 * Semua logika UI kasir ada di sini, 100% client-side.
 */
const POS = (() => {
    'use strict';

    // ─── STATE ──────────────────────────────────────────────────────────────
    let _products = [];   // Array produk aktif (dari server atau IDB)
    let _cart     = [];   // [{ id, name, price, stock, qty, subtotal }]
    let _activeTab = 'products';
    let _lastReceiptData = null;

    // ─── FORMAT HELPER & PALET KATEGORI ─────────────────────────────────────
    const formatRp = (n) =>
        'Rp ' + Number(n).toLocaleString('id-ID', { minimumFractionDigits: 0 });

    const CAT_PALETTE = [
        { bg: '#dbeafe', text: '#1d4ed8', border: '#bfdbfe' }, // Biru
        { bg: '#d1fae5', text: '#047857', border: '#a7f3d0' }, // Hijau Emerald
        { bg: '#fef3c7', text: '#b45309', border: '#fde68a' }, // Oranye/Amber
        { bg: '#ede9fe', text: '#6d28d9', border: '#ddd6fe' }, // Ungu
        { bg: '#ccfbf1', text: '#0f766e', border: '#99f6e4' }, // Teal
        { bg: '#fce7f3', text: '#be185d', border: '#fbcfe8' }, // Pink/Rose
    ];

    function getCategoryTheme(categoryId, categoryName = '') {
        if (categoryId !== null && categoryId !== undefined && /^\d+$/.test(String(categoryId))) {
            return CAT_PALETTE[Math.abs(parseInt(categoryId, 10)) % CAT_PALETTE.length];
        }
        const str = String(categoryName || '').trim().toLowerCase();
        let sum = 0;
        for (let i = 0; i < str.length; i++) sum += str.charCodeAt(i);
        return CAT_PALETTE[sum % CAT_PALETTE.length];
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    // ─── INISIASI ────────────────────────────────────────────────────────────
    async function init() {
        // Prioritas: data server (selalu fresh jika online), fallback: IDB
        if (Array.isArray(SERVER_PRODUCTS) && SERVER_PRODUCTS.length > 0) {
            _products = SERVER_PRODUCTS;
            // Sync ke IDB di background agar tersedia offline nanti
            if (window.IDB) {
                window.IDB.syncProducts(_products).catch(() => {});
            }
        } else if (window.IDB) {
            _products = await window.IDB.getProducts();
        }

        renderProducts();
        renderCart();
    }

    // ─── TAB SWITCH ─────────────────────────────────────────────────────────
    function switchTab(tab) {
        _activeTab = tab;

        document.querySelectorAll('.pos-panel').forEach(el => el.classList.remove('active'));
        document.querySelectorAll('.pos-tab-btn').forEach(el => el.classList.remove('active'));

        document.getElementById(`panel-${tab}`).classList.add('active');
        document.getElementById(`tab-btn-${tab}`).classList.add('active');

        // Checkout footer hanya muncul di panel cart
        const footer = document.getElementById('checkout-footer');
        footer.style.display = tab === 'cart' ? 'block' : 'none';
    }

    // ─── RENDER PRODUK ───────────────────────────────────────────────────────
    function renderProducts() {
        const keyword  = (document.getElementById('search-input')?.value ?? '').toLowerCase().trim();
        const catId    = document.getElementById('cat-filter')?.value ?? '';
        const grid     = document.getElementById('product-grid');
        const noMsg    = document.getElementById('no-product-msg');

        const filtered = _products.filter(p => {
            const matchName = !keyword || p.name.toLowerCase().includes(keyword);
            const matchCat  = !catId   || String(p.category_id) === catId;
            return matchName && matchCat;
        });

        if (filtered.length === 0) {
            grid.innerHTML = '';
            noMsg.style.display = 'block';
            return;
        }
        noMsg.style.display = 'none';

        grid.innerHTML = filtered.map(p => {
            const cartItem   = _cart.find(c => c.id === p.id);
            const inCart     = !!cartItem;
            const cartQty    = cartItem?.qty ?? 0;
            const outOfStock = p.stock <= 0;
            const catTheme   = getCategoryTheme(p.category_id, p.category_name);

            let stockCls  = 'stock-ok';
            let stockText = `Stok: ${p.stock}`;
            if (p.stock <= 0) {
                stockCls  = 'stock-empty';
                stockText = 'Stok Habis: 0';
            } else if (p.stock <= 5) {
                stockCls  = 'stock-low';
                stockText = `<i class="bi bi-exclamation-triangle-fill me-1"></i>Stok Menipis: ${p.stock}`;
            }

            return `
            <div class="product-card ${outOfStock ? 'out-of-stock' : ''} ${inCart ? 'in-cart' : ''}"
                 data-id="${p.id}"
                 onclick="POS.addToCart(${p.id})"
                 role="button"
                 aria-disabled="${outOfStock ? 'true' : 'false'}"
                 aria-label="Tambah ${escapeHtml(p.name)} ke keranjang">

                <div class="d-flex align-items-start justify-content-between gap-1">
                    <div class="product-initial"
                         style="background:${catTheme.bg};color:${catTheme.text};border:1px solid ${catTheme.border};">
                        ${escapeHtml(p.name.charAt(0).toUpperCase())}
                    </div>
                    <span class="product-stock-badge ${stockCls}">
                        ${stockText}
                    </span>
                </div>

                <div class="product-name">${escapeHtml(p.name)}</div>
                <div class="product-cat"
                     style="background:${catTheme.bg};color:${catTheme.text};border:1px solid ${catTheme.border};">
                    ${escapeHtml(p.category_name || '—')}
                </div>
                <div class="product-price">${formatRp(p.price)}</div>

                <span class="in-cart-qty">×${cartQty}</span>
            </div>`;
        }).join('');
    }

    // ─── FILTER PRODUK (dari input/select) ──────────────────────────────────
    function filterProducts() {
        renderProducts();
    }

    // ─── ADD TO CART ─────────────────────────────────────────────────────────
    function addToCart(productId) {
        const product = _products.find(p => p.id === productId);
        if (!product) return;
        if (product.stock === 0) {
            showToastLocal('Stok barang ini sudah habis.', 'danger');
            return;
        }

        const existing = _cart.find(c => c.id === productId);

        if (existing) {
            // Sudah di keranjang — tambah qty
            if (existing.qty >= product.stock) {
                showToastLocal(`Stok "${product.name}" hanya ${product.stock} unit.`, 'warning');
                return;
            }
            existing.qty++;
            existing.subtotal = existing.qty * existing.price;
        } else {
            // Tambah baru
            _cart.push({
                id:       product.id,
                name:     product.name,
                price:    product.price,
                stock:    product.stock,
                qty:      1,
                subtotal: product.price,
            });
        }

        _afterCartChange();

        // Animasi badge
        bumpBadge();

        // Pindah ke tab cart jika baru pertama tambah
        if (_cart.length === 1 && _activeTab === 'products') {
            // Hanya berikan visual feedback, tidak langsung pindah tab
            showToastLocal(`"${product.name}" ditambahkan ke keranjang.`, 'success');
        }
    }

    // ─── UPDATE QTY ─────────────────────────────────────────────────────────
    function updateQty(productId, delta) {
        const item    = _cart.find(c => c.id === productId);
        const product = _products.find(p => p.id === productId);
        if (!item || !product) return;

        const newQty = item.qty + delta;

        if (newQty <= 0) {
            removeFromCart(productId);
            return;
        }

        if (newQty > product.stock) {
            showToastLocal(`Stok "${product.name}" hanya ${product.stock} unit.`, 'warning');
            return;
        }

        item.qty      = newQty;
        item.subtotal = item.qty * item.price;
        _afterCartChange();
    }

    // ─── SET QTY LANGSUNG (dari input) ───────────────────────────────────────
    function setQty(productId, rawValue) {
        const item    = _cart.find(c => c.id === productId);
        const product = _products.find(p => p.id === productId);
        if (!item || !product) return;

        let qty = parseInt(rawValue, 10);
        if (isNaN(qty) || qty <= 0) {
            removeFromCart(productId);
            return;
        }
        if (qty > product.stock) {
            qty = product.stock;
            showToastLocal(`Stok "${product.name}" hanya ${product.stock} unit.`, 'warning');
        }

        item.qty      = qty;
        item.subtotal = qty * item.price;
        _afterCartChange();
    }

    // ─── REMOVE FROM CART ────────────────────────────────────────────────────
    function removeFromCart(productId) {
        const idx = _cart.findIndex(c => c.id === productId);
        if (idx === -1) return;
        _cart.splice(idx, 1);
        _afterCartChange();
    }

    // ─── CLEAR CART ──────────────────────────────────────────────────────────
    function clearCart() {
        _cart = [];
        _afterCartChange();
    }

    // ─── INTERNAL: setelah cart berubah ──────────────────────────────────────
    function _afterCartChange() {
        renderCart();
        renderProducts();   // perbarui in-cart indicator & qty overlay
        updateCartBadge();
        updateCheckoutBtn();
    }

    // ─── RENDER CART ─────────────────────────────────────────────────────────
    function renderCart() {
        const list      = document.getElementById('cart-list');
        const emptyEl   = document.getElementById('cart-empty');
        const totalEl   = document.getElementById('grand-total');
        const itemCount = document.getElementById('checkout-item-count');

        if (!list) return;

        if (_cart.length === 0) {
            list.innerHTML = '';
            emptyEl.style.display = 'block';
            if (totalEl) totalEl.textContent = 'Rp 0';
            if (itemCount) itemCount.textContent = '0 item';
            return;
        }

        emptyEl.style.display = 'none';

        list.innerHTML = _cart.map(item => `
            <div class="cart-item" data-id="${item.id}">
                {{-- Info --}}
                <div class="cart-item-info">
                    <div class="cart-item-name">${item.name}</div>
                    <div class="cart-item-price">${formatRp(item.price)} / pcs</div>
                </div>

                {{-- Qty Control --}}
                <div class="qty-control">
                    <button class="qty-btn btn-minus"
                            onclick="POS.updateQty(${item.id}, -1)"
                            aria-label="Kurangi">−</button>
                    <input  class="qty-input"
                            type="number"
                            value="${item.qty}"
                            min="1"
                            max="${item.stock}"
                            onchange="POS.setQty(${item.id}, this.value)"
                            aria-label="Jumlah">
                    <button class="qty-btn btn-plus"
                            onclick="POS.updateQty(${item.id}, +1)"
                            aria-label="Tambah">+</button>
                </div>

                {{-- Subtotal --}}
                <div class="cart-item-subtotal">${formatRp(item.subtotal)}</div>

                {{-- Remove --}}
                <button class="btn-remove"
                        onclick="POS.removeFromCart(${item.id})"
                        title="Hapus dari keranjang">
                    <i class="bi bi-x-circle"></i>
                </button>
            </div>
        `).join('');

        // Grand total & item count
        const total    = _cart.reduce((sum, c) => sum + c.subtotal, 0);
        const totalQty = _cart.reduce((sum, c) => sum + c.qty, 0);
        if (totalEl) totalEl.textContent = formatRp(total);
        if (itemCount) itemCount.textContent = `${totalQty} item`;
    }

    // ─── UPDATE CART BADGE (tab button) ─────────────────────────────────────
    function updateCartBadge() {
        const badge = document.getElementById('cart-count');
        if (!badge) return;
        const totalQty = _cart.reduce((s, c) => s + c.qty, 0);
        if (totalQty > 0) {
            badge.textContent  = totalQty > 99 ? '99+' : totalQty;
            badge.style.display = 'inline-flex';
        } else {
            badge.style.display = 'none';
        }
    }

    function bumpBadge() {
        const badge = document.getElementById('cart-count');
        if (!badge) return;
        badge.classList.remove('bump');
        void badge.offsetWidth;             // reflow trick
        badge.classList.add('bump');
        setTimeout(() => badge.classList.remove('bump'), 300);
    }

    // ─── CHECKOUT BUTTON STATE ───────────────────────────────────────────────
    function updateCheckoutBtn() {
        const btn = document.getElementById('btn-checkout');
        if (!btn) return;
        btn.disabled = _cart.length === 0;
    }

    // ─── CHECKOUT — Buka Modal Pembayaran ────────────────────────────────────
    function checkout() {
        if (_cart.length === 0) return;

        const total = _cart.reduce((s, c) => s + c.subtotal, 0);

        // Isi ringkasan di modal
        const summaryEl = document.getElementById('pay-summary');
        summaryEl.innerHTML = _cart.map(c =>
            `<div class="d-flex justify-content-between small">
                <span class="text-truncate me-2">${c.name} <span class="text-muted">×${c.qty}</span></span>
                <span class="fw-semibold text-nowrap">${formatRp(c.subtotal)}</span>
             </div>`
        ).join('');

        document.getElementById('pay-total').textContent   = formatRp(total);
        document.getElementById('pay-cash-input').value    = '';
        document.getElementById('pay-change').textContent  = formatRp(0);
        document.getElementById('pay-change-row').classList.add('d-none');

        const confirmBtn = document.getElementById('btn-pay-confirm');
        confirmBtn.disabled  = true;
        confirmBtn.innerHTML = '<i class="bi bi-check-circle-fill me-2"></i>Konfirmasi Bayar';

        // Generate tombol nominal cepat
        _buildQuickCash(total);

        // Buka modal
        _payModal = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalPayment'));
        _payModal.show();

        // Fokus ke input uang
        setTimeout(() => document.getElementById('pay-cash-input').focus(), 400);
    }

    /** Generate tombol nominal cepat berdasarkan total */
    function _buildQuickCash(total) {
        const options = [
            Math.ceil(total / 1000)  * 1000,
            Math.ceil(total / 5000)  * 5000,
            Math.ceil(total / 10000) * 10000,
            50000, 100000,
        ];
        const uniq = [...new Set(options.filter(v => v >= total))].sort((a, b) => a - b).slice(0, 5);
        document.getElementById('quick-cash-btns').innerHTML = uniq.map(v =>
            `<button type="button" class="btn btn-outline-secondary btn-sm"
                     onclick="document.getElementById('pay-cash-input').value=${v};POS.onCashInput()">
                ${formatRp(v)}
             </button>`
        ).join('');
    }

    // ─── INPUT UANG DITERIMA — hitung kembalian real-time ───────────────────
    let _payModal = null;

    function onCashInput() {
        const total = _cart.reduce((s, c) => s + c.subtotal, 0);
        const cash  = parseFloat(document.getElementById('pay-cash-input').value) || 0;
        const change = cash - total;

        const changeRow = document.getElementById('pay-change-row');
        const changeEl  = document.getElementById('pay-change');
        const confirmBtn = document.getElementById('btn-pay-confirm');

        if (cash >= total) {
            changeRow.classList.remove('d-none');
            changeEl.textContent     = formatRp(change);
            changeEl.style.color     = '#198754';
            confirmBtn.disabled      = false;
        } else {
            changeRow.classList.remove('d-none');
            changeEl.textContent = cash > 0 ? `Kurang ${formatRp(total - cash)}` : '—';
            changeEl.style.color = '#dc3545';
            confirmBtn.disabled  = true;
        }
    }

    // ─── HELPER: PROSES PENYIMPANAN TRANSAKSI OFFLINE ───────────────────────
    async function _processOfflinePayment(payload, total, cash) {
        const offlineUuid = (window.IDB && typeof window.IDB.generateUUID === 'function')
            ? window.IDB.generateUUID()
            : (crypto.randomUUID ? crypto.randomUUID() : 'offline-' + Date.now());

        const change = cash - total;

        const offlineTx = {
            id:            offlineUuid,
            total_price:   total,
            amount_paid:   cash,
            cash_received: cash,
            change:        change,
            items:         payload.items,
            created_at:    new Date().toISOString(),
        };

        // 1. Simpan ke IndexedDB sync_queue (sekaligus kurangi stok di local_products)
        if (window.IDB && typeof window.IDB.saveToSyncQueue === 'function') {
            await window.IDB.saveToSyncQueue(offlineTx);
        } else {
            console.error('[POS] window.IDB.saveToSyncQueue tidak ditemukan!');
            throw new Error('Sistem offline belum siap. Silakan muat ulang halaman.');
        }

        // 2. Kurangi stok lokal di memory JS
        _cart.forEach(c => {
            const p = _products.find(p => p.id === c.id);
            if (p) p.stock = Math.max(0, p.stock - c.qty);
        });

        // 3. Perbarui tampilan kartu produk di layar
        renderProducts();

        // 4. Tutup modal & kosongkan keranjang
        _payModal?.hide();
        clearCart();

        // 5. Tampilkan notifikasi sukses offline
        showToastLocal('Transaksi berhasil disimpan offline. Akan otomatis disinkronkan saat online.', 'warning');

        // 6. Tampilkan modal sukses + pratinjau struk offline
        _showReceiptModal({
            id:          offlineUuid,
            total_price: total,
            amount_paid: cash,
            change:      change,
            created_at:  offlineTx.created_at,
            is_offline:  true,
            items:       payload.items,
        });
    }

    // ─── SUBMIT TRANSAKSI ────────────────────────────────────────────────────
    async function _submitTransaction() {
        const total = _cart.reduce((s, c) => s + c.subtotal, 0);
        const cash  = parseFloat(document.getElementById('pay-cash-input').value) || 0;

        const payload = {
            total_price:   total,
            amount_paid:   cash,
            cash_received: cash,
            change:        cash - total,
            items: _cart.map(c => ({
                product_id: c.id,
                name:       c.name,
                qty:        c.qty,
                price:      c.price,
                subtotal:   c.subtotal,
            })),
        };

        const confirmBtn = document.getElementById('btn-pay-confirm');
        confirmBtn.disabled   = true;
        confirmBtn.innerHTML  = '<span class="spinner-border spinner-border-sm me-2"></span>Memproses…';

        try {
            // Jika sedang offline, langsung simpan secara lokal
            if (!navigator.onLine) {
                await _processOfflinePayment(payload, total, cash);
                return;
            }

            // Jika navigator.onLine bernilai true, coba kirim ke server
            let response;
            try {
                response = await fetch('{{ route("transactions.store") }}', {
                    method:  'POST',
                    headers: {
                        'Content-Type':     'application/json',
                        'X-CSRF-TOKEN':     document.querySelector('meta[name="csrf-token"]').content,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept':           'application/json',
                    },
                    body: JSON.stringify(payload),
                });
            } catch (netErr) {
                // Jaringan terputus di tengah jalan (fetch gagal) -> fallback otomatis ke offline
                console.warn('[POS] Jaringan gagal saat fetch, beralih ke simpan offline:', netErr);
                await _processOfflinePayment(payload, total, cash);
                return;
            }

            const data = await response.json();

            if (!response.ok) {
                throw new Error(data.message ?? `Server error ${response.status}`);
            }

            // Sukses Online — perbarui stok di memori
            _cart.forEach(c => {
                const p = _products.find(p => p.id === c.id);
                if (p) p.stock = Math.max(0, p.stock - c.qty);
            });
            renderProducts();

            // Sync IDB dengan stok terbaru
            if (window.IDB && typeof window.IDB.syncProducts === 'function') {
                window.IDB.syncProducts(_products).catch(() => {});
            }

            _payModal?.hide();
            _showReceiptModal({
                id:          data.transaction_id,
                total_price: Number(data.total_price ?? total),
                amount_paid: Number(data.cash_received ?? cash),
                change:      Number(data.change ?? (cash - total)),
                created_at:  new Date().toISOString(),
                is_offline:  false,
                items:       payload.items,
            });
            clearCart();

        } catch (err) {
            confirmBtn.disabled  = false;
            confirmBtn.innerHTML = '<i class="bi bi-check-circle-fill me-2"></i>Konfirmasi Bayar';
            showToastLocal(`❌ ${err.message}`, 'danger');
        }
    }

    // ─── MODAL SUKSES + PRATINJAU STRUK (Online & Offline) ───────────────────
    function _showReceiptModal(receiptData) {
        _lastReceiptData = receiptData;

        const receiptBody = document.getElementById('receipt-body');
        if (!receiptBody) return;

        const previewHtml = (typeof window.buildReceiptThermalHtml === 'function')
            ? window.buildReceiptThermalHtml(receiptData)
            : `<div class="text-center small">Total: ${formatRp(receiptData.total_price)}</div>`;

        const offlineBadgeHtml = receiptData.is_offline
            ? `<div class="mt-2">
                   <span class="badge bg-warning text-dark">
                       <i class="bi bi-wifi-off me-1"></i>Mode Offline • Menunggu Sinkronisasi
                   </span>
               </div>`
            : '';

        receiptBody.innerHTML = `
            <div class="text-center mb-3">
                <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-success bg-opacity-10 text-success mb-2"
                     style="width:52px;height:52px;font-size:1.6rem;">
                    <i class="bi bi-check-circle-fill"></i>
                </div>
                <h6 class="fw-bold text-success mb-0">Pembayaran Berhasil!</h6>
                ${offlineBadgeHtml}
            </div>
            <div class="receipt-preview-box">
                ${previewHtml}
            </div>`;

        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalReceipt')).show();
    }

    function printLastReceipt() {
        if (!_lastReceiptData) return;
        if (typeof window.printReceipt === 'function') {
            window.printReceipt(_lastReceiptData);
        } else {
            window.print();
        }
    }

    function startNewTransaction() {
        clearCart();
        switchTab('products');
    }

    // ─── GETTER (diakses dari luar jika diperlukan) ───────────────────────────
    function getCart()  { return [..._cart]; }
    function getTotal() { return _cart.reduce((s, c) => s + c.subtotal, 0); }

    // ─── LOCAL TOAST (tidak bergantung pada layout toast container) ──────────
    function showToastLocal(message, type = 'info') {
        if (typeof window.showToast === 'function') {
            window.showToast(message, type);
        } else {
            const container = document.getElementById('toast-container');
            if (!container) return;
            const id    = 'toast-' + Date.now();
            const color = { success: 'bg-success', warning: 'bg-warning text-dark',
                            danger: 'bg-danger', info: 'bg-primary' }[type] ?? 'bg-secondary';
            container.insertAdjacentHTML('beforeend', `
                <div id="${id}" class="toast align-items-center ${color} border-0 show" role="alert">
                    <div class="d-flex">
                        <div class="toast-body small fw-semibold">${message}</div>
                        <button type="button" class="btn-close btn-close-white me-2 m-auto"
                                data-bs-dismiss="toast"></button>
                    </div>
                </div>`);
            setTimeout(() => document.getElementById(id)?.remove(), 3500);
        }
    }

    function reloadProducts(newProducts) {
        if (Array.isArray(newProducts) && newProducts.length > 0) {
            _products = newProducts;
            renderProducts();
        }
    }

    // ─── PUBLIC API ──────────────────────────────────────────────────────────
    return {
        init,
        switchTab,
        filterProducts,
        addToCart,
        updateQty,
        setQty,
        removeFromCart,
        clearCart,
        checkout,
        onCashInput,
        submitTransaction: _submitTransaction,
        printLastReceipt,
        startNewTransaction,
        showToast: showToastLocal,
        reloadProducts,
        getCart,
        getTotal,
    };
})();

// Eksplisit pasang ke window agar aman dipanggil dari inline onclick handler
window.POS = POS;

// ── Jalankan setelah DOM siap ──────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => POS.init());

// ── Listener Online: Sinkronisasi antrean sync_queue saat HP kembali online ─
window.addEventListener('online', async () => {
    console.log('[POS] Koneksi online terdeteksi! Memeriksa sync_queue...');
    POS.showToast('🌐 Koneksi kembali online. Menyinkronkan transaksi offline...', 'info');

    if (window.IDB && typeof window.IDB.syncOfflineQueue === 'function') {
        const result = await window.IDB.syncOfflineQueue();
        if (result && (result.synced_count > 0 || result.ignored_count > 0)) {
            POS.showToast(`✅ ${result.synced_count} transaksi offline berhasil disinkronkan ke server!`, 'success');
            // Refresh data produk terbaru dari server agar stok di UI terbarukan
            if (typeof window.IDB.fetchAndSyncProducts === 'function') {
                const refreshed = await window.IDB.fetchAndSyncProducts();
                if (refreshed) {
                    POS.reloadProducts(refreshed);
                }
            }
        }
    }
});
</script>
@endpush
