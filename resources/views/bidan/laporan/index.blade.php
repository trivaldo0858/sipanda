@extends('layouts.bidan')

@section('title', 'Laporan Bidan')

@section('content')
    @php
        $periodeLabel = $periodeAwal->format('d M Y') . ' - ' . $periodeAkhir->format('d M Y');

        $statistik = [
            [
                'label' => 'Anak Terdaftar',
                'value' => $ringkasan['balita_terdaftar'],
                'description' => 'Total anak di wilayah binaan',
                'icon' => 'fa-solid fa-children',
                'color' => 'text-[#155DFC]',
                'background' => 'bg-[#EBF3FF]',
            ],
            [
                'label' => 'Pemeriksaan',
                'value' => $ringkasan['pemeriksaan'],
                'description' => 'Catatan pemeriksaan',
                'icon' => 'fa-solid fa-notes-medical',
                'color' => 'text-[#0891B2]',
                'background' => 'bg-[#ECFEFF]',
            ],
            [
                'label' => 'Anak Diperiksa',
                'value' => $ringkasan['balita_diperiksa'],
                'description' => 'Anak unik yang diperiksa',
                'icon' => 'fa-solid fa-user-check',
                'color' => 'text-[#7C3AED]',
                'background' => 'bg-[#F5F3FF]',
            ],
            [
                'label' => 'Imunisasi',
                'value' => $ringkasan['imunisasi'],
                'description' => 'Pemberian vaksin tercatat',
                'icon' => 'fa-solid fa-syringe',
                'color' => 'text-[#059669]',
                'background' => 'bg-[#ECFDF5]',
            ],
            [
                'label' => 'Jadwal Posyandu',
                'value' => $ringkasan['jadwal'],
                'description' => 'Agenda kegiatan tercatat',
                'icon' => 'fa-solid fa-calendar-check',
                'color' => 'text-[#D97706]',
                'background' => 'bg-[#FFFBEB]',
            ],
        ];
    @endphp

    <div class="space-y-6 pb-8">

        {{-- Header --}}
        <section class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-[#155DFC]">
                    <i class="fa-solid fa-chart-column"></i>
                    <span>Rekapitulasi Data Bidan</span>
                </div>

                <h1 class="mt-2 text-2xl font-extrabold tracking-tight text-[#0F172A] sm:text-3xl">
                    Laporan Bidan
                </h1>

                <p class="mt-2 max-w-xl text-sm leading-relaxed text-[#64748B]">
                    Pantau data pemeriksaan, imunisasi, dan jadwal kegiatan dari seluruh Posyandu binaan.
                </p>
            </div>

            <div class="report-actions flex flex-wrap gap-2">
                <button type="button" onclick="window.print()"
                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-[#155DFC] px-5 text-sm font-bold text-white shadow-sm transition hover:bg-[#0A4FD6] focus:outline-none focus:ring-2 focus:ring-[#155DFC] focus:ring-offset-2">
                    <i class="fa-solid fa-print"></i>
                    Cetak
                </button>
            </div>
        </section>

        {{-- Filter --}}
        <section class="rounded-2xl border border-[#DCE7F5] bg-white p-4 shadow-sm sm:p-5" aria-label="Filter laporan">

            <div class="mb-4 flex items-start gap-3">
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#EBF3FF] text-[#155DFC]">
                    <i class="fa-solid fa-sliders text-lg"></i>
                </div>

                <div>
                    <h2 class="font-bold text-[#0F172A]">Filter Laporan</h2>
                    <p class="mt-1 text-xs leading-relaxed text-[#64748B]">
                        Pilih wilayah Posyandu binaan dan rentang tanggal laporan.
                    </p>
                    <p
                        class="mt-2 inline-flex items-center gap-1.5 rounded-lg bg-[#F1F6FF] px-2.5 py-1 text-xs font-semibold text-[#155DFC]">
                        <i class="fa-regular fa-calendar"></i>
                        {{ $periodeLabel }}
                    </p>
                </div>
            </div>

            <form action="{{ route('bidan.laporan.index') }}" method="GET"
                class="grid w-full gap-3 sm:grid-cols-2 xl:grid-cols-[1.4fr_1fr_1fr_auto] xl:items-end">

                <label for="posyandu-id" class="block text-xs font-semibold text-[#475569]">
                    Wilayah Posyandu
                    <select id="posyandu-id" name="posyandu_id"
                        class="mt-1.5 block min-h-11 w-full rounded-xl border border-[#DCE3ED] bg-[#F8FAFC] px-3 text-sm font-medium text-[#0F172A] outline-none transition focus:border-[#155DFC] focus:bg-white focus:ring-2 focus:ring-[#155DFC]/15">
                        <option value="">Semua Posyandu Binaan</option>
                        @foreach ($posyandu as $lokasi)
                            <option value="{{ $lokasi->id_posyandu }}" {{ (string) $idPosyanduTerpilih === (string) $lokasi->id_posyandu ? 'selected' : '' }}>
                                {{ $lokasi->nama_posyandu }}
                            </option>
                        @endforeach
                    </select>
                </label>

                <label for="tanggal-mulai" class="block text-xs font-semibold text-[#475569]">
                    Tanggal Mulai
                    <input id="tanggal-mulai" type="date" name="tanggal_mulai" value="{{ $periodeAwal->format('Y-m-d') }}"
                        required
                        class="mt-1.5 block min-h-11 w-full rounded-xl border border-[#DCE3ED] bg-[#F8FAFC] px-3 text-sm font-medium text-[#0F172A] outline-none transition focus:border-[#155DFC] focus:bg-white focus:ring-2 focus:ring-[#155DFC]/15">
                </label>

                <label for="tanggal-akhir" class="block text-xs font-semibold text-[#475569]">
                    Tanggal Akhir
                    <input id="tanggal-akhir" type="date" name="tanggal_akhir" value="{{ $periodeAkhir->format('Y-m-d') }}"
                        required min="{{ $periodeAwal->format('Y-m-d') }}"
                        class="mt-1.5 block min-h-11 w-full rounded-xl border border-[#DCE3ED] bg-[#F8FAFC] px-3 text-sm font-medium text-[#0F172A] outline-none transition focus:border-[#155DFC] focus:bg-white focus:ring-2 focus:ring-[#155DFC]/15">
                </label>

                <button type="submit"
                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-[#155DFC] px-5 text-sm font-bold text-white transition hover:bg-[#0A4FD6] focus:outline-none focus:ring-2 focus:ring-[#155DFC] focus:ring-offset-2">
                    <i class="fa-solid fa-filter"></i>
                    Tampilkan
                </button>
            </form>
        </section>

        {{-- Pesan Validasi --}}
        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-[#FECACA] bg-[#FEF2F2] px-4 py-3 text-sm text-[#B91C1C]">
                <div class="flex items-start gap-2">
                    <i class="fa-solid fa-circle-exclamation mt-0.5"></i>
                    <div>
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

        {{-- Informasi Cakupan --}}
        <section
            class="flex flex-col gap-2 rounded-xl border border-[#DCE7F5] bg-[#F1F6FF] px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-2 text-sm text-[#334155]">
                <i class="fa-solid fa-location-dot text-[#155DFC]"></i>
                <span class="font-semibold">Cakupan laporan:</span>
                <span>{{ $namaCakupan }}</span>
            </div>
            <span class="text-xs text-[#64748B]">
                {{ $periodeLabel }}
            </span>
        </section>

        {{-- Ringkasan --}}
        <section aria-label="Ringkasan laporan">
            <div class="mb-3">
                <h2 class="font-bold text-[#0F172A]">Ringkasan Laporan</h2>
                <p class="mt-1 text-xs text-[#64748B]">
                    Ikhtisar data wilayah binaan pada periode terpilih.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-5">
                @foreach ($statistik as $stat)
                    <article
                        class="rounded-2xl border border-[#E2E8F0] bg-white p-4 shadow-sm transition hover:border-[#BFD3F8]">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="text-xs font-semibold text-[#64748B]">{{ $stat['label'] }}</p>
                                <p class="mt-2 text-2xl font-extrabold tabular-nums text-[#0F172A]">
                                    {{ number_format($stat['value']) }}
                                </p>
                            </div>

                            <div
                                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $stat['background'] }} {{ $stat['color'] }}">
                                <i class="{{ $stat['icon'] }} text-lg"></i>
                            </div>
                        </div>

                        <p class="mt-3 border-t border-[#F1F5F9] pt-3 text-xs text-[#94A3B8]">
                            {{ $stat['description'] }}
                        </p>
                    </article>
                @endforeach
            </div>
        </section>

        {{-- Pemeriksaan --}}
        <section class="overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white shadow-sm"
            aria-labelledby="pemeriksaan-report-heading">

            <div
                class="flex flex-col gap-3 border-b border-[#E2E8F0] px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#EBF3FF] text-[#155DFC]">
                        <i class="fa-solid fa-notes-medical"></i>
                    </div>
                    <div>
                        <h2 id="pemeriksaan-report-heading" class="font-bold text-[#0F172A]">
                            Data Pemeriksaan
                        </h2>
                        <p class="mt-1 text-xs text-[#64748B]">
                            Riwayat pengukuran pertumbuhan anak.
                        </p>
                    </div>
                </div>

                <span class="w-fit rounded-lg bg-[#F1F6FF] px-3 py-1.5 text-xs font-semibold text-[#155DFC]">
                    {{ $pemeriksaan->count() }} Data
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[900px] text-left text-sm">
                    <thead class="bg-[#F8FAFC] text-[11px] font-bold uppercase tracking-wider text-[#64748B]">
                        <tr>
                            <th class="px-5 py-3.5">Tanggal</th>
                            <th class="px-5 py-3.5">Posyandu</th>
                            <th class="px-5 py-3.5">NIK Anak</th>
                            <th class="px-5 py-3.5">Nama Anak</th>
                            <th class="px-5 py-3.5 text-right">BB (kg)</th>
                            <th class="px-5 py-3.5 text-right">TB (cm)</th>
                            <th class="px-5 py-3.5 text-right">LK (cm)</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-[#F1F5F9]">
                        @forelse ($pemeriksaan as $item)
                            <tr class="transition hover:bg-[#F8FAFC]">
                                <td class="whitespace-nowrap px-5 py-3.5 text-[#475569]">
                                    {{ $item->tgl_periksa?->format('d M Y') ?? '—' }}
                                </td>
                                <td class="px-5 py-3.5 text-[#475569]">
                                    {{ $item->posyandu?->nama_posyandu ?? '—' }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 font-medium text-[#64748B]">
                                    {{ $item->nik_anak }}
                                </td>
                                <td class="px-5 py-3.5 font-semibold text-[#0F172A]">
                                    {{ $item->anak?->nama_anak ?? 'Data anak tidak ditemukan' }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right tabular-nums text-[#475569]">
                                    {{ $item->berat_badan !== null ? number_format($item->berat_badan, 1, ',', '.') : '—' }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right tabular-nums text-[#475569]">
                                    {{ $item->tinggi_badan !== null ? number_format($item->tinggi_badan, 1, ',', '.') : '—' }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right tabular-nums text-[#475569]">
                                    {{ $item->lingkar_kepala !== null ? number_format($item->lingkar_kepala, 1, ',', '.') : '—' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-12 text-center">
                                    <div
                                        class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-[#F1F5F9] text-[#94A3B8]">
                                        <i class="fa-solid fa-notes-medical text-lg"></i>
                                    </div>
                                    <p class="mt-3 text-sm font-semibold text-[#475569]">
                                        Belum ada data pemeriksaan
                                    </p>
                                    <p class="mt-1 text-xs text-[#94A3B8]">
                                        Tidak ditemukan pemeriksaan pada periode ini.
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Imunisasi --}}
        <section class="overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white shadow-sm"
            aria-labelledby="imunisasi-report-heading">

            <div
                class="flex flex-col gap-3 border-b border-[#E2E8F0] px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#ECFDF5] text-[#059669]">
                        <i class="fa-solid fa-syringe"></i>
                    </div>
                    <div>
                        <h2 id="imunisasi-report-heading" class="font-bold text-[#0F172A]">
                            Data Imunisasi
                        </h2>
                        <p class="mt-1 text-xs text-[#64748B]">
                            Riwayat pemberian vaksin kepada anak.
                        </p>
                    </div>
                </div>

                <span class="w-fit rounded-lg bg-[#ECFDF5] px-3 py-1.5 text-xs font-semibold text-[#047857]">
                    {{ $imunisasi->count() }} Data
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[850px] text-left text-sm">
                    <thead class="bg-[#F8FAFC] text-[11px] font-bold uppercase tracking-wider text-[#64748B]">
                        <tr>
                            <th class="px-5 py-3.5">Tanggal Pemberian</th>
                            <th class="px-5 py-3.5">Posyandu</th>
                            <th class="px-5 py-3.5">Nama Anak</th>
                            <th class="px-5 py-3.5">NIK Anak</th>
                            <th class="px-5 py-3.5">Jenis Vaksin</th>
                            <th class="px-5 py-3.5">Keterangan Dosis</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-[#F1F5F9]">
                        @forelse ($imunisasi as $item)
                            <tr class="transition hover:bg-[#F8FAFC]">
                                <td class="whitespace-nowrap px-5 py-3.5 text-[#475569]">
                                    {{ $item->tgl_pemberian?->format('d M Y') ?? '—' }}
                                </td>
                                <td class="px-5 py-3.5 text-[#475569]">
                                    {{ $item->anak?->posyandu?->nama_posyandu ?? '—' }}
                                </td>
                                <td class="px-5 py-3.5 font-semibold text-[#0F172A]">
                                    {{ $item->anak?->nama_anak ?? 'Data anak tidak ditemukan' }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-[#64748B]">
                                    {{ $item->nik_anak }}
                                </td>
                                <td class="px-5 py-3.5 font-medium text-[#475569]">
                                    {{ $item->jenisVaksin?->nama_vaksin ?? '—' }}
                                </td>
                                <td class="px-5 py-3.5">
                                    <span
                                        class="inline-flex rounded-lg bg-[#F1F5F9] px-2.5 py-1 text-xs font-semibold text-[#475569]">
                                        {{ $item->urutan_dosis !== null ? 'Dosis ke-' . $item->urutan_dosis : '—' }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-12 text-center">
                                    <div
                                        class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-[#F1F5F9] text-[#94A3B8]">
                                        <i class="fa-solid fa-syringe text-lg"></i>
                                    </div>
                                    <p class="mt-3 text-sm font-semibold text-[#475569]">
                                        Belum ada data imunisasi
                                    </p>
                                    <p class="mt-1 text-xs text-[#94A3B8]">
                                        Tidak ditemukan imunisasi pada periode ini.
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Jadwal Posyandu --}}
        <section class="overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white shadow-sm"
            aria-labelledby="jadwal-report-heading">

            <div
                class="flex flex-col gap-3 border-b border-[#E2E8F0] px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#FFFBEB] text-[#D97706]">
                        <i class="fa-solid fa-calendar-check"></i>
                    </div>
                    <div>
                        <h2 id="jadwal-report-heading" class="font-bold text-[#0F172A]">
                            Jadwal Kegiatan Posyandu
                        </h2>
                        <p class="mt-1 text-xs text-[#64748B]">
                            Agenda kegiatan pada wilayah binaan.
                        </p>
                    </div>
                </div>

                <span class="w-fit rounded-lg bg-[#FFFBEB] px-3 py-1.5 text-xs font-semibold text-[#B45309]">
                    {{ $jadwal->count() }} Agenda
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[700px] text-left text-sm">
                    <thead class="bg-[#F8FAFC] text-[11px] font-bold uppercase tracking-wider text-[#64748B]">
                        <tr>
                            <th class="px-5 py-3.5">Tanggal</th>
                            <th class="px-5 py-3.5">Posyandu</th>
                            <th class="px-5 py-3.5">Agenda</th>
                            <th class="px-5 py-3.5">Lokasi</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-[#F1F5F9]">
                        @forelse ($jadwal as $item)
                            <tr class="transition hover:bg-[#F8FAFC]">
                                <td class="whitespace-nowrap px-5 py-3.5 font-medium text-[#475569]">
                                    {{ $item->tgl_kegiatan?->format('d M Y') ?? '—' }}
                                </td>
                                <td class="px-5 py-3.5 text-[#475569]">
                                    {{ $item->posyandu?->nama_posyandu ?? '—' }}
                                </td>
                                <td class="px-5 py-3.5 font-semibold text-[#0F172A]">
                                    {{ $item->agenda ?: 'Agenda belum dicatat' }}
                                </td>
                                <td class="px-5 py-3.5 text-[#64748B]">
                                    {{ $item->lokasi ?: '—' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-12 text-center">
                                    <div
                                        class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-[#F1F5F9] text-[#94A3B8]">
                                        <i class="fa-solid fa-calendar-xmark text-lg"></i>
                                    </div>
                                    <p class="mt-3 text-sm font-semibold text-[#475569]">
                                        Belum ada jadwal kegiatan
                                    </p>
                                    <p class="mt-1 text-xs text-[#94A3B8]">
                                        Tidak ditemukan agenda pada periode ini.
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    {{-- Tampilan Cetak --}}
    <style>
        @page {
            size: A4 landscape;
            margin: 12mm;
        }

        @media print {
            body {
                background: #fff !important;
                color: #0F172A !important;
                font-size: 10px !important;
            }

            aside,
            nav,
            .report-actions,
            [aria-label="Filter laporan"] {
                display: none !important;
            }

            #appShell {
                display: block !important;
                min-height: 0 !important;
                padding: 0 !important;
            }

            body main {
                width: 100% !important;
                max-width: none !important;
                min-height: 0 !important;
                padding: 0 !important;
                margin: 0 !important;
                overflow: visible !important;
                border: 0 !important;
                border-radius: 0 !important;
                box-shadow: none !important;
            }

            body main>div {
                padding-bottom: 0 !important;
            }

            section,
            article {
                break-inside: avoid;
                box-shadow: none !important;
            }

            table {
                width: 100% !important;
                font-size: 9px !important;
            }

            th,
            td {
                padding: 6px 8px !important;
            }

            thead {
                display: table-header-group;
            }

            tr {
                break-inside: avoid;
            }

            .overflow-x-auto {
                overflow: visible !important;
            }

            * {
                print-color-adjust: exact !important;
                -webkit-print-color-adjust: exact !important;
            }
        }
    </style>
@endsection