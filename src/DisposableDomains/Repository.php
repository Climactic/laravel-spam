<?php

namespace Climactic\Spam\DisposableDomains;

use Illuminate\Support\Facades\Cache;

/**
 * Membership lookup for disposable-email domains.
 *
 * The list resolves in this order:
 *   1. An in-memory map set via {@see set()} — used by tests and callers
 *      that want to override the list at runtime.
 *   2. A refreshed JSON file at the configured storage path — populated by
 *      the `spam:update-disposable-domains` artisan command.
 *   3. The bundled snapshot shipped with the package.
 *
 * The resolved list is cached as a hashmap keyed by lowercased domain so
 * membership checks are O(1). The in-memory map is rebuilt once per
 * request and shared across calls via the container singleton.
 */
class Repository
{
    private const CACHE_KEY = 'laravel-spam:disposable-domains';

    /** @var array<string, true>|null */
    private ?array $map = null;

    public function isDisposable(string $domain): bool
    {
        if (! config('spam.disposable.enabled', true)) {
            return false;
        }

        $normalised = strtolower(trim($domain));

        if ($normalised === '') {
            return false;
        }

        return isset($this->map()[$normalised]);
    }

    /**
     * @return array<string, true>
     */
    public function map(): array
    {
        if ($this->map !== null) {
            return $this->map;
        }

        return $this->map = $this->readFromCache();
    }

    public function count(): int
    {
        return count($this->map());
    }

    /**
     * Replace the in-memory list. Does not touch the cache or storage.
     *
     * @param  array<int, string>  $domains
     */
    public function set(array $domains): void
    {
        $this->map = $this->hashify($domains);
    }

    public function flush(): void
    {
        $this->map = null;
        Cache::forget(self::CACHE_KEY);
    }

    public function bundledPath(): string
    {
        return dirname(__DIR__, 2).'/resources/data/disposable-domains.json';
    }

    public function storagePath(): ?string
    {
        $path = config('spam.disposable.storage_path');

        return is_string($path) && $path !== '' ? $path : null;
    }

    /**
     * @return array<string, true>
     */
    private function readFromCache(): array
    {
        $ttl = config('spam.disposable.cache_ttl');

        if ($ttl === null) {
            return Cache::rememberForever(self::CACHE_KEY, fn (): array => $this->readFromDisk());
        }

        return Cache::remember(self::CACHE_KEY, (int) $ttl, fn (): array => $this->readFromDisk());
    }

    /**
     * @return array<string, true>
     */
    private function readFromDisk(): array
    {
        foreach ([$this->storagePath(), $this->bundledPath()] as $candidate) {
            if ($candidate === null || ! is_file($candidate)) {
                continue;
            }

            $domains = $this->decode($candidate);

            if ($domains !== null) {
                return $this->hashify($domains);
            }
        }

        return [];
    }

    /**
     * @return array<int, string>|null
     */
    private function decode(string $path): ?array
    {
        $contents = @file_get_contents($path);

        if ($contents === false) {
            return null;
        }

        $decoded = json_decode($contents, true);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * @param  array<int, mixed>  $domains
     * @return array<string, true>
     */
    private function hashify(array $domains): array
    {
        $map = [];

        foreach ($domains as $domain) {
            if (! is_string($domain)) {
                continue;
            }

            $normalised = strtolower(trim($domain));

            if ($normalised === '') {
                continue;
            }

            $map[$normalised] = true;
        }

        return $map;
    }
}
