<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LiveEventOption extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'live_event_options';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'live_event_id',
        'nama_kandidat',
        'foto',
        'deskripsi',
        'jumlah_suara',
    ];

    /**
     * Parent live event of this option.
     */
    public function event()
    {
        return $this->belongsTo(LiveEvent::class, 'live_event_id');
    }

    /**
     * Vote records cast for this option.
     */
    public function votes()
    {
        return $this->hasMany(LiveEventVote::class, 'option_id');
    }
}
