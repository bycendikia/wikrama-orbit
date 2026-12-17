<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rombel extends Model
{
    protected $table = 'rombels';

    protected $fillable = [
        'nama',
        'tingkat',
        'jurusan_id',
    ];

    public function jurusan(): BelongsTo
    {
        return $this->belongsTo(Jurusan::class, 'jurusan_id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'rombel_id');
    }

    public function murid(): HasMany
    {
        return $this->hasMany(Murid::class, 'rombel_id');
    }
}
