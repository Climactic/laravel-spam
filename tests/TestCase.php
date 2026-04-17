<?php

namespace Climactic\Spam\Tests;

use Climactic\Spam\DisposableDomains\Repository as DisposableDomainsRepository;
use Climactic\Spam\SpamServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

class TestCase extends Orchestra
{
    protected function getPackageProviders($app)
    {
        return [
            SpamServiceProvider::class,
        ];
    }

    public function getEnvironmentSetUp($app): void
    {
        config()->set('database.default', 'testing');
        config()->set('cache.default', 'array');
    }

    protected function seedDisposableDomains(array $domains): void
    {
        $this->app->make(DisposableDomainsRepository::class)->set($domains);
    }
}
