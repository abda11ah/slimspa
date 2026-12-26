<?php

declare(strict_types=1);

namespace Fulguleaf;

class TestCaptchaVerifier implements CaptchaVerifier
{
    public function verify(string $token, string $remoteIp): bool
    {
        return $token === 'test-pass';
    }
}
