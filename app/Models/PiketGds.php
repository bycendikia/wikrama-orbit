<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PiketGds extends Model
{
    protected $table = 'piket_gds';

    protected $fillable = [
        'user_id',
        'tanggal',
        'hari',
        'shift',
        'jobdesk',
        'penempatan',
    ];

    protected $casts = [
        'tanggal' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
