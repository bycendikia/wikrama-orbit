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
                <label class="form-label" for="nama_ketua_pelaksana">Ketua pelaksana</label>
                <input type="text" id="nama_ketua_pelaksana" name="nama_ketua_pelaksana" value="{{ old('nama_ketua_pelaksana', $kegiatan->nama_ketua_pelaksana) }}" class="form-input">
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
                <label class="form-label" for="bidang_pic">Seksi bidang</label>
                <select id="bidang_pic" name="bidang_pic" class="form-input">
                    <option value="0" {{ old('bidang_pic', $kegiatan->bidang_pic) == 0 ? 'selected' : '' }}>Umum</option>
                    @for($b = 1; $b <= 10; $b++)
                        <option value="{{ $b }}" {{ old('bidang_pic', $kegiatan->bidang_pic) == $b ? 'selected' : '' }}>Seksi Bidang {{ $b }}</option>
                    @endfor
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="form-label" for="kanban_status">Status</label>
                <select id="kanban_status" name="kanban_status" class="form-input">
                    @foreach(['todo' => 'To Do', 'inprogress' => 'In Progress', 'blocked' => 'Blocked', 'done' => 'Done'] as $kVal => $kLbl)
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
@endsection
