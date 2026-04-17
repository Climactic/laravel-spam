<?php

use Climactic\Spam\DisposableDomains\Repository;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    $this->path = sys_get_temp_dir().'/laravel-spam-test-'.uniqid().'.json';
    config()->set('spam.disposable.storage_path', $this->path);
});

afterEach(function (): void {
    if (is_file($this->path)) {
        @unlink($this->path);
    }
});

it('writes the fetched domains and flushes the cache', function (): void {
    Http::fake([
        '*' => Http::response(['evil.tld', 'burner.io'], 200),
    ]);

    $this->artisan('spam:update')
        ->assertSuccessful()
        ->expectsOutputToContain('Wrote 2 domains');

    expect(is_file($this->path))->toBeTrue();

    $repo = $this->app->make(Repository::class);

    expect($repo->isDisposable('evil.tld'))->toBeTrue()
        ->and($repo->isDisposable('burner.io'))->toBeTrue()
        ->and($repo->isDisposable('gmail.com'))->toBeFalse();
});

it('fails when the upstream request fails', function (): void {
    Http::fake([
        '*' => Http::response('boom', 500),
    ]);

    $this->artisan('spam:update')
        ->assertFailed();
});

it('fails when the response is not an array of domains', function (): void {
    Http::fake([
        '*' => Http::response('<!doctype html>not json', 200),
    ]);

    $this->artisan('spam:update')
        ->assertFailed();
});

it('honours the --path and --url overrides', function (): void {
    $override = sys_get_temp_dir().'/laravel-spam-override-'.uniqid().'.json';
    $customUrl = 'https://example.test/custom-domains.json';

    Http::fake([
        $customUrl => Http::response(['custom-only.test'], 200),
    ]);

    $this->artisan('spam:update', ['--path' => $override, '--url' => $customUrl])
        ->assertSuccessful();

    expect(is_file($override))->toBeTrue()
        ->and(json_decode(file_get_contents($override), true))->toBe(['custom-only.test'])
        ->and(is_file($this->path))->toBeFalse();

    @unlink($override);
});
