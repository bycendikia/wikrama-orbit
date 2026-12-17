@extends('layouts.app')
@section('title', 'Absensi GDS OSIS-MPR')

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-10">

    <div class="flex border-b border-slate-200 gap-2 overflow-x-auto">
        <a href="/piket" class="inline-flex items-center min-h-[44px] px-4 border-b-2 border-transparent text-slate-600 hover:text-slate-900 font-medium text-sm shrink-0">Lihat Jadwal GDS</a>
        @if(Auth::user()->canManagePiketGds())
            <a href="/piket/manage" class="inline-flex items-center min-h-[44px] px-4 border-b-2 border-transparent text-slate-600 hover:text-slate-900 font-medium text-sm shrink-0">Buat Jadwal GDS</a>
        @endif
        <a href="/piket/absensi" class="inline-flex items-center min-h-[44px] px-4 border-b-2 border-[#00175c] text-[#00175c] font-semibold text-sm shrink-0">Absensi GDS</a>
        @if(Auth::user()->canWritePelanggaranGds())
            <a href="/piket/pelanggaran" class="inline-flex items-center min-h-[44px] px-4 border-b-2 border-transparent text-slate-600 hover:text-slate-900 font-medium text-sm shrink-0">Pelanggaran Siswa</a>
        @endif
    </div>

    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Absensi Piket GDS Harian</h1>
            <p class="text-sm text-slate-600 mt-1">Daftar petugas otomatis diambil dari Jadwal Piket GDS. Klik tombol hadir untuk mencatat &amp; mendeteksi jam masuk otomatis.</p>
        </div>
        @if(in_array(Auth::user()->role, ['pembina', 'dewan_penasihat', 'mpr', 'dewan_harian', 'koordinator_bidang']))
            <button type="button" onclick="openWoModal('modalAbsensi')" class="btn-secondary shrink-0 text-xs">Input Manual</button>
        @endif
    </div>

    {{-- Section Utama: Absensi Klik Cepat dari Jadwal Piket GDS --}}
    <div class="bg-white border border-slate-200 rounded-md overflow-hidden">
        <div class="px-5 py-4 bg-[#00175c]/5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-[#00175c]">
                    Checklist Kehadiran Jadwal Piket — {{ $selectedDate->isoFormat('dddd, D MMMM Y') }}
                </h2>
                <p class="text-xs text-slate-600 mt-0.5">
                    Batas jam masuk:
                    <strong class="{{ $isTuesday ? 'text-amber-700' : 'text-[#00175c]' }}">{{ $cutoffLabel }}</strong>
                    @if($isTuesday)
                        (Hari Selasa maksimal 06:00 WIB)
                    @else
                        (Hari selain Selasa maksimal 06:07 WIB)
                    @endif
                    &bull; Klik <strong>Hadir / Piket</strong> untuk mendeteksi jam sekarang secara otomatis.
                </p>
            </div>
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold border border-[#00175c]/25 bg-white text-[#00175c] shrink-0">
                Khusus Hari Ini: {{ $selectedDate->isoFormat('dddd, D MMM Y') }}
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50 text-slate-600 font-semibold">
                        <th class="py-3 px-4 w-10">No</th>
                        <th class="py-3 px-4">Nama Petugas</th>
                        <th class="py-3 px-4">Divisi</th>
                        <th class="py-3 px-4">Jobdesk &amp; Penempatan</th>
                        <th class="py-3 px-4">Jam Masuk</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Aksi Klik</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($scheduledPetugas as $i => $p)
                        @php
                            $lookupKey = $p->user_id;
                            $rec = $lookupKey ? $dayAbsensi->get($lookupKey) : null;
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3 px-4 text-slate-500">{{ $i + 1 }}</td>
                            <td class="py-3 px-4 font-semibold text-slate-900">{{ $p->user?->name ?? '-' }}</td>
                            <td class="py-3 px-4 text-slate-600">{{ $p->user?->divisi_label ?? 'OSIS' }}</td>
                            <td class="py-3 px-4">
                                <span class="font-medium text-slate-800">{{ $p->jobdesk ?: 'GDS' }}</span>
                                <span class="text-slate-400">&bull;</span>
                                <span class="text-slate-600">{{ $p->penempatan ?: '-' }}</span>
                            </td>
                            <td class="py-3 px-4 font-mono text-slate-700">
                                @if($rec && $rec->waktu_masuk)
                                    {{ $rec->waktu_masuk }} WIB
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 font-semibold">
                                @if(!$rec)
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-500">Belum Absen</span>
                                @elseif($rec->status_kehadiran === 'hadir')
                                    <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800">Hadir (Tepat Waktu)</span>
                                @elseif($rec->status_kehadiran === 'terlambat')
                                    <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800">
                                        Terlambat {{ $rec->menit_terlambat > 0 ? $rec->menit_terlambat . ' mnt' : '' }}
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded bg-red-100 text-red-800">Tidak Hadir</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <form method="POST" action="/piket/absensi/quick-check" class="inline">
                                        @csrf
                                        <input type="hidden" name="piket_id" value="{{ $p->id }}">
                                        <input type="hidden" name="aksi" value="piket">
                                        <button type="submit"
                                                class="px-3 py-1.5 rounded text-xs font-semibold bg-emerald-600 hover:bg-emerald-700 text-white">
                                            Hadir / Piket
                                        </button>
                                    </form>
                                    <form method="POST" action="/piket/absensi/quick-check" class="inline">
                                        @csrf
                                        <input type="hidden" name="piket_id" value="{{ $p->id }}">
                                        <input type="hidden" name="aksi" value="tidak_piket">
                                        <button type="submit"
                                                class="px-3 py-1.5 rounded text-xs font-semibold bg-red-600 hover:bg-red-700 text-white">
                                            Tidak Piket
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-slate-500">
                                Belum ada petugas GDS yang dijadwalkan untuk tanggal {{ $selectedDate->format('d M Y') }}.
                                <a href="/piket?date={{ $dateStr }}" class="text-[#00175c] font-semibold underline ml-1">Atur di Jadwal GDS &rarr;</a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-8 py-6 border-y border-slate-200">
        <div>
            <p class="text-xs font-medium text-slate-500">Total tercatat</p>
            <p class="text-2xl font-bold text-slate-900 mt-2">{{ $total_gds ?? 0 }}</p>
        </div>
        <div>
            <p class="text-xs font-medium text-slate-500">Tidak hadir</p>
            <p class="text-2xl font-bold text-red-600 mt-2">{{ $total_tidak_hadir ?? 0 }}</p>
        </div>
        <div>
            <p class="text-xs font-medium text-slate-500">Terlambat</p>
            <p class="text-2xl font-bold text-amber-700 mt-2">{{ $total_terlambat ?? 0 }}</p>
        </div>
        <div>
            <p class="text-xs font-medium text-slate-500">Total poin</p>
            <p class="text-2xl font-bold text-slate-900 mt-2">{{ $total_poin ?? 0 }}</p>
        </div>
    </div>

    <div class="space-y-4">
        <h2 class="text-base font-bold text-slate-900">Rekap Per Anggota</h2>
        <div class="overflow-x-auto border-t border-slate-200">
            <table class="w-full text-sm text-left">
                <thead>
                    <tr class="border-b border-slate-200 text-slate-600 text-xs font-semibold">
                        <th class="py-3.5 pr-4">No</th>
                        <th class="py-3.5 px-4">Nama anggota</th>
                        <th class="py-3.5 px-4">Divisi</th>
                        <th class="py-3.5 px-4 text-center">Total GDS</th>
                        <th class="py-3.5 px-4 text-center">Tidak hadir</th>
                        <th class="py-3.5 px-4 text-center">Terlambat</th>
                        <th class="py-3.5 px-4 text-center">Total poin</th>
                        <th class="py-3.5 pl-4">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($summary ?? [] as $index => $s)
                        <tr>
                            <td class="py-3.5 pr-4 text-slate-500">{{ $index + 1 }}</td>
                            <td class="py-3.5 px-4 font-semibold text-slate-900">{{ $s->user?->name ?? '-' }}</td>
                            <td class="py-3.5 px-4 text-slate-600">{{ $s->user?->divisi_label ?? '-' }}</td>
                            <td class="py-3.5 px-4 text-center">{{ $s->total_gds }}</td>
                            <td class="py-3.5 px-4 text-center font-medium text-red-600">{{ $s->total_absen ?? $s->tidak_hadir ?? 0 }}</td>
                            <td class="py-3.5 px-4 text-center font-medium text-amber-700">{{ $s->total_terlambat ?? $s->terlambat ?? 0 }}</td>
                            <td class="py-3.5 px-4 text-center font-semibold">{{ $s->total_poin }}</td>
                            <td class="py-3.5 pl-4 text-xs font-semibold">
                                @php $absenCount = $s->total_absen ?? $s->tidak_hadir ?? 0; @endphp
                                @if($absenCount == 0)
                                    <span class="text-emerald-700">Disiplin</span>
                                @elseif($absenCount <= 2)
                                    <span class="text-amber-700">Perlu perhatian</span>
                                @else
                                    <span class="text-red-700">Kritis</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-8 text-center text-slate-500">
                                Belum ada data rekap. Klik Hadir / Piket pada checklist di atas untuk mulai mencatat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="space-y-4">
        <h2 class="text-base font-bold text-slate-900">Riwayat Absensi</h2>
        <div class="overflow-x-auto border-t border-slate-200">
            <table class="w-full text-sm text-left">
                <thead>
                    <tr class="border-b border-slate-200 text-slate-600 text-xs font-semibold">
                        <th class="py-3 pr-4">Tanggal</th>
                        <th class="py-3 px-4">Hari</th>
                        <th class="py-3 px-4">Nama anggota</th>
                        <th class="py-3 px-4">Divisi</th>
                        <th class="py-3 px-4">Jobdesk</th>
                        <th class="py-3 px-4">Penempatan</th>
                        <th class="py-3 px-4">Jam Masuk</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4">Poin</th>
                        <th class="py-3 px-4">Dicatat oleh</th>
                        <th class="py-3 pl-4 text-center">Hapus</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($absensi ?? [] as $log)
                        <tr>
                            <td class="py-3 pr-4 text-slate-600 whitespace-nowrap">{{ \Carbon\Carbon::parse($log->tanggal)->format('d M Y') }}</td>
                            <td class="py-3 px-4 text-slate-600">{{ $log->hari }}</td>
                            <td class="py-3 px-4 font-semibold text-slate-900">{{ $log->user?->name ?? '-' }}</td>
                            <td class="py-3 px-4 text-slate-600">{{ $log->user?->divisi_label ?? '-' }}</td>
                            <td class="py-3 px-4 text-slate-600">{{ $log->jobdesk }}</td>
                            <td class="py-3 px-4 text-slate-600">{{ $log->penempatan }}</td>
                            <td class="py-3 px-4 font-mono text-xs text-slate-700">{{ $log->waktu_masuk ? $log->waktu_masuk . ' WIB' : '-' }}</td>
                            <td class="py-3 px-4 text-xs font-semibold">
                                @if($log->status_kehadiran == 'hadir')
                                    <span class="text-emerald-700">Hadir</span>
                                @elseif($log->status_kehadiran == 'terlambat')
                                    <span class="text-amber-700">Terlambat {{ $log->menit_terlambat > 0 ? "({$log->menit_terlambat}m)" : '' }}</span>
                                @else
                                    <span class="text-red-700">Tidak hadir</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 font-semibold">{{ $log->poin_pelanggaran > 0 ? $log->poin_pelanggaran : '-' }}</td>
                            <td class="py-3 px-4 text-slate-500 text-xs">{{ $log->pencatat?->name ?? '-' }}</td>
                            <td class="py-3 pl-4 text-center">
                                @if(Auth::user()->canWriteAbsensiGds())
                                <form method="POST" action="/piket/absensi/{{ $log->id }}" onsubmit="return confirm('Hapus absensi ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            aria-label="Hapus absensi {{ $log->user?->name ?? 'petugas' }}"
                                            class="min-w-[44px] min-h-[44px] inline-flex items-center justify-center text-red-600 hover:text-red-800">
                                        <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </form>
                                @else
                                    <span class="text-xs text-slate-400">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="py-8 text-center text-slate-500">
                                Belum ada log absensi. Gunakan checklist di atas atau tombol Input Manual untuk menambahkan data.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pt-4">
            {{ $absensi->links() ?? '' }}
        </div>
    </div>

</div>

<div id="modalAbsensi" role="dialog" aria-modal="true" aria-labelledby="modalAbsensiTitle" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 overflow-y-auto">
    <div class="absolute inset-0 bg-slate-900/40" onclick="closeWoModal('modalAbsensi')"></div>
    <div class="relative bg-white border border-slate-200 rounded-xl w-full max-w-lg my-8 max-h-[90vh] overflow-y-auto">
        <div class="px-6 py-4 border-b border-slate-200 flex justify-between items-center sticky top-0 bg-white z-10">
            <h2 id="modalAbsensiTitle" class="font-bold text-base text-slate-900">Catat Absensi GDS</h2>
            <button type="button"
                    onclick="closeWoModal('modalAbsensi')"
                    aria-label="Tutup modal catat absensi"
                    class="min-w-[44px] min-h-[44px] flex items-center justify-center text-slate-500 hover:text-slate-900">
                <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form method="POST" action="/piket/absensi" class="p-6 space-y-4">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="form-label" for="abs_tanggal">Tanggal (Terkunci Hari Ini)</label>
                    <input id="abs_tanggal" type="date" name="tanggal" value="{{ $dateStr }}" class="form-input bg-slate-100" readonly required>
                </div>
                <div>
                    <label class="form-label" for="abs_hari">Hari</label>
                    <input id="abs_hari" type="text" name="hari" value="{{ $selectedDate->isoFormat('dddd') }}" class="form-input bg-slate-100" readonly required>
                </div>
            </div>

            <div>
                <label class="form-label" for="abs_user_id">Anggota OSIS-MPR</label>
                <select id="abs_user_id" name="user_id" class="form-input" required>
                    <option value="">Pilih anggota</option>
                    @foreach($activeMembers as $am)
                        <option value="{{ $am->id }}">
                            {{ $am->name }} ({{ $am->divisi_label }}{{ $am->angkatan ? ' · Angk. ' . $am->angkatan->nomor : '' }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="form-label" for="abs_jobdesk">Jobdesk</label>
                <select id="abs_jobdesk" name="jobdesk" class="form-input" required>
                    <option value="">Pilih jobdesk</option>
                    <option value="Piket GDS Tas">Piket GDS Tas</option>
                    <option value="Pengawas Tas">Pengawas Tas</option>
                    <option value="Pencatat Tas">Pencatat Tas</option>
                    <option value="Piket GDS SIM">Piket GDS SIM</option>
                    <option value="Pengawas Atribut">Pengawas Atribut</option>
                    <option value="Pencatat Atribut">Pencatat Atribut</option>
                    <option value="Pengecek Atribut Putra">Pengecek Atribut Putra</option>
                    <option value="Pengecek Atribut Putri">Pengecek Atribut Putri</option>
                </select>
            </div>

            <div>
                <label class="form-label" for="abs_penempatan">Penempatan</label>
                <select id="abs_penempatan" name="penempatan" class="form-input" required>
                    <option value="">Pilih penempatan</option>
                    <option value="Gerbang Depan">Gerbang Depan</option>
                    <option value="Gerbang Belakang">Gerbang Belakang</option>
                    <option value="Parkiran">Parkiran</option>
                </select>
            </div>

            <div>
                <span class="form-label">Status kehadiran</span>
                <div class="flex flex-wrap gap-4">
                    <label for="st_hadir" class="flex items-center gap-2 min-h-[44px]">
                        <input id="st_hadir" type="radio" name="status_kehadiran" value="hadir" class="w-4 h-4" onchange="togglePoin()" required checked>
                        <span class="text-sm text-slate-700">Hadir</span>
                    </label>
                    <label for="st_terlambat" class="flex items-center gap-2 min-h-[44px]">
                        <input id="st_terlambat" type="radio" name="status_kehadiran" value="terlambat" class="w-4 h-4" onchange="togglePoin()">
                        <span class="text-sm text-slate-700">Terlambat</span>
                    </label>
                    <label for="st_tidak_hadir" class="flex items-center gap-2 min-h-[44px]">
                        <input id="st_tidak_hadir" type="radio" name="status_kehadiran" value="tidak_hadir" class="w-4 h-4" onchange="togglePoin()">
                        <span class="text-sm text-slate-700">Tidak hadir</span>
                    </label>
                </div>
            </div>

            <div id="poinContainer" class="hidden">
                <label class="form-label" for="abs_poin">Poin pelanggaran (0-10)</label>
                <input id="abs_poin" type="number" name="poin_pelanggaran" min="0" max="10" value="0" class="form-input">
            </div>

            <div>
                <label class="form-label" for="abs_catatan">Catatan (opsional)</label>
                <textarea id="abs_catatan" name="catatan" class="form-input" rows="2" placeholder="Keterangan singkat"></textarea>
            </div>

            <div class="pt-3 border-t border-slate-200 flex justify-end gap-3">
                <button type="button" onclick="closeWoModal('modalAbsensi')" class="btn-secondary">Batal</button>
                <button type="submit" class="btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function togglePoin() {
        const hadir = document.getElementById('st_hadir').checked;
        const poinContainer = document.getElementById('poinContainer');
        if (hadir) {
            poinContainer.classList.add('hidden');
            document.getElementById('abs_poin').value = 0;
        } else {
            poinContainer.classList.remove('hidden');
        }
    }
</script>
@endpush
@endsection
