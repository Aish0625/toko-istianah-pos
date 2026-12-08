<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\JsonResponse;

class ProductApiController extends Controller
{
    /**
     * Kembalikan semua produk sebagai JSON untuk di-cache IndexedDB.
     * GET /api/products
     */
    public function index(): JsonResponse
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

        return response()->json([
            'data'       => $products,
            'total'      => $products->count(),
            'synced_at'  => now()->toISOString(),
        ]);
    }
}
