<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockIn;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProductController extends Controller
{
    /**
     * Tampilkan daftar produk + form tambah + kelola kategori + stok masuk.
     */
    public function index(Request $request): View
    {
        $query = Product::with([
            'category',
            'stockIns' => fn ($q) => $q->latest(),
        ])->latest();

        // Filter pencarian
        if ($request->filled('search')) {
            $query->where('name', 'ilike', '%' . $request->search . '%');
        }

        // Filter per kategori
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        $products   = $query->paginate(10)->withQueryString();
        $categories = Category::withCount('products')->orderBy('name')->get();

        return view('products.index', compact('products', 'categories'));
    }

    /**
     * Simpan produk baru.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name'        => ['required', 'string', 'max:200'],
            'category_id' => ['required', 'exists:categories,id'],
            'price'       => ['required', 'numeric', 'min:0'],
            'stock'       => ['required', 'integer', 'min:0'],
        ], [
            'name.required'        => 'Nama barang wajib diisi.',
            'name.max'             => 'Nama barang maksimal 200 karakter.',
            'category_id.required' => 'Pilih kategori terlebih dahulu.',
            'category_id.exists'   => 'Kategori tidak valid.',
            'price.required'       => 'Harga wajib diisi.',
            'price.numeric'        => 'Harga harus berupa angka.',
            'price.min'            => 'Harga tidak boleh negatif.',
            'stock.required'       => 'Stok awal wajib diisi.',
            'stock.integer'        => 'Stok harus berupa bilangan bulat.',
            'stock.min'            => 'Stok tidak boleh negatif.',
        ]);

        $product = Product::create($validated);
        $product->load('category');

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'success' => true,
                'message' => 'Produk "' . $product->name . '" berhasil ditambahkan.',
                'data'    => [
                    'id'            => $product->id,
                    'name'          => $product->name,
                    'category_id'   => $product->category_id,
                    'category_name' => $product->category?->name ?? '—',
                    'price'         => (float) $product->price,
                    'stock'         => (int) $product->stock,
                ],
            ], 201);
        }

        return redirect()->route('products.index')
            ->with('success', 'Produk "' . $validated['name'] . '" berhasil ditambahkan.');
    }

    /**
     * Form edit produk (pakai modal di halaman index).
     */
    public function edit(Product $product): View
    {
        $products = Product::with([
            'category',
            'stockIns' => fn ($q) => $q->latest(),
        ])->latest()->paginate(10);

        $categories = Category::withCount('products')->orderBy('name')->get();

        return view('products.index', compact('products', 'categories', 'product'));
    }

    /**
     * Update produk.
     */
    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'name'        => ['required', 'string', 'max:200'],
            'category_id' => ['required', 'exists:categories,id'],
            'price'       => ['required', 'numeric', 'min:0'],
            'stock'       => ['required', 'integer', 'min:0'],
        ], [
            'name.required'        => 'Nama barang wajib diisi.',
            'category_id.required' => 'Pilih kategori terlebih dahulu.',
            'price.required'       => 'Harga wajib diisi.',
            'price.numeric'        => 'Harga harus berupa angka.',
            'stock.integer'        => 'Stok harus berupa bilangan bulat.',
        ]);

        $product->update($validated);

        return redirect()->route('products.index')
            ->with('success', 'Produk "' . $product->name . '" berhasil diperbarui.');
    }

    /**
     * Catat penambahan stok masuk (kulakan/restock) dalam transaksi DB atomic.
     * POST /products/{product}/stock-in
     */
    public function stockIn(Request $request, Product $product): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
            'note'     => ['nullable', 'string', 'max:255'],
        ], [
            'quantity.required' => 'Jumlah stok masuk wajib diisi.',
            'quantity.integer'  => 'Jumlah stok masuk harus berupa bilangan bulat.',
            'quantity.min'      => 'Jumlah stok masuk minimal 1.',
            'note.max'          => 'Catatan maksimal 255 karakter.',
        ]);

        $note = isset($validated['note']) ? trim($validated['note']) : null;
        if ($note === '') {
            $note = null;
        }

        $updatedProduct = DB::transaction(function () use ($product, $validated, $note) {
            $lockedProduct = Product::lockForUpdate()->findOrFail($product->id);

            StockIn::create([
                'product_id' => $lockedProduct->id,
                'quantity'   => (int) $validated['quantity'],
                'note'       => $note,
            ]);

            $lockedProduct->increment('stock', (int) $validated['quantity']);
            $lockedProduct->refresh();

            return $lockedProduct;
        });

        $recentHistory = $updatedProduct->stockIns()
            ->latest()
            ->take(5)
            ->get()
            ->map(fn ($s) => [
                'id'         => $s->id,
                'quantity'   => (int) $s->quantity,
                'note'       => $s->note,
                'created_at' => $s->created_at ? $s->created_at->translatedFormat('d M Y, H:i') : '—',
            ])
            ->values();

        $message = "Stok \"{$updatedProduct->name}\" bertambah +{$validated['quantity']} (Total stok: {$updatedProduct->stock}).";

        if ($request->wantsJson()) {
            return response()->json([
                'status'         => 'success',
                'success'        => true,
                'message'        => $message,
                'product_id'     => $updatedProduct->id,
                'new_stock'      => (int) $updatedProduct->stock,
                'data'           => [
                    'id'    => $updatedProduct->id,
                    'name'  => $updatedProduct->name,
                    'stock' => (int) $updatedProduct->stock,
                ],
                'recent_history' => $recentHistory,
            ]);
        }

        return redirect()->route('products.index')
            ->with('success', $message);
    }

    /**
     * Hapus produk.
     */
    public function destroy(Product $product): RedirectResponse
    {
        $name = $product->name;
        $product->delete();

        return redirect()->route('products.index')
            ->with('success', 'Produk "' . $name . '" berhasil dihapus.');
    }
}
