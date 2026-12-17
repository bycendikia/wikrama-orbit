@extends('layouts.app')
@section('title', 'Ringkasan Akun')
@section('main_class', 'bg-[#eff4f9]')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-10">

    <div class="bg-[#00175c] text-white rounded p-6 md:p-8 flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div class="space-y-2">
            <p class="text-xs font-bold uppercase tracking-widest text-[#6194d3]">Portal WIKRAMA-ORBIT &bull; SMKS Wikrama Bogor</p>
            <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight">
                Halo {{ $firstName }}, {{ $greeting }}!
            </h1>
            <div class="flex flex-wrap items-center gap-2 text-xs text-blue-100 pt-1">
                <span class="px-2.5 py-1 rounded-sm bg-white/15 font-bold text-white">{{ $user->role_label }}</span>
                @if($user->seksiBidang)
                    <span class="px-2.5 py-1 rounded-sm bg-[#6194d3]/30 font-semibold">Sekbid {{ $user->seksiBidang->nomor }}</span>
                @endif
                @if($user->angkatan)
                    <span class="px-2.5 py-1 rounded-sm bg-white/10 font-semibold">Angk. {{ $user->angkatan->nomor }}</span>
                @endif
                @if($user->jenis_kelamin)
                    <span>&bull; {{ $user->jenis_kelamin_label }}</span>
                @endif
                @if($user->nis)
                    <span>NIS: {{ $user->nis }}</span>
                @endif
                @if($user->rombel)
                    <span>&bull; {{ $user->rombel->nama }}</span>
                @endif
                @if($user->rayon)
                    <span>&bull; {{ $user->rayon->nama }}</span>
                @endif
            </div>
        </div>

        <div class="flex flex-wrap gap-2.5 shrink-0">
            <a href="/aspirasi" class="px-4 py-2.5 rounded-sm bg-white text-[#00175c] text-xs font-extrabold hover:bg-[#dbe6f6] transition-colors">
                Aspirasi MPR
            </a>
            <a href="/live-events" class="px-4 py-2.5 rounded-sm bg-[#6194d3] text-white text-xs font-extrabold hover:bg-[#4e80be] transition-colors">
                Live Events
            </a>
            @if($user->isOrganisasi() && !$user->isMpr())
                <a href="/dashboard" class="px-4 py-2.5 rounded-sm bg-white/15 text-white text-xs font-extrabold hover:bg-white/25 transition-colors">
                    Dashboard Proker
                </a>
            @endif
        </div>
    </div>

    @if($user->role === 'warga')
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <div class="bg-white rounded p-5 space-y-2">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Aspirasi Saya</p>
                <p class="text-3xl font-extrabold text-[#00175c]">{{ $myAspirasiCount }}</p>
                <a href="/aspirasi" class="inline-block text-xs font-bold text-[#1d4ed8] hover:underline">Kirim atau pantau aspirasi &rarr;</a>
            </div>
            <div class="bg-white rounded border border-slate-200 p-5 space-y-2">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Event &amp; Agenda Aktif</p>
                <p class="text-3xl font-extrabold text-[#00175c]">{{ $stats['event_aktif'] }} <span class="text-xs font-semibold text-slate-500">+ {{ $stats['event_mendatang'] }} segera</span></p>
                <a href="/live-events" class="inline-block text-xs font-bold text-[#1d4ed8] hover:underline">Lihat rundown &amp; bagan event &rarr;</a>
            </div>
            <div class="bg-white rounded p-5 space-y-2">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Struktur OSIS-MPR</p>
                <p class="text-3xl font-extrabold text-[#00175c]">10 Sekbid</p>
                <a href="/organisasi" class="inline-block text-xs font-bold text-[#1d4ed8] hover:underline">Kenali pengurus &amp; sekbid &rarr;</a>
            </div>
        </div>
    @else
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-5">
            @if(!$user->isMpr())
                <div class="bg-white rounded p-5 space-y-1.5">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Proker Berjalan</p>
                    <p class="text-3xl font-extrabold text-[#00175c]">{{ $stats['proker_berjalan'] }} <span class="text-sm font-semibold text-slate-400">/ {{ $stats['total_proker'] }}</span></p>
                    <a href="/dashboard" class="inline-block text-xs font-bold text-[#1d4ed8] hover:underline">Buka Papan Kanban &rarr;</a>
                </div>
            @endif

            <div class="bg-white rounded p-5 space-y-1.5">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Aspirasi Menunggu</p>
                <p class="text-3xl font-extrabold text-[#00175c]">{{ $stats['aspirasi_menunggu'] }}</p>
                <a href="/aspirasi" class="inline-block text-xs font-bold text-[#1d4ed8] hover:underline">
                    {{ $user->canReplyAspirasi() ? 'Tanggapi aspirasi' : 'Lihat aspirasi' }} &rarr;
                </a>
            </div>

            <div class="bg-white rounded border border-slate-200 p-5 space-y-1.5">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Event &amp; Agenda Sekolah</p>
                <p class="text-3xl font-extrabold text-[#00175c]">{{ $stats['event_aktif'] }} <span class="text-xs font-semibold text-slate-500">+ {{ $stats['event_mendatang'] }} segera</span></p>
                <a href="/live-events" class="inline-block text-xs font-bold text-[#1d4ed8] hover:underline">Lihat info, rundown &amp; bagan &rarr;</a>
            </div>

            @if($user->canManageKeuangan())
                <div class="bg-white rounded p-5 space-y-1.5">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Saldo Kas OSIS</p>
                    <p class="text-2xl font-extrabold text-[#047857]">Rp {{ number_format($saldoKas ?? 0, 0, ',', '.') }}</p>
                    <a href="/keuangan" class="inline-block text-xs font-bold text-[#1d4ed8] hover:underline">Kelola keuangan &rarr;</a>
                </div>
            @elseif($user->canBeScheduledInGds())
                <div class="bg-white rounded p-5 space-y-1.5">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Piket GDS Terdekat</p>
                    <p class="text-base font-extrabold text-[#00175c]">
                        {{ $myNextPiket ? \Carbon\Carbon::parse($myNextPiket->tanggal)->isoFormat('ddd, D MMM') : 'Belum terjadwal' }}
                    </p>
                    <a href="/piket" class="inline-block text-xs font-bold text-[#1d4ed8] hover:underline">Lihat jadwal GDS &rarr;</a>
                </div>
            @else
                <div class="bg-white rounded p-5 space-y-1.5">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Supervisi Proker</p>
                    <p class="text-base font-extrabold text-[#00175c]">Pembina OSIS</p>
                    <a href="/dashboard" class="inline-block text-xs font-bold text-[#1d4ed8] hover:underline">Beri masukan proker &rarr;</a>
                </div>
            @endif
        </div>

        <div class="bg-white rounded p-6 space-y-4">
            <h2 class="text-sm font-extrabold uppercase tracking-wider text-[#00175c]">Jalan Pintas Fitur Sesuai Hak Akses Anda</h2>
            <div class="flex flex-wrap gap-3">
                @if($user->canSubmitProker())
                    <a href="/dashboard" class="px-4 py-2.5 rounded-sm bg-[#00175c] text-white text-xs font-bold hover:bg-[#1d4ed8] transition-colors">+ Ajukan Proker / Proposal</a>
                @elseif(!$user->isMpr())
                    <a href="/dashboard" class="px-4 py-2.5 rounded-sm bg-[#dbe6f6] text-[#00175c] text-xs font-bold hover:bg-[#c8daf5] transition-colors">Lihat Papan Proker</a>
                @endif

                @if($user->canViewPiketGds() && !$user->isMpr())
                    <a href="/piket" class="px-4 py-2.5 rounded-sm bg-[#dbe6f6] text-[#00175c] text-xs font-bold hover:bg-[#c8daf5] transition-colors">
                        {{ $user->canManagePiketGds() ? 'Kelola Jadwal Piket GDS' : 'Lihat Jadwal Piket GDS' }}
                    </a>
                @endif

                @if($user->canWriteAbsensiGds())
                    <a href="/piket/absensi" class="px-4 py-2.5 rounded-sm bg-[#dbe6f6] text-[#00175c] text-xs font-bold hover:bg-[#c8daf5] transition-colors">Catat Absensi GDS</a>
                @endif

                @if($user->canWritePelanggaranGds())
                    <a href="/piket/pelanggaran" class="px-4 py-2.5 rounded-sm bg-[#fee2e2] text-[#b91c1c] text-xs font-bold hover:bg-[#fecaca] transition-colors">Catat Pelanggaran Siswa</a>
                @endif

                @if($user->canReplyAspirasi())
                    <a href="/aspirasi" class="px-4 py-2.5 rounded-sm bg-[#00175c] text-white text-xs font-bold hover:bg-[#1d4ed8] transition-colors">Balas Aspirasi Siswa</a>
                @endif

                @if($user->canManageKeuangan())
                    <a href="/keuangan" class="px-4 py-2.5 rounded-sm bg-[#d1fae5] text-[#047857] text-xs font-bold hover:bg-[#a7f3d0] transition-colors">Administrasi Keuangan</a>
                @endif

                @if(!$user->isMpr())
                    <a href="/monitoring" class="px-4 py-2.5 rounded-sm bg-[#dbe6f6] text-[#00175c] text-xs font-bold hover:bg-[#c8daf5] transition-colors">
                        {{ $user->canCruMembers() ? 'Kelola Database Anggota' : 'Lihat Database Anggota' }}
                    </a>
                @endif
                @if($user->canManageOrgMasters() || $user->canManageSchoolMasters())
                    <a href="/master-data" class="px-4 py-2.5 rounded-sm bg-[#dbe6f6] text-[#00175c] text-xs font-bold hover:bg-[#c8daf5] transition-colors">
                        Kelola Data Master
                    </a>
                @endif
            </div>
        </div>
    @endif

    @if(isset($activeEvents) && $activeEvents->count() > 0)
        <div class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-[#1d4ed8]">Info Kegiatan OSIS &amp; Sekolah</p>
                    <h2 class="text-lg font-extrabold text-[#00175c]">Event Berlangsung &amp; Agenda Terdekat</h2>
                </div>
                <a href="/live-events" class="text-xs font-bold text-[#1d4ed8] hover:underline">Lihat Semua Event, Rundown &amp; Bagan &rarr;</a>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($activeEvents as $ev)
                    <a href="/live-events/{{ $ev->id }}" class="bg-white rounded border border-slate-200 border-l-4 {{ $ev->status === 'berlangsung' ? 'border-l-emerald-600' : 'border-l-[#1d4ed8]' }} p-5 hover:bg-[#f8fbff] transition-colors space-y-3 block">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-[11px]">
                            <span class="px-2 py-0.5 rounded-sm font-extrabold uppercase {{ $ev->status === 'berlangsung' ? 'bg-emerald-100 text-emerald-800' : 'bg-[#dbe6f6] text-[#00175c]' }}">
                                {{ $ev->status === 'berlangsung' ? 'Sedang Berlangsung' : 'Akan Datang' }}
                            </span>
                            <span class="font-semibold text-slate-500 inline-flex items-center gap-1.5">
                                @if(!$user->canManageLiveEvents() && $ev->hasAdmin($user->id))
                                    <span class="px-1.5 py-0.5 rounded bg-[#dbe6f6] text-[#00175c] font-bold">Admin Event</span>
                                @endif
                                <span>{{ $ev->jenis_label }}</span>
                            </span>
                        </div>
                        <div>
                            <h3 class="text-sm font-extrabold text-[#00175c] leading-snug">{{ $ev->judul }}</h3>
                            @if($ev->tagline)
                                <p class="text-xs text-slate-600 mt-1 line-clamp-2">{{ $ev->tagline }}</p>
                            @endif
                        </div>
                        <div class="flex flex-wrap items-center gap-3 text-[11px] text-slate-600 pt-1 border-t border-slate-100">
                            @if($ev->lokasi)
                                <span>Lokasi: <strong class="text-slate-800">{{ $ev->lokasi }}</strong></span>
                            @endif
                            <span>&bull; {{ $ev->rundowns_count }} Sesi Rundown</span>
                            @if($ev->isPerlombaan() && $ev->bagans_count > 0)
                                <span>&bull; {{ $ev->bagans_count }} Laga Bagan</span>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-extrabold text-[#00175c]">10 Seksi Bidang OSIS SMKS Wikrama Bogor</h2>
            <a href="/organisasi" class="text-xs font-bold text-[#1d4ed8] hover:underline">Lihat Struktur Lengkap &rarr;</a>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
            @foreach($sekbids as $sb)
                <a href="/organisasi/sekbid/{{ $sb->nomor }}" class="bg-white rounded p-4 hover:bg-[#dbe6f6]/50 transition-colors space-y-2 block">
                    <div class="flex items-center justify-between">
                        <span class="px-2 py-0.5 rounded-sm bg-[#00175c] text-white text-[11px] font-extrabold">Sekbid {{ $sb->nomor }}</span>
                        @if($user->canEditSekbid($sb->nomor))
                            <span class="text-[11px] font-bold text-[#1d4ed8]">Edit &rarr;</span>
                        @endif
                    </div>
                    <h3 class="text-xs font-extrabold text-[#00175c] leading-snug">{{ $sb->nama }}</h3>
                    <p class="text-[11px] text-slate-600 line-clamp-2">{{ $sb->deskripsi }}</p>
                </a>
            @endforeach
        </div>
    </div>

</div>
@endsection
