@extends('layouts.superadmin')

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.css">
<link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.Default.css">

@section('title', 'Dashboard')

@section('content')
    <div class="space-y-8">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div
                class="bg-white p-7 rounded-[2.5rem] shadow-[0_8px_24px_rgba(15,23,42,0.08)] border border-slate-50 flex items-center justify-between">
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-[2px] mb-1">
                        Total Balita
                    </p>
                    <h3 class="text-3xl font-extrabold text-slate-800">
                        {{ $stats['total_anak'] }}
                    </h3>
                </div>

                <div class="w-16 h-16 bg-blue-50 rounded-3xl flex items-center justify-center text-primary shadow-sm">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                        <circle cx="9" cy="7" r="4" />
                        <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                        <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                    </svg>
                </div>
            </div>

            <div
                class="bg-white p-7 rounded-[2.5rem] shadow-[0_8px_24px_rgba(15,23,42,0.08)] border border-slate-50 flex items-center justify-between">
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-[2px] mb-1">
                        Unit Posyandu
                    </p>
                    <h3 class="text-3xl font-extrabold text-slate-800">
                        {{ $stats['total_posyandu'] }}
                    </h3>
                </div>

                <div class="w-16 h-16 bg-blue-50 rounded-3xl flex items-center justify-center text-primary shadow-sm">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z" />
                        <circle cx="12" cy="10" r="3" />
                    </svg>
                </div>
            </div>

            <div
                class="bg-white p-6 rounded-[2.5rem] shadow-[0_8px_24px_rgba(15,23,42,0.08)] border border-slate-50 flex items-center justify-between">
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-[2px] mb-1">
                        Total Bidan
                    </p>
                    <h3 class="text-3xl font-extrabold text-slate-800">
                        {{ $stats['total_bidan'] }}
                    </h3>
                </div>

                <div class="w-16 h-16 bg-blue-50 rounded-3xl flex items-center justify-center text-primary shadow-sm">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path
                            d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z" />
                    </svg>
                </div>
            </div>
        </div>

        <div class="mt-6 bg-white p-6 rounded-[3rem] shadow-2xl shadow-slate-200/50 border border-slate-50">
            <div class="flex flex-col md:flex-row md:items-center justify-between mb-4 gap-4">
                <div>
                    <div class="flex items-center gap-3 mb-2">
                        <span class="w-2 h-6 bg-primary rounded-full shadow-sm shadow-blue-100"></span>

                        <h4 class="text-xl font-extrabold text-slate-800 tracking-tight">
                            Peta Sebaran Posyandu
                        </h4>
                    </div>
                </div>
            </div>

            <div class="w-full relative">
                <div class="relative">
                    <div id="map" class="w-full h-[500px] rounded-3xl overflow-hidden"></div>

                    <div class="map-legend">
                        <h5 class="map-legend-title">Risiko Stunting per Desa</h5>

                        <div class="map-legend-item">
                            <span class="map-legend-dot risk-high"></span>
                            <span>Risiko Tinggi</span>
                        </div>

                        <div class="map-legend-item">
                            <span class="map-legend-dot risk-medium"></span>
                            <span>Risiko Sedang</span>
                        </div>

                        <div class="map-legend-item">
                            <span class="map-legend-dot risk-low"></span>
                            <span>Risiko Rendah</span>
                        </div>

                        <div class="map-legend-item">
                            <span class="map-legend-dot risk-unknown"></span>
                            <span>Belum Ada Data</span>
                        </div>
                    </div>
                </div>

                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 mt-4 px-2">
                    <div class="flex items-center gap-2 text-sm text-slate-500">
                        <span class="w-2 h-2 bg-emerald-500 rounded-full"></span>

                        <span>
                            Data peta terakhir diperbarui:
                            <span class="font-semibold text-slate-600" id="lastMapSync">
                                Memuat waktu...
                            </span>
                        </span>
                    </div>

                    <button type="button" onclick="refreshMap()"
                        class="inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-primary hover:bg-blue-700 text-white rounded-full text-sm font-semibold transition duration-200 shadow-sm">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 11a8.1 8.1 0 0 0-15.5-2M4 5v4h4" />
                            <path d="M4 13a8.1 8.1 0 0 0 15.5 2M20 19v-4h-4" />
                        </svg>

                        <span>Segarkan Peta</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <style>
        /* ========================================
                   MARKER POSYANDU
                ======================================== */

        .custom-marker {
            background: transparent !important;
            border: none !important;
        }

        .marker-wrapper {
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .marker-pin {
            width: 32px;
            height: 32px;
            background: #155DFC;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 3px solid white;
            box-shadow: 0 3px 8px rgba(0, 0, 0, 0.20);
            color: white;
            font-size: 19px;
            font-weight: bold;
        }

        .marker-pin span {
            line-height: 1;
        }

        .marker-circle {
            width: 34px;
            height: 34px;
            background: #155DFC;
            border: 3px solid white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 3px 8px rgba(15, 23, 42, 0.20);
            transition: box-shadow 0.2s ease, transform 0.2s ease;
        }

        .marker-circle svg {
            width: 18px;
            height: 18px;
            stroke: white;
        }

        .custom-marker.marker-active .marker-circle {
            box-shadow:
                0 0 0 8px rgba(21, 93, 252, 0.18),
                0 3px 10px rgba(15, 23, 42, 0.20);
            transform: scale(1.05);
        }

        .leaflet-marker-icon.marker-active {
            filter: drop-shadow(0 0 8px rgba(21, 93, 252, 0.45));
        }

        .posyandu-label {
            background: white !important;
            border: none !important;
            border-radius: 6px !important;
            padding: 6px 12px !important;
            color: #334155 !important;
            font-size: 14px !important;
            font-weight: 600 !important;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.08) !important;
            white-space: nowrap;
        }

        .posyandu-label::before {
            display: none !important;
        }

        /* ========================================
                   POPUP POSYANDU
                ======================================== */

        .leaflet-popup-content-wrapper {
            padding: 0 !important;
            border-radius: 16px !important;
            overflow: hidden;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.14) !important;
        }

        .leaflet-popup-content {
            margin: 0 !important;
            width: 300px !important;
        }

        .leaflet-popup-tip {
            box-shadow: none !important;
        }

        .posyandu-popup {
            width: 300px;
            padding: 16px;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
            color: #1e293b;
        }

        .popup-title {
            display: flex;
            align-items: center;
            gap: 7px;
            padding-right: 20px;
            font-size: 15px;
            line-height: 20px;
            font-weight: 700;
            color: #0f172a;
        }

        .popup-dot {
            width: 8px;
            height: 8px;
            flex: 0 0 auto;
            background: #155DFC;
            border-radius: 50%;
        }

        .popup-location {
            margin-top: 3px;
            margin-left: 15px;
            font-size: 11px;
            line-height: 16px;
            color: #64748b;
        }

        .popup-address {
            margin-top: 13px;
            padding: 10px 11px;
            background: #eff6ff;
            border: 1px solid #dbeafe;
            border-radius: 8px;
        }

        .popup-label {
            display: flex;
            align-items: center;
            gap: 5px;
            margin-bottom: 4px;
            font-size: 8px;
            line-height: 12px;
            font-weight: 700;
            letter-spacing: 0.35px;
            color: #64748b;
        }

        .popup-label svg {
            color: #64748b;
            flex-shrink: 0;
        }

        .popup-address-text {
            font-size: 11px;
            line-height: 16px;
            color: #334155;
        }

        .popup-balita,
        .popup-bidan {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 12px;
            padding: 10px 13px;
            background: #ffffff;
            border: 1px solid #dbe5ff;
            border-radius: 8px;
        }

        .popup-icon {
            width: 32px;
            height: 32px;
            flex: 0 0 auto;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #eff4ff;
            border-radius: 7px;
            color: #155DFC;
        }

        .popup-icon svg {
            display: block;
        }

        .popup-small-label {
            margin-bottom: 1px;
            font-size: 10px;
            line-height: 14px;
            color: #64748b;
        }

        .popup-balita-number,
        .popup-bidan-name {
            font-size: 12px;
            line-height: 17px;
            font-weight: 700;
            color: #155DFC;
        }

        .popup-detail-button {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            min-height: 36px;
            margin-top: 12px;
            padding: 8px 12px;
            box-sizing: border-box;
            background: #155DFC;
            color: #ffffff !important;
            border-radius: 8px;
            font-size: 11px;
            line-height: 17px;
            font-weight: 600;
            text-decoration: none !important;
            transition: background 0.2s ease;
        }

        .popup-detail-button:hover {
            background: #0f4bd8;
        }

        .leaflet-popup-close-button {
            top: 10px !important;
            right: 10px !important;
            width: 24px !important;
            height: 24px !important;
            color: #64748b !important;
            font-size: 20px !important;
            font-weight: 400 !important;
            line-height: 24px !important;
        }

        /* ========================================
                   POPUP DESA
                ======================================== */

        .desa-popup {
            width: 300px;
            padding: 16px;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
            color: #1e293b;
        }

        .desa-popup-header {
            padding-bottom: 12px;
            border-bottom: 1px solid #e2e8f0;
        }

        .desa-popup-title {
            display: flex;
            align-items: center;
            gap: 8px;
            padding-right: 20px;
            font-size: 15px;
            line-height: 21px;
            font-weight: 700;
            color: #0f172a;
        }

        .desa-popup-location {
            margin-top: 4px;
            margin-left: 16px;
            font-size: 11px;
            line-height: 16px;
            color: #64748b;
        }

        /* Dua kartu statistik horizontal */
        .desa-popup-stats {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
            margin-top: 14px;
        }

        .desa-stat-card {
            min-width: 0;
            padding: 12px 10px;
            background: #eff6ff;
            border: 1px solid #dbeafe;
            border-radius: 10px;
            text-align: center;
        }

        .desa-stat-label {
            min-height: 28px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 10px;
            line-height: 14px;
            font-weight: 600;
            color: #64748b;
        }

        .desa-stat-value {
            margin-top: 3px;
            font-size: 25px;
            line-height: 30px;
            font-weight: 800;
            color: #155DFC;
        }

        .desa-stat-unit {
            margin-top: 2px;
            font-size: 9px;
            line-height: 13px;
            color: #64748b;
        }

        .desa-risk-section {
            margin-top: 16px;
        }

        .desa-risk-heading {
            margin-bottom: 9px;
            font-size: 12px;
            line-height: 18px;
            font-weight: 700;
            color: #1e293b;
        }

        .desa-risk-list {
            display: flex;
            flex-direction: column;
            gap: 7px;
        }

        .desa-risk-item {
            display: flex;
            align-items: center;
            gap: 9px;
            padding: 8px 10px;
            background: #f8fafc;
            border: 1px solid #f1f5f9;
            border-radius: 8px;
        }

        .desa-risk-indicator {
            width: 9px;
            height: 9px;
            flex: 0 0 auto;
            border-radius: 50%;
        }

        .desa-risk-indicator.risk-low {
            background: #16a34a;
        }

        .desa-risk-indicator.risk-medium {
            background: #eab308;
        }

        .desa-risk-indicator.risk-high {
            background: #dc2626;
        }

        .desa-risk-name {
            flex: 1;
            font-size: 11px;
            line-height: 16px;
            color: #475569;
        }

        .desa-risk-value {
            font-size: 12px;
            line-height: 16px;
            font-weight: 700;
            color: #1e293b;
        }

        /* ========================================
                   WARNA RISIKO
                ======================================== */

        .marker-circle.risk-high {
            background: #DC2626;
        }

        .marker-circle.risk-medium {
            background: #EAB308;
        }

        .marker-circle.risk-low {
            background: #16A34A;
        }

        .marker-circle.risk-unknown {
            background: #9CA3AF;
        }

        /* ========================================
                   LEGENDA PETA
                ======================================== */

        .map-legend {
            position: absolute;
            z-index: 1000;
            right: 16px;
            bottom: 16px;
            min-width: 190px;
            padding: 14px 16px;
            background: rgba(255, 255, 255, 0.97);
            border: 1px solid #E2E8F0;
            border-radius: 12px;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.12);
            font-size: 12px;
            color: #334155;
        }

        .map-legend-title {
            margin-bottom: 10px;
            font-size: 12px;
            font-weight: 700;
            color: #0F172A;
        }

        .map-legend-item {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 7px;
        }

        .map-legend-dot {
            display: inline-block;
            flex-shrink: 0;
            width: 12px;
            height: 12px;
            border-radius: 50%;
        }

        .map-legend-dot.risk-high {
            background: #DC2626;
        }

        .map-legend-dot.risk-medium {
            background: #EAB308;
        }

        .map-legend-dot.risk-low {
            background: #16A34A;
        }

        .map-legend-dot.risk-unknown {
            background: #9CA3AF;
        }

        /* ========================================
                   MARKER DONAT DESA
                ======================================== */

        .village-donut-marker {
            background: transparent;
            border: none;
        }

        .village-donut {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 3px solid white;
            box-shadow: 0 3px 10px rgba(15, 23, 42, 0.25);
        }

        .village-donut-center {
            width: 25px;
            height: 25px;
            border-radius: 50%;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: 800;
            color: #1e293b;
        }

        @media (max-width: 640px) {
            .map-legend {
                right: 8px;
                bottom: 8px;
                min-width: 165px;
                padding: 10px 12px;
            }

            .leaflet-popup-content {
                width: 280px !important;
            }

            .desa-popup {
                width: 280px;
            }
        }
    </style>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://unpkg.com/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js"></script>

    <script>
        let posyanduData = @json($posyanduMap);

        window.geoJsonFeatures = @json($geoJsonFeatures);
        window.riskData = @json($riskData);

        let riskData = window.riskData;

        console.log('Data Posyandu:', posyanduData);
        console.table(posyanduData);

        const posyanduMarkers = [];

        const map = L.map('map').setView([-6.3276, 108.3247], 11);

        const villageCluster = L.layerGroup();

        const villageLayer = L.layerGroup();
        const posyanduLayer = L.layerGroup();

        const BATAS_ZOOM = 11;

        function aturTampilanMarker() {
            if (map.getZoom() <= BATAS_ZOOM) {
                if (map.hasLayer(posyanduLayer)) {
                    map.removeLayer(posyanduLayer);
                }

                if (!map.hasLayer(villageCluster)) {
                    map.addLayer(villageCluster);
                }
            } else {
                if (map.hasLayer(villageCluster)) {
                    map.removeLayer(villageCluster);
                }

                if (!map.hasLayer(posyanduLayer)) {
                    map.addLayer(posyanduLayer);
                }
            }
        }

        map.on('zoomend', aturTampilanMarker);

        window.addEventListener('sidebar:changed', function () {
            window.setTimeout(function () {
                map.invalidateSize({ pan: false });
            }, 50);
        });

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        /* ========================================
           WARNA RISIKO
        ======================================== */

        const warnaRisk = {
            rendah: '#16A34A',
            sedang: '#EAB308',
            tinggi: '#DC2626',
            'abu-abu': '#9CA3AF'
        };

        function getWarnaRisk(riskLevel) {
            return warnaRisk[riskLevel] || warnaRisk['abu-abu'];
        }

        /* ========================================
           MARKER DONAT DESA
        ======================================== */

        function buatDonutIcon(dataRisk) {
            const rendah = Number(dataRisk.count_rendah || 0);
            const sedang = Number(dataRisk.count_sedang || 0);
            const tinggi = Number(dataRisk.count_tinggi || 0);

            const total = rendah + sedang + tinggi;

            const persenRendah = total ? (rendah / total) * 100 : 0;
            const persenSedang = total ? (sedang / total) * 100 : 0;

            const background = total > 0
                ? `conic-gradient(
                            #16A34A 0% ${persenRendah}%,
                            #EAB308 ${persenRendah}% ${persenRendah + persenSedang}%,
                            #DC2626 ${persenRendah + persenSedang}% 100%
                        )`
                : '#9CA3AF';

            return L.divIcon({
                className: 'village-donut-marker',
                html: `
                            <div class="village-donut" style="background: ${background};">
                                <div class="village-donut-center">
                                    ${dataRisk.posyandu_count || 0}
                                </div>
                            </div>
                        `,
                iconSize: [48, 48],
                iconAnchor: [24, 24]
            });
        }

        function tambahMarkerDonutDesa(fitur, dataRisk) {
            if (!fitur || !dataRisk) return;

            if (Number(dataRisk.posyandu_count || 0) === 0) {
                return;
            }

            const batasWilayah = L.geoJSON(fitur).getBounds();

            if (!batasWilayah.isValid()) {
                return;
            }

            const titikTengah = batasWilayah.getCenter();

            const marker = L.marker(titikTengah, {
                icon: buatDonutIcon(dataRisk)
            });

            marker.bindPopup(`
                        <div class="desa-popup">
                            <div class="desa-popup-header">
                                <div class="desa-popup-title">
                                    <span class="popup-dot"></span>
                                    ${dataRisk.nama_desa || 'Nama Desa'}
                                </div>

                                <div class="desa-popup-location">
                                    Kecamatan ${dataRisk.kecamatan || '-'}
                                </div>
                            </div>

                            <div class="desa-popup-stats">
                                <div class="desa-stat-card">
                                    <div class="desa-stat-label">
                                        Jumlah Posyandu
                                    </div>

                                    <div class="desa-stat-value">
                                        ${dataRisk.posyandu_count || 0}
                                    </div>

                                    <div class="desa-stat-unit">
                                        Unit Posyandu
                                    </div>
                                </div>

                                <div class="desa-stat-card">
                                    <div class="desa-stat-label">
                                        Jumlah Anak
                                    </div>

                                    <div class="desa-stat-value">
                                        ${dataRisk.total_anak || 0}
                                    </div>

                                    <div class="desa-stat-unit">
                                        Anak Terdata
                                    </div>
                                </div>
                            </div>

                            <div class="desa-risk-section">
                                <div class="desa-risk-heading">
                                    Distribusi Risiko Anak
                                </div>

                                <div class="desa-risk-list">
                                    <div class="desa-risk-item">
                                        <span class="desa-risk-indicator risk-low"></span>
                                        <span class="desa-risk-name">Rendah</span>
                                        <strong class="desa-risk-value">
                                            ${dataRisk.count_rendah || 0}
                                        </strong>
                                    </div>

                                    <div class="desa-risk-item">
                                        <span class="desa-risk-indicator risk-medium"></span>
                                        <span class="desa-risk-name">Sedang</span>
                                        <strong class="desa-risk-value">
                                            ${dataRisk.count_sedang || 0}
                                        </strong>
                                    </div>

                                    <div class="desa-risk-item">
                                        <span class="desa-risk-indicator risk-high"></span>
                                        <span class="desa-risk-name">Tinggi</span>
                                        <strong class="desa-risk-value">
                                            ${dataRisk.count_tinggi || 0}
                                        </strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `, {
                closeButton: true,
                closeOnClick: false,
                autoClose: true,
                autoPan: true
            });

            villageCluster.addLayer(marker);
        }

        /* ========================================
           POLYGON RISIKO DESA
        ======================================== */

        function tambahPolygonRisk(fitur, dataRisk) {
            if (!dataRisk || !fitur) {
                return;
            }

            const warna = getWarnaRisk(dataRisk.risk_level);

            const popupContent = `
                        <div class="desa-popup">
                            <div class="desa-popup-header">
                                <div class="desa-popup-title">
                                    ${dataRisk.nama_desa || 'Unknown'}
                                </div>

                                <div class="desa-popup-location">
                                    Kecamatan ${dataRisk.kecamatan || '-'}
                                </div>
                            </div>

                            <div class="desa-popup-stats">
                                <div class="desa-stat-card">
                                    <div class="desa-stat-label">Anak Valid</div>
                                    <div class="desa-stat-value">
                                        ${dataRisk.total_anak_valid || 0}
                                    </div>
                                </div>

                                <div class="desa-stat-card">
                                    <div class="desa-stat-label">Risiko Rendah</div>
                                    <div class="desa-stat-value">
                                        ${dataRisk.count_rendah || 0}
                                    </div>
                                </div>

                                <div class="desa-stat-card">
                                    <div class="desa-stat-label">Risiko Sedang</div>
                                    <div class="desa-stat-value">
                                        ${dataRisk.count_sedang || 0}
                                    </div>
                                </div>

                                <div class="desa-stat-card">
                                    <div class="desa-stat-label">Risiko Tinggi</div>
                                    <div class="desa-stat-value">
                                        ${dataRisk.count_tinggi || 0}
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;

            if (window.desaPolygons && window.desaPolygons[fitur.id]) {
                map.removeLayer(window.desaPolygons[fitur.id]);
            }

            const polygon = L.geoJSON(fitur, {
                style: {
                    color: warna,
                    weight: 2,
                    fillColor: warna,
                    fillOpacity: 0.15
                }
            }).addTo(map);

            polygon.bindPopup(popupContent, {
                closeButton: true,
                closeOnClick: false,
                autoClose: true,
                autoPan: true
            });

            if (!window.desaPolygons) {
                window.desaPolygons = {};
            }

            window.desaPolygons[fitur.id] = polygon;
        }

        /* ========================================
           MEMUAT POLYGON DAN MARKER DESA
        ======================================== */

        if (window.riskData) {
            if (window.desaPolygons) {
                Object.values(window.desaPolygons).forEach(polygon => {
                    map.removeLayer(polygon);
                });
            }

            window.desaPolygons = {};

            window.geoJsonFeatures.forEach(fitur => {
                const dataRisk =
                    riskData[fitur.id] ||
                    riskData[fitur.properties.NAMOBJ] ||
                    null;

                if (dataRisk) {
                    tambahPolygonRisk(fitur, dataRisk);
                    tambahMarkerDonutDesa(fitur, dataRisk);
                }
            });
        }

        /* ========================================
           ICON MARKER POSYANDU
        ======================================== */

        const posyanduIcon = L.divIcon({
            className: 'custom-marker',
            html: `
                        <div class="marker-circle">
                            <svg
                                xmlns="http://www.w3.org/2000/svg"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="white"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                aria-hidden="true"
                            >
                                <path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0Z"/>
                                <circle cx="12" cy="10" r="3"/>
                            </svg>
                        </div>
                    `,
            iconSize: [40, 40],
            iconAnchor: [20, 20],
            popupAnchor: [0, -20]
        });

        /* ========================================
           MARKER DAN POPUP POSYANDU
        ======================================== */

        function tambahMarkerPosyandu(posyandu) {
            if (
                posyandu.latitude == null ||
                posyandu.longitude == null ||
                posyandu.latitude === '' ||
                posyandu.longitude === ''
            ) {
                return;
            }

            const marker = L.marker(
                [
                    parseFloat(posyandu.latitude),
                    parseFloat(posyandu.longitude)
                ],
                {
                    icon: posyanduIcon
                }
            );

            posyanduLayer.addLayer(marker);
            posyanduMarkers.push(marker);

            marker.bindTooltip(posyandu.nama_posyandu, {
                permanent: true,
                direction: 'bottom',
                offset: [0, 8],
                className: 'posyandu-label'
            });

            marker.bindPopup(`
                        <div class="posyandu-popup">
                            <div class="popup-title">
                                <span class="popup-dot"></span>
                                ${posyandu.nama_posyandu ?? '-'}
                            </div>

                            <div class="popup-location">
                                ${posyandu.desa_kelurahan ?? '-'},
                                Kec. ${posyandu.kecamatan ?? '-'}
                            </div>

                            <div class="popup-address">
                                <div class="popup-label">
                                    <svg
                                        width="12"
                                        height="12"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    >
                                        <path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"></path>
                                        <circle cx="12" cy="10" r="2.5"></circle>
                                    </svg>

                                    <span>ALAMAT POSYANDU</span>
                                </div>

                                <div class="popup-address-text">
                                    ${posyandu.alamat ?? '-'}
                                </div>
                            </div>

                            <div class="popup-balita">
                                <div class="popup-icon">
                                    <svg
                                        width="18"
                                        height="18"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    >
                                        <circle cx="12" cy="8" r="3"></circle>
                                        <path d="M5 20c0-3.3 3.1-6 7-6s7 2.7 7 6"></path>
                                    </svg>
                                </div>

                                <div>
                                    <div class="popup-small-label">
                                        Balita Terdaftar
                                    </div>

                                    <div class="popup-balita-number">
                                        ${posyandu.total_balita ?? 0} Balita
                                    </div>
                                </div>
                            </div>

                            <div class="popup-bidan">
                                <div class="popup-icon">
                                    <svg
                                        width="18"
                                        height="18"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    >
                                        <circle cx="12" cy="8" r="3"></circle>
                                        <path d="M5 20c0-3.3 3.1-6 7-6s7 2.7 7 6"></path>
                                    </svg>
                                </div>

                                <div>
                                    <div class="popup-small-label">
                                        Bidan Pendamping
                                    </div>

                                    <div class="popup-bidan-name">
                                        ${posyandu.bidan?.nama_bidan ?? 'Belum ditentukan'}
                                    </div>
                                </div>
                            </div>

                            <a
                                href="/superadmin/posyandu/${posyandu.id_posyandu}"
                                class="popup-detail-button"
                            >
                                Lihat detail Posyandu
                            </a>
                        </div>
                    `, {
                closeButton: true,
                closeOnClick: false,
                autoClose: true,
                autoPan: true
            });
        }

        posyanduData.forEach(posyandu => {
            tambahMarkerPosyandu(posyandu);
        });

        aturTampilanMarker();

        /* ========================================
           REFRESH DATA PETA
        ======================================== */

        async function refreshMap(options = {}) {
            const isSilent = options?.silent === true;
            const button = document.querySelector(
                'button[onclick="refreshMap()"]'
            );

            try {
                if (button) {
                    button.disabled = true;
                    button.textContent = 'Memperbarui...';
                }

                const response = await fetch(
                    @json(route('superadmin.peta.data')),
                    {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    }
                );

                if (!response.ok) {
                    throw new Error('Gagal mengambil data peta.');
                }

                const result = await response.json();

                if (!result.success) {
                    throw new Error('Data peta tidak tersedia.');
                }

                /* Hapus marker Posyandu lama */
                posyanduLayer.clearLayers();
                posyanduMarkers.length = 0;

                /* Perbarui data */
                posyanduData = result.posyanduData;
                riskData = result.riskData;
                window.riskData = result.riskData;

                /* Hapus polygon lama */
                if (window.desaPolygons) {
                    Object.values(window.desaPolygons).forEach(polygon => {
                        map.removeLayer(polygon);
                    });
                }

                window.desaPolygons = {};

                /* Hapus marker donut lama */
                villageCluster.clearLayers();

                /* Buat ulang polygon dan marker desa */
                if (window.geoJsonFeatures) {
                    window.geoJsonFeatures.forEach(fitur => {
                        const dataRisk =
                            riskData[fitur.id] ||
                            riskData[fitur.properties.NAMOBJ] ||
                            null;

                        if (dataRisk) {
                            tambahPolygonRisk(fitur, dataRisk);
                            tambahMarkerDonutDesa(fitur, dataRisk);
                        }
                    });
                }

                /* Buat ulang marker Posyandu */
                posyanduData.forEach(posyandu => {
                    tambahMarkerPosyandu(posyandu);
                });

                /* Terapkan ulang filter/tampilan yang sedang aktif */
                if (typeof aturTampilanMarker === 'function') {
                    aturTampilanMarker();
                }
                if (typeof window.filterPosyanduMap === 'function') {
                    window.filterPosyanduMap();
                }

                /* Perbarui waktu sinkronisasi */
                const timeElement = document.getElementById('lastMapSync');

                if (timeElement) {
                    timeElement.textContent = new Intl.DateTimeFormat('id-ID', {
                        day: '2-digit',
                        month: 'short',
                        year: 'numeric',
                        hour: '2-digit',
                        minute: '2-digit',
                        hour12: false,
                        timeZone: 'Asia/Jakarta'
                    }).format(new Date(result.last_updated));
                }

            } catch (error) {
                console.error('Gagal memperbarui peta:', error);
                if (!isSilent) {
                    alert('Gagal memperbarui peta. Silakan coba lagi.');
                }

            } finally {
                if (button) {
                    button.disabled = false;
                    button.textContent = 'Segarkan Peta';
                }
            }
        }

        /* Refresh otomatis setiap 30 detik (silent agar tidak spam alert) */
        setInterval(() => refreshMap({ silent: true }), 30000);
    </script>
@endsection