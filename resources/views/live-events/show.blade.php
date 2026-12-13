@extends('layouts.app')
@section('title', $event->judul ?? 'Detail Event')

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-10">

    <div>
        <a href="/live-events" class="inline-flex items-center min-h-[44px] text-sm font-medium text-slate-600 hover:text-[#00175c]">
            Kembali ke Live Events
        </a>
    </div>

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
        $totalSuara = isset($options) ? $options->sum('jumlah_suara') : 0;
    @endphp

    <div class="space-y-3 border-b border-slate-200 pb-6">
        <p class="text-xs font-medium text-slate-500">
            {{ $jenisLabels[$event->jenis] ?? 'Voting' }} &bull; {{ $statusLabels[$event->status] ?? 'Akan datang' }}
        </p>
        <h1 class="text-2xl font-bold text-slate-900">{{ $event->judul }}</h1>
        @if($event->deskripsi)
            <p class="text-sm text-slate-600 leading-relaxed">{{ $event->deskripsi }}</p>
        @endif
        @if($event->mulai_at || $event->selesai_at)
            <p class="text-xs text-slate-500">
                {{ $event->mulai_at ? \Carbon\Carbon::parse($event->mulai_at)->translatedFormat('d M Y, H:i') : '-' }}
                @if($event->selesai_at)
                    s.d. {{ \Carbon\Carbon::parse($event->selesai_at)->translatedFormat('d M Y, H:i') }}
                @endif
            </p>
        @endif
    </div>

    @if($event->status === 'berlangsung')
        @auth
            @if(!$sudah_vote)
                <div class="border-b border-slate-200 pb-8">
                    <h2 class="text-base font-bold text-slate-900 mb-4">Pilih Kandidat</h2>
                    <form method="POST" action="/live-events/{{ $event->id }}/vote" class="space-y-3">
                        @csrf
                        @forelse($options ?? [] as $option)
                            <label class="flex items-center gap-3 border border-slate-200 rounded-lg px-4 min-h-[48px] hover:border-slate-400">
                                <input type="radio" name="option_id" value="{{ $option->id }}" class="w-4 h-4" required>
                                <span class="text-sm font-medium text-slate-900">{{ $option->nama_kandidat ?? $option->nama }}</span>
                            </label>
                        @empty
                            <p class="text-sm text-slate-500">Belum ada kandidat.</p>
                        @endforelse

                        @if(isset($options) && $options->count() > 0)
                            <div class="pt-3">
                                <button type="submit" class="btn-primary w-full">Kirim Suara</button>
                            </div>
                        @endif
                    </form>
                </div>
            @else
                <div class="border border-slate-200 rounded-lg px-5 py-4">
                    <p class="text-sm font-semibold text-slate-900">Suara Anda sudah tercatat.</p>
                </div>
            @endif
        @else
            <div class="border border-slate-200 rounded-lg px-5 py-4">
                <p class="text-sm text-slate-700"><a href="/login" class="font-semibold text-[#00175c] underline">Masuk</a> untuk memberikan suara.</p>
            </div>
        @endauth
    @endif

    <div class="space-y-5">
        <div class="flex items-center justify-between">
            <h2 class="text-base font-bold text-slate-900">Perolehan Suara</h2>
            <a href="{{ request()->fullUrl() }}" class="btn-secondary text-xs">Muat Ulang</a>
        </div>

        @if(isset($options) && $options->count() > 0)
            <div class="space-y-4">
                @foreach($options as $option)
                    @php
                        $pct = $totalSuara > 0 ? round(($option->jumlah_suara / $totalSuara) * 100) : 0;
                    @endphp
                    <div>
                        <div class="flex items-center justify-between text-sm mb-1.5">
                            <span class="font-medium text-slate-900">{{ $option->nama_kandidat ?? $option->nama }}</span>
                            <span class="text-xs text-slate-600">{{ $pct }}% ({{ $option->jumlah_suara }} suara)</span>
                        </div>
                        <div class="w-full bg-slate-100 rounded-full h-2">
                            <div class="bg-[#00175c] rounded-full h-2" style="width: {{ $pct }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="pt-4 border-t border-slate-200 flex items-center justify-between text-sm">
                <span class="text-slate-600">Total suara</span>
                <span class="font-bold text-slate-900">{{ $totalSuara }}</span>
            </div>
        @else
            <p class="text-sm text-slate-500">Belum ada suara masuk.</p>
        @endif
    </div>

    @auth
        @if(in_array(Auth::user()->role, ['dewan_harian', 'pembina', 'dewan_penasihat']))
            <div class="pt-6 border-t border-slate-200">
                <h2 class="text-base font-bold text-slate-900 mb-3">Ubah Status Event</h2>
                <form method="POST" action="/live-events/{{ $event->id }}/status" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                    @csrf
                    @method('PATCH')
                    <label class="sr-only" for="event-status">Status event</label>
                    <select id="event-status" name="status" class="form-input sm:max-w-xs">
                        <option value="akan_datang" {{ $event->status === 'akan_datang' ? 'selected' : '' }}>Akan datang</option>
                        <option value="berlangsung" {{ $event->status === 'berlangsung' ? 'selected' : '' }}>Berlangsung</option>
                        <option value="selesai" {{ $event->status === 'selesai' ? 'selected' : '' }}>Selesai</option>
                    </select>
                    <button type="submit" class="btn-primary">Simpan</button>
                </form>
            </div>
        @endif
    @endauth

</div>
@endsection
