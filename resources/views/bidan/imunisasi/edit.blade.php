
@extends('layouts.bidan')

@section('title', 'Edit Imunisasi')

@section('content')
<div class="space-y-6">

    <div>
        <a href="{{ route('bidan.imunisasi.index') }}"
            class="inline-flex items-center gap-2 text-sm font-semibold text-slate-400 hover:text-blue-600 mb-4">
            ← Kembali ke Data Imunisasi
        </a>

        <h1 class="text-2xl font-extrabold text-slate-800">
            Edit Imunisasi
        </h1>
        <p class="text-sm text-slate-400 mt-1">
            Perbarui informasi pemberian imunisasi balita.
        </p>
    </div>

    <div class="max-w-3xl bg-white border border-slate-100 rounded-2xl shadow-card p-6 sm:p-8">

        @if($errors->any())
            <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700">
                <p class="font-bold text-sm mb-2">Periksa kembali data berikut:</p>
                <ul class="list-disc list-inside text-sm space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('bidan.imunisasi.update', $imunisasi->id_imunisasi) }}"
            method="POST" class="space-y-6">

            @csrf
            @method('PUT')

            {{-- Pilih Balita --}}
            <div>
                <label for="nik_anak" class="block text-sm font-bold text-slate-700 mb-2">
                    Nama Balita <span class="text-red-500">*</span>
                </label>

                <select name="nik_anak" id="nik_anak" required
                    class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-white
                           focus:outline-none focus:ring-2 focus:ring-blue-100
                           focus:border-blue-500 text-sm">

                    @foreach($anak as $item)
                        <option value="{{ $item->nik_anak }}"
                            {{ old('nik_anak', $imunisasi->nik_anak) == $item->nik_anak ? 'selected' : '' }}>
                            {{ $item->nama_anak }} ({{ $item->nik_anak }})
                        </option>
                    @endforeach
                </select>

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

                    @foreach($jenisVaksin as $vaksin)
                        <option value="{{ $vaksin->id_vaksin }}"
                            {{ old('id_vaksin', $imunisasi->id_vaksin) == $vaksin->id_vaksin ? 'selected' : '' }}>
                            {{ $vaksin->nama_vaksin }}
                        </option>
                    @endforeach
                </select>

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
                    min="1" max="255"
                    value="{{ old('urutan_dosis', $imunisasi->urutan_dosis) }}"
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
                    value="{{ old('tgl_pemberian', $imunisasi->tgl_pemberian?->format('Y-m-d')) }}"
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
                    class="px-6 py-3 rounded-xl bg-[#155DFC] hover:bg-blue-700
                           text-white font-bold text-sm transition">
                    Simpan Perubahan
                </button>
            </div>

        </form>
    </div>
</div>
@endsection
