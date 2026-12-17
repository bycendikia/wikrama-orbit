@extends('layouts.app')
@section('title', 'Edit Kegiatan')

@section('content')
<div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-8">

    <div>
        <a href="/dashboard" class="inline-flex items-center min-h-[44px] text-sm font-medium text-slate-600 hover:text-[#00175c]">
            Kembali ke Dashboard
        </a>
        <h1 class="text-2xl font-bold text-slate-900 mt-2">Edit Kegiatan</h1>
    </div>

    <form method="POST" action="/dashboard/{{ $kegiatan->id }}" class="space-y-6">
        @csrf
        @method('PUT')

        <div>
            <label class="form-label" for="title">Nama kegiatan</label>
            <input type="text" id="title" name="title" value="{{ old('title', $kegiatan->title) }}" placeholder="Minimal 4 karakter" class="form-input @error('title') border-red-400 @enderror" required>
            @error('title')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="form-label" for="penanggung_jawab">Penanggung jawab</label>
                <input type="text" id="penanggung_jawab" name="penanggung_jawab" value="{{ old('penanggung_jawab', $kegiatan->penanggung_jawab) }}" class="form-input @error('penanggung_jawab') border-red-400 @enderror" required>
            </div>
            <div>
                <label class="form-label" for="ketua_pelaksana_user_id">Ketua pelaksana (OSIS-MPR)</label>
                <input type="search"
                       aria-label="Filter nama ketua pelaksana"
                       oninput="filterKetupelSelect(this, 'ketua_pelaksana_user_id')"
                       placeholder="Cari cepat nama anggota OSIS-MPR..."
                       class="form-input text-xs py-1.5 mb-1.5">
                <select id="ketua_pelaksana_user_id" name="ketua_pelaksana_user_id" class="form-input">
                    <option value="">-- Pilih Ketua Pelaksana (Opsional) --</option>
                    @foreach($osisMprUsers->groupBy('divisi_label') as $divLabel => $members)
                        <optgroup label="{{ $divLabel }}">
                            @foreach($members as $u)
                                <option value="{{ $u->id }}" {{ (string) old('ketua_pelaksana_user_id', $kegiatan->ketua_pelaksana_user_id) === (string) $u->id ? 'selected' : '' }}>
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
                <label class="form-label" for="kategori">Kategori</label>
                <select id="kategori" name="kategori" class="form-input" required>
                    @foreach(['Program Kerja', 'Regulasi GDS', 'Bimbingan Prestasi', 'Aspirasi MPR'] as $kat)
                        <option value="{{ $kat }}" {{ old('kategori', $kegiatan->kategori) === $kat ? 'selected' : '' }}>{{ $kat }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label" for="seksi_bidang_id">Seksi bidang</label>
                <select id="seksi_bidang_id" name="seksi_bidang_id" class="form-input">
                    <option value="">Umum</option>
                    @foreach($sekbids as $sb)
                        <option value="{{ $sb->id }}" {{ old('seksi_bidang_id', $kegiatan->seksi_bidang_id) == $sb->id ? 'selected' : '' }}>
                            Seksi Bidang {{ $sb->nomor }} &mdash; {{ \Illuminate\Support\Str::limit($sb->nama, 32) }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="form-label" for="kanban_status">Status</label>
                <select id="kanban_status" name="kanban_status" class="form-input">
                    @foreach(['on_review' => 'On Review', 'todo' => 'To Do', 'inprogress' => 'In Progress', 'blocked' => 'Blocked', 'done' => 'Done'] as $kVal => $kLbl)
                        <option value="{{ $kVal }}" {{ old('kanban_status', $kegiatan->kanban_status) === $kVal ? 'selected' : '' }}>{{ $kLbl }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label" for="prioritas">Prioritas</label>
                <select id="prioritas" name="prioritas" class="form-input">
                    @foreach(['rendah' => 'Rendah', 'normal' => 'Normal', 'tinggi' => 'Tinggi', 'kritis' => 'Kritis'] as $pVal => $pLbl)
                        <option value="{{ $pVal }}" {{ old('prioritas', $kegiatan->prioritas) === $pVal ? 'selected' : '' }}>{{ $pLbl }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label" for="persentase_selesai">Progress (%)</label>
                <input type="number" id="persentase_selesai" name="persentase_selesai" min="0" max="100" value="{{ old('persentase_selesai', $kegiatan->persentase_selesai ?? 0) }}" class="form-input">
            </div>
        </div>

        <div>
            <label class="form-label" for="target_selesai">Target selesai</label>
            <input type="datetime-local" id="target_selesai" name="target_selesai" value="{{ old('target_selesai', $kegiatan->target_selesai ? \Carbon\Carbon::parse($kegiatan->target_selesai)->format('Y-m-d\TH:i') : '') }}" class="form-input @error('target_selesai') border-red-400 @enderror" required>
            @error('target_selesai')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
        </div>

        <div>
            <label class="form-label" for="catatan_evaluasi">Catatan evaluasi</label>
            <textarea id="catatan_evaluasi" name="catatan_evaluasi" rows="4" placeholder="Minimal 15 karakter" class="form-input @error('catatan_evaluasi') border-red-400 @enderror" required>{{ old('catatan_evaluasi', $kegiatan->catatan_evaluasi) }}</textarea>
            @error('catatan_evaluasi')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
        </div>

        <div class="pt-4 border-t border-slate-200 flex gap-3">
            <a href="/dashboard" class="flex-1 btn-secondary">Batal</a>
            <button type="submit" class="flex-1 btn-primary">Simpan</button>
        </div>
    </form>
</div>

@push('scripts')
<script>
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
@endpush
@endsection
