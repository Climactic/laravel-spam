<?php

namespace Climactic\Spam\Rules;

use Climactic\Spam\DisposableDomains\Repository;
use Climactic\Spam\Support\EmailDomain;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class DisposableEmail implements ValidationRule
{
    public function __construct(private readonly Repository $domains) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        $domain = EmailDomain::extract($value);

        if ($domain === null) {
            return;
        }

        if ($this->domains->isDisposable($domain)) {
            $fail(config('spam.message'));
        }
    }
}
