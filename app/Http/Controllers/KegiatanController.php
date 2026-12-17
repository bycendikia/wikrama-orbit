<?php

namespace App\Http\Controllers;

use App\Models\KegiatanOsis;
use App\Models\PiketGds;
use App\Models\SeksiBidang;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class KegiatanController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        if ($user->isWarga() || $user->isMpr()) {
            return redirect('/home')->with('info', 'Anda diarahkan ke halaman ringkasan.');
        }

        $tab = $request->query('tab', 'kanban'); // 'kanban', 'belum', 'selesai'
        $bidangFilter = $request->query('bidang', 'all');

        $sekbids = SeksiBidang::orderBy('nomor')->get();
        $osisMprUsers = User::with(['jabatan', 'seksiBidang', 'angkatan'])->osisMpr()->orderBy('name')->get();

        $query = KegiatanOsis::with(['seksiBidang', 'creator', 'ketuaPelaksana.jabatan', 'ketuaPelaksana.seksiBidang', 'ketuaPelaksana.angkatan']);

        if ($bidangFilter !== 'all' && is_numeric($bidangFilter)) {
            $sbId = $sekbids->firstWhere('nomor', (int) $bidangFilter)?->id;
            if ($sbId) {
                $query->where('seksi_bidang_id', $sbId);
            }
        }

        if ($tab === 'selesai') {
            $kegiatan = (clone $query)->where('status', 1)
                ->orderBy('done_time', 'desc')
                ->get();
        } elseif ($tab === 'belum') {
            $kegiatan = (clone $query)->where('status', 0)
                ->orderBy('target_selesai', 'asc')
                ->get();
        } else {
            $kegiatan = (clone $query)->orderBy('target_selesai', 'asc')->get();
        }

        $kanbanOnReview   = (clone $query)->where('kanban_status', 'on_review')->where('status', 0)->orderBy('target_selesai', 'asc')->get();
        $kanbanTodo       = (clone $query)->where('kanban_status', 'todo')->where('status', 0)->orderBy('target_selesai', 'asc')->get();
        $kanbanInProgress = (clone $query)->where('kanban_status', 'inprogress')->where('status', 0)->orderBy('target_selesai', 'asc')->get();
        $kanbanBlocked    = (clone $query)->where('kanban_status', 'blocked')->where('status', 0)->orderBy('target_selesai', 'asc')->get();
        $kanbanDone       = (clone $query)->where(function ($q) {
            $q->where('kanban_status', 'done')->orWhere('status', 1);
        })->orderBy('done_time', 'desc')->get();

        $total         = KegiatanOsis::count();
        $belum_selesai = KegiatanOsis::where('status', 0)->count();
        $selesai       = KegiatanOsis::where('status', 1)->count();
        $overdue       = KegiatanOsis::where('status', 0)
            ->where('target_selesai', '<', Carbon::now())
            ->count();

        $myNextPiket = null;
        if ($user->canBeScheduledInGds()) {
            $myNextPiket = PiketGds::where('user_id', $user->id)
                ->whereDate('tanggal', '>=', Carbon::today('Asia/Jakarta')->toDateString())
                ->orderBy('tanggal')
                ->first();
        }

        return view('dashboard.index', compact(
            'kegiatan', 'sekbids', 'osisMprUsers', 'tab', 'bidangFilter', 'total', 'belum_selesai', 'selesai', 'overdue',
            'kanbanOnReview', 'kanbanTodo', 'kanbanInProgress', 'kanbanBlocked', 'kanbanDone', 'myNextPiket'
        ));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        if (!$user->canSubmitProker()) {
            abort(403, 'Hanya Koordinator Bidang atau Pembina OSIS yang dapat mengajukan Program Kerja / Proposal.');
        }

        $osisMprIds = User::osisMpr()->pluck('id')->all();

        $request->validate([
            'title'                   => 'required|min:4',
            'penanggung_jawab'        => 'required',
            'kategori'                => 'required',
            'jenis_pengajuan'         => 'nullable|in:proker,proposal',
            'target_selesai'          => 'required|date',
            'catatan_evaluasi'        => 'required|min:15',
            'kanban_status'           => 'nullable|in:on_review,todo,inprogress,blocked,done',
            'prioritas'               => 'nullable|in:rendah,normal,tinggi,kritis',
            'seksi_bidang_id'         => 'nullable|integer|exists:seksi_bidangs,id',
            'persentase_selesai'      => 'nullable|integer|min:0|max:100',
            'ketua_pelaksana_user_id' => ['nullable', 'integer', Rule::in($osisMprIds)],
        ], [
            'ketua_pelaksana_user_id.in' => 'Ketua pelaksana harus berasal dari anggota aktif OSIS-MPR.',
        ]);

        // Koordinator usulan masuk ke 'on_review'; hanya Ketua Umum/1/2 atau Pembina bisa langsung pilih status lain
        $kanbanStatus = $user->canApproveOrMoveProker()
            ? ($request->kanban_status ?? 'on_review')
            : 'on_review';
        $isDone = ($kanbanStatus === 'done');

        $seksiBidangId = $request->filled('seksi_bidang_id')
            ? (int) $request->seksi_bidang_id
            : ($user->seksi_bidang_id ?: null);

        KegiatanOsis::create([
            'title'                => $request->title,
            'penanggung_jawab'     => $request->penanggung_jawab,
            'kategori'             => $request->kategori,
            'seksi_bidang_id'      => $seksiBidangId,
            'jenis_pengajuan'      => $request->jenis_pengajuan ?? 'proker',
            'target_selesai'       => $request->target_selesai,
            'status'               => $isDone ? 1 : 0,
            'done_time'            => $isDone ? Carbon::now() : null,
            'catatan_evaluasi'     => $request->catatan_evaluasi,
            'kanban_status'        => $kanbanStatus,
            'prioritas'            => $request->prioritas ?? 'normal',
            'persentase_selesai'      => $user->canApproveOrMoveProker()
                ? ($request->persentase_selesai ?? ($isDone ? 100 : 0))
                : 0,
            'ketua_pelaksana_user_id' => $request->filled('ketua_pelaksana_user_id') ? (int) $request->ketua_pelaksana_user_id : null,
            'created_by'              => $user->id,
        ]);

        return redirect('/dashboard')->with('success', 'Usulan kegiatan berhasil dikirim ke On Review!');
    }

    public function edit($id)
    {
        if (!Auth::user()->canApproveOrMoveProker()) {
            abort(403, 'Hanya Ketua Umum, Ketua 1, Ketua 2, atau Pembina yang dapat mengubah program kerja.');
        }
        $kegiatan = KegiatanOsis::with(['seksiBidang', 'ketuaPelaksana'])->findOrFail($id);
        $sekbids = SeksiBidang::orderBy('nomor')->get();
        $osisMprUsers = User::with(['jabatan', 'seksiBidang', 'angkatan'])->osisMpr()->orderBy('name')->get();
        if ($kegiatan->ketuaPelaksana && !$osisMprUsers->contains('id', $kegiatan->ketuaPelaksana->id)) {
            $osisMprUsers->prepend($kegiatan->ketuaPelaksana);
        }
        return view('dashboard.edit', compact('kegiatan', 'sekbids', 'osisMprUsers'));
    }

    public function update(Request $request, $id)
    {
        if (!Auth::user()->canApproveOrMoveProker()) {
            abort(403, 'Hanya Ketua Umum, Ketua 1, Ketua 2, atau Pembina yang dapat mengubah program kerja.');
        }
        $kegiatan = KegiatanOsis::findOrFail($id);
        $allowedIds = User::osisMpr()->pluck('id')->all();
        if ($kegiatan->ketua_pelaksana_user_id && !in_array($kegiatan->ketua_pelaksana_user_id, $allowedIds, true)) {
            $allowedIds[] = $kegiatan->ketua_pelaksana_user_id;
        }

        $request->validate([
            'title'                   => 'required|min:4',
            'penanggung_jawab'        => 'required',
            'kategori'                => 'required',
            'target_selesai'          => 'required|date',
            'catatan_evaluasi'        => 'required|min:15',
            'kanban_status'           => 'nullable|in:on_review,todo,inprogress,blocked,done',
            'prioritas'               => 'nullable|in:rendah,normal,tinggi,kritis',
            'seksi_bidang_id'         => 'nullable|integer|exists:seksi_bidangs,id',
            'persentase_selesai'      => 'nullable|integer|min:0|max:100',
            'ketua_pelaksana_user_id' => ['nullable', 'integer', Rule::in($allowedIds)],
        ], [
            'ketua_pelaksana_user_id.in' => 'Ketua pelaksana harus berasal dari anggota aktif OSIS-MPR.',
        ]);

        $kanbanStatus = $request->kanban_status ?? $kegiatan->kanban_status ?? 'on_review';
        $isDone = ($kanbanStatus === 'done');

        $kegiatan->update([
            'title'                   => $request->title,
            'penanggung_jawab'        => $request->penanggung_jawab,
            'kategori'                => $request->kategori,
            'seksi_bidang_id'         => $request->filled('seksi_bidang_id') ? (int) $request->seksi_bidang_id : null,
            'target_selesai'          => $request->target_selesai,
            'catatan_evaluasi'        => $request->catatan_evaluasi,
            'kanban_status'           => $kanbanStatus,
            'prioritas'               => $request->prioritas ?? $kegiatan->prioritas ?? 'normal',
            'persentase_selesai'      => $request->persentase_selesai ?? $kegiatan->persentase_selesai ?? 0,
            'ketua_pelaksana_user_id' => $request->filled('ketua_pelaksana_user_id') ? (int) $request->ketua_pelaksana_user_id : null,
            'status'                  => $isDone ? 1 : 0,
            'done_time'               => $isDone ? ($kegiatan->done_time ?? Carbon::now()) : null,
        ]);

        return redirect('/dashboard')->with('success', 'Data kegiatan berhasil diperbarui!');
    }

    public function updateKanban(Request $request, $id)
    {
        if (!Auth::user()->canApproveOrMoveProker()) {
            abort(403, 'Hanya Ketua Umum, Ketua 1, Ketua 2, atau Pembina yang dapat memindahkan status proker.');
        }
        $request->validate([
            'kanban_status'      => 'required|in:on_review,todo,inprogress,blocked,done',
            'persentase_selesai' => 'nullable|integer|min:0|max:100',
        ]);

        $kegiatan = KegiatanOsis::findOrFail($id);
        $isDone = ($request->kanban_status === 'done');

        $data = [
            'kanban_status' => $request->kanban_status,
            'status'        => $isDone ? 1 : 0,
            'done_time'     => $isDone ? Carbon::now() : null,
        ];

        if ($request->filled('persentase_selesai')) {
            $data['persentase_selesai'] = (int) $request->persentase_selesai;
        } elseif ($isDone) {
            $data['persentase_selesai'] = 100;
        }

        $kegiatan->update($data);

        return back()->with('success', "Status proker '{$kegiatan->title}' berhasil diperbarui!");
    }

    public function toggleStatus($id)
    {
        if (!Auth::user()->canApproveOrMoveProker()) {
            abort(403, 'Hanya Ketua Umum, Ketua 1, Ketua 2, atau Pembina yang dapat mengubah status selesai.');
        }
        $kegiatan = KegiatanOsis::findOrFail($id);

        if ($kegiatan->status == 0) {
            $kegiatan->status             = 1;
            $kegiatan->kanban_status      = 'done';
            $kegiatan->persentase_selesai = 100;
            $kegiatan->done_time          = Carbon::now();
            $kegiatan->save();
            return back()->with('success', 'Kegiatan berhasil ditandai selesai!');
        } else {
            $kegiatan->status             = 0;
            $kegiatan->kanban_status      = 'inprogress';
            $kegiatan->done_time          = null;
            $kegiatan->save();
            return back()->with('success', 'Kegiatan berhasil dikembalikan ke Belum Selesai.');
        }
    }

    public function feedback(Request $request, $id)
    {
        $user = Auth::user();
        if (!$user->canGiveProkerFeedback()) {
            abort(403, 'Hanya Pembina OSIS atau Dewan Penasihat yang dapat memberikan masukan.');
        }

        $request->validate([
            'masukan' => 'required|string|min:5',
        ]);

        $kegiatan = KegiatanOsis::findOrFail($id);
        if ($user->isPembina()) {
            $kegiatan->masukan_pembina = $request->masukan;
        } else {
            $kegiatan->masukan_penasihat = $request->masukan;
        }
        $kegiatan->save();

        return back()->with('success', 'Masukan untuk proker berhasil disimpan.');
    }

    public function destroy($id)
    {
        if (!Auth::user()->canDeleteProker()) {
            abort(403, 'Hanya Ketua Umum, Ketua 1, Ketua 2, atau Pembina yang dapat menghapus program kerja.');
        }
        KegiatanOsis::findOrFail($id)->delete();
        return redirect('/dashboard')->with('success', 'Data kegiatan berhasil dihapus!');
    }
}
