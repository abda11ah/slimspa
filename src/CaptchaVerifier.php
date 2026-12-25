<?php

declare(strict_types=1);

namespace SlimSPA;

interface CaptchaVerifier
{
    public function verify(string $token, string $remoteIp): bool;
}
