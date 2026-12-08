<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

// ── Redirect root langsung ke Beranda (/dashboard) ─────────────────────────
Route::get('/', fn () => redirect('/dashboard'));

// ── Halaman Fallback Offline (PWA) ─────────────────────────────────────────
Route::get('/offline', fn () => view('offline'))->name('offline');

// ── Dashboard / Beranda ────────────────────────────────────────────────────
Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

// ── Kategori (AC-01) ───────────────────────────────────────────────────────
Route::resource('categories', CategoryController::class)
    ->except(['create', 'show']);

// ── Produk & Stok Masuk (AC-01 & AC-02) ────────────────────────────────────
Route::resource('products', ProductController::class)
    ->except(['create', 'show']);
Route::post('/products/{product}/stock-in', [ProductController::class, 'stockIn'])
    ->name('products.stock-in');

// ── POS / Kasir (AC-03, AC-04) ─────────────────────────────────────────────
Route::get('/pos',                        [PosController::class, 'index'])->name('pos.index');
Route::post('/transactions',              [PosController::class, 'store'])->name('transactions.store');
Route::post('/transactions/sync-offline', [PosController::class, 'syncOfflineTransactions'])->name('transactions.sync-offline');

// ── Riwayat Transaksi ──────────────────────────────────────────────────────
Route::get('/transactions',        [TransactionController::class, 'index'])->name('transactions.index');
Route::get('/transactions/create', fn () => redirect()->route('pos.index'))->name('transactions.create');

// ── Fallback Auth (nonaktif — arahkan ke Beranda) ──────────────────────────
Route::any('/login',    fn () => redirect('/dashboard'))->name('login');
Route::any('/register', fn () => redirect('/dashboard'));
