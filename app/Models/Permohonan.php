<?php

namespace App\Models;

use App\Services\JadwalPembukaanService;
use App\Services\WorkingDaySlaService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Permohonan extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'nomor_permohonan',
        'jenis_layanan',
        'status',
        'catatan_revisi',
        'catatan_petugas',
        'diverifikasi_oleh',
        'tanggal_diverifikasi',
        'disposisi_pic',
        'disposisi_kasi',
        'disposisi_prioritas',
        'tanggal_disposisi',
        'jadwal_pembukaan',
        'tempat_pembukaan',
        'nomor_berita_acara',
        'tanggal_berita_acara',
        'file_berita_acara',
        'data_berita_acara',
        'data_penjadwalan',
        'dokumen_terkunci',
        'dokumen_dikunci_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_diverifikasi' => 'datetime',
            'tanggal_disposisi' => 'datetime',
            'jadwal_pembukaan' => 'datetime',
            'tanggal_berita_acara' => 'date',
            'data_berita_acara' => 'array',
            'data_penjadwalan' => 'array',
            'dokumen_terkunci' => 'boolean',
            'dokumen_dikunci_at' => 'datetime',
        ];
    }

    /**
     * Get user-friendly Indonesian label for the status.
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'draft' => 'Draft Permohonan',
            'menunggu_verifikasi' => 'Menunggu Telaah Berkas',
            'revisi' => 'Perlu Revisi Pemohon',
            'disetujui_pertama', 'menunggu_disposisi' => 'Disetujui Pertama (Menunggu Disposisi)',
            'proses_muda' => 'Verifikasi Lanjutan & Penjadwalan',
            'proses_madya' => 'Proses Sidang & Berita Acara',
            'selesai' => 'Selesai',
            'ditolak' => 'Permohonan Ditolak',
            default => ucfirst(str_replace('_', ' ', (string) $this->status)),
        };
    }

    /**
     * Get simplified status label shown to the pemohon.
     */
    public function getPemohonStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'draft' => 'Draft',
            'revisi' => 'Perlu Revisi',
            'ditolak' => 'Ditolak',
            'selesai' => 'Selesai',
            'menunggu_verifikasi' => $this->isMenungguVerifikasiPnbp() ? 'Verifikasi PNBP' : 'Verifikasi Berkas',
            'proses_muda' => $this->jadwal_pembukaan === null ? 'Pilih Jadwal' : 'Jadwal Diajukan',
            'disetujui_pertama', 'menunggu_disposisi', 'proses_madya' => 'Verifikasi Berkas',
            default => $this->status_label,
        };
    }

    /**
     * Determine whether the pemohon can pick or update the opening schedule on the calendar.
     */
    public function canPemohonChooseSchedule(): bool
    {
        return JadwalPembukaanService::canPemohonChooseSchedule($this);
    }

    /**
     * Determine whether this permohonan is currently awaiting Bendahara PNBP verification.
     */
    public function isMenungguVerifikasiPnbp(): bool
    {
        if ($this->status !== 'menunggu_verifikasi' || $this->disposisi_pic !== null) {
            return false;
        }

        return $this->voucher?->status_pembayaran !== 'lunas';
    }

    /**
     * Get human label for jenis layanan.
     */
    public function getJenisLayananLabelAttribute(): string
    {
        return match ($this->jenis_layanan) {
            'skhw' => 'Surat Keterangan Hak Waris (SKHW)',
            'wasiat_terbuka' => 'Pendaftaran Wasiat Terbuka',
            default => 'Pembukaan Wasiat Tertutup',
        };
    }

    /**
     * Get formatted official register number for opening of closed will.
     */
    public function getNomorRegisterPembukaanAttribute(): string
    {
        $created = $this->created_at ?? now();
        $romans = [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
            7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
        ];
        $bulanRomawi = $romans[(int) $created->format('n')] ?? 'XII';
        $urut = str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);

        return "Pembukaan Wasiat-{$urut}/{$bulanRomawi}/{$created->format('Y')}";
    }

    /**
     * Get calculated SLA calendar days remaining from KASI entry to completion (Standard: 14 hari kalender).
     */
    public function getSlaSisaHariAttribute(): int
    {
        return WorkingDaySlaService::computeKasiSla($this)['sla_hari_tersisa'];
    }

    /**
     * Get the user who submitted the permohonan.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the pewasiat associated with the permohonan.
     */
    public function pewasiat(): HasOne
    {
        return $this->hasOne(Pewasiat::class);
    }

    /**
     * Get the dokumens for the permohonan.
     */
    public function dokumens(): HasMany
    {
        return $this->hasMany(Dokumen::class);
    }

    /**
     * Get only active (latest version) dokumens for the permohonan.
     */
    public function activeDokumens(): HasMany
    {
        return $this->hasMany(Dokumen::class)->where('is_active', true);
    }

    /**
     * Get revision history records for the permohonan.
     */
    public function revisis(): HasMany
    {
        return $this->hasMany(PermohonanRevisi::class)->orderByDesc('revisi_ke');
    }

    /**
     * Get required document keys for Tahap 2 based on pewasiat family conditions.
     *
     * @return list<string>
     */
    public function requiredDocumentKeys(): array
    {
        $keys = [
            'surat_kuasa',
            'akta_kematian',
            'surat_keterangan_wasiat',
            'akta_penyimpanan_wasiat',
            'buku_nikah',
            'akta_lahir_ktp_kk',
        ];

        $pewasiat = $this->pewasiat;
        if ($pewasiat) {
            if ($pewasiat->hasDeceasedPasangan()) {
                $keys[] = 'akta_kematian_pasangan';
            }

            if ($pewasiat->hasDeceasedAnak()) {
                $keys[] = 'akta_kematian_anak';
            }
        }

        return $keys;
    }

    /**
     * Resolve the next step URL for a draft permohonan.
     */
    public function nextDraftRoute(): string
    {
        if (! $this->pewasiat) {
            return route('permohonan.create');
        }

        $uploadedKeys = $this->activeDokumens()->pluck('jenis_dokumen')->all();
        $missingRequiredDocs = array_diff($this->requiredDocumentKeys(), $uploadedKeys);

        if ($missingRequiredDocs !== []) {
            return route('permohonan.tahap2', $this->id);
        }

        if (empty($this->voucher?->file_voucher)) {
            return route('permohonan.tahap3', $this->id);
        }

        return route('permohonan.tahap4', $this->id);
    }

    /**
     * Get the voucher for the permohonan.
     */
    public function voucher(): HasOne
    {
        return $this->hasOne(Voucher::class);
    }

    /**
     * Get the audit logs for the permohonan.
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class)->latest('created_at');
    }

    /**
     * Get the virtual courtroom room for this permohonan.
     */
    public function sidangRoom(): HasOne
    {
        return $this->hasOne(SidangRoom::class);
    }

    /**
     * Get the saved video recordings for this permohonan.
     */
    public function sidangRecordings(): HasMany
    {
        return $this->hasMany(SidangRecording::class)->latest();
    }
}
