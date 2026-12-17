@extends('layouts.app')
@section('title', 'Jadwal Piket GDS Saya')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-10">

    <div>
        <a href="/piket" class="inline-flex items-center min-h-[44px] text-sm font-medium text-slate-600 hover:text-[#00175c]">
            Kembali ke Jadwal Piket
        </a>
        <h1 class="text-2xl font-bold text-slate-900 mt-2">Jadwal Piketku: {{ Auth::user()->name }}</h1>
        <p class="text-sm text-slate-600 mt-1">Piket pagi pukul 05.50 - 07.15 WIB di gerbang sekolah.</p>
    </div>

    @php
        $nextPiket = $piket->first();
        $isToday = $nextPiket && \Carbon\Carbon::parse($nextPiket->tanggal)->isToday();
        $isTomorrow = $nextPiket && \Carbon\Carbon::parse($nextPiket->tanggal)->isTomorrow();
    @endphp

    <div class="border-y border-slate-200 py-6">
        @if($nextPiket)
            <p class="text-xs font-semibold text-slate-500">
                {{ $isToday ? 'Jadwal hari ini' : ($isTomorrow ? 'Jadwal besok pagi' : 'Jadwal terdekat') }}
            </p>
            <p class="text-2xl font-bold text-slate-900 mt-2">
                {{ \Carbon\Carbon::parse($nextPiket->tanggal)->isoFormat('dddd, D MMMM Y') }}
            </p>
            <p class="text-sm text-slate-600 mt-2">
                Shift {{ $nextPiket->shift }} (05.50 - 07.15 WIB)
                @if($nextPiket->jobdesk)
                    &bull; <strong>{{ $nextPiket->jobdesk }}</strong>
                @endif
                @if($nextPiket->penempatan)
                    ({{ $nextPiket->penempatan }})
                @endif
                &bull; {{ \Carbon\Carbon::parse($nextPiket->tanggal)->diffForHumans() }}
            </p>
        @else
            <p class="text-sm text-slate-600">Tidak ada jadwal piket mendatang untuk akun Anda.</p>
            <a href="/piket" class="btn-secondary mt-4">Lihat Semua Jadwal</a>
        @endif
    </div>

    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-base font-bold text-slate-900">Daftar Jadwal</h2>
            <span class="text-xs text-slate-500">{{ $piket->count() }} jadwal</span>
        </div>

        @if($piket->count() > 0)
            <div class="divide-y divide-slate-200 border-t border-slate-200">
                @foreach($piket as $p)
                    @php
                        $tgl = \Carbon\Carbon::parse($p->tanggal);
                        $isIni = $tgl->isToday();
                    @endphp
                    <div class="py-4 flex items-center justify-between gap-4">
                        <div>
                            <p class="text-sm font-bold text-slate-900">
                                {{ $tgl->isoFormat('dddd, D MMMM Y') }}
                                @if($isIni)
                                    <span class="text-xs font-semibold text-[#00175c]">(Hari ini)</span>
                                @endif
                            </p>
                            <p class="text-xs text-slate-600 mt-1">
                                Shift {{ $p->shift }}
                                @if($p->jobdesk)
                                    &bull; <strong class="text-[#00175c]">{{ $p->jobdesk }}</strong>
                                @endif
                                @if($p->penempatan)
                                    &bull; {{ $p->penempatan }}
                                @endif
                                &bull; {{ $p->user?->role_label ?? 'Petugas GDS' }}
                            </p>
                        </div>
                        <span class="text-xs text-slate-500 shrink-0">{{ $tgl->diffForHumans() }}</span>
                    </div>
                @endforeach
            </div>
        @else
            <p class="py-8 text-sm text-slate-500 border-t border-slate-200">Belum ada riwayat jadwal piket.</p>
        @endif
    </div>

</div>
@endsection
