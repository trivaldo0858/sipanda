
@extends('layouts.bidan')

@section('title', 'Tambah Imunisasi')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div>
        <a href="{{ route('bidan.imunisasi.index') }}"
            class="inline-flex items-center gap-2 text-sm font-semibold text-slate-400 hover:text-blue-600 mb-4">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4"
                viewBox="0 0 24 24" fill="none" stroke="currentColor"
                stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="m15 18-6-6 6-6"/>
            </svg>
            Kembali ke Data Imunisasi
        </a>

        <h1 class="text-2xl font-extrabold text-slate-800">
            Tambah Imunisasi
        </h1>
        <p class="text-sm text-slate-400 mt-1">
            Masukkan data pemberian imunisasi balita.
        </p>
    </div>

    {{-- Form --}}
    <div class="max-w-3xl bg-white border border-slate-100 rounded-2xl shadow-card p-6 sm:p-8">

        @if($errors->any())
            <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700">
                <p class="font-bold text-sm mb-2">
                    Data belum dapat disimpan:
                </p>
                <ul class="list-disc list-inside text-sm space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('bidan.imunisasi.store') }}" method="POST" class="space-y-6">
            @csrf

            {{-- Pilih Balita --}}
            <div>
                <label for="nik_anak" class="block text-sm font-bold text-slate-700 mb-2">
                    Nama Balita <span class="text-red-500">*</span>
                </label>

                <select name="nik_anak" id="nik_anak" required
                    class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-white
                           focus:outline-none focus:ring-2 focus:ring-blue-100
                           focus:border-blue-500 text-sm">
                    <option value="">-- Pilih Balita --</option>

                    @foreach($anak as $item)
                        <option value="{{ $item->nik_anak }}"
                            {{ old('nik_anak') == $item->nik_anak ? 'selected' : '' }}>
                            {{ $item->nama_anak }} ({{ $item->nik_anak }})
                        </option>
                    @endforeach
                </select>

                @if($anak->isEmpty())
                    <p class="text-xs text-amber-600 mt-2">
                        Belum ada data balita di Posyandu Anda. Tambahkan data balita terlebih dahulu.
                    </p>
                @endif

                @error('nik_anak')
                    <p class="text-xs text-red-500 mt-2">{{ $message }}</p>
                @enderror
            </div>

            {{-- Jenis Vaksin --}}
            <div>
                <label for="id_vaksin" class="block text-sm font-bold text-slate-700 mb-2">
                    Jenis Vaksin <span class="text-red-500">*</span>
                </label>

                <select name="id_vaksin" id="id_vaksin" required
                    class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-white
                           focus:outline-none focus:ring-2 focus:ring-blue-100
                           focus:border-blue-500 text-sm">
                    <option value="">-- Pilih Jenis Vaksin --</option>

                    @foreach($jenisVaksin as $vaksin)
                        <option value="{{ $vaksin->id_vaksin }}"
                            {{ old('id_vaksin') == $vaksin->id_vaksin ? 'selected' : '' }}>
                            {{ $vaksin->nama_vaksin }}
                        </option>
                    @endforeach
                </select>

                @if($jenisVaksin->isEmpty())
                    <p class="text-xs text-amber-600 mt-2">
                        Belum ada jenis vaksin pada database.
                    </p>
                @endif

                @error('id_vaksin')
                    <p class="text-xs text-red-500 mt-2">{{ $message }}</p>
                @enderror
            </div>

            {{-- Urutan Dosis --}}
            <div>
                <label for="urutan_dosis" class="block text-sm font-bold text-slate-700 mb-2">
                    Urutan Dosis
                </label>

                <input type="number" name="urutan_dosis" id="urutan_dosis"
                    min="1" max="255" value="{{ old('urutan_dosis') }}"
                    placeholder="Contoh: 1"
                    class="w-full px-4 py-3 rounded-xl border border-slate-200
                           focus:outline-none focus:ring-2 focus:ring-blue-100
                           focus:border-blue-500 text-sm">

                @error('urutan_dosis')
                    <p class="text-xs text-red-500 mt-2">{{ $message }}</p>
                @enderror
            </div>

            {{-- Tanggal Pemberian --}}
            <div>
                <label for="tgl_pemberian" class="block text-sm font-bold text-slate-700 mb-2">
                    Tanggal Pemberian <span class="text-red-500">*</span>
                </label>

                <input type="date" name="tgl_pemberian" id="tgl_pemberian"
                    max="{{ now()->format('Y-m-d') }}"
                    value="{{ old('tgl_pemberian', now()->format('Y-m-d')) }}"
                    required
                    class="w-full px-4 py-3 rounded-xl border border-slate-200
                           focus:outline-none focus:ring-2 focus:ring-blue-100
                           focus:border-blue-500 text-sm">

                @error('tgl_pemberian')
                    <p class="text-xs text-red-500 mt-2">{{ $message }}</p>
                @enderror
            </div>

            {{-- Tombol --}}
            <div class="flex flex-col sm:flex-row justify-end gap-3 pt-4 border-t border-slate-100">
                <a href="{{ route('bidan.imunisasi.index') }}"
                    class="px-6 py-3 rounded-xl bg-slate-100 hover:bg-slate-200
                           text-slate-600 font-bold text-sm text-center transition">
                    Batal
                </a>

                <button type="submit"
                    {{ $anak->isEmpty() || $jenisVaksin->isEmpty() ? 'disabled' : '' }}
                    class="px-6 py-3 rounded-xl bg-[#155DFC] hover:bg-blue-700
                           disabled:bg-slate-300 disabled:cursor-not-allowed
                           text-white font-bold text-sm transition">
                    Simpan Imunisasi
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
