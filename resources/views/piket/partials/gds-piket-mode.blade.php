<div class="space-y-8">
    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-4">
        <div class="flex items-center gap-2" role="tablist" aria-label="Sub-tab Piket OSIS">
            <button type="button"
                    id="tabBtnPiketInput"
                    role="tab"
                    aria-selected="true"
                    onclick="switchPiketSubtab('input')"
                    class="min-h-[44px] px-4 rounded-lg text-sm font-semibold bg-[#00175c] text-white">
                Catat Pelanggaran
            </button>
            <button type="button"
                    id="tabBtnPiketHistory"
                    role="tab"
                    aria-selected="false"
                    onclick="switchPiketSubtab('history')"
                    class="min-h-[44px] px-4 rounded-lg text-sm font-semibold border border-slate-200 bg-white text-slate-700 hover:bg-slate-50">
                Riwayat Hari Ini ({{ $todayHistory->count() }})
            </button>
        </div>

        <div class="flex items-center gap-3 text-sm">
            <span class="text-slate-600 font-medium">Waktu Gerbang:</span>
            <span id="gdsLiveClock" class="font-bold text-[#00175c] tabular-nums">--:--:-- WIB</span>
        </div>
    </div>

    <div id="piketPanelInput">
        <form method="POST" action="{{ route('pelanggaran.store') }}" enctype="multipart/form-data" id="gdsPiketForm" class="space-y-8">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="petugas_osis" class="form-label">Petugas OSIS Piket</label>
                    <input id="petugas_osis"
                           type="text"
                           name="petugas_osis"
                           class="form-input"
                           value="{{ old('petugas_osis', Auth::user()->name) }}"
                           placeholder="Nama petugas piket"
                           required>
                </div>

                <div class="relative">
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="studentSearchInput" class="form-label mb-0">Cari Siswa (Nama atau NIS)</label>
                        <button type="button"
                                onclick="openWoModal('modalQuickAddStudent')"
                                class="text-xs font-semibold text-[#00175c] hover:underline min-h-[28px] px-1">
                            + Tambah Siswa Cepat
                        </button>
                    </div>
                    <input id="studentSearchInput"
                           type="text"
                           class="form-input"
                           placeholder="Ketik nama atau NIS siswa..."
                           autocomplete="off">
                    <div id="studentAutocompleteList"
                         class="hidden absolute left-0 right-0 mt-1 bg-white border border-slate-200 rounded-lg z-30 max-h-64 overflow-y-auto divide-y divide-slate-100">
                    </div>
                </div>
            </div>

            <input type="hidden" name="murid_id" id="selected_student_id" value="{{ old('murid_id') }}">
            <input type="hidden" name="nis" id="selected_nis" value="{{ old('nis') }}">
            <input type="hidden" name="nama_siswa" id="selected_nama_siswa" value="{{ old('nama_siswa') }}">
            <input type="hidden" name="rombel_id" id="selected_rombel" value="{{ old('rombel_id') }}">
            <input type="hidden" name="rayon_id" id="selected_rayon" value="{{ old('rayon_id') }}">

            <div id="selectedStudentCard" class="hidden border border-slate-200 rounded-lg p-4 bg-slate-50/70">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="flex items-center gap-3.5">
                        <div id="selectedStudentInitials"
                             class="w-11 h-11 rounded-full bg-[#00175c] text-white font-bold text-sm flex items-center justify-center shrink-0">
                            --
                        </div>
                        <div>
                            <p id="selectedStudentName" class="text-base font-bold text-slate-900">-</p>
                            <p id="selectedStudentMeta" class="text-xs text-slate-600 mt-0.5">-</p>
                        </div>
                    </div>
                    <button type="button" onclick="clearSelectedStudent()" class="btn-secondary shrink-0">
                        Ganti Siswa
                    </button>
                </div>
            </div>

            <div id="manualStudentFallback" class="grid grid-cols-1 sm:grid-cols-3 gap-4 border border-dashed border-slate-300 rounded-lg p-4">
                <div>
                    <label for="manual_nama_siswa" class="form-label">Nama Siswa (jika manual)</label>
                    <input id="manual_nama_siswa" type="text" class="form-input" placeholder="Nama lengkap siswa" oninput="syncManualStudent()">
                </div>
                <div>
                    <label for="manual_rombel" class="form-label">Rombel / Kelas</label>
                    <select id="manual_rombel" class="form-input" onchange="syncManualStudent()">
                        <option value="">Pilih rombel</option>
                        @foreach($rombels as $rom)
                            <option value="{{ $rom->id }}">{{ $rom->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="manual_rayon" class="form-label">Rayon</label>
                    <select id="manual_rayon" class="form-input" onchange="syncManualStudent()">
                        <option value="">Pilih rayon</option>
                        @foreach($rayons as $rayon)
                            <option value="{{ $rayon->id }}">{{ $rayon->nama }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="space-y-6">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Jenis Pelanggaran (Bisa Multi-Pilih)</h2>
                    <p class="text-xs text-slate-600 mt-1">Pilih satu atau lebih pelanggaran dari 4 kategori berikut.</p>
                </div>

                @foreach($categories as $categoryName => $items)
                    <div class="border border-slate-200 rounded-lg p-4 space-y-3">
                        <h3 class="text-sm font-bold text-[#00175c]">{{ $categoryName }}</h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                            @foreach($items as $item)
                                @php
                                    $itemId = 'viol_' . \Illuminate\Support\Str::slug($item, '_');
                                @endphp
                                <label for="{{ $itemId }}" class="flex items-center gap-3 min-h-[44px] px-3 py-2 border border-slate-200 rounded-lg hover:bg-slate-50">
                                    <input id="{{ $itemId }}"
                                           type="checkbox"
                                           name="jenis_pelanggaran[]"
                                           value="{{ $item }}"
                                           class="w-4 h-4 accent-[#00175c] shrink-0 violation-checkbox"
                                           @if($item === 'Terlambat Masuk Gerbang') onchange="toggleLateMinutesBox(this.checked)" @endif>
                                    <span class="text-sm text-slate-800">{{ $item }}</span>
                                </label>
                            @endforeach
                        </div>

                        @if($categoryName === 'Keterlambatan')
                            <div id="lateMinutesBox" class="hidden mt-3 pt-3 border-t border-slate-200 space-y-3">
                                <label for="menit_keterlambatan" class="form-label">Menit Keterlambatan (Standar masuk: {{ $jamMasuk }} WIB)</label>
                                <div class="flex flex-wrap items-center gap-2">
                                    <button type="button" onclick="adjustLateMinutes(-5)" class="btn-secondary min-w-[44px] px-3">-5</button>
                                    <input id="menit_keterlambatan"
                                           type="number"
                                           name="menit_keterlambatan"
                                           min="0"
                                           max="600"
                                           value="{{ old('menit_keterlambatan', 10) }}"
                                           class="form-input w-24 text-center font-bold">
                                    <button type="button" onclick="adjustLateMinutes(5)" class="btn-secondary min-w-[44px] px-3">+5</button>
                                    <span class="text-xs text-slate-500 mx-1">Cepat:</span>
                                    @foreach([5, 10, 15, 30, 45] as $preset)
                                        <button type="button" onclick="setLateMinutes({{ $preset }})" class="btn-secondary px-3 text-xs">+{{ $preset }} mnt</button>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="piket_keterangan" class="form-label">Catatan Tambahan Piket OSIS (Opsional)</label>
                    <textarea id="piket_keterangan"
                              name="keterangan_tambahan"
                              rows="4"
                              class="form-input"
                              placeholder="Contoh: Janji potong rambut besok, name tag tertinggal di rumah">{{ old('keterangan_tambahan') }}</textarea>
                </div>

                <div class="space-y-3">
                    <span class="form-label">Foto Bukti Fisik (Opsional)</span>
                    <div class="flex flex-wrap gap-2.5">
                        <label for="foto_file_input" class="btn-secondary">
                            Kamera HP / Pilih Foto
                        </label>
                        <input id="foto_file_input"
                               type="file"
                               name="foto_file"
                               accept="image/*"
                               capture="environment"
                               class="sr-only"
                               onchange="previewFilePhoto(this)">

                        <button type="button" onclick="startWebcam()" class="btn-secondary">
                            Buka Webcam Laptop
                        </button>
                    </div>

                    <input type="hidden" name="foto_base64" id="foto_base64_input">

                    <div id="webcamBox" class="hidden border border-slate-200 rounded-lg p-3 space-y-3">
                        <video id="webcamVideo" autoplay playsinline class="w-full max-h-56 bg-slate-900 rounded-lg object-cover"></video>
                        <div class="flex items-center gap-2">
                            <button type="button" onclick="captureWebcam()" class="btn-primary">Jepret Foto</button>
                            <button type="button" onclick="stopWebcam()" class="btn-secondary">Tutup Webcam</button>
                        </div>
                        <canvas id="webcamCanvas" class="hidden"></canvas>
                    </div>

                    <div id="photoPreviewBox" class="hidden border border-slate-200 rounded-lg p-3 space-y-2">
                        <img id="photoPreviewImg" src="" alt="Pratinjau foto bukti pelanggaran" width="320" height="200" class="max-h-48 rounded-lg object-contain border border-slate-100">
                        <div>
                            <button type="button" onclick="clearPhotoEvidence()" class="text-xs font-semibold text-red-600 hover:underline min-h-[36px]">
                                Hapus Foto Bukti
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-200 flex justify-end">
                <button type="submit" class="btn-primary w-full sm:w-auto">Simpan Catatan Pelanggaran</button>
            </div>
        </form>
    </div>

    <div id="piketPanelHistory" class="hidden space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-base font-bold text-slate-900">Riwayat Input Hari Ini ({{ \Carbon\Carbon::today()->format('d M Y') }})</h2>
            <span class="text-xs text-slate-500">{{ $todayHistory->count() }} catatan</span>
        </div>

        @if($todayHistory->count() > 0)
            <div class="overflow-x-auto border-t border-slate-200">
                <table id="pelanggaranTable" class="w-full text-sm text-left">
                    <thead>
                        <tr class="border-b border-slate-200 text-slate-600 text-xs font-semibold">
                            <th class="py-3 pr-4">Waktu</th>
                            <th class="py-3 px-4">Siswa</th>
                            <th class="py-3 px-4">Rombel / Rayon</th>
                            <th class="py-3 px-4">Pelanggaran</th>
                            <th class="py-3 px-4">Bukti</th>
                            <th class="py-3 pl-4">Petugas OSIS</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($todayHistory as $item)
                            <tr>
                                <td class="py-3 pr-4 text-slate-500 tabular-nums">{{ $item->jam ? substr($item->jam, 0, 5) : '-' }}</td>
                                <td class="py-3 px-4">
                                    <p class="font-semibold text-slate-900">{{ $item->murid?->nama ?? '-' }}</p>
                                    @if($item->murid?->nis)
                                        <p class="text-xs text-slate-500">NIS {{ $item->murid->nis }}</p>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-slate-600">
                                    <p>{{ $item->murid?->rombel?->nama ?? '-' }}</p>
                                    @if($item->murid?->rayon)
                                        <p class="text-xs text-slate-500">{{ $item->murid->rayon->nama }}</p>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-slate-800">
                                    <p>{{ $item->jenis_pelanggaran }}</p>
                                    @if($item->menit_keterlambatan > 0)
                                        <p class="text-xs font-semibold text-amber-700">Terlambat {{ $item->menit_keterlambatan }} menit</p>
                                    @endif
                                </td>
                                <td class="py-3 px-4">
                                    @if($item->foto_bukti)
                                        <button type="button"
                                                onclick="openPhotoZoom('{{ route('pelanggaran.bukti', $item->foto_bukti) }}', '{{ addslashes($item->murid?->nama ?? 'Siswa') }}')"
                                                class="text-xs font-semibold text-[#00175c] hover:underline min-h-[44px] inline-flex items-center">
                                            Lihat Foto
                                        </button>
                                    @else
                                        <span class="text-xs text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="py-3 pl-4 text-slate-600">{{ $item->dicatatOleh?->name ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="py-12 text-center border-t border-slate-200 space-y-2">
                <p class="text-sm text-slate-600">Belum ada pelanggaran tercatat hari ini.</p>
                <button type="button" onclick="switchPiketSubtab('input')" class="btn-primary">Mulai Catat Pelanggaran</button>
            </div>
        @endif

        <div class="pt-4 border-t border-slate-200 space-y-2">
            <h3 class="text-sm font-semibold text-slate-900">Sebaran Tingkat Pelanggaran</h3>
            <div class="h-40">
                <canvas id="pelanggaranSeverityChart"></canvas>
            </div>
        </div>
    </div>
</div>
