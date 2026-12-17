<?php

namespace App\Http\Controllers;

use App\Models\LiveEvent;
use App\Models\LiveEventBagan;
use App\Models\LiveEventOption;
use App\Models\LiveEventRundown;
use App\Models\LiveEventVote;
use App\Models\SeksiBidang;
use App\Models\User;
use App\Services\TournamentBracketGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class LiveEventController extends Controller
{
    public function index(Request $request)
    {
        $statusFilter = $request->query('status', 'all');

        $query = LiveEvent::with([
            'creator',
            'seksiBidang',
            'admins',
            'rundowns',
            'bagans',
            'options' => fn ($q) => $q->select('id', 'live_event_id', 'nama_kandidat', 'jumlah_suara')->orderBy('jumlah_suara', 'desc'),
        ])->withCount(['rundowns', 'bagans', 'votes']);

        if (in_array($statusFilter, ['berlangsung', 'akan_datang', 'selesai'], true)) {
            $query->where('status', $statusFilter);
        }

        $events = $query
            ->orderByRaw("CASE status WHEN 'berlangsung' THEN 1 WHEN 'akan_datang' THEN 2 ELSE 3 END")
            ->orderBy('mulai_at', 'asc')
            ->orderBy('created_at', 'desc')
            ->get();

        $counts = [
            'total'       => LiveEvent::count(),
            'berlangsung' => LiveEvent::where('status', 'berlangsung')->count(),
            'akan_datang' => LiveEvent::where('status', 'akan_datang')->count(),
            'selesai'     => LiveEvent::where('status', 'selesai')->count(),
        ];

        return view('live-events.index', compact('events', 'statusFilter', 'counts'));
    }

    public function show($id)
    {
        $event = LiveEvent::with([
            'creator',
            'seksiBidang',
            'admins.jabatan',
            'admins.seksiBidang',
            'rundowns',
            'bagans',
            'options' => fn ($query) => $query
                ->select('id', 'live_event_id', 'nama_kandidat', 'foto', 'deskripsi', 'jumlah_suara')
                ->orderBy('jumlah_suara', 'desc'),
        ])->findOrFail($id);

        $options = $event->options;
        $total_suara = $options->sum('jumlah_suara');
        $sekbids = SeksiBidang::orderBy('nomor')->get();
        $osisMprUsers = (Auth::check() && Auth::user()->canManageLiveEvents())
            ? User::osisMpr()->with(['jabatan', 'seksiBidang'])->orderBy('name')->get(['id', 'name', 'jabatan_id', 'seksi_bidang_id'])
            : collect();

        $sudah_vote = false;
        if ($event->is_voting_aktif && Auth::check()) {
            $sudah_vote = LiveEventVote::where('live_event_id', $id)
                ->where('user_id', Auth::id())
                ->exists();
        }

        $generator = app(TournamentBracketGenerator::class);
        $bagans = $event->isPerlombaan() ? $event->bagans : collect();
        $bracketData = $this->prepareBracketViewData($event, $bagans, $generator);

        return view('live-events.show', array_merge(
            compact('event', 'options', 'total_suara', 'sudah_vote', 'sekbids', 'osisMprUsers'),
            $bracketData
        ));
    }

    private function prepareBracketViewData(LiveEvent $event, $bagans, TournamentBracketGenerator $generator): array
    {
        $format = $event->bagan_format;
        if (!$event->isPerlombaan() || $bagans->isEmpty()) {
            return [
                'bracketFormat'   => $format,
                'leagueStandings' => collect(),
                'leagueRounds'    => collect(),
                'swissStandings'  => collect(),
                'swissRounds'     => collect(),
                'groupStages'     => collect(),
                'upperRounds'     => collect(),
                'lowerRounds'     => collect(),
                'grandFinalMatch' => null,
                'thirdPlaceMatch' => null,
            ];
        }

        if (!$format) {
            if ($bagans->where('bracket_group', 'lower')->isNotEmpty()) {
                $format = 'double_elimination';
            } elseif ($bagans->filter(fn ($m) => str_starts_with((string) $m->bracket_group, 'grup_'))->isNotEmpty()) {
                $format = 'group_knockout';
            } elseif ($bagans->where('bracket_group', 'league')->isNotEmpty()) {
                $format = 'round_robin';
            } elseif ($bagans->where('bracket_group', 'swiss')->isNotEmpty()) {
                $format = 'swiss';
            } else {
                $format = 'single_elimination';
            }
        }

        $explicitTeams = $event->bagan_config['teams'] ?? null;

        $leagueRounds = $format === 'round_robin'
            ? $bagans->groupBy('round_number')->sortKeys()
            : collect();
        $leagueStandings = $format === 'round_robin'
            ? $generator->computeStandings($bagans, $explicitTeams)
            : collect();

        $swissRounds = $format === 'swiss'
            ? $bagans->groupBy('round_number')->sortKeys()
            : collect();
        $swissStandings = $format === 'swiss'
            ? $generator->computeStandings($bagans, $explicitTeams)
            : collect();

        $groupStages = collect();
        if ($format === 'group_knockout') {
            $groupStages = $bagans
                ->filter(fn ($m) => str_starts_with((string) $m->bracket_group, 'grup_'))
                ->groupBy('bracket_group')
                ->sortKeys()
                ->map(function ($matches, $key) use ($generator) {
                    $label = 'Grup ' . str_replace('grup_', '', (string) $key);
                    return [
                        'key'      => $key,
                        'label'    => $label,
                        'standings'=> $generator->computeStandings($matches),
                        'rounds'   => $matches->groupBy('round_number')->sortKeys(),
                    ];
                });
        }

        $upperRounds = $bagans
            ->whereIn('bracket_group', ['main', 'upper', 'knockout'])
            ->groupBy('round_number')
            ->sortKeys();

        $lowerRounds = $bagans
            ->where('bracket_group', 'lower')
            ->groupBy('round_number')
            ->sortKeys();

        $grandFinalMatch = $bagans->firstWhere('bracket_group', 'grand_final');
        $thirdPlaceMatch = $bagans->firstWhere('bracket_group', 'third_place');

        return [
            'bracketFormat'   => $format,
            'leagueStandings' => $leagueStandings,
            'leagueRounds'    => $leagueRounds,
            'swissStandings'  => $swissStandings,
            'swissRounds'     => $swissRounds,
            'groupStages'     => $groupStages,
            'upperRounds'     => $upperRounds,
            'lowerRounds'     => $lowerRounds,
            'grandFinalMatch' => $grandFinalMatch,
            'thirdPlaceMatch' => $thirdPlaceMatch,
        ];
    }

    private function parseTeamsInput(?string $rawList, ?int $autoCount): array
    {
        $teams = collect(preg_split('/[\r\n,;]+/', (string) $rawList))
            ->map(fn ($t) => trim((string) $t))
            ->filter(fn ($t) => $t !== '')
            ->unique()
            ->values()
            ->all();

        if (empty($teams) && $autoCount && $autoCount >= 2 && $autoCount <= 64) {
            for ($i = 1; $i <= $autoCount; $i++) {
                $teams[] = 'Tim ' . $i;
            }
        }

        return $teams;
    }

    private function authorizeManageLiveEvent(): void
    {
        if (!Auth::check() || !Auth::user()->canManageLiveEvents()) {
            abort(403, 'Hanya Dewan Harian (Ketua Umum, Ketua 1, Ketua 2) atau Pembina OSIS yang dapat membuat, menghapus, atau menunjuk admin event.');
        }
    }

    private function authorizeManageEvent(LiveEvent $event): void
    {
        if (!Auth::check() || !Auth::user()->canManageEvent($event)) {
            abort(403, 'Anda tidak ditugaskan sebagai Pembina, Ketua, atau Admin Panitia pada event ini.');
        }
    }

    private function resolveValidAdminIds(array $rawIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $rawIds), fn ($v) => $v > 0)));
        if (empty($ids)) {
            return [];
        }

        return User::osisMpr()->whereIn('id', $ids)->pluck('id')->all();
    }

    public function create()
    {
        $this->authorizeManageLiveEvent();
        $sekbids = SeksiBidang::orderBy('nomor')->get();
        $osisMprUsers = User::osisMpr()
            ->with(['jabatan', 'seksiBidang'])
            ->orderBy('name')
            ->get(['id', 'name', 'jabatan_id', 'seksi_bidang_id']);

        return view('live-events.create', compact('sekbids', 'osisMprUsers'));
    }

    public function store(Request $request)
    {
        $this->authorizeManageLiveEvent();

        $enableVoting = $request->boolean('is_voting_aktif');
        $jenisAllowed = 'event_sekolah,lomba_turnamen,seminar_workshop,upacara_peringatan,pemilu,lomba,voting_umum';

        $rules = [
            'judul'            => 'required|min:5|max:180',
            'tagline'          => 'nullable|string|max:255',
            'jenis'            => "required|in:{$jenisAllowed}",
            'status'           => 'nullable|in:akan_datang,berlangsung,selesai',
            'seksi_bidang_id'  => 'nullable|integer|exists:seksi_bidangs,id',
            'lokasi'           => 'nullable|string|max:180',
            'deskripsi'        => 'nullable|string',
            'mulai_at'         => 'nullable|date',
            'selesai_at'       => 'nullable|date',
            'link_pendaftaran' => 'nullable|url|max:255',
            'admin_ids'        => 'nullable|array',
            'admin_ids.*'      => 'integer|exists:users,id',
            'auto_bagan'       => 'nullable|boolean',
            'bagan_format'     => 'nullable|in:single_elimination,double_elimination,round_robin,group_knockout,swiss',
            'team_count'       => 'nullable|integer|min:2|max:64',
            'teams_text'       => 'nullable|string',
        ];

        if ($enableVoting) {
            $rules['kandidat'] = 'required|array|min:2';
            $rules['kandidat.*'] = 'required|string|min:2';
        }

        $request->validate($rules);

        $event = DB::transaction(function () use ($request, $enableVoting) {
            $event = LiveEvent::create([
                'judul'            => $request->judul,
                'tagline'          => $request->tagline,
                'deskripsi'        => $request->deskripsi,
                'jenis'            => $request->jenis,
                'seksi_bidang_id'  => $request->filled('seksi_bidang_id') ? (int) $request->seksi_bidang_id : null,
                'lokasi'           => $request->lokasi,
                'status'           => $request->input('status', 'akan_datang'),
                'is_voting_aktif'  => $enableVoting,
                'mulai_at'         => $request->mulai_at,
                'selesai_at'       => $request->selesai_at,
                'link_pendaftaran' => $request->link_pendaftaran,
                'user_id'          => Auth::id(),
            ]);

            $rJudul = $request->input('rundown_judul', []);
            $rMulai = $request->input('rundown_waktu_mulai', []);
            $rSelesai = $request->input('rundown_waktu_selesai', []);
            $rLokasi = $request->input('rundown_lokasi', []);
            $rPengisi = $request->input('rundown_pengisi', []);
            $urutanR = 1;
            foreach ($rJudul as $idx => $judulSesi) {
                if (trim((string) $judulSesi) === '') {
                    continue;
                }
                LiveEventRundown::create([
                    'live_event_id' => $event->id,
                    'urutan'        => $urutanR++,
                    'waktu_mulai'   => trim((string) ($rMulai[$idx] ?? '07:00')) ?: '07:00',
                    'waktu_selesai' => trim((string) ($rSelesai[$idx] ?? '')) ?: null,
                    'judul_sesi'    => trim((string) $judulSesi),
                    'lokasi_sesi'   => trim((string) ($rLokasi[$idx] ?? '')) ?: null,
                    'pengisi_acara' => trim((string) ($rPengisi[$idx] ?? '')) ?: null,
                ]);
            }

            if ($event->isPerlombaan() && $request->boolean('auto_bagan') && $request->filled('bagan_format')) {
                $teams = $this->parseTeamsInput(
                    $request->input('teams_text'),
                    $request->filled('team_count') ? (int) $request->input('team_count') : null
                );

                if (count($teams) >= 2) {
                    app(TournamentBracketGenerator::class)->generate(
                        $event,
                        $request->input('bagan_format'),
                        $teams,
                        [
                            'shuffle'           => $request->boolean('bagan_shuffle'),
                            'third_place'       => $request->boolean('bagan_third_place'),
                            'group_count'       => $request->input('bagan_group_count', 'auto'),
                            'advance_per_group' => (int) $request->input('bagan_advance_per_group', 2),
                            'swiss_rounds'      => $request->input('bagan_swiss_rounds'),
                        ]
                    );
                }
            }

            $adminIds = $this->resolveValidAdminIds($request->input('admin_ids', []));
            if (!empty($adminIds)) {
                $event->admins()->sync($adminIds);
            }

            if ($enableVoting) {
                foreach ($request->input('kandidat', []) as $nama) {
                    if (trim((string) $nama) !== '') {
                        LiveEventOption::create([
                            'live_event_id' => $event->id,
                            'nama_kandidat' => trim((string) $nama),
                            'jumlah_suara'  => 0,
                        ]);
                    }
                }
            }

            return $event;
        });

        return redirect('/live-events/' . $event->id)->with('success', 'Event sekolah beserta rundown & bagan berhasil dipublikasikan!');
    }

    public function update(Request $request, $id)
    {
        $event = LiveEvent::findOrFail($id);
        $this->authorizeManageEvent($event);

        $data = $request->validate([
            'judul'            => 'required|min:5|max:180',
            'tagline'          => 'nullable|string|max:255',
            'jenis'            => 'required|in:event_sekolah,lomba_turnamen,seminar_workshop,upacara_peringatan,pemilu,lomba,voting_umum',
            'status'           => 'required|in:akan_datang,berlangsung,selesai',
            'seksi_bidang_id'  => 'nullable|integer|exists:seksi_bidangs,id',
            'lokasi'           => 'nullable|string|max:180',
            'deskripsi'        => 'nullable|string',
            'mulai_at'         => 'nullable|date',
            'selesai_at'       => 'nullable|date',
            'link_pendaftaran' => 'nullable|url|max:255',
            'admin_ids'        => 'nullable|array',
            'admin_ids.*'      => 'integer|exists:users,id',
        ]);

        unset($data['admin_ids']);
        $data['seksi_bidang_id'] = $request->filled('seksi_bidang_id') ? (int) $request->seksi_bidang_id : null;

        if (Auth::user()->canManageLiveEvents()) {
            $data['is_voting_aktif'] = $request->boolean('is_voting_aktif');
            if ($request->has('admin_ids_submitted')) {
                $event->admins()->sync($this->resolveValidAdminIds($request->input('admin_ids', [])));
            }
        }

        $event->update($data);
        if (!$event->isPerlombaan()) {
            app(TournamentBracketGenerator::class)->clearBagans($event);
            $event->update(['bagan_format' => null, 'bagan_config' => null]);
        }

        return back()->with('success', 'Informasi event berhasil diperbarui.');
    }

    public function syncAdmins(Request $request, $id)
    {
        $this->authorizeManageLiveEvent();
        $event = LiveEvent::findOrFail($id);

        $request->validate([
            'admin_ids'   => 'nullable|array',
            'admin_ids.*' => 'integer|exists:users,id',
        ]);

        $adminIds = $this->resolveValidAdminIds($request->input('admin_ids', []));
        $event->admins()->sync($adminIds);

        return back()->with('success', 'Daftar Admin Panitia event berhasil diperbarui (' . count($adminIds) . ' anggota).');
    }

    public function destroy($id)
    {
        $this->authorizeManageLiveEvent();
        $event = LiveEvent::findOrFail($id);
        app(TournamentBracketGenerator::class)->clearBagans($event);
        $event->delete();
        return redirect('/live-events')->with('success', 'Event berhasil dihapus.');
    }

    public function storeRundown(Request $request, $id)
    {
        $event = LiveEvent::findOrFail($id);
        $this->authorizeManageEvent($event);

        $data = $request->validate([
            'waktu_mulai'   => 'required|string|max:20',
            'waktu_selesai' => 'nullable|string|max:20',
            'judul_sesi'    => 'required|string|min:3|max:180',
            'lokasi_sesi'   => 'nullable|string|max:120',
            'pengisi_acara' => 'nullable|string|max:150',
            'keterangan'    => 'nullable|string',
        ]);

        $nextUrutan = ((int) $event->rundowns()->max('urutan')) + 1;
        $data['live_event_id'] = $event->id;
        $data['urutan'] = $nextUrutan;

        LiveEventRundown::create($data);
        return back()->with('success', 'Sesi rundown ditambahkan.');
    }

    public function destroyRundown($id, $rundownId)
    {
        $event = LiveEvent::findOrFail($id);
        $this->authorizeManageEvent($event);
        LiveEventRundown::where('live_event_id', $id)->where('id', $rundownId)->firstOrFail()->delete();
        return back()->with('success', 'Sesi rundown dihapus.');
    }

    public function generateBagan(Request $request, $id)
    {
        $event = LiveEvent::findOrFail($id);
        $this->authorizeManageEvent($event);

        if (!$event->isPerlombaan()) {
            return back()->with('error', 'Bagan turnamen hanya tersedia untuk event berjenis Lomba & Turnamen.');
        }

        $request->validate([
            'bagan_format'            => 'required|in:single_elimination,double_elimination,round_robin,group_knockout,swiss',
            'teams_text'              => 'nullable|string',
            'team_count'              => 'nullable|integer|min:2|max:64',
            'group_count'             => 'nullable|string|max:10',
            'advance_per_group'       => 'nullable|integer|in:1,2',
            'swiss_rounds'            => 'nullable|integer|min:2|max:10',
        ]);

        $teams = $this->parseTeamsInput(
            $request->input('teams_text'),
            $request->filled('team_count') ? (int) $request->input('team_count') : null
        );

        try {
            $created = app(TournamentBracketGenerator::class)->generate(
                $event,
                $request->input('bagan_format'),
                $teams,
                [
                    'shuffle'           => $request->boolean('shuffle'),
                    'third_place'       => $request->boolean('third_place'),
                    'group_count'       => $request->input('group_count', 'auto'),
                    'advance_per_group' => (int) $request->input('advance_per_group', 2),
                    'swiss_rounds'      => $request->input('swiss_rounds'),
                ]
            );
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Bagan turnamen (' . count($teams) . ' tim, ' . $created->count() . ' pertandingan) berhasil dibuat secara otomatis!');
    }

    public function syncBaganGroups($id)
    {
        $event = LiveEvent::findOrFail($id);
        $this->authorizeManageEvent($event);

        if (!$event->isPerlombaan()) {
            return back()->with('error', 'Bagan turnamen hanya tersedia untuk perlombaan.');
        }

        try {
            $updated = app(TournamentBracketGenerator::class)->syncGroupsToKnockout($event);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Peringkat Fase Grup ({$updated} slot pertandingan gugur) berhasil disinkronkan!");
    }

    public function nextSwissRound($id)
    {
        $event = LiveEvent::findOrFail($id);
        $this->authorizeManageEvent($event);

        if (!$event->isPerlombaan()) {
            return back()->with('error', 'Bagan turnamen hanya tersedia untuk perlombaan.');
        }

        try {
            $round = app(TournamentBracketGenerator::class)->generateNextSwissRound($event);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Ronde Swiss {$round} berhasil dibuat secara otomatis tanpa mengulang lawan!");
    }

    public function resetBagan($id)
    {
        $event = LiveEvent::findOrFail($id);
        $this->authorizeManageEvent($event);
        app(TournamentBracketGenerator::class)->clearBagans($event);
        $event->update(['bagan_format' => null, 'bagan_config' => null]);

        return back()->with('success', 'Bagan pertandingan telah dikosongkan.');
    }

    public function storeBagan(Request $request, $id)
    {
        $event = LiveEvent::findOrFail($id);
        $this->authorizeManageEvent($event);

        if (!$event->isPerlombaan()) {
            return back()->with('error', 'Bagan pertandingan hanya dapat dibuat pada event Lomba & Turnamen.');
        }

        $data = $request->validate([
            'babak_atau_kategori'  => 'required|string|max:80',
            'round_number'         => 'nullable|integer|min:1|max:20',
            'pihak_1'              => 'required|string|max:120',
            'pihak_2'              => 'required|string|max:120',
            'skor_1'               => 'nullable|string|max:20',
            'skor_2'               => 'nullable|string|max:20',
            'pemenang_atau_status' => 'nullable|string|max:120',
            'jadwal_bagan'         => 'nullable|string|max:120',
        ]);

        $data['live_event_id'] = $event->id;
        $data['tipe_bagan'] = 'match_bracket';
        $data['bracket_group'] = 'main';
        $data['round_number'] = (int) ($data['round_number'] ?? 1);
        $data['match_number'] = ((int) $event->bagans()->max('match_number')) + 1;
        $data['slot_order'] = ((int) $event->bagans()->where('round_number', $data['round_number'])->max('slot_order')) + 1;
        $data['urutan'] = ((int) $event->bagans()->max('urutan')) + 1;
        $data['match_status'] = 'pending';

        LiveEventBagan::create($data);
        return back()->with('success', 'Pertandingan ditambahkan ke bagan.');
    }

    public function updateBagan(Request $request, $id, $baganId)
    {
        $event = LiveEvent::findOrFail($id);
        $this->authorizeManageEvent($event);
        if (!$event->isPerlombaan()) {
            return back()->with('error', 'Bagan pertandingan hanya tersedia pada event Lomba & Turnamen.');
        }

        $bagan = LiveEventBagan::where('live_event_id', $id)->where('id', $baganId)->firstOrFail();

        $data = $request->validate([
            'skor_1'               => 'nullable|string|max:20',
            'skor_2'               => 'nullable|string|max:20',
            'winner_side'          => 'nullable|in:0,1,2',
            'match_status'         => 'nullable|in:pending,berlangsung,selesai',
            'jadwal_bagan'         => 'nullable|string|max:120',
            'pemenang_atau_status' => 'nullable|string|max:120',
        ]);

        $winnerSide = isset($data['winner_side']) && $data['winner_side'] !== ''
            ? (int) $data['winner_side']
            : null;

        app(TournamentBracketGenerator::class)->recordMatchResult(
            $bagan,
            $data['skor_1'] ?? null,
            $data['skor_2'] ?? null,
            $winnerSide,
            $data['match_status'] ?? 'selesai',
            $request->has('jadwal_bagan') ? ($data['jadwal_bagan'] ?? '') : null,
            $data['pemenang_atau_status'] ?? null
        );

        return back()->with('success', 'Skor & progres bagan berhasil diperbarui!');
    }

    public function destroyBagan($id, $baganId)
    {
        $event = LiveEvent::findOrFail($id);
        $this->authorizeManageEvent($event);
        $bagan = LiveEventBagan::where('live_event_id', $id)->where('id', $baganId)->firstOrFail();
        LiveEventBagan::where('live_event_id', $id)->where('next_match_id', $bagan->id)->update(['next_match_id' => null, 'next_slot' => null]);
        LiveEventBagan::where('live_event_id', $id)->where('loser_next_match_id', $bagan->id)->update(['loser_next_match_id' => null, 'loser_next_slot' => null]);
        $bagan->delete();

        return back()->with('success', 'Item pertandingan dihapus dari bagan.');
    }

    public function vote(Request $request, $id)
    {
        if (!Auth::check()) {
            return redirect('/login')->with('error', 'Login dulu untuk memilih.');
        }

        if (!Auth::user()->is_aktif) {
            abort(403, 'Akun Anda sedang dinonaktifkan.');
        }

        $event = LiveEvent::findOrFail($id);
        if (!$event->is_voting_aktif || $event->status !== 'berlangsung') {
            return back()->with('error', 'Voting pada event ini tidak aktif atau sudah berakhir.');
        }

        $request->validate(['option_id' => 'required|integer']);

        try {
            DB::transaction(function () use ($id, $request) {
                $alreadyVoted = LiveEventVote::where('live_event_id', $id)
                    ->where('user_id', Auth::id())
                    ->lockForUpdate()
                    ->exists();

                if ($alreadyVoted) {
                    throw new \RuntimeException('Kamu sudah memberikan suara.');
                }

                LiveEventOption::where('id', $request->option_id)
                    ->where('live_event_id', $id)
                    ->firstOrFail();

                LiveEventVote::create([
                    'live_event_id' => $id,
                    'option_id'     => $request->option_id,
                    'user_id'       => Auth::id(),
                ]);
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Suara berhasil diberikan!');
    }

    public function updateStatus(Request $request, $id)
    {
        $this->authorizeManageLiveEvent();
        $request->validate(['status' => 'required|in:akan_datang,berlangsung,selesai']);
        LiveEvent::findOrFail($id)->update(['status' => $request->status]);
        return back()->with('success', 'Status event diperbarui.');
    }
}
