<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#0d6efd">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Masuk — {{ config('app.name', 'Toko Istianah') }}</title>

        {{-- Favicon & App Icon --}}
        @php
            $iconVersion = file_exists(public_path('icons/icon-192.png')) ? filemtime(public_path('icons/icon-192.png')) : '1';
        @endphp
        <link rel="icon" type="image/png" href="{{ asset('icons/icon-192.png') }}?v={{ $iconVersion }}">
        <link rel="apple-touch-icon" href="{{ asset('icons/icon-192.png') }}?v={{ $iconVersion }}">

        {{-- Scripts & Base Styles --}}
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <style>
            *, *::before, *::after {
                box-sizing: border-box;
            }
            html, body {
                margin: 0;
                padding: 0;
                min-height: 100%;
                overflow-x: hidden;
                font-family: 'Segoe UI', system-ui, -apple-system, Roboto, sans-serif;
                color: #0f172a;
                background: linear-gradient(180deg, #eff6ff 0%, #f8fafc 48%, #dbeafe 100%);
            }
            .top-accent-bar {
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                height: 4px;
                background: linear-gradient(90deg, #0d6efd 0%, #2563eb 50%, #3b82f6 100%);
                z-index: 50;
            }
            .login-shell {
                min-height: 100vh;
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                padding: 2rem 1rem 1.5rem;
            }
            .login-brand {
                text-align: center;
                max-width: 420px;
                width: 100%;
            }
            .login-logo {
                width: 72px !important;
                height: 72px !important;
                border-radius: 16px !important;
                object-fit: cover;
                border: 3px solid #ffffff;
                box-shadow: 0 8px 20px rgba(13, 110, 253, 0.16);
                display: block;
                margin: 0 auto;
                background: #ffffff;
            }
            .login-brand-title {
                margin: 0.75rem 0 0;
                font-size: 1.35rem;
                font-weight: 800;
                letter-spacing: -0.01em;
                color: #0f172a;
            }
            .login-brand-subtitle {
                margin: 0.25rem 0 0;
                font-size: 0.8rem;
                color: #64748b;
                line-height: 1.4;
            }
            .login-card {
                width: 100%;
                max-width: 420px;
                margin-top: 1.25rem;
                background: #ffffff;
                border-radius: 16px;
                padding: 1.75rem 1.5rem;
                box-shadow: 0 12px 32px rgba(15, 23, 42, 0.08);
                border: 1px solid rgba(226, 232, 240, 0.9);
            }
            .login-footer {
                margin-top: 1.25rem;
                font-size: 0.75rem;
                color: #64748b;
                text-align: center;
            }
        </style>
    </head>
    <body class="antialiased">
        <div class="top-accent-bar"></div>

        <div class="login-shell">
            <div class="login-brand">
                <a href="/" class="inline-block" style="text-decoration: none;">
                    <x-application-logo class="login-logo" />
                </a>
                <h1 class="login-brand-title">{{ config('app.name', 'Toko Istianah') }}</h1>
                <p class="login-brand-subtitle">Sistem Kasir &amp; Manajemen Stok &bull; Warung Mba Ana</p>
            </div>

            <div class="login-card">
                {{ $slot }}
            </div>

            <footer class="login-footer">
                &copy; 2026 Toko Istianah &bull; Aplikasi Kasir &amp; Stok
            </footer>
        </div>
    </body>
</html>
