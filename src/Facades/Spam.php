<?php

namespace Climactic\Spam\Facades;

use Climactic\Spam\SpamResult;
use Illuminate\Support\Facades\Facade;

/**
 * @method static SpamResult check(string $email)
 * @method static bool isSpamEmail(string $email)
 * @method static bool isBlockedDomain(string $email)
 * @method static bool isDisposable(string $email)
 * @method static bool isStopForumSpam(string $email)
 * @method static array<int, mixed> emailRules(array<int, mixed> $extra = [])
 *
 * @see \Climactic\Spam\Spam
 */
class Spam extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Climactic\Spam\Spam::class;
    }
}
