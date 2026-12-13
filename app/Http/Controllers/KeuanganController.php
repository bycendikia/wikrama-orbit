<?php

namespace App\Http\Controllers;

use App\Exports\KeuanganExport;
use App\Models\KegiatanOsis;
use App\Models\Keuangan;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;

class KeuanganController extends Controller
{
    public function index()
    {
        // Eager load linked activity with limited columns
        $records = Keuangan::with('kegiatan:id,title,bidang_pic')
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        $total_masuk  = Keuangan::where('jenis', 'pemasukan')->sum('jumlah');
        $total_keluar = Keuangan::where('jenis', 'pengeluaran')->sum('jumlah');
        $saldo        = $total_masuk - $total_keluar;

        $kegiatanList = KegiatanOsis::select('id', 'title')
            ->orderBy('title')
            ->get();

        $kategoriBreakdown = Keuangan::selectRaw('kategori, SUM(jumlah) as total')
            ->groupBy('kategori')
            ->orderBy('total', 'desc')
            ->get();

        return view('keuangan.index', compact(
            'records',
            'total_masuk',
            'total_keluar',
            'saldo',
            'kegiatanList',
            'kategoriBreakdown'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'kegiatan_id'    => 'nullable|integer|exists:kegiatan_osis,id',
            'judul_kegiatan' => 'required|string|max:255',
            'jenis'          => 'required|in:pemasukan,pengeluaran',
            'kategori'       => 'required|string',
            'jumlah'         => 'required|integer|min:0',
            'keterangan'     => 'required|min:5',
            'bukti_foto'     => 'nullable|image|max:2048',
        ]);

        $foto = null;
        if ($request->hasFile('bukti_foto')) {
            $foto = $request->file('bukti_foto')->store('keuangan', 'public');
        }

        Keuangan::create([
            'kegiatan_id'    => $request->filled('kegiatan_id') ? (int) $request->kegiatan_id : null,
            'judul_kegiatan' => $request->judul_kegiatan,
            'jenis'          => $request->jenis,
            'kategori'       => $request->kategori,
            'jumlah'         => $request->jumlah,
            'keterangan'     => $request->keterangan,
            'bukti_foto'     => $foto,
            'dicatat_oleh'   => Auth::user()->name,
        ]);

        return redirect('/keuangan')->with('success', 'Transaksi berhasil dicatat!');
    }

    public function exportExcel()
    {
        return Excel::download(
            new KeuanganExport(),
            'laporan-keuangan-wikrama-orbit-' . now()->format('Y-m-d') . '.xlsx'
        );
    }

    public function exportPdf()
    {
        $records      = Keuangan::with('kegiatan:id,title')->orderBy('created_at', 'desc')->get();
        $total_masuk  = Keuangan::where('jenis', 'pemasukan')->sum('jumlah');
        $total_keluar = Keuangan::where('jenis', 'pengeluaran')->sum('jumlah');
        $saldo        = $total_masuk - $total_keluar;

        $pdf = Pdf::loadView('keuangan.pdf', compact('records', 'total_masuk', 'total_keluar', 'saldo'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('laporan-keuangan-wikrama-orbit-' . now()->format('Y-m-d') . '.pdf');
    }

    public function destroy($id)
    {
        Keuangan::findOrFail($id)->delete();
        return redirect('/keuangan')->with('success', 'Data transaksi dihapus.');
    }
}
