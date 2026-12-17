@extends('layouts.app')
@section('title', 'Data Master')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">

    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-200 pb-5">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-[#1d4ed8]">Referensi 3NF &bull; WIKRAMA-ORBIT</p>
            <h1 class="text-2xl font-extrabold text-[#00175c] tracking-tight mt-0.5">Manajemen Data Master</h1>
            <p class="text-xs text-slate-600 mt-1">Kelola tabel referensi utama tanpa duplikasi data di sistem.</p>
        </div>

        <div class="flex flex-wrap gap-2">
            @if($canOrg)
                <a href="{{ route('master.index', ['tab' => 'organisasi']) }}"
                   class="px-4 py-2 rounded-sm text-xs font-bold transition-colors {{ $tab === 'organisasi' ? 'bg-[#00175c] text-white' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">
                    Master Organisasi (Angkatan &amp; Jabatan)
                </a>
            @endif
            @if($canSchool)
                <a href="{{ route('master.index', ['tab' => 'sekolah']) }}"
                   class="px-4 py-2 rounded-sm text-xs font-bold transition-colors {{ $tab === 'sekolah' ? 'bg-[#00175c] text-white' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">
                    Master Sekolah (Jurusan, Rombel, PS, Rayon)
                </a>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="bg-[#d1fae5] border border-[#10b981]/30 text-[#065f46] px-4 py-3 rounded-sm text-xs font-semibold">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="bg-[#fee2e2] border border-[#ef4444]/30 text-[#991b1b] px-4 py-3 rounded-sm text-xs font-semibold">
            {{ session('error') }}
        </div>
    @endif
    @if($errors->any())
        <div class="bg-[#fee2e2] border border-[#ef4444]/30 text-[#991b1b] px-4 py-3 rounded-sm text-xs space-y-1">
            @foreach($errors->all() as $err)
                <p>&bull; {{ $err }}</p>
            @endforeach
        </div>
    @endif

    @if($tab === 'organisasi' && $canOrg)
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- ANGKATAN --}}
            <div class="bg-white border border-slate-200 rounded p-5 space-y-4">
                <div>
                    <h2 class="text-base font-extrabold text-[#00175c]">Master Angkatan OSIS-MPR</h2>
                    <p class="text-xs text-slate-500">Nomor angkatan murni (integer: 29, 30, 31, 32, dst.).</p>
                </div>

                <form method="POST" action="{{ route('master.angkatan.store') }}" class="flex items-end gap-3 bg-[#eff4f9] p-3.5 rounded-sm">
                    @csrf
                    <div class="flex-1">
                        <label for="angkatan_nomor" class="form-label">Nomor Angkatan</label>
                        <input id="angkatan_nomor" type="number" name="nomor" min="1" max="999" placeholder="Contoh: 32" class="form-input" required>
                    </div>
                    <button type="submit" class="btn-primary text-xs shrink-0">+ Tambah</button>
                </form>

                <div class="overflow-x-auto">
                    <table class="w-full text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 text-left text-[11px] uppercase tracking-wider text-slate-500">
                                <th class="py-2 pr-3">Angkatan</th>
                                <th class="py-2 pr-3">User Terkait</th>
                                <th class="py-2 pr-3">Status</th>
                                <th class="py-2 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($angkatans as $a)
                                <tr>
                                    <td class="py-2.5 pr-3 font-bold text-[#00175c]">Angkatan {{ $a->nomor }}</td>
                                    <td class="py-2.5 pr-3 text-slate-600">{{ $a->users_count }} user</td>
                                    <td class="py-2.5 pr-3">
                                        <span class="px-2 py-0.5 rounded-sm text-[11px] font-bold {{ $a->is_aktif ? 'bg-[#d1fae5] text-[#065f46]' : 'bg-slate-100 text-slate-500' }}">
                                            {{ $a->is_aktif ? 'Aktif' : 'Arsip' }}
                                        </span>
                                    </td>
                                    <td class="py-2.5 text-right space-x-2">
                                        <form method="POST" action="{{ route('master.angkatan.toggle', $a->id) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="text-[11px] font-bold text-[#1d4ed8] hover:underline">
                                                {{ $a->is_aktif ? 'Arsipkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                        @if($a->users_count === 0)
                                            <form method="POST" action="{{ route('master.angkatan.destroy', $a->id) }}" class="inline" onsubmit="return confirm('Hapus angkatan {{ $a->nomor }}?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-[11px] font-bold text-red-600 hover:underline">Hapus</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- JABATAN --}}
            <div class="bg-white border border-slate-200 rounded p-5 space-y-4">
                <div>
                    <h2 class="text-base font-extrabold text-[#00175c]">Master Jabatan &amp; Hak Kelompok</h2>
                    <p class="text-xs text-slate-500">Menggantikan kolom role &amp; jabatan lama pada tabel users.</p>
                </div>

                <form method="POST" action="{{ route('master.jabatan.store') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 bg-[#eff4f9] p-3.5 rounded-sm items-end">
                    @csrf
                    <div>
                        <label for="jab_nama" class="form-label">Nama Jabatan</label>
                        <input id="jab_nama" type="text" name="nama" placeholder="Contoh: Sekretaris 3" class="form-input" required>
                    </div>
                    <div>
                        <label for="jab_kelompok" class="form-label">Kelompok Akses</label>
                        <select id="jab_kelompok" name="kelompok" class="form-input" required>
                            <option value="anggota_sekbid">Anggota Sekbid</option>
                            <option value="koordinator_bidang">Koordinator Bidang</option>
                            <option value="dewan_harian">Dewan Harian</option>
                            <option value="mpr">MPR</option>
                            <option value="dewan_penasihat">Dewan Penasihat</option>
                            <option value="pembina">Pembina</option>
                            <option value="warga">Warga</option>
                        </select>
                    </div>
                    <button type="submit" class="btn-primary text-xs">+ Tambah</button>
                </form>

                <div class="overflow-x-auto max-h-96 overflow-y-auto">
                    <table class="w-full text-xs">
                        <thead class="sticky top-0 bg-white">
                            <tr class="border-b border-slate-200 text-left text-[11px] uppercase tracking-wider text-slate-500">
                                <th class="py-2 pr-3">Nama Jabatan</th>
                                <th class="py-2 pr-3">Kelompok</th>
                                <th class="py-2 pr-3">User</th>
                                <th class="py-2 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($jabatans as $j)
                                <tr>
                                    <td class="py-2 pr-3 font-semibold text-slate-900">
                                        {{ $j->nama }}
                                        <span class="block text-[10px] font-mono text-slate-400">{{ $j->kode }}</span>
                                    </td>
                                    <td class="py-2 pr-3">
                                        <span class="px-2 py-0.5 rounded-sm bg-[#dbe6f6] text-[#00175c] text-[10px] font-bold">
                                            {{ $j->kelompok }}
                                        </span>
                                    </td>
                                    <td class="py-2 pr-3 text-slate-600">{{ $j->users_count }}</td>
                                    <td class="py-2 text-right">
                                        @if($j->users_count === 0)
                                            <form method="POST" action="{{ route('master.jabatan.destroy', $j->id) }}" class="inline" onsubmit="return confirm('Hapus jabatan {{ $j->nama }}?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-[11px] font-bold text-red-600 hover:underline">Hapus</button>
                                            </form>
                                        @else
                                            <span class="text-[10px] text-slate-400">Terpakai</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    @if($tab === 'sekolah' && $canSchool)
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- JURUSAN --}}
            <div class="bg-white border border-slate-200 rounded p-5 space-y-4">
                <div>
                    <h2 class="text-base font-extrabold text-[#00175c]">Master Jurusan (Kompetensi Keahlian)</h2>
                    <p class="text-xs text-slate-500">Direlasikan ke tabel rombels (user &amp; murid mewarisi jurusan lewat rombel).</p>
                </div>

                <form method="POST" action="{{ route('master.jurusan.store') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 bg-[#eff4f9] p-3.5 rounded-sm items-end">
                    @csrf
                    <div>
                        <label for="jur_kode" class="form-label">Kode</label>
                        <input id="jur_kode" type="text" name="kode" placeholder="PPLG" class="form-input" required>
                    </div>
                    <div>
                        <label for="jur_nama" class="form-label">Nama Lengkap</label>
                        <input id="jur_nama" type="text" name="nama" placeholder="Pengembangan Perangkat Lunak..." class="form-input" required>
                    </div>
                    <button type="submit" class="btn-primary text-xs">+ Tambah</button>
                </form>

                <div class="overflow-x-auto max-h-72 overflow-y-auto">
                    <table class="w-full text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 text-left text-[11px] uppercase tracking-wider text-slate-500">
                                <th class="py-2 pr-3">Kode</th>
                                <th class="py-2 pr-3">Nama Jurusan</th>
                                <th class="py-2 pr-3">Rombel</th>
                                <th class="py-2 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($jurusans as $j)
                                <tr>
                                    <td class="py-2 pr-3 font-extrabold text-[#00175c]">{{ $j->kode }}</td>
                                    <td class="py-2 pr-3 text-slate-700">{{ $j->nama }}</td>
                                    <td class="py-2 pr-3 text-slate-500">{{ $j->rombels_count }}</td>
                                    <td class="py-2 text-right">
                                        @if($j->rombels_count === 0)
                                            <form method="POST" action="{{ route('master.jurusan.destroy', $j->id) }}" class="inline" onsubmit="return confirm('Hapus jurusan {{ $j->kode }}?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-[11px] font-bold text-red-600 hover:underline">Hapus</button>
                                            </form>
                                        @else
                                            <span class="text-[10px] text-slate-400">Terpakai</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- ROMBEL --}}
            <div class="bg-white border border-slate-200 rounded p-5 space-y-4">
                <div>
                    <h2 class="text-base font-extrabold text-[#00175c]">Master Rombel (Rombongan Belajar)</h2>
                    <p class="text-xs text-slate-500">Menghubungkan tingkat, jurusan, user, dan data murid.</p>
                </div>

                <form method="POST" action="{{ route('master.rombel.store') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-2.5 bg-[#eff4f9] p-3.5 rounded-sm items-end">
                    @csrf
                    <div>
                        <label for="rom_tingkat" class="form-label">Tingkat</label>
                        <select id="rom_tingkat" name="tingkat" class="form-input" required>
                            <option value="X">X</option>
                            <option value="XI">XI</option>
                            <option value="XII">XII</option>
                        </select>
                    </div>
                    <div>
                        <label for="rom_jurusan" class="form-label">Jurusan</label>
                        <select id="rom_jurusan" name="jurusan_id" class="form-input" required>
                            @foreach($jurusans as $j)
                                <option value="{{ $j->id }}">{{ $j->kode }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="rom_nama" class="form-label">Nama Rombel</label>
                        <input id="rom_nama" type="text" name="nama" placeholder="PPLG XI - 3" class="form-input" required>
                    </div>
                    <button type="submit" class="btn-primary text-xs">+ Tambah</button>
                </form>

                <div class="overflow-x-auto max-h-72 overflow-y-auto">
                    <table class="w-full text-xs">
                        <thead class="sticky top-0 bg-white">
                            <tr class="border-b border-slate-200 text-left text-[11px] uppercase tracking-wider text-slate-500">
                                <th class="py-2 pr-3">Nama Rombel</th>
                                <th class="py-2 pr-3">Tingkat &amp; Jurusan</th>
                                <th class="py-2 pr-3">Relasi</th>
                                <th class="py-2 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($rombels as $r)
                                <tr>
                                    <td class="py-2 pr-3 font-bold text-[#00175c]">{{ $r->nama }}</td>
                                    <td class="py-2 pr-3 text-slate-600">{{ $r->tingkat }} &bull; {{ $r->jurusan?->kode ?? '-' }}</td>
                                    <td class="py-2 pr-3 text-slate-500">{{ $r->users_count }} user / {{ $r->murid_count }} murid</td>
                                    <td class="py-2 text-right">
                                        @if($r->users_count === 0 && $r->murid_count === 0)
                                            <form method="POST" action="{{ route('master.rombel.destroy', $r->id) }}" class="inline" onsubmit="return confirm('Hapus rombel {{ $r->nama }}?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-[11px] font-bold text-red-600 hover:underline">Hapus</button>
                                            </form>
                                        @else
                                            <span class="text-[10px] text-slate-400">Terpakai</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- PEMBIMBING SISWA --}}
            <div class="bg-white border border-slate-200 rounded p-5 space-y-4">
                <div>
                    <h2 class="text-base font-extrabold text-[#00175c]">Master Pembimbing Siswa (PS)</h2>
                    <p class="text-xs text-slate-500">Data guru pembimbing rayon untuk pelaporan WhatsApp GDS otomatis.</p>
                </div>

                <form method="POST" action="{{ route('master.ps.store') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-2.5 bg-[#eff4f9] p-3.5 rounded-sm items-end">
                    @csrf
                    <div class="sm:col-span-2">
                        <label for="ps_nama" class="form-label">Nama Pembimbing</label>
                        <input id="ps_nama" type="text" name="nama" placeholder="Nama lengkap PS" class="form-input" required>
                    </div>
                    <div>
                        <label for="ps_wa" class="form-label">No. WhatsApp</label>
                        <input id="ps_wa" type="text" name="no_wa" placeholder="0812..." class="form-input" required>
                    </div>
                    <button type="submit" class="btn-primary text-xs">+ Tambah</button>
                </form>

                <div class="overflow-x-auto max-h-80 overflow-y-auto">
                    <table class="w-full text-xs">
                        <thead class="sticky top-0 bg-white">
                            <tr class="border-b border-slate-200 text-left text-[11px] uppercase tracking-wider text-slate-500">
                                <th class="py-2 pr-3">Nama &amp; WA</th>
                                <th class="py-2 pr-3">Rayon</th>
                                <th class="py-2 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($pembimbingSiswa as $ps)
                                <tr>
                                    <td class="py-2 pr-3">
                                        <form method="POST" action="{{ route('master.ps.update', $ps->id) }}" class="flex flex-wrap items-center gap-1.5">
                                            @csrf
                                            @method('PATCH')
                                            <input type="text" name="nama" value="{{ $ps->nama }}" class="border border-slate-200 rounded-sm px-2 py-1 text-xs font-semibold text-slate-900 w-36" required>
                                            <input type="text" name="no_wa" value="{{ $ps->no_wa }}" class="border border-slate-200 rounded-sm px-2 py-1 text-xs font-mono text-slate-700 w-28" required>
                                            <button type="submit" class="px-2 py-1 rounded-sm bg-[#dbe6f6] text-[#00175c] text-[11px] font-bold hover:bg-[#c8daf5]">Simpan</button>
                                        </form>
                                    </td>
                                    <td class="py-2 pr-3 text-slate-500">{{ $ps->rayons_count }} rayon</td>
                                    <td class="py-2 text-right">
                                        <form method="POST" action="{{ route('master.ps.destroy', $ps->id) }}" class="inline" onsubmit="return confirm('Hapus PS {{ $ps->nama }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-[11px] font-bold text-red-600 hover:underline">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- RAYON --}}
            <div class="bg-white border border-slate-200 rounded p-5 space-y-4">
                <div>
                    <h2 class="text-base font-extrabold text-[#00175c]">Master Rayon &amp; Penugasan PS</h2>
                    <p class="text-xs text-slate-500">Hubungkan setiap rayon Wikrama dengan guru Pembimbing Siswa terkait.</p>
                </div>

                <form method="POST" action="{{ route('master.rayon.store') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 bg-[#eff4f9] p-3.5 rounded-sm items-end">
                    @csrf
                    <div>
                        <label for="ray_nama" class="form-label">Nama Rayon</label>
                        <input id="ray_nama" type="text" name="nama" placeholder="Contoh: Tajur 7" class="form-input" required>
                    </div>
                    <div>
                        <label for="ray_ps" class="form-label">Pembimbing Siswa</label>
                        <select id="ray_ps" name="pembimbing_siswa_id" class="form-input">
                            <option value="">-- Pilih PS --</option>
                            @foreach($pembimbingSiswa as $ps)
                                <option value="{{ $ps->id }}">{{ $ps->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="btn-primary text-xs">+ Tambah</button>
                </form>

                <div class="overflow-x-auto max-h-80 overflow-y-auto">
                    <table class="w-full text-xs">
                        <thead class="sticky top-0 bg-white">
                            <tr class="border-b border-slate-200 text-left text-[11px] uppercase tracking-wider text-slate-500">
                                <th class="py-2 pr-3">Rayon &amp; Pembimbing Siswa</th>
                                <th class="py-2 pr-3">Relasi</th>
                                <th class="py-2 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($rayons as $r)
                                <tr>
                                    <td class="py-2 pr-3">
                                        <form method="POST" action="{{ route('master.rayon.update', $r->id) }}" class="flex flex-wrap items-center gap-1.5">
                                            @csrf
                                            @method('PATCH')
                                            <input type="text" name="nama" value="{{ $r->nama }}" class="border border-slate-200 rounded-sm px-2 py-1 text-xs font-bold text-[#00175c] w-28" required>
                                            <select name="pembimbing_siswa_id" class="border border-slate-200 rounded-sm px-2 py-1 text-xs text-slate-700 w-40">
                                                <option value="">-- Belum Ada PS --</option>
                                                @foreach($pembimbingSiswa as $ps)
                                                    <option value="{{ $ps->id }}" {{ (int)$r->pembimbing_siswa_id === (int)$ps->id ? 'selected' : '' }}>{{ $ps->nama }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="px-2 py-1 rounded-sm bg-[#dbe6f6] text-[#00175c] text-[11px] font-bold hover:bg-[#c8daf5]">Update</button>
                                        </form>
                                    </td>
                                    <td class="py-2 pr-3 text-slate-500">{{ $r->users_count }} user / {{ $r->murid_count }} murid</td>
                                    <td class="py-2 text-right">
                                        @if($r->users_count === 0 && $r->murid_count === 0)
                                            <form method="POST" action="{{ route('master.rayon.destroy', $r->id) }}" class="inline" onsubmit="return confirm('Hapus rayon {{ $r->nama }}?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-[11px] font-bold text-red-600 hover:underline">Hapus</button>
                                            </form>
                                        @else
                                            <span class="text-[10px] text-slate-400">Terpakai</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

</div>
@endsection
