<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PelanggaranGds extends Model
{
    protected $table = 'pelanggaran_gds';

    protected $fillable = [
        'murid_id',
        'dicatat_oleh_user_id',
        'tanggal',
        'jam',
        'kategori',
        'jenis_pelanggaran',
        'menit_keterlambatan',
        'foto_bukti',
        'keterangan_tambahan',
        'tingkat_keparahan',
        'status',
        'catatan_kesiswaan',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'menit_keterlambatan' => 'integer',
    ];

    public function murid(): BelongsTo
    {
        return $this->belongsTo(Murid::class, 'murid_id');
    }

    public function dicatatOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh_user_id');
    }
}
