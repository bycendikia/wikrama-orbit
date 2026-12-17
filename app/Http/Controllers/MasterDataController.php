<?php

namespace App\Http\Controllers;

use App\Models\Angkatan;
use App\Models\Jabatan;
use App\Models\Jurusan;
use App\Models\PembimbingSiswa;
use App\Models\Rayon;
use App\Models\Rombel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class MasterDataController extends Controller
{
    private function authorizeAny(): void
    {
        $u = Auth::user();
        if (!$u || (!$u->canManageOrgMasters() && !$u->canManageSchoolMasters())) {
            abort(403, 'Anda tidak memiliki hak akses ke Data Master.');
        }
    }

    private function authorizeOrg(): void
    {
        if (!Auth::check() || !Auth::user()->canManageOrgMasters()) {
            abort(403, 'Hanya Pembina atau Sekretaris Umum yang dapat mengelola Master Organisasi (Angkatan & Jabatan).');
        }
    }

    private function authorizeSchool(): void
    {
        if (!Auth::check() || !Auth::user()->canManageSchoolMasters()) {
            abort(403, 'Hanya Pembina, Sekbid 2, atau Sekbid 5 yang dapat mengelola Master Sekolah (Rayon, PS, Rombel, Jurusan).');
        }
    }

    public function index(Request $request)
    {
        $this->authorizeAny();
        $user = Auth::user();
        $canOrg = $user->canManageOrgMasters();
        $canSchool = $user->canManageSchoolMasters();

        $defaultTab = $canOrg ? 'organisasi' : 'sekolah';
        $tab = $request->query('tab', $defaultTab);
        if ($tab === 'organisasi' && !$canOrg) $tab = 'sekolah';
        if ($tab === 'sekolah' && !$canSchool) $tab = 'organisasi';

        return view('master.index', [
            'tab'             => $tab,
            'canOrg'          => $canOrg,
            'canSchool'       => $canSchool,
            'angkatans'       => Angkatan::withCount('users')->orderBy('nomor', 'desc')->get(),
            'jabatans'        => Jabatan::withCount('users')->orderBy('id')->get(),
            'jurusans'        => Jurusan::withCount('rombels')->orderBy('kode')->get(),
            'rombels'         => Rombel::with('jurusan')->withCount(['users', 'murid'])->orderBy('nama')->get(),
            'pembimbingSiswa' => PembimbingSiswa::withCount('rayons')->orderBy('nama')->get(),
            'rayons'          => Rayon::with('pembimbingSiswa')->withCount(['users', 'murid'])->orderBy('nama')->get(),
        ]);
    }

    // --- Org Masters: Angkatan & Jabatan (Pembina & Sekretaris Umum) ---

    public function storeAngkatan(Request $request)
    {
        $this->authorizeOrg();
        $data = $request->validate(['nomor' => 'required|integer|min:1|max:999|unique:angkatans,nomor']);
        Angkatan::create(['nomor' => (int) $data['nomor'], 'is_aktif' => true]);
        return redirect('/master-data?tab=organisasi')->with('success', 'Angkatan ' . $data['nomor'] . ' ditambahkan.');
    }

    public function toggleAngkatan($id)
    {
        $this->authorizeOrg();
        $angk = Angkatan::findOrFail($id);
        $angk->update(['is_aktif' => !$angk->is_aktif]);
        return redirect('/master-data?tab=organisasi')->with('success', 'Status Angkatan ' . $angk->nomor . ' diperbarui.');
    }

    public function destroyAngkatan($id)
    {
        $this->authorizeOrg();
        $angk = Angkatan::findOrFail($id);
        if ($angk->users()->exists()) {
            return redirect('/master-data?tab=organisasi')->with('error', 'Angkatan masih dipakai oleh user.');
        }
        $angk->delete();
        return redirect('/master-data?tab=organisasi')->with('success', 'Angkatan dihapus.');
    }

    public function storeJabatan(Request $request)
    {
        $this->authorizeOrg();
        $data = $request->validate([
            'nama'     => 'required|string|min:2|max:80',
            'kelompok' => 'required|in:pembina,dewan_penasihat,dewan_harian,mpr,koordinator_bidang,anggota_sekbid,warga',
        ]);
        $kode = Str::slug($data['nama'], '_');
        if (Jabatan::where('kode', $kode)->exists()) {
            $kode .= '_' . rand(10, 99);
        }
        Jabatan::create(['kode' => $kode, 'nama' => $data['nama'], 'kelompok' => $data['kelompok']]);
        return redirect('/master-data?tab=organisasi')->with('success', 'Jabatan ' . $data['nama'] . ' ditambahkan.');
    }

    public function destroyJabatan($id)
    {
        $this->authorizeOrg();
        $jab = Jabatan::findOrFail($id);
        if ($jab->users()->exists()) {
            return redirect('/master-data?tab=organisasi')->with('error', 'Jabatan masih dipakai oleh akun user.');
        }
        $jab->delete();
        return redirect('/master-data?tab=organisasi')->with('success', 'Jabatan dihapus.');
    }

    // --- School Masters: Jurusan, Rombel, Pembimbing Siswa, Rayon (Pembina & Sekbid 2/5) ---

    public function storeJurusan(Request $request)
    {
        $this->authorizeSchool();
        $data = $request->validate([
            'kode' => 'required|string|max:20|unique:jurusans,kode',
            'nama' => 'required|string|max:120',
        ]);
        Jurusan::create(['kode' => strtoupper(trim($data['kode'])), 'nama' => trim($data['nama'])]);
        return redirect('/master-data?tab=sekolah')->with('success', 'Jurusan ditambahkan.');
    }

    public function destroyJurusan($id)
    {
        $this->authorizeSchool();
        $j = Jurusan::findOrFail($id);
        if ($j->rombels()->exists()) {
            return redirect('/master-data?tab=sekolah')->with('error', 'Jurusan masih memiliki rombel.');
        }
        $j->delete();
        return redirect('/master-data?tab=sekolah')->with('success', 'Jurusan dihapus.');
    }

    public function storeRombel(Request $request)
    {
        $this->authorizeSchool();
        $data = $request->validate([
            'nama'       => 'required|string|max:40|unique:rombels,nama',
            'tingkat'    => 'required|in:X,XI,XII',
            'jurusan_id' => 'required|integer|exists:jurusans,id',
        ]);
        Rombel::create([
            'nama'       => strtoupper(trim($data['nama'])),
            'tingkat'    => $data['tingkat'],
            'jurusan_id' => (int) $data['jurusan_id'],
        ]);
        return redirect('/master-data?tab=sekolah')->with('success', 'Rombel ' . $data['nama'] . ' ditambahkan.');
    }

    public function destroyRombel($id)
    {
        $this->authorizeSchool();
        $r = Rombel::findOrFail($id);
        if ($r->users()->exists() || $r->murid()->exists()) {
            return redirect('/master-data?tab=sekolah')->with('error', 'Rombel masih dipakai oleh user atau murid.');
        }
        $r->delete();
        return redirect('/master-data?tab=sekolah')->with('success', 'Rombel dihapus.');
    }

    public function storePembimbingSiswa(Request $request)
    {
        $this->authorizeSchool();
        $data = $request->validate([
            'nama'  => 'required|string|max:150',
            'no_wa' => 'required|string|max:30',
            'nip'   => 'nullable|string|max:30',
        ]);
        $cleanWa = preg_replace('/[^0-9]/', '', $data['no_wa']);
        if (str_starts_with($cleanWa, '0')) $cleanWa = '62' . substr($cleanWa, 1);

        PembimbingSiswa::create(['nama' => $data['nama'], 'no_wa' => $cleanWa, 'nip' => $data['nip'] ?? null]);
        return redirect('/master-data?tab=sekolah')->with('success', 'Pembimbing Siswa ditambahkan.');
    }

    public function updatePembimbingSiswa(Request $request, $id)
    {
        $this->authorizeSchool();
        $data = $request->validate([
            'nama'  => 'required|string|max:150',
            'no_wa' => 'required|string|max:30',
            'nip'   => 'nullable|string|max:30',
        ]);
        $cleanWa = preg_replace('/[^0-9]/', '', $data['no_wa']);
        if (str_starts_with($cleanWa, '0')) $cleanWa = '62' . substr($cleanWa, 1);

        PembimbingSiswa::findOrFail($id)->update(['nama' => $data['nama'], 'no_wa' => $cleanWa, 'nip' => $data['nip'] ?? null]);
        return redirect('/master-data?tab=sekolah')->with('success', 'Data Pembimbing Siswa diperbarui.');
    }

    public function destroyPembimbingSiswa($id)
    {
        $this->authorizeSchool();
        PembimbingSiswa::findOrFail($id)->delete();
        return redirect('/master-data?tab=sekolah')->with('success', 'Pembimbing Siswa dihapus.');
    }

    public function storeRayon(Request $request)
    {
        $this->authorizeSchool();
        $data = $request->validate([
            'nama'                => 'required|string|max:60|unique:rayons,nama',
            'pembimbing_siswa_id' => 'nullable|integer|exists:pembimbing_siswa,id',
        ]);
        Rayon::create($data);
        return redirect('/master-data?tab=sekolah')->with('success', 'Rayon ' . $data['nama'] . ' ditambahkan.');
    }

    public function updateRayon(Request $request, $id)
    {
        $this->authorizeSchool();
        $data = $request->validate([
            'nama'                => 'required|string|max:60|unique:rayons,nama,' . $id,
            'pembimbing_siswa_id' => 'nullable|integer|exists:pembimbing_siswa,id',
        ]);
        Rayon::findOrFail($id)->update($data);
        return redirect('/master-data?tab=sekolah')->with('success', 'Rayon ' . $data['nama'] . ' diperbarui.');
    }

    public function destroyRayon($id)
    {
        $this->authorizeSchool();
        $r = Rayon::findOrFail($id);
        if ($r->users()->exists() || $r->murid()->exists()) {
            return redirect('/master-data?tab=sekolah')->with('error', 'Rayon masih dipakai oleh user atau murid.');
        }
        $r->delete();
        return redirect('/master-data?tab=sekolah')->with('success', 'Rayon dihapus.');
    }
}
