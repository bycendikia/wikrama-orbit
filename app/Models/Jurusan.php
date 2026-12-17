<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Jurusan extends Model
{
    protected $table = 'jurusans';

    protected $fillable = [
        'kode',
        'nama',
    ];

    public function rombels(): HasMany
    {
        return $this->hasMany(Rombel::class, 'jurusan_id');
    }
}
