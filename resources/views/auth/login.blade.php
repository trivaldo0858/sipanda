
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

        {{-- Kartu Login --}}
        <div class="w-full max-w-[440px] bg-white p-12 rounded-[3rem]
            shadow-2xl shadow-slate-200/60 border border-slate-50">

            {{-- Pilihan Role --}}
            <div class="flex flex-row items-center w-full gap-1 p-1 bg-slate-100 rounded-full mb-8">

                <button type="button" data-role="Bidan"
                    class="role-button flex-1 min-w-0 h-9 rounded-full
                           flex items-center justify-center whitespace-nowrap
                           text-xs font-medium text-slate-500
                           transition-all duration-200">
                    Bidan
                </button>

                <button type="button" data-role="Posyandu"
                    class="role-button flex-1 min-w-0 h-9 rounded-full
                           flex items-center justify-center whitespace-nowrap
                           text-xs font-medium text-slate-500
                           transition-all duration-200">
                    Posyandu
                </button>

                <button type="button" data-role="OrangTua"
                    class="role-button flex-1 min-w-0 h-9 rounded-full
                           flex items-center justify-center whitespace-nowrap
                           text-xs font-medium text-slate-500
                           transition-all duration-200">
                    Orang Tua
                </button>
            </div>

            @php
                $defaultRole = old('role');
                if (!in_array($defaultRole, ['Bidan', 'Posyandu', 'OrangTua'], true)) {
                    if (request()->routeIs('posyandu.login') || old('id_posyandu') || $errors->has('id_posyandu')) {
                        $defaultRole = 'Posyandu';
                    } elseif (old('nik_anak') || old('tgl_lahir') || $errors->has('nik_anak') || $errors->has('tgl_lahir')) {
                        $defaultRole = 'OrangTua';
                    } else {
                        $defaultRole = 'Bidan';
                    }
                }
            @endphp

            {{-- Form Login --}}
            <form id="loginForm" action="{{ url('/login/bidan') }}" method="POST" class="space-y-6">
                @csrf

                <input type="hidden" name="role" id="role" value="{{ $defaultRole }}">

                {{-- Username Bidan --}}
                <div id="usernameField">
                    <label class="block text-[11px] font-bold text-slate-400
                        uppercase tracking-[2px] ml-1">
                        Username
                    </label>
                    <input type="text" name="username" id="username" value="{{ old('username') }}"
                        placeholder="Masukkan username"
                        class="w-full border-b-2 border-slate-200 focus:border-blue-600
                               outline-none py-3 text-slate-700">
                </div>

                {{-- Pilihan Posyandu --}}
                <div id="posyanduField" class="hidden">
                    <label class="block text-[11px] font-bold text-slate-400
                        uppercase tracking-[2px] ml-1">
                        Lokasi Posyandu
                    </label>
                    <select name="id_posyandu" id="id_posyandu"
                        class="w-full border-b-2 border-slate-200 focus:border-blue-600
                               outline-none py-3 bg-white text-slate-700">
                        <option value="">Pilih Posyandu</option>
                        @foreach ($posyandu as $item)
                            <option value="{{ $item->id_posyandu }}"
                                {{ old('id_posyandu') == $item->id_posyandu ? 'selected' : '' }}>
                                {{ $item->nama_posyandu }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- NIK Anak --}}
                <div id="nikField" class="hidden">
                    <label class="block text-[11px] font-bold text-slate-400
                        uppercase tracking-[2px] ml-1">
                        NIK Anak
                    </label>
                    <input type="text" name="nik_anak" id="nik_anak"
                        inputmode="numeric" maxlength="16"
                        placeholder="Masukkan NIK anak"
                        class="w-full border-b-2 border-slate-200 focus:border-blue-600
                               outline-none py-3 text-slate-700">
                </div>

                {{-- Tanggal Lahir Anak --}}
                <div id="tanggalField" class="hidden">
                    <label class="block text-[11px] font-bold text-slate-400
                        uppercase tracking-[2px] ml-1">
                        Tanggal Lahir Anak
                    </label>
                    <input type="date" name="tgl_lahir" id="tgl_lahir"
                        class="w-full border-b-2 border-slate-200 focus:border-blue-600
                               outline-none py-3 text-slate-700">
                </div>

                {{-- Password --}}
                <div id="passwordField">
                    <label for="password" class="block text-[11px] font-bold text-slate-400
                        uppercase tracking-[2px] ml-1">
                        Kata Sandi
                    </label>

                    <div class="flex items-center border-b-2 border-slate-200
                        focus-within:border-blue-600 transition-colors">

                        <input type="password" name="password" id="password"
                            placeholder="Masukkan kata sandi"
                            autocomplete="current-password"
                            class="w-full min-w-0 outline-none py-3 text-slate-700 bg-transparent">

                        <button type="button" id="togglePassword"
                            aria-label="Kata sandi kosong"
                            aria-pressed="false"
                            class="w-11 h-11 shrink-0 flex items-center justify-center
                                   text-slate-400 hover:text-blue-600
                                   active:bg-blue-50 rounded-full transition-colors
                                   focus:outline-none focus:ring-2 focus:ring-blue-200">

                            {{-- Ikon Gembok --}}
                            <svg id="lockIcon" xmlns="http://www.w3.org/2000/svg"
                                class="w-5 h-5" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="1.8">
                                <rect x="5" y="10" width="14" height="11" rx="2" />
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M8 10V7a4 4 0 018 0v3" />
                            </svg>

                            {{-- Ikon Mata --}}
                            <svg id="eyeIcon" xmlns="http://www.w3.org/2000/svg"
                                class="w-5 h-5 hidden" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M2.25 12s3.5-7 9.75-7 9.75 7 9.75 7-3.5 7-9.75 7-9.75-7-9.75-7z" />
                                <circle cx="12" cy="12" r="3" />
                            </svg>

                            {{-- Ikon Mata Tertutup --}}
                            <svg id="eyeOffIcon" xmlns="http://www.w3.org/2000/svg"
                                class="w-5 h-5 hidden" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M3 3l18 18M10.58 10.59a2 2 0 002.83 2.83" />
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M9.88 5.08A10.7 10.7 0 0112 4.75c6.25 0 9.75 7.25 9.75 7.25a15.5 15.5 0 01-3.05 3.9M6.1 6.1C3.6 7.7 2.25 12 2.25 12s3.5 7.25 9.75 7.25c1.15 0 2.2-.25 3.15-.65" />
                            </svg>
                        </button>
                    </div>
                </div>

                {{-- Cloudflare Turnstile --}}
                <div class="flex justify-center">
                    <div class="cf-turnstile"
                        data-sitekey="{{ config('services.turnstile.site_key') }}"
                        data-theme="light">
                    </div>
                </div>

                {{-- Pesan error --}}
                @if ($errors->any())
                    <div class="text-sm text-red-600">
                        {{ $errors->first() }}
                    </div>
                @endif

                {{-- Tombol Masuk --}}
                <button id="loginButton" type="submit"
                    class="w-full bg-blue-600 text-white py-5 rounded-2xl
                           font-bold shadow-lg shadow-blue-200 hover:bg-blue-700
                           hover:scale-[1.02] active:scale-[0.98]
                           transition-all duration-300 text-base
                           flex items-center justify-center gap-3">

                    <svg id="loginSpinner" class="hidden animate-spin h-5 w-5 text-white"
                        xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10"
                            stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor"
                            d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>

                    <span id="loginButtonText">Masuk</span>
                </button>
            </form>
        </div>
    </div>

    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>

    <script>
        const roleButtons = document.querySelectorAll('.role-button');
        const form = document.getElementById('loginForm');
        const roleInput = document.getElementById('role');

        const usernameField = document.getElementById('usernameField');
        const posyanduField = document.getElementById('posyanduField');
        const nikField = document.getElementById('nikField');
        const tanggalField = document.getElementById('tanggalField');
        const passwordField = document.getElementById('passwordField');

        const username = document.getElementById('username');
        const posyandu = document.getElementById('id_posyandu');
        const nik = document.getElementById('nik_anak');
        const tanggal = document.getElementById('tgl_lahir');
        const password = document.getElementById('password');

        const togglePassword = document.getElementById('togglePassword');
        const lockIcon = document.getElementById('lockIcon');
        const eyeIcon = document.getElementById('eyeIcon');
        const eyeOffIcon = document.getElementById('eyeOffIcon');

        function updatePasswordIcon() {
            const kosong = password.value.length === 0;
            const terlihat = password.type === 'text';

            if (kosong && terlihat) {
                password.type = 'password';
            }

            lockIcon.classList.toggle('hidden', !kosong);
            eyeIcon.classList.toggle('hidden', kosong || terlihat);
            eyeOffIcon.classList.toggle('hidden', kosong || !terlihat);

            togglePassword.setAttribute(
                'aria-pressed',
                String(!kosong && terlihat)
            );

            togglePassword.setAttribute(
                'aria-label',
                kosong ? 'Kata sandi kosong' :
                    terlihat ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'
            );
        }

        password.addEventListener('input', updatePasswordIcon);

        togglePassword.addEventListener('click', function () {
            if (!password.value) return;

            password.type = password.type === 'password' ? 'text' : 'password';
            updatePasswordIcon();
        });

        function pilihRole(role) {
            roleInput.value = role;

            usernameField.classList.toggle('hidden', role !== 'Bidan');
            posyanduField.classList.toggle('hidden', role !== 'Posyandu');
            nikField.classList.toggle('hidden', role !== 'OrangTua');
            tanggalField.classList.toggle('hidden', role !== 'OrangTua');
            passwordField.classList.toggle('hidden', role === 'OrangTua');

            username.required = role === 'Bidan';
            posyandu.required = role === 'Posyandu';
            nik.required = role === 'OrangTua';
            tanggal.required = role === 'OrangTua';
            password.required = role !== 'OrangTua';

            if (role === 'Bidan') {
                form.action = "{{ url('/login/bidan') }}";
            } else if (role === 'Posyandu') {
                form.action = "{{ url('/posyandu/login') }}";
            } else if (role === 'OrangTua') {
                form.action = "{{ url('/login/orang-tua') }}";
            }

            roleButtons.forEach(button => {
                const aktif = button.dataset.role === role;

                button.classList.toggle('bg-white', aktif);
                button.classList.toggle('text-blue-600', aktif);
                button.classList.toggle('text-slate-500', !aktif);
                button.classList.toggle('shadow-sm', aktif);
            });
        }

        roleButtons.forEach(button => {
            button.addEventListener('click', () => {
                pilihRole(button.dataset.role);
            });
        });

        pilihRole(@json($defaultRole));
        updatePasswordIcon();

        const loginButton = document.getElementById('loginButton');
        const loginSpinner = document.getElementById('loginSpinner');
        const loginButtonText = document.getElementById('loginButtonText');

        form.addEventListener('submit', function () {
            if (!form.checkValidity()) return;

            loginButton.disabled = true;
            loginButton.classList.add('opacity-70', 'cursor-not-allowed');
            loginButton.classList.remove('hover:scale-[1.02]');

            loginSpinner.classList.remove('hidden');
            loginButtonText.textContent = 'Memproses...';
        });
    </script>
@endsection
