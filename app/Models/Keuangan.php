<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Keuangan extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'keuangan';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'kegiatan_id',
        'judul_kegiatan',
        'jenis',
        'kategori',
        'jumlah',
        'keterangan',
        'bukti_foto',
        'dicatat_oleh',
    ];

    /**
     * Optional parent OSIS activity linked to this transaction.
     */
    public function kegiatan()
    {
        return $this->belongsTo(KegiatanOsis::class, 'kegiatan_id');
    }
}
