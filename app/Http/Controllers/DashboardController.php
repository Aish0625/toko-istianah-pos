<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Tampilkan halaman Beranda / Dashboard ringkasan toko hari ini.
     * GET /dashboard
     */
    public function index(): View
    {
        $today = Carbon::today();

        // Total nilai transaksi hari ini
        $omzetHariIni = (float) Transaction::whereDate('created_at', $today)
            ->sum('total_price');

        // Jumlah transaksi hari ini
        $jumlahTransaksiHariIni = Transaction::whereDate('created_at', $today)
            ->count();

        // Total seluruh produk terdaftar
        $totalProduk = Product::count();

        // Daftar produk dengan stok <= 5, urut dari stok paling sedikit
        $stokMenipis = Product::with('category')
            ->where('stock', '<=', 5)
            ->orderBy('stock', 'asc')
            ->orderBy('name', 'asc')
            ->get();

        // Maksimal 3 transaksi terbaru pada hari ini beserta rincian itemnya
        $transaksiTerakhir = Transaction::with(['transactionDetails.product'])
            ->whereDate('created_at', $today)
            ->latest('created_at')
            ->take(3)
            ->get();

        return view('dashboard', [
            'omzetHariIni'           => $omzetHariIni,
            'jumlahTransaksiHariIni' => $jumlahTransaksiHariIni,
            'totalProduk'            => $totalProduk,
            'stokMenipis'            => $stokMenipis,
            'transaksiTerakhir'      => $transaksiTerakhir,
            'tanggalHariIni'         => $today->locale('id')->translatedFormat('l, j F Y'),
        ]);
    }
}
