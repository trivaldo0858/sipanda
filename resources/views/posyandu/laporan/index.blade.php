@extends('layouts.posyandu')

@section('title', 'Laporan Posyandu')

@section('content')
    <div class="space-y-6 pb-8">
        <section class="flex flex-col gap-5 xl:flex-row xl:items-end xl:justify-between">
            <div>
                <p class="flex items-center gap-2 text-[11px] font-extrabold uppercase tracking-[0.16em] text-[#155DFC]">
                    <i class="fa-solid fa-child-reaching" aria-hidden="true"></i>Data Anak Posyandu
                </p>
                <h1 class="mt-2 text-2xl font-extrabold tracking-tight text-[#0F172A] sm:text-3xl">Laporan Posyandu</h1>
                <p class="mt-1 max-w-2xl text-sm leading-6 text-[#64748B]">Ringkasan pemeriksaan, imunisasi, dan jadwal {{ $unitName }} untuk periode {{ $periodeAwal->format('d M Y') }}–{{ $periodeAkhir->format('d M Y') }}.</p>
            </div>
            <div class="report-actions flex flex-col gap-2 sm:flex-row sm:flex-wrap xl:justify-end">
                <a href="{{ route('posyandu.laporan.export-excel', ['tanggal_mulai' => $periodeAwal->format('Y-m-d'), 'tanggal_akhir' => $periodeAkhir->format('Y-m-d')]) }}" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-[#155DFC] px-4 py-2 text-xs font-bold text-white transition hover:bg-[#155DFC]/90 focus:outline-none focus:ring-2 focus:ring-[#155DFC] focus:ring-offset-2 sm:text-sm">
                    <i class="fa-solid fa-file-excel" aria-hidden="true"></i>Unduh Excel
                </a>
                <button type="button" onclick="window.print()" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg border border-[#E2E8F0] bg-white px-4 py-2 text-xs font-bold text-[#64748B] transition hover:bg-[#F8FAFC] focus:outline-none focus:ring-2 focus:ring-[#155DFC] focus:ring-offset-2 sm:text-sm">
                    <i class="fa-solid fa-print" aria-hidden="true"></i>Cetak Laporan
                </button>
            </div>
        </section>

        <section class="flex flex-col gap-4 rounded-xl border border-[#E2E8F0] bg-white p-4 sm:flex-row sm:items-end sm:justify-between sm:p-5" aria-label="Pilih periode laporan">
            <div>
                <h2 class="text-sm font-bold text-[#0F172A]">Periode laporan</h2>
                <p class="mt-1 text-xs text-[#64748B]">Pilih tanggal mulai dan akhir untuk menampilkan atau mencetak laporan.</p>
            </div>
            <form action="{{ route('posyandu.laporan.index') }}" method="GET" class="grid gap-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                <label for="tanggal-mulai" class="text-xs font-semibold text-[#64748B]">
                    Tanggal mulai
                    <input id="tanggal-mulai" type="date" name="tanggal_mulai" value="{{ $periodeAwal->format('Y-m-d') }}" required class="mt-1 block min-h-11 w-full rounded-lg border border-[#E2E8F0] bg-white px-3 text-sm text-[#0F172A] focus:border-[#155DFC] focus:outline-none focus:ring-2 focus:ring-[#155DFC]/20">
                </label>
                <label for="tanggal-akhir" class="text-xs font-semibold text-[#64748B]">
                    Tanggal akhir
                    <input id="tanggal-akhir" type="date" name="tanggal_akhir" value="{{ $periodeAkhir->format('Y-m-d') }}" required min="{{ $periodeAwal->format('Y-m-d') }}" class="mt-1 block min-h-11 w-full rounded-lg border border-[#E2E8F0] bg-white px-3 text-sm text-[#0F172A] focus:border-[#155DFC] focus:outline-none focus:ring-2 focus:ring-[#155DFC]/20">
                </label>
                <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-[#E2E8F0] px-4 text-sm font-semibold text-[#64748B] transition hover:bg-[#F8FAFC] focus:outline-none focus:ring-2 focus:ring-[#155DFC] focus:ring-offset-2">Tampilkan</button>
            </form>
        </section>

        @if ($errors->any())
            <div role="alert" class="rounded-lg border border-[#DC2626]/30 bg-[#FEF2F2] px-4 py-3 text-sm text-[#B91C1C]">
                @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif

        <section class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-5" aria-label="Ringkasan laporan">
            @foreach ([
                ['label' => 'Balita Terdaftar', 'value' => $ringkasan['balita_terdaftar'], 'detail' => 'Seluruh anak di unit ini'],
                ['label' => 'Pemeriksaan', 'value' => $ringkasan['pemeriksaan'], 'detail' => 'Pada periode terpilih'],
                ['label' => 'Balita Diperiksa', 'value' => $ringkasan['balita_diperiksa'], 'detail' => 'Anak unik diperiksa'],
                ['label' => 'Imunisasi', 'value' => $ringkasan['imunisasi'], 'detail' => 'Catatan pada periode ini'],
                ['label' => 'Jadwal Posyandu', 'value' => $ringkasan['jadwal'], 'detail' => 'Agenda pada periode ini'],
            ] as $stat)
                <article class="rounded-xl border border-[#E2E8F0] bg-white p-4">
                    <h2 class="text-xs font-semibold text-[#64748B]">{{ $stat['label'] }}</h2>
                    <p class="mt-2 text-2xl font-extrabold tabular-nums text-[#0F172A]">{{ number_format($stat['value']) }}</p>
                    <p class="mt-1 text-xs text-[#64748B]">{{ $stat['detail'] }}</p>
                </article>
            @endforeach
        </section>

        <section class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white" aria-labelledby="pemeriksaan-report-heading">
            <div class="border-b border-[#E2E8F0] px-4 py-4 sm:px-5">
                <h2 id="pemeriksaan-report-heading" class="font-bold text-[#0F172A]">Pemeriksaan</h2>
                <p class="mt-1 text-xs text-[#64748B]">{{ $periodeAwal->format('d M Y') }} – {{ $periodeAkhir->format('d M Y') }}</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-left text-xs">
                    <thead class="bg-[#F8FAFC] text-xs uppercase tracking-wide text-[#64748B]">
                        <tr><th scope="col" class="px-4 py-3 font-bold">Tanggal</th><th scope="col" class="px-4 py-3 font-bold">NIK Anak</th><th scope="col" class="px-4 py-3 font-bold">Nama Anak</th><th scope="col" class="px-4 py-3 font-bold">BB (kg)</th><th scope="col" class="px-4 py-3 font-bold">TB (cm)</th><th scope="col" class="px-4 py-3 font-bold">LK (cm)</th></tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        @forelse ($pemeriksaan as $item)
                            <tr><td class="whitespace-nowrap px-4 py-3">{{ $item->tgl_periksa?->format('d M Y') ?? '—' }}</td><td class="whitespace-nowrap px-4 py-3">{{ $item->nik_anak }}</td><td class="px-4 py-3 font-semibold">{{ $item->anak?->nama_anak ?? 'Data anak tidak ditemukan' }}</td><td class="whitespace-nowrap px-4 py-3">{{ $item->berat_badan !== null ? number_format($item->berat_badan, 1, ',', '.') : '—' }}</td><td class="whitespace-nowrap px-4 py-3">{{ $item->tinggi_badan !== null ? number_format($item->tinggi_badan, 1, ',', '.') : '—' }}</td><td class="whitespace-nowrap px-4 py-3">{{ $item->lingkar_kepala !== null ? number_format($item->lingkar_kepala, 1, ',', '.') : '—' }}</td></tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-8 text-center text-[#64748B]">Belum ada pemeriksaan tercatat pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white" aria-labelledby="imunisasi-report-heading">
            <div class="border-b border-[#E2E8F0] px-4 py-4 sm:px-5">
                <h2 id="imunisasi-report-heading" class="font-bold text-[#0F172A]">Imunisasi</h2>
                <p class="mt-1 text-xs text-[#64748B]">{{ $periodeAwal->format('d M Y') }} – {{ $periodeAkhir->format('d M Y') }}</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-left text-xs">
                    <thead class="bg-[#F8FAFC] text-xs uppercase tracking-wide text-[#64748B]">
                        <tr><th scope="col" class="px-4 py-3 font-bold">Tanggal Pemberian</th><th scope="col" class="px-4 py-3 font-bold">Nama Anak</th><th scope="col" class="px-4 py-3 font-bold">NIK Anak</th><th scope="col" class="px-4 py-3 font-bold">Jenis Vaksin</th><th scope="col" class="px-4 py-3 font-bold">Keterangan Dosis</th></tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        @forelse ($imunisasi as $item)
                            <tr><td class="whitespace-nowrap px-4 py-3">{{ $item->tgl_pemberian?->format('d M Y') ?? '—' }}</td><td class="px-4 py-3 font-semibold">{{ $item->anak?->nama_anak ?? 'Data anak tidak ditemukan' }}</td><td class="whitespace-nowrap px-4 py-3">{{ $item->nik_anak }}</td><td class="px-4 py-3">{{ $item->jenisVaksin?->nama_vaksin ?? '—' }}</td><td class="px-4 py-3">{{ $item->urutan_dosis !== null ? 'Dosis ke-'.$item->urutan_dosis : '—' }}</td></tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-8 text-center text-[#64748B]">Belum ada imunisasi tercatat pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white" aria-labelledby="jadwal-report-heading">
            <div class="border-b border-[#E2E8F0] px-4 py-4 sm:px-5">
                <h2 id="jadwal-report-heading" class="font-bold text-[#0F172A]">Jadwal Posyandu</h2>
                <p class="mt-1 text-xs text-[#64748B]">{{ $periodeAwal->format('d M Y') }} – {{ $periodeAkhir->format('d M Y') }}</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[560px] text-left text-xs">
                    <thead class="bg-[#F8FAFC] text-xs uppercase tracking-wide text-[#64748B]">
                        <tr><th scope="col" class="px-4 py-3 font-bold">Tanggal</th><th scope="col" class="px-4 py-3 font-bold">Agenda</th><th scope="col" class="px-4 py-3 font-bold">Lokasi</th></tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        @forelse ($jadwal as $item)
                            <tr><td class="whitespace-nowrap px-4 py-3">{{ $item->tgl_kegiatan?->format('d M Y') ?? '—' }}</td><td class="px-4 py-3">{{ $item->agenda ?: 'Agenda belum dicatat' }}</td><td class="px-4 py-3">{{ $item->lokasi }}</td></tr>
                        @empty
                            <tr><td colspan="3" class="px-4 py-8 text-center text-[#64748B]">Belum ada jadwal tercatat pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <style>
        @page {
            margin: 16mm;
        }

        @media print {
            aside,
            .report-actions,
            [aria-label="Pilih periode laporan"] {
                display: none !important;
            }

            body {
                background: #fff !important;
            }

            #appShell {
                display: block !important;
                min-height: 0 !important;
                padding: 0 !important;
            }

            body main {
                width: 100% !important;
                min-height: 0 !important;
                padding: 0 !important;
                overflow: visible !important;
                border: 0 !important;
                border-radius: 0 !important;
                box-shadow: none !important;
            }

            article,
            tr {
                break-inside: avoid;
            }

            thead {
                display: table-header-group;
            }

            article,
            thead {
                print-color-adjust: exact;
            }
        }
    </style>
@endsection
