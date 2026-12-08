<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransactionController extends Controller
{
    /**
     * Tampilkan riwayat transaksi toko.
     * GET /transactions
     */
    public function index(Request $request): View
    {
        // Ambil riwayat transaksi terbaru beserta detail item dan nama produknya
        $transactions = Transaction::with(['transactionDetails.product'])
            ->latest('created_at')
            ->paginate(25)
            ->withQueryString();

        // Siapkan data JSON untuk disinkronkan ke IndexedDB (local_transactions) & cetak ulang struk
        $transactionsData = $transactions->items();
        $formattedForIdb = array_map(function ($tx) {
            $totalPrice = (float) $tx->total_price;
            $amountPaid = (float) ($tx->amount_paid ?? $totalPrice);
            $change     = (float) ($tx->change ?? max(0, $amountPaid - $totalPrice));

            return [
                'id'          => $tx->id,
                'total_price' => $totalPrice,
                'amount_paid' => $amountPaid,
                'change'      => $change,
                'created_at'  => $tx->created_at ? $tx->created_at->toISOString() : now()->toISOString(),
                'status'      => 'synced',
                'is_offline'  => false,
                'items'       => $tx->transactionDetails->map(function ($detail) {
                    $qty      = max(1, (int) $detail->quantity);
                    $subtotal = (float) $detail->subtotal_price;
                    $unitPrice = $detail->product?->price !== null
                        ? (float) $detail->product->price
                        : round($subtotal / $qty, 2);

                    return [
                        'product_id'     => $detail->product_id,
                        'product_name'   => $detail->product?->name ?? 'Produk #' . $detail->product_id,
                        'quantity'       => (int) $detail->quantity,
                        'price'          => $unitPrice,
                        'subtotal_price' => $subtotal,
                    ];
                })->values()->toArray(),
            ];
        }, $transactionsData);

        return view('transactions.index', [
            'transactions'     => $transactions,
            'transactionsJson' => $formattedForIdb,
        ]);
    }
}
