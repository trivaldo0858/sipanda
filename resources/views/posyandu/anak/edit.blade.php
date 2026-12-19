@extends('layouts.posyandu')

@section('title', 'Edit Data Anak')

@section('content')
    <div class="mx-auto max-w-3xl space-y-6">
        <div>
            <a href="{{ $returnUrl }}" class="text-sm font-semibold text-[#155DFC] hover:underline">
                &larr; Kembali
            </a>

            <h1 class="mt-4 text-2xl font-extrabold text-[#0F172A]">
                Edit Data Anak
            </h1>

            <p class="mt-1 text-sm text-[#64748B]">
                Perbarui informasi anak dan orang tua. NIK dipertahankan sebagai identitas rekam medis.
            </p>
        </div>

        <form action="{{ route('posyandu.anak.update', $anak->nik_anak) }}" method="POST"
            class="space-y-5 rounded-xl border border-[#E2E8F0] bg-white p-5 sm:p-7">

            @csrf
            @method('PUT')

            <input type="hidden" name="return_to" value="{{ $returnUrl }}">

            <div class="grid gap-4 sm:grid-cols-2">

                <label class="space-y-1.5 sm:col-span-2">
                    <span class="block text-xs font-semibold text-[#64748B]">
                        NIK Anak
                    </span>

                    <input type="text" value="{{ $anak->nik_anak }}" readonly
                        class="min-h-11 w-full cursor-not-allowed rounded-lg border border-[#E2E8F0] bg-[#F8FAFC] px-3 text-sm text-[#64748B]">
                </label>

                <label class="space-y-1.5 sm:col-span-2">
                    <span class="block text-xs font-semibold text-[#64748B]">
                        Nama Anak <span class="text-[#DC2626]">*</span>
                    </span>

                    <input name="nama_anak" type="text" maxlength="100" required
                        value="{{ old('nama_anak', $anak->nama_anak) }}"
                        class="min-h-11 w-full rounded-lg border border-[#E2E8F0] px-3 text-sm outline-none focus:border-[#155DFC] focus:ring-2 focus:ring-[#155DFC]/20">

                    @error('nama_anak')
                        <span class="block text-xs text-[#DC2626]">{{ $message }}</span>
                    @enderror
                </label>

                <label class="space-y-1.5">
                    <span class="block text-xs font-semibold text-[#64748B]">
                        Tanggal Lahir <span class="text-[#DC2626]">*</span>
                    </span>

                    <input name="tgl_lahir" type="date" max="{{ today()->format('Y-m-d') }}" required
                        value="{{ old('tgl_lahir', $anak->tgl_lahir?->format('Y-m-d')) }}"
                        class="min-h-11 w-full rounded-lg border border-[#E2E8F0] px-3 text-sm outline-none focus:border-[#155DFC] focus:ring-2 focus:ring-[#155DFC]/20">

                    @error('tgl_lahir')
                        <span class="block text-xs text-[#DC2626]">{{ $message }}</span>
                    @enderror
                </label>

                <label class="space-y-1.5">
                    <span class="block text-xs font-semibold text-[#64748B]">
                        Jenis Kelamin <span class="text-[#DC2626]">*</span>
                    </span>

                    <select name="jenis_kelamin" required
                        class="min-h-11 w-full rounded-lg border border-[#E2E8F0] bg-white px-3 text-sm outline-none focus:border-[#155DFC] focus:ring-2 focus:ring-[#155DFC]/20">

                        <option value="L" @selected(old('jenis_kelamin', $anak->jenis_kelamin) === 'L')>
                            Laki-laki
                        </option>

                        <option value="P" @selected(old('jenis_kelamin', $anak->jenis_kelamin) === 'P')>
                            Perempuan
                        </option>
                    </select>

                    @error('jenis_kelamin')
                        <span class="block text-xs text-[#DC2626]">{{ $message }}</span>
                    @enderror
                </label>

                <label class="space-y-1.5">
                    <span class="block text-xs font-semibold text-[#64748B]">
                        Nama Ayah
                        <span class="font-normal">(Opsional saat edit)</span>
                    </span>

                    <input name="nama_ayah" type="text" maxlength="100" value="{{ old('nama_ayah', $anak->nama_ayah) }}"
                        class="min-h-11 w-full rounded-lg border border-[#E2E8F0] px-3 text-sm outline-none focus:border-[#155DFC] focus:ring-2 focus:ring-[#155DFC]/20">

                    @error('nama_ayah')
                        <span class="block text-xs text-[#DC2626]">{{ $message }}</span>
                    @enderror
                </label>

                <label class="space-y-1.5">
                    <span class="block text-xs font-semibold text-[#64748B]">
                        Nama Ibu
                        <span class="font-normal">(Opsional saat edit)</span>
                    </span>

                    <input name="nama_ibu" type="text" maxlength="100" value="{{ old('nama_ibu', $anak->nama_ibu) }}"
                        class="min-h-11 w-full rounded-lg border border-[#E2E8F0] px-3 text-sm outline-none focus:border-[#155DFC] focus:ring-2 focus:ring-[#155DFC]/20">

                    @error('nama_ibu')
                        <span class="block text-xs text-[#DC2626]">{{ $message }}</span>
                    @enderror
                </label>

                <label class="space-y-1.5 sm:col-span-2">
                    <span class="block text-xs font-semibold text-[#64748B]">
                        Alamat <span class="text-[#DC2626]">*</span>
                    </span>

                    <textarea name="alamat" rows="3" maxlength="255" required
                        class="w-full rounded-lg border border-[#E2E8F0] px-3 py-3 text-sm outline-none focus:border-[#155DFC] focus:ring-2 focus:ring-[#155DFC]/20">{{ old('alamat', $anak->alamat) }}</textarea>

                    @error('alamat')
                        <span class="block text-xs text-[#DC2626]">{{ $message }}</span>
                    @enderror
                </label>
            </div>

            <div class="flex flex-col-reverse gap-2 border-t border-[#E2E8F0] pt-4 sm:flex-row sm:justify-end">
                <a href="{{ $returnUrl }}"
                    class="inline-flex min-h-10 items-center justify-center rounded-lg border border-[#E2E8F0] px-4 text-sm font-semibold text-[#64748B] hover:bg-[#F8FAFC]">
                    Batal
                </a>

                <button type="submit"
                    class="inline-flex min-h-10 items-center justify-center rounded-lg bg-[#155DFC] px-4 text-sm font-bold text-white hover:bg-[#155DFC]/90">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
@endsection