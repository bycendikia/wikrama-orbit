<?php

namespace App\Http\Controllers;

use App\Models\Aspirasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AspirasiController extends Controller
{
    public function index(Request $request)
    {
        $statusFilter = $request->query('status', 'all');

        $query = Aspirasi::with(['pengirim.jabatan', 'penanggap.jabatan'])
            ->where('is_publik', 1);

        if (in_array($statusFilter, ['menunggu', 'diproses', 'selesai'], true)) {
            $query->where('status', $statusFilter);
        }

        $aspirasi = $query->orderBy('created_at', 'desc')->paginate(15)->withQueryString();

        $counts = [
            'total'    => Aspirasi::where('is_publik', 1)->count(),
            'menunggu' => Aspirasi::where('is_publik', 1)->where('status', 'menunggu')->count(),
            'diproses' => Aspirasi::where('is_publik', 1)->where('status', 'diproses')->count(),
            'selesai'  => Aspirasi::where('is_publik', 1)->where('status', 'selesai')->count(),
        ];

        return view('aspirasi.index', compact('aspirasi', 'statusFilter', 'counts'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'judul' => 'required|min:5|max:150',
            'isi'   => 'required|min:20',
        ]);

        Aspirasi::create([
            'user_id'   => Auth::id(),
            'judul'     => $request->judul,
            'isi'       => $request->isi,
            'status'    => 'menunggu',
            'is_publik' => 1,
        ]);

        return redirect('/aspirasi')->with('success', 'Aspirasi berhasil disampaikan kepada MPR!');
    }

    public function update(Request $request, $id)
    {
        if (!Auth::user()->canReplyAspirasi()) {
            abort(403, 'Hanya MPR atau Pembina yang dapat menanggapi aspirasi siswa.');
        }

        $request->validate([
            'status'    => 'required|in:menunggu,diproses,selesai',
            'tanggapan' => 'nullable|min:10',
        ]);

        $aspirasi = Aspirasi::findOrFail($id);
        $aspirasi->update([
            'status'                  => $request->status,
            'tanggapan'               => $request->tanggapan,
            'ditanggapi_oleh_user_id' => $request->filled('tanggapan') ? Auth::id() : $aspirasi->ditanggapi_oleh_user_id,
        ]);

        return redirect('/aspirasi')->with('success', 'Tanggapan berhasil disimpan.');
    }

    public function destroy($id)
    {
        if (!Auth::user()->canReplyAspirasi()) {
            abort(403, 'Hanya MPR atau Pembina yang dapat menghapus aspirasi.');
        }

        Aspirasi::findOrFail($id)->delete();
        return redirect('/aspirasi')->with('success', 'Aspirasi dihapus.');
    }
}
