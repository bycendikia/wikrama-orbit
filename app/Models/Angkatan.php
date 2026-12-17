<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Angkatan extends Model
{
    protected $table = 'angkatans';

    protected $fillable = [
        'nomor',
        'is_aktif',
    ];

    protected function casts(): array
    {
        return [
            'nomor'    => 'integer',
            'is_aktif' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'angkatan_id');
    }
}
