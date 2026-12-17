<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LiveEventBagan extends Model
{
    protected $table = 'live_event_bagans';

    protected $fillable = [
        'live_event_id',
        'tipe_bagan',
        'bracket_group',
        'round_number',
        'match_number',
        'slot_order',
        'babak_atau_kategori',
        'urutan',
        'pihak_1',
        'pihak_2',
        'skor_1',
        'skor_2',
        'pemenang_atau_status',
        'winner_side',
        'match_status',
        'is_bye',
        'next_match_id',
        'next_slot',
        'loser_next_match_id',
        'loser_next_slot',
        'jadwal_bagan',
        'meta_json',
    ];

    protected $casts = [
        'live_event_id'       => 'integer',
        'urutan'              => 'integer',
        'round_number'        => 'integer',
        'match_number'        => 'integer',
        'slot_order'          => 'integer',
        'next_match_id'       => 'integer',
        'next_slot'           => 'integer',
        'loser_next_match_id' => 'integer',
        'loser_next_slot'     => 'integer',
        'winner_side'         => 'integer',
        'is_bye'              => 'boolean',
        'meta_json'           => 'array',
    ];

    public function event()
    {
        return $this->belongsTo(LiveEvent::class, 'live_event_id');
    }

    public function nextMatch()
    {
        return $this->belongsTo(self::class, 'next_match_id');
    }

    public function loserNextMatch()
    {
        return $this->belongsTo(self::class, 'loser_next_match_id');
    }
}
