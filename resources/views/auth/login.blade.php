<x-guest-layout>
    <header class="login-head">
        <div class="login-logo" aria-hidden="true">C</div>
        <h1 class="login-title">{{ config('app.name', 'Mini CRM') }}</h1>
        <p class="login-subtitle">{{ __('Masuk untuk melanjutkan') }}</p>
    </header>

    <!-- Session Status -->
    <x-auth-session-status class="login-status" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="login-form" data-login-form>
        @csrf

        <!-- Email atau Username -->
        <div class="login-group">
            <x-input-label for="email" :value="__('Email')" />
            <div class="login-field @error('email') is-invalid @enderror">
                <input id="email"
                       class="login-input"
                       type="text"
                       name="email"
                       value="{{ old('email') }}"
                       required
                       autofocus
                       autocomplete="username"
                       autocapitalize="none"
                       spellcheck="false"
                       @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            </div>
            <x-input-error id="email-error" :messages="$errors->get('email')" />
        </div>

        <!-- Password -->
        <div class="login-group">
            <x-input-label for="password" :value="__('Password')" />
            <div class="login-field @error('password') is-invalid @enderror">
                <input id="password"
                       class="login-input"
                       type="password"
                       name="password"
                       required
                       autocomplete="current-password"
                       data-caps-source
                       @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                <button type="button"
                        class="login-eye"
                        data-toggle-password="#password"
                        aria-controls="password"
                        aria-pressed="false"
                        aria-label="{{ __('Tampilkan kata sandi') }}"
                        data-label-show="{{ __('Tampilkan kata sandi') }}"
                        data-label-hide="{{ __('Sembunyikan kata sandi') }}">
                    {{-- Ikon outline "eye" / "eye-slash" (Bootstrap Icons) --}}
                    <svg data-eye-open xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                        <path d="M16 8s-3-5.5-8-5.5S0 8 0 8s3 5.5 8 5.5S16 8 16 8M1.173 8a13 13 0 0 1 1.66-2.043C4.12 4.668 5.88 3.5 8 3.5s3.879 1.168 5.168 2.457A13 13 0 0 1 14.828 8q-.086.13-.195.288c-.335.48-.83 1.12-1.465 1.755C11.879 11.332 10.119 12.5 8 12.5s-3.879-1.168-5.168-2.457A13 13 0 0 1 1.172 8z"/>
                        <path d="M8 5.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5M4.5 8a3.5 3.5 0 1 1 7 0 3.5 3.5 0 0 1-7 0"/>
                    </svg>
                    <svg data-eye-closed class="hidden" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                        <path d="M13.359 11.238C15.06 9.72 16 8 16 8s-3-5.5-8-5.5a7 7 0 0 0-2.79.588l.77.771A6 6 0 0 1 8 3.5c2.12 0 3.879 1.168 5.168 2.457A13 13 0 0 1 14.828 8q-.086.13-.195.288c-.335.48-.83 1.12-1.465 1.755q-.247.248-.517.486z"/>
                        <path d="M11.297 9.176a3.5 3.5 0 0 0-4.474-4.474l.823.823a2.5 2.5 0 0 1 2.829 2.829zm-2.943 1.299.822.822a3.5 3.5 0 0 1-4.474-4.474l.823.823a2.5 2.5 0 0 0 2.829 2.829"/>
                        <path d="M3.35 5.47q-.27.24-.518.487A13 13 0 0 0 1.172 8l.195.288c.335.48.83 1.12 1.465 1.755C4.121 11.332 5.881 12.5 8 12.5c.716 0 1.39-.133 2.02-.36l.77.772A7 7 0 0 1 8 13.5C3 13.5 0 8 0 8s.939-1.721 2.641-3.238l.708.709zm10.296 8.884-12-12 .708-.708 12 12z"/>
                    </svg>
                </button>
            </div>
            <p class="login-hint" data-caps-hint role="status" hidden>{{ __('Caps Lock aktif') }}</p>
            <x-input-error id="password-error" :messages="$errors->get('password')" />
        </div>

        <!-- Remember Me -->
        <label for="remember_me" class="login-remember">
            <input id="remember_me" type="checkbox" class="login-checkbox" name="remember" @checked(old('remember'))>
            <span>{{ __('Ingat saya') }}</span>
        </label>

        <x-primary-button data-loading-text="{{ __('Memproses…') }}">
            {{ __('Login') }}
        </x-primary-button>
    </form>
</x-guest-layout>
