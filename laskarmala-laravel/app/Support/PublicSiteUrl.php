<?php

namespace App\Support;

class PublicSiteUrl
{
    public static function base(): string
    {
        $configured = rtrim(trim((string) config('app.url')), '/');
        $host = strtolower((string) parse_url($configured, PHP_URL_HOST));

        if ($host === '' || in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
            return 'https://web-laskarmala.vercel.app';
        }

        return $configured;
    }
}
