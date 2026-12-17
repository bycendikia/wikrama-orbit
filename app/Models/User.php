<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'username',
        'nis',
        'jenis_kelamin',
        'password',
        'jabatan_id',
        'seksi_bidang_id',
        'angkatan_id',
        'rombel_id',
        'rayon_id',
        'foto',
        'is_aktif',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $with = [
        'jabatan',
        'seksiBidang',
        'angkatan',
        'rombel.jurusan',
        'rayon.pembimbingSiswa',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_aktif' => 'boolean',
        ];
    }

    public static function wikramaRayons(): array
    {
        $groups = [
            'Cibedug' => 4,
            'Cicurug' => 10,
            'Cisarua' => 7,
            'Ciawi'   => 6,
            'Tajur'   => 6,
            'Sukasari'=> 2,
            'Wikrama' => 5,
        ];
        $list = [];
        foreach ($groups as $name => $max) {
            for ($i = 1; $i <= $max; $i++) {
                $list[] = "{$name} {$i}";
            }
        }
        return $list;
    }

    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class, 'jabatan_id');
    }

    public function seksiBidang(): BelongsTo
    {
        return $this->belongsTo(SeksiBidang::class, 'seksi_bidang_id');
    }

    public function angkatan(): BelongsTo
    {
        return $this->belongsTo(Angkatan::class, 'angkatan_id');
    }

    public function rombel(): BelongsTo
    {
        return $this->belongsTo(Rombel::class, 'rombel_id');
    }

    public function rayon(): BelongsTo
    {
        return $this->belongsTo(Rayon::class, 'rayon_id');
    }

    public function getRoleAttribute(): string
    {
        return $this->jabatan?->kelompok ?? 'warga';
    }

    public function getBidangAttribute(): int
    {
        return (int) ($this->seksiBidang?->nomor ?? 0);
    }

    public function getDivisiLabelAttribute(): string
    {
        return match ($this->role) {
            'pembina'         => 'Pembina',
            'mpr'             => 'MPR',
            'dewan_harian'    => 'DH',
            'dewan_penasihat' => 'DP',
            'warga'           => 'Warga',
            default           => $this->bidang > 0 ? 'SEKBID ' . $this->bidang : 'OSIS',
        };
    }

    public function getJenisKelaminLabelAttribute(): string
    {
        return match ($this->jenis_kelamin) {
            'L' => 'Laki-laki',
            'P' => 'Perempuan',
            default => '-',
        };
    }

    public function getRoleLabelAttribute(): string
    {
        return $this->jabatan?->nama ?? 'Warga Wikrama';
    }

    public function isWarga(): bool
    {
        return $this->role === 'warga';
    }

    public function isSuperior(): bool
    {
        return in_array($this->role, ['pembina', 'dewan_penasihat', 'dewan_harian'], true);
    }

    public const OSIS_MPR_KELOMPOK = [
        'dewan_harian',
        'mpr',
        'koordinator_bidang',
        'anggota_sekbid',
    ];

    public function isOsisMpr(): bool
    {
        return in_array($this->role, self::OSIS_MPR_KELOMPOK, true);
    }

    public function scopeOsisMpr($query)
    {
        return $query->where('is_aktif', true)
            ->whereHas('jabatan', fn ($q) => $q->whereIn('kelompok', self::OSIS_MPR_KELOMPOK));
    }

    public function isOrganisasi(): bool
    {
        return !$this->isWarga();
    }

    public function isPembina(): bool
    {
        return $this->role === 'pembina';
    }

    public function isDewanPenasihat(): bool
    {
        return $this->role === 'dewan_penasihat';
    }

    public function isMpr(): bool
    {
        return $this->role === 'mpr';
    }

    public function isDewanHarian(): bool
    {
        return $this->role === 'dewan_harian';
    }

    public function isKetuaUmum(): bool
    {
        return $this->jabatan?->kode === 'ketua_umum';
    }

    public function isKetua1Or2(): bool
    {
        return in_array($this->jabatan?->kode, ['ketua_1', 'ketua_2'], true);
    }

    public function isSekretarisUmum(): bool
    {
        return $this->jabatan?->kode === 'sekretaris_umum';
    }

    public function isSekretaris1Or2(): bool
    {
        return in_array($this->jabatan?->kode, ['sekretaris_1', 'sekretaris_2'], true);
    }

    public function isBendaharaUmum(): bool
    {
        return $this->jabatan?->kode === 'bendahara_umum';
    }

    public function isKoordinatorBidang(): bool
    {
        return $this->role === 'koordinator_bidang';
    }

    public function isAnggotaSekbid(): bool
    {
        return $this->role === 'anggota_sekbid';
    }

    public function isSekbid2Or5(): bool
    {
        return ($this->isKoordinatorBidang() || $this->isAnggotaSekbid())
            && in_array($this->bidang, [2, 5], true);
    }

    public function canViewPiketGds(): bool
    {
        return $this->is_aktif && !$this->isWarga();
    }

    public function canManagePiketGds(): bool
    {
        return $this->is_aktif && ($this->isPembina() || $this->isSekbid2Or5());
    }

    public function canWriteAbsensiGds(): bool
    {
        return $this->is_aktif && ($this->isPembina() || $this->isSekbid2Or5());
    }

    public function canWritePelanggaranGds(): bool
    {
        return $this->is_aktif && ($this->isPembina() || $this->isSekbid2Or5());
    }

    public function canManageSchoolMasters(): bool
    {
        return $this->is_aktif && ($this->isPembina() || $this->isSekbid2Or5());
    }

    public function canManageOrgMasters(): bool
    {
        return $this->is_aktif && ($this->isPembina() || $this->isSekretarisUmum());
    }

    public function canReplyAspirasi(): bool
    {
        return $this->is_aktif && ($this->isPembina() || $this->isMpr());
    }

    public function canCruMembers(): bool
    {
        return $this->is_aktif && ($this->isPembina() || $this->isSekretarisUmum() || $this->isSekretaris1Or2());
    }

    public function canDeleteOrResetMembers(): bool
    {
        return $this->is_aktif && ($this->isPembina() || $this->isSekretarisUmum());
    }

    public function canToggleAktifMembers(): bool
    {
        return $this->is_aktif && ($this->isPembina() || $this->isSekretarisUmum() || $this->isKetuaUmum());
    }

    public function canManageKeuangan(): bool
    {
        return $this->is_aktif && ($this->isPembina() || $this->isBendaharaUmum());
    }

    public function canSubmitProker(): bool
    {
        return $this->is_aktif && ($this->isPembina() || $this->isKoordinatorBidang());
    }

    public function canApproveOrMoveProker(): bool
    {
        return $this->is_aktif && ($this->isPembina() || $this->isKetuaUmum() || $this->isKetua1Or2());
    }

    public function canEditProkerProgress(): bool
    {
        return $this->canApproveOrMoveProker();
    }

    public function canDeleteProker(): bool
    {
        return $this->canApproveOrMoveProker();
    }

    public function canGiveProkerFeedback(): bool
    {
        return $this->is_aktif && ($this->isPembina() || $this->isDewanPenasihat());
    }

    public function canManageLiveEvents(): bool
    {
        return $this->is_aktif && ($this->isPembina() || $this->isKetuaUmum() || $this->isKetua1Or2());
    }

    public function managedLiveEvents()
    {
        return $this->belongsToMany(LiveEvent::class, 'live_event_admins', 'user_id', 'live_event_id')
            ->withTimestamps();
    }

    public function canManageEvent(?LiveEvent $event = null): bool
    {
        if (!$this->is_aktif) {
            return false;
        }

        if ($this->canManageLiveEvents()) {
            return true;
        }

        if ($event === null) {
            return false;
        }

        return $event->hasAdmin($this->id);
    }

    public function canEditSekbid(?int $nomor = null): bool
    {
        if (!$this->is_aktif) {
            return false;
        }
        if ($this->isPembina() || $this->isKetuaUmum() || $this->isKetua1Or2()) {
            return true;
        }
        if ($this->isKoordinatorBidang()) {
            return $nomor === null || $this->bidang === $nomor;
        }
        return false;
    }

    public function canBeScheduledInGds(): bool
    {
        return $this->is_aktif && !$this->isPembina() && !$this->isWarga();
    }
}
