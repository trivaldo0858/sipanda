@extends('layouts.superadmin')

@section('title', 'Laporan Global')

@section('content')
    <div class="space-y-8">

        {{-- HEADER --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold leading-8 text-slate-800">
                    Laporan Global
                </h1>
                <p class="mt-1 text-sm text-slate-500">
                    Rekap pemeriksaan dan imunisasi dari seluruh Posyandu.
                </p>
            </div>

            <div class="report-actions">
                <button type="button" onclick="window.print()"
                    class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-[#155DFC] px-5 text-sm font-semibold text-white transition-colors hover:bg-blue-700">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" />
                        <path d="M6 14h12v8H6z" />
                    </svg>
                    Cetak Laporan
                </button>
            </div>
        </div>


        <form action="{{ route('superadmin.laporan.index') }}" method="GET"
            class="report-filter rounded-2xl border border-slate-200 bg-slate-50 p-4">

            <div class="flex flex-col gap-3 lg:flex-row lg:items-end">

                <div class="min-w-0 flex-[1.5]">
                    <label for="id_posyandu" class="mb-1.5 block text-sm font-semibold text-slate-700">
                        Posyandu
                    </label>
                    <select id="id_posyandu" name="id_posyandu"
                        class="h-10 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm text-slate-700 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                        <option value="">Semua Posyandu</option>
                        @foreach ($posyanduList as $posyandu)
                            <option value="{{ $posyandu->id_posyandu }}" @selected((string) ($filters['id_posyandu'] ?? '') === (string) $posyandu->id_posyandu)>
                                {{ $posyandu->nama_posyandu }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-0 flex-1">
                    <label for="bulan" class="mb-1.5 block text-sm font-semibold text-slate-700">
                        Bulan
                    </label>
                    <select id="bulan" name="bulan"
                        class="h-10 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm text-slate-700 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                        <option value="">Semua Bulan</option>
                        @foreach (range(1, 12) as $month)
                            <option value="{{ sprintf('%02d', $month) }}" @selected(($filters['bulan'] ?? '') === sprintf('%02d', $month))>
                                {{ \Illuminate\Support\Carbon::create()->month($month)->translatedFormat('F') }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-0 flex-1">
                    <label for="tahun" class="mb-1.5 block text-sm font-semibold text-slate-700">
                        Tahun
                    </label>
                    <select id="tahun" name="tahun"
                        class="h-10 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm text-slate-700 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                        <option value="">Semua Tahun</option>
                        @foreach ($tahunTersedia as $year)
                            <option value="{{ $year }}" @selected((string) ($filters['tahun'] ?? '') === (string) $year)>
                                {{ $year }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <button type="submit"
                    class="h-10 shrink-0 rounded-xl bg-[#155DFC] px-5 text-sm font-semibold text-white transition-colors hover:bg-blue-700">
                    Filter
                </button>

                <a href="{{ route('superadmin.laporan.index') }}"
                    class="inline-flex h-10 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white px-5 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-100">
                    Reset
                </a>

            </div>

            @if ($errors->any())
                <p class="mt-3 text-sm font-medium text-red-700" role="alert">
                    {{ $errors->first() }}
                </p>
            @endif

        </form>


        {{-- RINGKASAN STATISTIK --}}
        @php
            $kpiItems = [
                [
                    'label' => 'Posyandu Terdaftar',
                    'value' => $ringkasan['posyandu'],
                    'icon' => 'M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6',
                    'tone' => 'blue',
                ],
                [
                    'label' => 'Balita Terdaftar',
                    'value' => $ringkasan['anak'],
                    'icon' => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8M20 8v6M23 11h-6',
                    'tone' => 'green',
                ],
                [
                    'label' => 'Pemeriksaan / Penimbangan',
                    'value' => $ringkasan['pemeriksaan'],
                    'icon' => 'M4 19V5M4 19h17M8 15l4-4 3 3 5-7',
                    'tone' => 'amber',
                ],
                [
                    'label' => 'Imunisasi Diberikan',
                    'value' => $ringkasan['imunisasi'],
                    'icon' => 'M18 3l3 3M5 19l11-11M3 21l2-2M14 4l6 6M8 12l4 4',
                    'tone' => 'violet',
                ],
            ];
        @endphp

        <section aria-label="Ringkasan statistik" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

            @foreach ($kpiItems as $item)
                <article class="rounded-2xl border border-slate-200 bg-white p-5">
                    <div class="flex items-center justify-between gap-3">

                        <div class="min-w-0">
                            <p class="text-sm font-medium leading-5 text-slate-500">
                                {{ $item['label'] }}
                            </p>

                            <p class="mt-3 text-2xl font-bold tabular-nums text-slate-800">
                                {{ number_format($item['value']) }}
                            </p>
                        </div>

                        <span
                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl
                                                                            {{ $item['tone'] === 'blue' ? 'bg-blue-50 text-blue-700' : '' }}
                                                                            {{ $item['tone'] === 'green' ? 'bg-emerald-50 text-emerald-700' : '' }}
                                                                            {{ $item['tone'] === 'amber' ? 'bg-amber-50 text-amber-700' : '' }}
                                                                            {{ $item['tone'] === 'violet' ? 'bg-violet-50 text-violet-700' : '' }}">

                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
                                aria-hidden="true">
                                <path d="{{ $item['icon'] }}" />
                            </svg>
                        </span>
                    </div>
                </article>
            @endforeach
        </section>

        {{-- REKAPITULASI POSYANDU --}}
        <section class="space-y-4">

            <div>
                <h2 class="text-lg font-bold text-slate-800">
                    Rekapitulasi per Posyandu
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    Ringkasan jumlah anak, pemeriksaan, dan imunisasi setiap Posyandu.
                </p>
            </div>

            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">

                <table class="w-full table-fixed border-collapse text-sm">

                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-600">
                        <tr>
                            <th class="w-[30%] px-5 py-4 text-left font-bold">
                                Posyandu
                            </th>

                            <th class="w-[30%] px-5 py-4 text-left font-bold">
                                Wilayah
                            </th>

                            <th class="w-[13%] px-2 py-4 text-center font-bold">
                                Anak
                            </th>

                            <th class="w-[15%] px-2 py-4 text-center font-bold">
                                Pemeriksaan
                            </th>

                            <th class="w-[12%] px-2 py-4 text-center font-bold">
                                Imunisasi
                            </th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100 text-slate-700">

                        @forelse ($rekapitulasi as $item)
                            <tr class="transition-colors hover:bg-blue-50/30">

                                <td class="break-words px-5 py-4 font-semibold text-slate-800">
                                    {{ $item['nama_posyandu'] }}
                                </td>

                                <td class="break-words px-5 py-4 text-slate-500">
                                    {{ $item['wilayah'] ?: '-' }}
                                </td>

                                <td class="px-2 py-4 text-center tabular-nums">
                                    {{ number_format($item['jumlah_anak']) }}
                                </td>

                                <td class="px-2 py-4 text-center tabular-nums">
                                    {{ number_format($item['jumlah_pemeriksaan']) }}
                                </td>

                                <td class="px-2 py-4 text-center tabular-nums">
                                    {{ number_format($item['jumlah_imunisasi']) }}
                                </td>

                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-10 text-center text-sm text-slate-500">
                                    Belum ada Posyandu untuk filter yang dipilih.
                                </td>
                            </tr>
                        @endforelse

                    </tbody>

                    @if ($rekapitulasi->isNotEmpty())
                        <tfoot class="border-t-2 border-slate-200 bg-slate-50 font-bold text-slate-800">
                            <tr>
                                <td colspan="2" class="px-5 py-4">
                                    Total Keseluruhan
                                </td>

                                <td class="px-2 py-4 text-center tabular-nums">
                                    {{ number_format($ringkasan['anak']) }}
                                </td>

                                <td class="px-2 py-4 text-center tabular-nums">
                                    {{ number_format($ringkasan['pemeriksaan']) }}
                                </td>

                                <td class="px-2 py-4 text-center tabular-nums">
                                    {{ number_format($ringkasan['imunisasi']) }}
                                </td>
                            </tr>
                        </tfoot>
                    @endif

                </table>
            </div>
        </section>

    </div>
@endsection

{{-- STYLE CETAK LAPORAN --}}
@push('styles')
    <style>
        @media print {

            body,
            #appShell {
                background: #fff !important;
            }

            #appShell {
                display: block !important;
                min-height: 0 !important;
                padding: 0 !important;
            }

            #sidebar,
            .report-filter,
            .report-actions {
                display: none !important;
            }

            #mainContent {
                width: 100% !important;
                padding: 0 !important;
                overflow: visible !important;
                border: 0 !important;
                border-radius: 0 !important;
                box-shadow: none !important;
            }

            table {
                width: 100% !important;
                min-width: 0 !important;
                font-size: 9pt !important;
            }

            th,
            td {
                padding: 8px !important;
            }

            section,
            article,
            tr {
                break-inside: avoid;
            }
        }
    </style>
@endpush