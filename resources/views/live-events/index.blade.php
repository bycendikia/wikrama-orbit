@extends('layouts.app')
@section('title', 'Live Event & Agenda Wikrama')
@section('main_class', 'bg-[#f4f7fb]')

@push('head')
<style>
    @keyframes bannerOrbitSpin {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }
    @keyframes bannerOrbitSpinReverse {
        from { transform: rotate(360deg); }
        to { transform: rotate(0deg); }
    }
    @keyframes cardEnter {
        from {
            opacity: 0;
            transform: translateY(14px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    @keyframes liveBarWave {
        0%, 100% { transform: scaleY(0.4); }
        50% { transform: scaleY(1); }
    }
    @keyframes subtlePulseRing {
        0% { transform: scale(0.95); opacity: 0.75; }
        75%, 100% { transform: scale(2.1); opacity: 0; }
    }

    .orbit-ring-slow {
        animation: bannerOrbitSpin 28s linear infinite;
        transform-origin: center;
    }
    .orbit-ring-reverse {
        animation: bannerOrbitSpinReverse 20s linear infinite;
        transform-origin: center;
    }

    .live-eq-bar {
        width: 2px;
        height: 10px;
        border-radius: 999px;
        background: currentColor;
        transform-origin: bottom;
        animation: liveBarWave 0.9s ease-in-out infinite;
    }
    .live-eq-bar:nth-child(2) { animation-delay: 0.2s; }
    .live-eq-bar:nth-child(3) { animation-delay: 0.4s; }

    .live-dot-ring::after {
        content: "";
        position: absolute;
        inset: -2px;
        border-radius: 999px;
        border: 1px solid currentColor;
        animation: subtlePulseRing 1.6s cubic-bezier(0, 0, 0.2, 1) infinite;
    }

    .simple-event-card {
        opacity: 0;
        animation: cardEnter 0.55s cubic-bezier(0.22, 1, 0.36, 1) forwards;
        animation-delay: calc(var(--card-index, 0) * 75ms);
        transition: transform 0.28s cubic-bezier(0.22, 1, 0.36, 1),
                    border-color 0.25s ease,
                    box-shadow 0.28s ease;
    }
    .simple-event-card:hover {
        transform: translateY(-4px);
        border-color: #94a3b8;
        box-shadow: 0 12px 28px -12px rgba(0, 23, 92, 0.16);
    }
    .simple-event-card__line {
        transform: scaleX(0);
        transform-origin: left;
        transition: transform 0.35s cubic-bezier(0.22, 1, 0.36, 1);
    }
    .simple-event-card:hover .simple-event-card__line {
        transform: scaleX(1);
    }
    .simple-event-card__arrow {
        transition: transform 0.25s cubic-bezier(0.22, 1, 0.36, 1);
    }
    .simple-event-card:hover .simple-event-card__arrow {
        transform: translateX(4px);
    }

    @media (prefers-reduced-motion: reduce) {
        .orbit-ring-slow,
        .orbit-ring-reverse,
        .live-eq-bar,
        .live-dot-ring::after,
        .simple-event-card {
            animation: none !important;
            opacity: 1 !important;
            transform: none !important;
        }
    }
</style>
@endpush

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">

    {{-- Banner Pengumuman Event (Monokrom Minimalis + Animasi Orbit Halus) --}}
    <div class="relative overflow-hidden bg-[#00175c] text-white rounded-md p-6 md:p-8 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
        {{-- Dekorasi Orbit Minimalis --}}
        <svg class="pointer-events-none absolute -right-14 -top-16 w-64 h-64 text-white/10" viewBox="0 0 200 200" fill="none" aria-hidden="true">
            <g class="orbit-ring-slow">
                <circle cx="100" cy="100" r="82" stroke="currentColor" stroke-width="1" stroke-dasharray="5 7"/>
                <circle cx="182" cy="100" r="3.5" fill="currentColor" fill-opacity="0.7"/>
            </g>
            <g class="orbit-ring-reverse">
                <circle cx="100" cy="100" r="54" stroke="currentColor" stroke-width="1"/>
                <circle cx="46" cy="100" r="2.5" fill="currentColor" fill-opacity="0.8"/>
            </g>
        </svg>

        <div class="relative z-10 space-y-2 max-w-xl">
            <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-blue-200/80">
                Agenda Sekolah &bull; SMKS Wikrama Bogor
            </p>
            <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight">
                Live Event &amp; Agenda
            </h1>
            <p class="text-xs sm:text-sm text-blue-100/85 leading-relaxed">
                Ringkasan agenda sekolah yang sedang berlangsung maupun akan datang. Klik kartu untuk melihat rundown lengkap, bagan, dan detail acara.
            </p>
        </div>

        <div class="relative z-10 flex flex-col sm:flex-row items-stretch sm:items-center gap-3 shrink-0">
            <div class="grid grid-cols-3 gap-1 text-center bg-white/10 border border-white/10 rounded-md px-3 py-2.5 text-xs">
                <div class="px-3">
                    <p class="font-extrabold text-lg leading-none text-white" data-count-target="{{ $counts['berlangsung'] }}">{{ $counts['berlangsung'] }}</p>
                    <p class="text-[11px] text-blue-100/80 mt-1">Berlangsung</p>
                </div>
                <div class="px-3 border-x border-white/15">
                    <p class="font-extrabold text-lg leading-none text-white" data-count-target="{{ $counts['akan_datang'] }}">{{ $counts['akan_datang'] }}</p>
                    <p class="text-[11px] text-blue-100/80 mt-1">Akan Datang</p>
                </div>
                <div class="px-3">
                    <p class="font-extrabold text-lg leading-none text-blue-100/75" data-count-target="{{ $counts['selesai'] }}">{{ $counts['selesai'] }}</p>
                    <p class="text-[11px] text-blue-100/80 mt-1">Selesai</p>
                </div>
            </div>

            @auth
                @if(Auth::user()->canManageLiveEvents())
                    <a href="/live-events/create" class="px-4 py-3 rounded bg-white text-[#00175c] text-xs font-extrabold hover:bg-blue-50 transition-colors text-center">
                        + Umumkan Event
                    </a>
                @endif
            @endauth
        </div>
    </div>

    {{-- Filter Status Event Minimalis --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex flex-wrap gap-1.5 bg-white border border-slate-200 rounded-md p-1.5 text-xs">
            <a href="/live-events"
               class="px-3.5 py-2 rounded font-bold transition-colors {{ $statusFilter === 'all' ? 'bg-[#00175c] text-white' : 'text-slate-600 hover:bg-slate-100 hover:text-[#00175c]' }}">
                Semua ({{ $counts['total'] }})
            </a>
            <a href="/live-events?status=berlangsung"
               class="px-3.5 py-2 rounded font-bold transition-colors {{ $statusFilter === 'berlangsung' ? 'bg-[#00175c] text-white' : 'text-slate-600 hover:bg-slate-100 hover:text-[#00175c]' }}">
                Berlangsung ({{ $counts['berlangsung'] }})
            </a>
            <a href="/live-events?status=akan_datang"
               class="px-3.5 py-2 rounded font-bold transition-colors {{ $statusFilter === 'akan_datang' ? 'bg-[#00175c] text-white' : 'text-slate-600 hover:bg-slate-100 hover:text-[#00175c]' }}">
                Akan Datang ({{ $counts['akan_datang'] }})
            </a>
            <a href="/live-events?status=selesai"
               class="px-3.5 py-2 rounded font-bold transition-colors {{ $statusFilter === 'selesai' ? 'bg-[#00175c] text-white' : 'text-slate-600 hover:bg-slate-100 hover:text-[#00175c]' }}">
                Selesai ({{ $counts['selesai'] }})
            </a>
        </div>
    </div>

    {{-- Daftar Ringkas Kartu Event (Garis Besar Saja) --}}
    @if(isset($events) && $events->count() > 0)
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            @foreach($events as $event)
                @php
                    $isLive = $event->status === 'berlangsung';
                    $isUpcoming = $event->status === 'akan_datang';
                    $ringkas = $event->tagline
                        ?: ($event->deskripsi ? \Illuminate\Support\Str::limit(strip_tags($event->deskripsi), 110) : 'Klik untuk melihat rincian jadwal dan informasi acara.');
                @endphp
                <a href="/live-events/{{ $event->id }}"
                   style="--card-index: {{ $loop->index }};"
                   class="simple-event-card group relative bg-white border border-slate-200 rounded-md p-6 flex flex-col justify-between gap-5 overflow-hidden focus:outline-none focus-visible:ring-2 focus-visible:ring-[#00175c]">

                    {{-- Garis Aksen Tipis Animasi Saat Hover --}}
                    <span class="simple-event-card__line pointer-events-none absolute top-0 left-0 right-0 h-[3px] bg-[#00175c]"></span>

                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-3">
                            @if($isLive)
                                <span class="inline-flex items-center gap-2 px-2.5 py-1 rounded bg-[#00175c] text-white text-[11px] font-bold tracking-wide">
                                    <span class="relative inline-flex items-center justify-center w-2 h-2 rounded-full bg-white live-dot-ring"></span>
                                    <span>Sedang Berlangsung</span>
                                    <span class="inline-flex items-end gap-[2px] h-2.5 opacity-90" aria-hidden="true">
                                        <span class="live-eq-bar"></span>
                                        <span class="live-eq-bar"></span>
                                        <span class="live-eq-bar"></span>
                                    </span>
                                </span>
                            @elseif($isUpcoming)
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded bg-slate-100 text-[#00175c] text-[11px] font-bold">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#00175c]/50"></span>
                                    <span>Akan Datang</span>
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-1 rounded bg-slate-100 text-slate-500 text-[11px] font-semibold">
                                    Selesai
                                </span>
                            @endif

                            <span class="text-[11px] font-semibold text-slate-400 inline-flex items-center gap-1.5">
                                @if(Auth::check() && !Auth::user()->canManageLiveEvents() && $event->hasAdmin(Auth::id()))
                                    <span class="px-1.5 py-0.5 rounded bg-[#eff4f9] text-[#00175c] font-bold">Admin Panitia</span>
                                @endif
                                <span>{{ $event->jenis_label }}</span>
                            </span>
                        </div>

                        <div class="space-y-1.5">
                            <h2 class="text-base sm:text-lg font-extrabold text-[#00175c] leading-snug group-hover:text-[#0f348c] transition-colors">
                                {{ $event->judul }}
                            </h2>
                            <p class="text-xs sm:text-[13px] text-slate-500 leading-relaxed line-clamp-2">
                                {{ $ringkas }}
                            </p>
                        </div>
                    </div>

                    <div class="pt-3.5 border-t border-slate-100 flex items-center justify-between gap-3 text-xs">
                        <span class="text-slate-500 font-medium truncate">
                            {{ $event->mulai_at ? \Carbon\Carbon::parse($event->mulai_at)->translatedFormat('d M Y') : 'Jadwal menyusul' }}
                            @if($event->lokasi)
                                &middot; {{ \Illuminate\Support\Str::limit($event->lokasi, 26) }}
                            @endif
                        </span>

                        <span class="inline-flex items-center gap-1.5 font-extrabold text-[#00175c] shrink-0">
                            <span>Lihat Detail</span>
                            <span class="simple-event-card__arrow" aria-hidden="true">&rarr;</span>
                        </span>
                    </div>
                </a>
            @endforeach
        </div>
    @else
        <div class="bg-white border border-slate-200 rounded-md py-16 text-center space-y-4">
            <p class="text-sm font-semibold text-slate-500">Belum ada event pada kategori ini.</p>
            @auth
                @if(Auth::user()->canManageLiveEvents())
                    <a href="/live-events/create" class="btn-primary">+ Umumkan Event Baru</a>
                @endif
            @endauth
        </div>
    @endif

</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reducedMotion) return;

    document.querySelectorAll('[data-count-target]').forEach(function (el) {
        var target = parseInt(el.getAttribute('data-count-target'), 10);
        if (!target || target <= 0) return;
        var duration = 450;
        var start = performance.now();
        function tick(now) {
            var p = Math.min(1, (now - start) / duration);
            var eased = 1 - Math.pow(1 - p, 3);
            el.textContent = String(Math.round(target * eased));
            if (p < 1) requestAnimationFrame(tick);
        }
        el.textContent = '0';
        requestAnimationFrame(tick);
    });
});
</script>
@endpush
