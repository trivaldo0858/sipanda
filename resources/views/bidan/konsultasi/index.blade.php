@extends('layouts.bidan')

@section('title', 'Konsultasi Live Chat')

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-xl font-bold text-slate-800">Konsultasi Live Chat</h1>
        <p class="mt-1 text-sm text-slate-500">Kelola pengajuan konsultasi dari orang tua pada Posyandu Anda.</p>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>
    @endif

    @if($aktif)
        <div class="rounded-2xl border border-blue-200 bg-blue-50 p-5">
            <p class="text-xs font-bold uppercase tracking-wide text-blue-700">Konsultasi Sedang Dilayani</p>
            <h2 class="mt-1 text-lg font-bold text-slate-800">{{ $aktif->anak->nama_anak ?? '-' }}</h2>
            <p class="mt-1 text-sm text-slate-600">Diminta: {{ optional($aktif->diminta_at)->format('d/m/Y H:i') }} WIB</p>
            <a href="{{ route('bidan.konsultasi.show', $aktif->id) }}" class="mt-4 inline-flex items-center rounded-xl bg-[#155DFC] px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Buka Konsultasi</a>
        </div>
    @endif

    <div class="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="font-bold text-slate-800">Menunggu Diterima</h2>
            <p class="mt-1 text-xs text-slate-500">Pengajuan akan dibatalkan otomatis jika tidak diterima dalam 15 menit.</p>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse($menunggu as $item)
                <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                    <div>
                        <p class="font-semibold text-slate-800">{{ $item->anak->nama_anak ?? '-' }}</p>
                        <p class="text-xs text-slate-500">Diminta: {{ optional($item->diminta_at)->format('d/m/Y H:i') }} WIB</p>
                    </div>
                    <form method="POST" action="{{ route('bidan.konsultasi.accept', $item->id) }}">
                        @csrf
                        <button type="submit" class="rounded-xl bg-[#155DFC] px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Terima Konsultasi</button>
                    </form>
                </div>
            @empty
                <div class="px-5 py-10 text-center text-sm text-slate-500">Tidak ada pengajuan konsultasi yang menunggu.</div>
            @endforelse
        </div>
    </div>

    <p class="text-xs text-slate-500">Catatan: Anda hanya dapat mengakses konsultasi yang sedang ditangani. Konsultasi yang telah selesai tidak dapat dibuka kembali.</p>
</div>
@endsection
