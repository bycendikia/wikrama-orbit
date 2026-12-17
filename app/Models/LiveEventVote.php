<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LiveEventVote extends Model
{
    protected $table = 'live_event_votes';

    protected $fillable = [
        'live_event_id',
        'option_id',
        'user_id',
    ];

    public function event()
    {
        return $this->belongsTo(LiveEvent::class, 'live_event_id');
    }

    public function option()
    {
        return $this->belongsTo(LiveEventOption::class, 'option_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
