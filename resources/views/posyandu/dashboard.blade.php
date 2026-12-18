@extends('layouts.posyandu')

@section('title', 'Dashboard Posyandu')

@section('content')
    <div class="space-y-6 pb-8">

        {{-- Header --}}
        <section class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>

                <h1 class="mt-2 text-2xl font-extrabold tracking-tight text-[#0F172A] sm:text-3xl">
                    Dashboard Posyandu
                </h1>

                <p class="mt-1 text-sm text-[#64748B]">
                    Pantau perkembangan data anak dan kegiatan Posyandu.
                </p>
            </div>

            <div class="flex items-center gap-3 rounded-xl border border-[#E2E8F0] bg-white px-4 py-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#EBF3FF] text-[#155DFC]">
                    <i class="fa-regular fa-calendar-days"></i>
                </span>
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-[#94A3B8]">
                        Hari ini
                    </p>
                    <p class="text-sm font-bold text-[#0F172A]">
                        {{ now()->locale('id')->translatedFormat('d F Y') }}
                    </p>
                </div>
            </div>
        </section>

        {{-- Statistik --}}
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">

            @php
                $cards = [
                    [
                        'label' => 'Seluruh Anak',
                        'value' => $statistik['total'],
                        'icon' => 'fa-children',
                        'color' => 'bg-[#EBF3FF] text-[#155DFC]',
                        'note' => 'Terdaftar di Posyandu',
                    ],
                    [
                        'label' => 'Anak Laki-laki',
                        'value' => $statistik['laki_laki'],
                        'icon' => 'fa-child',
                        'color' => 'bg-[#EFF6FF] text-[#2563EB]',
                        'note' => 'Anak terdaftar',
                    ],
                    [
                        'label' => 'Anak Perempuan',
                        'value' => $statistik['perempuan'],
                        'icon' => 'fa-child-dress',
                        'color' => 'bg-[#F5F3FF] text-[#7C3AED]',
                        'note' => 'Anak terdaftar',
                    ],
                    [
                        'label' => 'Sudah Diperiksa',
                        'value' => $statistik['sudah_diperiksa'],
                        'icon' => 'fa-clipboard-check',
                        'color' => 'bg-[#ECFDF5] text-[#059669]',
                        'note' => 'Bulan ini',
                    ],
                    [
                        'label' => 'Belum Diperiksa',
                        'value' => $statistik['belum_diperiksa'],
                        'icon' => 'fa-clock',
                        'color' => 'bg-[#FFF7ED] text-[#EA580C]',
                        'note' => 'Bulan ini',
                    ],
                ];
            @endphp

            @foreach ($cards as $card)
                <article
                    class="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-sm font-semibold text-[#64748B]">
                            {{ $card['label'] }}
                        </p>

                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $card['color'] }}">
                            <i class="fa-solid {{ $card['icon'] }}"></i>
                        </span>
                    </div>

                    <p class="mt-4 text-3xl font-extrabold tabular-nums text-[#0F172A]">
                        {{ number_format($card['value']) }}
                    </p>

                    <p class="mt-1 text-xs text-[#94A3B8]">
                        {{ $card['note'] }}
                    </p>
                </article>
            @endforeach

        </section>

        {{-- Cakupan pemeriksaan --}}
        <section class="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm sm:p-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#EBF3FF] text-[#155DFC]">
                            <i class="fa-solid fa-chart-pie"></i>
                        </span>
                        <h2 class="font-bold text-[#0F172A]">
                            Cakupan Pemeriksaan Bulan Ini
                        </h2>
                    </div>

                    <p class="mt-2 text-sm text-[#64748B]">
                        Persentase anak yang sudah memiliki catatan pemeriksaan bulan berjalan.
                    </p>
                </div>

                <div class="sm:text-right">
                    <p class="text-3xl font-extrabold tabular-nums text-[#155DFC]">
                        {{ $statistik['cakupan'] }}%
                    </p>
                    <p class="text-xs text-[#64748B]">
                        {{ number_format($statistik['sudah_diperiksa']) }}
                        dari
                        {{ number_format($statistik['total']) }} anak
                    </p>
                </div>
            </div>

            <div class="mt-5 h-3 overflow-hidden rounded-full bg-[#F1F5F9]">
                <div class="h-full rounded-full bg-[#155DFC] transition-all duration-500"
                    style="width: {{ $statistik['cakupan'] }}%">
                </div>
            </div>

            <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-xs">
                <span class="font-medium text-[#059669]">
                    <i class="fa-solid fa-circle-check mr-1"></i>
                    {{ number_format($statistik['sudah_diperiksa']) }} sudah diperiksa
                </span>

                <span class="font-medium text-[#EA580C]">
                    <i class="fa-solid fa-clock mr-1"></i>
                    {{ number_format($statistik['belum_diperiksa']) }} belum diperiksa
                </span>
            </div>
        </section>

        {{-- Grafik dan jadwal --}}
        <div class="grid grid-cols-1 gap-5 xl:grid-cols-3">

            {{-- Grafik pemeriksaan --}}
            <section class="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm xl:col-span-2 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="font-bold text-[#0F172A]">
                            Statistik Pemeriksaan
                        </h2>
                        <p class="mt-1 text-xs text-[#64748B]">
                            Jumlah anak unik yang diperiksa selama enam bulan terakhir.
                        </p>
                    </div>

                    <span class="rounded-lg bg-[#EBF3FF] px-3 py-2 text-xs font-bold text-[#155DFC]">
                        6 Bulan Terakhir
                    </span>
                </div>

                <div class="mt-6 flex h-48 items-end justify-around gap-3 border-b border-[#E2E8F0] px-1">
                    @foreach ($bulanGrafik as $bulan)
                        @php
                            $tinggi = $bulan['total'] > 0
                                ? max(8, ($bulan['total'] / $nilaiGrafikMaksimum) * 100)
                                : 0;
                        @endphp

                        <div class="flex h-full min-w-0 flex-1 flex-col items-center justify-end gap-2">
                            <span class="text-xs font-bold tabular-nums text-[#475569]">
                                {{ number_format($bulan['total']) }}
                            </span>

                            <div class="w-full max-w-12 rounded-t-lg bg-[#155DFC] transition-all hover:bg-[#0A63D8]"
                                style="height: {{ $tinggi }}%" title="{{ $bulan['bulan'] }}: {{ $bulan['total'] }} anak">
                            </div>

                            <span class="mb-2 text-[11px] font-semibold text-[#64748B]">
                                {{ $bulan['label'] }}
                            </span>
                        </div>
                    @endforeach
                </div>

                <p class="mt-4 text-xs text-[#94A3B8]">
                    Data dihitung berdasarkan NIK anak yang memiliki pemeriksaan pada setiap bulan.
                </p>
            </section>

            {{-- Jadwal mendatang --}}
            <section class="overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white shadow-sm">
                <div class="border-b border-[#E2E8F0] px-5 py-5">
                    <div class="flex items-center gap-2">
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#EBF3FF] text-[#155DFC]">
                            <i class="fa-regular fa-calendar-check"></i>
                        </span>
                        <h2 class="font-bold text-[#0F172A]">
                            Jadwal Mendatang
                        </h2>
                    </div>
                    <p class="mt-2 text-xs text-[#64748B]">
                        Kegiatan Posyandu berikutnya.
                    </p>
                </div>

                @forelse ($jadwalMendatang as $jadwal)
                    <div class="flex gap-3 border-b border-[#F1F5F9] px-5 py-4 last:border-0">
                        <div
                            class="flex h-12 w-12 shrink-0 flex-col items-center justify-center rounded-xl bg-[#EBF3FF] text-[#155DFC]">
                            <span class="text-[10px] font-bold uppercase">
                                {{ $jadwal->tgl_kegiatan->locale('id')->translatedFormat('M') }}
                            </span>
                            <span class="text-lg font-extrabold leading-tight">
                                {{ $jadwal->tgl_kegiatan->day }}
                            </span>
                        </div>

                        <div class="min-w-0">
                            <p class="truncate text-sm font-bold text-[#0F172A]">
                                {{ $jadwal->agenda ?: 'Kegiatan Posyandu' }}
                            </p>

                            <p class="mt-1 truncate text-xs text-[#64748B]">
                                <i class="fa-solid fa-location-dot mr-1"></i>
                                {{ $jadwal->lokasi ?: 'Lokasi belum ditentukan' }}
                            </p>

                            @if ($jadwal->waktu)
                                <p class="mt-1 text-xs text-[#64748B]">
                                    <i class="fa-regular fa-clock mr-1"></i>
                                    {{ $jadwal->waktu }}
                                </p>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="px-5 py-10 text-center">
                        <i class="fa-regular fa-calendar-xmark text-2xl text-[#CBD5E1]"></i>
                        <p class="mt-3 text-sm font-semibold text-[#475569]">
                            Belum ada jadwal mendatang
                        </p>
                        <p class="mt-1 text-xs text-[#94A3B8]">
                            Jadwal kegiatan akan ditampilkan di sini.
                        </p>
                    </div>
                @endforelse

                <div class="border-t border-[#E2E8F0] px-5 py-3">
                    <a href="{{ route('posyandu.jadwal.index') }}" class="text-xs font-bold text-[#155DFC] hover:underline">
                        Kelola jadwal
                        <i class="fa-solid fa-arrow-right ml-1"></i>
                    </a>
                </div>
            </section>
        </div>

        {{-- Tindak lanjut dan pemeriksaan terbaru --}}
        <div class="grid grid-cols-1 gap-5 xl:grid-cols-2">

            {{-- Anak belum diperiksa --}}
            <section class="overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white shadow-sm">
                <div class="flex items-center justify-between gap-3 border-b border-[#E2E8F0] px-5 py-4">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#FFF7ED] text-[#EA580C]">
                                <i class="fa-solid fa-bell"></i>
                            </span>
                            <h2 class="font-bold text-[#0F172A]">
                                Tindak Lanjut Pemeriksaan
                            </h2>
                        </div>
                        <p class="mt-2 text-xs text-[#64748B]">
                            Anak yang belum diperiksa bulan ini.
                        </p>
                    </div>

                    <a href="{{ route('posyandu.anak.index') }}"
                        class="shrink-0 text-xs font-bold text-[#155DFC] hover:underline">
                        Lihat semua
                    </a>
                </div>

                @forelse ($anakBelumDiperiksa as $anak)
                    <div class="flex items-center justify-between gap-3 border-b border-[#F1F5F9] px-5 py-3 last:border-0">
                        <div class="flex min-w-0 items-center gap-3">
                            <span
                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#F1F5F9] text-sm font-bold text-[#64748B]">
                                {{ strtoupper(substr($anak->nama_anak, 0, 1)) }}
                            </span>

                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold text-[#0F172A]">
                                    {{ $anak->nama_anak }}
                                </p>
                                <p class="truncate text-xs text-[#94A3B8]">
                                    {{ $anak->nik_anak }}
                                </p>
                            </div>
                        </div>

                        <a href="{{ route('posyandu.anak.show', $anak->nik_anak) }}"
                            class="shrink-0 rounded-lg border border-[#E2E8F0] px-3 py-2 text-xs font-semibold text-[#475569] transition hover:border-[#155DFC] hover:bg-[#EBF3FF] hover:text-[#155DFC]">
                            Detail
                        </a>
                    </div>
                @empty
                    <div class="px-5 py-10 text-center">
                        <span
                            class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-[#ECFDF5] text-[#059669]">
                            <i class="fa-solid fa-check"></i>
                        </span>
                        <p class="mt-3 text-sm font-bold text-[#0F172A]">
                            Semua anak sudah diperiksa
                        </p>
                        <p class="mt-1 text-xs text-[#64748B]">
                            Tidak ada anak yang menunggu pemeriksaan bulan ini.
                        </p>
                    </div>
                @endforelse

                @if ($statistik['belum_diperiksa'] > $anakBelumDiperiksa->count())
                    <div class="border-t border-[#E2E8F0] px-5 py-3">
                        <p class="text-xs text-[#64748B]">
                            Menampilkan {{ $anakBelumDiperiksa->count() }}
                            dari {{ number_format($statistik['belum_diperiksa']) }} anak.
                        </p>
                    </div>
                @endif
            </section>

            {{-- Pemeriksaan terbaru --}}
            <section class="overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white shadow-sm">
                <div class="flex items-center justify-between gap-3 border-b border-[#E2E8F0] px-5 py-4">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#ECFDF5] text-[#059669]">
                                <i class="fa-solid fa-clipboard-list"></i>
                            </span>
                            <h2 class="font-bold text-[#0F172A]">
                                Pemeriksaan Terbaru
                            </h2>
                        </div>
                        <p class="mt-2 text-xs text-[#64748B]">
                            Catatan pemeriksaan yang terakhir disimpan.
                        </p>
                    </div>

                    <a href="{{ route('posyandu.pemeriksaan.index') }}"
                        class="shrink-0 text-xs font-bold text-[#155DFC] hover:underline">
                        Input data
                    </a>
                </div>

                @forelse ($pemeriksaanTerbaru as $pemeriksaan)
                    <div class="flex items-center justify-between gap-3 border-b border-[#F1F5F9] px-5 py-3 last:border-0">
                        <div class="flex min-w-0 items-center gap-3">
                            <span
                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#EBF3FF] text-[#155DFC]">
                                <i class="fa-solid fa-child"></i>
                            </span>

                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold text-[#0F172A]">
                                    {{ $pemeriksaan->anak?->nama_anak ?? 'Data anak tidak ditemukan' }}
                                </p>

                                <p class="mt-1 text-xs text-[#64748B]">
                                    {{ $pemeriksaan->tgl_periksa->locale('id')->translatedFormat('d M Y') }}
                                    <span class="mx-1">•</span>
                                    BB {{ $pemeriksaan->berat_badan ?? '-' }} kg
                                    <span class="mx-1">•</span>
                                    TB {{ $pemeriksaan->tinggi_badan ?? '-' }} cm
                                </p>
                            </div>
                        </div>

                        @if ($pemeriksaan->anak)
                            <a href="{{ route('posyandu.anak.show', $pemeriksaan->nik_anak) }}"
                                class="shrink-0 text-xs font-semibold text-[#155DFC] hover:underline">
                                Detail
                            </a>
                        @endif
                    </div>
                @empty
                    <div class="px-5 py-10 text-center">
                        <i class="fa-regular fa-clipboard text-2xl text-[#CBD5E1]"></i>
                        <p class="mt-3 text-sm font-semibold text-[#475569]">
                            Belum ada riwayat pemeriksaan
                        </p>
                        <p class="mt-1 text-xs text-[#94A3B8]">
                            Pemeriksaan yang disimpan akan muncul di sini.
                        </p>
                    </div>
                @endforelse
            </section>
        </div>

    </div>
@endsection