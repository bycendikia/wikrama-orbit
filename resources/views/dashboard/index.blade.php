@extends('layouts.app')
@section('title', 'Dashboard Proker')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-12">

    @if(isset($myNextPiket) && $myNextPiket)
        @php
            $piketTgl = \Carbon\Carbon::parse($myNextPiket->tanggal);
            $piketStatus = $piketTgl->isToday() ? 'Hari ini' : ($piketTgl->isTomorrow() ? 'Besok pagi' : $piketTgl->diffForHumans());
        @endphp
        <div class="border-b border-slate-200 pb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <p class="text-xs font-semibold text-slate-500">Jadwal piket GDS terdekat ({{ $piketStatus }})</p>
                <p class="text-base font-bold text-slate-900 mt-1">
                    {{ $piketTgl->isoFormat('dddd, D MMMM Y') }}, 05.50 - 07.15 WIB (Shift {{ $myNextPiket->shift }})
                </p>
            </div>
            <a href="/piket/my-schedule" class="btn-secondary shrink-0">Lihat jadwal piketku</a>
        </div>
    @endif

    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Dashboard Proker OSIS-MPR</h1>
            <p class="text-sm text-slate-600 mt-1">Kelola daftar kegiatan dan status pengerjaan.</p>
        </div>
        @if(Auth::user()->canSubmitProker())
            <button type="button" onclick="openWoModal('addModal')" class="btn-primary shrink-0">
                + Ajukan Proker / Proposal
            </button>
        @endif
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-8 py-6 border-y border-slate-200">
        <div>
            <p class="text-xs font-medium text-slate-500">Total proker</p>
            <p class="text-3xl font-bold text-slate-900 mt-2">{{ $total }}</p>
        </div>
        <div>
            <p class="text-xs font-medium text-slate-500">Belum selesai</p>
            <p class="text-3xl font-bold text-slate-900 mt-2">{{ $belum_selesai }}</p>
        </div>
        <div>
            <p class="text-xs font-medium text-slate-500">Selesai</p>
            <p class="text-3xl font-bold text-slate-900 mt-2">{{ $selesai }}</p>
        </div>
        <div>
            <p class="text-xs font-medium {{ $overdue > 0 ? 'text-red-600' : 'text-slate-500' }}">Lewat tenggat</p>
            <p class="text-3xl font-bold {{ $overdue > 0 ? 'text-red-600' : 'text-slate-900' }} mt-2">{{ $overdue }}</p>
        </div>
    </div>

    <div>
        <h2 class="text-sm font-semibold text-slate-900 mb-4">Jumlah proker per status</h2>
        <div class="h-52">
            <canvas id="prokerKanbanChart"></canvas>
        </div>
    </div>

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-200 pb-4">
        <div class="flex flex-wrap gap-2">
            <a href="/dashboard?tab=kanban&bidang={{ $bidangFilter }}"
               class="inline-flex items-center min-h-[44px] px-4 text-sm font-bold rounded-sm {{ $tab === 'kanban' ? 'bg-[#00175c] text-white' : 'text-slate-700 hover:bg-slate-200/70' }}">
                Papan Kanban
            </a>
            <a href="/dashboard?tab=belum&bidang={{ $bidangFilter }}"
               class="inline-flex items-center gap-2 min-h-[44px] px-4 text-sm font-bold rounded-sm {{ $tab === 'belum' ? 'bg-[#00175c] text-white' : 'text-slate-700 hover:bg-slate-200/70' }}">
                Belum Selesai ({{ $belum_selesai }})
            </a>
            <a href="/dashboard?tab=selesai&bidang={{ $bidangFilter }}"
               class="inline-flex items-center gap-2 min-h-[44px] px-4 text-sm font-bold rounded-sm {{ $tab === 'selesai' ? 'bg-[#00175c] text-white' : 'text-slate-700 hover:bg-slate-200/70' }}">
                Selesai ({{ $selesai }})
            </a>
        </div>

        <div class="flex items-center gap-3">
            <label for="filterBidang" class="text-sm font-medium text-slate-600 shrink-0">Bidang</label>
            <select id="filterBidang" onchange="window.location.href='/dashboard?tab={{ $tab }}&bidang=' + this.value"
                    class="form-input w-full sm:w-52">
                <option value="all" {{ $bidangFilter === 'all' ? 'selected' : '' }}>Semua bidang</option>
                @foreach($sekbids as $sb)
                    <option value="{{ $sb->nomor }}" {{ (string)$bidangFilter === (string)$sb->nomor ? 'selected' : '' }}>
                        Seksi Bidang {{ $sb->nomor }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>

    @if($tab === 'kanban')
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-4 items-start">
            <div class="bg-[#fef3c7] rounded p-3.5 space-y-3.5">
                <div class="flex items-center justify-between bg-[#b45309] text-white px-3 py-2 rounded-sm">
                    <h3 class="text-sm font-extrabold tracking-wide uppercase">On Review</h3>
                    <span class="text-xs font-extrabold px-2 py-0.5 rounded-sm bg-white text-[#b45309]">{{ $kanbanOnReview->count() }}</span>
                </div>
                <div class="space-y-3">
                    @forelse($kanbanOnReview as $item)
                        @include('dashboard._kanban_card', ['item' => $item])
                    @empty
                        <p class="py-8 text-center text-xs font-semibold text-[#b45309]/70">Tidak ada usulan baru.</p>
                    @endforelse
                </div>
            </div>

            <div class="bg-[#dbe6f6] rounded p-3.5 space-y-3.5">
                <div class="flex items-center justify-between bg-[#00175c] text-white px-3 py-2 rounded-sm">
                    <h3 class="text-sm font-extrabold tracking-wide uppercase">To Do</h3>
                    <span class="text-xs font-extrabold px-2 py-0.5 rounded-sm bg-white text-[#00175c]">{{ $kanbanTodo->count() }}</span>
                </div>
                <div class="space-y-3">
                    @forelse($kanbanTodo as $item)
                        @include('dashboard._kanban_card', ['item' => $item])
                    @empty
                        <p class="py-8 text-center text-xs font-semibold text-[#00175c]/60">Belum ada kegiatan.</p>
                    @endforelse
                </div>
            </div>

            <div class="bg-[#d5e5fe] rounded p-3.5 space-y-3.5">
                <div class="flex items-center justify-between bg-[#1d4ed8] text-white px-3 py-2 rounded-sm">
                    <h3 class="text-sm font-extrabold tracking-wide uppercase">In Progress</h3>
                    <span class="text-xs font-extrabold px-2 py-0.5 rounded-sm bg-white text-[#1d4ed8]">{{ $kanbanInProgress->count() }}</span>
                </div>
                <div class="space-y-3">
                    @forelse($kanbanInProgress as $item)
                        @include('dashboard._kanban_card', ['item' => $item])
                    @empty
                        <p class="py-8 text-center text-xs font-semibold text-[#1d4ed8]/70">Belum ada kegiatan.</p>
                    @endforelse
                </div>
            </div>

            <div class="bg-[#fee2e2] rounded p-3.5 space-y-3.5">
                <div class="flex items-center justify-between bg-[#b91c1c] text-white px-3 py-2 rounded-sm">
                    <h3 class="text-sm font-extrabold tracking-wide uppercase">Blocked</h3>
                    <span class="text-xs font-extrabold px-2 py-0.5 rounded-sm bg-white text-[#b91c1c]">{{ $kanbanBlocked->count() }}</span>
                </div>
                <div class="space-y-3">
                    @forelse($kanbanBlocked as $item)
                        @include('dashboard._kanban_card', ['item' => $item])
                    @empty
                        <p class="py-8 text-center text-xs font-semibold text-[#b91c1c]/70">Tidak ada kendala.</p>
                    @endforelse
                </div>
            </div>

            <div class="bg-[#d1fae5] rounded p-3.5 space-y-3.5">
                <div class="flex items-center justify-between bg-[#047857] text-white px-3 py-2 rounded-sm">
                    <h3 class="text-sm font-extrabold tracking-wide uppercase">Done</h3>
                    <span class="text-xs font-extrabold px-2 py-0.5 rounded-sm bg-white text-[#047857]">{{ $kanbanDone->count() }}</span>
                </div>
                <div class="space-y-3">
                    @forelse($kanbanDone as $item)
                        @include('dashboard._kanban_card', ['item' => $item])
                    @empty
                        <p class="py-8 text-center text-xs font-semibold text-[#047857]/70">Belum ada kegiatan selesai.</p>
                    @endforelse
                </div>
            </div>
        </div>
    @else
        @if($kegiatan->isEmpty())
            <div class="py-16 text-center space-y-4">
                <p class="text-sm text-slate-600">
                    {{ $tab === 'belum' ? 'Belum ada kegiatan berjalan.' : 'Belum ada kegiatan yang selesai.' }}
                </p>
                @if($tab === 'belum' && Auth::user()->canSubmitProker())
                    <button type="button" onclick="openWoModal('addModal')" class="btn-primary">
                        Ajukan Proker / Proposal
                    </button>
                @endif
            </div>
        @else
            <div class="divide-y divide-slate-200">
                @foreach($kegiatan as $item)
                    @php
                        $isOverdue = $item->target_selesai < now() && $item->status == 0;
                    @endphp
                    <div class="py-6 flex flex-col md:flex-row md:items-start justify-between gap-6">
                        <div class="flex-1 min-w-0 space-y-2">
                            <div class="flex items-center gap-2 flex-wrap text-xs text-slate-500">
                                <span>{{ $item->kategori }}</span>
                                @if($item->seksiBidang)
                                    <span>&bull; Sekbid {{ $item->seksiBidang->nomor }}</span>
                                @endif
                                @if($item->prioritas)
                                    <span>&bull; Prioritas {{ ucfirst($item->prioritas) }}</span>
                                @endif
                                @if($isOverdue)
                                    <span class="font-semibold text-red-600">&bull; Lewat tenggat</span>
                                @endif
                            </div>

                            <h3 class="text-base font-bold text-slate-900 {{ $item->status == 1 ? 'line-through text-slate-400' : '' }}">
                                {{ $item->title }}
                            </h3>

                            <p class="text-xs text-slate-600">
                                PIC: {{ $item->penanggung_jawab }}
                                @if($item->ketuaPelaksana)
                                    &bull; Ketupel: {{ $item->ketuaPelaksana->name }}
                                @endif
                                &bull; Target: {{ \Carbon\Carbon::parse($item->target_selesai)->format('d M Y, H:i') }} WIB
                                &bull; Progress: {{ $item->persentase_selesai ?? ($item->status ? 100 : 0) }}%
                            </p>

                            <p class="text-sm text-slate-600">{{ $item->catatan_evaluasi }}</p>
                        </div>

                        @if(Auth::user()->canApproveOrMoveProker())
                        <div class="flex items-center gap-2 shrink-0">
                            <form method="POST" action="/dashboard/{{ $item->id }}/toggle">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn-secondary text-xs">
                                    {{ $item->status == 0 ? 'Tandai Selesai' : 'Kembalikan' }}
                                </button>
                            </form>
                            <a href="/dashboard/{{ $item->id }}/edit" class="btn-secondary text-xs">Edit</a>
                            <button type="button"
                                    onclick="openDeleteModal({{ $item->id }}, '{{ addslashes($item->title) }}')"
                                    class="btn-secondary text-xs text-red-600">
                                Hapus
                            </button>
                        </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    @endif

</div>

<div id="addModal" role="dialog" aria-modal="true" aria-labelledby="addModalTitle" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-slate-900/40" onclick="closeWoModal('addModal')"></div>
    <div class="absolute inset-0 flex items-center justify-center p-4">
        <div class="relative bg-white border border-slate-200 rounded-xl w-full max-w-xl max-h-[90vh] overflow-y-auto">
            <div class="sticky top-0 bg-white border-b border-slate-200 px-6 py-4 flex items-center justify-between z-10">
                <h2 id="addModalTitle" class="text-base font-bold text-slate-900">Tambah Kegiatan</h2>
                <button type="button"
                        onclick="closeWoModal('addModal')"
                        aria-label="Tutup modal tambah kegiatan"
                        class="min-w-[44px] min-h-[44px] flex items-center justify-center text-slate-500 hover:text-slate-900">
                    <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form method="POST" action="/dashboard" class="px-6 py-6 space-y-5">
                @csrf

                <div>
                    <label class="form-label" for="add_jenis">Jenis pengajuan</label>
                    <select id="add_jenis" name="jenis_pengajuan" class="form-input">
                        <option value="proker" selected>Program Kerja</option>
                        <option value="proposal">Proposal Kegiatan</option>
                    </select>
                </div>

                <div>
                    <label class="form-label" for="add_title">Nama kegiatan</label>
                    <input type="text" id="add_title" name="title" value="{{ old('title') }}" placeholder="Minimal 4 karakter" class="form-input" required>
                    @error('title')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label" for="add_pj">Penanggung jawab</label>
                        <input type="text" id="add_pj" name="penanggung_jawab" value="{{ old('penanggung_jawab') }}" placeholder="Sekbid atau nama" class="form-input" required>
                    </div>
                    <div>
                        <label class="form-label" for="add_ketupel">Ketua pelaksana (OSIS-MPR)</label>
                        <input type="search"
                               aria-label="Filter nama ketua pelaksana"
                               oninput="filterKetupelSelect(this, 'add_ketupel')"
                               placeholder="Cari cepat nama OSIS-MPR..."
                               class="form-input text-xs py-1.5 mb-1.5">
                        <select id="add_ketupel" name="ketua_pelaksana_user_id" class="form-input">
                            <option value="">-- Pilih Ketua Pelaksana (Opsional) --</option>
                            @foreach($osisMprUsers->groupBy('divisi_label') as $divLabel => $members)
                                <optgroup label="{{ $divLabel }}">
                                    @foreach($members as $u)
                                        <option value="{{ $u->id }}" {{ (string) old('ketua_pelaksana_user_id') === (string) $u->id ? 'selected' : '' }}>
                                            {{ $u->name }} &mdash; {{ $u->jabatan?->nama }}{{ $u->angkatan ? ' (Angk. ' . $u->angkatan->nomor . ')' : '' }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        @error('ketua_pelaksana_user_id')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label" for="add_kategori">Kategori</label>
                        <select id="add_kategori" name="kategori" class="form-input" required>
                            <option value="" disabled selected>Pilih kategori</option>
                            @foreach(['Program Kerja', 'Regulasi GDS', 'Bimbingan Prestasi', 'Aspirasi MPR'] as $kat)
                                <option value="{{ $kat }}" {{ old('kategori') == $kat ? 'selected' : '' }}>{{ $kat }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label" for="add_bidang">Seksi bidang</label>
                        <select id="add_bidang" name="seksi_bidang_id" class="form-input">
                            <option value="">Umum</option>
                            @foreach($sekbids as $sb)
                                <option value="{{ $sb->id }}" {{ old('seksi_bidang_id', Auth::user()->seksi_bidang_id) == $sb->id ? 'selected' : '' }}>
                                    Seksi Bidang {{ $sb->nomor }} &mdash; {{ \Illuminate\Support\Str::limit($sb->nama, 32) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="form-label" for="add_kanban">Status</label>
                        @if(Auth::user()->canApproveOrMoveProker())
                            <select id="add_kanban" name="kanban_status" class="form-input">
                                <option value="on_review" selected>On Review</option>
                                <option value="todo">To Do</option>
                                <option value="inprogress">In Progress</option>
                                <option value="blocked">Blocked</option>
                                <option value="done">Done</option>
                            </select>
                        @else
                            <input type="hidden" name="kanban_status" value="on_review">
                            <input id="add_kanban" type="text" value="On Review (Menunggu ACC)" readonly class="form-input bg-slate-100 text-slate-600 cursor-not-allowed">
                        @endif
                    </div>
                    <div>
                        <label class="form-label" for="add_prioritas">Prioritas</label>
                        <select id="add_prioritas" name="prioritas" class="form-input">
                            <option value="rendah">Rendah</option>
                            <option value="normal" selected>Normal</option>
                            <option value="tinggi">Tinggi</option>
                            <option value="kritis">Kritis</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label" for="add_progress">Progress (%)</label>
                        <input type="number" id="add_progress" name="persentase_selesai" min="0" max="100" value="0" class="form-input">
                    </div>
                </div>

                <div>
                    <label class="form-label" for="add_target">Target selesai</label>
                    <input type="datetime-local" id="add_target" name="target_selesai" value="{{ old('target_selesai') }}" class="form-input" required>
                </div>

                <div>
                    <label class="form-label" for="add_evaluasi">Catatan evaluasi</label>
                    <textarea id="add_evaluasi" name="catatan_evaluasi" rows="3" placeholder="Minimal 15 karakter" class="form-input" required>{{ old('catatan_evaluasi') }}</textarea>
                    @error('catatan_evaluasi')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <div class="flex gap-3 pt-2">
                    <button type="button" onclick="closeWoModal('addModal')" class="flex-1 btn-secondary">Batal</button>
                    <button type="submit" class="flex-1 btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div id="detailModal" role="dialog" aria-modal="true" aria-labelledby="detailModalTitle" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-[#00125e]/45 backdrop-blur-xs" onclick="closeWoModal('detailModal')"></div>
    <div class="absolute inset-0 flex items-center justify-center p-4">
        <div class="relative bg-white rounded w-full max-w-lg max-h-[90vh] overflow-y-auto">
            <div class="sticky top-0 bg-[#00175c] text-white px-6 py-4 flex items-center justify-between z-10">
                <div class="flex items-center gap-2 flex-wrap">
                    <span id="detailPrioritas" class="text-xs font-extrabold px-2 py-0.5 rounded-sm bg-white text-[#00175c]"></span>
                    <span id="detailBidang" class="text-xs font-bold px-2 py-0.5 rounded-sm bg-[#6194d3]/30 text-white border border-white/25"></span>
                    <span id="detailKategori" class="text-xs font-medium text-blue-200"></span>
                </div>
                <button type="button"
                        onclick="closeWoModal('detailModal')"
                        aria-label="Tutup detail kegiatan"
                        class="min-w-[36px] min-h-[36px] flex items-center justify-center rounded-sm text-white/80 hover:text-white hover:bg-white/15">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="p-6 space-y-5">
                <div>
                    <h2 id="detailModalTitle" class="text-lg font-extrabold text-[#00175c] leading-snug"></h2>
                    <p id="detailTarget" class="text-xs mt-1.5"></p>
                </div>

                <div class="grid grid-cols-2 gap-3 bg-[#dbe6f6] border border-[#00175c]/20 rounded-sm p-4 text-xs">
                    <div>
                        <p class="text-[#00175c]/70 font-bold uppercase tracking-wider text-[10px]">Penanggung Jawab</p>
                        <p id="detailPic" class="font-extrabold text-[#00175c] mt-0.5"></p>
                    </div>
                    <div>
                        <p class="text-[#00175c]/70 font-bold uppercase tracking-wider text-[10px]">Ketua Pelaksana</p>
                        <p id="detailKetupel" class="font-extrabold text-[#00175c] mt-0.5"></p>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <div class="flex items-center justify-between text-xs font-bold text-[#00175c]">
                        <span>Progress Pelaksanaan</span>
                        <span id="detailProgressText">0%</span>
                    </div>
                    <div class="w-full h-2.5 bg-slate-200 rounded-sm overflow-hidden">
                        <div id="detailProgressBar" class="h-full bg-[#00175c] transition-all" style="width: 0%;"></div>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <p class="text-xs font-bold text-[#00175c]">Catatan Evaluasi</p>
                    <p id="detailCatatan" class="text-sm text-slate-700 bg-slate-50 border border-slate-300 rounded-sm p-3.5 leading-relaxed"></p>
                </div>

                <div id="detailFeedbackDisplay" class="space-y-2 hidden">
                    <div id="detailMasukanPembinaWrap" class="hidden bg-[#dbe6f6] rounded-sm p-3 text-xs">
                        <p class="font-extrabold text-[#00175c]">Masukan Pembina OSIS:</p>
                        <p id="detailMasukanPembina" class="text-slate-700 mt-1"></p>
                    </div>
                    <div id="detailMasukanPenasihatWrap" class="hidden bg-[#e0e7ff] rounded-sm p-3 text-xs">
                        <p class="font-extrabold text-[#00175c]">Masukan Dewan Penasihat:</p>
                        <p id="detailMasukanPenasihat" class="text-slate-700 mt-1"></p>
                    </div>
                </div>

                @if(Auth::user()->canGiveProkerFeedback())
                    <form id="detailFeedbackForm" method="POST" class="pt-4 border-t border-slate-200 space-y-2.5">
                        @csrf
                        @method('PATCH')
                        <label class="form-label" for="detailFeedbackInput">
                            Beri Masukan ({{ Auth::user()->isPembina() ? 'Pembina OSIS' : 'Dewan Penasihat' }})
                        </label>
                        <textarea id="detailFeedbackInput" name="masukan" rows="2" class="form-input" placeholder="Tulis masukan atau arahan untuk proker ini..." required></textarea>
                        <button type="submit" class="btn-primary text-xs">Simpan Masukan</button>
                    </form>
                @endif

                @if(Auth::user()->canApproveOrMoveProker())
                <div class="pt-4 border-t border-slate-200 space-y-4">
                    <form id="detailStatusForm" method="POST">
                        @csrf
                        @method('PATCH')
                        <label class="form-label" for="detailStatusSelect">Ubah Status Kanban</label>
                        <select id="detailStatusSelect" name="kanban_status" onchange="this.form.submit()" class="form-input">
                            <option value="on_review">On Review (Usulan Baru)</option>
                            <option value="todo">To Do (Akan Dikerjakan)</option>
                            <option value="inprogress">In Progress (Sedang Jalan)</option>
                            <option value="blocked">Blocked (Terkendala)</option>
                            <option value="done">Done (Selesai)</option>
                        </select>
                    </form>

                    <div class="flex items-center gap-3">
                        <a id="detailEditLink" href="#" class="flex-1 btn-primary justify-center">
                            Edit Kegiatan
                        </a>
                        <button type="button" id="detailDeleteBtn" class="btn-danger px-4 py-2.5">
                            Hapus
                        </button>
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

<div id="deleteModal" role="dialog" aria-modal="true" aria-labelledby="deleteModalTitle" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-slate-900/40" onclick="closeWoModal('deleteModal')"></div>
    <div class="absolute inset-0 flex items-center justify-center p-4">
        <div class="relative bg-white border border-slate-200 rounded-xl w-full max-w-md p-6 space-y-4">
            <h2 id="deleteModalTitle" class="text-lg font-bold text-slate-900">Hapus Kegiatan?</h2>
            <p class="text-sm text-slate-600">Kegiatan berikut akan dihapus permanen:</p>
            <p id="deleteItemTitle" class="text-sm font-semibold text-slate-900"></p>
            <div class="flex gap-3 pt-2">
                <button type="button" onclick="closeWoModal('deleteModal')" class="flex-1 btn-secondary">Batal</button>
                <form id="deleteForm" method="POST" class="flex-1">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="w-full btn-danger">Hapus</button>
                </form>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
    function openKanbanDetailModal(el) {
        const d = el.dataset;
        document.getElementById('detailModalTitle').textContent = d.title;
        document.getElementById('detailPrioritas').textContent = d.prioritas;
        document.getElementById('detailBidang').textContent = d.bidang;
        document.getElementById('detailKategori').textContent = (d.jenis ? d.jenis + ' · ' : '') + d.kategori;
        document.getElementById('detailPic').textContent = d.pic;
        document.getElementById('detailKetupel').textContent = d.ketupel;
        document.getElementById('detailCatatan').textContent = d.catatan;
        document.getElementById('detailProgressText').textContent = d.progress + '%';
        document.getElementById('detailProgressBar').style.width = d.progress + '%';

        const mpWrap = document.getElementById('detailMasukanPembinaWrap');
        const mpenWrap = document.getElementById('detailMasukanPenasihatWrap');
        const fbDisp = document.getElementById('detailFeedbackDisplay');
        const mpText = d.masukanPembina || '';
        const mpenText = d.masukanPenasihat || '';
        mpWrap.classList.toggle('hidden', !mpText);
        mpenWrap.classList.toggle('hidden', !mpenText);
        fbDisp.classList.toggle('hidden', !mpText && !mpenText);
        document.getElementById('detailMasukanPembina').textContent = mpText;
        document.getElementById('detailMasukanPenasihat').textContent = mpenText;

        const fbForm = document.getElementById('detailFeedbackForm');
        if (fbForm) {
            fbForm.action = '/dashboard/' + d.id + '/feedback';
        }

        const targetEl = document.getElementById('detailTarget');
        targetEl.textContent = 'Target: ' + d.target + (d.overdue === '1' ? ' (Lewat tenggat)' : '');
        targetEl.className = 'text-xs mt-1.5 ' + (d.overdue === '1' ? 'text-red-600 font-semibold' : 'text-slate-500');

        const statusForm = document.getElementById('detailStatusForm');
        if (statusForm) {
            statusForm.action = '/dashboard/' + d.id + '/kanban';
            document.getElementById('detailStatusSelect').value = d.kanbanStatus;
            document.getElementById('detailEditLink').href = '/dashboard/' + d.id + '/edit';
            document.getElementById('detailDeleteBtn').onclick = function() {
                closeWoModal('detailModal');
                openDeleteModal(d.id, d.title);
            };
        }

        openWoModal('detailModal');
    }

    function openDeleteModal(id, title) {
        document.getElementById('deleteItemTitle').textContent = title;
        document.getElementById('deleteForm').action = '/dashboard/' + id;
        openWoModal('deleteModal');
    }

    function filterKetupelSelect(input, selectId) {
        const q = (input.value || '').toLowerCase().trim();
        const sel = document.getElementById(selectId);
        if (!sel) return;
        Array.from(sel.options).forEach(opt => {
            if (!opt.value || opt.selected) {
                opt.hidden = false;
                return;
            }
            opt.hidden = q !== '' && !opt.text.toLowerCase().includes(q);
        });
        Array.from(sel.querySelectorAll('optgroup')).forEach(grp => {
            const visible = Array.from(grp.children).some(o => !o.hidden);
            grp.hidden = !visible;
        });
    }
</script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const ctx = document.getElementById('prokerKanbanChart');
        if (!ctx) return;
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: ['On Review', 'To Do', 'In Progress', 'Blocked', 'Done'],
                datasets: [{
                    label: 'Jumlah Proker',
                    data: [
                        {{ $kanbanOnReview->count() }},
                        {{ $kanbanTodo->count() }},
                        {{ $kanbanInProgress->count() }},
                        {{ $kanbanBlocked->count() }},
                        {{ $kanbanDone->count() }}
                    ],
                    backgroundColor: ['#d97706', '#00175c', '#3b82f6', '#ef4444', '#10b981'],
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
            }
        });
    });
</script>
@endpush
