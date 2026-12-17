<?php

namespace App\Http\Controllers;

use App\Models\KegiatanOsis;
use App\Models\SeksiBidang;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OrganisasiController extends Controller
{
    public function index()
    {
        SeksiBidang::ensureDefaults();

        $pembina = User::whereHas('jabatan', fn ($q) => $q->where('kelompok', 'pembina'))
            ->where('is_aktif', 1)->get();
        $dewan_penasihat = User::whereHas('jabatan', fn ($q) => $q->where('kelompok', 'dewan_penasihat'))
            ->where('is_aktif', 1)->get();
        $mpr = User::whereHas('jabatan', fn ($q) => $q->where('kelompok', 'mpr'))
            ->where('is_aktif', 1)->get();
        $dewan_harian = User::whereHas('jabatan', fn ($q) => $q->where('kelompok', 'dewan_harian'))
            ->where('is_aktif', 1)->get();
        $koordinator = User::whereHas('jabatan', fn ($q) => $q->where('kelompok', 'koordinator_bidang'))
            ->where('is_aktif', 1)->orderBy('seksi_bidang_id')->get();
        $sekbids = SeksiBidang::orderBy('nomor')->get();
        $arsip = User::where('is_aktif', 0)
            ->whereHas('jabatan', fn ($q) => $q->where('kelompok', '!=', 'warga'))
            ->get();

        return view('organisasi.index', compact(
            'pembina',
            'dewan_penasihat',
            'mpr',
            'dewan_harian',
            'koordinator',
            'sekbids',
            'arsip'
        ));
    }

    public function sekbid($nomor)
    {
        $nomor = (int) $nomor;
        if ($nomor < 1 || $nomor > 10) {
            abort(404);
        }

        SeksiBidang::ensureDefaults();
        $sekbid = SeksiBidang::where('nomor', $nomor)->firstOrFail();

        $koordinator = User::whereHas('jabatan', fn ($q) => $q->where('kelompok', 'koordinator_bidang'))
            ->where('seksi_bidang_id', $sekbid->id)
            ->where('is_aktif', 1)
            ->first();

        $anggota = User::whereHas('jabatan', fn ($q) => $q->where('kelompok', 'anggota_sekbid'))
            ->where('seksi_bidang_id', $sekbid->id)
            ->where('is_aktif', 1)
            ->get();

        $kegiatan = KegiatanOsis::with('seksiBidang')
            ->where('seksi_bidang_id', $sekbid->id)
            ->orderBy('created_at', 'desc')
            ->take(10)
            ->get();

        $canEdit = Auth::check() && Auth::user()->canEditSekbid($nomor);

        $info = [
            'nama'             => $sekbid->nama,
            'full'             => 'Seksi Bidang ' . $nomor . ': ' . $sekbid->nama,
            'deskripsi'        => $sekbid->deskripsi,
            'tugas_pokok'      => $sekbid->tugas_pokok,
            'program_unggulan' => $sekbid->program_unggulan,
        ];

        return view('organisasi.sekbid', compact('nomor', 'sekbid', 'info', 'koordinator', 'anggota', 'kegiatan', 'canEdit'));
    }

    public function updateSekbid(Request $request, $nomor)
    {
        $nomor = (int) $nomor;
        if ($nomor < 1 || $nomor > 10) {
            abort(404);
        }

        if (!Auth::check() || !Auth::user()->canEditSekbid($nomor)) {
            abort(403, 'Hanya Koordinator Sekbid terkait, Ketua Umum, Ketua 1, Ketua 2, atau Pembina yang dapat mengubah info Seksi Bidang.');
        }

        $validated = $request->validate([
            'nama'             => 'required|string|min:3|max:150',
            'deskripsi'        => 'required|string|min:10',
            'tugas_pokok'      => 'nullable|string',
            'program_unggulan' => 'nullable|string|max:255',
        ]);

        $sekbid = SeksiBidang::where('nomor', $nomor)->firstOrFail();
        $sekbid->update($validated);

        return back()->with('success', "Informasi Seksi Bidang {$nomor} berhasil diperbarui.");
    }
}
