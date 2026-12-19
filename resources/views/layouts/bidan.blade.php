<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/jpeg" href="{{ asset('assets/ikon.jpeg') }}">
    <title>Posyandu-In | @yield('title', 'Dashboard')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                    },
                    colors: {
                        primary: '#155DFC',
                        softbg: '#F4F6FB',
                        line: '#E5E7EB',
                    },
                    boxShadow: {
                        card: '0 10px 30px rgba(0,0,0,.04)',
                    },
                    borderRadius: {
                        xl3: '24px',
                    }
                }
            }
        }
    </script>

    <style>
        body {
            font-family: "Plus Jakarta Sans", ui-sans-serif, system-ui, sans-serif;
            font-size: 14px;
            line-height: 1.6;
            color: #1E293B;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        ::-webkit-scrollbar {
            width: 7px;
            height: 7px;
        }

        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 10px;
        }

        #appShell {
            transition: gap 0.3s ease;
        }

        #sidebar {
            width: 18rem;
            flex-shrink: 0;
            transition: width 0.3s ease, padding 0.3s ease;
        }

        #sidebar .brand-name,
        #sidebar .nav-label,
        #sidebar .logout-label {
            transition: opacity 0.2s ease;
        }

        #sidebar .brand-mark {
            display: none;
        }

        #appShell.sidebar-collapsed #sidebar {
            width: 5.5rem;
            padding: 1rem;
        }

        #appShell.sidebar-collapsed #sidebar .brand-name,
        #appShell.sidebar-collapsed #sidebar .brand-mark {
            display: none !important;
        }

        #appShell.sidebar-collapsed #sidebar .nav-label,
        #appShell.sidebar-collapsed #sidebar .logout-label {
            display: none;
        }

        #appShell.sidebar-collapsed #sidebar>div:first-child {
            justify-content: center;
            margin-bottom: 2rem;
            min-height: 0;
        }

        #appShell.sidebar-collapsed #sidebar nav a {
            justify-content: center;
            padding-left: 0.75rem;
            padding-right: 0.75rem;
        }

        #appShell.sidebar-collapsed #sidebar .logout-button {
            justify-content: center;
            padding-left: 0.75rem;
            padding-right: 0.75rem;
        }

        #sidebar-toggle {
            flex-shrink: 0;
        }

        #appShell.sidebar-collapsed .sidebar-active-indicator {
            display: none;
        }

        #appShell.sidebar-collapsed #sidebar nav a:hover {
            color: #0A63D8;
            background-color: #EBF3FF;
        }

        #appShell.sidebar-collapsed #sidebar nav .group::before,
        #appShell.sidebar-collapsed #sidebar nav .group::after {
            display: none;
        }

        #appShell.sidebar-collapsed #sidebar .consultation-notification-badge {
            position: absolute;
            top: 0.5rem;
            right: 0.5rem;
            min-width: 0.5rem;
            width: 0.5rem;
            height: 0.5rem;
            padding: 0;
            font-size: 0;
        }

        /* Navbar floating mobile */
        #mobileNavbar {
            display: none;
        }

        .mobile-more-menu {
            position: absolute;
            right: 0;
            bottom: calc(100% + 12px);
            width: 190px;
            padding: 0.5rem;
            border: 1px solid #E5E7EB;
            border-radius: 18px;
            background: rgba(255, 255, 255, 0.97);
            box-shadow: 0 12px 35px rgba(15, 23, 42, 0.15);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            z-index: 10000;
        }

        .mobile-more-link {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            width: 100%;
            padding: 0.8rem;
            border-radius: 12px;
            color: #64748b;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            transition: background 0.2s ease;
        }

        .mobile-more-link:hover {
            background: #EBF3FF;
            color: #155DFC;
        }

        .mobile-more-link.logout {
            color: #DC6262;
        }

        .mobile-more-link.logout:hover {
            background: #FEF2F2;
            color: #DC2626;
        }

        .mobile-more-link svg {
            width: 18px;
            height: 18px;
            flex-shrink: 0;
        }

        @media (max-width: 768px) {
            #appShell {
                display: block;
                min-height: 100vh;
                padding: 0.75rem 0.75rem calc(5.75rem + env(safe-area-inset-bottom));
                background: #f3f4f9;
            }

            #sidebar {
                display: none !important;
            }

            #mobileNavbar {
                position: fixed;
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 0.2rem;
                top: auto;
                bottom: max(12px, env(safe-area-inset-bottom));
                left: 50%;
                transform: translateX(-50%);
                width: calc(100% - 24px);
                max-width: 460px;
                padding: 0.45rem;
                z-index: 9999;
                border: 1px solid rgba(255, 255, 255, 0.9);
                border-radius: 9999px;
                background: rgba(255, 255, 255, 0.88);
                backdrop-filter: blur(18px);
                -webkit-backdrop-filter: blur(18px);
                box-shadow:
                    0 12px 35px rgba(15, 23, 42, 0.12),
                    0 3px 10px rgba(15, 23, 42, 0.05);
            }

            .mobile-nav-item {
                position: relative;
                display: flex;
                flex: 1;
                min-width: 0;
                min-height: 58px;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                gap: 3px;
                padding: 0.4rem 0.15rem;
                border: 0;
                border-radius: 9999px;
                color: #8993a4;
                background: transparent;
                text-decoration: none;
                transition: all 0.2s ease;
                -webkit-tap-highlight-color: transparent;
                cursor: pointer;
                font-family: inherit;
            }

            .mobile-nav-item svg {
                width: 20px;
                height: 20px;
                flex-shrink: 0;
            }

            .mobile-nav-item span {
                max-width: 100%;
                overflow: hidden;
                font-size: 9px;
                line-height: 1.2;
                font-weight: 600;
                text-align: center;
                white-space: nowrap;
                text-overflow: ellipsis;
            }

            .mobile-nav-item.active {
                color: #ffffff;
                background: linear-gradient(135deg, #3983ff 0%, #155DFC 55%, #0A63D8 100%);
                box-shadow:
                    0 5px 14px rgba(21, 93, 252, 0.32),
                    inset 0 1px 1px rgba(255, 255, 255, 0.3);
            }

            .mobile-nav-item:not(.active):active {
                background: #EBF3FF;
                color: #155DFC;
            }

            .mobile-nav-badge {
                position: absolute;
                top: 4px;
                right: 7px;
                display: flex;
                align-items: center;
                justify-content: center;
                min-width: 15px;
                height: 15px;
                padding: 0 4px;
                border: 2px solid white;
                border-radius: 9999px;
                background: #EF4444;
                color: white;
                font-size: 8px;
                font-weight: 800;
                line-height: 1;
            }

            #mainContent {
                width: 100%;
                min-width: 0;
                min-height: calc(100vh - 6.5rem);
                padding: 1rem;
                border-radius: 1.25rem;
                overflow: visible;
            }
        }

        @media (max-width: 360px) {
            #mobileNavbar {
                gap: 0.1rem;
                padding: 0.35rem;
            }

            .mobile-nav-item {
                min-height: 54px;
                padding-left: 0.1rem;
                padding-right: 0.1rem;
            }

            .mobile-nav-item svg {
                width: 18px;
                height: 18px;
            }

            .mobile-nav-item span {
                font-size: 8px;
            }
        }
    </style>

    @stack('styles')
</head>

<body class="bg-softbg text-slate-800 font-sans">

    <!-- Navbar Floating Mobile -->
    <nav id="mobileNavbar" aria-label="Navigasi utama mobile">

        <!-- Dashboard -->
        <a href="{{ route('bidan.dashboard') }}"
            class="mobile-nav-item {{ request()->routeIs('bidan.dashboard') ? 'active' : '' }}"
            @if(request()->routeIs('bidan.dashboard')) aria-current="page" @endif>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" />
                <polyline points="9 22 9 12 15 12 15 22" />
            </svg>
            <span>Home</span>
        </a>

        <!-- Data Anak -->
        <a href="{{ route('bidan.anak.index') }}"
            class="mobile-nav-item {{ request()->routeIs('bidan.anak.*') ? 'active' : '' }}"
            @if(request()->routeIs('bidan.anak.*')) aria-current="page" @endif>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                <circle cx="10" cy="7" r="4" />
                <path d="M20 8v6" />
                <path d="M23 11h-6" />
            </svg>
            <span>Data Anak</span>
        </a>

        <!-- Konsultasi -->
        <a href="{{ route('bidan.konsultasi.index') }}"
            class="mobile-nav-item {{ request()->routeIs('bidan.konsultasi.*') ? 'active' : '' }}"
            @if(request()->routeIs('bidan.konsultasi.*')) aria-current="page" @endif>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 15a4 4 0 0 1-4 4H8l-5 3V7a4 4 0 0 1 4-4h10a4 4 0 0 1 4 4z" />
            </svg>

            <span>Konsultasi</span>

            @if(($jumlahNotifikasiKonsultasi ?? 0) > 0)
                <span class="mobile-nav-badge">
                    {{ $jumlahNotifikasiKonsultasi > 99 ? '99+' : $jumlahNotifikasiKonsultasi }}
                </span>
            @endif
        </a>

        <!-- Imunisasi -->
        <a href="{{ route('bidan.imunisasi.index') }}"
            class="mobile-nav-item {{ request()->routeIs('bidan.imunisasi.*') ? 'active' : '' }}"
            @if(request()->routeIs('bidan.imunisasi.*')) aria-current="page" @endif>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M10 2v7.5L4.5 19a2 2 0 0 0 1.7 3h11.6a2 2 0 0 0 1.7-3L14 9.5V2" />
                <path d="M8 2h8" />
                <path d="M8 14h8" />
            </svg>
            <span>Imunisasi</span>
        </a>

        <!-- Lainnya -->
        <div class="relative flex-1 min-w-0" id="mobileMoreWrapper">
            <button type="button" id="mobileMoreButton"
                class="mobile-nav-item w-full {{ request()->routeIs('bidan.laporan.*') ? 'active' : '' }}"
                aria-expanded="false" aria-controls="mobileMoreMenu">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="5" cy="12" r="1" />
                    <circle cx="12" cy="12" r="1" />
                    <circle cx="19" cy="12" r="1" />
                </svg>
                <span>Lainnya</span>
            </button>

            <div id="mobileMoreMenu" class="mobile-more-menu hidden">

                <!-- Laporan -->
                <a href="{{ route('bidan.laporan.index') }}"
                    class="mobile-more-link {{ request()->routeIs('bidan.laporan.*') ? 'bg-[#EBF3FF] text-[#155DFC]' : '' }}">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                        <path d="M14 2v6h6" />
                        <path d="M8 13h8" />
                        <path d="M8 17h8" />
                    </svg>
                    <span>Laporan</span>
                </a>

                <div class="my-1 border-t border-slate-100"></div>

                <!-- Logout -->
                <form action="{{ route('bidan.logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="mobile-more-link logout">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                            <polyline points="16 17 21 12 16 7" />
                            <line x1="21" x2="9" y1="12" y2="12" />
                        </svg>
                        <span>Logout</span>
                    </button>
                </form>
            </div>
        </div>

    </nav>

    <!-- Container Utama -->
    <div id="appShell" class="min-h-screen bg-[#f3f4f9] p-6 flex gap-6">

        <!-- Sidebar Desktop -->
        <aside id="sidebar"
            class="w-72 bg-white rounded-[2rem] shadow-xl shadow-slate-200/50 flex flex-col p-8 sticky top-6 h-[calc(100vh-3rem)] transition-all duration-300">

            <div class="flex items-center justify-between gap-2 mb-8">
                <h1 class="brand-name text-xl font-extrabold text-[#155DFC] tracking-tight">
                    Posyandu-In
                </h1>

                <span class="brand-mark items-center justify-center
                    w-10 h-10 rounded-xl bg-[#155DFC] text-white font-extrabold">
                    P
                </span>

                <button type="button" id="sidebar-toggle" aria-label="Perkecil sidebar" aria-expanded="true"
                    title="Perkecil sidebar" class="flex items-center justify-center w-9 h-9
                    rounded-xl text-slate-500 hover:bg-[#EBF3FF]
                    hover:text-[#155DFC] transition-colors">

                    <svg id="sidebar-toggle-icon" xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24"
                        fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round">
                        <rect x="3" y="3" width="18" height="18" rx="3" />
                        <path d="M9 3v18" />
                    </svg>
                </button>
            </div>

            <!-- Navigasi Desktop -->
            <nav class="flex-1 space-y-3">

                <!-- Dashboard -->
                <div class="relative group">
                    @if(request()->routeIs('bidan.dashboard'))
                        <div
                            class="sidebar-active-indicator absolute -left-8 top-1/2 -translate-y-1/2 w-2 h-10 bg-[#0A63D8] rounded-r-full">
                        </div>
                    @endif

                    <a href="{{ route('bidan.dashboard') }}"
                        class="flex items-center gap-4 px-6 py-4 rounded-2xl transition-all duration-300 {{ request()->routeIs('bidan.dashboard') ? 'bg-[#EBF3FF] text-[#0A63D8]' : 'text-slate-400 hover:bg-slate-50 hover:text-slate-600' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" />
                            <polyline points="9 22 9 12 15 12 15 22" />
                        </svg>
                        <span class="nav-label font-bold text-sm">Dashboard</span>
                    </a>
                </div>

                <!-- Data Anak -->
                <div class="relative group">
                    @if(request()->routeIs('bidan.anak.*'))
                        <div
                            class="sidebar-active-indicator absolute -left-8 top-1/2 -translate-y-1/2 w-2 h-10 bg-[#0A63D8] rounded-r-full">
                        </div>
                    @endif

                    <a href="{{ route('bidan.anak.index') }}"
                        class="flex items-center gap-4 px-6 py-4 rounded-2xl transition-all duration-300 {{ request()->routeIs('bidan.anak.*') ? 'bg-[#EBF3FF] text-[#0A63D8]' : 'text-slate-400 hover:bg-slate-50 hover:text-slate-600' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                            <circle cx="10" cy="7" r="4" />
                            <path d="M20 8v6" />
                            <path d="M23 11h-6" />
                        </svg>
                        <span class="nav-label font-bold text-sm">Data Anak</span>
                    </a>
                </div>

                <!-- Konsultasi -->
                <div class="relative group">
                    @if(request()->routeIs('bidan.konsultasi.*'))
                        <div
                            class="sidebar-active-indicator absolute -left-8 top-1/2 -translate-y-1/2 w-2 h-10 bg-[#0A63D8] rounded-r-full">
                        </div>
                    @endif

                    <a href="{{ route('bidan.konsultasi.index') }}"
                        class="flex items-center gap-4 px-6 py-4 rounded-2xl transition-all duration-300 {{ request()->routeIs('bidan.konsultasi.*') ? 'bg-[#EBF3FF] text-[#0A63D8]' : 'text-slate-400 hover:bg-slate-50 hover:text-slate-600' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 15a4 4 0 0 1-4 4H8l-5 3V7a4 4 0 0 1 4-4h10a4 4 0 0 1 4 4z" />
                        </svg>

                        <span class="nav-label font-bold text-sm">Konsultasi</span>

                        @if(($jumlahNotifikasiKonsultasi ?? 0) > 0)
                            <span
                                class="consultation-notification-badge ml-auto min-w-5 h-5 px-1.5 flex items-center justify-center rounded-full bg-red-500 text-white text-xs font-bold">
                                {{ $jumlahNotifikasiKonsultasi > 99 ? '99+' : $jumlahNotifikasiKonsultasi }}
                            </span>
                        @endif
                    </a>
                </div>

                <!-- Imunisasi -->
                <div class="relative group">
                    @if(request()->routeIs('bidan.imunisasi.*'))
                        <div
                            class="sidebar-active-indicator absolute -left-8 top-1/2 -translate-y-1/2 w-2 h-10 bg-[#0A63D8] rounded-r-full">
                        </div>
                    @endif

                    <a href="{{ route('bidan.imunisasi.index') }}"
                        class="flex items-center gap-4 px-6 py-4 rounded-2xl transition-all duration-300 {{ request()->routeIs('bidan.imunisasi.*') ? 'bg-[#EBF3FF] text-[#0A63D8]' : 'text-slate-400 hover:bg-slate-50 hover:text-slate-600' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M10 2v7.5L4.5 19a2 2 0 0 0 1.7 3h11.6a2 2 0 0 0 1.7-3L14 9.5V2" />
                            <path d="M8 2h8" />
                            <path d="M8 14h8" />
                        </svg>
                        <span class="nav-label font-bold text-sm">Imunisasi</span>
                    </a>
                </div>

                <!-- Laporan -->
                <div class="relative group">
                    @if(request()->routeIs('bidan.laporan.*'))
                        <div
                            class="sidebar-active-indicator absolute -left-8 top-1/2 -translate-y-1/2 w-2 h-10 bg-[#0A63D8] rounded-r-full">
                        </div>
                    @endif

                    <a href="{{ route('bidan.laporan.index') }}"
                        class="flex items-center gap-4 px-6 py-4 rounded-2xl transition-all duration-300 {{ request()->routeIs('bidan.laporan.*') ? 'bg-[#EBF3FF] text-[#0A63D8]' : 'text-slate-400 hover:bg-slate-50 hover:text-slate-600' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                            <path d="M14 2v6h6" />
                            <path d="M8 13h8" />
                            <path d="M8 17h8" />
                        </svg>
                        <span class="nav-label font-bold text-sm">Laporan</span>
                    </a>
                </div>

            </nav>

            <!-- Logout Desktop -->
            <div class="mt-auto border-t border-slate-50 pt-6">
                <form action="{{ route('bidan.logout') }}" method="POST">
                    @csrf
                    <button type="submit"
                        class="logout-button w-full flex items-center gap-4 px-6 py-4 text-slate-400 hover:text-red-500 transition-all duration-300 font-bold text-sm rounded-xl">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                            <polyline points="16 17 21 12 16 7" />
                            <line x1="21" x2="9" y1="12" y2="12" />
                        </svg>
                        <span class="logout-label">Logout</span>
                    </button>
                </form>
            </div>
        </aside>

        <!-- Konten Utama -->
        <main id="mainContent" class="flex-1 min-w-0 bg-white rounded-[2rem]
            shadow-sm border border-slate-100 p-8 overflow-y-auto">
            @yield('content')
        </main>

    </div>

    @stack('scripts')

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Toggle menu Lainnya pada mobile
            const moreButton = document.getElementById('mobileMoreButton');
            const moreMenu = document.getElementById('mobileMoreMenu');
            const moreWrapper = document.getElementById('mobileMoreWrapper');

            if (moreButton && moreMenu && moreWrapper) {
                function closeMoreMenu() {
                    moreMenu.classList.add('hidden');
                    moreButton.setAttribute('aria-expanded', 'false');
                }

                moreButton.addEventListener('click', function (event) {
                    event.stopPropagation();

                    const isOpen = !moreMenu.classList.contains('hidden');

                    if (isOpen) {
                        closeMoreMenu();
                    } else {
                        moreMenu.classList.remove('hidden');
                        moreButton.setAttribute('aria-expanded', 'true');
                    }
                });

                document.addEventListener('click', function (event) {
                    if (!moreWrapper.contains(event.target)) {
                        closeMoreMenu();
                    }
                });

                document.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape') {
                        closeMoreMenu();
                    }
                });
            }

            // Toggle sidebar desktop
            const appShell = document.getElementById('appShell');
            const toggleButton = document.getElementById('sidebar-toggle');
            const toggleIcon = document.getElementById('sidebar-toggle-icon');

            if (!appShell || !toggleButton || !toggleIcon) {
                return;
            }

            const storageKey = 'posyandu-bidan-sidebar';

            function setSidebarState(collapsed) {
                appShell.classList.toggle('sidebar-collapsed', collapsed);

                window.setTimeout(function () {
                    window.dispatchEvent(new Event('sidebar:changed'));
                }, 350);

                toggleButton.setAttribute('aria-expanded', String(!collapsed));
                toggleButton.setAttribute(
                    'aria-label',
                    collapsed ? 'Perbesar sidebar' : 'Perkecil sidebar'
                );
                toggleButton.setAttribute(
                    'title',
                    collapsed ? 'Perbesar sidebar' : 'Perkecil sidebar'
                );

                toggleIcon.innerHTML = collapsed
                    ? '<rect x="3" y="3" width="18" height="18" rx="3"/><path d="M15 3v18"/>'
                    : '<rect x="3" y="3" width="18" height="18" rx="3"/><path d="M9 3v18"/>';

                try {
                    localStorage.setItem(
                        storageKey,
                        collapsed ? 'collapsed' : 'expanded'
                    );
                } catch (error) {
                    // Sidebar tetap berfungsi jika penyimpanan tidak tersedia.
                }
            }

            let initiallyCollapsed = false;

            try {
                initiallyCollapsed =
                    localStorage.getItem(storageKey) === 'collapsed';
            } catch (error) {
                // Gunakan sidebar terbuka jika penyimpanan tidak tersedia.
            }

            setSidebarState(initiallyCollapsed);

            toggleButton.addEventListener('click', function () {
                const isCollapsed =
                    appShell.classList.contains('sidebar-collapsed');

                setSidebarState(!isCollapsed);
            });
        });
    </script>

</body>

</html>