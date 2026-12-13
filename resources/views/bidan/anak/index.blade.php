
@extends('layouts.bidan')

@section('content')
    <div class="space-y-6">

        {{-- Header halaman --}}
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Data Anak</h1>
            <p class="text-sm text-gray-500 mt-1">
                Daftar anak dari seluruh Posyandu tempat Anda bertugas.
            </p>
        </div>

        {{-- Pencarian dan Filter --}}
        <div class="bg-white rounded-2xl border border-gray-200 p-5">
            <form action="{{ route('bidan.anak.index') }}" method="GET"
                class="flex flex-col sm:flex-row gap-3">

                {{-- Pencarian nama atau NIK --}}
                <div class="flex-1">
                    <input
                        type="text"
                        name="q"
                        value="{{ request('q') }}"
                        placeholder="Cari nama atau NIK anak..."
                        class="w-full rounded-xl border border-gray-300 px-4 py-3 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none">
                </div>

                {{-- Filter Posyandu --}}
                <div class="flex-1">
                    <select
                        name="id_posyandu"
                        class="w-full rounded-xl border border-gray-300 px-4 py-3 text-sm text-gray-600 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none">

                        <option value="">Semua Posyandu</option>

                        @foreach($posyandu as $itemPosyandu)
                            <option
                                value="{{ $itemPosyandu->id_posyandu }}"
                                {{ request('id_posyandu') == $itemPosyandu->id_posyandu ? 'selected' : '' }}>
                                {{ $itemPosyandu->nama_posyandu }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Tombol --}}
                <div class="flex gap-2">
                    <button type="submit"
                        class="px-5 py-3 rounded-xl bg-blue-600 text-white text-sm font-semibold hover:bg-blue-700">
                        Cari
                    </button>

                    @if(request()->filled('q') || request()->filled('id_posyandu'))
                        <a href="{{ route('bidan.anak.index') }}"
                            class="px-5 py-3 rounded-xl border border-gray-300 text-gray-600 text-sm font-semibold hover:bg-gray-50">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- Tabel Data Anak --}}
        <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden">

            <div class="p-5 border-b border-gray-200">
                <h2 class="font-semibold text-gray-800">Daftar Anak</h2>
                <p class="text-sm text-gray-500 mt-1">
                    Informasi anak dari seluruh Posyandu binaan.
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-gray-50 text-gray-600">
                        <tr>
                            <th class="px-5 py-4 font-semibold">No.</th>
                            <th class="px-5 py-4 font-semibold">Nama Anak</th>
                            <th class="px-5 py-4 font-semibold">Umur</th>
                            <th class="px-5 py-4 font-semibold">Jenis Kelamin</th>
                            <th class="px-5 py-4 font-semibold">Posyandu</th>
                            <th class="px-5 py-4 font-semibold text-center">Aksi</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100">
                        @forelse($anak as $index => $item)
                            <tr class="hover:bg-gray-50">
                                <td class="px-5 py-4 text-gray-500">
                                    {{ $anak->firstItem() + $index }}
                                </td>

                                <td class="px-5 py-4 font-semibold text-gray-800 whitespace-nowrap">
                                    {{ $item->nama_anak }}
                                </td>

                                <td class="px-5 py-4 text-gray-600 whitespace-nowrap">
                                    {{ $item->umur_format }}
                                </td>

                                <td class="px-5 py-4 text-gray-600 whitespace-nowrap">
                                    {{ $item->jenis_kelamin_label }}
                                </td>

                                <td class="px-5 py-4 text-gray-600 whitespace-nowrap">
                                    {{ $item->posyandu?->nama_posyandu ?? '-' }}
                                </td>

                                <td class="px-5 py-4 text-center">
                                    <a href="{{ route('bidan.anak.show', $item->nik_anak) }}"
                                        class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-blue-50 text-blue-600 text-xs font-semibold hover:bg-blue-100 transition-colors">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M2.458 12C3.732 7.943 7.523 5 12 5s8.268 2.943 9.542 7c-1.274 4.057-5.065 7-9.542 7s-8.268-2.943-9.542-7z" />
                                        </svg>
                                        Lihat Detail
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10 text-center">
                                    <p class="font-medium text-gray-600">
                                        Data anak tidak ditemukan
                                    </p>

                                    <p class="text-xs text-gray-400 mt-1">
                                        @if(request()->filled('q') || request()->filled('id_posyandu'))
                                            Coba ubah kata kunci atau filter Posyandu.
                                        @else
                                            Belum ada anak yang terdaftar di seluruh Posyandu tempat bertugas.
                                        @endif
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            @if($anak->hasPages())
                <div class="px-5 py-4 border-t border-gray-200">
                    {{ $anak->links() }}
                </div>
            @endif

        </div>
    </div>
@endsection
