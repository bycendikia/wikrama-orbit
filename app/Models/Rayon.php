<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rayon extends Model
{
    protected $table = 'rayons';

    protected $fillable = [
        'nama',
        'pembimbing_siswa_id',
    ];

    public function pembimbingSiswa(): BelongsTo
    {
        return $this->belongsTo(PembimbingSiswa::class, 'pembimbing_siswa_id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'rayon_id');
    }

    public function murid(): HasMany
    {
        return $this->hasMany(Murid::class, 'rayon_id');
    }
}
