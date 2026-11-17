
@extends('layouts.bidan')

@section('title', 'Detail Imunisasi')

@section('content')
<div class="space-y-6">

    <div>
        <a href="{{ route('bidan.imunisasi.index') }}"
            class="inline-flex items-center gap-2 text-sm font-semibold text-slate-400 hover:text-blue-600 mb-4">
            ← Kembali ke Data Imunisasi
        </a>

        <h1 class="text-2xl font-extrabold text-slate-800">
            Detail Imunisasi
        </h1>
        <p class="text-sm text-slate-400 mt-1">
            Informasi lengkap pemberian imunisasi balita.
        </p>
    </div>

    <div class="max-w-3xl bg-white border border-slate-100 rounded-2xl shadow-card overflow-hidden">

        <div class="p-6 bg-blue-50 border-b border-blue-100">
            <p class="text-sm text-blue-600 font-semibold">Balita</p>
            <h2 class="text-xl font-extrabold text-slate-800 mt-1">
                {{ $imunisasi->anak->nama_anak ?? '-' }}
            </h2>
            <p class="text-sm text-slate-500 mt-1">
                NIK: {{ $imunisasi->nik_anak }}
            </p>
        </div>

        <div class="p-6 space-y-5">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <p class="text-xs text-slate-400 mb-1">Jenis Vaksin</p>
                    <p class="font-bold text-slate-700">
                        {{ $imunisasi->jenisVaksin->nama_vaksin ?? '-' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs text-slate-400 mb-1">Urutan Dosis</p>
                    <p class="font-bold text-slate-700">
                        {{ $imunisasi->urutan_dosis ? 'Dosis '.$imunisasi->urutan_dosis : '-' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs text-slate-400 mb-1">Tanggal Pemberian</p>
                    <p class="font-bold text-slate-700">
                        {{ $imunisasi->tgl_pemberian?->format('d F Y') ?? '-' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs text-slate-400 mb-1">Bidan Pemberi Imunisasi</p>
                    <p class="font-bold text-slate-700">
                        {{ $imunisasi->bidan->nama_bidan ?? '-' }}
                    </p>
                </div>

            </div>

            <div class="pt-5 border-t border-slate-100">
                <p class="text-xs text-slate-400 mb-1">Data Dicatat</p>
                <p class="text-sm text-slate-600">
                    {{ $imunisasi->created_at?->format('d F Y, H:i') ?? '-' }}
                </p>
            </div>

        </div>

        <div class="p-6 border-t border-slate-100 flex justify-end">
            <a href="{{ route('bidan.imunisasi.edit', $imunisasi->id_imunisasi) }}"
                class="px-6 py-3 bg-[#155DFC] hover:bg-blue-700 text-white
                       rounded-xl font-bold text-sm transition">
                Edit Data
            </a>
        </div>

    </div>
</div>
@endsection
