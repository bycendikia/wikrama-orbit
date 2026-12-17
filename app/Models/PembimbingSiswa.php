<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PembimbingSiswa extends Model
{
    protected $table = 'pembimbing_siswa';

    protected $fillable = [
        'nama',
        'no_wa',
        'nip',
    ];

    public function rayons(): HasMany
    {
        return $this->hasMany(Rayon::class, 'pembimbing_siswa_id');
    }
}
