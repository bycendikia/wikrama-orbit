@extends('layouts.app')
@section('title', 'Umumkan Event Baru')
@section('main_class', 'bg-[#eff4f9]')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">

    <div>
        <a href="/live-events" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#00175c] hover:underline">
            &larr; Kembali ke Live Events
        </a>
        <h1 class="text-2xl font-extrabold text-[#00175c] mt-2">Publikasikan Event Sekolah Baru</h1>
        <p class="text-xs sm:text-sm text-slate-600 mt-1">Umumkan agenda event beserta rundown acara, bagan pertandingan/tahapan, dan (opsional) voting.</p>
    </div>

    <form method="POST" action="/live-events" class="space-y-6">
        @csrf

        {{-- 1. Info Utama Event --}}
        <div class="bg-white border border-slate-200 rounded p-6 space-y-4">
            <h2 class="text-sm font-extrabold uppercase tracking-wider text-[#00175c] border-b border-slate-100 pb-2">1. Informasi &amp; Pengumuman Event</h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="form-label" for="judul">Judul Event</label>
                    <input id="judul" name="judul" type="text" class="form-input" placeholder="Contoh: Classmeeting Sport & Creativity Fest" value="{{ old('judul') }}" required>
                    @error('judul')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label" for="tagline">Tagline / Kalimat Ajakan</label>
                    <input id="tagline" name="tagline" type="text" class="form-input" placeholder="Contoh: Cek jadwal main & dukung tim kelasmu!" value="{{ old('tagline') }}">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="form-label" for="jenis">Jenis Event</label>
                    <select id="jenis" name="jenis" class="form-input" required>
                        <option value="event_sekolah" {{ old('jenis', 'event_sekolah') === 'event_sekolah' ? 'selected' : '' }}>Event Sekolah</option>
                        <option value="lomba_turnamen" {{ old('jenis') === 'lomba_turnamen' ? 'selected' : '' }}>Lomba &amp; Turnamen</option>
                        <option value="seminar_workshop" {{ old('jenis') === 'seminar_workshop' ? 'selected' : '' }}>Seminar / Workshop</option>
                        <option value="upacara_peringatan" {{ old('jenis') === 'upacara_peringatan' ? 'selected' : '' }}>Peringatan Hari Besar</option>
                        <option value="pemilu" {{ old('jenis') === 'pemilu' ? 'selected' : '' }}>Pemilu OSIS</option>
                        <option value="voting_umum" {{ old('jenis') === 'voting_umum' ? 'selected' : '' }}>Jajak Pendapat</option>
                    </select>
                </div>
                <div>
                    <label class="form-label" for="status">Status Publikasi</label>
                    <select id="status" name="status" class="form-input">
                        <option value="berlangsung" {{ old('status') === 'berlangsung' ? 'selected' : '' }}>Sedang Berlangsung</option>
                        <option value="akan_datang" {{ old('status', 'akan_datang') === 'akan_datang' ? 'selected' : '' }}>Akan Datang</option>
                        <option value="selesai" {{ old('status') === 'selesai' ? 'selected' : '' }}>Selesai</option>
                    </select>
                </div>
                <div>
                    <label class="form-label" for="seksi_bidang_id">Sekbid Penyelenggara</label>
                    <select id="seksi_bidang_id" name="seksi_bidang_id" class="form-input">
                        <option value="">Umum (OSIS-MPR)</option>
                        @foreach($sekbids as $sb)
                            <option value="{{ $sb->id }}" {{ (string)old('seksi_bidang_id') === (string)$sb->id ? 'selected' : '' }}>
                                Sekbid {{ $sb->nomor }} &mdash; {{ \Illuminate\Support\Str::limit($sb->nama, 26) }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="form-label" for="lokasi">Lokasi Pelaksanaan</label>
                    <input id="lokasi" name="lokasi" type="text" class="form-input" placeholder="Lapangan Utama / Aula Gedung B" value="{{ old('lokasi') }}">
                </div>
                <div>
                    <label class="form-label" for="mulai_at">Mulai</label>
                    <input id="mulai_at" name="mulai_at" type="datetime-local" class="form-input" value="{{ old('mulai_at') }}" required>
                </div>
                <div>
                    <label class="form-label" for="selesai_at">Selesai</label>
                    <input id="selesai_at" name="selesai_at" type="datetime-local" class="form-input" value="{{ old('selesai_at') }}" required>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="form-label" for="deskripsi">Deskripsi Event</label>
                    <textarea id="deskripsi" name="deskripsi" rows="2" class="form-input" placeholder="Detail informasi event untuk siswa">{{ old('deskripsi') }}</textarea>
                </div>
                <div>
                    <label class="form-label" for="link_pendaftaran">Link Pendaftaran / Panduan (Opsional)</label>
                    <input id="link_pendaftaran" name="link_pendaftaran" type="url" class="form-input" placeholder="https://forms.gle/..." value="{{ old('link_pendaftaran') }}">
                </div>
            </div>
        </div>

        {{-- 2. Rundown Builder --}}
        <div class="bg-white border border-slate-200 rounded p-6 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                <h2 class="text-sm font-extrabold uppercase tracking-wider text-[#00175c]">2. Susunan Rundown Acara</h2>
                <button type="button" onclick="addRundownRow()" class="px-3 py-1.5 rounded-sm bg-[#dbe6f6] text-[#00175c] text-xs font-bold hover:bg-[#c8daf5]">
                    + Tambah Sesi
                </button>
            </div>
            <div id="rundownRows" class="space-y-3">
                <div class="rundown-row grid grid-cols-1 sm:grid-cols-6 gap-2 bg-[#eff4f9] p-3 rounded-sm">
                    <input type="text" name="rundown_waktu_mulai[]" placeholder="07:00" class="form-input text-xs">
                    <input type="text" name="rundown_waktu_selesai[]" placeholder="08:00" class="form-input text-xs">
                    <input type="text" name="rundown_judul[]" placeholder="Judul sesi (contoh: Pembukaan)" class="form-input text-xs sm:col-span-2">
                    <input type="text" name="rundown_lokasi[]" placeholder="Lokasi pos" class="form-input text-xs">
                    <input type="text" name="rundown_pengisi[]" placeholder="Pengisi / PIC" class="form-input text-xs">
                </div>
            </div>
        </div>

        {{-- 3. Bagan Turnamen Otomatis (Hanya tampil jika jenis = Lomba & Turnamen) --}}
        <div id="baganSectionWrapper" class="bg-white border border-slate-200 rounded p-6 space-y-4 {{ old('jenis') === 'lomba_turnamen' ? '' : 'hidden' }}">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2">
                <div>
                    <h2 class="text-sm font-extrabold uppercase tracking-wider text-[#00175c]">3. Bagan Pertandingan Otomatis (Khusus Perlombaan)</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Buat bagan otomatis dari jumlah/daftar tim dengan seluruh format turnamen.</p>
                </div>
                <label class="inline-flex items-center gap-2 text-xs font-bold text-[#00175c] cursor-pointer">
                    <input id="autoBaganToggle" type="checkbox" name="auto_bagan" value="1"
                           {{ old('auto_bagan', old('jenis') === 'lomba_turnamen' ? '1' : '') ? 'checked' : '' }}
                           onchange="document.getElementById('autoBaganBuilder').classList.toggle('hidden', !this.checked)"
                           class="w-4 h-4 accent-[#00175c]">
                    Buat Bagan Otomatis Sekarang
                </label>
            </div>

            <div id="autoBaganBuilder" class="{{ old('auto_bagan') ? '' : 'hidden' }} space-y-4 pt-1">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="md:col-span-2">
                        <label class="form-label" for="create_bagan_format">Sistem / Jenis Bagan Turnamen</label>
                        <select id="create_bagan_format" name="bagan_format" class="form-input text-xs font-semibold" onchange="toggleCreateBaganOpts()">
                            <option value="single_elimination" {{ old('bagan_format', 'single_elimination') === 'single_elimination' ? 'selected' : '' }}>Sistem Gugur (Knockout + Auto BYE)</option>
                            <option value="double_elimination" {{ old('bagan_format') === 'double_elimination' ? 'selected' : '' }}>Gugur Ganda (Upper + Lower + Grand Final)</option>
                            <option value="round_robin" {{ old('bagan_format') === 'round_robin' ? 'selected' : '' }}>Liga / Kompetisi Penuh (Round Robin + Klasemen)</option>
                            <option value="group_knockout" {{ old('bagan_format') === 'group_knockout' ? 'selected' : '' }}>Fase Grup + Babak Gugur</option>
                            <option value="swiss" {{ old('bagan_format') === 'swiss' ? 'selected' : '' }}>Sistem Swiss (Pairing Anti-Rematch + Buchholz)</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label" for="create_team_count">Jumlah Tim Otomatis</label>
                        <div class="flex gap-2">
                            <input id="create_team_count" name="team_count" type="number" min="2" max="64" value="{{ old('team_count', 8) }}" class="form-input text-xs">
                            <button type="button" onclick="fillCreateTeams()" class="px-2.5 py-1 rounded-sm bg-[#dbe6f6] text-[#00175c] text-xs font-bold shrink-0">Isi Tim</button>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-center bg-[#eff4f9] p-3 rounded-sm text-xs">
                    <label class="inline-flex items-center gap-2 font-semibold text-slate-700 cursor-pointer">
                        <input type="checkbox" name="bagan_shuffle" value="1" class="w-4 h-4 accent-[#00175c]">
                        Acak Undian Urutan Tim
                    </label>
                    <label id="createThirdPlaceWrap" class="inline-flex items-center gap-2 font-semibold text-slate-700 cursor-pointer">
                        <input type="checkbox" name="bagan_third_place" value="1" checked class="w-4 h-4 accent-[#00175c]">
                        Perebutan Juara 3
                    </label>
                    <div id="createGroupOpts" class="hidden grid grid-cols-2 gap-2">
                        <select name="bagan_group_count" class="form-input text-xs py-1">
                            <option value="auto">Grup Otomatis</option>
                            <option value="2">2 Grup</option>
                            <option value="4">4 Grup</option>
                        </select>
                        <select name="bagan_advance_per_group" class="form-input text-xs py-1">
                            <option value="2">Top 2/Grup</option>
                            <option value="1">Top 1/Grup</option>
                        </select>
                    </div>
                    <div id="createSwissOpts" class="hidden">
                        <input type="number" name="bagan_swiss_rounds" min="2" max="10" value="3" placeholder="Ronde Swiss" class="form-input text-xs py-1">
                    </div>
                </div>

                <div>
                    <label class="form-label" for="create_teams_text">Daftar Tim / Kelas (1 per baris &mdash; kosongkan untuk otomatis `Tim 1..N`)</label>
                    <textarea id="create_teams_text" name="teams_text" rows="3" class="form-input text-xs font-mono" placeholder="PPLG XI-1&#10;TJKT XI-2&#10;DKV XI-1">{{ old('teams_text') }}</textarea>
                </div>
            </div>
        </div>

        {{-- 4. Admin / Panitia Event Dinamis (Semua OSIS-MPR) --}}
        <div class="bg-white border border-slate-200 rounded p-6 space-y-4">
            <h2 class="text-sm font-extrabold uppercase tracking-wider text-[#00175c] border-b border-slate-100 pb-2">4. Penugasan Admin / Panitia Event (Opsional)</h2>
            @include('live-events.partials.admin-picker', [
                'pickerId'    => 'createEventAdminPicker',
                'osisMprUsers'=> $osisMprUsers,
                'selectedIds' => old('admin_ids', []),
            ])
        </div>

        {{-- 5. Opsional E-Voting --}}
        <div class="bg-white border border-slate-200 rounded p-6 space-y-4">
            <label class="inline-flex items-center gap-2.5 text-sm font-extrabold text-[#00175c] cursor-pointer">
                <input id="toggleVotingCheckbox" type="checkbox" name="is_voting_aktif" value="1"
                       {{ old('is_voting_aktif') ? 'checked' : '' }}
                       onchange="document.getElementById('kandidatSection').classList.toggle('hidden', !this.checked)"
                       class="w-4 h-4 accent-[#00175c]">
                Aktifkan Fitur E-Voting / Pemilihan Kandidat (Opsional)
            </label>

            <div id="kandidatSection" class="{{ old('is_voting_aktif') ? '' : 'hidden' }} space-y-3 pt-2 border-t border-slate-100">
                <div class="flex items-center justify-between">
                    <label class="form-label mb-0" for="kandidat-1">Daftar Kandidat / Opsi Voting (Minimal 2)</label>
                    <button type="button" id="addKandidat" class="btn-secondary text-xs">+ Tambah Kandidat</button>
                </div>
                <div id="kandidatList" class="space-y-2.5">
                    <input id="kandidat-1" type="text" name="kandidat[]" class="form-input text-xs" placeholder="Nama kandidat / opsi 1" value="{{ old('kandidat.0') }}">
                    <input id="kandidat-2" type="text" name="kandidat[]" class="form-input text-xs" placeholder="Nama kandidat / opsi 2" value="{{ old('kandidat.1') }}">
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3">
            <a href="/live-events" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">Publikasikan Event</button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    function addRundownRow() {
        const container = document.getElementById('rundownRows');
        const row = document.createElement('div');
        row.className = 'rundown-row grid grid-cols-1 sm:grid-cols-6 gap-2 bg-[#eff4f9] p-3 rounded-sm';
        row.innerHTML = `
            <input type="text" name="rundown_waktu_mulai[]" placeholder="08:00" class="form-input text-xs">
            <input type="text" name="rundown_waktu_selesai[]" placeholder="09:00" class="form-input text-xs">
            <input type="text" name="rundown_judul[]" placeholder="Judul sesi acara" class="form-input text-xs sm:col-span-2">
            <input type="text" name="rundown_lokasi[]" placeholder="Lokasi pos" class="form-input text-xs">
            <input type="text" name="rundown_pengisi[]" placeholder="Pengisi / PIC" class="form-input text-xs">
        `;
        container.appendChild(row);
    }

    function toggleBaganSectionByJenis() {
        const jenis = document.getElementById('jenis')?.value;
        const wrap = document.getElementById('baganSectionWrapper');
        if (!wrap) return;
        const isLomba = jenis === 'lomba_turnamen' || jenis === 'lomba';
        wrap.classList.toggle('hidden', !isLomba);
    }

    function toggleCreateBaganOpts() {
        const fmt = document.getElementById('create_bagan_format')?.value;
        document.getElementById('createThirdPlaceWrap')?.classList.toggle('hidden', fmt !== 'single_elimination' && fmt !== 'group_knockout');
        document.getElementById('createGroupOpts')?.classList.toggle('hidden', fmt !== 'group_knockout');
        document.getElementById('createSwissOpts')?.classList.toggle('hidden', fmt !== 'swiss');
    }

    function fillCreateTeams() {
        const count = Math.max(2, Math.min(64, parseInt(document.getElementById('create_team_count')?.value || '8', 10)));
        const ta = document.getElementById('create_teams_text');
        if (!ta) return;
        ta.value = Array.from({ length: count }, (_, i) => 'Tim ' + (i + 1)).join('\n');
    }

    document.getElementById('jenis')?.addEventListener('change', toggleBaganSectionByJenis);
    document.addEventListener('DOMContentLoaded', function () {
        toggleBaganSectionByJenis();
        toggleCreateBaganOpts();
    });

    document.getElementById('addKandidat')?.addEventListener('click', function () {
        const list = document.getElementById('kandidatList');
        const input = document.createElement('input');
        input.type = 'text';
        input.name = 'kandidat[]';
        input.className = 'form-input text-xs';
        input.placeholder = 'Nama kandidat / opsi ' + (list.children.length + 1);
        list.appendChild(input);
    });
</script>
@endpush
