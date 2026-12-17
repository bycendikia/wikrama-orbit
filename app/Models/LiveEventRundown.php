<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LiveEventRundown extends Model
{
    protected $table = 'live_event_rundowns';

    protected $fillable = [
        'live_event_id',
        'urutan',
        'waktu_mulai',
        'waktu_selesai',
        'judul_sesi',
        'lokasi_sesi',
        'pengisi_acara',
        'keterangan',
    ];

    protected $casts = [
        'live_event_id' => 'integer',
        'urutan'        => 'integer',
    ];

    public function event()
    {
        return $this->belongsTo(LiveEvent::class, 'live_event_id');
    }
}
