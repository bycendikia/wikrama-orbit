<?php

namespace App\Http\Controllers;

use App\Models\AbsensiGds;
use App\Models\Angkatan;
use App\Models\Jabatan;
use App\Models\PelanggaranGds;
use App\Models\Rayon;
use App\Models\Rombel;
use App\Models\SeksiBidang;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class MonitoringController extends Controller
{
    private function checkView(): void
    {
        if (!Auth::check() || Auth::user()->isWarga()) {
            abort(403);
        }
    }

    private function checkCru(): void
    {
        if (!Auth::check() || !Auth::user()->canCruMembers()) {
            abort(403, 'Hanya Sekretaris Umum, Sekretaris 1, Sekretaris 2, atau Pembina yang dapat mengelola data anggota.');
        }
    }

    private function checkToggleAktif(): void
    {
        if (!Auth::check() || !Auth::user()->canToggleAktifMembers()) {
            abort(403, 'Hanya Sekretaris Umum, Ketua Umum, atau Pembina yang dapat mengaktifkan/menonaktifkan anggota.');
        }
    }

    private function checkDeleteOrReset(): void
    {
        if (!Auth::check() || !Auth::user()->canDeleteOrResetMembers()) {
            abort(403, 'Hanya Sekretaris Umum atau Pembina yang dapat menghapus atau mereset password anggota.');
        }
    }

    private function masterLists(): array
    {
        return [
            'jabatans'     => Jabatan::where('kelompok', '!=', 'warga')->orderBy('id')->get(),
            'seksiBidangs' => SeksiBidang::orderBy('nomor')->get(),
            'angkatans'    => Angkatan::orderBy('nomor', 'desc')->get(),
            'rombels'      => Rombel::with('jurusan')->orderBy('nama')->get(),
            'rayons'       => Rayon::with('pembimbingSiswa')->orderBy('nama')->get(),
        ];
    }

    public function index(Request $request)
    {
        $this->checkView();

        $query = User::whereHas('jabatan', fn ($q) => $q->where('kelompok', '!=', 'warga'));

        if ($request->filled('jabatan_id')) {
            $query->where('jabatan_id', $request->jabatan_id);
        }
        if ($request->filled('kelompok')) {
            $query->whereHas('jabatan', fn ($q) => $q->where('kelompok', $request->kelompok));
        }
        if ($request->filled('seksi_bidang_id')) {
            $query->where('seksi_bidang_id', $request->seksi_bidang_id);
        }
        if ($request->filled('angkatan_id')) {
            $query->where('angkatan_id', $request->angkatan_id);
        }
        if ($request->filled('jenis_kelamin')) {
            $query->where('jenis_kelamin', $request->jenis_kelamin);
        }
        if ($request->filled('is_aktif')) {
            $query->where('is_aktif', $request->is_aktif);
        }
        if ($request->filled('search')) {
            $s = '%' . $request->search . '%';
            $query->where(function ($q) use ($s) {
                $q->where('name', 'LIKE', $s)
                    ->orWhere('username', 'LIKE', $s)
                    ->orWhere('nis', 'LIKE', $s)
                    ->orWhereHas('jabatan', fn ($sub) => $sub->where('nama', 'LIKE', $s));
            });
        }

        $anggota = $query->leftJoin('jabatans', 'users.jabatan_id', '=', 'jabatans.id')
            ->select('users.*')
            ->orderByRaw("CASE jabatans.kelompok
                WHEN 'pembina' THEN 1
                WHEN 'dewan_penasihat' THEN 2
                WHEN 'mpr' THEN 3
                WHEN 'dewan_harian' THEN 4
                WHEN 'koordinator_bidang' THEN 5
                ELSE 6 END")
            ->orderBy('users.seksi_bidang_id')
            ->orderBy('users.name')
            ->get();

        $orgScope = fn ($q) => $q->where('kelompok', '!=', 'warga');
        $total_anggota     = User::whereHas('jabatan', $orgScope)->count();
        $total_aktif       = User::whereHas('jabatan', $orgScope)->where('is_aktif', 1)->count();
        $total_absen_gds   = AbsensiGds::where('status_kehadiran', 'tidak_hadir')->count();
        $total_pelanggaran = PelanggaranGds::count();

        $user = Auth::user();
        $canManage        = $user->canCruMembers();
        $canToggle        = $user->canToggleAktifMembers();
        $canDeleteOrReset = $user->canDeleteOrResetMembers();

        return view('monitoring.index', array_merge(
            $this->masterLists(),
            compact(
                'anggota', 'total_anggota', 'total_aktif', 'total_absen_gds',
                'total_pelanggaran', 'canManage', 'canToggle', 'canDeleteOrReset'
            )
        ));
    }

    public function create()
    {
        $this->checkCru();
        return view('monitoring.create', $this->masterLists());
    }

    public function store(Request $request)
    {
        $this->checkCru();

        $request->validate([
            'name'            => 'required|string|min:3|max:100',
            'username'        => 'required|string|min:3|max:20|unique:users,username|alpha_dash',
            'email'           => ['required', 'email', 'unique:users,email', 'regex:/@smkwikrama\.sch\.id$/'],
            'nis'             => 'nullable|string|max:30',
            'rombel_id'       => 'nullable|integer|exists:rombels,id',
            'rayon_id'        => 'nullable|integer|exists:rayons,id',
            'jenis_kelamin'   => 'required|in:L,P',
            'jabatan_id'      => 'required|integer|exists:jabatans,id',
            'seksi_bidang_id' => 'nullable|integer|exists:seksi_bidangs,id',
            'angkatan_id'     => 'nullable|integer|exists:angkatans,id',
        ], [
            'email.regex'         => 'Email harus menggunakan domain @smkwikrama.sch.id',
            'username.alpha_dash' => 'Username hanya boleh huruf, angka, tanda hubung, dan underscore.',
            'username.unique'     => 'Username sudah dipakai.',
            'email.unique'        => 'Email sudah terdaftar.',
        ]);

        User::create([
            'name'            => $request->name,
            'username'        => $request->username,
            'email'           => $request->email,
            'nis'             => $request->nis,
            'rombel_id'       => $request->filled('rombel_id') ? (int) $request->rombel_id : null,
            'rayon_id'        => $request->filled('rayon_id') ? (int) $request->rayon_id : null,
            'jenis_kelamin'   => $request->jenis_kelamin,
            'password'        => Hash::make('wikrama2025'),
            'jabatan_id'      => (int) $request->jabatan_id,
            'seksi_bidang_id' => $request->filled('seksi_bidang_id') ? (int) $request->seksi_bidang_id : null,
            'angkatan_id'     => $request->filled('angkatan_id') ? (int) $request->angkatan_id : null,
            'is_aktif'        => 1,
        ]);

        return redirect()->route('monitoring.index')
            ->with('success', 'Anggota ' . $request->name . ' berhasil ditambahkan. Password default: wikrama2025');
    }

    public function edit($id)
    {
        $this->checkCru();
        $anggota = User::findOrFail($id);
        if ($anggota->isWarga()) abort(404);
        return view('monitoring.edit', array_merge(['anggota' => $anggota], $this->masterLists()));
    }

    public function update(Request $request, $id)
    {
        $this->checkCru();
        $anggota = User::findOrFail($id);
        if ($anggota->isWarga()) abort(404);

        $request->validate([
            'name'            => 'required|string|min:3|max:100',
            'nis'             => 'nullable|string|max:30',
            'rombel_id'       => 'nullable|integer|exists:rombels,id',
            'rayon_id'        => 'nullable|integer|exists:rayons,id',
            'jenis_kelamin'   => 'required|in:L,P',
            'jabatan_id'      => 'required|integer|exists:jabatans,id',
            'seksi_bidang_id' => 'nullable|integer|exists:seksi_bidangs,id',
            'angkatan_id'     => 'nullable|integer|exists:angkatans,id',
        ]);

        $anggota->update([
            'name'            => $request->name,
            'nis'             => $request->nis,
            'rombel_id'       => $request->filled('rombel_id') ? (int) $request->rombel_id : null,
            'rayon_id'        => $request->filled('rayon_id') ? (int) $request->rayon_id : null,
            'jenis_kelamin'   => $request->jenis_kelamin,
            'jabatan_id'      => (int) $request->jabatan_id,
            'seksi_bidang_id' => $request->filled('seksi_bidang_id') ? (int) $request->seksi_bidang_id : null,
            'angkatan_id'     => $request->filled('angkatan_id') ? (int) $request->angkatan_id : null,
        ]);

        return redirect()->route('monitoring.index')
            ->with('success', 'Data ' . $anggota->name . ' berhasil diperbarui.');
    }

    public function toggleAktif($id)
    {
        $this->checkToggleAktif();
        $anggota = User::findOrFail($id);
        if ($anggota->id === Auth::id()) {
            return back()->with('error', 'Tidak bisa menonaktifkan akun sendiri.');
        }
        $anggota->update(['is_aktif' => !$anggota->is_aktif]);
        $status = $anggota->is_aktif ? 'diaktifkan' : 'dinonaktifkan';
        return back()->with('success', 'Anggota ' . $anggota->name . ' berhasil ' . $status . '.');
    }

    public function resetPassword($id)
    {
        $this->checkDeleteOrReset();
        $anggota = User::findOrFail($id);
        $anggota->update(['password' => Hash::make('wikrama2025')]);
        return back()->with('success', 'Password ' . $anggota->name . ' berhasil direset ke: wikrama2025');
    }

    public function downloadTemplate()
    {
        $this->checkCru();
        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template_anggota_orbit.csv"',
        ];

        $callback = function () {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($file, ['nama', 'username', 'email', 'jenis_kelamin', 'jabatan', 'sekbid', 'angkatan', 'rombel', 'rayon']);
            fputcsv($file, ['Ahmad Fauzan', 'ahmadf', 'ahmad@smkwikrama.sch.id', 'L', 'Sekretaris 2', '0', '31', 'PPLG XI-1', 'Cicurug 1']);
            fputcsv($file, ['Siti Nurhaliza', 'sitinur', 'siti@smkwikrama.sch.id', 'P', 'Anggota Seksi Bidang', '1', '31', 'DKV XI-1', 'Tajur 1']);
            fputcsv($file, ['Budi Santoso', 'budis', 'budi@smkwikrama.sch.id', 'L', 'Anggota MPR', '0', '31', 'TJKT XI-1', 'Ciawi 1']);
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function importCsv(Request $request)
    {
        $this->checkCru();
        $request->validate(['csv_file' => 'required|file|max:5120']);

        $file = $request->file('csv_file');
        $path = $file->getRealPath();
        $ext  = strtolower($file->getClientOriginalExtension());

        $rows = [];
        if ($ext === 'xlsx') {
            $rows = $this->parseXlsx($path);
        } else {
            $fileHandle = fopen($path, 'r');
            $firstLine  = fgets($fileHandle);
            fclose($fileHandle);
            $delimiter  = (strpos($firstLine, ';') !== false && strpos($firstLine, ',') === false) ? ';' : ',';
            $handle = fopen($path, 'r');
            while (($r = fgetcsv($handle, 1000, $delimiter)) !== false) {
                $rows[] = $r;
            }
            fclose($handle);
        }

        if (empty($rows)) {
            return back()->with('error', 'File kosong atau tidak dapat dibaca.');
        }

        $headerRowIdx = 0;
        foreach ($rows as $rIdx => $row) {
            if (!is_array($row)) continue;
            foreach ($row as $cell) {
                $c = strtolower(trim((string) $cell));
                if ($c === 'nama' || $c === 'name' || str_contains($c, 'nama lengkap')) {
                    $headerRowIdx = $rIdx;
                    break 2;
                }
            }
        }

        $colMap = [];
        foreach ($rows[$headerRowIdx] as $cIdx => $cell) {
            $c = strtolower(trim(preg_replace('/[\x00-\x1F\x80-\xFF]/', '', (string) $cell)));
            if (str_contains($c, 'nama') || $c === 'name') $colMap['nama'] = $cIdx;
            elseif ($c === 'username') $colMap['username'] = $cIdx;
            elseif ($c === 'email') $colMap['email'] = $cIdx;
            elseif (str_contains($c, 'kelamin') || $c === 'jk') $colMap['jk'] = $cIdx;
            elseif (str_contains($c, 'jabatan')) $colMap['jabatan'] = $cIdx;
            elseif ($c === 'sekbid' || $c === 'bidang' || $c === 'divisi') $colMap['sekbid'] = $cIdx;
            elseif (str_contains($c, 'angkatan')) $colMap['angkatan'] = $cIdx;
            elseif (str_contains($c, 'rombel')) $colMap['rombel'] = $cIdx;
            elseif (str_contains($c, 'rayon')) $colMap['rayon'] = $cIdx;
        }

        $jabatanByNama = Jabatan::pluck('id', 'nama')->all();
        $jabatanByKode = Jabatan::pluck('id', 'kode')->all();
        $sekbidByNomor = SeksiBidang::pluck('id', 'nomor')->all();
        $angkatanByNomor = Angkatan::pluck('id', 'nomor')->all();
        $rombelByNama = Rombel::pluck('id', 'nama')->all();
        $rayonByNama = Rayon::pluck('id', 'nama')->all();

        $imported = 0;
        $skipped  = 0;

        for ($i = $headerRowIdx + 1; $i < count($rows); $i++) {
            $row = $rows[$i];
            if (!is_array($row) || empty(array_filter($row))) continue;

            $name = isset($colMap['nama'], $row[$colMap['nama']]) ? trim((string) $row[$colMap['nama']]) : trim((string) ($row[0] ?? ''));
            if (!$name || strtolower($name) === 'nama' || is_numeric($name)) continue;

            $rawUsername = isset($colMap['username'], $row[$colMap['username']]) ? trim((string) $row[$colMap['username']]) : '';
            $username = $rawUsername
                ? substr(strtolower(preg_replace('/[^a-zA-Z0-9_-]/', '', $rawUsername)), 0, 20)
                : substr(strtolower(preg_replace('/[^a-zA-Z0-9]/', '', explode(' ', $name)[0])), 0, 14) . rand(10, 99);

            $rawEmail = isset($colMap['email'], $row[$colMap['email']]) ? trim((string) $row[$colMap['email']]) : '';
            $email = $rawEmail ?: ($username . '@smkwikrama.sch.id');
            if (!str_ends_with($email, '@smkwikrama.sch.id')) {
                $email = explode('@', $email)[0] . '@smkwikrama.sch.id';
            }

            if (User::where('username', $username)->orWhere('email', $email)->exists()) {
                $skipped++;
                continue;
            }

            $rawJk = isset($colMap['jk'], $row[$colMap['jk']]) ? strtoupper(trim((string) $row[$colMap['jk']])) : '';
            $jk = (str_starts_with($rawJk, 'P') || str_contains($rawJk, 'WANITA') || str_contains($rawJk, 'PEREMPUAN')) ? 'P' : 'L';

            $rawJab = isset($colMap['jabatan'], $row[$colMap['jabatan']]) ? trim((string) $row[$colMap['jabatan']]) : '';
            $jabatanId = $jabatanByNama[$rawJab] ?? $jabatanByKode[strtolower(str_replace(' ', '_', $rawJab))] ?? $jabatanByKode['anggota_sekbid'];

            $sekbidNum = isset($colMap['sekbid'], $row[$colMap['sekbid']]) ? (int) preg_replace('/[^0-9]/', '', (string) $row[$colMap['sekbid']]) : 0;
            $seksiBidangId = $sekbidNum > 0 ? ($sekbidByNomor[$sekbidNum] ?? null) : null;

            $angkNum = isset($colMap['angkatan'], $row[$colMap['angkatan']]) ? (int) preg_replace('/[^0-9]/', '', (string) $row[$colMap['angkatan']]) : 31;
            if ($angkNum > 0 && !isset($angkatanByNomor[$angkNum])) {
                $angkatanByNomor[$angkNum] = Angkatan::create(['nomor' => $angkNum, 'is_aktif' => true])->id;
            }
            $angkatanId = $angkNum > 0 ? ($angkatanByNomor[$angkNum] ?? null) : null;

            $rawRombel = isset($colMap['rombel'], $row[$colMap['rombel']]) ? strtoupper(trim((string) $row[$colMap['rombel']])) : '';
            $rawRayon = isset($colMap['rayon'], $row[$colMap['rayon']]) ? trim((string) $row[$colMap['rayon']]) : '';

            User::create([
                'name'            => $name,
                'username'        => $username,
                'email'           => $email,
                'jenis_kelamin'   => $jk,
                'password'        => Hash::make('wikrama2025'),
                'jabatan_id'      => $jabatanId,
                'seksi_bidang_id' => $seksiBidangId,
                'angkatan_id'     => $angkatanId,
                'rombel_id'       => $rombelByNama[$rawRombel] ?? null,
                'rayon_id'        => $rayonByNama[$rawRayon] ?? null,
                'is_aktif'        => 1,
            ]);

            $imported++;
        }

        $msg = "Berhasil mengimpor $imported anggota baru.";
        if ($skipped > 0) {
            $msg .= " ($skipped anggota dilewati karena username/email sudah terdaftar).";
        }

        return redirect()->route('monitoring.index')->with('success', $msg);
    }

    private function parseXlsx(string $path): array
    {
        if (!class_exists('\ZipArchive')) return [];
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) return [];

        $sharedStrings = [];
        if (($xml = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
            $sxml = simplexml_load_string($xml);
            foreach ($sxml->si as $si) {
                $text = '';
                if (isset($si->t)) {
                    $text = (string) $si->t;
                } elseif (isset($si->r)) {
                    foreach ($si->r as $r) $text .= (string) $r->t;
                }
                $sharedStrings[] = $text;
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        if ($sheetXml === false) return [];

        $rows = [];
        $sxml = simplexml_load_string($sheetXml);
        foreach ($sxml->sheetData->row as $row) {
            $rowData = [];
            foreach ($row->c as $c) {
                $val = (string) $c->v;
                if (isset($c['t']) && (string) $c['t'] === 's') {
                    $val = $sharedStrings[(int) $val] ?? $val;
                }
                $rowData[] = $val;
            }
            $rows[] = $rowData;
        }
        return $rows;
    }

    public function destroy($id)
    {
        $this->checkDeleteOrReset();
        $anggota = User::findOrFail($id);
        if ($anggota->id === Auth::id()) {
            return back()->with('error', 'Tidak bisa menghapus akun Anda sendiri.');
        }
        $anggota->delete();
        return redirect()->route('monitoring.index')->with('success', 'Anggota berhasil dihapus.');
    }
}
