<?php

namespace Tests\Unit;

use App\Services\GoogleAuthenticatorService;
use PHPUnit\Framework\TestCase;

class GoogleAuthenticatorServiceTest extends TestCase
{
    public function test_it_generates_valid_base32_secret(): void
    {
        $service = new GoogleAuthenticatorService;
        $secret = $service->generateSecret();

        $this->assertSame(16, strlen($secret));
        $this->assertMatchesRegularExpression('/^[A-Z2-7]{16}$/', $secret);
    }

    public function test_it_builds_valid_otpauth_uri(): void
    {
        $service = new GoogleAuthenticatorService;
        $uri = $service->getOtpAuthUri('PanduBHP', 'user@example.com', 'JBSWY3DPEHPK3PXP');

        $this->assertSame(
            'otpauth://totp/PanduBHP:user%40example.com?secret=JBSWY3DPEHPK3PXP&issuer=PanduBHP&algorithm=SHA1&digits=6&period=30',
            $uri
        );
    }

    public function test_it_verifies_valid_totp_code_and_rejects_invalid_code(): void
    {
        $service = new GoogleAuthenticatorService;
        $secret = 'JBSWY3DPEHPK3PXP';
        $timestamp = 1_700_000_000;

        $validCode = $service->getCurrentCode($secret, $timestamp);

        $this->assertMatchesRegularExpression('/^\d{6}$/', $validCode);
        $this->assertTrue($service->verifyCode($secret, $validCode, 1, $timestamp));
        $this->assertTrue($service->verifyCode($secret, $validCode, 1, $timestamp + 30));
        $this->assertFalse($service->verifyCode($secret, '000000', 0, $timestamp));
        $this->assertFalse($service->verifyCode($secret, 'abc123', 1, $timestamp));
    }

    public function test_it_renders_valid_svg_qr_code(): void
    {
        $service = new GoogleAuthenticatorService;
        $uri = $service->getOtpAuthUri('BHP Inventaris', 'f.tsaqif2004@gmail.com', 'JBSWY3DPEHPK3PXP');
        $svg = $service->renderQrCodeSvg($uri);

        $this->assertStringStartsWith('<svg', $svg);
        $this->assertStringContainsString('</svg>', $svg);
    }
}
