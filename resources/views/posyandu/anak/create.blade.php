
@extends('layouts.posyandu')

@section('title', 'Pendaftaran Anak')

@section('content')
    <div class="mx-auto max-w-4xl space-y-6">

        {{-- Header --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <a href="{{ route('posyandu.anak.index') }}"
                    class="inline-flex items-center gap-2 text-sm font-semibold text-primary transition hover:text-blue-700">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m15 18-6-6 6-6" />
                        <path d="M20 12H9" />
                    </svg>
                    Kembali ke Daftar Anak
                </a>

                <h1 class="mt-3 text-2xl font-bold tracking-tight text-slate-800">
                    Pendaftaran Anak
                </h1>
                <p class="mt-1 text-sm text-slate-500">
                    Lengkapi informasi anak dan orang tua sesuai dokumen yang dimiliki.
                </p>
            </div>

            <div class="flex w-fit items-center gap-2 rounded-xl border border-blue-100 bg-blue-50 px-3 py-2">
                <svg class="h-5 w-5 text-primary" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z" />
                    <path d="m9 12 2 2 4-4" />
                </svg>
                <span class="text-xs font-semibold text-blue-700">Data Anak</span>
            </div>
        </div>

        {{-- Form --}}
        <form action="{{ route('posyandu.anak.store') }}" method="POST"
            class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            @csrf

            <div class="space-y-7 p-5 sm:p-7">

                {{-- Informasi wajib --}}
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                    <p class="text-sm text-slate-600">
                        Isi seluruh data dengan benar.
                    </p>
                    <p class="text-xs text-slate-500">
                        <span class="font-bold text-red-500">*</span> Wajib diisi
                    </p>
                </div>

                {{-- Error validasi --}}
                @if ($errors->any())
                    <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                        <div class="flex items-start gap-3">
                            <svg class="mt-0.5 h-5 w-5 shrink-0" viewBox="0 0 24 24"
                                fill="none" stroke="currentColor" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10" />
                                <path d="M12 8v4m0 4h.01" />
                            </svg>
                            <div>
                                <p class="font-semibold">Data Belum Dapat Disimpan</p>
                                <p class="text-slate-600 mt-1">NIK anak sudah terdaftar. Periksa kembali NIK yang dimasukkan.</p>
                                <ul class="mt-2 list-inside list-disc space-y-1">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- Data Anak --}}
                <section class="space-y-5">
                    <div class="flex items-center gap-3 border-b border-slate-100 pb-4">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 text-primary">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="1.8"
                                stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="8" r="4" />
                                <path d="M5 21v-2a7 7 0 0 1 14 0v2" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="font-bold text-slate-800">Data Anak</h2>
                            <p class="text-xs text-slate-500">
                                Informasi identitas dan tanggal lahir anak.
                            </p>
                        </div>
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        {{-- NIK --}}
                        <div class="space-y-2 sm:col-span-2">
                            <label for="nik_anak" class="block text-sm font-semibold text-slate-700">
                                NIK Anak <span class="text-red-500">*</span>
                            </label>
                            <input id="nik_anak" name="nik_anak" type="text"
                                inputmode="numeric" maxlength="16" minlength="16"
                                pattern="[0-9]{16}" required
                                value="{{ old('nik_anak') }}"
                                placeholder="Masukkan 16 digit NIK"
                                class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-primary focus:ring-4 focus:ring-blue-50">
                            <p class="text-xs text-slate-500">
                                Masukkan 16 digit angka tanpa spasi.
                            </p>
                        </div>

                        {{-- Nama Anak --}}
                        <div class="space-y-2 sm:col-span-2">
                            <label for="nama_anak" class="block text-sm font-semibold text-slate-700">
                                Nama Anak <span class="text-red-500">*</span>
                            </label>
                            <input id="nama_anak" name="nama_anak" type="text"
                                required maxlength="100"
                                value="{{ old('nama_anak') }}"
                                placeholder="Masukkan nama lengkap anak"
                                class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-primary focus:ring-4 focus:ring-blue-50">
                        </div>

                        {{-- Tanggal Lahir --}}
                        <div class="space-y-2">
                            <label for="tgl_lahir" class="block text-sm font-semibold text-slate-700">
                                Tanggal Lahir <span class="text-red-500">*</span>
                            </label>
                            <input id="tgl_lahir" name="tgl_lahir" type="date"
                                max="{{ date('Y-m-d') }}" required
                                value="{{ old('tgl_lahir') }}"
                                class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-700 outline-none transition focus:border-primary focus:ring-4 focus:ring-blue-50">
                        </div>

                        {{-- Jenis Kelamin --}}
                        <div class="space-y-2">
                            <label for="jenis_kelamin" class="block text-sm font-semibold text-slate-700">
                                Jenis Kelamin <span class="text-red-500">*</span>
                            </label>
                            <select id="jenis_kelamin" name="jenis_kelamin" required
                                class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-700 outline-none transition focus:border-primary focus:ring-4 focus:ring-blue-50">
                                <option value="">Pilih jenis kelamin</option>
                                <option value="L" @selected(old('jenis_kelamin') === 'L')>
                                    Laki-laki
                                </option>
                                <option value="P" @selected(old('jenis_kelamin') === 'P')>
                                    Perempuan
                                </option>
                            </select>
                        </div>
                    </div>

                    <div class="rounded-xl border border-blue-100 bg-blue-50/70 p-3">
                        <p class="text-xs leading-relaxed text-blue-800">
                            NIK anak digunakan sebagai identitas login Orang Tua bersama tanggal lahir anak.
                        </p>
                    </div>
                </section>

                {{-- Data Orang Tua --}}
                <section class="space-y-5 border-t border-slate-100 pt-6">
                    <div class="flex items-center gap-3 border-b border-slate-100 pb-4">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 text-primary">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="1.8"
                                stroke-linecap="round" stroke-linejoin="round">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                                <circle cx="10" cy="7" r="4" />
                                <path d="M20 8v6m-3-3h6" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="font-bold text-slate-800">Data Orang Tua</h2>
                            <p class="text-xs text-slate-500">
                                Informasi orang tua dan alamat tempat tinggal.
                            </p>
                        </div>
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        {{-- Nama Ibu --}}
                        <div class="space-y-2">
                            <label for="nama_ibu" class="block text-sm font-semibold text-slate-700">
                                Nama Ibu <span class="text-red-500">*</span>
                            </label>
                            <input id="nama_ibu" name="nama_ibu" type="text"
                                maxlength="100" required
                                value="{{ old('nama_ibu') }}"
                                placeholder="Masukkan nama lengkap ibu"
                                class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-primary focus:ring-4 focus:ring-blue-50">
                        </div>

                        {{-- Nama Ayah --}}
                        <div class="space-y-2">
                            <label for="nama_ayah" class="block text-sm font-semibold text-slate-700">
                                Nama Ayah <span class="text-red-500">*</span>
                            </label>
                            <input id="nama_ayah" name="nama_ayah" type="text"
                                maxlength="100" required
                                value="{{ old('nama_ayah') }}"
                                placeholder="Masukkan nama lengkap ayah"
                                class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-primary focus:ring-4 focus:ring-blue-50">
                        </div>

                        {{-- Alamat --}}
                        <div class="space-y-2 sm:col-span-2">
                            <label for="alamat" class="block text-sm font-semibold text-slate-700">
                                Alamat <span class="text-red-500">*</span>
                            </label>
                            <textarea id="alamat" name="alamat" rows="3" required
                                placeholder="Masukkan alamat lengkap tempat tinggal"
                                class="w-full resize-y rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-primary focus:ring-4 focus:ring-blue-50">{{ old('alamat') }}</textarea>
                        </div>
                    </div>
                </section>
            </div>

            {{-- Tombol --}}
            <div class="flex flex-col-reverse gap-3 border-t border-slate-100 bg-slate-50/70 px-5 py-5 sm:flex-row sm:justify-end sm:px-7">
                <a href="{{ route('posyandu.anak.index') }}"
                    class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-6 py-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-100">
                    Batal
                </a>

                <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-primary px-6 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-100">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 5v14m-7-7h14" />
                    </svg>
                    Simpan Data Anak
                </button>
            </div>
        </form>
    </div>
@endsection
