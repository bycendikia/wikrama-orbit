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

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="roleSelect" class="form-label">Role</label>
                <select name="role" required id="roleSelect" class="form-input">
                    <option value="">Pilih role</option>
                    <option value="pembina" {{ old('role', $anggota->role)=='pembina'?'selected':'' }}>Pembina OSIS</option>
                    <option value="dewan_penasihat" {{ old('role', $anggota->role)=='dewan_penasihat'?'selected':'' }}>Dewan Penasihat</option>
                    <option value="mpr" {{ old('role', $anggota->role)=='mpr'?'selected':'' }}>MPR</option>
                    <option value="dewan_harian" {{ old('role', $anggota->role)=='dewan_harian'?'selected':'' }}>Dewan Harian</option>
                    <option value="koordinator_bidang" {{ old('role', $anggota->role)=='koordinator_bidang'?'selected':'' }}>Koordinator Bidang</option>
                </select>
            </div>
            <div>
                <label for="jabatanInput" class="form-label">Jabatan</label>
                <input type="text" name="jabatan" value="{{ old('jabatan', $anggota->jabatan) }}" id="jabatanInput" required class="form-input">
            </div>
        </div>

        <div id="bidangWrapper" class="hidden">
            <label for="edit_bidang" class="form-label">Seksi bidang</label>
            <select id="edit_bidang" name="bidang" class="form-input">
                <option value="0">Pilih bidang</option>
                @for($b = 1; $b <= 10; $b++)
                    <option value="{{ $b }}" {{ old('bidang', $anggota->bidang) == $b ? 'selected' : '' }}>Bidang {{ $b }}</option>
                @endfor
            </select>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="edit_angkatan" class="form-label">Angkatan</label>
                <input id="edit_angkatan" type="text" name="angkatan" value="{{ old('angkatan', $anggota->angkatan) }}" class="form-input">
            </div>
            <div>
                <label for="edit_periode" class="form-label">Periode</label>
                <input id="edit_periode" type="text" name="periode" value="{{ old('periode', $anggota->periode) }}" class="form-input">
            </div>
        </div>

        <div class="flex items-center gap-3 pt-4 border-t border-slate-200">
            <a href="/monitoring" class="flex-1 btn-secondary">Batal</a>
            <button type="submit" class="flex-1 btn-primary">Simpan</button>
        </div>
    </form>
</div>

@push('scripts')
<script>
const jabatanMap = {
    pembina: ['Pembina OSIS'],
    dewan_penasihat: ['Ketua Dewan Penasihat', 'Anggota Dewan Penasihat'],
    mpr: ['Ketua MPR', 'Wakil Ketua MPR', 'Sekretaris MPR', 'Anggota MPR'],
    dewan_harian: ['Ketua Umum','Ketua 1','Ketua 2','Sekretaris Umum','Sekretaris 1','Sekretaris 2','Bendahara Umum','Bendahara 1','Bendahara 2'],
    koordinator_bidang: ['Koordinator Bidang 1','Koordinator Bidang 2','Koordinator Bidang 3','Koordinator Bidang 4','Koordinator Bidang 5','Koordinator Bidang 6','Koordinator Bidang 7','Koordinator Bidang 8','Koordinator Bidang 9','Koordinator Bidang 10'],
};

const roleSelect = document.getElementById('roleSelect');
const jabatanInput = document.getElementById('jabatanInput');
const bidangWrapper = document.getElementById('bidangWrapper');

function updateRole(suggest = false) {
    const role = roleSelect.value;
    bidangWrapper.classList.toggle('hidden', role !== 'koordinator_bidang');
    if (suggest) {
        if (jabatanMap[role] && jabatanMap[role].length === 1) {
            jabatanInput.value = jabatanMap[role][0];
        } else {
            jabatanInput.value = '';
            jabatanInput.placeholder = jabatanMap[role] ? jabatanMap[role].join(' / ') : '';
        }
    }
}

roleSelect.addEventListener('change', () => updateRole(true));
updateRole(false);
</script>
@endpush
@endsection
