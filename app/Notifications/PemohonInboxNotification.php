<?php

namespace App\Notifications;

use App\Models\Permohonan;
use App\Models\Voucher;
use Illuminate\Notifications\Notification;

class PemohonInboxNotification extends Notification
{
    public const CATEGORY_PNBP_REMINDER = 'pnbp_reminder';

    public const CATEGORY_REVISI_BERKAS = 'revisi_berkas';

    public const CATEGORY_LAYANAN_SELESAI = 'layanan_selesai';

    public function __construct(
        public string $category,
        public string $title,
        public string $message,
        public string $senderName,
        public ?int $permohonanId = null,
        public ?string $nomorPermohonan = null,
        public ?string $reason = null,
        public ?string $actionLabel = null,
        public ?string $actionUrl = null,
        public array $meta = [],
    ) {}

    public static function pnbpReminder(Permohonan $permohonan, Voucher $voucher, string $senderName): self
    {
        $nomorLayanan = $permohonan->nomor_permohonan ?: "WST-{$permohonan->id}";
        $nominal = Voucher::resolveNominal($voucher);
        $formattedNominal = 'Rp '.number_format($nominal, 0, ',', '.');
        $nomorVoucher = $voucher->nomor_voucher ?: '-';

        return new self(
            category: self::CATEGORY_PNBP_REMINDER,
            title: "Reminder Pembayaran PNBP - {$nomorLayanan}",
            message: "Bendahara Penerimaan BHP mengingatkan agar Anda segera menyelesaikan pembayaran PNBP sebesar {$formattedNominal} (Nomor Voucher: {$nomorVoucher}) untuk permohonan {$nomorLayanan}.",
            senderName: $senderName,
            permohonanId: $permohonan->id,
            nomorPermohonan: $nomorLayanan,
            reason: $voucher->catatan ?: null,
            actionLabel: 'Lihat Pembayaran PNBP',
            actionUrl: route('permohonan.tahap3', $permohonan->id),
            meta: [
                'nomor_voucher' => $nomorVoucher,
                'nominal' => $nominal,
            ],
        );
    }

    public static function revisiBerkas(Permohonan $permohonan, string $catatanRevisi, string $senderName): self
    {
        $nomorLayanan = $permohonan->nomor_permohonan ?: "WST-{$permohonan->id}";

        return new self(
            category: self::CATEGORY_REVISI_BERKAS,
            title: "Reminder Revisi Berkas - {$nomorLayanan}",
            message: "Permohonan {$nomorLayanan} memerlukan perbaikan data atau dokumen dari pemohon sebelum dapat dilanjutkan ke tahap verifikasi berikutnya.",
            senderName: $senderName,
            permohonanId: $permohonan->id,
            nomorPermohonan: $nomorLayanan,
            reason: $catatanRevisi,
            actionLabel: 'Input Revisi Sekarang',
            actionUrl: route('permohonan.revisi', $permohonan->id),
        );
    }

    public static function layananSelesai(Permohonan $permohonan, string $senderName): self
    {
        $nomorLayanan = $permohonan->nomor_permohonan ?: "WST-{$permohonan->id}";

        return new self(
            category: self::CATEGORY_LAYANAN_SELESAI,
            title: "Layanan Telah Selesai - {$nomorLayanan}",
            message: "Permohonan layanan {$nomorLayanan} ({$permohonan->jenis_layanan_label}) telah selesai diproses. Dokumen hasil layanan kini siap untuk Anda unduh.",
            senderName: $senderName,
            permohonanId: $permohonan->id,
            nomorPermohonan: $nomorLayanan,
            actionLabel: 'Unduh Dokumen',
            actionUrl: route('permohonan.unduh-dokumen', $permohonan->id),
        );
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function databaseType(object $notifiable): string
    {
        return match ($this->category) {
            self::CATEGORY_PNBP_REMINDER => 'pnbp-reminder',
            self::CATEGORY_REVISI_BERKAS => 'revisi-berkas',
            self::CATEGORY_LAYANAN_SELESAI => 'layanan-selesai',
            default => 'inbox-message',
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return array_merge([
            'category' => $this->category,
            'title' => $this->title,
            'message' => $this->message,
            'reason' => $this->reason,
            'sender_name' => $this->senderName,
            'permohonan_id' => $this->permohonanId,
            'nomor_permohonan' => $this->nomorPermohonan,
            'action_label' => $this->actionLabel,
            'action_url' => $this->actionUrl,
        ], $this->meta);
    }
}
