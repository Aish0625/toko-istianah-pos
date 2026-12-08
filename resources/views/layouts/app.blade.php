<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0d6efd">
    <meta name="description" content="Aplikasi Kasir dan Manajemen Stok Mobile-First untuk Toko Istianah / Warung Mba Ana">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="Toko Istianah">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    {{-- PWA & Favicon --}}
    @php
        $iconVersion = file_exists(public_path('icons/icon-192.png')) ? filemtime(public_path('icons/icon-192.png')) : '1';
    @endphp
    <link rel="manifest" href="/manifest.json">
    <link rel="icon" type="image/png" href="{{ asset('icons/icon-192.png') }}?v={{ $iconVersion }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/icon-192.png') }}?v={{ $iconVersion }}">

    <title>@yield('title', 'Kasir') — {{ config('app.name', 'Toko Istianah') }}</title>

    {{-- Bootstrap 5 --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    {{-- Bootstrap Icons --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        /* ───── Global ───── */
        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background-color: #f5f5f5;
            padding-bottom: 72px; /* ruang untuk bottom nav */
        }

        /* ───── Top Navbar ───── */
        .top-navbar {
            background: linear-gradient(135deg, #0d6efd 0%, #0a58ca 100%);
            box-shadow: 0 2px 8px rgba(13,110,253,.25);
        }
        .top-navbar .navbar-brand {
            font-weight: 700;
            font-size: 1.1rem;
            letter-spacing: .3px;
        }

        /* ───── Bottom Navigation Bar (4 Menu Simetris) ───── */
        .bottom-nav {
            position: fixed;
            bottom: 0; left: 0; right: 0;
            height: 64px;
            background: #ffffff;
            border-top: 1px solid #e0e0e0;
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            align-items: stretch;
            z-index: 1030;
            box-shadow: 0 -2px 12px rgba(0,0,0,.08);
        }
        .bottom-nav a {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 2px;
            color: #6c757d;
            text-decoration: none;
            font-size: .68rem;
            font-weight: 500;
            transition: color .15s ease;
            -webkit-tap-highlight-color: transparent;
        }
        .bottom-nav a i { font-size: 1.35rem; line-height: 1; }
        .bottom-nav a.active,
        .bottom-nav a:hover { color: #0d6efd; }

        /* Aksi utama Kasir — tetap simetris dalam grid 4 kolom */
        .bottom-nav a.nav-kasir {
            color: #0d6efd;
            font-weight: 700;
        }
        .bottom-nav a.nav-kasir .kasir-pill {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: linear-gradient(135deg, #0d6efd 0%, #0a58ca 100%);
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-top: -16px;
            box-shadow: 0 4px 12px rgba(13, 110, 253, 0.42);
            border: 3px solid #ffffff;
        }
        .bottom-nav a.nav-kasir .kasir-pill i {
            font-size: 1.25rem;
        }

        /* ───── Card ───── */
        .card {
            border: none;
            border-radius: 14px;
            box-shadow: 0 1px 6px rgba(0,0,0,.08);
        }
        .card-header {
            background: transparent;
            border-bottom: 1px solid rgba(0,0,0,.07);
            font-weight: 600;
        }

        /* ───── Utility ───── */
        .page-title { font-size: 1rem; font-weight: 700; color: #212529; }

        /* ───── Toast Container ───── */
        #toast-container {
            position: fixed;
            bottom: 76px;        /* tepat di atas bottom-nav */
            left: 50%;
            transform: translateX(-50%);
            width: calc(100% - 2rem);
            max-width: 460px;
            z-index: 1055;
            display: flex;
            flex-direction: column;
            gap: .5rem;
        }

        /* Layar lebar: batasi lebar konten agar terasa seperti HP */
        @media (min-width: 576px) {
            .content-wrapper {
                max-width: 480px;
                margin-left: auto;
                margin-right: auto;
            }
            .bottom-nav {
                max-width: 480px;
                left: 50%;
                transform: translateX(-50%);
            }
        }
    </style>

    @stack('styles')
</head>
<body>

    {{-- ══════════════ TOP NAVBAR ══════════════ --}}
    <nav class="navbar top-navbar sticky-top">
        <div class="container-fluid px-3">
            <span class="navbar-brand text-white">
                <i class="bi bi-shop me-1"></i> Toko Istianah
            </span>
            <div class="d-flex align-items-center gap-2">
                {{-- Badge status koneksi — diisi & diupdate oleh idb-manager.js --}}
                <span id="conn-status" class="badge bg-secondary bg-opacity-75 small">
                    ⏳ Memeriksa…
                </span>
                <span class="navbar-text text-white small">
                    <i class="bi bi-shop-window me-1"></i>Warung Mba Ana
                </span>
            </div>
        </div>
    </nav>

    {{-- ══════════════ KONTEN UTAMA ══════════════ --}}
    <main class="content-wrapper px-3 pt-3">

        {{-- Flash Messages --}}
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show py-2 small" role="alert">
                <i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}
                <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show py-2 small" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-1"></i> {{ session('error') }}
                <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @yield('content')
    </main>

    {{-- ══════════════ BOTTOM NAVIGATION (4 Menu Simetris) ══════════════ --}}
    <nav class="bottom-nav">
        <a href="{{ route('dashboard') }}"
           class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <i class="bi bi-house{{ request()->routeIs('dashboard') ? '-fill' : '' }}"></i>
            <span>Beranda</span>
        </a>

        <a href="{{ route('products.index') }}"
           class="{{ request()->routeIs('products.*') ? 'active' : '' }}">
            <i class="bi bi-box{{ request()->routeIs('products.*') ? '-fill' : '' }}"></i>
            <span>Produk</span>
        </a>

        <a href="{{ route('pos.index') }}"
           class="nav-kasir {{ request()->routeIs('pos.*') ? 'active' : '' }}"
           title="Kasir">
            <span class="kasir-pill">
                <i class="bi bi-bag-fill"></i>
            </span>
            <span>Kasir</span>
        </a>

        <a href="{{ route('transactions.index') }}"
           class="{{ request()->routeIs('transactions.*') ? 'active' : '' }}">
            <i class="bi bi-receipt{{ request()->routeIs('transactions.*') ? '-cutoff' : '' }}"></i>
            <span>Riwayat</span>
        </a>
    </nav>

    {{-- ══════════════ TOAST CONTAINER ══════════════ --}}
    <div id="toast-container"></div>

    {{-- Bootstrap 5 JS --}}
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    {{-- ══════════════ IndexedDB Manager ══════════════
         Urutan load penting:
         1. idb-manager.js  → mendefinisikan window.IDB dan semua fungsi
         2. Panggil IDB.init() setelah DOM siap
    --}}
    <script src="/js/idb-manager.js?v={{ file_exists(public_path('js/idb-manager.js')) ? filemtime(public_path('js/idb-manager.js')) : 2 }}"></script>

    <script>
        // Jalankan inisiasi IDB setelah seluruh halaman (DOM + skrip) siap
        document.addEventListener('DOMContentLoaded', () => {
            if (typeof window.IDB !== 'undefined') {
                window.IDB.init().catch(err => {
                    console.error('[IDB] Gagal inisiasi:', err);
                });
            }
        });
    </script>

    {{-- Service Worker --}}
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js', { updateViaCache: 'none' })
                    .then(reg => {
                        console.log('[SW] Registered:', reg.scope);
                        reg.update().catch(() => {});
                    })
                    .catch(err => console.warn('[SW] Registration failed:', err));
            });
        }
    </script>

    {{-- ══════════════ STRUK CETAK THERMAL (58mm) ══════════════ --}}
    @include('partials.receipt-print')

    @stack('scripts')
</body>
</html>
