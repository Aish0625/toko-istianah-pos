<x-guest-layout>
    <style>
        .login-form-header {
            margin-bottom: 1.25rem;
        }
        .login-form-title {
            margin: 0;
            font-size: 1.125rem;
            font-weight: 700;
            color: #0f172a;
        }
        .login-form-desc {
            margin: 0.25rem 0 0;
            font-size: 0.82rem;
            color: #64748b;
            line-height: 1.45;
        }
        .field-label {
            display: block;
            font-size: 0.85rem;
            font-weight: 600;
            color: #334155;
            margin-bottom: 0.375rem;
        }
        .field-input {
            width: 100%;
            border: 1px solid #cbd5e1;
            border-radius: 12px;
            padding: 0.65rem 0.9rem;
            font-size: 0.95rem;
            color: #0f172a;
            background-color: #ffffff;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
            outline: none;
        }
        .field-input:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.18);
        }
        .password-wrap {
            position: relative;
        }
        .password-input {
            padding-right: 2.75rem;
        }
        .password-toggle-btn {
            position: absolute;
            top: 50%;
            right: 0.55rem;
            transform: translateY(-50%);
            background: transparent;
            border: 0;
            padding: 0.35rem;
            color: #64748b;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
        }
        .password-toggle-btn:hover,
        .password-toggle-btn:focus {
            color: #2563eb;
            outline: none;
        }
        .login-options {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            margin-top: 1rem;
            flex-wrap: wrap;
        }
        .remember-label {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            font-size: 0.85rem;
            color: #475569;
            cursor: pointer;
            user-select: none;
        }
        .remember-checkbox {
            width: 1rem;
            height: 1rem;
            border-radius: 4px;
            accent-color: #2563eb;
            cursor: pointer;
        }
        .forgot-link {
            font-size: 0.85rem;
            font-weight: 500;
            color: #2563eb;
            text-decoration: none;
        }
        .forgot-link:hover {
            color: #1d4ed8;
            text-decoration: underline;
        }
        .btn-login-submit {
            width: 100%;
            margin-top: 1.35rem;
            padding: 0.78rem 1rem;
            border: 0;
            border-radius: 12px;
            background: linear-gradient(135deg, #0d6efd 0%, #2563eb 100%);
            color: #ffffff;
            font-size: 0.98rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.28);
            transition: transform 0.1s ease, filter 0.15s ease;
        }
        .btn-login-submit:hover {
            filter: brightness(0.95);
        }
        .btn-login-submit:active {
            transform: scale(0.99);
        }
    </style>

    <div class="login-form-header">
        <h2 class="login-form-title">Silakan Masuk</h2>
        <p class="login-form-desc">Masukkan akun kasir untuk mulai mencatat transaksi.</p>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <!-- Email Address -->
        <div>
            <label for="email" class="field-label">Email</label>
            <input id="email"
                   class="field-input"
                   type="email"
                   name="email"
                   value="{{ old('email') }}"
                   placeholder="nama@contoh.com"
                   required
                   autofocus
                   autocomplete="username">
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <label for="password" class="field-label">Kata Sandi</label>
            <div class="password-wrap">
                <input id="password"
                       class="field-input password-input"
                       type="password"
                       name="password"
                       placeholder="Masukkan kata sandi"
                       required
                       autocomplete="current-password">
                <button type="button"
                        id="toggle-password-btn"
                        class="password-toggle-btn"
                        aria-label="Lihat kata sandi"
                        title="Lihat / Sembunyikan Kata Sandi">
                    <svg id="eye-icon-show" xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.75-6.75 9.75-6.75S21.75 12 21.75 12s-3.75 6.75-9.75 6.75S2.25 12 2.25 12z" />
                        <circle cx="12" cy="12" r="3" />
                    </svg>
                    <svg id="eye-icon-hide" xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" style="display: none;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.58 10.58a2 2 0 002.83 2.83M9.88 5.09A9.77 9.77 0 0112 4.5c6 0 9.75 7.5 9.75 7.5a17.3 17.3 0 01-3.11 4.19M6.61 6.61A17.2 17.2 0 002.25 12s3.75 7.5 9.75 7.5a9.7 9.7 0 004.12-.9" />
                    </svg>
                </button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Remember Me & Forgot Password -->
        <div class="login-options">
            <label for="remember_me" class="remember-label">
                <input id="remember_me" type="checkbox" class="remember-checkbox" name="remember">
                <span>Ingat saya</span>
            </label>

            @if (Route::has('password.request'))
                <a class="forgot-link" href="{{ route('password.request') }}">
                    Lupa kata sandi?
                </a>
            @endif
        </div>

        <!-- Submit Button -->
        <button type="submit" class="btn-login-submit">
            <span>Masuk</span>
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
            </svg>
        </button>
    </form>

    <script>
        (function () {
            const btn = document.getElementById('toggle-password-btn');
            const input = document.getElementById('password');
            const iconShow = document.getElementById('eye-icon-show');
            const iconHide = document.getElementById('eye-icon-hide');
            if (!btn || !input) return;

            btn.addEventListener('click', function () {
                const isHidden = input.type === 'password';
                input.type = isHidden ? 'text' : 'password';
                if (iconShow) iconShow.style.display = isHidden ? 'none' : 'block';
                if (iconHide) iconHide.style.display = isHidden ? 'block' : 'none';
            });
        })();
    </script>
</x-guest-layout>
