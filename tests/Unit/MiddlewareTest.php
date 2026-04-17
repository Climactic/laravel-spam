<?php

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;

beforeEach(function (): void {
    Http::fake([
        'api.stopforumspam.org/*' => Http::response(['success' => 1], 200),
    ]);

    $this->seedDisposableDomains(['mailinator.com']);

    Route::post('/signup', fn () => response()->json(['ok' => true]))
        ->middleware('spam.email');

    Route::post('/contact', fn () => response()->json(['ok' => true]))
        ->middleware('spam.email:contact_email');
});

it('allows a clean email through the middleware', function (): void {
    $response = $this->postJson('/signup', ['email' => 'legit@example.com']);

    $response->assertOk()->assertJson(['ok' => true]);
});

it('rejects a disposable email with 422', function (): void {
    $response = $this->postJson('/signup', ['email' => 'someone@mailinator.com']);

    $response->assertStatus(422)->assertJsonValidationErrors(['email']);
});

it('rejects a blocked-TLD email with 422', function (): void {
    $response = $this->postJson('/signup', ['email' => 'someone@freespam.tk']);

    $response->assertStatus(422)->assertJsonValidationErrors(['email']);
});

it('honours a custom field parameter', function (): void {
    $response = $this->postJson('/contact', ['contact_email' => 'someone@freespam.tk']);

    $response->assertStatus(422)->assertJsonValidationErrors(['contact_email']);
});

it('ignores missing fields', function (): void {
    $response = $this->postJson('/signup', []);

    $response->assertOk();
});

it('ignores non-string field values', function (): void {
    // Array / object inputs shouldn't crash the middleware — they should
    // fall through untouched for the normal validator to reject.
    $response = $this->postJson('/signup', ['email' => ['nested' => 'value']]);

    $response->assertOk();
});
