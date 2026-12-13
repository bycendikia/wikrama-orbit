<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LiveEvent extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'live_events';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'judul',
        'deskripsi',
        'jenis',
        'status',
        'mulai_at',
        'selesai_at',
        'dibuat_oleh',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'mulai_at'   => 'datetime',
        'selesai_at' => 'datetime',
    ];

    /**
     * Candidate/choice options belonging to this live event.
     */
    public function options()
    {
        return $this->hasMany(LiveEventOption::class, 'live_event_id');
    }

    /**
     * Recorded voter ballots belonging to this live event.
     */
    public function votes()
    {
        return $this->hasMany(LiveEventVote::class, 'live_event_id');
    }
}
