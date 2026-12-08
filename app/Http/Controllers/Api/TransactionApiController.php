<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TransactionApiController extends Controller
{
    /**
     * Terima dan simpan transaksi yang dibuat saat offline.
     * POST /api/transactions/sync
     *
     * Body JSON:
     * {
     *   "total_price": 25000,
     *   "offline_at": "2026-11-19T06:00:00.000Z",
     *   "items": [
     *     { "product_id": 1, "quantity": 2, "subtotal_price": 10000 },
     *     ...
     *   ]
     * }
     */
    public function syncOffline(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'total_price'           => ['required', 'numeric', 'min:0'],
            'offline_at'            => ['nullable', 'string'],
            'items'                 => ['required', 'array', 'min:1'],
            'items.*.product_id'    => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity'      => ['required', 'integer', 'min:1'],
            'items.*.subtotal_price'=> ['required', 'numeric', 'min:0'],
        ]);

        try {
            $transaction = DB::transaction(function () use ($validated) {
                // Buat transaksi (UUID di-generate otomatis oleh HasUuids)
                $transaction = Transaction::create([
                    'total_price' => $validated['total_price'],
                ]);

                foreach ($validated['items'] as $item) {
                    TransactionDetail::create([
                        'transaction_id' => $transaction->id,
                        'product_id'     => $item['product_id'],
                        'quantity'       => $item['quantity'],
                        'subtotal_price' => $item['subtotal_price'],
                    ]);

                    // Kurangi stok
                    Product::where('id', $item['product_id'])
                           ->decrement('stock', $item['quantity']);
                }

                return $transaction;
            });

            return response()->json([
                'id'      => $transaction->id,
                'message' => 'Transaksi offline berhasil disinkronisasi.',
            ], 201);

        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Gagal menyimpan transaksi: ' . $e->getMessage(),
            ], 500);
        }
    }
}
