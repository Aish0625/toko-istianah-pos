@extends('layouts.app')

@section('title', 'Beranda')

@push('styles')
<style>
    .welcome-card {
        background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
        border: 1px solid #bfdbfe !important;
        border-radius: 16px;
    }
    .welcome-title {
        font-size: 1.05rem;
        font-weight: 800;
        color: #1e3a8a;
        line-height: 1.3;
    }
    .welcome-sub {
        font-size: .78rem;
        color: #3b5998;
    }
    .summary-card {
        border: 1px solid rgba(15, 23, 42, .07) !important;
        border-radius: 16px;
        background: #ffffff;
        transition: transform .15s ease;
    }
    .stat-icon {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
        flex-shrink: 0;
    }
    .stat-icon-blue   { background: #dbeafe; color: #1d4ed8; }
    .stat-icon-green  { background: #d1fae5; color: #047857; }
    .stat-icon-purple { background: #ede9fe; color: #6d28d9; }
    .stat-icon-amber  { background: #fef3c7; color: #b45309; }
    .summary-label {
        font-size: .74rem;
        color: #64748b;
        font-weight: 600;
    }
    .summary-value {
        font-size: 1.18rem;
        font-weight: 800;
        line-height: 1.25;
        color: #0f172a;
    }
    .section-heading {
        font-size: .92rem;
        font-weight: 700;
        color: #1e293b;
    }
    .stock-badge {
        font-size: .7rem;
        font-weight: 600;
        padding: 4px 9px;
        border-radius: 20px;
    }
    .stock-badge-empty {
        background: #fee2e2;
        color: #b91c1c;
        border: 1px solid #fecaca;
    }
    .stock-badge-low {
        background: #fef3c7;
        color: #b45309;
        border: 1px solid #fde68a;
    }
    .tx-code {
        font-family: monospace;
        font-size: .74rem;
        color: #475569;
        background: #f1f5f9;
        padding: 2px 6px;
        border-radius: 6px;
    }
</style>
@endpush

@section('content')

<div class="pb-5">

    {{-- ── a. Banner Antrean Sinkronisasi (Kondisional / Default Tersembunyi) ── --}}
    <div id="sync-queue-banner"
         class="alert alert-warning d-none py-2 px-3 small rounded-3 mb-3 shadow-sm border-0"
         role="alert">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-cloud-arrow-up-fill fs-5 text-warning"></i>
            <div>
                Ada <strong id="sync-queue-count">0</strong> transaksi offline menunggu sinkronisasi ke server.
            </div>
        </div>
    </div>

    {{-- ── Kartu Sambutan ── --}}
    <div class="card welcome-card rounded-4 shadow-sm mb-3">
        <div class="card-body p-3">
            <div class="d-flex align-items-start justify-content-between gap-2">
                <div>
                    <h1 class="welcome-title mb-1">Selamat Berjualan, Warung Mba Ana</h1>
                    <div class="welcome-sub">
                        <i class="bi bi-shop me-1"></i>Toko Istianah &bull; Est. 1995
                    </div>
                    <div class="welcome-sub mt-1">
                        <i class="bi bi-calendar3 me-1"></i>{{ $tanggalHariIni }}
                    </div>
                </div>
            </div>

            <div class="row g-2 mt-2">
                <div class="col-6">
                    <a href="{{ route('pos.index') }}"
                       class="btn btn-primary w-100 rounded-3 py-2 fw-semibold small shadow-sm">
                        + Transaksi Kasir
                    </a>
                </div>
                <div class="col-6">
                    <a href="{{ route('products.index') }}"
                       class="btn btn-outline-primary bg-white w-100 rounded-3 py-2 fw-semibold small">
                        + Stok Barang
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- ── b. Ringkasan Statistik Hari Ini ── --}}
    <div class="d-flex align-items-center justify-content-between mb-2">
        <h2 class="section-heading mb-0">
            <i class="bi bi-bar-chart-line-fill text-primary me-1"></i> Ringkasan Hari Ini
        </h2>
    </div>

    <div class="row g-2 mb-4">
        {{-- Omzet Hari Ini --}}
        <div class="col-6">
            <div class="card summary-card rounded-4 shadow-sm h-100">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                        <span class="summary-label">Omzet Hari Ini</span>
                        <span class="stat-icon stat-icon-blue">
                            <i class="bi bi-cash-stack"></i>
                        </span>
                    </div>
                    <div class="summary-value text-primary text-truncate">
                        Rp {{ number_format($omzetHariIni, 0, ',', '.') }}
                    </div>
                </div>
            </div>
        </div>

        {{-- Jumlah Transaksi --}}
        <div class="col-6">
            <div class="card summary-card rounded-4 shadow-sm h-100">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                        <span class="summary-label">Jumlah Transaksi</span>
                        <span class="stat-icon stat-icon-green">
                            <i class="bi bi-receipt"></i>
                        </span>
                    </div>
                    <div class="summary-value">
                        {{ $jumlahTransaksiHariIni }}
                    </div>
                </div>
            </div>
        </div>

        {{-- Total Produk --}}
        <div class="col-6">
            <div class="card summary-card rounded-4 shadow-sm h-100">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                        <span class="summary-label">Total Produk</span>
                        <span class="stat-icon stat-icon-purple">
                            <i class="bi bi-box-seam"></i>
                        </span>
                    </div>
                    <div class="summary-value">
                        {{ $totalProduk ?? 0 }}
                    </div>
                </div>
            </div>
        </div>

        {{-- Stok Menipis --}}
        <div class="col-6">
            <div class="card summary-card rounded-4 shadow-sm h-100">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                        <span class="summary-label">Stok Menipis</span>
                        <span class="stat-icon stat-icon-amber">
                            <i class="bi bi-exclamation-triangle"></i>
                        </span>
                    </div>
                    <div class="summary-value {{ $stokMenipis->isNotEmpty() ? 'text-danger' : '' }}">
                        {{ $stokMenipis->count() }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── c. Peringatan Stok Menipis ── --}}
    <div class="d-flex align-items-center justify-content-between mb-2">
        <h2 class="section-heading mb-0">
            <i class="bi bi-exclamation-triangle-fill text-warning me-1"></i> Stok Menipis
        </h2>
        @if($stokMenipis->isNotEmpty())
            <span class="badge bg-danger rounded-pill">{{ $stokMenipis->count() }}</span>
        @endif
    </div>

    <div class="mb-4">
        @if($stokMenipis->isEmpty())
            <div class="card rounded-3 shadow-sm border border-success border-opacity-25">
                <div class="card-body py-3 px-3 d-flex align-items-center gap-2 text-success">
                    <i class="bi bi-check-circle-fill fs-5"></i>
                    <span class="small fw-medium mb-0">Semua stok barang dalam kondisi aman.</span>
                </div>
            </div>
        @else
            <div class="d-flex flex-column gap-2">
                @foreach($stokMenipis as $product)
                    <div class="card rounded-3 shadow-sm border {{ $product->stock <= 0 ? 'border-danger border-opacity-25' : 'border-warning border-opacity-25' }}">
                        <div class="card-body px-3 py-2 d-flex align-items-center justify-content-between gap-2">
                            <div class="min-w-0">
                                <div class="fw-semibold small text-dark text-truncate">{{ $product->name }}</div>
                                <div class="text-muted" style="font-size: .74rem;">
                                    {{ $product->category?->name ?? 'Tanpa Kategori' }}
                                </div>
                            </div>
                            @if($product->stock <= 0)
                                <span class="badge stock-badge stock-badge-empty flex-shrink-0">
                                    Stok Habis: 0
                                </span>
                            @else
                                <span class="badge stock-badge stock-badge-low flex-shrink-0">
                                    <i class="bi bi-exclamation-triangle-fill me-1"></i>Stok Menipis: {{ $product->stock }}
                                </span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- ── d. Transaksi Terakhir ── --}}
    <div class="d-flex align-items-center justify-content-between mb-2">
        <h2 class="section-heading mb-0">
            <i class="bi bi-clock-history text-primary me-1"></i> Transaksi Terakhir
        </h2>
        <a href="{{ route('transactions.index') }}" class="btn btn-link btn-sm text-decoration-none p-0 fw-semibold">
            Lihat Semua <i class="bi bi-chevron-right small"></i>
        </a>
    </div>

    <div class="d-flex flex-column gap-2">
        @forelse($transaksiTerakhir as $tx)
            @php
                $totalItem = $tx->transactionDetails->sum('quantity');
                $ringkasanItem = $tx->transactionDetails
                    ->take(2)
                    ->map(fn ($d) => ($d->product?->name ?? 'Produk #' . $d->product_id) . ' ×' . $d->quantity)
                    ->implode(', ');
                if ($tx->transactionDetails->count() > 2) {
                    $ringkasanItem .= ', +' . ($tx->transactionDetails->count() - 2) . ' lainnya';
                }
            @endphp
            <div class="card rounded-3 shadow-sm border border-light-subtle">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="tx-code">#TRX-{{ strtoupper(substr($tx->id, 0, 8)) }}</span>
                        <span class="small text-muted">
                            <i class="bi bi-clock me-1"></i>{{ $tx->created_at ? $tx->created_at->format('H:i') : '—' }}
                        </span>
                    </div>
                    <div class="d-flex justify-content-between align-items-end gap-2">
                        <div class="min-w-0">
                            <div class="small fw-medium text-dark text-truncate">
                                {{ $ringkasanItem ?: '—' }}
                            </div>
                            <div class="text-muted" style="font-size: .74rem;">
                                {{ $totalItem }} item
                            </div>
                        </div>
                        <div class="fw-bold text-primary text-nowrap">
                            Rp {{ number_format($tx->total_price, 0, ',', '.') }}
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="card rounded-3 shadow-sm">
                <div class="card-body py-4 text-center text-muted">
                    <i class="bi bi-receipt d-block mb-1" style="font-size: 1.75rem; opacity: .4;"></i>
                    <span class="small">Belum ada transaksi hari ini.</span>
                </div>
            </div>
        @endforelse
    </div>

</div>

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const banner  = document.getElementById('sync-queue-banner');
    const countEl = document.getElementById('sync-queue-count');

    async function updateSyncBanner() {
        if (!banner || !countEl) return;

        try {
            if (window.IDB && typeof window.IDB.getSyncQueue === 'function') {
                const queue = await window.IDB.getSyncQueue();
                if (Array.isArray(queue) && queue.length > 0) {
                    countEl.textContent = queue.length;
                    banner.classList.remove('d-none');
                } else {
                    banner.classList.add('d-none');
                }
            }
        } catch (err) {
            // Biarkan banner tetap tersembunyi tanpa mengganggu halaman
        }
    }

    updateSyncBanner();

    // Perbarui status banner jika koneksi kembali online dan antrean disinkronkan
    window.addEventListener('online', () => {
        setTimeout(updateSyncBanner, 1500);
    });
});
</script>
@endpush
