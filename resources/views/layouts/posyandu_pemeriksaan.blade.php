<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/jpeg" href="{{ asset('assets/ikon.jpeg') }}">
    <title>Posyandu-In | @yield('title', 'Input Pemeriksaan')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['"Plus Jakarta Sans"', 'sans-serif'] ,
                    },
                },
            },
        };
    </script>

    <style>
        body {
            font-family: "Plus Jakarta Sans", sans-serif;
            -webkit-font-smoothing: antialiased;
        }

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

            #appShell > aside {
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
                border: 1px solid rgba(226, 232, 240, 0.9);
                border-radius: 9999px;
                background: rgba(255, 255, 255, 0.94);
                box-shadow:
                    0 12px 35px rgba(15, 23, 42, 0.12),
                    0 3px 10px rgba(15, 23, 42, 0.05);
                backdrop-filter: blur(18px);
                -webkit-backdrop-filter: blur(18px);
                z-index: 9999;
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
                color: #64748b;
                background: transparent;
                font-family: inherit;
                text-decoration: none;
                cursor: pointer;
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
</head>

<body class="bg-[#F8FAFC] text-[#0F172A]">

    <div id="appShell" class="min-h-screen md:flex">

        <aside
            class="flex w-full flex-col bg-[#155DFC] px-4 py-5 text-white md:sticky md:top-0 md:h-screen md:w-64 md:shrink-0 md:px-5">

            <a href="{{ route('posyandu.pemeriksaan.index') }}"
                class="mb-6 flex shrink-0 items-center gap-3 px-2">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-white/15 text-xl">
                    <i class="fa-solid fa-house-medical" aria-hidden="true"></i>
                </span>
                <span class="block text-lg font-extrabold leading-tight">Posyandu-In</span>
            </a>

            <p class="mb-2 px-3 text-[10px] font-bold uppercase tracking-[0.14em] text-white/75">
                Menu Utama
            </p>

            <nav class="flex gap-1 overflow-x-auto pb-2 md:flex-1 md:flex-col md:overflow-visible"
                aria-label="Navigasi utama">

                <a href="{{ route('posyandu.anak.index') }}"
                    class="flex shrink-0 items-center gap-3 rounded-lg px-3 py-3 text-sm font-medium text-white/90 transition hover:bg-white/10 md:w-full">
                    <i class="fa-solid fa-child-reaching w-5 text-center" aria-hidden="true"></i>
                    <span>Kelola Data Anak</span>
                </a>

                <a href="{{ route('posyandu.pemeriksaan.index') }}" aria-current="page"
                    class="flex shrink-0 items-center gap-3 rounded-lg bg-white/20 px-3 py-3 text-sm font-bold text-white shadow-sm ring-1 ring-inset ring-white/10 md:w-full">
                    <i class="fa-solid fa-notes-medical w-5 text-center" aria-hidden="true"></i>
                    <span>Input Data Pemeriksaan</span>
                </a>

                <a href="{{ route('posyandu.jadwal.index') }}"
                    class="flex shrink-0 items-center gap-3 rounded-lg px-3 py-3 text-sm font-medium text-white/90 transition hover:bg-white/10 md:w-full">
                    <i class="fa-regular fa-calendar-days w-5 text-center" aria-hidden="true"></i>
                    <span>Kelola Jadwal Posyandu</span>
                </a>

                <a href="{{ route('posyandu.laporan.index') }}"
                    class="flex shrink-0 items-center gap-3 rounded-lg px-3 py-3 text-sm font-medium text-white/90 transition hover:bg-white/10 md:w-full">
                    <i class="fa-solid fa-chart-column w-5 text-center" aria-hidden="true"></i>
                    <span>Laporan Bulanan</span>
                </a>
            </nav>

            <form action="{{ route('posyandu.logout') }}" method="POST"
                class="mt-2 shrink-0 border-t border-white/15 pt-3 md:mt-4">
                @csrf
                <button type="submit"
                    class="flex w-full items-center gap-3 rounded-lg px-3 py-3 text-left text-sm font-semibold text-white/90 transition hover:bg-white/10">
                    <i class="fa-solid fa-arrow-right-from-bracket w-5 text-center" aria-hidden="true"></i>
                    Keluar
                </button>
            </form>
        </aside>

        <main id="mainContent" class="min-w-0 flex-1">
            <div class="mx-auto max-w-[1600px]">
                @yield('content')
            </div>
        </main>

    </div>

    <nav id="mobileNavbar" aria-label="Navigasi Posyandu">

        <a href="{{ route('posyandu.dashboard') }}"
            class="mobile-nav-item {{ request()->routeIs('posyandu.dashboard') ? 'active' : '' }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                stroke-linecap="round" stroke-linejoin="round">
                <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                <polyline points="9 22 9 12 15 12 15 22"/>
            </svg>
            <span>Dashboard</span>
        </a>

        <a href="{{ route('posyandu.anak.index') }}"
            class="mobile-nav-item {{ request()->routeIs('posyandu.anak.*') ? 'active' : '' }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="8" r="4"/>
                <path d="M5 21v-2a7 7 0 0 1 14 0v2"/>
            </svg>
            <span>Data Anak</span>
        </a>

        <a href="{{ route('posyandu.pemeriksaan.index') }}"
            class="mobile-nav-item {{ request()->routeIs('posyandu.pemeriksaan.*') ? 'active' : '' }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                stroke-linecap="round" stroke-linejoin="round">
                <rect x="4" y="3" width="16" height="18" rx="2"/>
                <path d="M8 8h8M8 12h3M8 16h3M16 12v4M14 14h4"/>
            </svg>
            <span>Pemeriksaan</span>
        </a>

        <a href="{{ route('posyandu.jadwal.index') }}"
            class="mobile-nav-item {{ request()->routeIs('posyandu.jadwal.*') ? 'active' : '' }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                stroke-linecap="round" stroke-linejoin="round">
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

                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                    stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="5" cy="12" r="1"/>
                    <circle cx="12" cy="12" r="1"/>
                    <circle cx="19" cy="12" r="1"/>
                </svg>
                <span>Lainnya</span>
            </button>

            <div id="mobileMoreMenu" class="mobile-more-menu hidden">

                <a href="{{ route('posyandu.laporan.index') }}" class="mobile-more-link">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                        stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <path d="M14 2v6h6M8 13h8M8 17h8"/>
                    </svg>
                    <span>Laporan Bulanan</span>
                </a>

                <div class="my-1 border-t border-slate-100"></div>

                <form action="{{ route('posyandu.logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="mobile-more-link logout">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                            stroke-linecap="round" stroke-linejoin="round">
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

    <script>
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
    </script>

</body>

</html>