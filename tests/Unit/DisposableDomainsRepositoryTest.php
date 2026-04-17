<?php

use Climactic\Spam\DisposableDomains\Repository;

it('loads the bundled snapshot when no storage override exists', function (): void {
    config()->set('spam.disposable.storage_path', '/tmp/definitely-not-a-real-path-'.uniqid().'.json');

    $repo = $this->app->make(Repository::class);

    // Mailinator is a well-known disposable provider that appears in the
    // bundled list. If this assertion ever fails, the bundled snapshot is
    // empty or unreadable.
    expect($repo->isDisposable('mailinator.com'))->toBeTrue()
        ->and($repo->isDisposable('gmail.com'))->toBeFalse();
});

it('prefers the storage override file when present', function (): void {
    $path = sys_get_temp_dir().'/laravel-spam-override-'.uniqid().'.json';
    file_put_contents($path, json_encode(['only-this-one.test']));

    config()->set('spam.disposable.storage_path', $path);

    $repo = $this->app->make(Repository::class);

    expect($repo->isDisposable('only-this-one.test'))->toBeTrue()
        ->and($repo->isDisposable('mailinator.com'))->toBeFalse();

    @unlink($path);
});
