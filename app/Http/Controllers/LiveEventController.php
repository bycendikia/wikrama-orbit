<?php

namespace App\Http\Controllers;

use App\Models\LiveEvent;
use App\Models\LiveEventOption;
use App\Models\LiveEventVote;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class LiveEventController extends Controller
{
    public function index()
    {
        // Eager loading with constrained columns to prevent N+1 queries
        $events = LiveEvent::with([
            'options' => fn ($query) => $query
                ->select('id', 'live_event_id', 'nama_kandidat', 'jumlah_suara')
                ->orderBy('jumlah_suara', 'desc'),
        ])
            ->withCount('votes')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('live-events.index', compact('events'));
    }

    public function show($id)
    {
        $event = LiveEvent::with([
            'options' => fn ($query) => $query
                ->select('id', 'live_event_id', 'nama_kandidat', 'foto', 'deskripsi', 'jumlah_suara')
                ->orderBy('jumlah_suara', 'desc'),
        ])->findOrFail($id);

        $options = $event->options;
        $total_suara = $options->sum('jumlah_suara');

        $sudah_vote = false;
        if (Auth::check()) {
            $sudah_vote = LiveEventVote::where('live_event_id', $id)
                ->where('voter_username', Auth::user()->username)
                ->exists();
        }

        return view('live-events.show', compact('event', 'options', 'total_suara', 'sudah_vote'));
    }

    public function create()
    {
        return view('live-events.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'judul'       => 'required|min:5',
            'jenis'       => 'required|in:pemilu,lomba,voting_umum',
            'deskripsi'   => 'nullable',
            'mulai_at'    => 'nullable|date',
            'selesai_at'  => 'nullable|date',
            'kandidat'    => 'required|array|min:2',
            'kandidat.*'  => 'required|string|min:2',
        ]);

        // Atomic creation of event + options across 2 tables
        $event = DB::transaction(function () use ($request) {
            $event = LiveEvent::create([
                'judul'       => $request->judul,
                'deskripsi'   => $request->deskripsi,
                'jenis'       => $request->jenis,
                'status'      => 'akan_datang',
                'mulai_at'    => $request->mulai_at,
                'selesai_at'  => $request->selesai_at,
                'dibuat_oleh' => Auth::user()->name,
            ]);

            foreach ($request->kandidat as $nama) {
                if (trim($nama)) {
                    LiveEventOption::create([
                        'live_event_id' => $event->id,
                        'nama_kandidat' => trim($nama),
                        'jumlah_suara'  => 0,
                    ]);
                }
            }

            return $event;
        });

        return redirect('/live-events/' . $event->id)->with('success', 'Event berhasil dibuat!');
    }

    public function vote(Request $request, $id)
    {
        if (!Auth::check()) {
            return redirect('/login')->with('error', 'Login dulu untuk memilih.');
        }

        $event = LiveEvent::findOrFail($id);
        if ($event->status !== 'berlangsung') {
            return back()->with('error', 'Voting belum/sudah tidak aktif.');
        }

        $request->validate(['option_id' => 'required|integer']);

        try {
            // DB transaction + SQL trigger trg_increment_vote_after_insert
            // ensures atomic insert into live_event_votes and tally update on live_event_options
            DB::transaction(function () use ($id, $request) {
                $alreadyVoted = LiveEventVote::where('live_event_id', $id)
                    ->where('voter_username', Auth::user()->username)
                    ->lockForUpdate()
                    ->exists();

                if ($alreadyVoted) {
                    throw new \RuntimeException('Kamu sudah memberikan suara.');
                }

                LiveEventOption::where('id', $request->option_id)
                    ->where('live_event_id', $id)
                    ->firstOrFail();

                LiveEventVote::create([
                    'live_event_id'  => $id,
                    'option_id'      => $request->option_id,
                    'voter_username' => Auth::user()->username,
                    'voter_name'     => Auth::user()->name,
                ]);
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Suara berhasil diberikan!');
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate(['status' => 'required|in:akan_datang,berlangsung,selesai']);
        LiveEvent::findOrFail($id)->update(['status' => $request->status]);
        return back()->with('success', 'Status event diperbarui.');
    }
}
