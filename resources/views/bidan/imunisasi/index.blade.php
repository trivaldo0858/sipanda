@extends('layouts.bidan')

@section('title', 'Data Imunisasi')

@section('content')
    <div class="space-y-6">

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-800">
                    Data Imunisasi
                </h1>
                <p class="text-sm text-slate-400 mt-1">
                    Kelola riwayat pemberian imunisasi balita di Posyandu Anda.
                </p>
            </div>

            <a href="{{ route('bidan.imunisasi.create') }}" class="inline-flex items-center justify-center gap-2 px-5 py-3
                       bg-[#155DFC] hover:bg-blue-700 text-white rounded-xl
                       font-bold text-sm transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 5v14M5 12h14" />
                </svg>
                Tambah Imunisasi
            </a>
        </div>

        {{-- Notifikasi --}}
        @if(session('success'))
            <div class="p-4 rounded-xl bg-green-50 border border-green-200 text-green-700 text-sm">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm">
                {{ session('error') }}
            </div>
        @endif

        {{-- Statistik --}}
        <div class="bg-white border border-slate-100 rounded-2xl p-6 shadow-card">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600
                            flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M10 2v7.5L4.5 19a2 2 0 0 0 1.7 3h11.6a2 2 0 0 0 1.7-3L14 9.5V2" />
                        <path d="M8 2h8M8 14h8" />
                    </svg>
                </div>

                <div>
                    <p class="text-sm text-slate-400 font-medium">
                        Total Riwayat Imunisasi
                    </p>
                    <h2 class="text-2xl font-extrabold text-slate-800">
                        {{ number_format($totalImunisasi) }}
                    </h2>
                </div>
            </div>
        </div>

        {{-- Tabel Data --}}
        <div class="bg-white border border-slate-100 rounded-2xl shadow-card overflow-hidden">

            <div class="p-6 border-b border-slate-100">
                <form action="{{ route('bidan.imunisasi.index') }}" method="GET" class="flex flex-col sm:flex-row gap-3">

                    <div class="relative flex-1">
                        <svg xmlns="http://www.w3.org/2000/svg"
                            class="w-5 h-5 absolute left-4 top-1/2 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24"
                            fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                            stroke-linejoin="round">
                            <circle cx="11" cy="11" r="8" />
                            <path d="m21 21-4.35-4.35" />
                        </svg>

                        <input type="text" name="search" value="{{ request('search') }}"
                            placeholder="Cari nama balita atau NIK..." class="w-full pl-12 pr-4 py-3 rounded-xl border border-slate-200
                                   focus:outline-none focus:ring-2 focus:ring-blue-100
                                   focus:border-blue-500 text-sm">
                    </div>

                    <button type="submit" class="px-6 py-3 bg-[#155DFC] hover:bg-blue-700 text-white
           rounded-xl font-bold text-sm transition">
                        Cari
                    </button>

                    @if(request('search'))
                        <a href="{{ route('bidan.imunisasi.index') }}" class="px-5 py-3 bg-slate-100 hover:bg-slate-200
                                       text-slate-600 rounded-xl font-bold text-sm
                                       text-center transition">
                            Reset
                        </a>
                    @endif
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider">
                        <tr>
                            <th class="px-6 py-4 font-bold">No.</th>
                            <th class="px-6 py-4 font-bold">Nama Balita</th>
                            <th class="px-6 py-4 font-bold">Jenis Vaksin</th>
                            <th class="px-6 py-4 font-bold">Dosis</th>
                            <th class="px-6 py-4 font-bold">Tanggal Pemberian</th>
                            <th class="px-6 py-4 font-bold text-center">Aksi</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100 text-sm">
                        @forelse($imunisasi as $item)
                            <tr class="hover:bg-slate-50 transition">
                                <td class="px-6 py-4 text-slate-400">
                                    {{ $imunisasi->firstItem() + $loop->index }}
                                </td>

                                <td class="px-6 py-4">
                                    <p class="font-bold text-slate-700">
                                        {{ $item->anak->nama_anak ?? '-' }}
                                    </p>
                                    <p class="text-xs text-slate-400 mt-1">
                                        {{ $item->nik_anak }}
                                    </p>
                                </td>

                                <td class="px-6 py-4 text-slate-600">
                                    {{ $item->jenisVaksin->nama_vaksin ?? '-' }}
                                </td>

                                <td class="px-6 py-4 text-slate-600">
                                    {{ $item->urutan_dosis ? 'Dosis ' . $item->urutan_dosis : '-' }}
                                </td>

                                <td class="px-6 py-4 text-slate-600">
                                    {{ $item->tgl_pemberian?->format('d-m-Y') ?? '-' }}
                                </td>

                                <td class="px-6 py-4">
                                    <div class="flex items-center justify-center gap-2">

                                        <a href="{{ route('bidan.imunisasi.show', $item->id_imunisasi) }}" class="px-3 py-2 rounded-lg bg-blue-50
                                                       text-blue-600 hover:bg-blue-100
                                                       font-semibold text-xs">
                                            Detail
                                        </a>

                                        <a href="{{ route('bidan.imunisasi.edit', $item->id_imunisasi) }}" class="px-3 py-2 rounded-lg bg-amber-50
                                                       text-amber-600 hover:bg-amber-100
                                                       font-semibold text-xs">
                                            Edit
                                        </a>

                                        <form action="{{ route('bidan.imunisasi.destroy', $item->id_imunisasi) }}" method="POST"
                                            onsubmit="return confirm('Yakin ingin menghapus data imunisasi ini?')">
                                            @csrf
                                            @method('DELETE')

                                            <button type="submit" class="px-3 py-2 rounded-lg bg-red-50
                                                           text-red-600 hover:bg-red-100
                                                           font-semibold text-xs">
                                                Hapus
                                            </button>
                                        </form>

                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center">
                                    <div class="flex flex-col items-center">
                                        <div class="w-14 h-14 rounded-full bg-slate-100
                                                        flex items-center justify-center mb-3">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-7 h-7 text-slate-400"
                                                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                                <path d="M10 2v7.5L4.5 19a2 2 0 0 0 1.7 3h11.6a2 2 0 0 0 1.7-3L14 9.5V2" />
                                                <path d="M8 2h8" />
                                            </svg>
                                        </div>

                                        <p class="font-bold text-slate-600">
                                            Belum ada data imunisasi
                                        </p>
                                        <p class="text-xs text-slate-400 mt-1">
                                            Data imunisasi balita akan ditampilkan di sini.
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            @if($imunisasi->hasPages())
                <div class="px-6 py-4 border-t border-slate-100">
                    {{ $imunisasi->links() }}
                </div>
            @endif

        </div>
    </div>
@endsection