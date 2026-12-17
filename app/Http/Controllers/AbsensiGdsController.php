<?php

namespace App\Http\Controllers;

use App\Models\AbsensiGds;
use App\Models\GdsSetting;
use App\Models\PiketGds;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AbsensiGdsController extends Controller
{
    private function checkAccess(): void
    {
        if (!Auth::check() || !Auth::user()->canWriteAbsensiGds()) {
            abort(403, 'Hanya Sekbid 2, Sekbid 5, atau Pembina yang memiliki akses ke Absensi GDS.');
        }
    }

    public static function cutoffTimeForDate(Carbon $date): string
    {
        $raw = $date->dayOfWeek === Carbon::TUESDAY
            ? GdsSetting::getValue('jam_masuk_selasa', '06:00')
            : GdsSetting::getValue('jam_masuk_reguler', '06:07');

        return strlen($raw) === 5 ? $raw . ':00' : $raw;
    }

    public function index()
    {
        $this->checkAccess();

        $selectedDate = Carbon::today('Asia/Jakarta');
        $dateStr = $selectedDate->toDateString();
        $cutoffStr = self::cutoffTimeForDate($selectedDate);
        $cutoffLabel = substr($cutoffStr, 0, 5) . ' WIB';
        $isTuesday = $selectedDate->dayOfWeek === Carbon::TUESDAY;

        $scheduledPetugas = PiketGds::with('user')
            ->whereDate('tanggal', $dateStr)
            ->orderBy('jobdesk')
            ->orderBy('penempatan')
            ->orderBy('id')
            ->get();

        $dayAbsensi = AbsensiGds::with('user')
            ->whereDate('tanggal', $dateStr)
            ->get()
            ->keyBy('user_id');

        $absensi = AbsensiGds::with(['user', 'pencatat'])
            ->orderBy('tanggal', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(30);

        $summary = AbsensiGds::with('user')
            ->selectRaw("user_id, COUNT(*) as total_gds, SUM(CASE WHEN status_kehadiran = 'tidak_hadir' THEN 1 ELSE 0 END) as total_absen, SUM(CASE WHEN status_kehadiran = 'terlambat' THEN 1 ELSE 0 END) as total_terlambat, SUM(poin_pelanggaran) as total_poin")
            ->groupBy('user_id')
            ->orderBy('total_absen', 'desc')
            ->get();

        $activeMembers = User::whereHas('jabatan', fn ($q) => $q->whereNotIn('kelompok', ['warga', 'pembina']))
            ->where('is_aktif', 1)
            ->orderBy('name')
            ->get();

        $total_gds         = AbsensiGds::count();
        $total_tidak_hadir = AbsensiGds::where('status_kehadiran', 'tidak_hadir')->count();
        $total_terlambat   = AbsensiGds::where('status_kehadiran', 'terlambat')->count();
        $total_poin        = (int) AbsensiGds::sum('poin_pelanggaran');

        return view('piket.absensi', compact(
            'selectedDate',
            'dateStr',
            'cutoffLabel',
            'isTuesday',
            'scheduledPetugas',
            'dayAbsensi',
            'absensi',
            'summary',
            'activeMembers',
            'total_gds',
            'total_tidak_hadir',
            'total_terlambat',
            'total_poin'
        ));
    }

    public function quickCheck(Request $request)
    {
        $this->checkAccess();

        $validated = $request->validate([
            'piket_id' => 'required|integer|exists:piket_gds,id',
            'aksi'     => 'required|in:piket,tidak_piket',
        ]);

        $piket = PiketGds::with('user')->findOrFail($validated['piket_id']);
        $today = Carbon::today('Asia/Jakarta');
        $date = Carbon::parse($piket->tanggal, 'Asia/Jakarta');
        $dateStr = $date->toDateString();

        if ($dateStr !== $today->toDateString()) {
            abort(403, 'Absensi GDS hanya dapat dilakukan untuk jadwal hari ini.');
        }

        $now = Carbon::now('Asia/Jakarta');
        $cutoffStr = self::cutoffTimeForDate($date);
        $cutoffAtDate = Carbon::parse($dateStr . ' ' . $cutoffStr, 'Asia/Jakarta');
        $checkAtDate = Carbon::parse($dateStr . ' ' . $now->format('H:i:s'), 'Asia/Jakarta');

        if ($validated['aksi'] === 'piket') {
            $waktuMasuk = $now->format('H:i:s');
            if ($checkAtDate->greaterThan($cutoffAtDate)) {
                $status = 'terlambat';
                $menitTerlambat = max(1, (int) $cutoffAtDate->diffInMinutes($checkAtDate));
                $poin = 5;
                $catatan = "Terlambat {$menitTerlambat} menit (masuk {$now->format('H:i')} WIB, batas " . substr($cutoffStr, 0, 5) . " WIB)";
            } else {
                $status = 'hadir';
                $menitTerlambat = 0;
                $poin = 0;
                $catatan = "Hadir tepat waktu ({$now->format('H:i')} WIB)";
            }
        } else {
            $waktuMasuk = null;
            $status = 'tidak_hadir';
            $menitTerlambat = 0;
            $poin = 10;
            $catatan = 'Tidak hadir piket GDS';
        }

        AbsensiGds::updateOrCreate(
            [
                'tanggal' => $dateStr,
                'user_id' => $piket->user_id,
            ],
            [
                'hari'                 => $piket->hari ?: $date->isoFormat('dddd'),
                'jobdesk'              => $piket->jobdesk,
                'penempatan'           => $piket->penempatan,
                'status_kehadiran'     => $status,
                'waktu_masuk'          => $waktuMasuk,
                'menit_terlambat'      => $menitTerlambat,
                'poin_pelanggaran'     => $poin,
                'catatan'              => $catatan,
                'dicatat_oleh_user_id' => Auth::id(),
            ]
        );

        $petugasName = $piket->user?->name ?? 'Petugas';
        return redirect('/piket/absensi')
            ->with('success', "Absensi {$petugasName} tercatat: " . ($status === 'hadir' ? "Hadir ({$waktuMasuk} WIB)" : ($status === 'terlambat' ? "Terlambat {$menitTerlambat} menit ({$waktuMasuk} WIB)" : 'Tidak Hadir')));
    }

    public function store(Request $request)
    {
        $this->checkAccess();
        $request->validate([
            'user_id'          => 'required|integer|exists:users,id',
            'jobdesk'          => 'nullable|string',
            'penempatan'       => 'nullable|string',
            'status_kehadiran' => 'required|in:hadir,tidak_hadir,terlambat',
            'poin_pelanggaran' => 'nullable|integer|min:0',
            'catatan'          => 'nullable|string',
        ]);

        $now = Carbon::now('Asia/Jakarta');
        $today = Carbon::today('Asia/Jakarta');

        AbsensiGds::updateOrCreate(
            [
                'tanggal' => $today->toDateString(),
                'user_id' => (int) $request->user_id,
            ],
            [
                'hari'                 => $today->isoFormat('dddd'),
                'jobdesk'              => $request->jobdesk,
                'penempatan'           => $request->penempatan,
                'status_kehadiran'     => $request->status_kehadiran,
                'waktu_masuk'          => $request->status_kehadiran === 'tidak_hadir' ? null : $now->format('H:i:s'),
                'menit_terlambat'      => 0,
                'poin_pelanggaran'     => $request->poin_pelanggaran ?? 0,
                'catatan'              => $request->catatan,
                'dicatat_oleh_user_id' => Auth::id(),
            ]
        );

        return back()->with('success', 'Data absensi berhasil dicatat.');
    }

    public function destroy($id)
    {
        $this->checkAccess();
        AbsensiGds::findOrFail($id)->delete();
        return back()->with('success', 'Data absensi dihapus.');
    }
}
