<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Aspirasi extends Model
{
    protected $table = 'aspirasi';

    protected $fillable = [
        'user_id',
        'judul',
        'isi',
        'status',
        'tanggapan',
        'ditanggapi_oleh_user_id',
        'is_publik',
    ];

    public function pengirim()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function penanggap()
    {
        return $this->belongsTo(User::class, 'ditanggapi_oleh_user_id');
    }
}
