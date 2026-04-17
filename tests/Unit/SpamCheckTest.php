<?php

use Climactic\Spam\Enums\SpamReason;
use Climactic\Spam\Facades\Spam;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

function fakeStopForumSpam(array $emailPayload = []): void
{
    $body = ['success' => 1];
    if ($emailPayload !== []) {
        $body['email'] = $emailPayload;
    }

    Http::fake([
        'api.stopforumspam.org/*' => Http::response($body, 200),
    ]);
}

beforeEach(function (): void {
    $this->seedDisposableDomains(['mailinator.com']);
});

it('reports a clean email as clean', function (): void {
    fakeStopForumSpam();

    $result = Spam::check('legit@example.com');

    expect($result->isSpam)->toBeFalse()
        ->and($result->reason)->toBe(SpamReason::Clean);
});

it('flags an invalid email', function (): void {
    $result = Spam::check('not-an-email');

    expect($result->isSpam)->toBeTrue()
        ->and($result->reason)->toBe(SpamReason::InvalidEmail);
});

it('flags a blocked TLD', function (): void {
    $result = Spam::check('someone@freespam.tk');

    expect($result->isSpam)->toBeTrue()
        ->and($result->reason)->toBe(SpamReason::BlockedTld);
});

it('flags an explicitly blocked domain', function (): void {
    config()->set('spam.blocked_domains', ['bad-actor.com']);

    $result = Spam::check('someone@bad-actor.com');

    expect($result->reason)->toBe(SpamReason::BlockedDomain);
});

it('flags a disposable email', function (): void {
    $result = Spam::check('someone@mailinator.com');

    expect($result->reason)->toBe(SpamReason::Disposable);
});

it('flags a stopforumspam hit', function (): void {
    fakeStopForumSpam(['appears' => 1, 'frequency' => 999]);

    $result = Spam::check('known@example.com');

    expect($result->reason)->toBe(SpamReason::StopForumSpam);
});

it('respects the stopforumspam frequency threshold', function (): void {
    fakeStopForumSpam(['appears' => 1, 'frequency' => 1]);

    $result = Spam::check('borderline@example.com');

    expect($result->isSpam)->toBeFalse();
});

it('fails open when stopforumspam is unreachable', function (): void {
    Http::fake([
        'api.stopforumspam.org/*' => fn () => throw new ConnectionException('network down'),
    ]);

    $result = Spam::check('legit@example.com');

    expect($result->isSpam)->toBeFalse();
});

it('honours the stopforumspam disabled flag', function (): void {
    config()->set('spam.stopforumspam.enabled', false);
    fakeStopForumSpam(['appears' => 1, 'frequency' => 999]);

    expect(Spam::check('known@example.com')->isSpam)->toBeFalse();
});

it('honours the disposable disabled flag', function (): void {
    config()->set('spam.disposable.enabled', false);
    fakeStopForumSpam();

    expect(Spam::check('someone@mailinator.com')->isSpam)->toBeFalse();
});

it('exposes convenience predicates', function (): void {
    fakeStopForumSpam();
    config()->set('spam.blocked_domains', ['bad-actor.com']);

    expect(Spam::isSpamEmail('someone@mailinator.com'))->toBeTrue()
        ->and(Spam::isDisposable('someone@mailinator.com'))->toBeTrue()
        ->and(Spam::isBlockedDomain('someone@bad-actor.com'))->toBeTrue()
        ->and(Spam::isBlockedDomain('someone@foo.tk'))->toBeTrue()
        ->and(Spam::isSpamEmail('clean@example.com'))->toBeFalse();
});

it('prefers the blocked-domain signal when multiple signals fire', function (): void {
    // mailinator is seeded as disposable; also add it to blocked_domains and
    // have SFS flag it. The first evaluator in the chain should win so the
    // reported reason stays stable across refactors.
    config()->set('spam.blocked_domains', ['mailinator.com']);
    fakeStopForumSpam(['appears' => 1, 'frequency' => 999]);

    expect(Spam::check('someone@mailinator.com')->reason)
        ->toBe(SpamReason::BlockedDomain);
});

it('normalises domain casing', function (): void {
    fakeStopForumSpam();

    expect(Spam::check('Someone@MAILINATOR.COM')->reason)->toBe(SpamReason::Disposable)
        ->and(Spam::check('Someone@Freespam.TK')->reason)->toBe(SpamReason::BlockedTld);
});

it('caches stopforumspam lookups per email', function (): void {
    fakeStopForumSpam(['appears' => 1, 'frequency' => 999]);

    Spam::check('repeat@example.com');
    Spam::check('repeat@example.com');

    Http::assertSentCount(1);
});

it('treats a malformed stopforumspam response as clean', function (): void {
    // email key is a string instead of the expected {appears, frequency}
    // object; the client must not crash and must fail open.
    Http::fake([
        'api.stopforumspam.org/*' => Http::response([
            'success' => 1,
            'email' => 'unexpected',
        ], 200),
    ]);

    expect(Spam::check('legit@example.com')->isSpam)->toBeFalse();
});
