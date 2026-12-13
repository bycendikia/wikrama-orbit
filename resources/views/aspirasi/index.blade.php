@extends('layouts.app')
@section('title', 'Aspirasi MPR Wikrama')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-12">

    <div>
        <h1 class="text-2xl font-bold text-slate-900">Aspirasi MPR</h1>
        <p class="text-sm text-slate-600 mt-1">Kirim aspirasi untuk MPR SMKS Wikrama Bogor.</p>
    </div>

    @auth
        <div class="border-y border-slate-200 py-8">
            <h2 class="text-base font-bold text-slate-900 mb-5">Tulis Aspirasi</h2>
            <form method="POST" action="/aspirasi" class="space-y-5">
                @csrf
                <div>
                    <label class="form-label" for="judul">Judul</label>
                    <input id="judul" name="judul" type="text" class="form-input @error('judul') border-red-400 @enderror"
                           placeholder="Judul singkat" value="{{ old('judul') }}" required>
                    @error('judul')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="form-label" for="isi">Isi aspirasi</label>
                    <textarea id="isi" name="isi" rows="4"
                              class="form-input @error('isi') border-red-400 @enderror"
                              placeholder="Minimal 20 karakter" minlength="20" required>{{ old('isi') }}</textarea>
                    @error('isi')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <button type="submit" class="btn-primary">Kirim</button>
                </div>
            </form>
        </div>
    @else
        <div class="border-y border-slate-200 py-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <p class="text-sm text-slate-700">Masuk dengan akun sekolah untuk menulis aspirasi.</p>
            <div class="flex items-center gap-3">
                <a href="/login" class="btn-primary">Masuk</a>
                <a href="/register" class="btn-secondary">Daftar</a>
            </div>
        </div>
    @endauth

    <div>
        <div class="mb-4 flex items-center justify-between">
            <h2 class="text-base font-bold text-slate-900">Aspirasi Masuk</h2>
            <span class="text-xs text-slate-500">{{ $aspirasi->total() }} data</span>
        </div>

        @if($aspirasi->count() > 0)
            <div class="divide-y divide-slate-200">
                @foreach($aspirasi as $item)
                    @php
                        $statusLabels = [
                            'menunggu' => 'Menunggu',
                            'diproses' => 'Diproses',
                            'selesai'  => 'Selesai',
                        ];
                        $statusLabel = $statusLabels[$item->status] ?? 'Menunggu';
                        $canRespond = Auth::check() && in_array(Auth::user()->role, ['pembina','dewan_penasihat','mpr','dewan_harian']);
                    @endphp
                    <div class="py-6 space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <h3 class="text-base font-bold text-slate-900">{{ $item->judul }}</h3>
                            <span class="text-xs font-semibold text-slate-600 shrink-0">{{ $statusLabel }}</span>
                        </div>

                        <p class="text-sm text-slate-700 leading-relaxed">{{ $item->isi }}</p>

                        <div class="flex items-center gap-3 flex-wrap text-xs text-slate-500">
                            <span>{{ $item->nama_pengirim }} ({{ ucfirst(str_replace('_', ' ', $item->role_pengirim)) }})</span>
                            <span>&bull; {{ \Carbon\Carbon::parse($item->created_at)->diffForHumans() }}</span>

                            @if($canRespond)
                                <button type="button"
                                        onclick="openWoModal('respondModal-{{ $item->id }}')"
                                        class="ml-auto inline-flex items-center min-h-[44px] px-3 text-xs font-semibold text-[#00175c] hover:underline">
                                    Tanggapi
                                </button>
                            @endif
                        </div>

                        @if(!empty($item->tanggapan))
                            <div class="pt-3 pl-4 border-l-2 border-slate-300 text-xs text-slate-700 space-y-1">
                                <p class="font-semibold text-slate-900">Tanggapan MPR:</p>
                                <p>{{ $item->tanggapan }}</p>
                            </div>
                        @endif
                    </div>

                    @if($canRespond)
                        <div id="respondModal-{{ $item->id }}" role="dialog" aria-modal="true" aria-labelledby="respondTitle-{{ $item->id }}" class="hidden fixed inset-0 z-50 flex items-center justify-center px-4">
                            <div class="absolute inset-0 bg-slate-900/40" onclick="closeWoModal('respondModal-{{ $item->id }}')"></div>
                            <div class="relative bg-white border border-slate-200 rounded-xl w-full max-w-lg p-6">
                                <div class="flex items-center justify-between mb-4">
                                    <h3 id="respondTitle-{{ $item->id }}" class="text-base font-bold text-slate-900">Tanggapi Aspirasi</h3>
                                    <button type="button"
                                            onclick="closeWoModal('respondModal-{{ $item->id }}')"
                                            aria-label="Tutup modal tanggapan"
                                            class="min-w-[44px] min-h-[44px] flex items-center justify-center text-slate-500 hover:text-slate-900">
                                        <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </button>
                                </div>
                                <form method="POST" action="/aspirasi/{{ $item->id }}" class="space-y-4">
                                    @csrf
                                    @method('PATCH')
                                    <div>
                                        <label class="form-label" for="status-{{ $item->id }}">Status</label>
                                        <select id="status-{{ $item->id }}" name="status" class="form-input" required>
                                            <option value="menunggu" {{ $item->status === 'menunggu' ? 'selected' : '' }}>Menunggu</option>
                                            <option value="diproses" {{ $item->status === 'diproses' ? 'selected' : '' }}>Diproses</option>
                                            <option value="selesai" {{ $item->status === 'selesai' ? 'selected' : '' }}>Selesai</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="form-label" for="tanggapan-{{ $item->id }}">Tanggapan MPR</label>
                                        <textarea id="tanggapan-{{ $item->id }}" name="tanggapan" rows="4" class="form-input"
                                                  placeholder="Jawaban resmi MPR">{{ old('tanggapan', $item->tanggapan) }}</textarea>
                                    </div>
                                    <div class="flex justify-end gap-3 pt-2">
                                        <button type="button" onclick="closeWoModal('respondModal-{{ $item->id }}')" class="btn-secondary">Batal</button>
                                        <button type="submit" class="btn-primary">Simpan</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>

            <div class="mt-8">
                {{ $aspirasi->links() }}
            </div>
        @else
            <p class="py-12 text-sm text-slate-500 text-center">Belum ada aspirasi masuk.</p>
        @endif
    </div>

</div>
@endsection
