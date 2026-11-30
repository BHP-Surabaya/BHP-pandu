<?php

namespace App\Services;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use InvalidArgumentException;

/**
 * RFC 6238 TOTP & RFC 4648 Base32 implementation compatible with Google Authenticator.
 */
class GoogleAuthenticatorService
{
    private const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    private const TIME_STEP_SECONDS = 30;

    private const CODE_DIGITS = 6;

    /**
     * Generate a cryptographically secure Base32-encoded secret key.
     */
    public function generateSecret(int $length = 16): string
    {
        if ($length < 16) {
            throw new InvalidArgumentException('Secret length must be at least 16 characters.');
        }

        $secret = '';
        $maxIndex = strlen(self::BASE32_ALPHABET) - 1;

        for ($i = 0; $i < $length; $i++) {
            $secret .= self::BASE32_ALPHABET[random_int(0, $maxIndex)];
        }

        return $secret;
    }

    /**
     * Build an otpauth:// URI for QR code generation in authenticator apps.
     */
    public function getOtpAuthUri(string $issuer, string $accountName, string $secret): string
    {
        $encodedIssuer = rawurlencode($issuer);
        $encodedAccount = rawurlencode($accountName);

        return sprintf(
            'otpauth://totp/%s:%s?secret=%s&issuer=%s&algorithm=SHA1&digits=%d&period=%d',
            $encodedIssuer,
            $encodedAccount,
            $secret,
            $encodedIssuer,
            self::CODE_DIGITS,
            self::TIME_STEP_SECONDS
        );
    }

    /**
     * Render an inline SVG QR code for the given otpauth:// URI using BaconQrCode.
     */
    public function renderQrCodeSvg(string $otpAuthUri, int $size = 200): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle($size, 2),
            new SvgImageBackEnd
        );

        $svg = (new Writer($renderer))->writeString($otpAuthUri);

        return trim((string) preg_replace('/^<\?xml[^>]+\?>\s*/', '', $svg));
    }

    /**
     * Verify a 6-digit TOTP code against the given Base32 secret.
     *
     * @param  int  $window  Number of 30-second intervals before/after current time to allow for clock skew.
     */
    public function verifyCode(string $secret, string $code, int $window = 1, ?int $timestamp = null): bool
    {
        $normalizedCode = preg_replace('/\s+/', '', $code) ?? '';
        if (! preg_match('/^\d{6}$/', $normalizedCode)) {
            return false;
        }

        $currentTimeSlice = $this->getTimeSlice($timestamp);

        for ($offset = -$window; $offset <= $window; $offset++) {
            $expected = $this->generateCodeForTimeSlice($secret, $currentTimeSlice + $offset);
            if (hash_equals($expected, $normalizedCode)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Generate the 6-digit TOTP code for a given secret and optional Unix timestamp.
     */
    public function getCurrentCode(string $secret, ?int $timestamp = null): string
    {
        return $this->generateCodeForTimeSlice($secret, $this->getTimeSlice($timestamp));
    }

    private function getTimeSlice(?int $timestamp = null): int
    {
        $unixTime = $timestamp ?? time();

        return (int) floor($unixTime / self::TIME_STEP_SECONDS);
    }

    private function generateCodeForTimeSlice(string $secret, int $timeSlice): string
    {
        $secretKey = $this->base32Decode($secret);
        $timeBytes = pack('N*', 0, $timeSlice);
        $hash = hash_hmac('sha1', $timeBytes, $secretKey, true);

        $offset = ord($hash[19]) & 0x0F;
        $binary = ((ord($hash[$offset]) & 0x7F) << 24)
            | ((ord($hash[$offset + 1]) & 0xFF) << 16)
            | ((ord($hash[$offset + 2]) & 0xFF) << 8)
            | (ord($hash[$offset + 3]) & 0xFF);

        $otp = $binary % (10 ** self::CODE_DIGITS);

        return str_pad((string) $otp, self::CODE_DIGITS, '0', STR_PAD_LEFT);
    }

    private function base32Decode(string $secret): string
    {
        $cleaned = strtoupper(rtrim(preg_replace('/\s+/', '', $secret) ?? '', '='));
        if ($cleaned === '') {
            throw new InvalidArgumentException('Base32 secret cannot be empty.');
        }

        $buffer = 0;
        $bitsLeft = 0;
        $output = '';

        $length = strlen($cleaned);
        for ($i = 0; $i < $length; $i++) {
            $char = $cleaned[$i];
            $value = strpos(self::BASE32_ALPHABET, $char);
            if ($value === false) {
                throw new InvalidArgumentException("Invalid Base32 character: {$char}");
            }

            $buffer = ($buffer << 5) | $value;
            $bitsLeft += 5;

            if ($bitsLeft >= 8) {
                $bitsLeft -= 8;
                $output .= chr(($buffer >> $bitsLeft) & 0xFF);
            }
        }

        return $output;
    }
}
