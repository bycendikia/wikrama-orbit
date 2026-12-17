@extends('layouts.app')
@section('title', 'Aspirasi MPR Wikrama')
@section('main_class', 'bg-[#eff4f9]')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">

    {{-- Header Banner Aspirasi --}}
    <div class="bg-[#00175c] text-white rounded p-6 md:p-8 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
        <div class="space-y-2 max-w-2xl">
            <div class="flex flex-wrap items-center gap-2 text-xs font-bold uppercase tracking-widest text-[#93c5fd]">
                <span>Saluran Suara Siswa</span>
                <span>&bull;</span>
                <span>MPR SMKS Wikrama Bogor</span>
            </div>
            <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight">
                Aspirasi &amp; Tindak Lanjut MPR
            </h1>
            <p class="text-xs sm:text-sm text-blue-100 leading-relaxed">
                Sampaikan saran fasilitas, pembelajaran, maupun kegiatan sekolah. Setiap aspirasi dipantau terbuka dan ditanggapi langsung oleh Majelis Permusyawaratan Rayon (MPR).
            </p>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-center shrink-0">
            <div class="bg-white/10 rounded-sm px-4 py-2.5">
                <p class="text-lg font-extrabold text-white leading-none">{{ $counts['total'] }}</p>
                <p class="text-[11px] text-blue-200 mt-1">Total</p>
            </div>
            <div class="bg-amber-500/20 border border-amber-300/30 rounded-sm px-4 py-2.5">
                <p class="text-lg font-extrabold text-amber-200 leading-none">{{ $counts['menunggu'] }}</p>
                <p class="text-[11px] text-amber-100 mt-1">Menunggu</p>
            </div>
            <div class="bg-blue-400/20 border border-blue-300/30 rounded-sm px-4 py-2.5">
                <p class="text-lg font-extrabold text-blue-100 leading-none">{{ $counts['diproses'] }}</p>
                <p class="text-[11px] text-blue-100 mt-1">Diproses</p>
            </div>
            <div class="bg-emerald-500/20 border border-emerald-300/30 rounded-sm px-4 py-2.5">
                <p class="text-lg font-extrabold text-emerald-200 leading-none">{{ $counts['selesai'] }}</p>
                <p class="text-[11px] text-emerald-100 mt-1">Selesai</p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        {{-- Kolom Kiri: Form Tulis Aspirasi --}}
        <div class="lg:col-span-4 lg:sticky lg:top-6 space-y-4">
            @auth
                <div class="bg-white border border-slate-200 border-t-4 border-t-[#00175c] rounded p-6 space-y-5">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-[#1d4ed8]">Suara Warga Sekolah</p>
                        <h2 class="text-lg font-extrabold text-[#00175c]">Tulis Aspirasi Baru</h2>
                        <p class="text-xs text-slate-500 mt-1">Terkirim sebagai <strong class="text-slate-700">{{ Auth::user()->name }}</strong>.</p>
                    </div>

                    <form method="POST" action="/aspirasi" class="space-y-4">
                        @csrf
                        <div>
                            <label class="form-label" for="judul">Judul Aspirasi</label>
                            <input id="judul" name="judul" type="text"
                                   class="form-input {{ $errors->has('judul') ? 'border-red-400' : '' }}"
                                   placeholder="Contoh: Tambah kipas atau dispenser di Gedung B"
                                   value="{{ old('judul') }}" required>
                            @error('judul')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="form-label" for="isi">Detail Usulan / Keluhan</label>
                            <textarea id="isi" name="isi" rows="4"
                                      class="form-input {{ $errors->has('isi') ? 'border-red-400' : '' }}"
                                      placeholder="Jelaskan lokasi, kondisi, dan saran perbaikan (min. 20 karakter)"
                                      minlength="20" required>{{ old('isi') }}</textarea>
                            @error('isi')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <button type="submit" class="btn-primary w-full justify-center">Kirim Aspirasi ke MPR</button>
                    </form>
                </div>
            @else
                <div class="bg-white border border-slate-200 border-t-4 border-t-[#00175c] rounded p-6 space-y-4">
                    <h2 class="text-base font-extrabold text-[#00175c]">Ingin Mengirim Aspirasi?</h2>
                    <p class="text-xs text-slate-600 leading-relaxed">Masuk dengan akun SMKS Wikrama Bogor untuk menyampaikan masukan sarana, kegiatan, atau program OSIS-MPR.</p>
                    <div class="flex items-center gap-3">
                        <a href="/login" class="btn-primary flex-1 justify-center">Masuk</a>
                        <a href="/register" class="btn-secondary flex-1 justify-center">Daftar</a>
                    </div>
                </div>
            @endauth

            <div class="bg-[#dbe6f6] border border-[#00175c]/15 rounded p-4 text-xs text-[#00175c] space-y-1.5">
                <p class="font-extrabold">Alur Penanganan MPR:</p>
                <p>1. <span class="font-bold text-amber-800">Menunggu</span>: Masuk antrean sidang/tinjauan MPR.</p>
                <p>2. <span class="font-bold text-[#1d4ed8]">Diproses</span>: Sedang dikoordinasikan ke OSIS/Sekolah.</p>
                <p>3. <span class="font-bold text-emerald-800">Selesai</span>: Sudah ada jawaban atau tindak lanjut resmi.</p>
            </div>
        </div>

        {{-- Kolom Kanan: Daftar Kartu Aspirasi --}}
        <div class="lg:col-span-8 space-y-4">
            <div class="bg-white border border-slate-200 rounded p-3 flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap gap-2 text-xs">
                    <a href="/aspirasi"
                       class="px-3 py-1.5 rounded-sm font-bold transition-colors {{ $statusFilter === 'all' ? 'bg-[#00175c] text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                        Semua ({{ $counts['total'] }})
                    </a>
                    <a href="/aspirasi?status=menunggu"
                       class="px-3 py-1.5 rounded-sm font-bold transition-colors {{ $statusFilter === 'menunggu' ? 'bg-amber-600 text-white' : 'bg-amber-50 text-amber-900 hover:bg-amber-100' }}">
                        Menunggu ({{ $counts['menunggu'] }})
                    </a>
                    <a href="/aspirasi?status=diproses"
                       class="px-3 py-1.5 rounded-sm font-bold transition-colors {{ $statusFilter === 'diproses' ? 'bg-[#1d4ed8] text-white' : 'bg-blue-50 text-[#00175c] hover:bg-blue-100' }}">
                        Diproses ({{ $counts['diproses'] }})
                    </a>
                    <a href="/aspirasi?status=selesai"
                       class="px-3 py-1.5 rounded-sm font-bold transition-colors {{ $statusFilter === 'selesai' ? 'bg-emerald-700 text-white' : 'bg-emerald-50 text-emerald-900 hover:bg-emerald-100' }}">
                        Selesai ({{ $counts['selesai'] }})
                    </a>
                </div>
                <span class="text-xs font-semibold text-slate-500">Menampilkan {{ $aspirasi->count() }} dari {{ $aspirasi->total() }}</span>
            </div>

            @if($aspirasi->count() > 0)
                <div class="space-y-4">
                    @foreach($aspirasi as $item)
                        @php
                            $statusLabels = [
                                'menunggu' => 'Menunggu Ditinjau',
                                'diproses' => 'Sedang Diproses',
                                'selesai'  => 'Selesai',
                            ];
                            $statusBadge = match($item->status) {
                                'selesai'  => 'bg-emerald-100 text-emerald-900 border border-emerald-300',
                                'diproses' => 'bg-[#dbe6f6] text-[#00175c] border border-[#93c5fd]',
                                default    => 'bg-amber-100 text-amber-900 border border-amber-300',
                            };
                            $borderLeft = match($item->status) {
                                'selesai'  => 'border-l-emerald-600',
                                'diproses' => 'border-l-[#1d4ed8]',
                                default    => 'border-l-amber-500',
                            };
                            $statusLabel = $statusLabels[$item->status] ?? 'Menunggu Ditinjau';
                            $canRespond = Auth::check() && Auth::user()->canReplyAspirasi();
                            $rawSenderName = $item->pengirim?->name ?? 'Warga Wikrama';
                            $senderName = preg_replace('/\s*\(Warga\)$/i', '', $rawSenderName);
                            $senderRole = $item->pengirim?->role_label ?? 'Warga Wikrama';
                        @endphp

                        <article class="bg-white border border-slate-200 border-l-4 {{ $borderLeft }} rounded overflow-hidden">
                            <div class="p-5 space-y-3">
                                <div class="flex items-start justify-between gap-3">
                                    <h3 class="text-base font-extrabold text-[#00175c] leading-snug">{{ $item->judul }}</h3>
                                    <span class="px-2.5 py-1 rounded-sm text-[11px] font-extrabold shrink-0 {{ $statusBadge }}">
                                        {{ $statusLabel }}
                                    </span>
                                </div>

                                <p class="text-sm text-slate-700 leading-relaxed">{{ $item->isi }}</p>

                                @if(!empty($item->tanggapan))
                                    <div class="bg-[#eff6ff] border border-[#bfdbfe] rounded-sm p-3.5 text-xs space-y-1">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <span class="font-extrabold text-[#00175c] uppercase tracking-wider text-[11px]">
                                                Tanggapan Resmi {{ $item->penanggap?->role_label ?? 'MPR' }}
                                            </span>
                                            @if($item->penanggap)
                                                <span class="text-[11px] font-semibold text-[#1d4ed8]">Oleh {{ $item->penanggap->name }}</span>
                                            @endif
                                        </div>
                                        <p class="text-slate-800 leading-relaxed">{{ $item->tanggapan }}</p>
                                    </div>
                                @endif
                            </div>

                            <div class="bg-slate-50 border-t border-slate-100 px-5 py-3 flex flex-wrap items-center justify-between gap-3 text-xs">
                                <div class="flex items-center gap-2.5 text-slate-600">
                                    <span class="w-7 h-7 rounded-sm bg-[#00175c] text-white text-[11px] font-extrabold flex items-center justify-center shrink-0">
                                        {{ strtoupper(substr($senderName, 0, 1)) }}
                                    </span>
                                    <div>
                                        <span class="font-bold text-slate-800">{{ $senderName }}</span>
                                        <span class="px-2 py-0.5 ml-1 rounded-sm bg-white border border-slate-200 text-[11px] font-semibold text-slate-600">{{ $senderRole }}</span>
                                        <span class="text-slate-400 ml-1.5">&bull; {{ \Carbon\Carbon::parse($item->created_at)->diffForHumans() }}</span>
                                    </div>
                                </div>

                                @if($canRespond)
                                    <div class="flex items-center gap-2">
                                        <button type="button"
                                                onclick="openWoModal('respondModal-{{ $item->id }}')"
                                                class="px-3.5 py-1.5 rounded-sm bg-[#00175c] text-white font-bold hover:bg-[#1d4ed8] transition-colors">
                                            {{ $item->tanggapan ? 'Edit Tanggapan' : 'Tanggapi' }}
                                        </button>
                                        <form method="POST" action="/aspirasi/{{ $item->id }}" onsubmit="return confirm('Hapus aspirasi ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1.5 rounded-sm bg-red-50 text-red-700 font-bold hover:bg-red-100">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            </div>
                        </article>

                        @if($canRespond)
                            <div id="respondModal-{{ $item->id }}" role="dialog" aria-modal="true" aria-labelledby="respondTitle-{{ $item->id }}" class="hidden fixed inset-0 z-50 flex items-center justify-center px-4">
                                <div class="absolute inset-0 bg-slate-900/45" onclick="closeWoModal('respondModal-{{ $item->id }}')"></div>
                                <div class="relative bg-white border border-slate-200 rounded w-full max-w-lg overflow-hidden">
                                    <div class="bg-[#00175c] text-white px-6 py-4 flex items-center justify-between">
                                        <h3 id="respondTitle-{{ $item->id }}" class="text-base font-extrabold">Tanggapi Aspirasi</h3>
                                        <button type="button"
                                                onclick="closeWoModal('respondModal-{{ $item->id }}')"
                                                aria-label="Tutup modal tanggapan"
                                                class="min-w-[36px] min-h-[36px] flex items-center justify-center text-white/80 hover:text-white">
                                            <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                        </button>
                                    </div>
                                    <form method="POST" action="/aspirasi/{{ $item->id }}" class="p-6 space-y-4">
                                        @csrf
                                        @method('PATCH')
                                        <div class="bg-[#eff4f9] p-3 rounded-sm text-xs">
                                            <p class="font-bold text-[#00175c]">{{ $item->judul }}</p>
                                        </div>
                                        <div>
                                            <label class="form-label" for="status-{{ $item->id }}">Status Penanganan</label>
                                            <select id="status-{{ $item->id }}" name="status" class="form-input" required>
                                                <option value="menunggu" {{ $item->status === 'menunggu' ? 'selected' : '' }}>Menunggu</option>
                                                <option value="diproses" {{ $item->status === 'diproses' ? 'selected' : '' }}>Diproses</option>
                                                <option value="selesai" {{ $item->status === 'selesai' ? 'selected' : '' }}>Selesai</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="form-label" for="tanggapan-{{ $item->id }}">Tanggapan Resmi MPR</label>
                                            <textarea id="tanggapan-{{ $item->id }}" name="tanggapan" rows="4" class="form-input"
                                                      placeholder="Tulis jawaban atau hasil koordinasi resmi MPR">{{ old('tanggapan', $item->tanggapan) }}</textarea>
                                        </div>
                                        <div class="flex justify-end gap-3 pt-2">
                                            <button type="button" onclick="closeWoModal('respondModal-{{ $item->id }}')" class="btn-secondary">Batal</button>
                                            <button type="submit" class="btn-primary">Simpan Tanggapan</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>

                <div class="mt-6">
                    {{ $aspirasi->links() }}
                </div>
            @else
                <div class="bg-white border border-slate-200 rounded py-12 text-center">
                    <p class="text-sm font-semibold text-slate-500">Belum ada aspirasi pada status ini.</p>
                </div>
            @endif
        </div>
    </div>

</div>
@endsection
