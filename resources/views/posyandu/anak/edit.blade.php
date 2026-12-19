@extends('layouts.posyandu')

@section('title', 'Edit Data Anak')

@section('content')
    <div class="mx-auto max-w-4xl space-y-6">

        {{-- Header halaman --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>

                <h1 class="text-2xl font-extrabold tracking-tight text-[#0F172A] sm:text-3xl">
                    Edit Data Anak
                </h1>

                <p class="mt-2 max-w-xl text-sm leading-relaxed text-[#64748B]">
                    Perbarui informasi anak dan orang tua. Pastikan data yang dimasukkan sudah benar.
                </p>
            </div>

            <a href="{{ $returnUrl }}"
                class="inline-flex min-h-10 shrink-0 items-center justify-center gap-2 self-start rounded-lg border border-[#E2E8F0] bg-white px-4 text-sm font-semibold text-[#475569] shadow-sm transition hover:border-[#155DFC] hover:bg-[#F8FAFC] hover:text-[#155DFC]">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                Kembali
            </a>
        </div>

        {{-- Form edit --}}
        <form action="{{ route('posyandu.anak.update', $anak->nik_anak) }}" method="POST"
            class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm">

            @csrf
            @method('PUT')

            <input type="hidden" name="return_to" value="{{ $returnUrl }}">

            {{-- Pesan validasi --}}
            @if ($errors->any())
                <div class="mx-5 mt-5 rounded-lg border border-red-200 bg-red-50 p-4 sm:mx-7">
                    <div class="flex items-start gap-2">
                        <svg class="mt-0.5 h-5 w-5 shrink-0 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                            stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M12 9v4m0 4h.01M10.3 3.86L1.82 18a2 2 0 001.7 3h16.96a2 2 0 001.7-3L13.7 3.86a2 2 0 00-3.4 0z" />
                        </svg>
                        <div>
                            <p class="text-sm font-bold text-red-700">Periksa kembali data yang dimasukkan.</p>
                            <ul class="mt-1 list-inside list-disc space-y-1 text-xs text-red-600">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Bagian Data Anak --}}
            <div class="p-5 sm:p-7">
                <div class="mb-6 flex items-center gap-3 border-b border-[#E2E8F0] pb-4">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#EBF3FF] text-[#155DFC]">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M12 12a4 4 0 100-8 4 4 0 000 8zm-7 9a7 7 0 0114 0H5z" />
                        </svg>
                    </span>
                    <div>
                        <h2 class="text-base font-bold text-[#0F172A]">Data Anak</h2>
                        <p class="mt-0.5 text-xs text-[#64748B]">Informasi identitas dan kelahiran anak.</p>
                    </div>
                </div>

                <div class="grid gap-5 sm:grid-cols-2">

                    {{-- NIK --}}
                    <label class="space-y-2 sm:col-span-2">
                        <span class="block text-sm font-semibold text-[#334155]">NIK Anak</span>
                        <input type="text" value="{{ $anak->nik_anak }}" readonly
                            class="min-h-11 w-full cursor-not-allowed rounded-lg border border-[#E2E8F0] bg-[#F8FAFC] px-3.5 text-sm text-[#64748B]">
                        <span class="block text-xs text-[#94A3B8]">NIK tidak dapat diubah.</span>
                    </label>

                    {{-- Nama Anak --}}
                    <label class="space-y-2 sm:col-span-2">
                        <span class="block text-sm font-semibold text-[#334155]">
                            Nama Anak <span class="text-red-500">*</span>
                        </span>
                        <input name="nama_anak" type="text" maxlength="100" required
                            value="{{ old('nama_anak', $anak->nama_anak) }}" placeholder="Masukkan nama lengkap anak"
                            class="min-h-11 w-full rounded-lg border border-[#CBD5E1] bg-white px-3.5 text-sm text-[#0F172A] outline-none transition placeholder:text-[#94A3B8] focus:border-[#155DFC] focus:ring-2 focus:ring-[#155DFC]/15">
                        @error('nama_anak')
                            <span class="block text-xs text-red-600">{{ $message }}</span>
                        @enderror
                    </label>

                    {{-- Tanggal Lahir --}}
                    <label class="space-y-2">
                        <span class="block text-sm font-semibold text-[#334155]">
                            Tanggal Lahir <span class="text-red-500">*</span>
                        </span>
                        <input name="tgl_lahir" type="date" max="{{ today()->format('Y-m-d') }}" required
                            value="{{ old('tgl_lahir', $anak->tgl_lahir?->format('Y-m-d')) }}"
                            class="min-h-11 w-full rounded-lg border border-[#CBD5E1] bg-white px-3.5 text-sm text-[#0F172A] outline-none transition focus:border-[#155DFC] focus:ring-2 focus:ring-[#155DFC]/15">
                        @error('tgl_lahir')
                            <span class="block text-xs text-red-600">{{ $message }}</span>
                        @enderror
                    </label>

                    {{-- Jenis Kelamin --}}
                    <label class="space-y-2">
                        <span class="block text-sm font-semibold text-[#334155]">
                            Jenis Kelamin <span class="text-red-500">*</span>
                        </span>
                        <select name="jenis_kelamin" required
                            class="min-h-11 w-full rounded-lg border border-[#CBD5E1] bg-white px-3.5 text-sm text-[#0F172A] outline-none transition focus:border-[#155DFC] focus:ring-2 focus:ring-[#155DFC]/15">
                            <option value="L" @selected(old('jenis_kelamin', $anak->jenis_kelamin) === 'L')>
                                Laki-laki
                            </option>
                            <option value="P" @selected(old('jenis_kelamin', $anak->jenis_kelamin) === 'P')>
                                Perempuan
                            </option>
                        </select>
                        @error('jenis_kelamin')
                            <span class="block text-xs text-red-600">{{ $message }}</span>
                        @enderror
                    </label>
                </div>
            </div>

            {{-- Bagian Data Orang Tua --}}
            <div class="border-t border-[#E2E8F0] bg-[#FAFCFF] p-5 sm:p-7">
                <div class="mb-6 flex items-center gap-3 border-b border-[#E2E8F0] pb-4">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#EBF3FF] text-[#155DFC]">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M17 20h5v-2a3 3 0 00-5.196-2.05M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.196-2.05M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                    </span>
                    <div>
                        <h2 class="text-base font-bold text-[#0F172A]">Data Orang Tua</h2>
                        <p class="mt-0.5 text-xs text-[#64748B]">Informasi nama orang tua dan alamat tempat tinggal.</p>
                    </div>
                </div>

                <div class="grid gap-5 sm:grid-cols-2">

                    {{-- Nama Ayah --}}
                    <label class="space-y-2">
                        <span class="block text-sm font-semibold text-[#334155]">
                            Nama Ayah <span class="text-red-500">*</span>
                        </span>
                        <input name="nama_ayah" type="text" maxlength="100" required
                            value="{{ old('nama_ayah', $anak->nama_ayah) }}" placeholder="Masukkan nama ayah"
                            class="min-h-11 w-full rounded-lg border border-[#CBD5E1] bg-white px-3.5 text-sm text-[#0F172A] outline-none transition placeholder:text-[#94A3B8] focus:border-[#155DFC] focus:ring-2 focus:ring-[#155DFC]/15">
                        @error('nama_ayah')
                            <span class="block text-xs text-red-600">{{ $message }}</span>
                        @enderror
                    </label>

                    {{-- Nama Ibu --}}
                    <label class="space-y-2">
                        <span class="block text-sm font-semibold text-[#334155]">
                            Nama Ibu <span class="text-red-500">*</span>
                        </span>
                        <input name="nama_ibu" type="text" maxlength="100" required
                            value="{{ old('nama_ibu', $anak->nama_ibu) }}" placeholder="Masukkan nama ibu"
                            class="min-h-11 w-full rounded-lg border border-[#CBD5E1] bg-white px-3.5 text-sm text-[#0F172A] outline-none transition placeholder:text-[#94A3B8] focus:border-[#155DFC] focus:ring-2 focus:ring-[#155DFC]/15">
                        @error('nama_ibu')
                            <span class="block text-xs text-red-600">{{ $message }}</span>
                        @enderror
                    </label>

                    {{-- Alamat --}}
                    <label class="space-y-2 sm:col-span-2">
                        <span class="block text-sm font-semibold text-[#334155]">
                            Alamat <span class="text-red-500">*</span>
                        </span>
                        <textarea name="alamat" rows="3" maxlength="255" required
                            placeholder="Masukkan alamat lengkap tempat tinggal"
                            class="w-full rounded-lg border border-[#CBD5E1] bg-white px-3.5 py-3 text-sm text-[#0F172A] outline-none transition placeholder:text-[#94A3B8] focus:border-[#155DFC] focus:ring-2 focus:ring-[#155DFC]/15">{{ old('alamat', $anak->alamat) }}</textarea>
                        @error('alamat')
                            <span class="block text-xs text-red-600">{{ $message }}</span>
                        @enderror
                    </label>
                </div>

                <p class="mt-4 text-xs text-[#64748B]">
                    <span class="font-semibold text-red-500">*</span>
                    Wajib diisi.
                </p>
            </div>

            {{-- Tombol aksi --}}
            <div
                class="flex flex-col-reverse gap-3 border-t border-[#E2E8F0] bg-white p-5 sm:flex-row sm:justify-end sm:px-7">
                <a href="{{ $returnUrl }}"
                    class="inline-flex min-h-11 items-center justify-center rounded-lg border border-[#CBD5E1] bg-white px-5 text-sm font-semibold text-[#475569] transition hover:bg-[#F8FAFC]">
                    Batal
                </a>

                <button type="submit"
                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-[#155DFC] px-6 text-sm font-bold text-white shadow-sm transition hover:bg-[#0A4ED8] focus:outline-none focus:ring-2 focus:ring-[#155DFC]/30 focus:ring-offset-2">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
@endsection