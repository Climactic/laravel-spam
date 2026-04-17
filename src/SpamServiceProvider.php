<?php

namespace Climactic\Spam;

use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;
use Climactic\Spam\Commands\SpamCommand;

class SpamServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        /*
         * This class is a Package Service Provider
         *
         * More info: https://github.com/spatie/laravel-package-tools
         */
        $package
            ->name('laravel-spam')
            ->hasConfigFile()
            ->hasViews()
            ->hasMigration('create_laravel_spam_table')
            ->hasCommand(SpamCommand::class);
    }
}
