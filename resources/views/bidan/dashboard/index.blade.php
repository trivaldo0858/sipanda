@extends('layouts.bidan')

@section('title', 'Dashboard Bidan')

@section('content')
    <div class="space-y-6">

        {{-- Header --}}
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-xl font-bold text-slate-800">
                    Dashboard Bidan
                </h1>
                <p class="mt-1 text-sm text-slate-500">
                    Ringkasan data dan aktivitas seluruh Posyandu binaan.
                </p>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white px-4 py-2">
                <p class="text-xs text-slate-500">Bidan</p>
                <p class="font-semibold text-slate-800">
                    {{ $bidan->nama_bidan }}
                </p>
            </div>
        </div>

        {{-- Kartu Statistik --}}
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4">

            {{-- Total Posyandu --}}
            <div class="flex items-center justify-between rounded-2xl border border-slate-100 bg-white p-6 shadow-sm">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400">
                        Total Posyandu
                    </p>
                    <p class="mt-2 text-3xl font-extrabold text-slate-800">
                        {{ number_format($stats['total_posyandu']) }}
                    </p>
                    <p class="mt-1 text-xs text-slate-500">
                        Posyandu tempat bertugas
                    </p>
                </div>

                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 21h18" />
                        <path d="M5 21V7l8-4v18" />
                        <path d="M19 21V11l-6-4" />
                        <path d="M9 9v.01M9 13v.01M9 17v.01" />
                        <path d="M16 13v.01M16 17v.01" />
                    </svg>
                </div>
            </div>

            {{-- Total Anak --}}
            <div class="flex items-center justify-between rounded-2xl border border-slate-100 bg-white p-6 shadow-sm">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400">
                        Total Anak
                    </p>
                    <p class="mt-2 text-3xl font-extrabold text-slate-800">
                        {{ number_format($stats['total_anak']) }}
                    </p>
                    <p class="mt-1 text-xs text-slate-500">
                        Anak di seluruh Posyandu binaan
                    </p>
                </div>

                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="9" cy="7" r="4" />
                        <path d="M2 21v-2a7 7 0 0 1 14 0v2" />
                        <path d="M16 3.5a4 4 0 0 1 0 7.5" />
                        <path d="M19 14a5 5 0 0 1 3 4.5V21" />
                    </svg>
                </div>
            </div>

            {{-- Total Pemeriksaan --}}
            <div class="flex items-center justify-between rounded-2xl border border-slate-100 bg-white p-6 shadow-sm">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400">
                        Total Pemeriksaan
                    </p>
                    <p class="mt-2 text-3xl font-extrabold text-slate-800">
                        {{ number_format($stats['total_pemeriksaan']) }}
                    </p>
                    <p class="mt-1 text-xs text-slate-500">
                        Catatan seluruh Posyandu binaan
                    </p>
                </div>

                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="4" y="3" width="16" height="18" rx="2" />
                        <path d="M8 8h8M8 12h8M8 16h5" />
                    </svg>
                </div>
            </div>

            {{-- Total Imunisasi --}}
            <div class="flex items-center justify-between rounded-2xl border border-slate-100 bg-white p-6 shadow-sm">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400">
                        Total Imunisasi
                    </p>
                    <p class="mt-2 text-3xl font-extrabold text-slate-800">
                        {{ number_format($stats['total_imunisasi']) }}
                    </p>
                    <p class="mt-1 text-xs text-slate-500">
                        Catatan seluruh Posyandu binaan
                    </p>
                </div>

                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-green-50 text-green-600">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m8 12 2.5 2.5L16 9" />
                        <circle cx="12" cy="12" r="9" />
                    </svg>
                </div>
            </div>

        </div>

        {{-- Aktivitas Terbaru --}}
        <div class="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm">

            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="font-bold text-slate-800">
                    Aktivitas Terbaru
                </h2>
                <p class="mt-1 text-xs text-slate-500">
                    Lima aktivitas pemeriksaan dan imunisasi terakhir di seluruh Posyandu tempat bertugas.
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-5 py-3 font-semibold">Jenis Aktivitas</th>
                            <th class="px-5 py-3 font-semibold">Nama Anak</th>
                            <th class="px-5 py-3 font-semibold">Keterangan</th>
                            <th class="px-5 py-3 font-semibold">Lokasi Posyandu</th>
                            <th class="px-5 py-3 font-semibold">Tanggal</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">
                        @forelse ($aktivitasTerbaru as $aktivitas)
                                        <tr class="hover:bg-slate-50/70">
                                            <td class="px-5 py-4">
                                                <span class="inline-flex rounded-lg px-3 py-1 text-xs font-semibold
                                                            {{ $aktivitas['jenis'] === 'Pemeriksaan'
                            ? 'bg-blue-50 text-blue-600'
                            : 'bg-green-50 text-green-600' }}">
                                                    {{ $aktivitas['jenis'] }}
                                                </span>
                                            </td>

                                            <td class="px-5 py-4 font-medium text-slate-700">
                                                {{ $aktivitas['nama_anak'] }}
                                            </td>

                                            <td class="px-5 py-4 text-slate-600">
                                                {{ $aktivitas['keterangan'] }}
                                            </td>

                                            <td class="px-5 py-4 text-slate-600">
                                                {{ $aktivitas['lokasi'] }}
                                            </td>

                                            <td class="whitespace-nowrap px-5 py-4 text-slate-600">
                                                {{ $aktivitas['tanggal']
                            ? \Carbon\Carbon::parse($aktivitas['tanggal'])->format('d/m/Y')
                            : '-' }}
                                            </td>
                                        </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-10 text-center text-sm text-slate-500">
                                    Belum ada aktivitas di seluruh Posyandu tempat bertugas.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection