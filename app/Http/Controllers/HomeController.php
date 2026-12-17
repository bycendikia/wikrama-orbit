<?php

namespace App\Http\Controllers;

use App\Models\Aspirasi;
use App\Models\KegiatanOsis;
use App\Models\Keuangan;
use App\Models\LiveEvent;
use App\Models\PiketGds;
use App\Models\SeksiBidang;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class HomeController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $hour = Carbon::now('Asia/Jakarta')->hour;
        $greeting = match (true) {
            $hour < 11 => 'Selamat Pagi',
            $hour < 15 => 'Selamat Siang',
            $hour < 18 => 'Selamat Sore',
            default    => 'Selamat Malam',
        };

        $firstName = explode(' ', trim($user->name))[0];

        $activeEvents = LiveEvent::with(['seksiBidang', 'rundowns', 'admins'])
            ->withCount(['rundowns', 'bagans'])
            ->whereIn('status', ['berlangsung', 'akan_datang'])
            ->orderByRaw("CASE status WHEN 'berlangsung' THEN 1 ELSE 2 END")
            ->orderBy('mulai_at')
            ->take(4)
            ->get();

        $recentAspirasi = Aspirasi::with(['pengirim.jabatan', 'penanggap.jabatan'])
            ->where('is_publik', 1)
            ->orderBy('created_at', 'desc')
            ->take(3)
            ->get();

        $myAspirasiCount = Aspirasi::where('user_id', $user->id)->count();

        $stats = [
            'total_proker'      => KegiatanOsis::count(),
            'proker_berjalan'   => KegiatanOsis::where('status', 0)->count(),
            'aspirasi_menunggu' => Aspirasi::where('status', 'menunggu')->count(),
            'event_aktif'       => LiveEvent::where('status', 'berlangsung')->count(),
            'event_mendatang'   => LiveEvent::where('status', 'akan_datang')->count(),
        ];

        $myNextPiket = null;
        if ($user->canBeScheduledInGds()) {
            $myNextPiket = PiketGds::where('user_id', $user->id)
                ->whereDate('tanggal', '>=', Carbon::today('Asia/Jakarta')->toDateString())
                ->orderBy('tanggal')
                ->first();
        }

        $saldoKas = null;
        if ($user->canManageKeuangan()) {
            $masuk = Keuangan::where('jenis', 'pemasukan')->sum('jumlah');
            $keluar = Keuangan::where('jenis', 'pengeluaran')->sum('jumlah');
            $saldoKas = $masuk - $keluar;
        }

        SeksiBidang::ensureDefaults();
        $sekbids = SeksiBidang::orderBy('nomor')->get();

        return view('home.index', compact(
            'user',
            'greeting',
            'firstName',
            'activeEvents',
            'recentAspirasi',
            'myAspirasiCount',
            'stats',
            'myNextPiket',
            'saldoKas',
            'sekbids'
        ));
    }
}
