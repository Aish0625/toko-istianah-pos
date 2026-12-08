<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PosController extends Controller
{
    /**
     * Tampilkan antarmuka kasir (Point of Sale).
     * GET /pos
     */
    public function index(): View
    {
        $products = Product::with('category')
            ->orderBy('name')
            ->get()
            ->map(fn ($p) => [
                'id'            => $p->id,
                'name'          => $p->name,
                'price'         => (float) $p->price,
                'stock'         => (int)   $p->stock,
                'category_id'   => $p->category_id,
                'category_name' => $p->category?->name ?? '—',
            ]);

        $categories = Category::orderBy('name')->get(['id', 'name']);

        return view('pos.index', compact('products', 'categories'));
    }

    /**
     * Simpan transaksi baru.
     * POST /transactions
     *
     * Payload JSON:
     * {
     *   "items": [
     *     { "product_id": 1, "qty": 2, "price": 5000, "subtotal": 10000 },
     *     ...
     *   ],
     *   "total_price":   25000,
     *   "cash_received": 30000
     * }
     */
    public function store(Request $request): JsonResponse
    {
        // ── 1. Validasi input ──────────────────────────────────────────────
        $validated = $request->validate([
            'items'                   => ['required', 'array', 'min:1'],
            'items.*.product_id'      => ['required', 'integer', 'exists:products,id'],
            'items.*.qty'             => ['required', 'integer', 'min:1'],
            'items.*.price'           => ['required', 'numeric', 'min:0'],
            'items.*.subtotal'        => ['required', 'numeric', 'min:0'],
            'total_price'             => ['required', 'numeric', 'min:0'],
            'cash_received'           => ['required', 'numeric', 'min:0'],
        ]);

        // ── 2. Validasi uang diterima cukup ───────────────────────────────
        if ($validated['cash_received'] < $validated['total_price']) {
            return response()->json([
                'success' => false,
                'message' => 'Uang yang diterima kurang dari total belanja.',
            ], 422);
        }

        // ── 3. Database Transaction ────────────────────────────────────────
        DB::beginTransaction();

        try {
            // 3a. Simpan header transaksi (UUID auto oleh HasUuids)
            $transaction = Transaction::create([
                'total_price' => $validated['total_price'],
            ]);

            foreach ($validated['items'] as $item) {
                // 3b. Lock baris produk agar tidak ada race condition
                //     (penting jika ada 2 kasir membuka halaman POS bersamaan)
                $product = Product::lockForUpdate()->find($item['product_id']);

                if (! $product) {
                    throw new \RuntimeException(
                        "Produk dengan ID {$item['product_id']} tidak ditemukan."
                    );
                }

                // 3c. Validasi stok di sisi server (FR-09 — double check)
                if ($product->stock < $item['qty']) {
                    throw new \RuntimeException(
                        "Stok \"{$product->name}\" tidak mencukupi. " .
                        "Diminta: {$item['qty']} unit, tersisa: {$product->stock} unit."
                    );
                }

                // 3d. Simpan detail transaksi
                TransactionDetail::create([
                    'transaction_id' => $transaction->id,
                    'product_id'     => $product->id,
                    'quantity'       => $item['qty'],
                    'subtotal_price' => $item['subtotal'],
                ]);

                // 3e. Kurangi stok — decrement atomic di DB
                $product->decrement('stock', $item['qty']);
            }

            DB::commit();

            // ── 4. Response sukses ─────────────────────────────────────────
            $change = $validated['cash_received'] - $validated['total_price'];

            return response()->json([
                'success'        => true,
                'message'        => 'Transaksi berhasil disimpan.',
                'transaction_id' => $transaction->id,
                'total_price'    => $validated['total_price'],
                'cash_received'  => $validated['cash_received'],
                'change'         => $change,
            ], 201);

        } catch (\RuntimeException $e) {
            // Stok tidak cukup atau produk tidak ditemukan → rollback
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);

        } catch (\Throwable $e) {
            // Error tidak terduga → rollback
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan sistem. Silakan coba lagi.',
                'debug'   => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Sinkronisasi antrean transaksi offline dari IndexedDB (sync_queue).
     * POST /transactions/sync-offline
     */
    public function syncOfflineTransactions(Request $request): JsonResponse
    {
        $transactions = $request->has('transactions')
            ? $request->input('transactions')
            : [$request->all()];

        if (empty($transactions) || ! is_array($transactions)) {
            return response()->json([
                'success' => false,
                'message' => 'Data transaksi kosong atau tidak valid.',
            ], 422);
        }

        $synced  = [];
        $ignored = [];
        $errors  = [];

        foreach ($transactions as $txData) {
            $uuid = $txData['id'] ?? null;
            if (! $uuid) {
                $errors[] = ['item' => $txData, 'reason' => 'UUID transaksi wajib ada.'];
                continue;
            }

            // Cek jika UUID sudah ada di database, hiraukan (cegah duplikasi data)
            if (Transaction::where('id', $uuid)->exists()) {
                $ignored[] = $uuid;
                continue;
            }

            DB::beginTransaction();
            try {
                $transaction = Transaction::create([
                    'id'          => $uuid,
                    'total_price' => $txData['total_price'] ?? 0,
                    'created_at'  => $txData['created_at'] ?? now(),
                ]);

                $items = $txData['items'] ?? [];
                foreach ($items as $item) {
                    $productId = $item['product_id'] ?? null;
                    $qty       = (int) ($item['qty'] ?? $item['quantity'] ?? 0);
                    $subtotal  = (float) ($item['subtotal'] ?? $item['subtotal_price'] ?? 0);

                    $product = Product::lockForUpdate()->find($productId);
                    if ($product) {
                        TransactionDetail::create([
                            'transaction_id' => $transaction->id,
                            'product_id'     => $product->id,
                            'quantity'       => $qty,
                            'subtotal_price' => $subtotal,
                        ]);

                        // Kurangi stok produk
                        $product->decrement('stock', $qty);
                    }
                }

                DB::commit();
                $synced[] = $uuid;

            } catch (\Throwable $e) {
                DB::rollBack();
                $errors[] = [
                    'id'     => $uuid,
                    'reason' => $e->getMessage(),
                ];
            }
        }

        return response()->json([
            'success'       => true,
            'message'       => 'Proses sinkronisasi selesai.',
            'synced_ids'    => $synced,
            'ignored_ids'   => $ignored,
            'errors'        => $errors,
            'synced_count'  => count($synced),
            'ignored_count' => count($ignored),
        ]);
    }
}
