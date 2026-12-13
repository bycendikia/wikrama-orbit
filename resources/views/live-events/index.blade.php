@extends('layouts.app')
@section('title', 'Live Events OSIS')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-10">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Live Events OSIS</h1>
            <p class="text-sm text-slate-600 mt-1">Pemilu dan voting resmi OSIS Wikrama.</p>
        </div>

        @auth
            @if(in_array(Auth::user()->role, ['dewan_harian', 'pembina', 'dewan_penasihat', 'koordinator_bidang']))
                <a href="/live-events/create" class="btn-primary shrink-0">Buat Event</a>
            @endif
        @endauth
    </div>

    @if(isset($events) && $events->count() > 0)
        <div class="divide-y divide-slate-200 border-t border-slate-200">
            @foreach($events as $event)
                @php
                    $jenisLabels = [
                        'pemilu'      => 'Pemilu',
                        'lomba'       => 'Lomba',
                        'voting_umum' => 'Voting Umum',
                    ];
                    $statusLabels = [
                        'akan_datang' => 'Akan datang',
                        'berlangsung' => 'Berlangsung',
                        'selesai'     => 'Selesai',
                    ];
                @endphp
                <div class="py-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="space-y-1.5">
                        <div class="text-xs font-medium text-slate-500">
                            {{ $jenisLabels[$event->jenis] ?? 'Voting' }} &bull; {{ $statusLabels[$event->status] ?? 'Akan datang' }}
                        </div>
                        <h2 class="text-base font-bold text-slate-900">{{ $event->judul }}</h2>
                        @if($event->mulai_at || $event->selesai_at)
                            <p class="text-xs text-slate-500">
                                {{ $event->mulai_at ? \Carbon\Carbon::parse($event->mulai_at)->translatedFormat('d M Y, H:i') : '-' }}
                                @if($event->selesai_at)
                                    s.d. {{ \Carbon\Carbon::parse($event->selesai_at)->translatedFormat('d M Y, H:i') }}
                                @endif
                            </p>
                        @endif
                    </div>
                    <a href="/live-events/{{ $event->id }}" class="btn-secondary shrink-0">Buka Event</a>
                </div>
            @endforeach
        </div>
    @else
        <div class="py-12 text-center space-y-4">
            <p class="text-sm text-slate-600">Belum ada event tersedia.</p>
            @auth
                @if(in_array(Auth::user()->role, ['dewan_harian', 'pembina', 'dewan_penasihat', 'koordinator_bidang']))
                    <a href="/live-events/create" class="btn-primary">Buat Event</a>
                @endif
            @endauth
        </div>
    @endif

</div>
@endsection
