@extends('layouts.posyandu')

@section('title', 'Kelola Data Anak')

@section('content')
    <div class="space-y-6 pb-8">
        <section class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-[#0F172A] sm:text-3xl">Kelola Data Anak</h1>
                <p class="mt-1 text-sm text-[#64748B]">Daftar anak yang terdaftar pada Posyandu Anda.</p>
            </div>
            <div class="flex flex-col gap-2 sm:flex-row">
                <a href="{{ route('posyandu.anak.template') }}"
                    class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg border border-[#E2E8F0] px-4 py-2 text-sm font-semibold text-[#475569] transition hover:bg-[#F8FAFC] focus:outline-none focus:ring-2 focus:ring-[#155DFC] focus:ring-offset-2">
                    <i class="fa-solid fa-download" aria-hidden="true"></i>Unduh Template
                </a>
                <button id="open-import-modal" type="button"
                    class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg border border-[#155DFC] px-4 py-2 text-sm font-bold text-[#155DFC] transition hover:bg-[#155DFC]/5 focus:outline-none focus:ring-2 focus:ring-[#155DFC] focus:ring-offset-2">
                    <i class="fa-solid fa-file-import" aria-hidden="true"></i>Import Excel
                </button>
                <a href="{{ route('posyandu.anak.create') }}"
                    class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-[#155DFC] px-4 py-2 text-sm font-bold text-white transition hover:bg-[#155DFC]/90 focus:outline-none focus:ring-2 focus:ring-[#155DFC] focus:ring-offset-2">
                    <i class="fa-solid fa-plus" aria-hidden="true"></i>Tambah Anak
                </a>
            </div>
        </section>

        @if (session('success'))
            <div role="status"
                class="rounded-lg border border-[#16A34A]/30 bg-[#16A34A]/5 px-4 py-3 text-sm font-medium text-[#166534]">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="rounded-lg border border-[#DC2626]/30 bg-[#FEF2F2] px-4 py-3 text-sm text-[#B91C1C]">
                <p class="font-semibold">Import belum dapat diproses:</p>
                <ul class="mt-1 list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="rounded-xl border border-[#E2E8F0] bg-white p-4 sm:p-5" aria-label="Pencarian dan filter data anak">
            <form action="{{ route('posyandu.anak.index') }}" method="GET"
                class="grid grid-cols-1 items-end gap-3 sm:grid-cols-[minmax(0,1fr)_minmax(180px,0.5fr)_auto]">
                <label class="block">
                    <span class="mb-1.5 block text-xs font-semibold text-[#64748B]">Cari nama, NIK, atau nama ibu</span>
                    <span class="relative block">
                        <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-xs text-[#64748B]"
                            aria-hidden="true"></i>
                        <input type="search" name="q" value="{{ request('q') }}" placeholder="Masukkan kata pencarian"
                            class="min-h-11 w-full rounded-lg border border-[#E2E8F0] bg-white py-2 pl-9 pr-3 text-sm outline-none focus:border-[#155DFC] focus:ring-2 focus:ring-[#155DFC]/20">
                    </span>
                </label>

                <label class="block">
                    <span class="mb-1.5 block text-xs font-semibold text-[#64748B]">Jenis kelamin</span>
                    <select name="jenis_kelamin"
                        class="min-h-11 w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm text-[#0F172A] outline-none focus:border-[#155DFC] focus:ring-2 focus:ring-[#155DFC]/20">
                        <option value="">Semua</option>
                        <option value="L" @selected(request('jenis_kelamin') === 'L')>Laki-laki</option>
                        <option value="P" @selected(request('jenis_kelamin') === 'P')>Perempuan</option>
                    </select>
                </label>

                <div class="flex gap-2">
                    <button type="submit"
                        class="inline-flex min-h-11 flex-1 items-center justify-center rounded-lg bg-[#155DFC] px-4 text-sm font-bold text-white hover:bg-[#155DFC]/90 sm:flex-none">Terapkan</button>
                    <a href="{{ route('posyandu.anak.index') }}"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg border border-[#E2E8F0] px-4 text-sm font-semibold text-[#64748B] hover:bg-[#F8FAFC]">Reset</a>
                </div>
            </form>
        </section>

        <section class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white"
            aria-labelledby="children-list-heading">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E2E8F0] px-4 py-4 sm:px-5">
                <div>
                    <h2 id="children-list-heading" class="font-bold text-[#0F172A]">Daftar Anak</h2>
                    <p class="mt-1 text-xs text-[#64748B]">Informasi identitas dan tindakan untuk setiap data anak.</p>
                </div>
                <span
                    class="rounded-full bg-[#F8FAFC] px-3 py-1.5 text-xs font-bold text-[#155DFC]">{{ number_format($anak->total()) }}
                    data</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[820px] table-fixed text-left text-sm">
                    <colgroup>
                        <col class="w-[22%]">
                        <col class="w-[20%]">
                        <col class="w-[23%]">
                        <col class="w-[17%]">
                        <col class="w-[18%]">
                    </colgroup>

                    <thead
                        class="border-b border-[#E2E8F0] bg-[#F8FAFC] text-[11px] font-bold uppercase tracking-wider text-[#64748B]">
                        <tr>
                            <th scope="col" class="whitespace-nowrap px-4 py-3.5">NIK Anak</th>
                            <th scope="col" class="px-4 py-3.5">Nama Anak</th>
                            <th scope="col" class="px-4 py-3.5">Tanggal Lahir / Usia</th>
                            <th scope="col" class="px-4 py-3.5">Jenis Kelamin</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3.5 text-center">Aksi</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-[#E2E8F0]">
                        @forelse ($anak as $item)
                            <tr class="transition hover:bg-[#F8FAFC]/70">
                                <td class="whitespace-nowrap px-4 py-4 text-xs font-medium tabular-nums text-[#475569]">
                                    {{ $item->nik_anak }}
                                </td>

                                <td class="px-4 py-4 font-semibold text-[#0F172A]">
                                    <span class="block truncate" title="{{ $item->nama_anak }}">{{ $item->nama_anak }}</span>
                                </td>

                                <td class="whitespace-nowrap px-4 py-4">
                                    <span class="block text-[#0F172A]">{{ $item->tgl_lahir->format('d M Y') }}</span>
                                    <span class="mt-0.5 block text-xs text-[#64748B]">{{ $item->umur_format }}</span>
                                </td>

                                <td class="whitespace-nowrap px-4 py-4 text-sm text-[#475569]">
                                    {{ $item->jenis_kelamin_label }}
                                </td>

                                <td class="px-3 py-4">
                                    <div class="flex items-center justify-center gap-2">
                                        <a href="{{ route('posyandu.anak.show', $item->nik_anak) }}" title="Detail"
                                            aria-label="Detail {{ $item->nama_anak }}"
                                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-600 transition hover:bg-blue-100">
                                            <i class="fa-regular fa-eye" aria-hidden="true"></i>
                                        </a>

                                        <a href="{{ route('posyandu.anak.edit', $item->nik_anak) }}" title="Edit"
                                            aria-label="Edit {{ $item->nama_anak }}"
                                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-600 transition hover:bg-amber-100">
                                            <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                                        </a>

                                        <form action="{{ route('posyandu.anak.destroy', $item->nik_anak) }}" method="POST"
                                            onsubmit="return confirm('Hapus data anak ini? Riwayat pemeriksaan, imunisasi, dan konsultasi yang terkait juga akan terhapus.');">
                                            @csrf
                                            @method('DELETE')

                                            <button type="submit" title="Hapus" aria-label="Hapus {{ $item->nama_anak }}"
                                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-red-50 text-red-600 transition hover:bg-red-100">
                                                <i class="fa-regular fa-trash-can" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-12 text-center">
                                    <p class="font-semibold text-[#0F172A]">
                                        {{ request()->filled('q') || request()->filled('jenis_kelamin') ? 'Data anak tidak ditemukan' : 'Belum ada data anak' }}
                                    </p>
                                    <p class="mt-1 text-sm text-[#64748B]">Coba ubah pencarian atau tambahkan data anak baru.
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($anak->hasPages())
                <div class="border-t border-[#E2E8F0] px-4 py-4 sm:px-5">
                    {{ $anak->links() }}
                </div>
            @endif
        </section>
    </div>

    <div id="import-modal"
        class="fixed inset-0 z-50 items-center justify-center bg-[#0F172A]/50 p-4 {{ $errors->has('file') || $errors->has('import') ? 'flex' : 'hidden' }}"
        @if($errors->has('file') || $errors->has('import')) role="dialog" aria-modal="true"
        aria-labelledby="import-modal-title" @else aria-hidden="true" @endif>
        <div class="w-full max-w-xl rounded-2xl bg-white p-5 shadow-2xl sm:p-7">
            {{-- Bagian 1: Judul & Subheading --}}
            <div class="mb-4">
                <p class="text-[10px] font-bold uppercase tracking-wide text-[#155DFC]">Import Data Anak</p>
                <h2 id="import-modal-title" class="mt-1 text-lg font-bold text-[#0F172A]">Import Data Anak</h2>
            </div>

            {{-- Bagian 2: Pilih File --}}
            <div class="mb-4">
                <label for="import-file" class="block">
                    <span class="mb-1.5 block text-xs font-semibold text-[#0F172A]">File Excel atau CSV</span>
                    <input id="import-file" name="file" type="file" accept=".xlsx,.xls,.csv" required
                        class="block min-h-11 w-full rounded-lg border border-[#E2E8F0] bg-white text-sm text-[#475569] file:mr-3 file:min-h-11 file:border-0 file:bg-[#F8FAFC] file:px-3 file:font-semibold file:text-[#155DFC]">
                    @error('file')
                        <span class="mt-1 block text-xs text-[#DC2626]">{{ $message }}</span>
                    @enderror
                </label>
                <p class="mt-2 text-xs leading-relaxed text-[#64748B]">Gunakan file dengan format .xlsx, .xls, atau .csv sesuai template yang tersedia.</p>
            </div>

            {{-- Bagian 3: Panduan Pengisian --}}
            <div class="mb-4">
                <p class="text-[10px] font-bold uppercase tracking-wide text-[#155DFC]">Panduan Pengisian</p>
                <ol class="list-decimal list-inside space-y-1 text-sm leading-relaxed text-[#475569]">
                    <li>Gunakan nama kolom sesuai template.</li>
                    <li>Pastikan NIK anak terdiri dari 16 digit dan disimpan sebagai teks di Excel.</li>
                    <li>Isi tanggal dengan format YYYY-MM-DD.</li>
                    <li>Isi jenis kelamin menggunakan L atau P.</li>
                    <li>Periksa kembali seluruh data sebelum mengunggah.</li>
                </ol>
            </div>

            {{-- Bagian 4: Data yang Wajib Diisi --}}
            <div class="mb-4">
                <p class="text-[10px] font-bold uppercase tracking-wide text-[#155DFC]">Data yang Wajib Diisi</p>
                <p class="mt-1 text-xs leading-relaxed text-[#64748B]">Nikmati kolom berikut:</p>
                <ul class="list-disc list-inside space-y-1 text-sm leading-relaxed text-[#475569]">
                    <li>nik_anak</li>
                    <li>nama_anak</li>
                    <li>tgl_lahir</li>
                    <li>jenis_kelamin</li>
                    <li>nama_ibu</li>
                </ul>
            </div>

            {{-- Bagian 5: Data Pemeriksaan Opsional --}}
            <div class="mb-4">
                <p class="text-[10px] font-bold uppercase tracking-wide text-[#155DFC]">Data Pemeriksaan Opsional</p>
                <p class="mt-1 text-xs leading-relaxed text-[#64748B]">Jika ingin menyertakan hasil pemeriksaan, isi tanggal pemeriksaan dan minimal berat badan atau tinggi badan sesuai ketentuan template.</p>
                <p class="mt-1 text-xs leading-relaxed text-[#64748B]">Kosongkan seluruh kolom pemeriksaan jika hanya ingin mendaftarkan anak.</p>
            </div>

            {{-- Bagian 6: Informasi Penting --}}
            <div class="mb-4 px-2 bg-[#F8FAFC] rounded border border-[#BFDBFE]">
                <p class="text-[10px] font-bold uppercase tracking-wide text-[#155DFC]">Informasi Penting</p>
                <p class="mt-1 text-xs leading-relaxed text-[#64748B]">Data anak dengan NIK yang sudah terdaftar pada Posyandu ini akan diperbarui sesuai ketentuan import.</p>
                <p class="mt-1 text-xs leading-relaxed text-[#64748B]">Pastikan kalimat tersebut sesuai perilaku importer existing. Konfirmasi bahwa import dapat memperbarui data sehingga pengguna perlu memeriksa file sebelum melanjutkan.</p>
            </div>

            <form action="{{ route('posyandu.anak.import') }}" method="POST" enctype="multipart/form-data"
                class="space-y-4">
                @csrf

                <div class="flex flex-col-reverse gap-2 border-t border-[#E2E8F0] pt-4 sm:flex-row sm:justify-end">
                    <button id="cancel-import-modal" type="button"
                        class="inline-flex min-h-10 items-center justify-center rounded-lg border border-[#E2E8F0] px-4 text-sm font-semibold text-[#64748B] hover:bg-[#F8FAFC]">Batal</button>
                    <button type="submit"
                        class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-[#155DFC] px-4 text-sm font-bold text-white hover:bg-[#155DFC]/90">
                        <i class="fa-solid fa-file-import" aria-hidden="true"></i>Unggah dan Import
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const importModal = document.getElementById('import-modal');
        const openImportModal = document.getElementById('open-import-modal');
        const closeImportModal = document.getElementById('close-import-modal');
        const cancelImportModal = document.getElementById('cancel-import-modal');

        const showImportModal = () => {
            importModal.classList.remove('hidden');
            importModal.classList.add('flex');
            importModal.setAttribute('role', 'dialog');
            importModal.setAttribute('aria-modal', 'true');
            importModal.removeAttribute('aria-hidden');
            importModal.querySelector('input, button')?.focus();
        };

        const hideImportModal = () => {
            importModal.classList.add('hidden');
            importModal.classList.remove('flex');
            importModal.setAttribute('aria-hidden', 'true');
            importModal.removeAttribute('aria-modal');
            importModal.removeAttribute('role');
            openImportModal.focus();
        };

        openImportModal.addEventListener('click', showImportModal);
        closeImportModal.addEventListener('click', hideImportModal);
        cancelImportModal.addEventListener('click', hideImportModal);

        importModal.addEventListener('click', (event) => {
            if (event.target === importModal) hideImportModal();
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !importModal.classList.contains('hidden')) {
                hideImportModal();
            }
        });
    </script>
@endsection