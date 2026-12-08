@extends('layouts.superadmin')

@section('title', 'Laporan Global')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold leading-8 text-slate-800">Laporan Global</h1>
                <p class="mt-1 text-sm text-slate-500">Rekap pemeriksaan dan imunisasi dari seluruh Posyandu.</p>
            </div>
            <div class="report-actions flex flex-wrap gap-2">
                <button type="button" onclick="window.print()"
                    class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-[#155DFC] px-4 text-sm font-semibold text-white transition-colors hover:bg-blue-700">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" />
                        <path d="M6 14h12v8H6z" />
                    </svg>
                    Cetak Laporan
                </button>
            </div>
        </div>

        <form action="{{ route('superadmin.laporan.index') }}" method="GET"
            class="report-filter rounded-2xl border border-slate-200 bg-slate-50 p-4">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-[minmax(220px,1.5fr)_minmax(150px,1fr)_minmax(130px,1fr)_auto_auto] lg:items-end">
                <div>
                    <label for="id_posyandu" class="mb-1.5 block text-sm font-semibold text-slate-700">Posyandu</label>
                    <select id="id_posyandu" name="id_posyandu" class="h-11 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm text-slate-700 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                        <option value="">Semua Posyandu</option>
                        @foreach ($posyanduList as $posyandu)
                            <option value="{{ $posyandu->id_posyandu }}" @selected((string) ($filters['id_posyandu'] ?? '') === (string) $posyandu->id_posyandu)>
                                {{ $posyandu->nama_posyandu }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="bulan" class="mb-1.5 block text-sm font-semibold text-slate-700">Bulan</label>
                    <select id="bulan" name="bulan" class="h-11 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm text-slate-700 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                        <option value="">Semua Bulan</option>
                        @foreach (range(1, 12) as $month)
                            <option value="{{ sprintf('%02d', $month) }}" @selected(($filters['bulan'] ?? '') === sprintf('%02d', $month))>
                                {{ \Illuminate\Support\Carbon::create()->month($month)->translatedFormat('F') }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="tahun" class="mb-1.5 block text-sm font-semibold text-slate-700">Tahun</label>
                    <select id="tahun" name="tahun" class="h-11 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm text-slate-700 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                        <option value="">Semua Tahun</option>
                        @foreach ($tahunTersedia as $year)
                            <option value="{{ $year }}" @selected((string) ($filters['tahun'] ?? '') === (string) $year)>{{ $year }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="h-11 rounded-xl bg-[#155DFC] px-5 text-sm font-bold text-white transition-colors hover:bg-blue-700">Filter</button>
                <a href="{{ route('superadmin.laporan.index') }}" class="inline-flex h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-5 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-100">Reset</a>
            </div>
            @if ($errors->any())
                <p class="mt-3 text-sm font-medium text-red-700" role="alert">{{ $errors->first() }}</p>
            @endif
        </form>

        <section aria-label="Ringkasan KPI global" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @php
                $kpiItems = [
                    ['label' => 'Posyandu Terdaftar', 'value' => $ringkasan['posyandu'], 'icon' => 'M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6', 'tone' => 'blue'],
                    ['label' => 'Balita Terdaftar', 'value' => $ringkasan['anak'], 'icon' => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8M20 8v6M23 11h-6', 'tone' => 'green'],
                    ['label' => 'Pemeriksaan / Penimbangan', 'value' => $ringkasan['pemeriksaan'], 'icon' => 'M4 19V5M4 19h17M8 15l4-4 3 3 5-7', 'tone' => 'amber'],
                    ['label' => 'Imunisasi Diberikan', 'value' => $ringkasan['imunisasi'], 'icon' => 'M18 3l3 3M5 19l11-11M3 21l2-2M14 4l6 6M8 12l4 4', 'tone' => 'violet'],
                ];
            @endphp
            @foreach ($kpiItems as $item)
                <article class="rounded-2xl border border-slate-200 bg-white p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-medium text-slate-500">{{ $item['label'] }}</p>
                            <p class="mt-2 text-3xl font-bold tabular-nums text-slate-800">{{ number_format($item['value']) }}</p>
                        </div>
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl
                            {{ $item['tone'] === 'blue' ? 'bg-blue-50 text-blue-700' : '' }}
                            {{ $item['tone'] === 'green' ? 'bg-emerald-50 text-emerald-700' : '' }}
                            {{ $item['tone'] === 'amber' ? 'bg-amber-50 text-amber-700' : '' }}
                            {{ $item['tone'] === 'violet' ? 'bg-violet-50 text-violet-700' : '' }}">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="{{ $item['icon'] }}" />
                            </svg>
                        </span>
                    </div>
                </article>
            @endforeach
        </section>

        <section class="space-y-3">
            <div>
                <h2 class="text-lg font-bold text-slate-800">Rekapitulasi per Posyandu</h2>
                <p class="mt-1 text-sm text-slate-500">Jumlah balita adalah data terdaftar saat ini; pemeriksaan dan imunisasi mengikuti filter tanggal.</p>
            </div>
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[900px] border-collapse text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-600">
                            <tr>
                                <th class="px-4 py-3 text-left font-bold">Posyandu</th>
                                <th class="px-4 py-3 text-left font-bold">Wilayah / Alamat</th>
                                <th class="px-4 py-3 text-right font-bold">Balita</th>
                                <th class="px-4 py-3 text-right font-bold">Pemeriksaan</th>
                                <th class="px-4 py-3 text-right font-bold">Imunisasi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            @forelse ($rekapitulasi as $item)
                                <tr>
                                    <td class="px-4 py-3 font-semibold text-slate-800">{{ $item['nama_posyandu'] }}</td>
                                    <td class="px-4 py-3">
                                        <span class="block">{{ $item['wilayah'] ?: '-' }}</span>
                                        <span class="mt-0.5 block text-xs text-slate-500">{{ $item['alamat'] ?: '-' }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-right tabular-nums">{{ number_format($item['jumlah_anak']) }}</td>
                                    <td class="px-4 py-3 text-right tabular-nums">{{ number_format($item['jumlah_pemeriksaan']) }}</td>
                                    <td class="px-4 py-3 text-right tabular-nums">{{ number_format($item['jumlah_imunisasi']) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-4 py-10 text-center text-slate-500">Belum ada Posyandu untuk filter yang dipilih.</td></tr>
                            @endforelse
                        </tbody>
                        @if ($rekapitulasi->isNotEmpty())
                            <tfoot class="border-t-2 border-slate-200 bg-slate-50 font-bold text-slate-800">
                                <tr>
                                    <td colspan="2" class="px-4 py-3">Total Keseluruhan</td>
                                    <td class="px-4 py-3 text-right tabular-nums">{{ number_format($ringkasan['anak']) }}</td>
                                    <td class="px-4 py-3 text-right tabular-nums">{{ number_format($ringkasan['pemeriksaan']) }}</td>
                                    <td class="px-4 py-3 text-right tabular-nums">{{ number_format($ringkasan['imunisasi']) }}</td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </section>

        <section class="space-y-3">
            <div>
                <h2 class="text-lg font-bold text-slate-800">Rincian Data Pemeriksaan Seluruh Posyandu</h2>
                <p class="mt-1 text-sm text-slate-500">Menampilkan tanggal, unit, identitas anak, hasil pengukuran, dan catatan yang tersimpan.</p>
            </div>
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[980px] border-collapse text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-600">
                            <tr>
                                <th class="px-4 py-3 text-left font-bold">Tanggal Periksa</th>
                                <th class="px-4 py-3 text-left font-bold">Nama Posyandu</th>
                                <th class="px-4 py-3 text-left font-bold">Nama Anak</th>
                                <th class="px-4 py-3 text-left font-bold">NIK Anak</th>
                                <th class="px-4 py-3 text-right font-bold">Berat (kg)</th>
                                <th class="px-4 py-3 text-right font-bold">Tinggi (cm)</th>
                                <th class="px-4 py-3 text-left font-bold">Catatan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            @forelse ($pemeriksaan as $item)
                                <tr>
                                    <td class="whitespace-nowrap px-4 py-3">{{ $item->tgl_periksa?->format('d/m/Y') ?? '-' }}</td>
                                    <td class="px-4 py-3">{{ $item->posyandu?->nama_posyandu ?? 'Posyandu tidak tersedia' }}</td>
                                    <td class="px-4 py-3">{{ $item->anak?->nama_anak ?? 'Anak tidak tersedia' }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 font-mono text-xs">{{ $item->nik_anak }}</td>
                                    <td class="px-4 py-3 text-right tabular-nums">{{ $item->berat_badan !== null ? number_format((float) $item->berat_badan, 1) : '-' }}</td>
                                    <td class="px-4 py-3 text-right tabular-nums">{{ $item->tinggi_badan !== null ? number_format((float) $item->tinggi_badan, 1) : '-' }}</td>
                                    <td class="max-w-xs whitespace-normal px-4 py-3">{{ $item->keluhan ?: '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="px-4 py-10 text-center text-slate-500">Belum ada data pemeriksaan untuk filter yang dipilih.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="report-pagination">
                {{ $pemeriksaan->links() }}
            </div>
        </section>
    </div>
@endsection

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
            .report-actions,
            .report-pagination {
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

            .overflow-x-auto {
                overflow: visible !important;
            }

            table {
                width: 100% !important;
                min-width: 0 !important;
                font-size: 9pt !important;
            }

            th,
            td {
                padding: 6px !important;
            }

            section,
            article,
            tr {
                break-inside: avoid;
            }
        }
    </style>
@endpush
