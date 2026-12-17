@extends('layouts.app')
@section('title', $event->judul ?? 'Detail Event')
@section('main_class', 'bg-[#eff4f9]')

@section('content')
@php
    $canManageEvent = Auth::check() && Auth::user()->canManageEvent($event);
    $isSuperEventOwner = Auth::check() && Auth::user()->canManageLiveEvents();
@endphp
<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">

    <div class="flex items-center justify-between gap-4">
        <a href="/live-events" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#00175c] hover:underline">
            &larr; Kembali ke Semua Live Event
        </a>
        <div class="flex flex-wrap gap-2 text-xs">
            <a href="#section-rundown" class="px-3 py-1.5 rounded-sm bg-white border border-slate-200 font-bold text-[#00175c] hover:bg-[#dbe6f6]">Rundown ({{ $event->rundowns->count() }})</a>
            @if($event->isPerlombaan())
                <a href="#section-bagan" class="px-3 py-1.5 rounded-sm bg-white border border-slate-200 font-bold text-[#00175c] hover:bg-[#dbe6f6]">Bagan ({{ $event->bagans->count() }})</a>
            @endif
            @if($event->is_voting_aktif)
                <a href="#section-voting" class="px-3 py-1.5 rounded-sm bg-amber-100 border border-amber-300 font-bold text-amber-900">E-Voting</a>
            @endif
        </div>
    </div>

    {{-- HERO EVENT HEADER --}}
    <div class="bg-[#00175c] text-white rounded p-6 md:p-8 space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="px-2.5 py-1 rounded-sm font-extrabold uppercase tracking-wide {{ $event->status === 'berlangsung' ? 'bg-emerald-500 text-white' : ($event->status === 'akan_datang' ? 'bg-[#6194d3] text-white' : 'bg-white/20 text-white') }}">
                    {{ $event->status_label }}
                </span>
                <span class="px-2.5 py-1 rounded-sm bg-white/15 font-bold">{{ $event->jenis_label }}</span>
                @if($event->seksiBidang)
                    <span class="px-2.5 py-1 rounded-sm bg-white/10 font-semibold">Penyelenggara: Sekbid {{ $event->seksiBidang->nomor }}</span>
                @endif
            </div>

            @if($event->creator || $event->admins->isNotEmpty() || ($canManageEvent && !$isSuperEventOwner))
                <div class="flex flex-wrap items-center gap-2 text-xs text-blue-200">
                    @if($canManageEvent && !$isSuperEventOwner)
                        <span class="px-2.5 py-0.5 rounded-sm bg-white text-[#00175c] font-extrabold">Anda Admin Panitia Event Ini</span>
                    @endif
                    @if($event->admins->isNotEmpty())
                        <span>Panitia/Admin: {{ $event->admins->pluck('name')->implode(', ') }}</span>
                    @endif
                    @if($event->creator)
                        <span>&bull; Dipublikasikan oleh {{ $event->creator->name }}</span>
                    @endif
                </div>
            @endif
        </div>

        <div class="space-y-2">
            <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight">{{ $event->judul }}</h1>
            @if($event->tagline)
                <p class="text-sm font-semibold text-[#93c5fd]">{{ $event->tagline }}</p>
            @endif
            @if($event->deskripsi)
                <p class="text-xs sm:text-sm text-blue-100 leading-relaxed max-w-4xl pt-1">{{ $event->deskripsi }}</p>
            @endif
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 pt-2">
            <div class="bg-white/10 rounded-sm p-3.5">
                <p class="text-[10px] font-bold uppercase tracking-wider text-blue-200">Jadwal Pelaksanaan</p>
                <p class="text-xs font-bold text-white mt-1">
                    {{ $event->mulai_at ? \Carbon\Carbon::parse($event->mulai_at)->translatedFormat('d M Y, H:i') . ' WIB' : 'Akan diumumkan' }}
                    @if($event->selesai_at)
                        <span class="block text-blue-200 font-normal mt-0.5">s.d. {{ \Carbon\Carbon::parse($event->selesai_at)->translatedFormat('d M Y, H:i') }} WIB</span>
                    @endif
                </p>
            </div>
            <div class="bg-white/10 rounded-sm p-3.5">
                <p class="text-[10px] font-bold uppercase tracking-wider text-blue-200">Lokasi Kegiatan</p>
                <p class="text-xs font-bold text-white mt-1">{{ $event->lokasi ?: 'Kampus Utama SMKS Wikrama Bogor' }}</p>
            </div>
            <div class="bg-white/10 rounded-sm p-3.5 flex items-center justify-between gap-2">
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-wider text-blue-200">Kelengkapan Info</p>
                    <p class="text-xs font-bold text-white mt-1">
                        {{ $event->rundowns->count() }} Sesi Rundown
                        @if($event->isPerlombaan())
                            &bull; {{ $event->bagans->count() }} Laga Bagan
                        @endif
                    </p>
                </div>
                @if($event->link_pendaftaran)
                    <a href="{{ $event->link_pendaftaran }}" target="_blank" rel="noopener"
                       class="px-3 py-2 rounded-sm bg-white text-[#00175c] text-xs font-extrabold hover:bg-[#dbe6f6] shrink-0">
                        Daftar / Info &rarr;
                    </a>
                @endif
            </div>
        </div>
    </div>

    {{-- SECTION 1: RUNDOWN ACARA --}}
    <section id="section-rundown" class="bg-white border border-slate-200 rounded p-6 space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-200 pb-4">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-[#1d4ed8]">Susunan Waktu &amp; Sesi</p>
                <h2 class="text-lg font-extrabold text-[#00175c]">1. Rundown Acara</h2>
            </div>
            <span class="px-3 py-1 rounded-sm bg-[#dbe6f6] text-[#00175c] text-xs font-bold">{{ $event->rundowns->count() }} Sesi Terjadwal</span>
        </div>

        @if($event->rundowns->count() > 0)
            <div class="relative pl-6 border-l-2 border-[#00175c]/25 space-y-4">
                @foreach($event->rundowns as $idx => $rd)
                    <div class="relative bg-[#eff4f9] rounded p-4 border border-slate-200">
                        <span class="absolute -left-[31px] top-4 w-3.5 h-3.5 rounded-full bg-[#00175c] border-2 border-white"></span>
                        <div class="flex flex-col md:flex-row md:items-start justify-between gap-3">
                            <div class="space-y-1.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2.5 py-0.5 rounded-sm bg-[#00175c] text-white font-mono text-xs font-bold">
                                        {{ $rd->waktu_mulai }}{{ $rd->waktu_selesai ? ' - ' . $rd->waktu_selesai : '' }} WIB
                                    </span>
                                    @if($rd->lokasi_sesi)
                                        <span class="px-2 py-0.5 rounded-sm bg-white border border-slate-200 text-xs font-semibold text-slate-700">
                                            {{ $rd->lokasi_sesi }}
                                        </span>
                                    @endif
                                </div>
                                <h3 class="text-sm font-extrabold text-slate-900">{{ $rd->judul_sesi }}</h3>
                                @if($rd->pengisi_acara)
                                    <p class="text-xs font-semibold text-[#1d4ed8]">PIC / Pengisi: {{ $rd->pengisi_acara }}</p>
                                @endif
                                @if($rd->keterangan)
                                    <p class="text-xs text-slate-600">{{ $rd->keterangan }}</p>
                                @endif
                            </div>

                            @if($canManageEvent)
                                <form method="POST" action="{{ route('live-events.rundown.destroy', [$event->id, $rd->id]) }}" onsubmit="return confirm('Hapus sesi rundown ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-bold text-red-600 hover:underline shrink-0">Hapus</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <p class="text-sm text-slate-500 py-4 text-center bg-slate-50 rounded">Belum ada rundown acara yang ditambahkan.</p>
        @endif

        @if($canManageEvent)
            <form method="POST" action="{{ route('live-events.rundown.store', $event->id) }}" class="bg-[#dbe6f6]/50 border border-[#00175c]/15 rounded p-4 space-y-3">
                    @csrf
                    <p class="text-xs font-extrabold text-[#00175c]">+ Tambah Sesi Rundown Baru</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5">
                        <div>
                            <label class="form-label" for="rd_mulai">Mulai</label>
                            <input id="rd_mulai" type="text" name="waktu_mulai" placeholder="08:00" class="form-input" required>
                        </div>
                        <div>
                            <label class="form-label" for="rd_selesai">Selesai</label>
                            <input id="rd_selesai" type="text" name="waktu_selesai" placeholder="09:30" class="form-input">
                        </div>
                        <div class="lg:col-span-2">
                            <label class="form-label" for="rd_judul">Judul Sesi</label>
                            <input id="rd_judul" type="text" name="judul_sesi" placeholder="Opening / Pertandingan / Seminar" class="form-input" required>
                        </div>
                        <div>
                            <label class="form-label" for="rd_lokasi">Lokasi Pos</label>
                            <input id="rd_lokasi" type="text" name="lokasi_sesi" placeholder="Aula / Lapangan" class="form-input">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 items-end">
                        <div>
                            <label class="form-label" for="rd_pengisi">Pengisi / PIC</label>
                            <input id="rd_pengisi" type="text" name="pengisi_acara" placeholder="Sekbid / MC / Pembicara" class="form-input">
                        </div>
                        <div>
                            <label class="form-label" for="rd_ket">Keterangan (Opsional)</label>
                            <input id="rd_ket" type="text" name="keterangan" placeholder="Catatan sesi" class="form-input">
                        </div>
                    <button type="submit" class="btn-primary text-xs">+ Simpan Sesi Rundown</button>
                </div>
            </form>
        @endif
    </section>

    {{-- SECTION 2: BAGAN PERTANDINGAN (KHUSUS EVENT PERLOMBAAN / TURNAMEN) --}}
    @if($event->isPerlombaan())
        <section id="section-bagan" class="bg-white border border-slate-200 rounded p-6 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-200 pb-4">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#1d4ed8]">Turnamen &amp; Bagan Pertandingan</p>
                    <h2 class="text-lg font-extrabold text-[#00175c]">2. Bagan Perlombaan</h2>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @if($event->bagan_format)
                        <span class="px-3 py-1 rounded-sm bg-[#00175c] text-white text-xs font-bold">{{ $event->bagan_format_label }}</span>
                    @endif
                    <span class="px-3 py-1 rounded-sm bg-[#dbe6f6] text-[#00175c] text-xs font-bold">{{ $event->bagans->count() }} Pertandingan</span>
                    @if($canManageEvent && $event->bagans->count() > 0)
                        <form method="POST" action="{{ route('live-events.bagan.reset', $event->id) }}" onsubmit="return confirm('Kosongkan seluruh bagan pertandingan pada event ini?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-2.5 py-1 rounded-sm bg-red-50 text-red-700 text-xs font-bold hover:bg-red-100">Reset Bagan</button>
                        </form>
                    @endif
                </div>
            </div>

            @if($event->bagans->count() > 0)
                @include('live-events.partials.bracket-stage', ['canManageEvent' => $canManageEvent])
            @else
                <p class="text-sm text-slate-500 py-6 text-center bg-slate-50 border border-dashed border-slate-200 rounded">
                    Belum ada bagan pertandingan. Gunakan generator bagan otomatis di bawah untuk membuat jadwal dan pohon turnamen secara instan.
                </p>
            @endif

            @if($canManageEvent)
                <div class="space-y-4 pt-2 border-t border-slate-200">
                        <form method="POST" action="{{ route('live-events.bagan.generate', $event->id) }}"
                              @if($event->bagans->count() > 0) onsubmit="return confirm('Membuat bagan baru akan menggantikan susunan bagan saat ini. Lanjutkan?');" @endif
                              class="bg-[#eff4f9] border border-[#00175c]/15 rounded p-5 space-y-4">
                            @csrf
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <h3 class="text-sm font-extrabold text-[#00175c]">Generator Bagan Otomatis Pintar</h3>
                                    <p class="text-xs text-slate-600 mt-0.5">Pilih jenis sistem turnamen dan daftar/jumlah tim &mdash; BYE, seeding, fase grup, maupun penjadwalan dibuat otomatis.</p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div class="md:col-span-2">
                                    <label class="form-label" for="gen_format">Sistem / Jenis Bagan Turnamen</label>
                                    <select id="gen_format" name="bagan_format" class="form-input text-xs font-semibold" onchange="updateBaganGeneratorUI()" required>
                                        <option value="single_elimination" {{ ($bracketFormat ?? 'single_elimination') === 'single_elimination' ? 'selected' : '' }}>Sistem Gugur (Single Elimination / Knockout + Auto BYE)</option>
                                        <option value="double_elimination" {{ ($bracketFormat ?? '') === 'double_elimination' ? 'selected' : '' }}>Gugur Ganda (Double Elimination: Upper + Lower Bracket + Grand Final)</option>
                                        <option value="round_robin" {{ ($bracketFormat ?? '') === 'round_robin' ? 'selected' : '' }}>Liga / Kompetisi Penuh (Round Robin + Klasemen Otomatis)</option>
                                        <option value="group_knockout" {{ ($bracketFormat ?? '') === 'group_knockout' ? 'selected' : '' }}>Fase Grup + Babak Gugur (Format Piala Dunia + Sinkron Klasemen)</option>
                                        <option value="swiss" {{ ($bracketFormat ?? '') === 'swiss' ? 'selected' : '' }}>Sistem Swiss (Pairing Poin Setara Anti-Rematch + Buchholz)</option>
                                    </select>
                                    <p id="genFormatHint" class="text-[11px] text-slate-500 mt-1.5"></p>
                                </div>

                                <div>
                                    <label class="form-label" for="gen_team_count">Jumlah Tim Otomatis</label>
                                    <div class="flex gap-2">
                                        <input id="gen_team_count" name="team_count" type="number" min="2" max="64" value="{{ count($event->bagan_config['teams'] ?? []) ?: 8 }}" class="form-input text-xs">
                                        <button type="button" onclick="fillSequentialTeams('gen_team_count', 'gen_teams_text')" class="px-3 py-1.5 rounded-sm bg-white border border-slate-300 text-xs font-bold text-[#00175c] hover:bg-slate-50 shrink-0">
                                            Isi N Tim
                                        </button>
                                    </div>
                                    <p class="text-[10px] text-slate-500 mt-1">Boleh kosongkan daftar tim jika ingin pakai angka saja (`Tim 1..N`).</p>
                                </div>
                            </div>

                            {{-- Opsi Tambahan Dinamis Berdasarkan Sistem Bagan --}}
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-center bg-white border border-slate-200 rounded p-3 text-xs">
                                <label class="inline-flex items-center gap-2 font-semibold text-slate-700 cursor-pointer">
                                    <input type="checkbox" name="shuffle" value="1" class="w-4 h-4 accent-[#00175c]">
                                    Acak Undian Urutan Tim
                                </label>

                                <label id="optThirdPlaceWrap" class="inline-flex items-center gap-2 font-semibold text-slate-700 cursor-pointer">
                                    <input type="checkbox" name="third_place" value="1" checked class="w-4 h-4 accent-[#00175c]">
                                    Sertakan Perebutan Juara 3
                                </label>

                                <div id="optGroupWrap" class="hidden sm:col-span-2 grid grid-cols-2 gap-2">
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1" for="gen_groups">Jumlah Grup</label>
                                        <select id="gen_groups" name="group_count" class="form-input text-xs py-1">
                                            <option value="auto" selected>Otomatis Pintar</option>
                                            <option value="2">2 Grup (A-B)</option>
                                            <option value="4">4 Grup (A-D)</option>
                                            <option value="8">8 Grup (A-H)</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1" for="gen_adv">Lolos Per Grup</label>
                                        <select id="gen_adv" name="advance_per_group" class="form-input text-xs py-1">
                                            <option value="2" selected>Top 2 (Juara &amp; Runner-up)</option>
                                            <option value="1">Top 1 (Juara Grup)</option>
                                        </select>
                                    </div>
                                </div>

                                <div id="optSwissWrap" class="hidden">
                                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1" for="gen_swiss_rounds">Target Ronde Swiss</label>
                                    <input id="gen_swiss_rounds" type="number" name="swiss_rounds" min="2" max="10" value="3" class="form-input text-xs py-1">
                                </div>
                            </div>

                            <div>
                                <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                                    <label class="form-label mb-0" for="gen_teams_text">Daftar Nama Tim / Kelas / Peserta (1 tim per baris)</label>
                                    <div class="flex flex-wrap gap-1.5">
                                        <button type="button" onclick="fillPresetTeams('gen_teams_text', 'gen_team_count', ['PPLG XI-1','TJKT XI-2','DKV XI-1','MPLB XI-1','PMN X-1','KLN XI-1'])" class="px-2 py-1 rounded bg-white border border-slate-200 text-[11px] font-bold text-[#00175c] hover:bg-slate-50">Preset 6 Tim</button>
                                        <button type="button" onclick="fillPresetTeams('gen_teams_text', 'gen_team_count', ['PPLG XI-1','TJKT XI-2','DKV XI-1','MPLB XI-1','PMN X-1','KLN XI-1','HTL XI-1','PPLG X-3'])" class="px-2 py-1 rounded bg-white border border-slate-200 text-[11px] font-bold text-[#00175c] hover:bg-slate-50">Preset 8 Jurusan</button>
                                    </div>
                                </div>
                                <textarea id="gen_teams_text" name="teams_text" rows="4" class="form-input text-xs font-mono" placeholder="Contoh (1 baris per tim):&#10;PPLG XI-1&#10;TJKT XI-2&#10;DKV XI-1&#10;MPLB XI-1">{{ implode("\n", $event->bagan_config['teams'] ?? []) }}</textarea>
                            </div>

                            <div class="flex justify-end">
                                <button type="submit" class="btn-primary text-xs">
                                    Generate Bagan Otomatis &rarr;
                                </button>
                            </div>
                        </form>

                        <details class="bg-slate-50 border border-slate-200 rounded p-4">
                            <summary class="text-xs font-bold text-slate-700 cursor-pointer">+ Tambah 1 Laga Manual (Opsional)</summary>
                            <form method="POST" action="{{ route('live-events.bagan.store', $event->id) }}" class="mt-3 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-2.5 items-end">
                                @csrf
                                <div>
                                    <label class="form-label" for="bg_babak">Babak</label>
                                    <input id="bg_babak" type="text" name="babak_atau_kategori" placeholder="Final / Semifinal" class="form-input text-xs" required>
                                </div>
                                <div>
                                    <label class="form-label" for="bg_p1">Tim 1</label>
                                    <input id="bg_p1" type="text" name="pihak_1" placeholder="PPLG XI-1" class="form-input text-xs" required>
                                </div>
                                <div>
                                    <label class="form-label" for="bg_p2">Tim 2</label>
                                    <input id="bg_p2" type="text" name="pihak_2" placeholder="TJKT XI-2" class="form-input text-xs" required>
                                </div>
                                <div>
                                    <label class="form-label" for="bg_jadwal">Jadwal</label>
                                    <input id="bg_jadwal" type="text" name="jadwal_bagan" placeholder="10:00 WIB @ Lap. 1" class="form-input text-xs">
                                </div>
                                <div>
                                    <label class="form-label" for="bg_round">Ronde Ke-</label>
                                    <input id="bg_round" type="number" name="round_number" value="1" min="1" class="form-input text-xs">
                                </div>
                                <button type="submit" class="btn-secondary text-xs">+ Simpan Laga</button>
                            </form>
                        </details>
                    </div>
                @endif
        </section>
    @endif

    {{-- SECTION 3 (OPSIONAL): E-VOTING HANYA JIKA DIAKTIFKAN --}}
    @if($event->is_voting_aktif)
        @php $totalSuara = isset($options) ? $options->sum('jumlah_suara') : 0; @endphp
        <section id="section-voting" class="bg-white border border-slate-200 rounded p-6 space-y-6">
            <div class="flex items-center justify-between border-b border-slate-200 pb-4">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-amber-700">Pemilihan &amp; Jajak Pendapat</p>
                    <h2 class="text-lg font-extrabold text-[#00175c]">3. E-Voting Event</h2>
                </div>
                <span class="px-3 py-1 rounded-sm bg-amber-100 text-amber-900 text-xs font-bold">Total {{ $totalSuara }} suara</span>
            </div>

            @if($event->status === 'berlangsung')
                @auth
                    @if(!$sudah_vote)
                        <form method="POST" action="/live-events/{{ $event->id }}/vote" class="space-y-3 bg-[#eff4f9] p-4 rounded">
                            @csrf
                            <p class="text-xs font-bold text-[#00175c]">Pilih Kandidat / Opsi:</p>
                            @forelse($options ?? [] as $option)
                                <label class="flex items-center gap-3 bg-white border border-slate-200 rounded px-4 min-h-[48px] hover:border-[#00175c] cursor-pointer">
                                    <input type="radio" name="option_id" value="{{ $option->id }}" class="w-4 h-4 accent-[#00175c]" required>
                                    <span class="text-sm font-semibold text-slate-900">{{ $option->nama_kandidat }}</span>
                                </label>
                            @empty
                                <p class="text-sm text-slate-500">Belum ada kandidat.</p>
                            @endforelse
                            @if(isset($options) && $options->count() > 0)
                                <button type="submit" class="btn-primary w-full">Kirim Suara Saya</button>
                            @endif
                        </form>
                    @else
                        <div class="bg-emerald-50 border border-emerald-200 text-emerald-900 rounded px-4 py-3 text-xs font-bold">
                            Suara Anda untuk event ini sudah tercatat.
                        </div>
                    @endif
                @else
                    <div class="bg-slate-50 border border-slate-200 rounded px-4 py-3 text-xs">
                        <a href="/login" class="font-bold text-[#00175c] underline">Masuk</a> dengan akun sekolah untuk memberikan suara.
                    </div>
                @endauth
            @endif

            @if(isset($options) && $options->count() > 0)
                <div class="space-y-3">
                    @foreach($options as $option)
                        @php $pct = $totalSuara > 0 ? round(($option->jumlah_suara / $totalSuara) * 100) : 0; @endphp
                        <div>
                            <div class="flex items-center justify-between text-xs mb-1">
                                <span class="font-bold text-slate-900">{{ $option->nama_kandidat }}</span>
                                <span class="font-mono text-slate-600">{{ $pct }}% ({{ $option->jumlah_suara }} suara)</span>
                            </div>
                            <div class="w-full bg-slate-100 rounded-sm h-2.5 overflow-hidden">
                                <div class="bg-[#00175c] h-full" style="width: {{ $pct }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    @endif

    {{-- PANEL PENGELOLA EVENT (PEMBINA/KETUA ATAU ADMIN PANITIA EVENT TERKAIT) --}}
    @if($canManageEvent)
        <section class="bg-white border border-slate-200 rounded p-6 space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-3">
                <div>
                    <h2 class="text-base font-extrabold text-[#00175c]">Kelola Informasi &amp; Status Event</h2>
                    @if(!$isSuperEventOwner)
                        <p class="text-[11px] text-slate-500 mt-0.5">Anda masuk sebagai Admin Panitia untuk event ini (Rundown, Bagan, &amp; Detail Event).</p>
                    @endif
                </div>
                @if($isSuperEventOwner)
                    <form method="POST" action="{{ route('live-events.destroy', $event->id) }}" onsubmit="return confirm('Hapus event {{ addslashes($event->judul) }} beserta seluruh rundown dan bagannya?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-3 py-1.5 rounded-sm bg-red-50 text-red-700 text-xs font-bold hover:bg-red-100">Hapus Event Ini</button>
                    </form>
                @endif
            </div>

            <form method="POST" action="{{ route('live-events.update', $event->id) }}" class="space-y-4">
                @csrf
                @method('PATCH')
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label" for="upd_judul">Judul Event</label>
                        <input id="upd_judul" type="text" name="judul" value="{{ old('judul', $event->judul) }}" class="form-input" required>
                    </div>
                    <div>
                        <label class="form-label" for="upd_tagline">Tagline / Ajakan Singkat</label>
                        <input id="upd_tagline" type="text" name="tagline" value="{{ old('tagline', $event->tagline) }}" class="form-input">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label class="form-label" for="upd_jenis">Jenis Event</label>
                        <select id="upd_jenis" name="jenis" class="form-input" required>
                            @foreach(\App\Models\LiveEvent::jenisLabels() as $k => $lbl)
                                <option value="{{ $k }}" {{ $event->jenis === $k ? 'selected' : '' }}>{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label" for="upd_status">Status Event</label>
                        <select id="upd_status" name="status" class="form-input" required>
                            @foreach(\App\Models\LiveEvent::statusLabels() as $k => $lbl)
                                <option value="{{ $k }}" {{ $event->status === $k ? 'selected' : '' }}>{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label" for="upd_sekbid">Sekbid Penyelenggara</label>
                        <select id="upd_sekbid" name="seksi_bidang_id" class="form-input">
                            <option value="">Umum (OSIS-MPR)</option>
                            @foreach($sekbids as $sb)
                                <option value="{{ $sb->id }}" {{ (int)$event->seksi_bidang_id === (int)$sb->id ? 'selected' : '' }}>Sekbid {{ $sb->nomor }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label" for="upd_lokasi">Lokasi</label>
                        <input id="upd_lokasi" type="text" name="lokasi" value="{{ old('lokasi', $event->lokasi) }}" class="form-input">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="form-label" for="upd_mulai">Mulai</label>
                        <input id="upd_mulai" type="datetime-local" name="mulai_at" value="{{ $event->mulai_at?->format('Y-m-d\TH:i') }}" class="form-input">
                    </div>
                    <div>
                        <label class="form-label" for="upd_selesai">Selesai</label>
                        <input id="upd_selesai" type="datetime-local" name="selesai_at" value="{{ $event->selesai_at?->format('Y-m-d\TH:i') }}" class="form-input">
                    </div>
                    <div>
                        <label class="form-label" for="upd_link">Link Pendaftaran (Opsional)</label>
                        <input id="upd_link" type="url" name="link_pendaftaran" value="{{ old('link_pendaftaran', $event->link_pendaftaran) }}" placeholder="https://..." class="form-input">
                    </div>
                </div>

                <div>
                    <label class="form-label" for="upd_desc">Deskripsi Lengkap</label>
                    <textarea id="upd_desc" name="deskripsi" rows="2" class="form-input">{{ old('deskripsi', $event->deskripsi) }}</textarea>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-4 pt-2">
                    @if($isSuperEventOwner)
                        <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-700">
                            <input type="checkbox" name="is_voting_aktif" value="1" {{ $event->is_voting_aktif ? 'checked' : '' }} class="w-4 h-4 accent-[#00175c]">
                            Aktifkan panel E-Voting / Polling pada event ini
                        </label>
                    @else
                        <span></span>
                    @endif
                    <button type="submit" class="btn-primary text-xs">Simpan Perubahan Event</button>
                </div>
            </form>

            @if($isSuperEventOwner)
                <form method="POST" action="{{ route('live-events.admins.sync', $event->id) }}" class="pt-5 border-t border-slate-200 space-y-4">
                    @csrf
                    @method('PATCH')
                    @include('live-events.partials.admin-picker', [
                        'pickerId'    => 'showEventAdminPicker',
                        'osisMprUsers'=> $osisMprUsers,
                        'selectedIds' => $event->admins->pluck('id')->all(),
                    ])
                    <div class="flex justify-end">
                        <button type="submit" class="btn-secondary text-xs">Simpan Daftar Admin Event</button>
                    </div>
                </form>
            @endif
        </section>
    @endif

</div>

{{-- MODAL UPDATE SKOR BAGAN (ORGANIZER ONLY) --}}
@if($event->isPerlombaan() && $canManageEvent)
        <div id="bracketScoreModal" role="dialog" aria-modal="true" aria-labelledby="bsModalTitle" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4">
            <div class="bg-white border border-slate-200 rounded-md w-full max-w-md p-6 space-y-4 shadow-2xl">
                <div class="flex items-start justify-between gap-2 border-b border-slate-100 pb-3">
                    <div>
                        <p id="bsModalBabak" class="text-[11px] font-bold uppercase tracking-wider text-[#1d4ed8]">Babak</p>
                        <h3 id="bsModalTitle" class="text-base font-extrabold text-[#00175c]">Update Skor Pertandingan</h3>
                    </div>
                    <button type="button" onclick="closeWoModal('bracketScoreModal')" class="text-slate-400 hover:text-slate-700 text-xl leading-none px-1">&times;</button>
                </div>

                <form id="bracketScoreForm" method="POST" action="" class="space-y-4">
                    @csrf
                    @method('PATCH')

                    <div class="grid grid-cols-2 gap-3 bg-[#eff4f9] p-3.5 rounded">
                        <div>
                            <label id="bsLabel1" class="block text-xs font-extrabold text-[#00175c] mb-1 truncate" for="bs_s1">Tim 1</label>
                            <input id="bs_s1" type="text" name="skor_1" placeholder="Skor 1" class="form-input text-center font-mono font-bold text-base">
                        </div>
                        <div>
                            <label id="bsLabel2" class="block text-xs font-extrabold text-[#00175c] mb-1 truncate" for="bs_s2">Tim 2</label>
                            <input id="bs_s2" type="text" name="skor_2" placeholder="Skor 2" class="form-input text-center font-mono font-bold text-base">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="form-label" for="bs_status">Status Laga</label>
                            <select id="bs_status" name="match_status" class="form-input text-xs">
                                <option value="pending">Terjadwal</option>
                                <option value="berlangsung">Sedang Berlangsung (Live)</option>
                                <option value="selesai">Selesai (Otomatis Lolos)</option>
                            </select>
                        </div>
                        <div>
                            <label class="form-label" for="bs_winner">Penentuan Pemenang</label>
                            <select id="bs_winner" name="winner_side" class="form-input text-xs">
                                <option value="">Otomatis dari Skor</option>
                                <option id="bsOptP1" value="1">Tim 1 Menang (WO/Penalti)</option>
                                <option id="bsOptP2" value="2">Tim 2 Menang (WO/Penalti)</option>
                                <option value="0">Seri / Imbang</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="form-label" for="bs_jadwal">Jadwal / Lapangan</label>
                            <input id="bs_jadwal" type="text" name="jadwal_bagan" placeholder="09:00 WIB @ Lap. 1" class="form-input text-xs">
                        </div>
                        <div>
                            <label class="form-label" for="bs_ket">Keterangan (Opsional)</label>
                            <input id="bs_ket" type="text" name="pemenang_atau_status" placeholder="Adu Penalti / Lolos" class="form-input text-xs">
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-100">
                        <button type="submit" form="bracketDeleteForm" class="px-3 py-2 rounded-sm bg-red-50 text-red-700 text-xs font-bold hover:bg-red-100">
                            Hapus Laga
                        </button>
                        <div class="flex gap-2">
                            <button type="button" onclick="closeWoModal('bracketScoreModal')" class="btn-secondary text-xs">Batal</button>
                            <button type="submit" class="btn-primary text-xs">Simpan Skor</button>
                        </div>
                    </div>
                </form>

                <form id="bracketDeleteForm" method="POST" action="" onsubmit="return confirm('Hapus pertandingan ini dari bagan?');" class="hidden">
                    @csrf
                    @method('DELETE')
                </form>
            </div>
        </div>
@endif

@push('scripts')
<script>
    var BAGAN_FORMAT_HINTS = {
        single_elimination: 'Kalah langsung tersingkir. Jumlah tim ganjil / non-kelipatan-2 mendapat BYE otomatis secara adil di babak awal.',
        double_elimination: 'Tim kalah dari Upper Bracket turun ke Lower Bracket (kesempatan ke-2), juara masing-masing bertemu di Grand Final.',
        round_robin: 'Semua tim saling bertanding satu sama lain secara merata per pekan; klasemen dihitung otomatis dari skor.',
        group_knockout: 'Peserta dibagi merata ke beberapa grup (snake draft), lalu juara & runner-up grup melaju ke babak gugur.',
        swiss: 'Seluruh tim bertanding sejumlah ronde melawan lawan berpoin mirip tanpa pengulangan lawan (anti-rematch).'
    };

    function updateBaganGeneratorUI() {
        var sel = document.getElementById('gen_format');
        if (!sel) return;
        var val = sel.value;
        var hint = document.getElementById('genFormatHint');
        if (hint) hint.textContent = BAGAN_FORMAT_HINTS[val] || '';

        var tp = document.getElementById('optThirdPlaceWrap');
        var grp = document.getElementById('optGroupWrap');
        var sw = document.getElementById('optSwissWrap');

        if (tp) tp.classList.toggle('hidden', val !== 'single_elimination' && val !== 'group_knockout');
        if (grp) grp.classList.toggle('hidden', val !== 'group_knockout');
        if (sw) sw.classList.toggle('hidden', val !== 'swiss');
    }

    function fillSequentialTeams(countInputId, textareaId) {
        var countEl = document.getElementById(countInputId);
        var txtEl = document.getElementById(textareaId);
        if (!countEl || !txtEl) return;
        var n = Math.max(2, Math.min(64, parseInt(countEl.value || '8', 10)));
        var list = [];
        for (var i = 1; i <= n; i++) list.push('Tim ' + i);
        txtEl.value = list.join('\n');
    }

    function fillPresetTeams(textareaId, countInputId, teams) {
        var txtEl = document.getElementById(textareaId);
        var countEl = document.getElementById(countInputId);
        if (txtEl) txtEl.value = teams.join('\n');
        if (countEl) countEl.value = teams.length;
    }

    function openBracketScoreModal(data) {
        var form = document.getElementById('bracketScoreForm');
        var delForm = document.getElementById('bracketDeleteForm');
        if (!form) return;

        form.action = '/live-events/{{ $event->id }}/bagan/' + data.id;
        if (delForm) delForm.action = '/live-events/{{ $event->id }}/bagan/' + data.id;

        document.getElementById('bsModalBabak').textContent = (data.babak || 'Pertandingan') + ' · #' + (data.match_number || '');
        document.getElementById('bsModalTitle').textContent = data.pihak_1 + ' vs ' + data.pihak_2;
        document.getElementById('bsLabel1').textContent = data.pihak_1;
        document.getElementById('bsLabel2').textContent = data.pihak_2;
        document.getElementById('bsOptP1').textContent = data.pihak_1 + ' Menang (WO/Penalti)';
        document.getElementById('bsOptP2').textContent = data.pihak_2 + ' Menang (WO/Penalti)';

        document.getElementById('bs_s1').value = data.skor_1 || '';
        document.getElementById('bs_s2').value = data.skor_2 || '';
        document.getElementById('bs_status').value = (data.skor_1 || data.skor_2) ? (data.match_status || 'selesai') : (data.match_status || 'pending');
        document.getElementById('bs_winner').value = (data.winner_side !== null && data.winner_side !== undefined) ? String(data.winner_side) : '';
        document.getElementById('bs_jadwal').value = data.jadwal_bagan || '';
        document.getElementById('bs_ket').value = '';

        var s1Input = document.getElementById('bs_s1');
        var s2Input = document.getElementById('bs_s2');
        var statusSelect = document.getElementById('bs_status');
        function autoCompleteStatus() {
            if ((s1Input.value.trim() !== '' || s2Input.value.trim() !== '') && statusSelect.value === 'pending') {
                statusSelect.value = 'selesai';
            }
        }
        s1Input.oninput = autoCompleteStatus;
        s2Input.oninput = autoCompleteStatus;

        openWoModal('bracketScoreModal');
    }

    document.addEventListener('DOMContentLoaded', updateBaganGeneratorUI);
</script>
@endpush
@endsection
