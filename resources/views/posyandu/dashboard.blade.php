@extends('layouts.posyandu')

@section('title', 'Dashboard Posyandu')

@section('content')
    <div class="space-y-6 pb-8">
        <section class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-[#155DFC]">Ringkasan Posyandu</p>
                <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-[#0F172A] sm:text-3xl">Dashboard</h1>
                <p class="mt-1 text-sm text-[#64748B]">Pantau data anak dan tindak lanjut pemeriksaan di unit Anda.</p>
            </div>
            <a href="{{ route('posyandu.anak.index') }}" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-[#155DFC] px-4 py-2 text-sm font-bold text-white transition hover:bg-[#155DFC]/90 focus:outline-none focus:ring-2 focus:ring-[#155DFC] focus:ring-offset-2">
                <i class="fa-solid fa-children" aria-hidden="true"></i>Kelola Data Anak
            </a>
        </section>

        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan anak terdaftar">
            @foreach ([
                ['label' => 'Seluruh Anak', 'value' => $statistik['total'], 'icon' => 'fa-children', 'note' => 'Terdaftar di Posyandu'],
                ['label' => 'Anak Laki-laki', 'value' => $statistik['laki_laki'], 'icon' => 'fa-child', 'note' => 'Data anak terdaftar'],
                ['label' => 'Anak Perempuan', 'value' => $statistik['perempuan'], 'icon' => 'fa-child-dress', 'note' => 'Data anak terdaftar'],
                ['label' => 'Belum Diperiksa', 'value' => $statistik['belum_diperiksa'], 'icon' => 'fa-calendar-check', 'note' => 'Belum ada pemeriksaan bulan ini'],
            ] as $stat)
                <article class="rounded-xl border border-[#E2E8F0] bg-white p-5">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-sm font-semibold text-[#64748B]">{{ $stat['label'] }}</h2>
                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#F8FAFC] text-[#155DFC]">
                            <i class="fa-solid {{ $stat['icon'] }}" aria-hidden="true"></i>
                        </span>
                    </div>
                    <p class="mt-4 text-3xl font-extrabold tabular-nums text-[#0F172A]">{{ number_format($stat['value']) }}</p>
                    <p class="mt-1 text-xs text-[#64748B]">{{ $stat['note'] }}</p>
                </article>
            @endforeach
        </section>

        <div class="grid items-start gap-5 xl:grid-cols-2">
            <section class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white" aria-labelledby="follow-up-heading">
                <div class="flex items-center justify-between gap-3 border-b border-[#E2E8F0] px-5 py-4">
                    <div>
                        <h2 id="follow-up-heading" class="font-bold text-[#0F172A]">Tindak Lanjut Pemeriksaan</h2>
                        <p class="mt-1 text-xs text-[#64748B]">Anak yang belum memiliki catatan pemeriksaan bulan ini.</p>
                    </div>
                    <a href="{{ route('posyandu.anak.index') }}" class="shrink-0 text-xs font-bold text-[#155DFC] hover:underline">Lihat daftar</a>
                </div>
                @if ($anakBelumDiperiksa->isNotEmpty())
                    <ul class="divide-y divide-[#E2E8F0]">
                        @foreach ($anakBelumDiperiksa as $anak)
                            <li class="flex items-center justify-between gap-4 px-5 py-3">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-[#0F172A]">{{ $anak->nama_anak }}</p>
                                    <p class="mt-0.5 text-xs text-[#64748B]">{{ $anak->nik_anak }}</p>
                                </div>
                                <a href="{{ route('posyandu.anak.show', $anak->nik_anak) }}" class="inline-flex min-h-9 shrink-0 items-center rounded-lg border border-[#E2E8F0] px-3 text-xs font-semibold text-[#64748B] hover:bg-[#F8FAFC]">Lihat detail</a>
                            </li>
                        @endforeach
                    </ul>
                    @if ($statistik['belum_diperiksa'] > $anakBelumDiperiksa->count())
                        <p class="border-t border-[#E2E8F0] px-5 py-3 text-xs text-[#64748B]">Menampilkan 5 dari {{ number_format($statistik['belum_diperiksa']) }} anak.</p>
                    @endif
                @else
                    <div class="px-5 py-10 text-center">
                        <p class="text-sm font-semibold text-[#0F172A]">Pemeriksaan bulan ini sudah tercatat</p>
                        <p class="mt-1 text-xs text-[#64748B]">Tidak ada anak yang menunggu pemeriksaan berdasarkan catatan bulan ini.</p>
                    </div>
                @endif
            </section>

            <section class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white" aria-labelledby="upcoming-schedule-heading">
                <div class="border-b border-[#E2E8F0] px-5 py-4">
                    <h2 id="upcoming-schedule-heading" class="font-bold text-[#0F172A]">Jadwal Mendatang</h2>
                    <p class="mt-1 text-xs text-[#64748B]">Kegiatan Posyandu berikutnya.</p>
                </div>
                @if ($jadwalMendatang->isNotEmpty())
                    <ul class="divide-y divide-[#E2E8F0]">
                        @foreach ($jadwalMendatang as $jadwal)
                            <li class="flex items-center gap-3 px-5 py-3">
                                <span class="flex h-11 w-11 shrink-0 flex-col items-center justify-center rounded-lg bg-[#F8FAFC] text-[#155DFC]">
                                    <span class="text-[10px] font-bold uppercase">{{ $jadwal->tgl_kegiatan->locale('id')->translatedFormat('M') }}</span>
                                    <span class="text-sm font-extrabold">{{ $jadwal->tgl_kegiatan->day }}</span>
                                </span>
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-[#0F172A]">{{ $jadwal->agenda ?: 'Penimbangan' }}</p>
                                    <p class="mt-0.5 truncate text-xs text-[#64748B]">{{ $jadwal->lokasi }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <div class="px-5 py-10 text-center">
                        <p class="text-sm font-semibold text-[#0F172A]">Belum ada jadwal mendatang</p>
                        <p class="mt-1 text-xs text-[#64748B]">Jadwal yang ditambahkan akan ditampilkan di sini.</p>
                    </div>
                @endif
            </section>
        </div>
    </div>
@endsection
