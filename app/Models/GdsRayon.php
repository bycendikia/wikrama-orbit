<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GdsRayon extends Model
{
    protected $table = 'gds_rayons';

    protected $fillable = [
        'nama',
        'pembimbing_siswa',
        'no_wa_pembimbing',
    ];

    public function students(): HasMany
    {
        return $this->hasMany(GdsStudent::class, 'rayon_id');
    }
}
