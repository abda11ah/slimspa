<?php

declare(strict_types=1);

namespace Fulguleaf;

class HcaptchaVerifier implements CaptchaVerifier
{
    /** @var callable(string, array<string,string>, int): string|false */
    private $transport;

    public function __construct(
        private readonly string $secret,
        private readonly string $endpoint = 'https://hcaptcha.com/siteverify',
        private readonly int $timeout = 5,
        ?callable $transport = null
    ) {
        $this->transport = $transport ?? [$this, 'curlPost'];
    }

    public function verify(string $token, string $remoteIp): bool
    {
        if ($this->secret === '' || trim($token) === '') {
            return false;
        }
        $fields = ['secret' => $this->secret, 'response' => $token];
        if ($remoteIp !== '') {
            $fields['remoteip'] = $remoteIp;
        }
        try {
            $body = ($this->transport)($this->endpoint, $fields, $this->timeout);
        } catch (\Throwable) {
            return false;
        }
        if (!is_string($body) || $body === '') {
            return false;
        }
        $data = json_decode($body, true);
        return is_array($data) && ($data['success'] ?? false) === true;
    }

    /**
     * @param array<string, string> $fields
     */
    private function curlPost(string $url, array $fields, int $timeout): string|false
    {
        if (!function_exists('curl_init')) {
            return false;
        }
        $ch = curl_init($url);
        if ($ch === false) {
            return false;
        }
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($fields),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => $timeout,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
        ]);
        $result = curl_exec($ch);
        return is_string($result) ? $result : false;
    }
}
