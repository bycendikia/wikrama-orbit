<?php

namespace App\Http\Controllers;

use App\Models\Angkatan;
use App\Models\PiketGds;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PiketController extends Controller
{
    private function canManagePiket(?User $user): bool
    {
        return $user ? $user->canManagePiketGds() : false;
    }

    private function authorizeManage(): void
    {
        if (!$this->canManagePiket(Auth::user())) {
            abort(403, 'Hanya Sekbid 2, Sekbid 5, atau Pembina yang dapat mengatur jadwal piket GDS.');
        }
    }

    public static function slotDefinitions(bool $isTuesday): array
    {
        $slots = [
            ['key' => 'tas_depan',             'jobdesk' => 'Piket GDS Tas',          'penempatan' => 'Gerbang Depan',    'count' => 7,  'pool' => 'all',     'note' => 'Seluruh OSIS-MPR (7)'],
            ['key' => 'tas_belakang',          'jobdesk' => 'Piket GDS Tas',          'penempatan' => 'Gerbang Belakang', 'count' => 12, 'pool' => 'all',     'note' => 'Seluruh OSIS-MPR (12)'],
            ['key' => 'pengawas_tas_depan',    'jobdesk' => 'Pengawas Tas',           'penempatan' => 'Gerbang Depan',    'count' => 1,  'pool' => 'sekbid5', 'note' => 'Sekbid 5 (1)'],
            ['key' => 'pengawas_tas_belakang', 'jobdesk' => 'Pengawas Tas',           'penempatan' => 'Gerbang Belakang', 'count' => 1,  'pool' => 'sekbid5', 'note' => 'Sekbid 5 (1)'],
            ['key' => 'pencatat_tas_depan',    'jobdesk' => 'Pencatat Tas',           'penempatan' => 'Gerbang Depan',    'count' => 1,  'pool' => 'all',     'note' => 'OSIS-MPR (1)'],
            ['key' => 'pencatat_tas_belakang', 'jobdesk' => 'Pencatat Tas',           'penempatan' => 'Gerbang Belakang', 'count' => 1,  'pool' => 'all',     'note' => 'OSIS-MPR (1)'],
        ];

        if (!$isTuesday) {
            $slots = array_merge($slots, [
                ['key' => 'sim_parkiran',              'jobdesk' => 'Piket GDS SIM',          'penempatan' => 'Parkiran',         'count' => 3, 'pool' => 'all',     'note' => 'Maks 3 orang'],
                ['key' => 'pengawas_atribut_depan',    'jobdesk' => 'Pengawas Atribut',       'penempatan' => 'Gerbang Depan',    'count' => 1, 'pool' => 'sekbid2', 'note' => 'Sekbid 2 (1)'],
                ['key' => 'pengawas_atribut_belakang', 'jobdesk' => 'Pengawas Atribut',       'penempatan' => 'Gerbang Belakang', 'count' => 1, 'pool' => 'sekbid2', 'note' => 'Sekbid 2 (1)'],
                ['key' => 'pencatat_atribut_depan',    'jobdesk' => 'Pencatat Atribut',       'penempatan' => 'Gerbang Depan',    'count' => 1, 'pool' => 'all',     'note' => 'OSIS-MPR (1)'],
                ['key' => 'pencatat_atribut_belakang', 'jobdesk' => 'Pencatat Atribut',       'penempatan' => 'Gerbang Belakang', 'count' => 1, 'pool' => 'all',     'note' => 'OSIS-MPR (1)'],
                ['key' => 'atribut_pria_depan',        'jobdesk' => 'Pengecek Atribut Putra', 'penempatan' => 'Gerbang Depan',    'count' => 1, 'pool' => 'pria',    'note' => 'Pria (1)'],
                ['key' => 'atribut_pria_belakang',     'jobdesk' => 'Pengecek Atribut Putra', 'penempatan' => 'Gerbang Belakang', 'count' => 2, 'pool' => 'pria',    'note' => 'Pria (2)'],
                ['key' => 'atribut_wanita_depan',      'jobdesk' => 'Pengecek Atribut Putri', 'penempatan' => 'Gerbang Depan',    'count' => 1, 'pool' => 'wanita',  'note' => 'Wanita (1)'],
                ['key' => 'atribut_wanita_belakang',   'jobdesk' => 'Pengecek Atribut Putri', 'penempatan' => 'Gerbang Belakang', 'count' => 2, 'pool' => 'wanita',  'note' => 'Wanita (2)'],
            ]);
        }

        return $slots;
    }

    private function isMemberEligibleForSlot(User $member, string $pool): bool
    {
        return match ($pool) {
            'sekbid5' => $member->bidang === 5,
            'sekbid2' => $member->bidang === 2,
            'pria'    => $member->jenis_kelamin === 'L',
            'wanita'  => $member->jenis_kelamin === 'P',
            default   => true,
        };
    }

    private function buildMatrixData(Request $request): array
    {
        $today = Carbon::today('Asia/Jakarta');
        $baseDate = $request->filled('date')
            ? Carbon::parse($request->query('date'))
            : ($today->isWeekend() ? $today->copy()->next(Carbon::MONDAY) : $today->copy());

        $weekStart = $baseDate->copy()->startOfWeek(Carbon::MONDAY);
        $allWeekDays = [];
        for ($i = 0; $i < 5; $i++) {
            $allWeekDays[] = $weekStart->copy()->addDays($i);
        }

        $dayFilter = $request->query('day', 'all');
        $angkatanFilter = $request->query('angkatan', 'all');
        $jobdeskFilter = $request->query('jobdesk', 'all');
        $searchFilter = trim((string) $request->query('q', ''));

        $displayDays = collect($allWeekDays);
        if ($dayFilter !== 'all') {
            $filteredDays = $displayDays->filter(fn (Carbon $d) => $d->toDateString() === $dayFilter)->values();
            if ($filteredDays->isNotEmpty()) {
                $displayDays = $filteredDays;
            } else {
                $dayFilter = 'all';
            }
        }

        $activeMembers = User::whereHas('jabatan', fn ($q) => $q->whereNotIn('kelompok', ['warga', 'pembina']))
            ->where('is_aktif', 1)
            ->orderBy('name')
            ->get();

        $angkatanOptions = Angkatan::where('is_aktif', 1)
            ->orderBy('nomor', 'desc')
            ->get();

        $weekDateStrings = collect($allWeekDays)->map->toDateString()->all();
        $weekRecords = PiketGds::with('user')
            ->whereIn(DB::raw('DATE(tanggal)'), $weekDateStrings)
            ->orderBy('id')
            ->get();

        $daySlotDefs = [];
        $slotLookupByDay = [];
        foreach ($allWeekDays as $day) {
            $dStr = $day->toDateString();
            $isTue = $day->dayOfWeek === Carbon::TUESDAY;
            $defs = self::slotDefinitions($isTue);
            $daySlotDefs[$dStr] = $defs;
            foreach ($defs as $def) {
                $slotLookupByDay[$dStr][$def['jobdesk'] . '|' . $def['penempatan']] = $def['key'];
            }
        }

        $memberAssignments = [];
        foreach ($weekRecords as $rec) {
            $dStr = Carbon::parse($rec->tanggal)->toDateString();
            $combo = ($rec->jobdesk ?? '') . '|' . ($rec->penempatan ?? '');
            $slotKey = $slotLookupByDay[$dStr][$combo] ?? '';
            if ($slotKey !== '' && $rec->user_id) {
                $memberAssignments[(int) $rec->user_id][$dStr] = $slotKey;
            }
        }

        $jobdeskOptions = collect(self::slotDefinitions(false))
            ->pluck('jobdesk')
            ->unique()
            ->values();

        $filteredMembers = $activeMembers->filter(function (User $m) use ($angkatanFilter, $jobdeskFilter, $searchFilter, $memberAssignments, $displayDays, $daySlotDefs) {
            if ($angkatanFilter !== 'all' && (string) ($m->angkatan?->nomor ?? '') !== (string) $angkatanFilter) {
                return false;
            }
            if ($searchFilter !== '' && stripos($m->name, $searchFilter) === false && stripos($m->divisi_label, $searchFilter) === false) {
                return false;
            }
            if ($jobdeskFilter !== 'all') {
                $hasMatch = false;
                foreach ($displayDays as $d) {
                    $dStr = $d->toDateString();
                    $assignedKey = $memberAssignments[(int) $m->id][$dStr] ?? '';
                    if ($jobdeskFilter === 'scheduled' && $assignedKey !== '') {
                        $hasMatch = true;
                        break;
                    }
                    if ($assignedKey !== '') {
                        $def = collect($daySlotDefs[$dStr])->firstWhere('key', $assignedKey);
                        if ($def && $def['jobdesk'] === $jobdeskFilter) {
                            $hasMatch = true;
                            break;
                        }
                    }
                }
                if (!$hasMatch) {
                    return false;
                }
            }
            return true;
        })->values();

        $piket_hari_ini = PiketGds::with('user')->whereDate('tanggal', $today->toDateString())->get();
        $canManagePiket = $this->canManagePiket(Auth::user());
        $isFiltered = ($angkatanFilter !== 'all' || $jobdeskFilter !== 'all' || $searchFilter !== '');

        $frontMembers = $filteredMembers->filter(function (User $m) use ($displayDays, $memberAssignments, $daySlotDefs, $jobdeskFilter) {
            foreach ($displayDays as $d) {
                $dStr = $d->toDateString();
                $key = $memberAssignments[(int) $m->id][$dStr] ?? '';
                if (!$key) continue;
                $def = collect($daySlotDefs[$dStr])->firstWhere('key', $key);
                if (!$def) continue;
                if ($jobdeskFilter !== 'all' && $jobdeskFilter !== 'scheduled' && $def['jobdesk'] !== $jobdeskFilter) continue;
                if (in_array($def['penempatan'], ['Gerbang Depan', 'Parkiran'], true)) {
                    return true;
                }
            }
            return false;
        })->values();

        $backMembers = $filteredMembers->filter(function (User $m) use ($displayDays, $memberAssignments, $daySlotDefs, $jobdeskFilter) {
            foreach ($displayDays as $d) {
                $dStr = $d->toDateString();
                $key = $memberAssignments[(int) $m->id][$dStr] ?? '';
                if (!$key) continue;
                $def = collect($daySlotDefs[$dStr])->firstWhere('key', $key);
                if (!$def) continue;
                if ($jobdeskFilter !== 'all' && $jobdeskFilter !== 'scheduled' && $def['jobdesk'] !== $jobdeskFilter) continue;
                if ($def['penempatan'] === 'Gerbang Belakang') {
                    return true;
                }
            }
            return false;
        })->values();

        $isDailyMode = $dayFilter !== 'all' && $displayDays->count() === 1;
        $dailyFrontRows = collect();
        $dailyBackRows = collect();
        if ($isDailyMode) {
            $targetDateStr = $displayDays->first()->toDateString();
            $filteredIds = $filteredMembers->pluck('id')->flip();
            $dayRecs = $weekRecords->filter(fn ($r) => Carbon::parse($r->tanggal)->toDateString() === $targetDateStr)
                ->filter(fn ($r) => $r->user_id && $filteredIds->has($r->user_id))
                ->filter(function ($r) use ($jobdeskFilter) {
                    if ($jobdeskFilter === 'all' || $jobdeskFilter === 'scheduled') return true;
                    return $r->jobdesk === $jobdeskFilter;
                })
                ->sortBy('jobdesk')
                ->values();

            $dailyFrontRows = $dayRecs->filter(fn ($r) => in_array($r->penempatan, ['Gerbang Depan', 'Parkiran'], true))->values();
            $dailyBackRows = $dayRecs->filter(fn ($r) => $r->penempatan === 'Gerbang Belakang')->values();
        }

        $indoDayNames = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat'];
        $indoShortMonths = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];

        return [
            'today'             => $today,
            'baseDate'          => $baseDate,
            'weekStart'         => $weekStart,
            'allWeekDays'       => $allWeekDays,
            'displayDays'       => $displayDays,
            'dayFilter'         => $dayFilter,
            'angkatanFilter'    => $angkatanFilter,
            'jobdeskFilter'     => $jobdeskFilter,
            'searchFilter'      => $searchFilter,
            'angkatanOptions'   => $angkatanOptions,
            'jobdeskOptions'    => $jobdeskOptions,
            'daySlotDefs'       => $daySlotDefs,
            'activeMembers'     => $activeMembers,
            'filteredMembers'   => $filteredMembers,
            'frontMembers'      => $frontMembers,
            'backMembers'       => $backMembers,
            'isDailyMode'       => $isDailyMode,
            'dailyFrontRows'    => $dailyFrontRows,
            'dailyBackRows'     => $dailyBackRows,
            'indoDayNames'      => $indoDayNames,
            'indoShortMonths'   => $indoShortMonths,
            'memberAssignments' => $memberAssignments,
            'piket_hari_ini'    => $piket_hari_ini,
            'canManagePiket'    => $canManagePiket,
            'isFiltered'        => $isFiltered,
        ];
    }

    public function index(Request $request)
    {
        return view('piket.index', $this->buildMatrixData($request));
    }

    public function manage(Request $request)
    {
        $this->authorizeManage();
        return view('piket.manage', $this->buildMatrixData($request));
    }

    public function saveMatrix(Request $request)
    {
        $this->authorizeManage();

        $validated = $request->validate([
            'week_start'            => 'required|date',
            'dates'                 => 'nullable|array',
            'dates.*'               => 'date',
            'matrix'                => 'nullable|array',
            'matrix_json'           => 'nullable|string',
            'visible_user_ids'      => 'nullable|array',
            'visible_user_ids_json' => 'nullable|string',
            'is_filtered'           => 'nullable|boolean',
        ]);

        $activeMembers = User::whereHas('jabatan', fn ($q) => $q->whereNotIn('kelompok', ['warga', 'pembina']))
            ->where('is_aktif', 1)
            ->get()
            ->keyBy('id');

        $submittedMatrix = $validated['matrix'] ?? [];
        if (!empty($validated['matrix_json'])) {
            $decoded = json_decode($validated['matrix_json'], true);
            if (is_array($decoded)) {
                $submittedMatrix = $decoded;
            }
        }

        $visibleIdsInput = $validated['visible_user_ids'] ?? [];
        if (!empty($validated['visible_user_ids_json'])) {
            $decodedIds = json_decode($validated['visible_user_ids_json'], true);
            if (is_array($decodedIds)) {
                $visibleIdsInput = $decodedIds;
            }
        }

        $dates = collect($validated['dates'] ?? [])->map(fn ($d) => Carbon::parse($d)->toDateString())->unique()->values();
        if ($dates->isEmpty()) {
            return back()->with('error', 'Tanggal jadwal tidak valid.');
        }

        $isFiltered = (bool) ($validated['is_filtered'] ?? false);
        $visibleIds = collect($visibleIdsInput)->map(fn ($id) => (int) $id)->filter()->values()->all();

        $savedCount = 0;

        DB::transaction(function () use ($dates, $submittedMatrix, $activeMembers, $isFiltered, $visibleIds, &$savedCount) {
            foreach ($dates as $dateStr) {
                $date = Carbon::parse($dateStr);
                $isTuesday = $date->dayOfWeek === Carbon::TUESDAY;
                $slotDefs = collect(self::slotDefinitions($isTuesday))->keyBy('key');

                $deleteQuery = PiketGds::whereDate('tanggal', $dateStr);
                if ($isFiltered && count($visibleIds) > 0) {
                    $deleteQuery->whereIn('user_id', $visibleIds);
                }
                $deleteQuery->delete();

                $slotCounts = [];
                if ($isFiltered) {
                    $remaining = PiketGds::whereDate('tanggal', $dateStr)->get();
                    foreach ($remaining as $rec) {
                        $matchedDef = $slotDefs->first(fn ($d) => $d['jobdesk'] === $rec->jobdesk && $d['penempatan'] === $rec->penempatan);
                        if ($matchedDef) {
                            $slotCounts[$matchedDef['key']] = ($slotCounts[$matchedDef['key']] ?? 0) + 1;
                        }
                    }
                }

                $daySelections = $submittedMatrix[$dateStr] ?? [];
                if (!is_array($daySelections)) {
                    continue;
                }

                foreach ($daySelections as $uid => $slotKey) {
                    if (!$slotKey) {
                        continue;
                    }
                    $member = $activeMembers->get((int) $uid);
                    $def = $slotDefs->get($slotKey);
                    if (!$member || !$def) {
                        continue;
                    }
                    if (!$this->isMemberEligibleForSlot($member, $def['pool'])) {
                        continue;
                    }

                    $currentCount = $slotCounts[$slotKey] ?? 0;
                    if ($currentCount >= $def['count']) {
                        continue;
                    }

                    PiketGds::create([
                        'user_id'    => $member->id,
                        'tanggal'    => $dateStr,
                        'hari'       => $date->isoFormat('dddd'),
                        'shift'      => 'Pagi',
                        'jobdesk'    => $def['jobdesk'],
                        'penempatan' => $def['penempatan'],
                    ]);

                    $slotCounts[$slotKey] = $currentCount + 1;
                    $savedCount++;
                }
            }
        });

        $redirectParams = array_filter([
            'date'     => $validated['week_start'],
            'day'      => $request->input('return_day', 'all'),
            'angkatan' => $request->input('return_angkatan', 'all'),
            'jobdesk'  => $request->input('return_jobdesk', 'all'),
            'q'        => $request->input('return_q', ''),
        ], fn ($v) => $v !== null && $v !== '');

        return redirect('/piket/manage?' . http_build_query($redirectParams))
            ->with('success', "Jadwal piket GDS berhasil disimpan ({$savedCount} penugasan tersimpan).");
    }

    public function destroy($id)
    {
        $this->authorizeManage();
        PiketGds::findOrFail($id)->delete();
        return back()->with('success', 'Jadwal piket GDS berhasil dihapus.');
    }

    public function mySchedule()
    {
        $user = Auth::user();
        if (!$user || !$user->canBeScheduledInGds()) {
            abort(403, 'Halaman Jadwal Piketku hanya untuk pengurus aktif yang dapat dijadwalkan GDS.');
        }

        $piket = PiketGds::with('user')
            ->where('user_id', $user->id)
            ->whereDate('tanggal', '>=', Carbon::today('Asia/Jakarta')->toDateString())
            ->orderBy('tanggal')
            ->take(30)
            ->get();

        return view('piket.my-schedule', compact('piket'));
    }
}
