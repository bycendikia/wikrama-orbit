{{-- Modal: Quick Add Student (Mode Piket OSIS) --}}
<div id="modalQuickAddStudent" role="dialog" aria-modal="true" aria-labelledby="modalQuickAddTitle" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 overflow-y-auto">
    <div class="absolute inset-0 bg-slate-900/40" onclick="closeWoModal('modalQuickAddStudent')"></div>
    <div class="relative bg-white border border-slate-200 rounded-xl w-full max-w-md p-6 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-200 pb-3">
            <h2 id="modalQuickAddTitle" class="font-bold text-base text-slate-900">Tambah Siswa Cepat di Gerbang</h2>
            <button type="button" onclick="closeWoModal('modalQuickAddStudent')" aria-label="Tutup modal tambah siswa cepat" class="min-w-[44px] min-h-[44px] flex items-center justify-center text-slate-500 hover:text-slate-900">
                <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div id="quickAddError" class="hidden text-xs text-red-700 bg-red-50 border border-red-200 rounded-lg p-3"></div>

        <form id="quickAddStudentForm" onsubmit="submitQuickAddStudent(event)" class="space-y-4">
            <div>
                <label for="qa_nis" class="form-label">NIS</label>
                <input id="qa_nis" type="text" class="form-input" placeholder="Contoh: 12309901" required>
            </div>
            <div>
                <label for="qa_nama" class="form-label">Nama Lengkap</label>
                <input id="qa_nama" type="text" class="form-input" placeholder="Nama lengkap siswa" required>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="qa_jk" class="form-label">Jenis Kelamin</label>
                    <select id="qa_jk" class="form-input" required>
                        <option value="L">Laki-laki (L)</option>
                        <option value="P">Perempuan (P)</option>
                    </select>
                </div>
                <div>
                    <label for="qa_rombel" class="form-label">Rombel</label>
                    <select id="qa_rombel" class="form-input" required>
                        <option value="">Pilih rombel</option>
                        @foreach($rombels as $rom)
                            <option value="{{ $rom->id }}">{{ $rom->nama }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <label for="qa_rayon" class="form-label">Rayon</label>
                <select id="qa_rayon" class="form-input" required>
                    <option value="">Pilih rayon</option>
                    @foreach($rayons as $r)
                        <option value="{{ $r->id }}">{{ $r->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex justify-end gap-3 pt-3 border-t border-slate-200">
                <button type="button" onclick="closeWoModal('modalQuickAddStudent')" class="btn-secondary">Batal</button>
                <button type="submit" id="qaSubmitBtn" class="btn-primary">Simpan &amp; Pilih</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal: Zoom Foto Bukti --}}
<div id="modalPhotoZoom" role="dialog" aria-modal="true" aria-labelledby="modalPhotoZoomTitle" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="absolute inset-0 bg-slate-900/60" onclick="closeWoModal('modalPhotoZoom')"></div>
    <div class="relative bg-white border border-slate-200 rounded-xl max-w-2xl w-full p-4 space-y-3">
        <div class="flex items-center justify-between border-b border-slate-200 pb-2">
            <h2 id="modalPhotoZoomTitle" class="font-bold text-sm text-slate-900">Foto Bukti Pelanggaran</h2>
            <button type="button" onclick="closeWoModal('modalPhotoZoom')" aria-label="Tutup foto bukti" class="min-w-[44px] min-h-[44px] flex items-center justify-center text-slate-500 hover:text-slate-900">
                <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <img id="photoZoomImg" src="" alt="Foto bukti pelanggaran ukuran penuh" width="640" height="480" class="w-full max-h-[75vh] object-contain rounded-lg bg-slate-50">
    </div>
</div>

{{-- Modal: Tindak Lanjut Pembinaan (Mode Kesiswaan) --}}
<div id="modalFollowUp" role="dialog" aria-modal="true" aria-labelledby="modalFollowUpTitle" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="absolute inset-0 bg-slate-900/40" onclick="closeWoModal('modalFollowUp')"></div>
    <div class="relative bg-white border border-slate-200 rounded-xl w-full max-w-md p-6 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-200 pb-3">
            <h2 id="modalFollowUpTitle" class="font-bold text-base text-slate-900">Tindak Lanjut Pembinaan</h2>
            <button type="button" onclick="closeWoModal('modalFollowUp')" aria-label="Tutup modal tindak lanjut" class="min-w-[44px] min-h-[44px] flex items-center justify-center text-slate-500 hover:text-slate-900">
                <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form id="followUpForm" method="POST" action="" class="space-y-4">
            @csrf
            @method('PATCH')
            <p id="followUpStudentName" class="text-sm font-semibold text-[#00175c]">-</p>
            <div>
                <label for="fu_status" class="form-label">Status Pembinaan</label>
                <select id="fu_status" name="status" class="form-input" required>
                    <option value="Menunggu">Menunggu</option>
                    <option value="Dalam Pembinaan">Dalam Pembinaan</option>
                    <option value="Selesai">Selesai</option>
                </select>
            </div>
            <div>
                <label for="fu_catatan" class="form-label">Catatan Kesiswaan / Pembimbing Siswa</label>
                <textarea id="fu_catatan" name="catatan_kesiswaan" rows="3" class="form-input" placeholder="Tulis hasil pembinaan atau tindak lanjut..."></textarea>
            </div>
            <div class="flex justify-end gap-3 pt-3 border-t border-slate-200">
                <button type="button" onclick="closeWoModal('modalFollowUp')" class="btn-secondary">Batal</button>
                <button type="submit" class="btn-primary">Simpan Status</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal: Ekspor Periode / Kustom Excel --}}
<div id="modalCustomExport" role="dialog" aria-modal="true" aria-labelledby="modalCustomExportTitle" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 overflow-y-auto">
    <div class="absolute inset-0 bg-slate-900/40" onclick="closeWoModal('modalCustomExport')"></div>
    <div class="relative bg-white border border-slate-200 rounded-xl w-full max-w-lg p-6 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-200 pb-3">
            <h2 id="modalCustomExportTitle" class="font-bold text-base text-slate-900">Ekspor Rekap Excel (.xlsx)</h2>
            <button type="button" onclick="closeWoModal('modalCustomExport')" aria-label="Tutup modal ekspor" class="min-w-[44px] min-h-[44px] flex items-center justify-center text-slate-500 hover:text-slate-900">
                <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form method="GET" action="{{ route('pelanggaran.export-excel') }}" class="space-y-4">
            <div>
                <label for="exp_periode" class="form-label">Rentang Waktu</label>
                <select id="exp_periode" name="periode" class="form-input" onchange="toggleCustomDateRange(this.value)">
                    <option value="hari_ini">Hari Ini</option>
                    <option value="kemarin">Kemarin</option>
                    <option value="7_hari">7 Hari Terakhir</option>
                    <option value="bulan_ini">Bulan Ini</option>
                    <option value="kustom">Kustom Tanggal</option>
                    <option value="semua">Semua Data</option>
                </select>
            </div>

            <div id="customDateRangeBox" class="hidden grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="exp_mulai" class="form-label">Tanggal Mulai</label>
                    <input id="exp_mulai" type="date" name="tanggal_mulai" class="form-input">
                </div>
                <div>
                    <label for="exp_selesai" class="form-label">Tanggal Selesai</label>
                    <input id="exp_selesai" type="date" name="tanggal_selesai" class="form-input">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label for="exp_rayon" class="form-label">Rayon</label>
                    <select id="exp_rayon" name="rayon" class="form-input">
                        <option value="">Semua Rayon</option>
                        @foreach($rayons as $r)
                            <option value="{{ $r->nama }}">{{ $r->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="exp_kategori" class="form-label">Kategori</label>
                    <select id="exp_kategori" name="kategori" class="form-input">
                        <option value="">Semua Kategori</option>
                        @foreach(array_keys($categories) as $cat)
                            <option value="{{ $cat }}">{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="exp_status" class="form-label">Status</label>
                    <select id="exp_status" name="status" class="form-input">
                        <option value="">Semua Status</option>
                        <option value="Menunggu">Menunggu</option>
                        <option value="Dalam Pembinaan">Dalam Pembinaan</option>
                        <option value="Selesai">Selesai</option>
                    </select>
                </div>
            </div>

            <label for="exp_include_summary" class="flex items-center gap-3 min-h-[44px]">
                <input id="exp_include_summary" type="checkbox" name="include_summary" value="1" checked class="w-4 h-4 accent-[#00175c]">
                <span class="text-sm text-slate-700">Sertakan Sheet 2 (Ringkasan &amp; Statistik Rayon)</span>
            </label>

            <div class="flex justify-end gap-3 pt-3 border-t border-slate-200">
                <button type="button" onclick="closeWoModal('modalCustomExport')" class="btn-secondary">Batal</button>
                <button type="submit" class="btn-primary">Unduh Excel (.xlsx)</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal: Tambah Siswa Manual (Sub-tab Siswa) --}}
<div id="modalAddStudent" role="dialog" aria-modal="true" aria-labelledby="modalAddStudentTitle" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="absolute inset-0 bg-slate-900/40" onclick="closeWoModal('modalAddStudent')"></div>
    <div class="relative bg-white border border-slate-200 rounded-xl w-full max-w-md p-6 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-200 pb-3">
            <h2 id="modalAddStudentTitle" class="font-bold text-base text-slate-900">Tambah Data Siswa</h2>
            <button type="button" onclick="closeWoModal('modalAddStudent')" aria-label="Tutup modal tambah siswa" class="min-w-[44px] min-h-[44px] flex items-center justify-center text-slate-500 hover:text-slate-900">
                <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form method="POST" action="{{ route('pelanggaran.students.store') }}" class="space-y-4">
            @csrf
            <div>
                <label for="st_nis" class="form-label">NIS</label>
                <input id="st_nis" type="text" name="nis" class="form-input" required>
            </div>
            <div>
                <label for="st_nama" class="form-label">Nama Lengkap</label>
                <input id="st_nama" type="text" name="nama" class="form-input" required>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="st_jk" class="form-label">Jenis Kelamin</label>
                    <select id="st_jk" name="jk" class="form-input" required>
                        <option value="L">Laki-laki (L)</option>
                        <option value="P">Perempuan (P)</option>
                    </select>
                </div>
                <div>
                    <label for="st_rombel" class="form-label">Rombel</label>
                    <select id="st_rombel" name="rombel_id" class="form-input" required>
                        <option value="">Pilih rombel</option>
                        @foreach($rombels as $rom)
                            <option value="{{ $rom->id }}">{{ $rom->nama }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <label for="st_rayon" class="form-label">Rayon</label>
                <select id="st_rayon" name="rayon_id" class="form-input" required>
                    <option value="">Pilih rayon</option>
                    @foreach($rayons as $r)
                        <option value="{{ $r->id }}">{{ $r->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex justify-end gap-3 pt-3 border-t border-slate-200">
                <button type="button" onclick="closeWoModal('modalAddStudent')" class="btn-secondary">Batal</button>
                <button type="submit" class="btn-primary">Simpan Siswa</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal: Import CSV Siswa --}}
<div id="modalImportCsv" role="dialog" aria-modal="true" aria-labelledby="modalImportCsvTitle" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="absolute inset-0 bg-slate-900/40" onclick="closeWoModal('modalImportCsv')"></div>
    <div class="relative bg-white border border-slate-200 rounded-xl w-full max-w-md p-6 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-200 pb-3">
            <h2 id="modalImportCsvTitle" class="font-bold text-base text-slate-900">Import Massal Siswa (CSV)</h2>
            <button type="button" onclick="closeWoModal('modalImportCsv')" aria-label="Tutup modal import CSV" class="min-w-[44px] min-h-[44px] flex items-center justify-center text-slate-500 hover:text-slate-900">
                <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form method="POST" action="{{ route('pelanggaran.students.import-csv') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <div>
                <label for="csv_students_file" class="form-label">Pilih File CSV</label>
                <input id="csv_students_file" type="file" name="csv_file" accept=".csv,text/csv" class="form-input" required>
            </div>
            <p class="text-xs text-slate-600">
                Urutan kolom wajib: <code>NIS, Nama, JK, Rombel, Rayon</code>. Gunakan tombol Template CSV jika belum memiliki formatnya.
            </p>
            <div class="flex justify-end gap-3 pt-3 border-t border-slate-200">
                <button type="button" onclick="closeWoModal('modalImportCsv')" class="btn-secondary">Batal</button>
                <button type="submit" class="btn-primary">Unggah &amp; Impor</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal: Edit Kontak Rayon PS --}}
<div id="modalEditRayon" role="dialog" aria-modal="true" aria-labelledby="modalEditRayonTitle" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="absolute inset-0 bg-slate-900/40" onclick="closeWoModal('modalEditRayon')"></div>
    <div class="relative bg-white border border-slate-200 rounded-xl w-full max-w-md p-6 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-200 pb-3">
            <h2 id="modalEditRayonTitle" class="font-bold text-base text-slate-900">Edit Pembimbing Siswa (PS)</h2>
            <button type="button" onclick="closeWoModal('modalEditRayon')" aria-label="Tutup modal edit rayon" class="min-w-[44px] min-h-[44px] flex items-center justify-center text-slate-500 hover:text-slate-900">
                <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form id="editRayonForm" method="POST" action="" class="space-y-4">
            @csrf
            @method('PUT')
            <p id="editRayonName" class="text-sm font-semibold text-[#00175c]">-</p>
            <div>
                <label for="er_ps" class="form-label">Nama Pembimbing Siswa (PS)</label>
                <input id="er_ps" type="text" name="pembimbing_siswa" class="form-input" required>
            </div>
            <div>
                <label for="er_wa" class="form-label">Nomor WhatsApp PS (awalan 62)</label>
                <input id="er_wa" type="text" name="no_wa_pembimbing" class="form-input" placeholder="62812xxxxxxxx" required>
            </div>
            <div class="flex justify-end gap-3 pt-3 border-t border-slate-200">
                <button type="button" onclick="closeWoModal('modalEditRayon')" class="btn-secondary">Batal</button>
                <button type="submit" class="btn-primary">Simpan Kontak</button>
            </div>
        </form>
    </div>
</div>
