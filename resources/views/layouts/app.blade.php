<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'WIKRAMA-ORBIT' }} - SMKS Wikrama Bogor</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <link rel="icon" href="/sites/meikei/favicon.ico?v=1.0.0" sizes="32x32" />

    <script>
        window.tailwind = {
            config: {
                theme: {
                    extend: {
                        fontFamily: { sans: ['Manrope', 'ui-sans-serif', 'system-ui', 'sans-serif'] },
                        colors: {
                            navy: { DEFAULT: '#00175c', dark: '#00125e', light: '#6194d3' }
                        }
                    }
                }
            }
        };
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root {
            --wo-navy: #00175c;
            --wo-ink: #0f172a;
            --wo-muted: #475569;
            --wo-border: #e2e8f0;
        }
        body {
            font-family: 'Manrope', ui-sans-serif, system-ui, sans-serif;
            background-color: #ffffff;
            color: var(--wo-ink);
        }
        a[href], button:not(:disabled), summary, select, label[for], input[type="checkbox"], input[type="radio"] {
            cursor: pointer;
        }
        button:disabled, input:disabled, select:disabled {
            cursor: not-allowed;
            opacity: 0.6;
        }
        a:focus-visible, button:focus-visible, input:focus-visible, select:focus-visible, textarea:focus-visible {
            outline: 2px solid var(--wo-navy);
            outline-offset: 2px;
        }
        .nav-link {
            color: var(--wo-muted);
            font-size: 0.875rem;
            font-weight: 600;
            padding: 0.5rem 0.25rem;
            min-height: 44px;
            display: inline-flex;
            align-items: center;
            text-decoration: none;
        }
        .nav-link:hover, .nav-link.is-active {
            color: var(--wo-navy);
        }
        .nav-link.is-active {
            text-decoration: underline;
            text-underline-offset: 6px;
        }
        .btn-primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            min-height: 44px;
            background-color: var(--wo-navy);
            color: #ffffff;
            font-size: 0.875rem;
            font-weight: 600;
            padding: 0.625rem 1.25rem;
            border-radius: 0.5rem;
            text-decoration: none;
            transition: background-color 0.15s ease;
        }
        .btn-primary:hover {
            background-color: #00125e;
        }
        .btn-secondary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            min-height: 44px;
            background-color: #ffffff;
            color: var(--wo-ink);
            border: 1px solid var(--wo-border);
            font-size: 0.875rem;
            font-weight: 600;
            padding: 0.625rem 1.125rem;
            border-radius: 0.5rem;
            text-decoration: none;
            transition: background-color 0.15s ease;
        }
        .btn-secondary:hover {
            background-color: #f8fafc;
        }
        .btn-danger {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            min-height: 44px;
            background-color: #dc2626;
            color: #ffffff;
            font-size: 0.875rem;
            font-weight: 600;
            padding: 0.625rem 1.125rem;
            border-radius: 0.5rem;
        }
        .btn-danger:hover {
            background-color: #b91c1c;
        }
        .form-input {
            display: block;
            width: 100%;
            min-height: 44px;
            border: 1px solid #cbd5e1;
            border-radius: 0.5rem;
            padding: 0.6rem 0.85rem;
            font-size: 0.875rem;
            color: var(--wo-ink);
            background-color: #ffffff;
            box-sizing: border-box;
        }
        .form-input::placeholder {
            color: #64748b;
        }
        .form-input:focus {
            border-color: var(--wo-navy);
        }
        .form-input.border-red-400 {
            border-color: #dc2626;
        }
        textarea.form-input {
            min-height: 96px;
            resize: vertical;
        }
        select.form-input {
            appearance: none;
            -webkit-appearance: none;
            height: 44px;
            line-height: 1.25rem;
            padding-top: 0;
            padding-bottom: 0;
            padding-right: 2.25rem;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%23475569'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M19 9l-7 7-7-7'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 0.7rem center;
            background-size: 1rem 1rem;
        }
        .form-label {
            display: block;
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--wo-ink);
            margin-bottom: 0.375rem;
        }
        .badge {
            display: inline-flex;
            align-items: center;
            font-size: 0.75rem;
            font-weight: 600;
            padding: 0.2rem 0.6rem;
            border-radius: 0.375rem;
        }
        #woMobileDrawer.is-open {
            opacity: 1;
            visibility: visible;
            pointer-events: auto;
        }
        /* Google-Doodle Live Event Animation in Portal & Public Navbar */
        .doodle-nav-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px 4px 8px;
            border-radius: 9999px;
            background: linear-gradient(135deg, #00175c 0%, #1e293b 58%, #9a3412 100%);
            border: 1px solid rgba(251, 146, 60, 0.85);
            color: #ffffff !important;
            font-size: 0.78rem;
            font-weight: 800;
            box-shadow: 0 3px 12px rgba(249, 115, 22, 0.28);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            white-space: nowrap;
        }
        .doodle-nav-pill:hover {
            transform: translateY(-1px);
            box-shadow: 0 5px 16px rgba(249, 115, 22, 0.42);
            color: #ffffff !important;
        }
        .app-doodle-flame {
            width: 15px;
            height: 17px;
            flex-shrink: 0;
            transform-origin: center bottom;
            filter: drop-shadow(0 0 4px rgba(251, 146, 60, 0.8));
            animation: appFlameDance 1.15s ease-in-out infinite alternate;
        }
        .app-doodle-flame-inner {
            transform-origin: center bottom;
            animation: appFlameInner 0.75s ease-in-out infinite alternate;
        }
        .app-doodle-ball {
            width: 14px;
            height: 14px;
            flex-shrink: 0;
            animation: appBallHop 1.3s cubic-bezier(0.36, 0, 0.66, -0.56) infinite;
        }
        .app-doodle-count {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 1px 6px;
            border-radius: 9999px;
            background: linear-gradient(135deg, #ef4444, #f97316);
            color: #fff;
            font-size: 10px;
            font-weight: 800;
            line-height: 1.3;
        }
        .app-doodle-dot {
            width: 6px;
            height: 6px;
            border-radius: 9999px;
            background: #fef08a;
            animation: appPulseGlow 1.3s ease-in-out infinite;
        }
        @keyframes appFlameDance {
            0% { transform: scaleY(0.95) rotate(-3deg); }
            50% { transform: scaleY(1.07) rotate(3deg); }
            100% { transform: scaleY(1.01) rotate(-2deg); }
        }
        @keyframes appFlameInner {
            0% { transform: scaleY(0.9) scaleX(0.96); }
            100% { transform: scaleY(1.12) scaleX(1.04); }
        }
        @keyframes appBallHop {
            0%, 100% { transform: translateY(0) rotate(0deg); }
            35% { transform: translateY(-3.5px) rotate(130deg); }
            65% { transform: translateY(0.5px) scaleY(0.92) rotate(240deg); }
        }
        @keyframes appPulseGlow {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.45; transform: scale(1.25); }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                transition-duration: 0.01ms !important;
                animation-duration: 0.01ms !important;
            }
        }
    </style>

    @stack('head')
</head>
<body class="min-h-screen flex flex-col antialiased bg-white text-slate-900">
@php
    $useOsisSidebar = Auth::check() && Auth::user()->isOrganisasi();
@endphp

@if($useOsisSidebar)
    <div id="osisSidebarBackdrop" onclick="toggleOsisSidebar(false)" class="fixed inset-0 z-40 bg-slate-900/50 hidden lg:hidden"></div>

    <aside id="osisSidebar"
           aria-label="Navigasi Pengurus OSIS-MPR"
           class="fixed inset-y-0 left-0 z-50 w-64 bg-[#00175c] text-white flex flex-col transform -translate-x-full lg:translate-x-0 transition-transform duration-200">
        <div class="px-5 py-5 border-b border-white/15 flex items-center justify-between">
            <a href="/home" class="flex items-center gap-2.5 text-white">
                <svg class="w-7 h-7 shrink-0" fill="none" viewBox="0 0 44 44" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="22" cy="22" r="6" fill="currentColor"/>
                    <ellipse cx="22" cy="22" rx="17" ry="7.5" transform="rotate(-24 22 22)" stroke="currentColor" stroke-width="2.2"/>
                    <ellipse cx="22" cy="22" rx="17" ry="7.5" transform="rotate(24 22 22)" stroke="currentColor" stroke-width="1.6" stroke-opacity="0.6"/>
                    <circle cx="36" cy="15" r="2.6" fill="#6194d3"/>
                </svg>
                <span class="font-extrabold tracking-tight text-base">WIKRAMA-ORBIT</span>
            </a>
            <button type="button" onclick="toggleOsisSidebar(false)" aria-label="Tutup sidebar" class="lg:hidden text-white/80 hover:text-white p-1">
                ✕
            </button>
        </div>

        <div class="px-5 py-4 border-b border-white/10 bg-[#00125e]/60">
            <div class="flex items-center gap-3">
                <span class="w-9 h-9 rounded-sm bg-[#6194d3] text-white text-sm font-extrabold flex items-center justify-center shrink-0">
                    {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                </span>
                <div class="min-w-0">
                    <p class="text-xs font-extrabold text-white truncate">{{ Auth::user()->name }}</p>
                    <p class="text-[11px] text-blue-200 truncate">{{ Auth::user()->role_label }}</p>
                </div>
            </div>
        </div>

        <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-5 text-xs">
            <div class="space-y-1">
                <p class="px-3 text-[10px] font-bold uppercase tracking-wider text-blue-300/80">Utama</p>
                <a href="/home" class="flex items-center gap-2.5 px-3 py-2.5 rounded-sm transition-colors {{ request()->is('home*') ? 'bg-white text-[#00175c] font-extrabold' : 'text-blue-100 hover:bg-white/10 font-semibold' }}">
                    Ringkasan Akun
                </a>
                <a href="/" class="flex items-center gap-2.5 px-3 py-2.5 rounded-sm transition-colors {{ request()->is('/') ? 'bg-white text-[#00175c] font-extrabold' : 'text-blue-100 hover:bg-white/10 font-semibold' }}">
                    Halaman Beranda
                </a>
            </div>

            <div class="space-y-1">
                <p class="px-3 text-[10px] font-bold uppercase tracking-wider text-blue-300/80">Organisasi &amp; Program</p>
                @if(!Auth::user()->isMpr())
                    <a href="/dashboard" class="flex items-center gap-2.5 px-3 py-2.5 rounded-sm transition-colors {{ request()->is('dashboard*') ? 'bg-white text-[#00175c] font-extrabold' : 'text-blue-100 hover:bg-white/10 font-semibold' }}">
                        Dashboard Proker
                    </a>
                @endif
                <a href="/organisasi" class="flex items-center gap-2.5 px-3 py-2.5 rounded-sm transition-colors {{ request()->is('organisasi*') ? 'bg-white text-[#00175c] font-extrabold' : 'text-blue-100 hover:bg-white/10 font-semibold' }}">
                    Struktur &amp; Sekbid
                </a>
                <a href="/aspirasi" class="flex items-center gap-2.5 px-3 py-2.5 rounded-sm transition-colors {{ request()->is('aspirasi*') ? 'bg-white text-[#00175c] font-extrabold' : 'text-blue-100 hover:bg-white/10 font-semibold' }}">
                    Aspirasi Siswa
                </a>
                @php $appOngoingCount = ($ongoingEvents ?? collect())->count(); @endphp
                <a href="/live-events"
                   title="{{ $appOngoingCount > 0 ? 'Sedang Berlangsung: ' . ($ongoingEvents->first()->judul ?? '') : 'Agenda & Live Event OSIS-MPR' }}"
                   class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-sm transition-colors {{ request()->is('live-events*') ? 'bg-white text-[#00175c] font-extrabold' : 'text-blue-100 hover:bg-white/10 font-semibold' }}">
                    <span class="flex items-center gap-2 min-w-0">
                        @if($appOngoingCount > 0)
                            <svg class="app-doodle-flame" viewBox="0 0 24 28" fill="none" aria-hidden="true">
                                <path d="M12.5 2C12.5 2 18.8 7.5 18.8 14.2C18.8 19.6 15.2 24 10.6 24C6.2 24 3 20.4 3 15.8C3 12.1 5.4 8.7 7.2 7.2C7.1 9.5 8.2 11 9.6 11.4C8.9 7.8 10.5 4.4 12.5 2Z" fill="#F97316"/>
                                <path class="app-doodle-flame-inner" d="M11.6 8.2C11.6 8.2 15.6 11.9 15.6 16.1C15.6 19.5 13.4 22.1 10.8 22.1C8.3 22.1 6.4 20 6.4 17.2C6.4 15.2 7.6 13.4 8.7 12.5C8.7 13.9 9.5 14.7 10.3 14.9C9.9 12.8 10.5 10.2 11.6 8.2Z" fill="#FDE047"/>
                            </svg>
                            <svg class="app-doodle-ball" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <circle cx="12" cy="12" r="10.2" fill="#FFFFFF" stroke="#00175C" stroke-width="1.6"/>
                                <polygon points="12,7.2 15.6,9.8 14.2,14 9.8,14 8.4,9.8" fill="#00175C"/>
                                <path d="M12 7.2V2.2M15.6 9.8L20.4 8.2M14.2 14L17.4 19.4M9.8 14L6.6 19.4M8.4 9.8L3.6 8.2" stroke="#00175C" stroke-width="1.35" stroke-linecap="round"/>
                            </svg>
                        @endif
                        <span class="truncate">{{ $appOngoingCount > 0 ? 'Live Event' : 'Live Event & Agenda' }}</span>
                    </span>
                    @if($appOngoingCount > 0)
                        <span class="app-doodle-count flex-shrink-0">
                            <span class="app-doodle-dot"></span>
                            <span>LIVE {{ $appOngoingCount }}</span>
                        </span>
                    @endif
                </a>
            </div>

            @if(!Auth::user()->isMpr())
                <div class="space-y-1">
                    <p class="px-3 text-[10px] font-bold uppercase tracking-wider text-blue-300/80">Kedisiplinan GDS</p>
                    <a href="/piket" class="flex items-center gap-2.5 px-3 py-2.5 rounded-sm transition-colors {{ request()->is('piket') ? 'bg-white text-[#00175c] font-extrabold' : 'text-blue-100 hover:bg-white/10 font-semibold' }}">
                        Lihat Jadwal GDS
                    </a>
                    @if(Auth::user()->canManagePiketGds())
                        <a href="/piket/manage" class="flex items-center gap-2.5 px-3 py-2.5 rounded-sm transition-colors {{ request()->is('piket/manage*') ? 'bg-white text-[#00175c] font-extrabold' : 'text-blue-100 hover:bg-white/10 font-semibold' }}">
                            Buat Jadwal GDS
                        </a>
                    @endif
                    @if(Auth::user()->canBeScheduledInGds())
                        <a href="/piket/my-schedule" class="flex items-center gap-2.5 px-3 py-2.5 rounded-sm transition-colors {{ request()->is('piket/my-schedule*') ? 'bg-white text-[#00175c] font-extrabold' : 'text-blue-100 hover:bg-white/10 font-semibold' }}">
                            Jadwal Piketku
                        </a>
                    @endif
                    @if(Auth::user()->canWriteAbsensiGds())
                        <a href="/piket/absensi" class="flex items-center gap-2.5 px-3 py-2.5 rounded-sm transition-colors {{ request()->is('piket/absensi*') ? 'bg-white text-[#00175c] font-extrabold' : 'text-blue-100 hover:bg-white/10 font-semibold' }}">
                            Absensi GDS
                        </a>
                    @endif
                    @if(Auth::user()->canWritePelanggaranGds())
                        <a href="/piket/pelanggaran" class="flex items-center gap-2.5 px-3 py-2.5 rounded-sm transition-colors {{ request()->is('piket/pelanggaran*') ? 'bg-white text-[#00175c] font-extrabold' : 'text-blue-100 hover:bg-white/10 font-semibold' }}">
                            Pelanggaran Siswa
                        </a>
                    @endif
                </div>

                <div class="space-y-1">
                    <p class="px-3 text-[10px] font-bold uppercase tracking-wider text-blue-300/80">Administrasi</p>
                    <a href="/monitoring" class="flex items-center gap-2.5 px-3 py-2.5 rounded-sm transition-colors {{ request()->is('monitoring*') ? 'bg-white text-[#00175c] font-extrabold' : 'text-blue-100 hover:bg-white/10 font-semibold' }}">
                        Database Anggota
                    </a>
                    @if(Auth::user()->canManageKeuangan())
                        <a href="/keuangan" class="flex items-center gap-2.5 px-3 py-2.5 rounded-sm transition-colors {{ request()->is('keuangan*') ? 'bg-white text-[#00175c] font-extrabold' : 'text-blue-100 hover:bg-white/10 font-semibold' }}">
                            Keuangan OSIS
                        </a>
                    @endif
                    @if(Auth::user()->canManageOrgMasters() || Auth::user()->canManageSchoolMasters())
                        <a href="/master-data" class="flex items-center gap-2.5 px-3 py-2.5 rounded-sm transition-colors {{ request()->is('master-data*') ? 'bg-white text-[#00175c] font-extrabold' : 'text-blue-100 hover:bg-white/10 font-semibold' }}">
                            Data Master
                        </a>
                    @endif
                </div>
            @endif
        </nav>

        <div class="px-3 py-3 border-t border-white/15 space-y-1 text-xs">
            <a href="/change-password" class="block px-3 py-2 rounded-sm text-blue-100 hover:bg-white/10 font-semibold {{ request()->is('change-password*') ? 'bg-white/15 text-white' : '' }}">
                Ubah Password
            </a>
            <form method="POST" action="/logout">
                @csrf
                <button type="submit" class="w-full text-left px-3 py-2 rounded-sm text-red-200 hover:bg-red-500/20 hover:text-white font-semibold transition-colors">
                    Keluar
                </button>
            </form>
        </div>
    </aside>

    <header class="sticky top-0 z-30 bg-white border-b border-slate-200 lg:hidden">
        <div class="px-4 py-3 flex items-center justify-between">
            <a href="/home" class="text-base font-extrabold tracking-tight text-[#00175c]">WIKRAMA-ORBIT</a>
            <button type="button" onclick="toggleOsisSidebar(true)" class="px-3 py-2 rounded-sm bg-[#00175c] text-white text-xs font-bold">
                Menu
            </button>
        </div>
    </header>
@else
<header class="sticky top-0 z-40 bg-white border-b border-slate-200">
    <nav aria-label="Navigasi utama" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3 flex items-center justify-between gap-4">
        <a href="/" class="text-base font-bold tracking-tight text-[#00175c] shrink-0 py-2">
            WIKRAMA-ORBIT
        </a>

        <div class="hidden lg:flex items-center gap-6">
            <a href="/" class="nav-link {{ request()->is('/') ? 'is-active' : '' }}">Beranda</a>
            @auth
                <a href="/home" class="nav-link {{ request()->is('home*') ? 'is-active' : '' }}">Ringkasan</a>
            @endauth
            <a href="/organisasi" class="nav-link {{ request()->is('organisasi*') ? 'is-active' : '' }}">Organisasi</a>
            <a href="/aspirasi" class="nav-link {{ request()->is('aspirasi*') ? 'is-active' : '' }}">Aspirasi</a>
            @php $topOngoingCount = ($ongoingEvents ?? collect())->count(); @endphp
            @if($topOngoingCount > 0)
                <a href="/live-events"
                   class="doodle-nav-pill"
                   title="Sedang Berlangsung: {{ $ongoingEvents->first()->judul ?? '' }}">
                    <svg class="app-doodle-flame" viewBox="0 0 24 28" fill="none" aria-hidden="true">
                        <path d="M12.5 2C12.5 2 18.8 7.5 18.8 14.2C18.8 19.6 15.2 24 10.6 24C6.2 24 3 20.4 3 15.8C3 12.1 5.4 8.7 7.2 7.2C7.1 9.5 8.2 11 9.6 11.4C8.9 7.8 10.5 4.4 12.5 2Z" fill="#F97316"/>
                        <path class="app-doodle-flame-inner" d="M11.6 8.2C11.6 8.2 15.6 11.9 15.6 16.1C15.6 19.5 13.4 22.1 10.8 22.1C8.3 22.1 6.4 20 6.4 17.2C6.4 15.2 7.6 13.4 8.7 12.5C8.7 13.9 9.5 14.7 10.3 14.9C9.9 12.8 10.5 10.2 11.6 8.2Z" fill="#FDE047"/>
                    </svg>
                    <svg class="app-doodle-ball" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <circle cx="12" cy="12" r="10.2" fill="#FFFFFF" stroke="#00175C" stroke-width="1.6"/>
                        <polygon points="12,7.2 15.6,9.8 14.2,14 9.8,14 8.4,9.8" fill="#00175C"/>
                        <path d="M12 7.2V2.2M15.6 9.8L20.4 8.2M14.2 14L17.4 19.4M9.8 14L6.6 19.4M8.4 9.8L3.6 8.2" stroke="#00175C" stroke-width="1.35" stroke-linecap="round"/>
                    </svg>
                    <span>Live Event</span>
                    <span class="app-doodle-count">
                        <span class="app-doodle-dot"></span>
                        <span>LIVE {{ $topOngoingCount }}</span>
                    </span>
                </a>
            @else
                <a href="/live-events" class="nav-link {{ request()->is('live-events*') ? 'is-active' : '' }}">Live Event</a>
            @endif
            @auth
                @if(Auth::user()->canViewPiketGds() && !Auth::user()->isMpr())
                    <a href="/piket" class="nav-link {{ request()->is('piket*') ? 'is-active' : '' }}">Piket GDS</a>
                @endif
                @if(Auth::user()->isOrganisasi() && !Auth::user()->isMpr())
                    <a href="/dashboard" class="nav-link {{ request()->is('dashboard*') ? 'is-active' : '' }}">Dashboard</a>
                    <a href="/monitoring" class="nav-link {{ request()->is('monitoring*') ? 'is-active' : '' }}">Monitoring</a>
                @endif
            @endauth
        </div>

        <div class="flex items-center gap-3">
            @guest
                <a href="/login" class="hidden sm:inline-flex items-center min-h-[44px] px-3 text-sm font-semibold text-slate-700 hover:text-[#00175c]">Masuk</a>
                <a href="/register" class="btn-primary">Daftar</a>
            @endguest

            @auth
                <div class="relative" id="userDropdown">
                    <button type="button"
                            id="userDropdownBtn"
                            onclick="toggleDropdown()"
                            aria-expanded="false"
                            aria-controls="dropdownMenu"
                            class="flex items-center gap-2.5 border border-slate-200 bg-white rounded-lg px-3 min-h-[44px] text-sm hover:bg-slate-50">
                        <span class="w-7 h-7 rounded-full bg-[#00175c] text-white text-xs font-bold flex items-center justify-center" aria-hidden="true">
                            {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                        </span>
                        <span class="text-left hidden sm:block">
                            <span class="block text-xs font-semibold text-slate-900 leading-none">{{ Auth::user()->name }}</span>
                            <span class="block text-xs text-slate-500 mt-1 leading-none">
                                {{ Auth::user()->role_label }}
                            </span>
                        </span>
                        <svg class="w-4 h-4 text-slate-500" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>

                    <div id="dropdownMenu" class="hidden absolute right-0 mt-2 bg-white border border-slate-200 rounded-lg overflow-hidden z-50 w-56">
                        <div class="px-4 py-3 border-b border-slate-100">
                            <p class="text-xs font-semibold text-slate-900">{{ Auth::user()->name }}</p>
                            <p class="text-xs text-slate-500 truncate mt-0.5">{{ Auth::user()->email }}</p>
                        </div>

                        <div class="py-1">
                            <a href="/home" class="flex items-center min-h-[44px] px-4 text-sm text-slate-700 hover:bg-slate-50">Ringkasan Akun</a>

                            @if(Auth::user()->isOrganisasi() && !Auth::user()->isMpr())
                                <a href="/dashboard" class="flex items-center min-h-[44px] px-4 text-sm text-slate-700 hover:bg-slate-50">Dashboard Proker</a>
                            @endif

                            @if(Auth::user()->canManageKeuangan())
                                <a href="/keuangan" class="flex items-center min-h-[44px] px-4 text-sm text-slate-700 hover:bg-slate-50">Keuangan</a>
                            @endif

                            @if(Auth::user()->canBeScheduledInGds())
                                <a href="/piket/my-schedule" class="flex items-center min-h-[44px] px-4 text-sm text-slate-700 hover:bg-slate-50">Jadwal Piketku</a>
                            @endif

                            @if(Auth::user()->canWriteAbsensiGds())
                                <a href="/piket/absensi" class="flex items-center min-h-[44px] px-4 text-sm text-slate-700 hover:bg-slate-50">Absensi GDS</a>
                            @endif

                            @if(Auth::user()->canWritePelanggaranGds())
                                <a href="/piket/pelanggaran" class="flex items-center min-h-[44px] px-4 text-sm text-slate-700 hover:bg-slate-50">Catat Pelanggaran</a>
                            @endif

                            <a href="/change-password" class="flex items-center min-h-[44px] px-4 text-sm text-slate-700 hover:bg-slate-50">Ubah Password</a>

                            <div class="border-t border-slate-100 mt-1 pt-1">
                                <form method="POST" action="/logout">
                                    @csrf
                                    <button type="submit" class="w-full flex items-center min-h-[44px] px-4 text-sm text-red-600 hover:bg-red-50 text-left">
                                        Keluar
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            @endauth

            <button type="button"
                    id="mobileMenuBtn"
                    onclick="toggleMobileDrawer(true)"
                    aria-label="Buka menu navigasi"
                    aria-expanded="false"
                    aria-controls="woMobileDrawer"
                    class="lg:hidden inline-flex items-center justify-center border border-slate-200 text-slate-900 text-xs font-semibold px-3 min-h-[44px] min-w-[44px] rounded-lg">
                Menu
            </button>
        </div>
    </nav>
</header>

<div id="woMobileDrawer"
     role="dialog"
     aria-modal="true"
     aria-label="Menu navigasi"
     class="fixed inset-0 z-50 bg-white text-slate-900 opacity-0 invisible pointer-events-none flex flex-col justify-between p-6">
    <div class="flex items-center justify-between border-b border-slate-200 pb-4">
        <span class="font-bold text-base text-[#00175c]">WIKRAMA-ORBIT</span>
        <button type="button"
                onclick="toggleMobileDrawer(false)"
                aria-label="Tutup menu navigasi"
                class="inline-flex items-center justify-center border border-slate-200 text-slate-900 text-xs font-semibold px-3 min-h-[44px] min-w-[44px] rounded-lg">
            Tutup
        </button>
    </div>
    <div class="flex flex-col gap-2 text-base font-semibold">
        <a href="/" class="py-3 border-b border-slate-100">Beranda</a>
        <a href="/organisasi" class="py-3 border-b border-slate-100">Organisasi</a>
        <a href="/aspirasi" class="py-3 border-b border-slate-100">Aspirasi</a>
        <a href="/live-events" class="py-3 border-b border-slate-100 flex items-center justify-between">
            <span>Live Event</span>
            @if(($ongoingEvents ?? collect())->isNotEmpty())
                <span class="doodle-nav-pill">
                    <svg class="app-doodle-flame" viewBox="0 0 24 28" fill="none" aria-hidden="true">
                        <path d="M12.5 2C12.5 2 18.8 7.5 18.8 14.2C18.8 19.6 15.2 24 10.6 24C6.2 24 3 20.4 3 15.8C3 12.1 5.4 8.7 7.2 7.2C7.1 9.5 8.2 11 9.6 11.4C8.9 7.8 10.5 4.4 12.5 2Z" fill="#F97316"/>
                        <path class="app-doodle-flame-inner" d="M11.6 8.2C11.6 8.2 15.6 11.9 15.6 16.1C15.6 19.5 13.4 22.1 10.8 22.1C8.3 22.1 6.4 20 6.4 17.2C6.4 15.2 7.6 13.4 8.7 12.5C8.7 13.9 9.5 14.7 10.3 14.9C9.9 12.8 10.5 10.2 11.6 8.2Z" fill="#FDE047"/>
                    </svg>
                    <span>LIVE {{ $ongoingEvents->count() }}</span>
                </span>
            @endif
        </a>
        <a href="/piket" class="py-3 border-b border-slate-100">Piket GDS</a>
        @auth
            @if(Auth::user()->role != 'warga')
                <a href="/dashboard" class="py-3 border-b border-slate-100">Dashboard</a>
                <a href="/monitoring" class="py-3 border-b border-slate-100">Monitoring</a>
            @endif
        @endauth
        @guest
            <a href="/login" class="py-3 border-b border-slate-100">Masuk</a>
        @endguest
    </div>
    <p class="text-xs text-slate-500">WIKRAMA-ORBIT, SMKS Wikrama Bogor</p>
</div>
@endif

<div class="flex-1 flex flex-col min-w-0 {{ $useOsisSidebar ? 'lg:pl-64' : '' }}">
@if(session('success'))
<div id="flash-success" class="border-b border-emerald-200 bg-emerald-50/50 px-4 py-3">
    <div class="max-w-7xl mx-auto flex items-center justify-between gap-3">
        <p class="text-sm text-emerald-900 font-medium">{{ session('success') }}</p>
        <button type="button"
                onclick="document.getElementById('flash-success').remove()"
                aria-label="Tutup notifikasi sukses"
                class="min-w-[44px] min-h-[44px] inline-flex items-center justify-center text-emerald-700 hover:text-emerald-900">
            <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>
</div>
@endif

@if(session('error') || $errors->any())
<div id="flash-error" class="border-b border-red-200 bg-red-50/50 px-4 py-3">
    <div class="max-w-7xl mx-auto flex items-center justify-between gap-3">
        <p class="text-sm text-red-900 font-medium">
            @if(session('error'))
                {{ session('error') }}
            @else
                Periksa kembali data pada formulir.
            @endif
        </p>
        <button type="button"
                onclick="document.getElementById('flash-error').remove()"
                aria-label="Tutup notifikasi error"
                class="min-w-[44px] min-h-[44px] inline-flex items-center justify-center text-red-700 hover:text-red-900">
            <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>
</div>
@endif

<main class="flex-1 @yield('main_class', 'bg-white')">
    @yield('content')
</main>

<footer class="border-t border-slate-200 bg-white mt-auto">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-500">
        <p>WIKRAMA-ORBIT, OSIS-MPR SMKS Wikrama Bogor</p>
        <p>{{ date('Y') }} SMKS Wikrama Bogor</p>
    </div>
</footer>
</div>

<script>
    function toggleOsisSidebar(open) {
        const sidebar = document.getElementById('osisSidebar');
        const backdrop = document.getElementById('osisSidebarBackdrop');
        if (!sidebar || !backdrop) return;
        sidebar.classList.toggle('-translate-x-full', !open);
        backdrop.classList.toggle('hidden', !open);
        document.body.style.overflow = open ? 'hidden' : '';
    }
</script>

<script>
    let lastFocusedElement = null;

    function toggleDropdown() {
        const menu = document.getElementById('dropdownMenu');
        const btn = document.getElementById('userDropdownBtn');
        if (!menu || !btn) return;
        const isHidden = menu.classList.toggle('hidden');
        btn.setAttribute('aria-expanded', String(!isHidden));
    }

    function toggleMobileDrawer(open) {
        const drawer = document.getElementById('woMobileDrawer');
        const trigger = document.getElementById('mobileMenuBtn');
        if (!drawer) return;
        drawer.classList.toggle('is-open', open);
        document.body.style.overflow = open ? 'hidden' : '';
        if (trigger) trigger.setAttribute('aria-expanded', String(open));
        if (!open && trigger) trigger.focus();
    }

    function openWoModal(id) {
        const el = document.getElementById(id);
        if (!el) return;
        lastFocusedElement = document.activeElement;
        el.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
        const firstFocusable = el.querySelector('input:not([type="hidden"]), select, textarea, button');
        if (firstFocusable) firstFocusable.focus();
    }

    function closeWoModal(id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.add('hidden');
        document.body.style.overflow = '';
        if (lastFocusedElement && typeof lastFocusedElement.focus === 'function') {
            lastFocusedElement.focus();
            lastFocusedElement = null;
        }
    }

    document.addEventListener('click', function (e) {
        const dropdown = document.getElementById('userDropdown');
        if (dropdown && !dropdown.contains(e.target)) {
            document.getElementById('dropdownMenu')?.classList.add('hidden');
            document.getElementById('userDropdownBtn')?.setAttribute('aria-expanded', 'false');
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;
        const drawer = document.getElementById('woMobileDrawer');
        if (drawer && drawer.classList.contains('is-open')) {
            toggleMobileDrawer(false);
        }
        document.querySelectorAll('[role="dialog"]:not(.hidden)').forEach(function (modal) {
            if (modal.id !== 'woMobileDrawer') {
                closeWoModal(modal.id);
            }
        });
    });

    // Show loading label on mutating form submits so double-submits are prevented.
    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (!form || form.method.toLowerCase() === 'get') return;
        const submitBtn = form.querySelector('button[type="submit"]');
        if (submitBtn && !submitBtn.dataset.loadingApplied) {
            submitBtn.dataset.loadingApplied = '1';
            submitBtn.disabled = true;
            submitBtn.textContent = 'Memproses...';
        }
    });
</script>

@if(($ongoingEvents ?? collect())->isNotEmpty() && (request()->is('home') || request()->is('live-events')))
<canvas id="appDoodleConfetti" aria-hidden="true" style="position:fixed;inset:0;width:100vw;height:100vh;pointer-events:none;z-index:9990;transition:opacity 0.6s ease;"></canvas>
<div id="appDoodleBall" aria-hidden="true" style="position:fixed;top:0;left:0;width:44px;height:44px;pointer-events:none;z-index:9992;opacity:0;will-change:transform,opacity;filter:drop-shadow(0 8px 14px rgba(249,115,22,0.45));">
    <svg viewBox="0 0 48 48" width="100%" height="100%" fill="none">
        <circle cx="24" cy="24" r="21" fill="#FFFFFF" stroke="#00175C" stroke-width="2.5"/>
        <polygon points="24,14 32,20 29,29 19,29 16,20" fill="#00175C"/>
        <path d="M24 14V3M32 20L43 16M29 29L36 41M19 29L12 41M16 20L5 16" stroke="#00175C" stroke-width="2.2" stroke-linecap="round"/>
    </svg>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reducedMotion || sessionStorage.getItem('wikrama_portal_doodle_seen') === '1') {
        var c0 = document.getElementById('appDoodleConfetti');
        var b0 = document.getElementById('appDoodleBall');
        if (c0 && c0.parentNode) c0.parentNode.removeChild(c0);
        if (b0 && b0.parentNode) b0.parentNode.removeChild(b0);
        return;
    }
    sessionStorage.setItem('wikrama_portal_doodle_seen', '1');

    var canvas = document.getElementById('appDoodleConfetti');
    if (canvas) {
        var ctx = canvas.getContext('2d');
        var dpr = Math.min(window.devicePixelRatio || 1, 2);
        var w = window.innerWidth;
        var h = window.innerHeight;
        canvas.width = w * dpr;
        canvas.height = h * dpr;
        ctx.scale(dpr, dpr);

        var colors = ['#00175c', '#6194d3', '#f97316', '#ef4444', '#facc15', '#10b981'];
        var pieces = [];
        for (var i = 0; i < 64; i++) {
            var fromLeft = i % 2 === 0;
            var angle = fromLeft ? (-Math.PI / 3 + (Math.random() - 0.5) * 0.7) : (-2 * Math.PI / 3 + (Math.random() - 0.5) * 0.7);
            var speed = 8 + Math.random() * 10;
            pieces.push({
                x: fromLeft ? w * 0.1 : w * 0.9,
                y: h * 0.55,
                vx: Math.cos(angle) * speed,
                vy: Math.sin(angle) * speed - 3,
                w: 7 + Math.random() * 5,
                h: 4 + Math.random() * 4,
                color: colors[i % colors.length],
                rot: Math.random() * Math.PI * 2,
                vr: (Math.random() - 0.5) * 0.22,
                alpha: 1
            });
        }
        var start = performance.now();
        function frame(now) {
            var elapsed = now - start;
            ctx.clearRect(0, 0, w, h);
            var alive = false;
            for (var i = 0; i < pieces.length; i++) {
                var p = pieces[i];
                p.vy += 0.34;
                p.vx *= 0.99;
                p.x += p.vx;
                p.y += p.vy;
                p.rot += p.vr;
                if (elapsed > 2100) p.alpha = Math.max(0, 1 - (elapsed - 2100) / 900);
                if (p.alpha > 0.01 && p.y < h + 40) {
                    alive = true;
                    ctx.save();
                    ctx.globalAlpha = p.alpha;
                    ctx.translate(p.x, p.y);
                    ctx.rotate(p.rot);
                    ctx.fillStyle = p.color;
                    ctx.fillRect(-p.w / 2, -p.h / 2, p.w, p.h);
                    ctx.restore();
                }
            }
            if (alive && elapsed < 3100) {
                requestAnimationFrame(frame);
            } else {
                canvas.style.opacity = '0';
                setTimeout(function () {
                    if (canvas && canvas.parentNode) canvas.parentNode.removeChild(canvas);
                }, 600);
            }
        }
        requestAnimationFrame(frame);
    }

    var ball = document.getElementById('appDoodleBall');
    if (ball) {
        var bw = window.innerWidth;
        var bh = window.innerHeight;
        var bstart = performance.now();
        function animateAppBall(now) {
            var t = Math.min(1, (now - bstart) / 2500);
            var x = -50 + (bw * 0.85 + 50) * t;
            var bounceCurve = Math.abs(Math.sin(t * Math.PI * 2.5)) * (1 - t * 0.5);
            var y = bh * (0.24 - 0.16 * t) + (1 - bounceCurve) * (bh * 0.18) * (1 - t * 0.65);
            var rot = t * 760;
            var alpha = t < 0.08 ? t / 0.08 : (t > 0.8 ? Math.max(0, 1 - (t - 0.8) / 0.2) : 1);
            ball.style.opacity = String(alpha);
            ball.style.transform = 'translate3d(' + x.toFixed(1) + 'px,' + y.toFixed(1) + 'px,0) rotate(' + rot.toFixed(1) + 'deg)';
            if (t < 1) {
                requestAnimationFrame(animateAppBall);
            } else if (ball.parentNode) {
                ball.parentNode.removeChild(ball);
            }
        }
        requestAnimationFrame(animateAppBall);
    }
});
</script>
@endif

@stack('scripts')
</body>
</html>
