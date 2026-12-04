<?php

namespace Tests\Unit;

use App\Modules\Auth\Services\TotpService;
use Tests\TestCase;

class TotpServiceTest extends TestCase
{
    public function test_totp_generates_and_verifies_rfc6238_code(): void
    {
        $totp = new TotpService();
        $secret = $totp->generateSecret(16);

        $this->assertMatchesRegularExpression('/^[A-Z2-7]{16}$/', $secret);

        $now = 1764850000;
        $code = $totp->getCode($secret, $now);

        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        $this->assertTrue($totp->verifyCode($secret, $code, 1, $now));
        $this->assertTrue($totp->verifyCode($secret, $code, 1, $now + 25));
        $this->assertFalse($totp->verifyCode($secret, '000000', 0, $now + 90));

        $uri = $totp->getProvisioningUri('GiaiTrinhCa', 'admin@company.local', $secret);
        $this->assertStringContainsString('otpauth://totp/', $uri);
        $this->assertStringContainsString('secret=' . $secret, $uri);

        $svg = $totp->renderQrSvg($uri);
        $this->assertStringContainsString('<svg', $svg);
    }
}
