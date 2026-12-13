@extends('layouts.app')
@section('title', 'Buat Live Event')

@section('content')
<div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-8">

    <div>
        <a href="/live-events" class="inline-flex items-center min-h-[44px] text-sm font-medium text-slate-600 hover:text-[#00175c]">
            Kembali ke Live Events
        </a>
        <h1 class="text-2xl font-bold text-slate-900 mt-2">Buat Live Event</h1>
        <p class="text-sm text-slate-600 mt-1">Isi detail event dan daftar kandidat.</p>
    </div>

    <form method="POST" action="/live-events" class="space-y-6">
        @csrf

        <div>
            <label class="form-label" for="judul">Judul event</label>
            <input id="judul" name="judul" type="text"
                   class="form-input {{ $errors->has('judul') ? 'border-red-400' : '' }}"
                   placeholder="Contoh: Pemilihan Ketua OSIS 2026"
                   value="{{ old('judul') }}" required>
            @error('judul')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label class="form-label" for="jenis">Jenis</label>
            <select id="jenis" name="jenis"
                    class="form-input {{ $errors->has('jenis') ? 'border-red-400' : '' }}" required>
                <option value="" disabled {{ old('jenis') ? '' : 'selected' }}>Pilih jenis</option>
                <option value="pemilu" {{ old('jenis') === 'pemilu' ? 'selected' : '' }}>Pemilu</option>
                <option value="lomba" {{ old('jenis') === 'lomba' ? 'selected' : '' }}>Lomba</option>
                <option value="voting_umum" {{ old('jenis') === 'voting_umum' ? 'selected' : '' }}>Voting Umum</option>
            </select>
            @error('jenis')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label class="form-label" for="deskripsi">Deskripsi</label>
            <textarea id="deskripsi" name="deskripsi" rows="3"
                      class="form-input {{ $errors->has('deskripsi') ? 'border-red-400' : '' }}"
                      placeholder="Keterangan singkat event">{{ old('deskripsi') }}</textarea>
            @error('deskripsi')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="form-label" for="mulai_at">Mulai</label>
                <input id="mulai_at" name="mulai_at" type="datetime-local"
                       class="form-input {{ $errors->has('mulai_at') ? 'border-red-400' : '' }}"
                       value="{{ old('mulai_at') }}" required>
                @error('mulai_at')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="form-label" for="selesai_at">Selesai</label>
                <input id="selesai_at" name="selesai_at" type="datetime-local"
                       class="form-input {{ $errors->has('selesai_at') ? 'border-red-400' : '' }}"
                       value="{{ old('selesai_at') }}" required>
                @error('selesai_at')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
        </div>

        <div>
            <div class="flex items-center justify-between mb-3">
                <label class="form-label mb-0" for="kandidat-1">Kandidat (minimal 2)</label>
                <button type="button" id="addKandidat" class="btn-secondary text-xs">Tambah Kandidat</button>
            </div>
            <div id="kandidatList" class="space-y-3">
                <div class="kandidat-row flex items-center gap-2">
                    <input id="kandidat-1" type="text" name="kandidat[]" class="form-input" placeholder="Nama kandidat 1" required value="{{ old('kandidat.0') }}">
                    <button type="button" aria-label="Hapus kandidat 1" class="remove-kandidat min-w-[44px] min-h-[44px] rounded-lg border border-slate-200 flex items-center justify-center text-slate-500 hover:text-red-600 shrink-0" disabled>
                        <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <div class="kandidat-row flex items-center gap-2">
                    <input id="kandidat-2" type="text" name="kandidat[]" class="form-input" placeholder="Nama kandidat 2" required value="{{ old('kandidat.1') }}">
                    <button type="button" aria-label="Hapus kandidat 2" class="remove-kandidat min-w-[44px] min-h-[44px] rounded-lg border border-slate-200 flex items-center justify-center text-slate-500 hover:text-red-600 shrink-0">
                        <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>
            @error('kandidat')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            @error('kandidat.*')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>

        <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200">
            <a href="/live-events" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">Simpan</button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const list = document.getElementById('kandidatList');
        const addBtn = document.getElementById('addKandidat');
        let counter = list.querySelectorAll('.kandidat-row').length;

        function updateRemoveButtons() {
            const rows = list.querySelectorAll('.kandidat-row');
            rows.forEach(function (row) {
                const btn = row.querySelector('.remove-kandidat');
                btn.disabled = rows.length <= 2;
            });
        }

        addBtn.addEventListener('click', function () {
            counter++;
            const row = document.createElement('div');
            row.className = 'kandidat-row flex items-center gap-2';
            row.innerHTML =
                '<input type="text" name="kandidat[]" class="form-input" placeholder="Nama kandidat ' + counter + '" required>' +
                '<button type="button" aria-label="Hapus kandidat ' + counter + '" class="remove-kandidat min-w-[44px] min-h-[44px] rounded-lg border border-slate-200 flex items-center justify-center text-slate-500 hover:text-red-600 shrink-0">' +
                '<svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>' +
                '</button>';
            list.appendChild(row);
            row.querySelector('.remove-kandidat').addEventListener('click', removeRow);
            updateRemoveButtons();
        });

        function removeRow() {
            this.closest('.kandidat-row').remove();
            updateRemoveButtons();
        }

        list.querySelectorAll('.remove-kandidat').forEach(function (btn) {
            btn.addEventListener('click', removeRow);
        });

        updateRemoveButtons();
    })();
</script>
@endpush
