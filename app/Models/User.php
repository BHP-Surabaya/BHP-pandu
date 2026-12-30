<?php

namespace App\Models;

use App\Casts\EncryptedNik;
use App\Casts\SafeEncrypted;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name',
    'email',
    'email_verified_at',
    'nik',
    'phone',
    'foto_profil',
    'pekerjaan',
    'jenis_akun',
    'status_akun',
    'status_verifikasi',
    'verified_at',
    'catatan_verifikasi',
    'alamat_ktp',
    'alamat_domisili',
    'sk_notaris',
    'sk_ppat',
    'berita_acara_sumpah',
    'id_card_pengacara',
    'alamat_kantor',
    'kantor_provinsi_kode',
    'kantor_provinsi_nama',
    'kantor_kabupaten_kode',
    'kantor_kabupaten_nama',
    'kantor_kecamatan',
    'kantor_kelurahan',
    'kantor_detail_alamat',
    'kantor_wilayah_visit',
    'password',
    'role',
])]
#[Hidden(['password', 'remember_token', 'google2fa_secret', 'nik_hash'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Compute deterministic HMAC-SHA256 blind index for an exact 16-digit NIK lookup.
     */
    public static function hashNik(?string $nik): ?string
    {
        $clean = trim((string) $nik);
        if ($clean === '') {
            return null;
        }

        return hash_hmac('sha256', $clean, (string) config('app.key', ''));
    }

    /**
     * Find a user by exact NIK using the indexed blind hash, with safe legacy fallback if needed.
     */
    public static function findByNik(string $nik): ?self
    {
        $hash = self::hashNik($nik);
        if ($hash === null) {
            return null;
        }

        $matched = self::query()->where('nik_hash', $hash)->first();
        if ($matched) {
            return $matched;
        }

        // Legacy fallback only for rows where nik_hash has not yet been populated (bounded to avoid full-table DoS)
        return self::query()
            ->whereNull('nik_hash')
            ->whereNotNull('nik')
            ->limit(200)
            ->get()
            ->first(fn (self $u): bool => (string) $u->nik === $nik);
    }

    protected static function booted(): void
    {
        static::saving(function (self $user): void {
            if ($user->isDirty('nik') || ($user->nik_hash === null && $user->getRawOriginal('nik') !== null)) {
                $plainNik = $user->nik;
                $user->nik_hash = $plainNik !== null && $plainNik !== '' ? self::hashNik($plainNik) : null;
            }
        });
    }

    /**
     * Check if the user is a Master Admin.
     */
    public function isMasterAdmin(): bool
    {
        return $this->role === 'master_admin';
    }

    /**
     * Check if the user is a BHP petugas (staff).
     */
    public function isPetugas(): bool
    {
        return $this->role === 'petugas';
    }

    /**
     * Check if the user is a Kurator Keperdataan Madya.
     */
    public function isKuratorMadya(): bool
    {
        return in_array($this->role, ['kurator_madya', 'madya', 'jfkk_madya'], true)
            || ($this->role === 'petugas' && str_contains(strtolower($this->pekerjaan ?? ''), 'madya'));
    }

    /**
     * Check if the user is a Kurator Keperdataan Muda.
     */
    public function isKuratorMuda(): bool
    {
        return in_array($this->role, ['kurator_muda', 'muda', 'jfkk_muda'], true)
            || ($this->role === 'petugas' && str_contains(strtolower($this->pekerjaan ?? ''), 'muda'));
    }

    /**
     * Check if the user is a Kurator Keperdataan Pertama.
     */
    public function isKuratorPertama(): bool
    {
        return in_array($this->role, ['kurator_pertama', 'pertama', 'jfkk_pertama'], true)
            || ($this->role === 'petugas' && ! $this->isKuratorMuda() && ! $this->isKuratorMadya());
    }

    /**
     * Check if the user is a KASI (Kepala Seksi).
     */
    public function isKasi(): bool
    {
        return in_array($this->role, ['kasi', 'kepala_seksi'], true);
    }

    /**
     * Check if the user is the Head of General Affairs Subdivision.
     */
    public function isKasubbag(): bool
    {
        return $this->role === 'kasubbag';
    }

    /**
     * Check if the user is a Kepala BHP.
     */
    public function isKepalaBhp(): bool
    {
        return in_array($this->role, ['kepala_bhp', 'kepala_balai'], true);
    }

    /**
     * Check if the user is a Bendahara Penerimaan.
     */
    public function isBendahara(): bool
    {
        return in_array($this->role, ['bendahara', 'bendahara_penerimaan'], true);
    }

    /**
     * Check if the user is an authorized internal BHP staff or admin.
     */
    public function isBhpStaff(): bool
    {
        return $this->isPetugas()
            || $this->isKuratorPertama()
            || $this->isKuratorMuda()
            || $this->isKuratorMadya()
            || $this->isKasi()
            || $this->isKepalaBhp()
            || $this->isBendahara()
            || $this->isMasterAdmin();
    }

    /**
     * Check if the user is a pemohon (applicant).
     */
    public function isPemohon(): bool
    {
        return $this->role === 'pemohon';
    }

    /**
     * Check if the user registered as Notaris.
     */
    public function isNotaris(): bool
    {
        return $this->status_akun === 'notaris' || $this->jenis_akun === 'notaris';
    }

    /**
     * Check if the user registered as Pengacara.
     */
    public function isPengacara(): bool
    {
        return $this->status_akun === 'pengacara' || $this->jenis_akun === 'pengacara';
    }

    /**
     * Check if the account has pending verification from Master Admin.
     */
    public function isVerifikasiPending(): bool
    {
        return $this->status_verifikasi === 'menunggu_verifikasi';
    }

    /**
     * Check if the account is verified by Master Admin.
     */
    public function isTerverifikasi(): bool
    {
        return $this->status_verifikasi === 'terverifikasi';
    }

    /**
     * Check if current active status is perorangan.
     */
    public function isPerorangan(): bool
    {
        return $this->status_akun === 'perorangan' || empty($this->status_akun);
    }

    /**
     * Check if the user is authorized to access Notaris services (Pembukaan Wasiat, Pendaftaran Wasiat).
     */
    public function canAccessNotarisServices(): bool
    {
        return $this->isMasterAdmin() || $this->isPetugas() || $this->isKuratorMuda() || $this->isKuratorMadya() || $this->status_akun === 'notaris';
    }

    /**
     * Check if the user is authorized to access Pengacara services (Layanan Kepailitan).
     */
    public function canAccessPengacaraServices(): bool
    {
        return $this->isMasterAdmin() || $this->isPetugas() || $this->isKuratorMuda() || $this->isKuratorMadya() || $this->status_akun === 'pengacara';
    }

    /**
     * Get label for user account status.
     */
    public function getStatusAkunLabelAttribute(): string
    {
        if ($this->isMasterAdmin()) {
            return 'Master Admin';
        }

        if ($this->isKepalaBhp()) {
            return 'Kepala BHP Surabaya';
        }

        if ($this->isKasi()) {
            return 'Kepala Seksi';
        }

        if ($this->isKasubbag()) {
            return 'Kepala Subbagian Umum';
        }

        if ($this->isBendahara()) {
            return 'Bendahara Penerimaan';
        }

        if ($this->isKuratorMadya()) {
            return 'Kurator Keperdataan Madya';
        }

        if ($this->isKuratorMuda()) {
            return 'Kurator Keperdataan Muda';
        }

        if ($this->isKuratorPertama()) {
            return 'Kurator Keperdataan Pertama';
        }

        if ($this->status_akun === 'notaris') {
            return 'Akun Notaris';
        }

        if ($this->status_akun === 'pengacara') {
            return 'Akun Pengacara';
        }

        return 'Akun Perorangan';
    }

    /**
     * Get human-readable visit zone label for Notaris office location.
     */
    public function getKantorWilayahVisitLabelAttribute(): ?string
    {
        return match ($this->kantor_wilayah_visit) {
            'dalam_jawa' => 'Dalam Pulau Jawa',
            'luar_jawa' => 'Luar Pulau Jawa',
            default => null,
        };
    }

    /**
     * Get the permohonans for the user.
     */
    public function permohonans(): HasMany
    {
        return $this->hasMany(Permohonan::class);
    }

    /**
     * Get the URL to the user's profile photo, or null.
     */
    public function getFotoProfilUrlAttribute(): ?string
    {
        if ($this->foto_profil) {
            return asset('storage/'.$this->foto_profil);
        }

        return null;
    }

    /**
     * Get initials of the user.
     */
    public function getInitialsAttribute(): string
    {
        $cleanedName = preg_replace('/^((dr\.|h\.|hj\.|prof\.|drs\.|dra\.|ir\.)\s*)+/i', '', trim($this->name));
        $words = preg_split('/\s+/', trim((string) $cleanedName));
        if (count($words) >= 2) {
            return strtoupper(mb_substr($words[0], 0, 1).mb_substr(end($words), 0, 1));
        }

        return strtoupper(mb_substr($this->name, 0, 2));
    }

    /**
     * Determine whether the user must verify login with Google Authenticator.
     * Internal staff and the Kasubbag monitoring account do not require Google Authenticator.
     */
    public function requiresGoogle2fa(): bool
    {
        return ! ($this->isBhpStaff() || $this->isKasubbag());
    }

    /**
     * Check if the user has Google Authenticator 2FA enabled and confirmed.
     */
    public function hasGoogle2faEnabled(): bool
    {
        return $this->google2fa_enabled_at !== null && ! empty($this->google2fa_secret);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'verified_at' => 'datetime',
            'google2fa_enabled_at' => 'datetime',
            'google2fa_secret' => SafeEncrypted::class,
            'password' => 'hashed',
            'nik' => EncryptedNik::class,
        ];
    }
}
