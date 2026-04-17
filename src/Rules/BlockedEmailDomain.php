<?php

namespace Climactic\Spam\Rules;

use Climactic\Spam\Support\EmailDomain;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class BlockedEmailDomain implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        $domain = EmailDomain::extract($value);

        if ($domain === null) {
            return;
        }

        $blockedDomains = array_map('strtolower', (array) config('spam.blocked_domains', []));

        if (in_array($domain, $blockedDomains, true)) {
            $fail(config('spam.message'));

            return;
        }

        $tld = EmailDomain::tld($domain);
        $blockedTlds = array_map('strtolower', (array) config('spam.blocked_tlds', []));

        if ($tld !== null && in_array($tld, $blockedTlds, true)) {
            $fail(config('spam.message'));
        }
    }
}
