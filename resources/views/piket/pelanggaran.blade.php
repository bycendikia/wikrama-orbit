@extends('layouts.app')
@section('title', 'GDS SMK Wikrama Bogor')

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">

    <div class="flex border-b border-slate-200 gap-2 overflow-x-auto">
        <a href="/piket" class="inline-flex items-center min-h-[44px] px-4 border-b-2 border-transparent text-slate-600 hover:text-slate-900 font-medium text-sm shrink-0">Jadwal GDS</a>
        <a href="/piket/absensi" class="inline-flex items-center min-h-[44px] px-4 border-b-2 border-transparent text-slate-600 hover:text-slate-900 font-medium text-sm shrink-0">Absensi GDS</a>
        <a href="/piket/pelanggaran" class="inline-flex items-center min-h-[44px] px-4 border-b-2 border-[#00175c] text-[#00175c] font-semibold text-sm shrink-0">Pelanggaran Siswa</a>
    </div>

    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Gerakan Disiplin Sekolah (GDS)</h1>
            <p class="text-sm text-slate-600 mt-1">Pencatatan gerbang Piket OSIS dan monitoring tindak lanjut Kesiswaan.</p>
        </div>

        <div class="inline-flex rounded-lg border border-slate-200 p-1 bg-slate-50 self-start md:self-auto" role="navigation" aria-label="Pemilih Mode GDS">
            <a href="{{ route('pelanggaran.index', ['mode' => 'piket']) }}"
               class="min-h-[44px] px-4 inline-flex items-center rounded-md text-sm font-semibold {{ $mode === 'piket' ? 'bg-[#00175c] text-white' : 'text-slate-700 hover:text-slate-900' }}">
                Mode Piket OSIS
            </a>
            <a href="{{ route('pelanggaran.index', ['mode' => 'kesiswaan']) }}"
               class="min-h-[44px] px-4 inline-flex items-center rounded-md text-sm font-semibold {{ $mode === 'kesiswaan' ? 'bg-[#00175c] text-white' : 'text-slate-700 hover:text-slate-900' }}">
                Mode Kesiswaan
            </a>
        </div>
    </div>

    @if($mode === 'piket')
        @include('piket.partials.gds-piket-mode')
    @else
        @include('piket.partials.gds-kesiswaan-mode')
    @endif

</div>

@include('piket.partials.gds-modals')
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    let webcamStream = null;
    let searchTimeout = null;

    document.addEventListener('DOMContentLoaded', function () {
        const sevCtx = document.getElementById('pelanggaranSeverityChart');
        if (sevCtx && typeof Chart !== 'undefined') {
            new Chart(sevCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Ringan', 'Sedang', 'Berat'],
                    datasets: [{
                        data: [
                            {{ (int) ($chartSeverity['ringan'] ?? 0) }},
                            {{ (int) ($chartSeverity['sedang'] ?? 0) }},
                            {{ (int) ($chartSeverity['berat'] ?? 0) }}
                        ],
                        backgroundColor: ['#facc15', '#fb923c', '#ef4444']
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'right' } }
                }
            });
        }
    });

    // Live WIB Clock
    function updateGdsClock() {
        const el = document.getElementById('gdsLiveClock');
        if (!el) return;
        const now = new Date();
        const wib = new Intl.DateTimeFormat('id-ID', {
            timeZone: 'Asia/Jakarta',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: false
        }).format(now);
        el.textContent = wib.replace(/\./g, ':') + ' WIB';
    }
    setInterval(updateGdsClock, 1000);
    updateGdsClock();

    // Piket OSIS sub-tabs
    function switchPiketSubtab(tab) {
        const inputPanel = document.getElementById('piketPanelInput');
        const historyPanel = document.getElementById('piketPanelHistory');
        const btnInput = document.getElementById('tabBtnPiketInput');
        const btnHistory = document.getElementById('tabBtnPiketHistory');
        if (!inputPanel || !historyPanel) return;

        const isInput = tab === 'input';
        inputPanel.classList.toggle('hidden', !isInput);
        historyPanel.classList.toggle('hidden', isInput);

        btnInput.className = isInput
            ? 'min-h-[44px] px-4 rounded-lg text-sm font-semibold bg-[#00175c] text-white'
            : 'min-h-[44px] px-4 rounded-lg text-sm font-semibold border border-slate-200 bg-white text-slate-700 hover:bg-slate-50';
        btnHistory.className = !isInput
            ? 'min-h-[44px] px-4 rounded-lg text-sm font-semibold bg-[#00175c] text-white'
            : 'min-h-[44px] px-4 rounded-lg text-sm font-semibold border border-slate-200 bg-white text-slate-700 hover:bg-slate-50';
    }

    // Student Autocomplete
    const searchInput = document.getElementById('studentSearchInput');
    const autocompleteList = document.getElementById('studentAutocompleteList');

    if (searchInput && autocompleteList) {
        searchInput.addEventListener('input', function () {
            const q = this.value.trim();
            clearTimeout(searchTimeout);
            if (q.length < 2) {
                autocompleteList.classList.add('hidden');
                autocompleteList.innerHTML = '';
                return;
            }
            searchTimeout = setTimeout(async () => {
                try {
                    const res = await fetch(`{{ route('pelanggaran.students.search') }}?q=${encodeURIComponent(q)}`);
                    const students = await res.json();
                    if (!Array.isArray(students) || students.length === 0) {
                        autocompleteList.innerHTML = '<div class="px-4 py-3 text-xs text-slate-500">Siswa tidak ditemukan. Gunakan tombol + Tambah Siswa Cepat.</div>';
                    } else {
                        autocompleteList.innerHTML = students.map(s => `
                            <button type="button"
                                    onclick='selectStudent(${JSON.stringify(s)})'
                                    class="w-full text-left px-4 py-3 hover:bg-slate-50 flex items-center justify-between gap-2 min-h-[44px]">
                                <span>
                                    <span class="block text-sm font-semibold text-slate-900">${escapeHtml(s.nama)}</span>
                                    <span class="block text-xs text-slate-500">NIS ${escapeHtml(s.nis)} &bull; ${escapeHtml(s.rombel)}</span>
                                </span>
                                <span class="text-xs font-semibold text-[#00175c] shrink-0">${escapeHtml(s.rayon_nama)}</span>
                            </button>
                        `).join('');
                    }
                    autocompleteList.classList.remove('hidden');
                } catch (e) {
                    autocompleteList.classList.add('hidden');
                }
            }, 220);
        });

        document.addEventListener('click', function (e) {
            if (!searchInput.contains(e.target) && !autocompleteList.contains(e.target)) {
                autocompleteList.classList.add('hidden');
            }
        });
    }

    function escapeHtml(str) {
        return String(str ?? '').replace(/[&<>"']/g, m => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[m]));
    }

    function selectStudent(s) {
        document.getElementById('selected_student_id').value = s.id || '';
        document.getElementById('selected_nis').value = s.nis || '';
        document.getElementById('selected_nama_siswa').value = s.nama || '';
        document.getElementById('selected_rombel').value = s.rombel_id || '';
        document.getElementById('selected_rayon').value = s.rayon_id || '';

        const initials = (s.nama || '--').split(' ').slice(0, 2).map(w => w[0]?.toUpperCase() || '').join('');
        document.getElementById('selectedStudentInitials').textContent = initials || '--';
        document.getElementById('selectedStudentName').textContent = s.nama;
        document.getElementById('selectedStudentMeta').textContent = `NIS ${s.nis} | ${s.rombel} | Rayon ${s.rayon_nama}`;

        document.getElementById('selectedStudentCard').classList.remove('hidden');
        document.getElementById('manualStudentFallback').classList.add('hidden');
        if (autocompleteList) autocompleteList.classList.add('hidden');
        if (searchInput) searchInput.value = s.nama;
    }

    function clearSelectedStudent() {
        document.getElementById('selected_student_id').value = '';
        document.getElementById('selected_nis').value = '';
        document.getElementById('selected_nama_siswa').value = '';
        document.getElementById('selected_rombel').value = '';
        document.getElementById('selected_rayon').value = '';
        document.getElementById('selectedStudentCard').classList.add('hidden');
        document.getElementById('manualStudentFallback').classList.remove('hidden');
        if (searchInput) {
            searchInput.value = '';
            searchInput.focus();
        }
    }

    function syncManualStudent() {
        if (document.getElementById('selected_student_id').value) return;
        document.getElementById('selected_nama_siswa').value = document.getElementById('manual_nama_siswa').value;
        document.getElementById('selected_rombel').value = document.getElementById('manual_rombel').value;
        document.getElementById('selected_rayon').value = document.getElementById('manual_rayon').value;
    }

    async function submitQuickAddStudent(e) {
        e.preventDefault();
        const errEl = document.getElementById('quickAddError');
        const btn = document.getElementById('qaSubmitBtn');
        errEl.classList.add('hidden');
        btn.disabled = true;

        try {
            const res = await fetch(`{{ route('pelanggaran.students.quick-add') }}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({
                    nis: document.getElementById('qa_nis').value,
                    nama: document.getElementById('qa_nama').value,
                    jk: document.getElementById('qa_jk').value,
                    rombel_id: document.getElementById('qa_rombel').value,
                    rayon_id: document.getElementById('qa_rayon').value,
                })
            });
            const data = await res.json();
            if (!res.ok) {
                const msg = data.message || 'Gagal menambahkan siswa. Periksa NIS atau isian lain.';
                errEl.textContent = msg;
                errEl.classList.remove('hidden');
            } else {
                selectStudent(data.student);
                document.getElementById('quickAddStudentForm').reset();
                closeWoModal('modalQuickAddStudent');
            }
        } catch (err) {
            errEl.textContent = 'Terjadi kesalahan jaringan.';
            errEl.classList.remove('hidden');
        } finally {
            btn.disabled = false;
        }
    }

    // Late minutes stepper
    function toggleLateMinutesBox(checked) {
        const box = document.getElementById('lateMinutesBox');
        if (box) box.classList.toggle('hidden', !checked);
    }

    function adjustLateMinutes(delta) {
        const input = document.getElementById('menit_keterlambatan');
        if (!input) return;
        const val = Math.max(0, (parseInt(input.value || '0', 10) || 0) + delta);
        input.value = val;
    }

    function setLateMinutes(val) {
        const input = document.getElementById('menit_keterlambatan');
        if (input) input.value = val;
    }

    // Photo Evidence (Mobile Camera + Laptop Webcam)
    function previewFilePhoto(input) {
        if (!input.files || !input.files[0]) return;
        stopWebcam();
        document.getElementById('foto_base64_input').value = '';
        const reader = new FileReader();
        reader.onload = function (e) {
            document.getElementById('photoPreviewImg').src = e.target.result;
            document.getElementById('photoPreviewBox').classList.remove('hidden');
        };
        reader.readAsDataURL(input.files[0]);
    }

    async function startWebcam() {
        const box = document.getElementById('webcamBox');
        const video = document.getElementById('webcamVideo');
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            alert('Browser tidak mendukung akses webcam.');
            return;
        }
        try {
            webcamStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
            video.srcObject = webcamStream;
            box.classList.remove('hidden');
        } catch (e) {
            alert('Tidak dapat mengakses kamera/webcam. Pastikan izin kamera aktif.');
        }
    }

    function captureWebcam() {
        const video = document.getElementById('webcamVideo');
        const canvas = document.getElementById('webcamCanvas');
        if (!video.videoWidth) return;
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        canvas.getContext('2d').drawImage(video, 0, 0);
        const dataUrl = canvas.toDataURL('image/jpeg', 0.85);
        document.getElementById('foto_base64_input').value = dataUrl;
        document.getElementById('foto_file_input').value = '';
        document.getElementById('photoPreviewImg').src = dataUrl;
        document.getElementById('photoPreviewBox').classList.remove('hidden');
        stopWebcam();
    }

    function stopWebcam() {
        if (webcamStream) {
            webcamStream.getTracks().forEach(t => t.stop());
            webcamStream = null;
        }
        document.getElementById('webcamBox')?.classList.add('hidden');
    }

    function clearPhotoEvidence() {
        document.getElementById('foto_file_input').value = '';
        document.getElementById('foto_base64_input').value = '';
        document.getElementById('photoPreviewImg').src = '';
        document.getElementById('photoPreviewBox').classList.add('hidden');
    }

    // Kesiswaan Modals
    function openPhotoZoom(url, studentName) {
        document.getElementById('modalPhotoZoomTitle').textContent = 'Foto Bukti: ' + studentName;
        document.getElementById('photoZoomImg').src = url;
        openWoModal('modalPhotoZoom');
    }

    function openFollowUpModal(id, name, status, catatan) {
        document.getElementById('followUpForm').action = `/piket/pelanggaran/${id}/status`;
        document.getElementById('followUpStudentName').textContent = name;
        document.getElementById('fu_status').value = status || 'Menunggu';
        document.getElementById('fu_catatan').value = catatan || '';
        openWoModal('modalFollowUp');
    }

    function openEditRayonModal(id, nama, ps, wa) {
        document.getElementById('editRayonForm').action = `/piket/pelanggaran/rayons/${id}`;
        document.getElementById('editRayonName').textContent = 'Rayon ' + nama;
        document.getElementById('er_ps').value = ps;
        document.getElementById('er_wa').value = wa;
        openWoModal('modalEditRayon');
    }

    function toggleCustomDateRange(val) {
        const box = document.getElementById('customDateRangeBox');
        if (box) box.classList.toggle('hidden', val !== 'kustom');
    }
</script>
@endpush
