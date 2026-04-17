<?php

namespace Climactic\Spam;

use Climactic\Spam\Console\UpdateDisposableDomainsCommand;
use Climactic\Spam\DisposableDomains\Repository as DisposableDomainsRepository;
use Climactic\Spam\Http\Middleware\BlockSpamEmails;
use Climactic\Spam\StopForumSpam\Client as StopForumSpamClient;
use Illuminate\Routing\Router;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class SpamServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('laravel-spam')
            ->hasConfigFile()
            ->hasCommand(UpdateDisposableDomainsCommand::class);
    }

    public function packageRegistered(): void
    {
        $this->app->singleton(DisposableDomainsRepository::class);
        $this->app->singleton(StopForumSpamClient::class);
        $this->app->singleton(Spam::class);
    }

    public function packageBooted(): void
    {
        $this->publishes([
            __DIR__.'/../resources/data/disposable-domains.json' => storage_path('app/laravel-spam/disposable-domains.json'),
        ], 'laravel-spam-data');

        $router = $this->app->make(Router::class);
        $router->aliasMiddleware('spam.email', BlockSpamEmails::class);
    }
}
