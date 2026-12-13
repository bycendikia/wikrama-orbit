<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GdsStudent extends Model
{
    protected $table = 'gds_students';

    protected $fillable = [
        'nis',
        'nama',
        'jk',
        'rombel',
        'rayon_id',
        'rayon_nama',
    ];

    public function rayon(): BelongsTo
    {
        return $this->belongsTo(GdsRayon::class, 'rayon_id');
    }

    public function pelanggaran(): HasMany
    {
        return $this->hasMany(PelanggaranGds::class, 'student_id');
    }
}
