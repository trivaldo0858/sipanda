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
                    <path d="m15 18-6-6 6-6" />
                </svg>
                Kembali ke Daftar
            </a>

            <div class="flex items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-extrabold text-slate-800">Tambah Imunisasi</h1>
                    <p class="text-sm text-slate-400 mt-1">
                        Masukkan data pemberian imunisasi balita.
                    </p>
                </div>

                <div>
                    <a href="{{ route('bidan.imunisasi.index') }}"
                        class="flex items-center gap-2 rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50 transition">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m15 18-6-6 6-6" />
                            <path d="M20 12H9" />
                        </svg>
                        Kembali ke Daftar
                    </a>
                </div>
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

                {{-- Pilih Posyandu --}}
                <div>
                    <label for="id_posyandu" class="block text-sm font-bold text-slate-700 mb-2">
                        Pilih Posyandu <span class="text-red-500">*</span>
                    </label>

                    <select
                        name="id_posyandu"
                        id="id_posyandu"
                        data-url-template="{{ route('bidan.imunisasi.anak', ['idPosyandu' => '__ID__']) }}"
                        required
                        class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-white
                               focus:outline-none focus:ring-2 focus:ring-blue-100
                               focus:border-blue-500 text-sm">

                        <option value="">-- Pilih Posyandu --</option>

                        @foreach($posyandu as $item)
                            <option
                                value="{{ $item->id_posyandu }}"
                                {{ old('id_posyandu') == $item->id_posyandu ? 'selected' : '' }}>
                                {{ $item->nama_posyandu }}
                            </option>
                        @endforeach
                    </select>

                    @error('id_posyandu')
                        <p class="text-xs text-red-500 mt-2">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Pilih Anak --}}
                <div>
                    <label for="nik_anak" class="block text-sm font-bold text-slate-700 mb-2">
                        Nama Anak <span class="text-red-500">*</span>
                    </label>

                    <select
                        name="nik_anak"
                        id="nik_anak"
                        required
                        disabled
                        class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-slate-50
                               focus:outline-none focus:ring-2 focus:ring-blue-100
                               focus:border-blue-500 text-sm">

                        <option value="">-- Pilih Posyandu Terlebih Dahulu --</option>
                    </select>

                    <p id="anak-info" class="text-xs text-slate-400 mt-2">
                        Pilih Posyandu untuk menampilkan daftar anak.
                    </p>

                    @error('nik_anak')
                        <p class="text-xs text-red-500 mt-2">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Jenis Vaksin --}}
                <div>
                    <label for="id_vaksin" class="block text-sm font-bold text-slate-700 mb-2">
                        Jenis Vaksin <span class="text-red-500">*</span>
                    </label>

                    <select
                        name="id_vaksin"
                        id="id_vaksin"
                        required
                        class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-white
                               focus:outline-none focus:ring-2 focus:ring-blue-100
                               focus:border-blue-500 text-sm">

                        <option value="">-- Pilih Jenis Vaksin --</option>

                        @foreach($jenisVaksin as $vaksin)
                            <option
                                value="{{ $vaksin->id_vaksin }}"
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

                    <input
                        type="number"
                        name="urutan_dosis"
                        id="urutan_dosis"
                        min="1"
                        max="255"
                        value="{{ old('urutan_dosis') }}"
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

                    <input
                        type="date"
                        name="tgl_pemberian"
                        id="tgl_pemberian"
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

                    <button
                        type="submit"
                        id="btn-simpan"
                        {{ $posyandu->isEmpty() || $jenisVaksin->isEmpty() ? 'disabled' : '' }}
                        class="px-6 py-3 rounded-xl bg-[#155DFC] hover:bg-blue-700
                               disabled:bg-slate-300 disabled:cursor-not-allowed
                               text-white font-bold text-sm transition">
                        Simpan Imunisasi
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- JavaScript --}}
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const posyanduSelect = document.getElementById('id_posyandu');
            const anakSelect = document.getElementById('nik_anak');
            const anakInfo = document.getElementById('anak-info');
            const tombolSimpan = document.getElementById('btn-simpan');

            const urlTemplate = posyanduSelect.dataset.urlTemplate;
            const oldAnak = @json(old('nik_anak'));

            function updateTombol() {
                tombolSimpan.disabled =
                    !posyanduSelect.value ||
                    !anakSelect.value ||
                    anakSelect.disabled;
            }

            async function loadAnak(idPosyandu, selectedAnak = '') {
                anakSelect.innerHTML =
                    '<option value="">Memuat daftar anak...</option>';

                anakSelect.disabled = true;
                anakInfo.textContent = 'Sedang mengambil data anak.';

                updateTombol();

                try {
                    const url = urlTemplate.replace('__ID__', idPosyandu);
                    const response = await fetch(url);

                    if (!response.ok) {
                        throw new Error('Gagal mengambil data anak.');
                    }

                    const data = await response.json();

                    anakSelect.innerHTML =
                        '<option value="">-- Pilih Nama Anak --</option>';

                    if (data.length === 0) {
                        anakSelect.innerHTML =
                            '<option value="">Tidak ada anak di Posyandu ini</option>';

                        anakInfo.textContent =
                            'Belum ada anak yang terdaftar pada Posyandu ini.';

                        updateTombol();
                        return;
                    }

                    data.forEach(function (anak) {
                        const option = document.createElement('option');

                        option.value = anak.nik_anak;
                        option.textContent = anak.nama_anak;

                        if (anak.nik_anak == selectedAnak) {
                            option.selected = true;
                        }

                        anakSelect.appendChild(option);
                    });

                    anakSelect.disabled = false;
                    anakInfo.textContent = data.length + ' anak ditemukan.';

                } catch (error) {
                    anakSelect.innerHTML =
                        '<option value="">Gagal memuat daftar anak</option>';

                    anakInfo.textContent =
                        'Terjadi kesalahan saat mengambil data anak.';
                }

                updateTombol();
            }

            posyanduSelect.addEventListener('change', function () {
                if (!this.value) {
                    anakSelect.innerHTML =
                        '<option value="">-- Pilih Posyandu Terlebih Dahulu --</option>';

                    anakSelect.disabled = true;

                    anakInfo.textContent =
                        'Pilih Posyandu untuk menampilkan daftar anak.';

                    updateTombol();
                    return;
                }

                loadAnak(this.value);
            });

            anakSelect.addEventListener('change', updateTombol);

            if (posyanduSelect.value) {
                loadAnak(posyanduSelect.value, oldAnak);
            } else {
                updateTombol();
            }
        });
    </script>
@endsection