<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AbsensiGds extends Model
{
    protected $table = 'absensi_gds';

    protected $fillable = [
        'user_id',
        'tanggal',
        'hari',
        'jobdesk',
        'penempatan',
        'status_kehadiran',
        'waktu_masuk',
        'menit_terlambat',
        'poin_pelanggaran',
        'catatan',
        'dicatat_oleh_user_id',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'menit_terlambat' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function pencatat()
    {
        return $this->belongsTo(User::class, 'dicatat_oleh_user_id');
    }
}
