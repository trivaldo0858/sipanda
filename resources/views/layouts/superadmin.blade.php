<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/jpeg" href="{{ asset('assets/ikon.jpeg') }}">
    <title>Posyandu-In | @yield('title', 'Dashboard')</title>

    {{-- 1. Import Font Plus Jakarta Sans secara Lengkap --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- 3. CSS Global untuk Halus & Scrollbar --}}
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


        /* Sidebar yang dapat diperkecil */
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

        /* Tampilan sidebar saat minimize */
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

        /* Floating Navbar Mobile */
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
                box-shadow: 0 12px 35px rgba(15, 23, 42, 0.12), 0 3px 10px rgba(15, 23, 42, 0.05);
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
                color: #fff;
                background: linear-gradient(135deg, #3983ff 0%, #155DFC 55%, #0A63D8 100%);
                box-shadow: 0 5px 14px rgba(21, 93, 252, 0.32), inset 0 1px 1px rgba(255, 255, 255, 0.3);
            }

            .mobile-nav-item:not(.active):active {
                background: #EBF3FF;
                color: #155DFC;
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
        /* Hilangkan garis indikator ketika sidebar minimize */
        #appShell.sidebar-collapsed .sidebar-active-indicator {
            display: none;
        }

        /* Warna ikon ketika menu di-hover pada sidebar minimize */
        #appShell.sidebar-collapsed #sidebar nav a:hover {
            color: #0A63D8;
            background-color: #EBF3FF;
        }

        /* Jangan tampilkan garis atau dekorasi tambahan pada hover */
        #appShell.sidebar-collapsed #sidebar nav .group::before,
        #appShell.sidebar-collapsed #sidebar nav .group::after {
            display: none;
        }
    </style>
    @stack('styles')
</head>

<body class="bg-softbg text-slate-800 font-sans">

    <!-- Container Utama (Sidebar & Content) -->
    <div id="appShell" class="min-h-screen bg-[#f3f4f9] p-6 flex gap-6">

        <!-- Sidebar Modern Modern Minimalis -->
        <aside id="sidebar"
            class="w-72 bg-white rounded-[2rem] shadow-xl shadow-slate-200/50 flex flex-col p-8 sticky top-6 h-[calc(100vh-3rem)] transition-all duration-300">

            {{-- Brand Section --}}
            <div class="flex items-center justify-between gap-2 mb-8">
                <h1 class="brand-name text-xl font-extrabold text-[#155DFC] tracking-tight">
                    Posyandu-In
                </h1>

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


            {{-- Navigasi Menu --}}
            <nav class="flex-1 space-y-3">

                <!-- Dashboard -->
                <div class="relative group">
                    {{-- Indikator Aktif (Garis Pink di mockup) --}}
                    @if(request()->routeIs('superadmin.dashboard'))
                        <div
                            class="sidebar-active-indicator absolute -left-8 top-1/2
                                                                                -translate-y-1/2 w-2 h-10 bg-[#0A63D8] rounded-r-full">
                        </div>
                    @endif

                    <a href="{{ route('superadmin.dashboard') }}"
                        class="flex items-center gap-4 px-6 py-4 rounded-2xl transition-all duration-300 {{ request()->routeIs('superadmin.dashboard') ? 'bg-[#EBF3FF] text-[#0A63D8]' : 'text-slate-400 hover:bg-slate-50 hover:text-slate-600' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" />
                            <polyline points="9 22 9 12 15 12 15 22" />
                        </svg>
                        <span class="nav-label font-bold text-sm">Dashboard</span>
                    </a>
                </div>

                <!-- Posyandu -->
                <div class="relative group">
                    @if(request()->routeIs('superadmin.posyandu.*'))
                        <div
                            class="sidebar-active-indicator absolute -left-8 top-1/2
                                                                            -translate-y-1/2 w-2 h-10 bg-[#0A63D8] rounded-r-full">
                        </div>
                    @endif
                    <a href="{{ route('superadmin.posyandu.index') }}"
                        class="flex items-center gap-4 px-6 py-4 rounded-2xl transition-all duration-300 {{ request()->routeIs('superadmin.posyandu.*') ? 'bg-[#EBF3FF] text-[#0A63D8]' : 'text-slate-400 hover:bg-slate-50 hover:text-slate-600' }}">

                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <!-- Bentuk gedung layanan kesehatan -->
                            <path d="M3 21h18" />
                            <path d="M5 21V7l7-4 7 4v14" />
                            <!-- Pintu dan jendela -->
                            <path d="M9 21v-4h6v4" />
                            <path d="M8 10h2" />
                            <path d="M14 10h2" />
                            <path d="M8 13h2" />
                            <path d="M14 13h2" />
                            <!-- Tanda plus medis -->
                            <path d="M12 5v4" />
                            <path d="M10 7h4" />
                        </svg>

                        <span class="nav-label font-bold text-sm">Posyandu</span>
                    </a>
                </div>

                <!-- Pengguna -->
                <div class="relative group">
                    @if(request()->routeIs('superadmin.pengguna.*'))
                        <div
                            class="sidebar-active-indicator absolute -left-8 top-1/2
                                                                        -translate-y-1/2 w-2 h-10 bg-[#0A63D8] rounded-r-full">
                        </div>
                    @endif

                    <a href="{{ route('superadmin.pengguna.index') }}"
                        class="flex items-center gap-4 px-6 py-4 rounded-2xl transition-all duration-300 {{ request()->routeIs('superadmin.pengguna.*') ? 'bg-[#EBF3FF] text-[#0A63D8]' : 'text-slate-400 hover:bg-slate-50 hover:text-slate-600' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                            <circle cx="9" cy="7" r="4" />
                            <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                            <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                        </svg>
                        <span class="nav-label font-bold text-sm">Pengguna</span>
                    </a>
                </div>

                <!-- Jadwal Pelayanan Bidan -->
                <div class="relative group">
                    @if(request()->routeIs('superadmin.jadwal-pelayanan.*'))
                        <div
                            class="sidebar-active-indicator absolute -left-8 top-1/2 -translate-y-1/2 w-2 h-10 bg-[#0A63D8] rounded-r-full">
                        </div>
                    @endif
                    <a href="{{ route('superadmin.jadwal-pelayanan.index') }}"
                        class="flex items-center gap-4 px-6 py-4 rounded-2xl transition-all duration-300 {{ request()->routeIs('superadmin.jadwal-pelayanan.*') ? 'bg-[#EBF3FF] text-[#0A63D8]' : 'text-slate-400 hover:bg-slate-50 hover:text-slate-600' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="4" width="18" height="18" rx="2" />
                            <path d="M16 2v4M8 2v4M3 10h18" />
                            <path d="M12 14h4" />
                        </svg>
                        <span class="nav-label font-bold text-sm">Jadwal Pelayanan</span>
                    </a>
                </div>

                <!-- Laporan Global -->
                <div class="relative group">
                    @if(request()->routeIs('superadmin.laporan.*'))
                        <div
                            class="sidebar-active-indicator absolute -left-8 top-1/2 -translate-y-1/2 w-2 h-10 bg-[#0A63D8] rounded-r-full">
                        </div>
                    @endif
                    <a href="{{ route('superadmin.laporan.index') }}"
                        class="flex items-center gap-4 px-6 py-4 rounded-2xl transition-all duration-300 {{ request()->routeIs('superadmin.laporan.*') ? 'bg-[#EBF3FF] text-[#0A63D8]' : 'text-slate-400 hover:bg-slate-50 hover:text-slate-600' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                            aria-hidden="true">
                            <path d="M8 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-3" />
                            <path d="M17 3h4v4" />
                            <path d="m21 3-9 9" />
                            <path d="M7 15v2M11 12v5M15 10v7" />
                        </svg>
                        <span class="nav-label font-bold text-sm">Laporan Global</span>
                    </a>
                </div>

            </nav>

            {{-- Logout Section --}}
            <div class="pt-6 mt-6 border-t border-slate-50">
                <form action="{{ route('superadmin.logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="logout-button w-full flex items-center gap-4 px-6 py-4
        text-slate-400 hover:text-red-500 transition-all duration-300
        font-bold text-sm rounded-xl">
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

    {{-- Floating Bottom Navbar Mobile --}}
    <nav id="mobileNavbar" aria-label="Navigasi Super Admin">
        <a href="{{ route('superadmin.dashboard') }}"
            class="mobile-nav-item {{ request()->routeIs('superadmin.dashboard') ? 'active' : '' }}"
            aria-label="Dashboard">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" />
                <polyline points="9 22 9 12 15 12 15 22" />
            </svg>
            <span>Dashboard</span>
        </a>

        <a href="{{ route('superadmin.posyandu.index') }}"
            class="mobile-nav-item {{ request()->routeIs('superadmin.posyandu.*') ? 'active' : '' }}"
            aria-label="Posyandu">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 21h18" />
                <path d="M5 21V7l7-4 7 4v14" />
                <path d="M9 21v-4h6v4" />
                <path d="M8 10h2M14 10h2M8 13h2M14 13h2" />
                <path d="M12 5v4M10 7h4" />
            </svg>
            <span>Posyandu</span>
        </a>

        <a href="{{ route('superadmin.pengguna.index') }}"
            class="mobile-nav-item {{ request()->routeIs('superadmin.pengguna.*') ? 'active' : '' }}"
            aria-label="Pengguna">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                <circle cx="9" cy="7" r="4" />
                <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                <path d="M16 3.13a4 4 0 0 1 0 7.75" />
            </svg>
            <span>Pengguna</span>
        </a>

        <a href="{{ route('superadmin.jadwal-pelayanan.index') }}"
            class="mobile-nav-item {{ request()->routeIs('superadmin.jadwal-pelayanan.*') ? 'active' : '' }}"
            aria-label="Jadwal">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="4" width="18" height="18" rx="2" />
                <path d="M16 2v4M8 2v4M3 10h18" />
                <path d="M12 14h4" />
            </svg>
            <span>Jadwal</span>
        </a>

        <div class="relative flex-1 min-w-0" id="mobileMoreWrapper">
            <button type="button" id="mobileMoreButton"
                class="mobile-nav-item w-full {{ request()->routeIs('superadmin.laporan.*') ? 'active' : '' }}"
                aria-expanded="false" aria-haspopup="true" aria-label="Menu lainnya">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="5" cy="12" r="1" />
                    <circle cx="12" cy="12" r="1" />
                    <circle cx="19" cy="12" r="1" />
                </svg>
                <span>Lainnya</span>
            </button>

            <div id="mobileMoreMenu" class="mobile-more-menu hidden">
                <a href="{{ route('superadmin.laporan.index') }}"
                    class="mobile-more-link {{ request()->routeIs('superadmin.laporan.*') ? 'text-[#155DFC] bg-[#EBF3FF]' : '' }}">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                        <path d="M14 2v6h6M8 13h8M8 17h8" />
                    </svg>
                    <span>Laporan Global</span>
                </a>

                <div class="my-2 border-t border-slate-100"></div>

                <form action="{{ route('superadmin.logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="mobile-more-link logout">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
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
    @stack('scripts')

    <script>
        document.addEventListener('DOMContentLoaded', function () {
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

            const appShell = document.getElementById('appShell');
            const toggleButton = document.getElementById('sidebar-toggle');
            const toggleIcon = document.getElementById('sidebar-toggle-icon');

            if (!appShell || !toggleButton || !toggleIcon) {
                return;
            }

            const storageKey = 'posyandu-superadmin-sidebar';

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