<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PelanggaranGds extends Model
{
    protected $table = 'pelanggaran_gds';

    protected $fillable = [
        'student_id',
        'nis',
        'tanggal',
        'jam',
        'nama_siswa',
        'kelas',
        'rombel',
        'rayon',
        'jurusan',
        'kategori',
        'jenis_pelanggaran',
        'menit_keterlambatan',
        'foto_bukti',
        'keterangan_tambahan',
        'tingkat_keparahan',
        'dicatat_oleh',
        'petugas_osis',
        'jabatan_pencatat',
        'status',
        'catatan_kesiswaan',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'menit_keterlambatan' => 'integer',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(GdsStudent::class, 'student_id');
    }
}
