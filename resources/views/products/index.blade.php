@extends('layouts.app')

@section('title', 'Produk')

@push('styles')
<style>
    .product-card {
        border-radius: 14px;
        border: 1px solid rgba(15, 23, 42, .07) !important;
        transition: box-shadow .15s ease;
    }
    .product-card:hover { box-shadow: 0 4px 16px rgba(0,0,0,.12) !important; }
    .product-card-empty {
        border: 1px solid #fca5a5 !important;
        background: #fffafa;
    }
    .stock-badge {
        font-size: .72rem;
        font-weight: 600;
        padding: 4px 8px;
        border-radius: 20px;
    }
    .stock-badge-ok    { background: #d1fae5; color: #047857; border: 1px solid #a7f3d0; }
    .stock-badge-low   { background: #fef3c7; color: #b45309; border: 1px solid #fde68a; }
    .stock-badge-empty { background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; }
    .cat-badge-pill {
        font-size: .7rem;
        font-weight: 600;
        padding: 3px 8px;
        border-radius: 20px;
    }
    .price-text { font-size: 1rem; font-weight: 700; color: #0d6efd; }
    .btn-stockin { font-size: .74rem; white-space: nowrap; }
    .history-item { font-size: .78rem; }
    .pending-sync-badge { font-size: .68rem; }
</style>
@endpush

@section('content')

<div class="pb-5">

    {{-- ── Header ── --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <h1 class="page-title mb-0"><i class="bi bi-box-fill text-primary me-2"></i>Produk</h1>
        <div class="d-flex align-items-center gap-2">
            <button type="button"
                    class="btn btn-outline-secondary btn-sm"
                    data-bs-toggle="modal"
                    data-bs-target="#categoryModal">
                <i class="bi bi-tags me-1"></i>Kelola Kategori
            </button>
            <button type="button"
                    class="btn btn-primary btn-sm"
                    data-bs-toggle="collapse"
                    data-bs-target="#formTambah">
                <i class="bi bi-plus-lg me-1"></i> Tambah
            </button>
        </div>
    </div>

    {{-- ── Alert Dinamis (AJAX / Offline) ── --}}
    <div id="dynamic-page-alert" class="alert d-none py-2 small alert-dismissible fade show" role="alert">
        <span id="dynamic-page-alert-text"></span>
        <button type="button" class="btn-close btn-sm" onclick="this.closest('.alert').classList.add('d-none')"></button>
    </div>

    {{-- ── Form Tambah Produk ── --}}
    <div class="collapse {{ $errors->any() ? 'show' : '' }}" id="formTambah">
        <div class="card mb-3">
            <div class="card-header">
                <i class="bi bi-plus-circle me-1"></i> Tambah Produk Baru
            </div>
            <div class="card-body">
                <div id="add-product-alert" class="alert alert-danger d-none py-2 px-3 small mb-3" role="alert"></div>

                <form id="form-product-add" action="{{ route('products.store') }}" method="POST">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Barang <span class="text-danger">*</span></label>
                        <input type="text"
                               name="name"
                               id="add-product-name"
                               class="form-control @error('name') is-invalid @enderror"
                               value="{{ old('name') }}"
                               placeholder="Contoh: Aqua 600ml, Indomie Goreng…"
                               autocomplete="off"
                               required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Kategori <span class="text-danger">*</span></label>
                        <select name="category_id"
                                id="add-category-select"
                                class="form-select @error('category_id') is-invalid @enderror"
                                required>
                            <option value="">-- Pilih Kategori --</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>
                                    {{ $cat->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-7">
                            <label class="form-label small fw-semibold">Harga (Rp) <span class="text-danger">*</span></label>
                            <input type="number"
                                   name="price"
                                   id="add-product-price"
                                   class="form-control @error('price') is-invalid @enderror"
                                   value="{{ old('price') }}"
                                   placeholder="0"
                                   min="0" step="100"
                                   required>
                            @error('price')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-5">
                            <label class="form-label small fw-semibold">Stok Awal <span class="text-danger">*</span></label>
                            <input type="number"
                                   name="stock"
                                   id="add-product-stock"
                                   class="form-control @error('stock') is-invalid @enderror"
                                   value="{{ old('stock', 0) }}"
                                   placeholder="0"
                                   min="0"
                                   required>
                            @error('stock')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <button type="submit" id="btn-product-add" class="btn btn-primary w-100">
                        <i class="bi bi-plus-circle me-1"></i> Simpan Produk
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- ── Filter & Cari ── --}}
    <form method="GET" action="{{ route('products.index') }}" class="mb-3">
        <div class="d-flex gap-2">
            <input type="text" name="search" class="form-control form-control-sm"
                   placeholder="🔍 Cari nama barang…"
                   value="{{ request('search') }}">
            <select name="category_id"
                    id="filter-category-select"
                    class="form-select form-select-sm"
                    style="max-width:130px">
                <option value="">Semua</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>
                        {{ $cat->name }}
                    </option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-outline-secondary btn-sm px-3">
                <i class="bi bi-funnel"></i>
            </button>
        </div>
    </form>

    {{-- ── Daftar Produk Pending Offline (diisi JS dari sync_queue) ── --}}
    <div id="pending-products-container" class="d-flex flex-column gap-2 mb-2"></div>

    {{-- ── Daftar Produk dari Server ── --}}
    @php
        $catPalette = [
            ['bg' => '#dbeafe', 'text' => '#1d4ed8', 'border' => '#bfdbfe'], // Biru
            ['bg' => '#d1fae5', 'text' => '#047857', 'border' => '#a7f3d0'], // Hijau Emerald
            ['bg' => '#fef3c7', 'text' => '#b45309', 'border' => '#fde68a'], // Oranye/Amber
            ['bg' => '#ede9fe', 'text' => '#6d28d9', 'border' => '#ddd6fe'], // Ungu
            ['bg' => '#ccfbf1', 'text' => '#0f766e', 'border' => '#99f6e4'], // Teal
            ['bg' => '#fce7f3', 'text' => '#be185d', 'border' => '#fbcfe8'], // Pink/Rose
        ];
        $getCatStyle = function ($categoryId, $categoryName = '') use ($catPalette) {
            if (is_numeric($categoryId)) {
                $idx = abs((int) $categoryId) % count($catPalette);
            } else {
                $str = strtolower(trim((string) $categoryName));
                $sum = 0;
                for ($i = 0; $i < strlen($str); $i++) {
                    $sum += ord($str[$i]);
                }
                $idx = $sum % count($catPalette);
            }
            return $catPalette[$idx];
        };
    @endphp
    @if($products->isEmpty())
        <div id="empty-products-state" class="text-center py-5 text-muted">
            <i class="bi bi-box-open" style="font-size:3rem;opacity:.3"></i>
            <p class="mt-2 small">Belum ada produk ditemukan.</p>
        </div>
    @else
        <div id="server-products-list" class="d-flex flex-column gap-2">
            @foreach($products as $product)
            @php
                $recentHistory = $product->stockIns->take(5)->map(fn ($s) => [
                    'id'         => $s->id,
                    'quantity'   => (int) $s->quantity,
                    'note'       => $s->note,
                    'created_at' => $s->created_at ? $s->created_at->translatedFormat('d M Y, H:i') : '—',
                ])->values();
                $catTheme = $getCatStyle($product->category_id, $product->category->name ?? '');
            @endphp
            <div id="product-card-{{ $product->id }}"
                 class="card product-card shadow-sm {{ $product->stock <= 0 ? 'product-card-empty' : '' }}">
                <div class="card-body py-2 px-3">
                    <div class="d-flex align-items-start gap-2">

                        {{-- Avatar initial berwarna sesuai kategori --}}
                        <div class="flex-shrink-0 rounded-3 d-flex align-items-center justify-content-center fw-bold mt-1 product-initial-box"
                             data-category-id="{{ $product->category_id }}"
                             style="width:44px;height:44px;font-size:1.05rem;background:{{ $catTheme['bg'] }};color:{{ $catTheme['text'] }};border:1px solid {{ $catTheme['border'] }};">
                            {{ mb_strtoupper(mb_substr($product->name, 0, 1)) }}
                        </div>

                        {{-- Info Produk --}}
                        <div class="flex-grow-1 min-w-0">
                            <div class="fw-semibold text-truncate text-dark">{{ $product->name }}</div>
                            <div class="d-flex flex-wrap align-items-center gap-1 mt-1">
                                <span class="badge cat-badge-pill product-category-badge"
                                      data-category-id="{{ $product->category_id }}"
                                      style="background:{{ $catTheme['bg'] }};color:{{ $catTheme['text'] }};border:1px solid {{ $catTheme['border'] }};">
                                    {{ $product->category->name ?? '—' }}
                                </span>
                                @if($product->stock <= 0)
                                    <span id="product-stock-badge-{{ $product->id }}"
                                          class="badge stock-badge stock-badge-empty">
                                        Stok Habis: 0
                                    </span>
                                @elseif($product->stock <= 5)
                                    <span id="product-stock-badge-{{ $product->id }}"
                                          class="badge stock-badge stock-badge-low">
                                        <i class="bi bi-exclamation-triangle-fill me-1"></i>Stok Menipis: {{ $product->stock }}
                                    </span>
                                @else
                                    <span id="product-stock-badge-{{ $product->id }}"
                                          class="badge stock-badge stock-badge-ok">
                                        Stok: {{ $product->stock }}
                                    </span>
                                @endif
                                <span id="stock-pending-badge-{{ $product->id }}"
                                      class="badge bg-warning text-dark pending-sync-badge d-none">
                                    Menunggu Sinkronisasi
                                </span>
                            </div>
                            <div class="price-text mt-1">Rp {{ number_format($product->price, 0, ',', '.') }}</div>
                        </div>

                        {{-- Aksi --}}
                        <div class="flex-shrink-0 d-flex flex-column gap-1 align-items-end">
                            <button type="button"
                                    id="btn-stockin-{{ $product->id }}"
                                    class="btn btn-outline-success btn-sm py-1 px-2 btn-stockin fw-semibold"
                                    data-product-id="{{ $product->id }}"
                                    data-product-name="{{ $product->name }}"
                                    data-base-stock="{{ $product->stock }}"
                                    data-product-stock="{{ $product->stock }}"
                                    data-base-history='@json($recentHistory)'
                                    data-history='@json($recentHistory)'
                                    onclick="ProductPage.openStockInModal(this)"
                                    title="Tambah Stok Masuk">
                                + Stok
                            </button>
                            <div class="d-flex gap-1">
                                <button type="button"
                                        class="btn btn-outline-warning btn-sm py-1 px-2"
                                        onclick="ProductPage.openEditProductModal(event, {{ $product->id }})"
                                        title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <form action="{{ route('products.destroy', $product) }}"
                                      method="POST"
                                      data-product-name="{{ $product->name }}"
                                      onsubmit="return ProductPage.confirmDeleteProduct(event, this)">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm py-1 px-2" title="Hapus">
                                        <i class="bi bi-trash3"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ── Modal Edit Produk ── --}}
            <div class="modal fade edit-product-modal" id="editModal{{ $product->id }}" tabindex="-1">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content rounded-4">
                        <div class="modal-header border-0 pb-0">
                            <h6 class="modal-title fw-bold">Edit Produk</h6>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <form action="{{ route('products.update', $product) }}" method="POST">
                            @csrf @method('PATCH')
                            <div class="modal-body pt-2">
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Nama Barang</label>
                                    <input type="text" name="name" class="form-control"
                                           value="{{ old('name', $product->name) }}" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Kategori</label>
                                    <select name="category_id" class="form-select edit-category-select" required>
                                        @foreach($categories as $cat)
                                            <option value="{{ $cat->id }}"
                                                {{ $product->category_id == $cat->id ? 'selected' : '' }}>
                                                {{ $cat->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="row g-2">
                                    <div class="col-7">
                                        <label class="form-label small fw-semibold">Harga (Rp)</label>
                                        <input type="number" name="price" class="form-control"
                                               value="{{ old('price', $product->price) }}" min="0" step="100" required>
                                    </div>
                                    <div class="col-5">
                                        <label class="form-label small fw-semibold">Stok</label>
                                        <input type="number"
                                               name="stock"
                                               id="edit-stock-input-{{ $product->id }}"
                                               class="form-control"
                                               value="{{ old('stock', $product->stock) }}" min="0" required>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer border-0 pt-0">
                                <button type="submit" class="btn btn-warning w-100">
                                    <i class="bi bi-check-lg me-1"></i> Simpan Perubahan
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        {{-- Pagination --}}
        <div class="mt-3 d-flex justify-content-center">
            {{ $products->links('pagination::bootstrap-5') }}
        </div>
    @endif

</div>

{{-- ══════════════ MODAL KELOLA KATEGORI ══════════════ --}}
<div class="modal fade" id="categoryModal" tabindex="-1" aria-labelledby="categoryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4">
            <div class="modal-header border-0 pb-1">
                <h6 class="modal-title fw-bold" id="categoryModalLabel">
                    <i class="bi bi-tags-fill text-primary me-2"></i>Kelola Kategori
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body pt-2">

                {{-- Alert feedback dalam modal --}}
                <div id="category-modal-alert" class="alert d-none py-2 px-3 small mb-3" role="alert"></div>

                {{-- Form Tambah Kategori Baru --}}
                <form id="form-category-add" action="{{ route('categories.store') }}" method="POST" class="mb-3">
                    @csrf
                    <label for="new-category-name" class="form-label small fw-semibold mb-1">Tambah Kategori Baru</label>
                    <div class="input-group input-group-sm">
                        <input type="text"
                               id="new-category-name"
                               name="name"
                               class="form-control"
                               placeholder="Contoh: Minuman, Snack, Sembako…"
                               maxlength="100"
                               autocomplete="off"
                               required>
                        <button type="submit" id="btn-category-add" class="btn btn-primary px-3 fw-semibold">
                            Simpan
                        </button>
                    </div>
                </form>

                {{-- Daftar Kategori --}}
                <div class="small fw-semibold text-muted mb-2">Daftar Kategori Tersimpan</div>
                <div id="category-modal-list" class="list-group list-group-flush border rounded-3 overflow-hidden">
                    {{-- Diisi via JS agar selalu sinkron --}}
                </div>

            </div>
        </div>
    </div>
</div>

{{-- ══════════════ MODAL STOK MASUK ══════════════ --}}
<div class="modal fade" id="stockInModal" tabindex="-1" aria-labelledby="stockInModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4">
            <div class="modal-header border-0 pb-1">
                <h6 class="modal-title fw-bold" id="stockInModalLabel">
                    <i class="bi bi-box-arrow-in-down text-success me-2"></i>Catat Stok Masuk
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form id="form-stock-in" method="POST">
                @csrf
                <div class="modal-body pt-2">

                    {{-- Info Produk (Read-only) --}}
                    <div class="bg-light rounded-3 p-3 mb-3">
                        <div class="small text-muted">Nama Barang</div>
                        <div class="fw-bold text-dark" id="stockin-product-name">—</div>
                        <div class="mt-1 small">
                            Stok Saat Ini:
                            <span class="badge bg-primary" id="stockin-current-stock">0</span>
                        </div>
                    </div>

                    {{-- Alert error modal --}}
                    <div id="stockin-modal-alert" class="alert alert-danger d-none py-2 px-3 small mb-3" role="alert"></div>

                    <div class="mb-3">
                        <label for="stockin-quantity" class="form-label small fw-semibold">
                            Jumlah Stok Masuk <span class="text-danger">*</span>
                        </label>
                        <input type="number"
                               id="stockin-quantity"
                               name="quantity"
                               class="form-control"
                               min="1"
                               step="1"
                               placeholder="Masukkan jumlah tambah stok (min. 1)"
                               inputmode="numeric"
                               required>
                    </div>

                    <div class="mb-3">
                        <label for="stockin-note" class="form-label small fw-semibold">
                            Catatan <span class="text-muted fw-normal">(Opsional)</span>
                        </label>
                        <input type="text"
                               id="stockin-note"
                               name="note"
                               class="form-control"
                               maxlength="255"
                               placeholder="Kulakan pasar / tambah stok"
                               autocomplete="off">
                    </div>

                    <button type="submit" id="btn-stockin-submit" class="btn btn-success w-100 fw-semibold">
                        <i class="bi bi-check-circle me-1"></i> Simpan Stok Masuk
                    </button>

                    {{-- Riwayat Stok Masuk Terakhir --}}
                    <div class="mt-3 pt-3 border-top">
                        <div class="small fw-semibold text-muted mb-2">
                            <i class="bi bi-clock-history me-1"></i>Riwayat Stok Masuk Terakhir
                        </div>
                        <div id="stockin-history-list" class="d-flex flex-column gap-1">
                            {{-- Diisi JS --}}
                        </div>
                    </div>

                </div>
            </form>
        </div>
    </div>
</div>

@endsection

@push('scripts')
@php
    $initialCategories = $categories->map(function ($c) {
        return [
            'id'             => $c->id,
            'name'           => $c->name,
            'products_count' => (int) ($c->products_count ?? 0),
            'is_pending'     => false,
        ];
    })->values();

    $storeCategoryUrl   = route('categories.store');
    $categoryBaseUrl    = url('/categories');
    $storeProductUrl    = route('products.store');
    $stockInUrlTemplate = route('products.stock-in', ['product' => '__ID__']);
@endphp

<script>
const INITIAL_CATEGORIES  = @json($initialCategories);
const STORE_CATEGORY_URL  = @json($storeCategoryUrl);
const CATEGORY_BASE_URL   = @json($categoryBaseUrl);
const STORE_PRODUCT_URL   = @json($storeProductUrl);
const STOCK_IN_TEMPLATE   = @json($stockInUrlTemplate);
</script>

<script>
const ProductPage = (() => {
    'use strict';

    const OFFLINE_EDIT_DEL_MSG = 'Sedang offline. Fitur Edit dan Hapus memerlukan koneksi internet.';
    const getCsrfToken = () => document.querySelector('meta[name="csrf-token"]')?.content || '';

    let categories = Array.isArray(INITIAL_CATEGORIES) ? [...INITIAL_CATEGORIES] : [];
    let pendingProducts = [];
    let editingCategoryId = null;
    let activeStockProductId = null;
    let stockInModalInstance = null;

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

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

    function getStockBadgeMeta(stockVal) {
        const s = Number(stockVal || 0);
        if (s <= 0) {
            return { cls: 'stock-badge-empty', html: 'Stok Habis: 0' };
        }
        if (s <= 5) {
            return { cls: 'stock-badge-low', html: `<i class="bi bi-exclamation-triangle-fill me-1"></i>Stok Menipis: ${s}` };
        }
        return { cls: 'stock-badge-ok', html: `Stok: ${s}` };
    }

    function formatRp(n) {
        return 'Rp ' + Number(n || 0).toLocaleString('id-ID', { minimumFractionDigits: 0 });
    }

    function isNetworkError(err) {
        return !navigator.onLine || (err && err.name === 'TypeError');
    }

    function showPageAlert(message, type = 'success') {
        if (typeof window.showToast === 'function') {
            window.showToast(message, type);
        }
        const alertEl = document.getElementById('dynamic-page-alert');
        const textEl  = document.getElementById('dynamic-page-alert-text');
        if (!alertEl || !textEl) return;

        alertEl.className = `alert alert-${type} py-2 small alert-dismissible fade show`;
        textEl.textContent = message;
        alertEl.classList.remove('d-none');
    }

    function showCategoryAlert(message, type = 'success') {
        const el = document.getElementById('category-modal-alert');
        if (!el) return;
        el.className = `alert alert-${type} py-2 px-3 small mb-3`;
        el.textContent = message;
        el.classList.remove('d-none');
    }

    function hideCategoryAlert() {
        document.getElementById('category-modal-alert')?.classList.add('d-none');
    }

    function showAddProductAlert(message, type = 'danger') {
        const el = document.getElementById('add-product-alert');
        if (!el) return;
        el.className = `alert alert-${type} py-2 px-3 small mb-3`;
        el.textContent = message;
        el.classList.remove('d-none');
    }

    function hideAddProductAlert() {
        document.getElementById('add-product-alert')?.classList.add('d-none');
    }

    function showStockInAlert(message) {
        const el = document.getElementById('stockin-modal-alert');
        if (!el) return;
        el.textContent = message;
        el.classList.remove('d-none');
    }

    function hideStockInAlert() {
        document.getElementById('stockin-modal-alert')?.classList.add('d-none');
    }

    // ─── KATEGORI: RENDER & SINKRONISASI DROPDOWN ────────────────────────────
    function syncCategoryDropdowns() {
        const addSelect = document.getElementById('add-category-select');
        if (addSelect) {
            const currentVal = addSelect.value;
            addSelect.innerHTML = '<option value="">-- Pilih Kategori --</option>' +
                categories.map(c => {
                    const label = c.is_pending ? `${c.name} (Menunggu Sinkronisasi)` : c.name;
                    return `<option value="${escapeHtml(c.id)}">${escapeHtml(label)}</option>`;
                }).join('');
            if (categories.some(c => String(c.id) === String(currentVal))) {
                addSelect.value = currentVal;
            }
        }

        const filterSelect = document.getElementById('filter-category-select');
        if (filterSelect) {
            const currentVal = filterSelect.value;
            filterSelect.innerHTML = '<option value="">Semua</option>' +
                categories.map(c => `<option value="${escapeHtml(c.id)}">${escapeHtml(c.name)}</option>`).join('');
            if (categories.some(c => String(c.id) === String(currentVal))) {
                filterSelect.value = currentVal;
            }
        }

        // Modal edit hanya menampilkan kategori resmi server
        const serverCats = categories.filter(c => !c.is_pending);
        document.querySelectorAll('.edit-category-select').forEach(select => {
            const currentVal = select.value;
            select.innerHTML = serverCats.map(c => `<option value="${escapeHtml(c.id)}">${escapeHtml(c.name)}</option>`).join('');
            if (serverCats.some(c => String(c.id) === String(currentVal))) {
                select.value = currentVal;
            }
        });

        document.querySelectorAll('.product-category-badge').forEach(badge => {
            const catId = badge.getAttribute('data-category-id');
            const found = categories.find(c => String(c.id) === String(catId));
            if (found) {
                badge.textContent = found.name;
            }
        });
    }

    function renderCategoryList() {
        const listEl = document.getElementById('category-modal-list');
        if (!listEl) return;

        if (categories.length === 0) {
            listEl.innerHTML = `
                <div class="list-group-item text-center text-muted small py-4">
                    Belum ada kategori tersimpan.
                </div>`;
            return;
        }

        listEl.innerHTML = categories.map(cat => {
            if (cat.is_pending || String(cat.id).startsWith('temp_cat_')) {
                return `
                <div class="list-group-item px-3 py-2 d-flex align-items-center justify-content-between gap-2 bg-warning bg-opacity-10">
                    <div class="min-w-0">
                        <div class="fw-semibold small text-truncate">${escapeHtml(cat.name)}</div>
                    </div>
                    <span class="badge bg-warning text-dark pending-sync-badge flex-shrink-0">
                        Menunggu Sinkronisasi
                    </span>
                </div>`;
            }

            if (editingCategoryId === cat.id) {
                return `
                <div class="list-group-item p-2 bg-light">
                    <form onsubmit="ProductPage.submitEditCategory(event, ${cat.id})" class="d-flex gap-2 align-items-center">
                        <input type="text"
                               id="edit-cat-input-${cat.id}"
                               class="form-control form-control-sm"
                               value="${escapeHtml(cat.name)}"
                               maxlength="100"
                               required>
                        <button type="submit" class="btn btn-warning btn-sm px-2 text-nowrap fw-semibold">Simpan</button>
                        <button type="button"
                                class="btn btn-outline-secondary btn-sm px-2"
                                onclick="ProductPage.cancelEditCategory()">Batal</button>
                    </form>
                </div>`;
            }

            return `
            <div class="list-group-item px-3 py-2 d-flex align-items-center justify-content-between gap-2">
                <div class="min-w-0">
                    <div class="fw-semibold small text-truncate">${escapeHtml(cat.name)}</div>
                    <span class="text-muted" style="font-size:.72rem;">${cat.products_count} produk</span>
                </div>
                <div class="d-flex gap-1 flex-shrink-0">
                    <button type="button"
                            class="btn btn-outline-warning btn-sm py-1 px-2"
                            onclick="ProductPage.startEditCategory(${cat.id})"
                            title="Edit Kategori">
                        <i class="bi bi-pencil"></i>
                    </button>
                    <button type="button"
                            class="btn btn-outline-danger btn-sm py-1 px-2"
                            onclick="ProductPage.deleteCategory(${cat.id})"
                            title="Hapus Kategori">
                        <i class="bi bi-trash3"></i>
                    </button>
                </div>
            </div>`;
        }).join('');
    }

    async function queueOfflineCategory(name, inputEl) {
        if (!window.IDB || typeof window.IDB.queueCategory !== 'function') {
            showCategoryAlert('Sistem offline belum siap. Silakan muat ulang halaman.', 'danger');
            return;
        }

        const duplicate = categories.find(c => c.name.toLowerCase() === name.toLowerCase());
        if (duplicate) {
            showCategoryAlert(`Kategori "${duplicate.name}" sudah ada.`, 'warning');
            return;
        }

        const queued = await window.IDB.queueCategory({ name });
        categories.push({
            id:             queued.temp_id,
            name:           queued.payload.name,
            products_count: 0,
            is_pending:     true,
        });

        if (inputEl) inputEl.value = '';
        renderCategoryList();
        syncCategoryDropdowns();

        const msg = `Sedang offline. Kategori '${name}' disimpan sementara dan akan otomatis dikirim saat online.`;
        showCategoryAlert(msg, 'warning');
        showPageAlert(msg, 'warning');
    }

    async function handleAddCategory(e) {
        e.preventDefault();
        hideCategoryAlert();

        const input = document.getElementById('new-category-name');
        const btn   = document.getElementById('btn-category-add');
        const name  = (input?.value || '').trim();
        if (!name) return;

        if (!navigator.onLine) {
            await queueOfflineCategory(name, input);
            return;
        }

        btn.disabled = true;
        btn.textContent = '…';

        try {
            const res = await fetch(STORE_CATEGORY_URL, {
                method: 'POST',
                headers: {
                    'Content-Type':     'application/json',
                    'Accept':           'application/json',
                    'X-CSRF-TOKEN':     getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ name }),
            });

            const data = await res.json();
            if (!res.ok) {
                const msg = data.errors?.name?.[0] || data.message || 'Gagal menambah kategori.';
                showCategoryAlert(msg, 'danger');
                return;
            }

            // Pertahankan item pending offline bila masih ada
            const pendingCats = categories.filter(c => c.is_pending);
            const serverCats  = (data.categories || []).map(c => ({ ...c, is_pending: false }));
            categories = [...serverCats, ...pendingCats];

            input.value = '';
            renderCategoryList();
            syncCategoryDropdowns();
            showCategoryAlert(data.message || 'Kategori berhasil ditambahkan.', 'success');
        } catch (err) {
            if (isNetworkError(err)) {
                await queueOfflineCategory(name, input);
            } else {
                showCategoryAlert('Terjadi kesalahan saat menyimpan kategori.', 'danger');
            }
        } finally {
            btn.disabled = false;
            btn.textContent = 'Simpan';
        }
    }

    function startEditCategory(id) {
        hideCategoryAlert();
        if (!navigator.onLine) {
            showCategoryAlert(OFFLINE_EDIT_DEL_MSG, 'warning');
            showPageAlert(OFFLINE_EDIT_DEL_MSG, 'warning');
            return;
        }
        editingCategoryId = id;
        renderCategoryList();
        setTimeout(() => document.getElementById(`edit-cat-input-${id}`)?.focus(), 50);
    }

    function cancelEditCategory() {
        editingCategoryId = null;
        renderCategoryList();
    }

    async function submitEditCategory(e, id) {
        e.preventDefault();
        hideCategoryAlert();

        if (!navigator.onLine) {
            showCategoryAlert(OFFLINE_EDIT_DEL_MSG, 'warning');
            showPageAlert(OFFLINE_EDIT_DEL_MSG, 'warning');
            return;
        }

        const input = document.getElementById(`edit-cat-input-${id}`);
        const name  = (input?.value || '').trim();
        if (!name) return;

        try {
            const res = await fetch(`${CATEGORY_BASE_URL}/${id}`, {
                method: 'PATCH',
                headers: {
                    'Content-Type':     'application/json',
                    'Accept':           'application/json',
                    'X-CSRF-TOKEN':     getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ name }),
            });

            const data = await res.json();
            if (!res.ok) {
                const msg = data.errors?.name?.[0] || data.message || 'Gagal memperbarui kategori.';
                showCategoryAlert(msg, 'danger');
                return;
            }

            const pendingCats = categories.filter(c => c.is_pending);
            const serverCats  = (data.categories || []).map(c => ({ ...c, is_pending: false }));
            categories = [...serverCats, ...pendingCats];

            editingCategoryId = null;
            renderCategoryList();
            syncCategoryDropdowns();
            showCategoryAlert(data.message || 'Kategori berhasil diperbarui.', 'success');
        } catch (err) {
            showCategoryAlert(isNetworkError(err) ? OFFLINE_EDIT_DEL_MSG : 'Gagal memperbarui kategori.', 'danger');
        }
    }

    async function deleteCategory(id) {
        hideCategoryAlert();
        if (!navigator.onLine) {
            showCategoryAlert(OFFLINE_EDIT_DEL_MSG, 'warning');
            showPageAlert(OFFLINE_EDIT_DEL_MSG, 'warning');
            return;
        }

        const target = categories.find(c => Number(c.id) === Number(id));
        const name = target ? target.name : 'kategori ini';
        if (!confirm(`Hapus kategori "${name}"?`)) return;

        try {
            const res = await fetch(`${CATEGORY_BASE_URL}/${id}`, {
                method: 'DELETE',
                headers: {
                    'Accept':           'application/json',
                    'X-CSRF-TOKEN':     getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            const data = await res.json();
            if (!res.ok) {
                showCategoryAlert(data.message || 'Kategori tidak dapat dihapus.', 'danger');
                return;
            }

            const pendingCats = categories.filter(c => c.is_pending);
            const serverCats  = (data.categories || []).map(c => ({ ...c, is_pending: false }));
            categories = [...serverCats, ...pendingCats];

            if (editingCategoryId === id) editingCategoryId = null;
            renderCategoryList();
            syncCategoryDropdowns();
            showCategoryAlert(data.message || 'Kategori berhasil dihapus.', 'success');
        } catch (err) {
            showCategoryAlert(isNetworkError(err) ? OFFLINE_EDIT_DEL_MSG : 'Gagal menghapus kategori.', 'danger');
        }
    }

    // ─── PRODUK OFFLINE: RENDER KARTU PENDING & TAMBAH PRODUK ─────────────────
    function renderPendingProducts() {
        const container = document.getElementById('pending-products-container');
        if (!container) return;

        const emptyState = document.getElementById('empty-products-state');
        if (pendingProducts.length > 0 && emptyState) {
            emptyState.classList.add('d-none');
        }

        container.innerHTML = pendingProducts.map(prod => {
            const stockMeta     = getStockBadgeMeta(prod.stock);
            const catTheme      = getCategoryTheme(prod.category_id, prod.category_name);
            const initialChar   = escapeHtml((prod.name || 'P').charAt(0).toUpperCase());
            const historyJson   = escapeHtml(JSON.stringify(prod.history || []));

            return `
            <div id="product-card-${escapeHtml(prod.temp_id)}"
                 class="card product-card shadow-sm ${Number(prod.stock) <= 0 ? 'product-card-empty' : 'border border-warning border-opacity-50'}">
                <div class="card-body py-2 px-3">
                    <div class="d-flex align-items-start gap-2">
                        <div class="flex-shrink-0 rounded-3 d-flex align-items-center justify-content-center fw-bold mt-1"
                             style="width:44px;height:44px;font-size:1.05rem;background:${catTheme.bg};color:${catTheme.text};border:1px solid ${catTheme.border};">
                            ${initialChar}
                        </div>
                        <div class="flex-grow-1 min-w-0">
                            <div class="fw-semibold text-truncate text-dark">${escapeHtml(prod.name)}</div>
                            <div class="d-flex flex-wrap align-items-center gap-1 mt-1">
                                <span class="badge cat-badge-pill product-category-badge"
                                      data-category-id="${escapeHtml(prod.category_id)}"
                                      style="background:${catTheme.bg};color:${catTheme.text};border:1px solid ${catTheme.border};">
                                    ${escapeHtml(prod.category_name || '—')}
                                </span>
                                <span id="product-stock-badge-${escapeHtml(prod.temp_id)}"
                                      class="badge stock-badge ${stockMeta.cls}">
                                    ${stockMeta.html}
                                </span>
                                <span id="stock-pending-badge-${escapeHtml(prod.temp_id)}"
                                      class="badge bg-warning text-dark pending-sync-badge">
                                    Menunggu Sinkronisasi
                                </span>
                            </div>
                            <div class="price-text mt-1">${formatRp(prod.price)}</div>
                        </div>
                        <div class="flex-shrink-0 d-flex flex-column gap-1 align-items-end">
                            <button type="button"
                                    id="btn-stockin-${escapeHtml(prod.temp_id)}"
                                    class="btn btn-outline-success btn-sm py-1 px-2 btn-stockin fw-semibold"
                                    data-product-id="${escapeHtml(prod.temp_id)}"
                                    data-product-name="${escapeHtml(prod.name)}"
                                    data-base-stock="${Number(prod.stock)}"
                                    data-product-stock="${Number(prod.stock)}"
                                    data-history="${historyJson}"
                                    onclick="ProductPage.openStockInModal(this)"
                                    title="Tambah Stok Masuk">
                                + Stok
                            </button>
                            <div class="d-flex gap-1">
                                <button type="button"
                                        class="btn btn-outline-warning btn-sm py-1 px-2 opacity-50"
                                        onclick="ProductPage.warnOfflineEditDelete()"
                                        title="Edit (Perlu Koneksi Internet)">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <button type="button"
                                        class="btn btn-outline-danger btn-sm py-1 px-2 opacity-50"
                                        onclick="ProductPage.warnOfflineEditDelete()"
                                        title="Hapus (Perlu Koneksi Internet)">
                                    <i class="bi bi-trash3"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>`;
        }).join('');
    }

    async function queueOfflineProduct(payload) {
        if (!window.IDB || typeof window.IDB.queueProduct !== 'function') {
            showAddProductAlert('Sistem offline belum siap. Silakan muat ulang halaman.');
            return;
        }

        const catObj = categories.find(c => String(c.id) === String(payload.category_id));
        const categoryName = catObj ? catObj.name : '—';

        const queued = await window.IDB.queueProduct({
            ...payload,
            category_name: categoryName,
        });

        pendingProducts.unshift({
            temp_id:       queued.temp_id,
            name:          queued.payload.name,
            category_id:   queued.payload.category_id,
            category_name: queued.payload.category_name,
            price:         queued.payload.price,
            stock:         queued.payload.stock,
            history:       [],
        });

        renderPendingProducts();

        // Reset dan tutup form tambah produk
        document.getElementById('form-product-add')?.reset();
        const collapseEl = document.getElementById('formTambah');
        if (collapseEl) {
            bootstrap.Collapse.getOrCreateInstance(collapseEl).hide();
        }

        showPageAlert(
            `Sedang offline. Produk '${queued.payload.name}' disimpan sementara dan akan otomatis dikirim saat online.`,
            'warning'
        );
    }

    async function handleAddProductSubmit(e) {
        e.preventDefault();
        hideAddProductAlert();

        const nameInput  = document.getElementById('add-product-name');
        const catSelect  = document.getElementById('add-category-select');
        const priceInput = document.getElementById('add-product-price');
        const stockInput = document.getElementById('add-product-stock');
        const btn        = document.getElementById('btn-product-add');

        const payload = {
            name:        (nameInput?.value || '').trim(),
            category_id: catSelect?.value || '',
            price:       Number(priceInput?.value || 0),
            stock:       parseInt(stockInput?.value || '0', 10),
        };

        if (!payload.name) {
            showAddProductAlert('Nama barang wajib diisi.');
            return;
        }
        if (!payload.category_id) {
            showAddProductAlert('Pilih kategori terlebih dahulu.');
            return;
        }
        if (isNaN(payload.price) || payload.price < 0) {
            showAddProductAlert('Harga harus berupa angka minimal 0.');
            return;
        }
        if (isNaN(payload.stock) || payload.stock < 0) {
            showAddProductAlert('Stok awal harus berupa bilangan bulat minimal 0.');
            return;
        }

        // Jika offline atau memakai kategori sementara (temp_cat_), langsung antrekan offline
        if (!navigator.onLine || String(payload.category_id).startsWith('temp_cat_')) {
            await queueOfflineProduct(payload);
            return;
        }

        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Menyimpan…';

        try {
            const res = await fetch(STORE_PRODUCT_URL, {
                method: 'POST',
                headers: {
                    'Content-Type':     'application/json',
                    'Accept':           'application/json',
                    'X-CSRF-TOKEN':     getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify(payload),
            });

            const data = await res.json();
            if (!res.ok) {
                const firstError = data.errors ? Object.values(data.errors)[0]?.[0] : null;
                showAddProductAlert(firstError || data.message || 'Gagal menyimpan produk.');
                return;
            }

            if (window.IDB && typeof window.IDB.fetchAndSyncProducts === 'function') {
                await window.IDB.fetchAndSyncProducts().catch(() => {});
            }

            showPageAlert(data.message || `Produk "${payload.name}" berhasil ditambahkan.`, 'success');
            setTimeout(() => window.location.reload(), 600);
        } catch (err) {
            if (isNetworkError(err)) {
                await queueOfflineProduct(payload);
            } else {
                showAddProductAlert('Terjadi kesalahan saat menyimpan produk.');
            }
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-plus-circle me-1"></i> Simpan Produk';
        }
    }

    // ─── PEMBATASAN EDIT & HAPUS PRODUK SAAT OFFLINE ─────────────────────────
    function warnOfflineEditDelete() {
        showPageAlert(OFFLINE_EDIT_DEL_MSG, 'warning');
    }

    function openEditProductModal(event, productId) {
        if (!navigator.onLine) {
            if (event) {
                event.preventDefault();
                event.stopPropagation();
            }
            showPageAlert(OFFLINE_EDIT_DEL_MSG, 'warning');
            return false;
        }

        const modalEl = document.getElementById(`editModal${productId}`);
        if (modalEl) {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
        return true;
    }

    function confirmDeleteProduct(event, formEl) {
        if (!navigator.onLine) {
            if (event) event.preventDefault();
            showPageAlert(OFFLINE_EDIT_DEL_MSG, 'warning');
            return false;
        }

        const name = formEl?.dataset?.productName || 'produk ini';
        if (!confirm(`Hapus produk « ${name} »?`)) {
            if (event) event.preventDefault();
            return false;
        }
        return true;
    }

    // ─── STOK MASUK: MODAL & SUBMIT ──────────────────────────────────────────
    function renderStockInHistory(history) {
        const container = document.getElementById('stockin-history-list');
        if (!container) return;

        if (!Array.isArray(history) || history.length === 0) {
            container.innerHTML = `<div class="text-muted small">Belum ada riwayat stok masuk.</div>`;
            return;
        }

        container.innerHTML = history.map(item => `
            <div class="d-flex justify-content-between align-items-start bg-light rounded-2 px-2 py-1 history-item">
                <div class="min-w-0 me-2">
                    <div class="text-dark fw-medium text-truncate">
                        ${escapeHtml(item.note || 'Tambah stok')}
                        ${item.pending ? '<span class="badge bg-warning text-dark ms-1" style="font-size:.62rem;">Offline</span>' : ''}
                    </div>
                    <div class="text-muted" style="font-size:.68rem;">${escapeHtml(item.created_at)}</div>
                </div>
                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 flex-shrink-0">
                    +${Number(item.quantity)}
                </span>
            </div>
        `).join('');
    }

    function openStockInModal(btn) {
        hideStockInAlert();

        const productId    = btn.getAttribute('data-product-id');
        const productName  = btn.getAttribute('data-product-name');
        const currentStock = btn.getAttribute('data-product-stock');
        let history = [];

        try {
            history = JSON.parse(btn.getAttribute('data-history') || '[]');
        } catch {
            history = [];
        }

        activeStockProductId = productId;
        document.getElementById('stockin-product-name').textContent  = productName;
        document.getElementById('stockin-current-stock').textContent = currentStock;
        document.getElementById('stockin-quantity').value            = '';
        document.getElementById('stockin-note').value                = '';
        document.getElementById('form-stock-in').action              = STOCK_IN_TEMPLATE.replace('__ID__', productId);

        renderStockInHistory(history);

        if (!stockInModalInstance) {
            stockInModalInstance = new bootstrap.Modal(document.getElementById('stockInModal'));
        }
        stockInModalInstance.show();

        setTimeout(() => document.getElementById('stockin-quantity')?.focus(), 350);
    }

    function updateProductStockUI(productId, newStock, recentHistory, isPending = false) {
        const badge = document.getElementById(`product-stock-badge-${productId}`);
        if (badge) {
            const meta = getStockBadgeMeta(newStock);
            badge.innerHTML = meta.html;
            badge.className = 'badge stock-badge ' + meta.cls;
        }

        const card = document.getElementById(`product-card-${productId}`);
        if (card) {
            if (Number(newStock) <= 0) {
                card.classList.add('product-card-empty');
            } else {
                card.classList.remove('product-card-empty');
            }
        }

        const pendingBadge = document.getElementById(`stock-pending-badge-${productId}`);
        if (pendingBadge) {
            if (isPending) {
                pendingBadge.classList.remove('d-none');
            } else {
                pendingBadge.classList.add('d-none');
            }
        }

        const btn = document.getElementById(`btn-stockin-${productId}`);
        if (btn) {
            btn.setAttribute('data-product-stock', newStock);
            if (Array.isArray(recentHistory)) {
                btn.setAttribute('data-history', JSON.stringify(recentHistory));
            }
        }

        const pendingProd = pendingProducts.find(p => String(p.temp_id) === String(productId));
        if (pendingProd) {
            pendingProd.stock = newStock;
            if (Array.isArray(recentHistory)) pendingProd.history = recentHistory;
        }

        const editStockInput = document.getElementById(`edit-stock-input-${productId}`);
        if (editStockInput) {
            editStockInput.value = newStock;
        }
    }

    async function queueOfflineStockIn(productId, quantity, note) {
        if (!window.IDB || typeof window.IDB.queueStockIn !== 'function') {
            showStockInAlert('Sistem offline belum siap. Silakan muat ulang halaman.');
            return;
        }

        await window.IDB.queueStockIn({
            product_id: String(productId).startsWith('temp_prod_') ? productId : Number(productId),
            quantity,
            note: note || null,
        });

        const btn = document.getElementById(`btn-stockin-${productId}`);
        const currentStock = parseInt(btn?.getAttribute('data-product-stock') || '0', 10);
        const newStock     = currentStock + quantity;

        let history = [];
        try {
            history = JSON.parse(btn?.getAttribute('data-history') || '[]');
        } catch {
            history = [];
        }

        const nowLabel = new Date().toLocaleDateString('id-ID', {
            day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit',
        });

        history = [{
            quantity,
            note: note || 'Tambah stok',
            created_at: nowLabel,
            pending: true,
        }, ...history].slice(0, 5);

        updateProductStockUI(productId, newStock, history, true);
        stockInModalInstance?.hide();

        showPageAlert(
            `Sedang offline. Penambahan stok +${quantity} disimpan sementara dan akan otomatis dikirim saat online.`,
            'warning'
        );
    }

    async function handleStockInSubmit(e) {
        e.preventDefault();
        hideStockInAlert();

        if (!activeStockProductId) return;

        const qtyInput  = document.getElementById('stockin-quantity');
        const noteInput = document.getElementById('stockin-note');
        const submitBtn = document.getElementById('btn-stockin-submit');

        const quantity = parseInt(qtyInput?.value || '0', 10);
        const note     = (noteInput?.value || '').trim();

        if (!quantity || quantity < 1) {
            showStockInAlert('Jumlah stok masuk minimal 1.');
            return;
        }

        // Jika offline atau produk masih ber-ID sementara (temp_prod_), simpan ke antrean offline
        if (!navigator.onLine || String(activeStockProductId).startsWith('temp_prod_')) {
            await queueOfflineStockIn(activeStockProductId, quantity, note);
            return;
        }

        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Menyimpan…';

        try {
            const url = STOCK_IN_TEMPLATE.replace('__ID__', activeStockProductId);
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type':     'application/json',
                    'Accept':           'application/json',
                    'X-CSRF-TOKEN':     getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ quantity, note: note || null }),
            });

            const data = await res.json();
            if (!res.ok) {
                const msg = data.errors?.quantity?.[0] || data.errors?.note?.[0] || data.message || 'Gagal mencatat stok masuk.';
                showStockInAlert(msg);
                return;
            }

            updateProductStockUI(data.product_id, data.new_stock, data.recent_history, false);
            stockInModalInstance?.hide();
            showPageAlert(data.message || 'Stok masuk berhasil dicatat.', 'success');

            if (navigator.onLine && window.IDB && typeof window.IDB.fetchAndSyncProducts === 'function') {
                window.IDB.fetchAndSyncProducts().catch(() => {});
            }
        } catch (err) {
            if (isNetworkError(err)) {
                await queueOfflineStockIn(activeStockProductId, quantity, note);
            } else {
                showStockInAlert('Terjadi kesalahan saat menyimpan stok masuk.');
            }
        } finally {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="bi bi-check-circle me-1"></i> Simpan Stok Masuk';
        }
    }

    // ─── RESTORE ANTREAN OFFLINE SAAT HALAMAN DIMUAT ─────────────────────────
    async function restorePendingOfflineItems() {
        if (!window.IDB || typeof window.IDB.getPendingQueueByType !== 'function') return;

        try {
            // 1. Kategori pending
            const pendingCats = await window.IDB.getPendingQueueByType('CREATE_CATEGORY');
            for (const item of pendingCats) {
                if (!categories.some(c => String(c.id) === String(item.temp_id))) {
                    categories.push({
                        id:             item.temp_id,
                        name:           item.payload?.name || 'Kategori Baru',
                        products_count: 0,
                        is_pending:     true,
                    });
                }
            }
            renderCategoryList();
            syncCategoryDropdowns();

            // 2. Produk pending
            const queuedProducts = await window.IDB.getPendingQueueByType('CREATE_PRODUCT');
            pendingProducts = queuedProducts.map(item => ({
                temp_id:       item.temp_id,
                name:          item.payload?.name || 'Produk Baru',
                category_id:   item.payload?.category_id,
                category_name: item.payload?.category_name || '—',
                price:         Number(item.payload?.price || 0),
                stock:         Number(item.payload?.stock || 0),
                history:       [],
            }));

            // 3. Stok masuk pending (diterapkan ke produk server maupun produk pending)
            const queuedStockIns = await window.IDB.getPendingQueueByType('STOCK_IN');
            const stockSumMap = {};
            const stockHistMap = {};

            for (const item of queuedStockIns) {
                const pid = String(item.payload?.product_id);
                const qty = Number(item.payload?.quantity || 0);
                stockSumMap[pid] = (stockSumMap[pid] || 0) + qty;

                if (!stockHistMap[pid]) stockHistMap[pid] = [];
                stockHistMap[pid].unshift({
                    quantity:   qty,
                    note:       item.payload?.note || 'Tambah stok',
                    created_at: new Date(item.created_at).toLocaleDateString('id-ID', {
                        day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit',
                    }),
                    pending: true,
                });
            }

            // Terapkan stok masuk tertunda ke pendingProducts
            pendingProducts.forEach(p => {
                const pid = String(p.temp_id);
                if (stockSumMap[pid]) {
                    p.stock += stockSumMap[pid];
                    p.history = [...(stockHistMap[pid] || []), ...p.history].slice(0, 5);
                }
            });
            renderPendingProducts();

            // Terapkan stok masuk tertunda ke kartu produk dari server
            Object.keys(stockSumMap).forEach(pid => {
                if (pid.startsWith('temp_prod_')) return;
                const btn = document.getElementById(`btn-stockin-${pid}`);
                if (!btn) return;

                const baseStock = parseInt(btn.getAttribute('data-base-stock') || '0', 10);
                let baseHistory = [];
                try {
                    baseHistory = JSON.parse(btn.getAttribute('data-base-history') || '[]');
                } catch {
                    baseHistory = [];
                }

                const mergedHistory = [...(stockHistMap[pid] || []), ...baseHistory].slice(0, 5);
                updateProductStockUI(pid, baseStock + stockSumMap[pid], mergedHistory, true);
            });
        } catch (err) {
            console.warn('[Products] Gagal memuat antrean offline dari IDB:', err);
        }
    }

    // ─── INIT ────────────────────────────────────────────────────────────────
    function init() {
        renderCategoryList();
        syncCategoryDropdowns();

        document.getElementById('form-category-add')?.addEventListener('submit', handleAddCategory);
        document.getElementById('form-product-add')?.addEventListener('submit', handleAddProductSubmit);
        document.getElementById('form-stock-in')?.addEventListener('submit', handleStockInSubmit);

        const categoryModalEl = document.getElementById('categoryModal');
        categoryModalEl?.addEventListener('show.bs.modal', () => {
            hideCategoryAlert();
            editingCategoryId = null;
            renderCategoryList();
        });

        restorePendingOfflineItems();

        // Reload otomatis saat antrean kategori/produk/stok masuk selesai disinkronkan
        window.addEventListener('toko-sync-complete', (e) => {
            if (e?.detail?.product_module_synced) {
                showPageAlert('✅ Data offline kategori/produk berhasil disinkronkan. Memuat ulang halaman…', 'success');
                setTimeout(() => window.location.reload(), 1200);
            }
        });
    }

    return {
        init,
        startEditCategory,
        cancelEditCategory,
        submitEditCategory,
        deleteCategory,
        openEditProductModal,
        confirmDeleteProduct,
        warnOfflineEditDelete,
        openStockInModal,
    };
})();

window.ProductPage = ProductPage;
document.addEventListener('DOMContentLoaded', () => ProductPage.init());
</script>
@endpush
