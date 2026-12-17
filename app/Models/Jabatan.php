<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Jabatan extends Model
{
    protected $table = 'jabatans';

    protected $fillable = [
        'kode',
        'nama',
        'kelompok',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'jabatan_id');
    }
}
