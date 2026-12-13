<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LiveEventVote extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'live_event_votes';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'live_event_id',
        'option_id',
        'voter_username',
        'voter_name',
    ];

    /**
     * Parent live event of this ballot.
     */
    public function event()
    {
        return $this->belongsTo(LiveEvent::class, 'live_event_id');
    }

    /**
     * Selected option for this ballot.
     */
    public function option()
    {
        return $this->belongsTo(LiveEventOption::class, 'option_id');
    }
}
