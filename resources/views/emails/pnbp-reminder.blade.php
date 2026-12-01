<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reminder Pembayaran PNBP</title>
</head>
<body style="font-family: Arial, sans-serif; background-color: #f8fafc; color: #0f172a; margin: 0; padding: 24px;">
    <table role="presentation" style="width: 100%; max-width: 580px; margin: 0 auto; background-color: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; overflow: hidden; border-collapse: collapse;">
        <tr>
            <td style="background-color: #0c2a55; padding: 20px 24px; text-align: center; color: #ffffff;">
                <p style="margin: 0; font-size: 11px; letter-spacing: 0.1em; text-transform: uppercase; color: #93c5fd; font-weight: bold;">
                    Kementerian Hukum RI &bull; Balai Harta Peninggalan Surabaya
                </p>
                <h1 style="margin: 6px 0 0; font-size: 18px; font-weight: bold; color: #ffffff;">
                    Pengingat Pembayaran PNBP Layanan
                </h1>
            </td>
        </tr>
        <tr>
            <td style="padding: 24px;">
                <p style="margin: 0 0 16px; font-size: 14px; line-height: 1.5; color: #334155;">
                    Yth. <strong>{{ $namaPemohon }}</strong>,
                </p>
                <p style="margin: 0 0 16px; font-size: 13px; line-height: 1.6; color: #475569;">
                    Ini adalah pengingat dari <strong>Bendahara Penerimaan BHP Surabaya</strong> terkait tagihan PNBP untuk permohonan <strong>Pembukaan Wasiat Tertutup</strong> Anda yang saat ini masih berstatus <strong>Belum Bayar / Menunggu Verifikasi Pembayaran</strong>.
                </p>

                <div style="background-color: #fffbeb; border: 1px solid #fde68a; border-radius: 8px; padding: 16px; margin: 20px 0;">
                    <span style="display: block; font-size: 11px; text-transform: uppercase; font-weight: bold; letter-spacing: 0.05em; color: #b45309; margin-bottom: 6px;">
                        Tarif Layanan PNBP
                    </span>
                    <span style="font-size: 24px; font-weight: 800; color: #0f172a;">
                        Rp {{ number_format($nominalTagihan, 0, ',', '.') }}
                    </span>
                </div>

                <table style="width: 100%; border-collapse: collapse; margin-top: 16px; font-size: 12px; color: #334155;">
                    <tr>
                        <td style="padding: 6px 0; color: #64748b; width: 150px;">No. Permohonan:</td>
                        <td style="padding: 6px 0; font-weight: bold;">{{ $nomorLayanan }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #64748b;">Nama Pewasiat:</td>
                        <td style="padding: 6px 0; font-weight: bold;">{{ $namaPewasiat }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #64748b;">Nomor Voucher PNBP:</td>
                        <td style="padding: 6px 0; font-family: 'Courier New', monospace; font-weight: bold; color: #1d68d8;">{{ $nomorVoucher }}</td>
                    </tr>
                </table>

                <p style="margin: 20px 0 0; font-size: 12px; color: #475569; line-height: 1.6; border-top: 1px solid #e2e8f0; padding-top: 16px;">
                    Silakan segera melakukan pembayaran sesuai kode billing/voucher melalui kanal Simponi, lalu unggah foto bukti bayar melalui menu <strong>Histori Permohonan</strong> pada portal PanduBHP agar Bendahara dapat segera memverifikasi pembayaran Anda.
                </p>
            </td>
        </tr>
        <tr>
            <td style="background-color: #f8fafc; padding: 14px 24px; text-align: center; font-size: 11px; color: #94a3b8; border-top: 1px solid #e2e8f0;">
                &copy; {{ date('Y') }} Balai Harta Peninggalan Surabaya &bull; PanduBHP
            </td>
        </tr>
    </table>
</body>
</html>
