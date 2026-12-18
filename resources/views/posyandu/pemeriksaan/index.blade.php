@extends('layouts.posyandu')

@section('title', 'Input Pemeriksaan')

@section('content')
	<div class="space-y-6">

		{{-- Header halaman --}}
		<div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
			<div>
				<div class="flex items-center gap-2">
					<span class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#EBF3FF] text-[#155DFC]">
						<i class="fa-solid fa-notes-medical text-lg" aria-hidden="true"></i>
					</span>
					<div>
						<h1 class="text-2xl font-extrabold text-[#0F172A]">
							Input Data Pemeriksaan
						</h1>
						<p class="mt-1 text-sm text-[#64748B]">
							Catat hasil pengukuran dan perkembangan anak.
						</p>
					</div>
				</div>
			</div>

			<a href="#riwayat-hari-ini"
				class="inline-flex min-h-10 items-center justify-center gap-2 self-start rounded-xl border border-[#E2E8F0] bg-white px-4 py-2.5 text-sm font-semibold text-[#475569] shadow-sm transition hover:border-[#155DFC]/30 hover:bg-[#F8FAFC]">
				<i class="fa-regular fa-clock text-[#155DFC]" aria-hidden="true"></i>
				Riwayat hari ini
				<span class="rounded-full bg-[#EBF3FF] px-2 py-0.5 text-xs font-bold text-[#155DFC]">
					{{ $pemeriksaanHariIni }}
				</span>
			</a>
		</div>

		{{-- Notifikasi berhasil --}}
		@if (session('success'))
			<div role="status"
				class="flex items-center gap-3 rounded-xl border border-[#16A34A]/20 bg-[#F0FDF4] px-4 py-3 text-sm font-medium text-[#15803D]">
				<i class="fa-solid fa-circle-check text-lg" aria-hidden="true"></i>
				<span>{{ session('success') }}</span>
			</div>
		@endif

		{{-- Notifikasi validasi --}}
		@if ($errors->any())
			<div role="alert"
				class="flex items-start gap-3 rounded-xl border border-[#DC2626]/20 bg-[#FEF2F2] px-4 py-3 text-sm text-[#DC2626]">
				<i class="fa-solid fa-circle-exclamation mt-0.5 text-lg" aria-hidden="true"></i>
				<div>
					<p class="font-bold">Periksa kembali data pemeriksaan.</p>
					<ul class="mt-1 list-inside list-disc space-y-1">
						@foreach ($errors->all() as $error)
							<li>{{ $error }}</li>
						@endforeach
					</ul>
				</div>
			</div>
		@endif

		{{-- Form pemeriksaan --}}
		<section id="form-pemeriksaan"
			class="overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white shadow-sm"
			aria-labelledby="form-heading">

			{{-- Bagian pemilihan anak --}}
			<div class="border-b border-[#E2E8F0] bg-gradient-to-r from-[#F8FAFF] to-white p-5 sm:p-6">
				<div class="flex items-start gap-3">
					<span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#EBF3FF] text-[#155DFC]">
						<i class="fa-solid fa-child-reaching text-lg" aria-hidden="true"></i>
					</span>

					<div>
						<h2 id="form-heading" class="font-bold text-[#0F172A]">
							Pilih Anak
						</h2>
						<p class="mt-1 text-sm text-[#64748B]">
							Pilih anak yang akan diperiksa dari daftar Posyandu.
						</p>
					</div>
				</div>

				<form id="anak-picker"
					action="{{ route('posyandu.pemeriksaan.index') }}"
					method="GET"
					class="mt-5">

					<label for="nik-anak-select"
						class="mb-2 block text-sm font-semibold text-[#334155]">
						Nama anak
						<span class="text-[#DC2626]">*</span>
					</label>

					<div class="relative">
						<select
							id="nik-anak-select"
							name="nik_anak"
							required
							@disabled($anak->isEmpty())
							class="min-h-12 w-full appearance-none rounded-xl border border-[#CBD5E1] bg-white py-3 pl-4 pr-11 text-sm font-medium text-[#0F172A] outline-none transition focus:border-[#155DFC] focus:ring-4 focus:ring-[#155DFC]/10 disabled:cursor-not-allowed disabled:bg-[#F1F5F9]">
							<option value="">Pilih nama anak</option>

							@foreach ($anak as $item)
								<option value="{{ $item->nik_anak }}"
									@selected($selectedAnak?->nik_anak === $item->nik_anak)>
									{{ $item->nama_anak }} · {{ $item->nik_anak }}
								</option>
							@endforeach
						</select>

						<span class="pointer-events-none absolute inset-y-0 right-4 flex items-center text-[#64748B]">
							<i class="fa-solid fa-chevron-down text-xs" aria-hidden="true"></i>
						</span>
					</div>

					@if ($anak->isEmpty())
						<p class="mt-3 flex items-center gap-2 text-sm text-[#B45309]">
							<i class="fa-solid fa-circle-info" aria-hidden="true"></i>
							Belum ada data anak. Silakan daftarkan anak terlebih dahulu.
						</p>
					@else
						<p class="mt-2 text-xs text-[#94A3B8]">
							{{ $anak->count() }} anak terdaftar pada Posyandu ini.
						</p>
					@endif
				</form>

				{{-- Informasi anak terpilih --}}
				@if ($selectedAnak)
					<div class="mt-5 flex flex-col gap-3 rounded-xl border border-[#BFDBFE] bg-[#EFF6FF] p-4 sm:flex-row sm:items-center sm:justify-between">
						<div class="flex items-center gap-3">
							<span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-white text-[#155DFC] shadow-sm">
								<i class="fa-solid fa-user text-lg" aria-hidden="true"></i>
							</span>

							<div class="min-w-0">
								<p class="text-xs font-semibold uppercase tracking-wide text-[#64748B]">
									Anak terpilih
								</p>
								<p class="mt-0.5 font-bold text-[#0F172A]">
									{{ $selectedAnak->nama_anak }}
								</p>
								<p class="mt-1 text-xs text-[#64748B]">
									NIK {{ $selectedAnak->nik_anak }}
								</p>
							</div>
						</div>

						<div class="flex flex-wrap gap-2 sm:justify-end">
							<span class="rounded-lg bg-white px-3 py-2 text-xs font-semibold text-[#475569]">
								{{ $selectedAnak->jenis_kelamin_label }}
							</span>
							<span class="rounded-lg bg-white px-3 py-2 text-xs font-semibold text-[#475569]">
								{{ $selectedAnak->umur_format }}
							</span>
						</div>
					</div>
				@else
					<div class="mt-5 flex items-center gap-3 rounded-xl border border-dashed border-[#CBD5E1] bg-white px-4 py-4">
						<i class="fa-solid fa-circle-info text-[#94A3B8]" aria-hidden="true"></i>
						<p class="text-sm text-[#64748B]">
							Pilih anak terlebih dahulu untuk mengaktifkan formulir pemeriksaan.
						</p>
					</div>
				@endif
			</div>

			{{-- Form data pemeriksaan --}}
			<form action="{{ route('posyandu.pemeriksaan.store') }}" method="POST">
				@csrf

				<input type="hidden"
					name="nik_anak"
					value="{{ old('nik_anak', $selectedAnak?->nik_anak) }}">

				<div class="p-5 sm:p-6">
					<div class="mb-5">
						<h3 class="font-bold text-[#0F172A]">
							Hasil Pengukuran
						</h3>
						<p class="mt-1 text-xs text-[#64748B]">
							Isi hasil pengukuran sesuai kondisi anak.
							Tanda <span class="font-bold text-[#DC2626]">*</span>
							wajib diisi.
						</p>
					</div>

					<div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">

						{{-- Tanggal pemeriksaan --}}
						<label class="block space-y-2">
							<span class="block text-sm font-semibold text-[#334155]">
								Tanggal pemeriksaan
								<span class="text-[#DC2626]">*</span>
							</span>

							<input type="date"
								name="tgl_periksa"
								value="{{ old('tgl_periksa', today()->format('Y-m-d')) }}"
								max="{{ today()->format('Y-m-d') }}"
								required
								@disabled(!$selectedAnak)
								class="min-h-12 w-full rounded-xl border border-[#E2E8F0] bg-white px-4 py-3 text-sm outline-none transition focus:border-[#155DFC] focus:ring-4 focus:ring-[#155DFC]/10 disabled:cursor-not-allowed disabled:bg-[#F1F5F9]">

							@error('tgl_periksa')
								<span class="block text-xs text-[#DC2626]">{{ $message }}</span>
							@enderror
						</label>

						{{-- Berat badan --}}
						<label class="block space-y-2">
							<span class="block text-sm font-semibold text-[#334155]">
								Berat badan
								<span class="text-[#DC2626]">*</span>
							</span>

							<span class="relative block">
								<input type="number"
									name="berat_badan"
									min="0"
									max="200"
									step="0.1"
									value="{{ old('berat_badan') }}"
									placeholder="Contoh: 12.5"
									required
									@disabled(!$selectedAnak)
									class="min-h-12 w-full rounded-xl border border-[#E2E8F0] bg-white py-3 pl-4 pr-14 text-sm outline-none transition focus:border-[#155DFC] focus:ring-4 focus:ring-[#155DFC]/10 disabled:cursor-not-allowed disabled:bg-[#F1F5F9]">

								<span class="absolute right-4 top-1/2 -translate-y-1/2 text-xs font-semibold text-[#64748B]">
									kg
								</span>
							</span>

							@error('berat_badan')
								<span class="block text-xs text-[#DC2626]">{{ $message }}</span>
							@enderror
						</label>

						{{-- Tinggi badan --}}
						<label class="block space-y-2">
							<span class="block text-sm font-semibold text-[#334155]">
								Tinggi badan
								<span class="text-[#DC2626]">*</span>
							</span>

							<span class="relative block">
								<input type="number"
									name="tinggi_badan"
									min="0"
									max="300"
									step="0.1"
									value="{{ old('tinggi_badan') }}"
									placeholder="Contoh: 85.0"
									required
									@disabled(!$selectedAnak)
									class="min-h-12 w-full rounded-xl border border-[#E2E8F0] bg-white py-3 pl-4 pr-14 text-sm outline-none transition focus:border-[#155DFC] focus:ring-4 focus:ring-[#155DFC]/10 disabled:cursor-not-allowed disabled:bg-[#F1F5F9]">

								<span class="absolute right-4 top-1/2 -translate-y-1/2 text-xs font-semibold text-[#64748B]">
									cm
								</span>
							</span>

							@error('tinggi_badan')
								<span class="block text-xs text-[#DC2626]">{{ $message }}</span>
							@enderror
						</label>
					</div>

					{{-- Data tambahan --}}
					<details class="mt-6 overflow-hidden rounded-xl border border-[#E2E8F0]"
						@if ($errors->has('lingkar_kepala') || $errors->has('keluhan')) open @endif>

						<summary class="flex cursor-pointer list-none items-center justify-between gap-3 bg-[#F8FAFC] px-4 py-4 text-sm font-semibold text-[#334155] transition hover:bg-[#F1F5F9]">
							<span class="flex items-center gap-2">
								<i class="fa-solid fa-clipboard-list text-[#155DFC]" aria-hidden="true"></i>
								Data tambahan
								<span class="text-xs font-normal text-[#94A3B8]">(Opsional)</span>
							</span>

							<i class="fa-solid fa-chevron-down text-xs text-[#64748B]" aria-hidden="true"></i>
						</summary>

						<div class="grid gap-5 border-t border-[#E2E8F0] p-4 sm:grid-cols-2 sm:p-5">

							{{-- Lingkar kepala --}}
							<label class="block space-y-2">
								<span class="block text-sm font-semibold text-[#334155]">
									Lingkar kepala
								</span>

								<span class="relative block">
									<input type="number"
										name="lingkar_kepala"
										min="0"
										max="100"
										step="0.1"
										value="{{ old('lingkar_kepala') }}"
										placeholder="Masukkan ukuran"
										@disabled(!$selectedAnak)
										class="min-h-12 w-full rounded-xl border border-[#E2E8F0] bg-white py-3 pl-4 pr-14 text-sm outline-none transition focus:border-[#155DFC] focus:ring-4 focus:ring-[#155DFC]/10 disabled:cursor-not-allowed disabled:bg-[#F1F5F9]">

									<span class="absolute right-4 top-1/2 -translate-y-1/2 text-xs font-semibold text-[#64748B]">
										cm
									</span>
								</span>

								@error('lingkar_kepala')
									<span class="block text-xs text-[#DC2626]">{{ $message }}</span>
								@enderror
							</label>

							{{-- Keluhan --}}
							<label class="block space-y-2">
								<span class="block text-sm font-semibold text-[#334155]">
									Catatan atau keluhan
								</span>

								<textarea name="keluhan"
									rows="3"
									maxlength="2000"
									placeholder="Tuliskan catatan atau keluhan jika ada..."
									@disabled(!$selectedAnak)
									class="w-full resize-y rounded-xl border border-[#E2E8F0] bg-white px-4 py-3 text-sm outline-none transition placeholder:text-[#94A3B8] focus:border-[#155DFC] focus:ring-4 focus:ring-[#155DFC]/10 disabled:cursor-not-allowed disabled:bg-[#F1F5F9]">{{ old('keluhan') }}</textarea>

								@error('keluhan')
									<span class="block text-xs text-[#DC2626]">{{ $message }}</span>
								@enderror
							</label>
						</div>
					</details>
				</div>

				{{-- Tombol simpan --}}
				<div class="flex flex-col gap-3 border-t border-[#E2E8F0] bg-[#F8FAFC] px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
					<p class="flex items-center gap-2 text-xs text-[#64748B]">
						<i class="fa-solid fa-shield-heart text-[#155DFC]" aria-hidden="true"></i>
						Pastikan hasil pengukuran sudah sesuai.
					</p>

					<button type="submit"
						@disabled(!$selectedAnak)
						class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-[#155DFC] px-6 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-[#0A63D8] focus:outline-none focus:ring-4 focus:ring-[#155DFC]/20 disabled:cursor-not-allowed disabled:bg-[#CBD5E1] disabled:text-[#64748B] disabled:shadow-none">
						<i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
						Simpan pemeriksaan
					</button>
				</div>
			</form>
		</section>

		{{-- Riwayat pemeriksaan --}}
		<section id="riwayat-hari-ini"
			class="overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white shadow-sm">

			<div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E2E8F0] px-5 py-5 sm:px-6">
				<div class="flex items-center gap-3">
					<span class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#EBF3FF] text-[#155DFC]">
						<i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i>
					</span>

					<div>
						<h2 class="font-bold text-[#0F172A]">
							Riwayat Pemeriksaan Terbaru
						</h2>
						<p class="mt-1 text-xs text-[#64748B]">
							Daftar hasil pemeriksaan yang terakhir dicatat.
						</p>
					</div>
				</div>

				<span class="rounded-lg bg-[#EBF3FF] px-3 py-2 text-xs font-bold text-[#155DFC]">
					{{ $riwayatTerbaru->count() }} data
				</span>
			</div>

			@if ($riwayatTerbaru->isNotEmpty())
				<div class="overflow-x-auto">
					<table class="w-full min-w-[650px] text-left text-sm">
						<thead class="bg-[#F8FAFC] text-[11px] font-bold uppercase tracking-wider text-[#64748B]">
							<tr>
								<th class="px-5 py-4 sm:px-6">Nama anak</th>
								<th class="px-5 py-4">Tanggal</th>
								<th class="px-5 py-4">Berat badan</th>
								<th class="px-5 py-4">Tinggi badan</th>
							</tr>
						</thead>

						<tbody class="divide-y divide-[#E2E8F0]">
							@foreach ($riwayatTerbaru as $record)
								<tr class="transition hover:bg-[#F8FAFC]">
									<td class="px-5 py-4 font-semibold text-[#0F172A] sm:px-6">
										{{ $record->anak?->nama_anak ?? 'Data anak tidak tersedia' }}
									</td>

									<td class="px-5 py-4 whitespace-nowrap text-[#64748B]">
										{{ $record->tgl_periksa?->format('d M Y') ?? '—' }}
									</td>

									<td class="px-5 py-4 whitespace-nowrap font-medium text-[#334155]">
										{{ $record->berat_badan !== null ? number_format($record->berat_badan, 1) . ' kg' : '—' }}
									</td>

									<td class="px-5 py-4 whitespace-nowrap font-medium text-[#334155]">
										{{ $record->tinggi_badan !== null ? number_format($record->tinggi_badan, 1) . ' cm' : '—' }}
									</td>
								</tr>
							@endforeach
						</tbody>
					</table>
				</div>
			@else
				<div class="px-5 py-12 text-center">
					<span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-[#F1F5F9] text-[#94A3B8]">
						<i class="fa-solid fa-clipboard-list text-2xl" aria-hidden="true"></i>
					</span>

					<p class="mt-4 text-sm font-bold text-[#0F172A]">
						Belum ada data pemeriksaan
					</p>

					<p class="mt-1 text-xs text-[#64748B]">
						Data pemeriksaan yang disimpan akan muncul di sini.
					</p>
				</div>
			@endif
		</section>
	</div>
@endsection

@push('scripts')
	<script>
		document.addEventListener('DOMContentLoaded', function () {
			const pickerForm = document.getElementById('anak-picker');
			const anakSelect = document.getElementById('nik-anak-select');

			if (!pickerForm || !anakSelect) {
				return;
			}

			anakSelect.addEventListener('change', function () {
				if (this.value) {
					pickerForm.submit();
				}
			});
		});
	</script>
@endpush
