@extends('layouts.orang_tua')

@section('title', 'Perkembangan Anak')

@section('content')
    <div class="space-y-6 pb-10">
        @if ($anakList->count() > 1)
            <section class="flex justify-end">
                <form action="{{ route('orang-tua.perkembangan') }}" method="GET" class="w-full sm:w-64">
                    <label for="pilih-anak" class="mb-1.5 block text-sm font-semibold text-slate-700">Pilih anak</label>
                    <select id="pilih-anak" name="nik_anak" onchange="this.form.submit()"
                        class="h-11 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm text-slate-700 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                        @foreach ($anakList as $pilihan)
                            <option value="{{ $pilihan->nik_anak }}" @selected($anak->nik_anak === $pilihan->nik_anak)>
                                {{ $pilihan->nama_anak }}
                            </option>
                        @endforeach
                    </select>
                    <noscript><button type="submit" class="mt-2 text-sm font-semibold text-[#155DFC]">Tampilkan</button></noscript>
                </form>
            </section>
        @endif

        <section class="min-w-0 w-full max-w-full space-y-4 overflow-hidden" aria-labelledby="grafik-heading">
            <div>
                <h2 id="grafik-heading" class="text-lg font-bold text-slate-900">Grafik Pertumbuhan Anak</h2>
                <p class="mt-1 text-sm text-slate-500">Perubahan hasil pengukuran berdasarkan tanggal pemeriksaan dan usia saat diperiksa.</p>
            </div>
            @if (count($chartData['labels']) > 0)
                <article class="growth-chart-card min-w-0 w-full max-w-full overflow-hidden rounded-2xl border border-slate-200 bg-white p-3 sm:p-4">
                    <p class="mb-3 text-sm text-slate-600">
                        Garis menampilkan hasil tiap pemeriksaan secara berurutan. Sumbu kiri memakai kilogram dan sumbu kanan sentimeter agar skala setiap ukuran tetap terbaca.
                    </p>
                    <div class="relative w-full max-w-full overflow-hidden" style="height: 380px;">
                        <canvas id="pertumbuhanChart" role="img"
                            class="w-full h-full block"
                            aria-label="Grafik garis berat badan, tinggi badan, dan lingkar kepala berdasarkan tanggal pemeriksaan"></canvas>
                    </div>
                    <p id="pertumbuhanChart-fallback" class="mt-3 hidden text-sm text-slate-600" role="status">
                        Grafik tidak dapat dimuat. Data lengkap tetap tersedia pada tabel riwayat pemeriksaan.
                    </p>
                </article>
            @else
                <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-5 py-12 text-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="mx-auto h-10 w-10 text-slate-400" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 3v18h18M7 14l4-4 4 4 6-7" />
                    </svg>
                    <h3 class="mt-3 font-semibold text-slate-800">Belum ada data pertumbuhan</h3>
                    <p class="mx-auto mt-1 max-w-md text-sm leading-6 text-slate-600">
                        Grafik akan tampil setelah hasil pemeriksaan dan pengukuran anak dicatat oleh Posyandu.
                    </p>
                </div>
            @endif
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white" aria-labelledby="pemeriksaan-heading">
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <h2 id="pemeriksaan-heading" class="font-bold text-slate-900">Riwayat Pemeriksaan / Penimbangan</h2>
                <p class="mt-1 text-sm text-slate-500">Riwayat diurutkan dari pemeriksaan terbaru.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[900px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-bold uppercase tracking-wide text-slate-600">
                        <tr>
                            <th class="px-4 py-3">Tanggal</th>
                            <th class="px-4 py-3">Usia saat diperiksa</th>
                            <th class="px-4 py-3 text-right">Berat (kg)</th>
                            <th class="px-4 py-3 text-right">Tinggi (cm)</th>
                            <th class="px-4 py-3 text-right">Lingkar kepala (cm)</th>
                            <th class="px-4 py-3">Catatan petugas Posyandu</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse ($riwayatDesc as $item)
                            <tr>
                                <td class="whitespace-nowrap px-4 py-3">{{ $item->tgl_periksa?->translatedFormat('d M Y') ?? '—' }}</td>
                                <td class="px-4 py-3">{{ $usiaPemeriksaan[$item->id_periksa] !== null ? $usiaPemeriksaan[$item->id_periksa].' bulan' : '—' }}</td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ $item->berat_badan !== null ? number_format((float) $item->berat_badan, 1, ',', '.') : '—' }}</td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ $item->tinggi_badan !== null ? number_format((float) $item->tinggi_badan, 1, ',', '.') : '—' }}</td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ $item->lingkar_kepala !== null ? number_format((float) $item->lingkar_kepala, 1, ',', '.') : '—' }}</td>
                                <td class="max-w-sm whitespace-normal px-4 py-3">
                                    <span class="block">{{ $item->keluhan ?: 'Tidak ada catatan' }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10 text-center">
                                    <p class="font-semibold text-slate-700">Belum ada riwayat pemeriksaan</p>
                                    <p class="mt-1 text-sm text-slate-500">Catatan pengukuran akan tampil di sini setelah dicatat Posyandu.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white" aria-labelledby="imunisasi-heading">
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <h2 id="imunisasi-heading" class="font-bold text-slate-900">Riwayat Imunisasi</h2>
                <p class="mt-1 text-sm text-slate-500">Catatan imunisasi dan jadwal dosis berdasarkan data vaksin yang tersedia.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[850px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-bold uppercase tracking-wide text-slate-600">
                        <tr>
                            <th class="px-4 py-3">Jenis vaksin</th>
                            <th class="px-4 py-3">Tanggal pemberian / jadwal</th>
                            <th class="px-4 py-3">Dosis</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Keterangan Bidan / Posyandu</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse ($riwayatImunisasi as $item)
                            <tr>
                                <td class="px-4 py-3 font-medium text-slate-800">{{ $item['nama_vaksin'] }}</td>
                                <td class="whitespace-nowrap px-4 py-3">{{ $item['tanggal']?->translatedFormat('d M Y') ?? '—' }}</td>
                                <td class="px-4 py-3">{{ $item['dosis'] ? 'Dosis ke-'.$item['dosis'] : '—' }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold
                                        {{ $item['status_selesai'] ? 'bg-emerald-50 text-emerald-800' : 'bg-amber-50 text-amber-900' }}">
                                        {{ $item['status'] }}
                                    </span>
                                </td>
                                <td class="whitespace-normal px-4 py-3">{{ $item['keterangan'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-10 text-center">
                                    <p class="font-semibold text-slate-700">Belum ada riwayat atau jadwal imunisasi</p>
                                    <p class="mt-1 text-sm text-slate-500">Informasi imunisasi akan muncul setelah data tercatat atau jadwal tersedia.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection

@push('scripts')
    @if (count($chartData['labels']) > 0)
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const chartData = @json($chartData);
                const prefersReducedMotion = window.matchMedia
                    && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                const hasLingkarKepala = chartData.lingkarKepala.some(function (value) {
                    return value !== null && value !== '' && Number.isFinite(Number(value));
                });
                const datasets = [
                    {
                        label: 'Berat badan (kg)',
                        data: chartData.berat,
                        yAxisID: 'y',
                        borderColor: '#FF0000',
                        pointBackgroundColor: '#FF0000',
                        pointBorderColor: '#FF0000'
                    },
                    {
                        label: 'Tinggi badan (cm)',
                        data: chartData.tinggi,
                        yAxisID: 'y1',
                        borderColor: '#765898',
                        pointBackgroundColor: '#765898',
                        pointBorderColor: '#765898'
                    }
                ];

                if (hasLingkarKepala) {
                    datasets.push({
                        label: 'Lingkar kepala (cm)',
                        data: chartData.lingkarKepala,
                        yAxisID: 'y1',
                        borderColor: '#8DB646',
                        pointBackgroundColor: '#8DB646',
                        pointBorderColor: '#8DB646'
                    });
                }

                datasets.forEach(function (dataset) {
                    dataset.pointRadius = 0;
                    dataset.pointHoverRadius = 5;
                    dataset.pointBorderWidth = 1;
                    dataset.borderWidth = 3.5;
                    dataset.tension = 0;
                    dataset.fill = false;
                    dataset.spanGaps = true;
                });

                const canvas = document.getElementById('pertumbuhanChart');
                if (!canvas) return;

                if (!window.Chart) {
                    const fallback = document.getElementById('pertumbuhanChart-fallback');
                    if (fallback) fallback.classList.remove('hidden');
                    canvas.classList.add('hidden');
                    return;
                }

                new window.Chart(canvas, {
                    type: 'line',
                    data: {
                        labels: chartData.labels,
                        datasets: datasets
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        animation: prefersReducedMotion ? false : { duration: 250 },
                        interaction: { intersect: false, mode: 'index' },
                        layout: {
                            padding: { left: 4, right: 8, top: 4, bottom: 4 }
                        },
                        plugins: {
                            title: {
                                display: true,
                                text: 'Tren Pertumbuhan Anak',
                                color: '#595959',
                                font: { size: 20, weight: 'bold' },
                                padding: { top: 4, bottom: 12 }
                            },
                            legend: {
                                display: true,
                                position: 'top',
                                align: 'center',
                                labels: {
                                    usePointStyle: false,
                                    boxWidth: 28,
                                    boxHeight: 3,
                                    color: '#374151',
                                    padding: 12,
                                    font: { size: 13 }
                                }
                            },
                            tooltip: {
                                displayColors: true,
                                callbacks: {
                                    title: function (items) {
                                        if (!items.length) return '';

                                        const index = items[0].dataIndex;
                                        const usia = chartData.usia[index];
                                        return usia && usia !== '—'
                                            ? chartData.labels[index] + ' · usia ' + usia
                                            : chartData.labels[index];
                                    },
                                    label: function (context) {
                                        const value = context.parsed.y;
                                        return value === null
                                            ? context.dataset.label + ': tidak tercatat'
                                            : context.dataset.label + ': '
                                                + Number(value).toLocaleString('id-ID', { maximumFractionDigits: 1 });
                                    }
                                }
                            }
                        },
                        scales: {
                            x: {
                                offset: true,
                                title: {
                                    display: true,
                                    text: 'Tanggal pemeriksaan',
                                    color: '#475569',
                                    font: { size: 12, weight: 'bold' }
                                },
                                ticks: {
                                    maxRotation: 0,
                                    autoSkip: true,
                                    maxTicksLimit: 8,
                                    color: '#475569',
                                    font: { size: 12 }
                                },
                                grid: { display: false },
                                border: { display: false }
                            },
                            y: {
                                type: 'linear',
                                position: 'left',
                                beginAtZero: true,
                                title: {
                                    display: true,
                                    text: 'Berat badan (kg)',
                                    color: '#475569',
                                    font: { size: 12, weight: 'bold' }
                                },
                                grid: { display: true, color: '#BFBFBF', lineWidth: 1 },
                                border: { display: true, color: '#9CA3AF', width: 1.5 },
                                ticks: {
                                    stepSize: 10,
                                    color: '#475569',
                                    callback: function (value) {
                                        return Number(value).toLocaleString('id-ID', { maximumFractionDigits: 1 });
                                    }
                                }
                            },
                            y1: {
                                type: 'linear',
                                position: 'right',
                                beginAtZero: true,
                                title: {
                                    display: true,
                                    text: 'Tinggi / lingkar kepala (cm)',
                                    color: '#475569',
                                    font: { size: 12, weight: 'bold' }
                                },
                                grid: { drawOnChartArea: false },
                                border: { display: true, color: '#9CA3AF' },
                                ticks: {
                                    stepSize: 10,
                                    color: '#475569',
                                    callback: function (value) {
                                        return Number(value).toLocaleString('id-ID', { maximumFractionDigits: 1 });
                                    }
                                }
                            }
                        }
                    }
                });
            });
        </script>
    @endif
@endpush
