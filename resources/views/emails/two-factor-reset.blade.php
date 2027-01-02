<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Google Authenticator (MFA) — PanduBHP Surabaya</title>
</head>
<body style="font-family: Arial, sans-serif; background-color: #f8fafc; color: #0f172a; margin: 0; padding: 24px;">
    <table role="presentation" style="width: 100%; max-width: 580px; margin: 0 auto; background-color: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; overflow: hidden; border-collapse: collapse;">
        <tr>
            <td style="background-color: #0c2a55; padding: 20px 24px; text-align: center; color: #ffffff;">
                <p style="margin: 0; font-size: 11px; letter-spacing: 0.1em; text-transform: uppercase; color: #93c5fd; font-weight: bold;">
                    Kementerian Hukum RI &bull; Balai Harta Peninggalan Surabaya
                </p>
                <h1 style="margin: 6px 0 0; font-size: 18px; font-weight: bold; color: #ffffff;">
                    Permintaan Reset Google Authenticator (MFA)
                </h1>
            </td>
        </tr>
        <tr>
            <td style="padding: 24px;">
                <p style="margin: 0 0 14px; font-size: 14px; line-height: 1.5; color: #334155;">
                    Yth. <strong>{{ $userName }}</strong>,
                </p>
                <p style="margin: 0 0 16px; font-size: 13px; line-height: 1.6; color: #475569;">
                    Kami menerima permintaan untuk mereset autentikasi dua faktor (<strong>Google Authenticator</strong>) pada akun PanduBHP Anda (<strong>{{ $userEmail }}</strong>).
                </p>
                <p style="margin: 0 0 20px; font-size: 13px; line-height: 1.6; color: #475569;">
                    Klik tombol di bawah ini lalu konfirmasi kata sandi akun Anda untuk menghapus perangkat lama dan memindai QR Code Google Authenticator baru:
                </p>

                <div style="text-align: center; margin: 24px 0;">
                    <a href="{{ $resetUrl }}"
                       style="display: inline-block; background-color: #0066d6; color: #ffffff; font-size: 14px; font-weight: bold; text-decoration: none; padding: 12px 24px; border-radius: 10px;">
                        Reset Google Authenticator
                    </a>
                </div>

                <div style="background-color: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; padding: 12px 14px; margin: 18px 0; font-size: 12px; color: #991b1b; line-height: 1.5;">
                    <strong>Penting:</strong> Tautan ini hanya berlaku satu kali selama <strong>{{ $expiresMinutes }} menit</strong>. Jika Anda tidak merasa meminta reset MFA, abaikan email ini dan segera ubah kata sandi akun Anda.
                </div>

                <p style="margin: 16px 0 6px; font-size: 11px; color: #64748b;">
                    Jika tombol di atas tidak berfungsi, salin dan tempel tautan berikut ke browser Anda:
                </p>
                <p style="margin: 0; font-size: 11px; word-break: break-all; color: #1d68d8;">
                    {{ $resetUrl }}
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
