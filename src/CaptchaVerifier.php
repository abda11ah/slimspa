<?php

declare(strict_types=1);

namespace BlogCms;

interface CaptchaVerifier
{
    public function verify(string $token, string $remoteIp): bool;
}
