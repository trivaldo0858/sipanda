@extends('layouts.superadmin')

@section('title', 'Ubah Jadwal Pelayanan Bidan')

@section('content')
    @php
        $hariMap = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
        $rows = $jadwal->sortKeys()->values()->map(fn($j) => ['hari' => $j->hari, 'jam_mulai' => substr($j->jam_mulai, 0, 5), 'jam_selesai' => substr($j->jam_selesai, 0, 5)])->all();
        if (empty($rows))
            $rows = [['hari' => 1, 'jam_mulai' => '08:00', 'jam_selesai' => '11:00']];
    @endphp
    <div class="mx-auto max-w-4xl space-y-5 pb-10">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-800">Ubah Jadwal Pelayanan Bidan</h1>
                @php
                    $namaBidan = $bidan->nama_bidan ?? '';
                    if (str_contains($namaBidan, ',')) {
                        $parts = explode(',', $namaBidan, 2);
                        $namaBagian = ucwords(strtolower(trim($parts[0])));
                        $gelarBagian = trim($parts[1]);
                        $namaTampilan = "{$namaBagian}, {$gelarBagian}";
                    } else {
                        $namaTampilan = ucwords(strtolower($namaBidan));
                    }
                @endphp
                <p class="mt-1 text-sm text-slate-500">{{ $namaTampilan ?: '-' }}</p>
            </div>
            <a href="{{ route('superadmin.jadwal-pelayanan.index') }}"
                class="inline-flex h-11 items-center rounded-xl bg-[#155DFC] px-5 text-sm font-semibold text-white hover:bg-blue-700">Kembali</a>
        </div>

        @if($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                <ul class="list-disc pl-5">@foreach($errors->all() as $e)
                <li>{{ $e }}</li>@endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('superadmin.jadwal-pelayanan.update', $bidan->nip) }}" class="space-y-5">
            @csrf
            @method('PUT')
            <div class="rounded-2xl border border-slate-100 bg-white p-6 shadow-sm space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-slate-800">Jadwal Rutin Mingguan</h2>
                        <p class="mt-1 text-sm text-slate-500">Atur hari dan jam pelayanan Bidan. Tombol Hubungi Bidan aktif
                            hanya pada jam ini (WIB).</p>
                    </div>
                    <button type="button" id="add-jadwal-row"
                        class="inline-flex items-center rounded-xl border border-blue-200 bg-blue-50 px-3 py-2 text-xs font-semibold text-[#155DFC] hover:bg-blue-100">Tambah
                        Jadwal</button>
                </div>
                <div id="jadwal-rows" class="space-y-3">
                    @foreach($rows as $i => $row)
                        <div
                            class="jadwal-row grid grid-cols-1 gap-3 rounded-xl border border-slate-200 p-3 md:grid-cols-[1fr_1fr_1fr_auto] md:items-end">
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-slate-600">Hari</label>
                                <select name="jadwal[{{ $i }}][hari]" class="h-11 w-full rounded-xl bg-[#F2F3FF] px-3 text-sm"
                                    required>
                                    @foreach($hariMap as $val => $label)
                                        <option value="{{ $val }}" {{ (int) ($row['hari'] ?? 0) === $val ? 'selected' : '' }}>{{ $label }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-slate-600">Jam Mulai</label>
                                <input type="time" name="jadwal[{{ $i }}][jam_mulai]" value="{{ $row['jam_mulai'] ?? '' }}"
                                    class="h-11 w-full rounded-xl bg-[#F2F3FF] px-3 text-sm" required>
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-slate-600">Jam Selesai</label>
                                <input type="time" name="jadwal[{{ $i }}][jam_selesai]" value="{{ $row['jam_selesai'] ?? '' }}"
                                    class="h-11 w-full rounded-xl bg-[#F2F3FF] px-3 text-sm" required>
                            </div>
                            <div class="flex md:justify-end">
                                <button type="button"
                                    class="remove-jadwal-row h-11 rounded-xl border border-slate-200 px-3 text-xs font-semibold text-slate-600 hover:bg-slate-50">Hapus</button>
                            </div>
                        </div>
                    @endforeach
                </div>
                <template id="jadwal-row-template">
                    <div
                        class="jadwal-row grid grid-cols-1 gap-3 rounded-xl border border-slate-200 p-3 md:grid-cols-[1fr_1fr_1fr_auto] md:items-end">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-600">Hari</label>
                            <select data-name="hari" class="h-11 w-full rounded-xl bg-[#F2F3FF] px-3 text-sm" required>
                                @foreach($hariMap as $val => $label)
                                <option value="{{ $val }}">{{ $label }}</option>@endforeach
                            </select>
                        </div>
                        <div><label class="mb-1 block text-xs font-semibold text-slate-600">Jam Mulai</label><input
                                type="time" data-name="jam_mulai" class="h-11 w-full rounded-xl bg-[#F2F3FF] px-3 text-sm"
                                required></div>
                        <div><label class="mb-1 block text-xs font-semibold text-slate-600">Jam Selesai</label><input
                                type="time" data-name="jam_selesai" class="h-11 w-full rounded-xl bg-[#F2F3FF] px-3 text-sm"
                                required></div>
                        <div class="flex md:justify-end"><button type="button"
                                class="remove-jadwal-row h-11 rounded-xl border border-slate-200 px-3 text-xs font-semibold text-slate-600 hover:bg-slate-50">Hapus</button>
                        </div>
                    </div>
                </template>
            </div>
            <div class="flex justify-end gap-3">
                <a href="{{ route('superadmin.jadwal-pelayanan.index') }}"
                    class="inline-flex h-11 items-center rounded-xl border border-slate-200 bg-white px-6 text-sm font-semibold text-slate-600">Batal</a>
                <button type="submit"
                    class="inline-flex h-11 items-center rounded-xl bg-[#155DFC] px-6 text-sm font-semibold text-white hover:bg-blue-700">Simpan
                    Jadwal</button>
            </div>
        </form>
    </div>
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const rows = document.getElementById('jadwal-rows');
                const addBtn = document.getElementById('add-jadwal-row');
                const tpl = document.getElementById('jadwal-row-template');
                if (!rows || !addBtn || !tpl) return;
                function reindex() {
                    rows.querySelectorAll('.jadwal-row').forEach((row, i) => {
                        row.querySelectorAll('[name], [data-name]').forEach(el => {
                            const key = el.getAttribute('data-name') || (el.getAttribute('name') || '').match(/\[(hari|jam_mulai|jam_selesai)\]/)?.[1];
                            if (!key) return; el.setAttribute('name', `jadwal[${i}][${key}]`); el.removeAttribute('data-name');
                        });
                    });
                }
                addBtn.addEventListener('click', () => { rows.appendChild(tpl.content.firstElementChild.cloneNode(true)); reindex(); });
                rows.addEventListener('click', (e) => {
                    const btn = e.target.closest('.remove-jadwal-row'); if (!btn) return;
                    if (rows.querySelectorAll('.jadwal-row').length <= 1) { alert('Minimal satu jadwal pelayanan harus diisi.'); return; }
                    btn.closest('.jadwal-row').remove(); reindex();
                });
                reindex();
            });
        </script>
    @endpush
@endsection