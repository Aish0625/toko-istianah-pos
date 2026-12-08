<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    /**
     * Tampilkan daftar kategori + form tambah.
     */
    public function index(): View
    {
        $categories = Category::withCount('products')
            ->latest()
            ->get();

        return view('categories.index', compact('categories'));
    }

    /**
     * Simpan kategori baru.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $trimmedName = trim((string) $request->input('name', ''));
        $request->merge(['name' => $trimmedName]);

        $isOfflineSync = $request->header('X-Offline-Sync') === '1' || $request->boolean('offline_sync');

        if ($request->wantsJson() && $isOfflineSync && $trimmedName !== '') {
            $existing = Category::withCount('products')
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($trimmedName)])
                ->first();

            if ($existing) {
                $existingData = [
                    'id'             => $existing->id,
                    'name'           => $existing->name,
                    'products_count' => (int) $existing->products_count,
                ];

                return response()->json([
                    'status'     => 'success',
                    'success'    => true,
                    'duplicate'  => true,
                    'message'    => 'Kategori "' . $existing->name . '" sudah tersedia.',
                    'data'       => $existingData,
                    'category'   => $existingData,
                    'categories' => $this->getAllCategoriesWithCount(),
                ]);
            }
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:categories,name'],
        ], [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.unique'   => 'Nama kategori sudah ada.',
            'name.max'      => 'Nama kategori maksimal 100 karakter.',
        ]);

        $category = Category::create($validated);
        $categoryData = [
            'id'             => $category->id,
            'name'           => $category->name,
            'products_count' => 0,
        ];

        if ($request->wantsJson()) {
            return response()->json([
                'status'     => 'success',
                'success'    => true,
                'message'    => 'Kategori "' . $category->name . '" berhasil ditambahkan.',
                'data'       => $categoryData,
                'category'   => $categoryData,
                'categories' => $this->getAllCategoriesWithCount(),
            ], 201);
        }

        return redirect()->route('categories.index')
            ->with('success', 'Kategori berhasil ditambahkan.');
    }

    /**
     * Tampilkan form edit.
     */
    public function edit(Category $category): View
    {
        $categories = Category::withCount('products')->latest()->get();

        return view('categories.index', compact('categories', 'category'));
    }

    /**
     * Update kategori.
     */
    public function update(Request $request, Category $category): RedirectResponse|JsonResponse
    {
        $request->merge([
            'name' => trim((string) $request->input('name', '')),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:categories,name,' . $category->id],
        ], [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.unique'   => 'Nama kategori sudah ada.',
            'name.max'      => 'Nama kategori maksimal 100 karakter.',
        ]);

        $category->update($validated);

        if ($request->wantsJson()) {
            return response()->json([
                'success'    => true,
                'message'    => 'Kategori berhasil diperbarui menjadi "' . $category->name . '".',
                'category'   => $category->loadCount('products'),
                'categories' => $this->getAllCategoriesWithCount(),
            ]);
        }

        return redirect()->route('categories.index')
            ->with('success', 'Kategori berhasil diperbarui.');
    }

    /**
     * Hapus kategori (tolak jika masih dipakai oleh produk).
     */
    public function destroy(Request $request, Category $category): RedirectResponse|JsonResponse
    {
        $productCount = $category->products()->count();

        if ($productCount > 0) {
            $errorMsg = "Kategori \"{$category->name}\" tidak dapat dihapus karena masih digunakan oleh {$productCount} produk.";

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $errorMsg,
                ], 422);
            }

            return redirect()->route('categories.index')
                ->with('error', $errorMsg);
        }

        $name = $category->name;
        $category->delete();

        if ($request->wantsJson()) {
            return response()->json([
                'success'    => true,
                'message'    => "Kategori \"{$name}\" berhasil dihapus.",
                'categories' => $this->getAllCategoriesWithCount(),
            ]);
        }

        return redirect()->route('categories.index')
            ->with('success', 'Kategori berhasil dihapus.');
    }

    /**
     * Ambil seluruh kategori urut abjad beserta jumlah produk.
     */
    private function getAllCategoriesWithCount()
    {
        return Category::withCount('products')
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn ($c) => [
                'id'             => $c->id,
                'name'           => $c->name,
                'products_count' => (int) $c->products_count,
            ])
            ->values();
    }
}
