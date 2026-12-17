<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KegiatanOsis extends Model
{
    protected $table = 'kegiatan_osis';

    protected $fillable = [
        'title',
        'penanggung_jawab',
        'kategori',
        'seksi_bidang_id',
        'jenis_pengajuan',
        'target_selesai',
        'status',
        'done_time',
        'catatan_evaluasi',
        'masukan_pembina',
        'masukan_penasihat',
        'kanban_status',
        'prioritas',
        'persentase_selesai',
        'ketua_pelaksana_user_id',
        'created_by',
    ];

    protected $casts = [
        'target_selesai'          => 'datetime',
        'done_time'               => 'datetime',
        'status'                  => 'boolean',
        'persentase_selesai'      => 'integer',
        'seksi_bidang_id'         => 'integer',
        'ketua_pelaksana_user_id' => 'integer',
        'created_by'              => 'integer',
    ];

    public function seksiBidang()
    {
        return $this->belongsTo(SeksiBidang::class, 'seksi_bidang_id');
    }

    public function keuangan()
    {
        return $this->hasMany(Keuangan::class, 'kegiatan_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function ketuaPelaksana()
    {
        return $this->belongsTo(User::class, 'ketua_pelaksana_user_id');
    }
}
