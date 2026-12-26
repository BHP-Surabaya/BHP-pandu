<?php

namespace App\Services;

use App\Models\Permohonan;
use Carbon\Carbon;

class JadwalPembukaanService
{
    public const DEFAULT_LOCATION = 'Ruang Sidang Balai Harta Peninggalan Surabaya';

    /**
     * Pilihan jam pelaksanaan sidang pembukaan wasiat (WIB).
     *
     * @return list<string>
     */
    public static function availableTimeSlots(): array
    {
        return ['09:00', '10:00', '11:00', '13:30', '14:30'];
    }

    /**
     * Tentukan apakah pemohon boleh memilih atau mengubah jadwal pembukaan wasiat.
     */
    public static function canPemohonChooseSchedule(Permohonan $permohonan): bool
    {
        if ($permohonan->status !== 'proses_muda' || $permohonan->dokumen_terkunci) {
            return false;
        }

        $penjadwalan = $permohonan->data_penjadwalan ?? [];

        return empty($penjadwalan['keputusan_jadwal']);
    }

    /**
     * Waktu saat Kurator Muda menyetujui verifikasi lanjutan dari hasil Kurator Pertama.
     */
    public static function mudaVerifiedAt(Permohonan $permohonan): Carbon
    {
        $tz = (string) config('app.timezone', 'Asia/Jakarta');
        $penjadwalan = $permohonan->data_penjadwalan ?? [];

        if (! empty($penjadwalan['muda_verified_at'])) {
            return Carbon::parse((string) $penjadwalan['muda_verified_at'], $tz)->setTimezone($tz);
        }

        $fallback = $permohonan->updated_at ?? $permohonan->created_at ?? now();

        return Carbon::instance($fallback)->setTimezone($tz);
    }

    /**
     * Tanggal paling awal yang dapat dipilih pemohon: H+1 (besok kalender) setelah verifikasi Kurator Muda,
     * termasuk hari Sabtu dan Minggu.
     */
    public static function earliestSelectableDate(Permohonan $permohonan): Carbon
    {
        $tz = (string) config('app.timezone', 'Asia/Jakarta');
        $verifiedDay = self::mudaVerifiedAt($permohonan)->copy()->startOfDay();
        $nextAfterVerified = $verifiedDay->copy()->addDay();
        $tomorrow = now($tz)->startOfDay()->addDay();

        return $nextAfterVerified->greaterThan($tomorrow) ? $nextAfterVerified : $tomorrow;
    }

    /**
     * Tanggal terjauh yang ditampilkan dan diizinkan untuk pemesanan kalender.
     */
    public static function latestSelectableDate(Permohonan $permohonan): Carbon
    {
        return self::earliestSelectableDate($permohonan)->copy()->addDays(60);
    }

    /**
     * Peta tanggal yang sudah terbook oleh permohonan aktif lain (tanpa mengekspos data pribadi pemohon lain).
     *
     * @return array<string, array{time: string}>
     */
    public static function bookedDatesMap(?int $excludePermohonanId = null): array
    {
        $tz = (string) config('app.timezone', 'Asia/Jakarta');

        $query = Permohonan::query()
            ->select(['id', 'jadwal_pembukaan'])
            ->whereNotNull('jadwal_pembukaan')
            ->whereNotIn('status', ['draft', 'ditolak']);

        if ($excludePermohonanId !== null) {
            $query->where('id', '!=', $excludePermohonanId);
        }

        $booked = [];

        foreach ($query->get() as $item) {
            if (! $item->jadwal_pembukaan) {
                continue;
            }

            $dt = $item->jadwal_pembukaan->copy()->setTimezone($tz);
            $dateKey = $dt->format('Y-m-d');
            $booked[$dateKey] = [
                'time' => $dt->format('H.i').' WIB',
            ];
        }

        return $booked;
    }

    /**
     * Periksa apakah tanggal tertentu sudah dibooking permohonan aktif lain.
     */
    public static function isDateBooked(string $dateYmd, ?int $excludePermohonanId = null): bool
    {
        $query = Permohonan::query()
            ->whereNotNull('jadwal_pembukaan')
            ->whereNotIn('status', ['draft', 'ditolak'])
            ->whereDate('jadwal_pembukaan', $dateYmd);

        if ($excludePermohonanId !== null) {
            $query->where('id', '!=', $excludePermohonanId);
        }

        return $query->exists();
    }

    /**
     * Validasi apakah sebuah tanggal valid dipilih pemohon (minimal H+1 kalender setelah verifikasi Kurator Muda, tidak melampaui batas).
     *
     * @return array{valid: bool, message: string|null}
     */
    public static function validateSelectedDate(Permohonan $permohonan, string $dateYmd): array
    {
        $tz = (string) config('app.timezone', 'Asia/Jakarta');

        try {
            $selected = Carbon::createFromFormat('Y-m-d', $dateYmd, $tz)->startOfDay();
        } catch (\Throwable) {
            return ['valid' => false, 'message' => 'Format tanggal jadwal tidak valid.'];
        }

        $earliest = self::earliestSelectableDate($permohonan);
        if ($selected->lt($earliest)) {
            $earliestLabel = $earliest->copy()->locale('id')->translatedFormat('l, d F Y');

            return [
                'valid' => false,
                'message' => "Jadwal pembukaan wasiat hanya dapat dipilih mulai H+1 setelah verifikasi Kurator Muda (paling awal {$earliestLabel}).",
            ];
        }

        $latest = self::latestSelectableDate($permohonan);
        if ($selected->gt($latest)) {
            return ['valid' => false, 'message' => 'Tanggal yang dipilih melebihi batas rentang pemesanan kalender (60 hari).'];
        }

        return ['valid' => true, 'message' => null];
    }
}
