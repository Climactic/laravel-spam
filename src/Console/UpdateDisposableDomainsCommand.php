<?php

namespace Climactic\Spam\Console;

use Climactic\Spam\DisposableDomains\Repository;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Throwable;

class UpdateDisposableDomainsCommand extends Command
{
    public $signature = 'spam:update
        {--path= : Custom path to write the JSON file (defaults to config spam.disposable.storage_path)}
        {--url= : Override the source URL}';

    public $description = 'Refresh the disposable-email domains list from upstream.';

    public function handle(Repository $repository): int
    {
        $url = $this->option('url') ?? config('spam.disposable.source_url');
        $path = $this->option('path') ?? config('spam.disposable.storage_path');

        if (! is_string($url) || $url === '') {
            $this->error('No source URL configured (spam.disposable.source_url).');

            return self::FAILURE;
        }

        if (! is_string($path) || $path === '') {
            $this->error('No storage path configured (spam.disposable.storage_path).');

            return self::FAILURE;
        }

        $this->info("Fetching disposable domains from {$url}...");

        try {
            $response = Http::timeout(30)->get($url);
        } catch (Throwable $e) {
            $this->error('Request failed: '.$e->getMessage());

            return self::FAILURE;
        }

        if (! $response->successful()) {
            $this->error("Request failed with status {$response->status()}.");

            return self::FAILURE;
        }

        $domains = $response->json();

        if (! is_array($domains) || $domains === []) {
            $this->error('Upstream did not return a valid domain list.');

            return self::FAILURE;
        }

        $directory = dirname($path);

        if (! is_dir($directory) && ! mkdir($directory, 0755, true) && ! is_dir($directory)) {
            $this->error("Could not create directory: {$directory}");

            return self::FAILURE;
        }

        $written = file_put_contents($path, json_encode(array_values($domains)));

        if ($written === false) {
            $this->error("Could not write file: {$path}");

            return self::FAILURE;
        }

        $repository->flush();

        $this->info(sprintf('Wrote %d domains to %s.', count($domains), $path));

        return self::SUCCESS;
    }
}
