<?php

namespace Climactic\Spam\Support;

class EmailDomain
{
    public static function extract(string $email): ?string
    {
        if (! str_contains($email, '@')) {
            return null;
        }

        $domain = strtolower(trim(substr(strrchr($email, '@'), 1)));

        return $domain === '' ? null : $domain;
    }

    public static function tld(string $domain): ?string
    {
        $pos = strrpos($domain, '.');

        if ($pos === false || $pos === strlen($domain) - 1) {
            return null;
        }

        return substr($domain, $pos + 1);
    }
}
