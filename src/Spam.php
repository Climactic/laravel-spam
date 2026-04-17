<?php

namespace Climactic\Spam;

use Climactic\Spam\DisposableDomains\Repository as DisposableDomainsRepository;
use Climactic\Spam\Enums\SpamReason;
use Climactic\Spam\Rules\BlockedEmailDomain;
use Climactic\Spam\Rules\DisposableEmail;
use Climactic\Spam\Rules\StopForumSpamEmail;
use Climactic\Spam\StopForumSpam\Client as StopForumSpamClient;
use Climactic\Spam\Support\EmailDomain;

class Spam
{
    public function __construct(
        private readonly DisposableDomainsRepository $disposableDomains,
        private readonly StopForumSpamClient $stopForumSpam,
    ) {}

    public function check(string $email): SpamResult
    {
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return SpamResult::spam(SpamReason::InvalidEmail);
        }

        $domain = EmailDomain::extract($email);

        if ($domain === null) {
            return SpamResult::spam(SpamReason::InvalidEmail);
        }

        $blockedDomains = array_map('strtolower', (array) config('spam.blocked_domains', []));

        if (in_array($domain, $blockedDomains, true)) {
            return SpamResult::spam(SpamReason::BlockedDomain);
        }

        $tld = EmailDomain::tld($domain);
        $blockedTlds = array_map('strtolower', (array) config('spam.blocked_tlds', []));

        if ($tld !== null && in_array($tld, $blockedTlds, true)) {
            return SpamResult::spam(SpamReason::BlockedTld);
        }

        if ($this->disposableDomains->isDisposable($domain)) {
            return SpamResult::spam(SpamReason::Disposable);
        }

        if ($this->stopForumSpam->isSpamEmail($email)) {
            return SpamResult::spam(SpamReason::StopForumSpam);
        }

        return SpamResult::clean();
    }

    public function isSpamEmail(string $email): bool
    {
        return $this->check($email)->isSpam;
    }

    public function isBlockedDomain(string $email): bool
    {
        $reason = $this->check($email)->reason;

        return $reason === SpamReason::BlockedDomain || $reason === SpamReason::BlockedTld;
    }

    public function isDisposable(string $email): bool
    {
        $domain = EmailDomain::extract($email);

        return $domain !== null && $this->disposableDomains->isDisposable($domain);
    }

    public function isStopForumSpam(string $email): bool
    {
        return $this->stopForumSpam->isSpamEmail($email);
    }

    /**
     * Aggregate validation rules for an email field. Add your own `'unique:'`
     * rule alongside these if duplicate-email checking is needed.
     *
     * @param  array<int, mixed>  $extra  Extra rules appended after the spam rules.
     * @return array<int, mixed>
     */
    public function emailRules(array $extra = []): array
    {
        return array_merge([
            'required',
            'string',
            'lowercase',
            'email',
            'max:255',
            app(BlockedEmailDomain::class),
            app(DisposableEmail::class),
            app(StopForumSpamEmail::class),
        ], $extra);
    }
}
