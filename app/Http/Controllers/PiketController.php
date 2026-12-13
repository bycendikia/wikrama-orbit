<?php

namespace App\Http\Controllers;

use App\Models\PiketGds;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PiketController extends Controller
{
    private function canManagePiket(?User $user): bool
    {
        if (!$user) {
            return false;
        }
        if (in_array($user->role, ['pembina', 'dewan_penasihat', 'dewan_harian'], true)) {
            return true;
        }

        return $user->role === 'koordinator_bidang' && in_array((int) $user->bidang, [2, 5], true);
    }

    private function authorizeManage(): void
    {
        if (!$this->canManagePiket(Auth::user())) {
            abort(403, 'Hanya Sekbid 2, Sekbid 5, Dewan Harian, Dewan Penasihat, atau Pembina yang dapat mengatur jadwal GDS.');
        }
    }

    public function index()
    {
        $today = Carbon::today();
        $piket_hari_ini = PiketGds::where('tanggal', $today->toDateString())->get();
        $piket_minggu = PiketGds::whereBetween('tanggal', [
            $today->copy()->startOfWeek()->toDateString(),
            $today->copy()->endOfWeek()->toDateString(),
        ])->orderBy('tanggal')->orderBy('id')->get();

        $jadwal = $piket_minggu;
        $jadwal_grouped = $piket_minggu->groupBy('tanggal');
        $canManagePiket = $this->canManagePiket(Auth::user());
        $pengurusList = $canManagePiket
            ? User::where('role', '!=', 'warga')->where('is_aktif', 1)->orderBy('name')->get(['id', 'name', 'jabatan', 'bidang'])
            : collect();

        return view('piket.index', compact(
            'piket_hari_ini',
            'piket_minggu',
            'jadwal',
            'jadwal_grouped',
            'today',
            'canManagePiket',
            'pengurusList'
        ));
    }

    public function store(Request $request)
    {
        $this->authorizeManage();

        $validated = $request->validate([
            'tanggal' => 'required|date',
            'nama_petugas' => 'required|string|min:2|max:150',
            'jabatan_petugas' => 'nullable|string|max:100',
            'bidang_petugas' => 'nullable|integer|min:0|max:10',
            'shift' => 'required|string|max:30',
            'jobdesk' => 'nullable|string|max:100',
            'penempatan' => 'nullable|string|max:100',
            'divisi' => 'nullable|string|max:50',
        ]);

        $date = Carbon::parse($validated['tanggal']);

        PiketGds::create([
            'tanggal' => $date->toDateString(),
            'hari' => $date->isoFormat('dddd'),
            'nama_petugas' => trim($validated['nama_petugas']),
            'jabatan_petugas' => trim($validated['jabatan_petugas'] ?? '') ?: 'Petugas GDS',
            'bidang_petugas' => $validated['bidang_petugas'] ?? 0,
            'shift' => trim($validated['shift']),
            'jobdesk' => $validated['jobdesk'] ?? null,
            'penempatan' => $validated['penempatan'] ?? null,
            'divisi' => $validated['divisi'] ?? null,
        ]);

        return back()->with('success', 'Jadwal piket GDS berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $this->authorizeManage();

        $validated = $request->validate([
            'tanggal' => 'required|date',
            'nama_petugas' => 'required|string|min:2|max:150',
            'jabatan_petugas' => 'nullable|string|max:100',
            'bidang_petugas' => 'nullable|integer|min:0|max:10',
            'shift' => 'required|string|max:30',
            'jobdesk' => 'nullable|string|max:100',
            'penempatan' => 'nullable|string|max:100',
            'divisi' => 'nullable|string|max:50',
        ]);

        $piket = PiketGds::findOrFail($id);
        $date = Carbon::parse($validated['tanggal']);

        $piket->update([
            'tanggal' => $date->toDateString(),
            'hari' => $date->isoFormat('dddd'),
            'nama_petugas' => trim($validated['nama_petugas']),
            'jabatan_petugas' => trim($validated['jabatan_petugas'] ?? '') ?: 'Petugas GDS',
            'bidang_petugas' => $validated['bidang_petugas'] ?? 0,
            'shift' => trim($validated['shift']),
            'jobdesk' => $validated['jobdesk'] ?? null,
            'penempatan' => $validated['penempatan'] ?? null,
            'divisi' => $validated['divisi'] ?? null,
        ]);

        return back()->with('success', 'Jadwal piket GDS berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $this->authorizeManage();

        PiketGds::findOrFail($id)->delete();

        return back()->with('success', 'Jadwal piket GDS berhasil dihapus.');
    }

    public function upload(Request $request)
    {
        $this->authorizeManage();

        $request->validate(['csv_file' => 'required|file|mimes:csv,txt']);

        $file = $request->file('csv_file');
        $path = $file->getRealPath();
        $data = array_map('str_getcsv', file($path));
        array_shift($data);

        $imported = 0;
        foreach ($data as $row) {
            if (count($row) < 3) {
                continue;
            }
            try {
                PiketGds::create([
                    'tanggal' => Carbon::parse(trim($row[0]))->toDateString(),
                    'hari' => trim($row[1] ?? 'Senin'),
                    'nama_petugas' => trim($row[2]),
                    'jabatan_petugas' => trim($row[3] ?? 'Petugas GDS'),
                    'bidang_petugas' => isset($row[4]) ? (int) $row[4] : 0,
                    'shift' => trim($row[5] ?? 'Pagi'),
                ]);
                $imported++;
            } catch (\Exception $e) {
                continue;
            }
        }

        return back()->with('success', "Berhasil mengimpor $imported jadwal piket GDS.");
    }

    public function mySchedule()
    {
        $username = Auth::user()->name;
        $piket = PiketGds::where('nama_petugas', 'LIKE', '%' . $username . '%')
            ->where('tanggal', '>=', Carbon::today()->toDateString())
            ->orderBy('tanggal')
            ->take(30)
            ->get();

        return view('piket.my-schedule', compact('piket'));
    }
}
