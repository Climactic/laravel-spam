<?php

namespace Climactic\Spam\Commands;

use Illuminate\Console\Command;

class SpamCommand extends Command
{
    public $signature = 'laravel-spam';

    public $description = 'My command';

    public function handle(): int
    {
        $this->comment('All done');

        return self::SUCCESS;
    }
}
