
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/jpeg" href="{{ asset('assets/ikon.jpeg') }}">

    <title>Posyandu-In | @yield('title', 'Posyandu')</title>

    {{-- Font --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">

    {{-- Ikon --}}
    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    {{-- Tailwind CSS --}}
    <script src="https://cdn.tailwindcss.com"></script>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: [
                            '"Plus Jakarta Sans"',
                            'ui-sans-serif',
                            'system-ui',
                            'sans-serif'
                        ],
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
                    },
                },
            },
        };
    </script>

    {{-- Gaya global dan sidebar --}}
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
            background: #CBD5E1;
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
        #sidebar .logout-label,
        #sidebar .unit-info {
            transition: opacity 0.2s ease;
        }

        #sidebar .brand-mark {
            display: none;
        }

        /* Sidebar diperkecil */
        #appShell.sidebar-collapsed #sidebar {
            width: 5.5rem;
            padding: 1rem;
        }

        #appShell.sidebar-collapsed #sidebar .brand-name,
        #appShell.sidebar-collapsed #sidebar .brand-mark,
        #appShell.sidebar-collapsed #sidebar .nav-label,
        #appShell.sidebar-collapsed #sidebar .logout-label,
        #appShell.sidebar-collapsed #sidebar .nav-section-label,
        #appShell.sidebar-collapsed #sidebar .unit-info {
            display: none !important;
        }

        #appShell.sidebar-collapsed #sidebar .brand-section {
            justify-content: center;
            margin-bottom: 2rem;
        }


#appShell.sidebar-collapsed #sidebar nav a,
#appShell.sidebar-collapsed #sidebar .logout-button {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    min-width: 0;
    box-sizing: border-box;
    padding-left: 0.75rem;
    padding-right: 0.75rem;
    gap: 0;
}

#appShell.sidebar-collapsed #sidebar .logout-button svg {
    display: block;
    width: 1.25rem;
    height: 1.25rem;
    flex-shrink: 0;
}

#appShell.sidebar-collapsed #sidebar .logout-label {
    display: none !important;
}


        #appShell.sidebar-collapsed #sidebar .sidebar-active-indicator {
            display: none;
        }

        #appShell.sidebar-collapsed #sidebar nav a:hover {
            color: #0A63D8;
            background-color: #EBF3FF;
        }

        #sidebar-toggle {
            flex-shrink: 0;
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
            border: 0;
            border-radius: 12px;
            color: #64748b;
            background: transparent;
            font-size: 12px;
            font-weight: 700;
            text-align: left;
            text-decoration: none;
            transition: background 0.2s ease;
            cursor: pointer;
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

    @stack('head')
    @stack('styles')
</head>

<body class="bg-softbg text-slate-800 font-sans">

    <div id="appShell" class="min-h-screen bg-[#F3F4F9] p-6 flex gap-6">

        {{-- Sidebar --}}
        <aside
            id="sidebar"
            class="min-w-0 bg-white rounded-[2rem] shadow-xl shadow-slate-200/50
                   flex flex-col p-8 sticky top-6 h-[calc(100vh-3rem)]
                   transition-all duration-300">

            {{-- Brand --}}
            <div class="brand-section flex items-center justify-between gap-2 mb-8">

                <a href="{{ route('posyandu.dashboard') }}" class="brand-name text-xl font-extrabold text-[#155DFC] tracking-tight">
                    Posyandu-In
                </a>

                <span
                    class="brand-mark items-center justify-center
                           w-10 h-10 rounded-xl bg-[#155DFC]
                           text-white font-extrabold">
                    P
                </span>

                <button
                    type="button"
                    id="sidebar-toggle"
                    aria-label="Perkecil sidebar"
                    aria-expanded="true"
                    title="Perkecil sidebar"
                    class="flex items-center justify-center w-9 h-9
                           rounded-xl text-slate-500 hover:bg-[#EBF3FF]
                           hover:text-[#155DFC] transition-colors">

                    <svg
                        id="sidebar-toggle-icon"
                        xmlns="http://www.w3.org/2000/svg"
                        class="w-5 h-5"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round">

                        <rect x="3" y="3" width="18" height="18" rx="3"/>
                        <path d="M9 3v18"/>
                    </svg>
                </button>
            </div>


            <nav class="flex-1 space-y-3" aria-label="Navigasi utama">
                {{-- Dashboard --}}
                <div class="relative group">
                    @if (request()->routeIs('posyandu.dashboard'))
                        <div
                            class="sidebar-active-indicator absolute -left-8 top-1/2
                                   -translate-y-1/2 w-2 h-10
                                   bg-[#0A63D8] rounded-r-full">
                        </div>
                    @endif

                    <a
                        href="{{ route('posyandu.dashboard') }}"
                        @if (request()->routeIs('posyandu.dashboard'))
                            aria-current="page"
                        @endif
                        title="Dashboard"
                        class="flex items-center gap-4 px-6 py-4 rounded-2xl
                               transition-all duration-300
                               {{ request()->routeIs('posyandu.dashboard')
                                   ? 'bg-[#EBF3FF] text-[#0A63D8]'
                                   : 'text-slate-400 hover:bg-slate-50 hover:text-slate-600' }}">

                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" />
                            <polyline points="9 22 9 12 15 12 15 22" />
                        </svg>

                        <span class="nav-label font-bold text-sm whitespace-nowrap">
                            Dashboard
                        </span>
                    </a>
                </div>

                {{-- Data Anak --}}
                <div class="relative group">
                    @if (request()->routeIs('posyandu.anak.*'))
                        <div
                            class="sidebar-active-indicator absolute -left-8 top-1/2
                                   -translate-y-1/2 w-2 h-10
                                   bg-[#0A63D8] rounded-r-full">
                        </div>
                    @endif

                    <a
                        href="{{ route('posyandu.anak.index') }}"
                        @if (request()->routeIs('posyandu.anak.*'))
                            aria-current="page"
                        @endif
                        title="Kelola Data Anak"
                        class="flex items-center gap-4 px-6 py-4 rounded-2xl
                               transition-all duration-300
                               {{ request()->routeIs('posyandu.anak.*')
                                   ? 'bg-[#EBF3FF] text-[#0A63D8]'
                                   : 'text-slate-400 hover:bg-slate-50 hover:text-slate-600' }}">

                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            class="w-5 h-5 shrink-0"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            stroke-linecap="round"
                            stroke-linejoin="round">
                            <circle cx="12" cy="8" r="4"/>
                            <path d="M5 21v-2a7 7 0 0 1 14 0v2"/>
                            <path d="M9 14h6"/>
                        </svg>

                        <span class="nav-label font-bold text-sm whitespace-nowrap">
                            Data Anak
                        </span>
                    </a>
                </div>

                {{-- Pemeriksaan --}}
                <div class="relative group">
                    @if (request()->routeIs('posyandu.pemeriksaan.*'))
                        <div
                            class="sidebar-active-indicator absolute -left-8 top-1/2
                                   -translate-y-1/2 w-2 h-10
                                   bg-[#0A63D8] rounded-r-full">
                        </div>
                    @endif

                    <a
                        href="{{ route('posyandu.pemeriksaan.index') }}"
                        @if (request()->routeIs('posyandu.pemeriksaan.*'))
                            aria-current="page"
                        @endif
                        title="Input Data Pemeriksaan"
                        class="flex items-center gap-4 px-6 py-4 rounded-2xl
                               transition-all duration-300
                               {{ request()->routeIs('posyandu.pemeriksaan.*')
                                   ? 'bg-[#EBF3FF] text-[#0A63D8]'
                                   : 'text-slate-400 hover:bg-slate-50 hover:text-slate-600' }}">

                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            class="w-5 h-5 shrink-0"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            stroke-linecap="round"
                            stroke-linejoin="round">
                            <rect x="4" y="3" width="16" height="18" rx="2"/>
                            <path d="M8 8h8M8 12h3M8 16h3"/>
                            <path d="M16 12v4M14 14h4"/>
                        </svg>

                        <span class="nav-label font-bold text-sm whitespace-nowrap">
                            Data Pemeriksaan
                        </span>
                    </a>
                </div>

                {{-- Jadwal --}}
                <div class="relative group">
                    @if (request()->routeIs('posyandu.jadwal.*'))
                        <div
                            class="sidebar-active-indicator absolute -left-8 top-1/2
                                   -translate-y-1/2 w-2 h-10
                                   bg-[#0A63D8] rounded-r-full">
                        </div>
                    @endif

                    <a
                        href="{{ route('posyandu.jadwal.index') }}"
                        @if (request()->routeIs('posyandu.jadwal.*'))
                            aria-current="page"
                        @endif
                        title="Kelola Jadwal Posyandu"
                        class="flex items-center gap-4 px-6 py-4 rounded-2xl
                               transition-all duration-300
                               {{ request()->routeIs('posyandu.jadwal.*')
                                   ? 'bg-[#EBF3FF] text-[#0A63D8]'
                                   : 'text-slate-400 hover:bg-slate-50 hover:text-slate-600' }}">

                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            class="w-5 h-5 shrink-0"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            stroke-linecap="round"
                            stroke-linejoin="round">
                            <rect x="3" y="5" width="18" height="16" rx="2"/>
                            <path d="M16 3v4M8 3v4M3 11h18"/>
                            <path d="m9 16 2 2 4-4"/>
                        </svg>

                        <span class="nav-label font-bold text-sm whitespace-nowrap">
                            Jadwal Posyandu
                        </span>
                    </a>
                </div>

                {{-- Laporan --}}
                <div class="relative group">
                    @if (request()->routeIs('posyandu.laporan.*'))
                        <div
                            class="sidebar-active-indicator absolute -left-8 top-1/2
                                   -translate-y-1/2 w-2 h-10
                                   bg-[#0A63D8] rounded-r-full">
                        </div>
                    @endif

                    <a
                        href="{{ route('posyandu.laporan.index') }}"
                        @if (request()->routeIs('posyandu.laporan.*'))
                            aria-current="page"
                        @endif
                        title="Laporan Bulanan"
                        class="flex items-center gap-4 px-6 py-4 rounded-2xl
                               transition-all duration-300
                               {{ request()->routeIs('posyandu.laporan.*')
                                   ? 'bg-[#EBF3FF] text-[#0A63D8]'
                                   : 'text-slate-400 hover:bg-slate-50 hover:text-slate-600' }}">

                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            class="w-5 h-5 shrink-0"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            stroke-linecap="round"
                            stroke-linejoin="round">
                            <path d="M3 3v18h18"/>
                            <path d="M8 16V9M13 16V5M18 16v-5"/>
                        </svg>

                        <span class="nav-label font-bold text-sm whitespace-nowrap">
                            Laporan Bulanan
                        </span>
                    </a>
                </div>

            </nav>

            {{-- Logout --}}
            <div class="pt-4 mt-4 border-t border-slate-100">
                <form action="{{ route('posyandu.logout') }}" method="POST">
                    @csrf

                    <button
                        type="submit"
                        title="Keluar"
                        class="logout-button w-full flex items-center gap-4 px-6 py-4
                               text-slate-400 hover:text-red-500
                               hover:bg-red-50 transition-all duration-300
                               font-bold text-sm rounded-xl">

                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            class="w-5 h-5 shrink-0"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                            <polyline points="16 17 21 12 16 7"/>
                            <line x1="21" x2="9" y1="12" y2="12"/>
                        </svg>

                        <span class="logout-label">Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        {{-- Konten utama --}}
        <main
            id="mainContent"
            class="flex-1 min-w-0 bg-white rounded-[2rem]
                   shadow-sm border border-slate-100 p-8 overflow-y-auto">

            @yield('content')
        </main>

    </div>

    <!-- Navbar Floating Mobile -->
    <nav id="mobileNavbar" aria-label="Navigasi Posyandu">
        <a href="{{ route('posyandu.dashboard') }}"
            class="mobile-nav-item {{ request()->routeIs('posyandu.dashboard') ? 'active' : '' }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                <polyline points="9 22 9 12 15 12 15 22"/>
            </svg>
            <span>Dashboard</span>
        </a>

        <a href="{{ route('posyandu.anak.index') }}"
            class="mobile-nav-item {{ request()->routeIs('posyandu.anak.*') ? 'active' : '' }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="8" r="4"/>
                <path d="M5 21v-2a7 7 0 0 1 14 0v2"/>
            </svg>
            <span>Data Anak</span>
        </a>

        <a href="{{ route('posyandu.pemeriksaan.index') }}"
            class="mobile-nav-item {{ request()->routeIs('posyandu.pemeriksaan.*') ? 'active' : '' }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <rect x="4" y="3" width="16" height="18" rx="2"/>
                <path d="M8 8h8M8 12h3M8 16h3M16 12v4M14 14h4"/>
            </svg>
            <span>Pemeriksaan</span>
        </a>

        <a href="{{ route('posyandu.jadwal.index') }}"
            class="mobile-nav-item {{ request()->routeIs('posyandu.jadwal.*') ? 'active' : '' }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="5" width="18" height="16" rx="2"/>
                <path d="M16 3v4M8 3v4M3 11h18"/>
                <path d="m9 16 2 2 4-4"/>
            </svg>
            <span>Jadwal</span>
        </a>

        <div class="relative flex-1 min-w-0" id="mobileMoreWrapper">
            <button type="button" id="mobileMoreButton"
                class="mobile-nav-item w-full {{ request()->routeIs('posyandu.laporan.*') ? 'active' : '' }}"
                aria-expanded="false" aria-controls="mobileMoreMenu">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="5" cy="12" r="1"/>
                    <circle cx="12" cy="12" r="1"/>
                    <circle cx="19" cy="12" r="1"/>
                </svg>
                <span>Lainnya</span>
            </button>

            <div id="mobileMoreMenu" class="mobile-more-menu hidden">
                <a href="{{ route('posyandu.laporan.index') }}" class="mobile-more-link">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <path d="M14 2v6h6M8 13h8M8 17h8"/>
                    </svg>
                    <span>Laporan Bulanan</span>
                </a>

                <div class="my-1 border-t border-slate-100"></div>

                <form action="{{ route('posyandu.logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="mobile-more-link logout">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                            <polyline points="16 17 21 12 16 7"/>
                            <line x1="21" x2="9" y1="12" y2="12"/>
                        </svg>
                        <span>Logout</span>
                    </button>
                </form>
            </div>
        </div>
    </nav>
    @stack('scripts')

    {{-- Interaksi sidebar --}}
    <script>
        // Dropdown menu Lainnya pada navbar mobile.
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
        document.addEventListener('DOMContentLoaded', function () {
            const appShell = document.getElementById('appShell');
            const toggleButton = document.getElementById('sidebar-toggle');
            const toggleIcon = document.getElementById('sidebar-toggle-icon');

            if (!appShell || !toggleButton || !toggleIcon) {
                return;
            }

            // Gunakan penyimpanan terpisah dari Super Admin.
            const storageKey = 'posyandu-sidebar';

            function setSidebarState(collapsed) {
                appShell.classList.toggle('sidebar-collapsed', collapsed);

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

                // Beri kesempatan kalender atau komponen lain menyesuaikan ukuran.
                window.setTimeout(function () {
                    window.dispatchEvent(new Event('sidebar:changed'));
                }, 350);

                try {
                    localStorage.setItem(
                        storageKey,
                        collapsed ? 'collapsed' : 'expanded'
                    );
                } catch (error) {
                    // Sidebar tetap berfungsi tanpa localStorage.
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