<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LiveEvent extends Model
{
    protected $table = 'live_events';

    protected $fillable = [
        'judul',
        'tagline',
        'deskripsi',
        'jenis',
        'seksi_bidang_id',
        'lokasi',
        'status',
        'is_voting_aktif',
        'bagan_format',
        'bagan_config',
        'mulai_at',
        'selesai_at',
        'link_pendaftaran',
        'user_id',
    ];

    protected $casts = [
        'mulai_at'        => 'datetime',
        'selesai_at'      => 'datetime',
        'is_voting_aktif' => 'boolean',
        'bagan_config'    => 'array',
        'seksi_bidang_id' => 'integer',
        'user_id'         => 'integer',
    ];

    public static function baganFormatLabels(): array
    {
        return [
            'single_elimination' => 'Sistem Gugur (Knockout)',
            'double_elimination' => 'Gugur Ganda (Upper & Lower)',
            'round_robin'        => 'Liga / Kompetisi Penuh (Round Robin)',
            'group_knockout'     => 'Fase Grup + Babak Gugur',
            'swiss'              => 'Sistem Swiss',
        ];
    }

    public function isPerlombaan(): bool
    {
        return in_array($this->jenis, ['lomba_turnamen', 'lomba'], true);
    }

    public function getBaganFormatLabelAttribute(): string
    {
        return self::baganFormatLabels()[$this->bagan_format] ?? 'Bagan Pertandingan';
    }

    public static function jenisLabels(): array
    {
        return [
            'event_sekolah'      => 'Event Sekolah',
            'lomba_turnamen'     => 'Lomba & Turnamen',
            'seminar_workshop'   => 'Seminar / Workshop',
            'upacara_peringatan' => 'Peringatan Hari Besar',
            'pemilu'             => 'Pemilu OSIS',
            'lomba'              => 'Lomba',
            'voting_umum'        => 'Jajak Pendapat',
        ];
    }

    public static function statusLabels(): array
    {
        return [
            'akan_datang' => 'Akan Datang',
            'berlangsung' => 'Sedang Berlangsung',
            'selesai'     => 'Selesai',
        ];
    }

    public function getJenisLabelAttribute(): string
    {
        return self::jenisLabels()[$this->jenis] ?? 'Event Sekolah';
    }

    public function getStatusLabelAttribute(): string
    {
        return self::statusLabels()[$this->status] ?? 'Akan Datang';
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function seksiBidang()
    {
        return $this->belongsTo(SeksiBidang::class, 'seksi_bidang_id');
    }

    public function rundowns()
    {
        return $this->hasMany(LiveEventRundown::class, 'live_event_id')->orderBy('urutan');
    }

    public function bagans()
    {
        return $this->hasMany(LiveEventBagan::class, 'live_event_id')
            ->orderBy('round_number')
            ->orderBy('slot_order')
            ->orderBy('urutan')
            ->orderBy('id');
    }

    public function options()
    {
        return $this->hasMany(LiveEventOption::class, 'live_event_id');
    }

    public function votes()
    {
        return $this->hasMany(LiveEventVote::class, 'live_event_id');
    }

    public function admins()
    {
        return $this->belongsToMany(User::class, 'live_event_admins', 'live_event_id', 'user_id')
            ->withTimestamps();
    }

    public function hasAdmin(int $userId): bool
    {
        if ($this->relationLoaded('admins')) {
            return $this->admins->contains('id', $userId);
        }

        return $this->admins()->where('users.id', $userId)->exists();
    }
}
