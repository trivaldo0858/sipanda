@extends('layouts.posyandu')

@section('title', 'Detail Data Anak')

@section('content')
    <div class="space-y-6 pb-8">
        @if (session('success'))
            <div role="status"
                class="rounded-lg border border-[#16A34A]/30 bg-[#16A34A]/5 px-4 py-3 text-sm font-medium text-[#166534]">
                {{ session('success') }}
            </div>
        @endif

        <section class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <a href="{{ route('posyandu.anak.index') }}"
                    class="text-sm font-semibold text-[#155DFC] hover:underline">&larr; Kembali ke daftar anak</a>
                <p class="mt-4 text-xs font-bold uppercase tracking-wider text-[#155DFC]">Detail Anak</p>
                <h1 class="mt-1 text-2xl font-extrabold text-[#0F172A]">{{ $anak->nama_anak }}</h1>
                <p class="mt-1 text-sm text-[#64748B]">NIK {{ $anak->nik_anak }}</p>
            </div>
            <a href="{{ route('posyandu.anak.edit', $anak->nik_anak) }}"
                class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg border border-[#E2E8F0] px-4 text-sm font-semibold text-[#475569] hover:bg-[#F8FAFC]">
                <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>Edit Data
            </a>
        </section>

        <section class="rounded-xl border border-[#E2E8F0] bg-white p-5 sm:p-6" aria-labelledby="identity-heading">
            <h2 id="identity-heading" class="font-bold text-[#0F172A]">Informasi Anak dan Orang Tua</h2>
            <dl class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <dt class="text-xs font-semibold text-[#64748B]">Tanggal lahir</dt>
                    <dd class="mt-1 text-sm font-medium text-[#0F172A]">{{ $anak->tgl_lahir->format('d M Y') }} <span
                            class="font-normal text-[#64748B]">({{ $anak->umur_format }})</span></dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold text-[#64748B]">Jenis kelamin</dt>
                    <dd class="mt-1 text-sm font-medium text-[#0F172A]">{{ $anak->jenis_kelamin_label }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold text-[#64748B]">Posyandu</dt>
                    <dd class="mt-1 text-sm font-medium text-[#0F172A]">{{ $anak->posyandu?->nama_posyandu ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold text-[#64748B]">Nama ibu</dt>
                    <dd class="mt-1 text-sm font-medium text-[#0F172A]">
                        {{ $anak->nama_ibu ?: 'Belum tersedia' }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold text-[#64748B]">Nama ayah</dt>
                    <dd class="mt-1 text-sm font-medium text-[#0F172A]">
                        {{ $anak->nama_ayah ?: 'Belum tersedia' }}
                    </dd>
                </div>
                <div class="sm:col-span-2 lg:col-span-3">
                    <dt class="text-xs font-semibold text-[#64748B]">Alamat Anak</dt>
                    <dd class="mt-1 text-sm font-medium text-[#0F172A]">
                        {{ $anak->alamat ?: 'Belum tersedia' }}
                    </dd>
                </div>
            </dl>
        </section>

        <section class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white"
            aria-labelledby="examination-history-heading">
            <div class="border-b border-[#E2E8F0] px-5 py-4">
                <h2 id="examination-history-heading" class="font-bold text-[#0F172A]">Riwayat Pemeriksaan</h2>
                <p class="mt-1 text-xs text-[#64748B]">Catatan pengukuran yang tersimpan untuk anak ini.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-left text-sm">
                    <thead class="bg-[#F8FAFC] text-xs font-bold uppercase tracking-wide text-[#64748B]">
                        <tr>
                            <th class="px-5 py-3">Tanggal</th>
                            <th class="px-5 py-3">Berat (kg)</th>
                            <th class="px-5 py-3">Tinggi (cm)</th>
                            <th class="px-5 py-3">Lingkar kepala (cm)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        @forelse ($riwayatPemeriksaan as $pemeriksaan)
                            <tr>
                                <td class="px-5 py-3">{{ $pemeriksaan->tgl_periksa?->format('d M Y') ?? '—' }}</td>
                                <td class="px-5 py-3">
                                    {{ $pemeriksaan->berat_badan !== null ? number_format($pemeriksaan->berat_badan, 1, ',', '.') : '—' }}
                                </td>
                                <td class="px-5 py-3">
                                    {{ $pemeriksaan->tinggi_badan !== null ? number_format($pemeriksaan->tinggi_badan, 1, ',', '.') : '—' }}
                                </td>
                                <td class="px-5 py-3">
                                    {{ $pemeriksaan->lingkar_kepala !== null ? number_format($pemeriksaan->lingkar_kepala, 1, ',', '.') : '—' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-8 text-center text-sm text-[#64748B]">
                                    Belum ada riwayat pemeriksaan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($riwayatPemeriksaan->hasPages())
                <div class="border-t border-[#E2E8F0] px-5 py-4">{{ $riwayatPemeriksaan->links() }}</div>
            @endif
        </section>

        <section class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white"
            aria-labelledby="immunization-history-heading">
            <div class="border-b border-[#E2E8F0] px-5 py-4">
                <h2 id="immunization-history-heading" class="font-bold text-[#0F172A]">Riwayat Imunisasi</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[520px] text-left text-sm">
                    <thead class="bg-[#F8FAFC] text-xs font-bold uppercase tracking-wide text-[#64748B]">
                        <tr>
                            <th class="px-5 py-3">Tanggal</th>
                            <th class="px-5 py-3">Vaksin</th>
                            <th class="px-5 py-3">Dosis</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        @forelse ($riwayatImunisasi as $imunisasi)
                            <tr>
                                <td class="px-5 py-3">{{ $imunisasi->tgl_pemberian?->format('d M Y') ?? '—' }}</td>
                                <td class="px-5 py-3">{{ $imunisasi->jenisVaksin?->nama_vaksin ?? '—' }}</td>
                                <td class="px-5 py-3">{{ $imunisasi->urutan_dosis ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-5 py-8 text-center text-sm text-[#64748B]">
                                    Belum ada riwayat imunisasi.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection