@extends('layouts.app')
@section('title', 'Jadwal Piket GDS')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-12">

    <div class="flex border-b border-slate-200 gap-2 overflow-x-auto">
        <a href="/piket" class="inline-flex items-center min-h-[44px] px-4 border-b-2 border-[#00175c] text-[#00175c] font-semibold text-sm shrink-0">Jadwal GDS</a>
        @if(in_array(Auth::user()->role, ['pembina','dewan_penasihat','mpr','dewan_harian','koordinator_bidang']))
            <a href="/piket/absensi" class="inline-flex items-center min-h-[44px] px-4 border-b-2 border-transparent text-slate-600 hover:text-slate-900 font-medium text-sm shrink-0">Absensi GDS</a>
            <a href="/piket/pelanggaran" class="inline-flex items-center min-h-[44px] px-4 border-b-2 border-transparent text-slate-600 hover:text-slate-900 font-medium text-sm shrink-0">Pelanggaran Siswa</a>
        @endif
    </div>

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Jadwal Piket GDS</h1>
            <p class="text-sm text-slate-600 mt-1">Penugasan pagi tim Gerakan Disiplin Siswa.</p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            @auth
                <a href="/piket/my-schedule" class="btn-secondary">Jadwal Piketku</a>

                @if($canManagePiket ?? false)
                    <button type="button" onclick="openWoModal('uploadModal')" class="btn-secondary">Upload CSV</button>
                    <button type="button" onclick="openWoModal('modalTambahJadwal')" class="btn-primary">Tambah Jadwal</button>
                @endif
            @endauth
        </div>
    </div>

    <div class="border-y border-slate-200 py-6 space-y-3">
        <h2 class="text-sm font-bold text-slate-900">Petugas hari ini ({{ $today->isoFormat('dddd, D MMMM Y') }})</h2>
        @if(isset($piket_hari_ini) && $piket_hari_ini->count() > 0)
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4 pt-2">
                @foreach($piket_hari_ini as $item)
                    <div class="border border-slate-200 rounded-lg p-4">
                        <p class="text-sm font-bold text-slate-900">{{ $item->nama_petugas }}</p>
                        <p class="text-xs text-slate-600 mt-1">{{ $item->jabatan_petugas ?? 'Petugas GDS' }} &bull; Shift {{ $item->shift }}</p>
                    </div>
                @endforeach
            </div>
        @else
            <p class="text-sm text-slate-500">Tidak ada jadwal piket hari ini.</p>
        @endif
    </div>

    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-base font-bold text-slate-900">Jadwal Minggu Ini</h2>
            <span class="text-xs text-slate-500">{{ isset($jadwal) ? $jadwal->count() : 0 }} jadwal</span>
        </div>

        @if(isset($jadwal) && $jadwal->count() > 0)
            <div class="overflow-x-auto border-t border-slate-200">
                <table class="w-full text-sm text-left">
                    <thead>
                        <tr class="border-b border-slate-200 text-slate-600 text-xs font-semibold">
                            <th class="py-3.5 pr-4">Hari</th>
                            <th class="py-3.5 px-4">Tanggal</th>
                            <th class="py-3.5 px-4">Petugas</th>
                            <th class="py-3.5 px-4">Jabatan</th>
                            <th class="py-3.5 px-4">Shift</th>
                            <th class="py-3.5 px-4">Jobdesk</th>
                            <th class="py-3.5 px-4">Penempatan</th>
                            @if($canManagePiket ?? false)
                                <th class="py-3.5 pl-4 text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($jadwal as $j)
                            @php
                                $isToday = \Carbon\Carbon::parse($j->tanggal)->isToday();
                            @endphp
                            <tr>
                                <td class="py-3.5 pr-4 font-semibold text-slate-900">
                                    {{ $j->hari ?? \Carbon\Carbon::parse($j->tanggal)->isoFormat('dddd') }}
                                    @if($isToday)
                                        <span class="text-xs font-semibold text-[#00175c]">(Hari ini)</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-slate-600 text-xs">{{ \Carbon\Carbon::parse($j->tanggal)->format('d M Y') }}</td>
                                <td class="py-3.5 px-4 font-medium text-slate-900">{{ $j->nama_petugas }}</td>
                                <td class="py-3.5 px-4 text-slate-600 text-xs">{{ $j->jabatan_petugas ?? 'Petugas GDS' }}</td>
                                <td class="py-3.5 px-4 text-slate-600 text-xs">{{ $j->shift ?? 'Pagi' }}</td>
                                <td class="py-3.5 px-4 text-slate-600 text-xs">{{ $j->jobdesk ?? '-' }}</td>
                                <td class="py-3.5 px-4 text-slate-600 text-xs">{{ $j->penempatan ?? '-' }}</td>
                                @if($canManagePiket ?? false)
                                    <td class="py-3.5 pl-4 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button type="button"
                                                    onclick='openEditJadwalModal(@json($j))'
                                                    class="btn-secondary px-3 text-xs">
                                                Edit
                                            </button>
                                            <form method="POST" action="{{ route('piket.destroy', $j->id) }}" onsubmit="return confirm('Hapus jadwal piket {{ addslashes($j->nama_petugas) }}?');" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        aria-label="Hapus jadwal {{ $j->nama_petugas }}"
                                                        class="min-w-[44px] min-h-[44px] inline-flex items-center justify-center text-red-600 hover:text-red-800">
                                                    <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="py-12 text-center space-y-3 border-t border-slate-200">
                <p class="text-sm text-slate-600">Jadwal minggu ini belum tersedia.</p>
                @auth
                    @if($canManagePiket ?? false)
                        <div class="flex justify-center gap-3">
                            <button type="button" onclick="openWoModal('uploadModal')" class="btn-secondary">Upload CSV</button>
                            <button type="button" onclick="openWoModal('modalTambahJadwal')" class="btn-primary">Tambah Jadwal</button>
                        </div>
                    @endif
                @endauth
            </div>
        @endif
    </div>

</div>

@auth
    @if($canManagePiket ?? false)
        <datalist id="pengurusNamaList">
            @foreach($pengurusList ?? [] as $p)
                <option value="{{ $p->name }}">{{ $p->jabatan }}</option>
            @endforeach
        </datalist>

        {{-- Modal Tambah Jadwal --}}
        <div id="modalTambahJadwal" role="dialog" aria-modal="true" aria-labelledby="modalTambahJadwalTitle" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 overflow-y-auto">
            <div class="absolute inset-0 bg-slate-900/40" onclick="closeWoModal('modalTambahJadwal')"></div>
            <div class="relative bg-white border border-slate-200 rounded-xl w-full max-w-md p-6 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                    <h2 id="modalTambahJadwalTitle" class="text-base font-bold text-slate-900">Tambah Jadwal Piket GDS</h2>
                    <button type="button" onclick="closeWoModal('modalTambahJadwal')" aria-label="Tutup modal tambah jadwal" class="min-w-[44px] min-h-[44px] flex items-center justify-center text-slate-500 hover:text-slate-900">
                        <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <form method="POST" action="{{ route('piket.store') }}" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="form-label" for="add_tanggal">Tanggal</label>
                            <input id="add_tanggal" name="tanggal" type="date" value="{{ $today->toDateString() }}" class="form-input" required>
                        </div>
                        <div>
                            <label class="form-label" for="add_shift">Shift</label>
                            <select id="add_shift" name="shift" class="form-input" required>
                                <option value="Pagi">Pagi</option>
                                <option value="Sore">Sore</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="form-label" for="add_nama_petugas">Nama Petugas</label>
                        <input id="add_nama_petugas" name="nama_petugas" type="text" list="pengurusNamaList" class="form-input" placeholder="Pilih atau ketik nama petugas" required>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="form-label" for="add_jabatan">Jabatan / Divisi</label>
                            <input id="add_jabatan" name="jabatan_petugas" type="text" class="form-input" placeholder="Contoh: Sekbid 5 / MPR / DH">
                        </div>
                        <div>
                            <label class="form-label" for="add_bidang">Bidang (0 jika DH/MPR)</label>
                            <input id="add_bidang" name="bidang_petugas" type="number" min="0" max="10" value="0" class="form-input">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="form-label" for="add_jobdesk">Jobdesk</label>
                            <input id="add_jobdesk" name="jobdesk" type="text" class="form-input" placeholder="Contoh: Tas / Atribut / SIM">
                        </div>
                        <div>
                            <label class="form-label" for="add_penempatan">Penempatan</label>
                            <input id="add_penempatan" name="penempatan" type="text" class="form-input" placeholder="Depan / Belakang / Parkiran">
                        </div>
                    </div>
                    <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-200">
                        <button type="button" onclick="closeWoModal('modalTambahJadwal')" class="btn-secondary">Batal</button>
                        <button type="submit" class="btn-primary">Simpan Jadwal</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal Edit Jadwal --}}
        <div id="modalEditJadwal" role="dialog" aria-modal="true" aria-labelledby="modalEditJadwalTitle" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 overflow-y-auto">
            <div class="absolute inset-0 bg-slate-900/40" onclick="closeWoModal('modalEditJadwal')"></div>
            <div class="relative bg-white border border-slate-200 rounded-xl w-full max-w-md p-6 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                    <h2 id="modalEditJadwalTitle" class="text-base font-bold text-slate-900">Edit Jadwal Piket GDS</h2>
                    <button type="button" onclick="closeWoModal('modalEditJadwal')" aria-label="Tutup modal edit jadwal" class="min-w-[44px] min-h-[44px] flex items-center justify-center text-slate-500 hover:text-slate-900">
                        <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <form id="editJadwalForm" method="POST" action="" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="form-label" for="edit_tanggal">Tanggal</label>
                            <input id="edit_tanggal" name="tanggal" type="date" class="form-input" required>
                        </div>
                        <div>
                            <label class="form-label" for="edit_shift">Shift</label>
                            <select id="edit_shift" name="shift" class="form-input" required>
                                <option value="Pagi">Pagi</option>
                                <option value="Sore">Sore</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="form-label" for="edit_nama_petugas">Nama Petugas</label>
                        <input id="edit_nama_petugas" name="nama_petugas" type="text" list="pengurusNamaList" class="form-input" required>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="form-label" for="edit_jabatan">Jabatan / Divisi</label>
                            <input id="edit_jabatan" name="jabatan_petugas" type="text" class="form-input">
                        </div>
                        <div>
                            <label class="form-label" for="edit_bidang">Bidang (0 jika DH/MPR)</label>
                            <input id="edit_bidang" name="bidang_petugas" type="number" min="0" max="10" class="form-input">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="form-label" for="edit_jobdesk">Jobdesk</label>
                            <input id="edit_jobdesk" name="jobdesk" type="text" class="form-input">
                        </div>
                        <div>
                            <label class="form-label" for="edit_penempatan">Penempatan</label>
                            <input id="edit_penempatan" name="penempatan" type="text" class="form-input">
                        </div>
                    </div>
                    <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-200">
                        <button type="button" onclick="closeWoModal('modalEditJadwal')" class="btn-secondary">Batal</button>
                        <button type="submit" class="btn-primary">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal Upload CSV --}}
        <div id="uploadModal" role="dialog" aria-modal="true" aria-labelledby="uploadModalTitle" class="hidden fixed inset-0 z-50 flex items-center justify-center px-4">
            <div class="absolute inset-0 bg-slate-900/40" onclick="closeWoModal('uploadModal')"></div>
            <div class="relative bg-white border border-slate-200 rounded-xl w-full max-w-md p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 id="uploadModalTitle" class="text-base font-bold text-slate-900">Upload Jadwal CSV</h2>
                    <button type="button"
                            onclick="closeWoModal('uploadModal')"
                            aria-label="Tutup modal upload jadwal"
                            class="min-w-[44px] min-h-[44px] flex items-center justify-center text-slate-500 hover:text-slate-900">
                        <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <form method="POST" action="/piket/upload" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div>
                        <label class="form-label" for="csv_file">File CSV</label>
                        <input id="csv_file" name="csv_file" type="file" accept=".csv,text/csv,text/plain" class="form-input" required>
                    </div>

                    <p class="text-xs text-slate-600">
                        Kolom: <code>tanggal, hari, nama_petugas, jabatan_petugas, bidang_petugas, shift</code>
                    </p>

                    <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-200">
                        <button type="button" onclick="closeWoModal('uploadModal')" class="btn-secondary">Batal</button>
                        <button type="submit" class="btn-primary">Upload</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endauth
@endsection

@push('scripts')
<script>
    function openEditJadwalModal(item) {
        document.getElementById('editJadwalForm').action = `/piket/${item.id}`;
        document.getElementById('edit_tanggal').value = (item.tanggal || '').substring(0, 10);
        document.getElementById('edit_shift').value = item.shift || 'Pagi';
        document.getElementById('edit_nama_petugas').value = item.nama_petugas || '';
        document.getElementById('edit_jabatan').value = item.jabatan_petugas || '';
        document.getElementById('edit_bidang').value = item.bidang_petugas ?? 0;
        document.getElementById('edit_jobdesk').value = item.jobdesk || '';
        document.getElementById('edit_penempatan').value = item.penempatan || '';
        openWoModal('modalEditJadwal');
    }
</script>
@endpush
