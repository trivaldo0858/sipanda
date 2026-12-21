@extends('layouts.auth')

@section('title', 'Posyandu-In')

@section('content')
    <div class="min-h-screen bg-slate-50 flex flex-col justify-center items-center p-6 font-sans">

        {{-- Header --}}
        <div class="text-center mb-10">
            <h1 class="text-5xl font-black text-blue-600 tracking-tighter">
                Posyandu-In
            </h1>
            <p class="text-slate-500 font-medium text-sm mt-2">
                Sistem Posyandu Kabupaten Indramayu
            </p>
        </div>

        {{-- Login Card --}}
        <div
            class="w-full max-w-[440px] bg-white p-12 rounded-[3rem] shadow-2xl shadow-slate-200/60 border border-slate-50">

            <form action="{{ route('superadmin.login.post') }}" method="POST" class="space-y-8">
                @csrf

                {{-- Username --}}
                <div class="space-y-3">
                    <label for="username" class="block text-[11px] font-bold text-slate-400 uppercase tracking-[2px] ml-1">
                        Nama Pengguna
                    </label>

                    <div
                        class="relative flex items-center border-b-2 border-slate-100 focus-within:border-blue-600 transition-all duration-300 pb-2">
                        <input id="username" type="text" name="username" value="{{ old('username') }}"
                            placeholder="Masukkan nama pengguna" autocomplete="username"
                            aria-invalid="{{ $errors->has('username') ? 'true' : 'false' }}"
                            class="w-full bg-transparent border-none outline-none text-slate-700 placeholder:text-slate-300 py-1 px-1 font-medium">

                        {{-- Ikon User --}}
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0 text-slate-300" fill="none"
                            viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                    </div>

                    @error('username')
                        <p class="text-sm text-red-600" role="alert">
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                {{-- Password --}}
                <div class="space-y-3">
                    <label for="password" class="block text-[11px] font-bold text-slate-400 uppercase tracking-[2px] ml-1">
                        Kata Sandi
                    </label>

                    <div
                        class="relative flex items-center border-b-2 border-slate-100 focus-within:border-blue-600 transition-all duration-300 pb-2">

                        <input id="password" type="password" name="password" required placeholder="Masukkan kata sandi"
                            autocomplete="current-password" aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                            class="w-full min-w-0 bg-transparent border-none outline-none text-slate-700 placeholder:text-slate-300 py-1 px-1 font-medium">


                        <button type="button" id="togglePassword" aria-label="Tampilkan kata sandi" aria-pressed="false"
                            class="password-toggle
               w-12 h-12 shrink-0
               flex items-center justify-center
               text-slate-400 hover:text-blue-600
               rounded-full transition-colors duration-150
               focus:outline-none
               focus-visible:outline focus-visible:outline-2
               focus-visible:outline-slate-400
               active:ring-2 active:ring-blue-200">
                            <!-- KONDISI 1: PASSWORD
                                        KOSONG -->
                            <svg id="lockIcon" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"
                                fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                                stroke-linejoin="round" aria-hidden="true">
                                <rect x="5" y="11" width="14" height="10" rx="2" />
                                <path d="M8 11V7a4 4 0 0 1 8 0v4" />
                            </svg>

                            <!-- KONDISI 2: PASSWORD TERSEMBUNYI -->
                            <svg id="eyeIcon" xmlns="http://www.w3.org/2000/svg" class="hidden" width="20" height="20"
                                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M2 12s3.5-7 10-7
                               10 7 10 7-3.5 7-10 7
                               S2 12 2 12Z" />
                                <circle cx="12" cy="12" r="3" />
                            </svg>

                            <!-- KONDISI 3: PASSWORD TERLIHAT -->
                            <svg id="eyeOffIcon" xmlns="http://www.w3.org/2000/svg" class="hidden" width="20" height="20"
                                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M3 3l18 18" />

                                <path d="M10.5 5.1
                               A10 10 0 0 1 12 5
                               c6.5 0 10 7 10 7
                               a15 15 0 0 1-3.2 4.1" />

                                <path d="M6.2 6.2
                               C3.5 8.3 2 12 2 12
                               s3.5 7 10 7
                               a10 10 0 0 0 4.2-.9" />

                                <path d="M10 10
                               a2.8 2.8 0 0 0 4 4" />
                            </svg>
                        </button>
                    </div>

                    @error('password')
                        <p class="text-sm text-red-600" role="alert">
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                {{-- Cloudflare Turnstile --}}
                <div class="flex justify-center">
                    <div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}" data-theme="light">
                    </div>
                </div>

                {{-- Tombol Masuk --}}
                <div class="pt-4">
                    <button id="loginButton" type="submit"
                        class="w-full bg-blue-600 text-white py-5 rounded-2xl font-bold shadow-lg shadow-blue-200 hover:bg-blue-700 hover:scale-[1.02] active:scale-[0.98] transition-all duration-300 text-base flex items-center justify-center gap-3">

                        <svg id="loginSpinner" class="hidden animate-spin h-5 w-5 text-white"
                            xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4">
                            </circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z">
                            </path>
                        </svg>

                        <span id="loginButtonText">Masuk</span>
                    </button>
                </div>

                <script>
                    const passwordInput = document.getElementById('password');
                    const togglePassword = document.getElementById('togglePassword');
                    const lockIcon = document.getElementById('lockIcon');
                    const eyeIcon = document.getElementById('eyeIcon');
                    const eyeOffIcon = document.getElementById('eyeOffIcon');

                    function updatePasswordIcon() {
                        const kosong = passwordInput.value.length === 0;
                        const terlihat = passwordInput.type === 'text';

                        if (kosong && terlihat) {
                            passwordInput.type = 'password';
                        }

                        lockIcon.classList.toggle('hidden', !kosong);
                        eyeIcon.classList.toggle('hidden', kosong || terlihat);
                        eyeOffIcon.classList.toggle('hidden', kosong || !terlihat);

                        togglePassword.setAttribute('aria-pressed', String(!kosong && terlihat));

                        togglePassword.setAttribute(
                            'aria-label',
                            kosong
                                ? 'Kata sandi kosong'
                                : terlihat
                                    ? 'Sembunyikan kata sandi'
                                    : 'Tampilkan kata sandi'
                        );
                    }

                    passwordInput.addEventListener('input', updatePasswordIcon);

                    togglePassword.addEventListener('click', function () {
                        if (!passwordInput.value) return;

                        passwordInput.type = passwordInput.type === 'password' ? 'text' : 'password';

                        updatePasswordIcon();
                    });

                    const loginForm = document.querySelector('form');
                    const loginButton = document.getElementById('loginButton');
                    const loginSpinner = document.getElementById('loginSpinner');
                    const loginButtonText = document.getElementById('loginButtonText');

                    loginForm.addEventListener('submit', function () {
                        if (!loginForm.checkValidity()) return;

                        loginButton.disabled = true;
                        loginButton.classList.add('opacity-70', 'cursor-not-allowed');
                        loginButton.classList.remove('hover:scale-[1.02]');

                        loginSpinner.classList.remove('hidden');
                        loginButtonText.textContent = 'Memproses...';
                    });

                    updatePasswordIcon();
                </script>

            </form>
        </div>
    </div>

    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
@endsection