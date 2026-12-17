@extends('layouts.app')
@section('title', 'Database Anggota OSIS-MPR')

@push('head')
<link rel="stylesheet" href="https://cdn.datatables.net/2.1.8/css/dataTables.dataTables.min.css">
@endpush

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-12">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Monitoring Anggota</h1>
            <p class="text-sm text-slate-600 mt-1">Daftar pengurus OSIS-MPR SMKS Wikrama Bogor.</p>
        </div>
        @if($canManage)
            <div class="flex flex-wrap items-center gap-3">
                <button type="button" onclick="openWoModal('importModal')" class="btn-secondary">Import CSV / Excel</button>
                <a href="/monitoring/tambah" class="btn-primary">Tambah Anggota</a>
            </div>
        @endif
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-8 py-6 border-y border-slate-200">
        <div>
            <p class="text-xs font-medium text-slate-500">Anggota aktif</p>
            <p class="text-2xl font-bold text-slate-900 mt-2">{{ $total_aktif ?? 0 }}</p>
        </div>
        <div>
            <p class="text-xs font-medium text-slate-500">Total pengurus</p>
            <p class="text-2xl font-bold text-slate-900 mt-2">{{ $total_anggota ?? 0 }}</p>
        </div>
        <div>
            <p class="text-xs font-medium text-slate-500">Tidak hadir GDS</p>
            <p class="text-2xl font-bold text-red-600 mt-2">{{ $total_absen_gds ?? 0 }}</p>
        </div>
        <div>
            <p class="text-xs font-medium text-slate-500">Total pelanggaran siswa</p>
            <p class="text-2xl font-bold text-slate-900 mt-2">{{ $total_pelanggaran ?? 0 }}</p>
        </div>
    </div>

    <form method="GET" action="/monitoring" class="flex flex-wrap items-end gap-4 pb-6 border-b border-slate-200">
        <div class="flex-1 min-w-[200px]">
            <label for="search" class="form-label">Pencarian</label>
            <input type="text" name="search" id="search" value="{{ request('search') }}" class="form-input" placeholder="Nama atau jabatan">
        </div>
        <div class="w-full sm:w-auto">
            <label for="kelompok" class="form-label">Kelompok</label>
            <select name="kelompok" id="kelompok" class="form-input">
                <option value="">Semua kelompok</option>
                <option value="pembina" {{ request('kelompok') == 'pembina' ? 'selected' : '' }}>Pembina</option>
                <option value="dewan_penasihat" {{ request('kelompok') == 'dewan_penasihat' ? 'selected' : '' }}>Dewan Penasihat</option>
                <option value="mpr" {{ request('kelompok') == 'mpr' ? 'selected' : '' }}>MPR</option>
                <option value="dewan_harian" {{ request('kelompok') == 'dewan_harian' ? 'selected' : '' }}>Dewan Harian</option>
                <option value="koordinator_bidang" {{ request('kelompok') == 'koordinator_bidang' ? 'selected' : '' }}>Koordinator Bidang</option>
                <option value="anggota_sekbid" {{ request('kelompok') == 'anggota_sekbid' ? 'selected' : '' }}>Seksi Bidang</option>
            </select>
        </div>
        <div class="w-full sm:w-auto">
            <label for="seksi_bidang_id" class="form-label">Bidang</label>
            <select name="seksi_bidang_id" id="seksi_bidang_id" class="form-input">
                <option value="">Semua bidang</option>
                @foreach($seksiBidangs as $sb)
                    <option value="{{ $sb->id }}" {{ (string) request('seksi_bidang_id') === (string) $sb->id ? 'selected' : '' }}>Sekbid {{ $sb->nomor }}</option>
                @endforeach
            </select>
        </div>
        <div class="w-full sm:w-auto">
            <label for="angkatan_id" class="form-label">Angkatan</label>
            <select name="angkatan_id" id="angkatan_id" class="form-input">
                <option value="">Semua</option>
                @foreach($angkatans as $ang)
                    <option value="{{ $ang->id }}" {{ (string) request('angkatan_id') === (string) $ang->id ? 'selected' : '' }}>Angkatan {{ $ang->nomor }}</option>
                @endforeach
            </select>
        </div>
        <div class="w-full sm:w-auto">
            <label for="jenis_kelamin" class="form-label">Jenis Kelamin</label>
            <select name="jenis_kelamin" id="jenis_kelamin" class="form-input">
                <option value="">Semua</option>
                <option value="L" {{ request('jenis_kelamin') == 'L' ? 'selected' : '' }}>Laki-laki (L)</option>
                <option value="P" {{ request('jenis_kelamin') == 'P' ? 'selected' : '' }}>Perempuan (P)</option>
            </select>
        </div>
        <div class="w-full sm:w-auto">
            <label for="is_aktif" class="form-label">Status</label>
            <select name="is_aktif" id="is_aktif" class="form-input">
                <option value="">Semua status</option>
                <option value="1" {{ request('is_aktif') == '1' ? 'selected' : '' }}>Aktif</option>
                <option value="0" {{ request('is_aktif') == '0' ? 'selected' : '' }}>Tidak aktif</option>
            </select>
        </div>
        <div class="flex gap-2 w-full sm:w-auto">
            <button type="submit" class="btn-primary flex-1 sm:flex-none">Filter</button>
            <a href="/monitoring" class="btn-secondary flex-1 sm:flex-none">Reset</a>
        </div>
    </form>

    <div class="overflow-x-auto">
        <table id="monitoringTable" class="w-full text-sm text-left">
            <thead>
                <tr class="border-b border-slate-200 text-slate-600 font-semibold text-xs">
                    <th class="py-3.5 pr-4">No</th>
                    <th class="py-3.5 px-4">Nama</th>
                    <th class="py-3.5 px-4">JK</th>
                    <th class="py-3.5 px-4">NIS</th>
                    <th class="py-3.5 px-4">Rombel / Rayon</th>
                    <th class="py-3.5 px-4">Username</th>
                    <th class="py-3.5 px-4">Kelompok</th>
                    <th class="py-3.5 px-4">Jabatan</th>
                    <th class="py-3.5 px-4">Bidang</th>
                    <th class="py-3.5 px-4">Angkatan</th>
                    <th class="py-3.5 px-4">Jurusan</th>
                    <th class="py-3.5 px-4">Status</th>
                    <th class="py-3.5 pl-4 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($anggota ?? [] as $index => $a)
                    <tr>
                        <td class="py-3.5 pr-4 text-slate-500">{{ $index + 1 }}</td>
                        <td class="py-3.5 px-4 font-semibold text-slate-900">{{ $a->name }}</td>
                        <td class="py-3.5 px-4 text-slate-600 text-xs">{{ $a->jenis_kelamin_label }}</td>
                        <td class="py-3.5 px-4 text-slate-600">{{ $a->nis ?? '-' }}</td>
                        <td class="py-3.5 px-4 text-slate-600 text-xs">
                            {{ $a->rombel?->nama ?? '-' }}
                            @if($a->rayon)
                                <span class="block text-slate-400">{{ $a->rayon->nama }}</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-slate-600">{{ $a->username }}</td>
                        <td class="py-3.5 px-4 text-slate-700">{{ $a->jabatan ? str_replace('_', ' ', \Illuminate\Support\Str::title($a->jabatan->kelompok)) : '-' }}</td>
                        <td class="py-3.5 px-4 text-slate-600">{{ $a->jabatan?->nama ?? '-' }}</td>
                        <td class="py-3.5 px-4 text-slate-600">{{ $a->seksiBidang ? 'Bidang ' . $a->seksiBidang->nomor : '-' }}</td>
                        <td class="py-3.5 px-4 text-slate-600">{{ $a->angkatan ? 'Angk. ' . $a->angkatan->nomor : '-' }}</td>
                        <td class="py-3.5 px-4 text-slate-600">{{ $a->rombel?->jurusan?->kode ?? '-' }}</td>
                        <td class="py-3.5 px-4 text-xs font-semibold">
                            @if($a->is_aktif ?? true)
                                <span class="text-emerald-700">Aktif</span>
                            @else
                                <span class="text-red-600">Nonaktif</span>
                            @endif
                        </td>
                        <td class="py-3.5 pl-4 text-right">
                            @if($canManage || $canToggle || $canDeleteOrReset)
                                <div class="flex items-center justify-end gap-2">
                                    @if($canManage)
                                        <a href="/monitoring/{{ $a->id }}/edit" class="btn-secondary text-xs px-3">Edit</a>
                                    @endif

                                    @if($canToggle)
                                        <form method="POST" action="/monitoring/{{ $a->id }}/toggle" class="inline">
                                            @csrf @method('PATCH')
                                            <button type="submit"
                                                    onclick="return confirm('{{ $a->is_aktif ? 'Nonaktifkan' : 'Aktifkan' }} anggota ini?')"
                                                    class="btn-secondary text-xs px-3">
                                                {{ $a->is_aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                    @endif

                                    @if($canDeleteOrReset)
                                        <form method="POST" action="/monitoring/{{ $a->id }}/reset-password" class="inline">
                                            @csrf @method('PATCH')
                                            <button type="submit"
                                                    onclick="return confirm('Reset password {{ addslashes($a->name) }} ke wikrama2025?')"
                                                    class="btn-secondary text-xs px-3">
                                                Reset PW
                                            </button>
                                        </form>

                                        <form method="POST" action="/monitoring/{{ $a->id }}" class="inline">
                                            @csrf @method('DELETE')
                                            <button type="submit"
                                                    onclick="return confirm('Hapus permanen {{ addslashes($a->name) }}?')"
                                                    class="btn-secondary text-xs px-3 text-red-600">
                                                Hapus
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            @else
                                <span class="text-xs text-slate-400">-</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="13" class="py-10 text-center text-slate-500">
                            Tidak ada data anggota yang cocok. <a href="/monitoring" class="text-[#00175c] underline font-semibold">Reset filter</a>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <p class="text-xs text-slate-500">Password default anggota baru: <code>wikrama2025</code>.</p>

    @if($canManage)
        <div id="importModal" role="dialog" aria-modal="true" aria-labelledby="importModalTitle" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-slate-900/40" onclick="closeWoModal('importModal')"></div>
            <div class="relative bg-white border border-slate-200 rounded-xl max-w-lg w-full p-6 space-y-5">
                <div class="flex items-center justify-between pb-3 border-b border-slate-200">
                    <h2 id="importModalTitle" class="text-base font-bold text-slate-900">Import Anggota (CSV / Excel)</h2>
                    <button type="button"
                            onclick="closeWoModal('importModal')"
                            aria-label="Tutup modal import anggota"
                            class="min-w-[44px] min-h-[44px] flex items-center justify-center text-slate-500 hover:text-slate-900">
                        <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="text-xs text-slate-600 space-y-2">
                    <p>Kolom yang didukung: <strong>nama, username, email, jenis_kelamin (L/P), role/sekbid, jabatan, bidang</strong>.</p>
                    <a href="/monitoring/template-csv" class="btn-secondary text-xs">Unduh Template CSV</a>
                </div>

                <form method="POST" action="/monitoring/import-csv" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div>
                        <label for="csv_file" class="form-label">Pilih file (.csv atau .xlsx)</label>
                        <input id="csv_file" type="file" name="csv_file" accept=".csv,.txt,.xlsx" required class="form-input">
                    </div>

                    <div class="flex justify-end gap-3 pt-2 border-t border-slate-200">
                        <button type="button" onclick="closeWoModal('importModal')" class="btn-secondary">Batal</button>
                        <button type="submit" class="btn-primary">Upload dan Import</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/2.1.8/js/dataTables.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const tableEl = document.getElementById('monitoringTable');
        if (tableEl && tableEl.querySelectorAll('tbody tr').length > 0 && !tableEl.querySelector('td[colspan]')) {
            new DataTable('#monitoringTable', {
                pageLength: 15,
                language: {
                    search: "Cari:",
                    lengthMenu: "Tampilkan _MENU_ anggota",
                    info: "Menampilkan _START_ - _END_ dari _TOTAL_ anggota",
                    paginate: { next: "Berikutnya", previous: "Sebelumnya" }
                }
            });
        }
    });
</script>
@endpush
