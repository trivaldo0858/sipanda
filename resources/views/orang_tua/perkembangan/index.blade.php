@extends('layouts.orang_tua')

@section('title', 'Perkembangan Anak')

@section('content')
    <div class="space-y-6 pb-10">
        @if ($anakList->count() > 1)
            <section class="flex justify-end">
                <form action="{{ route('orang-tua.perkembangan') }}" method="GET" class="w-full sm:w-64">
                    <label for="pilih-anak" class="mb-1.5 block text-sm font-semibold text-slate-700">
                        Pilih anak
                    </label>

                    <select id="pilih-anak" name="nik_anak" onchange="this.form.submit()"
                        class="h-11 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm text-slate-700 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                        @foreach ($anakList as $pilihan)
                            <option value="{{ $pilihan->nik_anak }}" @selected($anak->nik_anak === $pilihan->nik_anak)>
                                {{ $pilihan->nama_anak }}
                            </option>
                        @endforeach
                    </select>

                    <noscript>
                        <button type="submit" class="mt-2 text-sm font-semibold text-[#155DFC]">
                            Tampilkan
                        </button>
                    </noscript>
                </form>
            </section>
        @endif

        <section class="min-w-0 w-full max-w-full space-y-4 overflow-hidden" aria-labelledby="grafik-heading">
            <div>
                <h2 id="grafik-heading" class="text-lg font-bold text-slate-900">
                    Grafik Pertumbuhan Anak
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    Perubahan hasil pengukuran berdasarkan tanggal pemeriksaan dan usia
                    saat diperiksa.
                </p>
            </div>

            @if (
                    count($chartData['berat']) +
                    count($chartData['tinggi']) +
                    count($chartData['lingkarKepala']) > 0
                )
                    <article
                        class="growth-chart-card min-w-0 w-full overflow-hidden rounded-2xl border border-slate-200 bg-white p-4 sm:p-6">
                        <div class="mb-5">
                            <p class="text-sm text-slate-500">
                                Pantau pertumbuhan anak berdasarkan standar pertumbuhan WHO
                                dan hasil pemeriksaan.
                            </p>
                        </div>

                        <div class="mb-5 flex flex-wrap gap-2" role="tablist" aria-label="Jenis grafik pertumbuhan">
                            <button type="button" data-chart-tab="berat" aria-selected="true"
                                class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white">
                                Berat Badan
                            </button>

                            <button type="button" data-chart-tab="tinggi" aria-selected="false"
                                class="rounded-lg bg-slate-100 px-4 py-2 text-sm font-semibold text-slate-600">
                                Tinggi Badan
                            </button>

                            <button type="button" data-chart-tab="lingkarKepala" aria-selected="false"
                                class="rounded-lg bg-slate-100 px-4 py-2 text-sm font-semibold text-slate-600">
                                Lingkar Kepala
                            </button>
                        </div>

                        <div class="relative h-[420px] w-full sm:h-[450px]">
                            <canvas id="pertumbuhanChart" role="img"
                                aria-label="Grafik pertumbuhan anak berdasarkan usia dan hasil pemeriksaan">
                            </canvas>
                        </div>

                        <p id="pertumbuhanChart-fallback" class="mt-3 hidden text-sm text-slate-600" role="status">
                            Grafik tidak dapat dimuat. Data pemeriksaan tetap tersedia pada tabel riwayat.
                        </p>
                    </article>
            @else
                <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-5 py-12 text-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="mx-auto h-10 w-10 text-slate-400" viewBox="0 0 24 24"
                        fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"
                        aria-hidden="true">
                        <path d="M3 3v18h18M7 14l4-4 4 4 6-7" />
                    </svg>

                    <h3 class="mt-3 font-semibold text-slate-800">
                        Belum ada data pertumbuhan
                    </h3>

                    <p class="mx-auto mt-1 max-w-md text-sm leading-6 text-slate-600">
                        Grafik akan tampil setelah hasil pemeriksaan dan pengukuran anak
                        dicatat oleh Posyandu.
                    </p>
                </div>
            @endif
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white" aria-labelledby="pemeriksaan-heading">
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <h2 id="pemeriksaan-heading" class="font-bold text-slate-900">
                    Riwayat Pemeriksaan / Penimbangan
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    Riwayat diurutkan dari pemeriksaan terbaru.
                </p>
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
                                <td class="whitespace-nowrap px-4 py-3">
                                    {{ $item->tgl_periksa?->translatedFormat('d M Y') ?? '—' }}
                                </td>

                                <td class="px-4 py-3">
                                    {{ $usiaPemeriksaan[$item->id_periksa] !== null ? $usiaPemeriksaan[$item->id_periksa] . ' bulan' : '—' }}
                                </td>

                                <td class="px-4 py-3 text-right tabular-nums">
                                    {{ $item->berat_badan !== null ? number_format((float) $item->berat_badan, 1, ',', '.') : '—' }}
                                </td>

                                <td class="px-4 py-3 text-right tabular-nums">
                                    {{ $item->tinggi_badan !== null ? number_format((float) $item->tinggi_badan, 1, ',', '.') : '—' }}
                                </td>

                                <td class="px-4 py-3 text-right tabular-nums">
                                    {{ $item->lingkar_kepala !== null ? number_format((float) $item->lingkar_kepala, 1, ',', '.') : '—' }}
                                </td>

                                <td class="max-w-sm whitespace-normal px-4 py-3">
                                    <span class="block">
                                        {{ $item->keluhan ?: 'Tidak ada catatan' }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10 text-center">
                                    <p class="font-semibold text-slate-700">
                                        Belum ada riwayat pemeriksaan
                                    </p>

                                    <p class="mt-1 text-sm text-slate-500">
                                        Catatan pengukuran akan tampil di sini setelah
                                        dicatat Posyandu.
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white" aria-labelledby="imunisasi-heading">
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <h2 id="imunisasi-heading" class="font-bold text-slate-900">
                    Riwayat Imunisasi
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    Catatan imunisasi dan jadwal dosis berdasarkan data vaksin yang
                    tersedia.
                </p>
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
                                <td class="px-4 py-3 font-medium text-slate-800">
                                    {{ $item['nama_vaksin'] }}
                                </td>

                                <td class="whitespace-nowrap px-4 py-3">
                                    {{ $item['tanggal']?->translatedFormat('d M Y') ?? '—' }}
                                </td>

                                <td class="px-4 py-3">
                                    {{ $item['dosis'] ? 'Dosis ke-' . $item['dosis'] : '—' }}
                                </td>

                                <td class="px-4 py-3">
                                    <span
                                        class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold
                                                                                                                                                                                {{ $item['status_selesai'] ? 'bg-emerald-50 text-emerald-800' : 'bg-amber-50 text-amber-900' }}">
                                        {{ $item['status'] }}
                                    </span>
                                </td>

                                <td class="whitespace-normal px-4 py-3">
                                    {{ $item['keterangan'] }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-10 text-center">
                                    <p class="font-semibold text-slate-700">
                                        Belum ada riwayat atau jadwal imunisasi
                                    </p>

                                    <p class="mt-1 text-sm text-slate-500">
                                        Informasi imunisasi akan muncul setelah data tercatat
                                        atau jadwal tersedia.
                                    </p>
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
    @if (
            count($chartData['berat']) +
            count($chartData['tinggi']) +
            count($chartData['lingkarKepala']) > 0
        )
            <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>

            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    const chartData = @json($chartData);
                    const canvas = document.getElementById('pertumbuhanChart');
                    const fallback = document.getElementById('pertumbuhanChart-fallback');
                    const tabButtons = document.querySelectorAll('[data-chart-tab]');

                    if (!canvas) return;

                    if (!window.Chart) {
                        if (fallback) fallback.classList.remove('hidden');
                        canvas.classList.add('hidden');
                        return;
                    }

                    const chartConfigs = {
                        berat: {
                            title: 'Berat Badan',
                            label: 'Berat Badan',
                            unit: 'kg',
                            color: '#155DFC',
                            values: chartData.berat
                        },
                        tinggi: {
                            title: 'Tinggi Badan',
                            label: 'Tinggi Badan',
                            unit: 'cm',
                            color: '#0D9488',
                            values: chartData.tinggi
                        },
                        lingkarKepala: {
                            title: 'Lingkar Kepala',
                            label: 'Lingkar Kepala',
                            unit: 'cm',
                            color: '#8B5CF6',
                            values: chartData.lingkarKepala
                        }
                    };

                    let growthChart = null;

                    function updateChart(tabName) {
                        const config = chartConfigs[tabName];

                        if (!config) return;

                        tabButtons.forEach(function (button) {
                            const active = button.dataset.chartTab === tabName;

                            button.setAttribute('aria-selected', active ? 'true' : 'false');
                            button.classList.toggle('bg-blue-600', active);
                            button.classList.toggle('text-white', active);
                            button.classList.toggle('bg-slate-100', !active);
                            button.classList.toggle('text-slate-600', !active);
                        });

                        const datasets = [{
                            label: config.label,
                            data: config.values,
                            borderColor: config.color,
                            backgroundColor: config.color + '18',
                            borderWidth: 2.5,
                            pointRadius: 5,
                            pointHoverRadius: 7,
                            pointBackgroundColor: '#FFFFFF',
                            pointBorderColor: config.color,
                            pointBorderWidth: 2.5,
                            tension: 0.25,
                            fill: true,
                            spanGaps: false
                        }];

                        if (growthChart) {
                            growthChart.data.labels = chartData.labels;
                            growthChart.data.datasets = datasets;
                            growthChart.options.scales.y.title.text = config.unit;
                            growthChart.options.plugins.title.text = config.title;
                            growthChart.options.plugins.tooltip.callbacks.label = function (context) {
                                return config.label + ': ' +
                                    Number(context.parsed.y).toLocaleString('id-ID', {
                                        minimumFractionDigits: 1,
                                        maximumFractionDigits: 1
                                    }) + ' ' + config.unit;
                            };

                            growthChart.update();
                            return;
                        }

                        growthChart = new Chart(canvas, {
                            type: 'line',
                            data: {
                                labels: chartData.labels,
                                datasets: datasets
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                animation: {
                                    duration: 450
                                },
                                interaction: {
                                    intersect: false,
                                    mode: 'nearest'
                                },
                                plugins: {
                                    title: {
                                        display: true,
                                        text: config.title,
                                        color: '#1E293B',
                                        font: {
                                            size: 15,
                                            weight: '600'
                                        },
                                        padding: {
                                            bottom: 20
                                        }
                                    },
                                    legend: {
                                        display: false
                                    },
                                    tooltip: {
                                        backgroundColor: '#1E293B',
                                        titleColor: '#FFFFFF',
                                        bodyColor: '#E2E8F0',
                                        padding: 12,
                                        cornerRadius: 8,
                                        callbacks: {
                                            label: function (context) {
                                                return config.label + ': ' +
                                                    Number(context.parsed.y).toLocaleString('id-ID', {
                                                        minimumFractionDigits: 1,
                                                        maximumFractionDigits: 1
                                                    }) + ' ' + config.unit;
                                            }
                                        }
                                    }
                                },
                                scales: {
                                    x: {
                                        title: {
                                            display: true,
                                            text: 'Tanggal Pemeriksaan',
                                            color: '#64748B',
                                            font: {
                                                size: 12,
                                                weight: '600'
                                            },
                                            padding: {
                                                top: 12
                                            }
                                        },
                                        grid: {
                                            display: false
                                        },
                                        ticks: {
                                            color: '#64748B',
                                            maxRotation: 0,
                                            autoSkip: true,
                                            maxTicksLimit: 8
                                        }
                                    },
                                    y: {
                                        beginAtZero: false,
                                        grace: '15%',
                                        title: {
                                            display: true,
                                            text: config.unit,
                                            color: config.color,
                                            font: {
                                                size: 12,
                                                weight: '600'
                                            }
                                        },
                                        grid: {
                                            color: 'rgba(148, 163, 184, 0.15)'
                                        },
                                        ticks: {
                                            color: '#64748B'
                                        }
                                    }
                                }
                            }
                        });
                    }

                    tabButtons.forEach(function (button) {
                        button.addEventListener('click', function () {
                            updateChart(button.dataset.chartTab);
                        });
                    });

                    updateChart('berat');
                });
            </script>
    @endif
@endpush
