<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Murid extends Model
{
    protected $table = 'murid';

    protected $fillable = [
        'nis',
        'nama',
        'jk',
        'rombel_id',
        'rayon_id',
    ];

    public function rombel(): BelongsTo
    {
        return $this->belongsTo(Rombel::class, 'rombel_id');
    }

    public function rayon(): BelongsTo
    {
        return $this->belongsTo(Rayon::class, 'rayon_id');
    }

    public function pelanggaran(): HasMany
    {
        return $this->hasMany(PelanggaranGds::class, 'murid_id');
    }
}
