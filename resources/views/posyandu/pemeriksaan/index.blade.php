@extends('layouts.posyandu')

@section('title', 'Input Penimbangan')

@section('content')
	<div class="space-y-6">
		<div class="flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
			<div>
				<h1 class="text-2xl font-extrabold text-[#0F172A]">Input Penimbangan</h1>
				<p class="mt-1 text-sm text-[#64748B]">Pilih balita, lalu catat tanggal, berat, dan tinggi badan.</p>
			</div>
			<a href="#riwayat-hari-ini"
				class="inline-flex min-h-10 items-center justify-center gap-2 self-start rounded-lg border border-[#E2E8F0] bg-white px-4 py-2 text-sm font-semibold text-[#64748B] transition hover:bg-[#F8FAFC] xl:self-auto">
				<i class="fa-regular fa-clock" aria-hidden="true"></i>
				Riwayat hari ini ({{ $pemeriksaanHariIni }})
			</a>
		</div>

		@if (session('success'))
			<div role="status"
				class="flex items-center gap-3 rounded-lg border border-[#16A34A]/20 bg-[#16A34A]/10 px-4 py-3 text-sm font-medium text-[#16A34A]">
				<i class="fa-solid fa-circle-check" aria-hidden="true"></i><span>{{ session('success') }}</span>
			</div>
		@endif

		@if ($errors->any())
			<div role="alert"
				class="flex items-start gap-3 rounded-lg border border-[#DC2626]/20 bg-[#DC2626]/10 px-4 py-3 text-sm text-[#DC2626]">
				<i class="fa-solid fa-circle-exclamation mt-0.5" aria-hidden="true"></i>
				<div>
					<p class="font-bold">Periksa kembali data penimbangan.</p>
					<ul class="mt-1 list-inside list-disc">@foreach ($errors->all() as $error)
					<li>{{ $error }}</li>@endforeach
					</ul>
				</div>
			</div>
		@endif

		<section id="form-pemeriksaan" class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm" aria-labelledby="form-heading">
			<div class="border-b border-[#E2E8F0] p-5 sm:p-6">
				<h2 id="form-heading" class="font-bold text-[#0F172A]">Data penimbangan</h2>
				<p class="mt-1 text-sm text-[#64748B]">Tanda * menunjukkan data yang wajib diisi.</p>
				<form id="balita-picker" action="{{ route('posyandu.pemeriksaan.index') }}" method="GET"
					class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-end">
					<div class="min-w-0 flex-1">
						<label for="balita-search" class="mb-1.5 block text-sm font-semibold text-[#0F172A]">Nama atau NIK balita</label>
						<input id="balita-search" type="search" list="balita-options" autocomplete="off" required
							value="{{ $selectedAnak ? $selectedAnak->nama_anak . ' - ' . $selectedAnak->nik_anak : '' }}"
							placeholder="Ketik nama atau pilih balita..."
							class="min-h-11 w-full rounded-lg border border-[#E2E8F0] px-3.5 py-2.5 text-sm outline-none transition placeholder:text-[#64748B] focus:border-[#155DFC] focus:ring-2 focus:ring-[#155DFC]/20">
					</div>
					<input id="selected-nik" type="hidden" name="nik_anak" value="{{ $selectedAnak?->nik_anak }}">
					<datalist id="balita-options">
						@foreach ($anak as $balita)
							<option value="{{ $balita->nama_anak }} - {{ $balita->nik_anak }}"
								data-nik="{{ $balita->nik_anak }}"></option>
						@endforeach
					</datalist>
					<button type="submit"
						class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-[#155DFC] px-4 py-2.5 text-sm font-bold text-white transition hover:bg-[#155DFC]/90">
						Pilih balita
					</button>
				</form>
				@if ($anak->isEmpty())
					<p class="mt-3 text-sm text-[#B45309]">Belum ada data balita. Daftarkan balita terlebih dahulu.</p>
				@endif
				@if ($selectedAnak)
					<div class="mt-4 rounded-lg border border-[#155DFC]/20 bg-[#F8FAFC] px-4 py-3">
						<p class="font-bold text-[#0F172A]">{{ $selectedAnak->nama_anak }}</p>
						<p class="mt-1 text-xs text-[#64748B]">
							{{ $selectedAnak->jenis_kelamin_label }} · {{ $selectedAnak->umur_format }} · NIK {{ $selectedAnak->nik_anak }}
						</p>
					</div>
				@endif
			</div>

			<form action="{{ route('posyandu.pemeriksaan.store') }}" method="POST">
				@csrf
				<input type="hidden" name="nik_anak" value="{{ old('nik_anak', $selectedAnak?->nik_anak) }}">
				<div class="grid gap-4 p-5 sm:grid-cols-3 sm:p-6">
					<label class="space-y-1.5">
						<span class="block text-sm font-semibold text-[#0F172A]">Tanggal penimbangan <span class="text-[#DC2626]">*</span></span>
						<input type="date" name="tgl_periksa" value="{{ old('tgl_periksa', today()->format('Y-m-d')) }}"
							max="{{ today()->format('Y-m-d') }}" required @disabled(!$selectedAnak)
							class="min-h-11 w-full rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2.5 text-sm outline-none focus:border-[#155DFC] focus:ring-2 focus:ring-[#155DFC]/20 disabled:cursor-not-allowed disabled:bg-[#F8FAFC]">
						@error('tgl_periksa')<span class="block text-xs text-[#DC2626]">{{ $message }}</span>@enderror
					</label>
					<label class="space-y-1.5">
						<span class="block text-sm font-semibold text-[#0F172A]">Berat badan <span class="text-[#DC2626]">*</span></span>
						<span class="relative block">
							<input type="number" name="berat_badan" min="0" max="200" step="0.1" value="{{ old('berat_badan') }}"
								placeholder="Contoh: 12,5" required @disabled(!$selectedAnak)
								class="min-h-11 w-full rounded-lg border border-[#E2E8F0] bg-white py-2.5 pl-3.5 pr-12 text-sm outline-none focus:border-[#155DFC] focus:ring-2 focus:ring-[#155DFC]/20 disabled:cursor-not-allowed disabled:bg-[#F8FAFC]">
							<span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-semibold text-[#64748B]">kg</span>
						</span>
						@error('berat_badan')<span class="block text-xs text-[#DC2626]">{{ $message }}</span>@enderror
					</label>
					<label class="space-y-1.5">
						<span class="block text-sm font-semibold text-[#0F172A]">Tinggi badan <span class="text-[#DC2626]">*</span></span>
						<span class="relative block">
							<input type="number" name="tinggi_badan" min="0" max="300" step="0.1" value="{{ old('tinggi_badan') }}"
								placeholder="Contoh: 85,0" required @disabled(!$selectedAnak)
								class="min-h-11 w-full rounded-lg border border-[#E2E8F0] bg-white py-2.5 pl-3.5 pr-12 text-sm outline-none focus:border-[#155DFC] focus:ring-2 focus:ring-[#155DFC]/20 disabled:cursor-not-allowed disabled:bg-[#F8FAFC]">
							<span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-semibold text-[#64748B]">cm</span>
						</span>
						@error('tinggi_badan')<span class="block text-xs text-[#DC2626]">{{ $message }}</span>@enderror
					</label>

					<details class="rounded-lg border border-[#E2E8F0] p-4 sm:col-span-3" @if ($errors->has('lingkar_kepala') || $errors->has('keluhan')) open @endif>
						<summary class="cursor-pointer text-sm font-semibold text-[#64748B]">Data tambahan (opsional)</summary>
						<div class="mt-4 grid gap-4 sm:grid-cols-2">
							<label class="space-y-1.5">
								<span class="block text-sm font-semibold text-[#0F172A]">Lingkar kepala</span>
								<span class="relative block">
									<input type="number" name="lingkar_kepala" min="0" max="100" step="0.1"
										value="{{ old('lingkar_kepala') }}" placeholder="Masukkan ukuran"
										@disabled(!$selectedAnak)
										class="min-h-11 w-full rounded-lg border border-[#E2E8F0] bg-white py-2.5 pl-3.5 pr-12 text-sm outline-none focus:border-[#155DFC] focus:ring-2 focus:ring-[#155DFC]/20 disabled:cursor-not-allowed disabled:bg-[#F8FAFC]">
									<span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-semibold text-[#64748B]">cm</span>
								</span>
								@error('lingkar_kepala')<span class="block text-xs text-[#DC2626]">{{ $message }}</span>@enderror
							</label>
							<label class="space-y-1.5">
								<span class="block text-sm font-semibold text-[#0F172A]">Catatan atau keluhan</span>
								<textarea name="keluhan" rows="2" maxlength="2000" placeholder="Boleh dikosongkan"
									@disabled(!$selectedAnak)
									class="w-full resize-y rounded-lg border border-[#E2E8F0] px-3.5 py-3 text-sm outline-none focus:border-[#155DFC] focus:ring-2 focus:ring-[#155DFC]/20 disabled:cursor-not-allowed disabled:bg-[#F8FAFC]">{{ old('keluhan') }}</textarea>
								@error('keluhan')<span class="block text-xs text-[#DC2626]">{{ $message }}</span>@enderror
							</label>
						</div>
					</details>
				</div>
				<div class="flex flex-col-reverse gap-3 border-t border-[#E2E8F0] bg-[#F8FAFC] px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
					<p class="text-xs text-[#64748B]">Pastikan berat dan tinggi diisi sesuai hasil pengukuran.</p>
					<button type="submit" @disabled(!$selectedAnak)
						class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-[#155DFC] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#155DFC]/90 focus:outline-none focus:ring-2 focus:ring-[#155DFC] focus:ring-offset-2 disabled:cursor-not-allowed disabled:bg-[#E2E8F0] disabled:text-[#64748B]">
						<i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>Simpan penimbangan
					</button>
				</div>
			</form>
		</section>

		<section id="riwayat-hari-ini" class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm">
			<div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E2E8F0] px-5 py-4">
				<div>
					<h2 class="font-bold text-[#0F172A]">Riwayat Penimbangan Terbaru</h2>
					<p class="mt-1 text-xs text-[#64748B]">Data penimbangan terbaru yang tercatat.</p>
				</div>
				<span
					class="rounded-full bg-[#155DFC]/10 px-3 py-1.5 text-xs font-bold text-[#155DFC]">{{ $riwayatTerbaru->count() }}
					ditampilkan</span>
			</div>
			@if ($riwayatTerbaru->isNotEmpty())
				<div class="overflow-x-auto">
					<table class="w-full min-w-[600px] text-left text-sm">
						<thead class="bg-[#F8FAFC] text-[10px] font-bold uppercase tracking-wider text-[#64748B]">
							<tr>
								<th class="px-5 py-3">Balita</th>
								<th class="px-5 py-3">Tanggal</th>
								<th class="px-5 py-3">Berat</th>
								<th class="px-5 py-3">Tinggi</th>
							</tr>
						</thead>
						<tbody class="divide-y divide-[#E2E8F0]">
							@foreach ($riwayatTerbaru as $record)
								<tr>
									<td class="px-5 py-3.5 font-semibold text-[#0F172A]">
										{{ $record->anak?->nama_anak ?? 'Data anak tidak tersedia' }}
									</td>
									<td class="px-5 py-3.5 text-[#64748B]">{{ $record->tgl_periksa?->format('d M Y') ?? '—' }}</td>
									<td class="px-5 py-3.5 text-[#64748B]">
										{{ $record->berat_badan !== null ? number_format($record->berat_badan, 1) . ' kg' : '—' }}
									</td>
									<td class="px-5 py-3.5 text-[#64748B]">
										{{ $record->tinggi_badan !== null ? number_format($record->tinggi_badan, 1) . ' cm' : '—' }}
									</td>
								</tr>
							@endforeach
						</tbody>
					</table>
				</div>
			@else
				<div class="px-5 py-10 text-center">
					<i class="fa-regular fa-clipboard text-2xl text-[#64748B]" aria-hidden="true"></i>
					<p class="mt-3 text-sm font-semibold text-[#0F172A]">Belum ada data penimbangan</p>
					<p class="mt-1 text-xs text-[#64748B]">Pemeriksaan yang disimpan akan muncul di sini.</p>
				</div>
			@endif
		</section>

	</div>
@endsection

@push('scripts')
	<script>
		const pickerForm = document.getElementById('balita-picker');
		const balitaSearch = document.getElementById('balita-search');
		const selectedNik = document.getElementById('selected-nik');
		const balitaOptions = document.getElementById('balita-options');

		const updateSelectedBalita = () => {
			const option = Array.from(balitaOptions.options).find((item) => item.value === balitaSearch.value);
			selectedNik.value = option?.dataset.nik ?? '';
			balitaSearch.setCustomValidity('');
		};

		balitaSearch.addEventListener('input', updateSelectedBalita);
		pickerForm.addEventListener('submit', (event) => {
			updateSelectedBalita();
			if (!selectedNik.value) {
				event.preventDefault();
				balitaSearch.setCustomValidity('Pilih balita dari daftar yang tersedia.');
				balitaSearch.reportValidity();
			}
		});
	</script>
@endpush