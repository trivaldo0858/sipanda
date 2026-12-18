@extends('layouts.orang_tua')

@section('title', 'Profil Anak')

@php
    $namaAnak = filled($anak->nama_anak)
        ? mb_convert_case(trim($anak->nama_anak), MB_CASE_TITLE, 'UTF-8')
        : null;

    $inisialAnak = $namaAnak
        ? mb_substr($namaAnak, 0, 1, 'UTF-8')
        : '?';
@endphp

@push('styles')
    <style>
        /* =========================================
                                   PROFIL ANAK
                                ========================================= */

        .profil-page {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
            width: 100%;
            max-width: 56rem;
            margin: 0 auto;
        }

        /* Header halaman */

        .profil-header {
            padding: 0 0.25rem;
        }

        .profil-header h1 {
            margin: 0 0 0.5rem;
            font-size: clamp(1.5rem, 2.5vw, 1.875rem);
            font-weight: 700;
            letter-spacing: -0.035em;
            line-height: 1.3;
            color: #0F172A;
        }

        .profil-subtitle {
            margin: 0;
            max-width: 46rem;
            font-size: 0.9375rem;
            line-height: 1.6;
            color: #64748B;
        }

        /* =========================================
                                   SECTION HEADING DI LUAR KARTU
                                ========================================= */

        .profil-section {
            display: flex;
            flex-direction: column;
            gap: 0.85rem;
            min-width: 0;
        }

        .profil-section-title {
            display: flex;
            align-items: center;
            gap: 0.7rem;
            margin: 0;
            padding-left: 0.25rem;
            font-size: 1.1rem;
            font-weight: 700;
            line-height: 1.4;
            color: #0F172A;
        }

        .heading-accent {
            display: inline-block;
            width: 4px;
            height: 25px;
            flex-shrink: 0;
            border-radius: 999px;
            background: #155DFC;
        }

        .profil-section-title svg {
            width: 1.3rem;
            height: 1.3rem;
            flex-shrink: 0;
            color: #155DFC;
            stroke-width: 1.9;
        }

        /* =========================================
                                   KARTU
                                ========================================= */

        .profil-card {
            width: 100%;
            background: #FFFFFF;
            border: 1px solid #EDF2F7;
            border-radius: 1.5rem;
            padding: 1.75rem 2rem;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.035);
            transition: box-shadow 0.2s ease;
        }

        .profil-card:hover {
            box-shadow: 0 6px 20px rgba(15, 23, 42, 0.055);
        }

        /* =========================================
                                   IDENTITAS ANAK DAN FOTO
                                ========================================= */

        .identity-grid {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 1rem;
            padding: 0.25rem 0 0.5rem;
        }

        .avatar-frame {
            position: relative;
            width: 108px;
            height: 108px;
            flex-shrink: 0;
        }

        .avatar-circle {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #E8EEF8;
            border: 4px solid #F1F5F9;
            box-shadow: 0 5px 16px rgba(15, 23, 42, 0.09);
            font-size: 1.75rem;
            font-weight: 700;
            color: #64748B;
            text-transform: uppercase;
            user-select: none;
        }

        .avatar-circle.has-preview {
            border-color: #BFDBFE;
            box-shadow: 0 5px 16px rgba(21, 93, 252, 0.15);
        }

        .avatar-circle img {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .avatar-name {
            margin: 0;
            font-size: 1.125rem;
            font-weight: 700;
            line-height: 1.4;
            color: #0F172A;
            text-align: center;
            overflow-wrap: anywhere;
        }

        .photo-actions {
            display: flex;
            justify-content: center;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
            margin-top: 0.25rem;
        }

        .btn-photo {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.55rem;
            min-height: 44px;
            padding: 0.65rem 1.25rem;
            border-radius: 0.875rem;
            border: 1.5px solid #155DFC;
            background: #FFFFFF;
            color: #155DFC;
            font-family: inherit;
            font-size: 0.875rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .btn-photo:hover {
            background: #EBF3FF;
            border-color: #0A63D8;
            color: #0A63D8;
        }

        .btn-photo:focus-visible {
            outline: 3px solid rgba(21, 93, 252, 0.2);
            outline-offset: 3px;
        }

        .btn-photo svg {
            width: 1.1rem;
            height: 1.1rem;
            flex-shrink: 0;
        }

        .btn-photo--danger {
            border-color: #FECACA;
            color: #DC2626;
        }

        .btn-photo--danger:hover {
            background: #FEF2F2;
            border-color: #FCA5A5;
            color: #B91C1C;
        }

        .profile-note {
            margin: 0.15rem 0 0;
            font-size: 0.75rem;
            line-height: 1.5;
            color: #94A3B8;
            text-align: center;
        }

        /* =========================================
                                   INFORMASI ANAK DAN ORANG TUA
                                ========================================= */

        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            column-gap: 2rem;
            row-gap: 1.5rem;
        }

        .info-item {
            display: flex;
            flex-direction: column;
            gap: 0.4rem;
            min-width: 0;
        }

        .info-item .label {
            font-size: 0.775rem;
            font-weight: 600;
            letter-spacing: 0.035em;
            text-transform: uppercase;
            color: #94A3B8;
        }

        .info-item .value {
            font-size: 0.95rem;
            font-weight: 600;
            line-height: 1.55;
            color: #0F172A;
            overflow-wrap: anywhere;
        }

        /* =========================================
                                   INFORMASI POSYANDU
                                ========================================= */

        .posyandu-details {
            display: flex;
            flex-direction: column;
        }

        .posyandu-detail-row {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 1.5rem;
            padding: 0.9rem 0;
            border-top: 1px solid #F1F5F9;
            font-size: 0.9rem;
            line-height: 1.6;
        }

        .posyandu-detail-row .detail-label {
            flex: 0 0 35%;
            color: #64748B;
        }

        .posyandu-detail-row .detail-value {
            flex: 1;
            text-align: right;
            font-weight: 500;
            color: #334155;
            overflow-wrap: anywhere;
        }

        /* =========================================
                                   PESAN FOTO (Berhasil/Gagal)
                                ========================================= */

        .photo-message {
            margin: 0.5rem 0 0;
            text-align: center;
            font-size: 0.8125rem;
            font-weight: 500;
            line-height: 1.5;
            color: #64748B;
        }

        .photo-message[hidden] {
            display: none;
        }

        .photo-message--flash {
            margin: 0 0 1.5rem;
            padding: 0.5rem 0.75rem;
            border: 1px solid rgba(130, 147, 168, 0.25);
            border-radius: 0.75rem;
            background: #F8FAFC;
        }

        .photo-message.is-success {
            color: #16A34A;
            border-color: rgba(22, 163, 74, 0.25);
            background: #F0FDF4;
        }

        .photo-message.is-error {
            color: #DC2626;
            border-color: rgba(220, 38, 38, 0.25);
            background: #FEF2F2;
        }

        /* =========================================
                                   RESPONSIVE
                                ========================================= */

        @media (max-width: 767px) {
            .profil-page {
                gap: 1.25rem;
            }

            .profil-header {
                padding: 0 0.125rem;
            }

            .profil-header h1 {
                font-size: 1.5rem;
            }

            .profil-subtitle {
                font-size: 0.875rem;
            }

            .profil-section {
                gap: 0.7rem;
            }

            .profil-section-title {
                font-size: 1.025rem;
                gap: 0.6rem;
            }

            .heading-accent {
                height: 23px;
            }

            .profil-card {
                padding: 1.25rem 1.125rem;
                border-radius: 1.25rem;
            }

            .avatar-frame {
                width: 96px;
                height: 96px;
            }

            .avatar-circle {
                font-size: 1.5rem;
            }

            .photo-actions {
                gap: 0.75rem;
                width: 100%;
            }

            .btn-photo {
                padding: 0.65rem 1rem;
                font-size: 0.825rem;
            }

            .info-grid {
                grid-template-columns: 1fr;
                row-gap: 1.125rem;
            }

            .info-item .value {
                font-size: 0.9rem;
            }

            .posyandu-detail-row {
                flex-direction: column;
                gap: 0.25rem;
                padding: 0.75rem 0;
                font-size: 0.875rem;
            }

            .posyandu-detail-row .detail-label {
                flex-basis: auto;
                font-size: 0.8rem;
            }

            .posyandu-detail-row .detail-value {
                text-align: left;
            }
        }

        @media (max-width: 380px) {
            .photo-actions {
                flex-direction: column;
                align-items: stretch;
            }

            .btn-photo {
                width: 100%;
            }
        }
    </style>
@endpush

@section('content')
    <div class="profil-page">

        {{-- Notifikasi server (flash dari penyimpanan/penghapusan foto) --}}
        @if (session('success'))
            <div class="photo-message photo-message--flash is-success" role="alert">{{ session('success') }}</div>
        @elseif (session('error'))
            <div class="photo-message photo-message--flash is-error" role="alert">{{ session('error') }}</div>
        @endif

        {{-- Header Halaman --}}
        <section class="profil-header">
            <h1>Profil Anak</h1>
            <p class="profil-subtitle">
                Informasi identitas dan data diri anak yang terdaftar di Posyandu.
            </p>
        </section>

        {{-- =====================================
        IDENTITAS ANAK
        ====================================== --}}
        <section class="profil-section">

            {{-- Heading di luar frame --}}
            <h2 class="profil-section-title">
                <span class="heading-accent"></span>

                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="8" r="4" />
                    <path d="M5 21v-2a7 7 0 0 1 14 0v2" />
                </svg>

                Identitas Anak
            </h2>

            <div class="profil-card">
                <div class="identity-grid">

                    <div class="avatar-frame">
                        <div id="profileAvatar" class="avatar-circle {{ $fotoUrl ? 'has-preview' : '' }}">
                            @if ($fotoUrl)
                                <img id="profileAvatarImg" src="{{ $fotoUrl }}" alt="Foto profil anak">
                            @else
                                <span id="avatarInitial">{{ $inisialAnak }}</span>
                            @endif
                        </div>
                    </div>

                    <h3 class="avatar-name">
                        {{ $namaAnak ?? 'Data belum tersedia' }}
                    </h3>

                    <div class="photo-actions">
                        <input type="file" id="profilePhotoInput" accept="image/jpeg,image/png" hidden>

                        <button type="button" class="btn-photo" id="btnGantiFoto">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 16V4" />
                                <path d="m7 9 5-5 5 5" />
                                <path d="M5 20h14" />
                            </svg>
                            Ganti Foto
                        </button>

                        <button type="button" class="btn-photo btn-photo--danger" id="btnHapusFoto">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M3 6h18" />
                                <path d="M8 6V4h8v2" />
                                <path d="m19 6-1 14H6L5 6" />
                                <path d="M10 11v5" />
                                <path d="M14 11v5" />
                            </svg>
                            Hapus Foto
                        </button>
                    </div>

                    <div id="profilPhotoMessage" class="photo-message" hidden aria-live="polite"></div>

                    <p class="profile-note">
                        Format JPG atau PNG. Ukuran maksimal 2 MB.
                        Foto disimpan di Posyandu-In dan tetap tampil setelah
                        halaman dimuat ulang.
                    </p>
                </div>
            </div>
        </section>

        {{-- =====================================
        INFORMASI ANAK
        ====================================== --}}
        <section class="profil-section">

            <h2 class="profil-section-title">
                <span class="heading-accent"></span>

                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="4" y="4" width="16" height="18" rx="2" />
                    <path d="M9 4.5h6" />
                    <path d="M8 10h8" />
                    <path d="M8 14h8" />
                    <path d="M8 18h5" />
                </svg>

                Informasi Anak
            </h2>

            <div class="profil-card">
                <div class="info-grid">

                    <div class="info-item">
                        <span class="label">Nama Lengkap</span>
                        <span class="value">{{ $namaAnak ?? '–' }}</span>
                    </div>

                    <div class="info-item">
                        <span class="label">NIK Anak</span>
                        <span class="value">{{ $anak->nik_anak ?? '–' }}</span>
                    </div>

                    <div class="info-item">
                        <span class="label">Tanggal Lahir</span>
                        <span class="value">
                            {{ $anak->tgl_lahir?->format('d-m-Y') ?? '–' }}
                        </span>
                    </div>

                    <div class="info-item">
                        <span class="label">Umur</span>
                        <span class="value">{{ $anak->umur_format ?? '–' }}</span>
                    </div>

                    <div class="info-item">
                        <span class="label">Jenis Kelamin</span>
                        <span class="value">
                            {{ $anak->jenis_kelamin_label ?? '–' }}
                        </span>
                    </div>
                    <div class="info-item">
                        <span class="label">Alamat</span>
                        <span class="value">
                            {{ $anak->alamat ?: 'Belum diisi' }}
                        </span>
                    </div>
                </div>
            </div>
        </section>

        {{-- =====================================
        INFORMASI ORANG TUA
        ====================================== --}}
        <section class="profil-section">

            <h2 class="profil-section-title">
                <span class="heading-accent"></span>

                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                    <circle cx="10" cy="7" r="4" />
                    <path d="M20 21v-2a4 4 0 0 0-3-3.87" />
                    <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                </svg>

                Informasi Orang Tua
            </h2>

            <div class="profil-card">
                <div class="info-grid">

                    <div class="info-item">
                        <span class="label">Nama Ayah</span>
                        <span class="value">{{ $anak->nama_ayah ?: 'Belum diisi' }}</span>
                    </div>

                    <div class="info-item">
                        <span class="label">Nama Ibu</span>
                        <span class="value">{{ $anak->nama_ibu ?: 'Belum diisi' }}</span>
                    </div>

                </div>
            </div>
        </section>

        {{-- =====================================
        INFORMASI POSYANDU
        ====================================== --}}
        <section class="profil-section">

            <h2 class="profil-section-title">
                <span class="heading-accent"></span>

                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 21h18" />
                    <path d="M5 21V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16" />
                    <path d="M9 7h6" />
                    <path d="M12 4v6" />
                    <path d="M9 15h.01" />
                    <path d="M15 15h.01" />
                    <path d="M9 18h.01" />
                    <path d="M15 18h.01" />
                </svg>

                Informasi Posyandu
            </h2>

            <div class="profil-card">
                <div class="posyandu-details">

                    <div class="posyandu-detail-row">
                        <span class="detail-label">Nama Posyandu</span>
                        <span class="detail-value">
                            {{ $anak->posyandu?->nama_posyandu ?? '–' }}
                        </span>
                    </div>

                    @if (!empty($anak->posyandu?->kecamatan))
                        <div class="posyandu-detail-row">
                            <span class="detail-label">Kecamatan</span>
                            <span class="detail-value">
                                {{ $anak->posyandu->kecamatan }}
                            </span>
                        </div>
                    @endif

                    @if (!empty($anak->posyandu?->desa_kelurahan))
                        <div class="posyandu-detail-row">
                            <span class="detail-label">Desa / Kelurahan</span>
                            <span class="detail-value">
                                {{ $anak->posyandu->desa_kelurahan }}
                            </span>
                        </div>
                    @endif

                    @if (!empty($anak->posyandu?->kabupaten_kota))
                        <div class="posyandu-detail-row">
                            <span class="detail-label">Kabupaten / Kota</span>
                            <span class="detail-value">
                                {{ $anak->posyandu->kabupaten_kota }}
                            </span>
                        </div>
                    @endif

                    @if (!empty($anak->posyandu?->alamat))
                        <div class="posyandu-detail-row">
                            <span class="detail-label">Alamat</span>
                            <span class="detail-value">
                                {{ $anak->posyandu->alamat }}
                            </span>
                        </div>
                    @endif

                </div>
            </div>
        </section>

    </div>

    {{-- =====================================
    PROSES FOTO: preview, upload, ganti, hapus
    ====================================== --}}
    @push('scripts')
        <script>
            (function () {
                const avatar = document.getElementById('profileAvatar');
                const initial = document.getElementById('avatarInitial');
                const fileInput = document.getElementById('profilePhotoInput');
                const btnGanti = document.getElementById('btnGantiFoto');
                const btnHapus = document.getElementById('btnHapusFoto');
                const messageEl = document.getElementById('profilPhotoMessage');

                if (!avatar || !fileInput || !btnGanti || !btnHapus) {
                    return;
                }

                const csrfToken = (document
                    .querySelector('meta[name="csrf-token"]') || {})
                    .content || '';

                function showMessage(text, type) {
                    messageEl.textContent = text;
                    messageEl.classList.toggle('is-success', type === 'success');
                    messageEl.classList.toggle('is-error', type === 'error');
                    messageEl.hidden = !text;
                }

                function hideInitial() {
                    if (initial) {
                        initial.style.display = 'none';
                    }
                }

                function showInitial() {
                    if (initial) {
                        initial.style.display = '';
                    }
                }

                function renderPreview(dataUrl) {
                    const img = avatar.querySelector('img');
                    const target = img || document.createElement('img');
                    target.src = dataUrl;
                    target.alt = 'Foto profil anak';
                    hideInitial();
                    if (!img) {
                        avatar.appendChild(target);
                    }
                    avatar.classList.add('has-preview');
                }

                function setStoredAvatar(url) {
                    const img = avatar.querySelector('img');

                    if (img) {
                        img.src = url;
                    } else {
                        renderPreview(url);
                    }

                    avatar.classList.add('has-preview');
                }

                function resetAvatar() {
                    const img = avatar.querySelector('img');

                    if (img) {
                        img.remove();
                    }

                    avatar.classList.remove('has-preview');
                    showInitial();
                    fileInput.value = '';
                }

                btnGanti.addEventListener('click', function () {
                    fileInput.click();
                });

                btnHapus.addEventListener('click', async function () {
                    if (!window.confirm('Hapus foto profil anak ini?')) {
                        return;
                    }

                    try {
                        const res = await fetch(
                            '{{ route('orang-tua.profil.foto.destroy') }}',
                            {
                                method: 'POST',
                                headers: {
                                    'X-CSRF-Token': csrfToken,
                                    'X-Requested-With': 'XMLHttpRequest',
                                    Accept: 'application/json'
                                }
                            }
                        );
                        const data = await res.json().catch(function () {
                            return {};
                        });

                        if (!res.ok) {
                            showMessage(
                                data.message || 'Gagal menghapus foto. Silakan coba lagi.',
                                'error'
                            );
                            return;
                        }

                        showMessage(
                            data.message || 'Foto anak berhasil dihapus.',
                            'success'
                        );
                        resetAvatar();
                    } catch (error) {
                        showMessage(
                            'Gagal menghapus foto. Silakan coba lagi.',
                            'error'
                        );
                    }
                });

                fileInput.addEventListener('change', async function () {
                    const file = fileInput.files && fileInput.files[0];

                    if (!file) {
                        return;
                    }

                    const allowedTypes = [
                        'image/jpeg',
                        'image/png'
                    ];

                    if (!allowedTypes.includes(file.type)) {
                        showMessage(
                            'Format foto harus JPG, JPEG, atau PNG.',
                            'error'
                        );
                        fileInput.value = '';
                        return;
                    }

                    if (file.size === 0) {
                        showMessage('File foto kosong.', 'error');
                        fileInput.value = '';
                        return;
                    }

                    if (file.size > 2 * 1024 * 1024) {
                        showMessage('Ukuran foto maksimal 2 MB.', 'error');
                        fileInput.value = '';
                        return;
                    }

                    // Preview sebelum foto disimpan.
                    const reader = new FileReader();

                    reader.onload = function (event) {
                        renderPreview(event.target.result);
                    };

                    reader.onerror = function () {
                        showMessage(
                            'Foto gagal dibaca. Silakan pilih foto lain.',
                            'error'
                        );
                    };

                    reader.readAsDataURL(file);

                    // Simpan foto melalui API.
                    const formData = new FormData();
                    formData.append('foto', file);

                    try {
                        const res = await fetch(
                            '{{ route('orang-tua.profil.foto.store') }}',
                            {
                                method: 'POST',
                                headers: {
                                    'X-CSRF-Token': csrfToken,
                                    'X-Requested-With': 'XMLHttpRequest',
                                    Accept: 'application/json'
                                },
                                body: formData
                            }
                        );
                        const data = await res.json().catch(function () {
                            return {};
                        });

                        if (!res.ok) {
                            const firstError = data.errors && data.errors.foto
                                ? data.errors.foto[0]
                                : null;

                            showMessage(
                                firstError || data.message ||
                                'Gagal menyimpan foto. Silakan coba lagi.',
                                'error'
                            );
                            return;
                        }

                        showMessage(
                            data.message || 'Foto anak berhasil disimpan.',
                            'success'
                        );

                        if (data.foto_url) {
                            setStoredAvatar(data.foto_url);
                        }
                    } catch (error) {
                        showMessage(
                            'Gagal menyimpan foto. Silakan coba lagi.',
                            'error'
                        );
                    } finally {
                        fileInput.value = '';
                    }
                });
            })();
        </script>
    @endpush
@endsection