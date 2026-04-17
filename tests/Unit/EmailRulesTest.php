<?php

use Climactic\Spam\Facades\Spam;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;

function fakeStopForumSpamRules(array $emailPayload = []): void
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

it('passes validation for a clean email', function (): void {
    fakeStopForumSpamRules();

    $validator = Validator::make(
        ['email' => 'legit@example.com'],
        ['email' => Spam::emailRules()]
    );

    expect($validator->passes())->toBeTrue();
});

it('fails validation for a blocked TLD', function (): void {
    fakeStopForumSpamRules();

    $validator = Validator::make(
        ['email' => 'someone@freespam.tk'],
        ['email' => Spam::emailRules()]
    );

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->first('email'))->toBe(config('spam.message'));
});

it('fails validation for a disposable email', function (): void {
    fakeStopForumSpamRules();

    $validator = Validator::make(
        ['email' => 'someone@mailinator.com'],
        ['email' => Spam::emailRules()]
    );

    expect($validator->fails())->toBeTrue();
});

it('fails validation for a stopforumspam hit', function (): void {
    fakeStopForumSpamRules(['appears' => 1, 'frequency' => 999]);

    $validator = Validator::make(
        ['email' => 'known@example.com'],
        ['email' => Spam::emailRules()]
    );

    expect($validator->fails())->toBeTrue();
});

it('accepts extra rules appended by the caller', function (): void {
    fakeStopForumSpamRules();

    $validator = Validator::make(
        ['email' => 'Legit@example.com'],
        ['email' => Spam::emailRules(['lowercase'])]
    );

    // Base set already includes 'lowercase'; uppercase "L" still fails.
    expect($validator->fails())->toBeTrue();
});
