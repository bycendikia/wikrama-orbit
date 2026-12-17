@extends('layouts.app')
@section('title', 'Edit Anggota Pengurus')

@section('content')
<div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-8">

    <div>
        <a href="/monitoring" class="inline-flex items-center min-h-[44px] text-sm font-medium text-slate-600 hover:text-[#00175c]">
            Kembali ke Monitoring
        </a>
        <h1 class="text-2xl font-bold text-slate-900 mt-2">Edit Anggota</h1>
    </div>

    <form method="POST" action="/monitoring/{{ $anggota->id }}" class="space-y-5">
        @csrf
        @method('PUT')

        <div>
            <label for="edit_name" class="form-label">Nama lengkap</label>
            <input id="edit_name" type="text" name="name" value="{{ old('name', $anggota->name) }}" required class="form-input">
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="edit_username" class="form-label">Username</label>
                <input id="edit_username" type="text" value="{{ $anggota->username }}" disabled readonly class="form-input bg-slate-50 text-slate-500">
            </div>
            <div>
                <label for="edit_email" class="form-label">Email</label>
                <input id="edit_email" type="email" value="{{ $anggota->email }}" disabled readonly class="form-input bg-slate-50 text-slate-500">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label for="edit_nis" class="form-label">NIS</label>
                <input id="edit_nis" type="text" name="nis" value="{{ old('nis', $anggota->nis) }}" class="form-input" placeholder="Contoh: 124082">
            </div>
            <div>
                <label for="edit_rombel_id" class="form-label">Rombel</label>
                <select id="edit_rombel_id" name="rombel_id" class="form-input">
                    <option value="">Pilih rombel</option>
                    @foreach($rombels as $rom)
                        <option value="{{ $rom->id }}" {{ (string) old('rombel_id', $anggota->rombel_id) === (string) $rom->id ? 'selected' : '' }}>
                            {{ $rom->nama }} ({{ $rom->jurusan?->kode ?? '-' }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="edit_rayon_id" class="form-label">Rayon</label>
                <select id="edit_rayon_id" name="rayon_id" class="form-input">
                    <option value="">Pilih rayon</option>
                    @foreach($rayons as $ray)
                        <option value="{{ $ray->id }}" {{ (string) old('rayon_id', $anggota->rayon_id) === (string) $ray->id ? 'selected' : '' }}>{{ $ray->nama }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="jabatanSelect" class="form-label">Jabatan (Tabel Master)</label>
                <select name="jabatan_id" id="jabatanSelect" required class="form-input">
                    <option value="">Pilih jabatan</option>
                    @foreach($jabatans->groupBy('kelompok') as $kel => $group)
                        <optgroup label="{{ str_replace('_', ' ', \Illuminate\Support\Str::title($kel)) }}">
                            @foreach($group as $j)
                                <option value="{{ $j->id }}"
                                        data-kelompok="{{ $j->kelompok }}"
                                        data-nama="{{ $j->nama }}"
                                        {{ (string) old('jabatan_id', $anggota->jabatan_id) === (string) $j->id ? 'selected' : '' }}>
                                    {{ $j->nama }}
                                </option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="edit_angkatan_id" class="form-label">Angkatan</label>
                <select id="edit_angkatan_id" name="angkatan_id" class="form-input">
                    <option value="">Pilih angkatan</option>
                    @foreach($angkatans as $ang)
                        <option value="{{ $ang->id }}" {{ (string) old('angkatan_id', $anggota->angkatan_id) === (string) $ang->id ? 'selected' : '' }}>
                            Angkatan {{ $ang->nomor }}{{ $ang->is_aktif ? '' : ' (Arsip)' }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div id="bidangWrapper" class="hidden">
            <label for="edit_seksi_bidang_id" class="form-label">Seksi bidang</label>
            <select id="edit_seksi_bidang_id" name="seksi_bidang_id" class="form-input">
                <option value="">Pilih bidang</option>
                @foreach($seksiBidangs as $sb)
                    <option value="{{ $sb->id }}" data-nomor="{{ $sb->nomor }}" {{ (string) old('seksi_bidang_id', $anggota->seksi_bidang_id) === (string) $sb->id ? 'selected' : '' }}>
                        Bidang {{ $sb->nomor }} &mdash; {{ \Illuminate\Support\Str::limit($sb->nama, 42) }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="edit_jk" class="form-label">Jenis Kelamin</label>
            <select id="edit_jk" name="jenis_kelamin" class="form-input" required>
                <option value="L" {{ old('jenis_kelamin', $anggota->jenis_kelamin ?? 'L') === 'L' ? 'selected' : '' }}>Laki-laki (Pria)</option>
                <option value="P" {{ old('jenis_kelamin', $anggota->jenis_kelamin) === 'P' ? 'selected' : '' }}>Perempuan (Wanita)</option>
            </select>
        </div>

        <div class="flex items-center gap-3 pt-4 border-t border-slate-200">
            <a href="/monitoring" class="flex-1 btn-secondary">Batal</a>
            <button type="submit" class="flex-1 btn-primary">Simpan</button>
        </div>
    </form>
</div>

@push('scripts')
<script>
const jabatanSelect = document.getElementById('jabatanSelect');
const bidangWrapper = document.getElementById('bidangWrapper');
const bidangSelect = document.getElementById('edit_seksi_bidang_id');

function syncJabatanFields() {
    const sel = jabatanSelect.selectedOptions[0];
    const kel = sel ? (sel.dataset.kelompok || '') : '';
    const nama = sel ? (sel.dataset.nama || '') : '';
    const needsBidang = ['koordinator_bidang', 'anggota_sekbid'].includes(kel);
    bidangWrapper.classList.toggle('hidden', !needsBidang);
    if (!needsBidang) {
        bidangSelect.value = '';
    } else if (!bidangSelect.value) {
        const match = nama.match(/\b(\d+)\b/);
        if (match) {
            const opt = Array.from(bidangSelect.options).find(o => o.dataset.nomor === match[1]);
            if (opt) bidangSelect.value = opt.value;
        }
    }
}

jabatanSelect.addEventListener('change', syncJabatanFields);
syncJabatanFields();
</script>
@endpush
@endsection
