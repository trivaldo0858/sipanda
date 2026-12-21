{{-- resources/views/superadmin/pengguna/form.blade.php --}}
@extends('layouts.superadmin')

@section('title', $pengguna_single ?? false ? 'Edit Akun Pengguna' : 'Registrasi Akun Pengguna')

@section('content')
    @php
        $userEdit = $pengguna_single ?? null;
        $isEdit = $userEdit !== null;

        $namaLengkap = old('nama', $userEdit?->bidan?->nama_bidan ?? '');
        $username = old('username', $userEdit?->username ?? '');
        $nipTersimpan = $userEdit?->bidan?->nip;

$nip = old(
    'nip',
    $nipTersimpan && !str_starts_with($nipTersimpan, 'NIP-')
        ? $nipTersimpan
        : ''
);
        $noTelp = old('no_telp', $userEdit?->bidan?->no_telp ?? '');
        $alamatPraktik = old('alamat_praktik', $userEdit?->bidan?->alamat_praktik ?? '');
        $idPosyanduTerpilih = old('id_posyandu', $wilayahTugasBidan ?? []);
        $idPosyanduTerpilih = is_array($idPosyanduTerpilih)
            ? array_map('strval', $idPosyanduTerpilih)
            : [];
    @endphp

    <div class="mx-auto max-w-6xl space-y-5 pb-10">

        {{-- HEADER --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold leading-8 text-slate-800">
                    {{ $isEdit ? 'Edit Akun Pengguna' : 'Registrasi Akun Pengguna' }}
                </h1>

                <p class="mt-1 text-sm leading-6 text-slate-500">
                    Lengkapi informasi akun pengguna sesuai data yang tersedia.
                </p>
            </div>

            <a href="{{ route('superadmin.pengguna.index') }}"
                class="inline-flex h-11 shrink-0 items-center justify-center gap-2 rounded-xl bg-[#155DFC] px-5 text-sm font-semibold text-white transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-300 focus:ring-offset-2">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m15 18-6-6 6-6" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h12" />
                </svg>

                Kembali ke Daftar
            </a>
        </div>

        {{-- ERROR VALIDASI --}}
        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-red-700">
                <p class="mb-2 text-sm font-semibold">
                    Periksa kembali data yang dimasukkan.
                </p>

                <ul class="ml-5 list-disc space-y-1 text-sm">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ $isEdit
        ? route('superadmin.pengguna.update', $userEdit->id_user)
        : route('superadmin.pengguna.store') }}" class="space-y-5">
            @csrf

            @if ($isEdit)
                @method('PUT')
            @endif

            <input type="hidden" name="role" value="Bidan">

            {{-- KARTU FORM --}}
            <div class="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm">

                <div class="space-y-7 p-5 sm:p-7 lg:p-8">

                    {{-- INFORMASI DASAR --}}
                    <section class="space-y-5">
                        <div>
                            <h2 class="text-base font-bold text-slate-800">
                                Informasi Pengguna
                            </h2>

                            <p class="mt-1 text-sm text-slate-500">
                                Masukkan identitas dan informasi akun Bidan.
                            </p>
                        </div>

                        {{-- NAMA DAN USERNAME --}}
                        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">

                            <div>
                                <label for="nama" class="mb-2 block text-sm font-semibold text-slate-700">
                                    Nama Lengkap <span class="text-red-500">*</span>
                                </label>

                                <input id="nama" type="text" name="nama" value="{{ $namaLengkap }}"
                                    placeholder="Contoh: Siti Aminah, S.Tr.Keb" autocomplete="name" required
                                    class="h-12 w-full rounded-xl border-0 bg-[#F2F3FF] px-4 text-sm text-slate-800 outline-none transition placeholder:text-[#737687] focus:ring-2 focus:ring-blue-200">

                                <p class="mt-2 text-xs leading-5 text-slate-500">
                                    Gunakan nama resmi beserta gelar profesi kebidanan.
                                </p>
                            </div>

                            <div>
                                <label for="username" class="mb-2 block text-sm font-semibold text-slate-700">
                                    Username <span class="text-red-500">*</span>
                                </label>

                                <input id="username" type="text" name="username" value="{{ $username }}"
                                    placeholder="Contoh: bidan.siti" autocomplete="username" pattern="[a-z0-9._]+"
                                    title="Gunakan huruf kecil, angka, titik, dan garis bawah tanpa spasi." maxlength="255"
                                    required
                                    class="h-12 w-full rounded-xl border-0 bg-[#F2F3FF] px-4 text-sm text-slate-800 outline-none transition placeholder:text-[#737687] focus:ring-2 focus:ring-blue-200">

                                <p class="mt-2 text-xs leading-5 text-slate-500">
                                    Gunakan huruf kecil tanpa spasi. Huruf, angka, titik, dan garis bawah.
                                </p>
                            </div>
                        </div>

                        {{-- NIP DAN NOMOR TELEPON --}}
                        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">

                            <div>
                                <label for="nip" class="mb-2 block text-sm font-semibold text-slate-700">
                                    NIP Bidan
                                </label>

                                <input
    id="nip"
    type="text"
    name="nip"
    value="{{ $nip }}"
    placeholder="Masukkan NIP bidan"
    maxlength="18"
    inputmode="numeric"
    pattern="[0-9]{18}"
    title="NIP harus terdiri dari tepat 18 digit angka."
    class="h-12 w-full rounded-xl border-0 bg-[#F2F3FF] px-4 text-sm text-slate-800 outline-none transition placeholder:text-[#737687] focus:ring-2 focus:ring-blue-200">

                                <p class="mt-2 text-xs leading-5 text-slate-500">
                                    Isi jika bidan memiliki NIP.
                                </p>
                            </div>

                            <div>
                                <label for="no_telp" class="mb-2 block text-sm font-semibold text-slate-700">
                                    Nomor Telepon
                                </label>

                                <input id="no_telp" type="tel" name="no_telp" value="{{ $noTelp }}"
                                    placeholder="Masukkan nomor telepon" autocomplete="tel"
                                    class="h-12 w-full rounded-xl border-0 bg-[#F2F3FF] px-4 text-sm text-slate-800 outline-none transition placeholder:text-[#737687] focus:ring-2 focus:ring-blue-200">

                                <p class="mt-2 text-xs leading-5 text-slate-500">
                                    Nomor yang dapat dihubungi jika diperlukan.
                                </p>
                            </div>
                        </div>

                        
{{-- ALAMAT PRAKTIK --}}
<div>
    <label for="alamat_praktik" class="mb-2 block text-sm font-semibold text-slate-700">
        Alamat Praktik Bidan <span class="text-red-500">*</span>
    </label>

    <textarea
        id="alamat_praktik"
        name="alamat_praktik"
        rows="3"
        maxlength="2000"
        placeholder="Masukkan alamat lengkap tempat praktik Bidan"
        required
        class="w-full rounded-xl border-0 bg-[#F2F3FF] px-4 py-3 text-sm text-slate-800 outline-none transition placeholder:text-[#737687] focus:ring-2 focus:ring-blue-200">{{ $alamatPraktik }}</textarea>

    <p class="mt-2 text-xs leading-5 text-slate-500">
        Alamat ini digunakan sebagai informasi lokasi pelayanan imunisasi.
    </p>
</div>


                    </section>

                    {{-- KEAMANAN AKUN --}}
                    <section class="space-y-5 border-t border-slate-100 pt-6">
                        <div>
                            <h2 class="text-base font-bold text-slate-800">
                                Keamanan Akun
                            </h2>

                            <p class="mt-1 text-sm leading-6 text-slate-500">
                                {{ $isEdit
        ? 'Kosongkan kata sandi jika tidak ingin mengubahnya.'
        : 'Buat kata sandi untuk digunakan saat login.' }}
                            </p>
                        </div>

                        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">

                            {{-- PASSWORD --}}
                            <div>
                                <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                                    <label for="password" class="text-sm font-semibold text-slate-700">
                                        Password
                                        @unless ($isEdit)
                                            <span class="text-red-500">*</span>
                                        @endunless
                                    </label>

                                    <span class="rounded-lg bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700">
                                        Min. 8 karakter
                                    </span>
                                </div>

                                <div class="flex h-12 items-center rounded-xl bg-[#F2F3FF] transition focus-within:ring-2 focus-within:ring-blue-200">
                                    <input id="password" type="password" name="password"
                                        placeholder="{{ $isEdit ? 'Kosongkan jika tidak diubah' : 'Masukkan password' }}"
                                        autocomplete="new-password" {{ $isEdit ? '' : 'required' }} minlength="8"
                                        pattern="(?=.*[A-Za-z])(?=.*[0-9]).{8,}"
                                        title="Password minimal 8 karakter dan harus mengandung huruf serta angka."
                                        class="h-full w-full min-w-0 rounded-xl border-0 bg-transparent px-4 text-sm text-slate-800 outline-none placeholder:text-[#737687]">
                                    <button
                                        type="button"
                                        id="togglePasswordBidan"
                                        aria-label="Tampilkan password"
                                        aria-pressed="false"
                                        class="flex h-full shrink-0 items-center px-3 text-slate-400 transition hover:text-slate-600"
                                    >
                                        <svg id="eyeIconPasswordBidan" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        <svg id="eyeOffIconPasswordBidan" xmlns="http://www.w3.org/2000/svg" class="hidden h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.477 0-8.268-2.943-9.542-7a9.956 9.956 0 012.223-3.592M6.228 6.228A9.956 9.956 0 0112 5c4.477 0 8.268 2.943 9.542 7a9.965 9.965 0 01-4.293 5.032M15 12a3 3 0 00-3-3m0 0a2.96 2.96 0 00-2.12.879M12 9l-6 6m9-3a3 3 0 01-2.12 2.121M3 3l18 18" />
                                        </svg>
                                    </button>
                                </div>

                                <p class="mt-2 text-xs leading-5 text-slate-500">
                                    Minimal 8 karakter. Gunakan kombinasi huruf dan angka.
                                </p>
                            </div>

                            {{-- KONFIRMASI PASSWORD --}}
                            <div>
                                <label for="password_confirmation" class="mb-2 block text-sm font-semibold text-slate-700">
                                    Konfirmasi Password
                                    @unless ($isEdit)
                                        <span class="text-red-500">*</span>
                                    @endunless
                                </label>

                                <div class="flex h-12 items-center rounded-xl bg-[#F2F3FF] transition focus-within:ring-2 focus-within:ring-blue-200">
                                    <input id="password_confirmation" type="password" name="password_confirmation"
                                        placeholder="Masukkan kembali password" autocomplete="new-password" {{ $isEdit ? '' : 'required' }} minlength="8" pattern="(?=.*[A-Za-z])(?=.*[0-9]).{8,}"
                                        title="Password minimal 8 karakter dan harus mengandung huruf serta angka."
                                        class="h-full w-full min-w-0 rounded-xl border-0 bg-transparent px-4 text-sm text-slate-800 outline-none placeholder:text-[#737687]">
                                    <button
                                        type="button"
                                        id="togglePasswordKonfirmasiBidan"
                                        aria-label="Tampilkan konfirmasi password"
                                        aria-pressed="false"
                                        class="flex h-full shrink-0 items-center px-3 text-slate-400 transition hover:text-slate-600"
                                    >
                                        <svg id="eyeIconKonfirmasiBidan" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        <svg id="eyeOffIconKonfirmasiBidan" xmlns="http://www.w3.org/2000/svg" class="hidden h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.477 0-8.268-2.943-9.542-7a9.956 9.956 0 012.223-3.592M6.228 6.228A9.956 9.956 0 0112 5c4.477 0 8.268 2.943 9.542 7a9.965 9.965 0 01-4.293 5.032M15 12a3 3 0 00-3-3m0 0a2.96 2.96 0 00-2.12.879M12 9l-6 6m9-3a3 3 0 01-2.12 2.121M3 3l18 18" />
                                        </svg>
                                    </button>
                                </div>

                                <p class="mt-2 text-xs leading-5 text-slate-500">
                                    Pastikan password sama persis.
                                </p>
                            </div>
                        </div>
                    </section>

                    {{-- WILAYAH TUGAS --}}
                    <section class="space-y-4 border-t border-slate-100 pt-6">
                        <div>
                            <h2 class="text-base font-bold text-slate-800">
                                Wilayah Tugas
                            </h2>

                            <p class="mt-1 text-sm leading-6 text-slate-500">
                                Pilih seluruh Posyandu tempat bidan bertugas.
                            </p>
                        </div>

                        <div class="relative" id="wilayah-multiselect">
                            <label class="mb-2 block text-sm font-semibold text-slate-700">
                                Wilayah Tugas <span class="text-red-500">*</span>
                            </label>

                            {{-- INPUT MULTI-SELECT --}}
                            <div
                                class="flex min-h-12 w-full items-center gap-2 rounded-xl border border-slate-200 bg-[#F2F3FF] px-3 py-2 transition focus-within:ring-2 focus-within:ring-blue-200">
                                <div id="wilayah-selected-tags" class="flex min-h-8 flex-1 flex-wrap items-center gap-2">
                                    <span class="text-sm text-slate-400" id="wilayah-placeholder">
                                        Pilih Posyandu
                                    </span>
                                </div>

                                <button type="button" id="wilayah-dropdown-button" aria-label="Buka daftar Posyandu"
                                    aria-expanded="false"
                                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-500 transition hover:bg-white">
                                    <svg id="wilayah-dropdown-icon" class="h-5 w-5 transition-transform" fill="none"
                                        viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="m19 9-7 7-7-7" />
                                    </svg>
                                </button>
                            </div>

                            {{-- DAFTAR POSYANDU --}}
                            <div id="wilayah-dropdown-list"
                                class="absolute z-30 mt-2 hidden max-h-64 w-full overflow-y-auto rounded-xl border border-slate-200 bg-white p-2 shadow-lg">
                                @forelse ($posyanduList as $item)
                                    <label
                                        class="flex cursor-pointer items-center gap-3 rounded-lg px-3 py-2.5 transition hover:bg-blue-50">
                                        <input type="checkbox" name="id_posyandu[]" value="{{ $item->id_posyandu }}"
                                            data-label="{{ $item->nama_posyandu }}"
                                            class="wilayah-checkbox h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                                            {{ in_array((string) $item->id_posyandu, $idPosyanduTerpilih, true) ? 'checked' : '' }}>

                                        <span class="text-sm text-slate-700">
                                            {{ $item->nama_posyandu }}
                                        </span>
                                    </label>
                                @empty
                                    <p class="px-3 py-4 text-sm text-slate-500">
                                        Belum ada data Posyandu.
                                    </p>
                                @endforelse
                            </div>

                            <p class="mt-2 text-xs leading-5 text-slate-500">
                                Kamu dapat memilih lebih dari satu Posyandu.
                            </p>

                            @error('id_posyandu')
                                <p class="mt-2 text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>
                    </section>

                    {{-- JADWAL PELAYANAN --}}
                    <section class="space-y-4 border-t border-slate-100 pt-6">
                        @php
                            $hariMap = [
                                1 => 'Senin',
                                2 => 'Selasa',
                                3 => 'Rabu',
                                4 => 'Kamis',
                                5 => 'Jumat',
                                6 => 'Sabtu',
                                7 => 'Minggu',
                            ];

                            $jadwalRows = old('jadwal');

                            if (!is_array($jadwalRows)) {
                                $jadwalRows = isset($jadwalBidan)
                                    ? $jadwalBidan->map(fn($j) => [
                                        'hari' => $j->hari,
                                        'jam_mulai' => substr($j->jam_mulai, 0, 5),
                                        'jam_selesai' => substr($j->jam_selesai, 0, 5),
                                    ])->values()->all()
                                    : [];
                            }

                            if (empty($jadwalRows) && !$isEdit) {
                                $jadwalRows = [
                                    [
                                        'hari' => 1,
                                        'jam_mulai' => '08:00',
                                        'jam_selesai' => '11:00',
                                    ]
                                ];
                            }
                        @endphp

                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h2 class="text-base font-bold text-slate-800">
                                    Jadwal Pelayanan Bidan <span class="text-red-500">*</span>
                                </h2>

                                <p class="mt-1 text-sm leading-6 text-slate-500">
                                    Jadwal rutin mingguan untuk layanan Live Chat. Wajib diisi saat registrasi Bidan.
                                </p>
                            </div>

                            <button type="button" id="add-jadwal-row"
                                class="inline-flex items-center rounded-xl border border-blue-200 bg-blue-50 px-3 py-2 text-xs font-semibold text-[#155DFC] hover:bg-blue-100">
                                Tambah Jadwal
                            </button>
                        </div>

                        <div id="jadwal-rows" class="space-y-3">
                            @foreach ($jadwalRows as $i => $row)
                                <div
                                    class="jadwal-row grid grid-cols-1 gap-3 rounded-xl border border-slate-200 p-3 md:grid-cols-[1fr_1fr_1fr_auto] md:items-end">
                                    <div>
                                        <label class="mb-1 block text-xs font-semibold text-slate-600">
                                            Hari
                                        </label>

                                        <select name="jadwal[{{ $i }}][hari]"
                                            class="h-11 w-full rounded-xl bg-[#F2F3FF] px-3 text-sm" required>
                                            @foreach ($hariMap as $val => $label)
                                                <option value="{{ $val }}" {{ (int) ($row['hari'] ?? 0) === $val ? 'selected' : '' }}>
                                                    {{ $label }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div>
                                        <label class="mb-1 block text-xs font-semibold text-slate-600">
                                            Jam Mulai
                                        </label>

                                        <input type="time" name="jadwal[{{ $i }}][jam_mulai]"
                                            value="{{ $row['jam_mulai'] ?? '' }}"
                                            class="h-11 w-full rounded-xl bg-[#F2F3FF] px-3 text-sm" required>
                                    </div>

                                    <div>
                                        <label class="mb-1 block text-xs font-semibold text-slate-600">
                                            Jam Selesai
                                        </label>

                                        <input type="time" name="jadwal[{{ $i }}][jam_selesai]"
                                            value="{{ $row['jam_selesai'] ?? '' }}"
                                            class="h-11 w-full rounded-xl bg-[#F2F3FF] px-3 text-sm" required>
                                    </div>

                                    <div class="flex md:justify-end">
                                        <button type="button"
                                            class="remove-jadwal-row h-11 rounded-xl border border-slate-200 px-3 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                                            Hapus
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <template id="jadwal-row-template">
                            <div
                                class="jadwal-row grid grid-cols-1 gap-3 rounded-xl border border-slate-200 p-3 md:grid-cols-[1fr_1fr_1fr_auto] md:items-end">
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-slate-600">
                                        Hari
                                    </label>

                                    <select data-name="hari" class="h-11 w-full rounded-xl bg-[#F2F3FF] px-3 text-sm"
                                        required>
                                        @foreach ($hariMap as $val => $label)
                                            <option value="{{ $val }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-slate-600">
                                        Jam Mulai
                                    </label>

                                    <input type="time" data-name="jam_mulai"
                                        class="h-11 w-full rounded-xl bg-[#F2F3FF] px-3 text-sm" required>
                                </div>

                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-slate-600">
                                        Jam Selesai
                                    </label>

                                    <input type="time" data-name="jam_selesai"
                                        class="h-11 w-full rounded-xl bg-[#F2F3FF] px-3 text-sm" required>
                                </div>

                                <div class="flex md:justify-end">
                                    <button type="button"
                                        class="remove-jadwal-row h-11 rounded-xl border border-slate-200 px-3 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                                        Hapus
                                    </button>
                                </div>
                            </div>
                        </template>
                    </section>

                    {{-- PEMBERITAHUAN SISTEM --}}
                    <div class="flex gap-3 rounded-xl border border-blue-100 bg-blue-50/70 p-4">
                        <div
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-100 text-blue-700">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M12 8v4m0 4h.01M10.3 3.9l-7 12.1A2 2 0 005 19h14a2 2 0 001.7-3l-7-12.1a2 2 0 00-3.4 0z" />
                            </svg>
                        </div>

                        <div>
                            <h3 class="text-sm font-bold text-slate-800">
                                Pemberitahuan Sistem
                            </h3>

                            <p class="mt-1 text-sm leading-6 text-slate-600">
                                Akun Bidan akan terdaftar pada sistem dan dapat ditugaskan sebagai
                                Bidan Pendamping pada Posyandu di wilayah kerja terkait di seluruh
                                Kabupaten Indramayu.
                            </p>
                        </div>
                    </div>

                    <p class="text-xs text-slate-500">
                        <span class="text-red-500">*</span>
                        Semua field bertanda bintang wajib diisi.
                    </p>
                </div>

                {{-- FOOTER FORM --}}
                <div
                    class="flex flex-col-reverse gap-3 border-t border-slate-100 bg-slate-50/70 px-5 py-5 sm:flex-row sm:justify-end sm:px-7 lg:px-8">

                    <a href="{{ route('superadmin.pengguna.index') }}"
                        class="inline-flex h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-6 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-slate-200">
                        Batal
                    </a>

                    <button type="submit"
                        class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-[#155DFC] px-6 text-sm font-semibold text-white transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-300 focus:ring-offset-2">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>

                        {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Bidan' }}
                    </button>
                </div>
            </div>
        </form>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {

                // NORMALISASI USERNAME
                const usernameInput = document.getElementById('username');

                if (usernameInput) {
                    usernameInput.addEventListener('input', function () {
                        this.value = this.value.replace(/[^a-z0-9._]/g, '');
                    });
                }
// NORMALISASI NIP
const nipInput = document.getElementById('nip');

if (nipInput) {
    nipInput.addEventListener('input', function () {
        this.value = this.value.replace(/\D/g, '').slice(0, 18);
    });
}
                // MULTI-SELECT WILAYAH TUGAS
                const wilayahContainer = document.getElementById('wilayah-multiselect');
                const wilayahButton = document.getElementById('wilayah-dropdown-button');
                const wilayahList = document.getElementById('wilayah-dropdown-list');
                const wilayahTags = document.getElementById('wilayah-selected-tags');
                const wilayahIcon = document.getElementById('wilayah-dropdown-icon');
                const wilayahCheckboxes = document.querySelectorAll('.wilayah-checkbox');

                function renderWilayahTerpilih() {
                    wilayahTags.innerHTML = '';

                    const checkboxTerpilih = Array.from(wilayahCheckboxes)
                        .filter(checkbox => checkbox.checked);

                    if (checkboxTerpilih.length === 0) {
                        const placeholder = document.createElement('span');

                        placeholder.className = 'text-sm text-slate-400';
                        placeholder.textContent = 'Pilih Posyandu';

                        wilayahTags.appendChild(placeholder);

                        return;
                    }

                    checkboxTerpilih.forEach(checkbox => {
                        const tag = document.createElement('span');

                        tag.className = 'inline-flex items-center gap-1 rounded-lg bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 shadow-sm';

                        const nama = document.createElement('span');
                        nama.textContent = checkbox.dataset.label;

                        const hapus = document.createElement('button');

                        hapus.type = 'button';
                        hapus.dataset.removeValue = checkbox.value;
                        hapus.setAttribute('aria-label', 'Hapus ' + checkbox.dataset.label);
                        hapus.className = 'flex h-4 w-4 items-center justify-center rounded-full text-slate-500 transition hover:bg-slate-200 hover:text-red-500';
                        hapus.textContent = '×';

                        tag.appendChild(nama);
                        tag.appendChild(hapus);

                        wilayahTags.appendChild(tag);
                    });
                }

                function bukaDropdown() {
                    wilayahList.classList.remove('hidden');
                    wilayahButton.setAttribute('aria-expanded', 'true');
                    wilayahIcon.classList.add('rotate-180');
                }

                function tutupDropdown() {
                    wilayahList.classList.add('hidden');
                    wilayahButton.setAttribute('aria-expanded', 'false');
                    wilayahIcon.classList.remove('rotate-180');
                }

                if (wilayahContainer && wilayahButton && wilayahList && wilayahTags) {

                    // BUKA DAN TUTUP DROPDOWN
                    wilayahButton.addEventListener('click', function () {
                        const dropdownTerbuka = !wilayahList.classList.contains('hidden');

                        if (dropdownTerbuka) {
                            tutupDropdown();
                        } else {
                            bukaDropdown();
                        }
                    });

                    // PERUBAHAN CHECKBOX
                    wilayahCheckboxes.forEach(checkbox => {
                        checkbox.addEventListener('change', renderWilayahTerpilih);
                    });

                    // HAPUS CHIP
                    wilayahTags.addEventListener('click', function (event) {
                        const tombolHapus = event.target.closest('[data-remove-value]');

                        if (!tombolHapus) return;

                        const checkbox = Array.from(wilayahCheckboxes).find(
                            item => item.value === tombolHapus.dataset.removeValue
                        );

                        if (checkbox) {
                            checkbox.checked = false;
                            renderWilayahTerpilih();
                        }
                    });

                    // TUTUP JIKA KLIK DI LUAR DROPDOWN
                    document.addEventListener('click', function (event) {
                        if (!wilayahContainer.contains(event.target)) {
                            tutupDropdown();
                        }
                    });

                    // TAMPILKAN PILIHAN AWAL
                    renderWilayahTerpilih();
                }

                // JADWAL PELAYANAN
                const rows = document.getElementById('jadwal-rows');
                const addBtn = document.getElementById('add-jadwal-row');
                const tpl = document.getElementById('jadwal-row-template');

                if (!rows || !addBtn || !tpl) return;

                function reindex() {
                    rows.querySelectorAll('.jadwal-row').forEach((row, i) => {
                        row.querySelectorAll('[name], [data-name]').forEach(el => {
                            const key = el.getAttribute('data-name') ||
                                (el.getAttribute('name') || '').match(/\[(hari|jam_mulai|jam_selesai)\]/)?.[1];

                            if (!key) return;

                            el.setAttribute('name', `jadwal[${i}][${key}]`);
                            el.removeAttribute('data-name');
                        });
                    });
                }

                // TAMBAH JADWAL
                addBtn.addEventListener('click', function () {
                    const node = tpl.content.firstElementChild.cloneNode(true);

                    rows.appendChild(node);
                    reindex();
                });

                // HAPUS JADWAL
                rows.addEventListener('click', function (event) {
                    const btn = event.target.closest('.remove-jadwal-row');

                    if (!btn) return;

                    const all = rows.querySelectorAll('.jadwal-row');

                    if (all.length <= 1) {
                        alert('Minimal satu jadwal pelayanan harus diisi.');
                        return;
                    }

                    btn.closest('.jadwal-row').remove();
                    reindex();
                });

                reindex();
            });
        </script>
    @endpush
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            function setupPasswordToggle(toggleId, inputId, eyeId, eyeOffId, showLabel, hideLabel) {
                const toggle = document.getElementById(toggleId);
                const input = document.getElementById(inputId);
                const eyeIcon = document.getElementById(eyeId);
                const eyeOffIcon = document.getElementById(eyeOffId);
                if (!toggle || !input || !eyeIcon || !eyeOffIcon) return;

                toggle.addEventListener('click', function () {
                    const terlihat = input.type === 'text';
                    input.type = terlihat ? 'password' : 'text';
                    eyeIcon.classList.toggle('hidden', !terlihat);
                    eyeOffIcon.classList.toggle('hidden', terlihat);
                    toggle.setAttribute('aria-pressed', String(!terlihat));
                    toggle.setAttribute('aria-label', terlihat ? showLabel : hideLabel);
                });
            }

            setupPasswordToggle('togglePasswordBidan', 'password', 'eyeIconPasswordBidan', 'eyeOffIconPasswordBidan', 'Tampilkan password', 'Sembunyikan password');
            setupPasswordToggle('togglePasswordKonfirmasiBidan', 'password_confirmation', 'eyeIconKonfirmasiBidan', 'eyeOffIconKonfirmasiBidan', 'Tampilkan konfirmasi password', 'Sembunyikan konfirmasi password');
        });
    </script>
@endpush
