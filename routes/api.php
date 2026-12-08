<?php

use App\Http\Controllers\Api\ProductApiController;
use App\Http\Controllers\Api\TransactionApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — Toko Istianah
| Digunakan oleh idb-manager.js untuk sinkronisasi data offline
|--------------------------------------------------------------------------
*/

// Produk: diakses idb-manager.js untuk cache lokal IndexedDB
Route::get('/products', [ProductApiController::class, 'index']);

// Transaksi: endpoint sync transaksi offline → online
Route::post('/transactions/sync', [TransactionApiController::class, 'syncOffline']);
