<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Keuangan extends Model
{
    protected $table = 'keuangan';

    protected $fillable = [
        'kegiatan_id',
        'user_id',
        'judul_kegiatan',
        'jenis',
        'kategori',
        'jumlah',
        'keterangan',
        'bukti_foto',
    ];

    public function kegiatan()
    {
        return $this->belongsTo(KegiatanOsis::class, 'kegiatan_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
