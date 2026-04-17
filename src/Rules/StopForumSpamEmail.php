<?php

namespace Climactic\Spam\Rules;

use Climactic\Spam\StopForumSpam\Client;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class StopForumSpamEmail implements ValidationRule
{
    public function __construct(private readonly Client $client) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! filter_var($value, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        if ($this->client->isSpamEmail($value)) {
            $fail(config('spam.message'));
        }
    }
}
