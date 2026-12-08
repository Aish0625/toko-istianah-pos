@extends('layouts.app')

@section('title', 'Riwayat Transaksi')

@push('styles')
<style>
    .tx-card {
        border-radius: 16px;
        border: 1px solid rgba(15, 23, 42, .08) !important;
        transition: transform .15s ease, box-shadow .15s ease;
    }
    .tx-card-pending {
        border: 1px solid #fcd34d !important;
        background: #fffdf5;
    }
    .tx-card:active {
        transform: scale(.99);
    }
    .tx-receipt-pill {
        font-family: monospace;
        font-size: .74rem;
        font-weight: 700;
        color: #1e3a8a;
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        padding: 2px 7px;
        border-radius: 6px;
        display: inline-block;
    }
    .tx-time {
        font-size: .76rem;
        color: #64748b;
        margin-top: 3px;
    }
    .tx-item-row {
        font-size: .82rem;
        padding: 3px 0;
    }
    .tx-badge {
        font-size: .68rem;
        padding: 4px 9px;
        border-radius: 20px;
        font-weight: 600;
        white-space: nowrap;
    }
    .tx-badge-synced {
        background: #d1fae5;
        color: #047857;
        border: 1px solid #a7f3d0;
    }
    .tx-badge-pending {
        background: #fef3c7;
        color: #b45309;
        border: 1px solid #fde68a;
    }
</style>
@endpush

@section('content')

<div class="pb-5">

    {{-- ── Header ── --}}
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h1 class="page-title mb-0">
            <i class="bi bi-receipt-cutoff text-primary me-2"></i>Riwayat Transaksi
        </h1>
        <a href="{{ route('pos.index') }}" class="btn btn-outline-primary btn-sm rounded-pill px-3">
            <i class="bi bi-plus-circle me-1"></i> Transaksi Baru
        </a>
    </div>

    {{-- ── Banner Mode Offline ── --}}
    <div id="offline-banner" class="alert alert-warning py-2 px-3 small rounded-3 mb-3 d-none" role="alert">
        <div class="d-flex align-items-center">
            <i class="bi bi-wifi-off fs-5 me-2 text-warning"></i>
            <div>
                <strong>Mode Offline:</strong> Menampilkan riwayat transaksi yang tersimpan di perangkat.
            </div>
        </div>
    </div>

    {{-- ── Kontainer Antrean Offline (sync_queue) ── --}}
    <div id="sync-queue-container" class="d-flex flex-column gap-2 mb-2"></div>

    {{-- ── Kontainer Riwayat Transaksi Utama ── --}}
    <div id="transactions-list-container" class="d-flex flex-column gap-2">
        @if(isset($transactions) && $transactions->count() > 0)
            @foreach($transactions as $tx)
                <div class="card tx-card rounded-4 shadow-sm">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <div class="min-w-0">
                                <span class="tx-receipt-pill">#TRX-{{ strtoupper(substr($tx->id, 0, 8)) }}</span>
                                <div class="tx-time">
                                    <i class="bi bi-clock me-1"></i>{{ $tx->created_at ? $tx->created_at->translatedFormat('d M Y, H:i') : '—' }}
                                </div>
                            </div>
                            <span class="tx-badge tx-badge-synced flex-shrink-0">
                                <i class="bi bi-cloud-check me-1"></i>Tersinkronisasi
                            </span>
                        </div>

                        {{-- Rincian barang --}}
                        <div class="bg-light rounded-3 p-2 my-2">
                            @foreach($tx->transactionDetails as $detail)
                                <div class="d-flex justify-content-between tx-item-row">
                                    <span class="text-truncate me-2">
                                        {{ $detail->product?->name ?? 'Produk #' . $detail->product_id }}
                                        <span class="text-muted">×{{ $detail->quantity }}</span>
                                    </span>
                                    <span class="fw-semibold text-nowrap">
                                        Rp {{ number_format($detail->subtotal_price, 0, ',', '.') }}
                                    </span>
                                </div>
                            @endforeach
                        </div>

                        {{-- Total belanja & tombol cetak ulang --}}
                        <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top border-light-subtle gap-2">
                            <div>
                                <div class="text-muted" style="font-size: .72rem;">Total Belanja</div>
                                <div class="fw-bold text-primary fs-6">
                                    Rp {{ number_format($tx->total_price, 0, ',', '.') }}
                                </div>
                            </div>
                            <button type="button"
                                    class="btn btn-sm btn-outline-primary rounded-3 px-3 fw-semibold"
                                    data-tx-id="{{ $tx->id }}"
                                    onclick="TX_HISTORY.reprint(this.dataset.txId)">
                                <i class="bi bi-printer me-1"></i>Cetak Struk
                            </button>
                        </div>
                    </div>
                </div>
            @endforeach

            {{-- Pagination --}}
            <div id="server-pagination" class="mt-3 d-flex justify-content-center">
                {{ $transactions->links('pagination::bootstrap-5') }}
            </div>
        @else
            <div id="empty-state" class="text-center py-5 text-muted">
                <i class="bi bi-receipt" style="font-size: 3rem; opacity: .35;"></i>
                <p class="mt-2 small">Belum ada riwayat transaksi yang tercatat.</p>
            </div>
        @endif
    </div>

</div>

@endsection

@push('scripts')
@php
    $serverTransactionsData = $transactionsJson ?? [];
@endphp
<script>
    const SERVER_TRANSACTIONS = @json($serverTransactionsData);
</script>

<script>
/**
 * Logika Riwayat Transaksi (Online, Offline & Cetak Ulang Struk)
 */
const TX_HISTORY = (() => {
    'use strict';

    const _txLookup = {};

    const formatRp = (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID', { minimumFractionDigits: 0 });

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function formatDate(isoStr) {
        if (!isoStr) return '—';
        try {
            const d = new Date(isoStr);
            return d.toLocaleDateString('id-ID', {
                day: '2-digit', month: 'short', year: 'numeric',
                hour: '2-digit', minute: '2-digit'
            });
        } catch {
            return isoStr;
        }
    }

    function registerTransactions(list, isOfflineFlag = false) {
        if (!Array.isArray(list)) return;
        list.forEach(tx => {
            if (tx && tx.id) {
                _txLookup[String(tx.id)] = {
                    ...tx,
                    is_offline: isOfflineFlag || Boolean(tx.is_offline),
                };
            }
        });
    }

    function isTransactionQueueItem(item) {
        return item && (!item.type || item.type === 'TRANSACTION');
    }

    /**
     * Render satu kartu transaksi
     */
    function renderTxCard(tx, isOfflineQueue = false) {
        registerTransactions([tx], isOfflineQueue);

        if (isOfflineQueue) {
            badgeHtml = `<span class="tx-badge tx-badge-pending flex-shrink-0">
                <i class="bi bi-clock-history me-1"></i>Menunggu Sinkronisasi
            </span>`;
        } else {
            badgeHtml = `<span class="tx-badge tx-badge-synced flex-shrink-0">
                <i class="bi bi-cloud-check me-1"></i>Tersinkronisasi
            </span>`;
        }

        const itemsHtml = (tx.items || []).map(item => {
            const name = escapeHtml(item.product_name || item.name || `Produk #${item.product_id}`);
            const qty  = Number(item.quantity || item.qty || 1);
            const subtotal = Number(item.subtotal_price || item.subtotal || 0);
            return `
            <div class="d-flex justify-content-between tx-item-row">
                <span class="text-truncate me-2">${name} <span class="text-muted">×${qty}</span></span>
                <span class="fw-semibold text-nowrap">${formatRp(subtotal)}</span>
            </div>`;
        }).join('');

        const rawId = String(tx.id || '');
        const shortCode = rawId ? rawId.substring(0, 8).toUpperCase() : '00000000';
        const receiptNo = isOfflineQueue ? `#OFFLINE-${shortCode}` : `#TRX-${shortCode}`;

        return `
        <div class="card tx-card rounded-4 shadow-sm ${isOfflineQueue ? 'tx-card-pending' : ''}">
            <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                    <div class="min-w-0">
                        <span class="tx-receipt-pill">${escapeHtml(receiptNo)}</span>
                        <div class="tx-time">
                            <i class="bi bi-clock me-1"></i>${escapeHtml(formatDate(tx.created_at))}
                        </div>
                    </div>
                    ${badgeHtml}
                </div>
                <div class="bg-light rounded-3 p-2 my-2">
                    ${itemsHtml || '<span class="text-muted small">Tidak ada rincian barang.</span>'}
                </div>
                <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top border-light-subtle gap-2">
                    <div>
                        <div class="text-muted" style="font-size: .72rem;">Total Belanja</div>
                        <div class="fw-bold text-primary fs-6">${formatRp(tx.total_price)}</div>
                    </div>
                    <button type="button"
                            class="btn btn-sm btn-outline-primary rounded-3 px-3 fw-semibold"
                            data-tx-id="${escapeHtml(rawId)}"
                            onclick="TX_HISTORY.reprint(this.dataset.txId)">
                        <i class="bi bi-printer me-1"></i>Cetak Struk
                    </button>
                </div>
            </div>
        </div>`;
    }

    /**
     * Cetak ulang struk berdasarkan ID transaksi
     */
    function reprint(txId) {
        const tx = _txLookup[String(txId)];
        if (!tx) {
            console.warn('[Riwayat] Data struk tidak ditemukan untuk ID:', txId);
            return;
        }

        if (typeof window.printReceipt === 'function') {
            window.printReceipt(tx);
        } else {
            window.print();
        }
    }

    /**
     * Tampilkan data riwayat transaksi saat Offline dari IndexedDB
     */
    async function loadOfflineView() {
        const banner = document.getElementById('offline-banner');
        if (banner) banner.classList.remove('d-none');

        const queueContainer = document.getElementById('sync-queue-container');
        const listContainer  = document.getElementById('transactions-list-container');
        const pagination     = document.getElementById('server-pagination');

        if (pagination) pagination.classList.add('d-none');

        // 1. Ambil antrean transaksi offline yang belum tersinkronisasi (sync_queue)
        let queueItems = [];
        if (window.IDB && typeof window.IDB.getSyncQueue === 'function') {
            const allQueue = await window.IDB.getSyncQueue();
            queueItems = (allQueue || []).filter(isTransactionQueueItem);
        }

        // 2. Ambil riwayat tersimpan lokal (local_transactions)
        let localItems = [];
        if (window.IDB && typeof window.IDB.getLocalTransactions === 'function') {
            localItems = await window.IDB.getLocalTransactions();
        }

        // Render Antrean Offline di bagian paling atas
        if (queueContainer) {
            if (queueItems.length > 0) {
                queueContainer.innerHTML = queueItems.map(item => renderTxCard(item, true)).join('');
            } else {
                queueContainer.innerHTML = '';
            }
        }

        // Render Transaksi Tersinkronisasi dari cache lokal di bawahnya
        if (listContainer) {
            if (localItems.length > 0) {
                listContainer.innerHTML = localItems.map(item => renderTxCard(item, false)).join('');
            } else if (queueItems.length === 0) {
                listContainer.innerHTML = `
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-wifi-off" style="font-size: 3rem; opacity: .35;"></i>
                        <p class="mt-2 small">Tidak ada transaksi yang tersimpan di perangkat.</p>
                    </div>`;
            }
        }
    }

    /**
     * Tampilkan antrean sinkronisasi di bagian atas saat Online
     */
    async function checkPendingQueueOnline() {
        const banner = document.getElementById('offline-banner');
        if (banner) banner.classList.add('d-none');

        const queueContainer = document.getElementById('sync-queue-container');
        if (!queueContainer) return;

        if (window.IDB && typeof window.IDB.getSyncQueue === 'function') {
            const allQueue = await window.IDB.getSyncQueue();
            const queueItems = (allQueue || []).filter(isTransactionQueueItem);
            if (queueItems.length > 0) {
                queueContainer.innerHTML = queueItems.map(item => renderTxCard(item, true)).join('');
            } else {
                queueContainer.innerHTML = '';
            }
        }
    }

    /**
     * Inisiasi halaman Riwayat Transaksi
     */
    async function init() {
        registerTransactions(SERVER_TRANSACTIONS, false);

        if (!navigator.onLine) {
            // Mode Offline: ambil seluruh data dari IndexedDB
            await loadOfflineView();
        } else {
            // Mode Online: simpan data server ke local_transactions
            if (window.IDB && typeof window.IDB.syncTransactionsToLocal === 'function' && Array.isArray(SERVER_TRANSACTIONS)) {
                await window.IDB.syncTransactionsToLocal(SERVER_TRANSACTIONS);
            }
            await checkPendingQueueOnline();
        }
    }

    return {
        init,
        reprint,
        loadOfflineView,
        checkPendingQueueOnline,
    };
})();

window.TX_HISTORY = TX_HISTORY;

// Jalankan saat DOM siap
document.addEventListener('DOMContentLoaded', () => TX_HISTORY.init());

// Listener saat koneksi offline
window.addEventListener('offline', () => {
    console.log('[Riwayat] Mode Offline terdeteksi.');
    TX_HISTORY.loadOfflineView();
});

// Listener saat koneksi kembali online
window.addEventListener('online', async () => {
    console.log('[Riwayat] Mode Online terdeteksi. Menyinkronkan...');
    if (window.IDB && typeof window.IDB.syncOfflineQueue === 'function') {
        const res = await window.IDB.syncOfflineQueue();
        if (res && res.synced_count > 0) {
            if (typeof showToast === 'function') {
                showToast(`✅ ${res.synced_count} transaksi offline berhasil disinkronkan ke server.`, 'success');
            }
            // Muat ulang halaman agar server menyajikan riwayat terbaru
            setTimeout(() => window.location.reload(), 1200);
        } else {
            await TX_HISTORY.checkPendingQueueOnline();
        }
    }
});
</script>
@endpush
