<?php

namespace App\Services;

use App\Models\Permohonan;
use App\Models\Voucher;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;

class WorkingDaySlaService
{
    public const BENDAHARA_CALENDAR_DAYS = 14;

    public const KASI_CALENDAR_DAYS = 14;

    /**
     * Alias kompatibilitas untuk tenggat 14 hari kalender Bendahara.
     */
    public const BENDAHARA_WORKING_DAYS = self::BENDAHARA_CALENDAR_DAYS;

    /**
     * Alias kompatibilitas untuk standar waktu layanan 14 hari kalender KASI sampai selesai.
     */
    public const KASI_WORKING_DAYS = self::KASI_CALENDAR_DAYS;

    /**
     * Dapatkan timezone operasional aplikasi.
     */
    public static function timezone(): string
    {
        return (string) config('app.timezone', 'Asia/Jakarta');
    }

    /**
     * Normalisasi tanggal mulai ke awal hari kalender pada timezone operasional.
     */
    public static function effectiveStartDate(DateTimeInterface $startAt): Carbon
    {
        return Carbon::instance($startAt)->copy()->setTimezone(self::timezone())->startOfDay();
    }

    /**
     * Tambahkan sejumlah hari kalender ke sebuah tanggal.
     */
    public static function addWorkingDays(DateTimeInterface $startAt, int $days): Carbon
    {
        return self::effectiveStartDate($startAt)->addDays($days);
    }

    /**
     * Hitung tanggal batas akhir untuk target N hari kalender (Hari ke-1 = tanggal mulai).
     */
    public static function deadlineForWorkingDays(DateTimeInterface $startAt, int $totalDays = self::KASI_CALENDAR_DAYS): Carbon
    {
        return self::effectiveStartDate($startAt)->addDays(max(0, $totalDays - 1));
    }

    /**
     * Hitung jumlah hari kalender yang sudah berjalan secara inklusif (minimal 1).
     */
    public static function elapsedWorkingDays(DateTimeInterface $startAt, ?DateTimeInterface $asOf = null): int
    {
        $tz = self::timezone();
        $start = self::effectiveStartDate($startAt);
        $end = ($asOf ? Carbon::instance($asOf) : now($tz))->copy()->setTimezone($tz)->startOfDay();

        if ($end->lt($start)) {
            return 1;
        }

        return max(1, (int) $start->diffInDays($end) + 1);
    }

    /**
     * Hitung metrik Standar Waktu Layanan (SLA) berbasis hari kalender.
     *
     * @return array{
     *     deadline: Carbon,
     *     batas_sla: string,
     *     sla_total_hari: int,
     *     sla_hari_ke: int,
     *     sla_hari_berjalan: int,
     *     sla_hari_tersisa: int,
     *     is_overdue: bool,
     *     keterlambatan_hari: int,
     *     sla_level: string
     * }
     */
    public static function computeWorkingDaySla(
        ?DateTimeInterface $startAt,
        int $totalDays = self::KASI_CALENDAR_DAYS,
        ?DateTimeInterface $asOf = null
    ): array {
        $tz = self::timezone();
        $start = $startAt ? Carbon::instance($startAt)->copy()->setTimezone($tz) : now($tz);
        $deadline = self::deadlineForWorkingDays($start, $totalDays);
        $elapsed = self::elapsedWorkingDays($start, $asOf);
        $isOverdue = $elapsed > $totalDays;
        $sisa = max(0, $totalDays - $elapsed);
        $keterlambatan = max(0, $elapsed - $totalDays);
        $slaLevel = ($isOverdue || $sisa <= 2) ? 'danger' : ($sisa <= 6 ? 'warning' : 'safe');

        return [
            'deadline' => $deadline,
            'batas_sla' => $deadline->copy()->locale('id')->translatedFormat('d M Y'),
            'sla_total_hari' => $totalDays,
            'sla_hari_ke' => min($elapsed, $totalDays),
            'sla_hari_berjalan' => $elapsed,
            'sla_hari_tersisa' => $sisa,
            'is_overdue' => $isOverdue,
            'keterlambatan_hari' => $keterlambatan,
            'sla_level' => $slaLevel,
        ];
    }

    /**
     * Tentukan titik awal perhitungan 14 hari kalender bagian KASI sampai selesai:
     * dimulai saat PNBP diverifikasi Bendahara atau otomatis dianggap bayar setelah lewat 14 hari kalender.
     */
    public static function kasiSlaStartAt(Permohonan $permohonan): Carbon
    {
        $tz = self::timezone();
        $voucher = $permohonan->relationLoaded('voucher')
            ? $permohonan->voucher
            : $permohonan->voucher()->first();

        if ($voucher !== null && $voucher->verified_at !== null) {
            return Carbon::instance($voucher->verified_at)->copy()->setTimezone($tz);
        }

        if ($voucher !== null && $voucher->isLunas()) {
            if ($permohonan->tanggal_disposisi !== null) {
                return Carbon::instance($permohonan->tanggal_disposisi)->copy()->setTimezone($tz);
            }

            if ($voucher->tanggal_bayar !== null) {
                $bayar = Carbon::parse($voucher->tanggal_bayar, $tz)->startOfDay();
                $created = ($permohonan->created_at ? Carbon::instance($permohonan->created_at) : now($tz))->copy()->setTimezone($tz);

                return $bayar->gte($created->copy()->startOfDay()) ? $bayar : $created;
            }
        }

        return ($permohonan->created_at ? Carbon::instance($permohonan->created_at) : now($tz))->copy()->setTimezone($tz);
    }

    /**
     * Hitung metrik SLA 14 hari kalender untuk bagian KASI sampai selesai pada sebuah permohonan.
     *
     * @return array{
     *     deadline: Carbon,
     *     batas_sla: string,
     *     sla_total_hari: int,
     *     sla_hari_ke: int,
     *     sla_hari_berjalan: int,
     *     sla_hari_tersisa: int,
     *     is_overdue: bool,
     *     keterlambatan_hari: int,
     *     sla_level: string
     * }
     */
    public static function computeKasiSla(Permohonan $permohonan, ?DateTimeInterface $asOf = null): array
    {
        return self::computeWorkingDaySla(self::kasiSlaStartAt($permohonan), self::KASI_CALENDAR_DAYS, $asOf);
    }

    /**
     * Hitung metrik tenggat 14 hari kalender untuk verifikasi PNBP oleh Bendahara Penerimaan.
     *
     * @return array{
     *     deadline: Carbon,
     *     batas_sla: string,
     *     sla_total_hari: int,
     *     sla_hari_ke: int,
     *     sla_hari_berjalan: int,
     *     sla_hari_tersisa: int,
     *     is_overdue: bool,
     *     keterlambatan_hari: int,
     *     sla_level: string
     * }
     */
    public static function computeBendaharaSla(Permohonan $permohonan, ?DateTimeInterface $asOf = null): array
    {
        $startAt = $permohonan->created_at ?? $permohonan->voucher?->created_at ?? now(self::timezone());

        return self::computeWorkingDaySla($startAt, self::BENDAHARA_CALENDAR_DAYS, $asOf);
    }

    /**
     * Otomatis menandai voucher yang melewati tenggat 14 hari kalender Bendahara sebagai "dianggap bayar"
     * dan meneruskannya ke KASI, sekaligus mencatat tanggung jawab kebobolan data pada Bendahara Penerimaan.
     */
    public static function syncOverdueBendaharaVouchers(): int
    {
        $tz = self::timezone();
        $now = now($tz);

        $pendingVouchers = Voucher::with('permohonan')
            ->where('status_pembayaran', 'belum_bayar')
            ->get();

        $syncedCount = 0;

        foreach ($pendingVouchers as $voucher) {
            $permohonan = $voucher->permohonan;
            if ($permohonan !== null && in_array($permohonan->status, ['ditolak', 'selesai'], true)) {
                continue;
            }

            $startAt = $permohonan?->created_at ?? $voucher->created_at ?? $now;
            $elapsed = self::elapsedWorkingDays($startAt, $now);

            if ($elapsed <= self::BENDAHARA_CALENDAR_DAYS) {
                continue;
            }

            $deadline = self::deadlineForWorkingDays($startAt, self::BENDAHARA_CALENDAR_DAYS);
            $breachStart = $deadline->copy()->addDay();
            $verifiedAt = $breachStart->lt($now) ? $breachStart : $now;

            $didSync = false;

            DB::transaction(function () use ($voucher, $verifiedAt, &$didSync): void {
                $lockedVoucher = Voucher::with('permohonan')->lockForUpdate()->find($voucher->id);
                if (! $lockedVoucher || $lockedVoucher->isLunas()) {
                    return;
                }

                $autoNote = 'Otomatis dianggap bayar karena melewati tenggat 14 hari kalender verifikasi Bendahara — kebobolan data yang tidak terverifikasi menjadi tanggung jawab Bendahara Penerimaan.';
                $existingNote = trim((string) ($lockedVoucher->catatan ?? ''));
                $combinedNote = $existingNote !== '' && ! str_contains($existingNote, 'Otomatis dianggap bayar')
                    ? "{$existingNote} | {$autoNote}"
                    : $autoNote;

                $lockedVoucher->forceFill([
                    'status_pembayaran' => 'lunas',
                    'nominal' => Voucher::resolveNominal($lockedVoucher),
                    'tanggal_bayar' => $lockedVoucher->tanggal_bayar ?? $verifiedAt->toDateString(),
                    'verified_at' => $verifiedAt,
                    'auto_verified_overdue' => true,
                    'catatan' => $combinedNote,
                ])->save();

                $lockedPermohonan = $lockedVoucher->permohonan;
                if ($lockedPermohonan !== null && in_array($lockedPermohonan->status, ['draft', 'menunggu_voucher'], true)) {
                    $lockedPermohonan->update(['status' => 'menunggu_verifikasi']);
                }

                $nomor = $lockedPermohonan?->nomor_permohonan ?: ('#'.$lockedVoucher->permohonan_id);
                AuditLogger::log(
                    action: 'auto_verifikasi_pnbp_overdue',
                    permohonan: $lockedPermohonan,
                    description: "Tenggat verifikasi PNBP 14 hari kalender terlampaui untuk permohonan {$nomor}. Sistem otomatis menandai status dianggap bayar dan meneruskan layanan ke KASI; kebobolan data yang tidak terverifikasi menjadi tanggung jawab Bendahara Penerimaan.",
                    resource: $lockedVoucher,
                    details: [
                        'nomor_voucher' => $lockedVoucher->nomor_voucher,
                        'nominal' => $lockedVoucher->nominal,
                        'verified_at' => $verifiedAt->toIso8601String(),
                        'auto_verified_overdue' => true,
                        'tenggat_hari_kalender' => self::BENDAHARA_CALENDAR_DAYS,
                    ]
                );

                $didSync = true;
            });

            if ($didSync) {
                $syncedCount++;
            }
        }

        return $syncedCount;
    }
}
