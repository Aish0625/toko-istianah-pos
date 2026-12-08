{{-- ══════════════ STRUK CETAK THERMAL 58MM ══════════════ --}}
<div id="printable-receipt-area" class="d-none d-print-block" aria-hidden="true"></div>

<style>
@media print {
    @page {
        size: 58mm auto;
        margin: 2mm;
    }

    html, body {
        width: 58mm !important;
        margin: 0 !important;
        padding: 0 !important;
        background: #ffffff !important;
        color: #000000 !important;
    }

    /* Sembunyikan seluruh elemen halaman selain area cetak struk */
    body > *:not(#printable-receipt-area) {
        display: none !important;
    }

    .modal,
    .modal-backdrop,
    .top-navbar,
    .bottom-nav,
    #toast-container {
        display: none !important;
    }

    #printable-receipt-area {
        display: block !important;
        width: 100% !important;
        max-width: 54mm !important;
        margin: 0 auto !important;
        padding: 1mm 0 !important;
        font-family: 'Courier New', Courier, monospace !important;
        font-size: 11px !important;
        line-height: 1.35 !important;
        color: #000000 !important;
        background: #ffffff !important;
    }

    #printable-receipt-area .rcpt-center {
        text-align: center;
    }

    #printable-receipt-area .rcpt-title {
        font-size: 14px;
        font-weight: 700;
        letter-spacing: 0.5px;
        text-transform: uppercase;
    }

    #printable-receipt-area .rcpt-subtitle {
        font-size: 10px;
    }

    #printable-receipt-area .rcpt-divider {
        border: 0;
        border-bottom: 1px dashed #000000;
        margin: 5px 0;
    }

    #printable-receipt-area .rcpt-row {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 4px;
    }

    #printable-receipt-area .rcpt-item {
        margin-bottom: 4px;
    }

    #printable-receipt-area .rcpt-item-name {
        font-weight: 600;
        word-break: break-word;
    }

    #printable-receipt-area .rcpt-bold {
        font-weight: 700;
    }

    #printable-receipt-area .rcpt-footer {
        font-size: 10px;
        margin-top: 6px;
    }
}
</style>

<script>
(function () {
    'use strict';

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function formatRupiah(amount) {
        return 'Rp ' + Number(amount || 0).toLocaleString('id-ID', {
            minimumFractionDigits: 0,
            maximumFractionDigits: 0,
        });
    }

    function formatReceiptDate(dateInput) {
        const d = dateInput ? new Date(dateInput) : new Date();
        if (isNaN(d.getTime())) return String(dateInput || '');

        const dd   = String(d.getDate()).padStart(2, '0');
        const mm   = String(d.getMonth() + 1).padStart(2, '0');
        const yyyy = d.getFullYear();
        const hh   = String(d.getHours()).padStart(2, '0');
        const min  = String(d.getMinutes()).padStart(2, '0');
        return `${dd}/${mm}/${yyyy} ${hh}:${min}`;
    }

    function normalizeReceiptData(raw) {
        const data = raw || {};
        const rawId = String(data.id || data.transaction_id || '');
        const shortId = rawId ? rawId.substring(0, 8).toUpperCase() : String(Date.now()).slice(-6);
        const isOffline = Boolean(data.is_offline);

        const receiptNo = data.receipt_no
            || (isOffline ? `#OFFLINE-${shortId}` : `#TRX-${shortId}`);

        const total = Number(data.total_price ?? data.total ?? 0);
        const amountPaidRaw = data.amount_paid ?? data.cash_received;
        const amountPaid = (amountPaidRaw !== undefined && amountPaidRaw !== null && amountPaidRaw !== '')
            ? Number(amountPaidRaw)
            : total;
        const change = (data.change !== undefined && data.change !== null && data.change !== '')
            ? Number(data.change)
            : Math.max(0, amountPaid - total);

        const items = Array.isArray(data.items) ? data.items.map(it => {
            const qty = Number(it.qty ?? it.quantity ?? 1) || 1;
            const subtotal = Number(it.subtotal ?? it.subtotal_price ?? 0);
            const price = (it.price !== undefined && it.price !== null && it.price !== '')
                ? Number(it.price)
                : (qty > 0 ? Math.round(subtotal / qty) : subtotal);
            const name = it.name || it.product_name || `Produk #${it.product_id || ''}`;

            return { name, qty, price, subtotal };
        }) : [];

        return {
            receiptNo,
            dateFormatted: formatReceiptDate(data.created_at),
            cashier: data.cashier || 'Admin Toko Istianah',
            isOffline,
            items,
            total,
            amountPaid,
            change,
        };
    }

    window.buildReceiptThermalHtml = function (receiptData) {
        const r = normalizeReceiptData(receiptData);

        const itemsHtml = r.items.map(item => `
            <div class="rcpt-item">
                <div class="rcpt-item-name">${escapeHtml(item.name)}</div>
                <div class="rcpt-row">
                    <span>${item.qty} x ${formatRupiah(item.price)}</span>
                    <span>${formatRupiah(item.subtotal)}</span>
                </div>
            </div>
        `).join('');

        return `
            <div class="rcpt-center">
                <div class="rcpt-title">TOKO ISTIANAH</div>
                <div class="rcpt-subtitle">Warung Mba Ana • Est. 1995</div>
            </div>

            <div class="rcpt-divider"></div>

            <div>
                <div class="rcpt-row"><span>No. Struk</span><span>${escapeHtml(r.receiptNo)}</span></div>
                <div class="rcpt-row"><span>Waktu</span><span>${escapeHtml(r.dateFormatted)}</span></div>
                <div class="rcpt-row"><span>Kasir</span><span>${escapeHtml(r.cashier)}</span></div>
            </div>

            <div class="rcpt-divider"></div>

            <div>
                ${itemsHtml || '<div class="rcpt-center">- Tidak ada item -</div>'}
            </div>

            <div class="rcpt-divider"></div>

            <div>
                <div class="rcpt-row rcpt-bold">
                    <span>Total Belanja</span>
                    <span>${formatRupiah(r.total)}</span>
                </div>
                <div class="rcpt-row">
                    <span>Tunai</span>
                    <span>${formatRupiah(r.amountPaid)}</span>
                </div>
                <div class="rcpt-row">
                    <span>Kembalian</span>
                    <span>${formatRupiah(r.change)}</span>
                </div>
            </div>

            <div class="rcpt-divider"></div>

            <div class="rcpt-center rcpt-footer">
                <div>Terima kasih sudah berbelanja!</div>
                <div>Semoga sehat dan lancar rezekinya.</div>
            </div>
        `;
    };

    window.printReceipt = function (receiptData) {
        const area = document.getElementById('printable-receipt-area');
        if (!area) {
            console.warn('[Receipt] Elemen #printable-receipt-area tidak ditemukan.');
            return;
        }

        area.innerHTML = window.buildReceiptThermalHtml(receiptData);

        // Beri jeda singkat agar DOM selesai dirender sebelum dialog print dibuka
        setTimeout(() => {
            window.print();
        }, 60);
    };
})();
</script>
