@extends('layouts.superadmin')

@section('title', 'Jadwal Pelayanan Bidan')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-800">Jadwal Pelayanan Bidan</h1>
                <p class="mt-1 text-sm text-slate-500">Kelola jadwal pelayanan rutin mingguan Bidan pendamping untuk Live
                    Chat.</p>
            </div>
        </div>

        @if(session('success'))
            <div class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
                {{ session('success') }}</div>
        @endif

        <div class="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-5 py-3 font-semibold">Bidan</th>
                            <th class="px-5 py-3 font-semibold">Posyandu</th>
                            <th class="px-5 py-3 font-semibold">Jadwal Pelayanan</th>
                            <th class="px-5 py-3 font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @php $hariMap = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu']; @endphp
                        @forelse($bidan as $b)
                            @php $rows = ($jadwal[$b->nip] ?? collect())->sortBy('hari'); @endphp
                            <tr class="align-top hover:bg-slate-50/60">
                                @php
                                    $namaBidan = $b->nama_bidan ?? '';
                                    if (str_contains($namaBidan, ',')) {
                                        $parts = explode(',', $namaBidan, 2);
                                        $namaBagian = ucwords(strtolower(trim($parts[0])));
                                        $gelarBagian = trim($parts[1]);
                                        $namaTampilan = "{$namaBagian}, {$gelarBagian}";
                                    } else {
                                        $namaTampilan = ucwords(strtolower($namaBidan));
                                    }
                                @endphp>
                                <td class="px-5 py-4 font-medium text-slate-800">{{ $namaTampilan ?: '-' }}</td>
                                <td class="px-5 py-4 text-slate-600">
                                    @forelse($b->posyandu as $posyandu)
                                        <div class="mb-1">
                                            {{ $posyandu->nama_posyandu }}
                                        </div>
                                    @empty
                                        <span class="text-slate-400">Belum ditentukan</span>
                                    @endforelse
                                </td>
        
                                <td class="px-5 py-4 text-slate-600">
                                    @if($rows->count())
                                        <ul class="space-y-1">
                                            @foreach($rows as $r)
                                                <li>{{ $hariMap[$r->hari] ?? $r->hari }},
                                                    {{ substr($r->jam_mulai, 0, 5) }}–{{ substr($r->jam_selesai, 0, 5) }} WIB</li>
                                            @endforeach
                                        </ul>
                                    @else
                                        <span class="text-amber-700">Belum diatur</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <a href="{{ route('superadmin.jadwal-pelayanan.edit', $b->nip) }}"
                                        class="inline-flex rounded-xl bg-[#155DFC] px-3 py-2 text-xs font-semibold text-white hover:bg-blue-700">Ubah
                                        Jadwal</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-10 text-center text-sm text-slate-500">Belum ada data Bidan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection