<div class="space-y-8">
    @if(!$isUnlocked)
        <div class="max-w-md mx-auto border border-slate-200 rounded-xl p-6 sm:p-8 space-y-5 my-6">
            <div>
                <h2 class="text-lg font-bold text-slate-900">Verifikasi PIN Kesiswaan</h2>
                <p class="text-sm text-slate-600 mt-1">Masukkan PIN Kesiswaan untuk mengakses monitoring, tindak lanjut, ekspor laporan, dan data siswa/rayon.</p>
            </div>

            <form method="POST" action="{{ route('pelanggaran.verify-pin') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="pin_kesiswaan_input" class="form-label">PIN Kesiswaan</label>
                    <input id="pin_kesiswaan_input"
                           type="password"
                           name="pin"
                           inputmode="numeric"
                           class="form-input"
                           placeholder="Masukkan PIN (default: 1234)"
                           required
                           autofocus>
                </div>
                <button type="submit" class="btn-primary w-full">Buka Mode Kesiswaan</button>
            </form>
        </div>
    @else
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-4">
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('pelanggaran.index', ['mode' => 'kesiswaan', 'tab' => 'rekap']) }}"
                   class="min-h-[44px] px-4 inline-flex items-center rounded-lg text-sm font-semibold {{ $kesiswaanTab === 'rekap' ? 'bg-[#00175c] text-white' : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' }}">
                    Rekap &amp; Tindak Lanjut
                </a>
                <a href="{{ route('pelanggaran.index', ['mode' => 'kesiswaan', 'tab' => 'siswa']) }}"
                   class="min-h-[44px] px-4 inline-flex items-center rounded-lg text-sm font-semibold {{ $kesiswaanTab === 'siswa' ? 'bg-[#00175c] text-white' : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' }}">
                    Data Siswa &amp; Rayon
                </a>
                <a href="{{ route('pelanggaran.index', ['mode' => 'kesiswaan', 'tab' => 'pengaturan']) }}"
                   class="min-h-[44px] px-4 inline-flex items-center rounded-lg text-sm font-semibold {{ $kesiswaanTab === 'pengaturan' ? 'bg-[#00175c] text-white' : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' }}">
                    Pengaturan
                </a>
            </div>

            <form method="POST" action="{{ route('pelanggaran.lock-pin') }}">
                @csrf
                <button type="submit" class="btn-secondary text-xs">Kunci Panel</button>
            </form>
        </div>

        @if($kesiswaanTab === 'rekap')
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-6 py-5 border-b border-slate-200">
                <div>
                    <p class="text-xs font-medium text-slate-500">Total Pelanggar Hari Ini</p>
                    <p class="text-2xl font-bold text-slate-900 mt-1">{{ $statsToday['total'] }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-slate-500">Terlambat Masuk</p>
                    <p class="text-2xl font-bold text-amber-700 mt-1">{{ $statsToday['terlambat'] }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-slate-500">Pelanggaran Atribut</p>
                    <p class="text-2xl font-bold text-[#00175c] mt-1">{{ $statsToday['atribut'] }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-slate-500">Kerapian Fisik</p>
                    <p class="text-2xl font-bold text-slate-900 mt-1">{{ $statsToday['kerapian'] }}</p>
                </div>
            </div>

            <form method="GET" action="{{ route('pelanggaran.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
                <input type="hidden" name="mode" value="kesiswaan">
                <input type="hidden" name="tab" value="rekap">

                <div>
                    <label for="filter_tanggal" class="form-label">Tanggal</label>
                    <input id="filter_tanggal" type="date" name="filter_tanggal" value="{{ $filter_tanggal }}" class="form-input">
                </div>
                <div>
                    <label for="filter_rayon" class="form-label">Rayon</label>
                    <select id="filter_rayon" name="filter_rayon" class="form-input">
                        <option value="">Semua Rayon</option>
                        @foreach($rayons as $r)
                            <option value="{{ $r->nama }}" {{ $filter_rayon === $r->nama ? 'selected' : '' }}>{{ $r->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="filter_kategori" class="form-label">Kategori</label>
                    <select id="filter_kategori" name="filter_kategori" class="form-input">
                        <option value="">Semua Kategori</option>
                        @foreach(array_keys($categories) as $cat)
                            <option value="{{ $cat }}" {{ $filter_kategori === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="filter_status" class="form-label">Status Pembinaan</label>
                    <select id="filter_status" name="filter_status" class="form-input">
                        <option value="">Semua Status</option>
                        <option value="Menunggu" {{ $filter_status === 'Menunggu' ? 'selected' : '' }}>Menunggu</option>
                        <option value="Dalam Pembinaan" {{ $filter_status === 'Dalam Pembinaan' ? 'selected' : '' }}>Dalam Pembinaan</option>
                        <option value="Selesai" {{ $filter_status === 'Selesai' ? 'selected' : '' }}>Selesai</option>
                    </select>
                </div>
                <div>
                    <label for="filter_search" class="form-label">Cari Siswa</label>
                    <input id="filter_search" type="text" name="filter_search" value="{{ $filter_search }}" class="form-input" placeholder="Nama / NIS / Rombel">
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="btn-primary w-full">Filter</button>
                    <a href="{{ route('pelanggaran.index', ['mode' => 'kesiswaan', 'tab' => 'rekap', 'filter_tanggal' => '']) }}" class="btn-secondary">Semua</a>
                </div>
            </form>

            <div class="flex flex-wrap items-center justify-between gap-3 py-3 border-y border-slate-200">
                <span class="text-xs font-semibold text-slate-600">Menampilkan {{ $pelanggaran->count() }} data pelanggaran</span>
                <div class="flex flex-wrap items-center gap-2.5">
                    <a href="{{ route('pelanggaran.export-excel', ['filter_tanggal' => $filter_tanggal, 'filter_rayon' => $filter_rayon, 'filter_kategori' => $filter_kategori, 'filter_status' => $filter_status, 'filter_search' => $filter_search]) }}"
                       class="btn-secondary">
                        Ekspor Cepat Excel
                    </a>
                    <button type="button" onclick="openWoModal('modalCustomExport')" class="btn-secondary">
                        Ekspor Periode / Kustom
                    </button>
                    <a href="{{ route('pelanggaran.print', ['filter_tanggal' => $filter_tanggal, 'filter_rayon' => $filter_rayon, 'filter_kategori' => $filter_kategori, 'filter_status' => $filter_status, 'filter_search' => $filter_search]) }}"
                       target="_blank"
                       class="btn-secondary">
                        Cetak FORM GDS-01
                    </a>
                    <a href="{{ route('pelanggaran.export-pdf', ['filter_tanggal' => $filter_tanggal, 'filter_rayon' => $filter_rayon, 'filter_kategori' => $filter_kategori, 'filter_status' => $filter_status, 'filter_search' => $filter_search]) }}"
                       class="btn-primary">
                        Unduh PDF
                    </a>
                </div>
            </div>

            @if($pelanggaran->count() > 0)
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead>
                            <tr class="border-b border-slate-200 text-slate-600 text-xs font-semibold">
                                <th class="py-3 pr-4">Waktu</th>
                                <th class="py-3 px-4">Siswa</th>
                                <th class="py-3 px-4">Pelanggaran</th>
                                <th class="py-3 px-4">Bukti</th>
                                <th class="py-3 px-4">Status</th>
                                <th class="py-3 pl-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($pelanggaran as $p)
                                @php
                                    $rayonObj = $p->murid?->rayon;
                                    $waNumber = $rayonObj?->pembimbingSiswa?->no_wa;
                                    $waText = "Assalamu'alaikum Bapak/Ibu Pembimbing Siswa Rayon " . ($rayonObj?->nama ?? '-') . ".\n\n"
                                        . "Laporan GDS SMK Wikrama Bogor:\n"
                                        . "Nama: " . ($p->murid?->nama ?? '-') . ($p->murid?->nis ? " (NIS: {$p->murid->nis})" : '') . "\n"
                                        . "Rombel: " . ($p->murid?->rombel?->nama ?? '-') . "\n"
                                        . "Tanggal: " . ($p->tanggal?->format('d/m/Y') ?? '-') . " pukul " . ($p->jam ? substr($p->jam, 0, 5) : '-') . "\n"
                                        . "Pelanggaran: " . $p->jenis_pelanggaran . ($p->menit_keterlambatan > 0 ? " (Terlambat {$p->menit_keterlambatan} menit)" : '') . "\n"
                                        . ($p->keterangan_tambahan ? "Catatan OSIS: {$p->keterangan_tambahan}\n" : '')
                                        . "\nMohon tindak lanjut pembinaannya. Terima kasih.";
                                    $waUrl = $waNumber ? ('https://wa.me/' . $waNumber . '?text=' . rawurlencode($waText)) : null;
                                @endphp
                                <tr>
                                    <td class="py-3.5 pr-4 text-xs text-slate-600 whitespace-nowrap">
                                        <p class="font-semibold text-slate-900">{{ $p->tanggal?->format('d/m/Y') }}</p>
                                        <p class="tabular-nums">{{ $p->jam ? substr($p->jam, 0, 5) : '-' }}</p>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <p class="font-semibold text-slate-900">{{ $p->murid?->nama ?? '-' }}</p>
                                        <p class="text-xs text-slate-600">
                                            {{ $p->murid?->rombel?->nama ?? '-' }}
                                            @if($p->murid?->rayon) &bull; {{ $p->murid->rayon->nama }} @endif
                                            @if($p->murid?->nis) &bull; {{ $p->murid->nis }} @endif
                                        </p>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        @if($p->kategori)
                                            <p class="text-xs font-semibold text-[#00175c]">{{ $p->kategori }}</p>
                                        @endif
                                        <p class="text-slate-800">{{ $p->jenis_pelanggaran }}</p>
                                        @if($p->menit_keterlambatan > 0)
                                            <p class="text-xs font-semibold text-amber-700 mt-0.5">Terlambat {{ $p->menit_keterlambatan }} menit</p>
                                        @endif
                                        @if($p->catatan_kesiswaan)
                                            <p class="text-xs text-slate-600 mt-1">Catatan PS: {{ $p->catatan_kesiswaan }}</p>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4">
                                        @if($p->foto_bukti)
                                            <button type="button"
                                                    onclick="openPhotoZoom('{{ route('pelanggaran.bukti', $p->foto_bukti) }}', '{{ addslashes($p->murid?->nama ?? 'Siswa') }}')"
                                                    aria-label="Lihat foto bukti {{ $p->murid?->nama ?? 'Siswa' }}"
                                                    class="min-w-[44px] min-h-[44px] inline-flex items-center justify-center border border-slate-200 rounded-lg overflow-hidden">
                                                <img src="{{ route('pelanggaran.bukti', $p->foto_bukti) }}"
                                                     alt="Foto bukti {{ $p->murid?->nama ?? 'Siswa' }}"
                                                     width="44"
                                                     height="44"
                                                     class="w-11 h-11 object-cover">
                                            </button>
                                        @else
                                            <span class="text-xs text-slate-400">-</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        @php $st = $p->status ?? 'Menunggu'; @endphp
                                        <span class="badge {{ $st === 'Selesai' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : ($st === 'Dalam Pembinaan' ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-slate-100 text-slate-800 border border-slate-200') }}">
                                            {{ $st }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 pl-4 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button type="button"
                                                    onclick="openFollowUpModal({{ $p->id }}, '{{ addslashes($p->murid?->nama ?? 'Siswa') }}', '{{ $p->status ?? 'Menunggu' }}', '{{ addslashes((string) $p->catatan_kesiswaan) }}')"
                                                    class="btn-secondary px-3 text-xs">
                                                Tindak Lanjut
                                            </button>
                                            @if($waUrl)
                                                <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="btn-secondary px-3 text-xs">
                                                    WA PS
                                                </a>
                                            @endif
                                            <form method="POST" action="{{ route('pelanggaran.destroy', $p->id) }}" onsubmit="return confirm('Hapus catatan pelanggaran {{ addslashes($p->murid?->nama ?? 'Siswa') }}?');" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        aria-label="Hapus pelanggaran {{ $p->murid?->nama ?? 'Siswa' }}"
                                                        class="min-w-[44px] min-h-[44px] inline-flex items-center justify-center text-red-600 hover:text-red-800">
                                                    <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="py-12 text-center space-y-2 border border-dashed border-slate-200 rounded-lg">
                    <p class="text-sm text-slate-600">Tidak ada data pelanggaran yang sesuai dengan filter.</p>
                </div>
            @endif
        @elseif($kesiswaanTab === 'siswa')
            <div class="space-y-10">
                <div class="space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Database Siswa</h2>
                            <p class="text-xs text-slate-600 mt-0.5">Kelola daftar siswa untuk pencarian cepat di gerbang.</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2.5">
                            <a href="{{ route('pelanggaran.students.template-csv') }}" class="btn-secondary">Template CSV</a>
                            <button type="button" onclick="openWoModal('modalImportCsv')" class="btn-secondary">Import CSV</button>
                            <a href="{{ route('pelanggaran.students.export-excel') }}" class="btn-secondary">Ekspor Excel</a>
                            <button type="button" onclick="openWoModal('modalAddStudent')" class="btn-primary">Tambah Siswa</button>
                        </div>
                    </div>

                    <form method="GET" action="{{ route('pelanggaran.index') }}" class="flex gap-2 max-w-md">
                        <input type="hidden" name="mode" value="kesiswaan">
                        <input type="hidden" name="tab" value="siswa">
                        <label for="student_search" class="sr-only">Cari siswa</label>
                        <input id="student_search" type="text" name="student_search" value="{{ $studentSearch }}" class="form-input" placeholder="Cari nama, NIS, rombel, atau rayon...">
                        <button type="submit" class="btn-primary shrink-0">Cari</button>
                    </form>

                    <div class="overflow-x-auto border-t border-slate-200">
                        <table class="w-full text-sm text-left">
                            <thead>
                                <tr class="border-b border-slate-200 text-slate-600 text-xs font-semibold">
                                    <th class="py-3 pr-4">NIS</th>
                                    <th class="py-3 px-4">Nama Lengkap</th>
                                    <th class="py-3 px-4">JK</th>
                                    <th class="py-3 px-4">Rombel</th>
                                    <th class="py-3 px-4">Rayon</th>
                                    <th class="py-3 pl-4 text-right">Hapus</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($students as $s)
                                    <tr>
                                        <td class="py-3 pr-4 font-mono text-xs text-slate-700">{{ $s->nis }}</td>
                                        <td class="py-3 px-4 font-semibold text-slate-900">{{ $s->nama }}</td>
                                        <td class="py-3 px-4 text-slate-600">{{ $s->jk }}</td>
                                        <td class="py-3 px-4 text-slate-700">{{ $s->rombel?->nama ?? '-' }}</td>
                                        <td class="py-3 px-4 text-slate-700">{{ $s->rayon?->nama ?? '-' }}</td>
                                        <td class="py-3 pl-4 text-right">
                                            <form method="POST" action="{{ route('pelanggaran.students.destroy', $s->id) }}" onsubmit="return confirm('Hapus siswa {{ addslashes($s->nama) }}?');" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        aria-label="Hapus siswa {{ $s->nama }}"
                                                        class="min-w-[44px] min-h-[44px] inline-flex items-center justify-center text-red-600 hover:text-red-800">
                                                    <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="py-8 text-center text-slate-500">Belum ada data siswa.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="space-y-4 pt-6 border-t border-slate-200">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Manajemen Rayon &amp; Kontak Pembimbing Siswa (PS)</h2>
                        <p class="text-xs text-slate-600 mt-0.5">Pastikan nomor WhatsApp PS akurat agar laporan pelanggaran terkirim ke pembimbing yang tepat.</p>
                    </div>

                    <div class="overflow-x-auto border-t border-slate-200">
                        <table class="w-full text-sm text-left">
                            <thead>
                                <tr class="border-b border-slate-200 text-slate-600 text-xs font-semibold">
                                    <th class="py-3 pr-4">Rayon</th>
                                    <th class="py-3 px-4">Pembimbing Siswa (PS)</th>
                                    <th class="py-3 px-4">No. WhatsApp</th>
                                    <th class="py-3 px-4">Jumlah Siswa</th>
                                    <th class="py-3 pl-4 text-right">Ubah</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($rayons as $r)
                                    <tr>
                                        <td class="py-3 pr-4 font-semibold text-slate-900">{{ $r->nama }}</td>
                                        <td class="py-3 px-4 text-slate-700">{{ $r->pembimbingSiswa?->nama ?? '-' }}</td>
                                        <td class="py-3 px-4 font-mono text-xs text-slate-600">{{ $r->pembimbingSiswa?->no_wa ?? '-' }}</td>
                                        <td class="py-3 px-4 text-slate-600">{{ $r->murid_count }}</td>
                                        <td class="py-3 pl-4 text-right">
                                            <button type="button"
                                                    onclick="openEditRayonModal({{ $r->id }}, '{{ addslashes($r->nama) }}', '{{ addslashes($r->pembimbingSiswa?->nama ?? '') }}', '{{ $r->pembimbingSiswa?->no_wa ?? '' }}')"
                                                    class="btn-secondary px-3 text-xs">
                                                Edit Kontak
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @elseif($kesiswaanTab === 'pengaturan')
            <div class="max-w-lg space-y-6">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Pengaturan Sistem GDS</h2>
                    <p class="text-xs text-slate-600 mt-0.5">Atur batas jam masuk standar dan PIN akses Mode Kesiswaan.</p>
                </div>

                <form method="POST" action="{{ route('pelanggaran.settings.update') }}" class="space-y-5">
                    @csrf
                    <div>
                        <label for="setting_jam_masuk" class="form-label">Jam Standar Masuk Sekolah (WIB)</label>
                        <input id="setting_jam_masuk" type="time" name="jam_masuk" value="{{ $jamMasuk }}" class="form-input w-48" required>
                    </div>

                    <div class="pt-4 border-t border-slate-200 space-y-4">
                        <h3 class="text-sm font-bold text-slate-900">Ganti PIN Kesiswaan (Opsional)</h3>
                        <div>
                            <label for="old_pin" class="form-label">PIN Lama</label>
                            <input id="old_pin" type="password" name="old_pin" inputmode="numeric" class="form-input" placeholder="Isi jika ingin mengganti PIN">
                        </div>
                        <div>
                            <label for="new_pin" class="form-label">PIN Baru</label>
                            <input id="new_pin" type="password" name="new_pin" inputmode="numeric" minlength="4" class="form-input" placeholder="Minimal 4 karakter">
                        </div>
                        <div>
                            <label for="new_pin_confirmation" class="form-label">Konfirmasi PIN Baru</label>
                            <input id="new_pin_confirmation" type="password" name="new_pin_confirmation" inputmode="numeric" minlength="4" class="form-input" placeholder="Ulangi PIN baru">
                        </div>
                    </div>

                    <button type="submit" class="btn-primary">Simpan Pengaturan</button>
                </form>
            </div>
        @endif
    @endif
</div>
