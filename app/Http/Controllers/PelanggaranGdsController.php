<?php

namespace App\Http\Controllers;

use App\Exports\GdsStudentsExport;
use App\Exports\PelanggaranGdsExport;
use App\Models\GdsSetting;
use App\Models\Murid;
use App\Models\PelanggaranGds;
use App\Models\PembimbingSiswa;
use App\Models\Rayon;
use App\Models\Rombel;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Database\Seeders\GdsSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class PelanggaranGdsController extends Controller
{
    public const VIOLATION_CATEGORIES = [
        'Keterlambatan' => [
            'Terlambat Masuk Gerbang',
        ],
        'Kelengkapan Atribut Seragam' => [
            'Tanpa Name Tag',
            'Name Tag Palsu / Pinjam',
            'Tanpa Dasi Wikrama',
            'Tanpa Sabuk Wikrama',
            'Kaos Kaki Tak Sesuai',
            'Sepatu Bukan Hitam Polos',
            'Baju Seragam Dikeluarkan',
        ],
        'Kerapian Fisik' => [
            'Rambut Putra Tak Standar',
            'Jilbab Tak Sesuai Standar',
            'Kuku Panjang / Kutek',
            'Make-up / Aksesoris Berlebih',
        ],
        'Bawaan Terlarang / Pelanggaran Berat' => [
            'Rokok / Vape',
            'Senjata Tajam / Bahaya',
            'Barang Non-Pelajaran',
        ],
    ];

    private function authorizeWritePelanggaran(): void
    {
        if (!Auth::check() || !Auth::user()->canWritePelanggaranGds()) {
            abort(403, 'Hanya Sekbid 2, Sekbid 5, atau Pembina yang dapat mengakses/mencatat pelanggaran siswa.');
        }
    }

    public function index(Request $request)
    {
        $this->authorizeWritePelanggaran();
        GdsSeeder::ensureDefaults();

        $mode = in_array($request->query('mode'), ['piket', 'kesiswaan'], true)
            ? $request->query('mode')
            : 'piket';
        $kesiswaanTab = in_array($request->query('tab'), ['rekap', 'siswa', 'pengaturan'], true)
            ? $request->query('tab')
            : 'rekap';

        $today = Carbon::today('Asia/Jakarta')->toDateString();
        $todayHistory = PelanggaranGds::with(['murid.rombel.jurusan', 'murid.rayon.pembimbingSiswa', 'dicatatOleh.jabatan'])
            ->whereDate('tanggal', $today)
            ->orderBy('jam', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $rayons = Rayon::with('pembimbingSiswa')->withCount('murid')->orderBy('nama')->get();
        $rombels = Rombel::with('jurusan')->orderBy('nama')->get();
        $rayonWaMap = $rayons->keyBy('nama');
        $jamMasuk = GdsSetting::getValue('jam_masuk', '07:00');
        $isUnlocked = (bool) session('gds_kesiswaan_unlocked', false);

        $filterTanggal = $request->has('filter_tanggal') ? $request->query('filter_tanggal') : $today;
        $filterRayon = $request->query('filter_rayon', '');
        $filterKategori = $request->query('filter_kategori', '');
        $filterStatus = $request->query('filter_status', '');
        $filterSearch = trim((string) $request->query('filter_search', ''));

        $pelanggaran = PelanggaranGds::with(['murid.rombel.jurusan', 'murid.rayon.pembimbingSiswa', 'dicatatOleh.jabatan'])
            ->when($filterTanggal !== '' && $filterTanggal !== null, fn ($q) => $q->whereDate('tanggal', $filterTanggal))
            ->when($filterRayon !== '', fn ($q) => $q->whereHas('murid.rayon', fn ($sub) => $sub->where('nama', $filterRayon)))
            ->when($filterKategori !== '', fn ($q) => $q->where('kategori', 'like', '%' . $filterKategori . '%'))
            ->when($filterStatus !== '', fn ($q) => $q->where('status', $filterStatus))
            ->when($filterSearch !== '', function ($q) use ($filterSearch) {
                $s = '%' . $filterSearch . '%';
                $q->whereHas('murid', function ($sub) use ($s) {
                    $sub->where('nama', 'like', $s)
                        ->orWhere('nis', 'like', $s)
                        ->orWhereHas('rombel', fn ($r) => $r->where('nama', 'like', $s));
                });
            })
            ->orderBy('tanggal', 'desc')
            ->orderBy('jam', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $statsToday = [
            'total'     => $todayHistory->count(),
            'terlambat' => $todayHistory->filter(fn ($r) => str_contains((string) $r->kategori, 'Keterlambatan') || str_contains((string) $r->jenis_pelanggaran, 'Terlambat') || $r->menit_keterlambatan > 0)->count(),
            'atribut'   => $todayHistory->filter(fn ($r) => str_contains((string) $r->kategori, 'Atribut') || str_contains((string) $r->jenis_pelanggaran, 'Atribut'))->count(),
            'kerapian'  => $todayHistory->filter(fn ($r) => str_contains((string) $r->kategori, 'Kerapian') || str_contains((string) $r->jenis_pelanggaran, 'Rambut'))->count(),
        ];

        $studentSearch = trim((string) $request->query('student_search', ''));
        $students = Murid::with(['rombel.jurusan', 'rayon.pembimbingSiswa'])
            ->when($studentSearch !== '', function ($q) use ($studentSearch) {
                $s = '%' . $studentSearch . '%';
                $q->where('nama', 'like', $s)
                    ->orWhere('nis', 'like', $s)
                    ->orWhereHas('rombel', fn ($r) => $r->where('nama', 'like', $s))
                    ->orWhereHas('rayon', fn ($r) => $r->where('nama', 'like', $s));
            })
            ->orderBy('nama')
            ->limit(200)
            ->get();

        return view('piket.pelanggaran', [
            'mode'                 => $mode,
            'kesiswaanTab'         => $kesiswaanTab,
            'isUnlocked'           => $isUnlocked,
            'categories'           => self::VIOLATION_CATEGORIES,
            'todayHistory'         => $todayHistory,
            'pelanggaran_hari_ini' => $todayHistory->count(),
            'pelanggaran'          => $pelanggaran,
            'statsToday'           => $statsToday,
            'chartSeverity'        => [
                'ringan' => PelanggaranGds::where('tingkat_keparahan', 'ringan')->count(),
                'sedang' => PelanggaranGds::where('tingkat_keparahan', 'sedang')->count(),
                'berat'  => PelanggaranGds::where('tingkat_keparahan', 'berat')->count(),
            ],
            'rayons'               => $rayons,
            'rombels'              => $rombels,
            'rayonWaMap'           => $rayonWaMap,
            'students'             => $students,
            'studentSearch'        => $studentSearch,
            'jamMasuk'             => $jamMasuk,
            'filter_tanggal'       => $filterTanggal,
            'filter_rayon'         => $filterRayon,
            'filter_kategori'      => $filterKategori,
            'filter_status'        => $filterStatus,
            'filter_search'        => $filterSearch,
        ]);
    }

    public function searchStudents(Request $request)
    {
        $this->authorizeWritePelanggaran();
        $q = trim((string) $request->query('q', ''));
        if ($q === '') {
            return response()->json([]);
        }

        $students = Murid::with(['rombel.jurusan', 'rayon'])
            ->where('nama', 'like', '%' . $q . '%')
            ->orWhere('nis', 'like', '%' . $q . '%')
            ->orderBy('nama')
            ->limit(15)
            ->get()
            ->map(fn (Murid $m) => [
                'id'         => $m->id,
                'nis'        => $m->nis,
                'nama'       => $m->nama,
                'jk'         => $m->jk,
                'rombel_id'  => $m->rombel_id,
                'rombel'     => $m->rombel?->nama ?? '-',
                'jurusan'    => $m->rombel?->jurusan?->kode ?? '-',
                'rayon_id'   => $m->rayon_id,
                'rayon_nama' => $m->rayon?->nama ?? '-',
            ]);

        return response()->json($students);
    }

    public function quickAddStudent(Request $request)
    {
        $this->authorizeWritePelanggaran();
        $validated = $request->validate([
            'nis'       => 'required|string|max:30|unique:murid,nis',
            'nama'      => 'required|string|min:2|max:150',
            'jk'        => 'required|in:L,P',
            'rombel_id' => 'required|integer|exists:rombels,id',
            'rayon_id'  => 'required|integer|exists:rayons,id',
        ]);

        $student = Murid::create($validated);
        $student->load(['rombel.jurusan', 'rayon']);

        return response()->json([
            'status'  => 'ok',
            'student' => [
                'id'         => $student->id,
                'nis'        => $student->nis,
                'nama'       => $student->nama,
                'jk'         => $student->jk,
                'rombel_id'  => $student->rombel_id,
                'rombel'     => $student->rombel?->nama ?? '-',
                'jurusan'    => $student->rombel?->jurusan?->kode ?? '-',
                'rayon_id'   => $student->rayon_id,
                'rayon_nama' => $student->rayon?->nama ?? '-',
            ],
        ], 201);
    }

    public function store(Request $request)
    {
        $this->authorizeWritePelanggaran();
        $jenisInput = $request->input('jenis_pelanggaran');

        $request->validate([
            'murid_id'            => 'nullable|integer|exists:murid,id',
            'nama_siswa'          => 'nullable|string|min:2|max:150',
            'nis'                 => 'nullable|string|max:30',
            'rombel_id'           => 'nullable|integer|exists:rombels,id',
            'rayon_id'            => 'nullable|integer|exists:rayons,id',
            'jenis_pelanggaran'   => 'required',
            'menit_keterlambatan' => 'nullable|integer|min:0|max:600',
            'keterangan_tambahan' => 'nullable|string|max:1000',
            'tingkat_keparahan'   => 'nullable|in:ringan,sedang,berat,Ringan,Sedang,Berat',
            'foto_file'           => 'nullable|image|max:5120',
            'foto_base64'         => 'nullable|string',
        ]);

        $muridId = $request->input('murid_id');
        if (!$muridId) {
            $nama = trim((string) $request->input('nama_siswa'));
            if ($nama === '') {
                return back()->withErrors(['murid_id' => 'Pilih murid dari pencarian atau isi data murid manual.'])->withInput();
            }
            $rombelId = $request->input('rombel_id') ?: Rombel::value('id');
            $rayonId = $request->input('rayon_id') ?: Rayon::value('id');
            $nis = trim((string) $request->input('nis')) ?: ('TEMP-' . now()->format('YmdHis') . rand(10, 99));

            $murid = Murid::where('nis', $nis)->orWhere('nama', $nama)->first();
            if (!$murid) {
                $murid = Murid::create([
                    'nis'       => $nis,
                    'nama'      => $nama,
                    'jk'        => 'L',
                    'rombel_id' => $rombelId,
                    'rayon_id'  => $rayonId,
                ]);
            }
            $muridId = $murid->id;
        }

        $jenisList = is_array($jenisInput)
            ? array_values(array_filter(array_map('trim', $jenisInput)))
            : [trim((string) $jenisInput)];

        if (count($jenisList) === 0) {
            return back()->withErrors(['jenis_pelanggaran' => 'Pilih minimal satu jenis pelanggaran.'])->withInput();
        }

        $matchedCategories = [];
        foreach (self::VIOLATION_CATEGORIES as $catName => $items) {
            foreach ($jenisList as $item) {
                if (in_array($item, $items, true)) {
                    $matchedCategories[$catName] = true;
                }
            }
        }
        $kategoriString = count($matchedCategories) > 0
            ? implode(', ', array_keys($matchedCategories))
            : 'Umum';

        $severity = $request->input('tingkat_keparahan');
        if (!$severity) {
            if (isset($matchedCategories['Bawaan Terlarang / Pelanggaran Berat'])) {
                $severity = 'berat';
            } elseif (isset($matchedCategories['Kerapian Fisik']) || (int) $request->input('menit_keterlambatan', 0) > 15) {
                $severity = 'sedang';
            } else {
                $severity = 'ringan';
            }
        }

        $fotoFilename = $this->handleEvidenceUpload($request);

        $record = PelanggaranGds::create([
            'murid_id'             => (int) $muridId,
            'dicatat_oleh_user_id' => Auth::id(),
            'tanggal'              => Carbon::today('Asia/Jakarta')->toDateString(),
            'jam'                  => Carbon::now('Asia/Jakarta')->format('H:i:s'),
            'kategori'             => $kategoriString,
            'jenis_pelanggaran'    => implode(', ', $jenisList),
            'menit_keterlambatan'  => in_array('Terlambat Masuk Gerbang', $jenisList, true)
                ? (int) $request->input('menit_keterlambatan', 0)
                : 0,
            'foto_bukti'           => $fotoFilename,
            'keterangan_tambahan'  => $request->input('keterangan_tambahan'),
            'tingkat_keparahan'    => strtolower($severity),
            'status'               => 'Menunggu',
        ]);

        $record->load('murid');
        return redirect()->route('pelanggaran.index', ['mode' => 'piket'])
            ->with('success', 'Pelanggaran murid ' . ($record->murid?->nama ?? '') . ' berhasil dicatat.');
    }

    public function showBukti(string $filename)
    {
        $this->authorizeWritePelanggaran();
        $safe = basename($filename);
        $path = 'gds-bukti/' . $safe;
        if (!Storage::disk('public')->exists($path)) {
            abort(404);
        }

        return response()->file(Storage::disk('public')->path($path));
    }

    public function verifyPin(Request $request)
    {
        $this->authorizeWritePelanggaran();
        GdsSeeder::ensureDefaults();

        $request->validate(['pin' => 'required|string|max:20']);

        if (!GdsSetting::verifyPin($request->input('pin'))) {
            return redirect()->route('pelanggaran.index', ['mode' => 'kesiswaan'])
                ->with('error', 'PIN Kesiswaan tidak valid.');
        }

        session(['gds_kesiswaan_unlocked' => true]);

        return redirect()->route('pelanggaran.index', ['mode' => 'kesiswaan'])
            ->with('success', 'Akses Mode Kesiswaan berhasil dibuka.');
    }

    public function lockPin()
    {
        $this->authorizeWritePelanggaran();
        session()->forget('gds_kesiswaan_unlocked');

        return redirect()->route('pelanggaran.index', ['mode' => 'piket'])
            ->with('success', 'Panel Kesiswaan dikunci kembali.');
    }

    public function updateStatus(Request $request, $id)
    {
        $this->authorizeWritePelanggaran();
        $validated = $request->validate([
            'status'            => 'required|in:Menunggu,Dalam Pembinaan,Selesai',
            'catatan_kesiswaan' => 'nullable|string|max:1000',
        ]);

        $record = PelanggaranGds::with('murid')->findOrFail($id);
        $record->update([
            'status'            => $validated['status'],
            'catatan_kesiswaan' => $validated['catatan_kesiswaan'] ?? $record->catatan_kesiswaan,
        ]);

        return back()->with('success', 'Status pembinaan untuk ' . ($record->murid?->nama ?? 'murid') . ' diperbarui.');
    }

    public function destroy($id)
    {
        $this->authorizeWritePelanggaran();
        $record = PelanggaranGds::findOrFail($id);
        if ($record->foto_bukti) {
            Storage::disk('public')->delete('gds-bukti/' . basename($record->foto_bukti));
        }
        $record->delete();

        return back()->with('success', 'Data pelanggaran dihapus.');
    }

    public function exportExcel(Request $request)
    {
        $this->authorizeWritePelanggaran();
        $filters = $this->resolveExportFilters($request);

        return Excel::download(
            new PelanggaranGdsExport($filters),
            'rekap-pelanggaran-gds-' . now()->format('Y-m-d') . '.xlsx'
        );
    }

    public function exportPdf(Request $request)
    {
        $this->authorizeWritePelanggaran();
        $filters = $this->resolveExportFilters($request);
        $pelanggaran = $this->queryFilteredViolations($filters);

        $pdf = Pdf::loadView('piket.pelanggaran-pdf', [
            'pelanggaran'    => $pelanggaran,
            'filter_tanggal' => $filters['tanggal_mulai'] ?: null,
            'filter_rayon'   => $filters['rayon'] ?: null,
            'periode_label'  => $this->buildPeriodLabel($filters),
            'is_print_mode'  => false,
        ])->setPaper('a4', 'landscape');

        return $pdf->download('form-gds-01-' . now()->format('Y-m-d') . '.pdf');
    }

    public function printBeritaAcara(Request $request)
    {
        $this->authorizeWritePelanggaran();
        $filters = $this->resolveExportFilters($request);
        $pelanggaran = $this->queryFilteredViolations($filters);

        return view('piket.pelanggaran-pdf', [
            'pelanggaran'    => $pelanggaran,
            'filter_tanggal' => $filters['tanggal_mulai'] ?: null,
            'filter_rayon'   => $filters['rayon'] ?: null,
            'periode_label'  => $this->buildPeriodLabel($filters),
            'is_print_mode'  => true,
        ]);
    }

    public function storeStudent(Request $request)
    {
        $this->authorizeWritePelanggaran();
        $validated = $request->validate([
            'nis'       => 'required|string|max:30|unique:murid,nis',
            'nama'      => 'required|string|min:2|max:150',
            'jk'        => 'required|in:L,P',
            'rombel_id' => 'required|integer|exists:rombels,id',
            'rayon_id'  => 'required|integer|exists:rayons,id',
        ]);

        Murid::create($validated);

        return redirect()->route('pelanggaran.index', ['mode' => 'kesiswaan', 'tab' => 'siswa'])
            ->with('success', 'Data murid ' . $validated['nama'] . ' berhasil ditambahkan.');
    }

    public function destroyStudent($id)
    {
        $this->authorizeWritePelanggaran();
        Murid::findOrFail($id)->delete();

        return redirect()->route('pelanggaran.index', ['mode' => 'kesiswaan', 'tab' => 'siswa'])
            ->with('success', 'Data murid dihapus.');
    }

    public function downloadStudentTemplateCsv()
    {
        $this->authorizeWritePelanggaran();
        $csv = "NIS,Nama,JK,Rombel,Rayon\n"
            . "12309901,Contoh Murid Pertama,L,PPLG X-1,Tajur 1\n"
            . "12309902,Contoh Murid Kedua,P,DKV X-2,Sukasari 1\n";

        return response($csv, 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template-murid-gds.csv"',
        ]);
    }

    public function importStudentsCsv(Request $request)
    {
        $this->authorizeWritePelanggaran();
        $request->validate(['csv_file' => 'required|file|mimes:csv,txt|max:2048']);

        $handle = fopen($request->file('csv_file')->getRealPath(), 'r');
        if (!$handle) {
            return back()->with('error', 'File CSV tidak dapat dibaca.');
        }

        $rayonMap = Rayon::pluck('id', 'nama')->toArray();
        $rombelMap = Rombel::pluck('id', 'nama')->toArray();
        $defaultRombelId = reset($rombelMap);
        $defaultRayonId = reset($rayonMap);
        $imported = 0;
        $rowNum = 0;

        while (($row = fgetcsv($handle, 1000, ',')) !== false) {
            $rowNum++;
            if ($rowNum === 1 && isset($row[0]) && stripos(trim($row[0]), 'nis') !== false) {
                continue;
            }
            if (count($row) < 5) {
                continue;
            }

            $nis = trim($row[0]);
            $nama = trim($row[1]);
            $jk = strtoupper(trim($row[2])) === 'P' ? 'P' : 'L';
            $rombelNama = strtoupper(trim($row[3]));
            $rayonNama = trim($row[4]);

            if ($nis === '' || $nama === '' || $rombelNama === '' || $rayonNama === '') {
                continue;
            }

            $rombelId = $rombelMap[$rombelNama] ?? $defaultRombelId;
            $rayonId = $rayonMap[$rayonNama] ?? $defaultRayonId;

            Murid::updateOrCreate(
                ['nis' => $nis],
                [
                    'nama'      => $nama,
                    'jk'        => $jk,
                    'rombel_id' => $rombelId,
                    'rayon_id'  => $rayonId,
                ]
            );
            $imported++;
        }

        fclose($handle);

        return redirect()->route('pelanggaran.index', ['mode' => 'kesiswaan', 'tab' => 'siswa'])
            ->with('success', $imported . ' data murid berhasil diimpor dari CSV.');
    }

    public function exportStudentsExcel()
    {
        $this->authorizeWritePelanggaran();
        return Excel::download(
            new GdsStudentsExport(),
            'database-murid-gds-' . now()->format('Y-m-d') . '.xlsx'
        );
    }

    public function updateRayon(Request $request, $id)
    {
        $this->authorizeWritePelanggaran();
        $validated = $request->validate([
            'pembimbing_siswa' => 'required|string|max:150',
            'no_wa_pembimbing' => 'required|string|max:30',
        ]);

        $rayon = Rayon::with('pembimbingSiswa')->findOrFail($id);
        $cleanWa = preg_replace('/[^0-9]/', '', $validated['no_wa_pembimbing']);
        if (str_starts_with($cleanWa, '0')) {
            $cleanWa = '62' . substr($cleanWa, 1);
        }

        if ($rayon->pembimbingSiswa) {
            $rayon->pembimbingSiswa->update([
                'nama'  => $validated['pembimbing_siswa'],
                'no_wa' => $cleanWa,
            ]);
        } else {
            $ps = PembimbingSiswa::create([
                'nama'  => $validated['pembimbing_siswa'],
                'no_wa' => $cleanWa,
            ]);
            $rayon->update(['pembimbing_siswa_id' => $ps->id]);
        }

        return redirect()->route('pelanggaran.index', ['mode' => 'kesiswaan', 'tab' => 'siswa'])
            ->with('success', 'Kontak PS untuk rayon ' . $rayon->nama . ' diperbarui.');
    }

    public function updateSettings(Request $request)
    {
        $this->authorizeWritePelanggaran();
        GdsSeeder::ensureDefaults();

        $request->validate([
            'jam_masuk' => 'required|date_format:H:i',
            'old_pin'   => 'nullable|string|max:20',
            'new_pin'   => 'nullable|string|min:4|max:20|confirmed',
        ]);

        GdsSetting::setValue('jam_masuk', $request->input('jam_masuk'));

        if ($request->filled('new_pin')) {
            $oldPin = (string) $request->input('old_pin', '');
            if (!GdsSetting::verifyPin($oldPin)) {
                return redirect()->route('pelanggaran.index', ['mode' => 'kesiswaan', 'tab' => 'pengaturan'])
                    ->with('error', 'PIN lama tidak sesuai.');
            }
            GdsSetting::setValue('pin_kesiswaan', Hash::make($request->input('new_pin')));
        }

        return redirect()->route('pelanggaran.index', ['mode' => 'kesiswaan', 'tab' => 'pengaturan'])
            ->with('success', 'Pengaturan GDS berhasil disimpan.');
    }

    private function handleEvidenceUpload(Request $request): ?string
    {
        if ($request->hasFile('foto_file')) {
            $file = $request->file('foto_file');
            $filename = 'gds_' . now()->format('Ymd_His') . '_' . Str::random(6) . '.' . $file->getClientOriginalExtension();
            $file->storeAs('gds-bukti', $filename, 'public');
            return $filename;
        }

        $base64 = $request->input('foto_base64');
        if ($base64 && preg_match('/^data:image\/(png|jpe?g|webp);base64,(.+)$/i', $base64, $matches)) {
            $ext = strtolower($matches[1]) === 'jpeg' ? 'jpg' : strtolower($matches[1]);
            $binary = base64_decode($matches[2], true);
            if ($binary !== false && strlen($binary) <= 5 * 1024 * 1024) {
                $filename = 'gds_' . now()->format('Ymd_His') . '_' . Str::random(6) . '.' . $ext;
                Storage::disk('public')->put('gds-bukti/' . $filename, $binary);
                return $filename;
            }
        }

        return null;
    }

    private function resolveExportFilters(Request $request): array
    {
        $periode = $request->query('periode', '');
        $tanggalMulai = $request->query('tanggal_mulai', $request->query('filter_tanggal', ''));
        $tanggalSelesai = $request->query('tanggal_selesai', $request->query('filter_tanggal', ''));

        if ($periode === 'hari_ini') {
            $tanggalMulai = $tanggalSelesai = Carbon::today()->toDateString();
        } elseif ($periode === 'kemarin') {
            $tanggalMulai = $tanggalSelesai = Carbon::yesterday()->toDateString();
        } elseif ($periode === '7_hari') {
            $tanggalMulai = Carbon::today()->subDays(6)->toDateString();
            $tanggalSelesai = Carbon::today()->toDateString();
        } elseif ($periode === 'bulan_ini') {
            $tanggalMulai = Carbon::today()->startOfMonth()->toDateString();
            $tanggalSelesai = Carbon::today()->endOfMonth()->toDateString();
        } elseif ($periode === 'semua') {
            $tanggalMulai = '';
            $tanggalSelesai = '';
        }

        return [
            'periode'         => $periode,
            'tanggal_mulai'   => $tanggalMulai,
            'tanggal_selesai' => $tanggalSelesai,
            'rayon'           => $request->query('rayon', $request->query('filter_rayon', '')),
            'kategori'        => $request->query('kategori', $request->query('filter_kategori', '')),
            'status'          => $request->query('status', $request->query('filter_status', '')),
            'search'          => trim((string) $request->query('search', $request->query('filter_search', ''))),
            'include_summary' => $request->query('include_summary', '1') !== '0',
        ];
    }

    private function queryFilteredViolations(array $f)
    {
        return PelanggaranGds::with(['murid.rombel.jurusan', 'murid.rayon.pembimbingSiswa', 'dicatatOleh.jabatan'])
            ->when(!empty($f['tanggal_mulai']), fn ($q) => $q->whereDate('tanggal', '>=', $f['tanggal_mulai']))
            ->when(!empty($f['tanggal_selesai']), fn ($q) => $q->whereDate('tanggal', '<=', $f['tanggal_selesai']))
            ->when(!empty($f['rayon']), fn ($q) => $q->whereHas('murid.rayon', fn ($sub) => $sub->where('nama', $f['rayon'])))
            ->when(!empty($f['kategori']), fn ($q) => $q->where('kategori', 'like', '%' . $f['kategori'] . '%'))
            ->when(!empty($f['status']), fn ($q) => $q->where('status', $f['status']))
            ->when(!empty($f['search']), function ($q) use ($f) {
                $s = '%' . $f['search'] . '%';
                $q->whereHas('murid', function ($sub) use ($s) {
                    $sub->where('nama', 'like', $s)
                        ->orWhere('nis', 'like', $s)
                        ->orWhereHas('rombel', fn ($r) => $r->where('nama', 'like', $s));
                });
            })
            ->orderBy('tanggal', 'desc')
            ->orderBy('jam', 'desc')
            ->get();
    }

    private function buildPeriodLabel(array $f): string
    {
        if (!empty($f['tanggal_mulai']) && !empty($f['tanggal_selesai'])) {
            if ($f['tanggal_mulai'] === $f['tanggal_selesai']) {
                return Carbon::parse($f['tanggal_mulai'])->format('d/m/Y');
            }
            return Carbon::parse($f['tanggal_mulai'])->format('d/m/Y') . ' s/d ' . Carbon::parse($f['tanggal_selesai'])->format('d/m/Y');
        }
        return 'Semua Tanggal';
    }
}
